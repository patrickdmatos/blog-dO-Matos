<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class PostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $slug = trim((string) $this->input('slug'));

        if ($slug === '') {
            $slug = Str::slug((string) $this->input('title'));
        }

        $this->merge([
            'slug' => Str::limit($slug, 120, ''),
            'draft' => $this->boolean('draft'),
            'toc' => $this->boolean('toc'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $maxBody = max(1, (int) config('blog.editor.max_body_kb', 200)) * 1024;

        return [
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'published_at' => ['required', 'date_format:Y-m-d'],
            'tags' => ['nullable', 'string', 'max:300'],
            'draft' => ['boolean'],
            'toc' => ['boolean'],
            'cover_path' => ['nullable', 'string', 'max:255'],
            'cover_alt' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:'.$maxBody],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Informe o título do post.',
            'title.max' => 'O título pode ter no máximo 200 caracteres.',
            'slug.required' => 'Informe um slug (endereço do post).',
            'slug.regex' => 'O slug deve usar apenas letras minúsculas, números e hífens.',
            'slug.max' => 'O slug pode ter no máximo 120 caracteres.',
            'published_at.required' => 'Informe a data de publicação.',
            'published_at.date_format' => 'Use uma data no formato AAAA-MM-DD.',
            'body.required' => 'Escreva o conteúdo do post.',
            'body.max' => 'O conteúdo passou do limite de tamanho permitido.',
            'cover_alt.max' => 'O texto alternativo pode ter no máximo 300 caracteres.',
        ];
    }
}
