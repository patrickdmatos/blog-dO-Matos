@extends('editor.layout')

@section('title', $post ? 'Editar post' : 'Novo post')

@section('content')
    @php
        $value = fn (string $key, mixed $default = '') => old($key, $post?->{$key} ?? $default);
        $tagsText = old('tags', $post?->tags->pluck('name')->implode(', ') ?? '');
    @endphp

    <h1>{{ $post ? 'Editar post' : 'Novo post' }}</h1>

    @if (old('cover_path'))
        <p><img src="{{ old('cover_path') }}" alt="{{ old('cover_alt', '') }}"></p>
    @endif

    <form action="{{ $post ? route('editor.posts.update', $post) : route('editor.posts.store') }}" method="post">
        @csrf
        @if ($post)
            @method('PUT')
        @endif

        <div class="row">
            <div>
                <label for="title">Título</label>
                <input id="title" name="title" value="{{ $value('title') }}" required maxlength="200">
            </div>
            <div>
                <label for="slug">Slug <small>(vazio = gerado do título)</small></label>
                <input id="slug" name="slug" value="{{ $value('slug') }}" maxlength="120">
            </div>
        </div>

        <div class="row">
            <div>
                <label for="published_at">Data (AAAA-MM-DD)</label>
                <input id="published_at" name="published_at" type="date" value="{{ $value('published_at', now()->toDateString()) }}" required>
            </div>
            <div>
                <label for="tags">Tags <small>(separadas por vírgula)</small></label>
                <input id="tags" name="tags" value="{{ $tagsText }}" maxlength="300">
            </div>
        </div>

        <label for="description">Descrição</label>
        <input id="description" name="description" value="{{ $value('description') }}" maxlength="500">

        <div class="row">
            <div>
                <label for="cover_path">Caminho da capa</label>
                <input id="cover_path" name="cover_path" value="{{ old('cover_path', $post?->cover_path ?? '') }}" maxlength="255">
            </div>
            <div>
                <label for="cover_alt">Texto alternativo da capa</label>
                <input id="cover_alt" name="cover_alt" value="{{ old('cover_alt', $post?->cover_alt ?? '') }}" maxlength="300">
            </div>
        </div>

        <label><input type="checkbox" name="draft" value="1" @checked(old('draft', $post?->draft ?? true))> Salvar como rascunho</label>
        <label><input type="checkbox" name="toc" value="1" @checked(old('toc', $post?->toc ?? true))> Mostrar índice (quando houver 3+ títulos)</label>

        <label for="body">Conteúdo (Markdown)</label>
        <textarea id="body" name="body" required>{{ $value('body') }}</textarea>

        <button type="submit">{{ $post ? 'Atualizar' : 'Criar' }}</button>
        <button type="submit" formaction="{{ route('editor.posts.preview') }}">Pré-visualizar</button>
    </form>

    <h2>Enviar imagem de capa</h2>
    <form action="{{ route('editor.media.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        <label for="image">Imagem (JPEG, PNG, WebP ou GIF)</label>
        <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp,image/gif" required>
        <label for="upload_alt">Texto alternativo</label>
        <input id="upload_alt" name="alt" required maxlength="300">
        <button type="submit">Enviar imagem</button>
    </form>
@endsection
