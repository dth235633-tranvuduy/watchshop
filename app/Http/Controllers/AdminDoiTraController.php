<?php

namespace App\Http\Controllers;

use App\Exports\DoiTraExport;
use App\Models\SanPham;
use App\Models\YeuCauDoiTra;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class AdminDoiTraController extends Controller
{
    /** Các chuyển trạng thái hợp lệ của một yêu cầu đổi/trả. */
    private const CHUYEN_TRANG_THAI_HOP_LE = [
        'cho_duyet' => ['da_duyet', 'tu_choi'],
        'da_duyet' => ['hoan_tat', 'tu_choi'],
    ];

    /**
     * Trang danh sách yêu cầu đổi/trả ở khu vực quản trị, có lọc theo trạng thái.
     */
    public function getDanhSach(Request $request)
    {
        $trangThai = $request->query('trangthai');

        $yeuCau = YeuCauDoiTra::with(['User', 'DonHang', 'ChiTiet.SanPham'])
            ->when($trangThai && array_key_exists($trangThai, YeuCauDoiTra::TRANG_THAI), function ($query) use ($trangThai): void {
                $query->where('trangthai', $trangThai);
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $soChoDuyet = YeuCauDoiTra::where('trangthai', 'cho_duyet')->count();

        return view('admin.doitra.danhsach', compact('yeuCau', 'trangThai', 'soChoDuyet'));
    }

    /**
     * Trang chi tiết một yêu cầu đổi/trả, kèm thông tin tài khoản nhận tiền hoàn nếu là yêu cầu trả hàng.
     */
    public function getChiTiet(int $id)
    {
        $yeuCau = YeuCauDoiTra::with(['User', 'DonHang.TinhTrang', 'DonHang.DonHang_ChiTiet', 'ChiTiet.SanPham'])
            ->findOrFail($id);

        return view('admin.doitra.chitiet', compact('yeuCau'));
    }

    /**
     * Đổi trạng thái yêu cầu đổi/trả (duyệt, từ chối kèm lý do, hoàn tất); khi hoàn tất, tồn kho được hoàn đúng một lần nhờ cờ da_hoan_kho.
     */
    public function updateTrangThai(Request $request, int $id)
    {
        $validated = $request->validate([
            'trangthai' => ['required', 'string', 'in:da_duyet,tu_choi,hoan_tat'],
            'ghichu_admin' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            DB::transaction(function () use ($id, $validated): void {
                $yeuCau = YeuCauDoiTra::with(['ChiTiet', 'DonHang'])
                    ->lockForUpdate()
                    ->findOrFail($id);

                $trangThaiMoi = $validated['trangthai'];
                $cacTrangThaiTiepTheo = self::CHUYEN_TRANG_THAI_HOP_LE[$yeuCau->trangthai] ?? [];
                if (! in_array($trangThaiMoi, $cacTrangThaiTiepTheo, true)) {
                    abort(422, 'Không thể chuyển yêu cầu từ trạng thái "'.$yeuCau->tenTrangThai().'" sang trạng thái này.');
                }
                if ($trangThaiMoi === 'tu_choi' && blank($validated['ghichu_admin'] ?? null)) {
                    abort(422, 'Vui lòng ghi lý do từ chối vào ô ghi chú cho khách hàng.');
                }

                $capNhat = ['trangthai' => $trangThaiMoi];
                if (! blank($validated['ghichu_admin'] ?? null)) {
                    $capNhat['ghichu_admin'] = trim($validated['ghichu_admin']);
                }

                // Hoàn tất = đã nhận lại hàng: cộng tồn kho một lần duy nhất.
                if ($trangThaiMoi === 'hoan_tat' && ! $yeuCau->da_hoan_kho) {
                    foreach ($yeuCau->ChiTiet as $chiTiet) {
                        if ($chiTiet->sanpham_id) {
                            SanPham::whereKey($chiTiet->sanpham_id)
                                ->lockForUpdate()
                                ->increment('soluong', $chiTiet->soluong);
                        }
                    }
                    $capNhat['da_hoan_kho'] = true;
                }

                $yeuCau->update($capNhat);

                $moTa = match ($trangThaiMoi) {
                    'da_duyet' => 'Cửa hàng đã duyệt yêu cầu đổi/trả #'.$yeuCau->id.', chờ khách gửi lại hàng.',
                    'tu_choi' => 'Cửa hàng từ chối yêu cầu đổi/trả #'.$yeuCau->id.'. Lý do: '.trim((string) ($validated['ghichu_admin'] ?? '')),
                    'hoan_tat' => 'Hoàn tất yêu cầu đổi/trả #'.$yeuCau->id.': đã nhận lại hàng và hoàn tồn kho.'.($yeuCau->loai === 'tra' ? ' Tiền hoàn sẽ về tài khoản khách đã cung cấp trong 2–5 ngày làm việc.' : ''),
                    default => 'Cập nhật yêu cầu đổi/trả #'.$yeuCau->id.'.',
                };
                $yeuCau->DonHang?->ghiLichSu(Auth::id(), $moTa);
            });
        } catch (Throwable $exception) {
            if ($exception instanceof HttpExceptionInterface) {
                return back()->with('error', $exception->getMessage());
            }

            report($exception);

            return back()->with('error', 'Cập nhật yêu cầu đổi/trả không thành công. Vui lòng thử lại.');
        }

        return back()->with('success', 'Đã cập nhật yêu cầu đổi/trả.');
    }

    /**
     * Xuất danh sách yêu cầu đổi/trả ra file Excel.
     */
    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new DoiTraExport, 'danh-sach-yeu-cau-doi-tra.xlsx');
    }
}
