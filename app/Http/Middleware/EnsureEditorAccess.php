<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exige a permissão de escrita concedida no desbloqueio do editor.
 *
 * A permissão "write" equivale a controle total do conteúdo publicado:
 * criar, editar e excluir posts. Nunca confie apenas em esconder o botão
 * no front; toda rota do editor passa por aqui.
 */
class EnsureEditorAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('blog.editor.session_key', 'blog_editor');
        $state = $request->session()->get($key);

        if (! is_array($state) || ! in_array('write', $state['permissions'] ?? [], true)) {
            return $this->deny($request);
        }

        $lastActivity = (int) ($state['last_activity'] ?? 0);
        $idleSeconds = max(1, (int) config('blog.editor.idle_minutes', 30)) * 60;

        if ($lastActivity === 0 || now()->timestamp - $lastActivity > $idleSeconds) {
            $request->session()->forget($key);
            $request->session()->regenerateToken();

            return $this->deny($request, 'Sua sessão do editor expirou. Digite o código novamente.');
        }

        // Renova a janela de inatividade a cada requisição autenticada.
        $request->session()->put($key.'.last_activity', now()->timestamp);

        return $next($request);
    }

    private function deny(Request $request, ?string $message = null): Response
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message ?? 'Acesso ao editor não autorizado.'], 403);
        }

        return redirect()
            ->route('editor.unlock')
            ->withErrors(['code' => $message ?? 'Digite o código de acesso para entrar no editor.'])
            ->setStatusCode(302);
    }
}
