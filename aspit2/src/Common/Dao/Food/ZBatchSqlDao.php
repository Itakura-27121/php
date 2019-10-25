<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;

/**
 * [Z_バッチ実行SQL]及び、[Z_バッチ実行SQLパラメータ]のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.10.22 No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 新規作成 by 吉村
 */
class ZBatchSqlDao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    /**
     * [Z_バッチ実行SQL]及び、[Z_バッチ実行SQLパラメータ]レコード登録処理。
     *
     * @param string                 $programId    ProgramID
     * @param AspitStatementForBatch $stmtForBatch AspitStatementForBatchのインスタンス
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql(string $programId, AspitStatementForBatch $stmtForBatch): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [Z_バッチ実行SQL]
([ProgramID]
,[SQL]
)
VALUES
(:varProgramId
,:varSql
);
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('varProgramId', $programId);
        $stmt->bindStrValue('varSql', $stmtForBatch->getSql());
        //INSERT実行＆処理ID取得
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
        } else {
            throw new AspitDatabaseUnexpectedException();
        }

        $parameterInfoList = $stmtForBatch->getParameterInfoList();
        if ($parameterInfoList) {
            //SQL構築
            $baseSql = <<<SQL
INSERT INTO [Z_バッチ実行SQLパラメータ]
([処理ID]
,[パラメータ名]
,[パラメータ種類]
,[BoolValue]
,[DecValue]
,[IntValue]
,[StrValue]
)
VALUES
(:shoriId,:paramName,:paramType,:boolValue,:decValue,:intValue,:strValue)
SQL;
            $search = '(:shoriId,:paramName,:paramType,:boolValue,:decValue,:intValue,:strValue)';
            $sqlList = [];
            $keyListList = [];
            $valuesList = [];
            $keyList = [];
            $count = 0;
            foreach ($parameterInfoList as $key => $parameterInfo) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $values = "(:shoriId_{$suffix},:paramName_{$suffix},:paramType_{$suffix},";
                switch ($parameterInfo['type']) {
                    case AspitStatementForBatch::PARAM_TYPE_BIT:
                        $values .= ":boolValue_{$suffix},NULL,NULL,NULL)";
                        break;
                    case AspitStatementForBatch::PARAM_TYPE_DECIMAL:
                        $values .= "NULL,:decValue_{$suffix},NULL,NULL)";
                        break;
                    case AspitStatementForBatch::PARAM_TYPE_INT:
                        $values .= "NULL,NULL,:intValue_{$suffix},NULL)";
                        break;
                    case AspitStatementForBatch::PARAM_TYPE_NVARCHAR:
                        $values .= "NULL,NULL,NULL,:strValue_{$suffix})";
                        break;
                }
                $valuesList[] = $values;
                $keyList[] = $key;
                $count++;
                if ($count < 500) {
                    //OK、次のループへ
                } else {
                    //パラメータ数＝500 * 4＝2000（SQLServerのパラメータ数上限は2100個なので次のセットへ）
                    $replace = implode(',', $valuesList);
                    $sql = str_replace($search, $replace, $baseSql);
                    $sqlList[] = $sql;
                    $keyListList[] = $keyList;

                    $valuesList = [];
                    $keyList = [];
                    $count = 0;
                }
            }
            if ($count > 0) {
                $replace = implode(',', $valuesList);
                $sql = str_replace($search, $replace, $baseSql);
                $sqlList[] = $sql;
                $keyListList[] = $keyList;
            }

            for ($idx = 0; $idx < count($sqlList); $idx++) {
                $sql = $sqlList[$idx];

                $this->logger->debug($sql);

                $keyList = $keyListList[$idx];
                //プリペアドステートメント
                $stmt = $this->prepare($sql);

                foreach ($keyList as $key) {
                    $parameterInfo = $parameterInfoList[$key];
                    $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                    $stmt->bindStrValue("shoriId_{$suffix}", $shoriId);
                    $stmt->bindStrValue("paramName_{$suffix}", ltrim($parameterInfo['name'], ':'));
                    $stmt->bindIntValue("paramType_{$suffix}", $parameterInfo['type']);
                    switch ($parameterInfo['type']) {
                        case AspitStatementForBatch::PARAM_TYPE_BIT:
                            $stmt->bindBoolValue("boolValue_{$suffix}", $parameterInfo['value']);
                            break;
                        case AspitStatementForBatch::PARAM_TYPE_DECIMAL:
                            $stmt->bindDecValue("decValue_{$suffix}", $parameterInfo['value']);
                            break;
                        case AspitStatementForBatch::PARAM_TYPE_INT:
                            $stmt->bindIntValue("intValue_{$suffix}", $parameterInfo['value']);
                            break;
                        case AspitStatementForBatch::PARAM_TYPE_NVARCHAR:
                            $stmt->bindStrValue("strValue_{$suffix}", $parameterInfo['value']);
                            break;
                    }
                }
                //INSERT実行
                $stmt->executeSql();
            }
        }
        return $shoriId;
    }

    /**
     * ステータスの取得処理。
     *
     * @param string $batchId バッチ処理ID
     * @return string  ステータス
     * @throws AspitException DBエラー発生時。
     */
    public function selectStatus(string $batchId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ステータス]
 FROM [Z_バッチ起動サービス管理] WITH(NOLOCK)
 WHERE [処理ID] = :batchId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('batchId', $batchId);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * ステータスと処理率の取得処理。
     *
     * @param string $batchId バッチ処理ID
     * @return array ['ステータス' => ステータス, 'バッチ処理進捗率' => バッチ処理進捗率]
     * @throws AspitException DBエラー発生時。
     */
    public function selectStatusAndProcessingRate(string $batchId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ステータス]
,[バッチ処理進捗率]
 FROM [Z_バッチ起動サービス管理] WITH(NOLOCK)
 WHERE [処理ID] = :batchId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('batchId', $batchId);
        //１行取得
        return $stmt->selectFirstRow();
    }

}
