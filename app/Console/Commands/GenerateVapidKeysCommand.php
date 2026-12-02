<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

class GenerateVapidKeysCommand extends Command
{
    protected $signature = 'webpush:vapid {--force : Overwrite existing VAPID keys in .env}';

    protected $description = 'Generate free VAPID public/private keys for background Web Push notifications';

    public function handle(): int
    {
        $envPath = base_path('.env');
        if (! file_exists($envPath)) {
            $this->error('.env file not found.');

            return self::FAILURE;
        }

        $contents = (string) file_get_contents($envPath);
        if (! $this->option('force') && preg_match('/^VAPID_PUBLIC_KEY=.+/m', $contents) === 1) {
            $this->info('VAPID keys already exist in .env. Pass --force to regenerate.');

            return self::SUCCESS;
        }

        $keys = VAPID::createVapidKeys();
        $subject = $this->resolveSubject($contents);

        $contents = $this->setEnvValue($contents, 'VAPID_SUBJECT', $subject);
        $contents = $this->setEnvValue($contents, 'VAPID_PUBLIC_KEY', $keys['publicKey']);
        $contents = $this->setEnvValue($contents, 'VAPID_PRIVATE_KEY', $keys['privateKey']);

        file_put_contents($envPath, $contents);

        $this->info('VAPID keys generated and saved to .env.');
        $this->line('Public Key: '.$keys['publicKey']);

        return self::SUCCESS;
    }

    private function resolveSubject(string $contents): string
    {
        if (preg_match('/^APP_URL=(.+)$/m', $contents, $matches) === 1) {
            $appUrl = trim($matches[1], " \t\n\r\0\x0B\"'");
            if (str_starts_with($appUrl, 'https://') || str_starts_with($appUrl, 'http://')) {
                return $appUrl;
            }
        }

        return 'mailto:admin@tournax.local';
    }

    private function setEnvValue(string $contents, string $key, string $value): string
    {
        $pattern = '/^'.preg_quote($key, '/').'=.*$/m';
        $line = "{$key}={$value}";

        if (preg_match($pattern, $contents) === 1) {
            return (string) preg_replace($pattern, $line, $contents, 1);
        }

        $separator = str_ends_with($contents, "\n") ? '' : "\n";

        return $contents.$separator.$line."\n";
    }
}

