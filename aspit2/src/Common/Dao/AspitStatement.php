<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitPDOException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Logger\AspitLogger;
use Exception;
use PDO;
use PDOException;
use PDOStatement;


/**
 * PDOStatementをラップしたプリペアドステートメントクラス。
 *
 * 使い方の簡単なまとめ。
 *
 * １．パラメータのバインドを行う。<br>
 * ・項目の型がbitの場合     → bindBoolValue()<br>
 * ・項目の型が文字列型の場合→ bindStrValue()（※：nvarchar、varchar型）<br>
 * ・項目の型が整数型の場合  → bindIntValue()（※：tinyint、smallint、int、numeric型）<br>
 * ・項目の型が小数ありの場合→ bindDecValue()（※：numeric、money型。値をstringで渡すことに注意）<br>
 *
 * ２．プリペアドステートメントを実行する。<br>
 * ・更新系SQLの場合        → executeSql()<br>
 * ・集約結果取得の場合     → selectCaluculateFirst()<br>
 * ・単一項目取得の場合     → selectFirstData()<br>
 * ・１行取得の場合         → selectFirstRow()<br>
 * ・key-value取得の場合    → selectKeyValueData()<br>
 * ・複数項目取得の場合     → selectArrayData()<br>
 * ・ページ制御取得の場合   → selectPageData()<br>
 * ・更新系ストアドプロシージャの場合   → executeProcedure()<br>
 *
 * @category Item
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.2.6   No.17_086 発注支援機能改修(s-822) 単一データ取得結果がnullの場合AspitNoRecordExceptionとするように修正 by 吉村
 * @version  Rev 19.3.20  サンプルプログラムの実装 bindParameterInfoList()の追加 by 吉村
 * @version  Rev 19.6.27  executeProcedure()の追加 by 松尾
 * @version  Rev 20.5.25  No.131 PHP発注画面への「お気に入り」機能と「単価」列の追加（s-1061） by 松尾
 */
class AspitStatement
{
    /** @var PDOStatement プリペアドステートメント。 */
    private $stmt = '';
    /** @var AspitLogger ロガー。 */
    private $logger;
    /** @var AspitItem Aspit基盤情報。 */
    private $info;
    /** @var array parameters バインドされたパラメータ。 */
    private $parameters = [];

    /**
     * コンストラクタ。
     *
     * @param PDOStatement $stmt プリペアドステートメント。
     * @param AspitItem    $info Aspit基盤情報。
     */
    public function __construct(PDOStatement $stmt, AspitItem $info)
    {
        $this->stmt = $stmt;
        $this->logger = $info->getLogger();
        $this->info = $info;
    }

    /**
     * デストラクタ。
     */
    function __destruct()
    {
        $this->stmt = NULL;
    }

    /**
     * ブールデータ型の値をパラメータにバインドする。
     *
     * @param string $parameter パラメータ名。
     * @param bool   $value     パラメータにバインドする値。
     * @return bool 成否
     */
    public function bindBoolValue(string $parameter, bool $value): bool
    {
        $this->addParameter($parameter, $value);
        return $this->stmt->bindValue($parameter, $value, PDO::PARAM_BOOL);
    }

    /**
     * 文字列データ型の値をパラメータにバインドする。
     *
     * @param string $parameter パラメータ名。
     * @param string $value     パラメータにバインドする値。
     * @return bool 成否
     */
    public function bindStrValue(string $parameter, string $value): bool
    {
        $this->addParameter($parameter, $value);
        return $this->stmt->bindValue($parameter, $value, PDO::PARAM_STR);
    }

    /**
     * 整数データ型の値をパラメータにバインドする。
     *
     * @param string $parameter パラメータ名。
     * @param mixed  $value     パラメータにバインドする値。
     * @return bool 成否
     * @throws AspitDatabaseArgumentException $valueがintの範囲（±約900京）内の整数でない場合
     */
    public function bindIntValue(string $parameter, $value): bool
    {
        if (is_int($value)) {
            $intValue = $value;
        } else {
            if (!is_numeric($value)) {
                throw new AspitDatabaseArgumentException($value);
            }
            $intValue = (int)$value;
            if (is_float($value)) {
                $floatValue = $value;
            } else {
                $floatValue = (float)$value;
            }
            if ($floatValue < PHP_INT_MIN || $floatValue > PHP_INT_MAX || ($intValue > 0 && $floatValue < 0) || ($intValue < 0 && $floatValue > 0)) {
                //範囲外
                throw new AspitDatabaseArgumentException($value);
            }
            $diff = abs($floatValue - $intValue);
            if (($diff - floor($diff)) > 0) {
                //小数部アリ
                throw new AspitDatabaseArgumentException($value);
            }
        }
        $this->addParameter($parameter, $intValue);
        return $this->stmt->bindValue($parameter, $intValue, PDO::PARAM_INT);
    }

    /**
     * 小数を含む数値データ型の値をパラメータにバインドする。
     *
     * ※小数を含む数値の場合、PDO::PARAM_STRが妥当。
     *
     * @param string $parameter パラメータ名。
     * @param string $value     パラメータにバインドする値。
     * @return bool 成否
     * @throws AspitDatabaseArgumentException $valueが数値でない場合
     */
    public function bindDecValue(string $parameter, string $value): bool
    {
        if (!is_numeric($value)) {
            throw new AspitDatabaseArgumentException($value);
        }
        $this->addParameter($parameter, $value);
        return $this->stmt->bindValue($parameter, $value, PDO::PARAM_STR);
    }

    /**
     * ParameterInfoListを渡して、パラメータを一括でバインドする。
     *
     * @param ParameterInfoList $parameterInfoList パラメータ情報
     */
    public function bindParameterInfoList(ParameterInfoList $parameterInfoList)
    {
        foreach ($parameterInfoList->getParameterInfoList() as $parameterInfo) {
            switch ($parameterInfo['type']) {
                case AspitStatementForBatch::PARAM_TYPE_BIT:
                    $this->bindBoolValue($parameterInfo['name'], $parameterInfo['value']);
                    break;
                case AspitStatementForBatch::PARAM_TYPE_DECIMAL:
                    try {
                        $this->bindDecValue($parameterInfo['name'], $parameterInfo['value']);
                    } catch (AspitDatabaseArgumentException $ignore) {
                        //起きえない
                    }
                    break;
                case AspitStatementForBatch::PARAM_TYPE_INT:
                    try {
                        $this->bindIntValue($parameterInfo['name'], $parameterInfo['value']);
                    } catch (AspitDatabaseArgumentException $ignore) {
                        //起きえない
                    }
                    break;
                case AspitStatementForBatch::PARAM_TYPE_NVARCHAR:
                    $this->bindStrValue($parameterInfo['name'], $parameterInfo['value']);
                    break;
            }
        }
    }

    /**
     * バインドされたパラメータへの追加処理。
     *
     * @param string $parameter パラメータ名。
     * @param mixed  $value     パラメータにバインドする値。
     */
    private function addParameter(string $parameter, $value)
    {
        $key = ((strpos($parameter, ':') === 0) ? '' : ':') . $parameter;
        $this->parameters[$key] = (is_int($value) ? $value : '\'' . $value . '\'');
    }


    /**
     * プリペアドステートメントを実行する（更新系SQL用）。
     *
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function executeSql(): int
    {
        $this->logger->sqlTrace($this->stmt->queryString, $this->parameters);
        try {
            if ($this->stmt->execute()) {
                //成功
                return $this->stmt->rowCount();
            } else {
                //PDO::ERRMODE_EXCEPTIONのため、こちらには来ないでPDOExceptionとなる
                throw new AspitDatabaseException('PDOStatement::execute失敗：' . implode(",", $this->stmt->errorInfo()));
            }
        } catch (PDOException $e) {
            $this->logger->sqlError($this->stmt->queryString, $this->parameters, $e);
            $this->insertLErrorInfoF($e);
            throw new AspitPDOException($e);
        }
    }

    /**
     * ストアドプロシージャを実行する（更新系プロシージャ用）。
     *
     * MEMO：参照系プロシージャについてはRev19.6.27時点では保留
     *
     * @param string $procedureName プロシージャ名（デバッグログ用）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function executeProcedure(string $procedureName)
    {
        $this->logger->sqlTrace($this->stmt->queryString, $this->parameters);
        $rowCount = 1;
        try {
            if ($this->stmt->execute()) {
                do {
                    $rowCount++;
                } while ($this->stmt->nextRowset());
            } else {
                //PDO::ERRMODE_EXCEPTIONのため、こちらには来ないでPDOExceptionとなる
                throw new AspitDatabaseException('PDOStatement::execute失敗：' . implode(",", $this->stmt->errorInfo()));
            }
        } catch (PDOException $e) {
            $this->logger->sqlError($this->stmt->queryString, $this->parameters, $e);
            $this->insertLErrorInfoF($e);
            $this->logger->debug("{$procedureName}:プロシージャ内部エラー：{$rowCount} 個目のSQLでエラー");
            throw new AspitPDOException($e);
        }
    }

    /**
     * プリペアドステートメントを実行する（存在チェック用）。
     *
     * @return bool レコード有無。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistData(): bool
    {
        $this->logger->sqlTrace($this->stmt->queryString, $this->parameters);
        try {
            if ($this->stmt->execute()) {
                //成功
                if ($this->stmt->fetch(PDO::FETCH_NUM) !== FALSE) {
                    return TRUE;
                } else {
                    return FALSE;
                }
            } else {
                //PDO::ERRMODE_EXCEPTIONのため、こちらには来ないでPDOExceptionとなる
                throw new AspitDatabaseException('PDOStatement::execute失敗：' . implode(",", $this->stmt->errorInfo()));
            }
        } catch (PDOException $e) {
            $this->logger->sqlError($this->stmt->queryString, $this->parameters, $e);
            $this->insertLErrorInfoF($e);
            throw new AspitPDOException($e);
        }
    }

    /**
     * プリペアドステートメントを実行する（数値型単一項目取得用）。
     *
     * COUNT(*)のような集約関数の結果取得を想定。
     *
     * @return int 取得した項目。
     * @throws AspitNoRecordException レコードなし時。null時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectCaluculateFirst(): int
    {
        $this->logger->sqlTrace($this->stmt->queryString, $this->parameters);
        try {
            if ($this->stmt->execute()) {
                //成功
                $result = $this->stmt->fetchColumn();
                if ($result !== FALSE) {
                    if (!is_null($result)) {
                        return (int)$result;
                    } else {
                        throw new AspitNoRecordException();
                    }
                } else {
                    throw new AspitNoRecordException();
                }
            } else {
                //PDO::ERRMODE_EXCEPTIONのため、こちらには来ないでPDOExceptionとなる
                throw new AspitDatabaseException('PDOStatement::execute失敗：' . implode(",", $this->stmt->errorInfo()));
            }
        } catch (PDOException $e) {
            $this->logger->sqlError($this->stmt->queryString, $this->parameters, $e);
            $this->insertLErrorInfoF($e);
            throw new AspitPDOException($e);
        }
    }

    /**
     * プリペアドステートメントを実行する（単一項目取得用）。
     *
     * @return string 取得した項目。
     * @throws AspitNoRecordException レコードなし時。null時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectFirstData(): string
    {
        $this->logger->sqlTrace($this->stmt->queryString, $this->parameters);
        try {
            if ($this->stmt->execute()) {
                //成功
                $row = $this->stmt->fetch(PDO::FETCH_NUM);
                if ($row !== FALSE) {
                    if (!is_null($row[0])) {
                        return $row[0];
                    } else {
                        throw new AspitNoRecordException();
                    }
                } else {
                    throw new AspitNoRecordException();
                }
            } else {
                //PDO::ERRMODE_EXCEPTIONのため、こちらには来ないでPDOExceptionとなる
                throw new AspitDatabaseException('PDOStatement::execute失敗：' . implode(",", $this->stmt->errorInfo()));
            }
        } catch (PDOException $e) {
            $this->logger->sqlError($this->stmt->queryString, $this->parameters, $e);
            $this->insertLErrorInfoF($e);
            throw new AspitPDOException($e);
        }
    }

    /**
     * プリペアドステートメントを実行する（１行の全項目取得用）。
     *
     * @return array 取得した[項目名 => 値]形式の１次元配列。
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectFirstRow(): array
    {
        $this->logger->sqlTrace($this->stmt->queryString, $this->parameters);
        try {
            if ($this->stmt->execute()) {
                //成功
                $row = $this->stmt->fetch(PDO::FETCH_ASSOC);
                if ($row !== FALSE) {
                    return $row;
                } else {
                    throw new AspitNoRecordException();
                }
            } else {
                //PDO::ERRMODE_EXCEPTIONのため、こちらには来ないでPDOExceptionとなる
                throw new AspitDatabaseException('PDOStatement::execute失敗：' . implode(",", $this->stmt->errorInfo()));
            }
        } catch (PDOException $e) {
            $this->logger->sqlError($this->stmt->queryString, $this->parameters, $e);
            $this->insertLErrorInfoF($e);
            throw new AspitPDOException($e);
        }
    }

    /**
     * プリペアドステートメントを実行する（１項目の全行取得用）。
     *
     * @return array 取得した[行INDEX => 値]形式の１次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectFirstCol(): array
    {
        $this->logger->sqlTrace($this->stmt->queryString, $this->parameters);
        try {
            if ($this->stmt->execute()) {
                //成功
                return $this->stmt->fetchAll(PDO::FETCH_COLUMN);
            } else {
                //PDO::ERRMODE_EXCEPTIONのため、こちらには来ないでPDOExceptionとなる
                throw new AspitDatabaseException('PDOStatement::execute失敗：' . implode(",", $this->stmt->errorInfo()));
            }
        } catch (PDOException $e) {
            $this->logger->sqlError($this->stmt->queryString, $this->parameters, $e);
            $this->insertLErrorInfoF($e);
            throw new AspitPDOException($e);
        }
    }

    /**
     * プリペアドステートメントを実行する（key-value取得用）。
     *
     * SELECT句の取得項目がちょうど2個の場合のみ、使用可能。
     * 1項目目がkey、2項目目がvalue。
     * keyが重複している場合，最後に見つかった値が優先。
     *
     * @return array 取得した[key => value]形式の１次元配列。
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKeyValueData(): array
    {
        $this->logger->sqlTrace($this->stmt->queryString, $this->parameters);
        try {
            if ($this->stmt->execute()) {
                //成功
                return $this->stmt->fetchAll(PDO::FETCH_KEY_PAIR);
            } else {
                //PDO::ERRMODE_EXCEPTIONのため、こちらには来ないでPDOExceptionとなる
                throw new AspitDatabaseException('PDOStatement::execute失敗：' . implode(",", $this->stmt->errorInfo()));
            }
        } catch (PDOException $e) {
            $this->logger->sqlError($this->stmt->queryString, $this->parameters, $e);
            $this->insertLErrorInfoF($e);
            throw new AspitPDOException($e);
        }
    }

    /**
     * プリペアドステートメントを実行する（複数項目取得用）。
     *
     * @return array 取得した[項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectArrayData(): array
    {
        $this->logger->sqlTrace($this->stmt->queryString, $this->parameters);
        try {
            if ($this->stmt->execute()) {
                //成功
                return $this->stmt->fetchAll(PDO::FETCH_ASSOC);
            } else {
                //PDO::ERRMODE_EXCEPTIONのため、こちらには来ないでPDOExceptionとなる
                throw new AspitDatabaseException('PDOStatement::execute失敗：' . implode(",", $this->stmt->errorInfo()));
            }
        } catch (PDOException $e) {
            $this->logger->sqlError($this->stmt->queryString, $this->parameters, $e);
            $this->insertLErrorInfoF($e);
            throw new AspitPDOException($e);
        }
    }

    /**
     * プリペアドステートメントを実行する（ページ制御取得用）。
     *
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageData(PagingItem $pagingData): PagingItem
    {
        $this->logger->sqlTrace($this->stmt->queryString, $this->parameters);
        try {
            if ($this->stmt->execute()) {
                //成功
                $rowNumberFrom = $pagingData->rowNumberFrom();
                $rowNumberTo = $pagingData->rowNumberTo();
                $total = 0;
                $data = [];
                while ($row = $this->stmt->fetch(PDO::FETCH_ASSOC)) {
                    $total++;
                    if ($rowNumberFrom <= $total && $total <= $rowNumberTo) {
                        $data[] = $row;
                    }
                }
                $pagingData->total = $total;
                $pagingData->data = $data;
                return $pagingData;
            } else {
                //PDO::ERRMODE_EXCEPTIONのため、こちらには来ないでPDOExceptionとなる
                throw new AspitDatabaseException('PDOStatement::execute失敗：' . implode(",", $this->stmt->errorInfo()));
            }
        } catch (PDOException $e) {
            $this->logger->sqlError($this->stmt->queryString, $this->parameters, $e);
            $this->insertLErrorInfoF($e);
            throw new AspitPDOException($e);
        }
    }

    /**
     * プリペアドステートメントを実行する（ページ制御取得用）。
     * ※現在ページが最大ページを超えていた場合、ページ遷移をキャンセルする考慮の追加版。
     *   ページ遷移と同時に明細件数が変化する機能からの利用を想定。
     *
     * @param PagingItem $pagingData ページネーション用
     * @param int $beforePage       前回ページ
     * @return PagingItem
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageDataForVariable(PagingItem $pagingData, int $beforePage): PagingItem
    {
        $this->logger->sqlTrace($this->stmt->queryString, $this->parameters);
        try {
            if ($this->stmt->execute()) {
                //成功
                $temp = [];
                while ($row = $this->stmt->fetch(PDO::FETCH_ASSOC)) {
                    $temp[] = $row;
                }
                $pagingData->total = count($temp);
                //現在ページが最大ページを超えている場合、ページ遷移をキャンセルする
                if ($pagingData->maxpage < $pagingData->page) {
                    $pagingData->page = $beforePage;
                }
                $rowNumberFrom = $pagingData->rowNumberFrom();
                $rowNumberTo = $pagingData->rowNumberTo();
                $total = 0;
                $data = [];
                foreach($temp as $row){
                    $total++;
                    if ($rowNumberFrom <= $total && $total <= $rowNumberTo) {
                        $data[] = $row;
                    }
                }
                $pagingData->data = $data;
                return $pagingData;
            } else {
                //PDO::ERRMODE_EXCEPTIONのため、こちらには来ないでPDOExceptionとなる
                throw new AspitDatabaseException('PDOStatement::execute失敗：' . implode(",", $this->stmt->errorInfo()));
            }
        } catch (PDOException $e) {
            $this->logger->sqlError($this->stmt->queryString, $this->parameters, $e);
            $this->insertLErrorInfoF($e);
            throw new AspitPDOException($e);
        }
    }

    /**
     * ラップしているPDOStatementを返却する。
     *
     * ※通常はこのメソッドを使用を避けること。
     *
     * @return PDOStatement
     */
    public function getPDOStatement(): PDOStatement
    {
        return $this->stmt;
    }

    /**
     * [L_エラー情報F]へのエラー情報登録処理。
     *
     * ※別トランザクションとするため、自前でPDOオブジェクトを再度生成して登録する。
     *
     * @param PDOException $e 発生例外。
     */
    private function insertLErrorInfoF(PDOException $e)
    {
        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
        $place = basename($backtrace[1]['file']) . ':' . $backtrace[1]['line'];
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_エラー情報F] 
([エラー区分]
,[エラーコード]
,[エラー詳細]
,[エラーソース]
,[発生個所]
,[サーバー名]
,[ログオン企業CD]
,[ログオンユーザID]
,[ログオン利用者区分]
,[管理者ユーザID]
,[クライアントIP]
,[SESSIONID]
,[プログラムID]
,[利用者区分]
,[企業CD]
,[店舗CD]
) VALUES 
(2
,CONVERT(NUMERIC, :errorCode)
,CONVERT(VARCHAR(400), :errorDetail)
,CONVERT(VARCHAR(100), :errorSource)
,CONVERT(VARCHAR(100), :place)
,CONVERT(VARCHAR(20), :serverName)
,CONVERT(NUMERIC, :AspitComCode)
,CONVERT(VARCHAR(8), :AspitUserId)
,CONVERT(NUMERIC, :AspitUserType)
,CONVERT(VARCHAR(8), :AdminUserId)
,CONVERT(VARCHAR(20), :ClientIp)
,CONVERT(VARCHAR(20), :AspitID)
,CONVERT(VARCHAR(8), :ProgramId)
,CONVERT(NUMERIC, :WorkUserType)
,CONVERT(NUMERIC, :WorkComCode)
,CONVERT(NUMERIC, :WorkBrcCode)
)
SQL;
        $aspitSession = $this->info->getAspitSession();
        $errorCode = $e->getCode();
        $errorDetail = $e->getMessage();
        if (!ctype_digit($errorCode)) {
            $errorDetail = $errorCode . ':' . $errorDetail;
            $errorCode = 0;
        }
        $parameters = [
            ':errorCode'     => $errorCode,
            ':errorDetail'   => $errorDetail,
            ':errorSource'   => get_class($e),
            ':place'         => $place,
            ':serverName'    => gethostname(),
            ':AspitComCode'  => $aspitSession->logonComCode(),
            ':AspitUserId'   => $aspitSession->logonUserId(),
            ':AspitUserType' => $aspitSession->logonUserType(),
            ':AdminUserId'   => $aspitSession->adminUserId(),
            ':ClientIp'      => env('REMOTE_ADDR'),
            ':AspitID'       => $aspitSession->aspitId(),
            ':ProgramId'     => $this->info->getProgramId(),
            ':WorkUserType'  => $aspitSession->workUserType(),
            ':WorkComCode'   => $aspitSession->workComCode(),
            ':WorkBrcCode'   => $aspitSession->workBrcCode(),
        ];
        $traceParameters = array_map(function ($value) {
            return "'" . str_replace("'", "''", $value) . "'";
        }, $parameters);

        //SQL発行
        try {
            $info = ConnectionNo::getConnectionInformation(ConnectionNo::STANDARD);
            $pdo = new PDO($info['dsn'], $info['user'], $info['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_SILENT]);
            $stmt = $pdo->prepare($sql);
            if ($stmt->execute($parameters)) {
                $this->logger->sqlTrace($sql, $traceParameters);
            } else {
                $this->logger->sqlError($sql, $traceParameters, null);
            }
            $stmt = NULL;
            $pdo = NULL;
        } catch (Exception $e) {
            //ignore
        }
    }
}
