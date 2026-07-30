<?php

namespace app\index\controller;

use app\common\service\UploadService;
use app\index\IndexController;
use think\exception\FileException;
use think\exception\ValidateException;
use think\facade\Log;
use think\file\UploadedFile;
use think\response\Json;

class Upload extends IndexController
{
    public function image(): Json
    {
        if ($response = $this->requireMemberLogin(true)) {
            return $response;
        }

        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        /** @var UploadedFile|null $file */
        $file = $this->request->file('file');
        if (!$file) {
            return $this->error('请选择要上传的图片', 1);
        }

        try {
            $upload = (new UploadService())->upload($file, [
                'scene' => 'image',
                'source_app' => 'index',
                'uploader' => [
                    'type' => 'member',
                    'id' => (int) ($this->memberUser['id'] ?? 0),
                    'name' => (string) (($this->memberUser['nickname'] ?? '') !== '' ? $this->memberUser['nickname'] : ($this->memberUser['phone'] ?? $this->memberUser['email'] ?? '')),
                ],
            ]);
        } catch (FileException|ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        } catch (\Throwable $exception) {
            Log::error('member image upload failed: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);

            return $this->error($this->buildUploadErrorMessage($exception));
        }

        return $this->success($upload, '上传成功');
    }

    private function buildUploadErrorMessage(\Throwable $exception): string
    {
        if (env('APP_DEBUG', false)) {
            return $exception->getMessage();
        }

        return '上传失败';
    }
}
