<?php

namespace App\Console\Commands;

use App\Logging\TelegramErrorHandler;
use Illuminate\Console\Command;
use Throwable;

/** REL-02: cek token & chat ID Telegram dengan mengirim satu pesan uji (tanpa menampilkan nilainya). */
class PantauTesTelegram extends Command
{
    protected $signature = 'pantau:tes-telegram';

    protected $description = 'Kirim pesan uji ke Telegram untuk memastikan notifikasi error berfungsi';

    public function handle(): int
    {
        $config = config('logging.channels.telegram.handler_with', []);

        if (blank($config['token'] ?? null) || blank($config['chatId'] ?? null)) {
            $this->error('LOG_TELEGRAM_BOT_TOKEN atau LOG_TELEGRAM_CHAT_ID belum diisi di .env (lalu php artisan optimize:clear).');

            return self::FAILURE;
        }

        $stack = (array) config('logging.channels.stack.channels', []);

        try {
            (new TelegramErrorHandler($config['token'], $config['chatId'], $config['appName'] ?? 'B1NG Empire'))
                ->send('✅ '.($config['appName'] ?? 'B1NG Empire').': notifikasi error terhubung ('.now()->format('d M Y H:i').').');
        } catch (Throwable $e) {
            // Pesan exception bisa memuat URL berisi token: jangan ditampilkan apa adanya.
            $this->error('Gagal mengirim ke Telegram ('.class_basename($e).'). Cek token, chat ID, dan apakah bot sudah di-/start.');

            return self::FAILURE;
        }

        $this->info('Terkirim. Cek Telegram Anda.');
        if (! in_array('telegram', array_map('trim', $stack), true)) {
            $this->warn('LOG_STACK belum memuat "telegram": error belum akan dikirim. Contoh: LOG_STACK=daily,telegram');
        }

        return self::SUCCESS;
    }
}
