@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0">Telemetry Legacy</h2>
        <a href="{{ route('telemetry.export', request()->query()) }}" class="btn btn-success">
            <i class="bi bi-download"></i> Экспорт в XLSX
        </a>
    </div>

    <!-- Filters and Search -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <form method="GET" action="{{ route('telemetry.index') }}" id="filterForm">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">Поиск</label>
                        <input type="text" name="search" class="form-control" 
                               value="{{ $search }}" placeholder="Ключевые слова...">
                    </div>
                    @if(isset($hasIsActive) && $hasIsActive)
                    <div class="col-md-2">
                        <label class="form-label">Активен</label>
                        <select name="is_active" class="form-select">
                            <option value="">Все</option>
                            <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>ИСТИНА</option>
                            <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>ЛОЖЬ</option>
                        </select>
                    </div>
                    @endif
                    <div class="col-md-2">
                        <label class="form-label">Дата от</label>
                        <input type="date" name="date_from" class="form-control" 
                               value="{{ request('date_from') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Дата до</label>
                        <input type="date" name="date_to" class="form-control" 
                               value="{{ request('date_to') }}">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Столбец</label>
                        <select name="sort_column" class="form-select">
                            <option value="recorded_at" {{ $sortColumn === 'recorded_at' ? 'selected' : '' }}>Дата</option>
                            <option value="voltage" {{ $sortColumn === 'voltage' ? 'selected' : '' }}>Напряжение</option>
                            <option value="temp" {{ $sortColumn === 'temp' ? 'selected' : '' }}>Температура</option>
                            @if(isset($hasSensorId) && $hasSensorId)
                            <option value="sensor_id" {{ $sortColumn === 'sensor_id' ? 'selected' : '' }}>ID датчика</option>
                            @endif
                            @if(isset($hasIsActive) && $hasIsActive)
                            <option value="is_active" {{ $sortColumn === 'is_active' ? 'selected' : '' }}>Активен</option>
                            @endif
                            <option value="source_file" {{ $sortColumn === 'source_file' ? 'selected' : '' }}>Файл</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label">Направление</label>
                        <select name="sort_direction" class="form-select">
                            <option value="asc" {{ $sortDirection === 'asc' ? 'selected' : '' }}>↑</option>
                            <option value="desc" {{ $sortDirection === 'desc' ? 'selected' : '' }}>↓</option>
                        </select>
                    </div>
                </div>
                <div class="row mt-3">
                    <div class="col-12">
                        <button type="submit" class="btn btn-primary">Применить фильтры</button>
                        <a href="{{ route('telemetry.index') }}" class="btn btn-secondary">Сбросить</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Table -->
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover" id="telemetryTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Дата и время</th>
                            <th>Напряжение</th>
                            <th>Температура</th>
                            <th>Файл источника</th>
                            @if(isset($hasIsActive) && $hasIsActive)
                            <th>Активен</th>
                            @endif
                            @if(isset($hasSensorId) && $hasSensorId)
                            <th>ID датчика</th>
                            @endif
                            @if(isset($hasStatusText) && $hasStatusText)
                            <th>Статус</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @if(isset($error))
                        <tr>
                            <td colspan="{{ 5 + (isset($hasIsActive) && $hasIsActive ? 1 : 0) + (isset($hasSensorId) && $hasSensorId ? 1 : 0) + (isset($hasStatusText) && $hasStatusText ? 1 : 0) }}" class="text-center text-danger">
                                {{ $error }}
                            </td>
                        </tr>
                        @else
                        @forelse($items as $item)
                        <tr class="fade-in-row">
                            <td>{{ $item->id ?? '—' }}</td>
                            <td>{{ isset($item->recorded_at) ? \Carbon\Carbon::parse($item->recorded_at)->format('Y-m-d H:i:s') : '—' }}</td>
                            <td>{{ isset($item->voltage) ? number_format($item->voltage, 2) . 'V' : '—' }}</td>
                            <td>{{ isset($item->temp) ? number_format($item->temp, 2) . '°C' : '—' }}</td>
                            <td class="text-truncate" style="max-width: 200px;" title="{{ $item->source_file ?? '' }}">
                                {{ $item->source_file ?? '—' }}
                            </td>
                            @if(isset($hasIsActive) && $hasIsActive)
                            <td>
                                <span class="badge {{ (isset($item->is_active) && $item->is_active) ? 'bg-success' : 'bg-secondary' }}">
                                    {{ (isset($item->is_active) && $item->is_active) ? 'ИСТИНА' : 'ЛОЖЬ' }}
                                </span>
                            </td>
                            @endif
                            @if(isset($hasSensorId) && $hasSensorId)
                            <td>{{ $item->sensor_id ?? '—' }}</td>
                            @endif
                            @if(isset($hasStatusText) && $hasStatusText)
                            <td>{{ $item->status_text ?? '—' }}</td>
                            @endif
                        </tr>
                        @empty
                        <tr>
                            <td colspan="{{ 5 + (isset($hasIsActive) && $hasIsActive ? 1 : 0) + (isset($hasSensorId) && $hasSensorId ? 1 : 0) + (isset($hasStatusText) && $hasStatusText ? 1 : 0) }}" class="text-center text-muted">Нет данных</td>
                        </tr>
                        @endforelse
                        @endif
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <div class="mt-3">
                {{ $items->links() }}
            </div>
        </div>
    </div>
</div>

<style>
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.fade-in-row {
    animation: fadeIn 0.3s ease-in;
}

.table-hover tbody tr:hover {
    background-color: rgba(0, 123, 255, 0.1);
    transition: background-color 0.2s;
}

.card {
    transition: box-shadow 0.3s;
}

.card:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
}

.btn {
    transition: all 0.2s;
}

.btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
}
</style>
@endsection

