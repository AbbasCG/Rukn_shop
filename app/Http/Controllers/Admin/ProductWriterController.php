<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Support\Ai\ProductWriter;
use App\Support\Ai\ProductWriterException;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * "Write it for me" on the product form: notes + photos in, texts out.
 * The texts only fill the form; the owner reviews and saves them.
 */
class ProductWriterController extends Controller
{
    /** Photos are scaled down to this long edge before they are sent (enough for the model, cheaper). */
    private const IMAGE_EDGE = 1280;

    public function store(Request $request, ProductWriter $writer): JsonResponse
    {
        abort_unless(ProductWriter::enabled(), 404);

        $validated = $request->validate([
            // write: all languages from the notes; complete: the missing languages from the written ones.
            'mode' => ['required', 'in:write,complete'],
            'notes' => ['required_if:mode,write', 'nullable', 'string', 'min:3', 'max:2000'],
            'texts' => ['required_if:mode,complete', 'nullable', 'array'],
            'texts.*.name' => ['nullable', 'string', 'max:255'],
            'texts.*.short_description' => ['nullable', 'string', 'max:5000'],
            'texts.*.long_description' => ['nullable', 'string', 'max:20000'],
            'texts.*.specifications' => ['nullable', 'array', 'max:30'],
            'texts.*.specifications.*.key' => ['nullable', 'string', 'max:100'],
            'texts.*.specifications.*.value' => ['nullable', 'string', 'max:1000'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'images' => ['nullable', 'array', 'max:' . ProductWriter::MAX_IMAGES],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
        ]);

        $texts = array_intersect_key($validated['texts'] ?? [], array_flip(ProductWriter::LANGUAGES));
        if ($validated['mode'] === 'complete') {
            $written = array_filter($texts, fn ($t) => ProductWriter::isWritten($t));
            if ($written === [] || count($written) === count(ProductWriter::LANGUAGES)) {
                return response()->json(['message' => __('ai.writer.errors.nothing_to_complete')], 422);
            }
        }

        // Cost guard: a fixed number of AI requests per day for the whole admin panel.
        $key = 'ai-requests:' . now()->toDateString();
        $used = (int) Cache::get($key, 0);
        if ($used >= (int) config('services.anthropic.daily_limit')) {
            return response()->json(['message' => __('ai.writer.errors.daily_limit')], 429);
        }
        Cache::put($key, $used + 1, now()->endOfDay());

        $images = [];
        foreach ($request->file('images', []) as $file) {
            $images[] = $this->prepare((string) file_get_contents($file->getRealPath()));
        }
        // On the edit page, the product's saved photos count too.
        if (! empty($validated['product_id']) && count($images) < ProductWriter::MAX_IMAGES) {
            $paths = Product::find($validated['product_id'])?->images()->orderByDesc('is_primary')->pluck('path') ?? collect();
            foreach ($paths->take(ProductWriter::MAX_IMAGES - count($images)) as $path) {
                $bytes = rescue(fn () => Media::disk()->get($path), null, false);
                if ($bytes) {
                    $images[] = $this->prepare($bytes);
                }
            }
        }
        $images = array_values(array_filter($images));

        $category = ! empty($validated['category_id'])
            ? Category::find($validated['category_id'])?->name
            : null;

        try {
            $result = $validated['mode'] === 'write'
                ? $writer->write((string) $validated['notes'], $category, $images)
                : $writer->complete($texts, $category, $images, (string) ($validated['notes'] ?? ''));
        } catch (ProductWriterException $e) {
            $code = in_array($e->getMessage(), ['busy', 'refused', 'unreadable', 'nothing_to_complete'], true) ? $e->getMessage() : 'failed';

            return response()->json(['message' => __('ai.writer.errors.' . $code)], 502);
        }

        return response()->json($result);
    }

    /**
     * Scale a photo down to IMAGE_EDGE and re-encode it as JPEG.
     *
     * @return array{data: string, mediaType: string}|null
     */
    private function prepare(string $bytes): ?array
    {
        $image = @imagecreatefromstring($bytes);
        if ($image === false) {
            return null;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, self::IMAGE_EDGE / max($width, $height));
        if ($scale < 1) {
            $resized = imagescale($image, (int) round($width * $scale), (int) round($height * $scale));
            imagedestroy($image);
            $image = $resized;
        }

        ob_start();
        imagejpeg($image, null, 85);
        $jpeg = (string) ob_get_clean();
        imagedestroy($image);

        return ['data' => base64_encode($jpeg), 'mediaType' => 'image/jpeg'];
    }
}
