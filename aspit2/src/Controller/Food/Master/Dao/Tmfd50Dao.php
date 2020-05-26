<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「FC管理マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 20.5.21  No.72 FC請求の適格請求書対応（s-1017） 新規作成 by 川村
 */
class Tmfd50Dao extends BaseAspitFoodDao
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

    //region ワークテーブルの操作関連のサンプルメソッド群

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime [W_FC管理].[作成日時]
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
     * @param string $createDateTime [W_FC管理].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[W_FC管理]
 WHERE [dbo].[W_FC管理].[作成日時] = :createDateTime
 AND [dbo].[W_FC管理].[AspitID] = :aspitId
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
     * @param string $createDateTime [W_FC管理].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_FC管理] (
 [作成日時]
,[AspitID]
,[FCｼﾞｰ企業CD]
,[FCｼﾞｰ企業名称]
,[設定]
,[行番号]
)
SELECT
 :createDateTime AS 作成日時
,:aspitId AS AspitID
,FCｼﾞｰ企業.[FCｵｰﾅｰ企業CD] AS FCｼﾞｰ企業ｺｰﾄﾞ
,[M_企業].[企業略称] AS FCｼﾞｰ企業名称
,CASE WHEN [M_FC管理2020].[企業CD] IS NOT NULL THEN 1 ELSE 0 END AS 設定
,NULL AS 行番号
 FROM (
   SELECT
    [M_店舗].[企業CD]
   ,[M_店舗].[FCｵｰﾅｰ企業CD]
    FROM [M_店舗] WITH(NOLOCK)
    LEFT JOIN [M_企業] WITH(NOLOCK)
      ON [M_店舗].[FCｵｰﾅｰ企業CD] = [M_企業].[企業CD]
    WHERE [M_店舗].[企業CD] = :workComCode_1
      AND [M_店舗].[FCｵｰﾅｰ企業CD] <> 0
   UNION
   SELECT
    [M_店舗].[FCｻﾞｰ企業CD] AS 企業CD
   ,[M_店舗].[企業CD] AS FCｵｰﾅｰ企業CD
    FROM [M_店舗] WITH(NOLOCK)
    LEFT JOIN [M_企業] WITH(NOLOCK)
      ON [M_店舗].[企業CD] = [M_企業].[企業CD]
    WHERE [M_店舗].[FCｻﾞｰ企業CD] = :workComCode_2
 ) AS FCｼﾞｰ企業
 LEFT JOIN [M_企業] WITH(NOLOCK)
   ON FCｼﾞｰ企業.[FCｵｰﾅｰ企業CD] = [M_企業].[企業CD]
 LEFT JOIN [M_FC管理2020] WITH(NOLOCK)
   ON FCｼﾞｰ企業.[企業CD] = [M_FC管理2020].[企業CD]
   AND FCｼﾞｰ企業.[FCｵｰﾅｰ企業CD] = M_FC管理2020.[FCｵｰﾅｰ企業CD]
 WHERE [FCｼﾞｰ企業].[FCｵｰﾅｰ企業CD] BETWEEN :codeFrom AND :codeTo
   AND [M_企業].[企業略称] LIKE :nameLike
   AND [M_FC管理2020].[企業CD] IS NULL
SQL;
        $parameterInfoList = new ParameterInfoList();
        $workComCode = $this->getAspitSession()->workComCode();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('workComCode_1', $workComCode);
        $parameterInfoList->addIntValue('workComCode_2', $workComCode);

        //FCｼﾞｰ企業CD
        $criteria['fcSeeKigyoCodeFrom'] = ctype_digit($criteria['fcSeeKigyoCodeFrom']) ? (int)$criteria['fcSeeKigyoCodeFrom'] : 0;
        $criteria['fcSeeKigyoCodeTo'] = ctype_digit($criteria['fcSeeKigyoCodeTo']) ? (int)$criteria['fcSeeKigyoCodeTo'] : 99999999;
        $parameterInfoList->addIntValue('codeFrom', $criteria['fcSeeKigyoCodeFrom']);
        $parameterInfoList->addIntValue('codeTo', $criteria['fcSeeKigyoCodeTo']);

        //FCｼﾞｰ企業名称
        if ($this->notEmpty($criteria['fcSeeKigyoName'])) {
            $nameLike = $this->formatToFuzzySearch($criteria['fcSeeKigyoName']);
            $parameterInfoList->addStrValue('nameLike', $nameLike);
        } else {
            $sql = str_replace('AND [M_企業].[企業略称] LIKE :nameLike', '', $sql);
        }

        //設定
        switch ($criteria['setting']) {
            case ExistsFilter::NOT_EXISTS:  //設定無しのみ
                //そのまま
                break;
            case ExistsFilter::EXISTS:      //設定有りのみ
                //置き換え
                $sql = str_replace('AND [M_FC管理2020].[企業CD] IS NULL', 'AND [M_FC管理2020].[企業CD] IS NOT NULL', $sql);
                break;
            case ExistsFilter::ALL:         //全て
                //条件削除
                $sql = str_replace('AND [M_FC管理2020].[企業CD] IS NULL', '', $sql);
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
     * @param string $createDateTime [W_FC管理].[作成日時]）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [W_FC管理] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [W_FC管理].[作成日時]
,[W_FC管理].[AspitID]
,[W_FC管理].[FCｼﾞｰ企業CD]
,ROW_NUMBER() OVER (ORDER BY [W_FC管理].[FCｼﾞｰ企業CD]) AS 行番号
 FROM [W_FC管理]
 WHERE [W_FC管理].[作成日時] = :createDateTime
 AND [W_FC管理].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [W_FC管理].[作成日時]
 AND TMP.[AspitID] = [W_FC管理].[AspitID]
 AND TMP.[FCｼﾞｰ企業CD] = [W_FC管理].[FCｼﾞｰ企業CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [W_FC管理]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime 検索日時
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
 FROM [W_FC管理] WITH(NOLOCK)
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
 [FCｼﾞｰ企業CD]
,[FCｼﾞｰ企業名称]
,CASE WHEN [設定] = 1 THEN N'有' ELSE '' END AS 設定
 FROM [W_FC管理] WITH(NOLOCK)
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

    //region FC管理マスタ設定レイヤでの利用を想定したサンプルメソッド群

    /**
     * 課金対象仕入先リストの取得処理。
     *
     * @param string $fcSeeKigyoCode 選択FCｼﾞｰ企業CD
     * @return array 課金対象仕入先リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiiresakiList(string $fcSeeKigyoCode): array
    {
        $sql = <<<SQL
SELECT DISTINCT
 店舗仕入先選択.[仕入先CD]
,[M_仕入先].[仕入先名称]
 FROM (
   SELECT
    [M_店舗仕入先選択].[企業CD]
   ,[M_店舗仕入先選択].[店舗CD]
   ,[M_店舗仕入先選択].[仕入先CD]
   ,FCｼﾞｰ企業.[FCｵｰﾅｰ企業CD]
    FROM [M_店舗仕入先選択] WITH(NOLOCK)
    INNER JOIN (
      SELECT
       [M_店舗].[企業CD]
      ,[M_店舗].[FCｵｰﾅｰ企業CD]
      ,[M_店舗].[店舗CD]
       FROM [M_店舗] WITH(NOLOCK)
       LEFT JOIN [M_企業] WITH(NOLOCK)
         ON [M_店舗].[FCｵｰﾅｰ企業CD] = [M_企業].[企業CD]
       WHERE [M_店舗].[企業CD] = :workComCode_1
         AND [M_店舗].[FCｵｰﾅｰ企業CD] <> 0
    ) AS FCｼﾞｰ企業
      ON [M_店舗仕入先選択].[企業CD] = FCｼﾞｰ企業.[企業CD]
      AND [M_店舗仕入先選択].[店舗CD] = FCｼﾞｰ企業.[店舗CD]
      AND FCｼﾞｰ企業.[FCｵｰﾅｰ企業CD] = :fcSeeKigyoCode_1
   UNION
   SELECT
    FCｼﾞｰ企業.[企業CD]
   ,[M_店舗仕入先選択].[店舗CD]
   ,[M_店舗仕入先選択].[仕入先CD]
   ,FCｼﾞｰ企業.[FCｵｰﾅｰ企業CD]
    FROM [M_店舗仕入先選択] WITH(NOLOCK)
    INNER JOIN (
      SELECT
       [M_店舗].[FCｻﾞｰ企業CD] AS 企業CD
      ,[M_店舗].[企業CD] AS FCｵｰﾅｰ企業CD
      ,[M_店舗].[店舗CD]
       FROM [M_店舗] WITH(NOLOCK)
       LEFT JOIN [M_企業] WITH(NOLOCK)
         ON [M_店舗].[企業CD] = [M_企業].[企業CD]
       WHERE [M_店舗].[FCｻﾞｰ企業CD] = :workComCode_2
    ) AS FCｼﾞｰ企業
      ON [M_店舗仕入先選択].[企業CD] = FCｼﾞｰ企業.[FCｵｰﾅｰ企業CD]
      AND [M_店舗仕入先選択].[店舗CD] = FCｼﾞｰ企業.[店舗CD]
      AND FCｼﾞｰ企業.[FCｵｰﾅｰ企業CD] = :fcSeeKigyoCode_2
 ) AS 店舗仕入先選択
 LEFT JOIN [M_仕入先] WITH(NOLOCK)
   ON 店舗仕入先選択.[仕入先CD] = [M_仕入先].[仕入先CD]
 LEFT JOIN [M_FC課金対象外仕入先] WITH(NOLOCK)
   ON 店舗仕入先選択.[企業CD] = [M_FC課金対象外仕入先].[企業CD]
   AND 店舗仕入先選択.[仕入先CD] = [M_FC課金対象外仕入先].[仕入先CD]
   AND 店舗仕入先選択.[FCｵｰﾅｰ企業CD] = [M_FC課金対象外仕入先].[FCｵｰﾅｰ企業CD]
WHERE M_FC課金対象外仕入先.[企業CD] IS NULL
SQL;
        $workComCode = $this->getAspitSession()->workComCode();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode_1', $workComCode);
        $stmt->bindIntValue('workComCode_2', $workComCode);
        $stmt->bindIntValue('fcSeeKigyoCode_1', $fcSeeKigyoCode);
        $stmt->bindIntValue('fcSeeKigyoCode_2', $fcSeeKigyoCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion
    
    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * [Z_プロトタイプ設定]のレコード更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ設定].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_プロトタイプ設定] SET
 [名称検索可否] = :enableSearchName
,[数量最小値] = :minAmount
,[数量最大値] = :maxAmount
,[ﾕｰｻﾞID] = :logonUserId
,[更新日付] = :updateDateTime
 WHERE [ID] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindBoolValue('enableSearchName', $requestData['enableSearchName'] === EnableFilter::ENABLE);
        $stmt->bindIntValue('minAmount', $requestData['minAmount']);
        $stmt->bindIntValue('maxAmount', $requestData['maxAmount']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WZ_PHPプロトタイプ用]による[Z_プロトタイプ用]のレコード更新・削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: ※MERGE文のサンプルとしてINSERTも書いておく。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [Z_プロトタイプ用] USING
(SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[削除フラグ]
,:logonUserId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 ON TMP.[プロトタイプCD] = [Z_プロトタイプ用].[プロトタイプCD]
 WHEN MATCHED AND [削除フラグ] = 1 THEN
 DELETE
 WHEN MATCHED AND [削除フラグ] = 0 THEN
 UPDATE SET
 [プロトタイプ名称] = TMP.[プロトタイプ名称]
,[プロトタイプ区分] = TMP.[プロトタイプ区分]
,[プロトタイプ数量] = TMP.[プロトタイプ数量]
,[プロトタイプ倍率] = TMP.[プロトタイプ倍率]
,[プロトタイプファイル名] = TMP.[プロトタイプファイル名]
 WHEN NOT MATCHED THEN
 INSERT
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[プロトタイプCD]
,TMP.[プロトタイプ名称]
,TMP.[プロトタイプ区分]
,TMP.[プロトタイプ数量]
,TMP.[プロトタイプ倍率]
,TMP.[プロトタイプファイル名]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    //region insertメソッドでの利用を想定したサンプルメソッド
    /**
     * [Z_プロトタイプ用]のレコード登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData, string $updateDateTime)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [Z_プロトタイプ用]
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:prototypeCode
,:prototypeName
,:prototypeKubun
,:prototypeAmount
,:prototypeRate
,:prototypeFileName
,:logonUserId
,:updateDateTime
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('prototypeCode', $requestData['code']);
        $stmt->bindStrValue('prototypeName', $requestData['name']);
        $stmt->bindIntValue('prototypeKubun', $requestData['kubun']);
        $stmt->bindIntValue('prototypeAmount', $requestData['amount']);
        $stmt->bindDecValue('prototypeRate', $requestData['rate']);
        $stmt->bindStrValue('prototypeFileName', $requestData['fileName']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }
    //endregion

}
