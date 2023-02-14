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
 * 権限設定マスタ設定一覧のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 0.0.1   作成 by 村上瑞那
 */
class Ashw008Dao extends BaseSeikyuDao
{
    /**
     * M_機能マスタデータ 取得処理
     *
     * @param array $searchParams 検索条件
     */
    public function getKinouData(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
     [機能ID]
     ,[機能名]
     ,[参照フラグ]
     ,[登録フラグ]
     ,[承認フラグ]
     ,[公開フラグ]
     ,[DLフラグ]
FROM [dbo].[M_機能] WITH (NOLOCK)
WHERE [種別] = :kind
ORDER BY [機能ID]
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);
        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * M_ﾛｰﾙマスタデータ取得
     *
     * @return array M_ﾛｰﾙマスタデータ
     */
    public function getRoleData(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
     [利用者区分]
     ,[階層1CD]
     ,[ﾛｰﾙCD]
     ,[ﾛｰﾙ名]
     ,[全階層閲覧ﾌﾗｸﾞ]
FROM [dbo].[M_ﾛｰﾙ] WITH (NOLOCK)
WHERE ([利用者区分] = :riyouKbn
AND   [階層1CD] = :kigyouCD
AND   [種別] = :kind1)
OR    ([利用者区分] = 0
AND   [階層1CD] = 0
AND   [種別] = :kind2)
ORDER BY [利用者区分], [階層1CD], [ﾛｰﾙCD]
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //種別
        $objStmt->bindIntValue('kind1', ModuleKind::HAKKOU);
        //種別
        $objStmt->bindIntValue('kind2', ModuleKind::HAKKOU);

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * M_ﾛｰﾙマスタ ロールCD最大値取得
     *
     * @return string ロールCD最大値
     */
    public function getMaxRoleCd(): string
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
     ISNULL(MAX([ﾛｰﾙCD]), '0')
FROM [dbo].[M_ﾛｰﾙ] WITH (NOLOCK)
WHERE [利用者区分] = :riyouKbn
AND   [階層1CD] = :kigyouCD
AND   [種別] = :kind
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
     * M_ﾛｰﾙ設定マスタデータ 取得処理
     *
     * @param array $searchParams 検索条件
     * @return array 取得データ
     */
    public function getRoleSetteiData(array $arrFirstRoleData): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
     [利用者区分]
    ,[階層1CD]
    ,[ﾛｰﾙCD]
    ,[機能ID]
    ,[参照フラグ]
    ,[登録フラグ]
    ,[承認フラグ]
    ,[公開フラグ]
    ,[DLフラグ]
FROM [dbo].[M_ﾛｰﾙ設定] WITH (NOLOCK)
WHERE [利用者区分] = :riyouKbn
AND   [階層1CD] = :kigyoCD
AND   [ﾛｰﾙCD] = :roleCD
AND   [種別] = :kind
ORDER BY [機能ID]
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        //ログインユーザで企業CD制限
        if(array_key_exists('階層1CD', $arrFirstRoleData)){
            $objStmt->bindIntValue('kigyoCD', $arrFirstRoleData['階層1CD']);
        }else{
            $objStmt->bindStrValue('kigyoCD', $this->getAspitSession()->workComCode());
        }
        //ログインユーザで利用者区分制限
        if(array_key_exists('利用者区分', $arrFirstRoleData)){
            $objStmt->bindIntValue('riyouKbn', $arrFirstRoleData['利用者区分']);
        }else{
            $objStmt->bindStrValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        }

        // ロールコード
        $objStmt->bindIntValue('roleCD', $arrFirstRoleData['ﾛｰﾙCD']);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * M_機能マスタデータ 機能名取得処理
     *
     * @return array 機能名配列
     */
    public function getKinouName(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT
    [機能ID]
    ,[機能名]
FROM [dbo].[M_機能] WITH (NOLOCK)
WHERE [種別] = :kind
ORDER BY [ｿｰﾄNo]
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);
        //データ取得
        $arrData = $objStmt->selectArrayData();
        $arrRet = [];
        foreach($arrData as $item) {
            $arrRet[$item['機能ID']] = $item['機能名'];
        }
        return $arrRet;
    }

    /**
     * M_ﾛｰﾙテーブル 登録 ﾛｰﾙ名が新規入力の場合
     *
     * @param string $strRoleCd
     * @param array $arrPostParams
     * @return int 登録件巣
     */
    public function insertRole(string $strRoleCd, array $arrPostParams): int
    {
        //SQL構築
        $strSql = <<<SQL
INSERT INTO [dbo].[M_ﾛｰﾙ] (
    [利用者区分]
    ,[階層1CD]
    ,[種別]
    ,[ﾛｰﾙCD]
    ,[ﾛｰﾙ名]
    ,[全階層閲覧ﾌﾗｸﾞ]
    ,[登録ﾕｰｻﾞID]
    ,[登録日時]
    ,[更新ﾕｰｻﾞID]
    ,[更新日時]
) VALUES (
    :riyouKbn
    , :kigyouCD
    , :kind
    , :roleCD
    , :roleName
    , :etsuranFlg
    , :insertUserId
    , GetDate()
    , :updateUserId
    , GetDate()
)
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);
        // ロールコード
        $objStmt->bindStrValue('roleCD', $strRoleCd);
        // ロール名
        $objStmt->bindStrValue('roleName', $arrPostParams['roleText']);
        // 全階層閲覧ﾌﾗｸﾞ
        if($arrPostParams['chkKengen_all'] === "on"){
            $objStmt->bindStrValue('etsuranFlg', "1");
        } else {
            $objStmt->bindStrValue('etsuranFlg', "0");
        }
        //登録ユーザID
        $objStmt->bindStrValue('insertUserId', $this->getAspitSession()->logonUserId());
        //更新ユーザID
        $objStmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());

        // INSERT実行
        return $objStmt->executeSql();
    }

    /**
     * M_ﾛｰﾙテーブル 更新
     *
     * @param array $arrDataParam 登録データ配列
     * @return int 更新件数
     */
    public function updateRole(array $arrPostParams): int
    {
        //SQL構築
        $strSql = <<<SQL
UPDATE [dbo].[M_ﾛｰﾙ]
SET [ﾛｰﾙ名] = :roleName
    ,[全階層閲覧ﾌﾗｸﾞ] = :etsuranFlg
WHERE [利用者区分] = :riyouKbn
AND [階層1CD] = :kigyouCD
AND [ﾛｰﾙCD] = :roleCd
AND [種別] = :kind
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        // ロール名
        $objStmt->bindStrValue('roleName', $arrPostParams['roleText']);
        // 全階層閲覧ﾌﾗｸﾞ
        if($arrPostParams['chkKengen_all'] === "on"){
            $objStmt->bindStrValue('etsuranFlg', "1");
        } else {
            $objStmt->bindStrValue('etsuranFlg', "0");
        }
        // ロールCD
        $objStmt->bindStrValue('roleCd', $arrPostParams['ﾛｰﾙCD']);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);

        // UPDATE実行
        return $objStmt->executeSql();
    }


    /**
     * M_ﾛｰﾙ設定 削除処理
     *
     * @param array $arrPostParams
     * @return int 削除件数
     */
    public function deleteRoleSettei(array $arrPostParams): int
    {
        //SQL構築
        $strSql = <<<SQL
DELETE [dbo].[M_ﾛｰﾙ設定]
WHERE [階層1CD] = :kigyouCD
AND   [利用者区分] = :riyouKbn
AND   [ﾛｰﾙCD] = :roleCd
AND   [種別] = :kind
SQL;

        // 機能IDをキーに追加
        $arrDelKinouIds = [];
        if (isset($arrPostParams['kinouIDs'])) {
            $arrAddWheres = [];
            foreach ($arrPostParams['kinouIDs'] as $idx => $kinouId) {
                $arrAddWheres[] = "[機能ID] = :kinouID{$idx}";
                $arrDelKinouIds[] = ['key' => "kinouID{$idx}", 'val' => $kinouId];
            }

            $strSql .= ' AND (' . implode(' OR ', $arrAddWheres) . ')';
        }

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        // ロールCD
        $objStmt->bindStrValue('roleCd', $arrPostParams['ﾛｰﾙCD']);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);

        //機能ID
        foreach ($arrDelKinouIds as $row) {
            $objStmt->bindStrValue($row['key'], $row['val']);
        }

        //DELETE実行
        return $objStmt->executeSql();
    }

    /**
     * M_ﾛｰﾙ設定 登録
     *
     * @param array $arrInsertData
     * @param string $strRoleCd
     * @return int 登録件数
     */
    public function insertRoleSettei(array $arrInsertData, string $strRoleCd): int
    {
        //SQL構築
        $strSql = <<<SQL
INSERT INTO [dbo].[M_ﾛｰﾙ設定] (
    [利用者区分]
    ,[階層1CD]
    ,[種別]
    ,[ﾛｰﾙCD]
    ,[機能ID]
    ,[参照フラグ]
    ,[登録フラグ]
    ,[承認フラグ]
    ,[公開フラグ]
    ,[DLフラグ]
    ,[登録ﾕｰｻﾞID]
    ,[登録日時]
    ,[更新ﾕｰｻﾞID]
    ,[更新日時]
) VALUES (
    :riyouKbn
    , :kigyouCD
    , :kind
    , :roleCd
    , :kinouId
    , :sanshoFlg
    , :tourokuFlg
    , :shouninFlg
    , :koukaiFlg
    , :dlFlg
    , :insertUserId
    , GetDate()
    , :updateUserId
    , GetDate()
)
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        // ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        // ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        // 種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);
        // ロールCD
        $objStmt->bindStrValue('roleCd', $strRoleCd);
        // 機能ID
        $objStmt->bindStrValue('kinouId', $arrInsertData['kinouID']);
        // 参照フラグ
        if($arrInsertData['chkSansho'] === "on"){
            $objStmt->bindStrValue('sanshoFlg', "1");
        } else {
            $objStmt->bindStrValue('sanshoFlg', "0");
        }
        // 登録フラグ
        if($arrInsertData['chkTouroku'] === "on"){
            $objStmt->bindStrValue('tourokuFlg', "1");
        } else {
            $objStmt->bindStrValue('tourokuFlg', "0");
        }
        // 承認フラグ
        if($arrInsertData['chkShounin'] === "on"){
            $objStmt->bindStrValue('shouninFlg', "1");
        } else {
            $objStmt->bindStrValue('shouninFlg', "0");
        }
        // 公開フラグ
        if($arrInsertData['chkKoukai'] === "on"){
            $objStmt->bindStrValue('koukaiFlg', "1");
        } else {
            $objStmt->bindStrValue('koukaiFlg', "0");
        }
        // DLフラグ
        if($arrInsertData['chkDl'] === "on"){
            $objStmt->bindStrValue('dlFlg', "1");
        } else {
            $objStmt->bindStrValue('dlFlg', "0");
        }
        //登録ユーザID
        $objStmt->bindStrValue('insertUserId', $this->getAspitSession()->logonUserId());
        //更新ユーザID
        $objStmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());

        // INSERT実行
        return $objStmt->executeSql();
    }

    /**
     * M_ﾛｰﾙ 削除処理
     *
     * @param array $arrPostParams
     * @return int 削除件数
     */
    public function deleteRole(array $arrPostParams): int
    {
        //SQL構築
        $strSql = <<<SQL
DELETE [dbo].[M_ﾛｰﾙ]
WHERE [階層1CD] = :kigyouCD
AND   [利用者区分] = :riyouKbn
AND   [ﾛｰﾙCD] = :roleCd
AND   [種別] = :kind
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで利用者区分制限
        $objStmt->bindIntValue('riyouKbn', $this->getAspitSession()->workSeikyuUserType());
        // ロールCD
        $objStmt->bindStrValue('roleCd', $arrPostParams['ﾛｰﾙCD']);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);

        //DELETE実行
        return $objStmt->executeSql();
    }

    /**
     * M_ユーザマスタデータ 取得処理
     *
     * @return array M_ユーザマスタデータ
     */
    public function getUserData(): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT [ﾕｰｻﾞID]
        ,[企業CD]
        ,[利用者区分]
        ,[ﾕｰｻﾞ名]
FROM [dbo].[M_ユーザ]
WHERE [企業CD] = :kigyouCD
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * M_ﾕｰｻﾞ×ﾛｰﾙ 取得処理
     *
     * @param array $arrPostParams
     * @return array M_ﾕｰｻﾞ×ﾛｰﾙ
     */
    public function getUserRole(array $arrPostParams): array
    {
        //SQL構築
        $strSql = <<<SQL
SELECT [ﾕｰｻﾞID]
FROM [dbo].[M_ﾕｰｻﾞ×ﾛｰﾙ]
WHERE [ﾕｰｻﾞ企業CD] = :kigyouCD
AND   [ﾛｰﾙCD] = :roleCd
AND   [種別] = :kind
SQL;

        if (isset($arrPostParams['ﾛｰﾙ利用者区分'])) {
            $strSql .= ' AND [利用者区分] = :userType';
        }

        if (isset($arrPostParams['ﾛｰﾙ階層1CD'])) {
            $strSql .= ' AND [階層1CD] = :hierarchy1Cd';
        }

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);

        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        // ロールCD
        $objStmt->bindStrValue('roleCd', $arrPostParams['ﾛｰﾙCD']);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);

        // 利用者区分
        if (isset($arrPostParams['ﾛｰﾙ利用者区分'])) {
            $objStmt->bindIntValue('userType', $arrPostParams['ﾛｰﾙ利用者区分']);
        }

        // 階層1CD
        if (isset($arrPostParams['ﾛｰﾙ階層1CD'])) {
            $objStmt->bindIntValue('hierarchy1Cd', $arrPostParams['ﾛｰﾙ階層1CD']);
        }

        //データ取得
        return $objStmt->selectArrayData();
    }

    /**
     * M_ﾕｰｻﾞ×ﾛｰﾙ 削除処理
     *
     * @param array $arrPostParams
     * @return int 削除件数
     */
    public function deleteUserRole(array $arrPostParams): int
    {
        //SQL構築
        $strSql = <<<SQL
DELETE [dbo].[M_ﾕｰｻﾞ×ﾛｰﾙ]
WHERE [ﾕｰｻﾞ企業CD] = :kigyouCD
AND   [階層1CD] = :kigyoCD1
AND   [利用者区分] = :riyouKbn1
AND   [ﾛｰﾙCD] = :roleCd
AND   [種別] = :kind
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //企業CD制限
        $objStmt->bindStrValue('kigyoCD1', $arrPostParams['階層1CD']);
        //利用者区分制限
        $objStmt->bindIntValue('riyouKbn1', $arrPostParams['利用者区分']);
        // ロールCD
        $objStmt->bindStrValue('roleCd', $arrPostParams['ﾛｰﾙCD']);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);

        //DELETE実行
        return $objStmt->executeSql();
    }

    /**
     * M_ﾕｰｻﾞ×ﾛｰﾙ 登録処理
     *
     * @param array $insertTantoData
     * @param array $arrPostParams
     * @return int 登録件数
     */
    public function insertUserRole(array $insertTantoData, array $arrPostParams): int
    {
        //SQL構築
        $strSql = <<<SQL
INSERT INTO [dbo].[M_ﾕｰｻﾞ×ﾛｰﾙ] (
    [ﾕｰｻﾞ企業CD]
    ,[ﾕｰｻﾞ店舗CD]
    ,[ﾕｰｻﾞID]
    ,[利用者区分]
    ,[階層1CD]
    ,[種別]
    ,[ﾛｰﾙCD]
    ,[登録ﾕｰｻﾞID]
    ,[登録日時]
    ,[更新ﾕｰｻﾞID]
    ,[更新日時]
) VALUES (
    :kigyouCD
    , :num_TenpoCD
    , :userId
    , :riyouKbn1
    , :kigyoCD1
    , :kind
    , :roleCd
    , :insertUserId
    , GetDate()
    , :updateUserId
    , GetDate()
)
SQL;

        //プリペアドステートメント
        $objStmt = $this->prepare($strSql);
        //ログインユーザで企業CD制限
        $objStmt->bindStrValue('kigyouCD', $this->getAspitSession()->workComCode());
        //ログインユーザで店舗CD制限
        $objStmt->bindIntValue('num_TenpoCD', $this->getAspitSession()->workBrcCode());
        //ユーザID
        $objStmt->bindStrValue('userId', $insertTantoData['userId']);
        //企業CD制限
        $objStmt->bindStrValue('kigyoCD1', $arrPostParams['階層1CD']);
        //利用者区分制限
        $objStmt->bindIntValue('riyouKbn1', $arrPostParams['利用者区分']);
        // ロールCD
        $objStmt->bindStrValue('roleCd', $arrPostParams['ﾛｰﾙCD']);
        //種別
        $objStmt->bindIntValue('kind', ModuleKind::HAKKOU);
        //登録ユーザID
        $objStmt->bindStrValue('insertUserId', $this->getAspitSession()->logonUserId());
        //更新ユーザID
        $objStmt->bindStrValue('updateUserId', $this->getAspitSession()->logonUserId());

        //INSERT実行
        return $objStmt->executeSql();
    }
}
