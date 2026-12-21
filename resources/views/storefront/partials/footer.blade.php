@php
    $fVendor = is_array($vendor ?? null) ? $vendor : (is_object($vendor ?? null) ? $vendor->toArray() : []);
    $fSlug   = urlencode((string) ($fVendor['subdomain'] ?? ''));
    $fBase   = $fSlug !== '' ? '/store/' . $fSlug : '';
    $fName   = (string) ($fVendor['name'] ?? 'Store');
    $fPrimary = (string) ($fVendor['theme_primary'] ?? '#1B4D3E');
    $fLogo   = !empty($fVendor['logo_path']) ? assetUrl($fVendor['logo_path']) : '';
    $fCfgRaw = $fVendor['footer_config'] ?? null;
    $fCfg    = is_array($fCfgRaw) ? $fCfgRaw : (is_string($fCfgRaw) ? (json_decode($fCfgRaw, true) ?: []) : []);
    $sfFtr   = is_array($sfContent['footer'] ?? null) ? $sfContent['footer'] : [];

    if (array_key_exists('enabled', $sfFtr) && $sfFtr['enabled'] === false) {
        return;
    }

    $fPhone   = trim((string) (($sfFtr['contact_phone'] ?? '') ?: ($fCfg['phone'] ?? '') ?: ($fVendor['phone'] ?? '')));
    $fEmail   = trim((string) (($sfFtr['contact_email'] ?? '') ?: ($fCfg['email'] ?? '') ?: ($fVendor['contact_email'] ?? ($fVendor['owner_email'] ?? ''))));
    $fAbout   = trim((string) (($sfFtr['about_text'] ?? '') ?: ($fVendor['tagline'] ?? '')));
    $fAddress = trim((string) (($sfFtr['address'] ?? '') ?: ($fVendor['address'] ?? ($fVendor['location'] ?? ''))));
    $fFb      = trim((string) (($sfFtr['facebook'] ?? '') ?: ($fCfg['facebook'] ?? '')));
    $fIg      = trim((string) (($sfFtr['instagram'] ?? '') ?: ($fCfg['instagram'] ?? '') ?: ($fVendor['instagram'] ?? '')));
    $fYt      = trim((string) (($sfFtr['youtube'] ?? '') ?: ($fCfg['youtube'] ?? '')));
    $fTw      = trim((string) (($sfFtr['twitter'] ?? '') ?: ($fCfg['twitter'] ?? '')));
    $fWaRaw   = preg_replace('/[^0-9]/', '', (string) ($fVendor['whatsapp'] ?? $fPhone));
    $fCopy    = trim((string) (($sfFtr['copyright'] ?? '') ?: ($fCfg['copyright'] ?? ''))) ?: ('© ' . date('Y') . ', ' . strtoupper($fName) . '. All rights reserved');

    $fCol1Title = trim((string) (($sfFtr['col1_title'] ?? '') ?: ($fCfg['col1_title'] ?? ''))) ?: 'Account';
    $fCol2Title = trim((string) (($sfFtr['col2_title'] ?? '') ?: ($fCfg['col2_title'] ?? ''))) ?: 'Quick Links';
    $fCol3Title = trim((string) (($sfFtr['col3_title'] ?? '') ?: ($fCfg['col3_title'] ?? ''))) ?: 'Know Us Better';
@endphp

<style>
    .kt-uni-footer { background: #FFFFFF; border-top: 1px solid #E5E7EB; color: #374151; font-family: inherit; margin-top: 48px; }
    .kt-uni-footer-main { max-width: 1200px; margin: 0 auto; padding: 48px 24px 40px; position: relative; }
    .kt-uni-footer-grid { display: grid; grid-template-columns: 1.6fr 1fr 1fr; gap: 36px; align-items: start; }
    @media (max-width: 900px) { .kt-uni-footer-grid { grid-template-columns: 1fr 1fr; } }
    @media (max-width: 560px) { .kt-uni-footer-grid { grid-template-columns: 1fr; } }
    .kt-uni-footer-brand { display: flex; align-items: center; gap: 12px; text-decoration: none; margin-bottom: 14px; }
    .kt-uni-footer-logo { width: 48px; height: 48px; border-radius: 12px; object-fit: cover; flex-shrink: 0; }
    .kt-uni-footer-initials { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-weight: 800; color: #fff; font-size: 1.05rem; flex-shrink: 0; }
    .kt-uni-footer-name { font-size: 1.15rem; font-weight: 800; color: {{ $fPrimary }}; letter-spacing: .02em; line-height: 1.2; }
    .kt-uni-footer-contact { font-size: 0.88rem; color: #4B5563; line-height: 1.7; margin-bottom: 16px; }
    .kt-uni-footer-contact a { color: #374151; text-decoration: none; }
    .kt-uni-footer-contact a:hover { color: {{ $fPrimary }}; text-decoration: underline; }
    .kt-uni-socials { display: flex; gap: 10px; flex-wrap: wrap; }
    .kt-uni-soc { width: 34px; height: 34px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; color: #fff !important; font-size: 0.92rem; text-decoration: none; transition: transform .18s ease, opacity .18s ease; }
    .kt-uni-soc:hover { transform: translateY(-2px); opacity: .9; }
    .kt-uni-col-title { font-size: 0.96rem; font-weight: 800; color: #111827; margin: 0 0 14px; }
    .kt-uni-links { list-style: none; padding: 0; margin: 0; display: grid; gap: 9px; }
    .kt-uni-links a { font-size: 0.88rem; color: #4B5563; text-decoration: none; transition: color .15s ease; }
    .kt-uni-links a:hover { color: {{ $fPrimary }}; }
    .kt-uni-top-btn { position: absolute; right: 24px; top: 36px; width: 38px; height: 38px; border-radius: 50%; border: 1px solid #E5E7EB; background: #FFFFFF; color: #111827; display: flex; align-items: center; justify-content: center; box-shadow: 0 4px 12px rgba(0,0,0,.08); cursor: pointer; transition: transform .2s ease; }
    .kt-uni-top-btn:hover { transform: translateY(-3px); }
    .kt-uni-footer-bar { background: {{ $fPrimary }}; color: #FFFFFF; padding: 14px 24px calc(14px + env(safe-area-inset-bottom, 0px)); font-size: 0.84rem; }
    .kt-uni-footer-bar-inner { max-width: 1200px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
    .kt-uni-bar-links { display: flex; gap: 20px; flex-wrap: wrap; }
    .kt-uni-bar-links a { color: rgba(255,255,255,0.92); text-decoration: none; }
    .kt-uni-bar-links a:hover { color: #FFFFFF; text-decoration: underline; }
</style>

<footer class="kt-uni-footer">
    <div class="kt-uni-footer-main">
        <button type="button" class="kt-uni-top-btn" onclick="window.scrollTo({top:0,behavior:'smooth'})" aria-label="Back to top" title="Back to top">
            <i class="bi bi-arrow-up"></i>
        </button>

        <div class="kt-uni-footer-grid">
            <!-- Brand, Contact & Socials -->
            <div>
                <a href="{{ $fBase ?: '/' }}" class="kt-uni-footer-brand">
                    @if($fLogo)
                        <img src="{{ $fLogo }}" alt="{{ $fName }}" class="kt-uni-footer-logo">
                    @else
                        <span class="kt-uni-footer-initials" style="background:{{ $fPrimary }};">{{ $fVendor['logo_initials'] ?? strtoupper(substr($fName, 0, 2)) }}</span>
                    @endif
                    <span class="kt-uni-footer-name">{{ $fName }}</span>
                </a>

                @if($fAbout)
                    <p style="font-size:0.86rem;color:#6B7280;line-height:1.6;margin:0 0 12px;max-width:380px;">{{ $fAbout }}</p>
                @endif

                <div class="kt-uni-footer-contact">
                    @if($fPhone)
                        <div>Phone : <a href="tel:{{ preg_replace('/[^0-9\+]/', '', $fPhone) }}">{{ $fPhone }}</a></div>
                    @endif
                    @if($fEmail)
                        <div><a href="mailto:{{ $fEmail }}">{{ $fEmail }}</a></div>
                    @endif
                    @if($fAddress)
                        <div style="margin-top:4px;color:#6B7280;"><i class="bi bi-geo-alt me-1"></i>{{ $fAddress }}</div>
                    @endif
                </div>

                <div class="kt-uni-socials">
                    @if($fFb)
                        <a href="{{ $fFb }}" target="_blank" rel="noopener" class="kt-uni-soc" style="background:#1877F2;" aria-label="Facebook"><i class="bi bi-facebook"></i></a>
                    @endif
                    @if($fIg)
                        <a href="{{ str_starts_with($fIg, 'http') ? $fIg : 'https://instagram.com/' . ltrim($fIg, '@') }}" target="_blank" rel="noopener" class="kt-uni-soc" style="background:linear-gradient(45deg,#F58529,#DD2A7B,#8134AF);" aria-label="Instagram"><i class="bi bi-instagram"></i></a>
                    @endif
                    @if($fWaRaw)
                        <a href="https://wa.me/{{ $fWaRaw }}" target="_blank" rel="noopener" class="kt-uni-soc" style="background:#25D366;" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    @endif
                    @if($fTw)
                        <a href="{{ $fTw }}" target="_blank" rel="noopener" class="kt-uni-soc" style="background:#111827;" aria-label="X"><i class="bi bi-twitter-x"></i></a>
                    @endif
                    @if($fYt)
                        <a href="{{ $fYt }}" target="_blank" rel="noopener" class="kt-uni-soc" style="background:#FF0000;" aria-label="YouTube"><i class="bi bi-youtube"></i></a>
                    @endif
                </div>
            </div>

            <!-- Column 1: Account -->
            <div>
                <h4 class="kt-uni-col-title">{{ $fCol1Title }}</h4>
                <ul class="kt-uni-links">
                    <li><a href="{{ $fBase }}/account">My Account</a></li>
                    <li><a href="{{ $fBase }}/cart">Cart</a></li>
                    <li><a href="{{ $fBase }}/account/wishlist">Wishlist</a></li>
                    <li><a href="{{ $fBase }}/account/orders">My Orders</a></li>
                    <li><a href="{{ $fBase }}/track">Track Order</a></li>
                </ul>
            </div>

            <!-- Column 2: Quick Links -->
            <div>
                <h4 class="kt-uni-col-title">{{ $fCol2Title }}</h4>
                <ul class="kt-uni-links">
                    <li><a href="{{ $fBase }}/products">Shop All Products</a></li>
                    <li><a href="{{ $fBase }}/categories">Categories</a></li>
                    <li><a href="{{ $fBase }}/search">Search Store</a></li>
                    <li><a href="{{ $fBase }}/pages/faq">FAQs</a></li>
                    <li><a href="{{ $fBase }}/contact">Contact Us</a></li>
                </ul>
            </div>
        </div>
    </div>

    <div class="kt-uni-footer-bar">
        <div class="kt-uni-footer-bar-inner">
            <div>{{ $fCopy }}</div>
            <div class="kt-uni-bar-links">
                <a href="{{ $fBase }}/pages/terms">Terms &amp; Conditions</a>
                <a href="{{ $fBase }}/pages/privacy">Privacy Policy</a>
                <a href="{{ $fBase }}/pages/refund-policy">Returns &amp; Refunds Policy</a>
                <a href="{{ $fBase }}/contact">Contact</a>
            </div>
        </div>
    </div>
</footer>
