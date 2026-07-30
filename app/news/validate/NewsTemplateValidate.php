<?php

namespace app\news\validate;

use app\news\model\NewsSite;
use app\news\model\NewsTemplate;
use app\news\model\NewsTemplatePage;
use think\Validate;

class NewsTemplateValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'site_id' => 'integer|checkSiteExists',
        'name' => 'require|max:100',
        'identifier' => 'require|max:100|regex:/^[A-Za-z0-9_:-]+$/|checkUniqueIdentifier',
        'theme_dir' => 'require|max:200',
        'version' => 'max:30',
        'author' => 'max:100',
        'preview_image' => 'max:500',
        'description' => 'max:500',
        'is_default' => 'in:0,1',
        'status' => 'in:0,1',
        'sort' => 'integer|egt:0',
        'remark' => 'max:500',

        'template_id' => 'require|integer|gt:0|checkTemplateExists',
        'page_code' => 'require|max:50|regex:/^[A-Za-z0-9_:-]+$/|checkUniquePageCode',
        'page_name' => 'require|max:100',
        'page_type' => 'require|in:1,2,3,4,5',
        'route_rule' => 'max:255',
        'file_path' => 'require|max:255',
        'controller' => 'max:100',
        'action' => 'max:100',
        'page_is_default' => 'in:0,1',
        'page_status' => 'in:0,1',
        'page_sort' => 'integer|egt:0',
        'page_remark' => 'max:500',
    ];

    protected $message = [
        'id.require' => '参数错误',
        'id.integer' => '参数错误',
        'site_id.integer' => '站点参数错误',
        'name.require' => '模板名称不能为空',
        'name.max' => '模板名称长度不能超过100个字符',
        'identifier.require' => '模板标识不能为空',
        'identifier.max' => '模板标识长度不能超过100个字符',
        'identifier.regex' => '模板标识只能包含字母、数字、下划线、中横线、冒号',
        'theme_dir.require' => '模板目录不能为空',
        'theme_dir.max' => '模板目录长度不能超过200个字符',
        'version.max' => '模板版本长度不能超过30个字符',
        'author.max' => '模板作者长度不能超过100个字符',
        'preview_image.max' => '预览图地址长度不能超过500个字符',
        'description.max' => '模板说明长度不能超过500个字符',
        'is_default.in' => '默认模板参数错误',
        'status.in' => '状态参数错误',
        'sort.integer' => '排序值必须为整数',
        'sort.egt' => '排序值不能小于0',
        'remark.max' => '备注长度不能超过500个字符',

        'template_id.require' => '模板参数错误',
        'template_id.integer' => '模板参数错误',
        'template_id.gt' => '模板参数错误',
        'page_code.require' => '页面编码不能为空',
        'page_code.max' => '页面编码长度不能超过50个字符',
        'page_code.regex' => '页面编码只能包含字母、数字、下划线、中横线、冒号',
        'page_name.require' => '页面名称不能为空',
        'page_name.max' => '页面名称长度不能超过100个字符',
        'page_type.require' => '页面类型不能为空',
        'page_type.in' => '页面类型参数错误',
        'route_rule.max' => '路由规则长度不能超过255个字符',
        'file_path.require' => '模板文件路径不能为空',
        'file_path.max' => '模板文件路径长度不能超过255个字符',
        'controller.max' => '控制器长度不能超过100个字符',
        'action.max' => '方法长度不能超过100个字符',
        'page_is_default.in' => '默认页参数错误',
        'page_status.in' => '状态参数错误',
        'page_sort.integer' => '排序值必须为整数',
        'page_sort.egt' => '排序值不能小于0',
        'page_remark.max' => '备注长度不能超过500个字符',
    ];

    protected $scene = [
        'create' => ['site_id', 'name', 'identifier', 'theme_dir', 'version', 'author', 'preview_image', 'description', 'is_default', 'status', 'sort', 'remark'],
        'update' => ['id', 'site_id', 'name', 'identifier', 'theme_dir', 'version', 'author', 'preview_image', 'description', 'is_default', 'status', 'sort', 'remark'],
        'detail' => ['id'],
        'delete' => ['id'],
        'activate' => ['id'],
        'pageCreate' => ['template_id', 'page_code', 'page_name', 'page_type', 'route_rule', 'file_path', 'controller', 'action', 'page_is_default', 'page_status', 'page_sort', 'page_remark'],
        'pageUpdate' => ['id', 'template_id', 'page_code', 'page_name', 'page_type', 'route_rule', 'file_path', 'controller', 'action', 'page_is_default', 'page_status', 'page_sort', 'page_remark'],
        'pageDetail' => ['id'],
        'pageDelete' => ['id'],
    ];

    protected function checkSiteExists($value): bool|string
    {
        $siteId = (int) $value;
        if ($siteId <= 0) {
            return true;
        }

        return NewsSite::notDeleted()->where('id', $siteId)->count() > 0
            ? true
            : '站点不存在或已删除';
    }

    protected function checkTemplateExists($value): bool|string
    {
        $templateId = (int) $value;
        if ($templateId <= 0) {
            return '模板参数错误';
        }

        return NewsTemplate::notDeleted()->where('id', $templateId)->count() > 0
            ? true
            : '模板不存在或已删除';
    }

    protected function checkUniqueIdentifier($value, $rule, array $data): bool|string
    {
        $query = NewsTemplate::notDeleted()->where('identifier', trim((string) $value));
        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? '模板标识已存在' : true;
    }

    protected function checkUniquePageCode($value, $rule, array $data): bool|string
    {
        $templateId = (int) ($data['template_id'] ?? 0);
        if ($templateId <= 0) {
            return '模板参数错误';
        }

        $query = NewsTemplatePage::notDeleted()
            ->where('template_id', $templateId)
            ->where('page_code', trim((string) $value));

        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? '页面编码已存在' : true;
    }
}
