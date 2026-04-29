@extends('layouts.main')

@section('content')
    <div class="row">
        <div class="col-sm-12 col-lg-5">
            <div class="card bg-primary">
                <div class="card-header">
                    <h3 class="card-title fw-bold mb-4 text-uppercase text-center text-light">
                        TANYA JAWAB SEPUTAR MEDICAL CHECK UP (MCU)
                    </h3>
                </div>
                <div class="card-body">
                    @foreach ($qna as $id => $item)
                        <div class="m-0">
                            <div class="d-flex align-items-center collapsible py-3 toggle mb-0 collapsed"
                                data-bs-toggle="collapse" data-bs-target="#answer_{{ $id }}" aria-expanded="false">
                                <div class="btn btn-sm btn-icon mw-20px btn-active-color-light me-5">
                                    <i class="ki-outline ki-minus-square toggle-on text-light fs-1"></i>
                                    <i class="ki-outline ki-plus-square toggle-off fs-1 text-light"></i>
                                </div>
                                <h4 class="text-light fw-bold cursor-pointer mb-0">
                                    {{ $item->question }}
                                </h4>
                            </div>
                            <div id="answer_{{ $id }}" class="fs-6 ms-1 collapse">
                                <div class="mb-4 text-light fw-semibold fs-6 ps-10">
                                    {!! $item->answer !!}
                                </div>
                            </div>
                            <div class="separator separator-dashed"></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
        <div class="col-sm-12 col-lg-7">
            <div class="card">
                <div class="card-header d-flex flex-row align-items-center">
                    <h3 class="card-title fw-bold mb-4 text-uppercase text-center">
                        SCREENING MEDICAL CHECK UP MCU
                    </h3>
                    <div><button class="btn btn-primary btn-sm"><i class="ki-outline ki-bill"></i>Bayar MCU</button></div>
                </div>
                <div class="card-body">
                    <form action="" style="text-align: justify;" method="post">
                        @csrf
                        <ol>
                            @foreach ($form as $item)
                                <li class="text-capitalize fs-5 mb-3">
                                    {!! AppHelper::instance()->buildForm($item) !!}
                                </li>
                            @endforeach
                        </ol>

                        <hr>
                        <div class="col-xl-12 text-right">
                            <button class=" btn btn-success" type="submit"> Simpan</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
