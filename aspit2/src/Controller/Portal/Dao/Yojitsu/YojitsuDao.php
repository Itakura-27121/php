<?php
namespace App\Controller\Portal\Dao\Yojitsu;

use App\Common\Dao\Portal\BaseAspitPortalDao;
use App\Common\Utility\Portal\CountUpIdx;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use Cake\Utility\Hash;
use Cake\Utility\Text;
use App\Common\Utility\AspitPath;
use App\Common\Exception\AspitNoRecordException;

class YojitsuDao extends BaseAspitPortalDao {

    /**
     * 配列にSQL文字列を用意する
     */
    private function getYojitsuSqlStmts() : array
    {
        $arrsql = array();
        $arrsql['売上金額_日計'] = <<<SQL
    ,YJ.売上金額_日計_予算 AS  売上金額_日計_予算
    ,YJ.売上金額_日計_実績 AS  売上金額_日計_実績
    ,CASE WHEN YJ.売上金額_日計_予算=0 THEN 0 ELSE ROUND(YJ.売上金額_日計_実績 / YJ.売上金額_日計_予算,4) * 100 END AS 売上金額_日計_予算比
    ,YJ.売上金額_日計_実績 - YJ.売上金額_日計_予算 AS  売上金額_日計_予算増減
    ,YJ.売上金額_日計_前年実績 AS  売上金額_日計_前年実績
    ,CASE WHEN YJ.売上金額_日計_前年実績=0 THEN 0 ELSE ROUND(YJ.売上金額_日計_実績 / YJ.売上金額_日計_前年実績,4) * 100 END AS 売上金額_日計_前年比
    ,YJ.売上金額_日計_実績 - YJ.売上金額_日計_前年実績 AS  売上金額_日計_前年増減
SQL;
        $arrsql['売上金額_月計'] = <<<SQL
    ,YJ.売上金額_月計_予算 AS  売上金額_月計_予算
    ,YJ.売上金額_月計_実績 AS  売上金額_月計_実績
    ,CASE WHEN YJ.売上金額_月計_予算=0 THEN 0 ELSE ROUND(YJ.売上金額_月計_実績 / YJ.売上金額_月計_予算,4) * 100 END AS 売上金額_月計_予算比
    ,YJ.売上金額_月計_実績 - YJ.売上金額_月計_予算 AS  売上金額_月計_予算増減
    ,YJ.売上金額_月計_前年実績 AS  売上金額_月計_前年実績
    ,CASE WHEN YJ.売上金額_月計_前年実績=0 THEN 0 ELSE ROUND(YJ.売上金額_月計_実績 / YJ.売上金額_月計_前年実績,4) * 100 END AS 売上金額_月計_前年比
    ,YJ.売上金額_月計_実績 - YJ.売上金額_月計_前年実績 AS  売上金額_月計_前年増減
SQL;
        $arrsql['営業利益_日計'] = <<<SQL
    ,YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算 AS 営業利益_日計_予算
    ,YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績 - YJ.経費_日計_実績 AS 営業利益_日計_実績
    ,CASE WHEN YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算 = 0 THEN 0
     ELSE ROUND((YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績 - YJ.経費_日計_実績)
        /(YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算),4) * 100 END AS 営業利益_日計_予算比
    ,(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績 - YJ.経費_日計_実績)
        - (YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算) AS 営業利益_日計_予算増減
    ,YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績 - YJ.経費_日計_前年実績 AS 営業利益_日計_前年実績
    ,CASE WHEN YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績 - YJ.経費_日計_前年実績 = 0 THEN 0
     ELSE ROUND((YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績 - YJ.経費_日計_実績)
        /(YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績 - YJ.経費_日計_前年実績),4) * 100 END AS 営業利益_日計_前年比
    ,(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績 - YJ.経費_日計_実績)
        - (YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績 - YJ.経費_日計_前年実績) AS 営業利益_日計_前年増減
SQL;
        $arrsql['営業利益_日計_TP'] = <<<SQL
    ,YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算 AS 営業利益_日計_予算
    ,YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績_TP - YJ.経費_日計_実績 AS 営業利益_日計_実績
    ,CASE WHEN YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算 = 0 THEN 0
     ELSE ROUND((YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績_TP - YJ.経費_日計_実績)
        /(YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算),4) * 100 END AS 営業利益_日計_予算比
    ,(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績_TP - YJ.経費_日計_実績)
        - (YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算) AS 営業利益_日計_予算増減
    ,YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績_TP - YJ.経費_日計_前年実績 AS 営業利益_日計_前年実績
    ,CASE WHEN YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績_TP - YJ.経費_日計_前年実績 = 0 THEN 0
     ELSE ROUND((YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績_TP - YJ.経費_日計_実績)
        /(YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績_TP - YJ.経費_日計_前年実績),4) * 100 END AS 営業利益_日計_前年比
    ,(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績_TP - YJ.経費_日計_実績)
        - (YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績_TP - YJ.経費_日計_前年実績) AS 営業利益_日計_前年増減
SQL;
        $arrsql['営業利益_月計'] = <<<SQL
    ,YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算 AS 営業利益_月計_予算
    ,YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績 - YJ.経費_月計_実績 AS 営業利益_月計_実績
    ,CASE WHEN YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算 = 0 THEN 0
     ELSE ROUND((YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績 - YJ.経費_月計_実績)
        /(YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算),4) * 100 END AS 営業利益_月計_予算比
    ,(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績 - YJ.経費_月計_実績)
        - (YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算) AS 営業利益_月計_予算増減
    ,YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績 - YJ.経費_月計_前年実績 AS 営業利益_月計_前年実績
    ,CASE WHEN YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績 - YJ.経費_月計_前年実績 = 0 THEN 0
     ELSE ROUND((YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績 - YJ.経費_月計_実績)
        /(YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績 - YJ.経費_月計_前年実績),4) * 100 END AS 営業利益_月計_前年比
    ,(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績 - YJ.経費_月計_実績)
        - (YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績 - YJ.経費_月計_前年実績) AS 営業利益_月計_前年増減
SQL;
        $arrsql['営業利益_月計_TP'] = <<<SQL
    ,YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算 AS 営業利益_月計_予算
    ,YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績_TP - YJ.経費_月計_実績 AS 営業利益_月計_実績
    ,CASE WHEN YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算 = 0 THEN 0
     ELSE ROUND((YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績_TP - YJ.経費_月計_実績)
        /(YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算),4) * 100 END AS 営業利益_月計_予算比
    ,(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績_TP - YJ.経費_月計_実績)
        - (YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算) AS 営業利益_月計_予算増減
    ,YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績_TP - YJ.経費_月計_前年実績 AS 営業利益_月計_前年実績
    ,CASE WHEN YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績_TP - YJ.経費_月計_前年実績 = 0 THEN 0
     ELSE ROUND((YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績_TP - YJ.経費_月計_実績)
        /(YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績_TP - YJ.経費_月計_前年実績),4) * 100 END AS 営業利益_月計_前年比
    ,(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績_TP - YJ.経費_月計_実績)
        - (YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績_TP - YJ.経費_月計_前年実績) AS 営業利益_月計_前年増減
SQL;
        $arrsql['人件費_日計'] = <<<SQL
    ,YJ.人件費_日計_予算 AS  人件費_日計_予算
    ,YJ.人件費_日計_実績 AS  人件費_日計_実績
    ,CASE WHEN YJ.人件費_日計_予算=0 THEN 0 ELSE ROUND(YJ.人件費_日計_実績 / YJ.人件費_日計_予算,4) * 100 END AS 人件費_日計_予算比
    ,YJ.人件費_日計_実績 - YJ.人件費_日計_予算 AS  人件費_日計_予算増減
    ,YJ.人件費_日計_前年実績 AS  人件費_日計_前年実績
    ,CASE WHEN YJ.人件費_日計_前年実績=0 THEN 0 ELSE ROUND(YJ.人件費_日計_実績 / YJ.人件費_日計_前年実績,4) * 100 END AS 人件費_日計_前年比
    ,YJ.人件費_日計_実績 - YJ.人件費_日計_前年実績 AS  人件費_日計_前年増減
SQL;
        $arrsql['人件費_月計'] = <<<SQL
    ,YJ.人件費_月計_予算 AS  人件費_月計_予算
    ,YJ.人件費_月計_実績 AS  人件費_月計_実績
    ,CASE WHEN YJ.人件費_月計_予算=0 THEN 0 ELSE ROUND(YJ.人件費_月計_実績 / YJ.人件費_月計_予算,4) * 100 END AS 人件費_月計_予算比
    ,YJ.人件費_月計_実績 - YJ.人件費_月計_予算 AS  人件費_月計_予算増減
    ,YJ.人件費_月計_前年実績 AS  人件費_月計_前年実績
    ,CASE WHEN YJ.人件費_月計_前年実績=0 THEN 0 ELSE ROUND(YJ.人件費_月計_実績 / YJ.人件費_月計_前年実績,4) * 100 END AS 人件費_月計_前年比
    ,YJ.人件費_月計_実績 - YJ.人件費_月計_前年実績 AS  人件費_月計_前年増減
SQL;
        $arrsql['仕入金額_日計'] = <<<SQL
    ,YJ.仕入金額_日計_予算 AS  仕入金額_日計_予算
    ,YJ.仕入金額_日計_実績 AS  仕入金額_日計_実績
    ,CASE WHEN YJ.仕入金額_日計_予算=0 THEN 0 ELSE ROUND(YJ.仕入金額_日計_実績 / YJ.仕入金額_日計_予算,4) * 100 END AS 仕入金額_日計_予算比
    ,YJ.仕入金額_日計_実績 - YJ.仕入金額_日計_予算 AS  仕入金額_日計_予算増減
    ,YJ.仕入金額_日計_前年実績 AS  仕入金額_日計_前年実績
    ,CASE WHEN YJ.仕入金額_日計_前年実績=0 THEN 0 ELSE ROUND(YJ.仕入金額_日計_実績 / YJ.仕入金額_日計_前年実績,4) * 100 END AS 仕入金額_日計_前年比
    ,YJ.仕入金額_日計_実績 - YJ.仕入金額_日計_前年実績 AS  仕入金額_日計_前年増減
SQL;
        $arrsql['仕入金額_日計_TP'] = <<<SQL
    ,YJ.仕入金額_日計_予算 AS  仕入金額_日計_予算
    ,YJ.仕入金額_日計_実績_TP AS  仕入金額_日計_実績
    ,CASE WHEN YJ.仕入金額_日計_予算=0 THEN 0 ELSE ROUND(YJ.仕入金額_日計_実績_TP / YJ.仕入金額_日計_予算,4) * 100 END AS 仕入金額_日計_予算比
    ,YJ.仕入金額_日計_実績_TP - YJ.仕入金額_日計_予算 AS  仕入金額_日計_予算増減
    ,YJ.仕入金額_日計_前年実績_TP AS  仕入金額_日計_前年実績
    ,CASE WHEN YJ.仕入金額_日計_前年実績_TP=0 THEN 0 ELSE ROUND(YJ.仕入金額_日計_実績_TP / YJ.仕入金額_日計_前年実績_TP,4) * 100 END AS 仕入金額_日計_前年比
    ,YJ.仕入金額_日計_実績_TP - YJ.仕入金額_日計_前年実績_TP AS  仕入金額_日計_前年増減
SQL;
        $arrsql['仕入金額_月計'] = <<<SQL
    ,YJ.仕入金額_月計_予算 AS  仕入金額_月計_予算
    ,YJ.仕入金額_月計_実績 AS  仕入金額_月計_実績
    ,CASE WHEN YJ.仕入金額_月計_予算=0 THEN 0 ELSE ROUND(YJ.仕入金額_月計_実績 / YJ.仕入金額_月計_予算,4) * 100 END AS 仕入金額_月計_予算比
    ,YJ.仕入金額_月計_実績 - YJ.仕入金額_月計_予算 AS  仕入金額_月計_予算増減
    ,YJ.仕入金額_月計_前年実績 AS  仕入金額_月計_前年実績
    ,CASE WHEN YJ.仕入金額_月計_前年実績=0 THEN 0 ELSE ROUND(YJ.仕入金額_月計_実績 / YJ.仕入金額_月計_前年実績,4) * 100 END AS 仕入金額_月計_前年比
    ,YJ.仕入金額_月計_実績 - YJ.仕入金額_月計_前年実績 AS  仕入金額_月計_前年増減
SQL;
        $arrsql['仕入金額_月計_TP'] = <<<SQL
    ,YJ.仕入金額_月計_予算 AS  仕入金額_月計_予算
    ,YJ.仕入金額_月計_実績_TP AS  仕入金額_月計_実績
    ,CASE WHEN YJ.仕入金額_月計_予算=0 THEN 0 ELSE ROUND(YJ.仕入金額_月計_実績_TP / YJ.仕入金額_月計_予算,4) * 100 END AS 仕入金額_月計_予算比
    ,YJ.仕入金額_月計_実績_TP - YJ.仕入金額_月計_予算 AS  仕入金額_月計_予算増減
    ,YJ.仕入金額_月計_前年実績_TP AS  仕入金額_月計_前年実績
    ,CASE WHEN YJ.仕入金額_月計_前年実績_TP=0 THEN 0 ELSE ROUND(YJ.仕入金額_月計_実績_TP / YJ.仕入金額_月計_前年実績_TP,4) * 100 END AS 仕入金額_月計_前年比
    ,YJ.仕入金額_月計_実績_TP - YJ.仕入金額_月計_前年実績_TP AS  仕入金額_月計_前年増減
SQL;
        $arrsql['原価率_月計'] = <<<SQL
    ,CASE WHEN YJ.売上金額_月計_実績=0 THEN 0 ELSE ROUND(YJ.仕入金額_月計_実績 / YJ.売上金額_月計_実績,4) * 100 END AS 原価率_月計_実績
    ,CASE WHEN YJ.売上金額_月計_前年実績=0 THEN 0 ELSE ROUND(YJ.仕入金額_月計_前年実績 / YJ.売上金額_月計_前年実績,4) * 100 END  AS 原価率_月計_前年実績
SQL;
        $arrsql['原価率_月計_TP'] = <<<SQL
    ,CASE WHEN YJ.売上金額_月計_実績=0 THEN 0 ELSE ROUND(YJ.仕入金額_月計_実績_TP / YJ.売上金額_月計_実績,4) * 100 END AS 原価率_月計_実績
    ,CASE WHEN YJ.売上金額_月計_前年実績=0 THEN 0 ELSE ROUND(YJ.仕入金額_月計_前年実績_TP / YJ.売上金額_月計_前年実績,4) * 100 END  AS 原価率_月計_前年実績
SQL;
        $arrsql['FL率_月計'] = <<<SQL
    ,CASE WHEN YJ.売上金額_月計_実績 = 0 THEN 0
     ELSE ROUND((YJ.仕入金額_月計_実績 + YJ.人件費_月計_実績) / YJ.売上金額_月計_実績,4) * 100 END AS FL率_月計_実績
    ,CASE WHEN YJ.売上金額_月計_前年実績 = 0 THEN 0
     ELSE ROUND((YJ.仕入金額_月計_前年実績 + YJ.人件費_月計_前年実績) / YJ.売上金額_月計_前年実績,4) * 100 END AS FL率_月計_前年実績
SQL;
        $arrsql['FL率_月計_TP'] = <<<SQL
    ,CASE WHEN YJ.売上金額_月計_実績 = 0 THEN 0
     ELSE ROUND((YJ.仕入金額_月計_実績_TP + YJ.人件費_月計_実績) / YJ.売上金額_月計_実績,4) * 100 END AS FL率_月計_実績
    ,CASE WHEN YJ.売上金額_月計_前年実績 = 0 THEN 0
     ELSE ROUND((YJ.仕入金額_月計_前年実績_TP + YJ.人件費_月計_前年実績) / YJ.売上金額_月計_前年実績,4) * 100 END AS FL率_月計_前年実績
SQL;
        $arrsql['客数_日計'] = <<<SQL
    ,YJ.客数_日計_予算 AS  客数_日計_予算
    ,YJ.客数_日計_実績 AS  客数_日計_実績
    ,CASE WHEN YJ.客数_日計_予算=0 THEN 0 ELSE ROUND(YJ.客数_日計_実績 / YJ.客数_日計_予算,4) * 100 END AS 客数_日計_予算比
    ,YJ.客数_日計_実績 - YJ.客数_日計_予算 AS  客数_日計_予算増減
    ,YJ.客数_日計_前年実績 AS  客数_日計_前年実績
    ,CASE WHEN YJ.客数_日計_前年実績=0 THEN 0 ELSE ROUND(YJ.客数_日計_実績 / YJ.客数_日計_前年実績,4) * 100 END AS 客数_日計_前年比
    ,YJ.客数_日計_実績 - YJ.客数_日計_前年実績 AS  客数_日計_前年増減
SQL;
        $arrsql['客数_月計'] = <<<SQL
    ,YJ.客数_月計_予算 AS  客数_月計_予算
    ,YJ.客数_月計_実績 AS  客数_月計_実績
    ,CASE WHEN YJ.客数_月計_予算=0 THEN 0 ELSE ROUND(YJ.客数_月計_実績 / YJ.客数_月計_予算,4) * 100 END AS 客数_月計_予算比
    ,YJ.客数_月計_実績 - YJ.客数_月計_予算 AS  客数_月計_予算増減
    ,YJ.客数_月計_前年実績 AS  客数_月計_前年実績
    ,CASE WHEN YJ.客数_月計_前年実績=0 THEN 0 ELSE ROUND(YJ.客数_月計_実績 / YJ.客数_月計_前年実績,4) * 100 END AS 客数_月計_前年比
    ,YJ.客数_月計_実績 - YJ.客数_月計_前年実績 AS  客数_月計_前年増減
SQL;
        $arrsql['組数_日計'] = <<<SQL
    ,YJ.組数_日計_実績 AS  組数_日計_実績
    ,YJ.組数_日計_前年実績 AS  組数_日計_前年実績
    ,CASE WHEN YJ.組数_日計_前年実績=0 THEN 0 ELSE ROUND(YJ.組数_日計_実績 / YJ.組数_日計_前年実績,4) * 100 END AS 組数_日計_前年比
    ,YJ.組数_日計_実績 - YJ.組数_日計_前年実績 AS  組数_日計_前年増減
SQL;
        $arrsql['組数_月計'] = <<<SQL
    ,YJ.組数_月計_実績 AS  組数_月計_実績
    ,YJ.組数_月計_前年実績 AS  組数_月計_前年実績
    ,CASE WHEN YJ.組数_月計_前年実績=0 THEN 0 ELSE ROUND(YJ.組数_月計_実績 / YJ.組数_月計_前年実績,4) * 100 END AS 組数_月計_前年比
    ,YJ.組数_月計_実績 - YJ.組数_月計_前年実績 AS  組数_月計_前年増減
SQL;
        $arrsql['経費_日計'] = <<<SQL
    ,YJ.経費_日計_予算 AS  経費_日計_予算
    ,YJ.経費_日計_実績 AS  経費_日計_実績
    ,CASE WHEN YJ.経費_日計_予算=0 THEN 0 ELSE ROUND(YJ.経費_日計_実績 / YJ.経費_日計_予算,4) * 100 END AS 経費_日計_予算比
    ,YJ.経費_日計_実績 - YJ.経費_日計_予算 AS  経費_日計_予算増減
    ,YJ.経費_日計_前年実績 AS  経費_日計_前年実績
    ,CASE WHEN YJ.経費_日計_前年実績=0 THEN 0 ELSE ROUND(YJ.経費_日計_実績 / YJ.経費_日計_前年実績,4) * 100 END AS 経費_日計_前年比
    ,YJ.経費_日計_実績 - YJ.経費_日計_前年実績 AS  経費_日計_前年増減
SQL;
        $arrsql['経費_月計'] = <<<SQL
    ,YJ.経費_月計_予算 AS  経費_月計_予算
    ,YJ.経費_月計_実績 AS  経費_月計_実績
    ,CASE WHEN YJ.経費_月計_予算=0 THEN 0 ELSE ROUND(YJ.経費_月計_実績 / YJ.経費_月計_予算,4) * 100 END AS 経費_月計_予算比
    ,YJ.経費_月計_実績 - YJ.経費_月計_予算 AS  経費_月計_予算増減
    ,YJ.経費_月計_前年実績 AS  経費_月計_前年実績
    ,CASE WHEN YJ.経費_月計_前年実績=0 THEN 0 ELSE ROUND(YJ.経費_月計_実績 / YJ.経費_月計_前年実績,4) * 100 END AS 経費_月計_前年比
    ,YJ.経費_月計_実績 - YJ.経費_月計_前年実績 AS  経費_月計_前年増減
SQL;
        return $arrsql ;
    }

    /**
     * 配列にSQL文字列を用意する(企業／業態／地区集計用)
     */
    private function getYojitsuSumSqlStmts() : array
    {
        $arrsumsql = array();
        $arrsumsql['売上金額_日計'] = <<<SQL
    ,SUM(YJ.売上金額_日計_予算) AS  売上金額_日計_予算
    ,SUM(YJ.売上金額_日計_実績) AS  売上金額_日計_実績
    ,CASE WHEN SUM(YJ.売上金額_日計_予算)=0 THEN 0 ELSE ROUND(SUM(YJ.売上金額_日計_実績) / SUM(YJ.売上金額_日計_予算),4) * 100 END AS 売上金額_日計_予算比
    ,SUM(YJ.売上金額_日計_実績 - YJ.売上金額_日計_予算) AS  売上金額_日計_予算増減
    ,SUM(YJ.売上金額_日計_前年実績) AS  売上金額_日計_前年実績
    ,CASE WHEN SUM(YJ.売上金額_日計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.売上金額_日計_実績) / SUM(YJ.売上金額_日計_前年実績),4) * 100 END AS 売上金額_日計_前年比
    ,SUM(YJ.売上金額_日計_実績 - YJ.売上金額_日計_前年実績) AS  売上金額_日計_前年増減
SQL;
        $arrsumsql['売上金額_月計'] = <<<SQL
    ,SUM(YJ.売上金額_月計_予算) AS  売上金額_月計_予算
    ,SUM(YJ.売上金額_月計_実績) AS  売上金額_月計_実績
    ,CASE WHEN SUM(YJ.売上金額_月計_予算)=0 THEN 0 ELSE ROUND(SUM(YJ.売上金額_月計_実績) / SUM(YJ.売上金額_月計_予算),4) * 100 END AS 売上金額_月計_予算比
    ,SUM(YJ.売上金額_月計_実績 - YJ.売上金額_月計_予算) AS  売上金額_月計_予算増減
    ,SUM(YJ.売上金額_月計_前年実績) AS  売上金額_月計_前年実績
    ,CASE WHEN SUM(YJ.売上金額_月計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.売上金額_月計_実績) / SUM(YJ.売上金額_月計_前年実績),4) * 100 END AS 売上金額_月計_前年比
    ,SUM(YJ.売上金額_月計_実績 - YJ.売上金額_月計_前年実績) AS  売上金額_月計_前年増減
SQL;
        $arrsumsql['営業利益_日計'] = <<<SQL
    ,SUM(YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算) AS 営業利益_日計_予算
    ,SUM(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績 - YJ.経費_日計_実績) AS 営業利益_日計_実績
    ,CASE WHEN SUM(YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算) = 0 THEN 0
     ELSE ROUND(SUM(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績 - YJ.経費_日計_実績)
        / SUM(YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算),4) * 100 END AS 営業利益_日計_予算比
    ,SUM(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績 - YJ.経費_日計_実績)
        - SUM(YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算) AS 営業利益_日計_予算増減
    ,SUM(YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績 - YJ.経費_日計_前年実績) AS 営業利益_日計_前年実績
    ,CASE WHEN SUM(YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績 - YJ.経費_日計_前年実績) = 0 THEN 0
     ELSE ROUND(SUM(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績 - YJ.経費_日計_実績)
        / SUM(YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績 - YJ.経費_日計_前年実績),4) * 100 END AS 営業利益_日計_前年比
    ,SUM(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績 - YJ.経費_日計_実績)
        - SUM(YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績 - YJ.経費_日計_前年実績) AS 営業利益_日計_前年増減
SQL;
        $arrsumsql['営業利益_日計_TP'] = <<<SQL
    ,SUM(YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算) AS 営業利益_日計_予算
    ,SUM(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績_TP - YJ.経費_日計_実績) AS 営業利益_日計_実績
    ,CASE WHEN SUM(YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算) = 0 THEN 0
     ELSE ROUND(SUM(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績_TP - YJ.経費_日計_実績)
        / SUM(YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算),4) * 100 END AS 営業利益_日計_予算比
    ,SUM(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績_TP - YJ.経費_日計_実績)
        - SUM(YJ.売上金額_日計_予算 - YJ.人件費_日計_予算 - YJ.仕入金額_日計_予算 - YJ.経費_日計_予算) AS 営業利益_日計_予算増減
    ,SUM(YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績_TP - YJ.経費_日計_前年実績) AS 営業利益_日計_前年実績
    ,CASE WHEN SUM(YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績_TP - YJ.経費_日計_前年実績) = 0 THEN 0
     ELSE ROUND(SUM(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績_TP - YJ.経費_日計_実績)
        / SUM(YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績_TP - YJ.経費_日計_前年実績),4) * 100 END AS 営業利益_日計_前年比
    ,SUM(YJ.売上金額_日計_実績 - YJ.人件費_日計_実績 - YJ.仕入金額_日計_実績_TP - YJ.経費_日計_実績)
        - SUM(YJ.売上金額_日計_前年実績 - YJ.人件費_日計_前年実績 - YJ.仕入金額_日計_前年実績_TP - YJ.経費_日計_前年実績) AS 営業利益_日計_前年増減
SQL;
        $arrsumsql['営業利益_月計'] = <<<SQL
    ,SUM(YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算) AS 営業利益_月計_予算
    ,SUM(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績 - YJ.経費_月計_実績) AS 営業利益_月計_実績
    ,CASE WHEN SUM(YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算) = 0 THEN 0
     ELSE ROUND(SUM(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績 - YJ.経費_月計_実績)
        / SUM(YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算),4) * 100 END AS 営業利益_月計_予算比
    ,SUM(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績 - YJ.経費_月計_実績)
        - SUM(YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算) AS 営業利益_月計_予算増減
    ,SUM(YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績 - YJ.経費_月計_前年実績) AS 営業利益_月計_前年実績
    ,CASE WHEN SUM(YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績 - YJ.経費_月計_前年実績) = 0 THEN 0
     ELSE ROUND(SUM(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績 - YJ.経費_月計_実績)
        / SUM(YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績 - YJ.経費_月計_前年実績),4) * 100 END AS 営業利益_月計_前年比
    ,SUM(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績 - YJ.経費_月計_実績)
        - SUM(YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績 - YJ.経費_月計_前年実績) AS 営業利益_月計_前年増減
SQL;
        $arrsumsql['営業利益_月計_TP'] = <<<SQL
    ,SUM(YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算) AS 営業利益_月計_予算
    ,SUM(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績_TP - YJ.経費_月計_実績) AS 営業利益_月計_実績
    ,CASE WHEN SUM(YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算) = 0 THEN 0
     ELSE ROUND(SUM(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績_TP - YJ.経費_月計_実績)
        / SUM(YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算),4) * 100 END AS 営業利益_月計_予算比
    ,SUM(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績_TP - YJ.経費_月計_実績)
        - SUM(YJ.売上金額_月計_予算 - YJ.人件費_月計_予算 - YJ.仕入金額_月計_予算 - YJ.経費_月計_予算) AS 営業利益_月計_予算増減
    ,SUM(YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績_TP - YJ.経費_月計_前年実績) AS 営業利益_月計_前年実績
    ,CASE WHEN SUM(YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績_TP - YJ.経費_月計_前年実績) = 0 THEN 0
     ELSE ROUND(SUM(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績_TP - YJ.経費_月計_実績)
        / SUM(YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績_TP - YJ.経費_月計_前年実績),4) * 100 END AS 営業利益_月計_前年比
    ,SUM(YJ.売上金額_月計_実績 - YJ.人件費_月計_実績 - YJ.仕入金額_月計_実績_TP - YJ.経費_月計_実績)
        - SUM(YJ.売上金額_月計_前年実績 - YJ.人件費_月計_前年実績 - YJ.仕入金額_月計_前年実績_TP - YJ.経費_月計_前年実績) AS 営業利益_月計_前年増減
SQL;
        $arrsumsql['人件費_日計'] = <<<SQL
    ,SUM(YJ.人件費_日計_予算) AS  人件費_日計_予算
    ,SUM(YJ.人件費_日計_実績) AS  人件費_日計_実績
    ,CASE WHEN SUM(YJ.人件費_日計_予算)=0 THEN 0 ELSE ROUND(SUM(YJ.人件費_日計_実績) / SUM(YJ.人件費_日計_予算),4) * 100 END AS 人件費_日計_予算比
    ,SUM(YJ.人件費_日計_実績 - YJ.人件費_日計_予算) AS  人件費_日計_予算増減
    ,SUM(YJ.人件費_日計_前年実績) AS  人件費_日計_前年実績
    ,CASE WHEN SUM(YJ.人件費_日計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.人件費_日計_実績) / SUM(YJ.人件費_日計_前年実績),4) * 100 END AS 人件費_日計_前年比
    ,SUM(YJ.人件費_日計_実績 - YJ.人件費_日計_前年実績) AS  人件費_日計_前年増減
SQL;
        $arrsumsql['人件費_月計'] = <<<SQL
    ,SUM(YJ.人件費_月計_予算) AS  人件費_月計_予算
    ,SUM(YJ.人件費_月計_実績) AS  人件費_月計_実績
    ,CASE WHEN SUM(YJ.人件費_月計_予算)=0 THEN 0 ELSE ROUND(SUM(YJ.人件費_月計_実績) / SUM(YJ.人件費_月計_予算),4) * 100 END AS 人件費_月計_予算比
    ,SUM(YJ.人件費_月計_実績 - YJ.人件費_月計_予算) AS  人件費_月計_予算増減
    ,SUM(YJ.人件費_月計_前年実績) AS  人件費_月計_前年実績
    ,CASE WHEN SUM(YJ.人件費_月計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.人件費_月計_実績) / SUM(YJ.人件費_月計_前年実績),4) * 100 END AS 人件費_月計_前年比
    ,SUM(YJ.人件費_月計_実績 - YJ.人件費_月計_前年実績) AS  人件費_月計_前年増減
SQL;
        $arrsumsql['仕入金額_日計'] = <<<SQL
    ,SUM(YJ.仕入金額_日計_予算) AS  仕入金額_日計_予算
    ,SUM(YJ.仕入金額_日計_実績) AS  仕入金額_日計_実績
    ,CASE WHEN SUM(YJ.仕入金額_日計_予算)=0 THEN 0 ELSE ROUND(SUM(YJ.仕入金額_日計_実績) / SUM(YJ.仕入金額_日計_予算),4) * 100 END AS 仕入金額_日計_予算比
    ,SUM(YJ.仕入金額_日計_実績 - YJ.仕入金額_日計_予算) AS  仕入金額_日計_予算増減
    ,SUM(YJ.仕入金額_日計_前年実績) AS  仕入金額_日計_前年実績
    ,CASE WHEN SUM(YJ.仕入金額_日計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.仕入金額_日計_実績) / SUM(YJ.仕入金額_日計_前年実績),4) * 100 END AS 仕入金額_日計_前年比
    ,SUM(YJ.仕入金額_日計_実績 - YJ.仕入金額_日計_前年実績) AS  仕入金額_日計_前年増減
SQL;
        $arrsumsql['仕入金額_日計_TP'] = <<<SQL
    ,SUM(YJ.仕入金額_日計_予算) AS  仕入金額_日計_予算
    ,SUM(YJ.仕入金額_日計_実績_TP) AS  仕入金額_日計_実績
    ,CASE WHEN SUM(YJ.仕入金額_日計_予算)=0 THEN 0 ELSE ROUND(SUM(YJ.仕入金額_日計_実績_TP) / SUM(YJ.仕入金額_日計_予算),4) * 100 END AS 仕入金額_日計_予算比
    ,SUM(YJ.仕入金額_日計_実績_TP - YJ.仕入金額_日計_予算) AS  仕入金額_日計_予算増減
    ,SUM(YJ.仕入金額_日計_前年実績_TP) AS  仕入金額_日計_前年実績
    ,CASE WHEN SUM(YJ.仕入金額_日計_前年実績_TP)=0 THEN 0 ELSE ROUND(SUM(YJ.仕入金額_日計_実績_TP) / SUM(YJ.仕入金額_日計_前年実績_TP),4) * 100 END AS 仕入金額_日計_前年比
    ,SUM(YJ.仕入金額_日計_実績_TP - YJ.仕入金額_日計_前年実績_TP) AS  仕入金額_日計_前年増減
SQL;
        $arrsumsql['仕入金額_月計'] = <<<SQL
    ,SUM(YJ.仕入金額_月計_予算) AS  仕入金額_月計_予算
    ,SUM(YJ.仕入金額_月計_実績) AS  仕入金額_月計_実績
    ,CASE WHEN SUM(YJ.仕入金額_月計_予算)=0 THEN 0 ELSE ROUND(SUM(YJ.仕入金額_月計_実績) / SUM(YJ.仕入金額_月計_予算),4) * 100 END AS 仕入金額_月計_予算比
    ,SUM(YJ.仕入金額_月計_実績 - YJ.仕入金額_月計_予算) AS  仕入金額_月計_予算増減
    ,SUM(YJ.仕入金額_月計_前年実績) AS  仕入金額_月計_前年実績
    ,CASE WHEN SUM(YJ.仕入金額_月計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.仕入金額_月計_実績) / SUM(YJ.仕入金額_月計_前年実績),4) * 100 END AS 仕入金額_月計_前年比
    ,SUM(YJ.仕入金額_月計_実績 - YJ.仕入金額_月計_前年実績) AS  仕入金額_月計_前年増減
SQL;
        $arrsumsql['仕入金額_月計_TP'] = <<<SQL
    ,SUM(YJ.仕入金額_月計_予算) AS  仕入金額_月計_予算
    ,SUM(YJ.仕入金額_月計_実績_TP) AS  仕入金額_月計_実績
    ,CASE WHEN SUM(YJ.仕入金額_月計_予算)=0 THEN 0 ELSE ROUND(SUM(YJ.仕入金額_月計_実績_TP) / SUM(YJ.仕入金額_月計_予算),4) * 100 END AS 仕入金額_月計_予算比
    ,SUM(YJ.仕入金額_月計_実績_TP - YJ.仕入金額_月計_予算) AS  仕入金額_月計_予算増減
    ,SUM(YJ.仕入金額_月計_前年実績_TP) AS  仕入金額_月計_前年実績
    ,CASE WHEN SUM(YJ.仕入金額_月計_前年実績_TP)=0 THEN 0 ELSE ROUND(SUM(YJ.仕入金額_月計_実績_TP) / SUM(YJ.仕入金額_月計_前年実績_TP),4) * 100 END AS 仕入金額_月計_前年比
    ,SUM(YJ.仕入金額_月計_実績_TP - YJ.仕入金額_月計_前年実績_TP) AS  仕入金額_月計_前年増減
SQL;
        $arrsumsql['原価率_月計'] = <<<SQL
    ,CASE WHEN SUM(YJ.売上金額_月計_実績)=0 THEN 0 ELSE ROUND(SUM(YJ.仕入金額_月計_実績) / SUM(YJ.売上金額_月計_実績),4) * 100 END AS 原価率_月計_実績
    ,CASE WHEN SUM(YJ.売上金額_月計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.仕入金額_月計_前年実績) / SUM(YJ.売上金額_月計_前年実績),4) * 100 END  AS 原価率_月計_前年実績
SQL;
        $arrsumsql['原価率_月計_TP'] = <<<SQL
    ,CASE WHEN SUM(YJ.売上金額_月計_実績)=0 THEN 0 ELSE ROUND(SUM(YJ.仕入金額_月計_実績_TP) / SUM(YJ.売上金額_月計_実績),4) * 100 END AS 原価率_月計_実績
    ,CASE WHEN SUM(YJ.売上金額_月計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.仕入金額_月計_前年実績_TP) / SUM(YJ.売上金額_月計_前年実績),4) * 100 END  AS 原価率_月計_前年実績
SQL;
        $arrsumsql['FL率_月計'] = <<<SQL
    ,CASE WHEN SUM(YJ.売上金額_月計_実績) = 0 THEN 0
     ELSE ROUND(SUM(YJ.仕入金額_月計_実績 + YJ.人件費_月計_実績) / SUM(YJ.売上金額_月計_実績),4) * 100 END AS FL率_月計_実績
    ,CASE WHEN SUM(YJ.売上金額_月計_前年実績) = 0 THEN 0
     ELSE ROUND(SUM(YJ.仕入金額_月計_前年実績 + YJ.人件費_月計_前年実績) / SUM(YJ.売上金額_月計_前年実績),4) * 100 END AS FL率_月計_前年実績
SQL;
        $arrsumsql['FL率_月計_TP'] = <<<SQL
    ,CASE WHEN SUM(YJ.売上金額_月計_実績) = 0 THEN 0
     ELSE ROUND(SUM(YJ.仕入金額_月計_実績_TP + YJ.人件費_月計_実績) / SUM(YJ.売上金額_月計_実績),4) * 100 END AS FL率_月計_実績
    ,CASE WHEN SUM(YJ.売上金額_月計_前年実績) = 0 THEN 0
     ELSE ROUND(SUM(YJ.仕入金額_月計_前年実績_TP + YJ.人件費_月計_前年実績) / SUM(YJ.売上金額_月計_前年実績),4) * 100 END AS FL率_月計_前年実績
SQL;
        $arrsumsql['客数_日計'] = <<<SQL
    ,SUM(YJ.客数_日計_予算) AS  客数_日計_予算
    ,SUM(YJ.客数_日計_実績) AS  客数_日計_実績
    ,CASE WHEN SUM(YJ.客数_日計_予算)=0 THEN 0 ELSE ROUND(SUM(YJ.客数_日計_実績) / SUM(YJ.客数_日計_予算),4) * 100 END AS 客数_日計_予算比
    ,SUM(YJ.客数_日計_実績 - YJ.客数_日計_予算) AS  客数_日計_予算増減
    ,SUM(YJ.客数_日計_前年実績) AS  客数_日計_前年実績
    ,CASE WHEN SUM(YJ.客数_日計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.客数_日計_実績) / SUM(YJ.客数_日計_前年実績),4) * 100 END AS 客数_日計_前年比
    ,SUM(YJ.客数_日計_実績 - YJ.客数_日計_前年実績) AS  客数_日計_前年増減
SQL;
        $arrsumsql['客数_月計'] = <<<SQL
    ,SUM(YJ.客数_月計_予算) AS  客数_月計_予算
    ,SUM(YJ.客数_月計_実績) AS  客数_月計_実績
    ,CASE WHEN SUM(YJ.客数_月計_予算)=0 THEN 0 ELSE ROUND(SUM(YJ.客数_月計_実績) / SUM(YJ.客数_月計_予算),4) * 100 END AS 客数_月計_予算比
    ,SUM(YJ.客数_月計_実績 - YJ.客数_月計_予算) AS  客数_月計_予算増減
    ,SUM(YJ.客数_月計_前年実績) AS  客数_月計_前年実績
    ,CASE WHEN SUM(YJ.客数_月計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.客数_月計_実績) / SUM(YJ.客数_月計_前年実績),4) * 100 END AS 客数_月計_前年比
    ,SUM(YJ.客数_月計_実績 - YJ.客数_月計_前年実績) AS  客数_月計_前年増減
SQL;
        $arrsumsql['組数_日計'] = <<<SQL
    ,SUM(YJ.組数_日計_実績) AS  組数_日計_実績
    ,SUM(YJ.組数_日計_前年実績) AS  組数_日計_前年実績
    ,CASE WHEN SUM(YJ.組数_日計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.組数_日計_実績) / SUM(YJ.組数_日計_前年実績),4) * 100 END AS 組数_日計_前年比
    ,SUM(YJ.組数_日計_実績 - YJ.組数_日計_前年実績) AS  組数_日計_前年増減
SQL;
        $arrsumsql['組数_月計'] = <<<SQL
    ,SUM(YJ.組数_月計_実績) AS  組数_月計_実績
    ,SUM(YJ.組数_月計_前年実績) AS  組数_月計_前年実績
    ,CASE WHEN SUM(YJ.組数_月計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.組数_月計_実績) / SUM(YJ.組数_月計_前年実績),4) * 100 END AS 組数_月計_前年比
    ,SUM(YJ.組数_月計_実績 - YJ.組数_月計_前年実績) AS  組数_月計_前年増減
SQL;
        $arrsumsql['経費_日計'] = <<<SQL
    ,SUM(YJ.経費_日計_予算) AS  経費_日計_予算
    ,SUM(YJ.経費_日計_実績) AS  経費_日計_実績
    ,CASE WHEN SUM(YJ.経費_日計_予算)=0 THEN 0 ELSE ROUND(SUM(YJ.経費_日計_実績) / SUM(YJ.経費_日計_予算),4) * 100 END AS 経費_日計_予算比
    ,SUM(YJ.経費_日計_実績 - YJ.経費_日計_予算) AS  経費_日計_予算増減
    ,SUM(YJ.経費_日計_前年実績) AS  経費_日計_前年実績
    ,CASE WHEN SUM(YJ.経費_日計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.経費_日計_実績) / SUM(YJ.経費_日計_前年実績),4) * 100 END AS 経費_日計_前年比
    ,SUM(YJ.経費_日計_実績 - YJ.経費_日計_前年実績) AS  経費_日計_前年増減
SQL;
        $arrsumsql['経費_月計'] = <<<SQL
    ,SUM(YJ.経費_月計_予算) AS  経費_月計_予算
    ,SUM(YJ.経費_月計_実績) AS  経費_月計_実績
    ,CASE WHEN SUM(YJ.経費_月計_予算)=0 THEN 0 ELSE ROUND(SUM(YJ.経費_月計_実績) / SUM(YJ.経費_月計_予算),4) * 100 END AS 経費_月計_予算比
    ,SUM(YJ.経費_月計_実績 - YJ.経費_月計_予算) AS  経費_月計_予算増減
    ,SUM(YJ.経費_月計_前年実績) AS  経費_月計_前年実績
    ,CASE WHEN SUM(YJ.経費_月計_前年実績)=0 THEN 0 ELSE ROUND(SUM(YJ.経費_月計_実績) / SUM(YJ.経費_月計_前年実績),4) * 100 END AS 経費_月計_前年比
    ,SUM(YJ.経費_月計_実績 - YJ.経費_月計_前年実績) AS  経費_月計_前年増減
SQL;
        return $arrsumsql ;
    }

    /**
     * 予実一覧企業設定 の取得
     * @param int $comCd
     * @return array
     */
    public function commonGetYojitsuConfig($comCd) : array
    {
        $sql=<<<SQL
select
     企業CD
    ,前年実績比較区分
    ,時系列前年項目ｸﾞﾙｰﾌﾟ区分
    ,時系列前年項目ｸﾞﾙｰﾌﾟ名称
from
	PO_M_予実一覧企業設定 WITH (NOLOCK)
where
	企業CD = :comCd
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCd', $comCd);

        return $stmt->selectArrayData();
    }

    /**
     * 予実一覧項目グループの取得
     * @param int $isKako   1:過去月度
     * @return string   予実一覧項目グループ
     */
    public function commonGetColGroupInfoList($comCd,$isKako) : array
    {
        $i = new CountUpIdx();

        $sql=<<<SQL
select
     GR.項目ｸﾞﾙｰﾌﾟ連番 AS 項目ｸﾞﾙｰﾌﾟ連番
    ,GR.項目ｸﾞﾙｰﾌﾟ名称 AS 項目ｸﾞﾙｰﾌﾟ名称
    ,GR.項目ｸﾞﾙｰﾌﾟ区分 AS 項目ｸﾞﾙｰﾌﾟ区分
    ,GR.日計月計区分   AS 日計月計区分
    ,GR.詳細項目区分   AS 詳細項目区分
    ,(select count(*)
    from
        PO_M_予実一覧項目 IK WITH (NOLOCK)
    where
        GR.企業CD = IK.企業CD
        and GR.項目ｸﾞﾙｰﾌﾟ連番 = IK.項目ｸﾞﾙｰﾌﾟ連番
    ) AS cnt
    ,CASE GR.項目ｸﾞﾙｰﾌﾟ区分
    WHEN 1 THEN '売上金額'
    WHEN 2 THEN '営業利益'
    WHEN 3 THEN '人件費'
    WHEN 4 THEN '仕入金額'
    WHEN 5 THEN '原価率'
    WHEN 6 THEN 'FL率'
    WHEN 7 THEN '客数'
    WHEN 8 THEN '組数'
    WHEN 9 THEN '経費'
    END + '_' +
    CASE GR.日計月計区分
    WHEN 1 THEN '日計'
    WHEN 2 THEN '月計'
    END AS grpnm
from
    PO_M_予実一覧項目ｸﾞﾙｰﾌﾟ GR WITH (NOLOCK)
where
    GR.企業CD = :comCd{$i}int
    --過去月度の場合は月計のみ
    and (:isKako{$i}int = 0 or (:isKako{$i}int = 1 and GR.日計月計区分 = 2))
order by
    GR.項目ｸﾞﾙｰﾌﾟ連番
SQL;

        return $this->prepareAndBindValueArray($sql, compact('comCd','isKako'))->selectArrayData();
    }

    /**
     * 予実一覧項目の取得
     * @param int $comCd   企業CD
     * @param int $isKako   1:過去月度
     * @return string   予実一覧項目
     */
    public function commonGetCellInfoList($comCd,$isKako) : array
    {
        $i = new CountUpIdx();

        $sql=<<<SQL
select
     IK.項目連番        AS 項目連番
    ,IK.項目名称        AS 項目名称
    ,IK.項目区分        AS 項目区分
    ,IK.閾値            AS 閾値
    ,IK.閾値比較区分    AS 閾値比較区分
    ,IK.表示位置区分    AS 表示位置区分
    ,IK.一覧表示区分    AS 一覧表示区分
    ,GR.詳細項目区分    AS 詳細項目区分
    ,'col' + CAST(IK.項目ｸﾞﾙｰﾌﾟ連番 AS VARCHAR) + CAST(IK.項目連番 AS VARCHAR) AS colkey
    ,CASE GR.項目ｸﾞﾙｰﾌﾟ区分
    WHEN 1 THEN '売上金額'
    WHEN 2 THEN '営業利益'
    WHEN 3 THEN '人件費'
    WHEN 4 THEN '仕入金額'
    WHEN 5 THEN '原価率'
    WHEN 6 THEN 'FL率'
    WHEN 7 THEN '客数'
    WHEN 8 THEN '組数'
    WHEN 9 THEN '経費'
    END + '_' +
    CASE GR.日計月計区分
    WHEN 1 THEN '日計'
    WHEN 2 THEN '月計'
    END + '_' +
    CASE IK.項目区分
    WHEN 1 THEN '予算'
    WHEN 2 THEN '実績'
    WHEN 3 THEN '予算比'
    WHEN 4 THEN '予算増減'
    WHEN 5 THEN '前年実績'
    WHEN 6 THEN '前年比'
    WHEN 7 THEN '前年増減'
    END AS dbcolnm
	,CASE GR.項目ｸﾞﾙｰﾌﾟ区分
	WHEN 5 THEN 1
	WHEN 6 THEN 1
	ELSE
		CASE IK.項目区分
		WHEN 3 THEN 1
		WHEN 6 THEN 1
		ELSE 0
		END
	END AS isPercent
from
    PO_M_予実一覧項目 IK WITH (NOLOCK)
    inner join PO_M_予実一覧項目ｸﾞﾙｰﾌﾟ GR WITH (NOLOCK)
                                on (GR.企業CD = IK.企業CD
                                    and GR.項目ｸﾞﾙｰﾌﾟ連番 = IK.項目ｸﾞﾙｰﾌﾟ連番)
where
    GR.企業CD = :comCd{$i}int
    --過去月度の場合は月計のみ
    and (:isKako{$i}int = 0 or (:isKako{$i}int = 1 and GR.日計月計区分 = 2))
SQL;

        return $this->prepareAndBindValueArray($sql, compact('comCd','isKako'))->selectArrayData();
    }

    /**
     * 予実一覧項目より検索対象を動的に作成
     * @param array $data    リクエスト
     * @param array $colgrps    「予実一覧項目グループの取得」結果
     * @param array $isSum    true...合計取得
     * @return string   動的クエリ
     */
    private function makeSqlStmtYojitsu($data,$colgrps,$isSum) : string
    {
        $sql ="";
        // sql群取得
        $hashsql=array();
        if($isSum) {
            $hashsql=$this->getYojitsuSumSqlStmts();
        } else {
            $hashsql=$this->getYojitsuSqlStmts();
        }

        foreach ($colgrps as $colgrp) {
            $key=$colgrp['grpnm'];
            // 店舗の場合は、仕入、経費額が本部と異なる
            // ⇒2:営業利益/4:仕入金額/5:原価率/6:FL率/9:経費
            // ⇒9:経費がなくなった
            if($data['userType']==UserType::TENPO
                && in_array($colgrp['項目ｸﾞﾙｰﾌﾟ区分'], [2,4,5,6])) {
                    $key .= "_TP";
            }
            if(array_key_exists($key,$hashsql)) {
                $sql .=$hashsql[$key] . PHP_EOL;
            }
        }
        return $sql ;
    }
    /**
     * Where句作成
     * @param array $data リクエスト
     * @return string   where句文字列
     */
    private function getWhere($data,$i) : string
    {
        $strwhere = "";
        $strwhere = "    YJ.企業CD=:comCd{$i}int ";
        $strwhere .= "and YJ.集計対象年月度 = :shimeYM{$i}str ";
        if(!empty($data['selGyotai'])) {
            $strwhere .= "and YJ.業態CD = :selGyotai{$i}int ";
        }
        if(!empty($data['selChiku'])) {
            $strwhere .= "and YJ.地区CD = :selChiku{$i}int ";
        }
        // 店舗区分：全て／既存店舗／新規店舗
        switch ($data['rdoTenpoKbn']) {
            case 0:
                // ・既存店舗    (開店1年以上)⇒1年前の月度以上 に仕様変更
                $strwhere .= "and YJ.開店日 < :tenpoKbnDate{$i}str ";
                break;
            case 1:
                // ・新規店舗    (開店1年未満)⇒1年前の月度未満に仕様変更
                $strwhere .= "and YJ.開店日 >= :tenpoKbnDate{$i}str ";
                break;
        }
        // FC区分：全て／直営店／FC店
        if($data['rdoFcKbn']>=0) {
            $strwhere .= "and YJ.真FC区分 = :rdoFcKbn{$i}int ";
        }
        // システム日付前日
        $strwhere .= "and YJ.集計対象年月日 = :lastDay{$i}str ";

        if($data['userType'] ==UserType::TENPO){
            // 店舗の場合
            $strwhere .= "and YJ.店舗CD = :brcCd{$i}int";
        }
        elseif($data['userType'] ==UserType::SVR){
            // SVの場合
            $strwhere .= <<<SQL
    and exists (
        select 'X'
        from
        M_SVR担当店舗 SV WITH (NOLOCK)
        where
        YJ.企業CD = SV.企業CD
        and YJ.店舗CD = SV.店舗CD
        and SV.ﾛｸﾞｲﾝ企業CD = :comCd{$i}int
        and SV.ﾛｸﾞｲﾝﾕｰｻﾞID = :usrId{$i}str
    )
SQL;
        }
        return $strwhere . PHP_EOL;
    }
    /**
     * @param array $data       リクエスト
     * @param array $colgrps   項目グループ
     * @return string   クエリ文字列
     */
    public function getYojitsuSql($data,$colgrps) : string
    {
        $i = new CountUpIdx();

        $sql="";
        // 店舗別  ----------------------
        $sql =<<<SQL
        select
             YJ.企業CD AS 企業CD
            ,YJ.店舗CD AS 店舗CD
            ,T.店舗名称 AS 店舗名
            ,2 AS sortKeiKbn
SQL;
        //
        switch ($data['rdoDisp']) {
            case 1:
                //表示形式＝「業態一覧」の場合
                $sql .= ",YJ.業態CD AS sortGrpKey" . PHP_EOL;
                break;
            case 2:
                //表示形式＝「地区一覧」の場合
                $sql .= ",YJ.地区CD AS sortGrpKey" . PHP_EOL;
                break;
            default:
                //表示形式＝「店舗一覧」または店舗ログインの場合
                $sql .= ",0 AS sortGrpKey" . PHP_EOL;
                break;
        }

        $sql .= $this->makeSqlStmtYojitsu($data,$colgrps,false);
        $sql .= <<<SQL
        from
            PO_予実一覧集計 YJ  WITH (NOLOCK)
            inner join M_店舗 T WITH (NOLOCK) on (YJ.企業CD = T.企業CD and YJ.店舗CD = T.店舗CD)
        where
SQL;
        $sql .= $this->getWhere($data,$i);

        if($data['rdoDisp']==0) {
            //表示形式＝「店舗一覧」の場合…企業計  ----------------------
            $sql .= "union all " . PHP_EOL;
            $sql .=<<<SQL
        select
             YJ.企業CD AS 企業CD
            ,0 AS 店舗CD
            ,'企業計' AS 店舗名
            ,1 AS sortKeiKbn
            ,0 AS sortGrpKey
SQL;
            $sql .= $this->makeSqlStmtYojitsu($data,$colgrps,true);
            $sql .= <<<SQL
        from
            PO_予実一覧集計 YJ  WITH (NOLOCK)
            inner join M_店舗 T WITH (NOLOCK) on (YJ.企業CD = T.企業CD and YJ.店舗CD = T.店舗CD)
        where
SQL;
            $sql .= $this->getWhere($data,$i);
            $sql .= <<<SQL
        group by
            YJ.企業CD
SQL;
        }
        elseif($data['rdoDisp']==1) {
            //表示形式＝「業態一覧」の場合…業態計  ----------------------
            $sql .= "union all " . PHP_EOL;
            $sql .=<<<SQL
        select
             YJ.企業CD AS 企業CD
            ,0 AS 店舗CD
            ,G.業態名称 + '　計' AS 店舗名
            ,1 AS sortKeiKbn
            ,YJ.業態CD AS sortGrpKey
SQL;
            $sql .= $this->makeSqlStmtYojitsu($data,$colgrps,true);
            $sql .= <<<SQL
        from
            PO_予実一覧集計 YJ  WITH (NOLOCK)
            inner join M_店舗 T WITH (NOLOCK) on (YJ.企業CD = T.企業CD and YJ.店舗CD = T.店舗CD)
            inner join M_業態 G WITH (NOLOCK)
                            on (YJ.企業CD = G.企業CD
                                and YJ.業態CD = G.業態CD)
        where
SQL;
            $sql .= $this->getWhere($data,$i);
            $sql .= <<<SQL
        group by
             YJ.企業CD
            ,YJ.業態CD
            ,G.業態名称
SQL;
        }
        elseif($data['rdoDisp']==2) {
            //表示形式＝「地区一覧」の場合…地区計  ----------------------
            $sql .= "union all " . PHP_EOL;
            $sql .=<<<SQL
        select
             YJ.企業CD AS 企業CD
            ,0 AS 店舗CD
            ,C.地区名称 + '　計' AS 店舗名
            ,1 AS sortKeiKbn
            ,YJ.地区CD AS sortGrpKey
SQL;
            $sql .= $this->makeSqlStmtYojitsu($data,$colgrps,true);
            $sql .= <<<SQL
        from
            PO_予実一覧集計 YJ  WITH (NOLOCK)
            inner join M_店舗 T WITH (NOLOCK) on (YJ.企業CD = T.企業CD and YJ.店舗CD = T.店舗CD)
            inner join M_地区 C WITH (NOLOCK)
                            on (YJ.企業CD = C.企業CD
                                and YJ.地区CD = C.地区CD)
        where
SQL;
            $sql .= $this->getWhere($data,$i);
            $sql .= <<<SQL
        group by
             YJ.企業CD
            ,YJ.地区CD
            ,C.地区名称
SQL;
        }
        // order by
        $sql .= PHP_EOL . "order by sortGrpKey,sortKeiKbn,店舗CD ";

        return $sql;
    }

    /**
     * 予実一覧集計の取得
     * @param array $data       リクエスト
     * @param array $colgrps    「予実一覧項目グループの取得」結果
     */
    public function commonGetYojitsuList($data,$colgrps) : array
    {
        $sql = $this->getYojitsuSql($data, $colgrps);

        //var_dump($sql);

        return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();

    }

    /**
     * 集計日時の取得
     * @param array $data
     * @return array
     */
    public function commonGetShukeiYmdhm($data) : array
    {
        $i = new CountUpIdx();
        $sql=<<<SQL
select
	FORMAT(処理開始時刻,'yyyy年MM月dd日') +
	CASE DATEPART(WEEKDAY,処理開始時刻)
	WHEN 1 THEN '(日)'
	WHEN 2 THEN '(月)'
	WHEN 3 THEN '(火)'
	WHEN 4 THEN '(水)'
	WHEN 5 THEN '(木)'
	WHEN 6 THEN '(金)'
	WHEN 7 THEN '(土)'
	END + ' ' +
	FORMAT(処理開始時刻,'HH:mm') + '時点' AS 集計日時
    ,処理中ﾌﾗｸﾞ AS 処理中ﾌﾗｸﾞ
from
	PO_予実集計実行管理  WITH (NOLOCK)
where
	企業CD = :comCd{$i}int
	and 集計対象年月度 = :shimeYM{$i}str
SQL;
        return $this->prepareAndBindValueArray($sql, $data)->selectArrayData();
    }
    /**
     * バッチが実行中チェック
     * @param int $comCd
     * @param string $shimeYM
     * @return bool true...実行中
     */
    public function commonIsBatchRunning($comCd,$shimeYM) : bool
    {
        $sql=<<<SQL
select top 1
    処理中ﾌﾗｸﾞ
from
	PO_予実集計実行管理  WITH (NOLOCK)
where
	企業CD = :comCd
	and 集計対象年月度 = :shimeYM
    and 処理中ﾌﾗｸﾞ=1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCd', $comCd);
        $stmt->bindStrValue('shimeYM', $shimeYM);

        return $stmt->selectExistData();
    }

    /**
     * 予実一覧集計データ存在チェック（過去データ存在チェック）
     * @param int $comCd
     * @param string $shimeYM
     * @param string $lastDay
     * @return bool true=データあり
     */
    public function commonIsExistYojitsuData($comCd,$shimeYM,$lastDay) : bool {
        $sql=<<<SQL
select top 1
    企業CD
from
	PO_予実一覧集計  WITH (NOLOCK)
where
	企業CD = :comCd
	and 集計対象年月度 = :shimeYM
    and 集計対象年月日 = :lastDay
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCd', $comCd);
        $stmt->bindStrValue('shimeYM', $shimeYM);
        $stmt->bindStrValue('lastDay', $lastDay);

        return $stmt->selectExistData();
    }

    private function findKoumokuGroupForTimeline(){

        $sql=<<<SQL
			select
			   GR.項目ｸﾞﾙｰﾌﾟ連番 AS 項目ｸﾞﾙｰﾌﾟ連番
			  ,GR.項目ｸﾞﾙｰﾌﾟ名称 AS 項目ｸﾞﾙｰﾌﾟ名称
			  ,GR.項目ｸﾞﾙｰﾌﾟ区分 AS 項目ｸﾞﾙｰﾌﾟ区分
			  ,GR.日計月計区分   AS 日計月計区分
			  ,GR.詳細項目区分   AS 詳細項目区分
			  ,(select count(*)
			  from
			    PO_M_予実一覧項目 IK WITH (NOLOCK)
			  where
			    GR.企業CD = IK.企業CD
			    and GR.項目ｸﾞﾙｰﾌﾟ連番 = IK.項目ｸﾞﾙｰﾌﾟ連番
			  	and IK.一覧表示区分 IN (0,2)
			  ) AS cnt
			    ,CASE GR.項目ｸﾞﾙｰﾌﾟ区分
			    WHEN 1 THEN '売上金額'
			    WHEN 2 THEN '営業利益'
			    WHEN 3 THEN '人件費'
			    WHEN 4 THEN '仕入金額'
			    WHEN 5 THEN '原価率'
			    WHEN 6 THEN 'FL率'
			    WHEN 7 THEN '客数'
			    WHEN 8 THEN '組数'
			    WHEN 9 THEN '経費'
			    END + '_' +
			    CASE GR.日計月計区分
			    WHEN 1 THEN '日計'
			    WHEN 2 THEN '月計'
			    END AS grpnm
			from
			  PO_M_予実一覧項目ｸﾞﾙｰﾌﾟ GR WITH (NOLOCK)
			where
			  GR.企業CD = :comCd  --ログイン企業CD
			order by
			  GR.項目ｸﾞﾙｰﾌﾟ連番
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('comCd', $this->getAspitSession()->workComCode());

        $group = $stmt->selectArrayData();

        if(empty($group)){
        	throw new AspitNoRecordException();
        }

        return Hash::remove($group, '{n}[cnt=0]');
    }


    private function findKoumokuForTimeline(){

        $sql=<<<SQL
			select
			   IK.項目連番        AS 項目連番
			  ,IK.項目名称        AS 項目名称
			  ,IK.項目区分        AS 項目区分
			  ,IK.閾値            AS 閾値
			  ,IK.閾値比較区分    AS 閾値比較区分
			  ,IK.表示位置区分    AS 表示位置区分
			  ,IK.一覧表示区分    AS 一覧表示区分
			  ,GR.詳細項目区分    AS 詳細項目区分
			  ,CASE GR.項目ｸﾞﾙｰﾌﾟ区分
			  WHEN 1 THEN '売上金額'
			  WHEN 2 THEN '営業利益'
			  WHEN 3 THEN '人件費'
			  WHEN 4 THEN '仕入金額'
			  WHEN 5 THEN '原価率'
			  WHEN 6 THEN 'FL率'
			  WHEN 7 THEN '客数'
			  WHEN 8 THEN '組数'
			  WHEN 9 THEN '経費'
			  END + '_' +
			  CASE GR.日計月計区分
			  WHEN 1 THEN '日計'
			  WHEN 2 THEN '月計'
			  END + '_' +
			  CASE IK.項目区分
			  WHEN 1 THEN '予算'
			  WHEN 2 THEN '実績'
			  WHEN 3 THEN '予算比'
			  WHEN 4 THEN '予算増減'
			  WHEN 5 THEN '前年実績'
			  WHEN 6 THEN '前年比'
			  WHEN 7 THEN '前年増減'
			  END AS 表示項目
			  ,GR.項目ｸﾞﾙｰﾌﾟ区分
			  ,CASE GR.項目ｸﾞﾙｰﾌﾟ区分
			  WHEN 1 THEN '売上金額'
			  WHEN 2 THEN '営業利益'
			  WHEN 3 THEN '人件費'
			  WHEN 4 THEN '仕入金額'
			  WHEN 5 THEN '原価率'
			  WHEN 6 THEN 'FL率'
			  WHEN 7 THEN '客数'
			  WHEN 8 THEN '組数'
			  WHEN 9 THEN '経費'
			  END + '_' +
			  CASE GR.日計月計区分
			  WHEN 1 THEN '日計'
			  WHEN 2 THEN '月計'
			  END AS grpnm
			  ,CASE GR.項目ｸﾞﾙｰﾌﾟ区分
			  WHEN 5 THEN 1
			  WHEN 6 THEN 1
			  ELSE
				  CASE IK.項目区分
				  WHEN 3 THEN 1
				  WHEN 6 THEN 1
				  ELSE 0
			  	END
			  END AS isPercent
			from
			  PO_M_予実一覧項目 IK WITH (NOLOCK)
			  inner join PO_M_予実一覧項目ｸﾞﾙｰﾌﾟ GR WITH (NOLOCK)
                            on (GR.企業CD = IK.企業CD
			                  and GR.項目ｸﾞﾙｰﾌﾟ連番 = IK.項目ｸﾞﾙｰﾌﾟ連番)
			where
			  GR.企業CD = :comCd  --ログイン企業CD
			  and IK.一覧表示区分 IN (0,2)
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('comCd', $this->getAspitSession()->workComCode());
        $koumoku = $stmt->selectArrayData();

        if(empty($koumoku)){
        	throw new AspitNoRecordException();
        }

        return $koumoku;
    }

    private function findKakoKoumokuForTimeline(){

        $sql=<<<SQL
			select
			   企業CD
			  ,時系列前年項目ｸﾞﾙｰﾌﾟ区分
			  ,時系列前年項目ｸﾞﾙｰﾌﾟ名称
			  ,CASE 時系列前年項目ｸﾞﾙｰﾌﾟ区分
			  WHEN 1 THEN '売上金額'
			  WHEN 2 THEN '仕入金額'
			  WHEN 3 THEN '人件費'
			  WHEN 4 THEN '経費'
			  WHEN 5 THEN '客数'
			  WHEN 6 THEN '組数'
			  WHEN 7 THEN '営業利益'
			  WHEN 8 THEN '原価率'
			  WHEN 9 THEN 'FL率'
			  WHEN 0 THEN '前年実績表示なし'
			  END + '_日計_前年実績' AS 前年項目日計
			  ,CASE 時系列前年項目ｸﾞﾙｰﾌﾟ区分
			  WHEN 1 THEN '売上金額'
			  WHEN 2 THEN '仕入金額'
			  WHEN 3 THEN '人件費'
			  WHEN 4 THEN '経費'
			  WHEN 5 THEN '客数'
			  WHEN 6 THEN '組数'
			  WHEN 7 THEN '営業利益'
			  WHEN 8 THEN '原価率'
			  WHEN 9 THEN 'FL率'
			  WHEN 0 THEN '前年実績表示なし'
			  END + '_月計_前年実績' AS 前年項目月計
			  ,CASE 時系列前年項目ｸﾞﾙｰﾌﾟ区分
			    WHEN 1 THEN '売上金額'
			    WHEN 2 THEN '営業利益'
			    WHEN 3 THEN '人件費'
			    WHEN 4 THEN '仕入金額'
			    WHEN 5 THEN '原価率'
			    WHEN 6 THEN 'FL率'
			    WHEN 7 THEN '客数'
			    WHEN 8 THEN '組数'
			    WHEN 9 THEN '経費'
			    END + '_日計' AS grpnm1
			  ,CASE 時系列前年項目ｸﾞﾙｰﾌﾟ区分
			    WHEN 1 THEN '売上金額'
			    WHEN 2 THEN '営業利益'
			    WHEN 3 THEN '人件費'
			    WHEN 4 THEN '仕入金額'
			    WHEN 5 THEN '原価率'
			    WHEN 6 THEN 'FL率'
			    WHEN 7 THEN '客数'
			    WHEN 8 THEN '組数'
			    WHEN 9 THEN '経費'
			    END + '_月計' AS grpnm2
			  ,時系列前年項目ｸﾞﾙｰﾌﾟ区分
			from
			  PO_M_予実一覧企業設定 WITH (NOLOCK)
			where
			  企業CD = :comCd  --ログイン企業CD
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('comCd', $this->getAspitSession()->workComCode());
        return $stmt->selectFirstRow();
    }

    private function findYojitsuTimelineData($data, $kakoKoumoku, $koumokuGroup) {
    	$i = new CountUpIdx();
    	$sqlStmts = $this->getYojitsuSumSqlStmts();
    	$sessionParams = ['comCd' => $this->getAspitSession()->workComCode()];

    	if(UserType::TENPO == $this->getAspitSession()->workUserType()){
    		$sessionParams['brcCd'] = $this->getAspitSession()->workBrcCode();
    	}
    	if(UserType::SVR == $this->getAspitSession()->workUserType()){
    	    $sessionParams['usrId'] = $this->getAspitSession()->logonUserId();
    	}

    	$data['targetGetsudo'] = date('Y/m', strtotime($data['targetYear'].'/'.$data['targetMonth'].'/01'));

    	$sql = <<< SQL
				SELECT YJ.集計対象年月日 AS 集計対象年月日
				,MAX(CASE DATEPART(WEEKDAY,YJ.集計対象年月日)
					WHEN 1 THEN '日'
					WHEN 2 THEN '月'
					WHEN 3 THEN '火'
					WHEN 4 THEN '水'
					WHEN 5 THEN '木'
					WHEN 6 THEN '金'
					WHEN 7 THEN '土'
				END) AS 曜日
	    		,MAX(IIF(HL.年月日 IS NOT NULL,1,0)) AS 祝日フラグ
SQL;
    	$koumokugroupNms = Hash::combine($koumokuGroup, '{n}.grpnm', '{n}.grpnm');
    	$koumokugroupNms += Hash::combine($kakoKoumoku, 'grpnm1', 'grpnm1');
    	$koumokugroupNms += Hash::combine($kakoKoumoku, 'grpnm2', 'grpnm2');
        foreach ($koumokugroupNms as $koumokuNm) {
        	if(UserType::TENPO == $this->getAspitSession()->workUserType() && array_key_exists($koumokuNm.'_TP',$sqlStmts)){
                $sql .=$sqlStmts[$koumokuNm.'_TP'] . PHP_EOL;
                continue;
        	}

            if(array_key_exists($koumokuNm,$sqlStmts)) {
                $sql .=$sqlStmts[$koumokuNm] . PHP_EOL;
            }
        }

    	$sql .= <<<SQL
				,MAX(YJ.前年年月日) AS 前年年月日
				,MAX(CASE DATEPART(WEEKDAY,YJ.前年年月日)
				WHEN 1 THEN '日'
				WHEN 2 THEN '月'
				WHEN 3 THEN '火'
				WHEN 4 THEN '水'
				WHEN 5 THEN '木'
				WHEN 6 THEN '金'
				WHEN 7 THEN '土'
				END) AS 前年曜日
				,MAX(IIF(ZHL.年月日 IS NOT NULL,1,0)) AS 前年祝日フラグ
SQL;

    	$sql .= <<<SQL
			from
				PO_予実一覧集計 YJ  WITH (NOLOCK)
				inner join M_店舗 T WITH (NOLOCK) on (YJ.企業CD = T.企業CD and YJ.店舗CD = T.店舗CD)
				left join M_祝祭日 HL WITH (NOLOCK) on (HL.年月日 = YJ.集計対象年月日)
				left join M_祝祭日 ZHL WITH (NOLOCK) on (ZHL.年月日 = YJ.前年年月日)
				inner join M_業態 G WITH (NOLOCK)
                                on (YJ.企業CD = G.企業CD
									and YJ.業態CD = G.業態CD)
				inner join M_地区 C WITH (NOLOCK)
                                on (YJ.企業CD = C.企業CD
									and YJ.地区CD = C.地区CD)
			where
				--企業CD
				YJ.企業CD=:comCd{$i}
SQL;
    	if(UserType::SVR == $this->getAspitSession()->workUserType()) {
    	$sql .= <<<SQL
				and exists (
					select 'X'
					from
					M_SVR担当店舗 SV WITH (NOLOCK)
					where
					YJ.企業CD = SV.企業CD
					and YJ.店舗CD = SV.店舗CD
					and SV.ﾛｸﾞｲﾝ企業CD = :comCd{$i}
					and SV.ﾛｸﾞｲﾝﾕｰｻﾞID = :usrId{$i}
				)
SQL;
    	}

    	if(!empty($data['chikuCd'])){
    		$sql .= <<<SQL
				--地区CD
				and C.地区CD= :chikuCd{$i}
SQL;
    	}
    	if(!empty($data['gyotaiCd'])){
    		$sql .= <<<SQL
				--業態CD
				and G.業態CD= :gyotaiCd{$i}
SQL;
    	}
    	if(!empty($data['brcCd']) || !empty($sessionParams['brcCd'])){
    		$sql .= <<<SQL
				--店舗CD
				and YJ.店舗CD= :brcCd{$i}
SQL;
    	}
   		$sql .= <<<SQL
				--年月度
				and YJ.集計対象年月度 = :targetGetsudo{$i}

			group by YJ.集計対象年月日
			order by YJ.集計対象年月日
SQL;
   		return $this->prepareAndBindValueArray($sql, $sessionParams + $data)->selectArrayData();
    }

    /**
     *
     * @param $data
     * @return string
     */
    public function findYojitsuTimeline($data){
    	$kakoKoumoku = $this->findKakoKoumokuForTimeline();
    	$koumoku = $this->findKoumokuForTimeline();
    	$koumokuGroup = $this->findKoumokuGroupForTimeline();
    	$koumokuDatas = "";

    	if(!empty($data)){
    		$koumokuDatas = $this->findYojitsuTimelineData($data,$kakoKoumoku ,$koumokuGroup);
    	}

    	return [$kakoKoumoku, $koumoku, $koumokuGroup, $koumokuDatas];
    }

    /**
     *
     * @param $data
     * @return string
     */
    public function findSyukeiName($data){
    	$data['comCd'] = $this->getAspitSession()->workComCode();
    	$i = new CountUpIdx();

    	if(!empty($data['brcCd']) || !empty($sessionParams['brcCd'])){
    		$sql = <<<SQL
				SELECT '【店舗名】' AS head , 店舗名称 AS name
				FROM M_店舗 WITH (NOLOCK)
				WHERE M_店舗.店舗CD = :brcCd{$i}
    			AND M_店舗.企業CD = :comCd{$i}
SQL;
    		return $this->prepareAndBindValueArray($sql, $data)->selectFirstRow();
    	}
    	if(!empty($data['chikuCd'])){
    		$sql = <<<SQL
				SELECT '【地区名】' AS head , 地区名称 AS name
				FROM M_地区 WITH (NOLOCK)
				WHERE M_地区.地区CD = :chikuCd{$i}
    			AND M_地区.企業CD = :comCd{$i}
SQL;
    		return $this->prepareAndBindValueArray($sql, $data)->selectFirstRow();
    	}
    	if(!empty($data['gyotaiCd'])){
    		$sql = <<<SQL
				SELECT '【業態名】' AS head , 業態名称 AS name
				FROM M_業態 WITH (NOLOCK)
				WHERE M_業態.業態CD = :gyotaiCd{$i}
    			AND M_業態.企業CD = :comCd{$i}
SQL;
    		return $this->prepareAndBindValueArray($sql, $data)->selectFirstRow();
    	}
   		$sql = <<<SQL
			SELECT '【企業名】' AS head , 企業名称 AS name
			FROM M_企業 WITH (NOLOCK)
			WHERE M_企業.企業CD = :comCd{$i}
SQL;
    	return $this->prepareAndBindValueArray($sql, $data)->selectFirstRow();
    }
}
