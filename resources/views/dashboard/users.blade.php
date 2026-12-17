@php
    $input = 'rounded-lg border border-line bg-ink/70 px-3 py-1.5 text-xs text-white focus:border-brand focus:outline-none [color-scheme:dark]';
    $descriptions = [
        'admin' => 'Can do everything, including changing other people\'s roles.',
        'staff' => 'Can use the light controls and add, turn on or off, and delete schedules.',
        'viewer' => 'Can look at every page but cannot change anything.',
    ];
@endphp
<x-layouts.dashboard title="Users" heading="Users" sub="Choose what each person is allowed to do">

    {{-- What each role can do --}}
    <section class="mt-4 grid gap-3 md:grid-cols-3">
        @foreach (\App\Models\User::ROLES as $key => $label)
            <div class="min-w-0 rounded-xl border border-line bg-panel-2 p-4">
                <p class="text-xs font-bold text-white">{{ $label }}</p>
                <p class="mt-1 text-xs leading-relaxed text-stone-400">{{ $descriptions[$key] }}</p>
            </div>
        @endforeach
    </section>

    {{-- People --}}
    <section class="mt-4 min-w-0 rounded-xl border border-line bg-panel-2 p-4 sm:p-5">
        <h2 class="text-sm font-bold text-white mb-3">People ({{ $users->count() }})</h2>

        @foreach ($users as $user)
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line/50 py-3.5 last:border-0">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-semibold text-white">{{ $user->name }} @if ($user->is(auth()->user())) <span class="font-normal text-stone-400">(you)</span> @endif</p>
                    <p class="truncate text-[11px] text-stone-400 mt-0.5">{{ $user->email }} · joined {{ $user->created_at->format('M j, Y') }}</p>
                </div>

                @if ($user->is(auth()->user()))
                    <span class="rounded-md bg-brand/15 px-3 py-1 text-xs font-semibold text-brand">{{ $user->role_label }}</span>
                @else
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" action="{{ route('users.update', $user) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @method('PATCH')
                            <label for="role-{{ $user->id }}" class="sr-only">Role for {{ $user->name }}</label>
                            <select id="role-{{ $user->id }}" name="role" class="{{ $input }}">
                                @foreach (\App\Models\User::ROLES as $key => $label)
                                    <option value="{{ $key }}" @selected($user->role === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <button class="btn btn-primary !px-3 !py-1.5 !text-xs">Save role</button>
                        </form>
                        <button type="button"
                                onclick="openDeleteUserModal('{{ route('users.destroy', $user) }}', '{{ addslashes($user->name) }}')"
                                class="grid size-10 shrink-0 place-items-center text-stone-400 hover:text-ember transition"
                                aria-label="Delete {{ $user->name }}">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
                        </button>
                    </div>
                @endif
            </div>
        @endforeach
    </section>

{{-- MODAL: Confirm Delete User --}}
<dialog id="modal-confirm-delete-user"
    class="m-auto w-[calc(100%-2rem)] max-w-sm rounded-xl border border-line bg-panel-2 p-0 text-white shadow-2xl backdrop:bg-black/70">
    <div class="p-5">
        <div class="flex items-center gap-3 mb-4">
            <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-ember/15 text-ember">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>
            </span>
            <div>
                <h3 class="text-sm font-bold text-white">Remove this user?</h3>
                <p class="text-xs text-stone-400 mt-0.5">This cannot be undone. The user will lose all access immediately.</p>
            </div>
        </div>
        <p class="text-xs text-stone-300 mb-5">User: <span id="confirm-delete-user-name" class="font-semibold text-white"></span></p>
        <div class="flex items-center justify-end gap-2.5">
            <button type="button" onclick="document.getElementById('modal-confirm-delete-user').close()" class="btn btn-outline text-xs">Cancel</button>
            <form id="form-confirm-delete-user" method="POST" action="">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn text-xs font-semibold" style="background:#b45309;border-color:#b45309;color:#fff;">Remove user</button>
            </form>
        </div>
    </div>
</dialog>

<x-slot:scripts>
<script>
window.openDeleteUserModal = function(action, name) {
    document.getElementById('confirm-delete-user-name').textContent = name;
    document.getElementById('form-confirm-delete-user').action = action;
    document.getElementById('modal-confirm-delete-user').showModal();
};
</script>
</x-slot:scripts>
</x-layouts.dashboard>
