<?php
/**
 * NKU观球台 · index.php
 * 所属模块：请求入口。
 * 架构角色：基础设施（请求入口与路由分发）。
 * 实际职责：加载应用组件，分发页面与表单请求，执行 CSRF 校验并处理异常和输入恢复。
 */
declare(strict_types=1);

require dirname(__DIR__) . '/app/core/bootstrap.php';
foreach (['Home','Tournament','Community','Admin'] as $module) {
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
    if ($page === 'home') {
        (new HomeController(new HomeModel($db),$community))->show();
    } elseif ($page === 'matches') {
        (new TournamentController(new TournamentModel($db),$community))->show();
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
        $oldInput = array_filter(array_intersect_key($_POST,array_flip($allowed)),static fn($v) => is_string($v) && strlen($v) <= 48000);
        if ($page === 'admin' && ($oldInput['action'] ?? '') === 'article_edit') {
            $editId = filter_var($oldInput['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($editId !== false) {
                $fields = array_intersect_key($oldInput, array_flip(['title', 'summary', 'body', 'status']));
                if (isset($oldInput['category'])) {
                    $fields['category_id'] = $oldInput['category'];
                }
                $_SESSION['article_edit_forms'][$editId] = ['fields' => $fields, 'error' => $e->getMessage()];
                redirect_to('admin', '', 'article-editor', ['edit_article' => $editId]);
            }
        }
        $_SESSION['old_input'] = $oldInput;
        $_SESSION['form_errors'] = [$e->getMessage()];
        redirect_to($page,'');
    }
    $code = $e instanceof HttpError ? $e->getCode() : ($e instanceof InvalidArgumentException ? 400 : 500);
    if ($code === 500) {
        error_log((string)$e);
    }
    http_response_code($code);
    $error = $code === 500 ? '数据服务暂时无法访问，请检查日志及目录权限。' : $e->getMessage();
    render('error',['error'=>$error,'code'=>$code,'team'=>['name'=>SITE_NAME]]);
}
