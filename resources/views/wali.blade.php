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
@endsection
@push('scripts')
    <link href="assets/plugins/custom/datatables/datatables.bundle.css" rel="stylesheet" type="text/css" />
    <script src="assets/plugins/custom/datatables/datatables.bundle.js"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            $('#tbl_list').DataTable({
                processing: true,
                serverSide: true,
                ajax: '{{ route('santri.wali.index') }}',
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
        $(document).on('click', '.btn-detail', function() {
            const id = $(this).data('id')
            $.ajax({
                url: '{{ route('santri.wali.get') }}',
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
    </script>
@endpush
