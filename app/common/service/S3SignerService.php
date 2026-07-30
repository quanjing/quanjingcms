<?php

namespace app\common\service;

use Aws\Exception\AwsException;
use Aws\S3\S3Client;
use think\exception\FileException;
use think\exception\ValidateException;

class S3SignerService
{
    private S3Client $client;
    private string $bucket;
    private string $baseUrl;

    public function __construct(array $config)
    {
        $accessKey = trim((string) ($config['access_key'] ?? ''));
        $secretKey = trim((string) ($config['secret_key'] ?? ''));
        $region = trim((string) ($config['region'] ?? ''));
        $this->bucket = trim((string) ($config['bucket'] ?? ''));
        $endpoint = trim((string) ($config['endpoint'] ?? ''));
        $scheme = strtolower(trim((string) ($config['scheme'] ?? 'https'))) === 'http' ? 'http' : 'https';
        $pathStyle = (bool) ($config['path_style'] ?? false);
        $this->baseUrl = trim((string) ($config['base_url'] ?? ''));

        if ($accessKey === '' || $secretKey === '' || $region === '' || $this->bucket === '' || $endpoint === '') {
            throw new ValidateException('S3 配置不完整，请先在后台完善存储参数');
        }

        $this->client = new S3Client([
            'version' => 'latest',
            'region' => $region,
            'credentials' => [
                'key' => $accessKey,
                'secret' => $secretKey,
            ],
            'endpoint' => preg_match('#^https?://#i', $endpoint) === 1 ? rtrim($endpoint, '/') : $scheme . '://' . rtrim($endpoint, '/'),
            'use_path_style_endpoint' => $pathStyle,
            'signature_version' => 'v4',
        ]);
    }

    public function createPresignedPutObject(string $objectKey, int $expires = 900): array
    {
        $objectKey = $this->normalizeObjectKey($objectKey);
        $expires = max(60, min($expires, 604800));

        $request = $this->client->createPresignedRequest(
            $this->client->getCommand('PutObject', [
                'Bucket' => $this->bucket,
                'Key' => $objectKey,
            ]),
            '+' . $expires . ' seconds'
        );

        return [
            'method' => 'PUT',
            'upload_url' => (string) $request->getUri(),
            'headers' => [],
            'bucket' => $this->bucket,
            'endpoint' => (string) $this->client->getEndpoint(),
            'region' => (string) $this->client->getRegion(),
        ];
    }

    public function uploadObject(string $objectKey, string $filePath, ?string $contentType = null): array
    {
        $objectKey = $this->normalizeObjectKey($objectKey);
        $body = fopen($filePath, 'rb');
        if ($body === false) {
            throw new FileException('无法读取上传文件');
        }

        try {
            $payload = [
                'Bucket' => $this->bucket,
                'Key' => $objectKey,
                'Body' => $body,
            ];
            if ($contentType !== null && trim($contentType) !== '') {
                $payload['ContentType'] = trim($contentType);
            }

            $result = $this->client->putObject($payload);
        } catch (AwsException $exception) {
            throw new FileException('S3 上传失败：' . $this->formatAwsException($exception), 0, $exception);
        } finally {
            fclose($body);
        }

        return [
            'bucket' => $this->bucket,
            'endpoint' => (string) $this->client->getEndpoint(),
            'region' => (string) $this->client->getRegion(),
            'url' => (string) ($result['ObjectURL'] ?? $this->publicUrl($objectKey)),
            'etag' => trim((string) ($result['ETag'] ?? '')),
        ];
    }

    public function publicUrl(string $objectKey, string $baseUrl = ''): string
    {
        $objectKey = $this->normalizeObjectKey($objectKey);
        $baseUrl = trim($baseUrl) !== '' ? trim($baseUrl) : $this->baseUrl;
        if ($baseUrl !== '') {
            return rtrim($baseUrl, '/') . '/' . implode('/', array_map('rawurlencode', explode('/', $objectKey)));
        }

        return (string) $this->client->getObjectUrl($this->bucket, $objectKey);
    }

    private function normalizeObjectKey(string $objectKey): string
    {
        $objectKey = trim(str_replace('\\', '/', $objectKey), '/');
        if ($objectKey === '') {
            throw new ValidateException('对象键不能为空');
        }

        return $objectKey;
    }

    private function formatAwsException(AwsException $exception): string
    {
        $message = trim((string) ($exception->getAwsErrorMessage() ?: $exception->getMessage()));
        $statusCode = (int) $exception->getStatusCode();

        return $statusCode > 0 ? $message . '（HTTP ' . $statusCode . '）' : $message;
    }
}
