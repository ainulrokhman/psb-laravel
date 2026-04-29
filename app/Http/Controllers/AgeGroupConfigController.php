<?php

namespace App\Http\Controllers;

use App\Models\AgeGroupConfig;
use App\Models\Jenjang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class AgeGroupConfigController extends Controller
{
    /**
     * Index page - list configs for a jenjang
     */
    public function index(Request $request)
    {
        $jenjangId = $request->input('jenjang_id');
        
        if (!$jenjangId) {
            return redirect()->route('admin.jenjang.index')
                ->with('error', 'Pilih jenjang terlebih dahulu');
        }

        $jenjang = Jenjang::findOrFail($jenjangId);

        if (request()->ajax()) {
            $query = AgeGroupConfig::where('jenjang_id', $jenjangId);
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('age_range', function ($row) {
                    $yearsMin = floor($row->min_age_months / 12);
                    $monthsMin = $row->min_age_months % 12;
                    $yearsMax = floor($row->max_age_months / 12);
                    $monthsMax = $row->max_age_months % 12;
                    
                    $minStr = $yearsMin . ' tahun';
                    if ($monthsMin > 0) {
                        $minStr .= ' ' . $monthsMin . ' bulan';
                    }
                    
                    $maxStr = $yearsMax . ' tahun';
                    if ($monthsMax > 0) {
                        $maxStr .= ' ' . $monthsMax . ' bulan';
                    }
                    
                    return $minStr . ' - ' . $maxStr . '<br><small>(' . $row->min_age_months . ' - ' . $row->max_age_months . ' bulan)</small>';
                })
                ->addColumn('action', function ($row) {
                    return <<<EOD
                        <div class="btn-group btn-group-sm" role="group">
                            <div class="badge text-light bg-primary btn-detail" 
                                 role="button" 
                                 data-id="$row->id" 
                                 data-bs-toggle="modal" 
                                 data-bs-target="#modal-config">Ubah</div>
                            <div class="badge text-light bg-danger btn-delete" 
                                 role="button" 
                                 data-id="$row->id">Hapus</div>
                        </div>
                    EOD;
                })
                ->rawColumns(['age_range', 'action'])
                ->make();
        }

        $data['page_title'] = 'Konfigurasi Kelompok Usia - ' . $jenjang->jenjang;
        $data['user'] = Session::get('user');
        $data['jenjang'] = $jenjang;
        $data['jenjang_id'] = $jenjangId;
        
        return view('admin.age_group_config', $data);
    }

    /**
     * Get config data for edit
     */
    public function getData(Request $request)
    {
        $id = $request->input('id');
        $data = AgeGroupConfig::findOrFail($id);
        return response()->json($data);
    }

    /**
     * Store new config
     */
    public function store(Request $request)
    {
        $request->validate([
            'jenjang_id' => 'required|exists:jenjangs,id',
            'group_name' => 'required|string|max:50',
            'min_age_months' => 'required|integer|min:0',
            'max_age_months' => 'required|integer|min:0|gte:min_age_months',
            'order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        AgeGroupConfig::create([
            'jenjang_id' => $request->jenjang_id,
            'group_name' => $request->group_name,
            'min_age_months' => $request->min_age_months,
            'max_age_months' => $request->max_age_months,
            'order' => $request->order ?? 0,
            'is_active' => $request->has('is_active') ? 1 : 0,
        ]);

        return redirect()->back()->with('success', 'Konfigurasi berhasil ditambahkan!');
    }

    /**
     * Update config
     */
    public function update(Request $request, $id)
    {
        $request->validate([
            'group_name' => 'required|string|max:50',
            'min_age_months' => 'required|integer|min:0',
            'max_age_months' => 'required|integer|min:0|gte:min_age_months',
            'order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $config = AgeGroupConfig::findOrFail($id);
        $config->update([
            'group_name' => $request->group_name,
            'min_age_months' => $request->min_age_months,
            'max_age_months' => $request->max_age_months,
            'order' => $request->order ?? $config->order,
            'is_active' => $request->has('is_active') ? 1 : 0,
        ]);

        return redirect()->back()->with('success', 'Konfigurasi berhasil diupdate!');
    }

    /**
     * Delete config
     */
    public function destroy($id)
    {
        $config = AgeGroupConfig::findOrFail($id);
        $config->delete();
        
        return redirect()->back()->with('success', 'Konfigurasi berhasil dihapus!');
    }
}
