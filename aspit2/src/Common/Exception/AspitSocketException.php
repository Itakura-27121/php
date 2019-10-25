<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

/**
 * ソケット通信エラーの例外クラス。
 *
 * @category Exception
 */
class AspitSocketException extends AspitException
{
    /**
     * コンストラクタ。
     *
     * @param string $message スローする例外メッセージ。
     * @param int    $code    例外コード。
     */
    public function __construct(string $message, int $code = CODE_SOCKET_ERROR)
    {
        parent::__construct($message, $code);
    }
}
