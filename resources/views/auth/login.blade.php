<x-layouts.guest title="Masuk">
    <x-card>
        <h1 class="mb-1 text-xl">Masuk ke akun Anda</h1>
        <p class="mb-5 text-sm text-slate-600">Gunakan email dan kata sandi yang diberikan pemilik usaha.</p>

        <form method="POST" action="{{ url('/login') }}" class="space-y-4">
            @csrf
            <x-input name="email" type="email" label="Email" icon="users" autocomplete="username" inputmode="email" required autofocus />
            <x-input name="password" type="password" label="Kata sandi" autocomplete="current-password" required />
            <x-button type="submit" size="lg" class="w-full" :loading="true">Masuk</x-button>
        </form>
    </x-card>
</x-layouts.guest>
