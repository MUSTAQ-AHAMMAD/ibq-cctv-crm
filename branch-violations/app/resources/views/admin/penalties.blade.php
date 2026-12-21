@extends('layouts.app')
@section('crumb', t('قواعد الغرامات', 'Penalty rules'))
@section('content')
@php $sev = ['' => t('أي خطورة', 'Any severity'), 'high' => t('عالية', 'High'), 'medium' => t('متوسطة', 'Medium'), 'low' => t('منخفضة', 'Low')]; @endphp
<div class="ph"><div><h1>{{ t('قواعد الغرامات والنقاط', 'Penalty & points rules') }}</h1><p>{{ t('ما يترتب على المخالفة والتكرار', 'Consequences of a violation and of repeats') }}</p></div></div>
@if($errors->any())<div class="note" style="margin-bottom:18px">{{ icon('warn', 16) }}<span>{{ $errors->first() }}</span></div>@endif
<details class="card fold" open><summary><span class="vb"><b>{{ t('قواعد مخصصة', 'Custom rules') }}</b></span></summary>
<div class="card" style="margin-bottom:18px">
@forelse($rules as $r)
<div class="row" style="padding:14px 20px;border-top:1px solid var(--bd);gap:14px">
  <form method="post" action="{{ route('admin.penalties.rules.toggle', $r) }}">@csrf<button class="linkbtn" title="{{ t('تفعيل/إيقاف', 'Toggle') }}"><div class="sw {{ $r->active ? 'on' : '' }}"></div></button></form>
  <div style="width:190px"><b>{{ $r->name }}</b></div>
  <div class="row" style="flex:1;gap:8px"><span class="tag">{{ t('إذا', 'IF') }}</span><span class="tag bl">{{ $r->event === 'issued' ? t('أُصدرت مخالفة', 'violation issued') : t('تجاوز SLA', 'SLA breached') }}</span>
    @if($r->type)<span class="tag bl">{{ $r->type->name }}</span>@endif @if($r->severity)<span class="tag bl">{{ $sev[$r->severity] }}</span>@endif
    @if($r->min_repeats)<span class="tag bl">{{ t('التكرار ≥', 'repeats ≥') }} {{ $r->min_repeats }} / {{ $r->window_days }}{{ t('ي', 'd') }}</span>@endif
    <span class="tag lo">{{ t('إذن', 'THEN') }}</span><span class="tag hi">{{ $r->points > 0 ? '+' : '' }}{{ $r->points }} {{ t('نقاط', 'pts') }}</span>@if($r->notify_manager)<span class="tag md">{{ t('إشعار المدير', 'notify manager') }}</span>@endif</div>
  <form method="post" action="{{ route('admin.penalties.rules.destroy', $r) }}">@csrf @method('DELETE')<button class="linkbtn" style="color:#b91c1c">{{ icon('x', 16) }}</button></form>
</div>
@empty<div class="empty">—</div>@endforelse
<form method="post" action="{{ route('admin.penalties.rules.store') }}" class="pad" style="border-top:1px solid var(--bd)">@csrf<h3 style="margin:0 0 12px">{{ t('إضافة قاعدة', 'Add rule') }}</h3>
  <div class="fg" style="margin-bottom:12px">
    <div><label>{{ t('الاسم (عربي)', 'Name (AR)') }}</label><input name="name_ar" required></div><div><label>{{ t('الاسم (EN)', 'Name (EN)') }}</label><input name="name_en" required></div>
    <div><label>{{ t('الحدث', 'Event') }}</label><select name="event"><option value="issued">{{ t('أُصدرت مخالفة', 'Violation issued') }}</option><option value="sla_breached">{{ t('تجاوز SLA', 'SLA breached') }}</option></select></div>
    <div><label>{{ t('النوع', 'Type') }}</label><select name="violation_type_id"><option value="">{{ t('أي نوع', 'Any type') }}</option>@foreach($types as $tp)<option value="{{ $tp->id }}">{{ $tp->name }}</option>@endforeach</select></div>
    <div><label>{{ t('الخطورة', 'Severity') }}</label><select name="severity">@foreach($sev as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
    <div><label>{{ t('التكرار (≥)', 'Repeats (≥)') }}</label><input type="number" name="min_repeats" min="2" max="50"></div>
    <div><label>{{ t('خلال (أيام)', 'Within (days)') }}</label><input type="number" name="window_days" value="90" min="1" max="730" required></div>
    <div><label>{{ t('النقاط', 'Points') }}</label><input type="number" name="points" min="-100" max="100" required></div>
  </div>
  <label style="display:flex;gap:8px;align-items:center;font-weight:500;margin-bottom:12px"><input type="checkbox" name="notify_manager" value="1" style="width:14px;height:14px"> {{ t('إشعار المدير', 'Notify manager') }}</label><button class="btn s">{{ icon('plus', 16) }} {{ t('إضافة', 'Add') }}</button></form>
</div>
</details>
<details class="card fold"><summary><span class="vb"><b>{{ t('النقاط حسب النوع', 'Points by type') }}</b></span></summary>
  <form method="post" action="{{ route('admin.penalties.types') }}" class="card">@csrf @method('PUT')
    
    <table><thead><tr><th>{{ t('النوع', 'Type') }}</th><th>{{ t('النقاط', 'Points') }}</th><th>{{ t('صلاحية (أيام)', 'Valid (days)') }}</th></tr></thead><tbody>
    @foreach($types as $tp)<tr><td><b>{{ $tp->name }}</b></td><td><input type="number" name="types[{{ $tp->id }}][points]" value="{{ $tp->points }}" min="0" max="100" style="width:80px"></td><td><input type="number" name="types[{{ $tp->id }}][points_valid_days]" value="{{ $tp->points_valid_days }}" min="1" max="730" style="width:90px"></td></tr>@endforeach
    </tbody></table><div class="pad"><button class="btn">{{ t('حفظ', 'Save') }}</button></div>
  </form>
</details>
<details class="card fold"><summary><span class="vb"><b>{{ t('سلّم العقوبات', 'Sanction ladder') }}</b></span></summary>
  <form method="post" action="{{ route('admin.penalties.levels') }}" class="card" style="margin-bottom:18px">@csrf @method('PUT')
    <p class="hint">{{ t('عند بلوغ النقاط النشطة الحد الأدنى', 'When active points reach the minimum') }}</p>
    <div class="pad">@foreach($levels as $l)
      <div class="row" style="margin-bottom:10px;flex-wrap:nowrap"><div style="width:80px"><input type="number" name="levels[{{ $l->id }}][min_points]" value="{{ $l->min_points }}" min="1"></div><span class="mu">+</span>
        <input name="levels[{{ $l->id }}][label_ar]" value="{{ $l->label_ar }}"><input name="levels[{{ $l->id }}][label_en]" value="{{ $l->label_en }}" style="direction:ltr">
        <label style="margin:0;white-space:nowrap;display:flex;gap:5px;align-items:center;font-weight:500"><input type="checkbox" name="levels[{{ $l->id }}][refer_hr]" value="1" @checked($l->refer_hr) style="width:14px;height:14px">HR</label>
        <button class="linkbtn" style="color:#b91c1c" form="dl{{ $l->id }}">{{ icon('x', 16) }}</button></div>
    @endforeach<button class="btn">{{ t('حفظ السلّم', 'Save ladder') }}</button></div>
  </form>
  @foreach($levels as $l)<form id="dl{{ $l->id }}" method="post" action="{{ route('admin.penalties.levels.destroy', $l) }}">@csrf @method('DELETE')</form>@endforeach
  <form method="post" action="{{ route('admin.penalties.levels.store') }}" class="card pad">@csrf<div class="row" style="flex-wrap:nowrap"><div style="width:90px"><input type="number" name="min_points" min="1" placeholder="pts" required></div><input name="label_ar" placeholder="{{ t('الاسم (عربي)', 'Label (AR)') }}" required><input name="label_en" placeholder="{{ t('الاسم (EN)', 'Label (EN)') }}" required><label style="margin:0;display:flex;gap:5px;align-items:center;font-weight:500"><input type="checkbox" name="refer_hr" value="1" style="width:14px;height:14px">HR</label><button class="btn s">{{ icon('plus', 16) }}</button></div></form>
</details>
<details class="card fold"><summary><span class="vb"><b>{{ t('تعديل يدوي للنقاط', 'Manual points adjustment') }}</b></span></summary>
<form method="post" action="{{ route('admin.penalties.adjust') }}" class="card pad">@csrf<p class="mu" style="margin:0 0 14px">{{ t('يُسجَّل كإدخال جديد في السجل مع اسمك.', 'Recorded as a new ledger entry under your name.') }}</p>
  <div class="fg" style="margin-bottom:12px"><div><label>{{ t('الفرع', 'Branch') }}</label><select name="branch_id" required>@foreach($branches as $b)<option value="{{ $b->id }}">{{ $b->label }}</option>@endforeach</select></div>
    <div><label>{{ t('النقاط (سالب للخصم)', 'Points (negative to remove)') }}</label><input type="number" name="points" min="-100" max="100" required></div><div style="grid-column:span 2"><label>{{ t('السبب', 'Reason') }} *</label><input name="reason" maxlength="200" required></div></div>
  <button class="btn">{{ t('تسجيل التعديل', 'Record adjustment') }}</button>
  @if($manual->count())<div class="sep"></div>@foreach($manual as $m)<div class="row" style="justify-content:space-between;padding:6px 0"><span>{{ $m->branch->label }} — {{ $m->reason }}</span><b style="color:{{ $m->points < 0 ? '#15803d' : '#b91c1c' }}">{{ $m->points > 0 ? '+' : '' }}{{ $m->points }}</b></div>@endforeach @endif
</form>
</details>
@endsection
