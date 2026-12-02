<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The public blog: published articles only (admins can preview drafts). */
class BlogController extends Controller
{
    public function index(): View
    {
        $posts = Post::published()->latest('published_at')->paginate(9);

        return view('blog.index', compact('posts'));
    }

    public function show(Request $request, string $locale, Post $post): View
    {
        abort_unless($post->isPublished() || $request->user()?->isAdmin() || $request->user()?->canManage('newsletter'), 404);

        $more = Post::published()->whereKeyNot($post->id)->latest('published_at')->take(3)->get();

        return view('blog.show', ['post' => $post, 'products' => $post->products(), 'more' => $more]);
    }
}
