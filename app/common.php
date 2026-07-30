<?php
// 应用公共文件

if (!function_exists('admin_current_user')) {
    function admin_current_user(): ?array
    {
        $user = \think\facade\Session::get('admin_user');

        return is_array($user) ? $user : null;
    }
}

if (!function_exists('member_current_user')) {
    function member_current_user(): ?array
    {
        $user = \think\facade\Session::get('member_user');

        return is_array($user) ? $user : null;
    }
}

if (!function_exists('member_is_login')) {
    function member_is_login(?array $user = null): bool
    {
        $user ??= member_current_user();

        return (int) ($user['id'] ?? 0) > 0;
    }
}

if (!function_exists('admin_is_super_user')) {
    function admin_is_super_user(?array $user = null): bool
    {
        $user ??= admin_current_user();

        return (int) ($user['id'] ?? 0) === 1
            || strtolower((string) ($user['username'] ?? '')) === 'admin';
    }
}

if (!function_exists('admin_permission_codes')) {
    function admin_permission_codes(?array $user = null, ?int $type = null): array
    {
        $user ??= admin_current_user();
        if (!$user) {
            return [];
        }

        $roleIds = array_values(array_unique(array_filter(array_map('intval', $user['role_ids'] ?? []))));
        if (empty($roleIds)) {
            return [];
        }

        $cacheKey = (int) ($user['id'] ?? 0) . ':' . implode(',', $roleIds) . ':' . ($type ?? 'all');
        static $cache = [];
        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        $menuIds = \app\admin\model\SysRoleMenu::getDistinctMenuIdsByRoleIds($roleIds);
        if (empty($menuIds)) {
            return $cache[$cacheKey] = [];
        }

        $query = \app\admin\model\SysMenu::notDeleted()
            ->whereIn('id', $menuIds)
            ->where('status', 0)
            ->where('permission', '<>', '');

        if ($type !== null) {
            $query->where('type', $type);
        }

        $codes = $query->column('permission');
        $codes = array_values(array_unique(array_filter(array_map(static function ($code) {
            return trim((string) $code);
        }, $codes))));

        return $cache[$cacheKey] = $codes;
    }
}

if (!function_exists('admin_has_permission')) {
    function admin_has_permission(string|array $permissions, string $mode = 'all', ?int $type = null, ?array $user = null): bool
    {
        $user ??= admin_current_user();
        if (!$user) {
            return false;
        }

        if (admin_is_super_user($user)) {
            return true;
        }

        $permissions = is_array($permissions) ? $permissions : [$permissions];
        $permissions = array_values(array_filter(array_map(static function ($permission) {
            return trim((string) $permission);
        }, $permissions)));

        if (empty($permissions)) {
            return false;
        }

        $mode = strtolower($mode) === 'any' ? 'any' : 'all';
        $allowed = array_flip(admin_permission_codes($user, $type));

        foreach ($permissions as $permission) {
            $passed = isset($allowed[$permission]);

            if ($mode === 'any' && $passed) {
                return true;
            }

            if ($mode === 'all' && !$passed) {
                return false;
            }
        }

        return $mode === 'all';
    }
}

if (!function_exists('admin_has_button_permission')) {
    function admin_has_button_permission(string|array $permissions, string $mode = 'all', ?array $user = null): bool
    {
        return admin_has_permission($permissions, $mode, \app\admin\model\SysMenu::TYPE_BUTTON, $user);
    }
}

if (!function_exists('sys_config_group')) {
    function sys_config_group(string $group, bool $refresh = false): array
    {
        $group = trim($group);
        if ($group === '') {
            return [];
        }

        static $cache = [];
        if (!$refresh && array_key_exists($group, $cache)) {
            return $cache[$group];
        }

        try {
            $cache[$group] = \app\admin\model\SysConfig::getGroupValueMap($group);
        } catch (\Throwable) {
            $cache[$group] = [];
        }

        return $cache[$group];
    }
}

if (!function_exists('sys_config')) {
    function sys_config(string $code, mixed $default = null, bool $refresh = false): mixed
    {
        $code = trim($code);
        if ($code === '') {
            return $default;
        }

        static $cache = null;
        if ($refresh || $cache === null) {
            try {
                $cache = \app\admin\model\SysConfig::getEnabledCodeValueMap();
            } catch (\Throwable) {
                $cache = [];
            }
        }

        if (array_key_exists($code, $cache)) {
            return $cache[$code];
        }

        return $default;
    }
}

if (!function_exists('site_meta_info')) {
    function site_meta_info(bool $refresh = false): array
    {
        $siteName = trim((string) sys_config('site_name', '全景CMS', $refresh));
        $siteTitle = trim((string) sys_config('site_title', '', $refresh));

        if ($siteName === '') {
            $siteName = '全景CMS';
        }

        return [
            'site_name' => $siteName,
            'site_title' => $siteTitle !== '' ? $siteTitle : $siteName,
            'site_keywords' => trim((string) sys_config('site_keywords', '', $refresh)),
            'site_description' => trim((string) sys_config('site_description', '', $refresh)),
        ];
    }
}

if (!function_exists('site_footer_info')) {
    function site_footer_info(bool $refresh = false): array
    {
        $meta = site_meta_info($refresh);

        return [
            'logo_text' => $meta['site_name'],
            'intro' => $meta['site_description'] !== ''
                ? $meta['site_description']
                : '面向企业官网、内容中台和多端发布场景的内容管理系统。',
            'contact_phone' => trim((string) sys_config('site_phone', '4000-345-360', $refresh)),
            'contact_email' => trim((string) sys_config('site_email', 'info@quanjingcms.com', $refresh)),
            'address' => trim((string) sys_config('site_address', '山东省临沂市兰山区启阳路 26 号', $refresh)),
            'record_no' => trim((string) sys_config('site_record_no', '', $refresh)),
            'police_record_no' => trim((string) sys_config('site_police_record_no', '', $refresh)),
            'copyright' => trim((string) sys_config(
                'site_copyright',
                'Copyright © 2026 quanjingcms.com Inc. All Rights Reserved 全景科技 版权所有',
                $refresh
            )),
        ];
    }
}
