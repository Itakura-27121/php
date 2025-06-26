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
 * WebAPI（客層時間別集計データ）のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 25.6.9  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 川﨑
 */
class ByMinuteAndCustomerBaseDao extends BaseWebApiDao
{

    /**
     * 客層時間別集計データのリスト取得処理。
     *
     * @param array $requestData リクエストデータ
     * @param int   $offset      オフセット（※0の時、1件目から取得）
     * @param int   $count       最大取得件数
     * @return array 客層時間別集計データのリスト
     * @throws AspitDatabaseException データベースエラー時
     */
    public function selectList(array $requestData, int $offset, int $count): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [A_日別時間別客層2017F].[企業CD] AS company_code
,[M_企業].[企業名称] AS company_name
,[M_店舗].[業態CD] AS business_category_code
,[M_業態].[業態名称] AS business_category_name
,[M_店舗].[地区CD] AS district_code
,[M_地区].[地区名称] AS district_name
,[A_日別時間別客層2017F].[店舗CD] AS store_code
,CASE WHEN [M_店舗詳細].[自社管理店舗CD] = 0 THEN [A_日別時間別客層2017F].[店舗CD] ELSE [M_店舗詳細].[自社管理店舗CD] END AS original_store_code
,[M_店舗].[店舗名称] AS store_name
,[A_日別時間別客層2017F].[売上日] AS sales_date
,[A_日別時間別客層2017F].[時間] AS sales_hour
,[A_日別時間別客層2017F].[分] AS sales_minute
,[A_日別時間別客層2017F].[客層CD] AS customer_base_code
,[M_客層].[客層名称] AS customer_base_name
,[A_日別時間別客層2017F].[O組数] AS number_of_pairs_o
,[A_日別時間別客層2017F].[O客数] AS number_of_customers_o
,[A_日別時間別客層2017F].[O金額] AS amount_of_money_o
,[A_日別時間別客層2017F].[S組数] AS number_of_pairs_s
,[A_日別時間別客層2017F].[S客数] AS number_of_customers_s
,[A_日別時間別客層2017F].[S金額] AS amount_of_money_s
,ISNULL([Z_年月日].[曜日区分], 0) AS day_of_week
,ISNULL([Z_年月日].[休日区分], 0) AS holiday_type
,ISNULL([Z_年月日].[休日前区分], 0) AS pre_holiday_type
 FROM [VA_日別時間別客層2017F_UNION_BK] AS [A_日別時間別客層2017F] WITH(NOLOCK)
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [A_日別時間別客層2017F].[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [A_日別時間別客層2017F].[企業CD]
 AND [M_店舗].[店舗CD] = [A_日別時間別客層2017F].[店舗CD]
 INNER JOIN [M_業態] WITH(NOLOCK)
 ON [M_業態].[企業CD] = [M_店舗].[企業CD]
 AND [M_業態].[業態CD] = [M_店舗].[業態CD]
 INNER JOIN [M_地区] WITH(NOLOCK)
 ON [M_地区].[企業CD] = [M_店舗].[企業CD]
 AND [M_地区].[地区CD] = [M_店舗].[地区CD]
 LEFT JOIN [M_店舗詳細] WITH(NOLOCK)
 ON [M_店舗詳細].[企業CD] = [A_日別時間別客層2017F].[企業CD]
 AND [M_店舗詳細].[店舗CD] = [A_日別時間別客層2017F].[店舗CD]
 LEFT JOIN [Z_年月日] WITH(NOLOCK)
 ON [Z_年月日].[年月日] = [A_日別時間別客層2017F].[売上日]
LEFT JOIN [M_客層] WITH(NOLOCK)
 ON [M_客層].[企業CD] = [A_日別時間別客層2017F].[企業CD]
 AND [M_客層].[客層CD] = [A_日別時間別客層2017F].[客層CD]
SQL;
        //パラメータ情報と条件リストの取得
        /** @var ParameterInfoList $parameterInfoList */
        /** @var string[] $conditionList */
        list($parameterInfoList, $conditionList) = $this->getParameterAndConditionList($requestData);

        $sql .= ' WHERE ' . implode(' AND ', $conditionList);
        $sql .= ' ORDER BY [A_日別時間別客層2017F].[企業CD],[A_日別時間別客層2017F].[店舗CD],[A_日別時間別客層2017F].[売上日],[A_日別時間別客層2017F].[時間],[A_日別時間別客層2017F].[分],[A_日別時間別客層2017F].[客層CD]';
        $sql .= " OFFSET $offset ROWS";
        $sql .= " FETCH NEXT $count ROWS ONLY";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 客層時間別集計データの件数取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return int 客層時間別集計データの件数
     * @throws AspitDatabaseException データベースエラー時
     */
    public function selectCount(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*) FROM [VA_日別時間別客層2017F_UNION_BK] AS [A_日別時間別客層2017F] WITH(NOLOCK)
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
        $conditionList[] = $this->getStandardCondition('[A_日別時間別客層2017F]', 'prefix');
        $this->addStandardConditionParam($parameterInfoList, 'prefix');

        //企業CD絞り込み
        if ($this->notEmpty($requestData['company_code'])) {
            $conditionList[] = '[A_日別時間別客層2017F].[企業CD] = :companyCode';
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
            $conditionList[] = '[A_日別時間別客層2017F].[店舗CD] IN (' . implode(',', $parameterList) . ')';
        }

        //企業CD/店舗CD絞り込み
        $list = $requestData['company_store_code'];
        $companyStoreList = [];
        foreach ($list as $key => $item) {
            if ($item > '') {
                $parameterC = 'companyStoreCodeC_' . str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $parameterS = 'companyStoreCodeS_' . str_pad((string)$key, 4, '0', STR_PAD_LEFT);
                $companyStoreList[] = "([A_日別時間別客層2017F].[企業CD] = :$parameterC AND [A_日別時間別客層2017F].[店舗CD] = :$parameterS)";
                $parameterInfoList->addIntValue($parameterC, (int)substr($item, 0, 8));
                $parameterInfoList->addIntValue($parameterS, (int)substr($item, 8, 4));
            }
        }
        if ($companyStoreList) {
            $conditionList[] = '(' . implode(' OR ', $companyStoreList) . ')';
        }

        //[A_日別時間別客層2017F].[売上日]の絞り込み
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
        $conditionList[] = '[A_日別時間別客層2017F].[売上日] BETWEEN :dateFrom AND :dateTo';
        $parameterInfoList->addStrValue('dateFrom', $dataFrom);
        $parameterInfoList->addStrValue('dateTo', $dataTo);
        return [$parameterInfoList, $conditionList];
    }
}
