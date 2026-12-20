@extends('layouts.app')
@section('crumb', t('المخالفات', 'Violations'))
@section('content')
@php
  $titles = ['review' => t('المراجعة', 'Review queue'), 'response' => t('إفادة الفرع', 'Branch response'), 'approval' => t('اعتماد الإغلاق', 'Closure approval')];
  $tabs = ['' => t('الكل', 'All')] + \App\Support\Workflow::statuses()->map->label->all();
@endphp
<div class="ph"><div><h1>{{ $titles[$queue] ?? t('المخالفات', 'Violations') }}</h1><p>{{ t('ضمن نطاق صلاحياتك', 'Within your scope') }}</p></div>
  <div class="row">@if(auth()->user()->hasRole('monitor','admin'))<a class="btn" href="{{ route('violations.create') }}">{{ icon('plus', 16) }} {{ t('رصد جديد', 'New observation') }}</a>@endif</div></div>
<div class="card">
  <div class="pad" style="padding-bottom:14px"><form class="row" method="get">
    @if($queue)<input type="hidden" name="queue" value="{{ $queue }}">@endif
    <div style="width:240px"><input name="q" value="{{ request('q') }}" placeholder="{{ t('بحث بالرقم أو الفرع…', 'Search ref or branch…') }}"></div>
    <div style="width:170px"><select name="company" onchange="this.form.submit()"><option value="">{{ t('كل الشركات', 'All companies') }}</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(request('company') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
    <div style="width:190px"><select name="type" onchange="this.form.submit()"><option value="">{{ t('كل الأنواع', 'All types') }}</option>@foreach($types as $tp)<option value="{{ $tp->id }}" @selected(request('type') == $tp->id)>{{ $tp->name }}</option>@endforeach</select></div>
    <button class="btn s">{{ icon('search', 16) }} {{ t('بحث', 'Search') }}</button>
  </form></div>
  @unless($queue)
  <div class="tabs">@foreach($tabs as $s => $label)<a href="{{ route('violations.index', array_filter(['status' => $s, 'q' => request('q')])) }}" class="{{ (string) $status === (string) $s ? 'on' : '' }}">{{ $label }}<em>{{ $s === '' ? $counts->sum() : ($counts[$s] ?? 0) }}</em></a>@endforeach</div>
  @endunless
  @include('violations._table', ['violations' => $violations])
  {{ $violations->links('partials.pager') }}
</div>
@endsection
