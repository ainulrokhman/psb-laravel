@php
    use App\Helpers\ProgressHelper;
    use App\Helpers\UserHelper;

    $user = UserHelper::getCurrentUserForProfile();
    $progress = [];
    $currentStep = 1;
    $currentStepInfo = null;
    $nextStepInfo = null;
    $allStepsInfo = [];

    if ($user) {
        $progress = ProgressHelper::getProgressStatus($user);
        $currentStep = ProgressHelper::getCurrentStep($user);
        $currentStepInfo = ProgressHelper::getCurrentStepInfo($user);
        $nextStepInfo = ProgressHelper::getNextStepInfo($user);
        $allStepsInfo = ProgressHelper::getAllStepsInfo($user);
    }
@endphp

<div class="menu-item">

    <!-- Next Step Information -->
    @if ($nextStepInfo)
        <div class="menu-item">
            <div class="menu-content">
                <div class="separator mx-1 my-2"></div>
                <div class="px-3 py-2">
                    <div class="d-flex align-items-center mb-2">
                        <i class="fs-3 ki-solid {{ $nextStepInfo['icon'] }} text-warning me-3"></i>
                        <div>
                            <div class="fs-7 fw-bold text-light">Step Selanjutnya</div>
                            <div class="fs-8 text-gray-600">{{ $nextStepInfo['name'] }}</div>
                        </div>
                    </div>
                    <div class="fs-8 text-gray-600 mb-2">{{ $nextStepInfo['description'] }}</div>
                    <a href="{{ $nextStepInfo['url'] }}" class="btn btn-sm btn-warning">
                        <i class="ki-solid ki-arrow-right fs-6 me-1"></i>
                        Lanjutkan
                    </a>
                </div>
            </div>
        </div>
    @endif

    <!-- All Steps Overview -->
    @if ($allStepsInfo && count($allStepsInfo) > 0)
        <div class="menu-item">
            <div class="menu-content">
                <div class="separator mx-1 my-2"></div>
                <div class="px-3 py-2">
                    <div class="fs-7 fw-bold text-light mb-3">Semua Tahapan</div>
                    @foreach ($allStepsInfo as $stepInfo)
                        @if ($stepInfo['completed'])
                            <a href="{{ $stepInfo['url'] }}"
                                class="d-flex align-items-center mb-2 p-2 rounded bg-light-success text-decoration-none">
                                <div class="me-3">
                                    <i class="ki-solid ki-check-circle fs-4 text-success"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fs-8 fw-bold text-success">
                                        {{ $stepInfo['name'] }}
                                    </div>
                                    <div class="fs-9 text-gray-500">{{ $stepInfo['description'] }}</div>
                                </div>
                            </a>
                        @elseif ($stepInfo['is_current'])
                            <a href="{{ $stepInfo['url'] }}"
                                class="d-flex align-items-center mb-2 p-2 rounded bg-light-primary text-decoration-none">
                                <div class="me-3">
                                    <i class="ki-solid ki-arrow-right fs-4 text-primary"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fs-8 fw-bold text-primary">
                                        {{ $stepInfo['name'] }}
                                    </div>
                                    <div class="fs-9 text-gray-500">{{ $stepInfo['description'] }}</div>
                                </div>
                            </a>
                        @else
                            <div class="d-flex align-items-center mb-2 p-2 rounded bg-light-gray">
                                <div class="me-3">
                                    @if ($stepInfo['is_accessible'])
                                        <i class="ki-solid ki-arrow-right fs-4 text-warning"></i>
                                    @else
                                        <i class="ki-solid ki-lock fs-4 text-gray-400"></i>
                                    @endif
                                </div>
                                <div class="flex-grow-1">
                                    <div class="fs-8 fw-bold text-gray-600">
                                        {{ $stepInfo['name'] }}
                                    </div>
                                    <div class="fs-9 text-gray-500">{{ $stepInfo['description'] }}</div>
                                </div>
                                @if ($stepInfo['is_accessible'] && !$stepInfo['completed'])
                                    <a href="{{ $stepInfo['url'] }}" class="btn btn-sm btn-light-primary">
                                        <i class="ki-solid ki-arrow-right fs-6"></i>
                                    </a>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- Progress Indicator -->
    <div class="menu-item">
        <div class="menu-content">
            <div class="separator mx-1 my-2"></div>
            <div class="px-3 py-2">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fs-7 fw-bold text-gray-600">Progress</span>
                    <span
                        class="fs-7 fw-bold text-primary">{{ \App\Helpers\ProgressHelper::getProgressPercentage($user) }}%</span>
                </div>
                <div class="progress" style="height: 4px;">
                    <div class="progress-bar bg-primary" role="progressbar"
                        style="width: {{ \App\Helpers\ProgressHelper::getProgressPercentage($user) }}%"
                        aria-valuenow="{{ \App\Helpers\ProgressHelper::getProgressPercentage($user) }}"
                        aria-valuemin="0" aria-valuemax="100">
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--end:Menu item-->

    <!-- Menu Tambahan -->
    {{-- <div class="menu-item">
        <div class="menu-content">
            <div class="separator mx-1 my-2"></div>
        </div>
    </div>

    <!-- Wawancara Menu -->
    <div class="menu-item">
        <a class="menu-link {{ request()->routeIs('interview.index') ? 'active' : '' }}"
            href="{{ route('interview.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-message-question"></i>
            </span>
            <span class="menu-title">Formulir Wawancara</span>
        </a>
    </div> --}}
    <!-- Menu Tagihan Saya -->
    @if ($user)
    <div class="menu-item">
        <div class="menu-content">
            <div class="separator mx-1 my-2"></div>
        </div>
    </div>
    <div class="menu-item">
        <a class="menu-link {{ request()->routeIs('santri.tagihan.*') ? 'active' : '' }}"
            href="{{ route('santri.tagihan.index') }}">
            <span class="menu-icon me-5">
                <i class="fs-3 ki-solid ki-bill"></i>
            </span>
            <span class="menu-title">Tagihan Saya</span>
        </a>
    </div>
    @endif

</div>
