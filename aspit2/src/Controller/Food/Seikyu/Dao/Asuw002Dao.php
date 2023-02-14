<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

// インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Item\PagingItem;

/**
 * 請求書受取設定一覧のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 野島
 */
class Asuw002Dao extends BaseSeikyuDao
{
    /**
     * M_請求書受取個別設定 取得処理
     *
     * @return array 受取個別設定
     * @throws AspitException DBエラー発生時
     */
    public function getSeikyusyoUketoriKobetsuList():array
    {
        // SQL構築
        $strSql = <<<SQL
SELECT
    [発行利用者区分]
    ,[発行階層1CD]
FROM
    [dbo].[M_請求書受取個別設定] AS [K] WITH(NOLOCK)
WHERE
    [K].[利用者区分] = :userType
AND [K].[階層1CD] = :kigyouCD
SQL;

        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        // ログインユーザで企業CD制限
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());

        // データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach( $arrData as $item ){
            $arrRet[$item['発行階層1CD']] = '1';
        }
        return $arrRet;
    }

    /**
     * M_請求書基本設定 取得処理
     *
     * @param PagingItem $objPagingData ページングデータ
     * @param array $arrSearchKaisou1CD 検索対象の階層1CD配列
     * @return PagingItem ページングアイテム
     * @throws AspitException DBエラー発生時
     */
    public function getSeikyusyoKihonList(PagingItem $objPagingData, array $arrSearchKaisou1CD): PagingItem
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [K].[利用者区分]
   ,[K].[階層1CD]
   ,[M].[名称]
   ,[U].[承認ﾌﾛｰ利用有無] AS [承認ﾌﾛｰ利用有無2]
   ,CASE WHEN [U].[承認ﾌﾛｰ利用有無] = 1 THEN '利用する'
        ELSE '利用しない'
     END AS '承認ﾌﾛｰ'
FROM [dbo].[M_請求書契約] K WITH (NOLOCK)
INNER JOIN [dbo].[M_請求階層1] M
    ON [K].[利用者区分] = [M].[利用者区分]
    AND [K].[階層1CD] = [M].[階層1CD]
LEFT JOIN [dbo].[M_請求書受取個別設定] U
    ON [K].[利用者区分] = [U].[発行利用者区分]
    AND [K].[階層1CD] = [U].[発行階層1CD]
    AND [K].[受取先利用者区分] = [U].[利用者区分]
    AND [K].[受取先階層1CD] = [U].[階層1CD]
WHERE [K].[受取先利用者区分] = :userType
    AND [K].[受取先階層1CD] = :kigyouCD
SQL;

        if( !empty($arrSearchKaisou1CD) ){
            $strParamValue = "";
            for( $i=0; $i<count($arrSearchKaisou1CD); $i++ ){
                if( $i > 0 )    $strParamValue .= ",";
                $strParamValue .= ":sel_Hakkou_".$i."";
            }
            $strSql .= " AND [K].[階層1CD] IN (".$strParamValue.", 0) ";
        }

        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        // ログインユーザで企業CD制限
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());

        // パラメータで受取制限
        if( !empty($arrSearchKaisou1CD) ){
            for( $i=0; $i<count($arrSearchKaisou1CD); $i++ ){
                $objStmt->bindIntValue("sel_Hakkou_".$i."", $arrSearchKaisou1CD[$i]);
            }
        }

        return $objStmt->selectPageDataForVariable($objPagingData);
    }

    /*
    * M_請求書契約 取得処理
    *
    * @return array 仕入先CD=>仕入先略称のリスト
    * @throws AspitException DBエラー発生時
    */
    public function getKeiyakuList(): array
    {
        // SQL構築
        $strSql = <<<SQL
SELECT 
    [K].[階層1CD]
   ,[M].[名称]
FROM [dbo].[M_請求書契約] K WITH (NOLOCK)
INNER JOIN [dbo].[M_請求階層1] M
    ON [K].[利用者区分] = [M].[利用者区分]
    AND [K].[階層1CD] = [M].[階層1CD]
WHERE [K].[受取先利用者区分] = :userType
    AND [K].[受取先階層1CD] = :kigyouCD
SQL;
        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        // ログインユーザで企業CD制限
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workUserType());
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());

        // データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach( $arrData as $item ){
            $arrRet[$item['階層1CD']] = $item['名称'];
        }
        return $arrRet;
    }
}