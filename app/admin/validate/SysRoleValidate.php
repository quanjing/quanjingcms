<?php

namespace app\admin\validate;

use app\admin\model\SysMenu;
use app\admin\model\SysRole;
use think\Validate;

class SysRoleValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'code' => 'require|max:100|checkUniqueCode',
        'name' => 'require|max:30|checkUniqueName',
        'sort' => 'require|integer|egt:0',
        'status' => 'in:0,1',
        'remark' => 'max:500',
        'menu_ids' => 'checkMenuIds',
    ];

    protected $message = [
        'id.require' => '参数错误',
        'id.integer' => '参数错误',
        'code.require' => '角色编码不能为空',
        'code.max' => '角色编码长度不能超过100个字符',
        'name.require' => '角色名称不能为空',
        'name.max' => '角色名称长度不能超过30个字符',
        'sort.require' => '排序值不能为空',
        'sort.integer' => '排序值必须为整数',
        'sort.egt' => '排序值不能小于0',
        'status.in' => '状态参数错误',
        'remark.max' => '备注长度不能超过500个字符',
    ];

    protected $scene = [
        'create' => ['code', 'name', 'sort', 'status', 'remark'],
        'update' => ['id', 'code', 'name', 'sort', 'status', 'remark'],
        'authorize' => ['id', 'menu_ids'],
        'detail' => ['id'],
        'delete' => ['id'],
    ];

    protected function checkUniqueCode($value, $rule, array $data): bool|string
    {
        return $this->checkUniqueField('code', trim((string) $value), $data, '角色编码已存在');
    }

    protected function checkUniqueName($value, $rule, array $data): bool|string
    {
        return $this->checkUniqueField('name', trim((string) $value), $data, '角色名称已存在');
    }

    protected function checkMenuIds($value): bool|string
    {
        if (!is_array($value) || empty($value)) {
            return true;
        }

        $menuIds = array_values(array_unique(array_filter(array_map('intval', $value))));
        if (count($menuIds) !== count($value)) {
            return '菜单参数错误';
        }

        $count = SysMenu::notDeleted()->whereIn('id', $menuIds)->count();

        return $count === count($menuIds) ? true : '菜单不存在或已删除';
    }

    private function checkUniqueField(string $field, string $value, array $data, string $message): bool|string
    {
        $query = SysRole::notDeleted()->where($field, $value);

        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? $message : true;
    }
}
