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
 * 「メニューマスタ」画面のDAOクラス。
 *
 *
 * @category DataAccessObject
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 */
class Tmf300Dao extends BaseAspitFoodDao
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
     * 業態マスタの存在チェック。
     *
     * @return bool true:存在する false:存在しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistGyotaiMasterData(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_業態] WITH (NOLOCK)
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
 メニュー.[企業CD]
,メニュー.[業態CD]
,[M_業態].[業態名称]
,メニュー.[メニューCD]
,メニュー.[メニュー名称]
,メニュー.[販売チャネルCD] AS [販売チャネルCD]
,メニュー.[包材代]
,メニュー.[終了日]
,メニュー.[予約日] AS [予約日]
,CASE WHEN メニュー.[メニュー部門CD] IS NULL
    THEN [M_ﾒﾆｭｰ部門_現].[メニュー部門名称]
    ELSE null
    END as [メニュー部門名称]
,メニュー.[発注リードタイム]
,メニュー.[売価]
,メニュー.[原価]
,メニュー.[原価率]
,メニュー.[ABC区分]
,メニュー.[消費税区分]
,メニュー.[消費税率区分]
,メニュー.[新予約日] AS [新予約日]
,メニュー.[新メニュー名称]
,CASE WHEN メニュー.[新メニュー部門CD] IS NULL
    THEN [M_ﾒﾆｭｰ部門_新].[メニュー部門名称]
    ELSE null
    END as [新メニュー部門名称]
,メニュー.[新発注リードタイム]
,メニュー.[新売価]
,メニュー.[新原価]
,メニュー.[新原価率]
,メニュー.[新ABC区分]
,メニュー.[新消費税区分]
,メニュー.[新消費税率区分]
 FROM [VM_ﾒﾆｭｰ_項目追加] AS メニュー WITH(NOLOCK)
 INNER JOIN [M_業態]
 ON メニュー.[企業CD] = [M_業態].[企業CD]
 AND メニュー.[業態CD] = [M_業態].[業態CD]
 LEFT JOIN [M_ﾒﾆｭｰ部門] AS [M_ﾒﾆｭｰ部門_現]
 ON メニュー.[企業CD] = [M_ﾒﾆｭｰ部門_現].[企業CD]
 AND メニュー.[業態CD] = [M_ﾒﾆｭｰ部門_現].[業態CD]
 AND メニュー.[ﾒﾆｭｰ部門CD] = [M_ﾒﾆｭｰ部門_現].[ﾒﾆｭｰ部門CD]
 LEFT JOIN [M_ﾒﾆｭｰ部門] AS [M_ﾒﾆｭｰ部門_新]
 ON メニュー.[企業CD] = [M_ﾒﾆｭｰ部門_新].[企業CD]
 AND メニュー.[業態CD] = [M_ﾒﾆｭｰ部門_新].[業態CD]
 AND メニュー.[新ﾒﾆｭｰ部門CD] = [M_ﾒﾆｭｰ部門_新].[ﾒﾆｭｰ部門CD]
WHERE メニュー.[企業CD] = :kigyoCode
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
            $sql .= ' WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = メニュー.[企業CD]';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = 1';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類CD] IN (:menuCaregory_1_001)';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 2)';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[KeyCd] = メニュー.[業態CD]';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = メニュー.[ﾒﾆｭｰCD])';
            $parameterList = [];
            foreach ($criteria['menuCategory_1'] as $key => $menuCategory_1) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $parameterList[] = ':menuCategory_1_' . $suffix;
                $parameterInfoList->addIntValue('menuCategory_1_' . $suffix, $menuCategory_1);
            }
            $replace = ' (' . implode(',', $parameterList) . ')';
            $sql = str_replace(' (:menuCaregory_1_001)', $replace, $sql);
        }
        // 「メニュー分類1」に選択値がある場合 ここまで

        // 「メニュー分類2」に選択値がある場合
        if ($criteria['menuCategory_2'] && $criteria['menuCategory_2'][0] !== '0') {
            $sql .= ' AND EXISTS';
            $sql .= ' (SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH (NOLOCK)';
            $sql .= ' WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = メニュー.[企業CD]';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = 2';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類CD] IN (:menuCaregory_2_001)';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 2)';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[KeyCd] = メニュー.[業態CD]';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = メニュー.[ﾒﾆｭｰCD])';
            $parameterList = [];
            foreach ($criteria['menuCategory_2'] as $key => $menuCategory_1) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $parameterList[] = ':menuCategory_2_' . $suffix;
                $parameterInfoList->addIntValue('menuCategory_2_' . $suffix, $menuCategory_1);
            }
            $replace = ' (' . implode(',', $parameterList) . ')';
            $sql = str_replace(' (:menuCaregory_2_001)', $replace, $sql);
        }
        // 「メニュー分類2」に選択値がある場合 ここまで

        //--------------------
        // 基準日
        //--------------------
        if ($criteria['baseDate']) {
            $sql .= ' AND メニュー.[予約日] <= :baseDate_1';
            $sql .= ' AND メニュー.[終了日] >= :baseDate_2';
            $parameterInfoList->addStrValue('baseDate_1', $criteria['baseDate']);
            $parameterInfoList->addStrValue('baseDate_2', $criteria['baseDate']);
        }

        //--------------------
        // 業態
        //--------------------
        if ($criteria['gyotai'] != "0") {
            $sql .= " AND メニュー.[業態CD] = :gyotaiCode";
            $parameterInfoList->addStrValue('gyotaiCode', $criteria['gyotai']);
        }

        //--------------------
        // メニューコード
        //--------------------
        $menuCodeList = [];
        switch ($criteria['menuCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND メニュー.[メニューCD] = :menuCodeFrom';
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
                    $sql .= ' AND メニュー.[メニューCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND メニュー.[メニューCD] LIKE :menuCodeLike';
                    $menuCodeLike = $this->formatToForwardMatch($criteria['menuCodeFrom']);
                    $parameterInfoList->addStrValue('menuCodeLike', $menuCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND メニュー.[メニューCD] >= :menuCodeFrom';
                    $parameterInfoList->addIntValue('menuCodeFrom', $criteria['menuCodeFrom']);
                }
                if ($this->notEmpty($criteria['menuCodeTo'])) {
                    $sql .= ' AND メニュー.[メニューCD] <= :menuCodeTo';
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
                        $sqlPartsList[] = ' メニュー.[ﾒﾆｭｰ名称] LIKE :menuName_' . $suffix;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuName_' . $suffix, $name);
                    }
                    $sql .= ' AND (' . implode(' AND ', $sqlPartsList) . ')';
                    break;
                case "1": // いずれかを含む
                    $sqlPartsList = [];
                    foreach ($menuNameList as $key => $name) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $sqlPartsList[] = ' メニュー.[ﾒﾆｭｰ名称] LIKE :menuName_' . $suffix;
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
                        $sqlPartsList[] = ' メニュー.[新ﾒﾆｭｰ名称] LIKE :menuNameNew_' . $suffix;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuNameNew_' . $suffix, $name);
                    }
                    $sql .= ' AND (' . implode(' AND ', $sqlPartsList) . ')';
                    break;
                case "1": // いずれかを含む
                    $sqlPartsList = [];
                    foreach ($menuNameList as $key => $name) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $sqlPartsList[] = ' メニュー.[新ﾒﾆｭｰ名称] LIKE :menuNameNew_' . $suffix;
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
