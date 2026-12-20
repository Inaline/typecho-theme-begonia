<?php
/**
 * 文章 / 页面评论区（Typecho 原生评论）
 *
 * 服务端首先渲染当前页评论（首屏 / 无脚本可读），评论交互由主题脚本
 * assets/js/comments.js 通过 /api/comments 接管：发表、回复、分页、排序、
 * 刷新与 Markdown 预览。表情选择器暂保留结构、后续接入。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$settings = begonia_comment_settings();
$threaded = !empty($settings['threaded']);
$cid = (int)($page['post_cid'] ?? 0);

$commentsData = $page['comments_data'] ?? null;
if ($cid > 0 && !is_array($commentsData)) {
    $commentsData = begonia_query_post_comments($cid);
}
$isRealComments = $cid > 0 && is_array($commentsData);

$commentTotal = $isRealComments ? (int)($commentsData['total'] ?? 0) : 0;
$threads = $isRealComments ? ($commentsData['threads'] ?? []) : [];
$pageNum = $isRealComments ? max(1, (int)($commentsData['page'] ?? 1)) : 1;
$pageSize = $isRealComments ? max(1, (int)($commentsData['page_size'] ?? $settings['page_size'])) : (int)$settings['page_size'];
$totalPages = $isRealComments ? (int)($commentsData['total_pages'] ?? 0) : 0;
$sort = $isRealComments ? (string)($commentsData['sort'] ?? $settings['order']) : (string)$settings['order'];
if ($sort !== 'newest' && $sort !== 'oldest') {
    $sort = 'newest';
}

$allowComment = $cid > 0
    ? begonia_comment_can_post($cid)
    : (array_key_exists('allow_comment', $page) ? (bool)$page['allow_comment'] : true);
$commentToken = ($allowComment && $cid > 0) ? begonia_comment_token() : '';
$viewer = begonia_comment_viewer();
$isLoggedIn = $viewer !== null;
$viewerName = $isLoggedIn ? (string)$viewer->screenName : '';
$logoutUrl = $isLoggedIn ? (string)begonia_option('logoutUrl', '') : '';
$requireMail = !empty($settings['require_mail']);
$requireUrl = !empty($settings['require_url']);
$rememberAuthor = $isLoggedIn ? '' : (string)\Typecho\Cookie::get('__typecho_remember_author', '');
$rememberMail = $isLoggedIn ? '' : (string)\Typecho\Cookie::get('__typecho_remember_mail', '');
$rememberUrl = $isLoggedIn ? '' : (string)\Typecho\Cookie::get('__typecho_remember_url', '');
$rememberText = (string)\Typecho\Cookie::get('__typecho_remember_text', '');
$avatarEnabled = !empty($settings['avatar']);
$formAvatarMail = $isLoggedIn ? (string)$viewer->mail : $rememberMail;
$formAvatarUrl = begonia_query_gravatar_url($formAvatarMail, 100);

$renderComment = function (array $comment, $isReply = false, $rootId = 0) use (&$renderComment, $threaded, $allowComment) {
    $coid = (int)($comment['coid'] ?? 0);
    if ($rootId <= 0) {
        $rootId = $coid;
    }
    $size = $isReply ? 32 : 40;
    $avatar = $isReply
        ? (string)($comment['avatar_small'] ?? ($comment['avatar'] ?? ''))
        : (string)($comment['avatar'] ?? '');
    $author = (string)($comment['author'] ?? '匿名');
    $initial = (string)($comment['initial'] ?? '?');
    $roleLabel = (string)($comment['role_label'] ?? '');
    $roleKey = preg_replace('/[^a-z-]/', '', (string)($comment['role'] ?? ''));
    $addr = (string)($comment['addr'] ?? '');
    $commentOs = (string)($comment['os'] ?? '');
    $commentBrowser = (string)($comment['browser'] ?? '');
    $hasMeta = ($addr !== '' || $commentOs !== '' || $commentBrowser !== '');
    $showActions = ($threaded && $allowComment);
    $contentHtml = (string)($comment['content_html'] ?? '');
    $status = (string)($comment['status'] ?? 'approved');
?>
<article class="post-comment <?php echo $isReply ? 'post-comment--reply' : 'post-comment--thread'; ?>" id="comment-<?php echo $coid; ?>">
  <span class="post-comment-avatar" aria-hidden="true">
<?php if ($avatar !== ''): ?>
    <img src="<?php echo begonia_attr($avatar); ?>" alt="" loading="lazy" width="<?php echo $size; ?>" height="<?php echo $size; ?>">
<?php else: ?>
    <?php echo begonia_e($initial); ?>
<?php endif; ?>
  </span>

  <div class="post-comment-main">
    <header class="post-comment-head">
      <span class="post-comment-identity">
        <span class="post-comment-author"><?php echo begonia_e($author); ?></span>
<?php if ($roleLabel !== ''): ?>
        <span class="post-comment-label<?php echo $roleKey !== '' ? ' post-comment-label--' . begonia_attr($roleKey) : ''; ?>"><?php echo begonia_e($roleLabel); ?></span>
<?php endif; ?>
      </span>
      <time class="post-comment-time" datetime="<?php echo begonia_attr($comment['time_iso'] ?? ''); ?>" title="<?php echo begonia_attr($comment['time_title'] ?? ''); ?>"><?php echo begonia_e($comment['relative'] ?? ''); ?></time>
    </header>

    <div class="post-comment-bubble">
      <div class="post-comment-content" data-lightbox-group><?php echo $contentHtml; ?></div>
<?php if ($status !== 'approved'): ?>
      <p class="post-comment-awaiting">您的评论正等待审核。</p>
<?php endif; ?>
<?php if ($hasMeta || $showActions): ?>
      <div class="post-comment-bubble-foot">
<?php if ($hasMeta): ?>
        <ul class="post-comment-meta">
<?php if ($addr !== ''): ?>
          <li class="post-comment-meta-item" title="IP 归属地"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span><?php echo begonia_e($addr); ?></span></li>
<?php endif; ?>
<?php if ($commentOs !== ''): ?>
          <li class="post-comment-meta-item" title="操作系统"><i class="<?php echo begonia_attr(begonia_comment_os_icon($commentOs)); ?>" aria-hidden="true"></i><span><?php echo begonia_e($commentOs); ?></span></li>
<?php endif; ?>
<?php if ($commentBrowser !== ''): ?>
          <li class="post-comment-meta-item" title="浏览器"><i class="<?php echo begonia_attr(begonia_comment_browser_icon($commentBrowser)); ?>" aria-hidden="true"></i><span><?php echo begonia_e($commentBrowser); ?></span></li>
<?php endif; ?>
        </ul>
<?php endif; ?>
<?php if ($showActions): ?>
        <div class="post-comment-actions">
          <a class="post-comment-reply" href="?replyTo=<?php echo $coid; ?>#comments" data-comment-reply-id="<?php echo $coid; ?>" data-comment-reply-root="<?php echo $rootId; ?>" data-comment-reply-author="<?php echo begonia_attr($author); ?>" aria-label="回复 <?php echo begonia_attr($author); ?>">
            <i class="fa-solid fa-reply" aria-hidden="true"></i><span>回复</span>
          </a>
        </div>
<?php endif; ?>
      </div>
<?php endif; ?>
    </div>

<?php if (!$isReply && !empty($comment['replies'])): ?>
    <div class="post-comment-replies">
<?php foreach ($comment['replies'] as $reply): ?>
      <?php $renderComment($reply, true, $rootId); ?>
<?php endforeach; ?>
    </div>
<?php endif; ?>
  </div>
</article>
<?php
};
?>
<section class="post-comments" id="comments" aria-labelledby="post-comments-title"
  data-post-comments
  data-comment-cid="<?php echo $cid; ?>"
  data-comment-page="<?php echo $pageNum; ?>"
  data-comment-page-size="<?php echo $pageSize; ?>"
  data-comment-total="<?php echo $commentTotal; ?>"
  data-comment-total-pages="<?php echo $totalPages; ?>"
  data-comment-sort="<?php echo begonia_attr($sort); ?>"
  data-comment-token="<?php echo begonia_attr($commentToken); ?>"
  data-comment-threaded="<?php echo $threaded ? '1' : '0'; ?>"
  data-comment-allow="<?php echo $allowComment ? '1' : '0'; ?>"
  data-comment-require-mail="<?php echo $requireMail ? '1' : '0'; ?>"
  data-comment-require-url="<?php echo $requireUrl ? '1' : '0'; ?>"
  data-comment-logged-in="<?php echo $isLoggedIn ? '1' : '0'; ?>"
  data-avatar-enabled="<?php echo $avatarEnabled ? '1' : '0'; ?>"
  data-avatar-base="<?php echo begonia_attr(begonia_avatar_base_url()); ?>"
  data-avatar-default="<?php echo begonia_attr(begonia_avatar_default_value()); ?>"
  data-avatar-params="<?php echo begonia_attr(begonia_avatar_params()); ?>"
  data-avatar-qq="<?php echo begonia_avatar_qq_enabled() ? '1' : '0'; ?>">

  <hr class="post-comments-divider" aria-hidden="true">

  <header class="post-comments-head">
    <h2 class="post-comments-title" id="post-comments-title">
      <i class="fa-regular fa-comments" aria-hidden="true"></i>
      <span>评论</span>
    </h2>
  </header>

<?php if ($allowComment): ?>
  <form class="post-comment-form" aria-label="发表评论" data-comment-form>
    <div class="post-comment-form-main">
      <span class="post-comment-avatar" data-comment-avatar aria-hidden="true">
<?php if ($formAvatarUrl !== ''): ?>
        <img src="<?php echo begonia_attr($formAvatarUrl); ?>" alt="" width="40" height="40">
<?php else: ?>
        <i class="fa-solid fa-user"></i>
<?php endif; ?>
      </span>

      <div class="post-comment-form-body">
        <div class="post-comment-form-fields">
<?php if ($isLoggedIn): ?>
          <p class="post-comment-login">
            <span>以 <b><?php echo begonia_e($viewerName); ?></b> 的身份发表评论</span>
<?php if ($logoutUrl !== ''): ?>
            <a href="<?php echo begonia_attr($logoutUrl); ?>">退出</a>
<?php endif; ?>
          </p>
<?php else: ?>
          <label class="post-comment-field">
            <span class="post-comment-field-label">邮箱</span>
            <input class="post-comment-input" type="email" name="mail" value="<?php echo begonia_attr($rememberMail); ?>" placeholder="<?php echo $requireMail ? '必填' : '可选'; ?>" autocomplete="email"<?php echo $requireMail ? ' required' : ''; ?>>
          </label>
          <label class="post-comment-field">
            <span class="post-comment-field-label">昵称</span>
            <input class="post-comment-input" type="text" name="author" value="<?php echo begonia_attr($rememberAuthor); ?>" placeholder="必填" autocomplete="nickname" required>
          </label>
          <label class="post-comment-field">
            <span class="post-comment-field-label">网址</span>
            <input class="post-comment-input" type="url" name="url" value="<?php echo begonia_attr($rememberUrl); ?>" placeholder="<?php echo $requireUrl ? '必填' : '可选'; ?>" autocomplete="url"<?php echo $requireUrl ? ' required' : ''; ?>>
          </label>
<?php endif; ?>
        </div>

        <div class="post-comment-reply-hint" data-comment-reply hidden>
          <span>回复 <b data-comment-reply-nick></b></span>
          <button class="post-comment-reply-cancel" type="button" data-comment-reply-cancel aria-label="取消回复">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
          </button>
        </div>

        <div class="post-comment-editor" data-comment-editor>
          <textarea class="post-comment-textarea" name="text" rows="4" placeholder="说点什么吧…" aria-label="评论内容" aria-describedby="post-comment-counter" required><?php echo begonia_e($rememberText); ?></textarea>
          <span class="post-comment-counter" id="post-comment-counter" data-comment-counter><?php echo mb_strlen($rememberText, 'UTF-8'); ?> 字</span>
        </div>

        <div class="post-comment-preview" data-comment-preview hidden>
          <div class="post-comment-content" data-comment-preview-body></div>
        </div>

        <div class="post-comment-form-foot">
          <div class="post-comment-emoji" data-comment-emoji-picker hidden>
            <button class="post-comment-tool post-comment-emoji-toggle" type="button" aria-label="插入表情" aria-haspopup="dialog" aria-expanded="false" aria-controls="post-comment-emoji-popup" data-comment-emoji-toggle>
              <i class="fa-regular fa-face-smile" aria-hidden="true"></i>
            </button>
            <div class="post-comment-emoji-popup" id="post-comment-emoji-popup" role="dialog" aria-label="选择表情" tabindex="-1" data-comment-emoji-popup hidden>
              <div class="post-comment-emoji-tabs" role="group" aria-label="表情分类" data-comment-emoji-tabs></div>
              <div class="post-comment-emoji-panel" data-comment-emoji-panel></div>
              <p class="post-comment-emoji-status" role="status" data-comment-emoji-status hidden></p>
            </div>
          </div>

          <div class="post-comment-form-actions">
            <a class="post-comment-tool" href="https://guides.github.com/features/mastering-markdown/" target="_blank" rel="noopener noreferrer" aria-label="Markdown 语法指南" title="Markdown 语法指南">
              <i class="fa-brands fa-markdown" aria-hidden="true"></i>
            </a>
            <button class="post-comment-action post-comment-preview-toggle" type="button" data-comment-preview-toggle aria-pressed="false">
              <span>预览</span>
            </button>
            <button class="post-comment-action post-comment-action--send" type="submit" data-comment-submit>
              <i class="fa-regular fa-paper-plane" aria-hidden="true"></i><span>发送</span>
            </button>
          </div>
        </div>

        <p class="post-comment-status" data-comment-status role="status" aria-live="polite" hidden></p>
      </div>
    </div>
  </form>
<?php else: ?>
  <p class="post-comments-state">评论已关闭。</p>
<?php endif; ?>

  <div class="post-comments-bar">
    <h3 class="post-comments-list-title" data-comment-count><?php echo $isRealComments ? begonia_e(begonia_format_number($commentTotal, false) . ' 条评论') : '评论加载中…'; ?></h3>
    <div class="post-comments-toolbar" role="group" aria-label="评论排序与刷新">
      <button class="post-comments-sort<?php echo $sort === 'newest' ? ' is-active' : ''; ?>" type="button" aria-pressed="<?php echo $sort === 'newest' ? 'true' : 'false'; ?>" data-comment-sort="newest">最新</button>
      <button class="post-comments-sort<?php echo $sort === 'oldest' ? ' is-active' : ''; ?>" type="button" aria-pressed="<?php echo $sort === 'oldest' ? 'true' : 'false'; ?>" data-comment-sort="oldest">最早</button>
      <button class="post-comments-refresh" type="button" aria-label="刷新评论" data-comment-refresh>
        <i class="fa-solid fa-arrows-rotate" aria-hidden="true"></i>
      </button>
    </div>
  </div>

  <div class="post-comment-list" data-comment-list aria-busy="<?php echo $isRealComments ? 'false' : 'true'; ?>">
<?php if ($isRealComments): ?>
<?php if (!$threads): ?>
    <p class="post-comments-state">还没有评论，来抢沙发吧。</p>
<?php else: ?>
<?php foreach ($threads as $thread): ?>
    <?php $renderComment($thread, false, (int)($thread['coid'] ?? 0)); ?>
<?php endforeach; ?>
<?php endif; ?>
<?php else: ?>
    <p class="post-comments-state">评论加载中…</p>
<?php endif; ?>
  </div>

  <noscript>
    <p class="post-comments-state">评论区需要启用 JavaScript 才能加载。</p>
  </noscript>

  <nav class="post-comments-pager" aria-label="评论分页" data-comment-pager hidden></nav>
</section>
