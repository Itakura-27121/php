<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Sales\Dao;

//インポート
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Controller\WebApi\Dao\BaseWebApiDao;

/**
 * WebAPI（商品別集計データ）のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 25.5.30  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 川﨑
 */
class ByMenuDao extends BaseWebApiDao
{

    /**
     * 商品別集計データのリスト取得処理。
     *
     * @param array $requestData リクエストデータ
     * @param int   $offset      オフセット（※0の時、1件目から取得）
     * @param int   $count       最大取得件数
     * @return array 商品別集計データのリスト
     * @throws AspitDatabaseException データベースエラー時
     */
    public function selectList(array $requestData, int $offset, int $count): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [A_日別ﾒﾆｭｰF].[企業CD] AS company_code
,[M_企業].[企業名称] AS company_name
,[M_店舗].[業態CD] AS business_category_code
,[M_業態].[業態名称] AS business_category_name
,[M_店舗].[地区CD] AS district_code
,[M_地区].[地区名称] AS district_name
,[A_日別ﾒﾆｭｰF].[店舗CD] AS store_code
,CASE WHEN [M_店舗詳細].[自社管理店舗CD] = 0 THEN [A_日別ﾒﾆｭｰF].[店舗CD] ELSE [M_店舗詳細].[自社管理店舗CD] END AS original_store_code
,[M_店舗].[店舗名称] AS store_name
,[M_部門].[部門CD] AS department_code
,[M_部門].[部門名称] AS department_name
,[A_日別ﾒﾆｭｰF].[売上日] AS sales_date
,[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD] AS menu_group_code
,[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ部門CD] AS menu_department_code
,[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰCD] AS menu_code
,[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称] AS menu_group_name
,[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ部門名称] AS menu_department_name
,[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ名称] AS menu_name
-- ,[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ分類設定区分] AS number_of_discounts
-- ,[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ分類1CD] AS amount_of_discounts
-- ,[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ分類1名称] AS number_of_price_reduction
-- ,[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ分類2CD] AS amount_of_price_reduction
-- ,[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ分類2名称] AS number_of_promotional_coupons
,[A_日別ﾒﾆｭｰF].[数量] AS quantity
,[A_日別ﾒﾆｭｰF].[売価] AS selling_price
,[A_日別ﾒﾆｭｰF].[原価] AS cost
,[A_日別ﾒﾆｭｰF].[売価金額] AS selling_price_amount
,[A_日別ﾒﾆｭｰF].[原価金額] AS cost_amount
,ISNULL([Z_年月日].[曜日区分], 0) AS day_of_week
,ISNULL([Z_年月日].[休日区分], 0) AS holiday_type
,ISNULL([Z_年月日].[休日前区分], 0) AS pre_holiday_type
 FROM [A_日別ﾒﾆｭｰF] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [A_日別ﾒﾆｭｰF].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [A_日別ﾒﾆｭｰF].[企業CD]
 AND [M_店舗].[店舗CD] = [A_日別ﾒﾆｭｰF].[店舗CD]
 INNER JOIN [M_業態] WITH(NOLOCK)
 ON [M_業態].[企業CD] = [M_店舗].[企業CD]
 AND [M_業態].[業態CD] = [M_店舗].[業態CD]
 INNER JOIN [M_地区] WITH(NOLOCK)
 ON [M_地区].[企業CD] = [M_店舗].[企業CD]
 AND [M_地区].[地区CD] = [M_店舗].[地区CD]
 LEFT JOIN [M_店舗詳細] WITH(NOLOCK)
 ON [M_店舗詳細].[企業CD] = [A_日別ﾒﾆｭｰF].[企業CD]
 AND [M_店舗詳細].[店舗CD] = [A_日別ﾒﾆｭｰF].[店舗CD]
LEFT JOIN [M_部門] WITH(NOLOCK)
  ON [M_部門].[企業CD] = [A_日別ﾒﾆｭｰF].[企業CD]
  AND [M_部門].[店舗CD] = [A_日別ﾒﾆｭｰF].[店舗CD]
  AND [M_部門].[部門CD] = [A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ部門CD]
LEFT JOIN [Z_年月日] WITH(NOLOCK)
 ON [Z_年月日].[年月日] = [A_日別ﾒﾆｭｰF].[売上日]

SQL;
        //TODO: with_classification=1の場合の処理は後で対応
        //パラメータ情報と条件リストの取得
        /** @var ParameterInfoList $parameterInfoList */
        /** @var string[] $conditionList */
        list($parameterInfoList, $conditionList) = $this->getParameterAndConditionList($requestData);

        $sql .= ' WHERE ' . implode(' AND ', $conditionList);
        $sql .= ' ORDER BY [A_日別ﾒﾆｭｰF].[企業CD],[A_日別ﾒﾆｭｰF].[店舗CD],[A_日別ﾒﾆｭｰF].[売上日],[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD],[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ部門CD],[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰCD],[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称],[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ部門名称],[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ名称],[A_日別ﾒﾆｭｰF].[売価],[A_日別ﾒﾆｭｰF].[原価]';
        $sql .= " OFFSET $offset ROWS";
        $sql .= " FETCH NEXT $count ROWS ONLY";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 商品別集計データの件数取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return int 商品別集計データの件数
     * @throws AspitDatabaseException データベースエラー時
     */
    public function selectCount(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*) FROM [A_日別ﾒﾆｭｰF] WITH(NOLOCK)
SQL;
        //パラメータ情報と条件リストの取得
        /** @var ParameterInfoList $parameterInfoList */
        /** @var string[] $conditionList */
        list($parameterInfoList, $conditionList) = $this->getParameterAndConditionList($requestData);

        $sql .= ' WHERE ' . implode(' AND ', $conditionList);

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
     * selectList()とselectCount()のパラメータ情報と条件リストの取得処理
     *
     * @param array $requestData リクエストデータ
     * @return array [パラメータ情報, 条件リスト]
     * @throws AspitDatabaseException データベースエラー時
     */
    public function getParameterAndConditionList(array $requestData): array
    {
        //パラメータ情報
        $parameterInfoList = new ParameterInfoList();
        //条件リスト
        $conditionList = [];
        //標準絞り込み
        $conditionList[] = $this->getStandardCondition('[A_日別ﾒﾆｭｰF]', 'prefix');
        $this->addStandardConditionParam($parameterInfoList, 'prefix');

        //企業CD絞り込み
        if ($this->notEmpty($requestData['company_code'])) {
            $conditionList[] = '[A_日別ﾒﾆｭｰF].[企業CD] = :companyCode';
            $parameterInfoList->addIntValue('companyCode', $requestData['company_code']);
        }

        //店舗CD絞り込み
        if ($this->notEmpty($requestData['store_code'])) {
            $list = $requestData['store_code'];
            $parameterList = [];
            for ($idx = 0; $idx < count($list); $idx++) {
                $parameter = 'storeCode_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $list[$idx]);
            }
            $conditionList[] = '[A_日別ﾒﾆｭｰF].[店舗CD] IN (' . implode(',', $parameterList) . ')';
        }

        //企業CD/店舗CD絞り込み
        if ($this->notEmpty($requestData['company_store_code'])) {
            $list = $requestData['company_store_code'];
            $companyStoreList = [];
            for ($idx = 0; $idx < count($list); $idx++) {
                $parameterC = 'companyStoreCodeC_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterS = 'companyStoreCodeS_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $companyStoreList[] = "([A_日別ﾒﾆｭｰF].[企業CD] = :$parameterC AND [A_日別ﾒﾆｭｰF].[店舗CD] = :$parameterS)";
                $parameterInfoList->addIntValue($parameterC, (int)substr($list[$idx], 0, 8));
                $parameterInfoList->addIntValue($parameterS, (int)substr($list[$idx], 8, 4));
            }
            $conditionList[] = '(' . implode(' OR ', $companyStoreList) . ')';
        }

        //[A_日別ﾒﾆｭｰF].[売上日]の絞り込み
        $dataFrom = '0000/00/00';
        $dataTo = '9999/99/99';
        if ($this->notEmpty($requestData['fiscal_year_from']) ||
            $this->notEmpty($requestData['fiscal_year_to']) ||
            $this->notEmpty($requestData['fiscal_month_from']) ||
            $this->notEmpty($requestData['fiscal_month_to'])) {
            $kigyoCode = $this->getAspitWebApiAccessData()->comCode();
            list($shimeMonth, $shimeDay, $nendoFlag, $getsudoFlag) = $this->selectNendoGetsudoParams($kigyoCode);
            if ($this->notEmpty($requestData['fiscal_year_from'])) {
                $nendoDate = $this->getNendoDateByNendo($requestData['fiscal_year_from'], $shimeMonth, $shimeDay, $nendoFlag, $getsudoFlag);
                if ($dataFrom < $nendoDate['from']) {
                    $dataFrom = $nendoDate['from'];
                }
            }
            if ($this->notEmpty($requestData['fiscal_year_to'])) {
                $nendoDate = $this->getNendoDateByNendo($requestData['fiscal_year_to'], $shimeMonth, $shimeDay, $nendoFlag, $getsudoFlag);
                if ($dataTo > $nendoDate['to']) {
                    $dataTo = $nendoDate['to'];
                }
            }
            if ($this->notEmpty($requestData['fiscal_month_from'])) {
                $getsudoDate = $this->getGetsudoDate($requestData['fiscal_month_from'], $shimeDay, $getsudoFlag);
                if ($dataFrom < $getsudoDate['from']) {
                    $dataFrom = $getsudoDate['from'];
                }
            }
            if ($this->notEmpty($requestData['fiscal_month_to'])) {
                $getsudoDate = $this->getGetsudoDate($requestData['fiscal_month_to'], $shimeDay, $getsudoFlag);
                if ($dataTo > $getsudoDate['to']) {
                    $dataTo = $getsudoDate['to'];
                }
            }
        }
        if ($this->notEmpty($requestData['date_from'])) {
            if ($dataFrom < $requestData['date_from']) {
                $dataFrom = $requestData['date_from'];
            }
        }
        if ($this->notEmpty($requestData['date_to'])) {
            if ($dataTo > $requestData['date_to']) {
                $dataTo = $requestData['date_to'];
            }
        }
        $conditionList[] = '[A_日別ﾒﾆｭｰF].[売上日] BETWEEN :dateFrom AND :dateTo';
        $parameterInfoList->addStrValue('dateFrom', $dataFrom);
        $parameterInfoList->addStrValue('dateTo', $dataTo);

        //メニューグループCD絞り込み
        if (!empty($requestData['menu_group_code']) && is_array($requestData['menu_group_code'])) {
            $businessCategoryCodes = $requestData['menu_group_code'];
            $paramList = [];
            for ($i = 0; $i < count($businessCategoryCodes); $i++) {
                $paddedIndex = str_pad((string)$i, 4, '0', STR_PAD_LEFT);
                $paramName = 'menu_group_code' . $paddedIndex;
                $paramList[] = ':' . $paramName;
                $parameterInfoList->addIntValue($paramName, $businessCategoryCodes[$i]);
            }
            $conditionList[] = '[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD] IN (' . implode(', ', $paramList) . ')';
        }
        //メニュー部門CD絞り込み
        if (!empty($requestData['menu_department_code']) && is_array($requestData['menu_department_code'])) {
            $businessCategoryCodes = $requestData['menu_department_code'];
            $paramList = [];
            for ($i = 0; $i < count($businessCategoryCodes); $i++) {
                $paddedIndex = str_pad((string)$i, 4, '0', STR_PAD_LEFT);
                $paramName = 'menu_department_code' . $paddedIndex;
                $paramList[] = ':' . $paramName;
                $parameterInfoList->addIntValue($paramName, $businessCategoryCodes[$i]);
            }
            $conditionList[] = '[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰ部門CD] IN (' . implode(', ', $paramList) . ')';
        }
        //メニュー分類1CD絞り込み
        if (!empty($requestData['menu_classification_1_code']) && is_array($requestData['menu_classification_1_code'])) {
            $analysisGroupCodes = $requestData['menu_classification_1_code'];
            $placeholders = [];
            foreach ($analysisGroupCodes as $index => $code) {
                $key = "menu_classification_1_code_$index";
                $placeholders[] = ":$key";
                $parameterInfoList->addIntValue($key, $code);
            }
            $conditionList[] = "
        EXISTS (
            SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK)
            WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = [A_日別ﾒﾆｭｰF].[企業CD]
              AND (
                ([M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 2) AND [M_ﾒﾆｭｰ分類選択].[KeyCD] = [A_日別ﾒﾆｭｰF].[業態CD])
                OR
                ([M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 1) AND [M_ﾒﾆｭｰ分類選択].[KeyCD] = [A_日別ﾒﾆｭｰF].[店舗CD])
              )
              AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = [A_日別ﾒﾆｭｰF].[ﾒﾆｭｰCD]
              AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = 1
              AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類CD] IN (" . implode(', ', $placeholders) . ")
        )";
        }

        //メニュー分類2CD絞り込み
        if (!empty($requestData['menu_classification_2_code']) && is_array($requestData['menu_classification_2_code'])) {
            $analysisGroupCodes = $requestData['menu_classification_2_code'];
            $placeholders = [];
            foreach ($analysisGroupCodes as $index => $code) {
                $key = "menu_classification_2_code_$index";
                $placeholders[] = ":$key";
                $parameterInfoList->addIntValue($key, $code);
            }
            $conditionList[] = "
        EXISTS (
            SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK)
            WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = [A_日別ﾒﾆｭｰF].[企業CD]
              AND (
                ([M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 2) AND [M_ﾒﾆｭｰ分類選択].[KeyCD] = [A_日別ﾒﾆｭｰF].[業態CD])
                OR
                ([M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 1) AND [M_ﾒﾆｭｰ分類選択].[KeyCD] = [A_日別ﾒﾆｭｰF].[店舗CD])
              )
              AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = [A_日別ﾒﾆｭｰF].[ﾒﾆｭｰCD]
              AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = 2
              AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類CD] IN (" . implode(', ', $placeholders) . ")
        )";
        }

        //メニューCD絞り込み
        if (!empty($requestData['menu_code']) && is_array($requestData['menu_code'])) {
            $menuCodes = $requestData['menu_code'];
            $paramList = [];

            for ($i = 0; $i < count($menuCodes); $i++) {
                $paddedIndex = str_pad((string)$i, 4, '0', STR_PAD_LEFT);
                $paramName = 'menu_code' . $paddedIndex;
                $paramList[] = ':' . $paramName;
                $parameterInfoList->addStrValue($paramName, $menuCodes[$i]);
            }

            if (!empty($paramList)) {
                $conditionList[] = '[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰCD] IN (' . implode(', ', $paramList) . ')';
            }
        }

        // メニューCD（前方一致）絞り込み
        if (!empty($requestData['menu_code_forward_match'])) {
            $paramName = 'menu_code_forward_match';
            $parameterInfoList->addStrValue($paramName, formatToForwardMatch($requestData['menu_code_forward_match']));
            $conditionList[] = '[A_日別ﾒﾆｭｰF].[ﾒﾆｭｰCD] LIKE :' . $paramName;
        }

        // 『メニューCD（開始）』≦ [A_日別ﾒﾆｭｰF].[ﾒﾆｭｰCD]≦『メニューCD（終了）』絞り込み
        if (!empty($requestData['menu_code_from']) && !empty($requestData['menu_code_to'])) {
            $paramNameFrom = 'menu_code_from';
            $paramNameTo = 'menu_code_to';
            // パラメータ登録
            $parameterInfoList->addStrValue($paramNameFrom, $requestData['menu_code_from']);
            $parameterInfoList->addStrValue($paramNameTo, $requestData['menu_code_to']);
            // 範囲条件追加
            $conditionList[] = '[A_日別ﾒﾆｭｰF].[メニューCD] >= :' . $paramNameFrom;
            $conditionList[] = '[A_日別ﾒﾆｭｰF].[メニューCD] <= :' . $paramNameTo;
        }


        //メニュー名称絞り込み
        if ($requestData['menu_name'] != '') {
            $conditionList[] = '[ﾒﾆｭｰ名称] LIKE :menuNameLike';
            $parameterInfoList->addStrValue('menuNameLike', $this->formatToFuzzySearch($requestData['menu_name']));
        }

        //TODOメニュー分類付加するか否か


        return [$parameterInfoList, $conditionList];

        /**
         * 前方一致検索用に文字列を整形する（末尾に % を付ける）
         *
         * @param string $value
         * @return string
         */
        function formatToForwardMatch(string $value): string
        {
            return $value . '%';
        }
    }


}
