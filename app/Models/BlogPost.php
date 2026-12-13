<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BlogPost extends Model
{
    protected $fillable = ['title', 'slug', 'excerpt', 'body', 'status', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];

    public function scopePublished($query)
    {
        return $query->where('status', 'published')->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'post';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /**
     * Safe mini-markup: blank line = paragraph, "## " = heading,
     * [text](/path) = internal link. Everything else is escaped.
     */
    public function renderBody(): string
    {
        // Editor-written posts store HTML — sanitize and render.
        if (preg_match('/<(p|h2|h3|ul|ol|blockquote|strong|em)(\s|\/?>)/i', $this->body)) {
            return \App\Support\HtmlSanitizer::sanitize($this->body);
        }

        $html = '';
        foreach (preg_split('/\R{2,}/', trim($this->body)) as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }
            if (str_starts_with($block, '## ')) {
                $html .= '<h2>'.e(trim(substr($block, 3))).'</h2>';
                continue;
            }
            $text = e($block);
            $text = preg_replace_callback('/\[([^\]]+)\]\((\/[^\s)]*)\)/', fn ($m) => '<a href="'.e($m[2]).'">'.$m[1].'</a>', $text);
            $html .= '<p>'.nl2br($text).'</p>';
        }

        return $html;
    }
}
