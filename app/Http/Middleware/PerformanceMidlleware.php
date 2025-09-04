<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class PerformanceMidlleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {

        // Log::info('Before Request Execution', [
        //     'url' => $request->fullUrl(),
        //     'method' => $request->method(),
        //     'params' => $request->all(),
        // ]);


        $start = microtime(true);

        $response = $next($request);

        $end = microtime(true);

        $duration = $end -$start;

        Log::info('Request Performance',[

            'url'=> $request->fullUrl(),
            'method'=>$request->method(),
            'execution_time'=> $duration .'seconds',
        ]);

        return $response;
    }
}
