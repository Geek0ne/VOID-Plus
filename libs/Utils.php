<?php
/**
 * Utils.php
 * 
 * 工具类
 * 
 * @author      Geek0ne
 * @version     2019-01-15 0.01
 */

class Utils
{
    /**
     * 建站时间戳缓存
     *
     * @var int|null
     */
    private static $buildTimestamp = null;

    /**
     * HTML 属性转义，用于把用户可控内容安全地放入 meta / HTML 属性。
     *
     * ENT_QUOTES 同时转义双引号与单引号，避免属性提前闭合；
     * 第二个参数为 null 时按 UTF-8 处理，避免多字节字符被截断。
     *
     * @param  mixed $value
     * @return string
     */
    public static function esc($value)
    {
        if ($value === null || is_array($value) || is_object($value)) {
            return '';
        }
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * 输出相对首页路由，本方法会自适应伪静态
     * 
     * @return void
     */
    public static function index($path)
    {
        Helper::options()->index($path);
    }

    /**
     * 输出相对首页路径，本方法不处理伪静态，用于静态文件
     * 
     * @return void
     */
    public static function indexHome($path)
    {
        Helper::options()->siteUrl($path);
    }

    /**
     * 输出相对主题目录路径，用于静态文件
     * 
     * @return void
     */
    public static function indexTheme($path)
    {
        Helper::options()->themeUrl($path);
    }

    /**
     * 输出头像链接
     * 
     * @return void
     */
    public static function gravatar($mail, $size = 64, $d = '')
    {
        echo Typecho_Common::gravatarUrl($mail, $size, '', urlencode($d), true);
    }

    /**
     * 判断插件是否可用
     * 
     * @return bool
     */
    public static function isPluginAvailable($name) 
    {
        $plugins = Typecho_Plugin::export();
        $plugins = $plugins['activated'];
        return is_array($plugins) && array_key_exists($name, $plugins);
    }

    /**
     * 取某篇文章的累计修改次数
     *
     * 插件未安装或未启用时返回 0，主题据此隐藏「已更新 N 次」徽标。
     *
     * @param int $cid 文章 cid
     * @return int
     */
    public static function getRevisionCount($cid)
    {
        static $pluginReady = null;
        if ($pluginReady === null) {
            $pluginReady = class_exists('VOIDPlus_Plugin');
        }
        if (!$pluginReady) {
            return 0;
        }
        return (int)VOIDPlus_Plugin::getRevisionCount((int)$cid);
    }

    /**
     * 「已更新 N 次」徽标
     *
     * @param int $cid 文章 cid
     * @return string HTML，空串表示不显示
     */
    public static function revisionBadge($cid)
    {
        $count = self::getRevisionCount($cid);
        if ($count <= 0) {
            return '';
        }
        return '<span class="rev-badge" title="这篇文章被修改过 ' . $count . ' 次">已更新 ' . $count . ' 次</span>';
    }

    /**
     * PJAX判定
     * 
     * @return bool
     */
    public static function isPjax()
    {
        return array_key_exists('HTTP_X_PJAX', $_SERVER) && $_SERVER['HTTP_X_PJAX'];
    }

    /**
     * 使用衬线体判定
     */
    public static function isSerif($setting)
    {
        if(isset($_COOKIE['serif'])) {
            if ($_COOKIE['serif']=='1') return true; 
        } else {
            if ($setting['serifincontent']) return true;
        }
        return false;
    }

    /**
     * 界面大小风格
     * 1: 14px, 2: 16px, 3: 18px, 4: 20px, 5: 22px
     */
    public static function getTextSize($setting) {
        if(isset($_COOKIE['textsize'])) {
            return $_COOKIE['textsize'];
        } else {
            return $setting['defaultFontSize'];
        }
    }

    /**
     * 移动端判定
     * 
     * @return bool
     */
    public static function isMobile()
    { 
        if (isset ($_SERVER['HTTP_X_WAP_PROFILE'])){
            return TRUE;
        }
        
        if (isset ($_SERVER['HTTP_USER_AGENT'])) {
            $clientkeywords = array ('mobile','nokia','sony','ericsson','mot','samsung','htc','sgh','lg','sharp','sie-','philips','panasonic','alcatel','lenovo','iphone','ipod','blackberry','meizu','android','netfront','symbian','ucweb','windowsce','palm','operamini','operamobi','openwave','nexusone','cldc','midp','wap'
                ); 
            if (preg_match("/(" . implode('|', $clientkeywords) . ")/i", strtolower($_SERVER['HTTP_USER_AGENT']))){
                return TRUE;
            }
        }
        if (isset ($_SERVER['HTTP_ACCEPT'])){
            if ((strpos($_SERVER['HTTP_ACCEPT'], 'vnd.wap.wml') !== FALSE) && (strpos($_SERVER['HTTP_ACCEPT'], 'text/html') === FALSE || (strpos($_SERVER['HTTP_ACCEPT'], 'vnd.wap.wml') < strpos($_SERVER['HTTP_ACCEPT'], 'text/html')))){
                return TRUE;
            }
        }
        return FALSE;
    }

    /**
     * iOS 判定
     */
    public static function isIosSafari () {
        return strpos($_SERVER['HTTP_USER_AGENT'], 'iPhone') || strpos($_SERVER['HTTP_USER_AGENT'], 'iPad');
    }

    /**
     * 编辑界面添加Button
     * 
     * @return void
     */
    public static function addButton()
    {
        echo '<script src="';
        self::indexTheme('/assets/libs/owo/owo_03.js');
        echo '"></script>';

        echo '<script src="';
        self::indexTheme('/assets/editor.js');
        echo '"></script>';

        echo '<link rel="stylesheet" href="';
        self::indexTheme('/assets/libs/owo/owo.min.css');
        echo '" />';

        self::adminStyle();
    }

    /**
     * 后台样式
     *
     * 文章编辑页与页面编辑页共用。编辑器脚本与表情组件只在文章页需要，
     * 由 addButton() 负责追加。
     *
     * @return void
     */
    public static function adminStyle()
    {
        echo '<style>#custom-field textarea,#custom-field input{width:100%}
        .OwO span{background:none!important;width:unset!important;height:unset!important}
        .OwO .OwO-body .OwO-items{
            -webkit-overflow-scrolling: touch;
            overflow-x: hidden;
        }
        .OwO .OwO-body .OwO-items-image .OwO-item{
            max-width:-moz-calc(20% - 10px);
            max-width:-webkit-calc(20% - 10px);
            max-width:calc(20% - 10px)
        }
        @media screen and (max-width:767px){
            .comment-info-input{flex-direction:column;}
            .comment-info-input input{max-width:100%;margin-top:5px}
            #comments .comment-author .avatar{
                width: 2.5rem;
                height: 2.5rem;
            }
        }
        @media screen and (max-width:760px){
            .OwO .OwO-body .OwO-items-image .OwO-item{
                max-width:-moz-calc(25% - 10px);
                max-width:-webkit-calc(25% - 10px);
                max-width:calc(25% - 10px)
            }
        }
        .wmd-button-row{height:unset}
        /* 核心给文章区的说明文字设了 -0.5em 负边距，主题自定义字段的说明
           不在 .typecho-option 内，兜底规则失效，会压到输入框上，这里恢复正常间距 */
        .typecho-post-area #custom-field .fields .field .description{margin-top:.5em}
        </style>';
    }

    /**
     * 估算文章阅读时长（分钟）
     *
     * 中文按每分钟 400 字估算。
     *
     * @param int $wordCount 字数
     * @return int 分钟数，0 表示字数不足
     */
    public static function getReadTime($wordCount)
    {
        $words = (int)$wordCount;
        if ($words <= 0) {
            return 0;
        }
        $minutes = (int)ceil($words / 400);
        return $minutes > 0 ? $minutes : 1;
    }

    /**
     * 按行拆分文本
     *
     * 统一 CRLF / CR / LF 三种换行，去掉空行与以 # 开头的注释行。
     *
     * @param string $text 原始文本
     * @return array 每行一个字符串
     */
    public static function toLines($text)
    {
        // 不同系统的换行符不统一，统一成 LF 再切。这里用 chr() 构造换行符，避免源码里的转义序列被工具链改写。
        $voidNl = chr(10);
        $voidText = str_replace(array(chr(13) . chr(10), chr(13), $voidNl), $voidNl, (string)$text);
        $lines = array();
        foreach (explode($voidNl, $voidText) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $lines[] = $line;
        }
        return $lines;
    }

    /**
     * 解析友链 / 项目清单
     *
     * 每行一条，格式：名称|链接|描述|头像，描述与头像可省略；
     * 以 # 开头的行当作注释忽略。
     *
     * @param string $text 原始文本
     * @return array 每项含 name / url / desc / avatar
     */
    public static function parseLinkList($text)
    {
        $result = array();
        foreach (self::toLines($text) as $line) {
            $parts = array_map('trim', explode('|', $line));
            $name = isset($parts[0]) ? $parts[0] : '';
            if ($name === '') {
                continue;
            }
            $result[] = array(
                'name' => $name,
                'url' => isset($parts[1]) ? $parts[1] : '',
                'desc' => isset($parts[2]) ? $parts[2] : '',
                'avatar' => isset($parts[3]) ? $parts[3] : ''
            );
        }
        return $result;
    }

    /**
     * 生成友链 / 项目卡片列表
     *
     * 链接只允许 http 与 https，避免把 javascript: 之类写进 href。
     *
     * @param array $items parseLinkList 的返回值
     * @return string HTML
     */
    public static function getLinkListHtml($items)
    {
        if (!count($items)) {
            return '<div class="void-links-empty">'
                . '<p>还没有配置内容</p>'
                . '<p class="void-links-empty-tip">在「外观 → 设置外观」里按行填写「名称|链接|描述」即可</p>'
                . '</div>';
        }
        $html = '<div class="void-link-grid">';
        foreach ($items as $item) {
            $name = self::esc($item['name']);
            $desc = self::esc($item['desc']);
            $url = self::esc($item['url']);
            // 首字徽标，让卡片有一眼可辨的视觉锚点；填了头像就改用真实图标
            $initial = self::esc(mb_substr($item['name'], 0, 1, 'UTF-8'));
            $avatar = self::esc(isset($item['avatar']) ? $item['avatar'] : '');
            $avatarHtml = '<span class="void-link-avatar" aria-hidden="true">'
                . '<span class="void-link-initial">' . $initial . '</span>';
            if ($avatar !== '' && preg_match('#^https?://#i', $item['avatar'])) {
                $avatarHtml .= '<img src="' . $avatar . '" alt="" loading="lazy" '
                    . 'onerror="this.remove()">';
            }
            $avatarHtml .= '</span>';

            $inner = $avatarHtml
                . '<span class="void-link-body">'
                . '<span class="void-link-name">' . $name . '</span>';
            if ($desc !== '') {
                $inner .= '<span class="void-link-desc">' . $desc . '</span>';
            }
            if ($url !== '') {
                $inner .= '<span class="void-link-url">' . $url . '</span>';
            }
            $inner .= '</span>'
                . '<span class="void-link-arrow" aria-hidden="true">&#8599;</span>';

            if (preg_match('#^https?://#i', $item['url'])) {
                $html .= '<a class="void-link-card" href="' . $url . '" target="_blank" '
                    . 'rel="noopener noreferrer nofollow">' . $inner . '</a>';
            } else {
                $html .= '<div class="void-link-card">' . $inner . '</div>';
            }
        }
        $html .= '</div>';
        return $html;
    }

    /**
     * 判定内容是否过时
     * 
     * @return array
     */
    public static function isOutdated($archive)
    {
        $created = round((time()- $archive->created) / 3600 / 24);
        $updated = round((time()- $archive->modified) / 3600 / 24);

        return array("is" => $created > 90,
                    "created" => $created,
                    "updated" => $updated);
    }

    /**
     * 解析建站时间
     *
     * 支持 2019-5-3、2019/5/3、2019.5.3、2019年5月3日、20190503 等写法，
     * 只填年份时按 1 月 1 日处理。日期不合法返回 0。
     *
     * @param string $text 原始文本
     * @return int 时间戳，0 表示无效
     */
    public static function parseBuildTime($text)
    {
        $text = trim((string) $text);
        if ($text === '') {
            return 0;
        }

        // 中文年月日与常见分隔符统一
        $text = str_replace(array('年', '月', '日'), array('-', '-', ''), $text);
        $text = preg_replace('/[^0-9\-.\/]/u', '', $text);
        if ($text === null || $text === '') {
            return 0;
        }

        // 紧凑写法 20190503
        if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $text, $m)) {
            $parts = array($m[1], $m[2], $m[3]);
        } else {
            $text = str_replace(array('/', '.'), '-', $text);
            $parts = explode('-', $text);
        }

        $parts = array_values(array_filter($parts, 'strlen'));
        if (count($parts) === 1 && preg_match('/^\d{4}$/', $parts[0])) {
            $parts = array($parts[0], '1', '1');
        }
        if (count($parts) < 3) {
            return 0;
        }

        $year  = (int) $parts[0];
        $month = (int) $parts[1];
        $day   = (int) $parts[2];

        if ($year < 1970 || $year > 3000 || !checkdate($month, $day, $year)) {
            return 0;
        }

        return mktime(0, 0, 0, $month, $day, $year);
    }

    /**
     * 后台指定的建站时间
     *
     * @return int 时间戳，0 表示未指定或格式无效
     */
    public static function getCustomBuildTime()
    {
        // 主题设置在 functions.php 中载入全局,这里兜底以防被提前调用
        $setting = isset($GLOBALS['VOIDPlusSetting'])
            ? $GLOBALS['VOIDPlusSetting']
            : self::getVOIDPlusSettings();
        if (empty($setting['siteBuildTime'])) {
            return 0;
        }

        return self::parseBuildTime($setting['siteBuildTime']);
    }

    /**
     * 页脚版权年份
     *
     * 指定了建站时间则显示「起始年-当前年」，否则只显示当前年。
     *
     * @return string
     */
    public static function getCopyrightYears()
    {
        $now = (int) date('Y');
        $start = self::getCustomBuildTime();

        if ($start > 0) {
            $year = (int) date('Y', $start);
            if ($year > 0 && $year < $now) {
                return $year . '-' . $now;
            }
        }

        return (string) $now;
    }

    /**
     * 建站时间戳
     *
     * 后台指定了建站时间则以其为准，否则回退到最早一篇文章的写作时间。
     * 同一次请求内只查询一次。
     *
     * @return int
     */
    public static function getBuildTimestamp()
    {
        if (self::$buildTimestamp !== null) {
            return self::$buildTimestamp;
        }

        $custom = self::getCustomBuildTime();
        if ($custom > 0) {
            self::$buildTimestamp = $custom;
            return self::$buildTimestamp;
        }

        $db = Typecho_Db::get();
        $content = $db->fetchRow($db->select()->from('table.contents')
            ->where('table.contents.status = ?', 'publish')
            ->where('table.contents.password IS NULL')
            ->order('table.contents.created', Typecho_Db::SORT_ASC)
            ->limit(1));

        if (count($content)) {
            self::$buildTimestamp = (int) $content['created'];
        } else {
            self::$buildTimestamp = time();
        }

        return self::$buildTimestamp;
    }

    /**
     * 陪伴时长文本
     *
     * 服务端先算一次，页脚首屏即可显示，脚本再逐秒刷新。
     *
     * @return string
     */
    public static function getUptimeText()
    {
        $times = time() - self::getBuildTimestamp();
        if ($times < 0) {
            $times = 0;
        }

        $days = floor($times / (60 * 60 * 24));
        $times %= 60 * 60 * 24;
        $hours = floor($times / (60 * 60));
        $times %= 60 * 60;
        $minutes = floor($times / 60);
        $times %= 60;
        $seconds = floor($times);

        return $days . ' 天 ' . $hours . ' 小时 ' . $minutes . ' 分 ' . $seconds . ' 秒 ';
    }

    /**
     * 输出建站时间
     *
     * 带时区偏移，浏览器解析后与服务端算出的绝对时刻一致，
     * 否则两端会差一个时区偏移。
     *
     * @return void
     */
    public static function getBuildTime()
    {
        echo date('Y-m-d\TH:iP', self::getBuildTimestamp());
    }

    /**
     * 已发布文章数量
     * 
     * @return int
     */
    public static function getPostNum()
    {
        $db = Typecho_Db::get();
        return $db->fetchObject($db->select(array('COUNT(cid)' => 'num'))
                    ->from('table.contents')
                    ->where('table.contents.type = ?', 'post')
                    ->where('table.contents.status = ?', 'publish'))->num;
    }

    /**
     * 分类数量
     * 
     * @return int
     */
    public static function getCatNum()
    {
        $db = Typecho_Db::get();
        return $db->fetchObject($db->select(array('COUNT(mid)' => 'num'))
                    ->from('table.metas')
                    ->where('table.metas.type = ?', 'category'))->num;
    }

    /**
     * 标签数量
     * 
     * @return int
     */
    public static function getTagNum()
    {
        $db = Typecho_Db::get();
        return $db->fetchObject($db->select(array('COUNT(mid)' => 'num'))
                    ->from('table.metas')
                    ->where('table.metas.type = ?', 'tag'))->num;
    }

    /**
     * 存在 VOID-Plus 插件且满足要求
     */
    public static function hasVOIDPlusPlugin($req)
    {
        if(self::isPluginAvailable('VOIDPlus')) {
            $version_have = VOIDPlus_Plugin::$VERSION;
            if($version_have >= $req) return true;
        }

        return false;
    }

    /**
     * 可选的版权许可协议
     *
     * 键为设置项取值，值为协议名称与官方链接。
     * 新增协议只需在此处追加一条，后台下拉框会自动同步。
     *
     * @return array
     */
    public static function getLicenseOptions()
    {
        return array(
            'by' => array(
                'name' => '知识共享署名 4.0 国际',
                'url'  => 'https://creativecommons.org/licenses/by/4.0/'
            ),
            'by-nc' => array(
                'name' => '知识共享署名-非商业性使用 4.0 国际',
                'url'  => 'https://creativecommons.org/licenses/by-nc/4.0/'
            ),
            'by-sa' => array(
                'name' => '知识共享署名-相同方式共享 4.0 国际',
                'url'  => 'https://creativecommons.org/licenses/by-sa/4.0/'
            )
        );
    }

    /**
     * 给地址加上可选换行点
     *
     * 只在斜杠后插入 <wbr>，长地址换行时断在路径分隔处，
     * 不会从域名中间劈开；<wbr> 本身不产生任何字符，
     * 复制得到的仍是完整地址。
     *
     * @param string $url 原始地址
     * @return string 已转义并插入换行点的 HTML
     */
    public static function breakableUrl($url)
    {
        return str_replace('/', '/<wbr>', self::esc($url));
    }

    /**
     * 生成版权说明 HTML
     *
     * 默认句式为「本网站内容均采用 XXX许可协议 进行许可。」，供页脚居中显示；
     * 传 $notice = true 时改为「键 / 内容」两列，供文章底部使用，
     * 这样长链接只在内容列内折行，三行的内容列左边缘始终对齐。
     * 协议名称与链接取自 getLicenseOptions()。
     *
     * @param string $key 许可协议标识
     * @param bool   $notice 是否输出文章底部用的键值两列版
     * @return string 为空表示不显示版权说明
     */
    public static function getLicenseHtml($key, $notice = false)
    {
        $options = self::getLicenseOptions();
        if (!isset($options[$key])) {
            return '';
        }

        $info = $options[$key];
        // 协议名里的版本号（如 4.0）不允许被折行拆开
        $name = preg_replace('/(\d+(?:\.\d+)*)/u', '<span class="cc-ver">$1</span>', $info['name']);
        $link = '<a href="' . $info['url'] . '" target="_blank" rel="noopener noreferrer nofollow">'
            . '<svg class="cc-icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
            . '<circle cx="12" cy="12" r="10.2" fill="none" stroke="currentColor" stroke-width="1.7"></circle>'
            . '<text x="12" y="16.1" text-anchor="middle" font-family="Helvetica,Arial,sans-serif" font-size="10.5" font-weight="700" fill="currentColor">cc</text>'
            . '</svg>' . $name . '许可协议</a>';

        if ($notice) {
            return '<p><span class="copyright-key">内容许可</span>'
                . '<span class="copyright-val">' . $link . '</span></p>';
        }
        return '<p>本网站内容均采用 ' . $link . ' 进行许可。</p>';
    }

    /**
     * 规整备案号文本
     *
     * 去掉全部 Unicode 空白与零宽字符（半角空格、不换行空格、全角空格、
     * 窄空格、零宽空格、BOM 等），避免「粤 ICP 备 XXXXXXXX 号」这类带空格的写法。
     *
     * @param string $text 原始备案号
     * @return string
     */
    public static function formatBeian($text)
    {
        // \p{Z} 覆盖全部 Unicode 分隔符(Zs/Zl/Zp)，\s 覆盖 ASCII 控制空白，
        // 再补零宽空格与 BOM——从网页或 Word 复制来的备案号常含这些字符
        $text = (string) $text;
        $text = preg_replace('/[\s\p{Z}\x{200B}\x{200C}\x{200D}\x{FEFF}]+/u', '', $text);
        return $text === null ? '' : $text;
    }

    /**
     * 超高级设置
     *
     * @return array
     */
    public static function getVOIDPlusSettings()
    {
        $options = Helper::options();

        // 主题设置
        $themeSetting = array(
            'defaultBanner' => '',
            'enableMath' => false,
            'head' => '',
            'footer' => '',
            'serifincontent' => false,
            'pjax' => false,
            'pjaxreload' => '',
            'indexStyle' => 0,
            'lazyload' => false,
            'indexBannerTitle' => '',
            'indexBannerSubtitle' => '',
            'serviceworker' => '',
            'colorScheme' => 0, // 0: 自动，1: 日间，2: 夜间
            'reward' => '',
            'beian' => '0',
            'beianText' => '',
            'license' => 'by',
            'siteBuildTime' => '',
            'links' => '',
            'projects' => ''
        );

        $keys = array_keys($themeSetting);
        foreach ($keys as $key) {
            if(!empty($options->{$key})){
                $themeSetting[$key] = $options->{$key};
            }
        }

        // 许可协议允许留空(用户可能主动关闭),不能沿用上面的 !empty 判断
        if (isset($options->license)) {
            $themeSetting['license'] = $options->license;
        } elseif (isset($options->copyright)) {
            // 兼容 3.5.7 之前把版权说明存为 HTML 的旧设置:
            // 旧值非空按「知识共享署名 4.0 国际」处理,旧值为空视为用户已主动关闭
            $themeSetting['license'] = empty($options->copyright) ? '' : 'by';
        }

        // 一些类型变换
        $themeSetting['enableMath'] = boolval($themeSetting['enableMath']);
        $themeSetting['lazyload'] = boolval($themeSetting['lazyload']);
        $themeSetting['colorScheme'] = intval($themeSetting['colorScheme']);
        $themeSetting['pjax'] = boolval($themeSetting['pjax']);
        $themeSetting['serifincontent'] = boolval($themeSetting['serifincontent']);
        $themeSetting['indexStyle'] = intval($themeSetting['indexStyle']);

        // 高级设置
        $advanceSetting = array(
            'nav' => '',
            'name' => '',
            'brandFont' => array(
                'src' => '',
                'style' => 'normal',
                'weight' => 'normal'
            ),
            'desktopBannerHeight' => '',
            'mobileBannerHeight' => '',
            'twitterId' => '',
            'weiboId' => '',
            'headerMode' => 1,
            'defaultFontSize' => 3,
            'useFiraCodeFont' => false,
            'followSystemColorScheme' => false,
            'largePhotoSet' => true,
            'macStyleCodeBlock' => true,
            'lineNumbers' => true,
            'parseFigcaption' => true,
            'darkModeTime' => array (
                'start' => 22.0,
                'end' => 7.0
            ),
            'link' => array(),
            'commentFoldThreshold' => array(5, 1.5),
            'commentNotification' => '',
            'bluredLazyload' => false,
            'browserLevelLoadingLazy' => false,
            'CDNType' => array()
        );

        if(!empty($options->advance)){
            $settings = json_decode($options->advance, true);
            // 示例文件带注释，用户直接粘贴会导致解析失败，此时保留默认设置
            if(is_array($settings)){
                foreach ($settings as $key => $value) {
                    $advanceSetting[$key] = $value;
                }
            }
        }

        if(self::isMobile() && array_key_exists('headerModeMobile', $advanceSetting)){
            $advanceSetting['headerMode'] = $advanceSetting['headerModeMobile'];
        }

        $output = array_merge($themeSetting, $advanceSetting);
        $output['VOIDPlusPlugin'] = self::hasVOIDPlusPlugin($GLOBALS['VOIDPlusPluginREQ']);

        return $output;
    }
}