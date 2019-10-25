<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「食材承認担当登録」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
class Tmfl51Dao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    /**
     * セッションキャッシュに保持するマスタ情報の取得処理
     *
     * @param  string kigyoCode 企業コード
     * @return string 食材承認ルート設定使用有無
     * @throws AspitNoRecordException レコードなし時。null時
     * @throws AspitDatabaseException DBエラー発生時
     *
     */
    public function selectMRouteSetting(): string
    {
        //SQL構築
        $sql = 'SELECT [食材承認ルート設定使用段階] 
                FROM [M_企業修正] WITH(NOLOCK)
                WHERE [企業CD] = :kigyoCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * 明細データ取得処理
     *
     * @param  array $criteria 検索フォームの情報
     * @return array 明細データ
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectMeisaiData(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
              SELECT 
                CASE WHEN ISNULL( 関連付け設定.関連付け設定有無, '0' ) = '0' THEN 0 ELSE 1 END AS 関連付け設定有無
               ,CASE WHEN ISNULL( 他関連付け設定.他関連付け設定有無, '0' ) = '0' THEN 0 ELSE 1 END AS 他関連付け設定有無
               ,CASE WHEN ISNULL( ルート設定.ルート設定有無, 0 ) = 0 THEN 0 ELSE 1 END AS ルート設定有無
               ,[M_ユーザ].[ﾕｰｻﾞID]
               ,[M_ユーザ].[店舗名称] AS 本部名
               ,[M_ユーザ].[ﾕｰｻﾞ名]
               FROM [M_ユーザ] WITH(NOLOCK)
               LEFT JOIN (
             SELECT DISTINCT	[M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID] AS 関連付け設定有無
               FROM [M_食材承認担当ユーザ関連付け] WITH(NOLOCK)
              WHERE [M_食材承認担当ユーザ関連付け].[企業CD] = :kigyoCode_1
                AND [M_食材承認担当ユーザ関連付け].[食材承認担当CD] = :settingShonintantoCode_1
               ) AS 関連付け設定
                 ON [M_ユーザ].[ﾕｰｻﾞID] =  関連付け設定.関連付け設定有無
               LEFT JOIN (
             SELECT DISTINCT [M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID] AS 他関連付け設定有無
               FROM [M_食材承認担当ユーザ関連付け] WITH(NOLOCK)
              WHERE [M_食材承認担当ユーザ関連付け].[企業CD] = :kigyoCode_2
                AND [M_食材承認担当ユーザ関連付け].[食材承認担当CD] <> :settingShonintantoCode_2
                AND :settingShonintantoCode_3 > 0
               ) AS 他関連付け設定	
                 ON [M_ユーザ].[ﾕｰｻﾞID] = 他関連付け設定.他関連付け設定有無
               LEFT JOIN (
             SELECT DISTINCT [M_食材承認ルート設定].[食材承認担当CD] AS ルート設定有無
               FROM [M_食材承認ルート設定] WITH(NOLOCK)
              WHERE [M_食材承認ルート設定].[企業CD] = :kigyoCode_3
               ) AS ルート設定
                 ON ルート設定.ルート設定有無 = :settingShonintantoCode_4
              WHERE [M_ユーザ].[企業CD] = :kigyoCode_4
                AND [M_ユーザ].[利用者区分] = 3
SQL;

        //入力フォームより検索条件絞込
        if ($criteria['userId'] !== "") {
            //ユーザID
            $sql .= ' AND [M_ﾕｰｻﾞ].[ﾕｰｻﾞID] LIKE :userId';
        }
        if ($criteria['userName_honbuName'] !== "") {
            //ユーザ名/本部名
            $sql .= ' AND ([M_ﾕｰｻﾞ].[店舗名称] LIKE :userName_honbuName_1'
                . '    OR [M_ﾕｰｻﾞ].[ﾕｰｻﾞ名] LIKE :userName_honbuName_2 )';
        }
        if ($criteria['relation_information'] === ExistsFilter::EXISTS) {
            //ユーザIDとの関連付け:設定済
            $sql .= " AND ISNULL( 関連付け設定.関連付け設定有無, '0' ) != '0'";
        } else if ($criteria['relation_information'] === ExistsFilter::NOT_EXISTS) {
            //ユーザIDとの関連付け:未設定
            $sql .= " AND ISNULL( 関連付け設定.関連付け設定有無, '0' ) = '0'";
        }

        $sql .= " ORDER BY  CASE WHEN ISNULL( 関連付け設定.関連付け設定有無, '0' ) = '0' THEN 0 ELSE 1 END DESC"
            . ' , [M_ﾕｰｻﾞ].[ﾕｰｻﾞID]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログイン企業CD
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_3', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_4', $this->getAspitSession()->workComCode());
        //引継ぎ値の食材承認担当CD
        $stmt->bindIntValue('settingShonintantoCode_1', $criteria['settingShonintantoCode'] ? $criteria['settingShonintantoCode'] : 0);
        $stmt->bindIntValue('settingShonintantoCode_2', $criteria['settingShonintantoCode'] ? $criteria['settingShonintantoCode'] : 0);
        $stmt->bindIntValue('settingShonintantoCode_3', $criteria['settingShonintantoCode'] ? $criteria['settingShonintantoCode'] : 0);
        $stmt->bindIntValue('settingShonintantoCode_4', $criteria['settingShonintantoCode'] ? $criteria['settingShonintantoCode'] : 0);
        if ($criteria['userId'] !== "") {
            $userId = $this->formatToFuzzySearch($criteria['userId']);
            $stmt->bindStrValue('userId', $userId);
        }
        if ($criteria['userName_honbuName'] !== "") {
            $shonintantoNameLike = $this->formatToFuzzySearch($criteria['userName_honbuName']);
            $stmt->bindStrValue('userName_honbuName_1', $shonintantoNameLike);
            $stmt->bindStrValue('userName_honbuName_2', $shonintantoNameLike);
        }

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 表示外関連付けユーザ存在フラグ取得処理。
     * @param $criteria
     * @param $userIdList
     * @return string 表示外関連付けユーザ存在フラグ
     * @throws AspitNoRecordException レコードなし時。null時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectRouteRelationUserExistFlg($criteria, $userIdList): string
    {
        //SQL構築
        $sql = ' SELECT '
            . '       CASE WHEN COUNT(*) > 0 THEN 1 ELSE 0 END AS 表示外関連付けユーザ存在フラグ'
            . '  FROM [M_ﾕｰｻﾞ] WITH(NOLOCK)'
            . ' INNER JOIN [M_食材承認担当ユーザ関連付け] WITH(NOLOCK)'
            . '    ON [M_ﾕｰｻﾞ].[企業CD] = [M_食材承認担当ユーザ関連付け].[企業CD]'
            . '   AND [M_ﾕｰｻﾞ].[ﾕｰｻﾞID]  = [M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID]'
            . ' WHERE [M_ﾕｰｻﾞ].[企業CD] = :kigyoCode'
            . '   AND [M_ﾕｰｻﾞ].[利用者区分] = 3'
            . '   AND [M_食材承認担当ユーザ関連付け].[食材承認担当CD] = :shonintantoCode'
            . '   AND [M_ﾕｰｻﾞ].[ﾕｰｻﾞID] NOT IN (';
        foreach ($userIdList as $key => $row) {
            $sql .= ($key === 0 ? '' : ',') . ':userId' . $key;
        }
        $sql .= '    )';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shonintantoCode', $criteria['settingShonintantoCode'] ? $criteria['settingShonintantoCode'] : 0);
        foreach ($userIdList as $key => $userId) {
            $stmt->bindStrValue('userId' . $key, $userId);
        }
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * 関連付け食材承認担当情報取得処理。
     * @param  array $criteria フォームの情報
     * @return array 関連付け食材承認担当情報
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectShonintantoData($criteria): array
    {
        //SQL構築
        $sql = ' SELECT '
            . '      [M_食材承認担当].[食材承認担当CD]'
            . '      ,[M_食材承認担当].[食材承認担当名]'
            . '  FROM [M_食材承認担当] WITH(NOLOCK)'
            . ' INNER JOIN [M_食材承認担当ユーザ関連付け] WITH(NOLOCK)'
            . '    ON [M_食材承認担当].[企業CD] = [M_食材承認担当ユーザ関連付け].[企業CD]'
            . '   AND [M_食材承認担当].[食材承認担当CD] = [M_食材承認担当ユーザ関連付け].[食材承認担当CD]'
            . ' WHERE [M_食材承認担当].[企業CD] = :kigyoCode'
            . '   AND [M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID] = :userId'
            . '   AND [M_食材承認担当].[食材承認担当CD] <> :shonintantoCode'
            . ' ORDER BY [M_食材承認担当].[食材承認担当CD]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $criteria['userId']);
        $stmt->bindIntValue('shonintantoCode', $criteria['settingShonintantoCode']);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 食材承認ﾙｰﾄﾏｽﾀとの関連付け取得処理。
     * @param  string $settingShonintantoCode 削除対象の食材承認担当CD
     * @return array 食材承認ﾙｰﾄﾏｽﾀとの関連付け
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectRouteRelationData($settingShonintantoCode): array
    {
        //SQL構築
        $sql = ' SELECT '
            . '       MAX( CASE WHEN ISNULL([M_食材承認ルート設定].[企業CD], 0) <> 0 THEN 1 ELSE 0 END )'
            . '       AS 食材承認ﾙｰﾄﾏｽﾀとの関連付け'
            . '  FROM [M_食材承認担当] WITH(NOLOCK)'
            . '  LEFT JOIN [M_食材承認ルート設定] WITH(NOLOCK)'
            . '    ON [M_食材承認担当].企業CD = [M_食材承認ルート設定].企業CD'
            . '   AND [M_食材承認担当].食材承認担当CD = [M_食材承認ルート設定].食材承認担当CD'
            . ' WHERE [M_食材承認担当].[企業CD] = :kigyoCode'
            . '   AND [M_食材承認担当].[食材承認担当CD] = :shonintantoCode';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shonintantoCode', $settingShonintantoCode ? $settingShonintantoCode : 0);
        //単一項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_食材承認担当ユーザ関連付け] からの削除処理。
     * @param  array $criteria 削除対象の食材承認担当CD
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteUserRelation($criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_食材承認担当ユーザ関連付け]
 WHERE dbo.[M_食材承認担当ユーザ関連付け].[企業CD] = :kigyoCode
   AND dbo.[M_食材承認担当ユーザ関連付け].[食材承認担当CD] = :shonintantoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shonintantoCode', $criteria['settingShonintantoCode']);
        //削除処理
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     *[M_食材承認担当] からの削除処理。
     * @param array $criteria 削除対象の食材承認担当CD
     * @return int 削除した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteShonintanto($criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_食材承認担当]
 WHERE dbo.[M_食材承認担当].[企業CD] = :kigyoCode
   AND dbo.[M_食材承認担当].[食材承認担当CD] = :shonintantoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shonintantoCode', $criteria['settingShonintantoCode']);
        //削除処理
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 食材承認担当存在チェック処理。
     * @param  string $shonintantoCode 更新(登録) 対象の食材承認担当CD
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistShonintanto($shonintantoCode): bool
    {
        //SQL構築
        $sql = ' SELECT * '
            . '  FROM [M_食材承認担当] WITH(NOLOCK)'
            . ' WHERE [M_食材承認担当].[企業CD] = :kigyoCode'
            . '   AND [M_食材承認担当].[食材承認担当CD] = :shonintantoCode';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shonintantoCode', $shonintantoCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * M_食材承認担当登録処理。
     * @param  array  $criteria       入力フォームの情報
     * @param  string $createDateTime システム日付
     * @return int 実行結果
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function shonintantoInsert($criteria, $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_食材承認担当]
(
[企業CD],
[食材承認担当CD],
[食材承認担当名],
[ﾕｰｻﾞID],
[更新日付]
)
VALUES 
(
:kigyoCode,
:shonintantoCode,
:shonintantoName,
:userId,
:createDateTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shonintantoCode', $criteria['shonintantoCode']);
        $stmt->bindStrValue('shonintantoName', $criteria['shonintantoName']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * M_食材承認担当ユーザ関連付け登録処理。
     * @param  array  $criteria       入力フォームの情報
     * @param  string $createDateTime システム日付
     * @param  array  $insertUserList 更新対象ユーザーID
     * @return int 実行結果
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function shonintantoUserRelationInsert($criteria, $createDateTime, $insertUserList): int
    {
        //SQL構築
        $sql = 'INSERT INTO [M_食材承認担当ユーザ関連付け]'
            . ' ([企業CD]'
            . ' ,[食材承認担当CD]'
            . ' ,[関連付けﾕｰｻﾞID]'
            . ' ,[ﾕｰｻﾞID]'
            . ' ,[更新日付]'
            . ' )'
            . ' VALUES (:dummy,:dummy,:dummy,:dummy,:dummy)';
        foreach ($insertUserList as $key => $insertUserId) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ' ('
                . '  :kigyoCode' . $key
                . ', :shonintantoCode' . $key
                . ', :relationUserId' . $key
                . ', :userId' . $key
                . ', :createDateTime' . $key
                . ' )';
        }
        $sql = str_replace("(:dummy,:dummy,:dummy,:dummy,:dummy)", "", $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($insertUserList as $key => $insertUserId) {
            $stmt->bindIntValue('kigyoCode' . $key, $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('shonintantoCode' . $key, $criteria['shonintantoCode']);
            $stmt->bindStrValue('relationUserId' . $key, $insertUserId);
            $stmt->bindStrValue('userId' . $key, $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('createDateTime' . $key, $createDateTime);
        }
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * M_食材承認担当更新処理。
     * @param array   $criteria       入力フォームの情報
     * @param  string $createDateTime システム日付
     * @return int 更新した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function shonintantoUpdate($criteria, $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 UPDATE [M_食材承認担当] 
    SET [食材承認担当名] = :shonintantoName
        ,[更新日付] = :createDateTime
  WHERE [企業CD] = :kigyoCode 
    AND [食材承認担当CD] = :shonintantoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shonintantoName', $criteria['shonintantoName']);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shonintantoCode', $criteria['shonintantoCode']);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [M_食材承認担当ユーザ関連付け] からの削除処理(更新時)。
     * @param array $criteria   フォームの情報
     * @param array $deleteUser 削除対象ユーザー配列
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteUserRelationChange($criteria, $deleteUser): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = ' DELETE FROM dbo.[M_食材承認担当ユーザ関連付け] '
            . '   WHERE dbo.[M_食材承認担当ユーザ関連付け].[企業CD] = :kigyoCode'
            . '     AND dbo.[M_食材承認担当ユーザ関連付け].[食材承認担当CD] = :shonintantoCode';
        $sql .= '     AND dbo.[M_食材承認担当ユーザ関連付け].[関連付けﾕｰｻﾞID] IN (';
        foreach ($deleteUser as $key => $deleteUserId) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ' :relationUserId' . $key;
        }
        $sql .= ' )';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shonintantoCode', $criteria['settingShonintantoCode']);
        foreach ($deleteUser as $key => $deleteUserId) {
            $stmt->bindStrValue('relationUserId' . $key, $deleteUserId);
        }
        //削除処理
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    //endregion
}
