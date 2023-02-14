<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;

/**
 * 請求書発行基本情報設定DAO
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class Ashw001Dao extends BaseSeikyuDao
{
    /**
     * M_請求書発行基本設定 請求書書式リスト取得
     *
     * @return array 請求書書式=>請求書書式名のリスト
     */
    public function getSeikyushoKbnList(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
     [M_請求書発行基本設定].[請求書書式]
    ,[M_請求書発行基本設定].[請求書書式名]
FROM [dbo].[M_請求書発行基本設定] WITH (NOLOCK)
WHERE [M_請求書発行基本設定].[利用者区分] = :riyouKbn
AND [M_請求書発行基本設定].[階層1CD] = :kigyouCD
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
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
     * M_請求書発行個別設定 個別発行設定で使用されている書式のリスト
     *
     * @return array 請求書書式
     */
    public function getKobetsuSetteiList(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
     [請求書書式]
FROM [dbo].[M_請求書発行個別設定] WITH (NOLOCK)
WHERE [利用者区分] = :riyouKbn
AND [階層1CD] = :kigyouCD
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());

        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['請求書書式']] = $item['請求書書式'];
        }
        return $arrRet;
    }

    /**
     * M_請求書発行基本設定 請求書書式　現在の最大値取得
     *
     * @return string 現在の最大値
     */
    public function getSeikyushoKbnMax(): string
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
     ISNULL(MAX([M_請求書発行基本設定].[請求書書式]), 0)
FROM [dbo].[M_請求書発行基本設定] WITH (NOLOCK)
WHERE [M_請求書発行基本設定].[利用者区分] = :riyouKbn
AND [M_請求書発行基本設定].[階層1CD] = :kigyouCD
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());

        //データ取得
        return $objStmt->selectFirstData();
    }

    /**
     * M_請求書発行基本設定 初期値　請求書書式の基本情報取得
     *
     * @return array 選択した請求書書式の基本情報
     */
    public function getSeikyushoData(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [M_請求書発行基本設定].[利用者区分]
    , [M_請求書発行基本設定].[階層1CD]
    , [M_請求書発行基本設定].[請求書書式] AS sel_SeikyushoKubun
    , [M_請求書発行基本設定].[請求書書式名] AS txt_SeikyushoKubunName
    , [M_請求書発行基本設定].[登録番号] AS txt_TourokuNo
    , [M_請求書発行基本設定].[請求書ﾀｲﾄﾙ] AS txt_SeikyuTitle
    , [M_請求書発行基本設定].[請求書金額ﾀｲﾄﾙ] AS txt_SeikyuKingakuTitle
    , [M_請求書発行基本設定].[支払期限ﾀｲﾄﾙ] AS txt_ShiharaiKigenTitle
    , [M_請求書発行基本設定].[前回請求金額ﾀｲﾄﾙ] AS txt_ZenkaiSeikyu
    , [M_請求書発行基本設定].[前回入金額ﾀｲﾄﾙ] AS txt_ZenkaiNyukin
    , [M_請求書発行基本設定].[調整金額ﾀｲﾄﾙ] AS txt_Chousei
    , [M_請求書発行基本設定].[差引繰越金額ﾀｲﾄﾙ] AS txt_SashihikiKurikoshi
    , [M_請求書発行基本設定].[金額追加項目1] AS txt_Tsuika1
    , [M_請求書発行基本設定].[金額追加項目2] AS txt_Tsuika2
    , [M_請求書発行基本設定].[金額追加項目3] AS txt_Tsuika3
    , [M_請求書発行基本設定].[金額追加項目4] AS txt_Tsuika4
    , [M_請求書発行基本設定].[金額追加項目5] AS txt_Tsuika5
    , [M_請求書発行基本設定].[金額追加項目6] AS txt_Tsuika6
    , [M_請求書発行基本設定].[請求書敬称] AS sel_AtesakiKeishou
    , [M_請求書発行基本設定].[請求書文言] AS txt_SeikyuMongon
    , [M_請求書発行基本設定].[請求書備考] AS txa_Bikou
    , [M_請求書発行基本設定].[入金方法] AS sel_NyukinHoho
    , [M_請求書発行基本設定].[標準税区分] AS sel_ZeiKb
    , [M_請求書発行基本設定].[標準消費税端数処理区分] AS sel_ZeiHasuKb
    , [M_請求書発行基本設定].[標準消費税丸め単位区分] AS sel_ZeiMarumeKb
    , [M_請求書発行基本設定].[請求締区分] AS sel_SeikyuShimeKb
    , [M_請求書発行基本設定].[請求締日] AS txt_Shimebi
    , [M_請求書発行基本設定].[入金ｻｲﾄ区分] AS sel_NyukinSiteKb
    , [M_請求書発行基本設定].[入金ｻｲﾄ日付] AS txt_NyukinSiteDate
    , [M_請求書発行基本設定].[承認ﾌﾛｰ利用有無] AS sel_ShouninFlowRiyouUmu
    , [M_請求書発行基本設定].[標準消費税計算単位] AS sel_SeikyuTaxUnit
    , [M_請求書発行基本設定].[標準請求書出力ﾊﾟﾀｰﾝ] AS sel_SeikyuPattern
    , [M_請求書発行基本設定].[登録ﾕｰｻﾞID]
    , [M_請求書発行基本設定].[登録日時]
    , [M_請求書発行基本設定].[更新ﾕｰｻﾞID]
    , [M_請求書発行基本設定].[更新日時]
FROM [dbo].[M_請求書発行基本設定] WITH (NOLOCK)
WHERE [M_請求書発行基本設定].[利用者区分] = :riyouKbn
AND [M_請求書発行基本設定].[階層1CD] = :kigyouCD
ORDER BY [M_請求書発行基本設定].[請求書書式]
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //データ取得
        return $objStmt->selectFirstRow();
    }

    /**
     * M_請求書発行基本設定 選択した請求書書式の基本情報取得
     *
     * @return array 選択した請求書書式の基本情報
     */
    public function getselectSeikyushoData(array $arrDataParam): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [M_請求書発行基本設定].[利用者区分]
    , [M_請求書発行基本設定].[階層1CD]
    , [M_請求書発行基本設定].[請求書書式] AS sel_SeikyushoKubun
    , [M_請求書発行基本設定].[請求書書式名] AS txt_SeikyushoKubunName
    , ISNULL([M_請求書発行基本設定].[登録番号], '') AS txt_TourokuNo
    , [M_請求書発行基本設定].[請求書ﾀｲﾄﾙ] AS txt_SeikyuTitle
    , [M_請求書発行基本設定].[請求書金額ﾀｲﾄﾙ] AS txt_SeikyuKingakuTitle
    , [M_請求書発行基本設定].[支払期限ﾀｲﾄﾙ] AS txt_ShiharaiKigenTitle
    , [M_請求書発行基本設定].[前回請求金額ﾀｲﾄﾙ] AS txt_ZenkaiSeikyu
    , [M_請求書発行基本設定].[前回入金額ﾀｲﾄﾙ] AS txt_ZenkaiNyukin
    , [M_請求書発行基本設定].[調整金額ﾀｲﾄﾙ] AS txt_Chousei
    , [M_請求書発行基本設定].[差引繰越金額ﾀｲﾄﾙ] AS txt_SashihikiKurikoshi
    , ISNULL([M_請求書発行基本設定].[金額追加項目1], '') AS txt_Tsuika1
    , ISNULL([M_請求書発行基本設定].[金額追加項目2], '') AS txt_Tsuika2
    , ISNULL([M_請求書発行基本設定].[金額追加項目3], '') AS txt_Tsuika3
    , ISNULL([M_請求書発行基本設定].[金額追加項目4], '') AS txt_Tsuika4
    , ISNULL([M_請求書発行基本設定].[金額追加項目5], '') AS txt_Tsuika5
    , ISNULL([M_請求書発行基本設定].[金額追加項目6], '') AS txt_Tsuika6
    , [M_請求書発行基本設定].[請求書敬称] AS sel_AtesakiKeishou
    , ISNULL([M_請求書発行基本設定].[請求書文言], '') AS txt_SeikyuMongon
    , ISNULL([M_請求書発行基本設定].[請求書備考], '') AS txa_Bikou
    , [M_請求書発行基本設定].[入金方法] AS sel_NyukinHoho
    , [M_請求書発行基本設定].[標準税区分] AS sel_ZeiKb
    , [M_請求書発行基本設定].[標準消費税端数処理区分] AS sel_ZeiHasuKb
    , [M_請求書発行基本設定].[標準消費税丸め単位区分] AS sel_ZeiMarumeKb
    , [M_請求書発行基本設定].[請求締区分] AS sel_SeikyuShimeKb
    , [M_請求書発行基本設定].[請求締日] AS txt_Shimebi
    , [M_請求書発行基本設定].[入金ｻｲﾄ区分] AS sel_NyukinSiteKb
    , [M_請求書発行基本設定].[入金ｻｲﾄ日付] AS txt_NyukinSiteDate
    , [M_請求書発行基本設定].[承認ﾌﾛｰ利用有無] AS sel_ShouninFlowRiyouUmu
    , [M_請求書発行基本設定].[標準消費税計算単位] AS sel_SeikyuTaxUnit
    , [M_請求書発行基本設定].[標準請求書出力ﾊﾟﾀｰﾝ] AS sel_SeikyuPattern
    , [M_請求書発行基本設定].[登録ﾕｰｻﾞID]
    , [M_請求書発行基本設定].[登録日時]
    , [M_請求書発行基本設定].[更新ﾕｰｻﾞID]
    , [M_請求書発行基本設定].[更新日時]
FROM [dbo].[M_請求書発行基本設定] WITH (NOLOCK)
WHERE [M_請求書発行基本設定].[利用者区分] = :riyouKbn
AND [M_請求書発行基本設定].[階層1CD] = :kigyouCD
AND [M_請求書発行基本設定].[請求書書式] = :sel_SeikyushoKubun
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //請求書書式
        $objStmt->bindIntValue('sel_SeikyushoKubun', $arrDataParam['sel_SeikyushoKubun']);

        //データ取得
        return $objStmt->selectFirstRow();
    }


    /**
     * M_請求書発行基本設定 登録処理
     *
     * @param array $arrDataParam 登録データ配列
     * @return int 登録件数
     */
    public function insertSeikyuKihon(array $arrDataParam): int
    {
        //SQL構築
        $strSql = <<<SQL
INSERT INTO [dbo].[M_請求書発行基本設定] (
    [利用者区分]
    ,[階層1CD]
    ,[請求書書式]
    ,[請求書書式名]
    ,[登録番号]
    ,[請求書ﾀｲﾄﾙ]
    ,[請求書金額ﾀｲﾄﾙ]
    ,[支払期限ﾀｲﾄﾙ]
    ,[前回請求金額ﾀｲﾄﾙ]
    ,[前回入金額ﾀｲﾄﾙ]
    ,[調整金額ﾀｲﾄﾙ]
    ,[差引繰越金額ﾀｲﾄﾙ]
    ,[金額追加項目1]
    ,[金額追加項目2]
    ,[金額追加項目3]
    ,[金額追加項目4]
    ,[金額追加項目5]
    ,[金額追加項目6]
    ,[請求書敬称]
    ,[請求書文言]
    ,[請求書備考]
    ,[入金方法]
    ,[標準税区分]
    ,[標準消費税端数処理区分]
    ,[標準消費税丸め単位区分]
    ,[請求締区分]
    ,[請求締日]
    ,[入金ｻｲﾄ区分]
    ,[入金ｻｲﾄ日付]
    ,[承認ﾌﾛｰ利用有無]
    ,[標準消費税計算単位]
    ,[標準請求書出力ﾊﾟﾀｰﾝ]
    ,[登録ﾕｰｻﾞID]
    ,[登録日時]
    ,[更新ﾕｰｻﾞID]
    ,[更新日時]
) VALUES (
      :riyouKbn
      , :kigyouCD
      , :hdn_SeikyushoKubun_Shinki
      , :txt_SeikyushoKubunName
SQL;
        if(!empty($arrDataParam['txt_TourokuNo'])) {
            $strSql .= ", :txt_TourokuNo";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_SeikyuTitle'])) {
            $strSql .= ", :txt_SeikyuTitle";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_SeikyuKingakuTitle'])) {
            $strSql .= ", :txt_SeikyuKingakuTitle";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_ShiharaiKigenTitle'])) {
            $strSql .= ", :txt_ShiharaiKigenTitle";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_ZenkaiSeikyu'])) {
            $strSql .= ", :txt_ZenkaiSeikyu";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_ZenkaiNyukin'])) {
            $strSql .= ", :txt_ZenkaiNyukin";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_Chousei'])) {
            $strSql .= ", :txt_Chousei";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_SashihikiKurikoshi'])) {
            $strSql .= ", :txt_SashihikiKurikoshi";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_Tsuika1'])) {
            $strSql .= ", :txt_Tsuika1";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_Tsuika2'])) {
            $strSql .= ", :txt_Tsuika2";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_Tsuika3'])) {
            $strSql .= ", :txt_Tsuika3";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_Tsuika4'])) {
            $strSql .= ", :txt_Tsuika4";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_Tsuika5'])) {
            $strSql .= ", :txt_Tsuika5";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txt_Tsuika6'])) {
            $strSql .= ", :txt_Tsuika6";
        } else {
            $strSql .= ", NULL";
        }
$strSql .= <<<SQL
    , :sel_AtesakiKeishou
SQL;
        if(!empty($arrDataParam['txt_SeikyuMongon'])) {
            $strSql .= ", :txt_SeikyuMongon";
        } else {
            $strSql .= ", NULL";
        }
        if(!empty($arrDataParam['txa_Bikou'])) {
            $strSql .= ", :txa_Bikou";
        } else {
            $strSql .= ", NULL";
        }
$strSql .= <<<SQL
    , :sel_NyukinHoho
    , :sel_ZeiKb
    , :sel_ZeiHasuKb
    , :sel_ZeiMarumeKb
    , :sel_SeikyuShimeKb
    , :txt_Shimebi
    , :sel_NyukinSiteKb
    , :txt_NyukinSiteDate
    , :sel_ShouninFlowRiyouUmu
    , :sel_SeikyuTaxUnit
    , :sel_SeikyuPattern
    , :insertUserId
    , GetDate()
    , :updateUserId
    , GetDate()
)
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        //請求書書式
        $objStmt->bindIntValue('hdn_SeikyushoKubun_Shinki', $arrDataParam['hdn_SeikyushoKubun_Shinki']);
        //請求書書式名
        $objStmt->bindStrValue('txt_SeikyushoKubunName', $arrDataParam['txt_SeikyushoKubunName']);
        //登録番号
        if(!empty($arrDataParam['txt_TourokuNo'])) {
            $objStmt->bindStrValue('txt_TourokuNo', $arrDataParam['txt_TourokuNo']);
        }
        //請求書ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_SeikyuTitle'])) {
            $objStmt->bindStrValue('txt_SeikyuTitle', $arrDataParam['txt_SeikyuTitle']);
        }
        //請求書金額ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_SeikyuKingakuTitle'])) {
            $objStmt->bindStrValue('txt_SeikyuKingakuTitle', $arrDataParam['txt_SeikyuKingakuTitle']);
        }
        //支払期限ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_ShiharaiKigenTitle'])) {
            $objStmt->bindStrValue('txt_ShiharaiKigenTitle', $arrDataParam['txt_ShiharaiKigenTitle']);
        }
        //前回請求金額ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_ZenkaiSeikyu'])) {
            $objStmt->bindStrValue('txt_ZenkaiSeikyu', $arrDataParam['txt_ZenkaiSeikyu']);
        }
        //前回入金額ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_ZenkaiNyukin'])) {
            $objStmt->bindStrValue('txt_ZenkaiNyukin', $arrDataParam['txt_ZenkaiNyukin']);
        }
        //調整金額ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_Chousei'])) {
            $objStmt->bindStrValue('txt_Chousei', $arrDataParam['txt_Chousei']);
        }
        //差引繰越金額ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_SashihikiKurikoshi'])) {
            $objStmt->bindStrValue('txt_SashihikiKurikoshi', $arrDataParam['txt_SashihikiKurikoshi']);
        }
        //金額追加項目1
        if(!empty($arrDataParam['txt_Tsuika1'])) {
            $objStmt->bindStrValue('txt_Tsuika1', $arrDataParam['txt_Tsuika1']);
        }
        //金額追加項目2
        if(!empty($arrDataParam['txt_Tsuika2'])) {
            $objStmt->bindStrValue('txt_Tsuika2', $arrDataParam['txt_Tsuika2']);
        }
        //金額追加項目3
        if(!empty($arrDataParam['txt_Tsuika3'])) {
            $objStmt->bindStrValue('txt_Tsuika3', $arrDataParam['txt_Tsuika3']);
        }
        //金額追加項目4
        if(!empty($arrDataParam['txt_Tsuika4'])) {
            $objStmt->bindStrValue('txt_Tsuika4', $arrDataParam['txt_Tsuika4']);
        }
        //金額追加項目5
        if(!empty($arrDataParam['txt_Tsuika5'])) {
            $objStmt->bindStrValue('txt_Tsuika5', $arrDataParam['txt_Tsuika5']);
        }
        //金額追加項目6
        if(!empty($arrDataParam['txt_Tsuika6'])) {
            $objStmt->bindStrValue('txt_Tsuika6', $arrDataParam['txt_Tsuika6']);
        }
        //請求書敬称
        $objStmt->bindDecValue('sel_AtesakiKeishou', $arrDataParam['sel_AtesakiKeishou']);
        //請求書文言
        if(!empty($arrDataParam['txt_SeikyuMongon'])) {
            $objStmt->bindStrValue('txt_SeikyuMongon', $arrDataParam['txt_SeikyuMongon']);
        }
        //請求書備考
        if(!empty($arrDataParam['txa_Bikou'])) {
            $objStmt->bindStrValue('txa_Bikou', $arrDataParam['txa_Bikou']);
        }
        //入金方法
        $objStmt->bindIntValue('sel_NyukinHoho', $arrDataParam['sel_NyukinHoho']);
        //標準課税区分
        $objStmt->bindIntValue('sel_ZeiKb', $arrDataParam['sel_ZeiKb']);
        //標準消費税端数処理区分
        $objStmt->bindIntValue('sel_ZeiHasuKb', $arrDataParam['sel_ZeiHasuKb']);
        //標準消費税丸め単位区分
        $objStmt->bindIntValue('sel_ZeiMarumeKb', $arrDataParam['sel_ZeiMarumeKb']);
        //請求締区分
        $objStmt->bindIntValue('sel_SeikyuShimeKb', $arrDataParam['sel_SeikyuShimeKb']);
        //請求締日
        if(!empty($arrDataParam['txt_Shimebi'])) {
            $objStmt->bindIntValue('txt_Shimebi', $arrDataParam['txt_Shimebi']);
        } else {
            $objStmt->bindIntValue('txt_Shimebi', '0');
        }
        //入金ｻｲﾄ区分
        $objStmt->bindIntValue('sel_NyukinSiteKb', $arrDataParam['sel_NyukinSiteKb']);
        // 入金ｻｲﾄ日付
        if(!empty($arrDataParam['txt_NyukinSiteDate'])) {
            $objStmt->bindIntValue('txt_NyukinSiteDate', $arrDataParam['txt_NyukinSiteDate']);
        } else {
            $objStmt->bindIntValue('txt_NyukinSiteDate', '99');
        }
        //承認ﾌﾛｰ利用有無
        $objStmt->bindIntValue('sel_ShouninFlowRiyouUmu', $arrDataParam['sel_ShouninFlowRiyouUmu']);
        //標準消費税計算単位
        $objStmt->bindIntValue('sel_SeikyuTaxUnit', $arrDataParam['sel_SeikyuTaxUnit']);
        //標準請求書出力ﾊﾟﾀｰﾝ
        $objStmt->bindStrValue('sel_SeikyuPattern', $arrDataParam['sel_SeikyuPattern']);
        //登録ユーザID
        $objStmt->bindStrValue('insertUserId', $this->getAspitSession()->logonUserId());
        //更新ユーザID
        $objStmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());

        //INSERT実行
        return $objStmt->executeSql();
    }

    /**
     * M_請求書発行基本設定 更新処理
     *
     * @param array $arrDataParam 登録データ配列
     * @return int 登録件数
     */
    public function updateSeikyuKihon(array $arrDataParam): int
    {
        //SQL構築
        $strSql = <<<SQL
UPDATE [dbo].[M_請求書発行基本設定]
SET  [登録番号]
SQL;
    if(!empty($arrDataParam['txt_TourokuNo'])) {
        $strSql .= " = :txt_TourokuNo";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[請求書ﾀｲﾄﾙ]
SQL;
    if(!empty($arrDataParam['txt_SeikyuTitle'])) {
        $strSql .= " = :txt_SeikyuTitle";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[請求書金額ﾀｲﾄﾙ]
SQL;
    if(!empty($arrDataParam['txt_SeikyuKingakuTitle'])) {
        $strSql .= " = :txt_SeikyuKingakuTitle";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[支払期限ﾀｲﾄﾙ]
SQL;
    if(!empty($arrDataParam['txt_ShiharaiKigenTitle'])) {
        $strSql .= " = :txt_ShiharaiKigenTitle";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[前回請求金額ﾀｲﾄﾙ]
SQL;
    if(!empty($arrDataParam['txt_ZenkaiSeikyu'])) {
        $strSql .= " = :txt_ZenkaiSeikyu";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[前回入金額ﾀｲﾄﾙ]
SQL;
    if(!empty($arrDataParam['txt_ZenkaiNyukin'])) {
        $strSql .= " = :txt_ZenkaiNyukin";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[調整金額ﾀｲﾄﾙ]
SQL;
    if(!empty($arrDataParam['txt_Chousei'])) {
        $strSql .= " = :txt_Chousei";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[差引繰越金額ﾀｲﾄﾙ]
SQL;
    if(!empty($arrDataParam['txt_SashihikiKurikoshi'])) {
        $strSql .= " = :txt_SashihikiKurikoshi";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[金額追加項目1]
SQL;
    if(!empty($arrDataParam['txt_Tsuika1'])) {
        $strSql .= " = :txt_Tsuika1";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[金額追加項目2]
SQL;
    if(!empty($arrDataParam['txt_Tsuika2'])) {
        $strSql .= " = :txt_Tsuika2";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[金額追加項目3]
SQL;
    if(!empty($arrDataParam['txt_Tsuika3'])) {
        $strSql .= " = :txt_Tsuika3";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[金額追加項目4]
SQL;
    if(!empty($arrDataParam['txt_Tsuika4'])) {
        $strSql .= " = :txt_Tsuika4";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[金額追加項目5]
SQL;
    if(!empty($arrDataParam['txt_Tsuika5'])) {
        $strSql .= " = :txt_Tsuika5";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[金額追加項目6]
SQL;
    if(!empty($arrDataParam['txt_Tsuika6'])) {
        $strSql .= " = :txt_Tsuika6";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[請求書敬称] = :sel_AtesakiKeishou
    ,[請求書文言]
SQL;
    if(!empty($arrDataParam['txt_SeikyuMongon'])) {
        $strSql .= " = :txt_SeikyuMongon";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
    ,[請求書備考]
SQL;
    if(!empty($arrDataParam['txa_Bikou'])) {
        $strSql .= " = :txa_Bikou";
    } else {
        $strSql .= " = NULL";
    }
$strSql .= <<<SQL
,[入金方法] = :sel_NyukinHoho
,[標準税区分] = :sel_ZeiKb
,[標準消費税端数処理区分] = :sel_ZeiHasuKb
,[標準消費税丸め単位区分] = :sel_ZeiMarumeKb
,[請求締区分] = :sel_SeikyuShimeKb
,[請求締日] = :txt_Shimebi
,[入金ｻｲﾄ区分] = :sel_NyukinSiteKb
,[入金ｻｲﾄ日付] = :txt_NyukinSiteDate
,[承認ﾌﾛｰ利用有無] = :sel_ShouninFlowRiyouUmu
,[標準消費税計算単位] = :sel_SeikyuTaxUnit
,[標準請求書出力ﾊﾟﾀｰﾝ] = :sel_SeikyuPattern
,[更新ﾕｰｻﾞID] = :updateUserId
,[更新日時] = GetDate()
WHERE  [利用者区分] = :riyouKbn
    AND [階層1CD] = :kigyouCD
    AND [請求書書式] = :sel_SeikyushoKubun
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        //請求書書式
        $objStmt->bindIntValue('sel_SeikyushoKubun', $arrDataParam['sel_SeikyushoKubun']);
        //登録番号
        if(!empty($arrDataParam['txt_TourokuNo'])) {
            $objStmt->bindStrValue('txt_TourokuNo', $arrDataParam['txt_TourokuNo']);
        }
        //請求書ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_SeikyuTitle'])) {
            $objStmt->bindStrValue('txt_SeikyuTitle', $arrDataParam['txt_SeikyuTitle']);
        }
        //請求書金額ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_SeikyuKingakuTitle'])) {
            $objStmt->bindStrValue('txt_SeikyuKingakuTitle', $arrDataParam['txt_SeikyuKingakuTitle']);
        }
        //支払期限ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_ShiharaiKigenTitle'])) {
            $objStmt->bindStrValue('txt_ShiharaiKigenTitle', $arrDataParam['txt_ShiharaiKigenTitle']);
        }
        //前回請求金額ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_ZenkaiSeikyu'])) {
            $objStmt->bindStrValue('txt_ZenkaiSeikyu', $arrDataParam['txt_ZenkaiSeikyu']);
        }
        //前回入金額ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_ZenkaiNyukin'])) {
            $objStmt->bindStrValue('txt_ZenkaiNyukin', $arrDataParam['txt_ZenkaiNyukin']);
        }
        //調整金額ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_Chousei'])) {
            $objStmt->bindStrValue('txt_Chousei', $arrDataParam['txt_Chousei']);
        }
        //差引繰越金額ﾀｲﾄﾙ
        if(!empty($arrDataParam['txt_SashihikiKurikoshi'])) {
            $objStmt->bindStrValue('txt_SashihikiKurikoshi', $arrDataParam['txt_SashihikiKurikoshi']);
        }
        //金額追加項目1
        if(!empty($arrDataParam['txt_Tsuika1'])) {
            $objStmt->bindStrValue('txt_Tsuika1', $arrDataParam['txt_Tsuika1']);
        }
        //金額追加項目2
        if(!empty($arrDataParam['txt_Tsuika2'])) {
            $objStmt->bindStrValue('txt_Tsuika2', $arrDataParam['txt_Tsuika2']);
        }
        //金額追加項目3
        if(!empty($arrDataParam['txt_Tsuika3'])) {
            $objStmt->bindStrValue('txt_Tsuika3', $arrDataParam['txt_Tsuika3']);
        }
        //金額追加項目4
        if(!empty($arrDataParam['txt_Tsuika4'])) {
            $objStmt->bindStrValue('txt_Tsuika4', $arrDataParam['txt_Tsuika4']);
        }
        //金額追加項目5
        if(!empty($arrDataParam['txt_Tsuika5'])) {
            $objStmt->bindStrValue('txt_Tsuika5', $arrDataParam['txt_Tsuika5']);
        }
        //金額追加項目6
        if(!empty($arrDataParam['txt_Tsuika6'])) {
            $objStmt->bindStrValue('txt_Tsuika6', $arrDataParam['txt_Tsuika6']);
        }
        //請求書敬称
        $objStmt->bindDecValue('sel_AtesakiKeishou', $arrDataParam['sel_AtesakiKeishou']);
        //請求書文言
        if(!empty($arrDataParam['txt_SeikyuMongon'])) {
            $objStmt->bindStrValue('txt_SeikyuMongon', $arrDataParam['txt_SeikyuMongon']);
        }
        //請求書備考
        if(!empty($arrDataParam['txa_Bikou'])) {
            $objStmt->bindStrValue('txa_Bikou', $arrDataParam['txa_Bikou']);
        }
        //入金方法
        $objStmt->bindIntValue('sel_NyukinHoho', $arrDataParam['sel_NyukinHoho']);
        //標準課税区分
        $objStmt->bindIntValue('sel_ZeiKb', $arrDataParam['sel_ZeiKb']);
        //標準消費税端数処理区分
        $objStmt->bindIntValue('sel_ZeiHasuKb', $arrDataParam['sel_ZeiHasuKb']);
        //標準消費税丸め単位区分
        $objStmt->bindIntValue('sel_ZeiMarumeKb', $arrDataParam['sel_ZeiMarumeKb']);
        //請求締区分
        $objStmt->bindIntValue('sel_SeikyuShimeKb', $arrDataParam['sel_SeikyuShimeKb']);
        //請求締日
        if(!empty($arrDataParam['txt_Shimebi'])) {
            $objStmt->bindIntValue('txt_Shimebi', $arrDataParam['txt_Shimebi']);
        } else {
            $objStmt->bindIntValue('txt_Shimebi', '0');
        }
        //入金ｻｲﾄ区分
        $objStmt->bindIntValue('sel_NyukinSiteKb', $arrDataParam['sel_NyukinSiteKb']);
        // 入金ｻｲﾄ日付
        if(!empty($arrDataParam['txt_NyukinSiteDate'])) {
            $objStmt->bindIntValue('txt_NyukinSiteDate', $arrDataParam['txt_NyukinSiteDate']);
        } else {
            $objStmt->bindIntValue('txt_NyukinSiteDate', '99');
        }
        //承認ﾌﾛｰ利用有無
        $objStmt->bindIntValue('sel_ShouninFlowRiyouUmu', $arrDataParam['sel_ShouninFlowRiyouUmu']);
        //標準消費税計算単位
        $objStmt->bindIntValue('sel_SeikyuTaxUnit', $arrDataParam['sel_SeikyuTaxUnit']);
        //標準請求書出力ﾊﾟﾀｰﾝ
        $objStmt->bindStrValue('sel_SeikyuPattern', $arrDataParam['sel_SeikyuPattern']);
        //更新ユーザID
        $objStmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());

        //UPDATE実行
        return $objStmt->executeSql();
    }

    /**
     * M_請求書発行基本設定 削除処理
     *
     * @param array $arrDataParam 登録データ配列
     * @return int 登録件数
     */
    public function deleteSeikyuKihon(array $arrDataParam): int
    {
        //SQL構築
        $strSql = <<<SQL
DELETE [dbo].[M_請求書発行基本設定]
WHERE  [利用者区分] = :riyouKbn
    AND [階層1CD] = :kigyouCD
    AND [請求書書式] = :sel_SeikyushoKubun
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        //請求書書式
        $objStmt->bindIntValue('sel_SeikyushoKubun', $arrDataParam['sel_SeikyushoKubun']);

        //DELETE実行
        return $objStmt->executeSql();
    }
}
