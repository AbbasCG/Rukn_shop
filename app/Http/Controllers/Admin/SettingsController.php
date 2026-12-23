<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ActivityLog;
use App\Support\ShopSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Admin → Settings: business details, shipping, contact and social links,
 * with a checklist of what is still missing before the shop can sell.
 */
class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings.edit', [
            'values' => ShopSettings::current(),
            'checklist' => ShopSettings::checklist(),
            'openSteps' => ShopSettings::openSteps(),
        ]);
    }

    public function update(Request $request)
    {
        $this->normalise($request);

        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:120'],
            'business_address' => ['nullable', 'string', 'max:255'],
            'business_kvk' => ['nullable', 'regex:/^\d{8}$/'],
            'business_vat_id' => ['nullable', 'regex:/^NL\d{9}B\d{2}$/'],
            'business_iban' => ['nullable', 'string', function ($attribute, $value, $fail) {
                if (! ShopSettings::validIban($value)) {
                    $fail(__('settings.errors.iban'));
                }
            }],
            'contact_email' => ['required', 'email', 'max:255'],
            'notify_emails' => ['required', 'array', 'max:10'],
            'notify_emails.*' => ['email', 'max:255'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:1000'],
            'shipping_flat_rate' => ['required', 'numeric', 'min:0', 'max:1000'],
            'shipping_free_threshold' => ['required', 'numeric', 'min:0', 'max:100000'],
            'delivery_days_min' => ['required', 'integer', 'min:0', 'max:60'],
            'delivery_days_max' => ['required', 'integer', 'gte:delivery_days_min', 'max:60'],
            'return_days' => ['required', 'integer', 'min:14', 'max:365'],
            'cod_enabled' => ['required', 'boolean'],
            'social_instagram' => ['nullable', 'url:https', 'max:255'],
            'social_facebook' => ['nullable', 'url:https', 'max:255'],
            'social_x' => ['nullable', 'url:https', 'max:255'],
            'social_tiktok' => ['nullable', 'url:https', 'max:255'],
        ], [
            'business_kvk.regex' => __('settings.errors.kvk'),
            'business_vat_id.regex' => __('settings.errors.vat_id'),
            'notify_emails.*.email' => __('settings.errors.notify_emails'),
            'return_days.min' => __('settings.errors.return_days'),
            'delivery_days_max.gte' => __('settings.errors.delivery_days'),
            'url' => __('settings.errors.url'),
        ], collect(ShopSettings::FIELDS)->map(fn ($field, $key) => __('settings.fields.' . $key))->all());

        $changed = ShopSettings::save($data);
        if ($changed !== []) {
            // Which fields, not their values.
            ActivityLog::note('updated', 'settings', Str::limit(implode(', ', array_map(fn ($field) => __('settings.fields.' . $field), $changed)), 180));
        }

        return redirect(r('admin.settings.edit'))->with('success', __('settings.saved'));
    }

    /** Forgive spaces, lower case and decimal commas. */
    private function normalise(Request $request): void
    {
        $text = fn (string $key) => is_scalar($request->input($key)) ? trim((string) $request->input($key)) : '';
        $compact = fn (string $key) => strtoupper(preg_replace('/[\s.]+/', '', $text($key))) ?: null;
        $amount = fn (string $key) => str_replace(',', '.', $text($key));

        $request->merge([
            'business_kvk' => $compact('business_kvk'),
            'business_vat_id' => $compact('business_vat_id'),
            'business_iban' => $compact('business_iban'),
            'shipping_flat_rate' => $amount('shipping_flat_rate'),
            'shipping_free_threshold' => $amount('shipping_free_threshold'),
            'notify_emails' => array_values(array_unique(preg_split('/[\s,;]+/', $text('notify_emails'), -1, PREG_SPLIT_NO_EMPTY))),
        ]);
    }
}
