<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\FeedWriter;
use Illuminate\Http\JsonResponse;

// Welke RSS-feeds er zijn. url is relatief, bv. /feeds/provincie/limburg.xml.
// De frontend stuurt /feeds/*.xml door naar de backend (zie vite.config.ts).
class FeedController extends Controller
{
    public function __invoke(FeedWriter $feeds): JsonResponse
    {
        return response()->json(['data' => array_map(fn (array $feed) => [
            'group' => $feed['group'],
            'title' => $feed['title'],
            'url' => "/feeds/{$feed['path']}",
        ], $feeds->feeds())]);
    }
}
