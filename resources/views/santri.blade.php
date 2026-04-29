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
                                        <th>Asal Sekolah</th>
                                        <th>Daftar Ke Tingkat</th>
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
                <div class="modal-header pb-0">
                    <ul class="nav nav-tabs nav-line-tabs nav-line-tabs-2x">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#tab_santri">
                                <h3 class="modal-title">Profile Calon Santri</h3>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tab_wali">
                                <h3 class="modal-title">Wali Calon Santri</h3>
                            </a>
                        </li>
                    </ul>

                    <!--begin::Close-->
                    <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                        aria-label="Close">
                        <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                    </div>
                    <!--end::Close-->
                </div>

                <div class="modal-body">
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="tab_santri" role="tabpanel">
                            <div class="row">
                                <div class="col-sm-12 col-lg-6">
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">NIK</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold nik"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Nama</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold full_name"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Jenis Kelamin</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold jenis_kelamin"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">No Handphone</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold phone"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Email</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold email"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Tempat Lahir</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold tempat_lahir"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Tanggal Lahir</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold tanggal_lahir"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Daftar Ke Tingkat</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold jenjang"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Kategori</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold kategori"></span>
                                    </div>
                                </div>
                                <div class="col-sm-12 col-lg-6">
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Asal Daerah</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold kab_kota"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Asal Sekolah</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold asal_sekolah"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Tempat Tinggal</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold tempat_tinggal"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Kewarganegaraan</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold kewarganegaraan"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Saudara Kandung</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold saudara_kandung"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Saudara Tiri</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold saudara_tiri"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Anak Ke</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold anak_ke"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Berat Badan</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold berat_badan"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Tinggi Badan</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold tinggi_badan"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Golongan Darah</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold golongan_darah"></span>
                                    </div>
                                    <div class="row mb-3 ps-3">
                                        <span class="col-lg-5 col-sm-5 text-muted">Riwayat Penyakit</span>
                                        <span class="col-lg-7 col-sm-7 fw-bold riwayat_penyakit"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="tab_wali" role="tabpanel">
                            <div class="row">
                                <div class="col-sm-12 col-lg-3">
                                    <ul
                                        class="nav nav-tabs nav-pills border-0 flex-row flex-md-column me-5 mb-3 mb-md-0 fs-6">
                                        <li class="nav-item me-0">
                                            <a class="nav-link active" data-bs-toggle="tab" href="#ayah">Ayah</a>
                                        </li>
                                        <li class="nav-item me-0">
                                            <a class="nav-link" data-bs-toggle="tab" href="#ibu">Ibu</a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" data-bs-toggle="tab" href="#wali">Wali</a>
                                        </li>
                                    </ul>
                                </div>
                                <div class="col-sm-12 col-lg-9">
                                    <div class="tab-content">
                                        <div class="tab-pane fade show active" id="ayah" role="tabpanel">
                                            Belum diinput
                                        </div>
                                        <div class="tab-pane fade" id="ibu" role="tabpanel">Belum diinput</div>
                                        <div class="tab-pane fade" id="wali" role="tabpanel">Belum diinput</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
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
                ajax: '{{ route('santri.tryout.index') }}',
                columns: [{
                        data: 'id',
                        name: 'id'
                    },
                    {
                        data: 'full_name',
                    },
                    {
                        data: 'asal_sekolah',
                    },
                    {
                        data: 'jenjang.jenjang',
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
                url: '{{ route('santri.santri.get') }}',
                method: 'post',
                dataType: 'json',
                data: {
                    "_token": "{{ csrf_token() }}",
                    "id": id
                },
                success: function(user) {
                    $('.full_name').html(user.full_name)
                    $('.nik').html(user.nik)
                    $('.phone').html(user.phone)
                    $('.jenis_kelamin').html(user.jenis_kelamin)
                    $('.tempat_lahir').html(user.tempat_lahir)
                    $('.tanggal_lahir').html(user.tanggal_lahir)
                    $('.email').html(user.email)
                    $('.anak_ke').html(user.anak_ke)
                    $('.kab_kota').html(user.kab_kota)
                    $('.asal_sekolah').html(user.asal_sekolah)
                    $('.jenjang').html(user.jenjang.jenjang)
                    $('.kategori').html(user.kategori.kategori)
                    $('.tempat_tinggal').html(user.tempat_tinggal)
                    $('.kewarganegaraan').html(user.kewarganegaraan)
                    $('.saudara_kandung').html(user.saudara_kandung)
                    $('.saudara_tiri').html(user.saudara_tiri)
                    $('.berat_badan').html(user.berat_badan + " Kg")
                    $('.tinggi_badan').html(user.tinggi_badan + " cm")
                    $('.golongan_darah').html(user.golongan_darah)
                    $('.riwayat_penyakit').html(user.riwayat_penyakit)
                    user.wali.forEach(wali => {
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
                        $(`#${wali.type}`).html(qna)
                        console.log(wali);
                    });
                }
            })
        })
    </script>
@endpush
