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
    //region 店舗マスタ情報のリスト取得メソッド
    /**
     * 店舗マスタ情報のリスト取得メソッド。
     * @param array  $requestData 検索条件を格納した連想配列(企業CD,業態CD,地区CD,店舗CD店舗名称,分析グループCD)
     * @param string $baseDate    閉店起点日
     * @return array 結果データリスト
     * @throws AspitDatabaseException DBエラー
     */
    public function selectStoreList(array $requestData, string $baseDate): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD] AS company_code
,[店舗CD] AS store_code
,[店舗名称] AS store_name
,[店舗ｶﾅ名称] AS store_name_katakana
,[業態CD] AS business_category_code
,[地区CD] AS district_code
,[店舗区分] AS store_type
,[FCｵｰﾅｰ企業CD] AS fc_owner_company_code
,[FCｻﾞｰ企業CD] AS franchisor_company_code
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
            $parameterInfoList->addIntValue('companyCode', $requestData['company_code']);
        }

        // 業態CD絞り込み
        if (!empty($requestData['business_category_code']) && is_array($requestData['business_category_code'])) {
            $businessCategoryCodes = $requestData['business_category_code'];
            $paramList = [];
            for ($i = 0; $i < count($businessCategoryCodes); $i++) {
                $paddedIndex = str_pad((string)$i, 4, '0', STR_PAD_LEFT);
                $paramName = 'business_category_code_' . $paddedIndex;
                $paramList[] = ':' . $paramName;
                $parameterInfoList->addIntValue($paramName, $businessCategoryCodes[$i]);
            }
            $conditionList[] = '[M_店舗].[業態CD] IN (' . implode(', ', $paramList) . ')';
        }

        // 地区CD絞り込み
        if (!empty($requestData['district_code']) && is_array($requestData['district_code'])) {
            $districtCodes = $requestData['district_code'];
            $paramList = [];
            for ($i = 0; $i < count($districtCodes); $i++) {
                $paddedIndex = str_pad((string)$i, 4, '0', STR_PAD_LEFT);
                $paramName = 'district_code_' . $paddedIndex;
                $paramList[] = ':' . $paramName;
                $parameterInfoList->addIntValue($paramName, $districtCodes[$i]);
            }
            $conditionList[] = '[M_店舗].[地区CD] IN (' . implode(', ', $paramList) . ')';
        }

        // 店舗CD絞り込み
        if (!empty($requestData['store_code']) && is_array($requestData['store_code'])) {
            $storeCodes = $requestData['store_code'];
            $paramList = [];
            for ($i = 0; $i < count($storeCodes); $i++) {
                $paddedIndex = str_pad((string)$i, 4, '0', STR_PAD_LEFT);
                $paramName = 'store_code_' . $paddedIndex;
                $paramList[] = ':' . $paramName;
                $parameterInfoList->addIntValue($paramName, $storeCodes[$i]);
            }
            $conditionList[] = '[M_店舗].[店舗CD] IN (' . implode(', ', $paramList) . ')';
        }

        //店舗名称絞り込み
        if ($requestData['store_name'] != '') {
            $conditionList[] = '[店舗名称] LIKE :storeNameLike';
            $parameterInfoList->addStrValue('storeNameLike', $this->formatToFuzzySearch($requestData['store_name']));
        }

        //分析グループCD絞り込み
        if (!empty($requestData['analysis_group_code']) && is_array($requestData['analysis_group_code'])) {
            $analysisGroupCodes = $requestData['analysis_group_code'];
            $placeholders = [];
            foreach ($analysisGroupCodes as $index => $code) {
                $key = "analysis_group_code_$index";
                $placeholders[] = ":$key";
                $parameterInfoList->addIntValue($key, $code);
            }
            // SQL条件に追加
            $conditionList[] = "
        EXISTS
          (SELECT * FROM [MT_分析ｸﾞﾙｰﾌﾟ設定] WITH(NOLOCK)
             WHERE [MT_分析ｸﾞﾙｰﾌﾟ設定].[企業CD] = [M_店舗].[企業CD]
             AND [MT_分析ｸﾞﾙｰﾌﾟ設定].[店舗CD] = [M_店舗].[店舗CD]
             AND [MT_分析ｸﾞﾙｰﾌﾟ設定].[分析ｸﾞﾙｰﾌﾟCD] IN (" . implode(', ', $placeholders) . ")
             AND EXISTS
                (SELECT * FROM [MT_分析ｸﾞﾙｰﾌﾟ] WITH(NOLOCK)
                          WHERE [MT_分析ｸﾞﾙｰﾌﾟ].[企業CD] = [MT_分析ｸﾞﾙｰﾌﾟ設定].[企業CD]
                          AND [MT_分析ｸﾞﾙｰﾌﾟ].[分析ｸﾞﾙｰﾌﾟCD] = [MT_分析ｸﾞﾙｰﾌﾟ設定].[分析ｸﾞﾙｰﾌﾟCD]
                 )
          )";
        }

        $sql .= ' WHERE ' . implode(' AND ', $conditionList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    //endregion
}
