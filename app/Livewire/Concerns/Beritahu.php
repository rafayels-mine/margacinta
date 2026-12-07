<?php

namespace App\Livewire\Concerns;

/** Notifikasi toast dari komponen Livewire (ditangkap public/js/app.js). */
trait Beritahu
{
    protected function sukses(string $pesan): void
    {
        $this->dispatch('toast', type: 'success', message: $pesan);
    }

    protected function galat(string $pesan): void
    {
        $this->dispatch('toast', type: 'error', message: $pesan);
    }

    protected function peringatan(string $pesan): void
    {
        $this->dispatch('toast', type: 'warning', message: $pesan);
    }
}
