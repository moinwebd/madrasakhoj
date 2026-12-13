<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;

class BlogController extends Controller
{
    public function index()
    {
        $posts = BlogPost::published()->latest('published_at')->paginate(12);

        return view('blog.index', compact('posts'));
    }

    public function show(string $slug)
    {
        $post = BlogPost::published()->where('slug', $slug)->firstOrFail();
        $recent = BlogPost::published()->where('id', '!=', $post->id)
            ->latest('published_at')->limit(5)->get();

        return view('blog.show', compact('post', 'recent'));
    }
}
