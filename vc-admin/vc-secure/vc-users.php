<?php
declare(strict_types=1);

defined('VC_SECURE') or die('Direct access not permitted.');

if (!function_exists('vc_db')) {
    require_once dirname(__DIR__, 2) . '/vc-db/vc-config.php';
}

require_once __DIR__ . '/vc-access.php';

function vc_admin_users_table(): string
{
    return vc_db_table('usr');
}

function vc_admin_all_assignable_permission_keys(): array
{
    $keys = array();
    foreach (vc_admin_assignable_permissions() as $permissions) {
        foreach (array_keys($permissions) as $key) {
            $keys[] = $key;
        }
    }

    return $keys;
}

function vc_admin_seed_permission_keys(): array
{
    $keys = vc_admin_all_assignable_permission_keys();
    sort($keys);
    return $keys;
}

function vc_admin_users_table_sql(string $tableName): string
{
    return "CREATE TABLE IF NOT EXISTS `{$tableName}` (
        `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        `profile_image_path` VARCHAR(255) NOT NULL DEFAULT '',
        `first_name` VARCHAR(100) NOT NULL,
        `last_name` VARCHAR(100) NOT NULL DEFAULT '',
        `contact_number` VARCHAR(30) NOT NULL DEFAULT '',
        `email` VARCHAR(191) NOT NULL,
        `address` VARCHAR(255) NOT NULL DEFAULT '',
        `city` VARCHAR(100) NOT NULL DEFAULT '',
        `state` VARCHAR(100) NOT NULL DEFAULT '',
        `country` VARCHAR(100) NOT NULL DEFAULT '',
        `user_type` ENUM('developer', 'admin', 'user') NOT NULL DEFAULT 'user',
        `password_hash` VARCHAR(255) NOT NULL,
        `access_json` LONGTEXT NULL,
        `last_login_at` DATETIME NULL DEFAULT NULL,
        `last_login_ip` VARCHAR(45) NOT NULL DEFAULT '',
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `created_by_user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
        `updated_by_user_id` BIGINT UNSIGNED NULL DEFAULT NULL,
        `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uniq_{$tableName}_email` (`email`),
        KEY `idx_{$tableName}_user_type` (`user_type`),
        KEY `idx_{$tableName}_last_login_at` (`last_login_at`),
        KEY `idx_{$tableName}_is_active` (`is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
}

function vc_admin_seed_default_developer(PDO $pdo): void
{
    $table = vc_admin_users_table();
    $permissionsJson = json_encode(vc_admin_seed_permission_keys(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $passwordHash = password_hash('Kuldeep@AK9', PASSWORD_DEFAULT);

    $statement = $pdo->prepare(
        "INSERT INTO `{$table}` (
            `id`,
            `profile_image_path`,
            `first_name`,
            `last_name`,
            `contact_number`,
            `email`,
            `address`,
            `city`,
            `state`,
            `country`,
            `user_type`,
            `password_hash`,
            `access_json`,
            `last_login_at`,
            `last_login_ip`,
            `is_active`
        ) VALUES (
            1,
            '',
            :first_name,
            :last_name,
            :contact_number,
            :email,
            :address,
            :city,
            :state,
            :country,
            'developer',
            :password_hash,
            :access_json,
            NULL,
            '',
            1
        )
        ON DUPLICATE KEY UPDATE
            `first_name` = VALUES(`first_name`),
            `last_name` = VALUES(`last_name`),
            `contact_number` = VALUES(`contact_number`),
            `address` = VALUES(`address`),
            `city` = VALUES(`city`),
            `state` = VALUES(`state`),
            `country` = VALUES(`country`),
            `user_type` = 'developer',
            `access_json` = VALUES(`access_json`),
            `is_active` = 1"
    );

    $statement->execute(
        array(
            ':first_name' => 'Kuldeep',
            ':last_name' => 'Sahu',
            ':contact_number' => '7970057806',
            ':email' => 'kuldeep@arthkaira.com.au',
            ':address' => '904 Ganesh Glory, Ahmedabad, Gujarat, India',
            ':city' => 'Ahmedabad',
            ':state' => 'Gujarat',
            ':country' => 'India',
            ':password_hash' => $passwordHash,
            ':access_json' => $permissionsJson === false ? '[]' : $permissionsJson,
        )
    );
}

function vc_admin_permission_json_to_array(?string $json): array
{
    $decoded = json_decode((string) $json, true);
    if (!is_array($decoded)) {
        return array();
    }

    $validPermissions = array_flip(vc_admin_all_assignable_permission_keys());
    $permissions = array();

    foreach ($decoded as $value) {
        $key = (string) $value;
        if (!isset($validPermissions[$key])) {
            continue;
        }

        $permissions[$key] = $key;
    }

    return array_values($permissions);
}

function vc_admin_permissions_to_json(array $permissions): string
{
    $normalized = vc_admin_permission_json_to_array(json_encode(array_values($permissions), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]');
    $encoded = json_encode(array_values($normalized), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    return $encoded === false ? '[]' : $encoded;
}

function vc_admin_fetch_user_by_id(int $userId): ?array
{
    $statement = vc_db()->prepare(
        "SELECT * FROM `" . vc_admin_users_table() . "` WHERE `id` = :id LIMIT 1"
    );
    $statement->execute(array(':id' => $userId));
    $row = $statement->fetch();

    return is_array($row) ? vc_admin_map_user_row($row) : null;
}

function vc_admin_fetch_user_for_login(string $identifier): ?array
{
    $identifier = trim($identifier);
    if ($identifier === '') {
        return null;
    }

    $statement = vc_db()->prepare(
        "SELECT * FROM `" . vc_admin_users_table() . "`
         WHERE `is_active` = 1
           AND (`email` = :email_identifier OR `contact_number` = :contact_identifier)
         LIMIT 1"
    );
    $statement->execute(
        array(
            ':email_identifier' => $identifier,
            ':contact_identifier' => $identifier,
        )
    );
    $row = $statement->fetch();

    return is_array($row) ? vc_admin_map_user_row($row) : null;
}

function vc_admin_fetch_all_users(): array
{
    $statement = vc_db()->query(
        "SELECT *
         FROM `" . vc_admin_users_table() . "`
         ORDER BY
            CASE `user_type`
                WHEN 'developer' THEN 1
                WHEN 'admin' THEN 2
                ELSE 3
            END,
            `first_name` ASC,
            `last_name` ASC,
            `id` DESC"
    );

    $users = array();
    foreach ($statement->fetchAll() as $row) {
        $users[] = vc_admin_map_user_row($row);
    }

    return $users;
}

function vc_admin_map_user_row(array $row): array
{
    $permissions = vc_admin_permission_json_to_array((string) ($row['access_json'] ?? ''));
    $firstName = trim((string) ($row['first_name'] ?? ''));
    $lastName = trim((string) ($row['last_name'] ?? ''));
    $fullName = trim($firstName . ' ' . $lastName);

    return array(
        'id' => (int) ($row['id'] ?? 0),
        'profile_image_path' => trim((string) ($row['profile_image_path'] ?? '')),
        'first_name' => $firstName,
        'last_name' => $lastName,
        'full_name' => $fullName !== '' ? $fullName : 'User',
        'contact_number' => trim((string) ($row['contact_number'] ?? '')),
        'email' => trim((string) ($row['email'] ?? '')),
        'address' => trim((string) ($row['address'] ?? '')),
        'city' => trim((string) ($row['city'] ?? '')),
        'state' => trim((string) ($row['state'] ?? '')),
        'country' => trim((string) ($row['country'] ?? '')),
        'user_type' => strtolower(trim((string) ($row['user_type'] ?? 'user'))),
        'password_hash' => (string) ($row['password_hash'] ?? ''),
        'permissions' => $permissions,
        'last_login_at' => $row['last_login_at'] ?? null,
        'last_login_ip' => trim((string) ($row['last_login_ip'] ?? '')),
        'is_active' => (int) ($row['is_active'] ?? 0) === 1,
        'created_at' => $row['created_at'] ?? null,
        'updated_at' => $row['updated_at'] ?? null,
    );
}

function vc_admin_user_type_label(string $userType): string
{
    $userType = strtolower(trim($userType));
    if ($userType === 'developer') {
        return 'Developer';
    }

    if ($userType === 'admin') {
        return 'Admin';
    }

    return 'User';
}

function vc_admin_user_access_labels(array $permissions): array
{
    $catalog = vc_admin_permission_catalog();
    $labels = array();

    foreach ($permissions as $permission) {
        if (!isset($catalog[$permission])) {
            continue;
        }

        $labels[] = (string) $catalog[$permission]['label'];
    }

    sort($labels);
    return $labels;
}

function vc_admin_default_profile_image_url(): string
{
    return '/vc-admin/vc-theme/images/faces/face5.jpg';
}

function vc_admin_profile_image_url(?string $storedPath): string
{
    $storedPath = trim((string) $storedPath);
    if ($storedPath === '') {
        return vc_admin_default_profile_image_url();
    }

    if (strpos($storedPath, '/') === 0) {
        return $storedPath;
    }

    return '/' . ltrim(str_replace('\\', '/', $storedPath), '/');
}

function vc_admin_last_login_display($value): string
{
    if (empty($value)) {
        return 'Never';
    }

    $timestamp = strtotime((string) $value);
    if ($timestamp === false) {
        return 'Never';
    }

    return date('d M Y, h:i A', $timestamp);
}

function vc_admin_save_user(array $payload, array $files = array(), ?array $existingUser = null, ?int $actorUserId = null): array
{
    $isUpdate = $existingUser !== null;
    $userId = $isUpdate ? (int) $existingUser['id'] : 0;
    $errors = array();

    $firstName = trim((string) ($payload['first_name'] ?? ''));
    $lastName = trim((string) ($payload['last_name'] ?? ''));
    $contactNumber = trim((string) ($payload['contact_number'] ?? ''));
    $email = strtolower(trim((string) ($payload['email'] ?? '')));
    $address = trim((string) ($payload['address'] ?? ''));
    $city = trim((string) ($payload['city'] ?? ''));
    $state = trim((string) ($payload['state'] ?? ''));
    $country = trim((string) ($payload['country'] ?? ''));
    $userType = strtolower(trim((string) ($payload['user_type'] ?? 'user')));
    $password = (string) ($payload['password'] ?? '');
    $confirmPassword = (string) ($payload['confirm_password'] ?? '');
    $permissions = array_values(array_unique(array_map('strval', (array) ($payload['permissions'] ?? array()))));
    $permissions = vc_admin_permission_json_to_array(json_encode($permissions, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]');

    if ($firstName === '') {
        $errors['first_name'] = 'First name is required.';
    }
    if ($lastName === '') {
        $errors['last_name'] = 'Last name is required.';
    }
    if ($contactNumber === '') {
        $errors['contact_number'] = 'Contact number is required.';
    }
    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'A valid email address is required.';
    }
    if ($address === '') {
        $errors['address'] = 'Address is required.';
    }
    if ($city === '') {
        $errors['city'] = 'City is required.';
    }
    if ($state === '') {
        $errors['state'] = 'State is required.';
    }
    if ($country === '') {
        $errors['country'] = 'Country is required.';
    }
    if (!in_array($userType, array('admin', 'user'), true)) {
        $errors['user_type'] = 'Type must be Admin or User.';
    }
    if (count($permissions) < 1) {
        $errors['permissions'] = 'Select at least one access permission.';
    }

    if (!$isUpdate || $password !== '' || $confirmPassword !== '') {
        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }
        if ($password !== $confirmPassword) {
            $errors['confirm_password'] = 'Confirm password does not match.';
        }
    }

    if (empty($errors['email'])) {
        $statement = vc_db()->prepare(
            "SELECT `id` FROM `" . vc_admin_users_table() . "` WHERE `email` = :email AND `id` <> :id LIMIT 1"
        );
        $statement->execute(array(':email' => $email, ':id' => $userId));
        if ($statement->fetch()) {
            $errors['email'] = 'This email is already registered.';
        }
    }

    if (!empty($errors)) {
        return array('ok' => false, 'errors' => $errors);
    }

    $profileImagePath = $isUpdate ? (string) $existingUser['profile_image_path'] : '';
    if (isset($files['profile_image'])) {
        $uploadResult = vc_admin_store_profile_image($files['profile_image'], $profileImagePath);
        if (!$uploadResult['ok']) {
            return array(
                'ok' => false,
                'errors' => array('profile_image' => $uploadResult['message']),
            );
        }

        if (!empty($uploadResult['path'])) {
            $profileImagePath = (string) $uploadResult['path'];
        }
    }

    $passwordHash = $isUpdate ? (string) $existingUser['password_hash'] : '';
    if ($password !== '') {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    }

    $permissionJson = vc_admin_permissions_to_json($permissions);
    $table = vc_admin_users_table();

    if ($isUpdate) {
        $statement = vc_db()->prepare(
            "UPDATE `{$table}`
             SET `profile_image_path` = :profile_image_path,
                 `first_name` = :first_name,
                 `last_name` = :last_name,
                 `contact_number` = :contact_number,
                 `email` = :email,
                 `address` = :address,
                 `city` = :city,
                 `state` = :state,
                 `country` = :country,
                 `user_type` = :user_type,
                 `password_hash` = :password_hash,
                 `access_json` = :access_json,
                 `updated_by_user_id` = :updated_by_user_id
             WHERE `id` = :id
             LIMIT 1"
        );
        $statement->execute(
            array(
                ':profile_image_path' => $profileImagePath,
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':contact_number' => $contactNumber,
                ':email' => $email,
                ':address' => $address,
                ':city' => $city,
                ':state' => $state,
                ':country' => $country,
                ':user_type' => $userType,
                ':password_hash' => $passwordHash,
                ':access_json' => $permissionJson,
                ':updated_by_user_id' => $actorUserId,
                ':id' => $userId,
            )
        );

        return array('ok' => true, 'user_id' => $userId);
    }

    $statement = vc_db()->prepare(
        "INSERT INTO `{$table}` (
            `profile_image_path`,
            `first_name`,
            `last_name`,
            `contact_number`,
            `email`,
            `address`,
            `city`,
            `state`,
            `country`,
            `user_type`,
            `password_hash`,
            `access_json`,
            `created_by_user_id`,
            `updated_by_user_id`
        ) VALUES (
            :profile_image_path,
            :first_name,
            :last_name,
            :contact_number,
            :email,
            :address,
            :city,
            :state,
            :country,
            :user_type,
            :password_hash,
            :access_json,
            :created_by_user_id,
            :updated_by_user_id
        )"
    );
    $statement->execute(
        array(
            ':profile_image_path' => $profileImagePath,
            ':first_name' => $firstName,
            ':last_name' => $lastName,
            ':contact_number' => $contactNumber,
            ':email' => $email,
            ':address' => $address,
            ':city' => $city,
            ':state' => $state,
            ':country' => $country,
            ':user_type' => $userType,
            ':password_hash' => $passwordHash,
            ':access_json' => $permissionJson,
            ':created_by_user_id' => $actorUserId,
            ':updated_by_user_id' => $actorUserId,
        )
    );

    return array('ok' => true, 'user_id' => (int) vc_db()->lastInsertId());
}

function vc_admin_store_profile_image(array $file, string $currentPath = ''): array
{
    if (!isset($file['error']) || (int) $file['error'] === UPLOAD_ERR_NO_FILE) {
        return array('ok' => true, 'path' => $currentPath);
    }

    if ((int) $file['error'] !== UPLOAD_ERR_OK) {
        return array('ok' => false, 'message' => 'Profile image upload failed.');
    }

    $tmpName = (string) ($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return array('ok' => false, 'message' => 'Invalid profile image upload.');
    }

    if ((int) ($file['size'] ?? 0) > 1024 * 1024) {
        return array('ok' => false, 'message' => 'Profile image must be 1 MB or smaller.');
    }

    $imageInfo = @getimagesize($tmpName);
    if (!is_array($imageInfo)) {
        return array('ok' => false, 'message' => 'Profile image must be a valid image file.');
    }

    $mime = strtolower((string) ($imageInfo['mime'] ?? ''));
    $allowed = array(
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    );
    if (!isset($allowed[$mime])) {
        return array('ok' => false, 'message' => 'Profile image must be JPG, JPEG, or PNG.');
    }

    $width = (int) ($imageInfo[0] ?? 0);
    $height = (int) ($imageInfo[1] ?? 0);
    if ($width < 300 || $width > 500 || $height < 300 || $height > 500 || $width !== $height) {
        return array('ok' => false, 'message' => 'Profile image must be square and between 300x300 and 500x500 pixels.');
    }

    $directory = vc_admin_profile_picture_dir();
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        return array('ok' => false, 'message' => 'Profile image directory could not be created.');
    }

    $filename = 'usr-' . bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
    $absolutePath = $directory . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($tmpName, $absolutePath)) {
        return array('ok' => false, 'message' => 'Profile image could not be saved.');
    }

    if ($currentPath !== '') {
        $currentAbsolute = vc_project_root_path() . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $currentPath), DIRECTORY_SEPARATOR);
        $currentReal = realpath($currentAbsolute);
        $directoryReal = realpath($directory);
        if ($currentReal !== false && $directoryReal !== false && strpos($currentReal, $directoryReal) === 0) {
            @unlink($currentAbsolute);
        }
    }

    return array(
        'ok' => true,
        'path' => ltrim(str_replace('\\', '/', 'vc-content/profile_pictures/' . $filename), '/'),
    );
}
