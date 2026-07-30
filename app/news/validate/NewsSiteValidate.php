<?php

namespace app\news\validate;

use app\news\model\NewsSite;
use app\news\model\NewsTemplate;
use think\Validate;

class NewsSiteValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'site_code' => 'require|max:50|regex:/^[A-Za-z0-9_:-]+$/|checkUniqueSiteCode',
        'site_name' => 'require|max:100',
        'domain' => 'max:255|checkUniqueDomain',
        'template_id' => 'integer|checkTemplateExists',
        'mobile_template_id' => 'integer|checkTemplateExists',
        'status' => 'in:0,1',
        'sort' => 'integer|egt:0',
        'remark' => 'max:500',
    ];

    protected $message = [
        'id.require' => '参数错误',
        'id.integer' => '参数错误',
        'site_code.require' => '站点编码不能为空',
        'site_code.max' => '站点编码长度不能超过50个字符',
        'site_code.regex' => '站点编码只能包含字母、数字、下划线、中横线、冒号',
        'site_name.require' => '站点名称不能为空',
        'site_name.max' => '站点名称长度不能超过100个字符',
        'domain.max' => '绑定域名长度不能超过255个字符',
        'template_id.integer' => 'PC模板参数错误',
        'mobile_template_id.integer' => '移动模板参数错误',
        'status.in' => '状态参数错误',
        'sort.integer' => '排序值必须为整数',
        'sort.egt' => '排序值不能小于0',
        'remark.max' => '备注长度不能超过500个字符',
    ];

    protected $scene = [
        'create' => ['site_code', 'site_name', 'domain', 'template_id', 'mobile_template_id', 'status', 'sort', 'remark'],
        'update' => ['id', 'site_code', 'site_name', 'domain', 'template_id', 'mobile_template_id', 'status', 'sort', 'remark'],
        'detail' => ['id'],
        'delete' => ['id'],
    ];

    protected function checkUniqueSiteCode($value, $rule, array $data): bool|string
    {
        $query = NewsSite::notDeleted()->where('site_code', trim((string) $value));
        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? '站点编码已存在' : true;
    }

    protected function checkUniqueDomain($value, $rule, array $data): bool|string
    {
        $domain = strtolower(trim((string) $value));
        if ($domain === '') {
            return true;
        }

        $query = NewsSite::notDeleted()->where('domain', $domain);
        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? '绑定域名已存在' : true;
    }

    protected function checkTemplateExists($value): bool|string
    {
        $templateId = (int) $value;
        if ($templateId <= 0) {
            return true;
        }

        return NewsTemplate::notDeleted()->where('id', $templateId)->count() > 0
            ? true
            : '模板不存在或已删除';
    }
}
