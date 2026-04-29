@extends('layouts.main')

@push('styles')
<style>
    .tagihan-card { transition: all .2s ease; }
    .tagihan-card:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,.12); }
    .status-badge { font-size: .78rem; }
</style>
@endpush

@section('content')
<div class="row g-4">

    {{-- Ringkasan --}}
    <div class="col-12">
        <div class="row g-3">
            <div class="col-sm-4">
                <div class="card card-flush h-100">
                    <div class="card-body d-flex align-items-center gap-3 py-4">
                        <div class="symbol symbol-50px symbol-circle bg-light-primary">
                            <span class="symbol-label fs-2">💳</span>
                        </div>
                        <div>
                            <div class="text-muted fs-7 fw-semibold mb-1">Total Tagihan</div>
                            <div class="fw-bold fs-5 text-gray-800">Rp {{ number_format($totalAmount, 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card card-flush h-100 border border-success-subtle">
                    <div class="card-body d-flex align-items-center gap-3 py-4">
                        <div class="symbol symbol-50px symbol-circle bg-light-success">
                            <span class="symbol-label fs-2">✅</span>
                        </div>
                        <div>
                            <div class="text-muted fs-7 fw-semibold mb-1">Sudah Dibayar</div>
                            <div class="fw-bold fs-5 text-success">Rp {{ number_format($paidAmount, 0, ',', '.') }}</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-sm-4">
                <div class="card card-flush h-100 border {{ $unpaidAmount > 0 ? 'border-warning-subtle' : 'border-gray-200' }}">
                    <div class="card-body d-flex align-items-center gap-3 py-4">
                        <div class="symbol symbol-50px symbol-circle {{ $unpaidAmount > 0 ? 'bg-light-warning' : 'bg-light-secondary' }}">
                            <span class="symbol-label fs-2">⏳</span>
                        </div>
                        <div>
                            <div class="text-muted fs-7 fw-semibold mb-1">Belum Dibayar</div>
                            <div class="fw-bold fs-5 {{ $unpaidAmount > 0 ? 'text-warning' : 'text-muted' }}">Rp {{ number_format($unpaidAmount, 0, ',', '.') }}</div>
                            @if ($outstandingAmount > 0)
                                <div class="text-muted fs-8 mt-1">
                                    Termasuk sisa cicilan
                                    <span class="fw-semibold text-warning">Rp {{ number_format($outstandingAmount, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Info sisa cicilan jika ada --}}
    @if ($term && $term->outstanding_amount > 0)
    <div class="col-12">
        <div class="notice d-flex bg-light-warning rounded border-warning border border-dashed p-5">
            <i class="ki-outline ki-information-5 fs-2tx text-warning me-4"></i>
            <div>
                <h4 class="text-warning fw-bold mb-1">Ada Sisa Cicilan</h4>
                <div class="text-gray-700">Masih ada sisa cicilan daftar ulang sebesar
                    <strong>Rp {{ number_format($term->outstanding_amount, 0, ',', '.') }}</strong> yang belum ditagihkan.
                    Tagihan cicilan berikutnya akan dikirimkan oleh admin.
                </div>
            </div>
        </div>
    </div>
    @endif

    {{-- Daftar tagihan --}}
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title fw-bold">Riwayat Tagihan</h3>
                <div class="card-toolbar">
                    <div class="btn-group btn-group-sm" role="group">
                        <button type="button" class="btn btn-outline-secondary active filter-btn" data-filter="all">Semua</button>
                        <button type="button" class="btn btn-outline-secondary filter-btn" data-filter="pending">Pending</button>
                        <button type="button" class="btn btn-outline-secondary filter-btn" data-filter="paid">Lunas</button>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                @if ($tagihans->isEmpty())
                    <div class="text-center py-10 text-muted">
                        <i class="ki-outline ki-bill fs-3x mb-3 d-block"></i>
                        Belum ada tagihan.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" id="tagihan-table">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-5">No. Order</th>
                                    <th>Jenis</th>
                                    <th class="text-end">Nominal</th>
                                    <th class="text-end">Biaya Admin</th>
                                    <th class="text-end">Total</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Tgl</th>
                                    <th class="text-center pe-5">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($tagihans as $t)
                                @php
                                    $statusClass = match($t['status']) {
                                        'paid', 'settlement' => 'success',
                                        'pending'            => 'warning',
                                        'failed', 'cancel'   => 'danger',
                                        default              => 'secondary',
                                    };
                                    $statusLabel = match($t['status']) {
                                        'paid', 'settlement' => 'Lunas',
                                        'pending'            => 'Pending',
                                        'failed'             => 'Gagal',
                                        'cancel'             => 'Dibatalkan',
                                        default              => ucfirst($t['status']),
                                    };
                                    $typeLabel = match($t['item_type']) {
                                        'term'   => 'Daftar Ulang',
                                        'form'   => 'Formulir',
                                        'manual' => 'Manual',
                                        default  => ucfirst($t['item_type']),
                                    };
                                    $typeIcon = match($t['item_type']) {
                                        'term'   => '📋',
                                        'form'   => '📝',
                                        'manual' => '🗒️',
                                        default  => '💰',
                                    };
                                @endphp
                                <tr class="tagihan-row" data-status="{{ $t['status'] }}">
                                    <td class="ps-5">
                                        <div class="fw-semibold text-gray-800 fs-7 font-monospace">{{ $t['order_id'] }}</div>
                                        <div class="text-muted fs-8">{{ $t['created_at'] }}</div>
                                    </td>
                                    <td>
                                        <span class="me-1">{{ $typeIcon }}</span>
                                        <span class="fw-semibold">{{ $typeLabel }}</span>
                                        @if ($t['item_name'])
                                            <div class="text-muted fs-8">{{ $t['item_name'] }}</div>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold">Rp {{ number_format($t['amount'], 0, ',', '.') }}</td>
                                    <td class="text-end text-muted">Rp {{ number_format($t['admin_fee'], 0, ',', '.') }}</td>
                                    <td class="text-end fw-bold text-primary">Rp {{ number_format($t['total_amount'], 0, ',', '.') }}</td>
                                    <td class="text-center">
                                        <span class="badge badge-light-{{ $statusClass }} status-badge">{{ $statusLabel }}</span>
                                    </td>
                                    <td class="text-center text-muted fs-8">
                                        @if ($t['settlement_time'])
                                            {{ $t['settlement_time'] }}
                                        @else
                                            {{ $t['created_at'] }}
                                        @endif
                                    </td>
                                    <td class="text-center pe-5">
                                        @if ($t['status'] === 'pending')
                                            @if ($t['item_type'] === 'term')
                                                <a href="{{ route('santri.term.index') }}" class="btn btn-sm btn-warning">
                                                    Bayar Sekarang
                                                </a>
                                            @elseif ($t['snap_url'] && $t['snap_url'] !== 'manual-verifycation')
                                                <a href="{{ $t['snap_url'] }}" target="_blank" class="btn btn-sm btn-warning">
                                                    Bayar Sekarang
                                                </a>
                                            @else
                                                <span class="text-muted fs-8">Hubungi Admin</span>
                                            @endif
                                        @elseif (in_array($t['status'], ['paid', 'settlement']))
                                            <span class="text-success fw-semibold fs-8">✅ Lunas</span>
                                        @else
                                            <span class="text-muted fs-8">-</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    // Filter tagihan
    $('.filter-btn').on('click', function () {
        $('.filter-btn').removeClass('active');
        $(this).addClass('active');
        const filter = $(this).data('filter');
        if (filter === 'all') {
            $('.tagihan-row').show();
        } else if (filter === 'paid') {
            $('.tagihan-row').hide();
            $('.tagihan-row[data-status="paid"], .tagihan-row[data-status="settlement"]').show();
        } else {
            $('.tagihan-row').hide();
            $(`.tagihan-row[data-status="${filter}"]`).show();
        }
    });
</script>
@endpush
