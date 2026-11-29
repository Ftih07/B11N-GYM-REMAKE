<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Finance extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'date' => 'date',
        'amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        // Pemasukan dari transaksi diatur TransactionObserver (ikut transaksinya). Lewat menu Keuangan
        // tidak boleh dihapus satu per satu, termasuk lewat "Hapus pilihan" (barisnya dilewati).
        static::deleting(fn (Finance $f): bool => $f->isForceDeleting() || ! $f->isFromTransaction());

        // Jejak siapa yang menghapus (SEC-03)
        static::deleted(function (Finance $f): void {
            if (! $f->isForceDeleting()) {
                $f->forceFill(['deleted_by' => auth()->id()])->saveQuietly();
            }
        });
        static::restoring(fn (Finance $f) => $f->deleted_by = null);
    }

    /** Baris pemasukan otomatis dari transaksi lunas (bukan input manual / pengeluaran OCR). */
    public function isFromTransaction(): bool
    {
        return $this->transaction_id !== null;
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class)->withTrashed();
    }

    public function gymkos(): BelongsTo
    {
        return $this->belongsTo(Gymkos::class);
    }

    public function deletedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }
}
