<?php
/**
 * 文章末尾信息卡（对应 Hugo partials/article-meta.html）
 * 参数：post
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$post = $vars['post'];
$meta = begonia_config('article_meta', []);
$license = $meta['license'] ?? ['name' => '', 'url' => ''];
$author = $post['author'] ?? begonia_config('site.author', '—');
if ($author === '') {
    $author = '—';
}
$dateIso = !empty($post['date_iso']) ? substr((string)$post['date_iso'], 0, 10) : '';
$lastmodIso = !empty($post['lastmod_iso']) ? substr((string)$post['lastmod_iso'], 0, 10) : '';
$permalink = $post['permalink'] ?? begonia_absolute_url($post['url'] ?? '/');
?>
<aside class="article-meta" aria-label="文章信息">
<?php if (!empty($license['name'])): ?>
  <?php echo begonia_icon(['name' => 'cc', 'size' => '12rem', 'class' => 'article-meta-logo']); ?>

<?php endif; ?>
  <p class="article-meta-title"><?php echo begonia_e($post['title']); ?></p>

  <p class="article-meta-url">
    <i class="fa-solid fa-link article-meta-link-icon" aria-hidden="true"></i>
    <a href="<?php echo begonia_attr($permalink); ?>" target="_blank" rel="noopener noreferrer"><?php echo begonia_e($permalink); ?></a>
  </p>

  <dl class="article-meta-stats">
    <div class="article-meta-stat">
      <dt class="article-meta-label">作者</dt>
      <dd class="article-meta-value"><?php echo begonia_e($author); ?></dd>
    </div>

    <div class="article-meta-stat">
      <dt class="article-meta-label">发布于</dt>
      <dd class="article-meta-value">
<?php if ($dateIso === ''): ?>—<?php else: ?><time datetime="<?php echo begonia_attr($dateIso); ?>"><?php echo begonia_e($dateIso); ?></time><?php endif; ?>
      </dd>
    </div>

    <div class="article-meta-stat">
      <dt class="article-meta-label">更新于</dt>
      <dd class="article-meta-value">
<?php if ($lastmodIso === ''): ?>—<?php else: ?><time datetime="<?php echo begonia_attr($lastmodIso); ?>"><?php echo begonia_e($lastmodIso); ?></time><?php endif; ?>
      </dd>
    </div>

    <div class="article-meta-stat">
      <dt class="article-meta-label">许可协议</dt>
      <dd class="article-meta-value">
<?php if (!empty($license['name'])): ?>
<?php if (!empty($license['url'])): ?>
            <a href="<?php echo begonia_attr($license['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo begonia_e($license['name']); ?></a>
<?php else: ?>
            <?php echo begonia_e($license['name']); ?>
<?php endif; ?>
<?php else: ?>
          保留所有权利
<?php endif; ?>
      </dd>
    </div>
  </dl>
</aside>
