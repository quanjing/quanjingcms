<?php

namespace app\admin\model;

use think\Model;

class SysRoleMenu extends Model
{
    protected $name = 'sys_role_menu';

    protected $autoWriteTimestamp = false;

    protected $type = [
        'role_id' => 'integer',
        'menu_id' => 'integer',
    ];

    public static function getMenuIdsByRoleIds(array $roleIds): array
    {
        $roleIds = array_values(array_unique(array_filter(array_map('intval', $roleIds))));
        if (empty($roleIds)) {
            return [];
        }

        $rows = self::whereIn('role_id', $roleIds)
            ->where('deleted', 0)
            ->order('menu_id', 'asc')
            ->select()
            ->toArray();

        $map = [];

        foreach ($rows as $row) {
            $roleId = (int) ($row['role_id'] ?? 0);
            $menuId = (int) ($row['menu_id'] ?? 0);

            if ($roleId <= 0 || $menuId <= 0) {
                continue;
            }

            $map[$roleId] ??= [];
            $map[$roleId][] = $menuId;
        }

        return $map;
    }

    public static function getDistinctMenuIdsByRoleIds(array $roleIds): array
    {
        $map = self::getMenuIdsByRoleIds($roleIds);
        $menuIds = [];

        foreach ($map as $ids) {
            $menuIds = array_merge($menuIds, $ids);
        }

        $menuIds = array_values(array_unique(array_filter(array_map('intval', $menuIds))));
        sort($menuIds);

        return $menuIds;
    }
}
