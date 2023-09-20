<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;

/**
 * 食の安心用の「メーカー」検索レイヤ表示処理用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.9.11  V2A9-98 食の安心情報サービス　リニューアル（s-1162） by 吉村
 */
class SfMakerSearchLayerDao extends BaseAspitFoodDao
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
     * 検索レイヤ用リストデータ取得処理。
     *
     * @param array      $requestData 検索条件
     * @param PagingItem $pagingData  ページネーション用
     * @return PagingItem
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageData(array $requestData, PagingItem $pagingData): PagingItem
    {
        $isFinet = $this->selectIsFinet();
        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();
        switch ($aspitSession->workUserType()) {
            case UserType::SHIIRE:
                //★仕入先の場合★
                $sql = <<<SQL
SELECT DISTINCT
 [M_FDB商品情報_商品基本他].[メーカー名（正式メーカー名）] AS メーカー名
 FROM [M_FDB商品情報_商品基本他] WITH(NOLOCK)
 LEFT JOIN
 (SELECT
   [ASPITﾒｰｶｰCD]
  ,[メーカーコード]
  ,[メーカープライベートコード]
  ,[共通商品コード]
  ,MAX([指定業者CD]) AS 指定業者CD
   FROM [VM_FDBﾒｰｶｰ登録商品] WITH(NOLOCK)
  WHERE [指定業者CD] IN (0, :workComCode_1)
  GROUP BY
   [ASPITﾒｰｶｰCD]
  ,[メーカーコード]
  ,[メーカープライベートコード]
  ,[共通商品コード]
 ) AS TEMP_FDBﾒｰｶｰ登録商品
   ON [M_FDB商品情報_商品基本他].[業者CD] = 0
  AND TEMP_FDBﾒｰｶｰ登録商品.[メーカーコード]             = [M_FDB商品情報_商品基本他].[メーカーコード]
  AND TEMP_FDBﾒｰｶｰ登録商品.[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
  AND TEMP_FDBﾒｰｶｰ登録商品.[共通商品コード]             = [M_FDB商品情報_商品基本他].[共通商品コード]
 LEFT JOIN [VM_FDBﾒｰｶｰ登録商品] WITH(NOLOCK)
   ON [VM_FDBﾒｰｶｰ登録商品].[ASPITﾒｰｶｰCD]                = TEMP_FDBﾒｰｶｰ登録商品.[ASPITﾒｰｶｰCD]
  AND [VM_FDBﾒｰｶｰ登録商品].[メーカーコード]             = TEMP_FDBﾒｰｶｰ登録商品.[メーカーコード]
  AND [VM_FDBﾒｰｶｰ登録商品].[メーカープライベートコード] = TEMP_FDBﾒｰｶｰ登録商品.[メーカープライベートコード]
  AND [VM_FDBﾒｰｶｰ登録商品].[共通商品コード]             = TEMP_FDBﾒｰｶｰ登録商品.[共通商品コード]
  AND [VM_FDBﾒｰｶｰ登録商品].[指定業者CD]                 = TEMP_FDBﾒｰｶｰ登録商品.[指定業者CD]
 LEFT JOIN [M_FDBASPIT使用期間] WITH(NOLOCK)
   ON [M_FDBASPIT使用期間].[業者CD]                     = [M_FDB商品情報_商品基本他].[業者CD]
  AND [M_FDBASPIT使用期間].[メーカーコード]             = [M_FDB商品情報_商品基本他].[メーカーコード]
  AND [M_FDBASPIT使用期間].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
  AND [M_FDBASPIT使用期間].[共通商品コード]             = [M_FDB商品情報_商品基本他].[共通商品コード]
 LEFT JOIN [M_FDB商品関連] WITH(NOLOCK)
   ON [M_FDB商品関連].[業者CD]                     = [M_FDB商品情報_商品基本他].[業者CD]
  AND [M_FDB商品関連].[メーカーコード]             = [M_FDB商品情報_商品基本他].[メーカーコード]
  AND [M_FDB商品関連].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
  AND [M_FDB商品関連].[共通商品コード]             = [M_FDB商品情報_商品基本他].[共通商品コード]
 LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
   ON [M_業者企業食材].[業者CD]     = [M_FDB商品関連].[業者CD]
  AND [M_業者企業食材].[業者食材CD] = [M_FDB商品関連].[業者食材CD]
 WHERE ([M_FDB商品情報_商品基本他].[業者CD] = :workComCode_2
 OR
 (    [M_FDB商品情報_商品基本他].[業者CD] = 0
  AND [VM_FDBﾒｰｶｰ登録商品].[FDB取込ﾌﾗｸﾞ] = 0
  AND [VM_FDBﾒｰｶｰ登録商品].[非公開ﾌﾗｸﾞ] = 0
  AND ISNULL(NULLIF([M_FDBASPIT使用期間].[ASPIT使用開始日], ''), '0000/00/00') <= FORMAT(GETDATE(), 'yyyy/MM/dd')
  AND ISNULL(NULLIF([M_FDBASPIT使用期間].[ASPIT使用終了日], ''), '9999/99/99') >= FORMAT(DATEADD(YEAR, -1, GETDATE()), 'yyyy/MM/dd')
 )
 OR
 ('_ファイネットからの登録情報_')
)
 AND [M_FDB商品情報_商品基本他].[メーカー名（正式メーカー名）] IS NOT NULL
 AND [M_FDB商品情報_商品基本他].[メーカー名（正式メーカー名）] > ''
SQL;
                $parameterInfoList->addIntValue('workComCode_1', $aspitSession->workComCode());
                $parameterInfoList->addIntValue('workComCode_2', $aspitSession->workComCode());
                if ($isFinet) {
                    $replace = <<<REPLACE
      [M_FDB商品情報_商品基本他].[業者CD] = 0
  AND [VM_FDBﾒｰｶｰ登録商品].[FDB取込ﾌﾗｸﾞ] = 1
  AND [VM_FDBﾒｰｶｰ登録商品].[非公開ﾌﾗｸﾞ] = 0
  AND [VM_FDBﾒｰｶｰ登録商品].[ASPITﾒｰｶｰCD] = 0
  AND [VM_FDBﾒｰｶｰ登録商品].[企業公開商品ﾌﾗｸﾞ] = 0
REPLACE;
                } else {
                    $replace = <<<REPLACE
      [VM_FDBﾒｰｶｰ登録商品].[FDB取込ﾌﾗｸﾞ] = 1
  AND [VM_FDBﾒｰｶｰ登録商品].[指定業者CD] = :workComCode_3
  AND [VM_FDBﾒｰｶｰ登録商品].[企業公開商品ﾌﾗｸﾞ] = 1
REPLACE;
                    $parameterInfoList->addIntValue('workComCode_3', $aspitSession->workComCode());
                }
                $sql = str_replace("'_ファイネットからの登録情報_'", $replace, $sql);
                break;
            case UserType::HONBU:
            case UserType::TENPO:
            default:
                //★企業の場合★
                $sql = <<<SQL
SELECT DISTINCT
 [M_FDB商品情報_商品基本他].[メーカー名（正式メーカー名）] AS メーカー名
 FROM [M_FDB商品情報_商品基本他] WITH(NOLOCK)
 INNER JOIN
 (SELECT * FROM [M_FDB公開商品] WITH(NOLOCK)
  WHERE EXISTS
  (SELECT * FROM [M_FDB公開商品] AS TMP WITH(NOLOCK)
   WHERE TMP.[業者CD]                   = [M_FDB公開商品].[業者CD]
   AND TMP.[メーカーコード]             = [M_FDB公開商品].[メーカーコード]
   AND TMP.[メーカープライベートコード] = [M_FDB公開商品].[メーカープライベートコード]
   AND TMP.[共通商品コード]             = [M_FDB公開商品].[共通商品コード]
   AND TMP.[企業CD] IN (0, :workComCode_1)
   HAVING MAX(TMP.[企業CD]) = [M_FDB公開商品].[企業CD]
  )
 ) AS M_FDB公開商品
   ON M_FDB公開商品.[業者CD]                     = [M_FDB商品情報_商品基本他].[業者CD]
  AND M_FDB公開商品.[メーカーコード]             = [M_FDB商品情報_商品基本他].[メーカーコード]
  AND M_FDB公開商品.[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
  AND M_FDB公開商品.[共通商品コード]             = [M_FDB商品情報_商品基本他].[共通商品コード]
 LEFT JOIN
 (SELECT
   :workComCode_2 AS 企業CD
  ,[業者CD]
  ,CASE WHEN [FDBFLG] = 0 THEN [業者CD] ELSE 0 END AS 変換業者CD
  ,[業者食材CD]
  ,[メーカーコード]
  ,[メーカープライベートコード]
  ,[共通商品コード]
   FROM [M_FDB商品関連] WITH(NOLOCK)
  WHERE EXISTS
  (SELECT * FROM [M_FDB商品関連] AS TMP WITH(NOLOCK)
   WHERE TMP.[業者CD]   = [M_FDB商品関連].[業者CD]
   AND TMP.[業者食材CD] = [M_FDB商品関連].[業者食材CD]
   AND TMP.[企業CD] IN (0, :workComCode_3)
   HAVING MAX(TMP.[企業CD]) = [M_FDB商品関連].[企業CD]
  )
 ) AS M_FDB商品関連
   ON M_FDB商品関連.[変換業者CD]                 = [M_FDB商品情報_商品基本他].[業者CD]
  AND M_FDB商品関連.[メーカーコード]             = [M_FDB商品情報_商品基本他].[メーカーコード]
  AND M_FDB商品関連.[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
  AND M_FDB商品関連.[共通商品コード]             = [M_FDB商品情報_商品基本他].[共通商品コード]
 LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
   ON ([M_業者企業食材].[企業CD]    = [M_FDB商品関連].[企業CD] OR M_FDB商品関連.[企業CD] = 0)
  AND [M_業者企業食材].[業者CD]     = [M_FDB商品関連].[業者CD]
  AND [M_業者企業食材].[業者食材CD] = [M_FDB商品関連].[業者食材CD]
 WHERE [M_FDB商品情報_商品基本他].[メーカー名（正式メーカー名）] IS NOT NULL
   AND [M_FDB商品情報_商品基本他].[メーカー名（正式メーカー名）] > ''
SQL;
                $parameterInfoList->addIntValue('workComCode_1', $aspitSession->workComCode());
                $parameterInfoList->addIntValue('workComCode_2', $aspitSession->workComCode());
                $parameterInfoList->addIntValue('workComCode_3', $aspitSession->workComCode());
                break;
        }
        if ($requestData['fdbKbn']) {
            $sql .= " AND [M_業者企業食材].[業者CD] IN (SELECT [企業CD] FROM [M_FDBﾄｰﾎｰ企業CD] WITH(NOLOCK))";
        }
        if ($requestData['name']) {
            $sql .= " AND ([M_FDB商品情報_商品基本他].[メーカー名（正式メーカー名）] LIKE :name_1 OR [M_FDB商品情報_商品基本他].[メーカー名（正式メーカーカナ名）] LIKE :name_2)";
            $nameLike = $this->formatToFuzzySearch($requestData['name']);
            $parameterInfoList->addStrValue('name_1', $nameLike);
            $parameterInfoList->addStrValue('name_2', $nameLike);
        }
        if ($aspitSession->workUserType() === UserType::HONBU || $aspitSession->workUserType() === UserType::TENPO) {
            //企業の場合、自社登録商品情報も含める
            $sql .= " UNION ";
            $sql .= <<<SQL_PARTS
 SELECT DISTINCT
 [メーカー名（正式メーカー名）] AS メーカー名
 FROM [M_FDB商品情報_商品基本他_企業] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode_4
 AND [メーカー名（正式メーカー名）] IS NOT NULL
 AND [メーカー名（正式メーカー名）] > ''
SQL_PARTS;
            $parameterInfoList->addIntValue('workComCode_4', $aspitSession->workComCode());
            if ($requestData['name']) {
                $sql .= " AND ([メーカー名（正式メーカー名）] LIKE :name_3 OR [メーカー名（正式メーカーカナ名）] LIKE :name_4)";
                $nameLike = $this->formatToFuzzySearch($requestData['name']);
                $parameterInfoList->addStrValue('name_3', $nameLike);
                $parameterInfoList->addStrValue('name_4', $nameLike);
            }
        }
        $sql .= " ORDER BY メーカー名";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->selectPageData($pagingData);
    }

    /**
     * Finet参加仕入先かどうかを判定して取得する
     *
     * @return bool true:Finet参加、false:Finet不参加
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectIsFinet(): bool
    {
        $sql = 'SELECT * FROM [M_仕入先] WHERE [仕入先CD] = :workComCode AND [FINET使用区分] = 1';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        return $stmt->selectExistData();
    }
}
