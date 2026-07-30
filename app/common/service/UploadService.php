<?php

namespace app\common\service;

use app\common\model\SysUploadFile;
use think\exception\FileException;
use think\exception\ValidateException;
use think\facade\Cache;
use think\file\UploadedFile;

class UploadService
{
    private const DIRECT_UPLOAD_CACHE_PREFIX = 'upload:direct:';

    private const SCENE_DEFAULTS = [
        'image' => ['allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp'], 'max_size_kb' => 5120, 'dir' => 'uploads/image'],
        'video' => ['allowed_extensions' => ['mp4', 'webm', 'ogg', 'mov', 'm4v'], 'max_size_kb' => 51200, 'dir' => 'uploads/video'],
        'file' => ['allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar', '7z', 'mp3', 'wav', 'mp4'], 'max_size_kb' => 20480, 'dir' => 'uploads/file'],
    ];

    private const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/bmp', 'image/webp'];
    private const VIDEO_MIME_TYPES = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime', 'video/x-m4v'];

    public function prepare(array $payload, array $context = []): array
    {
        $scene = $this->normalizeScene((string) ($payload['scene'] ?? 'file'));
        $filename = trim((string) ($payload['filename'] ?? ''));
        if ($filename === '') {
            throw new ValidateException('文件名不能为空');
        }

        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if ($extension === '') {
            throw new ValidateException('文件扩展名不能为空');
        }

        $sceneConfig = $this->sceneConfig($scene);
        $this->assertExtensionAllowed($extension, $sceneConfig['allowed_extensions']);

        $size = max(0, (int) ($payload['size'] ?? 0));
        if ($size > 0 && $size > $sceneConfig['max_size']) {
            throw new ValidateException('文件大小不能超过 ' . $this->humanSizeFromBytes($sceneConfig['max_size']));
        }

        $mimeType = strtolower(trim((string) ($payload['mime'] ?? '')));
        $this->assertSceneMime($scene, $mimeType);

        if ($this->resolveDriver() === 'local') {
            return [
                'driver' => 'local',
                'upload_mode' => 'server',
                'scene' => $scene,
                'field_name' => 'file',
                'upload_url' => '/api/uploadfile/upload',
                'complete_url' => '/api/uploadfile/complete',
                'allowed_extensions' => $sceneConfig['allowed_extensions'],
                'max_size' => $sceneConfig['max_size'],
                'max_size_text' => $this->humanSizeFromBytes($sceneConfig['max_size']),
            ];
        }

        $objectKey = $this->buildObjectKey($sceneConfig['dir'], $extension);
        $signer = new S3SignerService($this->s3Config());
        $prepared = $signer->createPresignedPutObject($objectKey, $this->s3Expires());
        $publicUrl = $signer->publicUrl($objectKey, $this->s3BaseUrl());
        $token = $this->createPendingToken([
            'driver' => 's3',
            'disk' => 's3',
            'scene' => $scene,
            'bucket' => $prepared['bucket'],
            'endpoint' => $prepared['endpoint'],
            'region' => $prepared['region'],
            'object_key' => $objectKey,
            'storage_path' => $objectKey,
            'url' => $publicUrl,
            'original_name' => $filename,
            'name' => pathinfo($objectKey, PATHINFO_BASENAME),
            'extension' => $extension,
            'mime_type' => $mimeType,
            'size' => $size,
            'source_app' => (string) ($context['source_app'] ?? 'api'),
            'uploader' => $this->normalizeUploader($context['uploader'] ?? []),
        ]);

        return [
            'driver' => 's3',
            'upload_mode' => 'direct',
            'scene' => $scene,
            'upload_url' => $prepared['upload_url'],
            'method' => $prepared['method'],
            'headers' => $prepared['headers'],
            'object_key' => $objectKey,
            'url' => $publicUrl,
            'token' => $token,
            'complete' => [
                'url' => '/api/uploadfile/complete',
                'method' => 'POST',
                'payload' => ['token' => $token],
            ],
            'allowed_extensions' => $sceneConfig['allowed_extensions'],
            'max_size' => $sceneConfig['max_size'],
            'max_size_text' => $this->humanSizeFromBytes($sceneConfig['max_size']),
        ];
    }

    public function upload(UploadedFile $file, array $options = []): array
    {
        if (!$file->isValid()) {
            throw new FileException('无效的上传文件');
        }

        $scene = $this->normalizeScene((string) ($options['scene'] ?? 'file'));
        $sceneConfig = $this->sceneConfig($scene);
        $extension = strtolower($file->extension());
        $this->assertExtensionAllowed($extension, $sceneConfig['allowed_extensions']);

        $mimeType = $this->resolveMimeType($file);
        $this->assertUploadedFile($scene, $file, $mimeType);

        $fileSize = (int) $file->getSize();
        if ($fileSize > $sceneConfig['max_size']) {
            throw new FileException('文件大小不能超过 ' . $this->humanSizeFromBytes($sceneConfig['max_size']));
        }

        $uploaded = $this->resolveDriver() === 's3'
            ? $this->relayUploadToS3($file, $sceneConfig['dir'], $extension, $mimeType)
            : $this->storeLocalFile($file, $sceneConfig['dir'], $extension);

        return $this->persistUploadRecord([
            'driver' => $uploaded['driver'],
            'disk' => $uploaded['disk'],
            'bucket' => $uploaded['bucket'],
            'endpoint' => $uploaded['endpoint'],
            'region' => $uploaded['region'],
            'object_key' => $uploaded['object_key'],
            'storage_path' => $uploaded['storage_path'],
            'url' => $uploaded['url'],
            'name' => $uploaded['name'],
            'original_name' => (string) $file->getOriginalName(),
            'extension' => $extension,
            'mime_type' => $mimeType,
            'size' => $fileSize,
            'etag' => $uploaded['etag'],
            'scene' => $scene,
            'source_app' => (string) ($options['source_app'] ?? 'api'),
            'uploader' => $this->normalizeUploader($options['uploader'] ?? []),
        ]);
    }

    public function complete(array $payload): array
    {
        $token = trim((string) ($payload['token'] ?? ''));
        if ($token === '') {
            throw new ValidateException('上传令牌不能为空');
        }

        $pending = Cache::get(self::DIRECT_UPLOAD_CACHE_PREFIX . $token);
        if (!is_array($pending) || empty($pending)) {
            throw new ValidateException('上传凭证已失效，请重新获取');
        }

        Cache::delete(self::DIRECT_UPLOAD_CACHE_PREFIX . $token);

        return $this->persistUploadRecord([
            'driver' => (string) ($pending['driver'] ?? 's3'),
            'disk' => (string) ($pending['disk'] ?? 's3'),
            'bucket' => (string) ($pending['bucket'] ?? ''),
            'endpoint' => (string) ($pending['endpoint'] ?? ''),
            'region' => (string) ($pending['region'] ?? ''),
            'object_key' => (string) ($pending['object_key'] ?? ''),
            'storage_path' => (string) ($pending['storage_path'] ?? ''),
            'url' => (string) ($pending['url'] ?? ''),
            'name' => (string) ($pending['name'] ?? ''),
            'original_name' => (string) ($pending['original_name'] ?? ''),
            'extension' => (string) ($pending['extension'] ?? ''),
            'mime_type' => strtolower(trim((string) ($payload['mime'] ?? ($pending['mime_type'] ?? '')))),
            'size' => max(0, (int) ($payload['size'] ?? ($pending['size'] ?? 0))),
            'etag' => trim((string) ($payload['etag'] ?? '')),
            'scene' => (string) ($pending['scene'] ?? 'file'),
            'source_app' => (string) ($pending['source_app'] ?? 'api'),
            'uploader' => $this->normalizeUploader($pending['uploader'] ?? []),
        ]);
    }

    private function storeLocalFile(UploadedFile $file, string $baseDir, string $extension): array
    {
        $dateDir = date('Ymd');
        $saveName = $this->generateSaveName($extension);
        $relativeDir = trim($baseDir, '/\\') . '/' . $dateDir;
        $targetDir = app()->getRootPath() . 'public' . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativeDir);
        $savedFile = $file->move($targetDir, $saveName);
        $relativePath = $relativeDir . '/' . $savedFile->getFilename();

        return [
            'driver' => 'local',
            'disk' => 'local',
            'bucket' => '',
            'endpoint' => '',
            'region' => '',
            'object_key' => '',
            'storage_path' => $relativePath,
            'url' => $this->localUrl($relativePath),
            'name' => $savedFile->getFilename(),
            'etag' => md5_file($savedFile->getPathname()) ?: '',
        ];
    }

    private function relayUploadToS3(UploadedFile $file, string $baseDir, string $extension, string $mimeType): array
    {
        $objectKey = $this->buildObjectKey($baseDir, $extension);
        $signer = new S3SignerService($this->s3Config());
        $uploaded = $signer->uploadObject($objectKey, $file->getPathname(), $mimeType);
        $publicUrl = $signer->publicUrl($objectKey, $this->s3BaseUrl());

        return [
            'driver' => 's3',
            'disk' => 's3',
            'bucket' => $uploaded['bucket'],
            'endpoint' => $uploaded['endpoint'],
            'region' => $uploaded['region'],
            'object_key' => $objectKey,
            'storage_path' => $objectKey,
            'url' => $publicUrl,
            'name' => pathinfo($objectKey, PATHINFO_BASENAME),
            'etag' => $uploaded['etag'],
        ];
    }

    private function persistUploadRecord(array $payload): array
    {
        $uploader = $this->normalizeUploader($payload['uploader'] ?? []);
        $creator = $uploader['name'] !== '' ? $uploader['name'] : 'system';

        $record = new SysUploadFile();
        $record->save([
            'driver' => (string) ($payload['driver'] ?? 'local'),
            'disk' => (string) ($payload['disk'] ?? ''),
            'bucket' => (string) ($payload['bucket'] ?? ''),
            'region' => (string) ($payload['region'] ?? ''),
            'endpoint' => (string) ($payload['endpoint'] ?? ''),
            'object_key' => (string) ($payload['object_key'] ?? ''),
            'storage_path' => (string) ($payload['storage_path'] ?? ''),
            'url' => (string) ($payload['url'] ?? ''),
            'name' => (string) ($payload['name'] ?? ''),
            'original_name' => (string) ($payload['original_name'] ?? ''),
            'extension' => (string) ($payload['extension'] ?? ''),
            'mime_type' => (string) ($payload['mime_type'] ?? ''),
            'size' => max(0, (int) ($payload['size'] ?? 0)),
            'etag' => (string) ($payload['etag'] ?? ''),
            'scene' => (string) ($payload['scene'] ?? 'file'),
            'uploader_type' => $uploader['type'],
            'uploader_id' => $uploader['id'],
            'source_app' => (string) ($payload['source_app'] ?? 'api'),
            'status' => 0,
            'creator' => $creator,
            'updater' => $creator,
            'deleted' => 0,
        ]);

        return [
            'id' => (int) $record->id,
            'stored' => true,
            'driver' => (string) ($payload['driver'] ?? 'local'),
            'disk' => (string) ($payload['disk'] ?? ''),
            'bucket' => (string) ($payload['bucket'] ?? ''),
            'region' => (string) ($payload['region'] ?? ''),
            'endpoint' => (string) ($payload['endpoint'] ?? ''),
            'object_key' => (string) ($payload['object_key'] ?? ''),
            'path' => (string) ($payload['storage_path'] ?? ''),
            'url' => (string) ($payload['url'] ?? ''),
            'name' => (string) ($payload['original_name'] ?? ''),
            'save_name' => (string) ($payload['name'] ?? ''),
            'ext' => (string) ($payload['extension'] ?? ''),
            'mime' => (string) ($payload['mime_type'] ?? ''),
            'size' => max(0, (int) ($payload['size'] ?? 0)),
            'etag' => (string) ($payload['etag'] ?? ''),
            'scene' => (string) ($payload['scene'] ?? 'file'),
            'source_app' => (string) ($payload['source_app'] ?? 'api'),
        ];
    }

    private function createPendingToken(array $payload): string
    {
        $token = bin2hex(random_bytes(16));
        Cache::set(self::DIRECT_UPLOAD_CACHE_PREFIX . $token, $payload, $this->s3Expires());

        return $token;
    }

    private function normalizeUploader(array $uploader): array
    {
        return [
            'type' => trim((string) ($uploader['type'] ?? 'guest')) ?: 'guest',
            'id' => max(0, (int) ($uploader['id'] ?? 0)),
            'name' => trim((string) ($uploader['name'] ?? '')),
        ];
    }

    private function buildObjectKey(string $baseDir, string $extension): string
    {
        return trim($baseDir, '/\\') . '/' . date('Ymd') . '/' . $this->generateSaveName($extension);
    }

    private function generateSaveName(string $extension): string
    {
        return date('His') . '_' . substr(md5((string) microtime(true) . bin2hex(random_bytes(8))), 0, 12) . '.' . strtolower($extension);
    }

    private function normalizeScene(string $scene): string
    {
        $scene = strtolower(trim($scene));

        return array_key_exists($scene, self::SCENE_DEFAULTS) ? $scene : 'file';
    }

    private function sceneConfig(string $scene): array
    {
        $defaults = self::SCENE_DEFAULTS[$scene] ?? self::SCENE_DEFAULTS['file'];

        return [
            'allowed_extensions' => $this->allowedExtensions('upload_' . $scene . '_exts', $defaults['allowed_extensions']),
            'max_size' => $this->maxSizeBytes('upload_' . $scene . '_max_kb', (int) $defaults['max_size_kb']),
            'dir' => $this->uploadDir('upload_' . $scene . '_dir', $defaults['dir']),
        ];
    }

    private function resolveDriver(): string
    {
        return strtolower(trim((string) sys_config('upload_driver', 'local'))) === 's3' ? 's3' : 'local';
    }

    private function s3Config(): array
    {
        return [
            'access_key' => trim((string) sys_config('upload_s3_access_key', '')),
            'secret_key' => trim((string) sys_config('upload_s3_secret_key', '')),
            'region' => trim((string) sys_config('upload_s3_region', '')),
            'bucket' => trim((string) sys_config('upload_s3_bucket', '')),
            'endpoint' => trim((string) sys_config('upload_s3_endpoint', '')),
            'scheme' => (int) sys_config('upload_s3_use_https', 1) === 1 ? 'https' : 'http',
            'path_style' => (int) sys_config('upload_s3_path_style', 0) === 1,
            'base_url' => trim((string) sys_config('upload_s3_base_url', '')),
        ];
    }

    private function s3Expires(): int
    {
        return max(60, (int) sys_config('upload_s3_expires', 900));
    }

    private function s3BaseUrl(): string
    {
        return trim((string) sys_config('upload_s3_base_url', ''));
    }

    private function allowedExtensions(string $code, array $defaults): array
    {
        $raw = trim((string) sys_config($code, implode('|', $defaults)));
        if ($raw === '') {
            return $defaults;
        }

        $items = preg_split('/[|,\s]+/u', $raw) ?: [];
        $items = array_values(array_unique(array_filter(array_map(static function (string $item): string {
            return strtolower(trim(ltrim($item, '.')));
        }, $items))));

        return empty($items) ? $defaults : $items;
    }

    private function maxSizeBytes(string $code, int $defaultKb): int
    {
        return max(1, (int) sys_config($code, $defaultKb)) * 1024;
    }

    private function uploadDir(string $code, string $default): string
    {
        $dir = trim((string) sys_config($code, $default));
        if ($dir === '') {
            return trim($default, '/\\');
        }

        return trim(str_replace('\\', '/', $dir), '/');
    }

    private function localUrl(string $relativePath): string
    {
        $relativePath = '/' . ltrim(str_replace('\\', '/', $relativePath), '/');
        $siteDomain = rtrim(trim((string) sys_config('site_domain', '')), '/');

        if ($siteDomain !== '' && preg_match('#^https?://#i', $siteDomain) === 1) {
            return $siteDomain . $relativePath;
        }

        return $relativePath;
    }

    private function resolveMimeType(UploadedFile $file): string
    {
        try {
            $mimeType = $file->getMime();
            if (is_string($mimeType) && trim($mimeType) !== '') {
                return strtolower(trim($mimeType));
            }
        } catch (\Throwable) {
        }

        return strtolower(trim((string) $file->getOriginalMime()));
    }

    private function assertUploadedFile(string $scene, UploadedFile $file, string $mimeType): void
    {
        $this->assertSceneMime($scene, $mimeType);

        if ($scene === 'image' && !$this->isValidImageFile($file, $mimeType)) {
            throw new FileException('上传文件不是有效图片');
        }

        if ($scene === 'video' && !$this->isValidVideoFile($file, $mimeType)) {
            throw new FileException('上传文件不是有效视频');
        }
    }

    private function assertSceneMime(string $scene, string $mimeType): void
    {
        if ($mimeType === '') {
            return;
        }

        if ($scene === 'image' && !str_starts_with($mimeType, 'image/')) {
            throw new ValidateException('当前场景仅支持图片文件');
        }

        if ($scene === 'video' && !str_starts_with($mimeType, 'video/')) {
            throw new ValidateException('当前场景仅支持视频文件');
        }
    }

    private function assertExtensionAllowed(string $extension, array $allowedExtensions): void
    {
        if (in_array('*', $allowedExtensions, true)) {
            return;
        }

        if (!in_array(strtolower($extension), $allowedExtensions, true)) {
            throw new ValidateException('仅支持以下扩展名：' . implode('、', $allowedExtensions));
        }
    }

    private function isValidImageFile(UploadedFile $file, string $mimeType): bool
    {
        if (in_array($mimeType, self::IMAGE_MIME_TYPES, true)) {
            return true;
        }

        if ($mimeType !== '' && str_starts_with($mimeType, 'image/')) {
            return true;
        }

        return @getimagesize($file->getPathname()) !== false;
    }

    private function isValidVideoFile(UploadedFile $file, string $mimeType): bool
    {
        if (in_array($mimeType, self::VIDEO_MIME_TYPES, true)) {
            return true;
        }

        if ($mimeType !== '' && str_starts_with($mimeType, 'video/')) {
            return true;
        }

        $originalMime = strtolower(trim((string) $file->getOriginalMime()));

        return $originalMime !== '' && str_starts_with($originalMime, 'video/');
    }

    private function humanSizeFromBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return rtrim(rtrim(number_format($bytes / 1024 / 1024, 2, '.', ''), '0'), '.') . 'MB';
        }

        return (string) max(1, (int) round($bytes / 1024)) . 'KB';
    }
}
