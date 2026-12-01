{{-- Role and, for staff, the admin sections they may use. $user is null on create. --}}
@php
    $currentRole = old('role', $user?->role ?? 'customer');
    $currentPermissions = old('permissions', $user?->permissions ?? []);
    $isSelf = $user && $user->is(auth()->user());
    $allPermissions = \App\Models\User::PERMISSIONS;
    $roleOptions = [
        'customer' => ['icon' => 'shopping-bag', 'help' => __('staff.roles.customer_help')],
        'staff' => ['icon' => 'users', 'help' => __('admin_people.users.staff_help')],
        'admin' => ['icon' => 'shield-check', 'help' => __('staff.roles.admin_help')],
    ];
    $permissionIcons = [
        'orders' => 'shopping-bag', 'returns' => 'truck', 'products' => 'archive-box', 'reviews' => 'star',
        'messages' => 'inbox', 'coupons' => 'ticket', 'newsletter' => 'envelope', 'reports' => 'chart-bar',
    ];
@endphp
<div
    x-data="{
        role: @js($currentRole),
        perms: @js(array_values(array_map('strval', (array) $currentPermissions))),
        all: @js($allPermissions),
    }"
    x-effect="if (perms.includes('returns') && ! perms.includes('orders')) perms.push('orders')"
    class="space-y-5"
>
    {{-- Role --}}
    <fieldset class="space-y-2">
        <legend class="admin-label">{{ __('admin.users.form.role') }}</legend>
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
            @foreach ($roleOptions as $role => $option)
                <label
                    class="relative flex cursor-pointer flex-col gap-2 rounded-2xl border p-4 transition {{ $isSelf ? 'cursor-not-allowed' : 'hover:border-primary-800/25' }}"
                    :class="role === @js($role) ? 'border-accent-400 bg-accent-50/50 ring-4 ring-accent-400/10' : 'border-primary-800/10 bg-white'"
                >
                    <input type="radio" name="role" value="{{ $role }}" x-model="role" required class="sr-only"
                           @checked($currentRole === $role) @disabled($isSelf)>
                    <span class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2 text-sm font-semibold text-primary-800">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg"
                                  :class="role === @js($role) ? 'bg-accent-400 text-white' : 'bg-sand-100 text-primary-800/70'">
                                @include('admin.partials.icon', ['name' => $option['icon'], 'class' => 'h-4 w-4'])
                            </span>
                            {{ __('staff.roles.' . $role) }}
                        </span>
                        <span class="flex h-5 w-5 items-center justify-center rounded-full border"
                              :class="role === @js($role) ? 'border-accent-400 bg-accent-400 text-white' : 'border-primary-800/20'">
                            <span x-show="role === @js($role)" @if($currentRole !== $role) style="display: none" @endif>
                                @include('admin.partials.icon', ['name' => 'check', 'class' => 'h-3 w-3'])
                            </span>
                        </span>
                    </span>
                    <span class="text-xs leading-relaxed text-primary-800/60">{{ $option['help'] }}</span>
                </label>
            @endforeach
        </div>
        @if ($isSelf)
            <input type="hidden" name="role" value="{{ $user->role }}">
            <p class="flex items-center gap-1.5 text-xs text-primary-800/60">
                @include('admin.partials.icon', ['name' => 'lock', 'class' => 'h-3.5 w-3.5'])
                {{ __('staff.users.own_role') }}
            </p>
        @endif
        @error('role')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
    </fieldset>

    {{-- Sections for staff --}}
    <fieldset x-show="role === 'staff'" x-transition.opacity class="rounded-2xl border border-primary-800/10 bg-sand-50/60 p-4 sm:p-5"
              @if($currentRole !== 'staff') style="display: none" @endif>
        <legend class="sr-only">{{ __('staff.permissions.title') }}</legend>
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-sm font-semibold text-primary-800" aria-hidden="true">{{ __('staff.permissions.title') }}</p>
                <p class="mt-0.5 text-xs text-primary-800/60">{{ __('staff.permissions.help') }}</p>
            </div>
            <div class="flex items-center gap-2 text-xs">
                <span class="pill pill-neutral" x-text="@js(__('admin_people.users.selected', ['count' => '__C__', 'total' => count($allPermissions)])).replace('__C__', perms.length)"></span>
                <button type="button" @click="perms = [...all]" class="rounded-lg px-2 py-1 font-medium text-accent-600 hover:bg-accent-50">{{ __('admin_people.users.select_all') }}</button>
                <button type="button" @click="perms = []" class="rounded-lg px-2 py-1 font-medium text-primary-800/60 hover:bg-primary-800/5">{{ __('admin_people.users.select_none') }}</button>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2">
            @foreach ($allPermissions as $permission)
                <label class="group flex cursor-pointer items-start gap-3 rounded-xl border bg-white p-3 transition hover:border-primary-800/25"
                       :class="perms.includes(@js($permission)) ? 'border-accent-400/60 shadow-sm' : 'border-primary-800/10'">
                    <input type="checkbox" name="permissions[]" value="{{ $permission }}" x-model="perms"
                           @checked(in_array($permission, (array) $currentPermissions, true))
                           :disabled="role !== 'staff'"
                           class="mt-1 h-4 w-4 rounded border-primary-800/25 text-accent-400 focus:ring-accent-400/30">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg transition"
                          :class="perms.includes(@js($permission)) ? 'bg-accent-50 text-accent-600' : 'bg-sand-100 text-primary-800/60'">
                        @include('admin.partials.icon', ['name' => $permissionIcons[$permission] ?? 'squares', 'class' => 'h-4 w-4'])
                    </span>
                    <span class="min-w-0">
                        <span class="block text-sm font-medium text-primary-800">{{ __('staff.permissions.' . $permission) }}</span>
                        <span class="mt-0.5 block text-xs leading-relaxed text-primary-800/55">{{ __('staff.permissions.' . $permission . '_help') }}</span>
                    </span>
                </label>
            @endforeach
        </div>

        <div class="mt-4 space-y-1.5 text-xs text-primary-800/55">
            <p x-show="perms.includes('returns')" class="flex items-center gap-1.5">
                @include('admin.partials.icon', ['name' => 'link', 'class' => 'h-3.5 w-3.5'])
                {{ __('admin_people.users.returns_includes_orders') }}
            </p>
            <p class="flex items-center gap-1.5">
                @include('admin.partials.icon', ['name' => 'lock', 'class' => 'h-3.5 w-3.5'])
                {{ __('staff.permissions.owner_only') }}
            </p>
        </div>
        @error('permissions')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
        @error('permissions.*')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
    </fieldset>

    {{-- "Report a problem" button for this person, whatever the group setting is --}}
    @php($canReport = (bool) old('can_report_issues', $user?->can_report_issues ?? false))
    <div x-data="{ on: @js($canReport) }" class="flex items-start justify-between gap-4 rounded-2xl border border-primary-800/10 p-4">
        <div class="flex items-start gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sand-100 text-primary-800/70">
                @include('admin.partials.icon', ['name' => 'photo', 'class' => 'h-4 w-4'])
            </span>
            <div>
                <p id="can-report-label" class="text-sm font-semibold text-primary-800">{{ __('issue_reports.user_switch.title') }}</p>
                <p class="mt-0.5 text-xs leading-relaxed text-primary-800/60">{{ __('issue_reports.user_switch.help') }}</p>
                <a href="{{ r('admin.issue-reports.index') }}" class="mt-1 inline-block text-xs font-medium text-accent-600 hover:underline">{{ __('issue_reports.admin.settings_title') }}</a>
            </div>
        </div>
        <input type="hidden" name="can_report_issues" :value="on ? 1 : 0" value="{{ $canReport ? 1 : 0 }}">
        <button type="button" role="switch" :aria-checked="on.toString()" aria-checked="{{ $canReport ? 'true' : 'false' }}" aria-labelledby="can-report-label"
                @click="on = !on"
                class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full transition-colors duration-300 focus:outline-none focus-visible:ring-4 focus-visible:ring-accent-400/20"
                :class="on ? 'bg-accent-400' : 'bg-primary-800/15'">
            <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform duration-300"
                  :class="on ? 'translate-x-[1.375rem] rtl:-translate-x-[1.375rem]' : 'translate-x-0.5 rtl:-translate-x-0.5'"></span>
        </button>
    </div>
</div>
