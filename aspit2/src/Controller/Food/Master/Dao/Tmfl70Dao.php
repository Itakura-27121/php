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
 * 「食材承認ルート設定マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.12.14 No.18_041  食材マスタ関連機能改修 新規作成 by 松尾み
 */
class Tmfl70Dao extends BaseAspitFoodDao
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
     * 企業仕入先マスタ情報取得処理
     * @param  string $shiiresakiCode 引継ぎ値の仕入先CD
     * @return string 仕入先略称
     * @throws AspitNoRecordException レコードなし時。null時
     * @throws AspitDatabaseException DBエラー発生時
     *
     */
    public function selectShiiresakiMaster($shiiresakiCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [仕入先略称]
  FROM [M_企業仕入先] WITH(NOLOCK)
 WHERE [M_企業仕入先].[企業CD] = :kigyoCode
   AND [M_企業仕入先].[仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログイン企業CD
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //引継ぎ値の仕入先CD
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);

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
 [M_食材承認ルート_仕入先].[初期値区分]
,CASE WHEN ISNULL([M_食材承認ルート_仕入先].[企業CD], 0) = 0
 THEN 0 ELSE 1 END AS 関連付け設定優先ﾌﾗｸﾞ
,[M_食材承認ルート].[食材承認ﾙｰﾄCD]
,[M_食材承認ルート].[食材承認ﾙｰﾄ名]
  FROM [M_食材承認ルート] WITH(NOLOCK)
  LEFT JOIN [M_食材承認ルート_仕入先] WITH(NOLOCK)
    ON [M_食材承認ルート].[企業CD] = [M_食材承認ルート_仕入先].[企業CD]
   AND [M_食材承認ルート_仕入先].[仕入先CD] = :ShiiresakiCode
   AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = [M_食材承認ルート_仕入先].[食材承認ﾙｰﾄCD]
 WHERE [M_食材承認ルート].[企業CD] = :kigyoCode
   AND EXISTS (
SELECT *
  FROM [M_食材承認ルート設定]
 WHERE [M_食材承認ルート設定].[企業CD] = [M_食材承認ルート].[企業CD]
   AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = [M_食材承認ルート].[食材承認ﾙｰﾄCD]
        )
SQL;
        //入力フォームより検索条件絞込
        if ($criteria['shoninRouteCodeFrom']) {
            //食材承認担当コードFrom
            $sql .= ' AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] >= :shoninRouteCodeFrom';
        }
        if ($criteria['shoninRouteCodeTo']) {
            //食材承認担当コードTo
            $sql .= ' AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] <= :shoninRouteCodeTo';
        }
        if ($criteria['shoninRouteName']) {
            //食材承認担当名
            $sql .= ' AND [M_食材承認ルート].[食材承認ﾙｰﾄ名] LIKE :shoninRouteName';
        }
        if ($criteria['shoninRouteRelationMethod'] === ExistsFilter::EXISTS) {
            //関連付け状況：設定済
            $sql .= ' AND [M_食材承認ルート_仕入先].[企業CD] IS NOT NULL';
        } elseif ($criteria['shoninRouteRelationMethod'] === ExistsFilter::NOT_EXISTS) {
            //関連付け状況：未設定
            $sql .= ' AND [M_食材承認ルート_仕入先].[企業CD] IS NULL';
        }

        $sql .= ' ORDER BY'
            . ' [M_食材承認ルート_仕入先].[初期値区分] DESC'
            . ' , 関連付け設定優先ﾌﾗｸﾞ DESC'
            . ' , [M_食材承認ルート].[食材承認ルートCD]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //ログイン企業CD
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //引継ぎ値の仕入先CD
        $stmt->bindIntValue('ShiiresakiCode', $criteria['hidShiiresakiCode']);
        if ($criteria['shoninRouteCodeFrom']) {
            $stmt->bindIntValue('shoninRouteCodeFrom', $criteria['shoninRouteCodeFrom']);
        }
        if ($criteria['shoninRouteCodeTo']) {
            $stmt->bindIntValue('shoninRouteCodeTo', $criteria['shoninRouteCodeTo']);
        }
        if ($criteria['shoninRouteName']) {
            $shoninRouteNameLike = $this->formatToFuzzySearch($criteria['shoninRouteName']);
            $stmt->bindStrValue('shoninRouteName', $shoninRouteNameLike);
        }

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 表示外フラグ取得処理。
     * @param string $shiiresakiCode      引継ぎ値の仕入先コード
     * @param array  $shoninRouteCodeList 明細表示されている承認ルートコード
     * @return array 表示外データに関するフラグの配列
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShowOtherFlg($shiiresakiCode, $shoninRouteCodeList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 
  CASE WHEN SUM(CASE WHEN ISNULL([M_食材承認ルート_仕入先].[企業CD], 0) = 0 THEN 0  ELSE 1 END)> 0
       THEN 1 ELSE 0 END AS 表示外関連付け設定ﾌﾗｸﾞ
 ,CASE WHEN SUM([M_食材承認ルート_仕入先].[初期値区分])> 0 
       THEN 1 ELSE 0 END AS 表示外初期値区分設定ﾌﾗｸﾞ
  FROM [M_食材承認ルート] WITH(NOLOCK)
 INNER JOIN [M_食材承認ルート_仕入先] WITH(NOLOCK)
    ON [M_食材承認ルート].企業CD = [M_食材承認ルート_仕入先].企業CD
   AND [M_食材承認ルート_仕入先].[仕入先CD] = :shiiresakiCode
   AND [M_食材承認ルート].食材承認ﾙｰﾄCD = [M_食材承認ルート_仕入先].食材承認ﾙｰﾄCD    
 WHERE [M_食材承認ルート].[企業CD] = :kigyoCode
   AND EXISTS (
 SELECT *
   FROM [M_食材承認ルート設定]
  WHERE [M_食材承認ルート設定].[企業CD] = [M_食材承認ルート].[企業CD]
    AND [M_食材承認ルート設定].[食材承認ﾙｰﾄCD] = [M_食材承認ルート].[食材承認ﾙｰﾄCD]
 )
SQL;
        $parameterList = [];
        for ($idx = 0; $idx < count($shoninRouteCodeList); $idx++) {
            $parameterList[] = ':shoninRouteCode_' . $idx;
        }
        $sql .= ' AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] NOT IN (' . implode(',', $parameterList) . ')';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        foreach ($shoninRouteCodeList as $key => $shoninRouteCode) {
            $stmt->bindIntValue('shoninRouteCode_' . $key, $shoninRouteCode);
        }
        //単一項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * [M_食材承認ルート_仕入先]存在チェック処理。
     * @param array  $shiiresakiCode            引継仕入先CD
     * @param  array $meisaiShoninRouteCodeList 明細表示されている食材承認ルートCDのリスト
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistShiiresakiRoute($shiiresakiCode, $meisaiShoninRouteCodeList): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
  FROM [M_食材承認ルート_仕入先] WITH(NOLOCK)
 WHERE [M_食材承認ルート_仕入先].[企業CD] = :kigyoCode
   AND [M_食材承認ルート_仕入先].[仕入先CD] = :shiiresakiCode
SQL;
        $parameterList = [];
        for ($idx = 0; $idx < count($meisaiShoninRouteCodeList); $idx++) {
            $parameterList[] = ':shoninRouteCode_' . $idx;
        }
        $sql .= ' AND [M_食材承認ルート_仕入先].[食材承認ﾙｰﾄCD] NOT IN (' . implode(',', $parameterList) . ')';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        foreach ($meisaiShoninRouteCodeList as $key => $deleteShoninRouteCode) {
            $stmt->bindStrValue('shoninRouteCode_' . $key, $deleteShoninRouteCode);
        }
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_食材承認ルート_仕入先] からの削除処理。
     * @param array  $shiiresakiCode            引継仕入先CD
     * @param  array $meisaiShoninRouteCodeList 明細表示されている食材承認ルートCDのリスト
     * @return int 更新系SQL実行によって作用した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteShiiresakiShoninRoute($shiiresakiCode, $meisaiShoninRouteCodeList): int
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[M_食材承認ルート_仕入先]
 WHERE dbo.[M_食材承認ルート_仕入先].[企業CD] = :kigyoCode
   AND dbo.[M_食材承認ルート_仕入先].[仕入先CD] = :shiiresakiCode
SQL;
        $parameterList = [];
        for ($idx = 0; $idx < count($meisaiShoninRouteCodeList); $idx++) {
            $parameterList[] = ':shoninRouteCode_' . $idx;
        }
        $sql .= ' AND dbo.[M_食材承認ルート_仕入先].[食材承認ﾙｰﾄCD] IN (' . implode(',', $parameterList) . ')';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        foreach ($meisaiShoninRouteCodeList as $key => $deleteShoninRouteCode) {
            $stmt->bindStrValue('shoninRouteCode_' . $key, $deleteShoninRouteCode);
        }
        //削除処理
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * M_食材承認ルート_仕入先登録処理。
     * @param  array  $shiiresakiCode         引継仕入先CD
     * @param  array  $insertRouteCodeList    「関連付け設定」チェックボックスがONの食材承認ﾙｰﾄCD
     * @param  array  $insertInitialValueList 「関連付け設定」チェックボックスがONの初期値区分
     * @param  string $createDateTime         システム日付
     * @return int 実行結果
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function shiiresakiShoninRouteInsert($shiiresakiCode, $insertRouteCodeList, $insertInitialValueList, $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_食材承認ルート_仕入先]
(
[企業CD],
[仕入先CD],
[食材承認ﾙｰﾄCD],
[初期値区分],
[ﾕｰｻﾞID],
[更新日付]
)
VALUES (:dummy,:dummy,:dummy,:dummy,:dummy,:dummy)
SQL;
        foreach ($insertRouteCodeList as $key => $insertRouteCode) {
            if ($key !== 0) {
                $sql .= ',';
            }
            $sql .= ' ('
                . '  :kigyoCode' . $key
                . ', :shiiresakiCode' . $key
                . ', :shoninRouteCode' . $key
                . ', :InitialValue' . $key
                . ', :userId' . $key
                . ', :createDateTime' . $key
                . ' )';
        }
        $sql = str_replace("(:dummy,:dummy,:dummy,:dummy,:dummy,:dummy)", "", $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($insertRouteCodeList as $key => $insertRouteCode) {
            $stmt->bindIntValue('kigyoCode' . $key, $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('shiiresakiCode' . $key, $shiiresakiCode);
            $stmt->bindStrValue('shoninRouteCode' . $key, $insertRouteCode);
            $stmt->bindIntValue('InitialValue' . $key, $insertInitialValueList[$key]);
            $stmt->bindStrValue('userId' . $key, $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('createDateTime' . $key, $createDateTime);
        }
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * M_食材承認ルート_仕入先のゼロ更新処理。
     * @param array   $criteria       フォームの情報
     * @param  string $createDateTime システム日付
     * @return int 更新した行数
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function shiiresakiShoninRouteUpdate($criteria, $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 UPDATE [M_食材承認ルート_仕入先] 
    SET [初期値区分] = 0
        ,[更新日付] = :createDateTime
  WHERE [企業CD] = :kigyoCode
    AND [仕入先CD] = :shiiresakiCode 
    AND [食材承認ﾙｰﾄCD] <> :shoninRouteCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresakiCode']);
        $stmt->bindStrValue('shoninRouteCode', $criteria['nowInitialRouteCode']);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion
}
