<?php

namespace App\Observers;

use App\Services\AktivitasLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * FR-14: mencatat perubahan data master (siapa, kapan, apa yang berubah).
 */
class AuditObserver
{
    public function __construct(private AktivitasLogger $logger)
    {
    }

    public function created(Model $model): void
    {
        $this->logger->catat('tambah', $model, $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $diff = [];
        foreach ($model->getChanges() as $kolom => $baru) {
            if ($kolom === 'updated_at') {
                continue;
            }
            $diff[$kolom] = ['dari' => $model->getOriginal($kolom), 'ke' => $baru];
        }

        if ($diff !== []) {
            $this->logger->catat('ubah', $model, $diff);
        }
    }

    public function deleted(Model $model): void
    {
        $this->logger->catat('hapus', $model, $model->getAttributes());
    }
}
