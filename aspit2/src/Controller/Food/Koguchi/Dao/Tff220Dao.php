<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Koguchi\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\Food\GetsudoTrait;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;


/**
 * 「売上予算シミュレータ」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・チェックイン前にインポートの整理（Ctrl + Alt + O）とコードフォーマット（Ctrl + Alt + L）を行ってください。
 * TODO: ※テンプレートのコントローラーのインポートはちょっと多めなので、通常はインポートの整理をやらないと警告が出ると思います。
 * TODO: ・DAOクラスのSQL発行関数は原則「select」「selectExist」「insert」「update」「delete」「merge」「execute」のいずれかで命名してください。
 * TODO: ※SQLを発行しない関数は除きます。
 *
 * @category DataAccessObject
 * @version  Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */
class Tff220Dao extends BaseAspitFoodDao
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

    //region 検索画面関連のメソッド群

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
     * 損益基本マスタの存在チェック処理。
     *
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistMasterData(): bool
    {
        $sql = <<<SQL
SELECT *
  FROM [M_損益基本] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 企業店舗ごとに保存された検索条件の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array    検索条件データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchCriteria(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [実績参照期間_開始] AS targetGetsudoFrom
      ,[実績参照期間_期間] AS targetGetsudoRange
      ,[出力するシミュレータ_月予算直接入力] AS outputMonthYosanDirectInput
      ,[出力するシミュレータ_曜日別]         AS outputByDayOfWeek
      ,[出力するシミュレータ_平日週末]       AS outputByWeekdayAndHoliday
      ,[出力するシミュレータ_日別]           AS outputByDate
      ,[人件費概算入力表]     AS viewPersonalCostTable
      ,[人件費の概算集計種別] AS personalCostInputType
      ,[端数処理方法_金額] AS hasuShoriDigitKubun
      ,[端数処理方法_方法] AS hasuShoriMethodKubun
  FROM [M_売上予算シミュレータ_検索条件] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        try {
            //単一項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }
    //endregion

    //region 明細画面関連のメソッド群

    /**
     * 引継値から導出値を求める。
     *
     * @param array $requestData 画面引継値
     * @return array targetGetsudoFromYMD(開始日)、targetGetsudoToYMD(終了日)、targetDateCount(日数)を要素に持つ配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectAdditionalData(array $requestData): array
    {
        //・締日、月度フラグを取得
        $sql = <<<SQL
SELECT [締日]
      ,月度ﾌﾗｸﾞ
  FROM [M_企業] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));

        //SQL実行
        try {
            $kigyoData = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }

        //・開始月度、終了月度から開始日、終了日、日数を求める。
        $getsudoFrom = $this->getGetsudoDate($requestData['targetGetsudoFromYM'], $kigyoData['締日'], $kigyoData['月度ﾌﾗｸﾞ']);
        $getsudoTo = $this->getGetsudoDate($requestData['targetGetsudoToYM'], $kigyoData['締日'], $kigyoData['月度ﾌﾗｸﾞ']);
        $dateDiff = date_create($getsudoFrom['from'])->diff(date_create($getsudoTo['to']))->days;

        return [
            'targetGetsudoFromYMD' => $getsudoFrom['from'],
            'targetGetsudoToYMD'   => $getsudoTo['to'],
            'targetDateCount'      => $dateDiff,
        ];
    }

    /**
     * 検索条件の登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $searchDateTime 検索日時
     * @return int 処理件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function mergeSearchCriteria(array $requestData, string $searchDateTime): int
    {
        $sql = <<<SQL
 MERGE INTO [M_売上予算シミュレータ_検索条件]
 USING (
        SELECT :kigyoCode                   AS 企業CD
              ,:tenpoCode                   AS 店舗CD
              ,:targetGetsudoFrom           AS 実績参照期間_開始
              ,:targetGetsudoRange          AS 実績参照期間_期間
              ,:outputMonthYosanDirectInput AS 出力するシミュレータ_月予算直接入力
              ,:outputByDayOfWeek           AS 出力するシミュレータ_曜日別
              ,:outputByWeekdayAndHoliday   AS 出力するシミュレータ_平日週末
              ,:outputByDate                AS 出力するシミュレータ_日別
              ,:viewPersonalCostTable       AS 人件費概算入力表
              ,:personalCostInputType       AS 人件費の概算集計種別
              ,:hasuShoriDigitKubun         AS 端数処理方法_金額
              ,:hasuShoriMethodKubun        AS 端数処理方法_方法
              ,:userId                      AS ユーザID
              ,:updateDateTime              AS 更新日付
       ) AS WK_画面入力値
    ON [M_売上予算シミュレータ_検索条件].[企業CD] = WK_画面入力値.企業CD
   AND [M_売上予算シミュレータ_検索条件].[店舗CD] = WK_画面入力値.店舗CD
  WHEN MATCHED THEN
UPDATE SET
        [実績参照期間_開始]                   = WK_画面入力値.実績参照期間_開始
       ,[実績参照期間_期間]                   = WK_画面入力値.実績参照期間_期間
       ,[出力するシミュレータ_月予算直接入力] = WK_画面入力値.出力するシミュレータ_月予算直接入力
       ,[出力するシミュレータ_曜日別]         = WK_画面入力値.出力するシミュレータ_曜日別
       ,[出力するシミュレータ_平日週末]       = WK_画面入力値.出力するシミュレータ_平日週末
       ,[出力するシミュレータ_日別]           = WK_画面入力値.出力するシミュレータ_日別
       ,[人件費概算入力表]                    = WK_画面入力値.人件費概算入力表
       ,[人件費の概算集計種別]                = WK_画面入力値.人件費の概算集計種別
       ,[端数処理方法_金額]                   = WK_画面入力値.端数処理方法_金額
       ,[端数処理方法_方法]                   = WK_画面入力値.端数処理方法_方法
       ,[ユーザID]                            = WK_画面入力値.ユーザID
       ,[更新日付]                            = WK_画面入力値.更新日付
  WHEN NOT MATCHED THEN
INSERT
       (
        [企業CD]
       ,[店舗CD]
       ,[実績参照期間_開始]
       ,[実績参照期間_期間]
       ,[出力するシミュレータ_月予算直接入力]
       ,[出力するシミュレータ_曜日別]        
       ,[出力するシミュレータ_平日週末]      
       ,[出力するシミュレータ_日別]          
       ,[人件費概算入力表]    
       ,[人件費の概算集計種別]
       ,[端数処理方法_金額]
       ,[端数処理方法_方法]
       ,[ユーザID]
       ,[更新日付]
       )
VALUES (
        WK_画面入力値.企業CD
       ,WK_画面入力値.店舗CD
       ,WK_画面入力値.実績参照期間_開始
       ,WK_画面入力値.実績参照期間_期間
       ,WK_画面入力値.出力するシミュレータ_月予算直接入力
       ,WK_画面入力値.出力するシミュレータ_曜日別        
       ,WK_画面入力値.出力するシミュレータ_平日週末      
       ,WK_画面入力値.出力するシミュレータ_日別          
       ,WK_画面入力値.人件費概算入力表    
       ,WK_画面入力値.人件費の概算集計種別
       ,WK_画面入力値.端数処理方法_金額
       ,WK_画面入力値.端数処理方法_方法
       ,WK_画面入力値.ユーザID
       ,WK_画面入力値.更新日付
       );
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindIntValue('targetGetsudoFrom', $requestData['targetGetsudoFrom']);
        $stmt->bindIntValue('targetGetsudoRange', $requestData['targetGetsudoRange']);
        $stmt->bindIntValue('outputMonthYosanDirectInput', $requestData['outputMonthYosanDirectInput']);
        $stmt->bindIntValue('outputByDayOfWeek', $requestData['outputByDayOfWeek']);
        $stmt->bindIntValue('outputByWeekdayAndHoliday', $requestData['outputByWeekdayAndHoliday']);
        $stmt->bindIntValue('outputByDate', $requestData['outputByDate']);
        $stmt->bindIntValue('viewPersonalCostTable', $requestData['viewPersonalCostTable']);
        $stmt->bindIntValue('personalCostInputType', $requestData['personalCostInputType']);
        $stmt->bindIntValue('hasuShoriDigitKubun', $requestData['hasuShoriDigitKubun']);
        $stmt->bindIntValue('hasuShoriMethodKubun', $requestData['hasuShoriMethodKubun']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $searchDateTime);

        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * 月テーブル用のデータ取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 月テーブルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMonthYosanData(array $requestData): array
    {
        $monthYosanData = ['月度' => $requestData['yosanCalculateYM']];
        //・過去実績平均の取得
        $sql = <<<SQL
SELECT CONVERT(varchar, ROUND(SUM([A_日別売上F].[総売上]) / :targetGetsudoRange_01, 0)) AS 売上
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上予算F].[金額]), 0) / :targetGetsudoRange_02, 0)) AS 予算
      ,CONVERT(varchar, ROUND(SUM([A_日別売上F].[客数]) / :targetGetsudoRange_03, 0)) AS 客数
      ,[M_店舗].[席数] AS 客数
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[客数])   / NULLIF(:targetGetsudoDateCount * [M_店舗].[席数], 0), 0), 2)) AS 回転率
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]) / NULLIF(SUM([A_日別売上F].[客数]), 0), 0), 0)) AS 客単価
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]) / NULLIF(SUM([A_日別売上予算F].[金額]), 0), 0), 0)) AS 達成率
  FROM [A_日別売上F]
  LEFT JOIN [A_日別売上予算F]
    ON [A_日別売上予算F].[企業CD] = [A_日別売上F].[企業CD]
   AND [A_日別売上予算F].[店舗CD] = [A_日別売上F].[店舗CD]
   AND [A_日別売上予算F].[売上日] = [A_日別売上F].[売上日]
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [A_日別売上F].[企業CD]
   AND [M_店舗].[店舗CD] = [A_日別売上F].[店舗CD]
 WHERE [A_日別売上F].[企業CD]  = :kigyoCode
   AND [A_日別売上F].[店舗CD]  = :tenpoCode
   AND [A_日別売上F].[売上日] >= :targetGetsudoFromYMD
   AND [A_日別売上F].[売上日] <= :targetGetsudoToYMD
 GROUP BY
       [M_店舗].[席数]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('targetGetsudoRange_01', $requestData['targetGetsudoRange']);
        $stmt->bindIntValue('targetGetsudoRange_02', $requestData['targetGetsudoRange']);
        $stmt->bindIntValue('targetGetsudoRange_03', $requestData['targetGetsudoRange']);
        $stmt->bindIntValue('targetGetsudoDateCount', $requestData['targetDateCount']);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('targetGetsudoFromYMD', $requestData['targetGetsudoFromYMD']);
        $stmt->bindStrValue('targetGetsudoToYMD', $requestData['targetGetsudoToYMD']);

        //SQL実行
        try {
            $monthYosanData['過去実績平均'] = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $monthYosanData['過去実績平均'] = [];
        }

        //・シミュレータ毎の予算の取得
        $simulatorList = [
            'monthYosanDirectInput' => $requestData['outputMonthYosanDirectInput'] ? 1 : 0,
            'dayOfWeek'             => $requestData['outputByDayOfWeek'] ? 2 : 0,
            'weekdayAndHoliday'     => $requestData['outputByWeekdayAndHoliday'] ? 3 : 0,
            'date'                  => $requestData['outputByDate'] ? 4 : 0,
        ];
        $sql = <<<SQL
SELECT F_結果.[採用フラグ]
      ,F_結果.[入力項目]
      ,F_結果.[日別割り振り区分]
      ,F_結果.[客数伸び率]
      ,F_結果.[客数]
      ,F_結果.[回転率]
      ,F_結果.[客単価加減値]
      ,F_結果.[客単価]
      ,F_結果.[予算伸び率]
      ,F_結果.[売上予算]
      ,F_結果.[人件費率]
      ,ISNULL(F_備考.[備考], '')
  FROM [F_店舗別月度売上予算シミュレータ結果] AS F_結果
  LEFT JOIN [F_店舗別月度売上予算シミュレータ結果_備考] AS F_備考
    ON F_備考.[企業CD]   = F_結果.[企業CD]
   AND F_備考.[店舗CD]   = F_結果.[店舗CD]
   AND F_備考.[売上年月] = F_結果.[売上年月]
 WHERE F_結果.[企業CD]           = :kigyoCode
   AND F_結果.[店舗CD]           = :tenpoCode
   AND F_結果.[売上年月]         = :yosanCalculateYM
   AND F_結果.[シミュレータ種別] = :simulatorId
SQL;
        foreach ($simulatorList as $simulatorName => $simulatorId) {
            if ($simulatorId > 0) {
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
                $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
                $stmt->bindStrValue('yosanCalculateYM', $requestData['yosanCalculateYM']);
                $stmt->bindIntValue('simulatorId', $simulatorId);

                //SQL実行
                try {
                    $monthYosanData['予算'][$simulatorName] = $stmt->selectFirstRow();
                } catch (AspitNoRecordException $e) {
                    $monthYosanData['予算'][$simulatorName] = [];
                }
            }
        }

        return $monthYosanData;
    }

    /**
     * 詳細テーブル 過去実績平均用のデータ取得処理（曜日別）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 詳細テーブルデータ（曜日別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDayOfWeekOldData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [Z_年月日].[曜日区分]
      ,COUNT(*) AS 日数
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]), 0)   / COUNT(*), 0)) AS 売上
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上予算F].[金額]), 0) / COUNT(*), 0)) AS 予算
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[客数]), 0)     / COUNT(*), 0)) AS 客数
      ,[M_店舗].[席数]
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[客数])   / NULLIF(COUNT(*) * [M_店舗].[席数], 0), 0), 2)) AS 回転率
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]) / NULLIF(COUNT(*) * SUM([A_日別売上F].[客数]) * COUNT(*), 0), 0), 0)) AS 客単価
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]) / NULLIF(COUNT(*) * SUM([A_日別売上予算F].[金額]) * COUNT(*), 0), 0), 2)) AS 達成率
  FROM [Z_年月日]
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = :kigyoCode
   AND [M_店舗].[店舗CD] = :tenpoCode
  LEFT JOIN [A_日別売上F]
    ON [A_日別売上F].[企業CD]  = [M_店舗].[企業CD]
   AND [A_日別売上F].[店舗CD]  = [M_店舗].[店舗CD]
   AND [A_日別売上F].[売上日] = [Z_年月日].[年月日]
  LEFT JOIN [A_日別売上予算F]
    ON [A_日別売上予算F].[企業CD] = [A_日別売上F].[企業CD]
   AND [A_日別売上予算F].[店舗CD] = [A_日別売上F].[店舗CD]
   AND [A_日別売上予算F].[売上日] = [A_日別売上F].[売上日]
 WHERE [Z_年月日].[年月日] >= :targetGetsudoFromYMD
   AND [Z_年月日].[年月日] <= :targetGetsudoToYMD
 GROUP BY
       [Z_年月日].[曜日区分]
      ,[M_店舗].[席数]
 ORDER BY 
       [Z_年月日].[曜日区分]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('targetGetsudoFromYMD', $requestData['targetGetsudoFromYMD']);
        $stmt->bindStrValue('targetGetsudoToYMD', $requestData['targetGetsudoToYMD']);

        //SQL実行
        $result = $stmt->selectArrayData();

        //抽出結果を整理して返却
        $return = [];
        foreach ($result as $row) {
            $return += [
                $row['曜日区分'] => [
                    '曜日'     => DateTimeUtility::WEEKDAYS_SHORT[$row['曜日区分'] - 1],
                    '日数'     => $row['日数'],
                    '過去実績平均' => [
                        '売上'  => $row['売上'],
                        '予算'  => $row['予算'],
                        '客数'  => $row['客数'],
                        '席数'  => $row['席数'],
                        '回転率' => $row['回転率'],
                        '客単価' => $row['客単価'],
                        '達成率' => $row['達成率'],
                    ],
                ],
            ];
        }
        return $return;
    }

    /**
     * 詳細テーブル 予算用のデータ取得処理（曜日別）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $oldData     過去実績平均データ
     * @return array 詳細テーブルデータ（曜日別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDayOfWeekYosanData(array $requestData, array $oldData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [曜日区分]
      ,[客数伸び率]
      ,[客数]
      ,[回転率]
      ,[客単価加減値]
      ,[客単価]
      ,[予算伸び率]
      ,[売上予算]
      ,[構成比]
      ,[人件費率]
  FROM [F_店舗別月度売上予算シミュレータ結果_曜日別]
 WHERE [企業CD]   = :kigyoCode
   AND [店舗CD]   = :tenpoCode
   AND [売上年月] = :yosanCalculateYM
 ORDER BY
       [曜日区分]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('yosanCalculateYM', $requestData['yosanCalculateYM']);

        //SQL実行
        $result = $stmt->selectArrayData();

        //抽出結果を取得済みの過去実績平均データに追加して返却。
        foreach ($oldData as &$oldRow) {
            foreach ($result as $resultRow) {
                if ($oldRow['曜日区分'] === $resultRow['曜日区分']) {
                    $oldRow += [
                        '予算' => [
                            '客数伸び率'  => $resultRow['客数伸び率'],
                            '客数'     => $resultRow['客数'],
                            '回転率'    => $resultRow['回転率'],
                            '客単価加減値' => $resultRow['客単価加減値'],
                            '客単価'    => $resultRow['客単価'],
                            '予算伸び率'  => $resultRow['予算伸び率'],
                            '売上予算'   => $resultRow['売上予算'],
                            '構成比'    => $resultRow['構成比'],
                            '人件費率'   => $resultRow['人件費率'],
                        ],
                    ];
                    break;
                }
            }
            //未セットなら初期化
            $oldRow += ['予算' => []];
        }
        return $oldData;
    }

    /**
     * 詳細テーブル用のデータ取得処理（平日週末別）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 詳細テーブルデータ（平日週末別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWeekdayAndHolidayData(array $requestData): array
    {
        //・過去実績平均の取得
        //1：平日、2：休日、3：祝日、4：祝前日 とする。
        $sql = <<<SQL
SELECT CASE [Z_年月日].[祝日祝前日区分] WHEN 0
            THEN CASE WHEN [Z_年月日].[休日区分] = 0
                      THEN 1 ELSE 2
                 END
            WHEN 1 THEN 3
            WHEN 2 THEN 4
            ELSE CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1
                      THEN 3 ELSE 4
                 END
       END AS 平日週末区分
      ,COUNT(*) AS 日数
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]), 0)   / COUNT(*), 0)) AS 売上
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上予算F].[金額]), 0) / COUNT(*), 0)) AS 予算
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[客数]), 0)     / COUNT(*), 0)) AS 客数
      ,[M_店舗].[席数]
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[客数])   / NULLIF(COUNT(*) * [M_店舗].[席数], 0), 0), 2)) AS 回転率
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]) / NULLIF(COUNT(*) * SUM([A_日別売上F].[客数]) * COUNT(*), 0), 0), 0)) AS 客単価
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]) / NULLIF(COUNT(*) * SUM([A_日別売上予算F].[金額]) * COUNT(*), 0), 0), 2)) AS 達成率
  FROM [Z_年月日]
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = :kigyoCode
   AND [M_店舗].[店舗CD] = :tenpoCode
  LEFT JOIN [A_日別売上F]
    ON [A_日別売上F].[企業CD] = [M_店舗].[企業CD]
   AND [A_日別売上F].[店舗CD] = [M_店舗].[店舗CD]
   AND [A_日別売上F].[売上日] = [Z_年月日].[年月日]
  LEFT JOIN [A_日別売上予算F]
    ON [A_日別売上予算F].[企業CD] = [A_日別売上F].[企業CD]
   AND [A_日別売上予算F].[店舗CD] = [A_日別売上F].[店舗CD]
   AND [A_日別売上予算F].[売上日] = [A_日別売上F].[売上日]
  LEFT JOIN [M_環境設定_売上_基本設定] WITH(NOLOCK)
    ON [M_環境設定_売上_基本設定].[企業CD] = [A_日別売上F].[企業CD]
 WHERE [Z_年月日].[年月日] >= :targetGetsudoFromYMD
   AND [Z_年月日].[年月日] <= :targetGetsudoToYMD
 GROUP BY
       CASE WHEN [Z_年月日].[祝日祝前日区分] = 0
            THEN CASE WHEN [Z_年月日].[休日区分] = 0
                      THEN 1 ELSE 2
                 END
            WHEN [Z_年月日].[祝日祝前日区分] = 1
            THEN 3
            WHEN [Z_年月日].[祝日祝前日区分] = 2
            THEN 4
            ELSE CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1
                      THEN 3 ELSE 4
                 END
       END
      ,[M_店舗].[席数]
 ORDER BY 
       CASE WHEN [Z_年月日].[祝日祝前日区分] = 0
            THEN CASE WHEN [Z_年月日].[休日区分] = 0
                      THEN 1 ELSE 2
                 END
            WHEN [Z_年月日].[祝日祝前日区分] = 1
            THEN 3
            WHEN [Z_年月日].[祝日祝前日区分] = 2
            THEN 4
            ELSE CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1
                      THEN 3 ELSE 4
                 END
       END
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('targetGetsudoFromYMD', $requestData['targetGetsudoFromYMD']);
        $stmt->bindStrValue('targetGetsudoToYMD', $requestData['targetGetsudoToYMD']);

        //SQL実行
        $oldData = $stmt->selectArrayData();

        //・予算の取得
        $sql = <<<SQL
SELECT [平日週末区分]
      ,[客数伸び率]
      ,[客数]
      ,[回転率]
      ,[客単価加減値]
      ,[客単価]
      ,[予算伸び率]
      ,[売上予算]
      ,[構成比]
      ,[人件費率]
  FROM [F_店舗別月度売上予算シミュレータ結果_平日週末別]
 WHERE [企業CD]   = :kigyoCode
   AND [店舗CD]   = :tenpoCode
   AND [売上年月] = :yosanCalculateYM
 ORDER BY
       [平日週末区分]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('yosanCalculateYM', $requestData['yosanCalculateYM']);

        //SQL実行
        $yosanData = $stmt->selectArrayData();

        //抽出結果を整理して返却
        $return = [];
        $kubunList = [1 => '平日', 2 => '休日', 3 => '祝日', 4 => '祝前日'];
        foreach ($oldData as $oldRow) {
            $return += [
                $oldRow['平日週末区分'] => [
                    '平日週末区分' => $kubunList[$oldRow['平日週末区分']],
                    '日数'     => $oldRow['日数'],
                    '過去実績平均' => [
                        '売上'  => $oldRow['売上'],
                        '予算'  => $oldRow['予算'],
                        '客数'  => $oldRow['客数'],
                        '席数'  => $oldRow['席数'],
                        '回転率' => $oldRow['回転率'],
                        '客単価' => $oldRow['客単価'],
                        '達成率' => $oldRow['達成率'],
                    ]
                ],
            ];
            foreach ($yosanData as $yosanRow) {
                if ($oldData['平日週末区分'] === $yosanRow['平日週末区分']) {
                    $return[$yosanRow['平日週末区分']] += [
                        '予算' => [
                            '平日週末区分' => $yosanRow['平日週末区分'],
                            '客数伸び率'  => $yosanRow['客数伸び率'],
                            '客数'     => $yosanRow['客数'],
                            '回転率'    => $yosanRow['回転率'],
                            '客単価加減値' => $yosanRow['客単価加減値'],
                            '客単価'    => $yosanRow['客単価'],
                            '予算伸び率'  => $yosanRow['予算伸び率'],
                            '売上予算'   => $yosanRow['売上予算'],
                            '構成比'    => $yosanRow['構成比'],
                            '人件費率'   => $yosanRow['人件費率']
                        ]
                    ];
                }
                //未セットなら初期化
                $return[$oldRow['平日週末区分']] += ['予算' => []];
            }
        }
        return $return;
    }

    /**
     * 詳細テーブル用のデータ取得処理（日別）。
     *
     * @param array  $requestData          画面からのリクエストデータ
     * @param string $calculateByDateKubun 日別割り振り区分（1：曜日別に割り振り、2：平日週末別に割り振り）
     * @return array 詳細テーブルデータ（日別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDateData(array $requestData, string $calculateByDateKubun): array
    {
        //・過去実績平均の取得
        $sql = <<<SQL
SELECT 0 AS 曜日区分
      ,0 AS 平日週末区分
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]), 0)   / COUNT(*), 0)) AS 売上
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上予算F].[金額]), 0) / COUNT(*), 0)) AS 予算
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[客数]), 0)     / COUNT(*), 0)) AS 客数
      ,[M_店舗].[席数]
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[客数])   / NULLIF(COUNT(*) * [M_店舗].[席数], 0), 0), 2)) AS 回転率
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]) / NULLIF(COUNT(*) * SUM([A_日別売上F].[客数]) * COUNT(*), 0), 0), 0)) AS 客単価
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]) / NULLIF(COUNT(*) * SUM([A_日別売上予算F].[金額]) * COUNT(*), 0), 0), 2)) AS 達成率
  FROM [Z_年月日]
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = :kigyoCode
   AND [M_店舗].[店舗CD] = :tenpoCode
  LEFT JOIN [A_日別売上F]
    ON [A_日別売上F].[企業CD] = [M_店舗].[企業CD]
   AND [A_日別売上F].[店舗CD] = [M_店舗].[店舗CD]
   AND [A_日別売上F].[売上日] = [Z_年月日].[年月日]
  LEFT JOIN [A_日別売上予算F]
    ON [A_日別売上予算F].[企業CD] = [A_日別売上F].[企業CD]
   AND [A_日別売上予算F].[店舗CD] = [A_日別売上F].[店舗CD]
   AND [A_日別売上予算F].[売上日] = [A_日別売上F].[売上日]
  LEFT JOIN [M_環境設定_売上_基本設定] WITH(NOLOCK)
    ON [M_環境設定_売上_基本設定].[企業CD] = [A_日別売上F].[企業CD]
 WHERE [Z_年月日].[年月日] >= :targetGetsudoFromYMD
   AND [Z_年月日].[年月日] <= :targetGetsudoToYMD
 GROUP BY
       [M_店舗].[席数]
SQL;
        //日別割り振り区分に応じてグループ化する項目を有効化する
        if ($calculateByDateKubun === '1') {
            //曜日別
            $search = '0 AS 曜日区分';
            $replace = '[Z_年月日].[曜日区分]';
        } else {
            //平日週末別
            $search = '0 AS 平日週末区分';
            $replace = <<<PARTS
CASE [Z_年月日].[祝日祝前日区分] WHEN 0
     THEN CASE WHEN [Z_年月日].[休日区分] = 0
               THEN 1 ELSE 2
          END
     WHEN 1 THEN 3
     WHEN 2 THEN 4
     ELSE CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1
               THEN 3 ELSE 4
          END
END AS 平日週末区分
PARTS;
        }
        //GROUP BY と ORDER BY の項目追加
        $sql .= ',' . $replace;
        $sql .= ' ORDER BY ' . $replace;
        //集計項目の置き換え
        $sql = str_replace($search, $replace, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('targetGetsudoFromYMD', $requestData['targetGetsudoFromYMD']);
        $stmt->bindStrValue('targetGetsudoToYMD', $requestData['targetGetsudoToYMD']);

        //SQL実行
        $oldData = $stmt->selectArrayData();

        //・予算の取得
        $sql = <<<SQL
SELECT [売上年月日]
      ,[客数伸び率]
      ,[客数]
      ,[回転率]
      ,[客単価加減値]
      ,[客単価]
      ,[予算伸び率]
      ,[売上予算]
      ,[構成比]
      ,[人件費率]
  FROM [F_店舗別月度売上予算シミュレータ結果_日別]
 WHERE [企業CD]   = :kigyoCode
   AND [店舗CD]   = :tenpoCode
   AND [売上年月] = :yosanCalculateYM
 ORDER BY
       [売上年月日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('yosanCalculateYM', $requestData['yosanCalculateYM']);

        //SQL実行
        $yosanData = $stmt->selectArrayData();

        //抽出結果を整理して返却
        $return = [];
        foreach ($oldData as $oldRow) {
            $oldKey = $calculateByDateKubun === '1' ? $oldRow['曜日区分'] : $oldRow['平日週末区分'];
            $return += [
                $oldKey => [
                    '曜日'     => (int)$oldRow['曜日区分'] > 0 ? DateTimeUtility::WEEKDAYS_SHORT[$oldRow['曜日区分'] - 1] : '',
                    '平日週末区分' => $oldRow['平日週末区分'],
                    '過去実績平均' => [
                        '売上'  => $oldRow['売上'],
                        '予算'  => $oldRow['予算'],
                        '客数'  => $oldRow['客数'],
                        '席数'  => $oldRow['席数'],
                        '回転率' => $oldRow['回転率'],
                        '客単価' => $oldRow['客単価'],
                        '達成率' => $oldRow['達成率'],
                    ]
                ],
            ];
            foreach ($yosanData as $yosanRow) {
                $yosanKey = $calculateByDateKubun === '1' ? $yosanRow['曜日区分'] : $yosanRow['平日週末区分'];
                if ($oldKey === $yosanKey) {
                    $return[$yosanKey] += [
                        '予算' => [
                            '平日週末区分' => $yosanRow['平日週末区分'],
                            '客数伸び率'  => $yosanRow['客数伸び率'],
                            '客数'     => $yosanRow['客数'],
                            '回転率'    => $yosanRow['回転率'],
                            '客単価加減値' => $yosanRow['客単価加減値'],
                            '客単価'    => $yosanRow['客単価'],
                            '予算伸び率'  => $yosanRow['予算伸び率'],
                            '売上予算'   => $yosanRow['売上予算'],
                            '構成比'    => $yosanRow['構成比'],
                            '人件費率'   => $yosanRow['人件費率']
                        ]
                    ];
                }
                //未セットなら初期化
                $return[$oldKey] += ['予算' => []];
            }
        }
        return $return;
    }

    /**
     * 人件費概算入力表用のデータ取得処理（曜日別）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 人件費概算入力表データ（曜日別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPersonalCostDataByDayOfWeek(array $requestData): array
    {
        $sql = <<<SQL
SELECT [曜日区分]
      ,[人数]
      ,[平均時給]
      ,[日数]
      ,CONVERT(varchar, [平均時間])
      ,[1日あたりの金額]
      ,[概算金額]
  FROM [F_店舗別月度人件費概算_曜日別]
 WHERE [企業CD]   = :kigyoCode
   AND [店舗CD]   = :tenpoCode
   AND [売上年月] = :yosanCalculateYM
 ORDER BY
       [曜日区分]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('yosanCalculateYM', $requestData['yosanCalculateYM']);

        //SQL実行
        $result = $stmt->selectArrayData();

        //抽出結果を整理して返却
        $return = [];
        foreach (DateTimeUtility::WEEKDAYS_SHORT as $key => $weekDayName) {
            foreach ($result as $row) {
                if ($key - 1 == $row['曜日区分']) {
                    $return += [
                        $weekDayName => [
                            '人数'       => $row['人数'],
                            '平均時給'     => $row['平均時給'],
                            '日数'       => $row['日数'],
                            '平均時間'     => $row['平均時間'],
                            '1日あたりの金額' => $row['1日あたりの金額'],
                            '概算金額'     => $row['概算金額'],
                        ]
                    ];
                    break;
                }
            }
            //未セットなら初期化
            $return += [$weekDayName => []];
        }
        return $return;
    }

    /**
     * 人件費概算入力表用のデータ取得処理（平日週末別）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 人件費概算入力表データ（平日週末別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPersonalCostDataByWeekdayAndHoliday(array $requestData): array
    {
        $sql = <<<SQL
SELECT [平日週末区分]
      ,[人数]
      ,[平均時給]
      ,[日数]
      ,CONVERT(varchar, [平均時間])
      ,[1日あたりの金額]
      ,[概算金額]
  FROM [F_店舗別月度人件費概算_平日週末別]
 WHERE [企業CD]   = :kigyoCode
   AND [店舗CD]   = :tenpoCode
   AND [売上年月] = :yosanCalculateYM
 ORDER BY
       [平日週末区分]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('yosanCalculateYM', $requestData['yosanCalculateYM']);

        //SQL実行
        $result = $stmt->selectArrayData();

        //抽出結果を整理して返却
        $return = [];
        $kubunList = [1 => '平日', 2 => '休日', 3 => '祝日', 4 => '祝前日'];
        foreach ($kubunList as $key => $dateType) {
            foreach ($result as $row) {
                if ($key == $row['平日週末区分']) {
                    $return += [
                        $dateType => [
                            '人数'       => $row['人数'],
                            '平均時給'     => $row['平均時給'],
                            '日数'       => $row['日数'],
                            '平均時間'     => $row['平均時間'],
                            '1日あたりの金額' => $row['1日あたりの金額'],
                            '概算金額'     => $row['概算金額'],
                        ]
                    ];
                    break;
                }
            }
            //未セットなら初期化
            $return += [$dateType => []];
        }
        return $return;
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
    public function updateRecord(array $requestData, string $updateDateTime)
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
    public
    function updateRecords(string $createDateTime, string $updateDateTime): int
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
    public
    function insertRecord(array $requestData, string $updateDateTime)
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
    public
    function insertWorkForPdf(string $createDateTime): int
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
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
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
    public
    function selectExistWorkAndGetPdfSql(string $createDateTime): string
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
    public
    function insertDownloadLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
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
    public
    function deleteDownloadLogTables(string $shoriId): int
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
    public
    function selectDownloadStatus($shoriId): string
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
    public
    function updateDownloadLogStatus_ProcessingToFailed($shoriId): int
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
    public
    function insertUploadLog(string $targetFileName, string $targetFilePath): string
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
    public
    function updateUploadLogStatusFailed(string $shoriId)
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
    public
    function selectUploadLogStatus($shoriId)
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
    public
    function updateUploadLogStatus_ProcessingToFailed($shoriId)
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
    public
    function selectDownloadLog(string $fcmode, int $keepDays): array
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
    public
    function selectDownloadCriteria(string $fcmode, int $keepDays): array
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
    public
    function selectUploadHistory(int $limitCount): array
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
        $sql = str_replace('TOP 100', "TOP {$limitCount}", $sql);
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
    public
    function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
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
    public
    function selectUploadFileInfo(string $shoriId): array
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
    public
    function selectUploadErrorFileInfo(string $shoriId): array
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
    use GetsudoTrait;
}
