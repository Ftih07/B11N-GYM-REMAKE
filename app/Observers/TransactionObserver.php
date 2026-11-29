<?php

namespace App\Observers;

use App\Models\Finance;
use App\Models\Transaction;

class TransactionObserver
{
    // Logic: Triggered on Create and Update
    public function saved(Transaction $transaction): void
    {
        // Condition: Only record to Finance if Status is 'PAID'
        if ($transaction->status === 'paid' && $transaction->total_amount > 0) {

            // Create or Update Finance Record
            Finance::updateOrCreate(
                ['transaction_id' => $transaction->id], // Identifier
                [
                    'gymkos_id' => $transaction->gymkos_id,
                    'type' => 'income',
                    'amount' => $transaction->total_amount,
                    'description' => 'Penjualan POS #'.$transaction->code.' via '.ucfirst($transaction->payment_method),
                    'date' => $transaction->created_at->format('Y-m-d'),
                ]
            );
        }
        // If status changed from 'paid' back to 'pending', remove the income record
        elseif ($transaction->status !== 'paid') {
            $transaction->finance()->forceDelete();
        }
    }

    public function deleted(Transaction $transaction): void
    {
        // Transaksi di tempat sampah tidak dihitung sebagai pemasukan. Dipulihkan → saved() membuatnya lagi.
        // Baris pemasukannya turunan transaksi, jadi dihapus permanen (bukan ke tempat sampah Keuangan)
        // agar tidak tercipta baris ganda saat transaksi dipulihkan.
        $transaction->finance()->forceDelete();

        // Jejak siapa yang menghapus (SEC-03). Hapus permanen tidak perlu dicatat (barisnya hilang).
        if (! $transaction->isForceDeleting()) {
            $transaction->forceFill(['deleted_by' => auth()->id()])->saveQuietly();
        }
    }

    public function restoring(Transaction $transaction): void
    {
        $transaction->deleted_by = null;
    }
}
