<?php
/**
 * footer.php
 *
 * 底栏
 *
 * @author      Geek0ne
 * @version     2019-01-15 0.1
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
$setting = $GLOBALS['VOIDPlusSetting'];
?>
        <footer>
            <div class="container wide">
                <section>
                    <p>© <?php echo Utils::getCopyrightYears(); ?> <span class="brand"><?php echo $this->options->title; ?></span></p>
                    <p>感谢陪伴：<span id="uptime"><?php echo Utils::getUptimeText(); ?></span></p>
                </section>
                <section>
                    <p>Powered by <a href="http://typecho.org/">Typecho</a> • <a href="https://github.com/Geek0ne/VOID-Plus">Theme VOID-Plus</a></p>
                    <?php if($setting['beian'] == '1' && !empty($setting['beianText'])): ?>
                    <p class="beian">
                        <img class="beian-icon" src="<?php Utils::indexTheme('/assets/images/Guohui.png'); ?>" alt="中华人民共和国国徽" width="20" height="22">
                        <a href="https://beian.miit.gov.cn/" target="_blank" rel="noopener noreferrer nofollow"><?php echo Utils::esc(Utils::formatBeian($setting['beianText'])); ?></a>
                    </p>
                    <?php endif; ?>
                    <p><?php echo $setting['footer']; ?></p>
                    <?php if(Utils::isPluginAvailable('VOIDPlus') && class_exists('VOIDPlus_Plugin')): ?>
                        <?php echo VOIDPlus_Plugin::renderSubscribeBox(); ?>
                    <?php endif; ?>
                </section>
                <?php $footerLicense = Utils::getLicenseHtml($setting['license']); ?>
                <?php if(!empty($footerLicense)): ?>
                <div class="copyright"><?php echo $footerLicense; ?></div>
                <?php endif; ?>
            </div>
        </footer>

        <!--侧边控制按钮（仅保留：回顶部、文章目录伸缩）-->
        <aside id="ctrler-panel">
            <div class="ctrler-item" id="go-top">
                <a target="_self" aria-label="返回顶部" href="javascript:void(0);" style="transform: translateX(-2px);" onclick="VOIDPlus_SmoothScroller.scrollTo(0);"><i class="voidicon-up"></i></a>
            </div>

            <div aria-label="展开或关闭文章目录" class="ctrler-item" id="toggle-toc">
                <a target="_self" href="javascript:void(0);" style="margin-left: -2px" onclick="TOC.toggle()"><i class="voidicon-left"></i></a>
            </div>

            <?php if($this->is('single')): ?>
            <div aria-label="进入或退出专注阅读模式" class="ctrler-item" id="toggle-focus">
                <a target="_self" href="javascript:void(0);" onclick="VOIDPlus_Focus.toggle();">
                    <svg class="voidicon-svg" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9V5a1 1 0 0 1 1-1h4M20 9V5a1 1 0 0 0-1-1h-4M4 15v4a1 1 0 0 0 1 1h4M20 15v4a1 1 0 0 1-1 1h-4"/></svg>
                </a>
            </div>
            <?php endif; ?>
        </aside>


        <?php if(!empty($setting['serviceworker'])): ?>
        <script>
            var serviceWorkerUri = '/<?php echo $setting['serviceworker']; ?>';
            if ('serviceWorker' in navigator) {  
                navigator.serviceWorker.register(serviceWorkerUri).then(function() {
                    if (navigator.serviceWorker.controller) {
                        console.log('Service woker is registered and is controlling.');
                    } else {
                        console.log('Please reload this page to allow the service worker to handle network operations.');
                    }
                }).catch(function(error) {
                    console.log('ERROR: ' + error);
                });
            } else {
                console.log('Service workers are not supported in the current browser.');
            }
        </script>
        <?php else: ?>
        <script>
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistrations().then(function(registrations) {
            for(let registration of registrations) {
                registration.unregister()
            }}).catch(function(err) {
                console.log('Service Worker registration failed: ', err);
            });
        }
        </script>
        <?php endif; ?>
        <script data-manual src="<?php Utils::indexTheme('/assets/bundle.js?v=' . $GLOBALS['VOIDPlusVersion']); ?>"></script>
        <?php if($setting['enableMath']): ?>
        <script src='<?php Utils::indexTheme('/assets/libs/mathjax/2.7.4/MathJax.js'); ?>'></script>
        <?php endif; ?>
        <script src="<?php Utils::indexTheme('/assets/VOID-Plus.js?v=' . $GLOBALS['VOIDPlusVersion']); ?>"></script>
        <script>
        if($(".OwO").length > 0){
            new OwO({
                logo: 'OωO',
                container: document.getElementsByClassName('OwO')[0],
                target: document.getElementsByClassName('input-area')[0],
                api: '<?php Utils::indexTheme('/assets/libs/owo/OwO_03.json'); ?>',
                position: 'down',
                width: '400px',
                maxHeight: '250px'
            });
        }
        </script>
        <?php if($setting['pjax']): ?>
        <script>
            $(document).on('pjax:complete',function(){
                <?php echo $setting['pjaxreload']; ?>
            })
            <?php if(Utils::isPluginAvailable('ExSearch')): ?>
            function ExSearchCall(item){
                if (item && item.length) {
                    $('.ins-close').click(); // 关闭搜索框
                    let url = item.attr('data-url'); // 获取目标页面 URL
                    $.pjax({url: url, 
                        container: '#pjax-container',
                        fragment: '#pjax-container',
                        timeout: 8000, }); // 发起一次 PJAX 请求
                }
            }
            <?php endif; ?>
        </script>
        <?php endif; ?>
        <?php $this->footer(); ?>
    </body>
</html>
