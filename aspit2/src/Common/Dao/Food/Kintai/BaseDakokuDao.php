<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kintai;

//インポート
use App\Common\Enum\Food\Kintai\DakokuKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;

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
}
