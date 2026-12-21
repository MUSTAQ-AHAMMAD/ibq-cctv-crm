@extends('layouts.app')
@section('crumb', t('خريطة الفروع', 'Branch map'))
@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@php $triage = auth()->user()->hasRole('monitor', 'reviewer', 'manager', 'admin'); @endphp
<div class="ph"><div><h1>{{ t('خريطة الفروع', 'Branch map') }}</h1><p>{{ t('الدائرة الأكبر تعني مخالفات أكثر. اضغط على فرع لعرض سجله.', 'A bigger circle means more violations. Click a branch for its timeline.') }}</p></div></div>
<div class="pills">@foreach([7, 30, 90] as $d)<a class="{{ $days === $d ? 'on' : '' }}" href="{{ route('map', ['days' => $d]) }}">{{ $d }} {{ t('يوم', 'days') }}</a>@endforeach</div>
<div class="card soft mapc"><div id="map"></div></div>
<div class="vl">
@foreach($branches->sortByDesc('n') as $b)
  <a class="vr" href="{{ route('branches.show', $b->id) }}">@include('partials.bt', ['c' => $b->company])
    <span class="vb"><b>{{ $b->label }}</b><small>{{ $b->company->name }}@if(! $b->lat) · {{ t('بلا إحداثيات', 'no coordinates') }}@endif</small></span>
    <span class="num"><b>{{ $b->n }}</b><small>{{ t('مخالفات', 'violations') }}</small></span>
    <span class="num"><b>{{ $b->open }}</b><small>{{ t('مفتوحة', 'open') }}</small></span>
    @if($triage)<span class="num"><b>{{ $b->triage }}</b><small>{{ t('للفرز', 'to triage') }}</small></span>@endif
  </a>
@endforeach
</div>
@php $pins = $branches->filter(fn ($b) => $b->lat && $b->lng)->map(fn ($b) => ['id' => $b->id, 'lat' => (float) $b->lat, 'lng' => (float) $b->lng, 'name' => $b->label, 'n' => $b->n, 'open' => $b->open, 'url' => route('branches.show', $b->id)])->values(); @endphp
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(()=>{if(!window.L){document.getElementById('map').innerHTML='<div class="empty">{{ t('تعذر تحميل الخريطة — القائمة أدناه متاحة', 'Map could not load — use the list below') }}</div>';return}
const B=@json($pins),MAX={{ $max }};
const m=L.map('map');L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:18,attribution:'© OpenStreetMap'}).addTo(m);
const col=n=>n===0?'#16a34a':n/MAX>.66?'#dc2626':n/MAX>.33?'#f59e0b':'#eab308';
const g=B.map(b=>L.circleMarker([b.lat,b.lng],{radius:10+22*b.n/MAX,color:col(b.n),fillColor:col(b.n),fillOpacity:.55,weight:2}).addTo(m).bindPopup(`<b>${b.name.replace(/</g,'&lt;')}</b><br>${b.n} / {{ t('مفتوحة', 'open') }} ${b.open}<br><a href="${b.url}">{{ t('السجل', 'Timeline') }}</a>`));
B.length?m.fitBounds(L.featureGroup(g).getBounds().pad(.3)):m.setView([24.7,46.7],5);})();
</script>
@endsection
