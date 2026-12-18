<?php
const DB_VERSION = 2;

/**
 * A random order number such as 7KQ2M9XD that no order has yet. Call inside a transaction; the unique
 * index on orders.code also refuses a repeat. Without 0, O, 1, I and L, which are easy to mix up.
 */
function new_order_code(PDO $pdo): string {
    $letters = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    $st = $pdo->prepare('SELECT 1 FROM orders WHERE code = ?');
    do {
        $code = '';
        for ($i = 0; $i < 8; $i++) $code .= $letters[random_int(0, strlen($letters) - 1)];
        $st->execute([$code]);
    } while (!preg_match('~\d~', $code) || !preg_match('~[A-Z]~', $code) || $st->fetchColumn());
    return $code;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $path = cfg('db_path');
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000; PRAGMA foreign_keys = ON; PRAGMA journal_mode = WAL;');
    // Set up the tables once, not on every page view. Raise DB_VERSION when migrate() changes.
    if ((int)$pdo->query('PRAGMA user_version')->fetchColumn() < DB_VERSION) {
        $pdo->exec('BEGIN IMMEDIATE');
        try {
            migrate($pdo);
            $pdo->exec('PRAGMA user_version = ' . DB_VERSION);
            $pdo->exec('COMMIT');
        } catch (Throwable $e) { $pdo->exec('ROLLBACK'); throw $e; }
    }
    return $pdo;
}

function migrate(PDO $pdo): void {
    $pdo->exec(<<<SQL
    CREATE TABLE IF NOT EXISTS users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        email TEXT UNIQUE NOT NULL,
        name TEXT NOT NULL,
        password TEXT NOT NULL,
        balance REAL NOT NULL DEFAULT 0,
        is_admin INTEGER NOT NULL DEFAULT 0, -- not used: the admin is admin_email in config.php
        google_id TEXT,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS services (
        id INTEGER PRIMARY KEY,              -- SMMTurk service id
        name TEXT NOT NULL,
        category TEXT NOT NULL,
        type TEXT,
        provider_rate REAL NOT NULL,         -- SMMTurk price per 1000
        custom_rate REAL,                    -- your price per 1000 (NULL = use markup)
        min INTEGER NOT NULL DEFAULT 1,
        max INTEGER NOT NULL DEFAULT 1000000,
        refill INTEGER NOT NULL DEFAULT 0,
        cancel INTEGER NOT NULL DEFAULT 0,
        description TEXT,
        enabled INTEGER NOT NULL DEFAULT 1,
        created_at TEXT,                     -- when it was first synced
        updated_at TEXT,
        kind TEXT NOT NULL DEFAULT 'Other',  -- service_kind(): Followers, Likes, ...
        platform TEXT NOT NULL DEFAULT ''   -- logo_key() of the name and category
    );
    CREATE TABLE IF NOT EXISTS orders (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        code TEXT,                           -- the order number customers see
        user_id INTEGER NOT NULL REFERENCES users(id),
        service_id INTEGER NOT NULL,
        service_name TEXT NOT NULL,
        link TEXT NOT NULL,
        quantity INTEGER NOT NULL,
        charge REAL NOT NULL,
        provider_order_id TEXT,
        provider_charge REAL,
        status TEXT NOT NULL DEFAULT 'Pending',
        start_count INTEGER,
        remains INTEGER,
        refunded REAL NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT
    );
    CREATE TABLE IF NOT EXISTS transactions (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL REFERENCES users(id),
        amount REAL NOT NULL,
        type TEXT NOT NULL,                  -- deposit | order | refund | adjust
        note TEXT,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS saved_services (
        user_id INTEGER NOT NULL REFERENCES users(id),
        service_id INTEGER NOT NULL,
        PRIMARY KEY (user_id, service_id)
    );
    CREATE TABLE IF NOT EXISTS tickets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL REFERENCES users(id),
        topic TEXT NOT NULL,
        subject TEXT NOT NULL,
        order_id INTEGER,
        status TEXT NOT NULL DEFAULT 'Open', -- Open (waiting for staff) | Answered | Closed
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE TABLE IF NOT EXISTS ticket_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ticket_id INTEGER NOT NULL REFERENCES tickets(id),
        user_id INTEGER NOT NULL REFERENCES users(id),
        is_staff INTEGER NOT NULL DEFAULT 0,
        body TEXT NOT NULL,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE INDEX IF NOT EXISTS idx_tickets_user ON tickets(user_id);
    CREATE INDEX IF NOT EXISTS idx_messages_ticket ON ticket_messages(ticket_id);
    CREATE TABLE IF NOT EXISTS crypto_deposits (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL REFERENCES users(id),
        coin TEXT NOT NULL,                  -- btc | eth | sol
        usd REAL NOT NULL,                   -- what the customer asked to add
        amount TEXT NOT NULL,                -- the same in coins
        token TEXT NOT NULL UNIQUE,
        callback_url TEXT NOT NULL,          -- identifies the deposit at CryptAPI
        address_in TEXT NOT NULL,            -- where the customer pays
        address_out TEXT NOT NULL,           -- your wallet
        qr TEXT NOT NULL DEFAULT '',
        status TEXT NOT NULL DEFAULT 'Waiting', -- Waiting | Confirming | Paid | Rejected | Review
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
        checked_at TEXT
    );
    CREATE TABLE IF NOT EXISTS crypto_payments (
        uuid TEXT PRIMARY KEY,               -- CryptAPI's id, so a payment is credited once
        deposit_id INTEGER NOT NULL REFERENCES crypto_deposits(id),
        txid_in TEXT, txid_out TEXT,
        value_coin TEXT NOT NULL,
        price REAL NOT NULL,
        usd REAL NOT NULL,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    CREATE INDEX IF NOT EXISTS idx_deposits_user ON crypto_deposits(user_id);
    CREATE INDEX IF NOT EXISTS idx_payments_deposit ON crypto_payments(deposit_id);
    CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT);
    CREATE INDEX IF NOT EXISTS idx_orders_user ON orders(user_id);
    CREATE INDEX IF NOT EXISTS idx_orders_status ON orders(status);
    SQL);
    // Databases made before Google sign-in don't have these columns yet.
    $cols = $pdo->query('PRAGMA table_info(users)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('google_id', $cols, true)) $pdo->exec('ALTER TABLE users ADD COLUMN google_id TEXT');
    $cols = $pdo->query('PRAGMA table_info(services)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('created_at', $cols, true)) $pdo->exec('ALTER TABLE services ADD COLUMN created_at TEXT');
    if (!in_array('platform', $cols, true)) $pdo->exec("ALTER TABLE services ADD COLUMN platform TEXT NOT NULL DEFAULT ''");
    if (!in_array('kind', $cols, true)) $pdo->exec("ALTER TABLE services ADD COLUMN kind TEXT NOT NULL DEFAULT 'Other'");
    $cols = $pdo->query('PRAGMA table_info(orders)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('code', $cols, true)) $pdo->exec('ALTER TABLE orders ADD COLUMN code TEXT');
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_orders_code ON orders(code)');
    // Orders from before random order numbers, and the payment history lines that name them.
    $up = $pdo->prepare('UPDATE orders SET code = ? WHERE id = ?');
    foreach ($pdo->query('SELECT id FROM orders WHERE code IS NULL')->fetchAll(PDO::FETCH_COLUMN) as $id) $up->execute([new_order_code($pdo), $id]);
    $codes = $pdo->query('SELECT id, code FROM orders')->fetchAll(PDO::FETCH_KEY_PAIR);
    $up = $pdo->prepare('UPDATE transactions SET note = ? WHERE id = ?');
    foreach ($pdo->query("SELECT id, note FROM transactions WHERE note LIKE 'Order #%'")->fetchAll() as $t) {
        if (preg_match('~^Order #(\d+)(?= |$)(.*)$~s', $t['note'], $m) && isset($codes[(int)$m[1]])) $up->execute(['Order #' . $codes[(int)$m[1]] . $m[2], $t['id']]);
    }
    $pdo->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_users_google ON users(google_id)');
}

/** True on Render when the database is not on a persistent disk, so every restart would erase it. */
function database_is_temporary(): bool {
    if (!getenv('RENDER') || !is_readable('/proc/mounts')) return false;
    $dir = realpath(dirname((string)cfg('db_path'))) ?: '';
    foreach (file('/proc/mounts') as $line) {
        $mount = explode(' ', $line)[1] ?? '/';
        if ($mount !== '/' && str_starts_with($dir . '/', rtrim($mount, '/') . '/')) return false;
    }
    return true;
}

/** Add (or subtract) balance and log it. Call inside a transaction. */
function ledger(int $userId, float $amount, string $type, string $note = ''): void {
    db()->prepare('UPDATE users SET balance = balance + ? WHERE id = ?')->execute([$amount, $userId]);
    db()->prepare('INSERT INTO transactions(user_id, amount, type, note) VALUES (?,?,?,?)')
        ->execute([$userId, $amount, $type, $note]);
}
