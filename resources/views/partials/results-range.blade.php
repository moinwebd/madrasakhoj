{{--
    Results range line for paginated public listings: "Showing 1–12 of 150".
    Expects a LengthAwarePaginator as $paginator. Bengali digits in the
    bn locale (Numbers::format). Hidden when there are no results.
--}}
@if($paginator->total() > 0)
    <p class="text-sm text-stone-500">{{ __('ui.counts.showing_range', [
        'from' => \App\Support\Numbers::format($paginator->firstItem()),
        'to' => \App\Support\Numbers::format($paginator->lastItem()),
        'total' => \App\Support\Numbers::format($paginator->total()),
    ]) }}</p>
@endif
