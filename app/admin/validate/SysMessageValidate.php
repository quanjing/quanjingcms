<?php

namespace app\admin\validate;

use app\admin\model\SysMember;
use think\Validate;

class SysMessageValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'send_mode' => 'require|in:single,filter',
        'user_id' => 'integer|checkMemberExists',
        'sender_id' => 'integer|egt:0',
        'title' => 'require|max:200',
        'summary' => 'max:500',
        'content' => 'require|max:10000',
        'biz_type' => 'max:50',
        'read_status' => 'in:0,1',
        'status' => 'in:0,1',
        'send_time' => 'checkDateTime',
        'read_time' => 'checkDateTime',
        'remark' => 'max:500',
        'filter_keyword' => 'max:100',
        'filter_status' => 'in:,0,1',
        'filter_wechat_bound' => 'in:,0,1',
        'filter_source' => 'max:50',
    ];

    protected $message = [
        'id.require' => '参数错误',
        'id.integer' => '参数错误',
        'send_mode.require' => '发送方式不能为空',
        'send_mode.in' => '发送方式错误',
        'sender_id.integer' => '发送人参数错误',
        'sender_id.egt' => '发送人参数错误',
        'title.require' => '消息标题不能为空',
        'title.max' => '消息标题长度不能超过200个字符',
        'summary.max' => '消息摘要长度不能超过500个字符',
        'content.require' => '消息内容不能为空',
        'content.max' => '消息内容长度不能超过10000个字符',
        'biz_type.max' => '业务类型长度不能超过50个字符',
        'read_status.in' => '已读状态参数错误',
        'status.in' => '状态参数错误',
        'remark.max' => '备注长度不能超过500个字符',
        'filter_keyword.max' => '筛选关键词长度不能超过100个字符',
        'filter_status.in' => '会员状态参数错误',
        'filter_wechat_bound.in' => '微信绑定参数错误',
        'filter_source.max' => '会员来源长度不能超过50个字符',
    ];

    protected $scene = [
        'create' => [
            'send_mode', 'user_id', 'sender_id', 'title', 'summary', 'content', 'biz_type',
            'read_status', 'status', 'send_time', 'read_time', 'remark',
            'filter_keyword', 'filter_status', 'filter_wechat_bound', 'filter_source',
        ],
        'update' => ['id', 'user_id', 'sender_id', 'title', 'summary', 'content', 'biz_type', 'read_status', 'status', 'send_time', 'read_time', 'remark'],
        'detail' => ['id'],
        'delete' => ['id'],
    ];

    protected function checkMemberExists($value, $rule, array $data): bool|string
    {
        $sendMode = (string) ($data['send_mode'] ?? 'single');
        $memberId = (int) $value;

        if ($sendMode === 'filter') {
            return true;
        }

        if ($memberId <= 0) {
            return '接收会员不能为空';
        }

        return SysMember::notDeleted()->where('id', $memberId)->count() > 0
            ? true
            : '接收会员不存在';
    }

    protected function checkDateTime($value): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return strtotime($value) === false ? '时间格式错误' : true;
    }
}
