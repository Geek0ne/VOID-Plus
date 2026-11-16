<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

require_once __DIR__ . '/Mailer.php';

/**
 * 邮件订阅
 *
 * 订阅者与待发邮件都存在插件自己的表里，发布新文章时只入队不直接发信，
 * 避免同步发信拖慢甚至拖垮发布请求。后台面板里手动触发发送。
 */
class VOIDPlus_Subscribe
{
    /**
     * 创建订阅表与邮件队列表
     */
    public static function createTable()
    {
        $db = Typecho_Db::get();
        $prefix = $db->getPrefix();

        $subscribers = $prefix . 'voidplus_subscribers';
        if (!count($db->fetchAll($db->query("SHOW TABLES LIKE '{$subscribers}'")))) {
            $db->query('CREATE TABLE IF NOT EXISTS `'.$subscribers.'` (
                `id` int unsigned auto_increment,
                `email` varchar(190) not null,
                `token` char(32) default null,
                `active` tinyint(1) default 1,
                `created` int unsigned default 0,
                primary key (`id`),
                unique key `email` (`email`),
                key `created` (`created`)
            ) default charset=utf8');
        }

        $mails = $prefix . 'voidplus_mails';
        if (!count($db->fetchAll($db->query("SHOW TABLES LIKE '{$mails}'")))) {
            $db->query('CREATE TABLE IF NOT EXISTS `'.$mails.'` (
                `id` int unsigned auto_increment,
                `to` varchar(190) not null,
                `subject` varchar(255) default null,
                `body` mediumtext,
                `status` tinyint(1) default 0,
                `error` varchar(255) default null,
                `created` int unsigned default 0,
                `sent` int unsigned default 0,
                primary key (`id`),
                key `status` (`status`),
                key `created` (`created`)
            ) default charset=utf8');
        }
    }

    /**
     * 是否启用订阅功能
     */
    public static function enabled()
    {
        $config = Helper::options()->plugin('VOIDPlus');
        return $config && $config->subscribeEnable == '1' && trim((string)$config->smtpHost) !== '';
    }

    /**
     * 生成插件动作地址
     *
     * Options::index() 是输出型的，直接拼接会把地址打印到页面上，
     * 这里改用 Common::url() 自己拼。
     *
     * 另外 Typecho 1.3 的 Request::is() 不认空值的查询键，
     * 动作名后面必须带值（如 ?subscribe=1），否则不会触发。
     *
     * 另外 Typecho 1.3 的 Request::is() 不认空值的查询键，
     * 动作名后面必须带值（如 ?subscribe=1），否则不会触发。
     *
     * 另外 Typecho 1.3 的 Request::is() 不认空值的查询键，
     * 动作名后面必须带值（如 ?subscribe=1），否则不会触发。
     *
     * @param string $query    查询串
     * @param bool   $absolute 是否返回绝对地址
     * @return string
     */
    public static function actionUrl($query = '', $absolute = false)
    {
        $options = Helper::options();
        $url = Typecho_Common::url('/action/void', $absolute ? $options->siteUrl : $options->index);
        if ($query !== '') {
            $url .= '?' . $query;
        }
        return $url;
    }

    /**
     * 订阅
     *
     * @param string $email 邮箱
     * @return true|string
     */
    public static function subscribe($email)
    {
        $email = trim((string)$email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return '邮箱格式不正确';
        }
        $db = Typecho_Db::get();
        $exists = $db->fetchRow($db->select('id')->from('table.voidplus_subscribers')
            ->where('email = ?', $email)->limit(1));
        if ($exists) {
            $db->query($db->update('table.voidplus_subscribers')
                ->rows(array('active' => 1))->where('id = ?', (int)$exists['id']));
            return '这个邮箱已经订阅过了，已为你恢复订阅。';
        }
        $token = md5($email . uniqid('', true));
        $db->query($db->insert('table.voidplus_subscribers')->rows(array(
            'email' => $email,
            'token' => $token,
            'active' => 1,
            'created' => time()
        )));
        // 订阅确认信也走队列
        self::push($email, '订阅确认', self::confirmBody($email, $token));
        return '订阅成功，确认邮件已发出，请查收。';
    }

    /**
     * 退订
     *
     * @param string $token 退订令牌
     * @return bool
     */
    public static function unsubscribe($token)
    {
        if (!preg_match('/^[a-f0-9]{32}$/', (string)$token)) {
            return false;
        }
        $db = Typecho_Db::get();
        $row = $db->fetchRow($db->select('id')->from('table.voidplus_subscribers')
            ->where('token = ?', $token)->limit(1));
        if (!$row) {
            return false;
        }
        $db->query($db->update('table.voidplus_subscribers')
            ->rows(array('active' => 0))->where('id = ?', (int)$row['id']));
        return true;
    }

    /**
     * 加入发送队列
     */
    public static function push($email, $subject, $body)
    {
        $db = Typecho_Db::get();
        $db->query($db->insert('table.voidplus_mails')->rows(array(
            'to' => $email,
            'subject' => $subject,
            'body' => $body,
            'status' => 0,
            'created' => time()
        )));
    }

    /**
     * 新文章发布时，给所有订阅者入队一封更新通知
     *
     * @param string $title 文章标题
     * @param string $link  文章链接
     */
    public static function notifyNewPost($title, $link)
    {
        try {
            self::doNotifyNewPost($title, $link);
        } catch (\Exception $e) {
            // 入队失败不能影响文章发布
            error_log('[VOIDPlus] notifyNewPost failed: ' . $e->getMessage());
        }
    }

    /**
     * 给所有订阅者入队一封更新通知
     *
     * @param string $title 文章标题
     * @param string $link  文章链接
     */
    private static function doNotifyNewPost($title, $link)
    {
        if (!self::enabled()) {
            return;
        }
        $db = Typecho_Db::get();
        $rows = $db->fetchAll($db->select('email', 'token')
            ->from('table.voidplus_subscribers')->where('active = ?', 1));
        if (!count($rows)) {
            return;
        }
        $body = self::postBody($title, $link);
        foreach ($rows as $row) {
            self::push($row['email'], '新文章：' . $title, $body);
        }
    }

    /**
     * 发送队列中的邮件
     *
     * @param int $limit 最多发送多少封
     * @return array 发送结果统计
     */
    public static function flush($limit = 20)
    {
        $db = Typecho_Db::get();
        $config = Helper::options()->plugin('VOIDPlus');
        $rows = $db->fetchAll($db->select('id', 'to', 'subject', 'body')
            ->from('table.voidplus_mails')->where('status = ?', 0)
            ->order('id', Typecho_Db::SORT_ASC)->limit((int)$limit));
        $ok = 0;
        $fail = 0;
        foreach ($rows as $row) {
            $result = VOIDPlus_Mailer::send($row['to'], $row['subject'], $row['body'], $config);
            if ($result === true) {
                $ok++;
                $db->query($db->update('table.voidplus_mails')->rows(array(
                    'status' => 1, 'sent' => time()))->where('id = ?', (int)$row['id']));
            } else {
                $fail++;
                $db->query($db->update('table.voidplus_mails')->rows(array(
                    'status' => 2, 'error' => mb_substr((string)$result, 0, 200)))
                    ->where('id = ?', (int)$row['id']));
            }
        }
        return array('ok' => $ok, 'fail' => $fail, 'total' => count($rows));
    }

    /**
     * 待发邮件数量
     */
    public static function pending()
    {
        $db = Typecho_Db::get();
        $row = $db->fetchRow($db->select('COUNT(*) AS n')->from('table.voidplus_mails')
            ->where('status = ?', 0));
        return $row ? (int)$row['n'] : 0;
    }

    /**
     * 订阅者数量
     */
    public static function subscriberCount()
    {
        $db = Typecho_Db::get();
        $row = $db->fetchRow($db->select('COUNT(*) AS n')->from('table.voidplus_subscribers')
            ->where('active = ?', 1));
        return $row ? (int)$row['n'] : 0;
    }

    /**
     * 前台订阅框
     *
     * @return string
     */
    public static function renderBox()
    {
        if (!self::enabled()) {
            return '';
        }
        $action = self::actionUrl('subscribe=1');
        $html = '<div class="void-subscribe" id="void-subscribe">'
            . '<h3>订阅更新</h3>'
            . '<p>新文章发布时收到邮件，不打扰。</p>'
            . '<form method="post" action="' . $action . '">'
            . '<input type="email" name="email" placeholder="your@example.com" required>'
            . '<button type="submit">订阅</button>'
            . '</form>'
            . '<div class="void-subscribe-msg"></div>'
            . '</div>'
            . '<script>(function(){'
            . 'var box=document.getElementById("void-subscribe");if(!box)return;'
            . 'var f=box.querySelector("form"),m=box.querySelector(".void-subscribe-msg");'
            . 'f.addEventListener("submit",function(e){e.preventDefault();'
            . 'var input=f.querySelector("input[name=email]");'
            . 'var x=new XMLHttpRequest();'
            . 'x.open("POST",f.getAttribute("action"),true);'
            . 'x.setRequestHeader("Content-Type","application/x-www-form-urlencoded");'
            . 'x.onload=function(){try{var r=JSON.parse(x.responseText);m.textContent=r.msg||"提交完成";}'
            . 'catch(err){m.textContent="提交完成";}};'
            . 'x.send("email="+encodeURIComponent(input.value));});'
            . '})();</script>';
        return $html;
    }

    /**
     * 订阅确认邮件正文
     */
    private static function confirmBody($email, $token)
    {
        $unsubscribe = self::actionUrl('unsubscribe=' . $token, true);
        return '<p>感谢订阅本站的更新。</p>'
            . '<p>如果这不是你的操作，请忽略这封邮件。</p>'
            . '<p><a href="' . $unsubscribe . '">退订</a></p>';
    }

    /**
     * 新文章通知正文
     */
    private static function postBody($title, $link)
    {
        $site = Helper::options()->title;
        return '<h2>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</h2>'
            . '<p>' . htmlspecialchars($site, ENT_QUOTES, 'UTF-8') . ' 更新了一篇文章：</p>'
            . '<p><a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '</a></p>';
    }
}
