@php
    $subDaysLeft   = isset($subDaysLeft) ? (int) $subDaysLeft : null;
    $subExpiresAt  = $subExpiresAt ?? null;
    $subPlanLabel  = $subPlanLabel ?? 'Subscription';
    $subRenewUrl   = $subRenewUrl ?? '/seller-onboarding';
    $subStorageKey = $subStorageKey ?? 'kartiora_renewal_popup_seen';
    $showRenewal   = $subDaysLeft !== null && $subDaysLeft <= 7;
    $isExpired     = $subDaysLeft !== null && $subDaysLeft <= 0;
@endphp

@if($showRenewal)
<!-- Persistent Subscription Renewal Notification Banner -->
<div class="py-2 px-3 text-white shadow-sm" style="background:{{ $isExpired ? 'linear-gradient(90deg,#991B1B,#DC2626)' : 'linear-gradient(90deg,#B45309,#F59E0B)' }};position:relative;z-index:1055;">
    <div class="container-xl d-flex flex-wrap align-items-center justify-content-between gap-2 small">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-{{ $isExpired ? 'exclamation-octagon-fill' : 'alarm-fill' }} fs-6"></i>
            <span>
                @if($isExpired)
                    <strong>Subscription Expired:</strong> Your <strong>{{ $subPlanLabel }}</strong> plan expired{{ $subExpiresAt ? ' on ' . $subExpiresAt : '' }}. Renew now to avoid service interruption.
                @else
                    <strong>Subscription Renewal Reminder:</strong> Your <strong>{{ $subPlanLabel }}</strong> plan expires in <strong>{{ $subDaysLeft }} {{ $subDaysLeft === 1 ? 'day' : 'days' }}</strong>{{ $subExpiresAt ? ' (' . $subExpiresAt . ')' : '' }}.
                @endif
            </span>
        </div>
        <a href="{{ $subRenewUrl }}" class="btn btn-sm btn-light rounded-pill px-3 fw-bold text-dark shadow-sm">
            <i class="bi bi-arrow-repeat me-1"></i>Renew Now
        </a>
    </div>
</div>

<!-- Login Pop-Up Modal for Expiring Subscription -->
<div class="modal fade" id="kartioraRenewalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg overflow-hidden">
            <div class="p-4 text-white text-center" style="background:{{ $isExpired ? 'linear-gradient(135deg,#991B1B,#DC2626)' : 'linear-gradient(135deg,#003B95,#1D4ED8)' }};">
                <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-25 mb-2" style="width:54px;height:54px;">
                    <i class="bi bi-{{ $isExpired ? 'exclamation-triangle-fill' : 'clock-history' }} fs-3 text-white"></i>
                </div>
                <h5 class="fw-bold mb-1">
                    {{ $isExpired ? 'Your Subscription Has Expired' : 'Your Subscription Is About to End' }}
                </h5>
                <div class="small" style="color:rgba(255,255,255,0.88);">
                    {{ $subPlanLabel }} · {{ $isExpired ? 'Expired' : ($subDaysLeft . ' ' . ($subDaysLeft === 1 ? 'day' : 'days') . ' remaining') }}
                </div>
            </div>
            <div class="modal-body p-4 text-center">
                <p class="small text-muted mb-4">
                    @if($isExpired)
                        Your plan expired{{ $subExpiresAt ? ' on ' . $subExpiresAt : '' }}. Renew immediately to keep your store, orders, and dashboard active without interruption.
                    @else
                        Your current subscription will end{{ $subExpiresAt ? ' on ' . $subExpiresAt : '' }}. Renew early so your storefront, orders, and analytics stay live seamlessly.
                    @endif
                </p>
                <div class="d-flex flex-column gap-2">
                    <a href="{{ $subRenewUrl }}" class="btn btn-primary rounded-pill py-2 fw-bold" style="background:#FF7A00;border-color:#FF7A00;">
                        <i class="bi bi-credit-card-2-front me-1"></i>Renew Subscription Now
                    </a>
                    <button type="button" class="btn btn-sm btn-light border rounded-pill py-2 text-muted" data-bs-dismiss="modal">
                        Remind Me Later
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const key = @json($subStorageKey);
    if (!sessionStorage.getItem(key)) {
        const el = document.getElementById('kartioraRenewalModal');
        if (el && typeof bootstrap !== 'undefined') {
            new bootstrap.Modal(el).show();
            sessionStorage.setItem(key, '1');
        }
    }
});
</script>
@endif
