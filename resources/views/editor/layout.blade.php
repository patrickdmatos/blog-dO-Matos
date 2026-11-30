<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Editor') · Blog do Matos</title>
    <style>
        :root { color-scheme: light; }
        body { margin: 0 auto; max-width: 68rem; padding: 1rem; font: 16px/1.5 system-ui, sans-serif; color: #16181d; }
        header, footer { border-bottom: 1px solid #ccc; padding-bottom: .75rem; margin-bottom: 1.5rem; }
        nav a { margin-right: 1rem; }
        label { display: block; font-weight: 600; margin-top: .75rem; }
        input, textarea, select { box-sizing: border-box; width: 100%; padding: .5rem; font: inherit; }
        textarea { min-height: 18rem; }
        button { padding: .5rem 1rem; margin-top: 1rem; cursor: pointer; }
        .row { display: flex; gap: 1rem; flex-wrap: wrap; }
        .row > * { flex: 1 1 12rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: .4rem; border-bottom: 1px solid #ddd; }
        .status { background: #e7f5e7; padding: .75rem; }
        .errors { background: #fdeaea; padding: .75rem; }
        .skip-link { position: absolute; left: -999px; }
        .skip-link:focus { left: 0; background: #fff; padding: .5rem; }
        :focus-visible { outline: 3px solid #0645ad; outline-offset: 2px; }
        img { max-width: 100%; height: auto; }
    </style>
</head>
<body>
    <a class="skip-link" href="#editor-content">Pular para o conteúdo</a>
    <header>
        <nav aria-label="Editor">
            <a href="{{ route('editor.posts.index') }}">Posts</a>
            <a href="{{ route('editor.posts.create') }}">Novo post</a>
            <a href="{{ route('home') }}">Ver blog</a>
            <form action="{{ route('editor.lock') }}" method="post" style="display:inline">
                @csrf
                <button type="submit">Bloquear editor</button>
            </form>
        </nav>
    </header>

    <main id="editor-content">
        @if (session('status'))
            <p class="status" role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div class="errors" role="alert">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
