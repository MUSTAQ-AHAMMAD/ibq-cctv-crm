@extends('layouts.app')
@section('crumb', t('المخالفات', 'Violations'))
@section('content')
@php
  $titles = ['review' => t('المراجعة', 'Review queue'), 'response' => t('إفادة الفرع', 'Branch response'), 'approval' => t('اعتماد الإغلاق', 'Closure approval')];
  $tabs = ['' => t('الكل', 'All')] + \App\Support\Workflow::statuses()->map->label->all();
  $keep = array_filter(['q' => request('q'), 'company' => request('company'), 'type' => request('type')]);
@endphp
<div class="ph"><div><h1>{{ $titles[$queue] ?? t('المخالفات', 'Violations') }}</h1><p>{{ t('ضمن نطاق صلاحياتك', 'Within your scope') }}</p></div>
  @if(auth()->user()->hasRole('monitor','admin'))<a class="btn" href="{{ route('violations.create') }}">{{ icon('plus', 16) }} {{ t('رصد جديد', 'New observation') }}</a>@endif</div>
@unless($queue)<div class="pills">@foreach($tabs as $s => $label)<a href="{{ route('violations.index', array_filter(['status' => $s] + $keep)) }}" class="{{ (string) $status === (string) $s ? 'on' : '' }}">{{ $label }} <em>{{ $s === '' ? $counts->sum() : ($counts[$s] ?? 0) }}</em></a>@endforeach</div>@endunless
<form class="row" method="get" style="margin-bottom:16px">
  @if($queue)<input type="hidden" name="queue" value="{{ $queue }}">@elseif($status)<input type="hidden" name="status" value="{{ $status }}">@endif
  <div style="flex:1;min-width:220px;max-width:360px"><input name="q" value="{{ request('q') }}" placeholder="{{ t('بحث بالرقم أو الفرع…', 'Search ref or branch…') }}"></div>
  <details class="flt"><summary class="btn s">{{ icon('filt', 16) }} {{ t('تصفية', 'Filters') }}</summary>
    <div class="card pad"><label>{{ t('الشركة', 'Company') }}</label><select name="company" onchange="this.form.submit()"><option value="">{{ t('كل الشركات', 'All companies') }}</option>@foreach($companies as $c)<option value="{{ $c->id }}" @selected(request('company') == $c->id)>{{ $c->name }}</option>@endforeach</select>
    <label style="margin-top:10px">{{ t('النوع', 'Type') }}</label><select name="type" onchange="this.form.submit()"><option value="">{{ t('كل الأنواع', 'All types') }}</option>@foreach($types as $tp)<option value="{{ $tp->id }}" @selected(request('type') == $tp->id)>{{ $tp->name }}</option>@endforeach</select></div></details>
</form>
@include('violations._table', ['violations' => $violations])
{{ $violations->links('partials.pager') }}
@endsection
