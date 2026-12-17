<?php
// ============================================================
//  BoostPanel configuration — edit these values before launch
// ============================================================

// Every value with getenv() can also be set as an environment variable (used by Docker).

return [
    // Your site's display name
    'site_name'    => 'BoostPanel',

    // Full address of the site, e.g. https://yoursite.com (include the sub-folder if there is one).
    'site_url'     => getenv('SITE_URL') ?: '',

    // The Google email of the admin. Only this account has admin access.
    // If this is empty, nobody is admin.
    'admin_email'  => getenv('ADMIN_EMAIL') ?: 'aidenajsj@gmail.com',

    // Sign in with Google, the only way to sign in. Nobody can sign in until both are filled in. Steps are in README.md.
    'google_client_id'     => getenv('GOOGLE_CLIENT_ID') ?: '',
    'google_client_secret' => getenv('GOOGLE_CLIENT_SECRET') ?: '',

    // SMMTurk API (find your key in SMMTurk -> Account -> API)
    'api_url'      => getenv('SMM_API_URL') ?: 'https://smmturk.org/api/v2',
    'api_key'      => getenv('SMM_API_KEY') ?: 'PUT_YOUR_SMMTURK_API_KEY_HERE',

    // Default profit markup applied to SMMTurk's rate (1.35 = +35%).
    // You can also override the price per service in the admin panel.
    'default_markup' => 1.35,

    // Currency symbol shown to customers
    'currency'     => '$',

    // SQLite database file (keep it outside the public web root if you can)
    'db_path'      => getenv('DB_PATH') ?: __DIR__ . '/data/panel.sqlite',

    // Secret used by cron.php?key=... when called over HTTP (does nothing until you change it)
    'cron_key'     => getenv('CRON_KEY') ?: 'change-this-cron-secret',
];
