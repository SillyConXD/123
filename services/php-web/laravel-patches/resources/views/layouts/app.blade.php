<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Space Dashboard - Cassiopeia</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <style>
    #map{height:340px}
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(20px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .fade-in { animation: fadeIn 0.5s ease-in; }
    .card { transition: transform 0.2s, box-shadow 0.2s; }
    .card:hover { transform: translateY(-5px); box-shadow: 0 0.5rem 1rem rgba(0,0,0,0.15) !important; }
    .navbar-nav .nav-link { transition: color 0.2s; }
    .navbar-nav .nav-link:hover { color: #0d6efd !important; }
    .btn { transition: all 0.2s; }
    .btn:hover { transform: translateY(-2px); }
  </style>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4 shadow">
  <div class="container">
    <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">
      <i class="bi bi-rocket-takeoff"></i> Cassiopeia
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
            <i class="bi bi-speedometer2"></i> Dashboard
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('iss') ? 'active' : '' }}" href="{{ route('iss') }}">
            <i class="bi bi-globe"></i> МКС
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('osdr') ? 'active' : '' }}" href="{{ route('osdr') }}">
            <i class="bi bi-database"></i> OSDR
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link {{ request()->routeIs('telemetry.*') ? 'active' : '' }}" href="{{ route('telemetry.index') }}">
            <i class="bi bi-graph-up"></i> Telemetry
          </a>
        </li>
      </ul>
    </div>
  </div>
</nav>
<div class="container fade-in">
@yield('content')
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
