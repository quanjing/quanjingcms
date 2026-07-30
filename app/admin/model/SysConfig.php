<?php

namespace app\admin\model;

use think\db\Query;
use think\facade\Db;
use think\Model;

class SysConfig extends Model
{
    public const TYPE_TEXT = 1;
    public const TYPE_TEXTAREA = 2;
    public const TYPE_NUMBER = 3;
    public const TYPE_SWITCH = 4;
    public const TYPE_SELECT = 5;
    public const TYPE_PASSWORD = 6;

    protected $table = 'quanjing_sys_config';

    protected $pk = 'id';

    protected $type = [
        'id' => 'integer',
        'type' => 'integer',
        'group_sort' => 'integer',
        'sort' => 'integer',
        'is_visible' => 'integer',
        'status' => 'integer',
        'deleted' => 'integer',
    ];

    protected $disuse = ['deleted'];

    public function scopeNotDeleted(Query $query): void
    {
        $query->where('deleted', 0);
    }

    public function scopeEnabled(Query $query): void
    {
        $query->where('status', 0);
    }

    public function scopeDisplayable(Query $query): void
    {
        $query->where('is_visible', 1);
    }

    public static function getManageGroups(): array
    {
        $rows = self::notDeleted()
            ->displayable()
            ->field(['id', 'code', 'name', 'type', 'extra', 'value', 'group_sort', 'sort', 'group', 'remark', 'is_visible', 'visible_rule', 'status'])
            ->order('group_sort', 'asc')
            ->order('group', 'asc')
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select()
            ->toArray();

        $groups = [];

        foreach ($rows as $row) {
            $groupCode = trim((string) ($row['group'] ?? ''));
            if ($groupCode === '') {
                $groupCode = 'default';
            }

            if (!isset($groups[$groupCode])) {
                $groups[$groupCode] = [
                    'code' => $groupCode,
                    'title' => self::groupTitle($groupCode),
                    'description' => '',
                    'group_sort' => (int) ($row['group_sort'] ?? 0),
                    'fields' => [],
                ];
            }

            $groups[$groupCode]['fields'][] = self::normalizeFieldRow($row);
        }

        return $groups;
    }

    public static function getGroupValueMap(string $group, bool $enabledOnly = true): array
    {
        $group = trim($group);
        if ($group === '') {
            return [];
        }

        $query = self::notDeleted()->where('group', $group);
        if ($enabledOnly) {
            $query->enabled();
        }

        $rows = $query
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->column('value', 'code');

        return array_map(static fn ($value): string => (string) $value, $rows);
    }

    public static function getValue(string $code, mixed $default = null): mixed
    {
        $code = trim($code);
        if ($code === '') {
            return $default;
        }

        $value = self::notDeleted()
            ->enabled()
            ->where('code', $code)
            ->value('value');

        return $value === null ? $default : $value;
    }

    public static function getEnabledCodeValueMap(): array
    {
        $rows = self::notDeleted()
            ->enabled()
            ->column('value', 'code');

        return array_map(static fn ($value): string => (string) $value, $rows);
    }

    public static function saveGroupValues(string $group, array $values, string $operator): void
    {
        $group = trim($group);
        if ($group === '') {
            return;
        }

        Db::transaction(static function () use ($group, $values, $operator): void {
            $rows = self::notDeleted()
                ->where('group', $group)
                ->field(['id', 'code', 'type'])
                ->select()
                ->toArray();

            foreach ($rows as $row) {
                $code = trim((string) ($row['code'] ?? ''));
                if ($code === '') {
                    continue;
                }

                if (!array_key_exists($code, $values)) {
                    continue;
                }

                $type = (int) ($row['type'] ?? self::TYPE_TEXT);
                $value = $values[$code];

                self::where('id', (int) $row['id'])->update([
                    'value' => self::normalizeInputValue($type, $value),
                    'updater' => $operator,
                ]);
            }
        });
    }

    public static function decodeOptions(string $extra): array
    {
        $extra = trim($extra);
        if ($extra === '') {
            return [];
        }

        $decoded = json_decode($extra, true);
        if (!is_array($decoded)) {
            return [];
        }

        $options = [];
        foreach ($decoded as $key => $item) {
            if (is_array($item)) {
                $options[] = [
                    'label' => (string) ($item['label'] ?? $item['name'] ?? $item['title'] ?? $item['value'] ?? ''),
                    'value' => (string) ($item['value'] ?? $item['id'] ?? $key),
                ];
                continue;
            }

            $options[] = [
                'label' => (string) $item,
                'value' => (string) (is_string($key) ? $key : $item),
            ];
        }

        return array_values(array_filter($options, static function (array $item): bool {
            return $item['label'] !== '' || $item['value'] !== '';
        }));
    }

    public static function decodeVisibleRule(string $visibleRule): ?array
    {
        $visibleRule = trim($visibleRule);
        if ($visibleRule === '') {
            return null;
        }

        $decoded = json_decode($visibleRule, true);

        return is_array($decoded) ? $decoded : null;
    }

    private static function normalizeFieldRow(array $row): array
    {
        $row['id'] = (int) ($row['id'] ?? 0);
        $row['type'] = (int) ($row['type'] ?? self::TYPE_TEXT);
        $row['group_sort'] = (int) ($row['group_sort'] ?? 0);
        $row['sort'] = (int) ($row['sort'] ?? 0);
        $row['is_visible'] = (int) ($row['is_visible'] ?? 1);
        $row['status'] = (int) ($row['status'] ?? 0);
        $row['code'] = trim((string) ($row['code'] ?? ''));
        $row['name'] = trim((string) ($row['name'] ?? $row['code']));
        $row['group'] = trim((string) ($row['group'] ?? 'default'));
        $row['extra'] = (string) ($row['extra'] ?? '');
        $row['value'] = (string) ($row['value'] ?? '');
        $row['remark'] = (string) ($row['remark'] ?? '');
        $row['visible_rule'] = self::decodeVisibleRule((string) ($row['visible_rule'] ?? ''));
        $row['visible_rule_json'] = $row['visible_rule'] === null
            ? ''
            : json_encode($row['visible_rule'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $row['options'] = $row['type'] === self::TYPE_SELECT
            ? self::decodeOptions($row['extra'])
            : [];
        $row['render_type'] = match ($row['type']) {
            self::TYPE_TEXTAREA => 'textarea',
            self::TYPE_SELECT => 'select',
            self::TYPE_PASSWORD => 'password',
            self::TYPE_SWITCH => 'switch',
            self::TYPE_NUMBER => 'number',
            default => 'text',
        };

        return $row;
    }

    private static function normalizeInputValue(int $type, mixed $value): string
    {
        return match ($type) {
            self::TYPE_NUMBER,
            self::TYPE_SWITCH => (string) (int) $value,
            default => trim((string) $value),
        };
    }

    private static function groupTitle(string $groupCode): string
    {
        if (preg_match('/[\x{4e00}-\x{9fa5}]/u', $groupCode) === 1) {
            return $groupCode;
        }

        $title = str_replace(['_', '-'], ' ', strtolower($groupCode));
        $title = ucwords($title);

        return $title !== '' ? $title : 'Default';
    }
}
