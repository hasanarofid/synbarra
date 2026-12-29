<?php

namespace App\Console\Commands;

use App\Services\Growth\WebPush;
use Illuminate\Console\Command;

class GrowthPushKeys extends Command
{
    protected $signature = 'growth:push-keys';
    protected $description = 'Generate VAPID keys for a private server environment. Do not share the output.';

    public function handle(): int
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        if (! $key || ! openssl_pkey_export($key, $private)) return self::FAILURE;
        $ec = openssl_pkey_get_details($key)['ec'];
        $this->line('GROWTH_VAPID_PUBLIC_KEY='.WebPush::encode("\x04".str_pad($ec['x'], 32, "\0", STR_PAD_LEFT).str_pad($ec['y'], 32, "\0", STR_PAD_LEFT)));
        $this->line('GROWTH_VAPID_PRIVATE_KEY='.base64_encode($private));
        return self::SUCCESS;
    }
}