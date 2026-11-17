<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

require_once __DIR__ . '/ParseAgent.php';

/**
 * 访问明细与统计
 *
 * 浏览量累加值（contents.viewsNum）只有一个总数，没有时间序列，
 * 也无法区分 PV 与 UV。这里另建明细表补齐这块数据。
 */
class VOIDPlus_Stats
{
    /**
     * 创建访问明细表
     */
    public static function createTable()
    {
        $db = Typecho_Db::get();
        $prefix = $db->getPrefix();
        $table = $prefix . 'voidplus_visits';
        if (count($db->fetchAll($db->query("SHOW TABLES LIKE '{$table}'")))) {
            return;
        }
        $db->query('CREATE TABLE IF NOT EXISTS `'.$table.'` (
            `vid` int unsigned auto_increment,
            `cid` int unsigned not null default 0,
            `ip` char(32) default null,
            `ua` varchar(255) default null,
            `os` varchar(32) default null,
            `browser` varchar(32) default null,
            `day` char(10) default null,
            `created` int unsigned default 0,
            primary key (`vid`),
            key `cid` (`cid`),
            key `day` (`day`),
            key `created` (`created`)
        ) default charset=utf8');
    }

    /**
     * 记录一次访问
     *
     * @param int $cid 文章 cid
     */
    public static function record($cid)
    {
        try {
            self::doRecord($cid);
        } catch (\Exception $e) {
            // 记录失败不能影响前台页面
            error_log('[VOIDPlus] visit record failed: ' . $e->getMessage());
        }
    }

    /**
     * 写入一条访问记录
     *
     * @param int $cid 文章 cid
     */
    private static function doRecord($cid)
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '';
        if (!$ip) {
            return;
        }
        $agent = isset($_SERVER['HTTP_USER_AGENT']) ? substr($_SERVER['HTTP_USER_AGENT'], 0, 255) : '';
        $db = Typecho_Db::get();
        $db->query($db->insert('table.voidplus_visits')->rows(array(
            'cid' => (int)$cid,
            // 只存 IP 哈希，用于去重统计，不保留原始 IP
            'ip' => substr(sha1($ip), 0, 16),
            'ua' => $agent,
            'os' => ParseAgent::getOs($agent),
            'browser' => ParseAgent::getBrowserName($agent),
            'day' => date('Y-m-d'),
            'created' => time()
        )));

        // 低概率顺手清理过期记录，让「保留天数」设置真正生效，
        // 也避免访问明细表无限膨胀（每次请求都清理代价太高）
        if (mt_rand(1, 50) === 1) {
            self::cleanExpired();
        }
    }

    /**
     * 清理过期访问记录
     *
     * @return int 清理条数
     */
    public static function cleanExpired()
    {
        $keep = 90;
        $config = Helper::options()->plugin('VOIDPlus');
        if ($config && !empty($config->keepDays)) {
            $keep = (int)$config->keepDays;
        }
        if ($keep <= 0) {
            $keep = 90;
        }

        $db = Typecho_Db::get();
        return $db->query($db->delete('table.voidplus_visits')
            ->where('created < ?', time() - $keep * 86400));
    }

    /**
     * 每日访问量
     *
     * @param int $days 天数
     * @return array
     */
    public static function daily($days = 30)
    {
        $db = Typecho_Db::get();
        $rows = $db->fetchAll($db->select('day', 'COUNT(*) AS pv', 'COUNT(DISTINCT ip) AS uv')
            ->from('table.voidplus_visits')
            ->where('created >= ?', time() - $days * 86400)
            ->group('day')
            ->order('day', Typecho_Db::SORT_DESC));
        return $rows;
    }

    /**
     * 最热门的文章
     *
     * @param int $limit 条数
     * @return array
     */
    public static function topPosts($limit = 10)
    {
        $db = Typecho_Db::get();
        $rows = $db->fetchAll($db->select('cid', 'COUNT(*) AS pv')
            ->from('table.voidplus_visits')
            ->where('cid > 0')
            ->group('cid')
            ->order('pv', Typecho_Db::SORT_DESC)
            ->limit((int)$limit));
        $result = array();
        foreach ($rows as $row) {
            $post = $db->fetchRow($db->select('title', 'slug', 'type')
                ->from('table.contents')->where('cid = ?', (int)$row['cid'])->limit(1));
            $result[] = array(
                'cid' => (int)$row['cid'],
                'pv' => (int)$row['pv'],
                'title' => $post ? $post['title'] : ('文章 #' . (int)$row['cid'])
            );
        }
        return $result;
    }

    /**
     * 设备与系统分布
     *
     * @param int $days 天数
     * @return array
     */
    public static function agents($days = 30)
    {
        $db = Typecho_Db::get();
        $os = $db->fetchAll($db->select('os', 'COUNT(*) AS n')
            ->from('table.voidplus_visits')
            ->where('created >= ?', time() - $days * 86400)
            ->group('os')
            ->order('n', Typecho_Db::SORT_DESC));
        $browser = $db->fetchAll($db->select('browser', 'COUNT(*) AS n')
            ->from('table.voidplus_visits')
            ->where('created >= ?', time() - $days * 86400)
            ->group('browser')
            ->order('n', Typecho_Db::SORT_DESC));
        return array('os' => $os, 'browser' => $browser);
    }

    /**
     * 汇总
     *
     * @param int $days 天数
     * @return array
     */
    public static function summary($days = 30)
    {
        $db = Typecho_Db::get();
        $row = $db->fetchRow($db->select('COUNT(*) AS pv', 'COUNT(DISTINCT ip) AS uv')
            ->from('table.voidplus_visits')
            ->where('created >= ?', time() - $days * 86400));
        $total = $db->fetchRow($db->select('COUNT(*) AS pv')->from('table.voidplus_visits'));
        return array(
            'pv' => $row ? (int)$row['pv'] : 0,
            'uv' => $row ? (int)$row['uv'] : 0,
            'all' => $total ? (int)$total['pv'] : 0
        );
    }
}
