@extends('layouts.app')

@section('content')
<div class="container py-3">
  <h3 class="mb-3">NASA OSDR</h3>
  <div class="small text-muted mb-2">Источник {{ $src }}</div>

  <form class="row g-2 align-items-end mb-3" method="get" action="/osdr">
    <div class="col-md-4">
      <label class="form-label small text-muted">Поиск по title/dataset</label>
      <input type="text" name="q" class="form-control form-control-sm" value="{{ $filters['q'] ?? '' }}" placeholder="keyword">
    </div>
    <div class="col-md-2">
      <label class="form-label small text-muted">Лимит</label>
      <input type="number" min="1" max="200" name="limit" class="form-control form-control-sm" value="{{ $filters['limit'] ?? 20 }}">
    </div>
    <div class="col-md-3">
      <label class="form-label small text-muted">Сортировка</label>
      <div class="d-flex gap-2">
        <select name="sort" class="form-select form-select-sm">
          @foreach(['inserted_at'=>'inserted_at','updated_at'=>'updated_at','title'=>'title','dataset_id'=>'dataset_id'] as $k=>$v)
            <option value="{{ $k }}" @if(($filters['sort'] ?? '') === $k) selected @endif>{{ $v }}</option>
          @endforeach
        </select>
        <select name="dir" class="form-select form-select-sm" style="max-width:100px">
          <option value="desc" @if(($filters['dir'] ?? '') === 'desc') selected @endif>desc</option>
          <option value="asc"  @if(($filters['dir'] ?? '') === 'asc')  selected @endif>asc</option>
        </select>
      </div>
    </div>
    <div class="col-md-3">
      <button class="btn btn-primary btn-sm w-100" type="submit">Применить фильтры</button>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-sm table-striped align-middle">
      <thead>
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
        <tr>
          <td>{{ $row['id'] }}</td>
          <td>{{ $row['dataset_id'] ?? '—' }}</td>
          <td style="max-width:420px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
            {{ $row['title'] ?? '—' }}
          </td>
          <td>
            @if(!empty($row['rest_url']))
              <a href="{{ $row['rest_url'] }}" target="_blank" rel="noopener">открыть</a>
            @else — @endif
          </td>
          <td>{{ $row['updated_at'] ?? '—' }}</td>
          <td>{{ $row['inserted_at'] ?? '—' }}</td>
          <td>
            <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="collapse" data-bs-target="#raw-{{ $row['id'] }}-{{ md5($row['dataset_id'] ?? (string)$row['id']) }}">JSON</button>
          </td>
        </tr>
        <tr class="collapse" id="raw-{{ $row['id'] }}-{{ md5($row['dataset_id'] ?? (string)$row['id']) }}">
          <td colspan="7">
            <pre class="mb-0" style="max-height:260px;overflow:auto">{{ json_encode($row['raw'] ?? [], JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE) }}</pre>
          </td>
        </tr>
      @empty
        <tr><td colspan="7" class="text-center text-muted">нет данных</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
