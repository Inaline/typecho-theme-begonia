<?php
/**
 * 文章 / 页面自定义字段（Typecho 1.3 themePostFields / themePageFields 钩子）
 *
 * 在后台「撰写文章 / 编辑页面 → 自定义字段」中渲染为固定表单项，无需手动输入字段名。
 * 文章字段名与读取口径：
 *   type            文章类型：post 文章 / moment 动态
 *   moment          动态结构化数据（仅动态使用，JSON：content / images / columns / markdown；
 *                   由撰写页脚本与服务端保存钩子维护，后台表单中隐藏）
 *   summary         文章摘要（留空时取正文开头）
 *   cover           缩略图 URL（留空时使用封面池轮换）
 *   seo_keywords    SEO 关键词（英文逗号分隔）
 *   seo_description SEO 简介
 *   views           阅读量（由前端统计接口自动 +1）
 *   pinned          是否置顶（0 否 / 1 是）
 * 页面字段名与读取口径：
 *   seo_keywords    SEO 关键词（英文逗号分隔）
 *   seo_description SEO 简介
 *   moments         动态页设置（仅模板为 page-moments.php 时使用，JSON：cover / avatar / name / bio；
 *                   由独立页面编辑页脚本维护，后台表单中隐藏）
 *   friends         友链页数据（仅模板为 page-plain.php 时使用，JSON 数组：name / url / desc /
 *                   avatar / cover / rss；由独立页面编辑页脚本维护，后台表单中隐藏）
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

use Typecho\Widget\Helper\Form\Element\Hidden;
use Typecho\Widget\Helper\Form\Element\Number;
use Typecho\Widget\Helper\Form\Element\Select;
use Typecho\Widget\Helper\Form\Element\Text;
use Typecho\Widget\Helper\Form\Element\Textarea;

if (!function_exists('themePostFields')) {
    /**
     * @param \Typecho\Widget\Helper\Layout $layout
     */
    function themePostFields($layout)
    {
        if (!is_object($layout)) {
            return;
        }

        $type = new Select(
            'type',
            [
                'post'   => '文章',
                'moment' => '动态',
            ],
            'post',
            '文章类型',
            '选择「动态」后，内容会显示在动态页，不出现在首页文章列表和分类页。'
        );
        $layout->addItem($type);

        // 动态结构化数据：后台不可见，由 admin/post-fields.js 读取回填并由保存钩子写入
        $moment = new Hidden(
            'moment',
            null,
            null,
            '动态数据',
            null
        );
        $layout->addItem($moment);

        $summary = new Textarea(
            'summary',
            null,
            null,
            '文章摘要',
            '显示在文章列表等位置；留空时自动截取正文开头。'
        );
        $layout->addItem($summary);

        $cover = new Text(
            'cover',
            null,
            null,
            '文章封面',
            '留空时自动使用默认封面。'
        );
        if ($cover->input) {
            $cover->input->setAttribute('placeholder', '粘贴图片链接');
        }
        $layout->addItem($cover);

        $seoKeywords = new Text(
            'seo_keywords',
            null,
            null,
            'SEO 关键词',
            '用逗号分隔；留空时使用站点关键词。'
        );
        $layout->addItem($seoKeywords);

        $seoDescription = new Textarea(
            'seo_description',
            null,
            null,
            'SEO 简介',
            '显示在搜索结果和分享卡片中；留空时使用文章摘要。'
        );
        $layout->addItem($seoDescription);

        $views = new Number(
            'views',
            null,
            '0',
            '阅读量',
            '文章被阅读的次数，系统会自动统计。'
        );
        if ($views->input) {
            $views->input->setAttribute('min', '0');
            $views->input->setAttribute('step', '1');
        }
        $layout->addItem($views);

        $pinned = new Select(
            'pinned',
            [
                '0' => '否',
                '1' => '是',
            ],
            '0',
            '是否置顶',
            '开启后，这篇文章会排在首页和文章列表的最前面。'
        );
        $layout->addItem($pinned);
    }
}

if (!function_exists('themePageFields')) {
    /**
     * @param \Typecho\Widget\Helper\Layout $layout
     */
    function themePageFields($layout)
    {
        if (!is_object($layout)) {
            return;
        }

        // 动态页设置：后台不可见，由 admin/page-fields.js 读取回填并序列化
        $moments = new Hidden(
            'moments',
            null,
            null,
            '动态页设置数据',
            null
        );
        $layout->addItem($moments);

        // 友链页数据：后台不可见，由 admin/page-fields.js 读取回填并序列化
        $friends = new Hidden(
            'friends',
            null,
            null,
            '友链页数据',
            null
        );
        $layout->addItem($friends);

        $seoKeywords = new Text(
            'seo_keywords',
            null,
            null,
            'SEO 关键词',
            '用逗号分隔；留空时使用站点关键词。'
        );
        $layout->addItem($seoKeywords);

        $seoDescription = new Textarea(
            'seo_description',
            null,
            null,
            'SEO 简介',
            '显示在搜索结果和分享卡片中；留空时自动生成。'
        );
        $layout->addItem($seoDescription);
    }
}
