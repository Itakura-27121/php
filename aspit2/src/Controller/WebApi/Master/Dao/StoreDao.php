<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Master\Dao;

//インポート
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Controller\WebApi\Dao\BaseWebApiDao;

/**
 * WebAPI（店舗マスタ情報）のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 25.5.16  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 川﨑
 */
class StoreDao extends BaseWebApiDao
{
    //region 店舗マスタ情報の取得メソッド TODO: これ自体はいずれ削除する事
    /**
     * 店舗マスタ情報の取得メソッド。
     *
     * @param string $storeName   店舗名称
     * @param string $companyCode 企業CD
     * @param string $baseDate    閉店起点日
     * @return array 結果データリスト
     * @throws AspitDatabaseException DBエラー
     */
    public function selectStoreData(array $requestData, string $baseDate): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD] AS company_code
,[店舗CD] AS store_code
,[店舗名称] AS store_name
,[店舗カナ名称] AS store_name_katakana
,[業態CD] AS business_category_code
,[地区CD] AS district_code
,[店舗区分] AS store_type
,[FCオーナー企業CD] AS fc_owner_company_code
,[FCザー企業CD] AS franchisor_company_code
  FROM [M_店舗] WITH(NOLOCK)
SQL;
        //パラメータ情報
        $parameterInfoList = new ParameterInfoList();
        //条件リスト
        $conditionList = [];

        //標準絞り込み
        $conditionList[] = $this->getStandardCondition('[M_店舗]', 'prefix', $baseDate);
        $this->addStandardConditionParam($parameterInfoList, 'prefix', $baseDate);

        //企業CD絞り込み
        if ($requestData['company_code'] != '') {
            $conditionList[] = '[企業CD] = :companyCode';
            $parameterInfoList->addStrValue('companyCode', $requestData['company_code']);
        }

        //業態CD絞り込み
        if (!empty($requestData['business_category_code']) && is_array($requestData['business_category_code'])) {
            $businessCategoryCodes = $requestData['business_category_code'];
            $paramList = [];
            for ($i = 0; $i < count($businessCategoryCodes); $i++) {
                $paddedIndex = str_pad((string)$i, 4, '0', STR_PAD_LEFT);
                $paramList[] = ":business_category_code_" . $paddedIndex;
                $parameterInfoList->addStrValue('business_category_code_' . $paddedIndex, $businessCategoryCodes[$i]);
            }
            $conditionList[] = '業態CD IN (' . implode(', ', $paramList) . ')';
        }

        //地区CD絞り込み
        if (!empty($requestData['district_code']) && is_array($requestData['district_code'])) {
            $districtCodes = $requestData['district_code'];
            $paramList = [];
            for ($i = 0; $i < count($districtCodes); $i++) {
                $paddedIndex = str_pad((string)$i, 4, '0', STR_PAD_LEFT);
                $paramList[] = ":district_code_" . $paddedIndex;
                $parameterInfoList->addStrValue('district_code_' . $paddedIndex, $districtCodes[$i]);
            }
            $conditionList[] = '地区CD IN (' . implode(', ', $paramList) . ')';
        }

        //店舗CD絞り込み
        if (!empty($requestData['store_code']) && is_array($requestData['store_code'])) {
            $storeCodes = $requestData['store_code'];
            $paramList = [];
            for ($i = 0; $i < count($storeCodes); $i++) {
                $paddedIndex = str_pad((string)$i, 4, '0', STR_PAD_LEFT);
                $paramList[] = ":store_code_" . $paddedIndex;
                $parameterInfoList->addStrValue('store_code_' . $paddedIndex, $storeCodes[$i]);
            }
            $conditionList[] = '店舗CD IN (' . implode(', ', $paramList) . ')';
        }

        //店舗名称絞り込み
        if ($requestData['store_name'] != '') {
            $conditionList[] = '[店舗名称] LIKE :storeNameLike';
            $parameterInfoList->addStrValue('storeNameLike', $this->formatToFuzzySearch($requestData['store_name']));
        }

        //分析グループCD絞り込み

        //閉店起点日絞り込み


        $sql .= ' WHERE ' . implode(' AND ', $conditionList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    //endregion
}
