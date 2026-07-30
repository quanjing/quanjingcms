<?php

namespace app\news\validate;

use app\news\model\NewsArticle;
use app\news\model\NewsChannel;
use app\news\model\NewsTemplate;
use think\Validate;

class NewsArticleValidate extends Validate
{
    protected $rule = [
        'id' => 'require|integer',
        'site_id' => 'integer',
        'channel_id' => 'require|integer|gt:0|checkChannelExists',
        'title' => 'require|max:200',
        'sub_title' => 'max:255',
        'slug' => 'max:150|regex:/^[A-Za-z0-9_\-\/]+$/|checkUniqueSlug',
        'summary' => 'max:1000',
        'cover' => 'max:500',
        'content' => 'require',
        'content_type' => 'in:1,2',
        'source' => 'max:100',
        'source_url' => 'max:500',
        'author' => 'max:100',
        'template_id' => 'integer|checkTemplateExists',
        'sort' => 'integer|egt:0',
        'status' => 'in:0,1,2,3',
        'is_top' => 'in:0,1',
        'is_recommend' => 'in:0,1',
        'allow_comment' => 'in:0,1',
        'publish_time' => 'checkDateTime',
        'expire_time' => 'checkDateTime|checkExpireTime',
        'seo_title' => 'max:200',
        'seo_keywords' => 'max:255',
        'seo_description' => 'max:500',
        'remark' => 'max:500',
    ];

    protected $message = [
        'id.require' => '参数错误',
        'id.integer' => '参数错误',
        'channel_id.require' => '请选择所属栏目',
        'channel_id.integer' => '所属栏目参数错误',
        'channel_id.gt' => '请选择所属栏目',
        'title.require' => '文章标题不能为空',
        'title.max' => '文章标题长度不能超过200个字符',
        'sub_title.max' => '副标题长度不能超过255个字符',
        'slug.max' => '访问别名长度不能超过150个字符',
        'slug.regex' => '访问别名只能包含字母、数字、下划线、中横线和斜杠',
        'summary.max' => '摘要长度不能超过1000个字符',
        'cover.max' => '封面图地址长度不能超过500个字符',
        'content.require' => '文章内容不能为空',
        'content_type.in' => '内容类型参数错误',
        'source.max' => '文章来源长度不能超过100个字符',
        'source_url.max' => '来源链接长度不能超过500个字符',
        'author.max' => '作者名称长度不能超过100个字符',
        'template_id.integer' => '模板参数错误',
        'sort.integer' => '排序值必须为整数',
        'sort.egt' => '排序值不能小于0',
        'status.in' => '状态参数错误',
        'is_top.in' => '置顶状态参数错误',
        'is_recommend.in' => '推荐状态参数错误',
        'allow_comment.in' => '评论状态参数错误',
        'seo_title.max' => 'SEO 标题长度不能超过200个字符',
        'seo_keywords.max' => 'SEO 关键词长度不能超过255个字符',
        'seo_description.max' => 'SEO 描述长度不能超过500个字符',
        'remark.max' => '备注长度不能超过500个字符',
    ];

    protected $scene = [
        'create' => ['site_id', 'channel_id', 'title', 'sub_title', 'slug', 'summary', 'cover', 'content', 'content_type', 'source', 'source_url', 'author', 'template_id', 'sort', 'status', 'is_top', 'is_recommend', 'allow_comment', 'publish_time', 'expire_time', 'seo_title', 'seo_keywords', 'seo_description', 'remark'],
        'update' => ['id', 'site_id', 'channel_id', 'title', 'sub_title', 'slug', 'summary', 'cover', 'content', 'content_type', 'source', 'source_url', 'author', 'template_id', 'sort', 'status', 'is_top', 'is_recommend', 'allow_comment', 'publish_time', 'expire_time', 'seo_title', 'seo_keywords', 'seo_description', 'remark'],
        'detail' => ['id'],
        'delete' => ['id'],
    ];

    protected function checkChannelExists($value): bool|string
    {
        $channelId = (int) $value;
        if ($channelId <= 0) {
            return '请选择所属栏目';
        }

        return NewsChannel::notDeleted()->where('id', $channelId)->count() > 0
            ? true
            : '所属栏目不存在或已删除';
    }

    protected function checkTemplateExists($value): bool|string
    {
        $templateId = (int) $value;
        if ($templateId <= 0) {
            return true;
        }

        return NewsTemplate::notDeleted()->where('id', $templateId)->count() > 0
            ? true
            : '指定模板不存在或已删除';
    }

    protected function checkUniqueSlug($value, $rule, array $data): bool|string
    {
        $slug = trim((string) $value);
        if ($slug === '') {
            return true;
        }

        $query = NewsArticle::notDeleted()->where('slug', $slug);
        if (!empty($data['id'])) {
            $query->where('id', '<>', (int) $data['id']);
        }

        return $query->count() > 0 ? '访问别名已存在' : true;
    }

    protected function checkDateTime($value): bool|string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return true;
        }

        return strtotime($value) === false ? '时间格式错误' : true;
    }

    protected function checkExpireTime($value, $rule, array $data): bool|string
    {
        $expireTime = trim((string) $value);
        $publishTime = trim((string) ($data['publish_time'] ?? ''));

        if ($expireTime === '' || $publishTime === '') {
            return true;
        }

        return strtotime($expireTime) < strtotime($publishTime)
            ? '过期时间不能早于发布时间'
            : true;
    }
}
