<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Koreksi sekali pakai: harga membership naik 1 Januari 2027 (mingguan 35.000 → 40.000, bulanan
 * 90.000 → 95.000), tetapi sebagian transaksi hari itu sudah diinput dengan harga lama.
 * Hanya menyentuh item membership berharga lama pada tanggal itu; aman dijalankan berulang.
 * Tanpa --terapkan hanya menampilkan daftar.
 */
class TransaksiKoreksiHarga extends Command
{
    private const DATE = '2027-01-01';

    /** slug produk => [harga lama, harga baru] */
    private const PRICES = [
        'membership-member-mingguan' => [35000, 40000],
        'membership-member-bulanan' => [90000, 95000],
    ];

    protected $signature = 'transaksi:koreksi-harga
        {--terapkan : Simpan perubahan (setelah konfirmasi)}
        {--kecuali=* : Kode transaksi yang dilewati, mis. pelanggan memang membayar harga lama (bisa diulang)}';

    protected $description = 'Koreksi transaksi membership 1 Januari 2027 yang masih memakai harga lama';

    public function handle(): int
    {
        $products = Product::whereIn('slug', array_keys(self::PRICES))->get()->keyBy('slug');
        foreach (self::PRICES as $slug => [, $new]) {
            if ((float) $products->get($slug)?->price !== (float) $new) {
                $this->error("Produk {$slug} tidak ditemukan atau harganya belum Rp".$this->rupiah($new).'. Tidak ada yang diubah.');

                return self::FAILURE;
            }
        }

        // id produk => [harga lama, harga baru]
        $prices = $products->mapWithKeys(fn (Product $p) => [$p->id => self::PRICES[$p->slug]])->all();

        $plan = $this->plan($prices);
        if ($plan->isEmpty()) {
            $this->info('Tidak ada transaksi '.self::DATE.' yang masih memakai harga lama.');

            return self::SUCCESS;
        }

        $this->table(
            ['Waktu', 'Kode', 'Cabang', 'Pelanggan', 'Metode', 'Status', 'Item dikoreksi', 'Total', 'Uang diterima', 'Kembalian'],
            $plan->map(fn (array $c) => [
                $c['trx']->created_at->format('d/m/Y H:i'),
                $c['trx']->code,
                $c['trx']->gymkos?->name,
                $c['trx']->customer_name ?? '-',
                strtoupper((string) $c['trx']->payment_method),
                $c['trx']->status,
                $c['items']->map(fn (TransactionItem $i) => "{$i->quantity}x {$i->product_name}")->implode(', '),
                $this->change($c, 'total_amount'),
                $this->change($c, 'paid_amount'),
                $this->change($c, 'change_amount'),
            ])->all(),
        );
        $extra = $plan->sum(fn (array $c) => $c['after']['total_amount'] - $c['before']['total_amount']);
        $this->line("{$plan->count()} transaksi, total bertambah Rp{$this->rupiah($extra)}.");

        if (! $this->option('terapkan')) {
            $this->info('Belum ada yang diubah. Jalankan dengan --terapkan untuk menyimpan.');

            return self::SUCCESS;
        }

        if (! $this->confirm("Koreksi {$plan->count()} transaksi di atas?")) {
            $this->info('Dibatalkan. Tidak ada yang diubah.');

            return self::SUCCESS;
        }

        // Semua atau tidak sama sekali. Rencana dihitung ulang dengan baris terkunci; bila berbeda dari
        // yang barusan disetujui (ada kasir yang mengubah data), batalkan.
        $approved = $this->summary($plan);
        try {
            DB::transaction(function () use ($prices, $approved): void {
                $plan = $this->plan($prices, lock: true);
                if ($this->summary($plan) !== $approved) {
                    throw new RuntimeException('Data berubah sejak daftar ditampilkan. Jalankan ulang perintah ini.');
                }

                foreach ($plan as $c) {
                    foreach ($c['items'] as $item) {
                        $new = $prices[$item->product_id][1];
                        $item->update(['price' => $new, 'subtotal' => $new * $item->quantity]);
                    }
                    $c['trx']->update($c['after']); // TransactionObserver ikut memperbarui finances
                }
            });
        } catch (RuntimeException $e) {
            $this->error($e->getMessage().' Tidak ada yang diubah.');

            return self::FAILURE;
        }

        // Nilai lama dicatat agar bisa dikembalikan manual bila perlu
        Log::warning('Harga membership pada transaksi dikoreksi', $approved);
        $this->info("Selesai. {$plan->count()} transaksi dan pemasukannya di Keuangan sudah memakai harga baru.");

        return self::SUCCESS;
    }

    /**
     * @param  array<string, array{int, int}>  $prices
     * @return Collection<int, array{trx: Transaction, items: Collection, before: array, after: array}>
     */
    private function plan(array $prices, bool $lock = false): Collection
    {
        $oldPriceItems = fn ($query) => $query->where(function ($q) use ($prices): void {
            foreach ($prices as $productId => [$old]) {
                $q->orWhere(fn ($w) => $w->where('product_id', $productId)->where('price', $old));
            }
        });

        return Transaction::with(['gymkos', 'items' => $oldPriceItems])
            ->where('created_at', '>=', self::DATE.' 00:00:00')
            ->where('created_at', '<', date('Y-m-d', strtotime(self::DATE.' +1 day')).' 00:00:00')
            ->where('status', '!=', 'cancelled')
            ->whereNotIn('code', $this->option('kecuali'))
            ->whereHas('items', $oldPriceItems)
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->orderBy('created_at')->orderBy('id')
            ->get()
            ->map(function (Transaction $trx) use ($prices): array {
                $before = [
                    'total_amount' => (float) $trx->total_amount,
                    'paid_amount' => (float) $trx->paid_amount,
                    'change_amount' => (float) $trx->change_amount,
                ];
                $total = $before['total_amount'] + $trx->items->sum(
                    fn (TransactionItem $i) => $prices[$i->product_id][1] * $i->quantity - (float) $i->subtotal
                );

                // Tunai dengan uang pas / kurang dari total baru: anggap dibayar pas sesuai harga baru
                $paid = $trx->payment_method === 'cash' ? max($before['paid_amount'], $total) : $total;

                return [
                    'trx' => $trx,
                    'items' => $trx->items,
                    'before' => $before,
                    'after' => ['total_amount' => $total, 'paid_amount' => $paid, 'change_amount' => $paid - $total],
                ];
            });
    }

    /** kode => nilai sebelum & sesudah */
    private function summary(Collection $plan): array
    {
        return $plan->mapWithKeys(fn (array $c) => [$c['trx']->code => [
            'sebelum' => $c['before'],
            'sesudah' => $c['after'],
            'item' => $c['items']->map(fn (TransactionItem $i) => "#{$i->id} {$i->quantity}x{$this->rupiah($i->price)}")->all(),
        ]])->all();
    }

    private function change(array $c, string $field): string
    {
        [$before, $after] = [$this->rupiah($c['before'][$field]), $this->rupiah($c['after'][$field])];

        return $before === $after ? $before : "{$before} → {$after}";
    }

    private function rupiah(float|int|string $amount): string
    {
        return number_format((float) $amount, 0, ',', '.');
    }
}
