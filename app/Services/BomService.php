<?php

namespace App\Services;

use App\Models\Bom;
use App\Models\Produk;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Pengelolaan BOM: satu BOM aktif per produk, komposisi diganti utuh saat diubah. */
class BomService
{
    /**
     * @param  array{versi?:string|null,is_active?:bool,catatan?:string|null,detail:list<array{id_bahan:int|string,jumlah:float|int|string,catatan?:string|null}>}  $data
     */
    public function simpan(Produk $produk, array $data, ?Bom $bom = null): Bom
    {
        $versi = $data['versi'] ?? null;
        $versi = ($versi === null || $versi === '') ? ($bom?->versi ?? ($produk->bom()->count() + 1).'.0') : $versi;

        $duplikat = $produk->bom()->where('versi', $versi)->when($bom, fn ($q) => $q->whereKeyNot($bom->id_bom))->exists();
        if ($duplikat) {
            throw ValidationException::withMessages(['versi' => "Versi BOM $versi sudah ada untuk produk ini."]);
        }

        if (($data['detail'] ?? []) === []) {
            throw ValidationException::withMessages(['detail' => 'Komposisi bahan minimal satu item.']);
        }

        return DB::transaction(function () use ($produk, $data, $bom, $versi) {
            $aktif = (bool) ($data['is_active'] ?? $bom?->is_active ?? true);

            // Hanya satu BOM aktif per produk.
            if ($aktif) {
                $produk->bom()->when($bom, fn ($q) => $q->whereKeyNot($bom->id_bom))->update(['is_active' => false]);
            }

            $atribut = ['versi' => $versi, 'is_active' => $aktif, 'catatan' => $data['catatan'] ?? null];

            if ($bom) {
                $bom->update($atribut);
                $bom->bomDetail()->delete();
            } else {
                $bom = $produk->bom()->create($atribut);
            }

            $bom->bomDetail()->createMany($data['detail']);

            return $bom->refresh()->load('bomDetail.bahanBaku');
        });
    }
}
