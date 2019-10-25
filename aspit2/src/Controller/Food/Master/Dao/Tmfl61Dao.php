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
 * 「食材承認ルートマスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.10.18 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
class Tmfl61Dao extends BaseAspitFoodDao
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
        $sql = ' SELECT '
            . '    ISNULL(食材承認ルート設定.承認段階, 9) AS 食材承認ルート設定'
            . '    ,ISNULL( 仕入先設定.設定有無, 0 ) AS 仕入先ルート設定有無'
            . '    ,[M_食材承認担当].[食材承認担当CD]'
            . '    ,[M_食材承認担当].[食材承認担当名]'
            . ' FROM [M_食材承認担当] WITH(NOLOCK)'
            . ' LEFT JOIN ('
            . ' SELECT DISTINCT	'
            . ' [M_食材承認ルート設定].[食材承認担当CD]'
            . ' ,[M_食材承認ルート設定].[承認段階]'
            . '   FROM [M_食材承認ルート設定] WITH(NOLOCK)'
            . '  WHERE [M_食材承認ルート設定].[企業CD] = :kigyoCode_1'
            . '    AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = :shoninRouteCode_1'
            . ' ) AS 食材承認ルート設定'
            . '   ON [M_食材承認担当].食材承認担当CD = 食材承認ルート設定.食材承認担当CD'
            . ' LEFT JOIN ('
            . ' SELECT TOP 1 1 AS 設定有無'
            . ' ,企業CD'
            . '   FROM [M_食材承認ルート_仕入先] WITH(NOLOCK)'
            . '  WHERE [M_食材承認ルート_仕入先].[企業CD] = :kigyoCode_2'
            . '    AND [M_食材承認ルート_仕入先].[食材承認ﾙｰﾄCD] = :shoninRouteCode_2'
            . ' ) AS 仕入先設定'
            . '   ON [M_食材承認担当].企業CD = 仕入先設定.企業CD'
            . ' WHERE [M_食材承認担当].[企業CD] = :kigyoCode_3'
            . ' AND EXISTS ('
            . ' SELECT TOP 1 *'
            . '   FROM [M_食材承認担当ユーザ関連付け] WITH(NOLOCK)'
            . '  WHERE [M_食材承認担当ユーザ関連付け].[企業CD] = [M_食材承認担当].[企業CD]'
            . '    AND [M_食材承認担当ユーザ関連付け].[食材承認担当CD] = [M_食材承認担当].[食材承認担当CD]'
            . ' )';

        //入力フォームより検索条件絞込
        if ($criteria['shonintantoCodeFrom']) {
            //食材承認担当コードFrom
            $sql .= ' AND [M_食材承認担当].[食材承認担当CD] >= :shonintantoCodeFrom';
        }
        if ($criteria['shonintantoCodeTo']) {
            //食材承認担当コードTo
            $sql .= ' AND [M_食材承認担当].[食材承認担当CD] <= :shonintantoCodeTo';
        }
        if ($criteria['shonintantoName']) {
            //食材承認担当名
            $sql .= ' AND [M_食材承認担当].[食材承認担当名] LIKE :shonintantoName';
        }
        if ($criteria['shoninRouteRelationMethod'] === ExistsFilter::EXISTS) {
            //関連付け状況：設定済
            $sql .= ' AND ISNULL(食材承認ルート設定.[承認段階],9) <> 9';
        } elseif ($criteria['shoninRouteRelationMethod'] === ExistsFilter::NOT_EXISTS) {
            //関連付け状況：未設定
            $sql .= ' AND ISNULL(食材承認ルート設定.[承認段階],9) = 9';
        }

        $sql .= ' ORDER BY'
            . '   食材承認ルート設定'
            . ' , [M_食材承認担当].[食材承認担当CD]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログイン企業CD
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_3', $this->getAspitSession()->workComCode());
        //引継ぎ値の食材承認担当CD
        $stmt->bindIntValue('shoninRouteCode_1', $criteria['inputShoninRouteCode'] ? $criteria['inputShoninRouteCode'] : 0);
        $stmt->bindIntValue('shoninRouteCode_2', $criteria['inputShoninRouteCode'] ? $criteria['inputShoninRouteCode'] : 0);
        if ($criteria['shonintantoCodeFrom']) {
            $stmt->bindIntValue('shonintantoCodeFrom', $criteria['shonintantoCodeFrom']);
        }
        if ($criteria['shonintantoCodeTo']) {
            $stmt->bindIntValue('shonintantoCodeTo', $criteria['shonintantoCodeTo']);
        }
        if ($criteria['shonintantoName']) {
            $shonintantoNameLike = $this->formatToFuzzySearch($criteria['shonintantoName']);
            $stmt->bindStrValue('shonintantoName', $shonintantoNameLike);
        }

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 表示外ルート設定フラグ取得処理。
     * @param array $criteria 検索フォームの情報
     * @param array $shonintantoCodeList
     * @return array 表示外ルート設定フラグ
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOtherRouteSettingFlg($criteria, $shonintantoCodeList): array
    {
        //SQL構築
        $sql = ' SELECT '
            . '  CASE WHEN SUM( CASE WHEN [M_食材承認ルート設定].[承認段階] = 1 THEN 1 ELSE 0 END ) > 0'
            . '       THEN 1 ELSE 0 END AS 表示外一段階設定フラグ'
            . ' ,CASE WHEN SUM( CASE WHEN [M_食材承認ルート設定].[承認段階] = 2 THEN 1 ELSE 0 END ) > 0'
            . '       THEN 1 ELSE 0 END AS 表示外二段階設定フラグ'
            . '  FROM [M_食材承認担当] WITH(NOLOCK)'
            . ' INNER JOIN [M_食材承認ルート設定] WITH(NOLOCK)'
            . '    ON [M_食材承認担当].企業CD = [M_食材承認ルート設定].企業CD'
            . '   AND [M_食材承認担当].食材承認担当CD = [M_食材承認ルート設定].食材承認担当CD'
            . ' WHERE [M_食材承認担当].[企業CD] = :kigyoCode'
            . '   AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = :shoninRouteCode'
            . '   AND [M_食材承認担当].食材承認担当CD NOT IN (';
        foreach ($shonintantoCodeList as $key => $row) {
            $sql .= ($key === 0 ? '' : ',') . ':shonintantoCode' . $key;
        }
        $sql .= '    )';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $criteria['inputShoninRouteCode'] ? $criteria['inputShoninRouteCode'] : 0);
        foreach ($shonintantoCodeList as $key => $shonintantoCode) {
            $stmt->bindIntValue('shonintantoCode' . $key, $shonintantoCode);
        }
        //単一項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * 仕入先設定情報取得処理。
     * @param  string $shoninRouteCode 食材承認ルートCD
     * @return string 仕入先設定の設定済み件数
     * @throws AspitNoRecordException レコードなし時。null時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectShiiresakiRouteSettingData($shoninRouteCode): string
    {
        //SQL構築
        $sql = ' SELECT ISNULL(仕入先設定.設定済み件数, 0)'
            . '  FROM [M_食材承認ルート] WITH(NOLOCK)'
            . '  LEFT JOIN ('
            . '  SELECT COUNT(*) AS 設定済み件数'
            . '  ,企業CD'
            . '  ,食材承認ﾙｰﾄCD'
            . '  FROM [M_食材承認ルート_仕入先] WITH(NOLOCK) '
            . '  WHERE [M_食材承認ルート_仕入先].[企業CD] = :kigyoCode_1'
            . '    AND [M_食材承認ルート_仕入先].[食材承認ﾙｰﾄCD] = :shoninRouteCode_1'
            . '  GROUP BY 企業CD,食材承認ﾙｰﾄCD'
            . '  ) AS 仕入先設定'
            . '    ON [M_食材承認ルート].企業CD = 仕入先設定.企業CD'
            . '   AND [M_食材承認ルート].食材承認ﾙｰﾄCD = 仕入先設定.食材承認ﾙｰﾄCD'
            . ' WHERE [M_食材承認ルート].[企業CD] = :kigyoCode_2'
            . '   AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = :shoninRouteCode_2';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode_1', $shoninRouteCode);
        $stmt->bindIntValue('shoninRouteCode_2', $shoninRouteCode);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * 食材マスタ設定情報取得処理。
     * @param  string $shoninRouteCode 食材承認ルートCD
     * @return string 食材マスタの設定済み件数
     * @throws AspitNoRecordException レコードなし時。null時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectShokuzaiMasterRouteSettingData($shoninRouteCode): string
    {
        //SQL構築
        $sql = ' SELECT ISNULL(食材マスタ.設定済み件数, 0)'
            . '  FROM [M_食材承認ルート] WITH(NOLOCK)'
            . '  LEFT JOIN ('
            . '  SELECT COUNT(*) AS 設定済み件数'
            . '  ,企業CD'
            . '  ,食材承認ﾙｰﾄCD'
            . '  FROM [M_業者企業食材] WITH(NOLOCK)'
            . '  WHERE [M_業者企業食材].[企業CD] = :kigyoCode_1'
            . '    AND [M_業者企業食材].[食材承認ﾙｰﾄCD] = :shoninRouteCode_1'
            . '  GROUP BY 企業CD,食材承認ﾙｰﾄCD'
            . '  ) AS 食材マスタ'
            . '    ON [M_食材承認ルート].企業CD = 食材マスタ.企業CD'
            . '   AND [M_食材承認ルート].食材承認ﾙｰﾄCD = 食材マスタ.食材承認ﾙｰﾄCD'
            . ' WHERE [M_食材承認ルート].[企業CD] = :kigyoCode_2'
            . '   AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = :shoninRouteCode_2';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode_1', $shoninRouteCode);
        $stmt->bindIntValue('shoninRouteCode_2', $shoninRouteCode);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [M_食材承認ルート設定] からの削除処理。
     * @param  array $criteria 削除対象の食材承認担当CD
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteShoninRouteSetting($criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_食材承認ルート設定]
 WHERE dbo.[M_食材承認ルート設定].[企業CD] = :kigyoCode
   AND dbo.[M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = :shoninRouteCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $criteria['inputShoninRouteCode']);
        //削除処理
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_食材承認ルート] からの削除処理。
     * @param  array $criteria 削除対象の食材承認担当CD
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteShoninRoute($criteria): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_食材承認ルート]
 WHERE dbo.[M_食材承認ルート].[企業CD] = :kigyoCode
   AND dbo.[M_食材承認ルート].[食材承認ﾙｰﾄCD] = :shoninRouteCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $criteria['inputShoninRouteCode']);
        //削除処理
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 食材承認ルート存在チェック処理。
     * @param  string $shoninRouteCode 対象の食材承認ルートCD
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistShoninRoute($shoninRouteCode): bool
    {
        //SQL構築
        $sql = ' SELECT * '
            . '  FROM [M_食材承認ルート] WITH(NOLOCK)'
            . ' WHERE [M_食材承認ルート].[企業CD] = :kigyoCode'
            . '   AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = :shoninRouteCode';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $shoninRouteCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * M_食材承認ルート登録処理。
     * @param  array  $criteria       入力フォームの情報
     * @param  string $createDateTime システム日付
     * @return int 実行結果
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function shoninRouteInsert($criteria, $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_食材承認ルート]
(
[企業CD],
[食材承認ﾙｰﾄCD],
[食材承認ﾙｰﾄ名],
[ﾕｰｻﾞID],
[更新日付]
)
VALUES 
(
:kigyoCode,
:shoninRouteCode,
:shoninRouteName,
:userId,
:createDateTime
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $criteria['inputShoninRouteCode']);
        $stmt->bindStrValue('shoninRouteName', $criteria['shoninRouteName']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * M_食材承認ルート設定登録処理。
     * @param  array  $criteria       入力フォームの情報
     * @param  string $createDateTime システム日付
     * @return int 実行結果
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function shoninRouteSettingInsert($criteria, $createDateTime): int
    {
        //SQL構築
        $sql = 'INSERT INTO [M_食材承認ルート設定]'
            . ' ([企業CD]'
            . ' ,[食材承認ﾙｰﾄCD]'
            . ' ,[承認段階]'
            . ' ,[食材承認担当CD]'
            . ' ,[ﾕｰｻﾞID]'
            . ' ,[更新日付]'
            . ' )'
            . ' VALUES (:dummy,:dummy,:dummy,:dummy,:dummy,:dummy)';
        if ($criteria["insertShonintantoCode1"]) {
            $sql .= ' ('
                . '  :kigyoCode_1'
                . ', :shoninRouteCode_1'
                . ', 1'
                . ', :shonintantoCode_1'
                . ', :userId_1'
                . ', :createDateTime_1'
                . ' )';
        }
        if ($criteria["insertShonintantoCode2"]) {
            if ($criteria["insertShonintantoCode1"]) {
                $sql .= ',';
            }
            $sql .= '('
                . '  :kigyoCode_2'
                . ', :shoninRouteCode_2'
                . ', 2'
                . ', :shonintantoCode_2'
                . ', :userId_2'
                . ', :createDateTime_2'
                . ' )';
        }
        $sql = str_replace("(:dummy,:dummy,:dummy,:dummy,:dummy,:dummy)", "", $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($criteria["insertShonintantoCode1"]) {
            $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('shoninRouteCode_1', $criteria['inputShoninRouteCode']);
            $stmt->bindStrValue('shonintantoCode_1', $criteria["insertShonintantoCode1"]);
            $stmt->bindStrValue('userId_1', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('createDateTime_1', $createDateTime);
        }
        if ($criteria["insertShonintantoCode2"]) {
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('shoninRouteCode_2', $criteria['inputShoninRouteCode']);
            $stmt->bindStrValue('shonintantoCode_2', $criteria["insertShonintantoCode2"]);
            $stmt->bindStrValue('userId_2', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('createDateTime_2', $createDateTime);
        }

        //更新処理
        return $stmt->executeSql();
    }

    /**
     * M_食材承認ルート更新処理。
     * @param array   $criteria       入力フォームの情報
     * @param  string $createDateTime システム日付
     * @return int 更新した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function shoninRouteUpdate($criteria, $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 UPDATE [M_食材承認ルート] 
    SET [食材承認ﾙｰﾄ名] = :shoninRouteName
        ,[更新日付] = :createDateTime
  WHERE [企業CD] = :kigyoCode 
    AND [食材承認ﾙｰﾄCD] = :shoninRouteCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoninRouteName', $criteria['shoninRouteName']);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $criteria['inputShoninRouteCode']);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [M_食材承認ルート設定] からの削除処理(更新時)。
     * @param array $criteria                  フォームの情報
     * @param array $deleteShonintantoCodeList 削除対象承認担当CD配列
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteShoninRouteSettingChange($criteria, $deleteShonintantoCodeList): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = ' DELETE FROM dbo.[M_食材承認ルート設定] '
            . '   WHERE dbo.[M_食材承認ルート設定].[企業CD] = :kigyoCode'
            . '     AND dbo.[M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = :shoninRouteCode';
        $sql .= '     AND dbo.[M_食材承認ルート設定].[食材承認担当CD] IN (';
        foreach ($deleteShonintantoCodeList as $key => $deleteShonintantoCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ' :shonintantoCode' . $key;
        }
        $sql .= ' )';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shoninRouteCode', $criteria['inputShoninRouteCode']);
        foreach ($deleteShonintantoCodeList as $key => $deleteShonintantoCode) {
            $stmt->bindStrValue('shonintantoCode' . $key, $deleteShonintantoCode);
        }
        //削除処理
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }
}
