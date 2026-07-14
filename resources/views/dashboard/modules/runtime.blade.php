    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    />
    <style>
        .leaflet-control-layers-toggle {
            background-image: none !important;
            position: relative;
        }

        .leaflet-control-layers-toggle::after {
            align-items: center;
            color: #0f172a;
            content: "...";
            display: flex;
            font-size: 18px;
            font-weight: 700;
            inset: 0;
            justify-content: center;
            letter-spacing: 1px;
            line-height: 1;
            position: absolute;
        }

        .dark .leaflet-control-layers-toggle::after {
            color: #0f172a;
        }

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

    <div
        id="dashboard-earthquake-toast"
        class="pointer-events-none fixed right-4 top-4 z-[1000] hidden max-w-sm rounded-lg border border-red-200 bg-white p-4 text-sm text-zinc-800 shadow-lg dark:border-red-500/30 dark:bg-zinc-900 dark:text-zinc-100"
        role="status"
        aria-live="polite"
    ></div>

    <script
        src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""
    ></script>
    <script>
        const dashboardInitialEvents = @json($events);
        const dashboardFeedUrl = @json(route('dashboard.feed'));
        const dashboardDefaultSettings = {
            threshold: 1.5,
            refresh: 30000,
            heatmap: false,
            mapHidden: false,
            drrmContact: '',
            familyContact: '',
            safetyGuides: {
                before: ['Secure heavy furniture and appliances.', 'Prepare water, food, flashlight, radio, first aid, and power banks.', 'Agree on a family meeting point and emergency contact tree.'],
                during: ['Drop, cover, and hold on.', 'Stay away from glass, shelves, and unstable walls.', 'If outside, move to an open area away from posts and buildings.'],
                after: ['Check for injuries and hazards before moving.', 'Expect aftershocks and evacuate damaged structures.', 'Follow official updates from PHIVOLCS, LGU, and DRRM offices.'],
            },
        };

        let dashboardMap;
        let dashboardMarkerGroup;
        let dashboardHeatmapGroup;
        let dashboardLayerControl;
        let dashboardKnownEventIds = new Set(dashboardInitialEvents.map((event) => event.id).filter(Boolean));
        let dashboardRadarCleanups = [];
        let dashboardIsFetching = false;
        let dashboardCurrentEvents = dashboardInitialEvents;
        let dashboardFilteredEvents = dashboardInitialEvents;
        let dashboardHistoryPage = 1;
        let dashboardHistoryPageSize = 10;
        let dashboardHistorySortKey = 'timestamp';
        let dashboardHistorySortDirection = 'desc';
        let dashboardPollTimer;
        let dashboardSettings = { ...dashboardDefaultSettings };
        let dashboardAudioContext;
        let dashboardAudioUnlocked = false;
        let dashboardAlertSoundTimer;
        let dashboardAlertSoundStopTimer;
        let dashboardActiveSoundNodes = [];

        const dashboardMagnitudeColor = (magnitude) => {
            if (magnitude >= 5) return '#ef4444';
            if (magnitude >= 4) return '#f59e0b';
            if (magnitude >= 3) return '#38bdf8';

            return '#14b8a6';
        };

        const dashboardEscapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (character) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        }[character]));

        const dashboardStatusTone = (magnitude) => {
            if (magnitude >= 5) return 'bg-red-100 text-red-800 dark:bg-red-400/15 dark:text-red-100';
            if (magnitude >= 4) return 'bg-amber-100 text-amber-800 dark:bg-amber-400/15 dark:text-amber-100';
            if (magnitude >= 3) return 'bg-sky-100 text-sky-800 dark:bg-sky-400/15 dark:text-sky-100';

            return 'bg-teal-100 text-teal-800 dark:bg-teal-400/15 dark:text-teal-100';
        };

        const dashboardLoadSettings = () => {
            try {
                dashboardSettings = {
                    ...dashboardDefaultSettings,
                    ...JSON.parse(localStorage.getItem('alogPinasDashboardSettings') || '{}'),
                };
            } catch {
                dashboardSettings = { ...dashboardDefaultSettings };
            }
        };

        const dashboardSaveSettings = () => {
            localStorage.setItem('alogPinasDashboardSettings', JSON.stringify(dashboardSettings));
            const status = document.getElementById('dashboard-settings-status');

            if (status) {
                status.textContent = 'Saved';
                window.setTimeout(() => {
                    status.textContent = 'Auto-saved';
                }, 1200);
            }
        };

        const dashboardRenderSafetyGuides = () => {
            document.querySelectorAll('[data-safety-guide]').forEach((list) => {
                const items = dashboardSettings.safetyGuides?.[list.dataset.safetyGuide];

                if (!Array.isArray(items) || items.length === 0) return;

                list.innerHTML = items.map((item, index) => `
                    <li class="flex gap-3">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-zinc-950 dark:bg-zinc-950 dark:text-white">${index + 1}</span>
                        <span>${dashboardEscapeHtml(item)}</span>
                    </li>
                `).join('');
            });
        };

        const dashboardHydrateSettingsForm = () => {
            const threshold = document.getElementById('dashboard-setting-threshold');
            const refresh = document.getElementById('dashboard-setting-refresh');
            const heatmap = document.getElementById('dashboard-setting-heatmap');
            const drrmContact = document.getElementById('dashboard-setting-drrm-contact');
            const familyContact = document.getElementById('dashboard-setting-family-contact');

            if (threshold) threshold.value = String(dashboardSettings.threshold);
            if (refresh) refresh.value = String(dashboardSettings.refresh);
            if (heatmap) heatmap.checked = Boolean(dashboardSettings.heatmap);
            if (drrmContact) drrmContact.value = dashboardSettings.drrmContact ?? '';
            if (familyContact) familyContact.value = dashboardSettings.familyContact ?? '';
            ['before', 'during', 'after'].forEach((key) => {
                const field = document.getElementById(`dashboard-setting-safety-${key}`);
                if (field) field.value = (dashboardSettings.safetyGuides?.[key] ?? dashboardDefaultSettings.safetyGuides[key]).join('\n');
            });
        };

        const dashboardStartPolling = () => {
            window.clearInterval(dashboardPollTimer);
            dashboardPollTimer = window.setInterval(dashboardFetchFeed, Number(dashboardSettings.refresh));
        };

        const dashboardSummaryCards = (events, stats) => {
            const strongest = [...events].sort((a, b) => Number(b.magnitude) - Number(a.magnitude))[0];
            const wideRanges = events.filter((event) => Number(event.rangeKm) >= 120).length;

            return [
                {
                    label: 'Detected events',
                    value: stats?.[0]?.value ?? String(events.length),
                    detail: 'Last 30 days, PH bounds',
                    tone: 'border-teal-200 bg-teal-50 text-teal-900 dark:border-teal-500/30 dark:bg-teal-500/10 dark:text-teal-100',
                },
                {
                    label: 'Strongest quake',
                    value: stats?.[1]?.value ?? 'None',
                    detail: strongest?.place ?? 'No event',
                    tone: 'border-red-200 bg-red-50 text-red-900 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-100',
                },
                {
                    label: 'M4+ events',
                    value: stats?.[2]?.value ?? '0',
                    detail: 'Needs closer monitoring',
                    tone: 'border-amber-200 bg-amber-50 text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-100',
                },
                {
                    label: 'Wide ranges',
                    value: String(wideRanges),
                    detail: 'Estimated 120km+ radius',
                    tone: 'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-100',
                },
            ];
        };

        const dashboardAddRadarPulse = (lat, lng, baseRadius, color, popup, isLatest = false) => {
            let currentRadius = 0;
            let animationFrameId;
            const pulseColor = isLatest ? '#f97316' : color;

            const circle = L.circle([lat, lng], {
                radius: 0,
                color: pulseColor,
                weight: isLatest ? 3 : 1,
                opacity: isLatest ? 1 : 0.8,
                fillColor: pulseColor,
                fillOpacity: isLatest ? 0.22 : 0.15,
            }).bindPopup(popup).addTo(dashboardMarkerGroup);

            const animate = () => {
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

                animationFrameId = requestAnimationFrame(animate);
            };

            animate();
            dashboardRadarCleanups.push(() => cancelAnimationFrame(animationFrameId));
        };

        const dashboardClearMapEvents = () => {
            dashboardRadarCleanups.forEach((cleanup) => cleanup());
            dashboardRadarCleanups = [];
            dashboardMarkerGroup?.clearLayers();
            dashboardHeatmapGroup?.clearLayers();
        };

        const dashboardRenderMapEvents = (events, shouldFitBounds = false) => {
            if (!dashboardMarkerGroup) {
                return;
            }

            dashboardClearMapEvents();

            const mapEvents = [...events]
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

                const color = dashboardMagnitudeColor(magnitude);
                const popup = `
                    <div style="min-width: 190px">
                        ${isLatest ? '<div style="margin-bottom: 6px; font-size: 11px; font-weight: 800; color: #ea580c;">LATEST EARTHQUAKE</div>' : ''}
                        <strong>M${dashboardEscapeHtml(event.magnitude)} ${dashboardEscapeHtml(event.place)}</strong>
                        <div>${dashboardEscapeHtml(event.time)}</div>
                        <div>Depth: ${dashboardEscapeHtml(event.depth)}</div>
                        <div>Range: ${dashboardEscapeHtml(event.rangeKm)} km</div>
                        <div>${dashboardEscapeHtml(event.tsunamiStatus ?? 'No tsunami warning')}</div>
                    </div>
                `;

                if (dashboardSettings.heatmap && dashboardHeatmapGroup) {
                    L.circle([latitude, longitude], {
                        radius: Math.max(rangeKm, 1) * 1200,
                        color,
                        weight: 0,
                        fillColor: color,
                        fillOpacity: Math.min(0.42, 0.12 + (magnitude / 20)),
                    }).addTo(dashboardHeatmapGroup);
                }

                dashboardAddRadarPulse(latitude, longitude, Math.max(rangeKm, 1) * 1000, color, popup, isLatest);

                if (isLatest) {
                    L.circleMarker([latitude, longitude], {
                        radius: Math.max(18, Math.min(28, magnitude * 4)),
                        color: '#ffffff',
                        weight: 3,
                        fillColor: '#f97316',
                        fillOpacity: 0.28,
                    }).bindPopup(popup).addTo(dashboardMarkerGroup);

                    L.marker([latitude, longitude], {
                        icon: latestIcon,
                        zIndexOffset: 1000,
                    }).bindPopup(popup).bindTooltip('LATEST', {
                        permanent: true,
                        direction: 'top',
                        offset: [0, -20],
                        className: 'latest-earthquake-tooltip',
                    }).addTo(dashboardMarkerGroup);

                    return;
                }

                L.circleMarker([latitude, longitude], {
                    radius: Math.max(7, Math.min(15, magnitude * 2.4)),
                    color: '#ffffff',
                    weight: 2,
                    fillColor: color,
                    fillOpacity: 0.95,
                }).bindPopup(popup).addTo(dashboardMarkerGroup);
            });

            if (shouldFitBounds && dashboardMarkerGroup.getLayers().length > 0) {
                dashboardMap.fitBounds(dashboardMarkerGroup.getBounds(), {
                    padding: [32, 32],
                    maxZoom: 7,
                });
            }
        };

        const dashboardRenderSummary = (events, stats) => {
            const container = document.getElementById('dashboard-summary-cards');

            if (!container) {
                return;
            }

            container.innerHTML = dashboardSummaryCards(events, stats).map((card) => `
                <div class="rounded-lg border p-4 shadow-sm ${card.tone}">
                    <p class="text-sm font-medium opacity-80">${dashboardEscapeHtml(card.label)}</p>
                    <p class="mt-3 text-3xl font-semibold">${dashboardEscapeHtml(card.value)}</p>
                    <p class="mt-2 truncate text-sm opacity-80">${dashboardEscapeHtml(card.detail)}</p>
                </div>
            `).join('');
        };

        const dashboardRenderAnalytics = (events, stats) => {
            const todayCount = document.getElementById('analytics-today-count');

            if (!todayCount) {
                return;
            }

            const now = new Date();
            const today = new Intl.DateTimeFormat('en-CA', {
                timeZone: 'Asia/Manila',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
            }).format(now);
            const month = today.slice(0, 7);
            const monthlyEvents = events.filter((event) => String(event.date ?? '').startsWith(month));
            const strongest = [...monthlyEvents].sort((a, b) => Number(b.magnitude) - Number(a.magnitude))[0];
            const averageMagnitude = events.length
                ? events.reduce((total, event) => total + Number(event.magnitude), 0) / events.length
                : 0;
            const trendDays = Array.from({ length: 7 }, (_, index) => {
                const date = new Date(now);
                date.setDate(now.getDate() - (6 - index));

                const key = new Intl.DateTimeFormat('en-CA', {
                    timeZone: 'Asia/Manila',
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                }).format(date);

                return {
                    key,
                    label: new Intl.DateTimeFormat('en-US', {
                        timeZone: 'Asia/Manila',
                        month: 'short',
                        day: 'numeric',
                    }).format(date),
                    count: events.filter((event) => event.date === key).length,
                };
            });
            const maxTrendCount = Math.max(1, ...trendDays.map((day) => day.count));
            const buckets = [
                ['M1.5-2.9', events.filter((event) => Number(event.magnitude) < 3).length],
                ['M3.0-3.9', events.filter((event) => Number(event.magnitude) >= 3 && Number(event.magnitude) < 4).length],
                ['M4.0-4.9', events.filter((event) => Number(event.magnitude) >= 4 && Number(event.magnitude) < 5).length],
                ['M5.0+', events.filter((event) => Number(event.magnitude) >= 5).length],
            ];
            const maxBucket = Math.max(1, ...buckets.map(([, count]) => count));

            todayCount.textContent = String(events.filter((event) => event.date === today).length);
            document.getElementById('analytics-strongest-month').textContent = strongest ? `M${strongest.magnitude}` : 'None';
            document.getElementById('analytics-strongest-place').textContent = strongest?.place ?? 'No monthly event';
            document.getElementById('analytics-average-magnitude').textContent = `M${averageMagnitude.toFixed(1)}`;
            document.getElementById('analytics-total-events').textContent = String(events.length);

            document.getElementById('analytics-trend-chart').innerHTML = trendDays.map((day) => `
                <div class="flex h-full flex-col justify-end gap-2">
                    <div class="flex flex-1 items-end">
                        <div class="w-full rounded-t-lg bg-teal-500/80 transition-all dark:bg-teal-300/80" style="height: ${Math.max(8, Math.round((day.count / maxTrendCount) * 100))}%"></div>
                    </div>
                    <div class="text-center">
                        <p class="text-sm font-semibold text-zinc-950 dark:text-white">${day.count}</p>
                        <p class="text-xs text-zinc-500 dark:text-zinc-400">${dashboardEscapeHtml(day.label)}</p>
                    </div>
                </div>
            `).join('');

            document.getElementById('analytics-magnitude-chart').innerHTML = buckets.map(([label, count]) => `
                <div>
                    <div class="mb-2 flex items-center justify-between text-sm">
                        <span class="font-medium text-zinc-700 dark:text-zinc-200">${dashboardEscapeHtml(label)}</span>
                        <span class="text-zinc-500 dark:text-zinc-400">${count}</span>
                    </div>
                    <div class="h-3 overflow-hidden rounded-full bg-zinc-100 dark:bg-zinc-800">
                        <div class="h-full rounded-full bg-sky-500 dark:bg-sky-300" style="width: ${Math.max(4, Math.round((count / maxBucket) * 100))}%"></div>
                    </div>
                </div>
            `).join('');

            document.getElementById('analytics-statistics').innerHTML = `
                <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">M4+ events</p>
                    <p class="mt-2 text-2xl font-semibold text-zinc-950 dark:text-white">${dashboardEscapeHtml(stats?.[2]?.value ?? '0')}</p>
                </div>
                <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Wide-range events</p>
                    <p class="mt-2 text-2xl font-semibold text-zinc-950 dark:text-white">${events.filter((event) => Number(event.rangeKm) >= 120).length}</p>
                </div>
                <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                    <p class="text-sm text-zinc-500 dark:text-zinc-400">Latest event</p>
                    <p class="mt-2 truncate text-2xl font-semibold text-zinc-950 dark:text-white">${dashboardEscapeHtml(events[0]?.place ?? 'None')}</p>
                </div>
            `;
        };

        const dashboardRenderAlertPacket = (events) => {
            const latest = events[0];
            const container = document.getElementById('dashboard-alert-details');
            const badge = document.getElementById('dashboard-alert-badge');

            if (!container) {
                return;
            }

            if (!latest) {
                container.innerHTML = '<p class="text-sm text-zinc-500 dark:text-zinc-400">No earthquake alert data available.</p>';
                return;
            }

            const magnitude = Number(latest.magnitude);

            if (badge) {
                badge.textContent = latest.tsunamiWarning ? 'Tsunami warning' : magnitude >= dashboardSettings.threshold ? 'Alert ready' : 'Below threshold';
            }

            container.innerHTML = [
                ['Magnitude', `M${latest.magnitude}`],
                ['Epicenter location', latest.place],
                ['Depth', latest.depth],
                ['Tsunami warning', latest.tsunamiStatus ?? 'No tsunami warning'],
            ].map(([label, value]) => `
                <div class="rounded-lg border border-white/70 bg-white/70 p-3 dark:border-zinc-700 dark:bg-zinc-900/70">
                    <p class="text-xs text-zinc-500 dark:text-zinc-400">${dashboardEscapeHtml(label)}</p>
                    <p class="mt-1 font-semibold text-zinc-950 dark:text-white">${dashboardEscapeHtml(value)}</p>
                </div>
            `).join('');
        };

        const dashboardRenderWatchlist = (events) => {
            const container = document.getElementById('dashboard-watchlist');

            if (!container) {
                return;
            }

            container.innerHTML = [...events]
                .sort((a, b) => Number(b.magnitude) - Number(a.magnitude))
                .slice(0, 5)
                .map((event) => `
                    <article class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-700">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h3 class="font-semibold text-zinc-950 dark:text-white">${dashboardEscapeHtml(event.place)}</h3>
                                <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">${dashboardEscapeHtml(event.time)} | ${dashboardEscapeHtml(event.depth)}</p>
                            </div>
                            <span class="rounded-lg bg-zinc-950 px-2 py-1 text-sm font-bold text-white dark:bg-white dark:text-zinc-950">M${dashboardEscapeHtml(event.magnitude)}</span>
                        </div>
                        <p class="mt-3 text-sm text-teal-700 dark:text-teal-300">${dashboardEscapeHtml(event.impact)} | Range: ${dashboardEscapeHtml(event.rangeKm)} km</p>
                    </article>
                `).join('');
        };

        const dashboardSortHistoryEvents = (events) => [...events].sort((a, b) => {
            const direction = dashboardHistorySortDirection === 'asc' ? 1 : -1;
            const aValue = a[dashboardHistorySortKey];
            const bValue = b[dashboardHistorySortKey];

            if (['timestamp', 'magnitude', 'depthKm', 'rangeKm'].includes(dashboardHistorySortKey)) {
                return (Number(aValue ?? 0) - Number(bValue ?? 0)) * direction;
            }

            return String(aValue ?? '').localeCompare(String(bValue ?? '')) * direction;
        });

        const dashboardRenderHistorySortIcons = () => {
            document.querySelectorAll('[data-sort-icon]').forEach((element) => {
                const key = element.getAttribute('data-sort-icon');
                element.textContent = key === dashboardHistorySortKey
                    ? (dashboardHistorySortDirection === 'asc' ? '↑' : '↓')
                    : '';
            });
        };

        const dashboardRenderTable = (events) => {
            const tableBody = document.getElementById('dashboard-recent-events');

            if (!tableBody) {
                return;
            }

            dashboardHistoryPageSize = Number(document.getElementById('dashboard-history-page-size')?.value ?? dashboardHistoryPageSize);

            const sortedEvents = dashboardSortHistoryEvents(events);
            const totalPages = Math.max(1, Math.ceil(sortedEvents.length / dashboardHistoryPageSize));
            dashboardHistoryPage = Math.min(Math.max(1, dashboardHistoryPage), totalPages);

            const startIndex = (dashboardHistoryPage - 1) * dashboardHistoryPageSize;
            const pagedEvents = sortedEvents.slice(startIndex, startIndex + dashboardHistoryPageSize);

            tableBody.innerHTML = pagedEvents.map((event) => {
                const magnitude = Number(event.magnitude);

                return `
                    <tr>
                        <td class="px-5 py-4 font-medium text-zinc-900 dark:text-zinc-100">${dashboardEscapeHtml(event.time)}</td>
                        <td class="px-5 py-4 text-zinc-700 dark:text-zinc-300">${dashboardEscapeHtml(event.place)}</td>
                        <td class="px-5 py-4 font-semibold text-zinc-950 dark:text-white">M${dashboardEscapeHtml(event.magnitude)}</td>
                        <td class="px-5 py-4 text-zinc-700 dark:text-zinc-300">${dashboardEscapeHtml(event.depth)}</td>
                        <td class="px-5 py-4 text-zinc-700 dark:text-zinc-300">${dashboardEscapeHtml(event.rangeKm)} km</td>
                        <td class="px-5 py-4 text-zinc-700 dark:text-zinc-300">${dashboardEscapeHtml(event.tsunamiStatus ?? 'No tsunami warning')}</td>
                        <td class="px-5 py-4">
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold ${dashboardStatusTone(magnitude)}">${dashboardEscapeHtml(event.impact)}</span>
                        </td>
                    </tr>
                `;
            }).join('');

            if (pagedEvents.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="7" class="px-5 py-8 text-center text-zinc-500 dark:text-zinc-400">No earthquake records match the filters.</td>
                    </tr>
                `;
            }

            const info = document.getElementById('dashboard-history-info');
            const page = document.getElementById('dashboard-history-page');
            const previous = document.getElementById('dashboard-history-prev');
            const next = document.getElementById('dashboard-history-next');
            const from = sortedEvents.length === 0 ? 0 : startIndex + 1;
            const to = Math.min(startIndex + dashboardHistoryPageSize, sortedEvents.length);

            if (info) {
                info.textContent = `Showing ${from}-${to} of ${sortedEvents.length} earthquake records`;
            }

            if (page) {
                page.textContent = `Page ${dashboardHistoryPage} of ${totalPages}`;
            }

            if (previous) {
                previous.disabled = dashboardHistoryPage <= 1;
            }

            if (next) {
                next.disabled = dashboardHistoryPage >= totalPages;
            }

            dashboardRenderHistorySortIcons();
        };

        const dashboardRenderContacts = () => {
            const container = document.getElementById('dashboard-emergency-contacts');

            if (!container) {
                return;
            }

            const contacts = [
                ['Police', '911 / local PNP station'],
                ['Fire Department', '911 / local BFP station'],
                ['Ambulance', '911 / city emergency response'],
                ['Local DRRM Office', dashboardSettings.drrmContact || 'Set city/municipal DRRMO number'],
                ['Family emergency contacts', dashboardSettings.familyContact || 'Add household contacts in Settings'],
            ];

            container.innerHTML = contacts.map(([label, number]) => `
                <div class="flex items-center justify-between gap-4 rounded-lg border border-zinc-200 p-3 dark:border-zinc-700">
                    <div>
                        <p class="font-semibold text-zinc-950 dark:text-white">${dashboardEscapeHtml(label)}</p>
                        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">${dashboardEscapeHtml(number)}</p>
                    </div>
                    <span class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">Contact</span>
                </div>
            `).join('');
        };

        const dashboardApplyHistoryFilters = () => {
            const search = document.getElementById('dashboard-history-search')?.value.trim().toLowerCase() ?? '';
            const date = document.getElementById('dashboard-history-date')?.value ?? '';
            const minimumMagnitude = Number(document.getElementById('dashboard-history-magnitude')?.value ?? 0);

            dashboardFilteredEvents = dashboardCurrentEvents.filter((event) => {
                const matchesSearch = !search || String(event.place ?? '').toLowerCase().includes(search);
                const matchesDate = !date || event.date === date;
                const matchesMagnitude = Number(event.magnitude) >= minimumMagnitude;

                return matchesSearch && matchesDate && matchesMagnitude;
            });

            dashboardRenderWatchlist(dashboardFilteredEvents);
            dashboardRenderTable(dashboardFilteredEvents);
            dashboardRenderMapEvents(dashboardFilteredEvents, false);
        };

        const dashboardSetupHistoryFilters = () => {
            ['dashboard-history-search', 'dashboard-history-date', 'dashboard-history-magnitude'].forEach((id) => {
                document.getElementById(id)?.addEventListener('input', () => {
                    dashboardHistoryPage = 1;
                    dashboardApplyHistoryFilters();
                });
            });

            document.getElementById('dashboard-history-page-size')?.addEventListener('change', (event) => {
                dashboardHistoryPageSize = Number(event.target.value);
                dashboardHistoryPage = 1;
                dashboardRenderTable(dashboardFilteredEvents);
            });

            document.querySelectorAll('.dashboard-history-sort').forEach((button) => {
                button.addEventListener('click', () => {
                    const key = button.getAttribute('data-sort');

                    if (dashboardHistorySortKey === key) {
                        dashboardHistorySortDirection = dashboardHistorySortDirection === 'asc' ? 'desc' : 'asc';
                    } else {
                        dashboardHistorySortKey = key;
                        dashboardHistorySortDirection = key === 'place' ? 'asc' : 'desc';
                    }

                    dashboardHistoryPage = 1;
                    dashboardRenderTable(dashboardFilteredEvents);
                });
            });

            document.getElementById('dashboard-history-prev')?.addEventListener('click', () => {
                dashboardHistoryPage = Math.max(1, dashboardHistoryPage - 1);
                dashboardRenderTable(dashboardFilteredEvents);
            });

            document.getElementById('dashboard-history-next')?.addEventListener('click', () => {
                dashboardHistoryPage += 1;
                dashboardRenderTable(dashboardFilteredEvents);
            });

            document.getElementById('dashboard-history-clear')?.addEventListener('click', () => {
                document.getElementById('dashboard-history-search').value = '';
                document.getElementById('dashboard-history-date').value = '';
                document.getElementById('dashboard-history-magnitude').value = '0';
                dashboardHistoryPage = 1;
                dashboardApplyHistoryFilters();
            });
        };

        const dashboardUnlockAlertSound = async () => {
            const AudioContext = window.AudioContext || window.webkitAudioContext;

            if (!AudioContext) {
                return;
            }

            dashboardAudioContext ??= new AudioContext();

            if (dashboardAudioContext.state === 'suspended') {
                await dashboardAudioContext.resume();
            }

            dashboardAudioUnlocked = dashboardAudioContext.state === 'running';
        };

        const dashboardStopAlertSound = () => {
            window.clearInterval(dashboardAlertSoundTimer);
            window.clearTimeout(dashboardAlertSoundStopTimer);
            dashboardAlertSoundTimer = null;
            dashboardAlertSoundStopTimer = null;

            dashboardActiveSoundNodes.forEach(({ oscillator, gain }) => {
                try {
                    const stopAt = dashboardAudioContext?.currentTime ?? 0;
                    gain.gain.cancelScheduledValues(stopAt);
                    gain.gain.setTargetAtTime(0.0001, stopAt, 0.03);
                    oscillator.stop(stopAt + 0.08);
                } catch {
                    return;
                }
            });
            dashboardActiveSoundNodes = [];
        };

        const dashboardPlayAlertSoundPattern = () => {
            const now = dashboardAudioContext.currentTime;
            const tones = [
                [880, now, 0.18],
                [660, now + 0.25, 0.2],
                [980, now + 0.52, 0.24],
            ];

            tones.forEach(([frequency, start, duration]) => {
                const oscillator = dashboardAudioContext.createOscillator();
                const gain = dashboardAudioContext.createGain();

                oscillator.type = 'sine';
                oscillator.frequency.setValueAtTime(frequency, start);
                gain.gain.setValueAtTime(0.0001, start);
                gain.gain.exponentialRampToValueAtTime(0.2, start + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.0001, start + duration);

                oscillator.connect(gain);
                gain.connect(dashboardAudioContext.destination);
                oscillator.start(start);
                oscillator.stop(start + duration + 0.04);

                dashboardActiveSoundNodes.push({ oscillator, gain });
                oscillator.addEventListener('ended', () => {
                    dashboardActiveSoundNodes = dashboardActiveSoundNodes.filter((node) => node.oscillator !== oscillator);
                });
            });
        };

        const dashboardPlayAlertSound = async (durationMs = 10000) => {
            await dashboardUnlockAlertSound();

            if (!dashboardAudioContext || !dashboardAudioUnlocked) {
                return;
            }

            dashboardStopAlertSound();
            dashboardPlayAlertSoundPattern();
            dashboardAlertSoundTimer = window.setInterval(dashboardPlayAlertSoundPattern, 1200);
            dashboardAlertSoundStopTimer = window.setTimeout(dashboardStopAlertSound, durationMs);
        };

        const dashboardShowToast = (event) => {
            const toast = document.getElementById('dashboard-earthquake-toast');

            if (!toast) {
                return;
            }

            toast.innerHTML = `
                <p class="font-semibold text-red-700 dark:text-red-100">New earthquake detected</p>
                <p class="mt-1">M${dashboardEscapeHtml(event.magnitude)} ${dashboardEscapeHtml(event.place)}</p>
                <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">${dashboardEscapeHtml(event.time)} | ${dashboardEscapeHtml(event.depth)} | ${dashboardEscapeHtml(event.tsunamiStatus ?? 'No tsunami warning')}</p>
                <button id="dashboard-toast-stop-sound" type="button" class="pointer-events-auto mt-3 rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 dark:border-red-500/30 dark:text-red-100">Stop sound</button>
                ${'Notification' in window && Notification.permission === 'default'
                    ? '<button id="dashboard-enable-notifications" type="button" class="pointer-events-auto mt-3 rounded-lg bg-zinc-950 px-3 py-1.5 text-xs font-semibold text-white dark:bg-white dark:text-zinc-950">Enable alerts</button>'
                    : ''}
            `;
            toast.classList.remove('hidden');

            document.getElementById('dashboard-toast-stop-sound')?.addEventListener('click', dashboardStopAlertSound);

            document.getElementById('dashboard-enable-notifications')?.addEventListener('click', () => {
                Notification.requestPermission();
                dashboardUnlockAlertSound();
            });

            window.setTimeout(() => {
                toast.classList.add('hidden');
            }, 9000);
        };

        const dashboardNotify = (event) => {
            if (Number(event.magnitude) < Number(dashboardSettings.threshold)) {
                return;
            }

            dashboardShowToast(event);
            dashboardPlayAlertSound();

            if (!('Notification' in window) || Notification.permission !== 'granted') {
                return;
            }

            new Notification('New earthquake detected', {
                body: `M${event.magnitude} ${event.place} - ${event.time} - ${event.tsunamiStatus ?? 'No tsunami warning'}`,
            });
        };

        const dashboardSetupAlertButton = () => {
            const button = document.getElementById('dashboard-enable-alerts');

            document.addEventListener('pointerdown', dashboardUnlockAlertSound, {
                once: true,
            });

            if (!button || !('Notification' in window) || Notification.permission !== 'default') {
                return;
            }

            button.classList.remove('hidden');
            button.addEventListener('click', async () => {
                await Notification.requestPermission();
                await dashboardUnlockAlertSound();
                button.classList.add('hidden');
            });
        };

        const dashboardUpdateHeatmapButton = () => {
            const button = document.getElementById('dashboard-heatmap-toggle');

            if (button) {
                button.textContent = dashboardSettings.heatmap ? 'Heatmap on' : 'Heatmap off';
                button.classList.toggle('bg-teal-50', dashboardSettings.heatmap);
                button.classList.toggle('text-teal-800', dashboardSettings.heatmap);
                button.classList.toggle('dark:bg-teal-500/10', dashboardSettings.heatmap);
                button.classList.toggle('dark:text-teal-100', dashboardSettings.heatmap);
            }
        };

        const dashboardUpdateMapVisibility = () => {
            const panel = document.getElementById('dashboard-map-panel');
            const button = document.getElementById('dashboard-map-visibility-toggle');
            const heatmapButton = document.getElementById('dashboard-heatmap-toggle');

            if (!panel || !button) {
                return;
            }

            panel.classList.toggle('hidden', Boolean(dashboardSettings.mapHidden));
            button.textContent = dashboardSettings.mapHidden ? 'Show map' : 'Hide map';

            if (heatmapButton) {
                heatmapButton.classList.toggle('hidden', Boolean(dashboardSettings.mapHidden));
            }

            if (!dashboardSettings.mapHidden && dashboardMap) {
                window.setTimeout(() => {
                    dashboardMap.invalidateSize();
                    dashboardRenderMapEvents(dashboardFilteredEvents, true);
                }, 150);
            }
        };

        const dashboardSetupSettings = () => {
            dashboardLoadSettings();
            delete dashboardSettings.theme;
            dashboardHydrateSettingsForm();
            dashboardRenderContacts();
            dashboardRenderSafetyGuides();
            dashboardUpdateHeatmapButton();
            dashboardUpdateMapVisibility();

            document.getElementById('dashboard-setting-threshold')?.addEventListener('change', (event) => {
                dashboardSettings.threshold = Number(event.target.value);
                dashboardSaveSettings();
                dashboardRenderAlertPacket(dashboardCurrentEvents);
            });

            document.getElementById('dashboard-setting-refresh')?.addEventListener('change', (event) => {
                dashboardSettings.refresh = Number(event.target.value);
                dashboardSaveSettings();
                dashboardStartPolling();
            });

            document.getElementById('dashboard-setting-heatmap')?.addEventListener('change', (event) => {
                dashboardSettings.heatmap = event.target.checked;
                dashboardSaveSettings();
                dashboardUpdateHeatmapButton();
                dashboardRenderMapEvents(dashboardFilteredEvents, false);
            });

            document.getElementById('dashboard-setting-drrm-contact')?.addEventListener('input', (event) => {
                dashboardSettings.drrmContact = event.target.value;
                dashboardSaveSettings();
                dashboardRenderContacts();
            });

            document.getElementById('dashboard-setting-family-contact')?.addEventListener('input', (event) => {
                dashboardSettings.familyContact = event.target.value;
                dashboardSaveSettings();
                dashboardRenderContacts();
            });

            ['before', 'during', 'after'].forEach((key) => {
                document.getElementById(`dashboard-setting-safety-${key}`)?.addEventListener('input', (event) => {
                    dashboardSettings.safetyGuides = {
                        ...dashboardDefaultSettings.safetyGuides,
                        ...dashboardSettings.safetyGuides,
                        [key]: event.target.value.split('\n').map((item) => item.trim()).filter(Boolean),
                    };
                    dashboardSaveSettings();
                    dashboardRenderSafetyGuides();
                });
            });

            document.getElementById('dashboard-heatmap-toggle')?.addEventListener('click', () => {
                dashboardSettings.heatmap = !dashboardSettings.heatmap;
                const heatmapSetting = document.getElementById('dashboard-setting-heatmap');

                if (heatmapSetting) {
                    heatmapSetting.checked = dashboardSettings.heatmap;
                }

                dashboardSaveSettings();
                dashboardUpdateHeatmapButton();
                dashboardRenderMapEvents(dashboardFilteredEvents, false);
            });

            document.getElementById('dashboard-map-visibility-toggle')?.addEventListener('click', () => {
                dashboardSettings.mapHidden = !dashboardSettings.mapHidden;
                dashboardSaveSettings();
                dashboardUpdateMapVisibility();
            });

            document.getElementById('dashboard-test-alert-sound')?.addEventListener('click', () => {
                dashboardPlayAlertSound();
            });

            document.getElementById('dashboard-stop-alert-sound')?.addEventListener('click', () => {
                dashboardStopAlertSound();
            });
        };

        const dashboardRenderFeed = (feed, options = {}) => {
            const events = Array.isArray(feed.events) ? feed.events : [];
            dashboardCurrentEvents = events;

            const lastUpdated = document.getElementById('dashboard-last-updated');
            const highPriority = document.getElementById('dashboard-high-priority-count');

            if (lastUpdated) {
                lastUpdated.textContent = feed.lastUpdated ?? 'Just now';
            }

            if (highPriority) {
                highPriority.textContent = `${feed.highPriorityCount ?? 0} high priority`;
            }

            dashboardRenderSummary(events, feed.stats ?? []);
            dashboardRenderAnalytics(events, feed.stats ?? []);
            dashboardRenderAlertPacket(events);
            dashboardApplyHistoryFilters();

            if (options.fitBounds) {
                dashboardRenderMapEvents(dashboardFilteredEvents, true);
            }

            if (options.notify) {
                events
                    .filter((event) => event.id && !dashboardKnownEventIds.has(event.id))
                    .forEach((event) => dashboardNotify(event));
            }

            dashboardKnownEventIds = new Set(events.map((event) => event.id).filter(Boolean));
        };

        const dashboardFetchFeed = async () => {
            if (dashboardIsFetching) {
                return;
            }

            dashboardIsFetching = true;

            try {
                const response = await fetch(dashboardFeedUrl, {
                    headers: {
                        Accept: 'application/json',
                    },
                });

                if (!response.ok) {
                    return;
                }

                dashboardRenderFeed(await response.json(), {
                    notify: true,
                });
            } catch {
                return;
            } finally {
                dashboardIsFetching = false;
            }
        };

        const initializeDashboardEarthquakeMap = () => {
            const mapElement = document.getElementById('dashboard-earthquake-map');

            if (!mapElement || !window.L) {
                return;
            }

            if (dashboardMap) {
                dashboardMap.remove();
                dashboardMap = null;
            }

            dashboardMap = L.map(mapElement, {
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

            standardLayer.addTo(dashboardMap);
            dashboardMarkerGroup = L.featureGroup().addTo(dashboardMap);
            dashboardHeatmapGroup = L.featureGroup().addTo(dashboardMap);

            dashboardLayerControl = L.control.layers({
                Standard: standardLayer,
                Humanitarian: humanitarianLayer,
                Topographic: topographicLayer,
                Satellite: satelliteLayer,
            }, {
                'Earthquake ranges': dashboardMarkerGroup,
                'Heatmap intensity': dashboardHeatmapGroup,
            }, {
                collapsed: true,
                position: 'topright',
            }).addTo(dashboardMap);

            dashboardRenderFeed({
                events: dashboardInitialEvents,
                stats: @json($stats),
                highPriorityCount: @json($highPriorityCount),
                lastUpdated: @json($lastUpdated),
            }, {
                fitBounds: true,
            });

            window.setTimeout(() => {
                dashboardMap.invalidateSize();
                dashboardRenderMapEvents(dashboardFilteredEvents, true);
            }, 250);
        };

        const initializeDashboardRealtime = () => {
            dashboardRenderFeed({
                events: dashboardInitialEvents,
                stats: @json($stats),
                highPriorityCount: @json($highPriorityCount),
                lastUpdated: @json($lastUpdated),
            }, {
                fitBounds: false,
            });
            dashboardStartPolling();
            window.setTimeout(dashboardFetchFeed, 3000);
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => {
                dashboardSetupSettings();
                dashboardSetupHistoryFilters();
                dashboardSetupAlertButton();
                initializeDashboardEarthquakeMap();
                initializeDashboardRealtime();
            });
        } else {
            dashboardSetupSettings();
            dashboardSetupHistoryFilters();
            dashboardSetupAlertButton();
            initializeDashboardEarthquakeMap();
            initializeDashboardRealtime();
        }
    </script>
