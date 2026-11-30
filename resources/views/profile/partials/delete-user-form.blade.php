<section id="delete-account" data-account-section class="scroll-mt-28 rounded-3xl border border-red-200 bg-red-50/40 p-6 sm:p-8" aria-labelledby="delete-title">
    <p class="text-xs font-semibold uppercase tracking-[0.2em] text-red-700 rtl:tracking-normal">{{ __('profile.sections.danger_title') }}</p>
    <div class="mt-3 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
        <header>
            <h2 id="delete-title" class="font-heading text-2xl text-primary-800">{{ __('profile.delete.title') }}</h2>
            <p class="mt-1 max-w-md text-sm text-primary-800/65">{{ __('profile.delete.subtitle') }}</p>
        </header>
        <x-danger-button
            class="shrink-0"
            x-data=""
            x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">{{ __('profile.actions.delete_account') }}</x-danger-button>
    </div>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" maxWidth="lg" focusable>
        <form method="post" action="{{ r('profile.destroy') }}" class="space-y-5 p-6 sm:p-8">
            @csrf
            @method('delete')

            <span class="flex h-12 w-12 items-center justify-center rounded-full bg-red-50 text-red-700" aria-hidden="true">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 9v4M12 16.5h.01" /><path d="M10.3 3.9 2.6 17.2A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z" />
                </svg>
            </span>

            <div>
                <h2 class="font-heading text-2xl text-primary-800">{{ __('profile.delete.confirm_title') }}</h2>
                <p class="mt-1 text-sm text-primary-800/65">{{ __('profile.delete.confirm_message') }}</p>
            </div>

            <div>
                <x-input-label for="password" :value="__('profile.delete.password_label')" />
                <x-text-input id="password" name="password" type="password" toggle autocomplete="current-password" />
                <x-input-error :messages="$errors->userDeletion->get('password')" />
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">{{ __('profile.delete.cancel_button') }}</x-secondary-button>
                <x-danger-button>{{ __('profile.delete.confirm_button') }}</x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
