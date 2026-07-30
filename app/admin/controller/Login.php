<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\admin\model\SysUser;
use app\admin\validate\AdminLoginValidate;
use think\exception\ValidateException;
use think\response\Json;

class Login extends AdminController
{
    public function index()
    {
        return $this->fetch();
    }

    public function captcha()
    {
        return captcha();
    }

    public function submit(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

//        $redirect = trim((string) $this->request->get('redirect', '/admin/index/index'));
//        if ($redirect === '' || !str_starts_with($redirect, '/')) {
            $redirect = '/admin/index/index';
//        }

        $data = [
            'username' => trim((string) $this->request->post('username', '')),
            'password' => (string) $this->request->post('password', ''),
            'vercode' => trim((string) $this->request->post('vercode', '')),
        ];

        try {
            $this->validate($data, AdminLoginValidate::class . '.login');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $user = SysUser::notDeleted()
            ->where('username', $data['username'])
            ->field([
                'id',
                'username',
                'nickname',
                'password',
                'avatar',
                'status',
            ])
            ->find();

        if (!$user) {
            return $this->error('用户名或密码错误', 401);
        }

        if ((int) $user->status !== 0) {
            return $this->error('账号已被停用', 403);
        }

        $passwordHash = (string) $user->getData('password');
        if ($passwordHash === '' || !password_verify($data['password'], $passwordHash)) {
            return $this->error('用户名或密码错误', 401);
        }

        $loginUser = [
            'id' => (int) $user->id,
            'username' => (string) $user->username,
            'nickname' => (string) $user->nickname,
            'avatar' => (string) ($user->avatar ?? ''),
            'status' => (int) $user->status,
            'role_ids' => $user->getRoleIds(),
            'login_ip' => (string) $this->request->ip(),
            'login_date' => date('Y-m-d H:i:s'),
        ];

        $user->save([
            'login_ip' => $loginUser['login_ip'],
            'login_date' => $loginUser['login_date'],
            'updater' => $loginUser['username'],
        ]);

        $this->loginSession($loginUser);

        return $this->success([
            'redirect' => $redirect,
            'user' => $loginUser,
        ], '登录成功');
    }

    public function logout()
    {
        $this->logoutSession();

        if ($this->request->isAjax() || $this->request->isPost()) {
            return $this->success(['redirect' => '/admin/login/index'], '退出成功');
        }

        return redirect('/admin/login/index');
    }
}
