@extends('layouts.main')

@push('styles')
<style>
    .stat-card {
        transition: transform 0.2s;
    }
    .stat-card:hover {
        transform: translateY(-2px);
    }
    .chart-container {
        height: 300px;
    }
</style>
@endpush

@section('content')
    <div class="container-fluid">
        <!-- Page Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h1 class="h3 mb-0 text-gray-800">Dashboard PSB Online</h1>
                        <p class="text-muted">Statistik Pendaftaran dan Pembayaran</p>
                    </div>
                    <div class="text-muted">
                        <small>Terakhir diupdate: {{ now()->format('d/m/Y H:i') }}</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Summary Cards -->
        <div class="row mb-4">
            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-left-primary shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                    Total Pendaftar
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $total_pendaftar }}</div>
                                <div class="text-xs text-muted">Santri Terdaftar</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-users fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-left-success shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                    Uang Terkumpul
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">
                                    Rp {{ number_format($payment_summary['total_uang_terkumpul'] ?? 0, 0, ',', '.') }}
                                </div>
                                <div class="text-xs text-muted">Pembayaran Lunas (Paid + Settlement)</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-left-info shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                    Persentase Lunas
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $payment_summary['persentase_bayar'] ?? 0 }}%</div>
                                <div class="text-xs text-muted">Tingkat Pembayaran Lunas</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-percentage fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-md-6 mb-4">
                <div class="card stat-card border-left-warning shadow h-100 py-2">
                    <div class="card-body">
                        <div class="row no-gutters align-items-center">
                            <div class="col mr-2">
                                <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                    Belum Bayar
                                </div>
                                <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $payment_summary['belum_bayar'] ?? 0 }}</div>
                                <div class="text-xs text-muted">Menunggu Pembayaran</div>
                            </div>
                            <div class="col-auto">
                                <i class="fas fa-clock fa-2x text-gray-300"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mb-4">
            <!-- Payment Comparison Chart -->
            <div class="col-xl-8 col-lg-7">
                <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Status Pembayaran (Lunas = Paid + Settlement)</h6>
                </div>
                    <div class="card-body">
                        <div class="chart-container">
                            <canvas id="paymentChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Payment Summary -->
            <div class="col-xl-4 col-lg-5">
                <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Ringkasan Pembayaran (Lunas = Paid + Settlement)</h6>
                </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-12 mb-3">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-success text-white rounded">
                                    <div>
                                        <h5 class="mb-0">{{ $payment_summary['sudah_bayar'] ?? 0 }}</h5>
                                        <small>Sudah Bayar (Lunas)</small>
                                    </div>
                                    <i class="fas fa-check-circle fa-2x"></i>
                                </div>
                            </div>
                            <div class="col-12 mb-3">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-warning text-white rounded">
                                    <div>
                                        <h5 class="mb-0">{{ $payment_summary['belum_bayar'] ?? 0 }}</h5>
                                        <small>Belum Bayar</small>
                                    </div>
                                    <i class="fas fa-clock fa-2x"></i>
                                </div>
                            </div>
                            <div class="col-12 mb-3">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-info text-white rounded">
                                    <div>
                                        <h5 class="mb-0">{{ $payment_summary['persentase_bayar'] ?? 0 }}%</h5>
                                        <small>Persentase Lunas</small>
                                    </div>
                                    <i class="fas fa-percentage fa-2x"></i>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="d-flex justify-content-between align-items-center p-3 bg-primary text-white rounded">
                                    <div>
                                        <h5 class="mb-0">{{ $payment_summary['total_santri'] ?? 0 }}</h5>
                                        <small>Total Santri</small>
                                    </div>
                                    <i class="fas fa-users fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail per Jenjang -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Detail Pendaftar per Unit (Jenjang)</h6>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach ($pendaftar_by_jenjang as $jenjang)
                                <div class="col-md-4 mb-4">
                                    <div class="card border-left-primary shadow-sm">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="text-primary font-weight-bold">{{ $jenjang['jenjang'] }}</h6>
                                                    <small class="text-muted">{{ $jenjang['kategori'] }}</small>
                                                </div>
                                                <div class="text-right">
                                                    <h4 class="text-primary mb-0">{{ $jenjang['value'] }}</h4>
                                                    <small class="text-muted">Pendaftar</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail per Kategori -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <p class="card-title mb-0">Detail Pendaftar per Kategori</p>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach ($pendaftar_by_kategori as $kategori)
                                <div class="col-md-4 mb-4">
                                    <div class="card border-left-success">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="text-success font-weight-bold">{{ $kategori['kategori'] }}
                                                    </h6>
                                                    <small class="text-muted">Kategori Pendaftar</small>
                                                </div>
                                                <div class="text-right">
                                                    <h4 class="text-success mb-0">{{ $kategori['value'] }}</h4>
                                                    <small class="text-muted">Pendaftar</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Payment Details -->
        @if(isset($payment_details) && !empty($payment_details))
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Detail Status Pembayaran (Lunas = Paid + Settlement)</h6>
                </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Status</th>
                                        <th>Jumlah</th>
                                        <th>Total Uang</th>
                                        <th>Persentase</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($payment_details as $status => $detail)
                                    <tr>
                                        <td>
                                            <span class="badge badge-{{ 
                                                $status == 'lunas' ? 'success' : 
                                                ($status == 'settlement' ? 'success' : 
                                                ($status == 'paid' ? 'success' : 
                                                ($status == 'pending' ? 'warning' : 
                                                ($status == 'expire' ? 'danger' : 'secondary')))) 
                                            }}">
                                                {{ $status == 'lunas' ? 'Lunas (Paid + Settlement)' : ucfirst($status) }}
                                            </span>
                                        </td>
                                        <td>{{ $detail['count'] ?? 0 }}</td>
                                        <td>Rp {{ number_format($detail['total_amount'] ?? 0, 0, ',', '.') }}</td>
                                        <td>
                                            @if($payment_summary['total_santri'] > 0)
                                                {{ round((($detail['count'] ?? 0) / $payment_summary['total_santri']) * 100, 1) }}%
                                            @else
                                                0%
                                            @endif
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                                </div>
                            </div>
                                </div>
                            </div>
                                </div>
        @endif

        <!-- App Settings -->
        @if(isset($app_settings) && !empty($app_settings))
        <div class="row mb-4">
            <div class="col-12">
                <div class="card shadow">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Pengaturan Aplikasi</h6>
                            </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($app_settings as $key => $value)
                            <div class="col-md-6 mb-3">
                                <div class="d-flex justify-content-between">
                                    <span class="font-weight-bold">{{ ucwords(str_replace('_', ' ', $key)) }}:</span>
                                    <span class="text-muted">{{ $value }}</span>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Payment Chart
    const paymentData = @json($payment_comparison_data ?? []);
    const ctx = document.getElementById('paymentChart').getContext('2d');
    
    const labels = paymentData.map(item => item.category);
    const data = paymentData.map(item => item.count);
    const colors = paymentData.map(item => item.color);
    
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: colors,
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        padding: 20,
                        usePointStyle: true
                    }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const item = paymentData[context.dataIndex];
                            return item.category + ': ' + item.count + ' (' + item.description + ')';
                        }
                    }
                },
                title: {
                    display: true,
                    text: 'Status Pembayaran (Lunas = Paid + Settlement)'
                }
            }
        }
    });
});
</script>
@endpush
