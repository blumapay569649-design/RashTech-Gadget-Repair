{{-- Footer under a table: "Showing 1 - 5 of 12" + page links --}}
@props(['items', 'noun' => 'records'])
<div class="rt-foot">
    <span>
        @if ($items->total())
            Showing {{ $items->firstItem() }} - {{ $items->lastItem() }} of {{ $items->total() }} {{ $noun }}
        @else
            No results
        @endif
    </span>
    {{ $items->onEachSide(1)->links('pagination.rt') }}
</div>
