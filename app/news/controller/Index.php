<?php

namespace app\news\controller;

use app\news\NewsIndexController;
use app\news\model\NewsArticle as NewsArticleModel;
use app\news\model\NewsComment as NewsCommentModel;
use think\Response;
use think\exception\ValidateException;
use think\response\Json;
use think\response\Redirect;
use think\annotation\route\Get;

class Index extends NewsIndexController
{
    public function index(): string
    {
        return $this->renderNewsHome();
    }

    public function channel(): string|Redirect|Response
    {
        return $this->renderNewsChannel();
    }

    #[Get('/news-detail')]
    public function detail(): string|Response
    {
        return $this->renderNewsDetail();
    }

    #[Get('/about')]
    public function about(): string
    {
        $this->assign('newsNavActive', 'about');

        return $this->fetch();
    }

    public function submitComment(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $data = [
            'article_id' => input('article_id/d', 0),
            'nickname' => trim((string) input('nickname/s', '')),
            'content' => trim((string) input('content/s', '')),
        ];

        try {
            $this->validate($data, [
                'article_id' => 'require|integer|gt:0',
                'nickname' => 'max:64',
                'content' => 'require|max:2000',
            ], [
                'article_id.require' => '文章参数错误',
                'article_id.integer' => '文章参数错误',
                'article_id.gt' => '文章参数错误',
                'nickname.max' => '昵称长度不能超过64个字符',
                'content.require' => '评论内容不能为空',
                'content.max' => '评论内容不能超过2000个字符',
            ]);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $site = $this->resolveNewsSite();
        $articleQuery = $this->buildPublishedArticleQuery((int) ($site['id'] ?? 0));
        $article = $articleQuery->where('id', (int) $data['article_id'])->find();
        if (!$article) {
            return $this->error('文章不存在或未发布', 404);
        }

        if ((int) ($article->allow_comment ?? 0) !== 1) {
            return $this->error('当前文章未开启评论', 1);
        }

        $member = $this->getLoginMember();
        $nickname = $member ? $this->buildMemberDisplayName($member) : $data['nickname'];
        $nickname = trim((string) $nickname);
        if ($nickname === '') {
            return $this->error('请填写评论昵称', 1);
        }

        $status = $member ? NewsCommentModel::STATUS_APPROVED : NewsCommentModel::STATUS_PENDING;
        $siteId = (int) ($article->site_id ?? 0);
        if ($siteId <= 0) {
            $siteId = (int) ($site['id'] ?? 0);
        }

        $comment = new NewsCommentModel();
        $comment->save([
            'site_id' => $siteId > 0 ? $siteId : null,
            'article_id' => (int) $article->id,
            'root_id' => 0,
            'parent_id' => 0,
            'member_id' => (int) ($member['id'] ?? 0),
            'reply_member_id' => 0,
            'nickname' => $nickname,
            'avatar' => (string) ($member['avatar'] ?? ''),
            'content' => $data['content'],
            'status' => $status,
            'ip' => (string) $this->request->ip(),
            'user_agent' => (string) $this->request->server('HTTP_USER_AGENT', ''),
            'like_count' => 0,
            'creator' => $member ? $nickname : 'guest',
            'updater' => $member ? $nickname : 'guest',
        ]);

        if ($status === NewsCommentModel::STATUS_APPROVED) {
            $this->syncArticleCommentCount((int) $article->id);
            return $this->success(['refresh' => true], '评论发布成功');
        }

        return $this->success(['refresh' => false], '评论提交成功，审核后显示');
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
}
