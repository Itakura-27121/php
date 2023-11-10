<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「メニュー別商品情報」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.9.25  V2A9-98 食の安心情報サービス リニューアル 新規作成 by 村山
 */
class Fmr060Dao extends BaseAspitFoodDao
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
     * 店舗リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    //region 食の安心機能使用区分の取得処理

    /**
     * 食の安心機能使用区分の取得処理。
     *
     * @return string 食の安心機能使用区分 1: 使用する 0: 使用しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFDBKubun(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [M_企業修正].[食の安心情報ｻｰﾋﾞｽ使用区分]
FROM [M_企業修正] WITH(NOLOCK)
WHERE [M_企業修正].[企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    /**
     * 各マスタの存在チェック。
     *
     * @param string $tableName マスタテーブル名称
     * @return bool true:存在する false:存在しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMasterData(string $tableName): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ] WITH (NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;

        $sql = str_replace('M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ', $tableName, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            return $stmt->selectExistData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 店舗ユーザログイン時の業態名称の取得処理

    /**
     * 店舗ユーザログイン時の業態CD,業態名称の取得処理。
     *
     * @return array [業態CD, 業態名]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkGyotaiName(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_店舗].[業態CD]
    , [業態名称]
FROM
    [M_店舗] WITH (NOLOCK)
    INNER JOIN [M_業態] WITH (NOLOCK)
        ON [M_業態].[企業CD] = [M_店舗].[企業CD]
        AND [M_業態].[業態CD] = [M_店舗].[業態CD]
WHERE
    [M_店舗].[企業CD] = :kigyoCode
    AND [M_店舗].[店舗CD] = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());

        if ($stmt->selectExistData()) {
            try {
                //単一項目取得
                return $stmt->selectFirstRow();
            } catch (AspitNoRecordException $e) {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            return [];
        }
    }
    //endregion

    //region メニューグループの取得処理

    /**
     * メニューグループの取得処理。
     *
     * @return array メニューグループのリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMenuGroup(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [ﾒﾆｭｰｸﾞﾙｰﾌﾟCD]
    , [ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称]
FROM
    [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ] WITH (NOLOCK)
WHERE
    [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            return $stmt->selectKeyValueData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region メニュー分類の取得処理

    /**
     * メニュー分類の取得処理。
     *
     * @return array メニュー分類のリスト
     * @param int $menuKubun [ﾒﾆｭｰ分類区分]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMenuCategory(int $menuKubun): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [ﾒﾆｭｰ分類CD]
    , [ﾒﾆｭｰ分類名称]
FROM
    [M_ﾒﾆｭｰ分類] WITH (NOLOCK)
WHERE
    [企業CD] = :kigyoCode
    AND [ﾒﾆｭｰ分類区分] = :categoryKubun
ORDER BY
    [ﾒﾆｭｰ分類CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('categoryKubun', $menuKubun);

        try {
            return $stmt->selectKeyValueData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 原産国コードリストの取得

    /**
     * 原産国リストの取得処理。
     *
     * @return array 原産国リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCountryList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
    , [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ名称]
FROM
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ] WITH (NOLOCK)
    INNER JOIN [M_FDBﾏｽﾀ項目名管理] WITH (NOLOCK)
        ON [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ﾏｽﾀ識別CD]
        AND [M_FDBﾏｽﾀ項目名管理].[項目連番] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[項目連番]
    LEFT JOIN [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ優先順位] WITH (NOLOCK)
        ON [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ優先順位].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ﾏｽﾀ識別CD]
        AND [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ優先順位].[項目連番] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[項目連番]
        AND [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ優先順位].[ｺｰﾄﾞ値] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
WHERE
    [M_FDBﾏｽﾀ項目名管理].[項目名] = '原産国コード'
ORDER BY
    ISNULL([M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ優先順位].[優先順位], 9999)
    , [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ名称]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        try {
            return $stmt->selectKeyValueData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 主原料の遺伝子組換区分の取得

    /**
     * 主原料の遺伝子組換区分の取得処理。
     *
     * @return array 遺伝子組換区分リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectGeneticRecombinationList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
    , [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ名称]
FROM
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ] WITH (NOLOCK)
    INNER JOIN [M_FDBﾏｽﾀ項目名管理] WITH (NOLOCK)
        ON [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ﾏｽﾀ識別CD]
        AND [M_FDBﾏｽﾀ項目名管理].[項目連番] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[項目連番]
WHERE
    [M_FDBﾏｽﾀ項目名管理].[項目名] = '主原料の遺伝子組み換え区分'
ORDER BY
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        try {
            return $stmt->selectKeyValueData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region アレルギー物質区分の取得

    /**
     * アレルギー物質区分の取得。
     *
     * @return array アレルギー物質区分リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectAllergenKubunList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
    , [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ名称]
FROM
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ] WITH (NOLOCK)
    INNER JOIN [M_FDBﾏｽﾀ項目名管理] WITH (NOLOCK)
        ON [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ﾏｽﾀ識別CD]
        AND [M_FDBﾏｽﾀ項目名管理].[項目連番] = [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[項目連番]
WHERE
    [M_FDBﾏｽﾀ項目名管理].[項目名] LIKE 'アレルギー物質：%'
GROUP BY
    [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
    , [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ名称]
ORDER BY
    CASE [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
        WHEN '0' THEN 98
        WHEN '*' THEN 99
        ELSE [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ].[ｺｰﾄﾞ値]
        END
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        try {
            return $stmt->selectKeyValueData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region アレルギー物質一覧の取得

    /**
     * アレルギー物質一覧の取得処理。
     *
     * @return array アレルギー物質リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectAllergenList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [ｱﾚﾙｹﾞﾝID]
    , [ｱﾚﾙｹﾞﾝ名称]
FROM
    [M_FDBｱﾚﾙｹﾞﾝ] WITH (NOLOCK)
ORDER BY
    [表示順]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        try {
            return $stmt->selectKeyValueData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region 出力パターン情報の取得

    /**
     * 出力パターン情報の取得処理。
     *
     * @return array 出力パターン情報のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOutputPattern(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [ﾃﾝﾌﾟﾚｰﾄID]
    , [ﾃﾝﾌﾟﾚｰﾄ名称]
FROM
    [M_FDBﾌｧｲﾙﾃﾝﾌﾟﾚｰﾄ] WITH (NOLOCK)
WHERE
    [企業CD] = :kigyoCode
    AND [ﾌｧｲﾙ区分] = 1
ORDER BY
    [ﾃﾝﾌﾟﾚｰﾄID]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($stmt->selectExistData()) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        } else {
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', 0);
        }
        try {
            return $stmt->selectKeyValueData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    /**
     * 非公開項目の取得処理。
     *
     * @return array 非公開項目リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectPrivateList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
    [項目名]
FROM
    [M_FDBﾏｽﾀ項目名管理] WITH (NOLOCK)
    LEFT JOIN [M_FDB商品情報条件設定_非公開項目] WITH (NOLOCK)
        ON [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = [M_FDB商品情報条件設定_非公開項目].[ﾏｽﾀ識別CD]
        AND [M_FDBﾏｽﾀ項目名管理].[項目連番] = [M_FDB商品情報条件設定_非公開項目].[項目連番]
WHERE
    [M_FDB商品情報条件設定_非公開項目].[企業CD] = :kigyoCode_1
    AND (
        [FC区分] = (
            SELECT
                [真FC区分]
            FROM
                [M_店舗] WITH (NOLOCK)
            WHERE
                [企業CD] = :kigyoCode_2
                AND [店舗CD] = :tenpoCode
        )
        OR [FC区分] = 9
    )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        try {
            return $stmt->selectArrayData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime [作成日時]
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
        return $rowCount + $this->insertWorkByCriteria_2($createDateTime, $criteria);
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        $tableNameList = [
            'WM_FDBﾒﾆｭｰ別商品情報検索条件',
            'WM_FDBﾒﾆｭｰ別商品情報対象ﾒﾆｭｰ',
            'WM_FDBﾒﾆｭｰ別商品情報対象ﾒﾆｭｰCSV',
        ];
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_FDBﾒﾆｭｰ別商品情報検索条件]
WHERE [作成日時] = :createDateTime
AND [AspitID] = :aspitId
SQL;

        foreach ($tableNameList as $tableName) {
            $sql = str_replace('WM_FDBﾒﾆｭｰ別商品情報検索条件', $tableName, $sql);
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //SQL実行
            $stmt->executeSql();
        }
}

    /**
     * 検索条件指定によるワークテーブル登録処理。[WM_FDBﾒﾆｭｰ別商品情報検索条件]
     *
     * @param string $createDateTime [作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        $count = 0;

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDBﾒﾆｭｰ別商品情報検索条件]
([作成日時]
,[AspitID]
,[検索条件区分]
,[入力値]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,:kensakuKubun
,:content
SQL;

        $conditionName = [
            1   => 'shohinName', // 商品名称
            2   => 'makerName', // メーカー名
            3   => 'jicfsCode', // JICFSカテゴリ
            4   => 'allergenSelect', // 「アレルゲン情報」のセレクトボックス
            5   => 'allergenName', // 「アレルゲン情報」各チェックボックスのアレルゲン名
            6   => 'gensankokuSelect', // 「原産国」のセレクトボックス
            7   => 'gensankokuInput', // 「原産国」のテキストボックス
            8   => 'gensankokuNotIncluded', // 「原産国」の「含まない」チェックボックス
            9   => 'genzairyo', // 「原材料」のテキストボックス
            10  => 'genzairyoCondition', // 「原材料」のラジオボタン
            11  => 'genzairyoGensanchi', // 「原材料原産地」のテキストボックス
            12  => 'genzairyoGensanchiCondition', // 「原材料原産地」のラジオボタン
            13  => 'geneticRecombination', // 「主原料の遺伝子組換」セレクトボックス
            14  => 'recipeDeployment', // 「レシピ展開」ラジオボタン
            15  => 'allergenIncluded', // 「アレルゲンコンタミ注意喚起を含む」チェックボックス
            16  => '', // 非公開項目 画面情報ではなくDBから取得（店舗ログオン時のみ登録）
            17  => 'shohinNameCondition' // 「商品名称」のラジオボタン
        ];

        foreach ($conditionName as $kensakuKubun => $name) {
            switch ($kensakuKubun) {
                case 1:     // 商品名称
                case 7:     // 「原産国」のテキストボックス
                case 9:     // 「原材料」のテキストボックス
                case 11:    // 「原材料原産地」のテキストボックス
                    //改行・全角空白を半角空白に変換後、半角空白で分割
                    $nameList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria[$name])))), function ($var) {
                        return $this->notEmpty($var);
                    });
                    foreach ($nameList as $data) {
                        // 「入力値」が重複する場合は登録を行わない
                        if ($this->selectCheckDuplicateData($createDateTime, $kensakuKubun, $data)) {
                            $stmt = $this->prepare($sql);
                            $stmt->bindStrValue('createDateTime', $createDateTime);
                            $stmt->bindStrValue('aspitId', $this->getAspitID());
                            $stmt->bindIntValue('kensakuKubun', $kensakuKubun);
                            $stmt->bindStrValue('content', $data);
                            $count += $stmt->executeSql();
                        }
                    }
                    break;
                case 2:     // メーカー名
                case 3:     // JICFSカテゴリ
                case 5:     // 「アレルゲン情報」各チェックボックスのアレルゲン名
                    foreach ($criteria[$name] as $data) {
                        // 「入力値」が重複する場合は登録を行わない(※メーカー名のみ)
                        if ($kensakuKubun !== 2 || $this->selectCheckDuplicateData($createDateTime, $kensakuKubun, $data)) {
                            $stmt = $this->prepare($sql);
                            $stmt->bindStrValue('createDateTime', $createDateTime);
                            $stmt->bindStrValue('aspitId', $this->getAspitID());
                            $stmt->bindIntValue('kensakuKubun', $kensakuKubun);
                            $stmt->bindStrValue('content', $data);
                            $count += $stmt->executeSql();
                        }
                    }
                    break;
                case 4:     // 「アレルゲン情報」のセレクトボックス
                case 6:     // 「原産国」のセレクトボックス
                case 8:     // 「原産国」の「含まない」チェックボックス
                case 10:    // 「原材料」のラジオボタン
                case 12:    // 「原材料原産地」のラジオボタン
                case 13:    // 「主原料の遺伝子組換」セレクトボックス
                case 14:    // 「レシピ展開」ラジオボタン
                case 15:    // 「アレルゲンコンタミ注意喚起を含む」チェックボックス
                case 17:    // 「商品名称」ラジオボタン
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('kensakuKubun', $kensakuKubun);
                    $stmt->bindStrValue('content', $criteria[$name]);
                    $count += $stmt->executeSql();
                    break;
                case 16:    //非公開項目
                    if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                        $privateList = $this->selectPrivateList();
                        foreach ($privateList as $data) {
                            $stmt = $this->prepare($sql);
                            $stmt->bindStrValue('createDateTime', $createDateTime);
                            $stmt->bindStrValue('aspitId', $this->getAspitID());
                            $stmt->bindIntValue('kensakuKubun', $kensakuKubun);
                            $stmt->bindStrValue('content', $data);
                            $count += $stmt->executeSql();
                        }
                    }
                    break;
            }
        }
        return $count;
    }

    /**
     * [WM_FDBﾒﾆｭｰ別商品情報検索条件]登録前のキー重複チェック。
     *
     * @param string $createDateTime [WM_FDBﾒﾆｭｰ別商品情報検索条件].[作成日時]
     * @param int $kensakuKubun [WM_FDBﾒﾆｭｰ別商品情報検索条件].[検索条件区分]
     * @param string $content [WM_FDBﾒﾆｭｰ別商品情報検索条件].[入力値]
     * @return bool true:キー重複無し false:重複あり
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCheckDuplicateData(string $createDateTime, int $kensakuKubun, string $content): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 TMP.[作成日時]
,TMP.[AspitID]
,TMP.[検索条件区分]
,TMP.[入力値]
 FROM (SELECT :createDateTime AS [作成日時],:aspitId AS [AspitID],:kensakuKubun AS [検索条件区分],:content AS [入力値]) AS TMP
 WHERE NOT EXISTS
(SELECT * FROM [WM_FDBﾒﾆｭｰ別商品情報検索条件] WITH(NOLOCK)
 WHERE [作成日時] = TMP.[作成日時]
 AND [AspitID] = TMP.[AspitID]
 AND [検索条件区分] = TMP.[検索条件区分]
 AND [入力値] = TMP.[入力値]
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kensakuKubun', $kensakuKubun);
        $stmt->bindStrValue('content', $content);

        return $stmt->selectExistData();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。[WM_FDBﾒﾆｭｰ別商品情報対象ﾒﾆｭｰ]or[WM_FDBﾒﾆｭｰ別商品情報対象ﾒﾆｭｰCSV]
     *
     * @param string $createDateTime [作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria_2(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WM_FDBﾒﾆｭｰ別商品情報対象ﾒﾆｭｰCSV]
(
  [作成日時]
, [AspitID]
, [企業CD]
, [業態CD]
, [店舗CD]
, [ﾒﾆｭｰｸﾞﾙｰﾌﾟCD]
, [ﾒﾆｭｰ部門CD]
, [ﾒﾆｭｰCD]
, [業店区分]
, [新旧区分]
)
SELECT DISTINCT
  :createDateTime AS [作成日時]
, :aspitId AS [AspitID]
, [WK_ﾒﾆｭｰ].[企業CD]
, [WK_ﾒﾆｭｰ].[業態CD]
, [WK_ﾒﾆｭｰ].[店舗CD]
, ISNULL([WK_ﾒﾆｭｰ].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD], 0)
, ISNULL([WK_ﾒﾆｭｰ].[ﾒﾆｭｰ部門CD], 0)
, [WK_ﾒﾆｭｰ].[ﾒﾆｭｰCD]
, [WK_ﾒﾆｭｰ].[業店区分]
, [WK_ﾒﾆｭｰ].[新旧区分]
FROM
    [VM_店舗使用ﾒﾆｭｰ] AS [WK_ﾒﾆｭｰ]
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        // 表示単位「業態」の場合のサブクエリを作成
        $subQuery = <<<PARTS
SELECT
    [WK_業態ﾒﾆｭｰ].[企業CD]
    , [WK_業態ﾒﾆｭｰ].[業態CD]
    , [M_業態].[業態名称]
    , [WK_業態ﾒﾆｭｰ].[地区CD]
    , [WK_業態ﾒﾆｭｰ].[店舗CD]
    , [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD]
    , M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ.[ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称]
    , [WK_業態ﾒﾆｭｰ].[ﾒﾆｭｰ部門CD]
    , [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門名称]
    , [ﾒﾆｭｰCD]
    , [ﾒﾆｭｰ名称]
    , [売価]
    , [原価]
    , [ﾒﾆｭｰ開始日]
    , [ﾒﾆｭｰ終了日]
    , [新旧区分]
    , 0 AS [業店区分]
FROM
    (
        SELECT
            [M_ﾒﾆｭｰ].[企業CD]
            , [M_ﾒﾆｭｰ].[業態CD]
            , [M_地区].[地区CD]
            , 0 AS [店舗CD]
            , [M_ﾒﾆｭｰ].[ﾒﾆｭｰ部門CD]
            , [M_ﾒﾆｭｰ].[ﾒﾆｭｰCD]
            , [M_ﾒﾆｭｰ].[ﾒﾆｭｰ名称]
            , [M_ﾒﾆｭｰ].[売価]
            , [M_ﾒﾆｭｰ].[原価]
            , [M_ﾒﾆｭｰ].[予約日] AS [ﾒﾆｭｰ開始日]
            , CASE
                WHEN [M_ﾒﾆｭｰ].[新予約日] <> '9999/99/99'
                    THEN CONVERT(VARCHAR, DATEADD(d, - 1, [M_ﾒﾆｭｰ].[新予約日]), 111)
                ELSE [M_ﾒﾆｭｰ].[終了日]
                END AS [ﾒﾆｭｰ終了日]
            , 1 AS [新旧区分]
        FROM
            [M_ﾒﾆｭｰ] WITH (NOLOCK)
            INNER JOIN [M_地区] WITH (NOLOCK)
                ON [M_ﾒﾆｭｰ].[企業CD] = [M_地区].[企業CD]
        UNION
        SELECT
            [M_ﾒﾆｭｰ].[企業CD]
            , [M_ﾒﾆｭｰ].[業態CD]
            , [M_地区].[地区CD]
            , 0 AS [店舗CD]
            , [M_ﾒﾆｭｰ].[新ﾒﾆｭｰ部門CD]
            , [M_ﾒﾆｭｰ].[ﾒﾆｭｰCD]
            , [M_ﾒﾆｭｰ].[新ﾒﾆｭｰ名称]
            , [M_ﾒﾆｭｰ].[新売価]
            , [M_ﾒﾆｭｰ].[新原価]
            , [M_ﾒﾆｭｰ].[新予約日]
            , [M_ﾒﾆｭｰ].[終了日]
            , 2 AS [新旧区分]
        FROM
            [M_ﾒﾆｭｰ] WITH (NOLOCK)
            INNER JOIN [M_地区] WITH (NOLOCK)
                ON [M_ﾒﾆｭｰ].[企業CD] = [M_地区].[企業CD]
            LEFT JOIN [M_ﾒﾆｭｰ部門] WITH (NOLOCK)
                ON [M_ﾒﾆｭｰ].[企業CD] = [M_ﾒﾆｭｰ部門].[企業CD]
                AND [M_ﾒﾆｭｰ].[業態CD] = [M_ﾒﾆｭｰ部門].[業態CD]
                AND [M_ﾒﾆｭｰ].[ﾒﾆｭｰ部門CD] = [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門CD]
            LEFT JOIN [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ] WITH (NOLOCK)
                ON [M_ﾒﾆｭｰ部門].[企業CD] = [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[企業CD]
                AND [M_ﾒﾆｭｰ部門].[業態CD] = [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[業態CD]
                AND [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD] = [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD]
        WHERE
            [M_ﾒﾆｭｰ].[新予約日] <> '9999/99/99'
    ) [WK_業態ﾒﾆｭｰ]
    LEFT JOIN [M_ﾒﾆｭｰ部門] WITH (NOLOCK)
        ON [WK_業態ﾒﾆｭｰ].[企業CD] = [M_ﾒﾆｭｰ部門].[企業CD]
        AND [WK_業態ﾒﾆｭｰ].[業態CD] = [M_ﾒﾆｭｰ部門].[業態CD]
        AND [WK_業態ﾒﾆｭｰ].[ﾒﾆｭｰ部門CD] = [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰ部門CD]
    LEFT JOIN [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ] WITH (NOLOCK)
        ON [M_ﾒﾆｭｰ部門].[企業CD] = [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[企業CD]
        AND [M_ﾒﾆｭｰ部門].[業態CD] = [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[業態CD]
        AND [M_ﾒﾆｭｰ部門].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD] = [M_ﾒﾆｭｰｸﾞﾙｰﾌﾟ].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD]
    LEFT JOIN [M_業態] WITH (NOLOCK)
        ON [WK_業態ﾒﾆｭｰ].[企業CD] = [M_業態].[企業CD]
        AND [WK_業態ﾒﾆｭｰ].[業態CD] = [M_業態].[業態CD]
    LEFT JOIN [M_地区] WITH (NOLOCK)
        ON [WK_業態ﾒﾆｭｰ].[企業CD] = [M_地区].[企業CD]
        AND [WK_業態ﾒﾆｭｰ].[地区CD] = [M_地区].[地区CD]
PARTS;

        // Excelダウンロードの場合
        if ($criteria['downloadMode'] === '0') {
            // 登録テーブル名の変更
            $search = '[WM_FDBﾒﾆｭｰ別商品情報対象ﾒﾆｭｰCSV]';
            $replace = '[WM_FDBﾒﾆｭｰ別商品情報対象ﾒﾆｭｰ]';
            $sql = str_replace($search, $replace, $sql);
            // テーブル項目を減らす
            $search = ', [ﾒﾆｭｰｸﾞﾙｰﾌﾟCD]';
            $replace = '';
            $sql = str_replace($search, $replace, $sql);
            $search = ', ISNULL([WK_ﾒﾆｭｰ].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD], 0)';
            $sql = str_replace($search, $replace, $sql);
        }

        // 表示単位「業態」or「店舗」でサブクエリの中身を切り替え
        if ($criteria['displayUnit'] === '1') {
            $search = '[VM_店舗使用ﾒﾆｭｰ]';
            $sql = str_replace($search, '('. $subQuery . ') ', $sql);
        }

        // 「メニュー分類1」に選択値がある場合
        if ($criteria['menuCategory_1'] && $criteria['menuCategory_1'][0] !== '0') {
            $sql .= ' LEFT JOIN (';
            $sql .= <<< PARTS
SELECT
    *
FROM
    [M_ﾒﾆｭｰ分類選択] WITH (NOLOCK)
WHERE
    [ﾒﾆｭｰ分類区分] = 1
    AND [Key区分] = 0
PARTS;
            $sql .= ' ) AS [M_ﾒﾆｭｰ分類1_業態]';
            $sql .= ' ON [WK_ﾒﾆｭｰ].[企業CD] = [M_ﾒﾆｭｰ分類1_業態].[企業CD]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[業店区分] = [M_ﾒﾆｭｰ分類1_業態].[Key区分]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[業態CD] = [M_ﾒﾆｭｰ分類1_業態].[KeyCd]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類1_業態].[ﾒﾆｭｰCD]';

            $sql .= ' LEFT JOIN (';
            $sql .= <<< PARTS
SELECT
    *
FROM
    [M_ﾒﾆｭｰ分類選択] WITH (NOLOCK)
WHERE
    [ﾒﾆｭｰ分類区分] = 1
    AND [Key区分] = 1
PARTS;
            $sql .= ' ) AS [M_ﾒﾆｭｰ分類1_店舗]';
            $sql .= ' ON [WK_ﾒﾆｭｰ].[企業CD] = [M_ﾒﾆｭｰ分類1_店舗].[企業CD]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[業店区分] = [M_ﾒﾆｭｰ分類1_店舗].[Key区分]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[業態CD] = [M_ﾒﾆｭｰ分類1_店舗].[KeyCd]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類1_店舗].[ﾒﾆｭｰCD]';

            $sql .= ' LEFT JOIN (';
            $sql .= <<< PARTS
SELECT
    *
FROM
    [M_ﾒﾆｭｰ分類選択] WITH (NOLOCK)
WHERE
    [ﾒﾆｭｰ分類区分] = 1
    AND [Key区分] = 2
PARTS;
            $sql .= ' ) AS [M_ﾒﾆｭｰ分類1_共通]';
            $sql .= ' ON [WK_ﾒﾆｭｰ].[企業CD] = [M_ﾒﾆｭｰ分類1_共通].[企業CD]';
            $sql .= ' AND ( CASE WHEN [WK_ﾒﾆｭｰ].[業店区分] = 0';
            $sql .= '   THEN [WK_ﾒﾆｭｰ].[業態CD]';
            $sql .= '   ELSE [WK_ﾒﾆｭｰ].[店舗CD]';
            $sql .= '   END ) = [M_ﾒﾆｭｰ分類1_共通].[KeyCd]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類1_共通].[ﾒﾆｭｰCD]';
        }
        // 「メニュー分類1」に選択値がある場合 ここまで

        // 「メニュー分類2」に選択値がある場合
        if ($criteria['menuCategory_2'] && $criteria['menuCategory_2'][0] !== '0') {
            $sql .= ' LEFT JOIN (';
            $sql .= <<< PARTS
SELECT
    *
FROM
    [M_ﾒﾆｭｰ分類選択] WITH (NOLOCK)
WHERE
    [ﾒﾆｭｰ分類区分] = 2
    AND [Key区分] = 0
PARTS;
            $sql .= ' ) AS [M_ﾒﾆｭｰ分類2_業態]';
            $sql .= ' ON [WK_ﾒﾆｭｰ].[企業CD] = [M_ﾒﾆｭｰ分類2_業態].[企業CD]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[業店区分] = [M_ﾒﾆｭｰ分類2_業態].[Key区分]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[業態CD] = [M_ﾒﾆｭｰ分類2_業態].[KeyCd]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類2_業態].[ﾒﾆｭｰCD]';

            $sql .= ' LEFT JOIN (';
            $sql .= <<< PARTS
SELECT
    *
FROM
    [M_ﾒﾆｭｰ分類選択] WITH (NOLOCK)
WHERE
    [ﾒﾆｭｰ分類区分] = 2
    AND [Key区分] = 1
PARTS;
            $sql .= ' ) AS [M_ﾒﾆｭｰ分類2_店舗]';
            $sql .= ' ON [WK_ﾒﾆｭｰ].[企業CD] = [M_ﾒﾆｭｰ分類2_店舗].[企業CD]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[業店区分] = [M_ﾒﾆｭｰ分類2_店舗].[Key区分]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[業態CD] = [M_ﾒﾆｭｰ分類2_店舗].[KeyCd]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類2_店舗].[ﾒﾆｭｰCD]';

            $sql .= ' LEFT JOIN (';
            $sql .= <<< PARTS
SELECT
    *
FROM
    [M_ﾒﾆｭｰ分類選択] WITH (NOLOCK)
WHERE
    [ﾒﾆｭｰ分類区分] = 2
    AND [Key区分] = 2
PARTS;
            $sql .= ' ) AS [M_ﾒﾆｭｰ分類2_共通]';
            $sql .= ' ON [WK_ﾒﾆｭｰ].[企業CD] = [M_ﾒﾆｭｰ分類2_共通].[企業CD]';
            $sql .= ' AND ( CASE WHEN [WK_ﾒﾆｭｰ].[業店区分] = 0';
            $sql .= '   THEN [WK_ﾒﾆｭｰ].[業態CD]';
            $sql .= '   ELSE [WK_ﾒﾆｭｰ].[店舗CD]';
            $sql .= '   END ) = [M_ﾒﾆｭｰ分類2_共通].[KeyCd]';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類2_共通].[ﾒﾆｭｰCD]';
        }
        // 「メニュー分類2」に選択値がある場合 ここまで

        //---------------------------
        // ここから WHERE 句
        //---------------------------

        //以下WHERE句
        $sql .= ' WHERE [WK_ﾒﾆｭｰ].[企業CD] = :kigyoCode';
        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        //--------------------
        // 業態CD or 店舗CD
        //--------------------
        if ($criteria['displayUnit'] === '1') {
            // 表示単位「業態」
            $sql .= ' AND [WK_ﾒﾆｭｰ].[業態CD] = :gyotaiCode';
        } else {
            // 表示単位「店舗」
            $sql .= ' AND [WK_ﾒﾆｭｰ].[店舗CD] = :tenpoCode';
            $sql .= ' AND [WK_ﾒﾆｭｰ].[業態CD] IS NOT NULL';
        }
        if ($criteria['displayUnit'] === '1') {
            $parameterInfoList->addIntValue('gyotaiCode', $criteria['gyotai']);
        } else {
            $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpo']);
        }

        //--------------------
        // メニューグループ
        //--------------------
        if (isset($criteria['menuGroup']) && !in_array('0', $criteria['menuGroup'])) {
            $menuGroupList = $criteria['menuGroup'];
            if ($menuGroupList) {
                $parameterList = [];
                for ($idx = 0; $idx < count($menuGroupList); $idx++) {
                    $parameter = 'menuGroup_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $menuGroupList[$idx]);
                }
                $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD] IN (' . implode(',', $parameterList) . ')';
            }
        }

        //--------------------
        // メニュー部門
        //--------------------
        if (isset($criteria['menuBumon']) && !in_array('0', $criteria['menuBumon'])) {
            $menuBumonList = $criteria['menuBumon'];
            if ($menuBumonList) {
                $parameterList = [];
                for ($idx = 0; $idx < count($menuBumonList); $idx++) {
                    $parameter = 'menuBumon_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $menuBumonList[$idx]);
                }
                $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰ部門CD] IN (' . implode(',', $parameterList) . ')';
            }
        }

        //--------------------
        // メニュー分類1
        //--------------------
        if (isset($criteria['menuCategory_1']) && !in_array('0', $criteria['menuCategory_1'])) {
            $menuCategoryList = $criteria['menuCategory_1'];
            if ($menuCategoryList) {
                $parameterList = [];
                for ($idx = 0; $idx < count($menuCategoryList); $idx++) {
                    $parameter = 'menuCategory1_1_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $menuCategoryList[$idx]);
                }
                $sql .= ' AND ([M_ﾒﾆｭｰ分類1_業態].[ﾒﾆｭｰ分類CD] IN (' . implode(',', $parameterList) . ')';
                $parameterList = [];
                for ($idx = 0; $idx < count($menuCategoryList); $idx++) {
                    $parameter = 'menuCategory1_2_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $menuCategoryList[$idx]);
                }
                $sql .= ' OR [M_ﾒﾆｭｰ分類1_店舗].[ﾒﾆｭｰ分類CD] IN (' . implode(',', $parameterList) . ')';
                $parameterList = [];
                for ($idx = 0; $idx < count($menuCategoryList); $idx++) {
                    $parameter = 'menuCategory1_3_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $menuCategoryList[$idx]);
                }
                $sql .= ' OR [M_ﾒﾆｭｰ分類1_共通].[ﾒﾆｭｰ分類CD] IN (' . implode(',', $parameterList) . '))';
            }
        }

        //--------------------
        // メニュー分類2
        //--------------------
        if (isset($criteria['menuCategory_2']) && !in_array('0', $criteria['menuCategory_2'])) {
            $menuCategoryList = $criteria['menuCategory_2'];
            if ($menuCategoryList) {
                $parameterList = [];
                for ($idx = 0; $idx < count($menuCategoryList); $idx++) {
                    $parameter = 'menuCategory2_1_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $menuCategoryList[$idx]);
                }
                $sql .= ' AND ([M_ﾒﾆｭｰ分類2_業態].[ﾒﾆｭｰ分類CD] IN (' . implode(',', $parameterList) . ')';
                $parameterList = [];
                for ($idx = 0; $idx < count($menuCategoryList); $idx++) {
                    $parameter = 'menuCategory2_2_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $menuCategoryList[$idx]);
                }
                $sql .= ' OR [M_ﾒﾆｭｰ分類2_店舗].[ﾒﾆｭｰ分類CD] IN (' . implode(',', $parameterList) . ')';
                $parameterList = [];
                for ($idx = 0; $idx < count($menuCategoryList); $idx++) {
                    $parameter = 'menuCategory2_3_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                    $parameterList[] = ':' . $parameter;
                    $parameterInfoList->addIntValue($parameter, $menuCategoryList[$idx]);
                }
                $sql .= ' OR [M_ﾒﾆｭｰ分類2_共通].[ﾒﾆｭｰ分類CD] IN (' . implode(',', $parameterList) . '))';
            }
        }

        //--------------------
        // メニューコード
        //--------------------
        $menuCodeList = [];
        switch ($criteria['menuCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰCD] = :menuCodeFrom';
                    $parameterInfoList->addStrValue('menuCodeFrom', $criteria['menuCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['menuCodeList'])) {
                    $menuCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['menuCodeList']));
                }
                if ($menuCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($menuCodeList); $idx++) {
                        $parameter = 'menuCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addStrValue($parameter, $menuCodeList[$idx]);
                    }
                    $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰCD] LIKE :menuCodeLike';
                    $menuCodeLike = $this->formatToForwardMatch($criteria['menuCodeFrom']);
                    $parameterInfoList->addStrValue('menuCodeLike', $menuCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰCD] >= :menuCodeFrom';
                    $parameterInfoList->addStrValue('menuCodeFrom', $criteria['menuCodeFrom']);
                }
                if ($this->notEmpty($criteria['menuCodeTo'])) {
                    $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰCD] <= :menuCodeTo';
                    $parameterInfoList->addStrValue('menuCodeTo', $criteria['menuCodeTo']);
                }
                break;
        }

        //--------------------
        // メニュー名称
        //--------------------
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $menuNameList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['menuName'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($menuNameList) {
            $sql .= ' AND (';
            switch ($criteria['menuNameCondition']) {
                case "0": // 全て含む
                    foreach ($menuNameList as $key => $name) {
                        $sql .= $key !== 0 ? ' AND' : '';
                        $sql .= ' [WK_ﾒﾆｭｰ].[ﾒﾆｭｰ名称] LIKE :menuName_'. $key;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuName_'. $key, $name);
                    }
                    break;
                case "1": // いずれかを含む
                    foreach ($menuNameList as $key => $name) {
                        $sql .= $key !== 0 ? ' OR' : '';
                        $sql .= ' [WK_ﾒﾆｭｰ].[ﾒﾆｭｰ名称] LIKE :menuName_'. $key;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuName_'. $key, $name);
                    }
                    break;
                case "2": // 含まない
                    foreach ($menuNameList as $key => $name) {
                        $sql .= $key !== 0 ? ' AND' : '';
                        $sql .= ' [WK_ﾒﾆｭｰ].[ﾒﾆｭｰ名称] NOT LIKE :menuName_'. $key;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuName_'. $key, $name);
                    }
                    break;
            }
            $sql .= ' )';
        }

        //--------------------
        // 基準日
        //--------------------
        $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰ開始日] <= :baseDate_1';
        $sql .= ' AND [WK_ﾒﾆｭｰ].[ﾒﾆｭｰ終了日] >= :baseDate_2';
        $parameterInfoList->addStrValue('baseDate_1', $criteria['baseDate']);
        $parameterInfoList->addStrValue('baseDate_2', $criteria['baseDate']);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }


    //region kickExeDownloadメソッドでの利用を想定したメソッド
    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * @param string $createDateTime [作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, string $programId): string
    {
        $criteriaList = [];

        //・表示単位
        $criteria = ($requestData['displayUnit'] === '1') ? '業態': '店舗';
        $criteriaList[] = ['name' => '表示単位', 'value' => $criteria];

        //・基準日
        $criteriaList[] = ['name' => '基準日', 'value' => $requestData['baseDate']];

        //・業態名or店舗名
        if ($requestData['displayUnit'] === '1') {
            $criteriaList[] = ['name' => '業態名称', 'value' => $requestData['gyotaiName']];
        } else {
            $criteriaList[] = ['name' => '店舗名称', 'value' => $requestData['tenpoName']];
        }

        //・メニューグループ
        $count = count($requestData['menuGroup']);
        $criteria = $requestData['menuGroupName'];
        if ($count > 1) {
            $criteria .= "　他" . ($count - 1) . "件";
        }
        $criteriaList[] = ['name' => 'メニューグループ', 'value' => $criteria];

        //・メニュー部門
        $count = count($requestData['menuBumon']);
        $criteria = $requestData['menuBumonName'];
        if ($count > 1) {
            $criteria .= "　他" . ($count - 1) . "件";
        }
        $criteriaList[] = ['name' => 'メニュー部門', 'value' => $criteria];

        //・メニュー分類1
        $count = count($requestData['menuCategory_1']);
        $criteria = $requestData['menuCategory1Name'];
        if ($count > 1) {
            $criteria .= "　他" . ($count - 1) . "件";
        }
        $criteriaList[] = ['name' => 'メニュー分類1', 'value' => $criteria];

        //・メニュー分類2
        $count = count($requestData['menuCategory_2']);
        $criteria = $requestData['menuCategory2Name'];
        if ($count > 1) {
            $criteria .= "　他" . ($count - 1) . "件";
        }
        $criteriaList[] = ['name' => 'メニュー分類2', 'value' => $criteria];

        //・メニューコード
        switch ($requestData['menuCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['menuCodeFrom'])) {
                    $criteria = $requestData['menuCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $menuCodeList = [];
                if ($this->notEmpty($requestData['menuCodeList'])) {
                    $menuCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['menuCodeList']));
                }
                if ($menuCodeList) {
                    $count = count($menuCodeList);
                    $criteria = $menuCodeList[array_key_first($menuCodeList)];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['menuCodeFrom'])) {
                    $criteria = $requestData['menuCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['menuCodeFrom'])) {
                    $criteria = $requestData['menuCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['menuCodeTo'])) {
                        $criteria .= $requestData['menuCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['menuCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['menuCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
            default:
                $criteria = '';
        }
        $criteriaList[] = ['name' => 'メニューコード', 'value' => $criteria];

        //--メニュー名称
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $menuNameList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['menuName'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($menuNameList) {
            $criteria = $menuNameList[array_key_first($menuNameList)];;
            $count = count($menuNameList);
            if ($count > 1) {
                $criteria .= "　他" . ($count - 1) . "件";
            }
            switch ($requestData['menuNameCondition']) {
                case "0":
                    $criteria .= '（全て含む）';
                    break;
                case "1":
                    $criteria .= '（いずれかを含む）';
                    break;
                case "2":
                    $criteria .= '（含まない）';
                    break;
                default:
                    $criteria = '';
            }
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => 'メニュー名称', 'value' => $criteria];

        //--商品名称
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $shohinNameList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['shohinName'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($shohinNameList) {
            $criteria = $shohinNameList[array_key_first($shohinNameList)];
            $count = count($shohinNameList);
            if ($count > 1) {
                $criteria .= "　他" . ($count - 1) . "件";
            }
            switch ($requestData['shohinNameCondition']) {
                case "0":
                    $criteria .= '（全て含む）';
                    break;
                case "1":
                    $criteria .= '（いずれかを含む）';
                    break;
                case "2":
                    $criteria .= '（含まない）';
                    break;
                default:
                    $criteria = '';
            }
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '商品名称', 'value' => $criteria];

        //--メーカー名称
        if (!isset($requestData['makerName'])) {
            $criteria = '全て';
        } else {
            $count = count($requestData['makerName']);
            $criteria = $requestData['makerName'][array_key_first($requestData['makerName'])];
            if ($count > 1) {
                $criteria .= "　他" . ($count - 1) . "件";
            }
        }
        $criteriaList[] = ['name' => 'メーカー名称', 'value' => $criteria];

        //--JICFSカテゴリ
        if (!isset($requestData['jicfsName'])) {
            $criteria = '全て';
        } else {
            $count = count($requestData['jicfsName']);
            $criteria = $requestData['jicfsName'][array_key_first($requestData['jicfsName'])];
            if ($count > 1) {
                $criteria .= "　他" . ($count - 1) . "件";
            }
        }
        $criteriaList[] = ['name' => 'JICFSカテゴリ', 'value' => $criteria];

        //--原産国選択
        $criteriaList[] = ['name' => '原産国選択', 'value' => $requestData['gensankokuSelectName']];

        //--原産国(曖昧検索)
        if ($requestData['gensankokuName'] === '') {
            $criteria = '指定無し';
        } else {
            //改行・全角空白を半角空白に変換後、半角空白で分割
            $gensankokuList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['gensankokuInput'])))), function ($var) {
                return $this->notEmpty($var);
            });
            if ($gensankokuList) {
                $criteria = $gensankokuList[array_key_first($gensankokuList)];
                $count = count($gensankokuList);
                if ($count > 1) {
                    $criteria .= "　他" . ($count - 1) . "件";
                }
            }
        }
        $criteriaList[] = ['name' => '原産国曖昧検索', 'value' => $criteria];

        //--原材料
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $genzairyoList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['genzairyo'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($genzairyoList) {
            $criteria = $genzairyoList[array_key_first($genzairyoList)];
            $count = count($genzairyoList);
            if ($count > 1) {
                $criteria .= "　他" . ($count - 1) . "件";
            }
            $criteria .= $requestData['genzairyoCondition'] === "0" ? '（全て含む）':'（いずれかを含む）';

        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '原材料', 'value' => $criteria];

        //--原材料原産地
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $genzairyoGensanchiList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $requestData['genzairyoGensanchi'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($genzairyoGensanchiList) {
            $criteria = $genzairyoGensanchiList[array_key_first($genzairyoGensanchiList)];
            $count = count($genzairyoGensanchiList);
            if ($count > 1) {
                $criteria .= "　他" . ($count - 1) . "件";
            }
            switch ($requestData['genzairyoGensanchiCondition']) {
                case "0":
                    $criteria .= '（全て含む）';
                    break;
                case "1":
                    $criteria .= '（いずれかを含む）';
                    break;
                case "2":
                    $criteria .= '（含まない）';
                    break;
                default:
                    $criteria = '';
            }
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '原材料原産地', 'value' => $criteria];

        //--主原料の遺伝子組換
        $criteriaList[] = ['name' => '主原料の遺伝子組換', 'value' => $requestData['geneticRecombinationName']];

        //--アレルゲン情報
        switch ($requestData['allergenSelect']) {
            case "":
                $criteria = "全て";
                break;
            case "1":
            case "2":
                $count = count($requestData['allergenName']);
                if ($count > 0) {
                    $criteria = $requestData['allergenName'][array_key_first($requestData['allergenName'])];
                    if ($count > 1) {
                        $criteria .= "　他" .($count - 1) ."件";
                    }
                    $criteria .= $requestData['allergenSelect'] === '1' ? ' を含む':' を含まない';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case "0":
                $criteria = "未入力";
                break;
            case "*":
                $criteria = "後日入力";
                break;
            default:
                $criteria = '';
        }
        $criteriaList[] = ['name' => 'アレルゲン情報', 'value' => $criteria];

        //--アレルゲンコンタミ注意喚起
        $criteria = $requestData['allergenIncluded'] === '1'? "含む" : "含まない";
        $criteriaList[] = ['name' => 'ｱﾚﾙｹﾞﾝｺﾝﾀﾐ注意喚起', 'value' => $criteria];

        //--出力パターン
        $criteriaList[] = ['name' => '出力パターン', 'value' => $requestData['outputPatternName']];

        //--レシピ展開
        switch ($requestData['recipeDeployment']) {
            case '2':
                $criteria = '全て';
                break;
            case '1':
                $criteria = '2階層';
                break;
            case '0':
                $criteria = '1階層';
                break;
            case '3':
                $criteria = 'メニューのみ';
                break;
            default:
                $criteria = '';
        }
        $criteriaList[] = ['name' => 'レシピ展開', 'value' => $criteria];

        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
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

    //region waitDownloadメソッドでの利用を想定したメソッド
    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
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

    //region loadHistoryLayerメソッドでの利用を想定したメソッド
    /**
     * [L_ダウンロードログF] の取得処理。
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
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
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

}
