@extends('layouts.app')
@section('crumb', t('خريطة الفروع', 'Branch map'))
@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<div class="ph"><div><h1>{{ t('خريطة الفروع', 'Branch map') }}</h1><p>{{ t('حجم الدائرة ولونها = عدد المخالفات في الفترة. اضغط على فرع لعرض سجله.', 'Circle size and colour = violations in the period. Click a branch for its timeline.') }}</p></div>
  <div class="row">@foreach([7, 30, 90] as $d)<a class="btn {{ $days === $d ? '' : 's' }}" href="{{ route('map', ['days' => $d]) }}">{{ $d }} {{ t('يوم', 'd') }}</a>@endforeach</div></div>
<div class="card" style="margin-bottom:18px"><div id="map" style="height:440px;border-radius:12px"></div></div>
<div class="card"><div class="ch"><h3>{{ t('الفروع', 'Branches') }}</h3><small>{{ t('آخر', 'Last') }} {{ $days }} {{ t('يوم', 'days') }}</small></div>
<table><thead><tr><th>{{ t('الفرع', 'Branch') }}</th><th>{{ t('المخالفات', 'Violations') }}</th><th>{{ t('المفتوحة', 'Open') }}</th>@if(auth()->user()->hasRole('monitor', 'reviewer', 'manager', 'admin'))<th>{{ t('بانتظار الفرز', 'Awaiting triage') }}</th>@endif</tr></thead><tbody>
@foreach($branches->sortByDesc('n') as $b)<tr><td><a style="color:var(--g);font-weight:600" href="{{ route('branches.show', $b->id) }}">{{ $b->label }}</a><div class="mu" style="font-size:12.5px">{{ $b->company->name }}@if(! $b->lat) · {{ t('بلا إحداثيات', 'no coordinates') }}@endif</div></td><td><b>{{ $b->n }}</b></td><td>{{ $b->open }}</td>@if(auth()->user()->hasRole('monitor', 'reviewer', 'manager', 'admin'))<td>{{ $b->triage }}</td>@endif</tr>@endforeach
</tbody></table></div>
@php $pins = $branches->filter(fn ($b) => $b->lat && $b->lng)->map(fn ($b) => ['id' => $b->id, 'lat' => (float) $b->lat, 'lng' => (float) $b->lng, 'name' => $b->label, 'n' => $b->n, 'open' => $b->open, 'url' => route('branches.show', $b->id)])->values(); @endphp
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(()=>{if(!window.L){document.getElementById('map').innerHTML='<div class="empty">{{ t('تعذر تحميل الخريطة — الجدول أدناه متاح', 'Map could not load — use the table below') }}</div>';return}
const B=@json($pins),MAX={{ $max }};
const m=L.map('map');L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18,attribution:'© OpenStreetMap'}).addTo(m);
const col=n=>n===0?'#16a34a':n/MAX>.66?'#dc2626':n/MAX>.33?'#f59e0b':'#eab308';
const g=B.map(b=>L.circleMarker([b.lat,b.lng],{radius:10+22*b.n/MAX,color:col(b.n),fillColor:col(b.n),fillOpacity:.55,weight:2}).addTo(m).bindPopup(`<b>${b.name.replace(/</g,'&lt;')}</b><br>${b.n} / {{ t('مفتوحة', 'open') }} ${b.open}<br><a href="${b.url}">{{ t('السجل', 'Timeline') }}</a>`));
B.length?m.fitBounds(L.featureGroup(g).getBounds().pad(.3)):m.setView([24.7,46.7],5);})();
</script>
@endsection
