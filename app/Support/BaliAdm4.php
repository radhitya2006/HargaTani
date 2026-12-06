<?php

namespace App\Support;

final class BaliAdm4
{
    /** @var array<string, array{adm4: string, area_label: string, lat: float, lng: float}> */
    public const BY_DISTRICT = [
        'Badung' => ['adm4' => '51.03.02.2001', 'area_label' => 'Mengwi, Badung', 'lat' => -8.5620, 'lng' => 115.1680],
        'Bangli' => ['adm4' => '51.06.01.2001', 'area_label' => 'Susut, Bangli', 'lat' => -8.4310, 'lng' => 115.3440],
        'Buleleng' => ['adm4' => '51.08.01.2001', 'area_label' => 'Gerokgak, Buleleng', 'lat' => -8.1940, 'lng' => 114.8050],
        'Denpasar' => ['adm4' => '51.71.01.1001', 'area_label' => 'Denpasar Selatan, Kota Denpasar', 'lat' => -8.6900, 'lng' => 115.2200],
        'Gianyar' => ['adm4' => '51.04.01.2001', 'area_label' => 'Sukawati, Gianyar', 'lat' => -8.5840, 'lng' => 115.2840],
        'Jembrana' => ['adm4' => '51.01.01.1006', 'area_label' => 'Negara, Jembrana', 'lat' => -8.3590, 'lng' => 114.6290],
        'Karangasem' => ['adm4' => '51.07.01.2001', 'area_label' => 'Rendang, Karangasem', 'lat' => -8.4250, 'lng' => 115.4320],
        'Klungkung' => ['adm4' => '51.05.01.2001', 'area_label' => 'Klungkung, Bali', 'lat' => -8.5350, 'lng' => 115.4020],
        'Tabanan' => ['adm4' => '51.02.05.2001', 'area_label' => 'Tabanan, Tabanan', 'lat' => -8.5410, 'lng' => 115.1250],
    ];

    public static function adm4ForDistrict(string $district): string
    {
        return self::BY_DISTRICT[$district]['adm4'] ?? self::BY_DISTRICT['Tabanan']['adm4'];
    }

    /** @return array{lat: float, lng: float} */
    public static function centerForDistrict(string $district): array
    {
        $entry = self::BY_DISTRICT[$district] ?? self::BY_DISTRICT['Tabanan'];

        return ['lat' => $entry['lat'], 'lng' => $entry['lng']];
    }
}
