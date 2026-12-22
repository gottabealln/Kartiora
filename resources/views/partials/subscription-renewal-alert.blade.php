@php
    $subDaysLeft   = isset($subDaysLeft) ? (int) $subDaysLeft : null;
    $subExpiresAt  = $subExpiresAt ?? null;
    $subPlanLabel  = $subPlanLabel ?? 'Subscription';
    $subRenewUrl   = $subRenewUrl ?? '/admin/upgrade';
    $subStorageKey = $subStorageKey ?? 'kartiora_renewal_popup_seen';
    $graceDays     = \App\Services\SubscriptionGraceService::GRACE_DAYS;
    $showRenewal   = $subDaysLeft !== null && $subDaysLeft <= 7;
    $isSuspended   = $subDaysLeft !== null && $subDaysLeft < -$graceDays;
    $isInGrace     = $subDaysLeft !== null && $subDaysLeft <= 0 && $subDaysLeft >= -$graceDays;
    $graceLeft     = $isInGrace ? max(0, $graceDays + $subDaysLeft) : 0;
@endphp

@if($showRenewal)
<!-- Persistent Subscription Renewal / 3-Day Grace Period Notification Banner -->
<div class="py-2 px-3 text-white shadow-sm" style="background:{{ ($isSuspended || $isInGrace) ? 'linear-gradient(90deg,#991B1B,#DC2626)' : 'linear-gradient(90deg,#B45309,#F59E0B)' }};position:relative;z-index:1055;">
    <div class="container-xl d-flex flex-wrap align-items-center justify-content-between gap-2 small">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-{{ ($isSuspended || $isInGrace) ? 'exclamation-octagon-fill' : 'alarm-fill' }} fs-6"></i>
            <span>
                @if($isSuspended)
                    <strong>Account Suspended:</strong> Your <strong>{{ $subPlanLabel }}</strong> expired{{ $subExpiresAt ? ' on ' . $subExpiresAt : '' }} and the {{ $graceDays }}-day grace period has ended. Renew monthly or annually to restore access.
                @elseif($isInGrace)
                    <strong>{{ $graceDays }}-Day Grace Period:</strong> Your <strong>{{ $subPlanLabel }}</strong> expired{{ $subExpiresAt ? ' on ' . $subExpiresAt : '' }}.
                    {{ $graceLeft > 0 ? ($graceLeft . ' ' . ($graceLeft === 1 ? 'day' : 'days') . ' left') : 'Final day' }} before automatic account suspension!
                @else
                    <strong>Subscription Renewal Reminder:</strong> Your <strong>{{ $subPlanLabel }}</strong> expires in <strong>{{ $subDaysLeft }} {{ $subDaysLeft === 1 ? 'day' : 'days' }}</strong>{{ $subExpiresAt ? ' (' . $subExpiresAt . ')' : '' }}.
                @endif
            </span>
        </div>
        <a href="{{ $subRenewUrl }}" class="btn btn-sm btn-light rounded-pill px-3 fw-bold text-dark shadow-sm">
            <i class="bi bi-arrow-repeat me-1"></i>Renew Plan Now
        </a>
    </div>
</div>

<!-- Login Pop-Up Modal for Expiring / Grace Period Subscription -->
<div class="modal fade" id="kartioraRenewalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="p-4 text-white text-center" style="background:{{ ($isSuspended || $isInGrace) ? 'linear-gradient(135deg,#991B1B,#DC2626)' : 'linear-gradient(135deg,#003B95,#1D4ED8)' }};">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-25 mb-2" style="width:54px;height:54px;">
                    <i class="bi bi-{{ ($isSuspended || $isInGrace) ? 'exclamation-triangle-fill' : 'clock-history' }} fs-3 text-white"></i>
                </div>
                <h5 class="fw-bold mb-1">
                    @if($isSuspended)
                        Account Suspended — Renewal Required
                    @elseif($isInGrace)
                        Grace Period Active ({{ $graceLeft > 0 ? ($graceLeft . 'd left') : 'Final Day' }})
                    @else
                        Your Subscription Is About to End
                    @endif
                </h5>
                <div class="small" style="color:rgba(255,255,255,0.88);">
                    {{ $subPlanLabel }} ·
                    @if($isSuspended)
                        3-day grace period ended
                    @elseif($isInGrace)
                        Expired{{ $subExpiresAt ? ' ' . $subExpiresAt : '' }} · Renew within {{ $graceDays }}-day grace period
                    @else
                        {{ $subDaysLeft }} {{ $subDaysLeft === 1 ? 'day' : 'days' }} remaining
                    @endif
                </div>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="small text-muted mb-4">
                    @if($isSuspended)
                        Your subscription was not renewed within the {{ $graceDays }}-day grace period, so your account has been suspended. Renew your monthly or annual plan now to reactivate immediately.
                    @elseif($isInGrace)
                        Your plan expired{{ $subExpiresAt ? ' on ' . $subExpiresAt : '' }}. You have a <strong>{{ $graceDays }}-day grace period</strong> before your account is automatically suspended. Renew monthly or annually now to stay active.
                    @else
                        Your current subscription ends{{ $subExpiresAt ? ' on ' . $subExpiresAt : '' }}. Renew monthly or annually before expiry to avoid entering the {{ $graceDays }}-day grace period.
                    @endif
                </p>
                <div class="d-flex flex-column gap-2">
                    <a href="{{ $subRenewUrl }}" class="btn btn-primary rounded-pill py-2 fw-bold" style="background:#FF7A00;border-color:#FF7A00;">
                        <i class="bi bi-credit-card-2-front me-1"></i>Renew Monthly / Annual Plan
                    </a>
                    @if(!$isSuspended)
                    <button type="button" class="btn btn-sm btn-light border rounded-pill py-2 text-muted" data-bs-dismiss="modal">
                        Remind Me Later
                    </button>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const key = @json($subStorageKey);
    const forceShow = {{ $isSuspended ? 'true' : 'false' }};
    if (forceShow || !sessionStorage.getItem(key)) {
        const el = document.getElementById('kartioraRenewalModal');
        if (el && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(el).show();
            sessionStorage.setItem(key, '1');
        }
    }
});
</script>
@endif
