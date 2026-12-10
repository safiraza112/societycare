@props(['paginator'])
@if ($paginator->hasPages())
    <div class="pager">
        {{ $paginator->onEachSide(1)->links() }}
    </div>
@endif
