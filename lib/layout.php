<?php
function page_header(string $title, string $active = ''): void {
    $u = current_user();
    $site = e(cfg('site_name'));
    $css = e(base_url('assets/style.css')) . '?v=14';
    $icon = e(base_url('assets/logo-mark.svg'));
    $fav = e(base_url('assets/favicon-32.png'));
    $touch = e(base_url('assets/apple-touch-icon.png'));
    $home = e(base_url('index.php'));
    $nav = fn($href, $label, $key, $cls = '') =>
        '<a href="' . e(base_url($href)) . '" class="' . trim($cls . ($active === $key ? ' active' : '')) . '"'
        . ($active === $key ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    echo <<<HTML
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$title} · {$site}</title>
<link rel="stylesheet" href="{$css}">
<link rel="icon" type="image/svg+xml" href="{$icon}">
<link rel="icon" type="image/png" sizes="32x32" href="{$fav}">
<link rel="apple-touch-icon" href="{$touch}">
</head><body>
<header class="topbar"><div class="wrap">
<a class="brand" href="{$home}"><img src="{$icon}" alt="">{$site}</a>
<button class="menu-btn" type="button" aria-expanded="false" onclick="this.setAttribute('aria-expanded', document.body.classList.toggle('nav-open'))">Menu</button>
<nav>
HTML;
    if ($u) {
        echo $nav('order.php', 'New order', 'order');
        echo $nav('orders.php', 'My orders', 'orders');
        echo $nav('services.php', 'Services', 'services');
        echo $nav('funds.php', 'Add funds', 'funds');
        echo $nav('support.php', 'Support', 'support');
        if ($u['is_admin']) echo $nav('admin/index.php', 'Admin', 'admin');
        echo '<span class="balance push">Balance ' . money($u['balance']) . '</span>';
        echo $nav('account.php', 'Account', 'account');
        echo $nav('logout.php', 'Log out', 'logout');
    } else {
        echo $nav('how-it-works.php', 'How it works', 'how');
        echo $nav('services.php', 'Services', 'services');
        echo $nav('platforms.php', 'Platforms', 'platforms');
        echo $nav('help.php', 'Help', 'help');
        echo $nav('login.php', 'Sign in', 'login', 'btn push');
    }
    echo '</nav></div></header><main class="wrap">';
    foreach ($_SESSION['flash'] ?? [] as [$type, $msg]) {
        echo '<div class="flash ' . e($type) . '" role="status">' . e($msg) . '</div>';
    }
    unset($_SESSION['flash']);
}

function page_footer(): void {
    $year = date('Y'); $site = e(cfg('site_name'));
    $js = e(base_url('assets/app.js')) . '?v=11';
    $picker = e(base_url('assets/picker.js')) . '?v=2';
    $cols = [
        'Services' => ['platforms.php' => 'Platforms', 'services.php' => 'All services', 'index.php#youtube' => 'YouTube calculator'],
        'Your account' => ['order.php' => 'New order', 'orders.php' => 'My orders', 'saved.php' => 'Saved services', 'funds.php' => 'Add funds'],
        'Help' => ['how-it-works.php' => 'How it works', 'help.php' => 'Help center', 'support.php' => 'Support tickets'],
        'Policies' => ['terms.php' => 'Terms of service', 'refunds.php' => 'Refund policy', 'privacy.php' => 'Privacy policy'],
    ];
    if (!platform_services('youtube')) unset($cols['Services']['index.php#youtube']);
    $html = '';
    foreach ($cols as $title => $links) {
        $html .= '<div><b>' . $title . '</b>';
        foreach ($links as $href => $label) $html .= '<a href="' . e(base_url($href)) . '">' . $label . '</a>';
        $html .= '</div>';
    }
    $contact = trim((string)setting('support_contact', ''));
    $contact = $contact !== '' ? ' · ' . contact_html($contact) : '';
    echo "</main><footer class=\"foot\"><div class=\"wrap\"><div class=\"foot-cols\">{$html}</div><p>© {$year} {$site}{$contact}</p></div></footer><script src=\"{$picker}\"></script><script src=\"{$js}\"></script></body></html>";
}

/** Support contact as a link when it is an email address or URL. */
function contact_html(string $c): string {
    if (filter_var($c, FILTER_VALIDATE_EMAIL)) return '<a href="mailto:' . e($c) . '">' . e($c) . '</a>';
    if (preg_match('~^https?://~i', $c)) return '<a href="' . e($c) . '" rel="noopener">' . e($c) . '</a>';
    return e($c);
}

function status_help(string $s): string {
    return [
        'Pending'     => 'We have received the order and it is waiting to start.',
        'In progress' => 'Delivery has started.',
        'Processing'  => 'The order is being prepared for delivery.',
        'Completed'   => 'The full quantity has been delivered.',
        'Partial'     => 'Only part of the quantity could be delivered. The rest is refunded to your balance.',
        'Canceled'    => 'The order was stopped and the charge is refunded to your balance.',
        'Refunded'    => 'The charge was refunded to your balance.',
        'Failed'      => 'The order could not be placed. The charge was returned to your balance.',
    ][$s] ?? '';
}

function status_badge(string $s): string {
    $cls = strtolower(str_replace(' ', '-', $s));
    return '<span class="status ' . e($cls) . '">' . e($s) . '</span>';
}
