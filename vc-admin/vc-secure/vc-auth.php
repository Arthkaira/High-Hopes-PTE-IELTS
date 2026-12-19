<?php
declare(strict_types=1);

defined('VC_SECURE') or die('Direct access not permitted.');

require_once __DIR__ . '/vc-users.php';

function vc_admin_is_https(): bool
{
    return !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off';
}

function vc_admin_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $params = session_get_cookie_params();
    session_name('vc_admin_session');
    session_set_cookie_params(
        array(
            'lifetime' => 0,
            'path' => $params['path'] ?: '/',
            'domain' => $params['domain'] ?? '',
            'secure' => vc_admin_is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        )
    );
    session_start();
}

function vc_admin_flash_set(string $type, string $message): void
{
    vc_admin_start_session();
    $_SESSION['vc_admin_flash'] = array(
        'type' => $type,
        'message' => $message,
    );
}

function vc_admin_flash_pull(): ?array
{
    vc_admin_start_session();
    if (empty($_SESSION['vc_admin_flash']) || !is_array($_SESSION['vc_admin_flash'])) {
        return null;
    }

    $flash = $_SESSION['vc_admin_flash'];
    unset($_SESSION['vc_admin_flash']);
    return $flash;
}

function vc_admin_csrf_token(): string
{
    vc_admin_start_session();
    if (empty($_SESSION['vc_admin_csrf_token']) || !is_string($_SESSION['vc_admin_csrf_token'])) {
        $_SESSION['vc_admin_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['vc_admin_csrf_token'];
}

function vc_admin_verify_csrf(?string $token): bool
{
    vc_admin_start_session();
    if (!is_string($token) || $token === '') {
        return false;
    }

    $sessionToken = $_SESSION['vc_admin_csrf_token'] ?? '';
    return is_string($sessionToken) && $sessionToken !== '' && hash_equals($sessionToken, $token);
}

function vc_admin_current_user(): ?array
{
    static $user = false;
    static $loadedUserId = null;

    vc_admin_start_session();

    $userId = (int) ($_SESSION['vc_admin_user_id'] ?? 0);
    if ($user !== false && $loadedUserId === $userId) {
        return $user;
    }

    if ($userId < 1) {
        $loadedUserId = 0;
        $user = null;
        return $user;
    }

    $loadedUser = vc_admin_fetch_user_by_id($userId);
    if ($loadedUser === null || !$loadedUser['is_active']) {
        vc_admin_logout(false);
        $loadedUserId = 0;
        $user = null;
        return $user;
    }

    $loadedUserId = $userId;
    $user = $loadedUser;
    return $user;
}

function vc_admin_user_is_developer(?array $user = null): bool
{
    $user = $user ?? vc_admin_current_user();
    return is_array($user) && (($user['user_type'] ?? '') === 'developer');
}

function vc_admin_user_can(string $permissionKey, ?array $user = null): bool
{
    $user = $user ?? vc_admin_current_user();
    if (!is_array($user)) {
        return false;
    }

    if (vc_admin_user_is_developer($user)) {
        return true;
    }

    return in_array($permissionKey, (array) ($user['permissions'] ?? array()), true);
}

function vc_admin_user_can_any(array $permissionKeys, ?array $user = null): bool
{
    foreach ($permissionKeys as $permissionKey) {
        if (vc_admin_user_can((string) $permissionKey, $user)) {
            return true;
        }
    }

    return false;
}

function vc_admin_user_display_name(?array $user = null): string
{
    $user = $user ?? vc_admin_current_user();
    if (!is_array($user)) {
        return 'Account';
    }

    return (string) ($user['full_name'] ?? 'Account');
}

function vc_admin_redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function vc_admin_safe_redirect_url(?string $url, ?array $user = null): string
{
    $defaultUrl = vc_admin_first_allowed_url($user);
    $url = vc_admin_filter_redirect_url($url);

    if ($url === '') {
        return $defaultUrl;
    }

    return $url;
}

function vc_admin_first_allowed_url(?array $user = null): string
{
    $user = $user ?? vc_admin_current_user();
    if (!is_array($user)) {
        return vc_admin_dashboard_url();
    }

    foreach (vc_admin_sidebar_definition() as $section) {
        if (($section['kind'] ?? '') !== 'items') {
            continue;
        }

        foreach ((array) ($section['items'] ?? array()) as $item) {
            if (($item['type'] ?? '') === 'link') {
                $permissionKey = (string) ($item['permission'] ?? '');
                if ($permissionKey !== '' && vc_admin_user_can($permissionKey, $user)) {
                    return (string) $item['url'];
                }
                continue;
            }

            if (($item['type'] ?? '') !== 'group') {
                continue;
            }

            if (!empty($item['developer_only']) && !vc_admin_user_is_developer($user)) {
                continue;
            }

            foreach ((array) ($item['children'] ?? array()) as $child) {
                $permissionKey = (string) ($child['permission'] ?? '');
                if ($permissionKey !== '' && vc_admin_user_can($permissionKey, $user)) {
                    return (string) $child['url'];
                }
            }
        }
    }

    return vc_admin_dashboard_url();
}

function vc_admin_require_authentication(string $responseType = 'html'): array
{
    $user = vc_admin_current_user();
    if (is_array($user)) {
        return $user;
    }

    if ($responseType === 'json') {
        vc_json_response(
            array(
                'ok' => false,
                'message' => 'Authentication required.',
            ),
            401
        );
    }

    $requestedUri = (string) ($_SERVER['REQUEST_URI'] ?? vc_admin_dashboard_url());
    $redirectTarget = vc_admin_filter_redirect_url($requestedUri);
    vc_admin_flash_set('warning', 'Please sign in to continue.');

    if ($redirectTarget === '') {
        vc_admin_redirect(vc_admin_login_url());
    }

    vc_admin_redirect(vc_admin_login_url() . '?redirect=' . urlencode($redirectTarget));
}

function vc_admin_handle_forbidden(string $responseType = 'html'): void
{
    if ($responseType === 'json') {
        vc_json_response(
            array(
                'ok' => false,
                'message' => 'You do not have access to this area.',
            ),
            403
        );
    }

    $user = vc_admin_current_user();
    vc_admin_flash_set('danger', 'You do not have access to that page.');
    vc_admin_redirect(vc_admin_first_allowed_url($user));
}

function vc_admin_guard_admin_request(array $options = array()): array
{
    $responseType = (string) ($options['response'] ?? 'html');

    if ($responseType === 'html' && vc_admin_is_login_path((string) ($_SERVER['REQUEST_URI'] ?? ''))) {
        return array();
    }

    $user = vc_admin_require_authentication($responseType);
    $route = vc_admin_current_route_path();

    if ($route === '') {
        return $user;
    }

    $permissionKeys = vc_admin_match_route_permissions($route);
    if ($permissionKeys === null) {
        if (!vc_admin_user_is_developer($user)) {
            vc_admin_handle_forbidden($responseType);
        }

        return $user;
    }

    if (!vc_admin_user_can_any($permissionKeys, $user)) {
        vc_admin_handle_forbidden($responseType);
    }

    return $user;
}

function vc_admin_login(string $identifier, string $password): ?array
{
    vc_admin_start_session();

    $user = vc_admin_fetch_user_for_login($identifier);
    if ($user === null || !$user['is_active']) {
        return null;
    }

    if (!password_verify($password, (string) $user['password_hash'])) {
        return null;
    }

    $newHash = null;
    if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
    }

    $lastLoginIp = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
    $statement = vc_db()->prepare(
        "UPDATE `" . vc_admin_users_table() . "`
         SET `last_login_at` = NOW(),
             `last_login_ip` = :last_login_ip" .
            ($newHash !== null ? ", `password_hash` = :password_hash" : '') . "
         WHERE `id` = :id
         LIMIT 1"
    );

    $params = array(
        ':last_login_ip' => $lastLoginIp,
        ':id' => (int) $user['id'],
    );
    if ($newHash !== null) {
        $params[':password_hash'] = $newHash;
    }
    $statement->execute($params);

    session_regenerate_id(true);
    $_SESSION['vc_admin_user_id'] = (int) $user['id'];
    vc_admin_csrf_token();

    return vc_admin_current_user();
}

function vc_admin_logout(bool $redirect = true): void
{
    vc_admin_start_session();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool)$params['secure'],
            (bool)$params['httponly']
        );
    }

    session_destroy();

    if ($redirect) {
        header('Location: ' . vc_admin_login_url() . '?logout=1');
        exit;
    }
}

if (!defined('VC_ADMIN_SKIP_AUTO_GUARD') || VC_ADMIN_SKIP_AUTO_GUARD !== true) {
    vc_admin_guard_admin_request();
}
