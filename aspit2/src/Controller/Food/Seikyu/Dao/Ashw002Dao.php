<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Item\PagingItem;

/**
 * 請求書発行個別設定マスタ一覧のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 金城栄志郎
 */
class Ashw002Dao extends BaseSeikyuDao
{
    /**
     * M_請求書発行基本設定 取得処理
     *
     * @param array $arrSearchParams
     * @param PagingItem $objPagingData
     * @return PagingItem 仕入先CD=>仕入先略称のリスト
     * @throws AspitException DBエラー発生時
     */
    public function getSeikyusyoKihonList(array $arrSearchParams, PagingItem $objPagingData): PagingItem
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [H].[受取利用者区分] AS 'Key1'
    ,[H].[受取階層1CD] AS 'Key2'
    ,[H].[請求書書式] AS 'Key3'
    ,[K].[請求書書式名] AS '請求書書式名'
    ,[M].[名称] AS '名称'
    ,[P].[ﾊﾟﾗﾒｰﾀ2] AS '消費税計算単位'
    ,[P2].[ﾊﾟﾗﾒｰﾀ2] AS '請求書出力パターン'
    ,[H].[承認ﾌﾛｰ利用有無] AS '承認ﾌﾛｰ'
    ,[H].[請求書書式] AS '請求書書式'
    ,[H].[受取利用者区分] AS '受取利用者区分'
    ,[H].[受取階層1CD] AS '受取階層1CD'
FROM
    [dbo].[M_請求書発行基本設定] AS [K] WITH(NOLOCK)
    INNER JOIN
        M_請求書発行個別設定 AS [H] WITH(NOLOCK)
    ON  [K].[利用者区分] = [H].[利用者区分]
    AND [K].[階層1CD] = [H].[階層1CD]
    AND [K].[請求書書式] = [H].[請求書書式]
    INNER JOIN
        [M_請求書契約] AS [KE] WITH(NOLOCK)
    ON  [KE].[利用者区分] = [H].[利用者区分]
    AND [KE].[階層1CD] = [H].[階層1CD]
    AND [KE].[受取先利用者区分] = [H].[受取利用者区分]
    AND [KE].[受取先階層1CD] = [H].[受取階層1CD]
    LEFT OUTER JOIN
        [dbo].[M_請求階層1] AS [M] WITH(NOLOCK)
    ON  [H].[受取利用者区分] = [M].[利用者区分]
    AND [H].[受取階層1CD] = [M].[階層1CD]
    LEFT OUTER JOIN
        [dbo].[M_ﾊﾟﾗﾒｰﾀ] AS [P] WITH(NOLOCK)
    ON  CONVERT(nvarchar, [H].[消費税計算単位]) = [P].[ﾊﾟﾗﾒｰﾀ1]
    AND [P].[抽出KEY]= 'seikyu_tax_unit'
    LEFT OUTER JOIN
        [dbo].[M_ﾊﾟﾗﾒｰﾀ] AS [P2] WITH(NOLOCK)
    ON  [H].[請求書出力ﾊﾟﾀｰﾝ] = [P2].[ﾊﾟﾗﾒｰﾀ1]
    AND [P2].[抽出KEY]= 'seikyu_pattern'
WHERE
    [H].[利用者区分] = :userType
AND [H].[階層1CD] = :kigyouCD
SQL;

        if (isset($arrSearchParams['sel_Syoshiki']) && $arrSearchParams['sel_Syoshiki'] !== '')
        {
            $strSql .= " AND [H].[請求書書式] = :sel_Syoshiki ";
        }
        if (isset($arrSearchParams['sel_Uketori']) && $arrSearchParams['sel_Uketori'] !== '')
        {
            $strSql .= " AND [H].[受取階層1CD] = :sel_Uketori ";
        }

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        //パラメータで締年制限
        if (isset($arrSearchParams['sel_Syoshiki']) && $arrSearchParams['sel_Syoshiki'] !== '') {
            $objStmt->bindIntValue('sel_Syoshiki', $arrSearchParams['sel_Syoshiki']);
        }
        //パラメータで受取制限
        if (isset($arrSearchParams['sel_Uketori']) && $arrSearchParams['sel_Uketori'] !== '') {
            $objStmt->bindIntValue('sel_Uketori', $arrSearchParams['sel_Uketori']);
        }

        return $objStmt->selectPageDataForVariable($objPagingData);
    }

    /**
    * M_企業仕入先 取得処理
    *
    * @return array 仕入先CD=>仕入先略称のリスト
    * @throws AspitException DBエラー発生時
    */
   public function getUketoriList(): array
   {
       //SQL構築
       $strSql = <<<SQL
SELECT
    [K].[受取先階層1CD]
   ,[M].[名称]
FROM [dbo].[M_請求書契約] K WITH (NOLOCK)
INNER JOIN [dbo].[M_請求階層1] M
ON [K].[受取先利用者区分] = [M].[利用者区分]
AND [K].[受取先階層1CD] = [M].[階層1CD]
WHERE [K].[利用者区分] = :userType
AND [K].[階層1CD] = :kigyouCD
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());

        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['受取先階層1CD']] = $item['名称'];
        }
        return $arrRet;
   }

    /**
    * 請求書書式名 取得処理
    *
    * @return array 仕入先CD=>仕入先略称のリスト
    * @throws AspitException DBエラー発生時
    */
    public function getSyoshikiList(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT [請求書書式]
      ,[請求書書式名]
  FROM [dbo].[M_請求書発行基本設定] WITH (NOLOCK)
WHERE [利用者区分] = :userType
AND [階層1CD] = :kigyouCD
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());

        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['請求書書式']] = $item['請求書書式名'];
        }
        return $arrRet;
    }

    /**
    * M_請求書発行個別設定 削除処理
    *
    * @param array $arrDataParams
    * @return int
    * @throws AspitException DBエラー発生時
    */
    public function deleteSeikyusyoKihon(array $arrDataParams): int
    {
        //SQL構築
        $strSql = <<<SQL
DELETE [dbo].[M_請求書発行個別設定]
    WHERE [利用者区分] = :userType
    AND [階層1CD] = :kigyouCD
    And [請求書書式] = :syoshiki
    And [受取利用者区分] = :uketoriUsertype
    And [受取階層1CD] = :uketoriKaisouCD
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //請求書書式
        $objStmt->bindIntValue('syoshiki', $arrDataParams['syoshiki']);
        //受取利用者区分
        $objStmt->bindIntValue('uketoriUsertype', $arrDataParams['uketoriUsertype']);
        //受取階層1CD
        $objStmt->bindIntValue('uketoriKaisouCD', $arrDataParams['uketoriKaisouCD']);

        //DELETE実行
        return $objStmt->executeSql();
    }
}