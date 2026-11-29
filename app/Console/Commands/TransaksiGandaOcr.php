<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Bersihkan transaksi OCR yang tercatat dua kali sebelum API idempoten (fase 12a).
 * Kembar = kasir, cabang, total, status, waktu (sampai detik) DAN isi item sama persis.
 * Yang pertama dipertahankan; sisanya dipindah ke tempat sampah (bisa dipulihkan dari admin Transaksi).
 * Tanpa --hapus hanya menampilkan daftar.
 */
class TransaksiGandaOcr extends Command
{
    protected $signature = 'transaksi:ganda-ocr {--hapus : Pindahkan salinan kembar ke tempat sampah (setelah konfirmasi)}';

    protected $description = 'Daftar (dan opsional bersihkan) transaksi OCR yang tercatat ganda';

    public function handle(): int
    {
        $groups = DB::table('transactions')
            ->whereNull('deleted_at')
            ->whereNotNull('trainer_id')
            ->select('trainer_id', 'gymkos_id', 'total_amount', 'status', 'created_at')
            ->groupBy('trainer_id', 'gymkos_id', 'total_amount', 'status', 'created_at')
            ->havingRaw('COUNT(*) > 1')
            ->orderBy('created_at')
            ->get();

        $rows = [];
        $duplicates = collect();
        $different = 0;

        foreach ($groups as $g) {
            $trx = Transaction::with('items')
                ->where(['trainer_id' => $g->trainer_id, 'gymkos_id' => $g->gymkos_id, 'total_amount' => $g->total_amount, 'status' => $g->status, 'created_at' => $g->created_at])
                ->orderBy('id')
                ->get();

            $keep = $trx->first();
            $same = $trx->slice(1)->filter(fn (Transaction $t) => $this->signature($t->items) === $this->signature($keep->items));
            $different += $trx->count() - 1 - $same->count();
            $duplicates = $duplicates->merge($same);

            $rows[] = [
                $g->created_at,
                $g->gymkos_id,
                $g->trainer_id,
                'Rp'.number_format((float) $g->total_amount, 0, ',', '.'),
                $keep->code,
                $same->pluck('code')->implode(', ') ?: '-',
                $keep->items->map(fn ($i) => "{$i->quantity}x {$i->product_name}")->implode(', '),
            ];
        }

        if ($rows === []) {
            $this->info('Tidak ada transaksi OCR kembar.');

            return self::SUCCESS;
        }

        $this->table(['Waktu', 'Cabang', 'Kasir', 'Total', 'Dipertahankan', 'Kembar (akan dihapus)', 'Item'], $rows);
        $total = $duplicates->sum(fn (Transaction $t) => (float) $t->total_amount);
        $this->line(count($rows).' kelompok, '.$duplicates->count().' salinan kembar, total Rp'.number_format($total, 0, ',', '.').'.');
        if ($different > 0) {
            $this->warn("{$different} transaksi berwaktu & total sama tetapi isi item berbeda: TIDAK disentuh, cek manual.");
        }

        if (! $this->option('hapus')) {
            $this->info('Belum ada yang diubah. Jalankan dengan --hapus untuk memindahkan salinan kembar ke tempat sampah.');

            return self::SUCCESS;
        }

        if ($duplicates->isEmpty() || ! $this->confirm("Pindahkan {$duplicates->count()} salinan kembar ke tempat sampah?")) {
            return self::SUCCESS;
        }

        $duplicates->each(fn (Transaction $t) => $t->delete()); // observer ikut menghapus baris finance-nya
        Log::warning('Transaksi OCR kembar dipindah ke tempat sampah', ['codes' => $duplicates->pluck('code')->all()]);
        $this->info('Selesai. Bisa dipulihkan dari admin Transaksi → filter "Tempat sampah".');

        return self::SUCCESS;
    }

    private function signature(Collection $items): string
    {
        return $items->map(fn ($i) => implode(':', [$i->product_id, (int) $i->quantity, number_format((float) $i->subtotal, 2, '.', '')]))
            ->sort()->implode('|');
    }
}
