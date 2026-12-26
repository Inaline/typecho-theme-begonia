<?php
/**
 * 代码窗口（对应 Hugo partials/code-window.html）
 * 参数：
 *   id    —— .code-window-body 的 id
 *   lang  —— 语言名，可空
 *   code  —— HyperDown 已转义的代码 HTML（回退用）
 *   lines —— 可选：core/highlight.php 已着色并按行拆分的 HTML 数组（Chroma 类名）
 *
 * 结构需与 _markdown.scss 的 .code-window 规则及 main.js 的 initCodeWindows() 对齐：
 * 代码列 <code> 带 data-lang、每行一个 .line > .cl、.chroma 下按 .line 数量折叠。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$id = trim((string)($vars['id'] ?? ''));
$lang = trim((string)($vars['lang'] ?? ''));
$code = (string)($vars['code'] ?? '');
$lines = isset($vars['lines']) && is_array($vars['lines']) ? array_values($vars['lines']) : [];

if (!$lines) {
    $lines = explode("\n", $code);
}
$lineCount = count($lines);
$lastIndex = $lineCount - 1;
$digits = strlen((string)max(1, $lineCount));
$idAttr = begonia_attr($id);
$codeAttrs = $lang !== ''
    ? ' class="' . begonia_attr('language-' . $lang) . '" data-lang="' . begonia_attr($lang) . '"'
    : '';
?>
<div class="code-window">
  <div class="code-window-bar">
    <span class="code-window-left">
      <span class="code-window-dots" aria-hidden="true"><i></i><i></i><i></i></span>
<?php if ($lang !== ''): ?>
      <span class="code-window-lang"><?php echo begonia_e($lang); ?></span>
<?php endif; ?>
    </span>
    <span class="code-window-tools">
      <button type="button" class="code-window-wrap" aria-label="开启自动换行" aria-pressed="false" hidden>
        <i class="fa-solid fa-level-down" aria-hidden="true"></i>
      </button>
      <button type="button" class="code-window-copy" aria-label="复制代码" hidden>
        <i class="fa-regular fa-copy" aria-hidden="true"></i>
      </button>
      <button type="button" class="code-window-toggle" aria-controls="<?php echo $idAttr; ?>" aria-expanded="false" aria-label="展开代码" hidden>
        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
      </button>
    </span>
  </div>
  <div class="code-window-body" id="<?php echo $idAttr; ?>">
    <div class="highlight"><div class="chroma"><table class="lntable"><tr><td class="lntd"><pre tabindex="0" class="chroma"><code><?php for ($i = 0; $i < $lineCount; $i++) { echo '<span class="lnt">' . str_pad((string)($i + 1), $digits, ' ', STR_PAD_LEFT) . "\n" . '</span>'; } ?></code></pre></td><td class="lntd"><pre tabindex="0" class="chroma"><code<?php echo $codeAttrs; ?>><?php for ($i = 0; $i < $lineCount; $i++) { echo '<span class="line"><span class="cl">' . $lines[$i] . ($i < $lastIndex ? "\n" : '') . '</span></span>'; } ?></code></pre></td></tr></table></div></div>
  </div>
  <div class="code-window-fold" hidden>
    <button type="button" class="code-window-fold-btn" aria-controls="<?php echo $idAttr; ?>" aria-expanded="false" aria-label="展开代码">
      <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
    </button>
  </div>
</div>
