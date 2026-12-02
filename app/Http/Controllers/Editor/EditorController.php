<?php

namespace App\Http\Controllers\Editor;

use App\Blog\ContentRepository;
use App\Editor\PostWriter;
use App\Http\Controllers\Controller;
use App\Http\Requests\PostRequest;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class EditorController extends Controller
{
    public function __construct(
        private readonly PostWriter $writer,
        private readonly ContentRepository $content,
    ) {}

    public function index(): View
    {
        $posts = Post::query()
            ->with('tags')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        return view('editor.posts.index', ['posts' => $posts]);
    }

    public function create(): View
    {
        return view('editor.posts.form', ['post' => null]);
    }

    public function store(PostRequest $request): RedirectResponse
    {
        $post = $this->writer->create($request->validated());

        return redirect()
            ->route('editor.posts.edit', $post)
            ->with('status', $post->draft ? 'Rascunho criado.' : 'Post publicado.');
    }

    public function edit(Post $post): View
    {
        return view('editor.posts.form', ['post' => $post]);
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        $this->writer->update($post, $request->validated());

        return redirect()
            ->route('editor.posts.edit', $post)
            ->with('status', $post->draft ? 'Rascunho atualizado.' : 'Post atualizado.');
    }

    public function destroy(Post $post): RedirectResponse
    {
        $this->writer->delete($post);

        return redirect()->route('editor.posts.index')->with('status', 'Post excluído.');
    }

    public function preview(PostRequest $request): View
    {
        $post = $this->content->fromEditorData($request->validated());

        return view('editor.preview', ['post' => $post]);
    }
}
