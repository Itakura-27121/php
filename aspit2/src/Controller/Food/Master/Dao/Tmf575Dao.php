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
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「店舗メニューマスタ」画面のDAOクラス。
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

    //region index用メソッド

    /**
     * メニュー部門マスタの存在チェック。
     *
     * @return bool true:存在する false:存在しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMenuBumonMasterData(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_ﾒﾆｭｰ部門] WITH (NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }

    /**
     * 店舗マスタの存在チェック。
     *
     * @return bool true:存在する false:存在しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistTenpoMasterData(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_店舗] WITH (NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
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

            return $stmt->selectKeyValueData();
    }

    //endregion

    //region マスタテーブルの操作関連メソッド群

    /**
     * レコード取得処理（ページネーションあり）
     *
     *
     * @param array      $criteria   検索条件（画面からのリクエストデータ）
     * @param PagingItem $pagingData ページング情報
     * @return PagingItem ページング情報
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitDatabaseArgumentException
     */
    public function selectSearchMeisai(array $criteria, PagingItem $pagingData): PagingItem
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 店舗メニュー.[企業CD]
,店舗メニュー.[業態CD]
,[M_業態].[業態名称]
,店舗メニュー.[ﾒﾆｭｰCD]
,店舗メニュー.[ﾒﾆｭｰ名称]
,店舗メニュー.[販売チャネルCD]
,店舗メニュー.[包材代]
,店舗メニュー.[終了日]
,店舗メニュー.[予約日]
,[M_店舗ﾒﾆｭｰ部門_現].[ﾒﾆｭｰ部門名称]
,店舗メニュー.[発注ﾘｰﾄﾞﾀｲﾑ]
,店舗メニュー.[売価]
,店舗メニュー.[原価]
,店舗メニュー.[原価率]
,店舗メニュー.[消費税区分]
,店舗メニュー.[消費税率区分]
,店舗メニュー.[新予約日]
,店舗メニュー.[新ﾒﾆｭｰ名称]
,CASE WHEN 店舗メニュー.[新ﾒﾆｭｰ部門CD] IS NULL
    THEN [M_店舗ﾒﾆｭｰ部門_新].[ﾒﾆｭｰ部門名称]
    ELSE null
    END AS [新ﾒﾆｭｰ部門名称]
,店舗メニュー.[新発注ﾘｰﾄﾞﾀｲﾑ]
,店舗メニュー.[新売価]
,店舗メニュー.[新原価]
,店舗メニュー.[新原価率]
,店舗メニュー.[新消費税区分]
,店舗メニュー.[新消費税率区分]
 FROM [VM_店舗ﾒﾆｭｰ_項目追加] AS 店舗メニュー WITH(NOLOCK)
 INNER JOIN [M_業態]
 ON  店舗メニュー.[企業CD] = [M_業態].[企業CD]
 AND 店舗メニュー.[業態CD] = [M_業態].[業態CD]
 LEFT JOIN [M_店舗ﾒﾆｭｰ部門] AS [M_店舗ﾒﾆｭｰ部門_現]
 ON  店舗メニュー.[企業CD] = [M_店舗ﾒﾆｭｰ部門_現].[企業CD]
 AND 店舗メニュー.[ﾒﾆｭｰ部門CD] = [M_店舗ﾒﾆｭｰ部門_現].[ﾒﾆｭｰ部門CD]
 LEFT JOIN [M_店舗ﾒﾆｭｰ部門] AS [M_店舗ﾒﾆｭｰ部門_新]
 ON  店舗メニュー.[企業CD] = [M_店舗ﾒﾆｭｰ部門_新].[企業CD]
 AND 店舗メニュー.[新ﾒﾆｭｰ部門CD] = [M_店舗ﾒﾆｭｰ部門_新].[ﾒﾆｭｰ部門CD]
 WHERE 店舗メニュー.[企業CD] = :kigyoCode
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('kigyoCode', $this->getAspitSession()->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        // 「メニュー分類1」に選択値がある場合
        if ($criteria['menuCategory_1'] && $criteria['menuCategory_1'][0] !== '0') {
            $sql .= ' AND EXISTS';
            $sql .= ' (SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH (NOLOCK)';
            $sql .= ' WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = 店舗メニュー.[企業CD]';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = 1';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類CD] IN (:menuCategory_1_001)';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 2)';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[KeyCd] = 店舗メニュー.[業態CD]';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = 店舗メニュー.[ﾒﾆｭｰCD])';
            $parameterList = [];
            foreach ($criteria['menuCategory_1'] as $key => $menuCategory_1) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $parameterList[] = ':menuCategory_1_' . $suffix;
                $parameterInfoList->addIntValue('menuCategory_1_' . $suffix, $menuCategory_1);
            }
            $replace = ' (' . implode(',', $parameterList) . ')';
            $sql = str_replace(' (:menuCategory_1_001)', $replace, $sql);
        }
        // 「メニュー分類1」に選択値がある場合 ここまで

        // 「メニュー分類2」に選択値がある場合
        if ($criteria['menuCategory_2'] && $criteria['menuCategory_2'][0] !== '0') {
            $sql .= ' AND EXISTS';
            $sql .= ' (SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH (NOLOCK)';
            $sql .= ' WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = 店舗メニュー.[企業CD]';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = 2';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類CD] IN (:menuCategory_2_001)';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 2)';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[KeyCd] = 店舗メニュー.[業態CD]';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = 店舗メニュー.[ﾒﾆｭｰCD])';
            $parameterList = [];
            foreach ($criteria['menuCategory_2'] as $key => $menuCategory_1) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $parameterList[] = ':menuCategory_2_' . $suffix;
                $parameterInfoList->addIntValue('menuCategory_2_' . $suffix, $menuCategory_1);
            }
            $replace = ' (' . implode(',', $parameterList) . ')';
            $sql = str_replace(' (:menuCategory_2_001)', $replace, $sql);
        }
        // 「メニュー分類2」に選択値がある場合 ここまで

        //--------------------
        // 基準日
        //--------------------
        if ($criteria['baseDate']) {
            $sql .= ' AND 店舗メニュー.[予約日] <= :baseDate_1';
            $sql .= ' AND 店舗メニュー.[終了日] >= :baseDate_2';
            $parameterInfoList->addStrValue('baseDate_1', $criteria['baseDate']);
            $parameterInfoList->addStrValue('baseDate_2', $criteria['baseDate']);
        }

        //--------------------
        // 店舗
        //--------------------
        if ($criteria['tenpo'] != "0") {
            $sql = "AND 店舗メニュー.[店舗CD] = :tenpoCode";
            $parameterInfoList->addStrValue('tenpoCode', $criteria['tenpo']);
        }

        //--------------------
        // メニューコード
        //--------------------
        $menuCodeList = [];
        switch ($criteria['menuCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND 店舗メニュー.[ﾒﾆｭｰCD] = :menuCodeFrom';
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
                    $sql .= ' AND 店舗メニュー.[ﾒﾆｭｰCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND 店舗メニュー.[ﾒﾆｭｰCD] LIKE :menuCodeLike';
                    $menuCodeLike = $this->formatToForwardMatch($criteria['menuCodeFrom']);
                    $parameterInfoList->addStrValue('menuCodeLike', $menuCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND 店舗メニュー.[ﾒﾆｭｰCD] >= :menuCodeFrom';
                    $parameterInfoList->addIntValue('menuCodeFrom', $criteria['menuCodeFrom']);
                }
                if ($this->notEmpty($criteria['menuCodeTo'])) {
                    $sql .= ' AND 店舗メニュー.[ﾒﾆｭｰCD] <= :menuCodeTo';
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
                    $sqlPartsList = [];
                    foreach ($menuNameList as $key => $name) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $sqlPartsList[] = ' 店舗メニュー.[ﾒﾆｭｰ名称] LIKE :menuName_' . $suffix;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuName_' . $suffix, $name);
                    }
                    $sql .= ' AND (' . implode(' AND ', $sqlPartsList) . ')';
                    break;
                case "1": // いずれかを含む
                    $sqlPartsList = [];
                    foreach ($menuNameList as $key => $name) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $sqlPartsList[] = ' 店舗メニュー.[ﾒﾆｭｰ名称] LIKE :menuName_' . $suffix;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuName_' . $suffix, $name);
                    }
                    $sql .= ' AND (' . implode(' OR ', $sqlPartsList) . ')';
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
                    $sqlPartsList = [];
                    foreach ($menuNameNewList as $key => $name) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $sqlPartsList[] = ' 店舗メニュー.[新ﾒﾆｭｰ名称] LIKE :menuNameNew_' . $suffix;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuNameNew_' . $suffix, $name);
                    }
                    $sql .= ' AND (' . implode(' AND ', $sqlPartsList) . ')';
                    break;
                case "1": // いずれかを含む
                    $sqlPartsList = [];
                    foreach ($menuNameList as $key => $name) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $sqlPartsList[] = ' 店舗メニュー.[新ﾒﾆｭｰ名称] LIKE :menuNameNew_' . $suffix;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuNameNew_' . $suffix, $name);
                    }
                    $sql .= ' AND (' . implode(' OR ', $sqlPartsList) . ')';
                    break;
            }
            $sql .= ' )';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //ページ制御取得
        return $stmt->selectPageDataForVariable($pagingData);
    }
    //endregion
}
