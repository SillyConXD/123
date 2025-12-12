<?php

namespace App\Http\Controllers\Data;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TelemetryDataController extends Controller
{
    public function show(Request $request)
    {
        try {
            // Check if table exists
            if (!DB::getSchemaBuilder()->hasTable('telemetry_legacy')) {
                return view('telemetry.index', [
                    'items' => collect([])->paginate(50),
                    'search' => '',
                    'sortColumn' => 'recorded_at',
                    'sortDirection' => 'desc',
                    'error' => 'Таблица telemetry_legacy не найдена в базе данных'
                ]);
            }
            
            $query = DB::table('telemetry_legacy');
            
            // Check which columns exist
            $columns = DB::getSchemaBuilder()->getColumnListing('telemetry_legacy');
            $hasSensorId = in_array('sensor_id', $columns);
            $hasIsActive = in_array('is_active', $columns);
            $hasStatusText = in_array('status_text', $columns);
            
            // Search
            $search = $request->get('search', '');
            if ($search) {
                $query->where(function($q) use ($search, $hasSensorId, $hasStatusText) {
                    $q->where('source_file', 'LIKE', "%{$search}%");
                    if ($hasStatusText) {
                        $q->orWhere('status_text', 'LIKE', "%{$search}%");
                    }
                    if ($hasSensorId) {
                        $q->orWhere('sensor_id', 'LIKE', "%{$search}%");
                    }
                });
            }
            
            // Filter by is_active
            if ($hasIsActive && $request->has('is_active')) {
                $isActive = $request->get('is_active');
                if ($isActive !== '') {
                    $query->where('is_active', $isActive === 'true' || $isActive === '1');
                }
            }
            
            // Date range filter
            if ($request->has('date_from')) {
                $query->where('recorded_at', '>=', $request->get('date_from'));
            }
            if ($request->has('date_to')) {
                $query->where('recorded_at', '<=', $request->get('date_to'));
            }
            
            // Sorting - only use columns that exist
            $sortColumn = $request->get('sort_column', 'recorded_at');
            $allowedColumns = array_intersect(
                ['recorded_at', 'voltage', 'temp', 'sensor_id', 'is_active', 'source_file'],
                $columns
            );
            if (!in_array($sortColumn, $allowedColumns)) {
                $sortColumn = 'recorded_at';
            }
            
            $sortDirection = strtolower($request->get('sort_direction', 'desc')) === 'asc' ? 'asc' : 'desc';
            $query->orderBy($sortColumn, $sortDirection);
            
            $items = $query->paginate(50);
            
            return view('telemetry.index', [
                'items' => $items,
                'search' => $search,
                'sortColumn' => $sortColumn,
                'sortDirection' => $sortDirection,
                'hasSensorId' => $hasSensorId,
                'hasIsActive' => $hasIsActive,
                'hasStatusText' => $hasStatusText,
            ]);
        } catch (\Exception $e) {
            return view('telemetry.index', [
                'items' => collect([])->paginate(50),
                'search' => '',
                'sortColumn' => 'recorded_at',
                'sortDirection' => 'desc',
                'error' => 'Ошибка подключения к базе данных: ' . $e->getMessage()
            ]);
        }
    }
    
    public function exportToXlsx(Request $request)
    {
        try {
            if (!DB::getSchemaBuilder()->hasTable('telemetry_legacy')) {
                abort(404, 'Таблица telemetry_legacy не найдена');
            }
            
            $query = DB::table('telemetry_legacy');
            
            // Check which columns exist
            $columns = DB::getSchemaBuilder()->getColumnListing('telemetry_legacy');
            $hasSensorId = in_array('sensor_id', $columns);
            $hasIsActive = in_array('is_active', $columns);
            $hasStatusText = in_array('status_text', $columns);
            
            // Apply same filters as show
            $search = $request->get('search', '');
            if ($search) {
                $query->where(function($q) use ($search, $hasSensorId, $hasStatusText) {
                    $q->where('source_file', 'LIKE', "%{$search}%");
                    if ($hasStatusText) {
                        $q->orWhere('status_text', 'LIKE', "%{$search}%");
                    }
                    if ($hasSensorId) {
                        $q->orWhere('sensor_id', 'LIKE', "%{$search}%");
                    }
                });
            }
            
            if ($hasIsActive && $request->has('is_active')) {
                $isActive = $request->get('is_active');
                if ($isActive !== '') {
                    $query->where('is_active', $isActive === 'true' || $isActive === '1');
                }
            }
            
            if ($request->has('date_from')) {
                $query->where('recorded_at', '>=', $request->get('date_from'));
            }
            if ($request->has('date_to')) {
                $query->where('recorded_at', '<=', $request->get('date_to'));
            }
            
            $sortColumn = $request->get('sort_column', 'recorded_at');
            $allowedColumns = array_intersect(
                ['recorded_at', 'voltage', 'temp', 'sensor_id', 'is_active', 'source_file'],
                $columns
            );
            if (!in_array($sortColumn, $allowedColumns)) {
                $sortColumn = 'recorded_at';
            }
            
            $sortDirection = strtolower($request->get('sort_direction', 'desc')) === 'asc' ? 'asc' : 'desc';
            $query->orderBy($sortColumn, $sortDirection);
            
            $items = $query->get();
            
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            
            // Build headers dynamically based on available columns
            $headers = ['ID', 'Дата и время', 'Напряжение', 'Температура', 'Файл источника'];
            if ($hasIsActive) {
                $headers[] = 'Активен';
            }
            if ($hasSensorId) {
                $headers[] = 'ID датчика';
            }
            if ($hasStatusText) {
                $headers[] = 'Статус';
            }
            $sheet->fromArray($headers, null, 'A1');
            
            // Style headers
            $lastCol = chr(64 + count($headers));
            $headerStyle = [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E0E0E0']
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ];
            $sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray($headerStyle);
            
            // Data
            $row = 2;
            foreach ($items as $item) {
                $col = 'A';
                $sheet->setCellValue($col++ . $row, $item->id ?? '');
                $sheet->setCellValue($col++ . $row, $item->recorded_at ?? '');
                $sheet->setCellValue($col++ . $row, $item->voltage ?? '');
                $sheet->setCellValue($col++ . $row, $item->temp ?? '');
                $sheet->setCellValue($col++ . $row, $item->source_file ?? '');
                
                if ($hasIsActive) {
                    $sheet->setCellValue($col++ . $row, (isset($item->is_active) && $item->is_active) ? 'ИСТИНА' : 'ЛОЖЬ');
                }
                if ($hasSensorId) {
                    $sheet->setCellValue($col++ . $row, $item->sensor_id ?? '');
                }
                if ($hasStatusText) {
                    $sheet->setCellValue($col++ . $row, $item->status_text ?? '');
                }
                
                // Format date column
                $sheet->getStyle('B' . $row)->getNumberFormat()->setFormatCode('yyyy-mm-dd hh:mm:ss');
                
                $row++;
            }
            
            // Auto-size columns
            for ($i = 0; $i < count($headers); $i++) {
                $col = chr(65 + $i);
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        
            $writer = new Xlsx($spreadsheet);
            
            $response = new StreamedResponse(function() use ($writer) {
                $writer->save('php://output');
            });
            
            $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $response->headers->set('Content-Disposition', 'attachment;filename="telemetry_' . date('Ymd_His') . '.xlsx"');
            
            return $response;
        } catch (\Exception $e) {
            abort(500, 'Ошибка экспорта: ' . $e->getMessage());
        }
    }
}

