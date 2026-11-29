<?php

namespace Tests\Feature\Integrity;

use App\Filament\Resources\MemberResource\Pages\CreateMember;
use App\Imports\MemberImport;
use App\Models\Member;
use App\Models\User;
use App\Services\MemberCodeService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

/** Fase 8: INT-05 (ID member unik & dibuat saat simpan), INT-12 (skema migration = produksi). */
class DataIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([1 => 'B11N Gym', 2 => 'K1NG Gym', 3 => 'Kost'] as $id => $name) {
            DB::table('gymkos')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function member(string $code, int $gymkosId = 1): Member
    {
        return Member::create(['gymkos_id' => $gymkosId, 'member_code' => $code, 'name' => 'M '.$code, 'join_date' => '2026-01-01']);
    }

    public function test_kode_berikutnya_dari_nomor_terbesar_per_prefix(): void
    {
        $codes = app(MemberCodeService::class);
        $this->assertSame('B-00001', $codes->preview(1));

        $this->member('B-00002');
        $this->member('B-00041'); // ada celah karena member dihapus
        $this->member('K-00007', 2);
        $this->member('K-00009', 3); // cabang lain ber-prefix K berbagi urutan

        $this->assertSame('B-00042', $codes->preview(1));
        $this->assertSame('K-00010', $codes->preview(2));

        $created = $codes->createMember(['gymkos_id' => 2, 'member_code' => 'K-00001', 'name' => 'Baru', 'join_date' => '2026-02-01']);
        $this->assertSame('K-00010', $created->member_code, 'kode dari luar diabaikan');
    }

    public function test_database_menolak_id_member_dobel(): void
    {
        $this->member('B-00001');

        $this->expectException(UniqueConstraintViolationException::class);
        $this->member('b-00001'); // MySQL membandingkan tanpa beda huruf
    }

    public function test_form_admin_memakai_nomor_berikutnya_bila_perkiraan_keburu_dipakai(): void
    {
        $this->member('B-00004');
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $page = Livewire::test(CreateMember::class)
            ->fillForm(['gymkos_id' => 1, 'name' => 'Andi', 'join_date' => '2026-03-01', 'membership_end_date' => '2026-04-01', 'status' => 'active'])
            ->assertFormSet(['member_code' => 'B-00005']);

        $this->member('B-00005'); // admin lain menyimpan lebih dulu

        $page->call('create')->assertHasNoFormErrors()->assertNotified('Member tersimpan dengan ID B-00006');

        $this->assertSame('B-00006', Member::where('name', 'Andi')->value('member_code'));
    }

    public function test_form_admin_tidak_bisa_mengubah_id_member_lewat_state(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(CreateMember::class)
            ->fillForm(['gymkos_id' => 1, 'name' => 'Budi', 'join_date' => '2026-03-01', 'membership_end_date' => '2026-04-01', 'status' => 'active'])
            ->set('data.member_code', 'B-99999')
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('B-00001', Member::where('name', 'Budi')->value('member_code'));
    }

    public function test_import_melewati_kode_terpakai_dan_membuat_kode_yang_kosong(): void
    {
        $this->member('B-00003');

        $import = $this->import([
            ['B-00003', '2026-12-31', 'Sudah Ada', '', '2026-01-05'],   // baris 2: ada di DB
            ['', '2026-12-31', 'Tanpa Kode', '', '2026-01-05'],         // baris 3: dibuat otomatis
            ['B-00010', '2026-12-31', 'Pertama', '', '2026-01-05'],     // baris 4
            ['b-00010', '2026-12-31', 'Dobel di File', '', '2026-01-05'], // baris 5: dobel (beda huruf)
            ['', '2026-12-31', 'Tanpa Kode 2', '', '2026-01-05'],       // baris 6
        ]);

        $this->assertSame(3, $import->imported);
        $this->assertSame(['baris 2 (B-00003, Sudah Ada)', 'baris 5 (b-00010, Dobel di File)'], $import->skipped);
        $this->assertSame('B-00004', Member::where('name', 'Tanpa Kode')->value('member_code'));
        $this->assertSame('B-00005', Member::where('name', 'Tanpa Kode 2')->value('member_code'));
        $this->assertSame(1, Member::where('member_code', 'B-00003')->count());
        $this->assertDatabaseMissing('members', ['name' => 'Dobel di File']);
    }

    public function test_skema_hasil_migration_sama_dengan_produksi(): void
    {
        $this->assertSame(['id', 'name', 'created_at', 'updated_at'], Schema::getColumnListing('category_products'));
        $this->assertSame(['id', 'title', 'created_at', 'updated_at'], Schema::getColumnListing('category_trainings'));
        $this->assertSame('text', Schema::getColumnType('users', 'profile_picture'));

        $measuredAt = collect(Schema::getColumns('member_measurements'))->firstWhere('name', 'measured_at');
        $this->assertNull($measuredAt['default'], 'default tanggal beku harus hilang');

        $unique = collect(Schema::getIndexes('members'))->first(fn ($i) => $i['columns'] === ['member_code']);
        $this->assertTrue($unique['unique'] ?? false, 'member_code harus ber-index UNIQUE');
    }

    public function test_form_kategori_hanya_butuh_nama(): void
    {
        DB::table('category_products')->insert(['name' => 'Minuman', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('category_trainings')->insert(['title' => 'Kardio', 'created_at' => now(), 'updated_at' => now()]);

        $this->assertDatabaseHas('category_products', ['name' => 'Minuman']);
        $this->assertDatabaseHas('category_trainings', ['title' => 'Kardio']);
    }

    private function import(array $rows): MemberImport
    {
        $sheet = new class([['Kode', 'Berlaku Sampai', 'Nama', 'HP', 'Tgl Join'], ...$rows]) implements FromArray
        {
            public function __construct(private array $rows) {}

            public function array(): array
            {
                return $this->rows;
            }
        };
        $path = sys_get_temp_dir().'/import-member-'.uniqid().'.xlsx';
        file_put_contents($path, Excel::raw($sheet, ExcelFormat::XLSX));

        Excel::import($import = new MemberImport(1), new UploadedFile($path, 'member.xlsx', null, null, true));
        @unlink($path);

        return $import;
    }
}
