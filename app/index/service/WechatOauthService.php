<?php

namespace app\index\service;

use RuntimeException;

class WechatOauthService
{
    private const AUTHORIZE_URL = 'https://open.weixin.qq.com/connect/oauth2/authorize';
    private const ACCESS_TOKEN_URL = 'https://api.weixin.qq.com/sns/oauth2/access_token';
    private const USER_INFO_URL = 'https://api.weixin.qq.com/sns/userinfo';

    private string $appId;
    private string $appSecret;
    private string $scope;

    public function __construct()
    {
        $this->appId = trim((string) sys_config('wechat_appid', ''));
        $this->appSecret = trim((string) sys_config('wechat_appsecret', ''));
        $scope = trim((string) sys_config('wechat_oauth_scope', 'snsapi_userinfo'));
        $this->scope = in_array($scope, ['snsapi_base', 'snsapi_userinfo'], true)
            ? $scope
            : 'snsapi_userinfo';
    }

    public function isEnabled(): bool
    {
        return (int) sys_config('wechat_login_enabled', 0) === 1
            && $this->appId !== ''
            && $this->appSecret !== '';
    }

    public function getScope(): string
    {
        return $this->scope;
    }

    public function buildAuthorizeUrl(string $redirectUri, string $state, ?string $scope = null): string
    {
        $scope = $scope === null || $scope === ''
            ? $this->scope
            : $scope;

        $query = http_build_query([
            'appid' => $this->appId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => $scope,
            'state' => $state,
        ]);

        return self::AUTHORIZE_URL . '?' . $query . '#wechat_redirect';
    }

    public function exchangeCode(string $code): array
    {
        return $this->requestJson(self::ACCESS_TOKEN_URL, [
            'appid' => $this->appId,
            'secret' => $this->appSecret,
            'code' => trim($code),
            'grant_type' => 'authorization_code',
        ]);
    }

    public function fetchUserInfo(string $accessToken, string $openId): array
    {
        return $this->requestJson(self::USER_INFO_URL, [
            'access_token' => trim($accessToken),
            'openid' => trim($openId),
            'lang' => 'zh_CN',
        ]);
    }

    private function requestJson(string $url, array $query): array
    {
        $requestUrl = $url . '?' . http_build_query($query);
        $response = $this->httpGet($requestUrl);
        $decoded = json_decode($response, true);

        if (!is_array($decoded)) {
            throw new RuntimeException('微信接口返回数据解析失败');
        }

        $errorCode = (int) ($decoded['errcode'] ?? 0);
        if ($errorCode !== 0) {
            $message = trim((string) ($decoded['errmsg'] ?? '微信接口调用失败'));
            throw new RuntimeException($message === '' ? '微信接口调用失败' : $message);
        }

        return $decoded;
    }

    private function httpGet(string $url): string
    {
        if (function_exists('curl_init')) {
            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 15,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                ],
            ]);

            $result = curl_exec($ch);
            if ($result === false) {
                $error = curl_error($ch);
                curl_close($ch);
                throw new RuntimeException($error === '' ? '微信接口请求失败' : $error);
            }

            $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($statusCode < 200 || $statusCode >= 300) {
                throw new RuntimeException('微信接口响应异常，HTTP ' . $statusCode);
            }

            return (string) $result;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 15,
                'header' => "Accept: application/json\r\n",
            ],
        ]);

        $result = @file_get_contents($url, false, $context);
        if ($result === false) {
            throw new RuntimeException('微信接口请求失败');
        }

        return (string) $result;
    }
}
