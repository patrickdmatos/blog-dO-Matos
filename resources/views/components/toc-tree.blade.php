@props(['items'])
<ol class="toc__list">
    @foreach ($items as $item)
        <li class="toc__item toc__item--h{{ $item['level'] }}">
            <a href="#{{ $item['id'] }}">{{ $item['text'] }}</a>
            @if ($item['children'])
                <x-toc-tree :items="$item['children']" />
            @endif
        </li>
    @endforeach
</ol>
