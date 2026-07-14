<?php

namespace App\Http\Controllers;

use App\Services\EarthquakeFeed;
use Illuminate\Http\JsonResponse;

class HomeFeedController extends Controller
{
    public function __invoke(EarthquakeFeed $earthquakeFeed): JsonResponse
    {
        return response()->json($earthquakeFeed->data(true));
    }
}
