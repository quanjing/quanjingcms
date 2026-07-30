<?php

namespace app\admin\model;

use think\Model;

class SysUserRole extends Model
{
    protected $name = 'sys_user_role';

    protected $autoWriteTimestamp = false;

    protected $type = [
        'user_id' => 'integer',
        'role_id' => 'integer',
    ];

    public static function getRoleIdsByUserIds(array $userIds): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($userIds)) {
            return [];
        }

        $rows = self::whereIn('user_id', $userIds)
            ->order('role_id', 'asc')
            ->select()
            ->toArray();

        $map = [];

        foreach ($rows as $row) {
            $userId = (int) ($row['user_id'] ?? 0);
            $roleId = (int) ($row['role_id'] ?? 0);

            if ($userId <= 0 || $roleId <= 0) {
                continue;
            }

            $map[$userId] ??= [];
            $map[$userId][] = $roleId;
        }

        return $map;
    }
}
