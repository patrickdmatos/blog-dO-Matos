@extends('editor.layout')

@section('title', 'Desbloquear editor')

@section('content')
    <h1>Desbloquear editor</h1>
    <p>Digite o código de acesso para escrever no blog.</p>

    @unless ($configured)
        <p class="errors" role="alert">O código de acesso ainda não foi configurado no ambiente.</p>
    @endunless

    <form action="{{ route('editor.unlock.store') }}" method="post">
        @csrf
        <label for="code">Código de acesso</label>
        <input id="code" name="code" type="password" autocomplete="current-password" required autofocus>
        <button type="submit">Entrar</button>
    </form>
@endsection
