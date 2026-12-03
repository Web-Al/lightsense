<dialog id="ls-confirm-dialog"
        class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-xl border border-line bg-panel-2 p-0 text-white shadow-2xl backdrop:bg-black/70"
        aria-labelledby="ls-confirm-title"
        aria-describedby="ls-confirm-message">
    <div class="p-5">
        <div class="mb-4 flex items-center gap-3">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-ember/15 text-ember" aria-hidden="true">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 9v4M12 17h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                </svg>
            </span>
            <div class="min-w-0">
                <h3 id="ls-confirm-title" class="text-sm font-bold text-white">Confirm action</h3>
                <p id="ls-confirm-message" class="mt-0.5 text-xs text-stone-400">Are you sure you want to continue?</p>
            </div>
        </div>
        <p id="ls-confirm-item-wrap" class="mb-5 hidden text-xs text-stone-300">
            <span id="ls-confirm-item-label" class="text-stone-400">Item:</span>
            <span id="ls-confirm-item" class="font-semibold text-white"></span>
        </p>
        <div class="flex items-center justify-end gap-2.5">
            <button type="button" id="ls-confirm-cancel" class="btn btn-outline text-xs">Cancel</button>
            <button type="button" id="ls-confirm-accept" class="btn !border-ember !bg-ember text-xs text-white hover:opacity-90">Delete</button>
        </div>
    </div>
</dialog>
