<?php

namespace App\Traits;

use RuntimeException;

trait AppendOnlyLedger
{
    public static function bootAppendOnlyLedger(): void
    {
        static::updating(function ($model) {
            $protected = $model->getLedgerProtectedAttributes();
            foreach ($protected as $attr) {
                if ($model->isDirty($attr) && $model->getOriginal($attr) !== null) {
                    throw new RuntimeException("Manipulasi langsung pada atribut ledger [{$attr}] tidak diizinkan. Gunakan transaksi penyeimbang baru.");
                }
            }
        });
    }

    public function getLedgerProtectedAttributes(): array
    {
        return property_exists($this, 'ledgerProtected') ? $this->ledgerProtected : ['jumlah', 'stok_sebelum', 'stok_sesudah'];
    }
}
