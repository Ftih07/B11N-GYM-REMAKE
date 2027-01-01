<?php

namespace Tests\Feature\Integrity;

use App\Filament\Resources\FinanceResource\Pages\ListFinances;
use App\Filament\Resources\MemberResource\Pages\ListMembers;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Filament\Resources\TransactionResource\Pages\ListTransactions;
use App\Models\Attendance;
use App\Models\Finance;
use App\Models\Member;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\MemberCodeService;
use App\Services\SalesAnalytics;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

/** Fase 12b: INT-13 + SEC-03. Hapus = pindah ke tempat sampah; laporan & kode tetap benar. */
class SoftDeleteTest extends TestCase
{
    use RefreshDatabase;

    private int $trainer;

    private int $store;

    protected function setUp(): void
    {
        parent::setUp();
        // Data tes bertanggal November 2026, sedangkan daftar Keuangan default-nya memfilter ke bulan berjalan
        $this->travelTo('2026-11-15 12:00:00');
        foreach ([1 => 'B11N Gym', 2 => 'K1NG Gym'] as $id => $name) {
            DB::table('gymkos')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->trainer = DB::table('trainers')->insertGetId(['name' => 'Kasir', 'description' => '-', 'urls' => '[]', 'image' => 'x.jpg', 'gymkos_id' => 1, 'created_at' => now(), 'updated_at' => now()]);
        $this->store = DB::table('stores')->insertGetId(['title' => 'Toko', 'description' => '-', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function product(string $name = 'Air Mineral'): Product
    {
        $id = (string) Str::uuid();
        DB::table('products')->insert(['id' => $id, 'name' => $name, 'slug' => Str::slug($name), 'description' => '-', 'price' => 5000, 'status' => 'ready', 'stores_id' => $this->store, 'created_at' => now(), 'updated_at' => now()]);

        return Product::findOrFail($id);
    }

    private function sale(Product $product, string $at = '2026-11-10 10:00:00', int $qty = 2): Transaction
    {
        $trx = Transaction::create(['trainer_id' => $this->trainer, 'gymkos_id' => 1, 'customer_name' => 'Umum', 'payment_method' => 'cash', 'total_amount' => 5000 * $qty, 'paid_amount' => 5000 * $qty, 'change_amount' => 0, 'status' => 'paid', 'created_at' => $at, 'updated_at' => $at]);
        $trx->items()->create(['product_id' => $product->id, 'product_name' => $product->name, 'quantity' => $qty, 'price' => 5000, 'subtotal' => 5000 * $qty]);

        return $trx;
    }

    public function test_hapus_transaksi_lunas_masuk_tempat_sampah_dengan_jejak_dan_keluar_dari_laporan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $trx = $this->sale($this->product());
        $this->assertSame(1, DB::table('finances')->where('type', 'income')->count());

        $this->actingAs($admin);
        Livewire::test(ListTransactions::class)->callTableAction('delete', $trx);

        $trx->refresh();
        $this->assertTrue($trx->trashed());
        $this->assertSame($admin->id, $trx->deleted_by, 'siapa yang menghapus tercatat');
        $this->assertSame(0, DB::table('finances')->count(), 'pemasukan keluar dari laporan');
        $this->assertSame(0, SalesAnalytics::make(['start_date' => '2026-11-01', 'end_date' => '2026-11-30'])->trx()->count());

        // Di panel: pilih filter "Tempat sampah" dulu, lalu Pulihkan
        Livewire::test(ListTransactions::class)->filterTable('trashed', true)->callTableAction('restore', $trx);
        $this->assertFalse($trx->refresh()->trashed());
        $this->assertNull($trx->deleted_by);
        $this->assertSame(1, DB::table('finances')->where('type', 'income')->count(), 'dipulihkan → pemasukan kembali');
    }

    public function test_produk_terjual_bisa_dihapus_tanpa_error_dan_tidak_bisa_dihapus_permanen(): void
    {
        $sold = $this->product('Air Mineral');
        $trx = $this->sale($sold);
        $unsold = $this->product('Kopi');

        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        Livewire::test(ListProducts::class)->callTableAction('delete', $sold)->callTableAction('delete', $unsold);

        $this->assertSoftDeleted('products', ['id' => $sold->id]);
        $this->assertSoftDeleted('products', ['id' => $unsold->id]);
        $this->get('/biin-king-gym-store')->assertOk()->assertDontSee('Air Mineral');
        $this->assertSame('Air Mineral', $trx->items()->first()->product->name, 'transaksi lama tetap menampilkan produknya');

        Livewire::test(ListProducts::class)
            ->assertTableActionHidden('forceDelete', $sold->fresh())
            ->assertTableActionVisible('forceDelete', $unsold->fresh());
    }

    public function test_hapus_permanen_hanya_untuk_super_admin(): void
    {
        $member = Member::create(['gymkos_id' => 1, 'member_code' => 'B-00001', 'name' => 'Budi', 'join_date' => '2026-01-01']);
        $member->delete();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(ListMembers::class)->assertTableActionHidden('forceDelete', $member)->assertTableActionVisible('restore', $member);

        $this->actingAs(User::factory()->create(['role' => 'super_admin']));
        Livewire::test(ListMembers::class)->assertTableActionVisible('forceDelete', $member);
    }

    public function test_hapus_member_menyimpan_riwayat_dan_kodenya_tidak_dipakai_ulang(): void
    {
        $member = Member::create(['gymkos_id' => 1, 'member_code' => 'B-00007', 'name' => 'Budi', 'join_date' => '2026-01-01', 'status' => 'active', 'membership_end_date' => now()->addMonth()]);
        Attendance::create(['member_id' => $member->id, 'gymkos_id' => 1, 'method' => 'manual', 'check_in_time' => now()->subDay()]);

        $member->delete();

        $this->assertSame(1, Attendance::count(), 'riwayat absensi tidak ikut terhapus');
        $this->assertSame('Budi', Attendance::first()->member->name);
        $this->assertSame('B-00008', app(MemberCodeService::class)->preview(1), 'kode member di tempat sampah tidak dipakai ulang');
        $this->assertNull(app(AttendanceService::class)->findMemberByCode('B-00007'), 'member terhapus tidak bisa absen');
    }

    public function test_perintah_bersihkan_transaksi_ocr_kembar(): void
    {
        $p = $this->product();
        $keep = $this->sale($p, '2026-05-16 10:09:05');
        $dup = $this->sale($p, '2026-05-16 10:09:05');
        $differentItems = $this->sale($p, '2026-07-12 08:45:33', 1);
        $sameTimeOtherItems = Transaction::create(['trainer_id' => $this->trainer, 'gymkos_id' => 1, 'customer_name' => 'Umum', 'payment_method' => 'cash', 'total_amount' => 5000, 'paid_amount' => 5000, 'change_amount' => 0, 'status' => 'paid', 'created_at' => '2026-07-12 08:45:33', 'updated_at' => '2026-07-12 08:45:33']);
        $sameTimeOtherItems->items()->create(['product_id' => $this->product('Kopi')->id, 'product_name' => 'Kopi', 'quantity' => 1, 'price' => 5000, 'subtotal' => 5000]);
        $this->assertSame(4, DB::table('finances')->count());

        // Tanpa --hapus: hanya daftar
        $this->artisan('transaksi:ganda-ocr')->expectsOutputToContain('1 salinan kembar')->assertSuccessful();
        $this->assertSame(0, Transaction::onlyTrashed()->count());

        $this->artisan('transaksi:ganda-ocr', ['--hapus' => true])
            ->expectsConfirmation('Pindahkan 1 salinan kembar ke tempat sampah?', 'yes')
            ->assertSuccessful();

        $this->assertFalse($keep->refresh()->trashed());
        $this->assertTrue($dup->refresh()->trashed());
        $this->assertFalse($differentItems->refresh()->trashed(), 'isi item beda → tidak disentuh');
        $this->assertFalse($sameTimeOtherItems->refresh()->trashed());
        $this->assertSame(3, DB::table('finances')->count(), 'pemasukan ganda ikut keluar dari laporan');

        // Sisa: pasangan berwaktu & total sama tetapi item berbeda → hanya dilaporkan untuk dicek manual
        $this->artisan('transaksi:ganda-ocr')
            ->expectsOutputToContain('0 salinan kembar')
            ->expectsOutputToContain('isi item berbeda: TIDAK disentuh')
            ->assertSuccessful();
    }

    public function test_hapus_pengeluaran_masuk_tempat_sampah_dan_keluar_dari_laporan(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $expense = Finance::create(['gymkos_id' => 1, 'type' => 'expense', 'amount' => 75000, 'description' => 'Bayar listrik', 'date' => '2026-11-12']);
        $report = fn (): float => (float) SalesAnalytics::make(['start_date' => '2026-11-01', 'end_date' => '2026-11-30'])->finance('expense')->sum('amount');
        $this->assertSame(75000.0, $report());

        $this->actingAs($admin);
        Livewire::test(ListFinances::class)->callTableAction('delete', $expense);

        $expense->refresh();
        $this->assertTrue($expense->trashed());
        $this->assertSame($admin->id, $expense->deleted_by);
        $this->assertSame(0.0, $report(), 'pengeluaran di tempat sampah tidak dihitung');

        // Kolom "Dihapus oleh" muncul sendiri saat filter Tempat sampah dipakai; Edit disembunyikan di baris terhapus
        Livewire::test(ListFinances::class)->assertTableColumnHidden('deletedBy.name');
        Livewire::test(ListFinances::class)->filterTable('trashed', false)
            ->assertTableColumnVisible('deletedBy.name')
            ->assertSee($admin->name)
            ->assertTableActionHidden('edit', $expense);

        Livewire::test(ListFinances::class)->filterTable('trashed', true)->callTableAction('restore', $expense);
        $this->assertFalse($expense->refresh()->trashed());
        $this->assertNull($expense->deleted_by);
        $this->assertSame(75000.0, $report());
    }

    public function test_pemasukan_otomatis_dari_transaksi_hanya_diubah_lewat_transaksinya(): void
    {
        $trx = $this->sale($this->product());
        $income = Finance::where('transaction_id', $trx->id)->firstOrFail();
        $manual = Finance::create(['gymkos_id' => 1, 'type' => 'expense', 'amount' => 1000, 'description' => 'Plastik', 'date' => '2026-11-10']);

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        Livewire::test(ListFinances::class)
            ->assertTableActionHidden('delete', $income)
            ->assertTableActionHidden('edit', $income)
            ->assertTableActionVisible('delete', $manual)
            ->callTableBulkAction('delete', [$income, $manual]);

        $this->assertFalse($income->refresh()->trashed(), '"Hapus pilihan" melewati pemasukan dari transaksi');
        $this->assertTrue($manual->refresh()->trashed());
        $this->get(route('filament.admin.resources.finances.edit', $income))->assertForbidden();

        // Transaksi dihapus lalu dipulihkan: pemasukannya tetap satu baris, tidak ada sisa di tempat sampah
        $trx->delete();
        $trx->restore();
        $this->assertSame(1, Finance::withTrashed()->where('transaction_id', $trx->id)->count());
    }

    public function test_pesan_validasi_bahasa_indonesia(): void
    {
        app()->setLocale('id');

        $errors = validator(['email' => 'bukan-email'], ['email' => 'required|email', 'name' => 'required'])->errors();

        $this->assertSame('Email harus berupa alamat email yang valid.', $errors->first('email'));
        $this->assertSame('Nama wajib diisi.', $errors->first('name'));
    }
}
