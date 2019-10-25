<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use PDO;

/**
 * [L_ﾛｸﾞ]のDAOクラス。
 *
 * @category DataAccessObject
 */
class LLogDao extends BaseAspitFoodDao
{
    /** フォーマット用文字列（YYYY/MM/DD HH:MM:SS）。 */
    const DATE_TIME = 'Y/m/d H:i:s';

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
        //接続インスタンスを別にする
        try {
            $info = ConnectionNo::getConnectionInformation(ConnectionNo::STANDARD);
        } catch (AspitUnexpectedException $ignore) {
        }
        /* @noinspection PhpUndefinedClassConstantInspection SQLServerドライバの定数が見つけてもらえないので。 */
        $options = [
            PDO::ATTR_ERRMODE         => PDO::ERRMODE_EXCEPTION,
            PDO::SQLSRV_ATTR_ENCODING => PDO::SQLSRV_ENCODING_UTF8,
        ];
        $this->conn = new PDO($info['dsn'], $info['user'], $info['pass'], $options);
    }

    /**
     * [L_ﾛｸﾞ]レコード登録処理
     *
     * @param bool   $isModify    true:登録・更新・削除、false:参照
     * @param string $queryString SQLクエリ文字列
     * @param array  $parameters  バインドされたパラメータ
     * @param int    $recordCount 実行レコード数
     * @param int    $status      実行結果（エラーコード）
     * @param string $message     実行結果（エラーメッセージ）
     * @return int
     * @throws AspitException
     */
    public function insert(boolean $isModify, string $queryString, array $parameters, int $recordCount, int $status, string $message): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_ﾛｸﾞ]
([ﾕｰｻﾞID]
,[処理ID]
,[処理区分]
,[処理ｽﾃｰﾀｽ]
,[処理MSG]
,[処理SQL]
,[処理件数]
,[処理日時]
)
VALUES
(:userId
,:programID
,:kubun
,:status
,CONVERT(VARCHAR(1000), :message)
,CONVERT(VARCHAR(8000), :execSql)
,:recordCount
,:currentDateTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('programID', $this->programId);
        $stmt->bindIntValue('kubun', ($isModify ? 1 : 0));
        $stmt->bindIntValue('status', $status);
        $stmt->bindStrValue('message', $message);
        $stmt->bindStrValue('execSql', str_replace(array_keys($parameters), array_values($parameters), $queryString));
        $stmt->bindIntValue('recordCount', $recordCount);
        $stmt->bindStrValue('currentDateTime', date_create('now')->format(self::DATE_TIME));
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }
}
