<?php

namespace app\index\controller;

use app\common\service\SmsService;
use app\common\service\SmsVerifyCodeService;
use app\common\service\SmtpMailService;
use app\index\IndexController;
use app\index\model\SysMember;
use app\index\service\WechatOauthService;
use app\index\validate\MemberCenterValidate;
use think\exception\ValidateException;
use think\facade\Cache;
use think\facade\Session;
use think\response\Json;

class Member extends IndexController
{
    private const WECHAT_BIND_STATE_KEY = 'member_wechat_bind_state';
    private const WECHAT_BIND_MEMBER_KEY = 'member_wechat_bind_member_id';
    private const PHONE_BIND_CACHE_PREFIX = 'member_phone_bind:';
    private const PHONE_BIND_EXPIRE = 600;
    private const PHONE_BIND_SEND_INTERVAL = 60;
    private const EMAIL_BIND_CACHE_PREFIX = 'member_email_bind:';
    private const EMAIL_BIND_EXPIRE = 600;
    private const EMAIL_BIND_SEND_INTERVAL = 60;

    public function index()
    {
        if ($response = $this->requireMemberLogin()) {
            return $response;
        }

        $member = $this->findCurrentMember([
            'id',
            'code',
            'nickname',
            'phone',
            'email',
            'sex',
            'avatar',
            'birthday',
            'source',
            'status',
            'register_ip',
            'login_ip',
            'login_time',
            'openid_wx',
            'remark',
            'create_time',
        ]);
        if (!$member) {
            $this->logoutSession();
            return redirect('/index/login/index');
        }

        $data = $this->buildMemberCenterData($member);
        $this->assign('currentMember', $data);
        $this->assign('memberBindingItems', $data['binding_items'] ?? []);

        return $this->fetch();
    }

    public function detail(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        $member = $this->findCurrentMember([
            'id',
            'code',
            'nickname',
            'phone',
            'email',
            'sex',
            'avatar',
            'birthday',
            'source',
            'status',
            'register_ip',
            'login_ip',
            'login_time',
            'openid_wx',
            'remark',
            'create_time',
        ]);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被停用', 404, ['redirect' => '/index/login/index']);
        }

        $data = $this->buildMemberCenterData($member);
        $this->loginSession([
            'id' => (int) $member->id,
            'code' => (string) $member->code,
            'nickname' => (string) $member->nickname,
            'phone' => (string) ($member->phone ?? ''),
            'email' => (string) ($member->email ?? ''),
            'avatar' => (string) ($member->avatar ?? ''),
            'status' => (int) $member->status,
            'source' => (string) ($member->source ?? 'web'),
            'login_ip' => (string) ($member->login_ip ?? ''),
            'login_time' => (string) ($member->login_time ?? ''),
        ]);

        return $this->success($data);
    }

    public function wechatBind()
    {
        if ($response = $this->requireMemberLogin()) {
            return $response;
        }

        $service = new WechatOauthService();
        if (!$service->isEnabled()) {
            return $this->renderWechatResult('微信绑定未启用', '请先在系统配置中启用微信登录并填写参数。', '/index/member/index');
        }

        if (!$this->isWechatBrowser()) {
            return $this->renderWechatResult('当前环境不支持', '请在微信内打开会员中心后进行微信绑定。', '/index/member/index');
        }

        $member = $this->findCurrentMember(['id', 'openid_wx']);
        if (!$member) {
            $this->logoutSession();
            return $this->renderWechatResult('会员状态异常', '当前会员不存在或已被停用。', '/index/login/index');
        }

        if (trim((string) ($member->openid_wx ?? '')) !== '') {
            return $this->renderWechatResult('已绑定微信', '当前会员已绑定微信，无需重复操作。', '/index/member/index');
        }

        $state = md5(uniqid((string) mt_rand(), true));
        Session::set(self::WECHAT_BIND_STATE_KEY, $state);
        Session::set(self::WECHAT_BIND_MEMBER_KEY, (int) $member->id);

        $authorizeUrl = $service->buildAuthorizeUrl($this->buildWechatBindCallbackUrl(), $state);

        return redirect($authorizeUrl);
    }

    public function wechatBindCallback()
    {
        if ($response = $this->requireMemberLogin()) {
            return $response;
        }

        $service = new WechatOauthService();
        if (!$service->isEnabled()) {
            return $this->renderWechatResult('微信绑定未启用', '请先在系统配置中启用微信登录并填写参数。', '/index/member/index');
        }

        $code = trim((string) $this->request->get('code', ''));
        $state = trim((string) $this->request->get('state', ''));
        $expectState = trim((string) Session::get(self::WECHAT_BIND_STATE_KEY, ''));
        $bindMemberId = (int) Session::get(self::WECHAT_BIND_MEMBER_KEY, 0);

        Session::delete(self::WECHAT_BIND_STATE_KEY);
        Session::delete(self::WECHAT_BIND_MEMBER_KEY);

        if ($code === '') {
            return $this->renderWechatResult('微信绑定失败', '未获取到微信授权码，请重新发起绑定。', '/index/member/index');
        }

        if ($bindMemberId !== $this->currentMemberId()) {
            return $this->renderWechatResult('微信绑定已失效', '当前登录状态已变化，请重新发起绑定。', '/index/member/index');
        }

        if ($state === '' || $expectState === '' || !hash_equals($expectState, $state)) {
            return $this->renderWechatResult('微信绑定已失效', '授权状态校验失败，请重新发起绑定。', '/index/member/index');
        }

        $member = $this->findCurrentMember([
            'id',
            'code',
            'nickname',
            'avatar',
            'status',
            'openid_wx',
        ]);
        if (!$member) {
            $this->logoutSession();
            return $this->renderWechatResult('会员状态异常', '当前会员不存在或已被停用。', '/index/login/index');
        }

        try {
            $oauthData = $service->exchangeCode($code);
            $openId = trim((string) ($oauthData['openid'] ?? ''));
            if ($openId === '') {
                return $this->renderWechatResult('微信绑定失败', '未获取到微信 OpenID。', '/index/member/index');
            }

            $exists = SysMember::notDeleted()
                ->where('openid_wx', $openId)
                ->where('id', '<>', (int) $member->id)
                ->field(['id', 'code', 'nickname', 'status'])
                ->find();
            if ($exists) {
                return $this->renderWechatResult('微信已被占用', '该微信号已经绑定其他会员账号，无法重复绑定。', '/index/member/index');
            }

            $userInfo = [];
            if (($oauthData['scope'] ?? $service->getScope()) === 'snsapi_userinfo') {
                try {
                    $userInfo = $service->fetchUserInfo(
                        (string) ($oauthData['access_token'] ?? ''),
                        $openId
                    );
                } catch (\Throwable) {
                    $userInfo = [];
                }
            }

            $saveData = [
                'openid_wx' => $openId,
                'updater' => (string) $member->code,
            ];
            if (trim((string) ($member->avatar ?? '')) === '') {
                $avatar = $this->buildWechatAvatar($userInfo);
                if ($avatar !== '') {
                    $saveData['avatar'] = $avatar;
                }
            }
            if (trim((string) ($member->nickname ?? '')) === '') {
                $saveData['nickname'] = $this->buildWechatNickname($userInfo, $openId);
            }

            $member->save($saveData);

            $this->memberUser = null;

            return $this->renderWechatResult('微信绑定成功', '当前会员账号已成功绑定微信。', '/index/member/index');
        } catch (\Throwable $exception) {
            return $this->renderWechatResult('微信绑定失败', $exception->getMessage(), '/index/member/index');
        }
    }

    public function unbindWechat(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $member = $this->findCurrentMember(['id', 'code', 'openid_wx', 'status']);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被停用', 404, ['redirect' => '/index/login/index']);
        }

        if (trim((string) ($member->openid_wx ?? '')) === '') {
            return $this->error('当前会员尚未绑定微信', 1);
        }

        $member->save([
            'openid_wx' => null,
            'updater' => (string) $member->code,
        ]);

        return $this->success(['refresh' => true], '微信解绑成功');
    }

    public function sendPhoneBindCode(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $data = [
            'id' => $this->currentMemberId(),
            'phone' => trim((string) $this->request->post('phone', '')),
        ];

        try {
            $this->validate($data, MemberCenterValidate::class . '.phone');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $member = $this->findCurrentMember(['id', 'code', 'phone', 'status']);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被停用', 404, ['redirect' => '/index/login/index']);
        }

        $currentPhone = trim((string) ($member->phone ?? ''));
        if ($currentPhone !== '' && $currentPhone === $data['phone']) {
            return $this->error('该手机号已绑定到当前会员', 1);
        }

        $smsService = new SmsService();
        $cacheKey = $this->buildPhoneBindCacheKey((int) $member->id);
        try {
            $result = (new SmsVerifyCodeService())->sendCode($data['phone'], 'member_phone_bind', $cacheKey, [
                'expire' => self::PHONE_BIND_EXPIRE,
                'interval' => self::PHONE_BIND_SEND_INTERVAL,
            ]);
        } catch (\Throwable $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        return $this->success([
            'expire' => (int) ($result['expire'] ?? self::PHONE_BIND_EXPIRE),
        ], $smsService->successMessage($result));
    }

    public function bindPhone(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $data = [
            'id' => $this->currentMemberId(),
            'phone' => trim((string) $this->request->post('phone', '')),
            'phone_code' => trim((string) $this->request->post('phone_code', '')),
        ];

        try {
            $this->validate($data, MemberCenterValidate::class . '.phone');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        if ($data['phone_code'] === '') {
            return $this->error('短信验证码不能为空', 1);
        }

        $member = $this->findCurrentMember(['id', 'code', 'phone', 'status']);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被停用', 404, ['redirect' => '/index/login/index']);
        }

        $verifyService = new SmsVerifyCodeService();
        $cacheKey = $this->buildPhoneBindCacheKey((int) $member->id);
        $checkResult = $verifyService->verifyCode($data['phone'], 'member_phone_bind', $cacheKey, $data['phone_code']);
        if ($checkResult !== true) {
            return $this->error($checkResult, 1);
        }

        $member->save([
            'phone' => $data['phone'],
            'updater' => (string) $member->code,
        ]);

        $verifyService->clearCode('member_phone_bind', $cacheKey, $data['phone']);
        $this->memberUser = null;

        return $this->success(['refresh' => true], '手机号绑定成功');
    }

    public function unbindPhone(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $member = $this->findCurrentMember(['id', 'code', 'phone', 'status']);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被停用', 404, ['redirect' => '/index/login/index']);
        }

        if (trim((string) ($member->phone ?? '')) === '') {
            return $this->error('当前会员尚未绑定手机号', 1);
        }

        $member->save([
            'phone' => null,
            'updater' => (string) $member->code,
        ]);

        Cache::delete($this->buildPhoneBindCacheKey((int) $member->id));
        $this->memberUser = null;

        return $this->success(['refresh' => true], '手机号解绑成功');
    }

    public function sendEmailBindCode(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $data = [
            'id' => $this->currentMemberId(),
            'email' => trim((string) $this->request->post('email', '')),
        ];

        try {
            $this->validate($data, MemberCenterValidate::class . '.email');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $member = $this->findCurrentMember(['id', 'code', 'email', 'status']);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被停用', 404, ['redirect' => '/index/login/index']);
        }

        $currentEmail = trim((string) ($member->email ?? ''));
        if ($currentEmail !== '' && strcasecmp($currentEmail, $data['email']) === 0) {
            return $this->error('该邮箱已绑定到当前会员', 1);
        }

        $cacheKey = $this->buildEmailBindCacheKey((int) $member->id);
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $lastSentAt = (int) ($cached['sent_at'] ?? 0);
            if ($lastSentAt > 0 && (time() - $lastSentAt) < self::EMAIL_BIND_SEND_INTERVAL) {
                return $this->error('发送过于频繁，请稍后再试', 1);
            }
        }

        $code = $this->generateEmailCode();
        $mailService = new SmtpMailService();
        $siteName = trim((string) sys_config('site_name', '全景CMS'));
        $subject = '邮箱绑定验证码';
        $html = $this->buildEmailCodeHtml($siteName === '' ? '全景CMS' : $siteName, $code);
        $text = '您的邮箱绑定验证码为：' . $code . '，10分钟内有效。';

        try {
            $mailService->send($data['email'], $subject, $html, $text);
        } catch (\Throwable $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        Cache::set($cacheKey, [
            'email' => $data['email'],
            'code' => $code,
            'sent_at' => time(),
        ], self::EMAIL_BIND_EXPIRE);

        return $this->success([
            'expire' => self::EMAIL_BIND_EXPIRE,
        ], '邮箱验证码已发送');
    }

    public function bindEmail(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $data = [
            'id' => $this->currentMemberId(),
            'email' => trim((string) $this->request->post('email', '')),
            'email_code' => trim((string) $this->request->post('email_code', '')),
        ];

        try {
            $this->validate($data, MemberCenterValidate::class . '.email');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        if ($data['email_code'] === '') {
            return $this->error('邮箱验证码不能为空', 1);
        }

        $member = $this->findCurrentMember(['id', 'code', 'email', 'status']);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被停用', 404, ['redirect' => '/index/login/index']);
        }

        $cacheKey = $this->buildEmailBindCacheKey((int) $member->id);
        $cached = Cache::get($cacheKey);
        if (!is_array($cached)) {
            return $this->error('邮箱验证码已失效，请重新发送', 1);
        }

        $cachedEmail = trim((string) ($cached['email'] ?? ''));
        $cachedCode = trim((string) ($cached['code'] ?? ''));
        if ($cachedEmail === '' || strcasecmp($cachedEmail, $data['email']) !== 0) {
            return $this->error('待绑定邮箱与验证码不匹配', 1);
        }

        if ($cachedCode === '' || !hash_equals($cachedCode, $data['email_code'])) {
            return $this->error('邮箱验证码错误', 1);
        }

        $member->save([
            'email' => $data['email'],
            'updater' => (string) $member->code,
        ]);

        Cache::delete($cacheKey);
        $this->memberUser = null;

        return $this->success(['refresh' => true], '邮箱绑定成功');
    }

    public function unbindEmail(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $member = $this->findCurrentMember(['id', 'code', 'email', 'status']);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被停用', 404, ['redirect' => '/index/login/index']);
        }

        if (trim((string) ($member->email ?? '')) === '') {
            return $this->error('当前会员尚未绑定邮箱', 1);
        }

        $member->save([
            'email' => null,
            'updater' => (string) $member->code,
        ]);

        Cache::delete($this->buildEmailBindCacheKey((int) $member->id));
        $this->memberUser = null;

        return $this->success(['refresh' => true], '邮箱解绑成功');
    }

    public function updateProfile(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $data = [
            'id' => $this->currentMemberId(),
            'nickname' => trim((string) $this->request->post('nickname', '')),
            'sex' => (int) $this->request->post('sex/d', 0),
            'avatar' => trim((string) $this->request->post('avatar', '')),
            'birthday' => trim((string) $this->request->post('birthday', '')),
            'remark' => trim((string) $this->request->post('remark', '')),
        ];

        try {
            $this->validate($data, MemberCenterValidate::class . '.profile');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $member = $this->findCurrentMember(['id', 'code', 'status']);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被停用', 404, ['redirect' => '/index/login/index']);
        }

        $member->save([
            'nickname' => $data['nickname'],
            'sex' => $data['sex'],
            'avatar' => $data['avatar'],
            'birthday' => $data['birthday'] === '' ? null : $data['birthday'],
            'remark' => $data['remark'] === '' ? null : $data['remark'],
            'updater' => (string) $member->code,
        ]);

        $this->memberUser = null;
        $this->assign('currentMember', $this->getLoginMember());
        $this->assign('isMemberLogin', $this->memberUser !== null);

        return $this->success(['refresh' => true], '资料保存成功');
    }

    public function changePassword(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $member = $this->findCurrentMember(['id', 'code', 'password', 'status']);
        if (!$member) {
            $this->logoutSession();
            return $this->error('会员不存在或已被停用', 404, ['redirect' => '/index/login/index']);
        }

        $passwordHash = (string) $member->getData('password');
        $data = [
            'id' => $this->currentMemberId(),
            'has_password' => $passwordHash === '' ? 0 : 1,
            'old_password' => (string) $this->request->post('old_password', ''),
            'password' => (string) $this->request->post('password', ''),
            'repass' => (string) $this->request->post('repass', ''),
        ];

        try {
            $this->validate($data, MemberCenterValidate::class . '.password');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        if ($passwordHash !== '' && !SysMember::verifyPassword($data['old_password'], $passwordHash)) {
            return $this->error('原密码输入错误', 1);
        }

        if ($passwordHash !== '' && $data['old_password'] === $data['password']) {
            return $this->error('新密码不能与原密码相同', 1);
        }

        $member->save([
            'password' => SysMember::hashPassword($data['password']),
            'updater' => (string) $member->code,
        ]);

        return $this->success(null, '密码修改成功');
    }

    private function renderWechatResult(string $title, string $message, string $redirect)
    {
        $this->assign('resultTitle', $title);
        $this->assign('resultMessage', $message);
        $this->assign('resultRedirect', $redirect);

        return $this->fetch('login/wechat_result');
    }

    private function buildWechatBindCallbackUrl(): string
    {
        $path = '/index/member/wechatBindCallback';
        $siteDomain = rtrim(trim((string) sys_config('site_domain', '')), '/');
        if ($siteDomain !== '') {
            if (preg_match('#^https?://#i', $siteDomain) !== 1) {
                $siteDomain = $this->request->scheme() . '://' . ltrim($siteDomain, '/');
            }

            return $siteDomain . $path;
        }

        return rtrim($this->request->domain(), '/') . $path;
    }

    private function buildMemberCenterData(SysMember $member): array
    {
        $data = $member->toArray();
        $data['phone_bound'] = trim((string) ($data['phone'] ?? '')) !== '' ? 1 : 0;
        $data['phone_mask'] = $this->maskPhone((string) ($data['phone'] ?? ''));
        $data['email_bound'] = trim((string) ($data['email'] ?? '')) !== '' ? 1 : 0;
        $data['email_mask'] = $this->maskEmail((string) ($data['email'] ?? ''));
        $data['wechat_bound'] = trim((string) ($data['openid_wx'] ?? '')) !== '' ? 1 : 0;
        $data['wechat_openid_mask'] = $this->maskWechatOpenId((string) ($data['openid_wx'] ?? ''));
        $data['binding_items'] = $this->buildBindingItems($data);
        unset($data['openid_wx']);

        return $data;
    }

    private function buildBindingItems(array $data): array
    {
        $phoneBound = (int) ($data['phone_bound'] ?? 0) === 1;
        $emailBound = (int) ($data['email_bound'] ?? 0) === 1;
        $wechatBound = (int) ($data['wechat_bound'] ?? 0) === 1;

        return [
            [
                'key' => 'phone',
                'label' => '手机号',
                'bound' => $phoneBound ? 1 : 0,
                'display' => $phoneBound ? (string) ($data['phone_mask'] ?? '') : '未绑定',
                'tips' => $phoneBound ? '可用于会员登录、接收通知与找回密码。' : '当前未绑定手机号，请先发送短信验证码并完成校验绑定。',
                'action' => 'phone',
            ],
            [
                'key' => 'email',
                'label' => '邮箱',
                'bound' => $emailBound ? 1 : 0,
                'display' => $emailBound ? (string) ($data['email_mask'] ?? '') : '未绑定',
                'tips' => $emailBound ? '可用于接收业务通知与安全提醒。' : '当前未绑定邮箱，请先发送验证码并完成校验绑定。',
                'action' => 'email',
            ],
            [
                'key' => 'wechat',
                'label' => '微信',
                'bound' => $wechatBound ? 1 : 0,
                'display' => $wechatBound ? (string) ($data['wechat_openid_mask'] ?? '') : '未绑定',
                'tips' => $wechatBound ? '已绑定微信，可直接使用微信登录当前会员账号。' : '绑定后可使用微信快捷登录当前会员账号。',
                'action' => 'wechat',
            ],
        ];

        /*
        return [
            [
                'key' => 'phone',
                'label' => '手机号',
                'bound' => $phoneBound ? 1 : 0,
                'display' => $phoneBound ? (string) ($data['phone_mask'] ?? '') : '未绑定',
                'tips' => $phoneBound ? '可用于会员登录、接收通知与找回密码。' : '当前未绑定手机号，请先发送短信验证码并完成校验绑定。',
                'action' => 'phone',
            ],
            [
                'key' => 'email',
                'label' => '邮箱',
                'bound' => $emailBound ? 1 : 0,
                'display' => $emailBound ? (string) ($data['email_mask'] ?? '') : '未绑定',
                'tips' => $emailBound ? '可用于接收业务通知与安全提醒。' : '当前未绑定邮箱，请先发送验证码并完成校验绑定。',
                'action' => 'email',
            ],
            [
                'key' => 'wechat',
                'label' => '微信',
                'bound' => $wechatBound ? 1 : 0,
                'display' => $wechatBound ? (string) ($data['wechat_openid_mask'] ?? '') : '未绑定',
                'tips' => $wechatBound ? '已绑定微信，可直接使用微信登录当前会员账号。' : '绑定后可使用微信快捷登录当前会员账号。',
                'action' => 'wechat',
            ],
            [
                'key' => 'qq',
                'label' => 'QQ 登录',
                'bound' => 0,
                'display' => '暂未接入',
                'tips' => '预留第三方 OAuth 绑定能力，后续可按业务需要接入。',
                'action' => 'none',
            ],
            [
                'key' => 'weibo',
                'label' => '微博登录',
                'bound' => 0,
                'display' => '暂未接入',
                'tips' => '预留第三方 OAuth 绑定能力，后续可按业务需要接入。',
                'action' => 'none',
            ],
        ];
        */
    }

    private function buildEmailBindCacheKey(int $memberId): string
    {
        return self::EMAIL_BIND_CACHE_PREFIX . $memberId;
    }

    private function buildPhoneBindCacheKey(int $memberId): string
    {
        return self::PHONE_BIND_CACHE_PREFIX . $memberId;
    }

    private function generateEmailCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function buildEmailCodeHtml(string $siteName, string $code): string
    {
        $safeSiteName = htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8');
        $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');

        return <<<HTML
<div style="font-family:'Microsoft YaHei',Arial,sans-serif;background:#f6f8fb;padding:32px 0;color:#17324d;">
  <div style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:18px;padding:36px 40px;box-shadow:0 18px 48px rgba(23,50,77,0.08);">
    <h2 style="margin:0 0 14px;font-size:24px;color:#10233b;">{$safeSiteName} 邮箱绑定验证</h2>
    <p style="margin:0 0 22px;line-height:1.8;color:#5b7088;">您正在进行会员邮箱绑定，本次验证码 10 分钟内有效，请勿泄露给他人。</p>
    <div style="padding:18px 22px;border-radius:16px;background:#f3f8ff;border:1px solid #d9e7fb;text-align:center;">
      <span style="display:block;font-size:32px;letter-spacing:8px;font-weight:700;color:#1d4f91;">{$safeCode}</span>
    </div>
    <p style="margin:22px 0 0;font-size:13px;line-height:1.8;color:#7a8da3;">如非本人操作，请忽略本邮件。</p>
  </div>
</div>
HTML;
    }

    private function maskPhone(string $phone): string
    {
        $phone = trim($phone);
        if ($phone === '') {
            return '未绑定';
        }

        $length = strlen($phone);
        if ($length <= 7) {
            return $phone;
        }

        return substr($phone, 0, 3) . '****' . substr($phone, -4);
    }

    private function maskEmail(string $email): string
    {
        $email = trim($email);
        if ($email === '') {
            return '未绑定';
        }

        if (!str_contains($email, '@')) {
            $length = mb_strlen($email, 'UTF-8');
            if ($length <= 2) {
                return $email;
            }

            return mb_substr($email, 0, 1, 'UTF-8') . '***' . mb_substr($email, -1, null, 'UTF-8');
        }

        [$name, $domain] = explode('@', $email, 2);
        $nameLength = mb_strlen($name, 'UTF-8');
        if ($nameLength <= 1) {
            return $name . '***@' . $domain;
        }

        if ($nameLength === 2) {
            return mb_substr($name, 0, 1, 'UTF-8') . '***@' . $domain;
        }

        return mb_substr($name, 0, 1, 'UTF-8') . '***' . mb_substr($name, -1, null, 'UTF-8') . '@' . $domain;
    }

    private function maskWechatOpenId(string $openId): string
    {
        $openId = trim($openId);
        if ($openId === '') {
            return '未绑定';
        }

        $length = strlen($openId);
        if ($length <= 8) {
            return $openId;
        }

        return substr($openId, 0, 4) . str_repeat('*', max(4, $length - 8)) . substr($openId, -4);
    }

    private function buildWechatNickname(array $userInfo, string $openId): string
    {
        $nickname = trim((string) ($userInfo['nickname'] ?? ''));
        if ($nickname === '') {
            $nickname = '微信用户' . substr($openId, -6);
        }

        return mb_substr($nickname, 0, 64, 'UTF-8');
    }

    private function buildWechatAvatar(array $userInfo): string
    {
        $avatar = trim((string) ($userInfo['headimgurl'] ?? ''));

        return mb_substr($avatar, 0, 512, 'UTF-8');
    }
}
