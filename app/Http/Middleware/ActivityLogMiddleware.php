<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ActivityLogMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Không ghi nhật ký cho endpoint tự làm mới số liệu Dashboard (gọi mỗi
        // 30 giây) — ghi vào chỉ làm loãng lịch sử, khó kiểm soát thao tác thật.
        if ($request->user() && $request->route()?->getName() !== 'admin.dashboard.capnhat') {
            $method = $request->method();
            $action = match ($method) {
                'GET', 'HEAD' => 'view',
                'POST' => 'create',
                'PUT', 'PATCH' => 'update',
                'DELETE' => 'delete',
                default => strtolower($method),
            };

            ActivityLog::record($request->user(), $action, sprintf('%s %s', $method, $request->path()), $request->route()?->getName(), $method, $request->fullUrl(), $request->ip(), $request->userAgent());
        }

        return $response;
    }
}
