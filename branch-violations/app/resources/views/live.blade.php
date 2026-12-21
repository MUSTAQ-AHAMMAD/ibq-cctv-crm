@extends('layouts.app')
@section('crumb', t('البث المباشر', 'Live feed'))
@section('content')
<div class="ph"><div><h1>{{ t('البث المباشر', 'Live feed') }}</h1><p>{{ t('اضغط على كاميرا للشاشة الكاملة.', 'Click a camera for full screen.') }}</p></div>
  <form class="row" method="get" id="lf"><select name="branch" onchange="this.form.submit()" style="width:220px"><option value="">{{ t('كل الفروع', 'All branches') }}</option>@foreach($branches as $b)<option value="{{ $b->id }}" @selected($branchId === $b->id)>{{ $b->label }}</option>@endforeach</select>
    <div class="row" id="lay" style="gap:6px">@foreach([1, 4, 9, 16] as $n)<button type="button" class="btn s" data-n="{{ $n }}">{{ $n }}</button>@endforeach</div>
    <button type="button" class="btn s" id="pv">{{ icon('chev', 14) }}</button><span class="mu" id="pg"></span><button type="button" class="btn s" id="nx">{{ icon('chev', 14) }}</button></form></div>
<div id="wall" class="lw"></div>
@if($cams->isEmpty())<div class="card"><div class="empty">{{ t('لا توجد كاميرات. يضيفها مدير النظام من صفحة الكاميرات.', 'No cameras yet. An admin adds them on the Cameras page.') }}</div></div>@endif
<script src="https://cdn.jsdelivr.net/npm/hls.js@1.5.17/dist/hls.min.js"></script>
<script>
(()=>{const C=@json($cams),W=document.getElementById('wall'),pg=document.getElementById('pg');let per=+localStorage.getItem('wall')||4,page=0,hls=[],timers=[];
const off='{{ t('غير متصل', 'Offline') }}';
function stop(){hls.forEach(h=>h.destroy());hls=[];timers.forEach(clearInterval);timers=[]}
function tile(c){const t=document.createElement('div');t.className='lt';const cap=document.createElement('small');cap.textContent=c.name+' · '+c.branch;
 let m;if(!c.url){m=document.createElement('div');m.className='lo';m.textContent=off}
 else if(c.kind==='image'){m=document.createElement('img');const f=()=>m.src=c.url+(c.url.includes('?')?'&':'?')+'_='+Date.now();f();timers.push(setInterval(f,5000));m.onerror=()=>m.alt=off}
 else{m=document.createElement('video');m.muted=true;m.autoplay=true;m.playsInline=true;m.controls=false;
  if(c.kind==='hls'&&!m.canPlayType('application/vnd.apple.mpegurl')&&window.Hls&&Hls.isSupported()){const h=new Hls({lowLatencyMode:true});h.loadSource(c.url);h.attachMedia(m);hls.push(h)}else{m.src=c.url;if(c.kind==='video')m.loop=true}
  m.play&&m.play().catch(()=>{})}
 t.append(m,cap);t.onclick=()=>document.fullscreenElement?document.exitFullscreen():t.requestFullscreen&&t.requestFullscreen();return t}
function draw(){stop();const pages=Math.max(1,Math.ceil(C.length/per));page=Math.min(page,pages-1);const cols=Math.sqrt(per);W.style.gridTemplateColumns='repeat('+cols+',1fr)';
 W.replaceChildren(...C.slice(page*per,page*per+per).map(tile));pg.textContent=(page+1)+' / '+pages;document.querySelectorAll('#lay [data-n]').forEach(b=>b.classList.toggle('on',+b.dataset.n===per))}
document.querySelectorAll('#lay [data-n]').forEach(b=>b.onclick=()=>{per=+b.dataset.n;localStorage.setItem('wall',per);page=0;draw()});
document.getElementById('pv').onclick=()=>{page=Math.max(0,page-1);draw()};document.getElementById('nx').onclick=()=>{page++;draw()};
draw();})();
</script>
@endsection
