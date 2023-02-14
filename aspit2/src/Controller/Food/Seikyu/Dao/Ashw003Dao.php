<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;

/**
 * 請求書発行個別設定マスタ入力のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 金城栄志郎
 */
class Ashw003Dao extends BaseSeikyuDao
{
    /**
     * M_請求書発行 取得処理
     *
     * @param array $arrDataParams
     * @param array $arrPostParams
     * @return array 表示用データ
     * @throws AspitException DBエラー発生時
     */
    public function getSeikyusyoKihonData(array $arrDataParams, array $arrPostParams = Null): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [標準消費税計算単位]
    ,[標準請求書出力パターン]
    ,[標準消費税丸め単位区分]
    ,[標準消費税端数処理区分]
    ,[入金方法]
    ,[請求締区分]
    ,[請求締日]
    ,[入金ｻｲﾄ区分]
    ,[入金ｻｲﾄ日付]
    ,[承認フロー利用有無]
FROM
    [M_請求書発行基本設定] WITH(NOLOCK)
WHERE
    [利用者区分] = :userType
AND [階層1CD] = :kigyoCD
SQL;

        //書式変更時のみ取得
        if (!is_null($arrPostParams['syoshiki']))
        $strSql .= ' AND [請求書書式] = :syoshiki ';

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindIntValue('kigyoCD', $this->getAspitSession()->workComCode());

        //書式変更時のみ取得
        if (!is_null($arrPostParams['syoshiki']))
            $objStmt->bindIntValue('syoshiki', $arrPostParams['syoshiki'] );
        //データ取得
        $arrData = $objStmt->selectArrayData();
        foreach($arrData as $item) {
            $arrDataParams['sel_seikyu_tax_unit'] = $item['標準消費税計算単位'];
            $arrDataParams['sel_seikyu_pattern'] = $item['標準請求書出力パターン'];
            $arrDataParams['sel_zei_marume_kb'] = $item['標準消費税丸め単位区分'];
            $arrDataParams['sel_zei_hasu_kb'] = $item['標準消費税端数処理区分'];
            $arrDataParams['sel_nyukin_hoho'] = $item['入金方法'];
            $arrDataParams['sel_seikyu_shime_kb'] = $item['請求締区分'];
            $arrDataParams['txt_shimebi'] = $item['請求締日'];
            $arrDataParams['sel_nyukin_site_kb'] = $item['入金ｻｲﾄ区分'];
            $arrDataParams['txt_nyukin_site_dt'] = $item['入金ｻｲﾄ日付'];
            $arrDataParams['sel_syonin_flow'] = $item['承認フロー利用有無'];
        }
        $arrDataParams['form_type'] = 'insert';
        return $arrDataParams;
    }

    /**
     * M_請求書発行 取得処理
     *
     * @param array $arrDataParams
     * @param array $arrPostParams
     * @return array 表示用データ
     * @throws AspitException DBエラー発生時
     */
    public function getSeikyusyoHakkoData(array $arrDataParams, array $arrPostParams): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
     [発行設定].[消費税計算単位]
    ,[発行設定].[請求書出力ﾊﾟﾀｰﾝ]
    ,[基本設定].[標準税区分]
    ,[発行設定].[消費税計算区分]
    ,[発行設定].[消費税丸め単位区分]
    ,[発行設定].[消費税端数処理区分]
    ,[発行設定].[入金方法]
    ,[基本設定].[請求締区分]
    ,[発行設定].[請求締日]
    ,[発行設定].[入金ｻｲﾄ区分]
    ,[発行設定].[入金ｻｲﾄ日付]
    ,[発行設定].[承認ﾌﾛｰ利用有無]
FROM
    [M_請求書発行個別設定] AS [発行設定] WITH(NOLOCK)
LEFT OUTER JOIN
    [M_請求書発行基本設定] AS [基本設定] WITH(NOLOCK)
ON
    [発行設定].[利用者区分] = [基本設定].[利用者区分]
AND [発行設定].[階層1CD] = [基本設定].[階層1CD]
AND [発行設定].[請求書書式] = [基本設定].[請求書書式]
WHERE
    [発行設定].[利用者区分] = :userType
AND [発行設定].[階層1CD] = :kigyoCD
AND [発行設定].[受取利用者区分] = :uketoriUserType
AND [発行設定].[受取階層1CD] = :uketoriKigyoCD
AND [発行設定].[請求書書式] = :syoshiki
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindIntValue('kigyoCD', $this->getAspitSession()->workComCode());
        $objStmt->bindIntValue('uketoriUserType', (int)$arrPostParams['hid_Key1']);
        $objStmt->bindIntValue('uketoriKigyoCD', (int)$arrPostParams['hid_Key2']);
        $objStmt->bindIntValue('syoshiki', (int)$arrPostParams['hid_Key3']);

        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrDataParams = [];
        foreach($arrData as $item) {
            $arrDataParams['sel_seikyu_tax_unit'] = $item['消費税計算単位'];
            $arrDataParams['sel_seikyu_pattern'] = $item['請求書出力ﾊﾟﾀｰﾝ'];
            $arrDataParams['sel_zei_calc_kb'] = $item['消費税計算区分'];
            $arrDataParams['sel_zei_marume_kb'] = $item['消費税丸め単位区分'];
            $arrDataParams['sel_zei_hasu_kb'] = $item['消費税端数処理区分'];
            $arrDataParams['sel_nyukin_hoho'] = $item['入金方法'];
            $arrDataParams['sel_seikyu_shime_kb'] = $item['請求締区分'];
            $arrDataParams['txt_shimebi'] = $item['請求締日'];
            $arrDataParams['sel_nyukin_site_kb'] = $item['入金ｻｲﾄ区分'];
            $arrDataParams['txt_nyukin_site_dt'] = $item['入金ｻｲﾄ日付'];
            $arrDataParams['sel_syonin_flow'] = $item['承認ﾌﾛｰ利用有無'];
        }
        $arrDataParams['sel_Syoshiki'] = $arrPostParams['hid_Key3'];
        $arrDataParams['sel_Uketori'] = $arrPostParams['hid_Key2'];
        $arrDataParams['form_type'] = 'update';
        return $arrDataParams;
    }

    /*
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
   ,[K].[受取先利用者区分]
FROM [M_請求書契約] K WITH (NOLOCK)
INNER JOIN [M_請求階層1] M
ON [K].[受取先利用者区分] = [M].[利用者区分]
AND [K].[受取先階層1CD] = [M].[階層1CD]
WHERE [K].[利用者区分] = :userType
AND [K].[階層1CD] = :kigyoCD
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());

        //データ取得
        $arrData = $objStmt->selectArrayData();
        return $arrData;
   }

    /**
     *
     * 請求書書式名 取得処理
     *
     * @return array 仕入先CD=>仕入先略称のリスト
     * @throws AspitException DBエラー発生時
     */
    public function getSeikyusyoKbnList(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT [請求書書式]
      ,[請求書書式名]
  FROM [M_請求書発行基本設定] WITH (NOLOCK)
WHERE [利用者区分] = :userType
AND [階層1CD] = :kigyoCD
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        $objStmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());

        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['請求書書式']] = $item['請求書書式名'];
        }
        return $arrRet;
    }

    /**
     *
     * M_請求書発行個別設定 登録処理
     *
     * @param array $arrDataParams
     * @return int 処理件数
     */
    public function insertSeikyusyoHakko(array $arrDataParams): int
    {
        //SQL構築
        $strSql = <<<SQL
INSERT INTO [M_請求書発行個別設定]
           ([利用者区分]
           ,[階層1CD]
           ,[請求書書式]
           ,[受取利用者区分]
           ,[受取階層1CD]
           ,[消費税計算単位]
           ,[請求書出力ﾊﾟﾀｰﾝ]
           ,[消費税計算区分]
           ,[消費税端数処理区分]
           ,[消費税丸め単位区分]
           ,[入金方法]
           ,[請求締区分]
           ,[請求締日]
           ,[入金ｻｲﾄ区分]
           ,[入金ｻｲﾄ日付]
           ,[承認ﾌﾛｰ利用有無]
           ,[登録ﾕｰｻﾞID]
           ,[登録日時]
           ,[更新ﾕｰｻﾞID]
           ,[更新日時])
     VALUES
           (:userType
           ,:kigyoCD
           ,:syoshiki
           ,:uketoriUserType
           ,:uketoriKigyoCD
           ,:seikyuTaxUnit
           ,:seikyuPattern
           ,:zeiCalcKbn
           ,:zeiHasuKb
           ,:zeiMarumeKb
           ,:nyukinHoho
           ,:shimeKb
           ,:shimeDate
           ,:siteKb
           ,:siteDate
           ,:syoninFlow
           ,:insertUser
           ,getDate()
           ,:updateUser
           ,getDate())
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());

        $arrUketoriVal = explode(',',$arrDataParams['sel_Uketori']);

        //書式
        $objStmt->bindIntValue('syoshiki', $arrDataParams['sel_Syoshiki']);
        //受取側（利用者区分）
        $objStmt->bindIntValue('uketoriUserType', $arrUketoriVal[1] );
        //受取側（階層1CD）
        $objStmt->bindIntValue('uketoriKigyoCD', $arrUketoriVal[0]);
        //消費税計算単位
        $objStmt->bindIntValue('seikyuTaxUnit', $arrDataParams['sel_seikyu_tax_unit']);
        //請求書出力パターン
        $objStmt->bindStrValue('seikyuPattern', $arrDataParams['sel_seikyu_pattern']);
        //消費税計算区分
        $objStmt->bindStrValue('zeiCalcKbn', $arrDataParams['sel_zei_calc_kb']);
        //消費税丸め単位
        $objStmt->bindIntValue('zeiHasuKb', $arrDataParams['sel_zei_hasu_kb']);
        //消費税端数処理
        $objStmt->bindIntValue('zeiMarumeKb', $arrDataParams['sel_zei_marume_kb']);
        //入金方法
        if(empty($arrDataParams['sel_nyukin_hoho'])){
            //NULL許可されていないため0をセット
            $objStmt->bindIntValue('nyukinHoho', 0);
        }else{
            $objStmt->bindIntValue('nyukinHoho', (int)$arrDataParams['sel_nyukin_hoho']);
        }
        //締区分
        if(empty($arrDataParams['sel_seikyu_shime_kb'])){
            //NULL許可されていないため0をセット
            $objStmt->bindIntValue('shimeKb', 0);
        }else{
            $objStmt->bindIntValue('shimeKb', (int)$arrDataParams['sel_seikyu_shime_kb']);
        }
        //締日
        if(empty($arrDataParams['txt_shimebi'])){
            //NULL許可されていないため0をセット
            $objStmt->bindIntValue('shimeDate', 0);
        }else{
            $objStmt->bindIntValue('shimeDate', (int)$arrDataParams['txt_shimebi']);
        }
        //入金サイト
        if(empty($arrDataParams['sel_nyukin_site_kb'])){
            //NULL許可されていないため0をセット
            $objStmt->bindIntValue('siteKb', 0);
        }else{
            $objStmt->bindIntValue('siteKb', (int)$arrDataParams['sel_nyukin_site_kb']);
        }
        //入金サイト日
        if(empty($arrDataParams['txt_nyukin_site_dt'])){
            //NULL許可されていないため0をセット
            $objStmt->bindIntValue('siteDate', 0);
        }else{
            $objStmt->bindIntValue('siteDate', (int)$arrDataParams['txt_nyukin_site_dt']);
        }
        //承認フロー機能利用
        if(empty($arrDataParams['sel_syonin_flow'])){
            //NULL許可されていないため0をセット
            $objStmt->bindIntValue('syoninFlow', 0);
        }else{
            $objStmt->bindIntValue('syoninFlow', (int)$arrDataParams['sel_syonin_flow']);
        }

        $objStmt->bindStrValue('insertUser', $this->getAspitSession()->logonUserId());
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

        //INSERT実行
        return $objStmt->executeSql();
    }

    /**
     *
     * M_請求書発行個別設定 更新処理
     *
     * @param array $arrDataParams
     * @return int 処理件数
     */
    public function updateSeikyusyoHakko(array $arrDataParams): int
    {
        //SQL構築
        $strSql = <<<SQL
UPDATE
    [M_請求書発行個別設定]
SET
    [消費税計算単位] = :seikyuTaxUnit
    ,[請求書出力ﾊﾟﾀｰﾝ] = :seikyuPattern
    ,[消費税端数処理区分] = :zeiHasuKb
    ,消費税計算区分 = :zeiCalcKbn
    ,[消費税丸め単位区分] = :zeiMarumeKb
    ,[入金方法] = :nyukinHoho
    -- ,[入金方法区分名] = (
    --     SELECT
    --         [ﾊﾟﾗﾒｰﾀ2]
    --     FROM
    --         [M_ﾊﾟﾗﾒｰﾀ]
    --     WHERE
    --         [ﾊﾟﾗﾒｰﾀ2] = :nyukinHoho_2
    --     And [抽出KEY] = 'nyukin_hoho'
    -- )
    ,[請求締区分] = :shimeKb
    ,[請求締日] = :shimeDate
    ,[入金ｻｲﾄ区分] = :siteKb
    ,[入金ｻｲﾄ日付] = :siteDate
    ,[承認ﾌﾛｰ利用有無] = :syoninFlow
    ,[更新ﾕｰｻﾞID] = :updateUser
    ,[更新日時] = getDate()
WHERE
    [利用者区分] = :userType
AND [階層1CD] = :kigyoCD
AND [請求書書式] = :syoshiki
AND [受取利用者区分] = :uketoriUserType
AND [受取階層1CD] = :uketoriKigyoCD

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        $arrUketoriVal = explode(',',$arrDataParams['sel_Uketori']);

        //入力内容セット

        //消費税計算単位
        $objStmt->bindIntValue('seikyuTaxUnit', $arrDataParams['sel_seikyu_tax_unit']);
        //請求書出力パターン
        $objStmt->bindStrValue('seikyuPattern', $arrDataParams['sel_seikyu_pattern']);
        //消費税計算区分
        $objStmt->bindStrValue('zeiCalcKbn', $arrDataParams['sel_zei_calc_kb']);
        //消費税丸め単位
        $objStmt->bindIntValue('zeiHasuKb', $arrDataParams['sel_zei_hasu_kb']);
        //消費税端数処理
        $objStmt->bindIntValue('zeiMarumeKb', $arrDataParams['sel_zei_marume_kb']);
        //入金方法
        if(empty($arrDataParams['sel_nyukin_hoho'])){
            //NULL許可されていないため0をセット
            $objStmt->bindIntValue('nyukinHoho', 0);
        }else{
            $objStmt->bindIntValue('nyukinHoho', (int)$arrDataParams['sel_nyukin_hoho']);
        }
        //締区分
        if(empty($arrDataParams['sel_seikyu_shime_kb'])){
            //NULL許可されていないため0をセット
            $objStmt->bindIntValue('shimeKb', 0);
        }else{
            $objStmt->bindIntValue('shimeKb', (int)$arrDataParams['sel_seikyu_shime_kb']);
        }
        //締日
        if(empty($arrDataParams['txt_shimebi'])){
            //NULL許可されていないため0をセット
            $objStmt->bindIntValue('shimeDate', 0);
        }else{
            $objStmt->bindIntValue('shimeDate', (int)$arrDataParams['txt_shimebi']);
        }
        //入金サイト
        if(empty($arrDataParams['sel_nyukin_site_kb'])){
            //NULL許可されていないため0をセット
            $objStmt->bindIntValue('siteKb', 0);
        }else{
            $objStmt->bindIntValue('siteKb', (int)$arrDataParams['sel_nyukin_site_kb']);
        }
        //入金サイト日
        if(empty($arrDataParams['txt_nyukin_site_dt'])){
            //NULL許可されていないため0をセット
            $objStmt->bindIntValue('siteDate', 0);
        }else{
            $objStmt->bindIntValue('siteDate', (int)$arrDataParams['txt_nyukin_site_dt']);
        }
        //承認フロー機能利用
        if(empty($arrDataParams['sel_syonin_flow'])){
            //NULL許可されていないため0をセット
            $objStmt->bindIntValue('syoninFlow', 0);
        }else{
            $objStmt->bindIntValue('syoninFlow', (int)$arrDataParams['sel_syonin_flow']);
        }
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

        //条件セット
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());
        $objStmt->bindIntValue('syoshiki', $arrDataParams['sel_Syoshiki']);
        $objStmt->bindIntValue('uketoriUserType', $arrUketoriVal[1] );
        $objStmt->bindIntValue('uketoriKigyoCD', $arrUketoriVal[0]);

        //UPDATE実行
        return $objStmt->executeSql();
    }

    /**
     * 重複データ取得処理
     *
     * @param array $arrDataParams
     * @return Bool true/取得件数0 false/取得件数0ではない
     */
    public function checkDupe(array $arrDataParams) :Bool
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [消費税計算単位]
FROM
    [M_請求書発行個別設定] WITH(NOLOCK)
WHERE
    [利用者区分] = :userType
AND [階層1CD] = :kigyoCD
AND [受取利用者区分] = :uketoriUserType
AND [受取階層1CD] = :uketoriKigyoCD
AND [請求書書式] = :syoshiki
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());

        $arrUketoriVal = explode(',',$arrDataParams['sel_Uketori']);

        //入力内容セット
        $objStmt->bindIntValue('syoshiki', $arrDataParams['sel_Syoshiki']);
        $objStmt->bindIntValue('uketoriUserType', (int)$arrUketoriVal[1] );
        $objStmt->bindIntValue('uketoriKigyoCD', (int)$arrUketoriVal[0]);

        //データ取得
        $arrData = $objStmt->selectArrayData();
        if(count($arrData) === 0)
        {
            return true;
        }
        else
        {
            return false;
        }
    }
}