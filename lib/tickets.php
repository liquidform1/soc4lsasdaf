<?php
const TICKET_TOPICS = ['Order', 'Refill', 'Payment', 'Account', 'Other'];
const TICKET_MAX = 5000;

/** Seconds until this customer may open another ticket (0 = now). */
function ticket_wait(int $userId): int {
    return cooldown_left('SELECT MAX(julianday(created_at)) FROM tickets WHERE user_id=?', [$userId], TICKET_COOLDOWN);
}

/** Seconds until this customer may send another message, in any ticket (0 = now). */
function message_wait(int $userId): int {
    return cooldown_left('SELECT MAX(julianday(created_at)) FROM ticket_messages WHERE user_id=? AND is_staff=0', [$userId], MESSAGE_COOLDOWN);
}

/**
 * Run $save unless $wait says the customer must wait, and return whether it ran.
 * The database is locked first, so two requests at the same moment can't both get through.
 */
function with_cooldown(callable $wait, string $message, callable $save): bool {
    $pdo = db();
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $left = $wait();
        if ($left === 0) $save();
        $pdo->exec('COMMIT');
    } catch (Throwable $e) { $pdo->exec('ROLLBACK'); throw $e; }
    if ($left > 0) flash('error', sprintf($message, wait_text($left)));
    return $left === 0;
}

/** Trimmed message, or null after setting an error when it is empty or too long. */
function ticket_body(): ?string {
    $body = is_string($_POST['body'] ?? null) ? trim($_POST['body']) : '';
    if ($body === '') { flash('error', 'Write a message first.'); return null; }
    if (strlen($body) > TICKET_MAX) { flash('error', 'That message is too long. Please shorten it.'); return null; }
    return $body;
}

/** Add a message and move the ticket to its next status. Call inside a transaction. */
function ticket_post(int $ticketId, int $userId, bool $staff, string $body): void {
    db()->prepare('INSERT INTO ticket_messages(ticket_id,user_id,is_staff,body,created_at) VALUES (?,?,?,?,strftime(\'%Y-%m-%d %H:%M:%f\',\'now\'))')->execute([$ticketId, $userId, $staff ? 1 : 0, $body]);
    db()->prepare('UPDATE tickets SET status=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$staff ? 'Answered' : 'Open', $ticketId]);
}

function ticket_thread(int $ticketId, bool $forStaff): string {
    $st = db()->prepare('SELECT m.*, u.name FROM ticket_messages m JOIN users u ON u.id=m.user_id WHERE ticket_id=? ORDER BY m.id');
    $st->execute([$ticketId]);
    $h = '<ol class="thread">';
    foreach ($st as $m) {
        $who = $m['is_staff'] ? ($forStaff ? $m['name'] . ' (support)' : 'Support') : ($forStaff ? $m['name'] : 'You');
        $h .= '<li' . ($m['is_staff'] ? ' class="staff"' : '') . '><p class="muted"><b>' . e($who) . '</b> ' . e(substr($m['created_at'], 0, 16)) . '</p><p>' . nl2br(e($m['body'])) . '</p></li>';
    }
    return $h . '</ol>';
}

function order_code(int $orderId): string {
    $st = db()->prepare('SELECT code FROM orders WHERE id = ?');
    $st->execute([$orderId]);
    return (string)$st->fetchColumn();
}

function open_ticket_count(): int { return (int)db()->query("SELECT COUNT(*) FROM tickets WHERE status='Open'")->fetchColumn(); }
