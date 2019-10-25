<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

//インポート
use Throwable;

/**
 * データベース関連処理エラーの例外クラス。
 *
 * @category Exception
 */
class AspitDatabaseException extends AspitException
{
    /**
     * コンストラクタ。
     *
     * @param string    $message  スローする例外メッセージ。
     * @param int       $code     例外コード。
     * @param Throwable $previous 以前に使われた例外。例外の連結に使用します。
     */
    public function __construct(string $message, int $code = 0, Throwable $previous = NULL)
    {
        parent::__construct($message, $code, $previous);
    }
}
