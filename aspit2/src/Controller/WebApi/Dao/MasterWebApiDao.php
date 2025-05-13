<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Dao;

use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;

/**
 * マスタ系WebAPIのDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by ＸＸ
 */
class MasterWebApiDao extends BaseWebApiDao
{
    //region サンプルメソッド
    /**
     * サンプルメソッド。
     *
     * @param string $storeName 店舗名称
     * @param string $baseDate  閉店起点日
     * @return array 結果データリスト
     * @throws AspitDatabaseException DBエラー
     */
    public function selectSample(string $storeName, string $baseDate): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD]
,[店舗CD]
,[店舗名称]
  FROM [M_店舗] WITH(NOLOCK)
SQL;
        //パラメータ情報
        $parameterInfoList = new ParameterInfoList();
        //条件リスト
        $conditionList = [];

        //標準絞り込み
        $conditionList[] = $this->getStandardCondition('[M_店舗]', 'prefix', $baseDate);
        $this->addStandardConditionParam($parameterInfoList, 'prefix', $baseDate);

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
