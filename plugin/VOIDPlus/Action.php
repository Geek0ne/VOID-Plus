<?php
/**
 * Action for VOID-Plus Plugin
 *
 * @author AlanDecode | 熊猫小A
 */
require_once 'libs/IP.php';
require_once 'libs/ParseAgent.php';
require_once 'libs/ParseImg.php';
require_once 'libs/Subscribe.php';


/**
 * 根据ID获取单个Widget对象
 *
 * @param string $table 表名, 支持 contents, comments, metas, users
 * @return Widget_Abstract
 */
function widgetById($table, $pkId)
{
    $table = ucfirst($table);
    if (!in_array($table, array('Contents', 'Comments', 'Metas', 'Users'))) {
        return NULL;
    }

    $keys = array(
        'Contents'  =>  'cid',
        'Comments'  =>  'coid',
        'Metas'     =>  'mid',
        'Users'     =>  'uid'
    );

    $className = "Widget_Abstract_{$table}";
    $key = $keys[$table];
    $db = Typecho_Db::get();
    $widget = new $className(Typecho_Request::getInstance(), Typecho_Widget_Helper_Empty::getInstance());
    
    $db->fetchRow(
        $widget->select()->where("{$key} = ?", $pkId)->limit(1),
            array($widget, 'push'));

    return $widget;
}

$GLOBALS['ImgParsed'] = 0;

class VOIDPlus_Action extends Typecho_Widget implements Widget_Interface_Do
{
    private $body = null;
    public function action()
    {
        $this->body = json_decode(file_get_contents('php://input'), true);

        // Typecho 1.3 的 Request::is() 不认空值查询键（?content 会被判为不存在），
        // 这里额外用 isset 判断，保证两种写法都能触发动作
        $this->on($this->hasAction('content'))->vote_content();
        $this->on($this->hasAction('comment'))->vote_comment();
        $this->on($this->hasAction('show'))->vote_show();
        $this->on($this->hasAction('getimginfo'))->voidplus_img_info();
        $this->on($this->hasAction('getsingleimginfo'))->voidplus_single_img_info();
        $this->on($this->hasAction('cleanimginfo'))->voidplus_clean_img_info();
        $this->on($this->hasAction('subscribe'))->subscribe();
        $this->on($this->hasAction('unsubscribe'))->unsubscribe();
        $this->on($this->hasAction('flushmails'))->flushMails();
        
        //$this->response->goBack();
    }

    // 为图片获取长宽信息，并替换原src
    private function voidplus_single_img_info()
    {
        // 要求先登录
        Typecho_Widget::widget('Widget_User')->to($user);
        if (!$user->have() || !$user->hasLogin()) {
            echo 'Invalid Request';
            exit;
        }
        
        $cid = isset($_GET['cid']) ? intval($_GET['cid']) : 0;
        print_r(VOIDPlus_ParseImgInfo::parse($cid));
    }

    // 清理图片长宽信息，替换 src
    private function voidplus_clean_img_info()
    {
        // 要求先登录
        Typecho_Widget::widget('Widget_User')->to($user);
        if (!$user->have() || !$user->hasLogin()) {
            echo 'Invalid Request';
            exit;
        }

        $db = Typecho_Db::get();

        // 文章内容
        $rows = $db->fetchAll($db->select('cid')
            ->from('table.contents')
            ->where('type = ?', 'post')
            ->orWhere('type = ?', 'page')
            ->order('created', Typecho_Db::SORT_DESC)); // 从最近的开始
        
        echo '共 ' .count($rows). ' 篇文章<br>'.PHP_EOL;

        for ($index=0; $index < count($rows); $index++) { 
            $row = $rows[$index];
            $ret = VOIDPlus_ParseImgInfo::clean($row['cid']);

            echo '第 '.($index+1).' 篇文章...共清理 '.$ret.' 张图片<br>'.PHP_EOL;
        }
    }

    // 为图片获取长宽信息，并替换原src
    private function voidplus_img_info()
    {
        // 要求先登录
        Typecho_Widget::widget('Widget_User')->to($user);
        if (!$user->have() || !$user->hasLogin()) {
            echo 'Invalid Request';
            exit;
        }

        $db = Typecho_Db::get();

        // 文章内容
        $rows = $db->fetchAll($db->select('cid')
            ->from('table.contents')
            ->where('type = ?', 'post')
            ->orWhere('type = ?', 'page')
            ->order('created', Typecho_Db::SORT_DESC)); // 从最近的开始
        
        echo '共 ' .count($rows). ' 篇文章<br>'.PHP_EOL;

        $limit = Helper::options()->plugin('VOIDPlus')->parseImgLimit;
        if (empty($limit)) $limit = 10;

        $total = 0; // 所有的图片数
        $success = 0; // 解析成功的图片数
        $bad = 0; // 解析失败的图片数
        $jump = 0;
        $index = 0;
        for (; $index < count($rows); $index++) { 
            echo '开始处理第 '.($index+1).' 篇文章...<br>'.PHP_EOL;

            $row = $rows[$index];
            $ret = VOIDPlus_ParseImgInfo::parse($row['cid']);

            $total += $ret[0];
            $success += $ret[1];
            $jump += $ret[2];
            $bad += $ret[3];

            if ($GLOBALS['ImgParsed'] >= $limit)
                break;
        }

        // 输出本次处理情况
        echo '本次共解析 '.$success.' 张图片，跳过 '.$jump.' 张图片。'.$bad.' 张图片处理失败。<br>';

        // 若全部处理完成
        if ($total == ($success + $jump + $bad))
            echo '处理完毕。<br>';
        else
            echo '解析尚未完成，请刷新继续处理...<br>';
    }

    /**
     * 判断是否请求了某个动作
     *
     * Typecho 1.3 起，Request::is() 对空值查询键（?content）判定为「不存在」，
     * 直接用会导致投票等动作收不到请求。这里补一层 isset 判断。
     *
     * @param string $key 动作名
     * @return bool
     */
    private function hasAction($key)
    {
        return $this->request->is($key) || isset($_GET[$key]);
    }

    /**
     * 订阅邮箱
     */
    private function subscribe()
    {
        header('Content-type:text/html; charset=UTF-8');
        $email = isset($_POST['email']) ? $_POST['email'] : '';
        $result = VOIDPlus_Subscribe::subscribe($email);
        echo json_encode(array(
            'code' => (strpos((string)$result, '失败') === false && strpos((string)$result, '不正确') === false) ? 200 : 400,
            'msg' => $result
        ), JSON_UNESCAPED_UNICODE);
    }

    /**
     * 退订
     */
    private function unsubscribe()
    {
        header('Content-type:text/html; charset=UTF-8');
        // 退订链接形如 /action/void?unsubscribe=<token>
        $token = isset($_GET['unsubscribe']) ? $_GET['unsubscribe'] : '';
        if ($token === '' && isset($_GET['token'])) {
            $token = $_GET['token'];
        }
        $ok = VOIDPlus_Subscribe::unsubscribe($token);
        echo json_encode(array(
            'code' => $ok ? 200 : 404,
            'msg' => $ok ? '退订成功' : '退订链接无效'
        ), JSON_UNESCAPED_UNICODE);
    }

    /**
     * 发送待发邮件（管理员）
     */
    private function flushMails()
    {
        header('Content-type:text/html; charset=UTF-8');
        Typecho_Widget::widget('Widget_User')->to($user);
        if (!$user->have() || !$user->hasLogin()) {
            echo json_encode(array('code' => 403, 'msg' => '需要管理员权限'), JSON_UNESCAPED_UNICODE);
            return;
        }
        $result = VOIDPlus_Subscribe::flush(20);
        echo json_encode(array(
            'code' => 200,
            'msg' => '已发送 ' . $result['ok'] . ' 封，失败 ' . $result['fail'] . ' 封',
            'data' => $result
        ), JSON_UNESCAPED_UNICODE);
    }

    private function vote_comment()
    {
        if($this->body['type'] == 'up') {
            $this->vote_excute('comments', 'coid', $this->body['id'], 'likes', 'up');
        } else {
            $this->vote_excute('comments', 'coid', $this->body['id'], 'dislikes', 'down');
        }
    }

    private function vote_content()
    {
        $this->vote_excute('contents', 'cid', $this->body['id'], 'likes', 'up');
    }

    private function vote_show ()
    {
        $db = Typecho_Db::get();
        $pageSize = 10;

        Typecho_Widget::widget('Widget_User')->to($user);
        if (!$user->have() || !$user->hasLogin()) {
            echo 'Invalid Request';
            exit;
        }

        header("Content-type:application/json");
        $older_than = null;
        if (array_key_exists('older_than', $_GET))
            $older_than = intval($_GET['older_than']);
        
        $query = $db->select()
                    ->from('table.votes')
                    ->order('table.votes.created', Typecho_Db::SORT_DESC)
                    ->limit($pageSize);
        if ($older_than)
            $query = $query->where('table.votes.created < ?', $older_than);
        
        $rows = $db->fetchAll($query);

        if (!count($rows)) {
            echo json_encode(array(
                'stamp' => -1,
                'data' => array()
            ));
            exit;
        }

        $arr = array(
            'stamp' => $rows[count($rows) - 1]['created'],
            'data' => array()
        );
        foreach ($rows as $row) {
            $instance = widgetById($row['table'], $row['id']);
            if (!$instance->have()) continue;

            $content = '';
            if ($row['table'] == 'comments') {
                $content = $instance->content;
                $content = Typecho_Common::stripTags($content);
                $content = mb_substr($content, 0, 12);
                $content .= '...';
            } else {
                $content = $instance->title;
            }

            $item = array(
                'vid' => $row['vid'],
                'url' => $instance->permalink,
                'from' => $row['table'],
                'content' => $content,
                'type' => $row['type'],
                'created' => $row['created'],
                'created_format' => date('Y-m-d H:i', $row['created']),
                'os' => ParseAgent::getOs($row['agent']),
                'browser' => ParseAgent::getBrowser($row['agent']),
                'location' => str_replace('中国', '', IPLocation_IP::locate($row['ip']))
            );
            $arr['data'][] = $item;
        }

        echo json_encode($arr);
    }

    private function vote_excute($table, $key, $id, $field, $type)
    {
        header("Content-type:application/json");
        $db = Typecho_Db::get();

        // 检测重复 IP
        $ip = $_SERVER['REMOTE_ADDR'];
        $rows = null;
        try {
            $rows = $db->fetchAll($db->select('type')
                        ->from('table.votes')
                        ->where('ip = ?', $ip)
                        ->where('id = ?', $id)
                        ->where('table = ?', $table));
        } catch (Typecho_Db_Query_Exception $th) {
            echo json_encode(array(
                'code'=> 500,
                'msg'=> $th->getMessage()
            ));
        }

        if(count($rows)) {
            $row = $rows[0];
            if ($row['type'] != $type) {
                // 不允许改变投票类型
                echo json_encode(array(
                    'code'=> 403,
                    'msg'=> 'can\'t change vote'
                ));
            } else {
                echo json_encode(array(
                    'code'=> 302,
                    'msg' => 'done'
                ));
            }
        } else {
            try {
                // 更新表
                $row = $db->fetchRow($db->select($field)
                            ->from('table.'.$table)
                            ->where($key.' = ?', $id));
                $newValue = (int)$row[$field] + 1;
                $db->query($db->update('table.'.$table)
                    ->rows(array($field => $newValue))
                    ->where($key.' = ?', $id));
            
                // 插入新投票记录
                $db->query($db->insert('table.votes')->rows(array(
                    'id' => $id,
                    'table' => $table,
                    'type' => $this->body['type'],
                    'agent' => $_SERVER['HTTP_USER_AGENT'],
                    'ip' => $ip,
                    'created' => time()
                )));

                echo json_encode(array(
                    'code'=> 200,
                    'msg'=> 'done'
                ));
            } catch (Typecho_Db_Query_Exception $th) {
                echo json_encode(array(
                    'code'=> 500,
                    'msg'=> $th->getMessage()
                ));
            }
        }
    }
}
