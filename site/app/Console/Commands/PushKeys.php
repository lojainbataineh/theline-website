<?php

namespace App\Console\Commands;

use App\Shop\Push\WebPush;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Makes the site's own Web Push (VAPID) keys and writes them into .env without printing them (protocol Step 10,
 * item 30). Keys that are already there are kept: changing them on a live site silences every customer's browser,
 * so --force is for a site that has none in use yet.
 */
#[Signature('push:keys {--force : Replace keys that are already in .env} {--env-file= : Another .env file (tests)}')]
#[Description('Write new Web Push (VAPID) keys into .env without printing them')]
class PushKeys extends Command
{
    public function handle(): int
    {
        $file = $this->option('env-file') ?: base_path('.env');
        if (! is_file($file)) {
            $this->error('No .env file at '.$file);

            return self::FAILURE;
        }

        $env = (string) file_get_contents($file);
        $has = preg_match('/^VAPID_PUBLIC_KEY=\S+/m', $env) && preg_match('/^VAPID_PRIVATE_KEY=\S+/m', $env);
        if ($has && ! $this->option('force')) {
            $this->warn('The Web Push keys are already in .env and were kept. Never change them on a live site.');

            return self::SUCCESS;
        }

        $keys = WebPush::newKeys();
        foreach (['VAPID_PUBLIC_KEY' => $keys['public'], 'VAPID_PRIVATE_KEY' => $keys['private']] as $name => $value) {
            $env = preg_match("/^{$name}=.*$/m", $env)
                ? preg_replace("/^{$name}=.*$/m", "{$name}={$value}", $env)
                : rtrim($env, "\n")."\n{$name}={$value}\n";
        }
        file_put_contents($file, $env);

        $this->info('New Web Push keys were written into '.basename($file).' (not shown). Run php artisan config:clear if the config is cached.');

        return self::SUCCESS;
    }
}
