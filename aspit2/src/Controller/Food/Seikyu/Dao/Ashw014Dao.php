<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Item\PagingItem;
use App\Common\Enum\Food\Seikyu\OnOff;

/**
 * 外部請求取込一覧：受注一覧のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 中村憲一
 */
class Ashw014Dao extends BaseSeikyuDao
{
    /**
     * 外部請求取込一覧 請求書書式名取得処理
     *
     * @return array 請求書書式=>請求書書式名のリスト
     * @throws AspitException DBエラー発生時
     */
    public function getSeikyushosikimeiList(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
  [請求書書式], [請求書書式名]
FROM [M_請求書発行基本設定]
WHERE [利用者区分] = :logonUserType
  AND [階層1CD] = :logonComCode
  AND [請求書書式] > 0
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
            $arrRet[$item['請求書書式']] = $item['請求書書式名'];
        }
        return $arrRet;
    }

    /**
     * 外部請求取込一覧 取得処理
     *
     * @param array $arrSearchParams 検索条件
     * @param PagingItem $pagingData ページング情報
     * @return PagingItem ページング情報
     * @throws AspitException DBエラー発生時
     */
    public function selectGaibuSeikyuDataTorikomi(array $arrSearchParams, PagingItem $pagingData): PagingItem
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
   [M_請求書発行基本設定].[請求書書式名]     AS [請求書書式名]
  ,[T_外部請求取込].[取込ﾌｧｲﾙ名]             AS [取込ﾌｧｲﾙ名]
  ,CASE WHEN [T_外部請求取込].[取込開始日時] IS NULL THEN '' ELSE FORMAT([T_外部請求取込].[取込開始日時], 'yyyy/MM/dd HH:mm') END AS [取込開始日時]
  ,CASE WHEN [T_外部請求取込].[取込開始日時] IS NULL THEN '' ELSE FORMAT([T_外部請求取込].[取込開始日時], 'yyyy/MM/dd HH:mm') END AS [請求ﾃﾞｰﾀ反映日時]
  ,ISNULL([取込ｽﾃｰﾀｽ].[ﾊﾟﾗﾒｰﾀ2], '未取込')   AS [取込ｽﾃｰﾀｽ]
  ,ISNULL([T_外部請求取込].[ｴﾗｰﾌｧｲﾙ名], '')  AS [ｴﾗｰﾌｧｲﾙ名]
  ,ISNULL([T_外部請求取込].[ｴﾗｰﾌｧｲﾙﾊﾟｽ], '') AS [ｴﾗｰﾌｧｲﾙﾊﾟｽ]
  ,ISNULL([T_外部請求取込].[UUID], 0)        AS [dlfUID]
  ,ISNULL([T_外部請求取込].[請求書書式], '') AS [dlfSDT]
  ,[T_外部請求取込].[登録日時]               AS [登録日時]
FROM [T_外部請求取込]
  INNER JOIN [M_請求書発行基本設定]
    ON [T_外部請求取込].[利用者区分] = [M_請求書発行基本設定].[利用者区分]
      AND [T_外部請求取込].[階層1CD] = [M_請求書発行基本設定].[階層1CD]
      AND [T_外部請求取込].[請求書書式] = [M_請求書発行基本設定].[請求書書式]
  LEFT JOIN [M_ﾊﾟﾗﾒｰﾀ] AS [取込ｽﾃｰﾀｽ]
    ON [取込ｽﾃｰﾀｽ].[抽出KEY] = 'torikomi_status'
      AND CONVERT(nvarchar, [T_外部請求取込].[取込ｽﾃｰﾀｽ]) = [取込ｽﾃｰﾀｽ].[ﾊﾟﾗﾒｰﾀ1]
WHERE [T_外部請求取込].[利用者区分] = :logonUserType
  AND [T_外部請求取込].[階層1CD] = :logonComCode
SQL;

        //検索条件　請求書式
        if (!empty($arrSearchParams['sel_Seikyushoshiki'])) {
            $strSql .= '  AND [T_外部請求取込].[請求書書式] = :sel_Seikyushoshiki';
        }

        //検索条件　取込ステータス
        if (isset($arrSearchParams['sel_InportSt']) && $arrSearchParams['sel_InportSt'] > 0) {
            $strSql .= '  AND [T_外部請求取込].[取込ｽﾃｰﾀｽ] = :sel_InportSt';
        }

        //検索条件  エラーフラグ確認
        if (isset($arrSearchParams['sel_ErrorCheckFlgSt']) && $arrSearchParams['sel_ErrorCheckFlgSt'] >= 0) {
            $strSql .= '  AND [T_外部請求取込].[ｴﾗｰ確認ﾌﾗｸﾞ] = :sel_ErrorCheckFlgSt';
        } 

        //ソート
        $strSql .= ' ORDER BY [登録日時] DESC';

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindStrValue('logonUserType', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CD制限
        $objStmt->bindIntValue('logonComCode', $this->getAspitSession()->workComCode());
        //パラメータで請求書式制限
        if (!empty($arrSearchParams['sel_Seikyushoshiki'])) {
            $objStmt->bindIntValue('sel_Seikyushoshiki', $arrSearchParams['sel_Seikyushoshiki']);
        }
        //パラメータで発行先制限
        if (isset($arrSearchParams['sel_InportSt']) && $arrSearchParams['sel_InportSt'] > 0) {
            $objStmt->bindIntValue('sel_InportSt', $arrSearchParams['sel_InportSt']);
        }
        //パラメータでエラー確認フラグ制限
        if (isset($arrSearchParams['sel_ErrorCheckFlgSt']) && $arrSearchParams['sel_ErrorCheckFlgSt'] >= 0) {
            $objStmt->bindIntValue('sel_ErrorCheckFlgSt', $arrSearchParams['sel_ErrorCheckFlgSt']);
        }

        //データ取得
        return $objStmt->selectPageDataForVariable($pagingData);
    }

    /**
     * 外部請求取込一覧 ダウンロードチェック
     * 指定のT_外部請求取込データのｴﾗｰ確認ﾌﾗｸﾞを1でアップデートして、エラーファイルフルパスを返す
     *
     * @param string $dlfUid T_外部請求取込.UUID
     * @param string $dlfSdt T_外部請求取込.請求書書式
     * @return string エラーファイルフルパス
     * @throws AspitException DBエラー発生時
     */
    public function downloadCheck(string $dlfUid, string $dlfSdt): string
    {
        //パラメータが不足なら空で返す
        if(empty($dlfUid) || empty($dlfSdt)) return "";

        //SQL構築
        $strSql = <<<SQL
SELECT CONCAT([ｴﾗｰﾌｧｲﾙﾊﾟｽ], [ｴﾗｰﾌｧｲﾙ名]) AS [ｴﾗｰﾌｧｲﾙ]
FROM [T_外部請求取込]
WHERE [利用者区分] = :dluskb
  AND [階層1CD]    = :dluscd
  AND [UUID]       = :dlfUID
  AND [請求書書式] = :dlfSDT
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで利用者区分
        $objStmt->bindIntValue('dluskb', (int)$this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで発行元階層1CD
        $objStmt->bindIntValue('dluscd', (int)$this->getAspitSession()->workComCode());
        //パラメータ設定
        $objStmt->bindStrValue('dlfUID', $dlfUid);
        $objStmt->bindIntValue('dlfSDT', (int)$dlfSdt);

        //データ取得
        $strData = $objStmt->selectFirstData();

        //データがあればダウンロードﾌﾗｸﾞをセット
        if(!empty($strData))
        {
            $strSql = <<<SQL
UPDATE [T_外部請求取込]
SET  [ｴﾗｰ確認ﾌﾗｸﾞ] = :flg
WHERE [利用者区分] = :dluskb
  AND [階層1CD]    = :dluscd
  AND [UUID]       = :dlfUID
  AND [請求書書式] = :dlfSDT
SQL;

            //プリペアドステートメント
            $objStmt = $this->prepare($strSql);
            //ログインユーザで利用者区分
            $objStmt->bindIntValue('dluskb', (int)$this->getAspitSession()->workSeikyuUserType());
            //ログインユーザで発行元階層1CD
            $objStmt->bindIntValue('dluscd', (int)$this->getAspitSession()->workComCode());
            //パラメータ設定
            $objStmt->bindIntValue('flg', OnOff::ON);
            $objStmt->bindStrValue('dlfUID', $dlfUid);
            $objStmt->bindIntValue('dlfSDT', (int)$dlfSdt);

            //UPDATEが失敗なら空を返す
            if(!$objStmt->executeSql())
            {
                $strData = "";
            }
        }
        return $strData;
    }
}