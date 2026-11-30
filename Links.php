<?php
/**
 * Links
 *
 * 友情链接页面模板。
 * 页面正文在后台用 Markdown / HTML 自行编辑（说明、申请须知、申请格式、
 * 联系方式都写在这里），下面自动列出友链卡片，最底部是评论区，
 * 其它站长想加友链直接在评论区留言即可。
 *
 * @package custom
 *
 * @author      Geek0ne
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$setting = $GLOBALS['VOIDPlusSetting'];

if (!Utils::isPjax()) {
    $this->need('includes/head.php');
    $this->need('includes/header.php');
}

$voidItems = Utils::parseLinkList($setting['links']);
?>

<main id="pjax-container">
    <title hidden>
        <?php Contents::title($this); ?>
    </title>

    <?php $this->need('includes/ldjson.php'); ?>
    <?php $this->need('includes/banner.php'); ?>

    <div class="wrapper container">
        <div class="contents-wrap">
            <section id="post" class="float-up">
                <article class="post yue">
                    <div class="articleBody">
                        <?php $this->content(); ?>
                    </div>

                    <section class="void-links">
                        <?php echo Utils::getLinkListHtml($voidItems); ?>
                    </section>
                </article>
            </section>
        </div>

        <!--评论区：申请友链直接在这里留言-->
        <?php $this->need('includes/comments.php'); ?>
    </div>
</main>

<?php
if (!Utils::isPjax()) {
    $this->need('includes/footer.php');
}
?>
