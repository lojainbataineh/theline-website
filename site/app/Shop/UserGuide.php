<?php

namespace App\Shop;

use App\Models\User;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use League\CommonMark\Extension\Table\TableExtension;

/**
 * The team's user guides (owner and staff) shown inside the dashboard app («دليل الاستخدام»).
 *
 * The guides are written in docs/user-guide and copied into resources/guide by docs/tools/make-user-guides.py, so
 * the site deploys on its own. The app gets a signed link that lasts two hours; the page and its screenshots need
 * no web session.
 */
class UserGuide
{
    public const GUIDES = ['owner', 'staff'];

    public const LANGUAGES = ['ar', 'en'];

    /** How long a link from the app stays valid. */
    public const LINK_MINUTES = 120;

    /** The guides a team member may read: the owner both, staff their own. */
    public static function allowedFor(User $user): array
    {
        return $user->isOwner() ? ['owner', 'staff'] : ['staff'];
    }

    /** The guide a team member opens first. */
    public static function defaultFor(User $user): string
    {
        return $user->isOwner() ? 'owner' : 'staff';
    }

    /** A signed link to a guide; "who" says which guides the reader may switch between. */
    public static function link(string $guide, string $lang, string $who): string
    {
        return URL::temporarySignedRoute('guide.show', now()->addMinutes(self::LINK_MINUTES), [
            'guide' => $guide,
            'lang' => $lang,
            'who' => $who,
        ]);
    }

    public static function path(string $guide, string $lang): string
    {
        return resource_path("guide/{$lang}/{$guide}.md");
    }

    /**
     * The guide's title, subtitle and HTML, with each screenshot pointing at a signed image link.
     *
     * @return array{title: string, subtitle: string, html: string}
     */
    public static function render(string $guide, string $lang): array
    {
        $text = (string) file_get_contents(self::path($guide, $lang));
        $meta = [];

        if (preg_match('/^---\n(.*?)\n---\n/s', $text, $match) === 1) {
            foreach (explode("\n", $match[1]) as $line) {
                [$key, $value] = array_pad(explode(':', $line, 2), 2, '');
                $meta[trim($key)] = trim($value);
            }
            $text = substr($text, strlen($match[0]));
        }

        // The first heading repeats the page title.
        $text = (string) preg_replace('/^# .*\n/m', '', $text, 1);

        $html = (string) Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false], [new TableExtension]);

        $expires = now()->addMinutes(self::LINK_MINUTES);
        $html = (string) preg_replace_callback(
            '#<img src="\.\./images/([a-z0-9-]+\.jpg)" alt="([^"]*)" />#',
            fn (array $m): string => sprintf(
                '<figure class="%s"><img src="%s" alt="%s" loading="lazy"><figcaption>%s</figcaption></figure>',
                self::isPhoneShot($m[1]) ? 'phone' : 'wide',
                e(URL::temporarySignedRoute('guide.image', $expires, ['file' => $m[1]])),
                $m[2],
                $m[2],
            ),
            $html,
        );
        // A lone image is a paragraph of its own in Markdown; the figure replaces it.
        $html = (string) preg_replace('#<p>(<figure .*?</figure>)</p>#s', '$1', $html);

        return ['title' => $meta['title'] ?? '', 'subtitle' => $meta['subtitle'] ?? '', 'html' => $html];
    }

    public static function imagePath(string $file): ?string
    {
        if (preg_match('/^[a-z0-9-]+\.jpg$/', $file) !== 1) {
            return null;
        }
        $path = resource_path("guide/images/{$file}");

        return is_file($path) ? $path : null;
    }

    private static function isPhoneShot(string $file): bool
    {
        return str_starts_with($file, 'app-') || str_starts_with($file, 'customer-');
    }
}
