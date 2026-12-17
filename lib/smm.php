<?php
/**
 * Minimal client for SMMTurk (standard SMM panel API v2).
 * Every call is a POST to one URL with key + action.
 */
class SmmApi {
    public function __construct(private string $url, private string $key) {}

    private function call(array $params, int $timeout = 25) {
        $params['key'] = $this->key;
        $ch = curl_init($this->url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($params),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_USERAGENT => 'Mozilla/4.0 (compatible; BoostPanel)',
        ]);
        curl_trust($ch);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        curl_close($ch);
        if ($raw === false) throw new RuntimeException('Could not reach provider: ' . $err);
        $data = json_decode($raw, true);
        if (!is_array($data)) throw new RuntimeException('Provider returned an invalid response.');
        if (isset($data['error'])) throw new RuntimeException('Provider: ' . $data['error']);
        return $data;
    }

    public function services(): array { return $this->call(['action' => 'services'], 90); }
    public function balance(): array  { return $this->call(['action' => 'balance'], 6); }

    public function add(int $service, string $link, int $quantity, array $extra = []): array {
        return $this->call(['action' => 'add', 'service' => $service,
            'link' => $link, 'quantity' => $quantity] + $extra);
    }
    public function status(string $orderId): array {
        return $this->call(['action' => 'status', 'order' => $orderId]);
    }
    /** Up to 100 ids; returns [id => statusArray|['error'=>..]] */
    public function multiStatus(array $ids): array {
        return $this->call(['action' => 'status', 'orders' => implode(',', $ids)]);
    }
    public function refill(string $orderId): array {
        return $this->call(['action' => 'refill', 'order' => $orderId]);
    }
}

function smm(): SmmApi {
    static $api = null;
    return $api ??= new SmmApi(cfg('api_url'), cfg('api_key'));
}

/** Your selling price per 1000 for a service row. */
function service_rate(array $s): float {
    if ($s['custom_rate'] !== null && $s['custom_rate'] !== '') return (float)$s['custom_rate'];
    $markup = (float)setting('markup', cfg('default_markup'));
    return round((float)$s['provider_rate'] * $markup, 4);
}

function order_price(array $s, int $qty): float {
    return round(service_rate($s) * $qty / 1000, 4);
}

/** Pattern for a word that also finds it in decorative letters, such as bold, superscript or small capitals. */
function any_letters(string $word): string {
    static $small = ['a'=>'ᴬᵃᴀ','b'=>'ᴮᵇʙ','c'=>'ᶜᴄ','d'=>'ᴰᵈᴅ','e'=>'ᴱᵉᴇ','f'=>'ᶠꜰ','g'=>'ᴳᵍɢ','h'=>'ᴴʰʜ','i'=>'ᴵⁱɪİı','j'=>'ᴶʲᴊ','k'=>'ᴷᵏᴋ','l'=>'ᴸˡʟ','m'=>'ᴹᵐᴍ',
        'n'=>'ᴺⁿɴ','o'=>'ᴼᵒᴏ','p'=>'ᴾᵖᴘ','r'=>'ᴿʳʀ','s'=>'ˢꜱ','t'=>'ᵀᵗᴛ','u'=>'ᵁᵘᴜÜü','v'=>'ⱽᵛᴠ','w'=>'ᵂʷᴡ','x'=>'ˣ','y'=>'ʸʏ'];
    $re = '';
    foreach (str_split($word) as $c) {
        $n = ord($c) - 97; $set = $c . strtoupper($c) . ($small[$c] ?? '');
        for ($k = 0; $k < 13; $k++) $set .= sprintf('\x{%X}\x{%X}', 0x1D400 + 52 * $k + $n, 0x1D41A + 52 * $k + $n); // mathematical alphabets
        $set .= sprintf('\x{%X}\x{%X}\x{%X}\x{%X}', 0xFF21 + $n, 0xFF41 + $n, 0x24B6 + $n, 0x24D0 + $n); // full width and circled
        $re .= '[' . $set . ']\x{307}?';
    }
    return $re;
}

/** Remove the supplier's own name and address from text that customers will see. */
function public_text($t): string {
    static $re = null;
    $re ??= '~(https?://)?(www\.)?' . any_letters('smm') . '[\s_-]?' . any_letters('turk') . '(\.[a-z]{2,}(/\S*)?)?~iu';
    $t = preg_replace($re, '', (string)$t) ?? (string)$t;
    $t = preg_replace('~\[\s*\]|\(\s*\)~', '', $t); // brackets left empty by the removal
    return trim(preg_replace('~ {2,}~', ' ', $t), " \t\n\r|-");
}

/** Service or category name for customers: public_text, and nothing about "providers" either. */
function public_name($t): string {
    static $rules = null;
    if ($rules === null) {
        $w = fn(string ...$words) => '(?:' . implode('|', array_map('any_letters', $words)) . ')';
        $start = '(?<![\p{L}\p{N}])'; $end = '(?![\p{L}\p{N}])';
        $rules = [
            // "Own SMMTURK", "(SMMTURK GIANT LARGE PANEL)"
            '~,?\s*' . $start . '(?:' . $w('own') . '\s+)?' . any_letters('smm') . '[\s_-]?' . any_letters('turk') . $end . '(?:(?:\s+\p{L}+){0,3}?\s+' . $w('panel') . $end . ')?~u' => '',
            // "Own Provided", "Own Providing"
            '~' . $start . $w('own') . '\s+' . $w('provided', 'providing') . $end . '~u' => '',
            // "Main Provider", "100% Provider", "Followers of Providers", "Service Provider", "Provider Service"
            '~(?:' . $start . $w('main', 'own', 'of', 'all', 'direct', 'service') . '\s+|%?\s?100\s?%?\s+)?' . $start . $w('provider', 'providers') . $end . '(?:\s+' . $w('service', 'services') . $end . ')?[!.]?~u' => '',
        ];
    }
    $old = trim((string)$t);
    $new = preg_replace(array_keys($rules), array_values($rules), $old) ?? $old;
    if ($new !== $old) { // tidy what the removal left behind
        $new = preg_replace([
            '~([\[(])\s*(?:[-|/,:]\s*)+~u', '~\s*(?:[-|/,:]\s*)+([\])])~u', // "[ - Update ]", "[ Real - ]"
            '~\[\s*\]|\(\s*\)~u', '~\|(?:\s*\|)+~u', '~(?:\s[-/|])+(?=\s*(?:[-/|]\s|$))~u', '~\s{2,}~u',
        ], ['$1 ', ' $1', '', '|', '', ' '], $new) ?? $new;
        $new = preg_replace('~^[\s|/,➜→-]+|[\s|/,➜→-]+$~u', '', $new);
    }
    $new = public_text($new);
    return preg_match('~[\p{L}\p{N}]~u', $new) ? $new : ''; // nothing but symbols left
}

/** Clean the names that are already saved and find their platforms and kinds, once each time the rules above, LOGO_WORDS or service_kind() change. */
function clean_saved_names(): void {
    $rules = '5';
    if (setting('name_rules', '') === $rules) return;
    $pdo = db();
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $up = $pdo->prepare('UPDATE services SET name=?, category=?, platform=?, kind=? WHERE id=?');
        foreach ($pdo->query('SELECT id, name, category, platform, kind FROM services')->fetchAll() as $s) {
            $name = public_name($s['name']) ?: 'Service ' . $s['id']; $cat = public_name($s['category']) ?: 'Other';
            $platform = logo_key($name, $cat); $kind = service_kind(['name' => $name, 'category' => $cat]);
            if ($name !== $s['name'] || $cat !== $s['category'] || $platform !== $s['platform'] || $kind !== $s['kind']) $up->execute([$name, $cat, $platform, $kind, $s['id']]);
        }
        $up = $pdo->prepare('UPDATE orders SET service_name=? WHERE service_name=?');
        foreach ($pdo->query('SELECT DISTINCT service_name FROM orders')->fetchAll(PDO::FETCH_COLUMN) as $n) {
            if (($new = public_name($n) ?: 'Service') !== $n) $up->execute([$new, $n]);
        }
        set_setting('name_rules', $rules);
        $pdo->exec('COMMIT');
    } catch (Throwable $e) { $pdo->exec('ROLLBACK'); error_log('Cleaning names: ' . $e->getMessage()); }
}

/** Pull the full service list from SMMTurk into the local table. Returns count. */
function sync_services(): int {
    $list = smm()->services();
    $pdo = db();
    $pdo->beginTransaction();
    $st = $pdo->prepare(<<<SQL
      INSERT INTO services(id,name,category,type,provider_rate,min,max,refill,cancel,description,platform,kind,created_at,updated_at)
      VALUES (?,?,?,?,?,?,?,?,?,?,?,?,CURRENT_TIMESTAMP,CURRENT_TIMESTAMP)
      ON CONFLICT(id) DO UPDATE SET name=excluded.name, category=excluded.category, type=excluded.type,
        provider_rate=excluded.provider_rate, min=excluded.min, max=excluded.max, refill=excluded.refill,
        cancel=excluded.cancel, description=COALESCE(excluded.description, services.description),
        platform=excluded.platform, kind=excluded.kind, updated_at=CURRENT_TIMESTAMP
    SQL);
    $n = 0;
    foreach ($list as $s) {
        if (!isset($s['service'], $s['name'], $s['rate'])) continue;
        $name = public_name($s['name']) ?: 'Service ' . (int)$s['service'];
        $cat = public_name($s['category'] ?? 'Other') ?: 'Other';
        $st->execute([
            (int)$s['service'], $name, $cat,
            (string)($s['type'] ?? 'Default'), (float)$s['rate'],
            (int)($s['min'] ?? 1), (int)($s['max'] ?? 1000000),
            !empty($s['refill']) ? 1 : 0, !empty($s['cancel']) ? 1 : 0,
            isset($s['description']) || isset($s['desc']) ? public_text($s['description'] ?? $s['desc']) : null,
            logo_key($name, $cat), service_kind(['name' => $name, 'category' => $cat]),
        ]);
        $n++;
    }
    $pdo->commit();
    set_setting('last_sync', date('Y-m-d H:i:s'));
    return $n;
}

const FINAL_STATUSES = ['Completed', 'Partial', 'Canceled', 'Refunded'];

/** Refresh statuses of open orders (optionally for one user). Applies refunds. */
function sync_order_statuses(?int $userId = null, int $limit = 300, bool &$failed = false): int {
    $sql = "SELECT * FROM orders WHERE provider_order_id IS NOT NULL
            AND status NOT IN ('Completed','Partial','Canceled','Refunded','Failed')";
    $args = [];
    if ($userId) { $sql .= ' AND user_id = ?'; $args[] = $userId; }
    $sql .= ' ORDER BY id DESC LIMIT ' . (int)$limit;
    $st = db()->prepare($sql); $st->execute($args);
    $open = $st->fetchAll();
    $updated = 0;
    foreach (array_chunk($open, 100) as $chunk) {
        $byPid = [];
        foreach ($chunk as $o) $byPid[$o['provider_order_id']] = $o;
        try { $res = smm()->multiStatus(array_keys($byPid)); }
        catch (Throwable $e) { error_log('status sync: ' . $e->getMessage()); $failed = true; continue; }
        foreach ($res as $pid => $info) {
            if (!isset($byPid[$pid]) || !is_array($info) || isset($info['error'])) continue;
            apply_status($byPid[$pid], $info);
            $updated++;
        }
    }
    return $updated;
}

function apply_status(array $o, array $info): void {
    $status  = normalize_status((string)($info['status'] ?? $o['status']));
    $remains = isset($info['remains']) ? (int)$info['remains'] : null;
    $start   = isset($info['start_count']) ? (int)$info['start_count'] : null;

    $pdo = db();
    $pdo->beginTransaction();
    // Refund once when an order ends Canceled or Partial
    $refund = 0.0;
    if ((float)$o['refunded'] == 0.0) {
        if ($status === 'Canceled' || $status === 'Refunded') {
            $refund = (float)$o['charge'];
        } elseif ($status === 'Partial' && $remains !== null && $remains > 0) {
            $refund = round((float)$o['charge'] * min($remains, $o['quantity']) / $o['quantity'], 4);
        }
    }
    if ($refund > 0) ledger((int)$o['user_id'], $refund, 'refund', "Order #{$o['code']} {$status}");
    $pdo->prepare('UPDATE orders SET status=?, remains=?, start_count=COALESCE(?, start_count),
                   refunded = refunded + ?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
        ->execute([$status, $remains, $start, $refund, $o['id']]);
    $pdo->commit();
}

function normalize_status(string $s): string {
    $map = ['pending' => 'Pending', 'in progress' => 'In progress', 'processing' => 'Processing',
            'completed' => 'Completed', 'partial' => 'Partial', 'canceled' => 'Canceled',
            'cancelled' => 'Canceled', 'refunded' => 'Refunded'];
    return $map[strtolower(trim($s))] ?? ucfirst($s);
}
