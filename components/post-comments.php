<?php
/**
 * 文章 / 页面评论区（对应 Hugo partials/post-comments.html）
 *
 * 文章页传入 page['comments_data'] 时直接服务端渲染 Typecho 真实评论列表；
 * 未传入（尚未迁移真实数据的占位页面）保留原骨架与加载占位。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$waline = begonia_config('waline', []);
$pageSize = (int)($waline['page_size'] ?? 10);
$avatarPrefix = $waline['avatar_prefix'] ?? 'https://weavatar.com/avatar/';
$avatarParams = $waline['avatar_params'] ?? '';
$emoji = $waline['emoji'] ?? [];
$server = $waline['server'] ?? '';
$commentPath = $page['canonical_path'] ?? '/';
$emojiJson = json_encode(array_values($emoji), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);

$commentsData = $page['comments_data'] ?? null;
$isRealComments = is_array($commentsData);
$commentTotal = $isRealComments ? (int)($commentsData['total'] ?? 0) : 0;
$threads = $isRealComments ? ($commentsData['threads'] ?? []) : [];
$allowComment = array_key_exists('allow_comment', $page) ? (bool)$page['allow_comment'] : true;

$renderComment = function (array $comment, $isReply = false) use (&$renderComment) {
    $coid = (int)($comment['coid'] ?? 0);
    $size = $isReply ? 32 : 40;
    $avatar = begonia_query_gravatar_url($comment['mail'] ?? '', $size);
    $author = (string)($comment['author'] ?? '匿名');
    $initial = (string)($comment['initial'] ?? '?');

    $contentHtml = (string)($comment['content_html'] ?? '');
    if ($isReply && !empty($comment['reply_to_author'])) {
        $mention = '<span class="post-comment-mention">@' . begonia_e((string)$comment['reply_to_author']) . '</span>';
        if (preg_match('/<p([^>]*)>/i', $contentHtml, $m, PREG_OFFSET_CAPTURE)) {
            $pos = $m[0][1] + strlen($m[0][0]);
            $contentHtml = substr($contentHtml, 0, $pos) . $mention . ' ' . substr($contentHtml, $pos);
        } else {
            $contentHtml = $mention . ' ' . $contentHtml;
        }
    }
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
      </span>
      <time class="post-comment-time" datetime="<?php echo begonia_attr($comment['time_iso'] ?? ''); ?>" title="<?php echo begonia_attr($comment['time_title'] ?? ''); ?>"><?php echo begonia_e($comment['relative'] ?? ''); ?></time>
    </header>

    <div class="post-comment-bubble">
      <div class="post-comment-content" data-lightbox-group><?php echo $contentHtml; ?></div>
      <div class="post-comment-bubble-foot">
        <div class="post-comment-actions">
          <a class="post-comment-reply" href="?replyTo=<?php echo $coid; ?>#comments" aria-label="回复 <?php echo begonia_attr($author); ?>">
            <i class="fa-solid fa-reply" aria-hidden="true"></i><span>回复</span>
          </a>
        </div>
      </div>
    </div>

<?php if (!$isReply && !empty($comment['replies'])): ?>
    <div class="post-comment-replies">
<?php foreach ($comment['replies'] as $reply): ?>
      <?php $renderComment($reply, true); ?>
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
  data-waline-server="<?php echo begonia_attr($server); ?>"
  data-comment-path="<?php echo begonia_attr($commentPath); ?>"
  data-comment-page-size="<?php echo $pageSize; ?>"
  data-comment-avatar-prefix="<?php echo begonia_attr($avatarPrefix); ?>"
  data-comment-avatar-params="<?php echo begonia_attr($avatarParams); ?>">
  <script type="application/json" data-comment-emoji-config><?php echo $emojiJson; ?></script>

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
        <i class="fa-solid fa-user"></i>
      </span>

      <div class="post-comment-form-body">
        <div class="post-comment-form-fields">
          <label class="post-comment-field">
            <span class="post-comment-field-label">邮箱</span>
            <input class="post-comment-input" type="email" name="mail" placeholder="必填" autocomplete="email" required>
          </label>
          <label class="post-comment-field">
            <span class="post-comment-field-label">昵称</span>
            <input class="post-comment-input" type="text" name="nick" placeholder="必填" autocomplete="nickname" required>
          </label>
          <label class="post-comment-field">
            <span class="post-comment-field-label">网址</span>
            <input class="post-comment-input" type="url" name="link" placeholder="可选" autocomplete="url">
          </label>
        </div>

        <div class="post-comment-reply-hint" data-comment-reply hidden>
          <span>回复 <b data-comment-reply-nick></b></span>
          <button class="post-comment-reply-cancel" type="button" data-comment-reply-cancel aria-label="取消回复">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
          </button>
        </div>

        <div class="post-comment-editor" data-comment-editor>
          <textarea class="post-comment-textarea" name="comment" rows="4" placeholder="说点什么吧…" aria-label="评论内容" aria-describedby="post-comment-counter" required></textarea>
          <span class="post-comment-counter" id="post-comment-counter" data-comment-counter>0 字</span>
        </div>

        <div class="post-comment-preview" data-comment-preview hidden>
          <div class="post-comment-content" data-comment-preview-body></div>
        </div>

        <div class="post-comment-form-foot">
          <div class="post-comment-emoji" data-comment-emoji-picker>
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
      <button class="post-comments-sort is-active" type="button" aria-pressed="true" data-comment-sort="newest">最新</button>
      <button class="post-comments-sort" type="button" aria-pressed="false" data-comment-sort="oldest">最早</button>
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
    <?php $renderComment($thread, false); ?>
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
