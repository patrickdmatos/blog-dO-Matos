<?php

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        if ($this->hasAccess($request)) {
            return redirect()->route('editor.posts.index');
        }

        return view('editor.unlock', [
            'configured' => filled(config('blog.editor.code_hash')),
        ]);
    }

    public function unlock(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'max:200'],
        ]);

        $ip = (string) $request->ip();
        $lockKey = 'blog-editor:lockout:'.$ip;

        if ($this->isLockedOut($lockKey)) {
            Log::warning('editor.unlock.blocked', ['ip' => $ip]);

            abort(429, 'Muitas tentativas. Aguarde alguns minutos antes de tentar novamente.');
        }

        $rateKey = 'blog-editor:attempts:'.$ip;
        $maxAttempts = max(1, (int) config('blog.editor.attempts_per_minute', 5));

        if (RateLimiter::tooManyAttempts($rateKey, $maxAttempts)) {
            Log::warning('editor.unlock.rate_limited', ['ip' => $ip]);

            abort(429, 'Muitas tentativas por minuto. Aguarde antes de tentar novamente.');
        }

        RateLimiter::hit($rateKey, 60);

        $hash = (string) config('blog.editor.code_hash');

        if ($hash === '' || ! Hash::check((string) $request->input('code'), $hash)) {
            $this->registerFailure($ip, $lockKey);
            Log::warning('editor.unlock.failed', ['ip' => $ip]);

            return back()
                ->withErrors(['code' => 'Código incorreto.'])
                ->onlyInput('code');
        }

        RateLimiter::clear($rateKey);
        Cache::forget('blog-editor:failures:'.$ip);
        Cache::forget($lockKey);

        // Evita fixação de sessão: novo ID e novo token CSRF ao desbloquear.
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        $request->session()->put((string) config('blog.editor.session_key', 'blog_editor'), [
            'permissions' => ['write'],
            'unlocked_at' => now()->timestamp,
            'last_activity' => now()->timestamp,
        ]);

        Log::info('editor.unlock.success', ['ip' => $ip]);

        // Sem redirect()->intended(): a URL guardada na sessão não é
        // confiável e poderia apontar para outro host.
        return redirect()->to(route('editor.posts.index'));
    }

    public function lock(Request $request): RedirectResponse
    {
        $request->session()->forget((string) config('blog.editor.session_key', 'blog_editor'));
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        Log::info('editor.lock', ['ip' => $request->ip()]);

        return redirect()->route('editor.unlock')->with('status', 'Editor bloqueado.');
    }

    private function hasAccess(Request $request): bool
    {
        $state = $request->session()->get((string) config('blog.editor.session_key', 'blog_editor'));

        return is_array($state)
            && in_array('write', $state['permissions'] ?? [], true)
            && now()->timestamp - (int) ($state['last_activity'] ?? 0)
                <= max(1, (int) config('blog.editor.idle_minutes', 30)) * 60;
    }

    private function isLockedOut(string $lockKey): bool
    {
        $until = Cache::get($lockKey);

        return is_int($until) && $until > now()->timestamp;
    }

    private function registerFailure(string $ip, string $lockKey): void
    {
        $failureKey = 'blog-editor:failures:'.$ip;
        $failures = (int) Cache::get($failureKey, 0) + 1;

        Cache::put($failureKey, $failures, now()->addHour());

        // Bloqueio progressivo: 5, 10, 20, 40 e 60 minutos.
        if ($failures % 5 === 0) {
            $tier = intdiv($failures, 5) - 1;
            $minutes = min(60, 5 * (2 ** max(0, $tier)));

            Cache::put($lockKey, now()->addMinutes($minutes)->timestamp, now()->addMinutes($minutes));

            Log::warning('editor.unlock.lockout', ['ip' => $ip, 'minutes' => $minutes]);
        }
    }
}
