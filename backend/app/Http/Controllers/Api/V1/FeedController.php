<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\FeedWriter;
use Illuminate\Http\JsonResponse;

// Welke RSS-feeds er zijn. url is relatief, bv. /feeds/provincie/limburg.xml.
// De frontend stuurt /feeds/*.xml door naar de backend (zie vite.config.ts).
// name is de korte naam (Genk). area staat enkel bij een gemeente: de provincie of het gewest waar ze in ligt.
class FeedController extends Controller
{
    public function __invoke(FeedWriter $feeds): JsonResponse
    {
        return response()->json(['data' => array_map(fn (array $feed) => [
            'group' => $feed['group'],
            'title' => $feed['title'],
            'name' => $feed['name'],
            'area' => $feed['area'],
            'url' => "/feeds/{$feed['path']}",
        ], $feeds->feeds())]);
    }
}
