<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\admin\model\SysVersion;
use app\admin\validate\SysVersionValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\response\Json;

class Version extends AdminController
{
    #[Permission('sys.version.view')]
    public function index()
    {
        return $this->fetch();
    }

    #[Permission(['sys.version.add', 'sys.version.edit'], mode: 'any')]
    public function form()
    {
        $this->assign('id', input('id/d', 0));

        return $this->fetch();
    }

    #[Permission('sys.version.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $platform = input('platform', '', 'trim');
        $releaseType = input('release_type', '', 'trim');
        $status = input('status', '', 'trim');

        $query = SysVersion::notDeleted()->withSearch(['keyword', 'platform', 'release_type', 'status'], [
            'keyword' => $keyword,
            'platform' => $platform,
            'release_type' => $releaseType,
            'status' => $status,
        ]);

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'version_name',
                'version_no',
                'version_code',
                'platform',
                'release_type',
                'status',
                'force_update',
                'download_url',
                'release_time',
                'remark',
                'create_time',
            ])
            ->order('release_time', 'desc')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        return $this->pageResult($list, $count);
    }

    #[Permission('sys.version.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysVersionValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $row = SysVersion::notDeleted()
            ->where('id', $id)
            ->field([
                'id',
                'version_name',
                'version_no',
                'version_code',
                'platform',
                'release_type',
                'status',
                'force_update',
                'download_url',
                'release_time',
                'content',
                'remark',
            ])
            ->find();

        if (!$row) {
            return $this->error('版本不存在', 404);
        }

        return $this->success($row->toArray());
    }

    #[Permission('sys.version.add')]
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

        $version = new SysVersion();
        $payload['creator'] = $this->operator();
        $payload['updater'] = $this->operator();
        $version->save($payload);

        return $this->success(['id' => $version->id], '新增成功');
    }

    #[Permission('sys.version.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $version = SysVersion::notDeleted()->find($id);
        if (!$version) {
            return $this->error('版本不存在', 404);
        }

        try {
            $payload = $this->buildPayload('update', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $payload['updater'] = $this->operator();
        $version->save($payload);

        return $this->success(null, '更新成功');
    }

    #[Permission('sys.version.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysVersionValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $version = SysVersion::notDeleted()->find($id);
        if (!$version) {
            return $this->error('版本不存在或已删除', 404);
        }

        $version->save([
            'deleted' => 1,
            'updater' => $this->operator(),
        ]);

        return $this->success(null, '删除成功');
    }

    private function buildPayload(string $scene, int $id = 0): array
    {
        $data = $this->normalizePayload($this->request->post(), $id);
        $this->validate($data, SysVersionValidate::class . '.' . $scene);

        return [
            'version_name' => $data['version_name'],
            'version_no' => $data['version_no'],
            'version_code' => $data['version_code'],
            'platform' => $data['platform'],
            'release_type' => $data['release_type'],
            'status' => $data['status'],
            'force_update' => $data['force_update'],
            'download_url' => $data['download_url'],
            'release_time' => $data['release_time'] === '' ? null : $data['release_time'],
            'content' => $data['content'],
            'remark' => $data['remark'],
        ];
    }

    private function normalizePayload(array $data, int $id = 0): array
    {
        return [
            'id' => $id,
            'version_name' => trim((string) ($data['version_name'] ?? '')),
            'version_no' => trim((string) ($data['version_no'] ?? '')),
            'version_code' => (int) ($data['version_code'] ?? 0),
            'platform' => trim((string) ($data['platform'] ?? 'web')),
            'release_type' => (int) ($data['release_type'] ?? 1),
            'status' => (int) ($data['status'] ?? 0),
            'force_update' => (int) ($data['force_update'] ?? 0),
            'download_url' => trim((string) ($data['download_url'] ?? '')),
            'release_time' => trim((string) ($data['release_time'] ?? '')),
            'content' => trim((string) ($data['content'] ?? '')),
            'remark' => trim((string) ($data['remark'] ?? '')),
        ];
    }

}
