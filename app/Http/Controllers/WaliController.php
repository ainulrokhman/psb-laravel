<?php

namespace App\Http\Controllers;

use App\Models\Wali;
use App\Traits\JenjangFilterable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class WaliController extends Controller
{
    use JenjangFilterable;

    public function show()
    {
        if (request()->ajax()) {
            $wali = Wali::with('user');
            
            // Apply jenjang filter for Admin Jenjang (via user relation)
            $wali = $this->applyJenjangFilterViaRelation($wali, 'user');
            
            return DataTables::of($wali)
                ->addColumn('action', function ($wali) {
                    return
                        <<<EOD
                            <div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                                <div class="badge text-light bg-primary btn-detail" role="button" data-id="$wali->id" data-bs-toggle="modal" data-bs-target="#show-user">Detail</div>
                                <div class="badge text-light bg-danger btn-delete" role="button" data-id="$wali->id">Hapus</div>
                            </div>
                        EOD;
                })
                ->rawColumns(['action'])
                ->make();
        }
        $data['page_title'] = "Data Wali";
        $data['user'] = Session::get('user');
        return view('admin.wali', $data);
    }

    public function getWali(Request $request)
    {
        $id = $request->input('id');
        $wali = Wali::where('id', '=', $id)
            ->with('user')
            ->first();
        echo json_encode($wali);
    }

    public function deleteWali(Request $request)
    {
        try {
            $id = $request->input('id');
            $wali = Wali::findOrFail($id);

            // Get the associated user
            $user = $wali->user;

            // Validasi akses jenjang untuk admin jenjang
            if ($user) {
                $this->authorizeJenjangAccess($user->jenjang_id, $request);
            }

            // Check if the associated user has important relationships
            if ($user) {
                $hasFormAnswers = $user->formAnswer()->exists();
                $hasReferrals = $user->referralsGiven()->exists() || $user->referralsReceived()->exists();
                $hasReferralCodes = $user->referralCodes()->exists();

                if ($hasFormAnswers || $hasReferrals || $hasReferralCodes) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data wali tidak dapat dihapus karena user terkait memiliki data penting (form answers, referrals, atau referral codes)'
                    ], 400);
                }
            }

            // Delete the wali record
            $wali->delete();

            return response()->json([
                'success' => true,
                'message' => 'Data wali berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus data wali: ' . $e->getMessage()
            ], 500);
        }
    }
}
