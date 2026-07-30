<?php
declare (strict_types = 1);

namespace app;

use think\App;
use think\exception\ValidateException;
use think\facade\View;
use think\response\Json;
use think\Validate;

/**
 * 控制器基础类
 */
abstract class BaseController
{
    /**
     * Request实例
     * @var \think\Request
     */
    protected $request;

    /**
     * 应用实例
     * @var \think\App
     */
    protected $app;

    /**
     * 是否批量验证
     * @var bool
     */
    protected $batchValidate = false;

    /**
     * 控制器中间件
     * @var array
     */
    protected $middleware = [];

    /**
     * 构造方法
     * @access public
     * @param  App  $app  应用对象
     */
    public function __construct(App $app)
    {
        $this->app     = $app;
        $this->request = $this->app->request;

        // 控制器初始化
        $this->initialize();
    }

    // 初始化
    protected function initialize()
    {}

    /**
     * 验证数据
     * @access protected
     * @param  array        $data     数据
     * @param  string|array $validate 验证器名或者验证规则数组
     * @param  array        $message  提示信息
     * @param  bool         $batch    是否批量验证
     * @return array|string|true
     * @throws ValidateException
     */
    protected function validate(array $data, string|array $validate, array $message = [], bool $batch = false)
    {
        if (is_array($validate)) {
            $v = new Validate();
            $v->rule($validate);
        } else {
            if (strpos($validate, '.')) {
                // 支持场景
                [$validate, $scene] = explode('.', $validate);
            }
            $class = false !== strpos($validate, '\\') ? $validate : $this->app->parseClass('validate', $validate);
            $v     = new $class();
            if (!empty($scene)) {
                $v->scene($scene);
            }
        }

        $v->message($message);

        // 是否批量验证
        if ($batch || $this->batchValidate) {
            $v->batch(true);
        }

        return $v->failException(true)->check($data);
    }

    protected function assign(string|array $vName, $vValue = null)
    {
        View::assign($vName, $vValue);
    }

    protected function fetch(string $tpl = '', array $opts = []) : string
    {
        return View::fetch($tpl, $opts);
    }

    protected function success(mixed $data = null, string $message = 'ok', int $code = 200): Json
    {
        return json([
            'code' => $code,
            'msg' => $message,
            'data' => $data,
        ]);
    }

    protected function pageResult(mixed $data = null, int $count = 0, string $message = 'ok', int $code = 200): Json
    {
        return json([
            'code' => $code,
            'msg' => $message,
            'data' => $data,
            'count' => $count
        ]);
    }

    protected function error(string $message = '', int $code = 500, mixed $data = null): Json
    {
        $message = trim($message);
        if ($message === '') {
            $message = '请求失败，请稍后重试或联系管理员';
        }

        return json([
            'code' => $code,
            'msg' => $message,
            'data' => $data,
        ]);
    }
}
