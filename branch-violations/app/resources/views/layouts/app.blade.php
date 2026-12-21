<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', t('مخالفات الفروع', 'Branch Violations'))</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
<script>document.documentElement.dataset.theme=localStorage.getItem('theme')||(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light')</script>
</head>
<body>
@php
  $u = auth()->user();
  $mine = $u->hasRole('reviewer', 'manager') ? \App\Support\Workflow::queue($u->hasRole('manager') ? 'approval' : 'review') : ($u->hasRole('supervisor') ? \App\Support\Workflow::queue('response') : null);
  $queueN = $mine ? \App\Models\Violation::where('status', $mine)->count() : null;
  $triageN = $u->hasRole('monitor', 'reviewer', 'manager', 'admin') ? \App\Models\Detection::where('status', 'triage')->count() : null;
  // [key, url, icon, label, badge, visible]. Four groups like the reference: Home, Analyze, Monitor, Manage.
  $nav = [
    [null, [['dashboard', route('dashboard'), 'home', t('الرئيسية', 'Home'), null, true]]],
    [t('التحليل', 'Analyze'), [['analytics', route('analytics'), 'chart', t('التحليلات', 'Analytics'), null, true], ['map', route('map'), 'globe', t('خريطة الفروع', 'Branch map'), null, true]]],
    [t('المراقبة', 'Monitor'), array_values(array_filter([
      ['live', route('live'), 'cam', t('البث المباشر', 'Live feed'), null, $u->hasRole('monitor', 'reviewer', 'manager', 'admin')],
      ['triage.index', route('triage.index'), 'eye', t('الرصد الآلي', 'Tickets'), $triageN ?: null, $u->hasRole('monitor', 'reviewer', 'manager', 'admin')],
      ['violations.index', route('violations.index'), 'list', t('المخالفات', 'Violations'), $queueN ?: null, true],
    ], fn ($n) => $n[5]))],
  ];
  $manage = array_values(array_filter([
    ['penalties.index', route('penalties.index'), 'scale', t('النقاط والعقوبات', 'Points & sanctions'), null, ! $u->hasRole('monitor')],
    ['admin.cameras.index', route('admin.cameras.index'), 'cam', t('الكاميرات', 'Cameras'), null, $u->hasRole('admin')],
    ['admin.intake.index', route('admin.intake.index'), 'up', t('مفاتيح الاستقبال', 'Intake keys'), null, $u->hasRole('admin')],
    ['admin.org.index', route('admin.org.index'), 'org', t('الهيكل التنظيمي', 'Organisation'), null, $u->hasRole('admin')],
    ['admin.users.index', route('admin.users.index'), 'users', t('المستخدمون', 'Users'), null, $u->hasRole('admin')],
    ['admin.workflow.edit', route('admin.workflow.edit'), 'flow', t('سير العمل', 'Workflow'), null, $u->hasRole('admin')],
    ['admin.sla.edit', route('admin.sla.edit'), 'clock', t('SLA والتصعيد', 'SLA & escalation'), null, $u->hasRole('admin')],
    ['admin.penalties.edit', route('admin.penalties.edit'), 'scale', t('قواعد الغرامات', 'Penalty rules'), null, $u->hasRole('admin')],
  ], fn ($n) => $n[5]));
  if ($manage) { $nav[] = [t('الإدارة', 'Manage'), $manage]; }
  $unread = $u->unreadNotifications()->count();
  $cur = request()->route()->getName();
  $alias = ['violations.show' => 'violations.index', 'violations.create' => 'violations.index', 'triage.board' => 'triage.index', 'triage.show' => 'triage.index', 'branches.show' => 'map', 'penalties.branch' => 'penalties.index'];
  $cur = $alias[$cur] ?? $cur;
@endphp
<div class="shell">
<aside class="side" id="sd">
  <div class="logo"><b>{{ t('الضبط الإداري', 'Admin Control') }}</b><a class="ib" href="{{ route('notifications') }}" title="{{ t('الإشعارات', 'Notifications') }}">{{ icon('bell', 18) }}@if($unread)<i class="dot"></i>@endif</a></div>
  <button type="button" class="sb" onclick="openPal()">{{ icon('search', 16) }}<span>{{ t('بحث', 'Search') }}</span><kbd>Ctrl K</kbd></button>
  @foreach ($nav as [$group, $items])
    @if($group)<details class="ng" @if(collect($items)->contains(fn ($i) => $i[0] === $cur) || $group !== t('الإدارة', 'Manage')) open @endif><summary>{{ $group }}<span class="flip">{{ icon('chev', 14) }}</span></summary>@endif
    @foreach ($items as [$key, $url, $ico, $label, $count])
      <a href="{{ $url }}" class="{{ $key === $cur ? 'on' : '' }}">{{ icon($ico, 17) }}<span>{{ $label }}</span>@if($count)<span class="bd">{{ $count }}</span>@endif</a>
    @endforeach
    @if($group)</details>@endif
  @endforeach
  <div class="sf">
    <a class="ver" href="{{ route('releases') }}" title="{{ t('ما الجديد', 'Release notes') }}">v5.0</a>
    <a class="ib" href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}" title="Language">{{ app()->getLocale() === 'ar' ? 'EN' : 'ع' }}</a>
    <button type="button" class="ib" id="thm" title="{{ t('الوضع الداكن', 'Dark mode') }}" onclick="const d=document.documentElement;d.dataset.theme=d.dataset.theme==='dark'?'light':'dark';localStorage.setItem('theme',d.dataset.theme)">{{ icon('moon', 16) }}</button>
  </div>
  <details class="me"><summary><span class="av">{{ $u->initials() }}</span><div><b>{{ $u->name }}</b><small>{{ ucfirst($u->role) }}@if($u->company) · {{ $u->company->name }}@endif</small></div></summary>
    <form method="post" action="{{ route('logout') }}">@csrf<button>{{ icon('lock', 15) }} {{ t('تسجيل الخروج', 'Sign out') }}</button></form></details>
</aside>
<div class="main">
  <button class="ib menu" onclick="document.getElementById('sd').classList.toggle('open')" aria-label="menu">{{ icon('menu') }}</button>
  <div class="page">
    @if (session('ok'))<div class="flash">{{ icon('check', 16) }} {{ session('ok') }}</div>@endif
    @yield('content')
  </div>
</div>
</div>
<div id="pal" hidden style="position:fixed;inset:0;background:rgba(15,23,42,.45);z-index:100;padding-top:12vh"><div class="card" style="max-width:560px;margin:0 auto;overflow:hidden">
  <input id="pq" placeholder="{{ t('ابحث… (Ctrl+K)', 'Search… (Ctrl+K)') }}" autocomplete="off" style="border:0;border-radius:0;height:52px;font-size:16px"><div id="pr" style="max-height:50vh;overflow:auto"></div></div></div>
<script>
(()=>{const P=document.getElementById('pal'),I=document.getElementById('pq'),R=document.getElementById('pr');let t,n=0;
const pages=[...document.querySelectorAll('.side a')].map(a=>({kind:'{{ t('صفحة', 'Page') }}',title:a.textContent.replace(/\d+$/,'').trim(),sub:'',url:a.href}));
const row=r=>{const a=document.createElement('a');a.className='qi';a.href=r.url;const d=document.createElement('div');d.style.flex='1';const b=document.createElement('b');b.textContent=r.title;const s=document.createElement('div');s.className='mu';s.style.fontSize='12.5px';s.textContent=r.sub;d.append(b,s);const k=document.createElement('span');k.className='tag';k.textContent=r.kind;a.append(d,k);return a};
const draw=l=>{R.replaceChildren(...l.map(row))};
const close=()=>{P.hidden=true},open=()=>{P.hidden=false;I.value='';draw(pages);I.focus()};window.openPal=open;
document.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();P.hidden?open():close()}else if(e.key==='Escape')close()});
P.addEventListener('click',e=>{if(e.target===P)close()});
I.addEventListener('input',()=>{clearTimeout(t);const q=I.value.trim().toLowerCase();const local=pages.filter(p=>p.title.toLowerCase().includes(q));if(q.replace('#','').length<2){draw(q?local:pages);return}
t=setTimeout(async()=>{const my=++n;const r=await fetch('{{ route('search') }}?q='+encodeURIComponent(I.value.trim()),{headers:{Accept:'application/json'}}).then(r=>r.ok?r.json():[]).catch(()=>[]);if(my===n)draw(local.concat(r))},200)});})();
</script>
</body>
</html>
