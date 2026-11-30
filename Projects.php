<?php
/**
 * Projects
 *
 * 我的项目页面模板。
 * 项目介绍写在这里，下面自动列出项目卡片，最底部是评论区。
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

$voidItems = Utils::parseLinkList($setting['projects']);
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
