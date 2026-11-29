@extends('layouts.app')

@section('title', 'Dashboard - Watch Shop Admin')

@push('styles')
<style>
    .kpi-card {
        border: 1px solid var(--ws-line);
        border-radius: 20px;
        background: #fff;
        box-shadow: 0 8px 24px rgba(13,13,13,.05);
        transition: transform .22s ease, box-shadow .22s ease;
        position: relative;
        overflow: hidden;
        padding: 20px;
    }
    .kpi-card:hover { transform: translateY(-4px); box-shadow: 0 16px 38px rgba(13,13,13,.10); }
    .kpi-card.featured {
        background: linear-gradient(135deg, #1a1a1a 0%, #0d0d0d 100%);
        color: #fff;
        border-color: #0d0d0d;
    }
    .kpi-card.featured::before {
        content: '';
        position: absolute; top: -40px; right: -40px;
        width: 140px; height: 140px; border-radius: 50%;
        background: radial-gradient(circle, rgba(201,162,39,.4) 0%, transparent 70%);
    }
    .kpi-card.featured .kpi-label { color: rgba(255,255,255,.65); }
    .kpi-card.featured .kpi-value { color: #fff; }
    .kpi-icon {
        width: 48px; height: 48px; border-radius: 14px;
        display: flex; align-items: center; justify-content: center;
        font-size: 1.15rem;
    }
    .kpi-value {
        font-family: 'Playfair Display', serif;
        font-weight: 800;
        font-size: 2rem;
        line-height: 1.05;
        letter-spacing: -.02em;
    }
    .kpi-label {
        font-size: .74rem;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: #8a8a8a;
        font-weight: 700;
        margin-top: 6px;
    }
    .kpi-badge {
        font-size: .72rem;
        font-weight: 700;
        border-radius: 999px;
        padding: 5px 12px;
        letter-spacing: .03em;
    }

    .vip-card {
        border: 1px solid var(--ws-line);
        border-radius: 20px;
        background: #fff;
        box-shadow: 0 8px 24px rgba(13,13,13,.05);
    }
    .vip-card .card-header {
        background: #fff;
        border-bottom: 1px solid var(--ws-line);
        border-radius: 20px 20px 0 0 !important;
        font-weight: 700;
        padding: 18px 22px;
    }
    .chart-wrap { position: relative; min-height: 300px; }
    .chart-empty {
        position: absolute; inset: 0;
        display: flex; flex-direction: column;
        align-items: center; justify-content: center;
        color: #b8b2a4;
        pointer-events: none;
    }
    .chart-empty i { font-size: 2.6rem; margin-bottom: 10px; opacity: .6; }
    .chart-empty span { font-size: .9rem; font-weight: 500; }

    .timeline { position: relative; padding-left: 30px; }
    .timeline::before {
        content: ''; position: absolute; left: 10px; top: 6px; bottom: 6px;
        width: 2px; background: linear-gradient(to bottom, var(--ws-gold), var(--ws-line));
    }
    .timeline-item { position: relative; padding-bottom: 20px; }
    .timeline-item:last-child { padding-bottom: 0; }
    .timeline-item::before {
        content: ''; position: absolute; left: -26px; top: 4px;
        width: 12px; height: 12px; border-radius: 50%;
        background: #fff; border: 2px solid var(--ws-gold);
        box-shadow: 0 0 0 3px rgba(201,162,39,.12);
    }
    .timeline-text { font-size: .88rem; font-weight: 500; color: #333; }
    .timeline-time { font-size: .72rem; color: #a5a096; margin-top: 2px; }

    .empty-state { text-align: center; padding: 50px 16px; color: #b8b2a4; }
    .empty-state i { font-size: 2.6rem; opacity: .55; margin-bottom: 12px; display: block; }
    .empty-state span { font-size: .88rem; }

    .low-stock-item { border-radius: 12px; transition: background .15s; }
    .low-stock-item:hover { background: var(--ws-cream); }

    .section-eyebrow {
        font-size: .74rem; letter-spacing: .18em; text-transform: uppercase;
        color: #a5a096; font-weight: 700; margin-bottom: 4px;
    }

    /* Nhãn "Trực tiếp" + hiệu ứng khi số liệu vừa được cập nhật */
    .live-pill {
        display: inline-flex; align-items: center; gap: 7px;
        background: #0d0d0d; color: #f3ecd9; border-radius: 999px;
        padding: 6px 12px; font-size: .74rem; font-weight: 600; letter-spacing: .02em;
    }
    .live-dot {
        width: 8px; height: 8px; border-radius: 50%; background: var(--ws-gold);
        animation: livePulse 1.6s ease-in-out infinite;
    }
    @keyframes livePulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(201,162,39,.45); }
        50% { box-shadow: 0 0 0 6px rgba(201,162,39,0); }
    }
    .kpi-value.flash { animation: kpiFlash .9s ease; }
    @keyframes kpiFlash {
        0% { color: var(--ws-gold); transform: scale(1.04); }
        100% { transform: scale(1); }
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <p class="section-eyebrow mb-1">Tổng quan</p>
        <h1 class="mb-0" style="font-weight:800; font-size:2.1rem;">{{ Auth::user()->role === 'admin' ? 'Dashboard quản trị' : 'Tổng quan nhân viên' }}</h1>
    </div>
    <div class="d-flex align-items-center gap-3">
        <span class="live-pill" title="Trang tự cập nhật số liệu mới nhất, không cần tải lại"><span class="live-dot"></span>Trực tiếp · <span id="liveTime">--:--:--</span></span>
        <span class="text-muted small">Xin chào, <strong style="color:var(--ws-gold);">{{ Auth::user()->name }}</strong></span>
    </div>
</div>

{{-- KPI cards --}}
<div class="row g-3 mb-4">
    @if(Auth::user()->role === 'admin')
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card featured h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="kpi-icon" style="background:rgba(201,162,39,.18); color:var(--ws-gold-light);">
                    <i class="fas fa-wallet"></i>
                </div>
                <span class="kpi-badge" style="background:rgba(201,162,39,.18); color:var(--ws-gold-light);">Doanh thu</span>
            </div>
            @php
                $doanhThu = (float) $stats['doanhthu'];
                $doanhThuGon = $doanhThu >= 1000000000
                    ? rtrim(rtrim(number_format($doanhThu / 1000000000, 1, ',', '.'), '0'), ',').'tỷ đ'
                    : ($doanhThu >= 1000000
                        ? rtrim(rtrim(number_format($doanhThu / 1000000, 1, ',', '.'), '0'), ',').'tr đ'
                        : ($doanhThu >= 1000
                            ? number_format(round($doanhThu / 1000), 0, ',', '.').'k đ'
                            : number_format($doanhThu, 0, ',', '.').' đ'));
            @endphp
            <div class="kpi-value text-nowrap" id="kpiDoanhThu">{{ $doanhThuGon }}</div>
            <div class="kpi-label">Tổng doanh thu</div>
            <div class="small" id="kpiDoanhThuDayDu" style="opacity:.65;">{{ number_format($doanhThu, 0, ',', '.') }} đ</div>
        </div>
    </div>
    @else
    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card featured h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="kpi-icon" style="background:rgba(201,162,39,.18); color:var(--ws-gold-light);">
                    <i class="fas fa-receipt"></i>
                </div>
                <span class="kpi-badge" style="background:rgba(201,162,39,.18); color:var(--ws-gold-light);">Đơn hàng</span>
            </div>
            <div class="kpi-value" id="kpiTongDon">{{ number_format($stats['donhang']) }}</div>
            <div class="kpi-label">Tổng số đơn hàng</div>
        </div>
    </div>
    @endif

    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="kpi-icon" style="background:rgba(13,13,13,.06); color:var(--ws-black);"><i class="fas fa-receipt"></i></div>
                <span class="kpi-badge bg-gold-soft">Đơn mới</span>
            </div>
            <div class="kpi-value" id="kpiDonMoi">{{ number_format($stats['donhang_moi']) }}</div>
            <div class="kpi-label">Đơn hàng mới</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="kpi-icon" style="background:rgba(46,125,50,.10); color:#2e7d32;"><i class="fas fa-user-group"></i></div>
                <span class="kpi-badge" style="background:rgba(46,125,50,.12); color:#2e7d32;">Khách</span>
            </div>
            <div class="kpi-value" id="kpiKhachMoi">{{ number_format($stats['khachhang_moi']) }}</div>
            <div class="kpi-label">Khách hàng</div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="kpi-card h-100">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div class="kpi-icon" style="background:rgba(198,40,40,.10); color:#c62828;"><i class="fas fa-boxes-stacked"></i></div>
                <span class="kpi-badge" style="background:rgba(198,40,40,.12); color:#c62828;">Ứng tuyển</span>
            </div>
            <div class="kpi-value" id="kpiUngVien">{{ number_format($stats['ungvien']) }}</div>
            <div class="kpi-label">Đơn ứng tuyển</div>
        </div>
    </div>
</div>

@if(Auth::user()->role === 'admin')
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="vip-card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="fas fa-chart-line me-2" style="color:var(--ws-gold);"></i>Doanh thu theo tháng</span>
                <div class="d-flex align-items-center gap-2"><select id="revenueRange" class="form-select form-select-sm" style="width:auto"><option value="month">Theo tháng</option><option value="day">7 ngày gần nhất</option></select><span class="badge rounded-pill" style="background:var(--ws-cream); color:#7a7a7a; font-weight:600;">{{ now()->year }}</span></div>
            </div>
            <div class="card-body p-3 p-md-4">
                <div class="chart-wrap">
                    <canvas id="revenueChart"></canvas>
                    <div class="chart-empty" id="chartEmpty" style="display:none;">
                        <i class="fas fa-chart-area"></i>
                        <span>Chưa có dữ liệu doanh thu</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="vip-card h-100">
            <div class="card-header"><i class="fas fa-clock-rotate-left me-2" style="color:var(--ws-gold);"></i>Lịch sử hoạt động</div>
            <div class="card-body p-3 p-md-4" id="activityBody">
                @if(count($hoatDong))
                    <div class="timeline">
                        @foreach($hoatDong as $log)
                            <div class="timeline-item">
                                <div class="timeline-text">{{ $log['text'] }}</div>
                                <div class="timeline-time">{{ $log['time'] }}</div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <span>Chưa có hoạt động nào được ghi nhận.</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@endif

<div class="row g-4">
    <div class="col-lg-7">
        <div class="vip-card h-100">
            <div class="card-header"><i class="fas fa-receipt me-2" style="color:var(--ws-gold);"></i>Đơn hàng mới nhất</div>
            <div class="table-responsive">
                <table class="table table-hover table-vip align-middle mb-0">
                    <thead>
                        <tr><th class="ps-4">#</th><th>Khách</th><th class="text-center">Tình trạng</th><th class="text-end pe-4">Ngày</th></tr>
                    </thead>
                    <tbody id="latestOrdersBody">
                        @forelse($donhangMoi as $dh)
                            <tr>
                                <td class="ps-4 fw-semibold">#{{ $dh->id }}</td>
                                <td>{{ $dh->tennguoinhan }}</td>
                                <td class="text-center"><span class="badge rounded-pill bg-secondary">{{ optional($dh->TinhTrang)->tinhtrang }}</span></td>
                                <td class="text-end pe-4 small text-muted">{{ optional($dh->created_at)->format('d/m/Y') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Chưa có đơn hàng</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="vip-card h-100">
            <div class="card-header"><i class="fas fa-triangle-exclamation me-2" style="color:var(--ws-gold);"></i>Sản phẩm sắp hết hàng</div>
            <ul class="list-group list-group-flush p-2" id="lowStockList">
                @forelse($sapHetHang as $sp)
                    <li class="list-group-item low-stock-item d-flex justify-content-between align-items-center border-0">
                        <span class="text-truncate me-2 fw-medium">{{ $sp->tensanpham }}</span>
                        <span class="badge rounded-pill bg-{{ $sp->soluong > 0 ? 'warning' : 'danger' }}">{{ $sp->soluong }} còn lại</span>
                    </li>
                @empty
                    <li class="list-group-item border-0 text-center text-muted py-4">Không có sản phẩm sắp hết</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
<div class="row g-4 mt-1">
    <div class="col-lg-7">
        <div class="vip-card h-100">
            <div class="card-header"><i class="fas fa-fire me-2" style="color:var(--ws-gold);"></i>Sản phẩm bán chạy</div>
            <div class="table-responsive"><table class="table table-vip mb-0"><thead><tr><th>Sản phẩm</th><th class="text-center">Đã bán</th>@if(Auth::user()->role === 'admin')<th class="text-end">Doanh thu</th>@endif</tr></thead><tbody id="topProductsBody">@forelse($topProducts as $item)<tr><td>{{ $item->SanPham?->tensanpham }}</td><td class="text-center"><span class="badge bg-gold-soft">{{ $item->total_quantity }}</span></td>@if(Auth::user()->role === 'admin')<td class="text-end">{{ number_format($item->total_revenue, 0, ',', '.') }} đ</td>@endif</tr>@empty<tr><td colspan="{{ Auth::user()->role === 'admin' ? 3 : 2 }}" class="text-center text-muted py-4">Chưa có dữ liệu bán hàng.</td></tr>@endforelse</tbody></table></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="vip-card h-100">
            <div class="card-header"><i class="fas fa-chart-pie me-2" style="color:var(--ws-gold);"></i>Trạng thái đơn hàng</div>
            <div class="table-responsive"><table class="table table-vip mb-0"><thead><tr><th>Trạng thái</th><th class="text-end">Số đơn</th></tr></thead><tbody id="orderStatusBody">@forelse($orderStatuses as $status)<tr><td>{{ $status->tinhtrang }}</td><td class="text-end fw-bold">{{ $status->total }}</td></tr>@empty<tr><td colspan="2" class="text-center text-muted py-4">Chưa có đơn hàng.</td></tr>@endforelse</tbody></table></div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if(Auth::user()->role === 'admin')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        var canvas = document.getElementById('revenueChart');
        if (!canvas || typeof Chart === 'undefined') { return; }

        var monthlyData = @json($chart);
        var dailyData = @json($dailyChart);
        var data = monthlyData;
        var hasData = monthlyData.values.concat(dailyData.values).some(function (v) { return Number(v) > 0; });

        if (!hasData) {
            canvas.style.display = 'none';
            var empty = document.getElementById('chartEmpty');
            if (empty) { empty.style.display = 'flex'; }
            return;
        }

        var ctx = canvas.getContext('2d');
        var gradient = ctx.createLinearGradient(0, 0, 0, 280);
        gradient.addColorStop(0, 'rgba(201,162,39,.32)');
        gradient.addColorStop(1, 'rgba(201,162,39,0)');

        var revenueChart = new Chart(canvas, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [{
                    label: 'Doanh thu',
                    data: data.values,
                    borderColor: '#c9a227',
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    fill: true,
                    tension: .38,
                    pointBackgroundColor: '#0d0d0d',
                    pointBorderColor: '#c9a227',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0d0d0d',
                        titleFont: { family: 'Inter', weight: '600' },
                        bodyFont: { family: 'Inter' },
                        padding: 12,
                        cornerRadius: 10,
                        callbacks: {
                            label: function (ctx) {
                                return ' ' + Number(ctx.raw).toLocaleString('vi-VN') + ' đ';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: { color: '#f0ece2' },
                        ticks: {
                            color: '#9a9488',
                            font: { family: 'Inter', size: 11 },
                            callback: function (v) {
                                var n = Number(v);
                                if (n >= 1000000000) { return (n / 1000000000).toLocaleString('vi-VN', { maximumFractionDigits: 2 }) + 'tỷ'; }
                                if (n >= 1000000) { return (n / 1000000).toLocaleString('vi-VN', { maximumFractionDigits: 2 }) + 'tr'; }
                                if (n >= 1000) { return (n / 1000).toLocaleString('vi-VN', { maximumFractionDigits: 0 }) + 'k'; }
                                return n.toLocaleString('vi-VN');
                            }
                        }
                    },
                    x: {
                        grid: { display: false },
                        ticks: { color: '#9a9488', font: { family: 'Inter', size: 11 } }
                    }
                }
            }
        });

        window.__dbChart = { chart: revenueChart, monthly: monthlyData, daily: dailyData };

        document.getElementById('revenueRange')?.addEventListener('change', function () {
            var nextData = this.value === 'day' ? window.__dbChart.daily : window.__dbChart.monthly;
            revenueChart.data.labels = nextData.labels;
            revenueChart.data.datasets[0].data = nextData.values;
            revenueChart.update();
        });
    })();
</script>
@endif
<script>
    // Tự cập nhật trực tiếp: mỗi 30 giây lấy số liệu mới nhất về và thay vào
    // trang, không tải lại trang. Đang ở tab khác thì tạm dừng cho nhẹ máy.
    (function () {
        var endpoint = @json(route('admin.dashboard.capnhat'));
        var liveTime = document.getElementById('liveTime');
        if (liveTime) {
            liveTime.textContent = new Date().toLocaleTimeString('vi-VN', { hour12: false });
        }

        function esc(s) {
            return String(s ?? '').replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }
        function soNguyen(v) { return Number(v).toLocaleString('vi-VN'); }
        function rutGon(x) { return x.toLocaleString('vi-VN', { minimumFractionDigits: 0, maximumFractionDigits: 1 }); }
        function soGon(v) {
            v = Number(v);
            if (v >= 1000000000) { return rutGon(v / 1000000000) + 'tỷ đ'; }
            if (v >= 1000000) { return rutGon(v / 1000000) + 'tr đ'; }
            if (v >= 1000) { return Math.round(v / 1000).toLocaleString('vi-VN') + 'k đ'; }
            return soNguyen(v) + ' đ';
        }
        function setText(id, txt) {
            var el = document.getElementById(id);
            if (el && el.textContent !== String(txt)) {
                el.textContent = txt;
                el.classList.remove('flash');
                void el.offsetWidth;
                el.classList.add('flash');
            }
        }

        function capNhat() {
            if (document.hidden) { return; }
            fetch(endpoint, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) {
                    if (!d) { return; }
                    if (liveTime) { liveTime.textContent = d.cap_nhat_luc; }

                    if (d.stats.doanhthu !== undefined) {
                        setText('kpiDoanhThu', soGon(d.stats.doanhthu));
                        setText('kpiDoanhThuDayDu', soNguyen(d.stats.doanhthu) + ' đ');
                    }
                    setText('kpiTongDon', soNguyen(d.stats.donhang));
                    setText('kpiDonMoi', soNguyen(d.stats.donhang_moi));
                    setText('kpiKhachMoi', soNguyen(d.stats.khachhang_moi));
                    setText('kpiUngVien', soNguyen(d.stats.ungvien));

                    var ob = document.getElementById('latestOrdersBody');
                    if (ob) {
                        ob.innerHTML = d.donhang_moi_nhat.length
                            ? d.donhang_moi_nhat.map(function (o) {
                                return '<tr><td class="ps-4 fw-semibold">#' + o.id + '</td><td>' + esc(o.khach) + '</td><td class="text-center"><span class="badge rounded-pill bg-secondary">' + esc(o.tinhtrang) + '</span></td><td class="text-end pe-4 small text-muted">' + esc(o.ngay) + '</td></tr>';
                            }).join('')
                            : '<tr><td colspan="4" class="text-center text-muted py-4">Chưa có đơn hàng</td></tr>';
                    }

                    var ls = document.getElementById('lowStockList');
                    if (ls) {
                        ls.innerHTML = d.sap_het_hang.length
                            ? d.sap_het_hang.map(function (p) {
                                return '<li class="list-group-item low-stock-item d-flex justify-content-between align-items-center border-0"><span class="text-truncate me-2 fw-medium">' + esc(p.tensanpham) + '</span><span class="badge rounded-pill bg-' + (p.soluong > 0 ? 'warning' : 'danger') + '">' + p.soluong + ' còn lại</span></li>';
                            }).join('')
                            : '<li class="list-group-item border-0 text-center text-muted py-4">Không có sản phẩm sắp hết</li>';
                    }

                    var sb = document.getElementById('orderStatusBody');
                    if (sb) {
                        sb.innerHTML = d.trang_thai_don.length
                            ? d.trang_thai_don.map(function (s) {
                                return '<tr><td>' + esc(s.tinhtrang) + '</td><td class="text-end fw-bold">' + s.tong + '</td></tr>';
                            }).join('')
                            : '<tr><td colspan="2" class="text-center text-muted py-4">Chưa có đơn hàng.</td></tr>';
                    }

                    var tb = document.getElementById('topProductsBody');
                    if (tb) {
                        var coDoanhThu = d.top_san_pham.length > 0 && d.top_san_pham[0].doanhthu !== undefined;
                        tb.innerHTML = d.top_san_pham.length
                            ? d.top_san_pham.map(function (p) {
                                return '<tr><td>' + esc(p.tensanpham) + '</td><td class="text-center"><span class="badge bg-gold-soft">' + p.soluong + '</span></td>' + (coDoanhThu ? '<td class="text-end">' + soNguyen(p.doanhthu) + ' đ</td>' : '') + '</tr>';
                            }).join('')
                            : '<tr><td colspan="' + (coDoanhThu ? 3 : 2) + '" class="text-center text-muted py-4">Chưa có dữ liệu bán hàng.</td></tr>';
                    }

                    var ab = document.getElementById('activityBody');
                    if (ab && d.hoat_dong) {
                        ab.innerHTML = d.hoat_dong.length
                            ? '<div class="timeline">' + d.hoat_dong.map(function (l) {
                                return '<div class="timeline-item"><div class="timeline-text">' + esc(l.text) + '</div><div class="timeline-time">' + esc(l.time) + '</div></div>';
                            }).join('') + '</div>'
                            : '<div class="empty-state"><i class="fas fa-inbox"></i><span>Chưa có hoạt động nào được ghi nhận.</span></div>';
                    }

                    if (d.chart) {
                        if (window.__dbChart) {
                            window.__dbChart.monthly = d.chart;
                            window.__dbChart.daily = d.daily_chart;
                            var sel = document.getElementById('revenueRange');
                            var cur = sel && sel.value === 'day' ? d.daily_chart : d.chart;
                            window.__dbChart.chart.data.labels = cur.labels;
                            window.__dbChart.chart.data.datasets[0].data = cur.values;
                            window.__dbChart.chart.update();
                        } else if (d.chart.values.concat(d.daily_chart.values).some(function (v) { return Number(v) > 0; })) {
                            // Biểu đồ chưa được vẽ vì lúc mở trang chưa có dữ liệu — tải lại một lần để vẽ.
                            location.reload();
                        }
                    }
                })
                .catch(function () { /* mất mạng tạm thời thì chờ lần cập nhật sau */ });
        }

        setInterval(capNhat, 30000);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) { capNhat(); }
        });
    })();
</script>
@endpush
