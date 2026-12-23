@php
    $me = auth()->user();
    // 'can' is the section (User::PERMISSIONS) or 'owner'; badges are only counted when shown.
    $groups = [
        'overview' => [
            ['label' => __('admin.sidebar.items.dashboard'), 'route' => 'admin.dashboard', 'icon' => 'home'],
            ['label' => __('admin.sidebar.items.reports'), 'route' => 'admin.reports.index', 'icon' => 'chart-bar', 'can' => 'reports'],
            ['label' => __('visitors.title'), 'route' => 'admin.visitors.index', 'icon' => 'eye', 'can' => 'reports'],
            ...(\App\Support\Ai\Ai::enabled() ? [['label' => __('ai_tools.hub.tool_ask'), 'route' => 'admin.ai.ask', 'icon' => 'sparkles', 'can' => 'reports']] : []),
        ],
        'catalog' => [
            ['label' => __('admin.sidebar.items.products'), 'route' => 'admin.products.index', 'icon' => 'archive-box', 'can' => 'products'],
            ['label' => __('admin.sidebar.items.categories'), 'route' => 'admin.categories.index', 'icon' => 'squares', 'can' => 'products'],
            ['label' => __('size_guide.admin.title'), 'route' => 'admin.size-guide.edit', 'icon' => 'ruler', 'can' => 'products'],
            ['label' => __('feeds.admin.title'), 'route' => 'admin.feeds.index', 'icon' => 'rss', 'can' => 'products'],
        ],
        'sales' => [
            ['label' => __('admin.sidebar.items.orders'), 'route' => 'admin.orders.index', 'icon' => 'shopping-bag', 'can' => 'orders'],
            ['label' => __('coupons.admin.title'), 'route' => 'admin.coupons.index', 'icon' => 'ticket', 'can' => 'coupons'],
            ['label' => __('reviews.admin.title'), 'route' => 'admin.reviews.index', 'icon' => 'star', 'can' => 'reviews', 'badge' => fn () => \App\Models\Review::pending()->count()],
        ],
        'customers' => [
            ['label' => __('admin.sidebar.items.messages'), 'route' => 'admin.messages.index', 'icon' => 'inbox', 'can' => 'messages', 'badge' => fn () => \App\Models\ContactMessage::unread()->count()],
            ...(\App\Support\Ai\Ai::enabled() ? [['label' => __('ai_tools.hub.tool_whatsapp'), 'route' => 'admin.ai.whatsapp', 'icon' => 'chat', 'can' => 'messages']] : []),
            ['label' => __('newsletter.admin.title'), 'route' => 'admin.newsletters.index', 'icon' => 'envelope', 'can' => 'newsletter'],
            ['label' => __('ai_tools.blog.title'), 'route' => 'admin.posts.index', 'icon' => 'document-text', 'can' => 'newsletter'],
            ['label' => __('admin.sidebar.items.users'), 'route' => 'admin.users.index', 'icon' => 'users', 'can' => 'owner'],
        ],
        'system' => [
            ['label' => __('settings.title'), 'route' => 'admin.settings.edit', 'icon' => 'cog', 'can' => 'owner', 'badge' => fn () => \App\Support\ShopSettings::openSteps()],
            ...(\App\Support\Ai\Ai::enabled() ? [['label' => __('ai_tools.hub.title'), 'route' => 'admin.ai.index', 'icon' => 'sparkles', 'can' => 'owner']] : []),
            ['label' => __('issue_reports.admin.title'), 'route' => 'admin.issue-reports.index', 'icon' => 'photo', 'can' => 'owner', 'badge' => fn () => \App\Models\IssueReport::unread()->count()],
            ['label' => __('staff.activity.title'), 'route' => 'admin.activity.index', 'icon' => 'clock', 'can' => 'owner'],
        ],
    ];

    $groups = collect($groups)
        ->map(fn ($items) => collect($items)
            ->filter(fn ($item) => !isset($item['can']) || ($item['can'] === 'owner' ? $me->isAdmin() : $me->canManage($item['can'])))
            ->map(fn ($item) => ['badge' => isset($item['badge']) ? ($item['badge'])() : null] + $item))
        ->filter(fn ($items) => $items->isNotEmpty());

    $sidebarInitial = mb_strtoupper(mb_substr($me->name ?? 'U', 0, 1));
@endphp

<aside
    :class="sidebarOpen ? 'translate-x-0' : 'ltr:-translate-x-full rtl:translate-x-full lg:!translate-x-0'"
    class="fixed inset-y-0 start-0 z-40 flex w-72 flex-col bg-primary-900 text-primary-50 transition-transform duration-300 ease-out-expo lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:translate-x-0">

    <div class="pattern-star pointer-events-none absolute inset-0 opacity-20" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -top-24 start-0 h-48 w-48 rounded-full bg-accent-400/20 blur-3xl" aria-hidden="true"></div>

    {{-- Brand --}}
    <div class="relative flex h-16 shrink-0 items-center justify-between px-5">
        <a href="{{ r('admin.dashboard') }}" class="flex items-center gap-3">
            <img src="{{ asset('images/Voll logo.svg') }}" alt="Rukn" class="h-9 w-auto">
            <span class="rounded-md border border-white/10 bg-white/5 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-oud-300">{{ __('admin_shell.console') }}</span>
        </a>
        <button type="button" class="flex h-9 w-9 items-center justify-center rounded-xl text-white/60 transition hover:bg-white/10 hover:text-white lg:hidden" @click="sidebarOpen = false" title="{{ __('admin.sidebar.tooltips.close_sidebar') }}" aria-label="{{ __('admin.sidebar.tooltips.close_sidebar') }}">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="relative flex-1 space-y-6 no-scrollbar overflow-y-auto overscroll-contain px-3 py-4" aria-label="{{ __('admin.sidebar.sections.menu') }}">
        @foreach ($groups as $group => $items)
            <div>
                <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-white/35 rtl:tracking-normal">{{ __('admin_shell.groups.' . $group) }}</p>
                <ul class="space-y-0.5">
                    @foreach ($items as $item)
                        @php($isActive = request()->routeIs(str_replace('index', '*', $item['route'])))
                        <li>
                            <x-admin.nav-link :href="r($item['route'])" :active="$isActive" :badge="$item['badge']">
                                <x-slot name="icon">
                                    @include('admin.partials.icon', ['name' => $item['icon']])
                                </x-slot>
                                {{ $item['label'] }}
                            </x-admin.nav-link>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </nav>

    {{-- Signed-in user --}}
    <div class="relative shrink-0 border-t border-white/10 p-3">
        <div class="flex items-center gap-3 rounded-xl bg-white/5 p-2.5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-oud-500 text-sm font-semibold text-white">
                @if ($me->avatar ?? false)
                    <img src="{{ $me->avatarUrl() }}" alt="{{ $me->name }}" class="h-full w-full object-cover">
                @else
                    {{ $sidebarInitial }}
                @endif
            </span>
            <div class="min-w-0 flex-1">
                <p class="text-[11px] text-white/40">{{ __('admin.footer.logged_in_as') }}</p>
                <p class="truncate text-sm font-medium text-white">{{ $me->name }}</p>
            </div>
            <a href="{{ r('home') }}" class="flex h-8 w-8 items-center justify-center rounded-lg text-white/50 transition hover:bg-white/10 hover:text-white" title="{{ __('admin.footer.back_to_shop') }}" aria-label="{{ __('admin.footer.back_to_shop') }}">
                <svg class="h-4 w-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z"/></svg>
            </a>
        </div>
    </div>
</aside>
