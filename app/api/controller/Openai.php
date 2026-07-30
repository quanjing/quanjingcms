<?php

namespace app\api\controller;

use app\api\ApiController;
use think\response\Json;

class Openai extends ApiController
{
    public function index() : Json
    {
        return $this->success(['abc'=>'hello world']);
    }
}
