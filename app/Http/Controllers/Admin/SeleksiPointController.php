<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Jenjang;
use App\Models\SeleksiPointSetting;
use App\Models\SeleksiPointCategory;
use App\Models\SeleksiPointRule;
use Illuminate\Support\Facades\Cache;

class SeleksiPointController extends Controller
{
    public function index(Request $request)
    {
        // Jika admin jenjang, langsung redirect ke halaman jenjang mereka
        $adminJenjangId = $request->attributes->get('admin_jenjang_id');
        if ($adminJenjangId) {
            return redirect()->route('admin.seleksi-point.show', $adminJenjangId);
        }

        $jenjangs = Jenjang::all();
        $page_title = 'Pengaturan Poin Seleksi';
        return view('admin.seleksi-point.index', compact('jenjangs', 'page_title'));
    }

    public function show($jenjangId)
    {
        $jenjang = Jenjang::findOrFail($jenjangId);
        $setting = SeleksiPointSetting::firstOrCreate(
            ['jenjang_id' => $jenjang->id],
            ['is_active' => false]
        );

        $categories = SeleksiPointCategory::with('rules')
            ->where('jenjang_id', $jenjang->id)
            ->get();

        $page_title = 'Poin Seleksi — ' . $jenjang->jenjang;
        return view('admin.seleksi-point.show', compact('jenjang', 'setting', 'categories', 'page_title'));
    }

    public function updateSetting(Request $request, $jenjangId)
    {
        Jenjang::findOrFail($jenjangId);

        $request->validate([
            'is_active'          => 'required|boolean',
            'age_reference_date' => 'nullable|date',
        ]);

        SeleksiPointSetting::updateOrCreate(
            ['jenjang_id' => $jenjangId],
            [
                'is_active'          => $request->is_active,
                'age_reference_date' => $request->age_reference_date ?: null,
            ]
        );

        return redirect()->back()->with('success', 'Pengaturan berhasil diperbarui.');
    }

    public function storeCategory(Request $request, $jenjangId)
    {
        // Pastikan jenjang ada
        $jenjang = Jenjang::findOrFail($jenjangId);

        $request->validate([
            'name' => 'required|string|max:255',
            'calculation_type' => 'required|string', // manual_input, auto_age, dll
            'reference_field' => 'nullable|string'
        ]);

        SeleksiPointCategory::create([
            'jenjang_id' => $jenjangId,
            'name' => $request->name,
            'calculation_type' => $request->calculation_type,
            'reference_field' => $request->reference_field,
        ]);


        return redirect()->back()->with('success', 'Kategori poin berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, $categoryId)
    {
        $category = SeleksiPointCategory::findOrFail($categoryId);

        $request->validate([
            'name' => 'required|string|max:255',
            'calculation_type' => 'required|string',
            'reference_field' => 'nullable|string'
        ]);

        $category->update([
            'name' => $request->name,
            'calculation_type' => $request->calculation_type,
            'reference_field' => $request->reference_field,
        ]);

        return redirect()->back()->with('success', 'Kategori poin berhasil diperbarui.');
    }

    public function deleteCategory($categoryId)
    {
        $category = SeleksiPointCategory::findOrFail($categoryId);
        $jenjangId = $category->jenjang_id;
        $category->delete();

        return redirect()->back()->with('success', 'Kategori poin berhasil dihapus.');
    }

    public function storeRule(Request $request, $categoryId)
    {
        // Pastikan category ada
        $category = SeleksiPointCategory::findOrFail($categoryId);

        $request->validate([
            'operator' => 'required|string',
            'value_1' => 'nullable|string',
            'value_2' => 'nullable|string',
            'point' => 'required|integer',
            'is_default_else' => 'required|boolean'
        ]);

        SeleksiPointRule::create([
            'category_id' => $categoryId,
            'operator' => $request->operator,
            'value_1' => $request->value_1,
            'value_2' => $request->value_2,
            'point' => $request->point,
            'is_default_else' => $request->is_default_else,
        ]);

        return redirect()->back()->with('success', 'Aturan poin berhasil ditambahkan.');
    }

    public function updateRule(Request $request, $ruleId)
    {
        // Eager-load category agar $rule->category->jenjang_id tidak null
        $rule = SeleksiPointRule::with('category')->findOrFail($ruleId);

        $request->validate([
            'operator' => 'required|string',
            'value_1' => 'nullable|string',
            'value_2' => 'nullable|string',
            'point' => 'required|integer',
            'is_default_else' => 'required|boolean'
        ]);

        $rule->update([
            'operator' => $request->operator,
            'value_1' => $request->value_1,
            'value_2' => $request->value_2,
            'point' => $request->point,
            'is_default_else' => $request->is_default_else,
        ]);


        return redirect()->back()->with('success', 'Aturan poin berhasil diperbarui.');
    }

    public function deleteRule($ruleId)
    {
        $rule = SeleksiPointRule::with('category')->findOrFail($ruleId);
        $jenjangId = $rule->category->jenjang_id;
        $rule->delete();

        return redirect()->back()->with('success', 'Aturan poin berhasil dihapus.');
    }

    /**
     * Trigger manual oleh admin: jalankan job kalkulasi poin untuk semua santri
     * dalam jenjang yang dipilih.
     */
    public function runEvaluation(int $jenjangId)
    {
        Jenjang::findOrFail($jenjangId);

        $this->triggerJenjangEvaluation($jenjangId);

        return redirect()->back()->with('success', 'Kalkulasi poin sedang diproses di background.');
    }

    /**
     * Dispatch background job untuk re-evaluasi poin semua santri dalam jenjang.
     * Berjalan async sehingga tidak memperlambat response admin.
     *
     * Cache laporan 'age_eval_jenjang_{id}' di LaporanPoinSeleksiController
     * juga di-flush agar laporan tidak membaca poin lama saat halaman dibuka kembali.
     */
    private function triggerJenjangEvaluation(int $jenjangId): void
    {
        // Hapus cache laporan agar request berikutnya memaksa re-evaluasi
        Cache::forget('age_eval_jenjang_' . $jenjangId);

        \App\Jobs\EvaluateJenjangPointsJob::dispatch($jenjangId);
    }

    public function getStudentPoints($studentId, \App\Services\SeleksiPointService $service)
    {
        $student = \App\Models\User::with('jenjang')->findOrFail($studentId);
        
        $setting = SeleksiPointSetting::where('jenjang_id', $student->jenjang_id)->first();
        if (!$setting || !$setting->is_active) {
            return response()->json(['settings' => ['is_active' => false]]);
        }

        // Evaluate auto points first to ensure we have the latest data
        $service->evaluateAutoPointsForStudent($student, $student->jenjang_id);

        // Fetch all categories for this jenjang and map with student points
        $categories = SeleksiPointCategory::with('rules')
            ->where('jenjang_id', $student->jenjang_id)
            ->get();
        
        $studentPoints = \App\Models\StudentSeleksiPoint::where('student_id', $studentId)
            ->get()->keyBy('category_id');

        $result = [];
        foreach ($categories as $category) {
            $pointData = $studentPoints->get($category->id);
            $result[] = [
                'category' => $category,
                'point' => $pointData ? $pointData->point : null,
                'description' => $pointData ? $pointData->description : null,
            ];
        }

        return response()->json([
            'settings' => $setting,
            'points' => $result
        ]);
    }

    public function saveStudentManualPoints(Request $request, $studentId)
    {
        $student = \App\Models\User::findOrFail($studentId);
        $manualPoints = $request->input('manual_points', []);

        foreach ($manualPoints as $categoryId => $pointValue) {
            $category = SeleksiPointCategory::findOrFail($categoryId);

            // Untuk manual_input: coba cocokkan rule untuk deskripsi yang lebih informatif
            if ($category->calculation_type === 'manual_input') {
                $rule = SeleksiPointRule::where('category_id', $categoryId)
                    ->where('point', $pointValue)
                    ->first();
                $description = $rule
                    ? 'Manual Input: Opsi ' . $pointValue . ' Pts'
                    : 'Override Manual Admin';
            } else {
                // Kategori auto: tandai sebagai override manual
                $description = 'Override Manual Admin';
            }

            \App\Models\StudentSeleksiPoint::updateOrCreate(
                [
                    'student_id'  => $studentId,
                    'category_id' => $categoryId,
                ],
                [
                    'point'              => (int) $pointValue,
                    'description'        => $description,
                    'is_manual_override' => true,
                ]
            );
        }

        return response()->json(['success' => true]);
    }
}
