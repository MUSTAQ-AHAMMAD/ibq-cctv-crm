@extends('layouts.app')
@section('crumb', t('رصد جديد', 'New observation'))
@section('content')
<div class="ph"><div><h1>{{ t('رصد جديد', 'New observation') }}</h1><p>{{ t('أضف مخالفة أو أكثر لفرع واحد مع الدليل', 'Log one or more violations for a branch, with evidence') }}</p></div></div>
<form method="post" action="{{ route('violations.store') }}" enctype="multipart/form-data">@csrf
<div class="grid c32">
<div>
  <div class="card" style="margin-bottom:18px"><div class="ch"><h3>{{ t('١. بيانات الفرع', '1. Branch') }}</h3></div><div class="pad fg">
    <div><label>{{ t('الفرع', 'Branch') }}</label><select name="branch_id" required><option value="">{{ t('اختر الفرع', 'Choose branch') }}</option>
      @foreach($branches->groupBy('company_id') as $group)<optgroup label="{{ $group->first()->company->name }}">@foreach($group as $b)<option value="{{ $b->id }}" @selected(old('branch_id') == $b->id)>{{ $b->label }}</option>@endforeach</optgroup>@endforeach</select>@error('branch_id')<div class="err">{{ $message }}</div>@enderror</div>
    <div><label>{{ t('تاريخ ووقت الرصد (توقيت الفرع)', 'Observed at (branch local time)') }}</label><input type="datetime-local" name="observed_at" value="{{ old('observed_at', now('Asia/Riyadh')->format('Y-m-d\TH:i')) }}" required>@error('observed_at')<div class="err">{{ $message }}</div>@enderror</div>
  </div></div>
  <div class="card"><div class="ch"><h3>{{ t('٢. المخالفات والدليل', '2. Violations & evidence') }}</h3><button type="button" class="btn s sm" id="add">{{ icon('plus', 14) }} {{ t('إضافة مخالفة', 'Add violation') }}</button></div>
  <div class="pad" id="items"></div></div>
</div>
<div><div class="card pad" style="position:sticky;top:84px"><h3 style="margin:0 0 14px">{{ t('إرسال', 'Submit') }}</h3>
  <div class="note g" style="margin-bottom:16px">{{ icon('clock', 16) }}<span>{{ t('ستظهر في قائمة المراجعة.', 'It will appear in the review queue.') }}</span></div>
  <button class="btn blk">{{ icon('send', 16) }} {{ t('إرسال للمراجعة', 'Submit for review') }}</button></div></div>
</div></form>
<template id="tpl"><div class="item"><div class="row" style="justify-content:space-between;margin-bottom:12px"><b>{{ t('مخالفة', 'Violation') }} #<span class="n"></span></b><button type="button" class="linkbtn rm" style="color:#b91c1c">{{ icon('x', 16) }}</button></div>
  <div style="margin-bottom:12px"><label>{{ t('نوع المخالفة', 'Violation type') }}</label><select data-f="violation_type_id" required>@foreach($types as $tp)<option value="{{ $tp->id }}">{{ $tp->name }}</option>@endforeach</select></div>
  <div style="margin-bottom:12px"><label>{{ t('الوصف', 'Description') }}</label><textarea data-f="description" maxlength="4000"></textarea></div>
  <div><label>{{ t('الدليل (صور / فيديو / PDF)', 'Evidence (photo / video / PDF)') }}</label><input type="file" data-f="files" multiple accept=".jpg,.jpeg,.png,.webp,.mp4,.pdf"></div></div></template>
<script>
const box=document.getElementById('items'),tpl=document.getElementById('tpl');
function renum(){[...box.children].forEach((el,i)=>{el.querySelector('.n').textContent=i+1;el.querySelectorAll('[data-f]').forEach(f=>{const k=f.dataset.f;f.name=k==='files'?`items[${i}][files][]`:`items[${i}][${k}]`})})}
function add(){box.appendChild(tpl.content.cloneNode(true));renum()}
box.addEventListener('click',e=>{const b=e.target.closest('.rm');if(b&&box.children.length>1){b.closest('.item').remove();renum()}});
document.getElementById('add').onclick=add;add();
</script>
@endsection
