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
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「店舗メニューマスタ」画面のDAOクラス。
 *
 *
 * @category DataAccessObject
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 * @version  Rev 24.6.28  V2A9-492 メニューマスタ画面統合と原価小数点対応（s-1223） by 伊藤
 */
class Tmf570Dao extends BaseAspitFoodDao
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
     * 店舗メニュー部門マスタの存在チェック。
     *
     * @return bool true:存在する false:存在しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistTenpoMenuBumonMasterData(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_店舗ﾒﾆｭｰ部門] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }

    /**
     * 店舗リストの存在チェック処理。
     *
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

    /**
     * メニュー分類の取得処理。
     *
     * @param int $menuKubun [ﾒﾆｭｰ分類区分]
     * @return array メニュー分類のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMenuBunruiList(int $menuKubun): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [ﾒﾆｭｰ分類CD]
    , [ﾒﾆｭｰ分類名称]
FROM
    [M_ﾒﾆｭｰ分類] WITH(NOLOCK)
WHERE
    [企業CD] = :kigyoCode
    AND [ﾒﾆｭｰ分類区分] = :bunruiKubun
ORDER BY
    [ﾒﾆｭｰ分類CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('bunruiKubun', $menuKubun);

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
,メニュー.[店舗CD]
,[M_店舗].[店舗名称]
,メニュー.[ﾒﾆｭｰCD]
,メニュー.[ﾒﾆｭｰ名称]
,メニュー.[販売チャネルCD]
,メニュー.[包材代]
,NULLIF(メニュー.[終了日], '9999/99/99') AS [終了日]
,NULLIF(メニュー.[予約日], '0000/00/00') AS [予約日]
,IsNull([M_ﾒﾆｭｰ部門_現].[ﾒﾆｭｰ部門名称], '') AS [メニュー部門名称]
,メニュー.[発注ﾘｰﾄﾞﾀｲﾑ]
,メニュー.[売価]
,CASE [M_企業修正].[ﾒﾆｭｰ原価小数入力ﾌﾗｸﾞ]
    WHEN 1 THEN CONVERT(VARCHAR, ROUND(メニュー.[原価], 2, 1))
    ELSE CONVERT(VARCHAR, FLOOR(メニュー.[原価]))
    END AS [原価]
,CONVERT(VARCHAR, ROUND(メニュー.[原価率], 2)) AS [原価率]
,CASE メニュー.[消費税区分]
    WHEN 0 THEN '外税'
    WHEN 1 THEN '内税'
    ELSE '非課税'
    END AS [消費税区分]
,CASE メニュー.[消費税率区分]
    WHEN 0 THEN '軽減税率'
    ELSE '標準税率'
    END AS [消費税率区分]
,CASE WHEN メニュー.[新予約日] = '9999/99/99'
      THEN ''
      ELSE メニュー.[新予約日]
      END AS [新予約日]
,CASE WHEN メニュー.[新予約日] = '9999/99/99'
      THEN ''
      ELSE メニュー.[新ﾒﾆｭｰ名称]
      END AS [新ﾒﾆｭｰ名称]
,CASE WHEN メニュー.[新予約日] = '9999/99/99'
      THEN ''
      ELSE IsNull([M_ﾒﾆｭｰ部門_新].[ﾒﾆｭｰ部門名称], '')
      END AS [新メニュー部門名称]
,CASE WHEN メニュー.[新予約日] = '9999/99/99'
      THEN NULL
      ELSE メニュー.[新発注ﾘｰﾄﾞﾀｲﾑ]
      END AS [新発注ﾘｰﾄﾞﾀｲﾑ]
,CASE WHEN メニュー.[新予約日] = '9999/99/99'
      THEN NULL
      ELSE メニュー.[新売価]
      END AS [新売価]
,CASE WHEN メニュー.[新予約日] = '9999/99/99'
      THEN NULL
      ELSE CASE [M_企業修正].[ﾒﾆｭｰ原価小数入力ﾌﾗｸﾞ]
           WHEN 1 THEN CONVERT(VARCHAR, ROUND(メニュー.[新原価], 2, 1))
           ELSE CONVERT(VARCHAR, FLOOR(メニュー.[新原価]))
           END
      END AS [新原価]
,CASE WHEN メニュー.[新予約日] = '9999/99/99'
      THEN NULL
      ELSE CONVERT(VARCHAR, ROUND(メニュー.[新原価率], 2))
      END AS [新原価率]
,CASE WHEN メニュー.[新予約日] = '9999/99/99'
      THEN ''
      ELSE IsNull(CASE メニュー.[新消費税区分]
                      WHEN 0 THEN '外税'
                      WHEN 1 THEN '内税'
                      WHEN 2 THEN '非課税'
                      END, '')
      END AS [新消費税区分]
,CASE WHEN メニュー.[新予約日] = '9999/99/99'
      THEN ''
      ELSE IsNull(CASE メニュー.[新消費税率区分]
                      WHEN 0 THEN '軽減税率'
                      WHEN 1 THEN '標準税率'
                      END, '')
      END AS [新消費税率区分]
,[M_企業修正].[ﾒﾆｭｰ原価小数入力ﾌﾗｸﾞ]
,[M_業態].[業態CD]
,メニュー.[ﾒﾆｭｰ部門CD]
 FROM [VM_店舗ﾒﾆｭｰ_項目追加] AS メニュー WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON メニュー.[企業CD] = [M_店舗].[企業CD]
 AND メニュー.[店舗CD] = [M_店舗].[店舗CD]
 AND [M_店舗].[店舗区分] = 0
 INNER JOIN [M_業態] WITH(NOLOCK)
 ON メニュー.[企業CD] = [M_業態].[企業CD]
 AND メニュー.[業態CD] = [M_業態].[業態CD]
 LEFT JOIN [M_店舗ﾒﾆｭｰ部門] AS [M_ﾒﾆｭｰ部門_現] WITH(NOLOCK)
 ON メニュー.[企業CD] = [M_ﾒﾆｭｰ部門_現].[企業CD]
 AND メニュー.[店舗CD] = [M_ﾒﾆｭｰ部門_現].[店舗CD]
 AND メニュー.[ﾒﾆｭｰ部門CD] = [M_ﾒﾆｭｰ部門_現].[ﾒﾆｭｰ部門CD]
 LEFT JOIN [M_店舗ﾒﾆｭｰ部門] AS [M_ﾒﾆｭｰ部門_新] WITH(NOLOCK)
 ON メニュー.[企業CD] = [M_ﾒﾆｭｰ部門_新].[企業CD]
 AND メニュー.[店舗CD] = [M_ﾒﾆｭｰ部門_新].[店舗CD]
 AND メニュー.[新ﾒﾆｭｰ部門CD] = [M_ﾒﾆｭｰ部門_新].[ﾒﾆｭｰ部門CD]
 LEFT JOIN [M_企業修正] WITH(NOLOCK)
 ON メニュー.[企業CD] = [M_企業修正].[企業CD]
WHERE メニュー.[企業CD] = :kigyoCode
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('kigyoCode', $this->getAspitSession()->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        // 「メニュー分類1」に選択値がある場合
        if ($criteria['menuBunrui_1'] && $criteria['menuBunrui_1'][0] !== '0') {
            $sql .= ' AND EXISTS';
            $sql .= ' (SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK)';
            $sql .= ' WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = メニュー.[企業CD]';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = 1';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類CD] IN (:menuBunrui_1_001)';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = メニュー.[ﾒﾆｭｰCD]';
            $sql .= ' AND';
            $sql .= '  (';
            $sql .= '    ([M_ﾒﾆｭｰ分類選択].[Key区分] = 1 AND [M_ﾒﾆｭｰ分類選択].[KeyCd] = メニュー.[店舗CD])';
            $sql .= '  OR';
            $sql .= '    ([M_ﾒﾆｭｰ分類選択].[Key区分] = 2 AND [M_ﾒﾆｭｰ分類選択].[KeyCd] = メニュー.[業態CD])';
            $sql .= '  )';
            $sql .= ' )';
            $parameterList = [];
            foreach ($criteria['menuBunrui_1'] as $key => $menuBunrui_1) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $parameterList[] = ':menuBunrui_1_' . $suffix;
                $parameterInfoList->addIntValue('menuBunrui_1_' . $suffix, $menuBunrui_1);
            }
            $replace = ' (' . implode(',', $parameterList) . ')';
            $sql = str_replace(' (:menuBunrui_1_001)', $replace, $sql);
        }
        // 「メニュー分類1」に選択値がある場合 ここまで

        // 「メニュー分類2」に選択値がある場合
        if ($criteria['menuBunrui_2'] && $criteria['menuBunrui_2'][0] !== '0') {
            $sql .= ' AND EXISTS';
            $sql .= ' (SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK)';
            $sql .= ' WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = メニュー.[企業CD]';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = 2';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類CD] IN (:menuBunrui_2_001)';
            $sql .= ' AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = メニュー.[ﾒﾆｭｰCD]';
            $sql .= ' AND';
            $sql .= '  (';
            $sql .= '    ([M_ﾒﾆｭｰ分類選択].[Key区分] = 1 AND [M_ﾒﾆｭｰ分類選択].[KeyCd] = メニュー.[店舗CD])';
            $sql .= '  OR';
            $sql .= '    ([M_ﾒﾆｭｰ分類選択].[Key区分] = 2 AND [M_ﾒﾆｭｰ分類選択].[KeyCd] = メニュー.[業態CD])';
            $sql .= '  )';
            $sql .= ' )';
            $parameterList = [];
            foreach ($criteria['menuBunrui_2'] as $key => $menuBunrui_1) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $parameterList[] = ':menuBunrui_2_' . $suffix;
                $parameterInfoList->addIntValue('menuBunrui_2_' . $suffix, $menuBunrui_1);
            }
            $replace = ' (' . implode(',', $parameterList) . ')';
            $sql = str_replace(' (:menuBunrui_2_001)', $replace, $sql);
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
        // 店舗
        //--------------------
        if ($criteria['tenpo'] != "0") {
            $sql .= " AND メニュー.[店舗CD] = :tenpoCode";
            $parameterInfoList->addStrValue('tenpoCode', $criteria['tenpo']);
        }

        //--------------------
        // メニューコード
        //--------------------
        $menuCodeList = [];
        switch ($criteria['menuCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['menuCodeFrom'])) {
                    $sql .= ' AND メニュー.[メニューCD] = :menuCodeFrom';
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
                    $parameterInfoList->addStrValue('menuCodeFrom', $criteria['menuCodeFrom']);
                }
                if ($this->notEmpty($criteria['menuCodeTo'])) {
                    $sql .= ' AND メニュー.[メニューCD] <= :menuCodeTo';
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
            switch ($criteria['menuNameMethod']) {
                case "1": // 全て含む
                    $sqlPartsList = [];
                    foreach ($menuNameList as $key => $name) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $sqlPartsList[] = ' メニュー.[ﾒﾆｭｰ名称] LIKE :menuName_' . $suffix;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuName_' . $suffix, $name);
                    }
                    $sql .= ' AND (' . implode(' AND ', $sqlPartsList) . ')';
                    break;
                case "2": // いずれかを含む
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
        }

        //--------------------
        // 新メニュー名称
        //--------------------
        //改行・全角空白を半角空白に変換後、半角空白で分割
        $menuNameNewList = array_filter(explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['menuNameNew'])))), function ($var) {
            return $this->notEmpty($var);
        });
        if ($menuNameNewList) {
            switch ($criteria['menuNameNewMethod']) {
                case "1": // 全て含む
                    $sqlPartsList = [];
                    foreach ($menuNameNewList as $key => $name) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $sqlPartsList[] = ' メニュー.[新ﾒﾆｭｰ名称] LIKE :menuNameNew_' . $suffix;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuNameNew_' . $suffix, $name);
                    }
                    $sql .= ' AND (' . implode(' AND ', $sqlPartsList) . ')';
                    break;
                case "2": // いずれかを含む
                    $sqlPartsList = [];
                    foreach ($menuNameNewList as $key => $name) {
                        $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                        $sqlPartsList[] = ' メニュー.[新ﾒﾆｭｰ名称] LIKE :menuNameNew_' . $suffix;
                        $name = $this->formatToFuzzySearch($name);
                        $parameterInfoList->addStrValue('menuNameNew_' . $suffix, $name);
                    }
                    $sql .= ' AND (' . implode(' OR ', $sqlPartsList) . ')';
                    break;
            }
        }

        $sql .= ' ORDER BY メニュー.[店舗CD], メニュー.[ﾒﾆｭｰCD]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //ページ制御取得
        return $stmt->selectPageDataForVariable($pagingData);
    }
    //endregion
}
