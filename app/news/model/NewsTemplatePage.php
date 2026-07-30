<?php

namespace app\news\model;

use think\db\Query;
use think\Model;
use think\model\relation\BelongsTo;

class NewsTemplatePage extends Model
{
    public const TYPE_INDEX = 1;
    public const TYPE_LIST = 2;
    public const TYPE_DETAIL = 3;
    public const TYPE_PAGE = 4;
    public const TYPE_CUSTOM = 5;

    protected $table = 'quanjing_news_template_pages';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'template_id' => 'integer',
        'page_type' => 'integer',
        'is_default' => 'integer',
        'status' => 'integer',
        'sort' => 'integer',
        'deleted' => 'integer',
    ];

    protected $disuse = ['deleted'];

    public function scopeNotDeleted(Query $query): void
    {
        $query->where('deleted', 0);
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
            $subQuery->whereLike('page_name', '%' . $value . '%')
                ->whereLike('page_code', '%' . $value . '%', 'OR')
                ->whereLike('route_rule', '%' . $value . '%', 'OR')
                ->whereLike('file_path', '%' . $value . '%', 'OR')
                ->whereLike('controller', '%' . $value . '%', 'OR')
                ->whereLike('action', '%' . $value . '%', 'OR')
                ->whereLike('remark', '%' . $value . '%', 'OR');
        });
    }

    public function searchTemplateIdAttr(Query $query, string|int $value): void
    {
        $value = (int) $value;
        if ($value <= 0) {
            return;
        }

        $query->where('template_id', $value);
    }

    public function searchPageTypeAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['1', '2', '3', '4', '5'], true)) {
            return;
        }

        $query->where('page_type', (int) $value);
    }

    public function searchStatusAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['0', '1'], true)) {
            return;
        }

        $query->where('status', (int) $value);
    }
}
