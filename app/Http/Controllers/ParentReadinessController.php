<?php

namespace App\Http\Controllers;

use App\Models\ParentReadinessForm;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ParentReadinessController extends Controller
{
    /**
     * Display the parent readiness form
     */
    public function index()
    {
        $sessionUser = session('user');
        $user = null;

        if ($sessionUser) {
            $user = \App\Models\User::where('id', $sessionUser->id)->first();
        }

        if (!$user) {
            return redirect('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        // Check if user already has a form
        $existingForm = ParentReadinessForm::where('user_id', $user->id)
            ->where('form_type', ParentReadinessForm::FORM_TYPE_PARENT_READINESS)
            ->first();

        return view('parent-readiness.index', compact('existingForm', 'user'));
    }

    /**
     * Download the original PDF form (static file from admin)
     */
    public function downloadForm()
    {
        $sessionUser = session('user');
        $user = null;

        if ($sessionUser) {
            $user = \App\Models\User::where('id', $sessionUser->id)->first();
        }

        if (!$user) {
            return redirect('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        // Check if user already has a form
        $existingForm = ParentReadinessForm::where('user_id', $user->id)
            ->where('form_type', ParentReadinessForm::FORM_TYPE_PARENT_READINESS)
            ->first();

        // Get template based on user's jenjang
        $jenjang = $user->jenjang;
        
        if (!$jenjang) {
            return redirect()->back()->with('error', 'Jenjang tidak ditemukan. Silakan hubungi admin.');
        }

        $template = \App\Models\ParentReadinessTemplate::where('jenjang_id', $jenjang->id)
            ->where('is_active', true)
            ->first();

        if (!$template || !$template->fileExists()) {
            return redirect()->back()->with('error', 'Form PDF untuk jenjang ' . $jenjang->jenjang . ' belum tersedia. Silakan hubungi admin.');
        }

        $templatePath = $template->template_path;

        // Create or update form record with template path
        if ($existingForm) {
            $existingForm->update([
                'original_pdf_path' => $templatePath,
                'status' => ParentReadinessForm::STATUS_PENDING,
            ]);
        } else {
            ParentReadinessForm::create([
                'user_id' => $user->id,
                'form_type' => ParentReadinessForm::FORM_TYPE_PARENT_READINESS,
                'original_pdf_path' => $templatePath,
                'status' => ParentReadinessForm::STATUS_PENDING,
            ]);
        }

        return response()->download(storage_path('app/public/' . $templatePath), $template->original_filename ?? 'form_kesiapan_orang_tua.pdf');
    }

    /**
     * Upload signed PDF form or image
     */
    public function uploadSignedForm(Request $request)
    {
        $request->validate([
            'signed_pdf' => 'required|file|mimes:pdf,jpg,jpeg,png,gif,webp|max:10240', // Max 10MB
        ]);

        $sessionUser = session('user');
        $user = null;

        if ($sessionUser) {
            $user = \App\Models\User::where('id', $sessionUser->id)->first();
        }

        if (!$user) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Silakan login terlebih dahulu.'
                ], 401);
            }
            return redirect('/login')->with('error', 'Silakan login terlebih dahulu.');
        }

        // Find existing form
        $form = ParentReadinessForm::where('user_id', $user->id)
            ->where('form_type', ParentReadinessForm::FORM_TYPE_PARENT_READINESS)
            ->first();

        if (!$form) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Form tidak ditemukan. Silakan download form terlebih dahulu.'
                ], 404);
            }
            return redirect()->back()->with('error', 'Form tidak ditemukan. Silakan download form terlebih dahulu.');
        }

        try {
            // Store signed PDF or image
            $file = $request->file('signed_pdf');
            $extension = $file->getClientOriginalExtension();
            $filename = 'signed_form_' . $user->id . '_' . time() . '.' . $extension;
            $path = 'parent-readiness-forms/signed/' . $filename;

            $file->storeAs('public/parent-readiness-forms/signed', $filename);

            // Update form
            $form->update([
                'signed_pdf_path' => $path,
                'status' => ParentReadinessForm::STATUS_SUBMITTED,
                'submitted_at' => now(),
            ]);

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Form yang sudah ditandatangani berhasil diupload!',
                    'form' => [
                        'id' => $form->id,
                        'status' => $form->status,
                        'submitted_at' => $form->submitted_at->format('d F Y H:i'),
                        'signed_pdf_path' => $form->signed_pdf_path
                    ]
                ]);
            }

            return redirect()->back()->with('success', 'Form yang sudah ditandatangani berhasil diupload!');
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan saat mengupload file: ' . $e->getMessage()
                ], 500);
            }
            return redirect()->back()->with('error', 'Terjadi kesalahan saat mengupload file.');
        }
    }

    /**
     * View signed PDF
     */
    public function viewSignedPdf($id)
    {
        $form = ParentReadinessForm::findOrFail($id);

        $sessionUser = session('user');
        $user = null;

        if ($sessionUser) {
            $user = \App\Models\User::where('id', $sessionUser->id)->first();
        }

        // Check if user can view this form
        if (!$user || ($user->id !== $form->user_id && !$user->hasRole('admin'))) {
            abort(403);
        }

        if (!$form->signed_pdf_path) {
            abort(404, 'Signed PDF not found');
        }

        return response()->file(storage_path('app/public/' . $form->signed_pdf_path));
    }

    /**
     * View original PDF
     */
    public function viewOriginalPdf($id)
    {
        $form = ParentReadinessForm::findOrFail($id);

        $sessionUser = session('user');
        $user = null;

        if ($sessionUser) {
            $user = \App\Models\User::where('id', $sessionUser->id)->first();
        }

        // Check if user can view this form
        if (!$user || ($user->id !== $form->user_id && !$user->hasRole('admin'))) {
            abort(403);
        }

        if (!$form->original_pdf_path) {
            abort(404, 'Original PDF not found');
        }

        return response()->file(storage_path('app/public/' . $form->original_pdf_path));
    }
}
