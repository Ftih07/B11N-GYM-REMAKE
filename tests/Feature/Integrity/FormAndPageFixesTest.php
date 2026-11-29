<?php

namespace Tests\Feature\Integrity;

use App\Filament\Resources\AboutResource\Pages\CreateAbout;
use App\Filament\Resources\MemberResource\Pages\CreateMember;
use App\Models\Member;
use App\Models\MemberMeasurement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Fase 12a: INT-11 (form vs DB), UX-05 (kategori alat), MNT-08 (tombol View All), REL-03/06. */
class FormAndPageFixesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([1 => 'B11N Gym', 2 => 'K1NG Gym', 3 => 'Kost'] as $id => $name) {
            DB::table('gymkos')->insert(['id' => $id, 'name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function test_deskripsi_about_wajib_diisi_bukan_error_sql(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'super_admin']));

        Livewire::test(CreateAbout::class)
            ->fillForm(['title' => 'Tentang', 'gymkos_id' => 1])
            ->call('create')
            ->assertHasFormErrors(['description' => 'required']);
    }

    public function test_email_member_ganda_ditolak_di_form(): void
    {
        Member::create(['gymkos_id' => 1, 'member_code' => 'B-00001', 'name' => 'Lama', 'email' => 'sama@example.test', 'join_date' => '2026-01-01']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        Livewire::test(CreateMember::class)
            ->fillForm(['gymkos_id' => 1, 'name' => 'Baru', 'email' => 'sama@example.test', 'join_date' => '2026-03-01', 'membership_end_date' => '2026-04-01', 'status' => 'active'])
            ->call('create')
            ->assertHasFormErrors(['email' => 'unique']);

        $this->assertSame(1, Member::count());
    }

    public function test_ukuran_tubuh_di_luar_kolom_ditolak_dan_hapus_progres_tanpa_member_aman(): void
    {
        $user = User::factory()->create(['role' => 'customer', 'email' => 'm@example.test']);
        Member::create(['gymkos_id' => 1, 'member_code' => 'B-00001', 'name' => 'M', 'email' => 'm@example.test', 'join_date' => '2026-01-01', 'user_id' => $user->id]);

        $this->actingAs($user)->post(route('measurements.store'), ['weight' => 1000])->assertSessionHasErrors('weight');

        // Akun customer tanpa data member mencoba menghapus progres orang lain → ditolak, bukan 500.
        $owner = Member::first();
        $m = MemberMeasurement::create(['member_id' => $owner->id, 'weight' => 70, 'measured_at' => now()]);
        $stranger = User::factory()->create(['role' => 'customer']);
        $this->actingAs($stranger)->delete(route('measurements.destroy', $m->id))->assertRedirect();
        $this->assertDatabaseHas('member_measurements', ['id' => $m->id]);
    }

    public function test_link_trainer_panjang_tersimpan(): void
    {
        $urls = ['whatsapp' => 'https://wa.me/'.str_repeat('6', 20), 'instagram' => 'https://instagram.com/'.str_repeat('a', 120), 'facebook' => 'https://facebook.com/'.str_repeat('b', 120)];

        DB::table('trainers')->insert(['name' => 'T', 'description' => '-', 'urls' => json_encode($urls), 'image' => 'x.jpg', 'gymkos_id' => 1, 'created_at' => now(), 'updated_at' => now()]);

        $this->assertGreaterThan(255, strlen(DB::table('trainers')->value('urls')));
    }

    public function test_filter_alat_publik_sama_dengan_kategori_admin(): void
    {
        DB::table('equipments')->insert([
            ['gymkos_id' => 1, 'name' => 'Treadmill X', 'slug' => 'treadmill-x', 'category' => 'Cardio', 'created_at' => now(), 'updated_at' => now()],
            ['gymkos_id' => 1, 'name' => 'Kursi Tunggu', 'slug' => 'kursi-tunggu', 'category' => 'Furniture', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->get('/gym/equipments')->assertOk()
            ->assertSee(['Kardio', 'Beban / Strength', 'Furnitur', 'Elektronik'])
            ->assertDontSee('>Machine<', false);

        $this->get('/gym/equipments?category=Furniture')->assertOk()->assertSee('Kursi Tunggu')->assertDontSee('Treadmill X');
    }

    public function test_tombol_view_all_blog_hanya_bila_blog_terbit_lebih_dari_tiga(): void
    {
        $blog = fn (int $i, string $status) => ['title' => "Blog {$i}", 'slug' => "blog-{$i}", 'content' => 'isi', 'image' => 'b.jpg', 'status' => $status, 'created_at' => now()->subMinutes($i), 'updated_at' => now()];
        DB::table('blogs')->insert([$blog(1, 'publish'), $blog(2, 'publish'), $blog(3, 'publish'), $blog(4, 'unpublish'), $blog(5, 'unpublish')]);

        // 3 terbit + 2 belum terbit: dulu tombol muncul karena yang belum terbit ikut dihitung
        $this->get('/')->assertOk()->assertDontSee('View All Posts');
        $this->get('/biin-gym')->assertOk()->assertDontSee('VIEW ALL</a>', false);

        DB::table('blogs')->insert($blog(6, 'publish'));
        $this->get('/')->assertSee('View All Posts');
        $this->get('/biin-gym')->assertSee('VIEW ALL</a>', false);
        $this->get('/king-gym')->assertSee('VIEW ALL', false); // dulu tidak pernah muncul
    }

    public function test_menu_b11n_tidak_error_bila_elemen_tidak_ada(): void
    {
        $this->assertStringContainsString('if (trigger) {', file_get_contents(resource_path('views/gym/biin-gym/index.blade.php')));
    }
}
