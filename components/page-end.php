<?php
/**
 * 页面公共骨架结束（对应 Hugo baseof.html 的 </main> 之后）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
?>
    </main>
  </div>
  <div id="swup-footer"><?php begonia_component('footer.php', ['page' => $page]); ?></div>

  <p class="visually-hidden" aria-live="polite" data-swup-announcer></p>
  <div class="page-progress-spinner" data-swup-spinner aria-hidden="true"></div>

  <?php begonia_component('scripts.php', ['page' => $page]); ?>
</body>
</html>
