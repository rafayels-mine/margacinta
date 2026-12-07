<form method="POST" action="{{ url('/logout') }}" data-confirm="Anda akan keluar dari aplikasi." data-confirm-title="Keluar?" data-confirm-text="Ya, keluar" data-confirm-tone="primary">
    @csrf
    <button type="submit" class="{{ $kelas }}"><x-icon name="logout" class="h-5 w-5" />Keluar</button>
</form>
