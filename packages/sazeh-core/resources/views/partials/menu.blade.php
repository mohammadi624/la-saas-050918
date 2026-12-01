@foreach ($items as $item)
    @if ($item['type'] === 'group')
        <details class="mg" open>
            <summary title="{{ $item['title'] }}">
                @sazehIcon($item['icon'])
                <span>{{ $item['title'] }}</span>
                <svg class="mg-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="sub">@include('sazeh::partials.menu', ['items' => $item['children']])</div>
        </details>
    @elseif ($item['type'] === 'html')
        @php($hr = 'sazeh.'.($item['panel'] ?? 'workspace').'.html')
        <a class="mi {{ request()->routeIs($hr) && (int) request()->route('item') === $item['id'] ? 'on' : '' }}" href="{{ route($hr, $item['id']) }}" title="{{ $item['title'] }}">
            @sazehIcon($item['icon'])
            <span>{{ $item['title'] }}</span>
        </a>
    @elseif ($item['type'] === 'external')
        <a class="mi" href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer" title="{{ $item['title'] }}">
            @sazehIcon($item['icon'])
            <span>{{ $item['title'] }}</span>
            <span class="mi-ext">@sazehIcon('external')</span>
        </a>
    @else
        @php($active = request()->routeIs($item['route']) || request()->routeIs($item['route'].'.*'))
        <a class="mi {{ $active ? 'on' : '' }}" href="{{ route($item['route']) }}" title="{{ $item['title'] }}">
            @sazehIcon($item['icon'])
            <span>{{ $item['title'] }}</span>
        </a>
    @endif
@endforeach
