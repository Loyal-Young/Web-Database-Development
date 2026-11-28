<?php
/**
 * NKU观球台 · bootstrap.php
 * 所属模块：应用引导。
 * 架构角色：基础设施（应用引导与公共辅助）。
 * 实际职责：初始化 SQLite 数据库、迁移与名册快照，提供请求校验、会话、转义和视图装配辅助函数。
 */
declare(strict_types=1);

define('PROJECT_ROOT', dirname(__DIR__, 2));
define('DATA_PATH', PROJECT_ROOT . '/data');
define('RUNTIME_PATH', DATA_PATH . '/runtime');
define('SITE_NAME', 'NKU观球台');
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
    if ($version > 2) {
        throw new RuntimeException('数据库版本与当前程序不匹配。');
    }
    $squadJson = is_file(DATA_PATH . '/squads.json') ? file_get_contents(DATA_PATH . '/squads.json') : null;
    if ($squadJson === false) {
        throw new RuntimeException('球队阵容快照读取失败。');
    }
    $squadHash = $squadJson === null ? null : hash('sha256', $squadJson);
    $datasets = $version === 2
        ? $db->query("SELECT name, checksum FROM dataset_versions WHERE name IN ('squads', 'members_2026', 'team_brand_nku')")->fetchAll(PDO::FETCH_KEY_PAIR)
        : [];
    if (isset($datasets['members_2026'], $datasets['team_brand_nku']) && ($squadHash === null || $squadHash === ($datasets['squads'] ?? null))
        && $db->query('SELECT COUNT(*) FROM admin_users')->fetchColumn()) {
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
        if ((int)$db->query('PRAGMA user_version')->fetchColumn() === 1) {
            $migration = file_get_contents(DATA_PATH . '/migrations/002_squads.sql');
            if ($migration === false) {
                throw new RuntimeException('球队阵容升级脚本读取失败。');
            }
            $db->exec($migration);
        }
        if (!$db->query("SELECT 1 FROM dataset_versions WHERE name='members_2026'")->fetchColumn()) {
            $memberSql = file_get_contents(DATA_PATH . '/migrations/003_members.sql');
            if ($memberSql === false) {
                throw new RuntimeException('成员分工升级脚本读取失败。');
            }
            $db->exec($memberSql);
            $record = $db->prepare("INSERT INTO dataset_versions(name, checksum) VALUES('members_2026', ?)");
            $record->execute([hash('sha256', $memberSql)]);
        }
        if (!$db->query("SELECT 1 FROM dataset_versions WHERE name='team_brand_nku'")->fetchColumn()) {
            $brandSql = file_get_contents(DATA_PATH . '/migrations/004_team_brand.sql');
            if ($brandSql === false) {
                throw new RuntimeException('团队队名更新脚本读取失败。');
            }
            $db->exec($brandSql);
            $record = $db->prepare("INSERT INTO dataset_versions(name, checksum) VALUES('team_brand_nku', ?)");
            $record->execute([hash('sha256', $brandSql)]);
        }
        // 文件暂缺时仍可浏览赛事；补充或更新快照后，在一次事务中导入。
        if ($squadJson !== null && $squadHash !== $db->query("SELECT checksum FROM dataset_versions WHERE name='squads'")->fetchColumn()) {
            import_squad_snapshot($db, $squadJson, $squadHash);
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

/** 导入已核验的名册；所有字段参数化写入，不改变原有赛事或管理员数据。 */
function import_squad_snapshot(PDO $db, string $json, string $checksum): void
{
    $snapshot = json_decode($json, true, 64, JSON_THROW_ON_ERROR);
    if (!is_array($snapshot) || ($snapshot['version'] ?? null) !== 1 || !is_array($snapshot['teams'] ?? null)) {
        throw new RuntimeException('球队阵容快照格式不受支持。');
    }
    $teamIds = $db->query('SELECT code,id FROM national_teams')->fetchAll(PDO::FETCH_KEY_PAIR);
    $saveProfile = $db->prepare('INSERT INTO team_profiles(team_id,coach,confederation,description,status,source_title,source_url,retrieved_at)
        VALUES(?,?,?,?,?,?,?,?) ON CONFLICT(team_id) DO UPDATE SET coach=excluded.coach,
        confederation=excluded.confederation,description=excluded.description,status=excluded.status,
        source_title=excluded.source_title,source_url=excluded.source_url,retrieved_at=excluded.retrieved_at');
    $clearPlayers = $db->prepare('DELETE FROM squad_players WHERE team_id=?');
    $savePlayer = $db->prepare('INSERT INTO squad_players(team_id,ordinal,shirt_number,name,position,club) VALUES(?,?,?,?,?,?)');
    $optionalText = static function ($value, int $limit = 1000): ?string {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $limit) {
            throw new RuntimeException('球队阵容快照含有无效文本。');
        }
        return trim($value) ?: null;
    };
    foreach ($snapshot['teams'] as $code => $profile) {
        if (!isset($teamIds[$code]) || !is_array($profile) || !is_array($profile['players'] ?? null)) {
            throw new RuntimeException('球队阵容快照含有未知球队或无效球员列表。');
        }
        $sourceUrl = $optionalText($profile['source_url'] ?? $snapshot['source_url'] ?? null);
        if ($sourceUrl !== null && (!filter_var($sourceUrl, FILTER_VALIDATE_URL)
            || !in_array(strtolower((string)parse_url($sourceUrl, PHP_URL_SCHEME)), ['http','https'], true))) {
            throw new RuntimeException('球队阵容数据源地址无效。');
        }
        $retrieved = $optionalText($profile['retrieved_at'] ?? $snapshot['retrieved_at'] ?? null, 10);
        if ($retrieved !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $retrieved)) {
            throw new RuntimeException('球队阵容快照日期无效。');
        }
        $teamId = (int)$teamIds[$code];
        $saveProfile->execute([$teamId, $optionalText($profile['coach'] ?? null, 150),
            $optionalText($profile['confederation'] ?? null, 100), $optionalText($profile['description'] ?? null) ?? '',
            $optionalText($profile['status'] ?? null, 150) ?? ($profile['players'] ? '已收录阵容' : '暂未收录'),
            $optionalText($profile['source_title'] ?? $snapshot['source_title'] ?? null, 200), $sourceUrl, $retrieved]);
        $clearPlayers->execute([$teamId]);
        foreach (array_values($profile['players']) as $index => $player) {
            if (!is_array($player)) {
                throw new RuntimeException('球队阵容快照含有无效球员。');
            }
            $name = $optionalText($player['name'] ?? null, 200);
            $position = $player['position'] ?? 'UNK';
            $number = $player['number'] ?? null;
            if ($name === null || !in_array($position, ['GK','DF','MF','FW','UNK'], true)
                || ($number !== null && (!is_int($number) || $number < 1 || $number > 99))) {
                throw new RuntimeException('球队阵容快照含有无效姓名、位置或号码。');
            }
            $savePlayer->execute([$teamId, $index + 1, $number, $name, $position, $optionalText($player['club'] ?? null, 200)]);
        }
    }
    $stmt = $db->prepare('INSERT INTO dataset_versions(name,checksum) VALUES(?,?) ON CONFLICT(name) DO UPDATE SET checksum=excluded.checksum');
    $stmt->execute(['squads', $checksum]);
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

function redirect_to(string $page, string $message, string $anchor = '', array $query = []): void
{
    $_SESSION['flash'] = $message;
    header('Location: ' . url($page, $query) . ($anchor !== '' ? '#' . rawurlencode($anchor) : ''), true, 303);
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
    $formErrors = $_SESSION['form_errors'] ?? [];
    $oldInput = $_SESSION['old_input'] ?? [];
    unset($_SESSION['form_errors'], $_SESSION['old_input']);
    $viewPath = PROJECT_ROOT . '/app/views/' . $page . '.php';
    extract($data, EXTR_SKIP);
    require PROJECT_ROOT . '/app/views/layout.php';
}

class HttpError extends RuntimeException {}

function fail(int $code, string $message): void
{
    throw new HttpError($message,$code);
}
