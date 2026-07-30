<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\admin\model\SysMenu;
use app\common\service\LicenseService;
use think\annotation\route\Get;

class Index extends AdminController
{
    public function index()
    {
        $user = $this->getLoginUser() ?? [];
        $this->assign('sidebarMenus', SysMenu::getSidebarMenusByUser($user));
        return $this->fetch();
    }

    public function main()
    {
        $this->assign('licenseInfo', LicenseService::getAdminInfo());

        return $this->fetch();
    }

    public function samplepage()
    {
        $this->assign('page',input('page'));
        return $this->fetch();
    }

}
