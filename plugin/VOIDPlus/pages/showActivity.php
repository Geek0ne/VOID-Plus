<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
/**
 * 展示互动情况，比如评论赞踩、文章点赞等
 */
// 后台渲染面板时插件入口可能还没被载入，这里自行引入所需类库
require_once dirname(__DIR__) . '/libs/Subscribe.php';

include 'header.php';
include 'menu.php';
?>
<link rel="stylesheet" href="<?php Helper::options()->pluginUrl('VOIDPlus/pages/votes.03.css') ?>">

<div class="main">
    <div class="body container">
        <div class="row typecho-page-main" role="main">
            <div id="votes-container">
                <div class="typecho-page-title" style="margin-top: 50px">
                    <h2>最近的访客互动</h2>
                </div>
                <?php if (class_exists('VOIDPlus_Subscribe')): ?>
                <div class="void-mail-queue" style="margin-bottom: 18px; font-size: 13px;">
                    邮件订阅：有效订阅者 <b><?php echo VOIDPlus_Subscribe::subscriberCount(); ?></b> 人，
                    待发邮件 <b><?php echo VOIDPlus_Subscribe::pending(); ?></b> 封。
                    <button type="button" class="btn primary" onclick="voidFlushMails(this)">立即发送待发邮件</button>
                    <span id="void-mail-result"></span>
                </div>
                <script>
                function voidFlushMails(btn) {
                    btn.disabled = true;
                    var x = new XMLHttpRequest();
                    x.open('POST', '<?php echo VOIDPlus_Subscribe::actionUrl('flushmails=1', true); ?>', true);
                    x.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
                    x.onload = function () {
                        btn.disabled = false;
                        try {
                            var r = JSON.parse(x.responseText);
                            document.getElementById('void-mail-result').textContent = '：' + (r.msg || '完成');
                        } catch (e) {
                            document.getElementById('void-mail-result').textContent = '：完成';
                        }
                    };
                    x.send();
                }
                </script>
                <?php endif; ?>
                <ul id="votes">
                </ul>
                <button class="btn primary loadmore" onclick="window.loadMoreActivity()">加载更多</button>
            </div>
        </div>
    </div>
</div>

<?php
include 'copyright.php';
include 'common-js.php'
?>

<script>
window.queryActivityUrl = "<?php Helper::options()->index('/action/void?show=1'); ?>";
</script>
<script src="<?php Helper::options()->pluginUrl('VOIDPlus/pages/votes.02.js') ?>"></script>

<?php
include 'footer.php';
?>