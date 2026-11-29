<?php

namespace App\Exports;

use App\Models\ChiTietPhieuNhap;
use App\Models\SanPham;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SanPhamExport implements FromQuery, ShouldAutoSize, WithHeadings
{
    /** @var array<int, string>|null Nhà cung cấp của phiếu nhập gần nhất, theo id sản phẩm. */
    private ?array $nhaCungCapTheoSanPham = null;

    /**
     * Tiêu đề các cột của file Excel sản phẩm.
     */
    public function headings(): array
    {
        return [
            'STT',
            'Tên sản phẩm',
            'Loại máy',
            'Thương hiệu',
            'Nhà cung cấp',
            'Số lượng',
            'Đơn giá',
            'Giảm giá (%)',
            'Đánh giá',
            'Mô tả',
            'Chất liệu dây',
            'Mặt kính',
            'Độ chịu nước',
        ];
    }

    /**
     * Truy vấn dữ liệu sản phẩm để xuất ra file Excel.
     */
    public function query(): EloquentBuilder
    {
        return SanPham::query()->with('LoaiSanPham', 'HangSanXuat')->orderBy('tensanpham');
    }

    /**
     * Ánh xạ một bản ghi sản phẩm thành một hàng trong file Excel.
     */
    public function map($row): array
    {
        static $stt = 0;
        $stt++;

        return [
            $stt,
            $row->tensanpham,
            $row->LoaiSanPham?->tenloai ?? '-',
            $row->HangSanXuat?->tenhang ?? '-',
            $this->nhaCungCapGanNhat((int) $row->id),
            $row->soluong,
            number_format((float) $row->dongia, 0, ',', '.').' đ',
            $row->giamgia,
            $row->danhgia,
            $row->motasanpham ?? '-',
            $row->chatlieuday ?? '-',
            $row->matkinh ?? '-',
            $row->dochieunuoc ?? '-',
        ];
    }

    /**
     * Sản phẩm không gắn trực tiếp với nhà cung cấp: nhà cung cấp của một sản
     * phẩm là nhà cung cấp của phiếu nhập gần nhất có sản phẩm đó. Sản phẩm
     * chưa từng có phiếu nhập thì để trống ('-').
     */
    private function nhaCungCapGanNhat(int $sanPhamId): string
    {
        if ($this->nhaCungCapTheoSanPham === null) {
            // Sắp xếp theo id chi tiết tăng dần rồi pluck theo khóa sản phẩm:
            // dòng nhập sau ghi đè dòng nhập trước, còn lại là phiếu gần nhất.
            $this->nhaCungCapTheoSanPham = ChiTietPhieuNhap::query()
                ->join('phieunhap', 'phieunhap.id', '=', 'chitietphieunhap.phieunhap_id')
                ->join('nhacungcap', 'nhacungcap.id', '=', 'phieunhap.nhacungcap_id')
                ->orderBy('chitietphieunhap.id')
                ->pluck('nhacungcap.tennhacungcap', 'chitietphieunhap.sanpham_id')
                ->all();
        }

        return $this->nhaCungCapTheoSanPham[$sanPhamId] ?? '-';
    }
}
