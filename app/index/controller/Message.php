<?php

namespace app\index\controller;

use app\index\IndexController;
use app\index\model\SysMessage;
use think\response\Json;

class Message extends IndexController
{
    public function index()
    {
        if ($response = $this->requireMemberLogin()) {
            return $response;
        }

        return $this->fetch();
    }

    public function page(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        $member = $this->findCurrentMember(['id', 'code', 'status']);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被禁用', 404, ['redirect' => '/index/login/index']);
        }

        $page = max(1, input('page/d', 1));
        $limit = min(20, max(1, input('limit/d', 10)));
        $readStatus = trim((string) input('read_status/s', ''));

        $query = SysMessage::notDeleted()
            ->where('user_id', (int) $member->id)
            ->where('user_type', 'member')
            ->where('status', 0);

        if ($readStatus !== '' && in_array($readStatus, ['0', '1'], true)) {
            $query->where('read_status', (int) $readStatus);
        }

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'title',
                'summary',
                'biz_type',
                'read_status',
                'send_time',
                'read_time',
                'create_time',
            ])
            ->order('send_time', 'desc')
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        return $this->pageResult([
            'list' => $list,
            'page' => $page,
            'limit' => $limit,
            'has_more' => ($page * $limit) < $count ? 1 : 0,
        ], $count);
    }

    public function detail(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        $memberId = $this->currentMemberId();
        $id = input('id/d', 0);
        if ($id <= 0) {
            return $this->error('参数错误', 1);
        }

        $message = SysMessage::notDeleted()
            ->where('id', $id)
            ->where('user_id', $memberId)
            ->where('user_type', 'member')
            ->where('status', 0)
            ->field([
                'id',
                'title',
                'summary',
                'content',
                'biz_type',
                'read_status',
                'send_time',
                'read_time',
                'create_time',
            ])
            ->find();

        if (!$message) {
            return $this->error('站内消息不存在', 404);
        }

        return $this->success($message->toArray());
    }

    public function read(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $member = $this->findCurrentMember(['id', 'code', 'status']);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被禁用', 404, ['redirect' => '/index/login/index']);
        }

        $id = input('id/d', 0);
        if ($id <= 0) {
            return $this->error('参数错误', 1);
        }

        $message = SysMessage::notDeleted()
            ->where('id', $id)
            ->where('user_id', (int) $member->id)
            ->where('user_type', 'member')
            ->where('status', 0)
            ->find();

        if (!$message) {
            return $this->error('站内消息不存在', 404);
        }

        if ((int) $message->read_status !== 1) {
            $message->save([
                'read_status' => 1,
                'read_time' => date('Y-m-d H:i:s'),
                'updater' => (string) ($member->code ?? 'member'),
            ]);
        }

        return $this->success(null, '已标记为已读');
    }

    public function readAll(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $member = $this->findCurrentMember(['id', 'code', 'status']);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被禁用', 404, ['redirect' => '/index/login/index']);
        }

        $affected = SysMessage::notDeleted()
            ->where('user_id', (int) $member->id)
            ->where('user_type', 'member')
            ->where('status', 0)
            ->where('read_status', 0)
            ->update([
                'read_status' => 1,
                'read_time' => date('Y-m-d H:i:s'),
                'updater' => (string) ($member->code ?? 'member'),
            ]);

        return $this->success([
            'affected' => (int) $affected,
        ], '已全部标记为已读');
    }

    public function unreadCount(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        $memberId = $this->currentMemberId();
        $count = SysMessage::notDeleted()
            ->where('user_id', $memberId)
            ->where('user_type', 'member')
            ->where('status', 0)
            ->where('read_status', 0)
            ->count();

        return $this->success([
            'count' => (int) $count,
        ]);
    }
}
