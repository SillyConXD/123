@extends('layouts.app')

@section('content')
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="mb-0"><i class="bi bi-database"></i> NASA OSDR</h2>
    <div class="small text-muted">Источник: {{ $src }}</div>
  </div>

  <!-- Filters -->
  <div class="card mb-4 shadow-sm">
    <div class="card-body">
      <form method="GET" action="{{ route('osdr') }}" class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Поиск по ключевым словам</label>
          <input type="text" name="search" class="form-control" 
                 value="{{ $search }}" placeholder="Название, ID, статус...">
        </div>
        <div class="col-md-3">
          <label class="form-label">Сортировка по столбцу</label>
          <select name="sort_column" class="form-select">
            <option value="inserted_at" {{ $sortColumn === 'inserted_at' ? 'selected' : '' }}>Дата добавления</option>
            <option value="updated_at" {{ $sortColumn === 'updated_at' ? 'selected' : '' }}>Дата обновления</option>
            <option value="title" {{ $sortColumn === 'title' ? 'selected' : '' }}>Название</option>
            <option value="dataset_id" {{ $sortColumn === 'dataset_id' ? 'selected' : '' }}>Dataset ID</option>
            <option value="status" {{ $sortColumn === 'status' ? 'selected' : '' }}>Статус</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">Направление</label>
          <select name="sort_direction" class="form-select">
            <option value="asc" {{ $sortDirection === 'asc' ? 'selected' : '' }}>По возрастанию ↑</option>
            <option value="desc" {{ $sortDirection === 'desc' ? 'selected' : '' }}>По убыванию ↓</option>
          </select>
        </div>
        <div class="col-md-3 d-flex align-items-end">
          <button type="submit" class="btn btn-primary me-2">Применить</button>
          <a href="{{ route('osdr') }}" class="btn btn-secondary">Сбросить</a>
        </div>
      </form>
    </div>
  </div>

  <!-- Table -->
  <div class="card shadow-sm">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-light">
            <tr>
              <th>#</th>
              <th>dataset_id</th>
              <th>title</th>
              <th>REST_URL</th>
              <th>updated_at</th>
              <th>inserted_at</th>
              <th>raw</th>
            </tr>
          </thead>
          <tbody>
          @forelse($items as $row)
            <tr class="fade-in-row">
              <td>{{ $row['id'] }}</td>
              <td><code>{{ $row['dataset_id'] ?? '—' }}</code></td>
              <td style="max-width:420px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $row['title'] ?? '' }}">
                {{ $row['title'] ?? '—' }}
              </td>
              <td>
                @if(!empty($row['rest_url']))
                  <a href="{{ $row['rest_url'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-box-arrow-up-right"></i> Открыть
                  </a>
                @else <span class="text-muted">—</span> @endif
              </td>
              <td>{{ $row['updated_at'] ? \Carbon\Carbon::parse($row['updated_at'])->format('Y-m-d H:i') : '—' }}</td>
              <td>{{ $row['inserted_at'] ? \Carbon\Carbon::parse($row['inserted_at'])->format('Y-m-d H:i') : '—' }}</td>
              <td>
                <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#raw-{{ $row['id'] }}-{{ md5($row['dataset_id'] ?? (string)$row['id']) }}">
                  <i class="bi bi-code-square"></i> JSON
                </button>
              </td>
            </tr>
            <tr class="collapse" id="raw-{{ $row['id'] }}-{{ md5($row['dataset_id'] ?? (string)$row['id']) }}">
              <td colspan="7">
                <pre class="mb-0 bg-light p-3 rounded" style="max-height:260px;overflow:auto;font-size:0.85rem">{{ json_encode($row['raw'] ?? [], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) }}</pre>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="text-center text-muted py-4">Нет данных</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<style>
@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}
.fade-in-row {
  animation: fadeIn 0.3s ease-in;
}
.table-hover tbody tr:hover {
  background-color: rgba(0, 123, 255, 0.05);
  transition: background-color 0.2s;
}
</style>
@endsection
