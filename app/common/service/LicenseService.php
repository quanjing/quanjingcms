<?php

namespace app\common\service;

use JsonException;

class LicenseService
{
    public static function getAdminInfo(): array
    {
        $configCode = trim((string) config('license.config_code', 'system_license_code'));
        $licenseCode = trim((string) sys_config($configCode, ''));

        if ($licenseCode === '') {
            return self::buildInfo('未配置', 'layui-bg-gray', '尚未录入系统授权码。');
        }

        $publicKey = self::resolvePublicKey();
        if ($publicKey === '') {
            return self::buildInfo('待配置公钥', 'layui-bg-orange', '系统授权公钥尚未配置。');
        }

        $payload = self::decryptPayload($licenseCode, $publicKey);
        if ($payload === null) {
            return self::buildInfo('授权码无效', 'layui-bg-red', '授权码无法通过 RSA 公钥校验，请检查授权码和公钥配置。');
        }

        $payload = self::unwrapPayload($payload);
        $info = [
            'domain' => self::readValue($payload, ['domain', 'domains', 'authorized_domain', 'license_domain', '授权域名']),
            'subject' => self::readValue($payload, ['subject', 'licensee', 'authorized_subject', 'license_subject', '授权主体']),
            'date' => self::readValue($payload, ['date', 'license_date', 'authorized_date', 'authorization_date', 'authorized_at', '授权日期']),
        ];

        $complete = $info['domain'] !== '' && $info['subject'] !== '' && $info['date'] !== '';

        return [
            'status' => $complete ? '已授权' : '信息不完整',
            'status_class' => $complete ? 'layui-bg-green' : 'layui-bg-orange',
            'domain' => $info['domain'] !== '' ? $info['domain'] : '-',
            'subject' => $info['subject'] !== '' ? $info['subject'] : '-',
            'date' => $info['date'] !== '' ? $info['date'] : '-',
            'message' => $complete ? '授权信息已通过 RSA 公钥校验。' : '授权码已解密，但缺少完整的授权域名、主体或日期。',
        ];
    }

    private static function resolvePublicKey(): string
    {
        $path = trim((string) config('license.public_key_path', ''));
        if ($path !== '') {
            if (!preg_match('/^(?:[A-Za-z]:[\\\\\/]|[\\\\\/])/', $path)) {
                $path = root_path() . ltrim($path, '/\\');
            }

            if (is_file($path) && is_readable($path)) {
                $key = file_get_contents($path);
                if ($key !== false && trim($key) !== '') {
                    return self::normalizePem($key);
                }
            }
        }

        return self::normalizePem((string) config('license.public_key', ''));
    }

    private static function normalizePem(string $key): string
    {
        return trim(str_replace(['\\r\\n', '\\n', '\\r'], ["\n", "\n", "\r"], $key));
    }

    private static function decryptPayload(string $licenseCode, string $publicKey): ?array
    {
        $encoded = preg_replace('/\\s+/', '', $licenseCode) ?? '';
        if (str_starts_with(strtolower($encoded), 'base64:')) {
            $encoded = substr($encoded, 7);
        }

        $encrypted = base64_decode($encoded, true);
        if ($encrypted === false || $encrypted === '') {
            return null;
        }

        $key = openssl_pkey_get_public($publicKey);
        if ($key === false) {
            return null;
        }

        $details = openssl_pkey_get_details($key);
        $blockSize = (int) (($details['bits'] ?? 0) / 8);
        if ($blockSize <= 0 || strlen($encrypted) % $blockSize !== 0) {
            return null;
        }

        $plainText = '';
        for ($offset = 0, $length = strlen($encrypted); $offset < $length; $offset += $blockSize) {
            $block = substr($encrypted, $offset, $blockSize);
            $decrypted = '';
            if (!openssl_public_decrypt($block, $decrypted, $key, OPENSSL_PKCS1_PADDING)) {
                return null;
            }
            $plainText .= $decrypted;
        }

        try {
            $payload = json_decode($plainText, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        return is_array($payload) ? $payload : null;
    }

    private static function unwrapPayload(array $payload): array
    {
        foreach (['license', 'data', '授权信息'] as $key) {
            if (isset($payload[$key]) && is_array($payload[$key])) {
                return $payload[$key];
            }
        }

        return $payload;
    }

    private static function readValue(array $payload, array $keys): string
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }

            $value = $payload[$key];
            if (is_array($value)) {
                $value = implode(', ', array_map(static fn ($item): string => trim((string) $item), $value));
            }

            $value = trim((string) $value);
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private static function buildInfo(string $status, string $statusClass, string $message): array
    {
        return [
            'status' => $status,
            'status_class' => $statusClass,
            'domain' => '-',
            'subject' => '-',
            'date' => '-',
            'message' => $message,
        ];
    }
}
