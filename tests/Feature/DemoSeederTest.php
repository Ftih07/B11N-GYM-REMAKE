<?php

namespace Tests\Feature;

use App\Filament\Resources\MemberResource;
use App\Filament\Resources\TransactionResource;
use App\Models\Blog;
use App\Models\Equipment;
use App\Models\Finance;
use App\Models\Member;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\MembershipStatusService;
use Database\Seeders\DemoSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Data demo untuk UAT/lomba: semua halaman publik & panel harus terbuka tanpa error. */
class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DemoSeeder::class);
    }

    public function test_data_demo_lengkap_dan_konsisten(): void
    {
        $this->assertSame(13, Member::count());
        $this->assertSame(['B-00001', 'K-00001'], [Member::where('name', 'Andi Pratama')->value('member_code'), Member::where('name', 'Eko Saputra')->value('member_code')]);
        $this->assertSame(Member::where('name', 'Andi Pratama')->value('user_id'), User::where('email', 'member@demo.test')->value('id'));

        // Setiap transaksi lunas punya tepat satu baris pemasukan (TransactionObserver)
        $paid = Transaction::where('status', 'paid')->count();
        $this->assertGreaterThan(20, $paid);
        $this->assertSame($paid, Finance::whereNotNull('transaction_id')->count());
        $this->assertTrue(Transaction::where('status', 'pending')->exists());

        Storage::disk('public')->assertExists('demo/b11n.jpg');

        // Satu member sengaja "active" walau sudah lewat masa berlaku, untuk uji kedaluwarsa otomatis
        $this->assertSame(1, app(MembershipStatusService::class)->expireOverdue());
        $this->assertSame('inactive', Member::where('name', 'Indra Wijaya')->value('status'));
    }

    public function test_seeder_menolak_database_yang_sudah_berisi_data(): void
    {
        $this->seed(DemoSeeder::class);

        $this->assertSame(13, Member::count());
    }

    public function test_halaman_publik_terbuka(): void
    {
        $urls = [
            '/', '/biin-gym', '/king-gym', '/kost-istana-merdeka-3', '/legal', '/blogs', '/survey',
            '/biin-king-gym-store', '/biin-king-gym-store?category=1', '/gym/equipments', '/maintenance-report', '/login',
            '/blogs/'.Blog::where('status', 'publish')->value('slug'),
            '/product/'.Product::value('slug'),
            '/gym/equipments/'.Equipment::where('status', 'active')->value('slug'),
            '/absen/'.DemoSeeder::ABSEN_TOKENS[1],
            '/absen/'.DemoSeeder::ABSEN_TOKENS[2],
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/blogs/'.Blog::where('status', 'unpublish')->value('slug'))->assertNotFound();
    }

    public function test_semua_halaman_panel_terbuka_dengan_data_demo(): void
    {
        $this->actingAs(User::where('email', 'superadmin@demo.test')->first());

        $panel = Filament::getPanel('admin');
        $urls = [$panel->getUrl()];
        foreach ($panel->getResources() as $resource) {
            if ($resource::hasPage('index')) {
                $urls[] = $resource::getUrl('index');
            }
        }
        foreach ($panel->getPages() as $page) {
            if ($page::canAccess()) {
                $urls[] = $page::getUrl();
            }
        }
        $urls[] = MemberResource::getUrl('edit', ['record' => Member::first()]);
        $urls[] = TransactionResource::getUrl('edit', ['record' => Transaction::first()]);
        $urls[] = route('print.struk', Transaction::where('status', 'paid')->value('code'));

        foreach (array_unique($urls) as $url) {
            $this->get($url)->assertOk();
        }
    }
}
