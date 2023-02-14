<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Enum\Food\Seikyu\TorikomiStatus;
use App\Common\Enum\Food\Seikyu\OnOff;
use App\Common\Enum\Food\Seikyu\ApprovalFlowShubetsu;

/**
 * 発行TOPのDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 村上瑞那(SYSCON)
 */
class Ashw010Dao extends BaseSeikyuDao
{

    /**
     * エラー件数(買掛締)の取得
     *
     * @return array 検索結果
     * @throws AspitException DBエラー発生時
     */
    public function getTaishoKikan(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    Convert(varchar(10), DateAdd(m, -1, GETDATE()), 111) AS [対象期間_開始]
    ,Convert(varchar(10), GETDATE(), 111) AS [対象期間_終了]
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * エラー件数(買掛締)の取得
     *
     * @param array $arrSearchParams 検索条件
     * @param string $strSearchSt 検索開始年月日
     * @param string $strSearchEd 検索終了年月日
     * @return array 検索結果
     * @throws AspitException DBエラー発生時
     */
    public function getErrorCountKaikakeShime(array $arrSearchParams, string $strSearchSt, string $strSearchEd): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    COUNT(*) AS [件数]
FROM [dbo].[T_ASPIT受発注取込] WITH (NOLOCK)
WHERE [発行元階層1CD] = :kigyouCD
    AND [買掛締年月日] >= Convert(date, Convert(varchar(10), :searchDateSt, 111))
    AND [買掛締年月日] <= Convert(date, Convert(varchar(10), :searchDateEd, 111))
    AND [取込ｽﾃｰﾀｽ] = :torikomiStatus
    AND [ｴﾗｰ確認ﾌﾗｸﾞ] = :valOff
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CDを制限
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        //検索対象日付
        $objStmt->bindStrValue('searchDateSt', $strSearchSt);
        $objStmt->bindStrValue('searchDateEd', $strSearchEd);
        //定数を変換
        $objStmt->bindIntValue('torikomiStatus', TorikomiStatus::IMPORT_ERROR);
        $objStmt->bindIntValue('valOff', OnOff::OFF);

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * エラー件数(外部請求取込)の取得
     *
     * @param array $arrSearchParams 検索条件
     * @return array 検索結果
     * @throws AspitException DBエラー発生時
     */
    public function getErrorCountGaibuSeikyuTorikomi(array $arrSearchParams): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    COUNT(*) AS [件数]
FROM [dbo].[T_外部請求取込] WITH (NOLOCK)
WHERE [利用者区分] = :riyoukbn
    AND [階層1CD] = :kigyouCD
    AND [登録日時] >= Convert(datetime, Convert(varchar(10), DateAdd(m, -1, GETDATE()), 111) + ' 00:00:00.000')
    AND [登録日時] < Convert(datetime, Convert(varchar(10), DateAdd(d, 1, GETDATE()), 111) + ' 00:00:00.000')
    AND [取込ｽﾃｰﾀｽ] = :torikomiStatus
    AND [ｴﾗｰ確認ﾌﾗｸﾞ] = :valOff
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        //ログインユーザで利用者区分を制限
        $objStmt->bindIntValue('riyoukbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CDを制限
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        //定数を変換
        $objStmt->bindIntValue('torikomiStatus', TorikomiStatus::IMPORT_ERROR);
        $objStmt->bindIntValue('valOff', OnOff::OFF);

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * データ件数(請求データ取込)の取得
     *
     * @param array $arrSearchParams 検索条件
     * @param int $intNyuryokuKbn 入力区分条件の指定
     * @return array 検索結果
     * @throws AspitException DBエラー発生時
     */
    public function getDataCountSeikyuDataTorikomi(array $arrSearchParams, int $intNyuryokuKbn): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    COUNT(*) AS [件数]
FROM [dbo].[T_請求] WITH (NOLOCK)
WHERE [利用者区分] = :riyoukbn
    AND [階層1CD] = :kigyouCD
    AND [登録日時] >= Convert(datetime, Convert(varchar(10), DateAdd(m, -1, GETDATE()), 111) + ' 00:00:00.000')
    AND [登録日時] < Convert(datetime, Convert(varchar(10), DateAdd(d, 1, GETDATE()), 111) + ' 00:00:00.000')
    AND [最新ﾌﾗｸﾞ] = :valOn
    AND [削除ﾌﾗｸﾞ] = :valOff
	AND [入力区分] = :NyuryokuKbn
SQL;
        //echo $strSql;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        //ログインユーザで利用者区分を制限
        $objStmt->bindIntValue('riyoukbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CDを制限
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        //入力区分の指定
        $objStmt->bindIntValue('NyuryokuKbn', $intNyuryokuKbn);
        //定数を変換
        $objStmt->bindIntValue('valOn', OnOff::ON);
        $objStmt->bindIntValue('valOff', OnOff::OFF);

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * データ件数(承認状況 - あなたへのお知らせ)の取得
     *
     * @param array $arrSearchParams 検索条件
     * @param array $arrHakkoStatus 発行ｽﾃｰﾀｽ条件の指定
     * @return array 検索結果
     * @throws AspitException DBエラー発生時
     */
    public function getDataCountSyoninJokyoNewsYou(array $arrSearchParams, array $arrHakkoStatus): array
    {
        //発行ｽﾃｰﾀｽ条件の条件文を作成する
        $strArgHakkoStatus = "";
        foreach ($arrHakkoStatus as $value){
            if ($strArgHakkoStatus === "")
            {
                $strArgHakkoStatus = $strArgHakkoStatus . "    AND ( [請求].[発行ｽﾃｰﾀｽ] = " .$value;
            }
            else
            {
                $strArgHakkoStatus = $strArgHakkoStatus . " OR [請求].[発行ｽﾃｰﾀｽ] = " .$value;
            }
        }
        $strArgHakkoStatus = $strArgHakkoStatus . " ) ";

        //SQL構築
        $strSql = <<<SQL
SELECT
    COUNT(*) AS [件数]
FROM [dbo].[T_請求] AS [請求] WITH (NOLOCK)
INNER JOIN [dbo].[T_承認ﾌﾛｰ] AS [承認ﾌﾛｰ] WITH (NOLOCK)
	ON	[請求].[利用者区分] = [承認ﾌﾛｰ].[利用者区分]
	AND	[請求].[階層1CD] = [承認ﾌﾛｰ].[階層1CD]
	AND	[請求].[請求書番号] = [承認ﾌﾛｰ].[請求書番号]
WHERE [請求].[利用者区分] = :riyoukbn
    AND [請求].[階層1CD] = :kigyouCD_1
    AND [請求].[最新ﾌﾗｸﾞ] = :valOn_1
    AND [請求].[削除ﾌﾗｸﾞ] = :valOff
SQL;
        $strSql = $strSql .$strArgHakkoStatus;
        $strSql = $strSql .<<<SQL
    AND [承認ﾌﾛｰ].[種別] = :shubetsuKbn
	AND [承認ﾌﾛｰ].[最新ﾌﾗｸﾞ] = :valOn_2
    AND [承認ﾌﾛｰ].[承認ﾕｰｻﾞID] = :userID
    AND [承認ﾌﾛｰ].[承認階層1CD] = :kigyouCD_2
    AND [承認ﾌﾛｰ].[承認階層2CD] = :tenpoCD
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        //ログインユーザで利用者区分を制限
        $objStmt->bindIntValue('riyoukbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CDを制限
        $objStmt->bindIntValue('kigyouCD_1', $this->getAspitSession()->workComCode());
        $objStmt->bindIntValue('kigyouCD_2', $this->getAspitSession()->workComCode());
        //ログインユーザでﾕｰｻﾞIDを制限
        $objStmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        //ログインユーザで店舗CDを制限
        $objStmt->bindIntValue('tenpoCD', $this->getAspitSession()->workBrcCode());
        //定数を変換
        $objStmt->bindIntValue('shubetsuKbn', ApprovalFlowShubetsu::HAKKO);
        $objStmt->bindIntValue('valOn_1', OnOff::ON);
        $objStmt->bindIntValue('valOn_2', OnOff::ON);
        $objStmt->bindIntValue('valOff', OnOff::OFF);
        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * データ件数(承認状況 - 全量分のお知らせ)の取得
     *
     * @param array $arrSearchParams 検索条件
     * @param array $arrHakkoStatus 発行ｽﾃｰﾀｽ条件の指定
     * @return array 検索結果
     * @throws AspitException DBエラー発生時
     */
    public function getDataCountSyoninJokyoNewsAll(array $arrSearchParams, array $arrHakkoStatus): array
    {
        //発行ｽﾃｰﾀｽ条件の条件文を作成する
        $strArgHakkoStatus = "";
        foreach ($arrHakkoStatus as $value){
            if ($strArgHakkoStatus === "")
            {
                $strArgHakkoStatus = $strArgHakkoStatus . "    AND ( [発行ｽﾃｰﾀｽ] = " .$value;
            }
            else
            {
                $strArgHakkoStatus = $strArgHakkoStatus . " OR [発行ｽﾃｰﾀｽ] = " .$value;
            }
        }
        $strArgHakkoStatus = $strArgHakkoStatus . " ) ";

        //SQL構築
        $strSql = <<<SQL
SELECT
    COUNT(*) AS [件数]
FROM [dbo].[T_請求] AS [請求] WITH (NOLOCK)
INNER JOIN [dbo].[T_承認ﾌﾛｰ] AS [承認ﾌﾛｰ] WITH (NOLOCK)
	ON	[請求].[利用者区分] = [承認ﾌﾛｰ].[利用者区分]
	AND	[請求].[階層1CD] = [承認ﾌﾛｰ].[階層1CD]
	AND	[請求].[請求書番号] = [承認ﾌﾛｰ].[請求書番号]
WHERE [請求].[利用者区分] = :riyoukbn
    AND [請求].[階層1CD] = :kigyouCD
    AND [請求].[最新ﾌﾗｸﾞ] = :valOn
    AND [請求].[削除ﾌﾗｸﾞ] = :valOff
    AND [承認ﾌﾛｰ].[種別] = :shubetsuKbn
	AND [承認ﾌﾛｰ].[最新ﾌﾗｸﾞ] = :valOn_2
SQL;
        $strSql = $strSql .$strArgHakkoStatus;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        //ログインユーザで利用者区分を制限
        $objStmt->bindIntValue('riyoukbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CDを制限
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        //定数を変換
        $objStmt->bindIntValue('valOn', OnOff::ON);
        $objStmt->bindIntValue('valOff', OnOff::OFF);
        $objStmt->bindIntValue('shubetsuKbn', ApprovalFlowShubetsu::HAKKO);
        $objStmt->bindIntValue('valOn_2', OnOff::ON);

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * データ件数(公開状況)の取得
     *
     * @param array $arrSearchParams 検索条件
     * @param string $intHakkoStatus 発行ｽﾃｰﾀｽ条件の指定
     * @return array 検索結果
     * @throws AspitException DBエラー発生時
     */
    public function getDataCountKokaiJokyo(array $arrSearchParams, int $intHakkoStatus): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    COUNT(*) AS [件数]
FROM [dbo].[T_請求] WITH (NOLOCK)
WHERE [利用者区分] = :riyoukbn
    AND [階層1CD] = :kigyouCD
    AND [登録日時] >= Convert(datetime, Convert(varchar(10), DateAdd(m, -1, GETDATE()), 111) + ' 00:00:00.000')
    AND [登録日時] < Convert(datetime, Convert(varchar(10), DateAdd(d, 1, GETDATE()), 111) + ' 00:00:00.000')
    AND [最新ﾌﾗｸﾞ] = :valOn
    AND [削除ﾌﾗｸﾞ] = :valOff
    AND [発行ｽﾃｰﾀｽ] = :hakkoStatus
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        //ログインユーザで利用者区分を制限
        $objStmt->bindIntValue('riyoukbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CDを制限
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        //発行ｽﾃｰﾀｽの指定
        $objStmt->bindIntValue('hakkoStatus', $intHakkoStatus);
        //定数を変換
        $objStmt->bindIntValue('valOn', OnOff::ON);
        $objStmt->bindIntValue('valOff', OnOff::OFF);

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * データ件数(受取側確認)の取得
     *
     * @param array $arrSearchParams 検索条件
     * @param array $arrUketoriStatus 受取ｽﾃｰﾀｽ条件の指定
     * @return array 検索結果
     * @throws AspitException DBエラー発生時
     */
    public function getDataCountUketoriKakuninJokyo(array $arrSearchParams, array $arrUketoriStatus): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    COUNT(*) AS [件数]
FROM [dbo].[T_請求] WITH (NOLOCK)
WHERE [利用者区分] = :riyoukbn
    AND [階層1CD] = :kigyouCD
    AND [公開日時] >= Convert(datetime, Convert(varchar(10), DateAdd(m, -1, GETDATE()), 111) + ' 00:00:00.000')
    AND [公開日時] < Convert(datetime, Convert(varchar(10), DateAdd(d, 1, GETDATE()), 111) + ' 00:00:00.000')
    AND [最新ﾌﾗｸﾞ] = :valOn
    AND [削除ﾌﾗｸﾞ] = :valOff
SQL;

        $arrSqlConditinos = [];
        foreach ($arrUketoriStatus as $intIdx => $intVal) {
            $arrSqlConditinos[] = ":uketoriStatus{$intIdx}";
        }

        $strSql .= ' AND [受取ｽﾃｰﾀｽ] IN (' . implode (',', $arrSqlConditinos) . ')';

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        //ログインユーザで利用者区分を制限
        $objStmt->bindIntValue('riyoukbn', $this->getAspitSession()->workSeikyuUserType());
        //ログインユーザで企業CDを制限
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());
        //受取ｽﾃｰﾀｽの指定
        foreach ($arrUketoriStatus as $intIdx => $intVal) {
            $objStmt->bindIntValue("uketoriStatus{$intIdx}", $intVal);
        }

        //定数を変換
        $objStmt->bindIntValue('valOn', OnOff::ON);
        $objStmt->bindIntValue('valOff', OnOff::OFF);

        //データ取得
        return $objStmt->selectArrayData();
    }
}