<?php

namespace app\news\taglib;

use think\template\TagLib;

class News extends TagLib
{
    protected $tags = [
        'site' => ['attr' => 'site_id,field,default', 'close' => 0],
        'sites' => ['attr' => 'site_id,status,keyword,limit,page,page_size,order,id,key'],
        'current' => ['attr' => 'type,site_id,channel_id,article_id,field,default,name', 'close' => 0],
        'count' => ['attr' => 'type,site_id,parent_id,channel_id,channel_slug,channel_path,article_id,root_id,scope,recommend,top,related,status,keyword,name', 'close' => 0],
        'pick' => ['attr' => 'type,site_id,parent_id,channel_id,channel_slug,channel_path,slug,path,article_id,root_id,scope,recommend,top,related,status,keyword,field,default,name', 'close' => 0],
        'channel' => ['attr' => 'site_id,parent_id,channel_id,slug,path,scope,type,limit,page,page_size,order,id,key'],
        'article' => ['attr' => 'site_id,channel_id,channel_slug,channel_path,scope,limit,page,page_size,order,recommend,top,related,keyword,id,key'],
        'comment' => ['attr' => 'site_id,article_id,root_id,parent_id,status,limit,page,page_size,order,id,key'],
        'position' => ['attr' => 'site_id,channel_id,article_id,home_title,home_url,id,key'],
        'adjacent' => ['attr' => 'type,site_id,article_id,channel_id,same_channel,field,default,name', 'close' => 0],
        'hot' => ['attr' => 'type,site_id,channel_id,channel_slug,channel_path,scope,limit,page_size,days,order,recommend,top,related,keyword,id,key'],
        'pager' => ['attr' => 'type,site_id,parent_id,channel_id,channel_slug,channel_path,article_id,root_id,scope,recommend,top,related,status,keyword,order,page,page_size,window,base_url,name', 'close' => 0],
    ];

    public function tagSite(array $tag, string $content = ''): string
    {
        return $this->buildValue('site', $tag);
    }

    public function tagSites(array $tag, string $content): string
    {
        return $this->buildLoop('sites', $tag, $content);
    }

    public function tagCurrent(array $tag, string $content = ''): string
    {
        return $this->buildValue('current', $tag);
    }

    public function tagCount(array $tag, string $content = ''): string
    {
        return $this->buildValue('count', $tag);
    }

    public function tagPick(array $tag, string $content = ''): string
    {
        return $this->buildValue('pick', $tag);
    }

    public function tagChannel(array $tag, string $content): string
    {
        return $this->buildLoop('channels', $tag, $content);
    }

    public function tagArticle(array $tag, string $content): string
    {
        return $this->buildLoop('articles', $tag, $content);
    }

    public function tagComment(array $tag, string $content): string
    {
        return $this->buildLoop('comments', $tag, $content);
    }

    public function tagPosition(array $tag, string $content): string
    {
        return $this->buildLoop('position', $tag, $content);
    }

    public function tagAdjacent(array $tag, string $content = ''): string
    {
        return $this->buildValue('adjacent', $tag);
    }

    public function tagPager(array $tag, string $content = ''): string
    {
        return $this->buildValue('pager', $tag);
    }

    protected function buildLoop(string $method, array $tag, string $content): string
    {
        $item = trim((string) ($tag['id'] ?? 'item'));
        $item = $item !== '' ? $item : 'item';
        $key = trim((string) ($tag['key'] ?? 'key'));
        $key = $key !== '' ? $key : 'key';

        unset($tag['id'], $tag['key']);

        $listVar = '$__news_' . preg_replace('/[^a-z0-9_]/i', '_', uniqid($method . '_', true));
        $options = $this->buildOptionsCode($tag);

        $parse = '<?php ' . $listVar . ' = \\app\\news\\support\\TemplateTag::' . $method . '(' . $options . '); ';
        $parse .= 'if (!empty(' . $listVar . ')): foreach (' . $listVar . ' as $' . $key . ' => $' . $item . '): ?>';
        $parse .= '<?php $i = is_int($' . $key . ') || ctype_digit((string) $' . $key . ') ? ((int) $' . $key . ' + 1) : $' . $key . '; ?>';
        $parse .= $content;
        $parse .= '<?php endforeach; endif; ?>';

        return $parse;
    }
    public function tagHot(array $tag, string $content): string
    {
        return $this->buildLoop('hot', $tag, $content);
    }


    protected function buildValue(string $method, array $tag): string
    {
        $name = trim((string) ($tag['name'] ?? ''));
        unset($tag['name']);

        $options = $this->buildOptionsCode($tag);
        $valueCode = '\\app\\news\\support\\TemplateTag::' . $method . '(' . $options . ')';

        if ($name !== '') {
            $name = preg_replace('/[^a-z0-9_]/i', '_', $name) ?: 'newsValue';

            return '<?php $' . $name . ' = ' . $valueCode . '; ?>';
        }

        return '<?php $__news_value = ' . $valueCode . '; if (is_scalar($__news_value) || $__news_value === null) { echo htmlspecialchars((string) $__news_value, ENT_QUOTES, \'UTF-8\'); } ?>';
    }

    protected function buildOptionsCode(array $tag): string
    {
        $items = [];

        foreach ($tag as $name => $value) {
            $items[] = var_export((string) $name, true) . ' => ' . $this->parseValueCode((string) $value);
        }

        return '[' . implode(', ', $items) . ']';
    }

    protected function parseValueCode(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return "''";
        }

        $flag = substr($value, 0, 1);
        if ($flag === '$' || $flag === ':') {
            return $this->autoBuildVar($value);
        }

        if (is_numeric($value)) {
            return $value;
        }

        $lower = strtolower($value);
        if (in_array($lower, ['true', 'false'], true)) {
            return $lower;
        }

        return var_export($value, true);
    }
}
