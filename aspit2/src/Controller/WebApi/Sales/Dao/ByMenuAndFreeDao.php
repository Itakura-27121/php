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
 * WebAPI（商品別フリー集計データ(TEC)）のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 25.6.10  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 川﨑
 */
class ByMenuAndFreeDao extends BaseWebApiDao
{

    /**
     * 商品別フリー集計データ(TEC)のリスト取得処理。
     *
     * @param array $requestData リクエストデータ
     * @param int   $offset      オフセット（※0の時、1件目から取得）
     * @param int   $count       最大取得件数
     * @return array 商品別フリー集計データ(TEC)のリスト
     * @throws AspitDatabaseException データベースエラー時
     */
    public function selectList(array $requestData, int $offset, int $count): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD] AS company_code
,[M_企業].[企業名称] AS company_name
,[M_店舗].[業態CD] AS business_category_code
,[M_業態].[業態名称] AS business_category_name
,[M_店舗].[地区CD] AS district_code
,[M_地区].[地区名称] AS district_name
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD] AS store_code
,CASE WHEN [M_店舗詳細].[自社管理店舗CD] = 0 THEN [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD] ELSE [M_店舗詳細].[自社管理店舗CD] END AS original_store_code
,[M_店舗].[店舗名称] AS store_name
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[売上日] AS sales_date
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD] AS menu_group_code
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰ部門CD] AS menu_department_code
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰCD] AS menu_code
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾌﾘｰ1集計CD] AS free_1_aggregate_code
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾌﾘｰ2集計CD] AS free_2_aggregate_code
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾌﾘｰ3集計CD] AS free_3_aggregate_code
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称] AS menu_group_name
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰ部門名称] AS menu_department_name
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰ名称] AS menu_name
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾌﾘｰ1集計名称] AS free_1_aggregate_name
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾌﾘｰ2集計名称] AS free_2_aggregate_name
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾌﾘｰ3集計名称] AS free_3_aggregate_name
,0 AS menu_classification_key_type
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[数量] AS quantity
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[売価] AS selling_price
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[原価] AS cost
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[売価金額] AS selling_price_amount
,[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[原価金額] AS cost_amount
,ISNULL([Z_年月日].[曜日区分], 0) AS day_of_week
,ISNULL([Z_年月日].[休日区分], 0) AS holiday_type
,ISNULL([Z_年月日].[休日前区分], 0) AS pre_holiday_type
 FROM [A_日別ﾒﾆｭｰﾌﾘｰ集計F] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD]
 AND [M_店舗].[店舗CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD]
 INNER JOIN [M_業態] WITH(NOLOCK)
 ON [M_業態].[企業CD] = [M_店舗].[企業CD]
 AND [M_業態].[業態CD] = [M_店舗].[業態CD]
 INNER JOIN [M_地区] WITH(NOLOCK)
 ON [M_地区].[企業CD] = [M_店舗].[企業CD]
 AND [M_地区].[地区CD] = [M_店舗].[地区CD]
 LEFT JOIN [M_店舗詳細] WITH(NOLOCK)
 ON [M_店舗詳細].[企業CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD]
 AND [M_店舗詳細].[店舗CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD]
LEFT JOIN [Z_年月日] WITH(NOLOCK)
 ON [Z_年月日].[年月日] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[売上日]

SQL;
        //with_classification=1の場合のみ取得
        if ($requestData['with_classification'] === '1') {
            //menu_classification_key_typeを取得する
            $sql = str_replace("0 AS menu_classification_key_type", 'CASE WHEN EXISTS (SELECT * FROM [M_店舗ﾒﾆｭｰ] WITH(NOLOCK) WHERE [M_店舗ﾒﾆｭｰ].[企業CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD] AND [M_店舗ﾒﾆｭｰ].[店舗CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD] AND [M_店舗ﾒﾆｭｰ].[ﾒﾆｭｰCD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰCD]) THEN CASE WHEN EXISTS (SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK) WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD] AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰCD] AND [M_ﾒﾆｭｰ分類選択].[KeyCD] = [M_店舗].[業態CD] AND [M_ﾒﾆｭｰ分類選択].[Key区分] = 2 AND NOT EXISTS (SELECT * FROM [M_ﾒﾆｭｰ分類選択] AS TMP WITH(NOLOCK) WHERE TMP.[企業CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD] AND TMP.[ﾒﾆｭｰCD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰCD] AND TMP.[KeyCD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD] AND TMP.[Key区分] = 1 ) ) THEN 2 ELSE 0 END ELSE CASE WHEN EXISTS (SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK) WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD] AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰCD] AND [M_ﾒﾆｭｰ分類選択].[Key区分] = 2 AND NOT EXISTS (SELECT * FROM [M_ﾒﾆｭｰ分類選択] AS TMP WITH(NOLOCK) WHERE TMP.[企業CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD] AND TMP.[ﾒﾆｭｰCD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰCD] AND TMP.[Key区分] = 0 ) ) THEN 2 ELSE 1 END END AS menu_classification_key_type', $sql);
        } else {
            //menu_classification_key_typeを取得しない
            $sql = str_replace(",0 AS menu_classification_key_type", '', $sql);
        }

        //パラメータ情報と条件リストの取得
        /** @var ParameterInfoList $parameterInfoList */
        /** @var string[] $conditionList */
        list($parameterInfoList, $conditionList) = $this->getParameterAndConditionList($requestData);

        $sql .= ' WHERE ' . implode(' AND ', $conditionList);
        $sql .= ' ORDER BY [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[売上日],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰ部門CD],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰCD],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾌﾘｰ1集計CD],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾌﾘｰ2集計CD],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾌﾘｰ3集計CD],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰｸﾞﾙｰﾌﾟ名称],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰ部門名称],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰ名称],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[売価],[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[原価]';
        $sql .= " OFFSET $offset ROWS";
        $sql .= " FETCH NEXT $count ROWS ONLY";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 商品別フリー集計データ(TEC)の件数取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return int 商品別フリー集計データ(TEC)の件数
     * @throws AspitDatabaseException データベースエラー時
     */
    public function selectCount(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*) FROM [A_日別ﾒﾆｭｰﾌﾘｰ集計F] WITH(NOLOCK)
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
        $conditionList[] = $this->getStandardCondition('[A_日別ﾒﾆｭｰﾌﾘｰ集計F]', 'prefix');
        $this->addStandardConditionParam($parameterInfoList, 'prefix');

        //企業CD絞り込み
        if ($this->notEmpty($requestData['company_code'])) {
            $conditionList[] = '[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD] = :companyCode';
            $parameterInfoList->addIntValue('companyCode', $requestData['company_code']);
        }

        //店舗CD絞り込み
        $list = $requestData['store_code'];
        $parameterList = [];
        foreach ($list as $key => $item) {
            if ($item > '') {
                $parameter = 'storeCode_' . str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $item);
            }
        }
        if ($parameterList) {
            $conditionList[] = '[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD] IN (' . implode(',', $parameterList) . ')';
        }

        //企業CD/店舗CD絞り込み
        $list = $requestData['company_store_code'];
        $companyStoreList = [];
        foreach ($list as $key => $item) {
            if ($item > '') {
                $parameterC = 'companyStoreCodeC_' . str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $parameterS = 'companyStoreCodeS_' . str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $companyStoreList[] = "([A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD] = :$parameterC AND [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD] = :$parameterS)";
                $parameterInfoList->addIntValue($parameterC, (int)substr($item, 0, 8));
                $parameterInfoList->addIntValue($parameterS, (int)substr($item, 8, 4));
            }
        }
        if ($companyStoreList) {
            $conditionList[] = '(' . implode(' OR ', $companyStoreList) . ')';
        }

        //[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[売上日]の絞り込み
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
        $conditionList[] = '[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[売上日] BETWEEN :dateFrom AND :dateTo';
        $parameterInfoList->addStrValue('dateFrom', $dataFrom);
        $parameterInfoList->addStrValue('dateTo', $dataTo);

        // メニューグループCD絞り込み
        $list = $requestData['menu_group_code'];
        $parameterList = [];
        foreach ($list as $key => $item) {
            if ($item > '') {
                $parameter = 'menu_group_code_' . str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $item);
            }
        }
        if ($parameterList) {
            $conditionList[] = '[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰｸﾞﾙｰﾌﾟCD] IN (' . implode(', ', $parameterList) . ')';
        }

        // メニュー部門CD絞り込み
        $list = $requestData['menu_department_code'];
        $parameterList = [];
        foreach ($list as $key => $item) {
            if ($item > '') {
                $parameter = 'menu_department_code_' . str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $item);
            }
        }
        if ($parameterList) {
            $conditionList[] = '[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰ部門CD] IN (' . implode(', ', $parameterList) . ')';
        }

        // メニュー分類1CD絞り込み
        $list = $requestData['menu_classification_1_code'];
        $placeholders = [];
        foreach ($list as $key => $item) {
            if ($item > '') {
                $parameter = 'menu_classification_1_code_' . str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $placeholders[] = ":$parameter";
                $parameterInfoList->addIntValue($parameter, $item);
            }
        }
        if ($placeholders) {
            $conditionList[] = "
        EXISTS (
            SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK)
            WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD]
              AND (
                ([M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 2) AND [M_ﾒﾆｭｰ分類選択].[KeyCD] = (SELECT T_SUB.[業態CD] FROM [M_店舗] AS T_SUB WITH(NOLOCK) WHERE T_SUB.[企業CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD] AND T_SUB.[店舗CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD]))
                OR
                ([M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 1) AND [M_ﾒﾆｭｰ分類選択].[KeyCD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD])
              )
              AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰCD]
              AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = 1
              AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類CD] IN (" . implode(', ', $placeholders) . ")
        )";
        }

        // メニュー分類2CD絞り込み
        $list = $requestData['menu_classification_2_code'];
        $placeholders = [];
        foreach ($list as $key => $item) {
            if ($item > '') {
                $parameter = 'menu_classification_2_code_' . str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $placeholders[] = ":$parameter";
                $parameterInfoList->addIntValue($parameter, $item);
            }
        }
        if ($placeholders) {
            $conditionList[] = "
        EXISTS (
            SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK)
            WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD]
              AND (
                ([M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 2) AND [M_ﾒﾆｭｰ分類選択].[KeyCD] = (SELECT T_SUB.[業態CD] FROM [M_店舗] AS T_SUB WITH(NOLOCK) WHERE T_SUB.[企業CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[企業CD] AND T_SUB.[店舗CD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD]))
                OR
                ([M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 1) AND [M_ﾒﾆｭｰ分類選択].[KeyCD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[店舗CD])
              )
              AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = [A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰCD]
              AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = 2
              AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類CD] IN (" . implode(', ', $placeholders) . ")
        )";
        }

        //メニューCD絞り込み
        $list = $requestData['menu_code'];
        $parameterList = [];
        foreach ($list as $key => $item) {
            if ($item > '') {
                $parameter = 'menu_code_' . str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addStrValue($parameter, $item);
            }
        }
        if ($parameterList) {
            $conditionList[] = '[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰCD] IN (' . implode(', ', $parameterList) . ')';
        }

        // メニューCD（前方一致）絞り込み
        if ($requestData['menu_code_forward_match'] != '') {
            $conditionList[] = '[A_日別ﾒﾆｭｰﾌﾘｰ集計F].[ﾒﾆｭｰCD] LIKE :menuCodeForwardMatchLike';
            $parameterInfoList->addStrValue(
                'menuCodeForwardMatchLike',
                $requestData['menu_code_forward_match'] . '%'
            );
        }

        // メニューCD（開始）絞り込み
        if (!empty($requestData['menu_code_from'])) {
            // データベース側で[ﾒﾆｭｰCD]カラムを数値に変換(CAST)してから比較する
            $conditionList[] = 'CAST([A_日別ﾒﾆｭｰF].[ﾒﾆｭｰCD] AS SIGNED) >= :menu_code_from';
            $parameterInfoList->addStrValue('menu_code_from', $requestData['menu_code_from']);
        }

        // メニューCD（終了）絞り込み
        if (!empty($requestData['menu_code_to'])) {
            // データベース側で[ﾒﾆｭｰCD]カラムを数値に変換(CAST)してから比較する
            $conditionList[] = 'CAST([A_日別ﾒﾆｭｰF].[ﾒﾆｭｰCD] AS SIGNED) <= :menu_code_to';
            $parameterInfoList->addStrValue('menu_code_to', $requestData['menu_code_to']);
        }

        //メニュー名称絞り込み
        if ($requestData['menu_name'] != '') {
            $conditionList[] = '[ﾒﾆｭｰ名称] LIKE :menuNameLike';
            $parameterInfoList->addStrValue('menuNameLike', $this->formatToFuzzySearch($requestData['menu_name']));
        }

        return [$parameterInfoList, $conditionList];
    }

    /**
     * メニュー分類情報追加処理。
     *
     * 各データに対して、メニュー分類区分（1 および 2）に該当するメニュー分類情報をデータベースから取得し、
     * それぞれ 'menu_classification_1' および 'menu_classification_2' として追加する処理
     *
     * @param array $list 商品別フリー集計データ(TEC)の配列（各要素は連想配列）
     *                    必須キー: company_code, business_category_code, store_code, menu_code
     * @return array メニュー分類情報が追加された配列
     * @throws AspitDatabaseException データベースエラー時
     */
    function selectAppendMenuClassifications(array $list): array
    {
        foreach ($list as $row) {
            foreach ([1, 2] as $index) {
                $sql = <<<SQL
SELECT
[ﾒﾆｭｰ分類CD] AS code
,[ﾒﾆｭｰ分類名称] AS name
FROM [M_ﾒﾆｭｰ分類] WITH(NOLOCK)
WHERE [企業CD] = :companyCode
AND [ﾒﾆｭｰ分類区分] = $index
AND EXISTS
(SELECT * FROM [M_ﾒﾆｭｰ分類選択] WITH(NOLOCK)
WHERE [M_ﾒﾆｭｰ分類選択].[企業CD] = [M_ﾒﾆｭｰ分類].[企業CD]
AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類CD] = [M_ﾒﾆｭｰ分類].[ﾒﾆｭｰ分類CD]
AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰ分類区分] = [M_ﾒﾆｭｰ分類].[ﾒﾆｭｰ分類区分]
AND (([M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 2) AND [M_ﾒﾆｭｰ分類選択].[KeyCD] = :businessCategoryCode) OR ([M_ﾒﾆｭｰ分類選択].[Key区分] IN (0, 1) AND [M_ﾒﾆｭｰ分類選択].[KeyCD] = :storeCode))
AND [M_ﾒﾆｭｰ分類選択].[ﾒﾆｭｰCD] = :menuCode
)
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('companyCode', $row['company_code']);
                $stmt->bindIntValue('businessCategoryCode', $row['business_category_code']);
                $stmt->bindIntValue('storeCode', $row['store_code']);
                $stmt->bindStrValue('menuCode', $row['menu_code']);

                $row["menu_classification_$index"] = $stmt->selectArrayData();
            }
        }
        return $list;
    }
}
