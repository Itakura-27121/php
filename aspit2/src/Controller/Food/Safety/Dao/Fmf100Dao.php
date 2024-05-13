<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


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
     * 食の安心機能使用区分の取得処理。
     *
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 未サポートの呼び出しが実行された場合
     */
    public function selectExistFDBKubun(): bool
    {
        //SQL構築
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::SHIIRE:
                $sql = <<<SHIIRE
SELECT *
FROM [M_仕入先] WITH(NOLOCK)
WHERE [M_仕入先].[仕入先CD] = :workComCode
AND [M_仕入先].[FDB使用区分] = 1
SHIIRE;
                break;
            case UserType::MAKER:
                //メーカーログイン時はチェック不要
                return true;
            case UserType::HONBU:
            case UserType::TENPO:
                $sql = <<<HONBU
SELECT *
FROM [M_企業修正] WITH(NOLOCK)
WHERE [M_企業修正].[企業CD] = :workComCode
AND [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分] = 1
HONBU;
                break;
            default:
                //サポート無し
                throw new AspitUnexpectedException();
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());

        //存在チェック
        return $stmt->selectExistData();
    }

    //endregion

    //region 必須項目設定
    /**
     * 表示情報の取得処理。
     **
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDefaultData(): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
[初期表示_PITS項目]
,[初期表示_業務用商品_基本]
,[初期表示_業務用商品_品質]
,[初期表示_家庭用商品_基本]
,[初期表示_家庭用商品_品質]
,[初期表示_酒類_基本]
,[初期表示_カテゴリーなし]
FROM [M_FDB商品情報基本] WITH(NOLOCK)
WHERE [利用者区分] = :workUserType
  AND [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }

        //１行を[項目名 => 値]形式の１次元配列で読み込む
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //存在しない場合初期値
            return [
                '初期表示_PITS項目'        => "0",
                '初期表示_業務用商品_基本' => "1",
                '初期表示_業務用商品_品質' => "1",
                '初期表示_家庭用商品_基本' => "0",
                '初期表示_家庭用商品_品質' => "0",
                '初期表示_酒類_基本'       => "0",
                '初期表示_カテゴリーなし'         => "0"
            ];
        }
    }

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
,[M_FDBﾏｽﾀ項目名管理].[表示用項目名]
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
  INNER JOIN [M_FDB商品情報条件設定_必須項目]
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
     * @param array $alwaysListData 常時表示項目
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShohinListData(array $alwaysListData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
,[M_FDBﾏｽﾀ項目名管理].[項目連番]
,[M_FDBﾏｽﾀ項目名管理].[表示順]
,[M_FDBﾏｽﾀ項目名管理].[項目名]
,[M_FDBﾏｽﾀ項目名管理].[表示用項目名]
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
  ORDER BY [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD],[M_FDBﾏｽﾀ項目名管理].[表示順]
SQL;
        $excludeData = [];
        foreach ($alwaysListData as $value) {
            $excludeData[] = $value["項目名"];
        }
        $exclude_str = implode(",", preg_replace("/^(.*?)$/", "'$1'", $excludeData));

        $replace = " WHERE [M_FDBﾏｽﾀ項目名管理].[項目名] NOT IN (" . $exclude_str . ")";
        $sql = str_replace(' WHERE [M_FDBﾏｽﾀ項目名管理].[項目連番] <> 0', $replace, $sql);

        $stmt = $this->prepare($sql);

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 表示情報(食材)の取得処理。
     **
     * @param array $alwaysListData 常時表示項目
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShokuzaiListData(array $alwaysListData): array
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
ORDER BY [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[表示順]
SQL;

        $parameterInfoList = new ParameterInfoList();

        $excludeData = [];
        foreach ($alwaysListData as $value) {
            $excludeData[] = $value["項目名"];
        }
        $exclude_str = implode(",", preg_replace("/^(.*?)$/", "'$1'", $excludeData));

        $replace = "AND [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目名] NOT IN (" . $exclude_str . ")";
        $sql = str_replace('AND [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] <> 0', $replace, $sql);

        $stmt = $this->prepare($sql);

        $parameterInfoList->addIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindParameterInfoList($parameterInfoList);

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
     * [M_FDB商品情報条件設定_非公開項目] からの削除処理。
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deletePrivateItem(array $criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB商品情報条件設定_非公開項目]
WHERE dbo.[M_FDB商品情報条件設定_非公開項目].[企業CD] = :kigyoCode
AND dbo.[M_FDB商品情報条件設定_非公開項目].[FC区分] = :targetTenpo
AND dbo.[M_FDB商品情報条件設定_非公開項目].[PB/NB分類ｺｰﾄﾞ] = :shohinType
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('targetTenpo', $criteria["targetTenpo"]);
        $stmt->bindIntValue('shohinType', $criteria["shohinType"]);

        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [WM_FDB商品情報条件設定_項目設定]ワークテーブル登録処理。
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableList_requiredItem(string $createDateTime): void
    {
        //事前削除
        $this->deleteWorkTable_itemSetting($createDateTime);

        //[M_FDB商品情報条件設定_必須項目]の存在チェック
        if ($this->selectExist_required()) {
            //ワーク登録(修正)
            $this->insertWorkTable_requiredItemModify($createDateTime);
        } else {
            //ワーク登録（新規登録）
            $this->insertWorkTable_requiredItemNew($createDateTime);
        }
    }

    /**
     * [WM_FDB商品情報条件設定_項目設定]ワークテーブル登録処理。
     *
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableList_privateItem(array $criteria, string $createDateTime): void
    {
        //事前削除
        $this->deleteWorkTable_itemSetting($createDateTime);
        $this->deleteWorkTable_shohinSetting($createDateTime);

        //[M_FDB商品情報条件設定_非公開項目]の存在チェック
        if ($this->selectExist_privateItem($criteria)) {
            //ワーク登録(非公開項目/公開項目)
            $this->insertWorkTable_privateItemModify($criteria, $createDateTime);
        } else {
            //ワーク登録
            $this->insertWorkTable_privateItemNew($criteria, $createDateTime);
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
     * [M_FDB商品情報条件設定_非公開項目]存在チェック
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExist_privateItem(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT [企業CD],[FC区分]
FROM [M_FDB商品情報条件設定_非公開項目]
WHERE [PB/NB分類ｺｰﾄﾞ] = :shohinType
AND [企業CD] = :kigyoCode
SQL;

        $parameterInfoList = new ParameterInfoList();

        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //対象店舗
        if ($criteria["targetTenpo"] !== "") {
            $sql = str_replace('AND [企業CD] = :kigyoCode', 'AND [企業CD] = :kigyoCode AND [FC区分] = :targetTenpo', $sql);
            $parameterInfoList->addIntValue('targetTenpo', $criteria["targetTenpo"]);
        }
        //PB/NB分類ｺｰﾄﾞ
        if ($criteria["shohinType"] === "9" || $criteria["shohinType"] === "") {
            $parameterInfoList->addStrValue('shohinType', "9");
        } else {
            $parameterInfoList->addStrValue('shohinType', $criteria["shohinType"]);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable_itemSetting(string $createDateTime)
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
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_商品設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable_shohinSetting(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_FDB商品情報条件設定_商品設定]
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
     * ワークテーブル登録処理。（必須項目、編集）
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_requiredItemModify(string $createDateTime): void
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
  WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')
  THEN 1 ELSE 0
 END AS 常時表示ﾌﾗｸﾞ
,CASE
  WHEN [M_FDB商品情報条件設定_必須項目].[項目連番] IS NULL
  THEN 0 ELSE 1
 END AS 選択ﾌﾗｸﾞ
,CASE
  WHEN ISNULL([M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ], '') = ''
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
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')",
                "IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '業者食材CD', '業者食材名称')", $sql);
        } elseif ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')",
                "IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '企業食材CD', '企業食材名称')", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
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
     * [WM_FDB商品情報条件設定_項目設定] / レコード取得処理
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai_item(string $createDateTime): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
[WM_FDB商品情報条件設定_項目設定].[ﾏｽﾀ識別CD]
,[WM_FDB商品情報条件設定_項目設定].[項目連番]
,[WM_FDB商品情報条件設定_項目設定].[表示順]
,[WM_FDB商品情報条件設定_項目設定].[項目名]
,CASE WHEN [M_FDBﾏｽﾀ項目名管理].[表示用項目名] IS NULL
  THEN [M_FDBﾏｽﾀ項目名管理].[項目名]
  ELSE [M_FDBﾏｽﾀ項目名管理].[表示用項目名]
END AS 表示用項目名
,[WM_FDB商品情報条件設定_項目設定].[表示ﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_項目設定].[常時表示ﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_項目設定].[選択ﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_項目設定].[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
,[M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ]
  FROM [WM_FDB商品情報条件設定_項目設定] WITH(NOLOCK)
  LEFT JOIN [M_FDBﾏｽﾀ項目名管理]
  ON [WM_FDB商品情報条件設定_項目設定].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
  AND [WM_FDB商品情報条件設定_項目設定].[項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
 WHERE [WM_FDB商品情報条件設定_項目設定].[作成日時] = :createDateTime
   AND [WM_FDB商品情報条件設定_項目設定].[AspitID] = :aspitId
   AND NOT ([WM_FDB商品情報条件設定_項目設定].[常時表示ﾌﾗｸﾞ] = 1 AND [WM_FDB商品情報条件設定_項目設定].[ﾏｽﾀ識別CD] <> 0)
 ORDER BY [常時表示ﾌﾗｸﾞ] DESC, [ﾏｽﾀ識別CD],[表示順]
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
     * @param string $createDateTime [M_FDB商品情報条件設定_必須項目].[更新日時]
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertRequiredSetting(array $criteria, string $createDateTime): void
    {
        $recordList = [];
        foreach ($criteria['masterCode'] as $key => $value) {
            $record = [
                'userType'       => $this->getAspitSession()->workUserType(),
                'kigyoCode'      => $this->getAspitSession()->workComCode(),
                'masterCode'     => $value,
                'num'            => $criteria['num'][$key],
                'userId'         => $this->getAspitSession()->logonUserId(),
                'createDateTime' => $createDateTime,
            ];
            $recordList[] = $record;
        }

        $record250 = [];
        $record250List = [];
        foreach ($recordList as $record) {
            $record250[] = $record;
            if (count($record250) === 250) {
                $record250List[] = $record250;
                $record250 = [];
            }
        }
        if ($record250) {
            $record250List[] = $record250;
        }

        //SQL構築
        $baseSql = <<<SQL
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
(:userType,:kigyoCode,:masterCode,:num,:userId,:createDateTime)
SQL;
        foreach ($record250List as $record250) {
            $parameterInfoList = new ParameterInfoList();
            $valuesList = [];
            foreach ($record250 as $key => $record) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $valuesList[] = "(:userType_$suffix,:kigyoCode_$suffix,:masterCode_$suffix,:num_$suffix,:userId_$suffix,:createDateTime_$suffix)";
                $parameterInfoList->addIntValue("userType_$suffix", $record['userType']);
                $parameterInfoList->addIntValue("kigyoCode_$suffix", $record['kigyoCode']);
                $parameterInfoList->addIntValue("masterCode_$suffix", $record['masterCode']);
                $parameterInfoList->addIntValue("num_$suffix", $record['num']);
                $parameterInfoList->addStrValue("userId_$suffix", $record['userId']);
                $parameterInfoList->addStrValue("createDateTime_$suffix", $record['createDateTime']);
            }
            $sql = str_replace("(:userType,:kigyoCode,:masterCode,:num,:userId,:createDateTime)", implode(',', $valuesList), $baseSql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);
            //更新系SQL実行
            $stmt->executeSql();
        }
    }

    /**
     * [WM_FDB商品情報条件設定_項目設定]更新処理。
     * @param array  $criteria       入力フォームの情報
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateWorkTable_privateItem(array $criteria, string $createDateTime): void
    {
        //SQL構築(ワークの選択ﾌﾗｸﾞを全て0にする)
        $sql = <<<SQL
UPDATE [WM_FDB商品情報条件設定_項目設定]
SET
[選択ﾌﾗｸﾞ] = 0
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitId
AND [常時表示ﾌﾗｸﾞ] <> 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);

        //登録処理
        $stmt->executeSql();

        //SQL構築(選択された対象の選択ﾌﾗｸﾞ=1にする)
        $sql = <<<SQL
UPDATE [WM_FDB商品情報条件設定_項目設定]
SET
[選択ﾌﾗｸﾞ] = 1
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitId
AND [ﾏｽﾀ識別CD] = :masterCode
AND [項目連番] = :num
AND [常時表示ﾌﾗｸﾞ] <> 1
SQL;

        foreach ($criteria['masterCode'] as $key => $value) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('masterCode', $value);
            $stmt->bindIntValue('num', $criteria['num'][$key]);

            //登録処理
            $stmt->executeSql();
        }
    }

    /**
     * [M_FDB商品情報条件設定_非公開項目]登録処理。(非公開項目制御 / 公開項目制御)
     *
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param string $createDateTime [M_FDB商品情報条件設定_非公開項目].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPrivateItem(array $criteria, string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
        INSERT INTO [M_FDB商品情報条件設定_非公開項目]
(
[企業CD]
,[FC区分]
,[ﾏｽﾀ識別CD]
,[項目連番]
,[ﾕｰｻﾞID]
,[更新日時]
,[PB/NB分類ｺｰﾄﾞ]
)
SELECT
:kigyoCode
,:targetTenpo
,[WM_FDB商品情報条件設定_項目設定].[ﾏｽﾀ識別CD]
,[WM_FDB商品情報条件設定_項目設定].[項目連番]
,:logonUserId
,:createDateTime_1
,:shohinType
FROM [WM_FDB商品情報条件設定_項目設定]
WHERE [WM_FDB商品情報条件設定_項目設定].[AspitID] = :aspitId
AND [WM_FDB商品情報条件設定_項目設定].[作成日時] = :createDateTime_2
AND [WM_FDB商品情報条件設定_項目設定].[選択ﾌﾗｸﾞ] = :selectFlag
AND [WM_FDB商品情報条件設定_項目設定].[照会ﾌﾗｸﾞ] = 0
SQL;

        $parameterInfoList = new ParameterInfoList();

        $parameterInfoList->addStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('targetTenpo', $criteria["targetTenpo"]);
        $parameterInfoList->addStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $parameterInfoList->addStrValue('createDateTime_1', $createDateTime);
        $parameterInfoList->addStrValue('shohinType', $criteria["shohinType"]);
        $parameterInfoList->addStrValue('createDateTime_2', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        if ($criteria["pageStatus"] === "1") {
            //非公開項目制御
            $parameterInfoList->addIntValue('selectFlag', 1);
        } else {
            //公開項目制御
            $parameterInfoList->addIntValue('selectFlag', 0);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //登録処理実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブル登録処理。（必須項目、編集）
     *
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param string $createDateTime [M_FDB商品情報条件設定_非公開商品].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_privateItemModify(array $criteria, string $createDateTime): void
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
  WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')
  THEN 1 ELSE 0
 END AS 常時表示ﾌﾗｸﾞ
,0 AS 選択ﾌﾗｸﾞ
,CASE
  WHEN ISNULL([M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ], '') = ''
  THEN 0 ELSE 1
 END AS 注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
,0 AS 照会ﾌﾗｸﾞ
FROM [M_FDBﾏｽﾀ項目名管理]
LEFT JOIN [M_FDB商品情報条件設定_非公開項目]
ON [M_FDB商品情報条件設定_非公開項目].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
AND [M_FDB商品情報条件設定_非公開項目].[項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
AND [M_FDB商品情報条件設定_非公開項目].[企業CD] = :kigyoCode
AND [M_FDB商品情報条件設定_非公開項目].[FC区分] = :targetTenpo
AND [M_FDB商品情報条件設定_非公開項目].[PB/NB分類ｺｰﾄﾞ] = :shohinType
) AS WORK
SQL;

        $parameterInfoList = new ParameterInfoList();

        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('kigyoCode', $this->getAspitSession()->workComCode());

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')",
                "IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '業者食材CD', '業者食材名称')", $sql);
        } elseif ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')",
                "IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '企業食材CD', '企業食材名称')", $sql);
        }
        if ($criteria["privateType"] === "0") {
            //非公開項目制御
            $sql = str_replace(",0 AS 選択ﾌﾗｸﾞ", ",CASE WHEN [M_FDB商品情報条件設定_非公開項目].[項目連番] IS NULL THEN 0 ELSE 1 END AS 選択ﾌﾗｸﾞ", $sql);
        } else {
            //公開項目制御
            $sql = str_replace(",0 AS 選択ﾌﾗｸﾞ", ",CASE WHEN [M_FDB商品情報条件設定_非公開項目].[項目連番] IS NULL THEN 1 ELSE 0 END AS 選択ﾌﾗｸﾞ", $sql);
        }
        //対象店舗
        if ($criteria["targetTenpo"] !== "") {
            $parameterInfoList->addIntValue('targetTenpo', $criteria["targetTenpo"]);
        } else {
            $parameterInfoList->addIntValue('targetTenpo', 0);
        }
        //設定対象表示
        if ($criteria["shohinType"] === "9" || $criteria["shohinType"] === "") {
            $parameterInfoList->addStrValue('shohinType', "9");
        } else {
            $parameterInfoList->addIntValue('shohinType', $criteria["shohinType"]);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //登録処理実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブル登録処理。（必須項目、新規）
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_requiredItemNew(string $createDateTime): void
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
  WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')
  THEN 1 ELSE 0
END AS 常時表示ﾌﾗｸﾞ
,0 AS 選択ﾌﾗｸﾞ
,CASE
  WHEN ISNULL([M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ], '') = ''
  THEN 0 ELSE 1
END AS 注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
,0 AS 照会ﾌﾗｸﾞ
FROM [M_FDBﾏｽﾀ項目名管理]
) AS WORK
WHERE WORK.[常時表示ﾌﾗｸﾞ] = 1
SQL;

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')",
                "IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '業者食材CD', '業者食材名称')", $sql);
        } elseif ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')",
                "IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '企業食材CD', '企業食材名称')", $sql);
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);

        //登録処理実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブル登録処理。（非公開項目制御 / 公開項目制御、新規）
     *
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param string $createDateTime [WM_FDB商品情報条件設定_項目設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_privateItemNew(array $criteria, string $createDateTime): void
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
  WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')
  THEN 1 ELSE 0
END AS 常時表示ﾌﾗｸﾞ
,0 AS 選択ﾌﾗｸﾞ
,CASE
  WHEN ISNULL([M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ], '') = ''
  THEN 0 ELSE 1
END AS 注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
,0 AS 照会ﾌﾗｸﾞ
FROM [M_FDBﾏｽﾀ項目名管理]
LEFT JOIN [M_FDB商品情報条件設定_非公開項目]
ON [M_FDB商品情報条件設定_非公開項目].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
AND [M_FDB商品情報条件設定_非公開項目].[項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
AND [M_FDB商品情報条件設定_非公開項目].[企業CD] = :kigyoCode
AND [M_FDB商品情報条件設定_非公開項目].[FC区分] = :targetTenpo
AND [M_FDB商品情報条件設定_非公開項目].[PB/NB分類ｺｰﾄﾞ] = :shohinType
) AS WORK
SQL;

        $parameterInfoList = new ParameterInfoList();

        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')",
                "IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '業者食材CD', '業者食材名称')", $sql);
        } elseif ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')",
                "IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '企業食材CD', '企業食材名称')", $sql);
        }
        if ($criteria["pageStatus"] === "1") {
            //非公開項目制御
            $sql = str_replace(",0 AS 選択ﾌﾗｸﾞ", ",CASE WHEN [M_FDB商品情報条件設定_非公開項目].[項目連番] IS NULL THEN 0 ELSE 1 END AS 選択ﾌﾗｸﾞ", $sql);
        } else {
            //公開項目制御
            $sql = str_replace(",0 AS 選択ﾌﾗｸﾞ", ",CASE WHEN [M_FDB商品情報条件設定_非公開項目].[項目連番] IS NULL THEN 1 ELSE 0 END AS 選択ﾌﾗｸﾞ", $sql);
        }

        //対象店舗
        if ($criteria["targetTenpo"] !== "") {
            $parameterInfoList->addIntValue('targetTenpo', $criteria["targetTenpo"]);
        } else {
            $parameterInfoList->addIntValue('targetTenpo', 0);
        }
        //PB/NB分類ｺｰﾄﾞ
        if ($criteria["shohinType"] === "9" || $criteria["shohinType"] === "") {
            $parameterInfoList->addStrValue('shohinType', "9");
        } else {
            $parameterInfoList->addStrValue('shohinType', $criteria["shohinType"]);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //登録処理実行
        $stmt->executeSql();
    }

    //endregion

    //region 非公開商品制御
    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkTable_privateShohin(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_FDB商品情報]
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
     * [L_商品情報検索実行ﾛｸﾞF]の更新処理
     *
     * @param string $createDateTime 作成日時
     * @return string 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSearchLog(string $createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_商品情報検索実行ﾛｸﾞF] (
    [AspitID]
  , [作成日時]
  , [処理ｽﾃｰﾀｽ]
  , [利用者区分]
  , [企業CD]
  , [店舗CD]
  , [ﾕｰｻﾞID]
)
VALUES (
  :aspitId
, :createDateTime
, 0
, :workUserType
, :kigyoCode
, :tenpoCode
, :logonUserId
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->logonBrcCode());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        //INSERT実行
        $stmt->executeSql();

        //挿入された最後のID値を返す
        return $this->conn->lastInsertId();
    }

    /**
     * 検索実行時のバッチのステータスを確認する。
     *
     * @return string バッチのステータス
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchStatus($createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [処理ｽﾃｰﾀｽ]
FROM [L_商品情報検索実行ﾛｸﾞF] WITH (NOLOCK)
WHERE
    [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_商品情報検索実行ﾛｸﾞF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * 検索実行用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $createDateTime [L_商品情報検索実行ﾛｸﾞF].[作成日時]
     * @return int 更新行数
     */
    public function updateSearchLogStatus_ProcessingToFailed(string $createDateTime): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_商品情報検索実行ﾛｸﾞF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [AspitID] = :aspitId
   AND [作成日時] = :createDateTime
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
            $stmt->bindStrValue('createDateTime', $createDateTime);
            //DELETE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }

    /**
     * ワークテーブルの重複項目削除
     *
     * @param string $createDateTime [WM_FDB商品情報].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkDuplicate_privateShohin(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
WITH WORK AS (
  SELECT
    ROW_NUMBER() OVER (
     PARTITION BY [企業登録ﾌﾗｸﾞ], [商品名], [商品情報業者CD],  [メーカーコード], [メーカープライベートコード], [共通商品コード]
      ORDER BY [メーカーコード], [メーカープライベートコード], [共通商品コード]
     ) AS RN
  FROM [WM_FDB商品情報]
  WHERE [WM_FDB商品情報].[AspitID] = :aspitId
    AND [WM_FDB商品情報].[作成日時] = :createDateTime
)
DELETE
FROM WORK
WHERE RN > 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //更新処理
        $stmt->executeSql();

    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WM_FDB商品情報].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkRowNumber_privateShohin(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_FDB商品情報]
SET
    [行番号] = TMP.行番号
FROM
    (
        SELECT
              [作成日時]
            , [AspitID]
            , [業者CD]
            , [業者食材CD]
            , [業者食材名称]
            , [商品情報業者CD]
            , [メーカーコード]
            , [メーカープライベートコード]
            , [共通商品コード]
            , ROW_NUMBER() OVER (
                ORDER BY
                    [メーカーコード]
                    , [メーカープライベートコード]
                    , [共通商品コード]
            ) AS 行番号
        FROM
            [WM_FDB商品情報]
        WHERE
            [WM_FDB商品情報].[作成日時] = :createDateTime
            AND [WM_FDB商品情報].[AspitID] = :aspitId
    ) AS TMP
WHERE
    TMP.[作成日時] = [WM_FDB商品情報].[作成日時]
    AND TMP.[AspitID] = [WM_FDB商品情報].[AspitID]
    AND TMP.[業者CD] = [WM_FDB商品情報].[業者CD]
    AND TMP.[業者食材CD] = [WM_FDB商品情報].[業者食材CD]
    AND TMP.[商品情報業者CD] = [WM_FDB商品情報].[商品情報業者CD]
    AND TMP.[メーカーコード] = [WM_FDB商品情報].[メーカーコード]
    AND TMP.[メーカープライベートコード] = [WM_FDB商品情報].[メーカープライベートコード]
    AND TMP.[共通商品コード] = [WM_FDB商品情報].[共通商品コード]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WM_FDB商品情報]レコード取得処理（ページネーションあり）。
     *
     *
     * @param string     $createDateTime [WM_FDB商品情報].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai_privateShohin(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_FDB商品情報] WITH(NOLOCK)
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
    [商品情報業者CD]
    , [メーカーコード]
    , [メーカープライベートコード]
    , [共通商品コード]
    , [企業登録ﾌﾗｸﾞ]
    , [商品名]
    , [メーカー名]
    , [行番号]
 FROM [WM_FDB商品情報] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND ([行番号] BETWEEN :rowNumberFrom AND :rowNumberTo)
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

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable_privateShohin(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable_privateShohin($createDateTime);
        //INSERT実行
        return $this->insertWorkByCriteria_privateShohin($createDateTime, $criteria);
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria_privateShohin(string $createDateTime, array $criteria): int
    {
        //[WM_FDB商品情報出力条件]の登録
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDB商品情報出力条件]
([AspitID]
,[作成日時]
,[企業CD]
,[業者食材CDFROM]
,[業者食材CDTO]
,[業者食材名称]
,[仕入先CD]
,[大分類CD]
,[企業食材CDFROM]
,[企業食材CDTO]
,[企業食材名称]
,[商品関連付]
,[自社登録商品]
,[取扱終了食材]
,[ﾒｰｶｰ名]
,[ﾒｰｶｰｺｰﾄﾞFROM]
,[ﾒｰｶｰｺｰﾄﾞTO]
,[ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞFROM]
,[ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞTO]
,[共通商品ｺｰﾄﾞFROM]
,[共通商品ｺｰﾄﾞTO]
,[PB/NB分類コード]
,[商品名称]
,[商品名称条件]
,[規格]
,[規格条件]
,[ｱﾚﾙｹﾞﾝ情報]
,[ｱﾚﾙｹﾞﾝｺﾝﾀﾐ]
,[原産国ｺｰﾄﾞ]
,[原産国_曖昧]
,[原産国条件]
,[原材料]
,[原材料条件]
,[原材料原産地]
,[原材料原産地条件]
,[主原料の遺伝子組換]
,[必須項目_全て]
,[必須項目_一部]
,[必須項目_取引先]
,[店舗区分]
,[参照対象]
,[取扱食材基準日]
,[商品情報登録元_企業]
,[商品情報登録元_仕入先]
,[商品情報登録元_ﾒｰｶｰ]
,[最終更新日付From]
,[最終更新日付To]
,[最終確認日付From]
,[最終確認日付To]
,[栄養成分区分]
,[表示用栄養成分]
,[食材名称区分]
,[食材ｺｰﾄﾞ検索区分]
,[ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞ検索区分]
,[共通商品ｺｰﾄﾞ検索区分]
)
SELECT
:aspitId AS [AspitID]
,:createDateTime AS [作成日時]
,0 AS [企業CD]
,'' AS [業者食材CDFROM]
,'' AS [業者食材CDTO]
,'' AS [業者食材名称]
,:shiiresakiCode AS [仕入先CD]
,0 AS [大分類CD]
,:kigyoShokuzaiCodeFrom AS [企業食材CDFROM]
,:kigyoShokuzaiCodeTo AS [企業食材CDTO]
,:kigyoShokuzaiName AS [企業食材名称]
,2 AS [商品関連付]
,0 AS [自社登録商品]
,0 AS [取扱終了食材]
,:makerName AS [ﾒｰｶｰ名]
,:makerCodeFrom AS [ﾒｰｶｰｺｰﾄﾞFROM]
,:makerCodeTo AS [ﾒｰｶｰｺｰﾄﾞTO]
,:makerPrivateCodeFrom AS [ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞFROM]
,:makerPrivateCodeTo AS [ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞTO]
,:commonShohinCodeFrom AS [共通商品ｺｰﾄﾞFROM]
,:commonShohinCodeTo AS [共通商品ｺｰﾄﾞTO]
,:pb_nbCode AS [PB/NB分類コード]
,:shohinName AS [商品名称]
,1 AS [商品名称条件]
,'' AS [規格]
,1 AS [規格条件]
,0 AS [ｱﾚﾙｹﾞﾝ情報]
,0 AS [ｱﾚﾙｹﾞﾝｺﾝﾀﾐ]
,'0' AS [原産国ｺｰﾄﾞ]
,'' AS [原産国_曖昧]
,0 AS [原産国条件]
,'' AS [原材料]
,2 AS [原材料条件]
,'' AS [原材料原産地]
,1 AS [原材料原産地条件]
,0 AS [主原料の遺伝子組換]
,0 AS [必須項目_全て]
,0 AS [必須項目_一部]
,0 AS [必須項目_取引先]
,:workUserType AS [店舗区分]
,0 AS [参照対象]
,'' AS [取扱食材基準日]
,1 AS [商品情報登録元_企業]
,1 AS [商品情報登録元_仕入先]
,1 AS [商品情報登録元_ﾒｰｶｰ]
,'' AS [最終更新日付From]
,'' AS [最終更新日付To]
,'' AS [最終確認日付From]
,'' AS [最終確認日付To]
,9 AS [栄養成分区分]
,0 AS [表示用栄養成分]
,1 AS [食材名称区分]
,4 AS [食材ｺｰﾄﾞ検索区分]
,4 AS [ﾒｰｶｰﾌﾟﾗｲﾍﾞｰﾄｺｰﾄﾞ検索区分]
,4 AS [共通商品ｺｰﾄﾞ検索区分]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //仕入先
        if ($criteria['shiiresaki'] !== "") {
            $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresaki']);
        } else {
            $stmt->bindIntValue('shiiresakiCode', 0);
        }
        //店舗区分
        $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        //企業食材
        $stmt->bindStrValue('kigyoShokuzaiCodeFrom', $criteria['kigyoShokuzaiCodeFrom']);
        $stmt->bindStrValue('kigyoShokuzaiCodeTo', $criteria['kigyoShokuzaiCodeTo']);
        $stmt->bindStrValue('kigyoShokuzaiName', $criteria['kigyoShokuzaiName']);
        //メーカー名
        $stmt->bindStrValue('makerName', $criteria['makerName']);
        //メーカーコード
        $stmt->bindStrValue('makerCodeFrom', $criteria['makerCodeFrom']);
        $stmt->bindStrValue('makerCodeTo', $criteria['makerCodeTo']);
        //メーカープライベートコード
        $stmt->bindStrValue('makerPrivateCodeFrom', $criteria['makerPrivateCodeFrom']);
        $stmt->bindStrValue('makerPrivateCodeTo', $criteria['makerPrivateCodeTo']);
        //共通商品コード
        $stmt->bindStrValue('commonShohinCodeFrom', $criteria['commonShohinCodeFrom']);
        $stmt->bindStrValue('commonShohinCodeTo', $criteria['commonShohinCodeTo']);
        //PB/NBコード
        if ($criteria['pb_nbCode'] === "0") {
            $stmt->bindStrValue('pb_nbCode', '');
        } else {
            $stmt->bindStrValue('pb_nbCode', $criteria['pb_nbCode']);
        }
        //商品名
        $stmt->bindStrValue('shohinName', $criteria['shohinName']);

        return $stmt->executeSql();

    }

    /**
     * [M_FDB商品情報条件設定_非公開商品] からの削除処理。
     * @param array $criteria 入力フォームの情報
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deletePrivateShohin(array $criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB商品情報条件設定_非公開商品]
WHERE dbo.[M_FDB商品情報条件設定_非公開商品].[企業CD] = :kigyoCode
AND dbo.[M_FDB商品情報条件設定_非公開商品].[FC区分] = :targetTenpo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('targetTenpo', $criteria['targetTenpo']);

        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [M_FDB商品情報条件設定_非公開商品]登録処理。
     * @param array  $criteria       入力フォームの情報
     * @param string $createDateTime [M_FDB商品情報条件設定_非公開商品].[更新日時]
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertPrivateShohin(array $criteria, string $createDateTime): void
    {
        $recordList = [];
        foreach ($criteria['shohinInfoGyoshaCode'] as $key => $value) {
            $record = [
                'kigyoCode'            => $this->getAspitSession()->workComCode(),
                'targetTenpo'          => $criteria['targetTenpo'],
                'kigyoEntryFlag'       => $criteria['kigyoEntryFlag'][$key],
                'shohinInfoGyoshaCode' => $value,
                'makerCode'            => $criteria['makerCode'][$key],
                'makerPrivateCode'     => $criteria['makerPrivateCode'][$key],
                'commonShohinCode'     => $criteria['commonShohinCode'][$key],
                'userId'               => $this->getAspitSession()->logonUserId(),
                'createDateTime'       => $createDateTime,
            ];
            $recordList[] = $record;
        }

        $record250 = [];
        $record250List = [];
        foreach ($recordList as $record) {
            $record250[] = $record;
            if (count($record250) === 250) {
                $record250List[] = $record250;
                $record250 = [];
            }
        }
        if ($record250) {
            $record250List[] = $record250;
        }

        //SQL構築
        $baseSql = <<<SQL
INSERT INTO [M_FDB商品情報条件設定_非公開商品]
(
[企業CD]
,[FC区分]
,[企業登録ﾌﾗｸﾞ]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ﾕｰｻﾞID]
,[更新日時]
)
VALUES
(:kigyoCode,:targetTenpo,:kigyoEntryFlag,:shohinInfoGyoshaCode,:makerCode,:makerPrivateCode,:commonShohinCode,:userId,:createDateTime)
SQL;
        foreach ($record250List as $record250) {
            $parameterInfoList = new ParameterInfoList();
            $valuesList = [];
            foreach ($record250 as $key => $record) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $valuesList[] = "(:kigyoCode_$suffix,:targetTenpo_$suffix,:kigyoEntryFlag_$suffix,:shohinInfoGyoshaCode_$suffix,:makerCode_$suffix,:makerPrivateCode_$suffix,:commonShohinCode_$suffix,:userId_$suffix,:createDateTime_$suffix)";
                $parameterInfoList->addIntValue("kigyoCode_$suffix", $record['kigyoCode']);
                $parameterInfoList->addIntValue("targetTenpo_$suffix", $record['targetTenpo']);
                $parameterInfoList->addIntValue("kigyoEntryFlag_$suffix", $record['kigyoEntryFlag']);
                $parameterInfoList->addIntValue("shohinInfoGyoshaCode_$suffix", $record['shohinInfoGyoshaCode']);
                $parameterInfoList->addStrValue("makerCode_$suffix", $record['makerCode']);
                $parameterInfoList->addStrValue("makerPrivateCode_$suffix", $record['makerPrivateCode']);
                $parameterInfoList->addStrValue("commonShohinCode_$suffix", $record['commonShohinCode']);
                $parameterInfoList->addStrValue("userId_$suffix", $record['userId']);
                $parameterInfoList->addStrValue("createDateTime_$suffix", $record['createDateTime']);
            }
            $sql = str_replace("(:kigyoCode,:targetTenpo,:kigyoEntryFlag,:shohinInfoGyoshaCode,:makerCode,:makerPrivateCode,:commonShohinCode,:userId,:createDateTime)", implode(',', $valuesList), $baseSql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);
            //更新系SQL実行
            $stmt->executeSql();
        }
    }

    /**
     * 非公開商品の取得処理。
     **
     * @param array $criteria 入力フォームの情報
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPrivateShohinListData(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[M_FDB商品情報条件設定_非公開商品].[企業CD]
,[M_FDB商品情報条件設定_非公開商品].[FC区分]
,[M_FDB商品情報条件設定_非公開商品].[企業登録ﾌﾗｸﾞ]
,[M_FDB商品情報条件設定_非公開商品].[業者CD]
,[M_FDB商品情報条件設定_非公開商品].[メーカーコード]
,[M_FDB商品情報条件設定_非公開商品].[メーカープライベートコード]
,[M_FDB商品情報条件設定_非公開商品].[共通商品コード]
,CASE WHEN [M_FDB商品情報条件設定_非公開商品].[企業登録ﾌﾗｸﾞ] = 1
    THEN [M_FDB商品情報_商品基本他_企業].[商品名・長]
    ELSE [M_FDB商品情報_商品基本他].[商品名・長]
  END AS 商品名
  FROM [M_FDB商品情報条件設定_非公開商品] WITH(NOLOCK)
  LEFT JOIN [M_FDB商品情報_商品基本他_企業]
   ON [M_FDB商品情報_商品基本他_企業].[企業CD] = :kigyoCode_1
   AND [M_FDB商品情報_商品基本他_企業].[メーカーコード] = [M_FDB商品情報条件設定_非公開商品].[メーカーコード]
   AND [M_FDB商品情報_商品基本他_企業].[メーカープライベートコード] = [M_FDB商品情報条件設定_非公開商品].[メーカープライベートコード]
   AND [M_FDB商品情報_商品基本他_企業].[共通商品コード] = [M_FDB商品情報条件設定_非公開商品].[共通商品コード]
  LEFT JOIN [M_FDB商品情報_商品基本他]
   ON [M_FDB商品情報_商品基本他].[業者CD] = [M_FDB商品情報条件設定_非公開商品].[業者CD]
   AND [M_FDB商品情報_商品基本他].[メーカーコード] = [M_FDB商品情報条件設定_非公開商品].[メーカーコード]
   AND [M_FDB商品情報_商品基本他].[メーカープライベートコード] = [M_FDB商品情報条件設定_非公開商品].[メーカープライベートコード]
   AND [M_FDB商品情報_商品基本他].[共通商品コード] = [M_FDB商品情報条件設定_非公開商品].[共通商品コード]
  WHERE [M_FDB商品情報条件設定_非公開商品].[企業CD] = :kigyoCode_2
  AND   [M_FDB商品情報条件設定_非公開商品].[FC区分] = :targetTenpo
  ORDER BY [業者CD], [メーカーコード], [メーカープライベートコード], [共通商品コード]
SQL;
        $parameterInfoList = new ParameterInfoList();

        $parameterInfoList->addIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $parameterInfoList->addIntValue('targetTenpo', $criteria["targetTenpo"]);


        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region DLパターン
    /**
     * 表示情報の取得処理。
     **
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDLPatternSettingList(): array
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
    public function selectDLPatternSettingData(string $patternId): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
     [ﾊﾟﾀｰﾝ名]
     ,[ﾌｧｲﾙ形式]
     ,LEFT([出力時刻],2) AS 出力時刻_時
     ,RIGHT([出力時刻],2) AS 出力時刻_分
     ,[出力形式]
     ,[圧縮形式]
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
        $stmt->bindIntValue('patternId', $patternId);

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
  THEN '0' ELSE
    CASE WHEN 商品情報条件設定_ﾊﾟﾀｰﾝ公開設定.[業者CD] = 0 THEN '0' ELSE '1'
  END
END AS 業者選択ﾌﾗｸﾞ
,CASE WHEN 商品情報条件設定_ﾊﾟﾀｰﾝ公開設定.[業者CD] = 0
  THEN '1'
  ELSE '0'
END AS 業者選択非活性ﾌﾗｸﾞ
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
      THEN '1' ELSE '0'
    END
END AS 業者選択ﾌﾗｸﾞ
,'0' AS 業者選択非活性ﾌﾗｸﾞ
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
        if ($patternId !== "") {
            $stmt->bindIntValue('patternId_1', $patternId);
            $stmt->bindIntValue('patternId_2', $patternId);
        }

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] / [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ] からの削除処理。
     * @param array $criteria 削除対象のパターンID
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deletePatternSetting(array $criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ]
WHERE dbo.[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝID] = :patternId
SQL;

        if ($criteria["pageType"] === "UL") {
            $sql = str_replace("[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ]", "[M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ]", $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternId', $criteria['patternId']);
        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] /  [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細] からの削除処理。
     * @param array $criteria 削除対象のパターンID
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deletePatternSettingMeisai(array $criteria): void
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]
WHERE dbo.[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾊﾟﾀｰﾝID] = :patternId
SQL;
        if ($criteria["pageType"] === "UL") {
            $sql = str_replace("[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]", "[M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細]", $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternId', $criteria['patternId']);
        //削除処理
        $stmt->executeSql();
    }

    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定] の登録処理。
     * @param array  $criteria       登録対象のパターンID
     * @param string $createDateTime [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定].[更新日時]
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertDlPatternSettingRelease(array $criteria, string $createDateTime): void
    {
        $recordList = [];
        foreach ($criteria['gyosha'] as $value) {
            $record = [
                'patternId'      => $criteria['patternId'],
                'gyoshaCode'     => (int)$value,
                'userId'         => $this->getAspitSession()->logonUserId(),
                'createDateTime' => $createDateTime,
            ];
            $recordList[] = $record;
        }

        $record250 = [];
        $record250List = [];
        foreach ($recordList as $record) {
            $record250[] = $record;
            if (count($record250) === 250) {
                $record250List[] = $record250;
                $record250 = [];
            }
        }
        if ($record250) {
            $record250List[] = $record250;
        }

        //SQL構築
        $baseSql = <<<SQL
INSERT INTO [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定]
(
[ﾊﾟﾀｰﾝID]
,[業者CD]
,[ﾕｰｻﾞID]
,[更新日付]
)
VALUES
(:patternId,:gyoshaCode,:userId,:createDateTime)
SQL;

        foreach ($record250List as $record250) {
            $parameterInfoList = new ParameterInfoList();
            $valuesList = [];
            foreach ($record250 as $key => $record) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $valuesList[] = "(:patternId_$suffix,:gyoshaCode_$suffix,:userId_$suffix,:createDateTime_$suffix)";
                $parameterInfoList->addIntValue("patternId_$suffix", $record['patternId']);
                $parameterInfoList->addIntValue("gyoshaCode_$suffix", $record['gyoshaCode']);
                $parameterInfoList->addStrValue("userId_$suffix", $record['userId']);
                $parameterInfoList->addStrValue("createDateTime_$suffix", $record['createDateTime']);
            }
            $sql = str_replace("(:patternId,:gyoshaCode,:userId,:createDateTime)", implode(',', $valuesList), $baseSql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);
            //更新系SQL実行
            $stmt->executeSql();
        }
    }

    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ公開設定] の削除処理。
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

    /**
     * 定期パッチ件数の取得処理。
     **
     * @return int 取得件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function countRegularBatch(): int
    {

        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*)
  FROM [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
AND [出力形式] = 2
AND [企業区分] = :workUserType
SQL;
        $parameterInfoList = new ParameterInfoList();

        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $parameterInfoList->addIntValue('workUserType', UserType::HONBU);
        } else {
            $parameterInfoList->addIntValue('workUserType', $this->getAspitSession()->workUserType());
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        try {
            //数値型単一項目取得
            return $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            return 0;
        }
    }

    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] の登録処理。
     *
     * @param array  $criteria       画面からのリクエストデータ
     * @param string $createDateTime [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ].[更新日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDlPatternSetting(array $criteria, string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ]
(
[企業CD]
,[企業区分]
,[ﾊﾟﾀｰﾝ名]
,[ﾌｧｲﾙ形式]
,[出力形式]
,[圧縮形式]
,[出力時刻]
,[商品情報ﾌｧｲﾙ名]
,[ITF情報ﾌｧｲﾙ名]
,[内訳情報ﾌｧｲﾙ名]
,[画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名]
,[画像ﾌｧｲﾙ名出力ﾊﾟﾀｰﾝ]
,[項目名出力ﾌﾗｸﾞ]
,[食材情報ﾌｧｲﾙ名]
,[ｱﾚﾙｷﾞｰ情報出力ﾊﾟﾀｰﾝ区分]
,[ｱﾚﾙｷﾞｰ情報出力文言_含む]
,[ｱﾚﾙｷﾞｰ情報出力文言_含まない]
,[ｱﾚﾙｷﾞｰ情報出力文言_未入力]
,[ｱﾚﾙｷﾞｰ情報出力文言_後日登録]
,[ﾕｰｻﾞID]
,[更新日時]
)
SELECT
:kigyoCode AS 企業CD
,:workUserType AS 企業区分
,:patternName AS ﾊﾟﾀｰﾝ名
,:fileType AS ﾌｧｲﾙ形式
,:outputType AS 出力形式
,:archiveType AS 圧縮形式
,:outputTime AS 出力時刻
,:shohin AS 商品情報ﾌｧｲﾙ名
,:itf AS ITF情報ﾌｧｲﾙ名
,:breakdown AS 内訳情報ﾌｧｲﾙ名
,:attached AS 画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名
,:imageOutputPattern AS 画像ﾌｧｲﾙ名出力ﾊﾟﾀｰﾝ
,:itemName AS 項目名出力ﾌﾗｸﾞ
,:shokuzai AS 食材情報ﾌｧｲﾙ名
,:allergy AS ｱﾚﾙｷﾞｰ情報出力ﾊﾟﾀｰﾝ区分
,:allergy_include AS ｱﾚﾙｷﾞｰ情報出力文言_含む
,:allergy_notInclude AS ｱﾚﾙｷﾞｰ情報出力文言_含まない
,:allergy_notEntered AS ｱﾚﾙｷﾞｰ情報出力文言_未入力
,:allergy_later AS ｱﾚﾙｷﾞｰ情報出力文言_後日登録
,:userId AS ﾕｰｻﾞID
,:createDateTime AS 更新日時
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }
        $stmt->bindStrValue('patternName', $criteria['patternName']);
        $stmt->bindIntValue('fileType', $criteria['fileType']);
        $stmt->bindIntValue('outputType', $criteria['outputType']);
        $stmt->bindIntValue('archiveType', $criteria['archiveType']);
        $stmt->bindStrValue('outputTime', $criteria['outputTime']);
        $stmt->bindStrValue('shohin', $criteria['shohin']);
        $stmt->bindStrValue('itf', $criteria['itf']);
        $stmt->bindStrValue('breakdown', $criteria['breakdown']);
        $stmt->bindStrValue('attached', $criteria['attached']);
        $stmt->bindIntValue('imageOutputPattern', $criteria['imageOutputPattern']);
        $stmt->bindIntValue('itemName', $criteria['itemName']);
        $stmt->bindStrValue('shokuzai', $criteria['shokuzai']);
        $stmt->bindIntValue('allergy', $criteria['allergy']);
        $stmt->bindStrValue('allergy_include', $criteria['allergy_include']);
        $stmt->bindStrValue('allergy_notInclude', $criteria['allergy_notInclude']);
        $stmt->bindStrValue('allergy_notEntered', $criteria['allergy_notEntered']);
        $stmt->bindStrValue('allergy_later', $criteria['allergy_later']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);

        //登録処理
        $stmt->executeSql();
    }

    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] / [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ] の最大ﾊﾟﾀｰﾝIDを取得
     *
     * @param array $criteria 画面からのリクエストデータ
     * @return int 最大ﾊﾟﾀｰﾝID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function getMaxPatternId(array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT MAX([ﾊﾟﾀｰﾝID])
FROM [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ]
SQL;

        if ($criteria["pageType"] === "UL") {
            $sql = str_replace("[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ]", "[M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ]", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        try {
            //単一項目取得
            return (int)$stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //レコード無しはあり得ない
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] の更新処理。
     *
     * @param array  $criteria       画面からのリクエストデータ
     * @param string $createDateTime [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ].[更新日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateDlPatternSetting(array $criteria, string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ]
SET
[企業CD] = :kigyoCode
,[企業区分] = :workUserType
,[ﾊﾟﾀｰﾝ名] = :patternName
,[ﾌｧｲﾙ形式] = :fileType
,[出力形式] = :outputType
,[圧縮形式] = :archiveType
,[出力時刻] = :outputTime
,[商品情報ﾌｧｲﾙ名] = :shohin
,[ITF情報ﾌｧｲﾙ名] = :itf
,[内訳情報ﾌｧｲﾙ名] = :breakdown
,[画像添付ﾌｧｲﾙ情報ﾌｧｲﾙ名] = :attached
,[画像ﾌｧｲﾙ名出力ﾊﾟﾀｰﾝ] = :imageOutputPattern
,[項目名出力ﾌﾗｸﾞ] = :itemName
,[食材情報ﾌｧｲﾙ名] = :shokuzai
,[ｱﾚﾙｷﾞｰ情報出力ﾊﾟﾀｰﾝ区分] = :allergy_method
,[ｱﾚﾙｷﾞｰ情報出力文言_含む] = :allergy_include
,[ｱﾚﾙｷﾞｰ情報出力文言_含まない] = :allergy_notInclude
,[ｱﾚﾙｷﾞｰ情報出力文言_未入力] = :allergy_notEntered
,[ｱﾚﾙｷﾞｰ情報出力文言_後日登録] = :allergy_later
,[ﾕｰｻﾞID] = :userId
,[更新日時] = :createDateTime
WHERE [ﾊﾟﾀｰﾝID] = :patternId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }
        $stmt->bindStrValue('patternName', $criteria['patternName']);
        $stmt->bindIntValue('fileType', $criteria['fileType']);
        $stmt->bindIntValue('outputType', $criteria['outputType']);
        $stmt->bindIntValue('archiveType', $criteria['archiveType']);
        $stmt->bindStrValue('outputTime', $criteria['outputTime']);
        $stmt->bindStrValue('shohin', $criteria['shohin']);
        $stmt->bindStrValue('itf', $criteria['itf']);
        $stmt->bindStrValue('breakdown', $criteria['breakdown']);
        $stmt->bindStrValue('attached', $criteria['attached']);
        $stmt->bindIntValue('imageOutputPattern', $criteria['imageOutputPattern']);
        $stmt->bindIntValue('itemName', $criteria['itemName']);
        $stmt->bindStrValue('shokuzai', $criteria['shokuzai']);
        $stmt->bindIntValue('allergy_method', $criteria['allergy']);
        $stmt->bindStrValue('allergy_include', $criteria['allergy_include']);
        $stmt->bindStrValue('allergy_notInclude', $criteria['allergy_notInclude']);
        $stmt->bindStrValue('allergy_notEntered', $criteria['allergy_notEntered']);
        $stmt->bindStrValue('allergy_later', $criteria['allergy_later']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternId', $criteria['patternId']);

        //登録処理
        $stmt->executeSql();
    }

    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] の登録処理。
     *
     * @param array $criteria 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDlPatternSettingMeisai(array $criteria): void
    {
        //SQL構築
        $sql = <<<SQL
        INSERT INTO [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]
(
[ﾊﾟﾀｰﾝID]
,[ﾏｽﾀ識別CD]
,[項目連番]
,[表示順]
,[ﾕｰｻﾞID]
,[更新日時]
,[常時DLﾌﾗｸﾞ]
)
SELECT
:patternId AS ﾊﾟﾀｰﾝID
,[ﾏｽﾀ識別CD] AS ﾏｽﾀ識別CD
,[項目連番] AS 項目連番
,[DL表示順] AS 表示順
,:userId AS ﾕｰｻﾞID
,[作成日時] AS 更新日時
,CASE WHEN [常時表示ﾌﾗｸﾞ] = 1
  THEN 1 ELSE 0
END AS 常時DLﾌﾗｸﾞ
FROM [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]
WHERE [AspitID] = :aspitId
AND [作成日時] = :createDateTime
AND [選択ﾌﾗｸﾞ] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternId', $criteria['patternId']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);

        //登録処理
        $stmt->executeSql();
    }

    //endregion

    //region ULパターン
    /**
     * 表示情報の取得処理。
     **
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectULPatternSettingList(): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
[ﾊﾟﾀｰﾝID] AS パターンID
,[企業区分] AS 企業区分
,[企業CD] AS 企業CD
,[ﾊﾟﾀｰﾝ名] AS パターン名
,[ﾕｰｻﾞID] AS ユーザID
  FROM [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ] WITH(NOLOCK)
WHERE
    ([企業区分] = :workUserType AND [企業CD] = :kigyoCode)
    OR
    ([企業区分] = 0 AND [企業CD] = 0)
  ORDER BY
      [企業区分] DESC, [ﾊﾟﾀｰﾝID]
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
     * 表示情報の取得処理。(パターン内容設定画面)
     **
     * @param string $patternId 取得対象のパターンID
     * @return array 表示情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectULPatternSettingData(string $patternId): array
    {

        //SQL構築
        $sql = <<<SQL
SELECT
     [ﾊﾟﾀｰﾝ名]
  FROM [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ] WITH(NOLOCK)
WHERE [ﾊﾟﾀｰﾝID] = :patternId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternId', $patternId);

        //単一項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseException($e->getMessage(), $e->getCode());
        }
    }

    /**
     * [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ] の登録処理。
     *
     * @param array  $criteria       画面からのリクエストデータ
     * @param string $createDateTime [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ].[更新日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUlPatternSetting(array $criteria, string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ]
(
[企業CD]
,[企業区分]
,[ﾊﾟﾀｰﾝ名]
,[ﾕｰｻﾞID]
,[更新日時]
)
SELECT
:kigyoCode AS 企業CD
,:workUserType AS 企業区分
,:patternName AS ﾊﾟﾀｰﾝ名
,:userId AS ﾕｰｻﾞID
,:createDateTime AS 更新日時
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }
        $stmt->bindStrValue('patternName', $criteria['patternName']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);

        //登録処理
        $stmt->executeSql();
    }

    /**
     * [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ] の更新処理。
     *
     * @param array  $criteria       画面からのリクエストデータ
     * @param string $createDateTime [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ].[更新日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUlPatternSetting(array $criteria, string $createDateTime): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ]
SET
[企業CD] = :kigyoCode
,[企業区分] = :workUserType
,[ﾊﾟﾀｰﾝ名] = :patternName
,[ﾕｰｻﾞID] = :userId
,[更新日時] = :createDateTime
WHERE [ﾊﾟﾀｰﾝID] = :patternId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('workUserType', UserType::HONBU);
        } else {
            $stmt->bindIntValue('workUserType', $this->getAspitSession()->workUserType());
        }
        $stmt->bindStrValue('patternName', $criteria['patternName']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternId', $criteria['patternId']);

        //登録処理
        $stmt->executeSql();
    }

    /**
     * [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細] の登録処理。
     *
     * @param array $criteria 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUlPatternSettingMeisai(array $criteria): void
    {
        //SQL構築
        $sql = <<<SQL
        INSERT INTO [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細]
(
[ﾊﾟﾀｰﾝID]
,[ﾏｽﾀ識別CD]
,[項目連番]
,[表示順]
,[ﾕｰｻﾞID]
,[更新日時]
,[常時ULﾌﾗｸﾞ]
)
SELECT
:patternId AS ﾊﾟﾀｰﾝID
,[ﾏｽﾀ識別CD] AS ﾏｽﾀ識別CD
,[項目連番] AS 項目連番
,[UL表示順] AS 表示順
,:userId AS ﾕｰｻﾞID
,[作成日時] AS 更新日時
,CASE WHEN [常時表示ﾌﾗｸﾞ] = 1
  THEN 1 ELSE 0
END AS 常時ULﾌﾗｸﾞ
FROM [WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細]
WHERE [AspitID] = :aspitId
AND [作成日時] = :createDateTime
AND [選択ﾌﾗｸﾞ] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternId', $criteria['patternId']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);

        //登録処理
        $stmt->executeSql();
    }
    //endregion

    //region パターン関連 ワークテーブルの操作関連
    /**
     * [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ] / [M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ]存在チェック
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

        if ($criteria["pageType"] === "UL") {
            $sql = str_replace("[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ]", "[M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ]", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternId', $criteria['patternId']);

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] / [WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細]ワークテーブル登録処理。
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[作成日時] / [WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableList_patternMeisai(string $createDateTime, array $criteria): void
    {
        //事前削除
        $this->deleteWorkTable_patternMeisai($createDateTime, $criteria);
        //ワーク登録
        if ($criteria["patternId"] === "") {
            $this->insertWorkTable_patternMeisaiNew($createDateTime, $criteria);
        } else {
            $this->insertWorkTable_patternMeisaiCopy($createDateTime, $criteria);
        }
    }

    /**
     * ワークテーブル登録処理。（編集、複製）
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[作成日時] / [WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細].[作成日時]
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
)
SELECT
    :aspitId
    ,:createDateTime
    ,WORK.[ﾏｽﾀ識別CD]
    ,WORK.[項目連番]
    ,WORK.[表示順]
    ,WORK.[項目名]
    ,WORK.[DL表示順]
    ,WORK.[表示ﾌﾗｸﾞ]
    ,WORK.[常時表示ﾌﾗｸﾞ]
    ,WORK.[選択ﾌﾗｸﾞ]
    ,WORK.[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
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
  END AS [DL表示順]
  ,0 AS 表示ﾌﾗｸﾞ
  ,CASE
    WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')
    THEN 1 ELSE 0
   END AS 常時表示ﾌﾗｸﾞ
  ,CASE
    WHEN ISNULL([M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目連番],0) = 0
    THEN 0 ELSE 1
   END AS 選択ﾌﾗｸﾞ
  ,CASE
    WHEN ISNULL([M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ], '') = ''
    THEN 0 ELSE 1
  END AS 注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
  FROM [M_FDBﾏｽﾀ項目名管理]
  LEFT JOIN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] WITH(NOLOCK)
    ON [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾏｽﾀ識別CD]
    AND [M_FDBﾏｽﾀ項目名管理].[項目連番] = [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目連番]
    AND [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾊﾟﾀｰﾝID] = :patternId_1
) AS WORK
SQL;

        $part = <<<PART
UNION ALL
  SELECT
    [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾊﾟﾀｰﾝID] AS ﾊﾟﾀｰﾝID
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[ﾏｽﾀ識別CD] AS ﾏｽﾀ識別CD
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] AS 項目連番
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[表示順] AS 表示順
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目名] AS 項目名
    ,0 AS 食材表示順
    ,0 AS 食材表示ﾌﾗｸﾞ
    ,0 AS 食材常時表示ﾌﾗｸﾞ
    ,CASE
     WHEN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目連番] IS NULL
     THEN 0 ELSE 1
    END AS 選択ﾌﾗｸﾞ
    ,CASE
     WHEN ISNULL([M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ], '') = ''
     THEN 0 ELSE 1
    END AS 注釈_ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
    FROM [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ]
    LEFT JOIN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] WITH(NOLOCK)
      ON [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[ﾏｽﾀ識別CD] = [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾏｽﾀ識別CD]
      AND [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目連番]
      AND [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾊﾟﾀｰﾝID] = :patternId_2
PART;

        $parameterInfoList = new ParameterInfoList();

        if ($criteria["pageType"] === "DL") {
            $sql = str_replace(":patternId_1", ":patternId_1 " . $part, $sql);
            $parameterInfoList->addIntValue('patternId_2', $criteria['patternId']);
        }

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')",
                "IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '業者食材CD', '業者食材名称')", $sql);
            //（食材）表示ﾌﾗｸﾞ、常時表示ﾌﾗｸﾞ
            $sql = str_replace(",0 AS 食材表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (7,8) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            $sql = str_replace(",0 AS 食材常時表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (7,8) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            //（食材）DL/UL表示順
            $sql = str_replace(",0 AS 食材表示順",
                ",CASE WHEN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] IS NULL THEN CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 7 THEN 1 ELSE CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 8 THEN 2 ELSE 0 END END ELSE [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] END AS [DL表示順]", $sql);
        } elseif ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')",
                "IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '企業食材CD', '企業食材名称')", $sql);
            //（食材）表示ﾌﾗｸﾞ、常時表示ﾌﾗｸﾞ
            $sql = str_replace(",0 AS 食材表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (1,2) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            $sql = str_replace(",0 AS 食材常時表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (1,2) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            //（食材）DL/UL表示順
            $sql = str_replace(",0 AS 食材表示順",
                ",CASE WHEN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] IS NULL THEN CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 1 THEN 1 ELSE CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 2 THEN 2 ELSE 0 END END ELSE [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] END AS [DL表示順]", $sql);
        } else {
            $sql = str_replace(",0 AS 食材表示順", ",CASE WHEN [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] IS NULL THEN 0 ELSE [M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] END AS [DL表示順]", $sql);
            $sql = str_replace(",0 AS 食材表示ﾌﾗｸﾞ", ",0 AS 表示ﾌﾗｸﾞ", $sql);
            $sql = str_replace(",0 AS 食材常時表示ﾌﾗｸﾞ", ",0 AS 常時表示ﾌﾗｸﾞ", $sql);
        }

        if ($criteria["pageType"] === "UL") {
            $sql = str_replace("[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]", "[WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細]", $sql);
            $sql = str_replace("[M_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]", "[M_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細]", $sql);
            $sql = str_replace("[DL表示順]", "[UL表示順]", $sql);
        }

        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addIntValue('patternId_1', $criteria['patternId']);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //登録処理実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブル登録処理。(新規登録)
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[作成日時] / [WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable_patternMeisaiNew(string $createDateTime, array $criteria): void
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
)
SELECT
    :aspitId
    ,:createDateTime
    ,WORK.[ﾏｽﾀ識別CD]
    ,WORK.[項目連番]
    ,WORK.[表示順]
    ,WORK.[項目名]
    ,WORK.[DL表示順]
    ,0
    ,WORK.[常時表示ﾌﾗｸﾞ]
    ,WORK.[選択ﾌﾗｸﾞ]
    ,WORK.[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
FROM
(SELECT
  [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] AS ﾏｽﾀ識別CD
  ,[M_FDBﾏｽﾀ項目名管理].[項目連番] AS 項目連番
  ,[M_FDBﾏｽﾀ項目名管理].[表示順] AS 表示順
  ,[M_FDBﾏｽﾀ項目名管理].[項目名] AS 項目名
  ,0 AS [DL表示順]
  ,CASE WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')
   THEN 1 ELSE 0
  END AS 常時表示ﾌﾗｸﾞ
  ,CASE
   WHEN (([M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカーコード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0) OR
       ([M_FDBﾏｽﾀ項目名管理].[項目名] = 'メーカープライベートコード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0) OR
       ([M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0))
   THEN 1 ELSE 0
  END AS 選択ﾌﾗｸﾞ
  ,CASE
   WHEN ISNULL([M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ], '') = ''
   THEN 1 ELSE 0
  END AS 注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
  FROM [M_FDBﾏｽﾀ項目名管理]
) AS WORK
SQL;

        $part = <<<PART
UNION ALL
  SELECT
    [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[ﾏｽﾀ識別CD] AS ﾏｽﾀ識別CD
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] AS 項目連番
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[表示順] AS 表示順
    ,[M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目名] AS 項目名
    ,0 AS 食材表示順
    ,0 AS 食材常時表示ﾌﾗｸﾞ
    ,0 AS 食材選択ﾌﾗｸﾞ
    ,CASE WHEN ISNULL([M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ], '') = ''
     THEN 0 ELSE 1
    END AS 注釈_ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ
    FROM [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ]
PART;

        $parameterInfoList = new ParameterInfoList();

        if ($criteria["pageType"] === "DL") {
            $sql = str_replace("FROM [M_FDBﾏｽﾀ項目名管理]", "FROM [M_FDBﾏｽﾀ項目名管理] " . $part, $sql);
        }

        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //DL表示順
            $replace =
                ",CASE WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '業者食材CD', '業者食材名称')"
                . " AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0 THEN ROW_NUMBER() OVER (ORDER BY [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD],[M_FDBﾏｽﾀ項目名管理].[表示順]) + 1 ELSE"
                . " 0 END AS [DL表示順]";
            $sql = str_replace(',0 AS [DL表示順]', $replace, $sql);
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')",
                "IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '業者食材CD', '業者食材名称')", $sql);
            //選択ﾌﾗｸﾞ
            $sql = str_replace("([M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0)",
                "([M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0) OR ([M_FDBﾏｽﾀ項目名管理].[項目名] = '業者食材CD' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0) OR ([M_FDBﾏｽﾀ項目名管理].[項目名] = '業者食材名称' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0)", $sql);
            //（食材）表示ﾌﾗｸﾞ、常時表示ﾌﾗｸﾞ
            $sql = str_replace(",0 AS 食材表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (7,8) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            $sql = str_replace(",0 AS 食材常時表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (7,8) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            //（食材）DL表示順
            $sql = str_replace(",0 AS 食材表示順",
                ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 7 THEN 1 ELSE (CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 8 THEN 2 ELSE 0 END) END AS [DL表示順]", $sql);
        } elseif ($this->getAspitSession()->workUserType() === UserType::HONBU) {
            //DL表示順
            $replace =
                ",CASE WHEN [M_FDBﾏｽﾀ項目名管理].[項目名] IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '企業食材CD', '企業食材名称')"
                . " AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0 THEN ROW_NUMBER() OVER (ORDER BY [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD],[M_FDBﾏｽﾀ項目名管理].[表示順]) + 1 ELSE"
                . " 0 END AS [DL表示順]";

            $sql = str_replace(',0 AS [DL表示順]', $replace, $sql);
            //常時表示ﾌﾗｸﾞ
            $sql = str_replace("IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード')",
                "IN ('メーカーコード', 'メーカープライベートコード', '共通商品コード', '企業食材CD', '企業食材名称')", $sql);
            //選択ﾌﾗｸﾞ
            $sql = str_replace("([M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0)",
                "([M_FDBﾏｽﾀ項目名管理].[項目名] = '共通商品コード' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0) OR ([M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材CD' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0) OR ([M_FDBﾏｽﾀ項目名管理].[項目名] = '企業食材名称' AND [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = 0)", $sql);
            //（食材）表示ﾌﾗｸﾞ、常時表示ﾌﾗｸﾞ
            $sql = str_replace(",0 AS 食材表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (1,2) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            $sql = str_replace(",0 AS 食材常時表示ﾌﾗｸﾞ", ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] IN (1,2) THEN 1 ELSE 0 END AS 表示ﾌﾗｸﾞ", $sql);
            //（食材）DL表示順
            $sql = str_replace(",0 AS 食材表示順",
                ",CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 1 THEN 1 ELSE (CASE WHEN [M_FDBﾏｽﾀ項目名管理_食材ﾏｽﾀ].[項目連番] = 2 THEN 2 ELSE 0 END) END AS [DL表示順]", $sql);
        } else {
            $sql = str_replace(",0 AS 食材表示順", ",0 AS [DL表示順]", $sql);
            $sql = str_replace(",0 AS 食材表示ﾌﾗｸﾞ", ",0 AS 表示ﾌﾗｸﾞ", $sql);
            $sql = str_replace(",0 AS 食材常時表示ﾌﾗｸﾞ", ",0 AS 常時表示ﾌﾗｸﾞ", $sql);
        }

        if ($criteria["pageType"] === "UL") {
            $sql = str_replace("[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]", "[WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細]", $sql);
            $sql = str_replace("[DL表示順]", "[UL表示順]", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $stmt->bindParameterInfoList($parameterInfoList);

        //登録処理実行
        $stmt->executeSql();

    }

    /**
     * [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] / [WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細] レコード取得処理
     *
     * @param string $createDateTime [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[作成日時] / [WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @param int    $existWorkFlag  ワークデータ使用フラグ
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai_patternMeisai(string $createDateTime, array $criteria, int $existWorkFlag): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾏｽﾀ識別CD]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目連番]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] + 1 AS 表示順
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目名]
,CASE WHEN [M_FDBﾏｽﾀ項目名管理].[表示用項目名] IS NULL
  THEN [M_FDBﾏｽﾀ項目名管理].[項目名]
  ELSE [M_FDBﾏｽﾀ項目名管理].[表示用項目名]
END AS 表示用項目名
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[DL表示順] AS 表示順_設定
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示ﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[常時表示ﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[選択ﾌﾗｸﾞ]
,[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[注釈ﾎﾟｯﾌﾟｱｯﾌﾟﾌﾗｸﾞ]
,[M_FDBﾏｽﾀ項目名管理].[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ]
,[M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
,[M_FDBﾏｽﾀ項目名管理].[家庭用商品_基本]
,[M_FDBﾏｽﾀ項目名管理].[家庭用商品_品質]
,[M_FDBﾏｽﾀ項目名管理].[業務用商品_基本]
,[M_FDBﾏｽﾀ項目名管理].[業務用商品_品質]
,[M_FDBﾏｽﾀ項目名管理].[酒類_基本]
,[M_FDBﾏｽﾀ項目名管理].[PITS標準項目]
,[M_FDBﾏｽﾀ項目名管理].[必須区分]
  FROM [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細] WITH(NOLOCK)
  LEFT JOIN [M_FDBﾏｽﾀ項目名管理]
  ON [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
  AND [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
 ORDER BY [表示順]
SQL;

        if ($existWorkFlag === 1) {
            $sql = str_replace(",[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順] + 1 AS 表示順", ",[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[表示順]", $sql);
        }
        if ($criteria["pageType"] === "UL") {
            $sql = str_replace("[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]", "[WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細]", $sql);
            $sql = str_replace("[DL表示順]", "[UL表示順]", $sql);
        }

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
     * @param string $createDateTime [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[作成日時] / [WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable_patternMeisai(string $createDateTime, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;

        if ($criteria["pageType"] === "UL") {
            $sql = str_replace("[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]", "[WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細]", $sql);
        }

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
     * @param string $createDateTime [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細].[作成日時] / [WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkTable_patternMeisai(string $createDateTime, array $criteria): void
    {
        //SQL構築(ワークの選択ﾌﾗｸﾞを全て0にする)
        $sql = <<<SQL
UPDATE [WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]
SET
[選択ﾌﾗｸﾞ] = 0
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitId
SQL;

        if ($criteria["pageType"] === "UL") {
            $sql = str_replace("[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]", "[WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細]", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);

        //登録処理
        $stmt->executeSql();

        //SQL構築(選択された対象の選択ﾌﾗｸﾞ=1にする)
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

        if ($criteria["pageType"] === "UL") {
            $sql = str_replace("[WM_FDB商品情報条件設定_ﾊﾟﾀｰﾝ明細]", "[WM_FDB商品情報条件設定_ULﾊﾟﾀｰﾝ明細]", $sql);
            $sql = str_replace("[DL表示順]", "[UL表示順]", $sql);
        }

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

}
