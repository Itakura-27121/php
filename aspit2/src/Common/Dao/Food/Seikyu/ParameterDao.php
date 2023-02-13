<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Seikyu;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;

/**
 * M_ﾊﾟﾗﾒｰﾀ リスト取得共通用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class ParameterDao extends BaseSeikyuDao
{

    /**
     * M_ﾊﾟﾗﾒｰﾀ リスト取得
     *
     * @return array
     */
    public function getParameterList(string $selectKey): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    [M_ﾊﾟﾗﾒｰﾀ].[ﾊﾟﾗﾒｰﾀ1]
    ,[M_ﾊﾟﾗﾒｰﾀ].[ﾊﾟﾗﾒｰﾀ2]
FROM [dbo].[M_ﾊﾟﾗﾒｰﾀ] WITH (NOLOCK)
WHERE [M_ﾊﾟﾗﾒｰﾀ].[抽出KEY] = :selectKey
AND NOT [M_ﾊﾟﾗﾒｰﾀ].[抽出CD] = 0
ORDER BY [M_ﾊﾟﾗﾒｰﾀ].[抽出CD]
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($sql);
        //抽出KEY
        $objStmt->bindStrValue('selectKey', $selectKey);

        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['ﾊﾟﾗﾒｰﾀ1']] = $item['ﾊﾟﾗﾒｰﾀ2'];
        }
        return $arrRet;
    }

    /**
     * M_ﾊﾟﾗﾒｰﾀ 取得処理
     *
     * @param string $strSelectKey
     * @param string $strSelectValue
     * @param string $strParameter1
     * @param string $strParameter2
     * @param string $strParameter3
     * @param string $strParameter4
     * @param string $strParameter5 
     * @return array
     */
    public function getParameterData(string $strSelectKey
                                    ,string $strSelectValue = NULL
                                    ,string $strParameter1 = NULL
                                    ,string $strParameter2 = NULL
                                    ,string $strParameter3 = NULL
                                    ,string $strParameter4 = NULL
                                    ,string $strParameter5 = NULL): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    *
FROM
    [dbo].[M_ﾊﾟﾗﾒｰﾀ] WITH (NOLOCK)
WHERE
    [抽出KEY] = :selectKey
SQL;
        if (is_null($strSelectValue)) {
            $strSql .= " AND NOT [抽出CD] = 0 ";
        }
        else
        {
            $strSql .= " AND [抽出CD] = :selectValue ";
        }
        if (!is_null($strParameter1)) {
            $strSql .= " AND [ﾊﾟﾗﾒｰﾀ1] = :parameter1 ";
        }
        if (!is_null($strParameter2)) {
            $strSql .= " AND [ﾊﾟﾗﾒｰﾀ2] = :parameter2 ";
        }
        if (!is_null($strParameter3)) {
            $strSql .= " AND [ﾊﾟﾗﾒｰﾀ3] = :parameter3 ";
        }
        if (!is_null($strParameter4)) {
            $strSql .= " AND [ﾊﾟﾗﾒｰﾀ4] = :parameter4 ";
        }
        if (!is_null($strParameter5)) {
            $strSql .= " AND [ﾊﾟﾗﾒｰﾀ5] = :parameter5 ";
        }
        $strSql .= <<<SQL
            ORDER BY
                [抽出CD]
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //引数
        $objStmt->bindStrValue('selectKey', $strSelectKey);
        if (!is_null($strSelectValue)) {
            $objStmt->bindIntValue('selectValue', $strSelectValue);
        }
        if (!is_null($strParameter1)) {
            $objStmt->bindStrValue('parameter1', $strParameter1);
        }
        if (!is_null($strParameter2)) {
            $objStmt->bindStrValue('parameter2', $strParameter2);
        }
        if (!is_null($strParameter3)) {
            $objStmt->bindStrValue('parameter3', $strParameter3);
        }
        if (!is_null($strParameter4)) {
            $objStmt->bindStrValue('parameter4', $strParameter4);
        }
        if (!is_null($strParameter5)) {
            $objStmt->bindStrValue('parameter5', $strParameter5);
        }

        //データ取得
        return $objStmt->selectArrayData();
    }
}