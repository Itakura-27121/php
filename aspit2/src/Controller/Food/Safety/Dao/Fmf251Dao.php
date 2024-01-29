<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;


/**
 * 「商品情報承認ルート登録」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.1.29  V2A9-98食の安心情報サービス　リニューアル 改修 by 村山
 */
class Fmf251Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したサンプルメソッド群

    /**
     * 承認ルートの取得
     *
     * @param string $shoninRouteCode 対象の承認ルートCD
     * @throws AspitDatabaseException DBエラー発生時
     */

    public function selectShoninRoute(string $shoninRouteCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[M_FDB承認ルート].[承認ルートCD]
,承認担当.[承認段階]
,[M_FDB承認ルート].[承認ルート名称] AS 承認ルート名称
,CONCAT('[',承認担当.[承認ユーザID],']',承認担当.所属名称
    ,CASE WHEN 承認担当.[ﾕｰｻﾞ名] <> '' THEN CONCAT('（',承認担当.[ﾕｰｻﾞ名],'）') ELSE '' END
    ) AS 承認担当ユーザ情報
,承認担当.[承認ユーザID] AS 承認ユーザID
,1 AS 承認ユーザ変更
,CASE WHEN 承認担当.[承認段階] <> 1 THEN 1 ELSE 0 END AS 承認ユーザ削除
,0 AS 承認ユーザ追加
,承認依頼先.[承認依頼先ユーザID] AS 承認依頼先ユーザID
,承認依頼先.[承認依頼先ユーザ企業CD] AS 承認依頼先ユーザ企業CD
,CASE WHEN 承認依頼先.[承認依頼先ユーザID] <> '' THEN CONCAT('[', 承認依頼先.[承認依頼先ユーザID], ']',承認依頼先.所属名称
    , CASE WHEN 承認依頼先.[ﾕｰｻﾞ名] <> '' THEN CONCAT('（', 承認依頼先.[ﾕｰｻﾞ名], '）') ELSE '' END
    ) ELSE '' END AS 承認依頼先ユーザ情報
,CASE WHEN 承認依頼先.[承認依頼先ユーザID] <> '' THEN 1 ELSE 0 END AS 承認依頼先ユーザ変更
,CASE WHEN 承認依頼先.[承認依頼先ユーザID] <> '' THEN 1 ELSE 0 END AS 承認依頼先ユーザ削除
,CASE WHEN 承認依頼先.[承認依頼先ユーザID] <> '' THEN 0 ELSE 1 END AS 承認依頼先ユーザ追加
FROM [M_FDB承認ルート] WITH(NOLOCK)
LEFT JOIN (
  SELECT
    担当.[承認段階]
    ,担当.[承認ユーザID]
    ,担当.[承認ルートCD]
    ,担当.[企業CD]
    ,担当.[利用者区分]
    ,担当ユーザ.[ﾕｰｻﾞ名]
    ,担当所属.[店舗名称] AS 所属名称
  FROM [M_FDB承認ルート詳細] AS 担当
  LEFT JOIN [M_ユーザ] AS 担当ユーザ
    ON 担当ユーザ.[ﾕｰｻﾞID] = 担当.[承認ユーザID]
    AND 担当ユーザ.[企業CD] = 担当.[企業CD]
    AND 担当ユーザ.[利用者区分] = 担当.[利用者区分]
  LEFT JOIN [M_店舗] AS 担当所属
    ON 担当所属.[企業CD] = 担当ユーザ.[企業CD]
    AND 担当所属.[店舗CD] = 担当ユーザ.[店舗CD]
) AS 承認担当
ON 承認担当.[企業CD] = [M_FDB承認ルート].[企業CD]
AND 承認担当.[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
AND 承認担当.[利用者区分] = [M_FDB承認ルート].[利用者区分]
LEFT JOIN (
  SELECT
    依頼先.[承認依頼先ユーザID]
    ,依頼先.[承認ルートCD]
    ,依頼先.[承認依頼先ユーザ企業CD]
    ,依頼先.[利用者区分]
    ,依頼先ユーザ.[ﾕｰｻﾞ名]
    ,依頼先企業.[企業名称] AS 企業名称
    ,依頼先所属.[店舗名称] AS 所属名称
  FROM [M_FDB承認ルート] AS 依頼先
  INNER JOIN [M_ユーザ] AS 依頼先ユーザ
    ON 依頼先ユーザ.[ﾕｰｻﾞID] = 依頼先.[承認依頼先ユーザID]
    AND 依頼先ユーザ.[企業CD] = 依頼先.[承認依頼先ユーザ企業CD]
    AND CASE WHEN 依頼先ユーザ.[利用者区分] = 4 THEN 3 ELSE 依頼先ユーザ.[利用者区分] END = 依頼先.[利用者区分]
    AND 依頼先ユーザ.[利用者区分] IN (3, 4)
  INNER JOIN [M_企業] AS 依頼先企業
    ON 依頼先企業.[企業CD] = 依頼先ユーザ.[企業CD]
  INNER JOIN [M_店舗] AS 依頼先所属
    ON 依頼先所属.[企業CD] = 依頼先ユーザ.[企業CD]
    AND 依頼先所属.[店舗CD] = 依頼先ユーザ.[店舗CD]
) AS 承認依頼先
ON 承認依頼先.[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
AND 承認依頼先.[承認依頼先ユーザ企業CD] = [M_FDB承認ルート].[承認依頼先ユーザ企業CD]
AND 承認依頼先.[利用者区分] = [M_FDB承認ルート].[利用者区分]
WHERE [M_FDB承認ルート].[承認ルートCD] = :shoninRouteCode
AND [M_FDB承認ルート].[企業CD] = :kigyoCode
AND [M_FDB承認ルート].[利用者区分] = :workUserType
ORDER BY 承認担当.[承認段階] ASC
SQL;

        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
                //企業本部ログインの場合、所属は店舗
                //承認依頼先は、表示なし
                break;
            case UserType::SHIIRE:
                //仕入先ログインの場合、所属は営業所
                $sql = str_replace(',担当所属.[店舗名称] AS 所属名称', ',担当所属.[営業所名称] AS 所属名称', $sql);
                $sql = str_replace('LEFT JOIN [M_店舗] AS 担当所属', 'LEFT JOIN [M_仕入先営業所] AS 担当所属', $sql);
                $sql = str_replace('担当所属.[企業CD]', '担当所属.[仕入先CD]', $sql);
                $sql = str_replace('担当所属.[店舗CD]', '担当所属.[営業所CD]', $sql);
                //承認依頼先は企業本部
                break;
            case UserType::MAKER:
                //メーカーログインの場合、所属なし
                $sql = str_replace(',担当所属.[店舗名称] AS 所属名称', '', $sql);
                $sql = str_replace(',承認担当.所属名称', '', $sql);
                $sql = str_replace('LEFT JOIN [M_店舗] AS 担当所属', '', $sql);
                $sql = str_replace('ON 担当所属.[企業CD] = 担当ユーザ.[企業CD]', '', $sql);
                $sql = str_replace('AND 担当所属.[店舗CD] = 担当ユーザ.[店舗CD]', '', $sql);
                //承認依頼先は、仕入先
                $sql = str_replace(',依頼先企業.[企業名称] AS 企業名称', ',依頼先企業.[仕入先名称] AS 企業名称', $sql);
                $sql = str_replace(',依頼先所属.[店舗名称] AS 所属名称', ',依頼先所属.[営業所名称] AS 所属名称', $sql);
                $sql = str_replace('INNER JOIN [M_企業] AS 依頼先企業', 'INNER JOIN [M_仕入先] AS 依頼先企業', $sql);
                $sql = str_replace('ON 依頼先企業.[企業CD] = 依頼先ユーザ.[企業CD]', 'ON 依頼先企業.[仕入先CD] = 依頼先ユーザ.[企業CD]', $sql);
                $sql = str_replace('INNER JOIN [M_店舗] AS 依頼先所属', 'LEFT JOIN [M_仕入先営業所] AS 依頼先所属', $sql);
                $sql = str_replace('ON 依頼先所属.[企業CD] = 依頼先ユーザ.[企業CD]', 'ON 依頼先所属.[仕入先CD] = 依頼先ユーザ.[企業CD]', $sql);
                $sql = str_replace('AND 依頼先所属.[店舗CD] = 依頼先ユーザ.[店舗CD]', 'AND 依頼先所属.[営業所CD] = 依頼先ユーザ.[店舗CD]', $sql);
                $sql = str_replace('AND CASE WHEN 依頼先ユーザ.[利用者区分] = 4 THEN 3 ELSE 依頼先ユーザ.[利用者区分] END = 依頼先.[利用者区分]', '', $sql);
                $sql = str_replace('AND 依頼先ユーザ.[利用者区分] IN (3, 4)', 'AND 依頼先ユーザ.[利用者区分] = 2', $sql);
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoninRouteCode', $shoninRouteCode);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());

        return $stmt->selectArrayData();
    }

    /**
     * [M_承認ルート] からの削除処理。
     * @param array $criteria 削除対象の承認ルートCD
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteShoninRoute(array $criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB承認ルート]
 WHERE dbo.[M_FDB承認ルート].[企業CD] = :kigyoCode
   AND dbo.[M_FDB承認ルート].[承認ルートCD] = :shoninRouteCode
   AND dbo.[M_FDB承認ルート].[利用者区分] = :userType
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $criteria['shoninRouteCode']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        //削除処理
        return $stmt->executeSql();
    }


    /**
     * M_承認ルート登録処理。
     * @param array  $criteria       入力フォームの情報
     * @param string $createDateTime システム日付
     * @return int 実行結果
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertShoninRoute(array $criteria, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FDB承認ルート]
(
[企業CD],
[利用者区分],
[承認ルートCD],
[承認ルート名称],
[承認依頼先ユーザID],
[承認依頼先ユーザ企業CD],
[ユーザID],
[更新日付]
)
VALUES
(
:kigyoCode,
:userType,
:shoninRouteCode,
:shoninRouteName,
:shoninOrderUserId,
:shoninOrderKigyoCd,
:userId,
:createDateTime
)
SQL;

        //いずれかが空の場合「承認依頼先ユーザID」「承認依頼先ユーザ企業CD」は登録しない
        if ($criteria['shoninOrderUserId'] === "" || $criteria['shoninOrderKigyoCd'] === "") {
            $sql = str_replace("[承認依頼先ユーザID],\n[承認依頼先ユーザ企業CD],\n", "", $sql);
            $sql = str_replace(":shoninOrderUserId,\n:shoninOrderKigyoCd,\n", "", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('shoninRouteCode', $criteria['shoninRouteCode']);
        $stmt->bindStrValue('shoninRouteName', $criteria['shoninRouteName']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);

        //いずれかが空の場合「承認依頼先ユーザID」「承認依頼先ユーザ企業CD」は登録しない
        if ($criteria['shoninOrderUserId'] !== "" && $criteria['shoninOrderKigyoCd'] !== "") {
            $stmt->bindStrValue('shoninOrderUserId', $criteria['shoninOrderUserId']);
            $stmt->bindIntValue('shoninOrderKigyoCd', $criteria['shoninOrderKigyoCd']);
        }

        //登録処理
        return $stmt->executeSql();
    }

    /**
     * M_食材承認ルート更新処理。
     * @param array  $criteria       入力フォームの情報
     * @param string $createDateTime システム日付
     * @return int 更新した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateShoninRoute(array $criteria, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 UPDATE [M_FDB承認ルート]
    SET [承認ルート名称] = :shoninRouteName
        ,[承認依頼先ユーザID] = :shoninOrderUserId
        ,[承認依頼先ユーザ企業CD] = :shoninOrderKigyoCd
        ,[更新日付] = :createDateTime
  WHERE [企業CD] = :kigyoCode
    AND [承認ルートCD] = :shoninRouteCode
    AND [利用者区分] = :userType
SQL;

        if ($criteria['shoninOrderUserId'] === "") {
            $sql = str_replace(":shoninOrderUserId", "Null", $sql);
            $sql = str_replace(":shoninOrderKigyoCd", "Null", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoninRouteName', $criteria['shoninRouteName']);
        if ($criteria['shoninOrderUserId'] !== "") {
            $stmt->bindStrValue('shoninOrderUserId', $criteria['shoninOrderUserId']);
            $stmt->bindIntValue('shoninOrderKigyoCd', $criteria['shoninOrderKigyoCd']);
        }
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('shoninRouteCode', $criteria['shoninRouteCode']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [M_承認ルート詳細] からの削除処理。
     * @param array $criteria 削除対象の承認ルートCD
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteShoninRouteDetail(array $criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB承認ルート詳細]
 WHERE dbo.[M_FDB承認ルート詳細].[企業CD] = :kigyoCode
   AND dbo.[M_FDB承認ルート詳細].[承認ルートCD] = :shoninRouteCode
   AND dbo.[M_FDB承認ルート詳細].[利用者区分] = :userType
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $criteria['shoninRouteCode']);
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        //削除処理
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * M_承認ルート登録処理。
     * @param array  $criteria       入力フォームの情報
     * @param string $createDateTime システム日付
     * @return int 実行結果
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertShoninRouteDetail(array $criteria, string $createDateTime): int
    {

        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FDB承認ルート詳細]
(
[企業CD],
[利用者区分],
[承認ルートCD],
[承認段階],
[承認ユーザID],
[ユーザID],
[更新日付]
)
VALUES
(
:kigyoCode,
:userType,
:shoninRouteCode,
:shoninStep,
:shonintantoUserId,
:userId,
:createDateTime
)
SQL;
        //プリペアドステートメント
        $rowCount = 0;
        foreach ($criteria['shonintantoUserId'] as $key => $value) {
            if ($value) {
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
                $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
                $stmt->bindIntValue('shoninRouteCode', $criteria['shoninRouteCode']);
                $stmt->bindIntValue('shoninStep', $key + 1);
                $stmt->bindStrValue('shonintantoUserId', $value);
                $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
                $stmt->bindStrValue('createDateTime', $createDateTime);
                //登録処理
                $stmt->executeSql();
                //登録行数のカウント
                $rowCount++;
            }
        }

        return $rowCount;
    }

    /**
     * 承認ルートを使用している承認依頼の存在チェック
     * @param array $criteria 入力フォームの情報
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistsUseShoninOrder(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_FDB承認ルート]
LEFT JOIN [M_FDB商品情報_承認依頼]
  ON [M_FDB商品情報_承認依頼].[企業承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
  AND [M_FDB商品情報_承認依頼].[企業CD] = [M_FDB承認ルート].[企業CD]
LEFT JOIN [M_FDB商品情報_承認履歴]
  ON [M_FDB商品情報_承認履歴].[承認依頼ID] = [M_FDB商品情報_承認依頼].[承認依頼ID]
  AND [M_FDB商品情報_承認履歴].[承認担当利用者区分] = :userType_1
WHERE [M_FDB承認ルート].[承認ルートCD] = :shoninRouteCode
  AND [M_FDB承認ルート].[企業CD] = :kigyoCode
  AND [M_FDB承認ルート].[利用者区分] = :userType_2
  AND [M_FDB商品情報_承認履歴].[承認ステータス] = 0
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            $sql = str_replace('[企業承認ルートCD]', '[仕入先承認ルートCD]', $sql);
            $sql = str_replace('[M_FDB商品情報_承認依頼].[企業CD]', '[M_FDB商品情報_承認依頼].[仕入先CD]', $sql);
        } else if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
            $sql = str_replace('[企業承認ルートCD]', '[メーカー承認ルートCD]', $sql);
            $sql = str_replace('[M_FDB商品情報_承認依頼].[企業CD]', '[M_FDB商品情報_承認依頼].[メーカーCD]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('userType_1', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('userType_2', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('shoninRouteCode', $criteria['shoninRouteCode']);

        //存在チェック
        return $stmt->selectExistData();
    }
    //endregion
}
