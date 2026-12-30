<?php

namespace App\Http\Controllers;

use App\Shop\UserGuide;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * «دليل الاستخدام»: the team's user guide, opened from the dashboard app with a signed link (no web session).
 */
class GuideController extends Controller
{
    public function show(Request $request, string $guide): Response
    {
        $lang = (string) $request->query('lang');
        $who = (string) $request->query('who');

        abort_unless(in_array($lang, UserGuide::LANGUAGES, true) && in_array($who, UserGuide::GUIDES, true), 404);
        // Staff links never open the owner's guide.
        abort_if($guide === 'owner' && $who !== 'owner', 403);

        app()->setLocale($lang);
        $tabs = [];
        if ($who === 'owner') {
            foreach (UserGuide::GUIDES as $other) {
                $tabs[$other] = UserGuide::link($other, $lang, $who);
            }
        }

        return response()
            ->view('guide', ['guide' => $guide, 'lang' => $lang, 'tabs' => $tabs] + UserGuide::render($guide, $lang))
            ->header('X-Robots-Tag', 'noindex')
            ->header('Cache-Control', 'private, no-store');
    }

    public function image(string $file): BinaryFileResponse
    {
        $path = UserGuide::imagePath($file);
        abort_if($path === null, 404);

        return response()->file($path, ['Cache-Control' => 'private, max-age=3600']);
    }
}
