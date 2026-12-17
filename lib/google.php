<?php
/**
 * "Sign in with Google" (OpenID Connect, authorization code flow with PKCE).
 * Switched on by setting google_client_id and google_client_secret in config.php.
 */
const GOOGLE_AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
const GOOGLE_TOKEN_URL = 'https://oauth2.googleapis.com/token';

/** Errors whose message is safe to show to the person signing in. */
class GoogleSignInError extends RuntimeException {}

/** Client 'id' or 'secret', without spaces picked up while copying. */
function google_cfg(string $k): string { return trim((string)cfg('google_client_' . $k)); }

function google_enabled(): bool {
    return google_cfg('id') !== '' && google_cfg('secret') !== '';
}

/** Must match an "Authorized redirect URI" in Google exactly. */
function google_redirect_uri(): string { return site_url('google-callback.php'); }

function b64url(string $s): string { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

/** Remember this attempt in the session and return Google's sign-in address. */
function google_start(): string {
    $verifier = b64url(random_bytes(48));
    $_SESSION['google'] = ['state' => b64url(random_bytes(24)), 'nonce' => b64url(random_bytes(24)),
        'verifier' => $verifier, 'time' => time()];
    return GOOGLE_AUTH_URL . '?' . http_build_query([
        'client_id' => google_cfg('id'), 'redirect_uri' => google_redirect_uri(),
        'response_type' => 'code', 'scope' => 'openid email profile',
        'state' => $_SESSION['google']['state'], 'nonce' => $_SESSION['google']['nonce'],
        'code_challenge' => b64url(hash('sha256', $verifier, true)), 'code_challenge_method' => 'S256',
        'prompt' => 'select_account',
    ]);
}

/** Swap the one-time code for the person's verified Google identity. */
function google_identity(string $code, array $attempt): array {
    $ch = curl_init(GOOGLE_TOKEN_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
        CURLOPT_POSTFIELDS => http_build_query([
            'code' => $code, 'client_id' => google_cfg('id'), 'client_secret' => google_cfg('secret'),
            'redirect_uri' => google_redirect_uri(), 'grant_type' => 'authorization_code',
            'code_verifier' => $attempt['verifier'],
        ]),
    ]);
    curl_trust($ch);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    if ($raw === false) {
        error_log('Google sign-in: ' . $err);
        throw new GoogleSignInError('This site could not reach Google. Please try again in a moment.');
    }
    $res = json_decode($raw, true);
    $code = (string)($res['error'] ?? '');
    if (in_array($code, ['invalid_client', 'redirect_uri_mismatch', 'unauthorized_client'], true)) {
        error_log("Google sign-in is set up incorrectly: $code " . ($res['error_description'] ?? ''));
        throw new GoogleSignInError("Google sign-in is not set up correctly on this site ($code).");
    }
    if (empty($res['id_token'])) {
        throw new RuntimeException('Google token error: ' . ($res['error'] ?? 'no id_token') . ' ' . ($res['error_description'] ?? ''));
    }

    // The token came straight from Google over HTTPS, so its claims are checked here
    // without also checking the signature (allowed by OpenID Connect Core 3.1.3.7).
    $part = explode('.', $res['id_token'])[1] ?? '';
    $c = json_decode((string)base64_decode(strtr($part, '-_', '+/')), true);
    if (!is_array($c)
        || !in_array($c['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
        || ($c['aud'] ?? '') !== google_cfg('id')
        || (int)($c['exp'] ?? 0) < time() - 60
        || !hash_equals($attempt['nonce'], (string)($c['nonce'] ?? ''))
        || empty($c['sub'])) throw new RuntimeException('Google returned an invalid id_token.');
    if (empty($c['email']) || !filter_var($c['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
        throw new GoogleSignInError('Your Google account has no verified email address.');
    }
    $email = strtolower((string)$c['email']);
    return ['id' => (string)$c['sub'], 'email' => $email, 'name' => trim((string)($c['name'] ?? '')) ?: strstr($email, '@', true)];
}

/** The sign-in button, or a note when no credentials have been added yet. */
function google_button(): string {
    if (!google_enabled()) {
        return '<p>Signing in is not available yet.</p><p class="muted">If you run this site, add your Google client ID and secret to its settings. '
            . 'The redirect address to give Google is <code>' . e(google_redirect_uri()) . '</code></p>';
    }
    return '<a class="btn plain google" href="' . e(base_url('google-login.php')) . '"><img src="'
        . e(base_url('assets/google.svg')) . '" alt="" width="18" height="18">Sign in with Google</a>';
}
