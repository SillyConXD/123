@extends('layouts.app')

@section('content')
<div class="container pb-5">
  {{-- верхние карточки с анимацией --}}
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-0 h-100 animate-card">
        <div class="card-body text-center">
          <div class="small text-muted mb-2"><i class="bi bi-speedometer2"></i> Скорость МКС</div>
          <div class="fs-3 fw-bold text-primary">
            {{ isset(($iss['payload'] ?? [])['velocity']) ? number_format($iss['payload']['velocity'],0,'',' ') : '—' }}
            <small class="fs-6 text-muted">км/ч</small>
          </div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-0 h-100 animate-card">
        <div class="card-body text-center">
          <div class="small text-muted mb-2"><i class="bi bi-arrow-up-circle"></i> Высота МКС</div>
          <div class="fs-3 fw-bold text-success">
            {{ isset(($iss['payload'] ?? [])['altitude']) ? number_format($iss['payload']['altitude'],0,'',' ') : '—' }}
            <small class="fs-6 text-muted">км</small>
          </div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-0 h-100 animate-card">
        <div class="card-body text-center">
          <div class="small text-muted mb-2"><i class="bi bi-geo-alt"></i> Широта</div>
          <div class="fs-5 fw-bold">
            {{ isset(($iss['payload'] ?? [])['latitude']) ? number_format($iss['payload']['latitude'],4) : '—' }}°
          </div>
        </div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card shadow-sm border-0 h-100 animate-card">
        <div class="card-body text-center">
          <div class="small text-muted mb-2"><i class="bi bi-globe"></i> Долгота</div>
          <div class="fs-5 fw-bold">
            {{ isset(($iss['payload'] ?? [])['longitude']) ? number_format($iss['payload']['longitude'],4) : '—' }}°
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="row g-3">
    {{-- левая колонка: JWST наблюдение (как раньше было под APOD можно держать своим блоком) --}}
    <div class="col-lg-7">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title">JWST — выбранное наблюдение</h5>
          <div class="text-muted">Этот блок остаётся как был (JSON/сводка). Основная галерея ниже.</div>
        </div>
      </div>
    </div>

    {{-- правая колонка: карта МКС --}}
    <div class="col-lg-5">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title">МКС — положение и движение</h5>
          <div id="map" class="rounded mb-2 border" style="height:300px"></div>
          <div class="row g-2">
            <div class="col-6"><canvas id="issSpeedChart" height="110"></canvas></div>
            <div class="col-6"><canvas id="issAltChart"   height="110"></canvas></div>
          </div>
        </div>
      </div>
    </div>

    {{-- НИЖНЯЯ ПОЛОСА: НОВАЯ ГАЛЕРЕЯ JWST --}}
    <div class="col-12">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="card-title m-0">JWST — последние изображения</h5>
            <form id="jwstFilter" class="row g-2 align-items-center">
              <div class="col-auto">
                <select class="form-select form-select-sm" name="source" id="srcSel">
                  <option value="jpg" selected>Все JPG</option>
                  <option value="suffix">По суффиксу</option>
                  <option value="program">По программе</option>
                </select>
              </div>
              <div class="col-auto">
                <input type="text" class="form-control form-control-sm" name="suffix" id="suffixInp" placeholder="_cal / _thumb" style="width:140px;display:none">
                <input type="text" class="form-control form-control-sm" name="program" id="progInp" placeholder="2734" style="width:110px;display:none">
              </div>
              <div class="col-auto">
                <select class="form-select form-select-sm" name="instrument" style="width:130px">
                  <option value="">Любой инструмент</option>
                  <option>NIRCam</option><option>MIRI</option><option>NIRISS</option><option>NIRSpec</option><option>FGS</option>
                </select>
              </div>
              <div class="col-auto">
                <select class="form-select form-select-sm" name="perPage" style="width:90px">
                  <option>12</option><option selected>24</option><option>36</option><option>48</option>
                </select>
              </div>
              <div class="col-auto">
                <button class="btn btn-sm btn-primary" type="submit">Показать</button>
              </div>
            </form>
          </div>

          <style>
            .jwst-slider{position:relative}
            .jwst-track{
              display:flex; gap:.75rem; overflow:auto; scroll-snap-type:x mandatory; padding:.25rem;
            }
            .jwst-item{flex:0 0 180px; scroll-snap-align:start}
            .jwst-item img{width:100%; height:180px; object-fit:cover; border-radius:.5rem}
            .jwst-cap{font-size:.85rem; margin-top:.25rem}
            .jwst-nav{position:absolute; top:40%; transform:translateY(-50%); z-index:2}
            .jwst-prev{left:-.25rem} .jwst-next{right:-.25rem}
          </style>

          <div class="jwst-slider">
            <button class="btn btn-light border jwst-nav jwst-prev" type="button" aria-label="Prev">‹</button>
            <div id="jwstTrack" class="jwst-track border rounded"></div>
            <button class="btn btn-light border jwst-nav jwst-next" type="button" aria-label="Next">›</button>
          </div>

          <div id="jwstInfo" class="small text-muted mt-2"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<style>
@keyframes slideIn {
  from { opacity: 0; transform: translateX(-20px); }
  to { opacity: 1; transform: translateX(0); }
}
.animate-card {
  animation: slideIn 0.5s ease-out;
  animation-fill-mode: both;
}
.animate-card:nth-child(1) { animation-delay: 0.1s; }
.animate-card:nth-child(2) { animation-delay: 0.2s; }
.animate-card:nth-child(3) { animation-delay: 0.3s; }
.animate-card:nth-child(4) { animation-delay: 0.4s; }
</style>

<script>
document.addEventListener('DOMContentLoaded', async function () {
  // ====== карта и графики МКС ======
  if (typeof L !== 'undefined' && typeof Chart !== 'undefined') {
    const last = @json(($iss['payload'] ?? []));
    let lat0 = Number(last.latitude || 0), lon0 = Number(last.longitude || 0);
    const map = L.map('map', { attributionControl:false }).setView([lat0||0, lon0||0], lat0?3:2);
    L.tileLayer('https://{s}.tile.openstreetmap.de/{z}/{x}/{y}.png', { noWrap:true }).addTo(map);
    const trail  = L.polyline([], {weight:3, color: '#0d6efd'}).addTo(map);
    const marker = L.marker([lat0||0, lon0||0], {icon: L.divIcon({className: 'iss-marker', html: '<i class="bi bi-rocket-takeoff" style="font-size:24px;color:#0d6efd;"></i>'})}).addTo(map).bindPopup('МКС');

    const speedChart = new Chart(document.getElementById('issSpeedChart'), {
      type: 'line', 
      data: { labels: [], datasets: [{ label: 'Скорость км/ч', data: [], borderColor: 'rgb(13, 110, 253)', tension: 0.4 }] },
      options: { responsive: true, maintainAspectRatio: false, scales: { x: { display: false }, y: { beginAtZero: false } } }
    });
    const altChart = new Chart(document.getElementById('issAltChart'), {
      type: 'line', 
      data: { labels: [], datasets: [{ label: 'Высота км', data: [], borderColor: 'rgb(25, 135, 84)', tension: 0.4 }] },
      options: { responsive: true, maintainAspectRatio: false, scales: { x: { display: false }, y: { beginAtZero: false } } }
    });

    async function loadTrend() {
      try {
        const r = await fetch('/api/iss/trend');
        const response = await r.json();
        const js = response.data || response;
        
        // Try to get points from new endpoint
        const pointsR = await fetch('/api/iss/points?limit=240');
        const pointsResponse = await pointsR.json();
        const pointsData = pointsResponse.data || pointsResponse;
        
        const pts = Array.isArray(pointsData.points) ? pointsData.points.map(p => [p.latitude, p.longitude]).filter(p => p[0] && p[1]) : [];
        if (pts.length) {
          trail.setLatLngs(pts);
          marker.setLatLng(pts[pts.length-1]);
          map.setView(pts[pts.length-1], 3);
        }
        
        if (Array.isArray(pointsData.points) && pointsData.points.length > 0) {
          const t = pointsData.points.map(p => new Date(p.at).toLocaleTimeString());
          speedChart.data.labels = t;
          speedChart.data.datasets[0].data = pointsData.points.map(p => p.velocity || 0);
          speedChart.update('active');
          altChart.data.labels = t;
          altChart.data.datasets[0].data = pointsData.points.map(p => p.altitude || 0);
          altChart.update('active');
        }
      } catch(e) {
        console.error('Error loading trend:', e);
      }
    }
    loadTrend();
    setInterval(loadTrend, 15000);
  }

  // ====== JWST ГАЛЕРЕЯ ======
  const track = document.getElementById('jwstTrack');
  const info  = document.getElementById('jwstInfo');
  const form  = document.getElementById('jwstFilter');
  const srcSel = document.getElementById('srcSel');
  const sfxInp = document.getElementById('suffixInp');
  const progInp= document.getElementById('progInp');

  function toggleInputs(){
    sfxInp.style.display  = (srcSel.value==='suffix')  ? '' : 'none';
    progInp.style.display = (srcSel.value==='program') ? '' : 'none';
  }
  srcSel.addEventListener('change', toggleInputs); toggleInputs();

  async function loadFeed(qs){
    track.innerHTML = '<div class="p-3 text-muted">Загрузка…</div>';
    info.textContent= '';
    try{
      const url = '/api/jwst/feed?'+new URLSearchParams(qs).toString();
      const r = await fetch(url);
      const js = await r.json();
      track.innerHTML = '';
      (js.items||[]).forEach(it=>{
        const fig = document.createElement('figure');
        fig.className = 'jwst-item m-0';
        fig.innerHTML = `
          <a href="${it.link||it.url}" target="_blank" rel="noreferrer">
            <img loading="lazy" src="${it.url}" alt="JWST">
          </a>
          <figcaption class="jwst-cap">${(it.caption||'').replaceAll('<','&lt;')}</figcaption>`;
        track.appendChild(fig);
      });
      info.textContent = `Источник: ${js.source} · Показано ${js.count||0}`;
    }catch(e){
      track.innerHTML = '<div class="p-3 text-danger">Ошибка загрузки</div>';
    }
  }

  form.addEventListener('submit', function(ev){
    ev.preventDefault();
    const fd = new FormData(form);
    const q = Object.fromEntries(fd.entries());
    loadFeed(q);
  });

  // навигация
  document.querySelector('.jwst-prev').addEventListener('click', ()=> track.scrollBy({left:-600, behavior:'smooth'}));
  document.querySelector('.jwst-next').addEventListener('click', ()=> track.scrollBy({left: 600, behavior:'smooth'}));

  // стартовые данные
  loadFeed({source:'jpg', perPage:24});
});
</script>

  <!-- ASTRO — события -->
  <div class="col-12 order-first mt-3">
      <div class="card shadow-sm">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="card-title m-0">Астрономические события (AstronomyAPI)</h5>
            <form id="astroForm" class="row g-2 align-items-center">
              <div class="col-auto">
                <select class="form-control form-control-sm" name="body" title="Body">
                  <option value="sun">Sun</option>
                  <option value="moon">Moon</option>
                </select>
              </div>
              <div class="col-auto">
                <input type="number" step="0.000001" min="-90" max="90" class="form-control form-control-sm" name="lat" value="38.775867" placeholder="lat" title="Latitude: -90 to 90" required>
              </div>
              <div class="col-auto">
                <input type="number" step="0.000001" min="-180" max="180" class="form-control form-control-sm" name="lon" value="-84.39733" placeholder="lon" title="Longitude: -180 to 180" required>
              </div>
              <div class="col-auto">
                <input type="date" class="form-control form-control-sm" name="from_date" id="astroFromDate" value="" placeholder="From" title="Start date" required>
              </div>
              <div class="col-auto">
                <input type="number" min="1" max="366" class="form-control form-control-sm" name="days" value="30" style="width:90px" placeholder="days" title="Number of days" required>
              </div>
              <div class="col-auto">
                <button class="btn btn-sm btn-primary" type="submit">Show</button>
              </div>
            </form>
          </div>

          <div class="table-responsive">
            <table class="table table-sm align-middle">
              <thead>
                <tr><th>#</th><th>Body</th><th>Event</th><th>When (UTC)</th><th>Additional</th></tr>
              </thead>
              <tbody id="astroBody">
                <tr><td colspan="5" class="text-muted">no data</td></tr>
              </tbody>
            </table>
          </div>

          <details class="mt-2">
            <summary>Full JSON</summary>
            <pre id="astroRaw" class="bg-light rounded p-2 small m-0" style="white-space:pre-wrap"></pre>
          </details>
        </div>
      </div>
    </div>

    <script>
      document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('astroForm');
        const body = document.getElementById('astroBody');
        const raw  = document.getElementById('astroRaw');

        function parseAstronomyData(data) {
          const rows = [];
          if (!data || !data.data) {
            return rows;
          }
          
          // According to official documentation:
          // https://docs.astronomyapi.com/endpoints/bodies/events
          // https://docs.astronomyapi.com/requests-and-response/event-properties
          // Structure: data.rows[].events[]
          const dataRows = data.data.rows || [];
          
          dataRows.forEach((row) => {
            const bodyName = row.body?.name || row.body?.id || '—';
            const events = row.events || [];
            
            if (events.length > 0) {
              events.forEach((event) => {
                const eventType = event.type || 'Event';
                
                // Parse eventHighlights according to documentation
                // Available highlights: penumbralStart, partialStart, fullStart, totalStart, 
                // peak, totalEnd, fullEnd, partialEnd, penumbralEnd
                if (event.eventHighlights) {
                  const highlights = event.eventHighlights;
                  
                  // Create rows for each highlight that has a date
                  const highlightOrder = [
                    { key: 'penumbralStart', label: 'Penumbral Start' },
                    { key: 'partialStart', label: 'Partial Start' },
                    { key: 'fullStart', label: 'Full Start' },
                    { key: 'totalStart', label: 'Total Start' },
                    { key: 'peak', label: 'Peak' },
                    { key: 'totalEnd', label: 'Total End' },
                    { key: 'fullEnd', label: 'Full End' },
                    { key: 'partialEnd', label: 'Partial End' },
                    { key: 'penumbralEnd', label: 'Penumbral End' }
                  ];
                  
                  let hasHighlights = false;
                  highlightOrder.forEach(({ key, label }) => {
                    const highlight = highlights[key];
                    if (highlight && highlight.date) {
                      hasHighlights = true;
                      const alt = highlight.altitude !== undefined ? `${highlight.altitude}°` : '';
                      const extraParts = [alt];
                      
                      // Add obscuration info if available
                      if (event.extraInfo?.obscuration !== undefined) {
                        extraParts.push(`Obscuration: ${(event.extraInfo.obscuration * 100).toFixed(1)}%`);
                      }
                      
                      rows.push({
                        name: bodyName,
                        type: eventType,
                        when: highlight.date,
                        extra: extraParts.filter(x => x).join(' | ') || label
                      });
                    }
                  });
                  
                  // If no highlights found, use rise/set as fallback
                  if (!hasHighlights) {
                    if (event.rise) {
                      rows.push({
                        name: bodyName,
                        type: eventType,
                        when: event.rise,
                        extra: 'Rise'
                      });
                    }
                    if (event.set) {
                      rows.push({
                        name: bodyName,
                        type: eventType,
                        when: event.set,
                        extra: 'Set'
                      });
                    }
                  }
                } else {
                  // No eventHighlights - use rise/set times
                  if (event.rise) {
                    rows.push({
                      name: bodyName,
                      type: eventType,
                      when: event.rise,
                      extra: 'Rise'
                    });
                  }
                  if (event.set) {
                    rows.push({
                      name: bodyName,
                      type: eventType,
                      when: event.set,
                      extra: 'Set'
                    });
                  }
                  
                  // If no rise/set, create basic event entry
                  if (!event.rise && !event.set) {
                    const extraParts = [];
                    if (event.extraInfo?.obscuration !== undefined) {
                      extraParts.push(`Obscuration: ${(event.extraInfo.obscuration * 100).toFixed(1)}%`);
                    }
                    rows.push({
                      name: bodyName,
                      type: eventType,
                      when: '—',
                      extra: extraParts.join(', ') || 'No time data'
                    });
                  }
                }
              });
            }
          });
          
          // Fallback: try table structure if rows structure not found (old format)
          if (rows.length === 0 && data.data.table) {
            const table = data.data.table;
            const headers = table.header || [];
            const tableRows = table.rows || [];
            
            tableRows.forEach((row) => {
              const bodyName = row.entry?.name || row.entry?.id || '—';
              
              if (row.cells && row.cells.length > 0) {
                row.cells.forEach((cell, idx) => {
                  const header = headers[idx] || '';
                  let value = cell;
                  
                  if (typeof cell === 'object' && cell !== null) {
                    value = cell.value || cell.text || cell.date || cell.time || cell.name || JSON.stringify(cell);
                  }
                  
                  if (value && value !== '' && value !== 'null' && value !== 'undefined') {
                    rows.push({
                      name: bodyName,
                      type: cell?.type || cell?.event_type || header || 'Event',
                      when: cell?.time || cell?.date || cell?.when || value || '—',
                      extra: cell?.magnitude || cell?.altitude || cell?.extra || ''
                    });
                  }
                });
              }
            });
          }
          
          return rows;
        }

        async function load(q){
          body.innerHTML = '<tr><td colspan="5" class="text-muted">Загрузка…</td></tr>';
          
          // Build query params
          const params = new URLSearchParams();
          if (q.body) params.set('body', q.body);
          if (q.lat) params.set('lat', q.lat);
          if (q.lon) params.set('lon', q.lon);
          if (q.from_date) params.set('from_date', q.from_date);
          if (q.days) params.set('days', q.days);
          
          // Use server-side proxy to avoid CORS issues
          const url = '/api/astro/events?' + params.toString();
          try{
            const r  = await fetch(url);
            const js = await r.json();
            raw.textContent = JSON.stringify(js, null, 2);

            // Check for errors first
            if (js.error || js.code >= 400) {
              body.innerHTML = '<tr><td colspan="5" class="text-danger">Error: ' + (js.error || 'Unknown error') + '</td></tr>';
              return;
            }

            // Parse AstronomyAPI table structure
            const rows = parseAstronomyData(js);
            
            if (!rows.length) {
              const table = js.data?.table;
              const hasRows = table?.rows && table.rows.length > 0;
              const hasCells = hasRows && table.rows.some(r => r.cells && r.cells.length > 0);
              
              let message = 'No events found';
              if (hasRows && !hasCells) {
                message = 'No events in the selected date range. Try changing the date or selecting a different body (Sun/Moon).';
              } else if (!hasRows) {
                message = 'No data to display. Check request parameters.';
              }
              
              body.innerHTML = `<tr><td colspan="5" class="text-muted">${message}</td></tr>`;
              return;
            }
            
            body.innerHTML = rows.slice(0,200).map((r,i)=>`
              <tr>
                <td>${i+1}</td>
                <td>${r.name || '—'}</td>
                <td>${r.type || '—'}</td>
                <td><code>${r.when || '—'}</code></td>
                <td>${r.extra || ''}</td>
              </tr>
            `).join('');
          }catch(e){
            body.innerHTML = '<tr><td colspan="5" class="text-danger">Loading error: ' + e.message + '</td></tr>';
            raw.textContent = 'Error: ' + e.message;
          }
        }

        // Set max date for from_date field (today)
        const fromDateInput = document.getElementById('astroFromDate');
        const today = new Date().toISOString().split('T')[0];
        if (fromDateInput) {
          fromDateInput.setAttribute('max', today);
        }

        form.addEventListener('submit', ev=>{
          ev.preventDefault();
          const q = Object.fromEntries(new FormData(form).entries());
          load(q);
        });
      });
    </script>


<script>
document.addEventListener('DOMContentLoaded', () => {
  if (window.L && window._issMapTileLayer) {
    const map  = window._issMap;
    let   tl   = window._issMapTileLayer;
    tl.on('tileerror', () => {
      try {
        map.removeLayer(tl);
      } catch(e) {}
      tl = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {attribution: ''});
      tl.addTo(map);
      window._issMapTileLayer = tl;
    });
  }
});
</script>
@endsection
