{{-- Role and, for staff, the admin sections they may use. $user is null on create. --}}
@php
    $currentRole = old('role', $user?->role ?? 'customer');
    $currentPermissions = old('permissions', $user?->permissions ?? []);
    $isSelf = $user && $user->is(auth()->user());
@endphp
<div x-data="{ role: @js($currentRole) }" class="space-y-4">
    <div class="space-y-2">
        <label for="role" class="block text-sm font-medium text-primary-dark">{{ __('admin.users.form.role') }}</label>
        <select id="role" name="role" required x-model="role" @disabled($isSelf)
            class="w-full px-4 py-3 rounded-xl border border-primary-gray bg-white text-primary-dark focus:outline-none focus:ring-2 focus:ring-primary-dark/20 focus:border-primary-dark disabled:bg-neutral-100">
            @foreach (['customer', 'staff', 'admin'] as $role)
                <option value="{{ $role }}" @selected($currentRole === $role)>{{ __('staff.roles.' . $role) }}</option>
            @endforeach
        </select>
        @if ($isSelf)
            <input type="hidden" name="role" value="{{ $user->role }}">
            <p class="text-xs text-primary-dark/60">{{ __('staff.users.own_role') }}</p>
        @endif
        <p class="text-xs text-primary-dark/60" x-show="role === 'admin'">{{ __('staff.roles.admin_help') }}</p>
        <p class="text-xs text-primary-dark/60" x-show="role === 'customer'">{{ __('staff.roles.customer_help') }}</p>
        @error('role')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
    </div>

    <fieldset x-show="role === 'staff'" class="rounded-xl border border-primary-gray p-4 space-y-3" @if($currentRole !== 'staff') style="display: none" @endif>
        <legend class="px-1 text-sm font-semibold text-primary-dark">{{ __('staff.permissions.title') }}</legend>
        <p class="text-xs text-primary-dark/60">{{ __('staff.permissions.help') }}</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            @foreach (\App\Models\User::PERMISSIONS as $permission)
                <label class="flex items-start gap-3 rounded-lg border border-primary-gray/60 p-3 hover:bg-primary-dark/5 cursor-pointer">
                    <input type="checkbox" name="permissions[]" value="{{ $permission }}" @checked(in_array($permission, $currentPermissions, true))
                        :disabled="role !== 'staff'" class="mt-0.5 rounded border-primary-gray text-primary-dark focus:ring-primary-dark/30">
                    <span>
                        <span class="block text-sm font-medium text-primary-dark">{{ __('staff.permissions.' . $permission) }}</span>
                        <span class="block text-xs text-primary-dark/60">{{ __('staff.permissions.' . $permission . '_help') }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        <p class="text-xs text-primary-dark/60">{{ __('staff.permissions.owner_only') }}</p>
        @error('permissions')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        @error('permissions.*')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
    </fieldset>
</div>
