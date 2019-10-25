<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

//インポート
use Exception;

/**
 * 想定外エラーの例外クラス。
 *
 * 規約上実行されない行に記述するための例外クラス。
 *
 * @category Exception
 */
class AspitUnexpectedException extends AspitException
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
            $message = getAspitMessage(CODE_UNEXPECTED_ERROR);
        }
        parent::__construct($message, CODE_UNEXPECTED_ERROR, $previous);
    }
}
