{{-- Shared fields of the create and edit forms, with a live preview of what the customer sees. --}}
@php
    $intlLocale = ['nl' => 'nl-NL', 'ar' => 'ar-u-nu-latn'][app()->getLocale()] ?? 'en-GB';
    $initialMin = old('min_order_amount', $coupon->min_order_amount ?? '');
    $initialActive = (bool) old('is_active', $coupon->is_active ?? true);
    if (session()->hasOldInput('code') && old('is_active') === null) {
        $initialActive = false;   // the form was sent with the box unticked
    }
@endphp
<div
    x-data="{
        code: @js((string) old('code', $coupon->code ?? '')),
        min: @js((string) $initialMin),
        active: @js($initialActive),
        get cleanCode() { return this.code.replace(/\s+/g, '').toUpperCase(); },
        get amount() {
            const value = parseFloat(String(this.min).replace(',', '.'));
            if (! (value > 0)) return null;
            try { return new Intl.NumberFormat(@js($intlLocale), { style: 'currency', currency: 'EUR' }).format(value); }
            catch (e) { return '€' + value.toFixed(2); }
        },
        get text() {
            return this.amount
                ? @js(__('admin_people.coupons.preview_from', ['amount' => '__AMOUNT__'])).replace('__AMOUNT__', this.amount)
                : @js(__('admin_people.coupons.preview_any'));
        },
    }"
    class="grid grid-cols-1 gap-6 lg:grid-cols-5"
>
    <div class="space-y-5 lg:col-span-3">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="code" class="admin-label">{{ __('coupons.admin.code') }}</label>
                <input id="code" name="code" required maxlength="40" dir="ltr" autocomplete="off" x-model="code"
                       value="{{ old('code', $coupon->code ?? '') }}" placeholder="GRATIS" class="admin-input font-mono uppercase tracking-wider">
                <p class="admin-help">{{ __('coupons.admin.code_hint') }}</p>
                @error('code')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="min_order_amount" class="admin-label">{{ __('coupons.admin.min_order') }}</label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 start-3 flex items-center text-sm text-primary-800/40">€</span>
                    <input id="min_order_amount" name="min_order_amount" type="number" min="0" step="0.01" dir="ltr" x-model="min"
                           value="{{ old('min_order_amount', $coupon->min_order_amount ?? '') }}" placeholder="0.00" class="admin-input ps-8 text-start">
                </div>
                <p class="admin-help">{{ __('coupons.admin.min_order_hint') }}</p>
                @error('min_order_amount')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
        </div>

        <fieldset>
            <legend class="admin-label">{{ __('coupons.admin.validity') }}</legend>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div>
                    <label for="starts_on" class="mb-1 block text-xs text-primary-800/60">{{ __('coupons.admin.starts_on') }}</label>
                    <input id="starts_on" name="starts_on" type="date" dir="ltr"
                           value="{{ old('starts_on', optional($coupon->starts_on ?? null)->toDateString()) }}" class="admin-input text-start">
                    @error('starts_on')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="ends_on" class="mb-1 block text-xs text-primary-800/60">{{ __('coupons.admin.ends_on') }}</label>
                    <input id="ends_on" name="ends_on" type="date" dir="ltr"
                           value="{{ old('ends_on', optional($coupon->ends_on ?? null)->toDateString()) }}" class="admin-input text-start">
                    @error('ends_on')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="admin-help">{{ __('coupons.admin.validity_hint') }}</p>
        </fieldset>

        <div>
            <label for="note" class="admin-label">{{ __('coupons.admin.note') }}</label>
            <input id="note" name="note" maxlength="255" value="{{ old('note', $coupon->note ?? '') }}" placeholder="{{ __('coupons.admin.note_placeholder') }}" class="admin-input">
            @error('note')<p class="mt-1.5 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>

        <label class="flex cursor-pointer items-center justify-between gap-4 rounded-xl border border-primary-800/10 bg-sand-50/60 p-3.5">
            <span>
                <span class="block text-sm font-medium text-primary-800">{{ __('coupons.admin.active') }}</span>
                <span class="block text-xs text-primary-800/55" x-show="! active">{{ __('admin_people.coupons.preview_inactive') }}</span>
            </span>
            <span class="relative inline-flex shrink-0">
                <input type="checkbox" name="is_active" value="1" x-model="active" class="peer sr-only" @checked($initialActive)>
                <span class="h-6 w-11 rounded-full bg-primary-800/15 transition peer-checked:bg-accent-400 peer-focus-visible:ring-4 peer-focus-visible:ring-accent-400/20"></span>
                <span class="absolute top-0.5 h-5 w-5 rounded-full bg-white shadow transition-all start-0.5 peer-checked:start-[1.375rem]"></span>
            </span>
        </label>
    </div>

    {{-- Live preview --}}
    <div class="lg:col-span-2">
        <p class="admin-label">{{ __('admin_people.coupons.preview') }}</p>
        <div class="relative overflow-hidden rounded-2xl bg-primary-800 p-5 text-primary-50 shadow-soft transition" :class="active ? '' : 'opacity-50 grayscale'">
            <span class="absolute -end-6 -top-6 h-24 w-24 rounded-full bg-oud-400/20"></span>
            <span class="absolute -bottom-10 end-10 h-20 w-20 rounded-full bg-accent-400/20"></span>
            <div class="relative flex items-center gap-2 text-xs text-primary-50/60">
                @include('admin.partials.icon', ['name' => 'truck', 'class' => 'h-4 w-4'])
                {{ __('coupons.kinds.free_shipping') }}
            </div>
            <p class="relative mt-3 font-mono text-2xl font-semibold tracking-widest" dir="ltr"
               x-text="cleanCode || @js(__('admin_people.coupons.preview_placeholder'))">{{ old('code', $coupon->code ?? '') ?: __('admin_people.coupons.preview_placeholder') }}</p>
            <div class="relative my-4 border-t border-dashed border-primary-50/20"></div>
            <p class="relative text-sm font-medium" x-text="text">{{ __('admin_people.coupons.preview_any') }}</p>
        </div>
    </div>
</div>
