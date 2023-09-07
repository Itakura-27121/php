<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxChubunruiDao;
use App\Controller\Food\Api\Dao\SelectboxDaibunruiDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use DateTime;


/**
 * 「栄養成分計算マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.6.13  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 白水
 */
class Fmf150Dao extends BaseAspitFoodDao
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

    //region 初期表示時用のチェック処理関連

    /**
     * 仕入先リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShiiresakiList(array $criteria): bool
    {
        $dao = new SelectboxShiiresakiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 大分類リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistDaibunruiList(array $criteria): bool
    {
        $dao = new SelectboxDaibunruiDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 中分類リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistChubunruiList(array $criteria): bool
    {
        $dao = new SelectboxChubunruiDao($this->info);
        return $dao->selectExistList($criteria);
    }
    //endregion

    //region 食の安心機能使用区分の取得処理

    /**
     * 食の安心情報ｻｰﾋﾞｽ使用区分の取得処理。
     *
     * @return string 食の安心情報ｻｰﾋﾞｽ使用区分 1: 使用する 0: 使用しない
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFDBUseKubun(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [食の安心情報ｻｰﾋﾞｽ使用区分]
FROM [M_企業修正] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region WM_栄養成分計算の操作関連

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTableShokuzaiList(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkTable($createDateTime, $criteria);
        //検索条件：計算単位が不一致にチェックありの場合
        if ($criteria['checkChange'] === "1") {
            $this->deleteWorkTableMatchData($createDateTime);
        }
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        $sql = <<<SQL
DELETE
FROM
[dbo].[WM_栄養成分計算]
WHERE [dbo].[WM_栄養成分計算].[作成日時] = :createDateTime
AND [dbo].[WM_栄養成分計算].[AspitID] = :aspitID
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブル登録
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面のフォーム入力データ）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //検索実行時
        $sql = <<<SQLPARTS
INSERT INTO [WM_栄養成分計算]
(
 [作成日時]
 ,[AspitID]
 ,[企業CD]
 ,[企業食材CD]
 ,[企業食材名称]
 ,[業者食材CD]
 ,[業者食材名称]
 ,[仕入先名]
 ,[業者CD]
 ,[メーカーコード]
 ,[メーカープライベートコード]
 ,[共通商品コード]
 ,[調理倍率]
 ,[単価単位]
 ,[計算単位]
 ,[変換倍率]
 ,[換算係数]
 ,[調理単位]
 ,[カロリー_表示]
 ,[カロリー_計算]
 ,[カロリー_計算用]
 ,[たんぱく質_表示]
 ,[たんぱく質_計算]
 ,[たんぱく質_計算用]
 ,[脂質_表示]
 ,[脂質_計算]
 ,[脂質_計算用]
 ,[炭水化物_表示]
 ,[炭水化物_計算]
 ,[炭水化物_計算用]
 ,[ナトリウム_表示]
 ,[ナトリウム_計算]
 ,[ナトリウム_計算用]
 ,[食塩相当量_表示]
 ,[食塩相当量_計算]
 ,[食塩相当量_計算用]
 ,[不一致フラグ]
 ,[行番号]
)
SELECT DISTINCT
 :createDateTime_1 AS 作成日時
,:aspitId AS AspitID
, [M_企業食材].[企業CD] AS 企業CD
, [M_企業食材].[企業食材CD] AS 企業食材CD
, [M_企業食材].[企業食材名称] AS 企業食材名称
, [M_業者企業食材].[業者食材CD] AS 業者食材CD
, [M_業者企業食材].[業者食材名称] AS 業者食材名称
, [M_仕入先].[仕入先名称] AS 仕入先名
, [M_業者企業食材].[業者CD] AS 業者CD
, IsNull(M_FDB商品関連_企業登録.[メーカーコード], M_FDB商品関連_仕入先メーカー.[メーカーコード]) AS メーカーコード
, IsNull(M_FDB商品関連_企業登録.[メーカープライベートコード], M_FDB商品関連_仕入先メーカー.[メーカープライベートコード]) AS メーカープライベートコード
, IsNull(M_FDB商品関連_企業登録.[共通商品コード], M_FDB商品関連_仕入先メーカー.[共通商品コード]) AS 共通商品コード
, [M_企業食材].[調理倍率] AS 調理倍率
, [M_単位1].[単位名称] AS 単価単位名称
, IsNull(
   (CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：分析・計算単位]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分_企業].[表示栄養成分：分析・計算単位])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：分析・計算単位])
    END)
  ,(CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：分析・計算単位]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分].[表示栄養成分：分析・計算単位])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：分析・計算単位])
    END)
  )AS 計算単位
, [M_栄養成分計算].[変換倍率]
, IsNull([M_栄養成分計算].[換算係数], 1) AS  換算係数
, [M_単位2].[単位名称] AS 調理単位名称
, IsNull(
   (CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：エネルギー（ｋｃａｌ）]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分_企業].[表示栄養成分：エネルギー])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：エネルギー（ｋｃａｌ）])
    END)
  ,(CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：エネルギー（ｋｃａｌ）]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分].[表示栄養成分：エネルギー])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：エネルギー（ｋｃａｌ）])
    END)
  )AS カロリー_表示
, [M_栄養成分計算].[ｶﾛﾘｰ] AS カロリー_計算
, IsNull([M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：エネルギー（ｋｃａｌ）], [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：エネルギー（ｋｃａｌ）]) AS カロリー_計算用
, IsNull(
   (CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：たんぱく質（ｇ）]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分_企業].[表示栄養成分：たんぱく質])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：たんぱく質（ｇ）])
    END)
  ,(CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：たんぱく質（ｇ）]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分].[表示栄養成分：たんぱく質])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：たんぱく質（ｇ）])
    END)
  )AS たんぱく質_表示
, [M_栄養成分計算].[たんぱく質] AS たんぱく質_計算
, IsNull([M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：たんぱく質（ｇ）], [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：たんぱく質（ｇ）]) AS たんぱく質_計算用
, IsNull(
   (CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：脂質（ｇ）]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分_企業].[表示栄養成分：脂質])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：脂質（ｇ）])
    END)
  ,(CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：脂質（ｇ）]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分].[表示栄養成分：脂質])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：脂質（ｇ）])
    END)
  )AS 脂質_表示
, [M_栄養成分計算].[脂質] AS 脂質_計算
, IsNull([M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：脂質（ｇ）], [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：脂質（ｇ）]) AS 脂質_計算用
, IsNull(
   (CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：炭水化物（ｇ）]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分_企業].[表示栄養成分：炭水化物])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：炭水化物（ｇ）])
    END)
  ,(CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：炭水化物（ｇ）]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分].[表示栄養成分：炭水化物])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：炭水化物（ｇ）])
    END)
  )AS 炭水化物_表示
, [M_栄養成分計算].[炭水化物] AS 炭水化物_計算
, IsNull([M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：炭水化物（ｇ）], [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：炭水化物（ｇ）]) AS 炭水化物_計算用
, IsNull(
   (CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：ナトリウム（ｍｇ）]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分_企業].[表示栄養成分：ナトリウム])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：ナトリウム（ｍｇ）])
    END)
  ,(CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：ナトリウム（ｍｇ）]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分].[表示栄養成分：ナトリウム])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：ナトリウム（ｍｇ）])
    END)
  )AS ナトリウム表示
, [M_栄養成分計算].[ナトリウム] AS ナトリウム_計算
, IsNull([M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：ナトリウム（ｍｇ）], [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：ナトリウム（ｍｇ）]) AS ナトリウム_計算用
, IsNull(
   (CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：食塩相当量（ｇ）]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分_企業].[表示栄養成分：食塩相当量])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：食塩相当量（ｇ）])
    END)
  ,(CASE
    WHEN IsNull(Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：食塩相当量（ｇ）]), '') = ''
     THEN Convert(Char, [M_FDB商品情報_表示用栄養成分].[表示栄養成分：食塩相当量])
     ELSE Convert(Char, [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：食塩相当量（ｇ）])
    END)
  )AS 食塩相当量_表示
, [M_栄養成分計算].[食塩相当量] AS 食塩相当量_計算
, IsNull([M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：食塩相当量（ｇ）], [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：食塩相当量（ｇ）]) AS 食塩相当量_計算用
, (CASE WHEN IsNull([M_FDB商品情報_計算用栄養成分_企業].[計算用栄養成分：分析・計算単位], [M_FDB商品情報_計算用栄養成分].[計算用栄養成分：分析・計算単位]) <> [M_栄養成分計算].[計算単位] THEN 1 ELSE 0 END) AS 不一致フラグ
,99999 AS 行番号
FROM [M_業者企業食材] WITH (NOLOCK)
 LEFT JOIN [M_企業食材] WITH (NOLOCK)
 ON [M_業者企業食材].[企業CD] = [M_企業食材].[企業CD]
 AND [M_業者企業食材].[企業食材CD] = [M_企業食材].[企業食材CD]
 LEFT JOIN [M_栄養成分計算] WITH (NOLOCK)
 ON [M_業者企業食材].[企業CD] = [M_栄養成分計算].[企業CD]
 AND [M_業者企業食材].[企業食材CD] = [M_栄養成分計算].[企業食材CD]
 AND [M_業者企業食材].[業者食材CD] = [M_栄養成分計算].[業者食材CD]
 AND [M_業者企業食材].[業者CD] = [M_栄養成分計算].[業者CD]
 LEFT JOIN [M_単位] AS M_単位1 WITH (NOLOCK)
 ON [M_業者企業食材].[単価単位] = [M_単位1].[単位CD]
 LEFT JOIN [M_単位] AS M_単位2 WITH (NOLOCK)
 ON [M_企業食材].[調理単位CD] = [M_単位2].[単位CD]
 LEFT JOIN (
  SELECT
  CASE WHEN [新仕入先開始日] <= :createDate_1 THEN [新食材ID] ELSE [旧食材ID] END AS 食材ID
   FROM [M_食材店舗単価] WITH (NOLOCK)
   WHERE
   [M_食材店舗単価].[企業CD] = :kigyoCode_1
  UNION
  SELECT
  CASE WHEN [新仕入先開始日] <= :createDate_2 THEN [新食材ID] ELSE [旧食材ID] END AS 食材ID
   FROM [M_食材地区単価] WITH (NOLOCK)
   WHERE
   [M_食材地区単価].[企業CD] = :kigyoCode_2
  UNION
  SELECT
  CASE WHEN [新仕入先開始日] <= :createDate_3 THEN [新食材ID] ELSE [旧食材ID] END AS 食材ID
   FROM [M_企業食材] WITH (NOLOCK)
   WHERE
   [M_企業食材].[企業CD] = :kigyoCode_3
 ) AS [M_食材地区店舗単価]
 ON [M_業者企業食材].食材ID = [M_食材地区店舗単価].[食材ID]
 INNER JOIN [M_仕入先] WITH (NOLOCK)
 ON [M_業者企業食材].[業者CD] = [M_仕入先].[仕入先CD]
SQLPARTS;

        $createDate = date('Y/m/d', strtotime($createDateTime));
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime_1', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('createDate_1', $createDate);
        $parameterInfoList->addIntValue('kigyoCode_1', $criteria['kigyo']);
        $parameterInfoList->addStrValue('createDate_2', $createDate);
        $parameterInfoList->addIntValue('kigyoCode_2', $criteria['kigyo']);
        $parameterInfoList->addStrValue('createDate_3', $createDate);
        $parameterInfoList->addIntValue('kigyoCode_3', $criteria['kigyo']);

        $sql .= '
 LEFT JOIN  (' . $this->createSqlJoinTableFdbToFood('0', $criteria['shiiresaki']) . '
 ) M_FDB商品関連_仕入先メーカー
 ON [M_業者企業食材].[企業CD] = M_FDB商品関連_仕入先メーカー.[企業CD]
 AND [M_業者企業食材].[業者CD] = M_FDB商品関連_仕入先メーカー.[業者CD]
 AND [M_業者企業食材].[業者食材CD] = M_FDB商品関連_仕入先メーカー.[業者食材CD]
 LEFT JOIN  (' . $this->createSqlJoinTableFdbToFood('1', $criteria['shiiresaki']) . '
 ) M_FDB商品関連_企業登録
 ON [M_業者企業食材].[企業CD] = M_FDB商品関連_企業登録.[企業CD]
 AND [M_業者企業食材].[業者CD] = M_FDB商品関連_企業登録.[業者CD]
 AND [M_業者企業食材].[業者食材CD] = M_FDB商品関連_企業登録.[業者食材CD] ';

        $parameterInfoList->addIntValue('kigyoCode_4', $criteria['kigyo']);
        $parameterInfoList->addIntValue('kigyoCode_5', $criteria['kigyo']);
        $parameterInfoList->addIntValue('kigyoCode_6', $criteria['kigyo']);
        $parameterInfoList->addIntValue('kigyoCode_7', $criteria['kigyo']);
        $parameterInfoList->addIntValue('kigyoCode_8', $criteria['kigyo']);
        $parameterInfoList->addIntValue('kigyoCode_9', $criteria['kigyo']);

        //仕入先CDが選択されたの場合、条件追加
        if ($criteria['shiiresaki']) {
            $sql = str_replace('     WHERE [企業CD] = :kigyoCode_4', '     WHERE [企業CD] = :kigyoCode_4  AND M_FDB商品関連_企業.[業者CD] = :shiiresaki_1', $sql);
            $sql = str_replace('     WHERE [企業CD] = :kigyoCode_7', '     WHERE [企業CD] = :kigyoCode_7  AND M_FDB商品関連_企業.[業者CD] = :shiiresaki_2', $sql);
            $parameterInfoList->addIntValue('shiiresaki_1', $criteria['shiiresaki']);
            $parameterInfoList->addIntValue('shiiresaki_2', $criteria['shiiresaki']);
        }
        $sql .= <<<SQLPARTS
 LEFT JOIN [M_FDB商品情報_計算用栄養成分]
 ON M_FDB商品関連_仕入先メーカー.[変換業者CD] = [M_FDB商品情報_計算用栄養成分].[業者CD]
 AND M_FDB商品関連_仕入先メーカー.[メーカーコード] = [M_FDB商品情報_計算用栄養成分].[メーカーコード]
 AND M_FDB商品関連_仕入先メーカー.[メーカープライベートコード] = [M_FDB商品情報_計算用栄養成分].[メーカープライベートコード]
 AND M_FDB商品関連_仕入先メーカー.[共通商品コード] = [M_FDB商品情報_計算用栄養成分].[共通商品コード]
 LEFT JOIN [M_FDB商品情報_表示用栄養成分]
 ON M_FDB商品関連_仕入先メーカー.[変換業者CD] = [M_FDB商品情報_表示用栄養成分].[業者CD]
 AND M_FDB商品関連_仕入先メーカー.[メーカーコード] = [M_FDB商品情報_表示用栄養成分].[メーカーコード]
 AND M_FDB商品関連_仕入先メーカー.[メーカープライベートコード] = [M_FDB商品情報_表示用栄養成分].[メーカープライベートコード]
 AND M_FDB商品関連_仕入先メーカー.[共通商品コード] = [M_FDB商品情報_表示用栄養成分].[共通商品コード]
 LEFT JOIN [M_FDB商品情報_計算用栄養成分_企業]
 ON M_FDB商品関連_企業登録.[変換業者CD] = [M_FDB商品情報_計算用栄養成分_企業].[企業CD]
 AND M_FDB商品関連_企業登録.[メーカーコード] = [M_FDB商品情報_計算用栄養成分_企業].[メーカーコード]
 AND M_FDB商品関連_企業登録.[メーカープライベートコード] = [M_FDB商品情報_計算用栄養成分_企業].[メーカープライベートコード]
 AND M_FDB商品関連_企業登録.[共通商品コード] = [M_FDB商品情報_計算用栄養成分_企業].[共通商品コード]
 LEFT JOIN [M_FDB商品情報_表示用栄養成分_企業]
 ON M_FDB商品関連_企業登録.[変換業者CD] = [M_FDB商品情報_表示用栄養成分_企業].[企業CD]
 AND M_FDB商品関連_企業登録.[メーカーコード] = [M_FDB商品情報_表示用栄養成分_企業].[メーカーコード]
 AND M_FDB商品関連_企業登録.[メーカープライベートコード] = [M_FDB商品情報_表示用栄養成分_企業].[メーカープライベートコード]
 AND M_FDB商品関連_企業登録.[共通商品コード] = [M_FDB商品情報_表示用栄養成分_企業].[共通商品コード]
 WHERE [M_企業食材].[企業CD] = :kigyoCode
 AND [M_企業食材].[半製品区分] = 0
SQLPARTS;
        $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);

        //---------------------------
        // ここから 検索条件部分
        //---------------------------
        //--------------------
        // 検索条件
        //--------------------
        if ($criteria['checkUsed']) {
            $sql .= <<<SQLPARTS
 AND [M_業者企業食材].[取扱終了日] > :createDateTime_2
 AND [M_食材地区店舗単価].[食材ID] IS NOT NULL
SQLPARTS;
            $parameterInfoList->addStrValue('createDateTime_2', $createDateTime);
        }

        //--------------------
        // 仕入先名
        //--------------------
        if ($criteria['shiiresaki']) {
            $sql .= ' AND [M_業者企業食材].[業者CD] = :shiiresaki ';
            $parameterInfoList->addIntValue('shiiresaki', $criteria['shiiresaki']);
        }

        //--------------------
        // 大分類名
        //--------------------
        if ($criteria['daibunrui']) {
            $sql .= ' AND [M_企業食材].[大分類CD] = :daibunruiCode';
            $parameterInfoList->addIntValue('daibunruiCode', $criteria['daibunrui']);
        }

        //--------------------
        // 中分類名
        //--------------------
        if ($criteria['chubunrui']) {
            $sql .= ' AND [M_企業食材].[中分類CD] = :chubunruiCode';
            $parameterInfoList->addIntValue('chubunruiCode', $criteria['chubunrui']);
        }

        //--------------------
        // 企業食材コード
        //--------------------
        switch ($criteria['shokuzaiCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //値指定かつ食材コード入力あり時
                    $sql .= ' AND [M_企業食材].[企業食材CD] = :shokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($criteria['shokuzaiCodeList'] !== '') {
                    //複数指定かつ食材コード入力あり時
                    $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                    if ($shokuzaiCodeList) {
                        $parameterList = [];
                        for ($idx = 0; $idx < count($shokuzaiCodeList); $idx++) {
                            $parameterList[] = ':shokuzaiCodeList_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $parameter = 'shokuzaiCodeList_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $parameterInfoList->addStrValue($parameter, $shokuzaiCodeList[$idx]);
                        }
                        $sql .= ' AND [M_企業食材].[企業食材CD] IN (' . implode(', ', $parameterList) . ')';
                    }
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //前方一致かつ食材コード入力あり時
                    $sql .= ' AND [M_企業食材].[企業食材CD] LIKE :shokuzaiCodeLike';
                    $shokuzaiCodeLike = $this->formatToForwardMatch($criteria['shokuzaiCodeFrom']);
                    $parameterInfoList->addStrValue('shokuzaiCodeLike', $shokuzaiCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                    //範囲指定かつ食材コードFROM入力時
                    $sql .= ' AND [M_企業食材].[企業食材CD] >= :shokuzaiCodeFrom';
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                }
                if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                    //範囲指定かつ食材コードTO入力時
                    $sql .= ' AND [M_企業食材].[企業食材CD] <= :shokuzaiCodeTo';
                    $parameterInfoList->addStrValue('shokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                }
                break;
        }

        //--------------------
        // 企業食材名称
        //--------------------
        if ($this->notEmpty($criteria['shokuzaiName'])) {
            $shokuzaiNameList = explode(' ', str_replace('　', ' ', $criteria['shokuzaiName']));
            $queryList = [];
            for ($idx = 0; $idx < count($shokuzaiNameList); $idx++) {
                $suffix = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameter = 'shokuzaiName_' . $suffix;
                $parameterKana = 'shokuzaiKana_' . $suffix;
                $queryList[] = " ([M_企業食材].[企業食材名称] LIKE :shokuzaiName_$suffix OR [M_企業食材].[企業食材ｶﾅ名称] LIKE :shokuzaiKana_$suffix) ";
                $shokuzaiNameLike = $this->formatToFuzzySearch($shokuzaiNameList[$idx]);
                $parameterInfoList->addStrValue($parameter, $shokuzaiNameLike);
                $parameterInfoList->addStrValue($parameterKana, $shokuzaiNameLike);
            }
            if ($queryList) {
                if ($criteria['shokuzaiNameCondition'] === '2') {
                    // いずれかを含む
                    $sql .= ' AND (' . implode(' OR ', $queryList) . ')';
                } else {
                    // 全て含む
                    $sql .= ' AND (' . implode(' AND ', $queryList) . ')';
                }
            }
        }

        //--------------------
        // 対象
        //--------------------
        switch ($criteria['targetShokuzai']) {
            case ExistsFilter::EXISTS:
                //設定済分
                $sql .= <<<SQLPARTS
 AND (
  [M_栄養成分計算].[ｶﾛﾘｰ] IS NOT NULL
  OR [M_栄養成分計算].[たんぱく質] IS NOT NULL
  OR [M_栄養成分計算].[脂質] IS NOT NULL
  OR [M_栄養成分計算].[炭水化物] IS NOT NULL
  OR [M_栄養成分計算].[ナトリウム] IS NOT NULL
  OR [M_栄養成分計算].[食塩相当量] IS NOT NULL
 )
SQLPARTS;
                break;
            case ExistsFilter::NOT_EXISTS:
                //未設定分
                $sql .= <<<SQLPARTS
 AND (
  [M_栄養成分計算].[ｶﾛﾘｰ] IS NULL
  AND [M_栄養成分計算].[たんぱく質] IS NULL
  AND [M_栄養成分計算].[脂質] IS NULL
  AND [M_栄養成分計算].[炭水化物] IS NULL
  AND [M_栄養成分計算].[ナトリウム] IS NULL
  AND [M_栄養成分計算].[食塩相当量] IS NULL
 )
SQLPARTS;
                break;
            default:
                //全て
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //登録処理実行
        return $stmt->executeSql();
    }

    /**
     * FDB商品情報と食材情報の関連付け用のサブクエリを取得する
     *
     * @param string $flgKigyoRegister 企業登録フラグ(0:仕入先/メーカー登録情報 1:企業登録情報 2:両方)
     * @return string
     */
    private function createSqlJoinTableFdbToFood(string $flgKigyoRegister): string
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL

  SELECT
  IsNull(M_FDB商品関連_企業.[企業CD], M_FDB商品関連.[企業CD]) AS 企業CD
  , IsNull(M_FDB商品関連_企業.[業者CD], M_FDB商品関連.[業者CD]) AS 業者CD
  , IsNull(M_FDB商品関連_企業.[業者食材CD], M_FDB商品関連.[業者食材CD]) AS 業者食材CD
  , IsNull(M_FDB商品関連_企業.[変換業者CD], M_FDB商品関連.[変換業者CD]) AS 変換業者CD
  , IsNull(M_FDB商品関連_企業.[メーカーコード], M_FDB商品関連.[メーカーコード]) AS メーカーコード
  , IsNull(
       M_FDB商品関連_企業.[メーカープライベートコード]
     , M_FDB商品関連.[メーカープライベートコード]
    ) AS メーカープライベートコード
  , IsNull(M_FDB商品関連_企業.[共通商品コード], M_FDB商品関連.[共通商品コード]) AS 共通商品コード
   FROM (
       SELECT
     [企業CD]
    , [業者CD]
    , [業者食材CD]
    , CASE WHEN [FDBFLG] = 1 THEN 0 ELSE
        CASE WHEN [TBLFLG] = 0 THEN [業者CD] ELSE [企業CD] END
      END AS 変換業者CD
    , [メーカーコード]
    , [メーカープライベートコード]
    , [共通商品コード]
    , CASE WHEN [TBLFLG] = 0 THEN 0 ELSE 1 END AS 企業登録FLG
     FROM [M_FDB商品関連_企業] WITH (NOLOCK)
     WHERE [企業CD] = :kigyoCode_4
   ) M_FDB商品関連_企業
   FULL JOIN (
        SELECT
     :kigyoCode_5 AS 企業CD
    , [M_FDB商品関連].[業者CD]
    , [M_FDB商品関連].[業者食材CD]
    , CASE WHEN [M_FDB商品関連].[FDBFLG] = 1 THEN 0 ELSE [M_FDB商品関連].[業者CD] END AS 変換業者CD
    , [M_FDB商品関連].[メーカーコード]
    , [M_FDB商品関連].[メーカープライベートコード]
    , [M_FDB商品関連].[共通商品コード]
    , 0 AS 企業登録FLG
     FROM [M_FDB商品関連] WITH (NOLOCK)
     INNER JOIN (
        SELECT
       [業者CD]
      , MAX([企業CD]) AS 企業CD
      , [業者食材CD]
       FROM [M_FDB商品関連] WITH (NOLOCK)
       WHERE [企業CD] = 0
       OR [企業CD] = :kigyoCode_6
       GROUP BY [業者CD], [業者食材CD]
     ) WK_TBL
     ON [M_FDB商品関連].[業者CD] = WK_TBL.[業者CD]
    AND [M_FDB商品関連].[企業CD] = WK_TBL.[企業CD]
    AND [M_FDB商品関連].[業者食材CD] = WK_TBL.[業者食材CD]
   ) M_FDB商品関連
   ON M_FDB商品関連_企業.[変換業者CD] = M_FDB商品関連.[変換業者CD]
   AND M_FDB商品関連_企業.[メーカーコード] = M_FDB商品関連.[メーカーコード]
   AND M_FDB商品関連_企業.[メーカープライベートコード] = M_FDB商品関連.[メーカープライベートコード]
   AND M_FDB商品関連_企業.[共通商品コード] = M_FDB商品関連.[共通商品コード]

SQL;

        $sql .= '   WHERE IsNull(M_FDB商品関連_企業.企業登録FLG, M_FDB商品関連.企業登録FLG) = ' . $flgKigyoRegister;
        if ($flgKigyoRegister === '1') {
            $sql = str_replace(':kigyoCode_4', ':kigyoCode_7', $sql);
            $sql = str_replace(':kigyoCode_5', ':kigyoCode_8', $sql);
            $sql = str_replace(':kigyoCode_6', ':kigyoCode_9', $sql);
        }
        return $sql;
    }

    /**
     * 不一致フラグ=0の対象データ削除
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTableMatchData(string $createDateTime)
    {
        $sql = <<<SQL
DELETE
FROM
[dbo].[WM_栄養成分計算]
WHERE [dbo].[WM_栄養成分計算].[作成日時] = :createDateTime
AND [dbo].[WM_栄養成分計算].[AspitID] = :aspitID
AND [dbo].[WM_栄養成分計算].[不一致フラグ]  = 0
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $sortKey        並び替えの第一項目（初回ワーク作成時は省略）
     * @param string $sortSequence   $sortKeyの並び替え方向（初回ワーク作成時は省略）
     * @return void
     * @throws AspitDatabaseException
     */
    private function updateWorkRowNumber(string $createDateTime, string $sortKey = '', string $sortSequence = ''): void
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_栄養成分計算] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [作成日時]
,[AspitID]
,[企業CD]
,[企業食材CD]
,[業者食材CD]
,[業者CD]
,ROW_NUMBER() OVER (ORDER BY [企業食材CD],[業者食材CD]) AS 行番号
 FROM [WM_栄養成分計算]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
) AS TMP
 WHERE [WM_栄養成分計算].[作成日時] = TMP.[作成日時]
 AND [WM_栄養成分計算].[AspitID] = TMP.[AspitID]
 AND [WM_栄養成分計算].[企業CD] = TMP.[企業CD]
 AND [WM_栄養成分計算].[企業食材CD] = TMP.[企業食材CD]
 AND [WM_栄養成分計算].[業者食材CD] = TMP.[業者食材CD]
 AND [WM_栄養成分計算].[業者CD] = TMP.[業者CD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * 明細画面表示用のデータ取得
     * @param string     $createDateTime 更新日時
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 明細表示するデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WM_栄養成分計算] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }

        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [作成日時]
 ,[AspitID]
 ,[企業CD]
 ,[企業食材CD]
 ,[企業食材名称]
 ,[業者食材CD]
 ,[業者食材名称]
 ,[仕入先名]
 ,[業者CD]
 ,[メーカーコード]
 ,[メーカープライベートコード]
 ,[共通商品コード]
 ,[調理倍率]
 ,[単価単位]
 ,[計算単位]
 ,ISNULL(convert(varchar, [変換倍率]), '') AS 変換倍率
 ,ISNULL(convert(varchar, [換算係数]), '') AS 換算係数
 ,[調理単位]
 ,[カロリー_表示]
 ,ISNULL(convert(varchar, [カロリー_計算]), '') AS カロリー_計算
 ,[カロリー_計算用]
 ,[たんぱく質_表示]
 ,ISNULL(convert(varchar, [たんぱく質_計算]), '') AS たんぱく質_計算
 ,[たんぱく質_計算用]
 ,[脂質_表示]
 ,ISNULL(convert(varchar, [脂質_計算]), '') AS 脂質_計算
 ,[脂質_計算用]
 ,[炭水化物_表示]
 ,ISNULL(convert(varchar, [炭水化物_計算]), '') AS 炭水化物_計算
 ,[炭水化物_計算用]
 ,[ナトリウム_表示]
 ,ISNULL(convert(varchar, [ナトリウム_計算]), '') AS ナトリウム_計算
 ,[ナトリウム_計算用]
 ,[食塩相当量_表示]
 ,ISNULL(convert(varchar, [食塩相当量_計算]), '') AS 食塩相当量_計算
 ,[食塩相当量_計算用]
 ,[不一致フラグ]
 ,[行番号]
 FROM [WM_栄養成分計算] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitID
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        $pagingData->data = $data;

        return $pagingData;
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * @param string $createDateTime [WM_栄養成分計算].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {

        if (array_key_exists('selectCount', $requestData)) {
            $maxKey = (int)$requestData['selectCount'];
            //行番号の情報があるレコードを１行ずつ更新する
            for ($key = 0; $key < $maxKey; $key++) {
                //SQL構築
                $sql = <<<SQL
UPDATE [WM_栄養成分計算] SET
 [変換倍率] = :conversionMagnification
 ,[換算係数] = :conversionFactor
 ,[カロリー_計算] = :calories
 ,[たんぱく質_計算] = :protein
 ,[脂質_計算] = :lipid
 ,[炭水化物_計算] = :carbohydrates
 ,[ナトリウム_計算]= :sodium
 ,[食塩相当量_計算] = :saltEquivalent
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [企業食材CD] = :kigyoShokuzaiCode
 AND [業者食材CD] = :shiiresakiShokuzaiCode
 AND [業者CD] = :shiiresakiCode
SQL;
                $parameterInfoList = new ParameterInfoList();
                $parameterInfoList->addStrValue('createDateTime', $createDateTime);
                $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
                if ($requestData['conversionMagnification_' . $key] !== '') {
                    $parameterInfoList->addDecValue('conversionMagnification', $requestData['conversionMagnification_' . $key]);
                } else {
                    $sql = str_replace(':conversionMagnification', 'null ', $sql);
                }
                if ($requestData['conversionFactor_' . $key] !== '') {
                    $parameterInfoList->addDecValue('conversionFactor', $requestData['conversionFactor_' . $key]);
                } else {
                    $sql = str_replace(':conversionFactor', 'null ', $sql);
                }
                if ($requestData['calories_' . $key] !== '') {
                    $parameterInfoList->addDecValue('calories', $requestData['calories_' . $key]);
                } else {
                    $sql = str_replace(':calories', 'null ', $sql);
                }

                if ($requestData['protein_' . $key] !== '') {
                    $parameterInfoList->addDecValue('protein', $requestData['protein_' . $key]);
                } else {
                    $sql = str_replace(':protein', 'null ', $sql);
                }
                if ($requestData['lipid_' . $key] !== '') {
                    $parameterInfoList->addDecValue('lipid', $requestData['lipid_' . $key]);
                } else {
                    $sql = str_replace(':lipid', 'null ', $sql);
                }
                if ($requestData['carbohydrates_' . $key] !== '') {
                    $parameterInfoList->addDecValue('carbohydrates', $requestData['carbohydrates_' . $key]);
                } else {
                    $sql = str_replace(':carbohydrates', 'null ', $sql);
                }
                if ($requestData['sodium_' . $key] !== '') {
                    $parameterInfoList->addDecValue('sodium', $requestData['sodium_' . $key]);
                } else {
                    $sql = str_replace(':sodium', 'null ', $sql);
                }
                if ($requestData['saltEquivalent_' . $key] !== '') {
                    $parameterInfoList->addDecValue('saltEquivalent', $requestData['saltEquivalent_' . $key]);
                } else {
                    $sql = str_replace(':saltEquivalent', 'null ', $sql);
                }

                $parameterInfoList->addIntValue('kigyoCode', $requestData['kigyo']);
                $parameterInfoList->addStrValue('kigyoShokuzaiCode', $requestData['kigyoShokuzaiCode_' . $key]);
                $parameterInfoList->addStrValue('shiiresakiShokuzaiCode', $requestData['shiiresakiShokuzaiCode_' . $key]);
                $parameterInfoList->addIntValue('shiiresakiCode', $requestData['shiiresakiCode_' . $key]);

                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindParameterInfoList($parameterInfoList);

                //更新処理
                $stmt->executeSql();
            }
        }
    }

    /**
     * FDB参加企業か判定する
     *
     * @param string $kigyoCode 企業CD
     * @return bool Finet参加企業であればTrue
     * @throws AspitDatabaseException DBエラー発生時。
     */
    private function selectExistsFDBKigyo(string $kigyoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_企業修正] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [FDB加入区分] = 1
SQL;

        //SQL実行
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);

        if ($stmt->selectExistData()) {
            //チェックＮＧ
            return true;
        } else {
            //チェックＯＫ
            return false;
        }
    }

    /**
     * 自動計算が可能な食材を取得
     * @param string $createDateTime 更新日時
     * @param string $kigyoCode      企業CD
     * @return array $automaticCalculationShokuzai 明細表示するデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectAutomaticCalculationShokuzai(string $createDateTime, string $kigyoCode): array
    {
        $automaticCalculationShokuzai = [];
        $checkFDBKigyo = $this->selectExistsFDBKigyo($kigyoCode);
        //商品情報登録者の企業区分ごとに処理を行う
        for ($idx = 0; $idx < 3; $idx++) {
            $parameterInfoList = new ParameterInfoList();
            //SQL構築(表示用リスト取得)
            $sql = <<<SQL
  Select distinct
   M_業者企業食材.企業CD
  , M_業者企業食材.企業食材CD AS 企業食材CD
  , M_業者企業食材.業者CD AS 業者CD
  , M_業者企業食材.業者食材CD AS 業者食材CD
  , M_FDB商品情報_商品基本他.メーカーコード
  , M_FDB商品情報_商品基本他.メーカープライベートコード
  , M_FDB商品情報_商品基本他.共通商品コード
SQL;
            if ($idx === 0) {
                $sql .= '
   FROM M_FDB商品情報_商品基本他 WITH (NOLOCK)
   LEFT JOIN VM_FDBﾒｰｶｰ登録商品 WITH (NOLOCK)
   ON M_FDB商品情報_商品基本他.業者CD = 0
   AND M_FDB商品情報_商品基本他.メーカーコード = VM_FDBﾒｰｶｰ登録商品.メーカーコード
   AND M_FDB商品情報_商品基本他.メーカープライベートコード = VM_FDBﾒｰｶｰ登録商品.メーカープライベートコード
   AND M_FDB商品情報_商品基本他.共通商品コード = VM_FDBﾒｰｶｰ登録商品.共通商品コード
   INNER JOIN (
    SELECT
     CASE WHEN WK_TBL_FDB商品関連.企業CD <> 0 THEN WK_TBL_FDB商品関連.企業CD ELSE :kigyoCode_0 END AS 企業CD
     , WK_TBL_FDB商品関連.業者CD
     , CASE WHEN WK_TBL_FDB商品関連.FDBFLG = 0 THEN WK_TBL_FDB商品関連.業者CD ELSE 0 END AS 変換業者CD
     , WK_TBL_FDB商品関連.業者食材CD
     , WK_TBL_FDB商品関連.メーカーコード
     , WK_TBL_FDB商品関連.メーカープライベートコード
     , WK_TBL_FDB商品関連.共通商品コード
     from(
      SELECT
       CASE WHEN M_FDB商品関連.企業CD <> 0 THEN M_FDB商品関連.企業CD ELSE :kigyoCode_1 END AS 企業CD
       , M_FDB商品関連.業者CD
       , CASE WHEN M_FDB商品関連.FDBFLG = 0 THEN M_FDB商品関連.業者CD ELSE 0 END AS 変換業者CD
       , M_FDB商品関連.FDBFLG
       , M_FDB商品関連.業者食材CD
       , M_FDB商品関連.メーカーコード
       , M_FDB商品関連.メーカープライベートコード
       , M_FDB商品関連.共通商品コード
       FROM (
        SELECT
         MAX(企業CD) AS 企業CD
         , 業者CD
         , 業者食材CD
         FROM M_FDB商品関連 WITH (NOLOCK)
         WHERE 企業CD = 0
         OR 企業CD = :kigyoCode_2
         GROUP BY 業者CD, 業者食材CD
        ) TBL_FDB商品関連
        LEFT JOIN M_FDB商品関連 WITH (NOLOCK)
        ON TBL_FDB商品関連.業者CD = M_FDB商品関連.業者CD
        AND TBL_FDB商品関連.企業CD = M_FDB商品関連.企業CD
        AND TBL_FDB商品関連.業者食材CD = M_FDB商品関連.業者食材CD
       ) WK_TBL_FDB商品関連
       LEFT JOIN M_FDB商品関連_企業 WITH (NOLOCK)
       ON WK_TBL_FDB商品関連.業者CD = M_FDB商品関連_企業.業者CD
       AND WK_TBL_FDB商品関連.企業CD = M_FDB商品関連_企業.企業CD
       AND WK_TBL_FDB商品関連.業者食材CD = M_FDB商品関連_企業.業者食材CD
       WHERE M_FDB商品関連_企業.業者CD Is Null
   ) M_FDB商品関連
   ON M_FDB商品情報_商品基本他.業者CD = M_FDB商品関連.変換業者CD
   AND M_FDB商品情報_商品基本他.メーカーコード = M_FDB商品関連.メーカーコード
   AND M_FDB商品情報_商品基本他.メーカープライベートコード = M_FDB商品関連.メーカープライベートコード
   AND M_FDB商品情報_商品基本他.共通商品コード = M_FDB商品関連.共通商品コード
';
                $parameterInfoList->addIntValue('kigyoCode_0', $kigyoCode);
                $parameterInfoList->addIntValue('kigyoCode_1', $kigyoCode);
                $parameterInfoList->addIntValue('kigyoCode_2', $kigyoCode);

            } elseif ($idx === 1) {
                $sql .= '
   FROM M_FDB商品情報_商品基本他 WITH (NOLOCK)
   INNER JOIN M_FDB商品関連_企業 M_FDB商品関連 WITH (NOLOCK)
   ON (
    M_FDB商品情報_商品基本他.業者CD = M_FDB商品関連.業者CD
    OR M_FDB商品情報_商品基本他.業者CD = 0
   )
   AND M_FDB商品情報_商品基本他.メーカーコード = M_FDB商品関連.メーカーコード
   AND M_FDB商品情報_商品基本他.メーカープライベートコード = M_FDB商品関連.メーカープライベートコード
   AND M_FDB商品情報_商品基本他.共通商品コード = M_FDB商品関連.共通商品コード
';
            } else {
                $sql .= '
   FROM M_FDB商品情報_商品基本他_企業 M_FDB商品情報_商品基本他 WITH (NOLOCK)
   INNER JOIN M_FDB商品関連_企業 M_FDB商品関連 WITH (NOLOCK)
   ON M_FDB商品情報_商品基本他.企業CD = M_FDB商品関連.企業CD
   AND M_FDB商品情報_商品基本他.メーカーコード = M_FDB商品関連.メーカーコード
   AND M_FDB商品情報_商品基本他.メーカープライベートコード = M_FDB商品関連.メーカープライベートコード
   AND M_FDB商品情報_商品基本他.共通商品コード = M_FDB商品関連.共通商品コード
';
            }

            $sql .= '
   INNER JOIN M_業者企業食材 WITH (NOLOCK)
   ON M_FDB商品関連.企業CD = M_業者企業食材.企業CD
   AND M_FDB商品関連.業者CD = M_業者企業食材.業者CD
   AND M_FDB商品関連.業者食材CD = M_業者企業食材.業者食材CD
   INNER JOIN M_企業食材 WITH (NOLOCK)
   ON M_業者企業食材.企業CD = M_企業食材.企業CD
   AND M_業者企業食材.企業食材CD = M_企業食材.企業食材CD
   INNER JOIN M_仕入先 WITH (NOLOCK)
   ON M_FDB商品関連.業者CD = M_仕入先.仕入先CD
   LEFT JOIN M_単位
   ON M_企業食材.調理単位CD = M_単位.単位CD
';
            if ($idx <> 2) {
                $sql .= '
   LEFT JOIN M_FDBASPIT使用期間 WITH (NOLOCK)
   ON M_FDB商品情報_商品基本他.業者CD = M_FDBASPIT使用期間.業者CD
   AND M_FDB商品情報_商品基本他.メーカーコード = M_FDBASPIT使用期間.メーカーコード
   AND M_FDB商品情報_商品基本他.メーカープライベートコード = M_FDBASPIT使用期間.メーカープライベートコード
   AND M_FDB商品情報_商品基本他.共通商品コード = M_FDBASPIT使用期間.共通商品コード
   LEFT JOIN M_FDB商品情報_計算用栄養成分
   ON M_FDB商品情報_商品基本他.業者CD = M_FDB商品情報_計算用栄養成分.業者CD
   AND M_FDB商品情報_商品基本他.メーカーコード = M_FDB商品情報_計算用栄養成分.メーカーコード
   AND M_FDB商品情報_商品基本他.メーカープライベートコード = M_FDB商品情報_計算用栄養成分.メーカープライベートコード
   AND M_FDB商品情報_商品基本他.共通商品コード = M_FDB商品情報_計算用栄養成分.共通商品コード
';
            } else {
                $sql .= '
   LEFT JOIN M_FDBASPIT使用期間_企業 M_FDBASPIT使用期間 WITH (NOLOCK)
   ON M_FDB商品情報_商品基本他.企業CD = M_FDBASPIT使用期間.企業CD
   AND M_FDB商品情報_商品基本他.メーカーコード = M_FDBASPIT使用期間.メーカーコード
   AND M_FDB商品情報_商品基本他.メーカープライベートコード = M_FDBASPIT使用期間.メーカープライベートコード
   AND M_FDB商品情報_商品基本他.共通商品コード = M_FDBASPIT使用期間.共通商品コード
   LEFT JOIN M_FDB商品情報_計算用栄養成分_企業 M_FDB商品情報_計算用栄養成分
   ON M_FDB商品情報_商品基本他.企業CD = M_FDB商品情報_計算用栄養成分.企業CD
   AND M_FDB商品情報_商品基本他.メーカーコード = M_FDB商品情報_計算用栄養成分.メーカーコード
   AND M_FDB商品情報_商品基本他.メーカープライベートコード = M_FDB商品情報_計算用栄養成分.メーカープライベートコード
   AND M_FDB商品情報_商品基本他.共通商品コード = M_FDB商品情報_計算用栄養成分.共通商品コード
';
            }

            if ($idx === 0) {
                $sql .= '
   WHERE
   (
    M_業者企業食材.企業CD = :kigyoCode_3
    OR (
     M_FDB商品情報_商品基本他.業者CD = 0
     AND VM_FDBﾒｰｶｰ登録商品.FDB取込ﾌﾗｸﾞ = 0
     AND VM_FDBﾒｰｶｰ登録商品.非公開ﾌﾗｸﾞ = 0
     AND VM_FDBﾒｰｶｰ登録商品.指定業者CD = 0
     AND M_業者企業食材.企業CD Is Not Null
    )';
                //FDBを利用している場合
                if ($checkFDBKigyo) {
                    $sql .= '
    OR (
     M_FDB商品情報_商品基本他.業者CD = 0
     AND VM_FDBﾒｰｶｰ登録商品.FDB取込ﾌﾗｸﾞ = 1
     AND VM_FDBﾒｰｶｰ登録商品.非公開ﾌﾗｸﾞ = 0
     AND VM_FDBﾒｰｶｰ登録商品.ASPITﾒｰｶｰCD = 0
     AND VM_FDBﾒｰｶｰ登録商品.指定業者CD = 0
    )';
                }
                $sql .= '
   )
';

            } elseif ($idx === 1) {
                $sql .= '
   WHERE M_業者企業食材.企業CD = :kigyoCode_3
   AND M_FDB商品関連.TBLFLG = 0
';
            } else {
                $sql .= '
   WHERE M_業者企業食材.企業CD = :kigyoCode_3
   AND M_FDB商品関連.TBLFLG = 1
';
            }
            $parameterInfoList->addIntValue('kigyoCode_3', $kigyoCode);

            $sql .= /** @lang text */
                <<<SQL
   AND CASE WHEN M_FDBASPIT使用期間.ASPIT使用開始日 IS NULL OR M_FDBASPIT使用期間.ASPIT使用開始日 = ''
    THEN '0000/00/00'
    ELSE M_FDBASPIT使用期間.ASPIT使用開始日
    END <= :createDate_1
   AND CASE WHEN M_FDBASPIT使用期間.ASPIT使用終了日 IS NULL OR M_FDBASPIT使用期間.ASPIT使用終了日 = ''
    THEN '9999/99/99'
    ELSE M_FDBASPIT使用期間.ASPIT使用終了日
SQL;
            $createDate = date('Y/m/d', strtotime($createDateTime));
            $parameterInfoList->addStrValue('createDate_1', $createDate);

            $sql .= /** @lang text */
                <<<SQL
    END >= :createDate_2
SQL;
            if ($idx <> 2) {
                $day = new DateTime($createDateTime);
                $parameterInfoList->addStrValue('createDate_2', $day->modify('-1 year')->format('Y/m/d'));
            } else {
                $parameterInfoList->addStrValue('createDate_2', $createDate);
            }

            $sql .= '
AND (
 M_FDB商品情報_計算用栄養成分.[計算用栄養成分：エネルギー（ｋｃａｌ）] is not null
 OR M_FDB商品情報_計算用栄養成分.[計算用栄養成分：たんぱく質（ｇ）] is not null
 OR M_FDB商品情報_計算用栄養成分.[計算用栄養成分：脂質（ｇ）] is not null
 OR M_FDB商品情報_計算用栄養成分.[計算用栄養成分：炭水化物（ｇ）] is not null
 OR M_FDB商品情報_計算用栄養成分.[計算用栄養成分：ナトリウム（ｍｇ）] is not null
 OR M_FDB商品情報_計算用栄養成分.[計算用栄養成分：食塩相当量（ｇ）] is not null
)
AND M_業者企業食材.商品情報管理区分 = 0
';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);

            //複数項目取得
            $automaticCalculationShokuzai = array_merge($automaticCalculationShokuzai, $stmt->selectArrayData());
        }
        return $automaticCalculationShokuzai;
    }


    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * [WM_栄養成分計算]による[M_栄養成分計算]のレコード更新・削除処理。
     *
     * @param string $createDateTime [WM_栄養成分計算].[作成日時]
     * @param string $updateDateTime [M_栄養成分計算].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime): int
    {
        //M_栄養成分計算から対象データを削除
        //SQL構築
        $sql = <<<SQL
DELETE [M_栄養成分計算]
 FROM [M_栄養成分計算]
 INNER JOIN [WM_栄養成分計算]
 ON [M_栄養成分計算].企業CD	= [WM_栄養成分計算].企業CD
 AND [M_栄養成分計算].[企業食材CD] = [WM_栄養成分計算].[企業食材CD]
 AND [M_栄養成分計算].[業者食材CD] = [WM_栄養成分計算].[業者食材CD]
 AND [M_栄養成分計算].[業者CD] = [WM_栄養成分計算].[業者CD]
 WHERE [WM_栄養成分計算].[作成日時] = :createDateTime
 AND [WM_栄養成分計算].[AspitID] = :aspitId

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        //M_栄養成分計算にデータ登録
        //SQL構築
        $sql = <<<SQL
 INSERT  INTO [M_栄養成分計算]
(
 [企業CD]
 ,[企業食材CD]
 ,[業者食材CD]
 ,[業者CD]
 ,[メーカーコード]
 ,[メーカープライベートコード]
 ,[共通商品コード]
 ,[計算単位]
 ,[変換倍率]
 ,[換算係数]
 ,[カロリー]
 ,[たんぱく質]
 ,[脂質]
 ,[炭水化物]
 ,[ナトリウム]
 ,[食塩相当量]
 ,[ﾕｰｻﾞID]
 ,[更新日付]
)
SELECT
  [WM_栄養成分計算].[企業CD]
 ,[WM_栄養成分計算].[企業食材CD]
 ,[WM_栄養成分計算].[業者食材CD]
 ,[WM_栄養成分計算].[業者CD]
 ,[WM_栄養成分計算].[メーカーコード]
 ,[WM_栄養成分計算].[メーカープライベートコード]
 ,[WM_栄養成分計算].[共通商品コード]
 ,[WM_栄養成分計算].[計算単位]
 ,[WM_栄養成分計算].[変換倍率]
 ,[WM_栄養成分計算].[換算係数]
 ,[WM_栄養成分計算].[カロリー_計算]
 ,[WM_栄養成分計算].[たんぱく質_計算]
 ,[WM_栄養成分計算].[脂質_計算]
 ,[WM_栄養成分計算].[炭水化物_計算]
 ,[WM_栄養成分計算].[ナトリウム_計算]
 ,[WM_栄養成分計算].[食塩相当量_計算]
 ,:logonUserId AS ﾕｰｻﾞID
 ,:updateDateTime AS 更新日付
 FROM [WM_栄養成分計算] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND (
  [WM_栄養成分計算].[カロリー_計算] is not null
  OR [WM_栄養成分計算].[たんぱく質_計算] is not null
  OR [WM_栄養成分計算].[脂質_計算] is not null
  OR [WM_栄養成分計算].[炭水化物_計算] is not null
  OR [WM_栄養成分計算].[ナトリウム_計算] is not null
  OR [WM_栄養成分計算].[食塩相当量_計算] is not null
  OR [WM_栄養成分計算].[変換倍率] is not null
  OR [WM_栄養成分計算].[換算係数] is not null
 )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

}
