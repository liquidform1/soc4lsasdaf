<?php
/**
 * Crypto deposits through CryptAPI (https://cryptapi.io). No account or API key is needed.
 * Each deposit gets its own address. CryptAPI watches it and forwards what arrives to your wallet.
 *
 * Balances are only credited from what CryptAPI itself reports (crypto_check). The notice it sends to
 * crypto-callback.php just says "look now", so a faked notice can't add money.
 */
const CRYPTO_COINS = [
    // ticker = path in the API, ids = how the coin is named in payment logs, dp = decimals shown
    'btc' => ['name' => 'Bitcoin',  'symbol' => 'BTC', 'network' => 'Bitcoin',  'ticker' => 'btc',     'ids' => ['btc'],            'dp' => 8, 'conf' => 1, 'logo' => 'bitcoin'],
    'eth' => ['name' => 'Ethereum', 'symbol' => 'ETH', 'network' => 'Ethereum', 'ticker' => 'eth',     'ids' => ['eth'],            'dp' => 6, 'conf' => 6, 'logo' => 'ethereum'],
    'sol' => ['name' => 'Solana',   'symbol' => 'SOL', 'network' => 'Solana',   'ticker' => 'sol/sol', 'ids' => ['sol_sol', 'sol'], 'dp' => 5, 'conf' => 1, 'logo' => 'solana'],
];
const CRYPTO_MIN_USD = 5;
const CRYPTO_MAX_USD = 10000;

/** Errors whose message is safe to show to customers. */
class CryptoError extends RuntimeException {}

function crypto_wallet(string $coin): string { return trim((string)cfg('wallet_' . $coin)); }

/** The coins that have a wallet in config.php. */
function crypto_coins(): array {
    return array_filter(CRYPTO_COINS, fn($k) => crypto_wallet($k) !== '', ARRAY_FILTER_USE_KEY);
}

function crypto_api(string $path, array $query = []): array {
    $base = rtrim((string)(cfg('crypto_api_url') ?: 'https://api.cryptapi.io'), '/');
    $ch = curl_init($base . '/' . $path . '/' . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : ''));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 10]);
    curl_trust($ch);
    $raw = curl_exec($ch);
    if ($raw === false) throw new RuntimeException('CryptAPI could not be reached: ' . curl_error($ch));
    $data = json_decode($raw, true);
    if (!is_array($data) || ($data['status'] ?? '') !== 'success') {
        throw new RuntimeException('CryptAPI: ' . (is_array($data) ? (string)($data['error'] ?? 'unknown error') : 'invalid response'));
    }
    return $data;
}

/** ['price' => USD per coin, 'min' => smallest payment in coins], remembered for 5 minutes. */
function crypto_info(string $coin): array {
    $saved = json_decode((string)setting('crypto_info_' . $coin, ''), true);
    if (is_array($saved) && $saved['time'] > time() - 300) return $saved;
    $d = crypto_api(CRYPTO_COINS[$coin]['ticker'] . '/info');
    $info = ['price' => (float)($d['prices']['USD'] ?? 0), 'min' => (float)($d['minimum_transaction_coin'] ?? 0), 'time' => time()];
    if ($info['price'] <= 0) throw new RuntimeException('CryptAPI sent no USD price for ' . $coin);
    set_setting('crypto_info_' . $coin, json_encode($info));
    return $info;
}

/** Smallest deposit in USD. Payments under CryptAPI's own minimum are lost, so this leaves room above it. */
function crypto_min_usd(array $info): float { return max(CRYPTO_MIN_USD, ceil($info['min'] * $info['price'] * 1.5)); }

/** Make a payment address for this customer and return the deposit's id. */
function crypto_create(int $userId, string $coin, float $usd): int {
    if (!isset(crypto_coins()[$coin])) throw new CryptoError('Choose a coin.');
    $c = CRYPTO_COINS[$coin];
    // Pressing Continue twice gives the same address instead of a second one.
    $st = db()->prepare("SELECT id FROM crypto_deposits WHERE user_id = ? AND coin = ? AND usd = ? AND address_out = ? AND status = 'Waiting'
                         AND created_at > datetime('now', '-10 minutes') ORDER BY id DESC");
    $st->execute([$userId, $coin, $usd, crypto_wallet($coin)]);
    if ($id = $st->fetchColumn()) return (int)$id;

    $st = db()->prepare("SELECT COUNT(*) FROM crypto_deposits WHERE user_id = ? AND created_at > datetime('now', '-1 hour')");
    $st->execute([$userId]);
    if ((int)$st->fetchColumn() >= 10) throw new CryptoError('You have started many deposits in the last hour. Use one of those, or try again later.');

    $info = crypto_info($coin);
    $min = crypto_min_usd($info);
    if ($usd < $min || $usd > CRYPTO_MAX_USD) {
        throw new CryptoError('Enter an amount from ' . money($min) . ' to ' . money(CRYPTO_MAX_USD) . ' for ' . $c['name'] . '.');
    }
    $step = 10 ** $c['dp'];
    $amount = number_format(ceil($usd / $info['price'] * $step) / $step, $c['dp'], '.', '');

    $wallet = crypto_wallet($coin);
    $token = bin2hex(random_bytes(24));
    $callback = site_url('crypto-callback.php?t=' . $token);
    $d = crypto_api($c['ticker'] . '/create', ['callback' => $callback, 'address' => $wallet, 'pending' => 1, 'confirmations' => $c['conf']]);
    $in = (string)($d['address_in'] ?? '');
    // Never show an address that doesn't forward to the wallet in config.php.
    if ($in === '' || !crypto_same_address($coin, (string)($d['address_out'] ?? ''), $wallet)) {
        throw new RuntimeException('CryptAPI returned an address that does not forward to your wallet.');
    }
    $qr = '';
    try { $qr = (string)(crypto_api($c['ticker'] . '/qrcode', ['address' => $in, 'size' => 220])['qr_code'] ?? ''); }
    catch (Throwable $e) { error_log('Crypto QR code: ' . $e->getMessage()); } // the address is enough
    if (!preg_match('~^[A-Za-z0-9+/=]+$~', $qr)) $qr = '';

    db()->prepare('INSERT INTO crypto_deposits(user_id,coin,usd,amount,token,callback_url,address_in,address_out,qr,checked_at) VALUES (?,?,?,?,?,?,?,?,?,CURRENT_TIMESTAMP)')
        ->execute([$userId, $coin, $usd, $amount, $token, $callback, $in, $wallet, $qr]);
    return (int)db()->lastInsertId();
}

function crypto_same_address(string $coin, string $a, string $b): bool {
    return $coin === 'eth' ? strcasecmp($a, $b) === 0 : $a === $b; // only Ethereum addresses ignore upper and lower case
}

/**
 * Ask CryptAPI what has been paid to a deposit's address, credit new payments and return the deposit's status.
 * A payment counts once it has been forwarded to your wallet. Safe to call any number of times.
 */
function crypto_check(array $dep): string {
    db()->prepare('UPDATE crypto_deposits SET checked_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$dep['id']]);
    $c = CRYPTO_COINS[$dep['coin']];
    $d = crypto_api($c['ticker'] . '/logs', ['callback' => $dep['callback_url']]);
    if (!crypto_same_address($dep['coin'], (string)($d['address_in'] ?? ''), $dep['address_in'])
        || !crypto_same_address($dep['coin'], (string)($d['address_out'] ?? ''), $dep['address_out'])) {
        throw new RuntimeException("CryptAPI's record for deposit {$dep['id']} has different addresses.");
    }

    $status = 'Waiting';
    $paid = $open = [];
    foreach ($d['callbacks'] ?? [] as $p) {
        $result = (string)($p['result'] ?? '');
        if (empty($p['uuid'])) continue;
        if (!in_array(strtolower((string)($p['coin'] ?? '')), $c['ids'], true)) {
            // Someone sent a different coin. It has no safe price here, so a person has to look at it.
            error_log("Crypto deposit {$dep['id']}: received " . ($p['coin'] ?? 'an unknown coin') . " instead of {$c['symbol']}, payment {$p['uuid']}");
            $status = 'Review';
            continue;
        }
        if ($result === 'sent' || $result === 'done') $paid[] = $p;
        elseif (in_array($result, ['waiting', 'pending', 'received'], true)) $open[] = (string)$p['uuid'];
        elseif ($result === 'rejected' && $status === 'Waiting') $status = 'Rejected';
    }
    foreach ($paid as &$p) {
        $price = (float)($p['price'] ?? 0);
        $p['rate'] = $price > 0 ? $price : crypto_info($dep['coin'])['price']; // USD per coin when it was paid
    }
    unset($p);

    $pdo = db();
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $add = $pdo->prepare('INSERT OR IGNORE INTO crypto_payments(uuid,deposit_id,txid_in,txid_out,value_coin,price,usd) VALUES (?,?,?,?,?,?,?)');
        foreach ($paid as $p) {
            $usd = floor((float)($p['value_coin'] ?? 0) * $p['rate'] * 100 + 1e-6) / 100;
            if ($usd <= 0) continue;
            $add->execute([(string)$p['uuid'], $dep['id'], (string)($p['txid_in'] ?? ''), (string)($p['txid_out'] ?? ''), (string)$p['value_coin'], $p['rate'], $usd]);
            // The payment's id is unique, so each one is credited only once.
            if ($add->rowCount() === 1) ledger((int)$dep['user_id'], $usd, 'deposit', "{$p['value_coin']} {$c['symbol']} (deposit #{$dep['id']})");
        }
        $st = $pdo->prepare('SELECT uuid FROM crypto_payments WHERE deposit_id = ?');
        $st->execute([$dep['id']]);
        $credited = $st->fetchAll(PDO::FETCH_COLUMN);
        if (array_diff($open, $credited)) $status = 'Confirming';
        elseif ($credited && $status !== 'Review') $status = 'Paid';
        $pdo->prepare('UPDATE crypto_deposits SET status = ? WHERE id = ?')->execute([$status, $dep['id']]);
        $pdo->exec('COMMIT');
    } catch (Throwable $e) { $pdo->exec('ROLLBACK'); throw $e; }
    return $status;
}

/**
 * Check a deposit for someone who is waiting, but not more often than every $gap seconds.
 * Returns ['checked' => bool, 'failed' => bool, 'added' => USD credited].
 */
function crypto_refresh(array $dep, int $gap): array {
    $st = db()->prepare("UPDATE crypto_deposits SET checked_at = CURRENT_TIMESTAMP WHERE id = ? AND (checked_at IS NULL OR checked_at <= datetime('now', ?))");
    $st->execute([$dep['id'], "-$gap seconds"]);
    if ($st->rowCount() === 0) return ['checked' => false, 'failed' => false, 'added' => 0.0];
    $sum = function () use ($dep): float {
        $st = db()->prepare('SELECT COALESCE(SUM(usd),0) FROM crypto_payments WHERE deposit_id = ?');
        $st->execute([$dep['id']]);
        return (float)$st->fetchColumn();
    };
    $before = $sum();
    // Let the customer's other pages load while we wait for CryptAPI.
    $session = session_status() === PHP_SESSION_ACTIVE;
    if ($session) session_write_close();
    $failed = false;
    try { crypto_check($dep); }
    catch (Throwable $e) { $failed = true; error_log("Crypto deposit {$dep['id']}: " . $e->getMessage()); }
    if ($session) session_start();
    return ['checked' => true, 'failed' => $failed, 'added' => round($sum() - $before, 2)];
}

/** Refresh several deposits and show one message about the result. Stops after about 20 seconds. */
function crypto_refresh_all(array $deposits, int $gap): void {
    $end = time() + 20;
    $n = $failed = 0; $added = 0.0;
    foreach ($deposits as $dep) {
        if (time() >= $end) break;
        $r = crypto_refresh($dep, $gap);
        $n += (int)$r['checked']; $failed += (int)$r['failed']; $added += $r['added'];
    }
    if ($added > 0) flash('success', 'Payment received. ' . money($added) . ' was added.');
    elseif ($failed) flash('error', 'The payment status could not be checked right now. Please try again in a minute.');
    elseif ($n === 0 && $deposits) flash('info', 'The status was checked a few seconds ago.');
    else flash('info', 'Status checked. There are no new completed payments.');
}

/** Cron: look at recent deposits in case a notice was missed. Every 4 minutes on the first day, then hourly for two weeks. */
function crypto_check_recent(): int {
    $rows = db()->query("SELECT * FROM crypto_deposits WHERE created_at > datetime('now','-14 days') AND (checked_at IS NULL
        OR checked_at < datetime('now', CASE WHEN created_at > datetime('now','-1 day') THEN '-4 minutes' ELSE '-60 minutes' END))
        ORDER BY checked_at LIMIT 100")->fetchAll();
    $n = $failed = 0;
    $end = time() + 120;
    foreach ($rows as $dep) {
        if ($failed >= 3 || time() >= $end) break; // CryptAPI is down or slow: don't hold up the orders
        try { crypto_check($dep); $n++; $failed = 0; }
        catch (Throwable $e) { $failed++; error_log("Crypto deposit {$dep['id']}: " . $e->getMessage()); }
    }
    return $n;
}
