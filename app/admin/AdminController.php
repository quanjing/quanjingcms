<?php
namespace app\admin;

use app\BaseController;
use app\admin\model\SysMenu;
use app\admin\model\SysRoleMenu;
use app\admin\model\SysUser;
use app\common\attribute\Permission;
use app\common\concern\InteractsWithActionPermission;
use think\exception\HttpResponseException;
use think\facade\Session;

class AdminController extends BaseController{
    use InteractsWithActionPermission;

    protected const SESSION_KEY = 'admin_user';

    protected array $loginExcept = [
        'login/index',
        'login/submit',
        'login/logout',
        'login/captcha',
    ];

    protected ?array $adminUser = null;

    protected ?array $adminPermissionCodes = null;

    protected function initialize()
    {
        parent::initialize();

        $siteMeta = site_meta_info();
        $this->assign('siteName', $siteMeta['site_name']);
        $this->assign('siteTitle', $siteMeta['site_title']);
        $this->assign('siteKeywords', $siteMeta['site_keywords']);
        $this->assign('siteDescription', $siteMeta['site_description']);
        $this->assign('footerInfo', site_footer_info());

        $route = strtolower($this->request->controller() . '/' . $this->request->action());
        if (in_array($route, $this->loginExcept, true)) {
            if ($route === 'login/index' && $this->getLoginUser()) {
                $redirect = trim((string) $this->request->get('redirect', '/admin/index/index'));
                if ($redirect === '' || !str_starts_with($redirect, '/')) {
                    $redirect = '/admin/index/index';
                }

                throw new HttpResponseException(redirect($redirect));
            }
            return;
        }

        $this->adminUser = $this->getLoginUser();
        if (!$this->adminUser) {
            $this->denyAccess();
        }

        $this->checkActionPermission();

        $this->assign('adminUser', $this->adminUser);
        $this->assign('adminDisplayName', $this->adminUser['nickname'] ?: $this->adminUser['username']);
    }

    protected function getLoginUser(): ?array
    {
        if ($this->adminUser !== null) {
            return $this->adminUser;
        }

        $sessionUser = Session::get(self::SESSION_KEY);
        $userId = (int) ($sessionUser['id'] ?? 0);
        if ($userId <= 0) {
            return null;
        }

        $user = SysUser::notDeleted()
            ->where('id', $userId)
            ->field([
                'id',
                'username',
                'nickname',
                'avatar',
                'status',
                'login_ip',
                'login_date',
            ])
            ->find();

        if (!$user || (int) $user->status !== 0) {
            Session::delete(self::SESSION_KEY);
            return null;
        }

        $data = $user->toArray();
        $data['role_ids'] = $user->getRoleIds();
        $this->adminUser = $data;

        Session::set(self::SESSION_KEY, $data);

        return $data;
    }

    protected function loginSession(array $user): void
    {
        Session::set(self::SESSION_KEY, $user);
        $this->adminUser = $user;
    }

    protected function logoutSession(): void
    {
        Session::delete(self::SESSION_KEY);
        $this->adminUser = null;
        $this->adminPermissionCodes = null;
    }

    protected function isActionPermissionSuperUser(Permission $permission): bool
    {
        return admin_is_super_user($this->adminUser);
    }

    protected function hasActionPermission(string $code, Permission $permission): bool
    {
        $code = trim($code);
        if ($code === '') {
            return true;
        }

        return admin_has_permission($code, 'all', null, $this->adminUser);
    }

    protected function getAdminPermissionCodes(): array
    {
        if ($this->adminPermissionCodes !== null) {
            return $this->adminPermissionCodes;
        }

        $roleIds = array_values(array_unique(array_filter(array_map('intval', $this->adminUser['role_ids'] ?? []))));
        if (empty($roleIds)) {
            return $this->adminPermissionCodes = [];
        }

        $menuIds = SysRoleMenu::getDistinctMenuIdsByRoleIds($roleIds);
        if (empty($menuIds)) {
            return $this->adminPermissionCodes = [];
        }

        $codes = SysMenu::notDeleted()
            ->whereIn('id', $menuIds)
            ->where('status', 0)
            ->where('permission', '<>', '')
            ->column('permission');

        return $this->adminPermissionCodes = array_values(array_unique(array_map('strval', $codes)));
    }

    protected function denyAccess(): void
    {
        $redirect = trim((string) $this->request->url());
        if ($redirect === '' || !str_starts_with($redirect, '/')) {
            $redirect = '/admin/index/index';
        }

        if ($this->request->isAjax() || $this->request->isPost()) {
            throw new HttpResponseException($this->error('请先登录', 401, ['redirect' => '/admin/login/index?redirect=' . urlencode($redirect)]));
        }

        throw new HttpResponseException(redirect('/admin/login/index?redirect=' . urlencode($redirect)));
    }

    protected function operator(): string
    {
        return (string) (($this->adminUser['username'] ?? '') !== '' ? $this->adminUser['username'] : 'system');
    }
}
