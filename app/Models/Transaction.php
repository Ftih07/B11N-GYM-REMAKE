<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Transaction extends Model
{
    use SoftDeletes; // hapus = tempat sampah + deleted_by (INT-13, SEC-03)

    protected $guarded = [];

    /**
     * Sidik jari rekap OCR (INT-10): isi yang sama persis = sidik jari sama. Angka dinormalkan supaya
     * "10000" dan "10000.00" dianggap sama; urutan item tidak berpengaruh.
     */
    public static function syncFingerprint(array $data, string $time): string
    {
        $money = fn ($v) => number_format((float) $v, 2, '.', '');
        $items = collect($data['items'] ?? [])
            ->map(fn ($i) => implode(':', [$i['product_id'], (int) $i['quantity'], $money($i['price']), $money($i['subtotal'])]))
            ->sort()->values()->all();

        return hash('sha256', json_encode([
            (int) $data['gymkos_id'],
            (int) $data['trainer_id'],
            $time,
            $money($data['total_amount']),
            $data['status'],
            $items,
            empty($data['expense']) ? null : [$money($data['expense']['amount'] ?? 0), (string) ($data['expense']['description'] ?? '')],
        ]));
    }

    /**
     * Kode unik untuk kolom `transactions.code` (UNIQUE), mis. TRX-261128-K7Q2M9XD.
     * Dulu `TRX-{time()}` sehingga dua transaksi di detik yang sama bentrok (INT-04).
     * Kode lama di database tidak diubah.
     */
    public static function generateCode(string $prefix = 'TRX'): string
    {
        do {
            $code = $prefix.'-'.now()->format('ymd').'-'.Str::upper(Str::random(8));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    // Kolom payable_type/payable_id kini hanya catatan asal transaksi lama dari fitur pembayaran
    // membership online & booking kost (dihapus 2026-11-28); tidak ada lagi relasi morphTo.
    protected static function booted()
    {
        static::creating(function ($transaction) {
            // Hanya isi bila pemanggil belum memberi kode sendiri
            if (blank($transaction->code)) {
                $transaction->code = static::generateCode();
            }
        });

        static::deleting(function ($transaction) {
            // Hapus item keranjang agar tidak menjadi data yatim
            $transaction->items()->delete();
        });
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function items()
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function trainer()
    {
        return $this->belongsTo(Trainer::class)->withTrashed();
    }

    public function gymkos()
    {
        return $this->belongsTo(Gymkos::class);
    }

    public function finance()
    {
        return $this->hasOne(Finance::class);
    }
}
