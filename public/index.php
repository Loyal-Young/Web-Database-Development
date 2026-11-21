<?php
/**
 * 北美看台 · 统一入口；页面路由、POST 防伪校验及错误处理。
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/core/bootstrap.php';
foreach (['Tournament','Community','Admin'] as $module) {
    require PROJECT_ROOT . '/app/models/' . $module . 'Model.php';
    require PROJECT_ROOT . '/app/controllers/' . $module . 'Controller.php';
}

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');

try {
    $db = open_database();
    start_session();
    $page = request_text($_GET + ['page'=>'home'],'page',25);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $community = new CommunityModel($db);
    if ($method === 'POST') {
        $token = $_POST['csrf'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['csrf'],$token)) {
            fail(403,'表单已过期，请刷新页面后重新提交。');
        }
        if ($page === 'guestbook') {
            (new CommunityController($community))->submit();
        } elseif ($page === 'admin') {
            (new AdminController(new AdminModel($db),$community))->submit();
        }
        fail(405,'此页面不接受表单提交。');
    }
    if (!in_array($method,['GET','HEAD'],true)) {
        fail(405,'请求方式无效。');
    }
    if (in_array($page,['home','matches'],true)) {
        (new TournamentController(new TournamentModel($db),$community))->show($page);
    } elseif ($page === 'journey') {
        require PROJECT_ROOT . '/app/models/JourneyModel.php';
        require PROJECT_ROOT . '/app/models/SquadModel.php';
        require PROJECT_ROOT . '/app/controllers/JourneyController.php';
        (new JourneyController(new JourneyModel($db),new SquadModel($db),$community))->show();
    } elseif ($page === 'squad') {
        if (($_GET['fragment'] ?? '') !== '1') {
            $teamCode = trim((string)($_GET['team'] ?? 'ESP'));
            header('Location: ' . url('journey', ['team' => $teamCode !== '' ? $teamCode : 'ESP']));
            exit;
        }
        require PROJECT_ROOT . '/app/models/JourneyModel.php';
        require PROJECT_ROOT . '/app/models/SquadModel.php';
        require PROJECT_ROOT . '/app/controllers/SquadController.php';
        (new SquadController(new SquadModel($db),new JourneyModel($db),$community))->show();
    } elseif ($page === 'bracket') {
        require PROJECT_ROOT . '/app/models/BracketModel.php';
        require PROJECT_ROOT . '/app/controllers/BracketController.php';
        (new BracketController(new BracketModel($db),$community))->show();
    } elseif ($page === 'lab') {
        header('Location: ' . url('journey'));
        exit;
    } elseif ($page === 'downloads') {
        header('Location: ' . url('team') . '#course-archives');
        exit;
    } elseif (in_array($page,['team','guestbook','news','download'],true)) {
        (new CommunityController($community))->show($page);
    } elseif ($page === 'admin') {
        (new AdminController(new AdminModel($db),$community))->show();
    } else {
        fail(404,'页面不存在。');
    }
} catch (Throwable $e) {
    if ($e instanceof InvalidArgumentException && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($page) && in_array($page,['admin','guestbook'],true)) {
        $allowed = $page === 'guestbook' ? ['nickname','body'] : ['action','id','username','name','tagline','bio','display_name','role','responsibility','workload','category','title','summary','body','status'];
        $_SESSION['old_input'] = array_filter(array_intersect_key($_POST,array_flip($allowed)),static fn($v) => is_string($v) && strlen($v) <= 48000);
        $_SESSION['form_errors'] = [$e->getMessage()];
        redirect_to($page,'');
    }
    $code = $e instanceof HttpError ? $e->getCode() : ($e instanceof InvalidArgumentException ? 400 : 500);
    if ($code === 500) {
        error_log((string)$e);
    }
    http_response_code($code);
    $error = $code === 500 ? '数据服务暂时无法访问，请检查日志及目录权限。' : $e->getMessage();
    render('error',['error'=>$error,'code'=>$code,'team'=>['name'=>'北美看台']]);
}
