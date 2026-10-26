<?php
/**
 * 北美看台 · 应用引导、数据库初始化及请求辅助函数。
 */
declare(strict_types=1);

define('PROJECT_ROOT', dirname(__DIR__, 2));
define('DATA_PATH', PROJECT_ROOT . '/data');
define('RUNTIME_PATH', DATA_PATH . '/runtime');
date_default_timezone_set('Asia/Shanghai');

function ensure_directory(string $path): void
{
    if (!is_dir($path) && !mkdir($path, 0700, true) && !is_dir($path)) {
        throw new RuntimeException('无法建立数据目录。');
    }
}

function open_database(): PDO
{
    ensure_directory(RUNTIME_PATH);
    $db = new PDO('sqlite:' . RUNTIME_PATH . '/worldcup.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
    $version = (int)$db->query('PRAGMA user_version')->fetchColumn();
    if ($version > 1) {
        throw new RuntimeException('数据库版本与当前程序不匹配。');
    }
    if ($version === 1 && $db->query('SELECT COUNT(*) FROM admin_users')->fetchColumn()) {
        return $db;
    }

    // 本机多个进程初次启动时，共用同一把锁完成结构、种子与账户初始化。
    $lock = fopen(RUNTIME_PATH . '/install.lock', 'c+');
    if (!$lock || !flock($lock, LOCK_EX)) {
        throw new RuntimeException('无法取得安装锁。');
    }
    try {
        $db->beginTransaction();
        if ((int)$db->query('PRAGMA user_version')->fetchColumn() === 0) {
            $sql = file_get_contents(DATA_PATH . '/install.sql');
            if ($sql === false) {
                throw new RuntimeException('安装脚本读取失败。');
            }
            $db->exec($sql);
        }
        if (!$db->query('SELECT COUNT(*) FROM admin_users')->fetchColumn()) {
            $password = getenv('WC_ADMIN_PASSWORD');
            if ($password === false || $password === '') {
                $password = bin2hex(random_bytes(12));
                $note = "登录名：admin\n初始密码：" . $password . "\n";
                if (file_put_contents(RUNTIME_PATH . '/initial-admin.txt', $note, LOCK_EX) === false) {
                    throw new RuntimeException('无法写入首次登录信息。');
                }
            }
            $stmt = $db->prepare('INSERT INTO admin_users(username,password_hash) VALUES(?,?)');
            $stmt->execute(['admin', password_hash($password, PASSWORD_DEFAULT)]);
        }
        $db->commit();
    } catch (Throwable $failure) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $failure;
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
    return $db;
}

function start_session(): void
{
    ensure_directory(RUNTIME_PATH . '/sessions');
    session_save_path(RUNTIME_PATH . '/sessions');
    ini_set('session.use_strict_mode', '1');
    session_name('northstand_session');
    session_set_cookie_params(['httponly'=>true, 'samesite'=>'Lax', 'path'=>'/', 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page = 'home', array $args = []): string
{
    return 'index.php?' . http_build_query(['page'=>$page] + $args, '', '&', PHP_QUERY_RFC3986);
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function redirect_to(string $page, string $message): void
{
    $_SESSION['flash'] = $message;
    header('Location: ' . url($page), true, 303);
    exit;
}

function request_text(array $fields, string $key, int $max = 1000, bool $required = true): string
{
    $raw = $fields[$key] ?? '';
    if (!is_string($raw) || !mb_check_encoding($raw, 'UTF-8')) {
        throw new InvalidArgumentException('表单字段格式有误。');
    }
    $value = trim($raw);
    if ($required && $value === '') {
        throw new InvalidArgumentException('请填写完整后再提交。');
    }
    if (mb_strlen($value) > $max) {
        throw new InvalidArgumentException('输入内容过长，请缩短后提交。');
    }
    return $value;
}

function request_int(array $fields, string $key, int $min = 1, int $max = PHP_INT_MAX): int
{
    $v = filter_var($fields[$key] ?? '', FILTER_VALIDATE_INT, [
        'options'=>['min_range'=>$min, 'max_range'=>$max],
    ]);
    if ($v === false) {
        throw new InvalidArgumentException('数字参数不在允许范围内。');
    }
    return $v;
}

function render(string $page, array $data = []): void
{
    $loggedIn = !empty($_SESSION['admin_id']);
    $flash = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);
    $viewPath = PROJECT_ROOT . '/app/views/' . $page . '.php';
    extract($data, EXTR_SKIP);
    require PROJECT_ROOT . '/app/views/layout.php';
}

class HttpError extends RuntimeException {}

function fail(int $code, string $message): void
{
    throw new HttpError($message,$code);
}
