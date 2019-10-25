<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Utility;

//インポート
use BadMethodCallException;
use Cake\Core\Configure;
use Cake\Mailer\Email;
use InvalidArgumentException;


/**
 * メール送信ユーティリティ。
 *
 * ※添付ファイル付きメールはサポートしません。
 *
 * @category Utility
 * @version  Rev 18.6.20  No.18_014 ポータル機能強化・新規作成 by 吉村
 */
class Mail
{
    /** @var Email CakePHP Email class。 */
    private $email;

    /**
     * コンストラクタ。
     *
     * @param string $from 送信元メールアドレス。
     * @param string $name 送信元表示名。
     * @throws InvalidArgumentException 送信元メールアドレスが不正の場合
     */
    private function __construct(string $from, string $name)
    {
        $this->email = new Email('default');
        if ($name) {
            $this->email->setFrom($from, $name);
        } else {
            $this->email->setFrom($from);
        }
    }

    /**
     * Mailオブジェクトの取得と、送信元メールアドレスの指定。
     *
     * @param string $from 送信元メールアドレス。
     * @param string $name 送信元表示名。
     * @return Mail Mailオブジェクト。
     * @throws InvalidArgumentException 送信元メールアドレスが不正の場合
     */
    public static function from(string $from, string $name = ''): Mail
    {
        return new Mail($from, $name);
    }

    /**
     * 返信先メールアドレスの指定。
     *
     * @param string $replyTo 返信先メールアドレス。
     * @param string $name    返信先表示名。
     * @return Mail Mailオブジェクト。
     * @throws InvalidArgumentException 返信先メールアドレスが不正の場合
     */
    public function replyTo(string $replyTo, string $name = ''): Mail
    {
        if ($name) {
            $this->email->setReplyTo($replyTo, $name);
        } else {
            $this->email->setReplyTo($replyTo);
        }
        return $this;
    }

    /**
     * 送信先メールアドレスの指定。
     *
     * @param string|array $to   Stringの場合、送信先メールアドレス。配列の場合、[送信先メールアドレス => 送信先表示名]
     * @param string|null  $name 送信先表示名。
     * @return Mail Mailオブジェクト。
     * @throws InvalidArgumentException 送信先メールアドレスが不正の場合
     */
    public function to($to, $name = null): Mail
    {
        $this->email->setTo($to, $name);
        return $this;
    }

    /**
     * CCメールアドレスの指定。
     *
     * @param string|array $cc   Stringの場合、CCメールアドレス。配列の場合、[CCメールアドレス => CC表示名]
     * @param string|null  $name CC表示名。
     * @return Mail Mailオブジェクト。
     * @throws InvalidArgumentException CCメールアドレスが不正の場合
     */
    public function cc($cc, $name = null): Mail
    {
        $this->email->setCc($cc, $name);
        return $this;
    }

    /**
     * BCCメールアドレスの指定。
     *
     * @param string|array $bcc  Stringの場合、BCCメールアドレス。配列の場合、[BCCメールアドレス => BCC表示名]
     * @param string|null  $name BCC表示名。
     * @return Mail Mailオブジェクト。
     * @throws InvalidArgumentException BCCメールアドレスが不正の場合
     */
    public function bcc($bcc, $name = null): Mail
    {
        $this->email->setBcc($bcc, $name);
        return $this;
    }

    /**
     * メール件名の指定。
     *
     * @param string $subject メール件名。
     * @return Mail Mailオブジェクト。
     */
    public function subject(string $subject): Mail
    {
        $this->email->setSubject($subject);
        return $this;
    }

    /**
     * メールの送信処理。
     *
     * @param string $content メール本文。
     * @throws BadMethodCallException TO、CC、BCCがすべて未指定の場合
     */
    public function send(string $content)
    {
        $this->email->send($content);
    }

    /**
     * 標準の送信元メールアドレスをconfigから取得して返却する。
     *
     * @return string 送信元メールアドレス
     */
    public static function getDefaultFrom(): string
    {
        return Configure::read('Aspit.Email.from');
    }
}