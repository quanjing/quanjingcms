<?php

namespace app\admin\validate;

use app\admin\model\SysMenu;
use think\Validate;

class SysMenuValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'name' => 'require|max:50',
        'permission' => 'require|max:100|checkUniquePermission',
        'type' => 'require|in:1,2,3',
        'sort' => 'require|integer|egt:0',
        'parent_id' => 'integer|egt:0|checkParent',
        'path' => 'max:200',
        'icon' => 'max:100',
        'status' => 'in:0,1',
        'visible' => 'in:0,1',
        'keep_alive' => 'in:0,1',
        'always_show' => 'in:0,1',
    ];

    protected $message = [
        'id.require' => '参数错误',
        'id.integer' => '参数错误',
        'name.require' => '菜单名称不能为空',
        'name.max' => '菜单名称长度不能超过50个字符',
        'permission.require' => '权限标识不能为空',
        'permission.max' => '权限标识长度不能超过100个字符',
        'type.require' => '菜单类型不能为空',
        'type.in' => '菜单类型参数错误',
        'sort.require' => '排序值不能为空',
        'sort.integer' => '排序值必须为整数',
        'sort.egt' => '排序值不能小于0',
        'parent_id.integer' => '上级菜单参数错误',
        'parent_id.egt' => '上级菜单参数错误',
        'path.max' => '路由路径长度不能超过200个字符',
        'icon.max' => '图标长度不能超过100个字符',
        'status.in' => '状态参数错误',
        'visible.in' => '显示状态参数错误',
        'keep_alive.in' => '缓存状态参数错误',
        'always_show.in' => '常显状态参数错误',
    ];

    protected $scene = [
        'create' => ['name', 'permission', 'type', 'sort', 'parent_id', 'path', 'icon', 'status', 'visible', 'keep_alive', 'always_show'],
        'update' => ['id', 'name', 'permission', 'type', 'sort', 'parent_id', 'path', 'icon', 'status', 'visible', 'keep_alive', 'always_show'],
        'detail' => ['id'],
        'delete' => ['id'],
    ];

    protected function checkUniquePermission($value, $rule, array $data): bool|string
    {
        $value = trim((string) $value);
        $query = SysMenu::notDeleted()->where('permission', $value);

        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? '权限标识已存在' : true;
    }

    protected function checkParent($value, $rule, array $data): bool|string
    {
        $parentId = (int) $value;
        $currentId = (int) ($data['id'] ?? 0);
        $currentType = (int) ($data['type'] ?? 0);

        $menus = SysMenu::notDeleted()->field(['id', 'parent_id', 'type'])->select()->toArray();
        $parentMap = [];
        $typeMap = [];

        foreach ($menus as $menu) {
            $menuId = (int) $menu['id'];
            $parentMap[$menuId] = (int) $menu['parent_id'];
            $typeMap[$menuId] = (int) ($menu['type'] ?? 0);
        }

        if ($parentId === 0) {
            if ($currentType === SysMenu::TYPE_BUTTON) {
                return '按钮必须选择上级菜单';
            }

            return $this->checkCurrentChildren($currentId, $currentType);
        }

        if (!array_key_exists($parentId, $parentMap)) {
            return '上级菜单不存在';
        }

        if ($currentId > 0) {
            if ($parentId === $currentId) {
                return '上级菜单不能选择自身';
            }

            $descendantIds = $this->getDescendantIds($currentId, $parentMap);
            if (in_array($parentId, $descendantIds, true)) {
                return '上级菜单不能选择当前菜单的子级';
            }
        }

        $parentType = $typeMap[$parentId] ?? 0;

        if ($parentType === SysMenu::TYPE_BUTTON) {
            return '按钮不能作为上级节点';
        }

        if ($currentType === SysMenu::TYPE_DIRECTORY && $parentType !== SysMenu::TYPE_DIRECTORY) {
            return '目录只能挂在顶级或目录下';
        }

        if ($currentType === SysMenu::TYPE_MENU && !in_array($parentType, [SysMenu::TYPE_DIRECTORY], true)) {
            return '菜单只能挂在目录下';
        }

        if ($currentType === SysMenu::TYPE_BUTTON && $parentType !== SysMenu::TYPE_MENU) {
            return '按钮只能挂在菜单下';
        }

        return $this->checkCurrentChildren($currentId, $currentType);
    }

    private function getDescendantIds(int $id, array $parentMap): array
    {
        $result = [];
        $queue = [$id];

        while ($queue) {
            $current = array_shift($queue);
            foreach ($parentMap as $menuId => $parentId) {
                if ($parentId === $current) {
                    $result[] = $menuId;
                    $queue[] = $menuId;
                }
            }
        }

        return $result;
    }

    private function checkCurrentChildren(int $currentId, int $currentType): bool|string
    {
        if ($currentId <= 0) {
            return true;
        }

        $childTypes = SysMenu::notDeleted()->where('parent_id', $currentId)->column('type');
        foreach ($childTypes as $childType) {
            $childType = (int) $childType;

            if ($currentType === SysMenu::TYPE_DIRECTORY && !in_array($childType, [SysMenu::TYPE_DIRECTORY, SysMenu::TYPE_MENU], true)) {
                return '目录下只能包含目录或菜单';
            }

            if ($currentType === SysMenu::TYPE_MENU && $childType !== SysMenu::TYPE_BUTTON) {
                return '菜单下只能包含按钮';
            }

            if ($currentType === SysMenu::TYPE_BUTTON) {
                return '按钮下不能包含子节点';
            }
        }

        return true;
    }
}
