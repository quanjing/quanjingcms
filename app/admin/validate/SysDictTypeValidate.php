<?php

namespace app\admin\validate;

use app\admin\model\SysDictType;
use think\Validate;

class SysDictTypeValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'name' => 'require|max:100',
        'type' => 'require|max:100|regex:/^[A-Za-z0-9_:-]+$/|checkUniqueType',
        'status' => 'in:0,1',
        'remark' => 'max:500',
    ];

    protected $message = [
        'id.require' => '参数错误',
        'id.integer' => '参数错误',
        'name.require' => '字典名称不能为空',
        'name.max' => '字典名称长度不能超过100个字符',
        'type.require' => '字典类型不能为空',
        'type.max' => '字典类型长度不能超过100个字符',
        'type.regex' => '字典类型只能包含字母、数字、下划线、中横线或冒号',
        'status.in' => '状态参数错误',
        'remark.max' => '备注长度不能超过500个字符',
    ];

    protected $scene = [
        'create' => ['name', 'type', 'status', 'remark'],
        'update' => ['id', 'name', 'type', 'status', 'remark'],
        'detail' => ['id'],
        'delete' => ['id'],
    ];

    protected function checkUniqueType($value, $rule, array $data): bool|string
    {
        $value = trim((string) $value);
        $query = SysDictType::notDeleted()->where('type', $value);

        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? '字典类型已存在' : true;
    }
}
