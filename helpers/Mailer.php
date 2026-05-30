<?php
require_once __DIR__ . '/../config/Config.php';

class Mailer {


    public static function send(string $to, string $subject, string $body): bool {
        $logged = self::writeToLog($to, $subject, $body);

        
        $sent = false;
        if (!Config::$devMode) {
            $sent = self::sendViaMail($to, $subject, $body);
        }
        return $sent || $logged;
    }

    private static function sendViaMail(string $to, string $subject, string $body): bool {
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $headers .= 'From: ' . Config::$mailFromName . ' <' . Config::$mailFrom . ">\r\n";
        $headers .= 'Reply-To: ' . Config::$mailFrom . "\r\n";

        $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
       
        return @mail($to, $encodedSubject, $body, $headers);
    }

    private static function writeToLog(string $to, string $subject, string $body): bool {
        $dir = __DIR__ . '/../data';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $file  = $dir . '/mail_outbox.log';
        $entry  = str_repeat('=', 70) . "\n";
        $entry .= 'Idopont: ' . date('Y-m-d H:i:s') . "\n";
        $entry .= 'Cimzett: ' . $to . "\n";
        $entry .= 'Targy:   ' . $subject . "\n";
        $entry .= str_repeat('-', 70) . "\n";
        $entry .= $body . "\n";
        $entry .= str_repeat('=', 70) . "\n\n";
        return @file_put_contents($file, $entry, FILE_APPEND | LOCK_EX) !== false;
    }


    public static function baseUrl(): string {
        if (!empty(Config::$appUrl)) return rtrim(Config::$appUrl, '/');
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        $dir    = rtrim(str_replace('\\', '/', dirname($script)), '/');
        return $scheme . '://' . $host . $dir;
    }
}
