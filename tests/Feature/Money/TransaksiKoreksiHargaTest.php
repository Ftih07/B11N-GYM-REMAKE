<?php

namespace Tests\Feature\Money;

use App\Models\Transaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Koreksi sekali pakai harga membership 1 Januari 2027 (transaksi:koreksi-harga). */
class TransaksiKoreksiHargaTest extends TestCase
{
    use RefreshDatabase;

    private string $weekly;

    private string $monthly;

    private string $water;

    protected function setUp(): void
    {
        parent::setUp();
        $now = now();
        DB::table('gymkos')->insert(['id' => 2, 'name' => 'K1NG Gym', 'created_at' => $now, 'updated_at' => $now]);
        DB::table('stores')->insert(['id' => 3, 'title' => 'Toko Gym', 'description' => '-', 'created_at' => $now, 'updated_at' => $now]);
        $this->weekly = $this->product('Membership Member Mingguan', 40000);
        $this->monthly = $this->product('Membership Member Bulanan', 95000);
        $this->water = $this->product('Air', 90000); // harga sama dengan bulanan lama, tetapi bukan membership
    }

    private function product(string $name, int $price): string
    {
        $id = (string) Str::uuid();
        DB::table('products')->insert([
            'id' => $id, 'name' => $name, 'slug' => Str::slug($name), 'description' => '-', 'price' => $price,
            'status' => 'ready', 'stores_id' => 3, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
    }

    /** @param list<array{string, int, int}> $items [produk, jumlah, harga] */
    private function sale(array $items, string $time = '2027-01-01 12:30:00', string $method = 'qris', ?int $paid = null, string $status = 'paid'): Transaction
    {
        $total = array_sum(array_map(fn ($i) => $i[1] * $i[2], $items));
        $paid ??= $total;
        $trx = Transaction::create([
            'gymkos_id' => 2, 'payment_method' => $method, 'status' => $status, 'total_amount' => $total,
            'paid_amount' => $paid, 'change_amount' => $paid - $total, 'created_at' => $time,
        ]);
        foreach ($items as [$product, $qty, $price]) {
            $trx->items()->create(['product_id' => $product, 'product_name' => 'x', 'quantity' => $qty, 'price' => $price, 'subtotal' => $qty * $price]);
        }

        return $trx;
    }

    private function assertMoney(Transaction $trx, int $total, int $paid, int $change): void
    {
        $trx->refresh();
        $this->assertEquals([$total, $paid, $change], [(float) $trx->total_amount, (float) $trx->paid_amount, (float) $trx->change_amount]);
        $this->assertEquals($total, DB::table('finances')->where('transaction_id', $trx->id)->sum('amount'));
        $this->assertEquals($total, $trx->items()->sum('subtotal'));
    }

    private function apply(int $count, array $options = []): void
    {
        $this->artisan('transaksi:koreksi-harga', ['--terapkan' => true, ...$options])
            ->expectsConfirmation("Koreksi {$count} transaksi di atas?", 'yes')->assertSuccessful();
    }

    public function test_tanpa_terapkan_atau_ditolak_tidak_mengubah_apa_pun(): void
    {
        $trx = $this->sale([[$this->monthly, 1, 90000]]);

        $this->artisan('transaksi:koreksi-harga')->expectsOutputToContain('1 transaksi, total bertambah Rp5.000')->assertSuccessful();
        $this->artisan('transaksi:koreksi-harga', ['--terapkan' => true])
            ->expectsConfirmation('Koreksi 1 transaksi di atas?', 'no')->assertSuccessful();

        $this->assertMoney($trx, 90000, 90000, 0);
    }

    public function test_harga_lama_dikoreksi_sampai_ke_keuangan_dan_aman_diulang(): void
    {
        $qris = $this->sale([[$this->monthly, 1, 90000]]);
        $exactCash = $this->sale([[$this->monthly, 1, 90000]], method: 'cash');
        $cashWithChange = $this->sale([[$this->weekly, 2, 35000], [$this->water, 1, 90000]], method: 'cash', paid: 200000);

        $this->apply(3);

        $this->assertMoney($qris, 95000, 95000, 0);
        $this->assertMoney($exactCash, 95000, 95000, 0);
        $this->assertMoney($cashWithChange, 170000, 200000, 30000);
        $this->assertSame('2027-01-01 12:30:00', $qris->created_at->format('Y-m-d H:i:s'));
        $this->assertSame(3, DB::table('finances')->count());

        $this->artisan('transaksi:koreksi-harga', ['--terapkan' => true])
            ->expectsOutputToContain('Tidak ada transaksi')->assertSuccessful();
    }

    public function test_hanya_menyentuh_membership_harga_lama_di_tanggal_itu(): void
    {
        $untouched = [
            $this->sale([[$this->monthly, 1, 90000]], '2026-12-31 23:59:59'),
            $this->sale([[$this->monthly, 1, 90000]], '2027-01-02 00:00:00'),
            $this->sale([[$this->weekly, 1, 40000]]),
            $this->sale([[$this->water, 1, 90000]]),
            $skipped = $this->sale([[$this->monthly, 1, 90000]]),
        ];
        $cancelled = $this->sale([[$this->monthly, 1, 90000]], status: 'cancelled');
        $trashed = $this->sale([[$this->monthly, 1, 90000]]);
        $trashed->delete();
        $first = $this->sale([[$this->weekly, 1, 35000]], '2027-01-01 00:00:00');
        $last = $this->sale([[$this->weekly, 1, 35000]], '2027-01-01 23:59:59');
        $before = array_map(fn (Transaction $t) => (float) $t->total_amount, $untouched);

        $this->apply(2, ['--kecuali' => [$skipped->code]]);

        foreach ($untouched as $i => $trx) {
            $this->assertMoney($trx, (int) $before[$i], (int) $before[$i], 0);
        }
        $this->assertEquals(90000, $cancelled->refresh()->total_amount);
        $this->assertEquals(90000, $trashed->refresh()->total_amount);
        $this->assertMoney($first, 40000, 40000, 0);
        $this->assertMoney($last, 40000, 40000, 0);
    }

    public function test_berhenti_bila_harga_produk_belum_harga_baru(): void
    {
        $trx = $this->sale([[$this->monthly, 1, 90000]]);
        DB::table('products')->where('id', $this->weekly)->update(['price' => 35000]);

        $this->artisan('transaksi:koreksi-harga', ['--terapkan' => true])->assertFailed();
        $this->assertMoney($trx, 90000, 90000, 0);
    }
}
