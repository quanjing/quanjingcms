<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\admin\model\SysConfig;
use app\common\attribute\Permission;
use think\exception\ValidateException;
use think\response\Json;

class Settings extends AdminController
{
    private const SINGLE_LINE_TEXTAREA_CODES = [
        'site_title',
        'site_keywords',
        'site_description',
        'site_copyright',
        'site_record_no',
        'site_police_record_no',
    ];

    #[Permission('sys.settings.view')]
    public function index()
    {
        $groups = $this->prepareGroups(SysConfig::getManageGroups());

        $this->assign('siteTitle', '系统配置');
        $this->assign('configGroups', array_values($groups));
        $this->assign('groupCodesJson', json_encode(array_keys($groups), JSON_UNESCAPED_UNICODE));

        return $this->fetch();
    }

    #[Permission('sys.settings.view')]
    public function detail(): Json
    {
        $group = trim((string) input('group/s', ''));
        $groups = $this->prepareGroups(SysConfig::getManageGroups());

        if ($group === '') {
            return $this->success(array_values($groups));
        }

        if (!isset($groups[$group])) {
            return $this->error('配置分组不存在', 404);
        }

        return $this->success($groups[$group]);
    }

    #[Permission('sys.settings.save')]
    public function save(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $group = trim((string) $this->request->post('group', ''));

        try {
            $payload = $this->buildPayload($group, $this->request->post());
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        SysConfig::saveGroupValues($group, $payload, $this->operator());

        return $this->success(null, '保存成功');
    }

    private function buildPayload(string $group, array $data): array
    {
        $groups = $this->prepareGroups(SysConfig::getManageGroups());
        $groupItem = $groups[$group] ?? null;

        if (!$groupItem || empty($groupItem['fields'])) {
            throw new ValidateException('配置分组参数错误');
        }

        $payload = [];

        foreach ($groupItem['fields'] as $field) {
            $code = trim((string) ($field['code'] ?? ''));
            if ($code === '') {
                continue;
            }

            if (!array_key_exists($code, $data)) {
                continue;
            }

            $type = (int) ($field['type'] ?? SysConfig::TYPE_TEXT);
            $value = $data[$code];

            $payload[$code] = match ($type) {
                SysConfig::TYPE_NUMBER,
                SysConfig::TYPE_SWITCH => (int) $value,
                default => trim((string) $value),
            };
        }

        return $payload;
    }

    private function prepareGroups(array $groups): array
    {
        foreach ($groups as &$group) {
            foreach (($group['fields'] ?? []) as &$field) {
                $field['render_type'] = $this->resolveRenderType($field);
            }
            unset($field);
        }
        unset($group);

        return $groups;
    }

    private function resolveRenderType(array $field): string
    {
        $type = (int) ($field['type'] ?? SysConfig::TYPE_TEXT);
        $code = trim((string) ($field['code'] ?? ''));

        if ($type === SysConfig::TYPE_TEXTAREA && in_array($code, self::SINGLE_LINE_TEXTAREA_CODES, true)) {
            return 'text';
        }

        return match ($type) {
            SysConfig::TYPE_TEXTAREA => 'textarea',
            SysConfig::TYPE_SELECT => 'select',
            SysConfig::TYPE_PASSWORD => 'password',
            SysConfig::TYPE_SWITCH => 'switch',
            SysConfig::TYPE_NUMBER => 'number',
            default => 'text',
        };
    }
}
