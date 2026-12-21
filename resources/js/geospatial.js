const BASEMAP_STORAGE_KEY = 'tripin_preferred_basemap';

const DAY_COLORS = [
    "#059669",
    "#2563eb",
    "#d97706",
    "#7c3aed",
    "#e11d48",
    "#0891b2",
];

const DEFAULT_BASEMAPS = {
    osm: {
        label: "OpenStreetMap",
        url: "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
        attribution: "© OpenStreetMap contributors",
        max_zoom: 19,
    },
    opentopomap: {
        label: "OpenTopoMap",
        url: "https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png",
        attribution:
            "Map data: © OpenStreetMap contributors, SRTM | Map style: © OpenTopoMap (CC-BY-SA)",
        max_zoom: 17,
        subdomains: "abc",
    },
    carto_light: {
        label: "CartoDB Light (OSM)",
        url: "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
        attribution: "© OpenStreetMap contributors",
        max_zoom: 19,
        class_name: "tripin-tiles-light",
    },
    carto_dark: {
        label: "CartoDB Dark (OSM)",
        url: "https://tile.openstreetmap.org/{z}/{x}/{y}.png",
        attribution: "© OpenStreetMap contributors",
        max_zoom: 19,
        class_name: "tripin-tiles-dark",
    },
};

export function escapeHtml(value) {
    if (value === null || value === undefined) {
        return "";
    }

    return String(value)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

export function getDayColor(dayNumber) {
    const index = Math.max(0, (Number(dayNumber) || 1) - 1) % DAY_COLORS.length;
    return DAY_COLORS[index];
}

export function haversineDistanceKm(lat1, lon1, lat2, lon2) {
    const toRad = (deg) => (deg * Math.PI) / 180;
    const dLat = toRad(lat2 - lat1);
    const dLon = toRad(lon2 - lon1);
    const a =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
    const clamped = Math.min(1, Math.max(0, a));
    const c = 2 * Math.atan2(Math.sqrt(clamped), Math.sqrt(1 - clamped));

    return Math.round(6371.0 * c * 100) / 100;
}

function hasValidCoords(point) {
    if (!point) {
        return false;
    }
    const { latitude, longitude } = point;
    if (
        latitude === null ||
        latitude === undefined ||
        latitude === '' ||
        longitude === null ||
        longitude === undefined ||
        longitude === ''
    ) {
        return false;
    }

    return Number.isFinite(Number(latitude)) && Number.isFinite(Number(longitude));
}

export function buildGoogleMapsDirectionsUrl({ destination, origin = null, waypoints = [] }) {
    if (!hasValidCoords(destination)) {
        return null;
    }

    const params = new URLSearchParams({
        api: '1',
        destination: `${Number(destination.latitude)},${Number(destination.longitude)}`,
        travelmode: 'driving',
    });

    if (hasValidCoords(origin)) {
        params.set('origin', `${Number(origin.latitude)},${Number(origin.longitude)}`);
    }

    const validWaypoints = Array.isArray(waypoints)
        ? waypoints
            .filter((wp) => hasValidCoords(wp))
            .map((wp) => `${Number(wp.latitude)},${Number(wp.longitude)}`)
        : [];

    if (validWaypoints.length > 0) {
        params.set('waypoints', validWaypoints.join('|'));
    }

    return `https://www.google.com/maps/dir/?${params.toString()}`;
}

function estimateTravelMinutes(distanceKm, speedKmh = 40) {
    if (distanceKm <= 0 || speedKmh <= 0) {
        return 0;
    }

    return Math.max(1, Math.round((distanceKm / speedKmh) * 60));
}

function getSavedBasemapKey() {
    try {
        return window.localStorage.getItem(BASEMAP_STORAGE_KEY);
    } catch {
        return null;
    }
}

function saveBasemapKey(key) {
    if (!key) {
        return;
    }
    try {
        window.localStorage.setItem(BASEMAP_STORAGE_KEY, key);
    } catch {
        // Abaikan jika storage tidak tersedia (private mode / diblokir)
    }
}

function attachBasemapSwitcher(map, basemaps, defaultKey, warningEl) {
    const providers =
        basemaps && Object.keys(basemaps).length > 0
            ? basemaps
            : DEFAULT_BASEMAPS;
    const baseLayers = {};
    const labelToKey = {};
    const savedKey = getSavedBasemapKey();
    const preferredKey = savedKey && providers[savedKey] ? savedKey : defaultKey;

    let defaultLayer = null;
    let firstLayer = null;
    let tileErrorCount = 0;

    const showWarning = () => {
        if (warningEl) {
            warningEl.classList.remove("hidden");
        }
    };

    const hideWarning = () => {
        if (warningEl) {
            warningEl.classList.add("hidden");
        }
    };

    Object.entries(providers).forEach(([key, config]) => {
        if (!config || !config.url) {
            return;
        }

        const options = {
            maxZoom: Number(config.max_zoom) || 19,
            attribution: config.attribution || "",
        };

        if (config.subdomains) {
            options.subdomains = config.subdomains;
        }

        if (config.class_name) {
            options.className = config.class_name;
        }

        const layer = window.L.tileLayer(config.url, options);

        layer.on("tileerror", () => {
            tileErrorCount += 1;
            if (tileErrorCount >= 2) {
                showWarning();
            }
        });

        layer.on("load", () => {
            if (tileErrorCount === 0) {
                hideWarning();
            }
        });

        const label = config.label || key;
        baseLayers[label] = layer;
        labelToKey[label] = key;

        if (!firstLayer) {
            firstLayer = layer;
        }

        if (key === preferredKey) {
            defaultLayer = layer;
        }
    });

    const activeLayer = defaultLayer || firstLayer;
    if (activeLayer) {
        activeLayer.addTo(map);
    }

    if (Object.keys(baseLayers).length > 1) {
        window.L.control
            .layers(baseLayers, null, {
                position: "topright",
                collapsed: true,
            })
            .addTo(map);
    }

    map.on('baselayerchange', (event) => {
        tileErrorCount = 0;
        hideWarning();
        if (event && event.name && labelToKey[event.name]) {
            saveBasemapKey(labelToKey[event.name]);
        }
    });

    window.addEventListener("offline", showWarning);
    window.addEventListener("online", () => {
        tileErrorCount = 0;
        hideWarning();
    });
}

function attachGeolocationControl(map, { targetPoint = null, mapEl = null } = {}) {
    const L = window.L;
    let userMarker = null;
    let accuracyCircle = null;
    let noticeEl = null;

    const showGeoNotice = (message) => {
        if (!mapEl || !mapEl.parentElement) {
            return;
        }
        if (!noticeEl) {
            noticeEl = document.createElement('div');
            noticeEl.className = 'mt-2 p-2.5 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/80 dark:border-amber-500/30 text-[11px] font-medium text-amber-800 dark:text-amber-200 flex items-center justify-between gap-2';
            mapEl.parentElement.insertAdjacentElement('afterend', noticeEl);
        }
        noticeEl.innerHTML = `
            <span class="flex items-center gap-1.5"><span>📍</span><span>${escapeHtml(message)}</span></span>
            <button type="button" class="text-amber-700 dark:text-amber-300 hover:text-amber-900 dark:hover:text-amber-100 font-bold px-1">&times;</button>
        `;
        noticeEl.querySelector('button')?.addEventListener('click', () => {
            noticeEl?.remove();
            noticeEl = null;
        });
    };

    const clearGeoNotice = () => {
        if (noticeEl) {
            noticeEl.remove();
            noticeEl = null;
        }
    };

    const LocateControl = L.Control.extend({
        options: {
            position: 'topleft',
        },
        onAdd() {
            const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
            const button = L.DomUtil.create('button', 'tripin-locate-btn', container);
            button.type = 'button';
            button.title = 'Deteksi lokasi saya saat ini';
            button.setAttribute('aria-label', 'Deteksi lokasi saya saat ini');
            button.innerHTML = `
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="3"></circle>
                    <path d="M12 2v3m0 14v3M2 12h3m14 0h3"></path>
                    <circle cx="12" cy="12" r="7" stroke-opacity="0.35"></circle>
                </svg>
            `;

            L.DomEvent.disableClickPropagation(container);
            L.DomEvent.on(button, 'click', (event) => {
                L.DomEvent.preventDefault(event);

                if (!navigator.geolocation) {
                    showGeoNotice('Browser Anda tidak mendukung fitur deteksi lokasi (Geolocation).');
                    return;
                }

                clearGeoNotice();
                button.classList.add('is-locating');
                button.disabled = true;

                navigator.geolocation.getCurrentPosition(
                    (position) => {
                        button.classList.remove('is-locating');
                        button.disabled = false;

                        const userLat = position.coords.latitude;
                        const userLng = position.coords.longitude;
                        const accuracy = Math.round(position.coords.accuracy || 0);

                        if (userMarker) {
                            map.removeLayer(userMarker);
                        }
                        if (accuracyCircle) {
                            map.removeLayer(accuracyCircle);
                        }

                        if (accuracy > 0) {
                            accuracyCircle = L.circle([userLat, userLng], {
                                radius: Math.min(accuracy, 2000),
                                color: '#2563eb',
                                weight: 1,
                                fillColor: '#3b82f6',
                                fillOpacity: 0.12,
                            }).addTo(map);
                        }

                        const userIcon = L.divIcon({
                            className: 'tripin-user-location-marker',
                            html: '<div class="tripin-user-dot"></div>',
                            iconSize: [16, 16],
                            iconAnchor: [8, 8],
                            popupAnchor: [0, -10],
                        });

                        let distanceHtml = '';
                        let distanceKm = null;
                        let gmapsHtml = '';

                        if (hasValidCoords(targetPoint)) {
                            distanceKm = haversineDistanceKm(
                                userLat,
                                userLng,
                                Number(targetPoint.latitude),
                                Number(targetPoint.longitude)
                            );
                            const minutes = estimateTravelMinutes(distanceKm);
                            distanceHtml =
                                `<div style="margin-top:5px;padding-top:5px;border-top:1px solid #e2e8f0;font-size:11px;font-weight:700;color:#059669;">` +
                                    `Jarak ke ${escapeHtml(targetPoint.name)}: ${escapeHtml(distanceKm)} km (~${escapeHtml(minutes)} menit)` +
                                `</div>`;

                            const gmapsUrl = buildGoogleMapsDirectionsUrl({
                                origin: { latitude: userLat, longitude: userLng },
                                destination: targetPoint,
                            });
                            if (gmapsUrl) {
                                gmapsHtml =
                                    `<a href="${escapeHtml(gmapsUrl)}" target="_blank" rel="noopener noreferrer" ` +
                                    `style="display:inline-block;margin-top:5px;font-size:11px;font-weight:700;color:#2563eb;text-decoration:none;">` +
                                        `↗ Arah via Google Maps` +
                                    `</a>`;
                            }
                        }

                        const accuracyNote = accuracy > 500
                            ? ' (perkiraan jaringan/IP)'
                            : '';

                        userMarker = L.marker([userLat, userLng], { icon: userIcon }).addTo(map);
                        userMarker.bindPopup(
                            `<div style="min-width:185px;">` +
                                `<strong style="color:#1d4ed8;">📍 Lokasi Anda Saat Ini</strong><br>` +
                                `<span style="font-size:11px;color:#64748b;">${userLat.toFixed(5)}, ${userLng.toFixed(5)}</span>` +
                                (accuracy > 0 ? `<br><span style="font-size:10px;color:#94a3b8;">Akurasi GPS: ±${escapeHtml(accuracy)} m${accuracyNote}</span>` : '') +
                                distanceHtml +
                                gmapsHtml +
                            `</div>`
                        ).openPopup();

                        if (targetPoint && distanceKm !== null && distanceKm <= 250) {
                            const bounds = L.latLngBounds([
                                [userLat, userLng],
                                [Number(targetPoint.latitude), Number(targetPoint.longitude)],
                            ]);
                            map.fitBounds(bounds.pad(0.25), { maxZoom: 14 });
                        } else {
                            map.setView([userLat, userLng], 14, { animate: true });
                        }
                    },
                    (error) => {
                        button.classList.remove('is-locating');
                        button.disabled = false;

                        let reason = 'Gagal mendeteksi lokasi Anda saat ini.';
                        if (error.code === error.PERMISSION_DENIED) {
                            reason = 'Izin akses lokasi ditolak. Aktifkan izin lokasi pada browser untuk melihat posisi Anda.';
                        } else if (error.code === error.POSITION_UNAVAILABLE) {
                            reason = 'Informasi lokasi/GPS sementara tidak tersedia.';
                        } else if (error.code === error.TIMEOUT) {
                            reason = 'Waktu deteksi lokasi habis. Silakan coba klik tombol Lokasi Saya lagi.';
                        }

                        showGeoNotice(reason);
                    },
                    {
                        enableHighAccuracy: true,
                        timeout: 10000,
                        maximumAge: 60000,
                    }
                );
            });

            return container;
        },
    });

    new LocateControl().addTo(map);
}

function attachResetZoomControl(map, onReset) {
    const L = window.L;

    const ResetControl = L.Control.extend({
        options: {
            position: 'topleft',
        },
        onAdd() {
            const container = L.DomUtil.create('div', 'leaflet-bar leaflet-control');
            const button = L.DomUtil.create('button', 'tripin-locate-btn', container);
            button.type = 'button';
            button.title = 'Reset zoom untuk melihat seluruh area';
            button.setAttribute('aria-label', 'Reset zoom peta');
            button.innerHTML = `
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 12a9 9 0 1 0 3-6.7L3 8"></path>
                    <path d="M3 3v5h5"></path>
                </svg>
            `;

            L.DomEvent.disableClickPropagation(container);
            L.DomEvent.on(button, 'click', (event) => {
                L.DomEvent.preventDefault(event);
                if (typeof onReset === 'function') {
                    onReset();
                }
            });

            return container;
        },
    });

    new ResetControl().addTo(map);
}

function showMapFallback(mapEl, fallbackEl) {
    if (mapEl) {
        mapEl.classList.add("hidden");
    }
    if (fallbackEl) {
        fallbackEl.classList.remove("hidden");
    }
}

export function initDestinationDetailMap({
    mapId = "map",
    fallbackId = "map-fallback",
    warningId = "map-tile-warning",
    origin,
    nearbyRadiusKm = 15,
    nearbyPlaces = [],
    basemaps = null,
    defaultBasemap = "osm",
}) {
    const mapEl = document.getElementById(mapId);
    const fallbackEl = document.getElementById(fallbackId);
    const warningEl = document.getElementById(warningId);

    if (!mapEl || !origin) {
        return null;
    }

    if (typeof window.L === "undefined") {
        showMapFallback(mapEl, fallbackEl);
        return null;
    }

    try {
        const L = window.L;
        const map = L.map(mapId).setView(
            [origin.latitude, origin.longitude],
            12,
        );

        attachBasemapSwitcher(map, basemaps, defaultBasemap, warningEl);
        attachGeolocationControl(map, { targetPoint: origin, mapEl });

        const radarCircle = L.circle([origin.latitude, origin.longitude], {
            radius: Number(nearbyRadiusKm) * 1000,
            color: "#059669",
            weight: 1.5,
            dashArray: "6, 6",
            fillColor: "#10b981",
            fillOpacity: 0.08,
        }).addTo(map);

        const originMarker = L.marker([
            origin.latitude,
            origin.longitude,
        ]).addTo(map);
        const originGmapsUrl = buildGoogleMapsDirectionsUrl({
            destination: origin,
        });
        originMarker
            .bindPopup(
                `<strong>${escapeHtml(origin.name)}</strong><br>` +
                    `${escapeHtml(origin.location_name)}<br>` +
                    `<span style="color:#059669;font-size:11px;font-weight:600;">Lokasi utama • Radar ${escapeHtml(nearbyRadiusKm)} km</span>` +
                    (originGmapsUrl
                        ? `<br><a href="${escapeHtml(originGmapsUrl)}" target="_blank" rel="noopener noreferrer" style="display:inline-block;margin-top:5px;font-size:11px;font-weight:700;color:#2563eb;text-decoration:none;">↗ Petunjuk Arah (Google Maps)</a>`
                        : ''),
            )
            .openPopup();

        const bounds = L.latLngBounds([[origin.latitude, origin.longitude]]);
        const nearbyMarkersBySlug = {};

        nearbyPlaces.forEach((place) => {
            const icon = L.divIcon({
                className: "nearby-radar-marker",
                html: '<div style="width:14px;height:14px;border-radius:9999px;background:#0d9488;border:2.5px solid #ffffff;box-shadow:0 1px 4px rgba(15,23,42,0.35);"></div>',
                iconSize: [14, 14],
                iconAnchor: [7, 7],
                popupAnchor: [0, -8],
            });

            const marker = L.marker([place.latitude, place.longitude], {
                icon,
            }).addTo(map);
            marker.bindPopup(
                `<div style="min-width:160px;">` +
                    `<strong>${escapeHtml(place.name)}</strong><br>` +
                    `<span style="color:#64748b;font-size:11px;">${escapeHtml(place.location_name)}</span><br>` +
                    `<div style="margin-top:4px;font-size:11px;font-weight:700;color:#059669;">` +
                    `${escapeHtml(place.distance_km)} km • ~${escapeHtml(place.travel_minutes)} menit` +
                    `</div>` +
                    `<a href="${escapeHtml(place.url)}" style="display:inline-block;margin-top:5px;font-size:11px;font-weight:700;color:#0284c7;text-decoration:none;">Lihat detail →</a>` +
                    `</div>`,
            );

            nearbyMarkersBySlug[place.slug] = marker;
            bounds.extend([place.latitude, place.longitude]);
        });

        const resetView = () => {
            if (nearbyPlaces.length > 0) {
                map.fitBounds(bounds.pad(0.25), { maxZoom: 13 });
            } else {
                map.fitBounds(radarCircle.getBounds(), { maxZoom: 12 });
            }
        };

        resetView();
        attachResetZoomControl(map, resetView);

        setTimeout(() => map.invalidateSize(), 300);

        return {
            map,
            focusNearby(slug) {
                const marker = nearbyMarkersBySlug[slug];
                mapEl.scrollIntoView({ behavior: "smooth", block: "center" });
                if (marker) {
                    map.setView(
                        marker.getLatLng(),
                        Math.max(map.getZoom(), 13),
                        { animate: true },
                    );
                    marker.openPopup();
                }
            },
        };
    } catch (error) {
        console.error("Error initializing destination detail map:", error);
        showMapFallback(mapEl, fallbackEl);
        return null;
    }
}

export function initItineraryRouteMap({
    mapId = "itinerary-map",
    fallbackId = "itinerary-map-fallback",
    warningId = "itinerary-map-tile-warning",
    dayRoutes = [],
    onDayChange,
    basemaps = null,
    defaultBasemap = "osm",
}) {
    const mapEl = document.getElementById(mapId);
    const fallbackEl = document.getElementById(fallbackId);
    const warningEl = document.getElementById(warningId);

    if (!mapEl) {
        return null;
    }

    const validDays = Array.isArray(dayRoutes)
        ? dayRoutes.filter(
              (day) => Array.isArray(day.stops) && day.stops.length > 0,
          )
        : [];

    if (!validDays.length || typeof window.L === "undefined") {
        showMapFallback(mapEl, fallbackEl);
        return null;
    }

    try {
        const L = window.L;
        const firstStop = validDays[0].stops[0];
        const map = L.map(mapId, { scrollWheelZoom: false }).setView(
            [firstStop.latitude, firstStop.longitude],
            11,
        );

        attachBasemapSwitcher(map, basemaps, defaultBasemap, warningEl);
        attachGeolocationControl(map, { targetPoint: firstStop, mapEl });

        const dayGroups = {};
        const markersByItemId = {};
        const stopDayByItemId = {};
        const allBounds = L.latLngBounds([]);

        validDays.forEach((day) => {
            const color = day.color || getDayColor(day.day_number);
            const group = L.featureGroup();
            const coords = [];

            day.stops.forEach((stop) => {
                const latLng = [stop.latitude, stop.longitude];
                coords.push(latLng);
                allBounds.extend(latLng);

                const markerIcon = L.divIcon({
                    className: "tripin-numbered-marker",
                    html: `<div style="width:30px;height:30px;border-radius:9999px;background:${escapeHtml(color)};color:#ffffff;font-weight:800;font-size:12px;display:flex;align-items:center;justify-content:center;border:2.5px solid #ffffff;box-shadow:0 3px 10px rgba(15,23,42,0.28);">${escapeHtml(stop.order_in_day)}</div>`,
                    iconSize: [30, 30],
                    iconAnchor: [15, 15],
                    popupAnchor: [0, -14],
                });

                const routeInfo =
                    stop.distance_from_prev_km !== null &&
                    stop.distance_from_prev_km !== undefined
                        ? `<div style="margin-top:4px;font-size:11px;font-weight:700;color:#4f46e5;">` +
                          `+${escapeHtml(stop.distance_from_prev_km)} km • ~${escapeHtml(stop.travel_minutes_from_prev)} menit dari titik sebelumnya` +
                          `</div>`
                        : `<div style="margin-top:4px;font-size:11px;font-weight:600;color:${escapeHtml(color)};">Titik awal Hari ${escapeHtml(day.day_number)}</div>`;

                const notesHtml = stop.notes
                    ? `<div style="margin-top:4px;font-size:11px;color:#334155;background:#f8fafc;padding:4px 6px;border-radius:6px;border:1px solid #e2e8f0;">📝 ${escapeHtml(stop.notes)}</div>`
                    : "";

                const stopGmapsUrl = buildGoogleMapsDirectionsUrl({
                    destination: stop,
                });

                const marker = L.marker(latLng, {
                    icon: markerIcon,
                    title: `Hari ${day.day_number} · ${stop.name}`,
                }).addTo(group);
                marker.bindPopup(
                    `<div style="overflow-wrap:anywhere;">` +
                        `<span style="display:inline-block;padding:2px 7px;border-radius:9999px;font-size:10px;font-weight:700;color:#fff;background:${escapeHtml(color)};margin-bottom:4px;">` +
                        `Hari ${escapeHtml(day.day_number)} • Tujuan ${escapeHtml(stop.order_in_day)}` +
                        `</span><br>` +
                        `<strong>${escapeHtml(stop.name)}</strong><br>` +
                        `<span style="color:#64748b;font-size:11px;">${escapeHtml(stop.location_name)}</span>` +
                        routeInfo +
                        notesHtml +
                        `<div style="margin-top:6px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">` +
                        `<a href="${escapeHtml(stop.url)}" target="_blank" rel="noopener noreferrer" style="font-size:11px;font-weight:700;color:#0284c7;text-decoration:none;">Detail →</a>` +
                        (stopGmapsUrl
                            ? `<a href="${escapeHtml(stopGmapsUrl)}" target="_blank" rel="noopener noreferrer" style="font-size:11px;font-weight:700;color:#2563eb;text-decoration:none;">↗ Google Maps</a>`
                            : '') +
                        `</div>` +
                        `</div>`,
                    { maxWidth: 225, maxHeight: 155 },
                );

                markersByItemId[stop.item_id] = marker;
                stopDayByItemId[stop.item_id] = String(day.day_number);
            });

            if (coords.length >= 2) {
                const polyline = L.polyline(coords, {
                    color,
                    weight: 4,
                    opacity: 0.85,
                    dashArray: "8, 6",
                    lineJoin: "round",
                    lineCap: "round",
                }).addTo(group);

                const dayGmapsUrl =
                    day.google_maps_url ||
                    buildGoogleMapsDirectionsUrl({
                        origin: day.stops[0],
                        destination: day.stops[day.stops.length - 1],
                        waypoints: day.stops.slice(1, -1),
                    });

                polyline.bindPopup(
                    `<div style="min-width:170px;">` +
                        `<strong>Rute Hari ke-${escapeHtml(day.day_number)}</strong><br>` +
                        `<span style="font-size:11px;color:#475569;">${escapeHtml(day.stops.length)} titik singgah</span><br>` +
                        `<span style="font-size:11px;font-weight:700;color:${escapeHtml(color)};">` +
                        `${escapeHtml(day.total_distance)} km • ~${escapeHtml(day.total_travel_minutes)} menit` +
                        `</span>` +
                        (dayGmapsUrl
                            ? `<br><a href="${escapeHtml(dayGmapsUrl)}" target="_blank" rel="noopener noreferrer" style="display:inline-block;margin-top:5px;font-size:11px;font-weight:700;color:#2563eb;text-decoration:none;">↗ Buka Rute di Google Maps</a>`
                            : '') +
                        `</div>`,
                );
            }

            group.addTo(map);
            dayGroups[String(day.day_number)] = group;
        });

        let activeDayFilter = "all";

        const fitGroupBounds = (bounds) => {
            if (bounds && bounds.isValid()) {
                map.fitBounds(bounds.pad(0.2), { maxZoom: 14 });
            }
        };

        fitGroupBounds(allBounds);

        const filterDay = (selectedDay) => {
            activeDayFilter = String(selectedDay);
            const key = activeDayFilter;
            const targetBounds = L.latLngBounds([]);

            Object.entries(dayGroups).forEach(([dayKey, group]) => {
                if (key === "all" || key === dayKey) {
                    if (!map.hasLayer(group)) {
                        group.addTo(map);
                    }
                    const groupBounds = group.getBounds();
                    if (groupBounds.isValid()) {
                        targetBounds.extend(groupBounds);
                    }
                } else if (map.hasLayer(group)) {
                    map.removeLayer(group);
                }
            });

            onDayChange?.(key);
            fitGroupBounds(targetBounds);
        };

        attachResetZoomControl(map, () => filterDay(activeDayFilter));

        const focusStop = (itemId) => {
            const marker = markersByItemId[itemId];
            if (!marker) {
                return;
            }

            if (!map.hasLayer(marker)) {
                filterDay(stopDayByItemId[itemId]);
            }

            if (!window.matchMedia("(min-width: 64rem)").matches) {
                mapEl.scrollIntoView({ behavior: "smooth", block: "center" });
            }
            map.setView(marker.getLatLng(), Math.max(map.getZoom(), 13), { animate: false });
            marker.openPopup();
        };

        setTimeout(() => map.invalidateSize(), 300);

        return {
            map,
            filterDay,
            focusStop,
        };
    } catch (error) {
        console.error("Error initializing itinerary route map:", error);
        showMapFallback(mapEl, fallbackEl);
        return null;
    }
}

export function initFavoritesMap({ mapEl, basemaps, defaultBasemap }) {
    const L = window.L;
    const fallback = document.getElementById("favorites-map-fallback");
    const pins = document.querySelectorAll("[data-favorite-pin]");
    if (!L || !pins.length) {
        showMapFallback(mapEl, fallback);
        return null;
    }

    const map = L.map(mapEl, { scrollWheelZoom: false });
    attachBasemapSwitcher(map, basemaps, defaultBasemap, document.getElementById("favorites-map-warning"));
    const markers = L.featureGroup().addTo(map);
    const icon = L.divIcon({
        className: "tripin-favorite-marker",
        html: '<div class="grid size-8 place-items-center rounded-full bg-rose-500 text-white border-2 border-white shadow-md"><svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true"><path d="M12 21 3.5 12.5a5.7 5.7 0 0 1 8.5-7.6 5.7 5.7 0 0 1 8.5 7.6Z"/></svg></div>',
        iconSize: [32, 32],
        iconAnchor: [16, 16],
        popupAnchor: [0, -14],
    });

    const fitFavorites = () => {
        const bounds = markers.getBounds();
        if (bounds.isValid()) {
            map.fitBounds(bounds, { padding: [48, 48], maxZoom: 13 });
        } else {
            showMapFallback(mapEl, fallback);
        }
    };

    pins.forEach(button => {
        const card = button.closest("article");
        const link = card.querySelector("h3 a");
        const point = [Number(button.dataset.latitude), Number(button.dataset.longitude)];
        const marker = L.marker(point, { icon, title: link.textContent }).addTo(markers);
        marker.bindPopup(
            `<strong>${escapeHtml(link.textContent)}</strong><br>` +
            `<a href="${escapeHtml(link.href)}">Buka Detail →</a>`,
            { maxWidth: 200 },
        );
        button.disabled = false;
        button.addEventListener("click", () => {
            map.setView(point, 13, { animate: false });
            marker.openPopup();
        });
        card.addEventListener("favorite-removed", () => {
            markers.removeLayer(marker);
            fitFavorites();
        });
    });

    attachResetZoomControl(map, fitFavorites);
    fitFavorites();
    return map;
}

export const TripinMap = {
    escapeHtml,
    getDayColor,
    haversineDistanceKm,
    buildGoogleMapsDirectionsUrl,
    initDestinationDetailMap,
    initItineraryRouteMap,
    initFavoritesMap,
};
