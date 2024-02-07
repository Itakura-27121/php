<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「店舗メニューマスタ」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・以下のURLを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239310 - コーディング規約/SQL
 *
 * @category DataAccessObject
 * @version  Rev 24.2.6   V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 鈴木隆士
 */
class Tmf575Dao extends BaseAspitFoodDao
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseException();
        }
    }

    /**
     * メニュー分類の取得処理。
     *
     * @param int $menuKubun [ﾒﾆｭｰ分類区分]
     * @return array メニュー分類のリスト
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
        } catch (AspitDatabaseException $e) {
            throw new AspitDatabaseException();
        }
    }

    //endregion

    //region ワークテーブルの操作関連メソッド群
    /**
     * ワークテーブル登録処理。
     *
     *
     * @param string $createDateTime [WTM_店舗メニューマスタ].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        return $this->insertWorkByCriteria($createDateTime, $criteria);
    }

    /**
     * ワークテーブル事前削除
     *
     *
     * @param string $createDateTime [WTM_店舗メニューマスタ].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築 TODO: テーブル作成必要？
        $sql = '';/*<<<SQL
DELETE FROM [WTM_店舗メニューマスタ]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;*/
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
     *
     * @param string $createDateTime [WTM_店舗メニューマスタ].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築 TODO: テーブル作成
        $sql = '';/*<<<SQL
INSERT INTO [WTM_店舗メニューマスタ]
([作成日時]
,[AspitId]
,[行番号]
,[企業CD]
,[業態CD]
,[業態名称]
,[メニューCD]
,[メニュー名称]
,[販売チャネル]
,[包材代]
,[終了日]
,[開始日]
,[メニュー部門名称]
,[発注リードタイム]
,[売価]
,[原価]
,[原価率]
,[ABC区分]
,[消費税区分]
,[消費税率区分]
,[新開始日]
,[新メニュー名称]
,[新メニュー部門名称]
,[新発注リードタイム]
,[新売価]
,[新原価]
,[新原価率]
,[新ABC区分]
,[新消費税区分]
,[新消費税率区分]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,ROW_NUMBER() OVER (ORDER BY [M_店舗ﾒﾆｭｰ].[業態CD],[M_店舗ﾒﾆｭｰ].[メニューCD]) AS [行番号]
,:kigyoCode_01 AS [企業CD]
,[M_店舗ﾒﾆｭｰ].[業態CD]
,[M_業態].[業態名称]
,[M_店舗ﾒﾆｭｰ].[メニューCD]
,[M_店舗ﾒﾆｭｰ].[メニュー名称]
,[M_店舗ﾒﾆｭｰ].[販売チャネルCD] AS [販売チャネル]
,[M_店舗ﾒﾆｭｰ].[包材代]
,[M_店舗ﾒﾆｭｰ].[終了日]
,[M_店舗ﾒﾆｭｰ].[予約日] AS [開始日]
,CASE WHEN [M_店舗ﾒﾆｭｰ].[メニュー部門CD] IS NULL
    THEN [M_店舗ﾒﾆｭｰ部門_現].[メニュー部門名称]
    ELSE null
    END AS [メニュー部門名称]
,[M_店舗ﾒﾆｭｰ].[発注リードタイム]
,[M_店舗ﾒﾆｭｰ].[売価]
,[M_店舗ﾒﾆｭｰ].[原価]
,[M_店舗ﾒﾆｭｰ].[原価率]
--,[M_店舗ﾒﾆｭｰ].[ABC区分]
,[M_店舗ﾒﾆｭｰ].[消費税区分]
,[M_店舗ﾒﾆｭｰ].[消費税率区分]
,[M_店舗ﾒﾆｭｰ].[新予約日] AS [新開始日]
,[M_店舗ﾒﾆｭｰ].[新メニュー名称]
,CASE WHEN [M_店舗ﾒﾆｭｰ].[新メニュー部門CD] IS NULL
    THEN [M_店舗ﾒﾆｭｰ部門_新].[メニュー部門名称]
    ELSE null
    END AS [新メニュー部門名称]
,[M_店舗ﾒﾆｭｰ].[新発注リードタイム]
,[M_店舗ﾒﾆｭｰ].[新売価]
,[M_店舗ﾒﾆｭｰ].[新原価]
,[M_店舗ﾒﾆｭｰ].[新原価率]
--,[M_店舗ﾒﾆｭｰ].[新ABC区分]
,[M_店舗ﾒﾆｭｰ].[新消費税区分]
,[M_店舗ﾒﾆｭｰ].[新消費税率区分]
 FROM [VM_店舗ﾒﾆｭｰ_項目追加] AS [M_店舗ﾒﾆｭｰ] WITH(NOLOCK)
 INNER JOIN [M_業態]
 ON  [M_店舗ﾒﾆｭｰ].[企業CD] = [M_業態].[企業CD]
 AND [M_店舗ﾒﾆｭｰ].[業態CD] = [M_業態].[業態CD]
 LEFT JOIN [M_店舗ﾒﾆｭｰ部門] AS [M_店舗ﾒﾆｭｰ部門_現]
 ON  [M_店舗ﾒﾆｭｰ].[企業CD] = [M_店舗ﾒﾆｭｰ部門_現].[企業CD]
 --AND [M_店舗ﾒﾆｭｰ].[業態CD] = [M_店舗ﾒﾆｭｰ部門_現].[業態CD]
 AND [M_店舗ﾒﾆｭｰ].[ﾒﾆｭｰ部門CD] = [M_店舗ﾒﾆｭｰ部門_現].[ﾒﾆｭｰ部門CD]
 LEFT JOIN [M_店舗ﾒﾆｭｰ部門] AS [M_店舗ﾒﾆｭｰ部門_新]
 ON  [M_店舗ﾒﾆｭｰ].[企業CD] = [M_店舗ﾒﾆｭｰ部門_新].[企業CD]
 --AND [M_店舗ﾒﾆｭｰ].[業態CD] = [M_店舗ﾒﾆｭｰ部門_新].[業態CD]
 AND [M_店舗ﾒﾆｭｰ].[新ﾒﾆｭｰ部門CD] = [M_店舗ﾒﾆｭｰ部門_新].[ﾒﾆｭｰ部門CD]
SQL;*/

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('kigyoCode_01', $this->getAspitSession()->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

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
            $sql .= ' ON [M_店舗ﾒﾆｭｰ].[企業CD] = [M_ﾒﾆｭｰ分類1_業態].[企業CD]';
            $sql .= ' AND [M_店舗ﾒﾆｭｰ].[業態CD] = [M_ﾒﾆｭｰ分類1_業態].[KeyCd]';
            $sql .= ' AND [M_店舗ﾒﾆｭｰ].[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類1_業態].[ﾒﾆｭｰCD]';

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
            $sql .= ' ON [M_店舗ﾒﾆｭｰ].[企業CD] = [M_ﾒﾆｭｰ分類1_共通].[企業CD]';
            $sql .= ' AND [M_店舗ﾒﾆｭｰ].[業態CD] = [M_ﾒﾆｭｰ分類1_共通].[KeyCd]';
            $sql .= ' AND [M_店舗ﾒﾆｭｰ].[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類1_共通].[ﾒﾆｭｰCD]';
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
            $sql .= ' ON [M_店舗ﾒﾆｭｰ].[企業CD] = [M_ﾒﾆｭｰ分類2_業態].[企業CD]';
            $sql .= ' AND [M_店舗ﾒﾆｭｰ].[業態CD] = [M_ﾒﾆｭｰ分類2_業態].[KeyCd]';
            $sql .= ' AND [M_店舗ﾒﾆｭｰ].[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類2_業態].[ﾒﾆｭｰCD]';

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
            $sql .= ' ON [M_店舗ﾒﾆｭｰ].[企業CD] = [M_ﾒﾆｭｰ分類2_共通].[企業CD]';
            $sql .= ' AND [M_店舗ﾒﾆｭｰ].[業態CD]= [M_ﾒﾆｭｰ分類2_共通].[KeyCd]';
            $sql .= ' AND [M_店舗ﾒﾆｭｰ].[ﾒﾆｭｰCD] = [M_ﾒﾆｭｰ分類2_共通].[ﾒﾆｭｰCD]';
        }
        // 「メニュー分類2」に選択値がある場合 ここまで

        //---------------------------------------------------------
        // where句作成
        //---------------------------------------------------------
        $sql .= 'WHERE [M_店舗ﾒﾆｭｰ].[企業CD] = :kigyoCode_02';
        $sql .= 'AND [M_店舗ﾒﾆｭｰ].[業態CD] = :gyotaiCode';

        $parameterInfoList->addStrValue('kigyoCode_02', $this->getAspitSession()->workComCode());

        //--------------------
        // 基準日
        //--------------------
        if ($criteria['baseDate']) {
            $sql .= ' AND [M_店舗ﾒﾆｭｰ].[予約日] <= :baseDate_1';
            $sql .= ' AND [M_店舗ﾒﾆｭｰ].[終了日] >= :baseDate_2';
            $parameterInfoList->addStrValue('baseDate_1', $criteria['baseDate']);
            $parameterInfoList->addStrValue('baseDate_2', $criteria['baseDate']);
        }

        //--------------------
        // 業態
        //--------------------
        if ($criteria['gyotai'] === "0") {
            $search = "AND [M_店舗ﾒﾆｭｰ].[業態CD] = :gyotaiCode";
            $sql = str_replace($search, "", $sql);
        } else {
            $parameterInfoList->addStrValue('gyotaiCode', $criteria['gyotai']);
        }

        //--------------------
        // メニューコード
        //--------------------
        $menuCodeList = [];
        switch ($criteria['menuCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND [M_店舗ﾒﾆｭｰ].[メニューCD] = :menuCodeFrom';
                    $parameterInfoList->addIntValue('menuCodeFrom', $criteria['menuCodeFrom']);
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
                        $parameterInfoList->addIntValue($parameter, $menuCodeList[$idx]);
                    }
                    $sql .= ' AND [M_店舗ﾒﾆｭｰ].[メニューCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND [M_店舗ﾒﾆｭｰ].[メニューCD] LIKE :menuCodeLike';
                    $menuCodeLike = $this->formatToForwardMatch($criteria['menuCodeFrom']);
                    $parameterInfoList->addStrValue('menuCodeLike', $menuCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND [M_店舗ﾒﾆｭｰ].[メニューCD] >= :menuCodeFrom';
                    $parameterInfoList->addIntValue('menuCodeFrom', $criteria['menuCodeFrom']);
                }
                if ($this->notEmpty($criteria['menuCodeTo'])) {
                    $sql .= ' AND [M_店舗ﾒﾆｭｰ].[メニューCD] <= :menuCodeTo';
                    $parameterInfoList->addIntValue('menuCodeTo', $criteria['menuCodeTo']);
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
            switch ($criteria['menuNameMethod']) {
                case "0": // 全て含む
                    foreach ($menuNameList as $key => $name) {
                        $sql .= $key !== 0 ? ' AND' : '';
                        $sql .= ' [M_店舗ﾒﾆｭｰ].[ﾒﾆｭｰ名称] LIKE :menuName_' . $key;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuName_' . $key, $name);
                    }
                    break;
                case "1": // いずれかを含む
                    foreach ($menuNameList as $key => $name) {
                        $sql .= $key !== 0 ? ' OR' : '';
                        $sql .= ' [M_店舗ﾒﾆｭｰ].[ﾒﾆｭｰ名称] LIKE :menuName_' . $key;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuName_' . $key, $name);
                    }
                    break;
            }
            $sql .= ' )';
        }

        //--------------------
        // 新メニュー名称
        //--------------------
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $menuNameNewList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['menuNameNew'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($menuNameNewList) {
            $sql .= ' AND (';
            switch ($criteria['menuNameNewMethod']) {
                case "0": // 全て含む
                    foreach ($menuNameNewList as $key => $name) {
                        $sql .= $key !== 0 ? ' AND' : '';
                        $sql .= ' [M_店舗ﾒﾆｭｰ].[ﾒﾆｭｰ名称] LIKE :menuName_' . $key;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuName_' . $key, $name);
                    }
                    break;
                case "1": // いずれかを含む
                    foreach ($menuNameNewList as $key => $name) {
                        $sql .= $key !== 0 ? ' OR' : '';
                        $sql .= ' [M_店舗ﾒﾆｭｰ].[ﾒﾆｭｰ名称] LIKE :menuName_' . $key;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuName_' . $key, $name);
                    }
                    break;
            }
            $sql .= ' )';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * [WTM_メニューマスタ]レコード取得処理（ページネーションあり）。
     *
     *
     * @param string $createDateTime [WTM_メニューマスタ].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得) TODO: テーブル作成
        $sql = '';/*<<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WTM_店舗メニューマスタ] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] > 0
SQL;*/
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
        $sql = '';/*<<<SQL
SELECT
 [企業CD]
,[業態CD]
,[業態名称]
,[メニューCD]
,[メニュー名称]
,[販売チャネル]
,[包材代]
,[終了日]
,[開始日]
,[メニュー部門名称]
,[発注リードタイム]
,[売価]
,[原価]
,[原価率]
,[ABC区分]
,[消費税区分]
,[消費税率区分]
,[新開始日]
,[新メニュー名称]
,[新メニュー部門名称]
,[新発注リードタイム]
,[新売価]
,[新原価]
,[新原価率]
,[新ABC区分]
,[新消費税区分]
,[新消費税率区分]
 FROM [WTM_店舗メニューマスタ] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;*/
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
}
