<?php

namespace app\news\controller;

use app\news\NewsAdminController;
use app\news\model\NewsArticle as NewsArticleModel;
use app\news\model\NewsSite;
use app\news\model\NewsTemplate as NewsTemplateModel;
use app\news\model\NewsTemplatePage as NewsTemplatePageModel;
use app\news\validate\NewsTemplateValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\facade\Db;
use think\response\Json;

class Template extends NewsAdminController
{
    #[Permission('news.template.view')]
    public function index()
    {
        $this->assign('siteOptionsJson', json_encode(NewsSite::getSiteOptions(false), JSON_UNESCAPED_UNICODE));

        return $this->fetch('template/index');
    }

    #[Permission(['news.template.add', 'news.template.edit'], mode: 'any')]
    public function form()
    {
        $this->assign('id', input('id/d', 0));
        $this->assign('siteOptionsJson', json_encode(NewsSite::getSiteOptions(false), JSON_UNESCAPED_UNICODE));

        return $this->fetch('template/form');
    }

    #[Permission('news.template.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $status = input('status', '', 'trim');
        $siteId = input('site_id', '', 'trim');

        $query = NewsTemplateModel::notDeleted()
            ->with(['site'])
            ->withSearch(['keyword', 'status', 'site_id'], [
                'keyword' => $keyword,
                'status' => $status,
                'site_id' => $siteId,
            ]);

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'site_id',
                'name',
                'identifier',
                'theme_dir',
                'version',
                'author',
                'preview_image',
                'description',
                'is_default',
                'status',
                'sort',
                'remark',
                'create_time',
            ])
            ->order('is_default', 'desc')
            ->order('sort', 'asc')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        $pageCountMap = NewsTemplateModel::getPageCountMap(array_column($list, 'id'));
        foreach ($list as &$item) {
            $item['site_name'] = (string) ($item['site']['site_name'] ?? '-');
            $item['page_count'] = (int) ($pageCountMap[(int) ($item['id'] ?? 0)] ?? 0);
            unset($item['site']);
        }
        unset($item);

        return $this->pageResult($list, $count);
    }

    #[Permission('news.template.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsTemplateValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $row = NewsTemplateModel::notDeleted()->find($id);
        if (!$row) {
            return $this->error('模板不存在', 404);
        }

        return $this->success($row->toArray());
    }

    #[Permission('news.template.add')]
    public function save(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $payload = $this->buildTemplatePayload('create');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $template = new NewsTemplateModel();
        $payload['creator'] = $this->operator();
        $payload['updater'] = $this->operator();
        $template->save($payload);

        if ((int) $payload['is_default'] === 1) {
            NewsTemplateModel::activate((int) $template->id, $this->operator());
        }

        return $this->success(['id' => $template->id], '新增成功');
    }

    #[Permission('news.template.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $template = NewsTemplateModel::notDeleted()->find($id);
        if (!$template) {
            return $this->error('模板不存在', 404);
        }

        try {
            $payload = $this->buildTemplatePayload('update', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $payload['updater'] = $this->operator();
        $template->save($payload);

        if ((int) $payload['is_default'] === 1) {
            NewsTemplateModel::activate($id, $this->operator());
        }

        return $this->success(null, '更新成功');
    }

    #[Permission('news.template.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsTemplateValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $template = NewsTemplateModel::notDeleted()->find($id);
        if (!$template) {
            return $this->error('模板不存在或已删除', 404);
        }

        if (NewsSite::notDeleted()->where(function ($query) use ($id) {
            $query->where('template_id', $id)->whereOr('mobile_template_id', $id);
        })->count() > 0) {
            return $this->error('模板已被站点使用，不能删除', 1);
        }

        if (NewsArticleModel::notDeleted()->where('template_id', $id)->count() > 0) {
            return $this->error('模板已被内容引用，不能删除', 1);
        }

        Db::transaction(function () use ($template): void {
            $template->save([
                'deleted' => 1,
                'updater' => $this->operator(),
            ]);

            NewsTemplatePageModel::notDeleted()->where('template_id', (int) $template->id)->update([
                'deleted' => 1,
                'updater' => $this->operator(),
            ]);
        });

        return $this->success(null, '删除成功');
    }

    #[Permission('news.template.edit')]
    public function activate(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsTemplateValidate::class . '.activate');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        if (!NewsTemplateModel::activate($id, $this->operator())) {
            return $this->error('模板不存在或已删除', 404);
        }

        return $this->success(null, '已设为当前模板');
    }

    #[Permission('news.template.view')]
    public function pageIndex()
    {
        $templateId = input('template_id/d', 0);
        $templateName = trim((string) input('template_name/s', ''));

        $this->assign('templateId', $templateId);
        $this->assign('templateName', $templateName);

        return $this->fetch('template/page_index');
    }

    #[Permission('news.template.view')]
    public function pageList(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $templateId = input('template_id/d', 0);
        $keyword = trim((string) input('keyword/s', ''));
        $pageType = input('page_type', '', 'trim');
        $status = input('status', '', 'trim');

        if ($templateId <= 0) {
            return $this->pageResult([], 0);
        }

        $query = NewsTemplatePageModel::notDeleted()->withSearch(['template_id', 'keyword', 'page_type', 'status'], [
            'template_id' => $templateId,
            'keyword' => $keyword,
            'page_type' => $pageType,
            'status' => $status,
        ]);

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'template_id',
                'page_code',
                'page_name',
                'page_type',
                'route_rule',
                'file_path',
                'controller',
                'action',
                'is_default',
                'status',
                'sort',
                'remark',
                'create_time',
            ])
            ->order('is_default', 'desc')
            ->order('sort', 'asc')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        return $this->pageResult($list, $count);
    }

    #[Permission(['news.template.add', 'news.template.edit'], mode: 'any')]
    public function pageForm()
    {
        $this->assign('id', input('id/d', 0));
        $this->assign('templateId', input('template_id/d', 0));

        return $this->fetch('template/page_form');
    }

    #[Permission('news.template.view')]
    public function pageDetail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsTemplateValidate::class . '.pageDetail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $row = NewsTemplatePageModel::notDeleted()->find($id);
        if (!$row) {
            return $this->error('模板页面不存在', 404);
        }

        $data = $row->toArray();
        $data['page_is_default'] = (int) ($data['is_default'] ?? 0);
        $data['page_status'] = (int) ($data['status'] ?? 0);
        $data['page_sort'] = (int) ($data['sort'] ?? 0);
        $data['page_remark'] = (string) ($data['remark'] ?? '');

        return $this->success($data);
    }

    #[Permission('news.template.add')]
    public function pageSave(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $payload = $this->buildPagePayload('pageCreate');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $page = new NewsTemplatePageModel();
        $payload['creator'] = $this->operator();
        $payload['updater'] = $this->operator();
        $page->save($payload);

        if ((int) $payload['is_default'] === 1) {
            $this->resetTemplateDefaultPage((int) $payload['template_id'], (int) $page->id);
        }

        return $this->success(['id' => $page->id], '新增成功');
    }

    #[Permission('news.template.edit')]
    public function pageUpdate(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $page = NewsTemplatePageModel::notDeleted()->find($id);
        if (!$page) {
            return $this->error('模板页面不存在', 404);
        }

        try {
            $payload = $this->buildPagePayload('pageUpdate', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $payload['updater'] = $this->operator();
        $page->save($payload);

        if ((int) $payload['is_default'] === 1) {
            $this->resetTemplateDefaultPage((int) $payload['template_id'], $id);
        }

        return $this->success(null, '更新成功');
    }

    #[Permission('news.template.delete')]
    public function pageDelete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsTemplateValidate::class . '.pageDelete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $page = NewsTemplatePageModel::notDeleted()->find($id);
        if (!$page) {
            return $this->error('模板页面不存在或已删除', 404);
        }

        $page->save([
            'deleted' => 1,
            'updater' => $this->operator(),
        ]);

        return $this->success(null, '删除成功');
    }

    private function buildTemplatePayload(string $scene, int $id = 0): array
    {
        $data = [
            'id' => $id,
            'site_id' => (int) $this->request->post('site_id', 0),
            'name' => trim((string) $this->request->post('name', '')),
            'identifier' => trim((string) $this->request->post('identifier', '')),
            'theme_dir' => trim((string) $this->request->post('theme_dir', '')),
            'version' => trim((string) $this->request->post('version', '')),
            'author' => trim((string) $this->request->post('author', '')),
            'preview_image' => trim((string) $this->request->post('preview_image', '')),
            'description' => trim((string) $this->request->post('description', '')),
            'is_default' => (int) $this->request->post('is_default', 0),
            'status' => (int) $this->request->post('status', 0),
            'sort' => (int) $this->request->post('sort', 0),
            'remark' => trim((string) $this->request->post('remark', '')),
        ];

        $this->validate($data, NewsTemplateValidate::class . '.' . $scene);

        return [
            'site_id' => $data['site_id'] > 0 ? $data['site_id'] : null,
            'name' => $data['name'],
            'identifier' => $data['identifier'],
            'theme_dir' => $data['theme_dir'],
            'version' => $data['version'],
            'author' => $data['author'],
            'preview_image' => $data['preview_image'] === '' ? null : $data['preview_image'],
            'description' => $data['description'] === '' ? null : $data['description'],
            'is_default' => $data['is_default'],
            'status' => $data['status'],
            'sort' => $data['sort'],
            'remark' => $data['remark'] === '' ? null : $data['remark'],
        ];
    }

    private function buildPagePayload(string $scene, int $id = 0): array
    {
        $data = [
            'id' => $id,
            'template_id' => (int) $this->request->post('template_id', 0),
            'page_code' => trim((string) $this->request->post('page_code', '')),
            'page_name' => trim((string) $this->request->post('page_name', '')),
            'page_type' => (int) $this->request->post('page_type', 1),
            'route_rule' => trim((string) $this->request->post('route_rule', '')),
            'file_path' => trim((string) $this->request->post('file_path', '')),
            'controller' => trim((string) $this->request->post('controller', '')),
            'action' => trim((string) $this->request->post('action', '')),
            'page_is_default' => (int) $this->request->post('page_is_default', 0),
            'page_status' => (int) $this->request->post('page_status', 0),
            'page_sort' => (int) $this->request->post('page_sort', 0),
            'page_remark' => trim((string) $this->request->post('page_remark', '')),
        ];

        $this->validate($data, NewsTemplateValidate::class . '.' . $scene);

        return [
            'template_id' => $data['template_id'],
            'page_code' => $data['page_code'],
            'page_name' => $data['page_name'],
            'page_type' => $data['page_type'],
            'route_rule' => $data['route_rule'],
            'file_path' => $data['file_path'],
            'controller' => $data['controller'],
            'action' => $data['action'],
            'is_default' => $data['page_is_default'],
            'status' => $data['page_status'],
            'sort' => $data['page_sort'],
            'remark' => $data['page_remark'] === '' ? null : $data['page_remark'],
        ];
    }

    private function resetTemplateDefaultPage(int $templateId, int $keepId): void
    {
        NewsTemplatePageModel::notDeleted()
            ->where('template_id', $templateId)
            ->where('id', '<>', $keepId)
            ->update([
                'is_default' => 0,
                'updater' => $this->operator(),
            ]);
    }

}
