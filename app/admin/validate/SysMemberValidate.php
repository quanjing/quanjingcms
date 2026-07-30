<?php

namespace app\admin\validate;

use app\admin\model\SysMember;
use think\Validate;

class SysMemberValidate extends Validate
{
    protected $rule = [
        'id' => 'integer',
        'code' => 'checkCode',
        'nickname' => 'require|max:64',
        'password' => 'checkPassword',
        'phone' => 'max:20|checkMobile|checkUniquePhone',
        'email' => 'max:100|checkEmail|checkUniqueEmail',
        'sex' => 'in:0,1,2',
        'avatar' => 'max:512',
        'birthday' => 'checkDate',
        'source' => 'max:30',
        'status' => 'in:0,1',
        'openid_wx' => 'max:64|checkUniqueOpenid',
        'remark' => 'max:500',
    ];

    protected $message = [
        'id.integer' => '参数错误',
        'nickname.require' => '会员昵称不能为空',
        'nickname.max' => '会员昵称长度不能超过64个字符',
        'phone.max' => '手机号长度不能超过20个字符',
        'email.max' => '邮箱长度不能超过100个字符',
        'sex.in' => '性别参数错误',
        'avatar.max' => '头像地址长度不能超过512个字符',
        'source.max' => '注册来源长度不能超过30个字符',
        'status.in' => '状态参数错误',
        'openid_wx.max' => '微信OpenID长度不能超过64个字符',
        'remark.max' => '备注长度不能超过500个字符',
    ];

    protected $scene = [
        'create' => ['code', 'nickname', 'password', 'phone', 'email', 'sex', 'avatar', 'birthday', 'source', 'status', 'openid_wx', 'remark'],
        'update' => ['id', 'code', 'nickname', 'password', 'phone', 'email', 'sex', 'avatar', 'birthday', 'source', 'status', 'openid_wx', 'remark'],
        'detail' => ['id'],
        'delete' => ['id'],
    ];

    protected function checkCode($value, $rule, array $data): bool|string
    {
        $value = trim((string) $value);
        $scene = $this->currentScene ?? '';

        if ($value === '') {
            return $scene === 'create' ? true : '会员编号不能为空';
        }

        if (mb_strlen($value) > 32) {
            return '会员编号长度不能超过32个字符';
        }

        return $this->checkUniqueField('code', $value, $data, '会员编号已存在');
    }

    protected function checkPassword($value): bool|string
    {
        $value = (string) $value;
        if ($value === '') {
            return true;
        }

        return strlen($value) >= 6 ? true : '密码长度不能少于6位';
    }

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

        return $this->checkUniqueField('phone', $value, $data, '手机号已存在');
    }

    protected function checkUniqueEmail($value, $rule, array $data): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return $this->checkUniqueField('email', $value, $data, '邮箱已存在');
    }

    protected function checkUniqueOpenid($value, $rule, array $data): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return $this->checkUniqueField('openid_wx', $value, $data, '微信OpenID已存在');
    }

    private function checkUniqueField(string $field, string $value, array $data, string $message): bool|string
    {
        $query = SysMember::notDeleted()->where($field, $value);

        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? $message : true;
    }
}
