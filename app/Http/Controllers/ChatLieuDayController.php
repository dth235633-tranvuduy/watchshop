<?php

namespace App\Http\Controllers;

use App\Exports\ChatLieuDayExport;
use App\Imports\ChatLieuDayImport;
use App\Models\ChatLieuDay;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ChatLieuDayController extends Controller
{
    /**
     * Trang danh sách chất liệu dây ở khu vực quản trị.
     */
    public function index()
    {
        $items = ChatLieuDay::orderBy('id')->get();

        return view('admin.chatlieuday.index', compact('items'));
    }

    /**
     * Trang chỉnh sửa chất liệu dây.
     */
    public function edit(ChatLieuDay $chatlieuday)
    {
        return view('admin.chatlieuday.sua', compact('chatlieuday'));
    }

    /**
     * Xử lý thêm mới chất liệu dây.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'tenchatlieu' => ['required', 'string', 'max:255', 'unique:chatlieuday,tenchatlieu'],
        ]);
        ChatLieuDay::create([
            'tenchatlieu' => $validated['tenchatlieu'],
            'tenchatlieu_slug' => Str::slug($validated['tenchatlieu']),
        ]);

        return back()->with('success', 'Đã thêm chất liệu dây.');
    }

    /**
     * Xử lý cập nhật chất liệu dây.
     */
    public function update(Request $request, ChatLieuDay $chatlieuday)
    {
        $validated = $request->validate([
            'tenchatlieu' => ['required', 'string', 'max:255', 'unique:chatlieuday,tenchatlieu,'.$chatlieuday->id],
        ]);
        $chatlieuday->update([
            'tenchatlieu' => $validated['tenchatlieu'],
            'tenchatlieu_slug' => Str::slug($validated['tenchatlieu']),
        ]);

        return redirect()->route('admin.chatlieuday.index')->with('success', 'Đã cập nhật chất liệu dây.');
    }

    /**
     * Xóa chất liệu dây.
     */
    public function destroy(ChatLieuDay $chatlieuday)
    {
        $chatlieuday->delete();

        return back()->with('success', 'Đã xóa chất liệu dây.');
    }

    /**
     * Tải file Excel chất liệu dây lên và đọc dữ liệu vào trang xem trước — chưa lưu vào cơ sở dữ liệu.
     */
    public function postNhap(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:20480'],
        ], [
            'file.required' => 'Vui lòng chọn file cần nhập.',
            'file.mimes' => 'File phải có định dạng XLSX hoặc XLS.',
            'file.max' => 'File không được vượt quá 20MB.',
        ]);

        $import = new ChatLieuDayImport;

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $exception) {
            return back()->with('error', 'Không đọc được file: '.$exception->getMessage());
        }

        if (empty($import->rows)) {
            return back()->with('error', 'File không có dòng dữ liệu nào.');
        }

        session(['nhap_excel_chatlieuday' => $import->rows]);

        return redirect()->route('admin.chatlieuday.nhap.xemtruoc');
    }

    /**
     * Trang xem trước dữ liệu Excel chất liệu dây: hiển thị mọi dòng để chỉnh sửa trước khi lưu.
     */
    public function getNhapXemTruoc()
    {
        $rows = session('nhap_excel_chatlieuday');

        if (empty($rows)) {
            return redirect()->route('admin.chatlieuday.index')
                ->with('error', 'Không có dữ liệu nhập để xem trước. Vui lòng chọn file lại.');
        }

        return view('admin.excel.xem-truoc', [
            'tieuDe' => 'Xem trước nhập Chất liệu dây',
            'cot' => [
                ['key' => 'tenchatlieu', 'label' => 'Tên chất liệu dây', 'width' => '320px'],
            ],
            'rows' => $rows,
            'routeXacNhan' => route('admin.chatlieuday.nhap.xacnhan'),
            'routeHuy' => route('admin.chatlieuday.nhap.huy'),
            'routeQuayLai' => route('admin.chatlieuday.index'),
        ]);
    }

    /**
     * Xác nhận nhập Excel chất liệu dây: lưu các dòng ở trang xem trước vào cơ sở dữ liệu.
     */
    public function postNhapXacNhan(Request $request)
    {
        if (empty(session('nhap_excel_chatlieuday'))) {
            return redirect()->route('admin.chatlieuday.index')
                ->with('error', 'Không có dữ liệu nhập để xác nhận. Vui lòng chọn file lại.');
        }

        $import = new ChatLieuDayImport;
        $daNhap = 0;
        $boQua = 0;

        foreach ((array) $request->input('rows', []) as $dong) {
            if (is_array($dong) && $import->luu($dong)) {
                $daNhap++;
            } else {
                $boQua++;
            }
        }

        session()->forget('nhap_excel_chatlieuday');

        $message = "Đã nhập {$daNhap} chất liệu dây.";
        if ($boQua > 0) {
            $message .= " Bỏ qua {$boQua} dòng trùng tên hoặc thiếu dữ liệu.";
        }

        return redirect()->route('admin.chatlieuday.index')
            ->with($daNhap > 0 ? 'success' : 'error', $message);
    }

    /**
     * Hủy phiên nhập Excel chất liệu dây đang chờ (xóa dữ liệu tạm trong session).
     */
    public function getNhapHuy()
    {
        session()->forget('nhap_excel_chatlieuday');

        return redirect()->route('admin.chatlieuday.index')->with('success', 'Đã hủy nhập Excel.');
    }

    /**
     * Xuất danh sách chất liệu dây ra file Excel.
     */
    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new ChatLieuDayExport, 'danh-sach-chat-lieu-day.xlsx');
    }
}
