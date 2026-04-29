@extends('layouts.main')

@section('content')
    <form action="https://psb.darulquran.sch.id/survey/action_dev" method="post">
        <ol>
            <li class="text-capitalize fs-5 mb-3">
                <div class="form-group-sm mb-3">
                    <label class="form-label fw-bold required">Karakteristik / Kurikulum Sekolah Asal</label>
                    <div class="form-check form-check-custom form-check-solid form-check-sm mb-1">
                        <input type="checkbox" class="form-check-input" id="customCheck_2_0" name="89730[]"
                            value="Sekolah Kurikulum Diknas (SD/SDIT/SMP/SMPIT)" checked="">
                        <label class="form-check-label text-gray-800" for="customCheck_2_0">Sekolah Kurikulum Diknas
                            (SD/SDIT/SMP/SMPIT)</label>
                    </div>
                    <div class="form-check form-check-custom form-check-solid form-check-sm mb-1">
                        <input type="checkbox" class="form-check-input" id="customCheck_2_1" name="89730[]"
                            value=" Sekolah Kurikulum Depag (MI)">
                        <label class="form-check-label text-gray-800" for="customCheck_2_1"> Sekolah Kurikulum Depag
                            (MI)</label>
                    </div>
                    <div class="form-check form-check-custom form-check-solid form-check-sm mb-1">
                        <input type="checkbox" class="form-check-input" id="customCheck_2_2" name="89730[]"
                            value=" Sekolah dengan Ijazah Paket A/B/C">
                        <label class="form-check-label text-gray-800" for="customCheck_2_2"> Sekolah dengan Ijazah Paket
                            A/B/C</label>
                    </div>
                    <div class="form-check form-check-custom form-check-solid form-check-sm mb-1">
                        <input type="checkbox" class="form-check-input" id="customCheck_2_3" name="89730[]"
                            value=" Sekolah dengan program ijazah kerjasama dengan sekolah lain">
                        <label class="form-check-label text-gray-800" for="customCheck_2_3"> Sekolah dengan program ijazah
                            kerjasama dengan sekolah lain</label>
                    </div>
                    <div class="form-check form-check-custom form-check-solid form-check-sm mb-1">
                        <input type="checkbox" class="form-check-input" id="customCheck_2_4" name="89730[]"
                            value=" Sekolah Berasrama">
                        <label class="form-check-label text-gray-800" for="customCheck_2_4"> Sekolah Berasrama</label>
                    </div>
                    <div class="form-check form-check-custom form-check-solid form-check-sm mb-1">
                        <input type="checkbox" class="form-check-input" id="customCheck_2_5" name="89730[]"
                            value=" Sekolah Non Asrama">
                        <label class="form-check-label text-gray-800" for="customCheck_2_5"> Sekolah Non Asrama</label>
                    </div>
                </div>
            </li>
            <li class="text-capitalize fs-5 mb-3">
                <div class="form-group-sm mb-3">
                    <label class="form-label fw-bold required">Motivasi Daftar Ke DQM</label>
                    <input type="text" class="form-control form-control-sm" name="89739"
                        value="Agar bisa menjadi pribadi yang mandiri, berakhlak dan islami">
                </div>
            </li>
        </ol>
        <hr>
        <div class="col-xl-12 text-right">
            <button class=" btn btn-success btn-block" type="submit"><i class="fas fa-save mr-2"></i> Simpan</button>
        </div>
    </form>
@endsection
