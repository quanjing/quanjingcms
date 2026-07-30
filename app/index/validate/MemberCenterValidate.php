<?php

namespace app\index\validate;

use app\index\model\SysMember;
use think\Validate;

class MemberCenterValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'has_password' => 'integer',
        'nickname' => 'require|max:64',
        'phone' => 'max:20|checkMobile|checkUniquePhone',
        'phone_code' => 'max:10',
        'email' => 'max:100|checkEmail|checkUniqueEmail',
        'email_code' => 'max:10',
        'sex' => 'in:0,1,2',
        'avatar' => 'max:512',
        'birthday' => 'checkDate',
        'remark' => 'max:500',
        'old_password' => 'checkOldPasswordRequired',
        'password' => 'require|min:6|max:100',
        'repass' => 'require|confirm:password',
    ];

    protected $message = [
        'id.require' => '会员参数不能为空',
        'id.integer' => '会员参数错误',
        'has_password.integer' => '密码状态参数错误',
        'nickname.require' => '昵称不能为空',
        'nickname.max' => '昵称长度不能超过64个字符',
        'phone.max' => '手机号长度不能超过20个字符',
        'phone_code.max' => '短信验证码长度不能超过10个字符',
        'email.max' => '邮箱长度不能超过100个字符',
        'email_code.max' => '邮箱验证码长度不能超过10个字符',
        'sex.in' => '性别参数错误',
        'avatar.max' => '头像地址长度不能超过512个字符',
        'remark.max' => '备注长度不能超过500个字符',
        'password.require' => '新密码不能为空',
        'password.min' => '新密码长度不能少于6位',
        'password.max' => '新密码长度不能超过100个字符',
        'repass.require' => '确认密码不能为空',
        'repass.confirm' => '两次密码输入不一致',
    ];

    protected $scene = [
        'profile' => ['id', 'nickname', 'sex', 'avatar', 'birthday', 'remark'],
        'password' => ['id', 'has_password', 'old_password', 'password', 'repass'],
        'phone' => ['id', 'phone', 'phone_code'],
        'email' => ['id', 'email', 'email_code'],
    ];

    protected function checkMobile($value): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return preg_match('/^1\d{10}$/', $value) ? true : '手机号格式不正确';
    }

    protected function checkEmail($value): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return filter_var($value, FILTER_VALIDATE_EMAIL) ? true : '邮箱格式不正确';
    }

    protected function checkDate($value): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return strtotime($value) === false ? '生日格式不正确' : true;
    }

    protected function checkUniquePhone($value, $rule, array $data): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return $this->checkUniqueField('phone', $value, $data, '手机号已被占用');
    }

    protected function checkUniqueEmail($value, $rule, array $data): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return $this->checkUniqueField('email', $value, $data, '邮箱已被占用');
    }

    private function checkUniqueField(string $field, string $value, array $data, string $message): bool|string
    {
        $query = SysMember::notDeleted()->where($field, $value);

        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? $message : true;
    }

    protected function checkOldPasswordRequired($value, $rule, array $data): bool|string
    {
        $value = (string) $value;
        $hasPassword = (int) ($data['has_password'] ?? 1) === 1;

        if (!$hasPassword && $value === '') {
            return true;
        }

        if ($value === '') {
            return '原密码不能为空';
        }

        if (strlen($value) < 6) {
            return '原密码长度不能少于6位';
        }

        if (strlen($value) > 100) {
            return '原密码长度不能超过100个字符';
        }

        return true;
    }
}
