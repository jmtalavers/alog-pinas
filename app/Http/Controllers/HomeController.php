<?php

namespace App\Http\Controllers;

use App\Services\EarthquakeFeed;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(EarthquakeFeed $earthquakeFeed): View
    {
        return view('welcome', $earthquakeFeed->data());
    }
}
