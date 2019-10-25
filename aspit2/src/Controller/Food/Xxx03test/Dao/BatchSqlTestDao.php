<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「[Z_バッチ実行SQL]のテスト」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.10.22 No.99_999 ＮＮＮ 新規作成 by 吉村
 */
class BatchSqlTestDao extends BaseAspitFoodDao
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
     * [Z_プロトタイプ用]に対する検索条件を使用したワークデータ作成処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件
     *                               [
     *                               'protoCodeFrom'   =>'コード(FROM)',
     *                               'protoCodeTo'     =>'コード(TO)',
     *                               'protoCodeList'   =>'コード(複数)',
     *                               'protoCodeMethod' =>'コード(指定方法)',
     *                               ]
     * @return void
     * @throws AspitException DBエラー発生時
     */
    public function insertWorkBySearchCriteria(string $createDateTime, array $criteria)
    {
        // ワークテーブル内のデータ事前削除
        $this->logger->debug('BatchSqlTestDao->deleteWorkByKey：ワークテーブル内のデータ事前削除');
        $this->deleteWorkByKey($createDateTime);
        // 検索結果を全てワークテーブルに登録
        $this->logger->debug('BatchSqlTestDao->insertWorkByCriteria：検索結果を全てワークテーブルに登録');
        $this->insertWorkByCriteria($createDateTime, $criteria);
        // ワークテーブルの行番号を更新
        $this->logger->debug('BatchSqlTestDao->updateWorkRowNumber：ワークテーブルの行番号を更新');
        $this->updateWorkRowNumber($createDateTime);
    }

    //region ワークデータ作成用privateメソッド

    /**
     * [WZ_PHPプロトタイプ用]レコード削除処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteWorkByKey(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WZ_PHPプロトタイプ用]
 WHERE [dbo].[WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [dbo].[WZ_PHPプロトタイプ用].[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [Z_プロトタイプ用]に対する検索条件を使用した[WZ_PHPプロトタイプ用]レコード登録処理
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件
     *                               [
     *                               'protoCodeFrom'   =>'コード(FROM)',
     *                               'protoCodeTo'     =>'コード(TO)',
     *                               'protoCodeList'   =>'コード(複数)',
     *                               'protoCodeMethod' =>'コード(指定方法)',
     *                               ]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        $stmt = $this->getStmt_insertWorkByCriteria($createDateTime, $criteria);
        //INSERT実行
        return $stmt->executeSql();
    }


    /**
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件
     *                               [
     *                               'protoCodeFrom'   =>'コード(FROM)',
     *                               'protoCodeTo'     =>'コード(TO)',
     *                               'protoCodeList'   =>'コード(複数)',
     *                               'protoCodeMethod' =>'コード(指定方法)',
     *                               ]
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql_ForInsertWorkBySearchCriteria(string $createDateTime, array $criteria): string
    {
        $stmt = $this->getStmt_insertWorkByCriteria($createDateTime, $criteria);
        $zBatchSqlDao = new ZBatchSqlDao($this->info);
        return $zBatchSqlDao->insertBatchSql($this->programId, $stmt);
    }

    /**
     * insertWorkByCriteria()用のステートメントを返却する。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件
     *                               [
     *                               'protoCodeFrom'   =>'コード(FROM)',
     *                               'protoCodeTo'     =>'コード(TO)',
     *                               'protoCodeList'   =>'コード(複数)',
     *                               'protoCodeMethod' =>'コード(指定方法)',
     *                               ]
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkByCriteria(string $createDateTime, array $criteria): AspitStatementForBatch
    {
        $protoCodeList = [];
        if ($criteria['protoCodeMethod'] === CodeMethod::MULTIPLE) {
            if ($this->notEmpty($criteria['protoCodeList'])) {
                $protoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['protoCodeList']));
            }
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WZ_PHPプロトタイプ用] 
([作成日時]
,[AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
) 
SELECT
 :createDateTime AS [作成日時]
,:aspitID AS [AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [Z_プロトタイプ用] WITH(NOLOCK)
 WHERE 1 = 1
SQL;
        switch ($criteria['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [プロトタイプCD] = :protoCodeFrom';
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($protoCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($protoCodeList); $idx++) {
                        $parameterList[] = ':protoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    }
                    $sql .= ' AND [プロトタイプCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [プロトタイプCD] LIKE :protoCodeLike';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [プロトタイプCD] >= :protoCodeFrom';
                }
                if ($this->notEmpty($criteria['protoCodeTo'])) {
                    $sql .= ' AND [プロトタイプCD] <= :protoCodeTo';
                }
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepareForBatch($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        switch ($criteria['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $stmt->bindIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($protoCodeList) {
                    for ($idx = 0; $idx < count($protoCodeList); $idx++) {
                        $parameter = ':protoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $stmt->bindIntValue($parameter, $protoCodeList[$idx]);
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $protoCodeLike = $this->formatToForwardMatch($criteria['protoCodeFrom']);
                    $stmt->bindStrValue('protoCodeLike', $protoCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $stmt->bindIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                if ($this->notEmpty($criteria['protoCodeTo'])) {
                    $stmt->bindIntValue('protoCodeTo', $criteria['protoCodeTo']);
                }
                break;
        }
        return $stmt;
    }


    /**
     * [WZ_PHPプロトタイプ用]行番号の更新処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WZ_PHPプロトタイプ用].[作成日時]
,[WZ_PHPプロトタイプ用].[AspitID]
,[WZ_PHPプロトタイプ用].[プロトタイプCD]
,ROW_NUMBER() OVER 
(ORDER BY
 [WZ_PHPプロトタイプ用].[プロトタイプCD]
) AS 行番号
 FROM [WZ_PHPプロトタイプ用]
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitID
) AS TMP
 WHERE TMP.[作成日時] = [WZ_PHPプロトタイプ用].[作成日時]
 AND TMP.[AspitID] = [WZ_PHPプロトタイプ用].[AspitID]
 AND TMP.[プロトタイプCD] = [WZ_PHPプロトタイプ用].[プロトタイプCD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }
    //endregion


    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectWorkPagingItem(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //集約結果取得
        $pagingData->total = $stmt->selectCaluculateFirst();
        $stmt = NULL;

        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
,[行番号]
,[削除フラグ]
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $pagingData->data = $stmt->selectArrayData();
        $stmt = NULL;

        return $pagingData;
    }
}
