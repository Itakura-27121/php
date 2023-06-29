<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxChubunruiDao;
use App\Controller\Food\Api\Dao\SelectboxDaibunruiDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use DateTime;
use DateTimeImmutable;


/**
 * 「栄養成分計算マスタ」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・以下のURLを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239310 - コーディング規約/SQL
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
     * 大分類リストの存在チェック処理。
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
            $this->disagreementDeleteWorkTable($createDateTime);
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
, [M_栄養成分計算].[換算係数]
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
  CASE WHEN [新仕入先開始日] <= :createDateTime_2 THEN [新食材ID] ELSE [旧食材ID] END AS 食材ID
   FROM [M_食材店舗単価] WITH (NOLOCK)
   WHERE
   [M_食材店舗単価].[企業CD] = :kigyoCode_1
  UNION
  SELECT
  CASE WHEN [新仕入先開始日] <= :createDateTime_3 THEN [新食材ID] ELSE [旧食材ID] END AS 食材ID
   FROM [M_食材地区単価] WITH (NOLOCK)
   WHERE
   [M_食材地区単価].[企業CD] = :kigyoCode_2
  UNION
  SELECT
  CASE WHEN [新仕入先開始日] <= :createDateTime_4 THEN [新食材ID] ELSE [旧食材ID] END AS 食材ID
   FROM [M_企業食材] WITH (NOLOCK)
   WHERE
   [M_企業食材].[企業CD] = :kigyoCode_3
 ) AS [M_食材地区店舗単価]
 ON [M_業者企業食材].食材ID = [M_食材地区店舗単価].[食材ID]
 INNER JOIN [M_仕入先] WITH (NOLOCK)
 ON [M_業者企業食材].[業者CD] = [M_仕入先].[仕入先CD]
SQLPARTS;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime_1', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('createDateTime_1', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('createDateTime_2', $createDateTime);
        $parameterInfoList->addIntValue('kigyoCode_1', $criteria['kigyo']);
        $parameterInfoList->addStrValue('createDateTime_3', $createDateTime);
        $parameterInfoList->addIntValue('kigyoCode_2', $criteria['kigyo']);
        $parameterInfoList->addStrValue('createDateTime_4', $createDateTime);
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
            $sql = str_replace('     WHERE 企業CD = :kigyoCode_4', '     WHERE 企業CD = :kigyoCode_4  AND M_FDB商品関連_企業.[業者CD] = :shiiresaki_1', $sql);
            $sql = str_replace('     WHERE 企業CD = :kigyoCode_7', '     WHERE 企業CD = :kigyoCode_7  AND M_FDB商品関連_企業.[業者CD] = :shiiresaki_2', $sql);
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
 AND [M_業者企業食材].[取扱終了日] > :createDateTime_5
 AND [M_食材地区店舗単価].[食材ID] IS NOT NULL
SQLPARTS;
            $parameterInfoList->addStrValue('createDateTime_5', $createDateTime);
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
                    $parameterInfoList->addStrValue('shokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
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
  AND [M_栄養成分計算].[たんぱく質] IS NOT NULL
  AND [M_栄養成分計算].[脂質] IS NOT NULL
  AND [M_栄養成分計算].[炭水化物] IS NOT NULL
  AND [M_栄養成分計算].[ナトリウム] IS NOT NULL
  AND [M_栄養成分計算].[食塩相当量] IS NOT NULL
 )
SQLPARTS;
                break;
            case ExistsFilter::NOT_EXISTS:
                //未設定分
                $sql .= <<<SQLPARTS
 AND (
  [M_栄養成分計算].[ｶﾛﾘｰ] IS NULL
  OR [M_栄養成分計算].[たんぱく質] IS NULL
  OR [M_栄養成分計算].[脂質] IS NULL
  OR [M_栄養成分計算].[炭水化物] IS NULL
  OR [M_栄養成分計算].[ナトリウム] IS NULL
  OR [M_栄養成分計算].[食塩相当量] IS NULL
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
    private function disagreementDeleteWorkTable(string $createDateTime)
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

        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            //行番号の情報があるレコードを１行ずつ更新する
            for ($key = 0; $key <= $maxKey; $key++) {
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
                if ($requestData['conversionMagnification_' . $key]) {
                    $parameterInfoList->addIntValue('conversionMagnification', $requestData['conversionMagnification_' . $key]);
                } else {
                    $sql = str_replace(':conversionMagnification', 'null ', $sql);
                }
                if ($requestData['conversionFactor_' . $key]) {
                    $parameterInfoList->addIntValue('conversionFactor', $requestData['conversionFactor_' . $key]);
                } else {
                    $sql = str_replace(':conversionFactor', 'null ', $sql);
                }
                if ($requestData['calories_' . $key]) {
                    $parameterInfoList->addIntValue('calories', $requestData['calories_' . $key]);
                } else {
                    $sql = str_replace(':calories', 'null ', $sql);
                }

                if ($requestData['protein_' . $key]) {
                    $parameterInfoList->addIntValue('protein', $requestData['protein_' . $key]);
                } else {
                    $sql = str_replace(':protein', 'null ', $sql);
                }
                if ($requestData['lipid_' . $key]) {
                    $parameterInfoList->addIntValue('lipid', $requestData['lipid_' . $key]);
                } else {
                    $sql = str_replace(':lipid', 'null ', $sql);
                }
                if ($requestData['carbohydrates_' . $key]) {
                    $parameterInfoList->addIntValue('carbohydrates', $requestData['carbohydrates_' . $key]);
                } else {
                    $sql = str_replace(':carbohydrates', 'null ', $sql);
                }
                if ($requestData['sodium_' . $key]) {
                    $parameterInfoList->addIntValue('sodium', $requestData['sodium_' . $key]);
                } else {
                    $sql = str_replace(':sodium', 'null ', $sql);
                }
                if ($requestData['saltEquivalent_' . $key]) {
                    $parameterInfoList->addIntValue('saltEquivalent', $requestData['saltEquivalent_' . $key]);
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
     * 自動計算が可能な食材を取得
     * @param string $createDateTime 更新日時
     * @param string $kigyoCode      企業CD
     * @return array $automaticCalculationShokuzai 明細表示するデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectAutomaticCalculationShokuzai(string $createDateTime, string $kigyoCode): array
    {
        $automaticCalculationShokuzai = [];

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
   LEFT JOIN M_FDBﾒｰｶｰ登録商品 WITH (NOLOCK)
   ON M_FDB商品情報_商品基本他.業者CD = 0
   AND M_FDB商品情報_商品基本他.メーカーコード = M_FDBﾒｰｶｰ登録商品.メーカーコード
   AND M_FDB商品情報_商品基本他.メーカープライベートコード = M_FDBﾒｰｶｰ登録商品.メーカープライベートコード
   AND M_FDB商品情報_商品基本他.共通商品コード = M_FDBﾒｰｶｰ登録商品.共通商品コード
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
     AND M_FDBﾒｰｶｰ登録商品.ﾌｧｲﾈｯﾄﾌﾗｸﾞ = 0
     AND M_FDBﾒｰｶｰ登録商品.非公開ﾌﾗｸﾞ = 0
     AND M_FDBﾒｰｶｰ登録商品.指定業者CD = 0
     AND M_業者企業食材.企業CD Is Not Null
    )
    OR (
     M_FDB商品情報_商品基本他.業者CD = 0
     AND M_FDBﾒｰｶｰ登録商品.ﾌｧｲﾈｯﾄﾌﾗｸﾞ = 1
     AND M_FDBﾒｰｶｰ登録商品.非公開ﾌﾗｸﾞ = 0
     AND M_FDBﾒｰｶｰ登録商品.ASPITﾒｰｶｰCD = 0
     AND M_FDBﾒｰｶｰ登録商品.指定業者CD = 0
    )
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

            $sql .= /** @lang text */<<<SQL
   AND CASE WHEN M_FDBASPIT使用期間.ASPIT使用開始日 IS NULL OR M_FDBASPIT使用期間.ASPIT使用開始日 = ''
    THEN '0000/00/00'
    ELSE M_FDBASPIT使用期間.ASPIT使用開始日
    END <= :createDateTime_1
   AND CASE WHEN M_FDBASPIT使用期間.ASPIT使用終了日 IS NULL OR M_FDBASPIT使用期間.ASPIT使用終了日 = ''
    THEN '9999/99/99'
    ELSE M_FDBASPIT使用期間.ASPIT使用終了日
SQL;
            $parameterInfoList->addStrValue('createDateTime_1', date('Y/m/d', strtotime($createDateTime)));

            $sql .= /** @lang text */<<<SQL
    END >= :createDateTime_2
SQL;
            if ($idx <> 2) {
                $day = new DateTime($createDateTime);
                $parameterInfoList->addStrValue('createDateTime_2', $day->modify('-1 year')->format('Y/m/d'));
            } else {
                $parameterInfoList->addStrValue('createDateTime_2', date('Y/m/d', strtotime($createDateTime)));
            }

            $sql .= '
AND M_FDB商品情報_計算用栄養成分.[計算用栄養成分：エネルギー（ｋｃａｌ）] is not null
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
 LEFT JOIN [WM_栄養成分計算]
 ON [M_栄養成分計算].企業CD	= [WM_栄養成分計算].企業CD
 AND [M_栄養成分計算].[企業食材CD] = [WM_栄養成分計算].[企業食材CD]
 AND [M_栄養成分計算].[業者食材CD] = [WM_栄養成分計算].[業者食材CD]
 AND [M_栄養成分計算].[業者CD] = [WM_栄養成分計算].[業者CD]
 WHERE [WM_栄養成分計算].[作成日時] = :createDateTime
 AND [WM_栄養成分計算].[AspitID] = :aspitId
 AND (
  [M_栄養成分計算].[ｶﾛﾘｰ] <> [WM_栄養成分計算].[カロリー_計算]
  OR [M_栄養成分計算].[たんぱく質] <> [WM_栄養成分計算].[たんぱく質_計算]
  OR [M_栄養成分計算].[脂質] <> [WM_栄養成分計算].[脂質_計算]
  OR [M_栄養成分計算].[炭水化物] <> [WM_栄養成分計算].[炭水化物_計算]
  OR [M_栄養成分計算].[ナトリウム] <> [WM_栄養成分計算].[ナトリウム_計算]
  OR [M_栄養成分計算].[食塩相当量] <> [WM_栄養成分計算].[食塩相当量_計算]
  OR [M_栄養成分計算].[変換倍率] <> [WM_栄養成分計算].[変換倍率]
  OR [M_栄養成分計算].[換算係数] <> [WM_栄養成分計算].[換算係数]
  OR [WM_栄養成分計算].[カロリー_計算] is null
  OR [WM_栄養成分計算].[たんぱく質_計算] is null
  OR [WM_栄養成分計算].[脂質_計算] is null
  OR [WM_栄養成分計算].[炭水化物_計算] is null
  OR [WM_栄養成分計算].[ナトリウム_計算] is null
  OR [WM_栄養成分計算].[食塩相当量_計算] is null
  OR [WM_栄養成分計算].[変換倍率] is null
  OR [WM_栄養成分計算].[換算係数] is null
 )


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
 LEFT JOIN [M_栄養成分計算] WITH(NOLOCK)
  ON [M_栄養成分計算].[企業CD] = [WM_栄養成分計算].[企業CD]
 AND [M_栄養成分計算].[企業食材CD] = [WM_栄養成分計算].[企業食材CD]
 AND [M_栄養成分計算].[業者食材CD] = [WM_栄養成分計算].[業者食材CD]
 AND [M_栄養成分計算].[業者CD] = [WM_栄養成分計算].[業者CD]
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


    //region index等での利用を想定したサンプルメソッド群

    /**
     * 店舗リストの存在チェック処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        //TODO: このサンプルのようにＤＡＯから他のＤＡＯのメソッドを呼んでもよい。
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 設定リストの取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        //TODO: 以下はログオン毎に1レコードになる値を取得するSQLのサンプルです
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_仕入先].[FDB使用区分]
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_仕入先] WITH(NOLOCK)
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_仕入先].[仕入先CD] = :kigyoCode
SQL;
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_企業].[決算日]
,[M_企業].[月度ﾌﾗｸﾞ]
,[M_企業修正].[終了店舗表示期間]
,CASE WHEN EXISTS (SELECT * FROM [M_中分類] WITH(NOLOCK) WHERE [M_中分類].[企業CD] = [M_企業].[企業CD])
 THEN 1
 ELSE 0
 END AS 中分類有無
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_企業] WITH(NOLOCK)
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [M_企業].[企業CD]
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_企業].[企業CD] = :kigyoCode
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region getメソッドでの利用を想定したサンプルメソッド
    /**
     * DBシステム日時の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return DateTimeImmutable DBシステム日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDatabaseTime(): DateTimeImmutable
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss.fff') AS currentDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        try {
            //単一項目取得
            return date_create_immutable($stmt->selectFirstData());
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region ワークテーブルの操作関連のサンプルメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable1(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable1($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);
        //行番号の更新
        $this->updateWorkRowNumber1($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable1(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WZ_PHPプロトタイプ用]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WZ_PHPプロトタイプ用]
([作成日時]
,[AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [Z_プロトタイプ用] WITH(NOLOCK)
 WHERE [プロトタイプCD] > 0
SQL;
        //TODO: ParameterInfoListの利用は条件分岐パラメータが多い場合に推奨
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // コード
        //--------------------
        $protoCodeList = [];
        switch ($criteria['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] = :protoCodeFrom';
                    $parameterInfoList->addIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['protoCodeList']));
                }
                if ($protoCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($protoCodeList); $idx++) {
                        $parameter = 'protoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $protoCodeList[$idx]);
                    }
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] LIKE :protoCodeLike';
                    //TODO: 前方一致検索では formatToForwardMatch() を使うこと
                    $protoCodeLike = $this->formatToForwardMatch($criteria['protoCodeFrom']);
                    $parameterInfoList->addStrValue('protoCodeLike', $protoCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] >= :protoCodeFrom';
                    $parameterInfoList->addIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                if ($this->notEmpty($criteria['protoCodeTo'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] <= :protoCodeTo';
                    $parameterInfoList->addIntValue('protoCodeTo', $criteria['protoCodeTo']);
                }
                break;
        }

        //--------------------
        // 名称
        //--------------------
        if ($this->notEmpty($criteria['protoName'])) {
            $sql .= ' AND [Z_プロトタイプ用].[プロトタイプ名称] like :protoName';
            //TODO: あいまい検索では formatToFuzzySearch() を使うこと
            $protoNameLike = $this->formatToFuzzySearch($criteria['protoName']);
            $parameterInfoList->addStrValue('protoName', $protoNameLike);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: 並び替えを動的に変更する場合、このメソッドに引数を増やして対応することを想定
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber1(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WZ_PHPプロトタイプ用].[作成日時]
,[WZ_PHPプロトタイプ用].[AspitID]
,[WZ_PHPプロトタイプ用].[プロトタイプCD]
,ROW_NUMBER() OVER (ORDER BY [WZ_PHPプロトタイプ用].[プロトタイプCD]) AS 行番号
 FROM [WZ_PHPプロトタイプ用]
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WZ_PHPプロトタイプ用].[作成日時]
 AND TMP.[AspitID] = [WZ_PHPプロトタイプ用].[AspitID]
 AND TMP.[プロトタイプCD] = [WZ_PHPプロトタイプ用].[プロトタイプCD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData1(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [プロトタイプ名称] = :name
,[プロトタイプ区分] = :kubun
,[プロトタイプ数量] = :amount
,[プロトタイプ倍率] = :rate
,[プロトタイプファイル名] = :fileName
,[削除フラグ] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [プロトタイプCD] = :code
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //TODO: デフォルト値の追加によりチェックボックス等の漏れを防止
                $requestData += [
                    'code_' . $key       => '',
                    'name_' . $key       => '',
                    'kubun_' . $key      => 0,
                    'amount_' . $key     => 0,
                    'rate_' . $key       => 0,
                    'fileName_' . $key   => '',
                    'deleteFlag_' . $key => 0,
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
                    $stmt->bindStrValue('name', $requestData['name_' . $key]);
                    $stmt->bindIntValue('kubun', $requestData['kubun_' . $key]);
                    $stmt->bindIntValue('amount', $requestData['amount_' . $key]);
                    $stmt->bindDecValue('rate', $requestData['rate_' . $key]);
                    $stmt->bindStrValue('fileName', $requestData['fileName_' . $key]);
                    $stmt->bindBoolValue('deleteFlag', ($requestData['deleteFlag_' . $key] === '1'));
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai1(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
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
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
,[行番号]
,[削除フラグ]
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //TODO: ※必要があれば $data の加工も可能（※foreach時の「&」による参照渡しはこのような加工時のみ使用すること）
        //foreach ($data as &$row) {
        //    $row['加工情報'] = 1;
        //}
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * [Z_プロトタイプ設定]のレコード更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ設定].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_プロトタイプ設定] SET
 [名称検索可否] = :enableSearchName
,[数量最小値] = :minAmount
,[数量最大値] = :maxAmount
,[ﾕｰｻﾞID] = :logonUserId
,[更新日付] = :updateDateTime
 WHERE [ID] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindBoolValue('enableSearchName', $requestData['enableSearchName'] === EnableFilter::ENABLE);
        $stmt->bindIntValue('minAmount', $requestData['minAmount']);
        $stmt->bindIntValue('maxAmount', $requestData['maxAmount']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WZ_PHPプロトタイプ用]による[Z_プロトタイプ用]のレコード更新・削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: ※MERGE文のサンプルとしてINSERTも書いておく。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords1(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [Z_プロトタイプ用] USING
(SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[削除フラグ]
,:logonUserId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 ON TMP.[プロトタイプCD] = [Z_プロトタイプ用].[プロトタイプCD]
 WHEN MATCHED AND [削除フラグ] = 1 THEN
 DELETE
 WHEN MATCHED AND [削除フラグ] = 0 THEN
 UPDATE SET
 [プロトタイプ名称] = TMP.[プロトタイプ名称]
,[プロトタイプ区分] = TMP.[プロトタイプ区分]
,[プロトタイプ数量] = TMP.[プロトタイプ数量]
,[プロトタイプ倍率] = TMP.[プロトタイプ倍率]
,[プロトタイプファイル名] = TMP.[プロトタイプファイル名]
 WHEN NOT MATCHED THEN
 INSERT
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[プロトタイプCD]
,TMP.[プロトタイプ名称]
,TMP.[プロトタイプ区分]
,TMP.[プロトタイプ数量]
,TMP.[プロトタイプ倍率]
,TMP.[プロトタイプファイル名]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
);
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

    //region insertメソッドでの利用を想定したサンプルメソッド
    /**
     * [Z_プロトタイプ用]のレコード登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [Z_プロトタイプ用]
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:prototypeCode
,:prototypeName
,:prototypeKubun
,:prototypeAmount
,:prototypeRate
,:prototypeFileName
,:logonUserId
,:updateDateTime
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('prototypeCode', $requestData['code']);
        $stmt->bindStrValue('prototypeName', $requestData['name']);
        $stmt->bindIntValue('prototypeKubun', $requestData['kubun']);
        $stmt->bindIntValue('prototypeAmount', $requestData['amount']);
        $stmt->bindDecValue('prototypeRate', $requestData['rate']);
        $stmt->bindStrValue('prototypeFileName', $requestData['fileName']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }
    //endregion

    //region previewメソッドでの利用を想定したサンプルメソッド
    /**
     * [SVJ_納品明細書_通常伝票]作成処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * サンプルなのでべたべたに固定値。
     *
     * @param string $createDateTime [SVJ_納品明細書_通常伝票].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkForPdf(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書_通常伝票]
([SESSIONID]
,[作成日時]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[消費税]
,[合計金額]
,[伝票金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[摘要文言]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
)
 VALUES
(:sessionId
,:createDateTime
,0
,''
,0
,0
,''
,0
,''
,0
,''
,0
,0
,0
,''
,0
,''
,''
,''
,''
,0
,''
,''
,''
,''
,''
,0
,0
,''
,''
,0
,0
,0
,0
,0
,0
,0
,0
,0
,0
,0
,1
,''
,''
,''
,0
,0
,''
,0
,''
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('sessionId', substr($this->getAspitID(), 0, 20));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * ワーク存在チェックと帳票用SQL取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [SVJ_納品明細書_通常伝票].[作成日時]
     * @return string 帳票用SQL（※データなし時は空文字・※帳票用SQLはアドホッククエリ）
     * @throws AspitNoRecordException レコードなし時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkAndGetPdfSql(string $createDateTime): string
    {
        $sessionId = substr($this->getAspitID(), 0, 20);
        //SQL構築
        $sql = <<<SQL
SELECT
 [SVJ_納品明細書_通常伝票].*
,CASE WHEN [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = '1'
 THEN (CASE WHEN [FCｵｰﾅｰ企業CD] = '0' THEN [企業CD] ELSE ISNULL([FCｵｰﾅｰ企業CD],[企業CD]) END)
 ELSE [企業CD]
 END AS 表示企業CD
,CASE WHEN [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = '1'
 THEN (CASE WHEN [FCｵｰﾅｰ企業CD] = '0' THEN [企業名] ELSE ISNULL([FCｵｰﾅｰ企業名],[企業名]) END)
 ELSE [企業名]
 END AS 表示企業名
 FROM [SVJ_納品明細書_通常伝票] WITH(NOLOCK)
 WHERE [SESSIONID] = '{$sessionId}'
 AND [作成日時] = '{$createDateTime}'
 AND [選択ﾌﾗｸﾞ] = 1
 ORDER BY
 [企業CD]
,[伝票番号]
,[納品日]
,[行番号]
SQL;
        //存在チェック処理
        $stmt = $this->prepare($sql);
        if ($stmt->selectExistData()) {
            return $sql;
        } else {
            throw new AspitNoRecordException();
        }
    }
    //endregion

    //region kickExePreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * プレビュー用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 削除行数
     */
    public function deletePreviewLogTables(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->deletePreviewLogAndCriteria($shoriId);
    }

    /**
     * [M_ユーザ別画面別帳票表示設定]のレコード取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array [出力形式(ページ番号), 出力形式(出力日付), 出力形式(出力時間)]
     * @throws AspitDatabaseException
     */
    public function selectConfigurePdfData(): array
    {
        $dao = new ConfigurePdfDao($this->info);
        $result = $dao->selectData($this->getAspitSession()->workComCode(), $this->getAspitSession()->logonUserId(), $this->programId);
        return [$result['formatPage'], $result['formatDate'], $result['formatTime']];
    }
    //endregion

    //region waitPreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewStatus(string $shoriId): string
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectPreviewStatus($shoriId);
    }

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * プレビュー用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 更新行数
     */
    public function updatePreviewLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region kickExeDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * ダウンロード用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteDownloadLogTables(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->deleteDownloadLogAndCriteria($shoriId);
    }
    //endregion

    //region waitDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus(string $shoriId): string
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadStatus($shoriId);
    }

    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * ダウンロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateDownloadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region uploadFileメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $targetFileName 処理対象ファイル名
     * @param string $targetFilePath 処理対象のファイルパス
     * @return string [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog(string $targetFileName, string $targetFilePath): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_アップロードログF]
([実行日時]
,[ProgramId]
,[実行ユーザID]
,[ログオン利用者区分]
,[作業ユーザ企業CD]
,[作業ユーザ店舗CD]
,[ファイル名]
,[処理対象ファイルパス]
)
VALUES
(replace(CONVERT(varchar, getdate(), 121), '-', '/')
,:programId
,:logonUserId
,:logonUserType
,:kigyoCode
,:tenpoCode
,CONVERT(varchar(200), :targetFileName)
,:targetFilePath
)
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('logonUserType', $aspitSession->logonUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('targetFileName', $targetFileName);
        $stmt->bindStrValue('targetFilePath', $targetFilePath);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            if (is_numeric($shoriId)) {
                return $shoriId;
            } else {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //UPDATE実行
        $stmt->executeSql();
    }
    //endregion

    //region waitUploadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_アップロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_アップロードログF] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * アップロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateUploadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_ダウンロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_ダウンロード検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_アップロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param int $limitCount 抽出件数
     * @return array [L_アップロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [処理ID]
,[実行日時]
,[実行ユーザID]
,[処理ｽﾃｰﾀｽ]
,[対象件数]
,[処理件数]
,[エラー件数]
,[ファイル名]
,[処理対象ファイルパス]
,[バックアップファイルパス]
,[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
 AND ログ.[ログオン利用者区分] = :logonUserType
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $sql = str_replace('TOP 100', "TOP $limitCount", $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ログオン利用者区分] = :logonUserType', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [L_プレビューログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_プレビューログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewLog(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_プレビュー検索条件F] の取得処理（プレビュー実行履歴の検索条件の取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_プレビュー検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode
     * @param string $programId プログラムID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadFilePaths($shoriId, $fcmode, $programId);
    }

    /**
     * [L_アップロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadFileInfo(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[バックアップファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ファイル名'];
        $filePath = $fileInfo['バックアップファイルパス'];
        return [$fileName, $filePath];
    }

    /**
     * [L_アップロードログF] の取得処理（エラーファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadErrorFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['ファイル名'];
        $filePath = $fileInfo['エラーファイルパス'];
        return [$fileName, $filePath];
    }
    //endregion
}
