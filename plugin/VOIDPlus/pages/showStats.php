<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 访问统计面板
 *
 * 展示近 30 天的访问量、热门文章与设备分布，数据来自 voidplus_visits 明细表。
 */

// 后台渲染面板时插件入口可能还没被载入，这里自行引入所需类库
require_once dirname(__DIR__) . '/libs/Stats.php';

include 'header.php';
include 'menu.php';

$voidDays = 30;
$voidSummary = VOIDPlus_Stats::summary($voidDays);
$voidDaily = VOIDPlus_Stats::daily($voidDays);
$voidTop = VOIDPlus_Stats::topPosts(10);
$voidAgents = VOIDPlus_Stats::agents($voidDays);
$voidMaxPv = 0;
foreach ($voidDaily as $voidRow) {
    $voidMaxPv = max($voidMaxPv, (int)$voidRow['pv']);
}
?>
<link rel="stylesheet" href="<?php Helper::options()->pluginUrl('VOIDPlus/pages/votes.03.css') ?>">
<style>
    .void-stats { padding: 0 20px 60px; }
    .void-stats h2 { font-size: 16px; margin: 28px 0 12px; }
    .void-cards { display: flex; flex-wrap: wrap; gap: 12px; margin: 24px 0 8px; }
    .void-card {
        flex: 1 1 160px; padding: 16px 18px; border: 1px solid #e5e5e5;
        border-radius: 10px; background: #fafafa;
    }
    .void-card b { display: block; font-size: 26px; line-height: 1.2; }
    .void-card span { color: #888; font-size: 13px; }
    .void-table { width: 100%; border-collapse: collapse; font-size: 13px; }
    .void-table th, .void-table td {
        padding: 7px 10px; border-bottom: 1px solid #eee; text-align: left;
    }
    .void-table th { color: #888; font-weight: 500; }
    .void-bar { height: 8px; background: #4a90d9; border-radius: 4px; min-width: 2px; }
    .void-cols { display: flex; flex-wrap: wrap; gap: 24px; }
    .void-cols > div { flex: 1 1 260px; }
    .void-empty { color: #999; padding: 12px 0; }
</style>

<div class="main">
    <div class="body container">
        <div class="row typecho-page-main" role="main">
            <div class="void-stats">
                <div class="typecho-page-title" style="margin-top: 30px">
                    <h2>访问统计（近 30 天）</h2>
                </div>

                <div class="void-cards">
                    <div class="void-card"><b><?php echo $voidSummary['pv']; ?></b><span>浏览量 PV</span></div>
                    <div class="void-card"><b><?php echo $voidSummary['uv']; ?></b><span>独立访客 UV</span></div>
                    <div class="void-card"><b><?php echo $voidSummary['all']; ?></b><span>累计访问</span></div>
                </div>

                <h2>每日访问</h2>
                <?php if (!count($voidDaily)): ?>
                    <div class="void-empty">近 30 天还没有访问记录。</div>
                <?php else: ?>
                <table class="void-table">
                    <tr><th>日期</th><th>PV</th><th>UV</th><th style="width:40%">趋势</th></tr>
                    <?php foreach ($voidDaily as $voidRow): ?>
                    <?php $voidPv = (int)$voidRow['pv']; ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$voidRow['day']); ?></td>
                        <td><?php echo $voidPv; ?></td>
                        <td><?php echo (int)$voidRow['uv']; ?></td>
                        <td>
                            <div class="void-bar" style="width:<?php echo $voidMaxPv > 0 ? round($voidPv / $voidMaxPv * 100) : 0; ?>%"></div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <?php endif; ?>

                <h2>热门文章</h2>
                <?php if (!count($voidTop)): ?>
                    <div class="void-empty">暂无数据。</div>
                <?php else: ?>
                <table class="void-table">
                    <tr><th>文章</th><th style="width:80px">访问量</th></tr>
                    <?php foreach ($voidTop as $voidRow): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string)$voidRow['title']); ?></td>
                        <td><?php echo (int)$voidRow['pv']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </table>
                <?php endif; ?>

                <h2>设备与系统</h2>
                <div class="void-cols">
                    <div>
                        <table class="void-table">
                            <tr><th>操作系统</th><th style="width:80px">次数</th></tr>
                            <?php foreach ($voidAgents['os'] as $voidRow): ?>
                            <tr>
                                <td><?php echo htmlspecialchars((string)$voidRow['os']); ?></td>
                                <td><?php echo (int)$voidRow['n']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                    <div>
                        <table class="void-table">
                            <tr><th>浏览器</th><th style="width:80px">次数</th></tr>
                            <?php foreach ($voidAgents['browser'] as $voidRow): ?>
                            <tr>
                                <td><?php echo htmlspecialchars((string)$voidRow['browser']); ?></td>
                                <td><?php echo (int)$voidRow['n']; ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
include 'copyright.php';
include 'common-js.php'
?>

<?php
include 'footer.php';
?>
