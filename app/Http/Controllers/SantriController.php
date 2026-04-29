<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Tagihan;
use App\Helpers\ProgressHelper;
use App\Services\BiodataConfigService;
use App\Services\BiodataFieldService;
use App\Services\ProfileConfigService;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\DataTables;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

class SantriController extends Controller
{
    use JenjangFilterable;

    private BiodataConfigService $configService;
    private BiodataFieldService $fieldService;
    private ProfileConfigService $profileConfigService;

    public function __construct(
        BiodataConfigService $configService,
        BiodataFieldService $fieldService,
        ProfileConfigService $profileConfigService
    ) {
        $this->configService = $configService;
        $this->fieldService = $fieldService;
        $this->profileConfigService = $profileConfigService;
    }
    public function show()
    {
        if (request()->ajax()) {
            // Optimized Query Builder
            $users = User::query()
                ->select('users.*')
                ->addSelect(DB::raw('
                    (CASE WHEN users.full_name IS NOT NULL AND users.phone IS NOT NULL THEN 1 ELSE 0 END) as step_registration,
                    (CASE WHEN EXISTS(SELECT 1 FROM tagihans WHERE tagihans.user_id = users.id AND tagihans.item_type = "formulir" AND tagihans.status IN ("paid", "settlement")) THEN 1 ELSE 0 END) as step_payment,
                    (CASE WHEN users.nik IS NOT NULL AND users.nisn IS NOT NULL AND users.asal_sekolah IS NOT NULL THEN 1 ELSE 0 END) as step_biodata_anak,
                    (CASE WHEN EXISTS(SELECT 1 FROM walis WHERE walis.user_id = users.id AND walis.type = "ayah" AND walis.pekerjaan IS NOT NULL) THEN 1 ELSE 0 END) as step_biodata_ortu,
                    (CASE WHEN EXISTS(SELECT 1 FROM keuangans WHERE keuangans.user_id = users.id AND keuangans.status = "submitted") THEN 1 ELSE 0 END) as step_form_keuangan,
                    (CASE WHEN EXISTS(SELECT 1 FROM form_answers JOIN form_questions ON form_answers.form_question_id = form_questions.id WHERE form_answers.user_id = users.id AND form_questions.slug = "kesiapan") THEN 1 ELSE 0 END) as step_kesiapan,
                    (CASE WHEN EXISTS(SELECT 1 FROM form_answers JOIN form_questions ON form_answers.form_question_id = form_questions.id WHERE form_answers.user_id = users.id AND form_questions.slug = "survey") THEN 1 ELSE 0 END) as step_survey,
                    (CASE WHEN EXISTS(SELECT 1 FROM tagihans WHERE tagihans.user_id = users.id AND tagihans.item_type = "term" AND tagihans.status IN ("paid", "settlement")) THEN 1 ELSE 0 END) as step_term
                '))
                ->addSelect('nomor_pendaftaran.nomor as nomor_pendaftaran_raw')
                ->addSelect(DB::raw('
                    (
                        (CASE WHEN users.full_name IS NOT NULL AND users.phone IS NOT NULL THEN 1 ELSE 0 END) +
                        (CASE WHEN EXISTS(SELECT 1 FROM tagihans WHERE tagihans.user_id = users.id AND tagihans.item_type = "formulir" AND tagihans.status IN ("paid", "settlement")) THEN 1 ELSE 0 END) +
                        (CASE WHEN users.nik IS NOT NULL AND users.nisn IS NOT NULL AND users.asal_sekolah IS NOT NULL THEN 1 ELSE 0 END) +
                        (CASE WHEN EXISTS(SELECT 1 FROM walis WHERE walis.user_id = users.id AND walis.type = "ayah" AND walis.pekerjaan IS NOT NULL) THEN 1 ELSE 0 END) +
                        (CASE WHEN EXISTS(SELECT 1 FROM keuangans WHERE keuangans.user_id = users.id AND keuangans.status = "submitted") THEN 1 ELSE 0 END) +
                        (CASE WHEN EXISTS(SELECT 1 FROM form_answers JOIN form_questions ON form_answers.form_question_id = form_questions.id WHERE form_answers.user_id = users.id AND form_questions.slug = "kesiapan") THEN 1 ELSE 0 END) +
                        (CASE WHEN EXISTS(SELECT 1 FROM form_answers JOIN form_questions ON form_answers.form_question_id = form_questions.id WHERE form_answers.user_id = users.id AND form_questions.slug = "survey") THEN 1 ELSE 0 END) +
                        (CASE WHEN EXISTS(SELECT 1 FROM tagihans WHERE tagihans.user_id = users.id AND tagihans.item_type = "term" AND tagihans.status IN ("paid", "settlement")) THEN 1 ELSE 0 END)
                    ) * 12.5 as progress_percentage
                '))
                ->with([
                    'jenjang:id,jenjang,age_grouping_active',
                    'kategori:id,kategori',
                    'tagihans' // Keep eagar loading for display logic if needed, though we calculated status in SQL
                ])
                ->whereHas('role', function ($query) {
                    $query->where('name', 'Santri');
                })
                ->leftJoin('nomor_pendaftaran', 'users.id', '=', 'nomor_pendaftaran.user_id');

            // Apply jenjang filter for Admin Jenjang (auto-filter)
            $users = $this->applyJenjangFilter($users);

            // Apply payment status filter
            $paymentFilter = request()->get('payment_status');
            if ($paymentFilter) {
                if ($paymentFilter === 'lunas') {
                    $users->whereHas('tagihans', function ($query) {
                        $query->where('item_type', 'formulir')
                            ->whereIn('status', ['paid', 'settlement']);
                    });
                } elseif ($paymentFilter === 'belum_bayar') {
                    $users->whereDoesntHave('tagihans', function ($query) {
                        $query->where('item_type', 'formulir')
                            ->whereIn('status', ['paid', 'settlement']);
                    });
                }
            }

            // Apply jenjang filter from request
            $adminJenjangId = $this->getAdminJenjangId();
            $jenjangFilter = request()->get('jenjang_id');
            if ($jenjangFilter) {
                if ($adminJenjangId && $jenjangFilter != $adminJenjangId) {
                    $jenjangFilter = $adminJenjangId;
                }
                $users->where('jenjang_id', $jenjangFilter);
            }

            // Apply kategori filter
            if ($kategoriFilter = request()->get('kategori_id')) {
                $users->where('kategori_id', $kategoriFilter);
            }

            // Apply jenis kelamin filter
            if ($jenisKelaminFilter = request()->get('jenis_kelamin')) {
                $users->where('jenis_kelamin', $jenisKelaminFilter);
            }

            // Apply age group filter
            if ($ageGroupFilter = request()->get('age_group')) {
                $users->whereHas('userAgeGroup', function ($query) use ($ageGroupFilter) {
                    $query->where('age_group', $ageGroupFilter);
                });
            }

            // Apply progress step filter
            $progressStepFilter = request()->get('progress_step');
            if ($progressStepFilter) {
                switch ($progressStepFilter) {
                    case 'registration':
                        $users->whereNotNull('full_name')->whereNotNull('phone');
                        break;
                    case 'payment':
                        $users->whereHas('tagihans', function($q){
                            $q->where('item_type', 'formulir')->whereIn('status', ['paid', 'settlement']);
                        });
                        break;
                    case 'biodata_anak':
                        $users->whereNotNull('nik')->whereNotNull('nisn')->whereNotNull('asal_sekolah');
                        break;
                    case 'biodata_ortu':
                        $users->whereHas('wali', function ($q) {
                            $q->where('type', 'ayah')->whereNotNull('pekerjaan');
                        });
                        break;
                    case 'form_keuangan':
                         $users->whereHas('keuangan', function($q) {
                            $q->where('status', 'submitted');
                         });
                        break;
                    case 'kesiapan':
                         $users->whereHas('formAnswers', function($q) {
                            $q->whereHas('formQuestion', function($q2) {
                                $q2->where('slug', 'kesiapan');
                            });
                         });
                        break;
                    case 'survey':
                        $users->whereHas('formAnswers', function($q) {
                            $q->whereHas('formQuestion', function($q2) {
                                $q2->where('slug', 'survey');
                            });
                         });
                        break;
                    case 'all_completed':
                        // All steps must be complete (approximate using same logic as survey which is usually last)
                        // Or check progress_percentage >= 100
                        $users->having('progress_percentage', '>=', 100);
                        break;
                    case 'not_started':
                         $users->whereNull('full_name')->orWhereNull('phone');
                        break;
                }
            }

            return DataTables::of($users)
                ->addIndexColumn()
                ->filterColumn('progress_percentage', function($query, $keyword) {
                    // Allow filtering by progress percentage if needed
                    $query->having('progress_percentage', '>=', $keyword);
                })
                ->orderColumn('nomor_pendaftaran', function ($query, $order) {
                    $query->orderBy('nomor_pendaftaran.nomor', $order);
                })
                ->addColumn('action', function ($row) {
                    return
                        <<<EOD
                            <div class="d-flex gap-2 justify-content-center">
                                <button type="button" class="btn btn-sm btn-icon btn-primary btn-detail" 
                                    data-id="$row->id" data-bs-toggle="modal" data-bs-target="#show-user"
                                    title="Detail">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-warning btn-edit" 
                                    data-id="$row->id" data-bs-toggle="modal" data-bs-target="#edit-user"
                                    title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-success btn-fee" 
                                    data-id="$row->id"
                                    title="Set Biaya Pendaftaran">
                                    <i class="fas fa-wallet"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-danger btn-delete" 
                                    data-id="$row->id"
                                    title="Hapus">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        EOD;
                })
                ->addColumn('nomor_pendaftaran', function ($row) {
                    return $row->nomorPendaftaran ? $row->nomorPendaftaran->nomor : '-';
                })
                ->addColumn('usia', function ($row) {
                    return $row->tanggal_lahir ? \Carbon\Carbon::parse($row->tanggal_lahir)->age . ' tahun' : '-';
                })
                ->addColumn('ttl', function ($row) {
                    return $row->tempat_lahir . ', ' . ($row->tanggal_lahir ? date('d M Y', strtotime($row->tanggal_lahir)) : '-');
                })
                ->addColumn('payment_status', function ($row) {
                    // Check using the calculated attribute step_payment
                    if ($row->step_payment) {
                        $class = 'bg-success';
                        $status = 'Lunas';
                    } else {
                        $class = 'bg-danger';
                        $status = 'Belum Bayar';
                    }
                    return '<span class="badge ' . $class . '">' . $status . '</span>';
                })
                ->addColumn('view_akte', function ($row) {
                    if ($row->akte_kelahiran_path) {
                        $akteUrl = asset('storage/' . $row->akte_kelahiran_path);
                        return '<a href="' . $akteUrl . '" target="_blank" class="btn btn-xs btn-info" title="View Akte Kelahiran">
                                    <i class="fas fa-file-pdf"></i> View
                                </a>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->addColumn('age_group', function ($row) {
                    if ($row->jenjang && $row->jenjang->age_grouping_active && $row->userAgeGroup && $row->userAgeGroup->age_group) {
                        return '<span class="badge bg-info text-white">' . $row->userAgeGroup->age_group . '</span>';
                    }
                    return '<span class="text-muted">-</span>';
                })
                ->addColumn('progress_combined', function ($row) {
                    $percentage = $row->progress_percentage;
                    // Ensure percentage is int or float
                    $percentage = (float) $percentage;

                    $progressClass = '';
                    if ($percentage >= 100) {
                        $progressClass = 'bg-success';
                    } elseif ($percentage >= 75) {
                        $progressClass = 'bg-info';
                    } elseif ($percentage >= 40) {
                        $progressClass = 'bg-warning';
                    } else {
                        $progressClass = 'bg-danger';
                    }

                    $lastStepText = '';
                    if ($percentage >= 100) {
                        $lastStepText = '<div class="mt-1"><i class="fas fa-check-circle text-success me-1" style="font-size: 10px;"></i><small class="text-success">Semua Step Selesai</small></div>';
                    } elseif ($percentage >= 75) {
                        $lastStepText = '<div class="mt-1"><i class="fas fa-clock text-warning me-1" style="font-size: 10px;"></i><small class="text-warning">Hampir Selesai</small></div>';
                    } elseif ($percentage >= 40) {
                        $lastStepText = '<div class="mt-1"><i class="fas fa-play text-info me-1" style="font-size: 10px;"></i><small class="text-info">Sedang Berjalan</small></div>';
                    } else {
                        $lastStepText = '<div class="mt-1"><i class="fas fa-exclamation text-danger me-1" style="font-size: 10px;"></i><small class="text-danger">Belum Dimulai</small></div>';
                    }

                    return '<div>
                                <div class="progress" style="height: 20px; background-color:rgb(118, 126, 129);">
                                    <div class="progress-bar ' . $progressClass . '" role="progressbar" 
                                         style="width: ' . $percentage . '%" 
                                         aria-valuenow="' . $percentage . '" 
                                         aria-valuemin="0" aria-valuemax="100">
                                        <span style="color: white; font-weight: bold; text-shadow: 1px 1px 2px rgba(0,0,0,0.5);">' . round($percentage) . '%</span>
                                    </div>
                                </div>
                                ' . $lastStepText . '
                            </div>';
                })
                ->rawColumns(['action', 'payment_status', 'progress_combined', 'view_akte', 'age_group'])
                ->make(true);
        }

        // Get payment summary data - ULTRA OPTIMIZED with caching
        $paymentSummary = cache()->remember('payment_summary', 300, function () {
            $registeredSantri = User::whereNotNull('jenjang_id')
                ->whereHas('role', function ($query) {
                    $query->where('name', 'Santri');
                })
                ->count();

            // Use single query with conditional aggregation for better performance
            $paymentStats = Tagihan::where('item_type', 'formulir')
                ->selectRaw('
                    COUNT(CASE WHEN status IN ("paid", "settlement") THEN 1 END) as successful_payments,
                    SUM(CASE WHEN status IN ("paid", "settlement") THEN amount ELSE 0 END) as total_collected,
                    SUM(CASE WHEN status = "pending" THEN amount ELSE 0 END) as total_pending,
                    SUM(CASE WHEN status = "expire" THEN amount ELSE 0 END) as total_expired
                ')
                ->first();

            $successfulPayments = $paymentStats->successful_payments ?? 0;
            $totalMoneyCollected = $paymentStats->total_collected ?? 0;
            $totalMoneyPending = $paymentStats->total_pending ?? 0;
            $totalMoneyExpired = $paymentStats->total_expired ?? 0;

            return [
                'total_santri' => $registeredSantri,
                'sudah_bayar' => $successfulPayments,
                'belum_bayar' => $registeredSantri - $successfulPayments,
                'total_uang_terkumpul' => $totalMoneyCollected,
                'total_uang_pending' => $totalMoneyPending,
                'total_uang_expired' => $totalMoneyExpired,
                'persentase_bayar' => $registeredSantri > 0 ? round(($successfulPayments / $registeredSantri) * 100, 1) : 0
            ];
        });


        // Get data for filters - ULTRA OPTIMIZED with caching
        $jenjangOptions = cache()->remember('jenjang_options', 3600, function () {
            return \App\Models\Jenjang::select('id', 'jenjang', 'jenjang_kategori_id', 'age_grouping_active')
                ->with(['jenjangKategori:id,kategori'])
                ->get();
        });

        $kategoriOptions = cache()->remember('kategori_options', 3600, function () {
            return \App\Models\Kategori::select('id', 'kategori')->get();
        });

        $jenisKelaminOptions = ['Laki-laki', 'Perempuan'];

        $data['page_title'] = "Data Santri";
        $data['user'] = Session::get('user');
        $data['payment_summary'] = $paymentSummary;
        $data['jenjang_options'] = $jenjangOptions;
        $data['kategori_options'] = $kategoriOptions;
        $data['jenis_kelamin_options'] = $jenisKelaminOptions;
        $data['configService'] = $this->configService;
        return view('admin.santri', $data);
    }

    /**
     * Get age groups for a specific jenjang
     */
    public function getAgeGroups(Request $request)
    {
        $jenjangId = $request->input('jenjang_id');

        if (!$jenjangId) {
            return response()->json([
                'success' => false,
                'message' => 'Jenjang ID tidak ditemukan',
                'age_groups' => []
            ]);
        }

        $jenjang = \App\Models\Jenjang::with(['ageGroupConfigs' => function ($query) {
            $query->active()->orderBy('order');
        }])->find($jenjangId);

        if (!$jenjang) {
            return response()->json([
                'success' => false,
                'message' => 'Jenjang tidak ditemukan',
                'age_groups' => []
            ]);
        }

        // Check if age grouping is active for this jenjang
        if (!$jenjang->age_grouping_active) {
            return response()->json([
                'success' => true,
                'age_grouping_active' => false,
                'message' => 'Pengelompokan usia tidak aktif untuk jenjang ini',
                'age_groups' => []
            ]);
        }

        // Get age groups from configs
        $ageGroups = $jenjang->ageGroupConfigs->pluck('group_name')->toArray();

        return response()->json([
            'success' => true,
            'age_grouping_active' => true,
            'age_groups' => $ageGroups
        ]);
    }

    public function getSantri(Request $request)
    {
        $id = $request->input('id');
        $user = User::where('id', '=', $id)
            ->with('jenjang')
            ->with('kategori')
            ->with('wali')
            ->with('biodataFields')
            ->with('profileFields')
            ->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Santri tidak ditemukan'
            ], 404);
        }

        // Get biodata fields and merge with user data
        $biodataFields = $user->biodataFields ? $user->biodataFields->keyBy('field_name') : collect();

        // Convert to array and add biodata fields
        $userData = $user->toArray();

        // Create reverse mapping: column name -> field name
        $columnToFieldMapping = [
            'nik' => 'nik',
            'full_name' => 'full_name',
            'jenis_kelamin' => 'jenis_kelamin',
            'phone' => 'phone',
            'email' => 'email',
            'tempat_lahir' => 'tempat_lahir',
            'tanggal_lahir' => 'tanggal_lahir',
            'nisn' => 'nisn',
            'asal_sekolah' => 'asal_sekolah',
            'kab_kota' => 'kab_kota',
            'tempat_tinggal' => 'tempat_tinggal',
            'kewarganegaraan' => 'kewarganegaraan',
            'saudara_kandung' => 'saudara_kandung',
            'saudara_tiri' => 'saudara_tiri',
            'anak_ke' => 'anak_ke',
            'berat_badan' => 'berat_badan',
            'tinggi_badan' => 'tinggi_badan',
            'golongan_darah' => 'golongan_darah',
            'riwayat_penyakit' => 'riwayat_penyakit',
        ];

        // Add user data with field name mapping (for fields that exist in users table)
        foreach ($columnToFieldMapping as $columnName => $fieldName) {
            if (isset($userData[$columnName])) {
                $userData[$fieldName] = $userData[$columnName];
            }
        }

        // Add biodata fields to user data (these override user table data if exists)
        foreach ($biodataFields as $fieldName => $field) {
            $userData[$fieldName] = $field->field_value;
        }

        // Merge dynamic wali fields from biodataFields to wali objects
        if (isset($userData['wali']) && is_array($userData['wali'])) {
            foreach ($userData['wali'] as &$wali) {
                $waliType = $wali['type'] ?? null;
                if ($waliType) {
                    $prefix = $waliType . '_';

                    // Find all biodata fields that start with this prefix
                    foreach ($biodataFields as $fieldName => $field) {
                        if (strpos($fieldName, $prefix) === 0) {
                            // Remove prefix to get the actual field name
                            $actualFieldName = substr($fieldName, strlen($prefix));

                            // Merge logic: hanya override jika field statis kosong atau field dinamis memiliki value yang valid
                            // Jangan override field statis yang sudah ada value dengan field dinamis yang kosong
                            $staticValue = $wali[$actualFieldName] ?? null;
                            $dynamicValue = $field->field_value ?? null;

                            // List field yang ada di tabel wali statis
                            $staticWaliFields = [
                                'nama',
                                'pekerjaan',
                                'tempat_lahir',
                                'tanggal_lahir',
                                'instansi',
                                'status',
                                'pendidikan',
                                'tempat_tinggal',
                                'penghasilan',
                                'no_hp',
                                'tanggungan'
                            ];

                            // Tambahkan field dinamis jika:
                            // 1. Field tidak ada di statis (tidak di-set atau null), ATAU
                            // 2. Field statis kosong dan field dinamis ada value, ATAU
                            // 3. Field dinamis ada value dan field tidak ada di mapping wali statis (field hanya dinamis seperti NIK)
                            if (!isset($wali[$actualFieldName]) || $wali[$actualFieldName] === null) {
                                // Field tidak ada di statis, tambahkan dari dinamis
                                $wali[$actualFieldName] = $dynamicValue;
                            } elseif (empty($staticValue) && !empty($dynamicValue) && $staticValue !== '0' && $staticValue !== 0) {
                                // Field statis kosong tapi dinamis ada value, gunakan dinamis
                                $wali[$actualFieldName] = $dynamicValue;
                            } elseif (!in_array($actualFieldName, $staticWaliFields) && !empty($dynamicValue)) {
                                // Field tidak ada di mapping wali statis (field hanya dinamis seperti NIK)
                                // Selalu gunakan dynamic value untuk field ini
                                $wali[$actualFieldName] = $dynamicValue;
                            }
                            // Jika field ada di staticWaliFields dan static value sudah ada, jangan override dengan dynamic
                        }
                    }
                }
            }
            unset($wali); // Unset reference to avoid side effects
        }

        // Also add biodata_fields object for reference
        $userData['biodata_fields'] = $biodataFields->map(function ($field) {
            return [
                'field_name' => $field->field_name,
                'field_value' => $field->field_value
            ];
        })->values()->toArray();

        // Also add profile_fields object for reference
        $profileFields = $user->profileFields ? $user->profileFields->keyBy('field_name') : collect();
        $userData['profile_fields'] = $profileFields->map(function ($field) {
            return [
                'field_name' => $field->field_name,
                'field_value' => $field->field_value
            ];
        })->values()->toArray();

        return response()->json($userData);
    }

    /**
     * Get field configs untuk jenjang tertentu (untuk detail view)
     */
    public function getFieldConfigs(Request $request)
    {
        $jenjangId = $request->input('jenjang_id');
        $category = $request->input('category', 'santri'); // 'santri', 'wali', or 'profile'

        if (!$jenjangId) {
            return response()->json([
                'success' => false,
                'message' => 'Jenjang ID tidak ditemukan'
            ], 400);
        }

        // Use ProfileConfigService for profile category
        if ($category === 'profile') {
            // Get steps untuk profile completion
            $steps = $this->profileConfigService->getVisibleStepsForJenjang($jenjangId);

            // Get all fields from all steps
            $allFields = collect();
            foreach ($steps as $step) {
                $fields = $this->profileConfigService->getFieldsForStep($jenjangId, $step->step_slug);
                $allFields = $allFields->merge($fields->map(function ($field) use ($step) {
                    return [
                        'field_name' => $field->field_name,
                        'field_label' => $field->field_label,
                        'field_type' => $field->field_type,
                        'step_slug' => $step->step_slug,
                        'step_name' => $step->step_name,
                        'step_order' => $step->step_order,
                        'field_order' => $field->field_order,
                        'is_required' => $field->is_required,
                        'is_visible' => $field->is_visible,
                        'options' => $field->options,
                        'placeholder' => $field->placeholder,
                        'tooltip' => $field->tooltip,
                        'validation_rules' => $field->validation_rules,
                    ];
                }));
            }
        } else {
            // Use BiodataConfigService for santri and wali categories
            // Get steps berdasarkan category
            $steps = $this->configService->getVisibleSteps($jenjangId, $category);

            // Get all fields from all steps
            $allFields = collect();
            foreach ($steps as $step) {
                $fields = $this->configService->getFieldsForStep($jenjangId, $step->step_slug);
                $allFields = $allFields->merge($fields->map(function ($field) use ($step, $category) {
                    return [
                        'field_name' => $field->field_name,
                        'field_label' => $field->field_label,
                        'field_type' => $field->field_type,
                        'step_slug' => $step->step_slug,
                        'step_name' => $step->step_name,
                        'step_order' => $step->step_order,
                        'step_category' => $step->step_category ?? $category,
                        'field_order' => $field->field_order,
                        'is_required' => $field->is_required,
                        'is_visible' => $field->is_visible,
                        'options' => $field->options,
                        'placeholder' => $field->placeholder,
                        'tooltip' => $field->tooltip,
                        'validation_rules' => $field->validation_rules,
                    ];
                }));
            }
        }

        // Sort by step order, then field order
        $allFields = $allFields->sortBy([
            ['step_order', 'asc'],
            ['field_order', 'asc']
        ])->values();

        return response()->json([
            'success' => true,
            'fields' => $allFields
        ]);
    }

    public function updateSantri(Request $request)
    {
        try {
            $id = $request->input('id');
            $user = User::with('role')->findOrFail($id);

            // Check if user is actually a santri
            if ($user->role->name !== 'Santri') {
                return response()->json([
                    'success' => false,
                    'message' => 'User bukan santri'
                ], 400);
            }

            // Validasi akses jenjang untuk admin jenjang
            $this->authorizeJenjangAccess($user->jenjang_id, $request);

            // Get jenjang_id dari request atau dari user
            $jenjangId = $request->input('jenjang_id') ?: $user->jenjang_id;

            // Admin jenjang tidak boleh mengubah jenjang_id santri
            $adminJenjangId = $this->getAdminJenjangId($request);
            if ($adminJenjangId) {
                // Jika admin jenjang mencoba mengubah jenjang_id, tolak
                if ($request->input('jenjang_id') && $request->input('jenjang_id') != $user->jenjang_id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Admin jenjang tidak dapat mengubah jenjang santri'
                    ], 403);
                }
                // Pastikan jenjang_id sesuai dengan assigned jenjang
                $jenjangId = $adminJenjangId;
            } else {
                // Super admin: boleh mengubah jenjang_id
                if ($request->input('jenjang_id') && $request->input('jenjang_id') != $user->jenjang_id) {
                    $user->jenjang_id = $request->input('jenjang_id');
                    $user->save();
                    $jenjangId = $user->jenjang_id;
                }
            }

            if (!$jenjangId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Jenjang tidak ditemukan. Silakan pilih jenjang terlebih dahulu.'
                ], 400);
            }

            // Get all santri steps untuk build validation rules
            $santriSteps = $this->configService->getVisibleSteps($jenjangId, 'santri');

            // Build validation rules dari config
            $rules = [];
            $messages = [];

            // Get all fields from all santri steps
            $allFields = collect();
            foreach ($santriSteps as $step) {
                $fields = $this->configService->getFieldsForStep($jenjangId, $step->step_slug);
                $allFields = $allFields->merge($fields);
            }

            // Build validation rules untuk semua fields dari config (seperti BiodataController)
            foreach ($allFields as $field) {
                if ($field->is_visible) {
                    $validationRules = $field->validation_rules ?? [];
                    $isMultiple = isset($validationRules['multiple']) && (
                        $validationRules['multiple'] === true ||
                        $validationRules['multiple'] === 'true' ||
                        $validationRules['multiple'] === 1 ||
                        $validationRules['multiple'] === '1'
                    );
                    $fileFieldName = $isMultiple ? $field->field_name . '[]' : $field->field_name;

                    // Check if field should be validated
                    $shouldValidate = $field->is_required ||
                        ($field->field_type === 'file' && ($request->hasFile($field->field_name) || $request->hasFile($fileFieldName))) ||
                        ($field->field_type !== 'file' && $request->has($field->field_name));

                    if (!$shouldValidate) {
                        continue;
                    }

                    // Special handling untuk multiple files
                    if ($field->field_type === 'file' && $isMultiple) {
                        // For multiple files, we need separate rules for array and array items
                        $arrayRule = [];
                        $itemRule = [];

                        // Array validation
                        if ($field->is_required) {
                            $arrayRule[] = 'required';
                        } else {
                            $arrayRule[] = 'nullable';
                        }
                        $arrayRule[] = 'array';
                        $arrayRule[] = 'min:1';

                        // Item validation
                        $itemRule[] = 'file';

                        // Add mimes validation
                        if (isset($validationRules['mimes'])) {
                            $itemRule[] = 'mimes:' . $validationRules['mimes'];
                        } elseif (isset($validationRules['mime_types'])) {
                            $itemRule[] = 'mimes:' . $validationRules['mime_types'];
                        } else {
                            $itemRule[] = 'mimes:pdf,jpg,jpeg,png,gif,doc,docx';
                        }

                        // Add max size validation
                        if (isset($validationRules['max_size'])) {
                            $itemRule[] = 'max:' . $validationRules['max_size'];
                        } else {
                            $itemRule[] = 'max:5120';
                        }

                        // Set rules
                        $rules[$field->field_name] = implode('|', $arrayRule);
                        $rules[$field->field_name . '.*'] = implode('|', $itemRule);

                        // Add custom error messages
                        $messages[$field->field_name . '.required'] = $field->field_label . ' wajib diisi';
                        $messages[$field->field_name . '.array'] = $field->field_label . ' harus berupa array';
                        $messages[$field->field_name . '.min'] = $field->field_label . ' minimal :min file';
                        $messages[$field->field_name . '.*.file'] = $field->field_label . ' harus berupa file';
                        $messages[$field->field_name . '.*.mimes'] = $field->field_label . ' harus berupa file dengan format: :values';
                        $messages[$field->field_name . '.*.max'] = $field->field_label . ' maksimal :max KB';
                    } else {
                        // For single file or other field types, use normal validation
                        $rule = $this->configService->buildValidationRule($field);

                        // Special handling: untuk admin edit, semua field optional kecuali yang memang required
                        // Tapi tetap validate jika field diisi
                        if (!$field->is_required && str_contains($rule, 'required')) {
                            $rule = preg_replace('/^required\|/', 'nullable|', $rule);
                            $rule = preg_replace('/\|required\|/', '|nullable|', $rule);
                            $rule = preg_replace('/\|required$/', '|nullable', $rule);
                        }

                        $rules[$field->field_name] = $rule;

                        // Add custom error messages
                        $messages[$field->field_name . '.required'] = $field->field_label . ' wajib diisi';
                        $messages[$field->field_name . '.file'] = $field->field_label . ' harus berupa file';
                        $messages[$field->field_name . '.mimes'] = $field->field_label . ' harus berupa file dengan format: :values';
                        $messages[$field->field_name . '.max'] = $field->field_type === 'file'
                            ? $field->field_label . ' maksimal :max KB'
                            : $field->field_label . ' maksimal :max karakter';
                        $messages[$field->field_name . '.min'] = $field->field_label . ' minimal :min karakter';
                        $messages[$field->field_name . '.numeric'] = $field->field_label . ' harus berupa angka';
                        $messages[$field->field_name . '.email'] = $field->field_label . ' harus berupa email yang valid';
                        $messages[$field->field_name . '.date'] = $field->field_label . ' harus berupa tanggal yang valid';
                        $messages[$field->field_name . '.digits'] = $field->field_label . ' harus berupa :digits digit angka';
                        $messages[$field->field_name . '.regex'] = $field->field_label . ' format tidak valid';
                        $messages[$field->field_name . '.size'] = $field->field_label . ' harus :size karakter';
                    }
                }
            }

            // Always validate system fields
            $rules['jenjang_id'] = 'nullable|exists:jenjangs,id';
            $rules['kategori_id'] = 'nullable|exists:kategoris,id';
            $messages['jenjang_id.exists'] = 'Jenjang tidak valid';
            $messages['kategori_id.exists'] = 'Kategori tidak valid';

            // Validate
            $validator = Validator::make($request->all(), $rules, $messages);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validasi gagal',
                    'errors' => $validator->errors()
                ], 422);
            }

            // Eager load biodataFields untuk saveSantriData
            $user->load('biodataFields');

            // Update system fields yang penting untuk sistem (selalu hardcoded)
            $user->update([
                'jenjang_id' => $request->input('jenjang_id'),
                'kategori_id' => $request->input('kategori_id'),
            ]);

            // Save data dinamis (termasuk full_name, jenis_kelamin, phone jika ada di config)
            $this->saveSantriData($user, $allFields, $request);

            return response()->json([
                'success' => true,
                'message' => 'Data santri berhasil diupdate'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate data santri: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Save santri data dinamis (mirip dengan BiodataController)
     */
    private function saveSantriData(User $user, $fields, Request $request): void
    {
        // Get cached column list
        $usersColumns = $this->getUsersTableColumns();

        // List field yang sudah di-update di update system fields (jangan update lagi di sini)
        $alreadyUpdatedFields = ['jenjang_id', 'kategori_id'];

        $updateData = [];
        $biodataFields = [];
        $filePaths = []; // Store file paths untuk save setelah transaction

        DB::beginTransaction();

        try {
            foreach ($fields as $field) {
                if (!$field->is_visible) {
                    continue;
                }

                $dbField = BiodataFieldService::mapFieldToColumn($field->field_name);

                // Skip jika field sudah di-update di update system fields
                if (in_array($dbField, $alreadyUpdatedFields)) {
                    continue;
                }

                // Check if column exists in users table
                $shouldSaveToUsersTable = in_array($dbField, $usersColumns);

                // Handle file upload
                $validationRules = $field->validation_rules ?? [];
                $isMultiple = isset($validationRules['multiple']) && (
                    $validationRules['multiple'] === true ||
                    $validationRules['multiple'] === 'true' ||
                    $validationRules['multiple'] === 1 ||
                    $validationRules['multiple'] === '1'
                );
                $fileFieldName = $isMultiple ? $field->field_name . '[]' : $field->field_name;

                if ($field->field_type === 'file' && ($request->hasFile($field->field_name) || $request->hasFile($fileFieldName))) {
                    if ($isMultiple) {
                        // Handle multiple file upload
                        $files = $request->file($fileFieldName);
                        if (!$files) {
                            $files = $request->file($field->field_name);
                        }
                        if (!is_array($files)) {
                            $files = [$files];
                        }

                        $existingFiles = [];

                        // Get existing files (if any)
                        if ($shouldSaveToUsersTable) {
                            $existingValue = $user->$dbField ?? null;
                        } else {
                            $oldBiodataField = $user->biodataFields ? $user->biodataFields->where('field_name', $field->field_name)->first() : null;
                            $existingValue = $oldBiodataField ? $oldBiodataField->field_value : null;
                        }

                        // Parse existing files (could be JSON array or single string)
                        if ($existingValue) {
                            $decoded = json_decode($existingValue, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                $existingFiles = $decoded;
                            } else {
                                $existingFiles = [$existingValue];
                            }
                        }

                        // Store new files untuk save setelah transaction
                        $filePaths[$field->field_name] = [
                            'files' => $files,
                            'directory' => 'biodata/' . $user->id,
                            'dbField' => $dbField,
                            'shouldSaveToUsersTable' => $shouldSaveToUsersTable,
                            'existingFiles' => $existingFiles,
                            'isMultiple' => true
                        ];

                        // Save paths will be set after files are uploaded
                    } else {
                        // Handle single file upload
                        $file = $request->file($field->field_name);

                        // Generate unique filename
                        $filename = $field->field_name . '_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
                        $directory = 'biodata/' . $user->id;
                        $path = $directory . '/' . $filename;

                        // Store file path untuk save setelah transaction
                        $filePaths[$field->field_name] = [
                            'file' => $file,
                            'path' => $path,
                            'directory' => $directory,
                            'filename' => $filename,
                            'dbField' => $dbField,
                            'shouldSaveToUsersTable' => $shouldSaveToUsersTable
                        ];

                        // Get old path untuk delete setelah transaction sukses
                        if ($shouldSaveToUsersTable) {
                            $oldPath = $user->$dbField ?? null;
                        } else {
                            $oldBiodataField = $user->biodataFields ? $user->biodataFields->where('field_name', $field->field_name)->first() : null;
                            $oldPath = $oldBiodataField ? $oldBiodataField->field_value : null;
                        }

                        if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                            $filePaths[$field->field_name]['oldPath'] = $oldPath;
                        }

                        // Save path to appropriate table (dalam transaction)
                        if ($shouldSaveToUsersTable) {
                            $updateData[$dbField] = $path;
                        } else {
                            $biodataFields[$field->field_name] = $path;
                        }
                    }
                } else {
                    // Handle regular field - process if field is present in request (including empty string)
                    // Perbaikan: gunakan array_key_exists untuk detect field meski null/empty
                    if (array_key_exists($field->field_name, $request->all())) {
                        $value = $request->input($field->field_name);

                        // Serialize complex data (array/object)
                        if (is_array($value) || is_object($value)) {
                            $value = json_encode($value);
                        } else {
                            $value = $value ?? '';
                        }

                        // Save field (validasi sudah dilakukan sebelumnya)
                        // Jika field required dan kosong, validasi sudah gagal, jadi tidak akan sampai ke sini
                        // Jika field tidak required dan kosong, simpan untuk clear field
                        if ($shouldSaveToUsersTable) {
                            $updateData[$dbField] = $value;
                            // Simpan juga ke biodataFields untuk konsistensi (sama seperti BiodataController)
                            $biodataFields[$field->field_name] = $value;
                        } else {
                            $biodataFields[$field->field_name] = $value;
                        }
                    }
                }
            }

            // Update users table
            if (!empty($updateData)) {
                $user->update($updateData);
            }

            // Update/save biodata fields
            if (!empty($biodataFields)) {
                $this->fieldService->saveFields($user->id, $biodataFields);
            }

            DB::commit();

            // Save files setelah transaction sukses
            foreach ($filePaths as $fieldName => $fileInfo) {
                try {
                    // Create directory if not exists
                    if (!Storage::disk('public')->exists($fileInfo['directory'])) {
                        Storage::disk('public')->makeDirectory($fileInfo['directory']);
                    }

                    if (isset($fileInfo['isMultiple']) && $fileInfo['isMultiple']) {
                        // Handle multiple file upload
                        $uploadedPaths = [];
                        $existingFiles = $fileInfo['existingFiles'] ?? [];

                        foreach ($fileInfo['files'] as $file) {
                            // Generate unique filename
                            $filename = $fieldName . '_' . $user->id . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $path = $fileInfo['directory'] . '/' . $filename;

                            // Store file
                            Storage::disk('public')->putFileAs(
                                $fileInfo['directory'],
                                $file,
                                $filename
                            );
                            $uploadedPaths[] = $path;
                        }

                        // Merge with existing files (keep existing files)
                        $allFiles = array_merge($existingFiles, $uploadedPaths);
                        $allFiles = array_filter($allFiles); // Remove empty values
                        $allFiles = array_values($allFiles); // Re-index

                        // Save as JSON array
                        $fileValue = json_encode($allFiles);

                        if ($fileInfo['shouldSaveToUsersTable']) {
                            $user->update([$fileInfo['dbField'] => $fileValue]);
                        } else {
                            $this->fieldService->saveFields($user->id, [$fieldName => $fileValue]);
                        }
                    } else {
                        // Handle single file upload
                        // Store file
                        Storage::disk('public')->putFileAs(
                            $fileInfo['directory'],
                            $fileInfo['file'],
                            $fileInfo['filename']
                        );

                        // Path sudah disimpan dalam transaction, tidak perlu disimpan lagi di sini

                        // Delete old file if exists (setelah file baru tersimpan)
                        if (isset($fileInfo['oldPath']) && $fileInfo['oldPath']) {
                            if (Storage::disk('public')->exists($fileInfo['oldPath'])) {
                                Storage::disk('public')->delete($fileInfo['oldPath']);
                            }
                        }
                    }
                } catch (\Exception $e) {
                    // Log error tapi jangan throw - file upload gagal tidak harus rollback semua
                    Log::error("File upload failed after transaction: " . $e->getMessage(), [
                        'user_id' => $user->id,
                        'field_name' => $fieldName,
                        'path' => $fileInfo['path'] ?? 'multiple'
                    ]);

                    // Delete file yang sudah di-upload jika ada
                    if (isset($fileInfo['path']) && Storage::disk('public')->exists($fileInfo['path'])) {
                        Storage::disk('public')->delete($fileInfo['path']);
                    }
                }
            }

            // Clear cache
            \Illuminate\Support\Facades\Cache::forget("biodata_fields_user_{$user->id}");
            foreach ($biodataFields as $fieldName => $value) {
                \Illuminate\Support\Facades\Cache::forget("biodata_field_{$user->id}_{$fieldName}");
            }
        } catch (\Exception $e) {
            DB::rollBack();

            // Delete uploaded files if transaction failed
            foreach ($filePaths as $fileInfo) {
                if (Storage::disk('public')->exists($fileInfo['path'])) {
                    Storage::disk('public')->delete($fileInfo['path']);
                }
            }

            throw $e;
        }
    }

    /**
     * Get users table columns (cached)
     */
    private function getUsersTableColumns(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('users_table_columns', 3600, function () {
            return Schema::getColumnListing('users');
        });
    }


    /**
     * Delete all biodata files for a user
     */
    private function deleteUserBiodataFiles(User $user): void
    {
        try {
            // Get all biodata fields for this user
            $biodataFields = $user->biodataFields;

            if (!$biodataFields || $biodataFields->isEmpty()) {
                // No biodata fields, but still try to delete directory
                $biodataDir = 'biodata/' . $user->id;
                if (Storage::disk('public')->exists($biodataDir)) {
                    try {
                        Storage::disk('public')->deleteDirectory($biodataDir);
                    } catch (\Exception $e) {
                        Log::warning("Failed to delete biodata directory during user deletion", [
                            'directory' => $biodataDir,
                            'user_id' => $user->id,
                            'error' => $e->getMessage()
                        ]);
                    }
                }
                return;
            }

            foreach ($biodataFields as $biodataField) {
                $fieldValue = $biodataField->field_value;
                if (empty($fieldValue)) {
                    continue;
                }

                // Parse file paths (bisa JSON array atau single string)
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

                // Delete files
                foreach ($files as $filePath) {
                    if (!empty($filePath) && Storage::disk('public')->exists($filePath)) {
                        try {
                            Storage::disk('public')->delete($filePath);
                        } catch (\Exception $e) {
                            Log::warning("Failed to delete biodata file during user deletion", [
                                'file_path' => $filePath,
                                'user_id' => $user->id,
                                'field_name' => $biodataField->field_name,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                }
            }

            // Also delete biodata directory if exists
            $biodataDir = 'biodata/' . $user->id;
            if (Storage::disk('public')->exists($biodataDir)) {
                try {
                    Storage::disk('public')->deleteDirectory($biodataDir);
                } catch (\Exception $e) {
                    Log::warning("Failed to delete biodata directory during user deletion", [
                        'directory' => $biodataDir,
                        'user_id' => $user->id,
                        'error' => $e->getMessage()
                    ]);
                }
            }
        } catch (\Exception $e) {
            Log::error("Error deleting user biodata files", [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            // Don't throw - continue with user deletion even if file deletion fails
        }
    }

    /**
     * Delete all files from users table (photo, akte_kelahiran_path, dll)
     */
    private function deleteUserTableFiles(User $user): void
    {
        try {
            // List of file columns in users table
            $fileColumns = ['photo', 'akte_kelahiran_path'];

            foreach ($fileColumns as $column) {
                if (isset($user->$column) && !empty($user->$column)) {
                    $filePath = $user->$column;
                    if (Storage::disk('public')->exists($filePath)) {
                        try {
                            Storage::disk('public')->delete($filePath);
                        } catch (\Exception $e) {
                            Log::warning("Failed to delete user table file: {$filePath}", [
                                'user_id' => $user->id,
                                'column' => $column,
                                'error' => $e->getMessage()
                            ]);
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Error deleting user table files", [
                'user_id' => $user->id,
                'error' => $e->getMessage()
            ]);
            // Don't throw - continue with user deletion even if file deletion fails
        }
    }

    public function deleteSantri(Request $request)
    {
        try {
            $id = $request->input('id');
            $user = User::with(['role', 'biodataFields'])->findOrFail($id);

            // Check if user is actually a santri
            if ($user->role->name !== 'Santri') {
                return response()->json([
                    'success' => false,
                    'message' => 'User bukan santri'
                ], 400);
            }

            // Validasi akses jenjang untuk admin jenjang
            $this->authorizeJenjangAccess($user->jenjang_id, $request);

            // Use database transaction to delete all related data
            \DB::transaction(function () use ($user) {
                // Delete all files BEFORE deleting database records
                // 1. Delete biodata files
                $this->deleteUserBiodataFiles($user);

                // 2. Delete user files from users table (photo, akte_kelahiran_path, dll)
                $this->deleteUserTableFiles($user);

                // Delete database records
                // Delete all form answers
                $user->formAnswer()->delete();

                // Delete all wali data
                $user->wali()->delete();

                // Delete all biodata fields
                $user->biodataFields()->delete();

                // Delete all tagihan (keuangan)
                $user->tagihans()->delete();

                // Delete all keuangan data
                $user->keuangan()->delete();

                // Delete terms
                $user->terms()->delete();

                // Delete all referral codes
                $user->referralCodes()->delete();

                // Delete all referral relationships (both given and received)
                $user->referralsGiven()->delete();
                $user->referralsReceived()->delete();

                // Delete all referral rewards
                $user->referralRewards()->delete();

                // Delete all referral activities
                $user->referralActivities()->delete();

                // Finally, delete the user itself
                $user->delete();

                // Invalidate cache
                \Illuminate\Support\Facades\Cache::forget("biodata_fields_user_{$user->id}");
                \Illuminate\Support\Facades\Cache::forget("biodata_fields_{$user->id}");
                \Illuminate\Support\Facades\Cache::forget("users_table_columns");
            });

            return response()->json([
                'success' => true,
                'message' => 'Data santri dan semua data terkait berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data santri: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportCsv(Request $request)
    {
        try {
            // Set memory and time limits for large datasets
            ini_set('memory_limit', '512M');
            set_time_limit(300); // 5 minutes

            // Get filter parameters
            $filters = [
                'payment_status' => $request->get('payment_status'),
                'jenjang_id' => $request->get('jenjang_id'),
                'kategori_id' => $request->get('kategori_id'),
                'jenis_kelamin' => $request->get('jenis_kelamin'),
                'progress_step' => $request->get('progress_step'),
                'age_group' => $request->get('age_group'),
                'selected_columns' => $request->get('selected_columns', [])
            ];

            // Define available columns mapping
            $columnMapping = [
                'nik' => ['field' => 'nik', 'title' => 'NIK'],
                'full_name' => ['field' => 'full_name', 'title' => 'Nama Lengkap'],
                'jenis_kelamin' => ['field' => 'jenis_kelamin', 'title' => 'Jenis Kelamin'],
                'tempat_lahir' => ['field' => 'tempat_lahir', 'title' => 'Tempat Lahir'],
                'tanggal_lahir' => ['field' => 'tanggal_lahir', 'title' => 'Tanggal Lahir'],
                'nisn' => ['field' => 'nisn', 'title' => 'NISN'],
                'asal_sekolah' => ['field' => 'asal_sekolah', 'title' => 'Asal Sekolah'],
                'kab_kota' => ['field' => 'kab_kota', 'title' => 'Asal Daerah'],
                'tempat_tinggal' => ['field' => 'tempat_tinggal', 'title' => 'Tempat Tinggal'],
                'kewarganegaraan' => ['field' => 'kewarganegaraan', 'title' => 'Kewarganegaraan'],
                'saudara_kandung' => ['field' => 'saudara_kandung', 'title' => 'Saudara Kandung'],
                'saudara_tiri' => ['field' => 'saudara_tiri', 'title' => 'Saudara Tiri'],
                'anak_ke' => ['field' => 'anak_ke', 'title' => 'Anak Ke'],
                'berat_badan' => ['field' => 'berat_badan', 'title' => 'Berat Badan'],
                'tinggi_badan' => ['field' => 'tinggi_badan', 'title' => 'Tinggi Badan'],
                'golongan_darah' => ['field' => 'golongan_darah', 'title' => 'Golongan Darah'],
                'riwayat_penyakit' => ['field' => 'riwayat_penyakit', 'title' => 'Riwayat Penyakit'],
                'phone' => ['field' => 'phone', 'title' => 'No Handphone'],
                'email' => ['field' => 'email', 'title' => 'Email'],
                'jenjang' => ['field' => 'jenjang', 'title' => 'Daftar Ke Tingkat', 'relation' => 'jenjang.jenjang'],
                'kategori' => ['field' => 'kategori', 'title' => 'Kategori', 'relation' => 'kategori.kategori'],
                'payment_status' => ['field' => 'payment_status', 'title' => 'Status Pembayaran', 'computed' => true],
                'progress_percentage' => ['field' => 'progress_percentage', 'title' => 'Progress %', 'computed' => true],
                'created_at' => ['field' => 'created_at', 'title' => 'Tanggal Daftar'],
                'ayah_nama' => ['field' => 'ayah_nama', 'title' => 'Nama Ayah', 'relation' => 'wali', 'type' => 'ayah', 'subfield' => 'nama'],
                'ayah_pekerjaan' => ['field' => 'ayah_pekerjaan', 'title' => 'Pekerjaan Ayah', 'relation' => 'wali', 'type' => 'ayah', 'subfield' => 'pekerjaan'],
                'ayah_no_hp' => ['field' => 'ayah_no_hp', 'title' => 'No HP Ayah', 'relation' => 'wali', 'type' => 'ayah', 'subfield' => 'no_hp'],
                'ibu_nama' => ['field' => 'ibu_nama', 'title' => 'Nama Ibu', 'relation' => 'wali', 'type' => 'ibu', 'subfield' => 'nama'],
                'ibu_pekerjaan' => ['field' => 'ibu_pekerjaan', 'title' => 'Pekerjaan Ibu', 'relation' => 'wali', 'type' => 'ibu', 'subfield' => 'pekerjaan'],
                'ibu_no_hp' => ['field' => 'ibu_no_hp', 'title' => 'No HP Ibu', 'relation' => 'wali', 'type' => 'ibu', 'subfield' => 'no_hp'],
                'wali_nama' => ['field' => 'wali_nama', 'title' => 'Nama Wali', 'relation' => 'wali', 'type' => 'wali', 'subfield' => 'nama'],
                'wali_pekerjaan' => ['field' => 'wali_pekerjaan', 'title' => 'Pekerjaan Wali', 'relation' => 'wali', 'type' => 'wali', 'subfield' => 'pekerjaan'],
                'wali_no_hp' => ['field' => 'wali_no_hp', 'title' => 'No HP Wali', 'relation' => 'wali', 'type' => 'wali', 'subfield' => 'no_hp'],
                'nomor_pendaftaran' => ['field' => 'nomor_pendaftaran', 'title' => 'No Pendaftaran', 'relation' => 'nomorPendaftaran.nomor'],
                'age_group' => ['field' => 'age_group', 'title' => 'Kelompok Usia', 'relation' => 'userAgeGroup.age_group']
            ];

            // Determine which columns to export
            $selectedColumns = !empty($filters['selected_columns']) ? $filters['selected_columns'] :
                ['nik', 'full_name', 'jenis_kelamin', 'asal_sekolah', 'jenjang', 'kategori', 'payment_status', 'progress_percentage', 'created_at', 'phone'];

            // Generate filename with timestamp
            $filename = 'data_santri_' . date('Y-m-d_H-i-s') . '.csv';

            // Get filtered data
            $users = User::whereHas('role', function ($query) {
                $query->where('name', 'Santri');
            })
                ->with(['jenjang', 'kategori', 'wali', 'tagihans', 'nomorPendaftaran', 'userAgeGroup']);

            // Apply jenjang filter for Admin Jenjang (auto-filter)
            $users = $this->applyJenjangFilter($users);

            // Apply filters
            if (!empty($filters['payment_status'])) {
                if ($filters['payment_status'] === 'lunas') {
                    $users->whereHas('tagihans', function ($query) {
                        $query->where('item_type', 'formulir')
                            ->whereIn('status', ['paid', 'settlement']);
                    });
                } elseif ($filters['payment_status'] === 'belum_bayar') {
                    $users->whereDoesntHave('tagihans', function ($query) {
                        $query->where('item_type', 'formulir')
                            ->whereIn('status', ['paid', 'settlement']);
                    });
                }
            }

            // Apply jenjang filter if provided (admin jenjang tidak boleh filter ke jenjang lain)
            $adminJenjangId = $this->getAdminJenjangId($request);
            if (!empty($filters['jenjang_id'])) {
                // Jika admin jenjang, hanya izinkan filter ke jenjang mereka
                if ($adminJenjangId && $filters['jenjang_id'] != $adminJenjangId) {
                    // Ignore filter yang tidak sesuai dengan assigned jenjang
                    $filters['jenjang_id'] = $adminJenjangId;
                }
                $users->where('jenjang_id', $filters['jenjang_id']);
            }

            if (!empty($filters['kategori_id'])) {
                $users->where('kategori_id', $filters['kategori_id']);
            }

            if (!empty($filters['jenis_kelamin'])) {
                $users->where('jenis_kelamin', $filters['jenis_kelamin']);
            }

            if (!empty($filters['age_group'])) {
                $users->whereHas('userAgeGroup', function ($query) use ($filters) {
                    $query->where('age_group', $filters['age_group']);
                });
            }

            if (!empty($filters['progress_step'])) {
                $allUsers = $users->get();
                $filteredUserIds = [];

                foreach ($allUsers as $user) {
                    $stepsInfo = ProgressHelper::getAllStepsInfo($user);
                    $filterMatch = false;

                    switch ($filters['progress_step']) {
                        case 'registration':
                            $filterMatch = $stepsInfo[0]['completed'];
                            break;
                        case 'payment':
                            $filterMatch = $stepsInfo[1]['completed'];
                            break;
                        case 'biodata_anak':
                            $filterMatch = $stepsInfo[2]['completed'];
                            break;
                        case 'biodata_ortu':
                            $filterMatch = $stepsInfo[3]['completed'];
                            break;
                        case 'form_keuangan':
                            $filterMatch = $stepsInfo[4]['completed'];
                            break;
                        case 'kesiapan':
                            $filterMatch = $stepsInfo[5]['completed'];
                            break;
                        case 'survey':
                            $filterMatch = $stepsInfo[6]['completed'];
                            break;
                        case 'all_completed':
                            $filterMatch = $stepsInfo[6]['completed'];
                            break;
                        case 'not_started':
                            $filterMatch = !$stepsInfo[0]['completed'];
                            break;
                    }

                    if ($filterMatch) {
                        $filteredUserIds[] = $user->id;
                    }
                }

                if (!empty($filteredUserIds)) {
                    $users->whereIn('id', $filteredUserIds);
                } else {
                    $users->where('id', 0);
                }
            }

            // Check if dataset is large and optimize accordingly
            $totalCount = $users->count();
            $isLargeDataset = $totalCount > 200;

            $users = $users->get();

            // Create CSV content
            $csvContent = '';

            // Add BOM for UTF-8 support in Excel
            $csvContent .= "\xEF\xBB\xBF";

            // Build headers
            $headers = ['No'];
            foreach ($selectedColumns as $columnKey) {
                if (isset($columnMapping[$columnKey])) {
                    $headers[] = $columnMapping[$columnKey]['title'];
                }
            }

            // Add headers to CSV
            $csvContent .= $this->arrayToCsv($headers) . "\n";

            // Add data rows
            foreach ($users as $index => $user) {
                // Get computed values once per user
                $percentage = ProgressHelper::getProgressPercentage($user);
                $paymentStatus = ProgressHelper::getPaymentStatus($user);

                // Get wali data efficiently
                $ayah = $user->wali->where('type', 'ayah')->first();
                $ibu = $user->wali->where('type', 'ibu')->first();
                $wali = $user->wali->where('type', 'wali')->first();

                // Build row data
                $rowData = [$index + 1]; // Row number

                foreach ($selectedColumns as $columnKey) {
                    if (isset($columnMapping[$columnKey])) {
                        $value = $this->getColumnValue($user, $columnMapping[$columnKey], $percentage, $paymentStatus, $ayah, $ibu, $wali);
                        $rowData[] = $value;
                    }
                }

                // Add row to CSV
                $csvContent .= $this->arrayToCsv($rowData) . "\n";
            }

            // Set headers for download
            return response($csvContent, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0'
            ]);
        } catch (\Exception $e) {
            // Log the error for debugging
            \Log::error('Export CSV Error: ' . $e->getMessage());

            // Return error response
            return response()->json([
                'success' => false,
                'message' => 'Gagal export data: ' . $e->getMessage()
            ], 500);
        }
    }

    public function exportExcel(Request $request)
    {
        try {
            // Set memory and time limits for large datasets
            ini_set('memory_limit', '512M');
            set_time_limit(300); // 5 minutes

            // Get filter parameters
            $filters = [
                'payment_status' => $request->get('payment_status'),
                'jenjang_id' => $request->get('jenjang_id'),
                'kategori_id' => $request->get('kategori_id'),
                'jenis_kelamin' => $request->get('jenis_kelamin'),
                'progress_step' => $request->get('progress_step'),
                'age_group' => $request->get('age_group'),
                'selected_columns' => $request->get('selected_columns', [])
            ];

            // Define available columns mapping (same as CSV)
            $columnMapping = [
                'nik' => ['field' => 'nik', 'title' => 'NIK'],
                'full_name' => ['field' => 'full_name', 'title' => 'Nama Lengkap'],
                'jenis_kelamin' => ['field' => 'jenis_kelamin', 'title' => 'Jenis Kelamin'],
                'tempat_lahir' => ['field' => 'tempat_lahir', 'title' => 'Tempat Lahir'],
                'tanggal_lahir' => ['field' => 'tanggal_lahir', 'title' => 'Tanggal Lahir'],
                'nisn' => ['field' => 'nisn', 'title' => 'NISN'],
                'asal_sekolah' => ['field' => 'asal_sekolah', 'title' => 'Asal Sekolah'],
                'kab_kota' => ['field' => 'kab_kota', 'title' => 'Asal Daerah'],
                'tempat_tinggal' => ['field' => 'tempat_tinggal', 'title' => 'Tempat Tinggal'],
                'kewarganegaraan' => ['field' => 'kewarganegaraan', 'title' => 'Kewarganegaraan'],
                'saudara_kandung' => ['field' => 'saudara_kandung', 'title' => 'Saudara Kandung'],
                'saudara_tiri' => ['field' => 'saudara_tiri', 'title' => 'Saudara Tiri'],
                'anak_ke' => ['field' => 'anak_ke', 'title' => 'Anak Ke'],
                'berat_badan' => ['field' => 'berat_badan', 'title' => 'Berat Badan'],
                'tinggi_badan' => ['field' => 'tinggi_badan', 'title' => 'Tinggi Badan'],
                'golongan_darah' => ['field' => 'golongan_darah', 'title' => 'Golongan Darah'],
                'riwayat_penyakit' => ['field' => 'riwayat_penyakit', 'title' => 'Riwayat Penyakit'],
                'phone' => ['field' => 'phone', 'title' => 'No Handphone'],
                'email' => ['field' => 'email', 'title' => 'Email'],
                'jenjang' => ['field' => 'jenjang', 'title' => 'Daftar Ke Tingkat', 'relation' => 'jenjang.jenjang'],
                'kategori' => ['field' => 'kategori', 'title' => 'Kategori', 'relation' => 'kategori.kategori'],
                'payment_status' => ['field' => 'payment_status', 'title' => 'Status Pembayaran', 'computed' => true],
                'progress_percentage' => ['field' => 'progress_percentage', 'title' => 'Progress %', 'computed' => true],
                'created_at' => ['field' => 'created_at', 'title' => 'Tanggal Daftar'],
                'ayah_nama' => ['field' => 'ayah_nama', 'title' => 'Nama Ayah', 'relation' => 'wali', 'type' => 'ayah', 'subfield' => 'nama'],
                'ayah_pekerjaan' => ['field' => 'ayah_pekerjaan', 'title' => 'Pekerjaan Ayah', 'relation' => 'wali', 'type' => 'ayah', 'subfield' => 'pekerjaan'],
                'ayah_no_hp' => ['field' => 'ayah_no_hp', 'title' => 'No HP Ayah', 'relation' => 'wali', 'type' => 'ayah', 'subfield' => 'no_hp'],
                'ibu_nama' => ['field' => 'ibu_nama', 'title' => 'Nama Ibu', 'relation' => 'wali', 'type' => 'ibu', 'subfield' => 'nama'],
                'ibu_pekerjaan' => ['field' => 'ibu_pekerjaan', 'title' => 'Pekerjaan Ibu', 'relation' => 'wali', 'type' => 'ibu', 'subfield' => 'pekerjaan'],
                'ibu_no_hp' => ['field' => 'ibu_no_hp', 'title' => 'No HP Ibu', 'relation' => 'wali', 'type' => 'ibu', 'subfield' => 'no_hp'],
                'wali_nama' => ['field' => 'wali_nama', 'title' => 'Nama Wali', 'relation' => 'wali', 'type' => 'wali', 'subfield' => 'nama'],
                'wali_pekerjaan' => ['field' => 'wali_pekerjaan', 'title' => 'Pekerjaan Wali', 'relation' => 'wali', 'type' => 'wali', 'subfield' => 'pekerjaan'],
                'wali_no_hp' => ['field' => 'wali_no_hp', 'title' => 'No HP Wali', 'relation' => 'wali', 'type' => 'wali', 'subfield' => 'no_hp'],
                'nomor_pendaftaran' => ['field' => 'nomor_pendaftaran', 'title' => 'No Pendaftaran', 'relation' => 'nomorPendaftaran.nomor'],
                'age_group' => ['field' => 'age_group', 'title' => 'Kelompok Usia', 'relation' => 'userAgeGroup.age_group']
            ];

            // Determine which columns to export
            $selectedColumns = !empty($filters['selected_columns']) ? $filters['selected_columns'] :
                ['nik', 'full_name', 'jenis_kelamin', 'asal_sekolah', 'jenjang', 'kategori', 'payment_status', 'progress_percentage', 'created_at', 'phone'];

            // Generate filename with timestamp
            $filename = 'data_santri_' . date('Y-m-d_H-i-s') . '.xlsx';

            // Build query
            $usersQuery = User::whereHas('role', function ($query) {
                $query->where('name', 'Santri');
            })
                ->with(['jenjang', 'kategori', 'wali', 'tagihans', 'nomorPendaftaran', 'userAgeGroup']);

            // Apply jenjang filter for Admin Jenjang (auto-filter)
            $usersQuery = $this->applyJenjangFilter($usersQuery);

            // Apply filters (same logic as CSV export)
            if (!empty($filters['payment_status'])) {
                if ($filters['payment_status'] === 'lunas') {
                    $usersQuery->whereHas('tagihans', function ($query) {
                        $query->where('item_type', 'formulir')
                            ->whereIn('status', ['paid', 'settlement']);
                    });
                } elseif ($filters['payment_status'] === 'belum_bayar') {
                    $usersQuery->whereDoesntHave('tagihans', function ($query) {
                        $query->where('item_type', 'formulir')
                            ->whereIn('status', ['paid', 'settlement']);
                    });
                }
            }

            // Apply jenjang filter if provided
            $adminJenjangId = $this->getAdminJenjangId($request);
            if (!empty($filters['jenjang_id'])) {
                if ($adminJenjangId && $filters['jenjang_id'] != $adminJenjangId) {
                    $filters['jenjang_id'] = $adminJenjangId;
                }
                $usersQuery->where('jenjang_id', $filters['jenjang_id']);
            }

            if (!empty($filters['kategori_id'])) {
                $usersQuery->where('kategori_id', $filters['kategori_id']);
            }

            if (!empty($filters['jenis_kelamin'])) {
                $usersQuery->where('jenis_kelamin', $filters['jenis_kelamin']);
            }

            if (!empty($filters['age_group'])) {
                $usersQuery->whereHas('userAgeGroup', function ($query) use ($filters) {
                    $query->where('age_group', $filters['age_group']);
                });
            }

            if (!empty($filters['progress_step'])) {
                $allUsers = $usersQuery->get();
                $filteredUserIds = [];

                foreach ($allUsers as $user) {
                    $stepsInfo = ProgressHelper::getAllStepsInfo($user);
                    $filterMatch = false;

                    switch ($filters['progress_step']) {
                        case 'registration':
                            $filterMatch = $stepsInfo[0]['completed'];
                            break;
                        case 'payment':
                            $filterMatch = $stepsInfo[1]['completed'];
                            break;
                        case 'biodata_anak':
                            $filterMatch = $stepsInfo[2]['completed'];
                            break;
                        case 'biodata_ortu':
                            $filterMatch = $stepsInfo[3]['completed'];
                            break;
                        case 'form_keuangan':
                            $filterMatch = $stepsInfo[4]['completed'];
                            break;
                        case 'kesiapan':
                            $filterMatch = $stepsInfo[5]['completed'];
                            break;
                        case 'survey':
                            $filterMatch = $stepsInfo[6]['completed'];
                            break;
                        case 'all_completed':
                            $filterMatch = $stepsInfo[6]['completed'];
                            break;
                        case 'not_started':
                            $filterMatch = !$stepsInfo[0]['completed'];
                            break;
                    }

                    if ($filterMatch) {
                        $filteredUserIds[] = $user->id;
                    }
                }

                if (!empty($filteredUserIds)) {
                    $usersQuery->whereIn('id', $filteredUserIds);
                } else {
                    $usersQuery->where('id', 0);
                }
            }

            // Check dataset size for chunking strategy
            $totalCount = $usersQuery->count();
            $chunkSize = $totalCount > 1000 ? 500 : 1000; // Use smaller chunks for very large datasets

            // Create spreadsheet
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Data Santri');

            // Build headers
            $headers = ['No'];
            foreach ($selectedColumns as $columnKey) {
                if (isset($columnMapping[$columnKey])) {
                    $headers[] = $columnMapping[$columnKey]['title'];
                }
            }

            // Set headers with styling
            $headerRow = 1;
            $col = 1; // Start with column index 1 (A = 1)
            // Calculate last header column using PhpSpreadsheet's coordinate method
            $lastHeaderCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));

            foreach ($headers as $header) {
                $sheet->setCellValueByColumnAndRow($col, $headerRow, $header);
                $col++;
            }

            // Style header row - use pre-calculated last column
            $headerRange = 'A1:' . $lastHeaderCol . '1';
            $sheet->getStyle($headerRange)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '4472C4'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
            ]);

            // Set column widths
            for ($colIndex = 1; $colIndex <= count($headers); $colIndex++) {
                $sheet->getColumnDimensionByColumn($colIndex)->setAutoSize(true);
            }

            // Calculate last column index - use same calculation as headers for consistency
            // This ensures $lastCol matches the actual number of columns in headers
            $lastCol = $lastHeaderCol; // Use the same value as header calculation

            // Determine NIK column letter for text formatting
            $nikColumnLetter = null;
            $colIndex = 1; // Start from 1 (column A is for "No")
            foreach ($selectedColumns as $columnKey) {
                $colIndex++; // Increment first because "No" is in column A
                if ($columnKey === 'nik') {
                    $nikColumnLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($colIndex);
                    break;
                }
            }

            // Set NIK column format as text if NIK is selected
            if ($nikColumnLetter) {
                $sheet->getStyle($nikColumnLetter . ':' . $nikColumnLetter)->getNumberFormat()
                    ->setFormatCode(\PhpOffice\PhpSpreadsheet\Style\NumberFormat::FORMAT_TEXT);
            }

            // Process data in chunks for memory efficiency
            $row = 2;
            $userIndex = 0;

            // Use chunking for large datasets
            $usersQuery->chunk($chunkSize, function ($users) use ($sheet, $selectedColumns, $columnMapping, &$row, &$userIndex, $lastCol) {
                foreach ($users as $user) {
                    // Get computed values once per user
                    $percentage = ProgressHelper::getProgressPercentage($user);
                    $paymentStatus = ProgressHelper::getPaymentStatus($user);

                    // Get wali data efficiently
                    $ayah = $user->wali->where('type', 'ayah')->first();
                    $ibu = $user->wali->where('type', 'ibu')->first();
                    $wali = $user->wali->where('type', 'wali')->first();

                    // Build row data
                    $col = 1; // Start with column index 1 (A = 1)
                    $sheet->setCellValueByColumnAndRow($col, $row, ++$userIndex);
                    $col++;

                    foreach ($selectedColumns as $columnKey) {
                        if (isset($columnMapping[$columnKey])) {
                            $value = $this->getColumnValue($user, $columnMapping[$columnKey], $percentage, $paymentStatus, $ayah, $ibu, $wali);

                            // Set NIK as text explicitly to preserve leading zeros
                            if ($columnKey === 'nik') {
                                $sheet->setCellValueExplicitByColumnAndRow($col, $row, (string)$value, DataType::TYPE_STRING);
                            } else {
                                $sheet->setCellValueByColumnAndRow($col, $row, $value);
                            }
                            $col++;
                        }
                    }

                    // Apply borders to row
                    $sheet->getStyle('A' . $row . ':' . $lastCol . $row)->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                            ],
                        ],
                    ]);

                    // Alternate row colors for better readability
                    if ($row % 2 == 0) {
                        $sheet->getStyle('A' . $row . ':' . $lastCol . $row)->applyFromArray([
                            'fill' => [
                                'fillType' => Fill::FILL_SOLID,
                                'startColor' => ['rgb' => 'F2F2F2'],
                            ],
                        ]);
                    }

                    $row++;
                }
            });

            // Freeze header row
            $sheet->freezePane('A2');

            // Create writer and output
            $writer = new Xlsx($spreadsheet);

            // Use temporary file for large datasets
            $tempFile = tempnam(sys_get_temp_dir(), 'excel_export_');
            $writer->save($tempFile);

            // Stream file to browser
            return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            // Log the error for debugging
            \Log::error('Export Excel Error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());

            // Return error response
            return response()->json([
                'success' => false,
                'message' => 'Gagal export data: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Convert array to CSV format
     */
    private function arrayToCsv($data)
    {
        $output = fopen('php://temp', 'r+');
        fputcsv($output, $data);
        rewind($output);
        $csv = stream_get_contents($output);
        fclose($output);
        return rtrim($csv, "\n");
    }

    /**
     * Get column value based on mapping configuration
     */
    private function getColumnValue($user, $columnConfig, $percentage, $paymentStatus, $ayah, $ibu, $wali)
    {
        // Handle computed fields
        if (isset($columnConfig['computed'])) {
            switch ($columnConfig['field']) {
                case 'payment_status':
                    return $paymentStatus;
                case 'progress_percentage':
                    return $percentage . '%';
                default:
                    return '';
            }
        }

        // Handle relation fields
        if (isset($columnConfig['relation'])) {
            if (isset($columnConfig['type']) && isset($columnConfig['subfield'])) {
                // Handle wali data
                $waliData = null;
                switch ($columnConfig['type']) {
                    case 'ayah':
                        $waliData = $ayah;
                        break;
                    case 'ibu':
                        $waliData = $ibu;
                        break;
                    case 'wali':
                        $waliData = $wali;
                        break;
                }
                return $waliData ? $waliData->{$columnConfig['subfield']} : '';
            } else {
                // Handle other relations
                $relation = $columnConfig['relation'];
                if (strpos($relation, '.') !== false) {
                    list($relationName, $field) = explode('.', $relation);
                    return $user->{$relationName} ? $user->{$relationName}->{$field} : '';
                }
            }
        }

        // Handle date formatting
        if ($columnConfig['field'] === 'created_at') {
            return $user->created_at ? $user->created_at->format('d/m/Y H:i') : '';
        }

        if ($columnConfig['field'] === 'tanggal_lahir') {
            return $user->tanggal_lahir ? date('d/m/Y', strtotime($user->tanggal_lahir)) : '';
        }

        // Handle regular fields
        return $user->{$columnConfig['field']} ?? '';
    }
}
