<?php

namespace app\news\controller;

use app\news\NewsAdminController;
use app\news\model\NewsArticle as NewsArticleModel;
use app\news\model\NewsChannel as NewsChannelModel;
use app\news\model\NewsSite;
use app\news\validate\NewsChannelValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\response\Json;

class Channel extends NewsAdminController
{
    #[Permission('news.channel.view')]
    public function index()
    {
        $this->assign('siteOptionsJson', json_encode(NewsSite::getSiteOptions(false), JSON_UNESCAPED_UNICODE));

        return $this->fetch('channel/index');
    }

    #[Permission(['news.channel.add', 'news.channel.edit'], mode: 'any')]
    public function form()
    {
        $id = input('id/d', 0);
        $parentId = input('parent_id/d', 0);

        $this->assign('id', $id);
        $this->assign('parentId', $parentId);
        $this->assign('siteOptionsJson', json_encode(NewsSite::getSiteOptions(false), JSON_UNESCAPED_UNICODE));
        $this->assign('parentOptionsJson', json_encode($this->buildParentOptions($id), JSON_UNESCAPED_UNICODE));

        return $this->fetch('channel/form');
    }

    #[Permission('news.channel.view')]
    public function page(): Json
    {
        $keyword = trim((string) input('keyword/s', ''));
        $status = input('status', '', 'trim');
        $type = input('type', '', 'trim');
        $siteId = input('site_id', '', 'trim');

        $channels = NewsChannelModel::notDeleted()
            ->field([
                'id',
                'site_id',
                'parent_id',
                'name',
                'code',
                'slug',
                'path',
                'type',
                'target',
                'list_template',
                'detail_template',
                'cover',
                'summary',
                'status',
                'is_show',
                'sort',
                'remark',
                'create_time',
            ])
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        $siteMap = $this->getSiteNameMap();
        foreach ($channels as &$channel) {
            $channel['site_name'] = $siteMap[(int) ($channel['site_id'] ?? 0)] ?? '-';
        }
        unset($channel);

        $filtered = $this->filterChannels($channels, $keyword, $status, $type, $siteId);
        $tree = $this->buildTree($filtered);

        return $this->pageResult($tree, count($filtered));
    }

    #[Permission('news.channel.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsChannelValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $row = NewsChannelModel::notDeleted()->where('id', $id)->find();
        if (!$row) {
            return $this->error('栏目不存在', 404);
        }

        return $this->success($row->toArray());
    }

    #[Permission('news.channel.add')]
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

        $channel = new NewsChannelModel();
        $payload['creator'] = $this->operator();
        $payload['updater'] = $this->operator();
        $channel->save($payload);

        return $this->success($this->getChannelRow((int) $channel->id), '新增成功');
    }

    #[Permission('news.channel.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $channel = NewsChannelModel::notDeleted()->find($id);
        if (!$channel) {
            return $this->error('栏目不存在', 404);
        }

        try {
            $payload = $this->buildPayload('update', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $payload['updater'] = $this->operator();
        $channel->save($payload);

        return $this->success($this->getChannelRow($id), '更新成功');
    }

    #[Permission('news.channel.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsChannelValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $channel = NewsChannelModel::notDeleted()->find($id);
        if (!$channel) {
            return $this->error('栏目不存在或已删除', 404);
        }

        if (NewsChannelModel::notDeleted()->where('parent_id', $id)->count() > 0) {
            return $this->error('请先删除子栏目', 1);
        }

        if (NewsArticleModel::notDeleted()->where('channel_id', $id)->count() > 0) {
            return $this->error('该栏目下存在内容，不能删除', 1);
        }

        $parentId = (int) $channel->parent_id;
        $channel->save([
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
        $this->validate($data, NewsChannelValidate::class . '.' . $scene);

        $path = $data['path'];
        if ($path === '') {
            $path = '/' . trim($data['slug'], '/');
        }

        return [
            'site_id' => $data['site_id'] > 0 ? $data['site_id'] : null,
            'parent_id' => $data['parent_id'],
            'name' => $data['name'],
            'code' => $data['code'],
            'slug' => trim($data['slug'], '/'),
            'path' => $path,
            'type' => $data['type'],
            'target' => $data['type'] === NewsChannelModel::TYPE_LINK ? $data['target'] : null,
            'list_template' => $data['list_template'],
            'detail_template' => $data['detail_template'],
            'cover' => $data['cover'] === '' ? null : $data['cover'],
            'summary' => $data['summary'] === '' ? null : $data['summary'],
            'content' => $data['type'] === NewsChannelModel::TYPE_PAGE ? $data['content'] : null,
            'seo_title' => $data['seo_title'] === '' ? null : $data['seo_title'],
            'seo_keywords' => $data['seo_keywords'] === '' ? null : $data['seo_keywords'],
            'seo_description' => $data['seo_description'] === '' ? null : $data['seo_description'],
            'status' => $data['status'],
            'is_show' => $data['is_show'],
            'sort' => $data['sort'],
            'remark' => $data['remark'] === '' ? null : $data['remark'],
        ];
    }

    private function normalizePayload(array $data, int $id = 0): array
    {
        return [
            'id' => $id,
            'site_id' => (int) ($data['site_id'] ?? 0),
            'parent_id' => (int) ($data['parent_id'] ?? 0),
            'name' => trim((string) ($data['name'] ?? '')),
            'code' => trim((string) ($data['code'] ?? '')),
            'slug' => trim((string) ($data['slug'] ?? '')),
            'path' => trim((string) ($data['path'] ?? '')),
            'type' => (int) ($data['type'] ?? NewsChannelModel::TYPE_LIST),
            'target' => trim((string) ($data['target'] ?? '')),
            'list_template' => trim((string) ($data['list_template'] ?? '')),
            'detail_template' => trim((string) ($data['detail_template'] ?? '')),
            'cover' => trim((string) ($data['cover'] ?? '')),
            'summary' => trim((string) ($data['summary'] ?? '')),
            'content' => trim((string) ($data['content'] ?? '')),
            'seo_title' => trim((string) ($data['seo_title'] ?? '')),
            'seo_keywords' => trim((string) ($data['seo_keywords'] ?? '')),
            'seo_description' => trim((string) ($data['seo_description'] ?? '')),
            'status' => (int) ($data['status'] ?? 0),
            'is_show' => (int) ($data['is_show'] ?? 1),
            'sort' => (int) ($data['sort'] ?? 0),
            'remark' => trim((string) ($data['remark'] ?? '')),
        ];
    }

    private function filterChannels(array $channels, string $keyword, string $status, string $type, string $siteId): array
    {
        if ($keyword === '' && $status === '' && $type === '' && $siteId === '') {
            return $channels;
        }

        $matchedIds = [];
        $parentMap = [];

        foreach ($channels as $channel) {
            $channelId = (int) ($channel['id'] ?? 0);
            $parentMap[$channelId] = (int) ($channel['parent_id'] ?? 0);

            $keywordMatched = $keyword === ''
                || mb_stripos((string) ($channel['name'] ?? ''), $keyword) !== false
                || mb_stripos((string) ($channel['code'] ?? ''), $keyword) !== false
                || mb_stripos((string) ($channel['slug'] ?? ''), $keyword) !== false
                || mb_stripos((string) ($channel['path'] ?? ''), $keyword) !== false;

            $statusMatched = $status === '' || (string) ($channel['status'] ?? '') === $status;
            $typeMatched = $type === '' || (string) ($channel['type'] ?? '') === $type;
            $siteMatched = $siteId === '' || (string) ($channel['site_id'] ?? '') === $siteId;

            if ($keywordMatched && $statusMatched && $typeMatched && $siteMatched) {
                $matchedIds[$channelId] = true;
            }
        }

        foreach (array_keys($matchedIds) as $channelId) {
            $parentId = $parentMap[$channelId] ?? 0;
            while ($parentId > 0) {
                $matchedIds[$parentId] = true;
                $parentId = $parentMap[$parentId] ?? 0;
            }
        }

        return array_values(array_filter($channels, static function (array $channel) use ($matchedIds) {
            return isset($matchedIds[(int) ($channel['id'] ?? 0)]);
        }));
    }

    private function buildTree(array $items, int $parentId = 0): array
    {
        $tree = [];

        foreach ($items as $item) {
            if ((int) ($item['parent_id'] ?? 0) !== $parentId) {
                continue;
            }

            $children = $this->buildTree($items, (int) ($item['id'] ?? 0));
            $item['children'] = $children;
            $item['isParent'] = !empty($children);
            $tree[] = $item;
        }

        return $tree;
    }

    private function buildParentOptions(int $currentId = 0): array
    {
        $channels = NewsChannelModel::notDeleted()
            ->field(['id', 'parent_id', 'name'])
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        if ($currentId > 0) {
            $excludeIds = array_merge([$currentId], $this->collectDescendantIds($channels, $currentId));
            $channels = array_values(array_filter($channels, static function (array $item) use ($excludeIds) {
                return !in_array((int) ($item['id'] ?? 0), $excludeIds, true);
            }));
        }

        $options = [['id' => 0, 'name' => '顶级栏目']];
        foreach ($this->flattenTreeOptions($this->buildTree($channels)) as $item) {
            $options[] = $item;
        }

        return $options;
    }

    private function flattenTreeOptions(array $nodes, int $depth = 0): array
    {
        $result = [];
        foreach ($nodes as $node) {
            $prefix = $depth > 0 ? str_repeat('　', $depth) . '├ ' : '';
            $result[] = [
                'id' => (int) ($node['id'] ?? 0),
                'name' => $prefix . (string) ($node['name'] ?? ''),
            ];

            foreach ($this->flattenTreeOptions($node['children'] ?? [], $depth + 1) as $child) {
                $result[] = $child;
            }
        }

        return $result;
    }

    private function collectDescendantIds(array $items, int $parentId): array
    {
        $ids = [];
        $queue = [$parentId];

        while ($queue) {
            $currentId = array_shift($queue);
            foreach ($items as $item) {
                if ((int) ($item['parent_id'] ?? 0) === $currentId) {
                    $id = (int) ($item['id'] ?? 0);
                    $ids[] = $id;
                    $queue[] = $id;
                }
            }
        }

        return $ids;
    }

    private function getChannelRow(int $id): ?array
    {
        $row = NewsChannelModel::notDeleted()
            ->field([
                'id',
                'site_id',
                'parent_id',
                'name',
                'code',
                'slug',
                'path',
                'type',
                'target',
                'list_template',
                'detail_template',
                'cover',
                'summary',
                'status',
                'is_show',
                'sort',
                'remark',
                'create_time',
            ])
            ->find($id);

        if (!$row) {
            return null;
        }

        $data = $row->toArray();
        $data['site_name'] = $this->getSiteNameMap()[(int) ($data['site_id'] ?? 0)] ?? '-';

        return $data;
    }

    private function getSiteNameMap(): array
    {
        $sites = NewsSite::notDeleted()->field(['id', 'site_name'])->select()->toArray();
        $map = [];
        foreach ($sites as $site) {
            $map[(int) ($site['id'] ?? 0)] = (string) ($site['site_name'] ?? '');
        }

        return $map;
    }
}
