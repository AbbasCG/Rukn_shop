<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Products in Excel: export everything, edit prices / stock / texts or add
 * rows, import again. The import is first turned into a plan (what changes,
 * what is new, what is wrong) for the admin to check; nothing is saved
 * until the admin confirms, and nothing at all when a row has an error.
 *
 * Sheet "Products": one row per product (empty id = new product).
 * Sheet "Variants": stock and price of each existing size/colour.
 */
class ProductSpreadsheet
{
    public const PRODUCT_COLUMNS = ['id', 'name', 'category', 'price', 'stock', 'active', 'short_description', 'long_description', 'image_url', 'slug'];

    public const VARIANT_COLUMNS = ['variant_id', 'product_id', 'product', 'size', 'color', 'stock', 'price'];

    public const MAX_ROWS = 2000;

    // ---- Export ----

    public static function export(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'rukn-products-') . '.xlsx';
        $bold = (new Style())->withFontBold(true);

        $writer = new Writer();
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Products');
        $writer->addRow(Row::fromValuesWithStyle(self::PRODUCT_COLUMNS, $bold));

        $products = Product::with(['category', 'variants'])->orderBy('id')->get();
        foreach ($products as $product) {
            $writer->addRow(Row::fromValues([
                $product->id,
                $product->baseText('name'),
                $product->category?->name,
                (float) $product->price,
                (int) $product->stock,
                $product->is_active ? 'yes' : 'no',
                (string) $product->baseText('short_description'),
                (string) $product->baseText('long_description'),
                (string) $product->image_url,
                $product->slug,
            ]));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName('Variants');
        $writer->addRow(Row::fromValuesWithStyle(self::VARIANT_COLUMNS, $bold));
        foreach ($products as $product) {
            foreach ($product->variants as $variant) {
                $writer->addRow(Row::fromValues([
                    $variant->id,
                    $product->id,
                    $product->baseText('name'),
                    (string) $variant->size,
                    $variant->color_key ? $product->colorName($variant->color_key, 'nl') : '',
                    (int) $variant->stock,
                    $variant->price !== null ? (float) $variant->price : '',
                ]));
            }
        }

        $writer->close();

        return $path;
    }

    // ---- Import: read and plan ----

    /**
     * @return array{products: list<array>, variants: list<array>, errors: list<string>, warnings: list<string>}
     */
    public static function plan(string $path): array
    {
        $plan = ['products' => [], 'variants' => [], 'errors' => [], 'warnings' => []];

        try {
            $sheets = self::read($path);
        } catch (\Throwable $e) {
            $plan['errors'][] = __('product_import.errors.unreadable');

            return $plan;
        }

        // Not our layout (another shop's export, a supplier list): let the AI
        // map the sheets and columns, then check everything as usual.
        if (! self::recognised($sheets) && ($mapping = app(\App\Support\Ai\ColumnMapper::class)->map(self::named($sheets), (string) md5_file($path)))) {
            $sheets = self::remap($sheets, $mapping);
            $plan['warnings'][] = __('product_import.ai_mapped', [
                'columns' => collect($mapping['products']['columns'])->map(fn ($to, $from) => "$from → $to")->implode(', '),
            ]);
        }

        $productRows = $sheets['products'] ?? null;
        if ($productRows === null) {
            $plan['errors'][] = __('product_import.errors.no_products_sheet');

            return $plan;
        }
        if (count($productRows) + count($sheets['variants'] ?? []) > self::MAX_ROWS) {
            $plan['errors'][] = __('product_import.errors.too_many', ['max' => self::MAX_ROWS]);

            return $plan;
        }

        $categories = Category::all();
        $products = Product::with('variants')->get()->keyBy('id');
        $slugsInFile = [];

        foreach ($productRows as $line => $row) {
            $where = __('product_import.row', ['sheet' => 'Products', 'row' => $line]);
            $id = self::int($row['id'] ?? null);
            $product = $id ? $products->get($id) : null;

            if ($id && ! $product) {
                $plan['errors'][] = "{$where}: " . __('product_import.errors.unknown_product', ['id' => $id]);
                continue;
            }

            $values = [];
            $name = trim((string) ($row['name'] ?? ''));
            if ($name !== '') {
                $values['name'] = Str::limit($name, 255, '');
            } elseif (! $product) {
                $plan['errors'][] = "{$where}: " . __('product_import.errors.name_required');
                continue;
            }

            $categoryText = trim((string) ($row['category'] ?? ''));
            if ($categoryText !== '') {
                $category = self::findCategory($categories, $categoryText);
                if (! $category) {
                    $plan['errors'][] = "{$where}: " . __('product_import.errors.unknown_category', ['category' => $categoryText]);
                    continue;
                }
                $values['category_id'] = $category->id;
            } elseif (! $product) {
                $plan['errors'][] = "{$where}: " . __('product_import.errors.category_required');
                continue;
            }

            foreach (['price' => 'float', 'stock' => 'int'] as $field => $type) {
                $raw = $row[$field] ?? null;
                if ($raw === null || $raw === '') {
                    if (! $product && $field === 'price') {
                        $plan['errors'][] = "{$where}: " . __('product_import.errors.price_required');
                        continue 2;
                    }
                    continue;
                }
                $number = $type === 'float' ? self::float($raw) : self::int($raw);
                if ($number === null || $number < 0) {
                    $plan['errors'][] = "{$where}: " . __('product_import.errors.bad_number', ['field' => $field, 'value' => (string) $raw]);
                    continue 2;
                }
                $values[$field] = $number;
            }
            // Products in sizes/colours: stock is the sum of the variants.
            if ($product && $product->variants->isNotEmpty()) {
                unset($values['stock']);
            }

            $active = self::bool($row['active'] ?? null);
            if ($active !== null) {
                $values['is_active'] = $active;
            } elseif (filled($row['active'] ?? null)) {
                $plan['errors'][] = "{$where}: " . __('product_import.errors.bad_active', ['value' => (string) $row['active']]);
                continue;
            }

            foreach (['short_description', 'long_description'] as $field) {
                if (array_key_exists($field, $row) && $row[$field] !== null) {
                    $values[$field] = (string) $row[$field];
                }
            }
            if (! $product && blank($values['short_description'] ?? null)) {
                $values['short_description'] = $values['name'];
            }

            $image = trim((string) ($row['image_url'] ?? ''));
            // Unchanged (e.g. an internal storage path from the export): fine as it is.
            if ($product && $image === trim((string) $product->image_url)) {
                $image = '';
            }
            if ($image !== '') {
                if (! filter_var($image, FILTER_VALIDATE_URL) || ! Str::startsWith(Str::lower($image), ['https://', 'http://'])) {
                    $plan['errors'][] = "{$where}: " . __('product_import.errors.bad_image', ['value' => $image]);
                    continue;
                }
                $values['image_url'] = $image;
            }

            $slug = Str::slug((string) ($row['slug'] ?? ''));
            if ($slug !== '') {
                $taken = Product::where('slug', $slug)->when($product, fn ($q) => $q->whereKeyNot($product->id))->exists();
                if ($taken || in_array($slug, $slugsInFile, true)) {
                    $plan['errors'][] = "{$where}: " . __('product_import.errors.slug_taken', ['slug' => $slug]);
                    continue;
                }
                $values['slug'] = $slug;
                $slugsInFile[] = $slug;
            }

            if ($product) {
                $changes = self::changes($product, $values);
                if ($changes) {
                    $plan['products'][] = ['action' => 'update', 'id' => $product->id, 'name' => $product->name, 'values' => $values, 'changes' => $changes];
                }
            } else {
                // A new product without a photo stays hidden until it has one.
                if (($values['is_active'] ?? true) && blank($values['image_url'] ?? null)) {
                    $values['is_active'] = false;
                    $plan['warnings'][] = "{$where}: " . __('product_import.warnings.hidden_without_photo', ['name' => $values['name']]);
                }
                $values += ['stock' => 0, 'is_active' => true];
                $plan['products'][] = ['action' => 'create', 'id' => null, 'name' => $values['name'], 'values' => $values, 'changes' => []];
            }
        }

        foreach ($sheets['variants'] ?? [] as $line => $row) {
            $where = __('product_import.row', ['sheet' => 'Variants', 'row' => $line]);
            $id = self::int($row['variant_id'] ?? null);
            $variant = $id ? $products->flatMap->variants->firstWhere('id', $id) : null;
            if (! $variant) {
                $plan['errors'][] = "{$where}: " . __('product_import.errors.unknown_variant', ['id' => (string) ($row['variant_id'] ?? '')]);
                continue;
            }

            $values = [];
            $stock = $row['stock'] ?? null;
            if ($stock !== null && $stock !== '') {
                $number = self::int($stock);
                if ($number === null || $number < 0) {
                    $plan['errors'][] = "{$where}: " . __('product_import.errors.bad_number', ['field' => 'stock', 'value' => (string) $stock]);
                    continue;
                }
                $values['stock'] = $number;
            }
            $price = $row['price'] ?? null;
            if ($price === null || $price === '') {
                $values['price'] = null;   // empty: the product price
            } else {
                $number = self::float($price);
                if ($number === null || $number < 0) {
                    $plan['errors'][] = "{$where}: " . __('product_import.errors.bad_number', ['field' => 'price', 'value' => (string) $price]);
                    continue;
                }
                $values['price'] = $number;
            }

            $changes = self::changes($variant, $values);
            if ($changes) {
                $product = $products->get($variant->product_id);
                $plan['variants'][] = [
                    'id' => $variant->id,
                    'name' => $product->name . ' (' . $variant->setRelation('product', $product)->label('nl') . ')',
                    'values' => $values,
                    'changes' => $changes,
                ];
            }
        }

        return $plan;
    }

    // ---- Import: apply ----

    /** @return array{created: int, updated: int, variants: int} */
    public static function apply(array $plan): array
    {
        if ($plan['errors']) {
            throw new \RuntimeException('A plan with errors cannot be applied.');
        }

        return DB::transaction(function () use ($plan) {
            $created = $updated = $variants = 0;

            foreach ($plan['products'] as $item) {
                $values = $item['values'];
                if ($item['action'] === 'create') {
                    $values['slug'] ??= Product::uniqueSlug($values['name']);
                    Product::create($values);
                    $created++;
                    continue;
                }

                $product = Product::lockForUpdate()->find($item['id']);
                if (! $product) {
                    continue;
                }
                // Same 30-day rule bookkeeping as the product form.
                if (isset($values['price']) && (float) $values['price'] > (float) $product->price) {
                    $product->regular_price_raised_at = now();
                }
                $product->fill($values)->save();
                $updated++;
            }

            $touched = [];
            foreach ($plan['variants'] as $item) {
                $variant = ProductVariant::with('product')->lockForUpdate()->find($item['id']);
                if (! $variant) {
                    continue;
                }
                if (array_key_exists('price', $item['values']) && $item['values']['price'] !== null
                    && (float) $item['values']['price'] > $variant->regularPrice()) {
                    $variant->product->forceFill(['regular_price_raised_at' => now()])->saveQuietly();
                }
                $variant->fill($item['values'])->save();
                $touched[$variant->product_id] = $variant->product;
                $variants++;
            }
            foreach ($touched as $product) {
                $product->syncStockFromVariants();
            }

            return compact('created', 'updated', 'variants');
        });
    }

    // ---- Helpers ----

    /** Our own layout: a products sheet with at least a name or id column. */
    private static function recognised(array $sheets): bool
    {
        if (! isset($sheets['products'])) {
            return false;
        }
        $first = $sheets['products'] ? reset($sheets['products']) : null;

        return $first === null || array_intersect(['id', 'name'], array_keys((array) $first)) !== [];
    }

    /** Sheets by their name in the file (for the AI). */
    private static function named(array $sheets): array
    {
        return collect($sheets)->mapWithKeys(fn ($rows, $key) => [str_starts_with($key, 'other:') ? substr($key, 6) : $key => $rows])->all();
    }

    /** Rename the mapped sheets' columns to ours; unmapped columns are dropped. */
    private static function remap(array $sheets, array $mapping): array
    {
        $named = self::named($sheets);
        $result = [];
        foreach (['products', 'variants'] as $kind) {
            if (! isset($mapping[$kind])) {
                continue;
            }
            $result[$kind] = array_map(function (array $row) use ($mapping, $kind) {
                $out = [];
                foreach ($mapping[$kind]['columns'] as $from => $to) {
                    $out[$to] = $row[$from] ?? null;
                }

                return $out;
            }, $named[$mapping[$kind]['sheet']] ?? []);
        }

        return $result;
    }

    /** @return array<string, array<int, array<string, mixed>>> sheet key => [excel row number => [column => value]] */
    private static function read(string $path): array
    {
        $reader = new Reader();
        $reader->open($path);
        $sheets = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            $key = match (Str::lower(trim($sheet->getName()))) {
                'products', 'producten', 'المنتجات' => 'products',
                'variants', 'varianten', 'المقاسات' => 'variants',
                // Other sheets are kept for the AI column mapping (another layout).
                default => 'other:' . trim($sheet->getName()),
            };

            $headers = null;
            $rows = [];
            foreach ($sheet->getRowIterator() as $number => $row) {
                $cells = array_map(fn ($value) => $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value, $row->toArray());
                if ($headers === null) {
                    $headers = array_map(fn ($h) => Str::snake(trim((string) $h)), $cells);
                    continue;
                }
                if (! array_filter($cells, fn ($v) => $v !== null && $v !== '')) {
                    continue;   // empty line
                }
                $rows[$number] = array_combine($headers, array_pad(array_slice($cells, 0, count($headers)), count($headers), null));
            }
            $sheets[$key] = $rows;
        }
        $reader->close();

        return $sheets;
    }

    private static function changes($model, array $values): array
    {
        $changes = [];
        foreach ($values as $field => $new) {
            // Products: compare with the Dutch base text, not the admin's language.
            $old = $model instanceof Product && in_array($field, Product::TEXT_FIELDS, true) ? $model->baseText($field) : $model->getAttribute($field);
            $same = match (true) {
                is_float($new) || in_array($field, ['price'], true) => $old !== null && $new !== null && round((float) $old, 2) === round((float) $new, 2) || ($old === null && $new === null),
                is_int($new) => (int) $old === $new,
                is_bool($new) => (bool) $old === $new,
                default => (string) $old === (string) $new,
            };
            if (! $same) {
                $changes[$field] = ['from' => $old, 'to' => $new];
            }
        }

        return $changes;
    }

    private static function findCategory($categories, string $text): ?Category
    {
        $needle = Str::lower($text);

        return $categories->first(fn (Category $c) => Str::lower((string) $c->name) === $needle
            || Str::lower((string) $c->slug) === $needle
            || collect($c->name_translations ?? [])->contains(fn ($n) => Str::lower((string) $n) === $needle));
    }

    private static function float($value): ?float
    {
        if (is_int($value) || is_float($value)) {
            return round((float) $value, 2);
        }
        $text = str_replace(['€', ' ', "\u{00A0}"], '', trim((string) $value));
        // "49,95" and "1.049,95" (Dutch) as well as "1,049.95".
        if (preg_match('/^\d{1,3}(\.\d{3})*(,\d+)?$/', $text) || preg_match('/^\d+,\d+$/', $text)) {
            $text = str_replace(['.', ','], ['', '.'], $text);
        } else {
            $text = str_replace(',', '', $text);
        }

        return is_numeric($text) ? round((float) $text, 2) : null;
    }

    private static function int($value): ?int
    {
        if (is_int($value)) {
            return $value;
        }
        if (is_float($value)) {
            return floor($value) === $value ? (int) $value : null;
        }
        $text = trim((string) $value);

        return $text !== '' && ctype_digit($text) ? (int) $text : null;
    }

    private static function bool($value): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_bool($value)) {
            return $value;
        }

        return match (Str::lower(trim((string) $value))) {
            'yes', 'ja', 'y', 'j', '1', 'true', 'نعم', 'active', 'actief' => true,
            'no', 'nee', 'n', '0', 'false', 'لا', 'hidden', 'verborgen' => false,
            default => null,
        };
    }
}
