@extends('layouts.app')
@section('crumb', t('مصمم سير العمل', 'Workflow designer'))
@section('content')
@php
  $stages = ['' => t('بدون', 'None'), 'review' => t('مراجعة', 'Review'), 'response' => t('إفادة', 'Response'), 'approval' => t('اعتماد', 'Approval')];
  $roleLbl = ['monitor' => t('مراقب', 'Monitor'), 'reviewer' => t('مراجع', 'Reviewer'), 'supervisor' => t('مشرف فرع', 'Supervisor'), 'manager' => t('مدير', 'Manager'), 'admin' => t('مدير النظام', 'Admin')];
  $byKey = $statuses->keyBy('key');
@endphp
<div class="ph"><div><h1>{{ t('مصمم سير العمل', 'Workflow designer') }}</h1><p>{{ t('الحالات والإجراءات ومن يملك صلاحية كل إجراء. التغييرات تسري فورًا على المخالفات الجارية.', 'Statuses, actions and who may take them. Changes apply immediately to violations in flight.') }}</p></div></div>
@if($errors->any())<div class="note" style="margin-bottom:18px">{{ icon('warn', 16) }}<span>{{ $errors->first() }}</span></div>@endif
@foreach($warnings as $w)<div class="note" style="margin-bottom:10px">{{ icon('warn', 16) }}<span>{{ $w }}</span></div>@endforeach

<div class="card pad soft"><h3 style="margin:0 0 14px">{{ t('مسار العمل', 'Flow') }}</h3>
  @foreach($transitions as $t)<div class="row" style="margin-bottom:8px;gap:8px">
    @foreach($t->from_statuses as $f)<span class="pill" style="--c:{{ $byKey[$f]->color ?? '#64748b' }}"><i></i>{{ $byKey[$f]->label ?? $f }}</span>@endforeach
    <span class="mu flip">→</span><b>{{ $t->label }}</b><span class="mu flip">→</span>
    <span class="pill" style="--c:{{ $byKey[$t->to_status]->color ?? '#64748b' }}"><i></i>{{ $byKey[$t->to_status]->label ?? $t->to_status }}</span>
    <small class="mu">({{ collect($t->roles)->map(fn ($r) => $roleLbl[$r])->implode('، ') }})</small></div>@endforeach
</div>

<details class="card fold"><summary><span class="vb"><b>{{ t('الحالات', 'Statuses') }}</b></span></summary>
<form method="post" action="{{ route('admin.workflow.statuses') }}" class="card" style="margin-bottom:18px">@csrf @method('PUT')
  <p class="hint">{{ t('الابتدائية: حيث يبدأ الرصد الجديد', 'Initial: where new observations start') }}</p>
  <table><thead><tr><th>{{ t('المفتاح', 'Key') }}</th><th>AR</th><th>EN</th><th>{{ t('اللون', 'Color') }}</th><th>{{ t('النوع', 'Kind') }}</th><th>SLA</th><th>{{ t('شريط التقدّم', 'Progress') }}</th><th>{{ t('الترتيب', 'Order') }}</th><th>{{ t('ابتدائية', 'Initial') }}</th><th>{{ t('مخالفات', 'Used') }}</th><th></th></tr></thead><tbody>
  @foreach($statuses as $s)<tr>
    <td class="mono">{{ $s->key }}</td>
    <td><input name="statuses[{{ $s->id }}][label_ar]" value="{{ $s->label_ar }}" required></td>
    <td><input name="statuses[{{ $s->id }}][label_en]" value="{{ $s->label_en }}" style="direction:ltr" required></td>
    <td><input type="color" name="statuses[{{ $s->id }}][color]" value="{{ $s->color }}" style="width:48px;padding:2px"></td>
    <td><select style="min-width:96px" name="statuses[{{ $s->id }}][kind]"><option value="open" @selected($s->kind === 'open')>{{ t('مفتوحة', 'Open') }}</option><option value="final" @selected($s->kind === 'final')>{{ t('نهائية', 'Final') }}</option></select></td>
    <td><select style="min-width:96px" name="statuses[{{ $s->id }}][sla_stage]">@foreach($stages as $k => $l)<option value="{{ $k }}" @selected($s->sla_stage === $k)>{{ $l }}</option>@endforeach</select></td>
    <td><input type="checkbox" name="statuses[{{ $s->id }}][track]" value="1" @checked($s->track) style="width:16px;height:16px"></td>
    <td><input type="number" name="statuses[{{ $s->id }}][position]" value="{{ $s->position }}" min="0" max="99" style="width:64px"></td>
    <td><input type="radio" name="initial" value="{{ $s->id }}" @checked($s->initial) style="width:16px;height:16px"></td>
    <td class="mu">{{ $inUse[$s->key] ?? 0 }}</td>
    <td><button class="linkbtn" style="color:#b91c1c" form="ds{{ $s->id }}">{{ icon('x', 16) }}</button></td>
  </tr>@endforeach</tbody></table>
  <div class="pad"><button class="btn">{{ t('حفظ الحالات', 'Save statuses') }}</button></div>
</form>
@foreach($statuses as $s)<form id="ds{{ $s->id }}" method="post" action="{{ route('admin.workflow.statuses.destroy', $s) }}" onsubmit="return confirm('{{ t('حذف الحالة؟', 'Delete this status?') }}')">@csrf @method('DELETE')</form>@endforeach
<form method="post" action="{{ route('admin.workflow.statuses.store') }}" class="card pad" style="margin-bottom:18px">@csrf<h3 style="margin:0 0 12px">{{ t('إضافة حالة', 'Add status') }}</h3>
  <div class="row" style="flex-wrap:nowrap"><input name="key" placeholder="key (a-z_)" required style="direction:ltr"><input name="label_ar" placeholder="AR" required><input name="label_en" placeholder="EN" required style="direction:ltr"><input type="color" name="color" value="#64748b" style="width:56px;padding:2px">
  <select name="kind"><option value="open">{{ t('مفتوحة', 'Open') }}</option><option value="final">{{ t('نهائية', 'Final') }}</option></select><button class="btn s">{{ icon('plus', 16) }}</button></div></form>
</details>

<details class="card fold"><summary><span class="vb"><b>{{ t('الإجراءات', 'Actions') }}</b></span></summary>
<form method="post" action="{{ route('admin.workflow.transitions') }}" class="card" style="margin-bottom:18px">@csrf @method('PUT')
  <p class="hint">{{ t('الأثر: «إصدار» يسجّل المراجع ويمنح النقاط، «إغلاق» يسجّل وقت الإغلاق', 'Effect: "issue" records the reviewer and awards points; "close" stamps the closing time') }}</p>
  @foreach($transitions as $x)
  <div style="padding:16px 20px;border-top:1px solid var(--bd)">
    <div class="row" style="margin-bottom:10px;flex-wrap:nowrap"><b class="mono" style="min-width:90px">{{ $x->action }}</b>
      <input name="transitions[{{ $x->id }}][label_ar]" value="{{ $x->label_ar }}" placeholder="{{ t('الزر (عربي)', 'Button AR') }}" required><input name="transitions[{{ $x->id }}][label_en]" value="{{ $x->label_en }}" placeholder="Button EN" style="direction:ltr" required>
      <input name="transitions[{{ $x->id }}][verb_ar]" value="{{ $x->verb_ar }}" placeholder="{{ t('السجل (عربي)', 'Log AR') }}" required><input name="transitions[{{ $x->id }}][verb_en]" value="{{ $x->verb_en }}" placeholder="Log EN" style="direction:ltr" required>
      <button class="linkbtn" style="color:#b91c1c" form="dt{{ $x->id }}">{{ icon('x', 16) }}</button></div>
    <div class="row" style="gap:18px;align-items:flex-start">
      <div><small class="mu">{{ t('من', 'From') }}</small>@foreach($statuses as $s)<label style="display:flex;gap:6px;align-items:center;font-weight:500;margin:3px 0"><input type="checkbox" name="transitions[{{ $x->id }}][from_statuses][]" value="{{ $s->key }}" @checked(in_array($s->key, $x->from_statuses)) style="width:14px;height:14px">{{ $s->label }}</label>@endforeach</div>
      <div><small class="mu">{{ t('إلى', 'To') }}</small><select name="transitions[{{ $x->id }}][to_status]">@foreach($statuses as $s)<option value="{{ $s->key }}" @selected($x->to_status === $s->key)>{{ $s->label }}</option>@endforeach</select></div>
      <div><small class="mu">{{ t('الأدوار', 'Roles') }}</small>@foreach($roleLbl as $r => $l)<label style="display:flex;gap:6px;align-items:center;font-weight:500;margin:3px 0"><input type="checkbox" name="transitions[{{ $x->id }}][roles][]" value="{{ $r }}" @checked(in_array($r, $x->roles)) style="width:14px;height:14px">{{ $l }}</label>@endforeach</div>
      <div><small class="mu">{{ t('الأثر', 'Effect') }}</small><select name="transitions[{{ $x->id }}][effect]"><option value="">—</option>@foreach(\App\Models\WorkflowTransition::EFFECTS as $e)<option value="{{ $e }}" @selected($x->effect === $e)>{{ $e }}</option>@endforeach</select>
        <small class="mu" style="display:block;margin-top:8px">{{ t('لون الزر', 'Button') }}</small><select name="transitions[{{ $x->id }}][style]"><option value="">{{ t('عادي', 'Normal') }}</option><option value="d" @selected($x->style === 'd')>{{ t('خطر', 'Danger') }}</option><option value="w" @selected($x->style === 'w')>{{ t('تنبيه', 'Warning') }}</option></select>
        <label style="display:flex;gap:6px;align-items:center;font-weight:500;margin-top:8px"><input type="checkbox" name="transitions[{{ $x->id }}][requires_note]" value="1" @checked($x->requires_note) style="width:14px;height:14px">{{ t('يتطلب ملاحظة', 'Requires note') }}</label></div>
    </div>
  </div>@endforeach
  <div class="pad"><button class="btn">{{ t('حفظ الإجراءات', 'Save actions') }}</button></div>
</form>
@foreach($transitions as $x)<form id="dt{{ $x->id }}" method="post" action="{{ route('admin.workflow.transitions.destroy', $x) }}" onsubmit="return confirm('{{ t('حذف الإجراء؟', 'Delete this action?') }}')">@csrf @method('DELETE')</form>@endforeach

<form method="post" action="{{ route('admin.workflow.transitions.store') }}" class="card pad" style="margin-bottom:18px">@csrf<h3 style="margin:0 0 12px">{{ t('إضافة إجراء', 'Add action') }}</h3>
  <div class="row" style="margin-bottom:10px;flex-wrap:nowrap"><input name="action" placeholder="action_key" required style="direction:ltr"><input name="label_ar" placeholder="{{ t('الزر (عربي)', 'Button AR') }}" required><input name="label_en" placeholder="Button EN" required style="direction:ltr"><input name="verb_ar" placeholder="{{ t('السجل (عربي)', 'Log AR') }}" required><input name="verb_en" placeholder="Log EN" required style="direction:ltr"></div>
  <div class="row" style="gap:18px;align-items:flex-start;margin-bottom:12px">
    <div><small class="mu">{{ t('من', 'From') }}</small>@foreach($statuses as $s)<label style="display:flex;gap:6px;align-items:center;font-weight:500;margin:3px 0"><input type="checkbox" name="from_statuses[]" value="{{ $s->key }}" style="width:14px;height:14px">{{ $s->label }}</label>@endforeach</div>
    <div><small class="mu">{{ t('إلى', 'To') }}</small><select name="to_status">@foreach($statuses as $s)<option value="{{ $s->key }}">{{ $s->label }}</option>@endforeach</select></div>
    <div><small class="mu">{{ t('الأدوار', 'Roles') }}</small>@foreach($roleLbl as $r => $l)<label style="display:flex;gap:6px;align-items:center;font-weight:500;margin:3px 0"><input type="checkbox" name="roles[]" value="{{ $r }}" style="width:14px;height:14px">{{ $l }}</label>@endforeach</div>
    <div><small class="mu">{{ t('الأثر', 'Effect') }}</small><select name="effect"><option value="">—</option>@foreach(\App\Models\WorkflowTransition::EFFECTS as $e)<option value="{{ $e }}">{{ $e }}</option>@endforeach</select>
      <label style="display:flex;gap:6px;align-items:center;font-weight:500;margin-top:8px"><input type="checkbox" name="requires_note" value="1" style="width:14px;height:14px">{{ t('يتطلب ملاحظة', 'Requires note') }}</label></div></div>
  <button class="btn s">{{ icon('plus', 16) }} {{ t('إضافة', 'Add') }}</button></form>
</details>

<details class="card fold"><summary><span class="vb"><b>{{ t('سجل التعديلات', 'Change history') }}</b></span></summary>
<div class="card"><p class="hint">{{ t('لقطة كاملة لكل تعديل', 'Full snapshot per change') }}</p>
@forelse($revisions as $r)<div class="row" style="padding:10px 20px;border-top:1px solid var(--bd);justify-content:space-between"><span><b>{{ $r->summary }}</b> · {{ $r->user?->name ?? '—' }}</span><span class="mu">{{ $r->created_at->format('Y-m-d H:i') }}</span></div>@empty<div class="empty">—</div>@endforelse</div>
</details>

@endsection
