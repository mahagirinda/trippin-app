<?php

return [
    'weather_base_url' => env('WEATHER_BASE_URL', 'https://api.open-meteo.com/v1/forecast'),
    'map_tile_url' => env('MAP_TILE_URL', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'),
    'map_attribution' => env('MAP_ATTRIBUTION', '© OpenStreetMap contributors'),
];
