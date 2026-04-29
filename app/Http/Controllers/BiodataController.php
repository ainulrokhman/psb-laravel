<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Wali;
use App\Models\JenjangKategori;
use App\Models\BiodataStep;
use App\Services\BiodataService;
use App\Services\BiodataConfigService;
use App\Services\BiodataFieldService;
use App\Services\AgeGroupingService;
use App\Helpers\UserHelper;
use App\Helpers\ProgressHelper;
use App\Traits\UserTrait;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class BiodataController extends Controller
{
    use UserTrait, JenjangFilterable;

    private BiodataService $biodataService;
    private BiodataConfigService $configService;
    private BiodataFieldService $fieldService;

    public function __construct(
        BiodataService $biodataService,
        BiodataConfigService $configService,
        BiodataFieldService $fieldService
    ) {
        $this->biodataService = $biodataService;
        $this->configService = $configService;
        $this->fieldService = $fieldService;
    }

    public function index()
    {
        $user = $this->getCurrentUserForProfile();

        // Eager load biodata fields untuk avoid N+1 query
        $user->load('biodataFields');

        $jenjangId = $user->jenjang_id;
        $wali = Wali::where('user_id', $user->id)->get()->groupBy('type');

        // Get steps dinamis berdasarkan jenjang
        $santriSteps = $this->configService->getVisibleSteps($jenjangId, 'santri');
        $waliSteps = $this->configService->getVisibleSteps($jenjangId, 'wali');

        // Data untuk dropdown/select (untuk backward compatibility)
        $tempat_tinggal = [
            "Tinggal Dengan Kedua Orang Tua",
            "Tinggal Dengan Ayah",
            "Tinggal Dengan Ibu",
            "Tinggal Sendiri",
        ];
        $golongan_darah = ['A', 'B', 'O', 'AB'];
        $pekerjaan = [
            'TNI/POLRI',
            'Pejabat Militer / POLRI',
            'PNS',
            'Pejabat PNS',
            'Pedagang',
            'Wiraswasta',
            'Pegawai Swasta',
            'Pejabat Swasta',
            'Buruh Pabrik',
            'Pegawai BUMN',
            'Pejabat BUMN',
            'Guru/Dosen',
            'DPR-RI/MENTERI/GUBERNUR',
            'PENSIUNAN',
            'IBU RUMAH TANGGA',
            'TIDAK BEKERJA',
            'Lainnya'
        ];
        $jabatan = [
            'Direktur',
            'Manajer',
            'Supervisor',
            'Staff',
            'Teknisi',
            'Operator',
            'Anggota Dewan',
            'Business Owner',
            'Pejabat Pem.Prov',
            'Pejabat Pem.Kot',
            'Pejabat Pem.Pusat',
            'Ibu Rumah Tangga',
            'Lainnya'
        ];
        $status = ['Ada', 'Wafat'];
        $pendidikan = ['SD/SMP', 'SMA', 'D1/D3', 'S1', 'S2', 'S3'];
        $penghasilan = [
            'kurang dari 2 JUTA per bulan',
            '2 JUTA s/d 5 JUTA per bulan',
            '5 JUTA s/d 8 JUTA per bulan',
            '8 JUTA s/d 12 JUTA per bulan',
            '12 JUTA s/d 20 JUTA per bulan',
            '20 JUTA s/d 50 JUTA per bulan',
            'lebih dari 50 JUTA per bulan'
        ];
        $tempat_tinggal_wali = ['Rumah Sendiri', 'Rumah Sewa/Kontrak', 'Rumah Dinas'];
        $jenjang = JenjangKategori::active()->with('jenjang')->get();

        // Get missing required fields
        $missingSantriFields = ProgressHelper::getMissingBiodataAnakFields($user);
        $missingWaliFields = ProgressHelper::getMissingBiodataOrtuFields($user);

        return view('biodata', [
            'wali' => $wali,
            'user' => $user,
            'jenjangId' => $jenjangId,
            'missingSantriFields' => $missingSantriFields,
            'missingWaliFields' => $missingWaliFields,
            'santriSteps' => $santriSteps,
            'waliSteps' => $waliSteps,
            'configService' => $this->configService,
            'tempat_tinggal' => $tempat_tinggal,
            'golongan_darah' => $golongan_darah,
            'pekerjaan' => $pekerjaan,
            'jabatan' => $jabatan,
            'status' => $status,
            'pendidikan' => $pendidikan,
            'penghasilan' => $penghasilan,
            'tempat_tinggal_wali' => $tempat_tinggal_wali,
            'jenjang' => $jenjang,
            'page_title' => 'Biodata'
        ]);
    }

    public function santri1(Request $request)
    {
        $rules = [
            'nik' => 'required|string|size:16',
            'address' => 'required|string|max:255',
            'fullname' => 'required|string|max:255',
            'gender' => 'required|string|max:255',
            'birthday' => 'required|string|max:255',
        ];
        $messages = [
            'nik.required' => 'NIK Wajib diisi',
            'nik.size' => 'NIK harus 16 digit',
            'address.required' => 'Tempat Tinggal wajib diisi',
            'fullname.required' => 'Nama Lengkap wajib diisi',
            'birthday.required' => 'Tanggal Lahir wajib diisi',
        ];
        $validator = Validator::make($request->all(), $rules, $messages);
        // Check if validation fails
        if ($validator->fails()) {
            return redirect()->route('santri.biodata.index')
                ->withErrors($validator)
                ->withInput();
        }

        $input = $request->input();
        $userId = $this->getCurrentUserId();

        // Update tabel users (statis)
        User::where('id', $userId)->update([
            'nik' => $input['nik'],
            'tempat_tinggal' => $input['address'],
            'full_name' => $input['fullname'],
            'kewarganegaraan' => $input['kewarganegaraan'],
            'jenis_kelamin' => $input['gender'],
            'anak_ke' => $input['anak_ke'],
            'tempat_lahir' => $input['tempat_lahir'],
            'saudara_kandung' => $input['saudara_kandung'],
            'tanggal_lahir' => $input['birthday'],
            'saudara_tiri' => $input['saudara_tiri'],
            'email' => $input['email'],
        ]);

        // Trigger age grouping jika tanggal lahir diupdate
        if (isset($input['birthday'])) {
            $user = User::with('jenjang')->find($userId);
            if ($user && $user->jenjang) {
                AgeGroupingService::assignAgeGroup($user);
            }
        }

        // Simpan ke user_biodata_fields (dinamis)
        $biodataFields = [
            'nik' => $input['nik'],
            'tempat_tinggal' => $input['address'],
            'full_name' => $input['fullname'],
            'kewarganegaraan' => $input['kewarganegaraan'] ?? null,
            'jenis_kelamin' => $input['gender'],
            'anak_ke' => $input['anak_ke'] ?? null,
            'tempat_lahir' => $input['tempat_lahir'] ?? null,
            'saudara_kandung' => $input['saudara_kandung'] ?? null,
            'tanggal_lahir' => $input['birthday'],
            'saudara_tiri' => $input['saudara_tiri'] ?? null,
            'email' => $input['email'] ?? null,
        ];
        $this->fieldService->saveFields($userId, $biodataFields);

        return redirect()->route('santri.biodata.index', ['#santri2'])->with('success', 'Data berhasil diupdate!');
    }

    public function santri2(Request $request)
    {
        $rules = [
            'bb' => 'required',
            'tb' => 'required'
        ];
        $messages = [
            'bb.required' => 'Berat Badan Wajib diisi',
            'tb.required' => 'Tinggi Badan Wajib diisi'
        ];
        $validator = Validator::make($request->all(), $rules, $messages);
        // Check if validation fails
        if ($validator->fails()) {
            return redirect()->route('santri.biodata.index', ['#santri2'])
                ->withErrors($validator)
                ->withInput();
        }

        $input = $request->input();
        $userId = $this->getCurrentUserId();

        // Update tabel users (statis)
        User::where('id', $userId)->update([
            'tinggi_badan' => $input['tb'],
            'berat_badan' => $input['bb'],
            'riwayat_penyakit' => $input['riwayat'],
            'golongan_darah' => $input['gol'] ?? null,
        ]);

        // Simpan ke user_biodata_fields (dinamis)
        $biodataFields = [
            'tinggi_badan' => $input['tb'],
            'berat_badan' => $input['bb'],
            'riwayat_penyakit' => $input['riwayat'] ?? null,
            'golongan_darah' => $input['gol'] ?? null,
        ];
        $this->fieldService->saveFields($userId, $biodataFields);

        return redirect()->route('santri.biodata.index', ['#santri3'])->with('success', 'Data berhasil diupdate!');
    }

    public function santri3(Request $request)
    {
        $rules = [
            'nisn' => 'required|string|size:10',
        ];
        $messages = [
            'nisn.required' => 'NISN Wajib diisi',
            'nisn.size' => 'NISN harus 10 digit',
        ];

        // Check which school input method is used
        $schoolInputMethod = $request->input('school_input_method', 'api');

        if ($schoolInputMethod === 'manual') {
            $rules['sekolah_manual'] = 'required|string|max:255';
            $messages['sekolah_manual.required'] = 'Nama Sekolah Wajib diisi';
        } else {
            $rules['sekolah'] = 'required';
            $messages['sekolah.required'] = 'Asal Sekolah Wajib diisi';
        }

        $validator = Validator::make($request->all(), $rules, $messages);

        // Check if validation fails
        if ($validator->fails()) {
            return redirect()->route('santri.biodata.index', ['#santri3'])
                ->withErrors($validator)
                ->withInput();
        }

        $input = $request->input();

        // Determine which school data to use
        $asalSekolah = $schoolInputMethod === 'manual'
            ? $input['sekolah_manual']
            : $input['sekolah'];

        // NPSN is always from the main npsn field regardless of input method
        $npsn = $input['npsn'] ?? '';
        $userId = $this->getCurrentUserId();

        // Update tabel users (statis)
        User::where('id', $userId)->update([
            'nisn' => $input['nisn'],
            'asal_sekolah' => $asalSekolah,
            'npsn' => $npsn,
        ]);

        // Simpan ke user_biodata_fields (dinamis)
        $biodataFields = [
            'nisn' => $input['nisn'],
            'asal_sekolah' => $asalSekolah,
            'npsn' => $npsn,
        ];
        $this->fieldService->saveFields($userId, $biodataFields);

        // All students go to santri5 (Informasi Saudara Kandung)
        return redirect()->route('santri.biodata.index', ['#santri5'])->with('success', 'Data berhasil diupdate!');
    }

    public function santri4(Request $request)
    {
        $rules = [
            'rapor_bahasa_indonesia_sem1' => 'required|numeric|min:0|max:100',
            'rapor_matematika_sem1' => 'required|numeric|min:0|max:100',
            'rapor_ipa_sem1' => 'required|numeric|min:0|max:100',
            'rapor_bahasa_indonesia_sem2' => 'required|numeric|min:0|max:100',
            'rapor_matematika_sem2' => 'required|numeric|min:0|max:100',
            'rapor_ipa_sem2' => 'required|numeric|min:0|max:100',
        ];
        $messages = [
            'rapor_bahasa_indonesia_sem1.required' => 'Nilai Bahasa Indonesia Semester 1 wajib diisi',
            'rapor_bahasa_indonesia_sem1.numeric' => 'Nilai Bahasa Indonesia Semester 1 harus berupa angka',
            'rapor_bahasa_indonesia_sem1.min' => 'Nilai Bahasa Indonesia Semester 1 minimal 0',
            'rapor_bahasa_indonesia_sem1.max' => 'Nilai Bahasa Indonesia Semester 1 maksimal 100',
            'rapor_matematika_sem1.required' => 'Nilai Matematika Semester 1 wajib diisi',
            'rapor_matematika_sem1.numeric' => 'Nilai Matematika Semester 1 harus berupa angka',
            'rapor_matematika_sem1.min' => 'Nilai Matematika Semester 1 minimal 0',
            'rapor_matematika_sem1.max' => 'Nilai Matematika Semester 1 maksimal 100',
            'rapor_ipa_sem1.required' => 'Nilai IPA Semester 1 wajib diisi',
            'rapor_ipa_sem1.numeric' => 'Nilai IPA Semester 1 harus berupa angka',
            'rapor_ipa_sem1.min' => 'Nilai IPA Semester 1 minimal 0',
            'rapor_ipa_sem1.max' => 'Nilai IPA Semester 1 maksimal 100',
            'rapor_bahasa_indonesia_sem2.required' => 'Nilai Bahasa Indonesia Semester 2 wajib diisi',
            'rapor_bahasa_indonesia_sem2.numeric' => 'Nilai Bahasa Indonesia Semester 2 harus berupa angka',
            'rapor_bahasa_indonesia_sem2.min' => 'Nilai Bahasa Indonesia Semester 2 minimal 0',
            'rapor_bahasa_indonesia_sem2.max' => 'Nilai Bahasa Indonesia Semester 2 maksimal 100',
            'rapor_matematika_sem2.required' => 'Nilai Matematika Semester 2 wajib diisi',
            'rapor_matematika_sem2.numeric' => 'Nilai Matematika Semester 2 harus berupa angka',
            'rapor_matematika_sem2.min' => 'Nilai Matematika Semester 2 minimal 0',
            'rapor_matematika_sem2.max' => 'Nilai Matematika Semester 2 maksimal 100',
            'rapor_ipa_sem2.required' => 'Nilai IPA Semester 2 wajib diisi',
            'rapor_ipa_sem2.numeric' => 'Nilai IPA Semester 2 harus berupa angka',
            'rapor_ipa_sem2.min' => 'Nilai IPA Semester 2 minimal 0',
            'rapor_ipa_sem2.max' => 'Nilai IPA Semester 2 maksimal 100',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return redirect()->route('santri.biodata.index', ['#santri5'])
                ->withErrors($validator)
                ->withInput();
        }

        $input = $request->input();
        $userId = $this->getCurrentUserId();

        // Update tabel users (statis)
        User::where('id', $userId)->update([
            'rapor_bahasa_indonesia_sem1' => $input['rapor_bahasa_indonesia_sem1'],
            'rapor_matematika_sem1' => $input['rapor_matematika_sem1'],
            'rapor_ipa_sem1' => $input['rapor_ipa_sem1'],
            'rapor_bahasa_indonesia_sem2' => $input['rapor_bahasa_indonesia_sem2'],
            'rapor_matematika_sem2' => $input['rapor_matematika_sem2'],
            'rapor_ipa_sem2' => $input['rapor_ipa_sem2'],
        ]);

        // Simpan ke user_biodata_fields (dinamis)
        $biodataFields = [
            'rapor_bahasa_indonesia_sem1' => $input['rapor_bahasa_indonesia_sem1'],
            'rapor_matematika_sem1' => $input['rapor_matematika_sem1'],
            'rapor_ipa_sem1' => $input['rapor_ipa_sem1'],
            'rapor_bahasa_indonesia_sem2' => $input['rapor_bahasa_indonesia_sem2'],
            'rapor_matematika_sem2' => $input['rapor_matematika_sem2'],
            'rapor_ipa_sem2' => $input['rapor_ipa_sem2'],
        ];
        $this->fieldService->saveFields($userId, $biodataFields);

        return redirect()->route('santri.biodata.index', ['#santri5'])->with('success', 'Data berhasil diupdate!');
    }

    public function santri5(Request $request)
    {
        $input = $request->input();
        $userId = $this->getCurrentUserId();
        $updateData = [];
        $biodataFields = [];

        // Process sibling information for up to 5 siblings
        for ($i = 1; $i <= 5; $i++) {
            $updateData["saudara_{$i}_nama"] = $input["saudara_{$i}_nama"] ?? null;
            $updateData["saudara_{$i}_jenjang"] = $input["saudara_{$i}_jenjang"] ?? null;
            $updateData["saudara_{$i}_sekolah"] = $input["saudara_{$i}_sekolah"] ?? null;
            $updateData["saudara_{$i}_status"] = $input["saudara_{$i}_status"] ?? null;

            // Juga simpan ke biodataFields
            $biodataFields["saudara_{$i}_nama"] = $input["saudara_{$i}_nama"] ?? null;
            $biodataFields["saudara_{$i}_jenjang"] = $input["saudara_{$i}_jenjang"] ?? null;
            $biodataFields["saudara_{$i}_sekolah"] = $input["saudara_{$i}_sekolah"] ?? null;
            $biodataFields["saudara_{$i}_status"] = $input["saudara_{$i}_status"] ?? null;
        }

        // Update tabel users (statis)
        User::where('id', $userId)->update($updateData);

        // Simpan ke user_biodata_fields (dinamis)
        $this->fieldService->saveFields($userId, $biodataFields);

        return redirect()->route('santri.biodata.index', ['#wali1'])->with('success', 'Data berhasil diupdate!');
    }

    public function wali1(Request $request)
    {
        $rules = [
            'nama' => 'required',
            'pekerjaan' => 'required',
            'tempat_lahir' => 'required',
            // 'jabatan' => 'required',
            'tanggal_lahir' => 'required',
            'tempat_tinggal' => 'required',
            'penghasilan' => 'required',
        ];
        $messages = [
            'nama.required'             => 'Nama Lengkap Wajib Diisi',
            'pekerjaan.required'        => 'Pekerjaan Wajib Diisi',
            'tempat_lahir.required'     => 'Tempat Lahir Wajib Diisi',
            // 'jabatan.required'          => 'Jabatan Wajib Diisi',
            'tanggal_lahir.required'    => 'Tanggal Lahir Wajib Diisi',
            'tempat_tinggal.required'   => 'Tempat Tinggal Wajib Diisi',
            'penghasilan.required'      => 'Penghasilan Wajib Diisi',
        ];
        $validator = Validator::make($request->all(), $rules, $messages);
        // Check if validation fails
        if ($validator->fails()) {
            return redirect()->route('santri.biodata.index', ['#wali1'])
                ->withErrors($validator)
                ->withInput();
        }

        $this->biodataService->updateWali('ayah', $request);

        // Get next step untuk redirect (wali1 -> wali2 -> wali3)
        $user = $this->getCurrentUser();
        $jenjangId = $user->jenjang_id;
        $nextStep = $this->configService->getNextStep($jenjangId, 'wali1');
        $redirectHash = $nextStep ? '#' . $nextStep->step_slug : '#wali1';

        return redirect()->route('santri.biodata.index', [$redirectHash])->with('success', 'Data berhasil diupdate!');
    }

    public function wali2(Request $request)
    {
        $rules = [
            'nama' => 'required',
            'pekerjaan' => 'required',
            'tempat_lahir' => 'required',
            'jabatan' => 'required',
            'tanggal_lahir' => 'required',
            'tempat_tinggal' => 'required',
            'penghasilan' => 'required',
        ];
        $messages = [
            'nama.required'             => 'Nama Lengkap Wajib Diisi',
            'pekerjaan.required'        => 'Pekerjaan Wajib Diisi',
            'tempat_lahir.required'     => 'Tempat Lahir Wajib Diisi',
            'jabatan.required'          => 'Jabatan Wajib Diisi',
            'tanggal_lahir.required'    => 'Tanggal Lahir Wajib Diisi',
            'tempat_tinggal.required'   => 'Tempat Tinggal Wajib Diisi',
            'penghasilan.required'      => 'Penghasilan Wajib Diisi',
        ];
        $validator = Validator::make($request->all(), $rules, $messages);
        // Check if validation fails
        if ($validator->fails()) {
            return redirect()->route('santri.biodata.index', ['#wali2'])
                ->withErrors($validator)
                ->withInput();
        }
        $this->biodataService->updateWali('ibu', $request);

        // Get next step untuk redirect (wali1 -> wali2 -> wali3)
        $user = $this->getCurrentUser();
        $jenjangId = $user->jenjang_id;
        $nextStep = $this->configService->getNextStep($jenjangId, 'wali2');
        $redirectHash = $nextStep ? '#' . $nextStep->step_slug : '#wali2';

        return redirect()->route('santri.biodata.index', [$redirectHash])->with('success', 'Data berhasil diupdate!');
    }

    public function wali3(Request $request)
    {
        $rules = [
            'nama' => 'required',
            'pekerjaan' => 'required',
            'tempat_lahir' => 'required',
            'jabatan' => 'required',
            'tanggal_lahir' => 'required',
            'tempat_tinggal' => 'required',
            'penghasilan' => 'required',
        ];
        $messages = [
            'nama.required'             => 'Nama Lengkap Wajib Diisi',
            'pekerjaan.required'        => 'Pekerjaan Wajib Diisi',
            'tempat_lahir.required'     => 'Tempat Lahir Wajib Diisi',
            'jabatan.required'          => 'Jabatan Wajib Diisi',
            'tanggal_lahir.required'    => 'Tanggal Lahir Wajib Diisi',
            'tempat_tinggal.required'   => 'Tempat Tinggal Wajib Diisi',
            'penghasilan.required'      => 'Penghasilan Wajib Diisi',
        ];
        $validator = Validator::make($request->all(), $rules, $messages);
        // Check if validation fails
        if ($validator->fails()) {
            return redirect()->route('santri.biodata.index', ['#wali3'])
                ->withErrors($validator)
                ->withInput();
        }
        $this->biodataService->updateWali('wali', $request);

        // Get next step untuk redirect (wali1 -> wali2 -> wali3)
        // Setelah wali3, tidak ada next step lagi, jadi tetap di wali3
        $user = $this->getCurrentUser();
        $jenjangId = $user->jenjang_id;
        $nextStep = $this->configService->getNextStep($jenjangId, 'wali3');
        $redirectHash = $nextStep ? '#' . $nextStep->step_slug : '#wali3';

        return redirect()->route('santri.biodata.index', [$redirectHash])->with('success', 'Data berhasil diupdate!');
    }

    /**
     * 1 Method untuk handle semua step (santri1, santri2, wali1, dll)
     * Step hanya sebagai grouping
     *
     * @param Request $request
     * @param string $stepSlug
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request, string $stepSlug)
    {
        $user = $this->getCurrentUser();
        $jenjangId = $user->jenjang_id;

        // Get step by slug
        $step = BiodataStep::where('step_slug', $stepSlug)->first();

        if (!$step) {
            return redirect()->route('santri.biodata.index')
                ->with('error', 'Step tidak ditemukan');
        }

        // Get field configs untuk step ini
        $fields = $this->configService->getFieldsForStep($jenjangId, $stepSlug);

        // Filter request data - hanya proses field yang ada di config
        // Perbaikan: handle field yang dihapus dari config
        // PENTING: Jangan replace request karena akan menghapus file uploads!
        // File uploads disimpan terpisah dan tidak bisa diakses setelah replace
        // Solusi: Loop hanya melalui $fields (yang sudah filtered), jadi field yang tidak ada di config otomatis diabaikan

        // Build validation rules dari config
        $rules = [];
        $messages = [];

        foreach ($fields as $field) {
            if ($field->is_visible) {
                // Skip divider dan image (hanya untuk panduan) dari validasi
                if (in_array($field->field_type, ['divider', 'image'])) {
                    continue;
                }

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

                    // Special handling untuk data existing
                    if ($field->is_required) {
                    $dbField = BiodataFieldService::mapFieldToColumn($field->field_name);
                        $hasValue = false;
                        $usersColumns = $this->getUsersTableColumns();
                        if (in_array($dbField, $usersColumns)) {
                            $hasValue = !empty($user->$dbField);
                        } else {
                            $hasValue = !empty($user->getBiodataField($field->field_name));
                        }

                        if ($hasValue) {
                            $arrayRule = array_filter($arrayRule, function ($r) {
                                return $r !== 'required';
                            });
                            $arrayRule = array_values($arrayRule);
                            array_unshift($arrayRule, 'nullable');
                        }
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

                    // Special handling untuk data existing:
                    // Jika field sudah ada value dan field required, relax required
                    if ($field->is_required) {
                    $dbField = BiodataFieldService::mapFieldToColumn($field->field_name);

                        // Check if value exists in users table or biodata_fields table
                        $hasValue = false;
                        $usersColumns = $this->getUsersTableColumns();
                        if (in_array($dbField, $usersColumns)) {
                            $hasValue = !empty($user->$dbField);
                        } else {
                            $hasValue = !empty($user->getBiodataField($field->field_name));
                        }

                        // If value exists, make field optional (nullable)
                        if ($hasValue && str_contains($rule, 'required')) {
                            // Replace required at the beginning
                            $rule = preg_replace('/^required\|/', 'nullable|', $rule);
                            // Replace required in the middle or end
                            $rule = preg_replace('/\|required\|/', '|nullable|', $rule);
                            $rule = preg_replace('/\|required$/', '|nullable', $rule);
                        }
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

        // Validate
        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return redirect()->route('santri.biodata.index', ['#' . $stepSlug])
                ->withErrors($validator)
                ->withInput();
        }

        // Process data berdasarkan step category
        // Note: Field yang tidak ada di config otomatis diabaikan karena kita loop melalui $fields
        if ($step->step_category === 'santri') {
            $this->saveSantriData($user, $fields, $request);
        } elseif ($step->step_category === 'wali') {
            $this->saveWaliData($user, $step, $fields, $request);
        }

        // Evaluasi poin siswa ini secara langsung (hanya 1 siswa, cepat)
        if ($jenjangId) {
            try {
                app(\App\Services\SeleksiPointService::class)
                    ->evaluateAutoPointsForStudent($user->fresh(), (int) $jenjangId);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Gagal evaluasi poin setelah simpan biodata: ' . $e->getMessage());
            }
        }

        // Get next step untuk redirect
        $nextStep = $this->configService->getNextStep($jenjangId, $stepSlug);
        $redirectHash = $nextStep ? '#' . $nextStep->step_slug : '';

        return redirect()->route('santri.biodata.index', [$redirectHash])
            ->with('success', 'Data berhasil diupdate!');
    }

    /**
     * Save data untuk step santri
     *
     * @param User $user
     * @param \Illuminate\Support\Collection $fields
     * @param Request $request
     * @return void
     */
    private function saveSantriData(User $user, $fields, Request $request): void
    {
        // Get cached column list untuk avoid repeated queries
        $usersColumns = $this->getUsersTableColumns();

        $updateData = [];
        $biodataFields = [];
        $filePaths = []; // Store file paths untuk save setelah transaction
        $tanggalLahirUpdated = false; // Track jika tanggal lahir diupdate

        DB::beginTransaction();

        try {
            foreach ($fields as $field) {
                if ($field->is_visible) {
                    if ($field->field_type === 'image') {
                        // Image hanya sebagai panduan, tidak disimpan
                        continue;
                    }
                    $dbField = BiodataFieldService::mapFieldToColumn($field->field_name);

                    // Check if column exists in users table (cached)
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

                            $uploadedPaths = [];
                            $existingFiles = [];

                            // Get existing files (if any)
                            if ($shouldSaveToUsersTable) {
                                $existingValue = $user->$dbField ?? null;
                            } else {
                                $existingValue = $user->getBiodataField($field->field_name);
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
                                $oldPath = $user->getBiodataField($field->field_name);
                            }

                            if ($oldPath) {
                                $filePaths[$field->field_name]['oldPath'] = $oldPath;
                            }

                            // Jangan simpan path sekarang - simpan setelah file berhasil di-upload
                            // Path akan disimpan di file upload handler setelah transaction commit
                        }
                    }
                    // Handle regular input fields
                    // Perbaikan: gunakan array_key_exists untuk detect field meski null/empty
                    elseif (array_key_exists($field->field_name, $request->all())) {
                        $value = $request->input($field->field_name);

                        // Track jika tanggal lahir diupdate
                        if ($field->field_name === 'birthday' || $field->field_name === 'tanggal_lahir' || $dbField === 'tanggal_lahir') {
                            $tanggalLahirUpdated = true;
                        }

                        // Handle special cases (sekolah_manual vs sekolah, dll)
                        if ($field->field_name === 'sekolah_manual' || $field->field_name === 'sekolah') {
                            $updateData['asal_sekolah'] = $value;
                            // Simpan juga ke biodataFields untuk konsistensi
                            $biodataFields['asal_sekolah'] = $value;
                        } else {
                            if ($shouldSaveToUsersTable) {
                                $updateData[$dbField] = $value;
                                // Simpan juga ke biodataFields untuk konsistensi
                                $biodataFields[$field->field_name] = $value;
                            } else {
                                $biodataFields[$field->field_name] = $value;
                            }
                        }
                    }
                }
            }

            // Update users table (1 query)
            if (!empty($updateData)) {
                User::where('id', $user->id)->update($updateData);
                // Invalidate cache untuk users table columns (jika ada perubahan struktur)
                \Illuminate\Support\Facades\Cache::forget('users_table_columns');
            }

            // Batch save to user_biodata_fields (1 query)
            if (!empty($biodataFields)) {
                $this->fieldService->saveFields($user->id, $biodataFields);
            }

            // Trigger age grouping jika tanggal lahir diupdate
            if ($tanggalLahirUpdated || isset($updateData['tanggal_lahir']) || isset($biodataFields['tanggal_lahir']) || isset($biodataFields['birthday'])) {
                // Reload user dengan jenjang untuk age grouping
                $user->refresh();
                $user->load('jenjang');
                if ($user->jenjang) {
                    AgeGroupingService::assignAgeGroup($user);
                }
            }

            DB::commit();

            // Save files setelah transaction sukses (bug fix: prevent file loss)
            $uploadedFiles = []; // Track uploaded files untuk cleanup jika error
            foreach ($filePaths as $fieldName => $fileData) {
                try {
                    if (isset($fileData['isMultiple']) && $fileData['isMultiple']) {
                        // Handle multiple file upload
                        $uploadedPaths = [];
                        $existingFiles = $fileData['existingFiles'] ?? [];

                        foreach ($fileData['files'] as $file) {
                            // Generate unique filename
                            $filename = $fieldName . '_' . $user->id . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $path = $fileData['directory'] . '/' . $filename;

                            // Store file
                            $file->storeAs('public/' . $fileData['directory'], $filename);
                            $uploadedPaths[] = $path;
                            $uploadedFiles[] = $path; // Track untuk cleanup
                        }

                        // Merge with existing files (keep existing files)
                        $allFiles = array_merge($existingFiles, $uploadedPaths);
                        $allFiles = array_filter($allFiles); // Remove empty values
                        $allFiles = array_values($allFiles); // Re-index

                        // Save as JSON array
                        $fileValue = json_encode($allFiles);

                        if ($fileData['shouldSaveToUsersTable']) {
                            $user->update([$fileData['dbField'] => $fileValue]);
                        } else {
                            $this->fieldService->saveFields($user->id, [$fieldName => $fileValue]);
                        }
                    } else {
                        // Handle single file upload
                        // Store file
                        $fileData['file']->storeAs('public/' . $fileData['directory'], $fileData['filename']);
                        $uploadedFiles[] = $fileData['path']; // Track untuk cleanup

                        // Delete old file if exists (setelah file baru tersimpan)
                        if (isset($fileData['oldPath']) && $fileData['oldPath']) {
                            if (Storage::disk('public')->exists($fileData['oldPath'])) {
                                Storage::disk('public')->delete($fileData['oldPath']);
                            }
                        }
                    }
                } catch (\Exception $e) {
                    // Cleanup uploaded files jika error
                    foreach ($uploadedFiles as $uploadedPath) {
                        try {
                            if (Storage::disk('public')->exists($uploadedPath)) {
                                Storage::disk('public')->delete($uploadedPath);
                            }
                        } catch (\Exception $cleanupException) {
                            // Ignore cleanup errors
                        }
                    }

                    Log::error("File upload failed after transaction: " . $e->getMessage(), [
                        'user_id' => $user->id,
                        'field_name' => $fieldName,
                        'path' => $fileData['path'] ?? 'multiple'
                    ]);

                    // Re-throw untuk notify user
                    throw new \Exception("Gagal menyimpan file: " . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Save santri data failed: " . $e->getMessage(), [
                'user_id' => $user->id,
                'error' => $e->getTraceAsString()
            ]);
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
     * Save data untuk step wali
     *
     * @param User $user
     * @param BiodataStep $step
     * @param \Illuminate\Support\Collection $fields
     * @param Request $request
     * @return void
     */
    private function saveWaliData(User $user, BiodataStep $step, $fields, Request $request): void
    {
        // Determine wali type dari step slug (wali1 = ayah, wali2 = ibu, wali3 = wali)
        $waliTypeMap = [
            'wali1' => 'ayah',
            'wali2' => 'ibu',
            'wali3' => 'wali'
        ];

        $waliType = $waliTypeMap[$step->step_slug] ?? 'wali';

        // Use existing service untuk update wali (tabel wali statis)
        $this->biodataService->updateWali($waliType, $request);

        // Field yang sudah di-handle oleh updateWali (jangan duplikat)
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
            'handpone',
            'no_hp',
            'tanggungan'
        ];

        // Process dynamic fields from config dan simpan ke user_biodata_fields
        $prefix = $waliType . '_';
        $biodataFields = [];
        $filePaths = [];

        DB::beginTransaction();

        try {
            foreach ($fields as $field) {
                if ($field->is_visible) {
                    if ($field->field_type === 'image') {
                        // Image hanya sebagai panduan, tidak disimpan
                        continue;
                    }
                    $fieldName = $field->field_name;

                    // Skip field yang sudah di-handle oleh updateWali (untuk avoid duplikasi)
                    if (in_array($fieldName, $staticWaliFields)) {
                        continue;
                    }

                    // Handle file upload
                    $validationRules = $field->validation_rules ?? [];
                    $isMultiple = isset($validationRules['multiple']) && (
                        $validationRules['multiple'] === true ||
                        $validationRules['multiple'] === 'true' ||
                        $validationRules['multiple'] === 1 ||
                        $validationRules['multiple'] === '1'
                    );
                    $fileFieldName = $isMultiple ? $fieldName . '[]' : $fieldName;

                    if ($field->field_type === 'file' && ($request->hasFile($fieldName) || $request->hasFile($fileFieldName))) {
                        if ($isMultiple) {
                            $files = $request->file($fileFieldName);
                            if (!$files) {
                                $files = $request->file($fieldName);
                            }
                            if (!is_array($files)) {
                                $files = [$files];
                            }

                            $existingFiles = [];
                            $existingValue = $user->getBiodataField($prefix . $fieldName);
                            if ($existingValue) {
                                $decoded = json_decode($existingValue, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                    $existingFiles = $decoded;
                                } else {
                                    $existingFiles = [$existingValue];
                                }
                            }

                            $filePaths[$fieldName] = [
                                'files' => $files,
                                'directory' => 'biodata/' . $user->id,
                                'fieldName' => $prefix . $fieldName,
                                'existingFiles' => $existingFiles,
                                'isMultiple' => true
                            ];
                        } else {
                            $file = $request->file($fieldName);
                            $filename = $prefix . $fieldName . '_' . $user->id . '_' . time() . '.' . $file->getClientOriginalExtension();
                            $directory = 'biodata/' . $user->id;
                            $path = $directory . '/' . $filename;

                            $filePaths[$fieldName] = [
                                'file' => $file,
                                'path' => $path,
                                'directory' => $directory,
                                'filename' => $filename,
                                'fieldName' => $prefix . $fieldName
                            ];

                            $oldPath = $user->getBiodataField($prefix . $fieldName);
                            if ($oldPath) {
                                $filePaths[$fieldName]['oldPath'] = $oldPath;
                            }

                            // Jangan simpan path sekarang - simpan setelah file berhasil di-upload
                            // Path akan disimpan di file upload handler setelah transaction commit
                        }
                    }
                    // Handle regular input fields
                    // Process field if present in request (including empty string to clear field)
                    // Perbaikan: gunakan array_key_exists untuk detect field meski null/empty
                    // Karena kita loop melalui $fields (sudah filtered), field pasti ada di config
                    elseif (array_key_exists($fieldName, $request->all())) {
                        $value = $request->input($fieldName);

                        // Serialize complex data (array/object)
                        if (is_array($value) || is_object($value)) {
                            $value = json_encode($value);
                        } else {
                            // Convert to string, handle null/empty
                            $value = $value !== null ? (string)$value : '';
                        }

                        // Save field (validasi sudah dilakukan sebelumnya)
                        // Jika field required dan kosong, validasi sudah gagal, jadi tidak akan sampai ke sini
                        // Jika field tidak required dan kosong, simpan untuk clear field
                        $biodataFields[$prefix . $fieldName] = $value;
                    }
                }
            }

            // Hapus logika untuk process field di luar config
            // Field harus ada di config untuk di-save (security dan konsistensi)

            // Batch save to user_biodata_fields
            if (!empty($biodataFields)) {
                $this->fieldService->saveFields($user->id, $biodataFields);
            }

            DB::commit();

            // Save files setelah transaction sukses
            $uploadedFiles = []; // Track uploaded files untuk cleanup jika error
            foreach ($filePaths as $fieldName => $fileData) {
                try {
                    if (isset($fileData['isMultiple']) && $fileData['isMultiple']) {
                        $uploadedPaths = [];
                        $existingFiles = $fileData['existingFiles'] ?? [];

                        foreach ($fileData['files'] as $file) {
                            $filename = $prefix . $fieldName . '_' . $user->id . '_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                            $path = $fileData['directory'] . '/' . $filename;

                            $file->storeAs('public/' . $fileData['directory'], $filename);
                            $uploadedPaths[] = $path;
                            $uploadedFiles[] = $path; // Track untuk cleanup
                        }

                        $allFiles = array_merge($existingFiles, $uploadedPaths);
                        $allFiles = array_filter($allFiles);
                        $allFiles = array_values($allFiles);

                        $fileValue = json_encode($allFiles);
                        $this->fieldService->saveFields($user->id, [$fileData['fieldName'] => $fileValue]);
                    } else {
                        $fileData['file']->storeAs('public/' . $fileData['directory'], $fileData['filename']);
                        $uploadedFiles[] = $fileData['path']; // Track untuk cleanup

                        if (isset($fileData['oldPath']) && $fileData['oldPath']) {
                            if (Storage::disk('public')->exists($fileData['oldPath'])) {
                                Storage::disk('public')->delete($fileData['oldPath']);
                            }
                        }
                    }
                } catch (\Exception $e) {
                    // Cleanup uploaded files jika error
                    foreach ($uploadedFiles as $uploadedPath) {
                        try {
                            if (Storage::disk('public')->exists($uploadedPath)) {
                                Storage::disk('public')->delete($uploadedPath);
                            }
                        } catch (\Exception $cleanupException) {
                            // Ignore cleanup errors
                        }
                    }

                    Log::error("File upload failed after transaction (wali): " . $e->getMessage(), [
                        'user_id' => $user->id,
                        'field_name' => $fieldName,
                        'path' => $fileData['path'] ?? 'multiple'
                    ]);

                    // Re-throw untuk notify user
                    throw new \Exception("Gagal menyimpan file: " . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error("Save wali data failed: " . $e->getMessage(), [
                'user_id' => $user->id,
                'error' => $e->getTraceAsString()
            ]);
            throw $e;
        }
    }



    /**
     * Delete file dari biodata field.
     * Dipanggil dari: (1) halaman biodata santri – user hapus file sendiri; (2) halaman admin santri – admin hapus file santri (kirim user_id).
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteFile(Request $request)
    {
        $fieldName = trim((string) $request->input('field_name', ''));
        $filePath = trim((string) $request->input('file_path', ''));
        $filePath = preg_replace('#^storage/#', '', $filePath); // normalisasi: DB menyimpan tanpa prefix storage/
        $requestUserId = $request->input('user_id');

        // Konteks admin: user_id ada (route admin.santri.file.delete). Konteks santri: tanpa user_id.
        if ($requestUserId !== null && $requestUserId !== '') {
            if (!$fieldName || !$filePath || !$requestUserId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Field name, file path, dan user ID harus diisi'
                ], 422);
            }
            $user = User::findOrFail($requestUserId);
        } else {
            if (!$fieldName || !$filePath) {
                return response()->json([
                    'success' => false,
                    'message' => 'Field name dan file path harus diisi'
                ], 422);
            }
            $user = $this->getCurrentUser();
        }

        try {
            $dbField = BiodataFieldService::mapFieldToColumn($fieldName);
            $usersColumns = $this->getUsersTableColumns();
            $shouldSaveToUsersTable = in_array($dbField, $usersColumns);

            $actualFieldName = $fieldName;

            // Get current value
            if ($shouldSaveToUsersTable) {
                $currentValue = $user->$dbField ?? null;
            } else {
                $currentValue = $user->getBiodataField($fieldName);

                // Resolusi wali: field wali disimpan dengan prefix ayah_, ibu_, wali_ di user_biodata_fields
                // (mis. field_name "ijazah_ayah" dari form → disimpan sebagai "ayah_ijazah_ayah").
                // Query langsung ke DB agar tidak bergantung pada cache.
                if (!$currentValue) {
                    $waliCandidates = $user->biodataFields()
                        ->whereIn('field_name', ['ayah_' . $fieldName, 'ibu_' . $fieldName, 'wali_' . $fieldName])
                        ->get();
                    foreach ($waliCandidates as $row) {
                        $candidate = $row->field_value;
                        if ($candidate === null || $candidate === '') {
                            continue;
                        }
                        $containsPath = false;
                        if (is_string($candidate)) {
                            if (trim($candidate) === $filePath || trim(preg_replace('#^storage/#', '', $candidate)) === $filePath) {
                                $containsPath = true;
                            } else {
                                $decoded = json_decode($candidate, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                    foreach ($decoded as $p) {
                                        $pNorm = trim(preg_replace('#^storage/#', '', (string) $p));
                                        if ($pNorm === $filePath) {
                                            $containsPath = true;
                                            break;
                                        }
                                    }
                                }
                            }
                        }
                        if ($containsPath) {
                            $currentValue = $candidate;
                            $actualFieldName = $row->field_name;
                            break;
                        }
                    }
                }
            }

            if (!$currentValue) {
                return response()->json([
                    'success' => false,
                    'message' => 'File tidak ditemukan'
                ], 404);
            }

            // Parse current value (could be JSON array or single string)
            $files = [];
            if (is_string($currentValue)) {
                $decoded = json_decode($currentValue, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $files = $decoded;
                } else {
                    $files = [$currentValue];
                }
            } elseif (is_array($currentValue)) {
                $files = $currentValue;
            }

            // Remove file from array (bandingkan path ternormalisasi)
            $filePathNorm = $filePath;
            $files = array_values(array_filter($files, function ($path) use ($filePathNorm) {
                $p = trim(preg_replace('#^storage/#', '', (string) $path));
                return $p !== $filePathNorm;
            }));

            // Delete file from storage
            if (Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }

            // Update database
            if (count($files) === 0) {
                $newValue = null;
            } elseif (count($files) === 1) {
                $newValue = $files[0];
            } else {
                $newValue = json_encode($files);
            }

            DB::beginTransaction();
            try {
                if ($shouldSaveToUsersTable) {
                    $user->update([$dbField => $newValue]);
                } else {
                    $this->fieldService->saveFields($user->id, [$actualFieldName => $newValue]);
                }
                DB::commit();

                Cache::forget("biodata_field_{$user->id}_{$actualFieldName}");

                return response()->json([
                    'success' => true,
                    'message' => 'File berhasil dihapus',
                    'remaining_files' => $files
                ]);
            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }
        } catch (\Exception $e) {
            Log::error("Delete file failed: " . $e->getMessage(), [
                'user_id' => $user->id,
                'field_name' => $fieldName,
                'file_path' => $filePath
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus file: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Serve file biodata dengan authorization check
     *
     * @param Request $request
     * @param string $filePath
     * @return \Illuminate\Http\Response|\Illuminate\Http\JsonResponse
     */
    public function serveFile(Request $request)
    {
        try {
            // Get file path from query parameter or from URL path
            $filePath = $request->query('path');

            // If not in query, try to extract from request path
            if (!$filePath) {
                $requestPath = $request->path();
                // Remove 'biodata/file' prefix if exists
                $filePath = preg_replace('#^biodata/file/?#', '', $requestPath);
            }

            // Decode URL encoded path
            $filePath = urldecode($filePath);

            // Remove leading slash if exists
            $filePath = ltrim($filePath, '/');

            // Handle case where path might be double-encoded or have duplicate biodata/
            // If path starts with biodata/biodata/, remove the first one
            if (strpos($filePath, 'biodata/biodata/') === 0) {
                $filePath = substr($filePath, 8); // Remove first 'biodata/'
            }

            // Security: hanya izinkan path yang valid (biodata/)
            if (strpos($filePath, 'biodata/') !== 0) {
                Log::warning("Invalid file path access attempt", [
                    'file_path' => $filePath,
                    'request_path' => $request->path(),
                    'request_url' => $request->fullUrl(),
                    'query_path' => $request->query('path')
                ]);
                abort(403, 'Akses file tidak diizinkan: Path tidak valid');
            }

            // Check if file exists
            if (!Storage::disk('public')->exists($filePath)) {
                Log::warning("File not found in storage", [
                    'file_path' => $filePath,
                    'decoded_path' => $filePath,
                    'storage_path' => Storage::disk('public')->path($filePath),
                    'storage_exists' => file_exists(Storage::disk('public')->path($filePath)),
                    'directory_exists' => is_dir(dirname(Storage::disk('public')->path($filePath))),
                    'files_in_dir' => Storage::disk('public')->files(dirname($filePath))
                ]);
                abort(404, 'File tidak ditemukan: ' . $filePath);
            }

            $user = $this->getCurrentUser();
            $sessionUser = Session::get('user');

            // Get user ID from request (for admin access)
            $requestedUserId = $request->input('user_id');

            // Authorization check
            $canAccess = false;

            // User dapat mengakses file mereka sendiri
            if ($user && $user->id) {
                // Check if file belongs to this user
                $userId = $this->extractUserIdFromPath($filePath);
                if ($userId && $userId == $user->id) {
                    $canAccess = true;
                }
            }

            // Admin dan Staff dapat mengakses semua file
            // Tapi Admin Jenjang hanya bisa akses file dari jenjang mereka
            if (!$canAccess && $sessionUser && is_object($sessionUser) && isset($sessionUser->id)) {
                $sessionUserModel = User::with('role')->where('id', $sessionUser->id)->first();
                if ($sessionUserModel && $sessionUserModel->role) {
                    $roleName = $sessionUserModel->role->name;
                    if ($roleName === 'Administrator' || $roleName === 'Staff') {
                        // Check if admin jenjang
                        if ($sessionUserModel->assigned_jenjang_id) {
                            // Admin jenjang: hanya bisa akses file dari jenjang mereka
                            $userId = $this->extractUserIdFromPath($filePath);
                            if ($userId) {
                                $fileOwner = User::find($userId);
                                if ($fileOwner && $fileOwner->jenjang_id == $sessionUserModel->assigned_jenjang_id) {
                                    $canAccess = true;
                                }
                            }
                        } else {
                            // Super admin: bisa akses semua file
                            $canAccess = true;
                        }
                    }
                }
            }

            if (!$canAccess) {
                abort(403, 'Anda tidak memiliki izin untuk mengakses file ini');
            }

            // Get full path
            $fullPath = Storage::disk('public')->path($filePath);

            // Get file mime type
            $mimeType = Storage::disk('public')->mimeType($filePath);

            // Return file response
            return response()->file($fullPath, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="' . basename($filePath) . '"'
            ]);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            $userId = null;
            try {
                $user = $this->getCurrentUser();
                $userId = $user->id ?? null;
            } catch (\Exception $e2) {
                // Ignore error getting user
            }

            Log::error("Serve file failed: " . $e->getMessage(), [
                'file_path' => $filePath ?? null,
                'user_id' => $userId
            ]);

            abort(500, 'Terjadi kesalahan saat mengakses file');
        }
    }

    /**
     * Extract user ID from file path
     * Example: biodata/17/kk_17_1762746858.pdf -> 17
     *
     * @param string $filePath
     * @return int|null
     */
    private function extractUserIdFromPath($filePath)
    {
        // Pattern: biodata/{user_id}/filename
        if (preg_match('/biodata\/(\d+)\//', $filePath, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }
}
