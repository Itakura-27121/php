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
    //region サンプルメソッド TODO: これ自体はいずれ削除する事
    /**
     * サンプルメソッド。
     *
     * @param string $storeName   店舗名称
     * @param string $companyCode 企業CD
     * @param string $baseDate    閉店起点日
     * @return array 結果データリスト
     * @throws AspitDatabaseException DBエラー
     */
    public function selectSample(string $storeName, string $companyCode, string $baseDate): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD]
,[店舗CD]
,[店舗名称]
,[店舗カナ名称]
,[業態CD]
,[地区CD]
,[店舗区分]
,[FCオーナー企業CD]
,[FCザー企業CD]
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
        if ($companyCode != '') {
            $conditionList[] = '[企業CD] = :companyCode';
            $parameterInfoList->addStrValue('companyCode', $companyCode);
        }

        //店舗名称絞り込み
        if ($storeName != '') {
            $conditionList[] = '[店舗名称] LIKE :storeNameLike';
            $parameterInfoList->addStrValue('storeNameLike', $this->formatToFuzzySearch($storeName));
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
