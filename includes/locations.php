<?php
/**
 * Popular places passengers can book between, grouped by state, and the fare formula.
 *
 * Passengers normally pick any point in Malaysia on the map (assets/js/map-picker.js); this list
 * gives quick suggestions in the map search, and is the whole choice when the map can't load.
 * Which state a point is in comes from includes/states.php. A driver gets requests that start in
 * their state (or their area, e.g. the Klang Valley). The fare formula matches database/seed.sql.
 */

require_once __DIR__ . '/states.php';

/** state => [place name => [lat, lng]] */
const LOCATIONS = [
    'kuala_lumpur' => [
        'Bangsar South'            => [3.1106, 101.6656],
        'Bukit Bintang'            => [3.1466, 101.7108],
        'Cheras Leisure Mall'      => [3.0889, 101.7425],
        'Damansara Heights'        => [3.1520, 101.6599],
        'Kepong Metropolitan Park' => [3.2139, 101.6347],
        'KL Sentral'               => [3.1340, 101.6865],
        'KLCC, Kuala Lumpur'       => [3.1579, 101.7116],
        'Mid Valley Megamall'      => [3.1176, 101.6774],
        'Pavilion KL'              => [3.1490, 101.7134],
        'TAR UMT, Setapak'         => [3.2160, 101.7266],
        'Wangsa Maju LRT'          => [3.2056, 101.7319],
    ],
    'selangor' => [
        '1 Utama, Petaling Jaya'   => [3.1503, 101.6157],
        'i-City, Shah Alam'        => [3.0650, 101.4850],
        'KLIA Terminal 1'          => [2.7456, 101.7072],
        'Setia Alam'               => [3.1046, 101.4553],
        'Subang Jaya SS15'         => [3.0770, 101.5887],
        'Sunway Pyramid'           => [3.0731, 101.6070],
    ],
    'putrajaya' => [
        'IOI City Mall, Putrajaya' => [2.9701, 101.7135],
        'Putra Mosque, Putrajaya'  => [2.9360, 101.6890],
    ],
    'pulau_pinang' => [
        'Gurney Plaza, George Town'      => [5.4373, 100.3097],
        'Komtar, George Town'            => [5.4145, 100.3292],
        'Penang International Airport'   => [5.2971, 100.2769],
        'Penang Sentral, Butterworth'    => [5.3946, 100.3655],
    ],
    'johor' => [
        'JB Sentral'                     => [1.4628, 103.7645],
        'Legoland Malaysia'              => [1.4268, 103.6283],
        'Mid Valley Southkey, JB'        => [1.5010, 103.7770],
        'Senai International Airport'    => [1.6413, 103.6699],
    ],
    'perak' => [
        'Aeon Mall Kinta City, Ipoh'     => [4.6141, 101.1160],
        'Ipoh Railway Station'           => [4.5973, 101.0743],
        'Taiping Lake Gardens'           => [4.8520, 100.7480],
    ],
    'melaka' => [
        'Jonker Street, Melaka'          => [2.1955, 102.2470],
        'Melaka Sentral'                 => [2.2163, 102.2480],
    ],
    'negeri_sembilan' => [
        'Port Dickson Waterfront'        => [2.5228, 101.7958],
        'Terminal One, Seremban'         => [2.7250, 101.9400],
    ],
    'pahang' => [
        'East Coast Mall, Kuantan'       => [3.8180, 103.3270],
        'Genting Highlands'              => [3.4236, 101.7932],
        'Tanah Rata, Cameron Highlands'  => [4.4700, 101.3770],
    ],
    'terengganu' => [
        'Drawbridge, Kuala Terengganu'   => [5.3360, 103.1440],
        'Sultan Mahmud Airport'          => [5.3826, 103.1030],
    ],
    'kelantan' => [
        'Siti Khadijah Market, Kota Bharu' => [6.1300, 102.2390],
        'Sultan Ismail Petra Airport'    => [6.1668, 102.2930],
    ],
    'kedah' => [
        'Alor Setar Tower'               => [6.1220, 100.3680],
        'Central Square, Sungai Petani'  => [5.6440, 100.4880],
        'Langkawi International Airport' => [6.3297, 99.7287],
        'Pantai Cenang, Langkawi'        => [6.2925, 99.7280],
    ],
    'perlis' => [
        'Kangar Town'                    => [6.4414, 100.1986],
        'Padang Besar'                   => [6.6626, 100.3217],
    ],
    'sabah' => [
        '1Borneo Hypermall'                  => [6.0377, 116.1179],
        'Damai Plaza, Luyang'                => [5.9650, 116.0880],
        'Donggongon Town, Penampang'         => [5.9175, 116.1092],
        'Gaya Street, Kota Kinabalu'         => [5.9839, 116.0767],
        'Imago Shopping Mall, Kota Kinabalu' => [5.9700, 116.0667],
        'Inanam Town'                        => [6.0130, 116.1290],
        'Kota Kinabalu International Airport' => [5.9372, 116.0515],
        'Likas Bay'                          => [5.9980, 116.0960],
        'Lintas Square, Luyang'              => [5.9590, 116.0940],
        'Menggatal Town'                     => [6.0560, 116.1505],
        'Oceanus Waterfront Mall'            => [5.9800, 116.0720],
        'Putatan Town'                       => [5.8890, 116.0560],
        'Sandakan Waterfront'                => [5.8394, 118.1172],
        'Suria Sabah Shopping Mall'          => [5.9858, 116.0797],
        'Sutera Harbour'                     => [5.9674, 116.0581],
        'Tanjung Aru Beach'                  => [5.9497, 116.0430],
        'Universiti Malaysia Sabah (UMS)'    => [6.0339, 116.1219],
    ],
    'sarawak' => [
        'Bintang Megamall, Miri'         => [4.3920, 113.9890],
        'Kuching International Airport'  => [1.4847, 110.3470],
        'Kuching Waterfront'             => [1.5580, 110.3470],
        'Vivacity Megamall, Kuching'     => [1.5330, 110.3570],
    ],
    'labuan' => [
        'Labuan Airport'                 => [5.3006, 115.2500],
        'Labuan Ferry Terminal'          => [5.2800, 115.2420],
    ],
];

/** Pricing per service type (RM). Same numbers as the demo data. */
const FARES = [
    'car'     => ['base' => 4.00, 'per_km' => 1.20, 'label' => 'Crab Car',     'seats' => '4 seats',          'desc' => 'Affordable everyday rides'],
    'premium' => ['base' => 7.00, 'per_km' => 2.10, 'label' => 'Crab Premium', 'seats' => '4 seats',          'desc' => 'Newer, more spacious cars'],
    'bike'    => ['base' => 2.50, 'per_km' => 0.80, 'label' => 'Crab Bike',    'seats' => '1 rider + helmet', 'desc' => 'Beat the traffic'],
];

/** Straight-line distance in km (same flat-earth estimate as trip_distance_km, without the road factor). */
function straight_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    return sqrt((($lat1 - $lat2) * 111) ** 2 + (($lng1 - $lng2) * 111) ** 2);
}

/** Tidy an address typed or looked up on the map: one line, max 255 characters. */
function clean_address(string $raw): string
{
    return mb_substr(trim(preg_replace('/\s+/', ' ', $raw)), 0, 255);
}

/** [state, lat, lng] for a place name, or null if it isn't on the list. */
function find_location(string $name): ?array
{
    foreach (LOCATIONS as $state => $places) {
        if (isset($places[$name])) return [$state, $places[$name][0], $places[$name][1]];
    }
    return null;
}

/** Road distance estimate: straight line × 1.3, at least 1.5 km. */
function trip_distance_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    return max(1.5, round(sqrt((($lat1 - $lat2) * 111) ** 2 + (($lng1 - $lng2) * 111) ** 2) * 1.3, 2));
}

/** Fare breakdown for a service type and distance. */
function trip_fare(string $type, float $km): array
{
    $f = FARES[$type];
    $distanceCharge = round($km * $f['per_km'], 2);
    return ['base' => $f['base'], 'per_km' => $f['per_km'], 'distance' => $distanceCharge, 'total' => round($f['base'] + $distanceCharge, 2)];
}

/**
 * Rough trip time in minutes. Short trips crawl through town (~24 km/h); the longer the trip, the more of
 * it is on main roads (~50 km/h) and highways (~90 km/h). Same formula as tripMinutes() in assets/js/booking.js.
 */
function trip_minutes(float $km): int
{
    $city = min($km, 10);
    $main = max(0, min($km, 30) - 10);
    $highway = max(0, $km - 30);
    return (int)round(5 + $city * 2.5 + $main * 1.2 + $highway * 0.65);
}

/** Trip time for display: "18 min", "3 h 2 min". */
function trip_time(float $km): string
{
    $m = trip_minutes($km);
    if ($m < 60) return $m . ' min';
    return intdiv($m, 60) . ' h' . ($m % 60 ? ' ' . ($m % 60) . ' min' : '');
}
