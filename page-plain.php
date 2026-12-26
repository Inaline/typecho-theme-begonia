<?php
/**
 * 无顶部大图的自定义页
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$currentPage = null;
try {
    if (isset($this) && is_object($this)) {
        $currentPage = begonia_query_current_page($this);
    }
} catch (\Throwable $e) {
    $currentPage = null;
}
$page = begonia_page_page_plain($currentPage);
$post = $page['post'];

if ($currentPage) {
    // 密码保护页面：正文使用 Typecho 的渲染结果（未解锁时为密码表单）
    if (!empty($currentPage['is_protected'])) {
        try {
            if (isset($this) && is_object($this)) {
                $post['body_html'] = (string)$this->content;
            }
        } catch (\Throwable $e) {
            // 保持查询层结果
        }
    }

    // 友链列表：读取页面自定义字段 friends，按占位符插入正文（缺省插入到最前方）
    $friendLinks = begonia_query_page_friend_links((int)($currentPage['cid'] ?? 0));
    $bodyHtml = begonia_friend_links_apply($post['body_html'] ?? '', $friendLinks);

    // 模板没有顶部大图区域，正文最前方默认插入标题 H1（正文已有 H1 标题时不重复插入）
    $pageTitle = trim((string)($post['title'] ?? ''));
    if ($pageTitle !== '' && !preg_match('/<h1[\s>]/i', $bodyHtml)) {
        $titleId = function_exists('begonia_slugify_heading') ? begonia_slugify_heading($pageTitle) : '';
        $bodyHtml = '<h1' . ($titleId !== '' ? ' id="' . begonia_attr($titleId) . '"' : '') . '>'
            . begonia_e($pageTitle) . '</h1>' . "\n" . $bodyHtml;
    }

    $post['body_html'] = $bodyHtml;
    $page['post'] = $post;
}

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
?>
<article class="custom-page container container--wide layout layout--sidebar-flow">
  <div class="layout-main">
    <div class="custom-content">
<?php if (!empty($post['body_html'])): ?>
      <div class="markdown"><?php echo $post['body_html']; ?></div>
<?php endif; ?>
<?php if (!empty($page['comments_enabled'])): ?>
      <?php begonia_component('post-comments.php', ['page' => $page]); ?>
<?php endif; ?>
    </div>
  </div>
  <?php begonia_component('sidebar.php', ['page' => $page]); ?>
</article>
<?php
begonia_component('page-end.php', ['page' => $page]);
