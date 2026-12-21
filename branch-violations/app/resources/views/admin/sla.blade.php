@extends('layouts.app')
@section('crumb', t('SLA والتصعيد', 'SLA & escalation'))
@section('content')
@php
  $stages = ['review' => t('المراجعة', 'Review'), 'response' => t('إفادة الفرع', 'Branch response'), 'approval' => t('الاعتماد', 'Approval')];
  $tg = ['owner' => t('المسؤول عن المرحلة', 'Stage owner'), 'manager' => t('المدير', 'Manager'), 'admin' => t('الإدارة العامة', 'General management')];
@endphp
<div class="ph"><div><h1>{{ t('قواعد SLA والتصعيد', 'SLA & escalation rules') }}</h1><p>{{ t('مواعيد كل مرحلة وما يحدث عند التأخر', 'Deadlines per stage and what happens when late') }}</p></div></div>
@if($errors->any())<div class="note" style="margin-bottom:18px">{{ icon('warn', 16) }}<span>{{ $errors->first() }}</span></div>@endif
<details class="card fold" open><summary><span class="vb"><b>{{ t('المواعيد حسب النوع', 'Deadlines by type') }}</b></span></summary>
  <form method="post" action="{{ route('admin.sla.rules') }}" class="card" style="margin-bottom:18px">@csrf @method('PUT')
    <p class="hint">{{ t('بأيام العمل', 'Business days') }}</p>
    <table><thead><tr><th>{{ t('النوع', 'Type') }}</th>@foreach($stages as $label)<th style="width:130px">{{ $label }}</th>@endforeach</tr></thead><tbody>
    @foreach($types as $tp)<tr><td><b>{{ $tp->name }}</b></td>@foreach($stages as $s => $label)<td><input type="number" min="1" max="60" name="rules[{{ $tp->id }}][{{ $s }}]" value="{{ $rules[$tp->id][$s]->business_days ?? 3 }}" style="width:90px"></td>@endforeach</tr>@endforeach
    </tbody></table>
    <div class="pad"><div class="note g" style="margin-bottom:14px">{{ icon('globe', 16) }}<span>{{ t('تُحسب المواعيد بتوقيت الفرع وبعطلته الأسبوعية والعطل الرسمية أدناه.', 'Clocks follow each branch’s time zone, weekend and the holidays below.') }}</span></div><button class="btn">{{ t('حفظ المواعيد', 'Save deadlines') }}</button></div>
  </form>
</details>
<details class="card fold"><summary><span class="vb"><b>{{ t('سلّم التصعيد', 'Escalation ladder') }}</b></span></summary>
  <form method="post" action="{{ route('admin.sla.steps') }}" class="card" style="margin-bottom:18px">@csrf @method('PUT')
    <p class="hint">{{ t('% من مدة المرحلة', '% of stage time') }}</p>
    <div class="pad">@foreach($steps as $s)
      <div style="border-bottom:1px solid var(--bd);padding-bottom:14px;margin-bottom:14px"><div class="row" style="margin-bottom:8px"><div style="width:100px"><input type="number" min="1" max="500" name="steps[{{ $s->id }}][threshold_percent]" value="{{ $s->threshold_percent }}"></div><b>%</b><span class="mu" style="flex:1">{{ $s->label }}</span>
        <button class="linkbtn" style="color:#b91c1c" form="del{{ $s->id }}" title="{{ t('حذف', 'Remove') }}">{{ icon('x', 16) }}</button></div>
        <div class="chips">@foreach($tg as $k => $label)<label class="chip {{ in_array($k, $s->targets) ? 'on' : '' }}" style="margin:0;cursor:pointer"><input type="checkbox" name="steps[{{ $s->id }}][targets][]" value="{{ $k }}" @checked(in_array($k, $s->targets)) style="width:14px;height:14px"> {{ $label }}</label>@endforeach</div>
        <label style="margin:10px 0 0;display:flex;gap:8px;align-items:center;font-weight:500"><input type="checkbox" name="steps[{{ $s->id }}][triggers_penalty]" value="1" @checked($s->triggers_penalty) style="width:14px;height:14px"> {{ t('تُحتسب كمخالفة SLA وتضيف نقاطًا', 'Counts as SLA breach (awards penalty points)') }}</label></div>
    @endforeach<button class="btn">{{ t('حفظ السلّم', 'Save ladder') }}</button></div>
  </form>
  @foreach($steps as $s)<form id="del{{ $s->id }}" method="post" action="{{ route('admin.sla.steps.destroy', $s) }}">@csrf @method('DELETE')</form>@endforeach

  <form method="post" action="{{ route('admin.sla.steps.store') }}" class="card pad">@csrf<h3 style="margin:0 0 12px">{{ t('إضافة خطوة', 'Add step') }}</h3>
    <div class="fg" style="margin-bottom:12px"><div><label>%</label><input type="number" name="threshold_percent" min="1" max="500" required></div><div><label>{{ t('العنوان (عربي)', 'Label (AR)') }}</label><input name="label_ar" required></div><div><label>{{ t('العنوان (EN)', 'Label (EN)') }}</label><input name="label_en" required></div></div>
    <div class="chips" style="margin-bottom:12px">@foreach($tg as $k => $label)<label class="chip" style="margin:0"><input type="checkbox" name="targets[]" value="{{ $k }}" style="width:14px;height:14px"> {{ $label }}</label>@endforeach</div><label style="display:flex;gap:8px;align-items:center;font-weight:500;margin-bottom:12px"><input type="checkbox" name="triggers_penalty" value="1" style="width:14px;height:14px"> {{ t('تُحتسب كمخالفة SLA', 'Counts as SLA breach') }}</label><button class="btn s">{{ icon('plus', 16) }} {{ t('إضافة', 'Add') }}</button></form>
</details>
<details class="card fold"><summary><span class="vb"><b>{{ t('العطل الرسمية', 'Public holidays') }}</b></span></summary>
  <div class="card">
    <table><tbody>@forelse($holidays as $h)<tr><td class="mono">{{ $h->date->format('Y-m-d') }}</td><td>{{ $h->name }}</td><td>{{ $h->country ?? t('كل الدول', 'All countries') }}</td>
      <td><form method="post" action="{{ route('admin.sla.holidays.destroy', $h) }}">@csrf @method('DELETE')<button class="linkbtn" style="color:#b91c1c">{{ icon('x', 16) }}</button></form></td></tr>@empty<tr><td><div class="empty">—</div></td></tr>@endforelse</tbody></table>
    <form method="post" action="{{ route('admin.sla.holidays.store') }}" class="pad row" style="border-top:1px solid var(--bd)">@csrf
      <div style="width:160px"><input type="date" name="date" required></div><div style="width:90px"><input name="country" maxlength="2" placeholder="SA"></div><div style="flex:1"><input name="name" placeholder="{{ t('الاسم', 'Name') }}" required></div><button class="btn s">{{ icon('plus', 16) }}</button></form>
  </div>
</details>
@endsection
