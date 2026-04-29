@extends('layouts.main')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="tbl_list" class="table table-stripped table-bordered">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Nama</th>
                                        <th>Penghasilan</th>
                                        <th>Anak</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>

                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" tabindex="-1" id="show-user">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h3 class="modal-title">Identitas Wali</h3>

                    <!--begin::Close-->
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                    <!--end::Close-->
                </div>

                <div class="modal-body">
                </div>

                <div class="modal-footer">
                    {{-- <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary">Save changes</button> --}}
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteConfirmModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Hapus Data Wali</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Peringatan!</strong> Tindakan ini tidak dapat dibatalkan.
                    </div>
                    <p id="deleteConfirmMessage">Apakah Anda yakin ingin menghapus data wali ini?</p>
                    <div class="alert alert-info">
                        <strong>Perhatian:</strong>
                        <ul>
                            <li>Data wali akan dihapus secara permanen</li>
                            <li>Data terkait dengan user akan tetap ada</li>
                            <li>Tindakan ini tidak dapat dibatalkan</li>
                        </ul>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                        <i class="fas fa-trash"></i> Hapus Data Wali
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <link href="assets/plugins/custom/datatables/datatables.bundle.css" rel="stylesheet" type="text/css" />
    <script src="assets/plugins/custom/datatables/datatables.bundle.js"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            $('#tbl_list').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('admin.wali.index') }}',
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'nama',
                    },
                    {
                        data: "penghasilan",
                    },
                    {
                        data: "user.full_name",
                    },
                    {
                        data: 'action'
                    },

                ]
            });
        });
        let currentDeleteWaliId = null;

        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id')
            $.ajax({
                url: '{{ route('admin.wali.get') }}',
                method: 'post',
                dataType: 'json',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "id": id
                },
                success: function(wali) {
                    const qna = `
                                    <div class="row">
                                        <div class="col-sm-12 col-lg-6">
                                            <div class="row mb-3 ps-3">
                                                <span class="col-lg-5 col-sm-5 text-muted">Nama Lengkap</span>
                                                <span class="col-lg-7 col-sm-7 fw-bold">${wali.nama}</span>
                                            </div>
                                            <div class="row mb-3 ps-3">
                                                <span class="col-lg-5 col-sm-5 text-muted">Tempat Lahir</span>
                                                <span class="col-lg-7 col-sm-7 fw-bold">${wali.tempat_lahir}</span>
                                            </div>
                                            <div class="row mb-3 ps-3">
                                                <span class="col-lg-5 col-sm-5 text-muted">Tanggal Lahir</span>
                                                <span class="col-lg-7 col-sm-7 fw-bold">${wali.tanggal_lahir}</span>
                                            </div>
                                            <div class="row mb-3 ps-3">
                                                <span class="col-lg-5 col-sm-5 text-muted">Status</span>
                                                <span class="col-lg-7 col-sm-7 fw-bold">${wali.status}</span>
                                            </div>
                                            <div class="row mb-3 ps-3">
                                                <span class="col-lg-5 col-sm-5 text-muted">Tempat Tinggal</span>
                                                <span class="col-lg-7 col-sm-7 fw-bold">${wali.tempat_tinggal}</span>
                                            </div>
                                            <div class="row mb-3 ps-3">
                                                <span class="col-lg-5 col-sm-5 text-muted">Nomor Handpone</span>
                                                <span class="col-lg-7 col-sm-7 fw-bold">${wali.no_hp}</span>
                                            </div>
                                        </div>
                                        <div class="col-sm-12 col-lg-6">
                                            <div class="row mb-3 ps-3">
                                                <span class="col-lg-5 col-sm-5 text-muted">Pekerjaan</span>
                                                <span class="col-lg-7 col-sm-7 fw-bold">${wali.pekerjaan}</span>
                                            </div>
                                            <div class="row mb-3 ps-3">
                                                <span class="col-lg-5 col-sm-5 text-muted">Jabatan</span>
                                                <span class="col-lg-7 col-sm-7 fw-bold">${wali.jabatan}</span>
                                            </div>
                                            <div class="row mb-3 ps-3">
                                                <span class="col-lg-5 col-sm-5 text-muted">Nama Instansi</span>
                                                <span class="col-lg-7 col-sm-7 fw-bold">${wali.instansi}</span>
                                            </div>
                                            <div class="row mb-3 ps-3">
                                                <span class="col-lg-5 col-sm-5 text-muted">Pendidikan Terakhir</span>
                                                <span class="col-lg-7 col-sm-7 fw-bold">${wali.pendidikan}</span>
                                            </div>
                                            <div class="row mb-3 ps-3">
                                                <span class="col-lg-5 col-sm-5 text-muted">Penghasilan Rata-rata Perbulan</span>
                                                <span class="col-lg-7 col-sm-7 fw-bold">${wali.penghasilan}</span>
                                            </div>
                                            <div class="row mb-3 ps-3">
                                                <span class="col-lg-5 col-sm-5 text-muted">Jumlah Keluarga Yang Ditanggung</span>
                                                <span class="col-lg-7 col-sm-7 fw-bold">${wali.tanggungan}</span>
                                            </div>
                                        </div>
                                    </div>
                                    `
                    $('.modal-body').html(qna)
                }
            })
        })

        // Handle delete button click
        $(document).on('click', '.btn-delete', function() {
            const id = $(this).data('id');
            currentDeleteWaliId = id;

            // Get wali data for confirmation
            $.ajax({
                url: '{{ route('admin.wali.get') }}',
                method: 'post',
                dataType: 'json',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "id": id
                },
                success: function(wali) {
                    $('#deleteConfirmMessage').text(
                        `Apakah Anda yakin ingin menghapus data wali "${wali.nama}"?`);
                    const modal = new bootstrap.Modal(document.getElementById('deleteConfirmModal'));
                    modal.show();
                },
                error: function() {
                    alert('Gagal mengambil data wali');
                }
            });
        });

        // Handle confirm delete button click
        $('#confirmDeleteBtn').click(function() {
            if (currentDeleteWaliId) {
                $.ajax({
                    url: '{{ route('admin.wali.delete') }}',
                    method: 'post',
                    dataType: 'json',
                    data: {
                        "_token": "{{ csrf_token() }}",
                        "id": currentDeleteWaliId
                    },
                    success: function(response) {
                        if (response.success) {
                            alert(response.message);
                            $('#tbl_list').DataTable().ajax.reload();
                            const modal = bootstrap.Modal.getInstance(document.getElementById(
                                'deleteConfirmModal'));
                            modal.hide();
                        } else {
                            alert(response.message);
                        }
                    },
                    error: function(xhr) {
                        const response = xhr.responseJSON;
                        alert(response?.message || 'Gagal menghapus data wali');
                    }
                });
            }
        });
    </script>
@endpush
