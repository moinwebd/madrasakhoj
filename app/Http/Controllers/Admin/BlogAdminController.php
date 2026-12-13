<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Support\AdminLog;
use Illuminate\Http\Request;

class BlogAdminController extends Controller
{
    public function index()
    {
        $posts = BlogPost::latest('updated_at')->paginate(20);

        return view('admin.blog.index', compact('posts'));
    }

    public function create()
    {
        return view('admin.blog.form', ['post' => new BlogPost]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = BlogPost::uniqueSlug($data['slug'] ?: $data['title']);
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        $post = BlogPost::create($data);
        AdminLog::record('blog.create', $post, 'ব্লগ পোস্ট তৈরি: '.$post->title);

        return redirect()->route('admin.blog.index')->with('success', __('ui.admin.blog_saved'));
    }

    public function edit(BlogPost $post)
    {
        return view('admin.blog.form', compact('post'));
    }

    public function update(Request $request, BlogPost $post)
    {
        $data = $this->validated($request);
        $data['slug'] = BlogPost::uniqueSlug($data['slug'] ?: $data['title'], $post->id);
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        $post->update($data);
        AdminLog::record('blog.update', $post, 'ব্লগ পোস্ট হালনাগাদ: '.$post->title);

        return redirect()->route('admin.blog.index')->with('success', __('ui.admin.blog_saved'));
    }

    public function destroy(BlogPost $post)
    {
        AdminLog::record('blog.delete', $post, 'ব্লগ পোস্ট মোছা: '.$post->title);
        $post->delete();

        return redirect()->route('admin.blog.index')->with('success', __('ui.admin.blog_deleted'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9-]+$/'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['required', 'string', 'max:50000'],
            'status' => ['required', 'in:draft,published'],
            'published_at' => ['nullable', 'date'],
        ]);
    }
}
