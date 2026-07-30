<?php

namespace app\news;

use app\news\model\NewsArticle;
use app\news\model\NewsChannel;
use app\news\model\NewsComment;
use app\news\model\NewsSite;
use app\news\model\NewsTemplate;
use app\news\model\NewsTemplatePage;
use app\index\IndexController;
use think\db\Query;
use think\Response;
use think\facade\View;
use think\response\Redirect;

class NewsIndexController extends IndexController
{
    protected ?array $newsSite = null;
    protected ?array $newsTemplate = null;

    protected function initialize()
    {
        parent::initialize();
    }

    protected function renderNewsHome(): string
    {
        $site = $this->resolveNewsSite();
        [$channelTree, $channelMap] = $this->getChannelContext((int) ($site['id'] ?? 0));

        $featuredArticles = $this->decorateArticles(
            $this->buildPublishedArticleQuery((int) ($site['id'] ?? 0))
                ->where('is_recommend', 1)
                ->order('is_top', 'desc')
                ->order('publish_time', 'desc')
                ->order('id', 'desc')
                ->limit(6)
                ->select()
                ->toArray(),
            $channelMap
        );

        $latestArticles = $this->decorateArticles(
            $this->buildPublishedArticleQuery((int) ($site['id'] ?? 0))
                ->order('is_top', 'desc')
                ->order('publish_time', 'desc')
                ->order('id', 'desc')
                ->limit(10)
                ->select()
                ->toArray(),
            $channelMap
        );

        $articleCount = (clone $this->buildPublishedArticleQuery((int) ($site['id'] ?? 0)))->count();
        $primaryChannels = array_slice($channelTree, 0, 6);
        $heroArticle = $featuredArticles[0] ?? ($latestArticles[0] ?? null);

        $this->assignNewsSeo(
            trim((string) ($site['site_name'] ?? '内容中心')),
            trim((string) ($site['site_name'] ?? '内容中心')),
            trim((string) ($site['remark'] ?? '内容中心前台展示页'))
        );

        $this->assign([
            'newsSite' => $site,
            'channelTree' => $channelTree,
            'featuredArticles' => $featuredArticles,
            'latestArticles' => $latestArticles,
            'primaryChannels' => $primaryChannels,
            'heroArticle' => $heroArticle,
            'newsNavActive' => 'home',
            'newsStats' => [
                'channel_count' => count($channelMap),
                'article_count' => (int) $articleCount,
                'member_state' => $this->memberUser ? '会员已登录' : '游客访问',
            ],
        ]);

        return $this->renderNewsTemplatePage(
            NewsTemplatePage::TYPE_INDEX,
            null,
            'index/index'
        );
    }

    protected function renderNewsChannel(): string|Redirect|Response
    {
        $site = $this->resolveNewsSite();
        [$channelTree, $channelMap] = $this->getChannelContext((int) ($site['id'] ?? 0));
        $channel = $this->findChannel($channelMap);

        if (!$channel) {
            return response('栏目不存在', 404);
        }

        if ((int) ($channel['type'] ?? 0) === NewsChannel::TYPE_LINK && trim((string) ($channel['target'] ?? '')) !== '') {
            return redirect((string) $channel['target']);
        }

        $breadcrumb = $this->buildChannelBreadcrumb($channel, $channelMap);
        $channelChildren = $this->findChildChannels((int) ($channel['id'] ?? 0), $channelMap);
        $channelChildren = $this->appendChannelArticleCounts($channelChildren, (int) ($site['id'] ?? 0), $channelMap);
        $channelPeers = $this->findPeerChannels($channel, $channelMap);
        $seoTitle = trim((string) (($channel['seo_title'] ?? '') !== '' ? $channel['seo_title'] : ($channel['name'] ?? '')));
        $seoKeywords = trim((string) (($channel['seo_keywords'] ?? '') !== '' ? $channel['seo_keywords'] : ($site['site_name'] ?? '')));
        $seoDescription = trim((string) (($channel['seo_description'] ?? '') !== '' ? $channel['seo_description'] : (($channel['summary'] ?? '') !== '' ? $channel['summary'] : ($site['remark'] ?? ''))));

        if ((int) ($channel['type'] ?? 0) === NewsChannel::TYPE_PAGE) {
            $pageContent = $this->buildPageContentData($channel, (int) ($site['id'] ?? 0), $channelMap);
            $this->assignNewsSeo($seoTitle, $seoKeywords, $seoDescription);
            $this->assign([
                'newsSite' => $site,
                'channelTree' => $channelTree,
                'currentChannel' => $channel,
                'pageContent' => $pageContent,
                'channelBreadcrumb' => $breadcrumb,
                'channelArticles' => [],
                'channelArticleCount' => 0,
                'channelPage' => 1,
                'channelPageSize' => 10,
                'channelHasMore' => false,
                'channelPrevUrl' => '',
                'channelNextUrl' => '',
                'channelKeyword' => '',
                'isPageChannel' => true,
                'currentChannelChildren' => $channelChildren,
                'currentChannelPeers' => $channelPeers,
                'newsNavActive' => $this->resolveNewsNavActive($channel),
            ]);

            return $this->renderNewsTemplatePage(
                NewsTemplatePage::TYPE_PAGE,
                $this->resolveChannelPageCode($channel),
                'index/channel'
            );
        }

        $page = max(1, input('page/d', 1));
        $pageSize = 10;
        $channelIds = $this->collectChildChannelIds((int) $channel['id'], $channelMap);
        $query = $this->buildPublishedArticleQuery((int) ($site['id'] ?? 0))
            ->whereIn('channel_id', $channelIds);

        $keyword = trim((string) input('keyword/s', ''));
        if ($keyword !== '') {
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->whereLike('title', '%' . $keyword . '%')
                    ->whereLike('summary', '%' . $keyword . '%', 'OR');
            });
        }

        $count = (clone $query)->count();
        $articles = $this->decorateArticles(
            $query
                ->order('is_top', 'desc')
                ->order('publish_time', 'desc')
                ->order('id', 'desc')
                ->page($page, $pageSize)
                ->select()
                ->toArray(),
            $channelMap
        );

        $this->assignNewsSeo($seoTitle, $seoKeywords, $seoDescription);
        $this->assign([
            'newsSite' => $site,
            'channelTree' => $channelTree,
            'currentChannel' => $channel,
            'channelArticles' => $articles,
            'channelArticleCount' => (int) $count,
            'channelPage' => $page,
            'channelPageSize' => $pageSize,
            'channelHasMore' => ($page * $pageSize) < $count,
            'channelPrevUrl' => $page > 1 ? $this->buildChannelPageUrl($channel, $page - 1, $keyword) : '',
            'channelNextUrl' => ($page * $pageSize) < $count ? $this->buildChannelPageUrl($channel, $page + 1, $keyword) : '',
            'channelKeyword' => $keyword,
            'channelBreadcrumb' => $breadcrumb,
            'isPageChannel' => false,
            'currentChannelChildren' => $channelChildren,
            'currentChannelPeers' => $channelPeers,
            'newsNavActive' => $this->resolveNewsNavActive($channel),
        ]);

        return $this->renderNewsTemplatePage(
            NewsTemplatePage::TYPE_LIST,
            $this->resolveChannelPageCode($channel),
            'index/channel'
        );
    }

    protected function buildPageContentData(array $channel, int $siteId, array $channelMap): array
    {
        $channelId = (int) ($channel['id'] ?? 0);
        if ($channelId > 0) {
            $article = $this->buildPublishedArticleQuery($siteId)
                ->where('channel_id', $channelId)
                ->order('is_top', 'desc')
                ->order('publish_time', 'desc')
                ->order('id', 'desc')
                ->find();

            if (!$article) {
                $query = NewsArticle::notDeleted()->where('channel_id', $channelId);
                if ($siteId > 0) {
                    $this->applySiteScope($query, $siteId);
                }

                $article = $query
                    ->order('is_top', 'desc')
                    ->order('id', 'desc')
                    ->find();
            }

            if ($article) {
                $decorated = $this->decorateArticles([$article->toArray()], $channelMap);
                $articleData = $decorated[0] ?? $article->toArray();

                return [
                    'source' => 'article',
                    'title' => (string) ($articleData['title'] ?? ''),
                    'summary' => trim((string) ($articleData['summary'] ?? '')),
                    'content' => (string) ($articleData['content'] ?? ''),
                    'author' => (string) ($articleData['author'] ?? ''),
                    'date' => (string) ($articleData['publish_date'] ?? '') === '-' ? '' : (string) ($articleData['publish_date'] ?? ''),
                    'view_count' => (int) ($articleData['view_count'] ?? 0),
                    'channel_name' => (string) ($articleData['channel_name'] ?? ($channel['name'] ?? '')),
                    'url' => (string) ($articleData['url'] ?? ''),
                ];
            }
        }

        return [
            'source' => 'channel',
            'title' => (string) ($channel['name'] ?? ''),
            'summary' => trim((string) ($channel['summary'] ?? '')),
            'content' => (string) ($channel['content'] ?? ''),
            'author' => '',
            'date' => '',
            'view_count' => 0,
            'channel_name' => (string) ($channel['name'] ?? ''),
            'url' => (string) ($channel['url'] ?? ''),
        ];
    }

    protected function renderNewsDetail(): string|Response
    {
        $site = $this->resolveNewsSite();
        [$channelTree, $channelMap] = $this->getChannelContext((int) ($site['id'] ?? 0));
        $article = $this->findArticle((int) ($site['id'] ?? 0));

        if (!$article) {
            return response('文章不存在', 404);
        }

        NewsArticle::notDeleted()->where('id', (int) $article['id'])->inc('view_count')->update();
        $article['view_count'] = (int) ($article['view_count'] ?? 0) + 1;

        $currentChannel = $channelMap[(int) ($article['channel_id'] ?? 0)] ?? null;
        $channelChildren = $currentChannel ? $this->findChildChannels((int) ($currentChannel['id'] ?? 0), $channelMap) : [];
        $channelPeers = $currentChannel ? $this->findPeerChannels($currentChannel, $channelMap) : [];
        $relatedArticles = $this->decorateArticles(
            $this->buildPublishedArticleQuery((int) ($site['id'] ?? 0))
                ->where('channel_id', (int) ($article['channel_id'] ?? 0))
                ->where('id', '<>', (int) $article['id'])
                ->order('publish_time', 'desc')
                ->order('id', 'desc')
                ->limit(6)
                ->select()
                ->toArray(),
            $channelMap
        );

        $this->assignNewsSeo(
            trim((string) (($article['seo_title'] ?? '') !== '' ? $article['seo_title'] : ($article['title'] ?? ''))),
            trim((string) (($article['seo_keywords'] ?? '') !== '' ? $article['seo_keywords'] : ($currentChannel['name'] ?? ''))),
            trim((string) (($article['seo_description'] ?? '') !== '' ? $article['seo_description'] : (($article['summary'] ?? '') !== '' ? $article['summary'] : ($site['remark'] ?? ''))))
        );

        $decoratedArticles = $this->decorateArticles([$article], $channelMap);
        $commentQuery = NewsComment::notDeleted()
            ->where('article_id', (int) $article['id'])
            ->where('status', NewsComment::STATUS_APPROVED)
            ->where('parent_id', 0);
        $articleCommentCount = (int) (clone $commentQuery)->count();
        $articleComments = $this->decorateComments(
            $commentQuery
                ->order('create_time', 'desc')
                ->order('id', 'desc')
                ->limit(20)
                ->select()
                ->toArray()
        );

        $this->assign([
            'newsSite' => $site,
            'channelTree' => $channelTree,
            'currentChannel' => $currentChannel,
            'article' => $decoratedArticles[0] ?? $article,
            'relatedArticles' => $relatedArticles,
            'articleComments' => $articleComments,
            'articleCommentCount' => $articleCommentCount,
            'detailBreadcrumb' => $this->buildArticleBreadcrumb($currentChannel, $article, $channelMap),
            'currentChannelChildren' => $channelChildren,
            'currentChannelPeers' => $channelPeers,
            'newsNavActive' => $this->resolveNewsNavActive($currentChannel),
        ]);

        return $this->renderNewsTemplatePage(
            NewsTemplatePage::TYPE_DETAIL,
            $this->resolveDetailPageCode($currentChannel),
            'index/detail'
        );
    }

    protected function resolveNewsSite(): array
    {
        if ($this->newsSite !== null) {
            return $this->newsSite;
        }

        $host = strtolower((string) $this->request->host());
        $host = preg_replace('/:\d+$/', '', $host) ?: '';

        $query = NewsSite::notDeleted()->where('status', 0);
        $site = null;

        if ($host !== '') {
            $site = $query->where('domain', $host)->order('sort', 'asc')->order('id', 'asc')->find();
        }

        if (!$site) {
            $site = NewsSite::notDeleted()
                ->where('status', 0)
                ->order('sort', 'asc')
                ->order('id', 'asc')
                ->find();
        }

        if (!$site) {
            $site = NewsSite::notDeleted()
                ->order('sort', 'asc')
                ->order('id', 'asc')
                ->find();
        }

        $this->newsSite = $this->decorateNewsSite($site ? $site->toArray() : [
            'id' => 0,
            'site_code' => 'default',
            'site_name' => '内容中心',
            'domain' => $host,
            'remark' => 'CMS 前台展示页',
        ]);

        return $this->newsSite;
    }

    protected function decorateNewsSite(array $site): array
    {
        $site['site_logo'] = trim((string) \sys_config('site_logo', ''));
        if ($site['site_logo'] === '') {
            $site['site_logo'] = trim((string) \sys_config('site_icon', '/static/news/system-logo.png'));
        }

        return $site;
    }

    protected function getChannelContext(int $siteId): array
    {
        $query = NewsChannel::notDeleted()
            ->where('status', 0)
            ->where('is_show', 1)
            ->order('sort', 'asc')
            ->order('id', 'asc');

        if ($siteId > 0) {
            $this->applySiteScope($query, $siteId);
        }

        $channels = $query->select()->toArray();
        $map = [];
        foreach ($channels as $channel) {
            $channel = $this->decorateChannel($channel);
            $channel['children'] = [];
            $map[(int) $channel['id']] = $channel;
        }

        return [$this->buildChannelTree(array_values($map)), $map];
    }

    protected function resolveNewsTemplate(): ?array
    {
        if ($this->newsTemplate !== null) {
            return $this->newsTemplate;
        }

        $site = $this->resolveNewsSite();
        $templateId = (int) ($site['template_id'] ?? 0);
        $template = null;

        if ($templateId > 0) {
            $template = NewsTemplate::notDeleted()
                ->where('id', $templateId)
                ->where('status', 0)
                ->find();
        }

        if (!$template && (int) ($site['id'] ?? 0) > 0) {
            $template = NewsTemplate::notDeleted()
                ->where('site_id', (int) $site['id'])
                ->where('status', 0)
                ->order('is_default', 'desc')
                ->order('sort', 'asc')
                ->order('id', 'asc')
                ->find();
        }

        if (!$template) {
            $template = NewsTemplate::notDeleted()
                ->where('status', 0)
                ->order('is_default', 'desc')
                ->order('sort', 'asc')
                ->order('id', 'asc')
                ->find();
        }

        $this->newsTemplate = $template ? $template->toArray() : [];

        return $this->newsTemplate ?: null;
    }

    protected function buildChannelTree(array $channels, int $parentId = 0): array
    {
        $tree = [];

        foreach ($channels as $channel) {
            if ((int) ($channel['parent_id'] ?? 0) !== $parentId) {
                continue;
            }

            $channel['children'] = $this->buildChannelTree($channels, (int) $channel['id']);
            $tree[] = $channel;
        }

        return $tree;
    }

    protected function buildPublishedArticleQuery(int $siteId)
    {
        $query = NewsArticle::notDeleted()->where('status', NewsArticle::STATUS_PUBLISHED);

        if ($siteId > 0) {
            $this->applySiteScope($query, $siteId);
        }

        return $query;
    }

    protected function applySiteScope(Query $query, int $siteId): void
    {
        $query->where(function (Query $subQuery) use ($siteId) {
            $subQuery->where('site_id', $siteId)
                ->whereOr(function (Query $orQuery) {
                    $orQuery->whereNull('site_id')
                        ->whereOr('site_id', 0);
                });
        });
    }

    protected function resolveTemplatePage(int $pageType, ?string $pageCode = null): ?array
    {
        $template = $this->resolveNewsTemplate();
        $templateId = (int) ($template['id'] ?? 0);
        if ($templateId <= 0) {
            return null;
        }

        $query = NewsTemplatePage::notDeleted()
            ->where('template_id', $templateId)
            ->where('status', 0);

        $pageCode = trim((string) $pageCode);
        if ($pageCode !== '') {
            $page = (clone $query)->where('page_code', $pageCode)->find();
            if ($page) {
                return $page->toArray();
            }
        }

        $page = $query
            ->where('page_type', $pageType)
            ->order('is_default', 'desc')
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->find();

        return $page ? $page->toArray() : null;
    }

    protected function decorateChannel(array $channel): array
    {
        $path = $this->normalizeChannelPath((string) ($channel['path'] ?? ''));
        $slug = trim((string) ($channel['slug'] ?? ''));
        $id = (int) ($channel['id'] ?? 0);
        $channel['url'] = $path !== ''
            ? $path
            : '/news/index/channel?' . ($slug !== '' ? 'slug=' . urlencode($slug) : 'id=' . $id);
        $channel['summary'] = trim((string) ($channel['summary'] ?? ''));
        $channel['content'] = (string) ($channel['content'] ?? '');

        return $channel;
    }

    protected function resolveNewsNavActive(?array $channel): string
    {
        if (!$channel) {
            return '';
        }

        $slug = trim((string) ($channel['slug'] ?? ''));
        $path = $this->normalizeChannelPath((string) ($channel['path'] ?? ''));

        if ($slug === 'news/list' || $path === '/news-list') {
            return 'news';
        }

        if ($slug === 'news/page-about' || $path === '/page-test') {
            return 'test';
        }

        return (int) ($channel['type'] ?? 0) === NewsChannel::TYPE_PAGE ? 'test' : 'news';
    }

    protected function resolveChannelPageCode(array $channel): ?string
    {
        $pageCode = trim((string) ($channel['list_template'] ?? ''));

        return $pageCode === '' ? null : $pageCode;
    }

    protected function resolveDetailPageCode(?array $channel): ?string
    {
        $pageCode = trim((string) ($channel['detail_template'] ?? ''));

        return $pageCode === '' ? null : $pageCode;
    }

    protected function decorateArticles(array $articles, array $channelMap): array
    {
        foreach ($articles as &$article) {
            $slug = trim((string) ($article['slug'] ?? ''));
            $id = (int) ($article['id'] ?? 0);
            $article['url'] = '/news-detail?' . ($slug !== '' ? 'slug=' . urlencode($slug) : 'id=' . $id);
            $article['channel_name'] = $channelMap[(int) ($article['channel_id'] ?? 0)]['name'] ?? '-';
            $article['publish_date'] = $this->formatDate((string) ($article['publish_time'] ?? ''));
            $article['summary'] = trim((string) ($article['summary'] ?? ''));
        }
        unset($article);

        return $articles;
    }

    protected function decorateComments(array $comments): array
    {
        foreach ($comments as &$comment) {
            $nickname = trim((string) ($comment['nickname'] ?? ''));
            $comment['nickname'] = $nickname === '' ? '访客' : $nickname;
            $comment['avatar'] = trim((string) ($comment['avatar'] ?? ''));
            $comment['content'] = trim((string) ($comment['content'] ?? ''));
            $comment['like_count'] = (int) ($comment['like_count'] ?? 0);
            $comment['publish_date'] = $this->formatDateTime((string) ($comment['create_time'] ?? ''));
            $comment['initial'] = $this->firstTextCharacter($comment['nickname'], '访');
        }
        unset($comment);

        return $comments;
    }

    protected function firstTextCharacter(string $value, string $default = ''): string
    {
        $value = trim($value);
        if ($value === '') {
            return $default;
        }

        return function_exists('mb_substr') ? mb_substr($value, 0, 1, 'UTF-8') : substr($value, 0, 1);
    }

    protected function findChannel(array $channelMap): ?array
    {
        $id = input('id/d', 0);
        if ($id > 0 && isset($channelMap[$id])) {
            return $channelMap[$id];
        }

        $path = $this->normalizeChannelPath((string) input('path/s', ''));
        if ($path !== '') {
            foreach ($channelMap as $channel) {
                if ($this->normalizeChannelPath((string) ($channel['path'] ?? '')) === $path) {
                    return $channel;
                }
            }
        }

        $slug = trim((string) input('slug/s', ''));
        if ($slug === '') {
            return null;
        }

        foreach ($channelMap as $channel) {
            if ((string) ($channel['slug'] ?? '') === $slug) {
                return $channel;
            }
        }

        return null;
    }

    protected function findArticle(int $siteId): ?array
    {
        $query = $this->buildPublishedArticleQuery($siteId);
        $id = input('id/d', 0);

        if ($id > 0) {
            $article = (clone $query)->where('id', $id)->find();

            return $article ? $article->toArray() : null;
        }

        $slug = trim((string) input('slug/s', ''));
        if ($slug === '') {
            return null;
        }

        $article = (clone $query)->where('slug', $slug)->find();

        return $article ? $article->toArray() : null;
    }

    protected function collectChildChannelIds(int $channelId, array $channelMap): array
    {
        $ids = [$channelId];

        foreach ($channelMap as $channel) {
            if ((int) ($channel['parent_id'] ?? 0) !== $channelId) {
                continue;
            }

            $ids = array_merge($ids, $this->collectChildChannelIds((int) $channel['id'], $channelMap));
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }

    protected function findChildChannels(int $channelId, array $channelMap): array
    {
        $items = [];

        foreach ($channelMap as $channel) {
            if ((int) ($channel['parent_id'] ?? 0) !== $channelId) {
                continue;
            }

            $items[] = $channel;
        }

        return $items;
    }

    protected function appendChannelArticleCounts(array $channels, int $siteId, array $channelMap): array
    {
        foreach ($channels as &$channel) {
            $channelId = (int) ($channel['id'] ?? 0);
            if ($channelId <= 0) {
                $channel['article_count'] = 0;
                continue;
            }

            $channelIds = $this->collectChildChannelIds($channelId, $channelMap);
            $channel['article_count'] = (int) $this->buildPublishedArticleQuery($siteId)
                ->whereIn('channel_id', $channelIds)
                ->count();
        }
        unset($channel);

        return $channels;
    }

    protected function findPeerChannels(array $channel, array $channelMap): array
    {
        $items = [];
        $parentId = (int) ($channel['parent_id'] ?? 0);

        foreach ($channelMap as $item) {
            if ((int) ($item['parent_id'] ?? 0) !== $parentId) {
                continue;
            }

            $items[] = $item;
        }

        return $items;
    }

    protected function buildChannelBreadcrumb(array $channel, array $channelMap): array
    {
        $items = [
            ['title' => '首页', 'url' => '/'],
        ];

        $stack = [];
        $current = $channel;

        while ($current) {
            array_unshift($stack, [
                'title' => (string) ($current['name'] ?? ''),
                'url' => (string) ($current['url'] ?? ''),
            ]);

            $parentId = (int) ($current['parent_id'] ?? 0);
            $current = $parentId > 0 ? ($channelMap[$parentId] ?? null) : null;
        }

        return array_merge($items, $stack);
    }

    protected function buildArticleBreadcrumb(?array $channel, array $article, array $channelMap): array
    {
        $items = $channel ? $this->buildChannelBreadcrumb($channel, $channelMap) : [
            ['title' => '首页', 'url' => '/'],
        ];

        $items[] = [
            'title' => (string) ($article['title'] ?? '文章详情'),
            'url' => '',
        ];

        return $items;
    }

    protected function assignNewsSeo(string $title, string $keywords, string $description): void
    {
        $title = trim($title);
        $keywords = trim($keywords);
        $description = trim($description);

        if ($title !== '') {
            $this->assign('siteTitle', $title);
        }

        if ($keywords !== '') {
            $this->assign('siteKeywords', $keywords);
        }

        if ($description !== '') {
            $this->assign('siteDescription', $description);
        }
    }

    protected function renderNewsTemplatePage(int $pageType, ?string $pageCode, string $fallbackTemplate): string
    {
        $template = $this->resolveNewsTemplate();
        $page = $this->resolveTemplatePage($pageType, $pageCode);
        $engine = View::engine();
        $oldViewPath = (string) $engine->getConfig('view_path');
        $oldTaglibPreLoad = (string) $engine->getConfig('taglib_pre_load');

        $engine->config([
            'taglib_pre_load' => $this->mergeNewsTagLibPreLoad($oldTaglibPreLoad),
        ]);

        try {
            if (!$template || !$page) {
                return View::fetch($this->resolveNewsViewFile($fallbackTemplate));
            }

            $themeDir = trim((string) ($template['theme_dir'] ?? ''));
            $filePath = trim((string) ($page['file_path'] ?? ''));
            $themeRoot = $this->getNewsThemeRoot($themeDir);

            if ($themeDir === '' || $filePath === '' || !is_dir($themeRoot) || !is_file($themeRoot . DIRECTORY_SEPARATOR . $filePath)) {
                return View::fetch($this->resolveNewsViewFile($fallbackTemplate));
            }

            $this->assign([
                'newsTemplate' => $template,
                'newsTemplatePage' => $page,
                'newsThemeDir' => $themeDir,
            ]);

            $engine->config(['view_path' => $themeRoot . DIRECTORY_SEPARATOR]);

            return View::fetch($filePath);
        } finally {
            $engine->config([
                'view_path' => $oldViewPath,
                'taglib_pre_load' => $oldTaglibPreLoad,
            ]);
        }
    }

    protected function resolveNewsViewFile(string $template): string
    {
        $template = trim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $template), DIRECTORY_SEPARATOR);

        return $this->app->getBasePath()
            . 'news'
            . DIRECTORY_SEPARATOR
            . 'view'
            . DIRECTORY_SEPARATOR
            . $template
            . '.html';
    }

    protected function getNewsThemeRoot(string $themeDir): string
    {
        $themeDir = trim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $themeDir), DIRECTORY_SEPARATOR);

        return $this->app->getRootPath()
            . 'app'
            . DIRECTORY_SEPARATOR
            . 'news'
            . DIRECTORY_SEPARATOR
            . 'template'
            . DIRECTORY_SEPARATOR
            . $themeDir;
    }

    protected function buildChannelPageUrl(array $channel, int $page, string $keyword = ''): string
    {
        $path = $this->normalizeChannelPath((string) ($channel['path'] ?? ''));
        $params = [];
        if ($path === '' && trim((string) ($channel['slug'] ?? '')) !== '') {
            $params['slug'] = (string) $channel['slug'];
        } elseif ($path === '') {
            $params['id'] = (int) ($channel['id'] ?? 0);
        }

        if ($page > 1) {
            $params['page'] = $page;
        }

        if ($keyword !== '') {
            $params['keyword'] = $keyword;
        }

        if ($path !== '') {
            return $path . (empty($params) ? '' : '?' . http_build_query($params));
        }

        return '/news/index/channel' . (empty($params) ? '' : '?' . http_build_query($params));
    }

    protected function normalizeChannelPath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        $path = preg_replace('/\.html$/i', '', $path) ?? $path;

        return '/' . trim($path, '/');
    }

    protected function formatDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '-';
        }

        $timestamp = strtotime($value);

        return $timestamp ? date('Y-m-d', $timestamp) : $value;
    }

    protected function formatDateTime(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '-';
        }

        $timestamp = strtotime($value);

        return $timestamp ? date('Y-m-d H:i', $timestamp) : $value;
    }

    protected function mergeNewsTagLibPreLoad(string $current): string
    {
        $class = \app\news\taglib\News::class;
        $items = array_values(array_filter(array_map('trim', explode(',', $current))));
        if (!in_array($class, $items, true)) {
            $items[] = $class;
        }

        return implode(',', $items);
    }
}
