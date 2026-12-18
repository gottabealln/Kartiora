@extends('layouts.admin')

@section('content')
    <!-- VISUAL BUSINESS PROFILE EDITOR -->
    <form method="POST" enctype="multipart/form-data" id="storeEditorForm">
        @csrf
        <input type="hidden" name="action" value="update_store">
        <input type="hidden" name="vendor_id" value="{{ $activeVendorId }}">
        <input type="hidden" name="remove_logo" id="removeLogoFlag" value="">
        <input type="hidden" name="remove_banner" id="removeBannerFlag" value="">

        <!-- Hidden real file inputs triggered by clicking visual photos -->
        <input type="file" name="banner_file" id="bannerFileInput" class="d-none" accept="image/*">
        <input type="file" name="logo_file" id="logoFileInput" class="d-none" accept="image/*">

        <div class="studio-card overflow-hidden mb-4">
            <!-- Clickable Cover Photo Banner -->
            <div class="visual-cover-editor" id="coverDropzone" title="Click to change business cover photo">
                <img id="bannerPreview"
                     src="{{ $currCover ?: '' }}"
                     class="{{ $currCover ? '' : 'd-none' }}"
                     alt="Business cover photo">
                <div id="bannerEmptyPrompt" class="cover-empty-prompt {{ $currCover ? 'd-none' : '' }}">
                    <i class="bi bi-image fs-2 mb-1 opacity-75"></i>
                    <div class="fw-semibold">Click to Upload Business Cover Photo</div>
                    <div class="small opacity-75">Recommended 1200 × 400px (JPG, PNG, WebP)</div>
                </div>
                <div class="cover-edit-overlay">
                    <button type="button" class="btn btn-light btn-sm rounded-pill fw-semibold shadow-sm" id="changeBannerBtn">
                        <i class="bi bi-camera-fill me-1 text-primary"></i>Change Cover Photo
                    </button>
                    @if($currCover)
                        <button type="button" class="btn btn-dark btn-sm rounded-pill opacity-75" id="removeBannerBtn" title="Remove cover photo">
                            <i class="bi bi-trash"></i>
                        </button>
                    @endif
                </div>
            </div>

            <!-- Overlapping Visual Header -->
            <div class="p-4 pt-3">
                <div class="d-flex flex-column flex-md-row align-items-start gap-3 gap-md-4 mb-4">
                    <!-- Clickable Business Logo -->
                    <div class="visual-logo-editor" id="logoDropzone" title="Click to change business logo">
                        <img id="logoPreview"
                             src="{{ $currLogo ?: 'https://placehold.co/200x200/5B63FF/FFFFFF?text=' . urlencode($vendor['logo_initials']) }}"
                             alt="Business logo">
                        <div class="logo-camera-badge">
                            <i class="bi bi-camera-fill fs-5 mb-1"></i>
                            <span>Change Logo</span>
                        </div>
                    </div>

                    <div class="flex-grow-1 w-100">
                        <div class="small text-muted mb-1">
                            <i class="bi bi-pencil-fill me-1" style="color:var(--gv-blue);"></i>Click your name or photos above to edit directly
                        </div>
                        <input type="text" name="name" class="form-control inline-title-input mb-2" required
                               value="{{ $vendor['name'] }}" placeholder="Your Business Name">
                        <div class="row g-2">
                            <div class="col-md-6">
                                <input type="text" name="tagline" class="form-control form-control-sm"
                                       value="{{ $vendor['tagline'] }}" placeholder="Short tagline (e.g. Handmade home decor & gifts)">
                            </div>
                            <div class="col-md-6">
                                <input type="text" name="business_type" class="form-control form-control-sm"
                                       value="{{ $vendor['business_type'] ?? '' }}" placeholder="Business category (e.g. Lifestyle Store)">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Clean 2-Column Grouped Sections -->
                <div class="row g-4">
                    <!-- About & Address -->
                    <div class="col-lg-7">
                        <div class="mb-3">
                            <label class="studio-label"><i class="bi bi-card-text"></i>About Your Business</label>
                            <textarea name="bio" rows="4" class="form-control" placeholder="Tell shoppers what makes your business special...">{{ $vendor['bio'] }}</textarea>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <label class="studio-label"><i class="bi bi-geo-alt-fill"></i>Full Business Address</label>
                                <input type="text" name="address" class="form-control" value="{{ $vendor['address'] ?? '' }}" placeholder="Shop no., street, area, city">
                            </div>
                            <div class="col-md-6">
                                <label class="studio-label"><i class="bi bi-pin-map-fill"></i>City / Short Location</label>
                                <input type="text" name="location" class="form-control" value="{{ $vendor['location'] }}" placeholder="e.g. Bengaluru, India">
                            </div>
                            <div class="col-md-6">
                                <label class="studio-label"><i class="bi bi-clock-fill"></i>Business Hours</label>
                                <input type="text" name="business_hours" class="form-control" value="{{ $vendor['business_hours'] ?? '' }}" placeholder="Mon - Sat, 10 AM - 8 PM">
                            </div>
                        </div>
                    </div>

                    <!-- Contact, Subdomain & Policies -->
                    <div class="col-lg-5">
                        <div class="p-3 rounded-4" style="background:var(--gv-bg);border:1px solid var(--gv-border);">
                            <div class="fw-bold small mb-3">Contact, Subdomain &amp; Policies</div>

                            <div class="mb-3">
                                <label class="studio-label"><i class="bi bi-palette-fill"></i>Store Theme Colors (Auto-Matched to Logo)</label>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <label class="d-flex align-items-center gap-2 bg-white border rounded-3 px-2 py-1 small fw-semibold mb-0" style="cursor:pointer;">
                                        <input type="color" name="theme_primary" id="themePrimaryInput" value="{{ $vendor['theme_primary'] ?? '#003B95' }}" class="border-0 p-0 bg-transparent" style="width:26px;height:26px;cursor:pointer;">
                                        <span>Primary</span>
                                    </label>
                                    <label class="d-flex align-items-center gap-2 bg-white border rounded-3 px-2 py-1 small fw-semibold mb-0" style="cursor:pointer;">
                                        <input type="color" name="theme_accent" id="themeAccentInput" value="{{ $vendor['theme_accent'] ?? '#FF7A00' }}" class="border-0 p-0 bg-transparent" style="width:26px;height:26px;cursor:pointer;">
                                        <span>Accent</span>
                                    </label>
                                    <button type="button" id="extractLogoColorsBtn" class="btn btn-sm btn-outline-primary rounded-pill px-3" title="Detect colors from your logo">
                                        <i class="bi bi-eyedropper me-1"></i>Match Logo
                                    </button>
                                </div>
                                <div id="themeExtractHint" class="text-muted mt-1" style="font-size:0.72rem;">Uploading a logo automatically updates your storefront colors!</div>
                            </div>

                            <div class="mb-3">
                                <label class="studio-label"><i class="bi bi-globe2"></i>Store Subdomain</label>
                                <div class="input-group input-group-sm">
                                    <input type="text" name="subdomain" class="form-control" required value="{{ $vendor['subdomain'] }}">
                                    <span class="input-group-text bg-white text-muted">.kartiora.com</span>
                                </div>
                            </div>

                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label class="studio-label"><i class="bi bi-telephone-fill"></i>Phone</label>
                                    <input type="text" name="phone" class="form-control form-control-sm" value="{{ $vendor['phone'] }}">
                                </div>
                                <div class="col-6">
                                    <label class="studio-label"><i class="bi bi-whatsapp"></i>WhatsApp</label>
                                    <input type="text" name="whatsapp" class="form-control form-control-sm" value="{{ $vendor['whatsapp'] ?? '' }}">
                                </div>
                                <div class="col-6">
                                    <label class="studio-label"><i class="bi bi-envelope-fill"></i>Email</label>
                                    <input type="email" name="contact_email" class="form-control form-control-sm" value="{{ $vendor['contact_email'] }}">
                                </div>
                                <div class="col-6">
                                    <label class="studio-label"><i class="bi bi-instagram"></i>Instagram</label>
                                    <input type="text" name="instagram" class="form-control form-control-sm" value="{{ $vendor['instagram'] ?? '' }}" placeholder="@yourhandle">
                                </div>
                            </div>

                            <div class="mb-2">
                                <label class="studio-label"><i class="bi bi-truck"></i>Shipping Note</label>
                                <input type="text" name="shipping_note" class="form-control form-control-sm" value="{{ $vendor['shipping_note'] }}">
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="studio-label"><i class="bi bi-arrow-repeat"></i>Returns</label>
                                    <input type="text" name="return_policy" class="form-control form-control-sm" value="{{ $vendor['return_policy'] }}">
                                </div>
                                <div class="col-6">
                                    <label class="studio-label"><i class="bi bi-lightning-charge-fill"></i>Response</label>
                                    <input type="text" name="response_time" class="form-control form-control-sm" value="{{ $vendor['response_time'] }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Drag & Drop Storefront Page Layout Builder (Place Offers Banner Anywhere) -->
                <div class="mt-4 p-3 p-md-4 rounded-4 border" style="background:#FAFBFD;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <div class="fw-bold small d-flex align-items-center gap-2">
                                <i class="bi bi-arrows-move text-primary"></i>
                                Storefront Page Layout — Drag to Place Offers Banner
                            </div>
                            <div class="text-muted" style="font-size:0.75rem;">Drag and drop sections (or use ↑ / ↓ on mobile) to choose exactly where your Offers Banner appears on your live page.</div>
                        </div>
                        <span class="badge rounded-pill" style="background:#FFF2E6;color:#C2410C;">Live Layout</span>
                    </div>

                    <input type="hidden" name="layout_order" id="layoutOrderInput" value="{{ implode(',', $orderedKeys) }}">

                    <div id="layoutSortableList" class="d-flex flex-column gap-2">
                        @foreach($orderedKeys as $bKey)
                            @php $bMeta = $layoutCatalog[$bKey]; @endphp
                            <div class="layout-drag-item d-flex align-items-center justify-content-between gap-2 p-2 p-sm-3 rounded-3 border bg-white"
                                 draggable="true"
                                 data-block="{{ $bKey }}"
                                 style="cursor:grab;max-width:100%;overflow:hidden;{{ $bMeta['highlight'] ? 'border-color:#FDBA74 !important;background:linear-gradient(90deg,#FFF7ED 0%,#FFFFFF 65%);' : '' }}">
                                <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0" style="min-width:0;">
                                    <i class="bi bi-grip-vertical text-muted fs-5 flex-shrink-0"></i>
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0"
                                          style="width:34px;height:34px;{{ $bMeta['highlight'] ? 'background:#FF7A00;color:#fff;' : 'background:#EBF2FF;color:#003B95;' }}">
                                        <i class="bi {{ $bMeta['icon'] }}"></i>
                                    </span>
                                    <div class="flex-grow-1 min-w-0" style="min-width:0;">
                                        <div class="fw-bold small text-dark d-flex flex-wrap align-items-center gap-1" style="line-height:1.3;overflow-wrap:anywhere;">
                                            <span>{{ $bMeta['label'] }}</span>
                                            @if($bMeta['highlight'])
                                                <span class="badge rounded-pill" style="background:#FF7A00;color:#fff;font-size:0.64rem;">Draggable Offer</span>
                                            @endif
                                        </div>
                                        <div class="text-muted" style="font-size:0.73rem;line-height:1.35;overflow-wrap:anywhere;">{{ $bMeta['desc'] }}</div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-1 flex-shrink-0">
                                    <button type="button" class="btn btn-sm btn-light border rounded-circle move-block-up" style="width:28px;height:28px;padding:0;" title="Move Up"><i class="bi bi-arrow-up"></i></button>
                                    <button type="button" class="btn btn-sm btn-light border rounded-circle move-block-down" style="width:28px;height:28px;padding:0;" title="Move Down"><i class="bi bi-arrow-down"></i></button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Storefront Footer Customization (Applies Across All Themes & Pages) -->
                @php
                    $fCfg = is_array($vendor['footer_config'] ?? null)
                        ? $vendor['footer_config']
                        : (is_string($vendor['footer_config'] ?? null) ? (json_decode($vendor['footer_config'], true) ?: []) : []);
                @endphp
                <div class="mt-4 p-3 p-md-4 rounded-4 border" style="background:#FAFBFD;">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <div class="fw-bold small d-flex align-items-center gap-2">
                                <i class="bi bi-layout-text-window-reverse text-primary"></i>
                                Storefront Footer Settings
                            </div>
                            <div class="text-muted" style="font-size:0.75rem;">Customize contact details, social links, column headings, and copyright text shown in your storefront footer across all themes.</div>
                        </div>
                        <span class="badge rounded-pill" style="background:#EBF2FF;color:#003B95;">All Themes</span>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="studio-label"><i class="bi bi-telephone"></i>Footer Phone / Toll-Free</label>
                            <input type="text" name="footer_phone" class="form-control form-control-sm" placeholder="e.g. 1800 1212 8000" value="{{ $fCfg['phone'] ?? ($vendor['phone'] ?? '') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="studio-label"><i class="bi bi-envelope"></i>Footer Support Email</label>
                            <input type="email" name="footer_email" class="form-control form-control-sm" placeholder="customercare@yourstore.com" value="{{ $fCfg['email'] ?? ($vendor['contact_email'] ?? '') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="studio-label"><i class="bi bi-facebook"></i>Facebook URL</label>
                            <input type="url" name="footer_facebook" class="form-control form-control-sm" placeholder="https://facebook.com/..." value="{{ $fCfg['facebook'] ?? '' }}">
                        </div>
                        <div class="col-md-3">
                            <label class="studio-label"><i class="bi bi-instagram"></i>Instagram URL / Handle</label>
                            <input type="text" name="footer_instagram" class="form-control form-control-sm" placeholder="@yourstore" value="{{ $fCfg['instagram'] ?? ($vendor['instagram'] ?? '') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="studio-label"><i class="bi bi-youtube"></i>YouTube URL</label>
                            <input type="url" name="footer_youtube" class="form-control form-control-sm" placeholder="https://youtube.com/..." value="{{ $fCfg['youtube'] ?? '' }}">
                        </div>
                        <div class="col-md-3">
                            <label class="studio-label"><i class="bi bi-twitter-x"></i>X (Twitter) URL</label>
                            <input type="url" name="footer_twitter" class="form-control form-control-sm" placeholder="https://x.com/..." value="{{ $fCfg['twitter'] ?? '' }}">
                        </div>
                        <div class="col-md-4">
                            <label class="studio-label">Column 1 Heading</label>
                            <input type="text" name="footer_col1_title" class="form-control form-control-sm" value="{{ $fCfg['col1_title'] ?? 'Account' }}">
                        </div>
                        <div class="col-md-4">
                            <label class="studio-label">Column 2 Heading</label>
                            <input type="text" name="footer_col2_title" class="form-control form-control-sm" value="{{ $fCfg['col2_title'] ?? 'Quick Links' }}">
                        </div>
                        <div class="col-md-4">
                            <label class="studio-label">Column 3 Heading</label>
                            <input type="text" name="footer_col3_title" class="form-control form-control-sm" value="{{ $fCfg['col3_title'] ?? 'Know Us Better' }}">
                        </div>
                        <div class="col-12">
                            <label class="studio-label"><i class="bi bi-c-circle"></i>Bottom Bar Copyright Text</label>
                            <input type="text" name="footer_copyright" class="form-control form-control-sm" placeholder="© 2026, YOUR STORE. All rights reserved" value="{{ $fCfg['copyright'] ?? '' }}">
                        </div>
                    </div>
                </div>

                <div class="mt-4 pt-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span class="small text-muted">Tip: Every edit updates your live storefront instantly after saving.</span>
                    <button type="submit" class="btn btn-gv-primary px-4">
                        <i class="bi bi-check2-circle me-1"></i>Save Business Profile
                    </button>
                </div>
            </div>
        </div>

        <!-- Floating Save Pill Dock (appears automatically when anything is modified) -->
        <div class="save-dock" id="saveDock">
            <span class="small fw-medium"><i class="bi bi-dot text-warning fs-4 align-middle"></i>You have unsaved changes</span>
            <button type="submit" class="btn btn-gv-primary btn-sm px-3">Save Now</button>
        </div>
    </form>
@endsection

@push('scripts')
    <script>
        // 1. Visual Business Profile Photo Pickers + Unsaved Changes Dock
        const storeForm = document.getElementById('storeEditorForm');
        const saveDock = document.getElementById('saveDock');
        const showSaveDock = () => saveDock && saveDock.classList.add('visible');

        if (storeForm) {
            storeForm.addEventListener('input', showSaveDock);
            storeForm.addEventListener('change', showSaveDock);
        }

        const bannerInput = document.getElementById('bannerFileInput');
        const bannerPreview = document.getElementById('bannerPreview');
        const logoInput = document.getElementById('logoFileInput');
        const logoPreview = document.getElementById('logoPreview');

        document.getElementById('changeBannerBtn')?.addEventListener('click', (e) => {
            e.stopPropagation();
            bannerInput?.click();
        });
        document.getElementById('coverDropzone')?.addEventListener('click', () => bannerInput?.click());
        document.getElementById('logoDropzone')?.addEventListener('click', () => logoInput?.click());

        const bannerEmptyPrompt = document.getElementById('bannerEmptyPrompt');
        document.getElementById('removeBannerBtn')?.addEventListener('click', (e) => {
            e.stopPropagation();
            document.getElementById('removeBannerFlag').value = '1';
            bannerPreview.src = '';
            bannerPreview.classList.add('d-none');
            bannerEmptyPrompt?.classList.remove('d-none');
            showSaveDock();
        });

        function previewFile(input, imgEl, onDone) {
            input?.addEventListener('change', (e) => {
                const file = e.target.files[0];
                if (!file) return;
                const reader = new FileReader();
                reader.onload = (ev) => {
                    imgEl.src = ev.target.result;
                    if (onDone) onDone();
                };
                reader.readAsDataURL(file);
            });
        }

        // Keep brand colors readable: cap lightness (pale logo colors make text/buttons wash out on white)
function brandSafe(hex, maxL) {
    const m = /^#?([0-9a-f]{6})$/i.exec(String(hex || '').trim());
    if (!m) return hex;
    const n = parseInt(m[1], 16);
    let r = (n >> 16) / 255, g = ((n >> 8) & 255) / 255, b = (n & 255) / 255;
    const mx = Math.max(r, g, b), mn = Math.min(r, g, b);
    let h = 0, s = 0, l = (mx + mn) / 2;
    if (mx !== mn) {
        const d = mx - mn;
        s = l > 0.5 ? d / (2 - mx - mn) : d / (mx + mn);
        if (mx === r) h = ((g - b) / d + (g < b ? 6 : 0)) / 6;
        else if (mx === g) h = ((b - r) / d + 2) / 6;
        else h = ((r - g) / d + 4) / 6;
    }
    if (l <= maxL) return '#' + m[1].toUpperCase();
    l = maxL; s = s > 0.05 ? Math.max(s, 0.45) : 0;
    const q = l < 0.5 ? l * (1 + s) : l + s - l * s, p = 2 * l - q;
    const f = (t) => { t = (t + 1) % 1; if (t < 1/6) return p + (q - p) * 6 * t; if (t < 1/2) return q; if (t < 2/3) return p + (q - p) * (2/3 - t) * 6; return p; };
    const hx = (v) => Math.round(v * 255).toString(16).padStart(2, '0');
    return ('#' + hx(f(h + 1/3)) + hx(f(h)) + hx(f(h - 1/3))).toUpperCase();
}
// Automatic Dominant + Accent Color Extractor from Seller's Logo (HTML5 Canvas)
        function rgbToHex(r, g, b) {
            return '#' + [r, g, b].map((v) => Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0')).join('').toUpperCase();
        }

        function rgbToHsl(r, g, b) {
            r /= 255; g /= 255; b /= 255;
            const max = Math.max(r, g, b), min = Math.min(r, g, b);
            let h = 0, s = 0, l = (max + min) / 2;
            if (max !== min) {
                const d = max - min;
                s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
                if (max === r) h = ((g - b) / d + (g < b ? 6 : 0)) / 6;
                else if (max === g) h = ((b - r) / d + 2) / 6;
                else h = ((r - g) / d + 4) / 6;
            }
            return [h * 360, s, l];
        }

        function extractColorsFromImage(imgEl) {
            const pInput = document.getElementById('themePrimaryInput');
            const aInput = document.getElementById('themeAccentInput');
            const hint   = document.getElementById('themeExtractHint');
            if (!imgEl || !pInput || !aInput) return;

            try {
                const canvas = document.createElement('canvas');
                const size = 64;
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                ctx.drawImage(imgEl, 0, 0, size, size);
                const data = ctx.getImageData(0, 0, size, size).data;

                // Bucket vibrant pixels (skip transparent, near-white, near-black)
                const buckets = new Map();
                for (let i = 0; i < data.length; i += 4) {
                    const r = data[i], g = data[i + 1], b = data[i + 2], a = data[i + 3];
                    if (a < 140) continue;
                    const [h, s, l] = rgbToHsl(r, g, b);
                    if (l > 0.90 || l < 0.08 || s < 0.16) continue;

                    const key = `${Math.round(r / 24) * 24},${Math.round(g / 24) * 24},${Math.round(b / 24) * 24}`;
                    const entry = buckets.get(key) || { r: 0, g: 0, b: 0, w: 0, h, s, l };
                    const weight = 1 + s * 2.2;
                    entry.r += r * weight;
                    entry.g += g * weight;
                    entry.b += b * weight;
                    entry.w += weight;
                    buckets.set(key, entry);
                }

                const sorted = Array.from(buckets.values())
                    .map((e) => {
                        const r = e.r / e.w, g = e.g / e.w, b = e.b / e.w;
                        const [h, s, l] = rgbToHsl(r, g, b);
                        return { r, g, b, h, s, l, w: e.w, hex: rgbToHex(r, g, b) };
                    })
                    .sort((a, b) => b.w - a.w);

                if (sorted.length === 0) return;

                const primary = sorted[0];
                // Pick the highest-weight color with a distinct hue (>= 35 deg apart) as Accent
                let accent = sorted.find((c) => {
                    const diff = Math.abs(c.h - primary.h);
                    return Math.min(diff, 360 - diff) >= 35;
                });

                if (!accent) {
                    accent = sorted[1] || {
                        hex: rgbToHex(
                            Math.min(255, primary.r * 0.7 + 75),
                            Math.min(255, primary.g * 0.7 + 45),
                            Math.min(255, primary.b * 0.7 + 20)
                        )
                    };
                }

                primary.hex = brandSafe(primary.hex, 0.40);
 pInput.value = primary.hex;
                accent.hex = brandSafe(accent.hex, 0.58);
 aInput.value = accent.hex;
                if (hint) {
                    hint.innerHTML = `<i class="bi bi-check-circle-fill text-success me-1"></i>Auto-matched from logo: <strong>${primary.hex}</strong> &amp; <strong>${accent.hex}</strong> — click Save to apply!`;
                }
                showSaveDock();
            } catch (err) {
                console.warn('Logo color extraction skipped:', err);
            }
        }

        previewFile(bannerInput, bannerPreview, () => {
            document.getElementById('removeBannerFlag').value = '';
            bannerPreview.classList.remove('d-none');
            bannerEmptyPrompt?.classList.add('d-none');
            showSaveDock();
        });
        previewFile(logoInput, logoPreview, () => {
            document.getElementById('removeLogoFlag').value = '';
            const runExtract = () => extractColorsFromImage(logoPreview);
            if (logoPreview.complete && logoPreview.naturalWidth > 0) runExtract();
            else logoPreview.addEventListener('load', runExtract, { once: true });
            showSaveDock();
        });

        document.getElementById('extractLogoColorsBtn')?.addEventListener('click', () => {
            if (logoPreview && logoPreview.naturalWidth > 0) {
                extractColorsFromImage(logoPreview);
            }
        });
    </script>
@endpush
