<?php

namespace App\Services;

use App\Models\Gymkos;
use App\Models\Member;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Kode member: B-00001 (B11N, cabang 1) / K-00001 (cabang lain).
 *
 * INT-05: nomor final ditentukan saat disimpan, di dalam transaksi yang mengunci baris cabang
 * (dua admin yang menyimpan bersamaan antre), dan members.member_code ber-index UNIQUE
 * sebagai pengaman terakhir (bentrok → dicoba ulang dengan nomor berikutnya).
 */
class MemberCodeService
{
    private const DIGITS = 5;

    private const ATTEMPTS = 3;

    public static function prefixFor(int $gymkosId): string
    {
        return $gymkosId === 1 ? 'B-' : 'K-';
    }

    /** Nomor terbesar yang sudah dipakai untuk prefix cabang ini (0 bila belum ada). Kode unik lintas cabang. */
    public function lastNumber(int $gymkosId): int
    {
        return (int) Member::withTrashed() // kode member di tempat sampah tetap terpakai (UNIQUE)
            ->where('member_code', 'like', self::prefixFor($gymkosId).'%')
            ->selectRaw('MAX(CAST(SUBSTRING(member_code, 3) AS UNSIGNED)) AS n')
            ->value('n');
    }

    public function format(int $gymkosId, int $number): string
    {
        return self::prefixFor($gymkosId).str_pad((string) $number, self::DIGITS, '0', STR_PAD_LEFT);
    }

    /** Perkiraan kode berikutnya untuk ditampilkan di form (belum dipesan). */
    public function preview(int $gymkosId): string
    {
        return $this->format($gymkosId, $this->lastNumber($gymkosId) + 1);
    }

    /** Simpan member baru dengan kode urut berikutnya; nilai member_code dari luar diabaikan. */
    public function createMember(array $attributes): Member
    {
        $gymkosId = (int) $attributes['gymkos_id'];

        for ($attempt = 1; ; $attempt++) {
            try {
                return DB::transaction(function () use ($attributes, $gymkosId) {
                    // Semua cabang ber-prefix sama antre di satu baris kunci.
                    Gymkos::whereKey(self::prefixFor($gymkosId) === 'B-' ? 1 : 2)->lockForUpdate()->first();

                    return Member::create([
                        ...$attributes,
                        'member_code' => $this->format($gymkosId, $this->lastNumber($gymkosId) + 1),
                    ]);
                });
            } catch (UniqueConstraintViolationException $e) {
                if ($attempt >= self::ATTEMPTS || ! str_contains($e->getMessage(), 'member_code')) {
                    throw $e;
                }
            }
        }
    }
}
