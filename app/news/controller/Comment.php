<?php

namespace app\news\controller;

use app\news\NewsAdminController;
use app\news\model\NewsArticle as NewsArticleModel;
use app\news\model\NewsComment as NewsCommentModel;
use app\news\model\NewsSite;
use app\news\validate\NewsCommentValidate;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\response\Json;

class Comment extends NewsAdminController
{
    #[Permission('news.comment.view')]
    public function index()
    {
        $this->assign('siteOptionsJson', json_encode(NewsSite::getSiteOptions(false), JSON_UNESCAPED_UNICODE));

        return $this->fetch('comment/index');
    }

    #[Permission(['news.comment.view', 'news.comment.audit'], mode: 'any')]
    public function form()
    {
        $this->assign('id', input('id/d', 0));

        return $this->fetch('comment/form');
    }

    #[Permission('news.comment.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $status = input('status', '', 'trim');
        $articleId = input('article_id', '', 'trim');
        $siteId = input('site_id', '', 'trim');

        $query = NewsCommentModel::notDeleted()
            ->with(['article', 'member', 'replyMember'])
            ->withSearch(['keyword', 'status', 'article_id', 'site_id'], [
                'keyword' => $keyword,
                'status' => $status,
                'article_id' => $articleId,
                'site_id' => $siteId,
            ]);

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'site_id',
                'article_id',
                'root_id',
                'parent_id',
                'member_id',
                'reply_member_id',
                'nickname',
                'avatar',
                'content',
                'status',
                'ip',
                'user_agent',
                'like_count',
                'audit_time',
                'remark',
                'create_time',
            ])
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        $siteMap = $this->getSiteNameMap();
        foreach ($list as &$item) {
            $item['site_name'] = $siteMap[(int) ($item['site_id'] ?? 0)] ?? '-';
            $item['article_title'] = (string) ($item['article']['title'] ?? '');
            $item['member_name'] = (string) ($item['member']['nickname'] ?? '');
            $item['reply_member_name'] = (string) ($item['replyMember']['nickname'] ?? '');
            unset($item['article'], $item['member'], $item['replyMember']);
        }
        unset($item);

        return $this->pageResult($list, $count);
    }

    #[Permission('news.comment.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsCommentValidate::class . '.detail');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $row = NewsCommentModel::notDeleted()
            ->with(['article', 'member', 'replyMember'])
            ->find($id);

        if (!$row) {
            return $this->error('评论不存在', 404);
        }

        $data = $row->toArray();
        $data['article_title'] = (string) ($data['article']['title'] ?? '');
        $data['member_name'] = (string) ($data['member']['nickname'] ?? '');
        $data['reply_member_name'] = (string) ($data['replyMember']['nickname'] ?? '');
        unset($data['article'], $data['member'], $data['replyMember']);

        return $this->success($data);
    }

    #[Permission('news.comment.audit')]
    public function audit(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $data = [
            'id' => input('id/d', 0),
            'status' => input('status/d', 0),
            'remark' => trim((string) input('remark/s', '')),
        ];

        try {
            $this->validate($data, NewsCommentValidate::class . '.audit');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $comment = NewsCommentModel::notDeleted()->find((int) $data['id']);
        if (!$comment) {
            return $this->error('评论不存在', 404);
        }

        $comment->save([
            'status' => $data['status'],
            'remark' => $data['remark'] === '' ? null : $data['remark'],
            'audit_time' => date('Y-m-d H:i:s'),
            'updater' => $this->operator(),
        ]);

        $this->syncArticleCommentCount((int) $comment->article_id);

        return $this->success(null, '审核成功');
    }

    #[Permission('news.comment.delete')]
    public function delete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], NewsCommentValidate::class . '.delete');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $comment = NewsCommentModel::notDeleted()->find($id);
        if (!$comment) {
            return $this->error('评论不存在或已删除', 404);
        }

        $articleId = (int) $comment->article_id;
        $comment->save([
            'deleted' => 1,
            'updater' => $this->operator(),
        ]);

        $this->syncArticleCommentCount($articleId);

        return $this->success(null, '删除成功');
    }

    private function syncArticleCommentCount(int $articleId): void
    {
        if ($articleId <= 0) {
            return;
        }

        $count = NewsCommentModel::notDeleted()
            ->where('article_id', $articleId)
            ->where('status', NewsCommentModel::STATUS_APPROVED)
            ->count();

        NewsArticleModel::notDeleted()->where('id', $articleId)->update([
            'comment_count' => (int) $count,
        ]);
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
