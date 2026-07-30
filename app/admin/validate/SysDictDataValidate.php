<?php

namespace app\admin\validate;

use app\admin\model\SysDictData;
use app\admin\model\SysDictType;
use think\Validate;

class SysDictDataValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'dict_type' => 'require|max:100|checkDictTypeExists',
        'label' => 'require|max:100',
        'value' => 'require|max:100|checkUniqueDataValue',
        'sort' => 'require|integer|egt:0',
        'status' => 'in:0,1',
        'color_type' => 'max:100|regex:/^[A-Za-z0-9_-]*$/',
        'css_class' => 'max:100|regex:/^[A-Za-z0-9_\-\s]*$/',
        'remark' => 'max:500',
    ];

    protected $message = [
        'id.require' => '参数错误',
        'id.integer' => '参数错误',
        'dict_type.require' => '字典类型不能为空',
        'dict_type.max' => '字典类型长度不能超过100个字符',
        'label.require' => '字典标签不能为空',
        'label.max' => '字典标签长度不能超过100个字符',
        'value.require' => '字典键值不能为空',
        'value.max' => '字典键值长度不能超过100个字符',
        'sort.require' => '排序值不能为空',
        'sort.integer' => '排序值必须为整数',
        'sort.egt' => '排序值不能小于0',
        'status.in' => '状态参数错误',
        'color_type.max' => '颜色类型长度不能超过100个字符',
        'color_type.regex' => '颜色类型只能包含字母、数字、下划线或中横线',
        'css_class.max' => 'CSS 类名长度不能超过100个字符',
        'css_class.regex' => 'CSS 类名只能包含字母、数字、空格、下划线或中横线',
        'remark.max' => '备注长度不能超过500个字符',
    ];

    protected $scene = [
        'create' => ['dict_type', 'label', 'value', 'sort', 'status', 'color_type', 'css_class', 'remark'],
        'update' => ['id', 'dict_type', 'label', 'value', 'sort', 'status', 'color_type', 'css_class', 'remark'],
        'detail' => ['id'],
        'delete' => ['id'],
    ];

    protected function checkDictTypeExists($value): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '字典类型不能为空';
        }

        return SysDictType::notDeleted()->where('type', $value)->count() > 0
            ? true
            : '字典类型不存在或已删除';
    }

    protected function checkUniqueDataValue($value, $rule, array $data): bool|string
    {
        $dictType = trim((string) ($data['dict_type'] ?? ''));
        $value = trim((string) $value);

        if ($dictType === '' || $value === '') {
            return true;
        }

        $query = SysDictData::notDeleted()
            ->where('dict_type', $dictType)
            ->where('value', $value);

        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? '同一字典类型下键值已存在' : true;
    }
}
