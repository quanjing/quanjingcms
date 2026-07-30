<?php

namespace app\news\validate;

use app\news\model\NewsChannel;
use app\news\model\NewsSite;
use think\Validate;

class NewsChannelValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'site_id' => 'integer|checkSiteExists',
        'parent_id' => 'integer|egt:0|checkParent',
        'name' => 'require|max:100',
        'code' => 'require|max:50|regex:/^[A-Za-z0-9_:-]+$/|checkUniqueCode',
        'slug' => 'require|max:100|regex:/^[A-Za-z0-9_\-\/]+$/|checkUniqueSlug',
        'path' => 'max:255',
        'type' => 'require|in:1,2,3',
        'target' => 'max:255',
        'list_template' => 'max:100',
        'detail_template' => 'max:100',
        'cover' => 'max:500',
        'summary' => 'max:500',
        'content' => 'max:65535',
        'seo_title' => 'max:200',
        'seo_keywords' => 'max:255',
        'seo_description' => 'max:500',
        'status' => 'in:0,1',
        'is_show' => 'in:0,1',
        'sort' => 'integer|egt:0',
        'remark' => 'max:500',
    ];

    protected $message = [
        'id.require' => '参数错误',
        'id.integer' => '参数错误',
        'site_id.integer' => '站点参数错误',
        'parent_id.integer' => '上级栏目参数错误',
        'parent_id.egt' => '上级栏目参数错误',
        'name.require' => '栏目名称不能为空',
        'name.max' => '栏目名称长度不能超过100个字符',
        'code.require' => '栏目编码不能为空',
        'code.max' => '栏目编码长度不能超过50个字符',
        'code.regex' => '栏目编码只能包含字母、数字、下划线、中横线、冒号',
        'slug.require' => '访问别名不能为空',
        'slug.max' => '访问别名长度不能超过100个字符',
        'slug.regex' => '访问别名只能包含字母、数字、下划线、中横线和斜杠',
        'path.max' => '访问路径长度不能超过255个字符',
        'type.require' => '栏目类型不能为空',
        'type.in' => '栏目类型参数错误',
        'target.max' => '外链地址长度不能超过255个字符',
        'list_template.max' => '列表模板编码长度不能超过100个字符',
        'detail_template.max' => '详情模板编码长度不能超过100个字符',
        'cover.max' => '封面图地址长度不能超过500个字符',
        'summary.max' => '栏目摘要长度不能超过500个字符',
        'content.max' => '单页内容长度超出限制',
        'seo_title.max' => 'SEO 标题长度不能超过200个字符',
        'seo_keywords.max' => 'SEO 关键词长度不能超过255个字符',
        'seo_description.max' => 'SEO 描述长度不能超过500个字符',
        'status.in' => '状态参数错误',
        'is_show.in' => '显示状态参数错误',
        'sort.integer' => '排序值必须为整数',
        'sort.egt' => '排序值不能小于0',
        'remark.max' => '备注长度不能超过500个字符',
    ];

    protected $scene = [
        'create' => ['site_id', 'parent_id', 'name', 'code', 'slug', 'path', 'type', 'target', 'list_template', 'detail_template', 'cover', 'summary', 'content', 'seo_title', 'seo_keywords', 'seo_description', 'status', 'is_show', 'sort', 'remark'],
        'update' => ['id', 'site_id', 'parent_id', 'name', 'code', 'slug', 'path', 'type', 'target', 'list_template', 'detail_template', 'cover', 'summary', 'content', 'seo_title', 'seo_keywords', 'seo_description', 'status', 'is_show', 'sort', 'remark'],
        'detail' => ['id'],
        'delete' => ['id'],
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

    protected function checkParent($value, $rule, array $data): bool|string
    {
        $parentId = (int) $value;
        $id = (int) ($data['id'] ?? 0);
        if ($parentId <= 0) {
            return true;
        }

        if ($id > 0 && $id === $parentId) {
            return '上级栏目不能选择自身';
        }

        return NewsChannel::notDeleted()->where('id', $parentId)->count() > 0
            ? true
            : '上级栏目不存在或已删除';
    }

    protected function checkUniqueCode($value, $rule, array $data): bool|string
    {
        $query = NewsChannel::notDeleted()->where('code', trim((string) $value));
        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? '栏目编码已存在' : true;
    }

    protected function checkUniqueSlug($value, $rule, array $data): bool|string
    {
        $query = NewsChannel::notDeleted()->where('slug', trim((string) $value));
        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? '访问别名已存在' : true;
    }
}
