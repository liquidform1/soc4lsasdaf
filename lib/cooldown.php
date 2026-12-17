<?php
// How long customers must wait, in seconds. Change the numbers here.
const ORDER_COOLDOWN   = 25 * 60; // before ordering the same service again
const TICKET_COOLDOWN  = 10 * 60; // between new support tickets
const MESSAGE_COOLDOWN = 3;       // between support messages

/** Seconds left to wait. $lastSql must return the julianday() of the last time, or NULL for never. */
function cooldown_left(string $lastSql, array $params, int $seconds): int {
    $st = db()->prepare("SELECT (julianday('now') - ($lastSql)) * 86400");
    $st->execute($params);
    $passed = $st->fetchColumn();
    return $passed === null || $passed === false ? 0 : min($seconds, max(0, (int)ceil($seconds - round((float)$passed, 2))));
}

function wait_text(int $seconds): string {
    [$n, $unit] = $seconds > 60 ? [(int)ceil($seconds / 60), 'minute'] : [$seconds, 'second'];
    return "$n $unit" . ($n === 1 ? '' : 's');
}

/** Seconds until this customer may order this service again (0 = now). Orders that could not be placed don't count. */
function order_wait(int $userId, int $serviceId): int {
    return cooldown_left("SELECT MAX(julianday(created_at)) FROM orders WHERE user_id=? AND service_id=? AND status<>'Failed'", [$userId, $serviceId], ORDER_COOLDOWN);
}
