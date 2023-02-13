<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Item\PagingItem;
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Enum\Food\Seikyu\HakkoStatus;

/**
 * 請求書発行利用件数一覧のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class Ashw025Dao extends BaseSeikyuDao
{
    /**
     * 請求階層１マスタデータ 取得処理
     *
     * @return array 階層1CD=>名称のリスト
     */
    public function getSeikyuKaisou1List(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [M_請求階層1].[階層1CD]
    ,[M_請求階層1].[名称]
FROM [dbo].[M_請求書契約] WITH (NOLOCK)
INNER JOIN [dbo].[M_請求階層1] WITH (NOLOCK)
ON [M_請求書契約].[受取先利用者区分] = [M_請求階層1].[利用者区分]
AND [M_請求書契約].[受取先階層1CD] = [M_請求階層1].[階層1CD]
WHERE [M_請求書契約].[利用者区分] = :riyouKbn
AND [M_請求書契約].[階層1CD] = :kigyouCD
ORDER BY [M_請求階層1].[階層1CD]
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * 請求書発行利用件数一覧 取得処理
     *
     * @param array $searchParams
     * @param PagingItem $arrPagingData
     * @return PagingItem ページング情報
     * @throws AspitException DBエラー発生時
     */
    public function selectSeikyuUsednumber(array $searchParams, PagingItem $arrPagingData): PagingItem
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [M_請求階層1].[名称] AS "【受取先名】"
    ,SUM(
        CASE WHEN
            [T_請求].[公開日時] >= DATEADD(month, -2, :txt_ShoriTsuki1)
        AND
            [T_請求].[公開日時] < DATEADD(month, -1, :txt_ShoriTsuki2)
        THEN 1
        ELSE 0
        END) AS "【請求書件数（2か月前）】"
    ,SUM(
        CASE WHEN
            [T_請求].[公開日時] >= DATEADD(month, -1, :txt_ShoriTsuki3)
        AND
            [T_請求].[公開日時] < DATEADD(month, 0, :txt_ShoriTsuki4)
        THEN 1
        ELSE 0
        END) AS "【請求書件数（1か月前）】"
    ,SUM(
        CASE WHEN
            [T_請求].[公開日時] >= DATEADD(month, 0, :txt_ShoriTsuki5)
        AND
            [T_請求].[公開日時] < DATEADD(month, 1, :txt_ShoriTsuki6)
        THEN 1
        ELSE 0
        END) AS "【請求書件数（発行年月）】"
FROM [dbo].[M_請求書契約] WITH (NOLOCK)
INNER JOIN [dbo].[M_請求階層1] WITH (NOLOCK)
    ON [M_請求書契約].[受取先利用者区分] = [M_請求階層1].[利用者区分]
    AND [M_請求書契約].[受取先階層1CD] = [M_請求階層1].[階層1CD]
LEFT JOIN [dbo].[T_請求] WITH (NOLOCK)
    ON [M_請求書契約].[利用者区分] = [T_請求].[利用者区分]
    AND [M_請求書契約].[階層1CD] = [T_請求].[階層1CD]
    AND [M_請求階層1].[利用者区分] = [T_請求].[受取先利用者区分]
    AND [M_請求階層1].[階層1CD] = [T_請求].[受取先階層1CD]
WHERE [M_請求書契約].[利用者区分] = :riyouKbn
    AND [M_請求書契約].[階層1CD] = :kigyouCD
    AND [T_請求].[改訂番号] = 1
    AND [T_請求].[発行ｽﾃｰﾀｽ] = :release
    AND [T_請求].[公開日時] >= DATEADD(month, -2, :txt_ShoriTsuki7)
    AND [T_請求].[公開日時] < DATEADD(month, 1, :txt_ShoriTsuki8)
SQL;
        if($searchParams['sel_UketoriSaki'] !== "0") {
            $strSql .= " AND [M_請求書契約].[受取先階層1CD] = :sel_UketoriSaki ";
        }

        if($searchParams['chk_HakkoKakin'] === "1") {
            $strSql .= " AND [M_請求書契約].[費用負担先] = 1 ";
        }
$strSql .= <<<SQL
GROUP BY [M_請求階層1].[名称]
    ,[M_請求書契約].[受取先利用者区分]
    ,[M_請求書契約].[受取先階層1CD]
ORDER BY "【請求書件数（発行年月）】"
    ,[M_請求書契約].[受取先階層1CD]
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki1', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki2', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki3', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki4', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki5', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki6', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki7', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki8', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで受取先制限
        if($searchParams['sel_UketoriSaki'] !== "0") {
            $objStmt->bindStrValue('sel_UketoriSaki', $searchParams['sel_UketoriSaki']);
        }
        //定数を変換
        $objStmt->bindIntValue('release', HakkoStatus::RELEASE);

        //データ取得
        return $objStmt->selectPageDataForVariable($arrPagingData);
    }

    /**
     * 請求書発行利用件数合計 取得処理
     *
     * @param array $searchParams
     * @return array 仕入先CD=>仕入先略称のリスト
     * @throws AspitException DBエラー発生時
     */
    public function selectSeikyuUsedSum(array $searchParams): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    SUM(
        CASE WHEN
            [T_請求].[公開日時] >= DATEADD(month, -2, :txt_ShoriTsuki1)
        AND
            [T_請求].[公開日時] < DATEADD(month, -1, :txt_ShoriTsuki2)
        THEN 1
        ELSE 0
        END) AS "【請求書件数（2か月前）】"
    ,SUM(
        CASE WHEN
            [T_請求].[公開日時] >= DATEADD(month, -1, :txt_ShoriTsuki3)
        AND
            [T_請求].[公開日時] < DATEADD(month, 0, :txt_ShoriTsuki4)
        THEN 1
        ELSE 0
        END) AS "【請求書件数（1か月前）】"
    ,SUM(
        CASE WHEN
            [T_請求].[公開日時] >= DATEADD(month, 0, :txt_ShoriTsuki5)
        AND
            [T_請求].[公開日時] < DATEADD(month, 1, :txt_ShoriTsuki6)
        THEN 1
        ELSE 0
        END) AS "【請求書件数（発行年月）】"
FROM [dbo].[M_請求書契約] WITH (NOLOCK)
INNER JOIN [dbo].[M_請求階層1] WITH (NOLOCK)
    ON [M_請求書契約].[受取先利用者区分] = [M_請求階層1].[利用者区分]
    AND [M_請求書契約].[受取先階層1CD] = [M_請求階層1].[階層1CD]
LEFT JOIN [dbo].[T_請求] WITH (NOLOCK)
    ON [M_請求書契約].[利用者区分] = [T_請求].[利用者区分]
    AND [M_請求書契約].[階層1CD] = [T_請求].[階層1CD]
    AND [M_請求階層1].[利用者区分] = [T_請求].[受取先利用者区分]
    AND [M_請求階層1].[階層1CD] = [T_請求].[受取先階層1CD]
WHERE [M_請求書契約].[利用者区分] = :riyouKbn
    AND [M_請求書契約].[階層1CD] = :kigyouCD
    AND [T_請求].[改訂番号] = 1
    AND [T_請求].[発行ｽﾃｰﾀｽ] = :release
    AND [T_請求].[公開日時] >= DATEADD(month, -2, :txt_ShoriTsuki7)
    AND [T_請求].[公開日時] < DATEADD(month, 1, :txt_ShoriTsuki8)
SQL;
        if($searchParams['sel_UketoriSaki'] !== "0") {
            $strSql .= " AND [M_請求書契約].[受取先階層1CD] = :sel_UketoriSaki ";
        }
        if($searchParams['chk_HakkoKakin'] === "1") {
            $strSql .= " AND [M_請求書契約].[費用負担先] = 1 ";
        }

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki1', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki2', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki3', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki4', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki5', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki6', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki7', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで締年月制限
        $objStmt->bindStrValue('txt_ShoriTsuki8', $searchParams['txt_ShoriTsukiHi']);
        //パラメータで受取先制限
        if($searchParams['sel_UketoriSaki'] !== "0") {
            $objStmt->bindStrValue('sel_UketoriSaki', $searchParams['sel_UketoriSaki']);
        }
        //定数を変換
        $objStmt->bindIntValue('release', HakkoStatus::RELEASE);

        //データ取得
        return $objStmt->selectArrayData();
    }
}
