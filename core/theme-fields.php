<?php
/**
 * 文章自定义字段（Typecho 1.3 themePostFields 钩子）
 *
 * 在后台「撰写文章 → 自定义字段」中渲染为固定表单项，无需手动输入字段名。
 * 字段名与读取口径：
 *   type            文章类型：post 文章 / moment 动态
 *   summary         文章摘要（留空时取正文开头）
 *   cover           缩略图 URL（留空时使用封面池轮换）
 *   seo_keywords    SEO 关键词（英文逗号分隔）
 *   seo_description SEO 简介
 *   views           阅读量（由前端统计接口自动 +1）
 *   pinned          是否置顶（0 否 / 1 是）
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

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
            '选择「动态」后该内容归入动态流，不出现在首页文章列表与分类 / 标签页'
        );
        $layout->addItem($type);

        $summary = new Textarea(
            'summary',
            null,
            null,
            '文章摘要',
            '显示在文章卡片等列表位置；留空时自动取正文开头'
        );
        $layout->addItem($summary);

        $cover = new Text(
            'cover',
            null,
            null,
            '缩略图',
            '图片 URL（http/https 或站内绝对路径，如 /usr/uploads/xxx.jpg）；留空时从封面池轮换默认图'
        );
        if ($cover->input) {
            $cover->input->setAttribute('placeholder', 'https://example.com/cover.jpg');
        }
        $layout->addItem($cover);

        $seoKeywords = new Text(
            'seo_keywords',
            null,
            null,
            'SEO 关键词',
            '多个关键词用英文逗号分隔；留空时沿用站点关键词'
        );
        $layout->addItem($seoKeywords);

        $seoDescription = new Textarea(
            'seo_description',
            null,
            null,
            'SEO 简介',
            '用于 meta description / Open Graph；留空时依次回退文章摘要、站点简介'
        );
        $layout->addItem($seoDescription);

        $views = new Number(
            'views',
            null,
            '0',
            '阅读量',
            '文章阅读量（由前端统计接口自动累计）'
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
            '置顶文章排在首页与文章列表最前'
        );
        $layout->addItem($pinned);
    }
}
