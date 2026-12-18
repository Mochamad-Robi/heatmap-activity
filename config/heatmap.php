<?php

return [
    // Batas ukuran file impor KML/XML dalam kilobyte (15 MB).
    'kml_max_kb' => (int) env('HEATMAP_KML_MAX_KB', 15360),

    // Batas kompleksitas agar file berlebih ditolak dengan pesan jelas.
    'max_placemarks' => (int) env('HEATMAP_MAX_PLACEMARKS', 5000),
    'max_coordinates' => (int) env('HEATMAP_MAX_COORDINATES', 1000000),

    // Warna poligon bila kategori & warna KML tidak tersedia.
    'fallback_color' => '#FFFFFF',
];