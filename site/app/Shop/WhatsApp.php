<?php

namespace App\Shop;

/**
 * WhatsApp links in the international format wa.me wants: 962 and the number without its leading 0.
 * The platform's link had an extra 0 after the country code (https://wa.me/9620798109090), which opens a number
 * that does not exist (protocol Step 10, review item 2). A value saved in the admin is put right the same way.
 */
final class WhatsApp
{
    public static function normalize(?string $url): ?string
    {
        if ($url === null || ! preg_match('#^https?://(?:wa\.me|api\.whatsapp\.com/send\?phone=)/?\+?([\d\s-]+)(.*)$#i', trim($url), $m)) {
            return $url;
        }

        $digits = preg_replace('/\D/', '', $m[1]);

        if (str_starts_with($digits, '9620')) {
            $digits = '962'.substr($digits, 4);
        } elseif (str_starts_with($digits, '07')) {
            $digits = '962'.substr($digits, 1);
        }

        return 'https://wa.me/'.$digits.$m[2];
    }
}
