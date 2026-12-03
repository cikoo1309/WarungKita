@php
    $isEdit = $user !== null;
@endphp

<form method="POST" action="{{ $isEdit ? route('users.update', $user) : route('users.store') }}" class="space-y-4">
    @csrf

    @if ($isEdit)
        @method('PUT')
    @endif

    <x-input name="name" label="Nama" :value="old('name', $user?->name)" required autocomplete="name" />

    <x-input name="email" label="Email" type="email" :value="old('email', $user?->email)" required autocomplete="email" />

    <div>
        <label for="role" class="mb-1.5 block text-sm font-medium text-ink">Role</label>
        <select
            id="role"
            name="role"
            class="block min-h-11 w-full rounded-2xl border border-stone-200 bg-white px-4 py-2.5 text-base text-ink focus:border-ink focus:outline-none focus:ring-2 focus:ring-ink/10"
            @error('role') aria-invalid="true" @enderror
        >
            @foreach (\App\Enums\UserRole::cases() as $roleOption)
                <option value="{{ $roleOption->value }}" @selected(old('role', $user?->role?->value) === $roleOption->value)>
                    {{ $roleOption->label() }}
                </option>
            @endforeach
        </select>
        @error('role')
            <p class="mt-1.5 text-sm text-red-700">{{ $message }}</p>
        @enderror
    </div>

    @unless ($isEdit)
        <x-input name="password" label="Password" type="password" required autocomplete="new-password" />

        <x-input name="password_confirmation" label="Konfirmasi password" type="password" required autocomplete="new-password" />
    @endunless

    @error('status')
        <x-alert variant="error">{{ $message }}</x-alert>
    @enderror

    <div class="flex flex-wrap gap-2 pt-2">
        <x-primary-button>Simpan</x-primary-button>
        <a href="{{ route('users.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-2xl border border-stone-200 bg-white px-5 py-2.5 text-sm font-semibold text-ink transition hover:bg-sage">
            Batal
        </a>
    </div>
</form>
