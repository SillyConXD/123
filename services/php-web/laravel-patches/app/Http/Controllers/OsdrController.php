<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class OsdrController extends Controller
{
    public function index(Request $request)
    {
        $limit = max(1, min(100, (int)$request->query('limit', 20)));
        $base  = getenv('RUST_BASE') ?: 'http://rust_iss:3000';

        $json  = @file_get_contents($base.'/osdr/list?limit='.$limit);
        $data  = $json ? json_decode($json, true) : [];
        
        // Extract from new API format
        $responseData = $data['data'] ?? $data;
        $items = $responseData['items'] ?? [];

        $items = $this->flattenOsdr($items);
        
        // Search filter
        $search = $request->query('search', '');
        if ($search) {
            $items = array_filter($items, function($item) use ($search) {
                return stripos($item['title'] ?? '', $search) !== false 
                    || stripos($item['dataset_id'] ?? '', $search) !== false
                    || stripos($item['status'] ?? '', $search) !== false;
            });
        }
        
        // Sort filter
        $sortColumn = $request->query('sort_column', 'inserted_at');
        $sortDirection = $request->query('sort_direction', 'desc');
        
        usort($items, function($a, $b) use ($sortColumn, $sortDirection) {
            $valA = $a[$sortColumn] ?? '';
            $valB = $b[$sortColumn] ?? '';
            $cmp = $valA <=> $valB;
            return $sortDirection === 'asc' ? $cmp : -$cmp;
        });

        return view('osdr', [
            'items' => $items,
            'src'   => $base.'/osdr/list?limit='.$limit,
            'search' => $search,
            'sortColumn' => $sortColumn,
            'sortDirection' => $sortDirection,
        ]);
    }

    /** Преобразует данные вида {"OSD-1": {...}, "OSD-2": {...}} в плоский список */
    private function flattenOsdr(array $items): array
    {
        $out = [];
        foreach ($items as $row) {
            $raw = $row['raw'] ?? [];
            if (is_array($raw) && $this->looksOsdrDict($raw)) {
                foreach ($raw as $k => $v) {
                    if (!is_array($v)) continue;
                    $rest = $v['REST_URL'] ?? $v['rest_url'] ?? $v['rest'] ?? null;
                    $title = $v['title'] ?? $v['name'] ?? null;
                    if (!$title && is_string($rest)) {
                        // запасной вариант: последний сегмент URL как подпись
                        $title = basename(rtrim($rest, '/'));
                    }
                    $out[] = [
                        'id'          => $row['id'],
                        'dataset_id'  => $k,
                        'title'       => $title,
                        'status'      => $row['status'] ?? null,
                        'updated_at'  => $row['updated_at'] ?? null,
                        'inserted_at' => $row['inserted_at'] ?? null,
                        'rest_url'    => $rest,
                        'raw'         => $v,
                    ];
                }
            } else {
                // обычная строка — просто прокинем REST_URL если найдётся
                $row['rest_url'] = is_array($raw) ? ($raw['REST_URL'] ?? $raw['rest_url'] ?? null) : null;
                $out[] = $row;
            }
        }
        return $out;
    }

    private function looksOsdrDict(array $raw): bool
    {
        // словарь ключей "OSD-xxx" ИЛИ значения содержат REST_URL
        foreach ($raw as $k => $v) {
            if (is_string($k) && str_starts_with($k, 'OSD-')) return true;
            if (is_array($v) && (isset($v['REST_URL']) || isset($v['rest_url']))) return true;
        }
        return false;
    }
}
