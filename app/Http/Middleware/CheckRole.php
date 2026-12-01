<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = auth()->user();

        if (!$user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'অনুমোদিত নয়। অনুগ্রহ করে লগইন করুন।',
                ], 401);
            }
            return redirect()->route('login');
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        if (in_array($user->role, $roles)) {
            return $next($request);
        }

        // যদি রিপোর্টে প্রবেশের অনুমতি প্রয়োজন হয় এবং ইউজারের সেই পারমিশন থাকে
        if (in_array('manager', $roles) && $user->hasPermission('reports')) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => false,
                'message' => 'এই সেকশনে প্রবেশের অনুমতি আপনার নেই।',
            ], 403);
        }

        abort(403, 'এই সেকশনে প্রবেশের অনুমতি আপনার নেই।');

        return $next($request);
    }
}
