<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class FileAspectMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        // before
        Log::info('Before executing checkInFile', ['request' => $request->all()]);

        $response = null;

        try {
            $response = $next($request);


            //when logic success
            Log::info('After executing checkInFile successfully.');
        } catch (\Exception $e) {

            //استثناء
            Log::error('After executing checkInFile with error: ' . $e->getMessage());
            throw $e;
        }

        return $response;
    }
}
