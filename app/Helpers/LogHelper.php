<?php


namespace App\Helpers;

use Illuminate\Support\Facades\Log;

class logHelper
{
    public static function logException($message, $context = [])
    {
        Log::channel('debug')->error($message, $context);
    }

    public static function logInfo($message, $context = [])
    {
        Log::channel('debug')->info($message, $context);
    }

    public static function logWarning($message,$context = [])
    {

        Log::channel('debug')->warning($message,$context);
    }




}
