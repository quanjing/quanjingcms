<?php

namespace app\common\service;

use app\common\service\sms\CustomSmsDriver;
use app\common\service\sms\EasySmsDriver;
use app\common\service\sms\MockSmsDriver;
use app\common\service\sms\SmsDriverInterface;
use RuntimeException;

class SmsService
{
    private const DRIVER_MOCK = 'mock';
    private const DRIVER_ALIYUN = 'aliyun';
    private const DRIVER_JUHE = 'juhe';
    private const DRIVER_QINIU = 'qiniu';
    private const DRIVER_QCLOUD = 'qcloud';
    private const DRIVER_HUAWEI = 'huawei';
    private const DRIVER_CUSTOM = 'custom';

    private const SCENE_ALIASES = [
        'member_phone_bind' => 'member_bind',
    ];

    private const SCENE_CONFIG = [
        'member_bind' => [
            'template_config' => 'sms_bind_template',
            'template_code_config' => 'sms_bind_template_code',
            'default_content' => '您的验证码为：${code}，10分钟内有效。',
        ],
        'member_register' => [
            'template_config' => 'sms_register_template',
            'template_code_config' => 'sms_register_template_code',
            'default_content' => '您的注册验证码为：${code}，10分钟内有效。',
        ],
        'member_reset_password' => [
            'template_config' => 'sms_reset_template',
            'template_code_config' => 'sms_reset_template_code',
            'default_content' => '您的重置验证码为：${code}，10分钟内有效。',
        ],
        'default' => [
            'template_config' => 'sms_default_template',
            'template_code_config' => 'sms_default_template_code',
            'default_content' => '您的验证码为：${code}，10分钟内有效。',
        ],
    ];

    public function sendVerifyCode(string $mobile, string $code, string $scene = 'member_bind'): array
    {
        return $this->sendSceneMessage($mobile, $scene, [
            'code' => trim($code),
        ]);
    }

    public function sendSceneMessage(string $mobile, string $scene, array $templateParams = [], array $overrides = []): array
    {
        $scene = $this->normalizeScene($scene);
        $sceneConfig = self::SCENE_CONFIG[$scene] ?? self::SCENE_CONFIG['default'];
        $signName = trim((string) ($overrides['sign_name'] ?? $this->signName()));
        $templateCode = trim((string) ($overrides['template_code'] ?? sys_config(
            $sceneConfig['template_code_config'],
            (string) sys_config('sms_default_template_code', '')
        )));

        $contentTemplate = trim((string) ($overrides['content'] ?? sys_config(
            $sceneConfig['template_config'],
            $sceneConfig['default_content']
        )));

        if ($contentTemplate === '') {
            $contentTemplate = $sceneConfig['default_content'];
        }

        $content = $this->renderTemplate($contentTemplate, array_merge($templateParams, [
            'mobile' => trim($mobile),
            'scene' => $scene,
            'sign_name' => $signName,
        ]));

        return $this->send([
            'mobile' => $mobile,
            'scene' => $scene,
            'sign_name' => $signName,
            'template_code' => $templateCode,
            'content' => $content,
            'template_params' => $templateParams,
        ]);
    }

    public function send(array $payload): array
    {
        $mobile = $this->normalizeMobile((string) ($payload['mobile'] ?? ''));
        $scene = $this->normalizeScene((string) ($payload['scene'] ?? 'custom'));
        $signName = trim((string) ($payload['sign_name'] ?? $this->signName()));
        $templateCode = trim((string) ($payload['template_code'] ?? ''));
        $content = trim((string) ($payload['content'] ?? ''));
        $templateParams = $this->normalizeTemplateParams($payload['template_params'] ?? ($payload['params'] ?? []));

        if ($templateCode === '' && $content === '') {
            throw new RuntimeException('短信模板内容不能为空');
        }

        $message = [
            'mobile' => $mobile,
            'scene' => $scene,
            'sign_name' => $signName,
            'template_code' => $templateCode,
            'content' => $content,
            'template_params' => $templateParams,
        ];

        $result = $this->resolveDriver()->send($message, $this->gatewayConfig());

        return array_merge([
            'driver' => $this->driverName(),
            'mobile' => $mobile,
            'scene' => $scene,
            'mock' => $this->isMockDriver(),
        ], $result);
    }

    public function successMessage(array $result = []): string
    {
        return !empty($result['mock'])
            ? '短信已发送（当前为 Mock 模式，请查看日志）'
            : '短信已发送';
    }

    public function isMockDriver(): bool
    {
        return $this->driverName() === self::DRIVER_MOCK;
    }

    public function driverName(): string
    {
        $driver = strtolower(trim((string) sys_config('sms_driver', self::DRIVER_MOCK)));
        $driver = match ($driver) {
            'tencent', 'tencentcloud' => self::DRIVER_QCLOUD,
            default => $driver,
        };

        return in_array($driver, [
            self::DRIVER_MOCK,
            self::DRIVER_ALIYUN,
            self::DRIVER_JUHE,
            self::DRIVER_QINIU,
            self::DRIVER_QCLOUD,
            self::DRIVER_HUAWEI,
            self::DRIVER_CUSTOM,
        ], true) ? $driver : self::DRIVER_MOCK;
    }

    private function resolveDriver(): SmsDriverInterface
    {
        return match ($this->driverName()) {
            self::DRIVER_MOCK => new MockSmsDriver(),
            self::DRIVER_CUSTOM => new CustomSmsDriver(),
            self::DRIVER_ALIYUN,
            self::DRIVER_JUHE,
            self::DRIVER_QINIU,
            self::DRIVER_QCLOUD,
            self::DRIVER_HUAWEI => new EasySmsDriver($this->driverName()),
            default => new MockSmsDriver(),
        };
    }

    private function gatewayConfig(): array
    {
        $huaweiChannels = $this->parseJsonMap((string) sys_config('sms_huawei_channels', ''));
        if (empty($huaweiChannels)) {
            $huaweiChannels = ['default' => ''];
        }

        return [
            'driver' => $this->driverName(),
            'sign_name' => $this->signName(),
            'easy_sms' => [
                'timeout' => 10.0,
                'gateways' => [
                    'aliyun' => [
                        'access_key_id' => trim((string) sys_config('sms_aliyun_access_key_id', '')),
                        'access_key_secret' => trim((string) sys_config('sms_aliyun_access_key_secret', '')),
                        'sign_name' => $this->signName(),
                    ],
                    'juhe' => [
                        'app_key' => trim((string) sys_config('sms_juhe_app_key', '')),
                    ],
                    'qiniu' => [
                        'access_key' => trim((string) sys_config('sms_qiniu_access_key', '')),
                        'secret_key' => trim((string) sys_config('sms_qiniu_secret_key', '')),
                    ],
                    'qcloud' => [
                        'sdk_app_id' => trim((string) sys_config('sms_qcloud_sdk_app_id', '')),
                        'secret_id' => trim((string) sys_config('sms_qcloud_secret_id', '')),
                        'secret_key' => trim((string) sys_config('sms_qcloud_secret_key', '')),
                        'sign_name' => $this->signName(),
                        'region' => trim((string) sys_config('sms_qcloud_region', 'ap-guangzhou')),
                        'endpoint' => trim((string) sys_config('sms_qcloud_endpoint', 'https://sms.tencentcloudapi.com')),
                    ],
                    'huawei' => [
                        'app_key' => trim((string) sys_config('sms_huawei_app_key', '')),
                        'app_secret' => trim((string) sys_config('sms_huawei_app_secret', '')),
                        'from' => $huaweiChannels,
                        'callback' => trim((string) sys_config('sms_huawei_callback', '')),
                        'endpoint' => trim((string) sys_config('sms_huawei_endpoint', 'https://api.rtc.huaweicloud.com:10443')),
                    ],
                ],
            ],
            'custom' => [
                'endpoint' => trim((string) sys_config('sms_custom_endpoint', '')),
                'method' => strtoupper(trim((string) sys_config('sms_custom_method', 'POST'))) ?: 'POST',
                'headers' => trim((string) sys_config('sms_custom_headers', '')),
                'body_template' => (string) sys_config('sms_custom_body_template', ''),
                'success_path' => trim((string) sys_config('sms_custom_success_path', '')),
                'success_value' => trim((string) sys_config('sms_custom_success_value', '')),
                'message_id_path' => trim((string) sys_config('sms_custom_message_id_path', '')),
            ],
        ];
    }

    private function signName(): string
    {
        return trim((string) sys_config('sms_sign_name', ''));
    }

    private function normalizeMobile(string $mobile): string
    {
        $mobile = trim($mobile);
        if (!preg_match('/^1\d{10}$/', $mobile)) {
            throw new RuntimeException('手机号格式不正确');
        }

        return $mobile;
    }

    private function normalizeScene(string $scene): string
    {
        $scene = strtolower(trim($scene));
        if ($scene === '') {
            $scene = 'default';
        }

        return self::SCENE_ALIASES[$scene] ?? $scene;
    }

    private function normalizeTemplateParams(mixed $params): array
    {
        if (is_string($params)) {
            $decoded = json_decode($params, true);
            $params = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($params)) {
            return [];
        }

        $normalized = [];
        foreach ($params as $key => $value) {
            if (is_array($value) || is_object($value)) {
                $normalized[(string) $key] = json_encode($value, JSON_UNESCAPED_UNICODE);
                continue;
            }

            $normalized[(string) $key] = (string) $value;
        }

        return $normalized;
    }

    private function renderTemplate(string $template, array $params): string
    {
        $replacements = [];
        foreach ($params as $key => $value) {
            if (is_array($value) || is_object($value)) {
                continue;
            }

            $replacements['${' . $key . '}'] = (string) $value;
        }

        return strtr($template, $replacements);
    }

    private function parseJsonMap(string $value): array
    {
        $value = trim($value);
        if ($value === '') {
            return [];
        }

        $decoded = json_decode($value, true);
        if (!is_array($decoded)) {
            return [];
        }

        $result = [];
        foreach ($decoded as $key => $item) {
            $mapKey = trim((string) $key);
            $mapValue = trim((string) $item);
            if ($mapKey === '') {
                continue;
            }

            $result[$mapKey] = $mapValue;
        }

        return $result;
    }
}
