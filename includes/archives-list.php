<?php
/**
 * archives-list.php
 *
 * 归档页文章列表。搜索页复用这一段，
 * 保证搜索结果的排版与分类、标签页完全一致。
 *
 * @author      Geek0ne
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$setting = $GLOBALS['VOIDPlusSetting'];
?>
<ul id="masonry">
<?php while($this->next()): ?>
    <?php $bannerAsCover = $this->fields->bannerascover; if($this->fields->banner == '') $bannerAsCover='0'; ?>
    <li id="p-<?php $this->cid(); ?>"  class="masonry-item style-<?php echo $bannerAsCover; ?>">
        <a href="<?php $this->permalink(); ?>">    
            <article class="yue">
                <?php if($this->fields->banner != ''): ?>
                    <div class="banner">
                        <?php if (Helper::options()->lazyload == '1'): ?>
                            <?php if($setting['browserLevelLoadingLazy']): ?>
                                <img class="lazyload browserlevel-lazy" src="<?php echo Utils::esc($this->fields->banner);?>" loading="lazy">
                             <?php else: ?>
                                <?php if($setting['bluredLazyload']): ?>
                                    <img src="<?php echo Contents::genBluredPlaceholderSrc($this->fields->banner); ?>" class="blured-placeholder">
                                <?php endif; ?>
                                <img class="lazyload" data-src="<?php echo Utils::esc($this->fields->banner);?>">
                            <?php endif; ?>
                        <?php else: ?>
                            <img src="<?php echo Utils::esc($this->fields->banner);?>">
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <div class="content-wrap">
                    <div class="post-meta-index">
                        <time datetime="<?php echo date('c', $this->created); ?>"><?php echo date('M d, Y', $this->created); ?></time>
                        <?php if($setting['VOIDPlusPlugin']): ?>
                            <span class="word-count">+ <?php echo $this->wordCount; ?> 字</span>
                        <?php endif; ?>
                        <?php echo Utils::revisionBadge((int)$this->cid); ?>
                    </div>

                    <h1 class="title"><?php $this->title(); ?></h1>
                    <?php if($this->fields->excerpt != ''): ?> 
                        <p class="headline single"><?php echo Utils::esc($this->fields->excerpt); ?></p>
                    <?php else: ?>
                        <p class="excerpt"><?php if(Utils::isMobile()) $this->excerpt(60); else $this->excerpt(100); ?><?php if($this->is('index')) echo " | <a class=\"full-link\" href=\"{$this->permalink}\">阅读全文</a>"; ?></p>
                    <?php endif; ?>
                </div>
            </article>
        </a>
    </li>
    <script>VOIDPlus_Ui.MasonryCtrler.watch("p-<?php $this->cid(); ?>");</script>
<?php endwhile; ?>
</ul>