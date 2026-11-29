<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TrustedDeviceResource\Pages;
use App\Models\TrustedDevice;
use App\Traits\SuperAdminOnly;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

/**
 * Perangkat yang dicentang "ingat perangkat" saat verifikasi 2FA (SEC-18, khusus super_admin).
 * Perpanjang = masa berlaku dihitung ulang dari sekarang; Lupakan = perangkat itu diminta kode lagi.
 */
class TrustedDeviceResource extends Resource
{
    use SuperAdminOnly;

    protected static ?string $model = TrustedDevice::class;

    protected static ?string $navigationIcon = 'heroicon-o-computer-desktop';

    protected static ?string $navigationGroup = 'User Directory';

    protected static ?string $navigationLabel = 'Perangkat Diingat (2FA)';

    protected static ?string $modelLabel = 'Perangkat';

    protected static ?string $pluralModelLabel = 'Perangkat Diingat (2FA)';

    protected static ?int $navigationSort = 11;

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('user'))
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Akun')
                    ->description(fn (TrustedDevice $record): string => $record->user->email)
                    ->searchable(),
                Tables\Columns\TextColumn::make('label')
                    ->label('Perangkat'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Diingat sejak')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('last_used_at')
                    ->label('Terakhir dipakai')
                    ->since()
                    ->sortable(),
                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Berlaku sampai')
                    ->state(fn (TrustedDevice $record) => $record->expires_at)
                    ->dateTime('d M Y')
                    ->badge()
                    ->color(fn (TrustedDevice $record): string => match (true) {
                        ! $record->isActive() => 'danger',
                        $record->expires_at->lt(now()->addDays(7)) => 'warning',
                        default => 'success',
                    })
                    ->description(fn (TrustedDevice $record): string => $record->isActive()
                        ? 'sisa '.(int) ceil(now()->diffInDays($record->expires_at)).' hari'
                        : 'kedaluwarsa'),
            ])
            ->defaultSort('last_used_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('user')
                    ->label('Akun')
                    ->relationship('user', 'name', fn ($query) => $query->whereIn('role', ['admin', 'super_admin'])),
            ])
            ->actions([
                Tables\Actions\Action::make('renew')
                    ->label('Perpanjang')
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(function (TrustedDevice $record): string {
                        $days = $record->user->trusted_device_days;
                        $now = $record->expires_at->translatedFormat('d M Y');
                        $new = now()->addDays($days)->translatedFormat('d M Y');

                        return $now === $new
                            ? "Perangkat ini baru diingat/diperpanjang hari ini, jadi tanggalnya tetap {$new}. Untuk masa lebih panjang, ubah \"Masa ingat perangkat\" akun ini di Akun Pengguna (sekarang {$days} hari)."
                            : "Masa berlaku dihitung ulang {$days} hari dari hari ini: {$now} → {$new}. Lama masa diatur per akun di Akun Pengguna.";
                    })
                    ->action(function (TrustedDevice $record): void {
                        $record->update(['renewed_at' => now()]);
                        Notification::make()->title('Berlaku sampai '.$record->refresh()->expires_at->translatedFormat('d M Y'))->success()->send();
                    }),
                Tables\Actions\DeleteAction::make()
                    ->label('Lupakan')
                    ->icon('heroicon-o-no-symbol')
                    ->modalHeading('Lupakan perangkat ini?')
                    ->modalDescription('Browser ini akan diminta kode 2FA lagi saat membuka panel berikutnya.')
                    ->successNotificationTitle('Perangkat dilupakan'),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('renewSelected')
                    ->label('Perpanjang terpilih')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->action(fn (Collection $records) => $records->each->update(['renewed_at' => now()]))
                    ->deselectRecordsAfterCompletion(),
                Tables\Actions\DeleteBulkAction::make()->label('Lupakan terpilih'),
            ])
            ->emptyStateHeading('Belum ada perangkat yang diingat')
            ->emptyStateDescription('Perangkat muncul di sini setelah login 2FA dengan centang "Ingat perangkat ini".');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTrustedDevices::route('/'),
        ];
    }
}
