<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\admin\model\SysNotice;
use app\admin\validate\SysNoticeValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\response\Json;

class Notice extends AdminController
{
    #[Permission('sys.notice.view')]
    public function index()
    {
        return $this->fetch();
    }

    #[Permission(['sys.notice.add', 'sys.notice.edit'], mode: 'any')]
    public function form()
    {
        $this->assign('id', input('id/d', 0));

        return $this->fetch();
    }

    #[Permission('sys.notice.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $type = input('type', '', 'trim');
        $status = input('status', '', 'trim');

        $query = SysNotice::notDeleted()->withSearch(['keyword', 'type', 'status'], [
            'keyword' => $keyword,
            'type' => $type,
            'status' => $status,
        ]);

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'title',
                'summary',
                'type',
                'status',
                'sort',
                'is_top',
                'publish_time',
                'expire_time',
                'remark',
                'create_time',
            ])
            ->order('is_top', 'desc')
            ->order('sort', 'asc')
            ->order('publish_time', 'desc')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        return $this->pageResult($list, $count);
    }

    #[Permission('sys.notice.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysNoticeValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $row = SysNotice::notDeleted()
            ->where('id', $id)
            ->field([
                'id',
                'title',
                'summary',
                'content',
                'type',
                'status',
                'sort',
                'is_top',
                'publish_time',
                'expire_time',
                'remark',
            ])
            ->find();

        if (!$row) {
            return $this->error('通知公告不存在', 404);
        }

        return $this->success($row->toArray());
    }

    #[Permission('sys.notice.add')]
    public function save(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $payload = $this->buildPayload('create');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $notice = new SysNotice();
        $payload['creator'] = $this->operator();
        $payload['updater'] = $this->operator();
        $notice->save($payload);

        return $this->success(['id' => $notice->id], '新增成功');
    }

    #[Permission('sys.notice.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $notice = SysNotice::notDeleted()->find($id);
        if (!$notice) {
            return $this->error('通知公告不存在', 404);
        }

        try {
            $payload = $this->buildPayload('update', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $payload['updater'] = $this->operator();
        $notice->save($payload);

        return $this->success(null, '更新成功');
    }

    #[Permission('sys.notice.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysNoticeValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $notice = SysNotice::notDeleted()->find($id);
        if (!$notice) {
            return $this->error('通知公告不存在或已删除', 404);
        }

        $notice->save([
            'deleted' => 1,
            'updater' => $this->operator(),
        ]);

        return $this->success(null, '删除成功');
    }

    private function buildPayload(string $scene, int $id = 0): array
    {
        $data = $this->normalizePayload($this->request->post(), $id);
        $this->validate($data, SysNoticeValidate::class . '.' . $scene);

        return [
            'title' => $data['title'],
            'summary' => $data['summary'],
            'content' => $data['content'],
            'type' => $data['type'],
            'status' => $data['status'],
            'sort' => $data['sort'],
            'is_top' => $data['is_top'],
            'publish_time' => $data['publish_time'] === '' ? null : $data['publish_time'],
            'expire_time' => $data['expire_time'] === '' ? null : $data['expire_time'],
            'remark' => $data['remark'],
        ];
    }

    private function normalizePayload(array $data, int $id = 0): array
    {
        return [
            'id' => $id,
            'title' => trim((string) ($data['title'] ?? '')),
            'summary' => trim((string) ($data['summary'] ?? '')),
            'content' => trim((string) ($data['content'] ?? '')),
            'type' => (int) ($data['type'] ?? 1),
            'status' => (int) ($data['status'] ?? 0),
            'sort' => (int) ($data['sort'] ?? 0),
            'is_top' => (int) ($data['is_top'] ?? 0),
            'publish_time' => trim((string) ($data['publish_time'] ?? '')),
            'expire_time' => trim((string) ($data['expire_time'] ?? '')),
            'remark' => trim((string) ($data['remark'] ?? '')),
        ];
    }

}
