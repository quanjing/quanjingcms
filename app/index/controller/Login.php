<?php

namespace app\index\controller;

use app\common\service\SmsService;
use app\common\service\SmsVerifyCodeService;
use app\index\IndexController;
use app\index\model\SysMember;
use app\index\service\WechatOauthService;
use app\index\validate\MemberAuthValidate;
use think\exception\ValidateException;
use think\facade\Session;
use think\response\Json;

class Login extends IndexController
{
    private const WECHAT_STATE_KEY = 'member_wechat_oauth_state';
    private const WECHAT_REDIRECT_KEY = 'member_wechat_oauth_redirect';
    private const REGISTER_SMS_CACHE_PREFIX = 'member_register_sms:';
    private const RESET_SMS_CACHE_PREFIX = 'member_reset_sms:';
    private const SMS_EXPIRE = 600;
    private const SMS_SEND_INTERVAL = 60;

    public function index()
    {
        if ($this->getLoginMember()) {
            return redirect('/index/member/index');
        }

        return $this->fetch();
    }

    public function reg()
    {
        if ($this->getLoginMember()) {
            return redirect('/index/member/index');
        }

        return $this->fetch();
    }

    public function forget()
    {
        if ($this->getLoginMember()) {
            return redirect('/index/member/index');
        }

        return $this->fetch();
    }

    public function captcha()
    {
        return captcha();
    }

    public function sendRegisterSmsCode(): Json
    {
        return $this->sendSmsCode('register');
    }

    public function sendResetSmsCode(): Json
    {
        return $this->sendSmsCode('reset');
    }

    public function wechat()
    {
        if ($this->getLoginMember()) {
            return redirect('/index/member/index');
        }

        $service = new WechatOauthService();
        if (!$service->isEnabled()) {
            return $this->renderWechatResult('微信登录未启用', '请先在系统配置中填写微信登录参数。', '/index/login/index');
        }

        if (!$this->isWechatBrowser()) {
            return $this->renderWechatResult('当前环境不支持', '请在微信内打开当前页面后使用微信登录。', '/index/login/index');
        }

        $redirect = $this->normalizeRedirectTarget((string) $this->request->get('redirect', '/index/member/index'));
        $state = md5(uniqid((string) mt_rand(), true));

        Session::set(self::WECHAT_STATE_KEY, $state);
        Session::set(self::WECHAT_REDIRECT_KEY, $redirect);

        $authorizeUrl = $service->buildAuthorizeUrl($this->buildWechatCallbackUrl(), $state);

        return redirect($authorizeUrl);
    }

    public function wechatCallback()
    {
        $service = new WechatOauthService();
        if (!$service->isEnabled()) {
            return $this->renderWechatResult('微信登录未启用', '请先在系统配置中填写微信登录参数。', '/index/login/index');
        }

        $code = trim((string) $this->request->get('code', ''));
        $state = trim((string) $this->request->get('state', ''));
        $expectState = trim((string) Session::get(self::WECHAT_STATE_KEY, ''));
        $redirect = $this->normalizeRedirectTarget((string) Session::get(self::WECHAT_REDIRECT_KEY, '/index/member/index'));

        Session::delete(self::WECHAT_STATE_KEY);
        Session::delete(self::WECHAT_REDIRECT_KEY);

        if ($code === '') {
            return $this->renderWechatResult('微信授权失败', '未获取到微信授权码，请重新发起登录。', '/index/login/index');
        }

        if ($state === '' || $expectState === '' || !hash_equals($expectState, $state)) {
            return $this->renderWechatResult('微信授权已失效', '授权状态校验失败，请重新发起微信登录。', '/index/login/index');
        }

        try {
            $oauthData = $service->exchangeCode($code);
            $openId = trim((string) ($oauthData['openid'] ?? ''));
            if ($openId === '') {
                return $this->renderWechatResult('微信登录失败', '未获取到微信 OpenID。', '/index/login/index');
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

            $member = SysMember::notDeleted()
                ->where('openid_wx', $openId)
                ->field([
                    'id',
                    'code',
                    'nickname',
                    'phone',
                    'email',
                    'avatar',
                    'status',
                    'source',
                    'openid_wx',
                ])
                ->find();

            if (!$member) {
                if ((int) sys_config('wechat_login_auto_register', 1) !== 1) {
                    return $this->renderWechatResult('未绑定会员', '当前微信号尚未绑定会员账号，请先联系管理员处理。', '/index/login/index');
                }

                $memberCode = SysMember::generateCode();
                $nickname = $this->buildWechatNickname($userInfo, $openId);
                $avatar = $this->buildWechatAvatar($userInfo);
                $sex = $this->buildWechatSex($userInfo);

                $newMember = new SysMember();
                $newMember->save([
                    'code' => $memberCode,
                    'nickname' => $nickname,
                    'password' => '',
                    'sex' => $sex,
                    'avatar' => $avatar,
                    'source' => 'wechat',
                    'status' => 0,
                    'openid_wx' => $openId,
                    'register_ip' => (string) $this->request->ip(),
                    'creator' => $memberCode,
                    'updater' => $memberCode,
                ]);

                $member = SysMember::notDeleted()
                    ->where('id', (int) $newMember->id)
                    ->field([
                        'id',
                        'code',
                        'nickname',
                        'phone',
                        'email',
                        'avatar',
                        'status',
                        'source',
                        'openid_wx',
                    ])
                    ->find();
            }

            if (!$member) {
                return $this->renderWechatResult('微信登录失败', '会员账号创建失败，请稍后重试。', '/index/login/index');
            }

            if ((int) $member->status !== 0) {
                return $this->renderWechatResult('账号已停用', '当前微信关联的会员账号已被停用。', '/index/login/index');
            }

            $saveData = [
                'login_ip' => (string) $this->request->ip(),
                'login_time' => date('Y-m-d H:i:s'),
                'updater' => (string) $member->code,
            ];
            if ((string) ($member->avatar ?? '') === '') {
                $avatar = $this->buildWechatAvatar($userInfo);
                if ($avatar !== '') {
                    $saveData['avatar'] = $avatar;
                }
            }
            if ((string) ($member->nickname ?? '') === '') {
                $saveData['nickname'] = $this->buildWechatNickname($userInfo, $openId);
            }
            $member->save($saveData);

            $loginUser = [
                'id' => (int) $member->id,
                'code' => (string) $member->code,
                'nickname' => (string) ($saveData['nickname'] ?? $member->nickname),
                'phone' => (string) ($member->phone ?? ''),
                'email' => (string) ($member->email ?? ''),
                'avatar' => (string) ($saveData['avatar'] ?? $member->avatar ?? ''),
                'status' => (int) $member->status,
                'source' => (string) ($member->source ?? 'wechat'),
                'login_ip' => (string) $saveData['login_ip'],
                'login_time' => (string) $saveData['login_time'],
            ];

            $this->loginSession($loginUser);

            return redirect($redirect);
        } catch (\Throwable $exception) {
            return $this->renderWechatResult('微信登录失败', $exception->getMessage(), '/index/login/index');
        }
    }

    public function submit(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $data = [
            'account' => trim((string) $this->request->post('account', '')),
            'password' => (string) $this->request->post('password', ''),
            'vercode' => trim((string) $this->request->post('vercode', '')),
            'remember' => (string) $this->request->post('remember', ''),
        ];

        try {
            $this->validate($data, MemberAuthValidate::class . '.login');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $member = SysMember::notDeleted()
            ->where(function ($query) use ($data) {
                $query->where('phone', $data['account'])
                    ->whereOr('email', $data['account'])
                    ->whereOr('code', $data['account']);
            })
            ->field([
                'id',
                'code',
                'nickname',
                'phone',
                'email',
                'password',
                'avatar',
                'status',
                'source',
            ])
            ->find();

        if (!$member) {
            return $this->error('账号或密码错误', 401);
        }

        if ((int) $member->status !== 0) {
            return $this->error('账号已被停用', 403);
        }

        $passwordHash = (string) $member->getData('password');
        if (!SysMember::verifyPassword($data['password'], $passwordHash)) {
            return $this->error('账号或密码错误', 401);
        }

        $loginUser = [
            'id' => (int) $member->id,
            'code' => (string) $member->code,
            'nickname' => (string) $member->nickname,
            'phone' => (string) ($member->phone ?? ''),
            'email' => (string) ($member->email ?? ''),
            'avatar' => (string) ($member->avatar ?? ''),
            'status' => (int) $member->status,
            'source' => (string) ($member->source ?? 'web'),
            'login_ip' => (string) $this->request->ip(),
            'login_time' => date('Y-m-d H:i:s'),
        ];

        $saveData = [
            'login_ip' => $loginUser['login_ip'],
            'login_time' => $loginUser['login_time'],
            'updater' => $loginUser['code'],
        ];
        if (SysMember::shouldUpgradePasswordHash($passwordHash)) {
            $saveData['password'] = SysMember::hashPassword($data['password']);
        }
        $member->save($saveData);

        $this->rememberMemberSession($this->shouldRememberFromInput($data['remember']));
        $this->loginSession($loginUser);

        return $this->success([
            'redirect' => '/index/member/index',
            'user' => $loginUser,
        ], '登录成功');
    }

    public function register(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $data = [
            'nickname' => trim((string) $this->request->post('nickname', '')),
            'phone' => trim((string) $this->request->post('phone', '')),
            'sms_code' => trim((string) $this->request->post('sms_code', '')),
            'password' => (string) $this->request->post('password', ''),
            'repass' => (string) $this->request->post('repass', ''),
        ];

        try {
            $this->validate($data, MemberAuthValidate::class . '.register');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $verifyService = new SmsVerifyCodeService();
        $cacheKey = $this->buildSmsCacheKey(self::REGISTER_SMS_CACHE_PREFIX, $data['phone']);
        $checkResult = $verifyService->verifyCode($data['phone'], 'member_register', $cacheKey, $data['sms_code']);
        if ($checkResult !== true) {
            return $this->error($checkResult, 1);
        }

        $code = SysMember::generateCode();
        $member = new SysMember();
        $member->save([
            'code' => $code,
            'nickname' => $data['nickname'],
            'phone' => $data['phone'],
            'password' => SysMember::hashPassword($data['password']),
            'source' => 'web',
            'status' => 0,
            'register_ip' => (string) $this->request->ip(),
            'creator' => $code,
            'updater' => $code,
        ]);

        $loginUser = [
            'id' => (int) $member->id,
            'code' => $code,
            'nickname' => $data['nickname'],
            'phone' => $data['phone'],
            'email' => '',
            'avatar' => '',
            'status' => 0,
            'source' => 'web',
            'login_ip' => '',
            'login_time' => '',
        ];

        $this->loginSession($loginUser);
        $verifyService->clearCode('member_register', $cacheKey, $data['phone']);

        return $this->success([
            'redirect' => '/index/member/index',
            'user' => $loginUser,
        ], '注册成功');
    }

    public function resetPassword(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $data = [
            'phone' => trim((string) $this->request->post('phone', '')),
            'sms_code' => trim((string) $this->request->post('sms_code', '')),
            'password' => (string) $this->request->post('password', ''),
            'repass' => (string) $this->request->post('repass', ''),
        ];

        try {
            $this->validate($data, MemberAuthValidate::class . '.reset');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $verifyService = new SmsVerifyCodeService();
        $cacheKey = $this->buildSmsCacheKey(self::RESET_SMS_CACHE_PREFIX, $data['phone']);
        $checkResult = $verifyService->verifyCode($data['phone'], 'member_reset_password', $cacheKey, $data['sms_code']);
        if ($checkResult !== true) {
            return $this->error($checkResult, 1);
        }

        $member = SysMember::notDeleted()
            ->where('phone', $data['phone'])
            ->field(['id', 'code', 'status'])
            ->find();

        if (!$member) {
            return $this->error('会员不存在', 404);
        }

        if ((int) $member->status !== 0) {
            return $this->error('账号已被停用', 403);
        }

        $member->save([
            'password' => SysMember::hashPassword($data['password']),
            'updater' => (string) $member->code,
        ]);
        $verifyService->clearCode('member_reset_password', $cacheKey, $data['phone']);

        return $this->success([
            'redirect' => '/index/login/index',
        ], '密码重置成功');
    }

    public function logout()
    {
        $this->logoutSession();

        if ($this->request->isAjax() || $this->request->isPost()) {
            return $this->success(['redirect' => '/index/login/index'], '退出成功');
        }

        return redirect('/index/login/index');
    }

    private function renderWechatResult(string $title, string $message, string $redirect)
    {
        $this->assign('resultTitle', $title);
        $this->assign('resultMessage', $message);
        $this->assign('resultRedirect', $this->normalizeRedirectTarget($redirect));
        $this->assign('resultSuccess', false);

        return $this->fetch('login/wechat_result');
    }

    private function sendSmsCode(string $scene): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $data = [
            'phone' => trim((string) $this->request->post('phone', '')),
            'vercode' => trim((string) $this->request->post('vercode', '')),
        ];

        try {
            $this->validate($data, MemberAuthValidate::class . '.sms');
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $memberExists = SysMember::notDeleted()->where('phone', $data['phone'])->count() > 0;
        if ($scene === 'register' && $memberExists) {
            return $this->error('手机号已被注册', 1);
        }

        if ($scene === 'reset' && !$memberExists) {
            return $this->error('该手机号未注册会员', 1);
        }

        $smsService = new SmsService();
        $smsScene = $scene === 'reset' ? 'member_reset_password' : 'member_register';
        $cachePrefix = $scene === 'reset' ? self::RESET_SMS_CACHE_PREFIX : self::REGISTER_SMS_CACHE_PREFIX;
        $cacheKey = $this->buildSmsCacheKey($cachePrefix, $data['phone']);
        try {
            $result = (new SmsVerifyCodeService())->sendCode($data['phone'], $smsScene, $cacheKey, [
                'expire' => self::SMS_EXPIRE,
                'interval' => self::SMS_SEND_INTERVAL,
            ]);
        } catch (\Throwable $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        return $this->success([
            'expire' => (int) ($result['expire'] ?? self::SMS_EXPIRE),
        ], $smsService->successMessage($result));
    }

    private function buildSmsCacheKey(string $prefix, string $phone): string
    {
        return $prefix . $phone;
    }

    private function normalizeRedirectTarget(string $redirect): string
    {
        $redirect = trim($redirect);
        if ($redirect === '' || str_starts_with($redirect, '//')) {
            return '/index/member/index';
        }

        if (preg_match('#^https?://#i', $redirect) === 1) {
            $siteDomain = rtrim(trim((string) sys_config('site_domain', '')), '/');
            $currentDomain = rtrim($this->request->domain(), '/');
            if (
                ($siteDomain !== '' && str_starts_with($redirect, $siteDomain . '/'))
                || str_starts_with($redirect, $currentDomain . '/')
            ) {
                $path = parse_url($redirect, PHP_URL_PATH);
                $query = parse_url($redirect, PHP_URL_QUERY);

                return $path . ($query ? '?' . $query : '');
            }

            return '/index/member/index';
        }

        return str_starts_with($redirect, '/') ? $redirect : '/index/member/index';
    }

    private function buildWechatCallbackUrl(): string
    {
        $path = '/index/login/wechatCallback';
        $siteDomain = rtrim(trim((string) sys_config('site_domain', '')), '/');
        if ($siteDomain !== '') {
            if (preg_match('#^https?://#i', $siteDomain) !== 1) {
                $siteDomain = $this->request->scheme() . '://' . ltrim($siteDomain, '/');
            }

            return $siteDomain . $path;
        }

        return rtrim($this->request->domain(), '/') . $path;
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

    private function buildWechatSex(array $userInfo): int
    {
        $sex = (int) ($userInfo['sex'] ?? 0);

        return in_array($sex, [1, 2], true) ? $sex : 0;
    }

    private function shouldRememberFromInput(string $remember): bool
    {
        return in_array(strtolower(trim($remember)), ['1', 'on', 'true', 'yes'], true);
    }
}
