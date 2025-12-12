<?php

namespace App\Http\Controllers\Space;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class IssDataController extends Controller
{
    private function getRustApiBaseUrl(): string {
        return getenv('RUST_BASE') ?: 'http://rust_iss:3000';
    }

    private function fetchJsonData(string $endpoint): array {
        $url = $this->getRustApiBaseUrl() . $endpoint;
        $response = @file_get_contents($url);
        return $response ? (json_decode($response, true) ?: []) : [];
    }

    public function display()
    {
        $lastResponse = $this->fetchJsonData('/last');
        $trendResponse = $this->fetchJsonData('/iss/trend');

        // Extract data from new API response format
        $lastData = $lastResponse['data'] ?? $lastResponse;
        $trendData = $trendResponse['data'] ?? $trendResponse;

        return view('iss', [
            'last' => $lastData, 
            'trend' => $trendData, 
            'base' => $this->getRustApiBaseUrl()
        ]);
    }
}

