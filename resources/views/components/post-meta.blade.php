@props(['post'])
<p class="post-meta">
    <span class="post-meta__byline">
        <span>por {{ config('blog.author') }}</span>
        @if ($post->date)
            <span aria-hidden="true">&middot;</span>
            <time datetime="{{ $post->date->toDateString() }}">{{ $post->date->translatedFormat('j \d\e F \d\e Y') }}</time>
        @endif
    </span>
    <span class="post-meta__reading">
        <span>{{ $post->readingTime }} min de leitura</span>
        @if ($post->draft)
            <span aria-hidden="true">&middot;</span> <strong class="badge">Rascunho</strong>
        @endif
    </span>
</p>
