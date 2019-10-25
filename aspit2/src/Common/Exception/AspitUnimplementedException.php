<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

//インポート
use Exception;

/**
 * 未実装エラーの例外クラス。
 *
 * リフレクションの利用箇所以外でこの例外クラスを記述してはいけない。
 *
 * @category Exception
 */
class AspitUnimplementedException extends AspitException
{
    /**
     * コンストラクタ。
     *
     * @param string    $message  スローする例外メッセージ。
     * @param Exception $previous 以前に使われた例外。例外の連結に使用します。
     */
    public function __construct(string $message = '', Exception $previous = NULL)
    {
        if (!$message) {
            $message = getAspitMessage(CODE_UNIMPLEMENTED_ERROR);
        }
        parent::__construct($message, CODE_UNIMPLEMENTED_ERROR, $previous);
    }
}
