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
use App\Common\Enum\Food\Seikyu\OnOff; 
use App\Common\Enum\Food\Seikyu\HakkoStatus; 
use App\Common\Enum\Food\Seikyu\UketoriStatus; 

/**
 * 請求書詳細のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 中村憲一
 */
class Ashw018Dao extends BaseSeikyuDao
{
    /**
     * 請求鑑書情報取得
     *
     * @param array  $arrPostParams リクエスト配列
     * @return array 取得データ
     */
    public function selectSeikyuKagami(array $arrPostParams): array
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //必要なパラメータが無ければnullを返す
        if(!isset($arrPostParams['hid_seikyusyo_no'])) return null;

        $intCSV = 2;
        $intKozasyubetsu = 9;

        //請求鑑書情報取得
        $strSql = <<<SQL
WITH W_SEIKYU AS
(
  SELECT
  [S].*
  ,[F1].[ﾌｧｲﾙ名称]                                       AS [添付資料１名称]
  ,[F2].[ﾌｧｲﾙ名称]                                       AS [添付資料２名称]
  ,[F3].[ﾌｧｲﾙ名称]                                       AS [添付資料３名称]
  ,[F4].[ﾌｧｲﾙ名称]                                       AS [添付資料４名称]
  ,[F5].[ﾌｧｲﾙ名称]                                       AS [添付資料５名称]
  ,[F6].[ﾌｧｲﾙ名称]                                       AS [受取先添付資料１名称]
  ,[F7].[ﾌｧｲﾙ名称]                                       AS [受取先添付資料２名称]
  ,[F8].[ﾌｧｲﾙ名称]                                       AS [受取先添付資料３名称]
  ,[F9].[ﾌｧｲﾙ名称]                                       AS [受取先添付資料４名称]
  ,[F10].[ﾌｧｲﾙ名称]                                      AS [受取先添付資料５名称]
  FROM
    [T_請求] AS [S]
    LEFT JOIN [T_請求添付] AS [F1] ON [S].[添付ﾌｧｲﾙUUID1] = [F1].[UUID]
    AND [S].[添付ﾌｧｲﾙUUID1] IS NOT NULL
    LEFT JOIN [T_請求添付] AS [F2] ON [S].[添付ﾌｧｲﾙUUID2] = [F2].[UUID]
    AND [S].[添付ﾌｧｲﾙUUID2] IS NOT NULL
    LEFT JOIN [T_請求添付] AS [F3] ON [S].[添付ﾌｧｲﾙUUID3] = [F3].[UUID]
    AND [S].[添付ﾌｧｲﾙUUID3] IS NOT NULL
    LEFT JOIN [T_請求添付] AS [F4] ON [S].[添付ﾌｧｲﾙUUID4] = [F4].[UUID]
    AND [S].[添付ﾌｧｲﾙUUID4] IS NOT NULL
    LEFT JOIN [T_請求添付] AS [F5] ON [S].[添付ﾌｧｲﾙUUID5] = [F5].[UUID]
    AND [S].[添付ﾌｧｲﾙUUID5] IS NOT NULL
    LEFT JOIN [T_請求添付] AS [F6] ON [S].[受取先添付ﾌｧｲﾙUUID1] = [F6].[UUID]
    AND [S].[受取先添付ﾌｧｲﾙUUID1] IS NOT NULL
    LEFT JOIN [T_請求添付] AS [F7] ON [S].[受取先添付ﾌｧｲﾙUUID2] = [F7].[UUID]
    AND [S].[受取先添付ﾌｧｲﾙUUID2] IS NOT NULL
    LEFT JOIN [T_請求添付] AS [F8] ON [S].[受取先添付ﾌｧｲﾙUUID3] = [F8].[UUID]
    AND [S].[受取先添付ﾌｧｲﾙUUID3] IS NOT NULL
    LEFT JOIN [T_請求添付] AS [F9] ON [S].[受取先添付ﾌｧｲﾙUUID4] = [F9].[UUID]
    AND [S].[受取先添付ﾌｧｲﾙUUID4] IS NOT NULL
    LEFT JOIN [T_請求添付] AS [F10] ON [S].[受取先添付ﾌｧｲﾙUUID5] = [F10].[UUID]
    AND [S].[受取先添付ﾌｧｲﾙUUID5] IS NOT NULL
  WHERE [S].[利用者区分] = :logonUserType
    AND [S].[階層1CD]    = :logonComCode
    AND [S].[請求書番号] = :seikyuNo
  ), W_SEIKYU_TAX_UNIT AS
(
	SELECT
	*
	FROM
		[M_ﾊﾟﾗﾒｰﾀ]
	WHERE
		[抽出KEY] = 'seikyu_tax_unit'
  ), W_ZEI_SB AS
(
	SELECT
	*
	FROM
		[M_ﾊﾟﾗﾒｰﾀ]
	WHERE
		[抽出KEY] = 'koza_sb'
), W_NYUKIN_HOHO AS
(
	SELECT
	*
	FROM
		[M_ﾊﾟﾗﾒｰﾀ]
	WHERE
		[抽出KEY] = 'nyukin_hoho'
), W_ZEI_KB AS
(
	SELECT
	*
	FROM
		[M_ﾊﾟﾗﾒｰﾀ]
	WHERE
		[抽出KEY] = 'zei_kb'
)
SELECT
  [S].[最新ﾌﾗｸﾞ]    AS [最新ﾌﾗｸﾞ]
 ,[S].[削除ﾌﾗｸﾞ]    AS [削除ﾌﾗｸﾞ]
 ,[S].[発行ｽﾃｰﾀｽ]   AS [発行ｽﾃｰﾀｽ]
 ,[S].[利用者区分]  AS [利用者区分]
 ,[S].[階層1CD]     AS [階層1CD]
 ,[S].[請求書番号]  AS [請求書番号]
 ,[S].[改訂番号]    AS [改訂番号]
 ,CASE
    WHEN [S].[削除ﾌﾗｸﾞ]  = {$_(OnOff::ON)} THEN '削除'
    WHEN [S].[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::SEND_BACK)} OR [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::SEND_BACK_UKETORI)} THEN '差戻'
    WHEN [S].[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::RELEASE_WAIT)} THEN '公開予約'
    WHEN [S].[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::RELEASE)} THEN
      CASE
        WHEN [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::RELEASE_UNREAD)} THEN '未読'
        WHEN [S].[受取ｽﾃｰﾀｽ] IN ({$_(UketoriStatus::RELEASE_READ)}, {$_(UketoriStatus::APPROVAL)}, {$_(UketoriStatus::APPROVED)}) THEN '既読'
        ELSE '公開済'
      END
    ELSE ''
  END                         AS [ステータスラベル]
 ,[S].[承認ﾌﾛｰ利用有無]       AS [承認ﾌﾛｰ利用有無]
 ,CASE
    WHEN [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::SEND_BACK_HAKKO)} THEN ISNULL([S].[受取側差戻ｺﾒﾝﾄ], '')
    ELSE ''
  END                         AS [受取差戻ｺﾒﾝﾄ]
 ,[S].[階層2CD]               AS [営業所CD]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [VM1].[階層2名称]
    ELSE [S].[発行元階層2名称]
  END                         AS [営業所名]
 ,[S].[入力区分]              AS [入力区分]        --←画面制御で使用
 ,CASE
    WHEN [S].[入力区分] = {$intCSV} THEN [S].[受取先入力階層1CD]
    ELSE [S].[受取先階層1CD]
  END                         AS [受取側企業CD]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN
      CASE
        WHEN [S].[入力区分] = {$intCSV} THEN [S].[受取先階層1名称]
        ELSE [VM2].[階層1名称]
      END
    ELSE [S].[受取先階層1名称]
  END                         AS [受取側企業名]
 ,CASE
    WHEN [S].[入力区分] = {$intCSV} THEN [S].[受取先入力階層2CD]
    ELSE [S].[受取先階層2CD]
  END                         AS [受取側店舗CD]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN
      CASE
        WHEN [S].[入力区分] = {$intCSV} THEN [S].[受取先階層2名称]
        ELSE [VM2].[階層2名称]
      END
    ELSE [S].[受取先階層2名称]
  END                         AS [受取側店舗名]
 ,CASE
    WHEN [S].[入力区分] = {$intCSV} THEN [S].[受取先入力階層3CD]
    ELSE [S].[受取先階層3CD]
  END                         AS [受取側部門CD]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN
      CASE
        WHEN [S].[入力区分] = {$intCSV} THEN [S].[受取先階層3名称]
        ELSE [VM2].[階層3名称]
      END
    ELSE [S].[受取先階層3名称]
  END                         AS [受取側部門名]
 ,[S].[請求書番号]            AS [請求書番号]
 ,[S].[改訂番号]              AS [改訂番号]
 ,CASE
    WHEN [S].[公開日時] IS NULL THEN ''
    ELSE FORMAT([S].[公開日時], 'yyyy/MM/dd HH:mm')
  END                         AS [公開日時]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN
      CASE
        WHEN [S].[公開日時] IS NULL     AND [S].[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::APPROVED)}     AND [S].[最新ﾌﾗｸﾞ] = {$_(OnOff::ON)} AND [S].[承認ﾌﾛｰ利用有無] = {$_(OnOff::ON)} THEN '請求書公開'
        WHEN [S].[公開日時] IS NULL     AND [S].[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::UNTREATED)}    AND [S].[最新ﾌﾗｸﾞ] = {$_(OnOff::ON)} AND [S].[承認ﾌﾛｰ利用有無] = {$_(OnOff::OFF)} THEN '請求書公開'
        WHEN [S].[公開日時] IS NOT NULL AND [S].[発行ｽﾃｰﾀｽ] = {$_(HakkoStatus::RELEASE_WAIT)} AND [S].[最新ﾌﾗｸﾞ] = {$_(OnOff::ON)} THEN '公開取消'
        ELSE '－'
      END
    ELSE '－'
  END                         AS [請求書公開（公開取消）]  --←ボタン名称
 ,[M].[請求書書式名]          AS [書式]
 ,[P消費税計算単位].[ﾊﾟﾗﾒｰﾀ2] AS [消費税計算単位]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN
      CASE
        WHEN [S].[入力区分] = {$intCSV} THEN [S].[発行元振込先銀行ｺｰﾄﾞ]
        ELSE [VM1].[銀行CD]
      END
    ELSE [S].[発行元振込先銀行ｺｰﾄﾞ]
  END                         AS [振込先金融機関CD]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN
      CASE
        WHEN [S].[入力区分] = {$intCSV} THEN [S].[発行元振込先銀行名]
        ELSE [VM1].[銀行名]
      END
    ELSE [S].[発行元振込先銀行名]
  END                         AS [振込先金融機関名]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN
      CASE
        WHEN [S].[入力区分] = {$intCSV} THEN [S].[発行元振込先支店ｺｰﾄﾞ]
        ELSE [VM1].[銀行支店CD]
      END
    ELSE [S].[発行元振込先支店ｺｰﾄﾞ]
  END                         AS [振込先支店CD]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN
      CASE
        WHEN [S].[入力区分] = {$intCSV} THEN [S].[発行元振込先支店名]
        ELSE [VM1].[銀行支店名]
      END
    ELSE [S].[発行元振込先支店名]
  END                         AS [振込先支店名]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN
      CASE
        WHEN [S].[入力区分] = {$intCSV} THEN
          CASE
            WHEN [S].[発行元振込先口座種別] = {$intKozasyubetsu} THEN ISNULL(CONVERT(nvarchar, [S].[発行元振込先口座種別名]), '')
            ELSE ISNULL(CONVERT(nvarchar, [P口座種別1].[ﾊﾟﾗﾒｰﾀ2]), '')
          END
        ELSE
          CASE
            WHEN [VM1].[口座種別] = {$intKozasyubetsu} THEN ISNULL(CONVERT(nvarchar, [VM1].[口座種別名]), '')
            ELSE ISNULL(CONVERT(nvarchar, [P口座種別2].[ﾊﾟﾗﾒｰﾀ2]), '')
          END
      END
    ELSE ISNULL(CONVERT(nvarchar, [S].[発行元振込先口座種別名]), '')
  END                         AS [振込先口座種別]
 ,CASE
    WHEN [S].[入力区分] = {$intCSV} THEN [S].[発行元振込先口座種別]
    ELSE [VM1].[口座種別]
  END                         AS [振込先口座種別番号]  --←（更新仕様②-1で利用）
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN
      CASE
        WHEN [S].[入力区分] = {$intCSV} THEN [S].[発行元振込先口座番号]
        ELSE [VM1].[口座番号]
      END
    ELSE [S].[発行元振込先口座番号]
  END                         AS [振込先口座番号]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN
      CASE
        WHEN [S].[入力区分] = {$intCSV} THEN [S].[発行元振込先口座名義]
        ELSE [VM1].[口座名]
      END
    ELSE [S].[発行元振込先口座名義]
  END                         AS [振込先口座名]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN
      CASE
        WHEN [S].[入力区分] = {$intCSV} THEN
          CASE
            WHEN [S].[入金方法区分] = {$intKozasyubetsu} THEN [S].[入金方法区分名]
            ELSE [P入金方法1].[ﾊﾟﾗﾒｰﾀ2]
          END
        ELSE
          CASE
            WHEN [K].[入金方法] = {$intKozasyubetsu} THEN [K].[入金方法区分名]
            ELSE [P入金方法2].[ﾊﾟﾗﾒｰﾀ2]
          END
      END
    ELSE [S].[入金方法区分名]
  END                         AS [入金方法]
 ,CASE
    WHEN [S].[入力区分] = {$intCSV} THEN [S].[入金方法区分]
    ELSE [K].[入金方法]
  END                         AS [入金方法区分]        --←（更新仕様②-1で利用）
 ,FORMAT([S].[請求締日], '####/##/##') AS [締日]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [M].[支払期限ﾀｲﾄﾙ]
    ELSE [S].[入金期限ﾀｲﾄﾙ]
  END                         AS [入金期限（タイトル）]
 ,CASE WHEN IsDate( CONVERT(varchar,S.[入金期限]) ) = 0 THEN NULL ELSE FORMAT([S].[入金期限], '####/##/##') END AS [入金期限]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [M].[請求書金額ﾀｲﾄﾙ]
    ELSE [S].[請求書金額ﾀｲﾄﾙ]
  END                         AS [請求金額（タイトル）]
 ,[S].[請求金額]              AS [ご請求金額（税込）]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [M].[前回請求金額ﾀｲﾄﾙ]
    ELSE [S].[前回請求金額ﾀｲﾄﾙ]
  END                         AS [前回請求金額（タイトル）]
 ,[S].[前回請求金額]          AS [前回ご請求金額]      --←条件変更待ち
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [M].[前回入金額ﾀｲﾄﾙ]
    ELSE [S].[前回入金額ﾀｲﾄﾙ]
  END                         AS [前回入金額（タイトル）]
 ,[S].[前回入金額]            AS [前回ご入金額]        --←条件変更待ち
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [M].[調整金額ﾀｲﾄﾙ]
    ELSE [S].[調整金額ﾀｲﾄﾙ]
  END                         AS [調整金額（タイトル）]
 ,[S].[調整金額]              AS [調整金額]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [M].[差引繰越金額ﾀｲﾄﾙ]
    ELSE [S].[差引繰越金額ﾀｲﾄﾙ]
  END                         AS [差引繰越金額（タイトル）]
 ,[S].[差引繰越金額]          AS [差引繰越金額]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [M].[金額追加項目1]
    ELSE [S].[金額追加項目1]
  END                         AS [その他金額１（タイトル）]
 ,[S].[その他金額1]           AS [その他金額１]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [M].[金額追加項目2]
    ELSE [S].[金額追加項目2]
  END                         AS [その他金額２（タイトル）]
 ,[S].[その他金額2]           AS [その他金額２]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [M].[金額追加項目3]
    ELSE [S].[金額追加項目3]
  END                         AS [その他金額３（タイトル）]
 ,[S].[その他金額3]           AS [その他金額３]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [M].[金額追加項目4]
    ELSE [S].[金額追加項目4]
  END                         AS [その他金額４（タイトル）]
 ,[S].[その他金額4]           AS [その他金額４]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [M].[金額追加項目5]
    ELSE [S].[金額追加項目5]
  END                         AS [その他金額５（タイトル）]
 ,[S].[その他金額5]           AS [その他金額５]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] <> {$_(HakkoStatus::RELEASE)} AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} THEN [M].[金額追加項目6]
    ELSE [S].[金額追加項目6]
  END                         AS [その他金額６（タイトル）]
 ,[S].[その他金額6]           AS [その他金額６]

 ,ISNULL([P税区分１消費税区分].[ﾊﾟﾗﾒｰﾀ5], '')           AS [税区分１消費税区分]
 ,[S].[軽減税率税抜請求金額]                            AS [税区分１今回請求金額（税抜）]
 ,[S].[軽減税率消費税額]                                AS [税区分１消費税額]
 ,([S].[軽減税率税抜請求金額] + [S].[軽減税率消費税額]) AS [税区分１今回請求金額（税込）]

 ,ISNULL([P税区分２消費税区分].[ﾊﾟﾗﾒｰﾀ5], '')           AS [税区分２消費税区分]
 ,[S].[標準税率税抜請求金額]                            AS [税区分２今回請求金額（税抜）]
 ,[S].[標準税率消費税額]                                AS [税区分２消費税額]
 ,([S].[標準税率税抜請求金額] + [S].[標準税率消費税額]) AS [税区分２今回請求金額（税込）]

 ,ISNULL([P税区分３消費税区分].[ﾊﾟﾗﾒｰﾀ5], '')           AS [税区分３消費税区分]
 ,[S].[課税対象外1税抜請求金額]                         AS [税区分３今回請求金額（税抜）]
 ,CASE
    WHEN [S].[課税対象外1税抜請求金額] <> {$_(OnOff::OFF)} THEN '-'
    ELSE ''
  END                                                   AS [税区分３消費税額]
 ,[S].[課税対象外1税抜請求金額]                         AS [税区分３今回請求金額（税込）]

 ,ISNULL([P税区分４消費税区分].[ﾊﾟﾗﾒｰﾀ5], '')           AS [税区分４消費税区分]
 ,[S].[課税対象外2税抜請求金額]                         AS [税区分４今回請求金額（税抜）]
 ,CASE
    WHEN [S].[課税対象外2税抜請求金額] <> {$_(OnOff::OFF)} THEN '-'
    ELSE ''
  END                                                   AS [税区分４消費税額]
 ,[S].[課税対象外2税抜請求金額]                         AS [税区分４今回請求金額（税込）]

 ,ISNULL([P税区分５消費税区分].[ﾊﾟﾗﾒｰﾀ5], '')           AS [税区分５消費税区分]
 ,[S].[課税対象外3税抜請求金額]                         AS [税区分５今回請求金額（税抜）]
 ,CASE
    WHEN [S].[課税対象外3税抜請求金額] <> {$_(OnOff::OFF)} THEN '-'
    ELSE ''
  END                                                   AS [税区分５消費税額]
 ,[S].[課税対象外3税抜請求金額]                         AS [税区分５今回請求金額（税込）]

 ,(
     [S].[軽減税率税抜請求金額] + [S].[軽減税率消費税額]   -- [税区分１今回請求金額（税込）]
   + [S].[標準税率税抜請求金額] + [S].[標準税率消費税額]   -- [税区分２今回請求金額（税込）]
   + [S].[課税対象外1税抜請求金額]                         -- [税区分３今回請求金額（税込）]
   + [S].[課税対象外2税抜請求金額]                         -- [税区分４今回請求金額（税込）]
   + [S].[課税対象外3税抜請求金額]                         -- [税区分５今回請求金額（税込）]
  )                                                     AS [今回請求金額（税込）合計]

 ,CASE
    WHEN [S].[請求書備考] IS NULL THEN [M].[請求書備考]
    ELSE [S].[請求書備考]
  END   AS [備考]
,CASE
    WHEN [S].[請求書文言] IS NULL THEN [M].[請求書文言]
    ELSE [S].[請求書文言]
  END   AS [請求書文言]
 ,[S].[添付資料１名称]
 ,[S].[添付資料２名称]
 ,[S].[添付資料３名称]
 ,[S].[添付資料４名称]
 ,[S].[添付資料５名称]
 ,[S].[添付ﾌｧｲﾙUUID1]
 ,[S].[添付ﾌｧｲﾙUUID2]
 ,[S].[添付ﾌｧｲﾙUUID3]
 ,[S].[添付ﾌｧｲﾙUUID4]
 ,[S].[添付ﾌｧｲﾙUUID5]
 ,[S].[受取先添付資料１名称]
 ,[S].[受取先添付資料２名称]
 ,[S].[受取先添付資料３名称]
 ,[S].[受取先添付資料４名称]
 ,[S].[受取先添付資料５名称]
 ,[S].[受取先添付ﾌｧｲﾙUUID1]
 ,[S].[受取先添付ﾌｧｲﾙUUID2]
 ,[S].[受取先添付ﾌｧｲﾙUUID3]
 ,[S].[受取先添付ﾌｧｲﾙUUID4]
 ,[S].[受取先添付ﾌｧｲﾙUUID5]
 ,CASE
    WHEN [S].[発行ｽﾃｰﾀｽ] IN ({$_(HakkoStatus::UNTREATED)}, {$_(HakkoStatus::APPROVAL)}, {$_(HakkoStatus::APPROVED)}, {$_(HakkoStatus::SEND_BACK)}) AND [S].[受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} AND [S].[最新ﾌﾗｸﾞ] = {$_(OnOff::ON)} THEN '押下可'
    ELSE ''
  END                                                   AS [資料添付ボタン]

FROM
  W_SEIKYU AS S
  LEFT JOIN [T_請求印刷鑑摘要] AS [P]
    ON [S].[利用者区分] = [P].[利用者区分]
      AND [S].[階層1CD] = [P].[階層1CD]
      AND [S].[請求書番号] = [P].[請求書番号]
      AND [S].改訂番号 = [P].[改訂番号]
  LEFT JOIN [M_請求書発行基本設定] AS [M]
    ON [S].[利用者区分]    = [M].[利用者区分]
      AND [S].[階層1CD]    = [M].[階層1CD]
      AND [S].[請求書書式] = [M].[請求書書式]

  LEFT JOIN [M_請求書発行個別設定] AS [K]
    ON [S].[利用者区分]          = [K].[利用者区分]
      And [S].[階層1CD]          = [K].[階層1CD]
      And [S].[請求書書式]       = [K].[請求書書式]
      And [S].[受取先利用者区分] = [K].[受取利用者区分]
      And [S].[受取先階層1CD]    = [K].[受取階層1CD]

  LEFT JOIN [VM_請求階層] AS [VM1]
    ON [S].[利用者区分] = [VM1].[利用者区分]
      AND [S].[階層1CD] = [VM1].[階層1CD]
      AND [S].[階層2CD] = [VM1].[階層2CD]
      AND [S].[階層3CD] = [VM1].[階層3CD]

  LEFT JOIN [VM_請求階層] AS [VM2]
    ON [S].[受取先利用者区分] = [VM2].[利用者区分]
      AND [S].[受取先階層1CD] = [VM2].[階層1CD]
      AND [S].[受取先階層2CD] = [VM2].[階層2CD]
      AND [S].[受取先階層3CD] = [VM2].[階層3CD]

  LEFT JOIN W_SEIKYU_TAX_UNIT AS [P消費税計算単位]
    ON [P消費税計算単位].[抽出CD] = [S].[消費税計算単位]

  LEFT JOIN W_ZEI_SB AS [P口座種別1]
    ON [P口座種別1].[抽出CD] = [S].[発行元振込先口座種別]

  LEFT JOIN W_ZEI_SB AS [P口座種別2]
    ON [P口座種別2].[抽出CD] = [VM1].[口座種別]

  LEFT JOIN W_NYUKIN_HOHO AS [P入金方法1]
    ON [P入金方法1].[抽出CD] = [S].[入金方法区分]

  LEFT JOIN W_NYUKIN_HOHO AS [P入金方法2]
    ON [P入金方法2].[抽出CD] = [K].[入金方法]

  LEFT JOIN W_ZEI_KB AS [P税区分１消費税区分]
    ON [P税区分１消費税区分].[ﾊﾟﾗﾒｰﾀ1] = '1'

  LEFT JOIN W_ZEI_KB AS [P税区分２消費税区分]
    ON [P税区分２消費税区分].[ﾊﾟﾗﾒｰﾀ1] = '2'

  LEFT JOIN W_ZEI_KB AS [P税区分３消費税区分]
    ON [P税区分３消費税区分].[ﾊﾟﾗﾒｰﾀ1] = CONVERT(nvarchar, [S].[課税対象外1消費税区分])

  LEFT JOIN W_ZEI_KB AS [P税区分４消費税区分]
    ON [P税区分４消費税区分].[ﾊﾟﾗﾒｰﾀ1] = CONVERT(nvarchar, [S].[課税対象外2消費税区分])

  LEFT JOIN W_ZEI_KB AS [P税区分５消費税区分]
    ON [P税区分５消費税区分].[ﾊﾟﾗﾒｰﾀ1] = CONVERT(nvarchar, [S].[課税対象外3消費税区分])
WHERE
  1 = 1 

SQL;

        //改訂番号がある
        if(!empty($arrPostParams['hid_kaitei_no']))
        {
            $strSql .= <<<SQL
  AND [S].[改訂番号] = :kaiteiNo 

SQL;
        }
        else
        {
            $strSql .= <<<SQL
  AND [S].[最新ﾌﾗｸﾞ] = {$_(OnOff::ON)}

SQL;
        }

        $strSql .= <<<SQL
ORDER BY [P].[行番号] ASC 

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        if(!empty($arrPostParams['hid_kaitei_no']))
        {
            $objStmt->bindIntValue('kaiteiNo', $arrPostParams['hid_kaitei_no']);
        }

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * 請求鑑書情報リスト部取得
     *
     * @param array  $arrPostParams リクエスト配列
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     */
    public function selectSeikyuKagamiList(array $arrPostParams, PagingItem $objPagingData): PagingItem
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //必要なパラメータが無ければページング情報をそのまま返す
        if(!isset($arrPostParams['hid_seikyusyo_no'])) return $objPagingData;

        $intKara = 0; 
        $intKaiso1 = 1; 
        $intKaiso2 = 2; 
        $intKaiso3 = 3; 
        $intDenpyo = 4; 
        $intSyukei = 9; 

        //請求鑑書一覧情報取得
        $strSql = <<<SQL
SELECT
  [P].[ﾚｺｰﾄﾞ区分]                                       AS [ﾚｺｰﾄﾞ区分]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}) THEN ISNULL(CONVERT(nvarchar, [P].[摘要CD]), '')
    ELSE ''
  END                                                   AS [摘要集計１階層CD]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}) THEN ISNULL([P].[摘要名], '')
    ELSE ''
  END                                                   AS [摘要集計１階層名称]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intKaiso3}                  THEN ISNULL(CONVERT(nvarchar, [P].[摘要CD]), '')
    ELSE ''
  END                                                   AS [摘要集計２階層CD（１段ネスト）]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intKaiso3}                  THEN ISNULL([P].[摘要名], '')
    ELSE ''
  END                                                   AS [摘要集計２階層名称（１段ネスト）]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intDenpyo}                  THEN ISNULL(FORMAT([P].[伝票日付], '####/##/##'), '')
    ELSE ''
  END                                                   AS [伝票日付]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intDenpyo}                  THEN ISNULL([P].[伝票番号], '')
    ELSE ''
  END                                                   AS [伝票番号]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intSyukei}                  THEN ISNULL([P].[集計ﾀｲﾄﾙ], '')
    ELSE ''
  END                                                   AS [合計タイトル]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}, {$intKaiso3}, {$intDenpyo}, {$intSyukei}) AND [P].[軽減税率対象金額] IS NOT NULL THEN CONVERT(nvarchar, [P].[軽減税率対象金額])
    ELSE ''
  END                                                   AS [軽減税率対象金額]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}, {$intKaiso3}, {$intDenpyo}, {$intSyukei}) AND [P].[標準税率対象金額] IS NOT NULL THEN CONVERT(nvarchar, [P].[標準税率対象金額])
    ELSE ''
  END                                                   AS [標準税率対象金額]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}, {$intKaiso3}, {$intDenpyo}, {$intSyukei}) AND [P].[課税対象外金額] IS NOT NULL THEN CONVERT(nvarchar, [P].[課税対象外金額])
    ELSE ''
  END                                                   AS [課税対象外対象金額]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}, {$intKaiso3}, {$intDenpyo}, {$intSyukei}) AND [P].[合計金額] IS NOT NULL THEN CONVERT(nvarchar, [P].[合計金額])
    ELSE ''
  END                                                   AS [金額（税抜）]

FROM [T_請求] AS [S]

  INNER JOIN [T_請求印刷鑑摘要] AS [P]
    ON [S].[利用者区分] = [P].[利用者区分]
      AND [S].[階層1CD] = [P].[階層1CD]
      AND [S].[請求書番号] = [P].[請求書番号]
      AND [S].改訂番号 = [P].[改訂番号]

WHERE [S].[利用者区分] = :logonUserType
  AND [S].[階層1CD]    = :logonComCode
  AND [S].[請求書番号] = :seikyuNo 

SQL;

        //改訂番号がある
        if(!empty($arrPostParams['hid_kaitei_no']))
        {
            $strSql .= <<<SQL
  AND [S].[改訂番号] = :kaiteiNo 

SQL;
        }
        else
        {
            $strSql .= <<<SQL
  AND [S].[最新ﾌﾗｸﾞ] = {$_(OnOff::ON)}

SQL;
        }

        $strSql .= <<<SQL
ORDER BY [P].[行番号] ASC 

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        if(!empty($arrPostParams['hid_kaitei_no']))
        {
            $objStmt->bindIntValue('kaiteiNo', $arrPostParams['hid_kaitei_no']);
        }

        //データ取得
        return $objStmt->selectPageDataForVariable($objPagingData);
    }


    /**
     * ログオンユーザ承認ユーザチェック
     *
     * @param array $arrPostParams リクエスト配列
     * @return bool true/承認ﾕｰｻﾞ
     */
    public function chkShouninUser(array $arrPostParams): bool
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //請求番号が無ければfalseを返す
        if(!isset($arrPostParams['hid_seikyusyo_no'])) return false;

        $intHakko = 1; 

        $strSql = <<<SQL
SELECT *
FROM [T_承認ﾌﾛｰ]
WHERE [利用者区分] = :logonUserType
  AND [階層1CD]    = :logonComCode1
  AND [請求書番号] = :seikyuNo
  AND [種別]       = {$intHakko}
  And [最新ﾌﾗｸﾞ]   = {$_(OnOff::ON)}
  And [承認階層1CD] = :logonComCode2
  And [承認ﾕｰｻﾞID] = :logonUserId 

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザでユーザID
        $objStmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode1', $this->getAspitSession()->workComCode());
        $objStmt->bindIntValue('logonComCode2', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);

        //データ取得
        $arrShoninRoot = $objStmt->selectArrayData();

        //データがあればtrue
        if(count($arrShoninRoot)) return true;
        //なければfalse
        return false;
    }

    /**
     * 現在の承認ユーザの次の承認ユーザを返す
     *
     * @param array $arrPostParams リクエスト配列
     * @return array  [0 => 次のNo, 1 => 承認階層1CD（企業CD）, 2 => 承認階層2CD（利用者区分）, 3 => 承認ﾕｰｻﾞID]
     */
    public function nextShouninUser(array $arrPostParams): array
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //必要なパラメータが無ければnullを返す
        if(!isset($arrPostParams['hid_seikyusyo_no'])) return null;

        $intHakko = 1; 

        $strSql = <<<SQL
SELECT *
FROM [T_承認ﾌﾛｰ]
WHERE [利用者区分] = :logonUserType
  AND [階層1CD]    = :logonComCode
  AND [請求書番号] = :seikyuNo
  AND [種別]       = {$intHakko}
  And [最新ﾌﾗｸﾞ]   = {$_(OnOff::ON)}

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);

        //データ取得
        $arrShoninRoot = $objStmt->selectArrayData();

        //次の承認ユーザを探す
        $bolHit = false;
        for($i = 1; $i <= 5; $i++)
        {
            $strUserID = "ﾕｰｻﾞID_" . $i;
            $strKaisou1CD = "階層1CD_" . $i;
            $strKaisou2CD = "階層2CD_" . $i;
            if($bolHit) return [$i, (int)$arrShoninRoot[0][$strKaisou1CD], (int)$arrShoninRoot[0][$strKaisou2CD], (string)$arrShoninRoot[0][$strUserID]];
            if(
                   $arrShoninRoot[0]['承認ﾕｰｻﾞID'] === $arrShoninRoot[0][$strUserID]
                && $arrShoninRoot[0]['承認階層1CD'] === $arrShoninRoot[0][$strKaisou1CD]
                && $arrShoninRoot[0]['承認階層2CD'] === $arrShoninRoot[0][$strKaisou2CD]
            ) $bolHit = true;
        }

        if($bolHit) return [6, 0, 0, 0];
        else        return [0, 0, 0, 0];
    }

    /**
     * 承認ルート一覧取得
     *
     * @param string $strSeikyuNo 請求書番号
     * @return array 取得データ
     */
    public function selectShoninRoot(string $strSeikyuNo = ""): array
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //請求番号が無ければNULLを返す
        if(empty($strSeikyuNo)) return null;

        $intHakko = 1; 
        $intUntre = 0; 
        $intApp   = 1;
        $intBack  = 2; 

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
    WHEN [A].[ｱｸｼｮﾝ_1] = {$intApp}  THEN '承認'
    WHEN [A].[ｱｸｼｮﾝ_1] = {$intBack} THEN '差戻'
    ELSE ''
  END                        AS [状態_1]
 ,ISNULL([A].[承認ﾒｯｾｰｼﾞ_1], '') AS [コメント_1]
 ,ISNULL([A].[ﾕｰｻﾞID_2], '') AS [承認担当者ID_2]
 ,ISNULL([U2].[ﾕｰｻﾞ名], '')  AS [承認担当者名_2]
 ,CASE
    WHEN [A].[ｱｸｼｮﾝ_2] = {$intApp}  THEN '承認'
    WHEN [A].[ｱｸｼｮﾝ_2] = {$intBack} THEN '差戻'
    ELSE ''
  END                        AS [状態_2]
 ,ISNULL([A].[承認ﾒｯｾｰｼﾞ_2], '') AS [コメント_2]
 ,ISNULL([A].[ﾕｰｻﾞID_3], '') AS [承認担当者ID_3]
 ,ISNULL([U3].[ﾕｰｻﾞ名], '')  AS [承認担当者名_3]
 ,CASE
    WHEN [A].[ｱｸｼｮﾝ_3] = {$intApp}  THEN '承認'
    WHEN [A].[ｱｸｼｮﾝ_3] = {$intBack} THEN '差戻'
    ELSE ''
  END                        AS [状態_3]
 ,ISNULL([A].[承認ﾒｯｾｰｼﾞ_3], '') AS [コメント_3]
 ,ISNULL([A].[ﾕｰｻﾞID_4], '') AS [承認担当者ID_4]
 ,ISNULL([U4].[ﾕｰｻﾞ名], '')  AS [承認担当者名_4]
 ,CASE
    WHEN [A].[ｱｸｼｮﾝ_4] = {$intApp}  THEN '承認'
    WHEN [A].[ｱｸｼｮﾝ_4] = {$intBack} THEN '差戻'
    ELSE ''
  END                        AS [状態_4]
 ,ISNULL([A].[承認ﾒｯｾｰｼﾞ_4], '') AS [コメント_4]
 ,ISNULL([A].[ﾕｰｻﾞID_5], '') AS [承認担当者ID_5]
 ,ISNULL([U5].[ﾕｰｻﾞ名], '')  AS [承認担当者名_5]
 ,CASE
    WHEN [A].[ｱｸｼｮﾝ_5] = {$intApp}  THEN '承認'
    WHEN [A].[ｱｸｼｮﾝ_5] = {$intBack} THEN '差戻'
    ELSE ''
  END                        AS [状態_5]
 ,ISNULL([A].[承認ﾒｯｾｰｼﾞ_5], '') AS [コメント_5]

FROM [T_承認フロー] AS [A]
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

WHERE [A].[利用者区分] = :logonUserType
  AND [A].[階層1CD]    = :logonComCode
  AND [A].[請求書番号] = :seikyuNo
  AND [A].[種別]       = {$intHakko}

ORDER BY [A].[ﾘﾋﾞｼﾞｮﾝ] ASC 

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $strSeikyuNo);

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
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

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
     * 承認
     *
     * @param array $arrPostParams リクエスト配列
     * @return bool true/失敗、false/成功
     */
    public function shounin(array $arrPostParams): bool
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //必要なパラメータが無ければエラー
        if(
              !isset($arrPostParams['txt_shonin_comment'])
            || !isset($arrPostParams['hid_seikyusyo_no'])
            || !isset($arrPostParams['hid_kaitei_no'])
        ) return true;

        //承認ﾕｰｻﾞチェックでなければエラー
        if(!$this->chkShouninUser($arrPostParams)) return true;

        //次のユーザチェック
        $arrNextShouninUser = $this->nextShouninUser($arrPostParams);

        //次のNoが0ならエラー
        if(empty($arrNextShouninUser[0])) return true;

        //ユーザIDがあれば、承認とコメント、次のユーザをセット
        //現在No
        $intNowNo = $arrNextShouninUser[0] - 1;

        //発行ｽﾃｰﾀｽ　次のユーザIDが空なら2:最終
        $intStatus = 1;
        if(empty($arrNextShouninUser[3])) $intStatus = 2;

        //次のユーザがありパラメータが無ければエラー
        if($intStatus === 1)
        {
            if(
                  !isset($arrPostParams['hid_goseikyu_kingaku'])
                || !isset($arrPostParams['hid_zenkai_goseikyu'])
                || !isset($arrPostParams['hid_zenkai_gonyukin'])
                || !isset($arrPostParams['hid_tyosei_kingaku'])
                || !isset($arrPostParams['hid_kurikoshi_kingaku'])
                || !isset($arrPostParams['hid_sonota1'])
                || !isset($arrPostParams['hid_sonota2'])
                || !isset($arrPostParams['hid_sonota3'])
                || !isset($arrPostParams['hid_sonota4'])
                || !isset($arrPostParams['hid_sonota5'])
                || !isset($arrPostParams['hid_sonota6'])
                || !isset($arrPostParams['hid_biko'])
            ) return true;
        }

        //トランザクション 
        $this->conn->beginTransaction(); 

        $intHakko = 1;

        //SQL構築
        $strSql = <<<SQL
UPDATE [T_承認ﾌﾛｰ]
SET
   [承認ﾒｯｾｰｼﾞ_{$intNowNo}]  = :txt_shonin_comment
  ,[ｱｸｼｮﾝ_{$intNowNo}] = 1
  ,[承認階層1CD] = :shoninkaiso1CD
  ,[承認階層2CD] = :shoninkaiso2CD
  ,[承認ﾕｰｻﾞID]  = :shoninuserID
  ,[更新ﾕｰｻﾞID]  = :updateUser
  ,[更新日時]    = getDate()
WHERE [請求書番号] = :seikyusho_no
  AND [種別]       = {$intHakko}
  And [最新ﾌﾗｸﾞ]   = {$_(OnOff::ON)}

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //項目
        $objStmt->bindStrValue('txt_shonin_comment',  $arrPostParams['txt_shonin_comment']);
        $objStmt->bindIntValue('shoninkaiso1CD', (int)$arrNextShouninUser[1]);
        $objStmt->bindIntValue('shoninkaiso2CD', (int)$arrNextShouninUser[2]);
        $objStmt->bindStrValue('shoninuserID'  , $arrNextShouninUser[3]);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //WHERE項目
        $objStmt->bindStrValue('seikyusho_no', $arrPostParams['hid_seikyusyo_no']);

        //UPDATE実行　エラーなら返す
        if(!$objStmt->executeSql()) 
        {
            $this->conn->rollBack();
            return true;
        }

        $objStmt = null;

        //SQL構築
        $strSql = <<<SQL
UPDATE [T_請求]
SET
   [発行ｽﾃｰﾀｽ]    = :intStatus 

SQL;
        //次のユーザがあるなら項目追加
        if($intStatus === 1)
        {
            $strSql .= <<<SQL
  ,[請求金額]     = :hid_goseikyu_kingaku
  ,[前回請求金額] = :hid_zenkai_goseikyu
  ,[前回入金額]   = :hid_zenkai_gonyukin
  ,[調整金額]     = :hid_tyosei_kingaku
  ,[差引繰越金額] = :hid_kurikoshi_kingaku
  ,[その他金額1]  = :hid_sonota1
  ,[その他金額2]  = :hid_sonota2
  ,[その他金額3]  = :hid_sonota3
  ,[その他金額4]  = :hid_sonota4
  ,[その他金額5]  = :hid_sonota5
  ,[その他金額6]  = :hid_sonota6
  ,[請求書備考]   = :hid_biko

SQL;
        }
        $strSql .= <<<SQL
  ,[更新ﾕｰｻﾞID]   = :updateUser
  ,[更新日時]     = getDate()
WHERE [利用者区分] = :logonUserType
  AND [階層1CD]    = :logonComCode
  AND [請求書番号] = :seikyuNo
  AND [改訂番号]   = :kaiteiNo 

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //項目
        $objStmt->bindIntValue('intStatus',   $intStatus);

        //次のユーザがあるなら項目追加
        if($intStatus === 1)
        {
            $objStmt->bindIntValue('hid_goseikyu_kingaku',   $arrPostParams['hid_goseikyu_kingaku']);
            $objStmt->bindIntValue('hid_zenkai_goseikyu',    $arrPostParams['hid_zenkai_goseikyu']);
            $objStmt->bindIntValue('hid_zenkai_gonyukin',    $arrPostParams['hid_zenkai_gonyukin']);
            $objStmt->bindIntValue('hid_tyosei_kingaku',     $arrPostParams['hid_tyosei_kingaku']);
            $objStmt->bindIntValue('hid_kurikoshi_kingaku',  $arrPostParams['hid_kurikoshi_kingaku']);
            $objStmt->bindIntValue('hid_sonota1',            (int)$arrPostParams['hid_sonota1']);
            $objStmt->bindIntValue('hid_sonota2',            (int)$arrPostParams['hid_sonota2']);
            $objStmt->bindIntValue('hid_sonota3',            (int)$arrPostParams['hid_sonota3']);
            $objStmt->bindIntValue('hid_sonota4',            (int)$arrPostParams['hid_sonota4']);
            $objStmt->bindIntValue('hid_sonota5',            (int)$arrPostParams['hid_sonota5']);
            $objStmt->bindIntValue('hid_sonota6',            (int)$arrPostParams['hid_sonota6']);
            $objStmt->bindStrValue('hid_biko',               $arrPostParams['hid_biko']);
        }
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo', $arrPostParams['hid_kaitei_no']);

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
     * 最新承認ﾌﾛｰリビジョン取得
     * @param array $arrPostParams リクエスト配列
     * @return int リビジョン
     */
    public function getNowShouninflowRevision(array $arrPostParams): int
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //請求番号が無ければNULLを返す
        if(!isset($arrPostParams['hid_seikyusyo_no'])) return null;

        $intHakko = 1;

        //現在のリビジョンを取得
        $strSql = <<<SQL
SELECT [ﾘﾋﾞｼﾞｮﾝ]
FROM [T_承認ﾌﾛｰ]
WHERE [請求書番号] = :seikyusho_no
  AND [種別]       = {$intHakko}
  And [最新ﾌﾗｸﾞ]   = {$_(OnOff::ON)}

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //WHERE項目
        $objStmt->bindStrValue('seikyusho_no', $arrPostParams['hid_seikyusyo_no']);
        //データ取得
        $arrData = $objStmt->selectArrayData();

        //リビジョン
        return (int)$arrData[0]['ﾘﾋﾞｼﾞｮﾝ'];

    }

    /**
     * 差戻
     *
     * @param array $arrPostParams リクエスト配列
     * @return bool true/失敗、false/成功
     */
    public function sashimodoshi(array $arrPostParams): bool
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //必要なパラメータが無ければエラー
        if(
              !isset($arrPostParams['txt_shonin_comment'])
            || !isset($arrPostParams['hid_seikyusyo_no'])
        ) return true;

        $intHakko = 1;
        $intUntre = 0;
        $intApp = 1; 
        $intBack = 2; 

        //承認ﾕｰｻﾞチェックでなければエラー
        if(!$this->chkShouninUser($arrPostParams)) return true;

        //次のユーザチェック
        $arrNextShouninUser = $this->nextShouninUser($arrPostParams);

        //次のNoが0ならエラー
        if(empty($arrNextShouninUser[0])) return true;

        //ユーザIDがあれば、承認とコメント、次のユーザをセット
        //現在No
        $intNowNo = $arrNextShouninUser[0] - 1;

        //現在のリビジョンを取得
        $intRevision = $this->getNowShouninflowRevision($arrPostParams);
        if($intRevision === null) 
        {
            $this->conn->rollBack();
            return true;
        }

        //トランザクション 
        $this->conn->beginTransaction(); 

        //現在リビジョン更新
        $strSql = <<<SQL
UPDATE [T_承認ﾌﾛｰ]
SET
   [最新ﾌﾗｸﾞ] = {$_(OnOff::OFF)}
  ,[承認ﾒｯｾｰｼﾞ_{$intNowNo}]  = :txt_shonin_comment
  ,[ｱｸｼｮﾝ_{$intNowNo}] = {$intBack}
  ,[更新ﾕｰｻﾞID]  = :updateUser
  ,[更新日時]    = getDate()
WHERE [請求書番号] = :seikyusho_no
  AND [種別]       = {$intHakko}
  And [最新ﾌﾗｸﾞ]   = {$_(OnOff::ON)}

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //項目
        $objStmt->bindStrValue('txt_shonin_comment',  $arrPostParams['txt_shonin_comment']);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //WHERE項目
        $objStmt->bindStrValue('seikyusho_no', $arrPostParams['hid_seikyusyo_no']);


        //UPDATE実行　エラーなら返す
        if(!$objStmt->executeSql()) 
        {
            $this->conn->rollBack();
            return true;
        }

        //新リビジョン登録
        $strSql = <<<SQL
INSERT INTO [dbo].[T_承認ﾌﾛｰ] (
  [請求書番号],[種別],[ﾘﾋﾞｼﾞｮﾝ],[階層1CD],[利用者区分],[最新ﾌﾗｸﾞ]
 ,[ﾕｰｻﾞID_1],[階層1CD_1],[階層2CD_1],[承認ﾒｯｾｰｼﾞ_1],[ｱｸｼｮﾝ_1]
 ,[ﾕｰｻﾞID_2],[階層1CD_2],[階層2CD_2],[承認ﾒｯｾｰｼﾞ_2],[ｱｸｼｮﾝ_2]
 ,[ﾕｰｻﾞID_3],[階層1CD_3],[階層2CD_3],[承認ﾒｯｾｰｼﾞ_3],[ｱｸｼｮﾝ_3]
 ,[ﾕｰｻﾞID_4],[階層1CD_4],[階層2CD_4],[承認ﾒｯｾｰｼﾞ_4],[ｱｸｼｮﾝ_4]
 ,[ﾕｰｻﾞID_5],[階層1CD_5],[階層2CD_5],[承認ﾒｯｾｰｼﾞ_5],[ｱｸｼｮﾝ_5]
 ,[承認ﾕｰｻﾞID],[承認階層1CD],[承認階層2CD],[登録ﾕｰｻﾞID],[登録日時],[更新ﾕｰｻﾞID],[更新日時]
)
SELECT
    [請求書番号]
  ,[種別]
  ,:newRevision
  ,[階層1CD]
  ,[利用者区分]
  ,{$_(OnOff::ON)}
  ,[ﾕｰｻﾞID_1]
  ,[階層1CD_1]
  ,[階層2CD_1]
  ,''
  ,{$intUntre}
  ,[ﾕｰｻﾞID_2]
  ,[階層1CD_2]
  ,[階層2CD_2]
  ,NULL
  ,NULL
  ,[ﾕｰｻﾞID_3]
  ,[階層1CD_3]
  ,[階層2CD_3]
  ,NULL
  ,NULL
  ,[ﾕｰｻﾞID_4]
  ,[階層1CD_4]
  ,[階層2CD_4]
  ,NULL
  ,NULL
  ,[ﾕｰｻﾞID_5]
  ,[階層1CD_5]
  ,[階層2CD_5]
  ,NULL
  ,NULL
  ,[ﾕｰｻﾞID_1]
  ,[階層1CD_1]
  ,[階層2CD_1]
  ,:insertUser
  ,GetDate()
  ,:updateUser
  ,GetDate()
FROM [T_承認ﾌﾛｰ]
WHERE [請求書番号] = :seikyusho_no
  AND [種別]       = {$intHakko}
  And [ﾘﾋﾞｼﾞｮﾝ]    = :nowRevision 

SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //項目
        $objStmt->bindIntValue('newRevision', $intRevision + 1);
        $objStmt->bindIntValue('nowRevision', $intRevision);
        //登録更新ﾕｰｻﾞID
        $objStmt->bindStrValue('insertUser', $this->getAspitSession()->logonUserId());
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //WHERE項目
        $objStmt->bindStrValue('seikyusho_no', $arrPostParams['hid_seikyusyo_no']);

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
   [発行ｽﾃｰﾀｽ]    = {$_(HakkoStatus::SEND_BACK)}
  ,[更新ﾕｰｻﾞID]   = :updateUser
  ,[更新日時]     = getDate()
WHERE [利用者区分] = :logonUserType
  AND [階層1CD]    = :logonComCode
  AND [請求書番号] = :seikyuNo
  AND [改訂番号]   = :kaiteiNo 

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo', $arrPostParams['hid_kaitei_no']);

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
     * 承認担当者登録・更新
     *
     * @param array $arrPostParams リクエスト配列
     * @return bool true/失敗、false/成功
     */
    public function shouninTantouEntry(array $arrPostParams): bool
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        if(
            //必要なﾊﾟﾗﾒｰﾀがなければエラー
            empty($arrPostParams['hid_tantosha_henko_no'])
            || empty($arrPostParams['hid_tantosha_henko_id'])
            //承認ﾌﾛｰIDが、空でなく、カンマ区切りで5項目でなければエラー
            || (!empty($arrPostParams['hid_shoninflow_id']) && count(explode(",", $arrPostParams['hid_shoninflow_id'])) != 5)
            //担当者変更IDが、カンマ区切りで3項目でなければエラー
            || count(explode(",", $arrPostParams['hid_tantosha_henko_id'])) != 3
        ) return true;

        $intHakko = 1;
        $intUntre = 0;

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
 ,{$intHakko}
 ,1
 ,:kaiso1CD
 ,:riyoshaKbn
 ,{$_(OnOff::ON)}
 ,:userID_n
 ,:kaiso1CD_n
 ,:kaiso2CD_n
 ,''
 ,{$intUntre}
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
  [ﾕｰｻﾞID_{$arrPostParams['hid_tantosha_henko_no']}]   = :userID_n
  ,[階層1CD_{$arrPostParams['hid_tantosha_henko_no']}] = :kaiso1CD_n
  ,[階層2CD_{$arrPostParams['hid_tantosha_henko_no']}] = :kaiso2CD_n
  ,[ｱｸｼｮﾝ_{$arrPostParams['hid_tantosha_henko_no']}]   = {$intUntre}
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
            $objStmt->bindIntValue('kaiso1CD_n', $this->getAspitSession()->workComCode());
            $objStmt->bindIntValue('kaiso2CD_n', $this->getAspitSession()->workBrcCode());
            $objStmt->bindIntValue('shoninkaiso1CD', $strComCd);
            $objStmt->bindIntValue('shoninkaiso2CD', $strTenpoCd);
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
     * 請求書公開
     *
     * @param array $arrPostParams リクエスト配列
     * @return bool true/失敗、false/成功
     */
    public function seikyushoKoukai(array $arrPostParams): bool
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //必要なパラメータが無ければエラー
        if(
               !isset($arrPostParams['hid_nyuryoku_kbn'])
            || !isset($arrPostParams['hid_seikyusyo_no'])
            || !isset($arrPostParams['hid_kaitei_no'])

            || !isset($arrPostParams['hid_goseikyu_kingaku'])
            || !isset($arrPostParams['hid_zenkai_goseikyu'])
            || !isset($arrPostParams['hid_zenkai_gonyukin'])
            || !isset($arrPostParams['hid_tyosei_kingaku'])
            || !isset($arrPostParams['hid_kurikoshi_kingaku'])
            || !isset($arrPostParams['hid_sonota1'])
            || !isset($arrPostParams['hid_sonota2'])
            || !isset($arrPostParams['hid_sonota3'])
            || !isset($arrPostParams['hid_sonota4'])
            || !isset($arrPostParams['hid_sonota5'])
            || !isset($arrPostParams['hid_sonota6'])
            || !isset($arrPostParams['hid_biko'])
            || !isset($arrPostParams['hid_seikyu_mongon'])

            || (!empty($arrPostParams['hid_KoukaiDT']) && !isset($arrPostParams['hid_KoukaiDT']))
            || !isset($arrPostParams['hid_release_message'])

            || (
                $arrPostParams['hid_nyuryoku_kbn'] != '2' 
                && !isset($arrPostParams['hid_uketori_kigyomei'])
                && !isset($arrPostParams['hid_uketori_tenpomei'])
                && !isset($arrPostParams['hid_uketori_bumonmei'])
                && !isset($arrPostParams['hid_nyukin_houhou_kbn'])
                && !isset($arrPostParams['hid_nyukin_houhou'])
            )

            || !isset($arrPostParams['hid_sonota1_title'])
            || !isset($arrPostParams['hid_sonota2_title'])
            || !isset($arrPostParams['hid_sonota3_title'])
            || !isset($arrPostParams['hid_sonota4_title'])
            || !isset($arrPostParams['hid_sonota5_title'])
            || !isset($arrPostParams['hid_sonota6_title'])
            || !isset($arrPostParams['hid_nyukin_kigen_title'])
            || !isset($arrPostParams['hid_goseikyu_kingaku_title'])
            || !isset($arrPostParams['hid_zenkai_goseikyu_title'])
            || !isset($arrPostParams['hid_zenkai_gonyukin_title'])
            || !isset($arrPostParams['hid_tyosei_kingaku_title'])
            || !isset($arrPostParams['hid_kurikoshi_kingaku_title'])

        ) return true;

        //トランザクション 
        $this->conn->beginTransaction(); 

        //SQL構築
        $strSql = <<<SQL
UPDATE [T_請求]
SET
  [発行ｽﾃｰﾀｽ]              = {$_(HakkoStatus::RELEASE_WAIT)}
 ,[請求金額]               = :hid_goseikyu_kingaku
 ,[前回請求金額]           = :hid_zenkai_goseikyu
 ,[前回入金額]             = :hid_zenkai_gonyukin
 ,[調整金額]               = :hid_tyosei_kingaku
 ,[差引繰越金額]           = :hid_kurikoshi_kingaku
 ,[その他金額1]            = :hid_sonota1
 ,[その他金額2]            = :hid_sonota2
 ,[その他金額3]            = :hid_sonota3
 ,[その他金額4]            = :hid_sonota4
 ,[その他金額5]            = :hid_sonota5
 ,[その他金額6]            = :hid_sonota6 
 ,[請求書備考]             = :hid_biko
 ,[請求書文言]             = :hid_seikyu_mongon

SQL;
        if(empty($arrPostParams['hid_KoukaiDT']))
        {
            $strSql .= <<<SQL
 ,[公開日時]               = GetDate() 

SQL;
        }
        else
        {
            $strSql .= <<<SQL
 ,[公開日時]               = :hid_KoukaiDT 

SQL;
        }

        $strSql .= <<<SQL
 ,[公開ｺﾒﾝﾄ]               = :hid_release_message
 ,[発行元階層1名称]        = [T1].[VM1階層1名称]
 ,[発行元階層2名称]        = [T1].[VM1階層2名称]
 ,[発行元階層3名称]        = [T1].[VM1階層3名称]
 ,[発行元郵便番号]         = [T1].[VM1郵便番号]
 ,[発行元住所1]            = [T1].[VM1住所１]
 ,[発行元住所2]            = [T1].[VM1住所２]
 ,[発行元電話番号]         = [T1].[VM1電話番号]
 ,[発行元ﾒｰﾙｱﾄﾞﾚｽ]         = [T1].[ﾒｰﾙｱﾄﾞﾚｽ1]
 ,[発行元登録番号]         = [T1].[登録番号]
 ,[発行元担当者名]         = [T1].[VM1担当者名] 

SQL;
        if($arrPostParams['hid_nyuryoku_kbn'] != '2')
        {
            $strSql .= <<<SQL
 ,[発行元振込先銀行ｺｰﾄﾞ]   = [T1].[銀行CD]
 ,[発行元振込先銀行名]     = [T1].[銀行名]
 ,[発行元振込先支店ｺｰﾄﾞ]   = [T1].[支店CD]
 ,[発行元振込先支店名]     = [T1].[支店名]
 ,[発行元振込先口座種別]   = [T1].[口座種別]
 ,[発行元振込先口座種別名] = [T1].[口座種別名]
 ,[発行元振込先口座番号]   = [T1].[口座番号]
 ,[発行元振込先口座名義]   = [T1].[口座名義] 

SQL;
        }

        $strSql .= <<<SQL
 ,[発行元ﾛｺﾞｲﾒｰｼﾞUUID]     = [T1].[ﾛｺﾞｲﾒｰｼﾞUUID]
 ,[発行元印鑑ｲﾒｰｼﾞUUID]    = [T1].[印鑑ｲﾒｰｼﾞUUID] 

SQL;
        if($arrPostParams['hid_nyuryoku_kbn'] != '2')
        {
            $strSql .= <<<SQL
 ,[受取先階層1名称]        = :hid_uketori_kigyomei
 ,[受取先階層2名称]        = :hid_uketori_tenpomei
 ,[受取先階層3名称]        = :hid_uketori_bumonmei
 ,[受取先敬称区分]         = [T1].[VM2請求書敬称]
 ,[受取先郵便番号]         = [T1].[VM2郵便番号]
 ,[受取先住所1]            = [T1].[VM2住所１]
 ,[受取先住所2]            = [T1].[VM2住所２]
 ,[受取先電話番号]         = [T1].[VM2電話番号]
 ,[入金方法区分]           = :hid_nyukin_houhou_kbn
 ,[入金方法区分名]         = :hid_nyukin_houhou 

SQL;
        }
        $strSql .= <<<SQL
 ,[入金期限ﾀｲﾄﾙ]           = :hid_nyukin_kigen_title
 ,[請求書金額ﾀｲﾄﾙ]         = :hid_goseikyu_kingaku_title
 ,[前回請求金額ﾀｲﾄﾙ]       = :hid_zenkai_goseikyu_title
 ,[前回入金額ﾀｲﾄﾙ]         = :hid_zenkai_gonyukin_title
 ,[調整金額ﾀｲﾄﾙ]           = :hid_tyosei_kingaku_title
 ,[差引繰越金額ﾀｲﾄﾙ]       = :hid_kurikoshi_kingaku_title
 ,[金額追加項目1]          = :hid_sonota1_title
 ,[金額追加項目2]          = :hid_sonota2_title
 ,[金額追加項目3]          = :hid_sonota3_title
 ,[金額追加項目4]          = :hid_sonota4_title
 ,[金額追加項目5]          = :hid_sonota5_title
 ,[金額追加項目6]          = :hid_sonota6_title
 ,[更新ﾕｰｻﾞID]             = :updateUser
 ,[更新日時]               = GetDate()
FROM (
  SELECT
     [VM1].[階層1名称]     AS [VM1階層1名称]
    ,[VM1].[階層2名称]     AS [VM1階層2名称]
    ,[VM1].[階層3名称]     AS [VM1階層3名称]
    ,[VM1].[郵便番号]      AS [VM1郵便番号]
    ,[VM1].[住所１]        AS [VM1住所１]
    ,[VM1].[住所２]        AS [VM1住所２]
    ,[VM1].[電話番号]      AS [VM1電話番号]
    ,[VM1].[担当者名]      AS [VM1担当者名]
    ,[VM1].[ﾒｰﾙｱﾄﾞﾚｽ1]     AS [ﾒｰﾙｱﾄﾞﾚｽ1]
    ,[MB].[登録番号]       AS [登録番号]
    ,[VM1].[銀行CD]        AS [銀行CD]
    ,[VM1].[銀行名]        AS [銀行名]
    ,[VM1].[銀行支店CD]    AS [支店CD]
    ,[VM1].[銀行支店名]    AS [支店名]
    ,[VM1].[口座種別]      AS [口座種別]
    ,[VM1].[口座種別名]    AS [口座種別名]
    ,[VM1].[口座番号]      AS [口座番号]
    ,[VM1].[口座名]        AS [口座名義]
    ,[VM1].[ﾛｺﾞｲﾒｰｼﾞUUID]  AS [ﾛｺﾞｲﾒｰｼﾞUUID]
    ,[VM1].[印鑑ｲﾒｰｼﾞUUID] AS [印鑑ｲﾒｰｼﾞUUID]
    ,[VM2].[階層1名称]     AS [VM2階層1名称]
    ,[VM2].[階層2名称]     AS [VM2階層2名称]
    ,[VM2].[階層3名称]     AS [VM2階層3名称]
    ,[MB].[請求書敬称]     AS [VM2請求書敬称]
    ,[VM2].[郵便番号]      AS [VM2郵便番号]
    ,[VM2].[住所１]        AS [VM2住所１]
    ,[VM2].[住所２]        AS [VM2住所２]
    ,[VM2].[電話番号]      AS [VM2電話番号]
  FROM [T_請求] As [S]
    LEFT JOIN [VM_請求階層] As [VM1]
      ON [S].[利用者区分] = [VM1].[利用者区分]
     And [S].[階層1CD]    = [VM1].[階層1CD]
     And [S].[階層2CD]    = [VM1].[階層2CD]
     And [S].[階層3CD]    = [VM1].[階層3CD]
    LEFT JOIN [VM_請求階層] As [VM2]
      ON [S].[受取先利用者区分] = [VM2].[利用者区分]
     And [S].[受取先階層1CD] = [VM2].[階層1CD]
     And [S].[受取先階層2CD] = [VM2].[階層2CD]
     And [S].[受取先階層3CD] = [VM2].[階層3CD]
    LEFT JOIN [M_請求書発行基本設定] As [MB]
      ON [S].[利用者区分] = [MB].[利用者区分]
     And [S].[階層1CD]    = [MB].[階層1CD]
     And [S].[請求書書式] = [MB].[請求書書式]
    LEFT JOIN [M_請求書発行個別設定] As [MK]
      ON [S].[利用者区分] = [MK].[利用者区分]
     And [S].[階層1CD]    = [MK].[階層1CD]
     And [S].[請求書書式] = [MK].[請求書書式]
     And [S].[受取先利用者区分] = [MK].[受取利用者区分]
     And [S].[階層1CD]    = [MK].[受取階層1CD]
  WHERE [S].[利用者区分] = :logonUserType2
    And [S].[階層1CD]    = :logonComCode2
    And [S].[請求書番号] = :seikyuNo2
    AND [S].[改訂番号]   = :kaiteiNo2
) AS [T1]
WHERE [利用者区分] = :logonUserType1
  AND [階層1CD]    = :logonComCode1
  AND [請求書番号] = :seikyuNo1
  AND [改訂番号]   = :kaiteiNo1 

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType1', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindIntValue('logonUserType2', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode1', $this->getAspitSession()->workComCode());
        $objStmt->bindIntValue('logonComCode2', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo1',    $arrPostParams['hid_seikyusyo_no']);
        $objStmt->bindStrValue('seikyuNo2',    $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo1', $arrPostParams['hid_kaitei_no']);
        $objStmt->bindIntValue('kaiteiNo2', $arrPostParams['hid_kaitei_no']);

        //項目
        $objStmt->bindIntValue('hid_goseikyu_kingaku',   $arrPostParams['hid_goseikyu_kingaku']);
        $objStmt->bindIntValue('hid_zenkai_goseikyu',    $arrPostParams['hid_zenkai_goseikyu']);
        $objStmt->bindIntValue('hid_zenkai_gonyukin',    $arrPostParams['hid_zenkai_gonyukin']);
        $objStmt->bindIntValue('hid_tyosei_kingaku',     $arrPostParams['hid_tyosei_kingaku']);
        $objStmt->bindIntValue('hid_kurikoshi_kingaku',  $arrPostParams['hid_kurikoshi_kingaku']);
        $objStmt->bindIntValue('hid_sonota1',            (int)$arrPostParams['hid_sonota1']);
        $objStmt->bindIntValue('hid_sonota2',            (int)$arrPostParams['hid_sonota2']);
        $objStmt->bindIntValue('hid_sonota3',            (int)$arrPostParams['hid_sonota3']);
        $objStmt->bindIntValue('hid_sonota4',            (int)$arrPostParams['hid_sonota4']);
        $objStmt->bindIntValue('hid_sonota5',            (int)$arrPostParams['hid_sonota5']);
        $objStmt->bindIntValue('hid_sonota6',            (int)$arrPostParams['hid_sonota6']);
        $objStmt->bindStrValue('hid_biko',               $arrPostParams['hid_biko']);
        $objStmt->bindStrValue('hid_seikyu_mongon',      $arrPostParams['hid_seikyu_mongon']);
        if(!empty($arrPostParams['hid_KoukaiDT']))
        {
            $objStmt->bindStrValue('hid_KoukaiDT',           $arrPostParams['hid_KoukaiDT']);
        }
        $objStmt->bindStrValue('hid_release_message',    $arrPostParams['hid_release_message']);

        if($arrPostParams['hid_nyuryoku_kbn'] != '2')
        {
            $objStmt->bindStrValue('hid_uketori_kigyomei',   $arrPostParams['hid_uketori_kigyomei']);
            $objStmt->bindStrValue('hid_uketori_tenpomei',   $arrPostParams['hid_uketori_tenpomei']);
            $objStmt->bindStrValue('hid_uketori_bumonmei',   $arrPostParams['hid_uketori_bumonmei']);
            $objStmt->bindIntValue('hid_nyukin_houhou_kbn',  (int)$arrPostParams['hid_nyukin_houhou_kbn']);
            $objStmt->bindStrValue('hid_nyukin_houhou',      $arrPostParams['hid_nyukin_houhou']);
        }

        $objStmt->bindStrValue('hid_nyukin_kigen_title',       $arrPostParams['hid_nyukin_kigen_title']);
        $objStmt->bindStrValue('hid_goseikyu_kingaku_title',   $arrPostParams['hid_goseikyu_kingaku_title']);
        $objStmt->bindStrValue('hid_zenkai_goseikyu_title',    $arrPostParams['hid_zenkai_goseikyu_title']);
        $objStmt->bindStrValue('hid_zenkai_gonyukin_title',    $arrPostParams['hid_zenkai_gonyukin_title']);
        $objStmt->bindStrValue('hid_tyosei_kingaku_title',     $arrPostParams['hid_tyosei_kingaku_title']);
        $objStmt->bindStrValue('hid_kurikoshi_kingaku_title',  $arrPostParams['hid_kurikoshi_kingaku_title']);
        $objStmt->bindStrValue('hid_sonota1_title',      $arrPostParams['hid_sonota1_title']);
        $objStmt->bindStrValue('hid_sonota2_title',      $arrPostParams['hid_sonota2_title']);
        $objStmt->bindStrValue('hid_sonota3_title',      $arrPostParams['hid_sonota3_title']);
        $objStmt->bindStrValue('hid_sonota4_title',      $arrPostParams['hid_sonota4_title']);
        $objStmt->bindStrValue('hid_sonota5_title',      $arrPostParams['hid_sonota5_title']);
        $objStmt->bindStrValue('hid_sonota6_title',      $arrPostParams['hid_sonota6_title']);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

        //UPDATE失敗
        if(!$objStmt->executeSql()) 
        {
            $this->conn->rollBack(); 
            return true;
        }

        //SQL構築
        $strSql = <<<SQL
UPDATE [T_請求伝票]
SET
  [更新ﾕｰｻﾞID]             = :updateUser
 ,[更新日時]               = GetDate() 

SQL;
        if($arrPostParams['hid_nyuryoku_kbn'] != '2')
        {
            $strSql .= <<<SQL
 ,[受取先階層1名称] = [T1].[VM階層1名称]
 ,[受取先階層2名称] = [T1].[VM階層2名称]
 ,[受取先階層3名称] = [T1].[VM階層3名称] 

SQL;
        }
        $strSql .= <<<SQL
FROM (
  SELECT
    [VM].[階層1名称] AS [VM階層1名称]
   ,[VM].[階層1名称] AS [VM階層2名称]
   ,[VM].[階層1名称] AS [VM階層3名称]
  FROM [T_請求伝票] As [D]
    LEFT JOIN [VM_請求階層] As [VM]
      ON [D].[受取先利用者区分] = [VM].[利用者区分]
     And [D].[受取先階層1CD]    = [VM].[階層1CD]
     And [D].[受取先階層2CD]    = [VM].[階層2CD]
     And [D].[受取先階層3CD]    = [VM].[階層3CD]
  WHERE [D].[利用者区分]   = :logonUserType2
    And [D].[階層1CD]    = :logonComCode2
    And [D].[請求書番号] = :seikyuNo2
    AND [D].[改訂番号]   = :kaiteiNo2
) AS [T1]
WHERE [利用者区分] = :logonUserType1
  AND [階層1CD]    = :logonComCode1
  AND [請求書番号] = :seikyuNo1
  AND [改訂番号]   = :kaiteiNo1 

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType1', $this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindIntValue('logonUserType2', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode1', $this->getAspitSession()->workComCode());
        $objStmt->bindIntValue('logonComCode2', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo1',    $arrPostParams['hid_seikyusyo_no']);
        $objStmt->bindStrValue('seikyuNo2',    $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo1', $arrPostParams['hid_kaitei_no']);
        $objStmt->bindIntValue('kaiteiNo2', $arrPostParams['hid_kaitei_no']);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());


        //UPDATE失敗
        if(!$objStmt->executeSql()) 
        {
            $this->conn->rollBack(); 
            return true;
        }

        //処理終了
        $this->conn->commit(); 
        return false;
    }

    /**
     * 請求書公開取消
     *
     * @param array $arrPostParams リクエスト配列
     * @return bool true/失敗、false/成功
     */
    public function seikyushoTorikeshi(array $arrPostParams): bool
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //パラメータが無ければエラー
        if(
            !isset($arrPostParams['hid_shounin_riyou_umu'])
            || !isset($arrPostParams['hid_seikyusyo_no'])
            || !isset($arrPostParams['hid_kaitei_no'])
        ) return true;

        //T_請求更新
        //SQL構築
        $strSql = <<<SQL
UPDATE [T_請求]
SET
SQL;

        if($arrPostParams['hid_shounin_riyou_umu'] === '1'){
          $strSql .= <<<SQL
  [発行ｽﾃｰﾀｽ]              = {$_(HakkoStatus::APPROVED)}
SQL;
        }else{
          $strSql .= <<<SQL
  [発行ｽﾃｰﾀｽ]              = {$_(HakkoStatus::UNTREATED)}
SQL;
        }
          $strSql .= <<<SQL

 ,[公開日時]               = NULL
 ,[公開ｺﾒﾝﾄ]               = NULL
 ,[更新ﾕｰｻﾞID]             = :updateUser
 ,[更新日時]               = GetDate()
WHERE [利用者区分] = :logonUserType
  AND [階層1CD]    = :logonComCode
  AND [請求書番号] = :seikyuNo
  AND [改訂番号]   = :kaiteiNo 

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo', $arrPostParams['hid_kaitei_no']);
        //更新ﾕｰｻﾞID
        $objStmt->bindStrValue('updateUser', $this->getAspitSession()->logonUserId());

        //UPDATE失敗
        if(!$objStmt->executeSql()) return true;

        //処理終了
        return false;
    }


    /**
     * T_請求添付ファイル用UUID情報取得
     *
     * @param array $arrSeikyu T_請求キー情報連想配列
     * @return array UUIDリスト
     */
    public function setUUIDList(array $arrSeikyu): array
    {
        //パラメータが無ければ空配列を返す
        if(
            !isset($arrSeikyu['hid_seikyusyo_no'])
            || !isset($arrSeikyu['hid_kaitei_no'])
        ) return [];

        //SQL構築
        $strSql = <<<SQL
SELECT
       ISNULL([添付ﾌｧｲﾙUUID1],'') AS UUID1
      ,ISNULL([添付ﾌｧｲﾙUUID2],'') AS UUID2
      ,ISNULL([添付ﾌｧｲﾙUUID3],'') AS UUID3
      ,ISNULL([添付ﾌｧｲﾙUUID4],'') AS UUID4
      ,ISNULL([添付ﾌｧｲﾙUUID5],'') AS UUID5
FROM [dbo].[T_請求] WITH (NOLOCK)
WHERE [利用者区分] = :riyosyaKbn
  AND [階層1CD]    = :kaiso1Cd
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
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            array_push($arrRet,$item['UUID1'],$item['UUID2'],$item['UUID3'],$item['UUID4'],$item['UUID5']);
        }
        return $arrRet;
    }

    /**
     * T_請求　添付ファイル更新
     *
     * @param array $arrUUIDList UUID、または空の要素が５つ入った配列
     * @param string $strSeikyusyoNo 請求書番号
     * @param int $intKaiteiNo 改訂番号
     * @return int 0以外/成功 0/失敗
     */
    public function updateTenpuFile(array $arrUUIDList = [], string $strSeikyusyoNo = "", int $intKaiteiNo = 0): int
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //ﾊﾟﾗﾒｰﾀが正しくなければ0を返す
        if(count($arrUUIDList) != 5 || empty($strSeikyusyoNo) || empty($intKaiteiNo)) return 0;

        //SQL構築
        $strSql = <<<SQL
UPDATE [dbo].[T_請求]
   SET [添付ﾌｧｲﾙUUID1] = :uuid1
      ,[添付ﾌｧｲﾙUUID2] = :uuid2
      ,[添付ﾌｧｲﾙUUID3] = :uuid3
      ,[添付ﾌｧｲﾙUUID4] = :uuid4
      ,[添付ﾌｧｲﾙUUID5] = :uuid5
      ,[更新ﾕｰｻﾞID]    = :updateUser
      ,[更新日時]      = getDate()
WHERE [利用者区分] = :riyosyaKbn
  AND [階層1CD]    = :kaiso1Cd
  AND [請求書番号] = :seikyusyoNo
  AND [改訂番号]   = :kaiteiNo
  AND [発行ｽﾃｰﾀｽ] IN ({$_(HakkoStatus::UNTREATED)}, {$_(HakkoStatus::APPROVAL)} , {$_(HakkoStatus::APPROVED)}, {$_(HakkoStatus::SEND_BACK)})
	And [受取ｽﾃｰﾀｽ] = {$_(UketoriStatus::UNTREATED)} 
  And [最新ﾌﾗｸﾞ]  = {$_(OnOff::ON)}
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
        //利用者区分
        $objStmt->bindIntValue('riyosyaKbn', $this->getAspitSession()->workSeikyuUserType());
        //階層1CD
        $objStmt->bindIntValue('kaiso1Cd', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyusyoNo', $strSeikyusyoNo);
        //改訂番号
        $objStmt->bindIntValue('kaiteiNo', $intKaiteiNo);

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
        //ﾊﾟﾗﾒｰﾀが正しくなければ空文字を返す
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
     * 請求詳細（店舗・部門明細）情報リスト部取得
     *
     * @param array  $arrPostParams リクエスト配列
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     */
    public function selectSeikyuTenpoList(array $arrPostParams, PagingItem $objPagingData): PagingItem
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //請求番号が無ければページングデータをそのまま返す
        if(!isset($arrPostParams['hid_seikyusyo_no'])) return $objPagingData;

        $intKara = 0; 
        $intKaiso1 = 1; 
        $intKaiso2 = 2; 
        $intKaiso3 = 3; 
        $intDenpyo = 4; 
        $intSyukei = 9; 

        //請求鑑書一覧情報取得
        $strSql = <<<SQL
SELECT
  [P].[ﾚｺｰﾄﾞ区分]                                       AS [ﾚｺｰﾄﾞ区分]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}) THEN ISNULL(CONVERT(nvarchar, [P].[摘要CD]), '')
    ELSE ''
  END                                                   AS [摘要集計１階層CD]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}) THEN ISNULL([P].[摘要名], '')
    ELSE ''
  END                                                   AS [摘要集計１階層名称]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intKaiso3}                  THEN ISNULL(CONVERT(nvarchar, [P].[摘要CD]), '')
    ELSE ''
  END                                                   AS [摘要集計２階層CD（１段ネスト）]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intKaiso3}                  THEN ISNULL([P].[摘要名], '')
    ELSE ''
  END                                                   AS [摘要集計２階層名称（１段ネスト）]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intSyukei}                  THEN ISNULL([P].[集計ﾀｲﾄﾙ], '')
    ELSE ''
  END                                                   AS [合計タイトル]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}, {$intKaiso3}, {$intSyukei}) THEN ISNULL([P].[課税区分名], '')
    ELSE ''
  END                                                   AS [税率]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}, {$intKaiso3}, {$intSyukei}) THEN ISNULL(CONVERT(nvarchar, [P].[税抜合計金額]), '')
    ELSE ''
  END                                                   AS [金額（税抜）]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}, {$intKaiso3}, {$intSyukei}) THEN ISNULL(CONVERT(nvarchar, [P].[消費税額]), '')
    ELSE ''
  END                                                   AS [消費税額]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}, {$intKaiso3}, {$intSyukei}) THEN ISNULL(CONVERT(nvarchar, [P].[税込合計金額]), '')
    ELSE ''
  END                                                   AS [金額（税込）]

FROM [T_請求] AS [S]

  INNER JOIN [T_請求印刷店舗部門] As [P]
    ON [S].[利用者区分] = [P].[利用者区分]
      AND [S].[階層1CD] = [P].[階層1CD]
      AND [S].[請求書番号] = [P].[請求書番号]
      AND [S].改訂番号 = [P].[改訂番号]

WHERE [S].[利用者区分] = :logonUserType
  AND [S].[階層1CD]    = :logonComCode
  AND [S].[請求書番号] = :seikyuNo
SQL;

        //改訂番号がある
        if(!empty($arrPostParams['hid_kaitei_no']))
        {
            $strSql .= <<<SQL
  AND [S].[改訂番号] = :kaiteiNo

SQL;
        }
        else
        {
            $strSql .= <<<SQL
  AND [S].[最新ﾌﾗｸﾞ] = {$_(OnOff::ON)}

SQL;
        }

        $strSql .= <<<SQL
ORDER BY [P].[行番号] ASC

SQL;


        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        if(!empty($arrPostParams['hid_kaitei_no']))
        {
            $objStmt->bindIntValue('kaiteiNo', $arrPostParams['hid_kaitei_no']);
        }

        //データ取得
        return $objStmt->selectPageDataForVariable($objPagingData);
    }

    /**
     * 請求詳細（商品明細）情報リスト部取得
     *
     * @param array  $arrPostParams リクエスト配列
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     */
    public function selectSeikyuShohinList(array $arrPostParams, PagingItem $objPagingData): PagingItem
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //請求番号が無ければページングデータをそのまま返す
        if(!isset($arrPostParams['hid_seikyusyo_no'])) return $objPagingData;

        $intKara = 0; 
        $intManual = 3;
        $intKaiso1 = 1; 
        $intKaiso2 = 2; 
        $intKaiso3 = 3; 
        $intDenpyo = 4; 
        $intDenpyobiko = 5; 
        $intMeisai = 6; 
        $intMeisaibiko = 7; 
        $intSyukei = 9; 

        //請求鑑書一覧情報取得
        $strSql = <<<SQL
SELECT
  [P].[ﾚｺｰﾄﾞ区分]                                       AS [ﾚｺｰﾄﾞ区分]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}, {$intKaiso3}) THEN ISNULL(CONVERT(nvarchar, [P].[摘要CD]), '')
    ELSE ''
  END                                                   AS [伝票階層CD]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] IN ({$intKaiso1}, {$intKaiso2}, {$intKaiso3}) THEN ISNULL([P].[摘要名], '')
    ELSE ''
  END                                                   AS [伝票階層名称]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intDenpyo} THEN
      CASE
        WHEN [S].[入力区分] = {$intManual} AND [S].[発行ｽﾃｰﾀｽ] IN ({$_(HakkoStatus::UNTREATED)}, {$_(HakkoStatus::SEND_BACK)}) THEN '修正'
        ELSE ''
      END
    ELSE ''
  END                                                   AS [伝票修正ボタン]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intDenpyo} THEN
      CASE
        WHEN [P].[伝票日付] IS NULL THEN ''
        ELSE FORMAT([P].[伝票日付], '####/##/##')
      END
    ELSE ''
  END                                                   AS [伝票伝票日付]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intDenpyo} THEN ISNULL([P].[伝票番号], '')
    ELSE ''
  END                                                   AS [伝票伝票番号]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intDenpyo} THEN ISNULL([P].[集計ﾀｲﾄﾙ], '')
    ELSE ''
  END                                                   AS [伝票タイトル]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intDenpyo} THEN ISNULL(CONVERT(nvarchar, [P].[金額]), '')
    ELSE ''
  END                                                   AS [伝票伝票合計金額]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intDenpyobiko} THEN ISNULL([P].[備考], '')
    ELSE ''
  END                                                   AS [伝票備考]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intMeisai} THEN ISNULL([P].[商品ｺｰﾄﾞ], '')
    ELSE ''
  END                                                   AS [明細商品コード]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intMeisai} THEN ISNULL([P].[商品名], '')
    ELSE ''
  END                                                   AS [明細商品名]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intMeisai} THEN ISNULL([P].[課税区分名], '')
    ELSE ''
  END                                                   AS [明細税率]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intMeisai} THEN ISNULL(CONVERT(nvarchar, [P].[数量]), '')
    ELSE ''
  END                                                   AS [明細数量]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intMeisai} THEN ISNULL([P].[単位名称], '')
    ELSE ''
  END                                                   AS [明細単位]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intMeisai} THEN ISNULL(CONVERT(nvarchar, [P].[入数]), '')
    ELSE ''
  END                                                   AS [明細入数]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intMeisai} THEN ISNULL(CONVERT(nvarchar, [P].[単価]), '')
    ELSE ''
  END                                                   AS [明細単価]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intMeisai} THEN ISNULL(CONVERT(nvarchar, [P].[金額]), '')
    ELSE ''
  END                                                   AS [明細金額]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intMeisaibiko} THEN ISNULL([P].[備考], '')
    ELSE ''
  END                                                   AS [明細備考]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intSyukei} THEN ISNULL([P].[集計ﾀｲﾄﾙ], '')
    ELSE ''
  END                                                   AS [合計タイトル]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intSyukei} THEN ISNULL(CONVERT(nvarchar, [P].[集計課税区分名]), '')
    ELSE ''
  END                                                   AS [合計税率]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intSyukei} THEN ISNULL(CONVERT(nvarchar, [P].[金額]), '')
    ELSE ''
  END                                                   AS [合計金額（税抜）]
 ,CASE
    WHEN [P].[ﾚｺｰﾄﾞ区分] = {$intSyukei} THEN ISNULL(CONVERT(nvarchar, [P].[消費税額]), '')
    ELSE ''
  END                                                   AS [合計消費税額]

FROM [T_請求] AS [S]

  INNER JOIN [T_請求印刷伝票明細] As [P]
    ON [S].[利用者区分] = [P].[利用者区分]
      AND [S].[階層1CD] = [P].[階層1CD]
      AND [S].[請求書番号] = [P].[請求書番号]
      AND [S].改訂番号 = [P].[改訂番号]

WHERE NOT ([P].[ﾚｺｰﾄﾞ区分] IN (5, 7) AND [P].[備考] IS NULL)
  AND [S].[利用者区分] = :logonUserType
  AND [S].[階層1CD]    = :logonComCode
  AND [S].[請求書番号] = :seikyuNo

SQL;

        //改訂番号がある
        if(!empty($arrPostParams['hid_kaitei_no']))
        {
            $strSql .= <<<SQL
  AND [S].[改訂番号] = :kaiteiNo

SQL;
        }
        else
        {
            $strSql .= <<<SQL
  AND [S].[最新ﾌﾗｸﾞ] = {$_(OnOff::ON)}

SQL;
        }

        $strSql .= <<<SQL
ORDER BY [P].[行番号] ASC

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        if(!empty($arrPostParams['hid_kaitei_no']))
        {
            $objStmt->bindIntValue('kaiteiNo', $arrPostParams['hid_kaitei_no']);
        }

        //データ取得
        return $objStmt->selectPageDataForVariable($objPagingData);
    }

    /**
     * 請求詳細（改訂履歴）情報リスト部取得
     *
     * @param array  $arrPostParams リクエスト配列
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     */
    public function selectSeikyuRirekiList(array $arrPostParams, PagingItem $objPagingData): PagingItem
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //請求番号が無ければページングデータをそのまま返す
        if(!isset($arrPostParams['hid_seikyusyo_no'])) return $objPagingData;

        //請求鑑書一覧情報取得
        $strSql = <<<SQL
SELECT
  FORMAT([H].[改訂番号], '00')                          AS [改訂番号]
 ,CASE
    WHEN [H].[削除ﾌﾗｸﾞ] = {$_(OnOff::ON)}   THEN '削除'
    WHEN [H].[改訂番号] = 1                 THEN '新規作成'
    ELSE '修正'
  END                                                   AS [更新区分]
 ,CASE
    WHEN [H].[公開日時] IS NULL             THEN ''
    ELSE FORMAT([H].[公開日時], 'yyyy/MM/dd HH:mm')
  END                                                   AS [公開日時]
 ,[H].[公開ｺﾒﾝﾄ]                                        AS [公開ｺﾒﾝﾄ]
 ,CASE
    WHEN [H].[削除ﾌﾗｸﾞ] = {$_(OnOff::ON)}   THEN '非表示'
    WHEN [H].[改訂番号] = [S].[改訂番号]    THEN '表示中'
    ELSE '詳細表示'
  END                                                   AS [ボタン]

FROM [T_請求] AS [S]

  LEFT JOIN [T_請求] As [H]
    ON [S].[利用者区分] = [H].[利用者区分]
      AND [S].[階層1CD] = [H].[階層1CD]
      AND [S].[請求書番号] = [H].[請求書番号]

WHERE [S].[利用者区分] = :logonUserType
  AND [S].[階層1CD]    = :logonComCode
  AND [S].[請求書番号] = :seikyuNo
SQL;

        //改訂番号がある
        if(!empty($arrPostParams['hid_kaitei_no']))
        {
            $strSql .= <<<SQL
  AND [S].[改訂番号] = :kaiteiNo

SQL;
        }
        else
        {
            $strSql .= <<<SQL
  AND [S].[最新ﾌﾗｸﾞ] = {$_(OnOff::ON)}

SQL;
        }

        $strSql .= <<<SQL
ORDER BY [H].[改訂番号] ASC

SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        if(!empty($arrPostParams['hid_kaitei_no']))
        {
            $objStmt->bindIntValue('kaiteiNo', $arrPostParams['hid_kaitei_no']);
        }

        //データ取得
        return $objStmt->selectPageDataForVariable($objPagingData);
    }

      /**
     * 請求書情報取得
     *
     * @param array  $arrPostParams リクエスト配列
     * @return array 取得データ
     */
    public function selectSeikyuInfo(array $arrPostParams): array
    {
        //ヒアドキュメント内に定数を展開 
        $_ = function($s){return $s;}; 

        //請求番号が無ければNULLを返す
        $arrRet = [];
        if(empty($arrPostParams['hid_seikyusyo_no'])) return $arrRet;

        //請求書情報取得
        $strSql = <<<SQL
          SELECT
            TOP (1)
            [S].[最新ﾌﾗｸﾞ]    AS [最新ﾌﾗｸﾞ]
            ,[S].[削除ﾌﾗｸﾞ]    AS [削除ﾌﾗｸﾞ]
            ,[S].[発行ｽﾃｰﾀｽ]   AS [発行ｽﾃｰﾀｽ]
            ,[S].[利用者区分]  AS [利用者区分]
            ,[S].[階層1CD]     AS [階層1CD]
            ,[S].[請求書番号]  AS [請求書番号]
            ,[S].[改訂番号]    AS [改訂番号]
            ,[S].[発行ｽﾃｰﾀｽ]    AS [発行ｽﾃｰﾀｽ]
            ,[S].[受取ｽﾃｰﾀｽ]    AS [受取ｽﾃｰﾀｽ]
            ,[S].[消費税計算単位]    AS [消費税計算単位]
          FROM
            [T_請求] AS [S]
          WHERE [S].[利用者区分] = :logonUserType
            AND [S].[階層1CD]    = :logonComCode
            AND [S].[請求書番号] = :seikyuNo

SQL;

        //改訂番号がある
        if(!empty($arrPostParams['hid_kaitei_no']))
        {
            $strSql .= <<<SQL
            AND [S].[改訂番号] = :kaiteiNo

SQL;
        }
        else
        {
            $strSql .= <<<SQL
            AND [S].[最新ﾌﾗｸﾞ] = {$_(OnOff::ON)}

SQL;
        }


        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);
        //改訂番号
        if(!empty($arrPostParams['hid_kaitei_no']))
        {
            $objStmt->bindIntValue('kaiteiNo', $arrPostParams['hid_kaitei_no']);
        }

        //データ取得
        return $objStmt->selectFirstRow();
    }

    /**
     * ストアド [P_請求書印刷ﾄﾗﾝ生成] の実行処理
     *
     * @param array $arrPostParams リクエスト配列
     */
    public function executePSeikyuPrintTranCreate(array $arrPostParams)
    {
        //請求番号が無ければfalseを返す
        if(
            !isset($arrPostParams['hid_seikyusyo_no'])
            || !isset($arrPostParams['hid_kaitei_no'])
        ) return false;

        // [P_請求書印刷ﾄﾗﾝ生成]
        $strSql = 'EXECUTE [dbo].[P_請求書印刷ﾄﾗﾝ生成] :logonUserType, :logonComCode, :seikyuNo, :kaiteiNo, :userId';

        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        // ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        // ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        // 請求書番号
        $objStmt->bindStrValue('seikyuNo', $arrPostParams['hid_seikyusyo_no']);
        // 改訂番号
        $objStmt->bindIntValue('kaiteiNo', $arrPostParams['hid_kaitei_no']);
        // ユーザID
        $objStmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());

        // ストアドプロシージャの実行
        $objStmt->executeProcedure('P_請求書印刷ﾄﾗﾝ生成');
    }


    /**
     *  帳票出力用のSQL構文取得処理
     *
     * @param array $arrPostParams
     * @param string $strViewName
     * @return string 帳票出力用のSQL
     */
    public function getSvfPdfSql(array $arrPostParams, string $strViewName): string
    {
        //請求番号が無ければ空文字を返す
        if(
            !isset($arrPostParams['hid_seikyusyo_no'])
            || !isset($arrPostParams['hid_kaitei_no'])
        ) return "";

      $strSql = <<<SQL
SELECT
  *
FROM 

SQL;

        $strSql .= " [".$strViewName."] AS [V]";
        $strSql .= " WHERE [V].[発行元利用者区分] = '".$this->getAspitSession()->workSeikyuUserType()."'";
        $strSql .= " AND [V].[発行元階層1CD] = '".$this->getAspitSession()->workComCode()."'";
        $strSql .= " AND [V].[請求書番号] = '".$arrPostParams['hid_seikyusyo_no']."'";

        if( !empty($arrPostParams['hid_kaitei_no']) ){
            $strSql .= " AND [V].[改訂番号] = ".$arrPostParams['hid_kaitei_no']."";
        }

        $strSql .= <<<SQL
ORDER BY [V].[行番号] ASC 

SQL;

        return $strSql;
    }

    /**
     * PDFプレビュー用データ取得
     *
     * @param array $arrPostParams パラメータ
     * @return array ファイルデータ
     */
    public function getPdfFileData(array $arrPostParams): array
    {
        //請求番号が無ければ空配列を返す
        if(
            !isset($arrPostParams['hid_seikyusyo_no'])
            || !isset($arrPostParams['hid_kaitei_no'])
        ) return [];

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
        $objStmt->bindIntValue('riyosyaKbn', (int)$this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindIntValue('kaiso1Cd', (int)$this->getAspitSession()->workComCode());
        $objStmt->bindStrValue('seikyusyoNo', $arrPostParams['hid_seikyusyo_no']);
        $objStmt->bindIntValue('kaiteiNo', (int)$arrPostParams['hid_kaitei_no']);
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
        $objStmt->bindIntValue('riyosyaKbn', (int)$this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindIntValue('kaiso1Cd', (int)$this->getAspitSession()->workComCode());
        $objStmt->bindStrValue('seikyusyoNo', $arrPostParams['hid_seikyusyo_no']);
        $objStmt->bindIntValue('kaiteiNo', (int)$arrPostParams['hid_kaitei_no']);
        
        //UPDATE実行
        return $objStmt->executeSql();

    }

    /**
     * イメージデータ取得
     *
     * @param array $arrPostParams パラメータ
     * @return array イメージデータ
     */
    public function getImageFileData(array $arrPostParams): array
    {
        //請求番号が無ければ空配列を返す
        if(
            !isset($arrPostParams['hid_seikyusyo_no'])
            || !isset($arrPostParams['hid_kaitei_no'])
        ) return [];

        $strSql = <<<SQL
SELECT
  I1.[ﾌｧｲﾙﾊﾟｽ] AS [ﾛｺﾞﾌｧｲﾙﾊﾟｽ]
 ,I1.[添付ﾌｧｲﾙ] AS [ﾛｺﾞｲﾒｰｼﾞ]
 ,I2.[ﾌｧｲﾙﾊﾟｽ] AS [印鑑ﾌｧｲﾙﾊﾟｽ]
 ,I2.[添付ﾌｧｲﾙ] AS [印鑑ｲﾒｰｼﾞ]
FROM
  [T_請求] AS S
LEFT JOIN
  [VM_請求階層] AS V
ON
  S.利用者区分 = V.利用者区分
AND S.階層1CD = V.階層1CD
AND S.階層2CD = V.階層2CD
AND S.階層3CD = V.階層3CD
LEFT JOIN
  [M_ｲﾒｰｼﾞ] AS I1
ON
  V.[ﾛｺﾞｲﾒｰｼﾞUUID] = I1.[UUID]
LEFT JOIN
  [M_ｲﾒｰｼﾞ] AS I2
ON
  V.[印鑑ｲﾒｰｼﾞUUID] = I2.[UUID]
WHERE  S.[利用者区分] = :riyosyaKbn
  AND  S.[階層1CD] = :kaiso1Cd
  AND  S.[請求書番号] = :seikyusyoNo
  AND  S.[改訂番号] = :kaiteiNo 

SQL;
        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        $objStmt->bindIntValue('riyosyaKbn', (int)$this->getAspitSession()->workSeikyuUserType());
        $objStmt->bindIntValue('kaiso1Cd', (int)$this->getAspitSession()->workComCode());
        $objStmt->bindStrValue('seikyusyoNo', $arrPostParams['hid_seikyusyo_no']);
        $objStmt->bindIntValue('kaiteiNo', (int)$arrPostParams['hid_kaitei_no']);
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet['ﾛｺﾞﾌｧｲﾙﾊﾟｽ'] = $item['ﾛｺﾞﾌｧｲﾙﾊﾟｽ'];
            $arrRet['ﾛｺﾞｲﾒｰｼﾞ'] = $item['ﾛｺﾞｲﾒｰｼﾞ'];
            $arrRet['印鑑ﾌｧｲﾙﾊﾟｽ'] = $item['印鑑ﾌｧｲﾙﾊﾟｽ'];
            $arrRet['印鑑ｲﾒｰｼﾞ'] = $item['印鑑ｲﾒｰｼﾞ'];
        }
        return $arrRet;
    }

    /**
     * 添付ファイルダウンロード
     *
     * @param string $strUUID 取得UUID
     * @return array ファイルデータ
     */
    public function selectFileData(string $strUUID): array
    {
        //パラメータが無ければ空配列を返す
        if(empty($strUUID)) return [];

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

}