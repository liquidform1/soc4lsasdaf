<?php
/**
 * Platform logos shown next to service names.
 * To add one: put name.svg in assets/logos/, add a line here and raise $rules in clean_saved_names() (lib/smm.php). Logos: Simple Icons (CC0).
 */
const LOGO_WORDS = [
    'instagram' => 'instagram|\big\b', 'tiktok' => 'tik\s?tok', 'youtube' => 'youtube|\byt\b', 'facebook' => 'facebook|\bfb\b',
    'x' => 'twitter|(?<![\d\s] )(?<!\d)\b(?-i:X)\b(?!\s*\d)', 'telegram' => 'telegram', 'spotify' => 'spotify', 'twitch' => 'twitch',
    'discord' => 'discord', 'linkedin' => 'linked\s?in', 'pinterest' => 'pinterest', 'snapchat' => 'snap\s?chat', 'threads' => '\bthreads\b',
    'soundcloud' => 'sound\s?cloud', 'reddit' => 'reddit', 'whatsapp' => 'whats\s?app', 'kick' => '\bkick\b|kick\.com', 'vk' => '\bvk\b|vkontakte',
    'tumblr' => 'tumblr', 'quora' => 'quora', 'applemusic' => 'apple\s?music', 'trustpilot' => 'trust\s?pilot', 'clubhouse' => 'clubhouse',
    'vimeo' => 'vimeo', 'dailymotion' => 'daily\s?motion', 'rumble' => '\brumble\b', 'steam' => '\bsteam\b', 'github' => 'github',
    'bluesky' => 'blue\s?sky', 'patreon' => 'patreon', 'tidal' => '\btidal\b', 'audiomack' => 'audiomack', 'mixcloud' => 'mixcloud',
    'shazam' => 'shazam', 'line' => '\b(?-i:LINE)\b', 'googlemaps' => 'google\s?maps?', 'google' => 'google', 'messenger' => 'messenger',
    'onlyfans' => 'only\s?fans', 'odnoklassniki' => 'odnoklassniki|\bok\.ru\b', 'shopee' => 'shopee',
];

const PLATFORM_NAMES = ['tiktok' => 'TikTok', 'youtube' => 'YouTube', 'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn', 'soundcloud' => 'SoundCloud',
    'whatsapp' => 'WhatsApp', 'vk' => 'VK', 'applemusic' => 'Apple Music', 'github' => 'GitHub', 'line' => 'LINE', 'googlemaps' => 'Google Maps',
    'onlyfans' => 'OnlyFans'];

function platform_name(string $key): string { return PLATFORM_NAMES[$key] ?? ucfirst($key); }

/** First platform named in the texts, checked in order; '' when none is. */
function logo_key(string ...$texts): string {
    static $seen = [], $re = '';
    if ($re === '') {
        $parts = [];
        foreach (LOGO_WORDS as $logo => $word) $parts[] = "(?:$word)(*MARK:$logo)";
        $re = '~' . implode('|', $parts) . '~i'; // finds whichever comes first in the text
    }
    foreach ($texts as $t) {
        $seen[$t] ??= preg_match($re, $t, $m) ? $m['MARK'] : '';
        if ($seen[$t] !== '') return $seen[$t];
    }
    return '';
}

function logo_url(string ...$texts): string {
    $key = logo_key(...$texts);
    return $key === '' ? '' : base_url('assets/logos/' . $key . '.svg');
}

/** Logo plus escaped name. $category is only used when the name mentions no platform. */
function service_label(string $name, string $category = ''): string {
    $url = logo_url($name, $category);
    return ($url !== '' ? '<img class="logo" src="' . e($url) . '" alt="" width="18" height="18">' : '') . e($name);
}
