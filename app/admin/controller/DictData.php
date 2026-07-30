<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\admin\model\SysDictData;
use app\admin\validate\SysDictDataValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\response\Json;

class DictData extends AdminController
{
    #[Permission('sys.dictdata.view')]
    public function index()
    {
        $dictType = trim((string) input('dict_type/s', ''));

        $this->assign('dictType', $dictType);
        $this->assign('dictTypeJson', json_encode($dictType, JSON_UNESCAPED_UNICODE));
        $this->assign('dictName', trim((string) input('dict_name/s', '')));

        return $this->fetch('dict_data/index');
    }

    #[Permission(['sys.dictdata.add', 'sys.dictdata.edit'], mode: 'any')]
    public function form()
    {
        $this->assign('id', input('id/d', 0));
        $this->assign('dictType', trim((string) input('dict_type/s', '')));

        return $this->fetch('dict_data/form');
    }

    #[Permission('sys.dictdata.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $dictType = trim((string) input('dict_type/s', ''));
        $status = input('status', '', 'trim');

        if ($dictType === '') {
            return $this->pageResult([], 0);
        }

        $query = SysDictData::notDeleted()->withSearch(['keyword', 'dict_type', 'status'], [
            'keyword' => $keyword,
            'dict_type' => $dictType,
            'status' => $status,
        ]);

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'dict_type',
                'label',
                'value',
                'sort',
                'status',
                'color_type',
                'css_class',
                'remark',
                'create_time',
            ])
            ->order('sort', 'asc')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        return $this->pageResult($list, $count);
    }

    #[Permission('sys.dictdata.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysDictDataValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $row = SysDictData::notDeleted()
            ->where('id', $id)
            ->field(['id', 'dict_type', 'label', 'value', 'sort', 'status', 'color_type', 'css_class', 'remark'])
            ->find();

        if (!$row) {
            return $this->error('字典数据不存在', 404);
        }

        return $this->success($row->toArray());
    }

    #[Permission('sys.dictdata.add')]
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

        $dictData = new SysDictData();
        $payload['creator'] = $this->operator();
        $payload['updater'] = $this->operator();
        $dictData->save($payload);

        return $this->success(['id' => $dictData->id], '新增成功');
    }

    #[Permission('sys.dictdata.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $dictData = SysDictData::notDeleted()->find($id);
        if (!$dictData) {
            return $this->error('字典数据不存在', 404);
        }

        try {
            $payload = $this->buildPayload('update', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $payload['updater'] = $this->operator();
        $dictData->save($payload);

        return $this->success(null, '更新成功');
    }

    #[Permission('sys.dictdata.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysDictDataValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $dictData = SysDictData::notDeleted()->find($id);
        if (!$dictData) {
            return $this->error('字典数据不存在或已删除', 404);
        }

        $dictData->save([
            'deleted' => 1,
            'updater' => $this->operator(),
        ]);

        return $this->success(null, '删除成功');
    }

    private function buildPayload(string $scene, int $id = 0): array
    {
        $data = [
            'id' => $id,
            'dict_type' => trim((string) $this->request->post('dict_type', '')),
            'label' => trim((string) $this->request->post('label', '')),
            'value' => trim((string) $this->request->post('value', '')),
            'sort' => (int) $this->request->post('sort', 0),
            'status' => (int) $this->request->post('status', 0),
            'color_type' => trim((string) $this->request->post('color_type', '')),
            'css_class' => trim((string) $this->request->post('css_class', '')),
            'remark' => trim((string) $this->request->post('remark', '')),
        ];

        $this->validate($data, SysDictDataValidate::class . '.' . $scene);

        return [
            'dict_type' => $data['dict_type'],
            'label' => $data['label'],
            'value' => $data['value'],
            'sort' => $data['sort'],
            'status' => $data['status'],
            'color_type' => $data['color_type'],
            'css_class' => $data['css_class'],
            'remark' => $data['remark'],
        ];
    }

}
