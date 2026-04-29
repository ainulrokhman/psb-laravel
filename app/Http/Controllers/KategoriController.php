<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Yajra\DataTables\DataTables;

class KategoriController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        if (request()->ajax()) {
            $query = Kategori::withCount('users');
            return DataTables::of($query)
                ->addIndexColumn()
                ->addColumn('status', function (Kategori $kategori) {
                    $enabled = $kategori->enabled ?? true;
                    $badgeClass = $enabled ? 'bg-success' : 'bg-secondary';
                    $badgeText = $enabled ? 'Enabled' : 'Disabled';
                    return <<<EOD
                        <span class="badge {$badgeClass}">{$badgeText}</span>
                    EOD;
                })
                ->addColumn('user_count', function (Kategori $kategori) {
                    return $kategori->users_count . ' pengguna';
                })
                ->addColumn('created_at', function (Kategori $kategori) {
                    return $kategori->created_at->format('d M Y H:i');
                })
                ->addColumn('action', function ($row) {
                    $enabled = $row->enabled ?? true;
                    $toggleClass = $enabled ? 'bg-warning' : 'bg-success';
                    $toggleText = $enabled ? 'Disable' : 'Enable';
                    return <<<EOD
                        <div class="btn-group btn-group-sm" role="group" aria-label="Basic example">
                            <div class="badge text-light bg-primary btn-detail" role="button" data-id="$row->id" data-bs-toggle="modal" data-bs-target="#modal-kategori">Ubah</div>
                            <div class="badge text-light {$toggleClass} btn-toggle-enabled" role="button" data-id="$row->id" data-enabled="{$enabled}">{$toggleText}</div>
                            <div class="badge text-light bg-danger btn-delete" role="button" data-id="$row->id">Hapus</div>
                        </div>
                    EOD;
                })
                ->rawColumns(['status', 'action'])
                ->make();
        }

        $data['page_title'] = 'Data Kategori';
        $data['user'] = Session::get('user');
        return view('admin.kategori', $data);
    }

    /**
     * Get data for edit form
     */
    public function getData(Request $request)
    {
        $id = $request->input('id');
        $data = Kategori::where('id', '=', $id)->first();
        echo json_encode($data);
    }

    /**
     * Store or update kategori
     */
    public function save(Request $request)
    {
        $request->validate([
            'kategori' => 'required|string|max:255|unique:kategoris,kategori,' . $request->input('id'),
        ], [
            'kategori.required' => 'Nama kategori wajib diisi',
            'kategori.string' => 'Nama kategori harus berupa teks',
            'kategori.max' => 'Nama kategori maksimal 255 karakter',
            'kategori.unique' => 'Nama kategori sudah ada'
        ]);

        $payload = [
            'id' => $request->input('id'),
            'kategori' => $request->input('kategori'),
        ];

        if ($payload['id']) {
            // Update existing
            $kategori = Kategori::findOrFail($payload['id']);
            $kategori->update(['kategori' => $payload['kategori']]);
            $message = 'Data berhasil diperbarui!';
        } else {
            // Create new (default enabled = true)
            Kategori::create([
                'kategori' => $payload['kategori'],
                'enabled' => true
            ]);
            $message = 'Data berhasil disimpan!';
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Delete kategori
     */
    public function delete($id)
    {
        try {
            $kategori = Kategori::findOrFail($id);

            // Check if kategori is being used by users
            $userCount = $kategori->users()->count();
            if ($userCount > 0) {
                return redirect()->back()->with('error', 'Kategori tidak dapat dihapus karena sedang digunakan oleh ' . $userCount . ' pengguna');
            }

            $kategori->delete();
            return redirect()->back()->with('success', 'Data berhasil dihapus!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Terjadi kesalahan saat menghapus data');
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $user = session('user');
        return view('admin.kategori-create', compact('user'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        return $this->save($request);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $kategori = Kategori::findOrFail($id);
        return response()->json($kategori);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $kategori = Kategori::findOrFail($id);
        $user = session('user');
        return view('admin.kategori-edit', compact('kategori', 'user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $request->merge(['id' => $id]);
        return $this->save($request);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        return $this->delete($id);
    }

    /**
     * Toggle enabled/disabled status
     */
    public function toggleEnabled(Request $request)
    {
        try {
            $id = $request->input('id');
            $enabled = $request->input('enabled', true);
            
            $kategori = Kategori::findOrFail($id);
            $kategori->update(['enabled' => (bool)$enabled]);
            
            $status = $enabled ? 'diaktifkan' : 'dinonaktifkan';
            return response()->json([
                'success' => true,
                'message' => "Kategori berhasil {$status}!"
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengubah status kategori'
            ], 500);
        }
    }
}
