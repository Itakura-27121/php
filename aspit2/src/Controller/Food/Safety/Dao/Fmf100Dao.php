<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use DateTimeImmutable;


/**
 * 「商品情報条件設定」画面のDAOクラス
 *
 * @category DataAccessObject
 * @version  Rev 23.9.26  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 */
class Fmf100Dao extends BaseAspitFoodDao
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
     * 店舗リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        //TODO: このサンプルのようにＤＡＯから他のＤＡＯのメソッドを呼んでもよい。
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    //endregion

    //region 必須項目設定
    /**
     * 表示情報の取得処理。
     **
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCategoryData(): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
[ﾏｽﾀ識別CD]
,[ｶﾃｺﾞﾘｰCD]
,[ｶﾃｺﾞﾘｰ名称]
FROM [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理] WITH(NOLOCK)
ORDER BY [ﾏｽﾀ識別CD], [ｶﾃｺﾞﾘｰCD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 項目選択一覧(必須項目)の取得処理。
     **
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectRequiredData(): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
[M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] AS ﾏｽﾀ識別CD,
[M_FDBﾏｽﾀ項目名管理].[項目連番] AS 項目連番
,[M_FDBﾏｽﾀ項目名管理].[項目名]
,[M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
,[M_FDBﾏｽﾀ項目名管理].[家庭用商品_基本]
,[M_FDBﾏｽﾀ項目名管理].[家庭用商品_品質]
,[M_FDBﾏｽﾀ項目名管理].[業務用商品_基本]
,[M_FDBﾏｽﾀ項目名管理].[業務用商品_品質]
,[M_FDBﾏｽﾀ項目名管理].[酒類_基本]
,[M_FDBﾏｽﾀ項目名管理].[PITS標準項目]
,[M_FDBﾏｽﾀ項目名管理].[必須区分]
,[M_FDBﾏｽﾀ項目名管理].[表示区分]
,[M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ]
FROM [M_FDBﾏｽﾀ項目名管理] WITH(NOLOCK)
  LEFT JOIN [M_FDB商品情報条件設定_必須項目]
    ON [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = [M_FDB商品情報条件設定_必須項目].[ﾏｽﾀ識別CD]
    AND [M_FDBﾏｽﾀ項目名管理].[項目連番] = [M_FDB商品情報条件設定_必須項目].[項目連番]
WHERE [M_FDB商品情報条件設定_必須項目].[企業区分] = :workUserType
  AND [M_FDB商品情報条件設定_必須項目].[企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 表示情報(商品)の取得処理。
     **
     * @param array $excludeData 除外条件
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShohinListData(array $excludeData): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
[M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
,[M_FDBﾏｽﾀ項目名管理].[項目連番]
,[M_FDBﾏｽﾀ項目名管理].[項目名]
,[M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
,[M_FDBﾏｽﾀ項目名管理].[家庭用商品_基本]
,[M_FDBﾏｽﾀ項目名管理].[家庭用商品_品質]
,[M_FDBﾏｽﾀ項目名管理].[業務用商品_基本]
,[M_FDBﾏｽﾀ項目名管理].[業務用商品_品質]
,[M_FDBﾏｽﾀ項目名管理].[酒類_基本]
,[M_FDBﾏｽﾀ項目名管理].[PITS標準項目]
,[M_FDBﾏｽﾀ項目名管理].[必須区分]
,[M_FDBﾏｽﾀ項目名管理].[表示区分]
,[M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ]
  FROM [M_FDBﾏｽﾀ項目名管理] WITH(NOLOCK)
  WHERE [M_FDBﾏｽﾀ項目名管理].[項目連番] <> 0
  ORDER BY [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD], [M_FDBﾏｽﾀ項目名管理].[項目連番]
SQL;

        $replace = "";
        foreach ($excludeData as $key => $value) {
            if ($key !== 0) {
                $replace .= " AND ";
            }
            $replace .= " NOT ([M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = " . $value["ﾏｽﾀ識別CD"];
            $replace .= " AND [M_FDBﾏｽﾀ項目名管理].[項目連番] = " . $value["項目連番"] . ") ";
        }
        $sql = str_replace('[M_FDBﾏｽﾀ項目名管理].[項目連番] <> 0', $replace, $sql);
        $stmt = $this->prepare($sql);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 表示情報(食材)の取得処理。
     **
     * @param array $excludeData 除外条件
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShokuzaiListData(array $excludeData): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[ﾏｽﾀ識別CD]
,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番]
,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目名]
,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[ｶﾃｺﾞﾘｰCD]
,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[注釈]
,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ]
FROM [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ] WITH(NOLOCK)
WHERE [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[利用者区分] = :workUserType
AND [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] <> 0
ORDER BY [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番]
SQL;

        $replace = "";
        foreach ($excludeData as $key => $value) {
            $replace .= " AND NOT ([M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[ﾏｽﾀ識別CD] = " . $value["ﾏｽﾀ識別CD"];
            $replace .= " AND [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = " . $value["項目連番"] . ")";
        }
        $sql = str_replace('AND [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] <> 0', $replace, $sql);

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_FDB商品情報条件設定_必須項目] からの削除処理。
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteRequiredSetting(): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB商品情報条件設定_必須項目]
WHERE dbo.[M_FDB商品情報条件設定_必須項目].[企業CD] = :kigyoCode
AND dbo.[M_FDB商品情報条件設定_必須項目].[企業区分] = :workUserType
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }
        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [WM_FDB商品情報条件設定_項目設定]ワークテーブル登録処理。
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableList_required(string $createDateTime): void
    {
        //事前削除
        $this->deleteWorkTable_required($createDateTime);

        //[M_FDB商品情報条件設定_必須項目]の存在チェック
        if ($this->selectExist_required()) {
            //ワーク登録
            $this->insertWorkTable_requiredModify($createDateTime);
        } else {
            //ワーク登録
            $this->insertWorkTable_requiredNew($createDateTime);
        }

    }

    /**
     * [M_FDB商品情報条件設定_必須項目]存在チェック
     *
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExist_required(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT [企業区分],[企業CD]
FROM [M_FDB商品情報条件設定_必須項目]
WHERE [企業CD] = :kigyoCode
AND [企業区分] = :workUserType
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable_required(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_FDB商品情報条件設定_項目設定]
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
     * ワークテーブル登録処理。（必須項目、新規）
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_requiredNew(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
        INSERT INTO [WM_FDB商品情報条件設定_項目設定]
(
[AspitID]
,[作成日時]
,[ﾏｽﾀ識別CD]
,[項目連番]
,[表示順]
,[項目名]
,[表示ﾌﾗｸﾞ]
,[常時表示ﾌﾗｸﾞ]
,[選択ﾌﾗｸﾞ]
,[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
,[照会ﾌﾗｸﾞ]
 )
SELECT
:aspitId
,:createDateTime
,WORK.[ﾏｽﾀ識別CD]
,WORK.[項目連番]
,WORK.[表示順]
,WORK.[項目名]
,WORK.[表示ﾌﾗｸﾞ]
,WORK.[常時表示ﾌﾗｸﾞ]
,WORK.[選択ﾌﾗｸﾞ]
,WORK.[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
,WORK.[照会ﾌﾗｸﾞ]
FROM
(SELECT
[M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
,[M_FDBﾏｽﾀ項目名管理].[項目連番]
,[M_FDBﾏｽﾀ項目名管理].[表示順]
,[M_FDBﾏｽﾀ項目名管理].[項目名]
,0 AS 表示ﾌﾗｸﾞ
,CASE
  WHEN ([M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカーコード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカープライベートコード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード')
  THEN 1 ELSE 0
END AS 常時表示ﾌﾗｸﾞ
,0 AS 選択ﾌﾗｸﾞ
,CASE
  WHEN ([M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ] = '' OR [M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ] IS NULL)
  THEN 0 ELSE 1
END AS 注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
,0 AS 照会ﾌﾗｸﾞ
FROM [M_FDBﾏｽﾀ項目名管理]
) AS WORK
WHERE WORK.[常時表示ﾌﾗｸﾞ] = 1
AND WORK.[ﾏｽﾀ識別CD] = 0
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード'",
                "OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '業者食材CD' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '業者食材名称'", $sql);
        } elseif ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード'",
                "OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材CD' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材名称'", $sql);
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);

        //登録処理実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブル登録処理。（必須項目、編集）
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_requiredModify(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
        INSERT INTO [WM_FDB商品情報条件設定_項目設定]
(
[AspitID]
,[作成日時]
,[ﾏｽﾀ識別CD]
,[項目連番]
,[表示順]
,[項目名]
,[表示ﾌﾗｸﾞ]
,[常時表示ﾌﾗｸﾞ]
,[選択ﾌﾗｸﾞ]
,[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
,[照会ﾌﾗｸﾞ]
)
SELECT
:aspitId
,:createDateTime
,WORK.[ﾏｽﾀ識別CD]
,WORK.[項目連番]
,WORK.[表示順]
,WORK.[項目名]
,WORK.[表示ﾌﾗｸﾞ]
,WORK.[常時表示ﾌﾗｸﾞ]
,WORK.[選択ﾌﾗｸﾞ]
,WORK.[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
,WORK.[照会ﾌﾗｸﾞ]
FROM
(SELECT
[M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] AS ﾏｽﾀ識別CD
,[M_FDBﾏｽﾀ項目名管理].[項目連番] AS 項目連番
,[M_FDBﾏｽﾀ項目名管理].[表示順] AS 表示順
,[M_FDBﾏｽﾀ項目名管理].[項目名] AS 項目名
,0 AS 表示ﾌﾗｸﾞ
,CASE
  WHEN ([M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカーコード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカープライベートコード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード')
  THEN 1 ELSE 0
 END AS 常時表示ﾌﾗｸﾞ
,CASE
  WHEN [M_FDB商品情報条件設定_必須項目].[項目連番] IS NULL
  THEN 0 ELSE 1
 END AS 選択ﾌﾗｸﾞ
,CASE
  WHEN ([M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ] = '' OR [M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ] IS NULL)
  THEN 0 ELSE 1
 END AS 注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
,0 AS 照会ﾌﾗｸﾞ
FROM [M_FDBﾏｽﾀ項目名管理]
LEFT JOIN [M_FDB商品情報条件設定_必須項目]
ON [M_FDB商品情報条件設定_必須項目].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
AND [M_FDB商品情報条件設定_必須項目].[項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
AND [M_FDB商品情報条件設定_必須項目].[企業CD] = :kigyoCode
AND [M_FDB商品情報条件設定_必須項目].[企業区分] = :workUserType
) AS WORK
WHERE WORK.[選択ﾌﾗｸﾞ] = 1
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード'",
                "OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '業者食材CD' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '業者食材名称'", $sql);
        } elseif ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード'",
                "OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材CD' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材名称'", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }

        //登録処理実行
        $stmt->executeSql();
    }

    /**
     * [WM_FDB商品情報条件設定_項目設定]レコード取得処理
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai_required(string $createDateTime): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
[WM_FDB商品情報条件設定_項目設定].[ﾏｽﾀ識別CD]
,[WM_FDB商品情報条件設定_項目設定].[項目連番]
,[WM_FDB商品情報条件設定_項目設定].[表示順]
,[WM_FDB商品情報条件設定_項目設定].[項目名]
,[WM_FDB商品情報条件設定_項目設定].[表示ﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_項目設定].[常時表示ﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_項目設定].[選択ﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_項目設定].[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_項目設定].[照会ﾌﾗｸﾞ]
,[M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ]
  FROM [WM_FDB商品情報条件設定_項目設定] WITH(NOLOCK)
  LEFT JOIN [M_FDBﾏｽﾀ項目名管理]
  ON [WM_FDB商品情報条件設定_項目設定].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
  AND [WM_FDB商品情報条件設定_項目設定].[項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
 ORDER BY [常時表示ﾌﾗｸﾞ] DESC, [ﾏｽﾀ識別CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_FDB商品情報条件設定_必須項目]登録処理。
     * @param array  $criteria       入力フォームの情報
     * @param string $createDateTime システム日付
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertRequiredSetting(array $criteria, string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FDB商品情報条件設定_必須項目]
(
[企業区分],
[企業CD],
[ﾏｽﾀ識別CD],
[項目連番],
[ﾕｰｻﾞID],
[更新日時]
)
VALUES
(
:userType,
:kigyoCode,
:masterCode,
:num,
:userId,
:createDateTime
)
SQL;

        foreach ($criteria['masterCode'] as $key => $value) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
            $stmt->bindIntValue('masterCode', $value);
            $stmt->bindStrValue('num', $criteria['num'][$key]);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('createDateTime', $createDateTime);

            //登録処理
            $stmt->executeSql();
        }
    }

    //endregion

    //region DLパターン
    /**
     * 表示情報の取得処理。
     **
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDLPatternData(): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
[ﾊﾟﾀｰﾝID] AS パターンID
,[ﾊﾟﾀｰﾝ名] AS パターン名
,CASE
  WHEN [ﾌｧｲﾙ形式] = 0 THEN 'CSV'
  WHEN [ﾌｧｲﾙ形式] = 1 THEN 'DAT'
END AS ファイル形式
,CASE
  WHEN [出力形式] = 0 THEN '手動'
  WHEN [出力形式] = 1 THEN '自動'
  WHEN [出力形式] = 2 THEN '定期'
END AS 出力形式
,CASE
  WHEN [項目名出力ﾌﾗｸﾞ] = 0 THEN '無'
  WHEN [項目名出力ﾌﾗｸﾞ] = 1 THEN '有'
END AS 項目名出力
,[商品情報ﾌｧｲﾙ名] AS 商品情報
,[ITF情報ﾌｧｲﾙ名] AS ITF情報
,[内訳情報ﾌｧｲﾙ名] AS 内訳情報
,[画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名] AS 画像添付ファイル情報
,CASE
  WHEN [画像ﾌｧｲﾙ名出力ﾊﾟﾀｰﾝ] = 0 THEN 'コード'
  WHEN [画像ﾌｧｲﾙ名出力ﾊﾟﾀｰﾝ] = 1 THEN 'コード + 商品名'
  WHEN [画像ﾌｧｲﾙ名出力ﾊﾟﾀｰﾝ] = 9 THEN '出力しない'
END AS 画像ファイル名出力パターン
,[食材情報ﾌｧｲﾙ名] AS 食材情報ファイル名
,[ﾕｰｻﾞID] AS ユーザID
  FROM [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] WITH(NOLOCK)
WHERE [企業区分] = :workUserType
  AND [企業CD] = :kigyoCode
  ORDER BY [ﾌｧｲﾙ形式], [出力形式], [ﾊﾟﾀｰﾝ名]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 表示情報の取得処理。(パターン内容設定画面)
     **
     * @param string $patternId 取得対象のパターンID
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDLPatternData_forUpdate(string $patternId): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
     [ﾊﾟﾀｰﾝ名]
     ,[ﾌｧｲﾙ形式]
     ,LEFT([出力時刻],2) AS 出力時刻_時
     ,RIGHT([出力時刻],2) AS 出力時刻_分
     ,[出力形式]
     ,REPLACE([商品情報ﾌｧｲﾙ名],RIGHT([商品情報ﾌｧｲﾙ名],4),'') AS 商品情報ﾌｧｲﾙ名
     ,REPLACE([ITF情報ﾌｧｲﾙ名],RIGHT([ITF情報ﾌｧｲﾙ名],4),'') AS ITF情報ﾌｧｲﾙ名
     ,REPLACE([内訳情報ﾌｧｲﾙ名],RIGHT([内訳情報ﾌｧｲﾙ名],4),'') AS 内訳情報ﾌｧｲﾙ名
     ,REPLACE([画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名],RIGHT([画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名],4),'') AS 画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名
     ,[画像ﾌｧｲﾙ名出力ﾊﾟﾀｰﾝ]
     ,[項目名出力ﾌﾗｸﾞ]
     ,REPLACE([食材情報ﾌｧｲﾙ名],RIGHT([食材情報ﾌｧｲﾙ名],4),'') AS 食材情報ﾌｧｲﾙ名
     ,[ｱﾚﾙｷﾞｰ情報出力ﾊﾟﾀｰﾝ区分]
     ,[ｱﾚﾙｷﾞｰ情報出力文言_含む]
     ,[ｱﾚﾙｷﾞｰ情報出力文言_含まない]
     ,[ｱﾚﾙｷﾞｰ情報出力文言_未入力]
     ,[ｱﾚﾙｷﾞｰ情報出力文言_後日登録]
  FROM [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] WITH(NOLOCK)
WHERE [ﾊﾟﾀｰﾝID] = :patternId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternId', (int)$patternId);

        //単一項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException($e->getMessage(), $e->getCode());
        }
    }

    /**
     * 公開設定の取得処理。
     **
     * @param string $patternId 取得対象のパターンID
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectReleaseData(string $patternId): array
    {

        if ($patternId === "") {
            //新規登録時---
            //SQL構築
            $sql = <<<SQL
SELECT
[M_仕入先].[仕入先CD] AS 仕入先CD
,[M_仕入先].[仕入先略称] AS 仕入先略称
FROM [M_企業仕入先]
LEFT JOIN [M_仕入先]
  ON [M_企業仕入先].[仕入先CD] = [M_仕入先].[仕入先CD]
WHERE [M_企業仕入先].[企業CD] = :kigyoCode_1
  AND [M_仕入先].[FDB使用区分] = 1
UNION
SELECT
0 AS 仕入先CD
,'全業者' AS 仕入先略称
FROM [M_企業仕入先]
LEFT JOIN [M_仕入先]
  ON [M_企業仕入先].[仕入先CD] = [M_仕入先].[仕入先CD]
WHERE [M_企業仕入先].[企業CD] = :kigyoCode_2
  AND [M_仕入先].[FDB使用区分] = 1
ORDER BY [仕入先CD]
SQL;
        } else {
            //編集時---
            //SQL構築
            $sql = <<<SQL
SELECT
[M_仕入先].[仕入先CD] AS 仕入先CD
,[M_仕入先].[仕入先略称] AS 仕入先略称
,CASE WHEN 商品情報条件設定_ﾊﾟﾀｰﾝ公開設定.[ﾊﾟﾀｰﾝID] IS NULL
  THEN '' ELSE
    CASE WHEN 商品情報条件設定_ﾊﾟﾀｰﾝ公開設定.[業者CD] = 0 THEN '' ELSE 'checked'
  END
END AS チェック
,CASE WHEN 商品情報条件設定_ﾊﾟﾀｰﾝ公開設定.[業者CD] = 0
  THEN 'true'
  ELSE 'false'
END AS 制御
FROM [M_企業仕入先]
LEFT JOIN [M_仕入先]
  ON [M_企業仕入先].[仕入先CD] = [M_仕入先].[仕入先CD]
LEFT JOIN (
  SELECT [ﾊﾟﾀｰﾝID],[業者CD]
  FROM [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定]
  WHERE [ﾊﾟﾀｰﾝID] = :patternId_1
  ) AS 商品情報条件設定_ﾊﾟﾀｰﾝ公開設定
  ON 商品情報条件設定_ﾊﾟﾀｰﾝ公開設定.[業者CD] = [M_企業仕入先].[仕入先CD]
  OR 商品情報条件設定_ﾊﾟﾀｰﾝ公開設定.[業者CD] = 0
WHERE [M_企業仕入先].[企業CD] = :kigyoCode_1
  AND [M_仕入先].[FDB使用区分] = 1
UNION
SELECT
0 AS 仕入先CD
,'全業者' AS 仕入先略称
,CASE WHEN 商品情報条件設定_ﾊﾟﾀｰﾝ公開設定.[ﾊﾟﾀｰﾝID] IS NULL
  THEN '' ELSE
    CASE WHEN 商品情報条件設定_ﾊﾟﾀｰﾝ公開設定.[業者CD] = 0
      THEN 'checked' ELSE ''
    END
END AS チェック
,'false' AS 制御
FROM [M_企業仕入先]
LEFT JOIN [M_仕入先]
  ON [M_企業仕入先].[仕入先CD] = [M_仕入先].[仕入先CD]
LEFT JOIN (
  SELECT [ﾊﾟﾀｰﾝID],[業者CD]
  FROM [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定]
  WHERE [ﾊﾟﾀｰﾝID] = :patternId_2
) AS 商品情報条件設定_ﾊﾟﾀｰﾝ公開設定
ON 商品情報条件設定_ﾊﾟﾀｰﾝ公開設定.[業者CD] = 0
WHERE [M_企業仕入先].[企業CD] = :kigyoCode_2
  AND [M_仕入先].[FDB使用区分] = 1
ORDER BY [仕入先CD]
SQL;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        if ($patternId <> "") {
            $stmt->bindIntValue('patternId_1', $patternId);
            $stmt->bindIntValue('patternId_2', $patternId);
        }

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] からの削除処理。
     * @param array $criteria 削除対象のパターンID
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteDlPatternSetting(array $criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ]
WHERE dbo.[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝID] = :patternId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternId', $criteria['patternId']);
        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] からの削除処理。
     * @param array $criteria 削除対象のパターンID
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteDlPatternSettingMeisai(array $criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]
WHERE dbo.[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾊﾟﾀｰﾝID] = :patternId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternId', $criteria['patternId']);
        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定] からの削除処理。
     * @param array $criteria 削除対象のパターンID
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteDlPatternSettingRelease(array $criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定]
WHERE dbo.[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定].[ﾊﾟﾀｰﾝID] = :patternId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternId', $criteria['patternId']);
        //削除処理
        return $stmt->executeSql();
    }

    //endregion

    //region ULパターン
    /**
     * 表示情報の取得処理。
     **
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectULPatternData(): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
[ﾊﾟﾀｰﾝID] AS パターンID
,[ﾊﾟﾀｰﾝ名] AS パターン名
,[商品情報ﾌｧｲﾙ名] AS 商品情報
,[ITF情報ﾌｧｲﾙ名] AS ITF情報
,[内訳情報ﾌｧｲﾙ名] AS 内訳情報
,[画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名] AS 画像添付ファイル情報
,[食材情報ﾌｧｲﾙ名] AS 食材情報
  FROM [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ] WITH(NOLOCK)
WHERE [企業区分] = :workUserType
  AND [企業CD] = :kigyoCode
  ORDER BY [ﾊﾟﾀｰﾝ名]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());

        //複数項目取得
        return $stmt->selectArrayData();
    }

    //endregion

    //region getメソッドでの利用を想定したサンプルメソッド
    /**
     * DBシステム日時の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return DateTimeImmutable DBシステム日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDatabaseTime(): DateTimeImmutable
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss.fff') AS currentDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        try {
            //単一項目取得
            return date_create_immutable($stmt->selectFirstData());
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region パターン関連 ワークテーブルの操作関連
    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ]存在チェック
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExist_pattern(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT [ﾊﾟﾀｰﾝID]
FROM [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ]
WHERE [ﾊﾟﾀｰﾝID] = :patternId
SQL;

        $stmt = $this->prepare($sql, 60);
        $stmt->bindIntValue('patternId', $criteria['patternId']);

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]ワークテーブル登録処理。
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param int    $phase          0:新規登録/1:編集、複製
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableList_patternMeisai(string $createDateTime, array $criteria, int $phase): void
    {
        //事前削除
        $this->deleteWorkTable_patternMeisai($createDateTime);
        //ワーク登録
        if ($phase === 0) {
            $this->insertWorkTable_patternMeisaiNew($createDateTime);
        } else {
            $this->insertWorkTable_patternMeisaiCopy($createDateTime, $criteria);
        }

    }

    /**
     * ワークテーブル登録処理。（編集、複製）
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_patternMeisaiCopy(string $createDateTime, array $criteria): void
    {
        //SQL構築
        $sql = <<<SQL
        INSERT INTO [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]
(
    [AspitID]
    ,[作成日時]
    ,[ﾏｽﾀ識別CD]
    ,[項目連番]
    ,[表示順]
    ,[項目名]
    ,[DL表示順]
    ,[表示ﾌﾗｸﾞ]
    ,[常時表示ﾌﾗｸﾞ]
    ,[選択ﾌﾗｸﾞ]
    ,[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
    ,[商品情報ﾌﾗｸﾞ]
)
SELECT
    :aspitId
    ,:createDateTime
    ,[WK_FDB商品情報条件設定].[ﾏｽﾀ識別CD]
    ,[WK_FDB商品情報条件設定].[項目連番]
    ,[WK_FDB商品情報条件設定].[表示順]
    ,[WK_FDB商品情報条件設定].[項目名]
    ,[WK_FDB商品情報条件設定].[DL表示順]
    ,[WK_FDB商品情報条件設定].[表示ﾌﾗｸﾞ]
    ,[WK_FDB商品情報条件設定].[常時表示ﾌﾗｸﾞ]
    ,[WK_FDB商品情報条件設定].[選択ﾌﾗｸﾞ]
    ,[WK_FDB商品情報条件設定].[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
    ,[WK_FDB商品情報条件設定].[商品情報ﾌﾗｸﾞ]
FROM
(SELECT
   [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾊﾟﾀｰﾝID] AS ﾊﾟﾀｰﾝID
  ,[M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] AS ﾏｽﾀ識別CD
  ,[M_FDBﾏｽﾀ項目名管理].[項目連番] AS 項目連番
  ,[M_FDBﾏｽﾀ項目名管理].[表示順] AS 表示順
  ,[M_FDBﾏｽﾀ項目名管理].[項目名] AS 項目名
  ,CASE
    WHEN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] IS NULL
    THEN 0 ELSE [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順]
  END AS DL表示順
  ,0 AS 表示ﾌﾗｸﾞ
  ,CASE
    WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカーコード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカープライベートコード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード'
    THEN 1 ELSE 0
   END AS 常時表示ﾌﾗｸﾞ
  ,CASE
    WHEN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目連番] IS NULL
    THEN 0 ELSE 1
   END AS 選択ﾌﾗｸﾞ
  ,CASE
    WHEN ([M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ] = '' OR [M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ] IS NULL)
    THEN 0 ELSE 1
  END AS 注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
  ,1 AS 商品情報ﾌﾗｸﾞ
  FROM [M_FDBﾏｽﾀ項目名管理]
  LEFT JOIN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] WITH(NOLOCK)
    ON [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾏｽﾀ識別CD]
    AND [M_FDBﾏｽﾀ項目名管理].[項目連番] = [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目連番]
    AND [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾊﾟﾀｰﾝID] = :patternId_1
  UNION ALL
  SELECT
    [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾊﾟﾀｰﾝID] AS ﾊﾟﾀｰﾝID
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[ﾏｽﾀ識別CD] AS ﾏｽﾀ識別CD
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] AS 項目連番
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[表示順]  AS 表示順
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目名]  AS 項目名
    ,0 AS 食材DL表示順
    ,0 AS 食材表示ﾌﾗｸﾞ
    ,0 AS 食材常時表示ﾌﾗｸﾞ
    ,CASE
     WHEN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目連番] IS NULL
     THEN 0 ELSE 1
    END AS 選択ﾌﾗｸﾞ
    ,CASE
     WHEN ([M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ] = '' OR [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ] IS NULL)
     THEN 0 ELSE 1
    END AS 注釈_ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
    ,0 AS 商品情報ﾌﾗｸﾞ
    FROM [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ]
    LEFT JOIN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] WITH(NOLOCK)
      ON [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[ﾏｽﾀ識別CD] = [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾏｽﾀ識別CD]
      AND [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目連番]
      AND [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾊﾟﾀｰﾝID] = :patternId_2
) AS [WK_FDB商品情報条件設定]
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード'",
                "OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '業者食材CD' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '業者食材名称'", $sql);
            //（食材）表示ﾌﾗｸﾞ、常時表示ﾌﾗｸﾞ
            $sql = str_replace(",0 AS 食材表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (7,8) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            $sql = str_replace(",0 AS 食材常時表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (7,8) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            //（食材）DL表示順
            $sql = str_replace(",0 AS 食材DL表示順",
                ",CASE WHEN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] IS NULL THEN CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 7 THEN 1 ELSE CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 8 THEN 2 ELSE 0 END END ELSE [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] END AS DL表示順", $sql);
        } elseif ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード'",
                "OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材CD' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材名称'", $sql);
            //（食材）表示ﾌﾗｸﾞ、常時表示ﾌﾗｸﾞ
            $sql = str_replace(",0 AS 食材表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (1,2) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            $sql = str_replace(",0 AS 食材常時表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (1,2) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            //（食材）DL表示順
            $sql = str_replace(",0 AS 食材DL表示順",
                ",CASE WHEN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] IS NULL THEN CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 1 THEN 1 ELSE CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 2 THEN 2 ELSE 0 END END ELSE [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] END AS DL表示順", $sql);
        } else {
            $sql = str_replace(",0 AS 食材DL表示順", ",CASE WHEN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] IS NULL THEN 0 ELSE [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] END AS DL表示順", $sql);
            $sql = str_replace(",0 AS 食材表示ﾌﾗｸﾞ", ",0 AS 表示ﾌﾗｸﾞ", $sql);
            $sql = str_replace(",0 AS 食材常時表示ﾌﾗｸﾞ", ",0 AS 常時表示ﾌﾗｸﾞ", $sql);
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternId_1', $criteria['patternId']);
        $stmt->bindIntValue('patternId_2', $criteria['patternId']);

        //登録処理実行
        $stmt->executeSql();

    }

    /**
     * ワークテーブル登録処理。(新規登録)
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_patternMeisaiNew(string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
        INSERT INTO [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]
(
    [AspitID]
    ,[作成日時]
    ,[ﾏｽﾀ識別CD]
    ,[項目連番]
    ,[表示順]
    ,[項目名]
    ,[DL表示順]
    ,[表示ﾌﾗｸﾞ]
    ,[常時表示ﾌﾗｸﾞ]
    ,[選択ﾌﾗｸﾞ]
    ,[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
    ,[商品情報ﾌﾗｸﾞ]
)
SELECT
    :aspitId
    ,:createDateTime
    ,[WK_FDB商品情報条件設定].[ﾏｽﾀ識別CD]
    ,[WK_FDB商品情報条件設定].[項目連番]
    ,[WK_FDB商品情報条件設定].[表示順]
    ,[WK_FDB商品情報条件設定].[項目名]
    ,[WK_FDB商品情報条件設定].[DL表示順]
    ,0
    ,[WK_FDB商品情報条件設定].[常時表示ﾌﾗｸﾞ]
    ,[WK_FDB商品情報条件設定].[選択ﾌﾗｸﾞ]
    ,[WK_FDB商品情報条件設定].[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
    ,[WK_FDB商品情報条件設定].[商品情報ﾌﾗｸﾞ]
FROM
(SELECT
  [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] AS ﾏｽﾀ識別CD
  ,[M_FDBﾏｽﾀ項目名管理].[項目連番] AS 項目連番
  ,[M_FDBﾏｽﾀ項目名管理].[表示順] AS 表示順
  ,[M_FDBﾏｽﾀ項目名管理].[項目名] AS 項目名
  ,0 AS DL表示順
  ,CASE
   WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカーコード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカープライベートコード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード'
   THEN 1 ELSE 0
  END AS 常時表示ﾌﾗｸﾞ
  ,CASE
   WHEN (([M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカーコード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0) OR
       ([M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカープライベートコード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0) OR
       ([M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0))
   THEN 1 ELSE 0
  END AS 選択ﾌﾗｸﾞ
  ,CASE
   WHEN ([M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ] = '' OR [M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ] IS NULL)
   THEN 1 ELSE 0
  END AS 注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
  ,1 AS 商品情報ﾌﾗｸﾞ
  FROM [M_FDBﾏｽﾀ項目名管理]
  UNION ALL
  SELECT
    [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[ﾏｽﾀ識別CD] AS ﾏｽﾀ識別CD
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] AS 項目連番
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[表示順]  AS 表示順
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目名]  AS 項目名
    ,0 AS 食材DL表示順
    ,0 AS 食材常時表示ﾌﾗｸﾞ
    ,0 AS 食材選択ﾌﾗｸﾞ
    ,CASE WHEN ([M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ] = '' OR [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ] IS NULL)
     THEN 0 ELSE 1
    END AS 注釈_ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
    ,0 AS 商品情報ﾌﾗｸﾞ
    FROM [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ]
) AS [WK_FDB商品情報条件設定]
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE || $this->getAspitSession()->workUserType() === UserType::HONBU) {
            $replace =
                ",CASE WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカーコード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0 THEN ROW_NUMBER() OVER (ORDER BY [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD],[M_FDBﾏｽﾀ項目名管理].[項目連番]) + 1 ELSE"
                . " CASE WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカープライベートコード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0 THEN ROW_NUMBER() OVER (ORDER BY [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD],[M_FDBﾏｽﾀ項目名管理].[項目連番]) + 1 ELSE"
                . " CASE WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0 THEN ROW_NUMBER() OVER (ORDER BY [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD],[M_FDBﾏｽﾀ項目名管理].[項目連番]) + 1 ELSE"
                . " CASE WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材CD' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0 THEN ROW_NUMBER() OVER (ORDER BY [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD],[M_FDBﾏｽﾀ項目名管理].[項目連番]) + 1 ELSE"
                . " CASE WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材名称' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0 THEN ROW_NUMBER() OVER (ORDER BY [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD],[M_FDBﾏｽﾀ項目名管理].[項目連番]) + 1 ELSE"
                . " 0 END END END END END AS DL表示順";

            $sql = str_replace(',0 AS DL表示順', $replace, $sql);
        }

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード'",
                "OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '業者食材CD' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '業者食材名称'", $sql);
            //選択ﾌﾗｸﾞ
            $sql = str_replace("([M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0)",
                "([M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0) OR ([M_FDBﾏｽﾀ項目名管理].[項目名] = '業者食材CD' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0) OR ([M_FDBﾏｽﾀ項目名管理].[項目名] = '業者食材名称' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0)", $sql);
            //（食材）表示ﾌﾗｸﾞ、常時表示ﾌﾗｸﾞ
            $sql = str_replace(",0 AS 食材表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (7,8) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            $sql = str_replace(",0 AS 食材常時表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (7,8) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            //（食材）DL表示順
            $sql = str_replace(",0 AS 食材DL表示順",
                ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 7 THEN 1 ELSE (CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 8 THEN 2 ELSE 0 END) END AS DL表示順", $sql);
        } elseif ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード'",
                "OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材CD' OR [M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材名称'", $sql);
            //選択ﾌﾗｸﾞ
            $sql = str_replace("([M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0)",
                "([M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0) OR ([M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材CD' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0) OR ([M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材名称' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0)", $sql);
            //（食材）表示ﾌﾗｸﾞ、常時表示ﾌﾗｸﾞ
            $sql = str_replace(",0 AS 食材表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (1,2) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            $sql = str_replace(",0 AS 食材常時表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (1,2) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            //（食材）DL表示順
            $sql = str_replace(",0 AS 食材DL表示順",
                ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 1 THEN 1 ELSE (CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 2 THEN 2 ELSE 0 END) END AS DL表示順", $sql);
        } else {
            $sql = str_replace(",0 AS 食材DL表示順", ",0 AS DL表示順", $sql);
            $sql = str_replace(",0 AS 食材表示ﾌﾗｸﾞ", ",0 AS 表示ﾌﾗｸﾞ", $sql);
            $sql = str_replace(",0 AS 食材常時表示ﾌﾗｸﾞ", ",0 AS 常時表示ﾌﾗｸﾞ", $sql);
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);

        //登録処理実行
        $stmt->executeSql();

    }

    /**
     * [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]レコード取得処理
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[作成日時]
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai_patternMeisai(string $createDateTime): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾏｽﾀ識別CD]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目連番]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] + 1 AS 表示順
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目名]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[DL表示順]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示ﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[常時表示ﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[選択ﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[商品情報ﾌﾗｸﾞ]
,[M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ]
,[M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
,[M_FDBﾏｽﾀ項目名管理].[家庭用商品_基本]
,[M_FDBﾏｽﾀ項目名管理].[家庭用商品_品質]
,[M_FDBﾏｽﾀ項目名管理].[業務用商品_基本]
,[M_FDBﾏｽﾀ項目名管理].[業務用商品_品質]
,[M_FDBﾏｽﾀ項目名管理].[酒類_基本]
,[M_FDBﾏｽﾀ項目名管理].[PITS標準項目]
  FROM [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] WITH(NOLOCK)
  LEFT JOIN [M_FDBﾏｽﾀ項目名管理]
  ON [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
  AND [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
   AND [DL表示順] > 0
 ORDER BY [DL表示順]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable_patternMeisai(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]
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
     * ワークテーブル登録処理。(画面の項目順、項目を保存)
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkTable_patternMeisai(string $createDateTime, array $criteria): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]
SET
[選択ﾌﾗｸﾞ] = 1
,[DL表示順] = :order
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitId
AND [ﾏｽﾀ識別CD] = :masterCode
AND [項目連番] = :num
SQL;

        foreach ($criteria['masterCode'] as $key => $value) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindIntValue('masterCode', $value);
            $stmt->bindIntValue('num', $criteria['num'][$key]);
            $stmt->bindIntValue('order', $criteria['order'][$key]);

            //登録処理
            $stmt->executeSql();
        }

    }

    //TODO:未使用

    /**
     * ワークテーブルの行番号更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: 並び替えを動的に変更する場合、このメソッドに引数を増やして対応することを想定
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WZ_PHPプロトタイプ用].[作成日時]
,[WZ_PHPプロトタイプ用].[AspitID]
,[WZ_PHPプロトタイプ用].[プロトタイプCD]
,ROW_NUMBER() OVER (ORDER BY [WZ_PHPプロトタイプ用].[プロトタイプCD]) AS 行番号
 FROM [WZ_PHPプロトタイプ用]
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WZ_PHPプロトタイプ用].[作成日時]
 AND TMP.[AspitID] = [WZ_PHPプロトタイプ用].[AspitID]
 AND TMP.[プロトタイプCD] = [WZ_PHPプロトタイプ用].[プロトタイプCD]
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [プロトタイプ名称] = :name
,[プロトタイプ区分] = :kubun
,[プロトタイプ数量] = :amount
,[プロトタイプ倍率] = :rate
,[プロトタイプファイル名] = :fileName
,[削除フラグ] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [プロトタイプCD] = :code
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //TODO: デフォルト値の追加によりチェックボックス等の漏れを防止
                $requestData += [
                    'code_' . $key       => '',
                    'name_' . $key       => '',
                    'kubun_' . $key      => 0,
                    'amount_' . $key     => 0,
                    'rate_' . $key       => 0,
                    'fileName_' . $key   => '',
                    'deleteFlag_' . $key => 0,
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
                    $stmt->bindStrValue('name', $requestData['name_' . $key]);
                    $stmt->bindIntValue('kubun', $requestData['kubun_' . $key]);
                    $stmt->bindIntValue('amount', $requestData['amount_' . $key]);
                    $stmt->bindDecValue('rate', $requestData['rate_' . $key]);
                    $stmt->bindStrValue('fileName', $requestData['fileName_' . $key]);
                    $stmt->bindBoolValue('deleteFlag', ($requestData['deleteFlag_' . $key] === '1'));
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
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
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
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
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
,[行番号]
,[削除フラグ]
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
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

        //TODO: ※必要があれば $data の加工も可能（※foreach時の「&」による参照渡しはこのような加工時のみ使用すること）
        //foreach ($data as &$row) {
        //    $row['加工情報'] = 1;
        //}
        $pagingData->data = $data;

        return $pagingData;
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
    public function updateRecord(array $requestData, string $updateDateTime): int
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
    public function insertRecord(array $requestData, string $updateDateTime): int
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

    //region kickExePreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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

    /**
     * [M_ユーザ別画面別帳票表示設定]のレコード取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array [出力形式(ページ番号), 出力形式(出力日付), 出力形式(出力時間)]
     * @throws AspitDatabaseException
     */
    public function selectConfigurePdfData(): array
    {
        $dao = new ConfigurePdfDao($this->info);
        $result = $dao->selectData($this->getAspitSession()->workComCode(), $this->getAspitSession()->logonUserId(), $this->programId);
        return [$result['formatPage'], $result['formatDate'], $result['formatTime']];
    }
    //endregion

    //region waitPreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * プレビュー用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 更新行数
     */
    public function updatePreviewLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region kickExeDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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

    //region uploadFileメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $targetFileName 処理対象ファイル名
     * @param string $targetFilePath 処理対象のファイルパス
     * @return string [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog(string $targetFileName, string $targetFilePath): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_アップロードログF]
([実行日時]
,[ProgramId]
,[実行ユーザID]
,[ログオン利用者区分]
,[作業ユーザ企業CD]
,[作業ユーザ店舗CD]
,[ファイル名]
,[処理対象ファイルパス]
)
VALUES
(replace(CONVERT(varchar, getdate(), 121), '-', '/')
,:programId
,:logonUserId
,:logonUserType
,:kigyoCode
,:tenpoCode
,CONVERT(varchar(200), :targetFileName)
,:targetFilePath
)
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('logonUserType', $aspitSession->logonUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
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
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_アップロードログF] SET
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
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_アップロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_アップロードログF] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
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
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * アップロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateUploadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_アップロードログF] SET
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * [L_アップロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param int $limitCount 抽出件数
     * @return array [L_アップロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [処理ID]
,[実行日時]
,[実行ユーザID]
,[処理ｽﾃｰﾀｽ]
,[対象件数]
,[処理件数]
,[エラー件数]
,[ファイル名]
,[処理対象ファイルパス]
,[バックアップファイルパス]
,[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
 AND ログ.[ログオン利用者区分] = :logonUserType
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $sql = str_replace('TOP 100', "TOP $limitCount", $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ログオン利用者区分] = :logonUserType', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [L_プレビューログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
 ログ.[ファイル名]
,ログ.[バックアップファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ファイル名'];
        $filePath = $fileInfo['バックアップファイルパス'];
        return [$fileName, $filePath];
    }

    /**
     * [L_アップロードログF] の取得処理（エラーファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
 ログ.[ファイル名]
,ログ.[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['ファイル名'];
        $filePath = $fileInfo['エラーファイルパス'];
        return [$fileName, $filePath];
    }
    //endregion
}
