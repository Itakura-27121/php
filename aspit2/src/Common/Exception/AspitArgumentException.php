<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

/**
 * 引数エラーの例外クラス。
 *
 * @category Exception
 */
class AspitArgumentException extends AspitException
{
    /**
     * コンストラクタ。
     *
     * @param mixed $value 不正な引数の値、またはエラーメッセージ。
     * @param int   $code  例外コード。第一引数でメッセージを指定する場合、CODE_INVALID_ARGUMENT以外を指定すること。
     */
    public function __construct($value, int $code = CODE_INVALID_ARGUMENT)
    {
        if ($code === CODE_INVALID_ARGUMENT) {
            $message = getAspitMessage(CODE_INVALID_ARGUMENT, $value);
        } else {
            $message = $value;
        }
        parent::__construct($message, $code);
    }
}
