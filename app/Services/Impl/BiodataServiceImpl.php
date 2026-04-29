<?php

namespace App\Services\Impl;

use App\Models\User;
use App\Models\Wali;
use App\Services\BiodataService;
use App\Services\BiodataFieldService;
use App\Helpers\UserHelper;
use Illuminate\Http\Request;

class BiodataServiceImpl implements BiodataService
{
    private BiodataFieldService $fieldService;

    public function __construct(BiodataFieldService $fieldService)
    {
        $this->fieldService = $fieldService;
    }

    function updateWali($type, Request $request)
    {
        $user = UserHelper::getCurrentUser();
        $input = $request->input();
        $waliId = $input['wali_id'] ?? null;

        // Data untuk tabel wali (statis)
        $waliData = [
            'type' => $type,
            'nama' => $input['nama'],
            'pekerjaan' => $input['pekerjaan'],
            'tempat_lahir' => $input['tempat_lahir'],
            // 'jabatan' => $input['jabatan'],
            'tanggal_lahir' => $input['tanggal_lahir'],
            'instansi' => $input['instansi'] ?? null,
            'status' => $input['status'] ?? null,
            'pendidikan' => $input['pendidikan'] ?? null,
            'tempat_tinggal' => $input['tempat_tinggal'],
            'penghasilan' => $input['penghasilan'],
            'no_hp' => $input['handpone'] ?? null,
            'tanggungan' => $input['tanggungan'] ?? null,
        ];

        // Jika wali_id tidak ada, cek apakah sudah ada record wali dengan type yang sama
        if (empty($waliId)) {
            $existingWali = Wali::where('user_id', $user->id)
                ->where('type', $type)
                ->first();
            
            if ($existingWali) {
                // Update existing record
                $waliId = $existingWali->id;
                Wali::where('id', $waliId)->update($waliData);
            } else {
                // Insert new record
                $waliData['user_id'] = $user->id;
                Wali::insert($waliData);
            }
        } else {
            // Update dengan wali_id yang diberikan
            Wali::where('id', $waliId)->update($waliData);
        }

        // Simpan ke user_biodata_fields (dinamis) dengan prefix type
        $prefix = $type . '_';
        $biodataFields = [];
        foreach ($waliData as $key => $value) {
            if ($key !== 'type' && $key !== 'user_id') {
                $biodataFields[$prefix . $key] = $value;
            }
        }
        $this->fieldService->saveFields($user->id, $biodataFields);
    }
}
