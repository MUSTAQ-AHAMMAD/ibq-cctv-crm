@extends('layouts.app')
@section('crumb', t('الهيكل التنظيمي', 'Organisation'))
@section('content')
@php $cn = ['SA' => t('السعودية', 'KSA'), 'AE' => t('الإمارات', 'UAE'), 'OM' => t('عُمان', 'Oman'), 'KW' => t('الكويت', 'Kuwait'), 'BH' => t('البحرين', 'Bahrain')]; @endphp
<div class="ph"><div><h1>{{ t('الهيكل التنظيمي', 'Organisation structure') }}</h1><p>{{ t('الشركات والمناطق والفروع. تُستخدم لتحديد نطاق كل مستخدم.', 'Companies, regions and branches. Used to scope every user.') }}</p></div><a class="btn s" href="{{ route('admin.users.index') }}">{{ icon('users', 16) }} {{ t('المستخدمون', 'Users') }}</a></div>
@if($errors->any())<div class="note" style="margin-bottom:18px">{{ icon('warn', 16) }}<span>{{ $errors->first() }}</span></div>@endif

<div class="grid c2" style="margin-bottom:18px">
<div class="card"><div class="ch"><h3>{{ t('الشركات', 'Companies') }}</h3></div>
@foreach($companies as $c)<form method="post" action="{{ route('admin.org.companies.update', $c) }}" class="row" style="padding:10px 20px;border-top:1px solid var(--bd);flex-wrap:nowrap">@csrf @method('PUT')
  <input name="code" value="{{ $c->code }}" style="width:70px;direction:ltr"><input name="name_ar" value="{{ $c->name_ar }}"><input name="name_en" value="{{ $c->name_en }}" style="direction:ltr"><input type="color" name="color" value="{{ $c->color }}" style="width:44px;padding:2px"><small class="mu" title="{{ t('فروع', 'branches') }}">{{ $c->branches_count }}</small><button class="btn s">{{ icon('check', 16) }}</button></form>@endforeach
<form method="post" action="{{ route('admin.org.companies.store') }}" class="row pad" style="border-top:1px solid var(--bd);flex-wrap:nowrap">@csrf<input name="code" placeholder="CODE" required style="width:70px;direction:ltr"><input name="name_ar" placeholder="AR" required><input name="name_en" placeholder="EN" required style="direction:ltr"><input type="color" name="color" value="#1f7a5a" style="width:44px;padding:2px"><button class="btn s">{{ icon('plus', 16) }}</button></form></div>

<div class="card"><div class="ch"><h3>{{ t('المناطق', 'Regions') }}</h3></div>
@foreach($regions as $r)<form method="post" action="{{ route('admin.org.regions.update', $r) }}" class="row" style="padding:10px 20px;border-top:1px solid var(--bd);flex-wrap:nowrap">@csrf @method('PUT')
  <select name="country" style="width:110px">@foreach($countries as $k)<option value="{{ $k }}" @selected($r->country === $k)>{{ $cn[$k] }}</option>@endforeach</select><input name="name_ar" value="{{ $r->name_ar }}"><input name="name_en" value="{{ $r->name_en }}" style="direction:ltr"><small class="mu">{{ $r->branches_count }}</small><button class="btn s">{{ icon('check', 16) }}</button></form>@endforeach
<form method="post" action="{{ route('admin.org.regions.store') }}" class="row pad" style="border-top:1px solid var(--bd);flex-wrap:nowrap">@csrf<select name="country" style="width:110px">@foreach($countries as $k)<option value="{{ $k }}">{{ $cn[$k] }}</option>@endforeach</select><input name="name_ar" placeholder="AR" required><input name="name_en" placeholder="EN" required style="direction:ltr"><button class="btn s">{{ icon('plus', 16) }}</button></form></div>
</div>

@php
  $opt = fn ($list, $sel) => $list->map(fn ($x) => '<option value="'.$x->id.'"'.($x->id == $sel ? ' selected' : '').'>'.e($x->name).'</option>')->implode('');
@endphp
<div class="card"><div class="ch"><h3>{{ t('الفروع', 'Branches') }}</h3><small>{{ t('الأسبوع: أيام العطلة (1=الإثنين … 7=الأحد)', 'Weekend: ISO days (1=Mon … 7=Sun)') }}</small></div>
@foreach($branches as $b)<form method="post" action="{{ route('admin.org.branches.update', $b) }}" class="row" style="padding:10px 20px;border-top:1px solid var(--bd);flex-wrap:nowrap;gap:6px">@csrf @method('PUT')
  <input name="code" value="{{ $b->code }}" style="width:90px;direction:ltr"><select name="company_id" style="width:110px">{!! $opt($allCompanies, $b->company_id) !!}</select><select name="region_id" style="width:130px">{!! $opt($allRegions, $b->region_id) !!}</select>
  <input name="city_ar" value="{{ $b->city_ar }}" style="width:90px"><input name="city_en" value="{{ $b->city_en }}" style="width:90px;direction:ltr"><input name="name_ar" value="{{ $b->name_ar }}" style="width:100px"><input name="name_en" value="{{ $b->name_en }}" style="width:100px;direction:ltr">
  <input name="timezone" value="{{ $b->timezone }}" style="width:130px;direction:ltr"><input name="weekend" value="{{ $b->weekend }}" style="width:60px;direction:ltr"><input name="lat" value="{{ $b->lat }}" placeholder="lat" style="width:80px;direction:ltr"><input name="lng" value="{{ $b->lng }}" placeholder="lng" style="width:80px;direction:ltr"><button class="btn s">{{ icon('check', 16) }}</button></form>@endforeach
{{ $branches->links('partials.pager') }}
<form method="post" action="{{ route('admin.org.branches.store') }}" class="pad" style="border-top:1px solid var(--bd)">@csrf<h3 style="margin:0 0 12px">{{ t('إضافة فرع', 'Add branch') }}</h3>
  <div class="row" style="flex-wrap:nowrap;gap:6px"><input name="code" placeholder="CODE" required style="width:90px;direction:ltr"><select name="company_id" style="width:110px">{!! $opt($allCompanies, null) !!}</select><select name="region_id" style="width:130px">{!! $opt($allRegions, null) !!}</select>
  <input name="city_ar" placeholder="{{ t('المدينة', 'City') }} AR" required style="width:90px"><input name="city_en" placeholder="City EN" required style="width:90px;direction:ltr"><input name="name_ar" placeholder="{{ t('الاسم', 'Name') }} AR" required style="width:100px"><input name="name_en" placeholder="Name EN" required style="width:100px;direction:ltr"><input name="timezone" value="Asia/Riyadh" required style="width:130px;direction:ltr"><input name="lat" placeholder="lat" style="width:80px;direction:ltr"><input name="lng" placeholder="lng" style="width:80px;direction:ltr"><button class="btn s">{{ icon('plus', 16) }}</button></div></form>
</div>
@endsection
