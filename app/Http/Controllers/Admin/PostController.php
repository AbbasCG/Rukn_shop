<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\Product;
use App\Support\Ai\Ai;
use App\Support\Ai\AiException;
use App\Support\Ai\AiUsage;
use App\Support\Ai\ArticleWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Blog articles: list, write (with AI), publish, delete. */
class PostController extends Controller
{
    public function index(): View
    {
        $posts = Post::orderByRaw('published_at is null desc')->latest('published_at')->latest('id')->paginate(20);

        return view('admin.posts.index', compact('posts'));
    }

    public function create(): View
    {
        return view('admin.posts.edit', ['post' => new Post(), 'products' => $this->products()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $post = Post::create($this->validated($request));

        return redirect()->to(r('admin.posts.edit', $post))->with('success', __('ai_tools.blog.saved'));
    }

    public function edit(string $locale, Post $post): View
    {
        return view('admin.posts.edit', ['post' => $post, 'products' => $this->products()]);
    }

    public function update(Request $request, string $locale, Post $post): RedirectResponse
    {
        $post->update($this->validated($request, $post));

        return redirect()->to(r('admin.posts.edit', $post))->with('success', __('ai_tools.blog.saved'));
    }

    public function destroy(string $locale, Post $post): RedirectResponse
    {
        $post->delete();

        return redirect()->to(r('admin.posts.index'))->with('success', __('ai_tools.blog.deleted'));
    }

    /** AI: a full article in three languages from a topic (fills the form, nothing is saved). */
    public function write(Request $request, ArticleWriter $writer): JsonResponse
    {
        abort_unless(Ai::enabled(), 404);
        $validated = $request->validate([
            'topic' => ['required', 'string', 'min:3', 'max:500'],
            'keywords' => ['nullable', 'string', 'max:300'],
        ]);
        if (! AiUsage::consume()) {
            return response()->json(['message' => __('ai.writer.errors.daily_limit')], 429);
        }

        try {
            $article = $writer->write($validated['topic'], $validated['keywords'] ?? null);
        } catch (AiException $e) {
            $code = in_array($e->getMessage(), ['busy', 'refused', 'unreadable'], true) ? $e->getMessage() : 'failed';

            return response()->json(['message' => __('ai.writer.errors.' . $code)], 502);
        }

        // Keep only products that exist and are for sale.
        $article['product_ids'] = Product::where('is_active', true)->whereIn('id', $article['product_ids'])->pluck('id')
            ->sortBy(fn ($id) => array_search($id, $article['product_ids'], true))->values()->map(fn ($id) => (string) $id)->all();

        return response()->json($article + ['message' => __('ai_tools.blog.written')]);
    }

    private function products()
    {
        return Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'translations']);
    }

    private function validated(Request $request, ?Post $post = null): array
    {
        $request->merge(['slug' => Str::slug((string) ($request->input('slug') ?: $request->input('title.nl')))]);

        $data = $request->validate([
            'slug' => ['required', 'string', 'max:120', Rule::unique('posts', 'slug')->ignore($post?->id)],
            'title.nl' => ['required', 'string', 'max:150'],
            'title.en' => ['nullable', 'string', 'max:150'],
            'title.ar' => ['nullable', 'string', 'max:150'],
            'excerpt.*' => ['nullable', 'string', 'max:300'],
            'body.nl' => ['required', 'string', 'max:20000'],
            'body.en' => ['nullable', 'string', 'max:20000'],
            'body.ar' => ['nullable', 'string', 'max:20000'],
            'product_ids' => ['nullable', 'array', 'max:4'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'published' => ['nullable', 'boolean'],
        ]);

        $clean = fn (array $values) => collect(Post::LOCALES)->mapWithKeys(fn ($l) => [$l => trim((string) ($values[$l] ?? ''))])->filter()->all();

        return [
            'slug' => $data['slug'],
            'title' => $clean($data['title'] ?? []),
            'excerpt' => $clean($data['excerpt'] ?? []) ?: null,
            'body' => $clean($data['body'] ?? []),
            'product_ids' => array_values(array_map('intval', $data['product_ids'] ?? [])) ?: null,
            'published_at' => $request->boolean('published') ? ($post?->published_at ?? now()) : null,
        ];
    }
}
