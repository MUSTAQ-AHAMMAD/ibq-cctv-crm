@extends('layouts.app')
@section('crumb', $groupName)
@section('content')
<div class="row mu" style="margin-bottom:12px"><a href="{{ route('triage.index', ['by' => $by, 'days' => $days]) }}">{{ t('فرز الرصد الآلي', 'CCTV triage') }}</a><span class="flip">{{ icon('chev', 14) }}</span><b style="color:var(--ink)">{{ $groupName }}</b></div>
<div class="ph"><div><h1>{{ $groupName }}</h1><p>{{ $by === 'branch' ? t('فرع', 'Branch') : t('نوع', 'Type') }} · {{ t('آخر', 'last') }} {{ $days }} {{ t('يومًا', 'days') }}</p></div>
  <form method="get" class="row"><div style="width:240px"><input name="q" value="{{ request('q') }}" placeholder="{{ t('بحث في هذه المجموعة…', 'Search in this group…') }}"></div><div style="width:120px"><select name="days" onchange="this.form.submit()">@foreach([7, 30, 90] as $n)<option value="{{ $n }}" @selected($days === $n)>{{ $n }} {{ t('يومًا', 'days') }}</option>@endforeach</select></div></form></div>
<div class="kb">
@foreach($columns as $c)
@php $col = $cards[$c['key']]; @endphp
<div class="col {{ $col['total'] ? '' : 'empty' }}"><h4><i style="background:{{ $c['color'] }}"></i>{{ $c['label'] }}<em>{{ $col['total'] }}</em></h4>
  @foreach($col['items'] as $d)
  <a class="kc" href="{{ route('triage.show', ['detection' => $d, 'by' => $by]) }}">
    <div class="age">{{ $d->detected_at->diffForHumans() }}</div>
    @if($m = $d->media->first())<div class="im" style="background-image:url('{{ route('triage.media', $m) }}')"></div>@endif
    <div class="kb-b"><b>{{ $d->title }}</b><div class="mu">{{ $d->branch->label }}@if($d->camera) · {{ $d->camera }}@endif</div>
      <div class="row" style="justify-content:space-between;margin-top:6px"><span class="mono mu">#{{ $d->external_id }}</span>@if($d->violation)<span class="tag bl mono">{{ $d->violation->ref }}</span>@elseif($d->media_count)<span class="mu">{{ icon('cam', 13) }} {{ $d->media_count }}</span>@endif</div></div></a>
  @endforeach
  @if($col['total'] > $perColumn)<div class="mu" style="text-align:center;font-size:12px">{{ t('يظهر أحدث', 'Showing newest') }} {{ $perColumn }} {{ t('من', 'of') }} {{ $col['total'] }}</div>@endif
</div>
@endforeach
</div>
@endsection
