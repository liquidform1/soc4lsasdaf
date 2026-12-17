<?php
/** Every service on sale, with its selling price ('rate', per 1,000) and 'platform'. Cheapest first. */
function catalog(): array {
    static $all = null;
    if ($all !== null) return $all;
    $st = db()->prepare('SELECT *, COALESCE(custom_rate, ROUND(provider_rate * CAST(? AS REAL), 4)) rate
                         FROM services WHERE enabled = 1 ORDER BY rate, id');
    $st->execute([(float)setting('markup', cfg('default_markup'))]);
    $all = $st->fetchAll();
    foreach ($all as &$s) $s['platform'] = logo_key($s['name'], $s['category']);
    return $all;
}

/** [platform key => ['name', 'count', 'from' (lowest rate)]], biggest first. */
function platforms(): array {
    $out = [];
    foreach (catalog() as $s) {
        if ($s['platform'] === '') continue;
        $out[$s['platform']] ??= ['name' => platform_name($s['platform']), 'count' => 0, 'from' => (float)$s['rate']];
        $out[$s['platform']]['count']++;
    }
    uasort($out, fn($a, $b) => $b['count'] <=> $a['count'] ?: strcasecmp($a['name'], $b['name']));
    return $out;
}

function platform_services(string $key): array {
    return array_values(array_filter(catalog(), fn($s) => $s['platform'] === $key));
}

function is_package(array $s): bool { return stripos((string)$s['type'], 'package') !== false; }
function is_comments(array $s): bool { return stripos((string)$s['type'], 'comment') !== false; }

/** What a service delivers, read from its name and then its category. */
function service_kind(array $s): string {
    static $kinds = [
        'Watch time' => 'watch\s?-?(time|hour)|\bhours\b', 'Live viewers' => '\blive\b|viewers', 'Subscribers' => 'subscri',
        'Followers' => 'follow', 'Members' => 'member', 'Comment likes' => 'comment.{0,12}like|like.{0,12}comment', 'Comments' => 'comment',
        'Reposts' => 're-?tweet|repost', 'Reactions' => 'reaction', 'Likes' => '\blikes?\b', 'Shares' => '\bshares?\b', 'Saves' => '\bsaves?\b',
        'Plays' => '\bplays?\b|stream|listen', 'Views' => 'view|impression|reach', 'Votes' => '\bvotes?\b',
    ];
    foreach ([$s['name'], $s['category']] as $text) {
        foreach ($kinds as $kind => $re) if (preg_match("~$re~i", $text)) return $kind;
    }
    return 'Other';
}

/**
 * For the price calculator: one followers service per platform, however many services there are.
 * Takes the cheapest one that accepts an order of 1,000. Returns [platform key => service + 'label'].
 */
function follower_services(): array {
    // Some platforms have another word for followers.
    $words = ['youtube' => 'subscribers', 'telegram' => 'members', 'discord' => 'members', 'whatsapp' => 'members', 'reddit' => 'members'];
    $match = ['followers' => 'followers?\b', 'subscribers' => 'subscribers?\b', 'members' => '(members?|subscribers?|followers?)\b'];
    // Names such as "Likes from real followers" or "Story views" sell something else.
    $other = '~\b(likes?|views?|viewers?|comments?|shares?|saves?|story|stories|live|watch|plays?|streams?|votes?|poll|reactions?|reposts?|re-?tweets?|impressions?|reach|boosts?|mentions?|connections?|unfollow\w*|packages?|combo|mix)\b~i';
    $best = [];
    foreach (catalog() as $s) { // cheapest first
        $p = $s['platform'];
        if ($p === '' || (float)$s['rate'] <= 0 || is_package($s) || is_comments($s)) continue;
        $word = $words[$p] ?? 'followers';
        $re = '~\b' . $match[$word] . '~i';
        if (preg_match($other, $s['name'])) continue;
        // Some names only say "Real, 30 days refill" and leave the rest to the category.
        if (!preg_match($re, $s['name']) && (!preg_match($re, $s['category']) || preg_match($other, $s['category']))) continue;
        $usual = $s['min'] <= 1000 && $s['max'] >= 1000;
        if (!isset($best[$p]) || ($usual && !$best[$p]['usual'])) $best[$p] = $s + ['usual' => $usual, 'label' => platform_name($p) . ' ' . $word];
    }
    return array_merge(array_intersect_key(array_flip(array_keys(LOGO_WORDS)), $best), $best); // best-known platforms first
}

/** Calculator that compares the cheapest services for one kind and quantity. Filled in by app.js. */
function price_compare(array $services): string {
    $data = []; $kinds = [];
    foreach ($services as $s) {
        if (is_package($s)) continue;
        $kind = service_kind($s);
        $kinds[$kind] = ($kinds[$kind] ?? 0) + 1;
        $data[] = ['id' => (int)$s['id'], 'name' => $s['name'], 'kind' => $kind, 'rate' => (float)$s['rate'], 'min' => (int)$s['min'], 'max' => (int)$s['max']];
    }
    if (!$data) return '';
    // Usual choices first, then whatever else is sold.
    $order = array_flip(['Views', 'Subscribers', 'Followers', 'Likes', 'Comments', 'Watch time', 'Members', 'Plays']);
    uksort($kinds, fn($a, $b) => ($order[$a] ?? 50) <=> ($order[$b] ?? 50) ?: strcmp($a, $b));
    $options = '';
    $logo = logo_url($services[0]['name'], $services[0]['category']);
    foreach (array_keys($kinds) as $k) $options .= '<option data-logo="' . e($logo) . '">' . e($k) . '</option>';
    $json = json_encode(['currency' => cfg('currency'), 'service' => base_url('service.php?id='), 'order' => base_url('order.php?service='), 'services' => $data],
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
    return '<div class="compare"><div class="compare-fields"><label>What do you want?<select class="c-kind" autocomplete="off">' . $options . '</select></label>'
        . '<label>How many?<input class="c-qty" type="number" min="1" step="1" value="1000" autocomplete="off"></label></div>'
        . '<p class="c-note" aria-live="polite"></p><table hidden><thead><tr><th>Service</th><th class="r opt">Per 1,000</th><th class="r">Price</th><th></th></tr></thead><tbody></tbody></table>'
        . '<noscript><p>Turn on JavaScript to use the calculator, or <a href="' . e(base_url('services.php')) . '">see all prices</a>.</p></noscript>'
        . '<script type="application/json">' . $json . '</script></div>';
}

/** Plain table of services, used on the platform, service and saved pages. */
function services_table(array $list): string {
    $h = '<table class="svc-table"><thead><tr><th>Service</th><th class="r">Per 1,000</th><th class="r opt">Min</th><th class="r opt">Max</th><th></th></tr></thead><tbody>';
    foreach ($list as $s) {
        $h .= '<tr><td><a class="plain-link" href="' . e(base_url('service.php?id=' . (int)$s['id'])) . '">' . service_label($s['name'], $s['category']) . '</a>'
            . ($s['refill'] ? ' <small class="muted">Refill available</small>' : '') . '</td><td class="r">' . rate_money($s['rate'])
            . '</td><td class="r opt">' . number_format((int)$s['min']) . '</td><td class="r opt">' . number_format((int)$s['max'])
            . '</td><td class="r"><a href="' . e(base_url('order.php?service=' . (int)$s['id'])) . '" aria-label="Order ' . e($s['name']) . '">Order</a></td></tr>';
    }
    return $h . '</tbody></table>';
}

/** Which link to paste when ordering for a platform. */
function link_help(string $platform): string {
    return [
        'youtube'   => 'Use the video link for views, likes and comments, and the channel link for subscribers.',
        'instagram' => 'Use the post or reel link for likes, views and comments, and the profile link for followers.',
        'tiktok'    => 'Use the video link for views, likes and shares, and the profile link for followers.',
        'facebook'  => 'Use the post or video link for likes and views, and the page or profile link for followers.',
        'x'         => 'Use the post link for likes, reposts and views, and the profile link for followers.',
        'telegram'  => 'Use the channel or group link for members, and the post link for views and reactions.',
        'spotify'   => 'Use the track link for plays, and the artist or playlist link for followers.',
        'twitch'    => 'Use the channel link for followers and live viewers.',
    ][$platform] ?? 'Use the link to the post for likes and views, and the profile link for followers.';
}
