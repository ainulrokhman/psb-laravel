<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ParentReadinessForm;
use App\Models\ParentReadinessTemplate;
use App\Models\User;
use App\Models\Jenjang;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class ParentReadinessController extends Controller
{
    use JenjangFilterable;
    /**
     * Display a listing of parent readiness forms
     */
    public function index()
    {
        $adminJenjangId = $this->getAdminJenjangId();

        // Filter forms by jenjang for admin jenjang
        $formsQuery = ParentReadinessForm::with(['user.wali', 'reviewer'])
            ->where('form_type', ParentReadinessForm::FORM_TYPE_PARENT_READINESS);

        if ($adminJenjangId) {
            $formsQuery->whereHas('user', function ($q) use ($adminJenjangId) {
                $q->where('jenjang_id', $adminJenjangId);
            });
        }

        $forms = $formsQuery->orderBy('created_at', 'desc')->paginate(20);

        // Get jenjangs with their templates
        $jenjangsQuery = Jenjang::with('jenjangKategori')
            ->with('parentReadinessTemplate')
            ->orderBy('jenjang_kategori_id')
            ->orderBy('jenjang');

        // Filter jenjangs for admin jenjang
        if ($adminJenjangId) {
            $jenjangsQuery->where('id', $adminJenjangId);
        }

        $jenjangs = $jenjangsQuery->get();

        return view('admin.parent-readiness.index', compact('forms', 'jenjangs', 'adminJenjangId'));
    }

    /**
     * Show the specified form
     */
    public function show($id)
    {
        $form = ParentReadinessForm::with(['user.wali', 'reviewer'])
            ->where('form_type', ParentReadinessForm::FORM_TYPE_PARENT_READINESS)
            ->findOrFail($id);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $form->user->jenjang_id != $adminJenjangId) {
            abort(403, 'Anda tidak memiliki akses ke form ini.');
        }

        return view('admin.parent-readiness.show', compact('form'));
    }

    /**
     * Update form status and add admin notes
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,submitted,approved,rejected',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $form = ParentReadinessForm::with('user')->findOrFail($id);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $form->user->jenjang_id != $adminJenjangId) {
            abort(403, 'Anda tidak memiliki akses ke form ini.');
        }

        $form->update([
            'status' => $request->status,
            'admin_notes' => $request->admin_notes,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Status form berhasil diperbarui!');
    }

    /**
     * Download original PDF
     */
    public function downloadOriginal($id)
    {
        $form = ParentReadinessForm::with('user')->findOrFail($id);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $form->user->jenjang_id != $adminJenjangId) {
            abort(403, 'Anda tidak memiliki akses ke form ini.');
        }

        if (!$form->original_pdf_path) {
            abort(404, 'Original PDF not found');
        }

        return response()->download(storage_path('app/public/' . $form->original_pdf_path));
    }

    /**
     * Download signed PDF
     */
    public function downloadSigned($id)
    {
        $form = ParentReadinessForm::with('user')->findOrFail($id);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $form->user->jenjang_id != $adminJenjangId) {
            abort(403, 'Anda tidak memiliki akses ke form ini.');
        }

        if (!$form->signed_pdf_path) {
            abort(404, 'Signed PDF not found');
        }

        return response()->download(storage_path('app/public/' . $form->signed_pdf_path));
    }

    /**
     * View original PDF in browser
     */
    public function viewOriginal($id)
    {
        $form = ParentReadinessForm::with('user')->findOrFail($id);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $form->user->jenjang_id != $adminJenjangId) {
            abort(403, 'Anda tidak memiliki akses ke form ini.');
        }

        if (!$form->original_pdf_path) {
            abort(404, 'Original PDF not found');
        }

        return response()->file(storage_path('app/public/' . $form->original_pdf_path));
    }

    /**
     * View signed PDF in browser
     */
    public function viewSigned($id)
    {
        $form = ParentReadinessForm::with('user')->findOrFail($id);

        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $form->user->jenjang_id != $adminJenjangId) {
            abort(403, 'Anda tidak memiliki akses ke form ini.');
        }

        if (!$form->signed_pdf_path) {
            abort(404, 'Signed PDF not found');
        }

        return response()->file(storage_path('app/public/' . $form->signed_pdf_path));
    }

    /**
     * Upload PDF template for specific jenjang
     */
    public function uploadTemplate(Request $request)
    {
        $request->validate([
            'jenjang_id' => 'required|exists:jenjangs,id',
            'template_pdf' => 'required|file|mimes:pdf|max:10240', // Max 10MB
            'description' => 'nullable|string|max:500',
        ]);

        // Check access for admin jenjang - only super admin can upload templates
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId) {
            abort(403, 'Anda tidak memiliki akses untuk mengupload template. Hanya Super Admin yang dapat mengupload template.');
        }

        $jenjang = Jenjang::findOrFail($request->jenjang_id);

        // Create template directory if not exists
        Storage::disk('public')->makeDirectory('parent-readiness-forms/templates');

        // Store template PDF
        $file = $request->file('template_pdf');
        $originalFilename = $file->getClientOriginalName();
        $extension = $file->getClientOriginalExtension();
        $filename = 'template_' . $jenjang->id . '_' . time() . '.' . $extension;
        $path = 'parent-readiness-forms/templates/' . $filename;

        // Delete old template file if exists
        $existingTemplate = ParentReadinessTemplate::where('jenjang_id', $jenjang->id)->first();
        if ($existingTemplate && $existingTemplate->template_path) {
            if (Storage::disk('public')->exists($existingTemplate->template_path)) {
                Storage::disk('public')->delete($existingTemplate->template_path);
            }
        }

        // Store new template
        $file->storeAs('public/parent-readiness-forms/templates', $filename);

        // Create or update template record
        ParentReadinessTemplate::updateOrCreate(
            ['jenjang_id' => $jenjang->id],
            [
                'template_path' => $path,
                'original_filename' => $originalFilename,
                'description' => $request->description,
                'is_active' => true,
            ]
        );

        return redirect()->back()->with('success', 'Template PDF untuk jenjang ' . $jenjang->jenjang . ' berhasil diupload!');
    }

    /**
     * Download PDF template for specific jenjang
     */
    public function downloadTemplate($jenjangId)
    {
        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            abort(403, 'Anda tidak memiliki akses ke template jenjang ini.');
        }

        $template = ParentReadinessTemplate::where('jenjang_id', $jenjangId)
            ->where('is_active', true)
            ->first();

        if (!$template || !$template->fileExists()) {
            abort(404, 'Template PDF tidak ditemukan untuk jenjang ini');
        }

        return response()->download($template->getFullPath(), $template->original_filename ?? 'template.pdf');
    }

    /**
     * View PDF template for specific jenjang
     */
    public function viewTemplate($jenjangId)
    {
        // Check access for admin jenjang
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId && $jenjangId != $adminJenjangId) {
            abort(403, 'Anda tidak memiliki akses ke template jenjang ini.');
        }

        $template = ParentReadinessTemplate::where('jenjang_id', $jenjangId)
            ->where('is_active', true)
            ->first();

        if (!$template || !$template->fileExists()) {
            abort(404, 'Template PDF tidak ditemukan untuk jenjang ini');
        }

        return response()->file($template->getFullPath());
    }

    /**
     * Delete template for specific jenjang
     */
    public function deleteTemplate($jenjangId)
    {
        // Check access for admin jenjang - only super admin can delete templates
        $adminJenjangId = $this->getAdminJenjangId();
        if ($adminJenjangId) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus template. Hanya Super Admin yang dapat menghapus template.');
        }

        $template = ParentReadinessTemplate::where('jenjang_id', $jenjangId)->first();

        if (!$template) {
            return redirect()->back()->with('error', 'Template tidak ditemukan');
        }

        // Delete file
        if ($template->template_path && Storage::disk('public')->exists($template->template_path)) {
            Storage::disk('public')->delete($template->template_path);
        }

        // Delete record
        $template->delete();

        return redirect()->back()->with('success', 'Template berhasil dihapus');
    }

    /**
     * Get forms data for DataTable
     */
    public function getData(Request $request)
    {
        $adminJenjangId = $this->getAdminJenjangId();

        $query = ParentReadinessForm::with(['user.wali', 'reviewer'])
            ->where('form_type', ParentReadinessForm::FORM_TYPE_PARENT_READINESS);

        // Filter by jenjang for admin jenjang
        if ($adminJenjangId) {
            $query->whereHas('user', function ($q) use ($adminJenjangId) {
                $q->where('jenjang_id', $adminJenjangId);
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status !== '') {
            $query->where('status', $request->status);
        }

        // Search
        if ($request->has('search') && $request->search !== '') {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $forms = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'data' => $forms->map(function ($form) {
                // Get parent names from wali table
                $ayah = $form->user->wali->where('type', 'ayah')->first();
                $ibu = $form->user->wali->where('type', 'ibu')->first();

                return [
                    'id' => $form->id,
                    'user_name' => $form->user->full_name,
                    'user_phone' => $form->user->phone,
                    'ayah_name' => $ayah ? $ayah->name : '-',
                    'ibu_name' => $ibu ? $ibu->name : '-',
                    'status' => $form->status,
                    'status_badge' => $form->getStatusBadgeClass(),
                    'submitted_at' => $form->submitted_at ? $form->submitted_at->format('d/m/Y H:i') : '-',
                    'reviewed_at' => $form->reviewed_at ? $form->reviewed_at->format('d/m/Y H:i') : '-',
                    'reviewer' => $form->reviewer ? $form->reviewer->full_name : '-',
                    'has_original' => !is_null($form->original_pdf_path),
                    'has_signed' => !is_null($form->signed_pdf_path),
                    'created_at' => $form->created_at->format('d/m/Y H:i'),
                ];
            })
        ]);
    }

    /**
     * Bulk update status
     */
    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'form_ids' => 'required|array',
            'form_ids.*' => 'exists:parent_readiness_forms,id',
            'status' => 'required|in:pending,submitted,approved,rejected',
            'admin_notes' => 'nullable|string|max:1000',
        ]);

        $adminJenjangId = $this->getAdminJenjangId();

        $query = ParentReadinessForm::whereIn('id', $request->form_ids);

        // Filter by jenjang for admin jenjang
        if ($adminJenjangId) {
            $query->whereHas('user', function ($q) use ($adminJenjangId) {
                $q->where('jenjang_id', $adminJenjangId);
            });
        }

        $updated = $query->update([
            'status' => $request->status,
            'admin_notes' => $request->admin_notes,
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => "Berhasil memperbarui {$updated} form",
        ]);
    }
}
