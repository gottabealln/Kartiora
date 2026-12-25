<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice Settings â€” {{ $vendor->name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="/assets/css/mobile-responsive.css?v=1" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4" style="max-width:860px;">
    <a href="{{ route('admin.invoices.index') }}" class="text-decoration-none small text-muted"><i class="bi bi-arrow-left me-1"></i>Back to Invoices</a>
    <h1 class="h4 fw-bold mt-1 mb-3">Seller Invoice Settings</h1>

    @if(session('status'))<div class="alert alert-success py-2 small">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger py-2 small">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif

    <form method="POST" action="{{ route('admin.invoices.settings.save') }}" enctype="multipart/form-data" class="card border-0 shadow-sm p-4">
        @csrf
        @php
            $effectiveLogoPath = $settings->logo_path ?: $vendor->logo_path;
            $effectiveLogoUrl  = $effectiveLogoPath ? assetUrl($effectiveLogoPath) : null;
        @endphp
        <div class="p-3 rounded-3 border bg-light mb-3 d-flex flex-wrap align-items-center gap-3">
            <div class="d-flex align-items-center justify-content-center rounded-3 border bg-white p-1" style="width:72px;height:72px;overflow:hidden;flex-shrink:0;">
                @if($effectiveLogoUrl)
                    <img src="{{ $effectiveLogoUrl }}" alt="{{ $vendor->name }} Logo" style="max-width:100%;max-height:100%;object-fit:contain;">
                @else
                    <span class="fw-bold text-muted small">No Logo</span>
                @endif
            </div>
            <div class="flex-grow-1" style="min-width:220px;">
                <label class="form-label small fw-bold mb-1">Invoice Logo <span class="text-muted fw-normal">(Defaults to your Storefront Logo)</span></label>
                <input type="file" name="logo_image" class="form-control form-control-sm mb-1" accept="image/png,image/jpeg,image/webp">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="use_storefront_logo" id="useStorefrontLogo" value="1">
                    <label class="form-check-label small text-muted" for="useStorefrontLogo">Reset to my Storefront default logo</label>
                </div>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-4"><label class="form-label small fw-semibold">Invoice Prefix</label><input type="text" name="prefix" class="form-control form-control-sm" value="{{ old('prefix', $settings->prefix) }}" maxlength="10" required></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Template Style</label><select name="template" class="form-select form-select-sm">@foreach(['modern','classic','minimal'] as $tpl)<option value="{{ $tpl }}" @selected(old('template', $settings->template)===$tpl)>{{ ucfirst($tpl) }}</option>@endforeach</select></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Accent Color</label><input type="color" name="accent_color" class="form-control form-control-color form-control-sm w-100" value="{{ old('accent_color', $settings->accent_color ?: '#003B95') }}"></div>

            <div class="col-md-6"><label class="form-label small fw-semibold">Business Name</label><input type="text" name="business_name" class="form-control form-control-sm" value="{{ old('business_name', $settings->business_name) }}" required></div>
            <div class="col-md-6"><label class="form-label small fw-semibold">State (for CGST/SGST vs IGST)</label><input type="text" name="state_name" class="form-control form-control-sm" value="{{ old('state_name', $settings->state_name) }}" required></div>

            <div class="col-12"><label class="form-label small fw-semibold">Business Address</label><textarea name="business_address" class="form-control form-control-sm" rows="2">{{ old('business_address', $settings->business_address) }}</textarea></div>

            <div class="col-md-4"><label class="form-label small fw-semibold">Phone</label><input type="text" name="business_phone" class="form-control form-control-sm" value="{{ old('business_phone', $settings->business_phone) }}"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Email</label><input type="email" name="business_email" class="form-control form-control-sm" value="{{ old('business_email', $settings->business_email) }}"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">Website</label><input type="text" name="business_website" class="form-control form-control-sm" value="{{ old('business_website', $settings->business_website) }}"></div>

            <div class="col-md-4 d-flex align-items-end"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="gst_registered" value="1" @checked(old('gst_registered', $settings->gst_registered))><label class="form-check-label small fw-semibold">GST Registered (Tax Invoice)</label></div></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">GSTIN</label><input type="text" name="gstin" class="form-control form-control-sm" value="{{ old('gstin', $settings->gstin) }}"></div>
            <div class="col-md-4"><label class="form-label small fw-semibold">PAN (Optional)</label><input type="text" name="pan" class="form-control form-control-sm" value="{{ old('pan', $settings->pan) }}"></div>

            <div class="col-md-4"><label class="form-label small fw-semibold">Date Format</label><select name="date_format" class="form-select form-select-sm"><option value="d M Y" @selected($settings->date_format==='d M Y')>21 Dec 2026</option><option value="d/m/Y" @selected($settings->date_format==='d/m/Y')>21/12/2026</option><option value="Y-m-d" @selected($settings->date_format==='Y-m-d')>2026-12-21</option></select></div>
            <div class="col-md-8"><label class="form-label small fw-semibold">Authorized Signature / Stamp (PNG/JPG)</label><input type="file" name="signature_image" class="form-control form-control-sm" accept="image/png,image/jpeg"></div>

            <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="show_bank_details" value="1" @checked(old('show_bank_details', $settings->show_bank_details))><label class="form-check-label small fw-semibold">Show Bank / UPI details on invoices</label></div></div>
            <div class="col-md-3"><input type="text" name="bank_name" class="form-control form-control-sm" placeholder="Bank Name" value="{{ old('bank_name', $settings->bank_name) }}"></div>
            <div class="col-md-3"><input type="text" name="bank_account_no" class="form-control form-control-sm" placeholder="Account No" value="{{ old('bank_account_no', $settings->bank_account_no) }}"></div>
            <div class="col-md-3"><input type="text" name="bank_ifsc" class="form-control form-control-sm" placeholder="IFSC" value="{{ old('bank_ifsc', $settings->bank_ifsc) }}"></div>
            <div class="col-md-3"><input type="text" name="upi_id" class="form-control form-control-sm" placeholder="UPI ID" value="{{ old('upi_id', $settings->upi_id) }}"></div>

            <div class="col-12"><label class="form-label small fw-semibold">Terms &amp; Conditions</label><textarea name="terms_and_conditions" class="form-control form-control-sm" rows="2">{{ old('terms_and_conditions', $settings->terms_and_conditions) }}</textarea></div>
            <div class="col-12"><label class="form-label small fw-semibold">Footer Note</label><input type="text" name="footer_note" class="form-control form-control-sm" value="{{ old('footer_note', $settings->footer_note) }}"></div>
        </div>
        <div class="mt-4"><button class="btn btn-primary px-4">Save Invoice Settings</button></div>
    </form>
</div>
</body>
</html>
