-- MySQL dump 10.13  Distrib 8.0.36, for Linux (x86_64)
--
-- Host: localhost    Database: demo_quanjingcms
-- ------------------------------------------------------
-- Server version	8.0.36

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `quanjing_news_article`
--

DROP TABLE IF EXISTS `quanjing_news_article`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_news_article` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '内容ID',
  `site_id` bigint DEFAULT NULL COMMENT '站点ID',
  `title` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '标题',
  `sub_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '副标题',
  `slug` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '访问别名',
  `summary` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '摘要',
  `cover` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '封面图',
  `content` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '正文内容',
  `content_md` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT 'Markdown内容',
  `content_type` tinyint NOT NULL DEFAULT '1' COMMENT '内容类型（1富文本 2Markdown）',
  `source` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '文章来源',
  `source_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '来源链接',
  `author` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '作者名称',
  `template_id` bigint DEFAULT NULL COMMENT '指定详情模板ID',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `channel_id` bigint NOT NULL DEFAULT '0' COMMENT '频道ID',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态（0草稿 1待审 2发布 3下线）',
  `is_top` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否置顶',
  `is_recommend` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否推荐',
  `allow_comment` bit(1) NOT NULL DEFAULT b'1' COMMENT '是否允许评论',
  `view_count` int NOT NULL DEFAULT '0' COMMENT '浏览量',
  `like_count` int NOT NULL DEFAULT '0' COMMENT '点赞数',
  `publish_time` datetime DEFAULT NULL COMMENT '发布时间',
  `expire_time` datetime DEFAULT NULL COMMENT '过期时间',
  `seo_title` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'SEO标题',
  `seo_keywords` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'SEO关键词',
  `seo_description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'SEO描述',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `comment_count` int NOT NULL DEFAULT '0' COMMENT '评论量',
  `user_id` bigint DEFAULT NULL COMMENT '作者ID',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_article_slug` (`slug`),
  KEY `idx_channel_id` (`channel_id`),
  KEY `idx_user_id` (`user_id`),
  KEY `idx_site_id` (`site_id`),
  KEY `idx_template_id` (`template_id`),
  KEY `idx_status_publish_time` (`status`,`publish_time`),
  KEY `idx_top_sort` (`is_top`,`sort`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CMS内容表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_news_article`
--

LOCK TABLES `quanjing_news_article` WRITE;
/*!40000 ALTER TABLE `quanjing_news_article` DISABLE KEYS */;
INSERT INTO `quanjing_news_article` VALUES (1,1,'CMS测试站点上线公告','已发布示例文章','cms','这是一篇已发布的测试文章，用于验证列表、详情、SEO和评论功能。',NULL,'<p>这是CMS模块的已发布测试文章。</p><p>可用于验证后台列表筛选、详情回显、SEO字段和评论统计是否正常。</p>',NULL,1,'system',NULL,'system',1,10,1,2,_binary '',_binary '',_binary '',202,11,'2026-06-17 09:00:00',NULL,'CMS测试站点上线公告','CMS,测试,文章','这是一篇已发布的测试文章，用于验证列表、详情、SEO和评论功能。','TEST:cms-article:launch',3,NULL,'system','2026-06-17 14:19:57','admin','2026-07-30 18:34:53',_binary '\0'),(2,1,'第二季度栏目测试动态','子栏目示例文章','article-20260721160514','这是一篇位于子栏目下的已发布文章，用于验证树形栏目筛选。',NULL,'<p>这篇文章挂在子栏目“公司动态”下。</p><p>主要用于验证树形栏目、文章筛选和评论待审核状态。</p>',NULL,1,'system',NULL,'编辑部',1,20,3,2,_binary '\0',_binary '',_binary '',136,12,'2026-06-17 10:00:00','2026-12-31 23:59:59','第二季度栏目测试动态','CMS,测试,文章','这是一篇位于子栏目下的已发布文章，用于验证树形栏目筛选。','TEST:cms-article:quarterly',0,NULL,'system','2026-06-17 14:19:57','admin','2026-07-24 03:15:31',_binary '\0'),(3,1,'单页草稿测试记录','草稿示例文章','article-20260721160546','这是一篇草稿状态的测试文章，用于验证后台状态筛选功能。本文主要测试CMS系统中草稿状态下的文章编辑、保存、状态筛选等流程，确保后台管理模块能够正确区分并处理不同状态的内容，为正式发布提供稳定支持。',NULL,'<h2>单页草稿测试记录</h2><p>这篇文章保持草稿状态，用于验证后台不同状态的筛选和编辑回显。草稿状态是CMS内容管理中常见的工作流阶段，确保文章在正式发布前可进行多次修改与审核。通过此测试文章，可以检验系统在草稿状态下对内容的保存、编辑、以及按状态筛选的准确性，为后续正式内容的管理提供可靠依据。</p><p>在CMS系统中，草稿状态扮演着至关重要的角色。它允许内容编辑者在提交审核或发布前，对文章进行反复修改和优化，避免因内容错误导致的发布风险。本测试文章旨在验证后台管理模块对草稿状态内容的正确处理能力，包括但不限于：草稿内容的创建、保存时字段完整性检查、编辑回显的准确性、以及按状态筛选功能是否能够精准区分草稿、已发布、已撤回等不同状态的内容。</p><p>为了全面测试草稿状态的工作流程，我们设计了一系列测试场景：</p><ul><li><strong>创建草稿：</strong>新建文章时，默认状态为草稿。测试系统是否能够正确保存草稿内容，并生成唯一的文章ID。</li><li><strong>编辑草稿：</strong>对已保存的草稿进行编辑，修改标题、正文、摘要等字段后再次保存，验证版本更新逻辑与数据一致性。</li><li><strong>状态筛选：</strong>在后台文章列表中，按“草稿”状态筛选，确认仅显示草稿状态的文章，不混杂其他状态内容。</li><li><strong>编辑回显：</strong>打开草稿文章进行编辑时，页面应正确填充之前保存的所有内容，包括富文本、图片、附件等。</li><li><strong>状态转换：</strong>将草稿提交为待审核、或直接发布后，检查状态标识是否更新，并验证筛选功能是否响应变化。</li></ul><p>通过上述测试，我们能够有效评估CMS系统在草稿管理方面的稳定性和可靠性。如果测试过程中发现任何异常，例如状态筛选不准确、编辑回显缺失内容、或草稿保存失败等问题，应及时记录并反馈开发团队进行修复。只有确保草稿状态管理无漏洞，才能保障正式发布内容的品质，降低运营风险。本测试文章作为草稿示例，将持续用于后台功能的回归测试中。</p><p>最终，本测试记录将作为CMS系统质量保障的重要文档，为后续版本迭代提供参考。建议运营团队在每次系统升级后，使用此草稿文章进行快速验证，确保草稿相关功能未受影响。通过持续的测试与优化，让CMS内容管理更加高效、稳定。</p>',NULL,1,'system',NULL,'测试作者',1,30,2,0,_binary '\0',_binary '\0',_binary '\0',130,13,NULL,NULL,'单页草稿测试记录','CMS,测试,文章','这是一篇草稿状态的测试文章，用于验证后台状态筛选。','TEST:cms-article:draft',0,NULL,'system','2026-06-17 14:19:57','admin','2026-07-21 16:05:47',_binary '\0');
/*!40000 ALTER TABLE `quanjing_news_article` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_news_channel`
--

DROP TABLE IF EXISTS `quanjing_news_channel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_news_channel` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '频道ID',
  `site_id` bigint DEFAULT NULL COMMENT '站点ID',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '频道名称',
  `parent_id` bigint NOT NULL DEFAULT '0' COMMENT '父级频道ID',
  `code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '频道编码',
  `slug` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '访问别名',
  `path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '访问路径',
  `type` tinyint NOT NULL DEFAULT '1' COMMENT '频道类型（1列表 2单页 3外链）',
  `target` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '外链地址',
  `list_template` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '列表模板编码',
  `detail_template` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '详情模板编码',
  `cover` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '封面图',
  `summary` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '频道摘要',
  `content` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '单页内容',
  `seo_title` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'SEO标题',
  `seo_keywords` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'SEO关键词',
  `seo_description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'SEO描述',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态（0启用 1停用）',
  `is_show` bit(1) NOT NULL DEFAULT b'1' COMMENT '是否显示',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_channel_code` (`code`),
  UNIQUE KEY `uk_channel_slug` (`slug`),
  KEY `idx_site_id` (`site_id`),
  KEY `idx_parent_id` (`parent_id`),
  KEY `idx_status_show_sort` (`status`,`is_show`,`sort`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CMS频道表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_news_channel`
--

LOCK TABLES `quanjing_news_channel` WRITE;
/*!40000 ALTER TABLE `quanjing_news_channel` DISABLE KEYS */;
INSERT INTO `quanjing_news_channel` VALUES (1,NULL,'新闻资讯',0,'news-list','news-list','/news-list',1,NULL,'list','detail',NULL,'用于CMS列表、筛选和详情联调的新闻资讯栏目',NULL,'CMS新闻资讯','CMS,新闻,资讯','CMS新闻资讯栏目',10,0,_binary '','TEST:cms-channel:news','system','2026-06-17 14:19:57','admin','2026-07-21 13:55:08',_binary '\0'),(2,NULL,'测试单页',0,'page-about','page-about','/page-test',2,NULL,'about','about',NULL,'用于CMS单页内容展示联调的测试栏目','<p>这是一个用于CMS单页展示测试的示例栏目内容。</p><p>可用于验证后台编辑、详情回显和前台渲染。</p>','CMS测试单页','CMS,测试,单页','CMS测试单页栏目',20,0,_binary '','TEST:cms-channel:about','system','2026-06-17 14:19:57','admin','2026-07-21 13:55:24',_binary '\0'),(3,1,'公司动态',1,'cms_test_news_company','cms-test-news-company','/cms-test-news/company',1,NULL,'list','detail',NULL,'用于测试树形栏目和子栏目筛选的示例子栏目',NULL,'CMS测试公司动态','CMS,测试,公司动态','CMS测试资讯子栏目',30,0,_binary '','TEST:cms-channel:company','system','2026-06-17 14:19:57','system','2026-06-17 14:22:39',_binary '\0');
/*!40000 ALTER TABLE `quanjing_news_channel` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_news_comments`
--

DROP TABLE IF EXISTS `quanjing_news_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_news_comments` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '评论ID',
  `site_id` bigint DEFAULT NULL COMMENT '站点ID',
  `article_id` bigint NOT NULL DEFAULT '0' COMMENT '内容ID',
  `root_id` bigint NOT NULL DEFAULT '0' COMMENT '根评论ID',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '评论内容',
  `parent_id` bigint NOT NULL DEFAULT '0' COMMENT '父评论ID',
  `member_id` bigint NOT NULL DEFAULT '0' COMMENT '评论会员ID',
  `reply_member_id` bigint DEFAULT NULL COMMENT '回复目标会员ID',
  `nickname` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '评论昵称',
  `avatar` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '评论头像',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态（0待审 1通过 2驳回 3隐藏）',
  `ip` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '评论IP',
  `user_agent` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '浏览器信息',
  `like_count` int NOT NULL DEFAULT '0' COMMENT '点赞数',
  `audit_time` datetime DEFAULT NULL COMMENT '审核时间',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`),
  KEY `idx_article_id` (`article_id`),
  KEY `idx_parent_id` (`parent_id`),
  KEY `idx_member_id` (`member_id`),
  KEY `idx_site_id` (`site_id`),
  KEY `idx_root_id` (`root_id`),
  KEY `idx_reply_member_id` (`reply_member_id`),
  KEY `idx_status_create_time` (`status`,`create_time`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CMS评论表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_news_comments`
--

LOCK TABLES `quanjing_news_comments` WRITE;
/*!40000 ALTER TABLE `quanjing_news_comments` DISABLE KEYS */;
INSERT INTO `quanjing_news_comments` VALUES (1,1,1,0,'这是一条已审核通过的根评论，用于验证评论展示和统计。',0,2,NULL,'测试会员甲',NULL,1,'127.0.0.1','seed-script',3,'2026-06-17 09:40:00','TEST:cms-comment:root-approved','system','2026-06-17 14:19:57','system','2026-06-17 14:22:39',_binary '\0'),(2,1,1,1,'这是一条已审核通过的回复评论，用于验证评论层级关系。',1,3,2,'测试会员乙',NULL,1,'127.0.0.2','seed-script',1,'2026-06-17 09:45:00','TEST:cms-comment:reply-approved','system','2026-06-17 14:19:57','system','2026-06-17 14:22:39',_binary '\0'),(3,1,2,0,'这是一条待审核评论，用于验证评论状态筛选。',0,3,NULL,'测试会员乙',NULL,0,'127.0.0.3','seed-script',0,NULL,'TEST:cms-comment:pending','system','2026-06-17 14:19:57','system','2026-06-17 14:22:39',_binary '\0'),(4,1,1,0,'66565',0,1,0,'学会感恩','/uploads/image/20260616/142633_9b099f39d005.jpg',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36 Edg/149.0.0.0',0,NULL,NULL,'学会感恩','2026-06-29 18:29:52','学会感恩','2026-06-29 18:29:52',_binary '\0');
/*!40000 ALTER TABLE `quanjing_news_comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_news_site`
--

DROP TABLE IF EXISTS `quanjing_news_site`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_news_site` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '站点ID',
  `site_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'default' COMMENT '站点编码',
  `site_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '站点名称',
  `domain` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '站点域名',
  `template_id` bigint DEFAULT NULL COMMENT '当前启用模板ID',
  `mobile_template_id` bigint DEFAULT NULL COMMENT '移动端模板ID',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态（0启用 1停用）',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_site_code` (`site_code`),
  KEY `idx_template_id` (`template_id`),
  KEY `idx_mobile_template_id` (`mobile_template_id`),
  KEY `idx_status_deleted` (`status`,`deleted`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CMS站点表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_news_site`
--

LOCK TABLES `quanjing_news_site` WRITE;
/*!40000 ALTER TABLE `quanjing_news_site` DISABLE KEYS */;
INSERT INTO `quanjing_news_site` VALUES (1,'default_site','全景CMS','quanjingcms.com',1,1,0,9000,NULL,'system','2026-06-17 14:19:57','admin','2026-06-29 09:33:20',_binary '\0');
/*!40000 ALTER TABLE `quanjing_news_site` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_news_template`
--

DROP TABLE IF EXISTS `quanjing_news_template`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_news_template` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '模板ID',
  `site_id` bigint DEFAULT NULL COMMENT '所属站点ID',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '模板名称',
  `identifier` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '模板标识',
  `theme_dir` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '模板目录',
  `version` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '模板版本',
  `author` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '模板作者',
  `preview_image` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '预览图',
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '模板说明',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `path` varchar(256) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '模板路径',
  `thumbnail` varchar(256) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '缩略图路径',
  `is_default` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否默认模板',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态（0启用 1停用）',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_identifier` (`identifier`),
  KEY `idx_site_id` (`site_id`),
  KEY `idx_status_deleted` (`status`,`deleted`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CMS模板表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_news_template`
--

LOCK TABLES `quanjing_news_template` WRITE;
/*!40000 ALTER TABLE `quanjing_news_template` DISABLE KEYS */;
INSERT INTO `quanjing_news_template` VALUES (1,1,'CMS默认模板','news_default_theme','news_default_theme','1.0.0','system',NULL,NULL,NULL,NULL,NULL,_binary '\0',0,9000,'system','2026-06-17 14:19:57','admin','2026-07-21 16:22:53',_binary '\0');
/*!40000 ALTER TABLE `quanjing_news_template` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_news_template_pages`
--

DROP TABLE IF EXISTS `quanjing_news_template_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_news_template_pages` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '模板页面ID',
  `template_id` bigint NOT NULL DEFAULT '0' COMMENT '模板ID',
  `page_code` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '页面编码',
  `page_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '页面名称',
  `page_type` tinyint NOT NULL DEFAULT '1' COMMENT '页面类型（1首页 2列表 3详情 4单页 5自定义）',
  `route_rule` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '路由规则',
  `file_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '模板文件路径',
  `controller` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '控制器',
  `action` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '方法',
  `is_default` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否默认页',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态（0启用 1停用）',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_template_page_code` (`template_id`,`page_code`),
  KEY `idx_template_id` (`template_id`),
  KEY `idx_page_type` (`page_type`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='CMS模板页面表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_news_template_pages`
--

LOCK TABLES `quanjing_news_template_pages` WRITE;
/*!40000 ALTER TABLE `quanjing_news_template_pages` DISABLE KEYS */;
INSERT INTO `quanjing_news_template_pages` VALUES (1,1,'index','首页',1,'/','index/index.html','Index','index',_binary '',0,10,'TEST:cms-template-page:index','system','2026-06-17 14:19:57','system','2026-06-17 14:22:39',_binary '\0'),(2,1,'list','列表页',2,'/list/:slug','article/list.html','Article','list',_binary '\0',0,20,'TEST:cms-template-page:list','system','2026-06-17 14:19:57','system','2026-06-17 14:22:39',_binary '\0'),(3,1,'detail','详情页',3,'/detail/:slug','article/detail.html','Article','detail',_binary '\0',0,30,'TEST:cms-template-page:detail','system','2026-06-17 14:19:57','system','2026-06-17 14:22:39',_binary '\0'),(4,1,'about','单页介绍',4,'/about','page/about.html','Page','about',_binary '\0',0,40,'TEST:cms-template-page:about','system','2026-06-17 14:19:57','system','2026-06-17 14:22:39',_binary '\0');
/*!40000 ALTER TABLE `quanjing_news_template_pages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_addons`
--

DROP TABLE IF EXISTS `quanjing_sys_addons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_addons` (
  `id` int NOT NULL AUTO_INCREMENT,
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='应用管理表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_addons`
--

LOCK TABLES `quanjing_sys_addons` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_addons` DISABLE KEYS */;
/*!40000 ALTER TABLE `quanjing_sys_addons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_config`
--

DROP TABLE IF EXISTS `quanjing_sys_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_config` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '配置ID',
  `code` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '配置编码',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '配置名称',
  `type` tinyint NOT NULL DEFAULT '1' COMMENT '配置类型 1文本 2多行文本 3数字 4开关 5下拉 6密码',
  `extra` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '扩展配置',
  `value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '配置值',
  `group_sort` int NOT NULL DEFAULT '0' COMMENT '分组排序',
  `sort` int NOT NULL DEFAULT '0' COMMENT '排序',
  `group` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '配置分组',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `is_visible` tinyint NOT NULL DEFAULT '1' COMMENT '是否显示 0隐藏 1显示',
  `visible_rule` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '显示规则JSON',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态 0启用 1停用',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`),
  KEY `idx_deleted` (`deleted`),
  KEY `idx_group_status_sort` (`group`,`group_sort`,`status`,`sort`)
) ENGINE=InnoDB AUTO_INCREMENT=150 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统配置表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_config`
--

LOCK TABLES `quanjing_sys_config` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_config` DISABLE KEYS */;
INSERT INTO `quanjing_sys_config` VALUES (1,'site_name','网站名称',1,'','全景CMS',10,10,'系统设置','用于后台和站点基础展示。',1,'',0,'system','2026-06-16 10:56:19','admin','2026-06-24 15:18:09',_binary '\0'),(2,'site_domain','网站域名',1,'','',10,20,'系统设置','如：https://www.example.com',1,'',0,'system','2026-06-16 10:56:19','admin','2026-06-24 14:04:15',_binary '\0'),(3,'site_title','首页标题',2,'','',10,30,'系统设置','用于页面 title 和搜索引擎展示。',1,'',0,'system','2026-06-16 10:56:19','admin','2026-06-24 14:04:15',_binary '\0'),(4,'site_keywords','META关键词',2,'','全景CMS quanjingcms 全景科技',10,40,'系统设置','多个关键词使用英文逗号分隔。',1,'',0,'system','2026-06-16 10:56:19','admin','2026-06-24 14:05:07',_binary '\0'),(5,'site_description','META描述',2,'','quanjing cms 内容管理系统',10,50,'系统设置','用于搜索结果摘要展示。',1,'',0,'system','2026-06-16 10:56:19','admin','2026-06-24 14:05:07',_binary '\0'),(6,'site_copyright','版权信息',2,'','Copyright © 2026 quanjingcms.com Inc. All Rights Reserved 全景科技 版权所有',10,60,'系统设置','站点底部版权文案。',1,'',0,'system','2026-06-16 10:56:19','admin','2026-06-24 14:04:15',_binary '\0'),(7,'site_record_no','ICP备案号',1,'','<a href=\"https://beian.miit.gov.cn/\" rel=\"nofollow\">鲁ICP备17031030号-10</a>',10,70,'系统设置','如有备案信息可填写。',1,'',0,'system','2026-06-16 10:56:19','admin','2026-06-24 14:04:15',_binary '\0'),(8,'site_cache_minutes','缓存时间(分钟)',3,'','0',10,90,'系统设置','本地开发可为 0，线上环境按实际缓存策略设置。',1,'',0,'system','2026-06-16 10:56:19','admin','2026-06-24 14:04:15',_binary '\0'),(9,'site_upload_max_kb','通用上传上限(兼容项)',3,'','51200',30,90,'上传设置','历史兼容参数，建议使用图片/视频单独配置。',1,'',0,'system','2026-06-16 10:56:19','system','2026-06-22 11:59:17',_binary '\0'),(10,'site_upload_exts','通用上传后缀(兼容项)',2,'','jpg|jpeg|png|gif|bmp|webp|mp4|webm|ogg|mov|m4v|zip|rar|pdf|doc|docx|xls|xlsx',30,100,'上传设置','历史兼容参数，建议使用图片/视频单独配置。',1,'',0,'system','2026-06-16 10:56:19','system','2026-06-22 11:59:17',_binary '\0'),(11,'smtp_host','SMTP服务器',1,'','',60,10,'邮件设置','如：smtp.qq.com',1,'',0,'system','2026-06-16 10:56:19','system','2026-06-22 11:59:17',_binary '\0'),(12,'smtp_port','SMTP端口',3,'','25',60,20,'邮件设置','常用端口有 25、465、587。',1,'',0,'system','2026-06-16 10:56:19','system','2026-06-22 11:59:17',_binary '\0'),(13,'smtp_encryption','加密方式',5,'[{\"label\":\"无\",\"value\":\"none\"},{\"label\":\"SSL\",\"value\":\"ssl\"},{\"label\":\"TLS\",\"value\":\"tls\"}]','none',60,30,'邮件设置','按邮件服务商要求选择。',1,'',0,'system','2026-06-16 10:56:19','system','2026-06-22 11:59:17',_binary '\0'),(14,'smtp_username','SMTP账号',1,'','',60,40,'邮件设置','通常为完整邮箱账号。',1,'',0,'system','2026-06-16 10:56:19','system','2026-06-22 11:59:17',_binary '\0'),(15,'smtp_password','SMTP密码',6,'','',60,50,'邮件设置','邮箱密码或授权码。',1,'',0,'system','2026-06-16 10:56:19','system','2026-06-22 11:59:17',_binary '\0'),(16,'smtp_from_name','发件人名称',1,'','',60,60,'邮件设置','邮件中显示的发件人名称。',1,'',0,'system','2026-06-16 10:56:19','system','2026-06-22 11:59:17',_binary '\0'),(17,'smtp_from_email','发件人邮箱',1,'','',60,70,'邮件设置','发件地址，通常与 SMTP 账号一致。',1,'',0,'system','2026-06-16 10:56:19','system','2026-06-22 11:59:17',_binary '\0'),(18,'smtp_reply_to','回复邮箱',1,'','',60,80,'邮件设置','留空则默认使用发件人邮箱。',1,'',0,'system','2026-06-16 10:56:19','system','2026-06-22 11:59:17',_binary '\0'),(19,'smtp_test_recipient','测试收件人',1,'','',60,90,'邮件设置','用于后续扩展邮件测试发送。',1,'',0,'system','2026-06-16 10:56:19','system','2026-06-22 11:59:17',_binary '\0'),(20,'upload_image_max_kb','图片大小限制(KB)',3,'','5120',30,30,'上传设置','图片上传大小上限，默认 5MB',1,'',0,'system','2026-06-16 11:58:11','system','2026-06-22 11:59:17',_binary '\0'),(21,'upload_image_exts','图片扩展名',1,'','jpg|jpeg|png|gif|bmp|webp',30,20,'上传设置','使用 | 或逗号分隔',1,'',0,'system','2026-06-16 11:58:12','system','2026-06-22 11:59:17',_binary '\0'),(22,'upload_video_max_kb','视频大小限制(KB)',3,'','51200',30,60,'上传设置','视频上传大小上限，默认 50MB',1,'',0,'system','2026-06-16 11:58:12','system','2026-06-22 11:59:17',_binary '\0'),(23,'upload_video_exts','视频扩展名',1,'','mp4|webm|ogg|mov|m4v',30,50,'上传设置','使用 | 或逗号分隔',1,'',0,'system','2026-06-16 11:58:12','system','2026-06-22 11:59:17',_binary '\0'),(24,'upload_file_max_kb','通用文件大小限制(KB)',3,'','20480',30,90,'上传设置','通用文件上传大小上限，默认 20MB',1,'',0,'system','2026-06-16 11:58:12','system','2026-06-22 11:59:17',_binary '\0'),(25,'upload_file_exts','通用文件扩展名',1,'','jpg|jpeg|png|gif|bmp|webp|pdf|doc|docx|xls|xlsx|ppt|pptx|txt|zip|rar|7z|mp3|wav|mp4',30,80,'上传设置','统一上传接口 file 场景允许的扩展名',1,'',0,'system','2026-06-16 11:58:12','system','2026-06-22 11:59:17',_binary '\0'),(26,'upload_image_dir','图片目录',1,'','uploads/image',30,40,'上传设置','本地与 S3 通用的图片目录前缀',1,'',0,'system','2026-06-16 11:58:12','system','2026-06-22 11:59:17',_binary '\0'),(27,'upload_video_dir','视频目录',1,'','uploads/video',30,70,'上传设置','本地与 S3 通用的视频目录前缀',1,'',0,'system','2026-06-16 11:58:12','system','2026-06-22 11:59:17',_binary '\0'),(55,'wechat_login_enabled','启用微信登录',4,'','0',20,10,'微信登录','开启后，前台可使用微信公众号网页授权登录。',1,'',0,'system','2026-06-16 14:40:56','system','2026-06-22 11:59:17',_binary '\0'),(56,'wechat_appid','公众号AppID',1,'','',20,20,'微信登录','用于微信公众号网页授权登录。',1,'',0,'system','2026-06-16 14:40:56','system','2026-06-22 11:59:17',_binary '\0'),(57,'wechat_appsecret','公众号AppSecret',6,'','',20,30,'微信登录','公众号对应的密钥，请妥善保管。',1,'',0,'system','2026-06-16 14:40:56','system','2026-06-22 11:59:17',_binary '\0'),(58,'wechat_oauth_scope','授权范围',5,'[{\"label\":\"静默授权(snsapi_base)\",\"value\":\"snsapi_base\"},{\"label\":\"用户信息授权(snsapi_userinfo)\",\"value\":\"snsapi_userinfo\"}]','snsapi_userinfo',20,40,'微信登录','建议使用用户信息授权，以便同步昵称和头像。',1,'',0,'system','2026-06-16 14:40:56','system','2026-06-22 11:59:17',_binary '\0'),(59,'wechat_login_auto_register','自动注册会员',4,'','1',20,50,'微信登录','未绑定微信 OpenID 时，自动创建前台会员账号。',1,'',0,'system','2026-06-16 14:40:56','system','2026-06-22 11:59:17',_binary '\0'),(60,'sms_driver','短信驱动',5,'[{\"label\":\"Mock 调试\",\"value\":\"mock\"},{\"label\":\"阿里云短信\",\"value\":\"aliyun\"},{\"label\":\"腾讯云短信\",\"value\":\"qcloud\"},{\"label\":\"七牛云短信\",\"value\":\"qiniu\"},{\"label\":\"聚合短信\",\"value\":\"juhe\"},{\"label\":\"华为云短信\",\"value\":\"huawei\"},{\"label\":\"自定义网关\",\"value\":\"custom\"}]','aliyun',40,110,'短信设置','默认使用 mock 记录日志；生产环境请选择具体短信供应商。',1,'',0,'system','2026-06-16 15:39:22','admin','2026-06-25 15:18:56',_binary '\0'),(61,'sms_sign_name','短信签名',1,'','',40,120,'短信设置','阿里云、腾讯云等网关使用的默认签名。',1,'',0,'system','2026-06-16 15:39:22','admin','2026-06-25 15:18:56',_binary '\0'),(62,'sms_bind_template','绑定短信模板内容',2,'','您的验证码为：{code}，请勿泄露于他人！',40,130,'短信设置','用于 Mock 或自定义网关的绑定短信内容模板。',1,'',0,'system','2026-06-16 15:39:22','admin','2026-06-25 15:18:56',_binary '\0'),(64,'upload_driver','存储类型',5,'[{\"label\":\"本地存储\",\"value\":\"local\"},{\"label\":\"S3兼容存储\",\"value\":\"s3\"}]','s3',50,10,'存储设置','切换统一上传所使用的存储平台',1,'',0,'system','2026-06-22 11:25:38','admin','2026-06-25 14:45:43',_binary '\0'),(65,'upload_file_dir','通用文件目录',1,'','uploads/file',30,100,'上传设置','本地与 S3 通用的文件目录前缀',1,'',0,'system','2026-06-22 11:25:38','system','2026-06-22 11:59:17',_binary '\0'),(66,'upload_s3_region','S3 区域',1,'','us-east-1',50,110,'存储设置','例如 ap-southeast-1、cn-north-4',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"upload_driver\",\"operator\":\"in\",\"values\":[\"s3\"]}]}',0,'system','2026-06-22 11:25:38','admin','2026-06-25 14:52:12',_binary '\0'),(67,'upload_s3_bucket','S3 Bucket',1,'','quanjingxr',50,120,'存储设置','S3 兼容存储桶名称',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"upload_driver\",\"operator\":\"in\",\"values\":[\"s3\"]}]}',0,'system','2026-06-22 11:25:38','admin','2026-06-25 14:49:21',_binary '\0'),(68,'upload_s3_endpoint','S3 Endpoint',1,'','oss-cn-beijing.aliyuncs.com',50,130,'存储设置','仅填写域名或 host:port',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"upload_driver\",\"operator\":\"in\",\"values\":[\"s3\"]}]}',0,'system','2026-06-22 11:25:38','admin','2026-06-25 14:49:21',_binary '\0'),(69,'upload_s3_access_key','S3 Access Key',1,'','',50,140,'存储设置','S3 兼容 AccessKey',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"upload_driver\",\"operator\":\"in\",\"values\":[\"s3\"]}]}',0,'system','2026-06-22 11:25:38','admin','2026-06-25 14:49:21',_binary '\0'),(70,'upload_s3_secret_key','S3 Secret Key',6,'','',50,150,'存储设置','S3 兼容 SecretKey',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"upload_driver\",\"operator\":\"in\",\"values\":[\"s3\"]}]}',0,'system','2026-06-22 11:25:38','admin','2026-06-25 14:49:21',_binary '\0'),(71,'upload_s3_use_https','S3 使用 HTTPS',4,'','1',50,160,'存储设置','关闭后将使用 http 访问 endpoint',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"upload_driver\",\"operator\":\"in\",\"values\":[\"s3\"]}]}',0,'system','2026-06-22 11:25:38','admin','2026-06-25 14:45:43',_binary '\0'),(72,'upload_s3_path_style','S3 Path Style',4,'','0',50,170,'存储设置','MinIO 等场景可开启',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"upload_driver\",\"operator\":\"in\",\"values\":[\"s3\"]}]}',0,'system','2026-06-22 11:25:38','admin','2026-06-25 14:45:43',_binary '\0'),(73,'upload_s3_base_url','S3 访问域名',1,'','',50,180,'存储设置','可填写 CDN / 自定义域名',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"upload_driver\",\"operator\":\"in\",\"values\":[\"s3\"]}]}',0,'system','2026-06-22 11:25:38','admin','2026-06-25 14:49:21',_binary '\0'),(74,'upload_s3_expires','S3 直传有效期(秒)',3,'','900',50,190,'存储设置','预签名 URL 默认有效期 15 分钟',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"upload_driver\",\"operator\":\"in\",\"values\":[\"s3\"]}]}',0,'system','2026-06-22 11:25:38','admin','2026-06-25 14:45:43',_binary '\0'),(76,'sms_bind_template_code','绑定模板编码',1,'','SMS_486225211',40,140,'短信设置','绑定场景对应的短信平台模板编码。',1,'',0,'system','2026-06-22 14:54:28','admin','2026-06-25 15:18:56',_binary '\0'),(77,'sms_register_template','注册短信模板内容',2,'','您的验证码为：{code}，请勿泄露于他人！',40,150,'短信设置','用于 Mock 或自定义网关的注册短信内容模板。',1,'',0,'system','2026-06-22 14:54:28','admin','2026-06-25 15:18:56',_binary '\0'),(78,'sms_register_template_code','注册模板编码',1,'','SMS_486225211',40,160,'短信设置','注册场景对应的短信平台模板编码。',1,'',0,'system','2026-06-22 14:54:28','admin','2026-06-25 15:18:56',_binary '\0'),(79,'sms_reset_template','重置密码短信模板内容',2,'','您的验证码为：{code}，请勿泄露于他人！',40,170,'短信设置','用于 Mock 或自定义网关的重置密码短信内容模板。',1,'',0,'system','2026-06-22 14:54:28','admin','2026-06-25 15:18:56',_binary '\0'),(80,'sms_reset_template_code','重置模板编码',1,'','SMS_486225211',40,180,'短信设置','重置密码场景对应的短信平台模板编码。',1,'',0,'system','2026-06-22 14:54:28','admin','2026-06-25 15:18:56',_binary '\0'),(81,'sms_default_template','默认短信模板内容',2,'','您的验证码为：{code}，请勿泄露于他人！',40,190,'短信设置','未命中具体场景时使用的默认短信内容模板。',1,'',0,'system','2026-06-22 14:54:28','admin','2026-06-25 15:18:56',_binary '\0'),(82,'sms_default_template_code','默认模板编码',1,'','SMS_486225211',40,200,'短信设置','未命中具体场景时使用的默认模板编码。',1,'',0,'system','2026-06-22 14:54:28','admin','2026-06-25 15:18:56',_binary '\0'),(83,'sms_custom_endpoint','自定义网关地址',1,'','',40,400,'短信设置','自定义短信网关请求地址。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"custom\"]}]}',0,'system','2026-06-22 14:54:28','system','2026-06-22 17:38:15',_binary '\0'),(84,'sms_custom_method','自定义网关方法',5,'[{\"label\":\"POST\",\"value\":\"POST\"},{\"label\":\"GET\",\"value\":\"GET\"}]','POST',40,410,'短信设置','自定义短信网关请求方法。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"custom\"]}]}',0,'system','2026-06-22 14:54:28','system','2026-06-22 17:38:15',_binary '\0'),(85,'sms_custom_headers','自定义网关请求头',2,'','{\"Content-Type\":\"application/json\",\"Accept\":\"application/json\"}',40,420,'短信设置','支持 JSON 或每行一个 Header。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"custom\"]}]}',0,'system','2026-06-22 14:54:28','system','2026-06-22 17:38:15',_binary '\0'),(86,'sms_custom_body_template','自定义网关请求体模板',2,'','{\"mobile\":\"${mobile}\",\"sign_name\":\"${sign_name}\",\"template_code\":\"${template_code}\",\"content\":\"${content}\",\"params\":${json_params}}',40,430,'短信设置','支持 ${mobile}、${sign_name}、${template_code}、${content}、${json_params}。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"custom\"]}]}',0,'system','2026-06-22 14:54:28','system','2026-06-22 17:38:15',_binary '\0'),(87,'sms_custom_success_path','自定义成功字段',1,'','code',40,440,'短信设置','返回 JSON 中用于判断成功的字段路径。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"custom\"]}]}',0,'system','2026-06-22 14:54:28','system','2026-06-22 17:38:15',_binary '\0'),(88,'sms_custom_success_value','自定义成功值',1,'','0',40,450,'短信设置','成功字段需要匹配的值；留空则只判断字段是否存在。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"custom\"]}]}',0,'system','2026-06-22 14:54:28','system','2026-06-22 17:38:15',_binary '\0'),(89,'sms_custom_message_id_path','自定义消息 ID 字段',1,'','data.message_id',40,460,'短信设置','返回 JSON 中用于提取消息 ID 的字段路径。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"custom\"]}]}',0,'system','2026-06-22 14:54:28','system','2026-06-22 17:38:15',_binary '\0'),(90,'sms_aliyun_access_key_id','阿里云 AccessKey ID',1,'','',40,210,'短信设置','EasySms 阿里云网关 access_key_id。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"aliyun\"]}]}',0,'system','2026-06-22 16:32:39','admin','2026-06-25 15:18:56',_binary '\0'),(91,'sms_aliyun_access_key_secret','阿里云 AccessKey Secret',1,'','',40,220,'短信设置','EasySms 阿里云网关 access_key_secret。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"aliyun\"]}]}',0,'system','2026-06-22 16:32:39','admin','2026-06-25 15:18:56',_binary '\0'),(92,'sms_aliyun_region','阿里云区域',1,'','cn-hangzhou',40,230,'短信设置','保留字段，默认 cn-hangzhou。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"aliyun\"]}]}',0,'system','2026-06-22 16:32:39','admin','2026-06-25 15:18:56',_binary '\0'),(93,'sms_aliyun_endpoint','阿里云接口地址',1,'','',40,240,'短信设置','保留字段，通常无需修改。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"aliyun\"]}]}',0,'system','2026-06-22 16:32:39','admin','2026-06-25 15:18:56',_binary '\0'),(94,'sms_qcloud_sdk_app_id','腾讯云 SDK App ID',1,'','',40,250,'短信设置','EasySms 腾讯云网关 sdk_app_id。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"qcloud\",\"tencent\",\"tencentcloud\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(95,'sms_qcloud_secret_id','腾讯云 SecretId',1,'','',40,260,'短信设置','EasySms 腾讯云网关 secret_id。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"qcloud\",\"tencent\",\"tencentcloud\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(96,'sms_qcloud_secret_key','腾讯云 SecretKey',1,'','',40,270,'短信设置','EasySms 腾讯云网关 secret_key。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"qcloud\",\"tencent\",\"tencentcloud\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(97,'sms_qcloud_region','腾讯云区域',1,'','ap-guangzhou',40,280,'短信设置','EasySms 腾讯云网关 region。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"qcloud\",\"tencent\",\"tencentcloud\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(98,'sms_qcloud_endpoint','腾讯云接口地址',1,'','https://sms.tencentcloudapi.com',40,290,'短信设置','EasySms 腾讯云网关 endpoint。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"qcloud\",\"tencent\",\"tencentcloud\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(99,'sms_qiniu_access_key','七牛 AccessKey',1,'','',40,300,'短信设置','EasySms 七牛网关 access_key。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"qiniu\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(100,'sms_qiniu_secret_key','七牛 SecretKey',1,'','',40,310,'短信设置','EasySms 七牛网关 secret_key。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"qiniu\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(101,'sms_qiniu_endpoint','七牛接口地址',1,'','',40,320,'短信设置','保留字段，通常无需配置。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"qiniu\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(102,'sms_juhe_app_key','聚合 AppKey',1,'','',40,330,'短信设置','EasySms 聚合短信网关 app_key。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"juhe\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(103,'sms_juhe_endpoint','聚合接口地址',1,'','',40,340,'短信设置','保留字段，通常无需配置。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"juhe\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(104,'sms_huawei_app_key','华为云 AppKey',1,'','',40,350,'短信设置','EasySms 华为云网关 app_key。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"huawei\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(105,'sms_huawei_app_secret','华为云 AppSecret',1,'','',40,360,'短信设置','EasySms 华为云网关 app_secret。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"huawei\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(106,'sms_huawei_channels','华为云通道映射',2,'','{\"default\":\"\"}',40,370,'短信设置','JSON 对象，key 为通道别名，value 为短信签名通道号。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"huawei\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(107,'sms_huawei_callback','华为云状态回调地址',1,'','',40,380,'短信设置','华为云短信状态报告回调地址，可留空。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"huawei\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(108,'sms_huawei_endpoint','华为云接口地址',1,'','https://api.rtc.huaweicloud.com:10443',40,390,'短信设置','EasySms 华为云网关 endpoint。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"sms_driver\",\"operator\":\"in\",\"values\":[\"huawei\"]}]}',0,'system','2026-06-22 16:32:39','system','2026-06-22 17:38:15',_binary '\0'),(109,'pay_driver','支付驱动',5,'[{\"label\":\"微信支付\",\"value\":\"wechat\"},{\"label\":\"支付宝\",\"value\":\"alipay\"}]','wechat',70,100,'支付设置','统一支付接口默认使用的支付网关。',1,'',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(110,'pay_log_enabled','开启支付日志',4,'','0',70,110,'支付设置','调试支付接口时可开启，生产环境按需使用。',1,'',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(111,'pay_log_level','支付日志级别',5,'[{\"label\":\"debug\",\"value\":\"debug\"},{\"label\":\"info\",\"value\":\"info\"},{\"label\":\"warning\",\"value\":\"warning\"},{\"label\":\"error\",\"value\":\"error\"}]','info',70,120,'支付设置','yansongda/pay 运行日志级别。',1,'',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(112,'pay_http_timeout','HTTP 超时时间(秒)',3,'','5',70,130,'支付设置','请求第三方支付网关的总超时时间。',1,'',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(113,'pay_http_connect_timeout','HTTP 连接超时(秒)',3,'','5',70,140,'支付设置','请求第三方支付网关的连接超时时间。',1,'',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(114,'pay_wechat_mode','微信支付模式',5,'[{\"label\":\"普通模式\",\"value\":\"normal\"},{\"label\":\"服务商模式\",\"value\":\"service\"}]','normal',70,210,'支付设置','普通直连商户或服务商模式。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(115,'pay_wechat_mch_id','微信商户号',1,'','',70,220,'支付设置','微信支付商户号 mch_id。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(116,'pay_wechat_mch_secret_key_v2','微信 V2 API Key',6,'','',70,230,'支付设置','兼容 V2 能力时使用，可留空。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(117,'pay_wechat_mch_secret_key','微信 V3 API Key',6,'','',70,240,'支付设置','微信支付 APIv3 密钥。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(118,'pay_wechat_mch_secret_cert','微信商户私钥',2,'','',70,250,'支付设置','支持私钥内容或私钥文件路径。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(119,'pay_wechat_mch_public_cert_path','微信商户公钥证书',2,'','',70,260,'支付设置','支持证书内容或证书文件路径。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(120,'pay_wechat_public_cert_path','微信平台公钥证书映射',2,'','{}',70,270,'支付设置','JSON 对象，key 为平台证书序列号，value 为证书内容或路径。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(121,'pay_wechat_notify_url','微信支付回调地址',1,'','',70,280,'支付设置','例如 https://your-domain.com/api/pay/wechatNotify',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(122,'pay_wechat_app_id','微信 APP AppID',1,'','',70,290,'支付设置','APP 支付时使用。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(123,'pay_wechat_mp_app_id','微信公众号 AppID',1,'','',70,300,'支付设置','公众号 JSAPI 支付时使用。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(124,'pay_wechat_mini_app_id','微信小程序 AppID',1,'','',70,310,'支付设置','小程序支付时使用。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(125,'pay_wechat_sub_app_id','微信子 APP AppID',1,'','',70,320,'支付设置','服务商模式下 APP 子商户应用 AppID。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(126,'pay_wechat_sub_mp_app_id','微信子公众号 AppID',1,'','',70,330,'支付设置','服务商模式下子公众号 AppID。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(127,'pay_wechat_sub_mini_app_id','微信子小程序 AppID',1,'','',70,340,'支付设置','服务商模式下子小程序 AppID。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(128,'pay_wechat_sub_mch_id','微信子商户号',1,'','',70,350,'支付设置','服务商模式下子商户号。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"wechat\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(129,'pay_alipay_mode','支付宝模式',5,'[{\"label\":\"普通模式\",\"value\":\"normal\"},{\"label\":\"沙箱模式\",\"value\":\"sandbox\"},{\"label\":\"服务商模式\",\"value\":\"service\"}]','normal',70,410,'支付设置','普通、沙箱或服务商模式。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"alipay\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(130,'pay_alipay_app_id','支付宝 AppID',1,'','',70,420,'支付设置','支付宝开放平台应用 AppID。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"alipay\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(131,'pay_alipay_app_secret_cert','支付宝应用私钥',2,'','',70,430,'支付设置','支持私钥内容或私钥文件路径。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"alipay\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(132,'pay_alipay_app_public_cert_path','支付宝应用公钥证书',2,'','',70,440,'支付设置','支持证书内容或证书文件路径。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"alipay\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(133,'pay_alipay_public_cert_path','支付宝公钥证书',2,'','',70,450,'支付设置','支持证书内容或证书文件路径。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"alipay\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(134,'pay_alipay_root_cert_path','支付宝根证书',2,'','',70,460,'支付设置','支持证书内容或证书文件路径。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"alipay\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(135,'pay_alipay_notify_url','支付宝回调地址',1,'','',70,470,'支付设置','例如 https://your-domain.com/api/pay/alipayNotify',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"alipay\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(136,'pay_alipay_return_url','支付宝同步返回地址',1,'','',70,480,'支付设置','网页支付完成后的前端返回地址。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"alipay\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(137,'pay_alipay_app_auth_token','支付宝应用授权 Token',1,'','',70,490,'支付设置','服务商代运营场景可配置。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"alipay\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(138,'pay_alipay_service_provider_id','支付宝服务商 PID',1,'','',70,500,'支付设置','服务商模式下使用。',1,'{\"match\":\"all\",\"conditions\":[{\"field\":\"pay_driver\",\"operator\":\"in\",\"values\":[\"alipay\"]}]}',0,'system','2026-06-22 18:07:44','system','2026-06-22 18:07:44',_binary '\0'),(139,'site_police_record_no','公安备案信息',1,'','<a href=\"http://www.beian.gov.cn/portal/registerSystemInfo?recordcode=37130202372092\" rel=\"nofollow\">鲁公网安备 37130202372092号</a>',10,80,'系统设置','',1,'',0,'system','2026-06-24 13:55:05','admin','2026-06-24 14:04:15',_binary '\0'),(140,'ai_enabled','启用 AI 助手',4,'','1',80,10,'AI 设置','开启后，文章富文本编辑器中显示 AI 生成、续写、润色、摘要和 SEO 功能。',1,'',0,'system','2026-06-26 10:00:50','admin','2026-06-27 19:26:21',_binary '\0'),(141,'ai_base_url','AI 接口地址',1,'','https://api.deepseek.com',80,20,'AI 设置','填写 OpenAI 兼容接口的基础地址，例如 https://api.openai.com/v1。',1,'{\"field\":\"ai_enabled\",\"operator\":\"in\",\"values\":[\"1\"]}',0,'system','2026-06-26 10:00:50','admin','2026-06-26 10:15:21',_binary '\0'),(142,'ai_api_key','AI API Key',6,'','',80,30,'AI 设置','用于调用 AI 接口的密钥。留空时会回退到环境变量 AI_API_KEY。',1,'{\"field\":\"ai_enabled\",\"operator\":\"in\",\"values\":[\"1\"]}',0,'system','2026-06-26 10:00:50','admin','2026-06-26 10:15:21',_binary '\0'),(143,'ai_model','AI 模型',1,'','deepseek-v4-flash',80,40,'AI 设置','填写模型名称，例如 gpt-4.1-mini、gpt-4.1、gpt-4o-mini 或兼容模型名。',1,'{\"field\":\"ai_enabled\",\"operator\":\"in\",\"values\":[\"1\"]}',0,'system','2026-06-26 10:00:50','admin','2026-06-26 10:15:21',_binary '\0'),(144,'ai_temperature','生成温度',1,'','0.7',80,50,'AI 设置','建议 0 到 2 之间，越高越发散。默认 0.7。',1,'{\"field\":\"ai_enabled\",\"operator\":\"in\",\"values\":[\"1\"]}',0,'system','2026-06-26 10:00:50','admin','2026-06-26 10:15:21',_binary '\0'),(145,'ai_max_tokens','最大输出 Tokens',3,'','4000',80,60,'AI 设置','限制单次 AI 输出上限。摘要和 SEO 会自动使用更小值。',1,'{\"field\":\"ai_enabled\",\"operator\":\"in\",\"values\":[\"1\"]}',0,'system','2026-06-26 10:00:50','admin','2026-06-26 10:15:21',_binary '\0'),(146,'ai_timeout','请求超时(秒)',3,'','120',80,70,'AI 设置','AI 接口请求超时时间，默认 120 秒。',1,'{\"field\":\"ai_enabled\",\"operator\":\"in\",\"values\":[\"1\"]}',0,'system','2026-06-26 10:00:50','admin','2026-06-26 10:15:21',_binary '\0'),(147,'ai_ca_cert','CA 证书文件',1,'','',80,80,'AI 设置','填写 cacert.pem 绝对路径，用于 HTTPS 证书校验。留空时使用 PHP/cURL 全局 CA 配置。',1,'{\"field\":\"ai_enabled\",\"operator\":\"in\",\"values\":[\"1\"]}',0,'system','2026-06-26 10:13:30','admin','2026-06-26 10:15:21',_binary '\0'),(148,'ai_ssl_verify','校验证书',4,'','0',80,90,'AI 设置','建议保持开启。仅在内网代理、自签证书或调试场景下临时关闭。',1,'{\"field\":\"ai_enabled\",\"operator\":\"in\",\"values\":[\"1\"]}',0,'system','2026-06-26 10:13:30','admin','2026-06-26 10:15:21',_binary '\0'),(149,'system_license_code','系统授权码',2,'','',999,1,'系统授权','填写经过 RSA 私钥加密并 Base64 编码的 JSON 授权码，后台将使用 config/license.php 中配置的公钥校验并解析。',1,'',0,'','2026-07-30 17:06:31','license:generate','2026-07-30 18:36:54',_binary '\0');
/*!40000 ALTER TABLE `quanjing_sys_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_dict_data`
--

DROP TABLE IF EXISTS `quanjing_sys_dict_data`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_dict_data` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '字典编码',
  `dict_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '字典类型',
  `label` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '字典标签',
  `value` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '字典键值',
  `sort` int NOT NULL DEFAULT '0' COMMENT '字典排序',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态（0正常 1停用）',
  `color_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '颜色类型',
  `css_class` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT 'css 样式',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='字典数据表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_dict_data`
--

LOCK TABLES `quanjing_sys_dict_data` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_dict_data` DISABLE KEYS */;
INSERT INTO `quanjing_sys_dict_data` VALUES (1,'system_sex','男','1',0,0,'blue','','','admin','2026-06-15 14:45:26','admin','2026-06-15 14:45:26',_binary '\0'),(2,'system_sex','女','2',0,0,'green','','','admin','2026-06-15 14:46:24','admin','2026-06-15 14:46:24',_binary '\0'),(3,'system_sex','未知','0',0,0,'','','','admin','2026-06-15 14:46:44','admin','2026-06-15 14:46:44',_binary '\0'),(4,'system_state','启用','1',0,0,'blue','','','admin','2026-06-15 14:47:35','admin','2026-06-15 14:47:35',_binary '\0'),(5,'system_state','禁用','0',0,0,'red','','','admin','2026-06-15 14:48:01','admin','2026-06-15 14:48:01',_binary '\0');
/*!40000 ALTER TABLE `quanjing_sys_dict_data` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_dict_type`
--

DROP TABLE IF EXISTS `quanjing_sys_dict_type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_dict_type` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '字典主键',
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '字典名称',
  `type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '字典类型',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态（0正常 1停用）',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_type` (`type`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='字典类型表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_dict_type`
--

LOCK TABLES `quanjing_sys_dict_type` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_dict_type` DISABLE KEYS */;
INSERT INTO `quanjing_sys_dict_type` VALUES (1,'性别','system_sex',0,'','admin','2026-06-15 14:44:09','admin','2026-06-15 14:44:09',_binary '\0'),(2,'状态','system_state',0,'','admin','2026-06-15 14:44:38','admin','2026-06-15 14:44:38',_binary '\0');
/*!40000 ALTER TABLE `quanjing_sys_dict_type` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_member`
--

DROP TABLE IF EXISTS `quanjing_sys_member`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_member` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '会员ID',
  `code` varchar(32) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '会员编号',
  `nickname` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '会员昵称',
  `phone` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '手机号',
  `email` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '邮箱',
  `password` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '登录密码',
  `sex` tinyint NOT NULL DEFAULT '0' COMMENT '性别（0未知 1男 2女）',
  `avatar` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '头像地址',
  `birthday` date DEFAULT NULL COMMENT '生日',
  `source` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'web' COMMENT '注册来源',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态（0正常 1停用）',
  `openid_wx` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '微信OpenID',
  `register_ip` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '注册IP',
  `login_ip` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '最后登录IP',
  `login_time` datetime DEFAULT NULL COMMENT '最后登录时间',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`),
  UNIQUE KEY `uk_phone` (`phone`),
  UNIQUE KEY `uk_email` (`email`),
  UNIQUE KEY `uk_openid_wx` (`openid_wx`),
  KEY `idx_status_deleted` (`status`,`deleted`),
  KEY `idx_source` (`source`),
  KEY `idx_create_time` (`create_time`),
  KEY `idx_login_time` (`login_time`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='站内用户表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_member`
--

LOCK TABLES `quanjing_sys_member` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_member` DISABLE KEYS */;
INSERT INTO `quanjing_sys_member` VALUES (1,'MJ6TEQ6','春天','15888888888',NULL,'$2y$12$SiVOkAHGqu8VCp7cod8EcOQJ6dbceNBQAFAuEGvWY3WY5/ByoBuiC',0,'/uploads/image/20260616/142633_9b099f39d005.jpg',NULL,'web',0,NULL,'127.0.0.1','112.233.118.173','2026-07-21 19:01:15',NULL,'M202606161421322451','2026-06-16 14:21:32','admin','2026-07-30 15:05:40',_binary '\0'),(2,'M18KE9W','测试会员甲',NULL,NULL,'$2y$10$g6mzlIF3JnoD3L4/3mTxoegHeEOIsN5t5eyMbwe0Ng6w5vOL8Oa0q',1,'',NULL,'web',0,NULL,'127.0.0.1','127.0.0.1','2026-06-17 09:30:00','TEST:cms-member:a','system','2026-06-17 14:19:57','system','2026-07-21 19:01:44',_binary '\0'),(3,'MYWHKEL','测试会员乙',NULL,NULL,'$2y$10$YrGwFbwXTi1gc2/WdsD9B.S9JGOsjQgTEsNoq.VhKqh5UQA89xiaC',2,'',NULL,'web',0,NULL,'127.0.0.1','127.0.0.1','2026-06-17 09:35:00','TEST:cms-member:b','system','2026-06-17 14:19:57','system','2026-07-21 19:01:44',_binary '\0');
/*!40000 ALTER TABLE `quanjing_sys_member` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_menu`
--

DROP TABLE IF EXISTS `quanjing_sys_menu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_menu` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '菜单ID',
  `name` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '菜单名称',
  `permission` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '权限标识',
  `type` tinyint NOT NULL COMMENT '菜单类型  1 目录 2 菜单 3 按纽',
  `sort` int NOT NULL DEFAULT '0' COMMENT '显示顺序',
  `parent_id` bigint NOT NULL DEFAULT '0' COMMENT '父菜单ID',
  `path` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '路由地址',
  `icon` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '#' COMMENT '菜单图标',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '菜单状态',
  `visible` bit(1) NOT NULL DEFAULT b'1' COMMENT '是否可见',
  `keep_alive` bit(1) NOT NULL DEFAULT b'1' COMMENT '是否缓存',
  `always_show` bit(1) NOT NULL DEFAULT b'1' COMMENT '是否总是显示',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_permission` (`permission`)
) ENGINE=InnoDB AUTO_INCREMENT=209 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='菜单权限表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_menu`
--

LOCK TABLES `quanjing_sys_menu` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_menu` DISABLE KEYS */;
INSERT INTO `quanjing_sys_menu` VALUES (1,'首页','sys.home',2,1,0,'/admin/index/main','layui-icon-home',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:02','system','2026-06-18 09:14:53',_binary '\0'),(2,'应用','sys.apps',1,2,0,'','layui-icon-app',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:18:01',_binary '\0'),(8,'用户','sys.users',1,3,0,'','layui-icon-user',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:14:53',_binary '\0'),(10,'会员管理','sys.member',2,2,8,'/admin/member/index','layui-icon-user',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:02:23',_binary '\0'),(11,'后台管理员','sys.user',2,3,8,'/admin/user/index','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(12,'浏览','sys.user.view',3,1,11,'','#',1,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(13,'新增','sys.user.add',3,2,11,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(14,'编辑','sys.user.edit',3,3,11,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(15,'删除','sys.user.delete',3,4,11,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(16,'角色管理','sys.role',2,4,8,'/admin/role/index','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(17,'浏览','sys.role.view',3,1,16,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(18,'新增','sys.role.add',3,2,16,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(19,'编辑','sys.role.edit',3,3,16,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(20,'授权','sys.role.authorize',3,4,16,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(21,'删除','sys.role.delete',3,5,16,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(22,'设置','sys.set',1,4,0,'','layui-icon-set',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:15:30',_binary '\0'),(23,'通知公告','sys.notice',2,1,22,'/admin/notice/index','layui-icon-notice',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(24,'菜单管理','sys.menu',2,2,22,'/admin/menu/index','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(25,'浏览','sys.menu.view',3,1,24,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(26,'新增','sys.menu.add',3,2,24,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(27,'编辑','sys.menu.edit',3,3,24,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(28,'删除','sys.menu.delete',3,4,24,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(29,'系统设置','sys.settings',2,3,22,'/admin/settings/index','layui-icon-set',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-22 11:21:30',_binary '\0'),(30,'字典类型','sys.dicttype',2,4,22,'/admin/dict_type/index','layui-icon-read',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(31,'版本管理','sys.version',2,5,22,'/admin/version/index','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-18 09:04:51',_binary '\0'),(32,'关于','static.about',2,5,0,'','layui-icon-about',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','admin','2026-06-24 10:58:48',_binary '\0'),(33,'参考示例','static.sample',1,6,0,'','layui-icon-app',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(34,'主页一','static.sample.console_8c26cc',2,1,33,'/admin/index/samplepage?page=/sample/home/homepage1.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(35,'主页二','static.sample.console_581b9d',2,2,33,'/admin/index/samplepage?page=/sample/home/homepage2.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(36,'组件','static.sample.component',1,3,33,'','layui-icon-component',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(37,'栅格','static.sample.component.grid',1,1,36,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(38,'等比例列表排列','static.sample.component.grid.list_aa9f3e',2,1,37,'/admin/index/samplepage?page=/sample/component/grid/list.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(39,'按移动端排列','static.sample.component.grid.mobile_2c7a9d',2,2,37,'/admin/index/samplepage?page=/sample/component/grid/mobile.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(40,'移动桌面端组合','static.sample.component.grid.mobile-pc_4b2668',2,3,37,'/admin/index/samplepage?page=/sample/component/grid/mobile-pc.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(41,'全端复杂组合','static.sample.component.grid.all_9413e4',2,4,37,'/admin/index/samplepage?page=/sample/component/grid/all.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(42,'低于桌面堆叠排列','static.sample.component.grid.stack_6cabfd',2,5,37,'/admin/index/samplepage?page=/sample/component/grid/stack.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(43,'九宫格','static.sample.component.grid.speed-dial_270aba',2,6,37,'/admin/index/samplepage?page=/sample/component/grid/speed-dial.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(44,'按钮','static.sample.component.button_d3cf65',2,2,36,'/admin/index/samplepage?page=/sample/component/button/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(45,'表单','static.sample.component.form',1,3,36,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(46,'表单元素','static.sample.component.form.node_c9d49568',2,1,45,'/admin/index/samplepage?page=/sample/component/form/element.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(47,'表单组合','static.sample.component.form.node_687c8c92',2,2,45,'/admin/index/samplepage?page=/sample/component/form/group.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(48,'导航','static.sample.component.nav_094d34',2,4,36,'/admin/index/samplepage?page=/sample/component/nav/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(49,'标签页','static.sample.component.tabs_f4682e',2,5,36,'/admin/index/samplepage?page=/sample/component/tabs/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(50,'选项卡','static.sample.component.tabs_a1ab76',2,6,36,'/admin/index/samplepage?page=/sample/component/tab/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(51,'进度条','static.sample.component.progress_8ce1b5',2,7,36,'/admin/index/samplepage?page=/sample/component/progress/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(52,'面板','static.sample.component.panel_aa85a5',2,8,36,'/admin/index/samplepage?page=/sample/component/panel/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(53,'徽章','static.sample.component.badge_b610f6',2,9,36,'/admin/index/samplepage?page=/sample/component/badge/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(54,'时间线','static.sample.component.timeline_453365',2,10,36,'/admin/index/samplepage?page=/sample/component/timeline/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(55,'动画','static.sample.component.anim_734062',2,11,36,'/admin/index/samplepage?page=/sample/component/anim/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(56,'辅助','static.sample.component.auxiliar_30a005',2,12,36,'/admin/index/samplepage?page=/sample/component/auxiliar/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(57,'通用弹层','static.sample.component.layer',1,13,36,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(58,'功能演示','static.sample.component.layer.list_a27dcb',2,1,57,'/admin/index/samplepage?page=/sample/component/layer/list.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(59,'特殊示例','static.sample.component.layer.special-demo_b966f9',2,2,57,'/admin/index/samplepage?page=/sample/component/layer/special-demo.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(60,'风格定制','static.sample.component.layer.theme_6ae5ce',2,3,57,'/admin/index/samplepage?page=/sample/component/layer/theme.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:59',_binary '\0'),(61,'日期时间','static.sample.component.laydate',1,14,36,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(62,'功能演示一','static.sample.component.laydate.demo1_2dc6a5',2,1,61,'/admin/index/samplepage?page=/sample/component/laydate/demo1.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(63,'功能演示二','static.sample.component.laydate.demo2_ea22bf',2,2,61,'/admin/index/samplepage?page=/sample/component/laydate/demo2.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(64,'设定主题','static.sample.component.laydate.theme_b5963e',2,3,61,'/admin/index/samplepage?page=/sample/component/laydate/theme.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(65,'特殊示例','static.sample.component.laydate.special-demo_392f05',2,4,61,'/admin/index/samplepage?page=/sample/component/laydate/special-demo.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:59',_binary '\0'),(66,'静态表格','static.sample.component.table-static_64f008',2,15,36,'/admin/index/samplepage?page=/sample/component/table/static.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(67,'数据表格','static.sample.component.table',1,16,36,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(68,'表格综合演示','static.sample.component.table.simple_bd93de',2,1,67,'/admin/index/samplepage?page=/sample/component/table/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(69,'列宽自动分配','static.sample.component.table.auto_b139d8',2,2,67,'/admin/index/samplepage?page=/sample/component/table/auto.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:59',_binary '\0'),(70,'赋值已知数据','static.sample.component.table.data_baad83',2,3,67,'/admin/index/samplepage?page=/sample/component/table/data.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(71,'转化静态表格','static.sample.component.table.tostatic_fa4a04',2,4,67,'/admin/index/samplepage?page=/sample/component/table/tostatic.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(72,'自定义分页','static.sample.component.table.resetpage_7b2460',2,5,67,'/admin/index/samplepage?page=/sample/component/table/resetPage.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(73,'开启单选框','static.sample.component.table.radio_67998f',2,6,67,'/admin/index/samplepage?page=/sample/component/table/radio.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(74,'双击单元格编辑','static.sample.component.table.celledit_cd3921',2,7,67,'/admin/index/samplepage?page=/sample/component/table/cellEdit.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(75,'加入表单元素','static.sample.component.table.form_f18c07',2,8,67,'/admin/index/samplepage?page=/sample/component/table/form.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(76,'设置单元格样式','static.sample.component.table.style_2e60a3',2,9,67,'/admin/index/samplepage?page=/sample/component/table/style.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(77,'固定列','static.sample.component.table.fixed_7f2690',2,10,67,'/admin/index/samplepage?page=/sample/component/table/fixed.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(78,'解析任意数据格式','static.sample.component.table.parsedata_756a24',2,11,67,'/admin/index/samplepage?page=/sample/component/table/parseData.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(79,'行事件','static.sample.component.table.onrow_9e793f',2,12,67,'/admin/index/samplepage?page=/sample/component/table/onrow.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(80,'外部搜索','static.sample.component.table.search_2af538',2,13,67,'/admin/index/samplepage?page=/sample/component/table/search.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(81,'设置初始排序','static.sample.component.table.initsort_237f1c',2,14,67,'/admin/index/samplepage?page=/sample/component/table/initSort.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:59',_binary '\0'),(82,'单元格事件','static.sample.component.table.cellevent_1b9957',2,15,67,'/admin/index/samplepage?page=/sample/component/table/cellEvent.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(83,'复杂表头','static.sample.component.table.thead_0f2b2c',2,16,67,'/admin/index/samplepage?page=/sample/component/table/thead.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:59',_binary '\0'),(84,'分页','static.sample.component.laypage',1,17,36,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(85,'功能演示一','static.sample.component.laypage.demo1_0d410b',2,1,84,'/admin/index/samplepage?page=/sample/component/laypage/demo1.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:59',_binary '\0'),(86,'功能演示二','static.sample.component.laypage.demo2_93e868',2,2,84,'/admin/index/samplepage?page=/sample/component/laypage/demo2.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(87,'树形表格','static.sample.component.treetable_f1c3b3',2,18,36,'/admin/index/samplepage?page=/sample/component/treeTable/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(88,'下拉菜单','static.sample.component.dropdown_e55896',2,19,36,'/admin/index/samplepage?page=/sample/component/dropdown/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(89,'上传','static.sample.component.upload',1,20,36,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(90,'功能演示一','static.sample.component.upload.demo1_88394d',2,1,89,'/admin/index/samplepage?page=/sample/component/upload/demo1.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(91,'功能演示二','static.sample.component.upload.demo2_16712f',2,2,89,'/admin/index/samplepage?page=/sample/component/upload/demo2.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(92,'穿梭框','static.sample.component.transfer_149340',2,21,36,'/admin/index/samplepage?page=/sample/component/transfer/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(93,'树形组件','static.sample.component.tree_295102',2,22,36,'/admin/index/samplepage?page=/sample/component/tree/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(94,'颜色选择器','static.sample.component.colorpicker_5bd1f9',2,23,36,'/admin/index/samplepage?page=/sample/component/colorpicker/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(95,'滑块组件','static.sample.component.slider_698e93',2,24,36,'/admin/index/samplepage?page=/sample/component/slider/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(96,'评分','static.sample.component.rate_4f7593',2,25,36,'/admin/index/samplepage?page=/sample/component/rate/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(97,'轮播','static.sample.component.carousel_841f07',2,26,36,'/admin/index/samplepage?page=/sample/component/carousel/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(98,'流加载','static.sample.component.flow_038602',2,27,36,'/admin/index/samplepage?page=/sample/component/flow/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(99,'工具','static.sample.component.util_42a706',2,28,36,'/admin/index/samplepage?page=/sample/component/util/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(100,'代码修饰','static.sample.component.code_770d7a',2,29,36,'/admin/index/samplepage?page=/sample/component/code/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(101,'国际化','static.sample.component.i18n_3b9588',2,30,36,'/admin/index/samplepage?page=/sample/component/i18n/index.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(102,'页面','static.sample.pages',1,4,33,'','layui-icon-template',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(103,'个人主页','static.sample.pages.node_ede94883',2,1,102,'/admin/index/samplepage?page=/sample/template/personalpage.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(104,'通讯录','static.sample.pages.node_01bf276d',2,2,102,'/admin/index/samplepage?page=/sample/template/addresslist.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:59',_binary '\0'),(105,'客户列表','static.sample.pages.node_41028168',2,3,102,'/admin/index/samplepage?page=/sample/template/caller.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(106,'商品列表','static.sample.pages.node_ea04fa50',2,4,102,'/admin/index/samplepage?page=/sample/template/goodslist.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(107,'留言板','static.sample.pages.node_1b1e10d4',2,5,102,'/admin/index/samplepage?page=/sample/template/msgboard.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(108,'搜索结果','static.sample.pages.node_bd5b16fe',2,6,102,'/admin/index/samplepage?page=/sample/template/search.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:59',_binary '\0'),(109,'注册','static.sample.pages.node_bdca0c33',2,7,102,'/index/login/reg','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(110,'登入','static.sample.pages.node_8393f551',2,8,102,'/index/login/','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(111,'忘记密码','static.sample.pages.node_4db5837d',2,9,102,'/index/login/forget','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(112,'404 页','static.sample.pages.node_004e506f',2,10,102,'/admin/index/samplepage?page=/sample/template/tips/404.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(113,'出错页','static.sample.pages.node_078beed7',2,11,102,'/admin/index/samplepage?page=/sample/template/tips/error.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(114,'iframe - Bing','static.sample.pages.node_b42a8311',2,12,102,'//cn.bing.com/','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(115,'社区系统','static.sample.forum',1,5,33,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(116,'帖子列表','static.sample.forum.list_961c86',2,1,115,'/admin/index/samplepage?page=/sample/app/forum/list.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:59',_binary '\0'),(117,'回帖列表','static.sample.forum.replys_4dbcde',2,2,115,'/admin/index/samplepage?page=/sample/app/forum/replys.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(118,'工单系统','static.sample.workorder_757e89',2,6,33,'/admin/index/samplepage?page=/sample/app/workorder/list.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:59',_binary '\0'),(119,'高级','static.sample.advance',1,7,33,'','layui-icon-senior',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(120,'WebIM UI','static.sample.advance.node_456f28f7',2,1,119,'/admin/index/samplepage?page=/sample/senior/im/','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(121,'Echarts','static.sample.advance.echarts',1,2,119,'','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(122,'折线图','static.sample.advance.echarts.node_b8da5253',2,1,121,'/admin/index/samplepage?page=/sample/senior/echarts/line.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(123,'柱状图','static.sample.advance.echarts.node_667fdd85',2,2,121,'/admin/index/samplepage?page=/sample/senior/echarts/bar.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:59',_binary '\0'),(124,'地图','static.sample.advance.echarts.node_7e882300',2,3,121,'/admin/index/samplepage?page=/sample/senior/echarts/map.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:58',_binary '\0'),(125,'邮件服务','static.sample.node_73e35716',2,8,33,'/admin/index/samplepage?page=/sample/set/system/email.html','#',0,_binary '',_binary '',_binary '','system','2026-06-12 14:41:03','system','2026-06-13 14:26:59',_binary '\0'),(130,'类型浏览','sys.dicttype.view',3,10,30,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 15:41:12','system','2026-06-18 09:04:51',_binary '\0'),(131,'类型添加','sys.dicttype.add',3,20,30,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 15:41:12','system','2026-06-18 09:04:51',_binary '\0'),(132,'类型编辑','sys.dicttype.edit',3,30,30,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 15:41:12','system','2026-06-18 09:04:51',_binary '\0'),(133,'类型删除','sys.dicttype.delete',3,40,30,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 15:41:12','system','2026-06-18 09:04:51',_binary '\0'),(134,'数据浏览','sys.dictdata.view',3,50,30,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 15:41:12','system','2026-06-18 09:04:51',_binary '\0'),(135,'数据添加','sys.dictdata.add',3,60,30,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 15:41:12','system','2026-06-18 09:04:51',_binary '\0'),(136,'数据编辑','sys.dictdata.edit',3,70,30,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 15:41:12','system','2026-06-18 09:04:51',_binary '\0'),(137,'数据删除','sys.dictdata.delete',3,80,30,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 15:41:12','system','2026-06-18 09:04:51',_binary '\0'),(138,'浏览','sys.version.view',3,10,31,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 16:00:23','system','2026-06-18 09:04:51',_binary '\0'),(139,'添加','sys.version.add',3,20,31,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 16:00:23','system','2026-06-18 09:04:51',_binary '\0'),(140,'编辑','sys.version.edit',3,30,31,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 16:00:23','system','2026-06-18 09:04:51',_binary '\0'),(141,'删除','sys.version.delete',3,40,31,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 16:00:23','system','2026-06-18 09:04:51',_binary '\0'),(142,'浏览','sys.notice.view',3,10,23,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 18:01:16','system','2026-06-18 09:04:51',_binary '\0'),(143,'添加','sys.notice.add',3,20,23,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 18:01:16','system','2026-06-18 09:04:51',_binary '\0'),(144,'编辑','sys.notice.edit',3,30,23,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 18:01:16','system','2026-06-18 09:04:51',_binary '\0'),(145,'删除','sys.notice.delete',3,40,23,'','#',0,_binary '',_binary '',_binary '','system','2026-06-15 18:01:16','system','2026-06-18 09:04:51',_binary '\0'),(146,'上传图片','sys.file.image',3,999,22,'','#',0,_binary '',_binary '',_binary '','system','2026-06-16 09:33:16','system','2026-06-18 09:04:51',_binary '\0'),(147,'上传视频','sys.file.video',3,1000,22,'','#',0,_binary '',_binary '',_binary '','system','2026-06-16 09:51:25','system','2026-06-18 09:04:51',_binary '\0'),(154,'消息中心','sys.message',2,5,8,'/admin/message/index','layui-icon-notice',0,_binary '',_binary '',_binary '','system','2026-06-16 16:31:28','system','2026-06-18 09:04:51',_binary '\0'),(155,'浏览','sys.message.view',3,10,154,'','#',0,_binary '',_binary '',_binary '','system','2026-06-16 16:31:28','system','2026-06-18 09:04:51',_binary '\0'),(156,'新增','sys.message.add',3,20,154,'','#',0,_binary '',_binary '',_binary '','system','2026-06-16 16:31:28','system','2026-06-18 09:04:51',_binary '\0'),(157,'编辑','sys.message.edit',3,30,154,'','#',0,_binary '',_binary '',_binary '','system','2026-06-16 16:31:28','system','2026-06-18 09:04:51',_binary '\0'),(158,'删除','sys.message.delete',3,40,154,'','#',0,_binary '',_binary '',_binary '','system','2026-06-16 16:31:28','system','2026-06-18 09:04:51',_binary '\0'),(159,'内容管理','news',1,1,2,'','layui-icon-read',0,_binary '',_binary '',_binary '','system','2026-06-16 22:02:06','admin','2026-07-21 11:18:31',_binary '\0'),(160,'栏目管理','news.channel',2,10,159,'/news/channel/index','layui-icon-template-1',0,_binary '',_binary '',_binary '','system','2026-06-16 22:02:06','admin','2026-07-21 11:18:31',_binary '\0'),(161,'浏览','news.channel.view',3,10,160,'','#',0,_binary '',_binary '',_binary '','system','2026-06-16 22:02:06','system','2026-07-21 11:18:31',_binary '\0'),(165,'内容管理','news.article',2,20,159,'/news/article/index','layui-icon-file-b',0,_binary '',_binary '',_binary '','system','2026-06-16 22:02:06','system','2026-07-21 11:18:31',_binary '\0'),(166,'浏览','news.article.view',3,10,165,'','#',0,_binary '',_binary '',_binary '','system','2026-06-16 22:02:06','system','2026-07-21 11:18:31',_binary '\0'),(170,'模板管理','news.template',2,30,159,'/news/template/index','layui-icon-layouts',0,_binary '',_binary '',_binary '','system','2026-06-16 22:02:06','system','2026-07-21 11:18:31',_binary '\0'),(171,'浏览','news.template.view',3,10,170,'','#',0,_binary '',_binary '',_binary '','system','2026-06-16 22:02:06','system','2026-07-21 11:18:31',_binary '\0'),(175,'评论管理','news.comment',2,40,159,'/news/comment/index','layui-icon-dialogue',0,_binary '',_binary '',_binary '','system','2026-06-16 22:02:06','system','2026-07-21 11:18:31',_binary '\0'),(176,'浏览','news.comment.view',3,10,175,'','#',0,_binary '',_binary '',_binary '','system','2026-06-16 22:02:06','system','2026-07-21 11:18:31',_binary '\0'),(179,'新增','news.channel.add',3,20,160,'','#',0,_binary '',_binary '',_binary '','system','2026-06-17 14:56:56','system','2026-07-21 11:18:31',_binary '\0'),(180,'编辑','news.channel.edit',3,30,160,'','#',0,_binary '',_binary '',_binary '','system','2026-06-17 14:56:56','system','2026-07-21 11:18:31',_binary '\0'),(181,'删除','news.channel.delete',3,40,160,'','#',0,_binary '',_binary '',_binary '','system','2026-06-17 14:56:56','system','2026-07-21 11:18:31',_binary '\0'),(182,'新增','news.article.add',3,20,165,'','#',0,_binary '',_binary '',_binary '','system','2026-06-17 14:56:56','system','2026-07-21 11:18:31',_binary '\0'),(183,'编辑','news.article.edit',3,30,165,'','#',0,_binary '',_binary '',_binary '','system','2026-06-17 14:56:56','system','2026-07-21 11:18:31',_binary '\0'),(184,'删除','news.article.delete',3,40,165,'','#',0,_binary '',_binary '',_binary '','system','2026-06-17 14:56:56','system','2026-07-21 11:18:31',_binary '\0'),(185,'新增','news.template.add',3,20,170,'','#',0,_binary '',_binary '',_binary '','system','2026-06-17 14:56:56','system','2026-07-21 11:18:31',_binary '\0'),(186,'编辑','news.template.edit',3,30,170,'','#',0,_binary '',_binary '',_binary '','system','2026-06-17 14:56:56','system','2026-07-21 11:18:31',_binary '\0'),(187,'删除','news.template.delete',3,40,170,'','#',0,_binary '',_binary '',_binary '','system','2026-06-17 14:56:56','system','2026-07-21 11:18:31',_binary '\0'),(188,'审核','news.comment.audit',3,20,175,'','#',0,_binary '',_binary '',_binary '','system','2026-06-17 14:56:56','system','2026-07-21 11:18:31',_binary '\0'),(189,'删除','news.comment.delete',3,30,175,'','#',0,_binary '',_binary '',_binary '','system','2026-06-17 14:56:56','system','2026-07-21 11:18:31',_binary '\0'),(193,'浏览','sys.member.view',3,10,10,'','#',0,_binary '',_binary '',_binary '','system','2026-06-18 09:02:23','system','2026-06-18 09:02:23',_binary '\0'),(194,'新增','sys.member.add',3,20,10,'','#',0,_binary '',_binary '',_binary '','system','2026-06-18 09:02:23','system','2026-06-18 09:02:23',_binary '\0'),(195,'编辑','sys.member.edit',3,30,10,'','#',0,_binary '',_binary '',_binary '','system','2026-06-18 09:02:23','system','2026-06-18 09:02:23',_binary '\0'),(196,'删除','sys.member.delete',3,40,10,'','#',0,_binary '',_binary '',_binary '','system','2026-06-18 09:02:23','system','2026-06-18 09:02:23',_binary '\0'),(197,'浏览','sys.settings.view',3,10,29,'','#',0,_binary '',_binary '',_binary '','system','2026-06-18 09:02:23','system','2026-06-18 09:57:18',_binary '\0'),(198,'保存','sys.settings.save',3,20,29,'','#',0,_binary '',_binary '',_binary '','system','2026-06-18 09:02:23','system','2026-06-18 09:57:18',_binary '\0'),(199,'站点管理','news.site',2,5,159,'/news/site/index','layui-icon-website',0,_binary '',_binary '',_binary '','system','2026-06-18 09:37:34','system','2026-07-21 11:18:31',_binary ''),(200,'浏览','news.site.view',3,10,199,'','#',0,_binary '',_binary '',_binary '','system','2026-06-18 09:37:34','system','2026-07-21 11:18:31',_binary '\0'),(201,'新增','news.site.add',3,20,199,'','#',0,_binary '',_binary '',_binary '','system','2026-06-18 09:37:34','system','2026-07-21 11:18:31',_binary '\0'),(202,'编辑','news.site.edit',3,30,199,'','#',0,_binary '',_binary '',_binary '','system','2026-06-18 09:37:34','system','2026-07-21 11:18:31',_binary '\0'),(203,'删除','news.site.delete',3,40,199,'','#',0,_binary '',_binary '',_binary '','system','2026-06-18 09:37:34','system','2026-07-21 11:18:31',_binary '\0'),(204,'订单管理','sys.pay_order',2,6,208,'/admin/pay_order/index','layui-icon-rmb',0,_binary '',_binary '',_binary '','system','2026-06-22 21:32:51','admin','2026-06-23 14:16:47',_binary '\0'),(205,'浏览','sys.pay_order.view',3,10,204,'','',0,_binary '',_binary '',_binary '','system','2026-06-22 21:32:51','system','2026-06-22 21:32:51',_binary '\0'),(206,'同步','sys.pay_order.sync',3,20,204,'','',0,_binary '',_binary '',_binary '','system','2026-06-22 21:32:51','system','2026-06-22 21:32:51',_binary '\0'),(207,'关闭','sys.pay_order.close',3,30,204,'','',0,_binary '',_binary '',_binary '','system','2026-06-22 21:32:51','system','2026-06-22 21:32:51',_binary '\0'),(208,'支付管理','pay',1,10,2,'','layui-icon-rmb',0,_binary '',_binary '',_binary '','admin','2026-06-23 14:14:34','admin','2026-07-21 16:45:50',_binary '\0');
/*!40000 ALTER TABLE `quanjing_sys_menu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_message`
--

DROP TABLE IF EXISTS `quanjing_sys_message`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_message` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '消息ID',
  `user_id` bigint NOT NULL DEFAULT '0' COMMENT '接收会员ID',
  `user_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'member' COMMENT '接收用户类型',
  `content` varchar(1024) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '模版内容',
  `biz_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system' COMMENT '业务类型',
  `sender_id` bigint NOT NULL DEFAULT '0' COMMENT '发送人ID',
  `sender_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system' COMMENT '发送人类型',
  `title` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '消息标题',
  `summary` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '消息摘要',
  `sender_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '发送人',
  `read_status` tinyint NOT NULL DEFAULT '0' COMMENT '已读状态（0未读 1已读）',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '消息状态（0正常 1关闭）',
  `read_time` datetime DEFAULT NULL COMMENT '阅读时间',
  `send_time` datetime DEFAULT NULL COMMENT '发送时间',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_user_id` (`user_id`),
  KEY `idx_sender_id` (`sender_id`),
  KEY `idx_user_id_read_status` (`user_id`,`read_status`),
  KEY `idx_user_id_status` (`user_id`,`status`),
  KEY `idx_biz_type` (`biz_type`),
  KEY `idx_send_time` (`send_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='站内信消息表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_message`
--

LOCK TABLES `quanjing_sys_message` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_message` DISABLE KEYS */;
/*!40000 ALTER TABLE `quanjing_sys_message` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_notice`
--

DROP TABLE IF EXISTS `quanjing_sys_notice`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_notice` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '公告ID',
  `title` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '公告标题',
  `summary` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '公告摘要',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '公告内容',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `type` tinyint NOT NULL DEFAULT '1' COMMENT '公告类型（1通知 2公告）',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '公告状态（0正常 1关闭）',
  `sort` int NOT NULL DEFAULT '0' COMMENT '显示顺序',
  `is_top` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否置顶',
  `publish_time` datetime DEFAULT NULL COMMENT '发布时间',
  `expire_time` datetime DEFAULT NULL COMMENT '过期时间',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_type_status` (`type`,`status`),
  KEY `idx_publish_time` (`publish_time`),
  KEY `idx_sort` (`sort`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='通知公告表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_notice`
--

LOCK TABLES `quanjing_sys_notice` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_notice` DISABLE KEYS */;
INSERT INTO `quanjing_sys_notice` VALUES (2,'后台系统功能升级通知','本周将对后台管理系统进行功能升级，期间部分模块会短时维护。','<p>为持续提升后台管理体验，计划于本周五晚间进行系统功能升级。</p><p>升级内容包含菜单权限优化、字典管理增强和通知公告功能完善。</p><p>如遇短时不可用，请稍后重试。</p>','测试数据：升级通知',1,0,10,_binary '','2026-06-16 09:00:00','2026-06-30 23:59:59','system','2026-06-16 10:18:44','system','2026-06-16 10:18:44',_binary '\0'),(3,'关于角色权限调整的公告','角色授权策略已按目录、菜单、按钮三级结构完成梳理。','<p>系统已完成权限模型调整，菜单类型统一为目录、菜单、按钮三类。</p><p>请各业务管理员重新核对角色授权范围，避免遗漏按钮权限。</p>','测试数据：权限公告',2,0,20,_binary '','2026-06-16 10:00:00','2026-07-05 23:59:59','system','2026-06-16 10:18:44','system','2026-06-16 10:18:44',_binary '\0'),(4,'通知公告模块上线说明','后台新增通知公告管理，可维护标题、摘要、富文本内容和发布时效。','<p>通知公告模块现已上线，支持：</p><p>1. 摘要多行输入；</p><p>2. 富文本内容编辑；</p><p>3. 发布时间与过期时间设置；</p><p>4. 置顶与排序控制。</p>','测试数据：模块说明',1,0,30,_binary '\0','2026-06-16 11:00:00','2026-07-16 23:59:59','system','2026-06-16 10:18:44','system','2026-06-16 10:18:44',_binary '\0'),(5,'数据字典维护规范提醒','字典类型与字典数据已拆分独立维护，请按编码规范录入。','<p>字典管理已改为字典类型和字典数据独立维护。</p><p>新增或修改时，请保证类型编码唯一、数据值明确、排序合理。</p>','测试数据：字典规范',1,0,40,_binary '\0','2026-06-16 12:00:00','2026-07-10 23:59:59','system','2026-06-16 10:18:44','system','2026-06-16 10:18:44',_binary '\0'),(6,'版本管理功能试运行通知','版本记录模块已开放试运行，用于维护升级说明和版本变更记录。','<p>版本管理模块现处于试运行阶段。</p><p>请在录入版本信息时补充版本号、版本名称、发布时间和升级内容，便于后续追踪。</p>','测试数据：版本管理',2,0,50,_binary '\0','2026-06-16 13:00:00','2026-08-01 23:59:59','system','2026-06-16 10:18:44','system','2026-06-16 10:18:44',_binary '\0'),(7,'角色授权弹窗体验优化完成','角色授权窗口尺寸、滚动条和树结构展示已完成优化。','<p>本次优化主要解决授权窗口双滚动条、尺寸过大和树节点图标展示不统一的问题。</p><p>请相关同事体验并反馈使用感受。</p>','测试数据：授权弹窗',1,0,60,_binary '\0','2026-06-16 14:00:00','2026-07-20 23:59:59','system','2026-06-16 10:18:44','system','2026-06-16 10:18:44',_binary '\0'),(8,'富文本编辑器上传能力更新','富文本编辑器现已支持图片和视频上传，满足通知内容多媒体展示需求。','<p>富文本编辑器已接入资源上传能力。</p><p>当前支持图片上传和视频上传，适用于通知公告正文维护。</p><p>请注意资源大小限制并合理压缩素材。</p>','测试数据：富文本上传',2,0,70,_binary '\0','2026-06-16 15:00:00','2026-08-15 23:59:59','system','2026-06-16 10:18:44','system','2026-06-16 10:18:44',_binary '\0'),(9,'系统登录页展示方式调整','登录页已改为非 iframe 展示，提升独立访问和跳转体验。','<p>根据使用反馈，登录页面已取消 iframe 嵌套模式。</p><p>后续若未登录访问后台，将直接跳转到独立登录页。</p>','测试数据：登录页调整',1,0,80,_binary '\0','2026-06-16 16:00:00','2026-07-31 23:59:59','system','2026-06-16 10:18:44','system','2026-06-16 10:18:44',_binary '\0'),(10,'通知公告演示数据（关闭示例）','此条为关闭状态的示例数据，用于验证状态筛选与列表展示。','<p>这是一条关闭状态的演示公告。</p><p>可用于测试列表状态筛选、详情读取和编辑回显。</p>','测试数据：关闭状态',2,1,90,_binary '\0','2026-06-16 17:00:00','2026-06-25 23:59:59','system','2026-06-16 10:18:44','system','2026-06-16 10:18:44',_binary '\0'),(11,'通知公告演示数据（长期有效）','此条为长期有效示例，未设置过期时间，用于验证空过期时间场景。','<p>这是一条未设置过期时间的长期有效公告。</p><p>适用于测试空过期时间下的列表排序和详情回显。</p>','测试数据：长期有效',1,0,100,_binary '\0','2026-06-16 18:00:00',NULL,'system','2026-06-16 10:18:44','system','2026-06-16 10:18:44',_binary '\0');
/*!40000 ALTER TABLE `quanjing_sys_notice` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_operate_log`
--

DROP TABLE IF EXISTS `quanjing_sys_operate_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_operate_log` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '访问ID',
  `log_type` bigint NOT NULL COMMENT '日志类型',
  `trace_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '链路追踪编号',
  `user_id` bigint NOT NULL DEFAULT '0' COMMENT '用户编号',
  `user_type` tinyint NOT NULL DEFAULT '0' COMMENT '用户类型',
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '用户账号',
  `result` tinyint NOT NULL COMMENT '登陆结果',
  `user_ip` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '用户 IP',
  `user_agent` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '浏览器 UA',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`) USING BTREE,
  KEY `idx_username` (`username`) USING BTREE,
  KEY `idx_create_time` (`create_time`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统访问记录';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_operate_log`
--

LOCK TABLES `quanjing_sys_operate_log` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_operate_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `quanjing_sys_operate_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_pay_order`
--

DROP TABLE IF EXISTS `quanjing_sys_pay_order`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_pay_order` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `driver` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '支付驱动',
  `method` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '支付方式',
  `out_trade_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '商户订单号',
  `trade_no` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '第三方交易号',
  `out_refund_no` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '商户退款单号',
  `subject` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '支付标题',
  `description` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '支付描述',
  `amount_fen` int NOT NULL DEFAULT '0' COMMENT '订单金额分',
  `refund_amount_fen` int NOT NULL DEFAULT '0' COMMENT '累计退款金额分',
  `currency` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CNY' COMMENT '币种',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态 0待支付 1已支付 2已退款 3已关闭 4失败',
  `status_text` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' COMMENT '状态文本',
  `payer_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'guest' COMMENT '支付人类型',
  `payer_id` int NOT NULL DEFAULT '0' COMMENT '支付人ID',
  `payer_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '支付人名称',
  `openid` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '微信openid',
  `source_app` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'api' COMMENT '来源应用',
  `client_ip` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '客户端IP',
  `attach` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '附加数据',
  `business_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '业务类型',
  `business_id` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '业务ID',
  `channel_request` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '渠道请求参数',
  `channel_response` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '渠道响应参数',
  `notify_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '异步通知原始数据',
  `extra` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '扩展数据',
  `paid_time` datetime DEFAULT NULL COMMENT '支付成功时间',
  `refund_time` datetime DEFAULT NULL COMMENT '退款时间',
  `notify_time` datetime DEFAULT NULL COMMENT '通知时间',
  `last_error` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '最后错误信息',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT NULL COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT NULL COMMENT '更新时间',
  `deleted` tinyint NOT NULL DEFAULT '0' COMMENT '删除标记',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_out_trade_no` (`out_trade_no`),
  KEY `idx_trade_no` (`trade_no`),
  KEY `idx_business` (`business_type`,`business_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='统一支付订单表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_pay_order`
--

LOCK TABLES `quanjing_sys_pay_order` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_pay_order` DISABLE KEYS */;
/*!40000 ALTER TABLE `quanjing_sys_pay_order` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_role`
--

DROP TABLE IF EXISTS `quanjing_sys_role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_role` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '角色ID',
  `code` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '角色权限字符串',
  `name` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '角色名称',
  `sort` int NOT NULL COMMENT '显示顺序',
  `status` tinyint NOT NULL COMMENT '角色状态（0正常 1停用）',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='角色信息表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_role`
--

LOCK TABLES `quanjing_sys_role` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_role` DISABLE KEYS */;
INSERT INTO `quanjing_sys_role` VALUES (1,'01','超级管理员',0,0,'','system','2026-06-10 15:27:14','system','2026-06-10 15:27:14',_binary '\0'),(2,'02','内容管理员',0,0,'','system','2026-06-11 10:16:17','system','2026-06-11 10:16:17',_binary '\0');
/*!40000 ALTER TABLE `quanjing_sys_role` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_role_menu`
--

DROP TABLE IF EXISTS `quanjing_sys_role_menu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_role_menu` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '自增编号',
  `role_id` bigint NOT NULL COMMENT '角色ID',
  `menu_id` bigint NOT NULL COMMENT '菜单ID',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_role_menu` (`role_id`,`menu_id`),
  KEY `idx_role_id` (`role_id`) USING BTREE,
  KEY `idx_menu_id` (`menu_id`)
) ENGINE=InnoDB AUTO_INCREMENT=138 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='角色和菜单关联表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_role_menu`
--

LOCK TABLES `quanjing_sys_role_menu` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_role_menu` DISABLE KEYS */;
INSERT INTO `quanjing_sys_role_menu` VALUES (34,1,159,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(35,1,160,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(36,1,161,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(37,1,179,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(38,1,180,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(39,1,181,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(40,1,165,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(41,1,166,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(42,1,182,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(43,1,183,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(44,1,184,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(45,1,170,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(46,1,171,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(47,1,185,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(48,1,186,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(49,1,187,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(50,1,175,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(51,1,176,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(52,1,188,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(53,1,189,'','2026-06-17 17:54:15','system','2026-06-18 09:37:34',_binary '\0'),(74,1,199,'','2026-06-18 09:37:34','','2026-06-18 09:37:34',_binary '\0'),(75,1,200,'','2026-06-18 09:37:34','','2026-06-18 09:37:34',_binary '\0'),(76,1,201,'','2026-06-18 09:37:34','','2026-06-18 09:37:34',_binary '\0'),(77,1,202,'','2026-06-18 09:37:34','','2026-06-18 09:37:34',_binary '\0'),(78,1,203,'','2026-06-18 09:37:34','','2026-06-18 09:37:34',_binary '\0'),(119,2,1,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(120,2,161,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(121,2,179,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(122,2,180,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(123,2,181,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(124,2,166,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(125,2,182,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(126,2,183,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(127,2,184,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(128,2,171,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(129,2,185,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(130,2,186,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(131,2,187,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(132,2,176,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(133,2,188,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(134,2,189,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(135,2,205,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(136,2,206,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0'),(137,2,207,'','2026-07-21 19:05:39','','2026-07-21 19:05:39',_binary '\0');
/*!40000 ALTER TABLE `quanjing_sys_role_menu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_upload_file`
--

DROP TABLE IF EXISTS `quanjing_sys_upload_file`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_upload_file` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `driver` varchar(20) NOT NULL DEFAULT 'local',
  `disk` varchar(20) NOT NULL DEFAULT '',
  `bucket` varchar(128) NOT NULL DEFAULT '',
  `region` varchar(64) NOT NULL DEFAULT '',
  `endpoint` varchar(255) NOT NULL DEFAULT '',
  `object_key` varchar(255) NOT NULL DEFAULT '',
  `storage_path` varchar(255) NOT NULL DEFAULT '',
  `url` varchar(500) NOT NULL DEFAULT '',
  `name` varchar(255) NOT NULL DEFAULT '',
  `original_name` varchar(255) NOT NULL DEFAULT '',
  `extension` varchar(20) NOT NULL DEFAULT '',
  `mime_type` varchar(100) NOT NULL DEFAULT '',
  `size` bigint unsigned NOT NULL DEFAULT '0',
  `etag` varchar(255) NOT NULL DEFAULT '',
  `scene` varchar(30) NOT NULL DEFAULT 'file',
  `uploader_type` varchar(30) NOT NULL DEFAULT 'guest',
  `uploader_id` bigint unsigned NOT NULL DEFAULT '0',
  `source_app` varchar(30) NOT NULL DEFAULT 'api',
  `status` tinyint NOT NULL DEFAULT '0',
  `creator` varchar(64) NOT NULL DEFAULT '',
  `updater` varchar(64) NOT NULL DEFAULT '',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `deleted` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `idx_scene` (`scene`),
  KEY `idx_uploader` (`uploader_type`,`uploader_id`),
  KEY `idx_object_key` (`object_key`),
  KEY `idx_deleted` (`deleted`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_upload_file`
--

LOCK TABLES `quanjing_sys_upload_file` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_upload_file` DISABLE KEYS */;
INSERT INTO `quanjing_sys_upload_file` VALUES (1,'local','local','','','','','uploads/image/20260625/144200_4f2f240f9a36.png','/uploads/image/20260625/144200_4f2f240f9a36.png','144200_4f2f240f9a36.png','1.png','png','image/png',29910,'aa96ed18ea880f98d0d199edfc221d46','image','guest',0,'api',0,'guest','guest','2026-06-25 14:42:01','2026-06-25 14:42:01',0),(2,'s3','s3','quanjingxr','us-east-1','https://oss-cn-beijing.aliyuncs.com','uploads/image/20260625/145221_121885fa7d11.png','uploads/image/20260625/145221_121885fa7d11.png','https://cdn.quanjingxr.com/uploads/image/20260625/145221_121885fa7d11.png','145221_121885fa7d11.png','1.png','png','image/png',29910,'\"AA96ED18EA880F98D0D199EDFC221D46\"','image','guest',0,'api',0,'guest','guest','2026-06-25 14:52:22','2026-06-25 14:52:22',0),(3,'s3','s3','quanjingxr','us-east-1','https://oss-cn-beijing.aliyuncs.com','uploads/image/20260625/150500_63b5392534d5.png','uploads/image/20260625/150500_63b5392534d5.png','https://cdn.quanjingxr.com/uploads/image/20260625/150500_63b5392534d5.png','150500_63b5392534d5.png','3.png','png','image/png',24134,'\"C26B36D0150DF71973D867F47E7B81C8\"','image','guest',0,'api',0,'guest','guest','2026-06-25 15:05:01','2026-06-25 15:05:01',0);
/*!40000 ALTER TABLE `quanjing_sys_upload_file` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_user`
--

DROP TABLE IF EXISTS `quanjing_sys_user`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_user` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '用户ID',
  `username` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '用户账号',
  `password` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '密码',
  `nickname` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '用户昵称',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `email` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '用户邮箱',
  `mobile` varchar(11) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '手机号码',
  `sex` tinyint DEFAULT '0' COMMENT '用户性别',
  `avatar` varchar(512) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '头像地址',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '帐号状态（0正常 1停用）',
  `login_ip` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '最后登录IP',
  `login_date` datetime DEFAULT NULL COMMENT '最后登录时间',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_username` (`username`),
  UNIQUE KEY `uk_mobile` (`mobile`),
  UNIQUE KEY `uk_email` (`email`),
  KEY `idx_mobile` (`mobile`) USING BTREE,
  KEY `idx_email` (`email`) USING BTREE,
  KEY `idx_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统用户表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_user`
--

LOCK TABLES `quanjing_sys_user` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_user` DISABLE KEYS */;
INSERT INTO `quanjing_sys_user` VALUES (1,'admin','$2y$10$i9agGo1zXY0pWbi7nrLuY.XVGmXsMZHUKFK7gW5bBgxuJOLoRNUIu','管理员','','t@360vr.cn','15888888888',1,'/uploads/20260610/094024_4136324a445e.png',0,'112.233.118.173','2026-07-21 18:45:47','system','2026-06-10 09:19:08','admin','2026-07-21 18:45:48',_binary '\0'),(2,'test','','admin','','t1@360vr.cn','15999999999',1,'',0,'',NULL,'system','2026-06-10 14:56:05','system','2026-06-10 14:56:05',_binary '\0');
/*!40000 ALTER TABLE `quanjing_sys_user` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_user_role`
--

DROP TABLE IF EXISTS `quanjing_sys_user_role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_user_role` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '自增编号',
  `user_id` bigint NOT NULL COMMENT '用户ID',
  `role_id` bigint NOT NULL COMMENT '角色ID',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uk_user_role` (`user_id`,`role_id`),
  KEY `idx_user_id` (`user_id`) USING BTREE,
  KEY `idx_role_id` (`role_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户和角色关联表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_user_role`
--

LOCK TABLES `quanjing_sys_user_role` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_user_role` DISABLE KEYS */;
INSERT INTO `quanjing_sys_user_role` VALUES (1,2,1,'','2026-06-11 09:11:43','','2026-06-11 09:11:43',_binary '\0'),(3,1,1,'','2026-06-11 11:20:46','','2026-06-11 11:20:46',_binary '\0'),(4,1,2,'','2026-06-11 11:20:46','','2026-06-11 11:20:46',_binary '\0');
/*!40000 ALTER TABLE `quanjing_sys_user_role` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quanjing_sys_version`
--

DROP TABLE IF EXISTS `quanjing_sys_version`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `quanjing_sys_version` (
  `id` bigint NOT NULL AUTO_INCREMENT COMMENT '版本ID',
  `version_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '版本名称',
  `version_no` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '版本号',
  `version_code` int NOT NULL DEFAULT '0' COMMENT '内部版本号',
  `platform` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'web' COMMENT '发布平台',
  `release_type` tinyint NOT NULL DEFAULT '1' COMMENT '发布类型（1正式 2测试 3灰度）',
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '状态（0启用 1停用）',
  `force_update` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否强制更新',
  `download_url` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '下载地址',
  `release_time` datetime DEFAULT NULL COMMENT '发布时间',
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci COMMENT '更新说明',
  `remark` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT '备注',
  `creator` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '创建者',
  `create_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT '创建时间',
  `updater` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT '' COMMENT '更新者',
  `update_time` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
  `deleted` bit(1) NOT NULL DEFAULT b'0' COMMENT '是否删除',
  PRIMARY KEY (`id`),
  KEY `idx_status` (`status`),
  KEY `idx_release_time` (`release_time`),
  KEY `idx_platform_version` (`platform`,`version_no`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='系统版本表';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quanjing_sys_version`
--

LOCK TABLES `quanjing_sys_version` WRITE;
/*!40000 ALTER TABLE `quanjing_sys_version` DISABLE KEYS */;
INSERT INTO `quanjing_sys_version` VALUES (2,'菜单模板与侧边栏渲染优化','1.1.0',110,'web',1,0,_binary '\0','','2026-06-15 09:00:00','1. 调整后台侧边栏菜单生成方式。\n2. 菜单数据压入模板后由模板标签渲染。\n3. 修复菜单树图标 class 缺失导致显示异常的问题。','对应历史提交：菜单模板调整','system','2026-06-15 16:07:56','system','2026-06-15 16:07:56',_binary '\0'),(3,'注解路由与 Action 权限支持','1.2.0',120,'web',1,0,_binary '\0','','2026-06-15 10:00:00','1. 新增通用权限注解能力。\n2. 管理后台控制器支持通过 Permission 注解校验访问权限。\n3. admin 超级用户保留所有菜单和操作访问权。','对应历史提交：权限注解','system','2026-06-15 16:07:56','system','2026-06-15 16:07:56',_binary '\0'),(4,'按钮权限与前端显示控制','1.3.0',130,'web',1,0,_binary '\0','','2026-06-15 11:00:00','1. 全局函数增加按钮权限检测。\n2. 前端模板可按按钮权限控制新增、编辑、删除等按钮显示。\n3. 菜单权限类型按目录、菜单、按钮进行梳理。','对应历史提交：按纽权限控制','system','2026-06-15 16:07:56','system','2026-06-15 16:07:56',_binary '\0'),(5,'角色授权页体验优化','1.4.0',140,'web',1,0,_binary '\0','','2026-06-15 12:00:00','1. 优化角色授权弹窗宽高。\n2. 修复授权页双滚动条问题。\n3. 授权树增加菜单 icon 属性展示支持。','对应历史提交：授权页样式调整','system','2026-06-15 16:07:56','system','2026-06-15 16:07:56',_binary '\0'),(6,'字典与版本管理模块上线','1.5.0',150,'web',1,0,_binary '\0','','2026-06-15 16:00:00','1. 新增字典类型和字典数据管理模块。\n2. 字典数据采用弹窗维护，类型和数据拆分为独立控制器及视图。\n3. 新增版本管理数据表、菜单权限、列表页和表单页。','对应历史提交：字典管理；当前新增：版本管理','system','2026-06-15 16:07:56','system','2026-06-15 16:07:56',_binary '\0');
/*!40000 ALTER TABLE `quanjing_sys_version` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'demo_quanjingcms'
--

--
-- Dumping routines for database 'demo_quanjingcms'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-07-30 18:44:48
