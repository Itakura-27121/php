<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Fcseikyu\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\WZOperationMonitorHistoryDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\Fcseikyu\SeikyuMeisaiKubun;
use App\Common\Enum\Food\Fcseikyu\TaxRateKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;


/**
 * 「FC請求処理」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.6.26  V2A9-72 FC請求の適格請求書対応（s-1017） 新規作成 by 吉村
 */
class Tof030Dao extends BaseAspitFoodDao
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

    //region indexでの利用メソッド群

    /**
     * FCジー企業リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistFcSeeKigyoList(array $criteria): bool
    {
        $dao = new SelectboxKigyoDao($this->info);
        return $dao->selectExistList($criteria);
    }
    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime [WO_FC請求処理2023].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WO_FC請求処理2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WO_FC請求処理2023]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     * @param string $createDateTime [WO_FC請求処理2023].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WO_FC請求処理2023] (
 [作成日時]
,[AspitID]
,[請求元企業CD]
,[ユーザID]
,[請求年月]
,[請求対象年月日F]
,[請求対象年月日T]
,[請求先企業CD]
,[請求先企業名称]
,[店舗件数]
,[請求額]
,[買掛締ﾌﾗｸﾞ]
,[処理ｽﾃｰﾀｽ]
,[処理対象ﾌﾗｸﾞ]
,[請求書番号]
,[請求書区分]
,[締区分]
,[請求書発行]
,[請求書出力方法]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,マスタ.[企業CD] AS [請求元企業CD]
,:userId AS [ユーザID]
,マスタ.[請求年月]
,マスタ.[請求対象年月日F]
,マスタ.[請求対象年月日T]
,マスタ.[FCｵｰﾅｰ企業CD] AS [請求先企業CD]
,CASE WHEN マスタ.[請求書名称] > '' THEN マスタ.[請求書名称] ELSE [M_企業].[企業名称] END AS [請求先企業名称]
,(SELECT COUNT(*) FROM [M_店舗] WITH(NOLOCK)
  WHERE (([M_店舗].[FCｻﾞｰ企業CD] = マスタ.[企業CD] AND [M_店舗].[企業CD] = マスタ.[FCｵｰﾅｰ企業CD])
      OR ([M_店舗].[企業CD] = マスタ.[企業CD] AND [M_店舗].[FCｵｰﾅｰ企業CD] = マスタ.[FCｵｰﾅｰ企業CD])
        )
    AND [M_店舗].[真FC区分] = 1
 ) AS [店舗件数]
,ISNULL([O_FC請求書2023].[今回請求額合計], 0) AS [請求額]
,CASE WHEN EXISTS
(SELECT * FROM [S_買掛締F] WITH(NOLOCK)
 WHERE [S_買掛締F].[企業CD] = マスタ.[企業CD]
 AND [S_買掛締F].[買掛締年月日] = マスタ.[請求対象年月日T]
)
 OR EXISTS
(SELECT * FROM [S_FC買掛締F] WITH(NOLOCK)
 WHERE [S_FC買掛締F].[FCｵｰﾅｰ企業CD] = マスタ.[FCｵｰﾅｰ企業CD]
 AND [S_FC買掛締F].[企業CD] = マスタ.[企業CD]
 AND [S_FC買掛締F].[買掛締年月日] = マスタ.[請求対象年月日T]
)
 THEN 1
 ELSE 0
 END AS [買掛締ﾌﾗｸﾞ]
,0 AS [処理ｽﾃｰﾀｽ]
,0 AS [処理対象ﾌﾗｸﾞ]
,ISNULL([O_FC請求書2023].[請求書番号], 0) AS [請求書番号]
,ISNULL([O_FC請求書2023].[請求書区分], 0) AS [請求書区分]
,CASE WHEN (SELECT MAX([請求締日]) FROM [O_FC請求書2023] WITH(NOLOCK) WHERE [O_FC請求書2023].[企業CD] = マスタ.[企業CD] AND [O_FC請求書2023].[FCｵｰﾅｰ企業CD] = マスタ.[FCｵｰﾅｰ企業CD]) > マスタ.[請求対象年月日T]
 THEN 1
 ELSE ISNULL([O_FC請求書2023].[締区分], 0)
 END AS [締区分]
,ISNULL([O_FC請求書2023].[発行区分], 0) AS [請求書発行]
,マスタ.[請求書出力方法]
 FROM (
SELECT
 [企業CD]
,[FCｵｰﾅｰ企業CD]
,[請求書名称]
,[締日]
,[請求書出力方法]
,:nengetsu_1 AS [請求年月]
,dbo.fn_Get月度開始日(:nengetsu_2, [締日], 1) AS [請求対象年月日F]
,:nengetsu_3 + '/' + FORMAT([締日], '00') AS [請求対象年月日T]
 FROM [M_FC管理2023] WITH(NOLOCK)
) AS マスタ
 LEFT JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = マスタ.[FCｵｰﾅｰ企業CD]
 LEFT JOIN [O_FC請求書2023] WITH(NOLOCK)
 ON [O_FC請求書2023].[企業CD] = マスタ.[企業CD]
 AND [O_FC請求書2023].[FCｵｰﾅｰ企業CD] = マスタ.[FCｵｰﾅｰ企業CD]
 AND [O_FC請求書2023].[請求締日] = マスタ.[請求対象年月日T]
 WHERE マスタ.[企業CD] = :workComCode

SQL;
        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $aspitSession->aspitId());
        $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
        $parameterInfoList->addStrValue('nengetsu_1', $criteria['nengetsu']);
        $parameterInfoList->addStrValue('nengetsu_2', $criteria['nengetsu']);
        $parameterInfoList->addStrValue('nengetsu_3', $criteria['nengetsu']);
        $parameterInfoList->addIntValue('workComCode', $aspitSession->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // FCジー企業
        //--------------------
        if (in_array('0', $criteria['kigyo'])) {
            //全ての企業
        } else {
            $parameterList = [];
            for ($idx = 0; $idx < count($criteria['kigyo']); $idx++) {
                $parameter = 'kigyoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $criteria['kigyo'][$idx]);
            }
            $sql .= ' AND マスタ.[FCｵｰﾅｰ企業CD] IN (' . implode(',', $parameterList) . ')';
        }

        //--------------------
        // 抽出対象
        //--------------------
        $list = [];
        if ($criteria['never']) {
            //未実行
            $list[] = '[O_FC請求書2023].[請求書番号] IS NULL';
        }
        if ($criteria['notConfirmed']) {
            //未確定
            $list[] = '[O_FC請求書2023].[締区分] = 0';
        }
        if ($criteria['confirmed']) {
            //確定済み
            $list[] = '[O_FC請求書2023].[締区分] = 1';
        }
        if ($this->notEmpty($list)) {
            $sql .= ' AND (' . implode(' OR ', $list) . ')';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WO_FC請求処理2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求処理2023] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [作成日時]
,[AspitID]
,[請求先企業CD]
,[請求書区分]
,ROW_NUMBER() OVER (ORDER BY [請求先企業CD],[請求書区分]) AS 行番号
 FROM [WO_FC請求処理2023]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WO_FC請求処理2023].[作成日時]
 AND TMP.[AspitID] = [WO_FC請求処理2023].[AspitID]
 AND TMP.[請求先企業CD] = [WO_FC請求処理2023].[請求先企業CD]
 AND TMP.[請求書区分] = [WO_FC請求処理2023].[請求書区分]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * @param string $createDateTime [WO_FC請求処理2023].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        if ($requestData['allToggle']) {
            //SQL構築（全件選択または、全件選択解除）
            $sql = <<<SQL
UPDATE [WO_FC請求処理2023] SET
 [処理対象ﾌﾗｸﾞ] = :targetFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [買掛締ﾌﾗｸﾞ] = 1
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindBoolValue('targetFlag', ($requestData['allToggle'] === 'on'));
            //更新処理
            $stmt->executeSql();
        } else {
            //SQL構築（通常の[処理対象ﾌﾗｸﾞ]更新）
            $sql = <<<SQL
UPDATE [WO_FC請求処理2023] SET
 [処理対象ﾌﾗｸﾞ] = :targetFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [買掛締ﾌﾗｸﾞ] = 1
 AND [行番号] = :rowNumber
SQL;
            $rowNumberList = range($requestData['rowNumberFrom'], $requestData['rowNumberTo']);
            foreach ($rowNumberList as $rowNumber) {
                if (array_key_exists('targetFlagExist_' . $rowNumber, $requestData)) {
                    $requestData += ['targetFlag_' . $rowNumber => 0];
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('rowNumber', $rowNumber);
                    $stmt->bindBoolValue('targetFlag', ($requestData['targetFlag_' . $rowNumber] === '1'));
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WO_FC請求処理2023]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WO_FC請求処理2023].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WO_FC請求処理2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [請求元企業CD]
,[ユーザID]
,[請求年月]
,[請求対象年月日F]
,[請求対象年月日T]
,[請求先企業CD]
,[請求先企業名称]
,[店舗件数]
,[請求額]
,[買掛締ﾌﾗｸﾞ]
,[処理ｽﾃｰﾀｽ]
,[処理対象ﾌﾗｸﾞ]
,[請求書番号]
,[請求書区分]
,[締区分]
,[請求書発行]
,[行番号]
,CASE [請求書区分] WHEN 1 THEN '一括' WHEN 2 THEN '仕入分' WHEN 3 THEN 'その他' ELSE '' END AS 請求書区分名称
 FROM [WO_FC請求処理2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();
        //請求先企業CDでグループ化
        $pagingData->data = array_values(array_reduce($data, function (array $carry, array $item) {
            $kigyoCode = $item['請求先企業CD'];
            if (array_key_exists($kigyoCode, $carry)) {
                $carry[$kigyoCode]['分割'] = $item;
            } else {
                $carry[$kigyoCode] = $item;
                $carry[$kigyoCode]['分割'] = [];
            }
            return $carry;
        }, []));
        return $pagingData;
    }
    //endregion

    //region 請求処理バッチ起動での利用メソッド群
    /**
     * 請求処理実行前に、ワークを更新する処理
     *
     * ○請求処理済みレコードの場合
     * ・[請求書区分]=2(仕入分)の場合、同一の[請求先企業CD]について、[処理対象ﾌﾗｸﾞ]を立てる
     *
     * ○新規請求処理レコードの場合
     * ・[請求書出力方法]=2(仕入分とその他を分割して出力)の場合、[請求書区分]=3(その他)のレコードを複写登録
     * ・[請求書出力方法]に応じて、[請求書区分]を1(一括)または2(仕入分)に更新
     *
     * @param string $createDateTime [WO_FC請求処理2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWork_ForKickExeTop030(string $createDateTime)
    {
        //SQL構築([請求書区分]=2(仕入分)の場合、同一の[請求先企業CD]について、[処理対象ﾌﾗｸﾞ]を立てる)
        $sql = <<<SQL
UPDATE [WO_FC請求処理2023] SET
 [処理対象ﾌﾗｸﾞ] = 1
 WHERE EXISTS
(SELECT * FROM [WO_FC請求処理2023] AS TMP
 WHERE TMP.[作成日時] = :createDateTime
 AND TMP.[AspitID] = :aspitId
 AND TMP.[処理対象ﾌﾗｸﾞ] = 1
 AND TMP.[請求書区分] = 2
 AND [WO_FC請求処理2023].[作成日時] = TMP.[作成日時]
 AND [WO_FC請求処理2023].[AspitID] = TMP.[AspitID]
 AND [WO_FC請求処理2023].[請求先企業CD] = TMP.[請求先企業CD]
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();

        //SQL構築([請求書出力方法]=2(仕入分とその他を分割して出力)の場合、[請求書区分]=3(その他)のレコードを複写登録)
        $sql = <<<SQL
INSERT INTO [WO_FC請求処理2023]
([作成日時]
,[AspitID]
,[請求元企業CD]
,[ユーザID]
,[請求年月]
,[請求対象年月日F]
,[請求対象年月日T]
,[請求先企業CD]
,[請求先企業名称]
,[店舗件数]
,[請求額]
,[買掛締ﾌﾗｸﾞ]
,[処理ｽﾃｰﾀｽ]
,[処理対象ﾌﾗｸﾞ]
,[請求書番号]
,[請求書区分]
,[締区分]
,[請求書発行]
,[請求書出力方法]
,[行番号]
)
 SELECT
 [作成日時]
,[AspitID]
,[請求元企業CD]
,[ユーザID]
,[請求年月]
,[請求対象年月日F]
,[請求対象年月日T]
,[請求先企業CD]
,[請求先企業名称]
,[店舗件数]
,[請求額]
,[買掛締ﾌﾗｸﾞ]
,[処理ｽﾃｰﾀｽ]
,[処理対象ﾌﾗｸﾞ]
,[請求書番号]
,3 AS [請求書区分]
,[締区分]
,[請求書発行]
,[請求書出力方法]
,[行番号]
 FROM [WO_FC請求処理2023]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [処理対象ﾌﾗｸﾞ] = 1
 AND [請求書区分] = 0
 AND [請求書出力方法] = 2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //登録処理
        $stmt->executeSql();

        //SQL構築([請求書出力方法]に応じて、[請求書区分]を1(一括)または2(仕入分)に更新)
        $sql = <<<SQL
UPDATE [WO_FC請求処理2023] SET
 [請求書区分] = CASE WHEN [請求書出力方法] = 2 THEN 2 ELSE 1 END
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [処理対象ﾌﾗｸﾞ] = 1
 AND [請求書区分] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * 処理対象のリスト取得処理。
     *
     * @param string $createDateTime [WO_FC請求処理2023].[作成日時]
     * @return array 処理対象のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTargetList(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [請求書番号]
,[請求書区分]
,[請求先企業CD]
,[請求先企業名称]
,[処理ｽﾃｰﾀｽ]
,CASE [請求書区分] WHEN 1 THEN '一括' WHEN 2 THEN '仕入分' WHEN 3 THEN 'その他' ELSE '' END AS 請求書区分名称
 FROM [WO_FC請求処理2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [処理対象ﾌﾗｸﾞ] = 1
 ORDER BY
 [請求書番号]
,[請求先企業CD]
,[請求書区分]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [O_FC請求書2023]について、今回処理する請求年月より前の未確定分を強制確定
     *
     * @param string $nengetsu 今回処理対象の年月
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateOlderSeikyuShoToConfirmed(string $nengetsu): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [O_FC請求書2023] SET
 [締区分] = 1
,[ﾕｰｻﾞID] = :logonUserId
,[更新日付] = FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss')
 WHERE [企業CD] = :kigyoCode
 AND [請求締日] < :nengetsu
 AND [締区分] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('nengetsu', $nengetsu);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WZ_操作監視履歴]レコード登録処理（操作監視開始用）。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function insertWZOperationMonitorHistoryForBegin(string $createDateTime): int
    {
        $dao = new WZOperationMonitorHistoryDao($this->info);
        return $dao->insertForBegin($createDateTime);
    }

    /**
     * [WZ_操作監視履歴]レコード更新処理（操作監視終了用）。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateWZOperationMonitorHistoryForEnd(string $createDateTime): int
    {
        $dao = new WZOperationMonitorHistoryDao($this->info);
        return $dao->updateForEnd($createDateTime);
    }
    //endregion

    //region 確定/確定解除での利用メソッド群
    /**
     * 確定/確定解除の処理対象の存在チェック処理
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistConfirmTarget(array $requestData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [WO_FC請求処理2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [処理対象ﾌﾗｸﾞ] = 1
 AND [締区分] = :shimeKubun
 AND [請求書番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindBoolValue('shimeKubun', !($requestData['shimeKubun'] === '1'));
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 確定/確定解除の更新処理
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateToConfirmed(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [O_FC請求書2023] SET
 [締区分] = :shimeKubun
,[ﾕｰｻﾞID] = :logonUserId
,[更新日付] = FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss')
 WHERE EXISTS
(SELECT * FROM [WO_FC請求処理2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [処理対象ﾌﾗｸﾞ] = 1
 AND [請求書番号] > 0
 AND [O_FC請求書2023].[企業CD] = [WO_FC請求処理2023].[請求元企業CD]
 AND [O_FC請求書2023].[請求書番号] = [WO_FC請求処理2023].[請求書番号]
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindBoolValue('shimeKubun', $requestData['shimeKubun'] === '1');
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    //region 請求項目設定レイヤ関連の利用メソッド群
    /**
     * 請求項目設定レイヤのヘッダ情報取得処理
     *
     * @param string $createDateTime [WO_FC請求処理2023].[作成日時]
     * @param string $rowNumber      [WO_FC請求処理2023].[行番号]
     * @return array 請求項目設定レイヤのヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHeaderData(string $createDateTime, string $rowNumber): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [WO_FC請求処理2023].[作成日時]
,[WO_FC請求処理2023].[行番号]
,[WO_FC請求処理2023].[請求先企業名称] AS 請求書名称
,[WO_FC請求処理2023].[請求年月]
,[WO_FC請求処理2023].[請求対象年月日F]
,[WO_FC請求処理2023].[請求対象年月日T]
,[O_FC請求書2023].[企業CD]
,[O_FC請求書2023].[請求書番号]
,[O_FC請求書2023].[FCｵｰﾅｰ企業CD]
,[M_企業].[企業名称]
,[O_FC請求書2023].[請求書区分]
,CASE [O_FC請求書2023].[請求書区分] WHEN 1 THEN '一括' WHEN 2 THEN '仕入分' WHEN 3 THEN 'その他' ELSE '' END AS 請求書区分名称
,[O_FC請求書2023].[今回請求金額]
,[O_FC請求書2023].[今回請求消費税額]
,[O_FC請求書2023].[今回請求額合計]
,CASE WHEN [WO_FC請求処理2023].[請求対象年月日T] >= [M_ｺﾝﾄﾛｰﾙ].[新消費税開始日] THEN [M_ｺﾝﾄﾛｰﾙ].[新消費税率] ELSE [M_ｺﾝﾄﾛｰﾙ].[旧消費税率] END AS 標準税率
,CASE WHEN [WO_FC請求処理2023].[請求対象年月日T] >= [M_ｺﾝﾄﾛｰﾙ].[新消費税開始日] THEN [M_ｺﾝﾄﾛｰﾙ].[新軽減税率] ELSE [M_ｺﾝﾄﾛｰﾙ].[旧軽減税率] END AS 軽減税率
,[M_FC管理2023].[請求消費税計算方法]
,[M_FC管理2023].[合計端数桁]
,[M_FC管理2023].[合計端数処理]
,[M_FC管理2023].[請求消費税端数処理]
 FROM [WO_FC請求処理2023] WITH(NOLOCK)
 INNER JOIN [O_FC請求書2023] WITH(NOLOCK)
 ON [O_FC請求書2023].[企業CD] = [WO_FC請求処理2023].[請求元企業CD]
 AND [O_FC請求書2023].[請求書番号] = [WO_FC請求処理2023].[請求書番号]
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [O_FC請求書2023].[FCｵｰﾅｰ企業CD]
 LEFT JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
 ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 LEFT JOIN [M_FC管理2023] WITH(NOLOCK)
 ON [M_FC管理2023].[企業CD] = [WO_FC請求処理2023].[請求元企業CD]
 AND [M_FC管理2023].[FCｵｰﾅｰ企業CD] = [WO_FC請求処理2023].[請求先企業CD]
 WHERE [WO_FC請求処理2023].[作成日時] = :createDateTime
 AND [WO_FC請求処理2023].[AspitID] = :aspitId
 AND [WO_FC請求処理2023].[行番号] = :rowNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $rowNumber);
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException('', $e);
        }
    }

    /**
     * 明細ワークテーブル[WO_FC請求書明細2023]の登録処理。
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param array  $headerData     請求項目設定レイヤのヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMeisaiWork(string $createDateTime, array $headerData)
    {
        //事前削除
        $this->deleteMeisaiWork($createDateTime);
        //INSERT実行
        $this->insertMeisaiWorkByTransTable($headerData);
        //消費税行の[合計区分]を「2:集計用消費税」に更新
        $this->updateMeisaiWorkTotalKubunForTax($createDateTime);
        //集計用差分の追加
        $this->insertMeisaiWorkForDiff($headerData);
    }

    /**
     * [WO_FC請求書明細2023]ワークテーブル事前削除
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMeisaiWork(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WO_FC請求書明細2023]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WO_FC請求書明細2023]ワークテーブル登録処理（[O_FC請求書明細2023]から登録）
     *
     * @param array $headerData 請求項目設定レイヤのヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertMeisaiWorkByTransTable(array $headerData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WO_FC請求書明細2023]
([作成日時]
,[AspitID]
,[行番号]
,[日付]
,[対象店舗企業CD]
,[店舗CD]
,[店舗名称]
,[仕入先CD]
,[合計区分]
,[請求区分]
,[請求項目]
,[請求金額]
,[消費税]
,[標準税率対象金額]
,[標準税率消費税]
,[軽減税率対象金額]
,[軽減税率消費税]
,[非課税対象金額]
,[不課税対象金額]
,[明細区分]
,[税率区分]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[O_FC請求書明細2023].[行番号]
,[O_FC請求書明細2023].[日付]
,[O_FC請求書明細2023].[対象店舗企業CD]
,[O_FC請求書明細2023].[店舗CD]
,ISNULL([M_店舗].[店舗名称], '') AS 店舗名称
,[O_FC請求書明細2023].[仕入先CD]
,[O_FC請求書明細2023].[合計区分]
,[O_FC請求書明細2023].[請求区分]
,[O_FC請求書明細2023].[請求項目]
,[O_FC請求書明細2023].[請求金額]
,[O_FC請求書明細2023].[消費税]
,[O_FC請求書明細2023].[標準税率対象金額]
,[O_FC請求書明細2023].[標準税率消費税]
,[O_FC請求書明細2023].[軽減税率対象金額]
,[O_FC請求書明細2023].[軽減税率消費税]
,[O_FC請求書明細2023].[非課税対象金額]
,[O_FC請求書明細2023].[不課税対象金額]
,[O_FC請求書明細2023].[明細区分]
,[O_FC請求書明細2023].[税率区分]
 FROM [O_FC請求書明細2023]
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [O_FC請求書明細2023].[対象店舗企業CD]
 AND [M_店舗].[店舗CD] = [O_FC請求書明細2023].[店舗CD]
 WHERE [O_FC請求書明細2023].[企業CD] = :kigyoCode
 AND [O_FC請求書明細2023].[請求書番号] = :seikyuShoNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $headerData['作成日時']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $headerData['企業CD']);
        $stmt->bindIntValue('seikyuShoNumber', $headerData['請求書番号']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WO_FC請求書明細2023]の消費税行の[合計区分]を「2:集計用消費税」に更新
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkTotalKubunForTax(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023]
 SET [合計区分] = 2
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [合計区分] = 1
 AND [請求項目] = '消費税'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WO_FC請求書明細2023]に集計用差分の追加登録処理
     *
     * @param array $headerData 請求項目設定レイヤのヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertMeisaiWorkForDiff(array $headerData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WO_FC請求書明細2023]
([作成日時]
,[AspitID]
,[行番号]
,[合計区分]
,[請求金額]
,[消費税]
)
SELECT
 [WO_FC請求書明細2023].[作成日時]
,[WO_FC請求書明細2023].[AspitID]
,0 AS [行番号]
,3 AS [合計区分]
,[O_FC請求書2023].[今回請求金額] - ISNULL([WO_FC請求書明細2023].[請求金額], 0) AS [請求金額]
,[O_FC請求書2023].[今回請求消費税額] - ISNULL([WO_FC請求書明細2023].[消費税], 0) AS [消費税]
 FROM [O_FC請求書2023]
 CROSS JOIN [WO_FC請求書明細2023]
 WHERE [O_FC請求書2023].[企業CD] = :kigyoCode
 AND [O_FC請求書2023].[請求書番号] = :seikyuShoNumber
 AND [WO_FC請求書明細2023].[作成日時] = :createDateTime
 AND [WO_FC請求書明細2023].[AspitID] = :aspitId
 AND [WO_FC請求書明細2023].[合計区分] = 2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $headerData['企業CD']);
        $stmt->bindIntValue('seikyuShoNumber', $headerData['請求書番号']);
        $stmt->bindStrValue('createDateTime', $headerData['作成日時']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 請求項目設定レイヤの明細データリスト取得処理
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @return array 請求項目設定レイヤの明細データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiWorkList(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [行番号]
,[日付]
,[対象店舗企業CD]
,[店舗CD]
,[店舗名称]
,[請求項目]
,[請求金額]
,[明細区分]
,[税率区分]
,CASE [明細区分] WHEN 1 THEN '値引' WHEN 2 THEN '調整' WHEN 3 THEN '控除' ELSE '' END AS 明細区分名称
,CASE [税率区分] WHEN 1 THEN '標準税率' WHEN 2 THEN '軽減税率' WHEN 3 THEN '非課税' WHEN 4 THEN '不課税' ELSE '' END AS 税率区分名称
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [合計区分] = 0
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 明細更新御用の金額データの取得処理
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKingakuData(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 SUM([請求金額]) AS seikyuKingaku
,SUM([消費税]) AS seikyuTax
,SUM([請求金額]) + SUM([消費税]) AS seikyuKingakuIncludeTax
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [合計区分] IN (2,3)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException('', $e);
        }
    }
    //endregion

    //region 請求項目詳細レイヤ関連の利用メソッド群
    /**
     * 請求項目詳細レイヤの明細データ取得処理
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param string $rowNumber      [WO_FC請求書明細2023].[行番号]
     * @return array 請求項目詳細レイヤの明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiWork(string $createDateTime, string $rowNumber): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [行番号]
,[日付]
,[対象店舗企業CD]
,[店舗CD]
,[店舗名称]
,[請求項目]
,[請求金額]
,[消費税]
,[明細区分]
,[税率区分]
,[対象店舗企業CD] * 10000 + [店舗CD] AS 企業店舗
,CASE [明細区分] WHEN 1 THEN '値引' WHEN 2 THEN '調整' WHEN 3 THEN '控除' ELSE '' END AS 明細区分名称
,CASE [税率区分] WHEN 1 THEN '標準税率' WHEN 2 THEN '軽減税率' WHEN 3 THEN '非課税' WHEN 4 THEN '不課税' ELSE '' END AS 税率区分名称
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] = :rowNumber
 AND [合計区分] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $rowNumber);
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException('', $e);
        }
    }

    /**
     * 請求設定リストの取得処理
     *
     * @param string $fcOwnerKigyoCode [FCｵｰﾅｰ企業CD]
     * @return array 請求設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSeikyuItemList(string $fcOwnerKigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [行番号]
,[請求内容]
,[請求金額]
,[請求区分]
,[発生区分]
,[明細区分]
,[税率区分]
 FROM [M_FC個別請求設定2023] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [FCｵｰﾅｰ企業CD] = :fcOwnerKigyoCode
 ORDER BY
 [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcOwnerKigyoCode', $fcOwnerKigyoCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 請求設定リストの取得処理
     *
     * @param string $fcOwnerKigyoCode [FCｵｰﾅｰ企業CD]
     * @return array 請求設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFcSeeTenpoList(string $fcOwnerKigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD] * 10000 + [店舗CD] AS pkey
,[店舗名称] AS name
 FROM [M_店舗] WITH(NOLOCK)
 WHERE (
 ([FCｻﾞｰ企業CD] = :kigyoCode_1 AND [企業CD] = :fcOwnerKigyoCode_1)
 OR
 ([企業CD] = :kigyoCode_2 AND [FCｵｰﾅｰ企業CD] = :fcOwnerKigyoCode_2)
)
 AND [真FC区分] = 1
 AND NOT EXISTS
(SELECT * FROM [M_店舗詳細] WITH(NOLOCK)
 LEFT JOIN [M_企業修正] WITH(NOLOCK)
 ON [M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]
 WHERE [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]
 AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]
 AND [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付] < FORMAT(DATEADD(MONTH, -1 * [M_企業修正].[終了店舗表示期間], :baseDate), 'yyyy/MM/dd')
)
ORDER BY
 [企業CD]
,[店舗CD]
SQL;
        $kigyoCode = $this->getAspitSession()->workComCode();
        $baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue(':kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue(':kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue(':fcOwnerKigyoCode_1', $fcOwnerKigyoCode);
        $stmt->bindIntValue(':fcOwnerKigyoCode_2', $fcOwnerKigyoCode);
        $stmt->bindStrValue('baseDate', $baseDate);
        //key-value取得
        return $stmt->selectKeyValueData();
    }
    //endregion

    //region [WO_FC請求書明細2023]のレコード更新メソッド群
    /**
     * [WO_FC請求書明細2023]のレコード削除処理
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param string $rowNumber      [WO_FC請求書明細2023].[行番号]
     * @param array  $headerData     請求項目設定レイヤのヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteMeisaiWorkRecord(string $createDateTime, string $rowNumber, array $headerData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WO_FC請求書明細2023]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] = :rowNumber
 AND [合計区分] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $rowNumber);
        //SQL実行
        $stmt->executeSql();

        //後処理再計算
        $this->updateMeisaiWorkForTaxRecalculation($createDateTime, $headerData);
    }

    /**
     * [WO_FC請求書明細2023]のレコード登録または更新処理
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param string $rowNumber      [WO_FC請求書明細2023].[行番号]
     * @param array  $requestData    画面からのリクエストデータ
     * @return array 登録結果データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateMeisaiWorkRecord(string $createDateTime, string $rowNumber, array $requestData, array $headerData): array
    {
        $tenpo = $requestData['tenpo'];
        if ($tenpo === '99999') {
            $targetTenpoKigyoCode = 0;
            $tenpoCode = 99999;
            $tenpoName = '';
        } else {
            $targetTenpoKigyoCode = intdiv((int)$tenpo, 10000);
            $tenpoCode = $tenpo % 10000;
            $sql = 'SELECT [店舗名称] FROM [M_店舗] WHERE [企業CD] = :targetTenpoKigyoCode AND [店舗CD] = :tenpoCode';
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('targetTenpoKigyoCode', $targetTenpoKigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            try {
                $tenpoName = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                $tenpoName = '';
            }
        }
        if ($rowNumber > 0) {
            //SQL構築
            $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [日付] = :targetDate
,[対象店舗企業CD] = :targetTenpoKigyoCode
,[店舗CD] = :tenpoCode
,[店舗名称] = :tenpoName
,[請求金額] = :seikyuKingaku
,[明細区分] = :meisaiKubun
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] = :rowNumber
 AND [合計区分] = 0
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('rowNumber', $rowNumber);
            $stmt->bindStrValue('targetDate', $requestData['targetDate']);
            $stmt->bindIntValue('targetTenpoKigyoCode', $targetTenpoKigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            $stmt->bindStrValue('tenpoName', $tenpoName);
            $stmt->bindIntValue('seikyuKingaku', $requestData['seikyuKingaku']);
            $stmt->bindIntValue('meisaiKubun', $requestData['meisaiKubun']);
        } else {
            $sql = 'SELECT ISNULL(MAX([行番号]), 0) + 1 FROM [WO_FC請求書明細2023] WHERE [作成日時] = :createDateTime AND [AspitID] = :aspitId AND [合計区分] = 0';
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            try {
                $rowNumber = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                $rowNumber = '1';
            }
            //SQL構築
            $sql = <<<SQL

INSERT INTO [WO_FC請求書明細2023]
([作成日時]
,[AspitID]
,[行番号]
,[日付]
,[対象店舗企業CD]
,[店舗CD]
,[店舗名称]
,[合計区分]
,[請求区分]
,[請求項目]
,[請求金額]
,[明細区分]
,[税率区分]
)
VALUES
(:createDateTime
,:aspitId
,:rowNumber
,:targetDate
,:targetTenpoKigyoCode
,:tenpoCode
,:tenpoName
,0
,1
,:seikyuItem
,:seikyuKingaku
,:meisaiKubun
,:taxRateKubun
)
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('rowNumber', $rowNumber);
            $stmt->bindStrValue('targetDate', $requestData['targetDate']);
            $stmt->bindIntValue('targetTenpoKigyoCode', $targetTenpoKigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            $stmt->bindStrValue('tenpoName', $tenpoName);
            $stmt->bindStrValue('seikyuItem', $requestData['seikyuItem']);
            $stmt->bindIntValue('seikyuKingaku', $requestData['seikyuKingaku']);
            $stmt->bindIntValue('meisaiKubun', $requestData['meisaiKubun']);
            $stmt->bindIntValue('taxRateKubun', $requestData['taxRateKubun']);
        }
        //SQL実行
        $stmt->executeSql();

        //後処理再計算
        $this->updateMeisaiWorkForTaxRecalculation($createDateTime, $headerData);

        return [
            'rowNumber'        => $rowNumber,
            'item'             => $requestData['seikyuItem'],
            'kingaku'          => $requestData['seikyuKingaku'],
            'targetDate'       => $requestData['targetDate'],
            'tenpoName'        => $tenpoName,
            'meisaiKubunName'  => $requestData['meisaiKubun'] === SeikyuMeisaiKubun::NORMAL ? '' : SeikyuMeisaiKubun::getList()[$requestData['meisaiKubun']],
            'taxRateKubunName' => TaxRateKubun::getList()[$requestData['taxRateKubun']],
        ];
    }

    /**
     * 消費税の再計算のため、[WO_FC請求書明細2023]の消費税行の[請求金額],[消費税]更新処理
     *
     * ・FC個別請求の請求金額を税率区分毎に合計して消費税額を求め、M_FC管理2023の設定で丸める
     * ・消費税のレコードの[WO_FC請求書明細2023].[請求金額],[消費税]を更新する
     * ※その他のレコード・項目はこのメソッドでは更新しない
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param array  $headerData     請求項目設定レイヤのヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkForTaxRecalculation(string $createDateTime, array $headerData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [請求金額] = TMP.[請求金額]
,[消費税] = TMP.[消費税]
 FROM
(SELECT
 dbo.fn_CalculateHasuu(SUM(CASE WHEN [明細区分] = 1 THEN -1 ELSE 1 END * [請求金額]), :sumHasuDigit_0, :sumHasuMethod_0) AS 請求金額
,dbo.fn_CalculateHasuu(dbo.fn_CalculateHasuu(SUM(CASE WHEN [税率区分] = 1 AND [明細区分] = 1 THEN -1 WHEN [税率区分] = 1 AND [明細区分] <> 1 THEN 1 ELSE 0 END * [請求金額]), :sumHasuDigit_1, :sumHasuMethod_1) * :standardTaxRate / 100, 1, :taxHasuMethod_1)
+dbo.fn_CalculateHasuu(dbo.fn_CalculateHasuu(SUM(CASE WHEN [税率区分] = 2 AND [明細区分] = 1 THEN -1 WHEN [税率区分] = 2 AND [明細区分] <> 1 THEN 1 ELSE 0 END * [請求金額]), :sumHasuDigit_2, :sumHasuMethod_2) * :reducedTaxRate / 100, 1, :taxHasuMethod_2) AS 消費税
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_1
 AND [AspitID] = :aspitId_1
 AND [合計区分] = 0
) AS TMP
 WHERE [作成日時] = :createDateTime_2
 AND [AspitID] = :aspitId_2
 AND [合計区分] = 2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindIntValue('sumHasuDigit_0', $headerData['合計端数桁']);
        $stmt->bindIntValue('sumHasuDigit_1', $headerData['合計端数桁']);
        $stmt->bindIntValue('sumHasuDigit_2', $headerData['合計端数桁']);
        $stmt->bindIntValue('sumHasuMethod_0', $headerData['合計端数処理']);
        $stmt->bindIntValue('sumHasuMethod_1', $headerData['合計端数処理']);
        $stmt->bindIntValue('sumHasuMethod_2', $headerData['合計端数処理']);
        $stmt->bindDecValue('standardTaxRate', $headerData['標準税率']);
        $stmt->bindDecValue('reducedTaxRate', $headerData['軽減税率']);
        $stmt->bindIntValue('taxHasuMethod_1', $headerData['請求消費税端数処理']);
        $stmt->bindIntValue('taxHasuMethod_2', $headerData['請求消費税端数処理']);
        //SQL実行
        $stmt->executeSql();
    }
    //endregion

    //region 請求書更新処理前の利用メソッド群
    /**
     * 請求書更新処理前の[WO_FC請求書明細2023]ワーク更新処理
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param array  $headerData     請求項目設定レイヤのヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateMeisaiWorkForTransaction(string $createDateTime, array $headerData)
    {
        //・明細レコード更新：[標準税率対象金額]、[軽減税率対象金額]、[非課税対象金額]、[不課税対象金額]
        $this->updateMeisaiWorkForTransaction_updateSeikyuRecord($createDateTime);

        //・消費税レコード更新：[請求金額]、[標準税率対象金額]、[軽減税率対象金額]、[非課税対象金額]、[不課税対象金額]
        $this->updateMeisaiWorkForTransaction_updateTaxRecord_Kingaku($createDateTime, $headerData);

        //・消費税レコード更新：[消費税]、[標準税率消費税]、[軽減税率消費税]
        $this->updateMeisaiWorkForTransaction_updateTaxRecord_Tax($createDateTime, $headerData);

        //・【その他請求額合計】レコード更新：[請求金額],[消費税]
        $this->updateMeisaiWorkForTransaction_updateSeikyuSum($createDateTime, $headerData);

        //・【値引合計】レコード更新：[請求金額]
        $this->updateMeisaiWorkForTransaction_updateNebikiSum($createDateTime, $headerData);

        //・【10%対象合計】レコード更新：[請求金額],[消費税]
        $this->updateMeisaiWorkForTransaction_updateStandard($createDateTime);

        //・【8%対象合計】レコード更新：[請求金額],[消費税]
        $this->updateMeisaiWorkForTransaction_updateReduceed($createDateTime);

        //・【非課税対象合計】レコード更新：[請求金額]
        $this->updateMeisaiWorkForTransaction_updateTaxExempt($createDateTime);

        //・【不課税対象合計】レコード更新：[請求金額]
        $this->updateMeisaiWorkForTransaction_updateTaxFree($createDateTime);

        //・【御請求合計】レコード更新：[請求金額],[消費税]
        $this->updateMeisaiWorkForTransaction_updateSeikyuTotal($createDateTime);

        //・[登録用行番号]の採番
        $this->updateMeisaiWorkForTransaction_updateRowNumber($createDateTime);
    }

    /**
     * 請求書更新処理前の[WO_FC請求書明細2023]ワーク更新処理（明細レコード更新：[標準税率対象金額]、[軽減税率対象金額]、[非課税対象金額]、[不課税対象金額]）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkForTransaction_updateSeikyuRecord(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [標準税率対象金額] = CASE WHEN [税率区分] = 1 THEN [請求金額] ELSE 0 END
,[軽減税率対象金額] = CASE WHEN [税率区分] = 2 THEN [請求金額] ELSE 0 END
,[非課税対象金額] = CASE WHEN [税率区分] = 3 THEN [請求金額] ELSE 0 END
,[不課税対象金額] = CASE WHEN [税率区分] = 4 THEN [請求金額] ELSE 0 END
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [合計区分] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 請求書更新処理前の[WO_FC請求書明細2023]ワーク更新処理（消費税レコード更新：[請求金額]、[標準税率対象金額]、[軽減税率対象金額]、[非課税対象金額]、[不課税対象金額]）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param array  $headerData     請求項目設定レイヤのヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkForTransaction_updateTaxRecord_Kingaku(string $createDateTime, array $headerData): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [請求金額] = ISNULL(TMP.[標準税率対象金額], 0) + ISNULL(TMP.[軽減税率対象金額], 0) + ISNULL(TMP.[非課税対象金額], 0) + ISNULL(TMP.[不課税対象金額], 0)
,[標準税率対象金額] = ISNULL(TMP.[標準税率対象金額], 0)
,[軽減税率対象金額] = ISNULL(TMP.[軽減税率対象金額], 0)
,[非課税対象金額] = ISNULL(TMP.[非課税対象金額], 0)
,[不課税対象金額] = ISNULL(TMP.[不課税対象金額], 0)
 FROM
(SELECT
 dbo.fn_CalculateHasuu(SUM(CASE WHEN [明細区分] = 1 THEN -1 ELSE 1 END * [標準税率対象金額]), TMP.[合計端数桁], TMP.[合計端数処理]) AS 標準税率対象金額
,dbo.fn_CalculateHasuu(SUM(CASE WHEN [明細区分] = 1 THEN -1 ELSE 1 END * [軽減税率対象金額]), TMP.[合計端数桁], TMP.[合計端数処理]) AS 軽減税率対象金額
,dbo.fn_CalculateHasuu(SUM(CASE WHEN [明細区分] = 1 THEN -1 ELSE 1 END * [非課税対象金額]), TMP.[合計端数桁], TMP.[合計端数処理]) AS 非課税対象金額
,dbo.fn_CalculateHasuu(SUM(CASE WHEN [明細区分] = 1 THEN -1 ELSE 1 END * [不課税対象金額]), TMP.[合計端数桁], TMP.[合計端数処理]) AS 不課税対象金額
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 CROSS JOIN (SELECT :sumHasuDigit AS [合計端数桁], :sumHasuMethod AS [合計端数処理]) AS TMP
 WHERE [作成日時] = :createDateTime_1
 AND [AspitID] = :aspitId_1
 AND [合計区分] = 0
) AS TMP
 WHERE [作成日時] = :createDateTime_2
 AND [AspitID] = :aspitId_2
 AND [合計区分] = 2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindIntValue('sumHasuDigit', $headerData['合計端数桁']);
        $stmt->bindIntValue('sumHasuMethod', $headerData['合計端数処理']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 請求書更新処理前の[WO_FC請求書明細2023]ワーク更新処理（消費税レコード更新：[消費税]、[標準税率消費税]、[軽減税率消費税]）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param array  $headerData     請求項目設定レイヤのヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkForTransaction_updateTaxRecord_Tax(string $createDateTime, array $headerData): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [消費税] = dbo.fn_CalculateHasuu([標準税率対象金額] * TMP.[標準税率] / 100, 1, TMP.[請求消費税端数処理]) + dbo.fn_CalculateHasuu([軽減税率対象金額] * TMP.[軽減税率] / 100, 1, TMP.[請求消費税端数処理])
,[標準税率消費税] = dbo.fn_CalculateHasuu([標準税率対象金額] * TMP.[標準税率] / 100, 1, TMP.[請求消費税端数処理])
,[軽減税率消費税] = dbo.fn_CalculateHasuu([軽減税率対象金額] * TMP.[軽減税率] / 100, 1, TMP.[請求消費税端数処理])
 FROM (SELECT :standardTaxRate AS [標準税率], :reducedTaxRate AS [軽減税率], :taxHasuMethod AS [請求消費税端数処理]) AS TMP
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [合計区分] = 2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindDecValue('standardTaxRate', $headerData['標準税率']);
        $stmt->bindDecValue('reducedTaxRate', $headerData['軽減税率']);
        $stmt->bindIntValue('taxHasuMethod', $headerData['請求消費税端数処理']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 請求書更新処理前の[WO_FC請求書明細2023]ワーク更新処理（【その他請求額合計】レコード更新：[請求金額],[消費税]）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param array  $headerData     請求項目設定レイヤのヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkForTransaction_updateSeikyuSum(string $createDateTime, array $headerData): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [請求金額] = ISNULL(TMP.[請求金額], 0)
,[消費税] = CASE WHEN TMP.[値引有無] = 1
 THEN 0
 ELSE (SELECT [消費税] FROM [WO_FC請求書明細2023] AS TAX WHERE TAX.[作成日時] = [WO_FC請求書明細2023].[作成日時] AND TAX.[AspitID] = [WO_FC請求書明細2023].[AspitID] AND TAX.[合計区分] = 2)
 END
 FROM
(SELECT
 dbo.fn_CalculateHasuu(SUM(CASE WHEN [明細区分] = 1 THEN 0 ELSE 1 END * [請求金額]), TMP.[合計端数桁], TMP.[合計端数処理]) AS 請求金額
,CASE WHEN COUNT(CASE WHEN [明細区分] = 1 THEN 1 ELSE 0 END) > 0 THEN 1 ELSE 0 END AS 値引有無
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 CROSS JOIN (SELECT :sumHasuDigit AS [合計端数桁], :sumHasuMethod AS [合計端数処理]) AS TMP
 WHERE [作成日時] = :createDateTime_1
 AND [AspitID] = :aspitId_1
 AND [合計区分] = 0
) AS TMP
 WHERE [作成日時] = :createDateTime_2
 AND [AspitID] = :aspitId_2
 AND [合計区分] = 1
 AND [請求項目] = '【その他請求額合計】'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindIntValue('sumHasuDigit', $headerData['合計端数桁']);
        $stmt->bindIntValue('sumHasuMethod', $headerData['合計端数処理']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 請求書更新処理前の[WO_FC請求書明細2023]ワーク更新処理（【値引合計】レコード更新：[請求金額]）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param array  $headerData     請求項目設定レイヤのヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkForTransaction_updateNebikiSum(string $createDateTime, array $headerData): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [請求金額] = ISNULL(TMP.[請求金額], 0)
 FROM
(SELECT
 dbo.fn_CalculateHasuu(SUM(CASE WHEN [明細区分] = 1 THEN 1 ELSE 0 END * [請求金額]), TMP.[合計端数桁], TMP.[合計端数処理]) AS 請求金額
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 CROSS JOIN (SELECT :sumHasuDigit AS [合計端数桁], :sumHasuMethod AS [合計端数処理]) AS TMP
 WHERE [作成日時] = :createDateTime_1
 AND [AspitID] = :aspitId_1
 AND [合計区分] = 0
) AS TMP
 WHERE [作成日時] = :createDateTime_2
 AND [AspitID] = :aspitId_2
 AND [合計区分] = 1
 AND [請求項目] = '【値引合計】'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindIntValue('sumHasuDigit', $headerData['合計端数桁']);
        $stmt->bindIntValue('sumHasuMethod', $headerData['合計端数処理']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 請求書更新処理前の[WO_FC請求書明細2023]ワーク更新処理（【10%対象合計】レコード更新：[請求金額],[消費税]）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkForTransaction_updateStandard(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [請求金額] = 消費税.[標準税率対象金額] + ISNULL(仕入買掛.[標準税率対象金額], 0) + ISNULL(ロイヤリティ.[請求金額], 0)
,[消費税] = 消費税.[標準税率消費税] + ISNULL(仕入買掛.[標準税率消費税], 0) + ISNULL(ロイヤリティ.[消費税], 0)
 FROM (
SELECT
 [作成日時]
,[AspitID]
,[標準税率対象金額]
,[標準税率消費税]
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_1
 AND [AspitID] = :aspitId_1
 AND [合計区分] = 2
) AS 消費税
 CROSS JOIN
(SELECT
 SUM([標準税率対象金額]) AS [標準税率対象金額]
,SUM([標準税率消費税]) AS [標準税率消費税]
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_2
 AND [AspitID] = :aspitId_2
 AND [合計区分] = 1
 AND [請求区分] = 0
) AS 仕入買掛
 CROSS JOIN
(SELECT
 [請求金額]
,[消費税]
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_3
 AND [AspitID] = :aspitId_3
 AND [合計区分] = 1
 AND [請求項目] = '【ロイヤリティ合計】'
) AS ロイヤリティ
 WHERE [WO_FC請求書明細2023].[作成日時] = 消費税.[作成日時]
 AND [WO_FC請求書明細2023].[AspitID] = 消費税.[AspitID]
 AND [WO_FC請求書明細2023].[合計区分] = 1
 AND [WO_FC請求書明細2023].[請求項目] = '【10%対象合計】'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('createDateTime_3', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 請求書更新処理前の[WO_FC請求書明細2023]ワーク更新処理（【8%対象合計】レコード更新：[請求金額],[消費税]）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkForTransaction_updateReduceed(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [請求金額] = 消費税.[軽減税率対象金額] + ISNULL(仕入買掛.[軽減税率対象金額], 0)
,[消費税] = 消費税.[軽減税率消費税] + ISNULL(仕入買掛.[軽減税率消費税], 0)
 FROM (
SELECT
 [作成日時]
,[AspitID]
,[軽減税率対象金額]
,[軽減税率消費税]
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_1
 AND [AspitID] = :aspitId_1
 AND [合計区分] = 2
) AS 消費税
 CROSS JOIN
(SELECT
 SUM([軽減税率対象金額]) AS [軽減税率対象金額]
,SUM([軽減税率消費税]) AS [軽減税率消費税]
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_2
 AND [AspitID] = :aspitId_2
 AND [合計区分] = 1
 AND [請求区分] = 0
) AS 仕入買掛
 WHERE [WO_FC請求書明細2023].[作成日時] = 消費税.[作成日時]
 AND [WO_FC請求書明細2023].[AspitID] = 消費税.[AspitID]
 AND [WO_FC請求書明細2023].[合計区分] = 1
 AND [WO_FC請求書明細2023].[請求項目] = '【8%対象合計】'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 請求書更新処理前の[WO_FC請求書明細2023]ワーク更新処理（【非課税対象合計】レコード更新：[請求金額]）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkForTransaction_updateTaxExempt(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [請求金額] = 消費税.[非課税対象金額] + ISNULL(仕入買掛.[非課税対象金額], 0)
 FROM (
SELECT
 [作成日時]
,[AspitID]
,[非課税対象金額]
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_1
 AND [AspitID] = :aspitId_1
 AND [合計区分] = 2
) AS 消費税
 CROSS JOIN
(SELECT
 SUM([非課税対象金額]) AS [非課税対象金額]
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_2
 AND [AspitID] = :aspitId_2
 AND [合計区分] = 1
 AND [請求区分] = 0
) AS 仕入買掛
 WHERE [WO_FC請求書明細2023].[作成日時] = 消費税.[作成日時]
 AND [WO_FC請求書明細2023].[AspitID] = 消費税.[AspitID]
 AND [WO_FC請求書明細2023].[合計区分] = 1
 AND [WO_FC請求書明細2023].[請求項目] = '【非課税対象合計】'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 請求書更新処理前の[WO_FC請求書明細2023]ワーク更新処理（【不課税対象合計】レコード更新：[請求金額]）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkForTransaction_updateTaxFree(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [請求金額] = 消費税.[不課税対象金額]
 FROM (
SELECT
 [作成日時]
,[AspitID]
,[不課税対象金額]
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_1
 AND [AspitID] = :aspitId_1
 AND [合計区分] = 2
) AS 消費税
 WHERE [WO_FC請求書明細2023].[作成日時] = 消費税.[作成日時]
 AND [WO_FC請求書明細2023].[AspitID] = 消費税.[AspitID]
 AND [WO_FC請求書明細2023].[合計区分] = 1
 AND [WO_FC請求書明細2023].[請求項目] = '【非課税対象合計】'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 請求書更新処理前の[WO_FC請求書明細2023]ワーク更新処理（【御請求合計】レコード更新：[請求金額],[消費税]）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkForTransaction_updateSeikyuTotal(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [請求金額] = 消費税.[請求金額] + ISNULL(仕入買掛.[請求金額], 0) + ISNULL(ロイヤリティ.[請求金額], 0)
,[消費税] = 消費税.[消費税] + ISNULL(仕入買掛.[消費税], 0) + ISNULL(ロイヤリティ.[消費税], 0)
 FROM (
SELECT
 [作成日時]
,[AspitID]
,[請求金額]
,[消費税]
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_1
 AND [AspitID] = :aspitId_1
 AND [合計区分] = 2
) AS 消費税
 CROSS JOIN
(SELECT
 SUM([請求金額]) AS [請求金額]
,SUM([消費税]) AS [消費税]
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_2
 AND [AspitID] = :aspitId_2
 AND [合計区分] = 1
 AND [請求区分] = 0
) AS 仕入買掛
 CROSS JOIN
(SELECT
 [請求金額]
,[消費税]
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_3
 AND [AspitID] = :aspitId_3
 AND [合計区分] = 1
 AND [請求項目] = '【ロイヤリティ合計】'
) AS ロイヤリティ
 WHERE [WO_FC請求書明細2023].[作成日時] = 消費税.[作成日時]
 AND [WO_FC請求書明細2023].[AspitID] = 消費税.[AspitID]
 AND [WO_FC請求書明細2023].[合計区分] = 1
 AND [WO_FC請求書明細2023].[請求項目] = '【御請求合計】'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('createDateTime_3', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }


    /**
     * 請求書更新処理前の[WO_FC請求書明細2023]ワーク更新処理（[登録用行番号]の採番）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateMeisaiWorkForTransaction_updateRowNumber(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WO_FC請求書明細2023] SET
 [登録用行番号] = TMP.登録用行番号
 FROM (
SELECT
 [作成日時]
,[AspitID]
,[行番号]
,[合計区分]
,ROW_NUMBER () OVER (ORDER BY CASE WHEN [合計区分] = 0 THEN 0 ELSE 1 END,[行番号]) AS 登録用行番号
 FROM [WO_FC請求書明細2023] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [合計区分] IN (0, 1, 2)
) AS TMP
 WHERE [WO_FC請求書明細2023].[作成日時] = TMP.[作成日時]
 AND [WO_FC請求書明細2023].[AspitID] = TMP.[AspitID]
 AND [WO_FC請求書明細2023].[行番号] = TMP.[行番号]
 AND [WO_FC請求書明細2023].[合計区分] = TMP.[合計区分]

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }
    //endregion

    //region 請求書更新処理の利用メソッド群
    /**
     * 請求書更新処理
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param array  $headerData     請求項目設定レイヤのヘッダ情報
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateSeikyuTables(string $createDateTime, array $headerData, string $updateDateTime)
    {
        //・[O_FC請求書明細2023]の事前削除処理
        $this->updateSeikyuTables_deleteMeisai($headerData);
        //・[O_FC請求書明細2023]の登録処理
        $this->updateSeikyuTables_insertMeisai($createDateTime, $headerData, $updateDateTime);
        //・[O_FC請求書2023]の登録処理
        $this->updateSeikyuTables_insertHeader($createDateTime, $headerData, $updateDateTime);
    }

    /**
     * 請求書更新処理（[O_FC請求書明細2023]の事前削除処理）
     *
     * @param array $headerData 請求項目設定レイヤのヘッダ情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateSeikyuTables_deleteMeisai(array $headerData): void
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [O_FC請求書明細2023]
 WHERE [企業CD] = :kigyoCode
 AND [請求書番号] = :seikyuShoNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $headerData['企業CD']);
        $stmt->bindIntValue('seikyuShoNumber', $headerData['請求書番号']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 請求書更新処理（[O_FC請求書明細2023]の登録処理）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param array  $headerData     請求項目設定レイヤのヘッダ情報
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateSeikyuTables_insertMeisai(string $createDateTime, array $headerData, string $updateDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [O_FC請求書明細2023]
([企業CD]
,[請求書番号]
,[行番号]
,[日付]
,[対象店舗企業CD]
,[店舗CD]
,[仕入先CD]
,[合計区分]
,[請求区分]
,[請求項目]
,[請求金額]
,[消費税]
,[標準税率対象金額]
,[標準税率消費税]
,[軽減税率対象金額]
,[軽減税率消費税]
,[非課税対象金額]
,[不課税対象金額]
,[明細区分]
,[税率区分]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :kigyoCode AS [企業CD]
,:seikyuShoNumber AS [請求書番号]
,[登録用行番号] AS [行番号]
,[日付]
,[対象店舗企業CD]
,[店舗CD]
,[仕入先CD]
,CASE WHEN [合計区分] = 2 THEN 1 ELSE [合計区分] END AS [合計区分]
,[請求区分]
,[請求項目]
,[請求金額]
,[消費税]
,[標準税率対象金額]
,[標準税率消費税]
,[軽減税率対象金額]
,[軽減税率消費税]
,[非課税対象金額]
,[不課税対象金額]
,[明細区分]
,[税率区分]
,:userId AS [ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
 FROM [WO_FC請求書明細2023]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [合計区分] IN (0, 1, 2)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $headerData['企業CD']);
        $stmt->bindIntValue('seikyuShoNumber', $headerData['請求書番号']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 請求書更新処理（[O_FC請求書2023]の登録処理）
     *
     * @param string $createDateTime [WO_FC請求書明細2023].[作成日時]
     * @param array  $headerData     請求項目設定レイヤのヘッダ情報
     * @param string $updateDateTime 更新日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateSeikyuTables_insertHeader(string $createDateTime, array $headerData, string $updateDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [O_FC請求書2023] SET
 [今回請求金額] = [WO_FC請求書明細2023].[請求金額]
,[今回請求消費税額] = [WO_FC請求書明細2023].[消費税]
,[今回請求額合計] = [WO_FC請求書明細2023].[請求金額] + [WO_FC請求書明細2023].[消費税]
,[発行区分] = 0
,[ﾕｰｻﾞID] = :userId
,[更新日付] = :updateDateTime
 FROM [WO_FC請求書明細2023]
 WHERE [O_FC請求書2023].[企業CD] = :kigyoCode
 AND [O_FC請求書2023].[請求書番号] = :seikyuShoNumber
 AND [WO_FC請求書明細2023].[作成日時] = :createDateTime
 AND [WO_FC請求書明細2023].[AspitID] = :aspitId
 AND [WO_FC請求書明細2023].[合計区分] = 1
 AND [WO_FC請求書明細2023].[請求項目] = '【御請求合計】'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $headerData['企業CD']);
        $stmt->bindIntValue('seikyuShoNumber', $headerData['請求書番号']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }
    //endregion
}
