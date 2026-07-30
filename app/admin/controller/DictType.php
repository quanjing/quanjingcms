<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\admin\model\SysDictData;
use app\admin\model\SysDictType;
use app\admin\validate\SysDictTypeValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\facade\Db;
use think\response\Json;

class DictType extends AdminController
{
    #[Permission('sys.dicttype.view')]
    public function index()
    {
        return $this->fetch('dict_type/index');
    }

    #[Permission(['sys.dicttype.add', 'sys.dicttype.edit'], mode: 'any')]
    public function form()
    {
        $this->assign('id', input('id/d', 0));

        return $this->fetch('dict_type/form');
    }

    #[Permission('sys.dicttype.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $status = input('status', '', 'trim');

        $query = SysDictType::notDeleted()->withSearch(['keyword', 'status'], [
            'keyword' => $keyword,
            'status' => $status,
        ]);

        $count = (clone $query)->count();
        $list = $query
            ->field(['id', 'name', 'type', 'status', 'remark', 'create_time'])
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        $types = array_column($list, 'type');
        $dataCountMap = $this->getDataCountMap($types);

        foreach ($list as &$item) {
            $item['data_count'] = (int) ($dataCountMap[(string) $item['type']] ?? 0);
        }
        unset($item);

        return $this->pageResult($list, $count);
    }

    #[Permission('sys.dicttype.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysDictTypeValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $row = SysDictType::notDeleted()
            ->where('id', $id)
            ->field(['id', 'name', 'type', 'status', 'remark'])
            ->find();

        if (!$row) {
            return $this->error('字典类型不存在', 404);
        }

        return $this->success($row->toArray());
    }

    #[Permission('sys.dicttype.add')]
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

        $dictType = new SysDictType();
        $payload['creator'] = $this->operator();
        $payload['updater'] = $this->operator();
        $dictType->save($payload);

        return $this->success(['id' => $dictType->id], '新增成功');
    }

    #[Permission('sys.dicttype.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $dictType = SysDictType::notDeleted()->find($id);
        if (!$dictType) {
            return $this->error('字典类型不存在', 404);
        }

        try {
            $payload = $this->buildPayload('update', $id);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $oldType = (string) $dictType->type;
        $newType = (string) $payload['type'];
        $payload['updater'] = $this->operator();

        Db::transaction(function () use ($dictType, $payload, $oldType, $newType) {
            $dictType->save($payload);

            if ($oldType !== $newType) {
                SysDictData::notDeleted()
                    ->where('dict_type', $oldType)
                    ->update([
                        'dict_type' => $newType,
                        'updater' => $this->operator(),
                    ]);
            }
        });

        return $this->success(null, '更新成功');
    }

    #[Permission('sys.dicttype.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysDictTypeValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $dictType = SysDictType::notDeleted()->find($id);
        if (!$dictType) {
            return $this->error('字典类型不存在或已删除', 404);
        }

        $hasData = SysDictData::notDeleted()
            ->where('dict_type', (string) $dictType->type)
            ->count() > 0;
        if ($hasData) {
            return $this->error('请先删除该类型下的字典数据', 1);
        }

        $dictType->save([
            'deleted' => 1,
            'updater' => $this->operator(),
        ]);

        return $this->success(null, '删除成功');
    }

    private function buildPayload(string $scene, int $id = 0): array
    {
        $data = [
            'id' => $id,
            'name' => trim((string) $this->request->post('name', '')),
            'type' => trim((string) $this->request->post('type', '')),
            'status' => (int) $this->request->post('status', 0),
            'remark' => trim((string) $this->request->post('remark', '')),
        ];

        $this->validate($data, SysDictTypeValidate::class . '.' . $scene);

        return [
            'name' => $data['name'],
            'type' => $data['type'],
            'status' => $data['status'],
            'remark' => $data['remark'],
        ];
    }

    private function getDataCountMap(array $types): array
    {
        $types = array_values(array_unique(array_filter(array_map('strval', $types))));
        if (empty($types)) {
            return [];
        }

        $rows = SysDictData::notDeleted()
            ->whereIn('dict_type', $types)
            ->field('dict_type, COUNT(*) AS count')
            ->group('dict_type')
            ->select()
            ->toArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['dict_type']] = (int) $row['count'];
        }

        return $map;
    }

}
