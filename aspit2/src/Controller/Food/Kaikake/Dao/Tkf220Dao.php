<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake\Dao;

//インポート
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「買掛締承認」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 村井
 *           Rev 20.2.17   No.86 「請求書」「買掛承認」の画面仕様変更の件（s-1044） by 田中(瑞)
 */
class Tkf220Dao extends BaseAspitFoodDao
{
    //region フィールド
    /** @var string 軽減税率開始日 */
    private $newTaxRateStartDate = null;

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
     * 軽減税率開始日の取得処理。
     *
     * @return string 軽減税率開始日
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectNewTaxRateStartDate(): string
    {
        if ($this->newTaxRateStartDate !== null) {
            return $this->newTaxRateStartDate;
        }
        //SQL構築
        $sql = <<<SQL
SELECT
  [軽減税率開始日]
FROM [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
WHERE [ID] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        try {
            //単一項目取得
            $this->newTaxRateStartDate = $stmt->selectFirstData();
            return $this->newTaxRateStartDate;
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    //region ワークテーブル作成・取得処理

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
        $stmt = $this->getStmt_insertWorkByCriteria($createDateTime, $criteria);
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WK_買掛締承認].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WK_買掛締承認]
 WHERE [dbo].[WK_買掛締承認].[作成日時] = :createDateTime
 AND [dbo].[WK_買掛締承認].[AspitID] = :aspitId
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
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkByCriteria(string $createDateTime, array $criteria): AspitStatementForBatch
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WK_買掛締承認] 
(
  [作成日時]
 ,[AspitID]
 ,[仕入先CD]
 ,[企業CD]
 ,[企業名]
 ,[買掛税抜金額]
 ,[買掛消費税]
 ,[仮締日時]
 ,[承認日時]
 ,[選択区分]
 ,[仮締状態区分]
 ,[選択ﾌﾗｸﾞ]
 ,[行番号]
 ,[調整消費税金額]
) 
SELECT
  :createDateTime AS [作成日時]
 ,:aspitId AS [AspitID]
 ,:shiiresakiCode_01
 ,[M_企業仕入先].[企業CD]
 ,[M_企業].[企業略称]
 ,CASE WHEN :shimeNengetsu_01 < :newTaxRateStartDate_01
       THEN ISNULL([S_買掛仮締F].[当月仕入高], 0)
       ELSE ISNULL([S_買掛仮締F].[当月仕入高], 0) - 
            ISNULL([S_買掛仮締F].[当月仕入消費税高_内税消費税金額], 0)
       END AS [買掛税抜金額]
 ,CASE WHEN :shimeNengetsu_02 < :newTaxRateStartDate_02
       THEN ISNULL([S_買掛仮締F].[当月仕入消費税高], 0) - 
            ISNULL([WK].[調整外税消費税], 0)
       ELSE ISNULL([S_買掛仮締F].[当月仕入消費税高], 0) - 
            (ISNULL([WK].[調整外税消費税], 0) + ISNULL([WK].[調整内税消費税], 0))
       END AS [買掛消費税]
 ,RIGHT(LEFT([S_買掛仮締F].[仮締処理日時], 16), 11) AS [仮締日時]
 ,RIGHT(LEFT([S_買掛仮締F].[仮締承認日時], 16), 11) AS [承認日時]
 ,CASE WHEN ISNULL([M_企業仕入先].[買掛締承認区分], 0) = 1
       THEN CASE WHEN [S_買掛仮締F].[仮締承認ﾌﾗｸﾞ] = 0 THEN 1
                  WHEN [S_買掛仮締F].[仮締承認ﾌﾗｸﾞ] = 1 THEN 2 
                  ELSE 3 END 
       ELSE 3
      END AS [選択区分]
 ,CASE WHEN ISNULL([M_企業仕入先].[買掛締承認区分], 0) = 0 
       THEN 1
       WHEN ISNULL([M_企業仕入先].[買掛締承認区分], 0) = 1 
       THEN CASE WHEN [S_買掛仮締F].[仮締承認ﾌﾗｸﾞ] IS NULL THEN 2
                  WHEN [S_買掛仮締F].[仮締承認ﾌﾗｸﾞ] <> 0 THEN 3
                  ELSE 0 END
       ELSE 0
      END AS [仮締状態区分]
  ,CASE WHEN ISNULL([M_企業仕入先].[買掛締承認区分], 0) = 1
       THEN CASE WHEN [S_買掛仮締F].[仮締承認ﾌﾗｸﾞ] = 0 THEN 1
                  WHEN [S_買掛仮締F].[仮締承認ﾌﾗｸﾞ] = 1 THEN 0
                   ELSE 0 END 
       ELSE 0
      END AS [選択ﾌﾗｸﾞ]
  ,ROW_NUMBER() OVER (ORDER BY [M_企業仕入先].[企業CD]) AS [行番号]
  ,CASE WHEN :shimeNengetsu_03 < :newTaxRateStartDate_03
  THEN 調整外税消費税
  ELSE (調整外税消費税 + 調整内税消費税)
  END
FROM [M_企業仕入先] WITH(NOLOCK)
  INNER JOIN [M_企業]
    ON [M_企業].[企業CD] = [M_企業仕入先].[企業CD]
  INNER JOIN [S_買掛仮締F]
    ON [M_企業仕入先].[企業CD] = [S_買掛仮締F].[企業CD] 
   AND [M_企業仕入先].[仕入先CD] = [S_買掛仮締F].[仕入先CD]
   AND LEFT([S_買掛仮締F].[買掛締年月日], 7) = :shimeNengetsu_04
LEFT JOIN(
    SELECT  S_仕入伝票HF.仕入先CD
        , S_仕入伝票HF.企業CD
        , SUM(CASE WHEN 伝票区分 = 2 THEN ISNULL(店舗伝票外税消費税金額, 0) ELSE 0 END ) AS 調整外税消費税
        , SUM(CASE WHEN 伝票区分 = 2 THEN ISNULL(店舗伝票内税消費税金額, 0) ELSE 0 END ) AS 調整内税消費税
    FROM S_仕入伝票HF WITH(NOLOCK) 
        INNER JOIN [M_企業仕入先]
          ON [M_企業仕入先].[企業CD] = [S_仕入伝票HF].[企業CD]
         AND [M_企業仕入先].[仕入先CD] = [S_仕入伝票HF].[仕入先CD]
            LEFT JOIN [S_仕入伝票ｻﾌﾞHF] WITH(NOLOCK)
              ON [S_仕入伝票ｻﾌﾞHF].[企業CD] = [S_仕入伝票HF].[企業CD]
             AND [S_仕入伝票ｻﾌﾞHF].[企業伝票番号] = [S_仕入伝票HF].[企業伝票番号]
    WHERE [S_仕入伝票HF].[仕入先CD] = :shiiresakiCode_03
     AND [S_仕入伝票HF].[企業CD] = :kigyoCode_01
     AND [S_仕入伝票HF].[精算仕入日] 
         BETWEEN LEFT(dbo.fn_GetGetsudoHanni2(:shimeNengetsu_05, [M_企業仕入先].[締日], 1), 10)  
         AND    RIGHT(dbo.fn_GetGetsudoHanni2(:shimeNengetsu_06, [M_企業仕入先].[締日], 1), 10)
    GROUP BY [S_仕入伝票HF].[企業CD],[S_仕入伝票HF].[仕入先CD]) WK
    ON [M_企業仕入先].[仕入先CD] = [WK].[仕入先CD]
   AND [M_企業仕入先].[企業CD] = [WK].[企業CD]
WHERE [M_企業仕入先].[仕入先CD] = :shiiresakiCode_02
   AND [S_買掛仮締F].[仮締承認ﾌﾗｸﾞ] = :shonin
   AND [M_企業仕入先].[買掛締承認区分] = 1
SQL;

        $parameterInfoList = new ParameterInfoList();
        $aspitSession = $this->getAspitSession();

        // 検索条件.承認=すべて、の場合
        if ($criteria['shonin'] === ExistsFilter::ALL) {
            $sql = str_replace("INNER JOIN [S_買掛仮締F]", "LEFT JOIN [S_買掛仮締F]", $sql);
            $sql = str_replace("AND [S_買掛仮締F].[仮締承認ﾌﾗｸﾞ] = :shonin", "", $sql);
            $sql = str_replace("AND [M_企業仕入先].[買掛締承認区分] = 1", "", $sql);
        } else {
            $parameterInfoList->addIntValue('shonin', $criteria['shonin']);
        }

        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('newTaxRateStartDate_01', $this->selectNewTaxRateStartDate());
        $parameterInfoList->addStrValue('newTaxRateStartDate_02', $this->selectNewTaxRateStartDate());
        $parameterInfoList->addStrValue('newTaxRateStartDate_03', $this->selectNewTaxRateStartDate());
        $parameterInfoList->addIntValue('shiiresakiCode_01', $aspitSession->workComCode());
        $parameterInfoList->addIntValue('shiiresakiCode_02', $aspitSession->workComCode());
        $parameterInfoList->addIntValue('shiiresakiCode_03', $aspitSession->workComCode());
        $parameterInfoList->addIntValue('kigyoCode_01', $aspitSession->workComCode());
        $parameterInfoList->addStrValue('shimeNengetsu_01', $criteria['shimeNengetsu']);
        $parameterInfoList->addStrValue('shimeNengetsu_02', $criteria['shimeNengetsu']);
        $parameterInfoList->addStrValue('shimeNengetsu_03', $criteria['shimeNengetsu']);
        $parameterInfoList->addStrValue('shimeNengetsu_04', $criteria['shimeNengetsu']);
        $parameterInfoList->addStrValue('shimeNengetsu_05', $criteria['shimeNengetsu']);
        $parameterInfoList->addStrValue('shimeNengetsu_06', $criteria['shimeNengetsu']);

        //プリペアドステートメント
        $stmt = $this->prepareForBatch($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //バインド済みステートメントを返す
        return $stmt;
    }

    /**
     * [WK_買掛締承認]ワークデータにチェックボックス表示のデータがあるか
     *
     *
     * @param string $createDateTime 作成日時
     * @return bool 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMeisaiCheckboxAll(string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [WK_買掛締承認] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [選択区分] NOT IN(2,3)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [WK_買掛締承認]表示ページ範囲外でチェックされている項目が存在するか
     *
     *
     * @param string     $createDateTime 作成日時
     * @param PagingItem $pagingData     ページネーション用
     * @return bool 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMeisaiSelectCheck(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [WK_買掛締承認] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [選択ﾌﾗｸﾞ] = 1
  AND [行番号] NOT BETWEEN :rowNumberFrom AND :rowNumberTo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [WK_買掛締承認]レコード取得処理（ページネーションあり）。
     *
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
 FROM [WK_買掛締承認] WITH(NOLOCK)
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
  [企業名]
 ,[売掛税抜金額]
 ,[売掛消費税] 
 ,[買掛税抜金額]
 ,[買掛消費税]
 ,[税抜金額差異]
 ,[消費税差異]
 ,[仮締日時]
 ,[承認日時]
 ,[選択区分]
 ,[仮締状態区分]
 ,[選択ﾌﾗｸﾞ]
 ,[行番号]
 ,[調整消費税金額]
FROM [WK_買掛締承認] WITH(NOLOCK)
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

    //region 更新処理
    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WK_買掛締承認] SET
  [選択ﾌﾗｸﾞ] = :select
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] = :number
SQL;
        if (array_key_exists('maxKey', $requestData)) {
            $maxKey = (int)$requestData['maxKey'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                $requestData += [
                    'select_' . $key => '0',
                    'number_' . $key => '0',
                ];

                if ($this->notEmpty($requestData['number_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('select', $requestData['select_' . $key]);
                    $stmt->bindIntValue('number', $requestData['number_' . $key]);
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WK_買掛締承認]レ売掛金額・差異金額の計算
     * 重い処理のため、表示分だけ対応する
     *
     * @param string     $createDateTime 作成日時
     * @param string     $shimeNengetsu  締年月
     * @param PagingItem $pagingData     ページネーション用
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkCalculated(string $createDateTime, string $shimeNengetsu, PagingItem $pagingData)
    {
        $aspitSession = $this->getAspitSession();
        //UPDATE対象を取得
        //SQL構築
        $sql = <<<SQL
SELECT
  [WK_買掛締承認].[企業CD]
 ,LEFT(dbo.fn_GetGetsudoHanni2(:shimeNengetsu_01, [M_企業仕入先].[締日], 1), 10) AS [月度開始日]
 ,RIGHT(dbo.fn_GetGetsudoHanni2(:shimeNengetsu_02, [M_企業仕入先].[締日], 1), 10) AS [月度終了日]
FROM [WK_買掛締承認]
  LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
         ON [M_企業仕入先].[企業CD] = [WK_買掛締承認].[企業CD]
   AND [M_企業仕入先].[仕入先CD] = [WK_買掛締承認].[仕入先CD]
 WHERE [WK_買掛締承認].[作成日時] = :createDateTime
   AND [WK_買掛締承認].[AspitID] = :aspitId
   AND [WK_買掛締承認].[仮締状態区分] <> 1
   AND [WK_買掛締承認].[売掛税抜金額] Is Null
   AND [WK_買掛締承認].[行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('shimeNengetsu_01', $shimeNengetsu);
        $stmt->bindStrValue('shimeNengetsu_02', $shimeNengetsu);
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //更新処理
        $kigyoList = $stmt->selectArrayData();

        if ($this->notEmpty($kigyoList)) {
            $newTaxRateStartDate = $this->selectNewTaxRateStartDate();
            foreach ($kigyoList as $item) {
                //SQL構築(売掛金額更新)
                $sql = <<<SQL
UPDATE [WK_買掛締承認]
   SET [売掛税抜金額] = ISNULL(WK.[売掛税抜金額], 0)
      ,[売掛消費税] = ISNULL(WK.[売掛消費税], 0)
FROM [WK_買掛締承認]
   LEFT JOIN
    (SELECT  [S_売上伝票HF].[仕入先CD]
            ,[S_売上伝票HF].[企業CD]
            ,CASE WHEN :shimeNengetsu_01 < LEFT(:newTaxRateStartDate_01, 7) 
                   THEN SUM(CASE WHEN [伝票区分] = 1 THEN -1 ELSE 1 END * [伝票合計金額])
                   ELSE SUM(CASE WHEN [伝票区分] = 1 THEN -1 ELSE 1 END * [伝票合計金額] - ISNULL([伝票内税消費税金額], 0))
                   END AS [売掛税抜金額]
            ,CASE WHEN :shimeNengetsu_02 < LEFT(:newTaxRateStartDate_02, 7)
                   THEN SUM(CASE WHEN [伝票区分] = 1 THEN -1 ELSE 1 END * [伝票外税消費税金額])
                   ELSE SUM(CASE WHEN [伝票区分] = 1 THEN -1 ELSE 1 END * [伝票外税消費税金額] + ISNULL([伝票内税消費税金額], 0))
                   END AS [売掛消費税]
     FROM [S_売上伝票HF] WITH(NOLOCK)
       LEFT JOIN [S_売上伝票ｻﾌﾞHF] WITH(NOLOCK)
              ON [S_売上伝票ｻﾌﾞHF].[企業CD] = [S_売上伝票HF].[企業CD]
             AND [S_売上伝票ｻﾌﾞHF].企業伝票番号 = [S_売上伝票HF].[企業伝票番号]
     WHERE [S_売上伝票HF].[仕入先CD] = :shiiresakiCode
       AND [S_売上伝票HF].[企業CD] = :kigyoCode_01
       AND [S_売上伝票HF].[売上日] BETWEEN :startDate AND :endDate
    GROUP BY [S_売上伝票HF].[仕入先CD]
             ,[S_売上伝票HF].[企業CD]
    ) WK
     ON [WK_買掛締承認].[仕入先CD] = WK.[仕入先CD]
    AND [WK_買掛締承認].[企業CD] = WK.[企業CD]
WHERE [WK_買掛締承認].[作成日時] = :createDateTime
  AND [WK_買掛締承認].[AspitID] = :aspitId
  AND [WK_買掛締承認].[企業CD] = :kigyoCode_02
  AND [WK_買掛締承認].[仮締日時] IS NOT NULL
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindStrValue('shimeNengetsu_01', $shimeNengetsu);
                $stmt->bindStrValue('shimeNengetsu_02', $shimeNengetsu);
                $stmt->bindStrValue('newTaxRateStartDate_01', $newTaxRateStartDate);
                $stmt->bindStrValue('newTaxRateStartDate_02', $newTaxRateStartDate);
                $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
                $stmt->bindIntValue('kigyoCode_01', $item['企業CD']);
                $stmt->bindIntValue('kigyoCode_02', $item['企業CD']);
                $stmt->bindStrValue('startDate', $item['月度開始日']);
                $stmt->bindStrValue('endDate', $item['月度終了日']);
                //更新処理
                $stmt->executeSql();

                //SQL構築(差異金額更新)
                $sql = <<<SQL
UPDATE [WK_買掛締承認] SET
  [税抜金額差異] = ISNULL([売掛税抜金額], 0) - ISNULL([買掛税抜金額], 0)
 ,[消費税差異] = ISNULL([売掛消費税], 0) - ISNULL([買掛消費税], 0)
FROM [WK_買掛締承認]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [企業CD] = :kigyoCode
  AND [WK_買掛締承認].[仮締日時] IS NOT NULL
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('kigyoCode', $item['企業CD']);
                //更新処理
                $stmt->executeSql();
            }
        }

        return;
    }

    /**
     * 選択フラグの全選択・全選択解除承認処理。
     *
     * @param string $createDateTime 作成日時
     * @param bool   $checked        true:選択フラグを「選択(1)」にする
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkCheck(string $createDateTime, bool $checked): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WK_買掛締承認] SET
  [選択ﾌﾗｸﾞ] = :select
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [選択区分] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('select', $checked ? '1' : '0');
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * 承認処理
     *
     * @param string $createDateTime 作成日時
     * @param string $shimeNengetsu  締年月
     * @param string $updateDateTime 更新日付
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateShonin(string $createDateTime, string $shimeNengetsu, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [S_買掛仮締F] SET
 [仮締承認ﾌﾗｸﾞ] = 1
,[仮締承認日時] = :updateDateTime
FROM [S_買掛仮締F]
  INNER JOIN [WK_買掛締承認]
    ON [WK_買掛締承認].[企業CD] = [S_買掛仮締F].[企業CD] 
   AND [WK_買掛締承認].[仕入先CD] = [S_買掛仮締F].[仕入先CD]
WHERE [WK_買掛締承認].[作成日時] = :createDateTime
  AND [WK_買掛締承認].[AspitID] = :aspitId
  AND [WK_買掛締承認].[選択ﾌﾗｸﾞ] = 1
  AND LEFT([S_買掛仮締F].[買掛締年月日], 7) = :shimeNengetsu
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('shimeNengetsu', $shimeNengetsu);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion
}
