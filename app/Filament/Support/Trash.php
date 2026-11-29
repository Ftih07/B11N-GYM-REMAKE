<?php

namespace App\Filament\Support;

use Closure;
use Filament\Actions;
use Filament\Tables;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Pola "tempat sampah" (soft delete) untuk Produk, Member, Transaksi, Keuangan (INT-13, fase 12b).
 * Hapus = pindah ke tempat sampah (bisa dipulihkan siapa pun yang boleh menghapus);
 * hapus permanen hanya super_admin dan bisa dilarang per baris lewat $canForceDelete.
 */
class Trash
{
    public static function isSuperAdmin(): bool
    {
        return auth()->user()?->role === 'super_admin';
    }

    public static function filter(): Tables\Filters\TrashedFilter
    {
        return Tables\Filters\TrashedFilter::make()
            ->label('Tempat sampah')
            ->placeholder('Sembunyikan yang dihapus')
            ->trueLabel('Tampilkan juga yang dihapus')
            ->falseLabel('Hanya yang dihapus');
    }

    /** Filter "Tempat sampah" sedang menampilkan baris terhapus (juga / hanya). */
    public static function showingTrashed(HasTable $livewire): bool
    {
        return filled($livewire->getTableFilterState('trashed')['value'] ?? null);
    }

    /** Kolom jejak hapus (SEC-03): otomatis muncul begitu filter "Tempat sampah" dipakai. */
    public static function deletedByColumn(): Tables\Columns\TextColumn
    {
        return Tables\Columns\TextColumn::make('deletedBy.name')
            ->label('Dihapus oleh')
            ->placeholder('-')
            ->description(fn (Model $record): ?string => $record->deleted_at?->translatedFormat('d M Y H:i'))
            ->visible(fn (HasTable $livewire): bool => self::showingTrashed($livewire));
    }

    /** Tombol Edit tabel; disembunyikan di baris yang sedang di tempat sampah (pulihkan dulu). */
    public static function editAction(): Tables\Actions\EditAction
    {
        return Tables\Actions\EditAction::make()->label('Edit')->hidden(fn (Model $record): bool => $record->trashed());
    }

    /** @return list<Tables\Actions\Action> */
    public static function rowActions(string $note, ?Closure $canForceDelete = null): array
    {
        return [
            Tables\Actions\DeleteAction::make()
                ->label('Hapus')
                ->modalDescription("Data dipindah ke tempat sampah dan bisa dipulihkan lewat filter \"Tempat sampah\". {$note}"),
            Tables\Actions\RestoreAction::make()->label('Pulihkan'),
            Tables\Actions\ForceDeleteAction::make()
                ->label('Hapus permanen')
                ->visible(fn (Model $record): bool => $record->trashed() && self::isSuperAdmin() && ($canForceDelete ? $canForceDelete($record) : true))
                ->modalDescription('Data dihapus selamanya dan tidak bisa dipulihkan.'),
        ];
    }

    /** @return list<Tables\Actions\BulkAction> */
    public static function bulkActions(bool $allowForceDelete = true): array
    {
        return array_values(array_filter([
            Tables\Actions\DeleteBulkAction::make()
                ->label('Hapus pilihan')
                // Bawaan Filament memakai each(), yang berhenti di baris pertama yang menolak dihapus
                // (mis. pemasukan otomatis di Keuangan) sehingga baris sesudahnya ikut terlewat.
                ->action(function (Tables\Actions\DeleteBulkAction $action, Collection $records): void {
                    $records->each(function (Model $record): void {
                        $record->delete();
                    });
                    $action->success();
                }),
            Tables\Actions\RestoreBulkAction::make()->label('Pulihkan pilihan'),
            $allowForceDelete
                ? Tables\Actions\ForceDeleteBulkAction::make()->label('Hapus permanen pilihan')->visible(fn (): bool => self::isSuperAdmin())
                : null,
        ]));
    }

    /** Tombol di halaman Edit. @return list<Actions\Action> */
    public static function pageActions(?Closure $canForceDelete = null): array
    {
        return [
            Actions\DeleteAction::make()->label('Hapus')->modalDescription('Data dipindah ke tempat sampah dan bisa dipulihkan.'),
            Actions\RestoreAction::make()->label('Pulihkan'),
            Actions\ForceDeleteAction::make()
                ->label('Hapus permanen')
                ->visible(fn (Model $record): bool => $record->trashed() && self::isSuperAdmin() && ($canForceDelete ? $canForceDelete($record) : true)),
        ];
    }
}
