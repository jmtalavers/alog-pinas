<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
    <head>
        @include('partials.head', ['title' => 'Alog Pinas'])
        <link
            rel="stylesheet"
            href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
            integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
            crossorigin=""
        />
        <style>
            .latest-earthquake-marker {
                align-items: center;
                background: #f97316;
                border: 3px solid #ffffff;
                border-radius: 9999px;
                box-shadow: 0 0 0 7px rgba(249, 115, 22, 0.32), 0 0 24px rgba(249, 115, 22, 0.85);
                color: #ffffff;
                display: flex;
                font-size: 10px;
                font-weight: 900;
                height: 34px;
                justify-content: center;
                letter-spacing: 0;
                line-height: 1;
                width: 34px;
            }

            .latest-earthquake-tooltip {
                background: #ffffff;
                border: 0;
                border-radius: 9999px;
                box-shadow: 0 8px 18px rgba(15, 23, 42, 0.24);
                color: #9a3412;
                font-size: 11px;
                font-weight: 900;
                letter-spacing: 0;
                padding: 5px 9px;
            }

            .latest-earthquake-tooltip::before {
                border-top-color: #ffffff;
            }
        </style>
    </head>
    <body class="min-h-screen bg-[#071311] text-white antialiased">
        <main class="min-h-screen">
            <section class="relative min-h-screen overflow-hidden">
                <div class="absolute inset-0 bg-[linear-gradient(135deg,#071311_0%,#0f172a_48%,#102a2a_100%)]"></div>
                <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-teal-300/70 to-transparent"></div>

                <div class="relative z-10 mx-auto flex min-h-screen w-full max-w-7xl flex-col px-5 pb-5 pt-24 lg:px-8">
                    <header class="fixed inset-x-0 top-0 z-[1000] flex items-center justify-between gap-4 border-b border-white/10 bg-[#071311]/90 px-5 py-4 backdrop-blur lg:px-8">
                        <a href="{{ route('home') }}" class="flex items-center gap-3">
                            <span class="flex size-9 items-center justify-center rounded-lg bg-teal-300 text-sm font-black text-zinc-950">AP</span>
                            <span>
                                <span class="block text-lg font-semibold leading-none">Alog Pinas</span>
                                <span class="mt-1 block text-xs text-zinc-400">Earthquake monitor</span>
                            </span>
                        </a>

                        @if (Route::has('login'))
                            <nav class="flex items-center gap-2 text-sm">
                                <a href="#alerts" class="hidden rounded-lg border border-white/15 px-3 py-2 font-semibold text-white transition hover:bg-white/10 md:inline-flex">Alerts</a>
                                <a href="#history" class="hidden rounded-lg border border-white/15 px-3 py-2 font-semibold text-white transition hover:bg-white/10 md:inline-flex">History</a>
                                <a href="#safety" class="hidden rounded-lg border border-white/15 px-3 py-2 font-semibold text-white transition hover:bg-white/10 md:inline-flex">Safety</a>
                                <a href="#contacts" class="hidden rounded-lg border border-white/15 px-3 py-2 font-semibold text-white transition hover:bg-white/10 md:inline-flex">Contacts</a>

                                @auth
                                    <a href="{{ url('/dashboard') }}" class="rounded-lg bg-white px-4 py-2 font-semibold text-zinc-950 transition hover:bg-teal-100">Dashboard</a>
                                @else
                                    <a href="{{ route('login') }}" class="rounded-lg border border-white/15 px-4 py-2 font-semibold text-white transition hover:bg-white/10">Log in</a>

                                    @if (Route::has('register'))
                                        <a href="{{ route('register') }}" class="hidden rounded-lg bg-white px-4 py-2 font-semibold text-zinc-950 transition hover:bg-teal-100 sm:inline-flex">Register</a>
                                    @endif
                                @endauth
                            </nav>
                        @endif
                    </header>

                    <div class="grid flex-1 gap-5 py-6 lg:grid-rows-[auto_1fr]">
                        <div class="grid gap-5 lg:grid-cols-[1fr_25rem] lg:items-end">
                            <div>
                                <p class="w-fit rounded-full border border-teal-300/25 bg-teal-300/10 px-3 py-1 text-sm font-medium text-teal-100">USGS live feed | Philippines bounds</p>
                                <h1 class="mt-4 max-w-4xl text-4xl font-semibold leading-tight sm:text-5xl">
                                    Real-time earthquake map for the Philippines.
                                </h1>
                                <p class="mt-4 max-w-2xl text-base leading-7 text-zinc-300">
                                    View earthquake pinpoints, magnitude, depth, and estimated range radius as soon as you open the site.
                                </p>
                            </div>

                            <div class="rounded-lg border border-white/10 bg-white/10 p-4 backdrop-blur">
                                <p class="text-sm text-zinc-300">Last updated</p>
                                <p class="mt-1 text-2xl font-semibold">{{ $lastUpdated }}</p>
                                <a class="mt-3 inline-flex text-sm font-semibold text-teal-100 decoration-teal-300/60">USGS GeoJSON API</a>
                            </div>
                        </div>

                        <div class="grid min-h-[36rem] gap-5 lg:grid-cols-[1fr_23rem]">
                            <section class="overflow-hidden rounded-lg border border-white/10 bg-black/20 shadow-2xl shadow-black/30">
                                <div class="flex flex-col gap-3 border-b border-white/10 p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div>
                                        <h2 class="text-lg font-semibold">Live earthquake map</h2>
                                        <p class="text-sm text-zinc-300">Markers show epicenters; circles show estimated range in kilometers.</p>
                                    </div>
                                    <span class="w-fit rounded-full bg-red-400/15 px-3 py-1 text-xs font-semibold text-red-100">{{ $highPriorityCount }} high priority</span>
                                </div>

                                <div class="relative h-[34rem] lg:h-full">
                                    <div id="earthquake-map" class="absolute inset-0"></div>
                                    <div class="pointer-events-none absolute bottom-4 left-4 right-4 z-[500] grid gap-3 md:grid-cols-3">
                                        <div class="rounded-lg border border-white/10 bg-zinc-950/75 p-3 backdrop-blur">
                                            <p class="text-xs text-zinc-400">Most recent</p>
                                            <p class="mt-1 truncate font-semibold">{{ $events[0]['place'] ?? 'No recent earthquake' }}</p>
                                        </div>
                                        <div class="rounded-lg border border-white/10 bg-zinc-950/75 p-3 backdrop-blur">
                                            <p class="text-xs text-zinc-400">Strongest</p>
                                            <p class="mt-1 font-semibold">{{ $stats[1]['value'] ?? 'None' }}</p>
                                        </div>
                                        <div class="rounded-lg border border-white/10 bg-zinc-950/75 p-3 backdrop-blur">
                                            <p class="text-xs text-zinc-400">Range model</p>
                                            <p class="mt-1 font-semibold">Estimated radius</p>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <aside class="grid gap-5 lg:grid-rows-[auto_1fr]">
                                <div class="grid grid-cols-2 gap-3">
                                    @foreach ($stats as $stat)
                                        <div class="rounded-lg border border-white/10 bg-white/10 p-4 backdrop-blur">
                                            <p class="text-2xl font-semibold">{{ $stat['value'] }}</p>
                                            <p class="mt-1 text-xs text-zinc-300">{{ $stat['label'] }}</p>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="overflow-hidden rounded-lg border border-white/10 bg-white/10 backdrop-blur">
                                    <div class="border-b border-white/10 p-4">
                                        <h2 class="font-semibold">Recent events</h2>
                                        <p class="mt-1 text-sm text-zinc-300">Latest USGS detections</p>
                                    </div>

                                    <div class="max-h-[31rem] divide-y divide-white/10 overflow-y-auto">
                                        @foreach ($events as $event)
                                            <article class="p-4">
                                                <div class="flex items-start justify-between gap-3">
                                                    <div>
                                                        <h3 class="font-semibold">{{ $event['place'] }}</h3>
                                                        <p class="mt-1 text-sm text-zinc-400">{{ $event['time'] }} | {{ $event['depth'] }}</p>
                                                    </div>
                                                    <span class="rounded-lg bg-white px-2 py-1 text-sm font-bold text-zinc-950">M{{ $event['magnitude'] }}</span>
                                                </div>
                                                <p class="mt-3 text-sm text-teal-100">{{ $event['impact'] }} | Range: {{ $event['rangeKm'] }} km</p>
                                            </article>
                                        @endforeach
                                    </div>
                                </div>
                            </aside>
                        </div>
                    </div>
                </div>
            </section>

            <section id="alerts" class="relative scroll-mt-24 bg-[#071311] px-5 py-10 lg:px-8">
                <div class="mx-auto grid w-full max-w-7xl gap-5 xl:grid-cols-[0.85fr_1.15fr]">
                    <div class="rounded-lg border border-red-300/15 bg-red-400/10 p-5">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <p class="text-sm font-medium text-red-100">Real-time alerts</p>
                                <h2 class="mt-2 text-2xl font-semibold">Latest earthquake alert</h2>
                            </div>
                            <span class="rounded-full bg-red-400/15 px-3 py-1 text-xs font-semibold text-red-100">{{ $highPriorityCount }} high priority</span>
                        </div>

                        @php($latestEvent = $events[0] ?? null)
                        <div class="mt-5 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-lg border border-white/10 bg-white/10 p-4">
                                <p class="text-xs text-zinc-400">Magnitude</p>
                                <p class="mt-1 text-3xl font-semibold">{{ $latestEvent ? 'M'.$latestEvent['magnitude'] : 'None' }}</p>
                            </div>
                            <div class="rounded-lg border border-white/10 bg-white/10 p-4">
                                <p class="text-xs text-zinc-400">Epicenter</p>
                                <p class="mt-1 font-semibold">{{ $latestEvent['place'] ?? 'No recent earthquake' }}</p>
                            </div>
                            <div class="rounded-lg border border-white/10 bg-white/10 p-4">
                                <p class="text-xs text-zinc-400">Depth</p>
                                <p class="mt-1 font-semibold">{{ $latestEvent['depth'] ?? 'Unknown' }}</p>
                            </div>
                            <div class="rounded-lg border border-white/10 bg-white/10 p-4">
                                <p class="text-xs text-zinc-400">Tsunami warning</p>
                                <p class="mt-1 font-semibold">{{ $latestEvent['tsunamiStatus'] ?? 'No tsunami warning' }}</p>
                            </div>
                        </div>
                    </div>

                    <div id="contacts" class="scroll-mt-24 rounded-lg border border-white/10 bg-white/10 p-5">
                        <h2 class="text-2xl font-semibold">Emergency contacts</h2>
                        <p class="mt-1 text-sm text-zinc-300">Quick reference numbers for urgent response and coordination.</p>

                        <div class="mt-5 grid gap-3 md:grid-cols-2">
                            @foreach ([
                                ['Police', '911 / local PNP station'],
                                ['Fire Department', '911 / local BFP station'],
                                ['Ambulance', '911 / city emergency response'],
                                ['Local DRRM Office', 'Contact your city or municipal DRRMO'],
                            ] as [$label, $number])
                                <div class="rounded-lg border border-white/10 bg-black/20 p-4">
                                    <p class="font-semibold">{{ $label }}</p>
                                    <p class="mt-1 text-sm text-zinc-300">{{ $number }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            <section id="safety" class="relative scroll-mt-24 bg-[#071311] px-5 pb-12 lg:px-8">
                <div class="mx-auto w-full max-w-7xl">
                    <div class="mb-5 max-w-2xl">
                        <p class="text-sm font-medium text-teal-200">Safety guidelines</p>
                        <h2 class="mt-2 text-2xl font-semibold">Be ready before the shaking starts</h2>
                        <p class="mt-2 text-sm leading-6 text-zinc-300">Practical steps to protect yourself and your family before, during, and after an earthquake.</p>
                    </div>

                    <div class="grid gap-4 lg:grid-cols-3">
                        @foreach ([
                            [
                                'id' => 'before',
                                'label' => 'Before an earthquake',
                                'tone' => 'border-sky-300/20 bg-sky-400/10',
                                'items' => [
                                    'Prepare a go bag with water, food, medicine, a flashlight, and important documents.',
                                    'Secure shelves, appliances, and other heavy objects that may fall.',
                                    'Identify safe areas and agree on a family meeting place and contact plan.',
                                ],
                            ],
                            [
                                'id' => 'during',
                                'label' => 'During an earthquake',
                                'tone' => 'border-amber-300/20 bg-amber-400/10',
                                'items' => [
                                    'Drop, cover, and hold on until the shaking stops.',
                                    'Stay away from windows, glass, cabinets, and objects that may fall.',
                                    'If outdoors, move to an open area away from buildings, trees, and power lines.',
                                ],
                            ],
                            [
                                'id' => 'after',
                                'label' => 'After an earthquake',
                                'tone' => 'border-teal-300/20 bg-teal-400/10',
                                'items' => [
                                    'Check yourself and others for injuries and give first aid when needed.',
                                    'Expect aftershocks and leave damaged buildings carefully.',
                                    'Follow official advisories and move to higher ground when there is a tsunami warning.',
                                ],
                            ],
                        ] as $guide)
                            <article class="rounded-lg border p-5 {{ $guide['tone'] }}">
                                <h3 class="text-lg font-semibold">{{ $guide['label'] }}</h3>
                                <ol data-landing-safety-guide="{{ $guide['id'] }}" class="mt-5 space-y-4 text-sm leading-6 text-zinc-200">
                                    @foreach ($guide['items'] as $index => $item)
                                        <li class="flex gap-3">
                                            <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-white font-bold text-zinc-950">{{ $index + 1 }}</span>
                                            <span>{{ $item }}</span>
                                        </li>
                                    @endforeach
                                </ol>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>

            <section id="history" class="relative scroll-mt-24 bg-[#071311] px-5 pb-12 lg:px-8">
                <div class="mx-auto w-full max-w-7xl overflow-hidden rounded-lg border border-white/10 bg-white/10">
                    <div class="border-b border-white/10 p-5">
                        <h2 class="text-2xl font-semibold">Earthquake history</h2>
                        <p class="mt-1 text-sm text-zinc-300">Recent USGS events inside the Philippines bounding box.</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[56rem] text-left text-sm">
                            <thead class="bg-white/5 text-xs uppercase text-zinc-400">
                                <tr>
                                    <th class="px-5 py-3 font-semibold">Time</th>
                                    <th class="px-5 py-3 font-semibold">Location</th>
                                    <th class="px-5 py-3 font-semibold">Magnitude</th>
                                    <th class="px-5 py-3 font-semibold">Depth</th>
                                    <th class="px-5 py-3 font-semibold">Range</th>
                                    <th class="px-5 py-3 font-semibold">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/10">
                                @foreach (collect($events)->take(8) as $event)
                                    <tr>
                                        <td class="px-5 py-4 font-medium">{{ $event['time'] }}</td>
                                        <td class="px-5 py-4 text-zinc-300">{{ $event['place'] }}</td>
                                        <td class="px-5 py-4 font-semibold">M{{ $event['magnitude'] }}</td>
                                        <td class="px-5 py-4 text-zinc-300">{{ $event['depth'] }}</td>
                                        <td class="px-5 py-4 text-zinc-300">{{ $event['rangeKm'] }} km</td>
                                        <td class="px-5 py-4">
                                            <span class="rounded-full bg-teal-300/10 px-2.5 py-1 text-xs font-semibold text-teal-100">{{ $event['impact'] }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>

        <script
            src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
            integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
            crossorigin=""
        ></script>
        <script>
            const earthquakeEvents = @json($events);

            try {
                const savedSettings = JSON.parse(localStorage.getItem('alogPinasDashboardSettings') || '{}');

                document.querySelectorAll('[data-landing-safety-guide]').forEach((list) => {
                    const items = savedSettings.safetyGuides?.[list.dataset.landingSafetyGuide];
                    if (!Array.isArray(items) || items.length === 0) return;

                    list.replaceChildren(...items.map((item, index) => {
                        const row = document.createElement('li');
                        row.className = 'flex gap-3';

                        const number = document.createElement('span');
                        number.className = 'flex size-7 shrink-0 items-center justify-center rounded-full bg-white font-bold text-zinc-950';
                        number.textContent = String(index + 1);

                        const text = document.createElement('span');
                        text.textContent = item;

                        row.append(number, text);
                        return row;
                    }));
                });
            } catch {
                // Keep the server-rendered safety guidelines when browser settings are unavailable.
            }

            const magnitudeColor = (magnitude) => {
                if (magnitude >= 5) return '#ef4444';
                if (magnitude >= 4) return '#f59e0b';
                if (magnitude >= 3) return '#38bdf8';

                return '#2dd4bf';
            };

            const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;',
            }[character]));

            const initializeEarthquakeMap = () => {
                const mapElement = document.getElementById('earthquake-map');

                if (!mapElement || !window.L) {
                    return;
                }

                const map = L.map(mapElement, {
                    scrollWheelZoom: false,
                }).setView([12.8797, 121.7740], 5);

                const standardLayer = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                });

                const humanitarianLayer = L.tileLayer('https://{s}.tile.openstreetmap.fr/hot/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>, Humanitarian OpenStreetMap Team',
                });

                const topographicLayer = L.tileLayer('https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', {
                    maxZoom: 17,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>, SRTM, OpenTopoMap',
                });

                const satelliteLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                    maxZoom: 19,
                    attribution: 'Tiles &copy; Esri',
                });

                satelliteLayer.addTo(map);

                const markerGroup = L.featureGroup().addTo(map);

                const activeRadarCircles = [];

                function addRadarPulse(lat, lng, baseRadius, color, popup, isLatest = false) {
                    let currentRadius = 0;
                    const pulseColor = isLatest ? '#f97316' : color;

                    const circle = L.circle([lat, lng], {
                        radius: 0,
                        color: pulseColor,
                        weight: isLatest ? 3 : 1,
                        opacity: isLatest ? 1 : 0.8,
                        fillColor: pulseColor,
                        fillOpacity: isLatest ? 0.22 : 0.15,
                    }).bindPopup(popup).addTo(markerGroup);

                    activeRadarCircles.push(circle);

                    function animate() {
                        currentRadius += baseRadius / 70;

                        if (currentRadius > baseRadius) {
                            currentRadius = 0;
                        }

                        circle.setRadius(currentRadius);

                        const progress = currentRadius / baseRadius;

                        circle.setStyle({
                            fillOpacity: (isLatest ? 0.9 : 0.75) * (1 - progress),
                            opacity: 1 * (1 - progress),
                        });

                        requestAnimationFrame(animate);
                    }

                    animate();
                }

                const mapEvents = [...earthquakeEvents]
                    .sort((first, second) => Number(second.timestamp ?? 0) - Number(first.timestamp ?? 0))
                    .filter((event) => Number.isFinite(Number(event.latitude)) && Number.isFinite(Number(event.longitude)))
                    .slice(0, 10);

                const latestIcon = L.divIcon({
                    className: '',
                    html: '<div class="latest-earthquake-marker">NEW</div>',
                    iconAnchor: [17, 17],
                    iconSize: [34, 34],
                    popupAnchor: [0, -18],
                });

                mapEvents.forEach((event, index) => {
                    const latitude = Number(event.latitude);
                    const longitude = Number(event.longitude);
                    const magnitude = Number(event.magnitude);
                    const rangeKm = Number(event.rangeKm);
                    const isLatest = index === 0;

                    if (!Number.isFinite(latitude) || !Number.isFinite(longitude)) {
                        return;
                    }

                    const color = magnitudeColor(magnitude);
                    const popup = `
                        <div style="min-width: 190px">
                            ${isLatest ? '<div style="margin-bottom: 6px; font-size: 11px; font-weight: 800; color: #ea580c;">LATEST EARTHQUAKE</div>' : ''}
                            <strong>M${escapeHtml(event.magnitude)} ${escapeHtml(event.place)}</strong>
                            <div>${escapeHtml(event.time)}</div>
                            <div>Depth: ${escapeHtml(event.depth)}</div>
                            <div>Range: ${escapeHtml(event.rangeKm)} km</div>
                        </div>
                    `;

                    // L.circle([latitude, longitude], {
                    //     radius: Math.max(rangeKm, 1) * 1000,
                    //     color,
                    //     weight: 1,
                    //     opacity: 0.75,
                    //     fillColor: color,
                    //     fillOpacity: 0.14,
                    // }).bindPopup(popup).addTo(markerGroup);
                    addRadarPulse(
                        latitude,
                        longitude,
                        Math.max(rangeKm, 1) * 1000,
                        color,
                        popup,
                        isLatest
                    );

                    if (isLatest) {
                        L.circleMarker([latitude, longitude], {
                            radius: Math.max(18, Math.min(28, magnitude * 4)),
                            color: '#ffffff',
                            weight: 3,
                            fillColor: '#f97316',
                            fillOpacity: 0.28,
                        }).bindPopup(popup).addTo(markerGroup);

                        L.marker([latitude, longitude], {
                            icon: latestIcon,
                            zIndexOffset: 1000,
                        }).bindPopup(popup).bindTooltip('LATEST', {
                            permanent: true,
                            direction: 'top',
                            offset: [0, -20],
                            className: 'latest-earthquake-tooltip',
                        }).addTo(markerGroup);

                        return;
                    }

                    L.circleMarker([latitude, longitude], {
                        radius: Math.max(7, Math.min(15, magnitude * 2.4)),
                        color: '#ffffff',
                        weight: 2,
                        fillColor: color,
                        fillOpacity: 0.95,
                    }).bindPopup(popup).addTo(markerGroup);
                });

                L.control.layers({
                    Standard: standardLayer,
                    Humanitarian: humanitarianLayer,
                    Topographic: topographicLayer,
                    Satellite: satelliteLayer,
                }, {
                    'Earthquake ranges': markerGroup,
                }, {
                    collapsed: false,
                    position: 'topright',
                }).addTo(map);

                if (markerGroup.getLayers().length > 0) {
                    map.fitBounds(markerGroup.getBounds(), {
                        padding: [32, 32],
                        maxZoom: 7,
                    });
                }
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initializeEarthquakeMap);
            } else {
                initializeEarthquakeMap();
            }
        </script>
    </body>
</html>
