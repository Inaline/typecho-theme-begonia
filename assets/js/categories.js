/**
 * 侧栏多级分类折叠（主题自有脚本，非 Hugo 迁移文件）
 *
 * 侧栏分类父项默认收起子分类；点击行尾箭头按钮展开 / 收起。
 * 使用 document 上的事件委托：Swup 换页整体替换 #swup-main 后无需重新绑定。
 */
(function () {
  'use strict';

  function findSublist(row) {
    var parent = row.parentNode;
    if (!parent) return null;
    for (var i = 0; i < parent.children.length; i++) {
      var child = parent.children[i];
      if (child !== row && child.classList && child.classList.contains('category-sublist')) {
        return child;
      }
    }
    return null;
  }

  document.addEventListener('click', function (event) {
    var target = event.target;
    if (!target || typeof target.closest !== 'function') return;
    var button = target.closest('[data-category-tree-toggle]');
    if (!button) return;

    var row = button.closest('.category-row');
    var node = button.closest('.category-node');
    if (!row || !node) return;

    var sublist = findSublist(row);
    if (!sublist) return;

    var expanded = !node.classList.contains('is-expanded');
    node.classList.toggle('is-expanded', expanded);
    button.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    sublist.hidden = !expanded;
  });
})();
