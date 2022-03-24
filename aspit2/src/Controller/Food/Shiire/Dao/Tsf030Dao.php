<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\DenpyoKubun;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Shiire\Item\Tsf030Define;
use App\Controller\Food\Shiire\Tsf030Controller;


/**
 * 「未検品一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成 by 村井
 * @version  Rev 22.3.24  No.318 レスポンス改善対応（s-1144） by 鈴木
 */
class Tsf030Dao extends BaseAspitFoodDao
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

    //region indexでの利用を想定したメソッド群

    /**
     * 設定リストの取得処理。
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException
     */
    public function selectSettingList(): array
    {
        $aspitSession = $this->getAspitSession();

        // 摘要区分使用可否チェック、備考区分使用可否チェック
        $settingList = $this->selectSummaryAndRemarksKubun();

        // データ出力ボタンの表示可否チェック
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $settingList['パターンCD'] = $this->selectShiireResultsDownloadPatternCode();
        } else {
            $settingList['パターンCD'] = '';
        }
        $settingList['データ出力ボタン表示可否'] = $settingList['パターンCD'] !== '';

        // ソフメリ使用フラグを取得、自動検索フラグを取得
        $settingList += $this->selectHacchuControlFlag();
        if ($aspitSession->workUserType() === UserType::TENPO) {
            // 店舗ユーザの場合は常に自動検索フラグON
            $settingList['自動検索フラグ'] = true;
        }
        if ($aspitSession->isSmartphone()) {
            // スマートフォン版画面はソフメリ対応無しのため強制的にフラグOFF
            $settingList['ソフメリ使用フラグ'] = false;
            // スマートフォン版画面は常に自動検索フラグOFF
            $settingList['自動検索フラグ'] = false;
        }

        $settingList['最大表示件数'] = Tsf030Controller::MEISAI_MAX_COUNT;

        return $settingList;
    }

    /**
     * 摘要区分使用可否チェック、備考区分使用可否チェック
     *
     * @return array 摘要区分、備考区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSummaryAndRemarksKubun(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  MAX([摘要区分]) AS 摘要区分
 ,MAX([備考区分]) AS 備考区分
FROM [M_摘要管理] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                '摘要区分' => '0',
                '備考区分' => '0'
            ];
        }
    }

    /**
     * データ出力ボタンの表示可否チェック
     *
     * @return string M_仕入実績DLﾊﾟﾀｰﾝCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectShiireResultsDownloadPatternCode(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [M_仕入実績DLﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD]
FROM [M_仕入実績DLﾊﾟﾀｰﾝ] WITH(NOLOCK)
  LEFT JOIN [M_仕入実績DLﾊﾟﾀｰﾝ定期出力設定] WITH(NOLOCK)
    ON [M_仕入実績DLﾊﾟﾀｰﾝ].[ﾊﾟﾀｰﾝCD] = [M_仕入実績DLﾊﾟﾀｰﾝ定期出力設定].[ﾊﾟﾀｰﾝCD]
WHERE [M_仕入実績DLﾊﾟﾀｰﾝ].[企業CD] = :kigyoCode
   AND [M_仕入実績DLﾊﾟﾀｰﾝ].[機能区分] = 0
   AND [M_仕入実績DLﾊﾟﾀｰﾝ].[DL対象] = 0
   AND [M_仕入実績DLﾊﾟﾀｰﾝ定期出力設定].[未検品一覧表示ﾌﾗｸﾞ] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * ソフメリ使用フラグ、自動検索フラグを取得
     *
     * @return array ソフメリ使用フラグ、自動検索フラグ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectHacchuControlFlag(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [ｿﾌﾒﾘ使用ﾌﾗｸﾞ]
 ,[未検品一覧機能制御_本部ユーザ自動検索フラグ]
FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            $result = $stmt->selectFirstRow();
            return [
                'ソフメリ使用フラグ' => $result['ｿﾌﾒﾘ使用ﾌﾗｸﾞ'] === '1',
                '自動検索フラグ'   => $result['未検品一覧機能制御_本部ユーザ自動検索フラグ'] === '1'
            ];
        } catch (AspitNoRecordException $e) {
            return [
                'ソフメリ使用フラグ' => false,
                '自動検索フラグ'   => true
            ];
        }
    }

    //endregion

    //region loadMeisaiでの利用を想定したメソッド群

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitRecordLimitOverException
     */
    public function insertWorkTable_normal(string $createDateTime, array $criteria): int
    {
        //INSERT後のオーバーフローチェック要否
        $overflowCheck_afterInsert = ($criteria['hacchuDifference'] === ExistsFilter::ALL);

        //事前削除
        $this->deleteWorkTable_normal($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria_normal($createDateTime, $criteria, $overflowCheck_afterInsert);
        // ワークデータ件数の上限オーバーチェック
        if ($overflowCheck_afterInsert) {
            if ($rowCount > Tsf030Controller::MEISAI_MAX_COUNT) {
                throw new AspitRecordLimitOverException(Tsf030Controller::MEISAI_MAX_COUNT);
            }
        }
        // 発注差異フラグの更新
        $this->updateHacchuDifferenceFlag_normal($createDateTime, $criteria);
        // ワークデータ削除（発注差異による絞込み）
        if ($criteria['hacchuDifference'] !== ExistsFilter::ALL) {
            $rowCount = $this->deleteHacchuDifferenceFlag_normal($createDateTime, $criteria);
            // ワークデータ件数の上限オーバーチェック
            if ($rowCount > Tsf030Controller::MEISAI_MAX_COUNT) {
                throw new AspitRecordLimitOverException(Tsf030Controller::MEISAI_MAX_COUNT);
            }
        }
        // マスタを元にワーク項目を更新
        $this->updateWorkByMaster_normal($createDateTime);
        // 在庫コントロール情報の取得
        $zaikoControl = $this->selectZaikoControl();
        // 在庫締フラグの更新
        if ($this->notEmpty($zaikoControl)) {
            $this->updateZaikoShimeFlag_normal($createDateTime, $zaikoControl);
        }
        //明細表示行番号の更新
        $this->updateWorkRowNumber_normal($createDateTime);

        return $rowCount;
    }

    /**
     * ワークテーブル登録処理（ソフメリ使用時）。
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitRecordLimitOverException
     */
    public function insertWorkTable_useSoftMerit(string $createDateTime, array $criteria): int
    {
        //INSERT後のオーバーフローチェック要否
        $overflowCheck_afterInsert = (($criteria['displayMethod'] === Tsf030Define::DISPLAY_METHOD_MEISAI)
            && ($criteria['hacchuDifference'] === ExistsFilter::ALL));

        //事前削除
        $this->deleteWorkTable_useSoftMerit($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria_useSoftMerit($createDateTime, $criteria, $overflowCheck_afterInsert);
        // ワークデータ件数の上限オーバーチェック
        if ($overflowCheck_afterInsert) {
            if ($rowCount > Tsf030Controller::MEISAI_MAX_COUNT) {
                throw new AspitRecordLimitOverException(Tsf030Controller::MEISAI_MAX_COUNT);
            }
        }
        // 発注差異フラグの更新
        $this->updateHacchuDifferenceFlag_useSoftMerit($createDateTime, $criteria);
        // ワークデータ削除（発注差異による絞込み）
        if ($criteria['hacchuDifference'] !== ExistsFilter::ALL) {
            $rowCount = $this->deleteHacchuDifferenceFlag_useSoftMerit($createDateTime, $criteria);
            // ワークデータ件数の上限オーバーチェック
            if ($criteria['displayMethod'] === Tsf030Define::DISPLAY_METHOD_MEISAI) {
                if ($rowCount > Tsf030Controller::MEISAI_MAX_COUNT) {
                    throw new AspitRecordLimitOverException(Tsf030Controller::MEISAI_MAX_COUNT);
                }
            }
        }

        // マスタを元にワーク項目を更新
        $this->updateWorkByMaster_useSoftMerit($createDateTime, $criteria);
        // 在庫コントロール情報の取得
        $zaikoControl = $this->selectZaikoControl();
        // 在庫締フラグの更新
        if ($this->notEmpty($zaikoControl)) {
            $this->updateZaikoShimeFlag_useSoftMerit($createDateTime, $zaikoControl);
        }
        // 明細行数の更新
        $this->updateWorkSummaryColumns_useSoftMerit($createDateTime);
        //明細表示行番号の更新
        if ($criteria['displayMethod'] === Tsf030Define::DISPLAY_METHOD_HACCHU_NOUHIN_NO) {
            $this->updateWorkRowNumber_hacchuNouhinNo($createDateTime);
        } else {
            $this->updateWorkRowNumber_meisai($createDateTime);
        }

        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable_normal(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WTS_未検品一覧]
 WHERE [dbo].[WTS_未検品一覧].[作成日時] = :createDateTime
 AND [dbo].[WTS_未検品一覧].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブル事前削除（ソフメリ使用時）
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable_useSoftMerit(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WTS_未検品一覧_ｻﾌﾞ]
 WHERE [dbo].[WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime
 AND [dbo].[WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime            [作成日時]
     * @param array  $criteria                  検索条件（画面からのリクエストデータ）
     * @param bool   $overflowCheck_afterInsert INSERT後のオーバーフローチェック要否
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria_normal(string $createDateTime, array $criteria, bool $overflowCheck_afterInsert): int
    {
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $denpyoKingaku = '[店舗伝票合計金額]';
            $denpyoUchizeiTax = '[店舗伝票内税消費税金額]';
            $denpyoSotozeiTax = '[店舗伝票外税消費税金額]';
        } else {
            $denpyoKingaku = '[伝票合計金額]';
            $denpyoUchizeiTax = '[伝票内税消費税金額]';
            $denpyoSotozeiTax = '[伝票外税消費税金額]';
        }
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTS_未検品一覧]
  ([作成日時]
  ,[AspitID]
  ,[企業CD]
  ,[仕入日]
  ,[店舗CD]
  ,[部門CD]
  ,[科目CD]
  ,[仕入先CD]
  ,[仕入先名]
  ,[伝票番号]
  ,[発注日]
  ,[出荷確定ﾌﾗｸﾞ]
  ,[買掛締ﾌﾗｸﾞ]
  ,[在庫締ﾌﾗｸﾞ]
  ,[伝票制御区分]
  ,[備考]
  ,[発注差異ﾌﾗｸﾞ]
  ,[伝票区分]
  ,[発注金額_税抜]
  ,[発注金額_内税込]
  ,[発注金額_税込]
  ,[検品ﾌﾗｸﾞ]
  ,[仕入先伝票番号]
  ,[摘要設定]
  ,[伝票起票]
  ,[配送ﾊﾟﾀｰﾝ名]
  ,[精算仕入日]
) 
SELECT TOP (1000)
  :createDateTime AS [作成日時]
 ,:aspitId AS [AspitID]
 ,[S_入出荷予定伝票HF].[企業CD]
 ,[S_入出荷予定伝票HF].[仕入日]
 ,[S_入出荷予定伝票HF].[店舗CD]
 ,[S_入出荷予定伝票HF].[部門CD]
 ,[S_入出荷予定伝票HF].[科目CD]
 ,[S_入出荷予定伝票HF].[仕入先CD]
 ,[M_企業仕入先].[仕入先略称]
 ,[S_入出荷予定伝票HF].[企業伝票番号]
 ,[S_入出荷予定伝票HF].[発注日]
 ,CASE WHEN [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
       THEN 
            CASE WHEN
                CASE WHEN [M_仕入先営業所].[営業所CD] IS NULL
                      THEN [M_仕入先].[発注区分]
                      ELSE  [M_仕入先営業所].[発注区分] 
                      END >= 3
                  THEN 1
                  ELSE 0
                  END
       ELSE 1
      END AS [出荷確定ﾌﾗｸﾞ]
 ,CASE WHEN ([買掛締F].[年月日] < [S_入出荷予定伝票HF].[精算仕入日] or [買掛締F].[年月日] IS NULL)
       THEN 0
	   ELSE 1
	   END AS [買掛締ﾌﾗｸﾞ]
 ,0 AS [在庫締ﾌﾗｸﾞ]
 ,CASE WHEN [M_企業仕入先].[検品制御区分] = 1 AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
       THEN 1
       WHEN [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
       THEN 0
       WHEN [M_企業仕入先].[伝票制御区分] <= 1
       THEN 0
       WHEN NOT EXISTS (SELECT * FROM [M_企業仕入先] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode_00 AND [伝票制御区分] IN (2, 3))
       THEN 0
       WHEN [S_入出荷予定伝票HF].[伝票合計金額] + [S_入出荷予定伝票HF].[伝票外税消費税金額]
             = 
            [S_売上伝票HF].[伝票合計金額] + [S_売上伝票HF].[伝票外税消費税金額]
           AND
            CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_入出荷予定伝票HF].[精算仕入日], 2)
                 THEN LEFT([S_入出荷予定伝票HF].[精算仕入日], 7)
                 ELSE LEFT(CONVERT(VARCHAR, DATEADD(MONTH, 1, [S_入出荷予定伝票HF].[精算仕入日]), 111), 7)
            END 
             =
            CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_売上伝票HF].[売上日], 2)
                 THEN LEFT([S_売上伝票HF].[売上日], 7)
                 ELSE LEFT(CONVERT(VARCHAR, DATEADD(MONTH, 1, [S_売上伝票HF].[売上日]), 111), 7)
            END
       THEN 0
       ELSE 2
  END AS [伝票制御区分]
 ,[S_売上伝票HF].[備考]
 ,0 AS [発注差異ﾌﾗｸﾞ]
 ,[S_入出荷予定伝票HF].[伝票区分]
 ,CASE WHEN [S_入出荷予定伝票HF].[精算仕入日] >= LEFT(dbo.fn_GetGetsudoHanni2(LEFT(:reducedTaxRateStartMonth, 7), [M_企業仕入先].[締日], 1), 10) 
       THEN CASE [S_入出荷予定伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * ([S_入出荷予定伝票HF].{$denpyoKingaku} - [S_入出荷予定伝票ｻﾌﾞHF].{$denpyoUchizeiTax})
       ELSE null
       END  AS [発注金額_税抜]
 ,CASE WHEN [S_入出荷予定伝票HF].[精算仕入日] < LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度], [M_企業仕入先].[締日], 1), 10)
       THEN CASE [S_入出荷予定伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * [S_入出荷予定伝票HF].{$denpyoKingaku}
       ELSE null
       END AS [発注金額_内税込]
 ,CASE [S_入出荷予定伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * ([S_入出荷予定伝票HF].{$denpyoKingaku} + [S_入出荷予定伝票HF].{$denpyoSotozeiTax}) AS [発注金額_税込]     
 ,[S_入出荷予定伝票HF].[検品ﾌﾗｸﾞ]
 ,[S_入出荷予定伝票HF].[仕入先伝票番号]
 ,[S_入出荷予定伝票HF].[摘要設定]
 ,CASE WHEN ISNULL([S_入出荷予定伝票HF].[発注日], '') = ''
       THEN '新規'
       ELSE '発注'
       END AS [伝票起票]
 ,CASE WHEN [S_入出荷予定伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = 0
       THEN '基本配送'
       ELSE ISNULL([M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称], '')
       END AS [配送ﾊﾟﾀｰﾝ名称]
 ,[S_入出荷予定伝票HF].[精算仕入日]
FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
LEFT JOIN (
    SELECT
      [買掛締年月日] AS [年月日]
     ,[企業CD]
     ,[仕入先CD] 
    FROM [VK_買掛制御日]
    WHERE [企業CD] = :kigyoCode_01
  ) AS [買掛締F]
  ON [S_入出荷予定伝票HF].[企業CD] = [買掛締F].[企業CD]
 AND [S_入出荷予定伝票HF].[仕入先CD] = [買掛締F].[仕入先CD]
LEFT JOIN [M_仕入先] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[仕入先CD] = [M_仕入先].[仕入先CD] 
LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[仕入先CD] = [M_仕入先営業所].[仕入先CD] 
 AND [S_入出荷予定伝票HF].[仕入先営業所CD] = [M_仕入先営業所].[営業所CD]
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [M_企業仕入先].[企業CD]
 AND [S_入出荷予定伝票HF].[仕入先CD] = [M_企業仕入先].[仕入先CD] 
LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [S_売上伝票HF].[企業CD] 
 AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号] 
LEFT JOIN [S_入出荷予定伝票ｻﾌﾞHF] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [S_入出荷予定伝票ｻﾌﾞHF].[企業CD] 
 AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号] 
LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] 
 AND [S_入出荷予定伝票HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] 
 AND [S_入出荷予定伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] 
LEFT JOIN [M_店舗] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [M_店舗].[企業CD] 
 AND [S_入出荷予定伝票HF].[店舗CD] = [M_店舗].[店舗CD]

WHERE [S_入出荷予定伝票HF].[企業CD] = :kigyoCode_02
  AND [S_入出荷予定伝票HF].[検品ﾌﾗｸﾞ] = 0

SQL;

        $parameterInfoList = new ParameterInfoList();

        // ワークデータ件数の上限オーバーチェックのタイミングが【INSERT後】の場合、SELECT TOP 上限件数+1　とし、必要以上の件数登録を行わない
        if ($overflowCheck_afterInsert) {
            $limitCount = Tsf030Controller::MEISAI_MAX_COUNT + 1;
            $search = 'SELECT TOP (1000)';
            $replace = "SELECT TOP ({$limitCount})";
            $sql = str_replace($search, $replace, $sql);
        } else {
            $search = 'SELECT TOP (1000)';
            $replace = 'SELECT ';
            $sql = str_replace($search, $replace, $sql);
        }

        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('kigyoCode_00', $aspitSession->workComCode());
        $parameterInfoList->addStrValue('kigyoCode_01', $aspitSession->workComCode());
        $parameterInfoList->addStrValue('kigyoCode_02', $aspitSession->workComCode());
        $parameterInfoList->addStrValue('reducedTaxRateStartMonth', $this->selectReducedTaxRateStartDate());

        // 検索条件、クエリ実施
        return $this->insertWorkByCriteria_commonLogic($sql, $parameterInfoList, $criteria);
    }

    /**
     * ワークテーブル登録処理（ソフメリ使用時）。
     *
     * @param string $createDateTime            [作成日時]
     * @param array  $criteria                  検索条件（画面からのリクエストデータ）
     * @param bool   $overflowCheck_afterInsert INSERT後のオーバーフローチェック要否
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria_useSoftMerit(string $createDateTime, array $criteria, bool $overflowCheck_afterInsert): int
    {
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $tanka = '[店舗仕入単価]';
            $tankaExcludeTax = '[店舗税抜単価]';
            $tankaTax = '[店舗単価消費税]';
            $shiireKingaku = '[店舗仕入金額]';
        } else {
            $tanka = '[仕入単価]';
            $tankaExcludeTax = '[税抜単価]';
            $tankaTax = '[単価消費税]';
            $shiireKingaku = '[仕入金額]';
        }
        $isMeisai_displayMethod = (int)($criteria['displayMethod'] === Tsf030Define::DISPLAY_METHOD_MEISAI);
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTS_未検品一覧_ｻﾌﾞ] 
  ([作成日時]
  ,[AspitID]
  ,[企業CD]
  ,[仕入日]
  ,[店舗CD]
  ,[部門CD]
  ,[仕入先CD]
  ,[仕入先名]
  ,[伝票番号]
  ,[発注日]
  ,[出荷確定ﾌﾗｸﾞ]
  ,[買掛締ﾌﾗｸﾞ]
  ,[在庫締ﾌﾗｸﾞ]
  ,[伝票制御区分]
  ,[備考]
  ,[発注差異ﾌﾗｸﾞ]
  ,[伝票区分]
  ,[行番号]
  ,[発注書兼納品書番号]
  ,[明細行数]
  ,[合計金額_税抜]
  ,[合計金額_内税込]
  ,[合計金額_税込]
  ,[店舗合計金額_税抜]
  ,[店舗合計金額_内税込]
  ,[店舗合計金額_税込]
  ,[企業食材名称]
  ,[単価単位]
  ,[単価単位名称]
  ,[入数]
  ,[発注単位]
  ,[発注単位名称]
  ,[ﾒｰｶｰ]
  ,[仕入数量_変更前]
  ,[取扱終了ﾌﾗｸﾞ]
  ,[検品指定ﾌﾗｸﾞ]
  ,[検品ﾌﾗｸﾞ_ｻﾌﾞMF]
  ,[企業食材CD]
  ,[仕入数量]
  ,[仕入単価]
  ,[仕入金額]
  ,[店舗仕入単価]
  ,[店舗仕入金額]
  ,[発注数量]
  ,[提供時間CD]
  ,[実施日]
  ,[食種名]
  ,[料理名]
  ,[摘要]
  ,[合計端数処理区分]
  ,[合計端数桁数]
  ,[消費税端数処理区分]
  ,[消費税端数桁数]
  ,[消費税区分]
  ,[出荷明細備考]
  ,[消費税率区分]
) 
SELECT TOP (1000)
  :createDateTime AS [作成日時]
 ,:aspitId AS [AspitID]
 ,[S_入出荷予定伝票HF].[企業CD]
 ,[S_入出荷予定伝票HF].[仕入日]
 ,[S_入出荷予定伝票HF].[店舗CD]
 ,[S_入出荷予定伝票HF].[部門CD]
 ,[S_入出荷予定伝票HF].[仕入先CD]
 ,[M_企業仕入先].[仕入先略称]
 ,[S_入出荷予定伝票HF].[企業伝票番号]
 ,[S_入出荷予定伝票HF].[発注日]
 ,CASE WHEN [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
       THEN 
            CASE WHEN
                CASE WHEN [M_仕入先営業所].[営業所CD] IS NULL
                      THEN [M_仕入先].[発注区分]
                      ELSE  [M_仕入先営業所].[発注区分] 
                      END >= 3
                  THEN 1
                  ELSE 0
                  END
       ELSE 1
      END AS [出荷確定ﾌﾗｸﾞ]
 ,CASE WHEN ([買掛締F].[年月日] < [S_入出荷予定伝票HF].[精算仕入日] or [買掛締F].[年月日] IS NULL)
       THEN 0
	   ELSE 1
	   END AS [買掛締ﾌﾗｸﾞ]
 ,0 AS [在庫締ﾌﾗｸﾞ]
 ,CASE WHEN [M_企業仕入先].[検品制御区分] = 1 AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
      THEN 1
      WHEN [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
      THEN 0
      WHEN [M_企業仕入先].[伝票制御区分] <= 1
      THEN 0
      WHEN NOT EXISTS (SELECT * FROM [M_企業仕入先] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode_00 AND [伝票制御区分] IN (2, 3))
      THEN 0
      WHEN [S_入出荷予定伝票HF].[伝票合計金額] + [S_入出荷予定伝票HF].[伝票外税消費税金額]
          = 
           [S_売上伝票HF].[伝票合計金額] + [S_売上伝票HF].[伝票外税消費税金額]
          AND
           CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_入出荷予定伝票HF].[精算仕入日], 2)
                THEN LEFT([S_入出荷予定伝票HF].[精算仕入日], 7)
                ELSE LEFT(CONVERT(VARCHAR, DATEADD(MONTH, 1, [S_入出荷予定伝票HF].[精算仕入日]), 111), 7)
           END 
            =
           CASE WHEN [M_企業仕入先].[締日] >= RIGHT([S_売上伝票HF].[売上日], 2)
                THEN LEFT([S_売上伝票HF].[売上日], 7)
                ELSE LEFT(CONVERT(VARCHAR, DATEADD(MONTH, 1, [S_売上伝票HF].[売上日]), 111), 7)
           END
      THEN 0
      ELSE 2
  END AS [伝票制御区分]
 ,[S_売上伝票HF].[備考]
 ,0 AS [発注差異ﾌﾗｸﾞ]
 ,[S_入出荷予定伝票HF].[伝票区分]
 ,[S_入出荷予定伝票MF].[行番号]
 ,ISNULL([S_入出荷予定伝票ｻﾌﾞMF].[発注書兼納品書番号], 0) AS [発注書兼納品書番号]
 ,0 AS [明細行数]
 ,CASE WHEN {$isMeisai_displayMethod} <> 1
       THEN CASE WHEN [S_入出荷予定伝票HF].[精算仕入日] >= LEFT(dbo.fn_GetGetsudoHanni2(LEFT(:reducedTaxRateStartMonth_01, 7), [M_企業仕入先].[締日], 1), 10) 
                 THEN CASE [S_入出荷予定伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * 
                      CASE WHEN [S_入出荷予定伝票MF].[消費税区分] = 1 
                           THEN dbo.fn_金額計算_整数端数処理([S_入出荷予定伝票MF].{$tankaExcludeTax} * [S_入出荷予定伝票MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
                           ELSE [S_入出荷予定伝票MF].{$shiireKingaku}
                           END
                 ELSE null
                 END
       ELSE null
       END AS [合計金額_税抜]
 ,CASE WHEN {$isMeisai_displayMethod} <> 1 
       THEN CASE WHEN [S_入出荷予定伝票HF].[精算仕入日] < LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度], [M_企業仕入先].[締日], 1), 10) 
                 THEN CASE [S_入出荷予定伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * [S_入出荷予定伝票MF].{$shiireKingaku}
                 ELSE null
                 END
       ELSE CASE [S_入出荷予定伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * [S_入出荷予定伝票MF].{$shiireKingaku}
       END AS [合計金額_内税込]
 ,CASE WHEN {$isMeisai_displayMethod} <> 1
       THEN CASE [S_入出荷予定伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * 
                  CASE WHEN [S_入出荷予定伝票MF].[消費税区分] = 0 
                       THEN dbo.fn_金額計算_整数端数処理(([S_入出荷予定伝票MF].{$tanka} + [S_入出荷予定伝票MF].{$tankaTax}) * [S_入出荷予定伝票MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
                       ELSE [S_入出荷予定伝票MF].{$shiireKingaku}
                       END
       ELSE null
       END AS [合計金額_税込]
 ,CASE WHEN {$isMeisai_displayMethod} <> 1
       THEN CASE WHEN [S_入出荷予定伝票HF].[精算仕入日] >= LEFT(dbo.fn_GetGetsudoHanni2(LEFT(:reducedTaxRateStartMonth_02, 7), [M_企業仕入先].[締日], 1), 10) 
                 THEN CASE [S_入出荷予定伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * 
                      CASE WHEN [S_入出荷予定伝票MF].[消費税区分] = 1 
                           THEN dbo.fn_金額計算_整数端数処理([S_入出荷予定伝票MF].[店舗税抜単価] * [S_入出荷予定伝票MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
                           ELSE [S_入出荷予定伝票MF].[店舗仕入金額]
                           END
                 ELSE null
                 END
       ELSE null
       END AS [店舗合計金額_税抜]
 ,CASE WHEN {$isMeisai_displayMethod} <> 1
       THEN CASE WHEN [S_入出荷予定伝票HF].[精算仕入日] < LEFT(dbo.fn_GetGetsudoHanni2([M_企業仕入先].[消費税計算方法切替月度], [M_企業仕入先].[締日], 1), 10) 
                 THEN CASE [S_入出荷予定伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * [S_入出荷予定伝票MF].[店舗仕入金額]
                 ELSE null
                 END
       ELSE CASE [S_入出荷予定伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * [S_入出荷予定伝票MF].[店舗仕入金額]
       END AS [店舗合計金額_内税込]                
 ,CASE WHEN {$isMeisai_displayMethod} <> 1
       THEN CASE [S_入出荷予定伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END * 
                 CASE WHEN [S_入出荷予定伝票MF].[消費税区分] = 0 
                      THEN dbo.fn_金額計算_整数端数処理(([S_入出荷予定伝票MF].[店舗仕入単価] + [S_入出荷予定伝票MF].[店舗単価消費税]) * [S_入出荷予定伝票MF].[仕入数量], [M_企業仕入先].[合計端数桁数], [M_企業仕入先].[合計端数処理区分])
                      ELSE [S_入出荷予定伝票MF].[店舗仕入金額]
                      END       
       ELSE null
       END AS [店舗合計金額_税込]
 ,'' AS [企業食材名称]
 ,0 AS [単価単位]
 ,'' AS [単価単位名称]
 ,0 AS [入数]
 ,0 AS [発注単位]
 ,'' AS [発注単位名称]
 ,'' AS [ﾒｰｶｰ]
 ,[S_入出荷予定伝票MF].[仕入数量]
 ,0 AS [取扱終了ﾌﾗｸﾞ]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN CASE WHEN [S_入出荷予定伝票ｻﾌﾞMF].[検品ﾁｪｯｸﾌﾗｸﾞ] = 1 OR [S_入出荷予定伝票HF].[検品ﾌﾗｸﾞ] = 1 
                  THEN 1 
                  ELSE 0 
                  END
       ELSE 0 
       END AS [検品指定ﾌﾗｸﾞ]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN CASE WHEN [S_入出荷予定伝票ｻﾌﾞMF].[検品ﾁｪｯｸﾌﾗｸﾞ] = 1 OR [S_入出荷予定伝票HF].[検品ﾌﾗｸﾞ] = 1
                  THEN 1 
                  ELSE 0 
                  END
       ELSE 0
       END AS [検品ﾌﾗｸﾞ_ｻﾌﾞMF]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [S_入出荷予定伝票MF].[企業食材CD]
       ELSE ''
       END AS [企業食材CD]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [S_入出荷予定伝票MF].[仕入数量]
       ELSE 0
       END AS [仕入数量]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [S_入出荷予定伝票MF].[仕入単価]
       ELSE 0
       END AS [仕入単価]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN CASE [S_入出荷予定伝票HF].[伝票区分] WHEN 1 THEN -1 ELSE 1 END
             * [S_入出荷予定伝票MF].[仕入金額]
       ELSE 0
       END AS [仕入金額]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [S_入出荷予定伝票MF].[店舗仕入単価]
       ELSE 0
       END AS [店舗仕入単価]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN CASE WHEN [S_入出荷予定伝票HF].[伝票区分] = 1
                  THEN -1
                  ELSE 1
                  END
             * [S_入出荷予定伝票MF].[店舗仕入金額]
       ELSE 0
       END AS [店舗仕入金額]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [S_入出荷予定伝票MF].[発注数量]
       ELSE 0
       END AS [発注数量]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [S_入出荷予定伝票ｻﾌﾞMF].[提供時間CD]
       ELSE 0
       END AS [提供時間CD]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [S_入出荷予定伝票ｻﾌﾞMF].[実施日]
       ELSE ''
       END AS [実施日]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [S_入出荷予定伝票ｻﾌﾞMF].[食種名]
       ELSE ''
       END AS [食種名]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [S_入出荷予定伝票ｻﾌﾞMF].[料理名]
       ELSE ''
       END AS [料理名]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN CASE WHEN [S_売上伝票MF].[摘要CD] <> 0 OR [S_売上伝票MF].[摘要文言] <> ''
                  THEN 1
                  ELSE 0
                  END
       ELSE 0
       END AS [摘要]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [M_企業仕入先].[合計端数処理区分]
       ELSE 0
       END AS [合計端数処理区分]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [M_企業仕入先].[合計端数桁数]
       ELSE 0
       END AS [合計端数桁数]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [M_企業仕入先].[消費税端数処理区分]
       ELSE 0
       END AS [消費税端数処理区分]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [M_企業仕入先].[消費税端数桁数]
       ELSE 0
       END AS [消費税端数桁数]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [S_入出荷予定伝票MF].[消費税区分]
       ELSE 0
       END AS [消費税区分]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN IsNull([S_伝票明細備考].[明細備考], '')
       ELSE ''
       END AS [出荷明細備考]
 ,CASE WHEN {$isMeisai_displayMethod} = 1
       THEN [S_入出荷予定伝票MF].[消費税率区分]
       ELSE 0
       END AS [消費税率区分]
FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
LEFT JOIN (
    SELECT
      [買掛締年月日] AS [年月日]
     ,[企業CD]
     ,[仕入先CD] 
    FROM [VK_買掛制御日]
    WHERE [企業CD] = :kigyoCode_01
  ) AS [買掛締F]
  ON [S_入出荷予定伝票HF].[企業CD] = [買掛締F].[企業CD]
 AND [S_入出荷予定伝票HF].[仕入先CD] = [買掛締F].[仕入先CD]
LEFT JOIN [M_仕入先] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[仕入先CD] = [M_仕入先].[仕入先CD] 
LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[仕入先CD] = [M_仕入先営業所].[仕入先CD] 
 AND [S_入出荷予定伝票HF].[仕入先営業所CD] = [M_仕入先営業所].[営業所CD]
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [M_企業仕入先].[企業CD]
 AND [S_入出荷予定伝票HF].[仕入先CD] = [M_企業仕入先].[仕入先CD] 
LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [S_売上伝票HF].[企業CD] 
 AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_売上伝票HF].[企業伝票番号] 
LEFT JOIN [S_入出荷予定伝票ｻﾌﾞHF] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [S_入出荷予定伝票ｻﾌﾞHF].[企業CD] 
 AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号] 
LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] 
 AND [S_入出荷予定伝票HF].[仕入先CD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] 
 AND [S_入出荷予定伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] 
LEFT JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [S_入出荷予定伝票MF].[企業CD]
 AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_入出荷予定伝票MF].[企業伝票番号]
LEFT JOIN [S_入出荷予定伝票ｻﾌﾞMF] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [S_入出荷予定伝票ｻﾌﾞMF].[企業CD]
 AND [S_入出荷予定伝票HF].[企業伝票番号] = [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号]
 AND [S_入出荷予定伝票MF].[行番号] = [S_入出荷予定伝票ｻﾌﾞMF].[行番号]
LEFT JOIN [S_売上伝票MF] WITH(NOLOCK)
  ON [S_入出荷予定伝票MF].[企業CD] = [S_売上伝票MF].[企業CD]
 AND [S_入出荷予定伝票MF].[企業伝票番号] = [S_売上伝票MF].[企業伝票番号]
 AND [S_入出荷予定伝票MF].[行番号] = [S_売上伝票MF].[行番号]
LEFT JOIN [M_店舗] WITH(NOLOCK)
  ON [S_入出荷予定伝票HF].[企業CD] = [M_店舗].[企業CD] 
 AND [S_入出荷予定伝票HF].[店舗CD] = [M_店舗].[店舗CD]
LEFT JOIN [S_伝票明細備考] WITH(NOLOCK)
  ON [S_売上伝票MF].[企業CD] = [S_伝票明細備考].[企業CD]
 AND [S_売上伝票MF].[企業伝票番号] = [S_伝票明細備考].[企業伝票番号]
 AND [S_売上伝票MF].[行番号] = [S_伝票明細備考].[行番号]
WHERE [S_入出荷予定伝票HF].[企業CD] = :kigyoCode_02
  AND [S_入出荷予定伝票HF].[検品ﾌﾗｸﾞ] = 0
SQL;

        $parameterInfoList = new ParameterInfoList();

        // ワークデータ件数の上限オーバーチェックのタイミングが【INSERT後】の場合、SELECT TOP 上限件数+1　とし、必要以上の件数登録を行わない
        if ($overflowCheck_afterInsert) {
            $limitCount = Tsf030Controller::MEISAI_MAX_COUNT + 1;
            $search = 'SELECT TOP (1000)';
            $replace = "SELECT TOP ({$limitCount})";
            $sql = str_replace($search, $replace, $sql);
        } else {
            $search = 'SELECT TOP (1000)';
            $replace = 'SELECT ';
            $sql = str_replace($search, $replace, $sql);
        }

        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addStrValue('kigyoCode_00', $aspitSession->workComCode());
        $parameterInfoList->addStrValue('kigyoCode_01', $aspitSession->workComCode());
        $parameterInfoList->addStrValue('kigyoCode_02', $aspitSession->workComCode());
        $selectReducedTaxRateStartDate = $this->selectReducedTaxRateStartDate();
        $parameterInfoList->addStrValue('reducedTaxRateStartMonth_01', $selectReducedTaxRateStartDate);
        $parameterInfoList->addStrValue('reducedTaxRateStartMonth_02', $selectReducedTaxRateStartDate);

        // 検索条件、クエリ実施
        return $this->insertWorkByCriteria_commonLogic($sql, $parameterInfoList, $criteria);
    }

    /**
     * 軽減税率開始日の取得
     *
     * @return string 軽減税率開始日
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectReducedTaxRateStartDate(): string
    {
        $dao = new MControlDao($this->info);
        $data = $dao->selectData();
        return $data['軽減税率開始日'];
    }

    /**
     * ワークテーブル作成の共通部分（検索条件部分、クエリ実施）
     *
     * @param string            $sql      SQL文字列
     * @param ParameterInfoList $parameterInfoList
     * @param array             $criteria 検索条件
     * @return int   処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria_commonLogic(string $sql, ParameterInfoList $parameterInfoList, array $criteria): int
    {
        //出荷確定
        switch ($criteria['shukkaFixed']) {
            case ExistsFilter::EXISTS: // 済
                $sql .= /** @lang text */
                    <<<SQL
  AND ([S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 1
    OR CASE WHEN [M_仕入先営業所].[営業所CD] IS NULL
	         THEN [M_仕入先].[発注区分]
	         ELSE [M_仕入先営業所].[発注区分]
	         END >= 3)

SQL;
                break;
            case ExistsFilter::NOT_EXISTS: // 未
                $sql .= /** @lang text */
                    <<<SQL
  AND [S_入出荷予定伝票HF].[出荷確定ﾌﾗｸﾞ] = 0
  AND CASE WHEN [M_仕入先営業所].[営業所CD] IS NULL
	        THEN [M_仕入先].[発注区分]
	        ELSE [M_仕入先営業所].[発注区分]
	        END < 3

SQL;
                break;
        }

        //伝票区分
        switch ($criteria['denpyoKubun']) {
            case DenpyoKubun::HENPIN: // 返品分のみ
                $sql .= "  AND [S_入出荷予定伝票HF].[伝票区分] = 1 ";
                break;
            case DenpyoKubun::STANDARD: // 新規分のみ
                $sql .= "  AND ([S_入出荷予定伝票HF].[発注日] = '' OR [S_入出荷予定伝票HF].[発注日] IS NULL)";
                break;
        }

        //仕入日
        if ($this->notEmpty($criteria['shiireDate'])) {
            if ($criteria['includingBefore'] === '1') {
                // 以前を含む
                $sql .= "  AND [S_入出荷予定伝票HF].[仕入日] <= :shiireDate ";
            } else {
                // 以前を含まない
                $sql .= "  AND [S_入出荷予定伝票HF].[仕入日] = :shiireDate ";
            }
            $parameterInfoList->addStrValue('shiireDate', $criteria['shiireDate']);
        }

        //業態名
        if ($criteria['gyotai'] > '0') {
            $sql .= "  AND [M_店舗].[業態CD] = :gyotaiCode ";
            $parameterInfoList->addIntValue('gyotaiCode', $criteria['gyotai']);
        }

        //地区名
        if ($criteria['chiku'] > '0') {
            $sql .= "  AND [M_店舗].[地区CD] = :chikuCode ";
            $parameterInfoList->addIntValue('chikuCode', $criteria['chiku']);
        }

        //店舗
        if ($criteria['tenpo'] === '0') {
            // 店舗サブクエリ
            $sql .= ' AND EXISTS '
                . '(SELECT * FROM ('
                . $this->getSelectedTenpoSubQuery($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'subQuery_')
                . ') AS [WK_選択店舗]'
                . '  WHERE [S_入出荷予定伝票HF].[企業CD] = [WK_選択店舗].[企業CD]'
                . '    AND [S_入出荷予定伝票HF].[店舗CD] = [WK_選択店舗].[店舗CD]'
                . ')';
        } else {
            $sql .= "  AND [S_入出荷予定伝票HF].[店舗CD] = :tenpoCode ";
            $parameterInfoList->addIntValue('tenpoCode', $criteria['tenpo']);
        }

        //部門
        if ($this->notEmpty($criteria['bumon'])) {
            $sql .= <<<SQL_PARTS
  AND EXISTS 
    (SELECT * FROM [M_部門] WITH(NOLOCK) 
     WHERE [M_部門].[企業CD] = [S_入出荷予定伝票HF].[企業CD]
       AND [M_部門].[店舗CD] = [S_入出荷予定伝票HF].[店舗CD]
       AND [M_部門].[部門CD] = [S_入出荷予定伝票HF].[部門CD]
       AND [M_部門].[部門名称] = :bumonName
    )
SQL_PARTS;
            $parameterInfoList->addStrValue('bumonName', $criteria['bumon']);
        }

        //仕入先
        if ($criteria['shiiresaki'] > '0') {
            $sql .= "  AND [S_入出荷予定伝票HF].[仕入先CD] = :shiiresakiCode ";
            $parameterInfoList->addIntValue('shiiresakiCode', $criteria['shiiresaki']);
        }

        //配送パターン
        if ($this->notEmpty($criteria['shiiresakiDeliveryPattern'])) {
            $sql .= "  AND [S_入出荷予定伝票ｻﾌﾞHF].[配送ﾊﾟﾀｰﾝCD] = :shiiresakiDeliveryPatternCode ";
            $parameterInfoList->addIntValue('shiiresakiDeliveryPatternCode', $criteria['shiiresakiDeliveryPattern']);
        }

        //伝票番号
        $denpyoNoCodeList = [];
        switch ($criteria['denpyoNoMethod']) {
            case CodeMethod::VALUE: // 値指定
                if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                    $sql .= "  AND [S_入出荷予定伝票HF].[企業伝票番号] = :denpyoNoFrom ";
                    $parameterInfoList->addIntValue('denpyoNoFrom', $criteria['denpyoNoFrom']);
                }
                break;
            case CodeMethod::MULTIPLE: // 複数指定
                if ($this->notEmpty($criteria['denpyoNoList'])) {
                    $denpyoNoCodeList = explode("\n", str_replace("\r\n", "\n", trim($criteria['denpyoNoList'])));
                }
                if ($denpyoNoCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($denpyoNoCodeList); $idx++) {
                        $parameter = 'denpyoNo_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $denpyoNoCodeList[$idx]);
                    }
                    $sql .= "  AND [S_入出荷予定伝票HF].[企業伝票番号] IN (" . implode(',', $parameterList) . ") ";
                }
                break;
            case CodeMethod::RANGE: // 範囲指定
                if ($this->notEmpty($criteria['denpyoNoFrom'])) {
                    $sql .= "  AND [S_入出荷予定伝票HF].[企業伝票番号] >= :denpyoNoFrom ";
                    $parameterInfoList->addIntValue('denpyoNoFrom', $criteria['denpyoNoFrom']);
                }
                if ($this->notEmpty($criteria['denpyoNoTo'])) {
                    $sql .= "  AND [S_入出荷予定伝票HF].[企業伝票番号] <= :denpyoNoTo ";
                    $parameterInfoList->addIntValue('denpyoNoTo', $criteria['denpyoNoTo']);
                }
                break;
        }

        // 摘要
        if ($this->notEmpty($criteria['existsSummary'])) {
            switch ($criteria['existsSummary']) {
                case ExistsFilter::EXISTS: // 有
                    $sql .= "  AND [S_入出荷予定伝票HF].[摘要設定] = 1 ";
                    break;
                case ExistsFilter::NOT_EXISTS: // 無
                    $sql .= "  AND [S_入出荷予定伝票HF].[摘要設定] = 0 ";
                    break;
            }
        }

        // 備考
        if ($this->notEmpty($criteria['existsRemarks'])) {
            switch ($criteria['existsRemarks']) {
                case ExistsFilter::EXISTS: // 有
                    $sql .= "  AND ISNULL([S_売上伝票HF].[備考], '') <> '' ";
                    break;
                case ExistsFilter::NOT_EXISTS: // 無
                    $sql .= "  AND ISNULL([S_売上伝票HF].[備考], '') = '' ";
                    break;
            }
        }
        // 備考（ソフトメリット使用時）
        if ($this->notEmpty($criteria['remarksMethod'])) {
            switch ($criteria['remarksMethod']) {
                case NameMethod::FUZZY_SEARCH: // 部分一致
                    if ($this->notEmpty($criteria['remarksText'])) {
                        $sql .= "  AND ISNULL([S_売上伝票HF].[備考], '') LIKE :remarksText ";
                        $remarksTextLike = $this->formatToFuzzySearch($criteria['remarksText']);
                        $parameterInfoList->addStrValue('remarksText', $remarksTextLike);
                    }
                    break;
                case NameMethod::EXACT_MATCH: // 完全一致
                    if ($this->notEmpty($criteria['remarksText'])) {
                        $sql .= "  AND ISNULL([S_売上伝票HF].[備考], '') = :remarksText ";
                        $parameterInfoList->addStrValue('remarksText', $criteria['remarksText']);
                    }
                    break;
                case NameMethod::FORWARD_MATCH: // 前方一致
                    if ($this->notEmpty($criteria['remarksText'])) {
                        $sql .= "  AND ISNULL([S_売上伝票HF].[備考], '') LIKE :remarksText ";
                        $remarksTextLike = $this->formatToForwardMatch($criteria['remarksText']);
                        $parameterInfoList->addStrValue('remarksText', $remarksTextLike);
                    }
                    break;
                case NameMethod::BACKWARD_MATCH: // 後方一致
                    if ($this->notEmpty($criteria['remarksText'])) {
                        $sql .= "  AND ISNULL([S_売上伝票HF].[備考], '') LIKE :remarksText ";
                        $remarksTextLike = $this->formatToBackwardMatch($criteria['remarksText']);
                        $parameterInfoList->addStrValue('remarksText', $remarksTextLike);
                    }
                    break;
            }
        }

        // 発注書兼納品書番号
        if ($this->notEmpty($criteria['hacchuNouhinNoMethod'])) {
            $hacchuNouhinNoList = [];
            switch ($criteria['hacchuNouhinNoMethod']) {
                case CodeMethod::VALUE: // 値指定
                    if ($this->notEmpty($criteria['hacchuNouhinNo'])) {
                        $sql .= "  AND [S_入出荷予定伝票ｻﾌﾞMF].[発注書兼納品書番号] = :hacchuNouhinNo ";
                        $parameterInfoList->addIntValue('hacchuNouhinNo', $criteria['hacchuNouhinNo']);
                    }
                    break;
                case CodeMethod::MULTIPLE: // 複数指定
                    if ($this->notEmpty($criteria['hacchuNouhinNoList'])) {
                        $hacchuNouhinNoList = explode("\n", str_replace("\r\n", "\n", trim($criteria['hacchuNouhinNoList'])));
                    }
                    if ($hacchuNouhinNoList) {
                        $parameterList = [];
                        for ($idx = 0; $idx < count($hacchuNouhinNoList); $idx++) {
                            $parameter = 'hacchuNouhinNo_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                            $parameterList[] = ':' . $parameter;
                            $parameterInfoList->addIntValue($parameter, $hacchuNouhinNoList[$idx]);
                        }
                        $sql .= "  AND [S_入出荷予定伝票ｻﾌﾞMF].[発注書兼納品書番号] IN (" . implode(',', $parameterList) . ") ";
                    }
                    break;
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        if ($criteria['tenpo'] === '0') {
            $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'subQuery_');
        }
        return $stmt->executeSql();
    }

    /**
     * 発注差異フラグの更新処理
     *
     * 発注数量(入数加味)≠仕入数量の明細を持つ伝票について、発注差異フラグを更新する
     * タイムアウト防止のために伝票参照、食材参照、フラグ更新を別々に実施
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateHacchuDifferenceFlag_normal(string $createDateTime, array $criteria)
    {
        //----------------------------------------------------------
        // ワーク登録
        //----------------------------------------------------------
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTS_未検品一覧_発注差異判定]
     ( 作成日時
     , AspitID
     , 企業CD
     , 伝票番号
     , 行番号
     , 店舗CD
     , 企業食材CD
     , 仕入日
     , 発注数量
     , 仕入数量
     )
SELECT [WTS_未検品一覧].[作成日時]
     , [WTS_未検品一覧].[AspitID]
     , [WTS_未検品一覧].[企業CD]
     , [WTS_未検品一覧].[伝票番号]
     , [S_入出荷予定伝票MF].[行番号]
     , [WTS_未検品一覧].[店舗CD]
     , [S_入出荷予定伝票MF].[企業食材CD]
     , [WTS_未検品一覧].[仕入日]
     , [S_入出荷予定伝票MF].[発注数量]
     , [S_入出荷予定伝票MF].[仕入数量]
  FROM [WTS_未検品一覧] WITH(NOLOCK)
 INNER JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
    ON [WTS_未検品一覧].[企業CD] = [S_入出荷予定伝票MF].[企業CD]
   AND [WTS_未検品一覧].[伝票番号] = [S_入出荷予定伝票MF].[企業伝票番号]
 WHERE [WTS_未検品一覧].[作成日時] = :createDateTime
   AND [WTS_未検品一覧].[AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        //----------------------------------------------------------
        // 入数取得（一括処理は負荷が高いので店舗毎に実行）
        //----------------------------------------------------------
        //SQL構築（企業店舗リスト取得）
        $sql = <<<SQL

SELECT DISTINCT 企業CD, 店舗CD
  FROM [WTS_未検品一覧_発注差異判定] WITH(NOLOCK)
 WHERE [WTS_未検品一覧_発注差異判定].[作成日時] = :createDateTime
   AND [WTS_未検品一覧_発注差異判定].[AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行（企業店舗リスト取得）
        $arrayData = $stmt->selectArrayData();
        
        //企業店舗毎ループ
        foreach ($arrayData as $kigyotenpo) {
            
            //SQL構築（企業店舗毎に入数を更新）
            $sql = <<<SQL
UPDATE [WTS_未検品一覧_発注差異判定]
   SET 入数 = ISNULL([WK_企業店舗食材].[発注入数], 1)
  FROM [WTS_未検品一覧_発注差異判定] WITH(NOLOCK)
  LEFT JOIN ( SELECT 0 AS 企業CD,0 AS 店舗CD,'' AS 企業食材CD,'' AS 業者食材CD,'' AS 開始日,'' AS 終了日,0 AS 発注入数 ) AS [WK_企業店舗食材]
    ON [WK_企業店舗食材].[企業CD] = [WTS_未検品一覧_発注差異判定].[企業CD]
   AND [WK_企業店舗食材].[店舗CD] = [WTS_未検品一覧_発注差異判定].[店舗CD]
   AND [WK_企業店舗食材].[企業食材CD] = [WTS_未検品一覧_発注差異判定].[企業食材CD]
   AND [WK_企業店舗食材].[開始日] <= [WTS_未検品一覧_発注差異判定].[仕入日]
   AND [WK_企業店舗食材].[終了日] > [WTS_未検品一覧_発注差異判定].[仕入日]
 WHERE [WTS_未検品一覧_発注差異判定].[作成日時] = :createDateTime
   AND [WTS_未検品一覧_発注差異判定].[AspitID] = :aspitId
   AND [WTS_未検品一覧_発注差異判定].[企業CD] = :kigyoCode
   AND [WTS_未検品一覧_発注差異判定].[店舗CD] = :tenpoCode
SQL;
            
            $aspitSession = $this->getAspitSession();
            //店舗使用食材サブクエリ
            $search = "SELECT 0 AS 企業CD,0 AS 店舗CD,'' AS 企業食材CD,'' AS 業者食材CD,'' AS 開始日,'' AS 終了日,0 AS 発注入数";
            $tenpoUsableShokuzaiSubQuery = $this->getTenpoUsableShokuzaiSubQuery($kigyotenpo['企業CD'], $kigyotenpo['店舗CD'], [
                'kigyo'      => true,
                'shiiresaki' => true,
            ]);
            $sql = str_replace($search, $tenpoUsableShokuzaiSubQuery, $sql);
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('kigyoCode', $kigyotenpo['企業CD']);
            $stmt->bindIntValue('tenpoCode', $kigyotenpo['店舗CD']);
            //SQL実行（更新実行）
            $stmt->executeSql();
            
        }
        
        //----------------------------------------------------------
        // 発注差異ﾌﾗｸﾞ更新
        //----------------------------------------------------------
        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧]
   SET [発注差異ﾌﾗｸﾞ] = 1
 WHERE [WTS_未検品一覧].[作成日時] = :createDateTime
   AND [WTS_未検品一覧].[AspitID] = :aspitId
   AND EXISTS
       (SELECT *
          FROM [WTS_未検品一覧_発注差異判定]
         WHERE [WTS_未検品一覧_発注差異判定].[作成日時] = [WTS_未検品一覧].[作成日時]
           AND [WTS_未検品一覧_発注差異判定].[AspitID] = [WTS_未検品一覧].[AspitID]
           AND [WTS_未検品一覧_発注差異判定].[企業CD] = [WTS_未検品一覧].[企業CD]
           AND [WTS_未検品一覧_発注差異判定].[伝票番号] = [WTS_未検品一覧].[伝票番号]
           AND ([WTS_未検品一覧_発注差異判定].[発注数量] * [WTS_未検品一覧_発注差異判定].[入数]) <> [WTS_未検品一覧_発注差異判定].[仕入数量]
       )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 発注差異フラグの更新処理（ソフメリ使用時）
     *
     * 発注数量(入数加味)≠仕入数量の明細を持つ伝票について、発注差異フラグを更新する
     * タイムアウト防止のために伝票参照、食材参照、フラグ更新を別々に実施
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateHacchuDifferenceFlag_useSoftMerit(string $createDateTime, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WTS_未検品一覧_発注差異判定]
     ( 作成日時
     , AspitID
     , 企業CD
     , 伝票番号
     , 行番号
     , 店舗CD
     , 企業食材CD
     , 仕入日
     , 発注数量
     , 仕入数量
     )
SELECT [WTS_未検品一覧_ｻﾌﾞ].[作成日時]
     , [WTS_未検品一覧_ｻﾌﾞ].[AspitID]
     , [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
     , [WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
     , [S_入出荷予定伝票MF].[行番号]
     , [WTS_未検品一覧_ｻﾌﾞ].[店舗CD]
     , [S_入出荷予定伝票MF].[企業食材CD]
     , [WTS_未検品一覧_ｻﾌﾞ].[仕入日]
     , [S_入出荷予定伝票MF].[発注数量]
     , [S_入出荷予定伝票MF].[仕入数量]
  FROM [WTS_未検品一覧_ｻﾌﾞ] WITH(NOLOCK)
 INNER JOIN [S_入出荷予定伝票MF] WITH(NOLOCK)
    ON [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = [S_入出荷予定伝票MF].[企業CD]
   AND [WTS_未検品一覧_ｻﾌﾞ].[伝票番号] = [S_入出荷予定伝票MF].[企業伝票番号]
   AND [WTS_未検品一覧_ｻﾌﾞ].[行番号] = [S_入出荷予定伝票MF].[行番号]
 WHERE [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime
   AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧_発注差異判定]
   SET 入数 = ISNULL([WK_企業店舗食材].[発注入数], 1)
  FROM [WTS_未検品一覧_発注差異判定] WITH(NOLOCK)
  LEFT JOIN ( 
      SELECT [企業CD] ,[店舗CD] ,[企業食材CD] ,[開始日] ,[終了日] ,[発注入数] 
	  FROM (
          SELECT 0 AS 企業CD,0 AS 店舗CD,'' AS 企業食材CD,'' AS 開始日,'' AS 終了日,0 AS 発注入数 
      ) AS [企業店舗食材]
      WHERE [企業店舗食材].[企業CD] = :kigyoCode
  ) AS [WK_企業店舗食材]
    ON [WK_企業店舗食材].[企業CD] = [WTS_未検品一覧_発注差異判定].[企業CD]
   AND [WK_企業店舗食材].[店舗CD] = [WTS_未検品一覧_発注差異判定].[店舗CD]
   AND [WK_企業店舗食材].[企業食材CD] = [WTS_未検品一覧_発注差異判定].[企業食材CD]
   AND [WK_企業店舗食材].[開始日] <= [WTS_未検品一覧_発注差異判定].[仕入日]
   AND [WK_企業店舗食材].[終了日] > [WTS_未検品一覧_発注差異判定].[仕入日]
 WHERE [WTS_未検品一覧_発注差異判定].[作成日時] = :createDateTime
   AND [WTS_未検品一覧_発注差異判定].[AspitID] = :aspitId
SQL;

        $aspitSession = $this->getAspitSession();
        //店舗使用食材サブクエリ
        $search = "SELECT 0 AS 企業CD,0 AS 店舗CD,'' AS 企業食材CD,'' AS 開始日,'' AS 終了日,0 AS 発注入数";
        $tenpoUsableShokuzaiSubQuery = $this->getTenpoUsableShokuzaiSubQuery($aspitSession->workComCode(), $criteria['tenpo'], [
            'shiiresaki' => true,
        ]);
        $sql = str_replace($search, $tenpoUsableShokuzaiSubQuery, $sql);
        //プリペアドステートメント
        $stmt = $this->prepare($sql, 60);
        $stmt->bindStrValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ]
   SET [発注差異ﾌﾗｸﾞ] = 1
 WHERE [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime
   AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId
   AND EXISTS
       (SELECT *
          FROM [WTS_未検品一覧_発注差異判定]
         WHERE [WTS_未検品一覧_発注差異判定].[作成日時] = [WTS_未検品一覧_ｻﾌﾞ].[作成日時]
           AND [WTS_未検品一覧_発注差異判定].[AspitID] = [WTS_未検品一覧_ｻﾌﾞ].[AspitID]
           AND [WTS_未検品一覧_発注差異判定].[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
           AND [WTS_未検品一覧_発注差異判定].[伝票番号] = [WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
           AND ([WTS_未検品一覧_発注差異判定].[発注数量] * [WTS_未検品一覧_発注差異判定].[入数]) <> [WTS_未検品一覧_発注差異判定].[仕入数量]
       )
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql, 60);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        // 発注差異：全て　以外は、伝票番号ではなく発注書兼納品書No.毎に発注差異を判断する
        if ($criteria['hacchuDifference'] <> ExistsFilter::ALL) {
            //SQL構築
            $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ]
SET [発注差異ﾌﾗｸﾞ] = 1 
WHERE [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId
  AND [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime
  AND [WTS_未検品一覧_ｻﾌﾞ].[発注書兼納品書番号] IN (
    SELECT [WK_未検品一覧].[発注書兼納品書番号]
    FROM [WTS_未検品一覧_ｻﾌﾞ] AS [WK_未検品一覧]
    WHERE [WK_未検品一覧].[AspitID] = [WTS_未検品一覧_ｻﾌﾞ].[AspitID]
      AND [WK_未検品一覧].[作成日時] = [WTS_未検品一覧_ｻﾌﾞ].[作成日時]
      AND [WK_未検品一覧].[発注書兼納品書番号] <> 0
      AND [WK_未検品一覧].[発注差異ﾌﾗｸﾞ] = 1
  )
SQL;

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('createDateTime', $createDateTime);
            //SQL実行
            $stmt->executeSql();
        }
    }

    /**
     * 発注差異フラグを確認し、検索条件に合致しないレコードをワークから削除
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件
     * @return int  残っているレコードの数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteHacchuDifferenceFlag_normal(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WTS_未検品一覧]
WHERE [dbo].[WTS_未検品一覧].[作成日時] = :createDateTime
  AND [dbo].[WTS_未検品一覧].[AspitID] = :aspitId

SQL;

        //発注差異フラグ
        switch ($criteria['hacchuDifference']) {
            case ExistsFilter::EXISTS: // 有
                $sql .= '  AND ISNULL([発注差異ﾌﾗｸﾞ], 0) = 0';
                break;
            case ExistsFilter::NOT_EXISTS: // 無
                $sql .= '  AND ISNULL([発注差異ﾌﾗｸﾞ], 0) = 1';
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*)
FROM [WTS_未検品一覧]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        try {
            return $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            return 0;
        }
    }

    /**
     * 発注差異フラグを確認し、検索条件に合致しないレコードをワークから削除
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件
     * @return int  残っているレコードの数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteHacchuDifferenceFlag_useSoftMerit(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WTS_未検品一覧_ｻﾌﾞ]
WHERE [dbo].[WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime
  AND [dbo].[WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId

SQL;

        //発注差異フラグ
        switch ($criteria['hacchuDifference']) {
            case ExistsFilter::EXISTS: // 有
                $sql .= '  AND ISNULL([発注差異ﾌﾗｸﾞ], 0) = 0';
                break;
            case ExistsFilter::NOT_EXISTS: // 無
                $sql .= '  AND ISNULL([発注差異ﾌﾗｸﾞ], 0) = 1';
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*)
FROM [WTS_未検品一覧_ｻﾌﾞ]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        try {
            return $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            return 0;
        }
    }

    /**
     * マスタを元にワーク項目（店舗名・部門名）更新
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkByMaster_normal(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧]
SET [店舗名] = [M_店舗].[店舗名称]
   ,[部門名] = [M_部門].[部門名称]
FROM [WTS_未検品一覧]
LEFT JOIN [M_店舗] WITH(NOLOCK)
        ON [WTS_未検品一覧].[企業CD] = [M_店舗].[企業CD]
       AND [WTS_未検品一覧].[店舗CD] = [M_店舗].[店舗CD]
LEFT JOIN M_部門 WITH(NOLOCK)
	    ON [WTS_未検品一覧].[企業CD] = [M_部門].[企業CD] 
	   AND [WTS_未検品一覧].[店舗CD] = [M_部門].[店舗CD] 
       AND [WTS_未検品一覧].[部門CD] = [M_部門].[部門CD] 
WHERE [WTS_未検品一覧].[AspitID] = :aspitId 
  AND [WTS_未検品一覧].[作成日時] = :createDateTime 
  AND [WTS_未検品一覧].[企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * マスタを元にワーク項目（店舗名・食材マスタ項目）更新（ソフトメリット使用時）
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkByMaster_useSoftMerit(string $createDateTime, array $criteria)
    {
        // 店舗名・部門名の更新
        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ]
SET [店舗名] = [M_店舗].[店舗名称]
FROM [WTS_未検品一覧_ｻﾌﾞ]
LEFT JOIN [M_店舗] WITH(NOLOCK)
        ON [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = [M_店舗].[企業CD]
       AND [WTS_未検品一覧_ｻﾌﾞ].[店舗CD] = [M_店舗].[店舗CD]
WHERE [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId 
  AND [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime 
  AND [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $aspitSession = $this->getAspitSession();
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('kigyoCode', $aspitSession->workComCode());
        //SQL実行
        $stmt->executeSql();

        // 食材マスタ項目の更新
        if ($criteria['displayMethod'] === Tsf030Define::DISPLAY_METHOD_MEISAI) {
            //SQL構築
            $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ]
SET [企業食材名称] = [SUB_企業店舗食材].[業者食材名称]
   ,[規格] = [SUB_企業店舗食材].[規格]
   ,[単価単位] = [SUB_企業店舗食材].[単価単位]
   ,[単価単位名称] = [WK_単価単位].[単位名称]
   ,[入数] = [SUB_企業店舗食材].[発注入数]
   ,[発注単位] = [SUB_企業店舗食材].[発注単位]
   ,[発注単位名称] = [WK_発注単位].[単位名称]
   ,[ﾒｰｶｰ] = [SUB_企業店舗食材].[自社管理項目]
   ,[消費税区分] = [SUB_企業店舗食材].[消費税区分]
FROM [WTS_未検品一覧_ｻﾌﾞ]
LEFT LOOP JOIN (
    SELECT 
       [企業CD]
      ,[店舗CD]
      ,[企業食材CD]
      ,[開始日]
      ,[終了日]
      ,[発注入数]
      ,[業者食材名称]
      ,[規格]
      ,[単価単位]
      ,[発注単位]
      ,[消費税区分]
      ,[自社管理項目]
    FROM ( SELECT 0 AS 企業CD,0 AS 店舗CD,'' AS 企業食材CD,'' AS 開始日,'' AS 終了日,0 AS 発注入数,0 AS 業者食材名称,0 AS 規格,0 AS 単価単位,0 AS 発注単位,0 AS 消費税区分,0 AS 自社管理項目 ) AS [WK_企業店舗食材] 
   	WHERE [企業CD] = :kigyoCode
   	) AS [SUB_企業店舗食材]
     ON [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = [SUB_企業店舗食材].[企業CD] 
    AND [WTS_未検品一覧_ｻﾌﾞ].[店舗CD]= [SUB_企業店舗食材].[店舗CD] 
    AND [WTS_未検品一覧_ｻﾌﾞ].[企業食材CD] = [SUB_企業店舗食材].[企業食材CD] 
   	AND [WTS_未検品一覧_ｻﾌﾞ].[仕入日] >= [SUB_企業店舗食材].[開始日] 
   	AND [WTS_未検品一覧_ｻﾌﾞ].[仕入日] < [SUB_企業店舗食材].[終了日] 
LEFT JOIN [M_単位] [WK_発注単位] WITH(NOLOCK) 
     ON [SUB_企業店舗食材].[発注単位] = [WK_発注単位].単位CD 
LEFT JOIN [M_単位] [WK_単価単位] WITH(NOLOCK) 
     ON [SUB_企業店舗食材].[単価単位] = [WK_単価単位].単位CD 
WHERE [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId
  AND [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime
SQL;
            //店舗使用食材サブクエリ
            $search = "SELECT 0 AS 企業CD,0 AS 店舗CD,'' AS 企業食材CD,'' AS 開始日,'' AS 終了日,0 AS 発注入数,0 AS 業者食材名称,0 AS 規格,0 AS 単価単位,0 AS 発注単位,0 AS 消費税区分,0 AS 自社管理項目";
            $tenpoUsableShokuzaiSubQuery = $this->getTenpoUsableShokuzaiSubQuery($aspitSession->workComCode(), $criteria['tenpo'], [

                'kigyo'      => true,
                'shiiresaki' => true,
                'baika'      => true,
            ]);
            $sql = str_replace($search, $tenpoUsableShokuzaiSubQuery, $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('kigyoCode', $aspitSession->workComCode());
            //SQL実行
            $stmt->executeSql();

            //・取扱終了ﾌﾗｸﾞ
            //SQL構築
            $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ] SET
  [取扱終了ﾌﾗｸﾞ] = 1
WHERE [作成日時] = :createDateTime
  AND [AspitId] = :aspitId
  AND EXISTS (
    SELECT * FROM [S_入出荷予定伝票HF] WITH(NOLOCK) 
    LEFT LOOP JOIN (
      SELECT 0 AS 企業CD, 0 AS 店舗CD, '' AS 企業食材CD, '' AS 開始日, '' AS 終了日, 0 AS 仕入先CD, '' AS 取扱終了日
    ) AS [店舗使用食材一覧]
      ON [店舗使用食材一覧].[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
      AND [店舗使用食材一覧].[店舗CD] = [WTS_未検品一覧_ｻﾌﾞ].[店舗CD]
      AND [店舗使用食材一覧].[企業食材CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業食材CD]
      AND [店舗使用食材一覧].[開始日] <= [WTS_未検品一覧_ｻﾌﾞ].[仕入日]
      AND [店舗使用食材一覧].[終了日] > [WTS_未検品一覧_ｻﾌﾞ].[仕入日]
    WHERE [S_入出荷予定伝票HF].[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
      AND [S_入出荷予定伝票HF].[企業伝票番号] = [WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
      AND [S_入出荷予定伝票HF].[仕入日] > [店舗使用食材一覧].[取扱終了日] 
)
SQL;
            $sql = str_replace("SELECT 0 AS 企業CD, 0 AS 店舗CD, '' AS 企業食材CD, '' AS 開始日, '' AS 終了日, 0 AS 仕入先CD, '' AS 取扱終了日", $tenpoUsableShokuzaiSubQuery, $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //SQL実行
            $stmt->executeSql();
        }
    }

    /**
     * 在庫コントロール情報取得
     *
     * @return array 在庫コントロール
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectZaikoControl(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 
  [決算日]
 ,[月度ﾌﾗｸﾞ]
 ,IsNull([締年月], '') AS [在庫締日]
 ,CASE WHEN IsNull([締年月], '') <> '' 
       THEN LEFT(REPLACE(CONVERT(VARCHAR, DATEADD(M, 1, [締年月] + '/01'), 120), '-', '/'), 7) 
       ELSE '' 
       END AS [在庫年月]
FROM [M_在庫ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
INNER JOIN [M_企業] WITH(NOLOCK)
        ON [M_企業].[企業CD] = [M_在庫ｺﾝﾄﾛｰﾙ].[企業CD]
WHERE [M_在庫ｺﾝﾄﾛｰﾙ].[企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * 在庫締フラグの更新処理
     *
     * @param string $createDateTime 作成日時
     * @param array  $zaikoControl   在庫コントロール情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateZaikoShimeFlag_normal(string $createDateTime, array $zaikoControl)
    {
        $parameterInfoList = new ParameterInfoList();
        if ($zaikoControl['在庫締日'] === '') {
            //SQL構築
            $sql = <<<SQL
UPDATE [WTS_未検品一覧] SET
  [在庫締ﾌﾗｸﾞ] = TMP.[在庫締ﾌﾗｸﾞ]
FROM 
  (SELECT
     TMP1.[作成日時]
    ,TMP1.[AspitID]
    ,TMP1.[企業CD]
    ,TMP1.[伝票番号]
    ,CASE WHEN NOT (NOT (TMP1.精算仕入日月度 > TMP1.当月度) AND NOT ((TMP1.当月度 < TMP1.[在庫管理年月]) AND TMP1.[在庫管理年月] IS NOT NULL))
     THEN 2
     ELSE 1
     END AS [在庫締ﾌﾗｸﾞ]
   FROM 
     (SELECT
        [WTS_未検品一覧].[作成日時]
       ,[WTS_未検品一覧].[AspitID]
       ,[WTS_未検品一覧].[企業CD]
       ,[WTS_未検品一覧].[伝票番号]
       ,[WTS_未検品一覧].[検品ﾌﾗｸﾞ]
       ,WORK.[在庫管理年月]
       ,dbo.fn_GetGetsudo([WTS_未検品一覧].[精算仕入日], WORK.[決算日], WORK.[月度フラグ]) AS 精算仕入日月度
       ,dbo.fn_GetGetsudo(CONVERT(VARCHAR, GETDATE(), 111), WORK.[決算日], WORK.[月度フラグ]) AS 当月度
       ,dbo.fn_GetGetsudo(CONVERT(VARCHAR, DATEADD(MONTH, -1, GETDATE()), 111), WORK.[決算日], WORK.[月度フラグ]) AS 前月度
      FROM [WTS_未検品一覧]
      CROSS JOIN (SELECT :zaikoNengetsu AS [在庫管理年月], :kessanDay AS [決算日], :getsudoFlag AS [月度フラグ]) AS WORK
      WHERE [WTS_未検品一覧].[作成日時] = :createDateTime
        AND [WTS_未検品一覧].[AspitID] = :aspitId
        AND EXISTS
            (SELECT * FROM [S_入出荷予定伝票MF] WITH(NOLOCK)
             WHERE [S_入出荷予定伝票MF].[企業CD] = [WTS_未検品一覧].[企業CD]
               AND [S_入出荷予定伝票MF].[企業伝票番号] = [WTS_未検品一覧].[伝票番号]
            )
     ) AS TMP1
   WHERE TMP1.[検品ﾌﾗｸﾞ] = 0
     AND NOT
            (TMP1.精算仕入日月度 BETWEEN TMP1.前月度 AND TMP1.当月度
             AND (((TMP1.前月度 = TMP1.[在庫管理年月]) OR (TMP1.当月度 = TMP1.[在庫管理年月])) OR TMP1.[在庫管理年月] = '')
            )
  ) AS TMP
WHERE [WTS_未検品一覧].[作成日時] = TMP.[作成日時]
  AND [WTS_未検品一覧].[AspitID] = TMP.[AspitID]
  AND [WTS_未検品一覧].[企業CD] = TMP.[企業CD]
  AND [WTS_未検品一覧].[伝票番号] = TMP.[伝票番号]
SQL;

            $parameterInfoList->addStrValue('createDateTime', $createDateTime);
            $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
            $parameterInfoList->addStrValue('zaikoNengetsu', $zaikoControl['在庫年月']);
            $parameterInfoList->addIntValue('kessanDay', $zaikoControl['決算日']);
            $parameterInfoList->addIntValue('getsudoFlag', $zaikoControl['月度ﾌﾗｸﾞ']);
        } else {
            //SQL構築
            $sql = <<<SQL
UPDATE [WTS_未検品一覧] SET
  [在庫締ﾌﾗｸﾞ] = TMP.[在庫締ﾌﾗｸﾞ]
FROM
  (SELECT
     TMP1.[作成日時]
    ,TMP1.[AspitID]
    ,TMP1.[企業CD]
    ,TMP1.[伝票番号]
    ,CASE WHEN NOT (NOT (TMP1.精算仕入日月度 > TMP1.在庫締日翌々年月) AND NOT ((TMP1.在庫締日翌々年月 < TMP1.[在庫管理年月]) AND TMP1.[在庫管理年月] IS NOT NULL))
     THEN 2
     ELSE 1
     END AS [在庫締ﾌﾗｸﾞ]
   FROM 
     (SELECT
        [WTS_未検品一覧].[作成日時]
       ,[WTS_未検品一覧].[AspitID]
       ,[WTS_未検品一覧].[企業CD]
       ,[WTS_未検品一覧].[伝票番号]
       ,[WTS_未検品一覧].[検品ﾌﾗｸﾞ]
       ,WORK.[在庫管理年月]
       ,dbo.fn_GetGetsudo([WTS_未検品一覧].[精算仕入日], WORK.[決算日], WORK.[月度フラグ]) AS 精算仕入日月度
       ,LEFT(CONVERT(VARCHAR,DATEADD(MONTH, 1, WORK.[在庫締日]), 111), 7) AS 在庫締日翌年月
       ,LEFT(CONVERT(VARCHAR,DATEADD(MONTH, 2, WORK.[在庫締日]), 111), 7) AS 在庫締日翌々年月
      FROM [WTS_未検品一覧]
      CROSS JOIN (SELECT :zaikoNengetsu AS [在庫管理年月], :zaikoShimeDay AS [在庫締日], :kessanDay AS [決算日], :getsudoFlag AS [月度フラグ]) AS WORK
      WHERE [WTS_未検品一覧].[作成日時] = :createDateTime
        AND [WTS_未検品一覧].[AspitID] = :aspitId
        AND EXISTS
            (SELECT * FROM [S_入出荷予定伝票MF] WITH(NOLOCK)
             WHERE [S_入出荷予定伝票MF].[企業CD] = [WTS_未検品一覧].[企業CD]
               AND [S_入出荷予定伝票MF].[企業伝票番号] = [WTS_未検品一覧].[伝票番号]
            )
     ) AS TMP1
   WHERE TMP1.[検品ﾌﾗｸﾞ] = 0
     AND NOT
         (TMP1.精算仕入日月度 BETWEEN TMP1.在庫締日翌年月 AND TMP1.在庫締日翌々年月
          AND (((TMP1.在庫締日翌年月 = TMP1.[在庫管理年月]) OR (TMP1.在庫締日翌々年月 = TMP1.[在庫管理年月])) OR TMP1.[在庫管理年月] = '')
         )
  ) AS TMP
WHERE [WTS_未検品一覧].[作成日時] = TMP.[作成日時]
  AND [WTS_未検品一覧].[AspitID] = TMP.[AspitID]
  AND [WTS_未検品一覧].[企業CD] = TMP.[企業CD]
  AND [WTS_未検品一覧].[伝票番号] = TMP.[伝票番号]

SQL;

            $parameterInfoList->addStrValue('createDateTime', $createDateTime);
            $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
            $parameterInfoList->addStrValue('zaikoNengetsu', $zaikoControl['在庫年月']);
            $parameterInfoList->addStrValue('zaikoShimeDay', $zaikoControl['在庫締日'] . '/01');
            $parameterInfoList->addIntValue('kessanDay', $zaikoControl['決算日']);
            $parameterInfoList->addIntValue('getsudoFlag', $zaikoControl['月度ﾌﾗｸﾞ']);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 在庫締フラグの更新処理（ソフトメリット使用）
     *
     * @param string $createDateTime 作成日時
     * @param array  $zaikoControl   在庫コントロール情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateZaikoShimeFlag_useSoftMerit(string $createDateTime, array $zaikoControl)
    {
        $parameterInfoList = new ParameterInfoList();
        if ($zaikoControl['在庫締日'] === '') {
            //SQL構築
            $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ] SET
  [在庫締ﾌﾗｸﾞ] = TMP.[在庫締ﾌﾗｸﾞ]
FROM 
  (SELECT
      TMP1.[作成日時]
     ,TMP1.[AspitID]
     ,TMP1.[企業CD]
     ,TMP1.[伝票番号]
     ,TMP1.[行番号]
     ,CASE WHEN NOT (NOT (TMP1.仕入日月度 > TMP1.当月度) AND NOT ((TMP1.当月度 < TMP1.[在庫管理年月]) AND TMP1.[在庫管理年月] != ''))
      THEN 2
      ELSE 1
      END AS [在庫締ﾌﾗｸﾞ]
   FROM 
     (SELECT
         [WTS_未検品一覧_ｻﾌﾞ].[作成日時]
        ,[WTS_未検品一覧_ｻﾌﾞ].[AspitID]
        ,[WTS_未検品一覧_ｻﾌﾞ].[企業CD]
        ,[WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
        ,[WTS_未検品一覧_ｻﾌﾞ].[行番号]
        ,[WTS_未検品一覧_ｻﾌﾞ].[検品指定ﾌﾗｸﾞ]
        ,WORK.[在庫管理年月]
        ,dbo.fn_GetGetsudo([WTS_未検品一覧_ｻﾌﾞ].[仕入日], WORK.[決算日], WORK.[月度フラグ]) AS 仕入日月度
        ,dbo.fn_GetGetsudo(CONVERT(VARCHAR, GETDATE(), 111), WORK.[決算日], WORK.[月度フラグ]) AS 当月度
        ,dbo.fn_GetGetsudo(CONVERT(VARCHAR, DATEADD(MONTH, -1, GETDATE()), 111), WORK.[決算日], WORK.[月度フラグ]) AS 前月度
      FROM [WTS_未検品一覧_ｻﾌﾞ]
      CROSS JOIN (SELECT :zaikoNengetsu AS [在庫管理年月], :kessanDay AS [決算日], :getsudoFlag AS [月度フラグ]) AS WORK
      WHERE [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime
        AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId
        AND EXISTS
        (SELECT * FROM [S_入出荷予定伝票MF] WITH(NOLOCK)
          WHERE [S_入出荷予定伝票MF].[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
            AND [S_入出荷予定伝票MF].[企業伝票番号] = [WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
        )
     ) AS TMP1
   WHERE TMP1.[検品指定ﾌﾗｸﾞ] = 0
     AND NOT 
       (TMP1.仕入日月度 BETWEEN TMP1.前月度 AND TMP1.当月度
        AND (((TMP1.前月度 = TMP1.[在庫管理年月]) OR (TMP1.当月度 = TMP1.[在庫管理年月])) OR TMP1.[在庫管理年月] = '')
       )
  ) AS TMP
WHERE [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = TMP.[作成日時]
  AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = TMP.[AspitID]
  AND [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = TMP.[企業CD]
  AND [WTS_未検品一覧_ｻﾌﾞ].[伝票番号] = TMP.[伝票番号]
  AND [WTS_未検品一覧_ｻﾌﾞ].[行番号] = TMP.[行番号]

SQL;

            $parameterInfoList->addStrValue('createDateTime', $createDateTime);
            $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
            $parameterInfoList->addStrValue('zaikoNengetsu', $zaikoControl['在庫年月']);
            $parameterInfoList->addIntValue('kessanDay', $zaikoControl['決算日']);
            $parameterInfoList->addIntValue('getsudoFlag', $zaikoControl['月度ﾌﾗｸﾞ']);

        } else {
            //SQL構築
            $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ] SET
  [在庫締ﾌﾗｸﾞ] = TMP.[在庫締ﾌﾗｸﾞ]
FROM 
  (SELECT
     TMP1.[作成日時]
    ,TMP1.[AspitID]
    ,TMP1.[企業CD]
    ,TMP1.[伝票番号]
    ,TMP1.[行番号]
    ,CASE WHEN NOT (NOT (TMP1.仕入日月度 > TMP1.在庫締日翌々年月) AND NOT ((TMP1.在庫締日翌々年月 < TMP1.[在庫管理年月]) AND TMP1.[在庫管理年月] != ''))
     THEN 2
     ELSE 1
     END AS [在庫締ﾌﾗｸﾞ]
   FROM 
     (SELECT
        [WTS_未検品一覧_ｻﾌﾞ].[作成日時]
       ,[WTS_未検品一覧_ｻﾌﾞ].[AspitID]
       ,[WTS_未検品一覧_ｻﾌﾞ].[企業CD]
       ,[WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
       ,[WTS_未検品一覧_ｻﾌﾞ].[行番号]
       ,[WTS_未検品一覧_ｻﾌﾞ].[検品指定ﾌﾗｸﾞ]
       ,WORK.[在庫管理年月]
       ,dbo.fn_GetGetsudo([WTS_未検品一覧_ｻﾌﾞ].[仕入日], WORK.[決算日], WORK.[月度フラグ]) AS 仕入日月度
       ,LEFT(CONVERT(VARCHAR,DATEADD(MONTH, 1, WORK.[在庫締日]), 111), 7) AS 在庫締日翌年月
       ,LEFT(CONVERT(VARCHAR,DATEADD(MONTH, 2, WORK.[在庫締日]), 111), 7) AS 在庫締日翌々年月
      FROM [WTS_未検品一覧_ｻﾌﾞ]
      CROSS JOIN (SELECT :zaikoNengetsu AS [在庫管理年月], :zaikoShimeDay AS [在庫締日], :kessanDay AS [決算日], :getsudoFlag AS [月度フラグ]) AS WORK
      WHERE [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime
        AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId
        AND EXISTS
        (SELECT * FROM [S_入出荷予定伝票MF] WITH(NOLOCK)
         WHERE [S_入出荷予定伝票MF].[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
           AND [S_入出荷予定伝票MF].[企業伝票番号] = [WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
        )
     ) AS TMP1
   WHERE TMP1.[検品指定ﾌﾗｸﾞ] = 0
     AND NOT
       (TMP1.仕入日月度 BETWEEN TMP1.在庫締日翌年月 AND TMP1.在庫締日翌々年月
         AND (((TMP1.在庫締日翌年月 = TMP1.[在庫管理年月]) OR (TMP1.在庫締日翌々年月 = TMP1.[在庫管理年月])) OR TMP1.[在庫管理年月] = '')
       )
  ) AS TMP
WHERE [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = TMP.[作成日時]
  AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = TMP.[AspitID]
  AND [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = TMP.[企業CD]
  AND [WTS_未検品一覧_ｻﾌﾞ].[伝票番号] = TMP.[伝票番号]
  AND [WTS_未検品一覧_ｻﾌﾞ].[行番号] = TMP.[行番号]

SQL;

            $parameterInfoList->addStrValue('createDateTime', $createDateTime);
            $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
            $parameterInfoList->addStrValue('zaikoNengetsu', $zaikoControl['在庫年月']);
            $parameterInfoList->addStrValue('zaikoShimeDay', $zaikoControl['在庫締日'] . '/01');
            $parameterInfoList->addIntValue('kessanDay', $zaikoControl['決算日']);
            $parameterInfoList->addIntValue('getsudoFlag', $zaikoControl['月度ﾌﾗｸﾞ']);

        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 明細系項目を元に集計系項目（明細行数・合計金額項目）更新（ソフトメリット使用時）
     *
     * @param string $createDateTime [作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkSummaryColumns_useSoftMerit($createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ] 
   SET [明細行数] = [WK_未検品一覧].[明細行数]
     , [合計金額_税抜] = [WK_未検品一覧].[合計金額_税抜]
     , [合計金額_内税込] = [WK_未検品一覧].[合計金額_内税込]
     , [合計金額_税込] = [WK_未検品一覧].[合計金額_税込]
     , [店舗合計金額_税抜] = [WK_未検品一覧].[店舗合計金額_税抜]
     , [店舗合計金額_内税込] = [WK_未検品一覧].[店舗合計金額_内税込]
     , [店舗合計金額_税込] = [WK_未検品一覧].[店舗合計金額_税込]
  FROM [WTS_未検品一覧_ｻﾌﾞ]
 INNER HASH JOIN
       (SELECT [AspitID]
             , [作成日時]
             , ISNULL([発注書兼納品書番号], 0) AS [発注書兼納品書番号]
             , COUNT(*) AS [明細行数]
             , SUM([合計金額_税抜]) AS [合計金額_税抜]
             , SUM([合計金額_内税込]) AS [合計金額_内税込]
             , SUM([合計金額_税込]) AS [合計金額_税込]
             , SUM([店舗合計金額_税抜]) AS [店舗合計金額_税抜]
             , SUM([店舗合計金額_内税込]) AS [店舗合計金額_内税込]
             , SUM([店舗合計金額_税込]) AS [店舗合計金額_税込]
             , [仕入日]
             , [店舗CD]
             , [仕入先CD]
             , CASE WHEN [発注書兼納品書番号] = 0 THEN [伝票番号] ELSE 0 END AS [伝票番号]
          FROM [WTS_未検品一覧_ｻﾌﾞ] 
         WHERE [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId
           AND [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime 
         GROUP BY 
               [AspitID]
             , [作成日時]
             , [発注書兼納品書番号]
             , [仕入日]
             , [店舗CD]
             , [仕入先CD]
             , CASE WHEN [発注書兼納品書番号] = 0 THEN [伝票番号] ELSE 0 END
       ) [WK_未検品一覧]
    ON [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = [WK_未検品一覧].[AspitID]
   AND [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = [WK_未検品一覧].[作成日時]
   AND [WTS_未検品一覧_ｻﾌﾞ].[発注書兼納品書番号] = [WK_未検品一覧].[発注書兼納品書番号]
   AND [WTS_未検品一覧_ｻﾌﾞ].[仕入日] = [WK_未検品一覧].[仕入日]
   AND [WTS_未検品一覧_ｻﾌﾞ].[店舗CD] = [WK_未検品一覧].[店舗CD]
   AND [WTS_未検品一覧_ｻﾌﾞ].[仕入先CD] = [WK_未検品一覧].[仕入先CD]
   AND CASE WHEN [WTS_未検品一覧_ｻﾌﾞ].[発注書兼納品書番号] = 0 THEN [WTS_未検品一覧_ｻﾌﾞ].[伝票番号] ELSE 0 END = [WK_未検品一覧].[伝票番号]

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber_normal(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧] SET
  [明細表示行番号] = TMP.[明細表示行番号]
FROM
   (SELECT
       [WTS_未検品一覧].[作成日時]
      ,[WTS_未検品一覧].[AspitID]
      ,[WTS_未検品一覧].[企業CD]
      ,[WTS_未検品一覧].[伝票番号]
      ,ROW_NUMBER() OVER (ORDER BY [WTS_未検品一覧].[仕入日], [WTS_未検品一覧].[店舗CD], [WTS_未検品一覧].[部門CD], [WTS_未検品一覧].[仕入先CD], [WTS_未検品一覧].[伝票番号]) AS [明細表示行番号]
    FROM [WTS_未検品一覧]
    WHERE [WTS_未検品一覧].[作成日時] = :createDateTime
      AND [WTS_未検品一覧].[AspitID] = :aspitId
   ) AS TMP
WHERE TMP.[作成日時] = [WTS_未検品一覧].[作成日時]
  AND TMP.[AspitID] = [WTS_未検品一覧].[AspitID]
  AND TMP.[企業CD] = [WTS_未検品一覧].[企業CD]
  AND TMP.[伝票番号] = [WTS_未検品一覧].[伝票番号]
SQL;

        if ($this->getAspitSession()->isSmartphone()) {
            // スマホ版レイアウトの場合
            $search = "ORDER BY [WTS_未検品一覧].[仕入日], [WTS_未検品一覧].[店舗CD], [WTS_未検品一覧].[部門CD], [WTS_未検品一覧].[仕入先CD], [WTS_未検品一覧].[伝票番号]";
            $replace = "ORDER BY [WTS_未検品一覧].[店舗CD], [WTS_未検品一覧].[部門CD], [WTS_未検品一覧].[仕入先CD], [WTS_未検品一覧].[仕入日], [WTS_未検品一覧].[伝票番号]";
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理（ソフメリ使用・発注書兼納品書No単位）
     *
     * @param string $createDateTime [作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber_hacchuNouhinNo(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ] SET
  [明細表示行番号] = TMP.[明細表示行番号]
FROM
   (SELECT
       [作成日時]
      ,[AspitID]
      ,[企業CD]
      ,[伝票番号]
      ,[行番号]
      ,DENSE_RANK() OVER (
	      ORDER BY 
              [検品指定ﾌﾗｸﾞ]
             ,[仕入日]
             ,[店舗CD]
             ,[仕入先CD]
	         ,[発注書兼納品書番号]
	         ,CASE WHEN [発注書兼納品書番号] = 0 THEN [伝票番号] ELSE 0 END
             ,ISNULL([備考],'')
             ,[出荷確定ﾌﾗｸﾞ]
             ,[買掛締ﾌﾗｸﾞ]
             ,[在庫締ﾌﾗｸﾞ]
             ,[伝票制御区分]
             ,[明細行数]
             ,[合計金額_税抜] 
             ,[合計金額_内税込]
             ,[合計金額_税込]
		) AS [明細表示行番号]
    FROM [WTS_未検品一覧_ｻﾌﾞ]
    WHERE [作成日時] = :createDateTime
      AND [AspitID] = :aspitId
   ) AS TMP
WHERE TMP.[作成日時] = [WTS_未検品一覧_ｻﾌﾞ].[作成日時]
  AND TMP.[AspitID] = [WTS_未検品一覧_ｻﾌﾞ].[AspitID]
  AND TMP.[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
  AND TMP.[伝票番号] = [WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
  AND TMP.[行番号] = [WTS_未検品一覧_ｻﾌﾞ].[行番号]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理（ソフメリ使用・明細単位）。
     *
     * @param string $createDateTime [作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber_meisai(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ] SET
  [明細表示行番号] = TMP.[明細表示行番号]
FROM
   (SELECT
       [WTS_未検品一覧_ｻﾌﾞ].[作成日時]
      ,[WTS_未検品一覧_ｻﾌﾞ].[AspitID]
      ,[WTS_未検品一覧_ｻﾌﾞ].[企業CD]
      ,[WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
      ,[WTS_未検品一覧_ｻﾌﾞ].[行番号]
      ,ROW_NUMBER() OVER (
        ORDER BY
           [WTS_未検品一覧_ｻﾌﾞ].[仕入日]
          ,[WTS_未検品一覧_ｻﾌﾞ].[店舗CD]
          ,[WTS_未検品一覧_ｻﾌﾞ].[仕入先CD]
          ,CASE WHEN [WTS_未検品一覧_ｻﾌﾞ].[発注書兼納品書番号] = 0 THEN 999999999999 ELSE [WTS_未検品一覧_ｻﾌﾞ].[発注書兼納品書番号] END
        ) AS [明細表示行番号]
    FROM [WTS_未検品一覧_ｻﾌﾞ]
    WHERE [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime
      AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId
   ) AS TMP
WHERE TMP.[作成日時] = [WTS_未検品一覧_ｻﾌﾞ].[作成日時]
  AND TMP.[AspitID] = [WTS_未検品一覧_ｻﾌﾞ].[AspitID]
  AND TMP.[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
  AND TMP.[伝票番号] = [WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
  AND TMP.[行番号] = [WTS_未検品一覧_ｻﾌﾞ].[行番号]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData_normal(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧] SET
  [検品ﾌﾗｸﾞ] = :checkFlag
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [明細表示行番号] = :rowNumber
SQL;

        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                $requestData += [
                    'rowNumber_' . $key => '',
                    'checkFlag_' . $key => 0,
                ];

                if ($this->notEmpty($requestData['rowNumber_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('rowNumber', $requestData['rowNumber_' . $key]);
                    $stmt->bindIntValue('checkFlag', $requestData['checkFlag_' . $key]);
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理（ソフメリ使用・発注書兼納品書No単位）
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData_hacchuNouhinNo(string $createDateTime, array $requestData)
    {
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                $requestData += [
                    'rowNumber_' . $key      => '',
                    'checkFlag_' . $key      => 0,
                    'shiireQuantity_' . $key => null,
                    'hacchuQuantity_' . $key => null,
                    'provideTime_' . $key    => null,
                    'targetUseDate_' . $key  => null,
                    'foodKindName_' . $key   => null,
                    'menuName_' . $key       => null,
                ];

                if ($this->notEmpty($requestData['rowNumber_' . $key])) {
                    //SQL構築
                    $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ] SET
  [検品指定ﾌﾗｸﾞ] = :checkFlag
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [明細表示行番号] = :rowNumber
SQL;

                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('rowNumber', $requestData['rowNumber_' . $key]);
                    $stmt->bindIntValue('checkFlag', $requestData['checkFlag_' . $key]);
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理（ソフメリ使用・明細単位）
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData_meisai(string $createDateTime, array $requestData)
    {
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                $requestData += [
                    'rowNumber_' . $key      => '',
                    'checkFlag_' . $key      => 0,
                    'enabledRow_' . $key     => 0,
                    'shiireQuantity_' . $key => '',
                    'hacchuQuantity_' . $key => '',
                    'provideTime_' . $key    => '0',
                    'targetUseDate_' . $key  => '',
                    'foodKindName_' . $key   => '',
                    'menuName_' . $key       => '',
                ];

                $rowData = [
                    'rowNumber'      => $requestData['rowNumber_' . $key],
                    'checkFlag'      => $requestData['checkFlag_' . $key],
                    'enabledRow'     => $requestData['enabledRow_' . $key],
                    'shiireQuantity' => $requestData['shiireQuantity_' . $key],
                    'hacchuQuantity' => $requestData['hacchuQuantity_' . $key],
                    'provideTime'    => $requestData['provideTime_' . $key],
                    'targetUseDate'  => $requestData['targetUseDate_' . $key],
                    'foodKindName'   => $requestData['foodKindName_' . $key],
                    'menuName'       => $requestData['menuName_' . $key],
                ];
                // チェックがない行は値をクリア（チェックしない行にて不適切な値が来ることを防止）
                if ($rowData['checkFlag'] !== '1') {
                    $rowData['shiireQuantity'] = '';
                    $rowData['hacchuQuantity_'] = '';
                    $rowData['provideTime_'] = '0';
                }

                if ($rowData['enabledRow'] !== '1') {
                    // チェック非活性の行はとばす
                    continue;
                }

                if ($this->notEmpty($rowData['rowNumber'])) {
                    //SQL構築
                    $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ] SET
  [検品指定ﾌﾗｸﾞ] = :checkFlag
 ,[仕入数量] = CASE WHEN :isUpdateShiireQuantity_01 = 1
                    THEN :shiireQuantity_01
                    ELSE [仕入数量]
                    END
 ,[仕入金額] = CASE WHEN :isUpdateShiireQuantity_02 = 1
                    THEN dbo.fn_金額計算_整数端数処理(:shiireQuantity_02 * [仕入単価], [合計端数桁数], [合計端数処理区分])
                    ELSE [仕入金額]
                    END
 ,[店舗仕入金額] = CASE WHEN :isUpdateShiireQuantity_03 = 1
                    THEN dbo.fn_金額計算_整数端数処理(:shiireQuantity_03 * [店舗仕入単価], [合計端数桁数], [合計端数処理区分])
                    ELSE [店舗仕入金額]
                    END
 ,[発注数量] = CASE WHEN :isUpdateHacchuQuantity = 1
                    THEN :hacchuQuantity
                    ELSE [発注数量]
                    END
 ,[提供時間CD] = CASE WHEN :isUpdateProvideTime = 1
                    THEN :provideTime
                    ELSE [提供時間CD]
                    END
 ,[実施日] = CASE WHEN :isUpdateTargetUseDate = 1
                    THEN :targetUseDate
                    ELSE [実施日]
                    END
 ,[食種名] = CASE WHEN :isUpdateFoodKindName = 1
                    THEN :foodKindName
                    ELSE [食種名]
                    END
 ,[料理名] = CASE WHEN :isUpdateMenuName = 1
                    THEN :menuName
                    ELSE [料理名]
                    END
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [明細表示行番号] = :rowNumber

SQL;

                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindIntValue('isUpdateShiireQuantity_01',
                        ($rowData['checkFlag'] === '1' && ($rowData['shiireQuantity'] !== '')) ? '1' : '0');
                    $stmt->bindDecValue('shiireQuantity_01', $rowData['shiireQuantity'] !== '' ? $rowData['shiireQuantity'] : '0');
                    $stmt->bindIntValue('isUpdateShiireQuantity_02',
                        ($rowData['checkFlag'] === '1' && ($rowData['shiireQuantity'] !== '')) ? '1' : '0');
                    $stmt->bindDecValue('shiireQuantity_02', $rowData['shiireQuantity'] !== '' ? $rowData['shiireQuantity'] : '0');
                    $stmt->bindIntValue('isUpdateShiireQuantity_03',
                        ($rowData['checkFlag'] === '1' && ($rowData['shiireQuantity'] !== '')) ? '1' : '0');
                    $stmt->bindDecValue('shiireQuantity_03', $rowData['shiireQuantity'] !== '' ? $rowData['shiireQuantity'] : '0');
                    $stmt->bindIntValue('isUpdateHacchuQuantity',
                        ($rowData['checkFlag'] === '1' && ($rowData['hacchuQuantity'] !== '')) ? '1' : '0');
                    $stmt->bindDecValue('hacchuQuantity', $rowData['hacchuQuantity'] !== '' ? $rowData['hacchuQuantity'] : '0');
                    $stmt->bindIntValue('isUpdateProvideTime',
                        ($rowData['checkFlag'] === '1' && ($rowData['provideTime']) !== '0') ? '1' : '0');
                    $stmt->bindIntValue('provideTime', $rowData['provideTime']);
                    $stmt->bindIntValue('isUpdateTargetUseDate',
                        ($rowData['checkFlag'] === '1' && $this->notEmpty($rowData['targetUseDate'])) ? '1' : '0');
                    $stmt->bindStrValue('targetUseDate', $rowData['targetUseDate']);
                    $stmt->bindIntValue('isUpdateFoodKindName',
                        ($rowData['checkFlag'] === '1' && $this->notEmpty($rowData['foodKindName'])) ? '1' : '0');
                    $stmt->bindStrValue('foodKindName', $rowData['foodKindName']);
                    $stmt->bindIntValue('isUpdateMenuName',
                        ($rowData['checkFlag'] === '1' && $this->notEmpty($rowData['menuName'])) ? '1' : '0');
                    $stmt->bindStrValue('menuName', $rowData['menuName']);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('rowNumber', $rowData['rowNumber']);
                    $stmt->bindIntValue('checkFlag', $rowData['checkFlag']);
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * 違算発生により反映されなかった入力値の更新処理（ソフメリ使用・明細単位）
     *
     * @param string $createDateTime 作成日時
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByUnregisteredRequestData_meisai(string $createDateTime, array $requestData)
    {
        $isanDenpyoList = explode(',', $requestData['isanDenpyoNoCSV']);

        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                $requestData += [
                    'checkFlag_' . $key      => 0,
                    'denpyoNo_' . $key       => '',
                    'denpyoRowNo_' . $key    => '',
                    'shiireQuantity_' . $key => '',
                    'hacchuQuantity_' . $key => '',
                    'provideTime_' . $key    => '0',
                    'targetUseDate_' . $key  => '',
                    'foodKindName_' . $key   => '',
                    'menuName_' . $key       => '',
                ];
                // チェックがない、チェック非活性の行はとばす
                if ($requestData['checkFlag_' . $key] !== '1' || $requestData['enabledRow_' . $key] !== '1') {
                    continue;
                }
                //違算発生リストと突き合わせる
                foreach ($isanDenpyoList as $item) {
                    if ($requestData['denpyoNo_' . $key] === $item) {
                        $rowData = [
                            'checkFlag'      => $requestData['checkFlag_' . $key],
                            'denpyoNo'       => $requestData['denpyoNo_' . $key],
                            'denpyoRowNo'    => $requestData['denpyoRowNo_' . $key],
                            'shiireQuantity' => $requestData['shiireQuantity_' . $key],
                            'hacchuQuantity' => $requestData['hacchuQuantity_' . $key],
                            'provideTime'    => $requestData['provideTime_' . $key],
                            'targetUseDate'  => $requestData['targetUseDate_' . $key],
                            'foodKindName'   => $requestData['foodKindName_' . $key],
                            'menuName'       => $requestData['menuName_' . $key],
                        ];

                        //SQL構築
                        $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ] SET
  [検品指定ﾌﾗｸﾞ] = :checkFlag
 ,[仕入数量] = CASE WHEN :isUpdateShiireQuantity_01 = 1
                    THEN :shiireQuantity_01
                    ELSE [仕入数量]
                    END
 ,[仕入金額] = CASE WHEN :isUpdateShiireQuantity_02 = 1
                    THEN dbo.fn_金額計算_整数端数処理(:shiireQuantity_02 * [仕入単価], [合計端数桁数], [合計端数処理区分])
                    ELSE [仕入金額]
                    END
 ,[店舗仕入金額] = CASE WHEN :isUpdateShiireQuantity_03 = 1
                    THEN dbo.fn_金額計算_整数端数処理(:shiireQuantity_03 * [店舗仕入単価], [合計端数桁数], [合計端数処理区分])
                    ELSE [店舗仕入金額]
                    END
 ,[発注数量] = CASE WHEN :isUpdateHacchuQuantity = 1
                    THEN :hacchuQuantity
                    ELSE [発注数量]
                    END
 ,[提供時間CD] = CASE WHEN :isUpdateProvideTime = 1
                    THEN :provideTime
                    ELSE [提供時間CD]
                    END
 ,[実施日] = CASE WHEN :isUpdateTargetUseDate = 1
                    THEN :targetUseDate
                    ELSE [実施日]
                    END
 ,[食種名] = CASE WHEN :isUpdateFoodKindName = 1
                    THEN :foodKindName
                    ELSE [食種名]
                    END
 ,[料理名] = CASE WHEN :isUpdateMenuName = 1
                    THEN :menuName
                    ELSE [料理名]
                    END
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [伝票番号] = :denpyoNo
  AND [行番号] = :denpyoRowNo

SQL;

                        //プリペアドステートメント
                        $stmt = $this->prepare($sql);
                        $stmt->bindIntValue('isUpdateShiireQuantity_01',
                            ($rowData['checkFlag'] === '1' && ($rowData['shiireQuantity'] !== '')) ? '1' : '0');
                        $stmt->bindDecValue('shiireQuantity_01', $rowData['shiireQuantity'] !== '' ? $rowData['shiireQuantity'] : '0');
                        $stmt->bindIntValue('isUpdateShiireQuantity_02',
                            ($rowData['checkFlag'] === '1' && ($rowData['shiireQuantity'] !== '')) ? '1' : '0');
                        $stmt->bindDecValue('shiireQuantity_02', $rowData['shiireQuantity'] !== '' ? $rowData['shiireQuantity'] : '0');
                        $stmt->bindIntValue('isUpdateShiireQuantity_03',
                            ($rowData['checkFlag'] === '1' && ($rowData['shiireQuantity'] !== '')) ? '1' : '0');
                        $stmt->bindDecValue('shiireQuantity_03', $rowData['shiireQuantity'] !== '' ? $rowData['shiireQuantity'] : '0');
                        $stmt->bindIntValue('isUpdateHacchuQuantity',
                            ($rowData['checkFlag'] === '1' && ($rowData['hacchuQuantity'] !== '')) ? '1' : '0');
                        $stmt->bindDecValue('hacchuQuantity', $rowData['hacchuQuantity'] !== '' ? $rowData['hacchuQuantity'] : '0');
                        $stmt->bindIntValue('isUpdateProvideTime',
                            ($rowData['checkFlag'] === '1' && ($rowData['provideTime']) !== '0') ? '1' : '0');
                        $stmt->bindIntValue('provideTime', $rowData['provideTime']);
                        $stmt->bindIntValue('isUpdateTargetUseDate',
                            ($rowData['checkFlag'] === '1' && $this->notEmpty($rowData['targetUseDate'])) ? '1' : '0');
                        $stmt->bindStrValue('targetUseDate', $rowData['targetUseDate']);
                        $stmt->bindIntValue('isUpdateFoodKindName',
                            ($rowData['checkFlag'] === '1' && $this->notEmpty($rowData['foodKindName'])) ? '1' : '0');
                        $stmt->bindStrValue('foodKindName', $rowData['foodKindName']);
                        $stmt->bindIntValue('isUpdateMenuName',
                            ($rowData['checkFlag'] === '1' && $this->notEmpty($rowData['menuName'])) ? '1' : '0');
                        $stmt->bindStrValue('menuName', $rowData['menuName']);
                        $stmt->bindStrValue('createDateTime', $createDateTime);
                        $stmt->bindStrValue('aspitId', $this->getAspitID());
                        $stmt->bindIntValue('denpyoNo', $rowData['denpyoNo']);
                        $stmt->bindIntValue('denpyoRowNo', $rowData['denpyoRowNo']);
                        $stmt->bindIntValue('checkFlag', $rowData['checkFlag']);
                        //更新処理
                        $stmt->executeSql();
                        continue;
                    }
                }
            }
        }
    }

    /**
     * 画面表示用のレコードを取得。
     *
     * @param string     $createDateTime 作成日時
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai_normal(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WTS_未検品一覧] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [明細表示行番号] > 0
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
  [仕入日]
 ,[店舗CD]
 ,[部門CD]
 ,[科目CD]
 ,[仕入先CD]
 ,[仕入先名]
 ,[伝票番号]
 ,[発注日]
 ,[出荷確定ﾌﾗｸﾞ]
 ,[買掛締ﾌﾗｸﾞ]
 ,[在庫締ﾌﾗｸﾞ]
 ,[伝票制御区分]
 ,[発注差異ﾌﾗｸﾞ]
 ,[検品ﾌﾗｸﾞ]
 ,[伝票起票]
 ,[摘要設定]
 ,[発注金額_税抜]
 ,[発注金額_内税込]
 ,[発注金額_税込]
 ,[伝票区分]
 ,[仕入日]
 ,[店舗名]
 ,[部門名]
 ,[仕入先名]
 ,[配送ﾊﾟﾀｰﾝ名]
 ,[発注日]
 ,[仕入先伝票番号]
 ,[備考]
 ,[明細表示行番号]
FROM [WTS_未検品一覧] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [明細表示行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
ORDER BY [明細表示行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $pagingData->data = $stmt->selectArrayData();

        return $pagingData;
    }

    /**
     * 画面表示用のレコードを取得（ソフメリ使用・発注書兼納品書No単位）
     *
     * @param string     $createDateTime 作成日時
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai_hacchuNouhinNo(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
  count(*) AS 件数
FROM (
  SELECT
    [検品指定ﾌﾗｸﾞ]
  FROM [WTS_未検品一覧_ｻﾌﾞ] WITH(NOLOCK)
  WHERE [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
    AND [明細表示行番号] > 0
  GROUP BY
     [検品指定ﾌﾗｸﾞ]
    ,[発注書兼納品書番号]
    ,[仕入日]
    ,[店舗CD]
    ,[仕入先CD]
    ,CASE WHEN [発注書兼納品書番号] = 0 THEN [伝票番号] ELSE 0 END
	,ISNULL([備考],'')
    ,[出荷確定ﾌﾗｸﾞ]
    ,[買掛締ﾌﾗｸﾞ]
    ,[在庫締ﾌﾗｸﾞ]
    ,[伝票制御区分]
    ,[明細行数]
    ,[合計金額_税抜] 
    ,[合計金額_内税込]
    ,[合計金額_税込]
) AS TMP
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
  [検品指定ﾌﾗｸﾞ]
 ,[検品ﾌﾗｸﾞ_ｻﾌﾞMF]
 ,[発注書兼納品書番号]
 ,[仕入先名]
 ,[仕入日]
 ,[店舗CD]
 ,[店舗名]
 ,[仕入先CD]
 ,[仕入先名]
 ,ISNULL([備考],'') AS [備考]
 ,[出荷確定ﾌﾗｸﾞ]
 ,[買掛締ﾌﾗｸﾞ]
 ,[在庫締ﾌﾗｸﾞ]
 ,[伝票制御区分]
 ,[明細行数]
 ,[合計金額_税抜]
 ,[合計金額_内税込]
 ,[合計金額_税込]
 ,MAX([発注書兼納品書番号]) AS [発注書兼納品書番号]
 ,MAX([発注差異ﾌﾗｸﾞ]) AS [発注差異ﾌﾗｸﾞ]
 ,[明細表示行番号]
FROM [WTS_未検品一覧_ｻﾌﾞ] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [企業CD] = :kigyoCode
  AND [明細表示行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
GROUP BY 
  [検品指定ﾌﾗｸﾞ]
 ,[検品ﾌﾗｸﾞ_ｻﾌﾞMF]
 ,[発注書兼納品書番号]
 ,[仕入日]
 ,[店舗CD]
 ,[店舗名]
 ,[仕入先CD]
 ,[仕入先名]
 ,CASE WHEN [発注書兼納品書番号] = 0 THEN [伝票番号] ELSE 0 END
 ,ISNULL([備考],'')
 ,[出荷確定ﾌﾗｸﾞ]
 ,[買掛締ﾌﾗｸﾞ]
 ,[在庫締ﾌﾗｸﾞ]
 ,[伝票制御区分]
 ,[明細行数]
 ,[合計金額_税抜] 
 ,[合計金額_内税込]
 ,[合計金額_税込]
 ,[明細表示行番号]
ORDER BY [明細表示行番号]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $pagingData->data = $stmt->selectArrayData();

        return $pagingData;
    }

    /**
     * 画面表示用のレコードを取得（ソフメリ使用・明細単位）
     *
     * @param string     $createDateTime 作成日時
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai_meisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WTS_未検品一覧_ｻﾌﾞ] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [明細表示行番号] > 0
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
  [伝票番号]
 ,[行番号]
 ,[検品指定ﾌﾗｸﾞ]
 ,[検品ﾌﾗｸﾞ_ｻﾌﾞMF]
 ,[検品ﾌﾗｸﾞ_ｻﾌﾞHF]
 ,[発注書兼納品書番号]
 ,[明細行数]
 ,[WTS_未検品一覧_ｻﾌﾞ].[店舗CD]
 ,[FC区分]
 ,[店舗名]
 ,[仕入先CD]
 ,[仕入先名]
 ,[合計金額_税抜]
 ,[合計金額_内税込]
 ,[合計金額_税込]
 ,[店舗合計金額_税抜]
 ,[店舗合計金額_内税込]
 ,[店舗合計金額_税込]
 ,[仕入日]
 ,[発注差異ﾌﾗｸﾞ]
 ,[企業食材CD]
 ,[企業食材名称]
 ,[規格]
 ,[仕入数量]
 ,[単価単位]
 ,[単価単位名称]
 ,[仕入単価] 
 ,[仕入金額]
 ,[店舗仕入単価]
 ,[店舗仕入金額]
 ,[入数]
 ,[発注数量]
 ,[発注単位名称]
 ,[WTS_未検品一覧_ｻﾌﾞ].[提供時間CD]
 ,ISNULL([提供時間名称], '無し') AS [提供時間名称]
 ,[ﾒｰｶｰ]
 ,[実施日]
 ,[食種名]
 ,[料理名]
 ,[摘要]
 ,[備考]
 ,[発注日]
 ,[出荷確定ﾌﾗｸﾞ]
 ,[買掛締ﾌﾗｸﾞ]
 ,[在庫締ﾌﾗｸﾞ]
 ,[伝票制御区分]
 ,[仕入数量_変更前]
 ,[消費税区分]
 ,[合計端数処理区分]
 ,[合計端数桁数]
 ,[消費税端数処理区分]
 ,[消費税端数桁数]
 ,[伝票区分]
 ,[出荷明細備考]
 ,[消費税率区分]
 ,[取扱終了ﾌﾗｸﾞ]
 ,CASE WHEN [発注書兼納品書番号] = 0 THEN [伝票番号] ELSE 0 END
     
 ,(SELECT 
    (CASE WHEN [新消費税開始日] <= [WTS_未検品一覧_ｻﾌﾞ].[仕入日] 
          THEN [新消費税率] 
          ELSE [旧消費税率] 
          END) 
   FROM [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK) 
   WHERE [ID] = 1) AS [税率]
     
 ,[明細表示行番号]
 ,CASE WHEN WK_精算仕入日.[精算仕入日] >= [軽減税率開始日]
       THEN CASE WHEN [消費税率区分] = 0
                 THEN '軽減'
                 ELSE ''
            END 
       ELSE ''
  END AS 消費税率区分ラベル
FROM [WTS_未検品一覧_ｻﾌﾞ] WITH(NOLOCK)
INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
   ON [M_ｺﾝﾄﾛｰﾙ].[ID] = 1
LEFT JOIN (SELECT [企業CD]
                 ,[企業伝票番号]
                 ,[精算仕入日]
             FROM [S_入出荷予定伝票HF]) AS WK_精算仕入日
  ON WK_精算仕入日.[企業CD]       = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
 AND WK_精算仕入日.[企業伝票番号] = [WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
LEFT JOIN [MNT_提供時間] WITH(NOLOCK)
  ON [MNT_提供時間].[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
 AND [MNT_提供時間].[提供時間CD] = [WTS_未検品一覧_ｻﾌﾞ].[提供時間CD]
LEFT JOIN M_店舗 WITH(NOLOCK)
  ON [M_店舗].[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
 AND [M_店舗].[店舗CD] = [WTS_未検品一覧_ｻﾌﾞ].[店舗CD]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = :kigyoCode
  AND [明細表示行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
ORDER BY [明細表示行番号]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $pagingData->data = $stmt->selectArrayData();

        return $pagingData;
    }

    /**
     * 明細部ヘッダー行のデータを取得（ソフメリ使用・明細単位）
     *
     * @param string     $createDateTime 作成日時
     * @param PagingItem $pagingData     ページネーション用
     * @return array ヘッダー行データ
     * @throws AspitDatabaseException
     */
    public function selectSearchSummary_meisai(string $createDateTime, PagingItem $pagingData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [WTS_未検品一覧_ｻﾌﾞ].[発注書兼納品書番号]
 ,[WTS_未検品一覧_ｻﾌﾞ].[仕入日]
 ,[WTS_未検品一覧_ｻﾌﾞ].[店舗CD]
 ,[WTS_未検品一覧_ｻﾌﾞ].[店舗名]
 ,[M_店舗].[FC区分]
 ,[WTS_未検品一覧_ｻﾌﾞ].[仕入先CD]
 ,[WTS_未検品一覧_ｻﾌﾞ].[仕入先名]
 ,ISNULL([WTS_未検品一覧_ｻﾌﾞ].[備考], '') AS [備考]
 ,COUNT(*) AS [明細行数]
 ,min([WTS_未検品一覧_ｻﾌﾞ].[明細表示行番号]) AS [明細表示行番号_FROM]
 ,max([WTS_未検品一覧_ｻﾌﾞ].[明細表示行番号]) AS [明細表示行番号_TO]
 ,SUM([WTS_未検品一覧_ｻﾌﾞ].[仕入金額]) AS 伝票合計金額_内税込
 ,SUM([WTS_未検品一覧_ｻﾌﾞ].[店舗仕入金額]) AS 店舗合計金額_内税込
FROM [WTS_未検品一覧_ｻﾌﾞ] WITH(NOLOCK)
LEFT JOIN [M_店舗] WITH(NOLOCK)
  ON [M_店舗].[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
 AND [M_店舗].[店舗CD] = [WTS_未検品一覧_ｻﾌﾞ].[店舗CD]
WHERE EXISTS 
  (SELECT * FROM [WTS_未検品一覧_ｻﾌﾞ] AS TMP WITH(NOLOCK)
   WHERE TMP.[作成日時] = :createDateTime
     AND TMP.[AspitID] = :aspitId
     AND TMP.[明細表示行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
     AND [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = TMP.[作成日時]
     AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = TMP.[AspitID]
     AND [WTS_未検品一覧_ｻﾌﾞ].[発注書兼納品書番号] = TMP.[発注書兼納品書番号]
     AND [WTS_未検品一覧_ｻﾌﾞ].[仕入日] = TMP.[仕入日]
     AND [WTS_未検品一覧_ｻﾌﾞ].[店舗CD] = TMP.[店舗CD]
     AND [WTS_未検品一覧_ｻﾌﾞ].[仕入先CD] = TMP.[仕入先CD]
     AND ISNULL([WTS_未検品一覧_ｻﾌﾞ].[備考], '') = ISNULL(TMP.[備考], '')
     AND [WTS_未検品一覧_ｻﾌﾞ].[明細行数] = TMP.[明細行数]
     AND [WTS_未検品一覧_ｻﾌﾞ].[合計金額_内税込] = TMP.[合計金額_内税込]
     AND (CASE WHEN [WTS_未検品一覧_ｻﾌﾞ].[発注書兼納品書番号] = 0 THEN [WTS_未検品一覧_ｻﾌﾞ].[伝票番号] ELSE 0 END)
       = (CASE WHEN TMP.[発注書兼納品書番号] = 0 THEN TMP.[伝票番号] ELSE 0 END)
  )
GROUP BY
  [WTS_未検品一覧_ｻﾌﾞ].[発注書兼納品書番号]
 ,[WTS_未検品一覧_ｻﾌﾞ].[仕入日]       
 ,[WTS_未検品一覧_ｻﾌﾞ].[店舗CD]
 ,[WTS_未検品一覧_ｻﾌﾞ].[店舗名]
 ,[M_店舗].[FC区分]
 ,[WTS_未検品一覧_ｻﾌﾞ].[仕入先CD]
 ,[WTS_未検品一覧_ｻﾌﾞ].[仕入先名]
 ,ISNULL([WTS_未検品一覧_ｻﾌﾞ].[備考], '')
 ,[WTS_未検品一覧_ｻﾌﾞ].[明細行数]
 ,[WTS_未検品一覧_ｻﾌﾞ].[合計金額_内税込]
 ,CASE WHEN [WTS_未検品一覧_ｻﾌﾞ].[発注書兼納品書番号] = 0 THEN [WTS_未検品一覧_ｻﾌﾞ].[伝票番号] ELSE 0 END
ORDER BY 
  [明細表示行番号_FROM]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $arrayData = $stmt->selectArrayData();

        $key = 0;
        $fcKubun = 0;
        foreach ($arrayData as $summary) {
            $summaryData[$key] = $summary;
            // 明細ヘッダーが明細行に挿入されるべき行を決定する
            $key += $summary['明細表示行番号_TO']
                - ($summary['明細表示行番号_FROM'] >= $pagingData->rowNumberFrom() ? $summary['明細表示行番号_FROM'] : $pagingData->rowNumberFrom())
                + 1;
            // $key 明細ヘッダーをどの行に挿入して表示されるかを表す。
            //  例）0:先頭  5:明細行の5行めの直後
            $fcKubun += $summary['FC区分'];
        }
        // FC区分 = 1の店舗が一つ以上あるかどうか
        $summaryData['店舗単価列表示'] = $fcKubun;

        return $summaryData;
    }

    /**
     * 提供時間のリストの取得
     *
     * @return array 提供時間のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectProvideTimeList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [提供時間CD]
 ,[提供時間名称]
FROM [MNT_提供時間] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $result = ['0' => '無し'];
        $result += $stmt->selectKeyValueData();
        return $result;
    }

    /**
     * 合計金額算出処理。
     *
     * @param string $createDateTime [作成日時]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTotalKingaku_normal(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
   SUM([発注金額_税抜]) AS [伝票合計金額_税抜]
  ,SUM([発注金額_内税込]) AS [伝票合計金額_内税込]
  ,SUM([発注金額_税込]) AS [伝票合計金額_税込]
FROM [WTS_未検品一覧] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //更新処理
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                '伝票合計金額_税抜'  => '0',
                '伝票合計金額_内税込' => '0',
                '伝票合計金額_税込'  => '0'
            ];
        }
    }

    /**
     * 合計金額算出処理（ソフトメリット使用時）。
     *
     * @param string $createDateTime [作成日時]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTotalKingaku_softMerit(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
   SUM([合計金額_税抜]) AS [伝票合計金額_税抜]
  ,SUM([合計金額_内税込]) AS [伝票合計金額_内税込]
  ,SUM([合計金額_税込]) AS [伝票合計金額_税込]
  ,SUM([店舗合計金額_税抜]) AS [伝票店舗合計金額_税抜]
  ,SUM([店舗合計金額_内税込]) AS [伝票店舗合計金額_内税込]
  ,SUM([店舗合計金額_税込]) AS [伝票店舗合計金額_税込]
FROM (
    SELECT
       [企業CD]
      ,[AspitID]
      ,[作成日時]
      ,CASE WHEN [発注書兼納品書番号] = 0 THEN [伝票番号] ELSE 0 END AS [伝票番号]
      ,[合計金額_税抜] 
      ,[合計金額_内税込] 
      ,[合計金額_税込]     
      ,[店舗合計金額_税抜]
      ,[店舗合計金額_内税込] 
      ,[店舗合計金額_税込] 
    FROM [WTS_未検品一覧_ｻﾌﾞ] WITH(NOLOCK) 
    GROUP BY 
       [企業CD]
      ,[AspitID]
      ,[作成日時]
      ,[発注書兼納品書番号]
      ,CASE WHEN [発注書兼納品書番号] = 0 THEN [伝票番号] ELSE 0 END 
      ,[合計金額_税抜] 
      ,[合計金額_内税込] 
      ,[合計金額_税込]
      ,[店舗合計金額_税抜]
      ,[店舗合計金額_内税込] 
      ,[店舗合計金額_税込] 
) [WTS_未検品一覧_ｻﾌﾞ]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //更新処理
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [
                '伝票合計金額_税抜'    => '0',
                '伝票合計金額_内税込'   => '0',
                '伝票合計金額_税込'    => '0',
                '伝票店舗合計金額_税抜'  => '0',
                '伝票店舗合計金額_内税込' => '0',
                '伝票店舗合計金額_税込'  => '0'
            ];
        }
    }

    /**
     * 選択フラグの存在チェック。
     *
     * @param string     $createDateTime 作成日時
     * @param PagingItem $pagingData     ページネーション用
     * @return bool true:存在する
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistCheck_normal(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [WTS_未検品一覧]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [検品ﾌﾗｸﾞ] = 1
  AND [明細表示行番号] NOT BETWEEN :rowNumberFrom AND :rowNumberTo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //更新処理
        return $stmt->selectExistData();
    }

    /**
     * 選択フラグの存在チェック（ソフトメリット使用時）。
     *
     * @param string     $createDateTime 作成日時
     * @param PagingItem $pagingData     ページネーション用
     * @return bool true:存在する
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistCheck_useSoftMerit(string $createDateTime, PagingItem $pagingData): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [WTS_未検品一覧_ｻﾌﾞ]
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [検品指定ﾌﾗｸﾞ] = 1
  AND [明細表示行番号] NOT BETWEEN :rowNumberFrom AND :rowNumberTo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //更新処理
        return $stmt->selectExistData();
    }

    //endregion

    //region updateCheckAllでの利用を想定したメソッド群

    /**
     * 選択フラグの全選択・全選択解除承認処理。
     *
     * @param string $createDateTime 作成日時
     * @param bool   $checked        true:検品フラグを「選択(1)」にする
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkCheck_normal(string $createDateTime, bool $checked): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧] SET
  [検品ﾌﾗｸﾞ] = :kenpinFlag
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [買掛締ﾌﾗｸﾞ] = 0
  AND [在庫締ﾌﾗｸﾞ] = 0
  AND [伝票制御区分] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kenpinFlag', $checked ? '1' : '0');
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * 選択フラグの全選択・全選択解除承認処理（ソフトメリット使用時）。
     *
     * @param string $createDateTime 作成日時
     * @param bool   $checked        true:検品指定フラグを「選択(1)」にする
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkCheck_useSoftMerit(string $createDateTime, bool $checked): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ] SET
  [検品指定ﾌﾗｸﾞ] = :kenpinFlag
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [買掛締ﾌﾗｸﾞ] = 0
  AND [在庫締ﾌﾗｸﾞ] = 0
  AND [伝票制御区分] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kenpinFlag', $checked ? '1' : '0');
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * 選択フラグの件数を取得（ソフメリ使用・発注書兼納品書No単位）
     *
     * @param string $createDateTime 作成日時
     * @return int 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkCheck_useSoftMerit(string $createDateTime): int
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
  count(*) AS 件数
FROM (
  SELECT
    [検品指定ﾌﾗｸﾞ]
  FROM [WTS_未検品一覧_ｻﾌﾞ] WITH(NOLOCK)
  WHERE [作成日時] = :createDateTime
    AND [AspitID] = :aspitId
    AND [明細表示行番号] > 0
  GROUP BY
     [検品指定ﾌﾗｸﾞ]
    ,[発注書兼納品書番号]
    ,[仕入日]
    ,[店舗CD]
    ,[仕入先CD]
    ,CASE WHEN [発注書兼納品書番号] = 0 THEN [伝票番号] ELSE 0 END
	,ISNULL([備考],'')
    ,[出荷確定ﾌﾗｸﾞ]
    ,[買掛締ﾌﾗｸﾞ]
    ,[在庫締ﾌﾗｸﾞ]
    ,[伝票制御区分]
    ,[明細行数]
    ,[合計金額_税抜] 
    ,[合計金額_内税込]
    ,[合計金額_税込]
) AS TMP
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        try {
            //集約結果取得
            return $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    //endregion

    //region getDenpyoExistsでの利用を想定したメソッド群

    /**
     * 伝票の存在チェック
     *
     * @param string $kigyoCode
     * @param string $tenpoCode
     * @param string $denpyoNo
     * @return bool true:表示
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistDenpyo(string $kigyoCode, string $tenpoCode, string $denpyoNo): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 * 
FROM [S_入出荷予定伝票HF] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [企業伝票番号] = :denpyoNo
  AND 検品ﾌﾗｸﾞ = 0

SQL;
        if ($this->notEmpty($tenpoCode)) {
            $sql .= '  AND [店舗CD] = :tenpoCode';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('denpyoNo', $denpyoNo);
        if ($this->notEmpty($tenpoCode)) {
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        }
        return $stmt->selectExistData();
    }

    //endregion

    //region updateKenpinでの利用を想定したメソッド群

    /**
     * 検品指定ﾌﾗｸﾞ更新処理（ソフトメリット使用時のみ行う処理）。
     *
     * 伝票番号単位で[検品指定ﾌﾗｸﾞ]が全て1のデータは[検品ﾌﾗｸﾞ_HF]を1(検品処理対象)に更新する
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkKenpinFlagHF_useSoftMerit(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WTS_未検品一覧_ｻﾌﾞ] SET
  [検品ﾌﾗｸﾞ_ｻﾌﾞHF] = TMP.[検品ﾌﾗｸﾞ_ｻﾌﾞHF]
FROM (
  SELECT 
     [AspitID]
    ,[作成日時]
    ,[企業CD]
    ,[発注書兼納品書番号]
    ,CASE WHEN [発注書兼納品書番号] = 0 
          THEN [伝票番号] 
          ELSE 0 
          END AS [伝票番号]
    ,MIN([検品指定ﾌﾗｸﾞ]) AS [検品ﾌﾗｸﾞ_ｻﾌﾞHF]
  FROM [WTS_未検品一覧_ｻﾌﾞ]
  WHERE [企業CD] = :kigyoCode
    AND [AspitID] = :aspitId
    AND [作成日時] = :createDateTime
  GROUP BY [AspitID], [作成日時], [企業CD], [発注書兼納品書番号], CASE WHEN [発注書兼納品書番号] = 0 THEN [伝票番号] ELSE 0 END
) TMP
WHERE [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = TMP.[企業CD]
  AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = TMP.[AspitID]
  AND [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = TMP.[作成日時]
  AND ([WTS_未検品一覧_ｻﾌﾞ].[伝票番号] = TMP.[伝票番号] OR TMP.[伝票番号] = 0)
  AND ([WTS_未検品一覧_ｻﾌﾞ].[発注書兼納品書番号] = TMP.[発注書兼納品書番号] OR TMP.[発注書兼納品書番号] = 0)
  AND [WTS_未検品一覧_ｻﾌﾞ].[検品ﾌﾗｸﾞ_ｻﾌﾞHF] = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 違算発生している伝票リストを抽出（ソフトメリット使用時のみ行う処理）。
     *
     * @param string $createDateTime 作成日時
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectIsanDenpyoList_useSoftMerit(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 
   TMP.[発注書兼納品書番号]
  ,TMP.[伝票番号]
FROM (
  SELECT
     [企業CD]
    ,[AspitID]
    ,[作成日時]
    ,[仕入先CD]
    ,[発注書兼納品書番号]
    ,[伝票番号]
    ,SUM([仕入金額]) AS [伝票仕入金額]
    ,SUM([店舗仕入金額]) AS [店舗伝票仕入金額]
    ,MAX([検品指定ﾌﾗｸﾞ]) AS [検品指定ﾌﾗｸﾞ]  
  FROM [WTS_未検品一覧_ｻﾌﾞ] WITH(NOLOCK)
  GROUP BY [企業CD], [AspitID], [作成日時], [仕入先CD], [発注書兼納品書番号], [伝票番号]
 ) AS TMP
LEFT JOIN [S_売上伝票HF] WITH(NOLOCK)
       ON [S_売上伝票HF].[企業CD] = TMP.[企業CD]
      AND [S_売上伝票HF].[企業伝票番号] = TMP.[伝票番号]
LEFT JOIN [M_企業仕入先] WITH(NOLOCK)
       ON [M_企業仕入先].[企業CD] = TMP.[企業CD]
      AND [M_企業仕入先].[仕入先CD] = TMP.[仕入先CD]
WHERE TMP.[作成日時] = :createDateTime
  AND TMP.[AspitID] = :aspitId
  AND TMP.[企業CD] = :kigyoCode
  AND (TMP.[店舗伝票仕入金額] <> [S_売上伝票HF].[店舗伝票合計金額]
   OR TMP.[伝票仕入金額] <> [S_売上伝票HF].[伝票合計金額])
  AND [S_売上伝票HF].[店舗伝票合計金額] IS NOT NULL     
  AND [S_売上伝票HF].[伝票合計金額] IS NOT NULL
  AND TMP.[検品指定ﾌﾗｸﾞ] = 1
  AND ([M_企業仕入先].[伝票制御区分] <> 0
   OR [M_企業仕入先].[検品制御区分] <> 0)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 検品対象の伝票番号リストを抽出。
     *
     * @param string $createDateTime 作成日時
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTargetDenpyoList(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT 
  [伝票番号]
FROM [WTS_未検品一覧] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [検品ﾌﾗｸﾞ] = 1

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        return $stmt->selectFirstCol();
    }

    /**
     * 検品対象の伝票番号リストを抽出（ソフトメリット使用時）。
     *
     * @param string $createDateTime 作成日時
     * @param array  $isanDenpyoList 違算発生伝票リスト
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTargetDenpyoList_useSoftMerit(string $createDateTime, array $isanDenpyoList): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT 
  [伝票番号]
FROM [WTS_未検品一覧_ｻﾌﾞ] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [検品ﾌﾗｸﾞ_ｻﾌﾞHF] = 1

SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        if ($this->notEmpty($isanDenpyoList)) {
            $hacchuNouhinNoList = [];
            $denpyoNoList = [];
            for ($idx = 0; $idx < count($isanDenpyoList); $idx++) {
                $parameter = 'hacchuNouhinNo_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $hacchuNouhinNoList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $isanDenpyoList[$idx]['発注書兼納品書番号']);
                $parameter = 'denpyoNo_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $denpyoNoList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $isanDenpyoList[$idx]['伝票番号']);
            }
            $sql .= '  AND [発注書兼納品書番号] NOT IN(' . implode(',', $hacchuNouhinNoList) . ')';
            $sql .= '  AND [伝票番号] NOT IN(' . implode(',', $denpyoNoList) . ')';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        return $stmt->selectFirstCol();
    }

    /**
     * 伝票登録用金額・消費税計算の共通処理に必要なデータを登録（ソフトメリット使用時のみ行う処理）。
     * 対象：W_消費税計算_伝票単位ＨF
     *
     * @param string $createDateTime   作成日時
     * @param array  $targetDenpyoList 対象伝票リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertHFDataForProcedure(string $createDateTime, array $targetDenpyoList)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_消費税計算_伝票単位HF]
  ([作成日時]
  ,[AspitID]
  ,[IN_伝票種類区分]
  ,[IN_企業CD]
  ,[IN_企業伝票番号]
  ,[IN_店舗CD]
  ,[IN_仕入先CD]
  ,[IN_仕入先営業所CD]
  ,[IN_基準日]
  ,[IN_伝票区分]
  ,[IN_返品元年月]
  ,[IN_旧税率フラグ]
  ,[IN_M企業仕入先_締日]
  ,[IN_M企業仕入先_消費税端数桁数]
  ,[IN_M企業仕入先_消費税端数処理区分]
  ,[IN_M企業仕入先_合計端数桁数]
  ,[IN_M企業仕入先_合計端数処理区分]
  ,[IN_M企業仕入先_消費税計算方法切替月度]
  ,[IN_M企業仕入先_消費税計算方法区分])
SELECT
   :createDateTime_01
  ,:aspitId_01
  ,1
  ,[S_入出荷予定伝票HF].[企業CD]
  ,[S_入出荷予定伝票HF].[企業伝票番号]
  ,[S_入出荷予定伝票HF].[店舗CD]
  ,ISNULL([S_入出荷予定伝票HF].[仕入先CD], 0)
  ,[S_入出荷予定伝票HF].[仕入先営業所CD]
  ,ISNULL([S_入出荷予定伝票HF].[精算仕入日], '')
  ,ISNULL([S_入出荷予定伝票HF].[伝票区分], 0)
  ,ISNULL([S_入出荷予定伝票HF].[返品元年月], '')
  ,[S_入出荷予定伝票HF].[旧税率ﾌﾗｸﾞ]
  ,ISNULL([M_企業仕入先].[締日], 0)
  ,ISNULL([M_企業仕入先].[消費税端数桁数], 0)
  ,ISNULL([M_企業仕入先].[消費税端数処理区分], 0)
  ,ISNULL([M_企業仕入先].[合計端数桁数], 0)
  ,ISNULL([M_企業仕入先].[合計端数処理区分], 0)
  ,[M_企業仕入先].[消費税計算方法切替月度]
  ,[M_企業仕入先].[消費税計算方法区分]
FROM (
  SELECT
     [企業CD]
    ,[伝票番号]
    ,[仕入先CD]
    ,MAX([検品指定ﾌﾗｸﾞ]) AS [検品指定ﾌﾗｸﾞ]
    ,MIN([検品ﾌﾗｸﾞ_ｻﾌﾞMF]) AS [検品ﾌﾗｸﾞ_ｻﾌﾞMF]
  FROM [WTS_未検品一覧_ｻﾌﾞ]
  WHERE [作成日時] = :createDateTime_02
    AND [AspitID] = :aspitId_02
	 GROUP BY [企業CD], [伝票番号], [仕入先CD]
	) WK
INNER JOIN [S_入出荷予定伝票HF]
         ON [S_入出荷予定伝票HF].[企業CD] = WK.[企業CD]
        AND [S_入出荷予定伝票HF].[企業伝票番号] = WK.[伝票番号]
INNER JOIN [M_企業仕入先]
         ON [M_企業仕入先].[企業CD] = WK.[企業CD]
        AND [M_企業仕入先].[仕入先CD] = WK.[仕入先CD]
WHERE WK.[検品指定ﾌﾗｸﾞ] = 1
  AND WK.[検品ﾌﾗｸﾞ_ｻﾌﾞMF] = 0

SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime_01', $createDateTime);
        $parameterInfoList->addStrValue('createDateTime_02', $createDateTime);
        $parameterInfoList->addStrValue('aspitId_01', $this->getAspitID());
        $parameterInfoList->addStrValue('aspitId_02', $this->getAspitID());

        if ($this->notEmpty($targetDenpyoList)) {
            $parameterList = [];
            for ($idx = 0; $idx < count($targetDenpyoList); $idx++) {
                $parameter = 'denpyoNo_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $parameterList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $targetDenpyoList[$idx]);
            }
            $sql .= '  AND WK.[伝票番号] IN(' . implode(',', $parameterList) . ')';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 伝票登録用金額・消費税計算の共通処理に必要なデータを登録（ソフトメリット使用時のみ行う処理）。
     * 対象：W_消費税計算_伝票単位MF
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMFDataForProcedure(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_消費税計算_伝票単位MF]
  ([作成日時]
  ,[AspitID]
  ,[IN_伝票種類区分]
  ,[IN_企業CD]
  ,[IN_企業伝票番号]
  ,[IN_行番号]
  ,[IN_企業食材CD]
  ,[IN_業者食材CD]
  ,[IN_仕入数量]
  ,[IN_店舗単価]
  ,[IN_単価]
  ,[IN_消費税区分]
  ,[IN_消費税率区分])
SELECT
   [W_消費税計算_伝票単位HF].[作成日時]
  ,[W_消費税計算_伝票単位HF].[AspitID]
  ,[W_消費税計算_伝票単位HF].[IN_伝票種類区分]
  ,[W_消費税計算_伝票単位HF].[IN_企業CD]
  ,[W_消費税計算_伝票単位HF].[IN_企業伝票番号]  
  ,[S_入出荷予定伝票MF].[行番号]
  ,ISNULL([S_入出荷予定伝票MF].[企業食材CD], '')
  ,ISNULL([S_入出荷予定伝票MF].[業者食材CD], '')
  ,CASE WHEN [検品指定ﾌﾗｸﾞ] = 1 AND [検品ﾌﾗｸﾞ_ｻﾌﾞMF] = 0
        THEN ISNULL([WTS_未検品一覧_ｻﾌﾞ].[仕入数量], 0)
        ELSE ISNULL([S_入出荷予定伝票MF].[仕入数量], 0)
        END
  ,ISNULL([S_入出荷予定伝票MF].[店舗仕入単価], 0)
  ,ISNULL([S_入出荷予定伝票MF].[仕入単価], 0)
  ,ISNULL([S_入出荷予定伝票MF].[消費税区分], 0)
  ,ISNULL([S_入出荷予定伝票MF].[消費税率区分], 0)
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
INNER JOIN [WTS_未検品一覧_ｻﾌﾞ]
         ON [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = [W_消費税計算_伝票単位HF].[作成日時]
        AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = [W_消費税計算_伝票単位HF].[AspitID]
        AND [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
        AND [WTS_未検品一覧_ｻﾌﾞ].[伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
INNER JOIN [S_入出荷予定伝票MF]
         ON [S_入出荷予定伝票MF].[企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
        AND [S_入出荷予定伝票MF].[企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
        AND [S_入出荷予定伝票MF].[行番号] = [WTS_未検品一覧_ｻﾌﾞ].[行番号]        
WHERE [W_消費税計算_伝票単位HF].[作成日時] = :createDateTime
  AND [W_消費税計算_伝票単位HF].[AspitID] = :aspitId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ストアド [PW_消費税計算_伝票単位] の実行処理。
     *
     * @param string $createDateTime 計算用ワーク登録日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function executePWTaxCalculateDenpyo(string $createDateTime)
    {
        //[PW_消費税計算_伝票単位] 作成日時, AspitID, テーブルインデックス
        $sql = 'EXECUTE [dbo].[PW_消費税計算_伝票単位] :varCreateDateTime, :varAspitId, :numTableIndex';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('varCreateDateTime', $createDateTime);
        $stmt->bindStrValue('varAspitId', $this->getAspitID());
        $stmt->bindIntValue('numTableIndex', 0);
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PW_消費税計算_伝票単位');
    }

    /**
     * OUT_店舗伝票合計金額がNULLかどうかのチェック処理
     *
     * @param string $createDateTime 計算用ワーク登録日時
     * @return bool NULLデータが存在する場合True
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsIsNullOutTenpoDenpyoSummaryKingaku($createDateTime): bool
    {
        $sql = <<<SQL
SELECT * 
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK) 
WHERE [作成日時] = :createDateTime 
  AND [AspitID] = :aspitId
  AND [OUT_店舗伝票合計金額] IS NULL
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        return $stmt->selectExistData();
    }

    /**
     * W_違算チェック_対象伝票の登録処理
     *
     * @param string $createDateTime   作成日時
     * @param array  $targetDenpyoList 対象伝票リスト
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertIsanCheckTargetDenpyo(string $createDateTime, array $targetDenpyoList): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_違算チェック_対象伝票]
(
 [作成日時]
,[AspitID]
,[企業CD]
,[企業伝票番号]
) 
SELECT 
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,:kigyoCode AS [企業CD]
,WK.[伝票番号]
FROM (
    SELECT :denpyoNumber AS [伝票番号] 
) WK
SQL;

        $suffixList = [];
        $sqlValueList = [];
        foreach ($targetDenpyoList as $index => $targetDenpyoNo) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $suffixList[$index] = $suffix;
            $sqlValueList[] = "SELECT :denpyoNumber_{$suffix} AS [伝票番号]";
        }
        $sql = str_replace('SELECT :denpyoNumber AS [伝票番号]', implode(' UNION ', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        foreach ($targetDenpyoList as $index => $targetDenpyoNo) {
            $suffix = $suffixList[$index];
            $stmt->bindIntValue('denpyoNumber_' . $suffix, $targetDenpyoNo);
        }

        return $stmt->executeSql();
    }

    /**
     * 入出荷予定伝票の更新（ソフメリ使用・発注書兼納品書No単位）
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateNyuShukkaYoteiDenpyo_hacchuNouhinN(string $createDateTime)
    {
        //システム日付取得
        $updateDateTime = date_create()->format(DateTimeUtility::DATE_TIME);

        // S_入出荷予定伝票ｻﾌﾞMF の更新
        //SQL構築
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票ｻﾌﾞMF] SET
   [検品ﾁｪｯｸﾌﾗｸﾞ] = 1
  ,[ﾕｰｻﾞID] = :userId
  ,[更新日付] = :updateDateTime
FROM [WTS_未検品一覧_ｻﾌﾞ]
WHERE [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime
  AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId
  AND [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = :kigyoCode
  AND [S_入出荷予定伝票ｻﾌﾞMF].[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
  AND [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号] = [WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
  AND [S_入出荷予定伝票ｻﾌﾞMF].[行番号] = [WTS_未検品一覧_ｻﾌﾞ].[行番号]
  AND [WTS_未検品一覧_ｻﾌﾞ].[検品指定ﾌﾗｸﾞ] = 1
  AND [WTS_未検品一覧_ｻﾌﾞ].[検品ﾌﾗｸﾞ_ｻﾌﾞMF] = 0

SQL;

        $parameterInfoList = new ParameterInfoList();
        $aspitSession = $this->getAspitSession();
        $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
        $parameterInfoList->addStrValue('updateDateTime', $updateDateTime);
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addintValue('kigyoCode', $aspitSession->workComCode());

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 入出荷予定伝票の更新（ソフメリ使用・明細単位）
     *
     * @param string $createDateTime 作成日時
     * @param array  $criteria       検索条件
     * @param array  $isanDenpyoList 違算発生伝票リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateNyuShukkaYoteiDenpyo_meisai(string $createDateTime, array $criteria, array $isanDenpyoList)
    {
        //システム日付取得
        $updateDateTime = date_create()->format(DateTimeUtility::DATE_TIME);

        // S_入出荷予定伝票ｻﾌﾞMF の更新
        //SQL構築
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票ｻﾌﾞMF] SET
   [検品ﾁｪｯｸﾌﾗｸﾞ] = 1
  ,[実施日] = [WTS_未検品一覧_ｻﾌﾞ].[実施日]
  ,[食種名] = [WTS_未検品一覧_ｻﾌﾞ].[食種名]
  ,[提供時間CD] = [WTS_未検品一覧_ｻﾌﾞ].[提供時間CD]
  ,[料理名] = [WTS_未検品一覧_ｻﾌﾞ].[料理名]
  ,[ﾕｰｻﾞID] = :userId
  ,[更新日付] = :updateDateTime
FROM [WTS_未検品一覧_ｻﾌﾞ]
WHERE [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime
  AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId
  AND [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = :kigyoCode
  AND [S_入出荷予定伝票ｻﾌﾞMF].[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
  AND [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号] = [WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
  AND [S_入出荷予定伝票ｻﾌﾞMF].[行番号] = [WTS_未検品一覧_ｻﾌﾞ].[行番号]
  AND [検品指定ﾌﾗｸﾞ] = 1
  AND [検品ﾌﾗｸﾞ_ｻﾌﾞMF] = 0

SQL;

        $parameterInfoList = new ParameterInfoList();
        $aspitSession = $this->getAspitSession();
        $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
        $parameterInfoList->addStrValue('updateDateTime', $updateDateTime);
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addintValue('kigyoCode', $aspitSession->workComCode());


        if ($this->notEmpty($isanDenpyoList)) {
            $denpyoNoList = [];
            for ($idx = 0; $idx < count($isanDenpyoList); $idx++) {
                $parameter = 'denpyoNo_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $denpyoNoList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $isanDenpyoList[$idx]['伝票番号']);
            }
            $sql .= '  AND [S_入出荷予定伝票ｻﾌﾞMF].[企業伝票番号] NOT IN(' . implode(',', $denpyoNoList) . ')';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        $stmt->executeSql();

        // S_入出荷予定伝票MF の更新
        //SQL構築
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票MF] SET
   [仕入数量] = [W_消費税計算_伝票単位MF].[IN_仕入数量]
  ,[発注数量] = [WTS_未検品一覧_ｻﾌﾞ].[発注数量]
  ,[仕入金額] = [W_消費税計算_伝票単位MF].[OUT_仕入金額]
  ,[店舗仕入金額] = [W_消費税計算_伝票単位MF].[OUT_店舗仕入金額]
  ,[税抜単価] = [W_消費税計算_伝票単位MF].[OUT_税抜単価]
  ,[店舗税抜単価] = [W_消費税計算_伝票単位MF].[OUT_店舗税抜単価]
  ,[単価消費税] = [W_消費税計算_伝票単位MF].[OUT_単価消費税]
  ,[店舗単価消費税] = [W_消費税計算_伝票単位MF].[OUT_店舗単価消費税]
  ,[ﾕｰｻﾞID] = :userId
  ,[更新日付] = :updateDateTime
FROM [W_消費税計算_伝票単位MF] WITH(NOLOCK)
LEFT JOIN [WTS_未検品一覧_ｻﾌﾞ] 
       ON [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = [W_消費税計算_伝票単位MF].[作成日時]
      AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = [W_消費税計算_伝票単位MF].[AspitID]      
      AND [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = [W_消費税計算_伝票単位MF].[IN_企業CD]
      AND [WTS_未検品一覧_ｻﾌﾞ].[伝票番号] = [W_消費税計算_伝票単位MF].[IN_企業伝票番号]
      AND [WTS_未検品一覧_ｻﾌﾞ].[行番号] = [W_消費税計算_伝票単位MF].[IN_行番号]
WHERE [W_消費税計算_伝票単位MF].[作成日時] = :createDateTime
  AND [W_消費税計算_伝票単位MF].[AspitID] = :aspitId
  AND [S_入出荷予定伝票MF].[企業CD] = [WTS_未検品一覧_ｻﾌﾞ].[企業CD]
  AND [S_入出荷予定伝票MF].[企業伝票番号] = [WTS_未検品一覧_ｻﾌﾞ].[伝票番号]
  AND [S_入出荷予定伝票MF].[行番号] = [WTS_未検品一覧_ｻﾌﾞ].[行番号]
  AND [WTS_未検品一覧_ｻﾌﾞ].[検品指定ﾌﾗｸﾞ] = 1
  AND [WTS_未検品一覧_ｻﾌﾞ].[検品ﾌﾗｸﾞ_ｻﾌﾞMF] = 0
  AND [WTS_未検品一覧_ｻﾌﾞ].[仕入数量_変更前] <> [WTS_未検品一覧_ｻﾌﾞ].[仕入数量]

SQL;

        if ($criteria['amountDisplay'] === Tsf030Define::AMOUNT_DISPLAY_TANKA) { // 数量表示 = 単価単位
            $sql = str_replace(' ,[発注数量] = [WTS_未検品一覧_ｻﾌﾞ].[発注数量]', '', $sql);
        }

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('userId', $aspitSession->logonUserId());
        $parameterInfoList->addStrValue('updateDateTime', $updateDateTime);
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        if ($this->notEmpty($isanDenpyoList)) {
            $denpyoNoList = [];
            for ($idx = 0; $idx < count($isanDenpyoList); $idx++) {
                $parameter = 'denpyoNo_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                $denpyoNoList[] = ':' . $parameter;
                $parameterInfoList->addIntValue($parameter, $isanDenpyoList[$idx]['伝票番号']);
            }
            $sql .= '  AND [S_入出荷予定伝票MF].[企業伝票番号] NOT IN(' . implode(',', $denpyoNoList) . ')';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        $stmt->executeSql();

        // S_入出荷予定伝票HF の更新
        //SQL構築
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票HF] SET
   [店舗伝票合計金額] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票合計金額]
  ,[店舗伝票外税対象金額] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額]
  ,[店舗伝票外税消費税金額] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額]
  ,[伝票合計金額] = [W_消費税計算_伝票単位HF].[OUT_伝票合計金額]
  ,[伝票外税対象金額] = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額]
  ,[伝票外税消費税金額] = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額]
  ,[旧税率ﾌﾗｸﾞ] = [W_消費税計算_伝票単位HF].[OUT_旧税率フラグ]
  ,[店舗伝票外税対象金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_標準税率対象]
  ,[店舗伝票外税対象金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税対象金額_軽減税率対象]
  ,[店舗伝票外税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_標準税率対象]
  ,[店舗伝票外税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票外税消費税金額_軽減税率対象]
  ,[伝票外税対象金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_標準税率対象]
  ,[伝票外税対象金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_伝票外税対象金額_軽減税率対象]
  ,[伝票外税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_標準税率対象]
  ,[伝票外税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_伝票外税消費税金額_軽減税率対象]
  ,[ﾕｰｻﾞID] = :userId
  ,[更新日付] = :updateDateTime  
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
LEFT JOIN [WTS_未検品一覧_ｻﾌﾞ] 
       ON [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = [W_消費税計算_伝票単位HF].[作成日時]
      AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = [W_消費税計算_伝票単位HF].[AspitID]      
      AND [WTS_未検品一覧_ｻﾌﾞ].[企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
      AND [WTS_未検品一覧_ｻﾌﾞ].[伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
WHERE [WTS_未検品一覧_ｻﾌﾞ].[作成日時] = :createDateTime
  AND [WTS_未検品一覧_ｻﾌﾞ].[AspitID] = :aspitId
  AND [S_入出荷予定伝票HF].[企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
  AND [S_入出荷予定伝票HF].[企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
  AND [WTS_未検品一覧_ｻﾌﾞ].[検品指定ﾌﾗｸﾞ] = 1
  AND [WTS_未検品一覧_ｻﾌﾞ].[検品ﾌﾗｸﾞ_ｻﾌﾞMF] = 0

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        // S_入出荷予定伝票ｻﾌﾞHF の更新

        //SQL構築
        $sql = <<<SQL
UPDATE [S_入出荷予定伝票ｻﾌﾞHF] SET
   [伝票内税消費税金額] = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額]
  ,[店舗伝票内税消費税金額] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額]
  ,[消費税率] = [W_消費税計算_伝票単位HF].[OUT_消費税率]
  ,[消費税率_軽減] = [W_消費税計算_伝票単位HF].[OUT_消費税率_軽減]
  ,[店舗伝票内税対象金額] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額]
  ,[店舗伝票内税対象金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_標準税率対象]
  ,[店舗伝票内税対象金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税対象金額_軽減税率対象]
  ,[店舗伝票内税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_標準税率対象]
  ,[店舗伝票内税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票内税消費税金額_軽減税率対象]
  ,[伝票内税対象金額] = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額]
  ,[伝票内税対象金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_標準税率対象]
  ,[伝票内税対象金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_伝票内税対象金額_軽減税率対象]
  ,[伝票内税消費税金額_標準税率対象] = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_標準税率対象]
  ,[伝票内税消費税金額_軽減税率対象] = [W_消費税計算_伝票単位HF].[OUT_伝票内税消費税金額_軽減税率対象]
  ,[伝票非課税対象金額] = [W_消費税計算_伝票単位HF].[OUT_伝票非課税対象金額]
  ,[店舗伝票非課税対象金額] = [W_消費税計算_伝票単位HF].[OUT_店舗伝票非課税対象金額]
  ,[ﾕｰｻﾞID] = :userId
  ,[更新日付] = :updateDateTime  
FROM [W_消費税計算_伝票単位HF] WITH(NOLOCK)
WHERE [作成日時] = :createDateTime
  AND [AspitID] = :aspitId
  AND [S_入出荷予定伝票ｻﾌﾞHF].[企業CD] = [W_消費税計算_伝票単位HF].[IN_企業CD]
  AND [S_入出荷予定伝票ｻﾌﾞHF].[企業伝票番号] = [W_消費税計算_伝票単位HF].[IN_企業伝票番号]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * ストアド [PS_検品在庫処理] の実行処理。
     *
     * @param array $targetDenpyoList 対象伝票リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function executePSCheckInventoryProcessing(array $targetDenpyoList)
    {
        //アクションログ出力
        $this->logger->action('Tsf030Dao->executePSCheckInventoryProcessing：検品処理実行');
        $targetDenpyoListCSV = implode(',', $targetDenpyoList);
        //[PS_検品在庫処理] 作成日時, AspitID, テーブルインデックス
        $sql = 'EXECUTE [dbo].[PS_検品在庫処理] :kigyoCode, :denpyoNum, :UserID';

        //プリペアドステートメント（本番環境でタイムアウトが発生したため、タイムアウト秒数を 120秒 に設定）
        $stmt = $this->prepare($sql, 120);
        $aspitSession = $this->getAspitSession();
        $stmt->bindStrValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('denpyoNum', $targetDenpyoListCSV);
        $stmt->bindStrValue('UserID', $aspitSession->logonUserId());
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PS_検品在庫処理');

        //アクションログ出力
        $this->logger->action('  企業CD    ：' . $aspitSession->workComCode());
        $this->logger->action('  伝票番号：' . $targetDenpyoListCSV);
        $this->logger->action('Tsf030Dao->executePSCheckInventoryProcessing：検品処理終了 [' . count($targetDenpyoList) . '件]');
    }

    /**
     * ストアド [PW_違算チェック_複数伝票] の実行処理
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function executePWIsanCheckMultipleDenpyo(string $createDateTime)
    {
        //[PW_違算チェック_複数伝票] AspitID, 作成日時
        $sql = 'EXECUTE [dbo].[PW_違算チェック_複数伝票] :varAspitId, :varCreateDateTime';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('varAspitId', $this->getAspitID());
        $stmt->bindStrValue('varCreateDateTime', $createDateTime);
        //ストアドプロシージャの実行
        $stmt->executeProcedure('PW_違算チェック_複数伝票');
    }

    //endregion

    //region kickExeDownloadでの利用を想定したメソッド群

    /**
     * ダウンロード処理中確認チェック
     *
     * @param string $patternCode
     * @param string $tenpoCode
     * @return bool true:処理中のダウンロードが存在
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistProcessingDownload(string $patternCode, string $tenpoCode): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT [ﾊﾟﾀｰﾝCD]
FROM [L_仕入実績DL定期出力結果]
WHERE [ﾊﾟﾀｰﾝCD] = :patternCode
  AND [処理終了日時] = ''
  AND [処理結果区分] = 0
  AND [店舗CD] = :tenpoCode

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //SQL実行
        return $stmt->selectExistData();
    }

    /**
     * [L_ダウンロードログF]への登録処理。
     *
     * @param string $createDateTime 作成日時
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime): string
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->insertDownloadLog($createDateTime, 'tsf030', '');
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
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

    //region waitDownloadでの利用を想定したメソッド群

    /**
     * ダウンロード処理率を取得
     *
     * @param string $shoriId 処理ID
     * @return string ダウンロード処理ステータス
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus(string $shoriId): string
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadStatus($shoriId);
    }

    //endregion

}
