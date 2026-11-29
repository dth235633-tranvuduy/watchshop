<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\DangKyHangVe;
use App\Models\DanhGia;
use App\Models\DonHang;
use App\Models\DonHang_ChiTiet;
use App\Models\HangSanXuat;
use App\Models\LoaiSanPham;
use App\Models\PhongCach;
use App\Models\SanPham;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    /**
     * Trang chủ cửa hàng: banner, sản phẩm nổi bật, sản phẩm bán chạy, dải thống kê, đánh giá khách hàng và hướng dẫn mua hàng.
     */
    public function getHome()
    {
        $sanpham = SanPham::with(['LoaiSanPham', 'HangSanXuat'])
            ->whereNotNull('hinhanh')
            ->where('hinhanh', '!=', '')
            ->latest()
            ->take(8)
            ->get();
        $hangsanxuat = HangSanXuat::all();
        $loaisanpham = LoaiSanPham::all();
        $banners = Banner::where('trang_thai', true)->orderBy('thu_tu')->orderBy('id')->get();

        // Số liệu thật của cửa hàng cho dải thống kê ở trang chủ.
        $thongKe = [
            'san_pham' => SanPham::count(),
            'thuong_hieu' => HangSanXuat::count(),
            'don_hang' => DonHang::count(),
            'danh_gia' => DanhGia::where('trangthai', 'hien_thi')->count(),
        ];

        // Cảm nhận khách hàng: lấy từ đánh giá thật đang hiển thị, ưu tiên 4-5 sao có nội dung.
        $danhGiaNoiBat = DanhGia::with(['User', 'SanPham'])
            ->where('trangthai', 'hien_thi')
            ->where('sosao', '>=', 4)
            ->whereNotNull('binhluan')
            ->where('binhluan', '!=', '')
            ->latest()
            ->take(6)
            ->get();

        // Sản phẩm bán chạy: xếp theo tổng số lượng đã bán trong các đơn
        // chưa bị hủy. Doanh thu chỉ dùng làm tiêu chí xếp hạng phụ — khách
        // chỉ nhìn thấy số lượng "Đã bán", số tiền là số liệu nội bộ.
        $banChay = DonHang_ChiTiet::query()
            ->join('donhang', 'donhang.id', '=', 'donhang_chitiet.donhang_id')
            ->join('tinhtrang', 'tinhtrang.id', '=', 'donhang.tinhtrang_id')
            ->where('tinhtrang.tinhtrang', '!=', 'Đã hủy')
            ->groupBy('donhang_chitiet.sanpham_id')
            ->selectRaw('donhang_chitiet.sanpham_id, SUM(donhang_chitiet.soluongban) AS da_ban, SUM(donhang_chitiet.soluongban * donhang_chitiet.dongiaban) AS doanh_thu')
            ->orderByDesc('da_ban')
            ->orderByDesc('doanh_thu')
            ->take(8)
            ->get();

        $sanPhamBanChay = SanPham::with(['LoaiSanPham', 'HangSanXuat'])
            ->whereIn('id', $banChay->pluck('sanpham_id'))
            ->whereNotNull('hinhanh')
            ->where('hinhanh', '!=', '')
            ->get()
            ->each(function (SanPham $sp) use ($banChay): void {
                $sp->da_ban = (int) ($banChay->firstWhere('sanpham_id', $sp->id)?->da_ban ?? 0);
            })
            ->sortByDesc('da_ban')
            ->values();

        return view('frontend.home', compact('sanpham', 'hangsanxuat', 'loaisanpham', 'banners', 'thongKe', 'danhGiaNoiBat', 'sanPhamBanChay'));
    }

    /**
     * Trang danh mục sản phẩm: lọc theo loại và thương hiệu, tìm kiếm, sắp xếp (mới nhất, giá tăng dần, giá giảm dần).
     */
    public function getSanPham(Request $request, ?string $tenloai_slug = null)
    {
        $query = SanPham::with(['LoaiSanPham', 'HangSanXuat']);

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($productQuery) use ($search): void {
                $productQuery->where('tensanpham', 'like', '%'.$search.'%')
                    ->orWhere('motasanpham', 'like', '%'.$search.'%');
            });
        }

        $categorySlug = $tenloai_slug ?: trim((string) $request->query('category', ''));
        if ($categorySlug !== '') {
            $query->whereHas('LoaiSanPham', function ($categoryQuery) use ($categorySlug): void {
                $categoryQuery->where('tenloai_slug', $categorySlug);
            });
        }

        $hangsanxuatId = $request->integer('hangsanxuat_id');
        if ($hangsanxuatId > 0) {
            $query->where('hangsanxuat_id', $hangsanxuatId);
        }

        $priceMin = max(0, (float) $request->query('price_min', 0));
        $priceMax = max(0, (float) $request->query('price_max', 0));
        if ($priceMin > 0) {
            $query->where('dongia', '>=', $priceMin);
        }
        if ($priceMax > 0) {
            $query->where('dongia', '<=', $priceMax);
        }

        $chatlieuday = trim((string) $request->query('chatlieuday', ''));
        if ($chatlieuday !== '') {
            $query->where('chatlieuday', $chatlieuday);
        }

        $phongcach = trim((string) $request->query('phongcach', ''));
        if ($phongcach !== '') {
            $query->where('phongcach', $phongcach);
        }

        $sapXep = (string) $request->query('sapxep', 'moi_nhat');
        if (! in_array($sapXep, ['moi_nhat', 'gia_thap', 'gia_cao'], true)) {
            $sapXep = 'moi_nhat';
        }

        if ($sapXep === 'gia_thap') {
            $query->orderBy('dongia')->latest();
        } elseif ($sapXep === 'gia_cao') {
            $query->orderByDesc('dongia')->latest();
        } else {
            $query->orderByRaw("CASE WHEN hinhanh IS NULL OR hinhanh = '' THEN 1 ELSE 0 END")
                ->latest();
        }

        $sanpham = $query->paginate(12)->withQueryString();
        $loaisanpham = LoaiSanPham::all();
        $hangsanxuat = HangSanXuat::all();
        $phongcachList = PhongCach::orderBy('tenphongcach')->get();

        return view('frontend.sanpham', [
            'sanpham' => $sanpham,
            'loaisanpham' => $loaisanpham,
            'hangsanxuat' => $hangsanxuat,
            'phongcach' => $phongcachList,
            'search' => $search,
            'tenloai_slug' => $categorySlug,
            'hangsanxuatId' => $hangsanxuatId,
            'priceMin' => $priceMin,
            'priceMax' => $priceMax,
            'chatlieudayFilter' => $chatlieuday,
            'phongcachFilter' => $phongcach,
            'sapXep' => $sapXep,
        ]);
    }

    /**
     * Trang chi tiết một sản phẩm: thông số kỹ thuật, đánh giá của khách và form đăng ký thông báo khi sản phẩm hết hàng.
     */
    public function getSanPham_ChiTiet(string $tenloai_slug, string $tensanpham_slug)
    {
        $sanpham = SanPham::with(['LoaiSanPham', 'HangSanXuat'])
            ->where('tensanpham_slug', $tensanpham_slug)
            ->firstOrFail();
        $related = SanPham::with(['LoaiSanPham', 'HangSanXuat'])
            ->where('loaisanpham_id', $sanpham->loaisanpham_id)
            ->where('id', '!=', $sanpham->id)
            ->latest()
            ->take(4)
            ->get();
        $reviews = DanhGia::with('User')
            ->where('sanpham_id', $sanpham->id)
            ->where('trangthai', 'hien_thi')
            ->latest()
            ->get();

        return view('frontend.sanpham_chitiet', compact('sanpham', 'related', 'reviews'));
    }

    /**
     * Trả file ảnh từ đĩa private (ảnh sản phẩm, banner do admin tải lên); không có file thì trả ảnh placeholder.
     */
    public function getHinhAnh(string $path)
    {
        $disk = Storage::disk('private');

        if (! $disk->exists($path)) {
            return $this->placeholderImage();
        }

        $fullPath = $disk->path($path);
        $mimeType = mime_content_type($fullPath) ?: 'application/octet-stream';

        if (! str_starts_with($mimeType, 'image/')) {
            return $this->placeholderImage();
        }

        return response()->file($fullPath, ['Content-Type' => $mimeType]);
    }

    /**
     * Trả về ảnh placeholder dạng SVG khi ảnh gốc không tồn tại hoặc không hợp lệ.
     */
    private function placeholderImage()
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="250" viewBox="0 0 300 250">'
            .'<rect width="300" height="250" fill="#f5f1e8"/>'
            .'<text x="150" y="125" font-family="sans-serif" font-size="16" fill="#b0a68f" text-anchor="middle" dominant-baseline="middle">No Image</text>'
            .'</svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Trang giỏ hàng: giá từng dòng được làm mới theo giá hiện tại của sản phẩm trước khi tính tổng tiền.
     */
    public function getGioHang()
    {
        $cart = $this->lamMoiGiaGioHang(session()->get('cart', []));
        $total = collect($cart)->sum(fn (array $item): float => $item['price'] * $item['qty']);
        $voucher = session('voucher');
        $discount = $voucher ? (float) ($voucher['discount'] ?? 0) : 0;

        // Tính lại số tiền giảm theo tổng tiền hiện tại nếu mã còn dùng được
        // (mã giảm theo % sẽ sai nếu vẫn dùng số đã lưu lúc áp mã).
        if ($voucher) {
            $voucherModel = Voucher::find($voucher['id'] ?? null);

            if ($voucherModel && $voucherModel->isUsable($total)) {
                $discount = $voucherModel->discountFor($total);
            }
        }

        $shipping = 0;
        // Giá bán đã bao gồm VAT và các phí (giá được tính từ giá nhập × 1,15
        // khi nhập kho) nên giỏ hàng không cộng thêm thuế nữa.
        $grandTotal = max(0, $total - $discount + $shipping);

        if ($cart === []) {
            return view('frontend.giohangrong');
        }

        return view('frontend.giohang', compact('cart', 'total', 'discount', 'shipping', 'grandTotal', 'voucher'));
    }

    /**
     * Cập nhật lại giá (và tên) của từng dòng giỏ theo dữ liệu sản phẩm
     * hiện tại rồi ghi lại vào session, để số tiền khách nhìn thấy ở giỏ
     * hàng và trang thanh toán luôn là số tiền sẽ bị tính khi đặt hàng —
     * kể cả khi giá sản phẩm đã thay đổi sau lúc thêm vào giỏ.
     *
     * @param  array<int, array<string, mixed>>  $cart
     * @return array<int, array<string, mixed>>
     */
    private function lamMoiGiaGioHang(array $cart): array
    {
        if ($cart === []) {
            return $cart;
        }

        $sanPhamMap = SanPham::whereIn('id', array_column($cart, 'product_id'))->get()->keyBy('id');

        foreach ($cart as $key => $item) {
            $sanpham = $sanPhamMap[$item['product_id'] ?? 0] ?? null;

            if ($sanpham) {
                $cart[$key]['price'] = round((float) $sanpham->dongia * (100 - (int) $sanpham->giamgia) / 100, 2);
                $cart[$key]['name'] = $sanpham->tensanpham;
            }
        }

        session()->put('cart', $cart);

        return $cart;
    }

    /**
     * Thêm một sản phẩm vào giỏ hàng (chặn khi hết hàng hoặc khi số lượng vượt quá tồn kho).
     */
    public function getGioHang_Them(Request $request, string $tensanpham_slug)
    {
        $sanpham = SanPham::where('tensanpham_slug', $tensanpham_slug)->firstOrFail();
        $price = round((float) $sanpham->dongia * (100 - (int) $sanpham->giamgia) / 100, 2);
        if ($sanpham->soluong < 1) {
            return redirect()->route('frontend.giohang')
                ->with('error', 'Sản phẩm hiện đã hết hàng.');
        }

        $quantity = max(1, min($request->integer('quantity', 1), 20, $sanpham->soluong));

        $cart = session()->get('cart', []);

        if (isset($cart[$sanpham->id])) {
            if ($cart[$sanpham->id]['qty'] + $quantity > $sanpham->soluong) {
                return redirect()->route('frontend.giohang')
                    ->with('error', 'Số lượng sản phẩm trong kho không đủ.');
            }

            $cart[$sanpham->id]['qty'] += $quantity;
        } else {
            if ($sanpham->soluong < 1) {
                return redirect()->route('frontend.giohang')
                    ->with('error', 'Sản phẩm hiện đã hết hàng.');
            }

            $cart[$sanpham->id] = [
                'product_id' => $sanpham->id,
                'name' => $sanpham->tensanpham,
                'slug' => $sanpham->tensanpham_slug,
                'price' => $price,
                'qty' => $quantity,
                'image' => $sanpham->hinhanh,
            ];
        }

        session()->put('cart', $cart);

        return redirect()->route('frontend.giohang')->with('success', 'Đã thêm sản phẩm vào giỏ hàng.');
    }

    /**
     * Xóa một dòng sản phẩm khỏi giỏ hàng.
     */
    public function getGioHang_Xoa(int $row_id)
    {
        $cart = session()->get('cart', []);
        unset($cart[$row_id]);
        session()->put('cart', $cart);

        return redirect()->route('frontend.giohang')->with('success', 'Đã xóa sản phẩm khỏi giỏ hàng.');
    }

    /**
     * Giảm số lượng của một dòng trong giỏ hàng.
     */
    public function getGioHang_Giam(int $row_id)
    {
        $cart = session()->get('cart', []);
        if (isset($cart[$row_id])) {
            $currentQuantity = (int) $cart[$row_id]['qty'];
            if ($currentQuantity <= 1) {
                session()->flash('error', 'Số lượng tối thiểu của sản phẩm là 1.');
            } else {
                $cart[$row_id]['qty'] = $currentQuantity - 1;
                session()->flash('success', 'Đã giảm số lượng sản phẩm.');
            }
        }

        session()->put('cart', $cart);

        return redirect()->route('frontend.giohang');
    }

    /**
     * Tăng số lượng của một dòng trong giỏ hàng (không vượt quá tồn kho).
     */
    public function getGioHang_Tang(int $row_id)
    {
        $cart = session()->get('cart', []);
        if (isset($cart[$row_id])) {
            $sanpham = DB::transaction(function () use ($row_id): ?SanPham {
                return SanPham::whereKey($row_id)->lockForUpdate()->first();
            });

            if (! $sanpham || $cart[$row_id]['qty'] >= $sanpham->soluong) {
                return redirect()->route('frontend.giohang')
                    ->with('error', 'Số lượng sản phẩm trong kho không đủ.');
            }

            if ($cart[$row_id]['qty'] >= 20) {
                return redirect()->route('frontend.giohang')
                    ->with('error', 'Mỗi sản phẩm chỉ được đặt tối đa 20.');
            }

            $cart[$row_id]['qty']++;
            session()->flash('success', 'Đã tăng số lượng sản phẩm.');
        }

        session()->put('cart', $cart);

        return redirect()->route('frontend.giohang');
    }

    /**
     * Trang tuyển dụng công khai kèm form nộp đơn ứng tuyển.
     */
    public function getTuyenDung()
    {
        return view('frontend.tuyendung');
    }

    /**
     * Trang liên hệ: hiển thị Zalo, Facebook và Gmail của chủ shop (cấu hình tại config/contact.php).
     */
    public function getLienHe()
    {
        return view('frontend.lienhe');
    }

    /**
     * Trang chính sách của cửa hàng (giao hàng, đổi trả, bảo hành).
     */
    public function getChinhSach()
    {
        return view('frontend.chinhsach');
    }

    /**
     * Khách đăng ký nhận thông báo khi sản phẩm hết hàng được nhập lại.
     */
    public function postDangKyHangVe(Request $request, SanPham $sanpham)
    {
        $validated = $request->validate([
            'lien_he' => ['required', 'string', 'max:100'],
        ], [
            'lien_he.required' => 'Vui lòng nhập email hoặc số điện thoại để shop liên hệ khi hàng về.',
        ]);

        if (! DangKyHangVe::coBang()) {
            return back()->with('error', 'Tính năng đang được cập nhật, vui lòng thử lại sau.');
        }

        if ((int) $sanpham->soluong > 0) {
            return back()->with('error', 'Sản phẩm này đang còn hàng, bạn có thể đặt mua ngay.');
        }

        DangKyHangVe::firstOrCreate([
            'sanpham_id' => $sanpham->id,
            'lien_he' => trim($validated['lien_he']),
            'da_co_hang' => false,
        ]);

        return back()->with('success', 'Đã ghi nhận! WatchShop sẽ liên hệ ngay khi "'.$sanpham->tensanpham.'" có hàng trở lại.');
    }
}
