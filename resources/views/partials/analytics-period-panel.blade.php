@php
    $pid          = $panelId ?? ('ap_' . substr(md5((string) microtime(true)), 0, 6));
    $pTitle       = $panelTitle ?? 'Performance Analytics';
    $pSubtitle    = $panelSubtitle ?? 'Switch between Daily, Weekly, Monthly, and Yearly trends';
    $revLabel     = $revenueLabel ?? 'Revenue';
    $cntLabel     = $countLabel ?? 'Orders';
    $accent       = $accentColor ?? '#003B95';
    $data         = $periodData ?? [];
    $defaultKey   = 'monthly';
    $init         = $data[$defaultKey] ?? ['title' => 'Monthly', 'total_revenue' => 0, 'total_count' => 0, 'avg_value' => 0];
@endphp

<div class="card border rounded-4 shadow-sm mb-4" style="border-color:#E2E8F0!important;" id="{{ $pid }}Wrap">
    <div class="card-body p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
                <h2 class="h6 fw-bold mb-1 d-flex align-items-center gap-2">
                    <i class="bi bi-graph-up-arrow" style="color:{{ $accent }};"></i>
                    <span>{{ $pTitle }}</span>
                </h2>
                <div class="small text-muted" id="{{ $pid }}Subtitle">{{ $init['title'] ?? $pSubtitle }}</div>
            </div>
            <div class="btn-group btn-group-sm rounded-pill p-1" role="group" aria-label="Analytics Timeframe"
                 style="background:#F1F5F9;border:1px solid #E2E8F0;">
                @foreach(['daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly', 'yearly' => 'Yearly'] as $k => $lbl)
                    <button type="button"
                            class="btn btn-sm rounded-pill px-3 fw-semibold border-0 js-ap-btn-{{ $pid }} {{ $k === $defaultKey ? 'text-white shadow-sm' : 'text-muted bg-transparent' }}"
                            data-period="{{ $k }}"
                            style="{{ $k === $defaultKey ? ('background:' . $accent . ';') : '' }}font-size:0.78rem;">
                        {{ $lbl }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="row g-2 g-md-3 mb-3">
            <div class="col-4">
                <div class="p-2 p-md-3 rounded-3" style="background:#F8FAFC;border:1px solid #EEF2F6;">
                    <div class="text-muted fw-semibold" style="font-size:0.72rem;">{{ $revLabel }}</div>
                    <div class="fw-bold fs-6 fs-md-5 mt-1" style="color:{{ $accent }};" id="{{ $pid }}TotRev">₹{{ number_format((float) ($init['total_revenue'] ?? 0), 2) }}</div>
                </div>
            </div>
            <div class="col-4">
                <div class="p-2 p-md-3 rounded-3" style="background:#F8FAFC;border:1px solid #EEF2F6;">
                    <div class="text-muted fw-semibold" style="font-size:0.72rem;">{{ $cntLabel }}</div>
                    <div class="fw-bold fs-6 fs-md-5 text-dark mt-1" id="{{ $pid }}TotCnt">{{ number_format((int) ($init['total_count'] ?? 0)) }}</div>
                </div>
            </div>
            <div class="col-4">
                <div class="p-2 p-md-3 rounded-3" style="background:#F8FAFC;border:1px solid #EEF2F6;">
                    <div class="text-muted fw-semibold" style="font-size:0.72rem;">Avg / {{ rtrim($cntLabel, 's') ?: 'Item' }}</div>
                    <div class="fw-bold fs-6 fs-md-5 text-success mt-1" id="{{ $pid }}AvgVal">₹{{ number_format((float) ($init['avg_value'] ?? 0), 2) }}</div>
                </div>
            </div>
        </div>

        <div style="position:relative;height:250px;width:100%;">
            <canvas id="{{ $pid }}Canvas"></canvas>
        </div>
    </div>
</div>

<script>
(function () {
    const pid = @json($pid);
    const accent = @json($accent);
    const revLabel = @json($revLabel);
    const cntLabel = @json($cntLabel);
    const dataset = @json($data);

    const fmtInr = (n) => '₹' + Number(n || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    let chartInst = null;

    function renderPeriod(key) {
        const d = dataset[key] || dataset.monthly || { title: '', labels: [], revenue: [], count: [], total_revenue: 0, total_count: 0, avg_value: 0 };
        const subEl = document.getElementById(pid + 'Subtitle');
        const revEl = document.getElementById(pid + 'TotRev');
        const cntEl = document.getElementById(pid + 'TotCnt');
        const avgEl = document.getElementById(pid + 'AvgVal');
        if (subEl) subEl.textContent = d.title || '';
        if (revEl) revEl.textContent = fmtInr(d.total_revenue);
        if (cntEl) cntEl.textContent = Number(d.total_count || 0).toLocaleString('en-IN');
        if (avgEl) avgEl.textContent = fmtInr(d.avg_value);

        document.querySelectorAll('.js-ap-btn-' + pid).forEach((b) => {
            const active = b.dataset.period === key;
            b.classList.toggle('text-white', active);
            b.classList.toggle('shadow-sm', active);
            b.classList.toggle('text-muted', !active);
            b.classList.toggle('bg-transparent', !active);
            b.style.background = active ? accent : '';
        });

        const canvas = document.getElementById(pid + 'Canvas');
        if (!canvas || typeof window.Chart === 'undefined') return;
        if (chartInst) chartInst.destroy();
        chartInst = new window.Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: d.labels || [],
                datasets: [
                    {
                        label: revLabel + ' (₹)',
                        data: d.revenue || [],
                        backgroundColor: accent + 'CC',
                        borderColor: accent,
                        borderWidth: 1,
                        borderRadius: 6,
                        yAxisID: 'yRev',
                    },
                    {
                        label: cntLabel,
                        data: d.count || [],
                        type: 'line',
                        borderColor: '#FF7A00',
                        backgroundColor: 'rgba(255, 122, 0, 0.12)',
                        borderWidth: 2.2,
                        tension: 0.32,
                        pointRadius: 3,
                        fill: false,
                        yAxisID: 'yCnt',
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11, weight: '600' } } }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { size: 11 } } },
                    yRev: {
                        type: 'linear',
                        position: 'left',
                        beginAtZero: true,
                        ticks: {
                            font: { size: 11 },
                            callback: (v) => '₹' + Number(v).toLocaleString('en-IN')
                        },
                        grid: { color: '#F1F5F9' }
                    },
                    yCnt: {
                        type: 'linear',
                        position: 'right',
                        beginAtZero: true,
                        ticks: { precision: 0, font: { size: 11 } },
                        grid: { drawOnChartArea: false }
                    }
                }
            }
        });
    }

    document.querySelectorAll('.js-ap-btn-' + pid).forEach((btn) => {
        btn.addEventListener('click', () => renderPeriod(btn.dataset.period));
    });

    function bootChart() {
        if (typeof window.Chart !== 'undefined') {
            renderPeriod('monthly');
            return;
        }
        if (!window.__ktChartLoading) {
            window.__ktChartLoading = true;
            const s = document.createElement('script');
            s.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js';
            s.onload = () => window.dispatchEvent(new Event('kt-chart-ready'));
            document.head.appendChild(s);
        }
        window.addEventListener('kt-chart-ready', () => renderPeriod('monthly'), { once: true });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootChart);
    } else {
        bootChart();
    }
})();
</script>
