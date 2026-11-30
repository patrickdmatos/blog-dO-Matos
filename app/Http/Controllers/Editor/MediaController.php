<?php

namespace App\Http\Controllers\Editor;

use App\Http\Controllers\Controller;
use App\Models\Media;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class MediaController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $maxKb = max(1, (int) config('blog.editor.max_upload_kb', 5120));

        $data = $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpeg,png,webp,gif', 'max:'.$maxKb],
            'alt' => ['required', 'string', 'max:300'],
        ], [
            'image.required' => 'Escolha uma imagem.',
            'alt.required' => 'Descreva a imagem para quem usa leitor de tela.',
        ]);

        $file = $request->file('image');
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());

        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return back()->withErrors(['image' => 'Formato de imagem não aceito.']);
        }

        $name = Str::random(24).'.'.$extension;
        $directory = (string) config('blog.media.directory');
        File::ensureDirectoryExists($directory, 0755, true);

        $originalName = (string) $file->getClientOriginalName();
        $mime = (string) $file->getMimeType();
        $size = (int) $file->getSize();

        $file->move($directory, $name);

        $path = rtrim((string) config('blog.media.url_prefix'), '/').'/'.$name;

        Media::create([
            'path' => $path,
            'alt' => trim((string) $data['alt']),
            'original_name' => $originalName,
            'mime' => $mime,
            'size' => $size,
        ]);

        return back()->withInput([
            'cover_path' => $path,
            'cover_alt' => trim((string) $data['alt']),
        ])->with('status', 'Imagem enviada. Ela já está pronta para usar como capa.');
    }
}
