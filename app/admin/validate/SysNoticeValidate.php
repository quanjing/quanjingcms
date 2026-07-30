<?php

namespace app\admin\validate;

use think\Validate;

class SysNoticeValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'title' => 'require|max:200',
        'summary' => 'max:500',
        'content' => 'require|max:10000',
        'type' => 'in:1,2',
        'status' => 'in:0,1',
        'sort' => 'integer|egt:0',
        'is_top' => 'in:0,1',
        'publish_time' => 'checkDateTime',
        'expire_time' => 'checkDateTime|checkExpireTime',
        'remark' => 'max:500',
    ];

    protected $message = [
        'id.require' => '参数错误',
        'id.integer' => '参数错误',
        'title.require' => '公告标题不能为空',
        'title.max' => '公告标题长度不能超过200个字符',
        'summary.max' => '公告摘要长度不能超过500个字符',
        'content.require' => '公告内容不能为空',
        'content.max' => '公告内容长度不能超过10000个字符',
        'type.in' => '公告类型参数错误',
        'status.in' => '状态参数错误',
        'sort.integer' => '排序值必须为整数',
        'sort.egt' => '排序值不能小于0',
        'is_top.in' => '置顶参数错误',
        'remark.max' => '备注长度不能超过500个字符',
    ];

    protected $scene = [
        'create' => ['title', 'summary', 'content', 'type', 'status', 'sort', 'is_top', 'publish_time', 'expire_time', 'remark'],
        'update' => ['id', 'title', 'summary', 'content', 'type', 'status', 'sort', 'is_top', 'publish_time', 'expire_time', 'remark'],
        'detail' => ['id'],
        'delete' => ['id'],
    ];

    protected function checkDateTime($value): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return strtotime($value) === false ? '时间格式错误' : true;
    }

    protected function checkExpireTime($value, $rule, array $data): bool|string
    {
        $expireTime = trim((string) $value);
        $publishTime = trim((string) ($data['publish_time'] ?? ''));

        if ($expireTime === '' || $publishTime === '') {
            return true;
        }

        return strtotime($expireTime) < strtotime($publishTime)
            ? '过期时间不能早于发布时间'
            : true;
    }
}
