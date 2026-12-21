@extends('layouts.app')
@section('crumb', t('المستخدمون', 'Users'))
@section('content')
@php
  $roleLbl = ['monitor' => t('مراقب', 'Monitor'), 'reviewer' => t('مراجع', 'Reviewer'), 'supervisor' => t('مشرف فرع', 'Supervisor'), 'manager' => t('مدير', 'Manager'), 'admin' => t('مدير النظام', 'Admin')];
  $nodes = fn ($list, $sel, $label) => '<option value="">'.e($label).'</option>'.$list->map(fn ($x) => '<option value="'.$x->id.'"'.($x->id == $sel ? ' selected' : '').'>'.e($x->label ?? $x->name).'</option>')->implode('');
@endphp
<div class="ph"><div><h1>{{ t('المستخدمون', 'Users') }}</h1><p>{{ t('اضغط على مستخدم لتعديل دوره ونطاقه.', 'Click a user to change their role and scope.') }}</p></div><a class="btn s" href="{{ route('admin.org.index') }}">{{ icon('org', 16) }} {{ t('الهيكل', 'Organisation') }}</a></div>
@if($errors->any())<div class="note" style="margin-bottom:18px">{{ icon('warn', 16) }}<span>{{ $errors->first() }}</span></div>@endif
@foreach($users->prepend(null) as $u)
<details class="card fold">
  <summary>@if($u)<span class="ei">{{ mb_strtoupper(mb_substr($u->name, 0, 2)) }}</span><span class="vb"><b>{{ $u->name }}</b><small>{{ $u->email }}</small></span><span class="chp gy">{{ $roleLbl[$u->role] ?? $u->role }}</span>@if(! $u->active)<span class="chp rd">{{ t('موقوف', 'Inactive') }}</span>@endif
    @else<span class="ei">{{ icon('plus', 20) }}</span><span class="vb"><b>{{ t('مستخدم جديد', 'New user') }}</b></span>@endif</summary>
  <form method="post" action="{{ $u ? route('admin.users.update', $u) : route('admin.users.store') }}" class="fb">@csrf @if($u) @method('PUT') @endif
    <div class="fg">
      <div><label>{{ t('الاسم', 'Name') }}</label><input name="name" value="{{ $u?->name }}" required></div>
      <div><label>{{ t('البريد', 'Email') }}</label><input name="email" type="email" value="{{ $u?->email }}" required style="direction:ltr"></div>
      <div><label>{{ t('الدور', 'Role') }}</label><select name="role">@foreach($roleLbl as $k => $l)<option value="{{ $k }}" @selected($u?->role === $k)>{{ $l }}</option>@endforeach</select></div>
      <div><label>{{ t('الشركة', 'Company') }}</label><select name="company_id">{!! $nodes($companies, $u?->company_id, '—') !!}</select></div>
      <div><label>{{ t('المنطقة', 'Region') }}</label><select name="region_id">{!! $nodes($regions, $u?->region_id, '—') !!}</select></div>
      <div><label>{{ t('الفرع', 'Branch') }}</label><select name="branch_id">{!! $nodes($branches, $u?->branch_id, '—') !!}</select></div>
      <div><label>{{ t('كلمة مرور جديدة', 'New password') }}</label><input type="password" name="password" autocomplete="new-password" @if(! $u) required minlength="10" placeholder="≥ 10" @else placeholder="{{ t('اتركه فارغًا', 'leave blank') }}" @endif></div>
      <div><label>{{ t('الكاميرات المسموحة (بفواصل)', 'Allowed cameras (comma-separated)') }}</label><input name="cameras" value="{{ $u?->cameras }}" placeholder="{{ t('الكل', 'all') }}" style="direction:ltr"></div>
    </div>
    <div class="fa"><label class="ck"><input type="checkbox" name="active" value="1" @checked($u ? $u->active : true)> {{ t('نشط', 'Active') }}</label><button class="btn">{{ $u ? t('حفظ', 'Save') : t('إضافة', 'Add') }}</button></div>
    <small class="mu">{{ t('بدون نطاق = بلا قيود.', 'No company, region or branch = unrestricted.') }}</small>
  </form>
</details>
@endforeach
@endsection
