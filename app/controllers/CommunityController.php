<?php
/**
 * NKU观球台 · CommunityController.php
 * 所属模块：团队与社区。
 * MVC 层级：Controller（控制器）。
 * 实际职责：装配团队、文章和留言页面，校验留言令牌与提交间隔，并处理资料下载。
 */
declare(strict_types=1);

final class CommunityController
{
    private const DOWNLOAD_TYPES = ['pdf','ppt','pptx','doc','docx','zip','rar','7z'];
    public function __construct(private CommunityModel $model) {}

    public function show(string $page): void
    {
        $data = ['team'=>$this->model->team()];
        switch ($page) {
            case 'team':
                $data['members'] = $this->model->members();
                $data['files'] = $this->files('team');
                $data['personalFiles'] = $this->files('personal');
                break;
            case 'guestbook':
                $data['messages'] = $this->model->messages();
                $tokens = array_filter($_SESSION['message_tokens'] ?? [], static fn($created) => $created >= time() - 3600);
                $tokens = array_slice($tokens, -19, null, true);
                $data['messageToken'] = bin2hex(random_bytes(32));
                $tokens[$data['messageToken']] = time();
                $_SESSION['message_tokens'] = $tokens;
                break;
            case 'news':
                $data['articles'] = $this->model->articles();
                $data['article'] = isset($_GET['id']) ? $this->model->article(request_int($_GET,'id')) : null;
                break;
            case 'downloads':
                $data['files'] = ['team'=>$this->files('team'), 'personal'=>$this->files('personal')];
                break;
            case 'download':
                $this->download();
                return;
        }
        render($page,$data);
    }

    public function submit(): void
    {
        if (request_text($_POST,'action',20) !== 'message') {
            fail(400,'留言请求无效。');
        }
        $nickname = request_text($_POST,'nickname',30);
        $body = request_text($_POST,'body',500);
        $token = $_POST['message_token'] ?? null;
        if (!is_string($token) || !isset($_SESSION['message_tokens'][$token]) || $_SESSION['message_tokens'][$token] < time() - 3600) {
            throw new InvalidArgumentException('留言已提交或表单已过期，请刷新后重试。');
        }
        $remaining = 10 - (time() - (int)($_SESSION['last_message_at'] ?? 0));
        if ($remaining > 0) {
            throw new InvalidArgumentException('提交过于频繁，请' . $remaining . '秒后重试。');
        }
        $this->model->submitMessage($nickname,$body);
        // PHP's session lock serializes requests; consume only after a successful write.
        unset($_SESSION['message_tokens'][$token]);
        $_SESSION['last_message_at'] = time();
        redirect_to('guestbook','留言已收到，将在审核通过后展示。');
    }

    private function files(string $group): array
    {
        $dir = DATA_PATH . '/' . $group;
        $files = [];
        foreach (new DirectoryIterator($dir) as $file) {
            $name = $file->getFilename();
            if (!$file->isFile() || $file->isLink() || str_starts_with($name,'.') || !in_array(strtolower($file->getExtension()),self::DOWNLOAD_TYPES,true)) {
                continue;
            }
            $files[] = ['name'=>$name, 'size'=>$file->getSize(), 'url'=>url('download',['group'=>$group,'file'=>$name])];
        }
        usort($files,static fn ($a,$b) => strcmp($a['name'],$b['name']));
        return $files;
    }

    private function download(): void
    {
        $group = request_text($_GET,'group',10);
        $name = request_text($_GET,'file',240);
        if (!in_array($group,['team','personal'],true) || !in_array($name,array_column($this->files($group),'name'),true)) {
            fail(404,'该作业资料不存在。');
        }
        $file = DATA_PATH . '/' . $group . '/' . $name;
        session_write_close();
        header('Content-Type: application/octet-stream');
        header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($name));
        header('Content-Length: ' . filesize($file));
        readfile($file);
    }
}
