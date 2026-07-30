<?php

namespace app\news\validate;

use think\Validate;

class NewsCommentValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'status' => 'require|in:0,1,2,3',
        'remark' => 'max:500',
    ];

    protected $message = [
        'id.require' => '参数错误',
        'id.integer' => '参数错误',
        'status.require' => '请选择评论状态',
        'status.in' => '评论状态参数错误',
        'remark.max' => '备注长度不能超过500个字符',
    ];

    protected $scene = [
        'detail' => ['id'],
        'audit' => ['id', 'status', 'remark'],
        'delete' => ['id'],
    ];
}
