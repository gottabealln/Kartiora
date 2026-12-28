<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/x-icon" href="/favicon.ico">
    <link rel="icon" type="image/png" href="/favicon.png">
    <title>Complete KYC &amp; Bank Details — Kartiora Channel Partner</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: radial-gradient(circle at 14% 0%, rgba(0, 59, 149, 0.08) 0%, transparent 45%),
                        radial-gradient(circle at 86% 10%, rgba(255, 122, 0, 0.09) 0%, transparent 42%),
                        #F4F7FC;
            color: #07193A;
            min-height: 100vh;
        }
        .kyc-card {
            background: #FFFFFF;
            border: 1px solid #DCE5F4;
            border-radius: 24px;
            box-shadow: 0 18px 46px rgba(0, 59, 149, 0.08);
        }
        .btn-kyc-submit {
            background: linear-gradient(135deg, #003B95, #002766);
            color: #FFFFFF;
            border: 0;
            border-radius: 999px;
            font-weight: 700;
            padding: 0.78rem 1.5rem;
        }
        .btn-kyc-submit:hover { color: #FFFFFF; filter: brightness(1.08); }
    </style>
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body class="py-4 py-md-5">
    <div class="container" style="max-width: 720px;">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="d-flex align-items-center gap-2">
                <img src="/assets/images/kartiora-logo.png" alt="Kartiora" style="height:30px;width:auto;display:block;">
                <span class="badge rounded-pill" style="background:#EEF4FF;color:#003B95;font-weight:700;">Channel Partner Onboarding</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                @php
                    $__canGoDash = \App\Http\Controllers\ResellerAuthController::canSkipKyc($reseller)
                        || (!empty($reseller->pan_number) && !empty($reseller->id_proof_number) && !empty($reseller->bank_account_number));
                @endphp
                @if($__canGoDash)
                    <a href="/cptr/overview" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                        <i class="bi bi-arrow-left me-1"></i>Skip for Now
                    </a>
                @endif
                <a href="/cptr/logout" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold">
                    <i class="bi bi-box-arrow-right me-1"></i>Sign Out
                </a>
            </div>
        </div>

        <div class="kyc-card p-4 p-md-5">
            <div class="mb-4">
                <span class="badge rounded-pill bg-success-subtle text-success fw-semibold mb-2">
                    <i class="bi bi-check-circle-fill me-1"></i>Signed in as {{ $reseller->name }} ({{ $reseller->reseller_code }})
                </span>
                <h1 class="h4 fw-bold mb-1">Complete Your KYC &amp; Bank Details</h1>
                <p class="small text-muted mb-0">
                    Please provide your identity verification and bank payout details to unlock your Kartiora Channel Partner Dashboard.
                </p>
            </div>

            @if(session('error'))
                <div class="alert alert-danger rounded-3 py-2 px-3 small mb-3">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>{{ session('error') }}
                </div>
            @endif

            <form method="POST" action="/cptr/kyc" enctype="multipart/form-data">
                @csrf

                <!-- KYC & Identity Verification -->
                <div class="p-3 p-md-4 rounded-4 border bg-light mb-3">
                    <div class="fw-bold small text-dark mb-3"><i class="bi bi-person-vcard-fill text-primary me-1"></i>KYC &amp; Identity Verification</div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">PAN Card Number *</label>
                            <input type="text" name="pan_number" class="form-control font-monospace text-uppercase rounded-3"
                                   maxlength="10" pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]"
                                   value="{{ old('pan_number', $reseller->pan_number) }}" required placeholder="e.g. ABCDE1234F">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Personal ID Type *</label>
                            <select name="id_proof_type" class="form-select rounded-3" required>
                                <option value="">Select ID Type</option>
                                @php $curIdType = old('id_proof_type', $reseller->id_proof_type); @endphp
                                <option value="aadhaar" {{ $curIdType === 'aadhaar' ? 'selected' : '' }}>Aadhaar Card</option>
                                <option value="driving_license" {{ $curIdType === 'driving_license' ? 'selected' : '' }}>Driving License</option>
                                <option value="passport" {{ $curIdType === 'passport' ? 'selected' : '' }}>Passport</option>
                                <option value="voter_id" {{ $curIdType === 'voter_id' ? 'selected' : '' }}>Voter ID</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Personal ID Number *</label>
                            <input type="text" name="id_proof_number" class="form-control font-monospace rounded-3"
                                   maxlength="40" value="{{ old('id_proof_number', $reseller->id_proof_number) }}" required placeholder="Enter Aadhaar / DL / Passport No">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Passport-Size Photo *</label>
                            <input type="file" name="passport_photo" class="form-control rounded-3"
                                   accept="image/png,image/jpeg,image/webp" {{ empty($reseller->passport_photo_path) ? 'required' : '' }}>
                            @if(!empty($reseller->passport_photo_path))
                                <div class="text-success mt-1" style="font-size:0.72rem;"><i class="bi bi-check-circle me-1"></i>Photo already uploaded (upload a new one to replace)</div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Bank Details -->
                <div class="p-3 p-md-4 rounded-4 border bg-light mb-4">
                    <div class="fw-bold small text-dark mb-3"><i class="bi bi-bank2 text-primary me-1"></i>Bank Details (For Commission Payouts)</div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Account Holder Name *</label>
                            <input type="text" name="bank_account_holder" class="form-control rounded-3"
                                   value="{{ old('bank_account_holder', $reseller->bank_account_holder) }}" required placeholder="Name as per bank passbook">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Bank Name *</label>
                            <input type="text" name="bank_name" class="form-control rounded-3"
                                   value="{{ old('bank_name', $reseller->bank_name) }}" required placeholder="e.g. HDFC Bank, SBI">
                        </div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">Account Number *</label>
                            <input type="text" name="bank_account_number" class="form-control font-monospace rounded-3"
                                   maxlength="34" value="{{ old('bank_account_number', $reseller->bank_account_number) }}" required placeholder="Bank account number">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold mb-1">IFSC Code *</label>
                            <input type="text" name="bank_ifsc" class="form-control font-monospace text-uppercase rounded-3"
                                   maxlength="15" value="{{ old('bank_ifsc', $reseller->bank_ifsc) }}" required placeholder="e.g. HDFC0001234">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-kyc-submit w-100">
                    Save &amp; Continue to Partner Dashboard <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </form>
        </div>
    </div>
</body>
</html>
