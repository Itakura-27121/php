<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\Seikyu\OnOff;
use App\Common\Enum\Food\Seikyu\UketoriStatus;
use App\Common\Enum\Food\Seikyu\HakkoStatus;
use App\Common\Enum\Food\Seikyu\ModuleKind;
use App\Common\Enum\Food\Seikyu\SeikyuPattern;
use Cake\Utility\Text;
use PDO;

/**
 * 請求書一覧のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 田井中
 */
class Asuw008Dao extends BaseSeikyuDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
        //$this->kigyoCode = $this->getAspitSession()->workComCode();
    }

    /**
     * 階層２ 取得処理
     *
     * @return array 営業所リスト
     */
    public function getKaiso2CdList(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [階層2CD]
    ,[名称]
FROM
    [dbo].[M_請求階層2] WITH(NOLOCK)
WHERE
    [利用者区分] = :userType
AND [階層1CD] = :kigyoCD
ORDER BY
    [階層1CD]
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());
        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['階層2CD']] = $item['名称'];
        }
        return $arrRet;
    }

    /**
    * M_請求階層1 取得処理
    *
    * @return array 仕入先CD=>仕入先略称のリスト
    */
    public function getHakkoKaiso1CdList(): array
    {
        //SQL構築
        $strSql = <<<SQL

 SELECT
    [SC].[階層1CD]
    ,[SC].[利用者区分]
    ,[SC].[名称]
FROM
    [dbo].[M_請求階層1] SC WITH(NOLOCK)
    INNER JOIN
        [dbo].[M_請求書契約] KE
    ON  [SC].[利用者区分] = [KE].[利用者区分]
    AND [SC].[階層1CD] = [KE].[階層1CD]
WHERE
    [KE].[受取先利用者区分] = :userType
AND [KE].[受取先階層1CD] = :kigyoCD
ORDER BY
    [SC].[利用者区分]
    ,[SC].[階層1CD]

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());

        //データ取得
        return $objStmt->selectArrayData();
    }


    /**
     * M_請求階層2 取得処理
     *
     * @return array 店舗リスト
     */
    public function getHakkoKaiso2CdList(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [SC].[階層1CD]
    ,[SC].[階層2CD]
    ,[SC].[名称]
FROM
    [dbo].[M_請求階層2] SC WITH(NOLOCK)
    INNER JOIN
        [dbo].[M_請求書契約] KE
    ON  [SC].[利用者区分] = [KE].[利用者区分]
    AND [SC].[階層1CD] = [KE].[階層1CD]
WHERE
    [KE].[受取先利用者区分] = :userType
AND [KE].[受取先階層1CD] = :kigyoCD
ORDER BY
    [SC].[利用者区分]
    ,[SC].[階層1CD]
    ,[SC].[階層2CD]

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('userType', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());

        //データ取得
        return  $objStmt->selectArrayData();

    }


    /**
     * ユーザマスタ取得処理
     *
     * @param bool $bolAllKaisoFlg 全階層参照フラグ
     * @return array ﾕｰｻﾞｰマスタリスト
     */
    public function getUserList(bool $bolAllKaisoFlg): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [ﾕｰｻﾞID]
    ,[ﾕｰｻﾞ名]
FROM
    [dbo].[M_ユーザ] WITH(NOLOCK)
WHERE
    [ﾕｰｻﾞID] = :loginUser
AND [企業CD] = :kaiso1Cd
AND ISNULL([ﾕｰｻﾞ名], '') <> ''
AND [店舗CD] = :kaiso2Cd
UNION ALL
SELECT
    [ﾕｰｻﾞID]
    ,[ﾕｰｻﾞ名]
FROM
    [dbo].[M_ユーザ] WITH(NOLOCK)
WHERE
    [ﾕｰｻﾞID] <> :loginUser_Other
AND [企業CD] = :kaiso1Cd_Other
AND ISNULL([ﾕｰｻﾞ名], '') <> ''
SQL;
        if(!$bolAllKaisoFlg){
            $strSql .= ' AND   [店舗CD] = :kaiso2Cd_Other';
        }

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ﾕｰｻﾞID
        $objStmt->bindStrValue('loginUser', $this->getAspitSession()->logonUserId());
        //企業CD
        $objStmt->bindStrValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        //店舗CD
        $objStmt->bindStrValue('kaiso2Cd', $this->getAspitSession()->workBrcCode());
        //ﾕｰｻﾞID他ユーザ取得）
        $objStmt->bindStrValue('loginUser_Other', $this->getAspitSession()->logonUserId());
        //企業CD（他ユーザ取得）
        $objStmt->bindStrValue('kaiso1Cd_Other', $this->getAspitSession()->workComCode());
        //店舗CD（他ユーザ取得）
        if(!$bolAllKaisoFlg){
            $objStmt->bindStrValue('kaiso2Cd_Other', $this->getAspitSession()->workBrcCode());
        }
        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['ﾕｰｻﾞID']] = $item['ﾕｰｻﾞ名'];
        }
        return $arrRet;
    }

    /**
     * 請求金額合計取得処理
     * @param array $arrSearchParams 検索条件
     * @param bool $bolAllKaisoFlg 全階層参照フラグ
     * @return string 請求金額合計
     */
    public function getSeikyuKingakuSum(array $arrSearchParams, bool $bolAllKaisoFlg): string
    {

        //SQL構築（条件分岐が多いため、ヒアドキュメントは使用しない）
        $strSql  = " WITH BASE AS(  ";
        $strSql .= " SELECT  ";
        $strSql .= "	 ISNULL(CONVERT(varchar, FORMAT(SUM(T.[請求金額]), '#,###')),'0') AS 請求合計金額 ";
        $strSql .= " FROM [T_公開請求] AS T ";
        $strSql .= "        INNER JOIN [M_請求階層1] AS 発行元階層1 ";
        $strSql .= "            ON T.[利用者区分] = 発行元階層1.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 発行元階層1.[階層1CD] ";
        $strSql .= "       INNER JOIN [M_請求書発行個別設定] AS 個別設定 ";
        $strSql .= "            ON T.[利用者区分] = 個別設定.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 個別設定.[階層1CD] ";
        $strSql .= "            AND T.[受取先利用者区分] = 個別設定.[受取利用者区分] ";
        $strSql .= "            AND T.[受取先階層1CD] = 個別設定.[受取階層1CD] ";
        $strSql .= "            AND T.[請求書書式] = 個別設定.[請求書書式] ";
        $strSql .= "       LEFT OUTER JOIN T_承認ﾌﾛｰ AS 承認ﾌﾛｰ ";
        $strSql .= "            ON T.[利用者区分] = 承認ﾌﾛｰ.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 承認ﾌﾛｰ.[階層1CD] ";
        $strSql .= "            AND T.[請求書番号] = 承認ﾌﾛｰ.[請求書番号] ";
        $strSql .= "            AND 承認ﾌﾛｰ.[種別] = " . ModuleKind::UKETORI . " ";
        $strSql .= "            AND 承認ﾌﾛｰ.[最新ﾌﾗｸﾞ] = " . OnOff::ON . " ";
        $strSql .= "      WHERE   T.[受取先利用者区分] = :ukeRiyosyaKbn ";
        $strSql .= "        AND   T.[受取先階層1CD] = :ukeKaiso1Cd ";
        $strSql .= "        AND   T.[最新ﾌﾗｸﾞ] = " . OnOff::ON . " ";
        $strSql .= "        AND   (承認ﾌﾛｰ.[種別] IS NULL OR (T.[受取先承認ﾌﾛｰ利用有無] = " . OnOff::ON . " AND 承認ﾌﾛｰ.[種別] = " . ModuleKind::UKETORI . " AND 承認ﾌﾛｰ.[最新ﾌﾗｸﾞ] = " . OnOff::ON . ") ";
        $strSql .= "               ) ";
        //全階層参照権限有の場合、請求書出力ﾊﾟﾀｰﾝは参照不要
        if(!$bolAllKaisoFlg){
            $strSql .= "        AND   T.[請求書出力ﾊﾟﾀｰﾝ] NOT IN ('" . SeikyuPattern::A . "', '" . SeikyuPattern::D . "')";
        }

        //全階層参照権限有の場合、階層2CDは参照不要
        if($bolAllKaisoFlg){
            if (!empty($arrSearchParams['sel_Kaiso2Cd'])) {
                $strSql .= " AND   T.[受取先階層2CD] = :ukeKaiso2Cd_2 ";
            }
        }else{
            if (empty($arrSearchParams['sel_Kaiso2Cd'])) {
                $strSql .= " AND   T.[受取先階層2CD] = :ukeKaiso2Cd ";
            }else{
                $strSql .= " AND   T.[受取先階層2CD] = :ukeKaiso2Cd_2 ";
            }
        }
        if (!empty($arrSearchParams['sel_HakkoKaiso1Cd'])) {
            $strSql .= "AND   T.[利用者区分] = :riyosyaKbn ";
            $strSql .= "AND   T.[階層1CD] = :kaiso1Cd ";
        }
        if (!empty($arrSearchParams['sel_HakkoKaiso2Cd'])) {
            $strSql .= "AND   T.[階層2CD] = :kaiso2Cd ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateSt'])) {
            $strSql .= "AND   T.[公開日時] >= :koukaiDateS ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateEd'])) {
            $strSql .= "AND   T.[公開日時] <= :koukaiDateE ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateSt'])) {
            $strSql .= "AND   T.[請求締日] >= :shimeDateS ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateEd'])) {
            $strSql .= "AND   T.[請求締日] <= :shimeDateE ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateSt'])) {
            $strSql .= "AND   T.[入金期限] >= :nyukinKigenS ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateEd'])) {
            $strSql .= "AND   T.[入金期限] <= :nyukinKigenE ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoSt'])) {
            $strSql .= "AND   T.[請求書番号] >= :seikyusyoNoS ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoEd'])) {
            $strSql .= "AND   T.[請求書番号] <= :seikyusyoNoE ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinSt'])) {
            $strSql .= "AND   T.[請求金額] >= :seikyuKingakuS ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinEd'])) {
            $strSql .= "AND   T.[請求金額] <= :seikyuKingakuE ";
        }
        if (!empty($arrSearchParams['chk_kakunin_st'])) {
            $strSql .= "AND T.[受取ｽﾃｰﾀｽ] in  ( ";

            foreach ($arrSearchParams['chk_kakunin_st'] as $strCheckedVal){
                //未読
                $strReleaseUnread = (string)UketoriStatus::RELEASE_UNREAD;
                if($strCheckedVal === $strReleaseUnread){
                    $strSql .= UketoriStatus::UNTREATED.',';
                    $strSql .= UketoriStatus::RELEASE_UNREAD.',';
                }
                //既読
                $strReleaseRead = (string)UketoriStatus::RELEASE_READ;
                if($strCheckedVal === $strReleaseRead){
                    $strSql .= UketoriStatus::RELEASE_READ.',';
                    $strSql .= UketoriStatus::APPROVAL.',';
                    $strSql .= UketoriStatus::APPROVED.',';
                    $strSql .= UketoriStatus::SEND_BACK_UKETORI.',';
                }
                //差戻（発行側）
                $strSendBackHakko = (string)UketoriStatus::SEND_BACK_HAKKO;
                if($strCheckedVal === $strSendBackHakko){
                    $strSql .= UketoriStatus::SEND_BACK_HAKKO.',';
                }
            }
            $strSql = rtrim($strSql,',');
            $strSql .= "  ) ";
        }
        if (!empty($arrSearchParams['chk_syonin_st'])) {
            $strSql .= "AND T.[受取ｽﾃｰﾀｽ] in  ( ";

            foreach ($arrSearchParams['chk_syonin_st'] as $strCheckedVal){
                $strSql .= $strCheckedVal . ',';
            }
            $strSql = rtrim($strSql,',');
            $strSql .= "  ) ";
        }
        if (!empty($arrSearchParams['sel_Tanto'])) {
            $strSql .= "AND   承認ﾌﾛｰ.[承認階層1CD] = :syoninKaiso1Cd ";
            $strSql .= "AND   承認ﾌﾛｰ.[承認階層2CD] = :syoninKaiso2Cd ";
            $strSql .= "AND   承認ﾌﾛｰ.[承認ﾕｰｻﾞID] = :syoninId ";
        }
        if (isset($arrSearchParams['sel_SyoninUmu']) && $arrSearchParams['sel_SyoninUmu'] !== '') {
            $strSql .= "AND   T.[受取先承認ﾌﾛｰ利用有無] = :syoninFlowUse ";
        }
        //チェック有時、条件除外
        if (empty($arrSearchParams['chk_sakujo_flg'])) {
            $strSql .= "AND   T.[削除ﾌﾗｸﾞ] = " . OnOff::OFF . " ";
        }

        //並び順の指定
        $strSql .= ' ) SELECT * FROM BASE ';
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('ukeRiyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('ukeKaiso1Cd', $this->getAspitSession()->workComCode());
        //ログインユーザで店舗CD制限
        if ($bolAllKaisoFlg){
            if (!empty($arrSearchParams['sel_Kaiso2Cd']))
                $objStmt->bindIntValue('ukeKaiso2Cd_2', (int)$arrSearchParams['sel_Kaiso2Cd']);
        }else{
            $objStmt->bindIntValue('ukeKaiso2Cd', $this->getAspitSession()->workBrcCode());
        }

        //パラメータ
        if (!empty($arrSearchParams['sel_HakkoKaiso1Cd'])){
            $arrKaiso1CdData = explode(',',$arrSearchParams['sel_HakkoKaiso1Cd']);
            $objStmt->bindIntValue('riyosyaKbn', (int)$arrKaiso1CdData[1]);
            $objStmt->bindIntValue('kaiso1Cd', (int)$arrKaiso1CdData[0]);
        }
        if (!empty($arrSearchParams['sel_HakkoKaiso2Cd']))
            $objStmt->bindIntValue('kaiso2Cd', (int)$arrSearchParams['sel_HakkoKaiso2Cd']);
        if (!empty($arrSearchParams['txt_HakkouDateSt']))
            $objStmt->bindStrValue('koukaiDateS', $arrSearchParams['txt_HakkouDateSt'] . ' 00:00:00.000');
        if (!empty($arrSearchParams['txt_HakkouDateEd']))
            $objStmt->bindStrValue('koukaiDateE', $arrSearchParams['txt_HakkouDateEd'] . ' 23:59:59.999');
        if (!empty($arrSearchParams['txt_ShimeDateSt']))
            $objStmt->bindIntValue('shimeDateS', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateSt']) );
        if (!empty($arrSearchParams['txt_ShimeDateEd']))
            $objStmt->bindIntValue('shimeDateE', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateEd']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateSt']))
            $objStmt->bindIntValue('nyukinKigenS', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateSt']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateEd']))
            $objStmt->bindIntValue('nyukinKigenE', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateEd']) );
        if (!empty($arrSearchParams['txt_SeikyuNoSt']))
            $objStmt->bindStrValue('seikyusyoNoS', $arrSearchParams['txt_SeikyuNoSt']);
        if (!empty($arrSearchParams['txt_SeikyuNoEd']))
            $objStmt->bindStrValue('seikyusyoNoE', $arrSearchParams['txt_SeikyuNoEd']);
        if (!empty($arrSearchParams['txt_SeikyukinSt']))
            $objStmt->bindIntValue('seikyuKingakuS', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinSt']));
        if (!empty($arrSearchParams['txt_SeikyukinEd']))
            $objStmt->bindIntValue('seikyuKingakuE', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinEd']));
        if (!empty($arrSearchParams['sel_Tanto'])){
            //自ﾕｰｻﾞｰ選択時
            if($arrSearchParams['sel_Tanto'] === $this->getAspitSession()->logonUserId()){
                $objStmt->bindIntValue('syoninKaiso1Cd', (int)$this->getAspitSession()->workComCode());
                $objStmt->bindIntValue('syoninKaiso2Cd', (int)$this->getAspitSession()->workBrcCode());
                $objStmt->bindStrValue('syoninId', $this->getAspitSession()->logonUserId());
            }
            //他ﾕｰｻﾞｰ選択時
            else
            {
                //選択されたﾕｰｻﾞｰIDの情報を取得
                $arrUserInfo = $this->selectUserInfo($arrSearchParams['sel_Tanto']);
                $objStmt->bindIntValue('syoninKaiso1Cd', (int)$arrUserInfo['階層1CD']);
                $objStmt->bindIntValue('syoninKaiso2Cd', (int)$arrUserInfo['階層2CD']);
                $objStmt->bindStrValue('syoninId', $arrSearchParams['sel_Tanto']);
            }
        }
        if (isset($arrSearchParams['sel_SyoninUmu']) && $arrSearchParams['sel_SyoninUmu'] !== '')
            $objStmt->bindStrValue('syoninFlowUse', $arrSearchParams['sel_SyoninUmu']);

        //データ取得
        $arrData = $objStmt->selectArrayData();
        $strKingaku = 0;
        foreach($arrData as $item) {
            $strKingaku = $item['請求合計金額'];
        }

        return $strKingaku;
    }

    /**
     * 請求データ取得 取得処理
     *
     * @param array $arrSearchParams 検索条件
     * @param PagingItem $pagingData ページング情報
     * @param bool $bolAllKaisoFlg 全階層参照フラグ
     * @return PagingItem ページング情報
     */
    public function selectKoukaiSeikyuData(array $arrSearchParams, PagingItem $pagingData, bool $bolAllKaisoFlg): PagingItem
    {

        //SQL構築（条件分岐が多いため、ヒアドキュメントは使用しない）
        $strSql  = " WITH BASE AS(  ";
        $strSql .= " SELECT  ";
        $strSql .= "	 T.[請求書番号] ";
        $strSql .= "	,T.[受取ｽﾃｰﾀｽ] ";
        $strSql .= "	,T.[公開日時] ";
        $strSql .= "	,T.[改訂番号] ";
        if($bolAllKaisoFlg){
            $strSql .= "	,T.[受取先階層2CD] ";
        }
        else
        {
            $strSql .= "	,'' AS 受取先階層2CD ";
        }
        $strSql .= "	,T.[受取先階層1CD] ";
        $strSql .= "	,T.[受取先利用者区分] ";
        $strSql .= "	,T.[階層1CD] ";
        $strSql .= "	,T.[階層2CD] ";
        $strSql .= "	,T.[階層3CD] ";
        //全階層参照権限有の場合、階層2CDは参照不要
        if($bolAllKaisoFlg)
        {
            $strSql .= "	,受取先階層2.[名称] AS 受取先階層2名称 ";
        }
        else
        {
            $strSql .= "	,'' AS 受取先階層2名称 ";
        }
        $strSql .= "	,発行元階層1.[名称] AS 発行側階層1名称 ";
        $strSql .= "	,発行元階層2.[名称] AS 発行側階層2名称 ";
        $strSql .= "	,発行元階層3.[名称] AS 発行側階層3名称 ";
        $strSql .= "    ,FORMAT(T.[公開日時],'yyyy/MM/dd') AS 発行日 ";
        $strSql .= "    ,CASE WHEN IsDate( CONVERT(varchar,T.[請求締日]) ) = '0' ";
        $strSql .= "    THEN    Null ";
        $strSql .= "    ELSE    FORMAT(CONVERT(datetime,CONVERT(varchar,T.[請求締日])),'yyyy/MM/dd') ";
        $strSql .= "    END AS 締日 ";
        $strSql .= "    ,CASE WHEN IsDate( CONVERT(varchar,T.[入金期限]) ) = '0' ";
        $strSql .= "    THEN    Null ";
        $strSql .= "    ELSE    FORMAT(CONVERT(datetime,CONVERT(varchar,T.[入金期限])),'yyyy/MM/dd') ";
        $strSql .= "    END AS 入金期限 ";
        $strSql .= "	,CONVERT(varchar,FORMAT(T.[請求金額], '#,###')) AS 請求金額 ";
        $strSql .= "	,状況.ﾊﾟﾗﾒｰﾀ3 AS 確認状況 ";
        $strSql .= "   ,CASE WHEN T.[受取先承認ﾌﾛｰ利用有無] = 0 THEN '承認不要' ";
        $strSql .= "      ELSE    状況.ﾊﾟﾗﾒｰﾀ4 ";
        $strSql .= "    END AS 承認状況 ";
        $strSql .= "    ,ユーザ.ﾕｰｻﾞ名 AS 承認担当 ";
        $strSql .= " ,CASE WHEN ISNULL(T.[添付ﾌｧｲﾙUUID1],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[添付ﾌｧｲﾙUUID2],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[添付ﾌｧｲﾙUUID3],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[添付ﾌｧｲﾙUUID4],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[添付ﾌｧｲﾙUUID5],'') = '' ";
        $strSql .= "       THEN '無' ";
        $strSql .= "   ELSE    '有' ";
        $strSql .= "  END AS 添付資料_発行 ";
        $strSql .= " ,CASE WHEN ISNULL(T.[受取先添付ﾌｧｲﾙUUID1],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[受取先添付ﾌｧｲﾙUUID2],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[受取先添付ﾌｧｲﾙUUID3],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[受取先添付ﾌｧｲﾙUUID4],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[受取先添付ﾌｧｲﾙUUID5],'') = '' ";
        $strSql .= "       THEN '無' ";
        $strSql .= "   ELSE    '有' ";
        $strSql .= "  END AS 添付資料 ";
        $strSql .= " ,T.[利用者区分] ";
        $strSql .= " ,CASE WHEN T.[削除ﾌﾗｸﾞ] = " . OnOff::ON . " THEN 1 ";
        $strSql .= "   ELSE    0 ";
        $strSql .= "  END AS 削除行フラグ ";
        $strSql .= " ,CASE WHEN T.[受取ｽﾃｰﾀｽ] = " . UketoriStatus::UNTREATED . " OR T.[受取ｽﾃｰﾀｽ] = " . UketoriStatus::RELEASE_UNREAD . " THEN 1 ";
        $strSql .= "   ELSE    0 ";
        $strSql .= "  END AS 未読行フラグ ";
        $strSql .= " ,CASE WHEN T.[受取先承認ﾌﾛｰ利用有無] = " . OnOff::ON . " AND T.[発行ｽﾃｰﾀｽ] = " . HakkoStatus::APPROVED . " THEN 1 ";
        $strSql .= "       WHEN T.[受取先承認ﾌﾛｰ利用有無] = " . OnOff::ON . " AND T.[受取ｽﾃｰﾀｽ] = " . UketoriStatus::RELEASE_READ . "  AND T.[削除ﾌﾗｸﾞ] = " . OnOff::OFF . " THEN 1 ";
        $strSql .= "       WHEN T.[受取先承認ﾌﾛｰ利用有無] = " . OnOff::OFF . " AND T.[受取ｽﾃｰﾀｽ] = " . UketoriStatus::RELEASE_READ . " THEN 1 ";
        $strSql .= "   ELSE    0 ";
        $strSql .= "  END AS チェックボックス非表示フラグ ";
        $strSql .= " ,ISNULL(発行添付1.[ﾌｧｲﾙ名称],'') AS 発行添付ファイル1 ";
        $strSql .= " ,ISNULL(発行添付2.[ﾌｧｲﾙ名称],'') AS 発行添付ファイル2 ";
        $strSql .= " ,ISNULL(発行添付3.[ﾌｧｲﾙ名称],'') AS 発行添付ファイル3 ";
        $strSql .= " ,ISNULL(発行添付4.[ﾌｧｲﾙ名称],'') AS 発行添付ファイル4 ";
        $strSql .= " ,ISNULL(発行添付5.[ﾌｧｲﾙ名称],'') AS 発行添付ファイル5 ";
        $strSql .= " ,ISNULL(受取添付1.[ﾌｧｲﾙ名称],'') AS 受取添付ファイル1 ";
        $strSql .= " ,ISNULL(受取添付2.[ﾌｧｲﾙ名称],'') AS 受取添付ファイル2 ";
        $strSql .= " ,ISNULL(受取添付3.[ﾌｧｲﾙ名称],'') AS 受取添付ファイル3 ";
        $strSql .= " ,ISNULL(受取添付4.[ﾌｧｲﾙ名称],'') AS 受取添付ファイル4 ";
        $strSql .= " ,ISNULL(受取添付5.[ﾌｧｲﾙ名称],'') AS 受取添付ファイル5 ";
        $strSql .= " ,T.[添付ﾌｧｲﾙUUID1] AS 発行添付UUID1 ";
        $strSql .= " ,T.[添付ﾌｧｲﾙUUID2] AS 発行添付UUID2 ";
        $strSql .= " ,T.[添付ﾌｧｲﾙUUID3] AS 発行添付UUID3 ";
        $strSql .= " ,T.[添付ﾌｧｲﾙUUID4] AS 発行添付UUID4 ";
        $strSql .= " ,T.[添付ﾌｧｲﾙUUID5] AS 発行添付UUID5 ";
        $strSql .= " ,T.[受取先添付ﾌｧｲﾙUUID1] AS 受取添付UUID1 ";
        $strSql .= " ,T.[受取先添付ﾌｧｲﾙUUID2] AS 受取添付UUID2 ";
        $strSql .= " ,T.[受取先添付ﾌｧｲﾙUUID3] AS 受取添付UUID3 ";
        $strSql .= " ,T.[受取先添付ﾌｧｲﾙUUID4] AS 受取添付UUID4 ";
        $strSql .= " ,T.[受取先添付ﾌｧｲﾙUUID5] AS 受取添付UUID5 ";
        $strSql .= " FROM [T_公開請求] AS T ";
        //全階層閲覧フラグ無の場合、階層2CDは参照不要
        if($bolAllKaisoFlg){
            $strSql .= "            LEFT OUTER JOIN [M_請求階層2] AS 受取先階層2 ";
            $strSql .= "                ON T.[受取先利用者区分] = 受取先階層2.[利用者区分] ";
            $strSql .= "                AND T.[受取先階層1CD] = 受取先階層2.[階層1CD] ";
            $strSql .= "                AND T.[受取先階層2CD] = 受取先階層2.[階層2CD] ";
        }
        $strSql .= "        INNER JOIN [M_請求階層1] AS 発行元階層1 ";
        $strSql .= "            ON T.[利用者区分] = 発行元階層1.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 発行元階層1.[階層1CD] ";
        $strSql .= "        LEFT OUTER JOIN [M_請求階層2] AS 発行元階層2 ";
        $strSql .= "            ON T.[利用者区分] = 発行元階層2.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 発行元階層2.[階層1CD] ";
        $strSql .= "            AND T.[階層2CD] = 発行元階層2.[階層2CD] ";
        $strSql .= "        LEFT OUTER JOIN [M_請求階層3] AS 発行元階層3 ";
        $strSql .= "            ON T.[利用者区分] = 発行元階層3.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 発行元階層3.[階層1CD] ";
        $strSql .= "            AND T.[階層2CD] = 発行元階層3.[階層2CD] ";
        $strSql .= "            AND T.[階層3CD] = 発行元階層3.[階層3CD] ";
        $strSql .= "       INNER JOIN [M_請求書発行個別設定] AS 個別設定 ";
        $strSql .= "            ON T.[利用者区分] = 個別設定.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 個別設定.[階層1CD] ";
        $strSql .= "            AND T.[受取先利用者区分] = 個別設定.[受取利用者区分] ";
        $strSql .= "            AND T.[受取先階層1CD] = 個別設定.[受取階層1CD] ";
        $strSql .= "            AND T.[請求書書式] = 個別設定.[請求書書式] ";
        $strSql .= "       LEFT OUTER JOIN T_承認ﾌﾛｰ AS 承認ﾌﾛｰ ";
        $strSql .= "            ON T.[利用者区分] = 承認ﾌﾛｰ.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 承認ﾌﾛｰ.[階層1CD] ";
        $strSql .= "            AND T.[請求書番号] = 承認ﾌﾛｰ.[請求書番号] ";
        $strSql .= "            AND 承認ﾌﾛｰ.[種別] = " . ModuleKind::UKETORI . " ";
        $strSql .= "            AND 承認ﾌﾛｰ.[最新ﾌﾗｸﾞ] = " . OnOff::ON . " ";
        $strSql .= "       LEFT OUTER JOIN [M_ユーザ] AS ユーザ ";
        $strSql .= "           ON 承認ﾌﾛｰ.[承認階層1CD] = ユーザ.[企業CD] ";
        $strSql .= "           AND 承認ﾌﾛｰ.[承認階層2CD] = ユーザ.[店舗CD] ";
        $strSql .= "           AND 承認ﾌﾛｰ.[承認ﾕｰｻﾞID] = ユーザ.[ﾕｰｻﾞID] ";
        $strSql .= "       INNER JOIN [M_ﾊﾟﾗﾒｰﾀ] AS 状況 ";
        $strSql .= "           ON CONVERT(NVARCHAR,T.[受取ｽﾃｰﾀｽ]) = 状況.[ﾊﾟﾗﾒｰﾀ1] ";
        $strSql .= "           AND 状況.[抽出KEY] = 'uketori_status' ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 発行添付1 ";
        $strSql .= "           ON T.[添付ﾌｧｲﾙUUID1] = 発行添付1.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID1] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 発行添付2 ";
        $strSql .= "           ON T.[添付ﾌｧｲﾙUUID2] = 発行添付2.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID2] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 発行添付3 ";
        $strSql .= "           ON T.[添付ﾌｧｲﾙUUID3] = 発行添付3.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID3] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 発行添付4 ";
        $strSql .= "           ON T.[添付ﾌｧｲﾙUUID4] = 発行添付4.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID3] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 発行添付5 ";
        $strSql .= "           ON T.[添付ﾌｧｲﾙUUID5] = 発行添付5.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID5] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 受取添付1 ";
        $strSql .= "           ON T.[受取先添付ﾌｧｲﾙUUID1] = 受取添付1.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID1] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 受取添付2 ";
        $strSql .= "           ON T.[受取先添付ﾌｧｲﾙUUID2] = 受取添付2.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID2] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 受取添付3 ";
        $strSql .= "           ON T.[受取先添付ﾌｧｲﾙUUID3] = 受取添付3.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID3] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 受取添付4 ";
        $strSql .= "           ON T.[受取先添付ﾌｧｲﾙUUID4] = 受取添付4.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID3] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 受取添付5 ";
        $strSql .= "           ON T.[受取先添付ﾌｧｲﾙUUID5] = 受取添付5.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID5] IS NOT NULL ";
        $strSql .= "      WHERE   T.[受取先利用者区分] = :ukeRiyosyaKbn ";
        $strSql .= "        AND   T.[受取先階層1CD] = :ukeKaiso1Cd ";
        $strSql .= "        AND   T.[最新ﾌﾗｸﾞ] = " . OnOff::ON . " ";
        $strSql .= "        AND   (承認ﾌﾛｰ.[種別] IS NULL OR (T.[受取先承認ﾌﾛｰ利用有無] = " . OnOff::ON . " AND 承認ﾌﾛｰ.[種別] = " . ModuleKind::UKETORI . " AND 承認ﾌﾛｰ.[最新ﾌﾗｸﾞ] = " . OnOff::ON . ") ";
        $strSql .= "               ) ";
        //全階層参照権限有の場合、請求書出力ﾊﾟﾀｰﾝは参照不要
        if(!$bolAllKaisoFlg){
            $strSql .= "        AND   T.[請求書出力ﾊﾟﾀｰﾝ] NOT IN ('" . SeikyuPattern::A . "', '" . SeikyuPattern::D . "')";
        }

        //全階層参照権限有の場合、階層2CDは参照不要
        if($bolAllKaisoFlg){
            if (!empty($arrSearchParams['sel_Kaiso2Cd'])) {
                $strSql .= " AND   T.[受取先階層2CD] = :ukeKaiso2Cd_2 ";
            }
        }else{
            if (empty($arrSearchParams['sel_Kaiso2Cd'])) {
                $strSql .= " AND   T.[受取先階層2CD] = :ukeKaiso2Cd ";
            }else{
                $strSql .= " AND   T.[受取先階層2CD] = :ukeKaiso2Cd_2 ";
            }
        }
        if (!empty($arrSearchParams['sel_HakkoKaiso1Cd'])) {
            $strSql .= "AND   T.[利用者区分] = :riyosyaKbn ";
            $strSql .= "AND   T.[階層1CD] = :kaiso1Cd ";
        }
        if (!empty($arrSearchParams['sel_HakkoKaiso2Cd'])) {
            $strSql .= "AND   T.[階層2CD] = :kaiso2Cd ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateSt'])) {
            $strSql .= "AND   T.[公開日時] >= :koukaiDateS ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateEd'])) {
            $strSql .= "AND   T.[公開日時] <= :koukaiDateE ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateSt'])) {
            $strSql .= "AND   T.[請求締日] >= :shimeDateS ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateEd'])) {
            $strSql .= "AND   T.[請求締日] <= :shimeDateE ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateSt'])) {
            $strSql .= "AND   T.[入金期限] >= :nyukinKigenS ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateEd'])) {
            $strSql .= "AND   T.[入金期限] <= :nyukinKigenE ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoSt'])) {
            $strSql .= "AND   T.[請求書番号] >= :seikyusyoNoS ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoEd'])) {
            $strSql .= "AND   T.[請求書番号] <= :seikyusyoNoE ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinSt'])) {
            $strSql .= "AND   T.[請求金額] >= :seikyuKingakuS ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinEd'])) {
            $strSql .= "AND   T.[請求金額] <= :seikyuKingakuE ";
        }
        if (!empty($arrSearchParams['chk_kakunin_st'])) {
            $strSql .= "AND T.[受取ｽﾃｰﾀｽ] in  ( ";

            foreach ($arrSearchParams['chk_kakunin_st'] as $strCheckedVal){
                //未読
                $strReleaseUnread = (string)UketoriStatus::RELEASE_UNREAD;
                if($strCheckedVal === $strReleaseUnread){
                    $strSql .= UketoriStatus::UNTREATED.',';
                    $strSql .= UketoriStatus::RELEASE_UNREAD.',';
                }
                //既読
                $strReleaseRead = (string)UketoriStatus::RELEASE_READ;
                if($strCheckedVal === $strReleaseRead){
                    $strSql .= UketoriStatus::RELEASE_READ.',';
                    $strSql .= UketoriStatus::APPROVAL.',';
                    $strSql .= UketoriStatus::APPROVED.',';
                    $strSql .= UketoriStatus::SEND_BACK_UKETORI.',';
                }
                //差戻（発行側）
                $strSendBackHakko = (string)UketoriStatus::SEND_BACK_HAKKO;
                if($strCheckedVal === $strSendBackHakko){
                    $strSql .= UketoriStatus::SEND_BACK_HAKKO.',';
                }
            }
            $strSql = rtrim($strSql,',');
            $strSql .= "  ) ";
        }
        if (!empty($arrSearchParams['chk_syonin_st'])) {
            $strSql .= "AND T.[受取ｽﾃｰﾀｽ] in  ( ";

            foreach ($arrSearchParams['chk_syonin_st'] as $strCheckedVal){
                $strSql .= $strCheckedVal . ',';
            }
            $strSql = rtrim($strSql,',');
            $strSql .= "  ) ";
        }
        if (!empty($arrSearchParams['sel_Tanto'])) {
            $strSql .= "AND   承認ﾌﾛｰ.[承認階層1CD] = :syoninKaiso1Cd ";
            $strSql .= "AND   承認ﾌﾛｰ.[承認階層2CD] = :syoninKaiso2Cd ";
            $strSql .= "AND   承認ﾌﾛｰ.[承認ﾕｰｻﾞID] = :syoninId ";
        }
        if (isset($arrSearchParams['sel_SyoninUmu']) && $arrSearchParams['sel_SyoninUmu'] !== '') {
            $strSql .= "AND   T.[受取先承認ﾌﾛｰ利用有無] = :syoninFlowUse ";
        }
        //チェック有時、条件除外
        if (empty($arrSearchParams['chk_sakujo_flg'])) {
            $strSql .= "AND   T.[削除ﾌﾗｸﾞ] = " . OnOff::OFF . " ";
        }

        //並び順の指定
        $strSql .= ' ) SELECT * FROM BASE ';
        $strSql .= ' ORDER BY [利用者区分], [階層1CD], [受取ｽﾃｰﾀｽ], [公開日時] ';

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('ukeRiyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('ukeKaiso1Cd', $this->getAspitSession()->workComCode());
        //ログインユーザで店舗CD制限
        if ($bolAllKaisoFlg){
            if (!empty($arrSearchParams['sel_Kaiso2Cd']))
                $objStmt->bindIntValue('ukeKaiso2Cd_2', (int)$arrSearchParams['sel_Kaiso2Cd']);
        }else{
            $objStmt->bindIntValue('ukeKaiso2Cd', $this->getAspitSession()->workBrcCode());
        }

        //パラメータ
        if (!empty($arrSearchParams['sel_HakkoKaiso1Cd'])){
            $arrKaiso1CdData = explode(',',$arrSearchParams['sel_HakkoKaiso1Cd']);
            $objStmt->bindIntValue('riyosyaKbn', (int)$arrKaiso1CdData[1]);
            $objStmt->bindIntValue('kaiso1Cd', (int)$arrKaiso1CdData[0]);
        }
        if (!empty($arrSearchParams['sel_HakkoKaiso2Cd']))
            $objStmt->bindIntValue('kaiso2Cd', (int)$arrSearchParams['sel_HakkoKaiso2Cd']);
        if (!empty($arrSearchParams['txt_HakkouDateSt']))
            $objStmt->bindStrValue('koukaiDateS', $arrSearchParams['txt_HakkouDateSt'] . ' 00:00:00.000');
        if (!empty($arrSearchParams['txt_HakkouDateEd']))
            $objStmt->bindStrValue('koukaiDateE', $arrSearchParams['txt_HakkouDateEd'] . ' 23:59:59.999');
        if (!empty($arrSearchParams['txt_ShimeDateSt']))
            $objStmt->bindIntValue('shimeDateS', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateSt']) );
        if (!empty($arrSearchParams['txt_ShimeDateEd']))
            $objStmt->bindIntValue('shimeDateE', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateEd']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateSt']))
            $objStmt->bindIntValue('nyukinKigenS', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateSt']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateEd']))
            $objStmt->bindIntValue('nyukinKigenE', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateEd']) );
        if (!empty($arrSearchParams['txt_SeikyuNoSt']))
            $objStmt->bindStrValue('seikyusyoNoS', $arrSearchParams['txt_SeikyuNoSt']);
        if (!empty($arrSearchParams['txt_SeikyuNoEd']))
            $objStmt->bindStrValue('seikyusyoNoE', $arrSearchParams['txt_SeikyuNoEd']);
        if (!empty($arrSearchParams['txt_SeikyukinSt']))
            $objStmt->bindIntValue('seikyuKingakuS', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinSt']));
        if (!empty($arrSearchParams['txt_SeikyukinEd']))
            $objStmt->bindIntValue('seikyuKingakuE', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinEd']));
        if (!empty($arrSearchParams['sel_Tanto'])){
            //自ﾕｰｻﾞｰ選択時
            if($arrSearchParams['sel_Tanto'] === $this->getAspitSession()->logonUserId()){
                $objStmt->bindIntValue('syoninKaiso1Cd', (int)$this->getAspitSession()->workComCode());
                $objStmt->bindIntValue('syoninKaiso2Cd', (int)$this->getAspitSession()->workBrcCode());
                $objStmt->bindStrValue('syoninId', $this->getAspitSession()->logonUserId());
            }
            //他ﾕｰｻﾞｰ選択時
            else
            {
                //選択されたﾕｰｻﾞｰIDの情報を取得
                $arrUserInfo = $this->selectUserInfo($arrSearchParams['sel_Tanto']);
                $objStmt->bindIntValue('syoninKaiso1Cd', (int)$arrUserInfo['階層1CD']);
                $objStmt->bindIntValue('syoninKaiso2Cd', (int)$arrUserInfo['階層2CD']);
                $objStmt->bindStrValue('syoninId', $arrSearchParams['sel_Tanto']);
            }
        }
        if (isset($arrSearchParams['sel_SyoninUmu']) && $arrSearchParams['sel_SyoninUmu'] !== '')
            $objStmt->bindStrValue('syoninFlowUse', $arrSearchParams['sel_SyoninUmu']);
        //データ取得
        return $objStmt->selectPageDataForVariable($pagingData);
    }

    /**
     * T_公開請求更新（一括確認時）
     *
     * @param array $arrSeikyu 請求キー情報
     * @return int 0以外/成功 0/失敗
     */
    public function updateKoukaiSeikyu(array $arrSeikyu): int
    {

        //ヒアドキュメント内に定数を展開
        $_ = function($s){return $s;};

        //SQL構築
        $strSql = <<<SQL
UPDATE
    [dbo].[T_公開請求]
SET
    受取ｽﾃｰﾀｽ = {$_(UketoriStatus::RELEASE_READ)}
    ,[更新ﾕｰｻﾞID] = :updateUser
    ,[更新日時] = getDate()
WHERE
    [利用者区分] = :riyosyaKbn
AND [階層1CD] = :kaiso1Cd
AND [請求書番号] = :seikyusyoNo
AND [最新ﾌﾗｸﾞ] = :latestFlg

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //利用者区分
        $objStmt->bindIntValue('riyosyaKbn', (int)$arrSeikyu['利用者区分']);
        //階層1CD
        $objStmt->bindStrValue('kaiso1Cd', $arrSeikyu['階層1CD']);
        //請求書番号
        $objStmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //最新ﾌﾗｸﾞ
        $objStmt->bindIntValue('latestFlg', OnOff::ON);

        //UPDATE実行
        return $objStmt->executeSql();
    }
    /**
     * T_請求更新（一括確認時）
     *
     * @param array $arrSeikyu 請求キー情報
     * @return int 0以外/成功 0/失敗
     */
    public function updateSeikyu(array $arrSeikyu): int
    {
        //ヒアドキュメント内に定数を展開
        $_ = function($s){return $s;};

        //SQL構築
        $strSql = <<<SQL
UPDATE
    [dbo].[T_請求]
SET
    受取ｽﾃｰﾀｽ = {$_(UketoriStatus::RELEASE_READ)}
    ,[更新ﾕｰｻﾞID] = :updateUser
    ,[更新日時] = getDate()
WHERE
    [利用者区分] = :riyosyaKbn
AND [階層1CD] = :kaiso1Cd
AND [請求書番号] = :seikyusyoNo
AND [最新ﾌﾗｸﾞ] = :latestFlg

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //利用者区分
        $objStmt->bindIntValue('riyosyaKbn', (int)$arrSeikyu['利用者区分']);
        //階層1CD
        $objStmt->bindStrValue('kaiso1Cd', $arrSeikyu['階層1CD']);
        //請求書番号
        $objStmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //最新ﾌﾗｸﾞ
        $objStmt->bindIntValue('latestFlg', OnOff::ON);

        //UPDATE実行
        return $objStmt->executeSql();
    }

    /**
     * T_公開請求更新（一括承認時）
     *
     * @param array $arrSeikyu 請求キー情報
     * @param array $arrSyoninUserInfo 承認ユーザ情報
     * @return int 0以外/成功 0/失敗
     */
    public function updateKoukaiSeikyuApproval(array $arrSeikyu, array $arrSyoninUserInfo): int
    {
        $intUketoriSt = NULL;

        //ログインユーザーが最初の承認者の場合
        if ($arrSyoninUserInfo['ログインユーザ承認順'] === 1) $intUketoriSt = UketoriStatus::APPROVAL;
        //次の承認者情報がない場合
        if (empty($arrSyoninUserInfo['ユーザID'])) $intUketoriSt = UketoriStatus::APPROVED;
        //条件に当てはまらない場合は更新しない
        if (is_null($intUketoriSt)) return 0;

        //SQL構築
        $strSql = <<<SQL
UPDATE
    [dbo].[T_公開請求]
SET
    受取ｽﾃｰﾀｽ = :uketoriSt
    ,[更新ﾕｰｻﾞID] = :updateUser
    ,[更新日時] = getDate()
WHERE
    [利用者区分] = :riyosyaKbn
AND [階層1CD] = :kaiso1Cd
AND [請求書番号] = :seikyusyoNo
AND [最新ﾌﾗｸﾞ] = :latestFlg

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //受取ｽﾃｰﾀｽ
        $objStmt->bindIntValue('uketoriSt', $intUketoriSt);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //利用者区分
        $objStmt->bindIntValue('riyosyaKbn', (int)$arrSeikyu['利用者区分']);
        //階層1CD
        $objStmt->bindStrValue('kaiso1Cd', $arrSeikyu['階層1CD']);
        //請求書番号
        $objStmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //最新ﾌﾗｸﾞ
        $objStmt->bindIntValue('latestFlg', OnOff::ON);

        //UPDATE実行
        return $objStmt->executeSql();
    }
    /**
     * T_請求更新（一括承認時）
     *
     * @param array $arrSeikyu 請求キー情報
     * @param array $arrSyoninUserInfo 承認ユーザ情報
     * @return int 0以外/成功 0/失敗
     */
    public function updateSeikyuApproval(array $arrSeikyu, array $arrSyoninUserInfo): int
    {
        $intUketoriSt = NULL;

        //ログインユーザーが最初の承認者の場合
        if ($arrSyoninUserInfo['ログインユーザ承認順'] === 1) $intUketoriSt = UketoriStatus::APPROVAL;
        //次の承認者情報がない場合
        if (empty($arrSyoninUserInfo['ユーザID'])) $intUketoriSt = UketoriStatus::APPROVED;
        //条件に当てはまらない場合は更新しない
        if (is_null($intUketoriSt)) return 0;

        //SQL構築
        $strSql = <<<SQL
UPDATE
    [dbo].[T_請求]
SET
    受取ｽﾃｰﾀｽ = :uketoriSt
    ,[更新ﾕｰｻﾞID] = :updateUser
    ,[更新日時] = getDate()
WHERE
    [利用者区分] = :riyosyaKbn
AND [階層1CD] = :kaiso1Cd
AND [請求書番号] = :seikyusyoNo
AND [最新ﾌﾗｸﾞ] = :latestFlg

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //受取ｽﾃｰﾀｽ
        $objStmt->bindIntValue('uketoriSt', $intUketoriSt);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //利用者区分
        $objStmt->bindIntValue('riyosyaKbn', (int)$arrSeikyu['利用者区分']);
        //階層1CD
        $objStmt->bindStrValue('kaiso1Cd', $arrSeikyu['階層1CD']);
        //請求書番号
        $objStmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //最新ﾌﾗｸﾞ
        $objStmt->bindIntValue('latestFlg', OnOff::ON);

        //UPDATE実行
        return $objStmt->executeSql();
    }

    /**
     * T_承認フロー更新
     *
     * @param array $arrSeikyu 請求キー情報
     * @param array $arrSyoninUserInfo 承認ユーザ情報
     * @param string $strApprovalMessage 承認メッセージ
     * @return int 0以外/成功 0/失敗
     */
    public function updateSyoninFlow(array $arrSeikyu,array $arrSyoninUserInfo, string $strApprovalMessage): int
    {

        //SQL構築
        $strSql = <<<SQL
UPDATE
    [dbo].[T_承認ﾌﾛｰ]
SET
    [承認ﾕｰｻﾞID] = :nextUserId
SQL;

        if(!(empty($arrSyoninUserInfo['階層1CD']) && $arrSyoninUserInfo['階層1CD'] !== "0"))
        {
            $strSql .= <<<SQL
            ,[承認階層1CD] = :syoninKaiso1Cd
            
SQL;
        }
        if(!(empty($arrSyoninUserInfo['階層2CD']) && $arrSyoninUserInfo['階層2CD'] !== "0"))
        {
            $strSql .= <<<SQL
            ,[承認階層2CD] = :syoninKaiso2Cd
            
SQL;
        }
        $strSql .= <<<SQL
    ,[承認ﾒｯｾｰｼﾞ_{$arrSyoninUserInfo['ログインユーザ承認順']}] = :approvalMessage
    ,[ｱｸｼｮﾝ_{$arrSyoninUserInfo['ログインユーザ承認順']}] = 1
    ,[更新ﾕｰｻﾞID] = :updateUser
    ,[更新日時] = getDate()
WHERE
    [利用者区分] = :riyosyaKbn
AND [階層1CD] = :kaiso1Cd
AND [請求書番号] = :seikyusyoNo
AND [最新ﾌﾗｸﾞ] = :latestFlg
AND [種別] = :syubetsu

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //承認ﾕｰｻﾞID
        //次の承認ﾕｰｻﾞがいない場合はNULLセット
        if(empty($arrSyoninUserInfo['ユーザID']))
        {
            $objStmt->getPDOStatement()->bindValue(':nextUserId', null, PDO::PARAM_NULL);
        }
        else
        {
            $objStmt->bindStrValue('nextUserId', $arrSyoninUserInfo['ユーザID']);
        }
        //承認階層1CD
        if(!(empty($arrSyoninUserInfo['階層1CD']) && $arrSyoninUserInfo['階層1CD'] !== "0"))
        {
            $objStmt->bindStrValue('syoninKaiso1Cd', $arrSyoninUserInfo['階層1CD']);
        }
        //承認階層2CD
        if(!(empty($arrSyoninUserInfo['階層2CD']) && $arrSyoninUserInfo['階層2CD'] !== "0"))
        {
            $objStmt->bindStrValue('syoninKaiso2Cd', $arrSyoninUserInfo['階層2CD']);
        }
        //承認ﾒｯｾｰｼﾞ_
        $objStmt->bindStrValue('approvalMessage', $strApprovalMessage);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //利用者区分
        $objStmt->bindIntValue('riyosyaKbn', $arrSeikyu['利用者区分']);
        //階層1CD
        $objStmt->bindStrValue('kaiso1Cd', $arrSeikyu['階層1CD']);
        //請求書番号
        $objStmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //最新ﾌﾗｸﾞ
        $objStmt->bindIntValue('latestFlg', OnOff::ON);
        //種別
        $objStmt->bindIntValue('syubetsu', ModuleKind::UKETORI);

        //UPDATE実行
        return $objStmt->executeSql();
    }

    /**
     * T_承認ﾌﾛｰの次承認ﾕｰｻﾞ情報の取得
     *
     * @param array $arrSeikyu 請求キー情報
     * @return array $arrSyoninUser ユーザー情報
     */
    public function selectSyoninUserInfo(array $arrSeikyu): array
    {
        $strUserId = $this->getAspitSession()->logonUserId();
        //承認ﾌﾛｰ更新条件
        $arrSyoninUser = [
            '階層1CD' => '',
            '階層2CD' => '',
            'ユーザID' => '',
            'ログインユーザ承認順' => 0
        ];

        //承認フロー情報取得
        $strSql = <<<SQL
SELECT
    [請求書番号]
    ,[種別]
    ,[ﾕｰｻﾞID_1]
    ,[ﾕｰｻﾞID_2]
    ,[ﾕｰｻﾞID_3]
    ,[ﾕｰｻﾞID_4]
    ,[ﾕｰｻﾞID_5]
FROM
    [T_承認ﾌﾛｰ]
WHERE
    利用者区分 = :riyosyaKbn
AND 階層1CD = :kaiso1Cd
AND 請求書番号 = :seikyusyoNo
AND 最新ﾌﾗｸﾞ = :latestFlg
AND 種別 = :syubetsu
AND 承認階層1CD = :syoninKaiso1Cd
AND 承認階層2CD = :syoninKaiso2Cd
AND 承認ﾕｰｻﾞID = :userId
ORDER BY
    ﾘﾋﾞｼﾞｮﾝ DESC

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //利用者区分
        $objStmt->bindIntValue('riyosyaKbn', $arrSeikyu['利用者区分']);
        //階層1CD
        $objStmt->bindStrValue('kaiso1Cd', $arrSeikyu['階層1CD']);
        //請求書番号
        $objStmt->bindStrValue('seikyusyoNo', $arrSeikyu['請求書番号']);
        //最新ﾌﾗｸﾞ
        $objStmt->bindIntValue('latestFlg', OnOff::ON);
        //種別
        $objStmt->bindIntValue('syubetsu', ModuleKind::UKETORI);
        //承認階層1CD
        $objStmt->bindStrValue('syoninKaiso1Cd', $this->getAspitSession()->workComCode());
        //承認階層2CD
        $objStmt->bindStrValue('syoninKaiso2Cd', $this->getAspitSession()->workBrcCode());
        //承認ﾕｰｻﾞID
        $objStmt->bindStrValue('userId', $strUserId);
        //データ取得
        $arrSyoninFlow = $objStmt->selectArrayData();

        //承認ﾌﾛｰにデータが存在しない場合、空データを送信
        if(empty($arrSyoninFlow)){
            return $arrSyoninUser;
        }

        //ログインユーザーの承認対象が何番目かを取得
        switch($strUserId){
            case $arrSyoninFlow[0]['ﾕｰｻﾞID_1']:
                $strNextUserId = $arrSyoninFlow[0]['ﾕｰｻﾞID_2'];
                $arrSyoninUser['ログインユーザ承認順'] = 1;
                break;
            case $arrSyoninFlow[0]['ﾕｰｻﾞID_2']:
                $strNextUserId = $arrSyoninFlow[0]['ﾕｰｻﾞID_3'];
                $arrSyoninUser['ログインユーザ承認順'] = 2;
                break;
            case $arrSyoninFlow[0]['ﾕｰｻﾞID_3']:
                $strNextUserId = $arrSyoninFlow[0]['ﾕｰｻﾞID_4'];
                $arrSyoninUser['ログインユーザ承認順'] = 3;
                break;
            case $arrSyoninFlow[0]['ﾕｰｻﾞID_4']:
                $strNextUserId = $arrSyoninFlow[0]['ﾕｰｻﾞID_5'];
                $arrSyoninUser['ログインユーザ承認順'] = 4;
                break;
            case $arrSyoninFlow[0]['ﾕｰｻﾞID_5']:
                $strNextUserId = '';
                $arrSyoninUser['ログインユーザ承認順'] = 5;
                break;
            default:
                $strNextUserId = '';
                break;
        }
        //データが存在しない場合、空データを送信
        if(empty($strNextUserId)){
            return $arrSyoninUser;
        }

        //データ取得
        $arrNextUserInfo = $this->selectUserInfo($strNextUserId);

        //ﾕｰｻﾞｰﾏｽﾀにデータが存在しない場合、空データを送信
        if(empty($arrNextUserInfo['階層1CD'])){
            return $arrSyoninUser;
        }

        //ﾕｰｻﾞｰ情報をセット
        $arrSyoninUser['階層1CD'] = $arrNextUserInfo['階層1CD'];
        $arrSyoninUser['階層2CD'] = $arrNextUserInfo['階層2CD'];
        $arrSyoninUser['ユーザID'] = $strNextUserId;

        //データ取得
        return $arrSyoninUser;
    }

    /**
     * M_ユーザから企業CD、店舗CDを取得
     *
     * @param string $strUserId ﾕｰｻﾞｰID
     * @return array $arrUserInfo ユーザー情報
     */
    public function selectUserInfo(string $strUserId): array
    {
        $arrUser = ['階層1CD'=>'','階層2CD'=>''] ;
        //次承認ﾕｰｻﾞｰの情報を取得
        $strSql = <<<SQL
SELECT
    [企業CD]
    ,[店舗CD]
FROM
    [M_ユーザ]
WHERE
    [ﾕｰｻﾞID] = :userId

SQL;

    //プリペアドステートメント
    $objStmt = $this->prepare($strSql);
    //ﾕｰｻﾞID
    $objStmt->bindStrValue('userId', $strUserId);
    //データ取得
    $arrUserInfo = $objStmt->selectArrayData();

    //ﾕｰｻﾞｰﾏｽﾀにデータが存在しない場合、空データを送信
    if(empty($arrUserInfo)){
        return $arrUser;
    }

    //ﾕｰｻﾞｰ情報をセット
    $arrUser['階層1CD'] = $arrUserInfo[0]['企業CD'];
    $arrUser['階層2CD'] = $arrUserInfo[0]['店舗CD'];

    //データ取得
    return $arrUser;
}


        /**
     * CSV出力用
     *
     * @param array $arrSearchParams 検索条件
     * @param bool $bolAllKaisoFlg 全階層参照フラグ
     * @return array 検索一覧
     */
    public function selectKoukaiSeikyuDataCSV(array $arrSearchParams,bool $bolAllKaisoFlg): array
    {
        //SQL構築（条件分岐が多いため、ヒアドキュメントは使用しない）
        $strSql  = " WITH BASE AS(  ";
        $strSql .= " SELECT  ";
        $strSql .= "	 T.[請求書番号] ";
        $strSql .= "	,T.[利用者区分] ";
        $strSql .= "	,T.[受取ｽﾃｰﾀｽ] ";
        $strSql .= "	,T.[公開日時] ";
        $strSql .= "	,T.[改訂番号] ";
        if($bolAllKaisoFlg){
            $strSql .= "	,T.[受取先階層2CD] ";
        }
        else
        {
            $strSql .= "	,'' AS 受取先階層2CD ";
        }
        $strSql .= "	,T.[階層1CD] ";
        $strSql .= "	,T.[階層2CD] ";
        $strSql .= "	,T.[階層3CD] ";
        //全階層参照権限有の場合、階層2CDは参照不要
        if($bolAllKaisoFlg){
            $strSql .= "	,受取先階層2.[名称] AS 受取先階層2名称 ";
        }
        else
        {
            $strSql .= "	,'' AS 受取先階層2名称 ";
        }
        $strSql .= "	,発行元階層1.[名称] AS 発行側階層1名称 ";
        $strSql .= "	,発行元階層2.[名称] AS 発行側階層2名称 ";
        $strSql .= "	,発行元階層3.[名称] AS 発行側階層3名称 ";
        $strSql .= "    ,FORMAT(T.[公開日時],'yyyy/MM/dd') AS 発行日 ";
        $strSql .= "    ,CASE WHEN IsDate( CONVERT(varchar,T.[請求締日]) ) = '0' ";
        $strSql .= "    THEN    Null ";
        $strSql .= "    ELSE    FORMAT(CONVERT(datetime,CONVERT(varchar,T.[請求締日])),'yyyy/MM/dd') ";
        $strSql .= "    END AS 締日 ";
        $strSql .= "    ,CASE WHEN IsDate( CONVERT(varchar,T.[入金期限]) ) = '0' ";
        $strSql .= "    THEN    Null ";
        $strSql .= "    ELSE    FORMAT(CONVERT(datetime,CONVERT(varchar,T.[入金期限])),'yyyy/MM/dd') ";
        $strSql .= "    END AS 入金期限 ";
        $strSql .= "	,CONVERT(varchar,FORMAT(T.[請求金額], '#,###')) AS 請求金額 ";
        $strSql .= "	,状況.ﾊﾟﾗﾒｰﾀ3 AS 確認状況 ";
        $strSql .= "   ,CASE WHEN T.[受取先承認ﾌﾛｰ利用有無] = " . OnOff::OFF . " THEN '承認不要' ";
        $strSql .= "      ELSE    状況.ﾊﾟﾗﾒｰﾀ4 ";
        $strSql .= "    END AS 承認状況 ";
        $strSql .= "    ,ユーザ.ﾕｰｻﾞ名 AS 承認担当 ";
        $strSql .= " ,CASE WHEN ISNULL(T.[添付ﾌｧｲﾙUUID1],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[添付ﾌｧｲﾙUUID2],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[添付ﾌｧｲﾙUUID3],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[添付ﾌｧｲﾙUUID4],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[添付ﾌｧｲﾙUUID5],'') = '' ";
        $strSql .= "       THEN '無' ";
        $strSql .= "   ELSE    '有' ";
        $strSql .= "  END AS 添付資料_発行 ";
        $strSql .= " ,CASE WHEN ISNULL(T.[受取先添付ﾌｧｲﾙUUID1],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[受取先添付ﾌｧｲﾙUUID2],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[受取先添付ﾌｧｲﾙUUID3],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[受取先添付ﾌｧｲﾙUUID4],'') = '' ";
        $strSql .= "       AND  ISNULL(T.[受取先添付ﾌｧｲﾙUUID5],'') = '' ";
        $strSql .= "       THEN '無' ";
        $strSql .= "   ELSE    '有' ";
        $strSql .= "  END AS 添付資料 ";
        $strSql .= " FROM [T_公開請求] AS T ";
        //全階層閲覧フラグ無の場合、階層2CDは参照不要
        if($bolAllKaisoFlg){
            $strSql .= "            LEFT OUTER JOIN [M_請求階層2] AS 受取先階層2 ";
            $strSql .= "                ON T.[受取先利用者区分] = 受取先階層2.[利用者区分] ";
            $strSql .= "                AND T.[受取先階層1CD] = 受取先階層2.[階層1CD] ";
            $strSql .= "                AND T.[受取先階層2CD] = 受取先階層2.[階層2CD] ";
        }
        $strSql .= "        INNER JOIN [M_請求階層1] AS 発行元階層1 ";
        $strSql .= "            ON T.[利用者区分] = 発行元階層1.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 発行元階層1.[階層1CD] ";
        $strSql .= "        LEFT OUTER JOIN [M_請求階層2] AS 発行元階層2 ";
        $strSql .= "            ON T.[利用者区分] = 発行元階層2.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 発行元階層2.[階層1CD] ";
        $strSql .= "            AND T.[階層2CD] = 発行元階層2.[階層2CD] ";
        $strSql .= "        LEFT OUTER JOIN [M_請求階層3] AS 発行元階層3 ";
        $strSql .= "            ON T.[利用者区分] = 発行元階層3.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 発行元階層3.[階層1CD] ";
        $strSql .= "            AND T.[階層2CD] = 発行元階層3.[階層2CD] ";
        $strSql .= "            AND T.[階層3CD] = 発行元階層3.[階層3CD] ";
        $strSql .= "       INNER JOIN [M_請求書発行個別設定] AS 個別設定 ";
        $strSql .= "            ON T.[利用者区分] = 個別設定.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 個別設定.[階層1CD] ";
        $strSql .= "            AND T.[受取先利用者区分] = 個別設定.[受取利用者区分] ";
        $strSql .= "            AND T.[受取先階層1CD] = 個別設定.[受取階層1CD] ";
        $strSql .= "            AND T.[請求書書式] = 個別設定.[請求書書式] ";
        $strSql .= "       LEFT OUTER JOIN T_承認ﾌﾛｰ AS 承認ﾌﾛｰ ";
        $strSql .= "            ON T.[利用者区分] = 承認ﾌﾛｰ.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 承認ﾌﾛｰ.[階層1CD] ";
        $strSql .= "            AND T.[請求書番号] = 承認ﾌﾛｰ.[請求書番号] ";
        $strSql .= "            AND 承認ﾌﾛｰ.[種別] = " . ModuleKind::UKETORI . " ";
        $strSql .= "            AND 承認ﾌﾛｰ.[最新ﾌﾗｸﾞ] = " . OnOff::ON . " ";
        $strSql .= "       LEFT OUTER JOIN [M_ユーザ] AS ユーザ ";
        $strSql .= "           ON 承認ﾌﾛｰ.[承認階層1CD] = ユーザ.[企業CD] ";
        $strSql .= "           AND 承認ﾌﾛｰ.[承認階層2CD] = ユーザ.[店舗CD] ";
        $strSql .= "           AND 承認ﾌﾛｰ.[承認ﾕｰｻﾞID] = ユーザ.[ﾕｰｻﾞID] ";
        $strSql .= "       INNER JOIN [M_ﾊﾟﾗﾒｰﾀ] AS 状況 ";
        $strSql .= "           ON CONVERT(NVARCHAR,T.[受取ｽﾃｰﾀｽ]) = 状況.[ﾊﾟﾗﾒｰﾀ1] ";
        $strSql .= "           AND 状況.[抽出KEY] = 'uketori_status' ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 発行添付1 ";
        $strSql .= "           ON T.[添付ﾌｧｲﾙUUID1] = 発行添付1.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID1] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 発行添付2 ";
        $strSql .= "           ON T.[添付ﾌｧｲﾙUUID2] = 発行添付2.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID2] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 発行添付3 ";
        $strSql .= "           ON T.[添付ﾌｧｲﾙUUID3] = 発行添付3.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID3] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 発行添付4 ";
        $strSql .= "           ON T.[添付ﾌｧｲﾙUUID4] = 発行添付4.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID3] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 発行添付5 ";
        $strSql .= "           ON T.[添付ﾌｧｲﾙUUID5] = 発行添付5.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID5] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 受取添付1 ";
        $strSql .= "           ON T.[受取先添付ﾌｧｲﾙUUID1] = 受取添付1.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID1] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 受取添付2 ";
        $strSql .= "           ON T.[受取先添付ﾌｧｲﾙUUID2] = 受取添付2.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID2] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 受取添付3 ";
        $strSql .= "           ON T.[受取先添付ﾌｧｲﾙUUID3] = 受取添付3.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID3] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 受取添付4 ";
        $strSql .= "           ON T.[受取先添付ﾌｧｲﾙUUID4] = 受取添付4.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID3] IS NOT NULL ";
        $strSql .= "       LEFT OUTER JOIN [T_請求添付] AS 受取添付5 ";
        $strSql .= "           ON T.[受取先添付ﾌｧｲﾙUUID5] = 受取添付5.[UUID] ";
        $strSql .= "           AND  T.[添付ﾌｧｲﾙUUID5] IS NOT NULL ";
        $strSql .= "      WHERE   T.[受取先利用者区分] = :ukeRiyosyaKbn ";
        $strSql .= "        AND   T.[受取先階層1CD] = :ukeKaiso1Cd ";
        $strSql .= "        AND   T.[最新ﾌﾗｸﾞ] = " . OnOff::ON . " ";
        $strSql .= "        AND   (承認ﾌﾛｰ.[種別] IS NULL OR (T.[受取先承認ﾌﾛｰ利用有無] = " . OnOff::ON . " AND 承認ﾌﾛｰ.[種別] = " . ModuleKind::UKETORI . " AND 承認ﾌﾛｰ.[最新ﾌﾗｸﾞ] = " . OnOff::ON . ") ";
        $strSql .= "               ) ";
        //全階層参照権限有の場合、請求書出力ﾊﾟﾀｰﾝは参照不要
        if(!$bolAllKaisoFlg){
            $strSql .= "        AND   T.[請求書出力ﾊﾟﾀｰﾝ] NOT IN ('" . SeikyuPattern::A . "', '" . SeikyuPattern::D . "')";
        }

        //全階層参照権限有の場合、階層2CDは参照不要
        if($bolAllKaisoFlg){
            if (!empty($arrSearchParams['sel_Kaiso2Cd'])) {
                $strSql .= " AND   T.[受取先階層2CD] = :ukeKaiso2Cd_2 ";
            }
        }else{
            if (empty($arrSearchParams['sel_Kaiso2Cd'])) {
                $strSql .= " AND   T.[受取先階層2CD] = :ukeKaiso2Cd ";
            }else{
                $strSql .= " AND   T.[受取先階層2CD] = :ukeKaiso2Cd_2 ";
            }
        }
        if (!empty($arrSearchParams['sel_HakkoKaiso1Cd'])) {
            $strSql .= "AND   T.[利用者区分] = :riyosyaKbn ";
            $strSql .= "AND   T.[階層1CD] = :kaiso1Cd ";
        }
        if (!empty($arrSearchParams['sel_HakkoKaiso2Cd'])) {
            $strSql .= "AND   T.[階層2CD] = :kaiso2Cd ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateSt'])) {
            $strSql .= "AND   T.[公開日時] >= :koukaiDateS ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateEd'])) {
            $strSql .= "AND   T.[公開日時] <= :koukaiDateE ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateSt'])) {
            $strSql .= "AND   T.[請求締日] >= :shimeDateS ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateEd'])) {
            $strSql .= "AND   T.[請求締日] <= :shimeDateE ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateSt'])) {
            $strSql .= "AND   T.[入金期限] >= :nyukinKigenS ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateEd'])) {
            $strSql .= "AND   T.[入金期限] <= :nyukinKigenE ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoSt'])) {
            $strSql .= "AND   T.[請求書番号] >= :seikyusyoNoS ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoEd'])) {
            $strSql .= "AND   T.[請求書番号] <= :seikyusyoNoE ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinSt'])) {
            $strSql .= "AND   T.[請求金額] >= :seikyuKingakuS ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinEd'])) {
            $strSql .= "AND   T.[請求金額] <= :seikyuKingakuE ";
        }
        if (!empty($arrSearchParams['chk_kakunin_st'])) {
            $strSql .= "AND T.[受取ｽﾃｰﾀｽ] in  ( ";

            foreach ($arrSearchParams['chk_kakunin_st'] as $strCheckedVal){
                //未読
                $strReleaseUnread = (string)UketoriStatus::RELEASE_UNREAD;
                if($strCheckedVal === $strReleaseUnread){
                    $strSql .= UketoriStatus::UNTREATED.',';
                    $strSql .= UketoriStatus::RELEASE_UNREAD.',';
                }
                //既読
                $strReleaseRead = (string)UketoriStatus::RELEASE_READ;
                if($strCheckedVal === $strReleaseRead){
                    $strSql .= UketoriStatus::RELEASE_READ.',';
                    $strSql .= UketoriStatus::APPROVAL.',';
                    $strSql .= UketoriStatus::APPROVED.',';
                    $strSql .= UketoriStatus::SEND_BACK_UKETORI.',';
                }
                //差戻（発行側）
                $strSendBackHakko = (string)UketoriStatus::SEND_BACK_HAKKO;
                if($strCheckedVal === $strSendBackHakko){
                    $strSql .= UketoriStatus::SEND_BACK_HAKKO.',';
                }
            }
            $strSql = rtrim($strSql,',');
            $strSql .= "  ) ";
        }
        if (!empty($arrSearchParams['chk_syonin_st'])) {
            $strSql .= "AND T.[受取ｽﾃｰﾀｽ] in  ( ";

            foreach ($arrSearchParams['chk_syonin_st'] as $strCheckedVal){
                $strSql .= $strCheckedVal . ',';
            }
            $strSql = rtrim($strSql,',');
            $strSql .= "  ) ";
        }
        if (!empty($arrSearchParams['sel_Tanto'])) {
            $strSql .= "AND   承認ﾌﾛｰ.[承認階層1CD] = :syoninKaiso1Cd ";
            $strSql .= "AND   承認ﾌﾛｰ.[承認階層2CD] = :syoninKaiso2Cd ";
            $strSql .= "AND   承認ﾌﾛｰ.[承認ﾕｰｻﾞID] = :syoninId ";
        }
        if (isset($arrSearchParams['sel_SyoninUmu']) && $arrSearchParams['sel_SyoninUmu'] !== '') {
            $strSql .= "AND   T.[受取先承認ﾌﾛｰ利用有無] = :syoninFlowUse ";
        }
        //チェック有時、条件除外
        if (empty($arrSearchParams['chk_sakujo_flg'])) {
            $strSql .= "AND   T.[削除ﾌﾗｸﾞ] = " . OnOff::OFF . " ";
        }

        //並び順の指定
        $strSql .= ' ) SELECT  ';
        $strSql .= "  請求書番号 ";
        $strSql .= " ,改訂番号 ";
        $strSql .= " ,受取先階層2CD ";
        $strSql .= " ,階層1CD ";
        $strSql .= " ,階層2CD ";
        $strSql .= " ,階層3CD ";
        $strSql .= " ,受取先階層2名称 ";
        $strSql .= " ,発行側階層1名称 ";
        $strSql .= " ,発行側階層2名称 ";
        $strSql .= " ,発行側階層3名称 ";
        $strSql .= " ,発行日 ";
        $strSql .= " ,締日 ";
        $strSql .= " ,入金期限 ";
        $strSql .= " ,請求金額 ";
        $strSql .= " ,確認状況 ";
        $strSql .= " ,承認状況 ";
        $strSql .= " ,承認担当 ";
        $strSql .= " ,添付資料_発行 ";
        $strSql .= " ,添付資料 ";
        $strSql .= "  FROM BASE";
        $strSql .= ' ORDER BY [利用者区分], [階層1CD], [受取ｽﾃｰﾀｽ], [公開日時] ';

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('ukeRiyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('ukeKaiso1Cd', $this->getAspitSession()->workComCode());
        //ログインユーザで店舗CD制限
        if ($bolAllKaisoFlg){
            if (!empty($arrSearchParams['sel_Kaiso2Cd']))
                $objStmt->bindIntValue('ukeKaiso2Cd_2', (int)$arrSearchParams['sel_Kaiso2Cd']);
        }else{
            $objStmt->bindIntValue('ukeKaiso2Cd', $this->getAspitSession()->workBrcCode());
        }

        //パラメータ
        if (!empty($arrSearchParams['sel_HakkoKaiso1Cd'])){
            $arrKaiso1CdData = explode(',',$arrSearchParams['sel_HakkoKaiso1Cd']);
            $objStmt->bindIntValue('riyosyaKbn', (int)$arrKaiso1CdData[1]);
            $objStmt->bindIntValue('kaiso1Cd', (int)$arrKaiso1CdData[0]);
        }
        if (!empty($arrSearchParams['sel_HakkoKaiso2Cd']))
            $objStmt->bindIntValue('kaiso2Cd', (int)$arrSearchParams['sel_HakkoKaiso2Cd']);
        if (!empty($arrSearchParams['txt_HakkouDateSt']))
            $objStmt->bindStrValue('koukaiDateS', $arrSearchParams['txt_HakkouDateSt'] . ' 00:00:00.000');
        if (!empty($arrSearchParams['txt_HakkouDateEd']))
            $objStmt->bindStrValue('koukaiDateE', $arrSearchParams['txt_HakkouDateEd'] . ' 23:59:59.999');
        if (!empty($arrSearchParams['txt_ShimeDateSt']))
            $objStmt->bindIntValue('shimeDateS', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateSt']) );
        if (!empty($arrSearchParams['txt_ShimeDateEd']))
            $objStmt->bindIntValue('shimeDateE', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateEd']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateSt']))
            $objStmt->bindIntValue('nyukinKigenS', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateSt']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateEd']))
            $objStmt->bindIntValue('nyukinKigenE', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateEd']) );
        if (!empty($arrSearchParams['txt_SeikyuNoSt']))
            $objStmt->bindStrValue('seikyusyoNoS', $arrSearchParams['txt_SeikyuNoSt']);
        if (!empty($arrSearchParams['txt_SeikyuNoEd']))
            $objStmt->bindStrValue('seikyusyoNoE', $arrSearchParams['txt_SeikyuNoEd']);
        if (!empty($arrSearchParams['txt_SeikyukinSt']))
            $objStmt->bindIntValue('seikyuKingakuS', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinSt']));
        if (!empty($arrSearchParams['txt_SeikyukinEd']))
            $objStmt->bindIntValue('seikyuKingakuE', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinEd']));
        if (!empty($arrSearchParams['sel_Tanto'])){
            //自ﾕｰｻﾞｰ選択時
            if($arrSearchParams['sel_Tanto'] === $this->getAspitSession()->logonUserId()){
                $objStmt->bindIntValue('syoninKaiso1Cd', (int)$this->getAspitSession()->workComCode());
                $objStmt->bindIntValue('syoninKaiso2Cd', (int)$this->getAspitSession()->workBrcCode());
                $objStmt->bindStrValue('syoninId', $this->getAspitSession()->logonUserId());
            }
            //他ﾕｰｻﾞｰ選択時
            else
            {
                //選択されたﾕｰｻﾞｰIDの情報を取得
                $arrUserInfo = $this->selectUserInfo($arrSearchParams['sel_Tanto']);
                $objStmt->bindIntValue('syoninKaiso1Cd', (int)$arrUserInfo['階層1CD']);
                $objStmt->bindIntValue('syoninKaiso2Cd', (int)$arrUserInfo['階層2CD']);
                $objStmt->bindStrValue('syoninId', $arrSearchParams['sel_Tanto']);
            }
        }
        if (isset($arrSearchParams['sel_SyoninUmu']) && $arrSearchParams['sel_SyoninUmu'] !== '')
            $objStmt->bindStrValue('syoninFlowUse', $arrSearchParams['sel_SyoninUmu']);
        //データ取得
        return $objStmt->selectArrayData();
    }

        /**
     * 添付ファイルダウンロード
     *
     * @param string $strUUID 取得UUID
     * @return array ファイルデータ
     */
    public function selectFileData(string $strUUID): array
    {

        //ヒアドキュメント内に定数を展開
        $_ = function($s){return $s;};

        //ファイルデータ取得
        $strSql = <<<SQL
    SELECT
     [ﾌｧｲﾙ名称]
    ,[添付ﾌｧｲﾙ]
    FROM [T_請求添付]
    WHERE [UUID] = :uuid
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('uuid', $strUUID);
        //データ取得
        $arrData = $objStmt->selectArrayData();

        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet['ﾌｧｲﾙ名称'] = $item['ﾌｧｲﾙ名称'];
            $arrRet['添付ﾌｧｲﾙ'] = $item['添付ﾌｧｲﾙ'];
        }
        return $arrRet;
    }

    /**
     * チェックボックス情報保持用
     *
     * @param array $arrSearchParams 検索条件
     * @param bool $bolAllKaisoFlg 全階層参照フラグ
     * @return array 取得データ
     * @throws AspitException DBエラー発生時
     */
    public function selectKoukaiSeikyuDataCheck(array $arrSearchParams,bool $bolAllKaisoFlg): array
    {
        //SQL構築（条件分岐が多いため、ヒアドキュメントは使用しない）
        $strSql  = " WITH BASE AS(  ";
        $strSql .= " SELECT  ";
        $strSql .= "	 T.[利用者区分] ";
        $strSql .= "	,T.[受取ｽﾃｰﾀｽ] ";
        $strSql .= "	,T.[公開日時] ";
        $strSql .= "	,T.[階層1CD] ";
        $strSql .= "	,T.[請求書番号] ";
        $strSql .= " FROM [T_公開請求] AS T ";
        //全階層閲覧フラグ無の場合、階層2CDは参照不要
        if($bolAllKaisoFlg){
            $strSql .= "            LEFT OUTER JOIN [M_請求階層2] AS 受取先階層2 ";
            $strSql .= "                ON T.[受取先利用者区分] = 受取先階層2.[利用者区分] ";
            $strSql .= "                AND T.[受取先階層1CD] = 受取先階層2.[階層1CD] ";
            $strSql .= "                AND T.[受取先階層2CD] = 受取先階層2.[階層2CD] ";
        }
        $strSql .= "        INNER JOIN [M_請求階層1] AS 発行元階層1 ";
        $strSql .= "            ON T.[利用者区分] = 発行元階層1.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 発行元階層1.[階層1CD] ";
        $strSql .= "        LEFT OUTER JOIN [M_請求階層2] AS 発行元階層2 ";
        $strSql .= "            ON T.[利用者区分] = 発行元階層2.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 発行元階層2.[階層1CD] ";
        $strSql .= "            AND T.[階層2CD] = 発行元階層2.[階層2CD] ";
        $strSql .= "        LEFT OUTER JOIN [M_請求階層3] AS 発行元階層3 ";
        $strSql .= "            ON T.[利用者区分] = 発行元階層3.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 発行元階層3.[階層1CD] ";
        $strSql .= "            AND T.[階層2CD] = 発行元階層3.[階層2CD] ";
        $strSql .= "            AND T.[階層3CD] = 発行元階層3.[階層3CD] ";
        $strSql .= "       INNER JOIN [M_請求書発行個別設定] AS 個別設定 ";
        $strSql .= "            ON T.[利用者区分] = 個別設定.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 個別設定.[階層1CD] ";
        $strSql .= "            AND T.[受取先利用者区分] = 個別設定.[受取利用者区分] ";
        $strSql .= "            AND T.[受取先階層1CD] = 個別設定.[受取階層1CD] ";
        $strSql .= "            AND T.[請求書書式] = 個別設定.[請求書書式] ";
        $strSql .= "       LEFT OUTER JOIN T_承認ﾌﾛｰ AS 承認ﾌﾛｰ ";
        $strSql .= "            ON T.[利用者区分] = 承認ﾌﾛｰ.[利用者区分] ";
        $strSql .= "            AND T.[階層1CD] = 承認ﾌﾛｰ.[階層1CD] ";
        $strSql .= "            AND T.[請求書番号] = 承認ﾌﾛｰ.[請求書番号] ";
        $strSql .= "            AND 承認ﾌﾛｰ.[種別] = " . ModuleKind::UKETORI . " ";
        $strSql .= "            AND 承認ﾌﾛｰ.[最新ﾌﾗｸﾞ] = " . OnOff::ON . " ";
        $strSql .= "       LEFT OUTER JOIN [M_ユーザ] AS ユーザ ";
        $strSql .= "           ON 承認ﾌﾛｰ.[承認階層1CD] = ユーザ.[企業CD] ";
        $strSql .= "           AND 承認ﾌﾛｰ.[承認階層2CD] = ユーザ.[店舗CD] ";
        $strSql .= "           AND 承認ﾌﾛｰ.[承認ﾕｰｻﾞID] = ユーザ.[ﾕｰｻﾞID] ";
        $strSql .= "       INNER JOIN [M_ﾊﾟﾗﾒｰﾀ] AS 状況 ";
        $strSql .= "           ON CONVERT(NVARCHAR,T.[受取ｽﾃｰﾀｽ]) = 状況.[ﾊﾟﾗﾒｰﾀ1] ";
        $strSql .= "           AND 状況.[抽出KEY] = 'uketori_status' ";
        $strSql .= "      WHERE   T.[受取先利用者区分] = :ukeRiyosyaKbn ";
        $strSql .= "        AND   T.[受取先階層1CD] = :ukeKaiso1Cd ";
        $strSql .= "        AND   T.[最新ﾌﾗｸﾞ] = " . OnOff::ON . " ";
        $strSql .= "        AND   (承認ﾌﾛｰ.[種別] IS NULL OR (T.[受取先承認ﾌﾛｰ利用有無] = " . OnOff::ON . " AND 承認ﾌﾛｰ.[種別] = " . ModuleKind::UKETORI . " AND 承認ﾌﾛｰ.[最新ﾌﾗｸﾞ] = " . OnOff::ON . ") ";
        $strSql .= "               ) ";
        //全階層参照権限有の場合、請求書出力ﾊﾟﾀｰﾝは参照不要
        if(!$bolAllKaisoFlg){
            $strSql .= "        AND   T.[請求書出力ﾊﾟﾀｰﾝ] NOT IN ('" . SeikyuPattern::A . "', '" . SeikyuPattern::D . "')";
        }
        //全階層参照権限有の場合、階層2CDは参照不要
        if($bolAllKaisoFlg){
            if (!empty($arrSearchParams['sel_Kaiso2Cd'])) {
                $strSql .= " AND   T.[受取先階層2CD] = :ukeKaiso2Cd_2 ";
            }
        }else{
            if (empty($arrSearchParams['sel_Kaiso2Cd'])) {
                $strSql .= " AND   T.[受取先階層2CD] = :ukeKaiso2Cd ";
            }else{
                $strSql .= " AND   T.[受取先階層2CD] = :ukeKaiso2Cd_2 ";
            }
        }
        if (!empty($arrSearchParams['sel_HakkoKaiso1Cd'])) {
            $strSql .= "AND   T.[利用者区分] = :riyosyaKbn ";
            $strSql .= "AND   T.[階層1CD] = :kaiso1Cd ";
        }
        if (!empty($arrSearchParams['sel_HakkoKaiso2Cd'])) {
            $strSql .= "AND   T.[階層2CD] = :kaiso2Cd ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateSt'])) {
            $strSql .= "AND   T.[公開日時] >= :koukaiDateS ";
        }
        if (!empty($arrSearchParams['txt_HakkouDateEd'])) {
            $strSql .= "AND   T.[公開日時] <= :koukaiDateE ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateSt'])) {
            $strSql .= "AND   T.[請求締日] >= :shimeDateS ";
        }
        if (!empty($arrSearchParams['txt_ShimeDateEd'])) {
            $strSql .= "AND   T.[請求締日] <= :shimeDateE ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateSt'])) {
            $strSql .= "AND   T.[入金期限] >= :nyukinKigenS ";
        }
        if (!empty($arrSearchParams['txt_NyukinlimDateEd'])) {
            $strSql .= "AND   T.[入金期限] <= :nyukinKigenE ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoSt'])) {
            $strSql .= "AND   T.[請求書番号] >= :seikyusyoNoS ";
        }
        if (!empty($arrSearchParams['txt_SeikyuNoEd'])) {
            $strSql .= "AND   T.[請求書番号] <= :seikyusyoNoE ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinSt'])) {
            $strSql .= "AND   T.[請求金額] >= :seikyuKingakuS ";
        }
        if (!empty($arrSearchParams['txt_SeikyukinEd'])) {
            $strSql .= "AND   T.[請求金額] <= :seikyuKingakuE ";
        }
        if (!empty($arrSearchParams['chk_kakunin_st'])) {
            $strSql .= "AND T.[受取ｽﾃｰﾀｽ] in  ( ";

            foreach ($arrSearchParams['chk_kakunin_st'] as $strCheckedVal){
                //未読
                $strReleaseUnread = (string)UketoriStatus::RELEASE_UNREAD;
                if($strCheckedVal === $strReleaseUnread){
                    $strSql .= UketoriStatus::UNTREATED.',';
                    $strSql .= UketoriStatus::RELEASE_UNREAD.',';
                }
                //既読
                $strReleaseRead = (string)UketoriStatus::RELEASE_READ;
                if($strCheckedVal === $strReleaseRead){
                    $strSql .= UketoriStatus::RELEASE_READ.',';
                    $strSql .= UketoriStatus::APPROVAL.',';
                    $strSql .= UketoriStatus::APPROVED.',';
                    $strSql .= UketoriStatus::SEND_BACK_UKETORI.',';
                }
                //差戻（発行側）
                $strSendBackHakko = (string)UketoriStatus::SEND_BACK_HAKKO;
                if($strCheckedVal === $strSendBackHakko){
                    $strSql .= UketoriStatus::SEND_BACK_HAKKO.',';
                }
            }
            $strSql = rtrim($strSql,',');
            $strSql .= "  ) ";
        }
        if (!empty($arrSearchParams['chk_syonin_st'])) {
            $strSql .= "AND T.[受取ｽﾃｰﾀｽ] in  ( ";

            foreach ($arrSearchParams['chk_syonin_st'] as $strCheckedVal){
                $strSql .= $strCheckedVal . ',';
            }
            $strSql = rtrim($strSql,',');
            $strSql .= "  ) ";
        }
        if (!empty($arrSearchParams['sel_Tanto'])) {
            $strSql .= "AND   承認ﾌﾛｰ.[承認階層1CD] = :syoninKaiso1Cd ";
            $strSql .= "AND   承認ﾌﾛｰ.[承認階層2CD] = :syoninKaiso2Cd ";
            $strSql .= "AND   承認ﾌﾛｰ.[承認ﾕｰｻﾞID] = :syoninId ";
        }
        if (isset($arrSearchParams['sel_SyoninUmu']) && $arrSearchParams['sel_SyoninUmu'] !== '') {
            $strSql .= "AND   T.[受取先承認ﾌﾛｰ利用有無] = :syoninFlowUse ";
        }
        //チェック有時、条件除外
        if (empty($arrSearchParams['chk_sakujo_flg'])) {
            $strSql .= "AND   T.[削除ﾌﾗｸﾞ] = " . OnOff::OFF . " ";
        }

        //並び順の指定
        $strSql .= ' ) SELECT * FROM BASE ';
        $strSql .= ' ORDER BY [利用者区分],[階層1CD],[受取ｽﾃｰﾀｽ],[公開日時] ';

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('ukeRiyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('ukeKaiso1Cd', $this->getAspitSession()->workComCode());
        //ログインユーザで店舗CD制限
        if ($bolAllKaisoFlg){
            if (!empty($arrSearchParams['sel_Kaiso2Cd']))
                $objStmt->bindIntValue('ukeKaiso2Cd_2', (int)$arrSearchParams['sel_Kaiso2Cd']);
        }else{
            $objStmt->bindIntValue('ukeKaiso2Cd', $this->getAspitSession()->workBrcCode());
        }

        //パラメータ
        if (!empty($arrSearchParams['sel_HakkoKaiso1Cd'])){
            $arrKaiso1CdData = explode(',',$arrSearchParams['sel_HakkoKaiso1Cd']);
            $objStmt->bindIntValue('riyosyaKbn', (int)$arrKaiso1CdData[1]);
            $objStmt->bindIntValue('kaiso1Cd', (int)$arrKaiso1CdData[0]);
        }
        if (!empty($arrSearchParams['sel_HakkoKaiso2Cd']))
            $objStmt->bindIntValue('kaiso2Cd', (int)$arrSearchParams['sel_HakkoKaiso2Cd']);
        if (!empty($arrSearchParams['txt_HakkouDateSt']))
            $objStmt->bindStrValue('koukaiDateS', $arrSearchParams['txt_HakkouDateSt'] . ' 00:00:00.000');
        if (!empty($arrSearchParams['txt_HakkouDateEd']))
            $objStmt->bindStrValue('koukaiDateE', $arrSearchParams['txt_HakkouDateEd'] . ' 23:59:59.999');
        if (!empty($arrSearchParams['txt_ShimeDateSt']))
            $objStmt->bindIntValue('shimeDateS', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateSt']) );
        if (!empty($arrSearchParams['txt_ShimeDateEd']))
            $objStmt->bindIntValue('shimeDateE', (int) str_replace('/','',$arrSearchParams['txt_ShimeDateEd']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateSt']))
            $objStmt->bindIntValue('nyukinKigenS', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateSt']) );
        if (!empty($arrSearchParams['txt_NyukinlimDateEd']))
            $objStmt->bindIntValue('nyukinKigenE', (int) str_replace('/','',$arrSearchParams['txt_NyukinlimDateEd']) );
        if (!empty($arrSearchParams['txt_SeikyuNoSt']))
            $objStmt->bindStrValue('seikyusyoNoS', $arrSearchParams['txt_SeikyuNoSt']);
        if (!empty($arrSearchParams['txt_SeikyuNoEd']))
            $objStmt->bindStrValue('seikyusyoNoE', $arrSearchParams['txt_SeikyuNoEd']);
        if (!empty($arrSearchParams['txt_SeikyukinSt']))
            $objStmt->bindIntValue('seikyuKingakuS', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinSt']));
        if (!empty($arrSearchParams['txt_SeikyukinEd']))
            $objStmt->bindIntValue('seikyuKingakuE', (int)str_replace(',','',$arrSearchParams['txt_SeikyukinEd']));
        if (!empty($arrSearchParams['sel_Tanto'])){
            //自ﾕｰｻﾞｰ選択時
            if($arrSearchParams['sel_Tanto'] === $this->getAspitSession()->logonUserId()){
                $objStmt->bindIntValue('syoninKaiso1Cd', (int)$this->getAspitSession()->workComCode());
                $objStmt->bindIntValue('syoninKaiso2Cd', (int)$this->getAspitSession()->workBrcCode());
                $objStmt->bindStrValue('syoninId', $this->getAspitSession()->logonUserId());
            }
            //他ﾕｰｻﾞｰ選択時
            else
            {
                //選択されたﾕｰｻﾞｰIDの情報を取得
                $arrUserInfo = $this->selectUserInfo($arrSearchParams['sel_Tanto']);
                $objStmt->bindIntValue('syoninKaiso1Cd', (int)$arrUserInfo['階層1CD']);
                $objStmt->bindIntValue('syoninKaiso2Cd', (int)$arrUserInfo['階層2CD']);
                $objStmt->bindStrValue('syoninId', $arrSearchParams['sel_Tanto']);
            }
        }
        if (isset($arrSearchParams['sel_SyoninUmu']) && $arrSearchParams['sel_SyoninUmu'] !== '')
            $objStmt->bindStrValue('syoninFlowUse', $arrSearchParams['sel_SyoninUmu']);

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * PDFプレビュー用データ取得
     *
     * @param array $arrPostParams リクエスト配列
     * @return array ファイルデータ
     */
    public function getPdfFileData(array $arrPostParams): array
    {

        //ヒアドキュメント内に定数を展開
        $_ = function($s){return $s;};

        $strSql = <<<SQL
SELECT [PDFﾌｧｲﾙ]
,[作成ｽﾃｰﾀｽ]
FROM [T_請求ｲﾒｰｼﾞ]
WHERE  [利用者区分] = :riyosyaKbn
AND  [階層1CD] = :kaiso1Cd
AND  [請求書番号] = :seikyusyoNo
AND  [改訂番号] = :kaiteiNo

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        $objStmt->bindIntValue('riyosyaKbn', (int)$arrPostParams['riyosya_kbn']);
        $objStmt->bindIntValue('kaiso1Cd', (int)$arrPostParams['kaiso1cd']);
        $objStmt->bindStrValue('seikyusyoNo', $arrPostParams['seikyusyo_no']);
        $objStmt->bindIntValue('kaiteiNo', (int)$arrPostParams['kaitei_no']);
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet['作成ｽﾃｰﾀｽ'] = $item['作成ｽﾃｰﾀｽ'];
            $arrRet['PDFﾌｧｲﾙ'] = $item['PDFﾌｧｲﾙ'];
        }
        return $arrRet;
    }

    /**
     * 該当データのPDF作成の優先順位を上げる
     * T_請求ｲﾒｰｼﾞ更新
     * @param array  $arrPostParams キー情報
     * @return int 0以外/成功 0/失敗
     */
    public function updateSeikyuImage(array $arrPostParams): int
    {

        $strSql = <<<SQL
Update [T_請求ｲﾒｰｼﾞ]
Set [優先順] =
    Case
        When [優先順] > 0 Then [優先順] * -1
         Else [優先順]
    END
    ,[更新ﾕｰｻﾞID] = :updateUser
    ,[更新日時] = getDate()
WHERE  [利用者区分] = :riyosyaKbn
AND  [階層1CD] = :kaiso1Cd
AND  [請求書番号] = :seikyusyoNo
AND  [改訂番号] = :kaiteiNo

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        $objStmt->bindIntValue('riyosyaKbn', (int)$arrPostParams['riyosya_kbn']);
        $objStmt->bindIntValue('kaiso1Cd', (int)$arrPostParams['kaiso1cd']);
        $objStmt->bindStrValue('seikyusyoNo', $arrPostParams['seikyusyo_no']);
        $objStmt->bindIntValue('kaiteiNo', (int)$arrPostParams['kaitei_no']);

        //UPDATE実行
        return $objStmt->executeSql();

    }
}
