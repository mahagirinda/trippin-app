<?php

namespace App\Http\Middleware;

use App\Services\DeepSeekService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureDeepSeekConfigured
{
    public function __construct(
        protected DeepSeekService $deepSeekService,
    ) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->deepSeekService->isConfigured()) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'message' => 'Layanan Trippin Assistant belum diaktifkan.',
                ], 404);
            }

            abort(404);
        }

        return $next($request);
    }
}
