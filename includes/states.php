<?php
/**
 * Malaysia's 13 states and 3 federal territories: where Crab operates.
 *
 *  - Passengers and drivers choose their state when they register (passengers.state, drivers.state).
 *  - A driver gets ride requests that start in their state (see driver_service_states()); KL, Selangor
 *    and Putrajaya work as one area (the Klang Valley), as they do in real life.
 *  - The state of a map point is worked out from STATE_TOWNS: the point belongs to the state of the
 *    nearest town. Towns just across the border (Singapore, Thailand, Brunei, Indonesia) are in the
 *    list with state null, so points there are "outside Malaysia". assets/js/map-picker.js uses the
 *    same list and rules, so the map and the server always agree.
 */

/** key => label, short label, map centre (the capital) and zoom, land (for trips: you can't drive across the sea) */
const STATES = [
    'johor'           => ['label' => 'Johor',           'short' => 'Johor',      'lat' => 1.4927, 'lng' => 103.7414, 'zoom' => 12, 'land' => 'peninsular'],
    'kedah'           => ['label' => 'Kedah',           'short' => 'Kedah',      'lat' => 6.1248, 'lng' => 100.3678, 'zoom' => 13, 'land' => 'peninsular'],
    'kelantan'        => ['label' => 'Kelantan',        'short' => 'Kelantan',   'lat' => 6.1254, 'lng' => 102.2381, 'zoom' => 13, 'land' => 'peninsular'],
    'kuala_lumpur'    => ['label' => 'Kuala Lumpur',    'short' => 'KL',         'lat' => 3.1478, 'lng' => 101.6953, 'zoom' => 13, 'land' => 'peninsular'],
    'labuan'          => ['label' => 'Labuan',          'short' => 'Labuan',     'lat' => 5.2831, 'lng' => 115.2308, 'zoom' => 13, 'land' => 'labuan'],
    'melaka'          => ['label' => 'Melaka',          'short' => 'Melaka',     'lat' => 2.1896, 'lng' => 102.2501, 'zoom' => 13, 'land' => 'peninsular'],
    'negeri_sembilan' => ['label' => 'Negeri Sembilan', 'short' => 'N. Sembilan','lat' => 2.7297, 'lng' => 101.9381, 'zoom' => 13, 'land' => 'peninsular'],
    'pahang'          => ['label' => 'Pahang',          'short' => 'Pahang',     'lat' => 3.8077, 'lng' => 103.3260, 'zoom' => 13, 'land' => 'peninsular'],
    'perak'           => ['label' => 'Perak',           'short' => 'Perak',      'lat' => 4.5975, 'lng' => 101.0901, 'zoom' => 13, 'land' => 'peninsular'],
    'perlis'          => ['label' => 'Perlis',          'short' => 'Perlis',     'lat' => 6.4414, 'lng' => 100.1986, 'zoom' => 13, 'land' => 'peninsular'],
    'pulau_pinang'    => ['label' => 'Pulau Pinang',    'short' => 'Penang',     'lat' => 5.4141, 'lng' => 100.3288, 'zoom' => 13, 'land' => 'peninsular'],
    'putrajaya'       => ['label' => 'Putrajaya',       'short' => 'Putrajaya',  'lat' => 2.9264, 'lng' => 101.6964, 'zoom' => 14, 'land' => 'peninsular'],
    'sabah'           => ['label' => 'Sabah',           'short' => 'Sabah',      'lat' => 5.9804, 'lng' => 116.0735, 'zoom' => 13, 'land' => 'borneo'],
    'sarawak'         => ['label' => 'Sarawak',         'short' => 'Sarawak',    'lat' => 1.5535, 'lng' => 110.3593, 'zoom' => 13, 'land' => 'borneo'],
    'selangor'        => ['label' => 'Selangor',        'short' => 'Selangor',   'lat' => 3.0733, 'lng' => 101.5185, 'zoom' => 12, 'land' => 'peninsular'],
    'terengganu'      => ['label' => 'Terengganu',      'short' => 'Terengganu', 'lat' => 5.3302, 'lng' => 103.1408, 'zoom' => 13, 'land' => 'peninsular'],
];

/** States that share drivers: a driver in any of them gets requests from all of them. */
const STATE_AREAS = [
    'klang_valley' => ['label' => 'Klang Valley', 'states' => ['kuala_lumpur', 'selangor', 'putrajaya']],
];

/** A point further than this from every town in STATE_TOWNS is treated as outside the service area (sea, deep jungle). */
const STATE_MAX_TOWN_KM = 50;

/** Longest trip Crab takes (road estimate, km). */
const MAX_TRIP_KM = 400;

/**
 * Reference towns: [state key or null for another country, lat, lng, optional land override].
 * Islands without a bridge get their own "land", so trips can't cross the sea (Langkawi, Tioman …).
 */
const STATE_TOWNS = [
    // Perlis
    ['perlis', 6.4414, 100.1986], ['perlis', 6.4297, 100.2697], ['perlis', 6.6626, 100.3217], ['perlis', 6.3990, 100.1290],
    ['perlis', 6.5300, 100.2400],
    // Kedah
    ['kedah', 6.1248, 100.3678], ['kedah', 5.6470, 100.4877], ['kedah', 5.3649, 100.5617], ['kedah', 6.2683, 100.4219],
    ['kedah', 5.6766, 100.9170], ['kedah', 5.9970, 100.4770], ['kedah', 5.8000, 100.3770], ['kedah', 6.2560, 100.6090],
    ['kedah', 5.8167, 100.7333], ['kedah', 5.1330, 100.4900], ['kedah', 6.4300, 100.4300], ['kedah', 6.5100, 100.4200],
    ['kedah', 6.0500, 100.7500], ['kedah', 5.4500, 100.7000], ['kedah', 6.3255, 99.8432, 'langkawi'],
    ['kedah', 6.2925, 99.7280, 'langkawi'], ['kedah', 6.4300, 99.8100, 'langkawi'], ['kedah', 6.3700, 99.6700, 'langkawi'],
    // Pulau Pinang
    ['pulau_pinang', 5.4141, 100.3288], ['pulau_pinang', 5.2945, 100.2593], ['pulau_pinang', 5.3991, 100.3638],
    ['pulau_pinang', 5.3630, 100.4667], ['pulau_pinang', 5.3500, 100.2333], ['pulau_pinang', 5.1650, 100.4770],
    ['pulau_pinang', 5.5170, 100.4270], ['pulau_pinang', 5.4710, 100.2460], ['pulau_pinang', 5.4380, 100.3100],
    ['pulau_pinang', 5.3300, 100.3000], ['pulau_pinang', 5.4600, 100.3900], ['pulau_pinang', 5.2600, 100.4400],
    // Perak
    ['perak', 4.5975, 101.0901], ['perak', 4.8500, 100.7333], ['perak', 4.0259, 101.0213], ['perak', 4.2324, 100.6298],
    ['perak', 4.3080, 101.1530], ['perak', 4.7731, 100.9367], ['perak', 5.1260, 100.4930], ['perak', 4.2167, 100.7000],
    ['perak', 4.1980, 101.2610], ['perak', 5.4280, 101.1280], ['perak', 3.8270, 101.4040], ['perak', 3.6850, 101.5180],
    ['perak', 5.0100, 100.5420], ['perak', 4.4690, 101.0410], ['perak', 5.1000, 100.9700], ['perak', 3.9870, 100.7840],
    ['perak', 3.8800, 100.9300], ['perak', 5.7050, 100.9990], ['perak', 4.2200, 100.5500], ['perak', 5.3000, 101.5000],
    ['perak', 4.9500, 101.2500], ['perak', 4.6500, 101.3500], ['perak', 3.9500, 101.2000], ['perak', 5.5500, 101.3500],
    // Kelantan
    ['kelantan', 6.1254, 102.2381], ['kelantan', 6.0490, 102.1390], ['kelantan', 5.8000, 102.1500], ['kelantan', 5.7667, 102.2167],
    ['kelantan', 5.5300, 102.2000], ['kelantan', 4.8823, 101.9644], ['kelantan', 5.8333, 102.4000], ['kelantan', 6.1980, 102.1710],
    ['kelantan', 5.7000, 101.8430], ['kelantan', 6.0670, 102.4000], ['kelantan', 6.0150, 101.9800], ['kelantan', 5.3780, 102.0150],
    ['kelantan', 4.6000, 101.4500], ['kelantan', 5.1000, 101.7000], ['kelantan', 5.2000, 102.4000], ['kelantan', 4.5000, 101.8500],
    // Terengganu
    ['terengganu', 5.3302, 103.1408], ['terengganu', 4.2330, 103.4170], ['terengganu', 4.7590, 103.4180], ['terengganu', 5.2060, 103.2050],
    ['terengganu', 5.7360, 102.4930], ['terengganu', 5.0700, 103.0100], ['terengganu', 5.5200, 102.7500], ['terengganu', 4.5140, 103.4440],
    ['terengganu', 4.6380, 103.4370], ['terengganu', 5.0300, 102.9000], ['terengganu', 5.0000, 102.7000], ['terengganu', 4.4000, 103.2000],
    ['terengganu', 5.7800, 103.0100, 'redang'], ['terengganu', 5.9000, 102.7500, 'perhentian'],
    // Pahang
    ['pahang', 3.8077, 103.3260], ['pahang', 3.4500, 102.4170], ['pahang', 3.5220, 101.9080], ['pahang', 3.7930, 101.8570],
    ['pahang', 3.9360, 102.3620], ['pahang', 4.1840, 102.0420], ['pahang', 3.4920, 103.3990], ['pahang', 4.4700, 101.3770],
    ['pahang', 3.4236, 101.7932], ['pahang', 2.8000, 103.4830], ['pahang', 3.5850, 102.7720], ['pahang', 3.0560, 103.0830],
    ['pahang', 3.2500, 102.5000], ['pahang', 3.4840, 102.3500], ['pahang', 3.7100, 103.1000], ['pahang', 4.1290, 103.3910],
    ['pahang', 3.7120, 101.7400], ['pahang', 3.9170, 103.0330], ['pahang', 4.6900, 102.0000], ['pahang', 3.4170, 102.0330],
    ['pahang', 4.3800, 102.4000], ['pahang', 3.4300, 102.9000], ['pahang', 4.0000, 102.7500], ['pahang', 2.6000, 103.0000],
    ['pahang', 4.4000, 101.8000], ['pahang', 3.1000, 102.8000], ['pahang', 2.8000, 104.1600, 'tioman'],
    // Selangor
    ['selangor', 3.0733, 101.5185], ['selangor', 3.1073, 101.6067], ['selangor', 3.0567, 101.5851], ['selangor', 3.0449, 101.4456],
    ['selangor', 2.9927, 101.7909], ['selangor', 3.1500, 101.7650], ['selangor', 3.3213, 101.5767], ['selangor', 3.2500, 101.6500],
    ['selangor', 3.0250, 101.6170], ['selangor', 2.7456, 101.7072], ['selangor', 2.9213, 101.6559], ['selangor', 2.8160, 101.5020],
    ['selangor', 3.3400, 101.2500], ['selangor', 3.6800, 100.9900], ['selangor', 3.5650, 101.6590], ['selangor', 2.9500, 101.8430],
    ['selangor', 3.0000, 101.3920], ['selangor', 3.4680, 101.6380], ['selangor', 3.1000, 101.8160], ['selangor', 3.4270, 101.1830],
    ['selangor', 3.1046, 101.4553], ['selangor', 2.8800, 101.5000], ['selangor', 3.2379, 101.6840], ['selangor', 3.2600, 101.7100],
    ['selangor', 3.2050, 101.5810], ['selangor', 3.1600, 101.5850], ['selangor', 3.0200, 101.7060], ['selangor', 2.9300, 101.7800],
    ['selangor', 2.8580, 101.6800], ['selangor', 3.5030, 101.1050], ['selangor', 3.3700, 101.6060], ['selangor', 3.1503, 101.6157],
    ['selangor', 3.0731, 101.6070], ['selangor', 3.0770, 101.5887], ['selangor', 3.1200, 101.6400], ['selangor', 3.1900, 101.6100],
    ['selangor', 3.0500, 101.7600], ['selangor', 3.1200, 101.7500],
    // Kuala Lumpur
    ['kuala_lumpur', 3.1579, 101.7116], ['kuala_lumpur', 3.1466, 101.7108], ['kuala_lumpur', 3.2100, 101.6350],
    ['kuala_lumpur', 3.1990, 101.7180], ['kuala_lumpur', 3.2056, 101.7319], ['kuala_lumpur', 3.0889, 101.7425],
    ['kuala_lumpur', 3.1300, 101.6700], ['kuala_lumpur', 3.1176, 101.6774], ['kuala_lumpur', 3.0580, 101.6920],
    ['kuala_lumpur', 3.0700, 101.6880], ['kuala_lumpur', 3.1850, 101.6950], ['kuala_lumpur', 3.1740, 101.7060],
    ['kuala_lumpur', 3.1870, 101.6640], ['kuala_lumpur', 3.1460, 101.6300], ['kuala_lumpur', 3.1340, 101.6865],
    ['kuala_lumpur', 3.0960, 101.7050], ['kuala_lumpur', 3.1840, 101.7420], ['kuala_lumpur', 3.0890, 101.6870],
    ['kuala_lumpur', 3.1520, 101.6599], ['kuala_lumpur', 3.0790, 101.7230], ['kuala_lumpur', 3.1106, 101.6656],
    ['kuala_lumpur', 3.2160, 101.7266], ['kuala_lumpur', 3.2300, 101.6600], ['kuala_lumpur', 3.0500, 101.7100],
    // Putrajaya
    ['putrajaya', 2.9264, 101.6964], ['putrajaya', 2.9430, 101.6940], ['putrajaya', 2.9701, 101.7135],
    ['putrajaya', 2.9000, 101.6700], ['putrajaya', 2.9550, 101.6800], ['putrajaya', 2.9100, 101.7100],
    // Negeri Sembilan
    ['negeri_sembilan', 2.7297, 101.9381], ['negeri_sembilan', 2.8150, 101.7980], ['negeri_sembilan', 2.5228, 101.7958],
    ['negeri_sembilan', 2.7390, 102.2490], ['negeri_sembilan', 2.4700, 102.2300], ['negeri_sembilan', 2.5900, 102.0920],
    ['negeri_sembilan', 2.8100, 102.4100], ['negeri_sembilan', 2.5800, 102.6100], ['negeri_sembilan', 2.9400, 102.0700],
    ['negeri_sembilan', 2.8200, 101.9000], ['negeri_sembilan', 2.6900, 101.9700], ['negeri_sembilan', 2.5700, 101.8200],
    ['negeri_sembilan', 2.9500, 102.3000], ['negeri_sembilan', 3.0500, 102.1500],
    // Melaka
    ['melaka', 2.1896, 102.2501], ['melaka', 2.3800, 102.2080], ['melaka', 2.3090, 102.4300], ['melaka', 2.3500, 102.1100],
    ['melaka', 2.1500, 102.4300], ['melaka', 2.2700, 102.2900], ['melaka', 2.2200, 102.2000], ['melaka', 2.3200, 102.2800],
    // Johor
    ['johor', 1.4927, 103.7414], ['johor', 1.4630, 103.7650], ['johor', 1.4720, 103.7850], ['johor', 1.4730, 103.7150],
    ['johor', 1.4250, 103.6300], ['johor', 1.5333, 103.6667], ['johor', 1.4700, 103.9000], ['johor', 1.6600, 103.6000],
    ['johor', 1.8500, 102.9333], ['johor', 2.0442, 102.5689], ['johor', 2.0300, 103.3180], ['johor', 2.5148, 102.8158],
    ['johor', 2.4312, 103.8405], ['johor', 1.7380, 103.8990], ['johor', 1.4860, 103.3890], ['johor', 2.2670, 102.5450],
    ['johor', 2.0130, 103.0650], ['johor', 2.3850, 103.0210], ['johor', 1.8270, 103.3000], ['johor', 1.3700, 104.1100],
    ['johor', 1.5300, 104.2600], ['johor', 1.9170, 103.1830], ['johor', 1.6330, 103.2670], ['johor', 2.6500, 103.6200],
    ['johor', 2.1800, 103.2000], ['johor', 2.2300, 103.5500], ['johor', 1.3250, 103.4430], ['johor', 1.4500, 103.5900],
    ['johor', 1.6000, 103.6500], ['johor', 1.6000, 103.8200], ['johor', 1.4950, 103.8150], ['johor', 1.4700, 103.8400],
    ['johor', 1.9300, 104.1000], ['johor', 2.2000, 103.9000], ['johor', 1.7500, 103.5500],
    // Sabah
    ['sabah', 5.9804, 116.0735], ['sabah', 5.8394, 118.1172], ['sabah', 4.2448, 117.8912], ['sabah', 5.0300, 118.3400],
    ['sabah', 5.3378, 116.1602], ['sabah', 4.4800, 118.6100], ['sabah', 6.8833, 116.8333], ['sabah', 5.3470, 115.7450],
    ['sabah', 5.9540, 116.6640], ['sabah', 6.3510, 116.4300], ['sabah', 5.7340, 115.9310], ['sabah', 5.1200, 115.9500],
    ['sabah', 4.6870, 118.2500], ['sabah', 6.4950, 116.7330], ['sabah', 5.0880, 115.5460], ['sabah', 5.6700, 116.3600],
    ['sabah', 5.5800, 117.8600], ['sabah', 5.6300, 117.1200], ['sabah', 6.7200, 117.0600], ['sabah', 5.5700, 115.6000],
    ['sabah', 5.0400, 116.4400], ['sabah', 5.2700, 117.0400], ['sabah', 5.8900, 117.5600], ['sabah', 5.1500, 116.3000],
    ['sabah', 4.4200, 117.4800], ['sabah', 4.4000, 115.7200], ['sabah', 6.0050, 116.5420], ['sabah', 6.1800, 116.2300],
    ['sabah', 5.9175, 116.1092], ['sabah', 5.8890, 116.0560], ['sabah', 6.0130, 116.1290], ['sabah', 6.0560, 116.1505],
    ['sabah', 4.9640, 117.8030], ['sabah', 4.7400, 116.9000], ['sabah', 4.2800, 117.6000], ['sabah', 4.7000, 117.4000],
    ['sabah', 5.3500, 118.0000], ['sabah', 4.9000, 116.0000], ['sabah', 6.0339, 116.1219],
    // Sarawak
    ['sarawak', 1.5535, 110.3593], ['sarawak', 4.3995, 113.9914], ['sarawak', 2.2870, 111.8305], ['sarawak', 3.1700, 113.0300],
    ['sarawak', 1.2370, 111.4620], ['sarawak', 2.0167, 112.9333], ['sarawak', 4.7500, 115.0000], ['sarawak', 2.1270, 111.5220],
    ['sarawak', 2.8980, 112.0910], ['sarawak', 4.8500, 115.4000], ['sarawak', 1.4100, 111.5300], ['sarawak', 1.1670, 110.5670],
    ['sarawak', 1.4160, 110.1520], ['sarawak', 1.6670, 109.8500], ['sarawak', 1.4600, 110.4900], ['sarawak', 2.7000, 113.7800],
    ['sarawak', 4.1800, 114.3200], ['sarawak', 3.7300, 115.4700], ['sarawak', 2.0000, 112.5500], ['sarawak', 2.1000, 112.1500],
    ['sarawak', 1.7400, 111.3400], ['sarawak', 1.0400, 111.8300], ['sarawak', 2.8800, 112.8500], ['sarawak', 2.5200, 111.4300],
    ['sarawak', 3.7700, 114.4100], ['sarawak', 3.8500, 113.7700], ['sarawak', 1.8000, 109.7800], ['sarawak', 1.5500, 110.6000],
    ['sarawak', 1.1000, 111.6500], ['sarawak', 1.5200, 110.9200], ['sarawak', 3.3000, 114.7800], ['sarawak', 2.7500, 114.0500],
    ['sarawak', 3.9700, 115.6200], ['sarawak', 3.2200, 115.3900], ['sarawak', 1.1300, 111.1000], ['sarawak', 2.9200, 112.5300],
    ['sarawak', 2.8000, 112.2500], ['sarawak', 4.4700, 114.0000], ['sarawak', 4.5600, 113.9900], ['sarawak', 1.0150, 110.3450],
    ['sarawak', 1.6800, 109.7000], ['sarawak', 3.5000, 113.5000], ['sarawak', 2.4000, 113.3000], ['sarawak', 1.9000, 111.9000],
    ['sarawak', 3.0000, 114.5000], ['sarawak', 2.5000, 112.9000], ['sarawak', 1.3000, 110.8000], ['sarawak', 2.2000, 113.8000],
    // Labuan
    ['labuan', 5.2831, 115.2308], ['labuan', 5.3006, 115.2500], ['labuan', 5.3300, 115.2000], ['labuan', 5.2500, 115.1700],

    // Across the border (not Malaysia)
    [null, 1.3521, 103.8198], [null, 1.2900, 103.8500], [null, 1.4360, 103.7860], [null, 1.3700, 103.9500], [null, 1.3400, 103.7000],
    [null, 1.4400, 103.8200], [null, 1.4000, 103.9000],                                                    // Singapore
    [null, 7.0086, 100.4747], [null, 6.6390, 100.4240], [null, 6.6238, 100.0674], [null, 5.7730, 101.0720],
    [null, 6.4255, 101.8253], [null, 6.0330, 101.9650], [null, 6.5410, 101.2800], [null, 6.8690, 101.2500],
    [null, 7.1890, 100.5950], [null, 6.2600, 102.0500], [null, 5.9000, 101.7500], [null, 6.6000, 99.6500],
    [null, 6.4900, 99.3000], [null, 6.2000, 101.3500], [null, 5.9500, 101.3000],                         // Thailand
    [null, 4.9031, 114.9398], [null, 4.5830, 114.2310], [null, 4.8030, 114.6500], [null, 4.7090, 115.0700],
    [null, 4.6060, 114.3240], [null, 5.0280, 115.0700], [null, 4.9400, 114.8300], [null, 4.6600, 114.4500],  // Brunei
    [null, 1.6650, 101.4470], [null, 1.4700, 102.1000], [null, 1.8600, 101.6000], [null, 3.5952, 98.6722],
    [null, 1.0000, 103.4300], [null, 1.0828, 104.0305], [null, 0.9186, 104.4554], [null, 1.1500, 104.5000],
    [null, 0.5071, 101.4478], [null, 2.1500, 100.8100], [null, 2.9700, 99.8000],                         // Sumatra & Riau islands
    [null, -0.0263, 109.3425], [null, 0.9060, 108.9850], [null, 1.3600, 109.3000], [null, 1.5500, 109.6000],
    [null, 0.9833, 110.3500], [null, 1.0700, 112.1000], [null, 0.8500, 112.9300], [null, 3.9000, 115.6900],
    [null, 4.1300, 117.6600], [null, 4.1000, 117.8500], [null, 3.3000, 117.6300], [null, 3.5800, 116.6300],
    [null, 1.8800, 114.9500], [null, 0.8000, 111.0000], [null, 2.8000, 115.5000], [null, 3.6000, 117.2000],  // Kalimantan
    [null, 5.0300, 119.7700], [null, 7.9800, 117.0600],                                                    // Philippines
];

/* ---------------------------------------------------------------------------
 * Helpers
 * ------------------------------------------------------------------------- */

/** Label for a state key, e.g. 'pulau_pinang' → 'Pulau Pinang'. */
function state_label(?string $state): string
{
    return STATES[$state]['label'] ?? '—';
}

/** key => label, for <select>s. */
function state_options(): array
{
    return array_map(fn($s) => $s['label'], STATES);
}

/** The states whose ride requests a driver in $state gets (their own, or their whole area, e.g. the Klang Valley). */
function driver_service_states(string $state): array
{
    foreach (STATE_AREAS as $area) {
        if (in_array($state, $area['states'], true)) return $area['states'];
    }
    return [$state];
}

/** Where a driver in $state takes requests, for display: "Selangor (Klang Valley: KL, Selangor & Putrajaya)". */
function driver_service_label(string $state): string
{
    foreach (STATE_AREAS as $area) {
        if (in_array($state, $area['states'], true)) {
            $names = array_map(fn($s) => STATES[$s]['short'], $area['states']);
            return $area['label'] . ' (' . implode(', ', array_slice($names, 0, -1)) . ' & ' . end($names) . ')';
        }
    }
    return state_label($state);
}

/** Straight-line km between two points (flat-earth estimate, fine for Malaysia). */
function geo_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $dy = ($lat1 - $lat2) * 111.0;
    $dx = ($lng1 - $lng2) * 111.0 * cos(deg2rad(($lat1 + $lat2) / 2));
    return sqrt($dx * $dx + $dy * $dy);
}

/** The nearest reference town: [state|null, land|null], or null if no town is within STATE_MAX_TOWN_KM. */
function nearest_state_town(float $lat, float $lng): ?array
{
    $best = null; $bestKm = STATE_MAX_TOWN_KM;
    foreach (STATE_TOWNS as $t) {
        $d = geo_km($lat, $lng, $t[1], $t[2]);
        if ($d < $bestKm) { $bestKm = $d; $best = $t; }
    }
    if (!$best) return null;
    return [$best[0], $best[0] ? ($best[3] ?? STATES[$best[0]]['land']) : null];
}

/** Which Malaysian state a map point is in, or null if it's outside Malaysia (or too remote). */
function state_for_point(float $lat, float $lng): ?string
{
    return nearest_state_town($lat, $lng)[0] ?? null;
}

/** Which "land" a point is on (peninsular, borneo, labuan, langkawi …), or null outside Malaysia. */
function land_for_point(float $lat, float $lng): ?string
{
    return nearest_state_town($lat, $lng)[1] ?? null;
}

/** Data for the booking map (assets/js/map-picker.js), which applies the same rules in the browser. */
function states_for_js(): array
{
    return [
        'states'  => array_map(fn($s) => ['label' => $s['label'], 'lat' => $s['lat'], 'lng' => $s['lng'], 'zoom' => $s['zoom'], 'land' => $s['land']], STATES),
        'towns'   => STATE_TOWNS,
        'maxTown' => STATE_MAX_TOWN_KM,
        'maxTrip' => MAX_TRIP_KM,
    ];
}
