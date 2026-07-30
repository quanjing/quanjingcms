<?php

namespace app\admin\model;

use think\db\Query;
use think\Model;
use think\helper\Str;

class SysMenu extends Model
{
    public const TYPE_DIRECTORY = 1;
    public const TYPE_MENU = 2;
    public const TYPE_BUTTON = 3;

    protected $name = 'sys_menu';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'type' => 'integer',
        'sort' => 'integer',
        'parent_id' => 'integer',
        'status' => 'integer',
        'visible' => 'integer',
        'keep_alive' => 'integer',
        'always_show' => 'integer',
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
            $subQuery->whereLike('name', '%' . $value . '%')
                ->whereLike('permission', '%' . $value . '%', 'OR')
                ->whereLike('path', '%' . $value . '%', 'OR');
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

    public static function getAuthorizeTree(): array
    {
        $menus = self::notDeleted()
            ->field(['id', 'parent_id', 'name', 'type'])
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        return self::buildAuthorizeTreeNodes($menus);
    }

    public static function getSidebarMenusByUser(array $user): array
    {
        $menus = self::notDeleted()
            ->field([
                'id',
                'name',
                'permission',
                'type',
                'sort',
                'parent_id',
                'path',
                'icon',
                'status',
                'visible',
                'keep_alive',
                'always_show',
            ])
            ->where('status', 0)
            ->where('visible', 1)
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        if (empty($menus)) {
            return [];
        }

        $sidebarTypeMenus = array_values(array_filter($menus, static function (array $menu) {
            return in_array((int) ($menu['type'] ?? 0), [self::TYPE_DIRECTORY, self::TYPE_MENU], true);
        }));

        if (self::isSuperAdmin($user)) {
            return self::buildSidebarTree($sidebarTypeMenus);
        }

        $roleIds = array_values(array_unique(array_filter(array_map('intval', $user['role_ids'] ?? []))));
        $grantedIds = SysRoleMenu::getDistinctMenuIdsByRoleIds($roleIds);
        if (empty($grantedIds)) {
            return [];
        }

        $sidebarMenuIds = array_map('intval', array_column($sidebarTypeMenus, 'id'));
        $directSidebarIds = array_values(array_intersect($grantedIds, $sidebarMenuIds));
        if (empty($directSidebarIds)) {
            return [];
        }

        $allowedIds = self::collectAncestorIds($sidebarTypeMenus, $directSidebarIds);
        $filtered = array_values(array_filter($sidebarTypeMenus, static function (array $menu) use ($allowedIds) {
            return in_array((int) $menu['id'], $allowedIds, true);
        }));

        return self::buildSidebarTree($filtered);
    }

    private static function isSuperAdmin(array $user): bool
    {
        return (int) ($user['id'] ?? 0) === 1 || strtolower((string) ($user['username'] ?? '')) === 'admin';
    }

    private static function buildAuthorizeTreeNodes(array $menus, int $parentId = 0): array
    {
        $nodes = [];

        foreach ($menus as $menu) {
            if ((int) ($menu['parent_id'] ?? 0) !== $parentId) {
                continue;
            }

            $children = self::buildAuthorizeTreeNodes($menus, (int) $menu['id']);
            $nodes[] = [
                'id' => (int) $menu['id'],
                'title' => (string) $menu['name'] . self::typeTitleSuffix((int) ($menu['type'] ?? 0)),
                'spread' => true,
                'children' => $children,
            ];
        }

        return $nodes;
    }

    private static function buildSidebarTree(array $menus, int $parentId = 0): array
    {
        $tree = [];

        foreach ($menus as $menu) {
            if ((int) ($menu['parent_id'] ?? 0) !== $parentId) {
                continue;
            }

            $children = self::buildSidebarTree($menus, (int) $menu['id']);
            $menu['data_name'] = self::menuDataName($menu);
            $menu['view_icon'] = self::normalizeIcon((string) ($menu['icon'] ?? ''));
            $menu['view_path'] = trim((string) ($menu['path'] ?? ''));
            $menu['view_event'] = self::menuEvent($menu);
            $menu['children'] = $children;
            $menu['is_parent'] = !empty($children);
            $tree[] = $menu;
        }

        return $tree;
    }

    private static function collectAncestorIds(array $menus, array $menuIds): array
    {
        $parentMap = [];

        foreach ($menus as $menu) {
            $parentMap[(int) $menu['id']] = (int) ($menu['parent_id'] ?? 0);
        }

        $allowed = [];
        foreach ($menuIds as $menuId) {
            $menuId = (int) $menuId;
            if ($menuId <= 0) {
                continue;
            }

            $allowed[$menuId] = true;
            $parentId = $parentMap[$menuId] ?? 0;
            while ($parentId > 0) {
                $allowed[$parentId] = true;
                $parentId = $parentMap[$parentId] ?? 0;
            }
        }

        $ids = array_map('intval', array_keys($allowed));
        sort($ids);

        return $ids;
    }

    private static function normalizeIcon(string $icon): string
    {
        $icon = trim($icon);

        return $icon === '' || $icon === '#'
            ? ''
            : $icon;
    }

    private static function menuDataName(array $menu): string
    {
        $permission = strtolower(trim((string) ($menu['permission'] ?? '')));
        if ($permission !== '') {
            return str_replace(['.', ':', '/'], '-', $permission);
        }

        return Str::snake(preg_replace('/[^a-zA-Z0-9]+/', '_', (string) ($menu['name'] ?? 'menu'))) ?: 'menu';
    }

    private static function menuEvent(array $menu): string
    {
        $permission = strtolower(trim((string) ($menu['permission'] ?? '')));

        return $permission === 'static.about' ? 'about' : '';
    }

    private static function typeTitleSuffix(int $type): string
    {
        return match ($type) {
            self::TYPE_DIRECTORY => ' [目录]',
            self::TYPE_MENU => ' [菜单]',
            self::TYPE_BUTTON => ' [按钮]',
            default => '',
        };
    }
}
