<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

/**
 * 重複ありエラーの例外クラス。
 *
 * @category Exception
 */
class AspitDuplicateException extends AspitException
{
    /**
     * コンストラクタ。
     *
     * @param string $message スローする例外メッセージ。
     * @param int    $code    例外コード。
     */
    public function __construct(string $message, int $code = CODE_SQL_DUPLICATE_KEY)
    {
        parent::__construct($message, $code);
    }
}
