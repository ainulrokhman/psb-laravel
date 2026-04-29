<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Jenjang;
use App\Models\Kategori;
use App\Models\UserProfileField;
use App\Models\Tagihan;
use App\Services\ProfileConfigService;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZipArchive;
use Yajra\DataTables\DataTables;

class ProfileCompletionReportController extends Controller
{
    use JenjangFilterable;

    private ProfileConfigService $configService;

    public function __construct(ProfileConfigService $configService)
    {
        $this->configService = $configService;
    }

    /**
     * Display profile completion report page
     */
    public function index(Request $request)
    {
        // Get jenjangs with profile_active = true
        $jenjangsQuery = Jenjang::where('profile_active', true)
            ->with('jenjangKategori:id,kategori')
            ->orderBy('jenjang');

        // Apply jenjang filter for Admin Jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId) {
            $jenjangsQuery->where('id', $adminJenjangId);
        }

        $jenjangs = $jenjangsQuery->get();

        // Get selected filters from request
        $selectedJenjangId = $request->get('jenjang_id');
        if ($adminJenjangId && !$selectedJenjangId) {
            $selectedJenjangId = $adminJenjangId;
        }
        $selectedJenisKelamin = $request->get('jenis_kelamin', '');
        $selectedKategoriId = $request->get('kategori_id', '');

        // Get all kategoris for filter dropdown
        $kategoris = Kategori::orderBy('kategori')->get();

        // Get active steps for selected jenjang
        $steps = collect([]);
        if ($selectedJenjangId) {
            $steps = $this->configService->getVisibleStepsForJenjang($selectedJenjangId);
        }

        return view('admin.profile-completion-report.index', [
            'jenjangs' => $jenjangs,
            'kategoris' => $kategoris,
            'selectedJenjangId' => $selectedJenjangId,
            'selectedJenisKelamin' => $selectedJenisKelamin,
            'selectedKategoriId' => $selectedKategoriId,
            'steps' => $steps,
            'page_title' => 'Laporan Lengkapi Profile'
        ]);
    }

    /**
     * Get data for DataTable (AJAX)
     */
    public function getData(Request $request)
    {
        $jenjangId = $request->get('jenjang_id');
        $stepSlug = $request->get('step_slug');
        $jenisKelamin = $request->get('jenis_kelamin', '');
        $kategoriId = $request->get('kategori_id', '');

        if (!$jenjangId || !$stepSlug) {
            return response()->json([
                'draw' => intval($request->get('draw')),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => []
            ]);
        }

        // Apply jenjang filter for Admin Jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            return response()->json([
                'draw' => intval($request->get('draw')),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => []
            ]);
        }

        // Get fields for this step
        $fields = $this->configService->getFieldsForStep($jenjangId, $stepSlug)
            ->where('is_visible', true)
            ->sortBy('field_order');

        if ($fields->isEmpty()) {
            return response()->json([
                'draw' => intval($request->get('draw')),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => []
            ]);
        }

        // Get required field names for completion check
        $requiredFieldNames = $fields->where('is_required', true)->pluck('field_name')->toArray();
        $totalRequiredFields = count($requiredFieldNames);

        // Get users with this jenjang - hanya yang sudah lunas pendaftaran
        // Optimasi: Gunakan join langsung untuk menghindari subquery di whereHas (lebih efisien)
        $usersQuery = User::query()
            ->join('roles', 'users.role_id', '=', 'roles.id')
            ->join('tagihans', function ($join) {
                $join->on('tagihans.user_id', '=', 'users.id')
                    ->where('tagihans.item_type', '=', 'formulir')
                    ->whereIn('tagihans.status', ['paid', 'settlement']);
            })
            ->where('users.jenjang_id', $jenjangId)
            ->where('roles.name', 'Santri');

        // Apply jenis kelamin filter
        if ($jenisKelamin && in_array($jenisKelamin, ['Laki-laki', 'Perempuan'])) {
            $usersQuery->where('users.jenis_kelamin', $jenisKelamin);
        }

        // Apply kategori filter
        if ($kategoriId) {
            $usersQuery->where('users.kategori_id', $kategoriId);
        }

        $usersQuery->select([
                'users.id',
                'users.full_name',
                'users.nik',
                'users.phone',
                'users.email',
                'users.jenjang_id',
                'users.created_at'
            ])
            ->distinct() // Hindari duplikasi karena join dengan tagihans
            ->with([
                'jenjang:id,jenjang',
                'profileFields' => function ($query) use ($fields) {
                    $fieldNames = $fields->pluck('field_name')->toArray();
                    $query->whereIn('field_name', $fieldNames);
                }
            ]);

        // Optimasi: Gunakan subquery yang sudah dioptimasi dengan index
        // Subquery ini akan menggunakan index pada (user_id, field_name) dari unique constraint
        // Index yang digunakan: unique_profile_user_field (user_id, field_name)
        if ($totalRequiredFields > 0) {
            $placeholders = implode(',', array_fill(0, $totalRequiredFields, '?'));
            $usersQuery->selectRaw("(
                SELECT COUNT(*)
                FROM user_profile_fields upf
                WHERE upf.user_id = users.id
                AND upf.field_name IN ({$placeholders})
                AND upf.field_value IS NOT NULL
                AND upf.field_value != ''
            ) as completed_fields_count", $requiredFieldNames);
        } else {
            $usersQuery->selectRaw('0 as completed_fields_count');
        }

        // Apply search filter
        $search = $request->get('search')['value'] ?? '';
        if ($search) {
            $usersQuery->where(function ($query) use ($search) {
                $query->where('users.full_name', 'like', "%{$search}%");
            });
        }

        // Order by: completed fields count (desc) then full_name (asc)
        // Yang sudah mengisi (completed) akan muncul di atas, kemudian urutkan sesuai abjad
        if ($totalRequiredFields > 0) {
            $usersQuery->orderBy('completed_fields_count', 'desc')
                ->orderBy('users.full_name', 'asc');
        } else {
            $usersQuery->orderBy('users.full_name', 'asc');
        }

        // Get total count before pagination
        $totalRecords = $usersQuery->count();

        // Apply pagination
        $start = intval($request->get('start', 0));
        $length = intval($request->get('length', 10));
        $users = $usersQuery->skip($start)->take($length)->get();

        // Format data for DataTable
        $data = [];
        foreach ($users as $index => $user) {
            $row = [
                'DT_RowIndex' => $start + $index + 1,
                'id' => $user->id,
                'full_name' => $user->full_name ?? '-',
            ];

            // Add field values - use eager loaded profileFields instead of getProfileField()
            $profileFieldsMap = $user->profileFields->keyBy('field_name');
            foreach ($fields as $field) {
                $profileField = $profileFieldsMap->get($field->field_name);
                $fieldValue = $profileField ? $profileField->field_value : null;
                $row[$field->field_name] = $this->formatFieldValue($fieldValue, $field);
            }

            // Add download zip column hanya jika step memiliki field file
            $hasFileField = $fields->contains(function ($field) {
                return $field->field_type === 'file';
            });

            if ($hasFileField) {
                $row['download_zip'] = $this->getDownloadZipButton($user, $jenjangId, $stepSlug, $fields, $profileFieldsMap);
            }

            $data[] = $row;
        }

        return response()->json([
            'draw' => intval($request->get('draw')),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $totalRecords,
            'data' => $data
        ]);
    }

    /**
     * Format field value based on field type
     */
    private function formatFieldValue($value, $field)
    {
        if (empty($value)) {
            return '<span class="text-muted">-</span>';
        }

        switch ($field->field_type) {
            case 'file':
                // Handle file field - just show check icon if file exists
                $files = [];
                if (is_string($value)) {
                    $decoded = json_decode($value, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $files = $decoded;
                    } else {
                        $files = [$value];
                    }
                } elseif (is_array($value)) {
                    $files = $value;
                }

                if (empty($files)) {
                    return '<span class="text-muted">-</span>';
                }

                // Check if at least one file exists
                // Skip actual file system check for performance - assume file exists if path is set
                // File existence will be checked when download is actually requested
                $hasFile = !empty($files) && !empty(array_filter($files));

                if ($hasFile) {
                    return '<i class="ki-solid ki-check-circle fs-2x text-success" data-export-value="✓"></i>';
                } else {
                    return '<span class="text-muted" data-export-value="-">-</span>';
                }

            case 'date':
                if ($value) {
                    try {
                        $date = \Carbon\Carbon::parse($value);
                        return $date->format('d/m/Y');
                    } catch (\Exception $e) {
                        return htmlspecialchars($value);
                    }
                }
                return '<span class="text-muted">-</span>';

            case 'select':
                // Try to get label from options
                if ($field->options) {
                    $options = json_decode($field->options, true);
                    if (is_array($options)) {
                        foreach ($options as $option) {
                            if (isset($option['value']) && $option['value'] == $value) {
                                return htmlspecialchars($option['label'] ?? $value);
                            }
                        }
                    }
                }
                return htmlspecialchars($value);

            case 'textarea':
                // Truncate long text
                $text = strip_tags($value);
                if (strlen($text) > 100) {
                    return '<span title="' . htmlspecialchars($text) . '">' . htmlspecialchars(substr($text, 0, 100)) . '...</span>';
                }
                return htmlspecialchars($text);

            default:
                return htmlspecialchars($value);
        }
    }

    /**
     * Get download zip button HTML
     * Optimized: Uses already eager-loaded user and profileFields data to avoid N+1 queries
     */
    private function getDownloadZipButton($user, int $jenjangId, string $stepSlug, $fields, $profileFieldsMap)
    {
        // Check if user has any file fields in this step
        // Use already loaded profileFields data instead of querying again
        $hasFiles = false;
        foreach ($fields as $field) {
            if ($field->field_type === 'file') {
                $profileField = $profileFieldsMap->get($field->field_name);
                if ($profileField && $profileField->field_value) {
                    $fieldValue = $profileField->field_value;
                    $files = [];
                    if (is_string($fieldValue)) {
                        $decoded = json_decode($fieldValue, true);
                        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                            $files = $decoded;
                        } else {
                            $files = [$fieldValue];
                        }
                    } elseif (is_array($fieldValue)) {
                        $files = $fieldValue;
                    }

                    // Check if any file path exists (skip actual file system check for performance)
                    // File existence will be verified when download is actually requested
                    if (!empty($files) && !empty(array_filter($files))) {
                        $hasFiles = true;
                        break;
                    }
                }
            }
        }

        if (!$hasFiles) {
            return '<span class="text-muted">-</span>';
        }

        $downloadUrl = route('admin.profile-completion-report.download-zip', [
            'user_id' => $user->id,
            'jenjang_id' => $jenjangId,
            'step_slug' => $stepSlug
        ]);

        return '<a href="' . $downloadUrl . '" class="btn btn-sm btn-light-primary" title="Download ZIP" style="white-space: nowrap;">
            <i class="ki-outline ki-file-down fs-7 me-1"></i><span>Download ZIP</span>
        </a>';
    }

    /**
     * Download ZIP file containing all files from a user's step
     */
    public function downloadZip(Request $request, int $userId, int $jenjangId, string $stepSlug)
    {
        // Apply jenjang filter for Admin Jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            abort(403, 'Unauthorized access to this jenjang.');
        }

        // Get user
        $user = User::findOrFail($userId);
        if ($user->jenjang_id != $jenjangId) {
            abort(404, 'User not found in this jenjang.');
        }

        // Get fields for this step
        $fields = $this->configService->getFieldsForStep($jenjangId, $stepSlug)
            ->where('is_visible', true)
            ->where('field_type', 'file')
            ->sortBy('field_order');

        if ($fields->isEmpty()) {
            abort(404, 'No file fields found for this step.');
        }

        // Collect all files
        $filesToZip = [];
        foreach ($fields as $field) {
            $fieldValue = $user->getProfileField($field->field_name);
            if ($fieldValue) {
                $files = [];
                if (is_string($fieldValue)) {
                    $decoded = json_decode($fieldValue, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $files = $decoded;
                    } else {
                        $files = [$fieldValue];
                    }
                } elseif (is_array($fieldValue)) {
                    $files = $fieldValue;
                }

                foreach ($files as $filePath) {
                    if ($filePath) {
                        $cleanPath = preg_replace('/^storage\//', '', $filePath);
                        $fullPath = Storage::disk('public')->path($cleanPath);

                        if (file_exists($fullPath)) {
                            $fileName = basename($filePath);
                            $fieldLabel = $field->field_label ?: $field->field_name;
                            // Use field label and original filename to avoid conflicts
                            $zipPath = $fieldLabel . '_' . $fileName;
                            $filesToZip[$zipPath] = $fullPath;
                        }
                    }
                }
            }
        }

        if (empty($filesToZip)) {
            abort(404, 'No files found to download.');
        }

        // Create ZIP file
        $zipFileName = 'profile_' . $user->full_name . '_' . $stepSlug . '_' . time() . '.zip';
        $zipPath = storage_path('app/temp/' . $zipFileName);

        // Create temp directory if not exists
        if (!file_exists(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) === TRUE) {
            foreach ($filesToZip as $zipPathName => $filePath) {
                $zip->addFile($filePath, $zipPathName);
            }
            $zip->close();

            // Download and delete temp file
            return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
        } else {
            abort(500, 'Failed to create ZIP file.');
        }
    }
}
