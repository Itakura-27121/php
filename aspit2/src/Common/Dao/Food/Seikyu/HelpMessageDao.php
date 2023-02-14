<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Seikyu;

//インポート

/**
 * ヘルプメッセージ用のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 堀脇浩二(SYSCON)
 */
class HelpMessageDao extends BaseSeikyuDao
{
    /** 定数宣言  */

    /** 変数宣言  */

    /** コンストラクタ  */

    /**
     * M_HELPﾒｯｾｰｼﾞ 取得処理
     *
     * @param string $strPgId プログラムID
     * @return array [M_HELPﾒｯｾｰｼﾞ]のリスト
     */
    public function getHelpMessageList(string $strPgId): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
     [ﾌﾟﾛｸﾞﾗﾑID]
    ,[項目ID]
    ,[HELPCD]
    ,[HELPﾒｯｾｰｼﾞ]
    ,[HELP利用有無]
FROM [dbo].[M_HELPﾒｯｾｰｼﾞ] WITH (NOLOCK)
WHERE [ﾌﾟﾛｸﾞﾗﾑID] = :pgId
ORDER BY
     [ﾌﾟﾛｸﾞﾗﾑID]
    ,[項目ID]
    ,[HELPCD]
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ﾌﾟﾛｸﾞﾗﾑID制限
        $objStmt->bindStrValue('pgId', $strPgId);

        //データ取得
        $arrData = $objStmt->selectArrayData();
        return $arrData;
    }
}