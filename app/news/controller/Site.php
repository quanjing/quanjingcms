<?php

namespace app\news\controller;

use app\news\NewsAdminController;
use app\news\model\NewsArticle as NewsArticleModel;
use app\news\model\NewsChannel as NewsChannelModel;
use app\news\model\NewsComment as NewsCommentModel;
use app\news\model\NewsSite as NewsSiteModel;
use app\news\model\NewsTemplate as NewsTemplateModel;
use app\news\validate\NewsSiteValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\response\Json;

class Site extends NewsAdminController
{
    #[Permission('news.site.view')]
    public function index()
    {
        $this->assign('templateOptionsJson', json_encode(NewsTemplateModel::getEnabledOptions(), JSON_UNESCAPED_UNICODE));

        return $this->fetch('site/index');
    }

    #[Permission(['news.site.add', 'news.site.edit'], mode: 'any')]
    public function form()
    {
        $this->assign('id', input('id/d', 0));
        $this->assign('templateOptionsJson', json_encode(NewsTemplateModel::getEnabledOptions(), JSON_UNESCAPED_UNICODE));

        return $this->fetch('site/form');
    }

    #[Permission('news.site.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $status = input('status', '', 'trim');

        $query = NewsSiteModel::notDeleted()->withSearch(['keyword', 'status'], [
            'keyword' => $keyword,
            'status' => $status,
        ]);

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'site_code',
                'site_name',
                'domain',
                'template_id',
                'mobile_template_id',
                'status',
                'sort',
                'remark',
                'create_time',
            ])
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        $templateMap = $this->getTemplateNameMap();
        foreach ($list as &$item) {
            $item['template_name'] = $templateMap[(int) ($item['template_id'] ?? 0)] ?? '-';
            $item['mobile_template_name'] = $templateMap[(int) ($item['mobile_template_id'] ?? 0)] ?? '-';
        }
        unset($item);

        return $this->pageResult($list, $count);
    }

    #[Permission('news.site.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsSiteValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $site = NewsSiteModel::notDeleted()->find($id);
        if (!$site) {
            return $this->error('站点不存在', 404);
        }

        return $this->success($site->toArray());
    }

    #[Permission('news.site.add')]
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

        $site = new NewsSiteModel();
        $payload['creator'] = $this->operator();
        $payload['updater'] = $this->operator();
        $site->save($payload);

        return $this->success(['id' => $site->id], '新增成功');
    }

    #[Permission('news.site.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $site = NewsSiteModel::notDeleted()->find($id);
        if (!$site) {
            return $this->error('站点不存在', 404);
        }

        try {
            $payload = $this->buildPayload('update', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $payload['updater'] = $this->operator();
        $site->save($payload);

        return $this->success(null, '更新成功');
    }

    #[Permission('news.site.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsSiteValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $site = NewsSiteModel::notDeleted()->find($id);
        if (!$site) {
            return $this->error('站点不存在或已删除', 404);
        }

        if ($this->hasSiteDependencies($id)) {
            return $this->error('站点下仍有关联模板、栏目、文章或评论，不能删除', 1);
        }

        $site->save([
            'deleted' => 1,
            'updater' => $this->operator(),
        ]);

        return $this->success(null, '删除成功');
    }

    private function buildPayload(string $scene, int $id = 0): array
    {
        $data = $this->normalizePayload($this->request->post(), $id);
        $this->validate($data, NewsSiteValidate::class . '.' . $scene);

        return [
            'site_code' => $data['site_code'],
            'site_name' => $data['site_name'],
            'domain' => $data['domain'] === '' ? '' : strtolower($data['domain']),
            'template_id' => $data['template_id'] > 0 ? $data['template_id'] : null,
            'mobile_template_id' => $data['mobile_template_id'] > 0 ? $data['mobile_template_id'] : null,
            'status' => $data['status'],
            'sort' => $data['sort'],
            'remark' => $data['remark'] === '' ? null : $data['remark'],
        ];
    }

    private function normalizePayload(array $data, int $id = 0): array
    {
        return [
            'id' => $id,
            'site_code' => trim((string) ($data['site_code'] ?? '')),
            'site_name' => trim((string) ($data['site_name'] ?? '')),
            'domain' => preg_replace('/^https?:\/\//i', '', trim((string) ($data['domain'] ?? ''))) ?: '',
            'template_id' => (int) ($data['template_id'] ?? 0),
            'mobile_template_id' => (int) ($data['mobile_template_id'] ?? 0),
            'status' => (int) ($data['status'] ?? 0),
            'sort' => (int) ($data['sort'] ?? 0),
            'remark' => trim((string) ($data['remark'] ?? '')),
        ];
    }

    private function getTemplateNameMap(): array
    {
        $rows = NewsTemplateModel::notDeleted()
            ->field(['id', 'name'])
            ->select()
            ->toArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) ($row['id'] ?? 0)] = (string) ($row['name'] ?? '');
        }

        return $map;
    }

    private function hasSiteDependencies(int $siteId): bool
    {
        if ($siteId <= 0) {
            return false;
        }

        return NewsTemplateModel::notDeleted()->where('site_id', $siteId)->count() > 0
            || NewsChannelModel::notDeleted()->where('site_id', $siteId)->count() > 0
            || NewsArticleModel::notDeleted()->where('site_id', $siteId)->count() > 0
            || NewsCommentModel::notDeleted()->where('site_id', $siteId)->count() > 0;
    }

}
