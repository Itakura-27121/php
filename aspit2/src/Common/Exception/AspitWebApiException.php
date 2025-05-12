<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

//インポート
use Throwable;

/**
 * WebAPI関連処理エラーの例外クラス。
 *
 * @category Exception
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
class AspitWebApiException extends AspitException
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
