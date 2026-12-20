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
  $q = fn ($s) => \App\Models\Violation::where('status', $s)->count();
  $nav = [
    [t('العمليات', 'Operations'), array_values(array_filter([
      ['dashboard', route('dashboard'), 'home', t('لوحة المتابعة', 'Dashboard'), null, true],
      ['analytics', route('analytics'), 'chart', t('التحليلات', 'Analytics'), null, true],
      ['map', route('map'), 'globe', t('خريطة الفروع', 'Branch map'), null, true],
      ['violations.index', route('violations.index'), 'list', t('المخالفات', 'Violations'), null, true],
      ['violations.create', route('violations.create'), 'plus', t('رصد جديد', 'New observation'), null, $u->hasRole('monitor', 'admin')],
      ['review', route('violations.index', ['queue' => 'review']), 'eye', t('المراجعة', 'Review'), $q(\App\Support\Workflow::queue('review')), $u->hasRole('reviewer', 'manager', 'admin')],
      ['response', route('violations.index', ['queue' => 'response']), 'msg', t('إفادة الفرع', 'Branch response'), $q(\App\Support\Workflow::queue('response')), $u->hasRole('supervisor', 'admin')],
      ['approval', route('violations.index', ['queue' => 'approval']), 'ok', t('اعتماد الإغلاق', 'Approval'), $q(\App\Support\Workflow::queue('approval')), $u->hasRole('manager', 'admin')],
      ['triage.index', route('triage.index'), 'eye', t('فرز الرصد الآلي', 'CCTV triage'), \App\Models\Detection::where('status', 'triage')->count() ?: null, $u->hasRole('monitor', 'reviewer', 'manager', 'admin')],
      ['penalties.index', route('penalties.index'), 'scale', t('النقاط والعقوبات', 'Points & sanctions'), null, ! $u->hasRole('monitor')],
    ], fn ($n) => $n[5]))],
  ];
  if ($u->hasRole('admin')) {
    $nav[] = [t('المنصة', 'Platform'), [['admin.sla.edit', route('admin.sla.edit'), 'clock', t('SLA والتصعيد', 'SLA & escalation'), null, true], ['admin.intake.index', route('admin.intake.index'), 'cam', t('مفاتيح الاستقبال', 'Intake keys'), null, true], ['admin.org.index', route('admin.org.index'), 'org', t('الهيكل التنظيمي', 'Organisation'), null, true], ['admin.users.index', route('admin.users.index'), 'users', t('المستخدمون', 'Users'), null, true], ['admin.workflow.edit', route('admin.workflow.edit'), 'flow', t('مصمم سير العمل', 'Workflow designer'), null, true], ['admin.penalties.edit', route('admin.penalties.edit'), 'scale', t('قواعد الغرامات', 'Penalty rules'), null, true]]];
  }
  $unread = $u->unreadNotifications()->count();
  $cur = request()->routeIs('violations.index') && request('queue') ? request('queue') : request()->route()->getName();
  if ($cur === 'violations.show') { $cur = 'violations.index'; }
  if (in_array($cur, ['triage.board', 'triage.show'])) { $cur = 'triage.index'; }
  if ($cur === 'branches.show') { $cur = 'map'; }
  if ($cur === 'penalties.branch') { $cur = 'penalties.index'; }
@endphp
<div class="shell">
<aside class="side" id="sd">
  <div class="logo"><i>{{ icon('shield', 20) }}</i><div><b>{{ t('الضبط الإداري', 'Admin Control') }}</b><small>{{ t('مخالفات الفروع', 'Branch Violations') }}</small></div></div>
  @foreach ($nav as [$group, $items])
    <div class="sg">{{ $group }}</div>
    @foreach ($items as [$key, $url, $ico, $label, $count])
      <a href="{{ $url }}" class="{{ $key === $cur ? 'on' : '' }}">{{ icon($ico) }}<span>{{ $label }}</span>@if($count)<span class="bd">{{ $count }}</span>@endif</a>
    @endforeach
  @endforeach
  <div class="me"><span class="av" style="width:36px;height:36px">{{ $u->initials() }}</span><div><b>{{ $u->name }}</b><small>{{ ucfirst($u->role) }}@if($u->company) · {{ $u->company->name }}@endif</small></div></div>
</aside>
<div class="main">
  <div class="top">
    <button class="ib menu" onclick="document.getElementById('sd').classList.toggle('open')" aria-label="menu">{{ icon('menu') }}</button>
    <div class="crumb">{{ t('المجموعة', 'Group') }}<span class="flip">{{ icon('chev', 14) }}</span><b>@yield('crumb')</b></div>
    <div class="srch"><form action="{{ route('violations.index') }}"><input name="q" value="{{ request('q') }}" placeholder="{{ t('ابحث عن مخالفة أو فرع…', 'Search violations or branches…') }}">{{ icon('search', 16) }}</form></div>
    <button type="button" class="ib" id="thm" title="{{ t('الوضع الداكن', 'Dark mode') }}" onclick="const d=document.documentElement;d.dataset.theme=d.dataset.theme==='dark'?'light':'dark';localStorage.setItem('theme',d.dataset.theme)">{{ icon('moon', 18) }}</button>
    <a class="ib" href="{{ route('releases') }}" title="{{ t('ما الجديد', 'Release notes') }}">{{ icon('file', 18) }}</a>
    <a class="ib" href="{{ route('notifications') }}" title="{{ t('الإشعارات', 'Notifications') }}">{{ icon('bell', 18) }}@if($unread)<i class="dot"></i>@endif</a>
    <a class="lang" href="{{ route('lang', app()->getLocale() === 'ar' ? 'en' : 'ar') }}">{{ icon('globe', 16) }} {{ app()->getLocale() === 'ar' ? 'EN' : 'عربي' }}</a>
    <form method="post" action="{{ route('logout') }}" class="inline">@csrf<button class="ib" title="{{ t('خروج', 'Sign out') }}">{{ icon('lock', 17) }}</button></form>
  </div>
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
const close=()=>{P.hidden=true},open=()=>{P.hidden=false;I.value='';draw(pages);I.focus()};
document.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();P.hidden?open():close()}else if(e.key==='Escape')close()});
P.addEventListener('click',e=>{if(e.target===P)close()});
I.addEventListener('input',()=>{clearTimeout(t);const q=I.value.trim().toLowerCase();const local=pages.filter(p=>p.title.toLowerCase().includes(q));if(q.replace('#','').length<2){draw(q?local:pages);return}
t=setTimeout(async()=>{const my=++n;const r=await fetch('{{ route('search') }}?q='+encodeURIComponent(I.value.trim()),{headers:{Accept:'application/json'}}).then(r=>r.ok?r.json():[]).catch(()=>[]);if(my===n)draw(local.concat(r))},200)});})();
</script>
</body>
</html>
