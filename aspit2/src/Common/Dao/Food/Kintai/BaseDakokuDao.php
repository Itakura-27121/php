<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kintai;

//インポート
use App\Common\Dao\Food\LMailFDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\Kintai\DakokuKubun;
use App\Common\Enum\Food\Kintai\WorkKubunType;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\Food\Kintai\ShainSetting;
use App\Common\Item\Food\Master\ShainMaster;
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

    //region 不具合回避目的のパッチ実装

    /**
     * 直前処理済み打刻の部署CD取得処理。
     *
     * これをリクエストデータの変更前部署CDとして扱うことで不具合を回避する。
     * 不具合回避目的のパッチ実装のため、例外を投げない。
     *
     * @param array $requestData 打刻処理リクエストデータ
     * @return string 直前処理済み打刻の部署CD
     */
    public function selectBeforeBushoCodeFromBTimeRecorder(array $requestData): string
    {
        try {
            $bTimeRecorderLastDataFinished = $this->selectBTimeRecorderLastFinished($requestData["hidKigyoCode"], $requestData["hidEmployeeCode"], $requestData["targetDate"]);
            if ($bTimeRecorderLastDataFinished && $bTimeRecorderLastDataFinished['入力部署CD'] > 0) {
                return $bTimeRecorderLastDataFinished['入力部署CD'];
            } else {
                //非エラーの[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]無しの場合は、所属部署を取得
                $sql = <<<SQL
SELECT
 CASE WHEN [新店舗開始日] <= :targetDate THEN [新部署CD] ELSE [部署CD] END AS 部署CD
 FROM [M_社員] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
SQL;
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
                $stmt->bindIntValue('employeeCode', $requestData["hidEmployeeCode"]);
                $stmt->bindStrValue('targetDate', $requestData["targetDate"]);
                return $stmt->selectFirstData();
            }
        } catch (AspitException $ignore) {
        }
        return $requestData['hidBushoCode'];
    }

    /**
     * 部署移動用まるめ時間の取得処理。
     *
     * これをリクエストデータのまるめ時間として上書きすることで不具合を回避する。
     * 不具合回避目的のパッチ実装のため、例外を投げない。
     *
     * @param array $requestData 打刻処理リクエストデータ
     * @return string まるめ時間
     */
    public function selectGetBushoRoundTime(array $requestData): string
    {
        try {
            //出勤時間まるめ分を取得
            $sql = <<<SQL
SELECT
 [M_勤怠基本].[出勤時間] AS 出勤時間まるめ分
 FROM [M_社員] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_社員].[企業CD]
 AND [M_店舗].[店舗CD] = CASE WHEN :targetDate >= [M_社員].[新店舗開始日] THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 LEFT JOIN [M_企業修正] WITH(NOLOCK)
 ON [M_企業修正].[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
 INNER JOIN [M_勤怠基本] WITH(NOLOCK)
 ON [M_勤怠基本].[企業CD] = CASE WHEN [M_企業修正].[ＦＣ店舗設定] = 1 THEN [M_店舗].[FCｵｰﾅｰ企業CD] ELSE [M_社員].[企業CD] END
 WHERE [M_社員].[企業CD] = :kigyoCode
 AND [M_社員].[社員CD] = :employeeCode
SQL;
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
            $stmt->bindIntValue('employeeCode', $requestData["hidEmployeeCode"]);
            $stmt->bindStrValue('targetDate', $requestData["targetDate"]);
            $roundMin = $stmt->selectFirstData();
            return $this->getRoundTime($requestData['hidRoundTime'], $roundMin, '0');
        } catch (AspitException $ignore) {
        }
        return $requestData['hidRoundTime'];
    }

    //endregion

    //region executeTransInsertDakoku()関連メソッド

    /**
     * [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]の登録処理（打刻登録トランザクション処理）
     *
     * 既存はDELETE-INSERTだったが、『[受信日時] datetime2 DEFAULT SYSUTCDATETIME()』の追加などを行ったため、以下のように処理する。
     * １．テーブルロック
     * ２．１SQLでの一括INSERT
     * ３．登録条件と合致する[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[受信日時]のリスト取得
     * ※３で取得する受信日時リストに後続INSERTデータが紛れ込まないように、テーブルロックから入る
     *
     * @param array $requestData 打刻処理リクエストデータ
     * @param array $insertList  登録用データ
     * @return array 登録条件と合致する[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[受信日時]のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBTimeRecorder_For_executeTransInsertDakoku(array $requestData, array $insertList): array
    {
        //テーブルロック
        $sql = 'SELECT * FROM [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018] WITH (TABLOCKX)';
        $stmt = $this->prepare($sql);
        $stmt->selectExistData();

        //一括INSERTのSQL構築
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
(:dakokuDateTime,:kigyoCode,:employeeCode,:targetDate,:dakokuKubun,:tenpoCode,:bushoCode,:roundTime,'',:countNum,0,:userId,:updateDateTime)
SQL;
        $parameterInfoList = new ParameterInfoList();
        $sqlValueList = [];
        foreach ($insertList as $index => $item) {
            $suffix = str_pad((string)$index, 2, '0', STR_PAD_LEFT);
            $sqlValueList[] = "(:dakokuDateTime_$suffix,:kigyoCode_$suffix,:employeeCode_$suffix,:targetDate_$suffix,:dakokuKubun_$suffix,:tenpoCode_$suffix,:bushoCode_$suffix,:roundTime_$suffix,'',:countNum_$suffix,0,:userId_$suffix,:updateDateTime_$suffix)";
            $parameterInfoList->addStrValue("dakokuDateTime_$suffix", $requestData['dakokuDateTime']->format('Y/m/d H:i:s'));
            $parameterInfoList->addIntValue("kigyoCode_$suffix", $requestData['hidKigyoCode']);
            $parameterInfoList->addIntValue("employeeCode_$suffix", $requestData['hidEmployeeCode']);
            $parameterInfoList->addStrValue("targetDate_$suffix", $requestData['targetDate']);
            $parameterInfoList->addIntValue("dakokuKubun_$suffix", $item['dakokuKubun']);
            $parameterInfoList->addIntValue("tenpoCode_$suffix", $requestData['hidTenpoCode']);
            $parameterInfoList->addIntValue("bushoCode_$suffix", $requestData['hidChangeBushoCode']);
            $parameterInfoList->addStrValue("roundTime_$suffix", $requestData['hidRoundTime']);
            $parameterInfoList->addIntValue("countNum_$suffix", $item['countNum']);
            $parameterInfoList->addStrValue("userId_$suffix", $requestData['hidUserId']);
            $parameterInfoList->addStrValue("updateDateTime_$suffix", $requestData['dakokuDateTime']->format('Y/m/d H:i:s'));
        }
        $sql = str_replace("(:dakokuDateTime,:kigyoCode,:employeeCode,:targetDate,:dakokuKubun,:tenpoCode,:bushoCode,:roundTime,'',:countNum,0,:userId,:updateDateTime)", implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //一括INSERT実行
        $stmt->executeSql();

        //受信日時取得
        $sql = <<<SQL
SELECT [受信日時] FROM [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]
 WHERE [打刻日時] = :dakokuDateTime
 AND [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [年月日] = :targetDate
 ORDER BY [受信日時] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('dakokuDateTime', $requestData['dakokuDateTime']->format('Y/m/d H:i:s'));
        $stmt->bindIntValue('kigyoCode', $requestData['hidKigyoCode']);
        $stmt->bindIntValue('employeeCode', $requestData['hidEmployeeCode']);
        $stmt->bindStrValue('targetDate', $requestData['targetDate']);

        //１項目の全行取得
        return $stmt->selectFirstCol();
    }

    //endregion

    //region selectMasterInfoList()関連メソッド
    /**
     * 社員情報取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return ShainSetting 社員情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectEmployeeInfo(string $kigyoCode, string $shainCode): ShainSetting
    {
        return parent::selectShainInfo($kigyoCode, $shainCode);
    }

    /**
     * [TMP_店舗別勤怠基本]のリスト取得。
     *
     * @param string $kigyoCode     企業CD
     * @param array  $tenpoCodeList 店舗CDのリスト
     * @return KintaiMaster[] [店舗CD => KintaiMaster]形式の[TMP_店舗別勤怠基本]のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTenpoKintaiMasterList(string $kigyoCode, array $tenpoCodeList): array
    {
        $dao = new KintaiMasterDao($this->info);
        return $dao->selectTmpKintaiMaster($kigyoCode, $tenpoCodeList);
    }

    /**
     * 祝祭日レコード存在チェック処理（祝祭日か否かの判定用）。
     *
     * @param string $targetDate 指定年月日（yyyy/MM/dd）
     * @return bool [M_祝祭日]にレコードが存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHolidayFlag(string $targetDate): bool
    {
        return parent::selectExistPublicHoliday($targetDate);
    }
    //endregion


    //region executeTransInsertDakokuAppend()関連メソッド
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
     * @param string $kigyoCode      [企業CD]
     * @param string $employeeCode   [社員CD]
     * @param string $targetDate     [年月日]
     * @param string $dakokuDateTime [打刻日時]
     * @param string $userId         [ﾕｰｻﾞID]
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBAutoDakokuManagement(string $kigyoCode, string $employeeCode, string $targetDate, string $dakokuDateTime, string $userId): int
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
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate_1', $targetDate);
        $stmt->bindStrValue('targetDate_2', $targetDate);
        $stmt->bindStrValue('targetDate_3', $targetDate);
        $stmt->bindStrValue('userId', $userId);
        $stmt->bindStrValue('updateDateTime', $dakokuDateTime);

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [L_認証時顔画像]の更新処理（打刻付加情報登録トランザクション処理）
     *
     * 該当社員で指定の[identification_id]の１日以内直近のレコードが存在した場合に更新を実施
     *
     * @param string $kigyoCode        [企業CD]
     * @param string $employeeCode     [社員CD]
     * @param string $dakokuKubun      打刻区分
     * @param string $dakokuDateTime   [打刻日時]
     * @param string $identificationId [identification_id]
     * @param string $count1           カウント1
     * @param string $count2           カウント2
     * @param string $count3           カウント3
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateLAuthenticatedFacialImage(string $kigyoCode, string $employeeCode, string $dakokuKubun, string $dakokuDateTime, string $identificationId, string $count1, string $count2, string $count3): int
    {
        //・認証日時の取得
        $sql = <<<'SQL'
SELECT TOP 1 [認証日時] FROM [L_認証時顔画像] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [認証日時] BETWEEN :dateTimeFrom AND :dateTimeTo
 AND [identification_id] = :identificationId
 ORDER BY [認証日時] DESC
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('dateTimeFrom', date_create_immutable('-1 day')->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('dateTimeTo', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('identificationId', $identificationId);
        try {
            //単一項目取得
            $authenticateDateTime = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $authenticateDateTime = NULL;
        }
        if ($authenticateDateTime) {
            //・打刻区分の取得：カウント1～3、部署移動の中ではMINを取得する
            if ($dakokuKubun > DakokuKubun::COUNT3 && $count3 > 0) {
                $dakokuKubun = DakokuKubun::COUNT3;
            }
            if ($dakokuKubun > DakokuKubun::COUNT2 && $count2 > 0) {
                $dakokuKubun = DakokuKubun::COUNT2;
            }
            if ($dakokuKubun > DakokuKubun::COUNT1 && $count1 > 0) {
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
            $stmt->bindStrValue('dakokuDateTime', $dakokuDateTime);
            $stmt->bindIntValue('dakokuKubun', $dakokuKubun);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('shainCode', $employeeCode);
            $stmt->bindStrValue('authenticateDateTime', $authenticateDateTime);

            //UPDATE実行
            return $stmt->executeSql();
        }
        return 0;
    }
    //endregion

    //region validateDakokuData()関連メソッド
    /**
     * 勤怠締済か否かの検証処理
     *
     * ・[B_勤怠実績締集計F]にデータが存在していると、勤怠締済でＮＧ
     * ・[B_勤怠実績締F2024]にデータが存在していると、勤怠締済でＮＧ
     *
     * @param string       $kigyoCode      [企業CD]
     * @param string       $employeeCode   [社員CD]
     * @param string       $targetDate     [年月日]
     * @param string       $dakokuDateTime [打刻日時]
     * @param ShainSetting $employeeInfo   社員情報
     * @param KintaiMaster $kintaiMaster   [TMP_店舗別勤怠基本]のデータ
     * @return bool true:ＯＫ、false:ＮＧ(勤怠締済)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidateShimeFinished(string $kigyoCode, string $employeeCode, string $targetDate, string $dakokuDateTime, ShainSetting $employeeInfo, KintaiMaster $kintaiMaster): bool
    {
        // [B_勤怠実績締集計F]にデータが存在していると、締済みでＮＧ
        $sql = <<<'SQL'
SELECT * FROM [B_勤怠実績締集計F] WITH(UPDLOCK)
 WHERE EXISTS
(SELECT * FROM [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018] WITH(UPDLOCK)
 WHERE [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[打刻日時] = :dakokuDateTime
 AND [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[企業CD] = :kigyoCode
 AND [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[社員CD] = :employeeCode
 AND [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[年月日] = :targetDate
 AND [B_勤怠実績締集計F].[企業CD] = [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[企業CD]
 AND [B_勤怠実績締集計F].[年月] >= :getsudo
 AND [B_勤怠実績締集計F].[社員CD] = [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[社員CD]
)
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('dakokuDateTime', $dakokuDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        if ($employeeInfo->getShainKubun() === '0') {
            $stmt->bindStrValue('getsudo', $this->getGetsudo($targetDate, $kintaiMaster->getByColName('締日'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞ')));
        } else {
            $stmt->bindStrValue('getsudo', $this->getGetsudo($targetDate, $kintaiMaster->getByColName('締日PA'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞPA')));
        }
        //存在チェック
        if ($stmt->selectExistData()) {
            return false;
        }

        // [B_勤怠実績締F2024]にデータが存在していると、締済みでＮＧ
        $sql = <<<'SQL'
SELECT * FROM [B_勤怠実績締F2024] WITH(UPDLOCK)
 WHERE EXISTS
(SELECT * FROM [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018] WITH(UPDLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[企業CD]
 AND [M_店舗].[店舗CD] = :tenpoCode
 WHERE [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[打刻日時] = :dakokuDateTime
 AND [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[企業CD] = :kigyoCode
 AND [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[社員CD] = :employeeCode
 AND [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[年月日] = :targetDate
 AND [B_勤怠実績締F2024].[企業CD] = [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[企業CD]
 AND [B_勤怠実績締F2024].[FCｵｰﾅｰ企業CD] = ISNULL([M_店舗].[FCｵｰﾅｰ企業CD], 0)
 AND [B_勤怠実績締F2024].[従業員区分] = :employeeKubun
 AND [B_勤怠実績締F2024].[締年月度] >= :getsudo
)
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('dakokuDateTime', $dakokuDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('tenpoCode', $employeeInfo->getTenpoCode());
        $stmt->bindIntValue('employeeKubun', $employeeInfo->getShainKubun() == '0' ? 0 : 1);
        if ($employeeInfo->getShainKubun() === '0') {
            $stmt->bindStrValue('getsudo', $this->getGetsudo($targetDate, $kintaiMaster->getByColName('締日'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞ')));
        } else {
            $stmt->bindStrValue('getsudo', $this->getGetsudo($targetDate, $kintaiMaster->getByColName('締日PA'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞPA')));
        }
        //存在チェック
        if ($stmt->selectExistData()) {
            return false;
        }

        //未締→OK
        return true;
    }

    /**
     * 勤怠確認済か否かの検証処理
     *
     * ・[B_勤怠実績確認F].[確認日時]または[確認日時PA]にデータが存在していると、勤怠確認済でＮＧ
     *
     * @param string       $kigyoCode    [企業CD]
     * @param string       $targetDate   [年月日]
     * @param ShainSetting $employeeInfo 社員情報
     * @param KintaiMaster $kintaiMaster [TMP_店舗別勤怠基本]のデータ
     * @return bool true:ＯＫ、false:ＮＧ(勤怠確認済)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidateConfirmed(string $kigyoCode, string $targetDate, ShainSetting $employeeInfo, KintaiMaster $kintaiMaster): bool
    {
        switch ($employeeInfo->getKintaiValidateKubun()) {
            case TimeRecorderDao::KINTAI_CHECK_KUBUN_EMPLOYEE: //1:店舗単位(従業員ごとの確認機能付き)
            case TimeRecorderDao::KINTAI_CHECK_KUBUN_TENPO:    //3:店舗単位
                //SQL構築
                $sql = <<<'SQL'
SELECT * FROM [B_勤怠実績確認F] WITH(ROWLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [月度] >= :getsudo
 AND ([確認日時] > '' OR [確認日時PA] > '')
SQL;
                break;
            case TimeRecorderDao::KINTAI_CHECK_KUBUN_SHAIN_PA: //2:社員/PA単位
                if ($employeeInfo->getShainKubun() === '0') {
                    //SQL構築（社員区分＝0(社員)）
                    $sql = <<<'SQL'
SELECT * FROM [B_勤怠実績確認F] WITH(ROWLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [月度] >= :getsudo
 AND [確認日時] > ''
SQL;
                } else {
                    //SQL構築（社員区分＝1(パート) or 2(アルバイト)）
                    $sql = <<<'SQL'
SELECT * FROM [B_勤怠実績確認F] WITH(ROWLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [月度PA] >= :getsudo
 AND [確認日時PA] > ''
SQL;
                }
                break;
            default:
                //0:使用しない → 常にＯＫ
                return true;
        }
        //SQL構築
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $employeeInfo->getTenpoCode());
        if ($employeeInfo->getShainKubun() === '0') {
            $stmt->bindStrValue('getsudo', $this->getGetsudo($targetDate, $kintaiMaster->getByColName('締日'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞ')));
        } else {
            $stmt->bindStrValue('getsudo', $this->getGetsudo($targetDate, $kintaiMaster->getByColName('締日PA'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞPA')));
        }
        //存在チェック
        if ($stmt->selectExistData()) {
            return false;
        }

        //未確認→OK
        return true;
    }

    /**
     * 処理済み最新[打刻日時]の取得処理。
     *
     * @param string $kigyoCode    [企業CD]
     * @param string $employeeCode [社員CD]
     * @param string $targetDate   [年月日]
     * @return string 処理済み最新[打刻日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectLatestDakokuDateTime(string $kigyoCode, string $employeeCode, string $targetDate): string
    {
        //SQL構築
        $sql = <<<'SQL'
SELECT
 IsNull(MAX([打刻日時]), '0000/00/00 00:00:00') AS 打刻日時
 FROM [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018] WITH(UPDLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [年月日] = :targetDate
 AND [処理ステータス] = 9
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0000/00/00 00:00:00';
        }
    }

    /**
     * 勤怠実績・応援実績の時間リスト取得処理
     *
     * @param string $kigyoCode    [企業CD]
     * @param string $employeeCode [社員CD]
     * @param string $targetDate   [年月日]
     * @param string $switchTime   日付切り替え時間
     * @return array [出勤時間, 退勤時間, 休憩1開始時間, 休憩1終了時間, 休憩2開始時間, 休憩2終了時間, 休憩3開始時間, 応援開始時間, 応援終了時間]
     * @throws AspitDatabaseArgumentException
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiOuenTimeList(string $kigyoCode, string $employeeCode, string $targetDate, string $switchTime): array
    {
        //SQL構築
        $sql = <<<'SQL'
SELECT IsNull(B_勤怠実績F.出勤時間, '') AS 出勤時間
     , IsNull(B_勤怠実績F.退勤時間, '') AS 退勤時間
     , IsNull(B_勤怠実績F.休憩1開始時間, '') AS 休憩1開始時間
     , IsNull(B_勤怠実績F.休憩1終了時間, '') AS 休憩1終了時間
     , IsNull(B_勤怠実績F.休憩2開始時間, '') AS 休憩2開始時間
     , IsNull(B_勤怠実績F.休憩2終了時間, '') AS 休憩2終了時間
     , IsNull(B_勤怠実績F.休憩3開始時間, '') AS 休憩3開始時間
     , IsNull(B_勤怠実績F.休憩3終了時間, '') AS 休憩3終了時間
     , IsNull((SELECT TOP 1 B_応援実績F.応援開始時間
                 FROM B_応援実績F
                WHERE B_応援実績F.企業CD = :kigyoCode_1
                  AND B_応援実績F.社員CD = :employeeCode_1
                  AND B_応援実績F.年月日 = :targetDate_1
                  AND B_応援実績F.応援開始時間 <> ''
                ORDER BY
                     CASE WHEN B_応援実績F.応援開始時間 < :dateChangeTime_1 THEN 'a' ELSE '' END + B_応援実績F.応援開始時間 DESC
              ), '') AS 応援開始時間
     , IsNull((SELECT TOP 1 B_応援実績F.応援終了時間
                 FROM B_応援実績F
                WHERE B_応援実績F.企業CD = :kigyoCode_2
                  AND B_応援実績F.社員CD = :employeeCode_2
                  AND B_応援実績F.年月日 = :targetDate_2
                  AND B_応援実績F.応援終了時間 <> ''
                ORDER BY
                     CASE WHEN B_応援実績F.応援終了時間 < :dateChangeTime_2 THEN 'a' ELSE '' END + B_応援実績F.応援終了時間 DESC
              ), '') AS 応援終了時間
  FROM B_勤怠実績F
 WHERE B_勤怠実績F.企業CD = :kigyoCode_3
   AND B_勤怠実績F.社員CD = :employeeCode_3
   AND B_勤怠実績F.年月日 = :targetDate_3
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCode);
        $stmt->bindIntValue('employeeCode_1', $employeeCode);
        $stmt->bindIntValue('employeeCode_2', $employeeCode);
        $stmt->bindIntValue('employeeCode_3', $employeeCode);
        $stmt->bindStrValue('targetDate_1', $targetDate);
        $stmt->bindStrValue('targetDate_2', $targetDate);
        $stmt->bindStrValue('targetDate_3', $targetDate);
        $stmt->bindStrValue('dateChangeTime_1', $switchTime);
        $stmt->bindStrValue('dateChangeTime_2', $switchTime);

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * 勤怠データ取得処理。
     *
     * TimeRecorderDao->selectKintaiData()の移植実装
     *
     * @param string $kigyoCode    [企業CD]
     * @param string $employeeCode [社員CD]
     * @param string $targetDate   [年月日]
     * @return array 勤怠データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBKintai(string $kigyoCode, string $employeeCode, string $targetDate): array
    {
        $sql = <<<sql
SELECT B_勤怠実績F.企業CD
     , B_勤怠実績F.社員CD
     , B_勤怠実績F.年月日
     , B_勤怠実績F.店舗CD
     , B_勤怠実績F.部署CD
     , B_勤怠実績F.勤務区分
     , IsNull(VM_勤怠基本勤務区分設定2018.種別, 1) AS 勤務種別
     , IsNull(打刻出勤時間, '') AS 打刻出勤時間
     , IsNull(打刻退勤時間, '') AS 打刻退勤時間
     , IsNull(出勤時間, '') AS 出勤時間
     , IsNull(退勤時間, '') AS 退勤時間
     , IsNull(打刻休憩1開始時間, '') AS 打刻休憩1開始時間
     , IsNull(打刻休憩1終了時間, '') AS 打刻休憩1終了時間
     , IsNull(休憩1開始時間    , '') AS 休憩1開始時間
     , IsNull(休憩1終了時間    , '') AS 休憩1終了時間
     , IsNull(打刻休憩2開始時間, '')  AS 打刻休憩2開始時間
     , IsNull(打刻休憩2終了時間, '')  AS 打刻休憩2終了時間
     , IsNull(休憩2開始時間    , '') AS 休憩2開始時間
     , IsNull(休憩2終了時間    , '') AS 休憩2終了時間
     , IsNull(打刻休憩3開始時間, '') AS 打刻休憩3開始時間
     , IsNull(打刻休憩3終了時間, '') AS 打刻休憩3終了時間
     , IsNull(休憩3開始時間    , '') AS 休憩3開始時間
     , IsNull(休憩3終了時間    , '') AS 休憩3終了時間
  FROM B_勤怠実績F WITH (ROWLOCK, UPDLOCK)
  LEFT JOIN
       VM_勤怠基本勤務区分設定2018
    ON B_勤怠実績F.企業CD   = VM_勤怠基本勤務区分設定2018.企業CD
   AND B_勤怠実績F.店舗CD   = VM_勤怠基本勤務区分設定2018.店舗CD
   AND B_勤怠実績F.勤務区分 = VM_勤怠基本勤務区分設定2018.区分
 WHERE B_勤怠実績F.企業CD = :kigyoCode
   AND B_勤怠実績F.社員CD = :employeeCode
   AND B_勤怠実績F.年月日 = :targetDate
sql;

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('employeeCode', $employeeCode);
            $stmt->bindStrValue('targetDate', $targetDate);

            //SQL実行
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]より、ペア退店打刻（候補）の打刻データ取得処理。
     *
     * TimeRecorderDao->registerDakokuStoreIn()の移植実装
     * 処理ステータス＝1(エラー)を除外するように改修
     *
     * @param string $kigyoCode      [企業CD]
     * @param string $employeeCode   [社員CD]
     * @param string $targetDate     [年月日]
     * @param string $dakokuDateTime [打刻日時]
     * @return array 事前打刻データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBTimeRecorderPairStoreOut(string $kigyoCode, string $employeeCode, string $targetDate, string $dakokuDateTime): array
    {
        //カウント打刻と部署移動打刻を除く
        $sql = <<<sql
SELECT TOP 1
       打刻日時
     , 打刻区分
     , 入力店舗CD
     , 入力部署CD
     , まるめ時刻
     , 処理ステータス
  FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
 WHERE 企業CD   = :kigyoCode
   AND 社員CD   = :employeeCode
   AND 年月日   = :targetDate
   AND 打刻日時 < :dakokuDateTime
   AND 処理ステータス <> 1
   AND 打刻区分 NOT IN (8, 9, 10, 11)
 ORDER BY
       打刻日時 DESC
sql;

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('employeeCode', $employeeCode);
            $stmt->bindStrValue('targetDate', $targetDate);
            $stmt->bindStrValue('dakokuDateTime', $dakokuDateTime);

            //SQL実行
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]より、直前処理済み打刻データ取得処理。
     *
     * TimeRecorderDao->selectExistsCheckDakokuSameTenpo()の改変移植実装
     *
     * @param string $kigyoCode    [企業CD]
     * @param string $employeeCode [社員CD]
     * @param string $targetDate   [年月日]
     * @return array 事前打刻データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBTimeRecorderLastFinished(string $kigyoCode, string $employeeCode, string $targetDate): array
    {
        //カウント打刻を除く
        $sql = <<<sql
SELECT TOP 1
       打刻日時
     , 打刻区分
     , 入力店舗CD
     , 入力部署CD
     , まるめ時刻
     , 処理ステータス
  FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
 WHERE 企業CD   = :kigyoCode
   AND 社員CD   = :employeeCode
   AND 年月日   = :targetDate
   AND 処理ステータス = 9
   AND 打刻区分 NOT IN (8, 9, 10)
 ORDER BY
       打刻日時 DESC
sql;

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('employeeCode', $employeeCode);
            $stmt->bindStrValue('targetDate', $targetDate);

            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]より、直前打刻データ取得処理。
     *
     * TimeRecorderDao->registerDakokuBusho()の移植実装
     *
     * @param string $kigyoCode      [企業CD]
     * @param string $employeeCode   [社員CD]
     * @param string $targetDate     [年月日]
     * @param string $dakokuDateTime [打刻日時]
     * @return array 事前打刻データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBTimeRecorderLastNotError(string $kigyoCode, string $employeeCode, string $targetDate, string $dakokuDateTime): array
    {
        //カウント打刻を除く
        $sql = <<<sql
SELECT TOP 1
       打刻日時
     , 打刻区分
     , 入力店舗CD
     , 入力部署CD
     , まるめ時刻
     , 処理ステータス
  FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
 WHERE 企業CD   = :kigyoCode
   AND 社員CD   = :employeeCode
   AND 年月日   = :targetDate
   AND 打刻日時 < :dakokuDateTime
   AND 打刻区分 NOT IN (8, 9, 10)
   AND 処理ステータス <> 1
 ORDER BY
       打刻日時 DESC
sql;

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('employeeCode', $employeeCode);
            $stmt->bindStrValue('targetDate', $targetDate);
            $stmt->bindStrValue('dakokuDateTime', $dakokuDateTime);

            //SQL実行
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    //endregion

    //region executeTransInsertKintai()の休憩関連メソッド
    /**
     * 休憩丸め時間を取得する処理。
     *
     * 元は、\vbs_common\csKintaiCommon_GetRestMarumeTimeから移植した、TimeRecorderDao->getRestRoundTime()
     * 参考に改修
     *
     * @param string $restTimeFrom   休憩開始時間(HH:mm) ※まるめ前
     * @param string $restTimeTo     休憩終了時間(HH:mm)※まるめ前
     * @param string $restRoundMin   休憩時間まるめ分
     * @param string $restRoundKubun 休憩時間まるめ区分(0:前後 1:前 2:後)
     * @return array まるめ後の[$restTimeFrom, $restTimeTo]
     */
    public function calculateRestTimeFromTo(string $restTimeFrom, string $restTimeTo, string $restRoundMin, string $restRoundKubun): array
    {
        switch ($restRoundKubun) {
            case '1': //前
            case '2': //後
                // 実休憩時間を算出(丸め分で切上げ)
                $restDateTimeFrom = date_create_immutable("2000/01/01 $restTimeFrom");
                if ($restTimeFrom <= $restTimeTo) {
                    $restDateTimeTo = date_create_immutable("2000/01/01 $restTimeTo");
                } else {
                    $restDateTimeTo = date_create_immutable("2000/01/02 $restTimeTo");
                }
                $interval = $restDateTimeTo->diff($restDateTimeFrom);
                $restMinute = ($interval->h * 60) + $interval->i;
                if ($restMinute % ((int)$restRoundMin) > 0) {
                    $restMinute = ((int)($restMinute / ((int)$restRoundMin)) + 1) * ((int)$restRoundMin);
                }

                if ($restRoundKubun == '1') {
                    //1:前(開始時間から終了時間を計算する)
                    $restTimeFrom = $this->getRoundTime($restTimeFrom, $restRoundMin, '1');
                    $restTimeTo = date_create_immutable("2000/01/01 $restTimeFrom")->modify("$restMinute minutes")->format('H:i');
                } else {
                    //2:後(終了時間から開始時間を計算する)
                    $restTimeTo = $this->getRoundTime($restTimeTo, $restRoundMin, '0');
                    $restTimeFrom = date_create_immutable("2000/01/01 $restTimeTo")->modify("-$restMinute minutes")->format('H:i');
                }
                break;
            default: //0:前後
                // 開始時間 ⇒ 切捨て
                $restTimeFrom = $this->getRoundTime($restTimeFrom, $restRoundMin, '1');
                // 終了時間 ⇒ 切上
                $restTimeTo = $this->getRoundTime($restTimeTo, $restRoundMin, '0');
                break;

        }
        return [$restTimeFrom, $restTimeTo];
    }
    //endregion

    //region executeTransInsertKintai()の[B_勤怠実績F]関連メソッド
    /**
     * [B_勤怠実績F]の登録処理。
     *
     * @param array        $requestData  リクエストデータ
     * @param ShainSetting $employeeInfo 社員情報
     * @param array        $restTimeList 休憩時間の情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBKintaiDataF(array $requestData, ShainSetting $employeeInfo, array $restTimeList)
    {
        //SQL
        $sql = <<<sql
INSERT INTO [B_勤怠実績F]
([企業CD]
,[年月日]
,[社員CD]
,[店舗CD]
,[部署CD]
,[勤務区分]
,[打刻出勤時間]
,[打刻退勤時間]
,[打刻休憩1開始時間]
,[打刻休憩1終了時間]
,[出勤時間]
,[退勤時間]
,[休憩1開始時間]
,[休憩1終了時間]
,[遅刻早退時間]
,[ｶｳﾝﾄ1]
,[ｶｳﾝﾄ2]
,[ｶｳﾝﾄ3]
,[入力店舗CD]
,[表示用社員CD]
,[社員区分]
,[氏名]
,[備考]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(:kigyoCode
,:targetDate
,:employeeCode
,:tenpoCode
,:bushoCode
,:workKubun
,:workDateTimeFrom
,:workDateTimeTo
,:rest1DateTimeFrom
,:rest1DateTimeTo
,:workTimeFrom
,:workTimeTo
,:rest1TimeFrom
,:rest1TimeTo
,:earlyDelayTime
,:count1
,:count2
,:count3
,:inputTenpoCode
,:displayEmployeeCode
,:employeeKubun
,:employeeName
,''
,:userId
,:updateDateTime
)
sql;
        //登録用変数の初期化
        $workKubun = 0;         //[勤務区分]
        $workDateTimeFrom = ''; //[打刻出勤時間]
        $workTimeFrom = '';     //[出勤時間]
        $workDateTimeTo = '';   //[打刻退勤時間]
        $workTimeTo = '';       //[退勤時間]
        $count1 = 0;            //[ｶｳﾝﾄ1]
        $count2 = 0;            //[ｶｳﾝﾄ2]
        $count3 = 0;            //[ｶｳﾝﾄ3]
        $earlyDelayTime = '0';  //[遅刻早退時間]
        switch ($requestData["hidDakokuKubun"]) {
            case DakokuKubun::IN:
                $workDateTimeFrom = $requestData['dakokuDateTime']->format('Y/m/d H:i');
                $workTimeFrom = $requestData['hidRoundTime'];
                // 出勤打刻時、[遅刻早退時間]の取得
                $earlyDelayTime = $this->selectDelayTimeByDakokuIn($requestData, $employeeInfo);
                if ($earlyDelayTime > 0) {
                    $workKubun = $this->selectEarlyDelayWorkKubun($requestData, $employeeInfo);
                }
                break;
            case DakokuKubun::OUT :
                $workDateTimeTo = $requestData['dakokuDateTime']->format('Y/m/d H:i');
                $workTimeTo = $requestData['hidRoundTime'];
                break;
        }
        if ($employeeInfo->getTenpoCode() === $requestData["hidTenpoCode"] && $employeeInfo->getBushoCode() === $requestData["hidChangeBushoCode"]) {
            $count1 = $requestData["hidCount1"];
            $count2 = $requestData["hidCount2"];
            $count3 = $requestData["hidCount3"];
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
        $stmt->bindStrValue('targetDate', $requestData["targetDate"]);
        $stmt->bindIntValue('employeeCode', $requestData["hidEmployeeCode"]);
        $stmt->bindIntValue('tenpoCode', $employeeInfo->getTenpoCode());
        $stmt->bindIntValue('bushoCode', $employeeInfo->getBushoCode());
        $stmt->bindIntValue('workKubun', $workKubun);
        $stmt->bindStrValue('workDateTimeFrom', $workDateTimeFrom);
        $stmt->bindStrValue('workDateTimeTo', $workDateTimeTo);
        $stmt->bindStrValue('rest1DateTimeFrom', $restTimeList['restDateTimeFrom']);
        $stmt->bindStrValue('rest1DateTimeTo', $restTimeList['restDateTimeTo']);
        $stmt->bindStrValue('workTimeFrom', $workTimeFrom);
        $stmt->bindStrValue('workTimeTo', $workTimeTo);
        $stmt->bindStrValue('rest1TimeFrom', $restTimeList['restTimeFrom']);
        $stmt->bindStrValue('rest1TimeTo', $restTimeList['restTimeTo']);
        $stmt->bindDecValue('earlyDelayTime', $earlyDelayTime);
        $stmt->bindIntValue('count1', $count1);
        $stmt->bindIntValue('count2', $count2);
        $stmt->bindIntValue('count3', $count3);
        $stmt->bindIntValue('inputTenpoCode', $employeeInfo->getTenpoCode());
        $stmt->bindStrValue('displayEmployeeCode', $employeeInfo->getShainCodeForDisplay());
        $stmt->bindStrValue('employeeKubun', $employeeInfo->getShainKubun());
        $stmt->bindStrValue('employeeName', $employeeInfo->getShainName());
        $stmt->bindStrValue('userId', $requestData["hidUserId"]);
        $stmt->bindStrValue('updateDateTime', $requestData['dakokuDateTime']->format('Y/m/d H:i:s'));
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [B_勤怠実績F]の更新処理。
     *
     * @param array        $requestData  リクエストデータ
     * @param ShainSetting $employeeInfo 社員情報
     * @param array        $bKintaiData  [B_勤怠実績F]データ
     * @param array        $restTimeList 休憩時間の情報
     * @param int          $targetIdx    休憩時間のIndex
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateBKintaiDataF(array $requestData, ShainSetting $employeeInfo, array $bKintaiData, array $restTimeList, int $targetIdx)
    {
        //SQL
        $sql = <<<sql
UPDATE [B_勤怠実績F] SET
 [店舗CD] = :tenpoCode
,[部署CD] = :bushoCode
,[ﾕｰｻﾞID] = :userId
,[更新日付] = :updateDateTime
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
sql;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $requestData["hidKigyoCode"]);
        $parameterInfoList->addStrValue('targetDate', $requestData["targetDate"]);
        $parameterInfoList->addIntValue('employeeCode', $requestData["hidEmployeeCode"]);
        $parameterInfoList->addIntValue('tenpoCode', $employeeInfo->getTenpoCode());
        $parameterInfoList->addIntValue('bushoCode', $employeeInfo->getBushoCode());
        $parameterInfoList->addStrValue('userId', $requestData["hidUserId"]);
        $parameterInfoList->addStrValue('updateDateTime', $requestData['dakokuDateTime']->format('Y/m/d H:i:s'));
        $updateItemList = ['[部署CD] = :bushoCode'];

        //可変の更新項目
        $executeUpdate = false;
        $earlyDelayTime = '0';
        switch ($requestData["hidDakokuKubun"]) {
            case DakokuKubun::IN:
                $executeUpdate = true;
                $updateItemList[] = '[打刻出勤時間] = :workDateTimeFrom';
                $updateItemList[] = '[出勤時間] = :workTimeFrom';
                $parameterInfoList->addStrValue('workDateTimeFrom', $requestData['dakokuDateTime']->format('Y/m/d H:i'));
                $parameterInfoList->addStrValue('workTimeFrom', $requestData['hidRoundTime']);
                // 出勤打刻時、[遅刻早退時間]の取得
                $earlyDelayTime = $this->selectDelayTimeByDakokuIn($requestData, $employeeInfo);
                break;
            case DakokuKubun::OUT:
                $executeUpdate = true;
                $updateItemList[] = '[打刻退勤時間] = :workDateTimeTo';
                $updateItemList[] = '[退勤時間] = :workTimeTo';
                $parameterInfoList->addStrValue('workDateTimeTo', $requestData['dakokuDateTime']->format('Y/m/d H:i'));
                $parameterInfoList->addStrValue('workTimeTo', $requestData['hidRoundTime']);
                // 退勤打刻時、[遅刻早退時間]の取得
                $earlyDelayTime = $this->selectDelayTimeByDakokuOut($requestData, $employeeInfo, $bKintaiData);
                break;
        }
        if ($earlyDelayTime > 0) {
            //遅刻早退がある場合、勤務区分と遅刻早退時間を更新
            $executeUpdate = true;
            $updateItemList[] = '[勤務区分] = :workKubun';
            $updateItemList[] = '[遅刻早退時間] = [遅刻早退時間] + :earlyDelayTime';
            $parameterInfoList->addIntValue('workKubun', $this->selectEarlyDelayWorkKubun($requestData, $employeeInfo));
            $parameterInfoList->addDecValue('earlyDelayTime', $earlyDelayTime);
        } elseif ($bKintaiData['勤務種別'] === WorkKubunType::REST || $bKintaiData["勤務種別"] === WorkKubunType::HOLIDAY) {
            //既存の勤務種別が休暇or休日の場合、勤務区分を0にリセット
            $executeUpdate = true;
            $updateItemList[] = '[勤務区分] = 0';
        }
        if ($restTimeList) {
            //休憩がある場合登録
            if ($restTimeList['restTimeFrom'] > '') {
                $executeUpdate = true;
                $updateItemList[] = "[打刻休憩{$targetIdx}開始時間] = :restDateTimeFrom";
                $updateItemList[] = "[休憩{$targetIdx}開始時間] = :restTimeFrom";
                $parameterInfoList->addStrValue('restDateTimeFrom', $restTimeList['restDateTimeFrom']);
                $parameterInfoList->addStrValue('restTimeFrom', $restTimeList['restTimeFrom']);
            }
            if ($restTimeList['restTimeTo'] > '') {
                $executeUpdate = true;
                $updateItemList[] = "[打刻休憩{$targetIdx}終了時間] = :restDateTimeTo";
                $updateItemList[] = "[休憩{$targetIdx}終了時間] = :restTimeTo";
                $parameterInfoList->addStrValue('restDateTimeTo', $restTimeList['restDateTimeTo']);
                $parameterInfoList->addStrValue('restTimeTo', $restTimeList['restTimeTo']);
            }
        }
        if ($employeeInfo->getTenpoCode() === $requestData["hidTenpoCode"] && $employeeInfo->getBushoCode() === $requestData["hidChangeBushoCode"]) {
            //打刻と所属が同一の場合、カウントを登録
            $executeUpdate = true;
            $updateItemList[] = '[ｶｳﾝﾄ1] = [ｶｳﾝﾄ1] + :count1';
            $updateItemList[] = '[ｶｳﾝﾄ2] = [ｶｳﾝﾄ2] + :count2';
            $updateItemList[] = '[ｶｳﾝﾄ3] = [ｶｳﾝﾄ3] + :count3';
            $parameterInfoList->addIntValue('count1', $requestData["hidCount1"]);
            $parameterInfoList->addIntValue('count2', $requestData["hidCount2"]);
            $parameterInfoList->addIntValue('count3', $requestData["hidCount3"]);
        }
        if ($executeUpdate) {
            $sql = str_replace('[部署CD] = :bushoCode', implode(',', $updateItemList), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);
            //UPDATE実行
            $stmt->executeSql();
        }
    }

    //region 遅刻早退計算用のサブルーチン

    /**
     * 出勤打刻時の遅刻時間を取得する処理。
     *
     * @param array        $requestData  リクエストデータ
     * @param ShainSetting $employeeInfo 社員情報
     * @return string 遅刻時間（十進小数・小数4桁有効）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDelayTimeByDakokuIn(array $requestData, ShainSetting $employeeInfo): string
    {
        switch ($employeeInfo->getShainKubun()) {
            case ShainMaster::SHAIN_KUBUN_PART:
                $sql = 'SELECT [遅刻早退計算区分P] FROM [TMP_店舗別勤怠基本] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode';
                break;
            case ShainMaster::SHAIN_KUBUN_ARBEIT:
                $sql = 'SELECT [遅刻早退計算区分A] FROM [TMP_店舗別勤怠基本] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode';
                break;
            default: //ShainMaster::SHAIN_KUBUN_SHAIN
                $sql = 'SELECT [遅刻早退計算区分] FROM [TMP_店舗別勤怠基本] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode';
                break;
        }

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
        $stmt->bindIntValue('tenpoCode', $employeeInfo->getTenpoCode());
        try {
            //単一項目取得
            $calcKubun = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }

        //基準時刻の取得
        switch ($calcKubun) {
            case TimeRecorderDao::EARLY_DELAY_CALC_SHIFT: // シフトから計算
                $sql = 'SELECT [出勤時間] FROM [E_勤怠F] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [社員CD] = :employeeCode AND [年月日] = :targetDate';
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
                $stmt->bindIntValue('employeeCode', $requestData["hidEmployeeCode"]);
                $stmt->bindStrValue('targetDate', $requestData["targetDate"]);
                try {
                    //単一項目取得
                    $workTimeFrom = $stmt->selectFirstData();
                } catch (AspitNoRecordException $e) {
                    return '0';
                }
                break;
            case TimeRecorderDao::EARLY_DELAY_CALC_BASIC: // 勤怠基本情報から計算
                $workTimeFrom = $employeeInfo->getBaseTimeStart();
                break;
            default:
                //その他のケースは計算しない
                return '0.0';
        }

        //計算
        if ($workTimeFrom && $requestData["hidRoundTime"] > $workTimeFrom) {
            return $this->differentDateTime($requestData["hidRoundTime"], $workTimeFrom);
        } else {
            return '0.0';
        }
    }

    /**
     * 退勤打刻時の遅刻時間を取得する処理。
     *
     * @param array        $requestData  リクエストデータ
     * @param ShainSetting $employeeInfo 社員情報
     * @param array        $bKintaiData  [B_勤怠実績F]データ
     * @return string 遅刻時間（十進小数・小数4桁有効）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDelayTimeByDakokuOut(array $requestData, ShainSetting $employeeInfo, array $bKintaiData): string
    {
        switch ($employeeInfo->getShainKubun()) {
            case ShainMaster::SHAIN_KUBUN_PART:
                $sql = 'SELECT [遅刻早退計算区分P] FROM [TMP_店舗別勤怠基本] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode';
                break;
            case ShainMaster::SHAIN_KUBUN_ARBEIT:
                $sql = 'SELECT [遅刻早退計算区分A] FROM [TMP_店舗別勤怠基本] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode';
                break;
            default: //ShainMaster::SHAIN_KUBUN_SHAIN
                $sql = 'SELECT [遅刻早退計算区分] FROM [TMP_店舗別勤怠基本] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode';
                break;
        }

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
        $stmt->bindIntValue('tenpoCode', $employeeInfo->getTenpoCode());
        try {
            //単一項目取得
            $calcKubun = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }

        //基準時刻の取得
        switch ($calcKubun) {
            case TimeRecorderDao::EARLY_DELAY_CALC_SHIFT: // シフトから計算
                $sql = 'SELECT [出勤時間],[退勤時間] FROM [E_勤怠F] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [社員CD] = :employeeCode AND [年月日] = :targetDate';
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
                $stmt->bindIntValue('employeeCode', $requestData["hidEmployeeCode"]);
                $stmt->bindStrValue('targetDate', $requestData["targetDate"]);
                try {
                    //１行の全項目取得
                    $row = $stmt->selectFirstRow();
                    $workTimeFrom = $row['出勤時間'];
                    $workTimeTo = $row['退勤時間'];
                } catch (AspitNoRecordException $e) {
                    return '0.0';
                }
                break;
            case TimeRecorderDao::EARLY_DELAY_CALC_BASIC: // 勤怠基本情報から計算
                $workTimeFrom = $employeeInfo->getBaseTimeStart();
                $workTimeTo = $employeeInfo->getBaseTimeEnd();
                break;
            case TimeRecorderDao::EARLY_DELAY_CALC_PLANED: // 日の所定労働時間から計算
                if ($bKintaiData) {
                    $workTimeFrom = $bKintaiData['出勤時間'];
                } else {
                    return '0.0';
                }
                $workTimeTo = $requestData["hidRoundTime"];
                $workTimeDiff = $this->differentDateTime($workTimeFrom, $workTimeTo);
                if ($workTimeFrom > $workTimeTo) {
                    // 日またぎ
                    $workTimeDiff = 24 - $workTimeDiff;
                }
                //所定時間の取得
                $sql = <<<SQL
SELECT
 CASE
 WHEN ISNULL([M_変形労働ﾊﾟﾀｰﾝ].[日労働時間留学生], 0) > 0 AND [M_変形労働基本設定].[留学生管理区分] > 0 AND [M_変形労働基本設定].[留学生管理区分] IN ([M_社員].[管理区分], [M_社員].[管理区分2], [M_社員].[管理区分3])
 THEN [M_変形労働ﾊﾟﾀｰﾝ].[日労働時間留学生]
 WHEN [M_社員].[社員区分] = 0
 THEN CASE
      WHEN ISNULL([M_変形労働ﾊﾟﾀｰﾝ].[日労働時間], 0) > 0 THEN [M_変形労働ﾊﾟﾀｰﾝ].[日労働時間]
      WHEN ISNULL([M_社員].[所定時間],            0) > 0 THEN [M_社員].[所定時間]
      WHEN ISNULL(所定時間設定_店舗.[日所定時間], 0) > 0 THEN 所定時間設定_店舗.[日所定時間]
      WHEN ISNULL(所定時間設定_ＦＣ.[日所定時間], 0) > 0 THEN 所定時間設定_ＦＣ.[日所定時間]
      WHEN ISNULL(所定時間設定_業態.[日所定時間], 0) > 0 THEN 所定時間設定_業態.[日所定時間]
      WHEN ISNULL(所定時間設定_企業.[日所定時間], 0) > 0 THEN 所定時間設定_企業.[日所定時間]
      END
 ELSE CASE
      WHEN ISNULL([M_変形労働ﾊﾟﾀｰﾝ].[日労働時間PA], 0) > 0 THEN [M_変形労働ﾊﾟﾀｰﾝ].[日労働時間PA]
      WHEN ISNULL([M_社員].[所定時間],              0) > 0 THEN [M_社員].[所定時間]
      WHEN ISNULL(所定時間設定_店舗.[日所定時間PA], 0) > 0 THEN 所定時間設定_店舗.[日所定時間PA]
      WHEN ISNULL(所定時間設定_ＦＣ.[日所定時間PA], 0) > 0 THEN 所定時間設定_ＦＣ.[日所定時間PA]
      WHEN ISNULL(所定時間設定_業態.[日所定時間PA], 0) > 0 THEN 所定時間設定_業態.[日所定時間PA]
      WHEN ISNULL(所定時間設定_企業.[日所定時間PA], 0) > 0 THEN 所定時間設定_企業.[日所定時間PA]
      END
 END AS 所定時間
 FROM [M_社員] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_社員].[企業CD]
 AND [M_店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= :targetDate_1 THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 LEFT JOIN [M_変形労働基本設定] WITH(NOLOCK)
 ON [M_変形労働基本設定].[企業CD] = [M_社員].[企業CD]
 LEFT JOIN [M_変形労働ﾊﾟﾀｰﾝ選択]
  AS M_変形労働ﾊﾟﾀｰﾝ選択_業態 WITH(NOLOCK)
  ON M_変形労働ﾊﾟﾀｰﾝ選択_業態.企業CD = [M_店舗].[企業CD]
 AND M_変形労働ﾊﾟﾀｰﾝ選択_業態.業態CD = [M_店舗].[業態CD]
 AND M_変形労働ﾊﾟﾀｰﾝ選択_業態.店舗CD = 0
 LEFT JOIN [M_変形労働ﾊﾟﾀｰﾝ選択]
  AS M_変形労働ﾊﾟﾀｰﾝ選択_店舗 WITH(NOLOCK)
  ON M_変形労働ﾊﾟﾀｰﾝ選択_店舗.企業CD = [M_店舗].[企業CD]
 AND M_変形労働ﾊﾟﾀｰﾝ選択_店舗.業態CD = 0
 AND M_変形労働ﾊﾟﾀｰﾝ選択_店舗.店舗CD = [M_店舗].[店舗CD]
 LEFT JOIN [M_変形労働ﾊﾟﾀｰﾝ] WITH(NOLOCK)
  ON [M_変形労働ﾊﾟﾀｰﾝ].[企業CD] = [M_店舗].[企業CD]
 AND [M_変形労働ﾊﾟﾀｰﾝ].[変形労働ﾊﾟﾀｰﾝCD] = CASE
 WHEN ISNULL([M_社員].[変形労働ﾊﾟﾀｰﾝCD], 0) > 0 THEN [M_社員].[変形労働ﾊﾟﾀｰﾝCD]
 WHEN ISNULL(M_変形労働ﾊﾟﾀｰﾝ選択_店舗.[変形労働ﾊﾟﾀｰﾝCD], 0) > 0 THEN M_変形労働ﾊﾟﾀｰﾝ選択_店舗.[変形労働ﾊﾟﾀｰﾝCD]
 WHEN ISNULL(M_変形労働ﾊﾟﾀｰﾝ選択_業態.[変形労働ﾊﾟﾀｰﾝCD], 0) > 0 THEN M_変形労働ﾊﾟﾀｰﾝ選択_業態.[変形労働ﾊﾟﾀｰﾝCD]
 ELSE 0
 END
 AND [M_変形労働基本設定].[変形労働種別] <> 1
 AND [M_変形労働基本設定].[月変形適用開始日] <= :targetDate_2
 AND [M_変形労働基本設定].[月変形適用終了日] >= :targetDate_3
 LEFT JOIN [M_所定時間設定]
  AS 所定時間設定_企業 WITH(NOLOCK)
  ON 所定時間設定_企業.[企業CD] = [M_店舗].[企業CD]
 AND 所定時間設定_企業.[業態CD] = 0
 AND 所定時間設定_企業.[店舗CD] = 0
 LEFT JOIN [M_所定時間設定]
  AS 所定時間設定_業態 WITH(NOLOCK)
  ON 所定時間設定_業態.[企業CD] = [M_店舗].[企業CD]
 AND 所定時間設定_業態.[業態CD] = [M_店舗].[業態CD]
 AND 所定時間設定_業態.[店舗CD] = 0
 LEFT JOIN [M_企業修正]
  AS FC設定 WITH(NOLOCK)
  ON FC設定.[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
 AND FC設定.[ＦＣ店舗設定] = 1
 LEFT JOIN [M_所定時間設定]
  AS 所定時間設定_ＦＣ WITH(NOLOCK)
  ON 所定時間設定_ＦＣ.[企業CD] = ISNULL(FC設定.[企業CD], 0)
 AND 所定時間設定_ＦＣ.[業態CD] = 0
 AND 所定時間設定_ＦＣ.[店舗CD] = 0
 LEFT JOIN [M_所定時間設定]
  AS 所定時間設定_店舗 WITH(NOLOCK)
  ON 所定時間設定_店舗.[企業CD] = [M_店舗].[企業CD]
 AND 所定時間設定_店舗.[業態CD] = 0
 AND 所定時間設定_店舗.[店舗CD] = [M_店舗].[店舗CD]
 WHERE [M_社員].[企業CD] = :kigyoCode
 AND [M_社員].[社員CD] = :employeeCode
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
                $stmt->bindIntValue('employeeCode', $requestData["hidEmployeeCode"]);
                $stmt->bindStrValue('targetDate_1', $requestData["targetDate"]);
                $stmt->bindStrValue('targetDate_2', $requestData["targetDate"]);
                $stmt->bindStrValue('targetDate_3', $requestData["targetDate"]);

                try {
                    //単一項目取得
                    $fixedTime = $stmt->selectFirstData();
                } catch (AspitNoRecordException $e) {
                    return '0.0';
                }

                $tmpDiff = $fixedTime - $workTimeDiff;
                if ($tmpDiff > 0) {
                    return (string)$tmpDiff;
                }
                return '0.0';
            default:
                //その他のケースは計算しない
                return '0.0';
        }

        //計算
        if ($workTimeFrom && $workTimeTo) {
            // 日またぎ設定の場合
            if ($workTimeFrom > $workTimeTo) {
                // 打刻日時の日付を取得
                $dakokuDate = $requestData['dakokuDateTime']->format('Y/m/d');
                if ($dakokuDate === $requestData["targetDate"]) {
                    // 日またぎの設定なのに打刻した日付と年月日が同じ：早退している
                    $diff1 = $this->differentDateTime($requestData['dakokuDateTime']->format('H:i'), "00:00");
                    $diff2 = $this->differentDateTime("00:00", $workTimeTo);
                    return bcadd($diff1, $diff2, 4);
                }
            }
            if ($requestData["hidRoundTime"] < $workTimeTo) {
                //遅刻早退時刻の取得
                return $this->differentDateTime($requestData["hidRoundTime"], $workTimeTo);
            }
        }
        return '0.0';
    }

    /**
     * [分類] = 4(遅刻早退)の[M_勤怠基本勤務区分設定].[区分]を取得する処理。
     *
     * @param array        $requestData  リクエストデータ
     * @param ShainSetting $employeeInfo 社員情報
     * @return string 遅刻早退の勤務区分
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectEarlyDelayWorkKubun(array $requestData, ShainSetting $employeeInfo): string
    {
        //[分類] = 4(遅刻早退)の区分を取得
        $sql = 'SELECT [区分] FROM [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode AND [分類] = 4';
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
        $stmt->bindIntValue('tenpoCode', $employeeInfo->getTenpoCode());
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }

    //endregion


    /**
     * [B_勤怠実績F]の更新処理（退勤打刻時の自動休憩時間の登録）。
     *
     * @param array        $requestData  リクエストデータ
     * @param ShainSetting $employeeInfo 社員情報
     * @param array        $bKintaiData  [B_勤怠実績F]データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateBKintaiDataF_ForAutoRest(array $requestData, ShainSetting $employeeInfo, array $bKintaiData)
    {
        if ($employeeInfo->getRestTimeStart() === '') {
            //休憩開始時間が設定されていない場合、自動設定できない⇒処理終了
            return;
        }

        if (($bKintaiData['休憩1開始時間'] === '' && $bKintaiData['休憩1終了時間'] !== '') ||
            ($bKintaiData['休憩1開始時間'] !== '' && $bKintaiData['休憩1終了時間'] === '') ||
            ($bKintaiData['休憩2開始時間'] === '' && $bKintaiData['休憩2終了時間'] !== '') ||
            ($bKintaiData['休憩2開始時間'] !== '' && $bKintaiData['休憩2終了時間'] === '') ||
            ($bKintaiData['休憩3開始時間'] === '' && $bKintaiData['休憩3終了時間'] !== '') ||
            ($bKintaiData['休憩3開始時間'] !== '' && $bKintaiData['休憩3終了時間'] === '')) {
            //休憩入力が開始のみまたは終了のみの場合、自動設定できない⇒処理終了
            return;
        }

        // 休憩件数
        $restIndex = false;
        foreach (range(1, 3) as $index) {
            if ($bKintaiData["休憩{$index}開始時間"] !== "") {
                if (DateTimeUtility::isDuplicateTime($bKintaiData["休憩{$index}開始時間"], $bKintaiData["休憩{$index}終了時間"], $employeeInfo->getRestTimeStart(), $employeeInfo->getRestTimeEnd())) {
                    //休憩のセットが自動設定の時間とかぶる場合、自動設定できない⇒処理終了
                    return;
                }
            } elseif (!$restIndex) {
                $restIndex = $index;
            }
        }
        if (!$restIndex) {
            // 休憩セット不可(休憩1～3は既に登録有りのため)
            return;
        }

        //比較用のDateTimeを作成する（※比較目的のため、日付は2000/01/01～2000/01/02固定）
        //出勤時刻＜退勤時刻、出勤時刻≦自動休憩開始時刻、自動休憩開始時刻＜自動休憩終了時刻を満たすように作成
        $workTimeFrom = date_create_immutable('2000/01/01 ' . $bKintaiData['出勤時間']);
        if ($bKintaiData['出勤時間'] < $bKintaiData['退勤時間']) {
            $workTimeTo = date_create_immutable('2000/01/01 ' . $bKintaiData['退勤時間']);
        } else {
            $workTimeTo = date_create_immutable('2000/01/02 ' . $bKintaiData['退勤時間']);
        }
        if ($bKintaiData['出勤時間'] <= $employeeInfo->getRestTimeStart()) {
            $restTimeFrom = date_create_immutable('2000/01/01 ' . $employeeInfo->getRestTimeStart());
            if ($employeeInfo->getRestTimeStart() < $employeeInfo->getRestTimeEnd()) {
                $restTimeTo = date_create_immutable('2000/01/01 ' . $employeeInfo->getRestTimeEnd());
            } else {
                $restTimeTo = date_create_immutable('2000/01/02 ' . $employeeInfo->getRestTimeEnd());
            }
        } else {
            $restTimeFrom = date_create_immutable('2000/01/02 ' . $employeeInfo->getRestTimeStart());
            if ($employeeInfo->getRestTimeStart() < $employeeInfo->getRestTimeEnd()) {
                $restTimeTo = date_create_immutable('2000/01/02 ' . $employeeInfo->getRestTimeEnd());
            } else {
                $restTimeTo = date_create_immutable('2000/01/03 ' . $employeeInfo->getRestTimeEnd());
            }
        }

        //出勤時刻≦自動休憩開始時刻＜自動休憩終了時刻≦退勤時刻を満たすかどうか検査
        if ($workTimeFrom <= $restTimeFrom && $restTimeFrom < $restTimeTo && $restTimeTo <= $workTimeTo) {
            //OK
        } else {
            //満たさないので自動設定できない⇒処理終了
            return;
        }

        //並べ替えしながら、登録用変数を初期化
        switch ($restIndex) {
            case 1:
                $rest1DataTimeFrom = '';
                $rest1DataTimeTo = '';
                $rest1TimeFrom = $employeeInfo->getRestTimeStart();
                $rest1TimeTo = $employeeInfo->getRestTimeEnd();
                $rest2DataTimeFrom = '';
                $rest2DataTimeTo = '';
                $rest2TimeFrom = '';
                $rest2TimeTo = '';
                $rest3DataTimeFrom = '';
                $rest3DataTimeTo = '';
                $rest3TimeFrom = '';
                $rest3TimeTo = '';
                break;
            case 2:
                //並べ替え判断必要
                if ($bKintaiData['出勤時間'] <= $bKintaiData['休憩1開始時間']) {
                    $tempRest1From = date_create_immutable('2000/01/01 ' . $bKintaiData['休憩1開始時間']);
                } else {
                    $tempRest1From = date_create_immutable('2000/01/02 ' . $bKintaiData['休憩1開始時間']);
                }
                if ($restTimeFrom < $tempRest1From) {
                    //自動休憩＜休憩1(更新前)なので並べ替え
                    $rest1DataTimeFrom = '';
                    $rest1DataTimeTo = '';
                    $rest1TimeFrom = $employeeInfo->getRestTimeStart();
                    $rest1TimeTo = $employeeInfo->getRestTimeEnd();
                    $rest2DataTimeFrom = $bKintaiData['打刻休憩1開始時間'];
                    $rest2DataTimeTo = $bKintaiData['打刻休憩1終了時間'];
                    $rest2TimeFrom = $bKintaiData['休憩1開始時間'];
                    $rest2TimeTo = $bKintaiData['休憩1終了時間'];
                } else {
                    //休憩1(更新前)＜自動休憩
                    $rest1DataTimeFrom = $bKintaiData['打刻休憩1開始時間'];
                    $rest1DataTimeTo = $bKintaiData['打刻休憩1終了時間'];
                    $rest1TimeFrom = $bKintaiData['休憩1開始時間'];
                    $rest1TimeTo = $bKintaiData['休憩1終了時間'];
                    $rest2DataTimeFrom = '';
                    $rest2DataTimeTo = '';
                    $rest2TimeFrom = $employeeInfo->getRestTimeStart();
                    $rest2TimeTo = $employeeInfo->getRestTimeEnd();
                }
                $rest3DataTimeFrom = '';
                $rest3DataTimeTo = '';
                $rest3TimeFrom = '';
                $rest3TimeTo = '';
                break;
            case 3:
                //並べ替え判断必要
                if ($bKintaiData['出勤時間'] <= $bKintaiData['休憩1開始時間']) {
                    $tempRest1From = date_create_immutable('2000/01/01 ' . $bKintaiData['休憩1開始時間']);
                } else {
                    $tempRest1From = date_create_immutable('2000/01/02 ' . $bKintaiData['休憩1開始時間']);
                }
                if ($bKintaiData['出勤時間'] <= $bKintaiData['休憩2開始時間']) {
                    $tempRest2From = date_create_immutable('2000/01/01 ' . $bKintaiData['休憩2開始時間']);
                } else {
                    $tempRest2From = date_create_immutable('2000/01/02 ' . $bKintaiData['休憩2開始時間']);
                }
                if ($restTimeFrom < $tempRest1From) {
                    //自動休憩＜休憩1(更新前)なので並べ替え
                    $rest1DataTimeFrom = '';
                    $rest1DataTimeTo = '';
                    $rest1TimeFrom = $employeeInfo->getRestTimeStart();
                    $rest1TimeTo = $employeeInfo->getRestTimeEnd();
                    $rest2DataTimeFrom = $bKintaiData['打刻休憩1開始時間'];
                    $rest2DataTimeTo = $bKintaiData['打刻休憩1終了時間'];
                    $rest2TimeFrom = $bKintaiData['休憩1開始時間'];
                    $rest2TimeTo = $bKintaiData['休憩1終了時間'];
                    $rest3DataTimeFrom = $bKintaiData['打刻休憩2開始時間'];
                    $rest3DataTimeTo = $bKintaiData['打刻休憩2終了時間'];
                    $rest3TimeFrom = $bKintaiData['休憩2開始時間'];
                    $rest3TimeTo = $bKintaiData['休憩2終了時間'];
                } else {
                    $rest1DataTimeFrom = $bKintaiData['打刻休憩1開始時間'];
                    $rest1DataTimeTo = $bKintaiData['打刻休憩1終了時間'];
                    $rest1TimeFrom = $bKintaiData['休憩1開始時間'];
                    $rest1TimeTo = $bKintaiData['休憩1終了時間'];
                    if ($restTimeFrom < $tempRest2From) {
                        //休憩1(更新前)＜自動休憩＜休憩2(更新前)
                        $rest2DataTimeFrom = '';
                        $rest2DataTimeTo = '';
                        $rest2TimeFrom = $employeeInfo->getRestTimeStart();
                        $rest2TimeTo = $employeeInfo->getRestTimeEnd();
                        $rest3DataTimeFrom = $bKintaiData['打刻休憩2開始時間'];
                        $rest3DataTimeTo = $bKintaiData['打刻休憩2終了時間'];
                        $rest3TimeFrom = $bKintaiData['休憩2開始時間'];
                        $rest3TimeTo = $bKintaiData['休憩2終了時間'];
                    } else {
                        //休憩1(更新前)＜休憩2(更新前)＜自動休憩
                        $rest2DataTimeFrom = $bKintaiData['打刻休憩2開始時間'];
                        $rest2DataTimeTo = $bKintaiData['打刻休憩2終了時間'];
                        $rest2TimeFrom = $bKintaiData['休憩2開始時間'];
                        $rest2TimeTo = $bKintaiData['休憩2終了時間'];
                        $rest3DataTimeFrom = '';
                        $rest3DataTimeTo = '';
                        $rest3TimeFrom = $employeeInfo->getRestTimeStart();
                        $rest3TimeTo = $employeeInfo->getRestTimeEnd();
                    }
                }
                break;
            default:
                return;
        }

        // SQL構築
        $sql = <<<sql
UPDATE [B_勤怠実績F] SET
 [打刻休憩1開始時間] = :rest1DataTimeFrom
,[打刻休憩1終了時間] = :rest1DataTimeTo
,[打刻休憩2開始時間] = :rest2DataTimeFrom
,[打刻休憩2終了時間] = :rest2DataTimeTo
,[打刻休憩3開始時間] = :rest3DataTimeFrom
,[打刻休憩3終了時間] = :rest3DataTimeTo
,[休憩1開始時間] = :rest1TimeFrom
,[休憩1終了時間] = :rest1TimeTo
,[休憩2開始時間] = :rest2TimeFrom
,[休憩2終了時間] = :rest2TimeTo
,[休憩3開始時間] = :rest3TimeFrom
,[休憩3終了時間] = :rest3TimeTo
,[ﾕｰｻﾞID] = :userId
,[更新日付] = :updateDateTime
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
sql;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
        $stmt->bindStrValue('targetDate', $requestData["targetDate"]);
        $stmt->bindIntValue('employeeCode', $requestData["hidEmployeeCode"]);
        $stmt->bindStrValue('rest1DataTimeFrom', $rest1DataTimeFrom);
        $stmt->bindStrValue('rest1DataTimeTo', $rest1DataTimeTo);
        $stmt->bindStrValue('rest2DataTimeFrom', $rest2DataTimeFrom);
        $stmt->bindStrValue('rest2DataTimeTo', $rest2DataTimeTo);
        $stmt->bindStrValue('rest3DataTimeFrom', $rest3DataTimeFrom);
        $stmt->bindStrValue('rest3DataTimeTo', $rest3DataTimeTo);
        $stmt->bindStrValue('rest1TimeFrom', $rest1TimeFrom);
        $stmt->bindStrValue('rest1TimeTo', $rest1TimeTo);
        $stmt->bindStrValue('rest2TimeFrom', $rest2TimeFrom);
        $stmt->bindStrValue('rest2TimeTo', $rest2TimeTo);
        $stmt->bindStrValue('rest3TimeFrom', $rest3TimeFrom);
        $stmt->bindStrValue('rest3TimeTo', $rest3TimeTo);
        $stmt->bindStrValue('userId', $requestData["hidUserId"]);
        $stmt->bindStrValue('updateDateTime', $requestData['dakokuDateTime']->format('Y/m/d H:i:s'));

        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * 退勤済みか否か判断する処理。
     *
     * @param string $kigyoCode    [企業CD]
     * @param string $employeeCode [社員CD]
     * @param string $targetDate   [年月日]
     * @return bool true:ＯＫ、false:ＮＧ(勤怠締済)
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectIsAlreadyFinishWork(string $kigyoCode, string $employeeCode, string $targetDate): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [B_勤怠実績F] WITH(UPDLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [年月日] = :targetDate
 AND [退勤時間] > ''
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);

        return $stmt->selectExistData();
    }

    //endregion

    //region executeTransInsertKintai()の[B_応援実績F]関連メソッド

    /**
     * [B_応援実績F]の直近レコード取得処理
     *
     * [応援開始時間]が[B_勤怠実績F].[出勤時間]以降で最も後になるものを取得する。
     *
     * @param array  $requestData リクエストデータ
     * @param string $tenpoCode   店舗CD
     * @param string $bushoCode   部署CD
     * @return array [B_応援実績F]のデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectBOuenDataF(array $requestData, string $tenpoCode, string $bushoCode): array
    {
        //■使う変数の取り出し
        $kigyoCode = $requestData["hidKigyoCode"];
        $employeeCode = $requestData["hidEmployeeCode"];
        $targetDate = $requestData["targetDate"];

        //SQL構築
        $sql = <<<sql
SELECT TOP 1
 [B_応援実績F].[打刻応援開始時間]
,[B_応援実績F].[打刻応援終了時間]
,[B_応援実績F].[応援開始時間]
,[B_応援実績F].[応援終了時間]
,[B_応援実績F].[ｶｳﾝﾄ1]
,[B_応援実績F].[ｶｳﾝﾄ2]
,[B_応援実績F].[ｶｳﾝﾄ3]
,ISNULL(NULLIF([B_勤怠実績F].[出勤時間], ''), :switchTime1) AS 開始時間
 FROM [B_応援実績F] WITH (ROWLOCK, UPDLOCK)
 LEFT JOIN [B_勤怠実績F]
 ON [B_勤怠実績F].[企業CD] = [B_応援実績F].[企業CD]
 AND [B_勤怠実績F].[年月日] = [B_応援実績F].[年月日]
 AND [B_勤怠実績F].[社員CD] = [B_応援実績F].[社員CD]
 WHERE [B_応援実績F].[企業CD] = :kigyoCode
 AND [B_応援実績F].[年月日] = :targetDate
 AND [B_応援実績F].[社員CD] = :employeeCode
 AND [B_応援実績F].[店舗CD] = :tenpoCode
 AND [B_応援実績F].[部署CD] = :bushoCode
 ORDER BY
 CASE WHEN [B_応援実績F].[応援開始時間] < ISNULL(NULLIF([B_勤怠実績F].[出勤時間], ''), :switchTime2) THEN 0 ELSE 1 END
,[B_応援実績F].[応援開始時間] DESC
sql;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('bushoCode', $bushoCode);
        $stmt->bindStrValue('switchTime1', $requestData['hidSwitchTime']);
        $stmt->bindStrValue('switchTime2', $requestData['hidSwitchTime']);
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * [B_応援実績F]への登録処理。
     *
     * @param array  $requestData      リクエストデータ
     * @param string $tenpoCode        応援先店舗CD
     * @param string $bushoCode        応援先部署CD
     * @param string $ouenDateTimeFrom 打刻応援開始時間
     * @param string $ouenTimeFrom     応援開始時間
     * @param string $ouenDateTimeTo   打刻応援終了時間
     * @param string $ouenTimeTo       応援終了時間
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertBOuenDataF(array $requestData, string $tenpoCode, string $bushoCode, array $countList, string $ouenDateTimeFrom, string $ouenTimeFrom, string $ouenDateTimeTo = '', string $ouenTimeTo = '')
    {
        //■使う変数の取り出し
        $kigyoCode = $requestData["hidKigyoCode"];
        $targetDate = $requestData["targetDate"];
        $employeeCode = $requestData["hidEmployeeCode"];
        list($count1, $count2, $count3) = $countList;

        //SQL構築
        $sql = <<<sql
INSERT INTO [B_応援実績F]
([企業CD]
,[年月日]
,[社員CD]
,[店舗CD]
,[部署CD]
,[打刻応援開始時間]
,[打刻応援終了時間]
,[応援開始時間]
,[応援終了時間]
,[応援交通費]
,[交通費支払元]
,[ｶｳﾝﾄ1]
,[ｶｳﾝﾄ2]
,[ｶｳﾝﾄ3]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 [企業CD]
,:targetDate AS [年月日]
,[社員CD]
,[応援先店舗CD] AS [店舗CD]
,:bushoCode AS [部署CD]
,:ouenDateTimeFrom AS [打刻応援開始時間]
,:ouenDateTimeTo AS [打刻応援終了時間]
,:ouenTimeFrom AS [応援開始時間]
,:ouenTimeTo AS [応援終了時間]
,ISNULL([応援交通費], 0) AS [応援交通費]
,[交通費支払元]
,:count1 AS [ｶｳﾝﾄ1]
,:count2 AS [ｶｳﾝﾄ2]
,:count3 AS [ｶｳﾝﾄ3]
,:userId AS [ﾕｰｻﾞID]
,:updateDateTime AS [更新日付]
 FROM (SELECT 0 AS 企業CD, 0 AS 社員CD, 0 AS 応援先店舗CD, 0 AS 応援交通費, 0 AS 交通費支払元) AS 従業員別応援先店舗
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [応援先店舗CD] = :tenpoCode
sql;
        $sql = str_replace('(SELECT 0 AS 企業CD, 0 AS 社員CD, 0 AS 応援先店舗CD, 0 AS 応援交通費, 0 AS 交通費支払元)', "( " . $this->getSelectedOuenTenpoSubQuery("prefix_tm_1", "1") . " ) ", $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('bushoCode', $bushoCode);
        $stmt->bindStrValue('ouenDateTimeFrom', $ouenDateTimeFrom);
        $stmt->bindStrValue('ouenDateTimeTo', $ouenDateTimeTo);
        $stmt->bindStrValue('ouenTimeFrom', $ouenTimeFrom);
        $stmt->bindStrValue('ouenTimeTo', $ouenTimeTo);
        $stmt->bindIntValue('count1', $count1);
        $stmt->bindIntValue('count2', $count2);
        $stmt->bindIntValue('count3', $count3);
        $stmt->bindStrValue('userId', $requestData["hidUserId"]);
        $stmt->bindStrValue('updateDateTime', $requestData['dakokuDateTime']->format('Y/m/d H:i:s'));
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix_tm_1", $kigyoCode, $targetDate, $employeeCode, "1");
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [B_応援実績F]の[ｶｳﾝﾄ1]～[ｶｳﾝﾄ3]更新処理。
     *
     * @param array  $requestData  リクエストデータ
     * @param string $tenpoCode    応援先店舗CD
     * @param string $ouenTimeFrom 応援開始時間
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateBOuenDataF_Count(array $requestData, string $tenpoCode, string $ouenTimeFrom)
    {
        //SQL構築
        $sql = <<<sql
UPDATE [B_応援実績F] SET
 [ｶｳﾝﾄ1] = [ｶｳﾝﾄ1] + :count1
,[ｶｳﾝﾄ2] = [ｶｳﾝﾄ2] + :count2
,[ｶｳﾝﾄ3] = [ｶｳﾝﾄ3] + :count3
,[ﾕｰｻﾞID] = :userId
,[更新日付] = :updateDateTime
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
 AND [店舗CD] = :tenpoCode
 AND [応援開始時間] = :ouenTimeFrom
sql;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
        $stmt->bindStrValue('targetDate', $requestData["targetDate"]);
        $stmt->bindIntValue('employeeCode', $requestData["hidEmployeeCode"]);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('ouenTimeFrom', $ouenTimeFrom);
        $stmt->bindIntValue('count1', $requestData["hidCount1"]);
        $stmt->bindIntValue('count2', $requestData["hidCount2"]);
        $stmt->bindIntValue('count3', $requestData["hidCount3"]);
        $stmt->bindStrValue('userId', $requestData["hidUserId"]);
        $stmt->bindStrValue('updateDateTime', $requestData['dakokuDateTime']->format('Y/m/d H:i:s'));
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [B_応援実績F]への応援開始データ登録処理。
     *
     * 出勤打刻と入店打刻にて、打刻店舗/部署が所属店舗/部署と異なる場合に呼び出され、応援開始の登録を行う
     *
     * @param array  $requestData      リクエストデータ
     * @param string $ouenDateTimeFrom 打刻応援開始時間
     * @param string $ouenTimeFrom     応援開始時間
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBOuenDataF_OuenStart(array $requestData, string $ouenDateTimeFrom, string $ouenTimeFrom): void
    {
        //■使う変数の取り出し
        $kigyoCode = $requestData["hidKigyoCode"];
        $employeeCode = $requestData["hidEmployeeCode"];
        $targetDate = $requestData["targetDate"];
        $dakokuTenpoCode = $requestData["hidTenpoCode"];
        $dakokuBushoCode = $requestData["hidChangeBushoCode"];
        $dakokuDateTime = $requestData['dakokuDateTime']->format('Y/m/d H:i:s');
        //登録済みか否か確認
        $sql = <<<sql
SELECT TOP 1
 [応援開始時間]
 FROM [B_応援実績F] WITH(ROWLOCK, UPDLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
 AND [店舗CD] = :tenpoCode
 AND [部署CD] = :bushoCode
 AND [応援開始時間] IN (:ouenTimeFrom, '99:99')
 ORDER BY [応援開始時間]
sql;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindIntValue('tenpoCode', $dakokuTenpoCode);
        $stmt->bindIntValue('bushoCode', $dakokuBushoCode);
        $stmt->bindStrValue('ouenTimeFrom', $ouenTimeFrom);
        try {
            //単一項目取得
            $data = $stmt->selectFirstData();
            if ($data === '99:99') {
                //[B_応援実績F]の更新
                $sql = <<<sql
UPDATE [B_応援実績F] SET
 [打刻応援開始時間] = :ouenDateTimeFrom
,[応援開始時間] = :ouenTimeFrom
,[ｶｳﾝﾄ1] = [ｶｳﾝﾄ1] + :count1
,[ｶｳﾝﾄ2] = [ｶｳﾝﾄ2] + :count2
,[ｶｳﾝﾄ3] = [ｶｳﾝﾄ3] + :count3
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
 AND [店舗CD] = :tenpoCode
 AND [応援開始時間] = '99:99'
sql;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $kigyoCode);
                $stmt->bindStrValue('targetDate', $targetDate);
                $stmt->bindIntValue('employeeCode', $employeeCode);
                $stmt->bindIntValue('tenpoCode', $dakokuTenpoCode);
                $stmt->bindStrValue('ouenDateTimeFrom', $ouenDateTimeFrom);
                $stmt->bindStrValue('ouenTimeFrom', $ouenTimeFrom);
                $stmt->bindIntValue('count1', $requestData["hidCount1"]);
                $stmt->bindIntValue('count2', $requestData["hidCount2"]);
                $stmt->bindIntValue('count3', $requestData["hidCount3"]);
                //UPDATE実行
                $stmt->executeSql();
            } else {
                //重複データあり：処理中断
                $this->logger->error('insertBOuenDataF_OuenStart：同一応援データが既に存在する。従業員【' . $employeeCode . '】企業【' . $kigyoCode . '】打刻時刻【' . $dakokuDateTime . '】');
                return;
            }
        } catch (AspitNoRecordException $e) {
            //[B_応援実績F]への登録処理
            $countList = [$requestData["hidCount1"], $requestData["hidCount2"], $requestData["hidCount3"]];
            $this->insertBOuenDataF($requestData, $dakokuTenpoCode, $dakokuBushoCode, $countList, $ouenDateTimeFrom, $ouenTimeFrom);
        }
    }

    /**
     * [B_応援実績F]への応援終了データ登録処理。
     *
     * 退勤打刻にて、打刻店舗/部署が所属店舗/部署と異なる場合に呼び出され、応援終了の更新処理を行う
     *
     * @param array  $requestData    リクエストデータ
     * @param string $tenpoCode      応援先店舗CD
     * @param string $bushoCode      応援先部署CD
     * @param string $ouenDateTimeTo 打刻応援終了時間
     * @param string $ouenTimeTo     応援終了時間
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBOuenDataF_OuenFinish(array $requestData, string $tenpoCode, string $bushoCode, string $ouenDateTimeTo, string $ouenTimeTo)
    {
        $ouenData = $this->selectBOuenDataF($requestData, $tenpoCode, $bushoCode);
        if ($ouenData) {
            if ($ouenData['応援終了時間'] || $ouenData['打刻応援終了時間']) {
                //既に終了時間が入っている場合、更新しない
                return;
            }
            if ($ouenData['応援開始時間'] !== '99:99' && DateTimeUtility::compareTime($ouenData["開始時間"], $ouenData['応援開始時間'], $ouenTimeTo) > 0) {
                //応援開始時間が応援終了時間の後になるケースは更新しない
                //※DateTimeUtility::compareTime()の使いかたが正しくないが、TimeRecorderDao->registerBOuenEndData()を引き継ぐ
                return;
            }
            //[B_応援実績F]の[打刻応援終了時間]/[応援終了時間]を更新
            //SQL構築
            $sql = <<<sql
UPDATE [B_応援実績F] SET
 [打刻応援終了時間] = :ouenDateTimeTo
,[応援終了時間] = :ouenTimeTo
,[ｶｳﾝﾄ1] = [ｶｳﾝﾄ1] + :count1
,[ｶｳﾝﾄ2] = [ｶｳﾝﾄ2] + :count2
,[ｶｳﾝﾄ3] = [ｶｳﾝﾄ3] + :count3
,[ﾕｰｻﾞID] = :userId
,[更新日付] = :updateDateTime
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
 AND [店舗CD] = :tenpoCode
 AND [応援開始時間] = :ouenTimeFrom
sql;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
            $stmt->bindStrValue('targetDate', $requestData["targetDate"]);
            $stmt->bindIntValue('employeeCode', $requestData["hidEmployeeCode"]);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            $stmt->bindStrValue('ouenTimeFrom', $ouenData['応援開始時間']);
            $stmt->bindStrValue('ouenDateTimeTo', $ouenDateTimeTo);
            $stmt->bindStrValue('ouenTimeTo', $ouenTimeTo);
            $stmt->bindIntValue('count1', $requestData["hidCount1"]);
            $stmt->bindIntValue('count2', $requestData["hidCount2"]);
            $stmt->bindIntValue('count3', $requestData["hidCount3"]);
            $stmt->bindStrValue('userId', $requestData["hidUserId"]);
            $stmt->bindStrValue('updateDateTime', $requestData['dakokuDateTime']->format('Y/m/d H:i:s'));
            //UPDATE実行
            $stmt->executeSql();
        } else {
            //[B_応援実績F]の登録が必要
            $countList = [$requestData["hidCount1"], $requestData["hidCount2"], $requestData["hidCount3"]];
            $this->insertBOuenDataF($requestData, $tenpoCode, $bushoCode, $countList, '', '', $ouenDateTimeTo, $ouenTimeTo);
        }
    }

    /**
     * 応援終了するように[B_応援実績F]を更新する処理（入退店打刻データ用）。
     *
     * 退店打刻店舗が所属店舗と異なる場合に呼び出され、応援終了の登録を行う
     *
     * @param array        $requestData           リクエストデータ
     * @param ShainSetting $employeeInfo          社員情報
     * @param array        $bTimeRecorderLastData 直前退店打刻の[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateBOuenDataF_ForStoreOutFinish(array $requestData, ShainSetting $employeeInfo, array $bTimeRecorderLastData)
    {
        //使う変数の取り出し
        $tenpoCode = $bTimeRecorderLastData['入力店舗CD'];
        $bushoCode = $bTimeRecorderLastData['入力部署CD'];
        $roundTime = $requestData["hidRoundTime"]; //まるめ時間
        $dakokuTimeWithoutSec = $requestData['dakokuDateTime']->format('Y/m/d H:i');

        //勤怠実績応援区分を元に[打刻応援終了時間]/[応援終了時間]を判断
        switch ($employeeInfo->getKintaiOuenKubun()) {
            case '2': //勤怠実績応援区分(PA)＝2(前店応援:前応援込)
                // 応援終了の登録について：入店打刻時間で登録
                $ouenDateTimeTo = $dakokuTimeWithoutSec;
                $ouenTimeTo = $roundTime;
                break;
            case '3': //勤怠実績応援区分(PA)＝3(後店応援:後応援込)
            default: //勤怠実績応援区分(PA)＝1(全休憩:勤怠休憩含) or 0(最新応援ﾃﾞｰﾀ優先)
                // 応援終了の登録について：退店打刻時間で登録
                $ouenDateTimeTo = substr($bTimeRecorderLastData["打刻日時"], 0, 16);
                $ouenTimeTo = $bTimeRecorderLastData["まるめ時刻"];
                break;
        }

        // 応援終了データ登録
        $ouenData = $this->selectBOuenDataF($requestData, $tenpoCode, $bushoCode);
        if ($ouenData) {
            $this->updateBOuenDataF_LastFinish($requestData, $tenpoCode, $bushoCode, $ouenDateTimeTo, $ouenTimeTo);
        } else {
            //[B_応援実績F]の登録が必要
            $this->insertBOuenDataF($requestData, $tenpoCode, $bushoCode, [0, 0, 0], '', '', $ouenDateTimeTo, $ouenTimeTo);
        }
    }

    /**
     * 応援開始するように[B_応援実績F]を登録する処理（入退店打刻データ用）。
     *
     * 入店打刻店舗が所属店舗と異なる場合に呼び出され、応援開始の登録を行う
     * カウント打刻が先行して[B_応援実績F]が作成済みのケースがあるため、INSERT固定ではない
     *
     * @param array        $requestData           リクエストデータ
     * @param ShainSetting $employeeInfo          社員情報
     * @param array        $bTimeRecorderLastData 直前退店打刻の[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018]データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBOuenDataF_ForStoreInStart(array $requestData, ShainSetting $employeeInfo, array $bTimeRecorderLastData)
    {
        //使う変数の取り出し
        $roundTime = $requestData["hidRoundTime"]; //まるめ時間
        $dakokuTimeWithoutSec = $requestData['dakokuDateTime']->format('Y/m/d H:i');

        //勤怠実績応援区分を元に[打刻応援開始時間]/[応援開始時間]を判断
        switch ($employeeInfo->getKintaiOuenKubun()) {
            case '3': //勤怠実績応援区分(PA)＝3(後店応援:後応援込)
                // 応援開始の登録について：退店打刻時間で登録
                $ouenDateTimeFrom = substr($bTimeRecorderLastData["打刻日時"], 0, 16);
                $ouenTimeFrom = $bTimeRecorderLastData["まるめ時刻"];
                break;
            case '2': //勤怠実績応援区分(PA)＝2(前店応援:前応援込)
            default: //勤怠実績応援区分(PA)＝1(全休憩:勤怠休憩含) or 0(最新応援ﾃﾞｰﾀ優先)
                // 応援開始の登録について：入店打刻時間で登録
                $ouenDateTimeFrom = $dakokuTimeWithoutSec;
                $ouenTimeFrom = $roundTime;
                break;
        }
        if ($ouenTimeFrom) {
            // 応援開始データ登録
            $this->insertBOuenDataF_OuenStart($requestData, $ouenDateTimeFrom, $ouenTimeFrom);
        }
    }

    /**
     * 指定応援先店舗・部署の[B_応援実績F]が存在し、打刻応援終了していない場合、応援終了するように[B_応援実績F]を更新する処理。
     *
     * ※入店打刻時のペア退店打刻や、部署移動時の前回応援終了の扱いなので、カウントを更新しない。
     *
     * @param array  $requestData    リクエストデータ
     * @param string $tenpoCode      応援先店舗CD
     * @param string $bushoCode      応援先部署CD
     * @param string $ouenDateTimeTo 打刻応援終了時間
     * @param string $ouenTimeTo     応援終了時間
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateBOuenDataF_LastFinish(array $requestData, string $tenpoCode, string $bushoCode, string $ouenDateTimeTo, string $ouenTimeTo): void
    {
        //SQL構築
        $sql = <<<sql
UPDATE [B_応援実績F] SET
 [打刻応援終了時間] = :ouenDateTimeTo
,[応援終了時間] = :ouenTimeTo
,[ﾕｰｻﾞID] = :userId
,[更新日付] = :updateDateTime
 FROM
(SELECT
 [企業CD]
,[年月日]
,[社員CD]
,[店舗CD]
,[部署CD]
,[応援開始時間]
,[応援終了時間]
 FROM [B_応援実績F] AS 応援実績_LAST WITH(ROWLOCK)
 WHERE 応援実績_LAST.[企業CD] = :kigyoCode
 AND 応援実績_LAST.[年月日] = :targetDate
 AND 応援実績_LAST.[社員CD] = :employeeCode
 AND 応援実績_LAST.[店舗CD] = :tenpoCode
 AND 応援実績_LAST.[部署CD] = :bushoCode
 AND 応援実績_LAST.[打刻応援終了時間] = ''
 AND NOT EXISTS
 (SELECT * FROM [B_応援実績F] AS 抽出用 WITH(ROWLOCK)
  WHERE 抽出用.[企業CD] = 応援実績_LAST.[企業CD]
  AND 抽出用.[年月日] = 応援実績_LAST.[年月日]
  AND 抽出用.[社員CD] = 応援実績_LAST.[社員CD]
  AND 抽出用.[店舗CD] = 応援実績_LAST.[店舗CD]
  AND 抽出用.[部署CD] = 応援実績_LAST.[部署CD]
  AND 抽出用.[打刻応援終了時間] = ''
  AND 抽出用.[打刻応援開始時間] > 応援実績_LAST.[打刻応援開始時間]
 )
) AS TMP
 WHERE [B_応援実績F].[企業CD] = TMP.[企業CD]
 AND [B_応援実績F].[年月日] = TMP.[年月日]
 AND [B_応援実績F].[社員CD] = TMP.[社員CD]
 AND [B_応援実績F].[店舗CD] = TMP.[店舗CD]
 AND [B_応援実績F].[応援開始時間] = TMP.[応援開始時間]
 AND [B_応援実績F].[応援終了時間] = TMP.[応援終了時間]
sql;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $requestData["hidKigyoCode"]);
        $stmt->bindStrValue('targetDate', $requestData["targetDate"]);
        $stmt->bindIntValue('employeeCode', $requestData["hidEmployeeCode"]);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('bushoCode', $bushoCode);
        $stmt->bindStrValue('ouenDateTimeTo', $ouenDateTimeTo);
        $stmt->bindStrValue('ouenTimeTo', $ouenTimeTo);
        $stmt->bindStrValue('userId', $requestData["hidUserId"]);
        $stmt->bindStrValue('updateDateTime', $requestData['dakokuDateTime']->format('Y/m/d H:i:s'));
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [B_応援実績F]に部署移動データを登録する処理。
     *
     * @param array $requestData リクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBOuenDataF_ForBusho(array $requestData)
    {
        //使う変数の取り出し
        $dakokuTenpoCode = $requestData["hidTenpoCode"];
        $dakokuBushoCode = $requestData["hidChangeBushoCode"];
        $countList = [$requestData["hidCount1"], $requestData["hidCount2"], $requestData["hidCount3"]];
        $roundTime = $requestData["hidRoundTime"];
        $dakokuTimeWithoutSec = $requestData['dakokuDateTime']->format('Y/m/d H:i');
        //INSERT処理呼び出し
        $this->insertBOuenDataF($requestData, $dakokuTenpoCode, $dakokuBushoCode, $countList, $dakokuTimeWithoutSec, $roundTime);
    }

    /**
     * 所属と異なる店舗・部署の打刻の場合は、[B_応援実績F]にカウントデータを登録／更新する処理。
     *
     * 通常は部署変更なしで、[B_応援実績F]にカウントを更新するか、99:99でカウントを登録するが、
     * 部署変更ありとして扱う場合、打刻時刻を応援開始時間にするように処理する。
     *
     * @param array $requestData リクエストデータ
     * @param bool  $changeBusho 部署変更ありとして扱う場合
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertBOuenDataF_ForCount(array $requestData, bool $changeBusho)
    {
        //■使う変数の取り出し
        $dakokuTenpoCode = $requestData["hidTenpoCode"];
        $dakokuBushoCode = $requestData["hidChangeBushoCode"];
        $countList = [$requestData["hidCount1"], $requestData["hidCount2"], $requestData["hidCount3"]];

        $ouenData = $this->selectBOuenDataF($requestData, $dakokuTenpoCode, $dakokuBushoCode);

        if ($ouenData && (!$changeBusho || $ouenData['応援開始時間'] === $requestData["hidRoundTime"])) {
            //[B_応援実績F]のカウントを更新
            $this->updateBOuenDataF_Count($requestData, $dakokuTenpoCode, $ouenData['応援開始時間']);
        } else {
            //[B_応援実績F]の登録が必要
            if ($changeBusho) {
                $ouenDateTimeFrom = $requestData['dakokuDateTime']->format('Y/m/d H:i');
                $ouenTimeFrom = $requestData["hidRoundTime"];
            } else {
                //※応援開始日時が不明な場合、「99:99」で登録する仕様（この後入店打刻時の時間でUPDATEする）
                $ouenDateTimeFrom = '99:99';
                $ouenTimeFrom = '99:99';
            }
            $this->insertBOuenDataF($requestData, $dakokuTenpoCode, $dakokuBushoCode, $countList, $ouenDateTimeFrom, $ouenTimeFrom);
        }
    }
    //endregion

    //region preCallKickExeKintai2Batch()関連メソッド
    /**
     * [TMP_日別店舗別単価時間設定]の登録処理。
     *
     * 登録済みならば登録しない。
     * この処理は、BaseAspitKintaiController->recreateTmpTankaTimeConfig()の部分的な移植。
     * リトライ方式を変更するため、「Rev 24.8.8   V2A9-1102 勤怠共通tmpテーブル作成時リトライ処理見直し」で実装したリトライを移植しない
     *
     * @param string $kigyoCode          [企業CD]
     * @param string $tenpoCode          [店舗CD]
     * @param string $targetDate         [年月日]
     * @param string $restrictedLogonKey 制限ログオンキー
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertTankaTimeConfig(string $kigyoCode, string $tenpoCode, string $targetDate, string $restrictedLogonKey)
    {
        $dao = new TankaTimeConfigDao($this->info);
        if ($restrictedLogonKey) {
            $dao->setRestrictedLogonKey($restrictedLogonKey);
        }
        $tenpoCodeList = [$tenpoCode];
        $dateFrom = date_create_immutable($targetDate);
        $dateTo = $dateFrom;
        if (!$dao->selectExistsAllTmpTankaTimeConfig($kigyoCode, $tenpoCodeList, $dateFrom, $dateTo)) {
            $dao->createTmpTankaTimeConfig($kigyoCode, $tenpoCodeList, $dateFrom, $dateTo);
        }
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]作成処理。
     *
     * ※TimeRecorderDao->calcPersonalCostFromTimeRecorder()の実装をほぼそのままコピー
     *
     * 以下は、TimeRecorderDao->calcPersonalCostFromTimeRecorder()のコメントそのまま
     * > ※交通費の計算について
     * > マスタ値を参照した計算については以下にも同様の実装あり。修正時は対応漏れに注意。
     * > ・(勤怠入力)         Tbf050Dao.php insertWorkForKintaiResultUpdateFor○○()
     * > ・(勤怠共通バッチ)   Kintai2Lib\ItemClasses\ItemShainSetting.vb GetTrafficCostCalculate()
     * > 1.応援実績あり（他店応援あり）かつ交通費加算区分＝0(自店交通費を加算しない)  ->  自店交通費は0となる
     * > 2.1以外、かつ、交通費変更あり（実績入力・変更済み）  ->  自店交通費は勤怠実績Fの登録値となる
     * > 3.1,2以外の場合、マスタ値を参照する（通常の交通費かマイカー交通費かを判断して登録する）
     * > ※勤怠共通処理にあった考慮をﾀｲﾑﾚｺｰﾀﾞｰ側で対応している
     *
     * @param string $kigyoCode      [企業CD]
     * @param string $employeeCode   [社員CD]
     * @param string $targetDate     [年月日]
     * @param string $dakokuDateTime [打刻日時]
     * @param string $tenpoCode      所属店舗CD
     * @param string $bushoCode      所属部署CD
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkKintaiDataUpdate_for_preCallKickExeKintai2Batch(string $kigyoCode, string $employeeCode, string $targetDate, string $dakokuDateTime, string $tenpoCode, string $bushoCode)
    {
        $aspitId = $this->getAspitID();
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WB_勤怠実績ﾃﾞｰﾀ更新F]
 WHERE [AspitID] = :aspitId
 AND [作成日時] = :createDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $aspitId);
        $stmt->bindStrValue('createDate', $dakokuDateTime);
        //DELETE実行
        $stmt->executeSql();

        //SQL構築（※TimeRecorderDao->calcPersonalCostFromTimeRecorder()をほぼそのままコピー）
        $sql = <<<SQL
 INSERT INTO WB_勤怠実績ﾃﾞｰﾀ更新F
      ( 作成日時
      , AspitID
      , 対象ﾌﾗｸﾞ
      , 応援ﾌﾗｸﾞ
      , 企業CD
      , FCｵｰﾅｰ企業CD
      , 社員CD
      , 年月日
      , 祝祭日ﾌﾗｸﾞ
      , 店舗CD
      , 部署CD
      , 業態CD
      , 勤務区分
      , 打刻出勤時間
      , 打刻退勤時間
      , 打刻休憩1開始時間
      , 打刻休憩1終了時間
      , 打刻休憩2開始時間
      , 打刻休憩2終了時間
      , 打刻休憩3開始時間
      , 打刻休憩3終了時間
      , 出勤時間
      , 退勤時間
      , 休憩1開始時間
      , 休憩1終了時間
      , 休憩2開始時間
      , 休憩2終了時間
      , 休憩3開始時間
      , 休憩3終了時間
      , ｶｳﾝﾄ1
      , ｶｳﾝﾄ2
      , ｶｳﾝﾄ3
      , ｶｳﾝﾄ4
      , ｶｳﾝﾄ5
      , 応援先店舗CD
      , 応援先部署CD
      , 応援先業態CD
      , 応援先FCｵｰﾅｰ企業CD
      , 応援交通費
      , 交通費支払元
      , ﾕｰｻﾞID
      , 社員区分
      , 修正ﾌﾗｸﾞ
      , 打刻なしﾌﾗｸﾞ
      , 再計算対象ﾌﾗｸﾞ
      , 適用区分
      , 交通費加算区分
      , 交通費変更フラグ
      , 自店交通費
      , 遅刻早退時間
 )
 SELECT
        :createDate_01
      , :aspitId_01
      , 1
      , 0
      , B_勤怠実績F.企業CD
      , M_店舗.FCｵｰﾅｰ企業CD
      , B_勤怠実績F.社員CD
      , B_勤怠実績F.年月日
      , CASE WHEN EXISTS (SELECT * FROM [M_祝祭日] WITH(NOLOCK) WHERE [M_祝祭日].[年月日] = B_勤怠実績F.年月日) THEN 0 ELSE 1 END
      , B_勤怠実績F.店舗CD
      , B_勤怠実績F.部署CD
      , M_店舗.業態CD
      , B_勤怠実績F.勤務区分
      , B_勤怠実績F.打刻出勤時間
      , B_勤怠実績F.打刻退勤時間
      , B_勤怠実績F.打刻休憩1開始時間
      , B_勤怠実績F.打刻休憩1終了時間
      , B_勤怠実績F.打刻休憩2開始時間
      , B_勤怠実績F.打刻休憩2終了時間
      , B_勤怠実績F.打刻休憩3開始時間
      , B_勤怠実績F.打刻休憩3終了時間
      , IsNull(B_勤怠実績F.出勤時間, '')
      , IsNull(B_勤怠実績F.退勤時間, '')
      , B_勤怠実績F.休憩1開始時間
      , B_勤怠実績F.休憩1終了時間
      , B_勤怠実績F.休憩2開始時間
      , B_勤怠実績F.休憩2終了時間
      , B_勤怠実績F.休憩3開始時間
      , B_勤怠実績F.休憩3終了時間
      , B_勤怠実績F.ｶｳﾝﾄ1
      , B_勤怠実績F.ｶｳﾝﾄ2
      , B_勤怠実績F.ｶｳﾝﾄ3
      , B_勤怠実績F.ｶｳﾝﾄ4
      , B_勤怠実績F.ｶｳﾝﾄ5
      , 0
      , 0
      , 0
      , 0
      , ISNULL(従業員別応援先店舗.応援交通費, 0)
      , 0 AS 交通費支払元
      , B_勤怠実績F.ﾕｰｻﾞID
      , M_社員.社員区分
      , B_勤怠実績F.修正ﾌﾗｸﾞ
      , 0
      , 1
      , ISNULL(TMP_日別店舗別単価時間設定.適用区分, 0) AS 適用区分
      , TMP_店舗別勤怠基本.交通費加算区分 AS 交通費加算区分
      , CASE WHEN ISNULL(応援存在確認.他店応援数, 0) > 0 AND TMP_店舗別勤怠基本.交通費加算区分 = 0 THEN 1 ELSE 0 END AS 交通費変更ﾌﾗｸﾞ
      , CASE WHEN ISNULL(応援存在確認.他店応援数, 0) > 0 AND TMP_店舗別勤怠基本.交通費加算区分 = 0
             THEN 0
             ELSE CASE WHEN ISNULL(B_勤怠実績F.交通費変更ﾌﾗｸﾞ, 0) > 0
                       THEN ISNULL(B_勤怠実績F.交通費, 0)
                       ELSE CASE WHEN M_社員.交通費適用区分 = 1
                                 THEN CASE WHEN M_社員.新交通費開始日 < B_勤怠実績F.年月日 THEN M_社員.新交通費 ELSE M_社員.交通費 END
                                 ELSE CEILING(
                                      (
                                      CASE WHEN TMP_店舗別勤怠基本.ﾏｲｶｰ交通費単価切替日 < B_勤怠実績F.年月日
                                                 THEN TMP_店舗別勤怠基本.ﾘｯﾀｰ新単価
                                                 ELSE TMP_店舗別勤怠基本.ﾘｯﾀｰ旧単価
                                            END
                                      ) * M_社員.通勤距離 / (
                                                          CASE WHEN ISNULL(TMP_店舗別勤怠基本.走行距離, 0) = 0
                                                                    THEN 1
                                                                    ELSE TMP_店舗別勤怠基本.走行距離
                                                          END
                                                          )
                                 )
                            END
                  END
        END AS 自店交通費
      , B_勤怠実績F.遅刻早退時間
   FROM B_勤怠実績F
  INNER JOIN [TMP_店舗別勤怠基本] WITH(NOLOCK)
     ON B_勤怠実績F.企業CD = TMP_店舗別勤怠基本.企業CD
    AND B_勤怠実績F.店舗CD = TMP_店舗別勤怠基本.店舗CD
  INNER JOIN [M_社員] WITH(NOLOCK)
     ON B_勤怠実績F.企業CD = M_社員.企業CD
    AND B_勤怠実績F.社員CD = M_社員.社員CD
   LEFT JOIN [M_店舗] WITH(NOLOCK)
     ON B_勤怠実績F.企業CD = M_店舗.企業CD
    AND B_勤怠実績F.店舗CD = M_店舗.店舗CD
   LEFT JOIN (M_従業員別応援先店舗 AS 従業員別応援先店舗_1) AS 従業員別応援先店舗
     ON 従業員別応援先店舗.企業CD = B_勤怠実績F.企業CD
    AND 従業員別応援先店舗.社員CD = B_勤怠実績F.社員CD
    AND 従業員別応援先店舗.応援先店舗CD = B_勤怠実績F.店舗CD
   LEFT JOIN TMP_日別店舗別単価時間設定 WITH(NOLOCK)
     ON TMP_日別店舗別単価時間設定.企業CD = B_勤怠実績F.企業CD
    AND TMP_日別店舗別単価時間設定.店舗CD = B_勤怠実績F.店舗CD
    AND TMP_日別店舗別単価時間設定.年月日 = B_勤怠実績F.年月日
   LEFT JOIN (
       SELECT
            企業CD
           ,社員CD
           ,年月日
           ,count(1) AS 他店応援数
       FROM
           B_応援実績F WITH(NOLOCK)
       WHERE
           B_応援実績F.企業CD = :kigyoCode_03
       AND B_応援実績F.社員CD = :employeeCode_03
       AND B_応援実績F.年月日 = :nengappi_03
       AND B_応援実績F.店舗CD <> :belongTenpoCode_02
       GROUP BY
            企業CD
           ,社員CD
           ,年月日
   ) 応援存在確認
     ON 応援存在確認.企業CD = B_勤怠実績F.企業CD
    AND 応援存在確認.社員CD = B_勤怠実績F.社員CD
    AND 応援存在確認.年月日 = B_勤怠実績F.年月日
  WHERE B_勤怠実績F.企業CD = :kigyoCode_01
    AND B_勤怠実績F.社員CD = :employeeCode_01
    AND B_勤怠実績F.年月日 = :nengappi_01
  UNION ALL
 SELECT
        :createDate_02
      , :aspitId_02
      , 1
      , 1
      , B_応援実績F.企業CD
      , 0
      , B_応援実績F.社員CD
      , B_応援実績F.年月日
      , 0
      , :belongTenpoCode
      , :belongBushoCode
      , 0
      , 0
      , B_応援実績F.打刻応援開始時間
      , B_応援実績F.打刻応援終了時間
      , ''
      , ''
      , ''
      , ''
      , ''
      , ''
      , B_応援実績F.応援開始時間
      , B_応援実績F.応援終了時間
      , ''
      , ''
      , ''
      , ''
      , ''
      , ''
      , B_応援実績F.ｶｳﾝﾄ1
      , B_応援実績F.ｶｳﾝﾄ2
      , B_応援実績F.ｶｳﾝﾄ3
      , B_応援実績F.ｶｳﾝﾄ4
      , B_応援実績F.ｶｳﾝﾄ5
      , B_応援実績F.店舗CD
      , B_応援実績F.部署CD
      , M_店舗.業態CD
      , M_店舗.FCｵｰﾅｰ企業CD
      , B_応援実績F.応援交通費
      , B_応援実績F.交通費支払元
      , B_応援実績F.ﾕｰｻﾞID
      , M_社員.社員区分
      , 0
      , 0
      , 1
      , ISNULL(TMP_日別店舗別単価時間設定.適用区分, 0) AS 適用区分
      , 0 AS 交通費加算区分
      , 0 AS 交通費変更ﾌﾗｸﾞ
      , 0 AS 自店交通費
      , 0 AS 遅刻早退時間
   FROM B_応援実績F
  INNER JOIN B_勤怠実績F
     ON B_応援実績F.企業CD = B_勤怠実績F.企業CD
    AND B_応援実績F.社員CD = B_勤怠実績F.社員CD
    AND B_応援実績F.年月日 = B_勤怠実績F.年月日
  INNER JOIN [TMP_店舗別勤怠基本] WITH(NOLOCK)
     ON B_勤怠実績F.企業CD = TMP_店舗別勤怠基本.企業CD
    AND B_勤怠実績F.店舗CD = TMP_店舗別勤怠基本.店舗CD
  INNER JOIN [M_社員] WITH(NOLOCK)
     ON B_応援実績F.企業CD = M_社員.企業CD
    AND B_応援実績F.社員CD = M_社員.社員CD
   LEFT JOIN [M_店舗] WITH(NOLOCK)
     ON B_応援実績F.企業CD = M_店舗.企業CD
    AND B_応援実績F.店舗CD = M_店舗.店舗CD
   LEFT JOIN (M_従業員別応援先店舗 AS 従業員別応援先店舗_2) AS 従業員別応援先店舗
     ON 従業員別応援先店舗.企業CD = B_応援実績F.企業CD
    AND 従業員別応援先店舗.社員CD = B_応援実績F.社員CD
    AND 従業員別応援先店舗.応援先店舗CD = B_応援実績F.店舗CD
   LEFT JOIN TMP_日別店舗別単価時間設定 WITH(NOLOCK)
     ON TMP_日別店舗別単価時間設定.企業CD = B_応援実績F.企業CD
    AND TMP_日別店舗別単価時間設定.店舗CD = B_応援実績F.店舗CD
    AND TMP_日別店舗別単価時間設定.年月日 = B_応援実績F.年月日
  WHERE B_応援実績F.企業CD = :kigyoCode_02
    AND B_応援実績F.社員CD = :employeeCode_02
    AND B_応援実績F.年月日 = :nengappi_02
SQL;
        $sql = str_replace("M_従業員別応援先店舗 AS 従業員別応援先店舗_1", $this->getSelectedOuenTenpoSubQuery("prefix_tm_1", "1"), $sql);
        $sql = str_replace("M_従業員別応援先店舗 AS 従業員別応援先店舗_2", $this->getSelectedOuenTenpoSubQuery("prefix_tm_2", "1"), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix_tm_1", $kigyoCode, $targetDate, $employeeCode, "1");
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix_tm_2", $kigyoCode, $targetDate, $employeeCode, "1");
        $stmt->bindStrValue('aspitId_01', $aspitId);
        $stmt->bindStrValue('aspitId_02', $aspitId);
        $stmt->bindStrValue('createDate_01', $dakokuDateTime);
        $stmt->bindStrValue('createDate_02', $dakokuDateTime);
        $stmt->bindStrValue('kigyoCode_01', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_02', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_03', $kigyoCode);
        $stmt->bindStrValue('employeeCode_01', $employeeCode);
        $stmt->bindStrValue('employeeCode_02', $employeeCode);
        $stmt->bindStrValue('employeeCode_03', $employeeCode);
        $stmt->bindStrValue('nengappi_01', $targetDate);
        $stmt->bindStrValue('nengappi_02', $targetDate);
        $stmt->bindStrValue('nengappi_03', $targetDate);
        $stmt->bindStrValue('belongTenpoCode', $tenpoCode);
        $stmt->bindStrValue('belongTenpoCode_02', $tenpoCode);
        $stmt->bindStrValue('belongBushoCode', $bushoCode);
        //INSERT実行
        $stmt->executeSql();
    }
    //endregion


    //region [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[処理ステータス]の更新メソッド
    /**
     * [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[処理ステータス]を1:エラーに更新する処理
     *
     * @param string $kigyoCode       [企業CD]
     * @param string $employeeCode    [社員CD]
     * @param string $targetDate      [年月日]
     * @param string $dakokuDateTime  [打刻日時]
     * @param string $receiveDateTime [受信日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateBTimeRecorderStatusError(string $kigyoCode, string $employeeCode, string $targetDate, string $dakokuDateTime, string $receiveDateTime = '')
    {
        $this->updateBTimeRecorderStatus($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime, 1, $receiveDateTime);
    }

    /**
     * [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[処理ステータス]を9:処理済に更新する処理
     *
     * @param string $kigyoCode      [企業CD]
     * @param string $employeeCode   [社員CD]
     * @param string $targetDate     [年月日]
     * @param string $dakokuDateTime [打刻日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateBTimeRecorderStatusFinished(string $kigyoCode, string $employeeCode, string $targetDate, string $dakokuDateTime)
    {
        $this->updateBTimeRecorderStatus($kigyoCode, $employeeCode, $targetDate, $dakokuDateTime, 9);
    }

    /**
     * [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[処理ステータス]の更新処理
     *
     * @param string $kigyoCode       [企業CD]
     * @param string $employeeCode    [社員CD]
     * @param string $targetDate      [年月日]
     * @param string $dakokuDateTime  [打刻日時]
     * @param int    $status          [処理ステータス]（1:エラー、9:処理済）
     * @param string $receiveDateTime [受信日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateBTimeRecorderStatus(string $kigyoCode, string $employeeCode, string $targetDate, string $dakokuDateTime, int $status, string $receiveDateTime = '')
    {
        $sql = <<<sql
UPDATE [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018] SET
 [処理ステータス] = :status
 WHERE [打刻日時] = :dakokuDateTime
 AND [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [年月日] = :targetDate
 AND [処理ステータス] = 0
sql;
        if ($receiveDateTime > '') {
            $sql .= ' AND [受信日時] = :receiveDateTime';
        }
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('dakokuDateTime', $dakokuDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('status', $status);
        if ($receiveDateTime > '') {
            $stmt->bindStrValue('receiveDateTime', $receiveDateTime);
        }

        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * 打刻区分＝4(退店)以外の[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[処理ステータス]を9:処理済に更新する処理
     *
     * @param string $kigyoCode      [企業CD]
     * @param string $employeeCode   [社員CD]
     * @param string $targetDate     [年月日]
     * @param string $dakokuDateTime [打刻日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateBTimeRecorderStatusStoreOutFinished(string $kigyoCode, string $employeeCode, string $targetDate, string $dakokuDateTime)
    {
        $sql = <<<sql
UPDATE [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018] SET
 [処理ステータス] = 9
 WHERE [打刻日時] = :dakokuDateTime
 AND [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [年月日] = :targetDate
 AND [処理ステータス] = 0
 AND [打刻区分] <> 4
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('dakokuDateTime', $dakokuDateTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);

        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * 未処理レコードの[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[処理ステータス]を1:エラーに更新する処理
     *
     * @param string $kigyoCode    [企業CD]
     * @param string $employeeCode [社員CD]
     * @param string $targetDate   [年月日]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateBTimeRecorderStatusAllError(string $kigyoCode, string $employeeCode, string $targetDate)
    {
        $this->updateBTimeRecorderStatusAll($kigyoCode, $employeeCode, $targetDate, 1);
    }

    /**
     * 未処理レコードの[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[処理ステータス]を9:処理済に更新する処理
     *
     * @param string $kigyoCode    [企業CD]
     * @param string $employeeCode [社員CD]
     * @param string $targetDate   [年月日]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateBTimeRecorderStatusAllFinished(string $kigyoCode, string $employeeCode, string $targetDate)
    {
        $this->updateBTimeRecorderStatusAll($kigyoCode, $employeeCode, $targetDate, 9);
    }

    /**
     * 未処理レコードの[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018].[処理ステータス]の更新処理
     *
     * @param string $kigyoCode    [企業CD]
     * @param string $employeeCode [社員CD]
     * @param string $targetDate   [年月日]
     * @param int    $status       [処理ステータス]（1:エラー、9:処理済）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateBTimeRecorderStatusAll(string $kigyoCode, string $employeeCode, string $targetDate, int $status)
    {
        $sql = <<<sql
UPDATE [B_ﾀｲﾑﾚｺｰﾀﾞｰF2018] SET
 [処理ステータス] = :status
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [年月日] = :targetDate
 AND [処理ステータス] = 0
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('status', $status);

        //UPDATE実行
        $stmt->executeSql();
    }

    //endregion


    //region 通知用メソッド
    /**
     * [L_ﾒｰﾙF] への登録処理。
     *
     * この処理でのエラー時は何もしない。
     *
     * @param array $messageList メッセージのリスト（※リストの先頭はタイトル）
     */
    public function insertLMailF(array $messageList)
    {
        try {
            $dao = new MControlDao($this->info);
            $mControl = $dao->selectData();
            $dao = new LMailFDao($this->info);
            $dao->insert($messageList, $mControl['ASP担当ﾒｰﾙｱﾄﾞﾚｽ'], 'timeRecorder', $this->getAspitSession()->workComName());
        } catch (AspitDatabaseException $ignore) {
        }
    }

    //endregion
}
