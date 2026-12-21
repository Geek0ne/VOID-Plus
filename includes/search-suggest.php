<?php
/**
 * search-suggest.php
 *
 * 搜索页的分类与标签入口，搜索没有结果时给访客一个继续逛下去的地方。
 *
 * @author      Geek0ne
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
?>
<div class="void-search-suggest">
    <?php if (class_exists('Widget_Metas_Category_List')): ?>
    <h2>分类</h2>
    <div class="void-search-tags">
        <?php $this->widget('Widget_Metas_Category_List')->parse('<a href="{permalink}">{name}</a>'); ?>
    </div>
    <?php endif; ?>
    <?php if (class_exists('\\Widget\\Metas\\Tag\\Cloud')): ?>
    <h2>标签</h2>
    <div class="void-search-tags">
        <?php $this->widget('\\Widget\\Metas\\Tag\\Cloud')->parse('<a href="{permalink}">{name}</a>'); ?>
    </div>
    <?php endif; ?>
</div>