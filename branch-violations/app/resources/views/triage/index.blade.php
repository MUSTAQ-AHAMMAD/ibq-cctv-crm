@extends('layouts.app')
@section('crumb', t('فرز الرصد الآلي', 'CCTV triage'))
@section('content')
@php $mk = fn ($extra = []) => route('triage.index', array_filter(['by' => $by, 'days' => $days, 'sort' => $sort, 'q' => request('q')], fn ($v) => $v !== null && $v !== '') + $extra); @endphp
<div class="ph"><div><h1>{{ t('فرز الرصد الآلي', 'CCTV triage') }}</h1><p>{{ t('اختر مجموعة لفتح لوحتها · آخر', 'Pick a group to open its board · last') }} {{ $days }} {{ t('يومًا', 'days') }}</p></div>
  <div class="tabs" style="border:0;margin:0"><a class="{{ $by === 'type' ? 'on' : '' }}" href="{{ route('triage.index', ['by' => 'type', 'days' => $days]) }}">{{ t('حسب النوع', 'By type') }}</a><a class="{{ $by === 'branch' ? 'on' : '' }}" href="{{ route('triage.index', ['by' => 'branch', 'days' => $days]) }}">{{ t('حسب الفرع', 'By branch') }}</a></div></div>
<form method="get" class="row" style="margin-bottom:16px"><input type="hidden" name="by" value="{{ $by }}">
  <div style="width:260px"><input name="q" value="{{ request('q') }}" placeholder="{{ $by === 'branch' ? t('بحث في الفروع…', 'Search branches…') : t('بحث في الأنواع…', 'Search types…') }}"></div>
  <div style="width:130px"><select name="days" onchange="this.form.submit()">@foreach([7, 30, 90] as $n)<option value="{{ $n }}" @selected($days === $n)>{{ $n }} {{ t('يومًا', 'days') }}</option>@endforeach</select></div>
  <div style="width:170px"><select name="sort" onchange="this.form.submit()">@foreach(['' => t('الأقدم أولًا', 'Oldest first'), 'open' => t('الأكثر', 'Most open'), 'newest' => t('الأحدث', 'Newest'), 'name' => t('الاسم', 'Name')] as $k => $l)<option value="{{ $k }}" @selected((string) $sort === (string) $k)>{{ $l }}</option>@endforeach</select></div>
  <button class="btn s">{{ icon('search', 16) }}</button><span class="mu">{{ $groups->count() }} · {{ $totalOpen }} {{ t('بانتظار الفرز', 'awaiting triage') }}</span></form>
<div class="tg">
@forelse($groups as $g)
<a class="gc" href="{{ route('triage.board', ['by' => $by, 'id' => $g->gid, 'days' => $days]) }}">
  <div class="th">@foreach($g->thumbs as $m)<div style="background-image:url('{{ route('triage.media', $m) }}')"></div>@endforeach @for($i = $g->thumbs->count(); $i < 3; $i++)<div></div>@endfor</div>
  <div class="gb"><b style="font-size:15px">{{ $g->name }}</b>
    <div class="row" style="margin-top:8px;justify-content:space-between"><span><b>{{ $g->open }}</b> <span class="mu">{{ t('بانتظار الفرز', 'to triage') }}</span></span><span class="tag hi">{{ t('الأقدم', 'Oldest') }} {{ \Carbon\Carbon::parse($g->oldest)->diffForHumans(null, true, true) }}</span></div></div></a>
@empty<div class="card pad mu" style="grid-column:1/-1">{{ t('لا توجد رصدات بانتظار الفرز.', 'Nothing is waiting for triage.') }}</div>@endforelse
</div>
@endsection
