<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

//インポート
use Exception;
use Throwable;

/**
 * 例外クラス。
 *
 * @category Exception
 */
class AspitException extends Exception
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

    /**
     * システム標準のリトライ可能コードかそれ以外かの取得。
     *
     * @return bool DBアクセス処理の詳細コードがシステム標準のリトライ可能コードの場合true、その他の場合false。
     */
    public function isSystemRetryPossible(): bool
    {
        return ($this->code === CODE_SQL_TIMEOUT || $this->code === CODE_SQL_DEADLOCK);
    }
}
