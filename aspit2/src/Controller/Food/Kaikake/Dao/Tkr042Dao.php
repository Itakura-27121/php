<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;


/**
 * 「支払通知書」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.4.16  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version  Rev 19.6.26  No.18_015 軽減税率対応(s-57) by 松尾
 */
class Tkr042Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したメソッド群

    /**
     * 仕入先リストの存在チェック処理。
     *
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShiiresakiList(array $criteria)
    {
        //-->仕入先リストの存在チェック
        $dao = new SelectboxShiiresakiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 設定リストの取得処理。
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        $this->logger->debug('Tkr042Dao->selectSettingList：設定リストの取得');
        //初期化
        $settingList = [
            'existKaikakeShimeShoninKubun' => '0',
        ];
        //買掛締承認区分の存在をチェック

        //SQL構築
        $sql = <<<SQL
SELECT * 
FROM M_企業仕入先
WHERE (買掛締承認区分 <> '0') 
  AND (企業CD) = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        if ($stmt->selectExistData()) {
            $settingList['existKaikakeShimeShoninKubun'] = "1";
        }
        return $settingList;
    }
    //endregion

    /**
     * 検索条件部の締日パターンデータセット
     *
     * @param string $kigyoCd ログオン企業CD
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectShimeDayList(string $kigyoCd): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [締日]
,CASE WHEN [締日] = 99 THEN '月末' ELSE CONVERT(VARCHAR, [締日]) + '日' END AS テキスト
 FROM [M_企業仕入先] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 ORDER BY [締日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCd);
        //仕入先データリスト取得
        return $stmt->selectKeyValueData();
    }

    //region ワークテーブルの操作関連のメソッド群

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime [WTK_支払通知書一覧].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $stmt = $this->getStmt_insertWorkByCriteria($createDateTime, $criteria);
        $rowCount = $stmt->executeSql();
        //出力順の更新
        $this->updateWorkOutputOrder($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WTK_支払通知書一覧].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WTK_支払通知書一覧]
 WHERE [dbo].[WTK_支払通知書一覧].[作成日時] = :createDateTime
 AND [dbo].[WTK_支払通知書一覧].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * insertWorkTable()用のステートメントを返却する。
     *
     * @param string $createDateTime [WTK_支払通知書一覧].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkByCriteria(string $createDateTime, array $criteria): AspitStatementForBatch
    {
        //表示区分が表示なしの時
        if (!$criteria['displayKubun']) {
            $criteria['displayKubun'] = '1';
        }

        $sql = /** @lang text */
            <<<SQL
INSERT INTO [WTK_支払通知書一覧](
    [作成日時],
    [AspitID],
    [仕入先CD],
    [自社仕入先CD],
    [仕入先略称],
    [支払通知書明細区分],
    [買掛締承認区分],
    [買掛締処理日時],
    [仮締承認ﾌﾗｸﾞ],
    [仮締処理日時],
    [仮締承認日時],
    [締区分],
    [出力ﾌﾗｸﾞ],
    [選択ﾌﾗｸﾞ],   
    [出力順]
)
SQL;
        $parameterInfoList = new ParameterInfoList();

        //表示区分が「本締」もしくは「全て」の時
        if (($criteria['displayKubun'] === '1') || ($criteria['displayKubun'] === '9')) {
            $sqlHonShime = /** @lang text */
                <<<SQL
SELECT
    :createDateTime1 AS [作成日時],
    :aspitId1 AS [AspitID],
    [M_企業仕入先].[仕入先CD],
    [M_企業仕入先].[自社仕入先CD],
    [M_企業仕入先].[仕入先略称],
    [M_企業仕入先].[支払通知書明細区分],
    isnull([M_企業仕入先].[買掛締承認区分], 0),
    [S_買掛締F].[更新日付] AS [買掛締処理日時],
    NULL AS [仮締承認ﾌﾗｸﾞ],
    NULL AS [仮締処理日時],
    NULL AS [仮締承認日時],
    1 AS [締区分],
    1 AS [出力ﾌﾗｸﾞ],
    1 AS [選択ﾌﾗｸﾞ],
    NULL AS [出力順]
FROM
    [M_企業仕入先]
    INNER JOIN
        [S_買掛締F]
    ON  [M_企業仕入先].[企業CD] = [S_買掛締F].[企業CD]
    AND [M_企業仕入先].[仕入先CD] = [S_買掛締F].[仕入先CD]
SQL;
            $parameterInfoList->addStrValue('createDateTime1', $createDateTime);
            $parameterInfoList->addStrValue('aspitId1', $this->getAspitID());

            $sqlHonShime .= ' WHERE [M_企業仕入先].[企業CD] = :kigyoCode1 ';
            $parameterInfoList->addIntValue('kigyoCode1', $this->getAspitSession()->workComCode());
            //締年月
            $strShimeYM = $criteria['shimeNengetsu_Y'] . '/' . $criteria['shimeNengetsu_M'] . '/';
            $sqlHonShime .= ' AND [S_買掛締F].[買掛締年月日] = ( :strShimeYM1 + RIGHT((\'00\' + CONVERT(varchar(2),[M_企業仕入先].[締日])),2))';
            $parameterInfoList->addStrValue('strShimeYM1', $strShimeYM);
            //締日
            if (is_array($criteria['shimeDay']) && !in_array('0', $criteria['shimeDay'], true)) {
                if ($criteria['shimeDay']) {
                    $parameterList = [];
                    foreach ($criteria['shimeDay'] as $idx => $value) {
                        $parameter = 'shimeDay1_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $value);
                    }
                    $sqlHonShime .= ' AND [M_企業仕入先].[締日] IN (' . implode(',', $parameterList) . ') ';
                }
            }
            //仕入先
            if (is_array($criteria['shiiresaki']) && !in_array('0', $criteria['shiiresaki'], true)) {
                if ($criteria['shiiresaki']) {
                    $parameterList = [];
                    foreach ($criteria['shiiresaki'] as $index => $value) {
                        $parameter = 'shiiresaki1_' . str_pad((string)$index, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $value);
                    }
                    $sqlHonShime .= ' AND [M_企業仕入先].[仕入先CD] IN (' . implode(',', $parameterList) . ') ';
                }
            }
            $sql .= $sqlHonShime;
        }

        //表示区分が「全て」の時
        if ($criteria['displayKubun'] === '9') {
            $sql .= ' UNION ';
        }

        //表示区分が「仮締」もしくは「全て」の時
        if (($criteria['displayKubun'] === '2') || ($criteria['displayKubun'] === '9')) {
            $sqlKariShime = /** @lang text */
                <<<SQL
SELECT
    :createDateTime2 AS [作成日時],
    :aspitId2 AS [AspitID],
    [M_企業仕入先].[仕入先CD],
    [M_企業仕入先].[自社仕入先CD],
    [M_企業仕入先].[仕入先略称],
    [M_企業仕入先].[支払通知書明細区分],
    isnull([M_企業仕入先].[買掛締承認区分], 0) AS [買掛締承認区分],
    isnull([S_買掛仮締F].[更新日付], 0) AS [買掛締処理日時],
    [S_買掛仮締F].[仮締承認ﾌﾗｸﾞ],
    [S_買掛仮締F].[仮締処理日時],
    [S_買掛仮締F].[仮締承認日時],
    2 AS [締区分],
    1 AS [出力ﾌﾗｸﾞ],
    1 AS [選択ﾌﾗｸﾞ],
    NULL AS [出力順]
FROM
    [M_企業仕入先]
    INNER JOIN
        [S_買掛仮締F]
    ON  [M_企業仕入先].[企業CD] = [S_買掛仮締F].[企業CD]
    AND [M_企業仕入先].[仕入先CD] = [S_買掛仮締F].[仕入先CD]
SQL;
            $parameterInfoList->addStrValue('createDateTime2', $createDateTime);
            $parameterInfoList->addStrValue('aspitId2', $this->getAspitID());

            $sqlKariShime .= ' WHERE [M_企業仕入先].[企業CD] = :kigyoCode2 ';
            $parameterInfoList->addIntValue('kigyoCode2', $this->getAspitSession()->workComCode());
            //締年月
            $strShimeYM = $criteria['shimeNengetsu_Y'] . '/' . $criteria['shimeNengetsu_M'] . '/';
            $sqlKariShime .= ' AND [S_買掛仮締F].[買掛締年月日] = ( :strShimeYM2 + RIGHT((\'00\' + CONVERT(varchar(2),[M_企業仕入先].[締日])),2))';
            $parameterInfoList->addStrValue('strShimeYM2', $strShimeYM);
            //買掛締済でない
            $sqlKariShime .= ' AND NOT EXISTS (SELECT * FROM [S_買掛締F] ';
            $sqlKariShime .= '                  WHERE [S_買掛締F].[企業CD] = [S_買掛仮締F].[企業CD] ';
            $sqlKariShime .= '                    AND [S_買掛締F].[仕入先CD] = [S_買掛仮締F].[仕入先CD] ';
            $sqlKariShime .= '                    AND [S_買掛締F].[買掛締年月日] = [S_買掛仮締F].[買掛締年月日] ';
            $sqlKariShime .= '                ) ';
            //締日
            if (is_array($criteria['shimeDay']) && !in_array('0', $criteria['shimeDay'], true)) {
                if ($criteria['shimeDay']) {
                    $parameterList = [];
                    foreach ($criteria['shimeDay'] as $index => $value) {
                        $parameter = 'shimeDay2_' . str_pad((string)$index, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $value);
                    }
                    $sqlKariShime .= ' AND [M_企業仕入先].[締日] IN (' . implode(',', $parameterList) . ')  ';
                }
            }
            //仕入先
            if (is_array($criteria['shiiresaki']) && !in_array('0', $criteria['shiiresaki'], true)) {
                if ($criteria['shiiresaki']) {
                    $parameterList = [];
                    foreach ($criteria['shiiresaki'] as $index => $value) {
                        $parameter = 'shiiresaki2_' . str_pad((string)$index, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $value);
                    }
                    $sqlKariShime .= ' AND [M_企業仕入先].[仕入先CD] IN (' . implode(',', $parameterList) . ') ';
                }
            }
            //表示区分が「仮締」もしくは「全て」の時
            $sql .= $sqlKariShime;
        }

        //プリペアドステートメント
        $stmt = $this->prepareForBatch($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //バインド済みステートメントを返す
        return $stmt;
    }

    /**
     * ワークテーブルの出力順更新処理。
     *
     * @param string $createDateTime [WTK_支払通知書一覧].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkOutputOrder(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTK_支払通知書一覧]
   SET [出力順] = TMP.出力順
  FROM [WTK_支払通知書一覧]
 INNER JOIN (SELECT [WTK_支払通知書一覧].[作成日時]
                   ,[WTK_支払通知書一覧].[AspitID]
                   ,[WTK_支払通知書一覧].[仕入先CD]
                   ,ROW_NUMBER() OVER (ORDER BY [WTK_支払通知書一覧].[仕入先CD]) AS 出力順
               FROM [WTK_支払通知書一覧]
              WHERE [WTK_支払通知書一覧].[作成日時] = :createDateTime
                AND [WTK_支払通知書一覧].[AspitID] = :aspitId
            ) AS TMP
    ON TMP.[作成日時] = [WTK_支払通知書一覧].[作成日時]
   AND TMP.[AspitID]  = [WTK_支払通知書一覧].[AspitID]
   AND TMP.[仕入先CD] = [WTK_支払通知書一覧].[仕入先CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * @param string $createDateTime [WTK_支払通知書一覧].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTK_支払通知書一覧] SET
 [選択ﾌﾗｸﾞ] = :previewCheckBox
,[支払通知書明細区分] = :outputMethod
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [出力順] = :outputOrder
SQL;
        if (array_key_exists('maxKey', $requestData)) {
            $maxKey = (int)$requestData['maxKey'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                $requestData += [
                    'previewCheckBox_' . $key => '0',
                    'outputMethod_' . $key    => '0',
                    'outputOrder_' . $key     => '0',
                ];

                if ($this->notEmpty($requestData['outputOrder_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindIntValue('previewCheckBox', $requestData['previewCheckBox_' . $key]);
                    $stmt->bindIntValue('outputMethod', $requestData['outputMethod_' . $key]);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('outputOrder', $requestData['outputOrder_' . $key]);
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * 全選択(解除)ボタン押下によるワークテーブル更新処理。
     *
     * @param string $createDateTime [WTK_支払通知書一覧].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkForAllSelectButton(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTK_支払通知書一覧] SET
 [選択ﾌﾗｸﾞ] = :previewCheckBox
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('previewCheckBox', $requestData['shoriMode'] === 'allOn' ? '1' : '0');
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WTK_支払通知書一覧]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WTK_支払通知書一覧].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @param array      $requestData    画面からのリクエストデータ
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData, array $requestData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WTK_支払通知書一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [出力順] > 0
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
    [作成日時],
    [AspitID],
    [仕入先CD],
    [自社仕入先CD],
    [仕入先略称],
    [支払通知書明細区分],
    [買掛締承認区分],
    [買掛締処理日時],
    [仮締承認ﾌﾗｸﾞ],
    [仮締処理日時],
    [仮締承認日時],
    [締区分],
    [出力ﾌﾗｸﾞ],
    [選択ﾌﾗｸﾞ],   
    [出力順]
FROM
    [WTK_支払通知書一覧] WITH(NOLOCK)
WHERE
    [作成日時] = :createDateTime
AND [AspitID] = :aspitId
AND [出力順] BETWEEN :rowNumberFrom AND :rowNumberTo
SQL;
        $sql .= ' ORDER BY ';
        if ($requestData['preferredOutputCodeMethod'] === '1') {
            $sql .= ' [自社仕入先CD], ';
        }
        $sql .= ' [仕入先CD],[出力順] ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        foreach ($data as &$row) {
            if ($row['選択ﾌﾗｸﾞ'] === '1') {
                $row['プレビュー'] = 'checked';
            } else {
                $row['プレビュー'] = '';
            };
            $row['支払先名'] = $row['仕入先略称'];
            if ($row['締区分'] === '1') {
                $row['締状態'] = '';
            } else {
                $row['締状態'] = '仮';
            };
            if ($row['締区分'] === '1') {
                $row['処理日時'] = $row['買掛締処理日時'];
            } else {
                switch ($row['買掛締承認区分']) {
                    case '0':
                        $row['処理日時'] = $row['仮締処理日時'];
                        break;
                    case '1':
                        switch ($row['仮締承認ﾌﾗｸﾞ']) {
                            case '0':
                                $row['処理日時'] = $row['仮締処理日時'];
                                break;
                            case '1':
                                $row['処理日時'] = $row['仮締承認日時'];
                                break;
                        }
                        break;
                    case '2':
                        $row['処理日時'] = $row['仮締処理日時'];
                        break;
                }
            }
            //文字編集
            if ($row['処理日時']) {
                $row['処理日時'] = substr($row['処理日時'], 5, 11);
            }
            $row['出力方法'] = $row['支払通知書明細区分'];
        }
        $pagingData->data = $data;
        return $pagingData;
    }

    /**
     * 表示外のデータにプレビュー対象が存在するかどうか
     *
     * @param string     $createDateTime [WTK_支払通知書一覧].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return bool 存在する場合True
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsPreviewTargetOutView(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [WTK_支払通知書一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID]  = :aspitId
   AND [出力順] NOT BETWEEN :rowNumberFrom AND :rowNumberTo
   AND [選択ﾌﾗｸﾞ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        return $stmt->selectExistData();
    }
    //endregion

    //region previewメソッドで利用するメソッド群
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, string $programId): string
    {
        $criteriaList = [];
        //カンマ区切り文字列を配列に置き換え
        $requestData['shimeDay'] = explode(',', $requestData['shimeDay']);
        $requestData['shiiresaki'] = explode(',', $requestData['shiiresaki']);

        //表示件数
        $criteriaList[] = ['name' => '表示件数', 'value' => $requestData['pageLimit']];
        //締年月
        $shimeNengetsuOutputText = $requestData['shimeNengetsu_Y'] . '/' . $requestData['shimeNengetsu_M'];
        $criteriaList[] = ['name' => '締年月', 'value' => $shimeNengetsuOutputText];

        //締日
        $dataCount = count($requestData['shimeDay']);
        if ($dataCount === 1) {
            $shimeDayOutputText = $requestData['shimeDayFirstSelected'];
        } else {
            $shimeDayOutputText = $requestData['shimeDayFirstSelected'] . ' 他' . ($dataCount - 1) . '締日';
        }
        $criteriaList[] = ['name' => '締日', 'value' => $shimeDayOutputText];

        //仕入先名
        $dataCount = count($requestData['shiiresaki']);
        if ($dataCount === 1) {
            $shiiresakiOutputText = $requestData['shiiresakiFirstSelected'];
        } else {
            $shiiresakiOutputText = $requestData['shiiresakiFirstSelected'] . ' 他' . ($dataCount - 1) . '仕入先';
        }
        $criteriaList[] = ['name' => '仕入先名', 'value' => $shiiresakiOutputText];

        //優先出力コード
        $preferredOutputCodeMethodList = ['0' => '仕入先コード', '1' => '自社仕入先コード'];
        $criteriaList[] = ['name' => '優先出力コード', 'value' => $preferredOutputCodeMethodList[$requestData['preferredOutputCodeMethod']]];

        //表示区分
        $displayKubunList = [ExistsFilter::ALL => '全て', '1' => '本締', '2' => '仮締'];
        $criteriaList[] = ['name' => '表示区分', 'value' => $displayKubunList[$requestData['displayKubun']]];

        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [W_バッチ連携抽出条件] 作成処理。
     *
     * @param string $createDateTime     作成日時
     * @param string $workCreateDateTime ワーク作成日時
     * @param array  $requestData        画面引継値
     * @return int 登録件数
     * @throws AspitException DBエラー発生時
     */
    public function insertWorkForPdf(string $createDateTime, string $workCreateDateTime, array $requestData): int
    {
        $result = 0;
        $aspitSession = $this->getAspitSession();
        $isTenpo = $aspitSession->workUserType() === UserType::TENPO;

        //帳票設定の取得
        $configurePdfDao = new ConfigurePdfDao($this->info);
        $configurePdf = $configurePdfDao->selectData($aspitSession->workComCode(), $aspitSession->logonUserId(), $this->programId);

        //・[W_バッチ連携抽出条件]
        $optionCriteria = [
            'formatPage'        => $configurePdf['formatPage'],
            'formatDate'        => $configurePdf['formatDate'],
            'formatTime'        => $configurePdf['formatTime'],
            'outputContents'    => $requestData['meisaiOutputContentsMethod'],
            'isTenpo'           => $isTenpo ? '1' : '0',
            'shimeNengetsu'     => $requestData['shimeNengetsu'],
            'shimeDayList'      => $requestData['shimeDay'],
            'priorityCodeKubun' => $requestData['preferredOutputCodeMethod'],
            'displayKubun'      => $requestData['displayKubun'],
        ];
        $batchCriteriaDao = new WBatchCriteriaDao($this->info);
        $result += $batchCriteriaDao->insertCriteria($createDateTime, '', '', $optionCriteria);

        //・バッチへの情報引継用に [WTK_支払通知書一覧] を登録
        $result += $this->insertCriteria_Shiiresaki($createDateTime, $workCreateDateTime);

        return $result;
    }

    /**
     * [WTK_支払伝票一覧] 登録処理。
     *
     * @param string $createDateTime     作成日時
     * @param string $workCreateDateTime ワーク作成日時
     * @return int 登録件数
     * @throws AspitException DBエラー発生時
     */
    private function insertCriteria_Shiiresaki(string $createDateTime, string $workCreateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTK_支払通知書一覧]
      (
       [作成日時]
      ,[AspitID]
      ,[仕入先CD]
      ,[自社仕入先CD]
      ,[仕入先略称]
      ,[支払通知書明細区分]
      ,[買掛締承認区分]
      ,[買掛締処理日時]
      ,[仮締承認ﾌﾗｸﾞ]
      ,[仮締処理日時]
      ,[仮締承認日時]
      ,[締区分]
      ,[出力ﾌﾗｸﾞ]
      ,[選択ﾌﾗｸﾞ]
      ,[出力順]
      ) 
SELECT :createDateTime
      ,[AspitID]
      ,[仕入先CD]
      ,[自社仕入先CD]
      ,[仕入先略称]
      ,[支払通知書明細区分]
      ,[買掛締承認区分]
      ,[買掛締処理日時]
      ,[仮締承認ﾌﾗｸﾞ]
      ,[仮締処理日時]
      ,[仮締承認日時]
      ,[締区分]
      ,[出力ﾌﾗｸﾞ]
      ,[選択ﾌﾗｸﾞ]
      ,[出力順]
  FROM [WTK_支払通知書一覧]
 WHERE [作成日時] = :workCreateDateTime
   AND [AspitID]  = :aspitId
   AND [選択ﾌﾗｸﾞ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('workCreateDateTime', $workCreateDateTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * プレビュー用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 削除行数
     */
    public function deletePreviewLogTables(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->deletePreviewLogAndCriteria($shoriId);
    }
    //endregion

    //region waitPreviewメソッドで利用するメソッド群
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewStatus(string $shoriId): string
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectPreviewStatus($shoriId);
    }

    /**
     * [L_プレビューログF].[ﾌｧｲﾙ名] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @param string $fcMode  FCモード
     * @return string [L_プレビューログF].[ﾌｧｲﾙ名]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewFileName(string $shoriId, string $fcMode): string
    {
        $dao = new LPreviewLogDao($this->info);
        try {
            $filePaths = $dao->selectPreviewFilePaths($shoriId, $fcMode, 'tkr042');
            $fileName = $filePaths[0];
            if (is_null($fileName)) {
                $fileName = '';
            }
        } catch (AspitNoRecordException $e) {
            $fileName = '';
        }
        return $fileName;
    }

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * プレビュー用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 更新行数
     */
    public function updatePreviewLogStatus_ProcessingToFailed($shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region loadHistoryLayerメソッドで利用するメソッド群
    /**
     * [L_プレビューログF] の取得処理。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_プレビューログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewLog(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_プレビュー検索条件F] の取得処理（プレビュー実行履歴の検索条件の取得）。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_プレビュー検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_プレビューログF] の取得処理（プレビューファイルパスの取得）。
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode
     * @param string $programId プログラムID
     * @return array [プレビュー指定用のファイル名, プレビューさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectPreviewFilePaths($shoriId, $fcmode, $programId);
    }
    //endregion
}
