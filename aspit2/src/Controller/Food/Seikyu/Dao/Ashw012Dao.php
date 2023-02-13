<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Item\PagingItem;
use App\Common\Enum\UserType;
use App\Common\Enum\Food\Seikyu\ShimeJyokyoKb;
use App\Common\Enum\Food\Seikyu\TorikomiStatus;
use App\Common\Enum\Food\Seikyu\OnOff;

/**
 * 買掛締状況一覧のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 中村憲一
 */
class Ashw012Dao extends BaseSeikyuDao
{
    /**
     * S_請求システム連携_買掛締 取得処理
     *
     * @return array 仕入先CD=>仕入先略称のリスト
     * @throws AspitException DBエラー発生時
     */
    public function getHakkousakiList(): array
    {
        //利用者区分
        $strUserTypeShiire = UserType::SHIIRE;
        $strUserTypeHonbu = UserType::HONBU;

        //SQL構築
        $strSql = <<<SQL
SELECT
  [M_請求階層1].[階層1CD] AS [階層1CD]
  ,[M_請求階層1].[名称] AS [名称]
FROM [M_請求書契約] WITH (NOLOCK)
INNER JOIN [M_請求階層1]
  ON [M_請求書契約].[受取先利用者区分] = [M_請求階層1].[利用者区分]
    AND [M_請求書契約].[受取先階層1CD] = [M_請求階層1].[階層1CD]
WHERE [M_請求書契約].[利用者区分] = :logonUserType
  AND [M_請求書契約].[階層1CD]    = :logonComCode
  AND [M_請求書契約].[利用者区分]       = {$strUserTypeShiire}
  AND [M_請求書契約].[受取先利用者区分] = {$strUserTypeHonbu}
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindStrValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('logonComCode', $this->getAspitSession()->workComCode());

        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['階層1CD']] = $item['名称'];
        }
        return $arrRet;
    }

    /**
     * S_請求システム連携_買掛締 取得処理
     *
     * @param array $arrSearchParams 検索条件
     * @param PagingItem $objPagingData ページング情報
     * @return PagingItem ページング情報
     * @throws AspitException DBエラー発生時
     */
    public function selectKaikakeshime(array $arrSearchParams, PagingItem $objPagingData): PagingItem
    {
        //利用者区分
        $strUserTypeShiire = UserType::SHIIRE;
        $strUserTypeHonbu = UserType::HONBU;

        $strTagetMonth = isset($arrSearchParams['txt_ShimeTsuki']) ? $arrSearchParams['txt_ShimeTsuki'] : '';

        //SQL構築
        $strSql = <<<SQL
SELECT
  '{$strTagetMonth}' AS [締年月]
 ,[M_請求階層1].[名称]                           AS [発行先名]
 ,ISNULL([締状況区分].[ﾊﾟﾗﾒｰﾀ2], '未締')         AS [締状況]
 ,CASE WHEN [T_ASPIT受発注取込].[取込開始日時]     IS NULL THEN '' ELSE FORMAT([T_ASPIT受発注取込].[取込開始日時],     'yyyy/MM/dd HH:mm') END AS [取込開始日時]
 ,CASE WHEN [T_ASPIT受発注取込].[請求ﾃﾞｰﾀ反映日時] IS NULL THEN '' ELSE FORMAT([T_ASPIT受発注取込].[請求ﾃﾞｰﾀ反映日時], 'yyyy/MM/dd HH:mm') END AS [請求ﾃﾞｰﾀ反映日時]
 ,ISNULL([取込ｽﾃｰﾀｽ].[ﾊﾟﾗﾒｰﾀ2], '未取込')        AS [取込ｽﾃｰﾀｽ]
 ,ISNULL([T_ASPIT受発注取込].[ｴﾗｰﾌｧｲﾙ名], '')    AS [ｴﾗｰﾌｧｲﾙ名]
 ,ISNULL([T_ASPIT受発注取込].[ｴﾗｰﾌｧｲﾙﾊﾟｽ], '')   AS [ｴﾗｰﾌｧｲﾙﾊﾟｽ]
 ,[M_請求書契約].[受取先階層1CD]                 AS [受取階層1CD]
 ,ISNULL([T_ASPIT受発注取込].[受取先階層1CD], 0) AS [dlfHS1]
 ,ISNULL([T_ASPIT受発注取込].[取込日時], '')     AS [dlfSDT]
FROM [M_請求書契約]
  INNER JOIN [M_請求階層1]
    ON [M_請求書契約].[受取先利用者区分] = [M_請求階層1].[利用者区分]
      AND [M_請求書契約].[受取先階層1CD] = [M_請求階層1].[階層1CD]
  LEFT JOIN [T_ASPIT受発注取込]
    ON [M_請求書契約].[階層1CD] = [T_ASPIT受発注取込].[発行元階層1CD]
      AND [M_請求書契約].[受取先階層1CD] = [T_ASPIT受発注取込].[受取先階層1CD]
  LEFT JOIN [M_ﾊﾟﾗﾒｰﾀ] AS [締状況区分]
    ON [締状況区分].[抽出KEY] = 'shime_jyokyo_kb'
      AND CONVERT(nvarchar, [T_ASPIT受発注取込].[締状況区分]) = [締状況区分].[ﾊﾟﾗﾒｰﾀ1]
  LEFT JOIN [M_ﾊﾟﾗﾒｰﾀ] AS [取込ｽﾃｰﾀｽ]
    ON [取込ｽﾃｰﾀｽ].[抽出KEY] = 'torikomi_status'
      AND CONVERT(nvarchar, [T_ASPIT受発注取込].[取込ｽﾃｰﾀｽ]) = [取込ｽﾃｰﾀｽ].[ﾊﾟﾗﾒｰﾀ1]
WHERE [M_請求書契約].[利用者区分]       = :logonUserType
  AND [M_請求書契約].[階層1CD]          = :logonComCode
  AND [M_請求書契約].[利用者区分]       = {$strUserTypeShiire}
  AND [M_請求書契約].[受取先利用者区分] = {$strUserTypeHonbu}
SQL;

        //検索条件　締年月
        if (!empty($arrSearchParams['txt_ShimeTsuki'])) {
            $strSql .= <<<SQL
  AND (
    [T_ASPIT受発注取込].[発行元階層1CD] IS NULL
    OR FORMAT([T_ASPIT受発注取込].[買掛締年月日], 'yyyy/MM/01') = :txt_ShimeTsuki
  )
SQL;
        }

      if (!empty($arrSearchParams['txt_TourokuDateSt'])) {
        $strSql .= "AND   [T_ASPIT受発注取込].[登録日時] >= :tourokuDateS ";
      }
      if (!empty($arrSearchParams['txt_TourokuDateEd'])) {
        $strSql .= "AND   [T_ASPIT受発注取込].[登録日時] <= :tourokuDateE ";
      }

        //検索条件　受取側
        if (!empty($arrSearchParams['sel_HakkoSaki'])) {
            $strSql .= <<<SQL
  AND [M_請求書契約].[受取先利用者区分] = {$strUserTypeHonbu}
  AND [M_請求書契約].[受取先階層1CD]    = :sel_HakkoSaki
SQL;
        }

        //検索条件　締状況
        if (isset($arrSearchParams['sel_ShimeSt'])) {
            switch($arrSearchParams['sel_ShimeSt']) {
            case -1: //全て
                //何もしない
                break;
            case ShimeJyokyoKb::NOT_CLOSE: //未締
              $strSql .= <<<SQL
  AND [T_ASPIT受発注取込].[発行元階層1CD] IS NULL
SQL;
                break;
            default: //その他
              $strSql .= <<<SQL
  AND [T_ASPIT受発注取込].[締状況区分] = :sel_ShimeSt
SQL;
                break;
            }
        }

        //検索条件　取込ステータス
        if (isset($arrSearchParams['sel_InportSt'])) {
            switch($arrSearchParams['sel_InportSt']) {
            case -1: //全て
                //何もしない
                break;
            case TorikomiStatus::NOT_IMPORTED: //未取込
                $strSql .= <<<SQL
  AND [T_ASPIT受発注取込].[取込ｽﾃｰﾀｽ] IS NULL
SQL;
                break;
            default: //その他
            $strSql .= <<<SQL
  AND [T_ASPIT受発注取込].[取込ｽﾃｰﾀｽ] = :sel_InportSt
SQL;
                break;
            }
        }

        //検索条件  エラーフラグ確認
        if (isset($arrSearchParams['sel_ErrorCheckFlgSt']) && $arrSearchParams['sel_ErrorCheckFlgSt'] >= 0) {
            $strSql .= '  AND [T_ASPIT受発注取込].[ｴﾗｰ確認ﾌﾗｸﾞ] = :sel_ErrorCheckFlgSt';
        } 

        //ソート
        $strSql .= <<<SQL
 ORDER BY [T_ASPIT受発注取込].[取込ｽﾃｰﾀｽ] DESC, [M_請求書契約].[受取先階層1CD]  ASC
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->logonComCode());
        //パラメータで締年月制限
        if (!empty($arrSearchParams['txt_ShimeTsuki'])) {
            $objStmt->bindStrValue('txt_ShimeTsuki', $arrSearchParams['txt_ShimeTsuki'] . "/01");
        }
        //パラメータで登録開始日時
        if (!empty($arrSearchParams['txt_TourokuDateSt'])) {
            $objStmt->bindStrValue('tourokuDateS', $arrSearchParams['txt_TourokuDateSt'] . " 00:00:00.000");
        }
        //パラメータで登録終了日時
        if (!empty($arrSearchParams['txt_TourokuDateEd'])) {
            $objStmt->bindStrValue('tourokuDateE', $arrSearchParams['txt_TourokuDateEd'] . " 23:59:59.999");
        }
        //パラメータで発行先制限
        if (!empty($arrSearchParams['sel_HakkoSaki'])) {
            $objStmt->bindIntValue('sel_HakkoSaki', $arrSearchParams['sel_HakkoSaki']);
        }
        //パラメータが数値で締状況区分
        if (isset($arrSearchParams['sel_ShimeSt']) && $arrSearchParams['sel_ShimeSt'] > 0) {
            $objStmt->bindIntValue('sel_ShimeSt', $arrSearchParams['sel_ShimeSt']);
        }
        //パラメータで取込ｽﾃｰﾀｽ
        if (isset($arrSearchParams['sel_InportSt']) && $arrSearchParams['sel_InportSt'] > 1) {
            $objStmt->bindIntValue('sel_InportSt', $arrSearchParams['sel_InportSt']);
        }
        //パラメータでエラー確認フラグ制限
        if (isset($arrSearchParams['sel_ErrorCheckFlgSt']) && $arrSearchParams['sel_ErrorCheckFlgSt'] >= 0) {
            $objStmt->bindIntValue('sel_ErrorCheckFlgSt', $arrSearchParams['sel_ErrorCheckFlgSt']);
      }

        //データ取得
        return $objStmt->selectPageDataForVariable($objPagingData);
    }

    /**
     * S_請求システム連携_買掛締 ダウンロードチェック
     * 指定のT_ASPIT買掛締状況データのｴﾗｰ確認ﾌﾗｸﾞを1でアップデートして、エラーファイルフルパスを返す
     *
     * @param string $strDlfHs1 T_ASPIT買掛締状況.発行先階層1CD
     * @param string $strDlfSdt T_ASPIT買掛締状況.買掛締め日時
     * @return string エラーファイルフルパス
     * @throws AspitException DBエラー発生時
     */
    public function downloadCheck(string $strDlfHs1, string $strDlfSdt): string
    {
        //パラメータが不足なら空で返す
        if (empty($strDlfHs1) || empty($strDlfSdt)) return "";

        //SQL構築
        $strSql = <<<SQL
SELECT  CONCAT([ｴﾗｰﾌｧｲﾙﾊﾟｽ]+'\', [ｴﾗｰﾌｧｲﾙ名]) AS [ｴﾗｰﾌｧｲﾙﾊﾟｽ]
FROM [T_ASPIT受発注取込]
WHERE [発行元階層1CD] = :dlfHM1
  AND [受取先階層1CD] = :dlfHS1
  AND [取込日時] = :dlfSDT
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで発行元階層1CD
        $objStmt->bindIntValue('dlfHM1', (int)$this->getAspitSession()->logonComCode());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('dlfHS1', (int)$strDlfHs1);
        $objStmt->bindStrValue('dlfSDT', $strDlfSdt);

        //データ取得
        $strData = $objStmt->selectFirstData();

        //エラーファイル確認フラグ
        $intErrorFileCheckStatusChecked = OnOff::ON;

        //データがあればダウンロードﾌﾗｸﾞをセット
        if (!empty($strData))
        {
            $strSql = <<<SQL
UPDATE [T_ASPIT受発注取込]
SET  [ｴﾗｰ確認ﾌﾗｸﾞ] = {$intErrorFileCheckStatusChecked}
WHERE [発行元階層1CD] = :dlfHM1
  AND [受取先階層1CD] = :dlfHS1
  AND [取込日時] = :dlfSDT
SQL;

            //プリペアドステートメント
            $objStmt = $this->prepare($strSql);
            //ログインユーザで発行元階層1CD
            $objStmt->bindIntValue('dlfHM1', (int)$this->getAspitSession()->logonComCode());
            //ログインユーザで企業CD制限
            $objStmt->bindIntValue('dlfHS1', (int)$strDlfHs1);
            $objStmt->bindStrValue('dlfSDT', $strDlfSdt);

            //UPDATEが失敗なら空を返す
            if (!$objStmt->executeSql())
            {
              $strData = "";
            }
        }
        return $strData;
    }
}