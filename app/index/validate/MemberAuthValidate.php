<?php

namespace app\index\validate;

use app\index\model\SysMember;
use think\Validate;

class MemberAuthValidate extends Validate
{
    protected $rule = [
        'account' => 'require|max:100',
        'nickname' => 'require|max:64',
        'phone' => 'require|max:20|checkMobile|checkUniquePhone',
        'sms_code' => 'require|max:10',
        'email' => 'max:100|checkEmail|checkUniqueEmail',
        'password' => 'require|min:6|max:100',
        'repass' => 'require|confirm:password',
        'vercode' => 'require|captcha',
    ];

    protected $message = [
        'account.require' => '账号不能为空',
        'account.max' => '账号长度不能超过100个字符',
        'nickname.require' => '昵称不能为空',
        'nickname.max' => '昵称长度不能超过64个字符',
        'phone.require' => '手机号不能为空',
        'phone.max' => '手机号长度不能超过20个字符',
        'sms_code.require' => '短信验证码不能为空',
        'sms_code.max' => '短信验证码长度不能超过10个字符',
        'email.max' => '邮箱长度不能超过100个字符',
        'password.require' => '密码不能为空',
        'password.min' => '密码长度不能少于6位',
        'password.max' => '密码长度不能超过100个字符',
        'repass.require' => '确认密码不能为空',
        'repass.confirm' => '两次密码输入不一致',
        'vercode.require' => '验证码不能为空',
        'vercode.captcha' => '验证码错误',
    ];

    protected $scene = [
        'login' => ['account', 'password', 'vercode'],
        'register' => ['nickname', 'phone', 'sms_code', 'password', 'repass'],
        'reset' => ['phone', 'sms_code', 'password', 'repass'],
        'sms' => ['phone', 'vercode'],
    ];

    protected function checkMobile($value): bool|string
    {
        $value = trim((string) $value);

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

    protected function checkUniquePhone($value): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return SysMember::notDeleted()->where('phone', $value)->count() > 0
            ? '手机号已被注册'
            : true;
    }

    protected function checkUniqueEmail($value): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return SysMember::notDeleted()->where('email', $value)->count() > 0
            ? '邮箱已被占用'
            : true;
    }
}
