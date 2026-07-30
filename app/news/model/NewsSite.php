<?php

namespace app\news\model;

use think\db\Query;
use think\Model;

class NewsSite extends Model
{
    protected $table = 'quanjing_news_site';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'template_id' => 'integer',
        'mobile_template_id' => 'integer',
        'status' => 'integer',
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
            $subQuery->whereLike('site_name', '%' . $value . '%')
                ->whereLike('site_code', '%' . $value . '%', 'OR')
                ->whereLike('domain', '%' . $value . '%', 'OR')
                ->whereLike('remark', '%' . $value . '%', 'OR');
        });
    }

    public function searchStatusAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['0', '1'], true)) {
            return;
        }

        $query->where('status', (int) $value);
    }

    public static function getDefaultSiteId(bool $onlyEnabled = false): int
    {
        $query = self::notDeleted();
        if ($onlyEnabled) {
            $query->where('status', 0);
        }

        return (int) ($query->order('sort', 'asc')->order('id', 'asc')->value('id') ?: 0);
    }

    public static function getSiteOptions(bool $onlyEnabled = false): array
    {
        $query = self::notDeleted()
            ->field(['id', 'site_code', 'site_name', 'domain', 'status'])
            ->order('sort', 'asc')
            ->order('id', 'asc');

        if ($onlyEnabled) {
            $query->where('status', 0);
        }

        return $query->select()->toArray();
    }
}
