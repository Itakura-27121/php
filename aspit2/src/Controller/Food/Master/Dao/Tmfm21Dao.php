<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「原価分析グループ登録」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.7.5   No.19_010 営業日報売上と、メニューグループの差異解消(s-891) 新規作成 by 廣瀬
 */
class Tmfm21Dao extends BaseAspitFoodDao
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

    //region 存在チェック関数

    /**
     * 企業マスタ存在チェック
     *
     * @return bool レコード有無。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistKigyo(): bool
    {
        //SQL構築
        $sql = <<< SQL
SELECT *
 FROM [M_企業] WITH(NOLOCK)
  WHERE [M_企業].[企業CD] = :workComCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     *メニューグループマスタ存在チェック
     *
     * @return bool レコード有無。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistMenuGroup(): bool
    {
        //SQL構築
        $sql = <<< SQL
SELECT *
 FROM [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ] WITH(NOLOCK)
 WHERE [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[企業CD] = :workComCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     *大分類マスタ存在チェック
     *
     * @return bool レコード有無。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistDaibunrui(): bool
    {
        //SQL構築
        $sql = <<< SQL
SELECT *
 FROM [M_大分類] WITH(NOLOCK)
 WHERE [M_大分類].[企業CD] = :workComCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        //存在チェック
        return $stmt->selectExistData();
    }

    //endregion

    //region 入力番号チェック用

    /**
     * 分析グループコードの空き番号取得処理
     *
     * @return string [M_原価分析グループ].[分析グループCD]の空き番号の最小値。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコード無し時。
     */
    public function selectUnusedNumber(): string
    {
        //SQL構築
        $sql = <<< SQL
SELECT TOP 1
 [Z_連番].[連番]
 FROM [Z_連番] WITH(NOLOCK)
 WHERE [Z_連番].[連番] BETWEEN :minValue AND :maxValue
 AND NOT EXISTS
  (SELECT * FROM [M_原価分析グループ] WITH(NOLOCK)
     WHERE [M_原価分析グループ].[企業CD] = :workComCode
     AND [Z_連番].[連番] = [M_原価分析グループ].[分析グループCD]
  )
 ORDER BY [Z_連番].[連番]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('minValue', 1);
        $stmt->bindIntValue('maxValue', 6);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        return $stmt->selectFirstData();
    }

    //endregion

    //region 初期値取得用

    /**
     * 指定した分析グループコードに対応する分析グループ名称を取得する
     *
     * @param string $groupCode 指定した分析グループコード
     * @return string 分析グループ名称
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコード無し時。
     */
    public function selectGroupName(string $groupCode): string
    {
        //SQL構築
        $sql = <<< SQL
SELECT [M_原価分析グループ].[分析グループ名称]
 FROM [M_原価分析グループ]
 WHERE [M_原価分析グループ].[企業CD] = :workComCode
  AND [M_原価分析グループ].[分析グループCD] = :groupCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('groupCode', $groupCode);

        return $stmt->selectFirstData();
    }

    /**
     * メニューグループ明細のデータ取得処理
     *
     * @param string $groupCode 指定した分析グループコード
     * @return array メニューグループ明細
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectMenuGroupMeisai(string $groupCode): array
    {
        //SQL構築
        $sql = <<< SQL
SELECT
 [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD] AS ﾒﾆｭｰｸﾞﾙｰﾌﾟCD
,MIN([M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称]) AS ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称
,CASE WHEN 設定メニューグループ.[メニューグループCD] IS NULL
 THEN 0
 ELSE 1
 END AS チェック有無
,ISNULL(他設定分析グループ.[分析グループ名称], '') AS 他設定名称
,COUNT([M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称]) AS ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称数
 FROM (
    SELECT 企業CD, ﾒﾆｭｰｸﾞﾙｰﾌﾟCD, ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称
    FROM [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ] WITH (NOLOCK)
    GROUP BY 企業CD, ﾒﾆｭｰｸﾞﾙｰﾌﾟCD, ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称
  ) M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ
 LEFT JOIN [M_原価分析グループ_メニューグループ設定] AS 設定メニューグループ WITH(NOLOCK)
 ON 設定メニューグループ.[企業CD] = [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[企業CD]
 AND 設定メニューグループ.[メニューグループCD] = [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD]
 AND 設定メニューグループ.[分析グループCD] = :groupCode_1
 LEFT JOIN [M_原価分析グループ_メニューグループ設定] AS 他設定 WITH(NOLOCK)
 ON 他設定.[企業CD] = [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[企業CD]
 AND 他設定.[メニューグループCD] = [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD]
 AND 他設定.[分析グループCD] <> :groupCode_2
 LEFT JOIN [M_原価分析グループ] AS 他設定分析グループ WITH(NOLOCK)
 ON 他設定分析グループ.[企業CD] = 他設定.[企業CD]
 AND 他設定分析グループ.[分析グループCD] = 他設定.[分析グループCD]
 WHERE [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[企業CD] = :workComCode
 GROUP BY
 [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD]
,設定メニューグループ.[メニューグループCD]
,他設定分析グループ.[分析グループ名称]
 ORDER BY
 [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('groupCode_1', $groupCode);
        $stmt->bindIntValue('groupCode_2', $groupCode);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        $arrayData = $stmt->selectArrayData();

        return $arrayData;
    }

    /**
     * 大分類明細のデータ取得処理
     *
     * @param string $groupCode 指定した分析グループコード
     * @return array 大分類明細
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectDaibunruiMeisai(string $groupCode): array
    {
        //SQL構築
        $sql = <<< SQL
SELECT
 [M_大分類].[大分類CD] AS 大分類CD
,[M_大分類].[大分類名称] AS 大分類名称
,CASE WHEN 設定大分類.[大分類CD] IS NULL
 THEN 0
 ELSE 1
 END AS チェック有無
,ISNULL(他設定分析グループ.[分析グループ名称], '') AS 他設定名称
 FROM [M_大分類] WITH(NOLOCK)
 LEFT JOIN [M_原価分析グループ_大分類設定] AS 設定大分類 WITH(NOLOCK)
 ON 設定大分類.[企業CD] = [M_大分類].[企業CD]
 AND 設定大分類.[大分類CD] = [M_大分類].[大分類CD]
 AND 設定大分類.[分析グループCD] = :groupCode_1
 LEFT JOIN [M_原価分析グループ_大分類設定] AS 他設定 WITH(NOLOCK)
 ON 他設定.[企業CD] = [M_大分類].[企業CD]
 AND 他設定.[大分類CD] = [M_大分類].[大分類CD]
 AND 他設定.[分析グループCD] <> :groupCode_2
 LEFT JOIN [M_原価分析グループ] AS 他設定分析グループ WITH(NOLOCK)
 ON 他設定分析グループ.[企業CD] = 他設定.[企業CD]
 AND 他設定分析グループ.[分析グループCD] = 他設定.[分析グループCD]
 WHERE [M_大分類].[企業CD] = :workComCode
 ORDER BY
 [M_大分類].[大分類CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('groupCode_1', $groupCode);
        $stmt->bindIntValue('groupCode_2', $groupCode);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        $arrayData = $stmt->selectArrayData();

        return $arrayData;
    }

    //endregion

    //region データ更新用

    /**
     * 分析グループ登録処理
     *
     * @param string $groupCode 分析グループCD
     * @param string $groupName 分析グループ名称
     * @throws AspitDatabaseException
     */
    public function insertGenka(string $groupCode, string $groupName)
    {
        $sql = <<< SQL
INSERT INTO [M_原価分析グループ]
 ([企業CD]
 ,[分析グループCD]
 ,[分析グループ名称]
 ,[ﾕｰｻﾞID]
 )
 VALUES
 (:workComCode
 ,:groupCode
 ,:groupName
 ,:userId
 );
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('groupCode', $groupCode);
        $stmt->bindStrValue('groupName', $groupName);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());

        $stmt->executeSql();
    }

    /**
     * メニューグループ事前削除。
     *
     * @param string $groupCode 分析グループCD
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteMenuGroup_beforeInsert(string $groupCode)
    {
        $sql = <<< SQL
DELETE
 FROM [M_原価分析グループ_メニューグループ設定]
 WHERE [M_原価分析グループ_メニューグループ設定].[企業CD] = :workComCode
  AND [M_原価分析グループ_メニューグループ設定].[分析グループCD] = :groupCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('groupCode', $groupCode);

        $stmt->executeSql();
    }

    /**
     * メニューグループ登録処理。
     *
     * @param array $criteria
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertMenuGroup(array $criteria)
    {
        if (!$criteria["menuGroupSettingList"]) {
            return;
        }
        $sql = <<< SQL
INSERT INTO [M_原価分析グループ_メニューグループ設定]
 ([企業CD]
 ,[分析グループCD]
 ,[メニューグループCD]
 ,[ﾕｰｻﾞID]
 )
 SELECT DISTINCT
  [企業CD]
 ,:groupCode AS [分析グループCD]
 ,[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD]
 ,:userId AS [ﾕｰｻﾞID]
 FROM [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ]
 WHERE [企業CD] = :workComCode
SQL;

        //パラメータ設定
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('groupCode', $criteria['groupCode']);
        $parameterInfoList->addStrValue('userId', $this->getAspitSession()->logonUserId());
        $parameterInfoList->addIntValue('workComCode', $this->getAspitSession()->workComCode());

        //追加条件句
        $menuGroupSettingArray = explode(",", str_replace("\r\n", "\n", $criteria['menuGroupSettingList']));
        $parameterList = [];
        for ($i = 0; $i < count($menuGroupSettingArray); $i++) {
            $parameter = 'protoCode_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
            $parameterList[] = ':' . $parameter;
            $parameterInfoList->addIntValue($parameter, $menuGroupSettingArray[$i]);
        }
        $sql .= " AND [ﾒﾆｭｰｸﾞﾙｰﾌﾟCD] IN (" . implode(",", $parameterList) . ")";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $stmt->executeSql();
    }

    /**
     * メニューグループ登録後削除処理。
     *
     * 関連付けを登録したメニューグループに対し、他の関連付け済み分析グループを削除する。
     *
     * @param string $groupCode 分析グループCD。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteMenuGroup_afterInsert(string $groupCode)
    {
        $sql = <<< SQL
DELETE FROM [M_原価分析グループ_メニューグループ設定]
     WHERE EXISTS 
    (SELECT * FROM [M_原価分析グループ_メニューグループ設定] AS 自登録
     WHERE 自登録.[企業CD] = :workComCode
     AND 自登録.[分析グループCD] = :groupCode
     AND [M_原価分析グループ_メニューグループ設定].[企業CD] = 自登録.[企業CD]
     AND [M_原価分析グループ_メニューグループ設定].[分析グループCD] <> 自登録.[分析グループCD]
     AND [M_原価分析グループ_メニューグループ設定].[メニューグループCD] = 自登録.[メニューグループCD]
    )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('groupCode', $groupCode);

        $stmt->executeSql();
    }

    /**
     * 大分類事前削除。
     *
     * @param string $groupCode 分析グループCD
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteDaibunrui_beforeInsert(string $groupCode)
    {
        $sql = <<< SQL
DELETE
 FROM [M_原価分析グループ_大分類設定]
 WHERE [M_原価分析グループ_大分類設定].[企業CD] = :workComCode
  AND [M_原価分析グループ_大分類設定].[分析グループCD] = :groupCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('groupCode', $groupCode);

        $stmt->executeSql();
    }

    /**
     * 大分類登録処理。
     *
     * @param array $criteria
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertDaibunrui(array $criteria)
    {
        if (!$criteria["daibunruiSettingList"]) {
            return;
        }
        $sql = <<< SQL
INSERT INTO [M_原価分析グループ_大分類設定]
 ([企業CD]
 ,[分析グループCD]
 ,[大分類CD]
 ,[ﾕｰｻﾞID]
 )
 SELECT
  [企業CD]
 ,:groupCode AS [分析グループCD]
 ,[大分類CD]
 ,:userId AS [ﾕｰｻﾞID]
 FROM [M_大分類]
 WHERE [企業CD] = :workComCode
SQL;

        //パラメータ設定
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('groupCode', $criteria['groupCode']);
        $parameterInfoList->addStrValue('userId', $this->getAspitSession()->logonUserId());
        $parameterInfoList->addIntValue('workComCode', $this->getAspitSession()->workComCode());

        //追加条件句
        $daibunruiSettingArray = explode(",", str_replace("\r\n", "\n", $criteria['daibunruiSettingList']));
        $parameterList = [];
        for ($i = 0; $i < count($daibunruiSettingArray); $i++) {
            $parameter = 'protoCode_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT);
            $parameterList[] = ':' . $parameter;
            $parameterInfoList->addIntValue($parameter, $daibunruiSettingArray[$i]);
        }
        $sql .= " AND [大分類CD] IN (" . implode(",", $parameterList) . ")";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $stmt->executeSql();
    }

    /**
     * 大分類登録後削除処理。
     *
     * 関連付けを登録した大分類に対し、他の関連付け済み分析グループを削除する。
     *
     * @param string $groupCode 分析グループCD。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteDaibunrui_afterInsert(string $groupCode)
    {
        $sql = <<< SQL
DELETE FROM [M_原価分析グループ_大分類設定]
     WHERE EXISTS 
    (SELECT * FROM [M_原価分析グループ_大分類設定] AS 自登録
     WHERE 自登録.[企業CD] = :workComCode
     AND 自登録.[分析グループCD] = :groupCode
     AND [M_原価分析グループ_大分類設定].[企業CD] = 自登録.[企業CD]
     AND [M_原価分析グループ_大分類設定].[分析グループCD] <> 自登録.[分析グループCD]
     AND [M_原価分析グループ_大分類設定].[大分類CD] = 自登録.[大分類CD]
    )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('groupCode', $groupCode);

        $stmt->executeSql();
    }

    /**
     * 分析グループ存在チェック用
     *
     * @param string $groupCode 分析グループCD
     * @return bool レコード有無。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistGroupCode(string $groupCode): bool
    {
        //SQL構築
        $sql = <<< SQL
SELECT [M_原価分析グループ].[分析グループCD]
 FROM [M_原価分析グループ]
 WHERE [M_原価分析グループ].[企業CD] = :workComCode
  AND [M_原価分析グループ].[分析グループCD] = :groupCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('groupCode', $groupCode);

        return $stmt->selectExistData();
    }

    /**
     * 分析グループ名称の更新。
     *
     * @param string $groupCode 分析グループCD
     * @param string $groupName 分析グループ名称
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateGroupName(string $groupCode, string $groupName)
    {
        //SQL構築
        $sql = <<< SQL
UPDATE [M_原価分析グループ]
 SET [分析グループ名称] = :groupName
    ,[ﾕｰｻﾞID] = :userId
    ,[更新日付] = REPLACE(CONVERT(varchar, GETDATE(), 120), '-', '/')
 WHERE [M_原価分析グループ].[企業CD] = :workComCode
  AND [M_原価分析グループ].[分析グループCD] = :groupCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('groupName', $groupName);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('groupCode', $groupCode);

        $stmt->executeSql();
    }

    /**
     * 分析グループ削除処理。
     *
     * @param string $groupCode 分析グループCD
     * @return int 削除件数。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteGenka(string $groupCode): int
    {
        $sql = <<< SQL
DELETE
 FROM [M_原価分析グループ]
 WHERE [M_原価分析グループ].[企業CD] = :workComCode
  AND [M_原価分析グループ].[分析グループCD] = :groupCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('groupCode', $groupCode);

        return $stmt->executeSql();
    }

    /**
     * メニューグループ削除処理。
     *
     * @param string $groupCode 分析グループCD
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteMenuGroup(string $groupCode)
    {
        $sql = <<< SQL
DELETE
 FROM [M_原価分析グループ_メニューグループ設定]
 WHERE [M_原価分析グループ_メニューグループ設定].[企業CD] = :workComCode
  AND [M_原価分析グループ_メニューグループ設定].[分析グループCD] = :groupCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('groupCode', $groupCode);

        $stmt->executeSql();
    }

    /**
     * 大分類削除処理。
     *
     * @param string $groupCode 分析グループCD
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteDaibunrui(string $groupCode)
    {
        $sql = <<< SQL
DELETE
 FROM [M_原価分析グループ_大分類設定]
 WHERE [M_原価分析グループ_大分類設定].[企業CD] = :workComCode
  AND [M_原価分析グループ_大分類設定].[分析グループCD] = :groupCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('groupCode', $groupCode);

        $stmt->executeSql();
    }

//endregion
}
