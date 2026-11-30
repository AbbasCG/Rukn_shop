{{-- Delete confirmation for one product (edit + show). Needs `deleteModalOpen` in the parent x-data. --}}
<div x-show="deleteModalOpen"
     @click.self="deleteModalOpen = false"
     x-transition:enter="transition ease-out duration-200"
     x-transition:enter-start="opacity-0"
     x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-150"
     x-transition:leave-start="opacity-100"
     x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-50 flex items-center justify-center bg-primary-900/40 p-4 backdrop-blur-sm"
     style="display: none;">
    <div @click.stop
         role="dialog" aria-modal="true" aria-labelledby="delete-product-title"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0 scale-95"
         x-transition:enter-end="opacity-100 scale-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100 scale-100"
         x-transition:leave-end="opacity-0 scale-95"
         class="admin-card w-full max-w-md space-y-5 p-6">
        <div class="flex items-start gap-4">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">@include('admin.partials.icon', ['name' => 'trash'])</span>
            <div class="space-y-2">
                <h3 id="delete-product-title" class="text-lg font-semibold text-primary-800">{{ __('admin.products.delete_modal.title') }}</h3>
                <p class="text-sm text-primary-800/70">
                    {{ __('admin.products.delete_modal.message') }} <span class="font-semibold text-primary-800">{{ $product->name }}</span>?
                </p>
                <p class="text-xs text-primary-800/50">{{ __('admin.products.delete_modal.orders_note') }}</p>
            </div>
        </div>
        <div class="flex items-center justify-end gap-2">
            <button type="button" @click="deleteModalOpen = false" class="btn-ghost btn-sm">
                {{ __('admin.products.actions.cancel') }}
            </button>
            <form action="{{ route('admin.products.destroy', ['locale' => app()->getLocale(), 'product' => $product]) }}"
                  method="POST"
                  style="display: none;"
                  id="deleteProductForm">
                @csrf
                @method('DELETE')
            </form>
            <button type="button"
                    @click="document.getElementById('deleteProductForm').submit(); deleteModalOpen = false;"
                    class="btn-danger btn-sm">
                {{ __('admin.products.actions.confirm_delete') }}
            </button>
        </div>
    </div>
</div>
