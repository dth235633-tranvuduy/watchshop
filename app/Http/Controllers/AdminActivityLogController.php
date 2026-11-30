<?php

namespace App\Http\Controllers;

use App\Exports\LichSuExport;
use App\Models\ActivityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AdminActivityLogController extends Controller
{
    /**
     * Trang nhật ký hoạt động của người dùng ở khu vực quản trị.
     */
    public function index(Request $request): View
    {
        $logs = ActivityLog::query()
            ->with('user:id,name,email')
            ->when($request->filled('user_id'), fn ($query) => $query->where('user_id', $request->integer('user_id')))
            ->when($request->filled('action'), fn ($query) => $query->where('action', $request->string('action')->toString()))
            ->when($request->filled('date_from'), fn ($query) => $query->whereDate('created_at', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn ($query) => $query->whereDate('created_at', '<=', $request->date('date_to')))
            ->when($request->filled('search'), function ($query) use ($request): void {
                $search = $request->string('search')->toString();
                $query->where(function ($query) use ($search): void {
                    $query->where('description', 'like', "%{$search}%")
                        ->orWhere('ip_address', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search): void {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.lichsu.danhsach', compact('logs'));
    }

    /**
     * Xóa một bản ghi nhật ký hoạt động.
     */
    public function destroy(ActivityLog $activityLog): RedirectResponse
    {
        $activityLog->delete();

        return back()->with('success', 'Đã xóa bản ghi lịch sử.');
    }

    /**
     * Xóa toàn bộ nhật ký hoạt động.
     */
    public function clear(): RedirectResponse
    {
        ActivityLog::query()->delete();

        return back()->with('success', 'Đã xóa toàn bộ lịch sử hoạt động.');
    }

    /**
     * Xuất danh sách nhật ký hoạt động ra file Excel.
     */
    public function getXuat(): BinaryFileResponse
    {
        return Excel::download(new LichSuExport, 'lich-su-hoat-dong.xlsx');
    }
}
