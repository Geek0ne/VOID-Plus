<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 文章修订历史
 *
 * Typecho 自带的 revision 行是「待发布的修改稿」，发布后即被删除，
 * 并非历史版本。要留住旧正文，只能在写库前（filter write）把旧值
 * 另存到本插件的快照表。
 */
class VOIDPlus_Revision
{
    /** 每篇文章最多保留的快照数 */
    const KEEP = 10;

    /** 累计修改次数统计表后缀 */
    const STATS_TABLE = 'voidplus_revision_stats';

    /** 单次请求内的计数缓存，同一篇文章不重复查库 */
    private static $countCache = array();

    /**
     * 创建快照表
     */
    public static function createTable()
    {
        $db = Typecho_Db::get();
        $prefix = $db->getPrefix();
        $table = $prefix . 'voidplus_revisions';
        if (count($db->fetchAll($db->query("SHOW TABLES LIKE '{$table}'")))) {
            return;
        }
        $db->query('CREATE TABLE IF NOT EXISTS `'.$table.'` (
            `rid` int unsigned auto_increment,
            `cid` int unsigned not null,
            `title` varchar(255) default null,
            `text` mediumtext,
            `hash` char(32) default null,
            `author` int unsigned default 0,
            `created` int unsigned default 0,
            primary key (`rid`),
            key `cid` (`cid`),
            key `created` (`created`)
        ) default charset=utf8');
    }

    /**
     * 写库前保存旧版本快照
     *
     * @param mixed $contents 即将写入的内容行
     * @param mixed $widget   编辑器实例
     */
    public static function snapshot($contents, $widget)
    {
        try {
            self::doSnapshot($contents, $widget);
        } catch (\Exception $e) {
            // 快照失败不能影响正常保存
            error_log('[VOIDPlus] revision snapshot failed: ' . $e->getMessage());
        }
    }

    /**
     * 写库前保存旧版本快照
     *
     * @param mixed $contents 即将写入的内容行
     * @param mixed $widget   编辑器实例
     */
    private static function doSnapshot($contents, $widget)
    {
        // Typecho 保存时传入的内容里没有 cid，编辑中的文章 id 只挂在编辑器实例上
        $cid = isset($contents['cid']) ? (int)$contents['cid'] : 0;
        if ($cid <= 0 && is_object($widget) && isset($widget->cid)) {
            $cid = (int)$widget->cid;
        }
        if ($cid <= 0 || !isset($contents['text'])) {
            return;
        }
        $newText = (string)$contents['text'];
        $newHash = md5($newText);

        $db = Typecho_Db::get();
        $row = $db->fetchRow($db->select('title', 'text', 'authorId')
            ->from('table.contents')->where('cid = ?', $cid)->limit(1));
        if (!$row || (string)$row['text'] === $newText) {
            return;
        }
        // 同一篇文章连续保存时避免重复快照
        $last = $db->fetchRow($db->select('hash')->from('table.voidplus_revisions')
            ->where('cid = ?', $cid)->order('rid', Typecho_Db::SORT_DESC)->limit(1));
        if ($last && $last['hash'] === $newHash) {
            return;
        }

        $db->query($db->insert('table.voidplus_revisions')->rows(array(
            'cid' => $cid,
            // 标题与正文配套，都记改动前的旧值
            'title' => (string)$row['title'],
            'text' => (string)$row['text'],
            'hash' => $newHash,
            'author' => (int)$row['authorId'],
            'created' => time()
        )));

        // 累计修改次数，快照条数会被裁掉，次数要单独记
        self::bumpCount($cid);

        // 只保留最近若干个版本，避免快照表无限膨胀。
        // 这里不用 offset：MySQL 不接受没有 LIMIT 的裸 OFFSET。
        $ids = $db->fetchAll($db->select('rid')->from('table.voidplus_revisions')
            ->where('cid = ?', $cid)->order('rid', Typecho_Db::SORT_DESC));
        if (count($ids) > self::KEEP) {
            $old = array();
            foreach (array_slice($ids, self::KEEP) as $item) {
                $old[] = (int)$item['rid'];
            }
            $db->query($db->delete('table.voidplus_revisions')
                ->where('rid IN (' . implode(',', $old) . ')'));
        }
    }

    /**
     * 取某篇文章的修订记录（按时间倒序）
     *
     * @param int $cid 文章 cid
     * @param int $limit 最多条数
     * @return array
     */
    public static function getRevisions($cid, $limit = 5)
    {
        $db = Typecho_Db::get();
        $rows = $db->fetchAll($db->select('rid', 'title', 'created', 'author')
            ->from('table.voidplus_revisions')
            ->where('cid = ?', (int)$cid)
            ->order('rid', Typecho_Db::SORT_DESC)
            ->limit(self::KEEP));
        $items = array();
        foreach ($rows as $row) {
            $items[] = array(
                'rid' => (int)$row['rid'],
                'title' => (string)$row['title'],
                'created' => (int)$row['created'],
                'author' => (int)$row['author']
            );
        }
        // total 用于「修改过 N 次」，取累计的真实次数；items 只回前 limit 条
        return array(
            'total' => self::getCount($cid),
            'items' => array_slice($items, 0, max(1, (int)$limit))
        );
    }

    /**
     * 创建累计修改次数统计表
     *
     * 快照表每篇文章只保留最近 KEEP 条，更早的版本会被裁掉，
     * 因此「修改过多少次」没法从快照条数里数出来，必须单独计数。
     */
    public static function createStatsTable()
    {
        $db = Typecho_Db::get();
        $prefix = $db->getPrefix();
        $table = $prefix . self::STATS_TABLE;
        $db->query('CREATE TABLE IF NOT EXISTS `' . $table . '` (
            `cid` int unsigned not null,
            `rev_count` int unsigned not null default 0,
            `updated` int unsigned not null default 0,
            primary key (`cid`)
        ) default charset=utf8');
        self::backfillStats();
    }

    /**
     * 用已有快照回填统计表
     *
     * 老站点升级过来时快照表里已经存着历史，回填一次，
     * 这些文章才不会在列表里显示成「更新 0 次」。
     */
    private static function backfillStats()
    {
        $db = Typecho_Db::get();
        $prefix = $db->getPrefix();
        $stats = $prefix . self::STATS_TABLE;
        $revisions = $prefix . 'voidplus_revisions';
        try {
            if (count($db->fetchAll("SHOW TABLES LIKE '" . $revisions . "'")) === 0) {
                return;
            }
            $db->query('INSERT IGNORE INTO `' . $stats . '` (`cid`, `rev_count`, `updated`)
                SELECT `cid`, COUNT(*), MAX(`created`) FROM `' . $revisions . '` GROUP BY `cid`');
        } catch (\Exception $e) {
            error_log('[VOIDPlus] revision stats backfill failed: ' . $e->getMessage());
        }
    }

    /**
     * 累计一次修改
     *
     * @param int $cid 文章 cid
     * @return void
     */
    public static function bumpCount($cid)
    {
        $cid = (int)$cid;
        if ($cid <= 0) {
            return;
        }
        $db = Typecho_Db::get();
        $prefix = $db->getPrefix();
        $table = $prefix . self::STATS_TABLE;
        $now = time();
        try {
            $db->query('INSERT INTO `' . $table . '` (`cid`, `rev_count`, `updated`)
                VALUES (' . $cid . ', 1, ' . $now . ')
                ON DUPLICATE KEY UPDATE `rev_count` = `rev_count` + 1, `updated` = ' . $now);
        } catch (\Exception $e) {
            error_log('[VOIDPlus] revision stats bump failed: ' . $e->getMessage());
        }
        // 次数变了就丢掉缓存，同一请求里再读才不会拿到旧值
        unset(self::$countCache[$cid]);
    }

    /**
     * 批量取文章的累计修改次数
     *
     * @param array $cids 文章 cid 列表
     * @return array cid => 修改次数
     */
    public static function getCounts(array $cids)
    {
        $ids = array();
        foreach ($cids as $cid) {
            $cid = (int)$cid;
            if ($cid > 0) {
                $ids[$cid] = $cid;
            }
        }
        if (empty($ids)) {
            return array();
        }

        $db = Typecho_Db::get();
        $prefix = $db->getPrefix();
        $stats = $prefix . self::STATS_TABLE;
        $revisions = $prefix . 'voidplus_revisions';
        $in = implode(',', $ids);

        // 统计表记的是累计次数，快照表记的是留下的历史版本，
        // 两者取较大值：统计表还没补齐的老站点也能给出正确的下限。
        $sql = 'SELECT `cid`, MAX(`c`) AS `total` FROM ('
            . 'SELECT `cid`, `rev_count` AS `c` FROM `' . $stats . '` WHERE `cid` IN (' . $in . ')'
            . ' UNION ALL '
            . 'SELECT `cid`, COUNT(*) AS `c` FROM `' . $revisions . '` WHERE `cid` IN (' . $in . ') GROUP BY `cid`'
            . ') AS `t` GROUP BY `cid`';
        try {
            $rows = $db->fetchAll($sql);
        } catch (\Exception $e) {
            // 统计表还没建（老站点升级后没重新启用插件）：先建表再查一次
            try {
                self::createStatsTable();
                $rows = $db->fetchAll($sql);
            } catch (\Exception $e2) {
                error_log('[VOIDPlus] revision stats query failed: ' . $e2->getMessage());
                return array();
            }
        }

        $counts = array();
        foreach ($rows as $row) {
            $counts[(int)$row['cid']] = (int)$row['total'];
        }
        foreach ($ids as $cid => $unused) {
            if (!isset($counts[$cid])) {
                $counts[$cid] = 0;
            }
            self::$countCache[$cid] = $counts[$cid];
        }
        return $counts;
    }

    /**
     * 取单篇文章的累计修改次数
     *
     * @param int $cid 文章 cid
     * @return int
     */
    public static function getCount($cid)
    {
        $cid = (int)$cid;
        if ($cid <= 0) {
            return 0;
        }
        if (isset(self::$countCache[$cid])) {
            return self::$countCache[$cid];
        }
        $counts = self::getCounts(array($cid));
        $count = isset($counts[$cid]) ? $counts[$cid] : 0;
        self::$countCache[$cid] = $count;
        return $count;
    }
}
