@php
    $__cpModalId   = $modalId ?? 'changePasswordOtpModal';
    $__cpSendUrl   = $sendUrl ?? '/admin/security/password-otp/send';
    $__cpVerifyUrl = $verifyUrl ?? '/admin/security/password-otp/verify-change';
    $__cpEmail     = $accountEmail ?? '';
    $__cpCsrf      = csrf_token();
@endphp

<div class="modal fade" id="{{ $__cpModalId }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <div class="modal-header border-0 pb-1">
                <div>
                    <h5 class="modal-title fw-bold mb-0"><i class="bi bi-shield-lock-fill text-primary me-2"></i>Change Password via OTP</h5>
                    <div class="small text-muted">Verify your identity with a 6-digit email OTP before updating your password.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body pt-3">
                <div class="p-3 rounded-3 mb-3 d-flex align-items-center justify-content-between gap-2" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                    <div class="small min-w-0">
                        <div class="text-muted" style="font-size:0.72rem;">Registered Email</div>
                        <div class="fw-semibold text-dark text-truncate">{{ $__cpEmail ?: 'Not configured' }}</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold flex-shrink-0" id="{{ $__cpModalId }}_sendBtn">
                        <i class="bi bi-envelope-check me-1"></i>Send OTP
                    </button>
                </div>

                <div id="{{ $__cpModalId }}_alert" class="alert d-none rounded-3 py-2 px-3 small mb-3"></div>

                <form id="{{ $__cpModalId }}_form" class="d-none">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">6-Digit OTP Code *</label>
                        <input type="text"
                               name="otp"
                               id="{{ $__cpModalId }}_otp"
                               class="form-control font-monospace text-center fw-bold"
                               style="letter-spacing:0.35em;font-size:1.1rem;"
                               maxlength="6"
                               inputmode="numeric"
                               pattern="[0-9]{6}"
                               placeholder="000000"
                               required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">New Password (min 6 chars) *</label>
                        <input type="password"
                               name="new_password"
                               id="{{ $__cpModalId }}_newPwd"
                               class="form-control"
                               minlength="6"
                               placeholder="Enter new password"
                               required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold mb-1">Confirm New Password *</label>
                        <input type="password"
                               name="new_password_confirmation"
                               id="{{ $__cpModalId }}_confirmPwd"
                               class="form-control"
                               minlength="6"
                               placeholder="Re-enter new password"
                               required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 rounded-pill py-2 fw-semibold" id="{{ $__cpModalId }}_submitBtn">
                        <i class="bi bi-check2-circle me-1"></i>Verify OTP &amp; Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const id        = @json($__cpModalId);
    const sendUrl   = @json($__cpSendUrl);
    const verifyUrl = @json($__cpVerifyUrl);
    const csrf      = @json($__cpCsrf);

    const sendBtn   = document.getElementById(id + '_sendBtn');
    const form      = document.getElementById(id + '_form');
    const alertBox  = document.getElementById(id + '_alert');
    const submitBtn = document.getElementById(id + '_submitBtn');
    if (!sendBtn || !form || !alertBox) return;

    function showMsg(type, text) {
        alertBox.className = 'alert alert-' + type + ' rounded-3 py-2 px-3 small mb-3';
        alertBox.textContent = text;
        alertBox.classList.remove('d-none');
    }

    sendBtn.addEventListener('click', async function () {
        sendBtn.disabled = true;
        const origHtml = sendBtn.innerHTML;
        sendBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Sending…';
        alertBox.classList.add('d-none');

        try {
            const res = await fetch(sendUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({})
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                let msg = data.message || 'OTP sent to your email.';
                if (data.dev_otp) {
                    msg += ' (Dev OTP: ' + data.dev_otp + ')';
                }
                showMsg('success', msg);
                form.classList.remove('d-none');
                document.getElementById(id + '_otp')?.focus();

                let secs = 45;
                const timer = setInterval(() => {
                    secs--;
                    if (secs <= 0) {
                        clearInterval(timer);
                        sendBtn.disabled = false;
                        sendBtn.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i>Resend OTP';
                    } else {
                        sendBtn.innerHTML = 'Resend (' + secs + 's)';
                    }
                }, 1000);
            } else {
                showMsg('danger', data.message || 'Could not send OTP. Please try again.');
                sendBtn.disabled = false;
                sendBtn.innerHTML = origHtml;
            }
        } catch (err) {
            showMsg('danger', 'Network error while sending OTP.');
            sendBtn.disabled = false;
            sendBtn.innerHTML = origHtml;
        }
    });

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        submitBtn.disabled = true;
        const origHtml = submitBtn.innerHTML;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Updating…';

        try {
            const res = await fetch(verifyUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({
                    otp: document.getElementById(id + '_otp')?.value || '',
                    new_password: document.getElementById(id + '_newPwd')?.value || '',
                    new_password_confirmation: document.getElementById(id + '_confirmPwd')?.value || ''
                })
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                showMsg('success', data.message || 'Password updated successfully!');
                form.reset();
                form.classList.add('d-none');
            } else {
                showMsg('danger', data.message || 'Could not update password.');
            }
        } catch (err) {
            showMsg('danger', 'Network error while verifying OTP.');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = origHtml;
        }
    });
})();
</script>
