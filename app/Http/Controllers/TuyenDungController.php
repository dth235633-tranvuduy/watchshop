<?php

namespace App\Http\Controllers;

use App\Exports\TuyenDungExport;
use App\Models\DonUngTuyen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TuyenDungController extends Controller
{
    /**
     * Nhận đơn ứng tuyển từ trang tuyển dụng công khai (trước đây form để
     * action="#" nên đơn không bao giờ tới được khu vực quản trị). CV (nếu
     * có) được lưu vào đĩa private để admin xem qua route admin.tuyendung.cv;
     * đơn mới luôn ở trạng thái "cho_duyet" chờ admin xử lý.
     */
    public function postNopDon(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hoten' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'dienthoai' => ['required', 'string', 'max:20'],
            'vitri' => ['required', 'string', 'in:Nhân viên tư vấn bán hàng,Nhân viên chăm sóc khách hàng,Nhân viên kho vận chuyển'],
            'ghichu' => ['nullable', 'string', 'max:2000'],
            'cv' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
        ], [
            'cv.mimes' => 'CV phải là file PDF, DOC hoặc DOCX.',
            'cv.max' => 'CV không được vượt quá 5MB.',
        ]);

        $cvPath = $request->hasFile('cv')
            ? $request->file('cv')->store('cv', 'private')
            : null;

        DonUngTuyen::create([
            'hoten' => $validated['hoten'],
            'email' => $validated['email'],
            'sodienthoai' => $validated['dienthoai'],
            'vitri' => $validated['vitri'],
            'ghichu' => $validated['ghichu'] ?? null,
            'cv_path' => $cvPath,
            'trangthai' => 'cho_duyet',
        ]);

        return back()->with('success', 'Đã gửi đơn ứng tuyển thành công! WatchShop sẽ liên hệ với bạn nếu hồ sơ phù hợp.');
    }

    /**
     * List all job applications for the admin panel.
     */
    public function getDanhSach()
    {
        $donUngTuyen = DonUngTuyen::latest()->get();

        return view('admin.tuyendung.danhsach', compact('donUngTuyen'));
    }

    /**
     * Update the review status of an application.
     */
    public function postCapNhat(Request $request, int $id)
    {
        $request->validate([
            'trangthai' => 'required|in:cho_duyet,da_duyet,tu_choi',
        ]);

        $donUngTuyen = DonUngTuyen::findOrFail($id);
        $donUngTuyen->trangthai = $request->trangthai;
        $donUngTuyen->save();

        return redirect()->route('admin.tuyendung.danhsach')
            ->with('success', 'Đã cập nhật trạng thái đơn ứng tuyển.');
    }

    /**
     * Stream a stored CV from the private disk to an authorised admin.
     */
    public function getCv(int $id): StreamedResponse
    {
        $donUngTuyen = DonUngTuyen::findOrFail($id);

        abort_unless(Storage::disk('private')->exists($donUngTuyen->cv_path), 404);

        return Storage::disk('private')->response($donUngTuyen->cv_path);
    }

    /**
     * Xuất danh sách đơn ứng tuyển ra file Excel.
     */
    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new TuyenDungExport, 'danh-sach-don-ung-tuyen.xlsx');
    }
}
