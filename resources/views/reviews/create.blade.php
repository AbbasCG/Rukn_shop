{{-- Review page of one order (private link). One form per product that can still be reviewed. --}}
<x-app-layout :title="__('reviews.form.title')" :noindex="true">
    <section class="relative overflow-hidden">
        <div class="pattern-star absolute inset-x-0 top-0 h-72 opacity-50 [mask-image:linear-gradient(to_bottom,#000,transparent)]" aria-hidden="true"></div>

        <div class="container-x relative max-w-3xl pb-20 pt-10 md:pb-28 md:pt-14">
            <header class="text-center" data-reveal="up">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white text-oud-500 shadow-soft">
                    <svg class="h-7 w-7" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z"/></svg>
                </div>
                <p class="eyebrow mt-6 justify-center">{{ __('reviews.page.eyebrow') }}</p>
                <h1 class="display-md mt-3">{{ __('reviews.form.title') }}</h1>
                <p class="mt-3 text-primary-800/65">{{ __('reviews.form.subtitle', ['number' => $order->number]) }}</p>
            </header>

            <div class="mt-10 space-y-6">
                @if (session('status'))
                    <div role="status" class="flex items-center gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
                        <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>
                        {{ session('status') }}
                    </div>
                @endif

                @if (! $order->canBeReviewed())
                    <div class="card p-6 text-center text-primary-800/75 sm:p-8">
                        {{ __('reviews.form.not_delivered') }}
                    </div>
                @elseif ($products->isEmpty() && $submitted->isEmpty())
                    <div class="card p-6 text-center text-primary-800/75 sm:p-8">
                        {{ __('reviews.form.nothing_to_review') }}
                    </div>
                @endif

                @foreach ($products as $product)
                    @php($formId = 'review-' . $product->id)
                    <form method="POST" action="{{ r('reviews.store', ['order' => $order->id, 'token' => $order->access_token]) }}"
                          class="card space-y-6 p-6 sm:p-8" data-reveal="up"
                          x-data="{ rating: {{ (int) (old('product_id') == $product->id ? old('rating', 0) : 0) }}, hover: 0 }">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        <div class="flex items-center gap-4">
                            <img src="{{ $product->primaryImageUrl() }}" alt="" class="h-20 w-16 shrink-0 rounded-xl bg-sand-100 object-cover">
                            <h2 class="font-heading text-lg text-primary-800"><bdi>{{ $product->name }}</bdi></h2>
                        </div>

                        <fieldset class="rounded-2xl bg-sand-50 p-4 sm:p-5">
                            <legend class="sr-only">{{ __('reviews.form.rating') }}</legend>
                            <p class="field-label" aria-hidden="true">{{ __('reviews.form.rating') }}</p>
                            <div class="flex items-center gap-1" dir="ltr" @mouseleave="hover = 0">
                                @for ($i = 1; $i <= 5; $i++)
                                    <label class="cursor-pointer rounded-full p-0.5 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-accent-400/60" @mouseenter="hover = {{ $i }}">
                                        <input type="radio" name="rating" value="{{ $i }}" x-model.number="rating" class="sr-only" required
                                               @checked(old('product_id') == $product->id && (int) old('rating') === $i)>
                                        <span class="sr-only">{{ trans_choice('reviews.stars', $i, ['count' => $i]) }}</span>
                                        <svg aria-hidden="true" class="h-9 w-9 transition duration-200 ease-out-expo" :class="(hover || rating) >= {{ $i }} ? 'scale-110 text-oud-400' : 'text-primary-800/15'" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M10 15l-5.878 3.09 1.123-6.545L.489 6.91l6.572-.955L10 0l2.939 5.955 6.572.955-4.756 4.635 1.123 6.545z"/>
                                        </svg>
                                    </label>
                                @endfor
                            </div>
                            @if (old('product_id') == $product->id)
                                @error('rating')<p class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                            @endif
                        </fieldset>

                        <div>
                            <label for="{{ $formId }}-comment" class="field-label">{{ __('reviews.form.comment') }}</label>
                            <textarea id="{{ $formId }}-comment" name="comment" rows="4" maxlength="2000" dir="auto"
                                      placeholder="{{ __('reviews.form.comment_placeholder') }}"
                                      class="field">{{ old('product_id') == $product->id ? old('comment') : '' }}</textarea>
                            @if (old('product_id') == $product->id)
                                @error('comment')<p class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div>
                            <label for="{{ $formId }}-name" class="field-label">{{ __('reviews.form.name') }}</label>
                            <input id="{{ $formId }}-name" name="author_name" required maxlength="60" dir="auto"
                                   value="{{ old('product_id') == $product->id ? old('author_name') : $defaultName }}"
                                   aria-describedby="{{ $formId }}-name-hint"
                                   class="field">
                            <p id="{{ $formId }}-name-hint" class="mt-1.5 text-xs text-primary-800/50">{{ __('reviews.form.name_hint') }}</p>
                            @if (old('product_id') == $product->id)
                                @error('author_name')<p class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                                @error('product_id')<p class="mt-1.5 text-xs text-red-700">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div class="flex flex-col gap-3 border-t border-primary-800/10 pt-6 sm:flex-row sm:items-center sm:justify-between">
                            <p class="text-xs text-primary-800/50">{{ __('reviews.form.moderation_note') }}</p>
                            <button type="submit" class="btn-accent shrink-0" :disabled="rating === 0">{{ __('reviews.form.submit') }}</button>
                        </div>
                    </form>
                @endforeach

                @if ($submitted->isNotEmpty())
                    <section class="card p-6 sm:p-8">
                        <h2 class="font-heading text-lg text-primary-800">{{ __('reviews.form.your_reviews') }}</h2>
                        <ul class="mt-4 divide-y divide-primary-800/5">
                            @foreach ($submitted as $review)
                                <li class="flex items-center justify-between gap-4 py-4 last:pb-0">
                                    <div>
                                        <p class="font-medium text-primary-800"><bdi>{{ $review->product?->name ?? __('email.order.unavailable_product') }}</bdi></p>
                                        <p class="mt-0.5 text-sm text-oud-400" aria-label="{{ trans_choice('reviews.stars', $review->rating, ['count' => $review->rating]) }}" dir="ltr">{{ str_repeat('★', $review->rating) }}<span class="text-primary-800/15">{{ str_repeat('★', 5 - $review->rating) }}</span></p>
                                    </div>
                                    <span class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $review->status === 'approved' ? 'bg-emerald-50 text-emerald-800 ring-emerald-200' : ($review->status === 'rejected' ? 'bg-neutral-100 text-neutral-600 ring-neutral-200' : 'bg-amber-50 text-amber-800 ring-amber-200') }}">
                                        {{ __('reviews.status.' . $review->status) }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <p class="text-center">
                    <a href="{{ $order->customerUrl() }}" class="inline-flex items-center gap-2 text-sm font-semibold text-primary-800/70 transition hover:text-primary-800">
                        <svg class="h-4 w-4 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" /></svg>
                        {{ __('checkout.confirmation.view_order') }}
                    </a>
                </p>
            </div>
        </div>
    </section>
</x-app-layout>
