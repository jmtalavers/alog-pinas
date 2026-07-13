<?php

namespace App\Http\Controllers;

use App\Services\EarthquakeFeed;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(EarthquakeFeed $earthquakeFeed): View
    {
        return view('dashboard', $earthquakeFeed->data());
    }
}
