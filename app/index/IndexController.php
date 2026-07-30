<?php

namespace app\index;

use app\BaseController;
use app\index\model\SysMember;
use app\index\support\MemberSession;
use think\Response;
use think\facade\Cookie;
use think\facade\Session;
use think\response\Json;

class IndexController extends BaseController
{
    protected const SESSION_KEY = 'member_user';

    protected ?array $memberUser = null;

    protected function initialize()
    {
        parent::initialize();

        $siteMeta = site_meta_info();
        $currentMember = $this->getLoginMember();
        $wechatLoginEnabled = (int) sys_config('wechat_login_enabled', 0) === 1
            && trim((string) sys_config('wechat_appid', '')) !== ''
            && trim((string) sys_config('wechat_appsecret', '')) !== '';

        $this->assign('siteName', $siteMeta['site_name']);
        $this->assign('siteTitle', $siteMeta['site_title']);
        $this->assign('siteKeywords', $siteMeta['site_keywords']);
        $this->assign('siteDescription', $siteMeta['site_description']);
        $this->assign('footerInfo', site_footer_info());
        $this->assign('currentMember', $currentMember);
        $this->assign('currentMemberDisplayName', $this->buildMemberDisplayName($currentMember));
        $this->assign('isMemberLogin', $currentMember !== null);
        $this->assign('wechatLoginEnabled', $wechatLoginEnabled);
        $this->assign('isWechatBrowser', $this->isWechatBrowser());
    }

    protected function buildMemberDisplayName(?array $member): string
    {
        if (!$member) {
            return '';
        }

        $candidates = [
            (string) ($member['nickname'] ?? ''),
            (string) ($member['phone'] ?? ''),
            (string) ($member['email'] ?? ''),
            (string) ($member['code'] ?? ''),
        ];

        foreach ($candidates as $candidate) {
            $candidate = trim($candidate);
            if ($candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }

    protected function getLoginMember(): ?array
    {
        if ($this->memberUser !== null) {
            return $this->memberUser;
        }

        $sessionUser = Session::get(self::SESSION_KEY);
        $memberId = (int) ($sessionUser['id'] ?? 0);
        if ($memberId <= 0) {
            return null;
        }

        $member = SysMember::notDeleted()
            ->where('id', $memberId)
            ->field([
                'id',
                'code',
                'nickname',
                'phone',
                'email',
                'avatar',
                'status',
                'source',
                'login_ip',
                'login_time',
            ])
            ->find();

        if (!$member || (int) $member->status !== 0) {
            Session::delete(self::SESSION_KEY);
            return null;
        }

        $this->memberUser = $member->toArray();
        Session::set(self::SESSION_KEY, $this->memberUser);

        return $this->memberUser;
    }

    protected function loginSession(array $user): void
    {
        Session::set(self::SESSION_KEY, $user);
        $this->memberUser = $user;
    }

    protected function rememberMemberSession(bool $remember): void
    {
        if ($remember) {
            Cookie::set(
                MemberSession::REMEMBER_COOKIE,
                '1',
                MemberSession::rememberCookieOptions()
            );
            return;
        }

        Cookie::delete(MemberSession::REMEMBER_COOKIE);
    }

    protected function logoutSession(): void
    {
        Session::delete(self::SESSION_KEY);
        Cookie::delete(MemberSession::REMEMBER_COOKIE);
        $this->memberUser = null;
    }

    protected function requireMemberLogin(bool $forceJson = false): Response|Json|null
    {
        if ($this->getLoginMember()) {
            return null;
        }

        $redirect = '/index/login/index';
        if ($forceJson || $this->request->isAjax() || $this->request->isPost()) {
            return $this->error('请先登录会员账号', 401, ['redirect' => $redirect]);
        }

        return redirect($redirect);
    }

    protected function currentMemberId(): int
    {
        return (int) ($this->getLoginMember()['id'] ?? 0);
    }

    protected function findCurrentMember(array $fields = ['*']): ?SysMember
    {
        $memberId = $this->currentMemberId();
        if ($memberId <= 0) {
            return null;
        }

        return SysMember::notDeleted()
            ->where('id', $memberId)
            ->where('status', 0)
            ->field($fields)
            ->find();
    }

    protected function isWechatBrowser(): bool
    {
        $userAgent = strtolower((string) $this->request->server('HTTP_USER_AGENT', ''));

        return str_contains($userAgent, 'micromessenger');
    }
}
