@extends('layouts.main')

@section('content')
    @foreach ($data as $category => $item)
        <div class="card mb-3">
            <div class="card-header bg-dark">
                <h3 class="card-title text-white">{{ ucwords($category) }}</h3>
            </div>
            <div class="card-body p-0 pb-3 pe-3">
                @foreach ($item as $index => $i)
                    <div class="d-flex flex-stack py-5 border-bottom border-gray-300 border-bottom-dashed">
                        <div class="d-flex align-items-center">
                            <div class="ms-6">
                                <div class="d-flex align-items-center fs-5 fw-bold text-gray-900 text-hover-primary">
                                    {{ $i['title'] }}
                                </div>
                                <div class="fw-semibold text-muted">{{ $i['description'] }}</div>
                            </div>
                        </div>
                        @if (!count($i['tagihan']))
                            <div class="btn btn-danger py-1 d-flex justify-content-between align-items-center pay-button"
                                data-id="{{ $i['id'] }}" data-price="{{ $i['price'] }}"
                                data-title="{{ $i['title'] }}" style="width: 165px;">
                                <i class="ki-solid ki-lock fs-4 me-3"></i>
                                <div class="fs-5 fw-bold text-white">Rp {{ number_format($i['price'], 0, ',', '.') }}</div>
                            </div>
                        @else
                            <div class="btn btn-success py-1 d-flex justify-content-center align-items-center"
                                style="width: 165px;">
                                <div class="fs-5 fw-bold text-white">BUKA</div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach


    <div class="row row-cols-4 justify-content-center mt-6">
        @foreach ($data as $category => $item)
            @foreach ($item as $index => $i)
                <div class="col mb-5">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title text-center">{{ $i['title'] }}</h4>
                        </div>
                        <div class="card-body text-center">
                            <i class="ki-solid ki-book-square fs-5x"></i>
                            <div class="fw-semibold text-muted">{{ $i['description'] }}</div>
                            <span class="text-primary fw-bold"><i
                                    class="ki-solid ki-tag text-primary"></i>{{ $category }}</span>
                        </div>
                        <div class="card-footer py-1 bg-secondary">
                            <div class="btn btn-danger py-1 d-flex justify-content-between align-items-center">
                                <i class="ki-solid ki-lock fs-4 me-3"></i>
                                <div class="fs-5 fw-bold text-white">Rp 125.000</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        @endforeach
    </div>
@endsection

@push('scripts')
    <script src="https://app.sandbox.midtrans.com/snap/snap.js"
        data-client-key="{{ config('services.midtrans.clientKey') }}"></script>
    <script type="text/javascript">
        $('.pay-button').click(function(event) {
            event.preventDefault();

            const id = $(this).data('id')
            const title = $(this).data('title')
            const price = $(this).data('price')

            $.post("{{ route('santri.keuangan.pay') }}", {
                    _method: 'POST',
                    _token: '{{ csrf_token() }}',
                    item_id: id,
                    item_type: 'tryout',
                    item_name: title,
                    amount: price,
                },
                function(data, status) {
                    snapPay(data.snap_token)
                });
        });

        function snapPay(token) {
            snap.pay(token, {
                onSuccess: function(result) {
                    $.post(`{{ route('santri.keuangan.status-pay') }}`, {
                            _token: '{{ csrf_token() }}',
                            order_id: result.order_id,
                        },
                        function(data) {
                            location.reload();
                        });
                },

                onClose: function(params) {
                    location.reload();
                },

                onPending: function(result) {
                    location.reload();
                },

                onError: function(result) {
                    location.reload();
                }

            });
            return false;
        }
    </script>
@endpush
