<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Enum\Food\Seikyu\OnOff;
use App\Common\Enum\Food\Seikyu\ApprovalFlowShubetsu;
use App\Common\Enum\Food\Seikyu\ModuleKind;
use App\Common\Enum\Food\Seikyu\SeikyuPattern;

/**
 * 受取TOPのDAOクラス
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class Asuw006Dao extends BaseSeikyuDao
{

    /**
     * 対象期間の取得
     *
     * @return array 検索結果
     * @throws AspitException DBエラー発生時
     */
    public function getTaishoKikan(): array
    {
        // SQL構築
        $strSql = <<<SQL
SELECT
    Convert(varchar(10), DateAdd(m, -1, GETDATE()), 111) AS [対象期間_開始]
    ,Convert(varchar(10), GETDATE(), 111) AS [対象期間_終了]
SQL;
        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        // データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * 請求書状況－全量分(ステータス指定)のお知らせ件数の取得
     *
     * @param array $arrSearchParams 検索条件
     * @param array $arrUketoriStatus 受取ステータス
     * @param bool $bolAllKaisoFlg 全階層閲覧フラグ
     * @return array 検索結果
     * @throws AspitException DBエラー発生時
     */
    public function getDataCountSeikyuDataSelectUketoriStatusAll(array $arrSearchParams, array $arrUketoriStatus, bool $bolAllKaisoFlg): array
    {
        // 受取ｽﾃｰﾀｽ条件の条件文を作成する
        $strArgUketoriStatus = "";
        foreach( $arrUketoriStatus as $value ){
            if( $strArgUketoriStatus === "" ){
                $strArgUketoriStatus = $strArgUketoriStatus . " AND ( [T_公開請求].[受取ｽﾃｰﾀｽ] = " .$value;
            } else {
                $strArgUketoriStatus = $strArgUketoriStatus . " OR [T_公開請求].[受取ｽﾃｰﾀｽ] = " .$value;
            }
        }
        $strArgUketoriStatus = $strArgUketoriStatus . " ) ";

        // SQL構築
        $strSql = <<<SQL
SELECT
    COUNT(*) AS [件数]
FROM [dbo].[T_公開請求] WITH (NOLOCK)
WHERE [受取先利用者区分] = :riyoukbn
    AND [受取先階層1CD] = :kigyouCD
SQL;

        // 全階層閲覧フラグがオフの時、受取先階層2CDと請求書出力ﾊﾟﾀｰﾝの条件を追加
        if( !$bolAllKaisoFlg ){
            $strSql .= " AND [受取先階層2CD] = :kaisou2CD";
            $strSql .= " AND [請求書出力ﾊﾟﾀｰﾝ] != :seikyuPattern01";
            $strSql .= " AND [請求書出力ﾊﾟﾀｰﾝ] != :seikyuPattern02";
        }

        $strSql = $strSql .<<<SQL

    AND [公開日時] >= Convert(datetime, Convert(varchar(10), DateAdd(m, -1, GETDATE()), 111) + ' 00:00:00.000')
    AND [公開日時] < Convert(datetime, Convert(varchar(10), DateAdd(d, 1, GETDATE()), 111) + ' 00:00:00.000')
    AND [最新ﾌﾗｸﾞ] = :valOn
    AND [削除ﾌﾗｸﾞ] = :valOff
SQL;
        $strSql = $strSql .$strArgUketoriStatus;

        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        // ログインユーザで利用者区分を制限
        $objStmt->bindIntValue('riyoukbn', $this->getAspitSession()->workSeikyuUserType());
        // ログインユーザで企業CDを制限
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());

        // 全階層閲覧フラグがオフの時、店舗CDと請求書出力ﾊﾟﾀｰﾝを制限
        if( !$bolAllKaisoFlg ){
            $objStmt->bindIntValue('kaisou2CD', $this->getAspitSession()->workBrcCode());
            $objStmt->bindStrValue('seikyuPattern01', SeikyuPattern::A);
            $objStmt->bindStrValue('seikyuPattern02', SeikyuPattern::D);
        }

        // 定数を変換
        $objStmt->bindIntValue('valOn', OnOff::ON);
        $objStmt->bindIntValue('valOff', OnOff::OFF);

        // データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * 承認状況－あなたへのお知らせ件数の取得(承認待ち、差戻)
     *
     * @param array $arrSearchParams 検索条件
     * @param array $arrUketoriStatus 受取ｽﾃｰﾀｽ条件の指定
     * @param bool $bolAllKaisoFlg 全階層閲覧フラグ
     * @return array 検索結果
     * @throws AspitException DBエラー発生時
     */
    public function getDataCountSyouninJokyoNewsYou(array $arrSearchParams, array $arrUketoriStatus, bool $bolAllKaisoFlg): array
    {
        // 受取ｽﾃｰﾀｽ条件の条件文を作成する
        $strArgUketoriStatus = "";
        foreach( $arrUketoriStatus as $value ){
            if( $strArgUketoriStatus === "" ){
                $strArgUketoriStatus = $strArgUketoriStatus . " AND ( [公開請求].[受取ｽﾃｰﾀｽ] = " .$value;
            } else {
                $strArgUketoriStatus = $strArgUketoriStatus . " OR [公開請求].[受取ｽﾃｰﾀｽ] = " .$value;
            }
        }
        $strArgUketoriStatus = $strArgUketoriStatus . " ) ";

        // SQL構築
        $strSql = <<<SQL
SELECT
    COUNT(*) AS [件数]
FROM [dbo].[T_公開請求] AS [公開請求] WITH (NOLOCK)
INNER JOIN [dbo].[T_承認ﾌﾛｰ] AS [承認ﾌﾛｰ] WITH (NOLOCK)
    ON	[公開請求].[利用者区分] = [承認ﾌﾛｰ].[利用者区分]
    AND	[公開請求].[階層1CD] = [承認ﾌﾛｰ].[階層1CD]
    AND	[公開請求].[請求書番号] = [承認ﾌﾛｰ].[請求書番号]
WHERE [公開請求].[受取先利用者区分] = :riyoukbn
    AND [公開請求].[受取先階層1CD] = :kigyouCD_1
    AND [公開請求].[最新ﾌﾗｸﾞ] = :valOn_1
    AND [公開請求].[削除ﾌﾗｸﾞ] = :valOff
SQL;

        // 全階層閲覧フラグがオフの時、請求書出力ﾊﾟﾀｰﾝの条件を追加
        if( !$bolAllKaisoFlg ){
            $strSql .= " AND [公開請求].[請求書出力ﾊﾟﾀｰﾝ] != :seikyuPattern01";
            $strSql .= " AND [公開請求].[請求書出力ﾊﾟﾀｰﾝ] != :seikyuPattern02";
        }

        $strSql = $strSql .$strArgUketoriStatus;
        $strSql = $strSql .<<<SQL
    AND [承認ﾌﾛｰ].[種別] = :shubetsuKbn
    AND [承認ﾌﾛｰ].[最新ﾌﾗｸﾞ] = :valOn_2
    AND [承認ﾌﾛｰ].[承認ﾕｰｻﾞID] = :userID
    AND [承認ﾌﾛｰ].[承認階層1CD] = :kigyouCD_2
    AND [承認ﾌﾛｰ].[承認階層2CD] = :tenpoCD
SQL;

        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        // ログインユーザで利用者区分を制限
        $objStmt->bindIntValue('riyoukbn', $this->getAspitSession()->workSeikyuUserType());
        // ログインユーザで企業CDを制限
        $objStmt->bindIntValue('kigyouCD_1', $this->getAspitSession()->workComCode());
        $objStmt->bindIntValue('kigyouCD_2', $this->getAspitSession()->workComCode());
        // ログインユーザでﾕｰｻﾞIDを制限
        $objStmt->bindStrValue('userID', $this->getAspitSession()->logonUserId());
        // ログインユーザで店舗CDを制限
        $objStmt->bindIntValue('tenpoCD', $this->getAspitSession()->workBrcCode());

        // 全階層閲覧フラグがオフの時、請求書出力ﾊﾟﾀｰﾝを制限
        if( !$bolAllKaisoFlg ){
            $objStmt->bindStrValue('seikyuPattern01', SeikyuPattern::A);
            $objStmt->bindStrValue('seikyuPattern02', SeikyuPattern::D);
        }

        
        // 定数を変換
        $objStmt->bindIntValue('shubetsuKbn', ApprovalFlowShubetsu::UKETORI);
        $objStmt->bindIntValue('valOn_1', OnOff::ON);
        $objStmt->bindIntValue('valOn_2', OnOff::ON);
        $objStmt->bindIntValue('valOff', OnOff::OFF);
        // データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * 承認状況－全量分のお知らせ件数の取得(承認待ち、差戻)
     *
     * @param array $arrSearchParams 検索条件
     * @param array $arrUketoriStatus 受取ｽﾃｰﾀｽ条件の指定
     * @param bool $bolAllKaisoFlg 全階層閲覧フラグ
     * @return array 検索結果
     * @throws AspitException DBエラー発生時
     */
    public function getDataCountSyouninJokyoNewsAll(array $arrSearchParams, $arrUketoriStatus, bool $bolAllKaisoFlg): array
    {
        // 受取ｽﾃｰﾀｽ条件の条件文を作成する
        $strArgUketoriStatus = "";
        foreach( $arrUketoriStatus as $value ){
            if( $strArgUketoriStatus === "" ){
                $strArgUketoriStatus = $strArgUketoriStatus . " AND ( [公開請求].[受取ｽﾃｰﾀｽ] = " .$value;
            } else {
                $strArgUketoriStatus = $strArgUketoriStatus . " OR [公開請求].[受取ｽﾃｰﾀｽ] = " .$value;
            }
        }
        $strArgUketoriStatus = $strArgUketoriStatus . " ) ";

        // SQL構築
        $strSql = <<<SQL
SELECT
    COUNT(*) AS [件数]
FROM [dbo].[T_公開請求] AS [公開請求] WITH (NOLOCK)
INNER JOIN [dbo].[T_承認ﾌﾛｰ] AS [承認ﾌﾛｰ] WITH (NOLOCK)
    ON	[公開請求].[利用者区分] = [承認ﾌﾛｰ].[利用者区分]
    AND	[公開請求].[階層1CD] = [承認ﾌﾛｰ].[階層1CD]
    AND	[公開請求].[請求書番号] = [承認ﾌﾛｰ].[請求書番号]
WHERE [公開請求].[受取先利用者区分] = :riyoukbn
    AND [公開請求].[受取先階層1CD] = :kigyouCD
SQL;

    // 全階層閲覧フラグがオフの時、受取先階層2CDと請求書出力ﾊﾟﾀｰﾝの条件を追加
    if( !$bolAllKaisoFlg ){
        $strSql .= " AND [公開請求].[受取先階層2CD] = :kaisou2CD";
        $strSql .= " AND [公開請求].[請求書出力ﾊﾟﾀｰﾝ] != :seikyuPattern01";
        $strSql .= " AND [公開請求].[請求書出力ﾊﾟﾀｰﾝ] != :seikyuPattern02";
    }

    $strSql = $strSql .<<<SQL

    AND [公開請求].[最新ﾌﾗｸﾞ] = :valOn
    AND [公開請求].[削除ﾌﾗｸﾞ] = :valOff
    AND [承認ﾌﾛｰ].[種別] = :shubetsuKbn
    AND [承認ﾌﾛｰ].[最新ﾌﾗｸﾞ] = :valOn_2
SQL;
        $strSql = $strSql .$strArgUketoriStatus;

        // プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        // ログインユーザで利用者区分を制限
        $objStmt->bindIntValue('riyoukbn', $this->getAspitSession()->workSeikyuUserType());
        // ログインユーザで企業CDを制限
        $objStmt->bindIntValue('kigyouCD', $this->getAspitSession()->workComCode());

        // 全階層閲覧フラグがオフの時、店舗CDと請求書出力ﾊﾟﾀｰﾝを制限
        if( !$bolAllKaisoFlg ){
            $objStmt->bindIntValue('kaisou2CD', $this->getAspitSession()->workBrcCode());
            $objStmt->bindStrValue('seikyuPattern01', SeikyuPattern::A);
            $objStmt->bindStrValue('seikyuPattern02', SeikyuPattern::D);
        }

        // 定数を変換
        $objStmt->bindIntValue('valOn', OnOff::ON);
        $objStmt->bindIntValue('valOff', OnOff::OFF);
        $objStmt->bindIntValue('shubetsuKbn', ApprovalFlowShubetsu::UKETORI);
        $objStmt->bindIntValue('valOn_2', OnOff::ON);

        // データ取得
        return $objStmt->selectArrayData();
    }
}
