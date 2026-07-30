<?php

namespace app\admin\model;

use think\db\Query;
use think\Model;

class SysUser extends Model
{
    protected $name = 'sys_user';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'sex' => 'integer',
        'status' => 'integer',
        'deleted' => 'integer',
    ];

    protected $disuse = ['deleted'];

    protected $hidden = ['password'];

    public function scopeNotDeleted(Query $query): void
    {
        $query->where('deleted', 0);
    }

    public function searchKeywordAttr(Query $query, string $value): void
    {
        $value = trim($value);
        if ($value === '') {
            return;
        }

        $query->where(function (Query $subQuery) use ($value) {
            $subQuery->whereLike('username', '%' . $value . '%')
                ->whereLike('nickname', '%' . $value . '%', 'OR')
                ->whereLike('mobile', '%' . $value . '%', 'OR')
                ->whereLike('email', '%' . $value . '%', 'OR');
        });
    }

    public function searchStatusAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['0', '1'], true)) {
            return;
        }

        $query->where('status', (int) $value);
    }

    public function getRoleIds(): array
    {
        return array_values(array_unique(array_filter(array_map(
            'intval',
            SysUserRole::where('user_id', (int) $this->id)->column('role_id')
        ))));
    }

    public function syncRoleIds(array $roleIds): void
    {
        $roleIds = array_values(array_unique(array_filter(array_map('intval', $roleIds))));

        SysUserRole::where('user_id', (int) $this->id)->delete();

        if (empty($roleIds)) {
            return;
        }

        $rows = [];
        foreach ($roleIds as $roleId) {
            $rows[] = [
                'user_id' => (int) $this->id,
                'role_id' => $roleId,
            ];
        }

        SysUserRole::insertAll($rows);
    }
}
