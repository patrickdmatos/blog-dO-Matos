@extends('editor.layout')

@section('title', 'Pré-visualização')

@section('content')
    <p><a href="{{ route('editor.posts.create') }}">Voltar ao editor</a></p>

    <article>
        <header>
            <h1>{{ $post->title }}</h1>
            @if ($post->date)
                <p><time datetime="{{ $post->date->toDateString() }}">{{ $post->date->translatedFormat('d \d\e F \d\e Y') }}</time></p>
            @endif
            @if ($post->draft)
                <p><strong>Rascunho</strong></p>
            @endif
        </header>

        @if (count($post->tags))
            @include('components.tag-list', ['tags' => $post->tags])
        @endif

        @if ($post->cover)
            <img src="{{ $post->cover }}" alt="{{ $post->coverAlt ?? '' }}">
        @endif

        <div>{!! $post->html !!}</div>
    </article>
@endsection
