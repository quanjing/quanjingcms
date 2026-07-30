<?php

namespace app\common\service;

use RuntimeException;
use think\facade\Cache;

class SmsVerifyCodeService
{
    private const CACHE_PREFIX = 'sms:verify:';
    private const DEFAULT_EXPIRE = 600;
    private const DEFAULT_INTERVAL = 60;
    private const DEFAULT_LENGTH = 6;

    public function sendCode(string $mobile, string $scene, string $bizKey = '', array $options = []): array
    {
        $scene = $this->normalizeScene($scene);
        $bizKey = $this->normalizeBizKey($bizKey, $mobile);
        $expire = max(60, (int) ($options['expire'] ?? self::DEFAULT_EXPIRE));
        $interval = max(0, (int) ($options['interval'] ?? self::DEFAULT_INTERVAL));
        $length = max(4, min(8, (int) ($options['length'] ?? self::DEFAULT_LENGTH)));
        $cacheKey = $this->cacheKey($scene, $bizKey);

        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            $lastSentAt = (int) ($cached['sent_at'] ?? 0);
            if ($lastSentAt > 0 && (time() - $lastSentAt) < $interval) {
                throw new RuntimeException('发送过于频繁，请稍后再试');
            }
        }

        $code = $this->generateCode($length);
        $result = (new SmsService())->sendVerifyCode($mobile, $code, $scene);

        Cache::set($cacheKey, [
            'mobile' => trim($mobile),
            'code' => $code,
            'scene' => $scene,
            'biz_key' => $bizKey,
            'sent_at' => time(),
        ], $expire);

        return [
            'expire' => $expire,
            'scene' => $scene,
            'biz_key' => $bizKey,
            'driver' => (string) ($result['driver'] ?? ''),
            'mock' => !empty($result['mock']),
        ];
    }

    public function verifyCode(string $mobile, string $scene, string $bizKey, string $code): true|string
    {
        $scene = $this->normalizeScene($scene);
        $bizKey = $this->normalizeBizKey($bizKey, $mobile);
        $cacheKey = $this->cacheKey($scene, $bizKey);
        $cached = Cache::get($cacheKey);
        if (!is_array($cached)) {
            return '短信验证码已失效，请重新发送';
        }

        $cachedMobile = trim((string) ($cached['mobile'] ?? ''));
        $cachedCode = trim((string) ($cached['code'] ?? ''));
        if ($cachedMobile === '' || $cachedMobile !== trim($mobile)) {
            return '手机号与短信验证码不匹配';
        }

        if ($cachedCode === '' || !hash_equals($cachedCode, trim($code))) {
            return '短信验证码错误';
        }

        return true;
    }

    public function clearCode(string $scene, string $bizKey, string $mobile = ''): void
    {
        $scene = $this->normalizeScene($scene);
        $bizKey = $this->normalizeBizKey($bizKey, $mobile);

        Cache::delete($this->cacheKey($scene, $bizKey));
    }

    private function cacheKey(string $scene, string $bizKey): string
    {
        return self::CACHE_PREFIX . md5($scene . '|' . $bizKey);
    }

    private function normalizeScene(string $scene): string
    {
        $scene = strtolower(trim($scene));

        return $scene !== '' ? $scene : 'default';
    }

    private function normalizeBizKey(string $bizKey, string $mobile): string
    {
        $bizKey = trim($bizKey);
        if ($bizKey !== '') {
            return $bizKey;
        }

        $mobile = trim($mobile);
        if ($mobile !== '') {
            return $mobile;
        }

        throw new RuntimeException('业务标识不能为空');
    }

    private function generateCode(int $length): string
    {
        $max = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }
}
