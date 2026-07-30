<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\admin\model\SysMember;
use app\admin\validate\SysMemberValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\response\Json;

class Member extends AdminController
{
    #[Permission('sys.member.view')]
    public function index()
    {
        return $this->fetch();
    }

    #[Permission(['sys.member.add', 'sys.member.edit'], mode: 'any')]
    public function form()
    {
        $this->assign('id', input('id/d', 0));

        return $this->fetch();
    }

    #[Permission('sys.member.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $status = input('status', '', 'trim');
        $wechatBound = input('wechat_bound', '', 'trim');

        $query = SysMember::notDeleted()->withSearch(['keyword', 'status', 'wechat_bound'], [
            'keyword' => $keyword,
            'status' => $status,
            'wechat_bound' => $wechatBound,
        ]);

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'code',
                'nickname',
                'phone',
                'email',
                'sex',
                'avatar',
                'birthday',
                'source',
                'status',
                'openid_wx',
                'register_ip',
                'login_ip',
                'login_time',
                'remark',
                'create_time',
            ])
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        foreach ($list as &$item) {
            $item['wechat_bound'] = trim((string) ($item['openid_wx'] ?? '')) !== '' ? 1 : 0;
            $item['openid_wx_mask'] = $this->maskWechatOpenId((string) ($item['openid_wx'] ?? ''));
        }
        unset($item);

        return $this->pageResult($list, $count);
    }

    #[Permission('sys.member.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysMemberValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $row = SysMember::notDeleted()
            ->where('id', $id)
            ->field([
                'id',
                'code',
                'nickname',
                'phone',
                'email',
                'sex',
                'avatar',
                'birthday',
                'source',
                'status',
                'openid_wx',
                'register_ip',
                'login_ip',
                'login_time',
                'remark',
            ])
            ->find();

        if (!$row) {
            return $this->error('会员不存在', 404);
        }

        return $this->success($row->toArray());
    }

    #[Permission('sys.member.add')]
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

        $member = new SysMember();
        $payload['creator'] = $this->operator();
        $payload['updater'] = $this->operator();
        $member->save($payload);

        return $this->success(['id' => $member->id], '新增成功');
    }

    #[Permission('sys.member.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $member = SysMember::notDeleted()->find($id);
        if (!$member) {
            return $this->error('会员不存在', 404);
        }

        try {
            $payload = $this->buildPayload('update', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $payload['updater'] = $this->operator();
        $member->save($payload);

        return $this->success(null, '更新成功');
    }

    #[Permission('sys.member.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysMemberValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $member = SysMember::notDeleted()->find($id);
        if (!$member) {
            return $this->error('会员不存在或已删除', 404);
        }

        $member->save([
            'deleted' => 1,
            'updater' => $this->operator(),
        ]);

        return $this->success(null, '删除成功');
    }

    private function buildPayload(string $scene, int $id = 0): array
    {
        $data = $this->normalizePayload($this->request->post(), $id);
        $this->validate($data, SysMemberValidate::class . '.' . $scene);

        $code = $data['code'];
        if ($scene === 'create' && $code === '') {
            $code = SysMember::generateCode();
        }

        $payload = [
            'code' => $code,
            'nickname' => $data['nickname'],
            'phone' => $data['phone'] === '' ? null : $data['phone'],
            'email' => $data['email'] === '' ? null : $data['email'],
            'sex' => $data['sex'],
            'avatar' => $data['avatar'],
            'birthday' => $data['birthday'] === '' ? null : $data['birthday'],
            'source' => $data['source'] === '' ? 'web' : $data['source'],
            'status' => $data['status'],
            'openid_wx' => $data['openid_wx'] === '' ? null : $data['openid_wx'],
            'remark' => $data['remark'] === '' ? null : $data['remark'],
        ];

        if ($data['password'] !== '') {
            $payload['password'] = password_hash($data['password'], PASSWORD_BCRYPT);
        }

        return $payload;
    }

    private function normalizePayload(array $data, int $id = 0): array
    {
        return [
            'id' => $id,
            'code' => trim((string) ($data['code'] ?? '')),
            'nickname' => trim((string) ($data['nickname'] ?? '')),
            'password' => (string) ($data['password'] ?? ''),
            'phone' => trim((string) ($data['phone'] ?? '')),
            'email' => trim((string) ($data['email'] ?? '')),
            'sex' => (int) ($data['sex'] ?? 0),
            'avatar' => trim((string) ($data['avatar'] ?? '')),
            'birthday' => trim((string) ($data['birthday'] ?? '')),
            'source' => trim((string) ($data['source'] ?? 'web')),
            'status' => (int) ($data['status'] ?? 0),
            'openid_wx' => trim((string) ($data['openid_wx'] ?? '')),
            'remark' => trim((string) ($data['remark'] ?? '')),
        ];
    }

    private function maskWechatOpenId(string $openId): string
    {
        $openId = trim($openId);
        if ($openId === '') {
            return '';
        }

        $length = strlen($openId);
        if ($length <= 8) {
            return $openId;
        }

        return substr($openId, 0, 4) . str_repeat('*', max(4, $length - 8)) . substr($openId, -4);
    }
}
