<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionItem extends Model
{
    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed(); // produk terhapus tetap tampil di transaksi lama (INT-13)
    }
}
