<?php

namespace Database\Seeders;

use App\Models\About;
use App\Models\Attendance;
use App\Models\Blog;
use App\Models\CategoryProduct;
use App\Models\CategoryTraining;
use App\Models\Equipment;
use App\Models\Facilities;
use App\Models\Finance;
use App\Models\Gallery;
use App\Models\GalleryEquipment;
use App\Models\MaintenanceReport;
use App\Models\Member;
use App\Models\MembershipRenewal;
use App\Models\Product;
use App\Models\QrCode;
use App\Models\Survey;
use App\Models\Testimoni;
use App\Models\Trainer;
use App\Models\TrainingProgram;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data demo untuk mencoba aplikasi / UAT di lokal: `php artisan migrate --seed`.
 *
 * Semua orang, email, dan nomor di sini fiktif (domain .test). Seeder ini menolak berjalan
 * di produksi dan di database yang sudah berisi member, agar tidak tercampur data asli.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'Demo12345!';

    /** Token absen mandiri tetap agar URL di dokumen UAT selalu sama. */
    public const ABSEN_TOKENS = [
        1 => 'demob11ngym0000000000001',
        2 => 'demok1nggym0000000000002',
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DemoSeeder tidak boleh dijalankan di produksi.');

            return;
        }

        if (Member::withTrashed()->exists() || DB::table('gymkos')->exists()) {
            $this->command?->error('Database sudah berisi data. DemoSeeder hanya untuk database kosong (php artisan migrate:fresh --seed).');

            return;
        }

        $images = $this->copyImages();

        DB::transaction(function () use ($images) {
            $this->seedBranches();
            $users = $this->seedUsers();
            $trainers = $this->seedTrainers($images);
            $this->seedWebsiteContent($images);
            $products = $this->seedStore($images);
            $members = $this->seedMembers($users);
            $this->seedAttendances($members);
            $this->seedTransactions($trainers, $products);
            $this->seedFinances();
            $this->seedEquipments($images);
            $this->seedSurveys();
            $this->seedQrCodes();
        });

        $this->command?->info('Data demo siap. Login panel admin di /admin:');
        $this->command?->table(['Peran', 'Email', 'Password'], [
            ['super_admin', 'superadmin@demo.test', self::PASSWORD],
            ['admin', 'admin@demo.test', self::PASSWORD],
            ['customer (tidak boleh masuk panel)', 'member@demo.test', self::PASSWORD],
        ]);
        $this->command?->line('Absen mandiri B11N: '.route('self-checkin', ['token' => self::ABSEN_TOKENS[1]]));
        $this->command?->line('Absen mandiri K1NG: '.route('self-checkin', ['token' => self::ABSEN_TOKENS[2]]));
    }

    /** Salin beberapa foto dari public/assets ke disk public agar halaman tidak menampilkan gambar rusak. */
    private function copyImages(): array
    {
        $sources = [
            'b11n' => 'assets/Hero/b11ngym.jpg',
            'b11n2' => 'assets/home/biin-gym.jpg',
            'k1ng' => 'assets/king-gym/hero.jpg',
            'k1ng2' => 'assets/home/king-gym.jpg',
            'kost' => 'assets/home/kost.jpg',
            'kost2' => 'assets/home/istana-merdeka.jpg',
            'store' => 'assets/home/store.webp',
            'ac' => 'assets/facilities/ac.webp',
            'og' => 'assets/default-image-og.webp',
            'avatar' => 'assets/Logo/empire.png',
        ];

        $paths = [];
        foreach ($sources as $key => $source) {
            $target = 'demo/'.$key.'.'.pathinfo($source, PATHINFO_EXTENSION);
            if (is_file(public_path($source))) {
                Storage::disk('public')->put($target, file_get_contents(public_path($source)));
            }
            $paths[$key] = $target;
        }

        return $paths;
    }

    private function seedBranches(): void
    {
        $now = now();
        DB::table('gymkos')->insert([
            ['id' => 1, 'name' => 'B11N Gym', 'address' => 'Alamat demo B11N Gym', 'absen_token' => self::ABSEN_TOKENS[1], 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'K1NG Gym', 'address' => 'Alamat demo K1NG Gym', 'absen_token' => self::ABSEN_TOKENS[2], 'created_at' => $now, 'updated_at' => $now],
            ['id' => 3, 'name' => 'Kost Istana Merdeka 3', 'address' => 'Alamat demo Kost', 'absen_token' => null, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    private function seedUsers(): array
    {
        $make = fn (string $name, string $email, string $role) => User::create([
            'name' => $name,
            'email' => $email,
            'password' => self::PASSWORD,
            'role' => $role,
            'email_verified_at' => now(),
        ]);

        return [
            'super_admin' => $make('Super Admin Demo', 'superadmin@demo.test', 'super_admin'),
            'admin' => $make('Admin Demo', 'admin@demo.test', 'admin'),
            'customer' => $make('Andi Pratama', 'member@demo.test', 'customer'),
        ];
    }

    private function seedTrainers(array $img): array
    {
        $rows = [
            [1, 'Rizky (Pelatih B11N)', 'b11n'],
            [1, 'Sinta (Kasir B11N)', 'b11n2'],
            [2, 'Bagas (Pelatih K1NG)', 'k1ng'],
            [2, 'Lina (Kasir K1NG)', 'k1ng2'],
        ];

        return collect($rows)->map(fn ($r) => Trainer::create([
            'gymkos_id' => $r[0],
            'name' => $r[1],
            'description' => 'Personal trainer dan petugas kasir (data demo).',
            'urls' => ['whatsapp' => 'https://wa.me/6280000000000', 'instagram' => 'https://instagram.com/', 'facebook' => 'https://facebook.com/'],
            'image' => $img[$r[2]],
        ]))->all();
    }

    private function seedWebsiteContent(array $img): void
    {
        foreach ([1 => ['B11N Gym', 'b11n'], 2 => ['K1NG Gym', 'k1ng']] as $gym => [$name, $key]) {
            About::create(['gymkos_id' => $gym, 'title' => 'Tentang '.$name, 'description' => $name.' adalah gym demo dengan alat lengkap, pelatih ramah, dan harga terjangkau.', 'image' => $img[$key]]);

            foreach (['Ruang Ber-AC', 'Area Kardio', 'Loker & Kamar Mandi'] as $i => $title) {
                Facilities::create(['gymkos_id' => $gym, 'title' => $title, 'description' => 'Fasilitas '.$title.' (data demo).', 'image' => $i === 0 ? $img['ac'] : $img[$key]]);
            }

            foreach (['Area Beban', 'Area Kardio', 'Suasana Latihan'] as $title) {
                Gallery::create(['gymkos_id' => $gym, 'title' => $title, 'image' => $img[$key.'2']]);
            }

            foreach ([['Member Demo A', 5], ['Member Demo B', 4], ['Member Demo C', 5]] as [$who, $rating]) {
                Testimoni::create(['gymkos_id' => $gym, 'name' => $who, 'description' => 'Tempatnya nyaman dan alatnya lengkap (ulasan demo).', 'rating' => $rating, 'image' => $img['avatar']]);
            }
        }

        foreach (['Kamar Tipe A', 'Kamar Tipe B', 'Area Bersama'] as $title) {
            Gallery::create(['gymkos_id' => 3, 'title' => $title, 'image' => $img['kost2']]);
        }
        foreach (['Penghuni Demo A', 'Penghuni Demo B'] as $who) {
            Testimoni::create(['gymkos_id' => 3, 'name' => $who, 'description' => 'Kost bersih dan dekat kampus (ulasan demo).', 'rating' => 5, 'image' => $img['avatar']]);
        }

        $strength = CategoryTraining::create(['title' => 'Strength Training']);
        $cardio = CategoryTraining::create(['title' => 'Cardio & Fat Loss']);
        foreach ([1 => 'b11n', 2 => 'k1ng'] as $gym => $key) {
            TrainingProgram::create(['gymkos_id' => $gym, 'category_trainings_id' => $strength->id, 'title' => 'Program Pemula 4 Minggu', 'description' => '<p>Latihan dasar <strong>3x seminggu</strong> untuk pemula.</p>', 'image' => $img[$key]]);
            TrainingProgram::create(['gymkos_id' => $gym, 'category_trainings_id' => $cardio->id, 'title' => 'HIIT 20 Menit', 'description' => '<p>Interval singkat untuk membakar lemak.</p>', 'image' => $img[$key.'2']]);
        }

        $posts = [
            ['5 Kesalahan Pemula di Gym', 'publish'],
            ['Cara Menghitung Kebutuhan Protein Harian', 'publish'],
            ['Pemanasan yang Benar Sebelum Latihan', 'publish'],
            ['Tips Tetap Konsisten Latihan', 'publish'],
            ['Draf: Promo Akhir Tahun', 'unpublish'],
        ];
        foreach ($posts as $i => [$title, $status]) {
            Blog::create([
                'title' => $title,
                'content' => '<p>Artikel demo tentang <em>'.e($title).'</em>.</p><p>Isi ini hanya contoh untuk pengujian.</p>',
                'image' => $i % 2 ? $img['b11n'] : $img['k1ng'],
                'status' => $status,
                'created_at' => now()->subDays(10 - $i),
            ]);
        }
    }

    private function seedStore(array $img): array
    {
        // ID kategori 1 = makanan, 2 = minuman dipakai judul halaman toko.
        $food = CategoryProduct::create(['name' => 'Makanan']);
        $drink = CategoryProduct::create(['name' => 'Minuman']);
        $supp = CategoryProduct::create(['name' => 'Suplemen']);
        $membership = CategoryProduct::create(['name' => 'Membership']);

        DB::table('stores')->insert([
            'id' => 3,
            'title' => 'B11N & K1NG Gym Store',
            'subheading' => 'Minuman, makanan sehat, dan suplemen',
            'location' => 'Di dalam area gym',
            'description' => 'Toko demo untuk kebutuhan latihan.',
            'image' => $img['store'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $rows = [
            ['Membership Harian', 10000, $membership, 'ready'],
            ['Membership Mingguan', 35000, $membership, 'ready'],
            ['Membership Bulanan', 90000, $membership, 'ready'],
            ['Air Mineral 600 ml', 5000, $drink, 'ready'],
            ['Minuman Isotonik', 8000, $drink, 'ready'],
            ['Kopi Susu Gula Aren', 15000, $drink, 'ready'],
            ['Protein Bar', 15000, $food, 'ready'],
            ['Pisang Rebus', 5000, $food, 'ready'],
            ['Whey Protein Sachet', 25000, $supp, 'ready'],
            ['Creatine 1 Takar', 10000, $supp, 'soldout'],
        ];

        $products = [];
        foreach ($rows as [$name, $price, $cat, $status]) {
            $products[$name] = Product::create([
                'name' => $name,
                'description' => 'Produk demo: '.$name.'.',
                'price' => $price,
                'status' => $status,
                'image' => $img['store'],
                'stores_id' => 3,
                'category_products_id' => $cat->id,
            ]);
        }

        return $products;
    }

    private function seedMembers(array $users): array
    {
        $today = today();
        // [cabang, nama, berakhir (hari dari hari ini), email]
        $rows = [
            [1, 'Andi Pratama', 60, 'member@demo.test'],
            [1, 'Budi Santoso', 3, 'budi@contoh.test'],
            [1, 'Citra Lestari', -20, 'citra@contoh.test'],
            [1, 'Dewi Anggraini', 25, 'dewi@contoh.test'],
            [1, 'Gilang Ramadhan', 12, null],
            [1, 'Hana Putri', 45, 'hana@contoh.test'],
            [1, 'Indra Wijaya', -3, null],
            [1, 'Joko Susilo', 90, 'joko@contoh.test'],
            [2, 'Eko Saputra', 40, 'eko@contoh.test'],
            [2, 'Fajar Nugroho', -10, 'fajar@contoh.test'],
            [2, 'Kartika Sari', 6, 'kartika@contoh.test'],
            [2, 'Lukman Hakim', 30, null],
            [2, 'Maya Safitri', 75, 'maya@contoh.test'],
        ];

        $members = [];
        $counter = [1 => 0, 2 => 0];
        foreach ($rows as $i => [$gym, $name, $endIn, $email]) {
            $code = ($gym === 1 ? 'B-' : 'K-').str_pad((string) ++$counter[$gym], 5, '0', STR_PAD_LEFT);
            $end = $today->copy()->addDays($endIn);
            $member = Member::create([
                'gymkos_id' => $gym,
                'member_code' => $code,
                'user_id' => $email === 'member@demo.test' ? $users['customer']->id : null,
                'name' => $name,
                'email' => $email,
                'phone' => '08120000'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'address' => 'Alamat demo no. '.($i + 1),
                'join_date' => $today->copy()->subMonths(6)->addDays($i),
                'membership_end_date' => $end,
                'status' => $endIn >= 0 ? 'active' : 'inactive',
            ]);
            $members[$name] = $member;

            // Riwayat perpanjangan: satu pembayaran yang menghasilkan tanggal berakhir saat ini.
            MembershipRenewal::create([
                'member_id' => $member->id,
                'gymkos_id' => $gym,
                'paid_at' => $end->copy()->subMonth(),
                'period_month' => $end->copy()->subMonth(),
                'months' => 1,
                'valid_until' => $end,
                'payment_method' => ['cash', 'qris', 'transfer'][$i % 3],
                'source' => 'admin',
                'recorded_by' => $users['admin']->id,
            ]);
        }

        // Sengaja masih "active" walau masa berlakunya lewat: sistem mengubahnya jadi Expired
        // saat panel admin pertama kali dibuka (ExpireOverdueMemberships) — bahan uji UAT.
        Member::whereKey($members['Indra Wijaya']->id)->update(['status' => 'active']);

        return $members;
    }

    private function seedAttendances(array $members): void
    {
        $active = collect($members)->filter(fn (Member $m) => $m->status === 'active')->values();

        // Riwayat 14 hari terakhir (bukan hari ini, agar penguji bisa mencoba absen hari ini).
        for ($day = 14; $day >= 1; $day--) {
            foreach ($active as $idx => $member) {
                if (($day + $idx) % 3 === 0) {
                    continue;
                }
                Attendance::create([
                    'gymkos_id' => $member->gymkos_id,
                    'member_id' => $member->id,
                    'check_in_time' => today()->subDays($day)->setTime(6 + (($day + $idx) % 14), 15),
                    'method' => $idx % 2 ? 'manual' : 'self_scan',
                    'status' => Attendance::STATUS_VERIFIED,
                    'visit_type' => 'membership',
                ]);
            }
        }

        // Tamu harian kemarin
        Attendance::create([
            'gymkos_id' => 1, 'member_id' => null, 'visitor_name' => 'Tamu Demo',
            'check_in_time' => today()->subDay()->setTime(17, 0), 'method' => 'manual_visitor',
            'status' => Attendance::STATUS_VERIFIED, 'visit_type' => 'daily', 'payment_method' => 'cash',
        ]);

        // Dua absen mandiri hari ini yang menunggu verifikasi admin (untuk uji Verifikasi / Tolak).
        foreach (['Hana Putri' => 'Hana', 'Eko Saputra' => 'Eko'] as $name => $nick) {
            Attendance::create([
                'gymkos_id' => $members[$name]->gymkos_id, 'member_id' => $members[$name]->id, 'nickname' => $nick,
                'check_in_time' => now()->subHour(), 'method' => 'self_scan',
                'status' => Attendance::STATUS_PENDING, 'visit_type' => 'membership',
            ]);
        }
    }

    private function seedTransactions(array $trainers, array $products): void
    {
        $cashier = [1 => $trainers[1], 2 => $trainers[3]];
        $baskets = [
            [['Air Mineral 600 ml', 2], ['Protein Bar', 1]],
            [['Membership Harian', 1]],
            [['Membership Bulanan', 1]],
            [['Kopi Susu Gula Aren', 1], ['Pisang Rebus', 2]],
            [['Whey Protein Sachet', 1], ['Air Mineral 600 ml', 1]],
            [['Minuman Isotonik', 2]],
            [['Membership Mingguan', 1]],
        ];

        $n = 0;
        for ($day = 29; $day >= 0; $day--) {
            foreach ([1, 2] as $gym) {
                if (($day + $gym) % 2 === 0) {
                    continue;
                }
                $basket = $baskets[$n % count($baskets)];
                $status = $day === 0 ? 'pending' : ($n % 17 === 5 ? 'cancelled' : 'paid');
                $this->makeTransaction($gym, $cashier[$gym], $products, $basket, ['cash', 'qris', 'transfer'][$n % 3], $status, now()->subDays($day)->setTime(8 + ($n % 12), 30));
                $n++;
            }
        }
    }

    private function makeTransaction(int $gym, Trainer $cashier, array $products, array $basket, string $method, string $status, Carbon $at): void
    {
        $total = collect($basket)->sum(fn ($line) => $products[$line[0]]->price * $line[1]);
        $paid = $method === 'cash' ? (int) (ceil($total / 50000) * 50000) : $total;

        $transaction = new Transaction([
            'trainer_id' => $cashier->id,
            'gymkos_id' => $gym,
            'customer_name' => 'Pelanggan Demo',
            'payment_method' => $method,
            'total_amount' => $total,
            'paid_amount' => $status === 'paid' ? $paid : 0,
            'change_amount' => $status === 'paid' ? $paid - $total : 0,
            'status' => $status,
        ]);
        $transaction->created_at = $at;
        $transaction->updated_at = $at;
        $transaction->save(); // TransactionObserver membuat baris pemasukan bila status paid

        foreach ($basket as [$name, $qty]) {
            $transaction->items()->create([
                'product_id' => $products[$name]->id,
                'product_name' => $name,
                'quantity' => $qty,
                'price' => $products[$name]->price,
                'subtotal' => $products[$name]->price * $qty,
            ]);
        }
    }

    private function seedFinances(): void
    {
        $rows = [
            [1, 'Bayar listrik bulan ini', 450000, 5],
            [2, 'Bayar listrik bulan ini', 380000, 5],
            [1, 'Beli alat kebersihan', 75000, 9],
            [2, 'Servis treadmill', 250000, 12],
            [1, 'Restock air mineral', 120000, 2],
        ];
        foreach ($rows as [$gym, $desc, $amount, $daysAgo]) {
            Finance::create(['gymkos_id' => $gym, 'type' => 'expense', 'amount' => $amount, 'description' => $desc, 'date' => today()->subDays($daysAgo)]);
        }
        Finance::create(['gymkos_id' => 1, 'type' => 'income', 'amount' => 200000, 'description' => 'Sewa area untuk acara komunitas (input manual)', 'date' => today()->subDays(4)]);
    }

    private function seedEquipments(array $img): void
    {
        $rows = [
            [1, 'Treadmill Demo', 'Cardio', 'active'],
            [1, 'Bench Press Demo', 'Strength', 'active'],
            [1, 'Leg Press Demo', 'Strength', 'maintenance'],
            [1, 'Kipas Angin Dinding', 'Electronics', 'active'],
            [2, 'Sepeda Statis Demo', 'Cardio', 'active'],
            [2, 'Rak Dumbbell Demo', 'Strength', 'active'],
        ];
        $first = null;
        foreach ($rows as [$gym, $name, $cat, $status]) {
            $equipment = Equipment::create([
                'gymkos_id' => $gym, 'name' => $name, 'category' => $cat, 'status' => $status,
                'description' => 'Alat demo '.$name.'. Gunakan sesuai petunjuk pelatih.',
                'video_url' => null,
            ]);
            GalleryEquipment::create(['equipment_id' => $equipment->id, 'file_path' => $img[$gym === 1 ? 'b11n' : 'k1ng'], 'caption' => $name, 'order_index' => 0]);
            $first ??= $equipment;
        }

        MaintenanceReport::create([
            'gymkos_id' => 1, 'equipment_id' => $first->id, 'reporter_name' => 'Pelapor Demo',
            'description' => 'Sabuk treadmill tergelincir saat kecepatan tinggi.', 'severity' => 'medium', 'status' => 'pending',
        ]);
    }

    private function seedSurveys(): void
    {
        $rows = [
            [true, 'Responden Demo 1', 8, 9, 9, 'paket_a'],
            [false, 'Responden Demo 2', 7, 8, 6, 'none'],
            [true, 'Responden Demo 3', 9, 7, 10, 'paket_c'],
        ];
        foreach ($rows as $i => [$isMember, $name, $equip, $clean, $nps, $promo]) {
            Survey::create([
                'is_membership' => $isMember, 'name' => $name, 'email' => 'responden'.($i + 1).'@contoh.test', 'phone' => '0812000099'.$i,
                'member_duration' => $isMember ? '6 Bulan' : null, 'renewal_chance' => $isMember ? 5 : null,
                'fitness_goal' => 'Menurunkan berat badan', 'rating_equipment' => $equip, 'rating_cleanliness' => $clean,
                'nps_score' => $nps, 'feedback' => 'Masukan demo.', 'promo_interest' => $promo,
            ]);
        }
    }

    private function seedQrCodes(): void
    {
        QrCode::create(['name' => 'Absen Mandiri B11N Gym', 'target_url' => route('self-checkin', ['token' => self::ABSEN_TOKENS[1]])]);
        QrCode::create(['name' => 'Absen Mandiri K1NG Gym', 'target_url' => route('self-checkin', ['token' => self::ABSEN_TOKENS[2]])]);
    }
}
