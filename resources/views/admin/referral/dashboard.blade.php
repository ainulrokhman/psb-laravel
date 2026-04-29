@extends('layouts.main')

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-0">Dashboard Referral Admin</h1>
                        <p class="text-muted">Kelola sistem referral dan monitor aktivitas</p>
                    </div>
                    <div>
                        <button class="btn btn-outline-primary me-2" onclick="refreshStats()">
                            <i class="ki-outline ki-arrows-circle fs-4 me-1"></i>
                            Refresh
                        </button>
                        <a href="{{ route('admin.referral.settings') }}" class="btn btn-primary">
                            <i class="ki-outline ki-setting fs-4 me-1"></i>
                            Pengaturan
                        </a>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row g-4 mb-6">
                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-primary text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">{{ $stats['total_codes'] }}</div>
                                    <div class="fs-6">Total Kode Referral</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-tag fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-success text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">{{ $stats['active_codes'] }}</div>
                                    <div class="fs-6">Kode Aktif</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-check-circle fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-info text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">{{ $stats['completed_relationships'] }}</div>
                                    <div class="fs-6">Referral Berhasil</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-people fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-3 col-md-6">
                        <div class="card bg-warning text-white h-100">
                            <div class="card-body d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <div class="fs-2 fw-bold">{{ $stats['pending_rewards'] }}</div>
                                    <div class="fs-6">Reward Pending</div>
                                </div>
                                <div class="flex-shrink-0">
                                    <i class="ki-outline ki-gift fs-3x text-white-50"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Detailed Stats -->
                <div class="row g-4 mb-6">
                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-chart-simple fs-4 me-2"></i>
                                    Statistik Referral
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-6">
                                        <div class="bg-light-primary rounded p-3 text-center">
                                            <div class="fs-3 fw-bold text-primary">{{ $stats['total_relationships'] }}</div>
                                            <div class="text-muted">Total Relasi</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="bg-light-success rounded p-3 text-center">
                                            <div class="fs-3 fw-bold text-success">{{ $stats['claimed_rewards'] }}</div>
                                            <div class="text-muted">Reward Diklaim</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="bg-light-info rounded p-3 text-center">
                                            <div class="fs-3 fw-bold text-info">{{ $stats['total_rewards'] }}</div>
                                            <div class="text-muted">Total Reward</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="bg-light-warning rounded p-3 text-center">
                                            <div class="fs-3 fw-bold text-warning">{{ $stats['total_activities'] }}</div>
                                            <div class="text-muted">Total Aktivitas</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-notepad-edit fs-4 me-2"></i>
                                    Aktivitas Terbaru
                                </h5>
                            </div>
                            <div class="card-body">
                                @if ($stats['recent_activities']->count() > 0)
                                    <div class="timeline">
                                        @foreach ($stats['recent_activities'] as $activity)
                                            <div class="timeline-item">
                                                <div class="timeline-line w-40px"></div>
                                                <div class="timeline-icon symbol symbol-circle symbol-40px">
                                                    <div
                                                        class="symbol-label bg-light-{{ $activity->activity_type == 'referral_used' ? 'success' : ($activity->activity_type == 'reward_claimed' ? 'warning' : 'primary') }}">
                                                        <i
                                                            class="ki-outline ki-{{ $activity->activity_type == 'referral_used' ? 'check' : ($activity->activity_type == 'reward_claimed' ? 'gift' : 'user') }} fs-6"></i>
                                                    </div>
                                                </div>
                                                <div class="timeline-content m-0">
                                                    <div class="fs-6 fw-bold">
                                                        {{ $activity->user ? $activity->user->display_name : 'User Tidak Ditemukan' }}
                                                    </div>
                                                    <div class="text-muted fs-7">
                                                        {{ ucfirst(str_replace('_', ' ', $activity->activity_type)) }}
                                                    </div>
                                                    <div class="text-muted fs-8">
                                                        {{ $activity->created_at->diffForHumans() }}
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-center text-muted py-4">
                                        <i class="ki-outline ki-notepad-edit fs-1 mb-3"></i>
                                        <p>Belum ada aktivitas</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-setting fs-4 me-2"></i>
                                    Aksi Cepat
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-md-3">
                                        <a href="{{ route('admin.referral.codes') }}" class="btn btn-light-primary w-100 py-4">
                                            <i class="ki-outline ki-tag fs-2 me-2"></i>
                                            <div class="fw-bold">Kelola Kode</div>
                                            <div class="text-muted">Lihat semua kode referral</div>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="{{ route('admin.referral.relationships') }}" class="btn btn-light-info w-100 py-4">
                                            <i class="ki-outline ki-people fs-2 me-2"></i>
                                            <div class="fw-bold">Relasi Referral</div>
                                            <div class="text-muted">Monitor hubungan referral</div>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="{{ route('admin.referral.rewards') }}" class="btn btn-light-warning w-100 py-4">
                                            <i class="ki-outline ki-gift fs-2 me-2"></i>
                                            <div class="fw-bold">Kelola Reward</div>
                                            <div class="text-muted">Approve/reject reward</div>
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="{{ route('admin.referral.activities') }}" class="btn btn-light-success w-100 py-4">
                                            <i class="ki-outline ki-notepad-edit fs-2 me-2"></i>
                                            <div class="fw-bold">Log Aktivitas</div>
                                            <div class="text-muted">Lihat semua aktivitas</div>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        function refreshStats() {
            fetch('{{ route('admin.referral.api.stats') }}', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Update stats cards
                        document.querySelector('.card.bg-primary .fs-2').textContent = data.data.total_codes;
                        document.querySelector('.card.bg-success .fs-2').textContent = data.data.active_codes;
                        document.querySelector('.card.bg-info .fs-2').textContent = data.data.completed_relationships;
                        document.querySelector('.card.bg-warning .fs-2').textContent = data.data.pending_rewards;

                        // Show success message
                        toastr.success('Statistik berhasil diperbarui');
                    } else {
                        toastr.error(data.message || 'Gagal memperbarui statistik');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    toastr.error('Terjadi kesalahan saat memperbarui statistik');
                });
        }
    </script>
@endpush
