<?php

namespace App\Http\Controllers\Space;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OsdrDataController extends Controller
{
    private function getRustApiBaseUrl(): string {
        return getenv('RUST_BASE') ?: 'http://rust_iss:3000';
    }

    private function fetchJsonData(string $endpoint): array {
        $url = $this->getRustApiBaseUrl() . $endpoint;
        $response = @file_get_contents($url);
        return $response ? (json_decode($response, true) ?: []) : [];
    }

    private function flattenOsdrItems(array $items): array {
        $result = [];
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $result[] = [
                'id' => $item['id'] ?? null,
                'dataset_id' => $item['dataset_id'] ?? null,
                'title' => $item['title'] ?? 'Untitled',
                'status' => $item['status'] ?? 'unknown',
                'updated_at' => $item['updated_at'] ?? null,
                'inserted_at' => $item['inserted_at'] ?? null,
                'raw' => $item['raw'] ?? $item,
            ];
        }
        return $result;
    }

    public function display(Request $request)
    {
        $limit = max(1, min(100, (int)$request->query('limit', 20)));
        $base  = $this->getRustApiBaseUrl();

        $json  = @file_get_contents($base.'/osdr/list?limit='.$limit);
        $data  = $json ? json_decode($json, true) : [];
        
        // Extract from new API format
        $responseData = $data['data'] ?? $data;
        $items = $responseData['items'] ?? [];

        $items = $this->flattenOsdrItems($items);
        
        // Search filter
        $search = $request->query('search', '');
        if ($search) {
            $items = array_filter($items, function($item) use ($search) {
                return stripos($item['title'] ?? '', $search) !== false 
                    || stripos($item['dataset_id'] ?? '', $search) !== false
                    || stripos($item['status'] ?? '', $search) !== false;
            });
        }
        
        // Sort
        $sortBy = $request->query('sort_by', 'inserted_at');
        $sortDir = $request->query('sort_dir', 'desc');
        usort($items, function($a, $b) use ($sortBy, $sortDir) {
            $valA = $a[$sortBy] ?? '';
            $valB = $b[$sortBy] ?? '';
            $cmp = $valA <=> $valB;
            return $sortDir === 'asc' ? $cmp : -$cmp;
        });

        return view('osdr', [
            'items' => $items,
            'search' => $search,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'limit' => $limit,
        ]);
    }
}

