<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class RustApiProxyController extends Controller
{
    private function getRustApiBaseUrl(): string {
        return getenv('RUST_BASE') ?: 'http://rust_iss:3000';
    }

    public function getLastIssData() {
        return $this->proxyRequest('/last');
    }

    public function getIssTrend() {
        $queryString = request()->getQueryString();
        return $this->proxyRequest('/iss/trend' . ($queryString ? '?' . $queryString : ''));
    }

    public function getIssPoints() {
        $queryString = request()->getQueryString();
        return $this->proxyRequest('/iss/points' . ($queryString ? '?' . $queryString : ''));
    }

    private function proxyRequest(string $path): Response
    {
        $url = $this->getRustApiBaseUrl() . $path;
        try {
            $context = stream_context_create([
                'http' => ['timeout' => 5, 'ignore_errors' => true],
            ]);
            $body = @file_get_contents($url, false, $context);
            if ($body === false || trim($body) === '') {
                $body = '{}';
            }
            json_decode($body);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $body = '{}';
            }
            return new Response($body, 200, ['Content-Type' => 'application/json']);
        } catch (\Throwable $e) {
            return new Response('{"error":"upstream"}', 200, ['Content-Type' => 'application/json']);
        }
    }
}

