<?php
/**
 * NKU观球台 · AdminController.php
 * 所属模块：后台管理。
 * MVC 层级：Controller（控制器）。
 * 实际职责：处理管理员登录与退出，装配管理页数据并调度资料维护、文章管理和留言审核。
 */
declare(strict_types=1);

final class AdminController
{
    public function __construct(private AdminModel $model, private CommunityModel $community) {}

    public function show(): void
    {
        $data = ['team'=>$this->community->team()];
        if (!empty($_SESSION['admin_id'])) {
            $data['members'] = $this->community->members();
            $data['allMessages'] = $this->community->messages(false);
            $data['allArticles'] = $this->community->articles(false);
            $data['categories'] = $this->model->categories();
            $data['auditLogs'] = $this->model->recentAuditLogs(15);
            $data['auditLogTotal'] = $this->model->auditLogCount();
            $editId = (isset($_GET['edit_article']) && $_GET['edit_article'] !== '') ? request_int($_GET, 'edit_article', 0) : 0;
            if ($editId > 0) {
                foreach ($data['allArticles'] as $art) {
                    if ((int)$art['id'] === $editId) {
                        $data['editArticle'] = $art;
                        break;
                    }
                }
                if (!isset($data['editArticle'])) {
                    fail(404, '文章不存在。');
                }
                if (isset($_SESSION['article_edit_forms'][$editId])) {
                    $draft = $_SESSION['article_edit_forms'][$editId];
                    $data['editArticle'] = array_replace($data['editArticle'], $draft['fields']);
                    $data['articleError'] = $draft['error'];
                    unset($_SESSION['article_edit_forms'][$editId]);
                }
            }
        }
        render('admin',$data);
    }

    public function submit(): void
    {
        $action = request_text($_POST,'action',20);
        if ($action === 'login') {
            $password = $_POST['password'] ?? '';
            $user = request_text($_POST,'username',80);
            $id = is_string($password) && strlen($password) <= 1024 ? $this->model->authenticate($user,$password) : null;
            if (!$id) {
                redirect_to('admin','用户名或密码有误。');
            }
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            $_SESSION['admin_id'] = $id;
            redirect_to('admin','已登录后台。');
        }
        if (empty($_SESSION['admin_id'])) {
            fail(403,'请先登录管理员账户。');
        }
        if ($action === 'logout') {
            $_SESSION = [];
            session_regenerate_id(true);
            redirect_to('admin','已退出后台。');
        }
        $result = $this->model->save((int)$_SESSION['admin_id'],$action,$_POST);
        $anchors = ['team'=>'team-editor','member'=>'member-editor','member_add'=>'member-editor','article'=>'article-editor','article_edit'=>'article-editor','article_delete'=>'article-editor','publish'=>'article-editor','moderation'=>'moderation'];
        redirect_to('admin',$result['message'],$anchors[$action] ?? '');
    }
}
