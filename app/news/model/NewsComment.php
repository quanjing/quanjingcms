<?php

namespace app\news\model;

use app\admin\model\SysMember;
use think\db\Query;
use think\Model;
use think\model\relation\BelongsTo;

class NewsComment extends Model
{
    public const STATUS_PENDING = 0;
    public const STATUS_APPROVED = 1;
    public const STATUS_REJECTED = 2;
    public const STATUS_HIDDEN = 3;

    protected $table = 'quanjing_news_comments';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'site_id' => 'integer',
        'article_id' => 'integer',
        'root_id' => 'integer',
        'parent_id' => 'integer',
        'member_id' => 'integer',
        'reply_member_id' => 'integer',
        'status' => 'integer',
        'like_count' => 'integer',
        'deleted' => 'integer',
    ];

    protected $disuse = ['deleted'];

    public function scopeNotDeleted(Query $query): void
    {
        $query->where('deleted', 0);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(NewsArticle::class, 'article_id', 'id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(SysMember::class, 'member_id', 'id');
    }

    public function replyMember(): BelongsTo
    {
        return $this->belongsTo(SysMember::class, 'reply_member_id', 'id');
    }

    public function searchKeywordAttr(Query $query, string $value): void
    {
        $value = trim($value);
        if ($value === '') {
            return;
        }

        $query->where(function (Query $subQuery) use ($value) {
            $subQuery->whereLike('nickname', '%' . $value . '%')
                ->whereLike('content', '%' . $value . '%', 'OR')
                ->whereLike('ip', '%' . $value . '%', 'OR')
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

    public function searchArticleIdAttr(Query $query, string|int $value): void
    {
        $value = (int) $value;
        if ($value <= 0) {
            return;
        }

        $query->where('article_id', $value);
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
