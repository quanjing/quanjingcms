<?php

namespace app\news\model;

use think\db\Query;
use think\Model;
use think\model\relation\BelongsTo;

class NewsArticle extends Model
{
    public const STATUS_DRAFT = 0;
    public const STATUS_PENDING = 1;
    public const STATUS_PUBLISHED = 2;
    public const STATUS_OFFLINE = 3;

    protected $table = 'quanjing_news_article';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'site_id' => 'integer',
        'channel_id' => 'integer',
        'user_id' => 'integer',
        'template_id' => 'integer',
        'content_type' => 'integer',
        'sort' => 'integer',
        'status' => 'integer',
        'is_top' => 'integer',
        'is_recommend' => 'integer',
        'allow_comment' => 'integer',
        'comment_count' => 'integer',
        'view_count' => 'integer',
        'like_count' => 'integer',
        'deleted' => 'integer',
    ];

    protected $disuse = ['deleted'];

    public function scopeNotDeleted(Query $query): void
    {
        $query->where('deleted', 0);
    }

    public function channel(): BelongsTo
    {
        return $this->belongsTo(NewsChannel::class, 'channel_id', 'id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(NewsTemplate::class, 'template_id', 'id');
    }

    public function searchKeywordAttr(Query $query, string $value): void
    {
        $value = trim($value);
        if ($value === '') {
            return;
        }

        $query->where(function (Query $subQuery) use ($value) {
            $subQuery->whereLike('title', '%' . $value . '%')
                ->whereLike('sub_title', '%' . $value . '%', 'OR')
                ->whereLike('slug', '%' . $value . '%', 'OR')
                ->whereLike('summary', '%' . $value . '%', 'OR')
                ->whereLike('source', '%' . $value . '%', 'OR')
                ->whereLike('author', '%' . $value . '%', 'OR')
                ->whereLike('remark', '%' . $value . '%', 'OR');
        });
    }

    public function searchStatusAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['0', '1', '2', '3'], true)) {
            return;
        }

        $query->where('status', (int) $value);
    }

    public function searchChannelIdAttr(Query $query, string|int $value): void
    {
        $value = (int) $value;
        if ($value <= 0) {
            return;
        }

        $query->where('channel_id', $value);
    }

    public function searchSiteIdAttr(Query $query, string|int $value): void
    {
        $value = (int) $value;
        if ($value <= 0) {
            return;
        }

        $query->where('site_id', $value);
    }
}
