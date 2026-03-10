<dialog
    x-data
    x-ref="deleteModal"
    x-effect="$store.deleteConfirm.open ? $refs.deleteModal.showModal() : $refs.deleteModal.close()"
    @close="$store.deleteConfirm.close()"
    class="modal modal-middle">

    <div class="modal-box w-full max-w-sm p-6">
        {{-- Header --}}
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-base font-bold text-base-content">Confirm Delete</h3>
            <button type="button"
                @click="$store.deleteConfirm.close()"
                class="btn btn-ghost btn-xs btn-square text-base-content/40 hover:text-base-content">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                    viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        {{-- Divider --}}
        <div class="divider my-0 mb-4"></div>

        {{-- Dynamic content --}}
        <p class="text-sm text-base-content/70 mb-6" x-html="$store.deleteConfirm.content"></p>

        {{-- Actions --}}
        <div class="flex justify-end gap-2">
            <button type="button"
                @click="$store.deleteConfirm.close()"
                :disabled="$store.deleteConfirm.loading"
                class="btn btn-sm btn-ghost border border-base-300">
                Cancel
            </button>
            <button type="button"
                @click="$store.deleteConfirm.execute()"
                :disabled="$store.deleteConfirm.loading"
                class="btn btn-sm btn-error gap-1.5"
                x-text="$store.deleteConfirm.loading ? 'Deleting...' : 'Delete'">
            </button>
        </div>
    </div>

    {{-- Backdrop click to close --}}
    <form method="dialog" class="modal-backdrop">
        <button @click="$store.deleteConfirm.close()">close</button>
    </form>
</dialog>
