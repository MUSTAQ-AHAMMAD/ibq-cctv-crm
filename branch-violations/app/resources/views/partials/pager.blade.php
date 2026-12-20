@if ($paginator->hasPages())
<div class="foot"><span>{{ t('عرض', 'Showing') }} {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} {{ t('من', 'of') }} {{ $paginator->total() }}</span>
<div class="pg">
@foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
<a href="{{ $url }}" class="{{ $page == $paginator->currentPage() ? 'on' : '' }}">{{ $page }}</a>
@endforeach
</div></div>
@endif
