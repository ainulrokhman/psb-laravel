@extends('layouts.main')

@push('styles')
    <style>
        .referral-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        .referral-code {
            font-size: 2rem;
            font-weight: bold;
            letter-spacing: 2px;
            background: rgba(255, 255, 255, 0.2);
            padding: 1rem;
            border-radius: 10px;
            text-align: center;
            margin: 1rem 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }

        .referral-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: white;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .status-completed {
            background: #d4edda;
            color: #155724;
        }

        .status-pending {
            background: #fff3cd;
            color: #856404;
        }

        .btn-referral {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 25px;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-referral:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            color: white;
        }

        .activity-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            background: white;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .activity-icon {
            font-size: 1.5rem;
            margin-right: 1rem;
        }

        .activity-content {
            flex: 1;
        }

        .activity-time {
            color: #666;
            font-size: 0.8rem;
        }
    </style>
@endpush

@section('content')
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <!-- Header -->
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h1 class="h3 mb-0">Dashboard Referal</h1>
                        <p class="text-muted">Kelola kode referal dan lihat statistik Anda</p>
                    </div>
                    <div>
                        <button class="btn btn-outline-primary me-2" onclick="refreshStats()">
                            <i class="ki-outline ki-arrows-circle fs-4 me-1"></i>
                            Refresh
                        </button>
                        <button class="btn btn-primary" onclick="shareCode()">
                            <i class="ki-outline ki-share fs-4 me-1"></i>
                            Bagikan Kode
                        </button>
                    </div>
                </div>

                <!-- Referral Code Card -->
                <div class="referral-card">
                    <div class="text-center">
                        <h4 class="mb-3">
                            <i class="ki-outline ki-gift fs-2 me-2"></i>
                            Kode Referal Anda
                        </h4>
                        <div class="referral-code" id="referralCode">
                            {{ $dashboard['referral_code'] ?? 'Loading...' }}
                        </div>
                        <p class="mb-3">Bagikan kode ini kepada teman untuk mendapatkan reward!</p>
                        <div class="d-flex justify-content-center gap-2">
                            <button class="btn btn-light" onclick="copyCode()">
                                <i class="ki-outline ki-copy fs-4 me-1"></i>
                                Copy
                            </button>
                            <button class="btn btn-light" onclick="generateNewCode()">
                                <i class="ki-outline ki-refresh fs-4 me-1"></i>
                                Generate Baru
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number" id="totalReferrals">{{ $dashboard['stats']['total_referrals'] ?? 0 }}</div>
                        <div class="stat-label">Total Referal</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" id="successfulReferrals">
                            {{ $dashboard['stats']['successful_referrals'] ?? 0 }}</div>
                        <div class="stat-label">Berhasil</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number" id="totalRewardValid">Rp
                            {{ number_format($dashboard['stats']['total_reward_valid'] ?? 0, 0, ',', '.') }}</div>
                        <div class="stat-label">Total Reward Valid</div>
                    </div>
                </div>

                <div class="row">
                    <!-- Recent Referrals -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-people fs-4 me-2"></i>
                                    Referal Terbaru
                                </h5>
                            </div>
                            <div class="card-body">
                                @if (count($dashboard['recent_referrals'] ?? []) > 0)
                                    @foreach ($dashboard['recent_referrals'] as $referral)
                                        <div class="referral-item">
                                            <div>
                                                <div class="fw-bold">{{ $referral['referred_user'] }}</div>
                                                <small class="text-muted">{{ $referral['phone'] }}</small>
                                            </div>
                                            <div>
                                                <span class="status-badge status-{{ $referral['status'] }}">
                                                    {{ ucfirst($referral['status']) }}
                                                </span>
                                                <div class="text-muted small">
                                                    {{ \Carbon\Carbon::parse($referral['created_at'])->diffForHumans() }}
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="text-center text-muted py-4">
                                        <i class="ki-outline ki-people fs-1 mb-3"></i>
                                        <p>Belum ada referal</p>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activities -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-notepad-edit fs-4 me-2"></i>
                                    Aktivitas Terbaru
                                </h5>
                            </div>
                            <div class="card-body">
                                @if (count($dashboard['recent_activities'] ?? []) > 0)
                                    @foreach ($dashboard['recent_activities'] as $activity)
                                        <div class="activity-item">
                                            <div class="activity-icon">{{ $activity['icon'] }}</div>
                                            <div class="activity-content">
                                                <div class="fw-bold">{{ $activity['description'] }}</div>
                                                <div class="activity-time">
                                                    {{ \Carbon\Carbon::parse($activity['created_at'])->diffForHumans() }}
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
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

                <!-- Total Reward Valid -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="ki-outline ki-gift fs-4 me-2"></i>
                                    Total Reward Valid
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="fs-2 fw-bold text-success" id="totalRewardValidCard">Rp
                                    {{ number_format($dashboard['stats']['total_reward_valid'] ?? 0, 0, ',', '.') }}</div>
                                <p class="text-muted mb-0 small">Reward dari siswa valid (sudah bayar formulir pendaftaran)
                                </p>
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
        // Global variables
        let currentReferralCode = '{{ $dashboard['referral_code'] ?? '' }}';

        // Copy referral code to clipboard
        function copyCode() {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(currentReferralCode).then(function() {
                    showToast('Kode referal berhasil disalin!', 'success');
                });
            } else {
                // Fallback for older browsers
                const textArea = document.createElement('textarea');
                textArea.value = currentReferralCode;
                document.body.appendChild(textArea);
                textArea.select();
                document.execCommand('copy');
                document.body.removeChild(textArea);
                showToast('Kode referal berhasil disalin!', 'success');
            }
        }

        // Generate new referral code
        function generateNewCode() {
            if (confirm('Apakah Anda yakin ingin membuat kode referal baru? Kode lama akan dinonaktifkan.')) {
                fetch('/referral/generate', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            currentReferralCode = data.data.code;
                            document.getElementById('referralCode').textContent = currentReferralCode;
                            showToast('Kode referal baru berhasil dibuat!', 'success');
                            refreshStats();
                        } else {
                            showToast(data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast('Terjadi kesalahan saat membuat kode baru', 'error');
                    });
            }
        }

        // Share referral code
        function shareCode() {
            fetch('/referral/links', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showShareModal(data.data);
                    } else {
                        showToast(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showToast('Terjadi kesalahan saat mengambil link berbagi', 'error');
                });
        }

        // Show share modal
        function showShareModal(data) {
            const modal = `
        <div class="modal fade" id="shareModal" tabindex="-1">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Bagikan Kode Referal</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Kode Referal:</label>
                            <div class="input-group">
                                <input type="text" class="form-control" value="${data.code}" readonly>
                                <button class="btn btn-outline-secondary" onclick="copyCode()">Copy</button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Pesan:</label>
                            <textarea class="form-control" rows="3" readonly>${data.links.copy_text}</textarea>
                        </div>
                        <div class="d-grid gap-2">
                            <a href="${data.links.whatsapp}" target="_blank" class="btn btn-success">
                                <i class="ki-outline ki-message fs-4 me-2"></i>
                                Bagikan via WhatsApp
                            </a>
                            <a href="${data.links.sms}" class="btn btn-info">
                                <i class="ki-outline ki-sms fs-4 me-2"></i>
                                Bagikan via SMS
                            </a>
                            <a href="${data.links.email}" class="btn btn-primary">
                                <i class="ki-outline ki-sms fs-4 me-2"></i>
                                Bagikan via Email
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

            // Remove existing modal if any
            const existingModal = document.getElementById('shareModal');
            if (existingModal) {
                existingModal.remove();
            }

            // Add modal to body
            document.body.insertAdjacentHTML('beforeend', modal);

            // Show modal
            const modalElement = new bootstrap.Modal(document.getElementById('shareModal'));
            modalElement.show();
        }

        // Refresh stats
        function refreshStats() {
            fetch('/referral/stats', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('totalReferrals').textContent = data.data.total_referrals;
                        document.getElementById('successfulReferrals').textContent = data.data.successful_referrals;
                        document.getElementById('totalRewards').textContent = new Intl.NumberFormat().format(data.data
                            .total_rewards);
                        document.getElementById('pendingRewards').textContent = new Intl.NumberFormat().format(data.data
                            .pending_rewards);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }

        // Load rewards
        function loadRewards() {
            fetch('/referral/rewards', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayRewards(data.data);
                    } else {
                        document.getElementById('rewardsContainer').innerHTML =
                            '<div class="text-center text-muted py-4"><p>Gagal memuat reward</p></div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('rewardsContainer').innerHTML =
                        '<div class="text-center text-muted py-4"><p>Terjadi kesalahan saat memuat reward</p></div>';
                });
        }

        // Display rewards
        function displayRewards(rewards) {
            if (rewards.length === 0) {
                document.getElementById('rewardsContainer').innerHTML = `
            <div class="text-center text-muted py-4">
                <i class="ki-outline ki-gift fs-1 mb-3"></i>
                <p>Belum ada reward</p>
            </div>
        `;
                return;
            }

            const rewardsHtml = rewards.map(reward => `
        <div class="referral-item">
            <div>
                <div class="fw-bold">${reward.formatted_value}</div>
                <small class="text-muted">${reward.type.charAt(0).toUpperCase() + reward.type.slice(1)}</small>
            </div>
            <div>
                ${reward.is_claimable ? 
                    `<button class="btn btn-sm btn-success" onclick="claimReward(${reward.id})">Klaim</button>` :
                    `<span class="status-badge status-${reward.status}">${reward.status}</span>`
                }
                <div class="text-muted small">
                    ${reward.expires_at ? `Expires: ${new Date(reward.expires_at).toLocaleDateString()}` : ''}
                </div>
            </div>
        </div>
    `).join('');

            document.getElementById('rewardsContainer').innerHTML = rewardsHtml;
        }

        // Claim reward
        function claimReward(rewardId) {
            if (confirm('Apakah Anda yakin ingin mengklaim reward ini?')) {
                fetch('/referral/claim', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                        },
                        body: JSON.stringify({
                            reward_id: rewardId
                        })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showToast('Reward berhasil diklaim!', 'success');
                            loadRewards();
                            refreshStats();
                        } else {
                            showToast(data.message, 'error');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast('Terjadi kesalahan saat mengklaim reward', 'error');
                    });
            }
        }

        // Show toast notification
        function showToast(message, type = 'info') {
            // Simple toast implementation
            const toast = document.createElement('div');
            toast.className =
                `alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show position-fixed`;
            toast.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
            toast.innerHTML = `
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

            document.body.appendChild(toast);

            // Auto remove after 5 seconds
            setTimeout(() => {
                if (toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 5000);
        }

        // Initialize page
        document.addEventListener('DOMContentLoaded', function() {
            refreshStats();
        });
    </script>
@endpush
