<?php
/**
 * search.php
 *
 * 全局搜索页。
 *
 * Typecho 的搜索归档类型是 search，主题根目录存在同名文件时会被自动选中，
 * 因此不用改写路由，顶栏搜索框照旧走 /search/关键字/ 就落到这个页面上。
 *
 * @author      Geek0ne
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$setting = $GLOBALS['VOIDPlusSetting'];

if (!Utils::isPjax()) {
    $this->need('includes/head.php');
    $this->need('includes/header.php');
}

$voidKeyword = trim((string)$this->getArchiveKeywords());
?>

<main id="pjax-container">
    <title hidden>
        <?php Contents::title($this); ?>
    </title>

    <?php $this->need('includes/ldjson.php'); ?>
    <?php $this->need('includes/banner.php'); ?>

    <div class="wrapper container">
        <div class="contents-wrap">
            <section id="index-list" class="float-up">
                <div class="void-search">
                    <div class="void-search-box">
                        <input type="text" id="void-search-input" value="<?php echo Utils::esc($voidKeyword); ?>"
                            placeholder="输入关键字，回车开始搜索" autocomplete="off"
                            onkeydown="VOIDPlus.enterSearch(this);" />
                        <button type="button" onclick="VOIDPlus.startSearch('#void-search-input');">
                            <i class="voidicon-search"></i><span>搜索</span>
                        </button>
                    </div>
                    <?php if($voidKeyword !== ''): ?>
                        <p class="void-search-meta">
                            关键字「<?php echo Utils::esc($voidKeyword); ?>」共找到
                            <?php echo (int)$this->getTotal(); ?> 篇文章
                        </p>
                    <?php endif; ?>
                </div>

                <?php if($voidKeyword !== '' && $this->have()): ?>
                    <?php $this->need('includes/archives-list.php'); ?>
                    <?php $this->pageNav('<span aria-label="上一页">←</span>', '<span aria-label="下一页">→</span>', 1, '...', 'wrapClass=pager&prevClass=prev&nextClass=next'); ?>
                <?php elseif($voidKeyword !== ''): ?>
                    <div class="void-search-empty">
                        <p>没有找到与「<?php echo Utils::esc($voidKeyword); ?>」相关的文章。</p>
                        <p>换个关键字试试，或者从下面的分类、标签里逛逛。</p>
                    </div>
                    <?php $this->need('includes/search-suggest.php'); ?>
                <?php else: ?>
                    <div class="void-search-empty">
                        <p>输入关键字开始搜索，范围覆盖全部文章的标题与正文。</p>
                    </div>
                    <?php $this->need('includes/search-suggest.php'); ?>
                <?php endif; ?>
            </section>
        </div>
    </div>
</main>

<?php
if (!Utils::isPjax()) {
    $this->need('includes/footer.php');
}
?>