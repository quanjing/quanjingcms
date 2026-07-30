<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\admin\model\SysMember;
use app\admin\model\SysMessage;
use app\admin\validate\SysMessageValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\facade\Db;
use think\response\Json;

class Message extends AdminController
{
    #[Permission('sys.message.view')]
    public function index()
    {
        return $this->fetch();
    }

    #[Permission(['sys.message.add', 'sys.message.edit'], mode: 'any')]
    public function form()
    {
        $this->assign('id', input('id/d', 0));

        return $this->fetch();
    }

    #[Permission('sys.message.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $userId = input('user_id', '', 'trim');
        $readStatus = input('read_status', '', 'trim');
        $status = input('status', '', 'trim');

        $query = SysMessage::notDeleted()
            ->with(['member'])
            ->withSearch(['keyword', 'user_id', 'read_status', 'status'], [
                'keyword' => $keyword,
                'user_id' => $userId,
                'read_status' => $readStatus,
                'status' => $status,
            ]);

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'user_id',
                'sender_id',
                'title',
                'summary',
                'biz_type',
                'read_status',
                'status',
                'read_time',
                'send_time',
                'remark',
                'create_time',
            ])
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        foreach ($list as &$item) {
            $item['member_name'] = (string) ($item['member']['nickname'] ?? '');
            $item['member_code'] = (string) ($item['member']['code'] ?? '');
            $item['member_phone'] = (string) ($item['member']['phone'] ?? '');
            unset($item['member']);
        }
        unset($item);

        return $this->pageResult($list, $count);
    }

    #[Permission('sys.message.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysMessageValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $row = SysMessage::notDeleted()
            ->with(['member'])
            ->where('id', $id)
            ->field([
                'id',
                'user_id',
                'sender_id',
                'title',
                'summary',
                'content',
                'biz_type',
                'read_status',
                'status',
                'read_time',
                'send_time',
                'remark',
            ])
            ->find();

        if (!$row) {
            return $this->error('站内消息不存在', 404);
        }

        $data = $row->toArray();
        $member = $data['member'] ?? [];
        $data['member_name'] = (string) ($member['nickname'] ?? '');
        $data['member_code'] = (string) ($member['code'] ?? '');
        $data['member_phone'] = (string) ($member['phone'] ?? '');
        $data['send_mode'] = 'single';
        unset($data['member']);

        return $this->success($data);
    }

    #[Permission('sys.message.view')]
    public function memberOptions(): Json
    {
        $keyword = trim((string) input('keyword/s', ''));
        $selectedId = input('selected_id/d', 0);

        $query = SysMember::notDeleted()->where('status', 0);
        if ($keyword !== '') {
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->whereLike('code', '%' . $keyword . '%')
                    ->whereLike('nickname', '%' . $keyword . '%', 'OR')
                    ->whereLike('phone', '%' . $keyword . '%', 'OR')
                    ->whereLike('email', '%' . $keyword . '%', 'OR');
            });
        }

        if ($selectedId > 0) {
            $query->where(function ($subQuery) use ($selectedId) {
                $subQuery->where('status', 0)->whereOr('id', $selectedId);
            });
        }

        $list = $query
            ->field(['id', 'code', 'nickname', 'phone', 'status'])
            ->order('id', 'desc')
            ->limit(50)
            ->select()
            ->toArray();

        $options = array_map(static function (array $item) use ($selectedId): array {
            $label = trim((string) ($item['nickname'] ?? ''));
            if ($label === '') {
                $label = '会员';
            }

            $code = trim((string) ($item['code'] ?? ''));
            $phone = trim((string) ($item['phone'] ?? ''));
            $text = $label . '（' . ($code === '' ? '-' : $code);
            if ($phone !== '') {
                $text .= ' / ' . $phone;
            }
            $text .= '）';

            return [
                'name' => $text,
                'value' => (int) ($item['id'] ?? 0),
                'selected' => (int) ($item['id'] ?? 0) === $selectedId,
            ];
        }, $list);

        return $this->success($options);
    }

    #[Permission('sys.message.view')]
    public function sourceOptions(): Json
    {
        $keyword = trim((string) input('keyword/s', ''));

        $query = SysMember::notDeleted()
            ->where('source', '<>', '')
            ->whereNotNull('source');

        if ($keyword !== '') {
            $query->whereLike('source', '%' . $keyword . '%');
        }

        $list = $query
            ->distinct(true)
            ->field(['source'])
            ->order('source', 'asc')
            ->limit(50)
            ->select()
            ->toArray();

        $options = array_values(array_filter(array_map(static function (array $item): ?array {
            $source = trim((string) ($item['source'] ?? ''));
            if ($source === '') {
                return null;
            }

            return [
                'name' => $source,
                'value' => $source,
            ];
        }, $list)));

        return $this->success($options);
    }

    #[Permission('sys.message.view')]
    public function filterMemberCount(): Json
    {
        $filter = $this->normalizeFilter($this->request->get());
        $count = $this->buildMemberFilterQuery($filter)->count();

        return $this->success([
            'count' => (int) $count,
        ]);
    }

    #[Permission('sys.message.add')]
    public function save(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $data = $this->normalizePayload($this->request->post());
            $this->validate($data, SysMessageValidate::class . '.create');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $records = $this->buildCreateRecords($data);
        if (empty($records)) {
            return $this->error('未匹配到可发送的会员', 1);
        }

        Db::startTrans();
        try {
            $message = new SysMessage();
            $message->saveAll($records);
            Db::commit();
        } catch (\Throwable $exception) {
            Db::rollback();
            return $this->error($exception->getMessage(), 500);
        }

        return $this->success([
            'count' => count($records),
        ], '发送成功');
    }

    #[Permission('sys.message.edit')]
    public function update(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $message = SysMessage::notDeleted()->find($id);
        if (!$message) {
            return $this->error('站内消息不存在', 404);
        }

        try {
            $data = $this->normalizePayload($this->request->post(), $id);
            $data['send_mode'] = 'single';
            $this->validate($data, SysMessageValidate::class . '.update');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $payload = $this->buildRecordPayload($data, $data['user_id']);
        $payload['updater'] = $this->operator();
        $message->save($payload);

        return $this->success(null, '更新成功');
    }

    #[Permission('sys.message.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], SysMessageValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $message = SysMessage::notDeleted()->find($id);
        if (!$message) {
            return $this->error('站内消息不存在或已删除', 404);
        }

        $message->save([
            'deleted' => 1,
            'updater' => $this->operator(),
        ]);

        return $this->success(null, '删除成功');
    }

    private function buildCreateRecords(array $data): array
    {
        $memberIds = [];
        if ($data['send_mode'] === 'filter') {
            $memberIds = $this->buildMemberFilterQuery($data['filter'])->column('id');
        } else {
            $memberIds = [$data['user_id']];
        }

        $memberIds = array_values(array_unique(array_filter(array_map('intval', $memberIds))));
        if (empty($memberIds)) {
            return [];
        }

        $records = [];
        foreach ($memberIds as $memberId) {
            $record = $this->buildRecordPayload($data, $memberId);
            $record['creator'] = $this->operator();
            $record['updater'] = $this->operator();
            $records[] = $record;
        }

        return $records;
    }

    private function buildRecordPayload(array $data, int $memberId): array
    {
        return [
            'user_id' => $memberId,
            'user_type' => 'member',
            'sender_id' => $data['sender_id'],
            'sender_type' => 'admin',
            'title' => $data['title'],
            'summary' => $data['summary'],
            'content' => $data['content'],
            'biz_type' => $data['biz_type'] === '' ? 'system' : $data['biz_type'],
            'read_status' => $data['read_status'],
            'status' => $data['status'],
            'read_time' => $data['read_status'] === 1
                ? ($data['read_time'] === '' ? date('Y-m-d H:i:s') : $data['read_time'])
                : null,
            'send_time' => $data['send_time'] === '' ? date('Y-m-d H:i:s') : $data['send_time'],
            'remark' => $data['remark'],
        ];
    }

    private function normalizePayload(array $data, int $id = 0): array
    {
        $readStatus = (int) ($data['read_status'] ?? 0);

        return [
            'id' => $id,
            'send_mode' => trim((string) ($data['send_mode'] ?? 'single')) ?: 'single',
            'user_id' => (int) ($data['user_id'] ?? 0),
            'sender_id' => (int) ($this->adminUser['id'] ?? 0),
            'title' => trim((string) ($data['title'] ?? '')),
            'summary' => trim((string) ($data['summary'] ?? '')),
            'content' => trim((string) ($data['content'] ?? '')),
            'biz_type' => trim((string) ($data['biz_type'] ?? 'system')),
            'read_status' => $readStatus,
            'read_time' => trim((string) ($data['read_time'] ?? '')),
            'status' => (int) ($data['status'] ?? 0),
            'send_time' => trim((string) ($data['send_time'] ?? '')),
            'remark' => trim((string) ($data['remark'] ?? '')),
            'filter' => $this->normalizeFilter($data),
            'filter_keyword' => trim((string) ($data['filter_keyword'] ?? '')),
            'filter_status' => trim((string) ($data['filter_status'] ?? '')),
            'filter_wechat_bound' => trim((string) ($data['filter_wechat_bound'] ?? '')),
            'filter_source' => trim((string) ($data['filter_source'] ?? '')),
        ];
    }

    private function normalizeFilter(array $data): array
    {
        return [
            'keyword' => trim((string) ($data['filter_keyword'] ?? '')),
            'status' => trim((string) ($data['filter_status'] ?? '')),
            'wechat_bound' => trim((string) ($data['filter_wechat_bound'] ?? '')),
            'source' => trim((string) ($data['filter_source'] ?? '')),
        ];
    }

    private function buildMemberFilterQuery(array $filter)
    {
        return SysMember::notDeleted()
            ->withSearch(['keyword', 'status', 'wechat_bound', 'source'], [
                'keyword' => $filter['keyword'] ?? '',
                'status' => $filter['status'] ?? '',
                'wechat_bound' => $filter['wechat_bound'] ?? '',
                'source' => $filter['source'] ?? '',
            ]);
    }

}
