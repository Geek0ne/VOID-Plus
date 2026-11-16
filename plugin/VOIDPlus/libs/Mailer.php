<?php
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 极简 SMTP 发信器
 *
 * Typecho 自身不带任何发信能力，这里用 fsockopen 直接说 SMTP，
 * 不引入任何第三方库，代价是只支持最常见的登录与加密方式。
 */
class VOIDPlus_Mailer
{
    /**
     * 发送一封邮件
     *
     * @param string $to      收件人
     * @param string $subject 主题
     * @param string $html    正文（HTML）
     * @param array  $config  插件配置
     * @return true|string 成功返回 true，失败返回错误描述
     */
    public static function send($to, $subject, $html, $config)
    {
        $host = trim((string)$config['smtpHost']);
        $port = (int)$config['smtpPort'];
        $user = trim((string)$config['smtpUser']);
        $pass = (string)$config['smtpPass'];
        $from = trim((string)$config['smtpFrom']);

        if (!$host || !$port || !$from) {
            return 'SMTP 未配置完整';
        }
        $domain = preg_replace('/^.*@/', '', $from);
        $secure = ($port == 465 || $config['smtpSecure'] == 'ssl');
        $fp = @fsockopen(($secure ? 'ssl://' : '') . $host, $port, $errno, $errstr, 15);
        if (!$fp) {
            return '连接失败：' . $errstr;
        }
        stream_set_timeout($fp, 15);

        $error = self::expect($fp, '220');
        if ($error !== true) {
            fclose($fp);
            return '握手失败：' . $error;
        }

        $error = self::cmd($fp, 'EHLO ' . $domain, '250');
        if ($error !== true) {
            fclose($fp);
            return 'EHLO 失败：' . $error;
        }

        if (!$secure) {
            $error = self::cmd($fp, 'STARTTLS', '220');
            if ($error !== true) {
                fclose($fp);
                return 'STARTTLS 失败：' . $error;
            }
            if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($fp);
                return 'TLS 握手失败';
            }
            $error = self::cmd($fp, 'EHLO ' . $domain, '250');
            if ($error !== true) {
                fclose($fp);
                return 'EHLO 失败：' . $error;
            }
        }

        if ($user !== '') {
            $error = self::cmd($fp, 'AUTH LOGIN', '334');
            if ($error !== true) {
                fclose($fp);
                return '认证失败：' . $error;
            }
            $error = self::cmd($fp, base64_encode($user), '334');
            if ($error !== true) {
                fclose($fp);
                return '认证失败：' . $error;
            }
            $error = self::cmd($fp, base64_encode($pass), '235');
            if ($error !== true) {
                fclose($fp);
                return '认证失败：' . $error;
            }
        }

        $error = self::cmd($fp, 'MAIL FROM:<' . $from . '>', '250');
        if ($error !== true) {
            fclose($fp);
            return '发件人被拒：' . $error;
        }
        $error = self::cmd($fp, 'RCPT TO:<' . $to . '>', '250');
        if ($error !== true) {
            fclose($fp);
            return '收件人被拒：' . $error;
        }
        $error = self::cmd($fp, 'DATA', '354');
        if ($error !== true) {
            fclose($fp);
            return 'DATA 失败：' . $error;
        }

        $headers = 'MIME-Version: 1.0' . "\r\n"
            . 'Content-Type: text/html; charset=UTF-8' . "\r\n"
            . 'From: ' . $from . "\r\n"
            . 'To: ' . $to . "\r\n"
            . 'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=' . "\r\n"
            . 'Date: ' . date('r') . "\r\n";
        $body = $headers . "\r\n" . str_replace("\n.", "\n..", $html) . "\r\n.";
        fwrite($fp, $body . "\r\n");
        $error = self::expect($fp, '250');
        fclose($fp);
        if ($error !== true) {
            return '发送失败：' . $error;
        }
        return true;
    }

    /**
     * 发送一条指令并等待指定响应码
     */
    private static function cmd($fp, $command, $expect)
    {
        fwrite($fp, $command . "\r\n");
        return self::expect($fp, $expect);
    }

    /**
     * 读取响应直到匹配期望响应码
     */
    private static function expect($fp, $expect)
    {
        $result = '';
        while (($line = fgets($fp, 515)) !== false) {
            $result .= $line;
            if (strlen($line) < 4 || $line[3] != '-') {
                break;
            }
        }
        if (strpos($result, $expect) === 0) {
            return true;
        }
        return trim($result);
    }
}
