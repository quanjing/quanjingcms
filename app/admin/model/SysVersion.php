<?php

namespace app\admin\model;

use think\db\Query;
use think\Model;

class SysVersion extends Model
{
    protected $table = 'quanjing_sys_version';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'version_code' => 'integer',
        'release_type' => 'integer',
        'status' => 'integer',
        'force_update' => 'integer',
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
            $subQuery->whereLike('version_name', '%' . $value . '%')
                ->whereLike('version_no', '%' . $value . '%', 'OR')
                ->whereLike('download_url', '%' . $value . '%', 'OR')
                ->whereLike('content', '%' . $value . '%', 'OR')
                ->whereLike('remark', '%' . $value . '%', 'OR');
        });
    }

    public function searchPlatformAttr(Query $query, string $value): void
    {
        $value = trim($value);
        if ($value === '') {
            return;
        }

        $query->where('platform', $value);
    }

    public function searchReleaseTypeAttr(Query $query, string|int $value): void
    {
        $value = (string) $value;
        if ($value === '' || !in_array($value, ['1', '2', '3'], true)) {
            return;
        }

        $query->where('release_type', (int) $value);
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
