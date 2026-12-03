<?php
/**
 * "Drivers by state" — a map of Malaysia shaded by how many drivers each state has (admin dashboard).
 *
 *  - Choropleth: one red ramp, light → dark (dark mode: dark → light), binned 1 / 2 / 3–4 / 5+;
 *    states with no drivers are neutral grey. The ramps were checked with the dataviz palette
 *    validator (ordinal: monotone lightness, visible steps, pale end ≥ 2:1 against the card).
 *  - Each state with drivers carries a count badge; tiny states (KL, Putrajaya, Penang, Melaka,
 *    Perlis, Labuan) get their badge out at sea with a leader line.
 *  - Hover / keyboard focus shows a tooltip; clicking a state opens the Drivers list for it.
 *  - The ranked list beside the map shows the same numbers without the map (the table view).
 *  - Approved / Online now / All drivers switch with assets/js/state-map.js.
 */

require_once __DIR__ . '/states.php';
require_once __DIR__ . '/malaysia_map.php';

/**
 * Badges for states too small to hold one: placed out at sea at [x, y] (map units), named
 * (e.g. "KL 4") so they can't be mistaken for a neighbour's count, with a leader line to the state.
 * Selangor is here too because KL and Putrajaya sit inside it. Optional 3rd/4th values: where the line ends.
 */
const STATE_MAP_CALLOUTS = [
    'perlis'       => [8, 40],
    'pulau_pinang' => [0, 126],
    'selangor'     => [28, 218, 122, 240],   // line ends north of KL, clearly inside Selangor
    'kuala_lumpur' => [18, 258],
    'putrajaya'    => [32, 298],
    'melaka'       => [134, 358],
    'labuan'       => [636, 100],
];
/** Extra room on the left of the map for those badges (map units). */
const STATE_MAP_LEFT_PAD = 62;

/** Badge width for a count, with the state's short name in front for callouts. */
function state_map_badge_width(int $n, string $name = ''): float
{
    return round(mb_strlen($name) * 8.4 + strlen((string)$n) * 9.5 + ($name === '' ? 18 : 24), 1);
}

const STATE_MAP_METRICS = [
    'approved' => ['label' => 'Approved',    'one' => 'approved driver',   'many' => 'approved drivers'],
    'online'   => ['label' => 'Online now',  'one' => 'driver online now', 'many' => 'drivers online now'],
    'all'      => ['label' => 'All drivers', 'one' => 'driver registered', 'many' => 'drivers registered'],
];

/** state => [approved, online, pending, all] for every state (zeros included). */
function driver_counts_by_state(): array
{
    $counts = array_fill_keys(array_keys(STATES), ['approved' => 0, 'online' => 0, 'pending' => 0, 'all' => 0]);
    $rows = db()->query("
        SELECT state,
               SUM(status = 'approved')                   AS approved,
               SUM(status = 'approved' AND is_online = 1) AS online,
               SUM(status = 'pending')                    AS pending,
               COUNT(*)                                   AS `all`
        FROM drivers GROUP BY state")->fetchAll();
    foreach ($rows as $r) {
        if (isset($counts[$r['state']])) {
            $counts[$r['state']] = array_map('intval', ['approved' => $r['approved'], 'online' => $r['online'], 'pending' => $r['pending'], 'all' => $r['all']]);
        }
    }
    return $counts;
}

/** Colour class for a count: 0 = none, 1, 2, 3 (3–4), 4 (5+). Same bins as assets/js/state-map.js. */
function state_map_bin(int $n): int
{
    return $n <= 0 ? 0 : ($n === 1 ? 1 : ($n === 2 ? 2 : ($n <= 4 ? 3 : 4)));
}

/** The whole "Drivers by state" card. */
function state_map_card(array $counts, string $metric = 'approved'): string
{
    $m = STATE_MAP_METRICS[$metric];
    $withDrivers = count(array_filter($counts, fn($c) => $c[$metric] > 0));

    // --- the map
    $paths = '';
    $badges = '';
    foreach (MALAYSIA_MAP as $key => $shape) {
        $c = $counts[$key];
        $n = $c[$metric];
        $label = STATES[$key]['label'];
        $data = ' data-state="' . e($key) . '" data-name="' . e($label) . '"'
              . ' data-approved="' . $c['approved'] . '" data-online="' . $c['online'] . '" data-pending="' . $c['pending'] . '" data-all="' . $c['all'] . '"';
        $paths .= '<a href="' . e(url('admin/drivers.php?state=' . $key)) . '" class="sm-link"' . $data
                . ' aria-label="' . e($label . ': ' . $n . ' ' . ($n === 1 ? $m['one'] : $m['many'])) . '">'
                . '<path class="sm-state b' . state_map_bin($n) . '" d="' . $shape['d'] . '"/></a>';

        // Count badge (hidden when the count is 0); small states get a callout with a leader line
        $call = STATE_MAP_CALLOUTS[$key] ?? null;
        [$bx, $by] = $call ?? [$shape['cx'], $shape['cy']];
        [$ax, $ay] = isset($call[2]) ? [$call[2], $call[3]] : [$shape['cx'], $shape['cy']];
        $leader = $call
            ? '<line class="sm-leader" x1="' . $ax . '" y1="' . $ay . '" x2="' . $bx . '" y2="' . $by . '"/><circle class="sm-dot" cx="' . $ax . '" cy="' . $ay . '" r="3"/>'
            : '';
        $name = isset(STATE_MAP_CALLOUTS[$key]) ? STATES[$key]['short'] : '';
        $w = state_map_badge_width($n, $name);
        $badges .= '<g class="sm-badge' . ($name !== '' ? ' callout' : '') . '"' . ($n > 0 ? '' : ' hidden') . ' data-for="' . e($key) . '" data-name="' . e($name) . '">' . $leader
                 . '<rect x="' . ($bx - $w / 2) . '" y="' . ($by - 12) . '" width="' . $w . '" height="24" rx="12"/>'
                 . '<text x="' . $bx . '" y="' . ($by + 5) . '" text-anchor="middle">'
                 . ($name !== '' ? '<tspan class="sm-badge-name">' . e($name) . '</tspan> ' : '') . '<tspan class="sm-num">' . $n . '</tspan></text></g>';
    }
    [, , $vw, $vh] = explode(' ', MALAYSIA_MAP_VIEWBOX);
    $viewBox = (-STATE_MAP_LEFT_PAD) . ' 0 ' . ($vw + STATE_MAP_LEFT_PAD) . ' ' . $vh;
    $div = MALAYSIA_MAP_DIVIDER;
    $svg = '<svg class="sm-svg" viewBox="' . $viewBox . '" role="group" aria-label="Map of Malaysia: drivers by state">'
         . '<line class="sm-divider" x1="' . $div . '" y1="10" x2="' . $div . '" y2="' . ($vh - 20) . '"/>'
         . '<text class="sm-region" x="' . ($div - 14) . '" y="26" text-anchor="end">Peninsular Malaysia</text>'
         . '<text class="sm-region" x="' . ($div + 14) . '" y="26">East Malaysia</text>'
         . '<g class="sm-states">' . $paths . '</g><g class="sm-badges" aria-hidden="true">' . $badges . '</g></svg>';

    // --- legend (scale)
    $legend = '<ul class="sm-legend" aria-label="Colour scale">';
    foreach ([0 => 'None', 1 => '1', 2 => '2', 3 => '3–4', 4 => '5+'] as $bin => $text) {
        $legend .= '<li><span class="sm-swatch b' . $bin . '"></span>' . $text . '</li>';
    }
    $legend .= '</ul>';

    // --- ranked list (the same numbers without the map)
    $order = array_keys($counts);
    usort($order, fn($a, $b) => [$counts[$b][$metric], STATES[$a]['label']] <=> [$counts[$a][$metric], STATES[$b]['label']]);
    $list = '<ol class="sm-list">';
    foreach ($order as $key) {
        $c = $counts[$key];
        $list .= '<li data-state="' . e($key) . '"><a href="' . e(url('admin/drivers.php?state=' . $key)) . '">'
               . '<span class="sm-swatch b' . state_map_bin($c[$metric]) . '"></span>'
               . '<span class="sm-name">' . e(STATES[$key]['label']) . '</span>'
               . '<strong class="sm-value">' . $c[$metric] . '</strong></a></li>';
    }
    $list .= '</ol>';

    // --- metric switch
    $tabs = '<div class="segmented" role="tablist" aria-label="Which drivers to count">';
    foreach (STATE_MAP_METRICS as $key => $info) {
        $tabs .= '<button type="button" role="tab" aria-selected="' . ($key === $metric ? 'true' : 'false') . '" data-metric="' . e($key) . '"'
               . ' data-one="' . e($info['one']) . '" data-many="' . e($info['many']) . '">' . e($info['label']) . '</button>';
    }
    $tabs .= '</div>';

    return '<article class="card state-map-card" data-state-map data-metric="' . e($metric) . '">'
        . '<header class="card-head"><div><h2>Drivers by state</h2>'
        . '<p class="muted" data-sm-summary>' . $withDrivers . ' of ' . count(STATES) . ' states &amp; territories have ' . e($m['many']) . '</p></div>' . $tabs . '</header>'
        . '<div class="sm-body"><div class="sm-map">' . $svg . $legend
        . '<p class="sm-credit">Click a state to see its drivers. KL, Selangor and Putrajaya drivers share Klang Valley requests. Boundaries © OpenStreetMap contributors (ODbL), via geoBoundaries.</p></div>'
        . '<div class="sm-side"><h3 class="sub-head">Ranking</h3>' . $list . '</div></div>'
        . '<div class="tooltip" role="tooltip" hidden></div>'
        . '<script src="' . e(asset('assets/js/state-map.js')) . '" defer></script>'
        . '</article>';
}
