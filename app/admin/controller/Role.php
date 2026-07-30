<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\admin\model\SysMenu;
use app\admin\model\SysRole;
use app\admin\model\SysRoleMenu;
use app\admin\model\SysUserRole;
use app\admin\validate\SysRoleValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\facade\Db;
use think\response\Json;

class Role extends AdminController
{
    #[Permission('sys.role.view')]
    public function index()
    {
        return $this->fetch();
    }

    #[Permission(['sys.role.add', 'sys.role.edit'], mode: 'any')]
    public function form()
    {
        $this->assign('id', input('id/d', 0));
        return $this->fetch();
    }

    #[Permission('sys.role.authorize')]
    public function authorize()
    {
        $this->assign('id', input('id/d', 0));
        $this->assign('menuTreeJson', json_encode(SysMenu::getAuthorizeTree(), JSON_UNESCAPED_UNICODE));
        return $this->fetch();
    }

    #[Permission('sys.role.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $status = input('status', '', 'trim');

        $query = SysRole::notDeleted()->withSearch(['keyword', 'status'], [
            'keyword' => $keyword,
            'status' => $status,
        ]);

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'code',
                'name',
                'sort',
                'status',
                'remark',
                'create_time',
            ])
            ->order('sort', 'asc')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        $roleIds = array_column($list, 'id');
        $roleMenuMap = SysRoleMenu::getMenuIdsByRoleIds($roleIds);

        foreach ($list as &$item) {
            $item['menu_count'] = count($roleMenuMap[(int) $item['id']] ?? []);
        }
        unset($item);

        return $this->pageResult($list, $count);
    }

    #[Permission('sys.role.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysRoleValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $role = SysRole::notDeleted()
            ->where('id', $id)
            ->field([
                'id',
                'code',
                'name',
                'sort',
                'status',
                'remark',
            ])
            ->find();

        if (!$role) {
            return $this->error('角色不存在', 404);
        }

        $data = $role->toArray();
        $data['menu_ids'] = $role->getMenuIds();

        return $this->success($data);
    }

    #[Permission('sys.role.add')]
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

        $role = new SysRole();
        $payload['creator'] = $this->operator();
        $payload['updater'] = $this->operator();
        $role->save($payload);

        return $this->success(['id' => $role->id], '新增成功');
    }

    #[Permission('sys.role.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $role = SysRole::notDeleted()->find($id);
        if (!$role) {
            return $this->error('角色不存在', 404);
        }

        try {
            $payload = $this->buildPayload('update', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $payload['updater'] = $this->operator();
        $role->save($payload);

        return $this->success(null, '更新成功');
    }

    #[Permission('sys.role.authorize')]
    public function authorizeSave(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $role = SysRole::notDeleted()->find($id);
        if (!$role) {
            return $this->error('角色不存在', 404);
        }

        $data = [
            'id' => $id,
            'menu_ids' => $this->parseIdList($this->request->post('menu_ids', '')),
        ];

        try {
            $this->validate($data, SysRoleValidate::class . '.authorize');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $role->syncMenuIds($data['menu_ids']);

        return $this->success(null, '授权成功');
    }

    #[Permission('sys.role.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysRoleValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $role = SysRole::notDeleted()->find($id);
        if (!$role) {
            return $this->error('角色不存在或已删除', 404);
        }

        Db::transaction(function () use ($role, $id) {
            $role->save([
                'deleted' => 1,
                'updater' => $this->operator(),
            ]);

            SysRoleMenu::where('role_id', $id)->delete();
            SysUserRole::where('role_id', $id)->delete();
        });

        return $this->success(null, '删除成功');
    }

    private function buildPayload(string $scene, int $id = 0): array
    {
        $data = $this->normalizePayload($this->request->post(), $id);
        $this->validate($data, SysRoleValidate::class . '.' . $scene);

        return [
            'code' => $data['code'],
            'name' => $data['name'],
            'sort' => $data['sort'],
            'status' => $data['status'],
            'remark' => $data['remark'],
        ];
    }

    private function normalizePayload(array $data, int $id = 0): array
    {
        return [
            'id' => $id,
            'code' => trim((string) ($data['code'] ?? '')),
            'name' => trim((string) ($data['name'] ?? '')),
            'sort' => (int) ($data['sort'] ?? 0),
            'status' => (int) ($data['status'] ?? 0),
            'remark' => trim((string) ($data['remark'] ?? '')),
        ];
    }

    private function parseIdList(mixed $value): array
    {
        if (is_array($value)) {
            $items = $value;
        } else {
            $value = trim((string) $value);
            $items = $value === '' ? [] : explode(',', $value);
        }

        $ids = [];

        foreach ($items as $item) {
            $id = (int) $item;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        return array_values($ids);
    }

}
