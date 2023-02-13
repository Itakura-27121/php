<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Item\PagingItem;
use Cake\Utility\Text;
use App\Common\Enum\Food\Seikyu\HakkoStatus;
use App\Common\Enum\Food\Seikyu\UketoriStatus;
use App\Common\Enum\Food\Seikyu\OnOff;
use App\Common\Enum\Food\Seikyu\ModuleKind;
use App\Common\Enum\Food\Seikyu\ShouninAction;
use Cake\I18n\Time;

/**
 * 受取：請求書詳細のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class Asuw009Dao extends BaseSeikyuDao
{

    /**
     * 請求鑑書情報取得
     *
     * @param array リクエスト配列
     * @return array 取得データ
     */
    public function selectSeikyuKagami(array $arrPostParams): array
    {
        //請求番号が無ければNULLを返す
        if(empty($arrPostParams['hid_seikyusyo_no'])) return null;

        $strSql = <<<SQL
SELECT
  [S].[最新ﾌﾗｸﾞ]    AS [最新ﾌﾗｸﾞ]
 ,[S].[削除ﾌﾗｸﾞ]    AS [削除ﾌﾗｸﾞ]
 ,[S].[受取ｽﾃｰﾀｽ]   AS [受取ｽﾃｰﾀｽ]
 ,CASE
    WHEN [S].[削除ﾌﾗｸﾞ]  = 1 THEN '削除'
    WHEN [S].[受取ｽﾃｰﾀｽ] = 8 THEN '差戻（発行）'
    WHEN [S].[受取ｽﾃｰﾀｽ] = 9 THEN '差戻'
    WHEN [S].[受取ｽﾃｰﾀｽ] = 4 THEN '承認完了'
    WHEN [S].[受取ｽﾃｰﾀｽ] = 3 THEN '承認中'
    WHEN [S].[受取ｽﾃｰﾀｽ] = 2 THEN '既読'
    ELSE '未読'
  END                         AS [ステータスラベル]
 ,[S].[利用者区分]     AS [発行側利用者区分]
 ,[S].[階層1CD]     AS [発行側　階層１CD]
 ,[S].[発行元階層1名称]     AS [発行側　階層１名称]
 ,[S].[階層2CD]     AS [発行側　階層２CD]
 ,[S].[発行元階層2名称]     AS [発行側　階層２名称]
 ,CASE
    WHEN [S].[入力区分] = 2 THEN [S].[受取先入力階層1CD]
    ELSE [S].[受取先階層1CD]
  END                         AS [階層１CD]
 ,[S].[受取先階層1名称]       AS [階層１名称]
 ,CASE
    WHEN [S].[入力区分] = 2 THEN [S].[受取先入力階層2CD]
    ELSE [S].[受取先階層2CD]
  END                         AS [階層２CD]
 ,[S].[受取先階層2名称]       AS [階層２名称]
 ,CASE
    WHEN [S].[入力区分] = 2 THEN [S].[受取先入力階層3CD]
    ELSE [S].[受取先階層3CD]
  END                         AS [階層３CD]
 ,[S].[受取先階層3名称]       AS [階層３名称]
 ,[S].[請求書番号]            AS [請求書番号]
 ,FORMAT([S].[改訂番号], '000') AS [改訂番号]
 ,ISNULL(FORMAT([S].[公開日時], 'yyyy/MM/dd HH:mm'), '') AS [公開日時]
 ,[M].[請求書書式名]          AS [書式]
 ,[P消費税計算単位].[ﾊﾟﾗﾒｰﾀ2] AS [消費税計算単位]
 ,[S].[受取先承認ﾌﾛｰ利用有無] AS [承認ﾌﾛｰ利用有無]
 ,[P].[ﾚｺｰﾄﾞ区分]             AS [ﾚｺｰﾄﾞ区分]
 ,[S].[発行元振込先銀行ｺｰﾄﾞ]   AS [振込先-金融機関CD]
 ,[S].[発行元振込先銀行名]     AS [振込先-金融機関名]
 ,[S].[発行元振込先支店ｺｰﾄﾞ]   AS [振込先-支店CD]
 ,[S].[発行元振込先支店名]     AS [振込先-支店名]
 ,[S].[発行元振込先口座種別名] AS [振込先-口座種別]
 ,[S].[発行元振込先口座番号]   AS [振込先-口座番号]
 ,[S].[発行元振込先口座名義]   AS [振込先-口座名]
 ,[S].[入金方法区分名]         AS [入金方法]
 , ISNULL(FORMAT([S].[請求締日], '####/##/##'), '') AS [締日]
 ,[S].[入金期限ﾀｲﾄﾙ]             AS [入金期限（タイトル）]
 ,CASE
    WHEN [S].[入金期限] IS NULL OR [S].[入金期限] = 0 THEN ''
    ELSE FORMAT([S].[入金期限], '####/##/##')
  END                         AS [入金期限]
 ,[S].[請求書金額ﾀｲﾄﾙ]        AS [請求金額（タイトル）]
 ,[S].[請求金額]              AS [ご請求金額（税込）]
 ,[S].[前回請求金額ﾀｲﾄﾙ]      AS [前回請求金額（タイトル）]
 ,[S].[前回請求金額]          AS [前回ご請求金額]
 ,[S].[前回入金額ﾀｲﾄﾙ]        AS [前回入金額（タイトル）]
 ,[S].[前回入金額]            AS [前回ご入金額]
 ,[S].[調整金額ﾀｲﾄﾙ]          AS [調整金額（タイトル）]
 ,[S].[調整金額]              AS [調整金額]
 ,[S].[差引繰越金額ﾀｲﾄﾙ]      AS [差引繰越金額（タイトル）]
 ,[S].[差引繰越金額]          AS [差引繰越金額]
 ,[S].[金額追加項目1]         AS [その他金額１（タイトル）]
 ,[S].[その他金額1]           AS [その他金額１]
 ,[S].[金額追加項目2]         AS [その他金額２（タイトル）]
 ,[S].[その他金額2]           AS [その他金額２]
 ,[S].[金額追加項目3]         AS [その他金額３（タイトル）]
 ,[S].[その他金額3]           AS [その他金額３]
 ,[S].[金額追加項目4]         AS [その他金額４（タイトル）]
 ,[S].[その他金額4]           AS [その他金額４]
 ,[S].[金額追加項目5]         AS [その他金額５（タイトル）]
 ,[S].[その他金額5]           AS [その他金額５]
 ,[S].[金額追加項目6]         AS [その他金額６（タイトル）]
 ,[S].[その他金額6]           AS [その他金額６]

 ,ISNULL([P税区分１消費税区分].[ﾊﾟﾗﾒｰﾀ5], '')           AS [税区分１-消費税区分]
 ,[S].[軽減税率税抜請求金額]                            AS [税区分１-今回請求金額（税抜）]
 ,[S].[軽減税率消費税額]                                AS [税区分１-消費税額]
 ,([S].[軽減税率税抜請求金額] + [S].[軽減税率消費税額]) AS [税区分１-今回請求金額（税込）]

 ,ISNULL([P税区分２消費税区分].[ﾊﾟﾗﾒｰﾀ5], '')           AS [税区分２-消費税区分]
 ,[S].[標準税率税抜請求金額]                            AS [税区分２-今回請求金額（税抜）]
 ,[S].[標準税率消費税額]                                AS [税区分２-消費税額]
 ,([S].[標準税率税抜請求金額] + [S].[標準税率消費税額]) AS [税区分２-今回請求金額（税込）]

 ,ISNULL([P税区分３消費税区分].[ﾊﾟﾗﾒｰﾀ5], '')           AS [税区分３-消費税区分]
 ,[S].[課税対象外1税抜請求金額]                         AS [税区分３-今回請求金額（税抜）]
 ,CASE
    WHEN [S].[課税対象外1税抜請求金額] <> 0 THEN '-'
    ELSE ''
  END                                                   AS [税区分３-消費税額]
 ,[S].[課税対象外1税抜請求金額]                         AS [税区分３-今回請求金額（税込）]

 ,ISNULL([P税区分４消費税区分].[ﾊﾟﾗﾒｰﾀ5], '')           AS [税区分４-消費税区分]
 ,[S].[課税対象外2税抜請求金額]                         AS [税区分４-今回請求金額（税抜）]
 ,CASE
    WHEN [S].[課税対象外2税抜請求金額] <> 0 THEN '-'
    ELSE ''
  END                                                   AS [税区分４-消費税額]
 ,[S].[課税対象外2税抜請求金額]                         AS [税区分４-今回請求金額（税込）]

 ,ISNULL([P税区分５消費税区分].[ﾊﾟﾗﾒｰﾀ5], '')           AS [税区分５-消費税区分]
 ,[S].[課税対象外3税抜請求金額]                         AS [税区分５-今回請求金額（税抜）]
 ,CASE
    WHEN [S].[課税対象外3税抜請求金額] <> 0 THEN '-'
    ELSE ''
  END                                                   AS [税区分５-消費税額]
 ,[S].[課税対象外3税抜請求金額]                         AS [税区分５-今回請求金額（税込）]

 ,[S].[請求書備考]                                      AS [備考]
 ,[S].[請求書文言]                                      AS [請求書文言]
 ,[F1].[ﾌｧｲﾙ名称]                                       AS [添付資料（発行側）－添付資料１名称]
 ,[F2].[ﾌｧｲﾙ名称]                                       AS [添付資料（発行側）－添付資料２名称]
 ,[F3].[ﾌｧｲﾙ名称]                                       AS [添付資料（発行側）－添付資料３名称]
 ,[F4].[ﾌｧｲﾙ名称]                                       AS [添付資料（発行側）－添付資料４名称]
 ,[F5].[ﾌｧｲﾙ名称]                                       AS [添付資料（発行側）－添付資料５名称]
 ,[F6].[ﾌｧｲﾙ名称]                                       AS [添付資料１名称]
 ,[F7].[ﾌｧｲﾙ名称]                                       AS [添付資料２名称]
 ,[F8].[ﾌｧｲﾙ名称]                                       AS [添付資料３名称]
 ,[F9].[ﾌｧｲﾙ名称]                                       AS [添付資料４名称]
 ,[F10].[ﾌｧｲﾙ名称]                                      AS [添付資料５名称]
 ,[S].[添付ﾌｧｲﾙUUID1]
 ,[S].[添付ﾌｧｲﾙUUID2]
 ,[S].[添付ﾌｧｲﾙUUID3]
 ,[S].[添付ﾌｧｲﾙUUID4]
 ,[S].[添付ﾌｧｲﾙUUID5]
 ,[S].[受取先添付ﾌｧｲﾙUUID1]
 ,[S].[受取先添付ﾌｧｲﾙUUID2]
 ,[S].[受取先添付ﾌｧｲﾙUUID3]
 ,[S].[受取先添付ﾌｧｲﾙUUID4]
 ,[S].[受取先添付ﾌｧｲﾙUUID5]
 ,CASE
    WHEN [S].[受取ｽﾃｰﾀｽ] IN (0, 1, 2) AND [S].[最新ﾌﾗｸﾞ] = 1 THEN '押下可'
    ELSE '押下不可'
  END                                                   AS [資料添付]

FROM [T_公開請求] AS [S]

  LEFT JOIN [T_請求印刷鑑摘要] AS [P]
    ON [S].[利用者区分] = [P].[利用者区分]
      AND [S].[階層1CD] = [P].[階層1CD]
      AND [S].[請求書番号] = [P].[請求書番号]
      AND [S].改訂番号 = [P].[改訂番号]

  LEFT JOIN [T_請求添付] AS [F1] ON [S].[添付ﾌｧｲﾙUUID1] = [F1].[UUID]
  LEFT JOIN [T_請求添付] AS [F2] ON [S].[添付ﾌｧｲﾙUUID2] = [F2].[UUID]
  LEFT JOIN [T_請求添付] AS [F3] ON [S].[添付ﾌｧｲﾙUUID3] = [F3].[UUID]
  LEFT JOIN [T_請求添付] AS [F4] ON [S].[添付ﾌｧｲﾙUUID4] = [F4].[UUID]
  LEFT JOIN [T_請求添付] AS [F5] ON [S].[添付ﾌｧｲﾙUUID5] = [F5].[UUID]

  LEFT JOIN [T_請求添付] AS [F6]  ON [S].[受取先添付ﾌｧｲﾙUUID1] = [F6].[UUID]
  LEFT JOIN [T_請求添付] AS [F7]  ON [S].[受取先添付ﾌｧｲﾙUUID2] = [F7].[UUID]
  LEFT JOIN [T_請求添付] AS [F8]  ON [S].[受取先添付ﾌｧｲﾙUUID3] = [F8].[UUID]
  LEFT JOIN [T_請求添付] AS [F9]  ON [S].[受取先添付ﾌｧｲﾙUUID4] = [F9].[UUID]
  LEFT JOIN [T_請求添付] AS [F10] ON [S].[受取先添付ﾌｧｲﾙUUID5] = [F10].[UUID]

  LEFT JOIN [M_請求書発行基本設定] AS [M]
    ON [S].[利用者区分] = [M].[利用者区分]
      AND [S].[階層1CD] = [M].[階層1CD]
      AND [S].[請求書書式] = [M].[請求書書式]

  LEFT JOIN [M_ﾊﾟﾗﾒｰﾀ] AS [P消費税計算単位]
    ON [P消費税計算単位].[抽出KEY] = 'seikyu_tax_unit'
      AND [P消費税計算単位].[抽出CD] = [S].[消費税計算単位]

  LEFT JOIN [M_ﾊﾟﾗﾒｰﾀ] AS [P税区分１消費税区分]
    ON [P税区分１消費税区分].[抽出KEY] = 'zei_kb'
      AND [P税区分１消費税区分].[ﾊﾟﾗﾒｰﾀ1] = '1'

  LEFT JOIN [M_ﾊﾟﾗﾒｰﾀ] AS [P税区分２消費税区分]
    ON [P税区分２消費税区分].[抽出KEY] = 'zei_kb'
      AND [P税区分２消費税区分].[ﾊﾟﾗﾒｰﾀ1] = '2'

  LEFT JOIN [M_ﾊﾟﾗﾒｰﾀ] AS [P税区分３消費税区分]
    ON [P税区分３消費税区分].[抽出KEY] = 'zei_kb'
      AND [P税区分３消費税区分].[ﾊﾟﾗﾒｰﾀ1] = CONVERT(nvarchar, [S].[課税対象外1消費税区分])

  LEFT JOIN [M_ﾊﾟﾗﾒｰﾀ] AS [P税区分４消費税区分]
    ON [P税区分４消費税区分].[抽出KEY] = 'zei_kb'
      AND [P税区分４消費税区分].[ﾊﾟﾗﾒｰﾀ1] = CONVERT(nvarchar, [S].[課税対象外2消費税区分])

  LEFT JOIN [M_ﾊﾟﾗﾒｰﾀ] AS [P税区分５消費税区分]
    ON [P税区分５消費税区分].[抽出KEY] = 'zei_kb'
      AND [P税区分５消費税区分].[ﾊﾟﾗﾒｰﾀ1] = CONVERT(nvarchar, [S].[課税対象外3消費税区分])

WHERE [S].[請求書番号] = :seikyuNo
  AND [S].[改訂番号]   = :kaiteiNo
  AND [S].[利用者区分] = :riyoshakbn
  AND [S].[階層1CD]    = :kaiso1cd

ORDER BY [P].[行番号] ASC

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo',   (int)$arrPostParams['hid_kaitei_no']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', (int)$arrPostParams['hid_riyosya_kbn']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   (int)$arrPostParams['hid_kaiso1_cd']);

        //データ取得
        return $objStmt->selectArrayData();

    }

    /**
     * 請求鑑書情報取得　おもて
     *
     * @param array  $arrPostParams リクエスト配列
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     */
    public function selectSeikyuKagamiList(array $arrPostParams, PagingItem $objPagingData): PagingItem
    {
        //請求番号が無ければNULLを返す
        if(empty($arrPostParams['hid_seikyusyo_no'])) return null;

        $strSql = <<<SQL
SELECT
 [P].[ﾚｺｰﾄﾞ区分]                                 AS [ﾚｺｰﾄﾞ区分]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1, 2) THEN CONVERT(nvarchar, [P].[摘要CD])
    ELSE ''
  END                         AS [摘要-集計１階層CD]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1, 2) THEN [P].[摘要名]
    ELSE ''
  END                         AS [摘要-集計１階層名称]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 3 THEN CONVERT(nvarchar, [P].[摘要CD] )
    ELSE ''
  END                        AS [摘要-集計２階層CD]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 3 THEN [P].[摘要名]
    ELSE ''
  END                         AS [摘要-集計２階層名称]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 4 THEN CONVERT(nvarchar, FORMAT([P].[伝票日付], '####/##/##') )
    ELSE ''
  END                         AS [伝票日付]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 4 THEN [P].[伝票番号]
    ELSE ''
  END                         AS [伝票番号]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 9 THEN [P].[集計ﾀｲﾄﾙ]
    ELSE ''
  END                         AS [合計-タイトル]
  ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1,2,3,4,9) THEN CONVERT(nvarchar, [P].[軽減税率対象金額] )
    ELSE ''
  END                         AS [軽減税率対象金額]
  ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1,2,3,4,9) THEN CONVERT(nvarchar, [P].[標準税率対象金額] )
    ELSE ''
  END                         AS [標準税率対象金額]
  ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1,2,3,4,9) THEN CONVERT(nvarchar, [P].[課税対象外金額] )
    ELSE ''
  END                         AS [課税対象外金額]
  ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1,2,3,4,9) THEN CONVERT(nvarchar, [P].[合計金額] )
    ELSE ''
  END                         AS [金額（税抜）]
FROM [T_公開請求] AS [S]
INNER JOIN [T_請求印刷鑑摘要] AS [P]
    ON [S].[利用者区分] = [P].[利用者区分]
      AND [S].[階層1CD] = [P].[階層1CD]
      AND [S].[請求書番号] = [P].[請求書番号]
      AND [S].改訂番号 = [P].[改訂番号]
WHERE [S].[請求書番号] = :seikyuNo
  AND [S].[改訂番号]   = :kaiteiNo
  AND [S].[利用者区分] = :riyoshakbn
  AND [S].[階層1CD]    = :kaiso1cd

ORDER BY [P].[行番号] ASC

SQL;


        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo',   (int)$arrPostParams['hid_kaitei_no']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', (int)$arrPostParams['hid_riyosya_kbn']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   (int)$arrPostParams['hid_kaiso1_cd']);

        //データ取得
        return $objStmt->selectPageDataForVariable($objPagingData);

    }


    /**
     * T_請求添付ファイル用UUID情報取得
     *
     * @param array $arrSeikyu T_請求キー情報連想配列
     * @return array UUIDリスト
     */
    public function setUUIDList(array $arrSeikyu): array
    {
        //パラメータチェック
        if(empty($arrSeikyu)) return array();

        //SQL構築
        $strSql = <<<SQL
SELECT
       ISNULL([受取先添付ﾌｧｲﾙUUID1],'') AS UUID1
      ,ISNULL([受取先添付ﾌｧｲﾙUUID2],'') AS UUID2
      ,ISNULL([受取先添付ﾌｧｲﾙUUID3],'') AS UUID3
      ,ISNULL([受取先添付ﾌｧｲﾙUUID4],'') AS UUID4
      ,ISNULL([受取先添付ﾌｧｲﾙUUID5],'') AS UUID5
FROM [dbo].[T_公開請求] WITH (NOLOCK)
WHERE [受取先利用者区分] = :riyosyaKbn
  AND [受取先階層1CD]    = :kaiso1Cd
  AND [請求書番号] = :seikyusyoNo
  AND [改訂番号]   = :kaiteiNo
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //企業CD制限
        $objStmt->bindIntValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //仕入先CD
        $objStmt->bindIntValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        //買掛締年月
        $objStmt->bindStrValue('seikyusyoNo', $arrSeikyu['hid_seikyusyo_no']);
        //買掛締年月
        $objStmt->bindIntValue('kaiteiNo', (int)$arrSeikyu['hid_kaitei_no']);

        //データ取得
        $data = $objStmt->selectArrayData();
        $ret = [];
        foreach($data as $item) {
            array_push($ret,$item['UUID1'],$item['UUID2'],$item['UUID3'],$item['UUID4'],$item['UUID5']);
        }
        return $ret;
    }

    /**
     * T_請求　添付ファイル更新
     *
     * @param array $arrUUIDList UUID、または空の要素が５つ入った配列
     * @param array $arrPostParams POST配列
     * @return int 0以外/成功 0/失敗
     */
    public function updateTenpuFile(array $arrUUIDList = [], array $arrPostParams = []): int
    {
        //ﾊﾟﾗﾒｰﾀが正しくなければエラー
        if(count($arrUUIDList) != 5 || empty($arrPostParams['hid_seikyusyo_no']) || empty($arrPostParams['hid_kaitei_no']) || empty($arrPostParams['hid_riyosya_kbn']) || empty($arrPostParams['hid_kaiso1_cd'])) return 0;

        //SQL構築
        $strSql = <<<SQL
UPDATE [dbo].[T_公開請求]
   SET [受取先添付ﾌｧｲﾙUUID1] = :uuid1
      ,[受取先添付ﾌｧｲﾙUUID2] = :uuid2
      ,[受取先添付ﾌｧｲﾙUUID3] = :uuid3
      ,[受取先添付ﾌｧｲﾙUUID4] = :uuid4
      ,[受取先添付ﾌｧｲﾙUUID5] = :uuid5
      ,[更新ﾕｰｻﾞID]    = :updateUser
      ,[更新日時]      = getDate()
WHERE [請求書番号] = :seikyuNo
  AND [改訂番号]   = :kaiteiNo
  AND [利用者区分] = :riyoshakbn
  AND [階層1CD]    = :kaiso1cd
  AND [受取ｽﾃｰﾀｽ] IN (0, 1, 2)
  AND [最新ﾌﾗｸﾞ]  = :latest_flg

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //添付ﾌｧｲﾙUUID
        $objStmt->bindStrValue('uuid1', $arrUUIDList[0]);
        $objStmt->bindStrValue('uuid2', $arrUUIDList[1]);
        $objStmt->bindStrValue('uuid3', $arrUUIDList[2]);
        $objStmt->bindStrValue('uuid4', $arrUUIDList[3]);
        $objStmt->bindStrValue('uuid5', $arrUUIDList[4]);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo',   (int)$arrPostParams['hid_kaitei_no']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', (int)$arrPostParams['hid_riyosya_kbn']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   (int)$arrPostParams['hid_kaiso1_cd']);
        $objStmt->bindIntValue('latest_flg', OnOff::ON);

        return $objStmt->executeSql();
    }

    /**
     * T_請求添付ファイル登録
     *
     * @param string $strFileName ファイル名
     * @param string $objFileData ファイルオブジェクト
     * @return string UUID エラー時、空を返す
     */
    public function insertTenpuFile(string $strFileName = "", string $objFileData = ""): string
    {
        //ﾊﾟﾗﾒｰﾀが正しくなければエラー
        if(empty($strFileName) || empty($objFileData)) return "";

        $strUUID = Text::uuid();

        $objStmt = null;

        //SQL構築
        $strSql = <<<SQL

INSERT INTO [dbo].[T_請求添付] (
  [UUID]
 ,[ﾌｧｲﾙ名称]
 ,[添付ﾌｧｲﾙ]
 ,[利用者区分]
 ,[階層1CD]
 ,[登録ﾕｰｻﾞID]
 ,[登録日時]
 ,[更新ﾕｰｻﾞID]
 ,[更新日時]
) VALUES (
  :uuid
 ,:fileNm
 ,{$objFileData}
 ,:riyosyaKbn
 ,:kaiso1Cd
 ,:insertUser
 ,getDate()
 ,:updateUser
 ,getDate()
)
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //UUID
        $objStmt->bindStrValue('uuid', $strUUID);
        //ﾌｧｲﾙ名称
        $objStmt->bindStrValue('fileNm', $strFileName);
        //利用者区分
        $objStmt->bindIntValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //階層1CD
        $objStmt->bindIntValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        //登録ﾕｰｻﾞID
        $objStmt->bindStrValue('insertUser', $this->getAspitSession()->logonUserId());
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

        //INSERT実行
        if($objStmt->executeSql()) return $strUUID;
        return '';
    }


    /**
     * 請求鑑書情報取得　店舗部門
     *
     * @param array  $arrPostParams リクエスト配列
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     */
    public function selectSeikyuTenpoList(array $arrPostParams, PagingItem $objPagingData): PagingItem
    {
        //請求番号が無ければNULLを返す
        if(empty($arrPostParams['hid_seikyusyo_no'])) return null;

        $strSql = <<<SQL
SELECT
 [P].[ﾚｺｰﾄﾞ区分] AS [ﾚｺｰﾄﾞ区分]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1, 2) THEN CONVERT(nvarchar, [P].[摘要CD])
    ELSE ''
  END                         AS [摘要-集計１階層CD]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1, 2) THEN [P].[摘要名]
    ELSE ''
  END                         AS [摘要-集計１階層名称]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 3 THEN CONVERT(nvarchar, [P].[摘要CD] )
    ELSE ''
  END                         AS [摘要-集計２階層CD]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 3 THEN [P].[摘要名]
    ELSE ''
  END                         AS [摘要-集計２階層名称]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 9 THEN [P].[集計ﾀｲﾄﾙ]
    ELSE ''
  END                         AS [合計-タイトル]
  ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1,2,3,9) THEN CONVERT(nvarchar, [P].[課税区分名] )
    ELSE ''
  END                         AS [税率]
  ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1,2,3,9) THEN CONVERT(nvarchar, [P].[税抜合計金額] )
    ELSE ''
  END                         AS [金額（税抜）]
  ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1,2,3,9) THEN CONVERT(nvarchar, [P].[消費税額] )
    ELSE ''
  END                         AS [消費税額]
  ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1,2,3,9) THEN CONVERT(nvarchar, [P].[税込合計金額] )
    ELSE ''
  END                         AS [金額（税込）]
FROM [T_公開請求] AS [S]
  INNER JOIN [T_請求印刷店舗部門] AS [P]
    ON [S].[利用者区分] = [P].[利用者区分]
      AND [S].[階層1CD] = [P].[階層1CD]
      AND [S].[請求書番号] = [P].[請求書番号]
      AND [S].改訂番号 = [P].[改訂番号]
WHERE [S].[請求書番号] = :seikyuNo
  AND [S].[改訂番号]   = :kaiteiNo
  AND [S].[利用者区分] = :riyoshakbn
  AND [S].[階層1CD]    = :kaiso1cd

ORDER BY [P].[行番号] ASC

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo',   (int)$arrPostParams['hid_kaitei_no']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', (int)$arrPostParams['hid_riyosya_kbn']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   (int)$arrPostParams['hid_kaiso1_cd']);

        //データ取得
        return $objStmt->selectPageDataForVariable($objPagingData);
    }

    /**
     * 請求鑑書情報取得　商品
     *
     * @param array  $arrPostParams リクエスト配列
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     */
    public function selectSeikyuShohinList(array $arrPostParams, PagingItem $objPagingData): PagingItem
    {
        //請求番号が無ければNULLを返す
        if(empty($arrPostParams['hid_seikyusyo_no'])) return null;

        $strSql = <<<SQL
SELECT
 [P].[ﾚｺｰﾄﾞ区分] AS [ﾚｺｰﾄﾞ区分]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1, 2, 3) THEN CONVERT(nvarchar, [P].[摘要CD])
    ELSE ''
  END                         AS [伝票-階層CD]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN (1, 2, 3) THEN [P].[摘要名]
    ELSE ''
  END                         AS [伝票-階層名称]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 4 THEN
      CASE
        WHEN [S].[入力区分] = 3 AND [S].[発行ｽﾃｰﾀｽ] IN (0, 9) THEN '修正'
        ELSE ''
      END
    ELSE ''
  END                        AS [伝票修正ボタン]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 4 THEN CONVERT(nvarchar, FORMAT([P].[伝票日付], '####/##/##') )
    ELSE ''
  END                        AS [伝票-伝票日付]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 4 THEN [P].[伝票番号]
    ELSE ''
  END                        AS [伝票-伝票番号]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 4 THEN [P].[集計ﾀｲﾄﾙ]
    ELSE ''
  END                        AS [伝票-タイトル]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 4 THEN CONVERT(nvarchar, [P].[金額])
    ELSE ''
  END                        AS [伝票-伝票合計金額]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 5 THEN [P].[備考]
    ELSE ''
  END                        AS [伝票-備考]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 6 THEN CONVERT(nvarchar,  [P].[商品ｺｰﾄﾞ] )
    ELSE ''
  END                         AS [明細-商品コード]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 6 THEN [P].[商品名]
    ELSE ''
  END                         AS [明細-商品名]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 6 THEN [P].[課税区分名]
    ELSE ''
  END                         AS [明細-税率]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 6 THEN CONVERT(nvarchar,  [P].[数量] )
    ELSE ''
  END                         AS [明細-数量]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 6 THEN [P].[単位名称]
    ELSE ''
  END                         AS [明細-単位]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 6 THEN  CONVERT(nvarchar, [P].[入数] )
    ELSE ''
  END                         AS [明細-入数]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 6 THEN CONVERT(nvarchar, [P].[単価] )
    ELSE ''
  END                         AS [明細-単価]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 6 THEN  CONVERT(nvarchar, [P].[金額] )
    ELSE ''
  END                         AS [明細-金額（税抜）]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 7 THEN [P].[備考]
    ELSE ''
  END                         AS [明細-備考]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 9 THEN [P].[集計ﾀｲﾄﾙ]
    ELSE ''
  END                         AS [合計-タイトル]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 9 THEN CONVERT(nvarchar, [P].[集計課税区分名] )
    ELSE ''
  END                         AS [合計-税率]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 9 THEN CONVERT(nvarchar, [P].[金額] )
    ELSE ''
  END                         AS [合計-金額（税抜）]
,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = 9 THEN CONVERT(nvarchar, [P].[消費税額] )
    ELSE ''
  END                         AS [合計-消費税額]
FROM [T_公開請求] AS [S]
  INNER JOIN [T_請求印刷伝票明細] AS [P]
    ON [S].[利用者区分] = [P].[利用者区分]
      AND [S].[階層1CD] = [P].[階層1CD]
      AND [S].[請求書番号] = [P].[請求書番号]
      AND [S].改訂番号 = [P].[改訂番号]
WHERE [S].[請求書番号] = :seikyuNo
  AND [S].[改訂番号]   = :kaiteiNo
  AND [S].[利用者区分] = :riyoshakbn
  AND [S].[階層1CD]    = :kaiso1cd

ORDER BY [P].[行番号] ASC

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo',   (int)$arrPostParams['hid_kaitei_no']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', (int)$arrPostParams['hid_riyosya_kbn']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   (int)$arrPostParams['hid_kaiso1_cd']);

        //データ取得
        return $objStmt->selectPageDataForVariable($objPagingData);
    }

    /**
     * 請求鑑書情報取得　改訂履歴
     *
     * @param array  $arrPostParams リクエスト配列
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     */
    public function selectSeikyuRirekiList(array $arrPostParams, PagingItem $objPagingData): PagingItem
    {
        //請求番号が無ければNULLを返す
        if(empty($arrPostParams['hid_seikyusyo_no'])) return $objPagingData;

        $strSql = <<<SQL
SELECT
  FORMAT([H].[改訂番号], '000') AS [改訂番号]
 ,CASE
    WHEN [H].[削除ﾌﾗｸﾞ] = 1 THEN '削除'
    WHEN [H].[改訂番号] = 1 THEN '新規作成'
    ELSE '修正'
  END                           AS [更新区分]
,CASE
  WHEN [H].[公開日時] IS NULL THEN ''
  ELSE FORMAT([H].[公開日時], 'yyyy/MM/dd HH:mm')
END                             AS [公開日時]
,[H].[公開ｺﾒﾝﾄ]                 AS [公開時コメント]
,CASE
    WHEN [H].[削除ﾌﾗｸﾞ] = 1 THEN '非表示'
    WHEN [H].[改訂番号] = [S].[改訂番号] THEN '表示中'
    ELSE '詳細表示'
  END                           AS [詳細表示ボタン]

FROM [T_公開請求] AS [S]
  LEFT JOIN [T_公開請求] As [H]
    ON [S].[利用者区分] = [H].[利用者区分]
      AND [S].[階層1CD] = [H].[階層1CD]
      AND [S].[請求書番号] = [H].[請求書番号]
WHERE [S].[請求書番号] = :seikyuNo
  AND [S].[改訂番号]   = :kaiteiNo
  AND [S].[利用者区分] = :riyoshakbn
  AND [S].[階層1CD]    = :kaiso1cd

ORDER BY [H].[改訂番号] ASC

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo',   (int)$arrPostParams['hid_kaitei_no']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', (int)$arrPostParams['hid_riyosya_kbn']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   (int)$arrPostParams['hid_kaiso1_cd']);

        //データ取得
        return $objStmt->selectPageDataForVariable($objPagingData);
    }

    /**
     * 現在の承認ユーザの次の承認ユーザを返す
     *
     * @param array $arrPostParams リクエスト配列
     * @return array  [0 => 次のNo, 1 => 承認階層1CD（企業CD）, 2 => 承認階層2CD（利用者区分）, 3 => 承認ﾕｰｻﾞID]
     */
    public function nextShouninUser(array $arrPostParams): array
    {
        $strSql = <<<SQL
SELECT *
FROM [T_承認ﾌﾛｰ]
WHERE [利用者区分] = :userType
  AND [階層1CD]    = :comCode
  AND [請求書番号] = :seikyuNo
  AND [種別]       = :syubetsu
  AND [最新ﾌﾗｸﾞ]   = :latest_flg
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('userType', $arrPostParams['user_type']);
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('comCode', $arrPostParams['com_code']);
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['seikyusyo_no']);
        $objStmt->bindIntValue('syubetsu', ModuleKind::UKETORI);
        $objStmt->bindIntValue('latest_flg', OnOff::ON);

        //データ取得
        $arrShoninRoot = $objStmt->selectArrayData();

        //次の承認ユーザを探す
        $bolHit = false;
        for($i = 1; $i <= 5; $i++)
        {
            $strUserID = "ﾕｰｻﾞID_" . $i;
            $strKaisou1CD = "階層1CD_" . $i;
            $strKaisou2CD = "階層2CD_" . $i;
            if ($bolHit) {
                return [$i, (int)$arrShoninRoot[0][$strKaisou1CD], (int)$arrShoninRoot[0][$strKaisou2CD], (string)$arrShoninRoot[0][$strUserID]];
            }

            if (
                   $arrShoninRoot[0]['承認ﾕｰｻﾞID'] === $arrShoninRoot[0][$strUserID]
                && $arrShoninRoot[0]['承認階層1CD'] === $arrShoninRoot[0][$strKaisou1CD]
                && $arrShoninRoot[0]['承認階層2CD'] === $arrShoninRoot[0][$strKaisou2CD]
            ) {
                $bolHit = true;
            }
        }

        if($bolHit) {
            return [6, 0, 0, null];
        } else {
            return [0, 0, 0, 0];
        }
    }

    /**
     * 承認ルート一覧取得
     *
     * @param array $arrPostParams POSTデータ
     * @return array 取得データ
     */
    public function selectShoninRoot(array $arrPostParams): array
    {
        //請求番号が無ければNULLを返す
        if(empty($arrPostParams['hid_seikyusyo_no'])) return [];

        $strSql = <<<SQL
SELECT
  CONCAT(
         [A].[請求書番号]
  , ',', [A].[種別]
  , ',', [A].[ﾘﾋﾞｼﾞｮﾝ]
  , ',', [A].[階層1CD]
  , ',', [A].[利用者区分]
  ) AS [ID]
 ,[A].[ﾘﾋﾞｼﾞｮﾝ]              AS [ﾘﾋﾞｼﾞｮﾝ]
 ,[A].[ﾕｰｻﾞID_1]             AS [承認担当者ID_1]
 ,[U1].[ﾕｰｻﾞ名]              AS [承認担当者名_1]
 ,CASE
    WHEN [A].[ｱｸｼｮﾝ_1] = 1 THEN '承認'
    WHEN [A].[ｱｸｼｮﾝ_1] = 2 THEN '差戻'
    ELSE ''
  END                        AS [状態_1]
 ,ISNULL([A].[承認ﾒｯｾｰｼﾞ_1], '') AS [コメント_1]
 ,ISNULL([A].[ﾕｰｻﾞID_2], '') AS [承認担当者ID_2]
 ,ISNULL([U2].[ﾕｰｻﾞ名], '')  AS [承認担当者名_2]
 ,CASE
    WHEN [A].[ｱｸｼｮﾝ_2] = 1 THEN '承認'
    WHEN [A].[ｱｸｼｮﾝ_2] = 2 THEN '差戻'
    ELSE ''
  END                        AS [状態_2]
 ,ISNULL([A].[承認ﾒｯｾｰｼﾞ_2], '') AS [コメント_2]
 ,ISNULL([A].[ﾕｰｻﾞID_3], '') AS [承認担当者ID_3]
 ,ISNULL([U3].[ﾕｰｻﾞ名], '')  AS [承認担当者名_3]
 ,CASE
    WHEN [A].[ｱｸｼｮﾝ_3] = 1 THEN '承認'
    WHEN [A].[ｱｸｼｮﾝ_3] = 2 THEN '差戻'
    ELSE ''
  END                        AS [状態_3]
 ,ISNULL([A].[承認ﾒｯｾｰｼﾞ_3], '') AS [コメント_3]
 ,ISNULL([A].[ﾕｰｻﾞID_4], '') AS [承認担当者ID_4]
 ,ISNULL([U4].[ﾕｰｻﾞ名], '')  AS [承認担当者名_4]
 ,CASE
    WHEN [A].[ｱｸｼｮﾝ_4] = 1 THEN '承認'
    WHEN [A].[ｱｸｼｮﾝ_4] = 2 THEN '差戻'
    ELSE ''
  END                        AS [状態_4]
 ,ISNULL([A].[承認ﾒｯｾｰｼﾞ_4], '') AS [コメント_4]
 ,ISNULL([A].[ﾕｰｻﾞID_5], '') AS [承認担当者ID_5]
 ,ISNULL([U5].[ﾕｰｻﾞ名], '')  AS [承認担当者名_5]
 ,CASE
    WHEN [A].[ｱｸｼｮﾝ_5] = 1 THEN '承認'
    WHEN [A].[ｱｸｼｮﾝ_5] = 2 THEN '差戻'
    ELSE ''
  END                        AS [状態_5]
 ,ISNULL([A].[承認ﾒｯｾｰｼﾞ_5], '') AS [コメント_5]
FROM [T_承認ﾌﾛｰ] AS [A]
  LEFT JOIN [M_ユーザ] AS [U1]
    ON [A].[ﾕｰｻﾞID_1] = [U1].[ﾕｰｻﾞID]
      AND [A].[階層1CD_1] = [U1].[企業CD]
      AND [A].[階層2CD_1] = [U1].[店舗CD]
  LEFT JOIN [M_ユーザ] AS [U2]
    ON [A].[ﾕｰｻﾞID_2] = [U2].[ﾕｰｻﾞID]
      AND [A].[階層1CD_2] = [U2].[企業CD]
      AND [A].[階層2CD_2] = [U2].[店舗CD]
  LEFT JOIN [M_ユーザ] AS U3
    ON [A].[ﾕｰｻﾞID_3] = [U3].[ﾕｰｻﾞID]
      AND [A].[階層1CD_3] = [U3].[企業CD]
      AND [A].[階層2CD_3] = [U3].[店舗CD]
  LEFT JOIN [M_ユーザ] AS [U4]
    ON [A].[ﾕｰｻﾞID_4] = [U4].[ﾕｰｻﾞID]
      AND [A].[階層1CD_4] = [U4].[企業CD]
      AND [A].[階層2CD_4] = [U4].[店舗CD]
  LEFT JOIN [M_ユーザ] AS [U5]
    ON [A].[ﾕｰｻﾞID_5] = [U5].[ﾕｰｻﾞID]
      AND [A].[階層1CD_5] = [U5].[企業CD]
      AND [A].[階層2CD_5] = [U5].[店舗CD]
WHERE [A].[利用者区分] = :riyoshakbn
  AND [A].[階層1CD]    = :kaiso1cd
  AND [A].[請求書番号] = :seikyuNo
  AND [A].[種別] = :syubetsu
ORDER BY [A].[ﾘﾋﾞｼﾞｮﾝ] ASC

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrPostParams['hid_seikyusyo_no']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', (int)$arrPostParams['hid_riyosya_kbn']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   (int)$arrPostParams['hid_kaiso1_cd']);
        $objStmt->bindIntValue('syubetsu', ModuleKind::UKETORI);

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * 承認ルート担当者変更リスト取得
     *
     * @param string $strSeikyuNo 請求書番号
     * @return array [ﾕｰｻﾞID],[企業CD].[店舗CD]をキーにした[ﾕｰｻﾞ名]配列
     */
    public function selectTantoshaList(string $strSeikyuNo = ""): array
    {
        //請求番号が無ければNULLを返す
        if(empty($strSeikyuNo)) return null;

        $strSql = <<<SQL
SELECT *
FROM [M_ユーザ]
WHERE [利用者区分] = :logonUserType
  AND [企業CD]     = :logonComCode
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());

        //データ取得
        $arrData = $objStmt->selectArrayData();

        //配列作成
        $arrTantoshaList = [];
        foreach($arrData as $arrValue)
        {
            $strKey = $arrValue['ﾕｰｻﾞID'] . "," . $arrValue['企業CD'] . "," . $arrValue['店舗CD'];
            $arrTantoshaList[$strKey] = $arrValue['企業名称'] . " " . $arrValue['店舗名称'] . " " . $arrValue['ﾕｰｻﾞ名'];
        }

        return $arrTantoshaList;
    }

    /**
     * ログオンユーザ承認ユーザチェック
     *
     * @param array $arrPostParams リクエスト配列
     * @return bool true/承認ﾕｰｻﾞ
     */
    public function chkShouninUser(array $arrPostParams): bool
    {
        $strSql = <<<SQL
SELECT *
FROM [T_承認ﾌﾛｰ]
WHERE [利用者区分] = :userType
  AND [階層1CD]    = :comCode
  AND [請求書番号] = :seikyuNo
  AND [種別]       = :syubetsu
  AND [最新ﾌﾗｸﾞ]   = :latest_flg
  AND [承認階層1CD] = :logonComCode
  AND [承認ﾕｰｻﾞID] = :logonUserId

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザでユーザID
        $objStmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('userType', $arrPostParams['user_type']);
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('comCode', $arrPostParams['com_code']);
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);
        $objStmt->bindIntValue('syubetsu', ModuleKind::UKETORI);
        $objStmt->bindIntValue('latest_flg', OnOff::ON);

        //データ取得
        $arrShoninRoot = $objStmt->selectArrayData();

        //データがあればtrue
        if(count($arrShoninRoot)) return true;
        //なければfalse
        return false;
    }

    /**
     * 承認担当者登録・更新
     *
     * @param array $arrPostParams リクエスト配列
     * @return bool true/失敗、false/成功
     */
    public function shouninTantouEntry(array $arrPostParams): bool
    {
        if(
          //必要なﾊﾟﾗﾒｰﾀがなければエラー
          empty($arrPostParams['hid_tantosha_henko_no'])
          || empty($arrPostParams['hid_tantosha_henko_id'])
          //承認ﾌﾛｰIDが、空でなく、カンマ区切りで5項目でなければエラー
          || (!empty($arrPostParams['hid_shoninflow_id']) && count(explode(",", $arrPostParams['hid_shoninflow_id'])) != 5)
          //担当者変更IDが、カンマ区切りで3項目でなければエラー
          || count(explode(",", $arrPostParams['hid_tantosha_henko_id'])) != 3
        ) return true;

        //担当者変更IDを分割
        list($strUserCd, $strComCd, $strTenpoCd) = explode(",", $arrPostParams['hid_tantosha_henko_id']);

        if(empty($arrPostParams['hid_shoninflow_id']))
        {
          //承認ﾌﾛｰIDが空なら新規登録
          //SQL構築
          $strSql = <<<SQL
INSERT INTO [T_承認ﾌﾛｰ] (
  [請求書番号]
 ,[種別]
 ,[ﾘﾋﾞｼﾞｮﾝ]
 ,[階層1CD]
 ,[利用者区分]
 ,[最新ﾌﾗｸﾞ]
 ,[ﾕｰｻﾞID_{$arrPostParams['hid_tantosha_henko_no']}]
 ,[階層1CD_{$arrPostParams['hid_tantosha_henko_no']}]
 ,[階層2CD_{$arrPostParams['hid_tantosha_henko_no']}]
 ,[承認ﾒｯｾｰｼﾞ_{$arrPostParams['hid_tantosha_henko_no']}]
 ,[ｱｸｼｮﾝ_{$arrPostParams['hid_tantosha_henko_no']}]
 ,[承認階層1CD]
 ,[承認階層2CD]
 ,[承認ﾕｰｻﾞID]
 ,[登録ﾕｰｻﾞID]
 ,[登録日時]
 ,[更新ﾕｰｻﾞID]
 ,[更新日時]
) VALUES (
  :seikyubango
 ,:syubetsu
 ,1
 ,:kaiso1CD
 ,:riyoshaKbn
 ,:latest_flg
 ,:userID_n
 ,:kaiso1CD_n
 ,:kaiso2CD_n
 ,''
 ,:shonin_act
 ,:shoninkaiso1CD
 ,:shoninkaiso2CD
 ,:shoninuserID
 ,:insertUser
 ,getDate()
 ,:updateUser
 ,getDate()
)
SQL;
            //プリペアドステートメント
            $objStmt = $this->prepare($strSql);
            //項目
            $objStmt->bindStrValue('seikyubango', $arrPostParams['hid_seikyusyo_no']);
            //ログインユーザで企業CD制限
            $objStmt->bindIntValue('kaiso1CD', $this->getAspitSession()->workComCode());
            //ログインユーザで利用者区分
            $objStmt->bindIntValue('riyoshaKbn', $this->getAspitSession()->workSeikyuUserType());
            //項目
            $objStmt->bindStrValue('userID_n',  $strUserCd);
            $objStmt->bindIntValue('kaiso1CD_n', $this->getAspitSession()->workComCode());
            $objStmt->bindIntValue('kaiso2CD_n', $this->getAspitSession()->workBrcCode());
            $objStmt->bindIntValue('syubetsu', ModuleKind::UKETORI);
            $objStmt->bindIntValue('latest_flg', OnOff::ON);
            $objStmt->bindIntValue('shonin_act', ShouninAction::UNTREATED);
            //階層1CD
            $objStmt->bindIntValue('shoninkaiso1CD', $strComCd);
            //階層2CD
            $objStmt->bindIntValue('shoninkaiso2CD', $strTenpoCd);
            //承認ﾕｰｻﾞID
            $objStmt->bindStrValue('shoninuserID', $strUserCd);
            //登録ﾕｰｻﾞID
            $objStmt->bindStrValue('insertUser', $this->getAspitSession()->logonUserId());
            //更新ﾕｰｻﾞID
            $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

            //INSERT実行
            if($objStmt->executeSql()) return false;
        }
        else
        {
            //更新
            //承認ﾌﾛｰIDを分割
            list($strSeikyuNo, $strSyubetsu, $strRevision, $strKaisou1CD, $strRiyoushaKbn) = explode(",", $arrPostParams['hid_shoninflow_id']);

            //SQL構築
            $strSql = <<<SQL
UPDATE [T_承認ﾌﾛｰ]
SET
  [ﾕｰｻﾞID_{$arrPostParams['hid_tantosha_henko_no']}]  = :userID_n
  ,[階層1CD_{$arrPostParams['hid_tantosha_henko_no']}] = :kaiso1CD_n
  ,[階層2CD_{$arrPostParams['hid_tantosha_henko_no']}] = :kaiso2CD_n
  ,[ｱｸｼｮﾝ_{$arrPostParams['hid_tantosha_henko_no']}]   = :shonin_act
  ,[承認階層1CD] = :shoninkaiso1CD
  ,[承認階層2CD] = :shoninkaiso2CD
  ,[承認ﾕｰｻﾞID]  = :shoninuserID
  ,[更新ﾕｰｻﾞID]  = :updateUser
  ,[更新日時]    = getDate()
WHERE [請求書番号] = :WHERE1
  AND [種別]       = :WHERE2
  AND [ﾘﾋﾞｼﾞｮﾝ]    = :WHERE3
  AND [階層1CD]    = :WHERE4
  AND [利用者区分] = :WHERE5
SQL;

            //プリペアドステートメント
            $objStmt = $this->prepare($strSql);
            //項目
            $objStmt->bindStrValue('userID_n',  $strUserCd);
            $objStmt->bindIntValue('kaiso1CD_n', $strComCd);
            $objStmt->bindIntValue('kaiso2CD_n', $strTenpoCd);
            $objStmt->bindIntValue('shoninkaiso1CD', $strComCd);
            $objStmt->bindIntValue('shoninkaiso2CD', $strTenpoCd);
            $objStmt->bindIntValue('shonin_act', ShouninAction::UNTREATED);
            //承認ﾕｰｻﾞID
            $objStmt->bindStrValue('shoninuserID', $strUserCd);
            //更新ﾕｰｻﾞID
            $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
            //WHERE項目
            $objStmt->bindStrValue('WHERE1', $strSeikyuNo);
            $objStmt->bindIntValue('WHERE2', $strSyubetsu);
            $objStmt->bindIntValue('WHERE3', $strRevision);
            $objStmt->bindIntValue('WHERE4', $strKaisou1CD);
            $objStmt->bindIntValue('WHERE5', $strRiyoushaKbn);

            //UPDATE実行
            if($objStmt->executeSql()) return false;
        }

        return true;
    }

    /**
     * 承認
     *
     * @param array $arrPostParams リクエスト配列
     * @return bool true/失敗、false/成功
     */
    public function shounin(array $arrPostParams): bool
    {
        // 公開請求情報を取得
        $arrKoukaiSeikyuData = $this->getKoukaiSeikyu($arrPostParams);

        //承認ﾕｰｻﾞチェックでなければエラー
        if(
            count($arrKoukaiSeikyuData) === 0 ||
            !$this->chkShouninUser([
                'user_type' => $arrKoukaiSeikyuData[0]['利用者区分'],
                'com_code' => $arrKoukaiSeikyuData[0]['階層1CD'],
                'hid_seikyusyo_no' => $arrKoukaiSeikyuData[0]['請求書番号'],
            ])
        ) {
            return true;
        }

        //次のユーザチェック
        $arrNextShouninUser = $this->nextShouninUser([
            'user_type' => $arrKoukaiSeikyuData[0]['利用者区分'],
            'com_code' => $arrKoukaiSeikyuData[0]['階層1CD'],
            'seikyusyo_no' => $arrKoukaiSeikyuData[0]['請求書番号'],
        ]);

        //次のNoが0ならエラー
        if(empty($arrNextShouninUser[0])) return true;

        //ユーザIDがあれば、承認とコメント、次のユーザをセット
        //現在No
        $intNowNo = $arrNextShouninUser[0] - 1;

        //現在のリビジョンを取得
        $intRevision = $this->getNowShouninflowRevision([
          'user_type' => $arrKoukaiSeikyuData[0]['利用者区分'],
          'com_code' => $arrKoukaiSeikyuData[0]['階層1CD'],
          'seikyusyo_no' => $arrKoukaiSeikyuData[0]['請求書番号'],
      ]);

      //SQL構築
        $strSql = <<<SQL
UPDATE [T_承認ﾌﾛｰ]
SET
   [承認ﾒｯｾｰｼﾞ_{$intNowNo}]  = :txt_shonin_comment
  ,[ｱｸｼｮﾝ_{$intNowNo}] = :shonin_act
  ,[承認階層1CD] = :shoninkaiso1CD
  ,[承認階層2CD] = :shoninkaiso2CD
  ,[承認ﾕｰｻﾞID]  = :shoninuserID
  ,[更新ﾕｰｻﾞID]  = :updateUser
  ,[更新日時]    = getDate()
WHERE [請求書番号] = :seikyusho_no
  AND [種別]       = :syubetsu
  AND [ﾘﾋﾞｼﾞｮﾝ]    = :nowRevision
  AND [階層1CD]    = :com_code
  And [利用者区分] = :user_type
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //項目
        $objStmt->bindStrValue('txt_shonin_comment',  $arrPostParams['txt_shonin_comment']);
        $objStmt->bindIntValue('shoninkaiso1CD', (int)$arrNextShouninUser[1]);
        $objStmt->bindIntValue('shoninkaiso2CD', (int)$arrNextShouninUser[2]);
        $objStmt->bindStrValue('shoninuserID'  , $arrNextShouninUser[3]);
        $objStmt->bindIntValue('shonin_act', ShouninAction::APPROVED);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //WHERE項目
        $objStmt->bindStrValue('seikyusho_no', $arrKoukaiSeikyuData[0]['請求書番号']);
        $objStmt->bindIntValue('syubetsu', ModuleKind::UKETORI);
        $objStmt->bindIntValue('nowRevision', $intRevision);
        $objStmt->bindStrValue('com_code',  $arrPostParams['hid_kaiso1_cd']);
        $objStmt->bindStrValue('user_type', $arrPostParams['hid_riyosya_kbn']);

        //UPDATE実行　エラーなら返す
        $objStmt->executeSql();

        //SQL構築
        $strSql = <<<SQL
UPDATE [T_公開請求]
SET
  [受取ｽﾃｰﾀｽ] = :uketoriStatus
 ,[更新ﾕｰｻﾞID] = :updateUser
 ,[更新日時] = getDate()
WHERE [請求書番号] = :seikyushoNo
  AND [改訂番号] = :kaiteiNo
  AND [利用者区分] = :userType
  AND [階層1CD] = :comCode
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

        //受取ステータス
        $intUketoriStatus = empty($arrNextShouninUser[3]) && strlen($arrNextShouninUser[3]) === 0 ? UketoriStatus::APPROVED : UketoriStatus::APPROVAL;
        $objStmt->bindIntValue('uketoriStatus', $intUketoriStatus);

        //WHERE項目
        $objStmt->bindStrValue('seikyushoNo', $arrPostParams['hid_seikyusyo_no']);
        $objStmt->bindIntValue('kaiteiNo', (int) $arrPostParams['hid_kaitei_no']);
        $objStmt->bindStrValue('userType', $arrPostParams['hid_riyosya_kbn']);
        $objStmt->bindStrValue('comCode', $arrPostParams['hid_kaiso1_cd']);

        //UPDATE実行
        $objStmt->executeSql();

        //更新成功
        return false;
    }

    /**
     * 最新承認ﾌﾛｰリビジョン取得
     * @param array $arrPostParams リクエスト配列
     * @return int リビジョン
     */
    public function getNowShouninflowRevision(array $arrPostParams): int
    {
        //現在のリビジョンを取得
        $strSql = <<<SQL
SELECT [ﾘﾋﾞｼﾞｮﾝ]
FROM [T_承認ﾌﾛｰ]
WHERE
  [利用者区分] = :user_type
  AND [階層1CD] = :com_code
  AND [請求書番号] = :seikyusho_no
  AND [種別]       = :syubetsu
  AND [最新ﾌﾗｸﾞ]   = :latest_flg

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //WHERE項目
        $objStmt->bindStrValue('user_type', $arrPostParams['user_type']);
        $objStmt->bindStrValue('com_code', $arrPostParams['com_code']);
        $objStmt->bindStrValue('seikyusho_no', $arrPostParams['seikyusyo_no']);
        $objStmt->bindIntValue('syubetsu', ModuleKind::UKETORI);
        $objStmt->bindIntValue('latest_flg', OnOff::ON);
        //データ取得
        $data = $objStmt->selectArrayData();

        //リビジョン
        return (int)$data[0]['ﾘﾋﾞｼﾞｮﾝ'];
    }


    /**
     * 発行側の最新承認ﾌﾛｰリビジョン取得
     * @param array $arrPostParams リクエスト配列
     * @return int リビジョン
     */
    public function getNowHakkoShouninflowRevision(array $arrPostParams): int
    {
        //現在のリビジョンを取得
        $strSql = <<<SQL
SELECT [ﾘﾋﾞｼﾞｮﾝ]
FROM [T_承認ﾌﾛｰ]
WHERE
  [利用者区分] = :user_type
  AND [階層1CD] = :com_code
  AND [請求書番号] = :seikyusho_no
  AND [種別]       = :syubetsu
  AND [最新ﾌﾗｸﾞ]   = :latest_flg

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //WHERE項目
        $objStmt->bindStrValue('user_type', $arrPostParams['user_type']);
        $objStmt->bindStrValue('com_code', $arrPostParams['com_code']);
        $objStmt->bindStrValue('seikyusho_no', $arrPostParams['seikyusyo_no']);
        $objStmt->bindIntValue('syubetsu', ModuleKind::HAKKOU);
        $objStmt->bindIntValue('latest_flg', OnOff::ON);
        //データ取得
        $arrData = $objStmt->selectArrayData();

        //リビジョン
        return (int)$arrData[0]['ﾘﾋﾞｼﾞｮﾝ'];
    }

    /**
     * 受取側内差戻
     *
     * @param array $arrPostParams リクエスト配列
     * @param array $arrKoukaiSeikyuData 公開請求データ
     * @return bool true/失敗、false/成功
     */
    public function toUketoriSashimodoshi(array $arrPostParams, array $arrKoukaiSeikyuData): bool
    {

        //次のユーザチェック
        $arrNextShouninUser = $this->nextShouninUser([
            'user_type' => $arrKoukaiSeikyuData[0]['利用者区分'],
            'com_code' => $arrKoukaiSeikyuData[0]['階層1CD'],
            'seikyusyo_no' => $arrKoukaiSeikyuData[0]['請求書番号'],
        ]);

        //次のNoが0ならエラー
        if(empty($arrNextShouninUser[0])) return true;

        //ユーザIDがあれば、承認とコメント、次のユーザをセット
        //現在No
        $intNowNo = $arrNextShouninUser[0] - 1;

        //受取側の現在のリビジョンを取得
        $intRevision = $this->getNowShouninflowRevision([
            'user_type' => $arrKoukaiSeikyuData[0]['利用者区分'],
            'com_code' => $arrKoukaiSeikyuData[0]['階層1CD'],
            'seikyusyo_no' => $arrKoukaiSeikyuData[0]['請求書番号'],
        ]);

        //SQL構築
        $strSql = <<<SQL
UPDATE [T_公開請求]
SET
  [受取ｽﾃｰﾀｽ]    = :uketoriStatus
  ,[更新ﾕｰｻﾞID]   = :updateUser
  ,[更新日時]     = getDate()
WHERE [請求書番号] = :seikyuNo
  AND [改訂番号]   = :kaiteiNo
  AND [利用者区分] = :riyoshakbn
  AND [階層1CD]    = :kaiso1cd

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //ステータス
        $objStmt->bindIntValue('uketoriStatus', UketoriStatus::SEND_BACK_UKETORI);
        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo',   (int)$arrPostParams['hid_kaitei_no']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', (int)$arrPostParams['hid_riyosya_kbn']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   (int)$arrPostParams['hid_kaiso1_cd']);

        //UPDATE実行　エラーなら返す
        if(!$objStmt->executeSql())
        {
            return true;
        }

        //現在リビジョン更新
        $strSql = <<<SQL
UPDATE [T_承認ﾌﾛｰ]
SET
[最新ﾌﾗｸﾞ] = :latest_flg
,[承認ﾒｯｾｰｼﾞ_{$intNowNo}]  = :txt_shonin_comment
,[ｱｸｼｮﾝ_{$intNowNo}] = :shonin_act
,[更新ﾕｰｻﾞID]  = :updateUser
,[更新日時]    = getDate()
WHERE [請求書番号] = :seikyusho_no
AND [種別]       = :syubetsu
AND [ﾘﾋﾞｼﾞｮﾝ]    = :nowRevision
AND [階層1CD]    = :com_code
AND [利用者区分] = :user_type

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //項目
        $objStmt->bindStrValue('txt_shonin_comment',  $arrPostParams['txt_shonin_comment']);
        $objStmt->bindIntValue('latest_flg', OnOff::OFF);
        $objStmt->bindIntValue('shonin_act', ShouninAction::SEND_BACK);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //WHERE項目
        $objStmt->bindStrValue('seikyusho_no', $arrKoukaiSeikyuData[0]['請求書番号']);
        $objStmt->bindIntValue('syubetsu', ModuleKind::UKETORI);
        $objStmt->bindIntValue('nowRevision', $intRevision);
        $objStmt->bindStrValue('com_code',  $arrPostParams['hid_kaiso1_cd']);
        $objStmt->bindStrValue('user_type', $arrPostParams['hid_riyosya_kbn']);

        //UPDATE実行　エラーなら返す
        if(!$objStmt->executeSql())
        {
            return true;
        }

        //新リビジョン登録
        $strSql = <<<SQL
INSERT INTO [dbo].[T_承認ﾌﾛｰ] (
[請求書番号]
,[種別]
,[ﾘﾋﾞｼﾞｮﾝ]
,[階層1CD]
,[利用者区分]
,[最新ﾌﾗｸﾞ]
,[ﾕｰｻﾞID_1],[階層1CD_1],[階層2CD_1],[承認ﾒｯｾｰｼﾞ_1],[ｱｸｼｮﾝ_1]
,[ﾕｰｻﾞID_2],[階層1CD_2],[階層2CD_2],[承認ﾒｯｾｰｼﾞ_2],[ｱｸｼｮﾝ_2]
,[ﾕｰｻﾞID_3],[階層1CD_3],[階層2CD_3],[承認ﾒｯｾｰｼﾞ_3],[ｱｸｼｮﾝ_3]
,[ﾕｰｻﾞID_4],[階層1CD_4],[階層2CD_4],[承認ﾒｯｾｰｼﾞ_4],[ｱｸｼｮﾝ_4]
,[ﾕｰｻﾞID_5],[階層1CD_5],[階層2CD_5],[承認ﾒｯｾｰｼﾞ_5],[ｱｸｼｮﾝ_5]
,[承認ﾕｰｻﾞID]
,[承認階層1CD]
,[承認階層2CD]
,[登録ﾕｰｻﾞID]
,[登録日時]
,[更新ﾕｰｻﾞID]
,[更新日時]
)
SELECT
[請求書番号]
,[種別]
,:newRevision
,[階層1CD]
,[利用者区分]
,:latest_flg
,[ﾕｰｻﾞID_1],[階層1CD_1],[階層2CD_1],NULL,0
,[ﾕｰｻﾞID_2],[階層1CD_2],[階層2CD_2],NULL,CASE WHEN [ﾕｰｻﾞID_2] IS NOT NULL THEN 0 ELSE NULL END
,[ﾕｰｻﾞID_3],[階層1CD_3],[階層2CD_3],NULL,CASE WHEN [ﾕｰｻﾞID_3] IS NOT NULL THEN 0 ELSE NULL END
,[ﾕｰｻﾞID_4],[階層1CD_4],[階層2CD_4],NULL,CASE WHEN [ﾕｰｻﾞID_4] IS NOT NULL THEN 0 ELSE NULL END
,[ﾕｰｻﾞID_5],[階層1CD_5],[階層2CD_5],NULL,CASE WHEN [ﾕｰｻﾞID_5] IS NOT NULL THEN 0 ELSE NULL END
,[ﾕｰｻﾞID_1]
,[階層1CD_1]
,[階層2CD_1]
,:insertUser
,GetDate()
,:updateUser
,GetDate()
FROM [T_承認ﾌﾛｰ]
WHERE [請求書番号] = :seikyusho_no
AND [種別]       = :syubetsu
AND [ﾘﾋﾞｼﾞｮﾝ]    = :nowRevision
AND [階層1CD]    = :com_code
AND [利用者区分] = :user_type
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //項目
        $objStmt->bindIntValue('newRevision', $intRevision + 1);
        //登録更新ﾕｰｻﾞID
        $objStmt->bindStrValue('insertUser', $this->getAspitSession()->logonUserId());
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //WHERE項目
        $objStmt->bindStrValue('seikyusho_no', $arrKoukaiSeikyuData[0]['請求書番号']);
        $objStmt->bindIntValue('syubetsu', ModuleKind::UKETORI);
        $objStmt->bindIntValue('nowRevision', $intRevision);
        $objStmt->bindStrValue('com_code',  $arrPostParams['hid_kaiso1_cd']);
        $objStmt->bindStrValue('user_type', $arrPostParams['hid_riyosya_kbn']);
        $objStmt->bindIntValue('latest_flg', OnOff::ON);

        //INSERT実行　エラーなら返す
        if(!$objStmt->executeSql())
        {
            return true;
        }

        //更新成功
        return false;
    }

    /**
     * 発行側差戻
     *
     * @param array $arrKoukaiSeikyuData 公開請求データ
     * @return bool true/失敗、false/成功
     */
    public function toHakkoSashimodoshi(array $arrPostParams, array $arrKoukaiSeikyuData): bool
    {
        
        // 請求データがない場合は処理を抜ける
        if (empty($arrKoukaiSeikyuData[0])) {
            return true;
        }

        // 差戻日時取得
        $strTime = Time::now()->format('Y-m-d H:i:s');

        //SQL構築
        $strSql = <<<SQL
UPDATE [T_公開請求]
SET
  [発行ｽﾃｰﾀｽ] = :hakkouStatus
 ,[受取ｽﾃｰﾀｽ] = :uketoriStatus
 ,[受取側差戻日時] = :sashimodoshiTime
 ,[受取側差戻ｺﾒﾝﾄ] = :sashimodoshiComment
 ,[更新ﾕｰｻﾞID] = :updateUser
 ,[更新日時] = getDate()
WHERE [請求書番号] = :seikyuNo
  AND [改訂番号] = :kaiteiNo
  AND [利用者区分] = :riyoshakbn
  AND [階層1CD] = :kaiso1cd
SQL;


        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //ステータス
        $objStmt->bindIntValue('hakkouStatus', HakkoStatus::SEND_BACK);
        $objStmt->bindIntValue('uketoriStatus', UketoriStatus::SEND_BACK_HAKKO);
        //差戻情報
        $objStmt->bindStrValue('sashimodoshiTime', $strTime);
        $objStmt->bindStrValue('sashimodoshiComment', '差し戻ししました。');

        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrKoukaiSeikyuData[0]['請求書番号']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo',   $arrKoukaiSeikyuData[0]['改訂番号']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', $arrKoukaiSeikyuData[0]['利用者区分']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   $arrKoukaiSeikyuData[0]['階層1CD']);

        //UPDATE実行　エラーなら返す
        if(!$objStmt->executeSql())
        {
            return true;
        }

        if( (int)$arrKoukaiSeikyuData[0]['承認ﾌﾛｰ利用有無'] === OnOff::ON ){
            //発行側の現在のリビジョンを取得
            $intRevision = $this->getNowHakkoShouninflowRevision([
              'user_type' => $arrKoukaiSeikyuData[0]['利用者区分'],
              'com_code' => $arrKoukaiSeikyuData[0]['階層1CD'],
              'seikyusyo_no' => $arrKoukaiSeikyuData[0]['請求書番号'],
            ]);

            //現在リビジョン更新
            $strSql = <<<SQL
UPDATE [T_承認ﾌﾛｰ]
SET
   [最新ﾌﾗｸﾞ] = :latest_flg
  ,[更新ﾕｰｻﾞID]  = :updateUser
  ,[更新日時]    = getDate()
WHERE [請求書番号] = :seikyusho_no
  AND [種別]       = :syubetsu
  AND [ﾘﾋﾞｼﾞｮﾝ]    = :nowRevision
  AND [階層1CD]    = :com_code
  AND [利用者区分] = :user_type

SQL;
            //プリペアドステートメント
            $objStmt = $this->prepare($strSql);
            $objStmt->bindIntValue('latest_flg', OnOff::OFF);
            //更新ﾕｰｻﾞID
            $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
            //WHERE項目
            $objStmt->bindStrValue('seikyusho_no', $arrKoukaiSeikyuData[0]['請求書番号']);
            $objStmt->bindIntValue('syubetsu', ModuleKind::HAKKOU);
            $objStmt->bindIntValue('nowRevision', $intRevision);
            $objStmt->bindStrValue('com_code',  $arrPostParams['hid_kaiso1_cd']);
            $objStmt->bindStrValue('user_type', $arrPostParams['hid_riyosya_kbn']);

            //UPDATE実行　エラーなら返す
            if(!$objStmt->executeSql())
            {
                return true;
            }

            //新リビジョン登録
            $strSql = <<<SQL
INSERT INTO [dbo].[T_承認ﾌﾛｰ] (
  [請求書番号]
 ,[種別]
 ,[ﾘﾋﾞｼﾞｮﾝ]
 ,[階層1CD]
 ,[利用者区分]
 ,[最新ﾌﾗｸﾞ]
 ,[ﾕｰｻﾞID_1],[階層1CD_1],[階層2CD_1],[承認ﾒｯｾｰｼﾞ_1],[ｱｸｼｮﾝ_1]
 ,[ﾕｰｻﾞID_2],[階層1CD_2],[階層2CD_2],[承認ﾒｯｾｰｼﾞ_2],[ｱｸｼｮﾝ_2]
 ,[ﾕｰｻﾞID_3],[階層1CD_3],[階層2CD_3],[承認ﾒｯｾｰｼﾞ_3],[ｱｸｼｮﾝ_3]
 ,[ﾕｰｻﾞID_4],[階層1CD_4],[階層2CD_4],[承認ﾒｯｾｰｼﾞ_4],[ｱｸｼｮﾝ_4]
 ,[ﾕｰｻﾞID_5],[階層1CD_5],[階層2CD_5],[承認ﾒｯｾｰｼﾞ_5],[ｱｸｼｮﾝ_5]
 ,[承認ﾕｰｻﾞID]
 ,[承認階層1CD]
 ,[承認階層2CD]
 ,[登録ﾕｰｻﾞID]
 ,[登録日時]
 ,[更新ﾕｰｻﾞID]
 ,[更新日時]
)
SELECT
  [請求書番号]
 ,[種別]
 ,:newRevision
 ,[階層1CD]
 ,[利用者区分]
 ,1
 ,[ﾕｰｻﾞID_1],[階層1CD_1],[階層2CD_1],NULL,0
 ,[ﾕｰｻﾞID_2],[階層1CD_2],[階層2CD_2],NULL,CASE WHEN [ﾕｰｻﾞID_2] IS NOT NULL THEN 0 ELSE NULL END
 ,[ﾕｰｻﾞID_3],[階層1CD_3],[階層2CD_3],NULL,CASE WHEN [ﾕｰｻﾞID_3] IS NOT NULL THEN 0 ELSE NULL END
 ,[ﾕｰｻﾞID_4],[階層1CD_4],[階層2CD_4],NULL,CASE WHEN [ﾕｰｻﾞID_4] IS NOT NULL THEN 0 ELSE NULL END
 ,[ﾕｰｻﾞID_5],[階層1CD_5],[階層2CD_5],NULL,CASE WHEN [ﾕｰｻﾞID_5] IS NOT NULL THEN 0 ELSE NULL END
 ,[ﾕｰｻﾞID_1]
 ,[階層1CD_1]
 ,[階層2CD_1]
 ,:insertUser
 ,GetDate()
 ,:updateUser
 ,GetDate()
FROM [T_承認ﾌﾛｰ]
WHERE [請求書番号] = :seikyusho_no
  AND [種別]       = :syubetsu
  AND [ﾘﾋﾞｼﾞｮﾝ]    = :nowRevision
  AND [階層1CD]    = :com_code
  AND [利用者区分] = :user_type
SQL;

            //プリペアドステートメント
            $objStmt = $this->prepare($strSql);
            //項目
            $objStmt->bindIntValue('newRevision', $intRevision + 1);
            //登録更新ﾕｰｻﾞID
            $objStmt->bindStrValue('insertUser', $this->getAspitSession()->logonUserId());
            $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
            //WHERE項目
            $objStmt->bindStrValue('seikyusho_no', $arrKoukaiSeikyuData[0]['請求書番号']);
            $objStmt->bindIntValue('syubetsu', ModuleKind::HAKKOU);
            $objStmt->bindIntValue('nowRevision', $intRevision);
            $objStmt->bindStrValue('com_code',  $arrPostParams['hid_kaiso1_cd']);
            $objStmt->bindStrValue('user_type', $arrPostParams['hid_riyosya_kbn']);

            //INSERT実行　エラーなら返す
            if(!$objStmt->executeSql())
            {
                return true;
            }
        }

        //SQL構築
        $strSql = <<<SQL
UPDATE [T_請求]
SET
  [発行ｽﾃｰﾀｽ] = :hakkouStatus
 ,[受取ｽﾃｰﾀｽ] = :uketoriStatus
 ,[受取側差戻日時] = :sashimodoshiTime
 ,[受取側差戻ｺﾒﾝﾄ] = :sashimodoshiComment
 ,[更新ﾕｰｻﾞID] = :updateUser
 ,[更新日時] = getDate()
WHERE [請求書番号] = :seikyuNo
  AND [改訂番号]   = :kaiteiNo
  AND [利用者区分] = :riyoshakbn
  AND [階層1CD]    = :kaiso1cd
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //ステータス
        $objStmt->bindIntValue('hakkouStatus', HakkoStatus::SEND_BACK);
        $objStmt->bindIntValue('uketoriStatus', UketoriStatus::SEND_BACK_HAKKO);
        //差戻情報
        $objStmt->bindStrValue('sashimodoshiTime', $strTime);
        $objStmt->bindStrValue('sashimodoshiComment', '差し戻ししました。');

        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrKoukaiSeikyuData[0]['請求書番号']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo',   $arrKoukaiSeikyuData[0]['改訂番号']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', $arrKoukaiSeikyuData[0]['利用者区分']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   $arrKoukaiSeikyuData[0]['階層1CD']);

        //UPDATE実行　エラーなら返す
        if(!$objStmt->executeSql())
        {
            return true;
        }

        //更新成功
        return false;
    }

    /**
     * 既読処理
     *
     * @param array $arrPostParams リクエスト配列
     * @return bool true/失敗、false/成功
     */
    public function kidoku(array $arrPostParams): bool
    {
        //トランザクション
        $this->conn->beginTransaction();

        //SQL構築
        $strSql = <<<SQL
UPDATE [T_公開請求]
SET
  [受取ｽﾃｰﾀｽ]   = 2
 ,[更新ﾕｰｻﾞID]  = :updateUser
 ,[更新日時]    = getDate()
WHERE [受取ｽﾃｰﾀｽ] IN (0, 1)
  AND [請求書番号] = :seikyuNo
  AND [改訂番号]   = :kaiteiNo
  AND [利用者区分] = :riyoshakbn
  AND [階層1CD]    = :kaiso1cd

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo',   (int)$arrPostParams['hid_kaitei_no']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', (int)$arrPostParams['hid_riyosya_kbn']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   (int)$arrPostParams['hid_kaiso1_cd']);

        //UPDATE実行　エラーなら返す
        if(!$objStmt->executeSql())
        {
          $this->conn->rollBack();
          return true;
        }

        //SQL構築
        $strSql = <<<SQL
UPDATE [T_請求]
SET
  [受取ｽﾃｰﾀｽ]   = 2
 ,[更新ﾕｰｻﾞID]  = :updateUser
 ,[更新日時]    = getDate()
WHERE [受取ｽﾃｰﾀｽ] IN (0, 1)
  AND [請求書番号] = :seikyuNo
  AND [改訂番号]   = :kaiteiNo
  AND [利用者区分] = :riyoshakbn
  AND [階層1CD]    = :kaiso1cd
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo',   (int)$arrPostParams['hid_kaitei_no']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', (int)$arrPostParams['hid_riyosya_kbn']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   (int)$arrPostParams['hid_kaiso1_cd']);

        //UPDATE実行　エラーなら返す
        if(!$objStmt->executeSql())
        {
            $this->conn->rollBack();
            return true;
        }

        //更新成功
        $this->conn->commit();
        return false;
    }

    /**
     * PDFプレビュー用データ取得
     *
     * @param array リクエスト配列
     * @return array ファイルデータ
     */
    public function getPdfFileData(array $arrPostParams): array
    {
        // 公開請求情報を取得
        $arrKoukaiSeikyuData = $this->getKoukaiSeikyu($arrPostParams);

        $strSql = <<<SQL
          SELECT
            [作成ｽﾃｰﾀｽ]
            , [PDFﾌｧｲﾙ]
          FROM
            [T_請求ｲﾒｰｼﾞ]
          WHERE  [利用者区分] = :riyosyaKbn
            AND  [階層1CD] = :kaiso1Cd
            AND  [請求書番号] = :seikyusyoNo
            AND  [改訂番号] = :kaiteiNo

SQL;
        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        $objStmt->bindStrValue('riyosyaKbn', $arrKoukaiSeikyuData[0]['利用者区分']);
        $objStmt->bindStrValue('kaiso1Cd', $arrKoukaiSeikyuData[0]['階層1CD']);
        $objStmt->bindStrValue('seikyusyoNo', $arrKoukaiSeikyuData[0]['請求書番号']);
        $objStmt->bindIntValue('kaiteiNo', (int)$arrPostParams['hid_kaitei_no']);
        $data = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($data as $item) {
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
        // 公開請求情報を取得
        $arrKoukaiSeikyuData = $this->getKoukaiSeikyu($arrPostParams);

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
        $objStmt->bindStrValue('riyosyaKbn', $arrKoukaiSeikyuData[0]['利用者区分']);
        $objStmt->bindStrValue('kaiso1Cd', $arrKoukaiSeikyuData[0]['階層1CD']);
        $objStmt->bindStrValue('seikyusyoNo', $arrKoukaiSeikyuData[0]['請求書番号']);
        $objStmt->bindIntValue('kaiteiNo', (int)$arrPostParams['hid_kaitei_no']);
        
        //UPDATE実行
        return $objStmt->executeSql();

    }

    /**
     * 公開請求データ取得
     *
     * @param array $arrPostParams リクエスト配列
     * @return array 取得データ配列
     */
    public function getKoukaiSeikyu(array $arrPostParams): array
    {
        $strSql = <<<SQL
SELECT *
FROM [T_公開請求]
WHERE [請求書番号] = :seikyuNo
  AND [改訂番号]   = :kaiteiNo
  AND [利用者区分] = :riyoshakbn
  AND [階層1CD]    = :kaiso1cd
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //請求書番号
        $objStmt->bindStrValue('seikyuNo',   $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo',   (int)$arrPostParams['hid_kaitei_no']);
        //利用者区分
        $objStmt->bindIntValue('riyoshakbn', (int)$arrPostParams['hid_riyosya_kbn']);
        //階層1CD
        $objStmt->bindIntValue('kaiso1cd',   (int)$arrPostParams['hid_kaiso1_cd']);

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
        $data = $objStmt->selectArrayData();

        $ret = [];
        foreach($data as $item) {
            $ret['ﾌｧｲﾙ名称'] = $item['ﾌｧｲﾙ名称'];
            $ret['添付ﾌｧｲﾙ'] = $item['添付ﾌｧｲﾙ'];
        }
        return $ret;
    }

}