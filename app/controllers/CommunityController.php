<?php
/**
 * 北美看台 · 团队、资讯、留言及作业资料访问控制器。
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
                break;
            case 'guestbook':
                $data['messages'] = $this->model->messages();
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
        $this->model->submitMessage(request_text($_POST,'nickname',30),request_text($_POST,'body',500));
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
