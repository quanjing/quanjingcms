<?php

namespace app\admin\validate;

use think\Validate;

class AdminLoginValidate extends Validate
{
    protected $rule = [
        'username' => 'require|max:30',
        'password' => 'require|min:6|max:100',
        'vercode' => 'require|captcha',
    ];

    protected $message = [
        'username.require' => '用户名不能为空',
        'username.max' => '用户名长度不能超过30个字符',
        'password.require' => '密码不能为空',
        'password.min' => '密码长度不能少于6位',
        'password.max' => '密码长度不能超过100个字符',
        'vercode.require' => '验证码不能为空',
        'vercode.captcha' => '验证码错误',
    ];

    protected $scene = [
        'login' => ['username', 'password', 'vercode'],
    ];
}
