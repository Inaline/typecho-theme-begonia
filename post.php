<?php
/**
 * 文章页
 *
 * 读取当前 Typecho 文章真实数据（标题、正文、日期、分类标签、自定义字段、评论），
 * 自定义字段 type=moment 时走动态详情布局（moments-cover + moment-item + 评论区）。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$currentPost = null;
$fromRequest = false;

try {
    if (isset($this) && is_object($this)) {
        $cid = isset($this->cid) ? (int)$this->cid : 0;
        if ($cid > 0) {
            $currentPost = begonia_query_post_by_cid($cid);
        }
        if (!$currentPost && isset($this->slug) && (string)$this->slug !== '') {
            $currentPost = begonia_query_post_by_slug((string)$this->slug);
        }
        if ($currentPost) {
            $fromRequest = true;
        }
    }
} catch (\Throwable $e) {
    $currentPost = null;
}

if (!$currentPost) {
    // CLI / 兜底：取最新一篇已发布文章
    try {
        $allPosts = begonia_query_collect_posts(['pinned_first' => false]);
        if ($allPosts) {
            $currentPost = $allPosts[0];
        }
    } catch (\Throwable $e) {
        $currentPost = null;
    }
}

$isMoment = false;

if ($currentPost) {
    $isMoment = ($currentPost['type'] ?? 'post') === 'moment';
    if (
        $isMoment
        && $fromRequest
        && PHP_SAPI !== 'cli'
        && empty($GLOBALS['__begonia_moment_route'])
        && !defined('__TYPECHO_ADMIN__')
    ) {
        // 动态只能通过说说专属链接访问，普通文章链接一律 404；
        // 后台预览（admin/preview.php）保留正常渲染
        begonia_error_respond(404, 'not_found', '页面未找到');
        exit;
    }
    $commentsData = begonia_query_post_comments($currentPost['cid']);

    // 阅读量改由前端 JS 调用 /api/stats/visits 累计，PHP 渲染不计数

    // 密码保护文章：正文使用 Typecho 的密码表单，不泄露真实正文与摘要
    $isHidden = false;
    try {
        if ($fromRequest && isset($this) && is_object($this)) {
            $isHidden = !empty($this->hidden);
        }
    } catch (\Throwable $e) {
        $isHidden = false;
    }
    if ($isHidden) {
        $protectedBody = '';
        try {
            $protectedBody = (string)$this->content;
        } catch (\Throwable $e) {
            $protectedBody = '';
        }
        $currentPost['title'] = (string)$this->title;
        $currentPost['body_html'] = $protectedBody;
        $currentPost['summary'] = '';
        $currentPost['seo_description'] = '';
        $currentPost['seo_keywords'] = '';
        $currentPost['headings'] = [];
        $currentPost['chars'] = 0;
        $currentPost['minutes'] = 1;
        $currentPost['tags'] = [];
        $currentPost['tag_terms'] = [];
        $currentPost['categories'] = [];
        $currentPost['category_terms'] = [];
        $currentPost['views'] = 0;
        $commentsData = ['total' => 0, 'threads' => []];
    } elseif (!empty($currentPost['is_protected'])) {
        // 已输入正确密码的密码保护文章：用 Typecho 渲染结果还原正文
        try {
            $currentPost['title'] = (string)$this->title;
            $content = (string)$this->content;
            $processed = begonia_query_apply_heading_ids($content);
            $currentPost['body_html'] = $processed['html'];
            $currentPost['headings'] = $processed['headings'];
            $plainRaw = html_entity_decode(strip_tags($processed['html']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $currentPost['chars'] = mb_strlen(preg_replace('/\s+/u', '', $plainRaw), 'UTF-8');
            $currentPost['minutes'] = max(1, (int)ceil($currentPost['chars'] / 400));
        } catch (\Throwable $e) {
            // 保持查询层结果
        }
    }

    if ($isMoment) {
        $page = begonia_page_moment_detail_post($currentPost);
        $page['comments_data'] = $commentsData;
        $moment = $page['moment'];
    } else {
        $adjacent = begonia_query_adjacent_posts($currentPost);
        $currentPost['prev_post'] = $adjacent['prev'];
        $currentPost['next_post'] = $adjacent['next'];
        $page = begonia_page_post($currentPost);
        $page['comments_data'] = $commentsData;
        $post = $page['post'];
    }
} else {
    // 数据库无文章时保留占位回退，保证模板仍可渲染
    try {
        if (isset($this) && is_object($this) && isset($this->fields) && isset($this->fields->type)) {
            $isMoment = (string)$this->fields->type === 'moment';
        }
    } catch (\Throwable $e) {
        $isMoment = false;
    }
    if ($isMoment) {
        $slug = '2026-12-06-194854';
        $page = begonia_page_moment_detail($slug);
        $moment = $page['moment'];
    } else {
        $postSlug = 'markdown-showcase';
        try {
            if (isset($this) && is_object($this) && isset($this->slug)) {
                $postSlug = (string)$this->slug;
            }
        } catch (\Throwable $e) {
            $postSlug = 'markdown-showcase';
        }
        $page = begonia_page_post($postSlug);
        $post = $page['post'];
    }
}

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);

if ($isMoment):
?>
<h1 class="visually-hidden"><?php echo begonia_e($page['title']); ?></h1>

<div class="container container--wide layout layout--sidebar-flow moments-layout moments-detail">
  <div class="layout-main">
    <article class="moments-card moments-card--single">
      <?php begonia_component('moments-cover.php', ['page' => $page]); ?>
      <div class="moments-list">
        <?php begonia_component('moment-item.php', ['moment' => $moment, 'detail' => true]); ?>
      </div>
    </article>

<?php if (!empty($page['comments_enabled'])): ?>
    <div class="moments-comments">
      <?php begonia_component('post-comments.php', ['page' => $page]); ?>
    </div>
<?php endif; ?>
  </div>

  <?php begonia_component('sidebar.php', ['page' => $page]); ?>
</div>
<?php
else:
?>
<article class="post-page">
  <?php begonia_component('post-hero.php', ['post' => $post]); ?>

  <div class="container container--wide layout layout--post">
    <div class="layout-main">
      <div class="post-content">
        <div class="markdown"><?php echo $post['body_html']; ?></div>
        <?php begonia_component('article-meta.php', ['post' => $post]); ?>
        <?php begonia_component('post-nav.php', ['post' => $post]); ?>
<?php if (!empty($page['comments_enabled'])): ?>
        <?php begonia_component('post-comments.php', ['page' => $page]); ?>
<?php endif; ?>
      </div>
    </div>
    <?php begonia_component('sidebar.php', ['page' => $page]); ?>
  </div>
</article>
<?php
endif;

begonia_component('page-end.php', ['page' => $page]);
