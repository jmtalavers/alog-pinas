<?php

namespace App\Http\Controllers;

use App\Services\EarthquakeFeed;

class EarthquakeModuleController extends Controller
{
    private const MODULES = [
        'alerts' => 'Real-time Alerts & Live Map',
        'history' => 'Earthquake History',
        'safety' => 'Safety Guide',
        'contacts' => 'Emergency Contacts',
        'ai-assistant' => 'AI Safety Assistant',
        'monitor-settings' => 'Monitor Settings',
    ];

    public function __invoke(EarthquakeFeed $earthquakeFeed, string $module)
    {
        if ($module === 'map') {
            return redirect()->route('monitoring.module', 'alerts');
        }

        abort_unless(array_key_exists($module, self::MODULES), 404);

        return view('dashboard.module', array_merge($earthquakeFeed->data(), [
            'module' => $module,
            'moduleTitle' => self::MODULES[$module],
        ]));
    }
}
