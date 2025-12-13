@extends('layouts.app')

@section('content')
<style>
  .fade-in { animation: fadeInUp .6s ease both; }
  @keyframes fadeInUp { from { opacity:0; transform:translateY(12px);} to { opacity:1; transform:none;} }
  .jwst-slider{position:relative}
  .jwst-track{display:flex; gap:.75rem; overflow:auto; scroll-snap-type:x mandatory; padding:.25rem;}
  .jwst-item{flex:0 0 200px; scroll-snap-align:start}
  .jwst-item img{width:100%; height:180px; object-fit:cover; border-radius:.5rem; transition:transform .3s ease;}
  .jwst-item img:hover{transform:scale(1.02);}
  .jwst-cap{font-size:.85rem; margin-top:.25rem}
  .jwst-nav{position:absolute; top:40%; transform:translateY(-50%); z-index:2}
  .jwst-prev{left:-.25rem} .jwst-next{right:-.25rem}
</style>

<div class="container pb-5">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h2 class="mb-1">Космический дашборд</h2>
      <div class="text-muted">МКС · NASA OSDR · JWST · AstronomyAPI</div>
    </div>
    <a class="btn btn-outline-primary" href="/legacy">CSV/XLSX мониторинг</a>
  </div>

  {{-- верхние карточки --}}
  <div class="row g-3 mb-2">
    <div class="col-6 col-md-3 fade-in"><div class="border rounded p-3 text-center shadow-sm">
      <div class="small text-muted">Скорость МКС</div>
      <div class="fs-4">{{ isset(($iss['payload'] ?? [])['velocity']) ? number_format($iss['payload']['velocity'],0,'',' ') : '—' }}</div>
    </div></div>
    <div class="col-6 col-md-3 fade-in"><div class="border rounded p-3 text-center shadow-sm">
      <div class="small text-muted">Высота МКС</div>
      <div class="fs-4">{{ isset(($iss['payload'] ?? [])['altitude']) ? number_format($iss['payload']['altitude'],0,'',' ') : '—' }}</div>
    </div></div>
    <div class="col-12 col-md-6 fade-in"><div class="border rounded p-3 shadow-sm h-100 d-flex align-items-center justify-content-between">
      <div>
        <div class="small text-muted">Последние данные</div>
        <div class="fw-semibold">{{ $iss['fetched_at'] ?? '—' }}</div>
      </div>
      <div class="text-end">
        <div class="small text-muted">Источник</div>
        <div class="fw-semibold" style="word-break:break-all">{{ $iss['source_url'] ?? '—' }}</div>
      </div>
    </div></div>
  </div>

  <div class="row g-3">
    {{-- карта МКС и графики --}}
    <div class="col-lg-7 fade-in">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <h5 class="card-title mb-3">МКС — положение и тренды</h5>
          <div id="map" class="rounded mb-3 border" style="height:300px"></div>
          <div class="row g-2">
            <div class="col-6"><canvas id="issSpeedChart" height="110"></canvas></div>
            <div class="col-6"><canvas id="issAltChart"   height="110"></canvas></div>
          </div>
        </div>
      </div>
    </div>

    {{-- Астро-события --}}
    <div class="col-lg-5 fade-in">
      <div class="card shadow-sm h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="card-title m-0">Астрономические события</h5>
            <small class="text-muted">AstronomyAPI</small>
          </div>
          <form id="astroForm" class="row g-2 align-items-center mb-2">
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

          <div class="table-responsive">
            <table class="table table-sm align-middle">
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
            <pre id="astroRaw" class="bg-light rounded p-2 small m-0" style="white-space:pre-wrap"></pre>
          </details>
        </div>
      </div>
    </div>
  </div>

  {{-- JWST --}}
  <div class="card shadow-sm mt-3 fade-in">
    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <h5 class="card-title m-0">JWST — галерея</h5>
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

      <div class="jwst-slider">
        <button class="btn btn-light border jwst-nav jwst-prev" type="button" aria-label="Prev">‹</button>
        <div id="jwstTrack" class="jwst-track border rounded"></div>
        <button class="btn btn-light border jwst-nav jwst-next" type="button" aria-label="Next">›</button>
      </div>
      <div id="jwstInfo" class="small text-muted mt-2"></div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', async function () {
  // карта + графики ISS
  if (typeof L !== 'undefined' && typeof Chart !== 'undefined') {
    const last = @json(($iss['payload'] ?? []));
    let lat0 = Number(last.latitude || 0), lon0 = Number(last.longitude || 0);
    const map = L.map('map', { attributionControl:false }).setView([lat0||0, lon0||0], lat0?3:2);
    L.tileLayer('https://{s}.tile.openstreetmap.de/{z}/{x}/{y}.png', { noWrap:true }).addTo(map);
    const trail  = L.polyline([], {weight:3}).addTo(map);
    const marker = L.marker([lat0||0, lon0||0]).addTo(map).bindPopup('МКС');

    const speedChart = new Chart(document.getElementById('issSpeedChart'), {
      type: 'line', data: { labels: [], datasets: [{ label: 'Скорость', data: [], tension:.3 }] },
      options: { responsive: true, scales: { x: { display: false } } }
    });
    const altChart = new Chart(document.getElementById('issAltChart'), {
      type: 'line', data: { labels: [], datasets: [{ label: 'Высота', data: [], tension:.3 }] },
      options: { responsive: true, scales: { x: { display: false } } }
    });

    async function loadTrend() {
      try {
        const r = await fetch('/api/iss/trend?limit=240');
        const js = await r.json();
        const pts = Array.isArray(js.points) ? js.points.filter(p => p.lat && p.lon).map(p => [p.lat, p.lon]) : [];
        if (pts.length) {
          trail.setLatLngs(pts);
          marker.setLatLng(pts[pts.length-1]);
        }
        const labels = (js.points||[]).map(p => new Date(p.at).toLocaleTimeString());
        speedChart.data.labels = labels;
        speedChart.data.datasets[0].data = (js.points||[]).map(p => p.velocity);
        speedChart.update();
        altChart.data.labels = labels;
        altChart.data.datasets[0].data = (js.points||[]).map(p => p.altitude);
        altChart.update();
      } catch(e) {}
    }
    loadTrend();
    setInterval(loadTrend, 15000);
  }

  // JWST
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

  document.querySelector('.jwst-prev').addEventListener('click', ()=> track.scrollBy({left:-600, behavior:'smooth'}));
  document.querySelector('.jwst-next').addEventListener('click', ()=> track.scrollBy({left: 600, behavior:'smooth'}));
  loadFeed({source:'jpg', perPage:24});

  // Astro
  const astroForm = document.getElementById('astroForm');
  const astroBody = document.getElementById('astroBody');
  const astroRaw  = document.getElementById('astroRaw');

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
  async function loadAstro(q){
    astroBody.innerHTML = '<tr><td colspan="5" class="text-muted">Загрузка…</td></tr>';
    const url = '/api/astro/events?' + new URLSearchParams(q).toString();
    try{
      const r  = await fetch(url);
      const js = await r.json();
      astroRaw.textContent = JSON.stringify(js, null, 2);
      const rows = collect(js);
      if (!rows.length) {
        astroBody.innerHTML = '<tr><td colspan="5" class="text-muted">события не найдены</td></tr>';
        return;
      }
      astroBody.innerHTML = rows.slice(0,200).map((r,i)=>`
        <tr>
          <td>${i+1}</td>
          <td>${r.name || '—'}</td>
          <td>${r.type || '—'}</td>
          <td><code>${r.when || '—'}</code></td>
          <td>${r.extra || ''}</td>
        </tr>
      `).join('');
    }catch(e){
      astroBody.innerHTML = '<tr><td colspan="5" class="text-danger">ошибка загрузки</td></tr>';
    }
  }
  astroForm.addEventListener('submit', ev=>{
    ev.preventDefault();
    const q = Object.fromEntries(new FormData(astroForm).entries());
    loadAstro(q);
  });
  loadAstro({lat: astroForm.lat.value, lon: astroForm.lon.value, days: astroForm.days.value});
});
</script>
@endsection
