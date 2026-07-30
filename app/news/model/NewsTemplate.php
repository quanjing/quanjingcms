<?php

namespace app\news\model;

use think\db\Query;
use think\facade\Db;
use think\Model;
use think\model\relation\BelongsTo;
use think\model\relation\HasMany;

class NewsTemplate extends Model
{
    protected $table = 'quanjing_news_template';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'site_id' => 'integer',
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

    public function site(): BelongsTo
    {
        return $this->belongsTo(NewsSite::class, 'site_id', 'id');
    }

    public function pages(): HasMany
    {
        return $this->hasMany(NewsTemplatePage::class, 'template_id', 'id');
    }

    public function searchKeywordAttr(Query $query, string $value): void
    {
        $value = trim($value);
        if ($value === '') {
            return;
        }

        $query->where(function (Query $subQuery) use ($value) {
            $subQuery->whereLike('name', '%' . $value . '%')
                ->whereLike('identifier', '%' . $value . '%', 'OR')
                ->whereLike('theme_dir', '%' . $value . '%', 'OR')
                ->whereLike('version', '%' . $value . '%', 'OR')
                ->whereLike('author', '%' . $value . '%', 'OR')
                ->whereLike('description', '%' . $value . '%', 'OR')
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

    public function searchSiteIdAttr(Query $query, string|int $value): void
    {
        $value = (int) $value;
        if ($value <= 0) {
            return;
        }

        $query->where('site_id', $value);
    }

    public static function getPageCountMap(array $templateIds): array
    {
        $templateIds = array_values(array_unique(array_filter(array_map('intval', $templateIds))));
        if (empty($templateIds)) {
            return [];
        }

        $rows = NewsTemplatePage::notDeleted()
            ->whereIn('template_id', $templateIds)
            ->field('template_id, COUNT(*) AS count')
            ->group('template_id')
            ->select()
            ->toArray();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) ($row['template_id'] ?? 0)] = (int) ($row['count'] ?? 0);
        }

        return $map;
    }

    public static function getEnabledOptions(): array
    {
        return self::notDeleted()
            ->where('status', 0)
            ->field(['id', 'site_id', 'name', 'identifier', 'theme_dir', 'is_default'])
            ->order('is_default', 'desc')
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();
    }

    public static function activate(int $templateId, string $operator = 'system'): bool
    {
        $template = self::notDeleted()->find($templateId);
        if (!$template) {
            return false;
        }

        $siteId = (int) ($template->site_id ?: NewsSite::getDefaultSiteId(false));

        Db::transaction(static function () use ($template, $siteId, $operator): void {
            $query = self::notDeleted();
            if ($siteId > 0) {
                $query->where('site_id', $siteId);
            }

            $query->update([
                'is_default' => 0,
                'updater' => $operator,
            ]);

            $template->save([
                'site_id' => $siteId > 0 ? $siteId : $template->site_id,
                'is_default' => 1,
                'status' => 0,
                'updater' => $operator,
            ]);

            if ($siteId > 0) {
                NewsSite::notDeleted()->where('id', $siteId)->update([
                    'template_id' => (int) $template->id,
                    'updater' => $operator,
                ]);
            }
        });

        return true;
    }
}
