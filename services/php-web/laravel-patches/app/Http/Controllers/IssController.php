<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class IssController extends Controller
{
    public function index()
    {
        $base = getenv('RUST_BASE') ?: 'http://rust_iss:3000';

        $last  = @file_get_contents($base.'/last');
        $trend = @file_get_contents($base.'/iss/trend');

        $lastJson  = $last  ? json_decode($last,  true) : [];
        $trendJson = $trend ? json_decode($trend, true) : [];
        
        // Extract data from new API response format
        $lastData = $lastJson['data'] ?? $lastJson;
        $trendData = $trendJson['data'] ?? $trendJson;

        return view('iss', [
            'last' => $lastData, 
            'trend' => $trendData, 
            'base' => $base
        ]);
    }
}
