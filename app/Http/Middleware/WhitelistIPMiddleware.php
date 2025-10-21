<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class WhitelistIPMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        // Define your whitelist of allowed IP addresses
        $allowedIPs = [
            '119.92.152.229', // 20ten office
            '45.14.71.8', // joms home
            '127.0.0.1', // Example IP, replace with your allowed IPs
            // Add more IP addresses as needed
        ];

        // Check if the client's IP is in the whitelist
        if (in_array($request->ip(), $allowedIPs)) {
            return $next($request);
        }

        // If the IP is not in the whitelist, return a 403 Forbidden response
        return response('Forbidden', 403);
    }
}
