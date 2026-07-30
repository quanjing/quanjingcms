<?php

namespace app\news\controller;

use app\news\NewsAdminController;
use app\news\model\NewsArticle as NewsArticleModel;
use app\news\model\NewsChannel as NewsChannelModel;
use app\news\model\NewsSite;
use app\news\model\NewsTemplate as NewsTemplateModel;
use app\news\validate\NewsArticleValidate;
use app\common\attribute\Permission;
use app\common\service\AiContentService;
use RuntimeException;
use think\exception\ValidateException;
use think\response\Json;

class Article extends NewsAdminController
{
    #[Permission('news.article.view')]
    public function index()
    {
        $this->assign('siteOptionsJson', json_encode(NewsSite::getSiteOptions(false), JSON_UNESCAPED_UNICODE));
        $this->assign('channelOptionsJson', json_encode($this->getChannelOptions(), JSON_UNESCAPED_UNICODE));

        return $this->fetch('article/index');
    }

    #[Permission(['news.article.add', 'news.article.edit'], mode: 'any')]
    public function form()
    {
        $this->assign('id', input('id/d', 0));
        $this->assign('siteOptionsJson', json_encode(NewsSite::getSiteOptions(false), JSON_UNESCAPED_UNICODE));
        $this->assign('channelOptionsJson', json_encode($this->getChannelOptions(), JSON_UNESCAPED_UNICODE));
        $this->assign('templateOptionsJson', json_encode(NewsTemplateModel::getEnabledOptions(), JSON_UNESCAPED_UNICODE));

        return $this->fetch('article/form');
    }

    #[Permission('news.article.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $status = input('status', '', 'trim');
        $channelId = input('channel_id', '', 'trim');
        $siteId = input('site_id', '', 'trim');

        $query = NewsArticleModel::notDeleted()
            ->with(['channel', 'template'])
            ->withSearch(['keyword', 'status', 'channel_id', 'site_id'], [
                'keyword' => $keyword,
                'status' => $status,
                'channel_id' => $channelId,
                'site_id' => $siteId,
            ]);

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'site_id',
                'channel_id',
                'title',
                'sub_title',
                'slug',
                'summary',
                'cover',
                'source',
                'author',
                'template_id',
                'sort',
                'status',
                'is_top',
                'is_recommend',
                'allow_comment',
                'comment_count',
                'view_count',
                'like_count',
                'publish_time',
                'expire_time',
                'remark',
                'create_time',
            ])
            ->order('is_top', 'desc')
            ->order('sort', 'asc')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        $siteMap = $this->getSiteNameMap();
        foreach ($list as &$item) {
            $item['site_name'] = $siteMap[(int) ($item['site_id'] ?? 0)] ?? '-';
            $item['channel_name'] = (string) ($item['channel']['name'] ?? '');
            $item['template_name'] = (string) ($item['template']['name'] ?? '');
            unset($item['channel'], $item['template']);
        }
        unset($item);

        return $this->pageResult($list, $count);
    }

    #[Permission('news.article.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsArticleValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $row = NewsArticleModel::notDeleted()->where('id', $id)->find();
        if (!$row) {
            return $this->error('内容不存在', 404);
        }

        return $this->success($row->toArray());
    }

    #[Permission('news.article.add')]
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

        $article = new NewsArticleModel();
        $payload['creator'] = $this->operator();
        $payload['updater'] = $this->operator();
        $article->save($payload);

        return $this->success(['id' => $article->id], '新增成功');
    }

    #[Permission('news.article.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $article = NewsArticleModel::notDeleted()->find($id);
        if (!$article) {
            return $this->error('内容不存在', 404);
        }

        try {
            $payload = $this->buildPayload('update', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $payload['updater'] = $this->operator();
        $article->save($payload);

        return $this->success(null, '更新成功');
    }

    #[Permission('news.article.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsArticleValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $article = NewsArticleModel::notDeleted()->find($id);
        if (!$article) {
            return $this->error('内容不存在或已删除', 404);
        }

        $article->save([
            'deleted' => 1,
            'updater' => $this->operator(),
        ]);

        return $this->success(null, '删除成功');
    }

    #[Permission(['news.article.add', 'news.article.edit'], mode: 'any')]
    public function aiAssist(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $payload = [
            'action' => trim((string) $this->request->post('action', '')),
            'prompt' => trim((string) $this->request->post('prompt', '')),
            'title' => trim((string) $this->request->post('title', '')),
            'sub_title' => trim((string) $this->request->post('sub_title', '')),
            'summary' => trim((string) $this->request->post('summary', '')),
            'content' => trim((string) $this->request->post('content', '')),
            'seo_title' => trim((string) $this->request->post('seo_title', '')),
            'seo_keywords' => trim((string) $this->request->post('seo_keywords', '')),
            'seo_description' => trim((string) $this->request->post('seo_description', '')),
        ];

        try {
            $result = (new AiContentService())->assist($payload);
        } catch (RuntimeException $exception) {
            return $this->error($exception->getMessage(), 1);
        } catch (\Throwable $exception) {
            $message = env('APP_DEBUG', false)
                ? $exception->getMessage()
                : 'AI 内容处理失败，请稍后重试';

            return $this->error($message, 1);
        }

        return $this->success($result, 'AI 处理完成');
    }

    private function buildPayload(string $scene, int $id = 0): array
    {
        $data = $this->normalizePayload($this->request->post(), $id);
        $data['slug'] = $data['slug'] !== ''
            ? trim($data['slug'], '/')
            : $this->generateUniqueSlug($data['title'], $id);

        $this->validate($data, NewsArticleValidate::class . '.' . $scene);

        $channel = NewsChannelModel::notDeleted()
            ->field(['id', 'site_id'])
            ->find($data['channel_id']);

        $siteId = $data['site_id'] > 0
            ? $data['site_id']
            : (int) ($channel['site_id'] ?? 0);

        $publishTime = $data['publish_time'];
        if ($data['status'] === NewsArticleModel::STATUS_PUBLISHED && $publishTime === '') {
            $publishTime = date('Y-m-d H:i:s');
        }

        return [
            'site_id' => $siteId > 0 ? $siteId : null,
            'channel_id' => $data['channel_id'],
            'title' => $data['title'],
            'sub_title' => $data['sub_title'] === '' ? null : $data['sub_title'],
            'slug' => $data['slug'],
            'summary' => $data['summary'] === '' ? null : $data['summary'],
            'cover' => $data['cover'] === '' ? null : $data['cover'],
            'content' => $data['content'],
            'content_md' => null,
            'content_type' => $data['content_type'],
            'source' => $data['source'] === '' ? null : $data['source'],
            'source_url' => $data['source_url'] === '' ? null : $data['source_url'],
            'author' => $data['author'] === '' ? null : $data['author'],
            'template_id' => $data['template_id'] > 0 ? $data['template_id'] : null,
            'sort' => $data['sort'],
            'status' => $data['status'],
            'is_top' => $data['is_top'],
            'is_recommend' => $data['is_recommend'],
            'allow_comment' => $data['allow_comment'],
            'publish_time' => $publishTime === '' ? null : $publishTime,
            'expire_time' => $data['expire_time'] === '' ? null : $data['expire_time'],
            'seo_title' => $data['seo_title'] === '' ? null : $data['seo_title'],
            'seo_keywords' => $data['seo_keywords'] === '' ? null : $data['seo_keywords'],
            'seo_description' => $data['seo_description'] === '' ? null : $data['seo_description'],
            'remark' => $data['remark'] === '' ? null : $data['remark'],
        ];
    }

    private function normalizePayload(array $data, int $id = 0): array
    {
        return [
            'id' => $id,
            'site_id' => (int) ($data['site_id'] ?? 0),
            'channel_id' => (int) ($data['channel_id'] ?? 0),
            'title' => trim((string) ($data['title'] ?? '')),
            'sub_title' => trim((string) ($data['sub_title'] ?? '')),
            'slug' => trim((string) ($data['slug'] ?? '')),
            'summary' => trim((string) ($data['summary'] ?? '')),
            'cover' => trim((string) ($data['cover'] ?? '')),
            'content' => trim((string) ($data['content'] ?? '')),
            'content_type' => (int) ($data['content_type'] ?? 1),
            'source' => trim((string) ($data['source'] ?? '')),
            'source_url' => trim((string) ($data['source_url'] ?? '')),
            'author' => trim((string) ($data['author'] ?? '')),
            'template_id' => (int) ($data['template_id'] ?? 0),
            'sort' => (int) ($data['sort'] ?? 0),
            'status' => (int) ($data['status'] ?? NewsArticleModel::STATUS_DRAFT),
            'is_top' => (int) ($data['is_top'] ?? 0),
            'is_recommend' => (int) ($data['is_recommend'] ?? 0),
            'allow_comment' => (int) ($data['allow_comment'] ?? 1),
            'publish_time' => trim((string) ($data['publish_time'] ?? '')),
            'expire_time' => trim((string) ($data['expire_time'] ?? '')),
            'seo_title' => trim((string) ($data['seo_title'] ?? '')),
            'seo_keywords' => trim((string) ($data['seo_keywords'] ?? '')),
            'seo_description' => trim((string) ($data['seo_description'] ?? '')),
            'remark' => trim((string) ($data['remark'] ?? '')),
        ];
    }

    private function generateUniqueSlug(string $title, int $excludeId = 0): string
    {
        $base = $this->slugify($title);
        if ($base === '') {
            $base = 'article-' . date('YmdHis');
        }

        $base = substr($base, 0, 120);
        $slug = $base;
        $index = 1;

        while ($this->slugExists($slug, $excludeId)) {
            $suffix = '-' . $index;
            $slug = substr($base, 0, 150 - strlen($suffix)) . $suffix;
            $index++;
        }

        return $slug;
    }

    private function slugify(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            if ($converted !== false) {
                $value = $converted;
            }
        }

        $value = strtolower((string) preg_replace('/[^A-Za-z0-9]+/', '-', $value));
        $value = trim($value, '-');

        return $value;
    }

    private function slugExists(string $slug, int $excludeId = 0): bool
    {
        $query = NewsArticleModel::notDeleted()->where('slug', $slug);
        if ($excludeId > 0) {
            $query->where('id', '<>', $excludeId);
        }

        return $query->count() > 0;
    }

    private function getChannelOptions(): array
    {
        $items = NewsChannelModel::notDeleted()
            ->where('status', 0)
            ->field(['id', 'parent_id', 'name', 'site_id'])
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        return $this->flattenChannelOptions($this->buildChannelTree($items));
    }

    private function buildChannelTree(array $items, int $parentId = 0): array
    {
        $tree = [];
        foreach ($items as $item) {
            if ((int) ($item['parent_id'] ?? 0) !== $parentId) {
                continue;
            }

            $item['children'] = $this->buildChannelTree($items, (int) ($item['id'] ?? 0));
            $tree[] = $item;
        }

        return $tree;
    }

    private function flattenChannelOptions(array $nodes, int $depth = 0): array
    {
        $result = [];
        foreach ($nodes as $node) {
            $prefix = $depth > 0 ? str_repeat('　', $depth) . '├ ' : '';
            $result[] = [
                'id' => (int) ($node['id'] ?? 0),
                'site_id' => (int) ($node['site_id'] ?? 0),
                'name' => $prefix . (string) ($node['name'] ?? ''),
            ];

            foreach ($this->flattenChannelOptions($node['children'] ?? [], $depth + 1) as $child) {
                $result[] = $child;
            }
        }

        return $result;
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
