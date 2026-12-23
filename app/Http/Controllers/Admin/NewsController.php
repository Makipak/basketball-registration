<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewsPost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class NewsController extends Controller
{
    private const IG_URL_REGEX = '#^https://(www\.)?instagram\.com/(p|reel|tv)/[A-Za-z0-9_-]+/?(\?.*)?$#';

    public function index()
    {
        return Inertia::render('Admin/News', [
            'posts' => NewsPost::orderByDesc('posted_at')->get()->map(fn ($p) => [
                'id'           => $p->id,
                'permalink'    => $p->permalink,
                'image_url'    => $p->image_path ? '/storage/' . $p->image_path : null,
                'media_type'   => $p->media_type,
                'caption'      => $p->caption,
                'posted_at'    => $p->posted_at->format('Y-m-d'),
                'is_published' => $p->is_published,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'permalink'  => ['required', 'url', 'regex:' . self::IG_URL_REGEX],
            'image'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'media_type' => ['required', 'in:IMAGE,VIDEO,CAROUSEL_ALBUM'],
            'caption'    => ['nullable', 'string', 'max:500'],
            'posted_at'  => ['required', 'date'],
        ], [
            'permalink.regex' => 'Link harus berupa postingan Instagram (instagram.com/p/..., /reel/..., atau /tv/...).',
        ]);

        NewsPost::create([
            'permalink'  => $data['permalink'],
            'image_path' => $request->hasFile('image') ? $request->file('image')->store('news', 'public') : null,
            'media_type' => $data['media_type'],
            'caption'    => $data['caption'] ?? null,
            'posted_at'  => $data['posted_at'],
        ]);

        return back()->with('message', 'Berita berhasil ditambahkan!');
    }

    // Dipakai untuk edit (via POST + _method=PUT karena ada file) dan toggle publish
    public function update(Request $request, NewsPost $news)
    {
        $data = $request->validate([
            'permalink'    => ['sometimes', 'url', 'regex:' . self::IG_URL_REGEX],
            'image'        => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'media_type'   => ['sometimes', 'in:IMAGE,VIDEO,CAROUSEL_ALBUM'],
            'caption'      => ['nullable', 'string', 'max:500'],
            'posted_at'    => ['sometimes', 'date'],
            'is_published' => ['sometimes', 'boolean'],
        ], [
            'permalink.regex' => 'Link harus berupa postingan Instagram (instagram.com/p/..., /reel/..., atau /tv/...).',
        ]);

        if ($request->hasFile('image')) {
            if ($news->image_path) {
                Storage::disk('public')->delete($news->image_path);
            }
            $data['image_path'] = $request->file('image')->store('news', 'public');
        }
        unset($data['image']);

        $news->update($data);

        return back()->with('message', 'Berita diperbarui!');
    }

    public function destroy(NewsPost $news)
    {
        if ($news->image_path) {
            Storage::disk('public')->delete($news->image_path);
        }
        $news->delete();

        return back()->with('message', 'Berita dihapus!');
    }
}
