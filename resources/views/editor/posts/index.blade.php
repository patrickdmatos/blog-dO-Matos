@extends('editor.layout')

@section('title', 'Posts')

@section('content')
    <h1>Posts</h1>

    @if ($posts->isEmpty())
        <p>Nenhum post ainda. <a href="{{ route('editor.posts.create') }}">Escreva o primeiro</a>.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th scope="col">Título</th>
                    <th scope="col">Data</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Ações</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($posts as $post)
                    <tr>
                        <td>{{ $post->title }}</td>
                        <td>{{ optional($post->published_at)->toDateString() ?? '—' }}</td>
                        <td>{{ $post->draft ? 'Rascunho' : 'Publicado' }}</td>
                        <td>
                            <a href="{{ route('editor.posts.edit', $post) }}">Editar</a>
                            <form action="{{ route('editor.posts.destroy', $post) }}" method="post" style="display:inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit">Excluir</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
@endsection
