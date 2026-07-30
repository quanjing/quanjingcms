<?php

namespace app\admin\controller;

use app\admin\AdminController;
use app\common\attribute\Permission;
use app\common\model\SysPayOrder;
use app\common\service\PayService;
use think\exception\ValidateException;
use think\response\Json;

class PayOrder extends AdminController
{
    #[Permission('sys.pay_order.view')]
    public function index()
    {
        return $this->fetch();
    }

    #[Permission('sys.pay_order.view')]
    public function page(): Json
    {
        $page = max(1, input('page/d', 1));
        $limit = min(100, max(1, input('limit/d', 20)));
        $keyword = trim((string) input('keyword/s', ''));
        $driver = trim((string) input('driver/s', ''));
        $status = trim((string) input('status/s', ''));
        $businessType = trim((string) input('business_type/s', ''));
        $dateStart = trim((string) input('date_start/s', ''));
        $dateEnd = trim((string) input('date_end/s', ''));

        $query = SysPayOrder::notDeleted();

        if ($keyword !== '') {
            $query->where(function ($subQuery) use ($keyword) {
                $subQuery->whereLike('out_trade_no', '%' . $keyword . '%')
                    ->whereLike('trade_no', '%' . $keyword . '%', 'OR')
                    ->whereLike('subject', '%' . $keyword . '%', 'OR')
                    ->whereLike('payer_name', '%' . $keyword . '%', 'OR')
                    ->whereLike('business_id', '%' . $keyword . '%', 'OR');
            });
        }

        if ($driver !== '') {
            $query->where('driver', $driver);
        }

        if ($status !== '' && in_array($status, ['0', '1', '2', '3', '4'], true)) {
            $query->where('status', (int) $status);
        }

        if ($businessType !== '') {
            $query->where('business_type', $businessType);
        }

        if ($dateStart !== '') {
            $query->where('create_time', '>=', $dateStart . ' 00:00:00');
        }

        if ($dateEnd !== '') {
            $query->where('create_time', '<=', $dateEnd . ' 23:59:59');
        }

        $count = (clone $query)->count();
        $list = $query
            ->field([
                'id',
                'driver',
                'method',
                'out_trade_no',
                'trade_no',
                'subject',
                'amount_fen',
                'refund_amount_fen',
                'status',
                'status_text',
                'payer_type',
                'payer_id',
                'payer_name',
                'source_app',
                'business_type',
                'business_id',
                'paid_time',
                'refund_time',
                'notify_time',
                'create_time',
            ])
            ->order('id', 'desc')
            ->page($page, $limit)
            ->select()
            ->toArray();

        foreach ($list as &$item) {
            $item['amount'] = number_format(((int) ($item['amount_fen'] ?? 0)) / 100, 2, '.', '');
            $item['refund_amount'] = number_format(((int) ($item['refund_amount_fen'] ?? 0)) / 100, 2, '.', '');
        }
        unset($item);

        return $this->pageResult($list, $count);
    }

    #[Permission('sys.pay_order.view')]
    public function detail(): Json
    {
        $id = input('id/d', 0);

        try {
            $this->validate(['id' => $id], ['id' => 'require|number|gt:0']);
        } catch (ValidateException $exception) {
            return $this->error($exception->getMessage(), 1);
        }

        $row = SysPayOrder::notDeleted()->where('id', $id)->find();
        if (!$row) {
            return $this->error('支付订单不存在', 404);
        }

        $data = $row->toArray();
        $data['amount'] = number_format(((int) ($data['amount_fen'] ?? 0)) / 100, 2, '.', '');
        $data['refund_amount'] = number_format(((int) ($data['refund_amount_fen'] ?? 0)) / 100, 2, '.', '');

        foreach (['channel_request', 'channel_response', 'notify_payload', 'extra'] as $field) {
            $value = trim((string) ($data[$field] ?? ''));
            $data[$field . '_json'] = $this->prettyJson($value);
        }

        return $this->success($data);
    }

    #[Permission('sys.pay_order.sync')]
    public function sync(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $order = SysPayOrder::notDeleted()->find($id);
        if (!$order) {
            return $this->error('支付订单不存在', 404);
        }

        try {
            $result = (new PayService())->sync([
                'driver' => (string) $order->driver,
                'out_trade_no' => (string) $order->out_trade_no,
                'trade_no' => (string) $order->trade_no,
            ]);
        } catch (\Throwable $exception) {
            return $this->error(env('APP_DEBUG', false) ? $exception->getMessage() : '同步支付状态失败', 1);
        }

        return $this->success($result, '同步支付状态成功');
    }

    #[Permission('sys.pay_order.close')]
    public function close(): Json
    {
        if (!$this->request->isPost()) {
            return $this->error('请求方式错误', 405);
        }

        $id = input('id/d', 0);
        $order = SysPayOrder::notDeleted()->find($id);
        if (!$order) {
            return $this->error('支付订单不存在', 404);
        }

        if ((int) $order->status !== SysPayOrder::STATUS_PENDING) {
            return $this->error('仅待支付订单允许关闭', 1);
        }

        try {
            $result = (new PayService())->close([
                'driver' => (string) $order->driver,
                'out_trade_no' => (string) $order->out_trade_no,
                'trade_no' => (string) $order->trade_no,
            ]);
        } catch (\Throwable $exception) {
            return $this->error(env('APP_DEBUG', false) ? $exception->getMessage() : '关闭支付订单失败', 1);
        }

        return $this->success($result, '关闭支付订单成功');
    }

    private function prettyJson(string $value): string
    {
        if ($value === '') {
            return '';
        }

        $decoded = json_decode($value, true);
        if (!is_array($decoded)) {
            return $value;
        }

        $json = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);

        return is_string($json) ? $json : $value;
    }
}
