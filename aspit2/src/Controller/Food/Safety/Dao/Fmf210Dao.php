<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\AspitPath;


/**
 * 「仕入先自社管理食材一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.6.6   V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
class Fmf210Dao extends BaseAspitFoodDao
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

    //region 食の安心機能使用区分の取得処理

    /**
     * 食の安心機能使用区分の取得処理。
     *
     * @return string 食の安心機能使用区分 1: 使用する 0: 使用しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFDBKubun(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_仕入先].[FDB使用区分]
FROM [M_仕入先] WITH(NOLOCK)
WHERE [M_仕入先].[仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region ワークテーブル登録処理
    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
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
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_仕入先自社管理食材一覧]
WHERE
    [作成日時] = :createDateTime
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
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_仕入先自社管理食材一覧]
([作成日時]
,[AspitID]
,[仕入先CD]
,[自社管理食材CD]
,[食材名称]
,[食材ｶﾅ名称]
,[規格]
,[規格ｶﾅ名称]
,[取扱開始日]
,[取扱終了日]
,[更新日付]
,[商品情報管理区分]
,[温度帯]
,[JANCD]
,[添付ﾌｧｲﾙID1]
,[添付ﾌｧｲﾙ名称1]
,[添付ﾌｧｲﾙID2]
,[添付ﾌｧｲﾙ名称2]
,[添付ﾌｧｲﾙID3]
,[添付ﾌｧｲﾙ名称3]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_仕入先自社管理食材].[仕入先CD]
,[M_仕入先自社管理食材].[自社管理食材CD]
,[M_仕入先自社管理食材].[食材名称]
,[M_仕入先自社管理食材].[食材ｶﾅ名称]
,[M_仕入先自社管理食材].[規格]
,[M_仕入先自社管理食材].[規格ｶﾅ名称]
,[M_仕入先自社管理食材].[取扱開始日]
,CASE WHEN [M_仕入先自社管理食材].[取扱終了日] = '9999/99/99' THEN '' ELSE [M_仕入先自社管理食材].[取扱終了日] END AS [取扱終了日]
,FORMAT(CONVERT(DATETIME, [M_仕入先自社管理食材].[更新日付]), 'yyyy/MM/dd') AS [更新日付]
,[M_仕入先自社管理食材].[商品情報管理区分]
,[M_仕入先自社管理食材].[温度帯]
,[M_仕入先自社管理食材].[JANCD]
,[M_仕入先自社管理食材].[添付ﾌｧｲﾙID1]
,[添付ﾌｧｲﾙ1].[表示ファイル名]
,[M_仕入先自社管理食材].[添付ﾌｧｲﾙID2]
,[添付ﾌｧｲﾙ2].[表示ファイル名]
,[M_仕入先自社管理食材].[添付ﾌｧｲﾙID3]
,[添付ﾌｧｲﾙ3].[表示ファイル名]

FROM [M_仕入先自社管理食材] WITH(NOLOCK)
LEFT JOIN [M_食材添付ﾌｧｲﾙ] AS 添付ﾌｧｲﾙ1 WITH(NOLOCK)
    ON 添付ﾌｧｲﾙ1.[添付ファイルID] = [M_仕入先自社管理食材].[添付ﾌｧｲﾙID1]
LEFT JOIN [M_食材添付ﾌｧｲﾙ] AS 添付ﾌｧｲﾙ2 WITH(NOLOCK)
    ON 添付ﾌｧｲﾙ2.[添付ファイルID] = [M_仕入先自社管理食材].[添付ﾌｧｲﾙID2]
LEFT JOIN [M_食材添付ﾌｧｲﾙ] AS 添付ﾌｧｲﾙ3 WITH(NOLOCK)
    ON 添付ﾌｧｲﾙ3.[添付ファイルID] = [M_仕入先自社管理食材].[添付ﾌｧｲﾙID3]
SQL;

        //---------------------------
        // ここから WHERE 句
        //---------------------------
        //以下WHERE句
        $sql .= ' WHERE [M_仕入先自社管理食材].[仕入先CD] = :shiiresakiCode';

        //--------------------
        // 仕入先食材コード
        //--------------------
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //値指定かつ食材コード入力あり時
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] = :shokuzaiCodeFrom';
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($criteria['shokuzaiCodeList'] !== '') {
                    //複数指定かつ食材コード入力あり時
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        $parameterList = [];
                        for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                            $parameterList[] = ':shokuzaiCodeList_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        }
                        $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] IN (' . implode(', ', $parameterList) . ')';
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //前方一致かつ食材コード入力あり時
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] LIKE :shokuzaiCodeLike';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //範囲指定かつ食材コードFROM入力時
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] >= :shokuzaiCodeFrom';
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    //範囲指定かつ食材コードTO入力時
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] <= :shokuzaiCodeTo';
                }
                break;
        }

        //--------------------
        // 仕入先食材名称
        //--------------------
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            $shokuzaiNameList = explode(' ', str_replace('　', ' ', $criteria['shokuzaiName']));
            $queryList = [];
            for ($idx = 0; $idx < count($shokuzaiNameList); $idx++) {
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $queryList[] = " ([M_仕入先自社管理食材].[食材名称] LIKE :shokuzaiName_$suffix
                              OR  [M_仕入先自社管理食材].[食材ｶﾅ名称] LIKE :shokuzaiKana_$suffix) ";
            }
            if ($queryList) {
                if ($criteria['shokuzaiNameCondition'] === '2') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $queryList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $queryList) . ')';
                }
            }
        }

        //--------------------
        // 対象期間
        //--------------------
        $dateBaseDateFrom = $criteria['dateBaseDateFrom'];
        $dateBaseDateTo = $criteria['dateBaseDateTo'];
        if ($this->notEmpty($dateBaseDateFrom)) {
            if ($this->notEmpty($dateBaseDateTo)) {
                $sql .= ' AND [M_仕入先自社管理食材].[更新日付] BETWEEN :dateBaseDateFrom AND :dateBaseDateTo';
            } else {
                $sql .= ' AND [M_仕入先自社管理食材].[更新日付] >= :dateBaseDateFrom';
            }
        } else {
            if ($this->notEmpty($dateBaseDateTo)) {
                $sql .= ' AND [M_仕入先自社管理食材].[更新日付] <= :dateBaseDateTo';
            }
        }

        //--------------------
        // 取扱食材
        //--------------------
        switch ($criteria['usingShokuzai']) {
            case '1':
                //取扱食材「取扱中」選択時
                $sql .= ' AND [M_仕入先自社管理食材].[取扱終了日] >= :today';
                break;
            case '2':
                //取扱食材「取扱終了」選択時
                $sql .= ' AND [M_仕入先自社管理食材].[取扱終了日] < :today';
                break;
        }

        //--------------------
        // 添付ファイル
        //--------------------
        if (!empty($criteria['attachFile']) && $criteria['attachFile'] > 0) {
            if ($criteria['attachFile'] === '1') {
                $sql .= ' AND ([M_仕入先自社管理食材].[添付ﾌｧｲﾙID1] > 0 OR [M_仕入先自社管理食材].[添付ﾌｧｲﾙID2] > 0 OR [M_仕入先自社管理食材].[添付ﾌｧｲﾙID3] > 0)';
            } else {
                $sql .= ' AND (ISNULL([M_仕入先自社管理食材].[添付ﾌｧｲﾙID1], 0) = 0 AND ISNULL([M_仕入先自社管理食材].[添付ﾌｧｲﾙID2], 0) = 0 AND ISNULL([M_仕入先自社管理食材].[添付ﾌｧｲﾙID3], 0) = 0)';
            }
        }

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());

        //--------------------
        // 仕入先食材コード
        //--------------------
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                            $parameter = 'shokuzaiCodeList_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $parameterInfoList->addStrValue($parameter, $shokuzaiCodeList[$idx]);
                        }
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $shokuzaiCodeLike = $this->formatToForwardMatch($criteria['shokuzaiCodeFrom']);
                    $parameterInfoList->addStrValue('shokuzaiCodeLike', $shokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    $parameterInfoList->addStrValue('shokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                }
                break;
        }

        //--------------------
        // 仕入先食材名称
        //--------------------
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            $shokuzaiNameList = explode(' ', str_replace('　', ' ', $criteria['shokuzaiName']));
            for ($idx = 0; $idx < count($shokuzaiNameList); $idx++) {
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameter = 'shokuzaiName_' . $suffix;
                $parameterKana = 'shokuzaiKana_' . $suffix;
                $shokuzaiNameLike = $this->formatToFuzzySearch($shokuzaiNameList[$idx]);
                $parameterInfoList->addStrValue($parameter, $shokuzaiNameLike);
                $parameterInfoList->addStrValue($parameterKana, $shokuzaiNameLike);
            }
        }

        //--------------------
        // 対象期間
        //--------------------
        if ($this->notEmpty($dateBaseDateFrom)) {
            //対象期間FROM指定あり時
            $parameterInfoList->addStrValue('dateBaseDateFrom', $dateBaseDateFrom . ' 00:00:00');
        }
        if ($this->notEmpty($dateBaseDateTo)) {
            //対象期間TO指定あり時
            $parameterInfoList->addStrValue('dateBaseDateTo', $dateBaseDateTo . ' 99:99:99');
        }

        //--------------------
        // 取扱食材
        //--------------------
        switch ($criteria['usingShokuzai']) {
            case '1':
            case '2':
            $parameterInfoList->addStrValue('today', date_create('today')->format(DateTimeUtility::DATE));
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkRowNumber(string $createDateTime, string $sortKey = '', string $sortSequence = ''): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_仕入先自社管理食材一覧] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WM_仕入先自社管理食材一覧].[作成日時]
,[WM_仕入先自社管理食材一覧].[AspitID]
,[WM_仕入先自社管理食材一覧].[自社管理食材CD]
,ROW_NUMBER() OVER (ORDER BY [WM_仕入先自社管理食材一覧].[自社管理食材CD],[食材名称]) AS 行番号
 FROM [WM_仕入先自社管理食材一覧]
 WHERE [WM_仕入先自社管理食材一覧].[作成日時] = :createDateTime
 AND [WM_仕入先自社管理食材一覧].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WM_仕入先自社管理食材一覧].[作成日時]
 AND TMP.[AspitID] = [WM_仕入先自社管理食材一覧].[AspitID]
 AND TMP.[自社管理食材CD] = [WM_仕入先自社管理食材一覧].[自社管理食材CD]
SQL;
        if ($sortKey && $sortSequence) {
            $search = 'ORDER BY [WM_仕入先自社管理食材一覧].[自社管理食材CD],[食材名称]';
            //[自社管理食材CD]、[食材名称]は常にソート条件に加えるため重複防止
            if ($sortKey === '自社管理食材CD') {
                $replace = "ORDER BY [自社管理食材CD] $sortSequence,[食材名称]";
            } else if ($sortKey === '食材名称') {
                $replace = "ORDER BY [食材名称] $sortSequence,[自社管理食材CD]";
            } else {
                $replace = "ORDER BY $sortKey $sortSequence,[自社管理食材CD],[食材名称]";
            }

            $sql = str_replace($search, $replace, $sql);
        }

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
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByMeisaiData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_仕入先自社管理食材一覧] SET
    [自社管理食材CD] = :shokuzaiCode
    ,[食材名称] = :shokuzaiName
    ,[食材ｶﾅ名称] = :shokuzaiKanaName
    ,[規格] = :kikakuName
    ,[規格ｶﾅ名称] = :kikakuKanaName
    ,[取扱開始日] = :startDate
    ,[取扱終了日] = :endDate
    ,[更新日付] = :updateDate
    ,[商品情報管理区分] = :shohinKanriKubun
    ,[温度帯] = :temperature
    ,[JANCD] = :JANCode
    ,[添付ﾌｧｲﾙ名称1] = :attachFileName1
    ,[添付ﾌｧｲﾙID1] = :attachFileId1
    ,[添付ﾌｧｲﾙ名称2] = :attachFileName2
    ,[添付ﾌｧｲﾙID2] = :attachFileId2
    ,[添付ﾌｧｲﾙ名称3] = :attachFileName3
    ,[添付ﾌｧｲﾙID3] = :attachFileId3
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [仕入先CD] = :shiiresakiCode
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                $requestData += [
                    'shokuzaiName_' . $key       => '',
                    'shokuzaiKanaName_' . $key   => '',
                    'kikaku_' . $key             => '',
                    'kikakuKana_' . $key         => '',
                    'startDate_' . $key          => '',
                    'endDate_' . $key            => '',
                    'updateDate_' . $key         => '',
                    'shohinKanriKubun_' . $key   => 0,
                    'temperature_' . $key        => 0,
                    'JANCode_' . $key            => '',
                    'attachFileId1_' . $key      => '',
                    'attachFileName1_' . $key    => '',
                    'attachFileId2_' . $key      => '',
                    'attachFileName2_' . $key    => '',
                    'attachFileId3_' . $key      => '',
                    'attachFileName3_' . $key    => '',
                ];

                if ($this->notEmpty($requestData['shokuzaiCode_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
                    $stmt->bindStrValue('shokuzaiName', $requestData['shokuzaiName_' . $key]);
                    $stmt->bindStrValue('shokuzaiKanaName', $requestData['shokuzaiKanaName_' . $key]);
                    $stmt->bindStrValue('kikakuName', $requestData['kikakuName_' . $key]);
                    $stmt->bindStrValue('kikakuKanaName', $requestData['kikakuKanaName_' . $key]);
                    $stmt->bindStrValue('startDate', $requestData['startDate_' . $key]);
                    $stmt->bindStrValue('endDate', $requestData['endDate_' . $key]);
                    $stmt->bindStrValue('updateDate', $requestData['updateDate_' . $key]);
                    $stmt->bindIntValue('shohinKanriKubun', $requestData['shohinKanriKubun_' . $key]);
                    $stmt->bindIntValue('temperature', $requestData['temperature_' . $key]);
                    $stmt->bindStrValue('JANCode', $requestData['JANCode_' . $key]);
                    $stmt->bindStrValue('attachFileName1', $requestData['attachFileName1_' . $key]);
                    $stmt->bindStrValue('attachFileId1', $requestData['attachFileId1_' . $key]);
                    $stmt->bindStrValue('attachFileName2', $requestData['attachFileName2_' . $key]);
                    $stmt->bindStrValue('attachFileId2', $requestData['attachFileId2_' . $key]);
                    $stmt->bindStrValue('attachFileName3', $requestData['attachFileName3_' . $key]);
                    $stmt->bindStrValue('attachFileId3', $requestData['attachFileId3_' . $key]);
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WM_仕入先自社管理食材一覧]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime 作成日時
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
 FROM [WM_仕入先自社管理食材一覧] WITH(NOLOCK)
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
[自社管理食材CD]
,[食材名称]
,[食材ｶﾅ名称]
,[規格]
,[規格ｶﾅ名称]
,[取扱開始日]
,[取扱終了日]
,[更新日付]
,[商品情報管理区分]
,[温度帯]
,[JANCD]
,[添付ﾌｧｲﾙ名称1]
,[添付ﾌｧｲﾙID1]
,[添付ﾌｧｲﾙ名称2]
,[添付ﾌｧｲﾙID2]
,[添付ﾌｧｲﾙ名称3]
,[添付ﾌｧｲﾙID3]
 FROM [WM_仕入先自社管理食材一覧] WITH(NOLOCK)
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
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region kickExeDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・自社管理食材コード
        switch ($requestData['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                    $criteria = $requestData['shokuzaiCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $shokuzaiCodeList = [];
                if ($this->notEmpty($requestData['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['shokuzaiCodeList']));
                }
                if ($shokuzaiCodeList) {
                    $count = count($shokuzaiCodeList);
                    $criteria = $shokuzaiCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                    $criteria = $requestData['shokuzaiCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['shokuzaiCodeFrom'])) {
                    $criteria = $requestData['shokuzaiCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['shokuzaiCodeTo'])) {
                        $criteria .= $requestData['shokuzaiCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['shokuzaiCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['shokuzaiCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => '自社管理食材コード', 'value' => $criteria];

        //--食材名称
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $shokuzaiNameList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['shokuzaiName'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($shokuzaiNameList) {
            $criteria = implode(' ', $shokuzaiNameList);
            if ($requestData['shokuzaiNameCondition'] === '1') {
                $criteria .= '（いずれかを含む）';
            } else {
                $criteria .= '（全て含む）';
            }
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '食材名称', 'value' => $criteria];

        //--対象期間
        if ($requestData['dateBaseDateFrom'] === '' && $requestData['dateBaseDateTo'] === '') {
            $criteria = "指定無し";
        } else {
            $criteria = $requestData['dateBaseDateFrom'];
            $criteria .= ' ～ ';
            if ($requestData['dateBaseDateTo']) {
                $criteria .= $requestData['dateBaseDateTo'];
            }
        }
        $criteriaList[] = ['name' => '対象期間', 'value' => $criteria];

        //--取扱食材
        $criteria = '';
        switch ($requestData['usingShokuzai']) {
            case '0':
                $criteria = '全て';
                break;
            case '1':
                $criteria = '取扱中';
                break;
            case '2':
                $criteria = '取扱終了';
                break;
        }
        $criteriaList[] = ['name' => '取扱食材', 'value' => $criteria];

        //--添付ファイル
        $criteria = '';
        switch ($requestData['attachFile']) {
            case '0':
                $criteria = '全て';
                break;
            case '1':
                $criteria = 'ファイル有りのみ';
                break;
            case '2':
                $criteria = 'ファイル無しのみ';
                break;
        }
        $criteriaList[] = ['name' => '添付ファイル', 'value' => $criteria];

        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
     *
     * ダウンロード用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteDownloadLogTables(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->deleteDownloadLogAndCriteria($shoriId);
    }
    //endregion

    //region waitDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus(string $shoriId): string
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadStatus($shoriId);
    }

    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * ダウンロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateDownloadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    /**
     * [Z_バッチ実行SQL]へのワークテーブル登録SQL登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面からのリクエストデータ
     * @return string [Z_バッチ実行SQL].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchSql_ForInsertWork(string $createDateTime, array $requestData): string
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //検索条件をバッチ実行SQLに保存し、処理IDを返す
        $stmt = $this->getStmt_insertWorkByCriteria($createDateTime, $requestData);
        $dao = new ZBatchSqlDao($this->info);
        return $dao->insertBatchSql($this->programId, $stmt);
    }

    /**
     * insertWorkTable()用のステートメントを返却する。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面のフォーム入力データ）
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkByCriteria(string $createDateTime, array $criteria): AspitStatementForBatch
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_仕入先自社管理食材一覧]
([作成日時]
,[AspitID]
,[仕入先CD]
,[自社管理食材CD]
,[食材名称]
,[食材ｶﾅ名称]
,[規格]
,[規格ｶﾅ名称]
,[取扱開始日]
,[取扱終了日]
,[更新日付]
,[商品情報管理区分]
,[温度帯]
,[JANCD]
,[添付ﾌｧｲﾙID1]
,[添付ﾌｧｲﾙ名称1]
,[添付ﾌｧｲﾙID2]
,[添付ﾌｧｲﾙ名称2]
,[添付ﾌｧｲﾙID3]
,[添付ﾌｧｲﾙ名称3]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_仕入先自社管理食材].[仕入先CD]
,[M_仕入先自社管理食材].[自社管理食材CD]
,[M_仕入先自社管理食材].[食材名称]
,[M_仕入先自社管理食材].[食材ｶﾅ名称]
,[M_仕入先自社管理食材].[規格]
,[M_仕入先自社管理食材].[規格ｶﾅ名称]
,[M_仕入先自社管理食材].[取扱開始日]
,CASE WHEN [M_仕入先自社管理食材].[取扱終了日] = '9999/99/99' THEN '' ELSE [M_仕入先自社管理食材].[取扱終了日] END AS [取扱終了日]
,FORMAT(CONVERT(DATETIME, [M_仕入先自社管理食材].[更新日付]), 'yyyy/MM/dd') AS [更新日付]
,[M_仕入先自社管理食材].[商品情報管理区分]
,[M_仕入先自社管理食材].[温度帯]
,[M_仕入先自社管理食材].[JANCD]
,[M_仕入先自社管理食材].[添付ﾌｧｲﾙID1]
,[添付ﾌｧｲﾙ1].[表示ファイル名]
,[M_仕入先自社管理食材].[添付ﾌｧｲﾙID2]
,[添付ﾌｧｲﾙ2].[表示ファイル名]
,[M_仕入先自社管理食材].[添付ﾌｧｲﾙID3]
,[添付ﾌｧｲﾙ3].[表示ファイル名]
FROM [M_仕入先自社管理食材] WITH(NOLOCK)
LEFT JOIN [M_食材添付ﾌｧｲﾙ] AS 添付ﾌｧｲﾙ1 WITH(NOLOCK)
    ON 添付ﾌｧｲﾙ1.[添付ファイルID] = [M_仕入先自社管理食材].[添付ﾌｧｲﾙID1]
LEFT JOIN [M_食材添付ﾌｧｲﾙ] AS 添付ﾌｧｲﾙ2 WITH(NOLOCK)
    ON 添付ﾌｧｲﾙ2.[添付ファイルID] = [M_仕入先自社管理食材].[添付ﾌｧｲﾙID2]
LEFT JOIN [M_食材添付ﾌｧｲﾙ] AS 添付ﾌｧｲﾙ3 WITH(NOLOCK)
    ON 添付ﾌｧｲﾙ3.[添付ファイルID] = [M_仕入先自社管理食材].[添付ﾌｧｲﾙID3]
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());

        //---------------------------
        // ここから WHERE 句
        //---------------------------
        //以下WHERE句
        $sql .= ' WHERE [M_仕入先自社管理食材].[仕入先CD] = :shiiresakiCode';

        //--------------------
        // 仕入先食材コード
        //--------------------
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //値指定かつ食材コード入力あり時
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] = :shokuzaiCodeFrom';
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($criteria['shokuzaiCodeList'] !== '') {
                    //複数指定かつ食材コード入力あり時
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        $parameterList = [];
                        for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                            $parameterList[] = ':shokuzaiCodeList_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        }
                        $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] IN (' . implode(', ', $parameterList) . ')';
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //前方一致かつ食材コード入力あり時
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] LIKE :shokuzaiCodeLike';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //範囲指定かつ食材コードFROM入力時
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] >= :shokuzaiCodeFrom';
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    //範囲指定かつ食材コードTO入力時
                    $sql .= ' AND [M_仕入先自社管理食材].[自社管理食材CD] <= :shokuzaiCodeTo';
                }
                break;
        }

        //--------------------
        // 仕入先食材名称
        //--------------------
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            $shokuzaiNameList = explode(' ', str_replace('　', ' ', $criteria['shokuzaiName']));
            $queryList = [];
            for ($idx = 0; $idx < count($shokuzaiNameList); $idx++) {
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $queryList[] = " ([M_仕入先自社管理食材].[食材名称] LIKE :shokuzaiName_$suffix
                              OR  [M_仕入先自社管理食材].[食材ｶﾅ名称] LIKE :shokuzaiKana_$suffix) ";
            }
            if ($queryList) {
                if ($criteria['shokuzaiNameCondition'] === '2') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $queryList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $queryList) . ')';
                }
            }
        }

        //--------------------
        // 対象期間
        //--------------------
        $dateBaseDateFrom = $criteria['dateBaseDateFrom'];
        $dateBaseDateTo = $criteria['dateBaseDateTo'];
        if ($this->notEmpty($dateBaseDateFrom)) {
            if ($this->notEmpty($dateBaseDateTo)) {
                $sql .= ' AND [M_仕入先自社管理食材].[更新日付] BETWEEN :dateBaseDateFrom AND :dateBaseDateTo';
            } else {
                $sql .= ' AND [M_仕入先自社管理食材].[更新日付] >= :dateBaseDateFrom';
            }
        } else {
            if ($this->notEmpty($dateBaseDateTo)) {
                $sql .= ' AND [M_仕入先自社管理食材].[更新日付] <= :dateBaseDateTo';
            }
        }

        //--------------------
        // 取扱食材
        //--------------------
        switch ($criteria['usingShokuzai']) {
            case '1':
                //取扱食材「取扱中」選択時
                $sql .= ' AND [M_仕入先自社管理食材].[取扱終了日] >= :today';
                break;
            case '2':
                //取扱食材「取扱終了」選択時
                $sql .= ' AND [M_仕入先自社管理食材].[取扱終了日] < :today';
                break;
        }

        //--------------------
        // 添付ファイル
        //--------------------
        if (!empty($criteria['attachFile']) && $criteria['attachFile'] > 0) {
            if ($criteria['attachFile'] === '1') {
                $sql .= ' AND ([M_仕入先自社管理食材].[添付ﾌｧｲﾙID1] > 0 OR [M_仕入先自社管理食材].[添付ﾌｧｲﾙID2] > 0 OR [M_仕入先自社管理食材].[添付ﾌｧｲﾙID3] > 0)';
            } else {
                $sql .= ' AND (ISNULL([M_仕入先自社管理食材].[添付ﾌｧｲﾙID1], 0) = 0 AND ISNULL([M_仕入先自社管理食材].[添付ﾌｧｲﾙID2], 0) = 0 AND ISNULL([M_仕入先自社管理食材].[添付ﾌｧｲﾙID3], 0) = 0)';
            }
        }

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());

        //--------------------
        // 仕入先食材コード
        //--------------------
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['shokuzaiCodeList'])) {
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                            $parameter = 'shokuzaiCodeList_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $parameterInfoList->addStrValue($parameter, $shokuzaiCodeList[$idx]);
                        }
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $shokuzaiCodeLike = $this->formatToForwardMatch($criteria['shokuzaiCodeFrom']);
                    $parameterInfoList->addStrValue('shokuzaiCodeLike', $shokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    $parameterInfoList->addStrValue('shokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                }
                break;
        }

        //--------------------
        // 仕入先食材名称
        //--------------------
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            $shokuzaiNameList = explode(' ', str_replace('　', ' ', $criteria['shokuzaiName']));
            for ($idx = 0; $idx < count($shokuzaiNameList); $idx++) {
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameter = 'shokuzaiName_' . $suffix;
                $parameterKana = 'shokuzaiKana_' . $suffix;
                $shokuzaiNameLike = $this->formatToFuzzySearch($shokuzaiNameList[$idx]);
                $parameterInfoList->addStrValue($parameter, $shokuzaiNameLike);
                $parameterInfoList->addStrValue($parameterKana, $shokuzaiNameLike);
            }
        }

        //--------------------
        // 対象期間
        //--------------------
        if ($this->notEmpty($dateBaseDateFrom)) {
            //対象期間FROM指定あり時
            $parameterInfoList->addStrValue('dateBaseDateFrom', $dateBaseDateFrom . ' 00:00:00');
        }
        if ($this->notEmpty($dateBaseDateTo)) {
            //対象期間TO指定あり時
            $parameterInfoList->addStrValue('dateBaseDateTo', $dateBaseDateTo . ' 99:99:99');
        }

        //--------------------
        // 取扱食材
        //--------------------
        switch ($criteria['usingShokuzai']) {
            case '1':
            case '2':
                $parameterInfoList->addStrValue('today', date_create('today')->format(DateTimeUtility::DATE));
                break;
        }

        //プリペアドステートメント（※タイムアウトを120秒に指定）
        $stmt = $this->prepareForBatch($sql, 120);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt;
    }


    //region uploadFileメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材] への登録処理。
     *
     * @param string $targetFileName 処理対象ファイル名
     * @param string $targetFilePath 処理対象のファイルパス
     * @return string [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog(string $targetFileName, string $targetFilePath): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材]
(
 [実行日時]
,[実行ﾕｰｻﾞID]
,[仕入先CD]
,[処理対象ﾌｧｲﾙ名]
,[処理対象ﾌｧｲﾙﾊﾟｽ]
)
VALUES
(
 FORMAT(GETDATE(),'yyyy/MM/dd HH:mm:ss')
,:logonUserId
,:shiiresakiCode
,CONVERT(varchar(200), :targetFileName)
,:targetFilePath
)
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        $stmt->bindStrValue('targetFileName', $targetFileName);
        $stmt->bindStrValue('targetFilePath', $targetFilePath);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            if (is_numeric($shoriId)) {
                return $shoriId;
            } else {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //UPDATE実行
        $stmt->executeSql();
    }
    //endregion

    //region waitUploadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * アップロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材].[処理ID]
     * @return int 更新行数
     */
    public function updateUploadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF] の取得処理。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_ダウンロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_ダウンロード検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材] の取得処理。
     *
     * @param int $limitCount 抽出件数
     * @return array [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [処理ID]
,[実行日時]
,[実行ﾕｰｻﾞID]
,[処理ｽﾃｰﾀｽ]
,[対象件数]
,[処理件数]
,[ｴﾗｰ件数]
,[処理対象ﾌｧｲﾙ名]
,[処理対象ﾌｧｲﾙﾊﾟｽ]
,[ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名]
,:filePass_1 + [ｴﾗｰﾌｧｲﾙ名] AS [エラーファイルパス]
,:filePass_2 + [ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名] AS [バックアップファイルパス]
 FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材] AS ログ WITH(NOLOCK)
 WHERE ログ.[仕入先CD] = :shiiresakiCode
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $sql = str_replace('TOP 100', "TOP $limitCount", $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        $stmt->bindStrValue('filePass_1', AspitPath::getPathOfFileServerUpload().'\\');
        $stmt->bindStrValue('filePass_2', AspitPath::getPathOfFileServerUpload().'\\');
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode
     * @param string $programId プログラムID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadFilePaths($shoriId, $fcmode, $programId);
    }

    /**
     * [L_アップロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadFileInfo(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[処理対象ﾌｧｲﾙ名]
,ログ.[ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名]
 FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[仕入先CD] = :kigyoCode
SQL;
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['処理対象ﾌｧｲﾙ名'];
        $filePath = AspitPath::getPathOfFileServerUpload(). $fileInfo['ﾊﾞｯｸｱｯﾌﾟﾌｧｲﾙ名'];
        return [$fileName, $filePath];
    }

    /**
     * [L_アップロードログF] の取得処理（エラーファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadErrorFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[処理対象ﾌｧｲﾙ名]
,ログ.[ｴﾗｰﾌｧｲﾙ名]
 FROM [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_仕入先自社管理食材] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['処理対象ﾌｧｲﾙ名'];
        $filePath = AspitPath::getPathOfFileServerUpload(). $fileInfo['ｴﾗｰﾌｧｲﾙ名'];
        return [$fileName, $filePath];
    }
    //endregion
}
