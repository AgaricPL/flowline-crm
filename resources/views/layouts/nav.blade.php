@foreach ($nav as $item)
    @if (! empty($item['children']))
        <details class="nav-group" {{ $item['open'] ? 'open' : '' }}>
            <summary>{{ $item['label'] }}</summary>
            <div class="nav-group__items">
                @foreach ($item['children'] as $child)
                    <a href="{{ $child['href'] }}"{!! $child['active'] ? ' class="is-active" aria-current="page"' : '' !!}>{{ $child['label'] }}</a>
                @endforeach
            </div>
        </details>
    @else
        <a href="{{ $item['href'] }}"{!! $item['active'] ? ' class="is-active" aria-current="page"' : '' !!}>{{ $item['label'] }}</a>
    @endif
@endforeach
