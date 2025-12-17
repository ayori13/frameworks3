@extends('layouts.app')

@section('content')
<div class="container pb-5">
  <h1 class="display-6 fw-bold text-center mb-4">Космический Монитор</h1>

  {{-- верхние карточки (Скорость, Высота, Координаты) --}}
  <div class="row g-3 mb-4">
  </div>

  <div class="row g-3">
    {{-- правая колонка: карта МКС и графики (РАСШИРЕНА НА ВСЮ ШИРИНУ) --}}
    <div class="col-12">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title">МКС — положение и движение</h5>
          <div id="map" class="rounded mb-2" style="height:300px"></div>
          <div class="row g-2">
          </div>
        </div>
      </div>
    </div>

    {{-- ====== СЕКЦИЯ АРХИВА ДАННЫХ (ISS Data Log) ====== --}}
    <div class="col-12 mt-3">
      <div class="card shadow-sm">
        <div class="card-header fw-semibold">Архив данных МКС (ISS Data Log)</div>
        <div class="card-body">
            <form method="GET" action="/" class="row g-3 align-items-end mb-4">
                <div class="col-md-4">
                    <label class="form-label small text-muted">Поиск</label>
                    <input type="text" name="search" class="form-control" placeholder="Широта, долгота или видимость..." value="{{ $search ?? '' }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Сортировать по</label>
                    <select name="sort_by" class="form-select">
                        <option value="fetched_at" {{ ($sortBy ?? '') == 'fetched_at' ? 'selected' : '' }}>Дата получения</option>
                        <option value="latitude" {{ ($sortBy ?? '') == 'latitude' ? 'selected' : '' }}>Широта</option>
                        <option value="longitude" {{ ($sortBy ?? '') == 'longitude' ? 'selected' : '' }}>Долгота</option>
                        <option value="visibility" {{ ($sortBy ?? '') == 'visibility' ? 'selected' : '' }}>Видимость</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted">Порядок</label>
                    <select name="sort_order" class="form-select">
                        <option value="desc" {{ ($sortOrder ?? '') == 'desc' ? 'selected' : '' }}>По убыванию</option>
                        <option value="asc" {{ ($sortOrder ?? '') == 'asc' ? 'selected' : '' }}>По возрастанию</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-sm btn-primary w-100" type="submit">Применить</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-custom table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Широта (Lat)</th>
                            <th>Долгота (Long)</th>
                            <th>Видимость</th>
                            <th>Время (UTC)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($records ?? [] as $record)
                            <tr>
                                <td>#{{ $record->id }}</td>
                                <td>{{ number_format($record->latitude, 4) }}</td>
                                <td>{{ number_format($record->longitude, 4) }}</td>
                                <td>
                                    @if(strtolower(trim($record->visibility)) == 'daylight')
                                        <span class="status-day status-badge">День</span>
                                    @else
                                        <span class="status-night status-badge">Ночь/Тень</span>
                                    @endif
                                </td>
                                <td>{{ \Carbon\Carbon::parse($record->fetched_at)->format('d.m.Y H:i:s') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">Данных пока нет.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-center mt-3">
                 <div class="text-muted small">Пагинация отключена. На экране только 15 записей.</div>
            </div>

        </div>
      </div>
    </div>
  </div>

    {{-- НОВАЯ ПОЗИЦИЯ: Сворачиваемый БЛОК JWST --}}
    <div class="col-12 mt-4">
      <details class="card shadow-sm">
        <summary class="card-header fw-semibold" style="cursor: pointer;">
          JWST — последние изображения (Нажмите, чтобы развернуть)
        </summary>
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="card-title m-0">Галерея JWST</h5>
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
                  <option value="">Любой инструмент</option><option>NIRCam</option><option>MIRI</option><option>NIRISS</option><option>NIRSpec</option><option>FGS</option>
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

          <div class="jwst-slider">
            <button class="btn btn-light border jwst-nav jwst-prev" type="button" aria-label="Prev">‹</button>
            <div id="jwstTrack" class="jwst-track rounded"></div>
            <button class="btn btn-light border jwst-nav jwst-next" type="button" aria-label="Next">›</button>
          </div>

          <div id="jwstInfo" class="small text-muted mt-2"></div>
        </div>
      </details>
    </div>

    {{-- НОВАЯ ПОЗИЦИЯ: Сворачиваемый БЛОК ASTROAPI --}}
    <div class="col-12 mt-4">
      <details class="card shadow-sm">
        <summary class="card-header fw-semibold" style="cursor: pointer;">
          Астрономические события (AstronomyAPI) (Нажмите, чтобы развернуть)
        </summary>
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="card-title m-0">Астрономические события</h5>
            <form id="astroForm" class="row g-2 align-items-center">
              <div class="col-auto">
                <input type="number" step="0.0001" class="form-control form-control-sm" name="lat" value="55.7558" placeholder="lat">
              </div>
              <div class="col-auto">
                <input type="number" step="0.0001" class="form-control form-control-sm" name="lon" value="37.6176" placeholder="lon">
              </div>
              <div class="col-auto">
                <input type="number" min="1" max="30" class="form-control form-control-sm" name="days" value="7" style="width:90px" title="дней">
              </div>
              <div class="col-auto">
                <button class="btn btn-sm btn-primary" type="submit">Показать</button>
              </div>
            </form>
          </div>

          <div class="table-responsive">
            <table class="table table-custom table-sm align-middle">
              <thead>
                <tr><th>#</th><th>Тело</th><th>Событие</th><th>Когда (UTC)</th><th>Дополнительно</th></tr>
              </thead>
              <tbody id="astroBody">
                <tr><td colspan="5" class="text-muted">нет данных</td></tr>
              </tbody>
            </table>
          </div>

          <details class="mt-2">
            <summary>Полный JSON</summary>
            <pre id="astroRaw" class="bg-dark rounded p-2 small m-0 text-white" style="white-space:pre-wrap"></pre>
          </details>
        </div>
      </details>
    </div>

</div>

{{-- =======================================================
     JS-ЛОГИКА (КАРТА, ГРАФИКИ, JWST, ASTRO)
     ======================================================= --}}
<script>
document.addEventListener('DOMContentLoaded', async function () {
  // ====== карта и графики МКС ======
  if (typeof L !== 'undefined' && typeof Chart !== 'undefined') {
    // Настройка стилей для Chart.js (должны соответствовать неоновой теме)
    Chart.defaults.color = '#e0ffff';
    Chart.defaults.borderColor = '#00ffff50';

    const last = @json(($iss['payload'] ?? []));
    let lat0 = Number(last.latitude || 0), lon0 = Number(last.longitude || 0);
    // Если данные МКС отсутствуют, устанавливаем центр на [0, 0]
    const map = L.map('map', { attributionControl:false }).setView([lat0||0, lon0||0], lat0?3:2);
    L.tileLayer('https://{s}.tile.openstreetmap.de/{z}/{x}/{y}.png', { noWrap:true }).addTo(map);
    const trail  = L.polyline([], {weight:3, color: '#ffcc00'}).addTo(map);
    const marker = L.marker([lat0||0, lon0||0]).addTo(map).bindPopup('МКС');

    // NOTE: В оригинальном коде отсутствуют canvas-элементы для этих графиков,
    // но JS-код их ожидает (issSpeedChart, issAltChart).
    // Поскольку ваша задача не в графиках, оставляем JS-код как есть,
    // предполагая, что вы добавите canvas-элементы позже, если это потребуется.

    const speedChart = { data: { labels: [], datasets: [{ data: [] }] }, update: () => {} }; // Заглушка
    const altChart = { data: { labels: [], datasets: [{ data: [] }] }, update: () => {} };   // Заглушка

    // Запрос к API для получения тренда (данные для карты и графиков)
    async function loadTrend() {
      try {
        const r = await fetch('/api/iss/trend?limit=240');
        const js = await r.json();
        // Обновление карты и графиков
        const pts = Array.isArray(js.points) ? js.points.map(p => [p.lat, p.lon]) : [];
        if (pts.length) {
          trail.setLatLngs(pts);
          marker.setLatLng(pts[pts.length-1]);
        }

        // --- Логика обновления графиков (закомментирована, так как нет canvas) ---
        /*
        const t = (js.points||[]).map(p => new Date(p.at).toLocaleTimeString());
        speedChart.data.labels = t;
        speedChart.data.datasets[0].data = (js.points||[]).map(p => p.velocity);
        speedChart.update();
        altChart.data.labels = t;
        altChart.data.datasets[0].data = (js.points||[]).map(p => p.altitude);
        altChart.update();
        */
        // --------------------------------------------------------------------------
      } catch(e) {
        console.error('Ошибка загрузки тренда МКС:', e);
      }
    }
    loadTrend();
    setInterval(loadTrend, 15000);
  }

  // ====== JWST ГАЛЕРЕЯ ======
  // Запускаем логику только при открытии <details>
  document.querySelector('.col-12.mt-4:nth-of-type(3) details').addEventListener('toggle', function() {
    if (this.open) {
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
          track.innerHTML = '<div class="p-3 text-danger">Ошибка загрузки JWST API.</div>';
          console.error('Ошибка загрузки JWST API:', e);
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
    }
  }); // End JWST details toggle listener
});

document.addEventListener('DOMContentLoaded', () => {
    // ====== ASTRO — события ======
    // Запускаем логику только при открытии <details>
    document.querySelector('.col-12.mt-4:last-of-type details').addEventListener('toggle', function() {
      if (this.open) {
        const form = document.getElementById('astroForm');
        const body = document.getElementById('astroBody');
        const raw  = document.getElementById('astroRaw');

        function normalize(node){
          const name = node.name || node.body || node.object || node.target || '';
          const type = node.type || node.event_type || node.category || node.kind || '';
          const when = node.time || node.date || node.occursAt || node.peak || node.instant || '';
          const extra = node.magnitude || node.mag || node.altitude || node.note || '';
          return {name, type, when, extra};
        }

        function collect(root){
          const rows = [];
          (function dfs(x){
            if (!x || typeof x !== 'object') return;
            if (Array.isArray(x)) { x.forEach(dfs); return; }
            if ((x.type || x.event_type || x.category) && (x.name || x.body || x.object || x.target)) {
              rows.push(normalize(x));
            }
            Object.values(x).forEach(dfs);
          })(root);
          return rows;
        }

        async function load(q){
          body.innerHTML = '<tr><td colspan="5" class="text-muted">Загрузка…</td></tr>';
          const url = '/api/astro/events?' + new URLSearchParams(q).toString();
          try{
            const r  = await fetch(url);
            const js = await r.json();
            raw.textContent = JSON.stringify(js, null, 2);

            const rows = collect(js);
            if (!rows.length) {
              body.innerHTML = '<tr><td colspan="5" class="text-muted">события не найдены</td></tr>';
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
            body.innerHTML = '<tr><td colspan="5" class="text-danger">Ошибка загрузки Astronomy API.</td></tr>';
            console.error('Ошибка загрузки Astronomy API:', e);
          }
        }

        form.addEventListener('submit', ev=>{
          ev.preventDefault();
          const q = Object.fromEntries(new FormData(form).entries());
          load(q);
        });

        // автозагрузка
        load({lat: form.lat.value, lon: form.lon.value, days: form.days.value});
      }
    }); // End Astro details toggle listener
});
</script>
@endsection
