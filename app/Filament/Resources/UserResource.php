<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Services\TwoFactorService;
use App\Traits\SuperAdminOnly;
use Filament\Forms;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\HtmlString;

/**
 * Kelola akun login (khusus super_admin).
 *
 * - super_admin / admin  : bisa masuk panel /admin (lihat User::canAccessPanel).
 * - customer             : akun member dari login Google/Facebook, tidak bisa masuk panel.
 *
 * "Menonaktifkan" admin = ubah role-nya ke customer. Super admin tidak bisa mengubah
 * role atau menghapus akunnya sendiri, sehingga selalu ada minimal satu super_admin.
 */
class UserResource extends Resource
{
    use SuperAdminOnly;

    public const ROLES = [
        'super_admin' => 'Super Admin',
        'admin' => 'Admin',
        'customer' => 'Customer (Member)',
    ];

    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'User Directory';

    protected static ?string $navigationLabel = 'Akun Pengguna';

    protected static ?string $modelLabel = 'Akun';

    protected static ?string $pluralModelLabel = 'Akun Pengguna';

    protected static ?int $navigationSort = 10;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make('Informasi Akun')
                    ->description('Super Admin & Admin bisa masuk panel ini. Customer adalah akun member dari login Google/Facebook.')
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Nama Lengkap')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('email')
                            ->label('Alamat Email')
                            ->email()
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        Forms\Components\Select::make('role')
                            ->label('Role')
                            ->options(self::ROLES)
                            ->default('admin')
                            ->required()
                            ->native(false)
                            // Tidak bisa mengubah role sendiri (mencegah super admin terkunci di luar)
                            ->disabled(fn (?User $record): bool => self::isCurrentUser($record))
                            ->helperText(fn (?User $record): ?string => self::isCurrentUser($record)
                                ? 'Role akun Anda sendiri tidak bisa diubah.'
                                : 'Ubah ke Customer untuk mencabut akses panel admin.'),

                        Forms\Components\TextInput::make('password')
                            ->label(fn (string $operation): string => $operation === 'create' ? 'Password' : 'Password Baru')
                            ->password()
                            ->revealable()
                            // Cegah browser mengisi otomatis password tersimpan (bisa mengganti password tanpa sengaja → logout)
                            ->autocomplete('new-password')
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->minLength(8)
                            ->maxLength(255)
                            ->confirmed()
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->dehydrated(fn ($state) => filled($state))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit'
                                ? 'Kosongkan bila tidak ingin mengganti password. Mengganti password akun sendiri membuat Anda perlu login ulang.'
                                : 'Minimal 8 karakter.'),

                        Forms\Components\TextInput::make('password_confirmation')
                            ->label('Ulangi Password')
                            ->password()
                            ->revealable()
                            ->autocomplete('new-password')
                            ->requiredWith('password')
                            ->dehydrated(false),

                        Forms\Components\Select::make('trusted_device_days')
                            ->label('Masa ingat perangkat (2FA)')
                            ->options(collect(config('b1ng.two_factor.device_days'))->mapWithKeys(fn (int $d) => [$d => "{$d} hari"]))
                            ->default(30)
                            ->required()
                            ->native(false)
                            ->visible(fn (Get $get): bool => in_array($get('role'), ['admin', 'super_admin'], true))
                            ->helperText('Berapa lama browser yang dicentang "ingat perangkat" tidak diminta kode 2FA. Perubahan langsung berlaku untuk perangkat yang sudah diingat.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('profile_picture')
                    ->label('Avatar')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->circular()
                    ->defaultImageUrl(fn (User $record): string => 'https://ui-avatars.com/api/?background=0D8ABC&color=fff&name='.urlencode($record->name)),

                Tables\Columns\TextColumn::make('name')
                    ->label('Nama / Email')
                    ->description(fn (User $record): string => $record->email.(self::isCurrentUser($record) ? ' · Akun Anda' : ''))
                    ->searchable(['name', 'email'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable(),

                Tables\Columns\TextColumn::make('role')
                    ->label('Role')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'super_admin' => 'danger',
                        'admin' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => self::ROLES[$state] ?? (string) $state)
                    ->sortable(),

                Tables\Columns\TextColumn::make('two_factor')
                    ->label('2FA')
                    ->badge()
                    ->state(fn (User $record): ?string => match (true) {
                        ! in_array($record->role, ['admin', 'super_admin'], true) => null,
                        $record->hasTwoFactor() => 'Aktif',
                        $record->role === 'super_admin' => 'Wajib dipasang',
                        default => 'Belum',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'Aktif' => 'success',
                        'Wajib dipasang' => 'danger',
                        default => 'gray',
                    })
                    ->tooltip(fn (User $record): ?string => $record->hasTwoFactor() ? "Ingat perangkat {$record->trusted_device_days} hari" : null),

                Tables\Columns\TextColumn::make('login_via')
                    ->label('Login Lewat')
                    ->state(fn (User $record): string => collect([
                        $record->google_id ? 'Google' : null,
                        $record->facebook_id ? 'Facebook' : null,
                    ])->filter()->join(', ') ?: 'Email & Password')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->label('Role')
                    ->options(self::ROLES),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ActionGroup::make([
                        self::installTwoFactorAction(),
                        Tables\Actions\Action::make('trustedDevices')
                            ->label('Perangkat diingat')
                            ->icon('heroicon-o-computer-desktop')
                            ->visible(fn (User $record): bool => $record->hasTwoFactor())
                            ->url(fn (User $record): string => TrustedDeviceResource::getUrl('index', ['tableFilters' => ['user' => ['value' => $record->id]]])),
                        Tables\Actions\Action::make('resetTwoFactor')
                            ->label('Reset 2FA')
                            ->icon('heroicon-o-shield-exclamation')
                            ->color('danger')
                            ->visible(fn (User $record): bool => $record->hasTwoFactor())
                            ->requiresConfirmation()
                            ->modalHeading(fn (User $record): string => "Reset 2FA {$record->name}?")
                            ->modalDescription(fn (User $record): string => $record->role === 'super_admin'
                                ? 'Semua perangkat yang diingat dilupakan. Akun Super Admin wajib memasang 2FA lagi saat membuka panel berikutnya; entri lama di aplikasi authenticator tidak berlaku.'
                                : 'Akun kembali login dengan password saja dan semua perangkat yang diingat dilupakan. Entri lama di aplikasi authenticator tidak berlaku lagi (hapus dari HP).')
                            ->action(function (User $record): void {
                                app(TwoFactorService::class)->disable($record);
                                Notification::make()->title("2FA {$record->name} sudah di-reset")->success()->send();
                            }),
                    ])->dropdown(false)
                        ->visible(fn (User $record): bool => in_array($record->role, ['admin', 'super_admin'], true)),
                    Tables\Actions\DeleteAction::make()
                        ->hidden(fn (User $record): bool => self::isCurrentUser($record))
                        ->modalDescription('Akun dihapus permanen. Member/trainer yang tertaut ke akun ini tetap ada, hanya tautan akunnya yang dilepas.'),
                ])->tooltip('2FA & lainnya'),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getNavigationBadge(): ?string
    {
        // Jumlah akun yang bisa masuk panel admin
        return (string) static::getModel()::whereIn('role', ['admin', 'super_admin'])->count();
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Jumlah akun Admin & Super Admin';
    }

    public static function getPages(): array
    {
        return [
            // Tambah & edit memakai modal di halaman daftar
            'index' => Pages\ListUsers::route('/'),
        ];
    }

    /**
     * Super admin memasang 2FA akun lain: QR tampil di layar super admin dan dipindai dengan HP-nya sendiri,
     * jadi admin tidak memegang authenticator. Akun Super Admin sendiri dipasang lewat /admin/2fa/pasang.
     */
    private static function installTwoFactorAction(): Tables\Actions\Action
    {
        return Tables\Actions\Action::make('installTwoFactor')
            ->label('Pasang 2FA')
            ->icon('heroicon-o-qr-code')
            ->color('success')
            ->visible(fn (User $record): bool => ! $record->hasTwoFactor() && ! self::isCurrentUser($record))
            ->modalHeading(fn (User $record): string => "Pasang 2FA untuk {$record->name}")
            ->modalDescription('Pindai QR dengan aplikasi authenticator di HP Anda, lalu masukkan kode 6 digit yang muncul. Setelah aktif, akun ini wajib memasukkan kode saat login (kecuali perangkatnya diingat).')
            ->modalSubmitActionLabel('Aktifkan 2FA')
            ->modalWidth('md')
            ->form([
                Forms\Components\Hidden::make('secret')
                    ->default(fn (): string => app(TwoFactorService::class)->newSecret()),
                Forms\Components\Placeholder::make('qr')
                    ->hiddenLabel()
                    ->content(fn (Get $get, User $record): HtmlString => new HtmlString(
                        '<div style="display:flex;flex-direction:column;align-items:center;gap:.5rem">'
                        .app(TwoFactorService::class)->qrSvg($record, (string) $get('secret'))
                        .'<span style="font-family:monospace;font-size:.8rem;letter-spacing:.05em">'.e(trim(chunk_split((string) $get('secret'), 4, ' '))).'</span></div>'
                    )),
                Forms\Components\TextInput::make('code')
                    ->label('Kode 6 digit dari aplikasi')
                    ->required()
                    ->maxLength(10)
                    ->autocomplete('one-time-code')
                    ->rule(fn (Get $get) => function (string $attribute, $value, \Closure $fail) use ($get) {
                        if (! app(TwoFactorService::class)->isValidCodeForSecret((string) $get('secret'), (string) $value)) {
                            $fail('Kode tidak cocok. Pastikan QR sudah dipindai dan masukkan kode yang sedang tampil.');
                        }
                    }),
            ])
            ->action(function (User $record, array $data): void {
                app(TwoFactorService::class)->enable($record, $data['secret'], withRecoveryCodes: false);
                Notification::make()
                    ->title("2FA {$record->name} aktif")
                    ->body('Mulai login berikutnya akun ini diminta kode dari HP Anda.')
                    ->success()
                    ->send();
            });
    }

    private static function isCurrentUser(?User $record): bool
    {
        return $record !== null && $record->is(auth()->user());
    }
}
