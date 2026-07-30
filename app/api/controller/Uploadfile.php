<?php

namespace app\api\controller;

use app\api\ApiController;
use app\common\service\UploadService;
use think\exception\FileException;
use think\exception\ValidateException;
use think\facade\Log;
use think\file\UploadedFile;
use think\response\Json;

class Uploadfile extends ApiController
{
    public function index(): Json
    {
        return $this->success([
            'prepare' => '/api/uploadfile/prepare',
            'upload' => '/api/uploadfile/upload',
            'complete' => '/api/uploadfile/complete',
        ]);
    }

    public function prepare(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $result = (new UploadService())->prepare($this->request->post(), [
                'source_app' => 'api',
                'uploader' => $this->currentUploader(),
            ]);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        } catch (\Throwable $exception) {
            Log::error('api upload prepare failed: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);

            return $this->error($this->buildUploadErrorMessage($exception));
        }

        return $this->success($result, '获取上传参数成功');
    }

    public function upload(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        /** @var UploadedFile|null $file */
        $file = $this->request->file('file');
        if (!$file) {
            return $this->error('请选择上传文件', 1);
        }

        try {
            $result = (new UploadService())->upload($file, [
                'scene' => trim((string) $this->request->post('scene', 'file')),
                'source_app' => 'api',
                'uploader' => $this->currentUploader(),
            ]);
        } catch (FileException|ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        } catch (\Throwable $exception) {
            Log::error('api upload failed: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);

            return $this->error($this->buildUploadErrorMessage($exception));
        }

        return $this->success($result, '上传成功');
    }

    public function complete(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        try {
            $result = (new UploadService())->complete($this->request->post());
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        } catch (\Throwable $exception) {
            Log::error('api upload complete failed: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);

            return $this->error($this->buildUploadErrorMessage($exception));
        }

        return $this->success($result, '文件信息保存成功');
    }

    private function currentUploader(): array
    {
        $admin = function_exists('admin_current_user') ? admin_current_user() : null;
        if (is_array($admin) && !empty($admin)) {
            return [
                'type' => 'admin',
                'id' => (int) ($admin['id'] ?? 0),
                'name' => (string) ($admin['username'] ?? ''),
            ];
        }

        $member = function_exists('member_current_user') ? member_current_user() : null;
        if (is_array($member) && !empty($member)) {
            return [
                'type' => 'member',
                'id' => (int) ($member['id'] ?? 0),
                'name' => (string) (($member['nickname'] ?? '') !== '' ? $member['nickname'] : ($member['phone'] ?? $member['email'] ?? '')),
            ];
        }

        return [
            'type' => 'guest',
            'id' => 0,
            'name' => 'guest',
        ];
    }

    private function buildUploadErrorMessage(\Throwable $exception): string
    {
        if (env('APP_DEBUG', false)) {
            return $exception->getMessage();
        }

        return '上传失败';
    }
}
