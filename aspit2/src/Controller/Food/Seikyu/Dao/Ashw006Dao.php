<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Seikyu\Dao;

//インポート
use App\Common\Dao\Food\Seikyu\BaseSeikyuDao;
use App\Common\Enum\Food\Seikyu\ModuleKind;

/**
 * 承認フロー設定一覧のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class Ashw006Dao extends BaseSeikyuDao
{
    /**
     * M_承認ﾌﾛｰ条件設定マスタ データ取得
     *
     * @return array M_承認ﾌﾛｰ条件設定マスタ データ配列
     */
    public function getShoninFlowJouken(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
        [発行種別]
        ,[承認階層1CD]
        ,[承認階層2CD]
        ,[承認階層3CD]
        ,[評価順]
        ,[承認ﾙｰﾄID]
        ,[行No]
FROM [dbo].[M_承認ﾌﾛｰ条件設定] WITH (NOLOCK)
WHERE   [階層1CD] = :kigyouCD
AND     [利用者区分] = :riyouKbn
AND     [種別] = :kind
AND     [承認利用者区分] IS NOT NULL
ORDER BY [評価順]
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * M_承認ﾌﾛｰ条件設定マスタ 全ての条件に当てはまらない場合のルート設定はあるかのチェック
     *
     * @return bool true/データなし false/データあり
     */
    public function chkRouteBasic(): bool
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
        *
FROM [dbo].[M_承認ﾌﾛｰ条件設定] WITH (NOLOCK)
WHERE   [階層1CD] = :kigyouCD
AND     [利用者区分] = :riyouKbn
AND     [種別] = :kind
AND     [承認利用者区分] IS NULL
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);

        //データ取得
        if(!$objStmt->executeSql())
        {
            return true;
        }
        return false;
    }

    /**
     * M_承認ﾌﾛｰ条件設定マスタ 全ての条件に当てはまらない場合の承認ﾙｰﾄID
     *
     * @return string 承認ﾙｰﾄID
     */
    public function getRouteBasic(): string
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
        [承認ﾙｰﾄID]
FROM [dbo].[M_承認ﾌﾛｰ条件設定] WITH (NOLOCK)
WHERE   [階層1CD] = :kigyouCD
AND     [利用者区分] = :riyouKbn
AND     [種別] = :kind
AND     [承認利用者区分] IS NULL
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);

        //データ取得
        return $objStmt->selectFirstData();
    }

    /**
     * M_承認ﾙｰﾄマスタ データ取得
     *
     * @return array M_承認ﾙｰﾄマスタ データ配列
     */
    public function getShoninRoute(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
        [承認ﾙｰﾄID]
        ,[承認ﾙｰﾄ名]
FROM [dbo].[M_承認ﾙｰﾄ] WITH (NOLOCK)
WHERE [階層1CD] = :kigyouCD
AND [利用者区分] = :riyouKbn
AND [種別] = :kind
ORDER BY [承認ﾙｰﾄID]
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);

        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['承認ﾙｰﾄID']] = $item['承認ﾙｰﾄ名'];
        }
        return $arrRet;
    }

    /**
     * M_請求階層1マスタ ログインユーザの企業データ取得
     *
     * @return array M_請求階層1マスタ データ配列
     */
    public function getMyKigyoData(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [階層1CD]
    ,[名称]
FROM [dbo].[M_請求階層1] WITH (NOLOCK)
WHERE [利用者区分] = :riyouKbn
AND [階層1CD] = :kigyouCD
ORDER BY [階層1CD]
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //データ取得
        $arrData = $objStmt->selectArrayData();

        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['階層1CD']] = $item['名称'];
        }
        return $arrRet;
    }

    /**
     * M_請求階層2マスタ ログインユーザが所属する企業の店舗データ取得
     *
     * @return array M_請求階層2マスタ データ配列
     */
    public function getMyTempoData(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [階層1CD]
    ,[階層2CD]
    ,[名称]
FROM [dbo].[M_請求階層2] WITH (NOLOCK)
WHERE [利用者区分] = :riyouKbn
AND [階層1CD] = :kigyouCD
ORDER BY [階層1CD]
        ,[階層2CD]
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
     * M_請求階層1マスタ ログインユーザが所属する企業の部門データ取得
     *
     * @return array M_請求階層3マスタ データ配列
     */
    public function getMyBumonData(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [階層1CD]
    ,[階層2CD]
    ,[階層3CD]
    ,[名称]
FROM [dbo].[M_請求階層3] WITH (NOLOCK)
WHERE [利用者区分] = :riyouKbn
AND [階層1CD] = :kigyouCD
ORDER BY [階層1CD]
        ,[階層2CD]
        ,[階層3CD]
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
     * M_請求階層1マスタ データ取得
     *
     * @return array M_請求階層1マスタ データ配列
     */
    public function getKigyoData(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
        [M_請求階層1].[階層1CD]
        ,[M_請求階層1].[名称]
FROM [dbo].[M_請求階層1] WITH (NOLOCK)
LEFT JOIN [dbo].[M_請求書契約]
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
        $arrData = $objStmt->selectArrayData();

        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['階層1CD']] = $item['名称'];
        }
        return $arrRet;
    }

    /**
     * M_請求階層2 データ取得
     *
     * @return array M_請求階層2 データ配列
     */
    public function getTempoData(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
        [M_請求階層2].[階層1CD]
        ,[M_請求階層2].[階層2CD]
        ,[M_請求階層2].[名称]
FROM [dbo].[M_請求階層2] WITH (NOLOCK)
LEFT JOIN [dbo].[M_請求書契約]
ON [M_請求書契約].[受取先利用者区分] = [M_請求階層2].[利用者区分]
AND [M_請求書契約].[受取先階層1CD] = [M_請求階層2].[階層1CD]
WHERE [M_請求書契約].[利用者区分] = :riyouKbn
AND [M_請求書契約].[階層1CD] = :kigyouCD
ORDER BY [M_請求階層2].[階層1CD]
        , [M_請求階層2].[階層2CD]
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
     * M_請求階層3 データ取得
     *
     * @return array M_請求階層3 データ配列
     */
    public function getBumonData(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
        [M_請求階層3].[階層1CD]
        ,[M_請求階層3].[階層2CD]
        ,[M_請求階層3].[階層3CD]
        ,[M_請求階層3].[名称]
FROM [dbo].[M_請求階層3] WITH (NOLOCK)
LEFT JOIN [dbo].[M_請求書契約]
ON [M_請求書契約].[受取先利用者区分] = [M_請求階層3].[利用者区分]
AND [M_請求書契約].[受取先階層1CD] = [M_請求階層3].[階層1CD]
WHERE [M_請求書契約].[利用者区分] = :riyouKbn
AND [M_請求書契約].[階層1CD] = :kigyouCD
ORDER BY [M_請求階層3].[階層1CD]
        , [M_請求階層3].[階層2CD]
        , [M_請求階層3].[階層3CD]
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
     * M_請求書契約マスタ 受取先利用者区分取得
     *
     * @param array $arrPostParams 登録データ配列
     * @param int $intNum 行番号
     * @return string M_請求書契約マスタ 受取先利用者区分
     */
    public function getUketoriKigyoKubun(array $arrPostParams, int $intNum): string
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
         [受取先利用者区分]
FROM [dbo].[M_請求書契約] WITH (NOLOCK)
WHERE   [階層1CD] = :kigyouCD
AND     [利用者区分] = :riyouKbn
AND     [受取先階層1CD] = :kaisou1
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //階層1CD
        $objStmt->bindStrValue('kaisou1', $arrPostParams['sel_Kigyo'. $intNum]);

        return $objStmt->selectFirstData();
    }

    /**
     * M_承認ﾌﾛｰ条件設定 登録
     *
     * @param array $arrDataParam 登録データ配列
     * @return int 登録件数
     */
    public function insertShouninJouken(array $arrPostParams): int
    {
        //SQL構築
        $strSql = <<<SQL
INSERT INTO [dbo].[M_承認ﾌﾛｰ条件設定] (
    [種別]
    ,[階層1CD]
    ,[利用者区分]
    ,[行No]
    ,[承認利用者区分]
    ,[発行種別]
    ,[承認階層1CD]
    ,[承認階層2CD]
    ,[承認階層3CD]
    ,[評価順]
    ,[承認ﾙｰﾄID]
    ,[登録ﾕｰｻﾞID]
    ,[登録日時]
    ,[更新ﾕｰｻﾞID]
    ,[更新日時]
) VALUES (
    :kind
    , :kigyouCD
    , :riyouKbn
    , :gyouNo
    , :shouninRiyouKbn
    , :syubetsu
    , :kigyo
    , :tempo
    , :bumon
    , :hyouka
    , :routeId
    , :insertUserId
    , GetDate()
    , :updateUserId
    , GetDate()
)
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //承認利用者区分
        $objStmt->bindStrValue('shouninRiyouKbn', $arrPostParams['sel_UketoriRiyouKbn']);
        // 行No
        $objStmt->bindStrValue('gyouNo', $arrPostParams['sel_Hyouka']);
        // 発行種別
        $objStmt->bindStrValue('syubetsu', $arrPostParams['sel_Shubetsu']);
        // 承認階層1CD
        $objStmt->bindStrValue('kigyo', $arrPostParams['sel_Kigyo']);
        // 承認階層2CD
        $objStmt->bindStrValue('tempo', $arrPostParams['sel_Tempo']);
        // 承認階層3CD
        $objStmt->bindStrValue('bumon', $arrPostParams['sel_Bumon']);
        // 評価順
        $objStmt->bindStrValue('hyouka', $arrPostParams['sel_Hyouka']);
        // 承認ﾙｰﾄID
        $objStmt->bindStrValue('routeId', $arrPostParams['sel_RouteName']);
        //登録ユーザID
        $objStmt->bindStrValue('insertUserId', $this->getAspitSession()->logonUserId());
        //更新ユーザID
        $objStmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());

        //INSERT実行
        return $objStmt->executeSql();
    }

    /**
     * M_承認ﾌﾛｰ条件設定 全ての条件に当てはまらない場合の承認条件
     *
     * @param string 最終行番号 登録データ配列
     * @param string 全ての条件に当てはまらない場合のﾙｰﾄ
     * @return int 登録件数
     */
    public function insertShouninJoukenBasic(string $strLastKey, string $strRouteNameBasic): int
    {
        //SQL構築
        $strSql = <<<SQL
INSERT INTO [dbo].[M_承認ﾌﾛｰ条件設定] (
    [種別]
    ,[階層1CD]
    ,[利用者区分]
    ,[行No]
    ,[承認利用者区分]
    ,[発行種別]
    ,[承認階層1CD]
    ,[承認階層2CD]
    ,[承認階層3CD]
    ,[評価順]
    ,[承認ﾙｰﾄID]
    ,[登録ﾕｰｻﾞID]
    ,[登録日時]
    ,[更新ﾕｰｻﾞID]
    ,[更新日時]
) VALUES (
    :kind
    , :kigyouCD
    , :riyouKbn
    , $strLastKey
    , NULL
    , NULL
    , NULL
    , NULL
    , NULL
    , $strLastKey
    , $strRouteNameBasic
    , :insertUserId
    , GetDate()
    , :updateUserId
    , GetDate()
)
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());

        //登録ユーザID
        $objStmt->bindStrValue('insertUserId', $this->getAspitSession()->logonUserId());
        //更新ユーザID
        $objStmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());

        //INSERT実行
        return $objStmt->executeSql();
    }

    /**
     * M_承認ﾌﾛｰ条件設定 削除処理
     *
     * @return int 削除件数
     */
    public function deleteShouninJouken(): int
    {
        //SQL構築
        $strSql = <<<SQL
DELETE [dbo].[M_承認ﾌﾛｰ条件設定]
WHERE  [種別] = :kind
AND [階層1CD] = :kigyouCD
AND [利用者区分] = :riyouKbn
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());

        //DELETE実行
        return $objStmt->executeSql();
    }

    /**
     * M_承認ﾌﾛｰ条件設定 全ての条件に当てはまらない場合のﾙｰﾄ以外すべて削除
     * @param string 全ての条件に当てはまらない場合のﾙｰﾄ
     * @return bool true/失敗 fase/成功
     */
    public function deleteAllShouninJouken(string $strRouteNameBasic): bool
    {
        if(!$this->chkShoninRouteJouken()){
            //SQL構築
            $strSql = <<<SQL
DELETE [dbo].[M_承認ﾌﾛｰ条件設定]
WHERE  [種別] = :kind
AND [階層1CD] = :kigyouCD
AND [利用者区分] = :riyouKbn
AND [承認利用者区分] IS NOT NULL
SQL;
        
            //プリペアドステートメント
            $objStmt = $this->prepare($strSql);
            //種別
            $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);
            //ログインユーザで企業CD制限
            $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
            //ログインユーザで利用者区分制限
            $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
    
            //UPDATE実行
            if(!$objStmt->executeSql())
            {
                return true;
            }
        }
        
        //SQL構築
        $strSql = <<<SQL
UPDATE [dbo].[M_承認ﾌﾛｰ条件設定]
SET [行No] = 1
    ,[承認ﾙｰﾄID] = $strRouteNameBasic
    ,[更新ﾕｰｻﾞID] = :updateUserId
    ,[更新日時] = GetDate()
WHERE  [種別] = :kind
AND [階層1CD] = :kigyouCD
AND [利用者区分] = :riyouKbn
AND [承認利用者区分] IS NULL
SQL;
        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //更新ユーザID
        $objStmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());

        //UPDATE実行
        if(!$objStmt->executeSql())
        {
            return true;
        }

        return false;
    }

    /**
     * M_承認ﾌﾛｰ条件設定マスタ 全ての条件に当てはまらない場合のルート設定以外のデータがあるかのチェック
     *
     * @return bool true/データなし false/データあり
     */
    public function chkShoninRouteJouken(): bool
    {
        //SQL構築
        $strSql = <<<SQL

SELECT
    *
FROM [dbo].[M_承認ﾌﾛｰ条件設定] WITH (NOLOCK)
WHERE  [種別] = :kind
    AND [階層1CD] = :kigyouCD
    AND [利用者区分] = :riyouKbn
    AND [承認利用者区分] IS NOT NULL
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);

        //データ取得
        if(!$objStmt->executeSql())
        {
            return true;
        }
        return false;
    }
}
