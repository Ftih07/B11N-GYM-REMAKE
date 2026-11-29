<?php

namespace App\Filament\Resources\MemberResource\Pages;

use App\Filament\Resources\MemberResource;
use App\Services\MemberCodeService;
use App\Services\MembershipRenewalService;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMember extends CreateRecord
{
    protected static string $resource = MemberResource::class;

    private ?string $method = null;

    /** Kode yang tampil di form saat admin menekan Simpan (hanya perkiraan). */
    private ?string $previewCode = null;

    // Metode bayar saat daftar masuk ke riwayat (pembayaran pertama), bukan ke kolom members.payment_method.
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->method = $data['payment_method'] ?? null;
        $data['payment_method'] = null;

        return $data;
    }

    // INT-05: kode final dipesan di server saat simpan, bukan diambil dari form.
    protected function handleRecordCreation(array $data): Model
    {
        $this->previewCode = $this->data['member_code'] ?? null;

        return app(MemberCodeService::class)->createMember($data);
    }

    protected function getCreatedNotification(): ?Notification
    {
        $code = $this->getRecord()->member_code;
        $notification = Notification::make()->title("Member tersimpan dengan ID {$code}");

        if ($this->previewCode && $this->previewCode !== $code) {
            return $notification->warning()->persistent()
                ->body("ID {$this->previewCode} sudah dipakai admin lain saat form diisi, jadi sistem memakai nomor berikutnya.");
        }

        return $notification->success();
    }

    protected function afterCreate(): void
    {
        $member = $this->getRecord();

        if (! $this->method || ! $member->membership_end_date) {
            return;
        }

        $join = Carbon::parse($member->join_date ?? today());
        $p = MembershipRenewalService::inferPeriod($join, Carbon::parse($member->membership_end_date), $join);

        app(MembershipRenewalService::class)->record($member, [
            'paid_at' => $join,
            'period_month' => $p['period_month'],
            'months' => $p['months'],
            'valid_until' => $member->membership_end_date,
            'payment_method' => $this->method,
            'source' => 'admin',
        ]);
    }
}
