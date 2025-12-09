@extends('layouts.app')

@section('content')
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div>
      <h3 class="mb-1">Legacy CSV / XLSX</h3>
      <div class="text-muted small">Генерация CSV/XLSX из Pascal-утилиты + просмотр в таблице</div>
    </div>
    <span class="badge text-bg-secondary">данные из telemetry_legacy</span>
  </div>

  <form id="legacyForm" class="row g-2 align-items-end mb-3">
    <div class="col-md-3">
      <label class="form-label small text-muted">С даты</label>
      <input type="date" name="from" class="form-control form-control-sm" value="{{ $filters['from'] ?? '' }}">
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted">По дату</label>
      <input type="date" name="to" class="form-control form-control-sm" value="{{ $filters['to'] ?? '' }}">
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted">Поиск по файлу</label>
      <input type="text" name="q" class="form-control form-control-sm" value="{{ $filters['q'] ?? '' }}" placeholder="telemetry_2025...">
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted">Сортировка</label>
      <div class="d-flex gap-2">
        <select name="sort" class="form-select form-select-sm">
          @foreach(['recorded_at','voltage','temp','is_nominal','source_file'] as $s)
            <option value="{{ $s }}" @if(($filters['sort'] ?? '')===$s) selected @endif>{{ $s }}</option>
          @endforeach
        </select>
        <select name="dir" class="form-select form-select-sm" style="max-width:100px">
          <option value="desc" @if(($filters['dir'] ?? '')==='desc') selected @endif>desc</option>
          <option value="asc"  @if(($filters['dir'] ?? '')==='asc')  selected @endif>asc</option>
        </select>
      </div>
    </div>
    <div class="col-md-12">
      <button class="btn btn-primary btn-sm" type="submit">Применить фильтры</button>
      <span class="text-muted small ms-2">Данные обновляются каждые ~{{ env('PAS_LEGACY_PERIOD', 300) }} сек</span>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-sm table-hover align-middle">
      <thead>
        <tr>
          <th>#</th>
          <th>recorded_at</th>
          <th>is_nominal</th>
          <th>voltage</th>
          <th>temp</th>
          <th>source_file</th>
        </tr>
      </thead>
      <tbody id="legacyBody">
        @forelse($items as $row)
          <tr>
            <td>{{ $loop->iteration }}</td>
            <td><code>{{ $row['recorded_at'] }}</code></td>
            <td>
              @if($row['is_nominal'])
                <span class="badge text-bg-success">ИСТИНА</span>
              @else
                <span class="badge text-bg-danger">ЛОЖЬ</span>
              @endif
            </td>
            <td>{{ number_format($row['voltage'], 2) }}</td>
            <td>{{ number_format($row['temp'], 2) }}</td>
            <td>{{ $row['source_file'] }}</td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted">Нет данных</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('legacyForm');
  const body = document.getElementById('legacyBody');

  async function load(q){
    body.innerHTML = '<tr><td colspan="6" class="text-muted">Загрузка…</td></tr>';
    const url = '/api/legacy?' + new URLSearchParams(q).toString();
    try{
      const r = await fetch(url);
      const js = await r.json();
      const items = js.items || [];
      if (!items.length) {
        body.innerHTML = '<tr><td colspan="6" class="text-muted">Нет данных</td></tr>';
        return;
      }
      body.innerHTML = items.map((row, idx) => `
        <tr class="fade-in">
          <td>${idx+1}</td>
          <td><code>${row.recorded_at}</code></td>
          <td>${row.is_nominal ? '<span class="badge text-bg-success">ИСТИНА</span>' : '<span class="badge text-bg-danger">ЛОЖЬ</span>'}</td>
          <td>${Number(row.voltage).toFixed(2)}</td>
          <td>${Number(row.temp).toFixed(2)}</td>
          <td>${row.source_file}</td>
        </tr>
      `).join('');
    } catch(e){
      body.innerHTML = '<tr><td colspan="6" class="text-danger">Ошибка загрузки</td></tr>';
    }
  }

  form.addEventListener('submit', ev => {
    ev.preventDefault();
    load(Object.fromEntries(new FormData(form).entries()));
  });

  // загрузка по умолчанию
  load(Object.fromEntries(new FormData(form).entries()));
});
</script>
@endsection

