<?php
function page_header(string $title, string $active = ''): void {
    $u = current_user();
    $site = e(cfg('site_name'));
    $css = e(base_url('assets/style.css')) . '?v=25';
    $font = e(base_url('assets/fonts/pixelify-sans.woff2'));
    $sky = e(base_url('assets/sky.js')) . '?v=3';
    $icon = e(base_url('assets/logo-mark.svg')) . '?v=2';
    $fav = e(base_url('assets/favicon-32.png')) . '?v=2';
    $touch = e(base_url('assets/apple-touch-icon.png')) . '?v=2';
    $home = e(base_url('index.php'));
    $gtm = preg_match('~^GTM-[A-Z0-9]+$~', (string)cfg('gtm_id')) ? cfg('gtm_id') : '';
    $tag = $gtm === '' ? '' : <<<TAG
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
</script>
<script async src="https://www.googletagmanager.com/gtm.js?id={$gtm}"></script>
TAG;
    $noscript = $gtm === '' ? '' : '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . $gtm . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>';
    $nav = fn($href, $label, $key, $cls = '') =>
        '<a href="' . e(base_url($href)) . '" class="' . trim($cls . ($active === $key ? ' active' : '')) . '"'
        . ($active === $key ? ' aria-current="page"' : '') . '>' . $label . '</a>';
    echo <<<HTML
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$title} · {$site}</title>
<meta name="theme-color" content="#02050c">
{$tag}
<link rel="preload" href="{$font}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="{$css}">
<link rel="icon" type="image/svg+xml" href="{$icon}">
<link rel="icon" type="image/png" sizes="32x32" href="{$fav}">
<link rel="apple-touch-icon" href="{$touch}">
</head><body>{$noscript}
<div class="sky" aria-hidden="true"><canvas></canvas></div><script src="{$sky}"></script>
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
    $js = e(base_url('assets/app.js')) . '?v=16';
    $nav = e(base_url('assets/nav.js')) . '?v=6';
    $picker = e(base_url('assets/picker.js')) . '?v=5';
    $links = ['services.php' => 'Services', 'how-it-works.php' => 'How it works', 'help.php' => 'Help', 'support.php' => 'Support',
        'terms.php' => 'Terms', 'refunds.php' => 'Refunds', 'privacy.php' => 'Privacy'];
    $html = '';
    foreach ($links as $href => $label) $html .= '<a href="' . e(base_url($href)) . '">' . $label . '</a> ';
    $contact = trim((string)setting('support_contact', ''));
    $contact = $contact !== '' ? ' · ' . contact_html($contact) : '';
    echo "</main><footer class=\"foot\"><div class=\"wrap\"><p class=\"foot-links\">{$html}</p><p>© {$year} {$site}{$contact}</p></div></footer><script src=\"{$picker}\"></script><script src=\"{$js}\"></script><script src=\"{$nav}\"></script></body></html>";
}

/** Support contact as a link when it is an email address or URL. */
function contact_html(string $c): string {
    if (filter_var($c, FILTER_VALIDATE_EMAIL)) return '<a href="mailto:' . e($c) . '">' . e($c) . '</a>';
    if (preg_match('~^https?://~i', $c)) return '<a href="' . e($c) . '" rel="noopener">' . e($c) . '</a>';
    return e($c);
}

function status_help(string $s): string {
    return [
        'Pending'     => 'We got it, it hasn\'t started yet.',
        'In progress' => 'It\'s being delivered.',
        'Processing'  => 'About to start.',
        'Completed'   => 'All done.',
        'Partial'     => 'Only some of it could be delivered. The rest was refunded to your balance.',
        'Canceled'    => 'Stopped. The money went back to your balance.',
        'Refunded'    => 'The charge was refunded to your balance.',
        'Failed'      => 'The order could not be placed. The charge was returned to your balance.',
    ][$s] ?? '';
}

function status_badge(string $s): string {
    $cls = strtolower(str_replace(' ', '-', $s));
    return '<span class="status ' . e($cls) . '">' . e($s) . '</span>';
}
