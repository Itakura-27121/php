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
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「商品情報承認ルート登録」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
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
     * セッションキャッシュに保持するマスタ情報の取得処理
     *
     * @param string $shoninRouteCode 対象の承認ルートCD
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時
     */

    public function selectShoninRoute(string $shoninRouteCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[M_FDB承認ルート].[承認ルートCD]
,[M_FDB承認ルート詳細].[承認段階]
,[M_FDB承認ルート].[承認ルート名称] AS 承認ルート名称
,CONCAT('[',[M_FDB承認ルート詳細].[承認ユーザID],']',承認担当所属.[承認担当所属名称],'（',承認担当ユーザ.[ﾕｰｻﾞ名],'）') AS 承認担当ユーザ情報
,[M_FDB承認ルート詳細].[承認ユーザID] AS 承認ユーザID
,1 AS 承認ユーザ変更
,CASE WHEN [M_FDB承認ルート詳細].[承認段階] <> 1 THEN 1 ELSE 0 END AS 承認ユーザ削除
,0 AS 承認ユーザ追加
,承認依頼先ユーザ.[ﾕｰｻﾞID] AS 承認依頼先ユーザID
,承認依頼先ユーザ.[企業CD] AS 承認依頼先ユーザ企業CD
,CASE WHEN 承認依頼先ユーザ.[ﾕｰｻﾞID] <> '' THEN CONCAT('[', 承認依頼先ユーザ.[ﾕｰｻﾞID], ']',承認依頼先所属.[承認依頼先所属名称], '（', 承認依頼先ユーザ.[ﾕｰｻﾞ名], '）') ELSE '' END AS 承認依頼先ユーザ情報
,CASE WHEN 承認依頼先ユーザID <> '' THEN 1 ELSE 0 END AS 承認依頼先ユーザ変更
,CASE WHEN 承認依頼先ユーザID <> '' THEN 1 ELSE 0 END AS 承認依頼先ユーザ削除
,CASE WHEN 承認依頼先ユーザID <> '' THEN 0 ELSE 1 END AS 承認依頼先ユーザ追加
FROM [M_FDB承認ルート] WITH(NOLOCK)
LEFT JOIN [M_FDB承認ルート詳細]
ON [M_FDB承認ルート詳細].[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]
LEFT JOIN [M_ユーザ] AS 承認担当ユーザ
ON 承認担当ユーザ.[ﾕｰｻﾞID] = [M_FDB承認ルート詳細].[承認ユーザID]
AND 承認担当ユーザ.[企業CD] = :kigyoCode
AND 承認担当ユーザ.[利用者区分] = :workUserType
LEFT JOIN [承認担当所属] AS 承認担当所属
ON 承認担当所属.[承認担当企業CD] = 承認担当ユーザ.[企業CD]
AND 承認担当所属.[承認担当所属CD] = 承認担当ユーザ.[店舗CD]
LEFT JOIN [M_ユーザ] AS 承認依頼先ユーザ
ON 承認依頼先ユーザ.[ﾕｰｻﾞID] = [M_FDB承認ルート].[承認依頼先ユーザID]
AND 承認依頼先ユーザ.[企業CD] = [M_FDB承認ルート].[承認依頼先ユーザ企業CD]
AND 承認依頼先ユーザ.[利用者区分] = 承認依頼先ユーザ利用者区分
LEFT JOIN [承認依頼先所属] AS 承認依頼先所属
ON 承認依頼先所属.[承認依頼先企業CD] = 承認依頼先ユーザ.[企業CD]
AND 承認依頼先所属.[承認依頼先所属CD] = 承認依頼先ユーザ.[店舗CD]
WHERE [M_FDB承認ルート].[承認ルートCD] = :shoninRouteCode
ORDER BY [M_FDB承認ルート詳細].[承認段階] ASC
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //仕入先ログインの場合、所属は営業所
            $sql = str_replace('[承認担当所属名称]', '[営業所名称]', $sql);
            $sql = str_replace('[承認担当所属]', '[M_仕入先営業所]', $sql);
            $sql = str_replace('[承認担当企業CD]', '[仕入先CD]', $sql);
            $sql = str_replace('[承認担当所属CD]', '[営業所CD]', $sql);
            //承認依頼先は企業本部
            $sql = str_replace('[承認依頼先所属]', '[M_店舗]', $sql);
            $sql = str_replace('[承認依頼先所属名称]', '[店舗名称]', $sql);
            $sql = str_replace('承認依頼先ユーザ利用者区分', '3', $sql);
            $sql = str_replace('[承認依頼先企業CD]', '[企業CD]', $sql);
            $sql = str_replace('[承認依頼先所属CD]', '[店舗CD]', $sql);
        } else if ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //企業本部ログインの場合、所属は店舗
            $sql = str_replace('[承認担当所属名称]', '[店舗名称]', $sql);
            $sql = str_replace('[承認担当所属]', '[M_店舗]', $sql);
            $sql = str_replace('[承認担当企業CD]', '[企業CD]', $sql);
            $sql = str_replace('[承認担当所属CD]', '[店舗CD]', $sql);
            //承認依頼先は、表示なし
            $sql = str_replace(',承認依頼先ユーザ.[ﾕｰｻﾞID] AS 承認依頼先ユーザID', '', $sql);
            $sql = str_replace(',承認依頼先ユーザ.[企業CD] AS 承認依頼先ユーザ企業CD', '', $sql);
            $sql = str_replace(",CONCAT('[', 承認依頼先ユーザ.[ﾕｰｻﾞID], ']',承認依頼先所属.[承認依頼先所属名称], '（', 承認依頼先ユーザ.[ﾕｰｻﾞ名], '）') AS 承認依頼先ユーザ情報", '', $sql);
            $sql = str_replace('LEFT JOIN [M_ユーザ] AS 承認依頼先ユーザ', '', $sql);
            $sql = str_replace('ON 承認依頼先ユーザ.[ﾕｰｻﾞID] = [M_FDB承認ルート].[承認依頼先ユーザID]', '', $sql);
            $sql = str_replace('AND 承認依頼先ユーザ.[企業CD] = [M_FDB承認ルート].[承認依頼先ユーザ企業CD]', '', $sql);
            $sql = str_replace('AND 承認依頼先ユーザ.[利用者区分] = 承認依頼先ユーザ利用者区分', '', $sql);
            $sql = str_replace('LEFT JOIN [承認依頼先所属] AS 承認依頼先所属', '', $sql);
            $sql = str_replace('ON 承認依頼先所属.[承認依頼先企業CD] = 承認依頼先ユーザ.[企業CD]', '', $sql);
            $sql = str_replace('AND 承認依頼先所属.[承認依頼先所属CD] = 承認依頼先ユーザ.[店舗CD]', '', $sql);

        } else if ($this->getAspitSession()->workUserType() === UserType::MAKER) {
            //メーカーログインの場合、所属なし
            $sql = str_replace("承認担当所属.[承認担当所属名称],", "", $sql);
            $sql = str_replace("LEFT JOIN [承認担当所属] AS 承認担当所属", "", $sql);
            $sql = str_replace("ON 承認担当所属.[承認担当企業CD] = 承認担当ユーザ.[企業CD]", "", $sql);
            $sql = str_replace("AND 承認担当所属.[営業所CD 承認担当所属CD] = 承認担当ユーザ.[店舗CD]", "", $sql);
            //承認依頼先は、仕入先
            $sql = str_replace('[承認依頼先所属]', '[M_仕入先]', $sql);
            $sql = str_replace('[承認依頼先所属名称]', '[営業所名称]', $sql);
            $sql = str_replace('承認依頼先ユーザ利用者区分', '2', $sql);
            $sql = str_replace('[承認依頼先企業CD]', '[仕入先CD]', $sql);
            $sql = str_replace('[承認依頼先所属CD]', '[営業所CD]', $sql);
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

        if ($criteria['shoninOrderUserId'] === "") {
            $sql = str_replace(":shoninOrderUserId", "Null", $sql);
            $sql = str_replace(":shoninOrderKigyoCd", "Null", $sql);
            $criteria['shoninOrderUserId'] = "";
            $criteria['shoninOrderKigyoCd'] = 0;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('shoninRouteCode', $criteria['shoninRouteCode']);
        $stmt->bindStrValue('shoninRouteName', $criteria['shoninRouteName']);
        $stmt->bindStrValue('shoninOrderUserId', $criteria['shoninOrderUserId']);
        $stmt->bindIntValue('shoninOrderKigyoCd', $criteria['shoninOrderKigyoCd']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);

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
    //endregion
}
