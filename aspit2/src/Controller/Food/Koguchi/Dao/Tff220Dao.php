<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Koguchi\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\Food\GetsudoTrait;
use App\Common\Utility\Food\NendoTrait;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Koguchi\Item\Tff220Define;

/**
 * 「売上予算シミュレータ」画面のDAOクラス。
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
     * ﾛｸﾞｵﾝ企業CDからシステム月度を求める。
     *
     * @return string システム月度 + '/01'（yyyy/MM/01）
     * @throws AspitException DBエラー発生時
     */
    public function selectSystemGetsudo(): string
    {
        $dao = new MKigyoDao($this->info);
        $today = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $kigyoData = $dao->selectByKigyoCode($this->getAspitSession()->workComCode());
        $getsudo = $this->getGetsudo($today, $kigyoData['締日'], $kigyoData['月度ﾌﾗｸﾞ']);
        return $getsudo . '/01';
    }

    /**
     * 店舗名の取得処理。
     *
     * @param array $searchFormData 画面引継値
     * @return string 店舗名
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTenpoName(array $searchFormData): string
    {
        $kigyoCode = substr($searchFormData['tenpoPkey_fromTff160'], 0, 8);
        $tenpoCode = substr($searchFormData['tenpoPkey_fromTff160'], 8, 4);
        //SQL構築
        $sql = <<<SQL
SELECT [店舗名称]
  FROM [M_店舗] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);

        //SQL実行
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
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
      ,[決算月]
      ,[月度ﾌﾗｸﾞ]
      ,[年度ﾌﾗｸﾞ]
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
        $yosanCalculateYM = $this->getGetsudoDate($requestData['yosanCalculateYM'], $kigyoData['締日'], $kigyoData['月度ﾌﾗｸﾞ']);
        $yosanCalculateNendo = $this->getNendoByGetsudo($requestData['yosanCalculateYM'], $kigyoData['決算月'], $kigyoData['年度ﾌﾗｸﾞ']);
        $targetGetsudoFromYM = $this->getGetsudoDate($requestData['targetGetsudoFromYM'], $kigyoData['締日'], $kigyoData['月度ﾌﾗｸﾞ']);
        $targetGetsudoToYM = $this->getGetsudoDate($requestData['targetGetsudoToYM'], $kigyoData['締日'], $kigyoData['月度ﾌﾗｸﾞ']);
        $dateDiff = date_create($targetGetsudoFromYM['from'])->diff(date_create($targetGetsudoToYM['to']))->days;

        return [
            'yosanCalculateFromYMD' => $yosanCalculateYM['from'],
            'yosanCalculateToYMD'   => $yosanCalculateYM['to'],
            'yosanCalculateNendo'   => $yosanCalculateNendo,
            'targetGetsudoFromYMD'  => $targetGetsudoFromYM['from'],
            'targetGetsudoToYMD'    => $targetGetsudoToYM['to'],
            'targetDateCount'       => $dateDiff + 1,
        ];
    }

    /**
     * 前回検索から端数処理方法が変更されているかどうかの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string 1：前回から変更あり、0：前回から変更無し
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectIsDifferentHasuShoriCriteria(array $requestData): string
    {
        $sql = <<<SQL
SELECT CASE WHEN :previousDigitKubun <> [端数処理方法_金額] OR :previousMethodKubun <> [端数処理方法_方法]
            THEN 1 ELSE 0
       END AS 端数処理方法変更フラグ
  FROM [M_売上予算シミュレータ_検索条件]
 WHERE [企業CD] = :kigyoCode
   AND [店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindIntValue('previousDigitKubun', $requestData['hasuShoriDigitKubun']);
        $stmt->bindIntValue('previousMethodKubun', $requestData['hasuShoriMethodKubun']);

        //SQL実行
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }

    /**
     * [A_月別売上予算F].[金額] を取得する。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string 売上予算金額
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKingakuGetsudoUriageYosanF(array $requestData): string
    {
        $sql = <<<SQL
SELECT [金額]
  FROM [A_月別売上予算F] WITH(NOLOCK)
 WHERE [企業CD]   = :kigyoCode
   AND [店舗CD]   = :tenpoCode
   AND [売上年月] = :yosanCalculateYM
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('yosanCalculateYM', $requestData['yosanCalculateYM']);

        //SQL実行
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * 経費売上予算入力(Tff150)使用ユーザかどうかの判定処理。
     *
     * @return bool 使用ユーザであればTrue
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectIsUseInputYosan(): bool
    {
        $aspitSession = $this->getAspitSession();

        $sql = <<<SQL
SELECT *
  FROM [M_ﾒﾆｭｰ管理] WITH(NOLOCK)
 INNER JOIN [M_ﾒﾆｭｰ定義] WITH(NOLOCK)
    ON [M_ﾒﾆｭｰ定義].[ﾒﾆｭｰID] = [M_ﾒﾆｭｰ管理].[ﾒﾆｭｰ番号]
   AND [M_ﾒﾆｭｰ定義].[GPID]   = :logonUserType
 WHERE [M_ﾒﾆｭｰ管理].[企業CD]  = :logonKigyoCode
   AND [M_ﾒﾆｭｰ管理].[ﾕｰｻﾞID]  = :logonUserId
   AND [M_ﾒﾆｭｰ定義].[LinkURL] LIKE '%tff150%'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('logonUserType', $aspitSession->workUserType());
        $stmt->bindIntValue('logonKigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());

        //SQL実行
        return $stmt->selectExistData();
    }

    /**
     * 月テーブル用のデータ取得処理。
     *
     * @param array  $requestData        画面からのリクエストデータ
     * @param string $calculateDateCount 予算算出月度内の日数
     * @return array 月テーブルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMonthYosanData(array $requestData, string $calculateDateCount): array
    {
        $monthYosanData = ['月度' => $requestData['yosanCalculateYM']];
        //・過去実績平均の取得
        $sql = <<<SQL
SELECT CONVERT(varchar, ISNULL(SUM([A_日別売上F].[総売上]), 0)) AS 総売上
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]), 0) / :targetGetsudoRange_01, 0)) AS 売上
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上予算F].[金額]), 0) / :targetGetsudoRange_02, 0)) AS 予算
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[客数]), 0) / :targetGetsudoRange_03, 0)) AS 客数
      ,[M_店舗].[席数]
      ,CONVERT(varchar, ROUND(ISNULL(ROUND(SUM([A_日別売上F].[客数]) / :targetGetsudoRange_04, 0)   / NULLIF(:calculateDateCount * [M_店舗].[席数], 0), 0), 2)) AS 回転率
      ,CONVERT(varchar, ROUND(ISNULL(ROUND(SUM([A_日別売上F].[総売上]) / :targetGetsudoRange_05, 0) / ROUND(NULLIF(SUM([A_日別売上F].[客数]), 0) / :targetGetsudoRange_06, 0), 0), 0)) AS 客単価
      ,CONVERT(varchar, ROUND(ISNULL(ROUND(SUM([A_日別売上F].[総売上]) / :targetGetsudoRange_07, 0) / ROUND(NULLIF(SUM([A_日別売上予算F].[金額]), 0) / :targetGetsudoRange_08, 0), 0) * 100, 2)) AS 達成率
      ,ISNULL([F_店舗別月度売上予算シミュレータ結果_備考].[備考], '') AS 備考
  FROM [Z_年月日] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = :kigyoCode
   AND [M_店舗].[店舗CD] = :tenpoCode
  LEFT JOIN [A_日別売上F]
    ON [A_日別売上F].[企業CD] = [M_店舗].[企業CD]
   AND [A_日別売上F].[店舗CD] = [M_店舗].[店舗CD]
   AND [A_日別売上F].[売上日] = [Z_年月日].[年月日]
  LEFT JOIN [A_日別売上予算F]
    ON [A_日別売上予算F].[企業CD] = [M_店舗].[企業CD]
   AND [A_日別売上予算F].[店舗CD] = [M_店舗].[店舗CD]
   AND [A_日別売上予算F].[売上日] = [Z_年月日].[年月日]
  LEFT JOIN [F_店舗別月度売上予算シミュレータ結果_備考]
    ON [F_店舗別月度売上予算シミュレータ結果_備考].[企業CD]   = [M_店舗].[企業CD]
   AND [F_店舗別月度売上予算シミュレータ結果_備考].[店舗CD]   = [M_店舗].[店舗CD]
   AND [F_店舗別月度売上予算シミュレータ結果_備考].[売上年月] = :yosanCalculateYM
 WHERE [Z_年月日].[年月日] BETWEEN :targetGetsudoFromYMD AND :targetGetsudoToYMD
 GROUP BY
       [M_店舗].[席数]
      ,[F_店舗別月度売上予算シミュレータ結果_備考].[備考]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('targetGetsudoRange_01', $requestData['targetGetsudoRange']);
        $stmt->bindIntValue('targetGetsudoRange_02', $requestData['targetGetsudoRange']);
        $stmt->bindIntValue('targetGetsudoRange_03', $requestData['targetGetsudoRange']);
        $stmt->bindIntValue('targetGetsudoRange_04', $requestData['targetGetsudoRange']);
        $stmt->bindIntValue('targetGetsudoRange_05', $requestData['targetGetsudoRange']);
        $stmt->bindIntValue('targetGetsudoRange_06', $requestData['targetGetsudoRange']);
        $stmt->bindIntValue('targetGetsudoRange_07', $requestData['targetGetsudoRange']);
        $stmt->bindIntValue('targetGetsudoRange_08', $requestData['targetGetsudoRange']);
        $stmt->bindIntValue('calculateDateCount', $calculateDateCount);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('yosanCalculateYM', $requestData['yosanCalculateYM']);
        $stmt->bindStrValue('targetGetsudoFromYMD', $requestData['targetGetsudoFromYMD']);
        $stmt->bindStrValue('targetGetsudoToYMD', $requestData['targetGetsudoToYMD']);

        //SQL実行
        try {
            $monthYosanData['過去実績平均'] = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //実績が無い場合、すべて 0
            $monthYosanData['過去実績平均'] = [
                '売上'  => '0',
                '予算'  => '0',
                '客数'  => '0',
                '席数'  => '0',
                '回転率' => '0',
                '客単価' => '0',
                '達成率' => '0',
                '備考'  => '',
            ];
        }

        //・シミュレータ毎の予算の取得
        $simulatorList = [
            'monthYosanDirectInput' => $requestData['outputMonthYosanDirectInput'] ? 1 : 0,
            'dayOfWeek'             => $requestData['outputByDayOfWeek'] ? 2 : 0,
            'weekdayAndHoliday'     => $requestData['outputByWeekdayAndHoliday'] ? 3 : 0,
            'date'                  => $requestData['outputByDate'] ? 4 : 0,
        ];
        $sql = <<<SQL
SELECT [採用フラグ]
      ,[入力項目]
      ,[月予算直接入力再計算区分]
      ,[日別割り振り区分]
      ,CONVERT(varchar, [客数伸び率]) AS 客数伸び率
      ,[客数]
      ,CONVERT(varchar, [回転率])     AS 回転率
      ,[客単価加減値]
      ,[客単価]
      ,CONVERT(varchar, [予算伸び率]) AS 予算伸び率
      ,[売上予算]
      ,CONVERT(varchar, [人件費率])   AS 人件費率
  FROM [F_店舗別月度売上予算シミュレータ結果]
 WHERE [企業CD]           = :kigyoCode
   AND [店舗CD]           = :tenpoCode
   AND [売上年月]         = :yosanCalculateYM
   AND [シミュレータ種別] = :simulatorId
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
                    $monthYosanData['予算'][$simulatorName] = $stmt->selectFirstRow() + [
                            'シミュレータ名' => $simulatorName,
                        ];
                } catch (AspitNoRecordException $e) {
                    //シミュレータ結果が無い場合、過去実績平均のまま
                    $monthYosanData['予算'][$simulatorName] = [
                        '採用フラグ'        => '0',
                        '入力項目'         => '1',
                        '月予算直接入力再計算区分' => $simulatorId === 1 ? '1' : '0',
                        '日別割り振り区分'     => $simulatorId === 4 ? '1' : '0',
                        '客数伸び率'        => '0',
                        '客数'           => $monthYosanData['過去実績平均']['客数'],
                        '回転率'          => $monthYosanData['過去実績平均']['回転率'],
                        '客単価加減値'       => '0',
                        '客単価'          => $monthYosanData['過去実績平均']['客単価'],
                        '予算伸び率'        => '0',
                        '売上予算'         => $monthYosanData['過去実績平均']['売上'],
                        '人件費率'         => '0',
                        'シミュレータ名'      => $simulatorName,
                    ];
                }
            }
        }

        return $monthYosanData;
    }

    /**
     * 予算算出月度の曜日別日数の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 曜日別日数データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDateCountByDayOfWeek(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [曜日区分]
      ,COUNT(*) AS 日数
  FROM [Z_年月日] WITH(NOLOCK)
 WHERE [年月日] BETWEEN :calculateFromYMD AND :calculateToYMD
 GROUP BY
       [曜日区分]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('calculateFromYMD', $requestData['yosanCalculateFromYMD']);
        $stmt->bindStrValue('calculateToYMD', $requestData['yosanCalculateToYMD']);

        //SQL実行
        return $stmt->selectKeyValueData();
    }

    /**
     * 予算算出月度の平日週末別日数の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 平日週末別日数データリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDateCountByWeekdayAndHoliday(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT CASE [Z_年月日].[祝日祝前日区分]
            WHEN 0 THEN (CASE WHEN [Z_年月日].[休日区分] = 0 THEN 1 ELSE 4 END)
            WHEN 1 THEN 3
            WHEN 2 THEN 2
            ELSE (CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1 THEN 3 ELSE 2 END)
       END AS 平日週末区分
      ,COUNT(*) AS 日数
  FROM [Z_年月日] WITH(NOLOCK)
  LEFT JOIN [M_環境設定_売上_基本設定] WITH(NOLOCK)
    ON [M_環境設定_売上_基本設定].[企業CD] = :kigyoCode
 WHERE [年月日] BETWEEN :calculateFromYMD AND :calculateToYMD
 GROUP BY
       CASE [Z_年月日].[祝日祝前日区分]
            WHEN 0 THEN (CASE WHEN [Z_年月日].[休日区分] = 0 THEN 1 ELSE 4 END)
            WHEN 1 THEN 3
            WHEN 2 THEN 2
            ELSE (CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1 THEN 3 ELSE 2 END)
       END
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindStrValue('calculateFromYMD', $requestData['yosanCalculateFromYMD']);
        $stmt->bindStrValue('calculateToYMD', $requestData['yosanCalculateToYMD']);

        //SQL実行
        return $stmt->selectKeyValueData();
    }

    /**
     * 月予算直接入力シミュレータ用 詳細テーブルデータ取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 詳細テーブルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMonthYosanDirectInputData(array $requestData): array
    {
        if ($requestData['outputMonthYosanDirectInput'] === '1') {
            //予算算出月度の曜日別日数を取得
            $dateCountList = $this->selectDateCountByDayOfWeek($requestData);
            //過去実績平均の抽出結果を整理して返却（予算は規定値で初期化しておく）
            $monthYosanDirectInputData = array_reduce($this->selectDayOfWeekOldData($requestData), function (array $carry, array $row) use ($dateCountList) {
                $carry[$row['曜日区分']] = [
                    '日数'     => $dateCountList[$row['曜日区分']],
                    '過去実績平均' => $row,
                    '予算'     => [
                        '客数伸び率'  => '0',
                        '客数'     => $row['客数'],
                        '回転率'    => $row['回転率'],
                        '客単価加減値' => '0',
                        '客単価'    => $row['客単価'],
                        '予算伸び率'  => '0',
                        '売上予算'   => $row['売上'],
                        '構成比'    => '0',
                        '人件費率'   => '0',
                    ]
                ];
                return $carry;
            }, []);
            //抽出結果を規定値でセットされた予算に上書きして返却。
            $yosanData = $this->selectMonthYosanDirectInputYosanData($requestData);
            $return['シミュレータデータ'] = array_reduce($yosanData, function (array $carry, array $row) {
                $carry[$row['曜日区分']]['予算'] = $row;
                return $carry;
            }, $monthYosanDirectInputData);
            $return['シミュレータ結果有無'] = count($yosanData) > 0 ? '1' : '0';
            return $return;
        } else {
            return [
                'シミュレータデータ'  => [],
                'シミュレータ結果有無' => '0',
            ];
        }
    }

    /**
     * 詳細テーブル 予算用のデータ取得処理（月予算直接入力）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 詳細テーブルデータ（月予算直接入力）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectMonthYosanDirectInputYosanData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [曜日区分]
      ,CONVERT(varchar, [客数伸び率]) AS 客数伸び率
      ,[客数]
      ,CONVERT(varchar, [回転率])     AS 回転率
      ,[客単価加減値]
      ,[客単価]
      ,CONVERT(varchar, [予算伸び率]) AS 予算伸び率
      ,[売上予算]
      ,CONVERT(varchar, [構成比])     AS 構成比
      ,CONVERT(varchar, [人件費率])   AS 人件費率
  FROM [F_店舗別月度売上予算シミュレータ結果_月予算直接入力]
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
        return $stmt->selectArrayData();
    }

    /**
     * 曜日別シミュレータ用 詳細テーブルデータ取得処理。
     *
     * @param array $requestData               画面からのリクエストデータ
     * @param array $monthYosanDirectInputData 月予算直接入力シミュレータ用データ
     * @return array 詳細テーブルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDayOfWeekData(array $requestData, array $monthYosanDirectInputData): array
    {
        if ($requestData['outputByDayOfWeek'] === '1') {
            //予算算出月度の曜日別日数を取得
            $dateCountList = $this->selectDateCountByDayOfWeek($requestData);
            //過去実績平均（月予算直接入力で取得済みの場合、それを複製する。）
            if ($monthYosanDirectInputData) {
                $dayOfWeekData = $monthYosanDirectInputData;
            } else {
                $dayOfWeekData = array_reduce($this->selectDayOfWeekOldData($requestData), function (array $carry, array $row) use ($dateCountList) {
                    $carry[$row['曜日区分']] = [
                        '日数'     => $dateCountList[$row['曜日区分']],
                        '過去実績平均' => $row,
                        '予算'     => [
                            '客数伸び率'  => '0',
                            '客数'     => $row['客数'],
                            '回転率'    => $row['回転率'],
                            '客単価加減値' => '0',
                            '客単価'    => $row['客単価'],
                            '予算伸び率'  => '0',
                            '売上予算'   => $row['売上'],
                            '構成比'    => '0',
                            '人件費率'   => '0',
                        ]
                    ];
                    return $carry;
                }, []);
            }
            //抽出結果を規定値でセットされた予算に上書きして返却。
            $yosanData = $this->selectDayOfWeekYosanData($requestData);
            $return['シミュレータデータ'] = array_reduce($yosanData, function (array $carry, array $row) {
                $carry[$row['曜日区分']]['予算'] = $row;
                return $carry;
            }, $dayOfWeekData);
            $return['シミュレータ結果有無'] = count($yosanData) > 0 ? '1' : '0';
            return $return;
        } else {
            return [
                'シミュレータデータ'  => [],
                'シミュレータ結果有無' => '0',
            ];
        }
    }

    /**
     * 詳細テーブル 過去実績平均用のデータ取得処理（曜日別）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 詳細テーブルデータ（曜日別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDayOfWeekOldData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [Z_年月日].[曜日区分]
      ,CONVERT(varchar, ISNULL(SUM([A_日別売上F].[総売上]), 0)) AS 総売上
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]), 0)   / COUNT(*), 0)) AS 売上
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上予算F].[金額]), 0) / COUNT(*), 0)) AS 予算
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[客数]), 0)     / COUNT(*), 0)) AS 客数
      ,[M_店舗].[席数]
      ,CONVERT(varchar, ROUND(ISNULL(ROUND(SUM([A_日別売上F].[客数]) / COUNT(*), 0)   / NULLIF([M_店舗].[席数], 0), 0), 2)) AS 回転率
      ,CONVERT(varchar, ROUND(ISNULL(ROUND(SUM([A_日別売上F].[総売上]) / COUNT(*), 0) / NULLIF(ROUND(SUM([A_日別売上F].[客数]) / COUNT(*), 0), 0), 0), 0)) AS 客単価
      ,CONVERT(varchar, ROUND(ISNULL(ROUND(SUM([A_日別売上F].[総売上]) / COUNT(*), 0) / NULLIF(ROUND(SUM([A_日別売上予算F].[金額]) / COUNT(*), 0), 0), 0) * 100, 2)) AS 達成率
  FROM [Z_年月日] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = :kigyoCode
   AND [M_店舗].[店舗CD] = :tenpoCode
  LEFT JOIN [A_日別売上F]
    ON [A_日別売上F].[企業CD]  = [M_店舗].[企業CD]
   AND [A_日別売上F].[店舗CD]  = [M_店舗].[店舗CD]
   AND [A_日別売上F].[売上日]  = [Z_年月日].[年月日]
  LEFT JOIN [A_日別売上予算F]
    ON [A_日別売上予算F].[企業CD] = [M_店舗].[企業CD]
   AND [A_日別売上予算F].[店舗CD] = [M_店舗].[店舗CD]
   AND [A_日別売上予算F].[売上日] = [Z_年月日].[年月日]
 WHERE [Z_年月日].[年月日] BETWEEN :targetGetsudoFromYMD AND :targetGetsudoToYMD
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
        return $stmt->selectArrayData();
    }

    /**
     * 詳細テーブル 予算用のデータ取得処理（曜日別）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 詳細テーブルデータ（曜日別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDayOfWeekYosanData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [曜日区分]
      ,CONVERT(varchar, [客数伸び率]) AS 客数伸び率
      ,[客数]
      ,CONVERT(varchar, [回転率])     AS 回転率
      ,[客単価加減値]
      ,[客単価]
      ,CONVERT(varchar, [予算伸び率]) AS 予算伸び率
      ,[売上予算]
      ,CONVERT(varchar, [構成比])     AS 構成比
      ,CONVERT(varchar, [人件費率])   AS 人件費率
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
        return $stmt->selectArrayData();
    }

    /**
     * 平日週末別シミュレータ用 詳細テーブルデータ取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 詳細テーブルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWeekdayAndHolidayData(array $requestData): array
    {
        if ($requestData['outputByWeekdayAndHoliday'] === '1') {
            //予算算出月度の曜日別日数を取得
            $dateCountList = $this->selectDateCountByWeekdayAndHoliday($requestData);
            //過去実績平均の抽出結果を整理して返却（予算は規定値で初期化しておく）
            $weekdayAndHolidayData = array_reduce($this->selectWeekdayAndHolidayOldData($requestData), function (array $carry, array $row) use ($dateCountList) {
                //予算算出月度に対応する平日週末区分が 1日も存在しなければ行自体不要。（月度によっては祝日、祝前日は存在しない可能性アリ）
                if (array_key_exists($row['平日週末区分'], $dateCountList)) {
                    $carry[$row['平日週末区分']] = [
                        '日数'     => $dateCountList[$row['平日週末区分']],
                        '過去実績平均' => $row,
                        '予算'     => [
                            '客数伸び率'  => '0',
                            '客数'     => $row['客数'],
                            '回転率'    => $row['回転率'],
                            '客単価加減値' => '0',
                            '客単価'    => $row['客単価'],
                            '予算伸び率'  => '0',
                            '売上予算'   => $row['売上'],
                            '構成比'    => '0',
                            '人件費率'   => '0',
                        ]
                    ];
                }
                return $carry;
            }, []);
            //抽出結果を規定値でセットされた予算に上書きして返却。
            $yosanData = $this->selectWeekdayAndHolidayYosanData($requestData);
            $return['シミュレータデータ'] = array_reduce($yosanData, function (array $carry, array $row) {
                if (array_key_exists($row['平日週末区分'], $carry)) {
                    $carry[$row['平日週末区分']]['予算'] = $row;
                }
                return $carry;
            }, $weekdayAndHolidayData);
            $return['シミュレータ結果有無'] = count($yosanData) > 0 ? '1' : '0';
            return $return;
        } else {
            return [
                'シミュレータデータ'  => [],
                'シミュレータ結果有無' => '0',
            ];
        }
    }

    /**
     * 詳細テーブル用のデータ取得処理（平日週末別）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 詳細テーブルデータ（平日週末別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWeekdayAndHolidayOldData(array $requestData): array
    {
        //SQL構築
        //1：平日、2：祝前日、3：祝日、4：週末 とする。
        $sql = <<<SQL
SELECT CASE [Z_年月日].[祝日祝前日区分]
            WHEN 0 THEN (CASE WHEN [Z_年月日].[休日区分] = 0 THEN 1 ELSE 4 END)
            WHEN 1 THEN 3
            WHEN 2 THEN 2
            ELSE (CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1 THEN 3 ELSE 2 END)
       END AS 平日週末区分
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]), 0)   / COUNT(*), 0)) AS 売上
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上予算F].[金額]), 0) / COUNT(*), 0)) AS 予算
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[客数]), 0)     / COUNT(*), 0)) AS 客数
      ,[M_店舗].[席数]
      ,CONVERT(varchar, ROUND(ISNULL(ROUND(SUM([A_日別売上F].[客数]) / COUNT(*), 0)   / NULLIF([M_店舗].[席数], 0), 0), 2)) AS 回転率
      ,CONVERT(varchar, ROUND(ISNULL(ROUND(SUM([A_日別売上F].[総売上]) / COUNT(*), 0) / NULLIF(ROUND(SUM([A_日別売上F].[客数]) / COUNT(*), 0), 0), 0), 0)) AS 客単価
      ,CONVERT(varchar, ROUND(ISNULL(ROUND(SUM([A_日別売上F].[総売上]) / COUNT(*), 0) / NULLIF(ROUND(SUM([A_日別売上予算F].[金額]) / COUNT(*), 0), 0), 0) * 100, 2)) AS 達成率
  FROM [Z_年月日] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = :kigyoCode
   AND [M_店舗].[店舗CD] = :tenpoCode
  LEFT JOIN [A_日別売上F]
    ON [A_日別売上F].[企業CD] = [M_店舗].[企業CD]
   AND [A_日別売上F].[店舗CD] = [M_店舗].[店舗CD]
   AND [A_日別売上F].[売上日] = [Z_年月日].[年月日]
  LEFT JOIN [A_日別売上予算F]
    ON [A_日別売上予算F].[企業CD] = [M_店舗].[企業CD]
   AND [A_日別売上予算F].[店舗CD] = [M_店舗].[店舗CD]
   AND [A_日別売上予算F].[売上日] = [Z_年月日].[年月日]
  LEFT JOIN [M_環境設定_売上_基本設定] WITH(NOLOCK)
    ON [M_環境設定_売上_基本設定].[企業CD] = [M_店舗].[企業CD]
 WHERE [Z_年月日].[年月日] BETWEEN :targetGetsudoFromYMD AND :targetGetsudoToYMD
 GROUP BY
       CASE [Z_年月日].[祝日祝前日区分]
            WHEN 0 THEN (CASE WHEN [Z_年月日].[休日区分] = 0 THEN 1 ELSE 4 END)
            WHEN 1 THEN 3
            WHEN 2 THEN 2
            ELSE (CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1 THEN 3 ELSE 2 END)
       END
      ,[M_店舗].[席数]
 ORDER BY 
       CASE [Z_年月日].[祝日祝前日区分]
            WHEN 0 THEN (CASE WHEN [Z_年月日].[休日区分] = 0 THEN 1 ELSE 4 END)
            WHEN 1 THEN 3
            WHEN 2 THEN 2
            ELSE (CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1 THEN 3 ELSE 2 END)
       END
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('targetGetsudoFromYMD', $requestData['targetGetsudoFromYMD']);
        $stmt->bindStrValue('targetGetsudoToYMD', $requestData['targetGetsudoToYMD']);

        $result = $stmt->selectArrayData();

        //対象期間内に 1日も存在しない平日週末区分があれば規定値をセットしておく。
        $return = [];
        foreach (Tff220Define::getDayTypeKubunList() as $key => $dateType) {
            $existsDateType = false;
            foreach ($result as $row) {
                if ($key == $row['平日週末区分']) {
                    $return[] = $row;
                    $existsDateType = true;
                    break;
                }
            }
            if (!$existsDateType) {
                $return[] = [
                    '平日週末区分' => $key,
                    '日数'     => '0',
                    '売上'     => '0',
                    '予算'     => '0',
                    '客数'     => '0',
                    '席数'     => '0',
                    '回転率'    => '0',
                    '客単価'    => '0',
                    '達成率'    => '0',
                ];
            }
        }
        return $return;
    }

    /**
     * 詳細テーブル用のデータ取得処理（平日週末別）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 詳細テーブルデータ（平日週末別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWeekdayAndHolidayYosanData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [平日週末区分]
      ,CONVERT(varchar, [客数伸び率]) AS 客数伸び率
      ,[客数]
      ,CONVERT(varchar, [回転率])     AS 回転率
      ,[客単価加減値]
      ,[客単価]
      ,CONVERT(varchar, [予算伸び率]) AS 予算伸び率
      ,[売上予算]
      ,CONVERT(varchar, [構成比])     AS 構成比
      ,CONVERT(varchar, [人件費率])   AS 人件費率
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
        return $stmt->selectArrayData();
    }

    /**
     * 日別シミュレータ用 詳細テーブルデータ取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 詳細テーブルデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDateData(array $requestData): array
    {
        //返却データの基となるデータの抽出
        $dateData = $this->selectDateBaseData($requestData);
        if ($requestData['outputByDate'] === '1') {
            //過去実績平均（曜日別）
            $oldDataByDayOfWeek = $this->selectDateOldData($requestData, '1');
            //過去実績平均（平日週末別）
            $oldDataByWeekdayAndHoliday = $this->selectDateOldData($requestData, '2');
            //予算
            $yosanData = $this->selectDateYosanData($requestData);
            //取得したデータをもとに返却データの生成
            foreach ($dateData as &$returnRow) {
                //曜日別の過去実績平均のセット（予算、平日週末別の過去実績平均は規定値で初期化しておく）
                foreach ($oldDataByDayOfWeek as $oldRow) {
                    if ($returnRow['曜日区分'] === $oldRow['曜日区分']) {
                        $returnRow += [
                            '年月日'    => $returnRow['年月日'],
                            '売上年月日'  => date_create_immutable($returnRow['年月日'])->format('m/d'),
                            '曜日区分'   => $oldRow['曜日区分'],
                            '平日週末区分' => $oldRow['平日週末区分'],
                            '過去実績平均' => [
                                '曜日別'   => $oldRow,
                                '平日週末別' => [
                                    '曜日区分'   => '0',
                                    '平日週末区分' => $returnRow['平日週末区分'],
                                    '売上'     => '0',
                                    '予算'     => '0',
                                    '客数'     => '0',
                                    '席数'     => '0',
                                    '回転率'    => '0',
                                    '客単価'    => '0',
                                    '達成率'    => '0',
                                ],
                            ],
                            '予算'     => [
                                '客数伸び率'  => '0',
                                '客数'     => $oldRow['客数'],
                                '回転率'    => $oldRow['回転率'],
                                '客単価加減値' => '0',
                                '客単価'    => $oldRow['客単価'],
                                '予算伸び率'  => '0',
                                '売上予算'   => $oldRow['売上'],
                                '構成比'    => '0',
                                '人件費率'   => '0',
                            ]
                        ];
                        break;
                    }
                }
                //平日週末別の過去実績平均を上書き。
                foreach ($oldDataByWeekdayAndHoliday as $oldRow) {
                    if ($returnRow['平日週末区分'] === $oldRow['平日週末区分']) {
                        $returnRow['過去実績平均']['平日週末別'] = $oldRow;
                        break;
                    }
                }
                //抽出結果を規定値でセットされた予算に上書きして返却。
                foreach ($yosanData as $yosanRow) {
                    if ($returnRow['年月日'] === $yosanRow['売上年月日']) {
                        $returnRow['予算'] = [
                            '客数伸び率'  => $yosanRow['客数伸び率'],
                            '客数'     => $yosanRow['客数'],
                            '回転率'    => $yosanRow['回転率'],
                            '客単価加減値' => $yosanRow['客単価加減値'],
                            '客単価'    => $yosanRow['客単価'],
                            '予算伸び率'  => $yosanRow['予算伸び率'],
                            '売上予算'   => $yosanRow['売上予算'],
                            '構成比'    => $yosanRow['構成比'],
                            '人件費率'   => $yosanRow['人件費率']
                        ];
                        break;
                    }
                }
            }
            $return = [
                'シミュレータデータ'  => $dateData,
                'シミュレータ結果有無' => count($yosanData) > 0 ? '1' : '0',
                '予算算出月度日数'   => count($dateData),
            ];
            return $return;
        } else {
            return [
                'シミュレータデータ'  => [],
                'シミュレータ結果有無' => '0',
                '予算算出月度日数'   => count($dateData),
            ];
        }
    }

    /**
     * 詳細テーブル用の基データ取得処理（日別）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 詳細テーブルデータ（日別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDateBaseData(array $requestData): array
    {
        //抽出結果格納用の日付情報取得
        $sql = <<<SQL
SELECT [年月日]
      ,[曜日区分]
      ,CASE [Z_年月日].[祝日祝前日区分]
            WHEN 0 THEN (CASE WHEN [Z_年月日].[休日区分] = 0 THEN 1 ELSE 4 END)
            WHEN 1 THEN 3
            WHEN 2 THEN 2
            ELSE (CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1 THEN 3 ELSE 2 END)
       END AS 平日週末区分
  FROM [Z_年月日] WITH(NOLOCK)
  LEFT JOIN [M_環境設定_売上_基本設定] WITH(NOLOCK)
    ON [M_環境設定_売上_基本設定].[企業CD] = :kigyoCode
 WHERE [Z_年月日].[年月日] >= :yosanCalculateFromYMD
   AND [Z_年月日].[年月日] <= :yosanCalculateToYMD
 ORDER BY
       [Z_年月日].[年月日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindStrValue('yosanCalculateFromYMD', $requestData['yosanCalculateFromYMD']);
        $stmt->bindStrValue('yosanCalculateToYMD', $requestData['yosanCalculateToYMD']);

        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 詳細テーブル 過去実績平均用のデータ取得処理（日別）。
     *
     * @param array  $requestData          画面からのリクエストデータ
     * @param string $calculateByDateKubun 日別割り振り区分（1：曜日別に割り振り、2：平日週末別に割り振り）
     * @return array 詳細テーブルデータ（日別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDateOldData(array $requestData, string $calculateByDateKubun): array
    {
        //・過去実績平均の取得
        $sql = <<<SQL
SELECT 0 AS 曜日区分
      ,0 AS 平日週末区分
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[総売上]), 0)   / COUNT(*), 0)) AS 売上
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上予算F].[金額]), 0) / COUNT(*), 0)) AS 予算
      ,CONVERT(varchar, ROUND(ISNULL(SUM([A_日別売上F].[客数]), 0)     / COUNT(*), 0)) AS 客数
      ,[M_店舗].[席数]
      ,CONVERT(varchar, ROUND(ISNULL(ROUND(SUM([A_日別売上F].[客数]) / COUNT(*), 0)   / NULLIF([M_店舗].[席数], 0), 0), 2)) AS 回転率
      ,CONVERT(varchar, ROUND(ISNULL(ROUND(SUM([A_日別売上F].[総売上]) / COUNT(*), 0) / NULLIF(ROUND(SUM([A_日別売上F].[客数]) / COUNT(*), 0), 0), 0), 0)) AS 客単価
      ,CONVERT(varchar, ROUND(ISNULL(ROUND(SUM([A_日別売上F].[総売上]) / COUNT(*), 0) / NULLIF(ROUND(SUM([A_日別売上予算F].[金額]) / COUNT(*), 0), 0), 0) * 100, 2)) AS 達成率
  FROM [Z_年月日] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = :kigyoCode
   AND [M_店舗].[店舗CD] = :tenpoCode
  LEFT JOIN [A_日別売上F]
    ON [A_日別売上F].[企業CD] = [M_店舗].[企業CD]
   AND [A_日別売上F].[店舗CD] = [M_店舗].[店舗CD]
   AND [A_日別売上F].[売上日] = [Z_年月日].[年月日]
  LEFT JOIN [A_日別売上予算F]
    ON [A_日別売上予算F].[企業CD] = [M_店舗].[企業CD]
   AND [A_日別売上予算F].[店舗CD] = [M_店舗].[店舗CD]
   AND [A_日別売上予算F].[売上日] = [Z_年月日].[年月日]
  LEFT JOIN [M_環境設定_売上_基本設定] WITH(NOLOCK)
    ON [M_環境設定_売上_基本設定].[企業CD] = [M_店舗].[企業CD]
 WHERE [Z_年月日].[年月日] BETWEEN :targetGetsudoFromYMD AND :targetGetsudoToYMD
 GROUP BY
       [M_店舗].[席数]
SQL;
        //日別割り振り区分に応じてグループ化する項目を有効化する
        if ($calculateByDateKubun === '1') {
            //曜日別
            $search = '0 AS 曜日区分';
            $replace = '[Z_年月日].[曜日区分]';
            $sqlAs = ' AS 曜日区分';
        } else {
            //平日週末別
            $search = '0 AS 平日週末区分';
            $replace = <<<PARTS
CASE [Z_年月日].[祝日祝前日区分]
     WHEN 0 THEN (CASE WHEN [Z_年月日].[休日区分] = 0 THEN 1 ELSE 4 END)
     WHEN 1 THEN 3
     WHEN 2 THEN 2
     ELSE (CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1 THEN 3 ELSE 2 END)
END
PARTS;
            $sqlAs = ' AS 平日週末区分';
        }
        //GROUP BY と ORDER BY の項目追加
        $sql .= ',' . $replace;
        $sql .= ' ORDER BY ' . $replace;
        //集計項目の置き換え
        $sql = str_replace($search, $replace . $sqlAs, $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('targetGetsudoFromYMD', $requestData['targetGetsudoFromYMD']);
        $stmt->bindStrValue('targetGetsudoToYMD', $requestData['targetGetsudoToYMD']);

        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 詳細テーブル 予算用のデータ取得処理（日別）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 詳細テーブルデータ（日別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDateYosanData(array $requestData): array
    {
        //・予算の取得
        $sql = <<<SQL
SELECT [売上年月日]
      ,CONVERT(varchar, [客数伸び率]) AS 客数伸び率
      ,[客数]
      ,CONVERT(varchar, [回転率])     AS 回転率
      ,[客単価加減値]
      ,[客単価]
      ,CONVERT(varchar, [予算伸び率]) AS 予算伸び率
      ,[売上予算]
      ,CONVERT(varchar, [構成比])     AS 構成比
      ,CONVERT(varchar, [人件費率])   AS 人件費率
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
        return $stmt->selectArrayData();
    }

    /**
     * 人件費概算入力表用のデータ取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 人件費概算入力表データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPersonalCostData(array $requestData): array
    {
        if ($requestData['viewPersonalCostTable'] === '1') {
            if ($requestData['personalCostInputType'] === '1') {
                //曜日別
                $personalCostData = $this->selectPersonalCostDataByDayOfWeek($requestData);
            } else {
                //平日・週末別
                $personalCostData = $this->selectPersonalCostDataByWeekdayAndHoliday($requestData);
            }
        } else {
            //非表示
            $personalCostData = [];
        }
        return $personalCostData;
    }

    /**
     * 人件費概算入力表用のデータ取得処理（曜日別）。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 人件費概算入力表データ（曜日別）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectPersonalCostDataByDayOfWeek(array $requestData): array
    {
        $sql = <<<SQL
SELECT [Z_年月日].[曜日区分]
      ,ISNULL([F_店舗別月度人件費概算_曜日別].[人数], 0) AS 人数
      ,ISNULL([F_店舗別月度人件費概算_曜日別].[平均時給], 0) AS 平均時給
      ,COUNT(*) AS 日数
      ,CONVERT(varchar, ISNULL([F_店舗別月度人件費概算_曜日別].[平均時間], 0)) AS 平均時間
      ,ISNULL([F_店舗別月度人件費概算_曜日別].[1日あたりの金額], 0) AS [1日あたりの金額]
      ,ISNULL([F_店舗別月度人件費概算_曜日別].[概算金額], 0) AS 概算金額
  FROM [Z_年月日] WITH(NOLOCK)
  LEFT JOIN [F_店舗別月度人件費概算_曜日別]
    ON [F_店舗別月度人件費概算_曜日別].[曜日区分] = [Z_年月日].[曜日区分]
   AND [F_店舗別月度人件費概算_曜日別].[企業CD]   = :kigyoCode
   AND [F_店舗別月度人件費概算_曜日別].[店舗CD]   = :tenpoCode
   AND [F_店舗別月度人件費概算_曜日別].[売上年月] = :yosanCalculateYM
 WHERE [Z_年月日].[年月日] BETWEEN :yosanCalculateFromYMD AND :yosanCalculateToYMD
 GROUP BY 
       [Z_年月日].[曜日区分]
      ,[F_店舗別月度人件費概算_曜日別].[人数]
      ,[F_店舗別月度人件費概算_曜日別].[平均時給]
      ,[F_店舗別月度人件費概算_曜日別].[平均時間]
      ,[F_店舗別月度人件費概算_曜日別].[1日あたりの金額]
      ,[F_店舗別月度人件費概算_曜日別].[概算金額]
 ORDER BY
       [Z_年月日].[曜日区分]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('yosanCalculateYM', $requestData['yosanCalculateYM']);
        $stmt->bindStrValue('yosanCalculateFromYMD', $requestData['yosanCalculateFromYMD']);
        $stmt->bindStrValue('yosanCalculateToYMD', $requestData['yosanCalculateToYMD']);

        //SQL実行
        $result = $stmt->selectArrayData();

        //抽出結果を整理して返却
        $return = [];
        foreach (DateTimeUtility::WEEKDAYS_SHORT as $key => $weekDayName) {
            foreach ($result as $row) {
                if ($key + 1 == $row['曜日区分']) {
                    $return += [
                        $weekDayName => [
                            '行区分'      => $row['曜日区分'],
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
    private function selectPersonalCostDataByWeekdayAndHoliday(array $requestData): array
    {
        $sql = <<<SQL
SELECT CASE [Z_年月日].[祝日祝前日区分]
            WHEN 0 THEN (CASE WHEN [Z_年月日].[休日区分] = 0 THEN 1 ELSE 4 END)
            WHEN 1 THEN 3
            WHEN 2 THEN 2
            ELSE (CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1 THEN 3 ELSE 2 END)
       END AS 平日週末区分
      ,ISNULL([F_店舗別月度人件費概算_平日週末別].[人数], 0) AS 人数
      ,ISNULL([F_店舗別月度人件費概算_平日週末別].[平均時給], 0) AS 平均時給
      ,COUNT(*) AS 日数
      ,CONVERT(varchar, ISNULL([F_店舗別月度人件費概算_平日週末別].[平均時間], 0)) AS 平均時間
      ,ISNULL([F_店舗別月度人件費概算_平日週末別].[1日あたりの金額], 0) AS [1日あたりの金額]
      ,ISNULL([F_店舗別月度人件費概算_平日週末別].[概算金額], 0) AS 概算金額
  FROM [Z_年月日] WITH(NOLOCK)
  LEFT JOIN [M_環境設定_売上_基本設定] WITH(NOLOCK)
    ON [企業CD] = :kigyoCode
  LEFT JOIN [F_店舗別月度人件費概算_平日週末別]
    ON [F_店舗別月度人件費概算_平日週末別].[平日週末区分] = CASE [Z_年月日].[祝日祝前日区分]
                                                                 WHEN 0 THEN (CASE WHEN [Z_年月日].[休日区分] = 0 THEN 1 ELSE 4 END)
                                                                 WHEN 1 THEN 3
                                                                 WHEN 2 THEN 2
                                                                 ELSE (CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1 THEN 3 ELSE 2 END)
                                                            END
   AND [F_店舗別月度人件費概算_平日週末別].[企業CD]   = [M_環境設定_売上_基本設定].[企業CD]
   AND [F_店舗別月度人件費概算_平日週末別].[店舗CD]   = :tenpoCode
   AND [F_店舗別月度人件費概算_平日週末別].[売上年月] = :yosanCalculateYM
 WHERE [Z_年月日].[年月日] BETWEEN :yosanCalculateFromYMD AND :yosanCalculateToYMD
 GROUP BY 
       CASE [Z_年月日].[祝日祝前日区分]
            WHEN 0 THEN (CASE WHEN [Z_年月日].[休日区分] = 0 THEN 1 ELSE 4 END)
            WHEN 1 THEN 3
            WHEN 2 THEN 2
            ELSE (CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1 THEN 3 ELSE 2 END)
       END
      ,[人数]
      ,[平均時給]
      ,[平均時間]
      ,[1日あたりの金額]
      ,[概算金額]
 ORDER BY
       CASE [Z_年月日].[祝日祝前日区分]
            WHEN 0 THEN (CASE WHEN [Z_年月日].[休日区分] = 0 THEN 1 ELSE 4 END)
            WHEN 1 THEN 3
            WHEN 2 THEN 2
            ELSE (CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1 THEN 3 ELSE 2 END)
       END
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('yosanCalculateYM', $requestData['yosanCalculateYM']);
        $stmt->bindStrValue('yosanCalculateFromYMD', $requestData['yosanCalculateFromYMD']);
        $stmt->bindStrValue('yosanCalculateToYMD', $requestData['yosanCalculateToYMD']);

        //SQL実行
        $result = $stmt->selectArrayData();

        //抽出結果を整理して返却
        $return = [];
        foreach (Tff220Define::getDayTypeKubunList() as $key => $dateType) {
            foreach ($result as $row) {
                if ($key == $row['平日週末区分']) {
                    $return += [
                        $dateType => [
                            '行区分'      => $row['平日週末区分'],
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
        }
        return $return;
    }

    /**
     * 予算承認ステータスの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return string 予算承認ステータス（0：初期値、1：申請中、2：承認済）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectYosanShoninStatus(array $requestData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [ステータス]
  FROM [F_店舗別月度売上予算申請]
 WHERE [企業CD]   = :kigyoCode
   AND [店舗CD]   = :tenpoCode
   AND [売上年月] = :yosanCalculateYM
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', (int)substr($requestData['tenpoPkey'], 0, 8));
        $stmt->bindIntValue('tenpoCode', (int)substr($requestData['tenpoPkey'], 8, 4));
        $stmt->bindStrValue('yosanCalculateYM', $requestData['yosanCalculateYM']);

        //SQL実行
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }

//endregion

//region 一時保存・確定処理関連のメソッド群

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
 USING (SELECT :kigyoCode                   AS 企業CD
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
       ,[人件費の概算集計種別]                = CASE WHEN WK_画面入力値.人件費概算入力表 = 1
                                                     THEN WK_画面入力値.人件費の概算集計種別
                                                     ELSE [M_売上予算シミュレータ_検索条件].[人件費の概算集計種別]
                                                END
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
       ,CASE WHEN WK_画面入力値.人件費概算入力表 = 1
             THEN WK_画面入力値.人件費の概算集計種別
             ELSE 1
        END
       ,WK_画面入力値.端数処理方法_金額
       ,WK_画面入力値.端数処理方法_方法
       ,WK_画面入力値.ユーザID
       ,WK_画面入力値.更新日付
       );
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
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
     * シミュレータ結果（月度情報）を登録する。
     *
     * @param array  $requestData    画面引継値
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function mergeGetsudoData(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 MERGE INTO [F_店舗別月度売上予算シミュレータ結果]
 USING (SELECT :kigyoCode             AS 企業CD
              ,:tenpoCode             AS 店舗CD
              ,:uriageYM              AS 売上年月
              ,:simulatorId           AS シミュレータ種別
              ,:usingFlag             AS 採用フラグ
              ,:inputType             AS 入力項目
              ,:recalculateKubun      AS 月予算直接入力再計算区分
              ,:divideKubun           AS 日別割り振り区分
              ,:customerCountGrowRate AS 客数伸び率
              ,:customerCount         AS 客数
              ,:rotationRate          AS 回転率
              ,:customerTankaSubtract AS 客単価加減値
              ,:customerTanka         AS 客単価
              ,:yosanGrowRate         AS 予算伸び率
              ,:uriageYosan           AS 売上予算
              ,:personalCostRate      AS 人件費率
              ,:userId                AS ユーザID
              ,:updateDateTime        AS 更新日時
       ) AS WK_画面入力値
    ON [F_店舗別月度売上予算シミュレータ結果].[企業CD]           = WK_画面入力値.企業CD
   AND [F_店舗別月度売上予算シミュレータ結果].[店舗CD]           = WK_画面入力値.店舗CD
   AND [F_店舗別月度売上予算シミュレータ結果].[売上年月]         = WK_画面入力値.売上年月
   AND [F_店舗別月度売上予算シミュレータ結果].[シミュレータ種別] = WK_画面入力値.シミュレータ種別
  WHEN MATCHED THEN
UPDATE SET 
       [採用フラグ]               = WK_画面入力値.採用フラグ
      ,[入力項目]                 = WK_画面入力値.入力項目
      ,[月予算直接入力再計算区分] = WK_画面入力値.月予算直接入力再計算区分
      ,[日別割り振り区分]         = WK_画面入力値.日別割り振り区分
      ,[客数伸び率]               = WK_画面入力値.客数伸び率
      ,[客数]                     = WK_画面入力値.客数
      ,[回転率]                   = WK_画面入力値.回転率
      ,[客単価加減値]             = WK_画面入力値.客単価加減値
      ,[客単価]                   = WK_画面入力値.客単価
      ,[予算伸び率]               = WK_画面入力値.予算伸び率
      ,[売上予算]                 = WK_画面入力値.売上予算
      ,[人件費率]                 = WK_画面入力値.人件費率
      ,[ユーザID]                 = WK_画面入力値.ユーザID
      ,[更新日時]                 = WK_画面入力値.更新日時
  WHEN NOT MATCHED THEN
INSERT (
        [企業CD]
       ,[店舗CD]
       ,[売上年月]
       ,[シミュレータ種別]
       ,[採用フラグ]
       ,[入力項目]
       ,[月予算直接入力再計算区分]
       ,[日別割り振り区分]
       ,[客数伸び率]
       ,[客数]
       ,[回転率]
       ,[客単価加減値]
       ,[客単価]
       ,[予算伸び率]
       ,[売上予算]
       ,[人件費率]
       ,[ユーザID]
       ,[更新日時]
       )
VALUES (
        WK_画面入力値.企業CD
       ,WK_画面入力値.店舗CD
       ,WK_画面入力値.売上年月
       ,WK_画面入力値.シミュレータ種別
       ,WK_画面入力値.採用フラグ
       ,WK_画面入力値.入力項目
       ,WK_画面入力値.月予算直接入力再計算区分
       ,WK_画面入力値.日別割り振り区分
       ,WK_画面入力値.客数伸び率
       ,WK_画面入力値.客数
       ,WK_画面入力値.回転率
       ,WK_画面入力値.客単価加減値
       ,WK_画面入力値.客単価
       ,WK_画面入力値.予算伸び率
       ,WK_画面入力値.売上予算
       ,WK_画面入力値.人件費率
       ,WK_画面入力値.ユーザID
       ,WK_画面入力値.更新日時
       );
SQL;
        $resultCount = 0;
        foreach ($requestData['simulatorList'] as $simulatorId => $simulatorName) {
            //シミュレータ非表示の場合は対象外
            if ($requestData[$simulatorName]) {
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
                $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
                $stmt->bindStrValue('uriageYM', $requestData['yosanCalculateYM']);
                $stmt->bindIntValue('simulatorId', $simulatorId);
                $stmt->bindIntValue('usingFlag', $requestData['usingSimulatorName'] === $simulatorName ? '1' : '0');
                $stmt->bindIntValue('inputType', $requestData["{$simulatorName}_inputType"]);
                $stmt->bindIntValue('recalculateKubun', $requestData["{$simulatorName}_recalculateKubun"]);
                $stmt->bindIntValue('divideKubun', $requestData["{$simulatorName}_divideKubun"]);
                $stmt->bindDecValue('customerCountGrowRate', $requestData["{$simulatorName}_getsudo_customerCountGrowRate"]);
                $stmt->bindIntValue('customerCount', $requestData["{$simulatorName}_getsudo_customerCount"]);
                $stmt->bindDecValue('rotationRate', $requestData["{$simulatorName}_getsudo_rotationRate"]);
                $stmt->bindIntValue('customerTankaSubtract', $requestData["{$simulatorName}_getsudo_customerTankaSubtract"]);
                $stmt->bindIntValue('customerTanka', $requestData["{$simulatorName}_getsudo_customerTanka"]);
                $stmt->bindDecValue('yosanGrowRate', $requestData["{$simulatorName}_getsudo_yosanGrowRate"]);
                $stmt->bindIntValue('uriageYosan', $requestData["{$simulatorName}_getsudo_uriageYosan"]);
                $stmt->bindDecValue('personalCostRate', $requestData["{$simulatorName}_getsudo_personalCostRate"] === '' ? '0' : $requestData["{$simulatorName}_getsudo_personalCostRate"]);
                $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
                $stmt->bindStrValue('updateDateTime', $updateDateTime);

                //SQL実行
                $resultCount += $stmt->executeSql();
            }
        }
        return $resultCount;
    }

    /**
     * シミュレータ結果（詳細情報）を登録する。
     *
     * @param array  $requestData    画面引継値
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function mergeDetailData(array $requestData, string $updateDateTime): int
    {
        $return = 0;
        //月予算直接入力
        if ($requestData['monthYosanDirectInput']) {
            $inputData = $this->getArrayByDetailTableData($requestData, 'monthYosanDirectInput');
            $return += $this->mergeDetailData_monthYosanDirectInput($requestData, $inputData, $updateDateTime);
        }
        //曜日別
        if ($requestData['dayOfWeek']) {
            $inputData = $this->getArrayByDetailTableData($requestData, 'dayOfWeek');
            $return += $this->mergeDetailData_dayOfWeek($requestData, $inputData, $updateDateTime);
        }
        //平日・週末別
        if ($requestData['weekdayAndHoliday']) {
            $inputData = $this->getArrayByDetailTableData($requestData, 'weekdayAndHoliday');
            $return += $this->mergeDetailData_weekdayAndHoliday($requestData, $inputData, $updateDateTime);
        }
        //日別
        if ($requestData['date']) {
            $inputData = $this->getArrayByDetailTableData($requestData, 'date');
            $return += $this->mergeDetailData_date($requestData, $inputData, $updateDateTime);
        }

        return $return;
    }

    /**
     * カンマ区切りで受け取った入力値を配列に持ち直す。（詳細テーブル）
     * ※カンマ区切り文字列は左から順番に1行目から並んでいる前提。
     *
     * @param array  $requestData   画面引継値
     * @param string $simulatorName シミュレータ名
     * @return array カンマ区切りデータから生成した配列
     */
    private function getArrayByDetailTableData(array $requestData, string $simulatorName): array
    {
        $return = [];
        $rowKubunList = explode(',', $requestData["{$simulatorName}_detail_rowKubun"]);
        $customerCountGrowRate = explode(',', $requestData["{$simulatorName}_detail_customerCountGrowRate"]);
        $customerCount = explode(',', $requestData["{$simulatorName}_detail_customerCount"]);
        $rotationRate = explode(',', $requestData["{$simulatorName}_detail_rotationRate"]);
        $customerTankaSubtract = explode(',', $requestData["{$simulatorName}_detail_customerTankaSubtract"]);
        $customerTanka = explode(',', $requestData["{$simulatorName}_detail_customerTanka"]);
        $yosanGrowRate = explode(',', $requestData["{$simulatorName}_detail_yosanGrowRate"]);
        $uriageYosan = explode(',', $requestData["{$simulatorName}_detail_uriageYosan"]);
        $ratio = explode(',', $requestData["{$simulatorName}_detail_ratio"]);
        $personalCostRate = explode(',', $requestData["{$simulatorName}_detail_personalCostRate"]);
        $dateCount = [];
        if ($requestData["{$simulatorName}_detail_dateCount"]) {
            $dateCount = explode(',', $requestData["{$simulatorName}_detail_dateCount"]);
        }
        foreach ($rowKubunList as $key => $value) {
            $return[$key] = [
                '行区分'    => $value,
                '客数伸び率'  => $customerCountGrowRate[$key],
                '客数'     => $customerCount[$key],
                '回転率'    => $rotationRate[$key],
                '客単価加減値' => $customerTankaSubtract[$key],
                '客単価'    => $customerTanka[$key],
                '予算伸び率'  => $yosanGrowRate[$key],
                '売上予算'   => $uriageYosan[$key],
                '構成比'    => $ratio[$key],
                '人件費率'   => $personalCostRate[$key] === '' ? '0' : $personalCostRate[$key],
            ];
            if ($requestData["{$simulatorName}_detail_dateCount"]) {
                $return[$key]['日数'] = $dateCount[$key];
            }
        }
        return $return;
    }

    /**
     * シミュレータ結果_月予算直接入力（詳細情報）を登録する。
     *
     * @param array  $requestData    画面引継値
     * @param array  $inputData      配列型に持ち替えた画面入力値データ
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeDetailData_monthYosanDirectInput(array $requestData, array $inputData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 MERGE INTO [F_店舗別月度売上予算シミュレータ結果_月予算直接入力]
 USING (SELECT :kigyoCode             AS 企業CD
              ,:tenpoCode             AS 店舗CD
              ,:calculateYM           AS 売上年月
              ,:dayOfWeekKubun        AS 曜日区分
              ,:dateCount             AS 日数
              ,:customerCountGrowRate AS 客数伸び率
              ,:customerCount         AS 客数
              ,:rotationRate          AS 回転率
              ,:customerTankaSubtract AS 客単価加減値
              ,:customerTanka         AS 客単価
              ,:yosanGrowRate         AS 予算伸び率
              ,:uriageYosan           AS 売上予算
              ,:ratio                 AS 構成比
              ,:personalCostRate      AS 人件費率
              ,:userId                AS ユーザID
              ,:updateDateTime        AS 更新日時
       ) AS WK_画面入力値
    ON [F_店舗別月度売上予算シミュレータ結果_月予算直接入力].[企業CD]   = WK_画面入力値.企業CD
   AND [F_店舗別月度売上予算シミュレータ結果_月予算直接入力].[店舗CD]   = WK_画面入力値.店舗CD
   AND [F_店舗別月度売上予算シミュレータ結果_月予算直接入力].[売上年月] = WK_画面入力値.売上年月
   AND [F_店舗別月度売上予算シミュレータ結果_月予算直接入力].[曜日区分] = WK_画面入力値.曜日区分
  WHEN MATCHED THEN
UPDATE SET 
       [客数伸び率]       = WK_画面入力値.客数伸び率
      ,[客数]             = WK_画面入力値.客数
      ,[回転率]           = WK_画面入力値.回転率
      ,[客単価加減値]     = WK_画面入力値.客単価加減値
      ,[客単価]           = WK_画面入力値.客単価
      ,[予算伸び率]       = WK_画面入力値.予算伸び率
      ,[売上予算]         = WK_画面入力値.売上予算
      ,[構成比]           = WK_画面入力値.構成比
      ,[人件費率]         = WK_画面入力値.人件費率
      ,[ユーザID]         = WK_画面入力値.ユーザID
      ,[更新日時]         = WK_画面入力値.更新日時
  WHEN NOT MATCHED THEN
INSERT (
        [企業CD]
       ,[店舗CD]
       ,[売上年月]
       ,[曜日区分]
       ,[日数]
       ,[客数伸び率]
       ,[客数]
       ,[回転率]
       ,[客単価加減値]
       ,[客単価]
       ,[予算伸び率]
       ,[売上予算]
       ,[構成比]
       ,[人件費率]
       ,[ユーザID]
       ,[更新日時]
       )
VALUES (
        WK_画面入力値.企業CD
       ,WK_画面入力値.店舗CD
       ,WK_画面入力値.売上年月
       ,WK_画面入力値.曜日区分
       ,WK_画面入力値.日数
       ,WK_画面入力値.客数伸び率
       ,WK_画面入力値.客数
       ,WK_画面入力値.回転率
       ,WK_画面入力値.客単価加減値
       ,WK_画面入力値.客単価
       ,WK_画面入力値.予算伸び率
       ,WK_画面入力値.売上予算
       ,WK_画面入力値.構成比
       ,WK_画面入力値.人件費率
       ,WK_画面入力値.ユーザID
       ,WK_画面入力値.更新日時
       );
SQL;
        $return = 0;
        foreach ($inputData as $row) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
            $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
            $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
            $stmt->bindIntValue('dayOfWeekKubun', $row['行区分']);
            $stmt->bindIntValue('dateCount', $row['日数']);
            $stmt->bindDecValue('customerCountGrowRate', $row['客数伸び率']);
            $stmt->bindIntValue('customerCount', $row['客数']);
            $stmt->bindDecValue('rotationRate', $row['回転率']);
            $stmt->bindIntValue('customerTankaSubtract', $row['客単価加減値']);
            $stmt->bindIntValue('customerTanka', $row['客単価']);
            $stmt->bindDecValue('yosanGrowRate', $row['予算伸び率']);
            $stmt->bindIntValue('uriageYosan', $row['売上予算']);
            $stmt->bindDecValue('ratio', $row['構成比']);
            $stmt->bindDecValue('personalCostRate', $row['人件費率']);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);

            //SQL実行
            $return += $stmt->executeSql();
        }
        return $return;
    }

    /**
     * シミュレータ結果_曜日別（詳細情報）を登録する。
     *
     * @param array  $requestData    画面引継値
     * @param array  $inputData      配列型に持ち替えた画面入力値データ
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeDetailData_dayOfWeek(array $requestData, array $inputData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 MERGE INTO [F_店舗別月度売上予算シミュレータ結果_曜日別]
 USING (SELECT :kigyoCode             AS 企業CD
              ,:tenpoCode             AS 店舗CD
              ,:calculateYM           AS 売上年月
              ,:dayOfWeekKubun        AS 曜日区分
              ,:dateCount             AS 日数
              ,:customerCountGrowRate AS 客数伸び率
              ,:customerCount         AS 客数
              ,:rotationRate          AS 回転率
              ,:customerTankaSubtract AS 客単価加減値
              ,:customerTanka         AS 客単価
              ,:yosanGrowRate         AS 予算伸び率
              ,:uriageYosan           AS 売上予算
              ,:ratio                 AS 構成比
              ,:personalCostRate      AS 人件費率
              ,:userId                AS ユーザID
              ,:updateDateTime        AS 更新日時
       ) AS WK_画面入力値
    ON [F_店舗別月度売上予算シミュレータ結果_曜日別].[企業CD]   = WK_画面入力値.企業CD
   AND [F_店舗別月度売上予算シミュレータ結果_曜日別].[店舗CD]   = WK_画面入力値.店舗CD
   AND [F_店舗別月度売上予算シミュレータ結果_曜日別].[売上年月] = WK_画面入力値.売上年月
   AND [F_店舗別月度売上予算シミュレータ結果_曜日別].[曜日区分] = WK_画面入力値.曜日区分
  WHEN MATCHED THEN
UPDATE SET 
       [客数伸び率]       = WK_画面入力値.客数伸び率
      ,[客数]             = WK_画面入力値.客数
      ,[回転率]           = WK_画面入力値.回転率
      ,[客単価加減値]     = WK_画面入力値.客単価加減値
      ,[客単価]           = WK_画面入力値.客単価
      ,[予算伸び率]       = WK_画面入力値.予算伸び率
      ,[売上予算]         = WK_画面入力値.売上予算
      ,[構成比]           = WK_画面入力値.構成比
      ,[人件費率]         = WK_画面入力値.人件費率
      ,[ユーザID]         = WK_画面入力値.ユーザID
      ,[更新日時]         = WK_画面入力値.更新日時
  WHEN NOT MATCHED THEN
INSERT (
        [企業CD]
       ,[店舗CD]
       ,[売上年月]
       ,[曜日区分]
       ,[日数]
       ,[客数伸び率]
       ,[客数]
       ,[回転率]
       ,[客単価加減値]
       ,[客単価]
       ,[予算伸び率]
       ,[売上予算]
       ,[構成比]
       ,[人件費率]
       ,[ユーザID]
       ,[更新日時]
       )
VALUES (
        WK_画面入力値.企業CD
       ,WK_画面入力値.店舗CD
       ,WK_画面入力値.売上年月
       ,WK_画面入力値.曜日区分
       ,WK_画面入力値.日数
       ,WK_画面入力値.客数伸び率
       ,WK_画面入力値.客数
       ,WK_画面入力値.回転率
       ,WK_画面入力値.客単価加減値
       ,WK_画面入力値.客単価
       ,WK_画面入力値.予算伸び率
       ,WK_画面入力値.売上予算
       ,WK_画面入力値.構成比
       ,WK_画面入力値.人件費率
       ,WK_画面入力値.ユーザID
       ,WK_画面入力値.更新日時
       );
SQL;
        $return = 0;
        foreach ($inputData as $row) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
            $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
            $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
            $stmt->bindIntValue('dayOfWeekKubun', $row['行区分']);
            $stmt->bindIntValue('dateCount', $row['日数']);
            $stmt->bindDecValue('customerCountGrowRate', $row['客数伸び率']);
            $stmt->bindIntValue('customerCount', $row['客数']);
            $stmt->bindDecValue('rotationRate', $row['回転率']);
            $stmt->bindIntValue('customerTankaSubtract', $row['客単価加減値']);
            $stmt->bindIntValue('customerTanka', $row['客単価']);
            $stmt->bindDecValue('yosanGrowRate', $row['予算伸び率']);
            $stmt->bindIntValue('uriageYosan', $row['売上予算']);
            $stmt->bindDecValue('ratio', $row['構成比']);
            $stmt->bindDecValue('personalCostRate', $row['人件費率']);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);

            //SQL実行
            $return += $stmt->executeSql();
        }
        return $return;
    }

    /**
     * シミュレータ結果_平日週末別（詳細情報）を登録する。
     *
     * @param array  $requestData    画面引継値
     * @param array  $inputData      配列型に持ち替えた画面入力値データ
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeDetailData_weekdayAndHoliday(array $requestData, array $inputData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 MERGE INTO [F_店舗別月度売上予算シミュレータ結果_平日週末別]
 USING (SELECT :kigyoCode              AS 企業CD
              ,:tenpoCode              AS 店舗CD
              ,:calculateYM               AS 売上年月
              ,:weekdayAndHolidayKubun AS 平日週末区分
              ,:dateCount              AS 日数
              ,:customerCountGrowRate  AS 客数伸び率
              ,:customerCount          AS 客数
              ,:rotationRate           AS 回転率
              ,:customerTankaSubtract  AS 客単価加減値
              ,:customerTanka          AS 客単価
              ,:yosanGrowRate          AS 予算伸び率
              ,:uriageYosan            AS 売上予算
              ,:ratio                  AS 構成比
              ,:personalCostRate       AS 人件費率
              ,:userId                 AS ユーザID
              ,:updateDateTime         AS 更新日時
       ) AS WK_画面入力値
    ON [F_店舗別月度売上予算シミュレータ結果_平日週末別].[企業CD]       = WK_画面入力値.企業CD
   AND [F_店舗別月度売上予算シミュレータ結果_平日週末別].[店舗CD]       = WK_画面入力値.店舗CD
   AND [F_店舗別月度売上予算シミュレータ結果_平日週末別].[売上年月]     = WK_画面入力値.売上年月
   AND [F_店舗別月度売上予算シミュレータ結果_平日週末別].[平日週末区分] = WK_画面入力値.平日週末区分
  WHEN MATCHED THEN
UPDATE SET 
       [客数伸び率]       = WK_画面入力値.客数伸び率
      ,[客数]             = WK_画面入力値.客数
      ,[回転率]           = WK_画面入力値.回転率
      ,[客単価加減値]     = WK_画面入力値.客単価加減値
      ,[客単価]           = WK_画面入力値.客単価
      ,[予算伸び率]       = WK_画面入力値.予算伸び率
      ,[売上予算]         = WK_画面入力値.売上予算
      ,[構成比]           = WK_画面入力値.構成比
      ,[人件費率]         = WK_画面入力値.人件費率
      ,[ユーザID]         = WK_画面入力値.ユーザID
      ,[更新日時]         = WK_画面入力値.更新日時
  WHEN NOT MATCHED THEN
INSERT (
        [企業CD]
       ,[店舗CD]
       ,[売上年月]
       ,[平日週末区分]
       ,[日数]
       ,[客数伸び率]
       ,[客数]
       ,[回転率]
       ,[客単価加減値]
       ,[客単価]
       ,[予算伸び率]
       ,[売上予算]
       ,[構成比]
       ,[人件費率]
       ,[ユーザID]
       ,[更新日時]
       )
VALUES (
        WK_画面入力値.企業CD
       ,WK_画面入力値.店舗CD
       ,WK_画面入力値.売上年月
       ,WK_画面入力値.平日週末区分
       ,WK_画面入力値.日数
       ,WK_画面入力値.客数伸び率
       ,WK_画面入力値.客数
       ,WK_画面入力値.回転率
       ,WK_画面入力値.客単価加減値
       ,WK_画面入力値.客単価
       ,WK_画面入力値.予算伸び率
       ,WK_画面入力値.売上予算
       ,WK_画面入力値.構成比
       ,WK_画面入力値.人件費率
       ,WK_画面入力値.ユーザID
       ,WK_画面入力値.更新日時
       );
SQL;
        $return = 0;
        foreach ($inputData as $row) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
            $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
            $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
            $stmt->bindIntValue('weekdayAndHolidayKubun', $row['行区分']);
            $stmt->bindIntValue('dateCount', $row['日数']);
            $stmt->bindDecValue('customerCountGrowRate', $row['客数伸び率']);
            $stmt->bindIntValue('customerCount', $row['客数']);
            $stmt->bindDecValue('rotationRate', $row['回転率']);
            $stmt->bindIntValue('customerTankaSubtract', $row['客単価加減値']);
            $stmt->bindIntValue('customerTanka', $row['客単価']);
            $stmt->bindDecValue('yosanGrowRate', $row['予算伸び率']);
            $stmt->bindIntValue('uriageYosan', $row['売上予算']);
            $stmt->bindDecValue('ratio', $row['構成比']);
            $stmt->bindDecValue('personalCostRate', $row['人件費率']);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);

            //SQL実行
            $return += $stmt->executeSql();
        }
        return $return;
    }

    /**
     * シミュレータ結果_日別（詳細情報）を登録する。
     *
     * @param array  $requestData    画面引継値
     * @param array  $inputData      配列型に持ち替えた画面入力値データ
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeDetailData_date(array $requestData, array $inputData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 MERGE INTO [F_店舗別月度売上予算シミュレータ結果_日別]
 USING (SELECT :kigyoCode             AS 企業CD
              ,:tenpoCode             AS 店舗CD
              ,:calculateYM           AS 売上年月
              ,:uriageYMD             AS 売上年月日
              ,:dayOfWeekKubun        AS 曜日区分
              ,:customerCountGrowRate AS 客数伸び率
              ,:customerCount         AS 客数
              ,:rotationRate          AS 回転率
              ,:customerTankaSubtract AS 客単価加減値
              ,:customerTanka         AS 客単価
              ,:yosanGrowRate         AS 予算伸び率
              ,:uriageYosan           AS 売上予算
              ,:ratio                 AS 構成比
              ,:personalCostRate      AS 人件費率
              ,:userId                AS ユーザID
              ,:updateDateTime        AS 更新日時
       ) AS WK_画面入力値
    ON [F_店舗別月度売上予算シミュレータ結果_日別].[企業CD]   = WK_画面入力値.企業CD
   AND [F_店舗別月度売上予算シミュレータ結果_日別].[店舗CD]   = WK_画面入力値.店舗CD
   AND [F_店舗別月度売上予算シミュレータ結果_日別].[売上年月] = WK_画面入力値.売上年月
   AND [F_店舗別月度売上予算シミュレータ結果_日別].[売上年月日] = WK_画面入力値.売上年月日
  WHEN MATCHED THEN
UPDATE SET 
       [客数伸び率]       = WK_画面入力値.客数伸び率
      ,[客数]             = WK_画面入力値.客数
      ,[回転率]           = WK_画面入力値.回転率
      ,[客単価加減値]     = WK_画面入力値.客単価加減値
      ,[客単価]           = WK_画面入力値.客単価
      ,[予算伸び率]       = WK_画面入力値.予算伸び率
      ,[売上予算]         = WK_画面入力値.売上予算
      ,[構成比]           = WK_画面入力値.構成比
      ,[人件費率]         = WK_画面入力値.人件費率
      ,[ユーザID]         = WK_画面入力値.ユーザID
      ,[更新日時]         = WK_画面入力値.更新日時
  WHEN NOT MATCHED THEN
INSERT (
        [企業CD]
       ,[店舗CD]
       ,[売上年月]
       ,[売上年月日]
       ,[曜日区分]
       ,[客数伸び率]
       ,[客数]
       ,[回転率]
       ,[客単価加減値]
       ,[客単価]
       ,[予算伸び率]
       ,[売上予算]
       ,[構成比]
       ,[人件費率]
       ,[ユーザID]
       ,[更新日時]
       )
VALUES (
        WK_画面入力値.企業CD
       ,WK_画面入力値.店舗CD
       ,WK_画面入力値.売上年月
       ,WK_画面入力値.売上年月日
       ,WK_画面入力値.曜日区分
       ,WK_画面入力値.客数伸び率
       ,WK_画面入力値.客数
       ,WK_画面入力値.回転率
       ,WK_画面入力値.客単価加減値
       ,WK_画面入力値.客単価
       ,WK_画面入力値.予算伸び率
       ,WK_画面入力値.売上予算
       ,WK_画面入力値.構成比
       ,WK_画面入力値.人件費率
       ,WK_画面入力値.ユーザID
       ,WK_画面入力値.更新日時
       );
SQL;
        $return = 0;
        foreach ($inputData as $row) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
            $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
            $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
            $stmt->bindStrValue('uriageYMD', substr($row['行区分'], 0, 10));
            $stmt->bindStrValue('dayOfWeekKubun', substr($row['行区分'], 10, 1));
            $stmt->bindDecValue('customerCountGrowRate', $row['客数伸び率']);
            $stmt->bindIntValue('customerCount', $row['客数']);
            $stmt->bindDecValue('rotationRate', $row['回転率']);
            $stmt->bindIntValue('customerTankaSubtract', $row['客単価加減値']);
            $stmt->bindIntValue('customerTanka', $row['客単価']);
            $stmt->bindDecValue('yosanGrowRate', $row['予算伸び率']);
            $stmt->bindIntValue('uriageYosan', $row['売上予算']);
            $stmt->bindDecValue('ratio', $row['構成比']);
            $stmt->bindDecValue('personalCostRate', $row['人件費率']);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);

            //SQL実行
            $return += $stmt->executeSql();
        }
        return $return;
    }

    /**
     * シミュレータ結果（備考）を登録する。
     *
     * @param array  $requestData    画面引継値
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function mergeRemarks(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 MERGE INTO [F_店舗別月度売上予算シミュレータ結果_備考]
 USING (SELECT :kigyoCode      AS 企業CD
              ,:tenpoCode      AS 店舗CD
              ,:calculateYM    AS 売上年月
              ,:remarks        AS 備考
              ,:userId         AS ユーザID
              ,:updateDateTime AS 更新日時
       ) AS WK_画面入力値
    ON [F_店舗別月度売上予算シミュレータ結果_備考].[企業CD]   = WK_画面入力値.企業CD
   AND [F_店舗別月度売上予算シミュレータ結果_備考].[店舗CD]   = WK_画面入力値.店舗CD
   AND [F_店舗別月度売上予算シミュレータ結果_備考].[売上年月] = WK_画面入力値.売上年月
  WHEN MATCHED THEN
UPDATE SET 
       [備考]     = WK_画面入力値.備考
      ,[ユーザID] = WK_画面入力値.ユーザID
      ,[更新日時] = WK_画面入力値.更新日時
  WHEN NOT MATCHED THEN
INSERT (
        [企業CD]
       ,[店舗CD]
       ,[売上年月]
       ,[備考]
       ,[ユーザID]
       ,[更新日時]
       )
VALUES (
        WK_画面入力値.企業CD
       ,WK_画面入力値.店舗CD
       ,WK_画面入力値.売上年月
       ,WK_画面入力値.備考
       ,WK_画面入力値.ユーザID
       ,WK_画面入力値.更新日時
       );
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
        $stmt->bindStrValue('remarks', $requestData['simulatorRemarks']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);

        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * 人件費概算入力表データを登録する。
     *
     * @param array  $requestData    画面引継値
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function mergePersonalCostData(array $requestData, string $updateDateTime): int
    {
        $return = 0;
        $inputData = $this->getArrayByPersonalCostData($requestData);
        if ($requestData['personalCostInputType'] === '1') {
            //曜日別
            $return += $this->mergePersonalCostData_dayOfWeek($requestData, $inputData, $updateDateTime);
        } else {
            //平日・週末別
            $return += $this->mergePersonalCostData_weekdayAndHoliday($requestData, $inputData, $updateDateTime);
        }
        return $return;
    }

    /**
     * カンマ区切りで受け取った入力値を配列に持ち直す。（人件費概算入力表）
     * ※カンマ区切り文字列は左から順番に1行目から並んでいる前提。
     *
     * @param array $requestData 画面引継値
     * @return array カンマ区切りデータから生成した配列
     */
    private function getArrayByPersonalCostData(array $requestData): array
    {
        $return = [];
        $rowKubunList = explode(',', $requestData["personalCost_rowKubun"]);
        $personalCount = explode(',', $requestData["personalCost_personalCount"]);
        $costByHour = explode(',', $requestData["personalCost_costByHour"]);
        $dateCount = explode(',', $requestData["personalCost_dateCount"]);
        $averageTime = explode(',', $requestData["personalCost_averageTime"]);
        $costByDay = explode(',', $requestData["personalCost_costByDay"]);
        $kingaku = explode(',', $requestData["personalCost_kingaku"]);
        foreach ($rowKubunList as $key => $value) {
            $return[$key] = [
                '行区分'      => $value,
                '人数'       => $personalCount[$key],
                '平均時給'     => $costByHour[$key],
                '日数'       => $dateCount[$key],
                '平均時間'     => $averageTime[$key],
                '1日あたりの金額' => $costByDay[$key],
                '概算金額'     => $kingaku[$key],
            ];
        }
        return $return;
    }

    /**
     * 人件費概算入力表データ（曜日別）を登録する。
     *
     * @param array  $requestData    画面引継値
     * @param array  $inputData      配列型に持ち替えた画面入力値データ
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergePersonalCostData_dayOfWeek(array $requestData, array $inputData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 MERGE INTO [F_店舗別月度人件費概算_曜日別]
 USING (SELECT :kigyoCode      AS 企業CD
              ,:tenpoCode      AS 店舗CD
              ,:calculateYM    AS 売上年月
              ,:dayOfWeekKubun AS 曜日区分
              ,:personalCount  AS 人数
              ,:costByHour     AS 平均時給
              ,:dateCount      AS 日数
              ,:averageTime    AS 平均時間
              ,:costByDay      AS [1日あたりの金額]
              ,:kingaku        AS 概算金額
              ,:userId         AS ユーザID
              ,:updateDateTime AS 更新日時
       ) AS WK_画面入力値
    ON [F_店舗別月度人件費概算_曜日別].[企業CD]   = WK_画面入力値.企業CD
   AND [F_店舗別月度人件費概算_曜日別].[店舗CD]   = WK_画面入力値.店舗CD
   AND [F_店舗別月度人件費概算_曜日別].[売上年月] = WK_画面入力値.売上年月
   AND [F_店舗別月度人件費概算_曜日別].[曜日区分] = WK_画面入力値.曜日区分
  WHEN MATCHED THEN
UPDATE SET 
       [人数]            = WK_画面入力値.人数
      ,[平均時給]        = WK_画面入力値.平均時給
      ,[日数]            = WK_画面入力値.日数
      ,[平均時間]        = WK_画面入力値.平均時間
      ,[1日あたりの金額] = WK_画面入力値.[1日あたりの金額]
      ,[概算金額]        = WK_画面入力値.概算金額
      ,[ユーザID]        = WK_画面入力値.ユーザID
      ,[更新日時]        = WK_画面入力値.更新日時
  WHEN NOT MATCHED THEN
INSERT (
        [企業CD]
       ,[店舗CD]
       ,[売上年月]
       ,[曜日区分]
       ,[人数]
       ,[平均時給]
       ,[日数]
       ,[平均時間]
       ,[1日あたりの金額]
       ,[概算金額]
       ,[ユーザID]
       ,[更新日時]
       )
VALUES (
        WK_画面入力値.企業CD
       ,WK_画面入力値.店舗CD
       ,WK_画面入力値.売上年月
       ,WK_画面入力値.曜日区分
       ,WK_画面入力値.人数
       ,WK_画面入力値.平均時給
       ,WK_画面入力値.日数
       ,WK_画面入力値.平均時間
       ,WK_画面入力値.[1日あたりの金額]
       ,WK_画面入力値.概算金額
       ,WK_画面入力値.ユーザID
       ,WK_画面入力値.更新日時
       );
SQL;
        $return = 0;
        foreach ($inputData as $row) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
            $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
            $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
            $stmt->bindIntValue('dayOfWeekKubun', $row['行区分']);
            $stmt->bindIntValue('personalCount', $row['人数']);
            $stmt->bindIntValue('costByHour', $row['平均時給']);
            $stmt->bindIntValue('dateCount', $row['日数']);
            $stmt->bindDecValue('averageTime', $row['平均時間']);
            $stmt->bindIntValue('costByDay', $row['1日あたりの金額']);
            $stmt->bindIntValue('kingaku', $row['概算金額']);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);

            //SQL実行
            $return += $stmt->executeSql();
        }
        return $return;
    }

    /**
     * 人件費概算入力表データ（平日・週末別）を登録する。
     *
     * @param array  $requestData    画面引継値
     * @param array  $inputData      配列型に持ち替えた画面入力値データ
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergePersonalCostData_weekdayAndHoliday(array $requestData, array $inputData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 MERGE INTO [F_店舗別月度人件費概算_平日週末別]
 USING (SELECT :kigyoCode              AS 企業CD
              ,:tenpoCode              AS 店舗CD
              ,:calculateYM            AS 売上年月
              ,:weekdayAndHolidayKubun AS 平日週末区分
              ,:personalCount          AS 人数
              ,:costByHour             AS 平均時給
              ,:dateCount              AS 日数
              ,:averageTime            AS 平均時間
              ,:costByDay              AS [1日あたりの金額]
              ,:kingaku                AS 概算金額
              ,:userId                 AS ユーザID
              ,:updateDateTime         AS 更新日時
       ) AS WK_画面入力値
    ON [F_店舗別月度人件費概算_平日週末別].[企業CD]       = WK_画面入力値.企業CD
   AND [F_店舗別月度人件費概算_平日週末別].[店舗CD]       = WK_画面入力値.店舗CD
   AND [F_店舗別月度人件費概算_平日週末別].[売上年月]     = WK_画面入力値.売上年月
   AND [F_店舗別月度人件費概算_平日週末別].[平日週末区分] = WK_画面入力値.平日週末区分
  WHEN MATCHED THEN
UPDATE SET 
       [人数]            = WK_画面入力値.人数
      ,[平均時給]        = WK_画面入力値.平均時給
      ,[日数]            = WK_画面入力値.日数
      ,[平均時間]        = WK_画面入力値.平均時間
      ,[1日あたりの金額] = WK_画面入力値.[1日あたりの金額]
      ,[概算金額]        = WK_画面入力値.概算金額
      ,[ユーザID]        = WK_画面入力値.ユーザID
      ,[更新日時]        = WK_画面入力値.更新日時
  WHEN NOT MATCHED THEN
INSERT (
        [企業CD]
       ,[店舗CD]
       ,[売上年月]
       ,[平日週末区分]
       ,[人数]
       ,[平均時給]
       ,[日数]
       ,[平均時間]
       ,[1日あたりの金額]
       ,[概算金額]
       ,[ユーザID]
       ,[更新日時]
       )
VALUES (
        WK_画面入力値.企業CD
       ,WK_画面入力値.店舗CD
       ,WK_画面入力値.売上年月
       ,WK_画面入力値.平日週末区分
       ,WK_画面入力値.人数
       ,WK_画面入力値.平均時給
       ,WK_画面入力値.日数
       ,WK_画面入力値.平均時間
       ,WK_画面入力値.[1日あたりの金額]
       ,WK_画面入力値.概算金額
       ,WK_画面入力値.ユーザID
       ,WK_画面入力値.更新日時
       );
SQL;
        $return = 0;
        foreach ($inputData as $row) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
            $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
            $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
            $stmt->bindIntValue('weekdayAndHolidayKubun', $row['行区分']);
            $stmt->bindIntValue('personalCount', $row['人数']);
            $stmt->bindIntValue('costByHour', $row['平均時給']);
            $stmt->bindIntValue('dateCount', $row['日数']);
            $stmt->bindDecValue('averageTime', $row['平均時間']);
            $stmt->bindIntValue('costByDay', $row['1日あたりの金額']);
            $stmt->bindIntValue('kingaku', $row['概算金額']);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);

            //SQL実行
            $return += $stmt->executeSql();
        }
        return $return;
    }

    /**
     * 人件費概算入力表データを登録する。
     *
     * @param array  $requestData    画面引継値
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function mergeYosanData(array $requestData, string $updateDateTime): int
    {
        $return = 0;

        // [A_日別売上予算F] の登録処理
        $inputData = $this->selectYosanDataByDay($requestData);
        $return += $this->mergeYosanDataByDay($inputData, $updateDateTime);
        // [A_月別売上予算F] の登録処理
        $return += $this->mergeYosanDataByMonth($requestData, $updateDateTime);

        return $return;
    }

    /**
     * [A_日別売上予算F] 登録用のデータを抽出する。
     *
     * @param array $requestData 画面引継値
     * @return array 登録用データ
     * @throws AspitDatabaseException DBエラー時
     */
    private function selectYosanDataByDay(array $requestData): array
    {
        //曜日金額比率、曜日客数比率の最大値を取得
        $ratioDataList = $this->selectMaxAndTotalRatioByDayOfWeek($requestData);
        //SQL構築
        $sql = <<<SQL
SELECT [F_店舗別月度売上予算シミュレータ結果].[企業CD]
      ,[F_店舗別月度売上予算シミュレータ結果].[店舗CD]
      ,[Z_年月日].[年月日] AS 売上日
      ,:calculateNendo_1 AS 売上年度
      ,ROUND(CASE WHEN CONVERT(money, :maxCustomerCountRatio_1) = 0
                  THEN [F_店舗別月度売上予算シミュレータ結果].[客数]
                  ELSE CASE CASE [Z_年月日].[祝日祝前日区分]
                            WHEN 0 THEN [Z_年月日].[曜日区分]
                            WHEN 1 THEN [M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
                            WHEN 2 THEN [M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
                            WHEN 3 THEN CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1
                                             THEN [M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
                                             ELSE [M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
                                        END
                            END
                       WHEN 1 THEN [M_曜日別売上比率].[曜日客数比率1]
                       WHEN 2 THEN [M_曜日別売上比率].[曜日客数比率2]
                       WHEN 3 THEN [M_曜日別売上比率].[曜日客数比率3]
                       WHEN 4 THEN [M_曜日別売上比率].[曜日客数比率4]
                       WHEN 5 THEN [M_曜日別売上比率].[曜日客数比率5]
                       WHEN 6 THEN [M_曜日別売上比率].[曜日客数比率6]
                       ELSE        [M_曜日別売上比率].[曜日客数比率7]
                       END * [F_店舗別月度売上予算シミュレータ結果].[客数]
             END / CONVERT(money, :totalCustomerCountRatio), 0) AS 客数
      ,CASE WHEN CASE CASE [Z_年月日].[祝日祝前日区分]
                      WHEN 0 THEN [Z_年月日].[曜日区分]
                      WHEN 1 THEN [M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
                      WHEN 2 THEN [M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
                      WHEN 3 THEN CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1
                                       THEN [M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
                                       ELSE [M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
                                  END
                      END
                 WHEN 1 THEN [M_曜日別売上比率].[曜日客数比率1]
                 WHEN 2 THEN [M_曜日別売上比率].[曜日客数比率2]
                 WHEN 3 THEN [M_曜日別売上比率].[曜日客数比率3]
                 WHEN 4 THEN [M_曜日別売上比率].[曜日客数比率4]
                 WHEN 5 THEN [M_曜日別売上比率].[曜日客数比率5]
                 WHEN 6 THEN [M_曜日別売上比率].[曜日客数比率6]
                 ELSE        [M_曜日別売上比率].[曜日客数比率7]
                 END = :maxCustomerCountRatio_2
            THEN 1 ELSE 0 END AS 客数最大比率フラグ
      ,ROUND(CASE WHEN CONVERT(money, :maxKingakuRatio_1) = 0
                  THEN [F_店舗別月度売上予算シミュレータ結果].[売上予算]
                  ELSE CASE CASE [Z_年月日].[祝日祝前日区分]
                            WHEN 0 THEN [Z_年月日].[曜日区分]
                            WHEN 1 THEN [M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
                            WHEN 2 THEN [M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
                            WHEN 3 THEN CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1
                                             THEN [M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
                                             ELSE [M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
                                        END
                            END
                       WHEN 1 THEN [M_曜日別売上比率].[曜日金額比率1]
                       WHEN 2 THEN [M_曜日別売上比率].[曜日金額比率2]
                       WHEN 3 THEN [M_曜日別売上比率].[曜日金額比率3]
                       WHEN 4 THEN [M_曜日別売上比率].[曜日金額比率4]
                       WHEN 5 THEN [M_曜日別売上比率].[曜日金額比率5]
                       WHEN 6 THEN [M_曜日別売上比率].[曜日金額比率6]
                       ELSE        [M_曜日別売上比率].[曜日金額比率7]
                       END * [F_店舗別月度売上予算シミュレータ結果].[売上予算]
             END / CONVERT(money, :totalKingakuRatio), 0) AS 金額
      ,CASE WHEN CASE CASE [Z_年月日].[祝日祝前日区分]
                      WHEN 0 THEN [Z_年月日].[曜日区分]
                      WHEN 1 THEN [M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
                      WHEN 2 THEN [M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
                      WHEN 3 THEN CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1
                                       THEN [M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
                                       ELSE [M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
                                  END
                      END
                 WHEN 1 THEN [M_曜日別売上比率].[曜日金額比率1]
                 WHEN 2 THEN [M_曜日別売上比率].[曜日金額比率2]
                 WHEN 3 THEN [M_曜日別売上比率].[曜日金額比率3]
                 WHEN 4 THEN [M_曜日別売上比率].[曜日金額比率4]
                 WHEN 5 THEN [M_曜日別売上比率].[曜日金額比率5]
                 WHEN 6 THEN [M_曜日別売上比率].[曜日金額比率6]
                 ELSE        [M_曜日別売上比率].[曜日金額比率7]
                 END = :maxKingakuRatio_2
            THEN 1 ELSE 0 END AS 金額最大比率フラグ
  FROM [Z_年月日] WITH(NOLOCK)
 INNER JOIN [F_店舗別月度売上予算シミュレータ結果]
    ON [F_店舗別月度売上予算シミュレータ結果].[企業CD]           = :kigyoCode
   AND [F_店舗別月度売上予算シミュレータ結果].[店舗CD]           = :tenpoCode
   AND [F_店舗別月度売上予算シミュレータ結果].[売上年月]         = :calculateYM
   AND [F_店舗別月度売上予算シミュレータ結果].[シミュレータ種別] = :usingSimulatorId
  LEFT JOIN [M_曜日別売上比率] WITH(NOLOCK)
    ON [M_曜日別売上比率].[企業CD] = [F_店舗別月度売上予算シミュレータ結果].[企業CD]
   AND [M_曜日別売上比率].[年度]   = :calculateNendo_2
  LEFT JOIN [M_環境設定_売上_基本設定] WITH(NOLOCK)
    ON [M_環境設定_売上_基本設定].[企業CD] = [F_店舗別月度売上予算シミュレータ結果].[企業CD]
 WHERE [Z_年月日].[年月日] BETWEEN :calculateFromYMD AND :calculateToYMD
 ORDER BY
       [Z_年月日].[年月日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindDecValue('maxCustomerCountRatio_1', $ratioDataList['最大曜日客数比率']);
        $stmt->bindDecValue('maxCustomerCountRatio_2', $ratioDataList['最大曜日客数比率']);
        $stmt->bindDecValue('totalCustomerCountRatio', $ratioDataList['曜日客数比率合計']);
        $stmt->bindDecValue('maxKingakuRatio_1', $ratioDataList['最大曜日金額比率']);
        $stmt->bindDecValue('maxKingakuRatio_2', $ratioDataList['最大曜日金額比率']);
        $stmt->bindDecValue('totalKingakuRatio', $ratioDataList['曜日金額比率合計']);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
        $stmt->bindIntValue('usingSimulatorId', $requestData['usingSimulatorId']);
        $stmt->bindStrValue('calculateNendo_1', $requestData['yosanCalculateNendo']);
        $stmt->bindStrValue('calculateNendo_2', $requestData['yosanCalculateNendo']);
        $stmt->bindStrValue('calculateFromYMD', $requestData['yosanCalculateFromYMD']);
        $stmt->bindStrValue('calculateToYMD', $requestData['yosanCalculateToYMD']);

        //SQL実行
        $result = $stmt->selectArrayData();

        //按分計算による誤差を調整して返却
        return $this->calculateDifferent($result, $ratioDataList, $requestData);
    }

    /**
     * 按分計算による誤差を調整する。
     * @param array $result        按分計算結果
     * @param array $ratioDataList 曜日別売上比率
     * @param array $requestData   画面引継値
     * @return array 誤差を調整した按分計算結果
     */
    private function calculateDifferent(array $result, array $ratioDataList, array $requestData): array
    {
        //按分計算の誤差を最大比率の曜日に分配加算して合計が一致するように調整する。
        $usingSimulatorName = $requestData['usingSimulatorName'];
        $dateCountData = array_reduce($result, function (array $carry, array $item) {
            if ($item['客数最大比率フラグ'] === '1') {
                $carry['客数最大比率日数']++;
            }
            if ($item['金額最大比率フラグ'] === '1') {
                $carry['金額最大比率日数']++;
            }
            return $carry;
        }, ['客数最大比率日数' => 0, '金額最大比率日数' => 0]);

        foreach (['customerCount' => '客数', 'uriageYosan' => '金額'] as $keyName => $colName) {
            if ($ratioDataList["最大曜日{$colName}比率"] !== '0') {
                // 🔻 [M_曜日別売上比率] に設定が存在する場合
                /**
                 * 客数(金額)の合計を求めて予算との差分を返却する一時関数。
                 * @param array $result       按分計算結果
                 * @param bool  $shouldDivide 差分を最大比率日数で分配する場合はTrue
                 * @return int 差額
                 */
                $getDifferent = function (array $result, bool $shouldDivide) use ($requestData, $usingSimulatorName, $dateCountData, $keyName, $colName): int {
                    $sum = array_reduce($result, function (array $carry, array $item) use ($colName) {
                        $carry["合計{$colName}"] += $item[$colName];
                        return $carry;
                    }, ["合計{$colName}" => 0]);
                    $diff = $requestData["{$usingSimulatorName}_getsudo_{$keyName}"] - $sum["合計{$colName}"];
                    if ($shouldDivide) {
                        $diff = $diff / $dateCountData["{$colName}最大比率日数"];
                    }
                    return (int)$diff;
                };

                //差分を求めて最大比率の曜日に分配する。
                $diff = $getDifferent($result, true);
                foreach ($result as &$item) {
                    if ($item["{$colName}最大比率フラグ"] === '1') {
                        $item[$colName] += $diff;
                    }
                }

                //改めて差分を求めて、差が無くなるまで最大比率の日付に売上日昇順で 1 加算していく
                $diff = $getDifferent($result, false);
                $index = 0;
                while ($diff !== 0) {
                    if ($result[$index]["{$colName}最大比率フラグ"] === '1') {
                        $result[$index][$colName] += $diff < 0 ? -1 : 1;
                        $diff += $diff < 0 ? 1 : -1;
                    }
                    $index++;
                }
            } else {
                // 🔻 [M_曜日別売上比率] に設定が存在しない場合
                $index = 0;
                $diff = $requestData["{$usingSimulatorName}_getsudo_{$keyName}"] - (int)($result[$index][$colName] * $ratioDataList["曜日{$colName}比率合計"]);
                while ($diff !== 0) {
                    //差が無くなるまで、売上日昇順に 1 加算(or 減算)していく
                    $result[$index++][$colName] += $diff < 0 ? -1 : 1;
                    $diff += $diff < 0 ? 1 : -1;
                }
            }
        }

        return $result;
    }

    /**
     * 曜日金額比率、曜日客数比率それぞれの最大値・合計値を取得。
     *
     * @param array $requestData 画面引継値
     * @return array ['最大曜日金額比率'、'最大曜日客数比率']
     * @throws AspitDatabaseException DBエラー時
     */
    private function selectMaxAndTotalRatioByDayOfWeek(array $requestData): array
    {
        //比率合計の初期値は予算算出月度の日数（比率設定が無い場合は単純に日数で等分するため）
        $return = [
            '最大曜日金額比率' => '0',
            '最大曜日客数比率' => '0',
            '曜日金額比率合計' => $requestData['yosanCalculateDateCount'],
            '曜日客数比率合計' => $requestData['yosanCalculateDateCount'],
        ];
        //SQL構築（最大比率の取得）
        $sql = <<<SQL
SELECT CONVERT(varchar, [M_曜日別売上比率].[曜日金額比率1]) AS 曜日金額比率1
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日金額比率2]) AS 曜日金額比率2
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日金額比率3]) AS 曜日金額比率3
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日金額比率4]) AS 曜日金額比率4
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日金額比率5]) AS 曜日金額比率5
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日金額比率6]) AS 曜日金額比率6
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日金額比率7]) AS 曜日金額比率7
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日客数比率1]) AS 曜日客数比率1
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日客数比率2]) AS 曜日客数比率2
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日客数比率3]) AS 曜日客数比率3
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日客数比率4]) AS 曜日客数比率4
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日客数比率5]) AS 曜日客数比率5
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日客数比率6]) AS 曜日客数比率6
      ,CONVERT(varchar, [M_曜日別売上比率].[曜日客数比率7]) AS 曜日客数比率7
  FROM [M_店舗] WITH(NOLOCK)
 INNER JOIN [M_曜日別売上比率] WITH(NOLOCK)
    ON [M_曜日別売上比率].[企業CD] = [M_店舗].[企業CD]
   AND [M_曜日別売上比率].[業態CD] = [M_店舗].[業態CD]
 WHERE [M_店舗].[企業CD]         = :kigyoCode
   AND [M_店舗].[店舗CD]         = :tenpoCode
   AND [M_曜日別売上比率].[年度] = :calculateNendo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindStrValue('calculateNendo', $requestData['yosanCalculateNendo']);

        //SQL実行
        try {
            $result = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return $return;
        }

        //最大比率の取得
        foreach ($result as $key => $ratio) {
            if (strpos($key, '曜日金額比率') !== false) {
                if ((int)$return['最大曜日金額比率'] < (int)$ratio) {
                    $return['最大曜日金額比率'] = $ratio;
                }
            } else {
                if ((int)$return['最大曜日客数比率'] < (int)$ratio) {
                    $return['最大曜日客数比率'] = $ratio;
                }
            }
        }

        //比率が全て 0 の場合、比率合計の取得は不要
        if ($return['最大曜日金額比率'] == 0 && $return['最大曜日客数比率'] == 0) {
            return $return;
        }

        //SQL構築（比率合計の取得）
        $sql = <<<SQL
SELECT CONVERT(varchar, SUM(CASE CASE [Z_年月日].[祝日祝前日区分]
                                      WHEN 0 THEN [Z_年月日].[曜日区分]
                                      WHEN 1 THEN [M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
                                      WHEN 2 THEN [M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
                                      WHEN 3 THEN CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1
                                                       THEN [M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
                                                       ELSE [M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
                                                  END
                                      END
                                 WHEN 1 THEN [M_曜日別売上比率].[曜日金額比率1]
                                 WHEN 2 THEN [M_曜日別売上比率].[曜日金額比率2]
                                 WHEN 3 THEN [M_曜日別売上比率].[曜日金額比率3]
                                 WHEN 4 THEN [M_曜日別売上比率].[曜日金額比率4]
                                 WHEN 5 THEN [M_曜日別売上比率].[曜日金額比率5]
                                 WHEN 6 THEN [M_曜日別売上比率].[曜日金額比率6]
                                 ELSE        [M_曜日別売上比率].[曜日金額比率7]
                                 END
                           )
              ) AS 曜日金額比率合計
      ,CONVERT(varchar, SUM(CASE CASE [Z_年月日].[祝日祝前日区分]
                                      WHEN 0 THEN [Z_年月日].[曜日区分]
                                      WHEN 1 THEN [M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
                                      WHEN 2 THEN [M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
                                      WHEN 3 THEN CASE WHEN [M_環境設定_売上_基本設定].[祝日かつ祝前日取扱区分] = 1
                                                       THEN [M_曜日別売上比率].[祝祭当日計算ﾌﾗｸﾞ]
                                                       ELSE [M_曜日別売上比率].[祝祭前日計算ﾌﾗｸﾞ]
                                                  END
                                      END
                                 WHEN 1 THEN [M_曜日別売上比率].[曜日客数比率1]
                                 WHEN 2 THEN [M_曜日別売上比率].[曜日客数比率2]
                                 WHEN 3 THEN [M_曜日別売上比率].[曜日客数比率3]
                                 WHEN 4 THEN [M_曜日別売上比率].[曜日客数比率4]
                                 WHEN 5 THEN [M_曜日別売上比率].[曜日客数比率5]
                                 WHEN 6 THEN [M_曜日別売上比率].[曜日客数比率6]
                                 ELSE        [M_曜日別売上比率].[曜日客数比率7]
                                 END
                           )
              ) AS 曜日客数比率合計
  FROM [M_店舗] WITH(NOLOCK)
 INNER JOIN [M_曜日別売上比率] WITH(NOLOCK)
    ON [M_曜日別売上比率].[企業CD] = [M_店舗].[企業CD]
   AND [M_曜日別売上比率].[業態CD] = [M_店舗].[業態CD]
 INNER JOIN [Z_年月日] WITH(NOLOCK)
    ON [Z_年月日].[年月日] BETWEEN :calculateFromYMD AND :calculateToYMD
  LEFT JOIN [M_環境設定_売上_基本設定] WITH(NOLOCK)
    ON [M_環境設定_売上_基本設定].[企業CD] = [M_店舗].[企業CD]
 WHERE [M_店舗].[企業CD]         = :kigyoCode
   AND [M_店舗].[店舗CD]         = :tenpoCode
   AND [M_曜日別売上比率].[年度] = :calculateNendo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindStrValue('calculateNendo', $requestData['yosanCalculateNendo']);
        $stmt->bindStrValue('calculateFromYMD', $requestData['yosanCalculateFromYMD']);
        $stmt->bindStrValue('calculateToYMD', $requestData['yosanCalculateToYMD']);

        //SQL実行
        try {
            $result = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return $return;
        }
        //比率合計が 0 でなければセット
        if ($result['曜日金額比率合計'] - 0 > 0) {
            $return['曜日金額比率合計'] = $result['曜日金額比率合計'];
        }
        if ($result['曜日客数比率合計'] - 0 > 0) {
            $return['曜日客数比率合計'] = $result['曜日客数比率合計'];
        }
        return $return;
    }

    /**
     * [A_日別売上予算F] の登録処理。
     *
     * @param array  $inputData      予算算出月度開始日～終了日までの1日ごとの予算データ
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeYosanDataByDay(array $inputData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<PARTS
 MERGE INTO [A_日別売上予算F]
 USING (
PARTS;

        $selectList = [];
        foreach ($inputData as $key => $row) {
            $id = str_pad('' . $key, 2, '0', STR_PAD_LEFT);
            $selectList[] = <<<PARTS
SELECT :kigyoCode_$id      AS 企業CD
      ,:tenpoCode_$id      AS 店舗CD
      ,:uriageDate_$id     AS 売上日
      ,:uriageNendo_$id    AS 売上年度
      ,:customerCount_$id  AS 客数
      ,:kingaku_$id        AS 金額
      ,0                   AS 値引金額
      ,:userId_$id         AS ユーザID
      ,:updateDateTime_$id AS 更新日時
PARTS;
        }
        $sql .= implode(' UNION ALL ', $selectList);

        $sql .= <<<PARTS
       ) AS WK_画面入力値
    ON [A_日別売上予算F].[企業CD] = WK_画面入力値.企業CD
   AND [A_日別売上予算F].[店舗CD] = WK_画面入力値.店舗CD
   AND [A_日別売上予算F].[売上日] = WK_画面入力値.売上日
  WHEN MATCHED THEN
UPDATE SET
       [売上年度] = WK_画面入力値.売上年度
      ,[客数]     = WK_画面入力値.客数
      ,[金額]     = WK_画面入力値.金額
      ,[値引金額] = WK_画面入力値.値引金額
      ,[ﾕｰｻﾞID]   = WK_画面入力値.ユーザID
      ,[更新日付] = WK_画面入力値.更新日時
  WHEN NOT MATCHED THEN
INSERT (
        [企業CD]
       ,[店舗CD]
       ,[売上日]
       ,[売上年度]
       ,[客数]
       ,[金額]
       ,[値引金額]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
       )
VALUES (
        WK_画面入力値.企業CD
       ,WK_画面入力値.店舗CD
       ,WK_画面入力値.売上日
       ,WK_画面入力値.売上年度
       ,WK_画面入力値.客数
       ,WK_画面入力値.金額
       ,WK_画面入力値.値引金額
       ,WK_画面入力値.ユーザID
       ,WK_画面入力値.更新日時
       );
PARTS;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($inputData as $key => $row) {
            $id = str_pad('' . $key, 2, '0', STR_PAD_LEFT);
            $stmt->bindIntValue("kigyoCode_$id", $row['企業CD']);
            $stmt->bindIntValue("tenpoCode_$id", $row['店舗CD']);
            $stmt->bindStrValue("uriageDate_$id", $row['売上日']);
            $stmt->bindStrValue("uriageNendo_$id", $row['売上年度']);
            $stmt->bindIntValue("customerCount_$id", $row['客数']);
            $stmt->bindIntValue("kingaku_$id", $row['金額']);
            $stmt->bindStrValue("userId_$id", $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue("updateDateTime_$id", $updateDateTime);
        }
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [A_月別売上予算F] の登録処理。
     *
     * @param array  $requestData    画面引継値
     * @param string $updateDateTime 更新日時
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeYosanDataByMonth(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
 MERGE INTO [A_月別売上予算F]
 USING (SELECT [企業CD]
              ,[店舗CD]
              ,[売上年月]
              ,:calculateNendo    AS 売上年度
              ,[客数]
              ,[売上予算]      AS 金額
              ,0               AS 値引金額
              ,0               AS 売上件数
              ,:userId         AS ユーザID
              ,:updateDateTime AS 更新日時
          FROM [F_店舗別月度売上予算シミュレータ結果] WITH(NOLOCK)
         WHERE [企業CD]           = :kigyoCode
           AND [店舗CD]           = :tenpoCode
           AND [売上年月]         = :calculateYM
           AND [シミュレータ種別] = :usingSimulatorId
       ) AS WK_画面入力値
    ON [A_月別売上予算F].[企業CD]   = WK_画面入力値.企業CD
   AND [A_月別売上予算F].[店舗CD]   = WK_画面入力値.店舗CD
   AND [A_月別売上予算F].[売上年月] = WK_画面入力値.売上年月
  WHEN MATCHED THEN
UPDATE SET
       [売上年度] = WK_画面入力値.売上年度
      ,[客数]     = WK_画面入力値.客数
      ,[金額]     = WK_画面入力値.金額
      ,[値引金額] = WK_画面入力値.値引金額
      ,[ﾕｰｻﾞID]   = WK_画面入力値.ユーザID
      ,[更新日付] = WK_画面入力値.更新日時
  WHEN NOT MATCHED THEN
INSERT (
        [企業CD]
       ,[店舗CD]
       ,[売上年月]
       ,[売上年度]
       ,[客数]
       ,[金額]
       ,[値引金額]
       ,[売上件数]
       ,[ﾕｰｻﾞID]
       ,[更新日付]
       )
VALUES (
        WK_画面入力値.企業CD
       ,WK_画面入力値.店舗CD
       ,WK_画面入力値.売上年月
       ,WK_画面入力値.売上年度
       ,WK_画面入力値.客数
       ,WK_画面入力値.金額
       ,WK_画面入力値.値引金額
       ,WK_画面入力値.売上件数
       ,WK_画面入力値.ユーザID
       ,WK_画面入力値.更新日時
       );
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('calculateNendo', $requestData['yosanCalculateNendo']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
        $stmt->bindIntValue('usingSimulatorId', $requestData['usingSimulatorId']);
        //SQL実行
        return $stmt->executeSql();
    }

//endregion

//region 削除処理関連のメソッド群

    /**
     * シミュレータデータの削除処理。
     *
     * @param array $requestData 画面引継値
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteSimulatorData(array $requestData): int
    {
        $return = 0;
        // [F_店舗別月度売上予算シミュレータ結果] の削除
        $return += $this->deleteSimulatorDataGetsudo($requestData);
        switch ($requestData['targetSimulatorId']) {
            case '1':   //月予算直接入力
                $return += $this->deleteMonthYosanDirectInputSimulator($requestData);
                break;
            case '2':   //曜日別
                $return += $this->deleteDayOfWeekSimulator($requestData);
                break;
            case '3':   //平日週末別
                $return += $this->deleteWeekdayAndHolidaySimulator($requestData);
                break;
            case '4':   //日別
                $return += $this->deleteDateSimulator($requestData);
                break;
        }
        return $return;
    }

    /**
     * [F_店舗別月度売上予算シミュレータ結果] の削除処理。
     *
     * @param array $requestData 画面引継値
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteSimulatorDataGetsudo(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [F_店舗別月度売上予算シミュレータ結果]
 WHERE [企業CD]           = :kigyoCode
   AND [店舗CD]           = :tenpoCode
   AND [売上年月]         = :calculateYM
   AND [シミュレータ種別] = :simulatorId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
        $stmt->bindIntValue('simulatorId', $requestData['targetSimulatorId']);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [F_店舗別月度売上予算シミュレータ結果_月予算直接入力] の削除処理。
     *
     * @param array $requestData 画面引継値
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMonthYosanDirectInputSimulator(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [F_店舗別月度売上予算シミュレータ結果_月予算直接入力]
 WHERE [企業CD]           = :kigyoCode
   AND [店舗CD]           = :tenpoCode
   AND [売上年月]         = :calculateYM
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [F_店舗別月度売上予算シミュレータ結果_曜日別] の削除処理。
     *
     * @param array $requestData 画面引継値
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteDayOfWeekSimulator(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [F_店舗別月度売上予算シミュレータ結果_曜日別]
 WHERE [企業CD]           = :kigyoCode
   AND [店舗CD]           = :tenpoCode
   AND [売上年月]         = :calculateYM
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [F_店舗別月度売上予算シミュレータ結果_平日週末別] の削除処理。
     *
     * @param array $requestData 画面引継値
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWeekdayAndHolidaySimulator(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [F_店舗別月度売上予算シミュレータ結果_平日週末別]
 WHERE [企業CD]           = :kigyoCode
   AND [店舗CD]           = :tenpoCode
   AND [売上年月]         = :calculateYM
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [F_店舗別月度売上予算シミュレータ結果_日別] の削除処理。
     *
     * @param array $requestData 画面引継値
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteDateSimulator(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [F_店舗別月度売上予算シミュレータ結果_日別]
 WHERE [企業CD]           = :kigyoCode
   AND [店舗CD]           = :tenpoCode
   AND [売上年月]         = :calculateYM
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindStrValue('calculateYM', $requestData['yosanCalculateYM']);
        //SQL実行
        return $stmt->executeSql();
    }

//endregion

    use GetsudoTrait, NendoTrait;
}
