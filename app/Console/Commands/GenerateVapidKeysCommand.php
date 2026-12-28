<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GenerateVapidKeysCommand extends Command
{
    protected $signature = 'pwa:generate-vapid';

    protected $description = 'Generate VAPID EC P-256 keys for iOS 16.4+ and browser Web Push Notifications';

    public function handle(): int
    {
        $config = [
            'curve_name' => 'prime256v1',
            'private_key_type' => OPENSSL_KEYTYPE_EC,
        ];

        // Windows/XAMPP fallback when OPENSSL_CONF environment variable is not set
        foreach ([
            dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf',
            'C:/xampp/php/extras/ssl/openssl.cnf',
        ] as $cnf) {
            if (is_file($cnf)) {
                $config['config'] = $cnf;
                break;
            }
        }

        $key = openssl_pkey_new($config);
        if (!$key) {
            $this->error('Failed to generate EC P-256 keypair via OpenSSL.');
            return self::FAILURE;
        }

        $details = openssl_pkey_get_details($key);
        if (empty($details['ec']['x']) || empty($details['ec']['y']) || empty($details['ec']['d'])) {
            $this->error('OpenSSL did not return EC coordinates.');
            return self::FAILURE;
        }

        // Uncompressed public key point: 0x04 || X (32 bytes) || Y (32 bytes)
        $x = str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT);
        $y = str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
        $d = str_pad($details['ec']['d'], 32, "\0", STR_PAD_LEFT);

        $publicKey = $this->base64UrlEncode("\x04" . $x . $y);
        $privateKey = $this->base64UrlEncode($d);

        $this->info('Add these lines to your Hostinger .env file:');
        $this->newLine();
        $this->line('VAPID_SUBJECT=mailto:admin@arklehomes.com.au');
        $this->line('VAPID_PUBLIC_KEY=' . $publicKey);
        $this->line('VAPID_PRIVATE_KEY=' . $privateKey);
        $this->newLine();
        $this->comment('Then run: php artisan config:clear');

        return self::SUCCESS;
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
