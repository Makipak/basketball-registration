<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsPost extends Model
{
    protected $fillable = [
        'permalink', 'image_path', 'media_type', 'caption', 'posted_at', 'is_published',
    ];

    protected $casts = [
        'posted_at'    => 'datetime',
        'is_published' => 'boolean',
    ];

    /** https://www.instagram.com/p/CODE/ -> https://www.instagram.com/p/CODE/embed/ */
    public function embedUrl(): ?string
    {
        if (preg_match('#instagram\.com/(p|reel|tv)/([A-Za-z0-9_-]+)#', $this->permalink, $m)) {
            return "https://www.instagram.com/{$m[1]}/{$m[2]}/embed/";
        }

        return null;
    }

    /** Bentuk yang sama persis dengan interface InstagramPost di welcome.tsx */
    public function toFeed(): array
    {
        $hasImage = filled($this->image_path);

        return [
            'id'            => (string) $this->id,
            'media_type'    => $this->media_type,
            'media_url'     => $hasImage ? '/storage/' . $this->image_path : '',
            'thumbnail_url' => $hasImage ? '/storage/' . $this->image_path : null,
            // Tanpa gambar upload => frontend memakai embed resmi Instagram
            'embed_url'     => $hasImage ? null : $this->embedUrl(),
            'permalink'     => $this->permalink,
            'timestamp'     => $this->posted_at->toIso8601String(),
            'caption'       => $this->caption,
        ];
    }
}
