<?php

namespace App\Logging;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;
use PDOException;
use Throwable;

/**
 * REL-02: kirim notifikasi singkat ke Telegram setiap ada error di produksi.
 *
 * Dibuat sendiri (bukan Monolog TelegramBotHandler) supaya:
 * - batas waktu 3 detik tanpa retry: Telegram lambat/mati tidak menahan halaman error;
 * - error yang sama hanya dikirim sekali per jam (cache file, tetap jalan saat DB mati);
 * - isi query SQL tidak ikut terkirim (bisa memuat data member), detail tetap di log server;
 * - tidak pernah melempar exception: gagal kirim = diam.
 * Token/chat kosong = tidak melakukan apa pun.
 */
class TelegramErrorHandler extends AbstractProcessingHandler
{
    public const DEDUPE_SECONDS = 3600;

    public function __construct(
        private ?string $token = null,
        private ?string $chatId = null,
        private string $appName = 'B1NG Empire',
        int|string|Level $level = Level::Error,
        bool $bubble = true,
    ) {
        parent::__construct($level, $bubble);
    }

    protected function write(LogRecord $record): void
    {
        if (blank($this->token) || blank($this->chatId)) {
            return;
        }

        try {
            $exception = $record->context['exception'] ?? null;
            $exception = $exception instanceof Throwable ? $exception : null;

            $signature = $exception
                ? $exception::class.'|'.$exception->getFile().':'.$exception->getLine()
                : $record->level->name.'|'.Str::limit($record->message, 200, '');

            if (! Cache::store('file')->add('telegram-error:'.sha1($signature), true, self::DEDUPE_SECONDS)) {
                return; // error yang sama sudah dikirim dalam satu jam terakhir
            }

            $this->send(self::format($record, $exception, $this->appName));
        } catch (Throwable) {
            // Notifikasi tidak boleh membuat error baru.
        }
    }

    /** Kirim langsung (dipakai juga oleh perintah uji). Melempar exception bila gagal. */
    public function send(string $text): void
    {
        Http::timeout(3)->connectTimeout(3)
            ->asForm()
            ->post("https://api.telegram.org/bot{$this->token}/sendMessage", [
                'chat_id' => $this->chatId,
                'text' => Str::limit($text, 3500),
                'disable_web_page_preview' => true,
            ])
            ->throw();
    }

    public static function format(LogRecord $record, ?Throwable $exception, string $appName): string
    {
        $lines = ["🔴 {$appName}: {$record->level->getName()}"];

        if ($exception) {
            $lines[] = class_basename($exception);
            $lines[] = self::safeMessage($exception);
            $lines[] = Str::after($exception->getFile(), base_path().DIRECTORY_SEPARATOR).':'.$exception->getLine();
        } else {
            $lines[] = Str::limit($record->message, 300);
        }

        if (! app()->runningInConsole() && ($request = request())) {
            $lines[] = $request->method().' /'.ltrim($request->path(), '/'); // tanpa query string
        } else {
            $lines[] = 'Console / jadwal';
        }

        $lines[] = now()->format('d M Y H:i').' · detail lengkap di storage/logs';

        return implode("\n", array_filter($lines, fn ($l) => $l !== ''));
    }

    private static function safeMessage(Throwable $e): string
    {
        // Error view/lainnya bisa membungkus QueryException dan menyalin pesannya (termasuk SQL + nilai)
        for ($inner = $e; $inner; $inner = $inner->getPrevious()) {
            if ($inner instanceof QueryException || $inner instanceof PDOException) {
                return 'Query database gagal (SQLSTATE '.$inner->getCode().'). Isi query tidak dikirim.';
            }
        }

        return Str::limit($e->getMessage(), 300);
    }
}
