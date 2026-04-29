@extends('layouts.main')

@section('title', 'Laporan Staff')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="mb-6">
                    <h1 class="h3 mb-0">Laporan Staff</h1>
                    <p class="text-muted">Ringkasan performa referral dan detail laporan</p>
                </div>

                <!-- Summary Cards -->
                <div class="row g-4 mb-6">
                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-primary text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">{{ $referral_stats['total_referrals'] ?? 0 }}</div>
                                    <div class="fs-6">Total Referral</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-people fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-success text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">{{ $referral_stats['successful_referrals'] ?? 0 }}</div>
                                    <div class="fs-6">Referral Valid ({{ $payment_status_label ?? 'Sudah Bayar' }})</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-check-circle fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-warning text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">{{ $referral_stats['pending_referrals'] ?? 0 }}</div>
                                    <div class="fs-6">Referral Tidak Valid (Belum Bayar)</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-cross-circle fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-info text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">
                                        @if(($total_reward_unit ?? 'Pts') === 'Rp')
                                            Rp {{ number_format($total_reward_valid ?? 0, 0, ',', '.') }}
                                        @else
                                            {{ number_format($total_reward_valid ?? 0) }} Pts
                                        @endif
                                    </div>
                                    <div class="fs-6">Total Reward Valid</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-dollar fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Performance Chart -->
                <div class="row mb-6">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-chart-simple fs-4 me-2"></i>
                                    Performa Referral
                                </h5>
                            </div>
                            <div class="card-body">
                                <canvas id="performanceChart" height="100"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Detailed Reports -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-element-11 fs-4 me-2"></i>
                                    Detail Laporan Referral
                                </h5>
                            </div>
                            <div class="card-body">
                                @if (count($referral_history) > 0)
                                    <div class="table-responsive">
                                        <table
                                            class="table table-striped table-hover table-row-dashed align-middle gs-0 gy-3">
                                            <thead>
                                                <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                                                    <th>Tanggal</th>
                                                    <th>Kode Referral</th>
                                                    <th>User yang Direferral</th>
                                                    <th>Status</th>
                                                    <th>Reward</th>
                                                    <th>Points</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($referral_history as $history)
                                                    <tr>
                                                        <td>{{ \Carbon\Carbon::parse($history['created_at'])->format('d/m/Y H:i') }}
                                                        </td>
                                                        <td>
                                                            <span
                                                                class="badge badge-light-primary">{{ $history['referral_code_used'] }}</span>
                                                        </td>
                                                        <td>
                                                            <div>
                                                                <span
                                                                    class="fw-bold">{{ $history['referred_user']['full_name'] ?? 'N/A' }}</span>
                                                                <br>
                                                                <span
                                                                    class="text-muted fs-7">{{ $history['referred_user']['phone'] ?? 'N/A' }}</span>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <span
                                                                class="badge badge-light-{{ $history['status'] == 'completed' ? 'success' : 'warning' }}">
                                                                {{ ucfirst($history['status']) }}
                                                            </span>
                                                        </td>
                                                        <td>
                                                            @if ($history['reward_amount'])
                                                                <span
                                                                    class="text-success fw-semibold">+{{ number_format($history['reward_amount']) }}
                                                                    pts</span>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if ($history['points_earned'])
                                                                <span
                                                                    class="text-success fw-semibold">+{{ number_format($history['points_earned']) }}</span>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @else
                                    <div class="text-center text-muted py-6">
                                        <i class="ki-outline ki-chart-simple fs-3x mb-3"></i>
                                        <p class="mb-0">Belum ada data laporan</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        // Performance Chart
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('performanceChart').getContext('2d');

            // Sample data - in real implementation, this would come from the backend
            const performanceData = {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
                datasets: [{
                    label: 'Referral Berhasil',
                    data: [12, 19, 3, 5, 2, 3],
                    borderColor: 'rgb(75, 192, 192)',
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    tension: 0.1
                }, {
                    label: 'Reward Diklaim',
                    data: [8, 15, 2, 4, 1, 2],
                    borderColor: 'rgb(255, 99, 132)',
                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                    tension: 0.1
                }]
            };

            new Chart(ctx, {
                type: 'line',
                data: performanceData,
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                        },
                        title: {
                            display: true,
                            text: 'Performa Referral Bulanan'
                        }
                    }
                }
            });
        });
    </script>
@endpush
