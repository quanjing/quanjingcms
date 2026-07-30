<?php

namespace app\admin\validate;

use app\admin\model\SysRole;
use app\admin\model\SysUser;
use think\Validate;

class SysUserValidate extends Validate
{
    protected $rule = [
        'id' => 'integer',
        'username' => 'require|max:30|checkUniqueUsername',
        'nickname' => 'require|max:30',
        'password' => 'checkPassword',
        'email' => 'max:255|checkEmail|checkUniqueEmail',
        'mobile' => 'max:20|checkMobile|checkUniqueMobile',
        'sex' => 'in:0,1,2',
        'avatar' => 'max:512',
        'status' => 'in:0,1',
        'remark' => 'max:500',
        'role_ids' => 'checkRoleIds',
    ];

    protected $message = [
        'id.integer' => '参数错误',
        'username.require' => '用户名不能为空',
        'username.max' => '用户名长度不能超过30个字符',
        'nickname.require' => '昵称不能为空',
        'nickname.max' => '昵称长度不能超过30个字符',
        'email.max' => '邮箱长度不能超过255个字符',
        'mobile.max' => '手机号长度不能超过20个字符',
        'sex.in' => '性别参数错误',
        'avatar.max' => '头像地址长度不能超过512个字符',
        'status.in' => '状态参数错误',
        'remark.max' => '备注长度不能超过500个字符',
    ];

    protected $scene = [
        'create' => ['username', 'nickname', 'password', 'email', 'mobile', 'sex', 'avatar', 'status', 'remark', 'role_ids'],
        'update' => ['id', 'username', 'nickname', 'password', 'email', 'mobile', 'sex', 'avatar', 'status', 'remark', 'role_ids'],
    ];

    protected function checkPassword($value, $rule, array $data): bool|string
    {
        $value = (string) $value;

        if (($this->currentScene ?? '') === 'create' && $value === '') {
            return '密码不能为空';
        }

        if ($value !== '' && strlen($value) < 6) {
            return '密码长度不能少于6位';
        }

        return true;
    }

    protected function checkEmail($value): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return filter_var($value, FILTER_VALIDATE_EMAIL) ? true : '邮箱格式不正确';
    }

    protected function checkMobile($value): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return preg_match('/^1\d{10}$/', $value) ? true : '手机号格式不正确';
    }

    protected function checkUniqueUsername($value, $rule, array $data): bool|string
    {
        return $this->checkUniqueField('username', (string) $value, $data, '用户名已存在');
    }

    protected function checkUniqueMobile($value, $rule, array $data): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return $this->checkUniqueField('mobile', $value, $data, '手机号已存在');
    }

    protected function checkUniqueEmail($value, $rule, array $data): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return $this->checkUniqueField('email', $value, $data, '邮箱已存在');
    }

    protected function checkRoleIds($value): bool|string
    {
        if (!is_array($value) || empty($value)) {
            return true;
        }

        $roleIds = array_values(array_unique(array_filter(array_map('intval', $value))));
        if (count($roleIds) !== count($value)) {
            return '角色参数错误';
        }

        $count = SysRole::notDeleted()->whereIn('id', $roleIds)->count();

        return $count === count($roleIds) ? true : '角色不存在或已删除';
    }

    private function checkUniqueField(string $field, string $value, array $data, string $message): bool|string
    {
        $query = SysUser::notDeleted()->where($field, $value);

        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? $message : true;
    }
}
