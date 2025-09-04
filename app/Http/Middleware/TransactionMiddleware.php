<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class TransactionMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {

        Log::info('Transaction started.');


        DB::beginTransaction();
        try{

            $response = $next($request);

            DB::commit();
            Log::info('Transaction committed successfully.');

            return $response;

        }catch(\Exception $e){
            DB::rollback();
            Log::error('Transaction rolled back due to error: ' . $e->getMessage(), [
                'url' => $request->fullUrl(),
                'method' => $request->method(),
                'data' => $request->all(),
            ]);

            throw $e;

        }
    }
}
