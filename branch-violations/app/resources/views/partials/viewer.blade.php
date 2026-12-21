@php $cams = $items->pluck('cam')->unique()->values(); @endphp
@if($items->isEmpty())<div class="mu">{{ t('لا توجد مرفقات', 'No attachments') }}</div>
@else
  <div id="stage"></div>
<div class="mu" id="cap" style="margin-top:8px"></div>
@if($cams->count() > 1)<div class="row" id="angles" style="margin-top:10px;flex-wrap:wrap">@foreach($cams as $c)<button type="button" class="btn s" data-cam="{{ $c }}">{{ $c }}</button>@endforeach</div>@endif
<div class="mg" id="thumbs" {{ $items->count() < 2 ? 'hidden' : '' }}>@foreach($items as $i => $m)<button type="button" class="vt" data-i="{{ $i }}" data-cam="{{ $m['cam'] }}" title="{{ $m['cam'] }} · {{ $m['name'] }}">@if($m['video'])<span class="vp">{{ icon('play', 22) }}</span>@else<img src="{{ $m['url'] }}" alt="" loading="lazy">@endif<small>{{ $m['cam'] }}</small></button>@endforeach</div>
  <script>
(()=>{const it=@json($items),st=document.getElementById('stage'),cap=document.getElementById('cap'),th=[...document.querySelectorAll('#thumbs .vt')];
function show(i){const m=it[i];st.innerHTML='';const e=document.createElement(m.video?'video':'img');e.className='mv';e.src=m.url;if(m.video){e.controls=true;e.preload='metadata'}st.appendChild(e);cap.textContent=m.cam+' · '+m.name;th.forEach((b,j)=>b.classList.toggle('on',j===i))}
th.forEach(b=>b.onclick=()=>show(+b.dataset.i));
document.querySelectorAll('#angles [data-cam]').forEach(b=>b.onclick=()=>show(it.findIndex(m=>m.cam===b.dataset.cam)));
show(Math.max(0,it.findIndex(m=>m.video)));
})();
</script>
@endif
