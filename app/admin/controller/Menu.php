<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\admin\model\SysMenu;
use app\admin\validate\SysMenuValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\response\Json;

class Menu extends AdminController
{
    #[Permission('sys.menu.view')]
    public function index()
    {
        return $this->fetch();
    }

    #[Permission(['sys.menu.add', 'sys.menu.edit'], mode: 'any')]
    public function form()
    {
        $id = input('id/d', 0);
        $parentId = input('parent_id/d', 0);

        $this->assign('id', $id);
        $this->assign('parentId', $parentId);
        $this->assign('parentOptionsJson', json_encode($this->buildParentOptions($id), JSON_UNESCAPED_UNICODE));

        return $this->fetch();
    }

    #[Permission('sys.menu.view')]
    public function page(): Json
    {
        $keyword = trim((string) input('keyword/s', ''));
        $status = input('status', '', 'trim');

        $menus = SysMenu::notDeleted()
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
                'create_time',
            ])
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        $filtered = $this->filterMenus($menus, $keyword, $status);
        $tree = $this->buildTree($filtered);

        return $this->pageResult($tree, count($filtered));
    }

    #[Permission('sys.menu.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysMenuValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $menu = $this->getMenuRow($id);
        if (!$menu) {
            return $this->error('菜单不存在', 404);
        }

        return $this->success($menu);
    }

    #[Permission('sys.menu.add')]
    public function save(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $payload = $this->buildPayload('create');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $menu = new SysMenu();
        $payload['creator'] = $this->operator();
        $payload['updater'] = $this->operator();
        $menu->save($payload);

        return $this->success($this->getMenuRow((int) $menu->id), '新增成功');
    }

    #[Permission('sys.menu.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $menu = SysMenu::notDeleted()->find($id);
        if (!$menu) {
            return $this->error('菜单不存在', 404);
        }

        try {
            $payload = $this->buildPayload('update', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $payload['updater'] = $this->operator();
        $menu->save($payload);

        return $this->success($this->getMenuRow($id), '更新成功');
    }

    #[Permission('sys.menu.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysMenuValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $menu = SysMenu::notDeleted()->find($id);
        if (!$menu) {
            return $this->error('菜单不存在或已删除', 404);
        }

        $hasChildren = SysMenu::notDeleted()->where('parent_id', $id)->count() > 0;
        if ($hasChildren) {
            return $this->error('请先删除子菜单', 1);
        }

        $parentId = (int) $menu->parent_id;
        $menu->save([
            'deleted' => 1,
            'updater' => $this->operator(),
        ]);

        return $this->success([
            'id' => $id,
            'parent_id' => $parentId,
        ], '删除成功');
    }

    private function buildPayload(string $scene, int $id = 0): array
    {
        $data = $this->normalizePayload($this->request->post(), $id);
        $this->validate($data, SysMenuValidate::class . '.' . $scene);

        return [
            'name' => $data['name'],
            'permission' => $data['permission'],
            'type' => $data['type'],
            'sort' => $data['sort'],
            'parent_id' => $data['parent_id'],
            'path' => $data['path'],
            'icon' => $data['icon'],
            'status' => $data['status'],
            'visible' => $data['visible'],
            'keep_alive' => $data['keep_alive'],
            'always_show' => $data['always_show'],
        ];
    }

    private function normalizePayload(array $data, int $id = 0): array
    {
        return [
            'id' => $id,
            'name' => trim((string) ($data['name'] ?? '')),
            'permission' => trim((string) ($data['permission'] ?? '')),
            'type' => (int) ($data['type'] ?? SysMenu::TYPE_DIRECTORY),
            'sort' => (int) ($data['sort'] ?? 0),
            'parent_id' => (int) ($data['parent_id'] ?? 0),
            'path' => trim((string) ($data['path'] ?? '')),
            'icon' => trim((string) ($data['icon'] ?? '')),
            'status' => (int) ($data['status'] ?? 0),
            'visible' => (int) ($data['visible'] ?? 1),
            'keep_alive' => (int) ($data['keep_alive'] ?? 1),
            'always_show' => (int) ($data['always_show'] ?? 1),
        ];
    }

    private function filterMenus(array $menus, string $keyword, string $status): array
    {
        if ($keyword === '' && $status === '') {
            return $menus;
        }

        $matchedIds = [];
        $parentMap = [];

        foreach ($menus as $menu) {
            $menuId = (int) $menu['id'];
            $parentMap[$menuId] = (int) $menu['parent_id'];

            $keywordMatched = $keyword === ''
                || mb_stripos((string) $menu['name'], $keyword) !== false
                || mb_stripos((string) $menu['permission'], $keyword) !== false
                || mb_stripos((string) $menu['path'], $keyword) !== false;

            $statusMatched = $status === '' || (string) $menu['status'] === $status;

            if ($keywordMatched && $statusMatched) {
                $matchedIds[$menuId] = true;
            }
        }

        foreach (array_keys($matchedIds) as $menuId) {
            $parentId = $parentMap[$menuId] ?? 0;
            while ($parentId > 0) {
                $matchedIds[$parentId] = true;
                $parentId = $parentMap[$parentId] ?? 0;
            }
        }

        return array_values(array_filter($menus, function (array $menu) use ($matchedIds) {
            return isset($matchedIds[(int) $menu['id']]);
        }));
    }

    private function buildTree(array $menus, int $parentId = 0): array
    {
        $tree = [];

        foreach ($menus as $menu) {
            if ((int) $menu['parent_id'] !== $parentId) {
                continue;
            }

            $children = $this->buildTree($menus, (int) $menu['id']);
            $menu['children'] = $children;
            $menu['isParent'] = !empty($children);
            $tree[] = $menu;
        }

        return $tree;
    }

    private function buildParentOptions(int $currentId = 0): array
    {
        $menus = SysMenu::notDeleted()
            ->field(['id', 'parent_id', 'name', 'type'])
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        $menus = array_values(array_filter($menus, static function (array $menu) {
            return (int) ($menu['type'] ?? 0) !== SysMenu::TYPE_BUTTON;
        }));

        if ($currentId > 0) {
            $excludeIds = array_merge([$currentId], $this->collectDescendantIds($menus, $currentId));
            $menus = array_values(array_filter($menus, function (array $menu) use ($excludeIds) {
                return !in_array((int) $menu['id'], $excludeIds, true);
            }));
        }

        return [[
            'id' => 0,
            'name' => '顶级菜单',
            'type' => 0,
            'children' => $this->normalizeParentOptionTree($this->buildTree($menus)),
        ]];
    }

    private function normalizeParentOptionTree(array $nodes): array
    {
        $tree = [];

        foreach ($nodes as $node) {
            $tree[] = [
                'id' => (int) ($node['id'] ?? 0),
                'name' => (string) ($node['name'] ?? ''),
                'type' => (int) ($node['type'] ?? 0),
                'children' => $this->normalizeParentOptionTree($node['children'] ?? []),
            ];
        }

        return $tree;
    }

    private function collectDescendantIds(array $menus, int $parentId): array
    {
        $ids = [];
        $queue = [$parentId];

        while ($queue) {
            $currentId = array_shift($queue);
            foreach ($menus as $menu) {
                if ((int) $menu['parent_id'] === $currentId) {
                    $menuId = (int) $menu['id'];
                    $ids[] = $menuId;
                    $queue[] = $menuId;
                }
            }
        }

        return $ids;
    }

    private function getMenuRow(int $id): ?array
    {
        $menu = SysMenu::notDeleted()
            ->where('id', $id)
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
                'create_time',
            ])
            ->find();

        return $menu ? $menu->toArray() : null;
    }

}
