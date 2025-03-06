<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kintai;

//インポート
use App\Common\Enum\Food\Kintai\DakokuKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;

/**
 * タイムレコーダー機能の打刻処理の共通基底Dao。
 *
 * BaseDakokuControllerからのみ使用される想定。
 * ２つのタイムレコーダー
 * ・TBF230_Webタイムレコーダー
 * ・ABV060_ローカルタイムレコーダー
 * の打刻処理で共通なDBアクセス処理をまとめて実装する。
 *
 * 案件「V2A9-1094 勤怠打刻の反映処理改修の件（s-1357）」で導入したクラスで、
 * Tbf230Dao及び、TimeRecorderDaoから処理を移植。
 *
 * @category Controller
 * @version  Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） by 吉村
 */
class BaseDakokuDao extends KintaiDao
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

    //region BaseDakokuController->validateDakokuRequest()関連メソッド

    /**
     * 二重打刻検出のための、[L_タイムレコーダー打刻管理]レコード有無取得処理
     *
     * @param string $kigyoCode                作業ユーザ企業CD
     * @param string $employeeCode             選択した従業員の社員CD
     * @param string $selectedEmployeeDateTime 従業員選択時のシステム日時
     * @return bool 処理済みフラグ＝0のレコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsLTimeRecorderForValidate(string $kigyoCode, string $employeeCode, string $selectedEmployeeDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [L_タイムレコーダー打刻管理] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [処理開始日時] = :startDateTime
 AND [処理済みフラグ] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('startDateTime', $selectedEmployeeDateTime);

        return $stmt->selectExistData();
    }

    /**
     * [L_タイムレコーダー打刻管理].[処理済みフラグ]の更新処理
     *
     * @param string $kigyoCode                作業ユーザ企業CD
     * @param string $employeeCode             選択した従業員の社員CD
     * @param string $selectedEmployeeDateTime 従業員選択時のシステム日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateLTimeRecorderForValidate(string $kigyoCode, string $employeeCode, string $selectedEmployeeDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_タイムレコーダー打刻管理] SET
 [処理済みフラグ] = 1
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [処理開始日時] = :selectDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('selectDateTime', $selectedEmployeeDateTime);

        //UPDATE実行
        $stmt->executeSql();
    }
    //endregion

    //region BaseDakokuController->executeTransInsertDakoku()関連メソッド
    /**
     * [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[打刻日時]が同時刻のレコード削除処理（打刻登録トランザクション処理）
     *
     * @param string $kigyoCode      [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[企業CD]
     * @param string $employeeCode   [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[社員CD]
     * @param string $targetDate     [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[年月日]
     * @param string $dakokuDateTime [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[打刻日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteBTimeRecorder_For_executeTransInsertDakoku(string $kigyoCode, string $employeeCode, string $targetDate, string $dakokuDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [年月日] = :targetDate
 AND [打刻日時] = :dakokuDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindStrValue('dakokuDateTime', $dakokuDateTime);

        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]の登録処理（打刻登録トランザクション処理）
     *
     * @param array $requestData 打刻処理リクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBTimeRecorder_For_executeTransInsertDakoku(array $requestData)
    {
        $kigyoCode = $requestData['hidKigyoCode'];
        $employeeCode = $requestData['hidEmployeeCode'];
        $bushoCode = $requestData['hidBushoCode'];
        $dakokuKubun = $requestData['hidDakokuKubun'];
        //登録用データを整理する
        $list = [];
        switch ($dakokuKubun) {
            case DakokuKubun::REST_MINUTE:
                // 打刻区分が休憩支援の場合：休憩分数をカウントへ
                $list[] = ['dakokuKubun' => $dakokuKubun, 'countNum' => $requestData['hidRestMinuteSumMinutes']];
                break;
            case DakokuKubun::COUNT1:
            case DakokuKubun::COUNT2:
            case DakokuKubun::COUNT3:
            case DakokuKubun::BUSHO:
                //打刻区分がカウント1～３、部署移動の場合、次処理へ
                break;
            default:
                //その他の場合：カウント、部署移動を含めた打刻の確定
                $list[] = ['dakokuKubun' => $dakokuKubun, 'countNum' => "0"];
                break;
        }

        // 部署移動あり
        if ($requestData['hidChangeBushoCode'] !== $bushoCode) {
            $list[] = ['dakokuKubun' => DakokuKubun::BUSHO, 'countNum' => "0"];
            // 部署移動レコードを先に登録するため、順序を逆にする
            $list = array_reverse($list);
            $bushoCode = $requestData['hidChangeBushoCode'];
            //※既存のログを敢えてそのまま出力
            $this->logger->info("TimeRecorderDao->insertB_TimeRecorder_F：help10715：(hidBushoCode, hidChangeBushoCode) [企業CD:$kigyoCode, 社員CD:$employeeCode] {$requestData['hidBushoCode']}, {$requestData['hidChangeBushoCode']}");
        }
        // カウント１有り
        if ($requestData['hidCount1'] > 0) {
            $list[] = ['dakokuKubun' => DakokuKubun::COUNT1, 'countNum' => $requestData['hidCount1']];
        }
        // カウント２有り
        if ($requestData['hidCount2'] > 0) {
            $list[] = ['dakokuKubun' => DakokuKubun::COUNT2, 'countNum' => $requestData['hidCount2']];
        }
        // カウント３有り
        if ($requestData["hidCount3"] > 0) {
            $list[] = ['dakokuKubun' => DakokuKubun::COUNT3, 'countNum' => $requestData["hidCount3"]];
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]
([打刻日時]
,[企業CD]
,[社員CD]
,[年月日]
,[打刻区分]
,[入力店舗CD]
,[入力部署CD]
,[まるめ時刻]
,[修正時間]
,[カウント数]
,[処理ステータス]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(:dakokuDateTime
,:kigyoCode
,:employeeCode
,:targetDate
,:dakokuKubun
,:tenpoCode
,:bushoCode
,:roundTime
,''
,:countNum
,0
,:userId
,:updateDateTime
)
SQL;
        foreach ($list as $item) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('dakokuDateTime', $requestData['hidDakokuTime']);
            $stmt->bindStrValue('kigyoCode', $kigyoCode);
            $stmt->bindStrValue('employeeCode', $employeeCode);
            $stmt->bindStrValue('targetDate', $requestData['targetDate']);
            $stmt->bindStrValue('dakokuKubun', $item['dakokuKubun']);
            $stmt->bindStrValue('tenpoCode', $requestData['hidTenpoCode']);
            $stmt->bindStrValue('bushoCode', $bushoCode);
            $stmt->bindStrValue('roundTime', $requestData['hidRoundTime']);
            $stmt->bindStrValue('countNum', $item['countNum']);
            $stmt->bindStrValue('userId', $requestData['hidUserId']);
            $stmt->bindStrValue('updateDateTime', $requestData['hidDakokuTime']);

            //INSERT実行
            $stmt->executeSql();
        }
    }

    //endregion

    //region BaseDakokuController->executeTransInsertDakokuAppend()関連メソッド
    /**
     * [B_自動打刻管理F2018]の登録処理（打刻付加情報登録トランザクション処理）
     *
     * 以下の３つを満たす場合に登録する
     * ・[M_社員].[出退勤管理区分] = 1(出勤管理)
     * ・勤怠基本マスタ.[退勤時間設定区分] ≠ 0(設定無し) （※：1(社員ﾏｽﾀ), 2(ｼﾌﾄ)）
     * ・登録済みではない
     *
     * ※TBP260_自動休憩自動退勤ﾊﾞｯﾁの処理対象にするための登録のはず
     *
     * @param array $requestData 打刻処理リクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBAutoDakokuManagement(array $requestData)
    {
        $sql = <<<sql

INSERT INTO [B_自動打刻管理F2018]
([企業CD]
,[社員CD]
,[年月日]
,[状態]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 [企業CD]
,[社員CD]
,:targetDate_1 AS [年月日]
,0 AS [状態]
,:userId AS [ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
 FROM [M_社員] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [出退勤管理区分] = 1
 AND NOT EXISTS
(SELECT * FROM [B_自動打刻管理F2018]
 WHERE [B_自動打刻管理F2018].[企業CD] = [M_社員].[企業CD]
 AND [B_自動打刻管理F2018].[社員CD] = [M_社員].[社員CD]
 AND [B_自動打刻管理F2018].[年月日] = :targetDate_2
)
 AND EXISTS
(SELECT * FROM [TMP_店舗別勤怠基本] WITH(NOLOCK)
 WHERE [TMP_店舗別勤怠基本].[企業CD] = [M_社員].[企業CD]
 AND [TMP_店舗別勤怠基本].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= :targetDate_3 THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 AND [TMP_店舗別勤怠基本].[退勤時間設定区分] <> 0
)
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $requestData["hidKigyoCode"]);
        $stmt->bindStrValue('employeeCode', $requestData["hidEmployeeCode"]);
        $stmt->bindStrValue('targetDate_1', $requestData["targetDate"]);
        $stmt->bindStrValue('targetDate_2', $requestData["targetDate"]);
        $stmt->bindStrValue('targetDate_3', $requestData["targetDate"]);
        $stmt->bindStrValue('userId', $requestData["hidUserId"]);
        $stmt->bindStrValue('updateDateTime', $requestData["hidDakokuTime"]);

        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [L_認証時顔画像]の更新処理（打刻付加情報登録トランザクション処理）
     *
     * 該当社員で指定の[identification_id]の１日以内直近のレコードが存在した場合に更新を実施
     *
     * @param array $requestData 打刻処理リクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateLAuthenticatedFacialImage(array $requestData)
    {
        //・認証日時の取得
        $sql = <<<'SQL'
SELECT TOP 1 [認証日時] FROM [L_認証時顔画像] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :shainCode
 AND [認証日時] BETWEEN :dateTimeFrom AND :dateTimeTo
 AND [identification_id] = :identificationId
 ORDER BY [認証日時] DESC
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $requestData["hidKigyoCode"]);
        $stmt->bindStrValue('shainCode', $requestData["hidEmployeeCode"]);
        $stmt->bindStrValue('dateTimeFrom', date_create_immutable('-1 day')->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('dateTimeTo', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('identificationId', $requestData["identificationId"]);
        try {
            //単一項目取得
            $authenticateDateTime = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $authenticateDateTime = NULL;
        }
        if ($authenticateDateTime) {
            //・打刻区分の取得：カウント1～3、部署移動の中ではMINを取得する
            $dakokuKubun = $requestData["hidDakokuKubun"];
            if ($dakokuKubun > DakokuKubun::COUNT3 && $requestData["hidCount3"] > 0) {
                $dakokuKubun = DakokuKubun::COUNT3;
            }
            if ($dakokuKubun > DakokuKubun::COUNT2 && $requestData["hidCount2"] > 0) {
                $dakokuKubun = DakokuKubun::COUNT2;
            }
            if ($dakokuKubun > DakokuKubun::COUNT1 && $requestData["hidCount1"] > 0) {
                $dakokuKubun = DakokuKubun::COUNT1;
            }
            //・更新処理
            $sql = <<<'SQL'
UPDATE [L_認証時顔画像] SET
 [打刻日時] = :dakokuDateTime
,[打刻区分] = :dakokuKubun
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :shainCode
 AND [認証日時] = :authenticateDateTime
SQL;
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('dakokuDateTime', $requestData["hidDakokuTime"]);
            $stmt->bindStrValue('dakokuKubun', $dakokuKubun);
            $stmt->bindStrValue('kigyoCode', $requestData["hidKigyoCode"]);
            $stmt->bindStrValue('shainCode', $requestData["hidEmployeeCode"]);
            $stmt->bindStrValue('authenticateDateTime', $authenticateDateTime);

            //UPDATE実行
            $stmt->executeSql();
        }
    }
    //endregion
}
