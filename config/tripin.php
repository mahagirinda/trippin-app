<?php

$osmTileUrl = env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png');
$osmAttribution = env('MAP_ATTRIBUTION', '© OpenStreetMap contributors');
$cartoApiKey = trim((string) env('CARTO_API_KEY', ''));
$hasCartoApiKey = $cartoApiKey !== '';

$appendCartoKey = static function (string $url, string $apiKey): string {
    if ($apiKey === '' || str_contains($url, 'key=')) {
        return $url;
    }

    $separator = str_contains($url, '?') ? '&' : '?';

    return $url.$separator.'key='.urlencode($apiKey);
};

$cartoLightUrl = $hasCartoApiKey
    ? $appendCartoKey(env('MAP_TILE_CARTO_LIGHT_URL', 'https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png'), $cartoApiKey)
    : $osmTileUrl;

$cartoDarkUrl = $hasCartoApiKey
    ? $appendCartoKey(env('MAP_TILE_CARTO_DARK_URL', 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png'), $cartoApiKey)
    : $osmTileUrl;

return [
    'weather_base_url' => env('WEATHER_BASE_URL', 'https://api.open-meteo.com/v1/forecast'),
    'map_tile_url' => $osmTileUrl,
    'map_attribution' => $osmAttribution,
    'carto_api_key' => $hasCartoApiKey ? $cartoApiKey : null,

    'nearby_radius_km' => (float) env('TRIPIN_NEARBY_RADIUS_KM', 15),
    'forecast_days' => (int) env('TRIPIN_FORECAST_DAYS', 7),

    'default_basemap' => env('MAP_DEFAULT_BASEMAP', 'osm'),
    'basemaps' => [
        'osm' => [
            'label' => 'OpenStreetMap',
            'url' => $osmTileUrl,
            'attribution' => $osmAttribution,
            'max_zoom' => 19,
        ],
        'opentopomap' => [
            'label' => 'OpenTopoMap',
            'url' => env('MAP_TILE_OPENTOPOMAP_URL', 'https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png'),
            'attribution' => env('MAP_TILE_OPENTOPOMAP_ATTRIBUTION', 'Map data: © OpenStreetMap contributors, SRTM | Map style: © OpenTopoMap (CC-BY-SA)'),
            'max_zoom' => 17,
            'subdomains' => 'abc',
        ],
        'carto_light' => $hasCartoApiKey ? [
            'label' => 'CartoDB Light',
            'url' => $cartoLightUrl,
            'attribution' => env('MAP_TILE_CARTO_ATTRIBUTION', '© OpenStreetMap contributors © CARTO'),
            'max_zoom' => 20,
            'subdomains' => 'abcd',
        ] : [
            'label' => 'CartoDB Light (OSM)',
            'url' => $osmTileUrl,
            'attribution' => $osmAttribution,
            'max_zoom' => 19,
            'class_name' => 'tripin-tiles-light',
        ],
        'carto_dark' => $hasCartoApiKey ? [
            'label' => 'CartoDB Dark',
            'url' => $cartoDarkUrl,
            'attribution' => env('MAP_TILE_CARTO_ATTRIBUTION', '© OpenStreetMap contributors © CARTO'),
            'max_zoom' => 20,
            'subdomains' => 'abcd',
        ] : [
            'label' => 'CartoDB Dark (OSM)',
            'url' => $osmTileUrl,
            'attribution' => $osmAttribution,
            'max_zoom' => 19,
            'class_name' => 'tripin-tiles-dark',
        ],
    ],
];
