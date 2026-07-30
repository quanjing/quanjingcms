<?php

namespace app\admin\model;

use think\db\Query;
use think\Model;

class SysRole extends Model
{
    protected $name = 'sys_role';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'sort' => 'integer',
        'status' => 'integer',
        'deleted' => 'integer',
    ];

    protected $disuse = ['deleted'];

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
            $subQuery->whereLike('code', '%' . $value . '%')
                ->whereLike('name', '%' . $value . '%', 'OR');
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

    public static function getOptionList(): array
    {
        return self::notDeleted()
            ->field(['id', 'name', 'status'])
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();
    }

    public static function getNameMapByIds(array $roleIds): array
    {
        $roleIds = array_values(array_unique(array_filter(array_map('intval', $roleIds))));
        if (empty($roleIds)) {
            return [];
        }

        return self::notDeleted()
            ->whereIn('id', $roleIds)
            ->column('name', 'id');
    }

    public function getMenuIds(): array
    {
        return array_values(array_unique(array_filter(array_map(
            'intval',
            SysRoleMenu::where('role_id', (int) $this->id)->column('menu_id')
        ))));
    }

    public function syncMenuIds(array $menuIds): void
    {
        $menuIds = array_values(array_unique(array_filter(array_map('intval', $menuIds))));

        SysRoleMenu::where('role_id', (int) $this->id)->delete();

        if (empty($menuIds)) {
            return;
        }

        $rows = [];
        foreach ($menuIds as $menuId) {
            $rows[] = [
                'role_id' => (int) $this->id,
                'menu_id' => $menuId,
            ];
        }

        SysRoleMenu::insertAll($rows);
    }
}
