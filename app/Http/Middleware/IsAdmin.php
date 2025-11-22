<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Check if user is authenticated
        if (!auth()->check()) {
            return redirect()->route('signin')->with('error', 'Please sign in to access admin area.');
        }

        $user = auth()->user();

        // Check if user is an admin
        if (!$user->isAdmin()) {
            // Log unauthorized access attempt
            \Log::warning('Unauthorized admin access attempt', [
                'user_id' => $user->id,
                'user_email' => $user->email,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'requested_url' => $request->fullUrl()
            ]);
            
            abort(403, 'Access denied. Admin privileges required.');
        }

        // Check if user account is active
        if (!$user->isActive()) {
            auth()->logout();
            return redirect()->route('signin')->with('error', 'Your account has been suspended.');
        }

        // Log successful admin access
        \Log::info('Admin access granted', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'admin_role' => $user->admin_role,
            'ip_address' => $request->ip(),
            'requested_url' => $request->fullUrl()
        ]);

        // Update last login timestamp
        $user->updateLastLogin();

        return $next($request);
    }
}
