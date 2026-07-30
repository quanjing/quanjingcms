<?php

namespace app\news\model;

use think\db\Query;
use think\Model;

class NewsChannel extends Model
{
    public const TYPE_LIST = 1;
    public const TYPE_PAGE = 2;
    public const TYPE_LINK = 3;

    protected $table = 'quanjing_news_channel';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'site_id' => 'integer',
        'parent_id' => 'integer',
        'type' => 'integer',
        'status' => 'integer',
        'is_show' => 'integer',
        'sort' => 'integer',
        'deleted' => 'integer',
    ];

    protected $disuse = ['deleted'];

    public function scopeNotDeleted(Query $query): void
    {
        $query->where('deleted', 0);
    }

    public function searchKeywordAttr(Query $query, string $value): void
    {
        $value = trim($value);
        if ($value === '') {
            return;
        }

        $query->where(function (Query $subQuery) use ($value) {
            $subQuery->whereLike('name', '%' . $value . '%')
                ->whereLike('code', '%' . $value . '%', 'OR')
                ->whereLike('slug', '%' . $value . '%', 'OR')
                ->whereLike('path', '%' . $value . '%', 'OR')
                ->whereLike('summary', '%' . $value . '%', 'OR')
                ->whereLike('remark', '%' . $value . '%', 'OR');
        });
    }

    public function searchTypeAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['1', '2', '3'], true)) {
            return;
        }

        $query->where('type', (int) $value);
    }

    public function searchStatusAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['0', '1'], true)) {
            return;
        }

        $query->where('status', (int) $value);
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
