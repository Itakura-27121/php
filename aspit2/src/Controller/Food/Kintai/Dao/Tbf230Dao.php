<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\kintai\TimeRecorderDao;
use App\Common\Enum\Food\Kintai\DakokuKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Api\Dao\AizeDao;

/**
 * 「タイムレコーダー」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 2018.3.5 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 * @version  Rev 21.12.9 【保守対応】 No.311 タイムレコーダー B_履歴_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018 キー違反対応(help-7219) by tamura
 * @version  Rev 22.11.8 V2A9-405 レスポンス向上対応 第1フェーズ保守対応 by 白水
 * @version  Rev 23.12.28 V2A9-855 タイムレコーダーの複数打刻制御の件（s-1262） by 吉田
 * @version  Rev 24.4.2   V2A9-855 タイムレコーダーの複数打刻制御の件（s-1262）L_タイムレコーダー打刻管理 キー違反対応 by 横尾
 * @version  Rev 24.4.24  V2A9-431 カウント機能のタイムレコーダー表示について by 鈴木隆士
 */
class Tbf230Dao extends TimeRecorderDao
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
     * 打刻区分の取得
     * @return array 打刻区分配列
     */
    public function getDakokuKubun(): array
    {
        return [
            "in"            => DakokuKubun::IN
            , "out"         => DakokuKubun::OUT
            , "storeIn"     => DakokuKubun::STORE_IN
            , "storeOut"    => DakokuKubun::STORE_OUT
            , "restStart"   => DakokuKubun::REST_START
            , "restEnd"     => DakokuKubun::REST_END
            , "restMinute"  => DakokuKubun::REST_MINUTE
            , "count1"      => DakokuKubun::COUNT1
            , "count2"      => DakokuKubun::COUNT2
            , "count3"      => DakokuKubun::COUNT3
            , "busho"       => DakokuKubun::BUSHO
            , "countDetail" => DakokuKubun::COUNT_DETAIL
        ];
    }

    /** -----------------------------------------------------
     *  初期表示時の処理
     * -----------------------------------------------------*/
#region 初期表示時の処理
    /**
     * B_WEBタイムレコーダーログイン情報取得処理
     *
     * @param string $cookieId クッキーID
     * @return array WEBタイムレコーダーログイン情報
     * @throws AspitDatabaseException
     */
    public function selectTimeRecorderLoginInfo(string $cookieId): array
    {
        $ret = [
            "cookie_id"    => $cookieId
            , "kigyo_code" => $this->getAspitSession()->workComCode()
            , "tenpo_code" => $this->getAspitSession()->workBrcCode()
            , "user_id"    => $this->getAspitSession()->logonUserId()
            , "exist_data" => false
        ];

        // SQL構築
        $sql = <<<SQL
SELECT
     B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.企業CD
    ,B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.店舗CD
    ,B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.ﾕｰｻﾞID
FROM B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018
WHERE
    B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.認証ID = :cookieId
AND 企業CD = :kigyoCode
AND 店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('cookieId', $cookieId);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('tenpoCode', $this->getAspitSession()->workBrcCode());

        //SQL実行
        try {
            $row = $stmt->selectFirstRow();
            //データ有りﾌﾗｸﾞをON
            $ret["exist_data"] = ($row) ? true : false;
        } catch (AspitNoRecordException $e) {
            // データ無し：ID振り直し
            $ret["cookie_id"] = $this->getAspitSession()->aspitId() . date_create('now')->format('YmdHisu');
        }

        return $ret;
    }

    /**
     * 「X時間以上経過したログイン情報は無視する」為のX時間を取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string 超過判断用経過時間
     * @throws AspitDatabaseException
     */
    public function selectShiftValidateTime(string $kigyoCode, string $tenpoCode): string
    {
        // SQL構築
        $sql = <<<SQL
SELECT
    CASE WHEN DATEDIFF(HOUR, TMP_店舗別勤怠基本.開始時間 , TMP_店舗別勤怠基本.終了時間 ) > 0
         THEN DATEDIFF(HOUR, TMP_店舗別勤怠基本.開始時間 , TMP_店舗別勤怠基本.終了時間 )
         ELSE 24 + DATEDIFF(HOUR, TMP_店舗別勤怠基本.開始時間 , TMP_店舗別勤怠基本.終了時間 )
    END AS 時間差
FROM TMP_店舗別勤怠基本 WITH(NOLOCK)
WHERE
    TMP_店舗別勤怠基本.企業CD = :kigyoCode
AND TMP_店舗別勤怠基本.店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);
        //SQL実行
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return "0";
        }
    }

    /**
     * 他ログイン情報の有無判定
     *
     * @param string $cookieId          クッキーID
     * @param string $shiftValidateTime 超過判断用経過時間
     * @return bool true:他ログイン有り、false:他ログインなし
     * @throws AspitDatabaseException
     */
    public function selectAnotherLoginRecordExists(string $cookieId, string $shiftValidateTime): bool
    {
        // SQL構築
        $sql = <<<SQL
SELECT
    TOP(1)*
FROM B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018
WHERE
    B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.企業CD = :kigyoCode
AND B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.店舗CD = :tenpoCode
AND B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.認証ID <> :cookieId
AND B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.開始日時 > CONVERT(VARCHAR, DateAdd(HOUR, -1* :shiftValidateTime_1 , GETDATE()), 111)+' '+CONVERT(VARCHAR, DateAdd(HOUR, -1* :shiftValidateTime_2 , GETDATE()), 8)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        $stmt->bindStrValue('cookieId', $cookieId);
        $stmt->bindStrValue('shiftValidateTime_1', $shiftValidateTime);
        $stmt->bindStrValue('shiftValidateTime_2', $shiftValidateTime);

        //SQL実行
        return $stmt->selectExistData();
    }

    /**
     * B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018を履歴へ移す
     *
     * @param string  $cookieId 認証ID
     * @param boolean $isLogoff ログオフ処理か
     * @return int 実行結果
     * @throws AspitDatabaseException
     */
    public function insertTimeRecorderLoginHistory(string $cookieId, bool $isLogoff): int
    {

        //SQL構築
        $sql = <<<SQL
INSERT INTO B_履歴_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018
( 変更日付
, 認証ID
, 企業CD
, 店舗CD
, 開始日時
, 終了日時
, ﾕｰｻﾞID
, 緯度
, 経度
, GrobalIP )
SELECT
      replace(CONVERT([varchar],getdate(),(121)),'-','/') AS 変更日時
    , B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.認証ID
    , B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.企業CD
    , B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.店舗CD
    , B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.開始日時
    , :endDateTime AS 終了日時
    , B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.ﾕｰｻﾞID
    , B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.緯度
    , B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.経度
    , B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.GrobalIP
FROM B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018
WHERE B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018.認証ID = :cookieId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('cookieId', $cookieId);
        if ($isLogoff) {
            $stmt->bindStrValue('endDateTime', date_create("now")->format("Y/m/d H:i:s"));
        } else {
            $stmt->bindStrValue('endDateTime', "");
        }

        //INSERT実行
        $stmt->executeSql();
        $stmt = NULL;

        $sql = <<<SQL
DELETE FROM [dbo].[B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018]
WHERE [dbo].[B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018].[認証ID] = :cookieId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('cookieId', $cookieId);

        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018]登録
     *
     * @param string $nowCookieId 現在のCookieId
     * @param array  $gps         GPS情報
     * @return int 実行結果
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertTimeRecorderLoginInfo(string $nowCookieId, array $gps): int
    {

        //SQL構築
        $sql = <<<SQL
INSERT INTO B_WEBﾀｲﾑﾚｺｰﾀﾞｰﾛｸﾞｲﾝ情報2018
( 認証ID
, 企業CD
, 店舗CD
, 開始日時
, ﾕｰｻﾞID
, 緯度
, 経度
, GrobalIP
) VALUES (
  :timeRecorderId
, :kigyoCode
, :tenpoCode
, CONVERT(VARCHAR, GETDATE(), 111) + ' ' + CONVERT(VARCHAR, GETDATE(), 8)
, :userId
, :latitude
, :longitude
, :globalIp
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('timeRecorderId', $nowCookieId);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindDecValue('latitude', (string)$gps["緯度"]);
        $stmt->bindDecValue('longitude', (string)$gps["経度"]);
        $stmt->bindStrValue('globalIp', env('REMOTE_ADDR'));

        //INSERT実行
        $rowCount = $stmt->executeSql();

        return $rowCount;
    }

    /**
     * ヘッダ表示用データ取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array ヘッダー情報
     * @throws AspitNoRecordException
     * @throws AspitDatabaseException
     */
    public function selectHeaderData(string $kigyoCode, string $tenpoCode): array
    {
        // SQL構築
        $sql = <<<SQL
SELECT
      M_企業.企業略称
    , M_店舗.店舗名称
    , M_企業.企業CD
    , M_店舗.店舗CD
FROM [M_企業] AS M_企業 WITH(NOLOCK)
INNER JOIN [M_店舗] AS M_店舗 WITH(NOLOCK)
ON
    M_企業.企業CD = M_店舗.企業CD
WHERE
    M_企業.企業CD = :kigyoCode
AND M_店舗.店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);

        //SQL実行
        return $stmt->selectFirstRow();
    }

#endregion

#region 従業員選択処理

    /**
     * 昨日の退勤打刻アラートの必要有無を取得
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @param string $targetDate   年月日
     * @return string true:前日退勤データ無し(メッセージ必要) / false:前日退勤データ有 or 前日勤怠データ無し or 既に当日勤怠あり
     * @throws AspitDatabaseException
     */
    public function selectNeedAlertYesterdayOutDakoku(string $kigyoCode, string $employeeCode, string $targetDate)
    {
        // 当日勤怠を取得
        $sql = <<<SQL
SELECT
    B_勤怠実績F.社員CD
FROM B_勤怠実績F
WHERE
    B_勤怠実績F.企業CD = :kigyoCode_1
AND B_勤怠実績F.社員CD = :employeeCode
AND CONVERT(DATETIME, B_勤怠実績F.年月日 ,120) = DATEADD(DAY ,1 ,CONVERT(DATETIME ,:targetDate ,120))
AND B_勤怠実績F.勤務区分 IN (
        SELECT
            VM_勤怠基本勤務区分設定2018.区分
        FROM [VM_勤怠基本勤務区分設定2018] AS VM_勤怠基本勤務区分設定2018
        WHERE
            VM_勤怠基本勤務区分設定2018.企業CD = :kigyoCode_2
        AND VM_勤怠基本勤務区分設定2018.種別 = 0
    )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_1', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_2', $kigyoCode);
        $stmt->bindStrValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);

        if ($stmt->selectExistData()) {
            // 当日打刻ﾃﾞｰﾀ有り：判断処理不要
            return false;
        }

        // 前日勤怠を取得
        $sql = <<<SQL
SELECT
    B_勤怠実績F.社員CD
FROM B_勤怠実績F
WHERE
    B_勤怠実績F.企業CD = :kigyoCode_1
AND B_勤怠実績F.社員CD = :employeeCode
AND B_勤怠実績F.年月日 = :targetDate
AND B_勤怠実績F.勤務区分 IN (
        SELECT
            VM_勤怠基本勤務区分設定2018.区分
        FROM [VM_勤怠基本勤務区分設定2018] AS VM_勤怠基本勤務区分設定2018
        WHERE
            VM_勤怠基本勤務区分設定2018.企業CD = :kigyoCode_2
        AND VM_勤怠基本勤務区分設定2018.種別 = 0
    )
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_1', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_2', $kigyoCode);
        $stmt->bindStrValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);

        if (!$stmt->selectExistData()) {
            // 昨日打刻ﾃﾞｰﾀ無し：判断処理不要
            return false;
        }

        // 前日勤怠の退勤の有無を取得
        $sql = <<<SQL
SELECT
    B_勤怠実績F.社員CD
FROM B_勤怠実績F
LEFT JOIN [VM_勤怠基本勤務区分設定2018] AS VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)
ON
    B_勤怠実績F.企業CD = VM_勤怠基本勤務区分設定2018.企業CD
AND B_勤怠実績F.勤務区分 = VM_勤怠基本勤務区分設定2018.区分
WHERE
    B_勤怠実績F.企業CD = :kigyoCode
AND B_勤怠実績F.社員CD = :employeeCode
AND B_勤怠実績F.年月日 = :targetDate
AND ISNULL(B_勤怠実績F.打刻退勤時間 ,'') = ''
AND ISNULL(B_勤怠実績F.退勤時間 ,'') = ''
AND VM_勤怠基本勤務区分設定2018.種別 = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);

        return $stmt->selectExistData();
    }

    /**
     * [L_タイムレコーダー打刻管理]登録
     *
     * @param string $kigyoCode              作業ユーザ企業CD
     * @param string $employeeCode           選択した従業員の社員CD
     * @param string $selectEmployeeDateTime 従業員選択時のシステム日時
     * @return int
     * @throws AspitDatabaseException
     */
    public function insertEmployeeTimeRecorder(string $kigyoCode, string $employeeCode, string $selectEmployeeDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO L_タイムレコーダー打刻管理 USING
(select
  :kigyoCode AS 企業CD
, :employeeCode AS 社員CD
, :selectDateTime AS 処理開始日時
) AS TMP
ON TMP.企業CD = L_タイムレコーダー打刻管理.企業CD
AND TMP.社員CD = L_タイムレコーダー打刻管理.社員CD
AND TMP.処理開始日時 = L_タイムレコーダー打刻管理.処理開始日時
WHEN NOT MATCHED THEN
INSERT
( 企業CD
, 社員CD
, 処理開始日時
, 処理済みフラグ
)
VALUES (
TMP.企業CD
,TMP.社員CD
,TMP.処理開始日時
, 0
);
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('selectDateTime', $selectEmployeeDateTime);

        //INSERT実行
        return $stmt->executeSql();
    }
#endregion

#region マスタ処理
    /**
     * 対象部署が店舗に存在するかチェック
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param string $bushoCode 部署CD
     * @return string "1":存在する、"0":存在しない
     * @throws AspitDatabaseException
     */
    public function selectExistsBushoInTenpo(string $kigyoCode, string $tenpoCode, string $bushoCode): string
    {
        // SQL構築
        $sql = <<<SQL
SELECT
     TMP.[部署CD]
FROM (
    SELECT
         [M_部署].[部署CD]
        ,[M_部署].[部署名称]
        ,[M_部署].[企業CD]
        ,[TMP_店舗別勤怠基本].[店舗CD]
    FROM [M_部署] WITH(NOLOCK)
    INNER JOIN [TMP_店舗別勤怠基本] WITH(NOLOCK)
    ON
        [TMP_店舗別勤怠基本].[企業CD] = [M_部署].企業CD
    AND [TMP_店舗別勤怠基本].[店舗CD] = :tenpoCode
    LEFT JOIN [M_店舗部署設定] WITH(NOLOCK)
    ON
        [M_店舗部署設定].[企業CD] = [M_部署].企業CD
    AND [M_店舗部署設定].[店舗CD] = [TMP_店舗別勤怠基本].店舗CD
    AND [M_店舗部署設定].[部署CD] = [M_部署].[部署CD]
    WHERE
        (ISNULL([TMP_店舗別勤怠基本].[部署管理単位],0) = 0 OR [M_店舗部署設定].[部署表示順] IS NOT NULL)
    AND [M_部署].企業CD = :kigyoCode
    AND [M_部署].部署CD = :bushoCode
    GROUP BY
         [M_部署].[部署CD]
        ,[M_部署].[部署名称]
        ,[M_部署].[企業CD]
        ,[TMP_店舗別勤怠基本].[店舗CD]
) AS TMP
SQL;

        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $kigyoCode);
            $stmt->bindStrValue('tenpoCode', $tenpoCode);
            $stmt->bindStrValue('bushoCode', $bushoCode);

            //SQL実行
            if ($stmt->selectFirstRow()) {
                return "1";
            } else {
                return "0";
            }
        } catch (AspitNoRecordException $e) {
            return "0";
        } catch (AspitDatabaseException $e) {
            throw  $e;
        }
    }
#endregion

#region その他

    /**
     * 緯度経度の値を変換する
     *
     * @param string $value
     * @return string
     */
    public function convertGpsString(string $value)
    {
        if ($value === "") {
            return "";
        } else {
            // 整数部（度）
            $index = strpos($value, ".") ? strpos($value, ".") : 0;
            $degree = (int)substr($value, 0, $index);

            // 分
            $tmp = ((double)$value - $degree) * 60;
            $index = strpos((string)$tmp, ".") ? strpos((string)$tmp, ".") : 0;
            $minute = (int)substr((string)$tmp, 0, $index);

            // 秒
            $tmp = ((double)$tmp - $minute) * 60;
            $index = strpos((string)$tmp, ".") ? strpos((string)$tmp, ".") : 0;
            $minute = (int)substr((string)$tmp, 0, $index);

            // 形式を変えて返す
            return $degree . "°" . $minute . "′" . $minute . "″";
        }
    }

    /**
     * 実績打刻されているカウントを取得<br>
     * 所属店舗および応援先店舗で打刻された全ての実績を店舗ごとに取得する<br>
     * 全てのカウントが "0" の店舗のデータは取得しない<br>
     *
     * @param string $employeeCode 社員CD
     * @param string $targetDate   取得する年月日
     * @return array 取得したデータの配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCountDetail(string $employeeCode, string $targetDate): array
    {
        // SQL構築
        $sql = <<<SQL
 SELECT TOP 5
  [店舗CD] AS tenpoCode
 ,[店舗名称] AS tenpoName
 ,CASE WHEN [ｶｳﾝﾄ1名称] = '' OR [ｶｳﾝﾄ1名称] IS NULL
       THEN 'ｶｳﾝﾄ1' 
       ELSE [ｶｳﾝﾄ1名称] END AS nameOfCount_1
 ,CASE WHEN [ｶｳﾝﾄ2名称] = '' OR [ｶｳﾝﾄ2名称] IS NULL
       THEN 'ｶｳﾝﾄ2' 
       ELSE [ｶｳﾝﾄ2名称] END AS nameOfCount_2
 ,CASE WHEN [ｶｳﾝﾄ3名称] = '' OR [ｶｳﾝﾄ3名称] IS NULL
       THEN 'ｶｳﾝﾄ3' 
       ELSE [ｶｳﾝﾄ3名称] END AS nameOfCount_3
 ,SUM([ｶｳﾝﾄ1]) AS count_1
 ,SUM([ｶｳﾝﾄ2]) AS count_2
 ,SUM([ｶｳﾝﾄ3]) AS count_3
   FROM
 (
 SELECT
  [B_勤怠実績F].[企業CD]
 ,[社員CD]
 ,[年月日]
 ,[B_勤怠実績F].[店舗CD]
 ,[店舗名称]
 ,[ｶｳﾝﾄ1名称]
 ,[ｶｳﾝﾄ2名称]
 ,[ｶｳﾝﾄ3名称]
 ,[ｶｳﾝﾄ1]
 ,[ｶｳﾝﾄ2]
 ,[ｶｳﾝﾄ3]
   FROM B_勤怠実績F WITH(NOLOCK)
   LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
          ON TMP_店舗別勤怠基本.企業CD = B_勤怠実績F.企業CD
         AND TMP_店舗別勤怠基本.店舗CD = B_勤怠実績F.店舗CD
   LEFT JOIN M_店舗 WITH(NOLOCK)
          ON M_店舗.企業CD = B_勤怠実績F.企業CD
         AND M_店舗.店舗CD = B_勤怠実績F.店舗CD
  UNION
 SELECT
  [B_応援実績F].[企業CD]
 ,[社員CD]
 ,[年月日]
 ,[B_応援実績F].[店舗CD]
 ,[店舗名称]
 ,[ｶｳﾝﾄ1名称]
 ,[ｶｳﾝﾄ2名称]
 ,[ｶｳﾝﾄ3名称]
 ,[ｶｳﾝﾄ1]
 ,[ｶｳﾝﾄ2]
 ,[ｶｳﾝﾄ3]
   FROM B_応援実績F WITH(NOLOCK)
   LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
          ON TMP_店舗別勤怠基本.企業CD = B_応援実績F.企業CD
         AND TMP_店舗別勤怠基本.店舗CD = B_応援実績F.店舗CD
   LEFT JOIN M_店舗 WITH(NOLOCK)
          ON M_店舗.企業CD = B_応援実績F.企業CD
         AND M_店舗.店舗CD = B_応援実績F.店舗CD
 ) AS カウント実績
  WHERE カウント実績.企業CD = :kigyoCode
    AND 店舗CD != :workBrcCode
    AND 社員CD  = :employeeCode
    AND 年月日  = :targetDate
    AND (
        ｶｳﾝﾄ1 > 0
     OR ｶｳﾝﾄ2 > 0
     OR ｶｳﾝﾄ3 > 0
        )
  GROUP BY 店舗CD
          ,店舗名称
          ,ｶｳﾝﾄ1名称
          ,ｶｳﾝﾄ2名称
          ,ｶｳﾝﾄ3名称
  ORDER BY tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workBrcCode', $this->getAspitSession()->workBrcCode());
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate', $targetDate);

        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * 対象日のカウント打刻が存在するかチェックする<br>
     * 作業店舗を除く所属店舗および応援先店舗でカウントが1件以上あるレコードの存在をチェックする<br>
     *
     * @param string $employeeCode 社員CD
     * @param string $targetDate   取得する年月日
     * @return bool データが存在する場合 true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsCountDetail(string $employeeCode, string $targetDate): bool
    {
        // SQL構築
        $sql = <<<SQL
 SELECT CASE WHEN EXISTS
 (
     SELECT * FROM [B_勤怠実績F] WITH(NOLOCK)
      WHERE [企業CD]  = :kigyoCode_1
        AND [社員CD]  = :employeeCode_1
        AND [年月日]  = :targetDate_1
        AND [店舗CD] != :workBrcCode_1
        AND ([ｶｳﾝﾄ1] > 0 OR [ｶｳﾝﾄ2] > 0 OR [ｶｳﾝﾄ3] > 0)
 ) OR EXISTS
 (
     SELECT * FROM [B_応援実績F] WITH(NOLOCK)
      WHERE [企業CD]  = :kigyoCode_2
        AND [社員CD]  = :employeeCode_2
        AND [年月日]  = :targetDate_2
        AND [店舗CD] != :workBrcCode_2
        AND ([ｶｳﾝﾄ1] > 0 OR [ｶｳﾝﾄ2] > 0 OR [ｶｳﾝﾄ3] > 0)
 )
 THEN 1 ELSE 0 END AS 存在チェック

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('employeeCode_1', $employeeCode);
        $stmt->bindIntValue('employeeCode_2', $employeeCode);
        $stmt->bindStrValue('targetDate_1', $targetDate);
        $stmt->bindStrValue('targetDate_2', $targetDate);
        $stmt->bindIntValue('workBrcCode_1', $this->getAspitSession()->workBrcCode());
        $stmt->bindIntValue('workBrcCode_2', $this->getAspitSession()->workBrcCode());

        //SQL実行
        try {
            //単一項目取得
            return $stmt->selectFirstData() == 1;
        } catch (AspitNoRecordException $e) {
            //発生しない
            throw new AspitDatabaseUnexpectedException();
        }
    }

#endregion

//region 顔認証関連
    /**
     * 従業員情報の取得処理
     *
     * @param string $kigyoCode        企業CD
     * @param string $shainCode        社員CD
     * @param string $displayShainCode 表示用社員CD
     * @return array 従業員情報
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなしの場合
     */
    public function selectEmployee(string $kigyoCode, string $shainCode, string $displayShainCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD]
,[社員CD]
,[氏名]
,[表示用社員CD]
 FROM [M_社員] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        if ($shainCode > '') {
            $sql .= ' AND [社員CD] = :shainCode';
        }
        if ($displayShainCode > '') {
            $sql .= ' AND [表示用社員CD] = :displayShainCode';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        if ($shainCode > '') {
            $stmt->bindIntValue('shainCode', $shainCode);
        }
        if ($displayShainCode > '') {
            $stmt->bindIntValue('displayShainCode', $displayShainCode);
        }
        //１行の全項目取得
        return $stmt->selectFirstRow();
    }


    /**
     * [M_ユーザ別画面別帳票表示設定].[最大パターン登録数]の取得処理。
     * @param string $kigyoCode 企業CD
     * @return int [最大パターン登録数]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなしの場合
     */
    public function selectMaxNumberOfPattern(string $kigyoCode): int
    {
        $dao = new AizeDao($this->info);
        $apiData = $dao->selectAizeApiData($kigyoCode);
        return (int)$apiData['最大パターン登録数'];
    }
//endregion


#region 確定処理
    /**
     * 処理済みフラグの取得処理
     *
     * @param string $kigyoCode              作業ユーザ企業CD
     * @param string $employeeCode           選択した従業員の社員CD
     * @param string $selectEmployeeDateTime 従業員選択時のシステム日時
     * @return bool 処理済みフラグ＝0のデータが存在すればTrue
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectProcessedFlg(string $kigyoCode, string $employeeCode, string $selectEmployeeDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理済みフラグ]
 FROM [L_タイムレコーダー打刻管理] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [処理開始日時] = :selectDateTime
 AND [処理済みフラグ] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('selectDateTime', $selectEmployeeDateTime);

        return $stmt->selectExistData();
    }

    /**
     * [L_タイムレコーダー打刻管理]更新
     *
     * @param string $kigyoCode              作業ユーザ企業CD
     * @param string $employeeCode           選択した従業員の社員CD
     * @param string $selectEmployeeDateTime 従業員選択時のシステム日時
     * @return int
     * @throws AspitDatabaseException  DBエラー発生時
     */
    public function updateEmployeeTimeRecorder(string $kigyoCode, string $employeeCode, string $selectEmployeeDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE L_タイムレコーダー打刻管理 SET
 処理済みフラグ = 1
WHERE 企業CD = :kigyoCode
AND 社員CD = :employeeCode
AND 処理開始日時 = :selectDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('selectDateTime', $selectEmployeeDateTime);

        //UPDATE実行
        return $stmt->executeSql();
    }
//endregion

}
