<?php

namespace app\api\controller;

use app\api\ApiController;
use app\common\service\LicenseService;
use think\response\Json;

class License extends ApiController
{
    public function index(): Json
    {
        $license = LicenseService::getAdminInfo();

        return $this->success([
            'status' => $license['status'],
            'domain' => $license['domain'],
            'subject' => $license['subject'],
            'date' => $license['date'],
            'message' => $license['message'],
        ]);
    }
}
