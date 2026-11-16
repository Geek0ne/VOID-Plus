<?php
/** 
 * banner.php
 *  
 * @author      Geek0ne
 * @version     2019-01-17 0.1
 * 
*/ 
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$setting = $GLOBALS['VOIDPlusSetting'];
$banner = $setting['defaultBanner'];
$blur = false;

if($this->is('post') || $this->is('page')) {
    $banner = $this->fields->bannerStyle < 2 ? $this->fields->banner : '';
    $blur = $this->fields->bannerStyle == 1;
    // 未设置文章主图时，回退到默认头图（如每日壁纸）
    if ($this->fields->bannerStyle < 2 && empty($banner)) {
        $banner = $setting['defaultBanner'];
    }
}
?>

<div class="lazy-wrap
    <?php 
        if(empty($banner)) echo ' no-banner';
        else echo ' loading dark';
        if($this->is('index')) echo ' index';
        if($this->is('archive') && !$this->have()) echo ' not-found'; ?>">

    <?php if(!empty($banner)): ?>
        <div id="banner" class="<?php if($blur) echo 'blur'; ?>">
            <?php if($setting['browserLevelLoadingLazy']): ?>
                <img class="lazyload browserlevel-lazy" src="<?php echo Utils::esc($banner); ?>" loading="lazy">
            <?php else: ?>
                <?php if($setting['bluredLazyload']): ?>
                    <img src="<?php echo Utils::esc(Contents::genBluredPlaceholderSrc($banner)); ?>" class="blured-placeholder remove-after">
                <?php endif; ?>
                <img class="lazyload" data-src="<?php echo Utils::esc($banner); ?>">
            <?php endif; ?>
        </div>
        <script>$('body>header').removeClass('force-dark').removeClass('no-banner');</script>
    <?php else: ?>
        <script>$('body>header').addClass('force-dark').addClass('no-banner');</script>
        <style>main>.lazy-wrap{min-height: 0;}</style>
    <?php endif; ?>

    <?php if(!$this->is('index')): ?>
        <div class="banner-title">
            <h1 class="post-title">
                <?php if(!$this->is('archive')): ?>
                    <?php $this->title(); ?>
                <?php else: ?>
                    <?php if ($this->have()): ?>
                        <?php $this->archiveTitle(array(
                            'category'  =>  _t('分类 "%s" 下的文章'),
                            'search'    =>  _t('包含关键字 "%s" 的文章'),
                            'tag'       =>  _t('包含标签 "%s" 的文章'),
                            'author'    =>  _t('"%s" 发布的文章')
                        ), '', '');  ?>
                    <?php else: ?>
                        <span class="glitch">0</span>
                    <?php endif; ?>
                <?php endif;?>
            </h1>
            <?php if(!$this->is('archive')): ?>
                <p class="post-meta">
                    <?php if($this->template == 'Archives.php') {
                        echo Utils::getCatNum()." 分类 × ".Utils::getPostNum()." 文章 × ".Utils::getTagNum()." 标签";
                        if($setting['VOIDPlusPlugin']) echo ' × <span id="totalWordCount"></span> 字';
                    } else{ ?>
                        <span><a href="<?php $this->author->permalink(); ?>"><?php $this->author(); ?></a></span>&nbsp;•&nbsp;
                        <time datetime="<?php echo date('c', $this->created); ?>"><?php echo date('Y-m-d', $this->created); ?></time>
                        <?php if($this->modified > $this->created): ?>
                            &nbsp;•&nbsp;<span class="post-modified" title="最后更新于 <?php echo date('Y-m-d H:i', $this->modified); ?>">更新于 <?php echo date('Y-m-d', $this->modified); ?></span>
                        <?php endif; ?>
                        &nbsp;•&nbsp;<a no-pjax target="_self" href="javascript:void(0);" onclick="VOIDPlus_SmoothScroller.scrollTo('#comments', -60)"><?php $this->commentsNum(); ?>&nbsp;评论</a>
                        <?php if($setting['VOIDPlusPlugin']): ?>
                            &nbsp;•&nbsp;<span><?php echo $this->viewsNum; ?>&nbsp;阅读<?php $voidReadTime = Utils::getReadTime($this->wordCount); if($voidReadTime): echo '&nbsp;·&nbsp;约 '.$voidReadTime.' 分钟'; endif; ?></span>
                        <?php endif; ?>
                        <?php if($this->user->hasLogin()): ?>
                            <?php if($this->is('post')): ?>
                            &nbsp;•&nbsp;<a target="_blank" href="<?php echo $this->options->adminUrl.'write-post.php?cid='.$this->cid;?>">编辑</a>
                            <?php else: ?>
                            &nbsp;•&nbsp;<a target="_blank" href="<?php echo $this->options->adminUrl.'write-page.php?cid='.$this->cid;?>">编辑</a>
                            <?php endif;?>
                        <?php endif;?>
                    <?php } ?>
                </p>
            <?php endif;?>
        </div>
    <?php elseif($this->is('index')): ?>
        <?php 
            $title = Helper::options()->title; 
            if($setting['indexBannerTitle']!='') $title = $setting['indexBannerTitle'];
            $subtitle = Helper::options()->description;
            if($setting['indexBannerSubtitle']!='') $subtitle = $setting['indexBannerSubtitle'];
        ?>
        <div class="banner-title index<?php if(!empty($banner)) echo ' force-normal'; ?>">
            <h1 class="post-title"><span class="brand"><span><?php echo $title; ?></span></span><br><span class="subtitle"><?php echo $subtitle; ?></span></h1>
        </div>
    <?php endif; ?>
</div>