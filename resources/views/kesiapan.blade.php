@extends('layouts.main')

@section('content')
    <style>
        *,
        ::before,
        ::after {
            vertical-align: top;
        }
    </style>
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
@endsection
