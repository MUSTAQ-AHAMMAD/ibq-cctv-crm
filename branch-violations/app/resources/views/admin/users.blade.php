@extends('layouts.app')
@section('crumb', t('المستخدمون', 'Users'))
@section('content')
@php
  $roleLbl = ['monitor' => t('مراقب', 'Monitor'), 'reviewer' => t('مراجع', 'Reviewer'), 'supervisor' => t('مشرف فرع', 'Supervisor'), 'manager' => t('مدير', 'Manager'), 'admin' => t('مدير النظام', 'Admin')];
  $nodes = fn ($list, $sel, $label) => '<option value="">'.e($label).'</option>'.$list->map(fn ($x) => '<option value="'.$x->id.'"'.($x->id == $sel ? ' selected' : '').'>'.e($x->label ?? $x->name).'</option>')->implode('');
@endphp
<div class="ph"><div><h1>{{ t('المستخدمون', 'Users') }}</h1><p>{{ t('الدور والنطاق: الشركة أو المنطقة أو الفرع. بدون نطاق = بلا قيود. الكاميرات: أسماء مفصولة بفواصل للحد من الرصد الآلي.', 'Role and scope: company, region or branch. No scope = unrestricted. Cameras: comma-separated names that limit which CCTV detections the user sees.') }}</p></div><a class="btn s" href="{{ route('admin.org.index') }}">{{ icon('org', 16) }} {{ t('الهيكل', 'Organisation') }}</a></div>
@if($errors->any())<div class="note" style="margin-bottom:18px">{{ icon('warn', 16) }}<span>{{ $errors->first() }}</span></div>@endif
<div class="card">
<table><thead><tr><th>{{ t('الاسم', 'Name') }}</th><th>{{ t('البريد', 'Email') }}</th><th>{{ t('الدور', 'Role') }}</th><th>{{ t('الشركة', 'Company') }}</th><th>{{ t('المنطقة', 'Region') }}</th><th>{{ t('الفرع', 'Branch') }}</th><th>{{ t('كلمة مرور جديدة', 'New password') }}</th><th>{{ t('الكاميرات المسموحة', 'Allowed cameras') }}</th><th>{{ t('نشط', 'Active') }}</th><th></th></tr></thead><tbody>
@foreach($users as $u)<tr>
  <td><input form="u{{ $u->id }}" name="name" value="{{ $u->name }}"></td><td><input form="u{{ $u->id }}" name="email" value="{{ $u->email }}" style="direction:ltr"></td>
  <td><select form="u{{ $u->id }}" name="role">@foreach($roleLbl as $k => $l)<option value="{{ $k }}" @selected($u->role === $k)>{{ $l }}</option>@endforeach</select></td>
  <td><select form="u{{ $u->id }}" name="company_id">{!! $nodes($companies, $u->company_id, '—') !!}</select></td>
  <td><select form="u{{ $u->id }}" name="region_id">{!! $nodes($regions, $u->region_id, '—') !!}</select></td>
  <td><select form="u{{ $u->id }}" name="branch_id">{!! $nodes($branches, $u->branch_id, '—') !!}</select></td>
  <td><input form="u{{ $u->id }}" type="password" name="password" autocomplete="new-password" placeholder="{{ t('اتركه فارغًا', 'leave blank') }}"></td>
  <td><input form="u{{ $u->id }}" name="cameras" value="{{ $u->cameras }}" placeholder="{{ t('الكل', 'all') }}" style="direction:ltr"></td>
  <td><input form="u{{ $u->id }}" type="checkbox" name="active" value="1" @checked($u->active) style="width:16px;height:16px"></td>
  <td><button form="u{{ $u->id }}" class="btn s">{{ icon('check', 16) }}</button></td></tr>@endforeach
<tr>
  <td><input form="nu" name="name" placeholder="{{ t('الاسم', 'Name') }}" required></td><td><input form="nu" name="email" type="email" placeholder="email" required style="direction:ltr"></td>
  <td><select form="nu" name="role">@foreach($roleLbl as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></td>
  <td><select form="nu" name="company_id">{!! $nodes($companies, null, '—') !!}</select></td><td><select form="nu" name="region_id">{!! $nodes($regions, null, '—') !!}</select></td><td><select form="nu" name="branch_id">{!! $nodes($branches, null, '—') !!}</select></td>
  <td><input form="nu" type="password" name="password" autocomplete="new-password" required minlength="10" placeholder="≥ 10"></td><td><input form="nu" name="cameras" placeholder="{{ t('الكل', 'all') }}" style="direction:ltr"></td><td><input form="nu" type="checkbox" name="active" value="1" checked style="width:16px;height:16px"></td><td><button form="nu" class="btn s">{{ icon('plus', 16) }}</button></td></tr>
</tbody></table></div>
@foreach($users as $u)<form method="post" action="{{ route('admin.users.update', $u) }}" id="u{{ $u->id }}">@csrf @method('PUT')</form>@endforeach
<form method="post" action="{{ route('admin.users.store') }}" id="nu">@csrf</form>
@endsection
