<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Exception;

//インポート
use PDOException;

/**
 * PDO利用によるDBアクセス処理エラーの例外クラス。
 *
 * @category Exception
 */
class AspitPDOException extends AspitDatabaseException
{
    /**
     * コンストラクタ。
     *
     * @param PDOException $pdoException 元となったPDOException。
     */
    public function __construct(PDOException $pdoException)
    {
        $errMessage = $pdoException->getMessage();
        if (strContains($errMessage, 'SQLSTATE[HYT00]') || strContains($errMessage, 'Query timeout') || strContains($errMessage, 'クエリが時間切れ')) {
            $code = CODE_SQL_TIMEOUT;
        } else if (strContains($errMessage, 'デッドロック')) {
            $code = CODE_SQL_DEADLOCK;
        } else if (strContains($errMessage, 'SQLSTATE[23000]') || strContains($errMessage, 'PRIMARY KEY 違反')) {
            $code = CODE_SQL_DUPLICATE_KEY;
        } else {
            $code = CODE_DB_ERROR;
        }
        parent::__construct(getAspitMessage($code), $code, $pdoException);
    }
}
