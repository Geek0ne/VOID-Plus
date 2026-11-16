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
        // total 用于「修改过 N 次」，items 只回前 limit 条
        return array(
            'total' => count($items),
            'items' => array_slice($items, 0, max(1, (int)$limit))
        );
    }
}
