<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

//インポート
use Cake\Core\Exception\Exception AS CakeException;

/**
 * ログオン画面初期化失敗を示す例外クラス。
 *
 * @category Exception
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
class LogonInitializeException extends CakeException
{
    /**
     * コンストラクタ。
     *
     * @param string     $message  スローする例外メッセージ。
     * @param int        $code     例外コード。
     * @param \Exception $previous 以前に使われた例外。例外の連結に使用します。
     */
    public function __construct(string $message, int $code = 0, \Exception $previous = NULL)
    {
        parent::__construct($message, $code, $previous);
    }
}
