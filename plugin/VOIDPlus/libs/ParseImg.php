<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;
/**
 * 为图片获取长款信息
 * 
 * @author AlanDecode | 熊猫小A
 */

require_once 'simple_html_dom.php';

Class VOIDPlus_ParseImgInfo
{
    /**
     * 解析 $cid 指定文章中的图片数据
     * 
     * @return array (图片总数 | 执行解析数 | 跳过数 | 失败数)
     */
    public static function parse($cid)
    {
        $db = Typecho_Db::get();

        $row = $db->fetchRow($db->select('text')
                ->from('table.contents')
                ->where('cid = ?', $cid));
        // 正文可能为空（新建空页面、空文章），此时没有图片可解析
        if (!$row || !isset($row['text']) || $row['text'] === null) {
            return array(0, 0, 0, 0);
        }
        $content = (string)$row['text'];

        $html = '';
        if (0 === strpos($content, '<!--html-->')) {
            $html = $content;
        } else {
            $html = Markdown::convert($content);
        }

        $doc = str_get_html($html);
        $imgArr = $doc->find('img');

        $limit = Helper::options()->plugin('VOIDPlus')->parseImgLimit;
        if (empty($limit)) $limit = 10;

        $result = array(0, 0, 0, 0);
        $result[0] = count($imgArr);
        foreach ($imgArr as $v) {
            $src = $v->src;

            // 后台上传的附件地址本身已带尺寸标记，此时不必再取尺寸，
            // 但仍要判断有没有 WebP 副本，否则附件永远得不到 <picture> 改写。
            $hasSize = strpos($src, 'vwid') !== false;
            $clean = $hasSize ? preg_replace('/#vwid=\d*&vhei=\d*/i', '', $src) : $src;

            if (!$hasSize) {
                $size = self::GetImageSize($clean);
                if ($size == false) {
                    $result[3]++;
                    continue; // 该图片获取失败
                }
                $src_new = $clean.'#vwid='.$size['width'].'&vhei='.$size['height'];
                // 更新原文章数据
                $content = str_replace($clean, $src_new, $content);
            } else {
                $src_new = $src;
            }

            // 若同目录存在 WebP 副本，把图片改写成 <picture>，浏览器自动取更小的格式。
            // 正文里的地址此时已带上尺寸标记，匹配时必须用 $src_new，否则改写不生效。
            $webpUrl = self::getWebPUrl($clean);
            if ($webpUrl && strpos($content, 'srcset="' . $webpUrl . '"') === false) {
                $content = self::replaceWithPicture($content, $src_new, $webpUrl, isset($v->alt) ? (string)$v->alt : '');
                $result[1]++;
            } elseif ($hasSize) {
                $result[2]++; // 已处理过且没有 WebP 副本
            }

            $db->query($db->update('table.contents')
                ->rows(array('text' => $content))
                ->where('cid = ?',  $cid));

            if (++$GLOBALS['ImgParsed'] >= $limit)
                return $result;
        }

        return $result;
    }

    /**
     * 取图片对应的 WebP 副本地址
     *
     * 只处理本站上传目录下的图片，且副本确实存在时才返回。
     *
     * @param string $src 图片地址
     * @return string|false
     */
    public static function getWebPUrl($src)
    {
        $path = parse_url($src, PHP_URL_PATH);
        if (!$path || strpos($path, '/usr/uploads/') === false) {
            return false;
        }
        $file = __TYPECHO_ROOT_DIR__ . $path;
        $webp = preg_replace('/\.(jpe?g|png)$/i', '.webp', $file);
        if ($webp === $file || !file_exists($webp)) {
            return false;
        }
        $options = Helper::options();
        return rtrim($options->siteUrl, '/') . substr($webp, strlen(__TYPECHO_ROOT_DIR__));
    }

    /**
     * 把正文里的图片写法替换成 <picture>
     *
     * 同时兼容 Markdown 的 ![alt](url) 与内嵌的 <img> 标签。
     */
    private static function replaceWithPicture($content, $src, $webpUrl, $alt)
    {
        $source = '<source srcset="' . $webpUrl . '" type="image/webp">';
        $quoted = preg_quote($src, '/');

        // Markdown 写法
        $content = preg_replace_callback(
            '/!\[[^\]]*\]\(\s*' . $quoted . '\s*\)/',
            function ($m) use ($source, $src, $alt) {
                return '<picture>' . $source . '<img src="' . $src . '" alt="' . $alt . '"></picture>';
            },
            $content, 1, $count);

        // 已经是 <picture> 就不要再套一层
        if ($count > 0) {
            return $content;
        }

        // HTML 写法
        return preg_replace_callback(
            '/<img([^>]*?)src=["\']' . $quoted . '["\']([^>]*?)>/i',
            function ($m) use ($source, $src) {
                return '<picture>' . $source . '<img' . $m[1] . 'src="' . $src . '"' . $m[2] . '></picture>';
            },
            $content, 1);
    }

    /**
     * 清理连接中包含的长宽信息
     * 
     * @return int 清理图片数
     */
    public static function clean($cid)
    {
        $db = Typecho_Db::get();

        $content = $db->fetchRow($db->select('text')
                ->from('table.contents')
                ->where('cid = ?', $cid));
        $content = $content['text'];

        $count = 0;
        $content = preg_replace("/#vwid=\d{0,5}&vhei=\d{0,5}/i", '', $content, -1, $count);
        
        if ($count) {
            $db->query($db->update('table.contents')
                ->rows(array('text' => $content))
                ->where('cid = ?',  $cid));
        }

        return $count;
    }

    /**
     * 获取远程图片的宽高和体积大小
     *
     * @param string $url 远程图片的链接
     * @return false|array
     */
    public static function GetImageSize($url) 
    {
        // 仅抑制本次调用的告警，避免全局错误屏蔽影响后续请求
        $meta = @getimagesize($url);
        if ($meta == false) {
            // 尝试另一种方式
            $meta = self::GetImageSizeCURL($url);
            if ($meta == false) return false;
        }

        return array('width'=>$meta[0],'height'=>$meta[1]);
    }

    /**
     * 通过 CURL 方式获取
     */
    private static function GetImageSizeCURL($url)
    {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_RANGE, '0-167');
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_REFERER, Helper::options()->siteUrl);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

        $dataBlock = curl_exec($ch);
        curl_close($ch);

        if (!$dataBlock) return false;

        return getimagesize('data://image/jpeg;base64,'. base64_encode($dataBlock));
    }
}
