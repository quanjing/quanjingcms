<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\common\attribute\Permission;
use app\common\service\UploadService;
use think\exception\FileException;
use think\exception\ValidateException;
use think\facade\Log;
use think\file\UploadedFile;
use think\response\Json;

class Upload extends AdminController
{
    #[Permission(['sys.file.image'], mode: 'any')]
    public function image(): Json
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
            $upload = (new UploadService())->upload($file, [
                'scene' => 'image',
                'source_app' => 'admin',
                'uploader' => [
                    'type' => 'admin',
                    'id' => (int) ($this->adminUser['id'] ?? 0),
                    'name' => $this->operator(),
                ],
            ]);
        } catch (FileException|ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        } catch (\Throwable $exception) {
            Log::error('image upload failed: ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString(),
            ]);

            return $this->error($this->buildUploadErrorMessage($exception));
        }

        return $this->success($upload, '上传成功');
    }

    #[Permission(['sys.file.video'], mode: 'any')]
    public function video(): Json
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
            $upload = (new UploadService())->upload($file, [
                'scene' => 'video',
                'source_app' => 'admin',
                'uploader' => [
                    'type' => 'admin',
                    'id' => (int) ($this->adminUser['id'] ?? 0),
                    'name' => $this->operator(),
                ],
            ]);
        } catch (FileException|ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        } catch (\Throwable $exception) {
            Log::error('video upload failed: ' . $exception->getMessage(), [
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
