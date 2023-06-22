<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Juchu\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LBatchProgressLogDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\Master\DenpyoMeisaiInputTargetKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxDeliveryRouteDao;
use App\Controller\Food\Api\Dao\SelectboxDeliveryRouteGroupDao;
use App\Controller\Food\Api\Dao\SelectboxEigyoshoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxLocationDao;
use App\Controller\Food\Api\Dao\SelectboxShiwakeGroupDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Juchu\Item\Tjf210Define;
use App\Controller\Food\Juchu\Tjf210Controller;


/**
 * 「食材別/店舗別出荷入力」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.4.12  No.18_044  食材別出荷入力の機能追加(s-858) 新規作成 by 吉村
 * @version  Rev 23.6.02  V2A9-488 トーホー様買掛システム（1次フェーズ）（s-1190） 店舗毎単価対応 by 廣瀬
 */
class Tjf210Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したメソッド群

    /**
     * [M_店舗仕入先選択]の存在チェック処理。
     *
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistTenpoShiiresakiList(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [店舗CD] > 0
 AND EXISTS 
 (SELECT * FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
  WHERE [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = [M_店舗仕入先選択].[企業CD]
    AND [M_発注ｺﾝﾄﾛｰﾙ].[ｿﾌﾒﾘ使用ﾌﾗｸﾞ] = 0
 )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        //SQL実行
        return $stmt->selectExistData();
    }

    /**
     * 企業リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoList(array $criteria)
    {
        $dao = new SelectboxKigyoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 店舗リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria)
    {
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 設定リストの取得処理。
     *
     * @param array $criteria 検索条件
     * @return array 設定リスト
     * @throws AspitException DBエラー発生時
     */
    public function selectSettingList(array $criteria): array
    {
        //各種の有無取得
        $settingList = [];

        if ($this->getAspitSession()->workBrcCode() > 0) {
            $settingList['営業所選択可否'] = false;

            //配送ルートグループ有無～ロケーション有無はデフォルトのログオン営業所指定で存在チェック
            $eigyoshoSpecificCriteria = $criteria + ['eigyoshoCode' => ''];
        } else {
            $eigyoshoCriteria = $criteria + ['kigyoTenpoMode' => 2];
            $dao = new SelectboxEigyoshoDao($this->info);
            $settingList['営業所選択可否'] = $dao->selectExistList($eigyoshoCriteria);

            //配送ルートグループ有無～ロケーション有無は「全ての営業所」で存在チェック
            $eigyoshoSpecificCriteria = $criteria + ['eigyoshoCode' => 99999];
        }

        $dao = new SelectboxDeliveryRouteGroupDao($this->info);
        $settingList['配送ルートグループ有無'] = $dao->selectExistList($eigyoshoSpecificCriteria);
        $dao = new SelectboxDeliveryRouteDao($this->info);
        $settingList['配送ルート有無'] = $dao->selectExistList($eigyoshoSpecificCriteria);
        $dao = new SelectboxShiwakeGroupDao($this->info);
        $settingList['仕分グループ有無'] = $dao->selectExistList($eigyoshoSpecificCriteria);
        $dao = new SelectboxLocationDao($this->info);
        $settingList['ロケーション有無'] = $dao->selectExistList($eigyoshoSpecificCriteria);

        return $settingList;
    }
    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitRecordLimitOverException 明細上限件数超過時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);
        if ($rowCount > 0) {
            if ($rowCount > Tjf210Controller::RECORD_LIMIT_COUNT) {
                throw new AspitRecordLimitOverException(Tjf210Controller::RECORD_LIMIT_COUNT);
            }
            //売価系項目・ロケーション系項目・仕分グループ系項目・配送ルート系項目…の登録
            $this->updateWorkForInsertWorkByCriteria($createDateTime, $criteria);
            //行番号の更新
            $this->updateWorkRowNumber($createDateTime, $criteria);
        }
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WJ_食材別店舗別出荷入力]
 WHERE [dbo].[WJ_食材別店舗別出荷入力].[作成日時] = :createDateTime
 AND [dbo].[WJ_食材別店舗別出荷入力].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブル[WJ_食材別店舗別出荷入力]登録処理。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        $maxCount = Tjf210Controller::RECORD_LIMIT_COUNT + 1;

        //SQL構築
        $sql = <<<SQL
INSERT INTO [WJ_食材別店舗別出荷入力] 
(
     [作成日時]
    ,[AspitID]
    ,[仕入先CD]
    ,[営業所CD]
    ,[企業CD]
    ,[企業名称]
    ,[伝票区分]
    ,[企業伝票番号]
    ,[行番号]
    ,[出荷確定区分]
    ,[店舗CD]
    ,[店舗名称]
    ,[部門CD]
    ,[部門名称]
    ,[発注日]
    ,[納品日]
    ,[売上日]
    ,[ピッキング日]
    ,[使用日]
    ,[企業食材CD]
    ,[業者食材CD]
    ,[業者食材名称]
    ,[規格]
    ,[発注数量]
    ,[出荷数量]
    ,[編集前出荷数量]
    ,[発注単位名称]
    ,[単価単位名称]
    ,[発注入数]
    ,[店舗仕入単価]
    ,[店舗仕入金額]
    ,[仕入単価]
    ,[仕入金額]
    ,[本部マスタ単価]
    ,[店舗マスタ単価]
    ,[店舗単価表示可否]
    ,[明細備考]
    ,[編集前明細備考]
    ,[摘要CD]
    ,[摘要名称]
    ,[摘要文言]
    ,[元店舗仕入単価]
    ,[元仕入単価]
    ,[消費税率]
    ,[消費税率区分]
    ,[消費税区分]
    ,[相場品区分]
    ,[伝票明細入力対象区分]
    ,[科目CD]
    ,[配送パターンCD]
    ,[大分類CD]
    ,[大分類名称]
    ,[使用日利用区分]
    ,[使用日初期値]
    ,[検品フラグ]
    ,[明細出荷確定ﾌﾗｸﾞ]
    ,[伝票制御区分]
    ,[最終買掛締日]
) 
SELECT TOP {$maxCount}
     :createDateTime AS [作成日時]
    ,:aspitId AS [AspitID]
    ,TMP.[仕入先CD]
    ,TMP.[営業所CD]
    ,TMP.[企業CD]
    ,[M_企業].[企業略称] AS 企業名称
    ,TMP.[伝票区分]
    ,TMP.[企業伝票番号]
    ,TMP.[行番号]
    ,CASE
     WHEN [M_企業仕入先].[企業CD] IS NULL
     THEN 7
     WHEN [M_業者企業食材].[企業CD] IS NULL
     THEN 8
     WHEN EXISTS (SELECT * FROM [S_買掛仮締F] WITH(NOLOCK) WHERE [S_買掛仮締F].[企業CD] = TMP.[企業CD] AND [S_買掛仮締F].[仕入先CD] = TMP.[仕入先CD] AND [S_買掛仮締F].[買掛締年月日] >= TMP.[売上日])
       OR EXISTS (SELECT * FROM [S_買掛締F] WITH(NOLOCK) WHERE [S_買掛締F].[企業CD] = TMP.[企業CD] AND [S_買掛締F].[仕入先CD] = TMP.[仕入先CD] AND [S_買掛締F].[買掛締年月日] >= TMP.[売上日])
     THEN 9
     ELSE TMP.[出荷確定区分]
     END AS 出荷確定区分
    ,TMP.[店舗CD]
    ,[M_店舗].[店舗名称]
    ,TMP.[部門CD]
    ,ISNULL([M_部門].[部門名称], '') AS 部門名称
    ,TMP.[発注日]
    ,TMP.[納品日]
    ,TMP.[売上日]
    ,TMP.[ピッキング日]
    ,TMP.[使用日]
    ,TMP.[企業食材CD]
    ,TMP.[業者食材CD]
    ,ISNULL([M_業者企業食材].[業者食材名称], '（食材マスタ情報が存在しません）') AS 業者食材名称
    ,ISNULL([M_業者企業食材].[規格], '') AS 規格
    ,TMP.[発注数量]
    ,TMP.[出荷数量]
    ,TMP.[出荷数量] AS 編集前出荷数量
    ,ISNULL((SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = [M_業者企業食材].[発注単位]), '') AS 発注単位名称
    ,ISNULL((SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = [M_業者企業食材].[単価単位]), '') AS 単価単位名称
    ,ISNULL([M_業者企業食材].[発注入数], 1) AS 発注入数
    ,TMP.[店舗仕入単価]
    ,TMP.[店舗仕入金額]
    ,TMP.[仕入単価]
    ,TMP.[仕入金額]
    ,0 AS 本部マスタ単価
    ,0 AS 店舗マスタ単価
    ,CASE WHEN [M_企業仕入先].[店舗仕入単価設定区分] = 1
     THEN 0
     ELSE (CASE WHEN [M_店舗].[FC区分] = 1 THEN 1 ELSE 0 END)
     END AS 店舗単価表示可否
    ,TMP.[明細備考]
    ,TMP.[明細備考] AS 編集前明細備考
    ,TMP.[摘要CD]
    ,ISNULL([M_摘要名称].[摘要名称], '') AS 摘要名称
    ,TMP.[摘要文言]
    ,TMP.[店舗仕入単価] AS [元店舗仕入単価]
    ,TMP.[仕入単価] AS [元仕入単価]
    ,CASE WHEN ISNULL([M_業者企業食材].[消費税率区分], 0) = 0 AND TMP.[売上日] >= [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
     THEN (CASE WHEN TMP.[売上日] >= [M_ｺﾝﾄﾛｰﾙ].[新消費税開始日] THEN [M_ｺﾝﾄﾛｰﾙ].[新軽減税率] ELSE [M_ｺﾝﾄﾛｰﾙ].[旧軽減税率] END)
     ELSE (CASE WHEN TMP.[売上日] >= [M_ｺﾝﾄﾛｰﾙ].[新消費税開始日] THEN [M_ｺﾝﾄﾛｰﾙ].[新消費税率] ELSE [M_ｺﾝﾄﾛｰﾙ].[旧消費税率] END)
     END AS 消費税率
    ,ISNULL([M_業者企業食材].[消費税率区分], 0) AS 消費税率区分
    ,ISNULL(CASE WHEN TMP.[売上日] >= (CASE WHEN [M_業者企業食材].[新消費税区分開始日] > '' THEN [M_業者企業食材].[新消費税区分開始日] ELSE '9999/99/99' END) THEN [M_業者企業食材].[新消費税区分] ELSE [M_業者企業食材].[消費税区分] END, 0) AS 消費税区分
    ,ISNULL([M_業者企業食材].[相場品区分], 0) AS 相場品区分
    ,ISNULL([M_業者企業食材].[伝票明細入力対象区分], 0) AS 伝票明細入力対象区分
    ,TMP.[科目CD]
    ,TMP.[配送ﾊﾟﾀｰﾝCD] AS 配送パターンCD
    ,[M_企業食材].[大分類CD]
    ,ISNULL([M_大分類].[大分類名称], '') AS 大分類名称
    ,[M_発注ｺﾝﾄﾛｰﾙ].[使用日利用区分]
    ,[M_発注ｺﾝﾄﾛｰﾙ].[使用日初期値]
    ,TMP.[検品フラグ]
    ,TMP.[明細出荷確定ﾌﾗｸﾞ]
    ,ISNULL([M_企業仕入先].[伝票制御区分], 0) AS 伝票制御区分
    ,ISNULL(買掛締MAX.買掛締年月日, '') AS 最終買掛締日
 FROM (
SELECT
     ＨＦ.[仕入先CD]
    ,ＨＦ.[仕入先営業所CD] AS 営業所CD
    ,ＨＦ.[企業CD]
    ,ＨＦ.[伝票区分]
    ,ＨＦ.[企業伝票番号]
    ,ＨＦ.[仕入先企業伝票番号] AS 仕入先伝票番号
    ,ＭＦ.[行番号]
    ,2 AS [出荷確定区分]
    ,ＨＦ.[店舗CD]
    ,ＨＦ.[部門CD]
    ,ＨＦ.[科目CD]
    ,ＨＦ.[発注日]
    ,ＨＦ.[出荷日] AS 納品日
    ,ＨＦ.[売上日]
    ,ISNULL(サブＨＦ.[ﾋﾟｯｷﾝｸﾞ日], '9999/99/99') AS ピッキング日
    ,ISNULL(サブＭＦ.[実施日], '9999/99/99') AS 使用日
    ,サブＨＦ.[配送ﾊﾟﾀｰﾝCD]
    ,ＭＦ.[企業食材CD]
    ,ＭＦ.[業者食材CD]
    ,ＭＦ.[発注数量]
    ,ＭＦ.[出荷数量]
    ,ＭＦ.[店舗売上単価] AS 店舗仕入単価
    ,ＭＦ.[店舗売上金額] AS 店舗仕入金額
    ,ＭＦ.[売上単価] AS 仕入単価
    ,ＭＦ.[売上金額] AS 仕入金額
    ,ISNULL(伝票明細備考.[明細備考], '') AS 明細備考
    ,ＭＦ.[摘要CD]
    ,ＭＦ.[摘要文言]
    ,ISNULL(入出荷予定ＨＦ.[検品ﾌﾗｸﾞ], 1) AS 検品フラグ
    ,1 AS 明細出荷確定ﾌﾗｸﾞ
 FROM [S_売上伝票HF] AS ＨＦ WITH(NOLOCK)
 LEFT JOIN [S_売上伝票ｻﾌﾞHF]
   AS サブＨＦ WITH(NOLOCK)
   ON サブＨＦ.[企業CD] = ＨＦ.[企業CD]
  AND サブＨＦ.[企業伝票番号] = ＨＦ.[企業伝票番号]
 LEFT JOIN [S_売上伝票MF]
   AS ＭＦ WITH(NOLOCK)
   ON ＭＦ.[企業CD] = ＨＦ.[企業CD]
  AND ＭＦ.[企業伝票番号] = ＨＦ.[企業伝票番号]
 LEFT JOIN [S_売上伝票ｻﾌﾞMF]
   AS サブＭＦ WITH(NOLOCK)
   ON サブＭＦ.[企業CD] = ＭＦ.[企業CD]
  AND サブＭＦ.[企業伝票番号] = ＭＦ.[企業伝票番号]
  AND サブＭＦ.[行番号] = ＭＦ.[行番号]
 LEFT JOIN [S_伝票明細備考]
   AS 伝票明細備考 WITH(NOLOCK)
   ON 伝票明細備考.[企業CD] = ＭＦ.[企業CD]
  AND 伝票明細備考.[企業伝票番号] = ＭＦ.[企業伝票番号]
  AND 伝票明細備考.[行番号] = ＭＦ.[行番号]
 LEFT JOIN [S_入出荷予定伝票HF]
   AS 入出荷予定ＨＦ WITH(NOLOCK)
   ON 入出荷予定ＨＦ.[企業CD] = ＨＦ.[企業CD]
  AND 入出荷予定ＨＦ.[企業伝票番号] = ＨＦ.[企業伝票番号]
 LEFT JOIN [S_入出荷予定伝票MF]
   AS 入出荷予定ＭＦ WITH(NOLOCK)
   ON 入出荷予定ＭＦ.[企業CD] = ＭＦ.[企業CD]
  AND 入出荷予定ＭＦ.[企業伝票番号] = ＭＦ.[企業伝票番号]
  AND 入出荷予定ＭＦ.[行番号] = ＭＦ.[行番号]
 WHERE ＨＦ.[伝票区分] = 0
 
UNION ALL
 
SELECT
     ＨＦ.[仕入先CD]
    ,ＨＦ.[仕入先営業所CD] AS 営業所CD
    ,ＨＦ.[企業CD]
    ,ＨＦ.[伝票区分]
    ,ＨＦ.[企業伝票番号]
    ,ＨＦ.[仕入先伝票番号]
    ,ＭＦ.[行番号]
    ,CASE WHEN ＭＦ.[明細出荷確定ﾌﾗｸﾞ] = 1 THEN 2 ELSE 0 END AS 出荷確定区分
    ,ＨＦ.[店舗CD]
    ,ＨＦ.[部門CD]
    ,ＨＦ.[科目CD]
    ,ＨＦ.[発注日]
    ,ＨＦ.[仕入日] AS 納品日
    ,ＨＦ.[精算仕入日] AS 売上日
    ,ISNULL(サブＨＦ.[ﾋﾟｯｷﾝｸﾞ日], '9999/99/99') AS ピッキング日
    ,ISNULL(サブＭＦ.[実施日], '9999/99/99') AS 使用日
    ,サブＨＦ.[配送ﾊﾟﾀｰﾝCD]
    ,ＭＦ.[企業食材CD]
    ,ＭＦ.[業者食材CD]
    ,ＭＦ.[発注数量]
    ,ＭＦ.[出荷数量]
    ,ＭＦ.[店舗仕入単価]
    ,ＭＦ.[店舗仕入金額]
    ,ＭＦ.[仕入単価]
    ,ＭＦ.[仕入金額]
    ,ISNULL(伝票明細備考.[明細備考], '') AS 明細備考
    ,ＭＦ.[摘要CD]
    ,ＭＦ.[摘要文言]
    ,ＨＦ.[検品ﾌﾗｸﾞ] AS 検品フラグ
    ,ＭＦ.[明細出荷確定ﾌﾗｸﾞ]
 FROM [S_入出荷予定伝票HF] AS ＨＦ WITH(NOLOCK)
 LEFT JOIN [S_入出荷予定伝票ｻﾌﾞHF]
   AS サブＨＦ WITH(NOLOCK)
   ON サブＨＦ.[企業CD] = ＨＦ.[企業CD]
  AND サブＨＦ.[企業伝票番号] = ＨＦ.[企業伝票番号]
 LEFT JOIN [S_入出荷予定伝票MF]
   AS ＭＦ WITH(NOLOCK)
   ON ＭＦ.[企業CD] = ＨＦ.[企業CD]
  AND ＭＦ.[企業伝票番号] = ＨＦ.[企業伝票番号]
 LEFT JOIN [S_入出荷予定伝票ｻﾌﾞMF]
   AS サブＭＦ WITH(NOLOCK)
   ON サブＭＦ.[企業CD] = ＭＦ.[企業CD]
  AND サブＭＦ.[企業伝票番号] = ＭＦ.[企業伝票番号]
  AND サブＭＦ.[行番号] = ＭＦ.[行番号]
 LEFT JOIN [S_伝票明細備考]
   AS 伝票明細備考 WITH(NOLOCK)
   ON 伝票明細備考.[企業CD] = ＭＦ.[企業CD]
  AND 伝票明細備考.[企業伝票番号] = ＭＦ.[企業伝票番号]
  AND 伝票明細備考.[行番号] = ＭＦ.[行番号]
 WHERE ＨＦ.[伝票区分] = 0
   AND ＨＦ.[出荷確定ﾌﾗｸﾞ] = 0
) AS TMP
 LEFT JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
   ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 LEFT JOIN [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
   ON [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = TMP.[企業CD]
 LEFT JOIN [M_企業] WITH(NOLOCK)
   ON [M_企業].[企業CD] = TMP.[企業CD]
 LEFT JOIN [M_店舗] WITH(NOLOCK)
   ON [M_店舗].[企業CD] = TMP.[企業CD]
  AND [M_店舗].[店舗CD] = TMP.[店舗CD]
 LEFT JOIN [M_部門] WITH(NOLOCK)
   ON [M_部門].[企業CD] = TMP.[企業CD]
  AND [M_部門].[店舗CD] = TMP.[店舗CD]
  AND [M_部門].[部門CD] = TMP.[部門CD]
 LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
   ON [M_企業仕入先].[企業CD] = TMP.[企業CD]
  AND [M_企業仕入先].[仕入先CD] = TMP.[仕入先CD]
 LEFT JOIN [M_摘要名称] WITH(NOLOCK)
   ON [M_摘要名称].[企業CD] = TMP.[企業CD]
  AND [M_摘要名称].[仕入先CD] = TMP.[仕入先CD]
  AND [M_摘要名称].[摘要CD] = TMP.[摘要CD]
 LEFT JOIN (
    SELECT
         [企業CD]
        ,[仕入先CD]
        ,MAX([買掛締年月日]) AS 買掛締年月日
      FROM (
        SELECT [企業CD],[仕入先CD],[買掛締年月日] FROM [S_買掛仮締F] WITH(NOLOCK)
        UNION ALL
        SELECT [企業CD],[仕入先CD],[買掛締年月日] FROM [S_買掛締F] WITH(NOLOCK)
      ) AS 買掛締
     GROUP BY
         [企業CD]
        ,[仕入先CD]
 ) AS 買掛締MAX
   ON 買掛締MAX.[企業CD] = TMP.[企業CD]
  AND 買掛締MAX.[仕入先CD] = TMP.[仕入先CD]
 LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
   ON [M_業者企業食材].[企業CD] = TMP.[企業CD]
  AND [M_業者企業食材].[業者CD] = TMP.[仕入先CD]
  AND [M_業者企業食材].[業者食材CD] = TMP.[業者食材CD]
 LEFT JOIN [M_企業食材] WITH(NOLOCK)
   ON [M_企業食材].[企業CD] = TMP.[企業CD]
  AND [M_企業食材].[企業食材CD] = TMP.[企業食材CD]
 LEFT JOIN [M_大分類] WITH(NOLOCK)
   ON [M_大分類].[企業CD] = [M_企業食材].[企業CD]
  AND [M_大分類].[大分類CD] = [M_企業食材].[大分類CD]
 WHERE TMP.[企業CD] = :kigyoCode
   AND TMP.[仕入先CD] = :shiiresakiCode
SQL;
        //固定条件は企業・仕入先
        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $aspitSession->aspitId());
        $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        $parameterInfoList->addIntValue('shiiresakiCode', $aspitSession->workComCode());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 日付指定
        //--------------------
        switch ($criteria['dateKubun']) {
            case Tjf210Define::DATE_KUBUN_JUCHU:
                $targetDateColumn = '発注日';
                break;
            case Tjf210Define::DATE_KUBUN_NOUHIN:
                $targetDateColumn = '納品日';
                break;
            case Tjf210Define::DATE_KUBUN_PICKING:
                $targetDateColumn = 'ピッキング日';
                break;
            default:
                throw new AspitDatabaseArgumentException($criteria['dateKubun']);
        }
        switch ($criteria['dateMethod']) {
            case CodeMethod::VALUE:
                $sql .= " AND TMP.[{$targetDateColumn}] = :targetDateFrom";
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                break;
            case CodeMethod::RANGE:
                $sql .= " AND TMP.[{$targetDateColumn}] BETWEEN :targetDateFrom AND :targetDateTo";
                $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
                $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);
                break;
            default:
                throw new AspitDatabaseArgumentException($criteria['dateMethod']);
        }

        //--------------------
        // 営業所
        // （※：$criteria['eigyosho']＝0は「0:営業所未設定」）
        //--------------------
        if ($criteria['eigyosho'] > '') {
            $sql .= ' AND TMP.[営業所CD] = :eigyoshoCode';
            $parameterInfoList->addIntValue('eigyoshoCode', $criteria['eigyosho']);
        }

        //--------------------
        // 配送ルートグループ・配送ルート
        //--------------------
        if ($criteria['deliveryRouteGroup'] > 0) {
            if ($criteria['deliveryRoute'] < 99999) {
                //配送ルート指定アリ
                $sql .= <<<SQL_PARTS
 AND EXISTS 
(SELECT * FROM [M_配送ﾙｰﾄﾊﾟﾀｰﾝ] WITH(NOLOCK)
  WHERE [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[仕入先CD] = TMP.[仕入先CD]
    AND [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[営業所CD] = TMP.[営業所CD]
    AND [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[企業CD] = TMP.[企業CD]
    AND [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[店舗CD] = TMP.[店舗CD]
    AND [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[配送ﾙｰﾄCD] = :deliveryRouteCode
)
SQL_PARTS;
                $parameterInfoList->addIntValue('deliveryRouteCode', $criteria['deliveryRoute']);
            } else {
                //配送ルート未設定店舗
                $sql .= <<<SQL_PARTS
 AND NOT EXISTS 
(SELECT * FROM [M_配送ﾙｰﾄﾊﾟﾀｰﾝ] WITH(NOLOCK)
  WHERE [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[仕入先CD] = TMP.[仕入先CD]
    AND [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[営業所CD] = TMP.[営業所CD]
    AND [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[企業CD] = TMP.[企業CD]
    AND [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[店舗CD] = TMP.[店舗CD]
    AND EXISTS
    (SELECT * FROM [M_配送ﾙｰﾄ設定] WITH(NOLOCK)
      WHERE [M_配送ﾙｰﾄ設定].[仕入先CD] = [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[仕入先CD]
        AND [M_配送ﾙｰﾄ設定].[営業所CD] = [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[営業所CD]
        AND [M_配送ﾙｰﾄ設定].[配送ﾙｰﾄｸﾞﾙｰﾌﾟCD] = :deliveryRouteGroupCode
        AND [M_配送ﾙｰﾄ設定].[配送ﾙｰﾄCD] = [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[配送ﾙｰﾄCD]
    )
)
SQL_PARTS;
                if ($criteria['deliveryRouteGroup'] < 99999) {
                    //配送ルートグループの指定アリ
                    $parameterInfoList->addIntValue('deliveryRouteGroupCode', $criteria['deliveryRouteGroup']);
                } else {
                    //配送ルートグループ・未設定
                    $parameterInfoList->addIntValue('deliveryRouteGroupCode', 0);
                }
            }
        }

        //--------------------
        // 仕分グループ
        //   （※[M_仕分ｸﾞﾙｰﾌﾟ設定].[営業所CD]＝9999は全営業所）
        //--------------------
        if ($criteria['shiwakeGroup'] > 0) {
            $sql .= <<<SQL_PARTS
 AND EXISTS 
(SELECT * FROM [M_仕分ｸﾞﾙｰﾌﾟ設定] WITH(NOLOCK)
  WHERE [M_仕分ｸﾞﾙｰﾌﾟ設定].[仕入先CD] = :shiwakeGroupShiiresakiCode
    AND [M_仕分ｸﾞﾙｰﾌﾟ設定].[営業所CD] = :shiwakeGroupEigyoshoCode
    AND [M_仕分ｸﾞﾙｰﾌﾟ設定].[仕分ｸﾞﾙｰﾌﾟCD] = :shiwakeGroupCode
    AND [M_仕分ｸﾞﾙｰﾌﾟ設定].[食材CD] = TMP.[業者食材CD]
)
SQL_PARTS;
            $parameterInfoList->addIntValue('shiwakeGroupShiiresakiCode', intval(substr($criteria['shiwakeGroup'], 0, 8)));
            $parameterInfoList->addIntValue('shiwakeGroupEigyoshoCode', intval(substr($criteria['shiwakeGroup'], 8, 4)));
            $parameterInfoList->addIntValue('shiwakeGroupCode', intval(substr($criteria['shiwakeGroup'], -4)));
        }

        //--------------------
        // ロケーション
        //--------------------
        if ($criteria['location'] > 0) {
            $sql .= <<<SQL_PARTS
 AND EXISTS 
(SELECT * FROM [M_ﾛｹｰｼｮﾝ設定] WITH(NOLOCK)
  WHERE [M_ﾛｹｰｼｮﾝ設定].[仕入先CD] = TMP.[仕入先CD]
    AND [M_ﾛｹｰｼｮﾝ設定].[営業所CD] = TMP.[営業所CD]
    AND [M_ﾛｹｰｼｮﾝ設定].[棚番] = :tanaban
    AND [M_ﾛｹｰｼｮﾝ設定].[業者食材CD] = TMP.[業者食材CD]
)
SQL_PARTS;
            $parameterInfoList->addIntValue('tanaban', $criteria['location']);
        }

        if ($criteria['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI) {
            //--------------------
            // 食材指定
            //--------------------
            if ($this->notEmpty($criteria['shiiresakiShokuzai'])) {
                $sql .= ' AND TMP.[業者食材CD] = :shokuzaiCode';
                $parameterInfoList->addStrValue('shokuzaiCode', $criteria['shiiresakiShokuzai']);
            }
        }

        if ($criteria['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI ||
            $criteria['criteriaKubun'] === Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO) {
            //--------------------
            // 食材大分類
            //--------------------
            if ($criteria['daibunrui'] > 0) {
                $sql .= ' AND [M_企業食材].[大分類CD] = :daibunruiCode';
                $parameterInfoList->addIntValue('daibunruiCode', $criteria['daibunrui']);
            }

            //--------------------
            // 食材中分類
            //--------------------
            if ($criteria['chubunrui'] > 0) {
                $sql .= ' AND [M_企業食材].[中分類CD] = :chubunruiCode';
                $parameterInfoList->addIntValue('chubunruiCode', $criteria['chubunrui']);
            }

            //--------------------
            // 食材コード
            //--------------------
            if ($this->notEmpty($criteria['shokuzaiCodeMethod'])) {
                switch ($criteria['shokuzaiCodeMethod']) {
                    case CodeMethod::VALUE:
                        if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                            $sql .= ' AND (TMP.[企業食材CD] = :kigyoShokuzaiCode OR TMP.[業者食材CD] = :gyoshaShokuzaiCode)';
                            $parameterInfoList->addStrValue('kigyoShokuzaiCode', $criteria['shokuzaiCodeFrom']);
                            $parameterInfoList->addStrValue('gyoshaShokuzaiCode', $criteria['shokuzaiCodeFrom']);
                        }
                        break;
                    case CodeMethod::MULTIPLE:
                        $shokuzaiCodeList = [];
                        if ($this->notEmpty($criteria['shokuzaiCodeList'])) {
                            $shokuzaiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shokuzaiCodeList']));
                        }
                        if ($shokuzaiCodeList) {
                            $parameterListKigyo = [];
                            $parameterListGyosha = [];
                            $shokuzaiCodeCount = count($shokuzaiCodeList);
                            for ($idx = 0; $idx < $shokuzaiCodeCount; $idx++) {
                                $parameterKigyo = 'kigyoShokuzaiCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                                $parameterGyosha = 'gyoshaShokuzaiCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                                $parameterListKigyo[] = ':' . $parameterKigyo;
                                $parameterListGyosha[] = ':' . $parameterGyosha;
                                $parameterInfoList->addStrValue($parameterKigyo, $shokuzaiCodeList[$idx]);
                                $parameterInfoList->addStrValue($parameterGyosha, $shokuzaiCodeList[$idx]);
                            }
                            $sql .= ' AND (TMP.[企業食材CD] IN (' . implode(',', $parameterListKigyo) . ') OR TMP.[業者食材CD] IN (' . implode(',', $parameterListGyosha) . '))';
                        }
                        break;
                    case CodeMethod::FORWARD_MATCH:
                        if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                            $sql .= ' AND (TMP.[企業食材CD] LIKE :kigyoShokuzaiCodeLike OR TMP.[業者食材CD] LIKE :gyoshaShokuzaiCodeLike)';
                            $shokuzaiCodeLike = $this->formatToForwardMatch($criteria['shokuzaiCodeFrom']);
                            $parameterInfoList->addStrValue('kigyoShokuzaiCodeLike', $shokuzaiCodeLike);
                            $parameterInfoList->addStrValue('gyoshaShokuzaiCodeLike', $shokuzaiCodeLike);
                        }
                        break;
                    case CodeMethod::RANGE:
                        if ($this->notEmpty($criteria['shokuzaiCodeFrom'])) {
                            if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                                $sql .= ' AND (TMP.[企業食材CD] BETWEEN :kigyoShokuzaiCodeFrom AND :kigyoShokuzaiCodeTo
                                            OR TMP.[業者食材CD] BETWEEN :gyoshaShokuzaiCodeFrom AND :gyoshaShokuzaiCodeTo)';
                                $parameterInfoList->addStrValue('kigyoShokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                                $parameterInfoList->addStrValue('kigyoShokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                                $parameterInfoList->addStrValue('gyoshaShokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                                $parameterInfoList->addStrValue('gyoshaShokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                            } else {
                                $sql .= ' AND (TMP.[企業食材CD] >= :kigyoShokuzaiCodeFrom OR TMP.[業者食材CD] >= :gyoshaShokuzaiCodeFrom)';
                                $parameterInfoList->addStrValue('kigyoShokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                                $parameterInfoList->addStrValue('gyoshaShokuzaiCodeFrom', $criteria['shokuzaiCodeFrom']);
                            }
                        } else {
                            if ($this->notEmpty($criteria['shokuzaiCodeTo'])) {
                                $sql .= ' AND (TMP.[企業食材CD] <= :kigyoShokuzaiCodeTo OR TMP.[業者食材CD] <= :gyoshaShokuzaiCodeTo)';
                                $parameterInfoList->addStrValue('kigyoShokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                                $parameterInfoList->addStrValue('gyoshaShokuzaiCodeTo', $criteria['shokuzaiCodeTo']);
                            }
                        }
                        break;
                }
            }

            //--------------------
            // 食材名称
            //--------------------
            if ($this->notEmpty($criteria['shokuzaiName'])) {
                //改行・全角空白を半角空白に変換後、半角空白で分割
                $shokuzaiNameList = explode(" ", str_replace("　", " ", str_replace("\n", " ", str_replace("\r\n", "\n", $criteria['shokuzaiName']))));
                if ($shokuzaiNameList) {
                    $parameterList = [];
                    $shokuzaiNameCount = count($shokuzaiNameList);
                    for ($idx = 0; $idx < $shokuzaiNameCount; $idx++) {
                        $parameter = 'gyoshaShokuzaiName_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = '[M_業者企業食材].[業者食材名称] like :' . $parameter;
                        $shokuzaiNameLike = $this->formatToFuzzySearch($shokuzaiNameList[$idx]);
                        $parameterInfoList->addStrValue($parameter, $shokuzaiNameLike);
                    }
                    $sql .= ' AND (' . implode(' OR ', $parameterList) . ')';
                }
            }

            //--------------------
            // 規格
            //--------------------
            if ($this->notEmpty($criteria['kikaku'])) {
                $sql .= ' AND [M_業者企業食材].[規格] like :kikaku';
                $kikakuLike = $this->formatToFuzzySearch($criteria['kikaku']);
                $parameterInfoList->addStrValue('kikaku', $kikakuLike);
            }

            //--------------------
            // 食材の絞込・（不定貫・伝票明細入力対象（必須・任意））
            //--------------------
            $sql_partsList = [];
            if ($criteria['futeikan']) {
                $sql_partsList[] = '[M_業者企業食材].[不定貫対象区分] = 1';
            }
            if ($criteria['denpyoMeisaiInputTargetRequired']) {
                $sql_partsList[] = '[M_業者企業食材].[伝票明細入力対象区分] = ' . DenpyoMeisaiInputTargetKubun::REQUIRED;
            }
            if ($criteria['denpyoMeisaiInputTargetOptional']) {
                $sql_partsList[] = '[M_業者企業食材].[伝票明細入力対象区分] = ' . DenpyoMeisaiInputTargetKubun::OPTIONAL;
            }
            if ($sql_partsList) {
                $sql .= ' AND (' . implode(' OR ', $sql_partsList) . ')';
            }
        }

        //--------------------
        // 店舗
        //--------------------
        if ($criteria['tenpo'] > 0) {
            $sql .= ' AND TMP.[店舗CD] = :tenpoCode';
            $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpo']);
        }

        //--------------------
        // 部門
        //--------------------
        if ($criteria['bumon'] > 0) {
            $sql .= ' AND TMP.[部門CD] = :bumonCode';
            $parameterInfoList->addIntValue('bumonCode', $criteria['bumon']);
        }

        //--------------------
        // 科目
        //--------------------
        if ($criteria['kamoku'] > 0) {
            $sql .= ' AND TMP.[科目CD] = :kamokuCode';
            $parameterInfoList->addIntValue('kamokuCode', $criteria['kamoku']);
        }

        //--------------------
        // 配送パターン
        //--------------------
        if ($this->notEmpty($criteria['shiiresakiDeliveryPattern'])) {
            $sql .= ' AND TMP.[配送ﾊﾟﾀｰﾝCD] = :shiiresakiDeliveryPatternCode';
            $parameterInfoList->addIntValue('shiiresakiDeliveryPatternCode', $criteria['shiiresakiDeliveryPattern']);
        }

        //--------------------
        // 伝票番号
        //--------------------
        if ($this->notEmpty($criteria['denpyoNoKubun']) && $this->notEmpty($criteria['denpyoNoMethod'])) {
            switch ($criteria['denpyoNoKubun']) {
                case UserType::HONBU:
                    $denpyoNoColumn = '企業伝票番号';
                    break;
                case UserType::SHIIRE:
                    $denpyoNoColumn = '仕入先伝票番号';
                    break;
                default:
                    throw new AspitDatabaseArgumentException($criteria['denpyoNoKubun']);
            }
            switch ($criteria['denpyoNoMethod']) {
                case CodeMethod::VALUE:
                    if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                        $sql .= " AND TMP.[{$denpyoNoColumn}] = :denpyoNoFrom";
                        $parameterInfoList->addIntValue('denpyoNoFrom', $criteria['denpyoNoFrom']);
                    }
                    break;
                case CodeMethod::MULTIPLE:
                    $denpyoNoList = [];
                    if ($this->notEmpty($criteria['denpyoNoList'])) {
                        $denpyoNoList = explode("\n", str_replace("\r\n", "\n", $criteria['denpyoNoList']));
                    }
                    if ($denpyoNoList) {
                        $parameterList = [];
                        for ($idx = 0; $idx < count($denpyoNoList); $idx++) {
                            $parameter = 'denpyoNo_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $parameterList[] = ':' . $parameter;
                            $parameterInfoList->addIntValue($parameter, $denpyoNoList[$idx]);
                        }
                        $sql .= " AND TMP.[{$denpyoNoColumn}] IN (" . implode(',', $parameterList) . ')';
                    }
                    break;
                case CodeMethod::RANGE:
                    if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                        $sql .= " AND TMP.[{$denpyoNoColumn}] >= :denpyoNoFrom";
                        $parameterInfoList->addIntValue('denpyoNoFrom', $criteria['denpyoNoFrom']);
                    }
                    if ($this->notEmpty($criteria['denpyoNoTo'])) {
                        $sql .= " AND TMP.[{$denpyoNoColumn}] <= :denpyoNoTo";
                        $parameterInfoList->addIntValue('denpyoNoTo', $criteria['denpyoNoTo']);
                    }
                    break;
            }
        }

        //--------------------
        // 明細出荷確定区分
        //--------------------
        if ($this->notEmpty($criteria['shukkaFixedFilter'])) {
            switch ($criteria['shukkaFixedFilter']) {
                case Tjf210Define::SHUKKA_FIXED_FILTER_YET:
                    //未出荷分のみ
                    $sql .= ' AND TMP.[明細出荷確定ﾌﾗｸﾞ] = 0';
                    break;
                case Tjf210Define::SHUKKA_FIXED_FILTER_DONE:
                    //出荷確定分のみ
                    $sql .= ' AND TMP.[明細出荷確定ﾌﾗｸﾞ] = 1';
                    break;
            }
        }

        //--------------------
        // 明細備考
        //--------------------
        if ($this->notEmpty($criteria['remarks'])) {
            $sql .= ' AND TMP.[明細備考] like :remarks';
            $remarksLike = $this->formatToFuzzySearch($criteria['remarks']);
            $parameterInfoList->addStrValue('remarks', $remarksLike);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql, 120);
        $stmt->bindParameterInfoList($parameterInfoList);

        return $stmt->executeSql();
    }

    /**
     * insertWorkByCriteria()の補助としてのワークテーブル[WJ_食材別店舗別出荷入力]更新処理。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkForInsertWorkByCriteria(string $createDateTime, array $criteria)
    {
        $aspitSession = $this->getAspitSession();
        //--------------------
        // 売価系項目の登録
        // （使用不可食材の場合は、出荷確定区分を８にする・既に７or８の場合はそのまま）
        //--------------------
        $sql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [出荷確定区分] = CASE WHEN TMP.食材使用可否 = 1 OR TMP.[出荷確定区分] IN (7, 8) THEN TMP.[出荷確定区分] ELSE 8 END
,[業者食材名称] = CASE WHEN TMP.食材使用可否 = 1 OR TMP.[出荷確定区分] IN (7, 8) THEN TMP.[業者食材名称] ELSE '（食材マスタ情報が存在しません）' END
,[本部マスタ単価] = TMP.本部マスタ単価
,[店舗マスタ単価] = TMP.店舗マスタ単価
,[企業本部旧売価] = TMP.企業本部旧売価
,[企業本部新売価] = TMP.企業本部新売価
,[業者本部旧売価] = TMP.業者本部旧売価
,[業者本部新売価] = TMP.業者本部新売価
,[企業前回本部旧売価] = TMP.企業前回本部旧売価
,[企業前回本部新売価] = TMP.企業前回本部新売価
,[業者前回本部旧売価] = TMP.業者前回本部旧売価
,[業者前回本部新売価] = TMP.業者前回本部新売価
,[企業店舗旧単価適用区分] = TMP.企業店舗旧単価適用区分
,[企業店舗新単価適用区分] = TMP.企業店舗新単価適用区分
,[業者店舗旧単価適用区分] = TMP.業者店舗旧単価適用区分
,[業者店舗新単価適用区分] = TMP.業者店舗新単価適用区分
,[企業店舗旧売価] = TMP.企業店舗旧売価
,[企業店舗新売価] = TMP.企業店舗新売価
,[業者店舗旧売価] = TMP.業者店舗旧売価
,[業者店舗新売価] = TMP.業者店舗新売価
,[企業前回店舗旧売価] = TMP.企業前回店舗旧売価
,[企業前回店舗新売価] = TMP.企業前回店舗新売価
,[業者前回店舗旧売価] = TMP.業者前回店舗旧売価
,[業者前回店舗新売価] = TMP.業者前回店舗新売価
,[VM単価の使用判断] = TMP.VM単価の使用判断
,[UP率] = TMP.UP率
,[UP額] = TMP.UP額
,[端数処理方法] = TMP.端数処理方法
,[端数桁数] = TMP.端数桁数
,[店舗売価_本部単価連動用] = TMP.店舗売価_本部単価連動用
,[店舗単価適用区分_本部単価連動用] = TMP.店舗単価適用区分_本部単価連動用
 FROM 
(SELECT
 [WJ_食材別店舗別出荷入力].[作成日時]
,[WJ_食材別店舗別出荷入力].[AspitID]
,[WJ_食材別店舗別出荷入力].[企業CD]
,[WJ_食材別店舗別出荷入力].[新規区分]
,[WJ_食材別店舗別出荷入力].[伝票区分]
,[WJ_食材別店舗別出荷入力].[企業伝票番号]
,[WJ_食材別店舗別出荷入力].[行番号]
,[WJ_食材別店舗別出荷入力].[出荷確定区分]
,[WJ_食材別店舗別出荷入力].[業者食材名称]
,CASE WHEN 店舗使用食材.企業食材CD > '' THEN 1 ELSE 0 END AS 食材使用可否
,ISNULL(
    CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
    AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
    THEN 本部売価_店舗毎
    ELSE 店舗使用食材.本部売価
    END
    , 0) AS 本部マスタ単価
,ISNULL(
    CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
    THEN 店舗売価_店舗毎
    ELSE 店舗使用食材.店舗売価
    END
    , 0) AS 店舗マスタ単価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.本部旧売価_店舗毎
 ELSE 店舗使用食材.本部旧売価
 END AS 企業本部旧売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.本部新売価_店舗毎
 ELSE 店舗使用食材.本部新売価
 END AS 企業本部新売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者本部旧売価_店舗毎
 ELSE 店舗使用食材.業者本部旧売価
 END AS 業者本部旧売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者本部新売価_店舗毎
 ELSE 店舗使用食材.業者本部新売価
 END AS 業者本部新売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.前回本部旧売価_店舗毎
 ELSE 店舗使用食材.前回本部旧売価
 END AS 企業前回本部旧売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.前回本部新売価_店舗毎
 ELSE 店舗使用食材.前回本部新売価
 END AS 企業前回本部新売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者前回本部旧売価_店舗毎
 ELSE 店舗使用食材.業者前回本部旧売価
 END AS 業者前回本部旧売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者前回本部新売価_店舗毎
 ELSE 店舗使用食材.業者前回本部新売価
 END AS 業者前回本部新売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.店舗旧単価適用区分_店舗毎
 ELSE 店舗使用食材.店舗旧単価適用区分
 END AS 企業店舗旧単価適用区分
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.店舗新単価適用区分_店舗毎
 ELSE 店舗使用食材.店舗新単価適用区分
 END AS 企業店舗新単価適用区分
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者店舗旧単価適用区分_店舗毎
 ELSE 店舗使用食材.業者店舗旧単価適用区分
 END AS 業者店舗旧単価適用区分
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者店舗新単価適用区分_店舗毎
 ELSE 店舗使用食材.業者店舗新単価適用区分
 END AS 業者店舗新単価適用区分
,店舗使用食材.元店舗旧売価 AS 企業店舗旧売価
,店舗使用食材.元店舗新売価 AS 企業店舗新売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者店舗旧売価_店舗毎
 ELSE 店舗使用食材.業者店舗旧売価
 END AS 業者店舗旧売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者店舗新売価_店舗毎
 ELSE 店舗使用食材.業者店舗新売価
 END AS 業者店舗新売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.前回店舗旧売価_店舗毎
 ELSE 店舗使用食材.前回店舗旧売価
 END AS 企業前回店舗旧売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.前回店舗新売価_店舗毎
 ELSE 店舗使用食材.前回店舗新売価
 END AS 企業前回店舗新売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者前回店舗旧売価_店舗毎
 ELSE 店舗使用食材.業者前回店舗旧売価
 END AS 業者前回店舗旧売価
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者前回店舗新売価_店舗毎
 ELSE 店舗使用食材.業者前回店舗新売価
 END AS 業者前回店舗新売価
,店舗使用食材.VM単価の使用判断 AS VM単価の使用判断
,ISNULL(店舗使用食材.UP率, 1) AS UP率
,ISNULL(店舗使用食材.UP額, 0) AS UP額
,CASE 店舗使用食材.端数処理区分
 WHEN 1 THEN 0
 WHEN 2 THEN 1
 WHEN 3 THEN 2
 ELSE 1
 END AS 端数処理方法
,CASE 店舗使用食材.端数桁数
 WHEN 1 THEN 0
 WHEN 2 THEN 1
 WHEN 3 THEN 2
 ELSE 2
 END AS 端数桁数
,CASE WHEN ISNULL(店舗使用食材.新単価開始日, '9999/99/99') > [WJ_食材別店舗別出荷入力].[納品日]
 THEN 店舗使用食材.元店舗旧売価
 ELSE 店舗使用食材.元店舗新売価
 END AS 店舗売価_本部単価連動用
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= WJ_食材別店舗別出荷入力.納品日 AND WJ_食材別店舗別出荷入力.納品日 <= 店舗使用食材.適用終了日_店舗毎
 THEN CASE WHEN ISNULL(店舗使用食材.新単価開始日_店舗毎, '9999/99/99') > [WJ_食材別店舗別出荷入力].[納品日]
   THEN 店舗使用食材.店舗旧単価適用区分_店舗毎
   ELSE 店舗使用食材.店舗新単価適用区分_店舗毎
   END
 ELSE CASE WHEN ISNULL(店舗使用食材.新単価開始日, '9999/99/99') > [WJ_食材別店舗別出荷入力].[納品日]
   THEN 店舗使用食材.店舗旧単価適用区分
   ELSE 店舗使用食材.店舗新単価適用区分
   END
 END AS 店舗単価適用区分_本部単価連動用
 FROM [WJ_食材別店舗別出荷入力] WITH(NOLOCK)
 LEFT JOIN (SELECT 0 AS 企業CD,0 AS 店舗CD,'' AS 企業食材CD,'' AS 開始日,'' AS 終了日,0 AS FC区分,0 AS 大分類CD,0 AS 中分類CD,0 AS 不定貫対象区分,0 AS 伝票明細入力対象区分,0 AS 仕入先CD,'' AS 新単価開始日,0 AS 本部旧売価,0 AS 本部新売価,0 AS 業者本部旧売価,0 AS 業者本部新売価,0 AS 前回本部旧売価,0 AS 前回本部新売価,0 AS 業者前回本部旧売価,0 AS 業者前回本部新売価,0 AS 店舗旧単価適用区分,0 AS 店舗新単価適用区分,0 AS 業者店舗旧単価適用区分,0 AS 業者店舗新単価適用区分,0 AS 元店舗旧売価,0 AS 元店舗新売価,0 AS 業者店舗旧売価,0 AS 業者店舗新売価,0 AS 前回店舗旧売価,0 AS 前回店舗新売価,0 AS 業者前回店舗旧売価,0 AS 業者前回店舗新売価,0 AS VM単価の使用判断,0 AS UP率,0 AS UP額,0 AS 端数処理区分,0 AS 端数桁数,0 AS 本部売価,0 AS 店舗売価)
   AS 店舗使用食材
   ON 店舗使用食材.企業CD = [WJ_食材別店舗別出荷入力].[企業CD]
  AND 店舗使用食材.店舗CD = [WJ_食材別店舗別出荷入力].[店舗CD]
  AND 店舗使用食材.企業食材CD = [WJ_食材別店舗別出荷入力].[企業食材CD]
  AND 店舗使用食材.開始日 <= [WJ_食材別店舗別出荷入力].[売上日]
  AND 店舗使用食材.終了日 > [WJ_食材別店舗別出荷入力].[売上日]
  AND 店舗使用食材.仕入先CD = [WJ_食材別店舗別出荷入力].[仕入先CD]
 WHERE [WJ_食材別店舗別出荷入力].[作成日時] = :createDateTime
   AND [WJ_食材別店舗別出荷入力].[AspitID] = :aspitId
) AS TMP
 WHERE [WJ_食材別店舗別出荷入力].[作成日時] = TMP.[作成日時]
   AND [WJ_食材別店舗別出荷入力].[AspitID] = TMP.[AspitID]
   AND [WJ_食材別店舗別出荷入力].[企業CD] = TMP.[企業CD]
   AND [WJ_食材別店舗別出荷入力].[新規区分] = TMP.[新規区分]
   AND [WJ_食材別店舗別出荷入力].[伝票区分] = TMP.[伝票区分]
   AND [WJ_食材別店舗別出荷入力].[企業伝票番号] = TMP.[企業伝票番号]
   AND [WJ_食材別店舗別出荷入力].[行番号] = TMP.[行番号]
SQL;
        //店舗使用食材サブクエリ
        $search = "SELECT 0 AS 企業CD,0 AS 店舗CD,'' AS 企業食材CD,'' AS 開始日,'' AS 終了日,0 AS FC区分,0 AS 大分類CD,0 AS 中分類CD,0 AS 不定貫対象区分,0 AS 伝票明細入力対象区分,0 AS 仕入先CD,'' AS 新単価開始日,0 AS 本部旧売価,0 AS 本部新売価,0 AS 業者本部旧売価,0 AS 業者本部新売価,0 AS 前回本部旧売価,0 AS 前回本部新売価,0 AS 業者前回本部旧売価,0 AS 業者前回本部新売価,0 AS 店舗旧単価適用区分,0 AS 店舗新単価適用区分,0 AS 業者店舗旧単価適用区分,0 AS 業者店舗新単価適用区分,0 AS 元店舗旧売価,0 AS 元店舗新売価,0 AS 業者店舗旧売価,0 AS 業者店舗新売価,0 AS 前回店舗旧売価,0 AS 前回店舗新売価,0 AS 業者前回店舗旧売価,0 AS 業者前回店舗新売価,0 AS VM単価の使用判断,0 AS UP率,0 AS UP額,0 AS 端数処理区分,0 AS 端数桁数,0 AS 本部売価,0 AS 店舗売価";
        $option = [
            'kigyo'      => true,
            'shiiresaki' => true,
            'baika'      => true,
            'perTenpo'   => true,
        ];
        $tenpoUsableShokuzaiSubQuery = $this->getTenpoUsableShokuzaiSubQuery($criteria['kigyo'], $criteria['tenpo'], $option);
        $existsList = $this->getExistsList($criteria['kigyo'], $criteria['tenpo'], $option);
        $sql = str_replace($search, $tenpoUsableShokuzaiSubQuery, $sql);
        $sql = str_replace('本部売価_店舗毎', $this->getHonbuBaikaPerTenpo($existsList, '店舗使用食材', '[WJ_食材別店舗別出荷入力].[納品日]'), $sql);
        $sql = str_replace('店舗売価_店舗毎', $this->getTenpoBaikaPerTenpo($existsList, '店舗使用食材', '[WJ_食材別店舗別出荷入力].[納品日]'), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql, 120);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->executeSql();

        if ($criteria['perLocation']) {
            //--------------------
            // ロケーション系項目の登録
            //--------------------
            $sql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [ﾛｹｰｼｮﾝCD] = TMP.[ﾛｹｰｼｮﾝCD]
,[ﾛｹｰｼｮﾝ名称] = TMP.[ﾛｹｰｼｮﾝ名称]
 FROM 
(SELECT
 [WJ_食材別店舗別出荷入力].[作成日時]
,[WJ_食材別店舗別出荷入力].[AspitID]
,[WJ_食材別店舗別出荷入力].[企業CD]
,[WJ_食材別店舗別出荷入力].[新規区分]
,[WJ_食材別店舗別出荷入力].[伝票区分]
,[WJ_食材別店舗別出荷入力].[企業伝票番号]
,[WJ_食材別店舗別出荷入力].[行番号]
,ISNULL([M_ﾛｹｰｼｮﾝ設定].[棚番], 0) AS ﾛｹｰｼｮﾝCD
,ISNULL([M_ﾛｹｰｼｮﾝ].[ﾛｹｰｼｮﾝ名称], '（ロケーション設定無し）') AS ﾛｹｰｼｮﾝ名称
 FROM [WJ_食材別店舗別出荷入力] WITH(NOLOCK)
 LEFT JOIN [M_ﾛｹｰｼｮﾝ設定] WITH(NOLOCK)
   ON [M_ﾛｹｰｼｮﾝ設定].[仕入先CD] = [WJ_食材別店舗別出荷入力].[仕入先CD]
  AND [M_ﾛｹｰｼｮﾝ設定].[営業所CD] = [WJ_食材別店舗別出荷入力].[営業所CD]
  AND [M_ﾛｹｰｼｮﾝ設定].[業者食材CD] = [WJ_食材別店舗別出荷入力].[業者食材CD]
 LEFT JOIN [M_ﾛｹｰｼｮﾝ] WITH(NOLOCK)
   ON [M_ﾛｹｰｼｮﾝ].[仕入先CD] = [M_ﾛｹｰｼｮﾝ設定].[仕入先CD]
  AND [M_ﾛｹｰｼｮﾝ].[営業所CD] = [M_ﾛｹｰｼｮﾝ設定].[営業所CD]
  AND [M_ﾛｹｰｼｮﾝ].[棚番] = [M_ﾛｹｰｼｮﾝ設定].[棚番]
 WHERE [WJ_食材別店舗別出荷入力].[作成日時] = :createDateTime
   AND [WJ_食材別店舗別出荷入力].[AspitID] = :aspitId
) AS TMP
 WHERE [WJ_食材別店舗別出荷入力].[作成日時] = TMP.[作成日時]
   AND [WJ_食材別店舗別出荷入力].[AspitID] = TMP.[AspitID]
   AND [WJ_食材別店舗別出荷入力].[企業CD] = TMP.[企業CD]
   AND [WJ_食材別店舗別出荷入力].[新規区分] = TMP.[新規区分]
   AND [WJ_食材別店舗別出荷入力].[伝票区分] = TMP.[伝票区分]
   AND [WJ_食材別店舗別出荷入力].[企業伝票番号] = TMP.[企業伝票番号]
   AND [WJ_食材別店舗別出荷入力].[行番号] = TMP.[行番号]
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql, 120);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
            $stmt->executeSql();
        }
        if ($criteria['perShiwakeGroup']) {

            //--------------------
            // 仕分グループ系項目の登録
            //--------------------
            $sql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [仕分ｸﾞﾙｰﾌﾟ営業所CD] = TMP.[仕分ｸﾞﾙｰﾌﾟ営業所CD]
,[仕分ｸﾞﾙｰﾌﾟCD] = TMP.[仕分ｸﾞﾙｰﾌﾟCD]
,[仕分ｸﾞﾙｰﾌﾟ名称] = TMP.[仕分ｸﾞﾙｰﾌﾟ名称]
,[仕分ｸﾞﾙｰﾌﾟ表示順] = TMP.[食材別表示順]
 FROM
(SELECT
 BASE.[作成日時]
,BASE.[AspitID]
,BASE.[企業CD]
,BASE.[新規区分]
,BASE.[伝票区分]
,BASE.[企業伝票番号]
,BASE.[行番号]
,ISNULL(BASE.[営業所CD], 0) AS 仕分ｸﾞﾙｰﾌﾟ営業所CD
,ISNULL(BASE.[仕分ｸﾞﾙｰﾌﾟCD], 0) AS 仕分ｸﾞﾙｰﾌﾟCD
,ISNULL(BASE.[優先順位], 0) AS 食材別表示順
,ISNULL(CONVERT(NVARCHAR(20), BASE.[仕分ｸﾞﾙｰﾌﾟ名称]), '（仕分けグループ設定無し）') AS 仕分ｸﾞﾙｰﾌﾟ名称
 FROM 
(SELECT
 [WJ_食材別店舗別出荷入力].[作成日時]
,[WJ_食材別店舗別出荷入力].[AspitID]
,[WJ_食材別店舗別出荷入力].[企業CD]
,[WJ_食材別店舗別出荷入力].[新規区分]
,[WJ_食材別店舗別出荷入力].[伝票区分]
,[WJ_食材別店舗別出荷入力].[企業伝票番号]
,[WJ_食材別店舗別出荷入力].[行番号]
,[M_仕分ｸﾞﾙｰﾌﾟ設定].[営業所CD]
,[M_仕分ｸﾞﾙｰﾌﾟ設定].[仕分ｸﾞﾙｰﾌﾟCD]
,[M_仕分ｸﾞﾙｰﾌﾟ設定].[優先順位]
,[M_仕分ｸﾞﾙｰﾌﾟ].[仕分ｸﾞﾙｰﾌﾟ名称]
,DENSE_RANK() OVER
 (PARTITION BY
 [WJ_食材別店舗別出荷入力].[作成日時]
,[WJ_食材別店舗別出荷入力].[AspitID]
,[WJ_食材別店舗別出荷入力].[企業CD]
,[WJ_食材別店舗別出荷入力].[新規区分]
,[WJ_食材別店舗別出荷入力].[伝票区分]
,[WJ_食材別店舗別出荷入力].[企業伝票番号]
,[WJ_食材別店舗別出荷入力].[行番号]
 ORDER BY
 [M_仕分ｸﾞﾙｰﾌﾟ設定].[営業所CD]
,[M_仕分ｸﾞﾙｰﾌﾟ設定].[仕分ｸﾞﾙｰﾌﾟCD]
) AS ランク
 FROM [WJ_食材別店舗別出荷入力] WITH(NOLOCK)
 LEFT JOIN [M_仕分ｸﾞﾙｰﾌﾟ設定] WITH(NOLOCK)
   ON [M_仕分ｸﾞﾙｰﾌﾟ設定].[仕入先CD] = [WJ_食材別店舗別出荷入力].[仕入先CD]
  AND [M_仕分ｸﾞﾙｰﾌﾟ設定].[営業所CD] IN ([WJ_食材別店舗別出荷入力].[営業所CD], 9999)
  AND [M_仕分ｸﾞﾙｰﾌﾟ設定].[食材CD] = [WJ_食材別店舗別出荷入力].[業者食材CD]
  AND EXISTS (SELECT * FROM [M_仕分ｸﾞﾙｰﾌﾟ] WHERE [仕入先CD] = [M_仕分ｸﾞﾙｰﾌﾟ設定].[仕入先CD] AND [営業所CD] = [M_仕分ｸﾞﾙｰﾌﾟ設定].[営業所CD] AND [仕分ｸﾞﾙｰﾌﾟCD] = [M_仕分ｸﾞﾙｰﾌﾟ設定].[仕分ｸﾞﾙｰﾌﾟCD])
  AND '仕分グループ設定絞込条件'
 LEFT JOIN [M_仕分ｸﾞﾙｰﾌﾟ] WITH(NOLOCK)
   ON [M_仕分ｸﾞﾙｰﾌﾟ].[仕入先CD] = [M_仕分ｸﾞﾙｰﾌﾟ設定].[仕入先CD]
  AND [M_仕分ｸﾞﾙｰﾌﾟ].[営業所CD] = [M_仕分ｸﾞﾙｰﾌﾟ設定].[営業所CD]
  AND [M_仕分ｸﾞﾙｰﾌﾟ].[仕分ｸﾞﾙｰﾌﾟCD] = [M_仕分ｸﾞﾙｰﾌﾟ設定].[仕分ｸﾞﾙｰﾌﾟCD]
 WHERE [WJ_食材別店舗別出荷入力].[作成日時] = :createDateTime
   AND [WJ_食材別店舗別出荷入力].[AspitID] = :aspitId
) AS BASE
 WHERE BASE.ランク = 1
) AS TMP
 WHERE [WJ_食材別店舗別出荷入力].[作成日時] = TMP.[作成日時]
   AND [WJ_食材別店舗別出荷入力].[AspitID] = TMP.[AspitID]
   AND [WJ_食材別店舗別出荷入力].[企業CD] = TMP.[企業CD]
   AND [WJ_食材別店舗別出荷入力].[新規区分] = TMP.[新規区分]
   AND [WJ_食材別店舗別出荷入力].[伝票区分] = TMP.[伝票区分]
   AND [WJ_食材別店舗別出荷入力].[企業伝票番号] = TMP.[企業伝票番号]
   AND [WJ_食材別店舗別出荷入力].[行番号] = TMP.[行番号]
SQL;
            if ($criteria['shiwakeGroup'] > 0) {
                $replace = <<<SQL_PARTS
  AND [M_仕分ｸﾞﾙｰﾌﾟ設定].[仕入先CD] = :shiwakeGroupShiiresakiCode
  AND [M_仕分ｸﾞﾙｰﾌﾟ設定].[営業所CD] = :shiwakeGroupEigyoshoCode
  AND [M_仕分ｸﾞﾙｰﾌﾟ設定].[仕分ｸﾞﾙｰﾌﾟCD] = :shiwakeGroupCode
SQL_PARTS;
            } else {
                $replace = '';
            }
            $sql = str_replace("AND '仕分グループ設定絞込条件'", $replace, $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql, 120);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
            if ($criteria['shiwakeGroup'] > 0) {
                $stmt->bindIntValue('shiwakeGroupShiiresakiCode', intval(substr($criteria['shiwakeGroup'], 0, 8)));
                $stmt->bindIntValue('shiwakeGroupEigyoshoCode', intval(substr($criteria['shiwakeGroup'], 8, 4)));
                $stmt->bindIntValue('shiwakeGroupCode', intval(substr($criteria['shiwakeGroup'], -4)));
            }
            $stmt->executeSql();
        }

        if ($criteria['deliveryRoute'] > 0 && $criteria['deliveryRoute'] < 99999) {
            //--------------------
            // 配送ルート系項目の登録
            //--------------------
            $sql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [配送ﾙｰﾄCD] = TMP.[配送ﾙｰﾄCD]
,[配送ﾙｰﾄ店舗表示順] = TMP.[優先順位]
 FROM
(SELECT
 [WJ_食材別店舗別出荷入力].[作成日時]
,[WJ_食材別店舗別出荷入力].[AspitID]
,[WJ_食材別店舗別出荷入力].[企業CD]
,[WJ_食材別店舗別出荷入力].[新規区分]
,[WJ_食材別店舗別出荷入力].[伝票区分]
,[WJ_食材別店舗別出荷入力].[企業伝票番号]
,[WJ_食材別店舗別出荷入力].[行番号]
,[M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[配送ﾙｰﾄCD]
,[M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[優先順位]
 FROM [WJ_食材別店舗別出荷入力] WITH(NOLOCK)
 INNER JOIN [M_配送ﾙｰﾄﾊﾟﾀｰﾝ] WITH(NOLOCK)
   ON [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[仕入先CD] = [WJ_食材別店舗別出荷入力].[仕入先CD]
  AND [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[営業所CD] = [WJ_食材別店舗別出荷入力].[営業所CD]
  AND [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[企業CD] = [WJ_食材別店舗別出荷入力].[企業CD]
  AND [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[店舗CD] = [WJ_食材別店舗別出荷入力].[店舗CD]
  AND [M_配送ﾙｰﾄﾊﾟﾀｰﾝ].[配送ﾙｰﾄCD] = :deliveryRouteCode
 WHERE [WJ_食材別店舗別出荷入力].[作成日時] = :createDateTime
   AND [WJ_食材別店舗別出荷入力].[AspitID] = :aspitId
) AS TMP
 WHERE [WJ_食材別店舗別出荷入力].[作成日時] = TMP.[作成日時]
   AND [WJ_食材別店舗別出荷入力].[AspitID] = TMP.[AspitID]
   AND [WJ_食材別店舗別出荷入力].[企業CD] = TMP.[企業CD]
   AND [WJ_食材別店舗別出荷入力].[新規区分] = TMP.[新規区分]
   AND [WJ_食材別店舗別出荷入力].[伝票区分] = TMP.[伝票区分]
   AND [WJ_食材別店舗別出荷入力].[企業伝票番号] = TMP.[企業伝票番号]
   AND [WJ_食材別店舗別出荷入力].[行番号] = TMP.[行番号]
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql, 120);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
            $stmt->bindIntValue('deliveryRouteCode', $criteria['deliveryRoute']);
            $stmt->executeSql();
        }
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [ワーク行番号] = TMP.ワーク行番号
 FROM
(SELECT
 [作成日時]
,[AspitID]
,[企業CD]
,[新規区分]
,[伝票区分]
,[企業伝票番号]
,[行番号]
,ROW_NUMBER() OVER (ORDER BY [業者食材CD],[店舗CD],[部門CD],[納品日]) AS ワーク行番号
 FROM [WJ_食材別店舗別出荷入力]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WJ_食材別店舗別出荷入力].[作成日時]
 AND TMP.[AspitID] = [WJ_食材別店舗別出荷入力].[AspitID]
 AND TMP.[企業CD] = [WJ_食材別店舗別出荷入力].[企業CD]
 AND TMP.[新規区分] = [WJ_食材別店舗別出荷入力].[新規区分]
 AND TMP.[伝票区分] = [WJ_食材別店舗別出荷入力].[伝票区分]
 AND TMP.[企業伝票番号] = [WJ_食材別店舗別出荷入力].[企業伝票番号]
 AND TMP.[行番号] = [WJ_食材別店舗別出荷入力].[行番号]
SQL;
        $search = 'ORDER BY [業者食材CD],[店舗CD],[部門CD],[納品日]';
        switch ($criteria['dateKubun']) {
            case Tjf210Define::DATE_KUBUN_JUCHU:
                $targetDateColumn = '[発注日]';
                break;
            case Tjf210Define::DATE_KUBUN_NOUHIN:
                $targetDateColumn = '[納品日]';
                break;
            case Tjf210Define::DATE_KUBUN_PICKING:
                $targetDateColumn = '[ピッキング日]';
                break;
            default:
                throw new AspitDatabaseArgumentException($criteria['dateKubun']);
        }
        if ($criteria['deliveryRoute'] > 0 && $criteria['deliveryRoute'] < 99999) {
            $tenpoColumn = '[配送ﾙｰﾄ店舗表示順]';
        } else {
            $tenpoColumn = '[店舗CD]';
        }
        $columnList = [];
        $columnList[] = 'CASE WHEN [新規区分] = 1 AND [伝票区分] = 0 THEN 0 ELSE 1 END';
        switch ($criteria['criteriaKubun']) {
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI:
                $columnList[] = '[業者食材CD]';
                if ($criteria['perDate']) {
                    $columnList[] = $targetDateColumn;
                }
                $columnList[] = $tenpoColumn;
                $columnList[] = '[部門CD]';
                if (!$criteria['perDate']) {
                    $columnList[] = $targetDateColumn;
                }
                $columnList[] = 'CASE WHEN [伝票区分] = 1 THEN [返品元伝票番号] ELSE [企業伝票番号] END';
                $columnList[] = 'CASE WHEN [伝票区分] = 1 THEN [返品元伝票行番号] ELSE [行番号] END';
                $columnList[] = '[伝票区分]';
                break;
            case Tjf210Define::CRITERIA_KUBUN_TENPO_PER_SHOKUZAI:
                if ($criteria['perShiwakeGroup']) {
                    $columnList[] = '[仕分ｸﾞﾙｰﾌﾟ営業所CD]';
                    $columnList[] = '[仕分ｸﾞﾙｰﾌﾟCD]';
                }
                if ($criteria['perLocation']) {
                    $columnList[] = '[ﾛｹｰｼｮﾝCD]';
                }
                if ($criteria['perDaibunrui']) {
                    $columnList[] = '[大分類CD]';
                }
                if ($criteria['perShiwakeGroup']) {
                    $columnList[] = '[仕分ｸﾞﾙｰﾌﾟ表示順]';
                }
                $columnList[] = '[業者食材CD]';
                if ($criteria['perDate']) {
                    $columnList[] = $targetDateColumn;
                }
                $columnList[] = $tenpoColumn;
                $columnList[] = '[部門CD]';
                if (!$criteria['perDate']) {
                    $columnList[] = $targetDateColumn;
                }
                $columnList[] = 'CASE WHEN [伝票区分] = 1 THEN [返品元伝票番号] ELSE [企業伝票番号] END';
                $columnList[] = 'CASE WHEN [伝票区分] = 1 THEN [返品元伝票行番号] ELSE [行番号] END';
                $columnList[] = '[伝票区分]';
                break;
            case Tjf210Define::CRITERIA_KUBUN_SHOKUZAI_PER_TENPO:
                $columnList[] = $tenpoColumn;
                if ($criteria['perShiwakeGroup']) {
                    $columnList[] = '[仕分ｸﾞﾙｰﾌﾟ営業所CD]';
                    $columnList[] = '[仕分ｸﾞﾙｰﾌﾟCD]';
                }
                if ($criteria['perLocation']) {
                    $columnList[] = '[ﾛｹｰｼｮﾝCD]';
                }
                if ($criteria['perDaibunrui']) {
                    $columnList[] = '[大分類CD]';
                }
                if ($criteria['perDate']) {
                    $columnList[] = $targetDateColumn;
                }
                if ($criteria['perDenpyoNo']) {
                    $columnList[] = 'CASE WHEN [伝票区分] = 1 THEN [返品元伝票番号] ELSE [企業伝票番号] END';
                    $columnList[] = 'CASE WHEN [伝票区分] = 1 THEN [返品元伝票行番号] ELSE [行番号] END';
                } else {
                    if ($criteria['perShiwakeGroup']) {
                        $columnList[] = '[仕分ｸﾞﾙｰﾌﾟ表示順]';
                    }
                    $columnList[] = '[業者食材CD]';
                    $columnList[] = '[部門CD]';
                    if (!$criteria['perDate']) {
                        $columnList[] = $targetDateColumn;
                    }
                    $columnList[] = 'CASE WHEN [伝票区分] = 1 THEN [返品元伝票番号] ELSE [企業伝票番号] END';
                    $columnList[] = 'CASE WHEN [伝票区分] = 1 THEN [返品元伝票行番号] ELSE [行番号] END';
                }
                $columnList[] = '[伝票区分]';
                break;
        }
        $replace = 'ORDER BY ' . implode(',', $columnList);
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql, 120);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            //行削除処理
            $this->updateWorkByRequestData_deleteRows($createDateTime, $requestData, $maxKey);
            //行項目更新処理
            $this->updateWorkByRequestData_updateRows($createDateTime, $requestData, $maxKey);

            //算出系項目一括更新処理
            $this->updateWorkCalculateColumns($createDateTime);
        }
        $addCount = (int)$requestData['addCount'];
        $addBefore = (int)$requestData['addBefore'];
        if ($addCount > $addBefore) {
            //通常伝票行追加処理
            $this->updateWorkByRequestData_addRowsNormal($createDateTime, $requestData, $addCount, $addBefore);
            //返品伝票行追加処理
            $this->updateWorkByRequestData_addRowsHenpin($createDateTime, $requestData, $addCount, $addBefore);

            //ワーク行番号の更新
            $this->updateWorkRowNumber($createDateTime, $requestData);
        }
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理（行削除処理）。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param int    $maxKey         key最大値
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkByRequestData_deleteRows(string $createDateTime, array $requestData, int $maxKey)
    {
        //SQL構築（行削除用）
        $deleteSql = 'DELETE FROM [WJ_食材別店舗別出荷入力] WHERE [作成日時] = :createDateTime AND [AspitID] = :aspitId AND [ワーク行番号] = :workRowNumber';
        //SQL構築（返品伝票行削除時用）
        $updateHenpinDeleteSql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [返品追加有無] = 0
 WHERE EXISTS 
(SELECT * FROM [WJ_食材別店舗別出荷入力] AS TMP
 WHERE TMP.[作成日時] = :createDateTime
 AND TMP.[AspitID] = :aspitId
 AND TMP.[ワーク行番号] = :workRowNumber
 AND [WJ_食材別店舗別出荷入力].[作成日時] = TMP.[作成日時]
 AND [WJ_食材別店舗別出荷入力].[AspitID] = TMP.[AspitID]
 AND [WJ_食材別店舗別出荷入力].[企業CD] = TMP.[企業CD]
 AND [WJ_食材別店舗別出荷入力].[企業伝票番号] = TMP.[返品元伝票番号]
 AND [WJ_食材別店舗別出荷入力].[行番号] = TMP.[返品元伝票行番号]
)
SQL;

        $aspitId = $this->getAspitSession()->aspitId();
        for ($key = 0; $key <= $maxKey; $key++) {
            //行番号の情報があるレコードを１行ずつ更新する
            $requestData += [
                'workRowNumber_' . $key => '',
                'henpin_' . $key        => '',
                'deleteFlag_' . $key    => '',
            ];

            if ($this->notEmpty($requestData['workRowNumber_' . $key])) {
                if ($requestData['deleteFlag_' . $key]) {
                    if ($requestData['henpin_' . $key]) {
                        //返品伝票削除場合、元レコードの[返品追加有無]も更新
                        //プリペアドステートメント
                        $stmt = $this->prepare($updateHenpinDeleteSql);
                        $stmt->bindStrValue('createDateTime', $createDateTime);
                        $stmt->bindStrValue('aspitId', $aspitId);
                        $stmt->bindIntValue('workRowNumber', $requestData['workRowNumber_' . $key]);
                        //更新処理
                        $stmt->executeSql();
                    }
                    //プリペアドステートメント
                    $stmt = $this->prepare($deleteSql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $aspitId);
                    $stmt->bindIntValue('workRowNumber', $requestData['workRowNumber_' . $key]);
                    //削除処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理（行項目更新処理）。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param int    $maxKey         key最大値
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkByRequestData_updateRows(string $createDateTime, array $requestData, int $maxKey)
    {
        //SQL構築（通常の更新用）
        $sql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [出荷確定区分] = :shukkaFixKubun
,[出荷数量] = :shukkaAmount
,[仕入単価] = TMP.本部単価_画面指定
,[店舗仕入単価] =
 CASE
 WHEN :useTenpo = 1
 THEN TMP.店舗単価_画面指定
 WHEN (SELECT [FC区分] FROM [M_店舗] WHERE [M_店舗].[企業CD] = [WJ_食材別店舗別出荷入力].[企業CD] AND [M_店舗].[店舗CD] = [WJ_食材別店舗別出荷入力].[店舗CD]) = 0
 THEN TMP.本部単価_画面指定
 WHEN [店舗単価適用区分_本部単価連動用] = 2
 THEN [店舗仕入単価]
 WHEN [VM単価の使用判断] = 1
 THEN dbo.fn_金額計算_小数端数処理((TMP.本部単価_画面指定 * [UP率]) + [UP額], [端数桁数] + 1, [端数処理方法])
 WHEN [店舗単価適用区分_本部単価連動用] = 0
 THEN dbo.fn_金額計算_小数端数処理(TMP.本部単価_画面指定 * ( 1 + ([店舗売価_本部単価連動用] / 100)), 3, 1)
 WHEN [店舗単価適用区分_本部単価連動用] = 1
 THEN TMP.本部単価_画面指定 + [店舗売価_本部単価連動用]
 END
,[明細備考] = CASE WHEN [伝票明細入力対象区分] = 0 THEN [明細備考] ELSE :remarks END
 FROM (SELECT :tanka AS 本部単価_画面指定, :tenpoTanka AS 店舗単価_画面指定) AS TMP
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [ワーク行番号] = :workRowNumber
SQL;

        $aspitId = $this->getAspitSession()->aspitId();
        for ($key = 0; $key <= $maxKey; $key++) {
            //行番号の情報があるレコードを１行ずつ更新する
            $requestData += [
                'workRowNumber_' . $key  => '',
                'deleteFlag_' . $key     => '',
                'shukkaFixKubun_' . $key => '0',
                'shukkaAmount_' . $key   => '',
                'tanka_' . $key          => '',
                'tenpoTanka_' . $key     => '',
                'remarks_' . $key        => '',
            ];

            if ($this->notEmpty($requestData['workRowNumber_' . $key])) {
                if ($requestData['deleteFlag_' . $key]) {
                } elseif ($this->notEmpty($requestData['shukkaAmount_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $aspitId);
                    $stmt->bindIntValue('workRowNumber', $requestData['workRowNumber_' . $key]);
                    $stmt->bindIntValue('shukkaFixKubun', $requestData['shukkaFixKubun_' . $key]);
                    $stmt->bindDecValue('shukkaAmount', str_replace(',', '', $requestData['shukkaAmount_' . $key]));
                    $stmt->bindDecValue('tanka', str_replace(',', '', $requestData['tanka_' . $key]));
                    if ($requestData['tenpoTanka_' . $key] === '') {
                        $stmt->bindBoolValue('useTenpo', false);
                        $stmt->bindDecValue('tenpoTanka', '0');
                    } else {
                        $stmt->bindBoolValue('useTenpo', true);
                        $stmt->bindDecValue('tenpoTanka', str_replace(',', '', $requestData['tenpoTanka_' . $key]));
                    }
                    $stmt->bindStrValue('remarks', $requestData['remarks_' . $key]);
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理（算出系項目一括更新処理）。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkCalculateColumns(string $createDateTime)
    {
        $sql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [更新フラグ] = CASE
                WHEN [新規区分] = 1 AND [出荷数量] = 0
                THEN 0
                WHEN [新規区分] = 1
                THEN 1
                WHEN [出荷確定区分] = 1
                THEN 1
                ELSE (CASE WHEN [店舗仕入単価] = [元店舗仕入単価] AND [仕入単価] = [元仕入単価] AND [出荷数量] = [編集前出荷数量] AND [明細備考] = [編集前明細備考] THEN 0 ELSE 1 END)
                END
,[仕入金額] = ROUND([仕入単価] * [出荷数量], 0)
,[店舗仕入金額] = ROUND([店舗仕入単価] * [出荷数量], 0)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND ([出荷確定区分] <= 1
          OR
      ([出荷確定区分] = 2
           AND
       NOT(([伝票制御区分] = 1 OR [伝票制御区分] = 2) AND [発注日] > '')
           AND
       NOT(([伝票制御区分] = 2 OR [伝票制御区分] = 3) AND [検品フラグ] = 1)
      )
     )
 AND [ワーク行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql, 120);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitSession()->aspitId());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理（通常伝票行追加処理）。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param int    $addCount       行追加Count
     * @param int    $addBefore      前回行追加Count
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkByRequestData_addRowsNormal(string $createDateTime, array $requestData, int $addCount, int $addBefore)
    {
        $temporaryDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
        //SQL構築（通常伝票）
        $sql = <<<SQL
INSERT INTO [WJ_食材別店舗別出荷入力] 
(
     [作成日時]
    ,[AspitID]
    ,[仕入先CD]
    ,[営業所CD]
    ,[企業CD]
    ,[企業名称]
    ,[新規区分]
    ,[伝票区分]
    ,[企業伝票番号]
    ,[行番号]
    ,[出荷確定区分]
    ,[店舗CD]
    ,[店舗名称]
    ,[部門CD]
    ,[部門名称]
    ,[発注日]
    ,[納品日]
    ,[売上日]
    ,[ピッキング日]
    ,[使用日]
    ,[企業食材CD]
    ,[業者食材CD]
    ,[業者食材名称]
    ,[規格]
    ,[発注数量]
    ,[出荷数量]
    ,[編集前出荷数量]
    ,[発注単位名称]
    ,[単価単位名称]
    ,[発注入数]
    ,[店舗仕入単価]
    ,[店舗仕入金額]
    ,[仕入単価]
    ,[仕入金額]
    ,[本部マスタ単価]
    ,[店舗マスタ単価]
    ,[店舗単価表示可否]
    ,[明細備考]
    ,[編集前明細備考]
    ,[摘要CD]
    ,[摘要名称]
    ,[摘要文言]
    ,[元店舗仕入単価]
    ,[元仕入単価]
    ,[消費税率]
    ,[消費税率区分]
    ,[消費税区分]
    ,[相場品区分]
    ,[伝票明細入力対象区分]
    ,[科目CD]
    ,[配送パターンCD]
    ,[大分類CD]
    ,[大分類名称]
    ,[使用日利用区分]
    ,[使用日初期値]
    ,[検品フラグ]
    ,[明細出荷確定ﾌﾗｸﾞ]
    ,[伝票制御区分]
    ,[最終買掛締日]
    ,[更新フラグ]
) 
SELECT
     :createDateTime AS [作成日時]
    ,:aspitId AS [AspitID]
    ,TMP.[仕入先CD]
    ,TMP.[営業所CD]
    ,TMP.[企業CD]
    ,[M_企業].[企業略称] AS 企業名称
    ,1 AS 新規区分
    ,0 AS 伝票区分
    ,0 AS 企業伝票番号
    ,TMP.行番号
    ,1 AS 出荷確定区分
    ,TMP.[店舗CD]
    ,[M_店舗].[店舗名称]
    ,TMP.[部門CD]
    ,ISNULL([M_部門].[部門名称], '') AS 部門名称
    ,'' AS 発注日
    ,TMP.[納品日]
    ,TMP.[納品日] AS 売上日
    ,'' AS ピッキング日
    ,CASE WHEN [M_発注ｺﾝﾄﾛｰﾙ].[使用日利用区分] > 0 AND [M_発注ｺﾝﾄﾛｰﾙ].[使用日初期値] >= 0
     THEN CONVERT(varchar, DATEADD(day, [M_発注ｺﾝﾄﾛｰﾙ].[使用日初期値], TMP.[納品日]), 111)
     ELSE ''
     END AS 使用日
    ,[M_業者企業食材].[企業食材CD]
    ,TMP.[業者食材CD]
    ,ISNULL([M_業者企業食材].[業者食材名称], '（食材マスタ情報が存在しません）') AS 業者食材名称
    ,ISNULL([M_業者企業食材].[規格], '') AS 規格
    ,0 AS 発注数量
    ,TMP.[出荷数量]
    ,0 AS 編集前出荷数量
    ,ISNULL((SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = [M_業者企業食材].[発注単位]), '') AS 発注単位名称
    ,ISNULL((SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = [M_業者企業食材].[単価単位]), '') AS 単価単位名称
    ,ISNULL([M_業者企業食材].[発注入数], 1) AS 発注入数
    ,CASE WHEN TMP.店舗単価使用 = 1 THEN TMP.[店舗仕入単価] ELSE TMP.[仕入単価] END AS 店舗仕入単価
    ,ROUND((CASE WHEN TMP.店舗単価使用 = 1 THEN TMP.[店舗仕入単価] ELSE TMP.[仕入単価] END) * TMP.[出荷数量], 0) AS 店舗仕入金額
    ,TMP.[仕入単価]
    ,ROUND(TMP.[仕入単価] * TMP.[出荷数量], 0) AS 仕入金額
    ,0 AS 本部マスタ単価
    ,0 AS 店舗マスタ単価
    ,CASE WHEN [M_企業仕入先].[店舗仕入単価設定区分] = 1
     THEN 0
     ELSE (CASE WHEN [M_店舗].[FC区分] = 1 THEN 1 ELSE 0 END)
     END AS 店舗単価表示可否
    ,TMP.[明細備考]
    ,'' AS 編集前明細備考
    ,0 AS 摘要CD
    ,'' AS 摘要名称
    ,'' AS 摘要文言
    ,0 AS [元店舗仕入単価]
    ,0 AS [元仕入単価]
    ,CASE WHEN ISNULL([M_業者企業食材].[消費税率区分], 0) = 0 AND TMP.[納品日] >= [M_ｺﾝﾄﾛｰﾙ].[軽減税率開始日]
     THEN (CASE WHEN TMP.[納品日] >= [M_ｺﾝﾄﾛｰﾙ].[新消費税開始日] THEN [M_ｺﾝﾄﾛｰﾙ].[新軽減税率] ELSE [M_ｺﾝﾄﾛｰﾙ].[旧軽減税率] END)
     ELSE (CASE WHEN TMP.[納品日] >= [M_ｺﾝﾄﾛｰﾙ].[新消費税開始日] THEN [M_ｺﾝﾄﾛｰﾙ].[新消費税率] ELSE [M_ｺﾝﾄﾛｰﾙ].[旧消費税率] END)
     END AS 消費税率
    ,ISNULL([M_業者企業食材].[消費税率区分], 0) AS 消費税率区分
    ,ISNULL(CASE WHEN TMP.[納品日] >= (CASE WHEN [M_業者企業食材].[新消費税区分開始日] > '' THEN [M_業者企業食材].[新消費税区分開始日] ELSE '9999/99/99' END) THEN [M_業者企業食材].[新消費税区分] ELSE [M_業者企業食材].[消費税区分] END, 0) AS 消費税区分
    ,ISNULL([M_業者企業食材].[相場品区分], 0) AS 相場品区分
    ,ISNULL([M_業者企業食材].[伝票明細入力対象区分], 0) AS 伝票明細入力対象区分
    ,ISNULL([M_大分類].[科目CD], 0) AS [科目CD]
    ,CASE WHEN TMP.配送パターンCD < 99999 THEN TMP.配送パターンCD ELSE ISNULL([M_業者企業食材].[配送ﾊﾟﾀｰﾝCD], 0) END AS 配送パターンCD
    ,[M_企業食材].[大分類CD]
    ,ISNULL([M_大分類].[大分類名称], '') AS 大分類名称
    ,ISNULL([M_発注ｺﾝﾄﾛｰﾙ].[使用日利用区分], 0) AS 使用日利用区分
    ,[M_発注ｺﾝﾄﾛｰﾙ].[使用日初期値]
    ,0 AS 検品フラグ
    ,1 AS 明細出荷確定ﾌﾗｸﾞ
    ,ISNULL([M_企業仕入先].[伝票制御区分], 0) AS 伝票制御区分
    ,ISNULL(買掛締MAX.買掛締年月日, '') AS 最終買掛締日
    ,CASE WHEN TMP.[出荷数量] = 0 THEN 0 ELSE 1 END AS 更新フラグ
 FROM (
SELECT
     :shiiresakiCode AS 仕入先CD
    ,:eigyoshoCode AS 営業所CD
    ,:kigyoCode AS 企業CD
    ,:tenpoCode AS 店舗CD
    ,:bumonCode AS 部門CD
    ,:shokuzaiCode AS 業者食材CD
    ,:nouhinDate AS 納品日
    ,CONVERT(numeric(10, 3), :shukkaAmount) AS 出荷数量
    ,CONVERT(numeric(9, 2), :tanka) AS 仕入単価
    ,:useTenpo AS 店舗単価使用
    ,CONVERT(numeric(9, 2), :tenpoTanka) AS 店舗仕入単価
    ,:remarks AS 明細備考
    ,:addIndex AS 行番号
    ,:shiiresakiDeliveryPatternCode AS 配送パターンCD
 ) AS TMP
 LEFT JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
   ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 LEFT JOIN [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
   ON [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = TMP.[企業CD]
 LEFT JOIN [M_企業] WITH(NOLOCK)
   ON [M_企業].[企業CD] = TMP.[企業CD]
 LEFT JOIN [M_店舗] WITH(NOLOCK)
   ON [M_店舗].[企業CD] = TMP.[企業CD]
  AND [M_店舗].[店舗CD] = TMP.[店舗CD]
 LEFT JOIN [M_部門] WITH(NOLOCK)
   ON [M_部門].[企業CD] = TMP.[企業CD]
  AND [M_部門].[店舗CD] = TMP.[店舗CD]
  AND [M_部門].[部門CD] = TMP.[部門CD]
 LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
   ON [M_企業仕入先].[企業CD] = TMP.[企業CD]
  AND [M_企業仕入先].[仕入先CD] = TMP.[仕入先CD]
 LEFT JOIN [M_業者企業食材] WITH(NOLOCK)
   ON [M_業者企業食材].[企業CD] = TMP.[企業CD]
  AND [M_業者企業食材].[業者CD] = TMP.[仕入先CD]
  AND [M_業者企業食材].[業者食材CD] = TMP.[業者食材CD]
 LEFT JOIN (
    SELECT
         [企業CD]
        ,[仕入先CD]
        ,MAX([買掛締年月日]) AS 買掛締年月日
      FROM (
        SELECT [企業CD],[仕入先CD],[買掛締年月日] FROM [S_買掛仮締F] WITH(NOLOCK)
        UNION ALL
        SELECT [企業CD],[仕入先CD],[買掛締年月日] FROM [S_買掛締F] WITH(NOLOCK)
      ) AS 買掛締
     GROUP BY
         [企業CD]
        ,[仕入先CD]
 ) AS 買掛締MAX
   ON 買掛締MAX.[企業CD] = TMP.[企業CD]
  AND 買掛締MAX.[仕入先CD] = TMP.[仕入先CD]
 LEFT JOIN [M_企業食材] WITH(NOLOCK)
   ON [M_企業食材].[企業CD] = [M_業者企業食材].[企業CD]
  AND [M_企業食材].[企業食材CD] = [M_業者企業食材].[企業食材CD]
 LEFT JOIN [M_大分類] WITH(NOLOCK)
   ON [M_大分類].[企業CD] = [M_企業食材].[企業CD]
  AND [M_大分類].[大分類CD] = [M_企業食材].[大分類CD]
SQL;
        $aspitSession = $this->getAspitSession();
        $rowCount = 0;
        for ($addIndex = $addBefore; $addIndex < $addCount; $addIndex++) {
            //未削除のレコードを１行ずつ登録する
            $requestData += [
                'henpin_add_' . $addIndex       => '',
                'tenpoCode_add_' . $addIndex    => '',
                'bumonCode_add_' . $addIndex    => '',
                'shokuzaiCode_add_' . $addIndex => '',
                'shukkaAmount_add_' . $addIndex => '',
                'tanka_add_' . $addIndex        => '',
                'tenpoTanka_add_' . $addIndex   => '',
                'remarks_add_' . $addIndex      => '',
                'shiiresakiDeliveryPattern'     => '',
            ];
            if ($requestData['henpin_add_' . $addIndex] === '0') {
                //通常伝票追加の場合
                $stmt = $this->prepare($sql, 120);
                $stmt->bindStrValue('createDateTime', $temporaryDateTime);
                $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
                $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
                if ($requestData['eigyosho'] > '') {
                    $stmt->bindIntValue('eigyoshoCode', $requestData['eigyosho']);
                } else {
                    $stmt->bindIntValue('eigyoshoCode', $aspitSession->workBrcCode());
                }
                $stmt->bindIntValue('kigyoCode', $requestData['kigyo']);
                $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode_add_' . $addIndex]);
                if ($requestData['bumonCode_add_' . $addIndex]) {
                    $stmt->bindIntValue('bumonCode', $requestData['bumonCode_add_' . $addIndex]);
                } else {
                    $stmt->bindIntValue('bumonCode', 0);
                }
                $stmt->bindStrValue('shokuzaiCode', $requestData['shokuzaiCode_add_' . $addIndex]);
                $stmt->bindStrValue('nouhinDate', $requestData['targetDateFrom']);
                $stmt->bindDecValue('shukkaAmount', str_replace(',', '', $requestData['shukkaAmount_add_' . $addIndex]));
                $stmt->bindDecValue('tanka', str_replace(',', '', $requestData['tanka_add_' . $addIndex]));
                if ($requestData['tenpoTanka_add_' . $addIndex] === '') {
                    $stmt->bindBoolValue('useTenpo', false);
                    $stmt->bindDecValue('tenpoTanka', '0');
                } else {
                    $stmt->bindBoolValue('useTenpo', true);
                    $stmt->bindDecValue('tenpoTanka', str_replace(',', '', $requestData['tenpoTanka_add_' . $addIndex]));
                }
                $stmt->bindStrValue('remarks', $requestData['remarks_add_' . $addIndex]);
                $stmt->bindIntValue('addIndex', ($addIndex + 1));
                if ($this->notEmpty($requestData['shiiresakiDeliveryPattern'])) {
                    $stmt->bindIntValue('shiiresakiDeliveryPatternCode', $requestData['shiiresakiDeliveryPattern']);
                } else {
                    $stmt->bindIntValue('shiiresakiDeliveryPatternCode', 99999);
                }
                //登録処理
                $rowCount += $stmt->executeSql();
            }
        }
        if ($rowCount > 0) {
            //売価系項目・ロケーション系項目・仕分グループ系項目・配送ルート系項目…の登録
            $this->updateWorkForInsertWorkByCriteria($temporaryDateTime, $requestData);

            //SQL構築（$temporaryDateTime －＞$createDateTime ＆ 元仕入単価・元店舗仕入単価に本部マスタ単価・店舗マスタ単価を設定）
            $sql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [作成日時] = :createDateTime
,[元仕入単価] = [本部マスタ単価]
,[元店舗仕入単価] = [店舗マスタ単価]
,[店舗仕入単価] =
 CASE
 WHEN [店舗単価表示可否] = 1
 THEN [店舗仕入単価]
 WHEN (SELECT [FC区分] FROM [M_店舗] WHERE [M_店舗].[企業CD] = [WJ_食材別店舗別出荷入力].[企業CD] AND [M_店舗].[店舗CD] = [WJ_食材別店舗別出荷入力].[店舗CD]) = 0
 THEN [仕入単価]
 WHEN [店舗単価適用区分_本部単価連動用] = 2
 THEN [店舗マスタ単価]
 WHEN [VM単価の使用判断] = 1
 THEN dbo.fn_金額計算_小数端数処理(([仕入単価] * [UP率]) + [UP額], [端数桁数] + 1, [端数処理方法])
 WHEN [店舗単価適用区分_本部単価連動用] = 0
 THEN dbo.fn_金額計算_小数端数処理([仕入単価] * ( 1 + ([店舗売価_本部単価連動用] / 100)), 3, 1)
 WHEN [店舗単価適用区分_本部単価連動用] = 1
 THEN [仕入単価] + [店舗売価_本部単価連動用]
 END
,[店舗仕入金額] =
 ROUND
(CASE
 WHEN [店舗単価表示可否] = 1
 THEN [店舗仕入単価]
 WHEN (SELECT [FC区分] FROM [M_店舗] WHERE [M_店舗].[企業CD] = [WJ_食材別店舗別出荷入力].[企業CD] AND [M_店舗].[店舗CD] = [WJ_食材別店舗別出荷入力].[店舗CD]) = 0
 THEN [仕入単価]
 WHEN [店舗単価適用区分_本部単価連動用] = 2
 THEN [店舗マスタ単価]
 WHEN [VM単価の使用判断] = 1
 THEN dbo.fn_金額計算_小数端数処理(([仕入単価] * [UP率]) + [UP額], [端数桁数] + 1, [端数処理方法])
 WHEN [店舗単価適用区分_本部単価連動用] = 0
 THEN dbo.fn_金額計算_小数端数処理([仕入単価] * ( 1 + ([店舗売価_本部単価連動用] / 100)), 3, 1)
 WHEN [店舗単価適用区分_本部単価連動用] = 1
 THEN [仕入単価] + [店舗売価_本部単価連動用]
 END * [出荷数量], 0)
 WHERE [作成日時] = :temporaryDateTime
   AND [AspitID] = :aspitId
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('temporaryDateTime', $temporaryDateTime);
            $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
            //SQL実行
            $stmt->executeSql();
        }
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理（返品伝票行追加処理）。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param int    $addCount       行追加Count
     * @param int    $addBefore      前回行追加Count
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkByRequestData_addRowsHenpin(string $createDateTime, array $requestData, int $addCount, int $addBefore)
    {
        //SQL構築（返品伝票）
        $henpinSql = <<<SQL
INSERT INTO [WJ_食材別店舗別出荷入力] 
(
     [作成日時]
    ,[AspitID]
    ,[仕入先CD]
    ,[営業所CD]
    ,[企業CD]
    ,[企業名称]
    ,[新規区分]
    ,[伝票区分]
    ,[企業伝票番号]
    ,[行番号]
    ,[出荷確定区分]
    ,[店舗CD]
    ,[店舗名称]
    ,[部門CD]
    ,[部門名称]
    ,[発注日]
    ,[納品日]
    ,[売上日]
    ,[ピッキング日]
    ,[使用日]
    ,[返品元伝票番号]
    ,[返品元伝票行番号]
    ,[返品元年月]
    ,[企業食材CD]
    ,[業者食材CD]
    ,[業者食材名称]
    ,[規格]
    ,[発注数量]
    ,[出荷数量]
    ,[編集前出荷数量]
    ,[発注単位名称]
    ,[単価単位名称]
    ,[発注入数]
    ,[店舗仕入単価]
    ,[店舗仕入金額]
    ,[仕入単価]
    ,[仕入金額]
    ,[本部マスタ単価]
    ,[店舗マスタ単価]
    ,[店舗単価表示可否]
    ,[企業本部旧売価]
    ,[企業本部新売価]
    ,[業者本部旧売価]
    ,[業者本部新売価]
    ,[企業前回本部旧売価]
    ,[企業前回本部新売価]
    ,[業者前回本部旧売価]
    ,[業者前回本部新売価]
    ,[企業店舗旧単価適用区分]
    ,[企業店舗新単価適用区分]
    ,[業者店舗旧単価適用区分]
    ,[業者店舗新単価適用区分]
    ,[企業店舗旧売価]
    ,[企業店舗新売価]
    ,[業者店舗旧売価]
    ,[業者店舗新売価]
    ,[企業前回店舗旧売価]
    ,[企業前回店舗新売価]
    ,[業者前回店舗旧売価]
    ,[業者前回店舗新売価]
    ,[VM単価の使用判断]
    ,[UP率]
    ,[UP額]
    ,[端数処理方法]
    ,[端数桁数]
    ,[店舗売価_本部単価連動用]
    ,[店舗単価適用区分_本部単価連動用]
    ,[明細備考]
    ,[編集前明細備考]
    ,[摘要CD]
    ,[摘要名称]
    ,[摘要文言]
    ,[元店舗仕入単価]
    ,[元仕入単価]
    ,[消費税率]
    ,[消費税率区分]
    ,[消費税区分]
    ,[相場品区分]
    ,[伝票明細入力対象区分]
    ,[科目CD]
    ,[配送パターンCD]
    ,[大分類CD]
    ,[大分類名称]
    ,[ﾛｹｰｼｮﾝCD]
    ,[ﾛｹｰｼｮﾝ名称]
    ,[仕分ｸﾞﾙｰﾌﾟ営業所CD]
    ,[仕分ｸﾞﾙｰﾌﾟCD]
    ,[仕分ｸﾞﾙｰﾌﾟ名称]
    ,[配送ﾙｰﾄCD]
    ,[配送ﾙｰﾄ店舗表示順]
    ,[使用日利用区分]
    ,[使用日初期値]
    ,[検品フラグ]
    ,[明細出荷確定ﾌﾗｸﾞ]
    ,[伝票制御区分]
    ,[最終買掛締日]
    ,[更新フラグ]
) 
SELECT
     元レコード.[作成日時]
    ,元レコード.[AspitID]
    ,元レコード.[仕入先CD]
    ,元レコード.[営業所CD]
    ,元レコード.[企業CD]
    ,元レコード.[企業名称]
    ,1 AS 新規区分
    ,1 AS 伝票区分
    ,0 AS 企業伝票番号
    ,TMP.行番号
    ,1 AS 出荷確定区分
    ,元レコード.[店舗CD]
    ,元レコード.[店舗名称]
    ,元レコード.[部門CD]
    ,元レコード.[部門名称]
    ,'' AS 発注日
    ,元レコード.[納品日]
    ,元レコード.[売上日]
    ,'' AS ピッキング日
    ,元レコード.[使用日]
    ,元レコード.[企業伝票番号] AS 返品元伝票番号
    ,元レコード.[行番号] AS 返品元伝票行番号
    ,LEFT(元レコード.[売上日], 7) AS 返品元年月
    ,元レコード.[企業食材CD]
    ,元レコード.[業者食材CD]
    ,元レコード.[業者食材名称]
    ,元レコード.[規格]
    ,0 AS 発注数量
    ,TMP.[出荷数量]
    ,0 AS 編集前出荷数量
    ,元レコード.[発注単位名称]
    ,元レコード.[単価単位名称]
    ,元レコード.[発注入数]
    ,CASE
        WHEN TMP.店舗単価使用 = 1
        THEN TMP.[店舗仕入単価]
        WHEN (SELECT [FC区分] FROM [M_店舗] WHERE [M_店舗].[企業CD] = 元レコード.[企業CD] AND [M_店舗].[店舗CD] = 元レコード.[店舗CD]) = 0
        THEN TMP.[仕入単価]
        WHEN 元レコード.[店舗単価適用区分_本部単価連動用] = 2
        THEN 元レコード.[店舗マスタ単価]
        WHEN 元レコード.[VM単価の使用判断] = 1
        THEN dbo.fn_金額計算_小数端数処理((TMP.[仕入単価] * 元レコード.[UP率]) + 元レコード.[UP額], 元レコード.[端数桁数] + 1, 元レコード.[端数処理方法])
        WHEN 元レコード.[店舗単価適用区分_本部単価連動用] = 0
        THEN dbo.fn_金額計算_小数端数処理(TMP.[仕入単価] * ( 1 + (元レコード.[店舗売価_本部単価連動用] / 100)), 3, 1)
        WHEN 元レコード.[店舗単価適用区分_本部単価連動用] = 1
        THEN TMP.[仕入単価] + 元レコード.[店舗売価_本部単価連動用]
        END AS 店舗仕入単価
    ,ROUND((CASE
        WHEN TMP.店舗単価使用 = 1
        THEN TMP.[店舗仕入単価]
        WHEN (SELECT [FC区分] FROM [M_店舗] WHERE [M_店舗].[企業CD] = 元レコード.[企業CD] AND [M_店舗].[店舗CD] = 元レコード.[店舗CD]) = 0
        THEN TMP.[仕入単価]
        WHEN 元レコード.[店舗単価適用区分_本部単価連動用] = 2
        THEN 元レコード.[店舗マスタ単価]
        WHEN 元レコード.[VM単価の使用判断] = 1
        THEN dbo.fn_金額計算_小数端数処理((TMP.[仕入単価] * 元レコード.[UP率]) + 元レコード.[UP額], 元レコード.[端数桁数] + 1, 元レコード.[端数処理方法])
        WHEN 元レコード.[店舗単価適用区分_本部単価連動用] = 0
        THEN dbo.fn_金額計算_小数端数処理(TMP.[仕入単価] * ( 1 + (元レコード.[店舗売価_本部単価連動用] / 100)), 3, 1)
        WHEN 元レコード.[店舗単価適用区分_本部単価連動用] = 1
        THEN TMP.[仕入単価] + 元レコード.[店舗売価_本部単価連動用]
        END) * TMP.[出荷数量], 0) AS 店舗仕入金額
    ,TMP.[仕入単価]
    ,ROUND(TMP.[仕入単価] * TMP.[出荷数量], 0) AS 仕入金額
    ,元レコード.[本部マスタ単価]
    ,元レコード.[店舗マスタ単価]
    ,元レコード.[店舗単価表示可否]
    ,元レコード.[企業本部旧売価]
    ,元レコード.[企業本部新売価]
    ,元レコード.[業者本部旧売価]
    ,元レコード.[業者本部新売価]
    ,元レコード.[企業前回本部旧売価]
    ,元レコード.[企業前回本部新売価]
    ,元レコード.[業者前回本部旧売価]
    ,元レコード.[業者前回本部新売価]
    ,元レコード.[企業店舗旧単価適用区分]
    ,元レコード.[企業店舗新単価適用区分]
    ,元レコード.[業者店舗旧単価適用区分]
    ,元レコード.[業者店舗新単価適用区分]
    ,元レコード.[企業店舗旧売価]
    ,元レコード.[企業店舗新売価]
    ,元レコード.[業者店舗旧売価]
    ,元レコード.[業者店舗新売価]
    ,元レコード.[企業前回店舗旧売価]
    ,元レコード.[企業前回店舗新売価]
    ,元レコード.[業者前回店舗旧売価]
    ,元レコード.[業者前回店舗新売価]
    ,元レコード.[VM単価の使用判断]
    ,元レコード.[UP率]
    ,元レコード.[UP額]
    ,元レコード.[端数処理方法]
    ,元レコード.[端数桁数]
    ,元レコード.[店舗売価_本部単価連動用]
    ,元レコード.[店舗単価適用区分_本部単価連動用]
    ,TMP.[明細備考]
    ,'' AS 編集前明細備考
    ,0 AS [摘要CD]
    ,'' AS [摘要名称]
    ,'' AS [摘要文言]
    ,元レコード.[元店舗仕入単価]
    ,元レコード.[元仕入単価]
    ,元レコード.[消費税率]
    ,元レコード.[消費税率区分]
    ,元レコード.[消費税区分]
    ,元レコード.[相場品区分]
    ,元レコード.[伝票明細入力対象区分]
    ,元レコード.[科目CD]
    ,元レコード.[配送パターンCD]
    ,元レコード.[大分類CD]
    ,元レコード.[大分類名称]
    ,元レコード.[ﾛｹｰｼｮﾝCD]
    ,元レコード.[ﾛｹｰｼｮﾝ名称]
    ,元レコード.[仕分ｸﾞﾙｰﾌﾟ営業所CD]
    ,元レコード.[仕分ｸﾞﾙｰﾌﾟCD]
    ,元レコード.[仕分ｸﾞﾙｰﾌﾟ名称]
    ,元レコード.[配送ﾙｰﾄCD]
    ,元レコード.[配送ﾙｰﾄ店舗表示順]
    ,元レコード.[使用日利用区分]
    ,元レコード.[使用日初期値]
    ,0 AS 検品フラグ
    ,1 AS 明細出荷確定ﾌﾗｸﾞ
    ,元レコード.[伝票制御区分]
    ,元レコード.[最終買掛締日]
    ,CASE WHEN TMP.[出荷数量] = 0 THEN 0 ELSE 1 END AS 更新フラグ
 FROM [WJ_食材別店舗別出荷入力] AS 元レコード WITH(NOLOCK)
 CROSS JOIN (
SELECT
     CONVERT(numeric(10, 3), :shukkaAmount) AS 出荷数量
    ,CONVERT(numeric(9, 2), :tanka) AS 仕入単価
    ,:useTenpo AS 店舗単価使用
    ,CONVERT(numeric(9, 2), :tenpoTanka) AS 店舗仕入単価
    ,:remarks AS 明細備考
    ,:addIndex AS 行番号
) AS TMP
 LEFT JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
   ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [ワーク行番号] = :workRowNumber
SQL;
        //SQL構築（返品伝票行追加時用）
        $updateHenpinInsertSql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [返品追加有無] = 1
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [ワーク行番号] = :workRowNumber
SQL;

        $aspitId = $this->getAspitSession()->aspitId();
        for ($addIndex = $addBefore; $addIndex < $addCount; $addIndex++) {
            //未削除のレコードを１行ずつ登録する
            $requestData += [
                'henpin_add_' . $addIndex        => '',
                'workRowNumber_add_' . $addIndex => '',
                'shukkaAmount_add_' . $addIndex  => '',
                'tanka_add_' . $addIndex         => '',
                'tenpoTanka_add_' . $addIndex    => '',
                'remarks_add_' . $addIndex       => '',
            ];
            if ($requestData['henpin_add_' . $addIndex] === '1') {
                //返品伝票追加の場合
                $stmt = $this->prepare($henpinSql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $aspitId);
                $stmt->bindIntValue('workRowNumber', $requestData['workRowNumber_add_' . $addIndex]);
                $stmt->bindDecValue('shukkaAmount', str_replace(',', '', $requestData['shukkaAmount_add_' . $addIndex]));
                $stmt->bindDecValue('tanka', str_replace(',', '', $requestData['tanka_add_' . $addIndex]));
                if ($requestData['tenpoTanka_add_' . $addIndex] === '') {
                    $stmt->bindBoolValue('useTenpo', false);
                    $stmt->bindDecValue('tenpoTanka', '0');
                } else {
                    $stmt->bindBoolValue('useTenpo', true);
                    $stmt->bindDecValue('tenpoTanka', str_replace(',', '', $requestData['tenpoTanka_add_' . $addIndex]));
                }
                $stmt->bindStrValue('remarks', $requestData['remarks_add_' . $addIndex]);
                $stmt->bindIntValue('addIndex', ($addIndex + 1));
                //登録処理
                $stmt->executeSql();

                //返品伝票追加の場合、元レコードの[返品追加有無]も更新
                $stmt = $this->prepare($updateHenpinInsertSql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $aspitId);
                $stmt->bindIntValue('workRowNumber', $requestData['workRowNumber_add_' . $addIndex]);
                //更新処理
                $stmt->executeSql();
            }
        }
    }

    /**
     * 元の単価に戻す更新処理。
     *
     * 相場品の食材明細には、単価更新しない
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateToDefaultTanka(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [更新フラグ] = CASE
                WHEN [新規区分] = 1
                THEN 1
                WHEN [出荷確定区分] = 1
                THEN 1
                ELSE (CASE WHEN [出荷数量] = [編集前出荷数量] AND [明細備考] = [編集前明細備考] THEN 0 ELSE 1 END)
                END
,[仕入単価] = [元仕入単価]
,[仕入金額] = ROUND([元仕入単価] * [出荷数量], 0)
,[店舗仕入単価] = [元店舗仕入単価]
,[店舗仕入金額] = ROUND([元店舗仕入単価] * [出荷数量], 0)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [相場品区分] = 0
 AND ([出荷確定区分] <= 1
          OR
      ([出荷確定区分] = 2
           AND
       NOT(([伝票制御区分] = 1 OR [伝票制御区分] = 2) AND [発注日] > '')
           AND
       NOT(([伝票制御区分] = 2 OR [伝票制御区分] = 3) AND [検品フラグ] = 1)
      )
     )
 AND [ワーク行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * マスタ単価反映（全ページ）による更新処理。
     *
     * 相場品の食材明細には、マスタ単価反映しない
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateToMasterTanka(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [更新フラグ] = CASE
                WHEN [新規区分] = 1
                THEN 1
                WHEN [出荷確定区分] = 1
                THEN 1
                ELSE (CASE WHEN [店舗マスタ単価] = [元店舗仕入単価] AND [本部マスタ単価] = [元仕入単価] AND [出荷数量] = [編集前出荷数量] AND [明細備考] = [編集前明細備考] THEN 0 ELSE 1 END)
                END
,[仕入単価] = [本部マスタ単価]
,[仕入金額] = ROUND([本部マスタ単価] * [出荷数量], 0)
,[店舗仕入単価] = [店舗マスタ単価]
,[店舗仕入金額] = ROUND([店舗マスタ単価] * [出荷数量], 0)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [相場品区分] = 0
 AND ([出荷確定区分] <= 1
          OR
      ([出荷確定区分] = 2
           AND
       NOT(([伝票制御区分] = 1 OR [伝票制御区分] = 2) AND [発注日] > '')
           AND
       NOT(([伝票制御区分] = 2 OR [伝票制御区分] = 3) AND [検品フラグ] = 1)
      )
     )
 AND [ワーク行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * 明細備考更新（全ページ）による更新処理。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @param string $meisaiRemarks  明細備考
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRemarks(string $createDateTime, string $meisaiRemarks)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WJ_食材別店舗別出荷入力] SET
 [更新フラグ] = CASE
                WHEN [新規区分] = 1
                THEN 1
                WHEN [出荷確定区分] = 1
                THEN 1
                ELSE (CASE WHEN [店舗仕入単価] = [元店舗仕入単価] AND [仕入単価] = [元仕入単価] AND [出荷数量] = [編集前出荷数量] AND :meisaiRemarks_1 = [編集前明細備考] THEN 0 ELSE 1 END)
                END
,[明細備考] = :meisaiRemarks_2
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [伝票明細入力対象区分] > 0
 AND ([出荷確定区分] <= 1
          OR
      ([出荷確定区分] = 2
           AND
       NOT(([伝票制御区分] = 1 OR [伝票制御区分] = 2) AND [発注日] > '')
           AND
       NOT(([伝票制御区分] = 2 OR [伝票制御区分] = 3) AND [検品フラグ] = 1)
      )
     )
 AND [ワーク行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('meisaiRemarks_1', $meisaiRemarks);
        $stmt->bindStrValue('meisaiRemarks_2', $meisaiRemarks);
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [WJ_食材別店舗別出荷入力]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @param array      $criteria       検索条件（画面からのリクエストデータ）
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, array $criteria, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WJ_食材別店舗別出荷入力] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [ワーク行番号] > 0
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

        //行削除があるため、指定ページに飛べない場合を考慮
        while ($pagingData->page > 1) {
            if ($pagingData->rowNumberFrom() > $pagingData->total) {
                $pagingData->page--;
            } else {
                break;
            }
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [仕入先CD]
,[営業所CD]
,[企業CD]
,[企業名称]
,[新規区分]
,[伝票区分]
,[企業伝票番号]
,[行番号]
,[出荷確定区分]
,[店舗CD]
,[店舗名称]
,[部門CD]
,[部門名称]
,[発注日]
,[納品日]
,[売上日]
,[ピッキング日]
,[使用日]
,[返品追加有無]
,[返品元伝票番号]
,[返品元伝票行番号]
,[返品元年月]
,[企業食材CD]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[発注数量]
,[出荷数量]
,[発注単位名称]
,[単価単位名称]
,[発注入数]
,[店舗仕入単価]
,[店舗仕入金額]
,[仕入単価]
,[仕入金額]
,[本部マスタ単価]
,[店舗マスタ単価]
,[店舗単価表示可否]
,[企業本部旧売価]
,[企業本部新売価]
,[業者本部旧売価]
,[業者本部新売価]
,[企業前回本部旧売価]
,[企業前回本部新売価]
,[業者前回本部旧売価]
,[業者前回本部新売価]
,[企業店舗旧単価適用区分]
,[企業店舗新単価適用区分]
,[業者店舗旧単価適用区分]
,[業者店舗新単価適用区分]
,[企業店舗旧売価]
,[企業店舗新売価]
,[業者店舗旧売価]
,[業者店舗新売価]
,[企業前回店舗旧売価]
,[企業前回店舗新売価]
,[業者前回店舗旧売価]
,[業者前回店舗新売価]
,[VM単価の使用判断]
,[UP率]
,[UP額]
,[端数処理方法]
,[端数桁数]
,[店舗売価_本部単価連動用]
,[店舗単価適用区分_本部単価連動用]
,[明細備考]
,[摘要CD]
,[摘要名称]
,[摘要文言]
,[元店舗仕入単価]
,[元仕入単価]
,[消費税率]
,[消費税率区分]
,[消費税区分]
,[相場品区分]
,[伝票明細入力対象区分]
,[大分類CD]
,[大分類名称]
,[ﾛｹｰｼｮﾝCD]
,[ﾛｹｰｼｮﾝ名称]
,([仕分ｸﾞﾙｰﾌﾟ営業所CD] * 10000) + [仕分ｸﾞﾙｰﾌﾟCD] AS [仕分ｸﾞﾙｰﾌﾟ識別KEY]
,[仕分ｸﾞﾙｰﾌﾟ営業所CD]
,[仕分ｸﾞﾙｰﾌﾟCD]
,[仕分ｸﾞﾙｰﾌﾟ名称]
,[配送ﾙｰﾄCD]
,[配送ﾙｰﾄ店舗表示順]
,[使用日利用区分]
,[使用日初期値]
,[検品フラグ]
,[明細出荷確定ﾌﾗｸﾞ]
,[伝票制御区分]
,[最終買掛締日]
,[更新フラグ]
,[ワーク行番号]
 FROM [WJ_食材別店舗別出荷入力] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [ワーク行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [ワーク行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        $categorizeGroupDataList = Tjf210Define::getCategorizeGroupDataList($criteria);
        $beforeList = array_reduce($categorizeGroupDataList, function ($carry, $categorizeGroupData) {
            $carry[$categorizeGroupData['key']] = '';
            return $carry;
        }, []);
        foreach ($data as &$row) {
            $row['店舗部門名称'] = $row['店舗名称'] . ($row['部門名称'] > '' ? ' （' . $row['部門名称'] . '）' : '');
            $row['区分'] = ($row['伝票区分'] === '1') ? '返品' : '';
            if ($row['店舗単価表示可否']) {
                $row['マスタ単価差異'] = ($row['仕入単価'] === $row['本部マスタ単価'] && $row['店舗仕入単価'] === $row['店舗マスタ単価']) ? '' : '有';
            } else {
                $row['マスタ単価差異'] = ($row['仕入単価'] === $row['本部マスタ単価']) ? '' : '有';
            }
            //・カテゴライズグループ項目の追加
            $first = false;
            foreach ($categorizeGroupDataList as $categorizeGroupData) {
                if (!$first) {
                    if ($beforeList[$categorizeGroupData['key']] != $row[$categorizeGroupData['key']]) {
                        //キーブレーク
                        $first = true;
                    }
                }
                $row += [
                    "group{$categorizeGroupData['index']}_first" => $first,
                    "group{$categorizeGroupData['index']}_type"  => $categorizeGroupData['type'],
                    "group{$categorizeGroupData['index']}_code"  => $row[$categorizeGroupData['code']],
                    "group{$categorizeGroupData['index']}_name"  => $row[$categorizeGroupData['name']],
                ];
                $beforeList[$categorizeGroupData['key']] = $row[$categorizeGroupData['key']];
            }
        }
        $pagingData->data = $data;

        return $pagingData;
    }
    //endregion

    //region 明細ヘッダ情報取得用のメソッド群
    /**
     * 明細ヘッダ情報取得処理。
     *
     * @param string $createDateTime  [WJ_食材別店舗別出荷入力].[作成日時]
     * @param array  $criteria        検索条件（画面からのリクエストデータ）
     * @param bool   $enableAddMeisai 明細追加可否（明細追加用食材情報の追加判断用）
     * @return array 明細ヘッダ情報（'企業'・'日付指定'・'受注数合計'・'出荷数合計'・'部門有無'及び、オプションで食材等情報）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMeisaiHeaderData(string $createDateTime, array $criteria, bool $enableAddMeisai): array
    {
        $meisaiHeaderData = [];
        $meisaiHeaderData['企業'] = $criteria['kigyo'];
        $meisaiHeaderData['企業'] .= ' ' . $this->selectKigyoAbbr($criteria['kigyo']);
        switch ($criteria['dateKubun']) {
            case Tjf210Define::DATE_KUBUN_JUCHU:
                $meisaiHeaderData['日付指定'] = '受注日';
                break;
            case Tjf210Define::DATE_KUBUN_NOUHIN:
                $meisaiHeaderData['日付指定'] = '納品日';
                break;
            case Tjf210Define::DATE_KUBUN_PICKING:
                $meisaiHeaderData['日付指定'] = 'ピッキング日';
                break;
        }
        $meisaiHeaderData['日付指定'] .= '  ';
        switch ($criteria['dateMethod']) {
            case CodeMethod::VALUE:
                $meisaiHeaderData['日付指定'] .= $criteria['targetDateFrom'];
                $meisaiHeaderData['日付指定'] .= '（' . DateTimeUtility::getWeekdayAbbr(date_create($criteria['targetDateFrom'])) . '）';
                break;
            case CodeMethod::RANGE:
                $meisaiHeaderData['日付指定'] .= $criteria['targetDateFrom'];
                $meisaiHeaderData['日付指定'] .= '（' . DateTimeUtility::getWeekdayAbbr(date_create($criteria['targetDateFrom'])) . '）';
                $meisaiHeaderData['日付指定'] .= ' ～ ';
                $meisaiHeaderData['日付指定'] .= $criteria['targetDateTo'];
                $meisaiHeaderData['日付指定'] .= '（' . DateTimeUtility::getWeekdayAbbr(date_create($criteria['targetDateTo'])) . '）';
                break;
        }
        $meisaiHeaderData['明細追加可否'] = $this->selectEnableAddMeisai($criteria);
        if ($criteria['shiiresakiShokuzai'] > '') {
            //受注数合計、出荷数合計、受注単位、出荷単位の取得
            $meisaiHeaderData += $this->selectAmountList($createDateTime);
        }
        $meisaiHeaderData['部門有無'] = $this->selectExistBumon($criteria['kigyo'], $criteria['tenpo'], $criteria['targetDateFrom']);
        $meisaiHeaderData['店舗単価表示有無'] = $this->selectExistTenpoTanka($criteria);
        if ($enableAddMeisai) {
            $meisaiHeaderData += $this->selectTenpoBumonNameForAddMeisai($criteria);
        }

        return $meisaiHeaderData;
    }

    /**
     * 企業略称の取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @return string 企業略称
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectKigyoAbbr(string $kigyoCode): string
    {
        $sql = 'SELECT [企業略称] FROM [M_企業] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * 明細追加可否を取得する。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return bool 明細追加可否
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectEnableAddMeisai(array $criteria): bool
    {
        if (!Tjf210Define::enableAddMeisai($criteria)) {
            //納品日単日指定でない場合、明細追加不可
            return false;
        }

        $sql = 'SELECT * FROM [M_企業仕入先] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [仕入先CD] = :shiiresakiCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        if (!$stmt->selectExistData()) {
            //[M_企業仕入先]が存在しない場合、明細追加不可
            return false;
        }

        $sql = 'SELECT TOP 1 * FROM [S_買掛締F] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [仕入先CD] = :shiiresakiCode AND [買掛締年月日] >= :nouhinDate';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('nouhinDate', $criteria['targetDateFrom']);
        if ($stmt->selectExistData()) {
            //買掛締済の場合、明細追加不可
            return false;
        }

        $sql = 'SELECT TOP 1 * FROM [S_買掛仮締F] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [仕入先CD] = :shiiresakiCode AND [買掛締年月日] >= :nouhinDate';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('nouhinDate', $criteria['targetDateFrom']);
        if ($stmt->selectExistData()) {
            //買掛仮締済の場合、明細追加不可
            return false;
        }
        if ($criteria['tenpo'] && $criteria['shiiresakiShokuzai']) {
            $tenpoUsableShokuzaiSubQuery = $this->getTenpoUsableShokuzaiSubQuery($criteria['kigyo'], $criteria['tenpo'], [
                'kigyo'      => true,
                'shiiresaki' => true,
            ]);
            $sql = /** @lang text */
                <<<SQL
SELECT TOP 1 * FROM ({$tenpoUsableShokuzaiSubQuery}) AS 店舗使用食材
 WHERE 店舗使用食材.企業CD = :kigyoCode
 AND 店舗使用食材.店舗CD = :tenpoCode
 AND 店舗使用食材.仕入先CD = :shiiresakiCode
 AND 店舗使用食材.業者食材CD = :shokuzaiCode
 AND 店舗使用食材.開始日 <= :nouhinDate_1
 AND 店舗使用食材.終了日 > :nouhinDate_2
 AND ISNULL(店舗使用食材.[取扱開始日], '0000/00/00') <= :nouhinDate_3
 AND ISNULL(店舗使用食材.[取扱終了日], '9999/99/99') >= :nouhinDate_4
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);
            $stmt->bindIntValue('tenpoCode', $criteria['tenpo']);
            $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
            $stmt->bindStrValue('shokuzaiCode', $criteria['shiiresakiShokuzai']);
            $stmt->bindStrValue('nouhinDate_1', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nouhinDate_2', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nouhinDate_3', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nouhinDate_4', $criteria['targetDateFrom']);
            if (!$stmt->selectExistData()) {
                //指定店舗で指定食材を使用不可の場合、明細追加不可
                return false;
            }
        }

        //ＯＫ！
        return true;
    }

    /**
     * 受注数合計・出荷数合計の取得処理。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @return array 受注数合計・出荷数合計
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectAmountList(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 SUM(CASE WHEN [伝票区分] = 1 THEN -1 ELSE 1 END * [発注数量]) AS 受注数合計
,SUM(CASE WHEN [伝票区分] = 1 THEN -1 ELSE 1 END * [出荷数量]) AS 出荷数合計
,MAX([発注単位名称]) AS 受注単位
,MAX([単価単位名称]) AS 出荷単位
 FROM [WJ_食材別店舗別出荷入力] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント  受注単位、出荷単位
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return ['受注数合計' => 0, '出荷数合計' => 0, '受注単位' => '', '出荷単位' => ''];
        }
    }


    /**
     * 店舗単価表示有無の取得処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return bool 店舗単価表示有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectExistTenpoTanka(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM 
(SELECT
 CASE WHEN [M_企業仕入先].[店舗仕入単価設定区分] = 1
 THEN 0
 ELSE (CASE WHEN [M_店舗].[FC区分] = 1 THEN 1 ELSE 0 END)
 END AS 店舗単価表示可否
 FROM [M_企業仕入先] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_企業仕入先].[企業CD]
 WHERE [M_企業仕入先].[企業CD] = :kigyoCode
 AND [M_企業仕入先].[仕入先CD] = :shiiresakiCode
 AND '店舗CD条件'
) AS TMP
 WHERE TMP.店舗単価表示可否 = 1
SQL;
        if ($criteria['tenpo'] > 0) {
            $replace = 'AND [M_店舗].[店舗CD] = :tenpoCode';
        } else {
            $replace = 'AND EXISTS (SELECT * FROM (' . $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', []) . ') AS 抽出店舗 WHERE 抽出店舗.企業CD = [M_店舗].[企業CD] AND 抽出店舗.店舗CD = [M_店舗].[店舗CD])';
        }
        $sql = str_replace("AND '店舗CD条件'", $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        if ($criteria['tenpo'] > 0) {
            $stmt->bindIntValue('tenpoCode', $criteria['tenpo']);
        } else {
            $this->bindSelectedTenpoValue($stmt, $criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        }
        return $stmt->selectExistData();
    }

    /**
     * 明細追加用店舗部門名称の取得処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array 明細追加用店舗部門名称
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectTenpoBumonNameForAddMeisai(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_店舗].[店舗名称]
,ISNULL([M_部門].[部門名称], '') AS 部門名称
 FROM [M_店舗] WITH(NOLOCK)
 LEFT JOIN [M_部門] WITH(NOLOCK)
 ON [M_部門].[企業CD] = [M_店舗].[企業CD]
 AND [M_部門].[店舗CD] = [M_店舗].[店舗CD]
 AND [M_部門].[部門CD] = :bumonCode
 WHERE [M_店舗].[企業CD] = :kigyoCode
 AND [M_店舗].[店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);
        $stmt->bindIntValue('tenpoCode', $criteria['tenpo']);
        $stmt->bindIntValue('bumonCode', $criteria['bumon']);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
        }
        return [
            '店舗名称' => '',
            '部門名称' => '',
        ];
    }

    /**
     * 明細グループヘッダ用食材名称の取得処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array 明細グループヘッダ用食材名称
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShokuzaiNameForGroupHeader(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [業者食材CD]
,[業者食材名称]
 FROM [M_業者企業食材] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
  AND [業者CD] = :shiiresakiCode
  AND [業者食材CD] = :shokuzaiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('shokuzaiCode', $criteria['shiiresakiShokuzai']);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
        }
        return [
            '業者食材CD' => $criteria['shiiresakiShokuzai'],
            '業者食材名称' => '（食材マスタ情報が存在しません）',
        ];

    }
    //endregion

    //region 明細追加用食材情報取得用のメソッド
    /**
     * 明細追加用食材情報の取得処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array 明細追加用食材情報（※JS返却用のキー名）
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectShokuzaiInfoForAddMeisai(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 店舗使用食材.業者食材CD AS shokuzaiCode
,店舗使用食材.業者食材名称 AS shokuzaiName
,店舗使用食材.発注入数 AS irisu
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 店舗使用食材.発注単位) AS hacchuUnitName
,(SELECT [単位名称] FROM [M_単位] WITH(NOLOCK) WHERE [M_単位].[単位CD] = 店舗使用食材.単価単位) AS tankaUnitName
,店舗使用食材.相場品区分 AS soubahinKubun
,店舗使用食材.伝票明細入力対象区分 AS denpyoMeisaiInputTargetKubun
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 本部売価_店舗毎
 ELSE 店舗使用食材.本部売価
 END AS honbuTanka
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗売価_店舗毎
 ELSE 店舗使用食材.店舗売価
 END AS tenpoTanka
,CASE WHEN [M_企業仕入先].[店舗仕入単価設定区分] = 1
 THEN 0
 ELSE (CASE WHEN 店舗使用食材.[FC区分] = 1 THEN 1 ELSE 0 END)
 END AS enabledTenpoTanka
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.本部旧売価_店舗毎
 ELSE 店舗使用食材.本部旧売価
 END AS honbuBaikaOldKigyo
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.本部新売価_店舗毎
 ELSE 店舗使用食材.本部新売価
 END AS honbuBaikaNewKigyo
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者本部旧売価_店舗毎
 ELSE 店舗使用食材.業者本部旧売価
 END AS honbuBaikaOldGyosha
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者本部新売価_店舗毎
 ELSE 店舗使用食材.業者本部新売価
 END AS honbuBaikaNewGyosha
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.前回本部旧売価_店舗毎
 ELSE 店舗使用食材.前回本部旧売価
 END AS honbuBaikaOldKigyoBefore
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.前回本部新売価_店舗毎
 ELSE 店舗使用食材.前回本部新売価
 END AS honbuBaikaNewKigyoBefore
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者前回本部旧売価_店舗毎
 ELSE 店舗使用食材.業者前回本部旧売価
 END AS honbuBaikaOldGyoshaBefore
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者前回本部新売価_店舗毎
 ELSE 店舗使用食材.業者前回本部新売価
 END AS honbuBaikaNewGyoshaBefore
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.店舗旧単価適用区分_店舗毎
 ELSE 店舗使用食材.店舗旧単価適用区分
 END AS tenpoTankaKubunOldKigyo
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.店舗新単価適用区分_店舗毎
 ELSE 店舗使用食材.店舗新単価適用区分
 END AS tenpoTankaKubunNewKigyo
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者店舗旧単価適用区分_店舗毎
 ELSE 店舗使用食材.業者店舗旧単価適用区分
 END AS tenpoTankaKubunOldGyosha
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者店舗新単価適用区分_店舗毎
 ELSE 店舗使用食材.業者店舗新単価適用区分
 END AS tenpoTankaKubunNewGyosha
,店舗使用食材.元店舗旧売価 AS tenpoBaikaOldKigyo
,店舗使用食材.元店舗新売価 AS tenpoBaikaNewKigyo
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者店舗旧売価_店舗毎
 ELSE 店舗使用食材.業者店舗旧売価
 END AS tenpoBaikaOldGyosha
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者店舗新売価_店舗毎
 ELSE 店舗使用食材.業者店舗新売価
 END AS tenpoBaikaNewGyosha
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.前回店舗旧売価_店舗毎
 ELSE 店舗使用食材.前回店舗旧売価
 END AS tenpoBaikaOldKigyoBefore
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.前回店舗新売価_店舗毎
 ELSE 店舗使用食材.前回店舗新売価
 END AS tenpoBaikaNewKigyoBefore
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者前回店舗旧売価_店舗毎
 ELSE 店舗使用食材.業者前回店舗旧売価
 END AS tenpoBaikaOldGyoshaBefore
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN 店舗使用食材.業者前回店舗新売価_店舗毎
 ELSE 店舗使用食材.業者前回店舗新売価
 END AS tenpoBaikaNewGyoshaBefore
,店舗使用食材.VM単価の使用判断 AS useVmTanka
,ISNULL(店舗使用食材.UP率, 0) AS upRate
,ISNULL(店舗使用食材.UP額, 0) AS upKingaku
,CASE 店舗使用食材.端数処理区分
 WHEN 1 THEN 0
 WHEN 2 THEN 1
 WHEN 3 THEN 2
 ELSE 1
 END AS hasuMethod
,CASE 店舗使用食材.端数桁数
 WHEN 1 THEN 0
 WHEN 2 THEN 1
 WHEN 3 THEN 2
 ELSE 2
 END AS hasuDigit
,CASE WHEN ISNULL(店舗使用食材.新単価開始日, '9999/99/99') > :date_3
 THEN 店舗使用食材.元店舗旧売価
 ELSE 店舗使用食材.元店舗新売価
 END AS tenpoBaikaForCalculate
,CASE WHEN 店舗使用食材.店舗毎単価使用区分 = 1 AND ISNULL(店舗使用食材.適用開始日_店舗毎, '') <> ''
 AND 店舗使用食材.適用開始日_店舗毎 <= 基準日.基準日 AND 基準日.基準日 <= 店舗使用食材.適用終了日_店舗毎
 THEN CASE WHEN 店舗使用食材.新単価開始日_店舗毎 <= :date_4
   THEN 店舗使用食材.店舗新単価適用区分_店舗毎
   ELSE 店舗使用食材.店舗旧単価適用区分_店舗毎
   END
 ELSE CASE WHEN 店舗使用食材.新単価開始日_店舗毎 <= :date_5
   THEN 店舗使用食材.店舗新単価適用区分
   ELSE 店舗使用食材.店舗旧単価適用区分
   END
 END AS tenpoTankaKubunForCalculate
 FROM (SELECT 0 AS 企業CD,0 AS 店舗CD,'' AS 開始日,'' AS 終了日,0 AS FC区分,0 AS 仕入先CD,'' AS 業者食材CD,0 AS 業者食材名称,0 AS 発注入数,0 AS 発注単位,0 AS 単価単位,0 AS 相場品区分,0 AS 伝票明細入力対象区分,'' AS 新単価開始日,0 AS 本部旧売価,0 AS 本部新売価,0 AS 業者本部旧売価,0 AS 業者本部新売価,0 AS 前回本部旧売価,0 AS 前回本部新売価,0 AS 業者前回本部旧売価,0 AS 業者前回本部新売価,0 AS 店舗旧単価適用区分,0 AS 店舗新単価適用区分,0 AS 業者店舗旧単価適用区分,0 AS 業者店舗新単価適用区分,0 AS 元店舗旧売価,0 AS 元店舗新売価,0 AS 業者店舗旧売価,0 AS 業者店舗新売価,0 AS 前回店舗旧売価,0 AS 前回店舗新売価,0 AS 業者前回店舗旧売価,0 AS 業者前回店舗新売価,0 AS VM単価の使用判断,0 AS UP率,0 AS UP額,0 AS 端数処理区分,0 AS 端数桁数,0 AS 本部売価,0 AS 店舗売価) AS 店舗使用食材
 LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
   ON [M_企業仕入先].[企業CD] = 店舗使用食材.企業CD
  AND [M_企業仕入先].[仕入先CD] = 店舗使用食材.仕入先CD
 CROSS JOIN (SELECT :date_6 AS 基準日) AS 基準日
 WHERE 店舗使用食材.企業CD = :kigyoCode
   AND 店舗使用食材.店舗CD = :tenpoCode
   AND 店舗使用食材.仕入先CD = :shiiresakiCode
   AND 店舗使用食材.業者食材CD = :shokuzaiCode
   AND 店舗使用食材.開始日 <= :date_1
   AND 店舗使用食材.終了日 > :date_2

SQL;
        //店舗使用食材サブクエリ
        $search = "SELECT 0 AS 企業CD,0 AS 店舗CD,'' AS 開始日,'' AS 終了日,0 AS FC区分,0 AS 仕入先CD,'' AS 業者食材CD,0 AS 業者食材名称,0 AS 発注入数,0 AS 発注単位,0 AS 単価単位,0 AS 相場品区分,0 AS 伝票明細入力対象区分,'' AS 新単価開始日,0 AS 本部旧売価,0 AS 本部新売価,0 AS 業者本部旧売価,0 AS 業者本部新売価,0 AS 前回本部旧売価,0 AS 前回本部新売価,0 AS 業者前回本部旧売価,0 AS 業者前回本部新売価,0 AS 店舗旧単価適用区分,0 AS 店舗新単価適用区分,0 AS 業者店舗旧単価適用区分,0 AS 業者店舗新単価適用区分,0 AS 元店舗旧売価,0 AS 元店舗新売価,0 AS 業者店舗旧売価,0 AS 業者店舗新売価,0 AS 前回店舗旧売価,0 AS 前回店舗新売価,0 AS 業者前回店舗旧売価,0 AS 業者前回店舗新売価,0 AS VM単価の使用判断,0 AS UP率,0 AS UP額,0 AS 端数処理区分,0 AS 端数桁数,0 AS 本部売価,0 AS 店舗売価";
        $option = [
            'kigyo'      => true,
            'shiiresaki' => true,
            'baika'      => true,
            'perTenpo'   => true,
        ];
        $tenpoUsableShokuzaiSubQuery = $this->getTenpoUsableShokuzaiSubQuery($criteria['kigyoCode'], $criteria['tenpoCode'], $option);
        $sql = str_replace($search, $tenpoUsableShokuzaiSubQuery, $sql);
        $existsList = $this->getExistsList($criteria['kigyoCode'], $criteria['tenpoCode'], $option);
        $sql = str_replace($search, $tenpoUsableShokuzaiSubQuery, $sql);
        $sql = str_replace('本部売価_店舗毎', $this->getHonbuBaikaPerTenpo($existsList, '店舗使用食材'), $sql);
        $sql = str_replace('店舗売価_店舗毎', $this->getTenpoBaikaPerTenpo($existsList, '店舗使用食材'), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('shokuzaiCode', $criteria['shokuzaiCode']);
        $stmt->bindStrValue('date_1', $criteria['targetDate']);
        $stmt->bindStrValue('date_2', $criteria['targetDate']);
        $stmt->bindStrValue('date_3', $criteria['targetDate']);
        $stmt->bindStrValue('date_4', $criteria['targetDate']);
        $stmt->bindStrValue('date_5', $criteria['targetDate']);
        $stmt->bindStrValue('date_6', $criteria['targetDate']);
        return $stmt->selectFirstRow();
    }
    //endregion

    //region kickExeUpdate ＆ waitUpdateメソッドでの利用メソッド
    /**
     * [L_バッチ実行経過ログF] への登録処理。
     *
     * @param string $createDateTime [WJ_食材別店舗別出荷入力].[作成日時]
     * @param string $programId      プログラムID
     * @return string [L_バッチ実行経過ログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBatchProgressLog(string $createDateTime, string $programId)
    {
        $dao = new LBatchProgressLogDao($this->info);
        $shoriId = $dao->insertBatchProgressLog($createDateTime, $programId);
        return $shoriId;
    }

    /**
     * [L_バッチ実行経過ログF] の削除処理。
     *
     * バッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_バッチ実行経過ログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteBatchProgressLog(string $shoriId): int
    {
        $dao = new LBatchProgressLogDao($this->info);
        return $dao->deleteBatchProgressLog($shoriId);
    }

    /**
     * [L_バッチ実行経過ログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * バッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_バッチ実行経過ログF].[処理ID]
     * @return int 更新行数
     */
    public function updateBatchProgressLogStatus_ProcessingToFailed(string $shoriId)
    {
        $dao = new LBatchProgressLogDao($this->info);
        return $dao->updateBatchProgressLogStatus_ProcessingToFailed($shoriId);
    }

    /**
     * [L_バッチ実行経過ログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_バッチ実行経過ログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBatchProgressStatus($shoriId): string
    {
        $dao = new LBatchProgressLogDao($this->info);
        return $dao->selectBatchProgressStatus($shoriId);
    }
    //endregion

    //region loadHistoryLayerメソッド用のメソッド
    /**
     *
     * [L_バッチ実行経過ログF] の取得処理。
     *
     * @param string $fcmode     FCMode
     * @param int    $limitCount 抽出件数
     * @return array [L_バッチ実行経過ログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBatchProgressHistory(string $fcmode, int $limitCount): array
    {
        $dao = new LBatchProgressLogDao($this->info);
        return $dao->selectListOfBatchProgressLog($fcmode, $this->programId, $limitCount);
    }

    /**
     * [L_バッチ実行経過ログF] の取得処理（エラーファイルパスの取得）。
     *
     * @param string $shoriId 処理ID
     * @param string $fcmode  FCMode
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectBatchProgressErrorFileInfo(string $shoriId, string $fcmode): array
    {
        $dao = new LBatchProgressLogDao($this->info);
        $list = $dao->selectFilePaths($shoriId, $fcmode, $this->programId);
        $filePath = $list['エラーファイルパス'];
        $execDateTime = date_create_immutable($list['実行日時'])->format('YmdHis');
        $fileName = "食材別店舗別出荷入力_{$execDateTime}.csv";
        return [$fileName, $filePath];
    }

    //endregion

    //region 店舗部門選択レイヤ用のメソッド
    /**
     * 部門有無の取得処理。
     *
     * @param string $kigyoCode     企業CD
     * @param string $tenpoCode     店舗CD
     * @param string $bumonBaseDate 部門基点日（検索部指定日付(FROM)）
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistBumon(string $kigyoCode, string $tenpoCode, string $bumonBaseDate)
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_部門] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        if ($tenpoCode) {
            $sql .= ' AND [店舗CD] = :tenpoCode';
        }
        $sql .= ' AND [M_部門].[終了日付] >= :bumonBaseDate';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        if ($tenpoCode) {
            $stmt->bindStrValue('tenpoCode', $tenpoCode);
        }
        $stmt->bindStrValue('bumonBaseDate', $bumonBaseDate);
        //レコード有無取得
        return $stmt->selectExistData();
    }

    /**
     * 部門選択レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件（画面からのリクエストデータ）
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageData_Bumon(array $criteria, PagingItem $pagingData): PagingItem
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'bumonCodeFrom' => 0,
            'bumonCodeTo'   => 9999,
            'bumonName'     => '',
            'kigyoCode'     => 0,
            'tenpoCode'     => 0,
        ];

        //条件の詳細確認
        //・コード（From・To）
        $criteria['bumonCodeFrom'] = ctype_digit($criteria['bumonCodeFrom']) ? (int)$criteria['bumonCodeFrom'] : 0;
        $criteria['bumonCodeTo'] = ctype_digit($criteria['bumonCodeTo']) ? (int)$criteria['bumonCodeTo'] : 9999;

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_部門].[部門CD]
,[M_部門].[部門名称]
  FROM [M_部門] WITH(NOLOCK)
 WHERE [M_部門].[企業CD] = :kigyoCode
   AND [M_部門].[店舗CD] = :tenpoCode
   AND [M_部門].[部門CD] BETWEEN :bumonCodeFrom AND :bumonCodeTo
   AND [M_部門].[終了日付] >= :bumonBaseDate
SQL;
        if ($criteria['bumonName'] !== '') {
            $sql .= '   AND [M_部門].[部門名称] LIKE :bumonNameLike';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        $stmt->bindIntValue('bumonCodeFrom', $criteria['bumonCodeFrom']);
        $stmt->bindIntValue('bumonCodeTo', $criteria['bumonCodeTo']);
        $stmt->bindStrValue('bumonBaseDate', $criteria['targetDateFrom']);
        if ($criteria['bumonName'] !== '') {
            $bumonNameLike = $this->formatToFuzzySearch($criteria['bumonName']);
            $stmt->bindStrValue('bumonNameLike', $bumonNameLike);
        }

        //ページ制御取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * 店舗部門選択レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件（画面からのリクエストデータ）
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageData_TenpoBumon(array $criteria, PagingItem $pagingData): PagingItem
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'tenpoCodeFrom' => 0,
            'tenpoCodeTo'   => 9999,
            'tenpoName'     => '',
            'bumonCodeFrom' => 0,
            'bumonCodeTo'   => 9999,
            'bumonName'     => '',
            'kigyoCode'     => 0,
            'shokuzaiCode'  => '',
            'eigyoshoCode'  => '',
        ];
        $aspitSession = $this->getAspitSession();

        $criteria['shiiresakiCode'] = $aspitSession->workComCode();
        $option = [];
        if ($criteria['eigyoshoCode'] > '') {
            $option['eigyoshoCode'] = $criteria['eigyoshoCode'];
        } else {
            $criteria['eigyoshoCode'] = $aspitSession->workBrcCode();
        }

        //条件の詳細確認
        //・コード（From・To）
        $criteria['tenpoCodeFrom'] = ctype_digit($criteria['tenpoCodeFrom']) ? (int)$criteria['tenpoCodeFrom'] : 0;
        $criteria['tenpoCodeTo'] = ctype_digit($criteria['tenpoCodeTo']) ? (int)$criteria['tenpoCodeTo'] : 9999;
        $criteria['bumonCodeFrom'] = ctype_digit($criteria['bumonCodeFrom']) ? (int)$criteria['bumonCodeFrom'] : 0;
        $criteria['bumonCodeTo'] = ctype_digit($criteria['bumonCodeTo']) ? (int)$criteria['bumonCodeTo'] : 9999;

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
,[M_部門].[部門CD]
,[M_部門].[部門名称]
  FROM [M_店舗] WITH(NOLOCK)
  LEFT JOIN [M_部門] WITH(NOLOCK)
    ON [M_部門].[企業CD] = [M_店舗].[企業CD]
   AND [M_部門].[店舗CD] = [M_店舗].[店舗CD]
   AND [M_部門].[終了日付] >= :bumonBaseDate
 WHERE EXISTS (SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 店舗サブクエリ WHERE 店舗サブクエリ.[企業CD] = [M_店舗].[企業CD] AND 店舗サブクエリ.[店舗CD] = [M_店舗].[店舗CD])
   AND [M_店舗].[企業CD] = :kigyoCode
   AND [M_店舗].[店舗CD] BETWEEN :tenpoCodeFrom AND :tenpoCodeTo
SQL;
        $search = "(SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 店舗サブクエリ";
        $replace = '(' . $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option) . ') AS 店舗サブクエリ';
        $sql = str_replace($search, $replace, $sql);
        if ($criteria['tenpoName'] !== '') {
            $sql .= '   AND [M_店舗].[店舗名称] LIKE :tenpoNameLike';
        }
        if ($criteria['bumonCodeFrom'] > 0 || $criteria['bumonCodeTo'] < 9999) {
            $sql .= '   AND [M_部門].[部門CD] BETWEEN :bumonCodeFrom AND :bumonCodeTo';
        }
        if ($criteria['bumonName'] !== '') {
            $sql .= '   AND [M_部門].[部門名称] LIKE :bumonNameLike';
        }
        if ($criteria['shokuzaiCode'] !== '') {
            $tenpoUsableShokuzaiSubQuery = $this->getTenpoUsableShokuzaiSubQuery($criteria['kigyoCode'], '0', [
                'kigyo'      => true,
                'shiiresaki' => true,
            ]);
            $sql .= <<<PARTS
 AND EXISTS 
(SELECT * FROM ({$tenpoUsableShokuzaiSubQuery}) AS 店舗使用食材
 WHERE 店舗使用食材.企業CD = [M_店舗].[企業CD]
 AND 店舗使用食材.店舗CD = [M_店舗].[店舗CD]
 AND 店舗使用食材.仕入先CD = :shiiresakiCode
 AND 店舗使用食材.業者食材CD = :shokuzaiCode
 AND 店舗使用食材.開始日 <= :nouhinDate_1
 AND 店舗使用食材.終了日 > :nouhinDate_2
 AND ISNULL(店舗使用食材.[取扱開始日], '0000/00/00') <= :nouhinDate_3
 AND ISNULL(店舗使用食材.[取扱終了日], '9999/99/99') >= :nouhinDate_4
)
PARTS;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $criteria['shiiresakiCode'], $criteria['eigyoshoCode']);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('tenpoCodeFrom', $criteria['tenpoCodeFrom']);
        $stmt->bindIntValue('tenpoCodeTo', $criteria['tenpoCodeTo']);
        $stmt->bindStrValue('bumonBaseDate', $criteria['targetDateFrom']);
        if ($criteria['tenpoName'] !== '') {
            $tenpoNameLike = $this->formatToFuzzySearch($criteria['tenpoName']);
            $stmt->bindStrValue('tenpoNameLike', $tenpoNameLike);
        }
        if ($criteria['bumonCodeFrom'] > 0 || $criteria['bumonCodeTo'] < 9999) {
            $stmt->bindIntValue('bumonCodeFrom', $criteria['bumonCodeFrom']);
            $stmt->bindIntValue('bumonCodeTo', $criteria['bumonCodeTo']);
        }
        if ($criteria['bumonName'] !== '') {
            $bumonNameLike = $this->formatToFuzzySearch($criteria['bumonName']);
            $stmt->bindStrValue('bumonNameLike', $bumonNameLike);
        }
        if ($criteria['shokuzaiCode'] !== '') {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
            $stmt->bindStrValue('shokuzaiCode', $criteria['shokuzaiCode']);
            $stmt->bindStrValue('nouhinDate_1', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nouhinDate_2', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nouhinDate_3', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nouhinDate_4', $criteria['targetDateFrom']);
        }

        //ページ制御取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * 店舗選択レイヤ用リストデータ取得処理。
     *
     * @param array      $criteria   検索条件（画面からのリクエストデータ）
     * @param PagingItem $pagingData ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageData_Tenpo(array $criteria, PagingItem $pagingData): PagingItem
    {
        //条件のデフォルト値をマージ
        $criteria += [
            'tenpoCodeFrom' => 0,
            'tenpoCodeTo'   => 9999,
            'tenpoName'     => '',
            'kigyoCode'     => 0,
            'shokuzaiCode'  => '',
            'eigyoshoCode'  => '',
        ];
        $aspitSession = $this->getAspitSession();

        $criteria['shiiresakiCode'] = $aspitSession->workComCode();
        $option = [];
        if ($criteria['eigyoshoCode'] > '') {
            $option['eigyoshoCode'] = $criteria['eigyoshoCode'];
        } else {
            $criteria['eigyoshoCode'] = $aspitSession->workBrcCode();
        }

        //条件の詳細確認
        //・コード（From・To）
        $criteria['tenpoCodeFrom'] = ctype_digit($criteria['tenpoCodeFrom']) ? (int)$criteria['tenpoCodeFrom'] : 0;
        $criteria['tenpoCodeTo'] = ctype_digit($criteria['tenpoCodeTo']) ? (int)$criteria['tenpoCodeTo'] : 9999;

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_店舗].[店舗CD]
,[M_店舗].[店舗名称]
  FROM [M_店舗] WITH(NOLOCK)
 WHERE EXISTS (SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 店舗サブクエリ WHERE 店舗サブクエリ.[企業CD] = [M_店舗].[企業CD] AND 店舗サブクエリ.[店舗CD] = [M_店舗].[店舗CD])
   AND [M_店舗].[企業CD] = :kigyoCode
   AND [M_店舗].[店舗CD] BETWEEN :tenpoCodeFrom AND :tenpoCodeTo
SQL;
        $search = "(SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 店舗サブクエリ";
        $replace = '(' . $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', $option) . ') AS 店舗サブクエリ';
        $sql = str_replace($search, $replace, $sql);
        if ($criteria['tenpoName'] !== '') {
            $sql .= '   AND [M_店舗].[店舗名称] LIKE :tenpoNameLike';
        }
        if ($criteria['shokuzaiCode'] !== '') {
            $tenpoUsableShokuzaiSubQuery = $this->getTenpoUsableShokuzaiSubQuery($criteria['kigyoCode'], '0', [
                'kigyo'      => true,
                'shiiresaki' => true,
            ]);
            $sql .= <<<PARTS
 AND EXISTS 
(SELECT * FROM ({$tenpoUsableShokuzaiSubQuery}) AS 店舗使用食材
 WHERE 店舗使用食材.企業CD = [M_店舗].[企業CD]
 AND 店舗使用食材.店舗CD = [M_店舗].[店舗CD]
 AND 店舗使用食材.仕入先CD = :shiiresakiCode
 AND 店舗使用食材.業者食材CD = :shokuzaiCode
 AND 店舗使用食材.開始日 <= :nouhinDate_1
 AND 店舗使用食材.終了日 > :nouhinDate_2
 AND ISNULL(店舗使用食材.[取扱開始日], '0000/00/00') <= :nouhinDate_3
 AND ISNULL(店舗使用食材.[取扱終了日], '9999/99/99') >= :nouhinDate_4
)
PARTS;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $criteria['shiiresakiCode'], $criteria['eigyoshoCode']);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('tenpoCodeFrom', $criteria['tenpoCodeFrom']);
        $stmt->bindIntValue('tenpoCodeTo', $criteria['tenpoCodeTo']);
        if ($criteria['tenpoName'] !== '') {
            $tenpoNameLike = $this->formatToFuzzySearch($criteria['tenpoName']);
            $stmt->bindStrValue('tenpoNameLike', $tenpoNameLike);
        }
        if ($criteria['shokuzaiCode'] !== '') {
            $stmt->bindIntValue('shiiresakiCode', $aspitSession->workComCode());
            $stmt->bindStrValue('shokuzaiCode', $criteria['shokuzaiCode']);
            $stmt->bindStrValue('nouhinDate_1', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nouhinDate_2', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nouhinDate_3', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nouhinDate_4', $criteria['targetDateFrom']);
        }

        //ページ制御取得
        return $stmt->selectPageData($pagingData);
    }
    //endregion
}
