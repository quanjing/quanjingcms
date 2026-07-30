<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\admin\model\SysRole;
use app\admin\model\SysUser;
use app\admin\model\SysUserRole;
use app\admin\validate\SysUserValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\facade\Db;
use think\response\Json;

class User extends AdminController
{
    #[Permission('sys.user.view')]
    public function index()
    {
        return $this->fetch();
    }

    #[Permission(['sys.user.add', 'sys.user.edit'], mode: 'any')]
    public function form()
    {
        $this->assign('id', input('id/d', 0));
        $this->assign('roleOptionsJson', json_encode(SysRole::getOptionList(), JSON_UNESCAPED_UNICODE));
        return $this->fetch();
    }

    #[Permission('sys.user.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $status = input('status', '', 'trim');

        $query = SysUser::notDeleted()->withSearch(['keyword', 'status'], [
            'keyword' => $keyword,
            'status' => $status,
        ]);

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'username',
                'nickname',
                'email',
                'mobile',
                'sex',
                'avatar',
                'status',
                'login_ip',
                'login_date',
                'remark',
                'create_time',
            ])
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        $userIds = array_column($list, 'id');
        $userRoleMap = SysUserRole::getRoleIdsByUserIds($userIds);
        $allRoleIds = [];

        foreach ($userRoleMap as $roleIds) {
            $allRoleIds = array_merge($allRoleIds, $roleIds);
        }

        $roleNameMap = SysRole::getNameMapByIds($allRoleIds);

        foreach ($list as &$item) {
            $roleNames = [];

            foreach ($userRoleMap[(int) $item['id']] ?? [] as $roleId) {
                if (isset($roleNameMap[$roleId])) {
                    $roleNames[] = (string) $roleNameMap[$roleId];
                }
            }

            $item['role_names'] = implode('、', $roleNames);
        }
        unset($item);

        return $this->pageResult($list, $count);
    }

    #[Permission('sys.user.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);
        if ($id <= 0) {
            return $this->error('参数错误', 1);
        }

        $user = SysUser::notDeleted()
            ->where('id', $id)
            ->field([
                'id',
                'username',
                'nickname',
                'email',
                'mobile',
                'sex',
                'avatar',
                'status',
                'remark',
            ])
            ->find();

        if (!$user) {
            return $this->error('用户不存在', 404);
        }

        $data = $user->toArray();
        $data['role_ids'] = $user->getRoleIds();

        return $this->success($data);
    }

    #[Permission('sys.user.add')]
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

        $user = null;

        Db::transaction(function () use (&$user, $payload) {
            $user = new SysUser();
            $userPayload = $payload['user'];
            $userPayload['creator'] = $this->operator();
            $userPayload['updater'] = $this->operator();
            $user->save($userPayload);
            $user->syncRoleIds($payload['role_ids']);
        });

        return $this->success(['id' => $user->id], '新增成功');
    }

    #[Permission('sys.user.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        if ($id <= 0) {
            return $this->error('参数错误', 1);
        }

        $user = SysUser::notDeleted()->find($id);
        if (!$user) {
            return $this->error('用户不存在', 404);
        }

        try {
        $payload = $this->buildPayload('update', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        Db::transaction(function () use ($user, $payload) {
            $userPayload = $payload['user'];
            $userPayload['updater'] = $this->operator();
            $user->save($userPayload);
            $user->syncRoleIds($payload['role_ids']);
        });

        return $this->success(null, '更新成功');
    }

    #[Permission('sys.user.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        if ($id <= 0) {
            return $this->error('参数错误', 1);
        }

        $user = SysUser::notDeleted()->find($id);
        if (!$user) {
            return $this->error('用户不存在或已删除', 404);
        }

        Db::transaction(function () use ($user, $id) {
            $user->save([
                'deleted' => 1,
                'updater' => $this->operator(),
            ]);

            SysUserRole::where('user_id', $id)->delete();
        });

        return $this->success(null, '删除成功');
    }

    private function buildPayload(string $scene, int $id = 0): array
    {
        $data = $this->normalizePayload($this->request->post(), $id);
        $this->validate($data, SysUserValidate::class . '.' . $scene);

        $payload = [
            'username' => $data['username'],
            'nickname' => $data['nickname'],
            'email' => $data['email'],
            'mobile' => $data['mobile'],
            'sex' => $data['sex'],
            'avatar' => $data['avatar'],
            'status' => $data['status'],
            'remark' => $data['remark'],
        ];

        if ($data['password'] !== '') {
            $payload['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }

        return [
            'user' => $payload,
            'role_ids' => $data['role_ids'],
        ];
    }

    private function normalizePayload(array $data, int $id = 0): array
    {
        return [
            'id' => $id,
            'username' => trim((string) ($data['username'] ?? '')),
            'nickname' => trim((string) ($data['nickname'] ?? '')),
            'password' => (string) ($data['password'] ?? ''),
            'email' => trim((string) ($data['email'] ?? '')),
            'mobile' => trim((string) ($data['mobile'] ?? '')),
            'avatar' => trim((string) ($data['avatar'] ?? '')),
            'remark' => trim((string) ($data['remark'] ?? '')),
            'sex' => (int) ($data['sex'] ?? 0),
            'status' => (int) ($data['status'] ?? 0),
            'role_ids' => $this->parseIdList($data['role_ids'] ?? []),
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
