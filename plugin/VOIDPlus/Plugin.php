<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
/**
 * VOID-Plus 主题配套插件
 * 
 * @package VOID-Plus
 * @author 熊猫小A
 * @version 1.2
 * @link https://blog.imalan.cn
 */

require_once('libs/WordCount.php');
require_once('libs/IP.php');
require_once('libs/ParseImg.php');
require_once('libs/Revision.php');
require_once('libs/Stats.php');
require_once('libs/Subscribe.php');

class VOIDPlus_Plugin implements Typecho_Plugin_Interface
{
    public static $VERSION = 1.3;

    private static function hasColumn($table, $field) {
        $db = Typecho_Db::get();
        $sql = "SHOW COLUMNS FROM `".$table."` LIKE '%".$field."%'";
        return count($db->fetchAll($sql)) != 0;
    }

    private static function hasTable($table) {
        $db = Typecho_Db::get();
        $sql = "SHOW TABLES LIKE '%".$table."%'";
        return count($db->fetchAll($sql)) != 0;
    }

    private static function queryAndCatch($sql) {
        $db = Typecho_Db::get();
        try {
            $db->query($sql);
        } catch (Typecho_Db_Query_Exception $th) {
            throw new Typecho_Plugin_Exception($th->getMessage());
        }
    }

    /**
     * 激活插件方法,如果激活失败,直接抛出异常
     * 
     * @access public
     * @return void
     * @throws Typecho_Plugin_Exception
     */
    public static function activate()
    {
        // 检查数据库类型
        $db = Typecho_Db::get();
        $prefix = $db->getPrefix();
        $adapterName =  strtolower($db->getAdapterName());
        if (strpos($adapterName, 'mysql') < 0) {
            throw new Typecho_Plugin_Exception('启用失败，本插件暂时只支持 MySQL 数据库，您的数据库是：'.$adapterName);
        }

        // 检查是否存在对应扩展
        if (!extension_loaded('openssl')) {
            throw new Typecho_Plugin_Exception('启用失败，PHP 需启用 OpenSSL 扩展。');
        }

        /** 图片附件尺寸解析，注册 hook */
        Typecho_Plugin::factory('Widget_Upload')->upload = array('VOIDPlus_Plugin', 'upload');
        
        /** 字数统计 */
        // contents 表中若无 wordCount 字段则添加
        if (!self::hasColumn($prefix.'contents', 'wordCount')) {
            self::queryAndCatch('ALTER TABLE `'. $prefix .'contents` ADD COLUMN `wordCount` INT(10) DEFAULT 0;');
        }
        // 更新一次字数统计
        VOIDPlus_WordCount::updateAllWordCount();
        // 注册 hook
        Typecho_Plugin::factory('Widget_Contents_Post_Edit')->finishPublish = array('VOIDPlus_Plugin', 'updateContent');
        Typecho_Plugin::factory('Widget_Contents_Page_Edit')->finishPublish = array('VOIDPlus_Plugin', 'updateContent');
        // 加入查询
        Typecho_Plugin::factory('Widget_Archive')->___wordCount = array('VOIDPlus_Plugin', 'wordCount');

        /** 文章点赞 */
        // 创建字段
        if (!self::hasColumn($prefix.'contents', 'likes')) {
            self::queryAndCatch('ALTER TABLE `'. $prefix .'contents` ADD COLUMN `likes` INT(10) DEFAULT 0;');
        }
        // 加入查询
        Typecho_Plugin::factory('Widget_Archive')->___likes = array('VOIDPlus_Plugin', 'likes');
        
        /** 评论赞踩 */
        // 创建字段
        if (!self::hasColumn($prefix.'comments', 'likes')) {
            self::queryAndCatch('ALTER TABLE `'. $prefix .'comments` ADD COLUMN `likes` INT(10) DEFAULT 0;');
        }
        if (!self::hasColumn($prefix.'comments', 'dislikes')) {
            self::queryAndCatch('ALTER TABLE `'. $prefix .'comments` ADD COLUMN `dislikes` INT(10) DEFAULT 0;');
        }

        /** 浏览量统计 */
        // 创建字段
        if (!self::hasColumn($prefix.'contents', 'viewsNum')) {
            self::queryAndCatch('ALTER TABLE `'. $prefix .'contents` ADD COLUMN `viewsNum` INT(10) DEFAULT 0;');
        }
        //增加浏览数
        Typecho_Plugin::factory('Widget_Archive')->beforeRender = array('VOIDPlus_Plugin', 'updateViewCount');
        // 加入查询
        Typecho_Plugin::factory('Widget_Archive')->___viewsNum = array('VOIDPlus_Plugin', 'viewsNum');

        /** 点赞与投票数据库 */
        // 创建表，保存点赞与投票相关信息
        $table_name = $prefix . 'votes';
        if (!self::hasTable($table_name)) {
            $sql = 'create table IF NOT EXISTS `'.$table_name.'` (
                `vid` int unsigned auto_increment,
                `id` int unsigned not null,
                `table` char(32) not null,
                `type` char(32) not null,
                `agent` text,
                `ip` varchar(128),
                `created` int unsigned default 0,
                primary key (`vid`)
            ) default charset=utf8;
            CREATE INDEX index_ip ON '.$table_name.'(`ip`);
            CREATE INDEX index_id ON '.$table_name.'(`id`);
            CREATE INDEX index_table ON '.$table_name.'(`table`)';

            $sqls = explode(';', $sql);
            foreach ($sqls as $sql) {
                self::queryAndCatch($sql);
            }
        } else {
            if (!self::hasColumn($prefix.'votes', 'created')) {
                self::queryAndCatch('ALTER TABLE `'. $prefix .'votes` ADD COLUMN `created` INT(10) DEFAULT 0;');
            }
        }

        /** 文章修订历史 */
        VOIDPlus_Revision::createTable();
        // 累计修改次数统计表，与快照表配套
        VOIDPlus_Revision::createStatsTable();
        // 快照必须在写库前抓旧正文，filter 回调要原样返回内容
        Typecho_Plugin::factory('Widget_Contents_Post_Edit')->write = array('VOIDPlus_Plugin', 'snapshotRevision');
        Typecho_Plugin::factory('Widget_Contents_Page_Edit')->write = array('VOIDPlus_Plugin', 'snapshotRevision');

        /** 访问明细与统计 */
        VOIDPlus_Stats::createTable();

        /** 邮件订阅 */
        VOIDPlus_Subscribe::createTable();

        // 添加一个面板，展示互动信息，例如评论赞踩、文章点赞
        Helper::addPanel(3, 'VOIDPlus/pages/showActivity.php', '互动', '查看访客互动', 'administrator');
        // 访问统计面板（与互动面板同挂在「管理」分组，之前挂在「设置」分组下不易找到）
        Helper::addPanel(3, 'VOIDPlus/pages/showStats.php', '访问统计', '查看访问量、热门文章与设备分布', 'administrator');

        // 添加投票路由，文章与评论
        Helper::addAction('void', 'VOIDPlus_Action');

        // 评论列表显示来源
        Typecho_Plugin::factory('Widget_Comments_Admin')->callIp = array('VOIDPlus_Plugin', 'commentLocation');
    }

    /**
     * 禁用插件方法,如果禁用失败,直接抛出异常
     * 
     * @static
     * @access public
     * @return void
     * @throws Typecho_Plugin_Exception
     */
    public static function deactivate()
	{
        Helper::removeAction('void');
        Helper::removeAction('voidplus_vote');
        Helper::removePanel(3, 'VOIDPlus/pages/showActivity.php');
        // 访问统计面板曾在「设置」分组下挂载，两个位置都移除以免留下孤儿菜单项
        Helper::removePanel(3, 'VOIDPlus/pages/showStats.php');
        Helper::removePanel(4, 'VOIDPlus/pages/showStats.php');
    }
    
    /**
     * 获取插件配置面板
     * 
     * @access public
     * @param Typecho_Widget_Helper_Form $form 配置面板
     * @return void
     */
    public static function config(Typecho_Widget_Helper_Form $form)
    {
        // 可设置每次获取图片基础信息数量上限
        $parseImgLimit = new Typecho_Widget_Helper_Form_Element_Text('parseImgLimit', NULL, '10', _t('单次图片处理数量上限'), 
            _t('这里是每次获取图片基础信息的数量上限。不建议设置过大的数值，太大可能导致处理超时。'));
        $form->addInput($parseImgLimit);

        // 是否记录访问明细（用于访问统计）
        $recordVisit = new Typecho_Widget_Helper_Form_Element_Radio('recordVisit',
            array('0' => '关闭', '1' => '开启'), '1',
            _t('记录访问明细'),
            _t('开启后每次访问文章都会写入一条访问记录，用于统计面板。IP 只保存哈希，不保留原始地址。'));
        $form->addInput($recordVisit);

        // 访问明细保留天数
        $keepDays = new Typecho_Widget_Helper_Form_Element_Text('keepDays', null, '90',
            _t('访问明细保留天数'),
            _t('超过这个天数的访问记录会被自动清理，默认 90 天。'));
        $form->addInput($keepDays);

        // 邮件订阅
        $subscribeEnable = new Typecho_Widget_Helper_Form_Element_Radio('subscribeEnable',
            array('0' => '关闭', '1' => '开启'), '0',
            _t('邮件订阅'),
            _t('开启后文章页会显示订阅框，新文章发布时给订阅者发送更新通知。需要先配置下面的 SMTP 信息。'));
        $form->addInput($subscribeEnable);

        $smtpHost = new Typecho_Widget_Helper_Form_Element_Text('smtpHost', null, '',
            _t('SMTP 服务器'), _t('如 smtp.qq.com、smtp.163.com。'));
        $form->addInput($smtpHost);

        $smtpPort = new Typecho_Widget_Helper_Form_Element_Text('smtpPort', null, '465',
            _t('SMTP 端口'), _t('SSL 通常为 465，STARTTLS 通常为 587。'));
        $form->addInput($smtpPort);

        $smtpUser = new Typecho_Widget_Helper_Form_Element_Text('smtpUser', null, '',
            _t('SMTP 账号'), _t('用于登录 SMTP 的账号，通常是完整邮箱地址。'));
        $form->addInput($smtpUser);

        $smtpPass = new Typecho_Widget_Helper_Form_Element_Text('smtpPass', null, '',
            _t('SMTP 授权码'), _t('不是登录密码，而是邮箱服务商生成的授权码。'));
        $form->addInput($smtpPass);

        $smtpFrom = new Typecho_Widget_Helper_Form_Element_Text('smtpFrom', null, '',
            _t('发件人地址'), _t('新文章通知的落款地址，需与 SMTP 账号一致。'));
        $form->addInput($smtpFrom);

        // 图片 WebP 副本
        $webpConvert = new Typecho_Widget_Helper_Form_Element_Radio('webpConvert',
            array('0' => '关闭', '1' => '开启'), '1',
            _t('生成 WebP 副本'),
            _t('上传图片时生成同名 .webp 副本，前台用 picture 标签自动选择更小的格式。服务器缺少 GD 的 WebP 支持或 Imagick 时会自动跳过。'));
        $form->addInput($webpConvert);
    }
    
    /**
     * 个人用户的配置面板
     * 
     * @access public
     * @param Typecho_Widget_Helper_Form $form
     * @return void
     */
    public static function personalConfig(Typecho_Widget_Helper_Form $form){}

    /**
     * 返回文章字数
     */
    public static function viewsNum($archive)
    {
        $db = Typecho_Db::get();
        $row = $db->fetchRow($db->select('viewsNum')
            ->from('table.contents')
            ->where('cid = ?', $archive->cid));
        return $row['viewsNum'];
    }

    /**
     * 返回文章点赞数
     */
    public static function likes($archive)
    {
        $db = Typecho_Db::get();
        $row = $db->fetchRow($db->select('likes')
            ->from('table.contents')
            ->where('cid = ?', $archive->cid));
        return $row['likes'];
    }

    /**
     * 返回文章字数
     */
    public static function wordCount($archive)
    {
        $db = Typecho_Db::get();
        $row = $db->fetchRow($db->select('wordCount')
            ->from('table.contents')
            ->where('cid = ?', $archive->cid));
        return $row['wordCount'];
    }

    /**
     * 更新文章字数统计
     * 
     * @access public
     * @param  mixed $archive
     * @return void
     */
    public static function updateContent($contents, $widget)
    {
        try {
            VOIDPlus_WordCount::wordCountByCid($widget->cid);
            VOIDPlus_ParseImgInfo::parse($widget->cid);
        } catch (Exception $e) {
            // 统计与图片解析失败不能影响正常发布
            error_log('[VOIDPlus] updateContent failed: ' . $e->getMessage());
        }

        // 新文章发布时，给订阅者入队一封更新通知（不直接发信，避免拖慢发布）
        if (isset($widget->type) && $widget->type == 'post') {
            $options = Helper::options();
            // 邮件里的链接用绝对地址，站内相对地址在邮件客户端里打不开
            $link = Typecho_Router::url('post', array(
                'cid' => (int)$widget->cid,
                'slug' => isset($widget->slug) ? $widget->slug : '',
                'type' => 'post'
            ), $options->siteUrl);
            VOIDPlus_Subscribe::notifyNewPost((string)$widget->title, $link);
        }
    }

    /**
     * 相关阅读：按分类与标签的共同度取相关文章
     *
     * 只取已发布的文章，命中标签或分类越多越靠前。
     *
     * @param int $cid 当前文章 cid
     * @param int $limit 返回条数
     * @return array
     */
    public static function relatedPosts($cid, $limit = 3)
    {
        try {
            return self::queryRelatedPosts($cid, $limit);
        } catch (\Exception $e) {
            // 查询失败不能拖垮文章页
            error_log('[VOIDPlus] relatedPosts failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * 相关阅读查询
     *
     * @param int $cid 当前文章 cid
     * @param int $limit 返回条数
     * @return array
     */
    private static function queryRelatedPosts($cid, $limit = 4)
    {
        $db = Typecho_Db::get();
        $cid = (int)$cid;
        $limit = max(1, min(10, (int)$limit));

        $rows = $db->fetchAll($db->select('mid')->from('table.relationships')
            ->where('cid = ?', $cid));
        if (!count($rows)) {
            return array();
        }
        $mids = array();
        foreach ($rows as $row) {
            $mids[] = (int)$row['mid'];
        }
        $mids = array_unique($mids);
        if (!count($mids)) {
            return array();
        }

        $related = $db->fetchAll($db->select('cid', 'COUNT(*) AS score')
            ->from('table.relationships')
            ->where('cid <> ?', $cid)
            ->where('mid IN (' . implode(',', $mids) . ')')
            ->group('cid')
            ->order('score', Typecho_Db::SORT_DESC)
            ->limit($limit));
        if (!count($related)) {
            return array();
        }

        $options = Helper::options();
        $result = array();
        foreach ($related as $item) {
            // 必须取 cid，否则永久链接里的 {cid} 占位符不会被替换
            $row = $db->fetchRow($db->select('cid', 'title', 'slug', 'type', 'created', 'text')
                ->from('table.contents')
                ->where('cid = ?', (int)$item['cid'])
                ->where('status = ?', 'publish')
                ->where('type = ?', 'post')
                ->limit(1));
            if (!$row) {
                continue;
            }
            // 正文存的是 Markdown 源码，须先转成 HTML 再剥标签，
            // 否则摘要里会残留 ##、**、[]() 等 Markdown 语法
            $raw = (string)$row['text'];
            if (0 === strpos($raw, '<!--markdown-->')) {
                $html = Markdown::convert(substr($raw, 15));
            } else {
                $html = $raw;
            }
            // 块级标签闭合处补一个空格，否则标题与正文会粘连成一团
            $html = preg_replace('#</(?:p|h[1-6]|li|ul|ol|blockquote|pre|div|tr|td)>#i', ' ', $html);
            $text = trim(preg_replace('/\s+/u', ' ', Typecho_Common::stripTags($html)));
            $result[] = array(
                'title' => $row['title'],
                'permalink' => Typecho_Router::url('post', $row, $options->index),
                'created' => (int)$row['created'],
                'excerpt' => Typecho_Common::subStr($text, 0, 80, '...')
            );
        }
        return $result;
    }

    /**
     * 更新文章浏览量
     * 
     * @param Widget_Archive   $archive
     * @return void
     */
    /**
     * 文章修订记录
     *
     * 供主题在文末调用。插件类由自动加载器负责载入，
     * 主题不必关心插件内部的文件结构。
     *
     * @param int $cid 文章 cid
     * @param int $limit 最多返回多少条明细
     * @return array total 为修改总次数，items 为明细
     */
    public static function getRevisions($cid, $limit = 5)
    {
        if (!class_exists('VOIDPlus_Revision')) {
            return array('total' => 0, 'items' => array());
        }
        return VOIDPlus_Revision::getRevisions($cid, $limit);
    }

    /**
     * 取某篇文章的累计修改次数
     *
     * 供主题在列表里显示「已更新 N 次」徽标。
     *
     * @param int $cid 文章 cid
     * @return int
     */
    public static function getRevisionCount($cid)
    {
        if (!class_exists('VOIDPlus_Revision')) {
            return 0;
        }
        return VOIDPlus_Revision::getCount($cid);
    }

    /**
     * 批量取文章的累计修改次数
     *
     * @param array $cids 文章 cid 列表
     * @return array cid => 修改次数
     */
    public static function getRevisionCounts(array $cids)
    {
        if (!class_exists('VOIDPlus_Revision')) {
            return array();
        }
        return VOIDPlus_Revision::getCounts($cids);
    }

    /**
     * 前台订阅框
     *
     * @return string HTML，空串表示不显示
     */
    public static function renderSubscribeBox()
    {
        if (!class_exists('VOIDPlus_Subscribe')) {
            return '';
        }
        return VOIDPlus_Subscribe::renderBox();
    }

    /**
     * 写库前保存旧版本快照
     *
     * @param mixed $contents 即将写入的内容
     * @param mixed $widget   编辑器实例
     * @return mixed 原样返回，避免影响正常保存
     */
    public static function snapshotRevision($contents, $widget)
    {
        VOIDPlus_Revision::snapshot($contents, $widget);
        return $contents;
    }

    /**
     * 清理过期访问记录
     *
     * @return int 清理条数
     */
    public static function cleanVisits()
    {
        return VOIDPlus_Stats::cleanExpired();
    }

    public static function updateViewCount($archive) {
        if($archive->is('single')){
            $cid = $archive->cid;
            $views = Typecho_Cookie::get('__voidplus_post_views');
            if(empty($views)){
                $views = array();
            } else {
                $views = explode(',', $views);
            }
            if(!in_array($cid,$views)){
                $db = Typecho_Db::get();
                $row = $db->fetchRow($db->select('viewsNum')
                    ->from('table.contents')
                    ->where('cid = ?', $cid));
                $db->query($db->update('table.contents')
                    ->rows(array('viewsNum' => (int)$row['viewsNum']+1))
                    ->where('cid = ?', $cid));
                array_push($views, $cid);
                $views = implode(',', $views);
                Typecho_Cookie::set('__voidplus_post_views', $views); //记录查看cookie
            }

            // 访问明细（统计用），与浏览量累加相互独立
            $recordVisit = Helper::options()->plugin('VOIDPlus')->recordVisit;
            if ($recordVisit === null || $recordVisit == '1') {
                VOIDPlus_Stats::record($cid);
            }
        }
    }

    /**
     * 在附件链接尾部添加后缀
     * 
     * @access public
     * @param  Widget_Upload $uploadObj 上传对象
     * @return void
     */
    public static function upload($uploadObj)
    {
        // 若是图片，则增加后缀
        if ($uploadObj->attachment->isImage) {
            $meta = getimagesize(__TYPECHO_ROOT_DIR__.$uploadObj->attachment->path);
            if ($meta != false) {
                $uploadObj->attachment->url = 
                    $uploadObj->attachment->url.'#vwid='.$meta[0].'&vhei='.$meta[1];
                // 生成 WebP 副本，浏览器可自动选用更小的格式
                self::makeWebP(__TYPECHO_ROOT_DIR__.$uploadObj->attachment->path);
            }
        }
    }

    /**
     * 为上传的图片生成 WebP 副本
     *
     * 服务器没有 GD 的 WebP 支持或 Imagick 时直接跳过，不影响上传。
     *
     * @param string $path 图片绝对路径
     * @return bool
     */
    private static function makeWebP($path)
    {
        $config = Helper::options()->plugin('VOIDPlus');
        if ($config && $config->webpConvert == '0') {
            return false;
        }
        $target = preg_replace('/\.(jpe?g|png)$/i', '.webp', $path);
        if ($target === $path || file_exists($target)) {
            return false;
        }
        if (function_exists('imagewebp') && function_exists('imagecreatefromstring')) {
            $image = @imagecreatefromstring(@file_get_contents($path));
            if (!$image) {
                return false;
            }
            $ok = @imagewebp($image, $target, 82);
            @imagedestroy($image);
            return (bool)$ok;
        }
        if (class_exists('Imagick')) {
            try {
                $image = new Imagick($path);
                $image->setImageFormat('webp');
                $image->setImageCompressionQuality(82);
                $image->stripImage();
                $image->writeImage($target);
                return true;
            } catch (Exception $e) {
                return false;
            }
        }
        return false;
    }

    /**
     * 插件实现方法
     * 
     * @access public
     * @param Typecho_Widget $comments 评论
     * @return void
     */
    public static function commentLocation($comments)
    {
        $location = IPLocation_IP::locate($comments->ip);
        echo $comments->ip . '<br>' . $location;
    }
}