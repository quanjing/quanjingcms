<?php

namespace app\command;

use app\admin\model\SysUserRole;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\facade\Db;

class InitAdmin extends Command
{
    protected function configure()
    {
        $this->setName('admin:init')->setDescription('在空白用户表中创建首个后台管理员');
    }

    protected function execute(Input $input, Output $output): int
    {
        $password = bin2hex(random_bytes(16));
        $created = Db::transaction(function () use ($password): bool {
            if (Db::name('sys_user')->count() > 0) {
                return false;
            }

            $roleId = Db::name('sys_role')->where('code', '01')->where('deleted', 0)->where('status', 0)->value('id');
            if (!$roleId) {
                throw new \RuntimeException('未找到管理员角色，请检查初始化 SQL 是否已完整导入。');
            }

            Db::name('sys_user')->insert([
                'id' => 1,
                'username' => 'admin',
                'nickname' => '管理员',
                'password' => password_hash($password, PASSWORD_BCRYPT),
                'email' => null,
                'mobile' => null,
                'status' => 0,
            ]);

            SysUserRole::insert(['user_id' => 1, 'role_id' => (int) $roleId]);
            return true;
        });

        if (!$created) {
            $output->error('用户表已有账号，管理员初始化已取消。');
            return 1;
        }

        $output->writeln('后台账号：admin');
        $output->writeln('登录密码：' . $password);
        return 0;
    }
}
