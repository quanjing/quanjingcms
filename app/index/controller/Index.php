<?php

namespace app\index\controller;

use app\news\model\NewsArticle;
use app\news\model\NewsChannel;
use app\news\model\NewsSite;
use app\index\IndexController;
use think\response\Json;

class Index extends IndexController
{
    public function index(): string
    {
        $newsSite = $this->resolveNewsSite();
        $siteId = (int) ($newsSite['id'] ?? 0);
        $channels = $this->loadChannels($siteId);
        $articles = $this->loadArticles($siteId);

        $appItems = $this->buildAppItems($channels, $articles, $newsSite);
        $newsItems = $this->buildNewsItems($articles);
        $heroSlides = $this->buildHeroSlides($appItems, $newsItems, $newsSite);
        $featuredNews = $newsItems[0] ?? [
            'title' => '内容框架与应用矩阵最新动态',
            'summary' => '通过统一首页来承接平台叙事、内容分发与应用入口，是后续扩展多个独立应用时最稳妥的结构。',
            'date' => '-',
            'views' => 0,
            'url' => '/',
        ];
        $newsList = array_slice($newsItems, 1, 5);

        $this->assign([
            'heroSlides' => $heroSlides,
            'topChannels' => array_slice($channels, 0, 5),
            'appItems' => $appItems,
            'newsItems' => $newsItems,
            'featuredNews' => $featuredNews,
            'newsList' => $newsList,
            'announcementItems' => array_slice($newsItems, 0, 3),
            'protocolItems' => $this->buildProtocolItems(),
            'capabilityItems' => $this->buildCapabilityItems(),
            'solutionItems' => $this->buildSolutionItems($appItems),
            'teamBenefitItems' => $this->buildTeamBenefitItems(),
            'workflowSteps' => $this->buildWorkflowSteps(),
            'industryItems' => $this->buildIndustryItems(),
            'enterpriseFeatureItems' => $this->buildEnterpriseFeatureItems(),
            'saasBenefitItems' => $this->buildSaasBenefitItems(),
            'advantageItems' => $this->buildAdvantageItems(),
            'trustedItems' => $this->buildTrustedItems(),
            'partnerItems' => $this->buildPartnerItems(),
            'researchItems' => $this->buildResearchItems($newsItems),
            'footerGroups' => $this->buildFooterGroups(),
            'frameworkUsers' => $this->buildFrameworkUsers(),
            'friendLinks' => $this->buildFriendLinks(),
            'footerInfo' => array_merge(site_footer_info(), $this->buildFooterInfo($newsSite)),
            'newsEntryUrl' => '/',
            'adminEntryUrl' => '/admin/login/index',
            'stats' => [
                'app_count' => count($appItems),
                'article_count' => count($articles),
                'channel_count' => count($channels),
            ],
        ]);

        return $this->fetch();
    }

    public function hello($name = 'ThinkPHP8'): Json
    {
        return $this->success(['a' => 'a']);
    }

    private function resolveNewsSite(): array
    {
        $site = NewsSite::notDeleted()
            ->where('status', 0)
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->find();

        if ($site) {
            return $site->toArray();
        }

        return [
            'id' => 0,
            'site_name' => trim((string) sys_config('site_name', '全景CMS')),
            'remark' => '面向内容管理、多应用扩展与场景化交付的一体化数字框架。',
        ];
    }

    private function loadChannels(int $siteId): array
    {
        $query = NewsChannel::notDeleted()
            ->where('status', 0)
            ->where('is_show', 1)
            ->field([
                'id',
                'site_id',
                'parent_id',
                'name',
                'slug',
                'summary',
                'cover',
                'target',
                'type',
                'sort',
            ])
            ->order('sort', 'asc')
            ->order('id', 'asc');

        if ($siteId > 0) {
            $query->where('site_id', $siteId);
        }

        $channels = $query->select()->toArray();

        foreach ($channels as &$channel) {
            $slug = trim((string) ($channel['slug'] ?? ''));
            $channel['url'] = '/news/index/channel?' . ($slug !== '' ? 'slug=' . urlencode($slug) : 'id=' . (int) $channel['id']);
            $channel['summary'] = trim((string) ($channel['summary'] ?? ''));
            $channel['cover'] = trim((string) ($channel['cover'] ?? ''));
        }
        unset($channel);

        return $channels;
    }

    private function loadArticles(int $siteId): array
    {
        $query = NewsArticle::notDeleted()
            ->where('status', NewsArticle::STATUS_PUBLISHED)
            ->field([
                'id',
                'site_id',
                'channel_id',
                'title',
                'slug',
                'summary',
                'cover',
                'publish_time',
                'view_count',
                'is_recommend',
                'is_top',
            ])
            ->order('is_top', 'desc')
            ->order('is_recommend', 'desc')
            ->order('publish_time', 'desc')
            ->order('id', 'desc')
            ->limit(9);

        if ($siteId > 0) {
            $query->where('site_id', $siteId);
        }

        $articles = $query->select()->toArray();

        foreach ($articles as &$article) {
            $slug = trim((string) ($article['slug'] ?? ''));
            $article['url'] = '/news-detail?' . ($slug !== '' ? 'slug=' . urlencode($slug) : 'id=' . (int) $article['id']);
            $article['summary'] = trim((string) ($article['summary'] ?? ''));
            $article['cover'] = trim((string) ($article['cover'] ?? ''));
            $article['publish_date'] = $this->formatDate((string) ($article['publish_time'] ?? ''));
        }
        unset($article);

        return $articles;
    }

    private function buildAppItems(array $channels, array $articles, array $newsSite): array
    {
        $channelMap = [];
        foreach ($channels as $channel) {
            $channelMap[(int) ($channel['id'] ?? 0)] = $channel;
        }

        $newsHighlights = [];
        foreach ($articles as $article) {
            if (count($newsHighlights) >= 3) {
                break;
            }

            $newsHighlights[] = [
                'title' => (string) ($article['title'] ?? '内容发布'),
                'meta' => (string) (($channelMap[(int) ($article['channel_id'] ?? 0)]['name'] ?? '内容中心')),
            ];
        }

        $primaryChannel = $channels[0] ?? null;
        $secondaryChannel = $channels[1] ?? null;

        return [
            [
                'name' => 'CMS 内容管理应用',
                'tag' => '已上线应用',
                'intro' => '统一管理站点、栏目、文章、模板与会员内容，是当前框架最完整的业务应用。',
                'features' => $newsHighlights ?: [
                    ['title' => '站点与模板分离', 'meta' => '适配多站点与多主题'],
                    ['title' => '栏目内容可扩展', 'meta' => '支持单页、列表、链接模型'],
                    ['title' => '会员与内容打通', 'meta' => '适合企业展示与内容运营'],
                ],
                'url' => '/',
                'action' => '进入 CMS',
                'tone' => 'news',
                'badge' => $primaryChannel['name'] ?? ($newsSite['site_name'] ?? '内容中心'),
            ],
            [
                'name' => 'VR 全景应用',
                'tag' => '规划中',
                'intro' => '面向文旅展示、品牌空间、楼盘样板间与线上展馆的沉浸式全景内容应用。',
                'features' => [
                    ['title' => '全景场景组织', 'meta' => '支持多场景串联与分区导览'],
                    ['title' => '热点与讲解能力', 'meta' => '适配图文、音频与视频讲解'],
                    ['title' => '与 CMS 协同分发', 'meta' => '统一在框架内管理入口与内容'],
                ],
                'url' => $secondaryChannel['url'] ?? '/',
                'action' => '查看框架能力',
                'tone' => 'vr',
                'badge' => 'Immersive',
            ],
            [
                'name' => '博物馆导览牌应用',
                'tag' => '规划中',
                'intro' => '适用于馆内导览牌、展区说明屏、触控查询终端与智慧展陈信息发布。',
                'features' => [
                    ['title' => '导览牌内容编排', 'meta' => '适合展厅、馆藏与动线信息展示'],
                    ['title' => '多终端适配', 'meta' => '兼容横屏、竖屏与触摸交互终端'],
                    ['title' => '可扩展场馆应用矩阵', 'meta' => '后续可继续接入更多行业场景'],
                ],
                'url' => '/',
                'action' => '预约接入',
                'tone' => 'museum',
                'badge' => 'Exhibit',
            ],
        ];
    }

    private function buildNewsItems(array $articles): array
    {
        if (!empty($articles)) {
            return array_map(function (array $article): array {
                return [
                    'title' => (string) ($article['title'] ?? '平台资讯'),
                    'summary' => (string) (($article['summary'] ?? '') !== '' ? $article['summary'] : '查看框架在内容管理、多应用扩展与行业场景落地方面的最新进展。'),
                    'date' => (string) ($article['publish_date'] ?? '-'),
                    'views' => (int) ($article['view_count'] ?? 0),
                    'url' => (string) ($article['url'] ?? '/'),
                ];
            }, array_slice($articles, 0, 6));
        }

        return [
            [
                'title' => '多应用框架首页即将支持更多业务入口',
                'summary' => '框架首页将从单一 CMS 门户升级为统一业务入口，支持内容、VR 与馆内导览等应用扩展。',
                'date' => date('Y-m-d'),
                'views' => 0,
                'url' => '/',
            ],
            [
                'title' => 'CMS 应用作为独立产品模块持续迭代',
                'summary' => '现阶段 CMS 已可独立承担企业站点、资讯运营与内容分发任务，并可与未来应用矩阵协同。',
                'date' => date('Y-m-d'),
                'views' => 0,
                'url' => '/',
            ],
        ];
    }

    private function buildHeroSlides(array $appItems, array $newsItems, array $newsSite): array
    {
        $siteName = trim((string) ($newsSite['site_name'] ?? sys_config('site_name', '全景CMS')));

        return [
            [
                'eyebrow' => 'Framework Portal',
                'title' => $siteName . ' 是一个面向多应用扩展的数字内容框架',
                'desc' => '首页不再只服务 CMS，而是作为整个框架的统一门户，后续可自然接入 VR 全景、博物馆导览牌等更多独立应用。',
                'primary_url' => '/',
                'primary_text' => '立即体验 CMS',
                'secondary_url' => '#apps',
                'secondary_text' => '查看应用矩阵',
                'stat_label' => '当前可见应用',
                'stat_value' => (string) count($appItems),
            ],
            [
                'eyebrow' => 'Application Matrix',
                'title' => '把 CMS 作为成熟应用，把更多场景作为可持续扩展能力',
                'desc' => '通过统一的站点框架、会员体系和内容组织方式，逐步形成适配企业官网、沉浸展示与馆内导览的产品矩阵。',
                'primary_url' => '#news',
                'primary_text' => '查看最新资讯',
                'secondary_url' => '#users',
                'secondary_text' => '了解典型客户',
                'stat_label' => '内容资讯',
                'stat_value' => (string) count($newsItems),
            ],
            [
                'eyebrow' => 'Bright Experience',
                'title' => '明亮、大气、炫丽，但仍保持信息结构清晰和业务转化效率',
                'desc' => '首页视觉采用通透亮色体系、玻璃感卡片与层次化大版式，在舒适观感之上保留强引导和清晰入口。',
                'primary_url' => '#friends',
                'primary_text' => '查看合作生态',
                'secondary_url' => '/index/login/reg',
                'secondary_text' => '注册会员',
                'stat_label' => '会员入口',
                'stat_value' => $this->memberUser ? '已登录' : '开放中',
            ],
        ];
    }

    private function buildFrameworkUsers(): array
    {
        return [
            ['name' => '文旅展馆项目', 'type' => 'Culture', 'desc' => '适合内容展示、场景讲解与活动专题运营。'],
            ['name' => '城市数字展厅', 'type' => 'City', 'desc' => '统一承接资讯更新、专题页面与导览入口。'],
            ['name' => '企业品牌馆', 'type' => 'Brand', 'desc' => '用于品牌叙事、产品资料与案例沉淀。'],
            ['name' => '高校实验室', 'type' => 'Education', 'desc' => '适配研究成果展示、项目动态与资源发布。'],
            ['name' => '政企数字中心', 'type' => 'Gov', 'desc' => '适合政企形象展示、栏目内容维护与多应用整合。'],
            ['name' => '博物馆与纪念馆', 'type' => 'Museum', 'desc' => '可平滑延展到导览牌、馆藏讲解与展区导航。'],
        ];
    }

    private function buildProtocolItems(): array
    {
        return [
            ['name' => 'REST API', 'desc' => '适合站点、前端应用和业务系统快速接入。'],
            ['name' => 'GraphQL', 'desc' => '按需查询内容结构，适合复杂数据聚合场景。'],
            ['name' => '应用扩展', 'desc' => '未来可继续挂接 VR、导览牌和更多行业应用。'],
        ];
    }

    private function buildCapabilityItems(): array
    {
        return [
            ['title' => '内容统一与结构化', 'desc' => '站点、栏目、文章、模型与应用入口统一组织，减少内容孤岛。'],
            ['title' => '多应用扩展能力', 'desc' => 'CMS 是当前成熟应用，后续可平滑接入更多独立业务模块。'],
            ['title' => '高效内容交付', 'desc' => '前台展示、后台管理和内容分发链路清晰，适合持续迭代。'],
            ['title' => '企业级框架底座', 'desc' => '适用于官网、资讯、展厅、导览、沉浸场景等多种数字化项目。'],
        ];
    }

    private function buildSolutionItems(array $appItems): array
    {
        $newsUrl = $appItems[0]['url'] ?? '/';

        return [
            ['title' => '企业官网', 'desc' => '用统一门户承接品牌、产品、案例、资讯与会员入口。', 'url' => $newsUrl],
            ['title' => '内容中台', 'desc' => '整合不同站点和业务内容，形成可统一维护的发布中心。', 'url' => $newsUrl],
            ['title' => 'VR 全景展示', 'desc' => '面向文旅、地产、品牌空间和数字展厅的沉浸式体验应用。', 'url' => '#apps'],
            ['title' => '博物馆导览牌', 'desc' => '适配展馆导览屏、馆藏讲解屏和场内触摸终端。', 'url' => '#apps'],
            ['title' => '多站点运营', 'desc' => '适合一个框架下管理多个业务站点与多个展示入口。', 'url' => $newsUrl],
            ['title' => '行业专题页', 'desc' => '快速构建活动专题、行业专题和场景化宣传页面。', 'url' => '#news'],
        ];
    }

    private function buildTeamBenefitItems(): array
    {
        return [
            ['title' => '内容团队', 'desc' => '更快创建、修改、审核和发布内容，不必每次都依赖技术介入。'],
            ['title' => '业务团队', 'desc' => '把产品、场景、项目和品牌信息统一沉淀，交付节奏更稳定。'],
            ['title' => '开发团队', 'desc' => '在一个清晰的框架底座上继续增加独立应用，而不是重复造站。'],
        ];
    }

    private function buildWorkflowSteps(): array
    {
        return [
            ['step' => '01', 'title' => '定义站点与应用', 'desc' => '明确当前是官网门户、CMS 应用还是未来扩展应用。'],
            ['step' => '02', 'title' => '组织内容模型', 'desc' => '围绕栏目、资讯、产品和场景信息完成结构化组织。'],
            ['step' => '03', 'title' => '录入与管理内容', 'desc' => '通过后台持续录入、维护、更新和运营内容。'],
            ['step' => '04', 'title' => '分发到前台入口', 'desc' => '统一在首页、CMS 和后续应用中完成展示与跳转分发。'],
        ];
    }

    private function buildIndustryItems(): array
    {
        return [
            '文旅',
            '展馆',
            '品牌',
            '教育',
            '政企',
            '博物馆',
            '零售',
            '媒体',
        ];
    }

    private function buildEnterpriseFeatureItems(): array
    {
        return [
            ['title' => '多站点支持', 'desc' => '统一管理多个站点、多个项目和多个展示入口，适合集团化内容运营。'],
            ['title' => '高可用', 'desc' => '支持高并发和可扩展部署，适合业务持续增长后的稳定运行。'],
            ['title' => '数据安全', 'desc' => '通过权限控制、访问控制和隔离机制保护企业数据与敏感信息。'],
            ['title' => '内容合规', 'desc' => '发布流程可控，适合有审校要求、行业规范和合规要求的企业内容管理。'],
        ];
    }

    private function buildSaasBenefitItems(): array
    {
        return [
            ['title' => '低成本', 'desc' => '按需启用与扩展，减少独立部署与重复建设带来的成本。'],
            ['title' => '方便快捷', 'desc' => '快速启动内容平台，无需复杂环境初始化即可进入业务阶段。'],
            ['title' => '持续升级', 'desc' => '后续新增能力和应用时，可以沿用同一套框架和首页门户。'],
        ];
    }

    private function buildAdvantageItems(): array
    {
        return [
            ['title' => '私有化', 'desc' => '可控的数据、系统与功能扩展能力，适合企业级长期建设。'],
            ['title' => '多渠道预览', 'desc' => '网站、应用、导览终端等不同前台可共享同一内容体系。'],
            ['title' => '节约成本', 'desc' => '一套产品框架承载多项目内容，不必为每个场景重复建系统。'],
            ['title' => '本地化支持', 'desc' => '便于结合具体项目场景做定制、交付和后续服务。'],
            ['title' => '高度可定制', 'desc' => '既能延伸 CMS，也能继续发展 VR、导览牌等行业应用。'],
            ['title' => '多项目支持', 'desc' => '适合在企业内部沉淀统一门户与多个业务应用入口。'],
        ];
    }

    private function buildTrustedItems(): array
    {
        return [
            '文旅集团',
            '城市展馆',
            '品牌企业',
            '高校机构',
            '政企单位',
            '数字展厅',
            '内容中心',
            '行业平台',
        ];
    }

    private function buildPartnerItems(): array
    {
        return [
            ['title' => '渠道分销合作伙伴', 'desc' => '共同推动框架在各行业项目中的落地交付。'],
            ['title' => '解决方案合作伙伴', 'desc' => '围绕企业官网、VR、展馆导览等场景联合输出方案。'],
            ['title' => '本地化服务伙伴', 'desc' => '适合本地项目实施、培训与持续运营支持。'],
            ['title' => '技术合作伙伴', 'desc' => '面向应用扩展、接口联动与行业插件生态合作。'],
        ];
    }

    private function buildResearchItems(array $newsItems): array
    {
        $items = [];
        foreach (array_slice($newsItems, 0, 3) as $item) {
            $items[] = [
                'title' => (string) ($item['title'] ?? '研究动态'),
                'date' => (string) ($item['date'] ?? date('Y-m-d')),
                'summary' => (string) ($item['summary'] ?? '围绕内容管理、多应用扩展和行业场景建设的最新观察。'),
                'url' => (string) ($item['url'] ?? '/'),
            ];
        }

        if (empty($items)) {
            $items[] = [
                'title' => '保持对内容管理与多应用框架的持续研究',
                'date' => date('Y-m-d'),
                'summary' => '围绕 CMS、VR 和行业导览应用的产品方向，形成持续的内容与研究输出。',
                'url' => '/',
            ];
        }

        return $items;
    }

    private function buildFooterGroups(): array
    {
        return [
            [
                'title' => '公司',
                'items' => [
                    ['name' => '产品概述', 'url' => '#capability'],
                    ['name' => '为什么选择我们', 'url' => '#solution'],
                    ['name' => '关于我们', 'url' => '#friends'],
                    ['name' => '联系我们', 'url' => '#footer-contact'],
                ],
            ],
            [
                'title' => '解决方案',
                'items' => [
                    ['name' => '企业官网', 'url' => '#solution'],
                    ['name' => '内容中台', 'url' => '#solution'],
                    ['name' => 'VR 全景应用', 'url' => '#apps'],
                    ['name' => '博物馆导览牌', 'url' => '#apps'],
                ],
            ],
            [
                'title' => '文档与动态',
                'items' => [
                    ['name' => '最新资讯', 'url' => '#news'],
                    ['name' => '工作流程', 'url' => '#workflow'],
                    ['name' => '应用矩阵', 'url' => '#apps'],
                    ['name' => '合作伙伴', 'url' => '#friends'],
                ],
            ],
        ];
    }

    private function buildFriendLinks(): array
    {
        return [
            ['name' => 'ThinkPHP', 'url' => 'https://www.thinkphp.cn/'],
            ['name' => 'Layui', 'url' => 'https://www.layui.com/'],
            ['name' => '全景科技', 'url' => '/'],
            ['name' => 'VR 场景解决方案', 'url' => '/'],
            ['name' => '数字展馆生态', 'url' => '/'],
            ['name' => '内容管理实践', 'url' => '/'],
        ];
    }

    private function buildFooterInfo(array $newsSite): array
    {
        $siteFooter = site_footer_info();
        $siteName = trim((string) $siteFooter['logo_text']);
        $description = trim((string) $siteFooter['intro']);

        return [
            'logo_text' => $siteName !== '' ? $siteName : '全景CMS',
            'intro' => $description !== ''
                ? $description
                : '一个以 CMS 为成熟应用核心、以多业务场景扩展为方向的数字内容框架。',
            'contact_phone' => (string) ($siteFooter['contact_phone'] ?? ''),
            'contact_email' => (string) ($siteFooter['contact_email'] ?? ''),
            'address' => (string) ($siteFooter['address'] ?? ''),
            'record_no' => (string) ($siteFooter['record_no'] ?? ''),
            'police_record_no' => (string) ($siteFooter['police_record_no'] ?? ''),
            'copyright' => (string) ($siteFooter['copyright'] ?? ''),
        ];
    }

    private function formatDate(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '-';
        }

        $timestamp = strtotime($value);

        return $timestamp ? date('Y-m-d', $timestamp) : $value;
    }
}
