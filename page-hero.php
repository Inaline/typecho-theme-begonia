<?php
/**
 * 带顶部大图的自定义页
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$currentPage = null;
$fromRequest = false;

try {
    if (isset($this) && is_object($this)) {
        $currentPage = begonia_query_current_page($this);
        if ($currentPage) {
            $fromRequest = true;
        }
    }
} catch (\Throwable $e) {
    $currentPage = null;
}

if ($currentPage) {
    $commentsData = begonia_query_post_comments($currentPage['cid']);

    // 密码保护页面：正文使用 Typecho 的密码表单，不泄露真实正文与摘要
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
        $currentPage['title'] = (string)$this->title;
        $currentPage['body_html'] = $protectedBody;
        $currentPage['summary'] = '';
        $currentPage['seo_description'] = '';
        $currentPage['seo_keywords'] = '';
        $currentPage['headings'] = [];
        $currentPage['chars'] = 0;
        $currentPage['minutes'] = 1;
        $commentsData = ['total' => 0, 'threads' => []];
    } elseif (!empty($currentPage['is_protected'])) {
        // 已输入正确密码的页面：用 Typecho 渲染结果还原正文
        try {
            $currentPage['title'] = (string)$this->title;
            $content = (string)$this->content;
            $processed = begonia_query_apply_heading_ids($content);
            $currentPage['body_html'] = $processed['html'];
            $currentPage['headings'] = $processed['headings'];
            $plainRaw = html_entity_decode(strip_tags($processed['html']), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $currentPage['chars'] = mb_strlen(preg_replace('/\s+/u', '', $plainRaw), 'UTF-8');
            $currentPage['minutes'] = max(1, (int)ceil($currentPage['chars'] / 400));
        } catch (\Throwable $e) {
            // 保持查询层结果
        }
    }

    $page = begonia_page_page_hero($currentPage);
    $page['comments_data'] = $commentsData;
    $post = $page['post'];
} else {
    // 数据库无对应页面时保留占位回退，保证模板仍可渲染
    $page = begonia_page_page_hero();
    $post = $page['post'];
}

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
?>
<article class="post-page">
  <?php begonia_component('post-hero.php', ['post' => $post]); ?>

  <div class="container container--wide layout layout--post">
    <div class="layout-main">
      <div class="post-content">
        <div class="markdown"><?php echo $post['body_html']; ?></div>
        <?php begonia_component('article-meta.php', ['post' => $post]); ?>
<?php if (!empty($page['comments_enabled'])): ?>
        <?php begonia_component('post-comments.php', ['page' => $page]); ?>
<?php endif; ?>
      </div>
    </div>
    <?php begonia_component('sidebar.php', ['page' => $page]); ?>
  </div>
</article>
<?php
begonia_component('page-end.php', ['page' => $page]);
