<?php

namespace Tests\Feature\Performance;

use App\Exports\AttendanceExport;
use App\Exports\FinanceExport;
use App\Exports\MaintenanceExport;
use App\Exports\MemberExport;
use App\Exports\SurveyExport;
use App\Exports\TransactionExport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** PERF-04 (fase 11): ekspor bulanan memakai rentang tanggal; batas bulan harus tetap tepat. */
class ExportMonthFilterTest extends TestCase
{
    use RefreshDatabase;

    /** Dua di luar (akhir Okt, awal Des), dua di dalam (awal & akhir Nov). */
    private const MOMENTS = [
        'luar-okt' => '2026-10-31 23:59:59',
        'awal-nov' => '2026-11-01 00:00:00',
        'akhir-nov' => '2026-11-30 23:59:59',
        'luar-des' => '2026-12-01 00:00:00',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('gymkos')->insert(['id' => 1, 'name' => 'B11N Gym', 'created_at' => now(), 'updated_at' => now()]);
    }

    private function assertNovemberOnly($export, string $labelColumn): void
    {
        $labels = $export->query()->get()->pluck($labelColumn)->sort()->values()->all();

        $this->assertSame(['akhir-nov', 'awal-nov'], $labels);
    }

    public function test_ekspor_absensi_transaksi_survei_maintenance_kolom_timestamp(): void
    {
        $equipmentId = DB::table('equipments')->insertGetId(['gymkos_id' => 1, 'name' => 'Treadmill', 'category' => 'Cardio', 'created_at' => now(), 'updated_at' => now()]);

        foreach (self::MOMENTS as $label => $at) {
            DB::table('attendances')->insert(['gymkos_id' => 1, 'method' => 'manual', 'visitor_name' => $label, 'check_in_time' => $at, 'created_at' => $at, 'updated_at' => $at]);
            DB::table('transactions')->insert(['code' => 'TRX-'.$label, 'gymkos_id' => 1, 'payment_method' => 'cash', 'customer_name' => $label, 'created_at' => $at, 'updated_at' => $at]);
            DB::table('surveys')->insert(['name' => $label, 'email' => "{$label}@x.test", 'phone' => '0812', 'fitness_goal' => 'sehat', 'rating_equipment' => 5, 'rating_cleanliness' => 5, 'nps_score' => 9, 'created_at' => $at, 'updated_at' => $at]);
            DB::table('maintenance_reports')->insert(['gymkos_id' => 1, 'equipment_id' => $equipmentId, 'reporter_name' => $label, 'description' => '-', 'severity' => 'low', 'created_at' => $at, 'updated_at' => $at]);
        }

        $this->assertNovemberOnly(new AttendanceExport(11, 2026), 'visitor_name');
        $this->assertNovemberOnly(new TransactionExport(11, 2026), 'customer_name');
        $this->assertNovemberOnly(new SurveyExport(11, 2026), 'name');
        $this->assertNovemberOnly(new MaintenanceExport(11, 2026), 'reporter_name');

        $this->assertCount(4, (new SurveyExport('all', 'all'))->query()->get(), 'pilihan "semua" tetap utuh');
    }

    public function test_ekspor_keuangan_dan_member_kolom_date(): void
    {
        foreach (self::MOMENTS as $label => $at) {
            $date = substr($at, 0, 10);
            DB::table('finances')->insert(['gymkos_id' => 1, 'type' => 'income', 'amount' => 1000, 'description' => $label, 'date' => $date, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('members')->insert(['gymkos_id' => 1, 'member_code' => 'B-'.str_pad((string) (count(DB::table('members')->get()) + 1), 5, '0', STR_PAD_LEFT), 'name' => $label, 'join_date' => $date, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        }

        $this->assertNovemberOnly(new FinanceExport(11, 2026), 'description');
        $this->assertNovemberOnly(new MemberExport('period', 11, 2026), 'name');
        $this->assertCount(4, (new MemberExport('all'))->query()->get());
    }

    public function test_desember_ke_januari_tahun_berikutnya(): void
    {
        DB::table('finances')->insert([
            ['gymkos_id' => 1, 'type' => 'income', 'amount' => 1, 'description' => 'des', 'date' => '2026-12-31', 'created_at' => now(), 'updated_at' => now()],
            ['gymkos_id' => 1, 'type' => 'income', 'amount' => 1, 'description' => 'jan', 'date' => '2027-01-01', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->assertSame(['des'], (new FinanceExport(12, 2026))->query()->pluck('description')->all());
        $this->assertSame(['jan'], (new FinanceExport('01', '2027'))->query()->pluck('description')->all());
    }
}
