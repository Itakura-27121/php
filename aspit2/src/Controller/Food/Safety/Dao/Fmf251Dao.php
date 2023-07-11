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

    public function selectExistShoninRoute(string $shoninRouteCode): array
    {
        //SQL構築
        $sql = " SELECT "
            . " [M_FDB承認ルート].[承認ルートCD]"
            . ",[M_FDB承認ルート詳細].[承認段階]"
            . ",MAX([M_FDB承認ルート].[承認ルート名称]) AS 承認ルート名称"
            . ",MAX(CONCAT('[',[M_FDB承認ルート詳細].[承認ユーザID],'] ',承認担当ユーザ.[ユーザ名])) AS 承認担当ユーザ情報"
            . ",MAX([M_FDB承認ルート詳細].[承認ユーザID]) AS 承認ユーザID"
            . ",'display-none' AS 承認ユーザ追加"
            . ",'' AS 承認ユーザ変更"
            . ",MAX(CASE WHEN [M_FDB承認ルート詳細].[承認段階] <> 1 THEN '' ELSE 'display-none' END) AS 承認ユーザ削除";


        //承認依頼先:企業以外のみ
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            $sql .= ",MAX(CONCAT('[', 承認依頼先ユーザ.[ユーザID], '] ', 承認依頼先ユーザ.[ユーザ名])) AS 承認依頼先ユーザ情報"
                . ",MAX(承認依頼先ユーザ.[ユーザID]) AS 承認依頼先ユーザID"
                . ",MAX(承認依頼先ユーザ.[企業CD]) AS 承認依頼先ユーザ企業CD"
                . ",MAX(CASE WHEN 承認依頼先ユーザID <> '' THEN 'display-none' ELSE '' END) AS 承認依頼先ユーザ追加"
                . ",MAX(CASE WHEN 承認依頼先ユーザID <> '' THEN '' ELSE 'display-none' END) AS 承認依頼先ユーザ変更"
                . ",MAX(CASE WHEN 承認依頼先ユーザID <> '' THEN '' ELSE 'display-none' END) AS 承認依頼先ユーザ削除";
        }

        /* FROM , LEFT JOIN */
        $sql .= " FROM [M_FDB承認ルート] WITH(NOLOCK)"
            . "  LEFT JOIN [M_FDB承認ルート詳細]"
            . "  ON [M_FDB承認ルート詳細].[承認ルートCD] = [M_FDB承認ルート].[承認ルートCD]"
            . "  LEFT JOIN [M_ユーザ] AS 承認担当ユーザ"
            . "  ON [M_FDB承認ルート詳細].[承認ユーザID] = 承認担当ユーザ.[ユーザID]";

        //承認依頼先:企業以外のみ
        if ($this->getAspitSession()->workUserType() !== UserType::HONBU) {
            $sql .= " LEFT JOIN [M_ユーザ] AS 承認依頼先ユーザ"
                . "  ON [M_FDB承認ルート].[承認依頼先ユーザID] = 承認依頼先ユーザ.[ユーザID]";
        }

        /* WHERE */
        $sql .= " WHERE [M_FDB承認ルート].[承認ルートCD] = :shoninRouteCode";

        /* GROUPBY , ORDERBY */
        $sql .= " GROUP BY [M_FDB承認ルート].[承認ルートCD], [M_FDB承認ルート詳細].[承認段階]";
        $sql .= " ORDER BY [M_FDB承認ルート詳細].[承認段階] ASC";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoninRouteCode', $shoninRouteCode);

        //単一項目取得
        $firstRow = $stmt->selectFirstRow();
        //承認段階
        $arrayData = $stmt->selectArrayData();

        return array($firstRow, $arrayData);
    }

    /**
     * [M_承認ルート] からの削除処理。
     * @param array $criteria 削除対象の承認ルートCD
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function shoninRouteDelete(array $criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB承認ルート]
 WHERE dbo.[M_FDB承認ルート].[企業CD] = :kigyoCode
   AND dbo.[M_FDB承認ルート].[承認ルートCD] = :shoninRouteCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $criteria['shoninRouteCode']);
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
    public function shoninRouteInsert(array $criteria, string $createDateTime): int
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
    public function shoninRouteUpdate(array $criteria, string $createDateTime): int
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
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoninRouteName', $criteria['shoninRouteName']);
        $stmt->bindStrValue('shoninOrderUserId', $criteria['shoninOrderUserId']);
        $stmt->bindIntValue('shoninOrderKigyoCd', $criteria['shoninOrderKigyoCd']);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('shoninRouteCode', $criteria['shoninRouteCode']);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [M_承認ルート詳細] からの削除処理。
     * @param array $criteria 削除対象の承認ルートCD
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function shoninRouteDetailDelete(array $criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB承認ルート詳細]
 WHERE dbo.[M_FDB承認ルート詳細].[企業CD] = :kigyoCode
   AND dbo.[M_FDB承認ルート詳細].[承認ルートCD] = :shoninRouteCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $criteria['shoninRouteCode']);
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
    public function shoninRouteDetailInsert(array $criteria, string $createDateTime): int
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
