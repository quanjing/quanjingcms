<?php

namespace app\news\support;

use app\news\model\NewsArticle;
use app\news\model\NewsChannel;
use app\news\model\NewsComment;
use app\news\model\NewsSite;
use think\db\Query;

class TemplateTag
{
    protected static array $siteCache = [];

    protected static array $channelMapCache = [];

    protected static array $queryCache = [];

    public static function site(array $options = []): string
    {
        $site = self::decorateSite(self::resolveSite($options));
        $field = trim((string) ($options['field'] ?? 'site_name'));
        if ($field === '') {
            $field = 'site_name';
        }

        $value = $site[$field] ?? ($options['default'] ?? '');

        return is_scalar($value) || $value === null ? trim((string) $value) : (string) ($options['default'] ?? '');
    }

    public static function sites(array $options = []): array
    {
        $cacheKey = self::buildQueryCacheKey(__FUNCTION__, $options);
        if (array_key_exists($cacheKey, self::$queryCache)) {
            return self::$queryCache[$cacheKey];
        }

        $currentSiteId = (int) (self::resolveSite($options)['id'] ?? 0);
        $query = self::buildSiteQuery($options);

        self::applyOrder($query, (string) ($options['order'] ?? ''), ['sort', 'id'], 'sort asc,id asc');
        self::applyPageLimit($query, $options);

        $rows = $query->select()->toArray();
        foreach ($rows as &$row) {
            $row = self::decorateSite($row);
            $row['is_current'] = (int) ($row['id'] ?? 0) === $currentSiteId;
        }
        unset($row);

        self::$queryCache[$cacheKey] = $rows;

        return $rows;
    }

    public static function current(array $options = []): mixed
    {
        $type = strtolower(trim((string) ($options['type'] ?? 'site')));
        $site = self::decorateSite(self::resolveSite($options));
        $siteId = (int) ($site['id'] ?? 0);

        $data = match ($type) {
            'channel' => self::resolveContextChannel($options, $siteId) ?: [],
            'article' => self::decorateCurrentArticle(self::resolveCurrentArticle($options, $siteId), $siteId),
            default => $site,
        };

        $field = trim((string) ($options['field'] ?? ''));
        if ($field === '') {
            return $data;
        }

        $value = is_array($data) ? ($data[$field] ?? ($options['default'] ?? '')) : ($options['default'] ?? '');

        return is_scalar($value) || $value === null ? $value : ($options['default'] ?? '');
    }

    public static function count(array $options = []): int
    {
        $cacheKey = self::buildQueryCacheKey(__FUNCTION__, $options);
        if (array_key_exists($cacheKey, self::$queryCache)) {
            return (int) self::$queryCache[$cacheKey];
        }

        $type = strtolower(trim((string) ($options['type'] ?? 'article')));
        $site = self::resolveSite($options);
        $siteId = (int) ($site['id'] ?? 0);
        $currentChannel = self::resolveContextChannel($options, $siteId);
        $currentArticle = self::resolveCurrentArticle($options, $siteId);

        $count = match ($type) {
            'site' => (int) self::buildSiteQuery($options)->count(),
            'channel' => (int) self::buildChannelQuery($options, $siteId, $currentChannel)->count(),
            'comment' => (int) self::buildCommentQuery($options, $siteId, $currentArticle)->count(),
            default => (int) self::buildArticleQuery($options, $siteId, $currentChannel, $currentArticle)->count(),
        };

        self::$queryCache[$cacheKey] = $count;

        return $count;
    }

    public static function pick(array $options = []): mixed
    {
        $type = strtolower(trim((string) ($options['type'] ?? 'article')));
        $queryOptions = $options;
        unset($queryOptions['type'], $queryOptions['field'], $queryOptions['default'], $queryOptions['name']);

        if (!isset($queryOptions['limit']) && !isset($queryOptions['page_size'])) {
            $queryOptions['limit'] = 1;
        }

        $item = match ($type) {
            'site' => self::sites($queryOptions)[0] ?? self::decorateSite(self::resolveSite($queryOptions)),
            'channel' => self::channels($queryOptions)[0] ?? [],
            'comment' => self::comments($queryOptions)[0] ?? [],
            default => self::articles($queryOptions)[0] ?? [],
        };

        $field = trim((string) ($options['field'] ?? ''));
        if ($field === '') {
            return $item;
        }

        $value = is_array($item) ? ($item[$field] ?? ($options['default'] ?? '')) : ($options['default'] ?? '');

        return is_scalar($value) || $value === null ? $value : ($options['default'] ?? '');
    }

    public static function channels(array $options = []): array
    {
        $cacheKey = self::buildQueryCacheKey(__FUNCTION__, $options);
        if (array_key_exists($cacheKey, self::$queryCache)) {
            return self::$queryCache[$cacheKey];
        }

        $site = self::resolveSite($options);
        $siteId = (int) ($site['id'] ?? 0);
        $currentChannel = self::resolveContextChannel($options, $siteId);
        $query = self::buildChannelQuery($options, $siteId, $currentChannel);

        self::applyOrder($query, (string) ($options['order'] ?? ''), ['sort', 'id'], 'sort asc,id asc');
        self::applyPageLimit($query, $options);

        $rows = $query->select()->toArray();
        $channelMap = self::loadChannelMap($siteId);

        foreach ($rows as &$row) {
            $row = self::decorateChannel($row, $currentChannel, $channelMap);
        }
        unset($row);

        self::$queryCache[$cacheKey] = $rows;

        return $rows;
    }

    public static function articles(array $options = []): array
    {
        $cacheKey = self::buildQueryCacheKey(__FUNCTION__, $options);
        if (array_key_exists($cacheKey, self::$queryCache)) {
            return self::$queryCache[$cacheKey];
        }

        $site = self::resolveSite($options);
        $siteId = (int) ($site['id'] ?? 0);
        $currentArticle = self::resolveCurrentArticle($options, $siteId);
        $currentChannel = self::resolveContextChannel($options, $siteId);
        $query = self::buildArticleQuery($options, $siteId, $currentChannel, $currentArticle);

        self::applyOrder(
            $query,
            (string) ($options['order'] ?? ''),
            ['is_top', 'publish_time', 'id', 'sort', 'view_count', 'comment_count', 'like_count'],
            'is_top desc,publish_time desc,id desc'
        );
        self::applyPageLimit($query, $options);

        $rows = $query->select()->toArray();
        $channelMap = self::loadChannelMap($siteId);

        foreach ($rows as &$row) {
            $row = self::decorateArticle($row, $channelMap, $currentArticle);
        }
        unset($row);

        self::$queryCache[$cacheKey] = $rows;

        return $rows;
    }

    public static function comments(array $options = []): array
    {
        $cacheKey = self::buildQueryCacheKey(__FUNCTION__, $options);
        if (array_key_exists($cacheKey, self::$queryCache)) {
            return self::$queryCache[$cacheKey];
        }

        $site = self::resolveSite($options);
        $siteId = (int) ($site['id'] ?? 0);
        $currentArticle = self::resolveCurrentArticle($options, $siteId);
        $query = self::buildCommentQuery($options, $siteId, $currentArticle)
            ->with(['article', 'member', 'replyMember']);

        self::applyOrder($query, (string) ($options['order'] ?? ''), ['id', 'create_time', 'like_count'], 'id desc');
        self::applyPageLimit($query, $options);

        $rows = $query->select()->toArray();
        foreach ($rows as &$row) {
            $row = self::decorateComment($row);
        }
        unset($row);

        self::$queryCache[$cacheKey] = $rows;

        return $rows;
    }

    public static function position(array $options = []): array
    {
        $cacheKey = self::buildQueryCacheKey(__FUNCTION__, $options);
        if (array_key_exists($cacheKey, self::$queryCache)) {
            return self::$queryCache[$cacheKey];
        }

        $defaultHomeTitle = html_entity_decode('&#39318;&#39029;', ENT_QUOTES, 'UTF-8');
        $defaultArticleTitle = html_entity_decode('&#25991;&#31456;&#35814;&#24773;', ENT_QUOTES, 'UTF-8');
        $homeTitle = trim((string) ($options['home_title'] ?? $defaultHomeTitle));
        $homeUrl = trim((string) ($options['home_url'] ?? '/'));
        $site = self::resolveSite($options);
        $siteId = (int) ($site['id'] ?? 0);
        $channelMap = self::loadChannelMap($siteId);
        $article = self::resolveCurrentArticle($options, $siteId);
        $channel = self::resolveCurrentChannel($options, $channelMap);

        if (!$channel && $article) {
            $channel = $channelMap[(int) ($article['channel_id'] ?? 0)] ?? null;
        }

        $items = [
            [
                'title' => $homeTitle !== '' ? $homeTitle : $defaultHomeTitle,
                'url' => $homeUrl !== '' ? $homeUrl : self::buildDefaultHomeUrl(),
            ],
        ];

        if ($channel) {
            $trail = [];
            $current = $channel;

            while ($current) {
                $trail[] = $current;
                $parentId = (int) ($current['parent_id'] ?? 0);
                $current = $parentId > 0 ? ($channelMap[$parentId] ?? null) : null;
            }

            $trail = array_reverse($trail);
            $lastIndex = count($trail) - 1;

            foreach ($trail as $index => $item) {
                $items[] = [
                    'title' => (string) ($item['name'] ?? ''),
                    'url' => $index === $lastIndex && !$article ? '' : (string) ($item['url'] ?? ''),
                ];
            }
        }

        if ($article) {
            $items[] = [
                'title' => (string) ($article['title'] ?? $defaultArticleTitle),
                'url' => '',
            ];
        }

        self::$queryCache[$cacheKey] = $items;

        return $items;
    }

    public static function adjacent(array $options = []): mixed
    {
        $cacheKey = self::buildQueryCacheKey(__FUNCTION__, $options);
        if (array_key_exists($cacheKey, self::$queryCache)) {
            return self::$queryCache[$cacheKey];
        }

        $site = self::resolveSite($options);
        $siteId = (int) ($site['id'] ?? 0);
        $currentArticle = self::resolveCurrentArticle($options, $siteId);
        if (!$currentArticle) {
            $result = self::extractValue([], $options);
            self::$queryCache[$cacheKey] = $result;
            return $result;
        }

        $query = NewsArticle::notDeleted()->where('status', NewsArticle::STATUS_PUBLISHED);
        if ($siteId > 0) {
            self::applySiteScope($query, $siteId);
        }

        $channelId = (int) ($options['channel_id'] ?? 0);
        $sameChannel = self::parseBoolOption($options['same_channel'] ?? 1);
        if ($channelId > 0) {
            $query->where('channel_id', $channelId);
        } elseif ($sameChannel !== 0) {
            $query->where('channel_id', (int) ($currentArticle['channel_id'] ?? 0));
        }

        $publishTime = (string) ($currentArticle['publish_time'] ?? '');
        $currentId = (int) ($currentArticle['id'] ?? 0);
        $type = strtolower(trim((string) ($options['type'] ?? 'prev')));

        if ($type === 'next') {
            $query->where(function (Query $subQuery) use ($publishTime, $currentId) {
                $subQuery->where('publish_time', '>', $publishTime)
                    ->whereOr(function (Query $orQuery) use ($publishTime, $currentId) {
                        $orQuery->where('publish_time', $publishTime)->where('id', '>', $currentId);
                    });
            });
            $query->order('publish_time', 'asc')->order('id', 'asc');
        } else {
            $query->where(function (Query $subQuery) use ($publishTime, $currentId) {
                $subQuery->where('publish_time', '<', $publishTime)
                    ->whereOr(function (Query $orQuery) use ($publishTime, $currentId) {
                        $orQuery->where('publish_time', $publishTime)->where('id', '<', $currentId);
                    });
            });
            $query->order('publish_time', 'desc')->order('id', 'desc');
        }

        $article = $query->find();
        $data = $article ? self::decorateCurrentArticle($article->toArray(), $siteId) : [];

        
        self::$queryCache[$cacheKey] = $data;

        return self::extractValue($data, $options);
    }

    
public static function pager(array $options = []): array
    {
        $type = strtolower(trim((string) ($options['type'] ?? 'article')));
        $pageSize = max(1, (int) ($options['page_size'] ?? $options['limit'] ?? 10));
        $currentPage = max(1, (int) ($options['page'] ?? input('page/d', 1)));
        $window = max(1, (int) ($options['window'] ?? 2));

        $site = self::resolveSite($options);
        $siteId = (int) ($site['id'] ?? 0);
        $currentChannel = self::resolveContextChannel($options, $siteId);
        $currentArticle = self::resolveCurrentArticle($options, $siteId);

        if ($type === 'article') {
            $query = self::buildArticleQuery($options, $siteId, $currentChannel, $currentArticle);
        } elseif ($type === 'channel') {
            $query = self::buildChannelQuery($options, $siteId, $currentChannel);
        } elseif ($type === 'comment') {
            $query = self::buildCommentQuery($options, $siteId, $currentArticle);
        } else {
            $query = self::buildSiteQuery($options);
        }

        
        $order = trim((string) ($options['order'] ?? ''));
        if ($order !== '') {
            $allowed = match ($type) {
                'channel' => ['sort', 'id'],
                'comment' => ['create_time', 'id'],
                'site' => ['sort', 'id'],
                default => ['is_top', 'publish_time', 'id', 'sort', 'view_count', 'comment_count', 'like_count'],
            };
            self::applyOrder($query, $order, $allowed, '');
        }

        $total = (int) $query->count();
        $totalPages = $total > 0 ? (int) ceil($total / $pageSize) : 0;
        if ($totalPages > 0) {
            $currentPage = min($currentPage, $totalPages);
        }

        $pages = [];
        if ($totalPages > 0) {
            $start = max(1, $currentPage - $window);
            $end = min($totalPages, $currentPage + $window);

            for ($page = $start; $page <= $end; $page++) {
                $pages[] = [
                    'page' => $page,
                    'label' => (string) $page,
                    'url' => self::buildPageUrl($options, $page),
                    'is_current' => $page === $currentPage,
                ];
            }
        }

        return [
            'total' => $total,
            'page_size' => $pageSize,
            'current_page' => $currentPage,
            'total_pages' => $totalPages,
            'has_prev' => $currentPage > 1,
            'has_next' => $totalPages > 0 && $currentPage < $totalPages,
            'prev_page' => $currentPage > 1 ? $currentPage - 1 : 0,
            'next_page' => $totalPages > 0 && $currentPage < $totalPages ? $currentPage + 1 : 0,
            'prev_url' => $currentPage > 1 ? self::buildPageUrl($options, $currentPage - 1) : '',
            'next_url' => $totalPages > 0 && $currentPage < $totalPages ? self::buildPageUrl($options, $currentPage + 1) : '',
            'first_url' => $totalPages > 0 ? self::buildPageUrl($options, 1) : '',
            'last_url' => $totalPages > 0 ? self::buildPageUrl($options, $totalPages) : '',
            'pages' => $pages,
        ];
    }

public static function hot(array $options = []): array
    {
        $cacheKey = self::buildQueryCacheKey(__FUNCTION__, $options);
        if (array_key_exists($cacheKey, self::$queryCache)) {
            return self::$queryCache[$cacheKey];
        }

        $type = strtolower(trim((string) ($options['type'] ?? 'article')));
        $site = self::resolveSite($options);
        $siteId = (int) ($site['id'] ?? 0);
        $limit = max(1, (int) ($options['limit'] ?? $options['page_size'] ?? 10));
        $days = max(0, (int) ($options['days'] ?? 0));
        $currentChannel = self::resolveContextChannel($options, $siteId);
        $currentArticle = self::resolveCurrentArticle($options, $siteId);

        if ($type === 'article') {
            $query = self::buildArticleQuery($options, $siteId, $currentChannel, $currentArticle);
            $order = (string) ($options['order'] ?? 'view_count desc,comment_count desc,publish_time desc');
            self::applyOrder($query, $order, ['view_count', 'comment_count', 'like_count', 'publish_time', 'is_top', 'id'], 'view_count desc,comment_count desc,publish_time desc');

            if ($days > 0) {
                $query->whereTime('publish_time', '>=', '-' . $days . ' days');
            }

            self::applyPageLimit($query, array_merge($options, ['limit' => $limit]));
            $rows = $query->select()->toArray();
            $channelMap = self::loadChannelMap($siteId);
            foreach ($rows as &$row) {
                $row = self::decorateArticle($row, $channelMap, $currentArticle);
            }
            unset($row);
        } else {
            return [];
        }

        self::$queryCache[$cacheKey] = $rows;

        return $rows;
    }protected static function extractValue(array $data, array $options): mixed
    {
        $field = trim((string) ($options['field'] ?? ''));
        if ($field === '') {
            return $data;
        }

        $value = $data[$field] ?? ($options['default'] ?? '');

        return is_scalar($value) || $value === null ? $value : ($options['default'] ?? '');
    }

    protected static function buildQueryCacheKey(string $method, array $options): string
    {
        $request = request();
        $query = $request->get();
        $relevant = array_intersect_key($query, array_flip(['page', 'keyword', 'id', 'slug']));

        return $method . ':' . md5(json_encode([
            'host' => strtolower((string) $request->host()),
            'path' => (string) $request->pathinfo(),
            'query' => $relevant,
            'options' => $options,
        ], JSON_UNESCAPED_UNICODE));
    }

    protected static function resolveContextChannel(array $options, int $siteId): ?array
    {
        $channelMap = self::loadChannelMap($siteId);

        return self::resolveCurrentChannel($options, $channelMap)
            ?: ($channelMap[(int) (self::resolveCurrentArticle($options, $siteId)['channel_id'] ?? 0)] ?? null);
    }

    protected static function buildSiteQuery(array $options): Query
    {
        $query = NewsSite::notDeleted();

        $siteId = (int) ($options['site_id'] ?? 0);
        if ($siteId > 0) {
            $query->where('id', $siteId);
        }

        $status = self::parseIntegerOption($options['status'] ?? null, [0, 1]);
        if ($status !== null) {
            $query->where('status', $status);
        }

        $keyword = trim((string) ($options['keyword'] ?? ''));
        if ($keyword !== '') {
            $query->where(function (Query $subQuery) use ($keyword) {
                $subQuery->whereLike('site_name', '%' . $keyword . '%')
                    ->whereLike('site_code', '%' . $keyword . '%', 'OR')
                    ->whereLike('domain', '%' . $keyword . '%', 'OR')
                    ->whereLike('remark', '%' . $keyword . '%', 'OR');
            });
        }

        return $query;
    }

    protected static function buildChannelQuery(array $options, int $siteId, ?array $currentChannel): Query
    {
        $scope = strtolower(trim((string) ($options['scope'] ?? '')));
        $query = NewsChannel::notDeleted()
            ->where('status', 0)
            ->where('is_show', 1);

        if ($siteId > 0) {
            self::applySiteScope($query, $siteId);
        }

        $type = self::parseIntegerOption($options['type'] ?? null, [
            NewsChannel::TYPE_LIST,
            NewsChannel::TYPE_PAGE,
            NewsChannel::TYPE_LINK,
        ]);
        if ($type !== null) {
            $query->where('type', $type);
        }

        if (array_key_exists('parent_id', $options)) {
            $query->where('parent_id', (int) $options['parent_id']);
        } elseif ($scope === 'children') {
            $query->where('parent_id', (int) ($currentChannel['id'] ?? 0));
        } elseif ($scope === 'peers') {
            $query->where('parent_id', (int) ($currentChannel['parent_id'] ?? 0));
        }

        $channelIds = self::parseIds($options['channel_id'] ?? null);
        if (!empty($channelIds)) {
            if (count($channelIds) === 1) {
                $query->where('id', $channelIds[0]);
            } else {
                $query->whereIn('id', $channelIds);
            }
        }

        $slug = trim((string) ($options['slug'] ?? ''));
        if ($slug !== '') {
            $query->where('slug', trim($slug, '/'));
        }

        $path = self::normalizeChannelPath((string) ($options['path'] ?? ''));
        if ($path !== '') {
            $query->where('path', $path);
        }

        return $query;
    }

    protected static function buildArticleQuery(array $options, int $siteId, ?array $currentChannel, ?array $currentArticle): Query
    {
        $query = NewsArticle::notDeleted()
            ->where('status', NewsArticle::STATUS_PUBLISHED);

        if ($siteId > 0) {
            self::applySiteScope($query, $siteId);
        }

        $scope = strtolower(trim((string) ($options['scope'] ?? '')));
        if ($scope === '' && $currentChannel && strtolower((string) request()->action()) === 'channel') {
            $scope = 'children';
        }

        $channelIds = self::parseIds($options['channel_id'] ?? null);
        if (empty($channelIds)) {
            $channelIds = self::resolveChannelIdsByAlias($options, $siteId);
        }
        if (self::parseBoolOption($options['related'] ?? null) === 1) {
            if ($currentArticle) {
                if (empty($channelIds)) {
                    $channelIds = [(int) ($currentArticle['channel_id'] ?? 0)];
                }
                $query->where('id', '<>', (int) ($currentArticle['id'] ?? 0));
            } elseif ($currentChannel && empty($channelIds)) {
                $channelIds = [(int) ($currentChannel['id'] ?? 0)];
            }
        }

        if (empty($channelIds) && $currentChannel) {
            if (in_array($scope, ['current', 'self'], true)) {
                $channelIds = [(int) ($currentChannel['id'] ?? 0)];
            } elseif (in_array($scope, ['children', 'tree'], true)) {
                $channelIds = self::collectChildChannelIds((int) ($currentChannel['id'] ?? 0), self::loadChannelMap($siteId));
            }
        } elseif (!empty($channelIds) && in_array($scope, ['children', 'tree'], true)) {
            $channelIds = self::expandChannelIds($channelIds, $siteId);
        }

        if (!empty($channelIds)) {
            if (count($channelIds) === 1) {
                $query->where('channel_id', $channelIds[0]);
            } else {
                $query->whereIn('channel_id', $channelIds);
            }
        }

        $keyword = trim((string) ($options['keyword'] ?? ''));
        if ($keyword === '' && strtolower((string) request()->action()) === 'channel') {
            $keyword = trim((string) input('keyword/s', ''));
        }
        if ($keyword !== '') {
            $query->where(function (Query $subQuery) use ($keyword) {
                $subQuery->whereLike('title', '%' . $keyword . '%')
                    ->whereLike('sub_title', '%' . $keyword . '%', 'OR')
                    ->whereLike('slug', '%' . $keyword . '%', 'OR')
                    ->whereLike('summary', '%' . $keyword . '%', 'OR')
                    ->whereLike('source', '%' . $keyword . '%', 'OR')
                    ->whereLike('author', '%' . $keyword . '%', 'OR');
            });
        }

        $recommend = self::parseBoolOption($options['recommend'] ?? null);
        if ($recommend !== null) {
            $query->where('is_recommend', $recommend);
        }

        $top = self::parseBoolOption($options['top'] ?? null);
        if ($top !== null) {
            $query->where('is_top', $top);
        }

        return $query;
    }

    protected static function buildCommentQuery(array $options, int $siteId, ?array $currentArticle): Query
    {
        $query = NewsComment::notDeleted();

        if ($siteId > 0) {
            self::applySiteScope($query, $siteId);
        }

        $articleId = (int) ($options['article_id'] ?? 0);
        if ($articleId <= 0 && $currentArticle) {
            $articleId = (int) ($currentArticle['id'] ?? 0);
        }
        if ($articleId > 0) {
            $query->where('article_id', $articleId);
        }

        if (array_key_exists('root_id', $options)) {
            $query->where('root_id', (int) $options['root_id']);
        }

        if (array_key_exists('parent_id', $options)) {
            $query->where('parent_id', (int) $options['parent_id']);
        }

        $status = self::parseIntegerOption($options['status'] ?? null, [
            NewsComment::STATUS_PENDING,
            NewsComment::STATUS_APPROVED,
            NewsComment::STATUS_REJECTED,
            NewsComment::STATUS_HIDDEN,
        ]);
        if ($status === null) {
            $status = NewsComment::STATUS_APPROVED;
        }
        $query->where('status', $status);

        return $query;
    }

    protected static function applyOrder(Query $query, string $order, array $allowedFields, string $defaultOrder): void
    {
        $order = trim($order);
        if ($order === '') {
            $order = $defaultOrder;
        }

        $items = array_filter(array_map('trim', explode(',', $order)));
        if (empty($items)) {
            $items = array_filter(array_map('trim', explode(',', $defaultOrder)));
        }

        foreach ($items as $item) {
            $segments = preg_split('/\s+/', $item) ?: [];
            $field = trim((string) ($segments[0] ?? ''));
            if ($field === '' || !in_array($field, $allowedFields, true)) {
                continue;
            }

            $direction = strtolower(trim((string) ($segments[1] ?? 'asc')));
            $direction = $direction === 'desc' ? 'desc' : 'asc';
            $query->order($field, $direction);
        }
    }

    protected static function applyPageLimit(Query $query, array $options): void
    {
        $pageSize = max(0, (int) ($options['page_size'] ?? 0));
        if ($pageSize > 0) {
            $page = max(1, (int) ($options['page'] ?? input('page/d', 1)));
            $query->page($page, $pageSize);

            return;
        }

        $limit = max(0, (int) ($options['limit'] ?? 0));
        if ($limit > 0) {
            $query->limit($limit);
        }
    }

    protected static function parseIds(mixed $value): array
    {
        if (is_array($value)) {
            $ids = $value;
        } else {
            $text = trim((string) $value);
            if ($text === '') {
                return [];
            }

            $ids = explode(',', $text);
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($id) => $id > 0)));
        sort($ids);

        return $ids;
    }

    protected static function parseIntegerOption(mixed $value, ?array $allowed = null): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_numeric((string) $value)) {
            return null;
        }

        $number = (int) $value;
        if ($allowed !== null && !in_array($number, $allowed, true)) {
            return null;
        }

        return $number;
    }

    protected static function parseBoolOption(mixed $value): ?int
    {
        if ($value === null) {
            return null;
        }

        $text = strtolower(trim((string) $value));
        if ($text === '') {
            return null;
        }

        if (in_array($text, ['1', 'true', 'yes', 'on'], true)) {
            return 1;
        }

        if (in_array($text, ['0', 'false', 'no', 'off'], true)) {
            return 0;
        }

        return null;
    }

    protected static function formatDate(string $value, string $format = 'Y-m-d'): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }

        $timestamp = strtotime($value);

        return $timestamp ? date('Y-m-d', $timestamp) : $value;
    }

    protected static function resolveSite(array $options): array
    {
        $siteId = (int) ($options['site_id'] ?? 0);
        if ($siteId > 0) {
            if (!array_key_exists($siteId, self::$siteCache)) {
                $site = NewsSite::notDeleted()
                    ->where('id', $siteId)
                    ->find();
                self::$siteCache[$siteId] = $site ? $site->toArray() : [];
            }

            return self::$siteCache[$siteId];
        }

        $host = strtolower((string) request()->host());
        $host = preg_replace('/:\d+$/', '', $host) ?: '';
        $cacheKey = 'host:' . $host;

        if (array_key_exists($cacheKey, self::$siteCache)) {
            return self::$siteCache[$cacheKey];
        }

        $query = NewsSite::notDeleted()
            ->order('sort', 'asc')
            ->order('id', 'asc');

        if ($host !== '') {
            $query->where(function (Query $subQuery) use ($host) {
                $subQuery->where('status', 0)
                    ->where('domain', $host);
            })->whereOr(function (Query $subQuery) {
                $subQuery->where('status', 0);
            });
        } else {
            $query->where('status', 0);
        }

        $site = $query->limit(1)->find();

        if (!$site) {
            $site = NewsSite::notDeleted()
                ->order('sort', 'asc')
                ->order('id', 'asc')
                ->find();
        }

        self::$siteCache[$cacheKey] = $site ? $site->toArray() : [];

        return self::$siteCache[$cacheKey];
    }

    protected static function loadChannelMap(int $siteId): array
    {
        $cacheKey = $siteId > 0 ? $siteId : 0;
        if (array_key_exists($cacheKey, self::$channelMapCache)) {
            return self::$channelMapCache[$cacheKey];
        }

        $query = NewsChannel::notDeleted()
            ->where('status', 0)
            ->where('is_show', 1)
            ->order('sort', 'asc')
            ->order('id', 'asc');

        if ($siteId > 0) {
            self::applySiteScope($query, $siteId);
        }

        $map = [];
        foreach ($query->select()->toArray() as $channel) {
            $map[(int) ($channel['id'] ?? 0)] = self::decorateChannel($channel, null, []);
        }

        foreach ($map as $id => $channel) {
            $map[$id]['children_count'] = self::countChildChannels($id, $map);
            $map[$id]['has_children'] = $map[$id]['children_count'] > 0;
        }

        self::$channelMapCache[$cacheKey] = $map;

        return $map;
    }

    protected static function decorateSite(array $site): array
    {
        if (empty($site)) {
            return [];
        }

        $domain = trim((string) ($site['domain'] ?? ''));
        $site['url'] = self::buildSiteUrl($domain);
        $site['site_logo'] = trim((string) \sys_config('site_logo', ''));
        if ($site['site_logo'] === '') {
            $site['site_logo'] = trim((string) \sys_config('site_icon', '/static/news/system-logo.png'));
        }

        return $site;
    }

    protected static function decorateChannel(array $channel, ?array $currentChannel, array $channelMap = []): array
    {
        $path = self::normalizeChannelPath((string) ($channel['path'] ?? ''));
        $slug = trim((string) ($channel['slug'] ?? ''));
        $id = (int) ($channel['id'] ?? 0);
        $parentId = (int) ($channel['parent_id'] ?? 0);
        $channel['url'] = $path !== ''
            ? $path
            : '/news/index/channel?' . ($slug !== '' ? 'slug=' . urlencode($slug) : 'id=' . $id);
        $channel['summary'] = trim((string) ($channel['summary'] ?? ''));
        $channel['content'] = (string) ($channel['content'] ?? '');
        $channel['seo_title'] = trim((string) ($channel['seo_title'] ?? ''));
        $channel['seo_keywords'] = trim((string) ($channel['seo_keywords'] ?? ''));
        $channel['seo_description'] = trim((string) ($channel['seo_description'] ?? ''));
        $channel['is_current'] = self::isCurrentChannel($id, $currentChannel);
        $channel['is_parent_current'] = self::isParentCurrentChannel($id, $currentChannel, $channelMap);
        $channel['children_count'] = $channel['children_count'] ?? 0;
        $channel['has_children'] = (bool) ($channel['has_children'] ?? false);
        $channel['parent_name'] = $parentId > 0 && isset($channelMap[$parentId]) ? (string) ($channelMap[$parentId]['name'] ?? '') : '';
        $channel['parent_url'] = $parentId > 0 && isset($channelMap[$parentId]) ? (string) ($channelMap[$parentId]['url'] ?? '') : '';
        $channel['type_name'] = match ((int) ($channel['type'] ?? 0)) {
            NewsChannel::TYPE_PAGE => 'page',
            NewsChannel::TYPE_LINK => 'link',
            default => 'list',
        };
        $channel['type_label'] = match ((int) ($channel['type'] ?? 0)) {
            NewsChannel::TYPE_PAGE => '??',
            NewsChannel::TYPE_LINK => '????',
            NewsChannel::TYPE_LIST => '??',
            default => '??',
        };

        return $channel;
    }

    protected static function decorateArticle(array $article, array $channelMap, ?array $currentArticle): array
    {
        $slug = trim((string) ($article['slug'] ?? ''));
        $id = (int) ($article['id'] ?? 0);
        $channelId = (int) ($article['channel_id'] ?? 0);
        $article['url'] = '/news-detail?' . ($slug !== '' ? 'slug=' . urlencode($slug) : 'id=' . $id);
        $article['summary'] = trim((string) ($article['summary'] ?? ''));
        $article['sub_title'] = trim((string) ($article['sub_title'] ?? ''));
        $article['author'] = trim((string) ($article['author'] ?? ''));
        $article['source'] = trim((string) ($article['source'] ?? ''));
        $article['keywords'] = trim((string) ($article['keywords'] ?? ''));
        $article['cover_image'] = trim((string) ($article['cover_image'] ?? ''));
        $article['view_count'] = (int) ($article['view_count'] ?? 0);
        $article['like_count'] = (int) ($article['like_count'] ?? 0);
        $article['comment_count'] = (int) ($article['comment_count'] ?? 0);
        $article['create_time'] = trim((string) ($article['create_time'] ?? ''));
        $article['create_date'] = self::formatDate((string) ($article['create_time'] ?? ''));
        $article['publish_date'] = self::formatDate((string) ($article['publish_time'] ?? ''));
        $article['channel_name'] = $channelMap[$channelId]['name'] ?? '-';
        $article['channel_url'] = $channelMap[$channelId]['url'] ?? '';
        $article['is_current'] = $currentArticle ? ((int) ($currentArticle['id'] ?? 0) === $id) : false;

        return $article;
    }

    protected static function decorateComment(array $comment): array
    {
        $comment['publish_date'] = self::formatDate((string) ($comment['create_time'] ?? ''));
        $comment['article_title'] = (string) ($comment['article']['title'] ?? '');
        $comment['article_url'] = '';
        if (!empty($comment['article'])) {
            $comment['article_url'] = self::decorateCurrentArticle($comment['article'], (int) ($comment['site_id'] ?? 0))['url'] ?? '';
        }

        $comment['member_name'] = (string) ($comment['member']['nickname'] ?? ($comment['nickname'] ?? ''));
        $comment['reply_member_name'] = (string) ($comment['replyMember']['nickname'] ?? '');
        $comment['is_reply'] = (int) ($comment['parent_id'] ?? 0) > 0;
        unset($comment['article'], $comment['member'], $comment['replyMember']);

        return $comment;
    }

    protected static function resolveCurrentChannel(array $options, array $channelMap): ?array
    {
        $channelIds = self::parseIds($options['channel_id'] ?? null);
        if (!empty($channelIds)) {
            return $channelMap[$channelIds[0]] ?? null;
        }

        if (strtolower((string) request()->action()) !== 'channel') {
            return null;
        }

        $id = (int) input('id/d', 0);
        if ($id > 0 && isset($channelMap[$id])) {
            return $channelMap[$id];
        }

        $path = self::normalizeChannelPath((string) input('path/s', ''));
        if ($path !== '') {
            foreach ($channelMap as $channel) {
                if (self::normalizeChannelPath((string) ($channel['path'] ?? '')) === $path) {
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

    protected static function resolveCurrentArticle(array $options, int $siteId): ?array
    {
        $articleId = (int) ($options['article_id'] ?? 0);
        $query = NewsArticle::notDeleted()->where('status', NewsArticle::STATUS_PUBLISHED);

        if ($siteId > 0) {
            self::applySiteScope($query, $siteId);
        }

        if ($articleId > 0) {
            $article = (clone $query)->where('id', $articleId)->find();

            return $article ? $article->toArray() : null;
        }

        if (strtolower((string) request()->action()) !== 'detail') {
            return null;
        }

        $id = (int) input('id/d', 0);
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

    protected static function normalizeChannelPath(string $path): string
    {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        $path = preg_replace('/\.html$/i', '', $path) ?? $path;

        return '/' . trim($path, '/');
    }

    protected static function decorateCurrentArticle(?array $article, int $siteId): array
    {
        if (!$article) {
            return [];
        }

        return self::decorateArticle($article, self::loadChannelMap($siteId), $article);
    }

    
    protected static function buildDefaultHomeUrl(): string
    {
        $url = '/';
        
        try {
            $host = strtolower((string) request()->host());
            $host = preg_replace('/:\d+$/', '', $host) ?: '';
            if ($host !== '') {
                $site = NewsSite::notDeleted()
                    ->where('status', 0)
                    ->where('domain', $host)
                    ->find();
                if (!$site) {
                    $site = NewsSite::notDeleted()
                        ->where('status', 0)
                        ->order('sort', 'asc')
                        ->order('id', 'asc')
                        ->find();
                }
            }
        } catch (\Throwable $e) {
        }

        return $url;
    }

        protected static function buildSiteUrl(string $domain): string
    {
        $domain = trim($domain);
        if ($domain === '') {
            return '/';
        }

        $scheme = request()->isSsl() ? 'https' : 'http';

        return $scheme . '://' . $domain . '/';
    }

    protected static function buildPageUrl(array $options, int $page): string
    {
        $baseUrl = trim((string) ($options['base_url'] ?? ''));
        $basePath = '';
        $baseParams = [];

        if ($baseUrl !== '') {
            $parts = parse_url($baseUrl);
            $basePath = (string) ($parts['path'] ?? '');
            parse_str((string) ($parts['query'] ?? ''), $baseParams);
        }

        if ($basePath === '') {
            $basePath = '/' . ltrim((string) request()->pathinfo(), '/');
        }

        $params = array_merge(request()->get(), $baseParams);
        if ($page <= 1) {
            unset($params['page']);
        } else {
            $params['page'] = $page;
        }

        return $basePath . (empty($params) ? '' : '?' . http_build_query($params));
    }

    protected static function collectChildChannelIds(int $channelId, array $channelMap): array
    {
        $ids = [$channelId];

        foreach ($channelMap as $channel) {
            if ((int) ($channel['parent_id'] ?? 0) !== $channelId) {
                continue;
            }

            $ids = array_merge($ids, self::collectChildChannelIds((int) ($channel['id'] ?? 0), $channelMap));
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }

    protected static function expandChannelIds(array $channelIds, int $siteId): array
    {
        $channelMap = self::loadChannelMap($siteId);
        $ids = [];
        foreach ($channelIds as $channelId) {
            $ids = array_merge($ids, self::collectChildChannelIds((int) $channelId, $channelMap));
        }

        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return $ids;
    }

    protected static function resolveChannelIdsByAlias(array $options, int $siteId): array
    {
        $slug = trim((string) ($options['channel_slug'] ?? ''));
        $path = self::normalizeChannelPath((string) ($options['channel_path'] ?? ''));

        $hasAlias = $slug !== '' || $path !== '';
        if (!$hasAlias) {
            return [];
        }

        $ids = [];
        foreach (self::loadChannelMap($siteId) as $channel) {
            if ($slug !== '' && trim((string) ($channel['slug'] ?? ''), '/') === trim($slug, '/')) {
                $ids[] = (int) ($channel['id'] ?? 0);
                continue;
            }

            if ($path !== '' && self::normalizeChannelPath((string) ($channel['path'] ?? '')) === $path) {
                $ids[] = (int) ($channel['id'] ?? 0);
            }
        }

        $ids = array_values(array_filter(array_unique($ids)));
        sort($ids);

        return empty($ids) ? [0] : $ids;
    }

    protected static function countChildChannels(int $channelId, array $channelMap): int
    {
        $count = 0;
        foreach ($channelMap as $channel) {
            if ((int) ($channel['parent_id'] ?? 0) === $channelId) {
                $count++;
            }
        }

        return $count;
    }

    protected static function isCurrentChannel(int $channelId, ?array $currentChannel): bool
    {
        return $channelId > 0 && $currentChannel && (int) ($currentChannel['id'] ?? 0) === $channelId;
    }

    protected static function isParentCurrentChannel(int $channelId, ?array $currentChannel, array $channelMap): bool
    {
        if ($channelId <= 0 || !$currentChannel) {
            return false;
        }

        $parentId = (int) ($currentChannel['parent_id'] ?? 0);

        while ($parentId > 0) {
            if ($parentId === $channelId) {
                return true;
            }

            $parentId = (int) ($channelMap[$parentId]['parent_id'] ?? 0);
        }

        return false;
    }

    protected static function applySiteScope(Query $query, int $siteId): void
    {
        $query->where(function (Query $subQuery) use ($siteId) {
            $subQuery->where('site_id', $siteId)
                ->whereOr(function (Query $orQuery) {
                    $orQuery->whereNull('site_id')
                        ->whereOr('site_id', 0);
                });
        });
    }
}
