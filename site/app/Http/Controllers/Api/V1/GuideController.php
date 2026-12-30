<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Shop\UserGuide;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * «دليل الاستخدام» in the app: a signed link to the reader's guide (owner or staff), in the app's language,
 * valid for two hours.
 */
class GuideController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $data = $request->validate(['lang' => ['nullable', 'in:'.implode(',', UserGuide::LANGUAGES)]]);
        /** @var User $user */
        $user = $request->user();
        $lang = $data['lang'] ?? app()->getLocale();
        $lang = in_array($lang, UserGuide::LANGUAGES, true) ? $lang : 'ar';
        $guide = UserGuide::defaultFor($user);

        return response()->json([
            'guide' => $guide,
            'url' => UserGuide::link($guide, $lang, $guide),
            'expires_in' => UserGuide::LINK_MINUTES * 60,
        ]);
    }
}
