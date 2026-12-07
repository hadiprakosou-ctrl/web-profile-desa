@props(['items' => []])

@if(count($items) > 0)
<nav aria-label="Breadcrumb" class="mb-4 flex flex-wrap items-center gap-1.5 text-[13px] text-ink-muted">
    <a href="{{ route('home') }}" class="hover:text-brand-forest hover:underline">Beranda</a>
    @foreach($items as $item)
        <x-ui.icon name="chevron-right" class="w-3.5 h-3.5 text-line-strong shrink-0" />
        @if(!empty($item['url']) && !$loop->last)
            <a href="{{ $item['url'] }}" class="hover:text-brand-forest hover:underline">{{ $item['label'] }}</a>
        @else
            <span class="font-medium text-ink" @if($loop->last) aria-current="page" @endif>{{ $item['label'] }}</span>
        @endif
    @endforeach
</nav>
@endif
