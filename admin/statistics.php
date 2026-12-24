<?php
/**
 * 后台「Begonia → 数据统计」页面视图
 *
 * 由 core/admin.php 的 begonia_admin_handle_statistics() 引入，作用域内已有
 * $options / $user / $menu / $request / $activePanel / $ranges / $overview /
 * $visits / $publishing / $comments / $statisticsBaseUrl / $visitRange /
 * $publishRange / $commentRange。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$adminDir = __TYPECHO_ROOT_DIR__ . '/admin/';
require $adminDir . 'header.php';
require $adminDir . 'menu.php';

$panelLabels = [
    'overview'   => '首页',
    'visits'     => '访问统计',
    'publishing' => '发布统计',
    'comments'   => '评论',
];
$firstPanel = 'overview';

$number = function ($value) {
    return begonia_format_number((int)$value);
};

$average = function ($value) {
    $value = (float)$value;
    if (floor($value) == $value) {
        return number_format((int)$value);
    }
    return number_format($value, 1);
};

$statisticsUrl = function ($panel, array $overrides = []) use (
    $statisticsBaseUrl,
    $visitRange,
    $publishRange,
    $commentRange
) {
    $params = array_merge([
        'panel'         => $panel,
        'visit_range'   => $visitRange,
        'publish_range' => $publishRange,
        'comment_range' => $commentRange,
    ], $overrides);
    $separator = strpos($statisticsBaseUrl, '?') === false ? '?' : '&';
    return $statisticsBaseUrl . $separator . http_build_query($params) . '#begonia-panel-' . $panel;
};

$renderTiles = function (array $tiles) use ($number) {
    foreach ($tiles as $tile):
        $tileUrl = isset($tile['url']) ? (string)$tile['url'] : '';
        $tileNote = isset($tile['note']) ? (string)$tile['note'] : '';
        $tileValue = isset($tile['value_text'])
            ? (string)$tile['value_text']
            : $number($tile['value'] ?? 0);
?>
<?php if ($tileUrl !== ''): ?>
<a class="begonia-stats-tile" href="<?php echo begonia_attr($tileUrl); ?>">
<?php else: ?>
<div class="begonia-stats-tile">
<?php endif; ?>
    <span class="begonia-stats-tile-icon" aria-hidden="true"><i class="<?php echo begonia_attr((string)$tile['icon']); ?>"></i></span>
    <span class="begonia-stats-tile-body">
        <span class="begonia-stats-tile-label"><?php echo begonia_e((string)$tile['label']); ?></span>
        <span class="begonia-stats-tile-value"><?php echo begonia_e($tileValue); ?></span>
<?php if ($tileNote !== ''): ?>
        <span class="begonia-stats-tile-note"><?php echo begonia_e($tileNote); ?></span>
<?php endif; ?>
    </span>
<?php if ($tileUrl !== ''): ?>
</a>
<?php else: ?>
</div>
<?php endif; ?>
<?php
    endforeach;
};

$renderRangeTabs = function ($panel, $paramName, $current, $startDate, $endDate) use ($ranges, $statisticsUrl) {
?>
<div class="begonia-stats-toolbar">
    <ul class="typecho-option-tabs begonia-stats-range" aria-label="统计时间范围">
<?php foreach ($ranges as $days => $label): ?>
<?php $isCurrent = (int)$days === (int)$current; ?>
        <li<?php echo $isCurrent ? ' class="current"' : ''; ?>><a href="<?php echo begonia_attr($statisticsUrl($panel, [$paramName => (int)$days])); ?>"<?php echo $isCurrent ? ' aria-current="page"' : ''; ?>><?php echo begonia_e($label); ?></a></li>
<?php endforeach; ?>
    </ul>
    <span class="begonia-stats-range-note"><?php echo begonia_e($startDate . ' 至 ' . $endDate); ?></span>
</div>
<?php
};

$pagerTemplateUrl = function ($panel, $paramName, array $extra = []) use (
    $statisticsBaseUrl,
    $visitRange,
    $publishRange,
    $commentRange
) {
    $params = array_merge([
        'panel'         => $panel,
        'visit_range'   => $visitRange,
        'publish_range' => $publishRange,
        'comment_range' => $commentRange,
    ], $extra);
    $params[$paramName] = '{page}';
    $separator = strpos($statisticsBaseUrl, '?') === false ? '?' : '&';
    return begonia_attr($statisticsBaseUrl . $separator . http_build_query($params));
};

$renderPager = function (array $pager, $panel, $paramName, $anchorId, array $extra = []) use ($pagerTemplateUrl) {
    if ((int)($pager['total_pages'] ?? 0) <= 1) {
        return;
    }
    $navigator = new \Typecho\Widget\Helper\PageNavigator\Box(
        (int)$pager['total'],
        (int)$pager['page'],
        (int)$pager['per_page'],
        $pagerTemplateUrl($panel, $paramName, $extra)
    );
    $navigator->setAnchor($anchorId);
    echo '<ul class="typecho-pager begonia-stats-pager" aria-label="分页">';
    $navigator->render('&laquo; 上一页', '下一页 &raquo;', 2, '…');
    echo '</ul>';
};

$overviewTiles = [
    [
        'label' => '已发布文章',
        'value' => $overview['published_posts'],
        'icon'  => 'fa-regular fa-file-lines',
        'note'  => '不含动态',
        'url'   => $options->adminUrl('manage-posts.php', true),
    ],
    [
        'label' => '已发布动态',
        'value' => $overview['published_moments'],
        'icon'  => 'fa-regular fa-message',
        'url'   => $options->adminUrl('manage-posts.php', true),
    ],
    [
        'label' => '独立页面',
        'value' => $overview['published_pages'],
        'icon'  => 'fa-regular fa-file',
        'url'   => $options->adminUrl('manage-pages.php', true),
    ],
    [
        'label' => '已通过评论',
        'value' => $overview['published_comments'],
        'icon'  => 'fa-regular fa-comments',
        'note'  => $overview['waiting_comments'] > 0
            ? '待审核 ' . $number($overview['waiting_comments'])
            : '',
        'url'   => $options->adminUrl('manage-comments.php', true),
    ],
    [
        'label' => '分类',
        'value' => $overview['categories'],
        'icon'  => 'fa-regular fa-folder',
        'url'   => $options->adminUrl('manage-categories.php', true),
    ],
    [
        'label' => '标签',
        'value' => $overview['tags'],
        'icon'  => 'fa-solid fa-hashtag',
        'url'   => $options->adminUrl('manage-tags.php', true),
    ],
    [
        'label'      => '累计访问量',
        'value_text' => $number($overview['total_views']),
        'icon'       => 'fa-regular fa-eye',
        'note'       => '今日 ' . $number($overview['today_views']),
    ],
    [
        'label'      => '累计访客',
        'value_text' => $number($overview['total_visitors']),
        'icon'       => 'fa-regular fa-user',
        'note'       => '今日 ' . $number($overview['today_visitors']),
    ],
];

$visitTiles = [
    [
        'label' => '访问量',
        'value' => $visits['total_views'],
        'icon'  => 'fa-regular fa-eye',
    ],
    [
        'label' => '访客数',
        'value' => $visits['total_visitors'],
        'icon'  => 'fa-regular fa-user',
    ],
    [
        'label'      => '日均访问量',
        'value_text' => $average($visits['average_views']),
        'icon'       => 'fa-solid fa-chart-simple',
    ],
    [
        'label' => '单日最高访问量',
        'value' => $visits['peak_views'],
        'icon'  => 'fa-solid fa-arrow-trend-up',
        'note'  => $visits['peak_date'] !== '' ? $visits['peak_date'] : '暂无访问',
    ],
];

$publishingTiles = [
    [
        'label' => '已发布文章',
        'value' => $publishing['published_posts'],
        'icon'  => 'fa-regular fa-file-lines',
        'note'  => '不含动态',
    ],
    [
        'label' => '已发布动态',
        'value' => $publishing['published_moments'],
        'icon'  => 'fa-regular fa-message',
    ],
    [
        'label' => '草稿',
        'value' => $publishing['drafts'],
        'icon'  => 'fa-regular fa-pen-to-square',
        'note'  => '文章与页面',
    ],
    [
        'label' => '待审核',
        'value' => $publishing['waiting'],
        'icon'  => 'fa-regular fa-clock',
        'note'  => '文章与页面',
    ],
];

$commentTiles = [
    [
        'label' => '已通过评论',
        'value' => $comments['approved_comments'],
        'icon'  => 'fa-regular fa-comment',
        'url'   => $options->adminUrl('manage-comments.php', true),
    ],
    [
        'label' => '待审核评论',
        'value' => $comments['waiting_comments'],
        'icon'  => 'fa-regular fa-clock',
        'url'   => $options->adminUrl('manage-comments.php?status=waiting', true),
    ],
    [
        'label' => '垃圾评论',
        'value' => $comments['spam_comments'],
        'icon'  => 'fa-solid fa-ban',
        'url'   => $options->adminUrl('manage-comments.php?status=spam', true),
    ],
    [
        'label' => '近 ' . $comments['days'] . ' 天新增',
        'value' => $comments['new_comments'],
        'icon'  => 'fa-solid fa-chart-line',
        'note'  => '不含垃圾评论',
    ],
];

$chartData = [
    'visits' => [
        'labels'   => $visits['chart']['labels'],
        'datasets' => [
            [
                'key'   => 'views',
                'label' => '访问量',
                'data'  => $visits['chart']['series']['views'],
            ],
            [
                'key'   => 'visitors',
                'label' => '访客数',
                'data'  => $visits['chart']['series']['visitors'],
            ],
        ],
    ],
    'publishing' => [
        'labels'   => $publishing['chart']['labels'],
        'datasets' => [
            [
                'key'   => 'posts',
                'label' => '文章',
                'data'  => $publishing['chart']['series']['posts'],
            ],
            [
                'key'   => 'moments',
                'label' => '动态',
                'data'  => $publishing['chart']['series']['moments'],
            ],
        ],
    ],
    'comments' => [
        'labels'   => $comments['chart']['labels'],
        'datasets' => [
            [
                'key'   => 'comments',
                'label' => '评论',
                'data'  => $comments['chart']['series']['comments'],
            ],
        ],
    ],
];
$chartJson = json_encode(
    $chartData,
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    | JSON_INVALID_UTF8_SUBSTITUTE
);
if ($chartJson === false) {
    $chartJson = '{}';
}
?>

<main class="main begonia-admin-settings begonia-admin-statistics">
    <div class="body container">
        <?php require $adminDir . 'page-title.php'; ?>
        <div data-begonia-settings>
            <div class="begonia-settings-layout" role="main">
                <aside class="begonia-settings-sidebar">
                    <nav class="begonia-settings-nav" aria-label="数据统计分组">
<?php foreach ($panelLabels as $panelKey => $panelLabel): ?>
<?php $panelActive = $panelKey === $activePanel; ?>
                        <a class="begonia-settings-tab<?php echo $panelActive ? ' is-active' : ''; ?>"
                           id="<?php echo begonia_attr('begonia-tab-' . $panelKey); ?>"
                           href="<?php echo begonia_attr('#begonia-panel-' . $panelKey); ?>"
                           data-begonia-tab="<?php echo begonia_attr($panelKey); ?>"
                           aria-controls="<?php echo begonia_attr('begonia-panel-' . $panelKey); ?>"<?php echo $panelActive ? ' aria-current="true"' : ''; ?>><?php echo begonia_e($panelLabel); ?></a>
<?php endforeach; ?>
                    </nav>
                </aside>
                <div class="begonia-settings-form begonia-stats-content">
                    <div class="begonia-settings-panels">
                        <section class="begonia-settings-panel<?php echo $activePanel === 'overview' ? ' is-active' : ''; ?>"
                                 id="begonia-panel-overview"
                                 data-begonia-panel="overview"
                                 aria-labelledby="begonia-tab-overview"<?php echo $activePanel === 'overview' ? '' : ' hidden'; ?>>
                            <h3 class="begonia-admin-group">站点概览</h3>
                            <div class="begonia-stats-tiles">
<?php $renderTiles($overviewTiles); ?>
                            </div>
                        </section>

                        <section class="begonia-settings-panel<?php echo $activePanel === 'visits' ? ' is-active' : ''; ?>"
                                 id="begonia-panel-visits"
                                 data-begonia-panel="visits"
                                 aria-labelledby="begonia-tab-visits"<?php echo $activePanel === 'visits' ? '' : ' hidden'; ?>>
                            <h3 class="begonia-admin-group">访问统计</h3>
                            <?php $renderRangeTabs('visits', 'visit_range', $visits['days'], $visits['start_date'], $visits['end_date']); ?>
                            <div class="begonia-stats-tiles">
<?php $renderTiles($visitTiles); ?>
                            </div>
<?php if ($visits['has_data']): ?>
                            <div class="begonia-stats-block">
                                <h4 class="begonia-stats-heading">访问趋势</h4>
                                <div class="begonia-stats-chart" data-begonia-chart-wrap="visits">
                                    <canvas id="begonia-stats-chart-visits" data-begonia-chart="visits" role="img" aria-label="<?php echo begonia_attr($visits['range_label'] . '访问量与访客数折线图'); ?>"><?php echo begonia_e($visits['range_label'] . '访问量与访客数折线图，数据见下方列表。'); ?></canvas>
                                    <p class="begonia-stats-chart-error" data-begonia-chart-error hidden>图表暂时无法显示，请查看下方的数据列表。</p>
                                </div>
                            </div>
                            <div class="begonia-stats-block">
                                <h4 class="begonia-stats-heading">每日明细</h4>
                                <div class="begonia-stats-table-scroll">
                                    <table class="typecho-list-table begonia-stats-table">
                                        <colgroup>
                                            <col width="40%" />
                                            <col width="30%" />
                                            <col width="30%" />
                                        </colgroup>
                                        <thead>
                                        <tr>
                                            <th>日期</th>
                                            <th class="right">访问量</th>
                                            <th class="right">访客数</th>
                                        </tr>
                                        </thead>
                                        <tbody>
<?php foreach (array_reverse($visits['daily']) as $dayRow): ?>
                                        <tr>
                                            <td><?php echo begonia_e($dayRow['date']); ?></td>
                                            <td class="right begonia-stats-num"><?php echo begonia_e($number($dayRow['views'])); ?></td>
                                            <td class="right begonia-stats-num"><?php echo begonia_e($number($dayRow['visitors'])); ?></td>
                                        </tr>
<?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
<?php else: ?>
                            <p class="begonia-stats-empty">所选时间范围内暂无访问数据。</p>
<?php endif; ?>
                        </section>

                        <section class="begonia-settings-panel<?php echo $activePanel === 'publishing' ? ' is-active' : ''; ?>"
                                 id="begonia-panel-publishing"
                                 data-begonia-panel="publishing"
                                 aria-labelledby="begonia-tab-publishing"<?php echo $activePanel === 'publishing' ? '' : ' hidden'; ?>>
                            <h3 class="begonia-admin-group">发布统计</h3>
                            <?php $renderRangeTabs('publishing', 'publish_range', $publishing['days'], $publishing['start_date'], $publishing['end_date']); ?>
                            <div class="begonia-stats-tiles">
<?php $renderTiles($publishingTiles); ?>
                            </div>
<?php if ($publishing['has_data']): ?>
                            <div class="begonia-stats-block">
                                <h4 class="begonia-stats-heading">发布趋势</h4>
                                <div class="begonia-stats-chart" data-begonia-chart-wrap="publishing">
                                    <canvas id="begonia-stats-chart-publishing" data-begonia-chart="publishing" role="img" aria-label="<?php echo begonia_attr($publishing['range_label'] . '文章与动态发布趋势折线图'); ?>"><?php echo begonia_e($publishing['range_label'] . '文章与动态发布趋势折线图，数据见下方每日数据。'); ?></canvas>
                                    <p class="begonia-stats-chart-error" data-begonia-chart-error hidden>图表暂时无法显示，请查看下方的每日数据。</p>
                                </div>
                            </div>
                            <details class="begonia-stats-details">
                                <summary>查看每日数据</summary>
                                <div class="begonia-stats-table-scroll">
                                    <table class="typecho-list-table begonia-stats-table">
                                        <colgroup>
                                            <col width="40%" />
                                            <col width="30%" />
                                            <col width="30%" />
                                        </colgroup>
                                        <thead>
                                        <tr>
                                            <th>日期</th>
                                            <th class="right">文章</th>
                                            <th class="right">动态</th>
                                        </tr>
                                        </thead>
                                        <tbody>
<?php foreach (array_reverse($publishing['daily']) as $dayRow): ?>
                                        <tr>
                                            <td><?php echo begonia_e($dayRow['date']); ?></td>
                                            <td class="right begonia-stats-num"><?php echo begonia_e($number($dayRow['posts'])); ?></td>
                                            <td class="right begonia-stats-num"><?php echo begonia_e($number($dayRow['moments'])); ?></td>
                                        </tr>
<?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </details>
<?php else: ?>
                            <p class="begonia-stats-empty">所选时间范围内暂无发布记录。</p>
<?php endif; ?>

                            <div class="begonia-stats-block">
                                <h4 class="begonia-stats-heading" id="begonia-stats-published">已发布内容</h4>
                                <div class="begonia-stats-table-scroll">
                                    <table class="typecho-list-table begonia-stats-table begonia-stats-table--list">
                                        <colgroup>
                                            <col width="52%" />
                                            <col width="12%" />
                                            <col width="22%" />
                                            <col width="14%" />
                                        </colgroup>
                                        <thead>
                                        <tr>
                                            <th>标题</th>
                                            <th>类型</th>
                                            <th>发布时间</th>
                                            <th>操作</th>
                                        </tr>
                                        </thead>
                                        <tbody>
<?php if ($publishing['published_items']): ?>
<?php foreach ($publishing['published_items'] as $item): ?>
<?php $editUrl = $options->adminUrl(($item['kind'] === 'page' ? 'write-page.php?cid=' : 'write-post.php?cid=') . (int)$item['cid'], true); ?>
                                        <tr>
                                            <td><a href="<?php echo begonia_attr($editUrl); ?>"><?php echo begonia_e($item['title']); ?></a></td>
                                            <td><span class="begonia-stats-kind"><?php echo begonia_e($item['kind_label']); ?></span></td>
                                            <td><?php echo begonia_e($item['time_text']); ?></td>
                                            <td><a href="<?php echo begonia_attr($editUrl); ?>">编辑</a></td>
                                        </tr>
<?php endforeach; ?>
<?php else: ?>
                                        <tr>
                                            <td colspan="4" class="none">暂无已发布内容</td>
                                        </tr>
<?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
<?php $renderPager(
    $publishing['published_pager'],
    'publishing',
    'published_page',
    'begonia-stats-published',
    ['pending_page' => $publishing['pending_pager']['page']]
); ?>
                            </div>

                            <div class="begonia-stats-block">
                                <h4 class="begonia-stats-heading" id="begonia-stats-pending">草稿与待审核</h4>
                                <div class="begonia-stats-table-scroll">
                                    <table class="typecho-list-table begonia-stats-table begonia-stats-table--list">
                                        <colgroup>
                                            <col width="44%" />
                                            <col width="12%" />
                                            <col width="12%" />
                                            <col width="20%" />
                                            <col width="12%" />
                                        </colgroup>
                                        <thead>
                                        <tr>
                                            <th>标题</th>
                                            <th>类型</th>
                                            <th>状态</th>
                                            <th>修改时间</th>
                                            <th>操作</th>
                                        </tr>
                                        </thead>
                                        <tbody>
<?php if ($publishing['pending_items']): ?>
<?php foreach ($publishing['pending_items'] as $item): ?>
<?php $editUrl = $options->adminUrl(($item['kind'] === 'page' ? 'write-page.php?cid=' : 'write-post.php?cid=') . (int)$item['cid'], true); ?>
                                        <tr>
                                            <td><a href="<?php echo begonia_attr($editUrl); ?>"><?php echo begonia_e($item['title']); ?></a></td>
                                            <td><span class="begonia-stats-kind"><?php echo begonia_e($item['kind_label']); ?></span></td>
                                            <td><span class="begonia-stats-status"><?php echo begonia_e($item['status_label']); ?></span></td>
                                            <td><?php echo begonia_e($item['time_text']); ?></td>
                                            <td><a href="<?php echo begonia_attr($editUrl); ?>">编辑</a></td>
                                        </tr>
<?php endforeach; ?>
<?php else: ?>
                                        <tr>
                                            <td colspan="5" class="none">暂无草稿或待审核内容</td>
                                        </tr>
<?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
<?php $renderPager(
    $publishing['pending_pager'],
    'publishing',
    'pending_page',
    'begonia-stats-pending',
    ['published_page' => $publishing['published_pager']['page']]
); ?>
                            </div>
                        </section>

                        <section class="begonia-settings-panel<?php echo $activePanel === 'comments' ? ' is-active' : ''; ?>"
                                 id="begonia-panel-comments"
                                 data-begonia-panel="comments"
                                 aria-labelledby="begonia-tab-comments"<?php echo $activePanel === 'comments' ? '' : ' hidden'; ?>>
                            <h3 class="begonia-admin-group">评论</h3>
                            <?php $renderRangeTabs('comments', 'comment_range', $comments['days'], $comments['start_date'], $comments['end_date']); ?>
                            <div class="begonia-stats-tiles">
<?php $renderTiles($commentTiles); ?>
                            </div>
<?php if ($comments['has_data']): ?>
                            <div class="begonia-stats-block">
                                <h4 class="begonia-stats-heading">评论趋势</h4>
                                <div class="begonia-stats-chart" data-begonia-chart-wrap="comments">
                                    <canvas id="begonia-stats-chart-comments" data-begonia-chart="comments" role="img" aria-label="<?php echo begonia_attr($comments['range_label'] . '评论趋势折线图'); ?>"><?php echo begonia_e($comments['range_label'] . '评论趋势折线图，数据见下方每日数据。'); ?></canvas>
                                    <p class="begonia-stats-chart-error" data-begonia-chart-error hidden>图表暂时无法显示，请查看下方的每日数据。</p>
                                </div>
                            </div>
                            <details class="begonia-stats-details">
                                <summary>查看每日数据</summary>
                                <div class="begonia-stats-table-scroll">
                                    <table class="typecho-list-table begonia-stats-table">
                                        <colgroup>
                                            <col width="60%" />
                                            <col width="40%" />
                                        </colgroup>
                                        <thead>
                                        <tr>
                                            <th>日期</th>
                                            <th class="right">新增评论</th>
                                        </tr>
                                        </thead>
                                        <tbody>
<?php foreach (array_reverse($comments['daily']) as $dayRow): ?>
                                        <tr>
                                            <td><?php echo begonia_e($dayRow['date']); ?></td>
                                            <td class="right begonia-stats-num"><?php echo begonia_e($number($dayRow['count'])); ?></td>
                                        </tr>
<?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </details>
<?php else: ?>
                            <p class="begonia-stats-empty">所选时间范围内暂无新增评论。</p>
<?php endif; ?>

                            <div class="begonia-stats-block">
                                <h4 class="begonia-stats-heading" id="begonia-stats-comments">评论列表</h4>
                                <div class="begonia-stats-table-scroll">
                                    <table class="typecho-list-table begonia-stats-table begonia-stats-table--comments">
                                        <colgroup>
                                            <col width="24%" />
                                            <col width="34%" />
                                            <col width="26%" />
                                            <col width="16%" />
                                        </colgroup>
                                        <thead>
                                        <tr>
                                            <th>评论者</th>
                                            <th>评论内容</th>
                                            <th>所属内容</th>
                                            <th>时间</th>
                                        </tr>
                                        </thead>
                                        <tbody>
<?php if ($comments['comment_items']): ?>
<?php foreach ($comments['comment_items'] as $comment): ?>
<?php $commentUrl = $options->adminUrl('manage-comments.php?cid=' . (int)$comment['cid'], true); ?>
                                        <tr>
                                            <td>
                                                <div class="begonia-stats-comment-author">
<?php if ($comment['avatar'] !== ''): ?>
                                                    <img class="begonia-stats-avatar" src="<?php echo begonia_attr($comment['avatar']); ?>" alt="" width="32" height="32" loading="lazy" />
<?php else: ?>
                                                    <span class="begonia-stats-avatar begonia-stats-avatar--initial" aria-hidden="true"><?php echo begonia_e($comment['initial']); ?></span>
<?php endif; ?>
                                                    <span class="begonia-stats-comment-name">
                                                        <span class="begonia-stats-comment-author-name"><?php echo begonia_e($comment['author']); ?></span>
<?php if ($comment['role_label'] !== ''): ?>
                                                        <span class="begonia-stats-role"><?php echo begonia_e($comment['role_label']); ?></span>
<?php endif; ?>
                                                    </span>
                                                </div>
                                            </td>
                                            <td><a class="begonia-stats-comment-excerpt" href="<?php echo begonia_attr($commentUrl); ?>"><?php echo begonia_e($comment['excerpt'] !== '' ? $comment['excerpt'] : '（无内容）'); ?></a></td>
                                            <td>
<?php if ($comment['content_exists']): ?>
                                                <a href="<?php echo begonia_attr($commentUrl); ?>"><?php echo begonia_e($comment['content_title']); ?></a>
<?php else: ?>
                                                <span class="weak">内容已删除</span>
<?php endif; ?>
<?php if ($comment['status'] !== 'approved'): ?>
                                                <em class="status"><?php echo begonia_e($comment['status_label']); ?></em>
<?php endif; ?>
                                            </td>
                                            <td><?php echo begonia_e($comment['created_text']); ?></td>
                                        </tr>
<?php endforeach; ?>
<?php else: ?>
                                        <tr>
                                            <td colspan="4" class="none">暂无评论</td>
                                        </tr>
<?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
<?php $renderPager($comments['comment_pager'], 'comments', 'comment_page', 'begonia-stats-comments'); ?>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
        </div>
        <noscript>
            <style>.begonia-settings-panel{display:block!important}.begonia-settings-panel[hidden]{display:block!important}</style>
        </noscript>
    </div>
</main>

<script type="application/json" id="begonia-stats-chart-data"><?php echo $chartJson; ?></script>
<script src="https://cdn.bootcdn.net/ajax/libs/Chart.js/4.4.1/chart.umd.min.js" defer></script>
<script src="<?php echo begonia_attr(begonia_admin_asset_url('theme-settings.js')); ?>" defer></script>
<script src="<?php echo begonia_attr(begonia_admin_asset_url('statistics.js')); ?>" defer></script>
<?php
require $adminDir . 'copyright.php';
require $adminDir . 'common-js.php';
require $adminDir . 'form-js.php';
require $adminDir . 'footer.php';
