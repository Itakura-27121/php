<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kintai;


//インポート
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\Kintai\DakokuKubun;
use App\Common\Enum\Food\Kintai\KintaiCommonResultCode;
use App\Common\Enum\Food\Kintai\WorkKubunType;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\DakokuData;
use App\Common\Item\Food\Kintai\ShainSetting;
use App\Common\Item\Food\Master\ShainMaster;
use App\Common\Utility\DateTimeUtility;
use DateTime;
use Exception;

/**
 * 勤怠機能共通用のDAOクラス。
 *
 * Rev 25.3.5で、親クラスをBaseDakokuDaoに変更。
 *
 * 主にASPのfood\tb\common\vbs_kintai_data_update_time.aspなどからI/Fを変更して移植。
 * // TODO
 * ・申請データ処理
 *
 * @category DataAccessObject
 * @version  Rev 18.2.13  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 * @version  Rev 19.1.11  No.17_088 勤怠大改修PJ_2次（s-682） タイムレコーダーデザイン変更対応 by 益田
 * @version  Rev 19.3.11  No.17_089 勤怠大改修PJ_3次（s-682） タイムレコーダーメッセージ追加 by 益田
 * @version  Rev 19.7.24  【保守対応】PA月度取得時に社員の締日から取得している不具合を修正（help-4363） by 末永
 * @version  Rev 19.9.26  【保守対応】勤怠打刻エラー対応 by 力久
 * @version  Rev 19.11.7  【保守対応】新部署CD対応およびXML読み込みエラー対応 by 吉村み
 * @version  Rev 20.1.23  【保守対応】出勤打刻をせずに退勤を打刻しようとするとエラーメッセージが表示される不具合を修正（help-5139） by 末永
 * @version  Rev 20.3.19  No.58  【保守】タイムレコーダー2018打刻チェック追加およびタイムレコーダー気になる所再テスト(help-4545) by 力久
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 21.12.3  No.309 タイムレコーダーレスポンス対応 by 吉村
 * @version  Rev 22.6.30  V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加 by 吉村
 * @version  Rev 22.9.6   【保守対応】V2A9-430 応援先で打刻したカウントが反映しない不具合 by 松尾
 * @version  Rev 23.12.12 【保守対応】V2A9-976 タイムレコーダーのGPS許可範囲設定が登録できない。(help-10531) by 廣瀬
 * @version  Rev 24.01.15 【保守対応】V2A9-997 部署移動の打刻実績の不正データ検知対応(help10715) by 廣瀬
 * @version  Rev 24.5.8   V2A9-431 カウント機能のタイムレコーダー表示について by 鈴木隆士
 * @version  Rev 24.7.11  【保守対応】V2A9-1030 タイムレコーダー打刻処理の改修の件（s-1321）_デッドロック対応
 * @version  Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） by 吉村
 */
class TimeRecorderDao extends BaseDakokuDao
{
    /* 従業員一覧絞込用「全て」ボタンキー */
    const KANA_KEY_ALL = 99;
    /* 従業員一覧絞込用「その他」ボタンキー */
    const KANA_KEY_OTHER = 10;

    /* 従業員一覧絞込用「その他」ボタンキー */
    const WORKING_LIST_STATUS_NORMAL = "0";   // [WB_出勤者一覧2018]打刻区分：通常
    const WORKING_LIST_STATUS_SHIFT  = "1";   // [WB_出勤者一覧2018]打刻区分：出勤予定
    const WORKING_LIST_STATUS_REST   = "2";   // [WB_出勤者一覧2018]打刻区分：休憩中
    const WORKING_LIST_STATUS_GRAY   = "3";   // [WB_出勤者一覧2018]打刻区分：退勤orエラー

    /* 勤怠確認区分 */
    const KINTAI_CHECK_KUBUN_NONE     = "0";   // [TMP_店舗別勤怠基本設定]勤怠確認区分：なし
    const KINTAI_CHECK_KUBUN_EMPLOYEE = "1";   // [TMP_店舗別勤怠基本設定]勤怠確認区分：従業員
    const KINTAI_CHECK_KUBUN_SHAIN_PA = "2";   // [TMP_店舗別勤怠基本設定]勤怠確認区分：社員/PA
    const KINTAI_CHECK_KUBUN_TENPO    = "3";   // [TMP_店舗別勤怠基本設定]勤怠確認区分：店舗

    /* 遅刻早退計算区分 */
    const EARLY_DELAY_CALC_NONE   = "0";   // [TMP_店舗別勤怠基本設定]遅刻早退計算区分：なし
    const EARLY_DELAY_CALC_SHIFT  = "1";   // [TMP_店舗別勤怠基本設定]遅刻早退計算区分：シフトから計算
    const EARLY_DELAY_CALC_BASIC  = "2";   // [TMP_店舗別勤怠基本設定]遅刻早退計算区分：勤怠基本情報から計算
    const EARLY_DELAY_CALC_PLANED = "3";   // [TMP_店舗別勤怠基本設定]遅刻早退計算区分：日の所定労働時間から計算
    const EARLY_DELAY_CALC_MANUAL = "4";   // [TMP_店舗別勤怠基本設定]遅刻早退計算区分：手動で入力

    /** パスワード変更対象区分 */
    const CHANGE_PASSWORD_GPS      = "1";
    const CHANGE_PASSWORD_EMPLOYEE = "2";

    /** 勤務区分分類 */
    const WORK_KUBUN_TYPE_EARLY_DELAY = "4";

    /* 従業員一覧絞込用カナリスト */
    private $kanaList = [
        0   => ["ｱ", "ｲ", "ｳ", "ｴ", "ｵ"]
        , 1 => ["ｶ", "ｷ", "ｸ", "ｹ", "ｺ"]
        , 2 => ["ｻ", "ｼ", "ｽ", "ｾ", "ｿ"]
        , 3 => ["ﾀ", "ﾁ", "ﾂ", "ﾃ", "ﾄ"]
        , 4 => ["ﾅ", "ﾆ", "ﾇ", "ﾈ", "ﾉ"]
        , 5 => ["ﾊ", "ﾋ", "ﾌ", "ﾍ", "ﾎ"]
        , 6 => ["ﾏ", "ﾐ", "ﾑ", "ﾒ", "ﾓ"]
        , 7 => ["ﾔ", "ﾕ", "ﾖ"]
        , 8 => ["ﾗ", "ﾘ", "ﾙ", "ﾚ", "ﾛ"]
        , 9 => ["ﾜ", "ｦ", "ﾝ"]
    ];

    /* 打刻情報保持変数 */
    private $_dakokuData;

    /* 従業員情報保持変数 */
    private $_employeeInfo;

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        $this->_dakokuData = new DakokuData();
        $this->_employeeInfo = new ShainSetting();

        parent::__construct($info);
    }

    /**
     * KintaiDaoのメソッドオーバーライド
     *
     * @return bool
     */
    protected function isTimeRecorder(): bool
    {
        return true;
    }

# region データ取得(merged by vbs_get data.asp)

    /**
     * サーバー日付取得
     * memo:ASP FROM csGetServerDate()
     *
     * @return string yyyy/mm/dd hh:nn:ss サーバー日付
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function getServerDate()
    {
        $sql = <<<SQL
SELECT CONVERT(VARCHAR, GETDATE(), 111) + ' ' + CONVERT(VARCHAR, GETDATE(), 8)
SQL;
        return $this->prepare($sql)->selectFirstData();
    }

    /**
     * 勤怠基本マスタの日付切替設定から本日日付を取得
     * @param array $masterData 勤怠基本マスタ情報（店舗考慮）
     * @return string 本日日付（yyyy/mm/dd）
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     *
     * memo:FROM : cfGetKintaiToday2
     */
    private function getToday(array $masterData)
    {
        // サーバー日付のyyyy/mm/ddを初期値にする
        $serverDate = self::getServerDate();
        $today = substr($serverDate, 0, 10);

        if ($masterData["日付切替時刻"] === "00:00") {
            // サーバー日付をyyyy/mm/ddで返すので変更しない
        } else {
            if ($masterData["日付切替区分"] === "0") {
                if (substr($serverDate, 11, 5) < $masterData["日付切替時刻"]) {
                    // サーバー日付が切替時刻より小なら-1日してyyyy/MM/ddで返す
                    $today = date("Y/m/d", strtotime($serverDate . " -1 days"));
                }
            } else {
                if (substr($serverDate, 11, 5) >= $masterData["日付切替時刻"]) {
                    // サーバー日付が切替時刻以上なら+1日をyyyy/MM/ddで返す
                    $today = date("Y/m/d", strtotime($serverDate . " 1 days"));
                }
            }
        }
        return $today;
    }

    /**
     * 勤怠基本マスタ情報取得
     * 参照順
     * １．FCオーナー企業あり：FC企業設定
     * ２．所属企業の自店舗設定あり：自店舗設定
     * ３．所属企業の自店舗設定なし：所属企業設定
     *
     * ※ﾀｲﾑﾚｺｰﾀﾞｰでのカウントの使用数は最大3個までのため、カウント1～3の情報を取得
     *
     * memo:ASP FROM cfGetKintaiMaster_ChangeoverTime(),cfGetKintaiMaster_ForButtonName()
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array 勤怠基本マスタ情報
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function selectKintaiMasterData(string $kigyoCode, string $tenpoCode): array
    {
        // SQL構築
        $sql = <<<SQL
SELECT
      TMP_店舗別勤怠基本.日付切替時刻
     ,TMP_店舗別勤怠基本.日付切替区分
     ,TMP_店舗別勤怠基本.休憩打刻区分
     ,TMP_店舗別勤怠基本.休憩ﾎﾞﾀﾝ表示区分
     ,ISNULL(TMP_店舗別勤怠基本.休憩設定時間1 ,0) AS 休憩設定時間1
     ,ISNULL(TMP_店舗別勤怠基本.休憩設定時間2 ,0) AS 休憩設定時間2
     ,CASE WHEN ISNULL(TMP_店舗別勤怠基本.ｶｳﾝﾄ1名称, '') <> '' THEN TMP_店舗別勤怠基本.ｶｳﾝﾄ1名称 ELSE 'ｶｳﾝﾄ1' END AS ｶｳﾝﾄ1名称
     ,CASE WHEN ISNULL(TMP_店舗別勤怠基本.ｶｳﾝﾄ2名称, '') <> '' THEN TMP_店舗別勤怠基本.ｶｳﾝﾄ2名称 ELSE 'ｶｳﾝﾄ2' END AS ｶｳﾝﾄ2名称
     ,CASE WHEN ISNULL(TMP_店舗別勤怠基本.ｶｳﾝﾄ3名称, '') <> '' THEN TMP_店舗別勤怠基本.ｶｳﾝﾄ3名称 ELSE 'ｶｳﾝﾄ3' END AS ｶｳﾝﾄ3名称
     ,CASE WHEN TMP_店舗別勤怠基本.カウント使用数 > 3 THEN 3 ELSE TMP_店舗別勤怠基本.カウント使用数 END AS カウント使用数
     ,TMP_店舗別勤怠基本.出勤時間まるめ分
     ,TMP_店舗別勤怠基本.休憩時間まるめ分
     ,TMP_店舗別勤怠基本.打刻まるめ区分
     ,TMP_店舗別勤怠基本.静紋最大登録数
FROM TMP_店舗別勤怠基本 AS TMP_店舗別勤怠基本 WITH(NOLOCK)
WHERE
    TMP_店舗別勤怠基本.企業CD = :kigyoCode
AND TMP_店舗別勤怠基本.店舗CD = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);

        //SQL実行
        $row = $stmt->selectFirstRow();

        // 本日前日/翌日日付を取得
        $row["本日日付"] = self::getToday($row);
        $row["前日日付"] = date("Y/m/d", strtotime($row["本日日付"] . " -1 days"));
        $row["翌日日付"] = date("Y/m/d", strtotime($row["本日日付"] . " 1 days"));

        return $row;
    }

    /**
     * タイムレコーダー情報取得
     * memo:ASP FROM cfGetTimeRecorderMaster()
     * VM_ﾀｲﾑﾚｺｰﾀﾞｰ：M_ﾀｲﾑﾚｺｰﾀﾞｰにFC企業を考慮したデータを保持
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return array タイムレコーダー情報
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function selectTimeRecorderData(string $kigyoCode, string $tenpoCode): array
    {
        // SQL構築
        $sql = <<<SQL
SELECT
     ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.従業員表示区分, 0) AS 従業員表示区分
    ,ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.個人認証方式ﾌﾗｸﾞ, 0) AS 個人認証方式ﾌﾗｸﾞ
    ,CASE WHEN ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.入店ﾎﾞﾀﾝ名称, '') <> '' THEN VM_ﾀｲﾑﾚｺｰﾀﾞｰ.入店ﾎﾞﾀﾝ名称 ELSE '入店' END AS 入店ﾎﾞﾀﾝ名称
    ,CASE WHEN ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.退店ﾎﾞﾀﾝ名称, '') <> '' THEN VM_ﾀｲﾑﾚｺｰﾀﾞｰ.退店ﾎﾞﾀﾝ名称 ELSE '退店' END AS 退店ﾎﾞﾀﾝ名称
    ,ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.入店ﾎﾞﾀﾝ表示区分, 1) AS 入店ﾎﾞﾀﾝ表示区分
    ,ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.退店ﾎﾞﾀﾝ表示区分, 1) AS 退店ﾎﾞﾀﾝ表示区分
    ,ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.ｶｳﾝﾄ1表示区分, 1) AS ｶｳﾝﾄ1表示区分
    ,ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.ｶｳﾝﾄ2表示区分, 1) AS ｶｳﾝﾄ2表示区分
    ,ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.ｶｳﾝﾄ3表示区分, 1) AS ｶｳﾝﾄ3表示区分
    ,ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.WEB画面ｻｲｽﾞ区分, 0) AS WEB画面ｻｲｽﾞ区分
    ,ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.利用ﾓｰﾄﾞ区分, 1) AS 利用ﾓｰﾄﾞ区分
    ,ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.部署移動区分, 1) AS 部署移動区分
    ,ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ.勤怠一覧出力区分, 1) AS 勤怠一覧出力区分
FROM [M_店舗] WITH(NOLOCK)
LEFT JOIN [VM_ﾀｲﾑﾚｺｰﾀﾞｰ] WITH(NOLOCK)
ON
    M_店舗.企業CD = VM_ﾀｲﾑﾚｺｰﾀﾞｰ.企業CD
AND M_店舗.店舗CD = VM_ﾀｲﾑﾚｺｰﾀﾞｰ.店舗CD
WHERE
    M_店舗.企業CD = :kigyoCode
AND M_店舗.店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);

        //SQL実行
        return $stmt->selectFirstRow();
    }

    /**
     * 従業員一覧用リスト取得処理
     *
     * memo:ASP FROM cfGetJugyouinMaster_Ichiran()
     *
     * Rev 21.12.3で大幅にSQLを改造。
     * TimeRecorderApiDao.selectCurrentEmployeeList()をベースに再構築
     *
     * @param string     $kigyoCode  企業CD
     * @param string     $tenpoCode  店舗CD
     * @param string     $targetDate 対象日
     * @param array|null $criteria   その他条件
     * @return array 従業員一覧
     * @throws AspitDatabaseException
     */
    public function selectEmployeeList(string $kigyoCode, string $tenpoCode, string $targetDate, array $criteria = null): array
    {
        // SQL構築
        /** @noinspection SqlResolve */
        $sql = <<<SQL
SELECT
     [M_社員].社員CD AS employeeCode
    ,[M_社員].表示用社員CD AS displayEmployeeCode
    ,[M_社員].氏名 AS name
    FROM [M_社員] WITH(NOLOCK)
   INNER JOIN [TMP_店舗別勤怠基本] WITH(NOLOCK)
      ON [TMP_店舗別勤怠基本].[企業CD] = [M_社員].[企業CD]
     AND CASE WHEN [M_社員].[新店舗開始日] <= :targetDate_11 THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END = [TMP_店舗別勤怠基本].[店舗CD]
   WHERE [M_社員].[企業CD] = :kigyoCode_21
     AND [M_社員].[入社年月日] <= CONVERT(VARCHAR, DATEADD(DAY, [TMP_店舗別勤怠基本].[入社前猶予期間], CONVERT(DATETIME, :targetDate_21)), 111)
     AND ISNULL([M_社員].[退社年月日], '9999/99/99') >= CONVERT(VARCHAR, DATEADD(DAY, -1 * [TMP_店舗別勤怠基本].[退社後猶予期間], CONVERT(DATETIME, :targetDate_22)), 111)
     AND
    (
        CASE WHEN [M_社員].[新店舗開始日] <= :targetDate_23 THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END = :tenpoCode_21
         OR
        (
            [M_社員].[応援区分] = 1
             AND
            (
                EXISTS
                (SELECT * FROM [M_従業員別応援先店舗] WITH(NOLOCK)
                  WHERE [M_従業員別応援先店舗].[企業CD] = [M_社員].[企業CD]
                    AND [M_従業員別応援先店舗].[社員CD] = [M_社員].[社員CD]
                    AND [M_従業員別応援先店舗].[応援先店舗CD] = :tenpoCode_22
                )
                 OR
                EXISTS
                (SELECT * FROM [M_店舗別応援先店舗] WITH(NOLOCK)
                  WHERE [M_店舗別応援先店舗].[企業CD] = [M_社員].[企業CD]
                    AND [M_店舗別応援先店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= :targetDate_24 THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
                    AND [M_店舗別応援先店舗].[応援先店舗CD] = :tenpoCode_23
                    AND NOT EXISTS
                        (SELECT * FROM [M_従業員別応援先店舗] WITH(NOLOCK)
                          WHERE [M_従業員別応援先店舗].[企業CD] = [M_社員].[企業CD]
                            AND [M_従業員別応援先店舗].[社員CD] = [M_社員].[社員CD]
                        )
                )
                 OR
                (
                    NOT EXISTS
                        (SELECT * FROM [M_従業員別応援先店舗] WITH(NOLOCK)
                          WHERE [M_従業員別応援先店舗].[企業CD] = [M_社員].[企業CD]
                            AND [M_従業員別応援先店舗].[社員CD] = [M_社員].[社員CD]
                        )
                        AND
                    NOT EXISTS
                        (SELECT * FROM [M_店舗別応援先店舗] WITH(NOLOCK)
                          WHERE [M_店舗別応援先店舗].[企業CD] = [M_社員].[企業CD]
                            AND [M_店舗別応援先店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= :targetDate_25 THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
                        )
                )
            )
        )
    )
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('kigyoCode_21', $kigyoCode);
        $parameterInfoList->addStrValue('tenpoCode_21', $tenpoCode);
        $parameterInfoList->addStrValue('tenpoCode_22', $tenpoCode);
        $parameterInfoList->addStrValue('tenpoCode_23', $tenpoCode);
        $parameterInfoList->addStrValue('targetDate_11', $targetDate);
        $parameterInfoList->addStrValue('targetDate_21', $targetDate);
        $parameterInfoList->addStrValue('targetDate_22', $targetDate);
        $parameterInfoList->addStrValue('targetDate_23', $targetDate);
        $parameterInfoList->addStrValue('targetDate_24', $targetDate);
        $parameterInfoList->addStrValue('targetDate_25', $targetDate);

        //・従業員コード・氏名・カナ氏名で絞り込み
        if ($criteria && $criteria["squeezedEmployeeInputText"]) {
            $sql .= <<<PARTS
AND ([M_社員].[表示用社員CD] LIKE :employeeInputText_1
  OR [M_社員].[氏名] LIKE :employeeInputText_2
  OR [M_社員].[ｶﾅ氏名] LIKE :employeeInputText_3
)
PARTS;
            //あいまい検索では formatToFuzzySearch() を使うこと
            $squeezedEmployeeInputTextLike = $this->formatToFuzzySearch($criteria['squeezedEmployeeInputText']);
            $parameterInfoList->addStrValue('employeeInputText_1', $squeezedEmployeeInputTextLike);
            $parameterInfoList->addStrValue('employeeInputText_2', $squeezedEmployeeInputTextLike);
            $parameterInfoList->addStrValue('employeeInputText_3', $squeezedEmployeeInputTextLike);
        }

        //・区分：「99:すべて」、「0:社員」、「1:パート」、「2:アルバイト」、「3:応援」
        if ($criteria && $criteria["hidEmployeeKubun"] !== "" && $criteria["hidEmployeeKubun"] !== "99") {
            switch ($criteria["hidEmployeeKubun"]) {
                case 0:
                case 1:
                case 2:
                    $sql .= " AND [M_社員].[社員区分] = :employeeKubun";
                    $parameterInfoList->addStrValue('employeeKubun', $criteria["hidEmployeeKubun"]);
                    break;
                case 3:
                    $sql .= " AND [M_社員].[店舗CD] <> :tenpoCode_31";
                    $parameterInfoList->addStrValue('tenpoCode_31', $tenpoCode);
                    break;
            }
        }

        //・カナ名：「99:全て」、「0:あ」、「1:か」、…、「9:わ」、「10:その他」
        if ($criteria && $criteria["hidEmployeeKana"] !== "" && $criteria["hidEmployeeKana"] !== (string)self::KANA_KEY_ALL) {
            switch ($criteria["hidEmployeeKana"]) {
                case 0: //あ
                    $sql .= " AND SUBSTRING([M_社員].[ｶﾅ氏名],1,1) IN ('ｱ', 'ｲ', 'ｳ', 'ｴ', 'ｵ')";
                    break;
                case 1: //か
                    $sql .= " AND SUBSTRING([M_社員].[ｶﾅ氏名],1,1) IN ('ｶ', 'ｷ', 'ｸ', 'ｹ', 'ｺ')";
                    break;
                case 2: //さ
                    $sql .= " AND SUBSTRING([M_社員].[ｶﾅ氏名],1,1) IN ('ｻ', 'ｼ', 'ｽ', 'ｾ', 'ｿ')";
                    break;
                case 3: //た
                    $sql .= " AND SUBSTRING([M_社員].[ｶﾅ氏名],1,1) IN ('ﾀ', 'ﾁ', 'ﾂ', 'ﾃ', 'ﾄ')";
                    break;
                case 4: //な
                    $sql .= " AND SUBSTRING([M_社員].[ｶﾅ氏名],1,1) IN ('ﾅ', 'ﾆ', 'ﾇ', 'ﾈ', 'ﾉ')";
                    break;
                case 5: //は
                    $sql .= " AND SUBSTRING([M_社員].[ｶﾅ氏名],1,1) IN ('ﾊ', 'ﾋ', 'ﾌ', 'ﾍ', 'ﾎ')";
                    break;
                case 6: //ま
                    $sql .= " AND SUBSTRING([M_社員].[ｶﾅ氏名],1,1) IN ('ﾏ', 'ﾐ', 'ﾑ', 'ﾒ', 'ﾓ')";
                    break;
                case 7: //や
                    $sql .= " AND SUBSTRING([M_社員].[ｶﾅ氏名],1,1) IN ('ﾔ', 'ﾕ', 'ﾖ')";
                    break;
                case 8: //ら
                    $sql .= " AND SUBSTRING([M_社員].[ｶﾅ氏名],1,1) IN ('ﾗ', 'ﾘ', 'ﾙ', 'ﾚ', 'ﾛ')";
                    break;
                case 9: //わ
                    $sql .= " AND SUBSTRING([M_社員].[ｶﾅ氏名],1,1) IN ('ﾜ', 'ｦ', 'ﾝ')";
                    break;
                case self::KANA_KEY_OTHER: //その他
                    $sql .= " AND SUBSTRING([M_社員].[ｶﾅ氏名],1,1) NOT IN
 ('ｱ', 'ｲ', 'ｳ', 'ｴ', 'ｵ'
, 'ｶ', 'ｷ', 'ｸ', 'ｹ', 'ｺ'
, 'ｻ', 'ｼ', 'ｽ', 'ｾ', 'ｿ'
, 'ﾀ', 'ﾁ', 'ﾂ', 'ﾃ', 'ﾄ'
, 'ﾅ', 'ﾆ', 'ﾇ', 'ﾈ', 'ﾉ'
, 'ﾊ', 'ﾋ', 'ﾌ', 'ﾍ', 'ﾎ'
, 'ﾏ', 'ﾐ', 'ﾑ', 'ﾒ', 'ﾓ'
, 'ﾔ', 'ﾕ', 'ﾖ'
, 'ﾗ', 'ﾘ', 'ﾙ', 'ﾚ', 'ﾛ'
, 'ﾜ', 'ｦ', 'ﾝ')";
                    break;

            }
        }

        // 並び順追加
        $sql .= " ORDER BY ";
        if (empty($criteria) ||
            $criteria["hidEmployeeKubun"] === "" || $criteria["hidEmployeeKubun"] == "99" ||
            $criteria["hidEmployeeKana"] === "" || $criteria["hidEmployeeKana"] == "99"
        ) {
            $sql .= " CASE WHEN [M_社員].[店舗CD] = :tenpoCode_32 THEN 0 ELSE 1 END,";
            $parameterInfoList->addStrValue('tenpoCode_32', $tenpoCode);
            $useOrderAll = true;
        }
        if ($criteria["hidEmployeeOrder"] === "2") {
            $sql .= " [M_社員].[表示用社員CD], [M_社員].[ｶﾅ氏名]";
        } else {
            $sql .= " [M_社員].[ｶﾅ氏名], [M_社員].[表示用社員CD]";
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * タイムレコーダー表示用勤怠データ取得
     *
     * memo:ASP FROM cfGetJugyouinMaster_Search()
     *
     * @param string $kigyoCode    企業CD
     * @param string $tenpoCode    店舗CD
     * @param string $employeeCode 社員CD
     * @param string $targetDate   対象日
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function selectTimeRecorderDisplayData(string $kigyoCode, string $tenpoCode, string $employeeCode, string $targetDate): array
    {
        // SQL構築
        $sql = " SELECT ";
        $sql .= " 	 M_社員.社員CD ";
        $sql .= "     ,M_社員.氏名 ";
        $sql .= "     ,TMP_店舗別勤怠基本_ログオン店舗.休憩ﾎﾞﾀﾝ表示区分 AS 休憩ﾎﾞﾀﾝ表示区分 ";
        $sql .= "     ,TMP_店舗別勤怠基本.出勤時間まるめ分 AS 出勤時間まるめ分 ";
        $sql .= "     ,TMP_店舗別勤怠基本.休憩時間まるめ分 AS 休憩時間まるめ分 ";
        $sql .= "     ,TMP_店舗別勤怠基本.退勤時間まるめ分 AS 退勤時間まるめ分 ";
        $sql .= "     ,CASE WHEN TMP_店舗別勤怠基本.応援時間まるめ適用区分 = 2 AND (CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.勤怠応援区分 ELSE TMP_店舗別勤怠基本.勤怠応援区分PA END ) = 1 THEN TMP_店舗別勤怠基本.休憩時間まるめ分 ELSE TMP_店舗別勤怠基本.出勤時間まるめ分 END AS 応援開始時間まるめ分 ";
        $sql .= "     ,CASE WHEN TMP_店舗別勤怠基本.応援時間まるめ適用区分 = 2 AND (CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.勤怠応援区分 ELSE TMP_店舗別勤怠基本.勤怠応援区分PA END ) = 1 THEN TMP_店舗別勤怠基本.休憩時間まるめ分 ELSE TMP_店舗別勤怠基本.退勤時間まるめ分 END AS 応援終了時間まるめ分 ";
        // 応援先の部署移動使用モードを取得する
        $sql .= "     ,ISNULL(VM_ﾀｲﾑﾚｺｰﾀﾞｰ . 部署移動区分, 1) AS 部署移動区分 ";
        $sql .= "     ,RIGHT(ISNULL(B_勤怠実績F.打刻出勤時間, ''),5) AS 出勤時間 ";
        $sql .= "     ,RIGHT(ISNULL(B_勤怠実績F.打刻退勤時間, ''),5) AS 退勤時間 ";
        $sql .= "     ,'' AS 入店時間 ";
        $sql .= "     ,'' AS 退店時間 ";
        $sql .= "     ,RIGHT(ISNULL(B_勤怠実績F.打刻休憩1開始時間, ''),5) AS 休憩1開始 ";
        $sql .= "     ,RIGHT(ISNULL(B_勤怠実績F.打刻休憩1終了時間, ''),5) AS 休憩1終了 ";
        $sql .= "     ,RIGHT(ISNULL(B_勤怠実績F.打刻休憩2開始時間, ''),5) AS 休憩2開始 ";
        $sql .= "     ,RIGHT(ISNULL(B_勤怠実績F.打刻休憩2終了時間, ''),5) AS 休憩2終了 ";
        $sql .= "     ,RIGHT(ISNULL(B_勤怠実績F.打刻休憩3開始時間, ''),5) AS 休憩3開始 ";
        $sql .= "     ,RIGHT(ISNULL(B_勤怠実績F.打刻休憩3終了時間, ''),5) AS 休憩3終了 ";
        // ｶｳﾝﾄは応援先を見るか判定する（店舗CDで判定）
        $sql .= "     ,CASE WHEN B_勤怠実績F.店舗CD = :tenpoCode_5 THEN ISNULL(B_勤怠実績F.ｶｳﾝﾄ1, 0) + ISNULL(B_応援実績F.応援ｶｳﾝﾄ1, 0) ELSE ISNULL(B_応援実績F.応援ｶｳﾝﾄ1, 0) END AS ｶｳﾝﾄ1 ";
        $sql .= "     ,CASE WHEN B_勤怠実績F.店舗CD = :tenpoCode_6 THEN ISNULL(B_勤怠実績F.ｶｳﾝﾄ2, 0) + ISNULL(B_応援実績F.応援ｶｳﾝﾄ2, 0) ELSE ISNULL(B_応援実績F.応援ｶｳﾝﾄ2, 0) END AS ｶｳﾝﾄ2 ";
        $sql .= "     ,CASE WHEN B_勤怠実績F.店舗CD = :tenpoCode_7 THEN ISNULL(B_勤怠実績F.ｶｳﾝﾄ3, 0) + ISNULL(B_応援実績F.応援ｶｳﾝﾄ3, 0) ELSE ISNULL(B_応援実績F.応援ｶｳﾝﾄ3, 0) END AS ｶｳﾝﾄ3 ";
        $sql .= "     ,CASE WHEN ISNULL(B_勤怠実績F.打刻出勤時間, '') <> '' OR ISNULL(B_勤怠実績F.出勤時間, '') <> '' THEN 1  ";
        $sql .= "           ELSE 0 END AS 出勤ﾌﾗｸﾞ ";
        $sql .= "     ,CASE WHEN ISNULL(B_勤怠実績F.打刻退勤時間, '') <> '' OR ISNULL(B_勤怠実績F.退勤時間, '') <> '' THEN 1  ";
        $sql .= "           ELSE 0 END AS 退勤ﾌﾗｸﾞ ";
        $sql .= "     ,CASE WHEN ISNULL(B_勤怠実績F.打刻休憩1開始時間, '') <> '' OR ISNULL(B_勤怠実績F.休憩1開始時間, '') <> '' THEN 1  ";
        $sql .= "           ELSE 0 END AS 休憩1開始時間ﾌﾗｸﾞ ";
        $sql .= "     ,CASE WHEN ISNULL(B_勤怠実績F.打刻休憩1終了時間, '') <> '' OR ISNULL(B_勤怠実績F.休憩1終了時間, '') <> '' THEN 1  ";
        $sql .= "           ELSE 0 END AS 休憩1終了時間ﾌﾗｸﾞ ";
        $sql .= "     ,CASE WHEN ISNULL(B_勤怠実績F.打刻休憩2開始時間, '') <> '' OR ISNULL(B_勤怠実績F.休憩2開始時間, '') <> '' THEN 1  ";
        $sql .= "           ELSE 0 END AS 休憩2開始時間ﾌﾗｸﾞ ";
        $sql .= "     ,CASE WHEN ISNULL(B_勤怠実績F.打刻休憩2終了時間, '') <> '' OR ISNULL(B_勤怠実績F.休憩2終了時間, '') <> '' THEN 1  ";
        $sql .= "           ELSE 0 END AS 休憩2終了時間ﾌﾗｸﾞ ";
        $sql .= "     ,CASE WHEN ISNULL(B_勤怠実績F.打刻休憩3開始時間, '') <> '' OR ISNULL(B_勤怠実績F.休憩3開始時間, '') <> '' THEN 1  ";
        $sql .= "           ELSE 0 END AS 休憩3開始時間ﾌﾗｸﾞ ";
        $sql .= "     ,CASE WHEN ISNULL(B_勤怠実績F.打刻休憩3終了時間, '') <> '' OR ISNULL(B_勤怠実績F.休憩3終了時間, '') <> '' THEN 1  ";
        $sql .= "           ELSE 0 END AS 休憩3終了時間ﾌﾗｸﾞ ";
        $sql .= " FROM ( ";
        $sql .= " 		SELECT ";
        $sql .= " 			DISTINCT M_社員.* ";
        $sql .= "         FROM [M_社員] AS M_社員 WITH(NOLOCK)  ";
        $sql .= "         LEFT JOIN (";
        $sql .= $this->getSelectedOuenTenpoSubQuery("prefix", "1");
        $sql .= "         ) AS 従業員別応援先店舗  ";
        $sql .= "         ON  ";
        $sql .= "         	M_社員.企業CD = 従業員別応援先店舗.企業CD ";
        $sql .= "         AND M_社員.社員CD = 従業員別応援先店舗.社員CD ";
        $sql .= "         WHERE ";
        $sql .= "         	M_社員.企業CD = :kigyoCode_1 ";
        $sql .= "         AND M_社員.社員CD = :employeeCode_1 ";
        $sql .= " 	    AND ( ";
        $sql .= "               CASE WHEN M_社員.新店舗開始日 > :targetDate_4 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = :tenpoCode_4 ";
        $sql .= " 	            OR  (    M_社員.応援区分 = 1 ";
        $sql .= " 	                AND :tenpoCode_1 IN (ISNULL(従業員別応援先店舗.応援先店舗CD, :tenpoCode_2)) ";
        $sql .= " 	            ) ";
        $sql .= " 	        ) ";
        $sql .= "        ) M_社員 ";
        $sql .= " INNER JOIN TMP_店舗別勤怠基本 AS TMP_店舗別勤怠基本 WITH(NOLOCK)  ";
        $sql .= " ON  ";
        $sql .= "     TMP_店舗別勤怠基本.企業CD = M_社員.企業CD ";
        $sql .= " AND CASE WHEN M_社員.新店舗開始日 > :targetDate_3 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = TMP_店舗別勤怠基本.店舗CD ";
        $sql .= " INNER JOIN TMP_店舗別勤怠基本 AS TMP_店舗別勤怠基本_ログオン店舗 WITH(NOLOCK)  ";
        $sql .= " ON  ";
        $sql .= "     TMP_店舗別勤怠基本_ログオン店舗.企業CD = :kigyoCode_4 ";
        $sql .= " AND TMP_店舗別勤怠基本_ログオン店舗.店舗CD = :tenpoCode_8 ";
        $sql .= " LEFT JOIN [VM_ﾀｲﾑﾚｺｰﾀﾞｰ] AS VM_ﾀｲﾑﾚｺｰﾀﾞｰ WITH(NOLOCK) ";
        $sql .= " ON ";
        $sql .= " TMP_店舗別勤怠基本_ログオン店舗.企業CD = VM_ﾀｲﾑﾚｺｰﾀﾞｰ.企業CD ";
        $sql .= " AND TMP_店舗別勤怠基本_ログオン店舗.店舗CD = VM_ﾀｲﾑﾚｺｰﾀﾞｰ.店舗CD ";
        $sql .= " LEFT JOIN ( ";
        $sql .= " 		SELECT ";
        $sql .= " 			B_勤怠実績F.* ";
        $sql .= "         FROM B_勤怠実績F ";
        $sql .= "         WHERE ";
        $sql .= "         	  B_勤怠実績F.企業CD = :kigyoCode_2 ";
        $sql .= "         AND B_勤怠実績F.年月日 = :targetDate_1 ";
        $sql .= "         AND B_勤怠実績F.社員CD = :employeeCode_2 ";
        $sql .= " ) B_勤怠実績F ";
        $sql .= " ON ";
        $sql .= " 	M_社員.企業CD = B_勤怠実績F.企業CD ";
        $sql .= " AND M_社員.社員CD = B_勤怠実績F.社員CD ";
        $sql .= " LEFT JOIN ( ";
        $sql .= " 		SELECT ";
        $sql .= " 			 B_応援実績F.企業CD ";
        $sql .= " 			,B_応援実績F.社員CD ";
        $sql .= " 			,B_応援実績F.店舗CD ";
        $sql .= " 			,SUM(ISNULL(B_応援実績F.ｶｳﾝﾄ1, 0)) AS 応援ｶｳﾝﾄ1 ";
        $sql .= " 			,SUM(ISNULL(B_応援実績F.ｶｳﾝﾄ2, 0)) AS 応援ｶｳﾝﾄ2 ";
        $sql .= " 			,SUM(ISNULL(B_応援実績F.ｶｳﾝﾄ3, 0)) AS 応援ｶｳﾝﾄ3 ";
        $sql .= "         FROM B_応援実績F ";
        $sql .= "         WHERE ";
        $sql .= "         	  B_応援実績F.企業CD = :kigyoCode_3 ";
        $sql .= "         AND B_応援実績F.店舗CD = :tenpoCode_3 ";
        $sql .= "         AND B_応援実績F.年月日 = :targetDate_2 ";
        $sql .= "         AND B_応援実績F.社員CD = :employeeCode_3 ";
        $sql .= " 		GROUP BY  ";
        $sql .= " 			 B_応援実績F.企業CD ";
        $sql .= " 			,B_応援実績F.社員CD ";
        $sql .= " 			,B_応援実績F.店舗CD ";
        $sql .= " ) B_応援実績F ";
        $sql .= " ON ";
        $sql .= " 	M_社員.企業CD = B_応援実績F.企業CD ";
        $sql .= " AND M_社員.社員CD = B_応援実績F.社員CD ";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix", $kigyoCode, $targetDate, $employeeCode, "1");
        $stmt->bindStrValue('kigyoCode_1', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_2', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_3', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_4', $kigyoCode);
        $stmt->bindStrValue('tenpoCode_1', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_2', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_3', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_4', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_5', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_6', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_7', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_8', $tenpoCode);
        $stmt->bindStrValue('employeeCode_1', $employeeCode);
        $stmt->bindStrValue('employeeCode_2', $employeeCode);
        $stmt->bindStrValue('employeeCode_3', $employeeCode);
        $stmt->bindStrValue('targetDate_1', $targetDate);
        $stmt->bindStrValue('targetDate_2', $targetDate);
        $stmt->bindStrValue('targetDate_3', $targetDate);
        $stmt->bindStrValue('targetDate_4', $targetDate);

        //SQL実行
        $employeeData = $stmt->selectFirstRow();

        // 返却用データ整形
        $returnData["employeeCode"] = $employeeData["社員CD"];
        $returnData["employeeName"] = $employeeData["氏名"];
        $returnData["roundIn"] = $employeeData["出勤時間まるめ分"];
        $returnData["roundRest"] = $employeeData["休憩時間まるめ分"];
        $returnData["roundOut"] = $employeeData["退勤時間まるめ分"];
        $returnData["roundStoreIn"] = $employeeData["応援開始時間まるめ分"];
        $returnData["roundStoreOut"] = $employeeData["応援終了時間まるめ分"];
        $returnData["bushoUseMode"] = $employeeData["部署移動区分"];
        $returnData["timeIn"] = $employeeData["出勤時間"];
        $returnData["timeOut"] = $employeeData["退勤時間"];
        $returnData["timeStoreIn"] = $employeeData["入店時間"];
        $returnData["timeStoreOut"] = $employeeData["退店時間"];
        $returnData["timeRest1Start"] = $employeeData["休憩1開始"];
        $returnData["timeRest1End"] = $employeeData["休憩1終了"];
        $returnData["timeRest2Start"] = $employeeData["休憩2開始"];
        $returnData["timeRest2End"] = $employeeData["休憩2終了"];
        $returnData["timeRest3Start"] = $employeeData["休憩3開始"];
        $returnData["timeRest3End"] = $employeeData["休憩3終了"];
        $returnData["count1"] = $employeeData["ｶｳﾝﾄ1"] === "0" ? "" : $employeeData["ｶｳﾝﾄ1"];
        $returnData["count2"] = $employeeData["ｶｳﾝﾄ2"] === "0" ? "" : $employeeData["ｶｳﾝﾄ2"];
        $returnData["count3"] = $employeeData["ｶｳﾝﾄ3"] === "0" ? "" : $employeeData["ｶｳﾝﾄ3"];

        // 休憩時間（ボタン表示用）
        if ($returnData["timeRest3End"] !== "") {
            $returnData["timeRestStart"] = $returnData["timeRest3Start"];
            $returnData["timeRestEnd"] = $returnData["timeRest3End"];
        } elseif ($returnData["timeRest2End"] !== "") {
            if ($returnData["timeRest3Start"] !== "") {
                $returnData["timeRestStart"] = $returnData["timeRest3Start"];
                $returnData["timeRestEnd"] = "";
            } else {
                $returnData["timeRestStart"] = $returnData["timeRest2Start"];
                $returnData["timeRestEnd"] = $returnData["timeRest2End"];
            }
        } elseif ($returnData["timeRest1End"] !== "") {
            if ($returnData["timeRest3Start"] !== "") {
                $returnData["timeRestStart"] = $returnData["timeRest3Start"];
                $returnData["timeRestEnd"] = "";
            } elseif ($returnData["timeRest2Start"] !== "") {
                $returnData["timeRestStart"] = $returnData["timeRest2Start"];
                $returnData["timeRestEnd"] = "";
            } else {
                $returnData["timeRestStart"] = $returnData["timeRest1Start"];
                $returnData["timeRestEnd"] = $returnData["timeRest1End"];
            }
        } else {
            if ($returnData["timeRest3Start"] !== "") {
                $returnData["timeRestStart"] = $returnData["timeRest3Start"];
                $returnData["timeRestEnd"] = "";
            } elseif ($returnData["timeRest2Start"] !== "") {
                $returnData["timeRestStart"] = $returnData["timeRest2Start"];
                $returnData["timeRestEnd"] = "";
            } else {
                $returnData["timeRestStart"] = $returnData["timeRest1Start"];
                $returnData["timeRestEnd"] = "";
            }
        }

        // SQL構築
        $sql = <<<SQL
SELECT
     M_社員.社員CD
    ,ISNULL(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 ,'') AS 年月日
    ,ISNULL(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻日時 ,'') AS 打刻日時
    ,ISNULL(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻区分 ,0) AS 打刻区分
    ,ISNULL(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.まるめ時刻 ,'') AS まるめ時刻
    ,ISNULL(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.修正時間 ,'') AS 修正時間
    ,ISNULL(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.カウント数 ,0) AS ｶｳﾝﾄ数
    ,SUBSTRING(ISNULL(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻日時 ,''),12,5) AS 打刻時刻
    ,ISNULL(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.入力店舗CD ,0) AS 入力店舗CD
    ,ISNULL(ISNULL(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.入力部署CD ,M_部署_社員.部署CD), M_社員.部署CD) AS 入力部署CD
    ,ISNULL(ISNULL(M_部署.部署名称 ,M_部署_社員.部署名称), '部署不明') AS 部署名称
    ,ISNULL(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.処理ステータス ,0) AS 処理ｽﾃｰﾀｽ
    ,B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.入力部署CD AS 部署CD_TRF --調査ログ用
    ,M_部署_社員.部署CD AS 部署CD_部署 --調査ログ用
    ,M_社員.部署CD AS 部署CD_社員 --調査ログ用
FROM [M_社員] WITH(NOLOCK)
LEFT JOIN (
    SELECT
        *
    FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
    WHERE
        企業CD = :kigyoCode_1
    AND 年月日 = :targetDate_1
) B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
ON
    M_社員.企業CD = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD
AND M_社員.社員CD = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD
LEFT JOIN [M_部署] WITH(NOLOCK)
ON
    B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.入力部署CD = M_部署.部署CD
AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = M_部署.企業CD
LEFT JOIN [M_部署] AS M_部署_社員 WITH(NOLOCK)
ON
    M_部署_社員.企業CD = M_社員.企業CD
AND M_部署_社員.部署CD = CASE WHEN M_社員.新店舗開始日 > :targetDate_2 THEN M_社員.部署CD ELSE M_社員.新部署CD END
WHERE
    M_社員.企業CD = :kigyoCode_2
AND M_社員.社員CD = :employeeCode
ORDER BY
    B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻日時 DESC

SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_1', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_2', $kigyoCode);
        $stmt->bindStrValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate_1', $targetDate);
        $stmt->bindStrValue('targetDate_2', $targetDate);

        //SQL実行
        $timeRecorderDataList = $stmt->selectArrayData();

        $this->logger->info('TimeRecorderDao->selectTimeRecorderDisplayData：help10715：部署CD(BﾀｲﾑﾚｺｰﾀﾞｰF2018, M_部署, M_社員) '
            . '[企業CD:' . $kigyoCode . ', 社員CD:' . $employeeCode . '] '
            . $timeRecorderDataList[0]["部署CD_TRF"] . ', '
            . $timeRecorderDataList[0]["部署CD_部署"] . ', '
            . $timeRecorderDataList[0]["部署CD_社員"]);

        // 部署情報
        $returnData["bushoCode"] = $timeRecorderDataList[0]["入力部署CD"];
        $returnData["bushoName"] = $timeRecorderDataList[0]["部署名称"];
        $returnData["bushoTime"] = "";

        $storeInFlg = false;
        foreach ($timeRecorderDataList as $key => $timeRecorderData) {
            if ($timeRecorderData["入力店舗CD"] !== $tenpoCode) {
                // 直近のデータが他店舗の場合、入店・退店はリセットされる
                break;
            }

            // 入店・退店のセット
            if ($timeRecorderData["打刻区分"] === DakokuKubun::STORE_OUT
                && $returnData["timeOut"] === ""
                && $storeInFlg === false
                && $timeRecorderData["処理ｽﾃｰﾀｽ"] !== "1"
            ) {
                $returnData["timeStoreOut"] = $timeRecorderData["打刻時刻"];
            }
            if ($timeRecorderData["打刻区分"] === DakokuKubun::STORE_IN
                && $returnData["timeStoreIn"] === ""
                && $timeRecorderData["処理ｽﾃｰﾀｽ"] !== "1"
            ) {
                $returnData["timeStoreIn"] = $timeRecorderData["打刻時刻"];
                $returnData["timeStoreInCheck"] = substr($timeRecorderData["打刻日時"], 0, 10) . " " . $timeRecorderData["まるめ時刻"];
                $storeInFlg = true;
            }

            // 部署移動打刻時刻
            if ($timeRecorderData["打刻区分"] === DakokuKubun::BUSHO) {
                if (!array_key_exists("bushoTime", $returnData) || $returnData["bushoTime"] === "") {
                    $returnData["bushoTime"] = $timeRecorderData["打刻時刻"];
                }
            }
        }

        // 入店時間・退店時間両方とも入力されている場合
        if ($returnData["timeStoreIn"] !== "" && $returnData["timeStoreOut"] !== "") {
            $returnData["timeStoreIn"] = "";
            $returnData["timeStoreOut"] = "";
            $returnData["timeStoreInCheck"] = "";
        }

        // 休憩開始・終了ﾌﾗｸﾞセット
        $enableRestStartFlg = true;
        if ($employeeData["休憩3開始時間ﾌﾗｸﾞ"] === "1" || $employeeData["休憩3終了時間ﾌﾗｸﾞ"] === "1") {
            $enableRestStartFlg = false;
        }
        $enableRestEndFlg = true;
        if ($employeeData["休憩3終了時間ﾌﾗｸﾞ"] === "1") {
            $enableRestEndFlg = false;
        }
        $existRestEndFlg = true;
        if ($employeeData["休憩1開始時間ﾌﾗｸﾞ"] === "0" && $employeeData["休憩2開始時間ﾌﾗｸﾞ"] === "0" && $employeeData["休憩3開始時間ﾌﾗｸﾞ"] === "0" &&
            $employeeData["休憩1終了時間ﾌﾗｸﾞ"] === "0" && $employeeData["休憩2終了時間ﾌﾗｸﾞ"] === "0" && $employeeData["休憩3終了時間ﾌﾗｸﾞ"] === "0"
        ) {
            $existRestEndFlg = false;
        }

        // 打刻状況に応じてボタン色の情報を追加
        // 色を変えるボタンのみ"not-recommend"を追加する
        $returnData["buttonInColor"] = "not-recommend";
        $returnData["buttonOutColor"] = "not-recommend";
        $returnData["buttonStoreInColor"] = "not-recommend";
        $returnData["buttonStoreOutColor"] = "not-recommend";
        $returnData["buttonRestStartColor"] = "not-recommend";
        $returnData["buttonRestEndColor"] = "not-recommend";
        $returnData["buttonRestMinuteColor"] = "not-recommend";
        if (count($timeRecorderDataList) > 0 && $timeRecorderDataList[0]["打刻区分"] !== "0") {
            foreach ($timeRecorderDataList as $timeRecorderData) {
                if ($timeRecorderData["打刻区分"] === DakokuKubun::COUNT1 ||
                    $timeRecorderData["打刻区分"] === DakokuKubun::COUNT2 ||
                    $timeRecorderData["打刻区分"] === DakokuKubun::COUNT3 ||
                    $timeRecorderData["打刻区分"] === DakokuKubun::BUSHO
                ) {
                    // カウント・部署移動打刻はスキップ
                    continue;
                }

                if ($timeRecorderData["打刻区分"] === DakokuKubun::IN ||
                    $timeRecorderData["打刻区分"] === DakokuKubun::STORE_IN
                ) {
                    // 直近の打刻が出勤or入店：「入店」「休憩終了」の色変え
                    $returnData["buttonInColor"] = "";
                    $returnData["buttonOutColor"] = "";
                    $returnData["buttonStoreOutColor"] = "";
                    $returnData["buttonRestStartColor"] = "";
                    $returnData["buttonRestMinuteColor"] = "";
                    $returnData["buttonCountColor"] = "";

                } else if ($timeRecorderData["打刻区分"] === DakokuKubun::REST_START) {
                    // 直近の打刻が休憩開始：「休憩終了以外」の色変え
                    $returnData["buttonRestEndColor"] = "";

                } else if ($timeRecorderData["打刻区分"] === DakokuKubun::STORE_OUT) {
                    // 直近の打刻が退店：「入店以外」の色変え
                    $returnData["buttonStoreInColor"] = "";
                }

                // 最新打刻のみで判断のため一回で中断
                break;
            }
        } else {
            //その日の打刻がまだ無い：「出勤以外」の色変え
            $returnData["buttonInColor"] = "";
        }

        // ボタン制御
        $returnData["buttonIn"] = "";
        $returnData["buttonOut"] = "";
        $returnData["buttonStoreIn"] = "";
        $returnData["buttonStoreOut"] = "";
        $returnData["buttonRestStart"] = "";
        $returnData["buttonRestEnd"] = "";
        $returnData["buttonRestMinute"] = "";
        $returnData["buttonBusho"] = "";
        if ($employeeData["出勤ﾌﾗｸﾞ"] === "1" || $employeeData["退勤ﾌﾗｸﾞ"] === "1" || $existRestEndFlg) {
            $returnData["buttonIn"] = "disabled-button";
            $returnData["buttonInColor"] = "";
        }
        if ($employeeData["退勤ﾌﾗｸﾞ"] === "1") {
            $returnData["buttonOut"] = "disabled-button";
            $returnData["buttonOutColor"] = "";
        }
        if ($employeeData["退勤ﾌﾗｸﾞ"] === "1" || !$enableRestStartFlg || !$enableRestEndFlg) {
            $returnData["buttonStoreIn"] = "disabled-button";
            $returnData["buttonStoreInColor"] = "";
        }
        if ($employeeData["退勤ﾌﾗｸﾞ"] === "1") {
            $returnData["buttonStoreOut"] = "disabled-button";
            $returnData["buttonStoreOutColor"] = "";
        }
        if ($employeeData["退勤ﾌﾗｸﾞ"] === "1" || !$enableRestStartFlg || $employeeData["休憩ﾎﾞﾀﾝ表示区分"] === "2") {
            $returnData["buttonRestStart"] = "disabled-button";
            $returnData["buttonRestStartColor"] = "";
        }
        if ($employeeData["退勤ﾌﾗｸﾞ"] === "1" || !$enableRestEndFlg || $employeeData["休憩ﾎﾞﾀﾝ表示区分"] === "2") {
            $returnData["buttonRestEnd"] = "disabled-button";
            $returnData["buttonRestEndColor"] = "";
        }
        if ($employeeData["退勤ﾌﾗｸﾞ"] === "1" || !$enableRestStartFlg) {
            $returnData["buttonRestMinute"] = "disabled-button";
            $returnData["buttonRestMinuteColor"] = "";
        }
        if ($employeeData["退勤ﾌﾗｸﾞ"] === "1") {
            $returnData["buttonBusho"] = "disabled-button";
            $returnData["buttonBushoColor"] = "";
        }

        // SQL構築
        $sql = <<<SQL
 SELECT TOP 5
  [店舗CD] AS tenpoCode
 ,[店舗名称] AS tenpoName
 ,CASE WHEN [ｶｳﾝﾄ1名称] = ''
       THEN 'ｶｳﾝﾄ1'
       ELSE [ｶｳﾝﾄ1名称] END AS nameOfCount_1
 ,CASE WHEN [ｶｳﾝﾄ2名称] = ''
       THEN 'ｶｳﾝﾄ2'
       ELSE [ｶｳﾝﾄ2名称] END AS nameOfCount_2
 ,CASE WHEN [ｶｳﾝﾄ3名称] = ''
       THEN 'ｶｳﾝﾄ3'
       ELSE [ｶｳﾝﾄ3名称] END AS nameOfCount_3
 ,SUM([ｶｳﾝﾄ1]) AS count_1
 ,SUM([ｶｳﾝﾄ2]) AS count_2
 ,SUM([ｶｳﾝﾄ3]) AS count_3
   FROM
 (
 SELECT
  [B_勤怠実績F].[企業CD]
 ,[B_勤怠実績F].[社員CD]
 ,[B_勤怠実績F].[年月日]
 ,[B_勤怠実績F].[店舗CD]
 ,[M_店舗].[店舗名称]
 ,[TMP_店舗別勤怠基本].[ｶｳﾝﾄ1名称]
 ,[TMP_店舗別勤怠基本].[ｶｳﾝﾄ2名称]
 ,[TMP_店舗別勤怠基本].[ｶｳﾝﾄ3名称]
 ,[B_勤怠実績F].[ｶｳﾝﾄ1]
 ,[B_勤怠実績F].[ｶｳﾝﾄ2]
 ,[B_勤怠実績F].[ｶｳﾝﾄ3]
   FROM B_勤怠実績F WITH(NOLOCK)
   LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
          ON TMP_店舗別勤怠基本.企業CD = B_勤怠実績F.企業CD
         AND TMP_店舗別勤怠基本.店舗CD = B_勤怠実績F.店舗CD
   LEFT JOIN M_店舗 WITH(NOLOCK)
          ON M_店舗.企業CD = B_勤怠実績F.企業CD
         AND M_店舗.店舗CD = B_勤怠実績F.店舗CD
  WHERE B_勤怠実績F.企業CD  = :kigyoCode_1
    AND B_勤怠実績F.店舗CD != :workBrcCode_1
    AND B_勤怠実績F.社員CD  = :employeeCode_1
    AND B_勤怠実績F.年月日  = :targetDate_1
    AND (
        ｶｳﾝﾄ1 > 0
     OR ｶｳﾝﾄ2 > 0
     OR ｶｳﾝﾄ3 > 0
        )
  UNION ALL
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
  WHERE B_応援実績F.企業CD  = :kigyoCode_2
    AND B_応援実績F.店舗CD != :workBrcCode_2
    AND B_応援実績F.社員CD  = :employeeCode_2
    AND B_応援実績F.年月日  = :targetDate_2
    AND (
        ｶｳﾝﾄ1 > 0
     OR ｶｳﾝﾄ2 > 0
     OR ｶｳﾝﾄ3 > 0
        )
 ) AS カウント実績
  GROUP BY 店舗CD
          ,店舗名称
          ,ｶｳﾝﾄ1名称
          ,ｶｳﾝﾄ2名称
          ,ｶｳﾝﾄ3名称
  ORDER BY tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('workBrcCode_1', $tenpoCode);
        $stmt->bindIntValue('workBrcCode_2', $tenpoCode);
        $stmt->bindIntValue('employeeCode_1', $employeeCode);
        $stmt->bindIntValue('employeeCode_2', $employeeCode);
        $stmt->bindStrValue('targetDate_1', $targetDate);
        $stmt->bindStrValue('targetDate_2', $targetDate);

        //SQL実行
        $returnData["countDetail"] = $stmt->selectArrayData();
        $returnData["existsCountDetail"] = $returnData["countDetail"] ? 1 : 0;

        //SQL実行
        return $returnData;
    }

    /**
     * 従業員の存在判定
     *
     * @param string $kigyoCode    企業CD
     * @param string $tenpoCode    店舗CD
     * @param string $employeeCode 社員CD
     * @param string $targetDate   年月日
     * @return bool
     * @throws AspitDatabaseException
     */
    public function isExistEmployee(string $kigyoCode, string $tenpoCode, string $employeeCode, string $targetDate)
    {
        $sql = " SELECT ";
        $sql .= "     TOP(1)* ";
        $sql .= " FROM [M_社員] AS M_社員 WITH(NOLOCK)  ";
        $sql .= " INNER JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本 WITH(NOLOCK)  ";
        $sql .= " ON ";
        $sql .= "     M_社員.企業CD = TMP_店舗別勤怠基本.企業CD ";
        $sql .= " AND CASE WHEN M_社員.新店舗開始日 > :targetDate_5 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = TMP_店舗別勤怠基本.店舗CD ";
        $sql .= " LEFT JOIN ( ";
        $sql .= $this->getSelectedOuenTenpoSubQuery("prefix", "1");
        $sql .= " ) AS 従業員別応援先店舗 ";
        $sql .= " ON ";
        $sql .= "     M_社員.企業CD = 従業員別応援先店舗.企業CD ";
        $sql .= " AND M_社員.社員CD = 従業員別応援先店舗.社員CD ";
        $sql .= " WHERE ";
        $sql .= "     M_社員.企業CD = :kigyoCode ";
        $sql .= " AND M_社員.社員CD = :employeeCode ";
        $sql .= " AND DATEADD(DAY , -1 * TMP_店舗別勤怠基本.入社前猶予期間 ,CONVERT(DATETIME ,M_社員.入社年月日 ,120)) <= CONVERT(DATETIME, :targetDate_1 ,120) ";
        $sql .= " AND (   ";
        $sql .= "         CASE WHEN (ISNULL(M_社員.退社年月日, '') = '' OR M_社員.退社年月日 = '9999/99/99') THEN CONVERT(DATETIME, :targetDate_2 ,120) ";
        $sql .= "         ELSE DATEADD(DAY ,TMP_店舗別勤怠基本.退社後猶予期間 ,CONVERT(DATETIME ,M_社員.退社年月日 ,120))  ";
        $sql .= "         END >= CONVERT(DATETIME, :targetDate_3 ,120) ";
        $sql .= "     ) ";
        $sql .= " AND ( ";
        $sql .= "         CASE WHEN M_社員.新店舗開始日 > :targetDate_4 ";
        $sql .= "              THEN M_社員.店舗CD ";
        $sql .= "              ELSE M_社員.新店舗CD ";
        $sql .= "         END = :tenpoCode_1 ";
        $sql .= "     OR  ( ";
        $sql .= "             M_社員.応援区分 = 1 ";
        $sql .= " 	    AND :tenpoCode_2 IN (ISNULL(従業員別応援先店舗.応援先店舗CD, :tenpoCode_3)) ";
        $sql .= "         ) ";
        $sql .= "     ) ";

        $stmt = $this->prepare($sql);
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix", $kigyoCode, $targetDate, $employeeCode, "1");
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('targetDate_1', $targetDate);
        $stmt->bindStrValue('targetDate_2', $targetDate);
        $stmt->bindStrValue('targetDate_3', $targetDate);
        $stmt->bindStrValue('targetDate_4', $targetDate);
        $stmt->bindStrValue('targetDate_5', $targetDate);
        $stmt->bindStrValue('tenpoCode_1', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_2', $tenpoCode);
        $stmt->bindStrValue('tenpoCode_3', $tenpoCode);

        return $stmt->selectExistData();
    }

    /**
     * 出勤時刻まるめによるの本日取得処理
     * memo:ASP FROM cfGetMarumeDay
     *
     * @param string $roundTime        まるめ時刻
     * @param string $dakokuKubun      打刻区分
     * @param array  $kintaiMasterData 勤怠マスタデータ
     * @return false|mixed|string
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function getRoundDay(string $roundTime, string $dakokuKubun, array $kintaiMasterData)
    {
        $serverDate = self::getServerDate();

        // 比較時刻調整
        $compareTime = substr($serverDate, 11, 5);

        if ($roundTime === "") {
            if ($dakokuKubun !== "") {
                switch ($dakokuKubun) {
                    case(DakokuKubun::IN):
                    case(DakokuKubun::STORE_IN):
                    case(DakokuKubun::REST_END):
                        //切上処理
                        $roundTime = parent::getRoundTime($compareTime, $kintaiMasterData["出勤時間まるめ分"], "0");
                        break;
                    case(DakokuKubun::OUT):
                    case(DakokuKubun::STORE_OUT):
                    case(DakokuKubun::REST_START):
                    case(DakokuKubun::REST_MINUTE):
                        //切り捨て処理
                        $roundTime = parent::getRoundTime($compareTime, $kintaiMasterData["出勤時間まるめ分"], "1");
                        break;
                }
            } else {
                //切上処理
                $roundTime = parent::getRoundTime($compareTime, $kintaiMasterData["出勤時間まるめ分"], "0");
            }
        }

        if ($compareTime > $roundTime) {
            $tmpHour = substr("00" . (string)((int)(substr($roundTime, 0, 2)) + 24), -2);
            $tmpMinute = substr($roundTime, -2);
            $compareRoundTime = $tmpHour . ":" . $tmpMinute;
        } else {
            $compareRoundTime = $roundTime;
        }

        if ($compareTime > $kintaiMasterData["日付切替時刻"]) {
            $tmpHour = substr("00" . (string)((int)(substr($kintaiMasterData["日付切替時刻"], 0, 2)) + 24), -2);
            $tmpMinute = substr($kintaiMasterData["日付切替時刻"], -2);
            $compareSwitchTime = $tmpHour . ":" . $tmpMinute;
        } else {
            $compareSwitchTime = $kintaiMasterData["日付切替時刻"];
        }

        $returnDate = $kintaiMasterData["本日日付"];
        if ($compareTime < $compareSwitchTime && $compareSwitchTime <= $compareRoundTime) {
            // 打刻時刻＜日付切替時刻＜＝まるめ時刻の場合のみ
            $returnDate = date("Y/m/d", strtotime($kintaiMasterData["本日日付"] . " 1 day"));
        }

        return $returnDate;
    }

    /**
     * 表示用社員CDから社員CDを取得する
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 表示用社員CD
     * @return string
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function selectRealEmployeeCode(string $kigyoCode, string $employeeCode)
    {
        $sql = <<<SQL
SELECT
    M_社員.社員CD
FROM M_社員 WITH(NOLOCK)
WHERE
    M_社員.企業CD = :kigyoCode
AND M_社員.表示用社員CD = :employeeCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('employeeCode', $employeeCode);

        return $stmt->selectFirstData();
    }

    /**
     * 企業内の店舗CDリストを取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $baseDate  閉店基点日
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectTenpoCodeList(string $kigyoCode, string $baseDate)
    {
        // key-value型で取得する
        $sql = <<<SQL
SELECT
     M_店舗.店舗CD
    ,M_店舗.店舗CD
FROM M_店舗 WITH(NOLOCK)
WHERE
    M_店舗.企業CD = :kigyoCode
AND NOT EXISTS (
	SELECT
		*
	FROM [M_店舗詳細] WITH(NOLOCK)
	LEFT JOIN [M_企業修正] WITH(NOLOCK)
	ON
		[M_企業修正].[企業CD] = [M_店舗詳細].[企業CD]
	WHERE
		[M_店舗詳細].[企業CD] = [M_店舗].[企業CD]
	AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]
	AND CASE WHEN [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付] < '9999/99/99'
			 THEN CONVERT(VARCHAR, DATEADD(MONTH, [M_企業修正].[終了店舗表示期間], [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付]), 111)
			  ELSE '9999/99/99'
		END < CONVERT(VARCHAR, :baseDate, 111)
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('baseDate', $baseDate);

        return $stmt->selectKeyValueData();
    }

    /**
     * ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞを取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param bool   $isLocal   ローカルフラグ
     * @return array
     * @throws AspitDatabaseException
     * @throws AspitDatabaseArgumentException
     */
    public function selectTimeRecorderMessageList(string $kigyoCode, string $tenpoCode, bool $isLocal = false): array
    {
        $sql = <<<SQL
SELECT
     M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.企業CD AS kigyoCode
    ,M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.店舗CD AS tenpoCode
    ,M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.ﾒｯｾｰｼﾞCD AS messageCode
    ,M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.ﾒｯｾｰｼﾞ AS message
FROM M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ WITH(NOLOCK)
INNER JOIN M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗 WITH(NOLOCK)
ON
    M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.企業CD = M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.企業CD
AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.ﾒｯｾｰｼﾞCD = M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.ﾒｯｾｰｼﾞCD
AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ_対象店舗.店舗CD = :tenpoCode
WHERE
    M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.企業CD = :kigyoCode
AND :serverDate BETWEEN M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.掲載期間From AND M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.掲載期間To
ORDER BY M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.ﾒｯｾｰｼﾞCD
SQL;

        if ($isLocal) {
            //ローカルの場合、特殊文字をエスケープ処理
            $sql = str_replace("M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.ﾒｯｾｰｼﾞ AS message", "REPLACE(REPLACE(REPLACE(M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ.ﾒｯｾｰｼﾞ,'&','&amp;&amp;'),'>','&gt;'),'<','&lt;') AS message", $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('serverDate', date_create_immutable()->format(DateTimeUtility::DATE));

        return $stmt->selectArrayData();
    }

# endregion

#region パスワード処理

    /**
     * パスワード変更処理
     *
     * @param array  $request
     * @param string $realEmployeeCode
     * @return boolean
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function updatePassword(array $request, string $realEmployeeCode)
    {
        if ($request["hidView04ChangePasswordKubun"] === self::CHANGE_PASSWORD_EMPLOYEE) {
            // サーバー日付の取得
            $serverDate = $this->getServerDate();

            // 従業員パスワード
            $this->updateEmployeePassword($request["hidView04KigyoCode"]
                , $realEmployeeCode
                , $request["inputChangePassword"]
                , $serverDate);

            // Z_従業員情報更新管理の更新処理
            $this->deleteInsertEmployeeInfoManagement($request["hidView04KigyoCode"]
                , $realEmployeeCode
                , $serverDate);
        } else {
            // GPSパスワード
            $this->updateGpsPassword($request["hidView04KigyoCode"]
                , $request["hidView04TenpoCode"]
                , $request["inputChangePassword"]);
        }

        return true;
    }

    /**
     * 従業員のパスワード判定
     * パスワードに空文字OKのため、レコードの有無で判断
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @param string $password     パスワード
     * @return bool
     * @throws AspitDatabaseException
     */
    public function isValidEmployeePassword(string $kigyoCode, string $employeeCode, string $password)
    {
        $sql = <<<SQL
SELECT
    TOP(1)*
FROM [M_社員] WITH(NOLOCK)
WHERE
    M_社員.企業CD = :kigyoCode
AND M_社員.社員CD = :employeeCode
AND ISNULL(M_社員.ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ,'') = :password
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('password', $password);

        return $stmt->selectExistData();
    }

    /**
     * GPSのパスワード判定
     * パスワードに空文字NGのため、取得結果との比較で判断
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param string $password  パスワード
     * @return bool
     * @throws AspitDatabaseException
     */
    public function isValidGpsPassword(string $kigyoCode, string $tenpoCode, string $password)
    {
        $sql = <<<SQL
SELECT
    TOP(1)ﾊﾟｽﾜｰﾄﾞ
FROM [M_GPS範囲設定] WITH(NOLOCK)
WHERE
    M_GPS範囲設定.企業CD = :kigyoCode
AND M_GPS範囲設定.店舗CD = :tenpoCode
SQL;
        try {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $kigyoCode);
            $stmt->bindStrValue('tenpoCode', $tenpoCode);

            $selectedPassword = $stmt->selectFirstData();

        } catch (AspitNoRecordException $e) {
            // GPS設定がない場合はTrueとする
            return true;
        }

        return $selectedPassword === $password ? true : false;
    }

    /**
     * 従業員パスワード変更処理
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @param string $password     パスワード
     * @param string $serverDate   サーバー日付
     * @throws AspitDatabaseException
     */
    private function updateEmployeePassword(string $kigyoCode, string $employeeCode, string $password, string $serverDate)
    {
        $sql = <<<SQL
UPDATE [M_社員]
SET
     ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ = :password
    ,ﾕｰｻﾞID = :userId
    ,更新日付 = :updateDate
WHERE
    企業CD = :kigyoCode
AND 社員CD = :employeeCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('password', $password);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDate', $serverDate);

        $stmt->executeSql();
    }

    /**
     * Z_従業員情報更新管理の更新処理
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @param string $serverDate   サーバー日付
     */
    public function deleteInsertEmployeeInfoManagement(string $kigyoCode, string $employeeCode, string $serverDate)
    {
        try {
            // 対象店舗リストの取得
            $tenpoList = $this->selectTenpoDataEmployeeInfoManagement($kigyoCode, $employeeCode, $serverDate);

            // Z_従業員情報更新管理の削除
            $this->deleteEmployeeInfoManagement($kigyoCode, $tenpoList);

            // Z_従業員情報更新管理の登録
            $this->insertEmployeeInfoManagement($kigyoCode, $tenpoList, $serverDate);

        } catch (AspitDatabaseException $e) {
            // 例外時は処理終了
            return;
        }
    }

    /**
     * Z_従業員情報更新管理更新用の店舗情報取得
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @param string $serverDate   サーバー日付
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectTenpoDataEmployeeInfoManagement(string $kigyoCode, string $employeeCode, string $serverDate)
    {
        /** @noinspection SqlConstantExpression */
        $sql = <<<SQL

SELECT
     CASE WHEN M_社員.新店舗開始日 > :serverDate
          THEN M_社員.店舗CD
          ELSE M_社員.新店舗CD
     END AS 店舗CD
FROM [M_社員] WITH(NOLOCK)
WHERE
    M_社員.企業CD = :kigyoCode_1
AND M_社員.社員CD = :employeeCode_1

UNION

SELECT
     M_従業員別応援先店舗.応援先店舗CD AS 店舗CD
FROM [M_社員] WITH(NOLOCK)
LEFT JOIN [M_従業員別応援先店舗] WITH(NOLOCK)
ON
    M_社員.企業CD = M_従業員別応援先店舗.企業CD
AND M_社員.社員CD = M_従業員別応援先店舗.社員CD
WHERE
    M_社員.企業CD = :kigyoCode_2
AND M_社員.社員CD = :employeeCode_2
AND M_社員.応援区分 = 1
AND M_従業員別応援先店舗.企業CD IS NOT NULL

UNION

SELECT
     M_店舗別応援先店舗.応援先店舗CD AS 店舗CD
FROM [M_社員] WITH(NOLOCK)
LEFT JOIN [M_店舗別応援先店舗] AS M_店舗別応援先店舗 WITH(NOLOCK)
ON
    M_社員.企業CD = M_店舗別応援先店舗.企業CD
AND CASE WHEN M_社員.新店舗開始日 > :serverDate_2 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = M_店舗別応援先店舗.店舗CD
WHERE
    M_社員.企業CD = :kigyoCode_4
AND M_社員.社員CD = :employeeCode_5
AND M_社員.応援区分 = 1
AND M_店舗別応援先店舗.企業CD IS NOT NULL
AND NOT EXISTS (
SELECT *  FROM [M_従業員別応援先店舗] WITH(NOLOCK)
WHERE M_社員.企業CD = M_従業員別応援先店舗.企業CD
AND  M_社員.社員CD = M_従業員別応援先店舗.社員CD
)

UNION

SELECT
     M_店舗.店舗CD AS 店舗CD
FROM [M_店舗] WITH(NOLOCK)
LEFT JOIN [M_従業員別応援先店舗] WITH(NOLOCK)
ON
    M_店舗.企業CD = M_従業員別応援先店舗.企業CD
AND M_従業員別応援先店舗.社員CD = :employeeCode_3
LEFT JOIN [M_社員] WITH(NOLOCK)
ON
    M_店舗.企業CD = M_社員.企業CD
AND M_社員.社員CD = :employeeCode_4
LEFT JOIN [M_店舗別応援先店舗] AS M_店舗別応援先店舗 WITH(NOLOCK)
ON
    M_社員.企業CD = M_店舗別応援先店舗.企業CD
AND CASE WHEN M_社員.新店舗開始日 > :serverDate_3 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = M_店舗別応援先店舗.店舗CD
WHERE
    M_店舗.企業CD = :kigyoCode_3
AND M_社員.応援区分 = 1
AND M_従業員別応援先店舗.企業CD IS NULL
AND M_店舗別応援先店舗.企業CD IS NULL

SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_1', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_2', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_3', $kigyoCode);
        $stmt->bindStrValue('kigyoCode_4', $kigyoCode);
        $stmt->bindStrValue('employeeCode_1', $employeeCode);
        $stmt->bindStrValue('employeeCode_2', $employeeCode);
        $stmt->bindStrValue('employeeCode_3', $employeeCode);
        $stmt->bindStrValue('employeeCode_4', $employeeCode);
        $stmt->bindStrValue('employeeCode_5', $employeeCode);
        $stmt->bindStrValue('serverDate', $serverDate);
        $stmt->bindStrValue('serverDate_2', $serverDate);
        $stmt->bindStrValue('serverDate_3', $serverDate);

        return $stmt->selectArrayData();
    }

    /**
     * Z_従業員情報更新管理の削除
     *
     * @param string $kigyoCode 企業CD
     * @param array  $tenpoList 店舗CDリスト
     * @throws AspitDatabaseException
     */
    private function deleteEmployeeInfoManagement(string $kigyoCode, array $tenpoList)
    {
        $sql = <<<SQL
        DELETE FROM [dbo].[Z_従業員情報更新管理]
WHERE
    [dbo].[Z_従業員情報更新管理].[企業CD] = :kigyoCode
SQL;
        $whereSql = " AND 店舗CD IN ( ";
        for ($i = 0; $i < count($tenpoList); $i++) {
            $whereSql .= " :tenpoCode_" . $i . " ,";
        }
        $whereSql = substr($whereSql, 0, -1);
        $sql .= $whereSql . ")";

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        for ($i = 0; $i < count($tenpoList); $i++) {
            $stmt->bindStrValue('tenpoCode_' . $i, $tenpoList[$i]["店舗CD"]);
        }

        $stmt->executeSql();
    }

    /**
     * Z_従業員情報更新管理の登録
     *
     * @param string $kigyoCode  企業CD
     * @param array  $tenpoList  店舗CDリスト
     * @param string $serverDate サーバー日付
     * @throws AspitDatabaseException
     */
    private function insertEmployeeInfoManagement(string $kigyoCode, array $tenpoList, string $serverDate)
    {
        $sql = <<<SQL
INSERT INTO Z_従業員情報更新管理
(
     企業CD
    ,店舗CD
    ,ﾕｰｻﾞID
    ,更新日付
) VALUES (
     :kigyoCode
    ,:tenpoCode
    ,:userId
    ,:serverDate
)
SQL;

        for ($i = 0; $i < count($tenpoList); $i++) {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $kigyoCode);
            $stmt->bindStrValue('tenpoCode', $tenpoList[$i]["店舗CD"]);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('serverDate', $serverDate);
            $stmt->executeSql();
        }

    }

    /**
     * GPSパスワード変更処理
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param string $password  パスワード
     * @throws AspitDatabaseException
     */
    private function updateGpsPassword(string $kigyoCode, string $tenpoCode, string $password)
    {
        $sql = <<<SQL
UPDATE [M_GPS範囲設定]
SET
     ﾊﾟｽﾜｰﾄﾞ = :password
    ,ﾕｰｻﾞID = :userId
    ,更新日付 = :updateDate
WHERE
    企業CD = :kigyoCode
AND 店舗CD = :tenpoCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('password', $password);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDate', date_create()->format(DateTimeUtility::DATE_TIME));

        $stmt->executeSql();
    }

#endregion

# region 打刻処理(merged by vbs_dakoku.asp)

    /**
     * 打刻処理
     * 勤怠共通処理（人件費計算処理）呼び出し前までの処理を行う
     * ※勤怠共通処理とは別トランザクションとなる
     *
     * @param array $requestData 送信データ配列
     * @return string 結果コード
     * @throws AspitDatabaseException
     */
    public function executeDakoku(array $requestData)
    {
        // ロガー設定
        $logger = $this->logger->getActionLogObjectForTimeRecorder(
            $requestData["hidKigyoCode"]
            , $requestData["hidTenpoCode"]
            , $requestData["isLocal"]
        );

        $logger->writeLog("社員CD[" . $requestData["hidEmployeeCode"] . "] 打刻処理開始");

        // 同時刻のB_ﾀｲﾑﾚｺｰﾀﾞｰF2018削除
        $logger->writeLog("B_ﾀｲﾑﾚｺｰﾀﾞｰF2018の削除開始");
        $this->deleteB_TimeRecorder_F($requestData);

        // B_ﾀｲﾑﾚｺｰﾀﾞｰF2018登録
        $logger->writeLog("B_ﾀｲﾑﾚｺｰﾀﾞｰF2018の登録開始");
        $this->insertB_TimeRecorder_F($requestData);

        // B_自動打刻管理F2018登録
        $logger->writeLog("B_自動打刻管理F2018の登録開始");
        $this->insertAutoDakokuManagementF($requestData);

        $logger->writeLog("社員CD[" . $requestData["hidEmployeeCode"] . "] 打刻処理完了");
        return KintaiCommonResultCode::FINISH;

    }

    /**
     * 入力データチェック
     *
     * @param array $requestData 送信データ配列
     * @return bool
     */
    public function validateDakokuData(array $requestData)
    {
        // ロガー設定
        $this->logger->getActionLogObjectForTimeRecorder(
            $requestData["hidKigyoCode"]
            , $requestData["hidTenpoCode"]
            , $requestData["isLocal"]
        );

        if ($requestData["hidKigyoCode"] === "") {
            $this->logger->error("validateDakokuData()：企業CDが設定されていません。");
            return false;
        }
        if ($requestData["hidTenpoCode"] === "") {
            $this->logger->error("validateDakokuData()：店舗CDが設定されていません。");
            return false;
        }
        if ($requestData["hidEmployeeCode"] === "") {
            $this->logger->error("validateDakokuData()：社員CDが設定されていません。");
            return false;
        }
        if ($requestData["hidToday"] === "") {
            $this->logger->error("validateDakokuData()：打刻日付が設定されていません。");
            return false;
        }
        if ($requestData["hidDakokuTime"] === "") {
            $this->logger->error("validateDakokuData()：打刻時刻が設定されていません。");
            return false;
        }
        if ($requestData["hidDakokuKubun"] === "") {
            $this->logger->error("validateDakokuData()：打刻区分が設定されていません。");
            return false;
        }

        return true;
    }

    /**
     * B_ﾀｲﾑﾚｺｰﾀﾞｰF2018削除
     *
     * @param array $requestData 送信データ配列
     * @throws AspitDatabaseException
     */
    private function deleteB_TimeRecorder_F(array $requestData)
    {
        $sql = " DELETE FROM [dbo].[B_ﾀｲﾑﾚｺｰﾀﾞｰF2018] ";
        $sql .= " WHERE ";
        $sql .= "     企業CD = :kigyoCode ";
        $sql .= " AND 社員CD = :employeeCode ";
        $sql .= " AND 年月日 = :targetDate ";
        $sql .= " AND 打刻日時 = :dakokuTime ";

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $requestData["hidKigyoCode"]);
        $stmt->bindStrValue('employeeCode', $requestData["hidEmployeeCode"]);
        $stmt->bindStrValue('targetDate', $requestData["targetDate"]);
        $stmt->bindStrValue('dakokuTime', $requestData["hidDakokuTime"]);

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * B_ﾀｲﾑﾚｺｰﾀﾞｰF2018登録
     *
     * @param array $requestData 送信データ配列
     * @throws AspitDatabaseException
     */
    private function insertB_TimeRecorder_F(array $requestData)
    {
        $sql = <<<SQL
INSERT INTO B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
(
     企業CD
    ,社員CD
    ,年月日
    ,打刻日時
    ,打刻区分
    ,入力店舗CD
    ,入力部署CD
    ,まるめ時刻
    ,修正時間
    ,カウント数
    ,処理ステータス
    ,ﾕｰｻﾞID
    ,更新日付
) VALUES (
     :kigyoCode
    ,:employeeCode
    ,:targetDate
    ,:dakokuTime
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
        $dakokuArray = [];
        $bushoCode = $requestData["hidBushoCode"];
        if ($requestData["hidDakokuKubun"] !== DakokuKubun::COUNT1 &&
            $requestData["hidDakokuKubun"] !== DakokuKubun::COUNT2 &&
            $requestData["hidDakokuKubun"] !== DakokuKubun::COUNT3 &&
            $requestData["hidDakokuKubun"] !== DakokuKubun::BUSHO
        ) {
            if ($requestData["hidDakokuKubun"] === DakokuKubun::REST_MINUTE) {
                // 打刻区分が休憩支援の場合：休憩分数をカウントへ
                array_push($dakokuArray, [
                    "dakokuKubun" => $requestData["hidDakokuKubun"]
                    , "countNum"  => $requestData["hidRestMinuteSumMinutes"]
                ]);
            } else {
                // 打刻区分がカウント1～３、部署、休憩支援以外の場合：カウント、部署移動を含めた打刻の確定
                array_push($dakokuArray, [
                    "dakokuKubun" => $requestData["hidDakokuKubun"]
                    , "countNum"  => "0"
                ]);
            }

        }
        // 部署移動あり
        if ($requestData["hidChangeBushoCode"] !== $bushoCode) {
            array_push($dakokuArray, [
                "dakokuKubun" => DakokuKubun::BUSHO
                , "countNum"  => "0"
            ]);
            // 部署移動レコードを先に登録するため、順序を逆にする
            $dakokuArray = array_reverse($dakokuArray);
            $bushoCode = $requestData["hidChangeBushoCode"];
            $this->logger->info('TimeRecorderDao->insertB_TimeRecorder_F：help10715：(hidBushoCode, hidChangeBushoCode) '
                . '[企業CD:' . $requestData["hidKigyoCode"] . ', 社員CD:' . $requestData["hidEmployeeCode"] . '] '
                . $requestData["hidBushoCode"] . ', '
                . $requestData["hidChangeBushoCode"]);
        }
        // カウント１有り
        if ($requestData["hidCount1"] - 0 > 0) {
            array_push($dakokuArray, [
                "dakokuKubun" => DakokuKubun::COUNT1
                , "countNum"  => $requestData["hidCount1"]
            ]);
        }
        // カウント２有り
        if ($requestData["hidCount2"] - 0 > 0) {
            array_push($dakokuArray, [
                "dakokuKubun" => DakokuKubun::COUNT2
                , "countNum"  => $requestData["hidCount2"]
            ]);
        }
        // カウント３有り
        if ($requestData["hidCount3"] - 0 > 0) {
            array_push($dakokuArray, [
                "dakokuKubun" => DakokuKubun::COUNT3
                , "countNum"  => $requestData["hidCount3"]
            ]);
        }


        for ($i = 0; $i < count($dakokuArray); $i++) {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $requestData["hidKigyoCode"]);
            $stmt->bindStrValue('employeeCode', $requestData["hidEmployeeCode"]);
            $stmt->bindStrValue('targetDate', $requestData["targetDate"]);
            $stmt->bindStrValue('dakokuTime', $requestData["hidDakokuTime"]);
            $stmt->bindStrValue('dakokuKubun', $dakokuArray[$i]["dakokuKubun"]);
            $stmt->bindStrValue('tenpoCode', $requestData["hidTenpoCode"]);
            $stmt->bindStrValue('bushoCode', $bushoCode);
            $stmt->bindStrValue('roundTime', $requestData["hidRoundTime"]);
            $stmt->bindStrValue('countNum', $dakokuArray[$i]["countNum"]);
            $stmt->bindStrValue('userId', $requestData["hidUserId"]);
            $stmt->bindStrValue('updateDateTime', $requestData["hidDakokuTime"]);

            //SQL実行
            $stmt->executeSql();

            $stmt = NULL;
        }
        if ($requestData['identificationId'] > '') {
            //ついでに[L_認証時顔画像]も更新
            //・認証日時の取得
            $sql = <<<'SQL'
SELECT [認証日時] FROM [L_認証時顔画像] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :shainCode
 AND [認証日時] BETWEEN :dateTimeFrom AND :dateTimeTo
 AND [identification_id] = :identificationId
SQL;
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $requestData["hidKigyoCode"]);
            $stmt->bindStrValue('shainCode', $requestData["hidEmployeeCode"]);
            $stmt->bindStrValue('dateTimeFrom', date_create_immutable('-1 day')->format(DateTimeUtility::DATE_TIME));
            $stmt->bindStrValue('dateTimeTo', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
            $stmt->bindStrValue('identificationId', $requestData["identificationId"]);
            //SQL実行
            try {
                $authenticateDateTime = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                $authenticateDateTime = NULL;
            }
            if ($authenticateDateTime) {
                //・打刻区分の取得：$dakokuArrayの"dakokuKubun"の中でMin()を取得する
                $dakokuKubun = array_reduce($dakokuArray, function ($carry, $item) {
                    if ($carry > $item['dakokuKubun']) {
                        $carry = $item['dakokuKubun'];
                    }
                    return $carry;
                }, '99');
                $sql = <<<'SQL'
UPDATE [L_認証時顔画像] SET
 [打刻日時] = :dakokuTime
,[打刻区分] = :dakokuKubun
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :shainCode
 AND [認証日時] = :authenticateDateTime
SQL;
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('dakokuTime', $requestData["hidDakokuTime"]);
                $stmt->bindStrValue('dakokuKubun', $dakokuKubun);
                $stmt->bindStrValue('kigyoCode', $requestData["hidKigyoCode"]);
                $stmt->bindStrValue('shainCode', $requestData["hidEmployeeCode"]);
                $stmt->bindStrValue('authenticateDateTime', $authenticateDateTime);

                //SQL実行
                $stmt->executeSql();
            }
        }
    }

    /**
     * 自動退勤ﾊﾞｯﾁ用のB_自動打刻管理F2018の登録処理
     * 【条件】
     * ①M_社員.出退勤管理区分 = 1 の従業員
     * ②M_勤怠基本.退勤時間設定区分 <> 0
     * ③B_自動打刻管理F2018 が登録されていない
     * ①～③全てを満たす場合に、登録処理を行う
     *
     * @param array $requestData 送信データ配列
     * @throws AspitDatabaseException
     */
    private function insertAutoDakokuManagementF(array $requestData)
    {
        $sql = <<<sql
INSERT INTO B_自動打刻管理F2018 (
     企業CD
    ,社員CD
    ,年月日
    ,状態
    ,ﾕｰｻﾞID
    ,更新日付
)
SELECT
     :kigyoCode_1 AS 企業CD
    ,:employeeCode_1 AS 社員CD
    ,:targetDate_1 AS 年月日
    ,0 AS 状態
    ,:userId AS ﾕｰｻﾞID
    ,:updateDateTime AS 更新日付
FROM [M_社員] WITH(NOLOCK)
WHERE
    M_社員.企業CD = :kigyoCode_2
AND M_社員.社員CD = :employeeCode_2
AND M_社員.出退勤管理区分 = 1
AND NOT EXISTS
    (
        SELECT
            *
        FROM B_自動打刻管理F2018
        WHERE
            B_自動打刻管理F2018.企業CD = M_社員.企業CD
        AND B_自動打刻管理F2018.社員CD = M_社員.社員CD
        AND B_自動打刻管理F2018.年月日 = :targetDate_2
   )
   AND EXISTS
   (
       SELECT
           *
       FROM [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本 WITH(NOLOCK)
       WHERE
           TMP_店舗別勤怠基本.企業CD = M_社員.企業CD
       AND TMP_店舗別勤怠基本.店舗CD = CASE WHEN M_社員.新店舗開始日 <= :targetDate_3 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END
       AND TMP_店舗別勤怠基本.退勤時間設定区分 <> 0
   )
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_1', $requestData["hidKigyoCode"]);
        $stmt->bindStrValue('kigyoCode_2', $requestData["hidKigyoCode"]);
        $stmt->bindStrValue('employeeCode_1', $requestData["hidEmployeeCode"]);
        $stmt->bindStrValue('employeeCode_2', $requestData["hidEmployeeCode"]);
        $stmt->bindStrValue('targetDate_1', $requestData["targetDate"]);
        $stmt->bindStrValue('targetDate_2', $requestData["targetDate"]);
        $stmt->bindStrValue('targetDate_3', $requestData["targetDate"]);
        $stmt->bindStrValue('userId', $requestData["hidUserId"]);
        $stmt->bindStrValue('updateDateTime', $requestData["hidDakokuTime"]);

        //SQL実行
        $stmt->executeSql();
    }

# endregion

# region GPS
    /**
     * [M_GPS範囲設定]の設定を取得する
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param bool   $isPc      PCからのアクセスか
     * @return array
     * @throws AspitDatabaseException
     */
    public function selectGpsMasterData(string $kigyoCode, string $tenpoCode, bool $isPc)
    {
        $ret = ["緯度" => 0, "経度" => 0, "使用許可範囲" => ""];

        // デバイス種別判定(PC以外)
        if ($isPc) {
            return $ret;
        }

        $sql = <<<SQL
SELECT
     M_GPS範囲設定.緯度
    ,M_GPS範囲設定.経度
    ,M_GPS範囲設定.使用許可範囲
FROM [M_GPS範囲設定] WITH(NOLOCK)
WHERE
    M_GPS範囲設定.企業CD = :kigyoCode
AND M_GPS範囲設定.店舗CD = :tenpoCode
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);

        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return $ret;
        }
    }

    /**
     * GPSマスタ保存処理
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param string $latitude  緯度
     * @param string $longitude 経度
     * @param string $range     仕様許可範囲
     * @param string $password  パスワード
     * @throws AspitDatabaseException
     */
    public function saveGpsMasterData(string $kigyoCode, string $tenpoCode, string $latitude, string $longitude, string $range, string $password)
    {
        // 既存データ取得
        $gpsData = $this->selectGpsMasterData($kigyoCode, $tenpoCode, false);

        if ($gpsData["緯度"] === 0 && $gpsData["経度"] === 0 && $gpsData["使用許可範囲"] === "") {
            // insert
            $this->insertGpsMasterData($kigyoCode, $tenpoCode, $latitude, $longitude, $range, $password);

        } else {
            // update
            $this->updateGpsMasterData($kigyoCode, $tenpoCode, $latitude, $longitude, $range);
        }

    }

    /**
     * [M_GPS範囲設定]更新処理
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param string $latitude  緯度
     * @param string $longitude 経度
     * @param string $range     仕様許可範囲
     * @throws AspitDatabaseException
     */
    private function updateGpsMasterData(string $kigyoCode, string $tenpoCode, string $latitude, string $longitude, string $range)
    {
        $sql = <<<SQL
UPDATE [M_GPS範囲設定]
SET
     緯度 = :latitude
    ,経度 = :longitude
    ,使用許可範囲 = :range
    ,ﾕｰｻﾞID = :userId
    ,更新日付 = :updateDate
WHERE
    企業CD = :kigyoCode
AND 店舗CD = :tenpoCode
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('latitude', $latitude);
        $stmt->bindStrValue('longitude', $longitude);
        $stmt->bindStrValue('range', $range);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDate', date_create()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);

        $stmt->executeSql();
    }

    /**
     * [M_GPS範囲設定]登録
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @param string $latitude  緯度
     * @param string $longitude 経度
     * @param string $range     仕様許可範囲
     * @param string $password  パスワード
     * @throws AspitDatabaseException
     */
    private function insertGpsMasterData(string $kigyoCode, string $tenpoCode, string $latitude, string $longitude, string $range, string $password)
    {
        $sql = <<<SQL
INSERT INTO [M_GPS範囲設定]
(
     企業CD
    ,店舗CD
    ,緯度
    ,経度
    ,使用許可範囲
    ,ﾊﾟｽﾜｰﾄﾞ
    ,ﾕｰｻﾞID
    ,更新日付
) VALUES (
     :kigyoCode
    ,:tenpoCode
    ,:latitude
    ,:longitude
    ,:range
    ,:password
    ,:userId
    ,:updateDate
)
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('latitude', $latitude);
        $stmt->bindStrValue('longitude', $longitude);
        $stmt->bindStrValue('range', $range);
        $stmt->bindStrValue('password', $password);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDate', date_create()->format(DateTimeUtility::DATE_TIME));

        $stmt->executeSql();
    }

    /**
     * [M_GPS範囲設定]削除
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @throws AspitDatabaseException
     */
    public function deleteGpsMasterData(string $kigyoCode, string $tenpoCode)
    {
        $sql = " DELETE FROM [dbo].[M_GPS範囲設定] ";
        $sql .= " WHERE ";
        $sql .= "     [dbo].[M_GPS範囲設定].[企業CD] = :kigyoCode ";
        $sql .= " AND [dbo].[M_GPS範囲設定].[店舗CD] = :tenpoCode ";

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);

        $stmt->executeSql();
    }


# endregion

#region ﾀｲﾑﾚｺｰﾀﾞｰ共通処理

    /**
     * ﾀｲﾑﾚｺｰﾀﾞｰ共通処理
     *
     * @param $requestData array 送信データ配列
     * @return bool|string
     * @throws AspitDatabaseException
     */
    public function executeTimeRecorderCommon($requestData)
    {
        // ロガー設定
        $logger = $this->logger->getActionLogObjectForTimeRecorder(
            $requestData["hidKigyoCode"]
            , $requestData["hidTenpoCode"]
            , $requestData["isLocal"]
        );

        $logger->writeLog("ﾀｲﾑﾚｺｰﾀﾞｰ共通処理executeTimeRecorderCommon()開始");

        $this->_dakokuData = new DakokuData();
        $this->_employeeInfo = new ShainSetting();

        try {
            // 社員情報取得
            $this->_employeeInfo = $this->selectShainInfo($requestData["hidKigyoCode"], $requestData["hidEmployeeCode"]);
            $this->_employeeInfo->baseDate = $requestData["targetDate"];

            // 勤怠情報取得
            $dao = new KintaiMasterDao($this->info);
            $tenpoKintaiMasterList = $dao->selectTmpKintaiMaster($this->_employeeInfo->getKigyoCode(), [$requestData["hidTenpoCode"], $this->_employeeInfo->getTenpoCode()]);

            // 基準日セット
            $this->_employeeInfo->changeBaseDate($requestData["targetDate"], $this->selectExistPublicHoliday($requestData["targetDate"]), $tenpoKintaiMasterList);


            // 処理用のデータに整形
            $formatRequest = $this->formatRequestData($requestData);

            // 打刻データクラスに打刻情報をセット
            $this->_dakokuData = new DakokuData($formatRequest);

            // 勤怠締済みかどうかチェック
            if (!$this->isNotShimeFinished()) {
                // 締め済みエラー
                $this->logger->error('TimeRecorderDao->executeTimeRecorderCommon：締め済みエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                $this->updateTimeRecorderStatus("1");
                return KintaiCommonResultCode::ERROR_SHIME_FINISH;
            }

            // 勤怠確認済みかどうかチェック
            if (!$this->isNotCheckFinished()) {
                // 確認済みエラー
                $this->logger->error('TimeRecorderDao->executeTimeRecorderCommon：確認済みエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                $this->updateTimeRecorderStatus("1");
                return KintaiCommonResultCode::ERROR_CHECK_FINISH;
            }

            // 処理対象打刻データが最新かどうかチェック
            if (!$this->isNewestData()) {
                // 非最新打刻エラー
                $this->logger->error('TimeRecorderDao->executeTimeRecorderCommon：非最新打刻エラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                $this->updateTimeRecorderStatus("1");
                return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
            }

            // 打刻データ登録処理実行
            $result = $this->updateDakokuData();
            if ($result !== KintaiCommonResultCode::FINISH) {
                $this->logger->error('TimeRecorderDao->executeTimeRecorderCommon：打刻データ登録処理実行失敗。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                return $result;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('TimeRecorderDao->executeTimeRecorderCommon：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
            throw $e;
        }

        return KintaiCommonResultCode::FINISH;
    }

    /**
     * 打刻データクラス取得用にデータ整形
     * @param array $requestData
     * @return array
     */
    private function formatRequestData(array $requestData)
    {
        return [
            'kigyoCode'            => $requestData["hidKigyoCode"],
            'employeeCode'         => $requestData["hidEmployeeCode"],
            'nengappi'             => $requestData["targetDate"],
            'dakokuKubun'          => $requestData["hidDakokuKubun"],
            'dakokuTime'           => $requestData["hidDakokuTime"],
            'roundTime'            => $requestData["hidRoundTime"],
            'count1'               => $requestData["hidCount1"],
            'count2'               => $requestData["hidCount2"],
            'count3'               => $requestData["hidCount3"],
            // 打刻店舗CD
            'dakokuTenpoCode'      => $requestData["hidTenpoCode"],
            // 所属店舗CD
            'tenpoCode'            => $this->_employeeInfo->getTenpoCode(),
            // 所属部署CD
            'bushoCode'            => $this->_employeeInfo->getBushoCode(),
            // 変更前の部署CD
            'beforeBushoCode'      => $requestData["hidBushoCode"],
            // 変更後の部署CD
            'changeBushoCode'      => $requestData["hidChangeBushoCode"],
            'restMinuteSumMinutes' => $requestData["hidRestMinuteSumMinutes"],
            'switchTime'           => $requestData["hidSwitchTime"],
            'switchKubun'          => $requestData["hidSwitchKubun"],
            'userId'               => $requestData["hidUserId"],
        ];
    }

    /**
     * 勤怠締済みかどうかチェック
     *
     * @return bool True:勤怠締済みではない、False:勤怠締済み
     * @throws AspitDatabaseException
     */
    private function isNotShimeFinished()
    {
        // B_勤怠実績締集計Fにデータが存在するかどうかチェック
        /** @noinspection SqlResolve */
        $sql = <<<SQL
SELECT TOP 1 B_勤怠実績締集計F.*
  FROM B_勤怠実績締集計F
 INNER JOIN
       (SELECT DISTINCT
               B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD
             , B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD
             , [dbo].fn_GetGetsudo(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日
									, CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.締日 ELSE TMP_店舗別勤怠基本.締日PA END
									, CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ ELSE TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA END) AS 年月
          FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
          INNER JOIN [M_社員] AS M_社員 WITH(NOLOCK)
          ON
              M_社員.企業CD = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD
          AND M_社員.社員CD = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD
          INNER JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
          ON
              M_社員.企業CD = TMP_店舗別勤怠基本.企業CD
          AND CASE WHEN M_社員.新店舗開始日 > B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = TMP_店舗別勤怠基本.店舗CD
         WHERE B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = :kigyoCode
           AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD = :employeeCode
           AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 = :nengappi
           AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻日時 = :dakokuTime
       ) WK_TBL
    ON B_勤怠実績締集計F.企業CD = WK_TBL.企業CD
   AND B_勤怠実績締集計F.社員CD = WK_TBL.社員CD
   AND B_勤怠実績締集計F.年月 >= WK_TBL.年月
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('dakokuTime', $this->_dakokuData->getDakokuTime());

        //SQL実行
        if ($stmt->selectExistData()) {
            return false;
        }

        // B_勤怠実績締Fにデータが存在するかどうかチェック
        /** @noinspection SqlResolve */
        $sql = <<<SQL
SELECT TOP 1 B_勤怠実績締F.*
  FROM B_勤怠実績締F
 INNER JOIN
       (SELECT DISTINCT
               B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD
             , M_社員.社員区分
             , B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD
             , TMP_店舗別勤怠基本.店舗CD AS 店舗CD
             , [dbo].fn_GetGetsudo(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日
									, CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.締日 ELSE TMP_店舗別勤怠基本.締日PA END
									, CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ ELSE TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA END) AS 年月
          FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
          INNER JOIN [M_社員] AS M_社員 WITH(NOLOCK)
          ON
              M_社員.企業CD = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD
          AND M_社員.社員CD = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD
          INNER JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
          ON
              M_社員.企業CD = TMP_店舗別勤怠基本.企業CD
          AND CASE WHEN M_社員.新店舗開始日 > B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = TMP_店舗別勤怠基本.店舗CD
         WHERE B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = :kigyoCode
           AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD = :employeeCode
           AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 = :nengappi
           AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻日時 = :dakokuTime
       ) WK_TBL
    ON B_勤怠実績締F.企業CD = WK_TBL.企業CD
   AND CASE WHEN B_勤怠実績締F.店舗CD = 0 THEN WK_TBL.店舗CD ELSE B_勤怠実績締F.店舗CD END = WK_TBL.店舗CD
   AND CASE WHEN WK_TBL.社員区分 = 0 THEN B_勤怠実績締F.締年月度 ELSE B_勤怠実績締F.締年月度PA END >= WK_TBL.年月
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('dakokuTime', $this->_dakokuData->getDakokuTime());

        //SQL実行
        if ($stmt->selectExistData()) {
            return false;
        }

        return true;
    }

    /**
     * 勤怠確認済みかどうかチェック
     *
     * @return bool True:勤怠確認済みではない、False:勤怠確認済み
     * @throws AspitDatabaseException
     */
    private function isNotCheckFinished()
    {
        /** @noinspection SqlResolve */
        $sqlSub = <<<SQL
       SELECT DISTINCT
               B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD
             , B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD
             , TMP_店舗別勤怠基本.店舗CD AS 店舗CD
             , [dbo].fn_GetGetsudo(B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日
									, CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.締日 ELSE TMP_店舗別勤怠基本.締日PA END
									, CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ ELSE TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA END) AS 年月
             , M_社員.社員区分
          FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
          INNER JOIN [M_社員] WITH(NOLOCK)
          ON
              M_社員.企業CD = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD
          AND M_社員.社員CD = B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD
          INNER JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
          ON
              M_社員.企業CD = TMP_店舗別勤怠基本.企業CD
          AND CASE WHEN M_社員.新店舗開始日 > B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = TMP_店舗別勤怠基本.店舗CD
         WHERE B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = :kigyoCode
           AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD = :employeeCode
           AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 = :nengappi
           AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.打刻日時 = :dakokuTime
SQL;
        $sql = "";
        if ($this->_employeeInfo->getKintaiValidateKubun() === self::KINTAI_CHECK_KUBUN_EMPLOYEE || $this->_employeeInfo->getKintaiValidateKubun() === self::KINTAI_CHECK_KUBUN_TENPO) {
            $sql .= " SELECT TOP 1 WK_TBL.企業CD ";
            $sql .= "  FROM ( :replaceSql ) WK_TBL ";
            $sql .= "  LEFT JOIN B_勤怠実績確認F ";
            $sql .= "    ON WK_TBL.企業CD = B_勤怠実績確認F.企業CD ";
            $sql .= "   AND WK_TBL.店舗CD = B_勤怠実績確認F.店舗CD ";
            $sql .= "   AND WK_TBL.年月 <= B_勤怠実績確認F.月度 ";
            $sql .= " WHERE IsNull(B_勤怠実績確認F.確認日時, '') <> '' ";
            $sql .= "    OR IsNull(B_勤怠実績確認F.確認日時PA, '') <> '' ";

            $sql = str_replace(":replaceSql", $sqlSub, $sql);
        } else if ($this->_employeeInfo->getKintaiValidateKubun() === self::KINTAI_CHECK_KUBUN_SHAIN_PA) {
            $sql .= "  SELECT TOP 1 WK_TBL.企業CD ";
            $sql .= "  FROM ( :replaceSql ) WK_TBL ";
            $sql .= "  LEFT JOIN ";
            $sql .= "       B_勤怠実績確認F ";
            $sql .= "    ON WK_TBL.企業CD = B_勤怠実績確認F.企業CD ";
            $sql .= "   AND WK_TBL.店舗CD = B_勤怠実績確認F.店舗CD ";
            $sql .= "   AND WK_TBL.年月 <= CASE WHEN WK_TBL.社員区分 = 0 ";
            $sql .= "                          THEN B_勤怠実績確認F.月度 ";
            $sql .= "                          ELSE B_勤怠実績確認F.月度PA ";
            $sql .= "                      END  ";
            $sql .= " WHERE CASE WHEN WK_TBL.社員区分 = 0 ";
            $sql .= "            THEN IsNull(B_勤怠実績確認F.確認日時, '') ";
            $sql .= "            ELSE IsNull(B_勤怠実績確認F.確認日時PA, '') ";
            $sql .= "        END <> '' ";

            $sql = str_replace(":replaceSql", $sqlSub, $sql);
        } else {
            return true;
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('dakokuTime', $this->_dakokuData->getDakokuTime());

        //SQL実行
        return !$stmt->selectExistData();
    }

    /**
     * 最新打刻かどうかチェック
     *
     * @return bool True:最新打刻、False:最新ではない
     * @throws AspitDatabaseException
     */
    private function isNewestData()
    {
        $sql = <<<SQL
SELECT IsNull(MAX(打刻日時), '0000/00/00 00:00:00') AS 打刻日時
  FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
 WHERE B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.企業CD = :kigyoCode
   AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.社員CD = :employeeCode
   AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.年月日 = :nengappi
   AND B_ﾀｲﾑﾚｺｰﾀﾞｰF2018.処理ステータス = 9
SQL;

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
            $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
            $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());

            //SQL実行
            if ($this->_dakokuData->getDakokuTime() < $stmt->selectFirstData()) {
                return false;
            }
        } catch (AspitNoRecordException $e) {
            // レコードなしの場合はチェック継続
        }

        // 丸め時間が指定無しの場合 ⇒ この時点でチェックＯＫ
        if ($this->_dakokuData->getRoundTime() === "") {
            return true;
        }

        // 打刻区分がカウント・部署移動の場合 ⇒ この時点でチェックＯＫ
        switch ($this->_dakokuData->getDakokuKubun()) {
            case DakokuKubun::COUNT1:
            case DakokuKubun::COUNT2:
            case DakokuKubun::COUNT3:
            case DakokuKubun::BUSHO:
                return true;
        }

        /** @noinspection SqlResolve */
        $sql = <<<SQL
SELECT B_勤怠実績F.企業CD
     , B_勤怠実績F.社員CD
     , B_勤怠実績F.年月日
     , IsNull(B_勤怠実績F.出勤時間, '') AS 出勤時間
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
                  AND B_応援実績F.年月日 = :nengappi_1
                  AND B_応援実績F.応援開始時間 <> ''
                ORDER BY
                     CASE WHEN B_応援実績F.応援開始時間 < :dateChangeTime_1 THEN 'a' ELSE '' END + B_応援実績F.応援開始時間 DESC
              ), '') AS 応援開始時間
     , IsNull((SELECT TOP 1 B_応援実績F.応援終了時間
                 FROM B_応援実績F
                WHERE B_応援実績F.企業CD = :kigyoCode_2
                  AND B_応援実績F.社員CD = :employeeCode_2
                  AND B_応援実績F.年月日 = :nengappi_2
                  AND B_応援実績F.応援終了時間 <> ''
                ORDER BY
                     CASE WHEN B_応援実績F.応援終了時間 < :dateChangeTime_2 THEN 'a' ELSE '' END + B_応援実績F.応援終了時間 DESC
              ), '') AS 応援終了時間
  FROM B_勤怠実績F
 WHERE B_勤怠実績F.企業CD = :kigyoCode_3
   AND B_勤怠実績F.社員CD = :employeeCode_3
   AND B_勤怠実績F.年月日 = :nengappi_3
SQL;

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode_1', $this->_dakokuData->getKigyoCode());
            $stmt->bindStrValue('employeeCode_1', $this->_dakokuData->getEmployeeCode());
            $stmt->bindStrValue('nengappi_1', $this->_dakokuData->getNengappi());
            $stmt->bindStrValue('kigyoCode_2', $this->_dakokuData->getKigyoCode());
            $stmt->bindStrValue('employeeCode_2', $this->_dakokuData->getEmployeeCode());
            $stmt->bindStrValue('nengappi_2', $this->_dakokuData->getNengappi());
            $stmt->bindStrValue('kigyoCode_3', $this->_dakokuData->getKigyoCode());
            $stmt->bindStrValue('employeeCode_3', $this->_dakokuData->getEmployeeCode());
            $stmt->bindStrValue('nengappi_3', $this->_dakokuData->getNengappi());
            $stmt->bindStrValue('dateChangeTime_1', $this->_dakokuData->getSwitchTime());
            $stmt->bindStrValue('dateChangeTime_2', $this->_dakokuData->getSwitchTime());

            //SQL実行
            $ret = $stmt->selectFirstRow();

            if ($ret["出勤時間"] !== "") {
                // 出勤時間との大小比較 (まるめ<出勤時間も日跨ぎ打刻と判断)
                if ($ret["年月日"] < substr($this->_dakokuData->getDakokuTime(), 0, 10)
                    || $this->_dakokuData->getRoundTime() < $ret["出勤時間"]) {
                    // 日跨ぎ打刻の場合
                    if ($this->_dakokuData->getSwitchTime() < $ret["出勤時間"]) {
                        // 出勤時間が日付切替時間以降の場合
                        if ($ret["出勤時間"] < $this->_dakokuData->getRoundTime()) {
                            // 出勤時間 < 打刻まるめ時間 の場合 ⇒ 最新打刻ではない
                            return false;
                        }
                    }

                } else {
                    // 日跨ぎ打刻ではない場合
                    if ($this->_dakokuData->getRoundTime() < $ret["出勤時間"]) {
                        // 打刻まるめ時間 < 出勤時間 の場合 ⇒ 最新打刻ではない
                        return false;
                    }

                }
                foreach ($ret as $key => $value) {
                    if ($key === "企業CD" || $key === "社員CD" || $key === "年月日" || $key === "出勤時間") {
                        continue;
                    }
                    // 出勤時間を日付切替時間として他の日付との大小比較
                    // 出勤・入店なしカウント打刻時に入店時間に'99:99'が入る場合はスキップ
                    if ($value !== "" && $value !== "0" && $value !== "99:99") {
                        if (DateTimeUtility::compareTime($value, $this->_dakokuData->getRoundTime(), $ret["出勤時間"]) > 0) {
                            return false;
                        }
                    }

                }
            }
        } catch (AspitNoRecordException $e) {
            // レコードなしの場合はTrue
            return true;
        }

        return true;
    }

    /**
     * 時間の重複チェック
     * 各時間はhh:mm形式で渡す
     * \vbs_kintai_data_update_time\cfKintaiDataUpdate_Time_AutoRestSet_CheckJufukuより移植
     *
     * @param string $from1
     * @param string $to1
     * @param string $from2
     * @param string $to2
     * @return bool True 重複あり  False 重複なし
     */
    private function isDuplicateTime(string $from1, string $to1, string $from2, string $to2)
    {

        if ($from1 < $to1) {
            // 1の時間が通常
            if ($from2 < $to2) {
                // 2の時間も、通常の場合
                if (($from1 <= $from2 && $from2 < $to1) ||
                    ($from1 < $to2 && $to2 <= $to1) ||
                    ($from2 <= $from1 && $to1 <= $to2)
                ) {
                    // 重複あり
                    return true;
                }
            } else {
                // 2の時間のみ、日跨ぎの場合
                if (($from1 <= $from2 && $from2 < $to1) ||
                    ($from1 < $to2 && $to2 <= $to1) ||
                    ($from2 <= $from1 || $to1 <= $to2)
                ) {
                    // 重複あり
                    return true;
                }
            }
        } else {
            // 1の時間が日跨ぎ
            if ($from2 < $to2) {
                // 2の時間も、通常の場合
                if (($from1 < $to2 && $to2 <= "23:59") ||
                    ("00:00" <= $from2 && $from2 < $to1) ||
                    ($to2 === "00:00")
                ) {
                    // 重複あり
                    return true;
                }
            } else {
                // 2の時間のみ、日跨ぎの場合
                // 重複あり
                return true;
            }
        }
        return false;
    }

    /**
     * 休憩丸め時間を取得
     * \vbs_common\csKintaiCommon_GetRestMarumeTimeから移植
     *
     * @param string $restStartTime  休憩開始時間(hh:nn)
     * @param string $restEndTime    休憩終了時間(hh:nn)
     * @param string $restRoundTime  休憩時間まるめ分
     * @param string $restRoundKubun 休憩時間まるめ区分(0:前後 1:前 2:後)
     * @return array
     * @throws Exception
     */
    private function getRestRoundTime(string $restStartTime, string $restEndTime, string $restRoundTime, string $restRoundKubun)
    {
        if ($restStartTime === "") {
            /** @noinspection PhpArrayIndexImmediatelyRewrittenInspection */
            $resultRestRoundTime["start"] = "";
        }
        if ($restEndTime === "") {
            /** @noinspection PhpArrayIndexImmediatelyRewrittenInspection */
            $resultRestRoundTime["end"] = "";
        }

        if ($restRoundKubun === "1" || $restRoundKubun === "2") {
            $now = date_create()->format("Y/m/d");
            $dateStart = $now . " " . $restStartTime;
            if ($restStartTime <= $restEndTime) {
                $dateEnd = $now . " " . $restEndTime;
            } else {
                $tomorrow = date_create()->modify("1 day")->format("Y/m/d");
                $dateEnd = $tomorrow . " " . $restEndTime;
            }

            // 実休憩時間を取得(丸め分で切上げ)
            $dateStartDateTime = new DateTime($dateStart . ":00");
            $dateEndDateTime = new DateTime($dateEnd . ":00");
            $restTimeMin = $dateEndDateTime->diff($dateStartDateTime)->i;
            $restTimeHour = $dateEndDateTime->diff($dateStartDateTime)->h;
            $restTime = $restTimeMin + ($restTimeHour * 60);
            if ($restTime % (int)$restRoundTime > 0) {
                $restTime = ((int)($restTime / (int)$restRoundTime) + 1) * (int)$restRoundTime;
            }

            if ($restRoundKubun === "2") {
                // 後ろにまるめる(終了時間から開始時間を計算する)
                // 終了時間 ⇒ 切上
                $resultRestRoundTime["end"] = $this->getRoundTime($restEndTime, $restRoundTime, "0");
                // 開始時間 ⇒ 終了時間 - 実休憩時間
                $tmpDateTime = new DateTime($now . " " . $resultRestRoundTime["end"] . ":00");
                $resultRestRoundTime["start"] = $tmpDateTime->modify("-" . $restTime . " min")->format("H:i");
            } else {
                // 前にまるめる(開始時間から終了時間を計算する)
                // 開始時間 ⇒ 切捨
                $resultRestRoundTime["start"] = $this->getRoundTime($restStartTime, $restRoundTime, "1");
                // 終了時間 ⇒ 開始時間 + 実休憩時間
                $tmpDateTime = new DateTime($now . " " . $resultRestRoundTime["start"] . ":00");
                $resultRestRoundTime["end"] = $tmpDateTime->modify($restTime . " min")->format("H:i");
            }
        } else {
            // 開始時間 ⇒ 切捨
            $resultRestRoundTime["start"] = $this->getRoundTime($restStartTime, $restRoundTime, "1");
            // 終了時間 ⇒ 切上
            $resultRestRoundTime["end"] = $this->getRoundTime($restEndTime, $restRoundTime, "0");
        }

        return $resultRestRoundTime;

    }

    /**
     * WB_勤怠実績ﾃﾞｰﾀ更新F作成処理
     *
     * ※交通費の計算について
     * マスタ値を参照した計算については以下にも同様の実装あり。修正時は対応漏れに注意。
     * ・(勤怠入力)         Tbf050Dao.php insertWorkForKintaiResultUpdateFor○○()
     * ・(勤怠共通バッチ)   Kintai2Lib\ItemClasses\ItemShainSetting.vb GetTrafficCostCalculate()
     * 1.応援実績あり（他店応援あり）かつ交通費加算区分＝0(自店交通費を加算しない)  ->  自店交通費は0となる
     * 2.1以外、かつ、交通費変更あり（実績入力・変更済み）  ->  自店交通費は勤怠実績Fの登録値となる
     * 3.1,2以外の場合、マスタ値を参照する（通常の交通費かマイカー交通費かを判断して登録する）
     * ※勤怠共通処理にあった考慮をﾀｲﾑﾚｺｰﾀﾞｰ側で対応している
     *
     * @throws AspitDatabaseException
     */
    public function calcPersonalCostFromTimeRecorder()
    {
        // ワーク削除
        $sql = " DELETE FROM [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F] ";
        $sql .= "  WHERE AspitID = :aspitId ";
        $sql .= "    AND 作成日時 = :createDate ";

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDate', $this->_dakokuData->getDakokuTime());
        $stmt->executeSql();

        // ワーク登録
        /** @noinspection SqlResolve */
        $sql = <<<sql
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
      , CASE WHEN M_祝祭日.年月日 IS NULL THEN 0 ELSE 1 END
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
  INNER JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本 WITH(NOLOCK)
     ON B_勤怠実績F.企業CD = TMP_店舗別勤怠基本.企業CD
    AND B_勤怠実績F.店舗CD = TMP_店舗別勤怠基本.店舗CD
  INNER JOIN [M_社員] WITH(NOLOCK)
     ON B_勤怠実績F.企業CD = M_社員.企業CD
    AND B_勤怠実績F.社員CD = M_社員.社員CD
   LEFT JOIN [M_店舗] WITH(NOLOCK)
     ON B_勤怠実績F.企業CD = M_店舗.企業CD
    AND B_勤怠実績F.店舗CD = M_店舗.店舗CD
   LEFT JOIN [M_祝祭日] WITH(NOLOCK)
     ON B_勤怠実績F.年月日 = M_祝祭日.年月日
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
      , CASE WHEN B_応援実績F.年月日 IS NOT NULL THEN B_応援実績F.応援交通費 ELSE ISNULL(従業員別応援先店舗.応援交通費, 0) END
      , CASE WHEN B_応援実績F.年月日 IS NOT NULL THEN B_応援実績F.交通費支払元 ELSE 従業員別応援先店舗.交通費支払元 END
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
  INNER JOIN [TMP_店舗別勤怠基本] AS TMP_店舗別勤怠基本 WITH(NOLOCK)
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
sql;
        $sql = str_replace("M_従業員別応援先店舗 AS 従業員別応援先店舗_1", $this->getSelectedOuenTenpoSubQuery("prefix_tm_1", "1"), $sql);
        $sql = str_replace("M_従業員別応援先店舗 AS 従業員別応援先店舗_2", $this->getSelectedOuenTenpoSubQuery("prefix_tm_2", "1"), $sql);

        $stmt = $this->prepare($sql);
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix_tm_1", $this->_dakokuData->getKigyoCode(), $this->_dakokuData->getNengappi(), $this->_dakokuData->getEmployeeCode(), "1");
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix_tm_2", $this->_dakokuData->getKigyoCode(), $this->_dakokuData->getNengappi(), $this->_dakokuData->getEmployeeCode(), "1");
        $stmt->bindStrValue('aspitId_01', $this->getAspitID());
        $stmt->bindStrValue('createDate_01', $this->_dakokuData->getDakokuTime());
        $stmt->bindStrValue('kigyoCode_01', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode_01', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi_01', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('aspitId_02', $this->getAspitID());
        $stmt->bindStrValue('createDate_02', $this->_dakokuData->getDakokuTime());
        $stmt->bindStrValue('kigyoCode_02', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode_02', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi_02', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('belongTenpoCode', $this->_employeeInfo->getTenpoCode());
        $stmt->bindStrValue('belongBushoCode', $this->_employeeInfo->getBushoCode());
        $stmt->bindStrValue('kigyoCode_03', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode_03', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi_03', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('belongTenpoCode_02', $this->_employeeInfo->getTenpoCode());
        $stmt->executeSql();
    }

#endregion

#region 各種打刻処理
    /**
     * 打刻データ登録処理
     *
     * @return bool
     * @throws Exception
     */
    private function updateDakokuData()
    {
        $result = KintaiCommonResultCode::ERROR_DATABASE;
        $isDeadLock = false;

        for ($i = 1; $i <= 3; $i++) {

            // デッドロック時のリトライ処理
            if ($i > 1) {
                if ($isDeadLock === false) {
                    // デッドロックでない場合はリトライせずに終了
                    break;
                }
                //リトライログの出力
                $this->logger->error('TimeRecorderDao->updateDakokuData：リトライ処理【' . $i . '回目】。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
            }

            switch ($this->_dakokuData->getDakokuKubun()) {
                case DakokuKubun::IN:
                    $result = $this->registerDakokuIn();
                    break;
                case DakokuKubun::OUT:
                    $result = $this->registerDakokuOut();
                    break;
                case DakokuKubun::STORE_IN:
                    $result = $this->registerDakokuStoreIn();
                    break;
                case DakokuKubun::STORE_OUT:
                    // 出店打刻の場合 ⇒ 処理を行わない(入店打刻とペアで処理を行う)
                    $result = $this->registerDakokuStoreOut();
                    break;
                case DakokuKubun::REST_START:
                    $result = $this->registerDakokuRest($this->_dakokuData->getDakokuTimeWithoutSec(), "", $this->_dakokuData->getRoundTime(), "");
                    break;
                case DakokuKubun::REST_END:
                    $result = $this->registerDakokuRest("", $this->_dakokuData->getDakokuTimeWithoutSec(), "", $this->_dakokuData->getRoundTime());
                    break;
                case DakokuKubun::REST_MINUTE:
                    $result = $this->registerDakokuRestMinutes($this->_dakokuData->getRestMinuteSumMinutes());
                    break;
                case DakokuKubun::COUNT1:
                case DakokuKubun::COUNT2:
                case DakokuKubun::COUNT3:
                    $result = $this->registerDakokuCount();
                    break;
                case DakokuKubun::BUSHO:
                    $result = $this->registerDakokuBusho();
                    break;
            }

            // 打刻データの処理ステータスを更新
            if ($result === KintaiCommonResultCode::FINISH) {
                $updateStatus = "9";
            } else {
                $updateStatus = "1";
            }
            try {
                switch ($this->_dakokuData->getDakokuKubun()) {
                    case DakokuKubun::STORE_IN:
                        // 入店打刻の場合 ⇒ ペアとなる出店打刻も一緒に処理フラグ更新を行う
                        $this->updateTimeRecorderStatusAll($updateStatus);

                        // B_勤怠実績Fの修正ﾌﾗｸﾞを立てる処理削除
                        //入店エラー打刻があったとしても、打刻差異ではないものとする

                        break;
                    case DakokuKubun::STORE_OUT:
                        // 出店打刻の場合 ⇒ 処理フラグを未処理のままにする(次回打刻が入店以外の場合強制的にエラー打刻となる)
                        break;
                    case DakokuKubun::OUT:
                        // 退勤打刻の場合 ⇒ 未処理の打刻データを残さないようにする
                        // 自打刻データを処理結果に応じて更新
                        $this->updateTimeRecorderStatus($updateStatus);

                        // 自打刻データ以外で未処理の打刻はエラー打刻とする
                        $this->updateTimeRecorderStatusAll("1");

                        // B_勤怠実績Fの修正ﾌﾗｸﾞを立てる処理削除(ASPから動いていなかったもよう)
                        break;

                    default :
                        //上記以外の場合 ⇒ 自打刻データは処理結果に応じて更新
                        $this->updateTimeRecorderStatus($updateStatus);

                        // B_勤怠実績Fの修正ﾌﾗｸﾞを立てる処理削除(ASPから動いていなかったもよう)
                        break;
                }
            } catch (AspitDatabaseException $e) {
                $this->logger->error('TimeRecorderDao->updateDakokuData：打刻データ処理ステータスの更新失敗。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                if ($e->getCode() === CODE_SQL_DEADLOCK) {
                    $isDeadLock = true;
                    continue;
                } else {
                    $result = KintaiCommonResultCode::ERROR_DATABASE;
                    continue;
                }
            }
            if ($result !== KintaiCommonResultCode::ERROR_DATABASE) {
                break;
            }
        }

        return $result;
    }

    /**
     * 複数打刻での共通チェック
     * 現在、[退勤]、[休憩]、[休憩支援]、[部署移動]
     * で使用
     *
     * @return string 結果CD
     */
    private function validateAllDakokuCommonCheck()
    {
        //最新の打刻と今回打刻の店舗が、異なる店舗の場合、エラー
        switch ($this->_dakokuData->getDakokuKubun()) {
            case DakokuKubun::STORE_OUT:
            case DakokuKubun::REST_START:
            case DakokuKubun::REST_END:
            case DakokuKubun::REST_MINUTE:
            case DakokuKubun::BUSHO:
                //[退勤]、[休憩支援]、[部署移動]打刻時にチェックする想定

                try {
                    if (!$this->selectExistsCheckDakokuSameTenpo()) {
                        // 対になる休憩開始時間の打刻がない場合 ⇒ 打刻マージエラー
                        $this->logger->error('TimeRecorderDao->validateAllDakokuCommonCheck：入力店舗が異なっているため登録不可。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                        return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
                    }
                } catch (AspitDatabaseException $e) {
                    $this->logger->error('TimeRecorderDao->validateAllDakokuCommonCheck：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
                    return KintaiCommonResultCode::ERROR_DATABASE;
                }
        }

        //前回の打刻が退店ではないかチェック
        switch ($this->_dakokuData->getDakokuKubun()) {
            case DakokuKubun::BUSHO:
                //[部署移動]打刻時にチェックする想定

                try {
                    if (!$this->selectExistsCheckDakokuDifferTenpo()) {
                        // 退店後に最新打刻が退店時と同じ店舗での打刻はエラー打刻 ⇒ 打刻マージエラー
                        $this->logger->error('TimeRecorderDao->validateAllDakokuCommonCheck：退店後に店舗が異なっていないため登録不可。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                        return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
                    }
                } catch (AspitDatabaseException $e) {
                    $this->logger->error('TimeRecorderDao->validateAllDakokuCommonCheck：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
                    return KintaiCommonResultCode::ERROR_DATABASE;
                }
        }

        $this->logger->debug('TimeRecorderDao->validateAllDakokuCommonCheck：チェックOK。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】入力店舗【' . $this->_dakokuData->getDakokuTenpoCode() . '】');
        return KintaiCommonResultCode::FINISH;
    }

    /**
     * 最新打刻店舗チェック(前回打刻店舗と今回打刻店舗)
     *
     * @return bool true 店舗が異ならないもしくは、異なるが出店して入店している false それ以外
     * @throws AspitDatabaseException
     */
    private function selectExistsCheckDakokuSameTenpo()
    {
        //カウントは除く
        $sql = <<<sql
SELECT * FROM (
    SELECT TOP 1 *
    FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018 WITH(NOLOCK)
    WHERE 企業CD = :kigyoCode
      AND 社員CD = :employeeCode
      AND 年月日 = :nengappi
      AND 処理ステータス = 9
      AND 打刻区分 NOT IN (8, 9, 10)
    ORDER BY 打刻日時 DESC
) AS TMP_ﾀｲﾑﾚｺｰﾀﾞｰ
WHERE TMP_ﾀｲﾑﾚｺｰﾀﾞｰ.入力店舗CD <> :tenpoCode
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('tenpoCode', $this->_dakokuData->getDakokuTenpoCode());

        //レコードを取得できた場合、エラー、取得できない場合、正常終了
        //※比較する前回の打刻がないとエラーになるため
        return !$stmt->selectExistData();
    }

    /**
     * 最新打刻店舗チェック(出店後の店舗)
     *
     * @return bool true 出店後の打刻店舗が異なる false それ以外
     * @throws AspitDatabaseException
     */
    private function selectExistsCheckDakokuDifferTenpo()
    {
        //カウントは除く
        $sql = <<<sql
SELECT * FROM (
    SELECT TOP 2 *
    FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018 WITH(NOLOCK)
    WHERE 企業CD = :kigyoCode
      AND 社員CD = :employeeCode
      AND 年月日 = :nengappi
      AND 処理ステータス <> 1
      AND 打刻区分 NOT IN (8, 9, 10)
    ORDER BY 打刻日時 DESC
) AS TMP_ﾀｲﾑﾚｺｰﾀﾞｰ
WHERE TMP_ﾀｲﾑﾚｺｰﾀﾞｰ.入力店舗CD = :tenpoCode
   AND TMP_ﾀｲﾑﾚｺｰﾀﾞｰ.打刻区分 = 4
sql;
        //最新のデータを二件取得(恐らく、現在打刻中のデータと、入店前の退店打刻)
        //その二件に現在打刻中の店舗かつ退店が含まれたらエラー
        //※部署移動でエラー打刻だった場合でも、選択部署は変更されたまま(実績などはできない)
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('tenpoCode', $this->_dakokuData->getDakokuTenpoCode());

        //レコードを取得できた場合、エラー、取得できない場合、正常終了
        //※比較する前回の打刻がないとエラーになるため
        return !$stmt->selectExistData();
    }

    /**
     * 出勤打刻処理
     *
     * @return string
     */
    private function registerDakokuIn()
    {
        try {
            // [B_勤怠実績F]データ取得
            $kintaiDakokuData = $this->selectKintaiData($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getEmployeeCode(), $this->_dakokuData->getNengappi());

            // 遅刻早退時間の計算
            $earlyDelayTime = $this->getEarlyDelayTimeByDakokuIn();

            if (!$kintaiDakokuData) {
                // データが存在しないので登録
                $this->insertBKintaiData($earlyDelayTime);
            } else {
                // データが存在するので更新
                if (!$this->canDakokuIn($kintaiDakokuData)) {
                    // 打刻マージエラー
                    $this->logger->error('TimeRecorderDao->registerDakokuIn：打刻マージエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                    return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
                }
                $this->updateBKintaiData($kintaiDakokuData["勤務種別"] === WorkKubunType::REST || $kintaiDakokuData["勤務種別"] === WorkKubunType::HOLIDAY, $earlyDelayTime);
            }

            if ($this->_dakokuData->getTenpoCode() !== $this->_dakokuData->getDakokuTenpoCode()) {
                $bushoCode = $this->_dakokuData->getBushoCode();
                if ($this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBushoCode()) {
                    $bushoCode = $this->_dakokuData->getChangeBushoCode();
                }
                // 所属店舗以外での打刻の場合 ⇒ 応援開始データ登録
                $this->registerBOuenStartData($this->_dakokuData->getDakokuTenpoCode(), $bushoCode, $this->_dakokuData->getDakokuTimeWithoutSec(), $this->_dakokuData->getRoundTime());
            } else if ($this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBushoCode()) {
                // 所属部署以外での打刻の場合 ⇒ 応援開始データ登録
                $this->registerBOuenStartData($this->_dakokuData->getDakokuTenpoCode(), $this->_dakokuData->getChangeBushoCode(), $this->_dakokuData->getDakokuTimeWithoutSec(), $this->_dakokuData->getRoundTime());
            }

            $result = KintaiCommonResultCode::FINISH;

        } catch (AspitDatabaseException $e) {
            $this->logger->error('TimeRecorderDao->registerDakokuIn：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
            $result = KintaiCommonResultCode::ERROR_DATABASE;
        }

        return $result;
    }

    /**
     * 退勤打刻処理
     *
     * @return string
     */
    private function registerDakokuOut()
    {

        try {
            // [B_勤怠実績F]データ取得
            $kintaiDakokuData = $this->selectKintaiData($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getEmployeeCode(), $this->_dakokuData->getNengappi());

            if (!$kintaiDakokuData) {
                // データが存在しないので登録
                $this->insertBKintaiData();
            } else {
                // データが存在するので更新
                if ($kintaiDakokuData["打刻退勤時間"] !== "" || $kintaiDakokuData["退勤時間"] !== "") {
                    // 退勤時間が入力済み ⇒ 打刻マージエラー
                    $this->logger->error('TimeRecorderDao->registerDakokuOut：退勤入力済みのため退勤打刻不可。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                    return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
                }

                // 遅刻早退時間の取得
                $earlyDelayTime = $this->getEarlyDelayTimeByDakokuOut($kintaiDakokuData);
                $isRestDay = $kintaiDakokuData["勤務種別"] === WorkKubunType::REST || $kintaiDakokuData["勤務種別"] === WorkKubunType::HOLIDAY;
                $this->updateBKintaiData($isRestDay, $earlyDelayTime);
                switch ($this->_dakokuData->getDakokuKubun()) {
                    case DakokuKubun::OUT :
                        $kintaiDakokuData["退勤時間"] = $this->_dakokuData->getRoundTime();
                        break;
                }
            }

            // 所属店舗・部署以外での退勤打刻・の場合 ⇒ 応援終了データ登録
            if ($this->_dakokuData->getTenpoCode() !== $this->_dakokuData->getDakokuTenpoCode() || $this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBushoCode()) {
                $this->registerBOuenEndData($this->_dakokuData->getDakokuTenpoCode(), $this->_dakokuData->getDakokuTimeWithoutSec(), $this->_dakokuData->getRoundTime());
            }

            // 自動休憩時間の登録
            $this->setAutoRestTime($kintaiDakokuData);

            // 出勤時間 >=退勤時間 ⇒ 打刻マージエラー
            if (is_null($kintaiDakokuData["打刻出勤時間"]) === false) {
                if (substr($kintaiDakokuData["打刻出勤時間"], 0, 10) === substr($this->_dakokuData->getDakokuTime(), 0, 10)
                    && $kintaiDakokuData["出勤時間"] >= $this->_dakokuData->getRoundTime()) {
                    // 打刻マージエラー
                    $this->logger->error('TimeRecorderDao->registerDakokuOut：まるめによる出勤、退勤時間不正エラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                    return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
                }
            }

            $result = KintaiCommonResultCode::FINISH;

        } catch (AspitDatabaseException $e) {
            $this->logger->error('TimeRecorderDao->registerDakokuIn：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
            $result = KintaiCommonResultCode::ERROR_DATABASE;
        }

        return $result;
    }

    /**
     * 入店打刻処理
     *
     * @return string
     * @throws Exception
     */
    private function registerDakokuStoreIn()
    {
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
   AND 年月日   = :nengappi
   AND 打刻日時 < :dakokuTime
   AND 打刻区分 NOT IN (8, 9, 10, 11)
 ORDER BY
       打刻日時 DESC
sql;
        try {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
            $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
            $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
            $stmt->bindStrValue('dakokuTime', $this->_dakokuData->getDakokuTime());

            $list = $stmt->selectArrayData();
        } catch (AspitDatabaseException $e) {
            $this->logger->error('TimeRecorderDao->registerDakokuStoreIn：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
            return KintaiCommonResultCode::ERROR_DATABASE;
        }

        if (count($list) > 0) {
            $data = $list[0];
        } else {
            $data = [];
        }

        if (count($data) === 0) {
            // 事前打刻なしの場合：エラー
            $this->logger->error('TimeRecorderDao->registerDakokuStoreIn：事前の打刻がないため、入店打刻不可。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
            return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
        } else {
            // 打刻データあり

            // ペア出店打刻かどうかチェック
            if ($data["打刻区分"] !== DakokuKubun::STORE_OUT) {
                // 打刻区分が"出店"ではない ⇒ 打刻マージエラー
                $this->logger->error('TimeRecorderDao->registerDakokuStoreIn：ペア出店打刻がないため入店打刻不可。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
            }
            if ($data["入力店舗CD"] === $this->_dakokuData->getDakokuTenpoCode()) {
                // 出店打刻を行った店舗と入店打刻を行った店舗が同じ ⇒ 打刻マージエラー
                $this->logger->error('TimeRecorderDao->registerDakokuStoreIn：ペア出店打刻と入力店舗が同じため入店打刻不可。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
            }
            // 処理ステータスが"未処理"以外 ⇒ 打刻マージエラー
            if ((int)$data["処理ステータス"] !== 0) {
                // 処理ステータスが"未処理"以外 ⇒ 打刻マージエラー
                $this->logger->error('TimeRecorderDao->registerDakokuStoreIn：ペア出店打刻の処理ステータスが未処理以外のため入店打刻不可。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
            }

            // 勤怠データの登録・更新処理

            // 変数初期化
            $storeInTime = "";  // (hh:ii)
            $storeInDakokuTime = "";    // (yyyy/MM/dd HH:ii)
            $storeOutTime = ""; // (hh:ii)
            $storeOutDakokuTime = "";   // (yyyy/MM/dd HH:ii)
            try {
                // [B_勤怠実績F]データ取得
                $kintaiDakokuData = $this->selectKintaiData($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getEmployeeCode(), $this->_dakokuData->getNengappi());

                if (!$kintaiDakokuData) {
                    // データが存在しないので登録
                    $this->insertBKintaiData();
                } else {
                    // データが存在するので更新（勤務区分が"休暇"・"休日"の場合のみ）
                    if ($kintaiDakokuData["勤務種別"] === WorkKubunType::REST || $kintaiDakokuData["勤務種別"] === WorkKubunType::HOLIDAY) {
                        $this->updateBKintaiData(true);
                    }
                }

                // 既にカウント打刻のある応援実績Fの存在確認
                // 存在した場合、時間をセットし、後々更新するようにする
                if ($this->selectExistsIrregularCountBOuenData()) {
                    $storeInTime = $this->_dakokuData->getRoundTime();
                    $storeInDakokuTime = $this->_dakokuData->getDakokuTimeWithoutSec();
                }

            } catch (AspitDatabaseException $e) {
                $this->logger->error('TimeRecorderDao->registerDakokuStoreIn：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
                return KintaiCommonResultCode::ERROR_DATABASE;
            }

            // 勤怠応援区分の設定値別に処理
            switch ($this->_employeeInfo->getKintaiOuenKubun()) {
                case "2" :
                    // 前応援込の場合
                    // 出店打刻店舗が所属店舗と異なる場合 ⇒ 応援終了の登録を行う(入店打刻時間で登録)
                    if ($data["入力店舗CD"] !== $this->_dakokuData->getTenpoCode()) {
                        $storeOutDakokuTime = $this->_dakokuData->getDakokuTimeWithoutSec();
                        $storeOutTime = $this->_dakokuData->getRoundTime();
                    }
                    // 入店打刻店舗が所属店舗と異なる場合 ⇒ 応援開始の登録を行う(入店打刻時間で登録)
                    if ($this->_dakokuData->getDakokuTenpoCode() !== $this->_dakokuData->getTenpoCode()) {
                        $storeInDakokuTime = $this->_dakokuData->getDakokuTimeWithoutSec();
                        $storeInTime = $this->_dakokuData->getRoundTime();
                    }
                    break;
                case "3" :
                    // 後応援込の場合
                    $beforeOutData = [];
                    foreach ($list as $beforeData) {
                        if ($beforeData["打刻区分"] === DakokuKubun::STORE_OUT) {
                            $beforeOutData = $beforeData;
                            break;
                        }
                    }
                    if (count($beforeOutData) <= 0) {
                        $beforeOutData = $data;
                    }

                    // 出店打刻店舗が所属店舗と異なる場合 ⇒ 応援終了の登録を行う(出店打刻時間で登録)
                    if ($data["入力店舗CD"] !== $this->_dakokuData->getTenpoCode() ||
                        $data["入力部署CD"] !== $this->_dakokuData->getBushoCode()) {
                        $storeOutDakokuTime = substr($beforeOutData["打刻日時"], 0, 16);
                        $storeOutTime = $beforeOutData["まるめ時刻"];
                    }
                    // 入店打刻店舗が所属店舗と異なる場合 ⇒ 応援開始の登録を行う(出店打刻時間で登録)
                    if ($this->_dakokuData->getDakokuTenpoCode() !== $this->_dakokuData->getTenpoCode() ||
                        $this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBushoCode()) {
                        $storeInDakokuTime = substr($beforeOutData["打刻日時"], 0, 16);
                        $storeInTime = $beforeOutData["まるめ時刻"];
                    }
                    break;
                default :
                    // その他(最新応援ﾃﾞｰﾀ優先、勤怠休憩含)の場合
                    // 休憩登録
                    $ret = $this->registerDakokuRest(substr($data["打刻日時"], 0, 16), $this->_dakokuData->getDakokuTimeWithoutSec(), $data["まるめ時刻"], $this->_dakokuData->getRoundTime(), true);
                    if ($ret !== KintaiCommonResultCode::FINISH) {
                        $this->logger->error('TimeRecorderDao->registerDakokuIn：休憩データ登録エラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                        return $ret;
                    }
                    // 出店打刻店舗が所属店舗と異なる場合 ⇒ 応援終了の登録を行う(出店打刻時間で登録)
                    if ($data["入力店舗CD"] !== $this->_dakokuData->getTenpoCode()) {
                        $storeOutDakokuTime = substr($data["打刻日時"], 0, 16);
                        $storeOutTime = $data["まるめ時刻"];
                    }
                    // 入店打刻店舗が所属店舗と異なる場合 ⇒ 応援開始の登録を行う(入店打刻時間で登録)
                    if ($this->_dakokuData->getDakokuTenpoCode() !== $this->_dakokuData->getTenpoCode() ||
                        $this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBushoCode()) {
                        $storeInDakokuTime = substr($this->_dakokuData->getDakokuTime(), 0, 16);
                        $storeInTime = $this->_dakokuData->getRoundTime();
                    }
                    break;
            }

            try {
                // 前回応援Fデータ更新
                $oldOuenDakokuData = $this->selectOuenData($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getEmployeeCode(), $this->_dakokuData->getNengappi(), $data["入力店舗CD"], $data["入力部署CD"]);
                if (count($oldOuenDakokuData) > 0) {
                    $oldBushoOuenData = [
                        "企業CD"       => $this->_dakokuData->getKigyoCode()
                        , "社員CD"     => $this->_dakokuData->getEmployeeCode()
                        , "年月日"     => $this->_dakokuData->getNengappi()
                        , "入力店舗CD" => $data["入力店舗CD"]
                        , "入力部署CD" => $data["入力部署CD"]
                        , "まるめ時刻" => $oldOuenDakokuData["応援開始時間"]
                    ];
                    $this->updateOldBushoOuenData($oldBushoOuenData, $storeOutDakokuTime, $storeOutTime);
                } else {
                    // 応援終了データ登録
                    if ($storeOutTime !== "") {
                        $this->registerBOuenEndData($data["入力店舗CD"], $storeOutDakokuTime, $storeOutTime);
                    }

                }

                // 応援開始データ登録
                if ($storeInTime !== "") {
                    $bushoCode = $this->_dakokuData->getBushoCode();
                    if ($this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBushoCode()) {
                        $bushoCode = $this->_dakokuData->getChangeBushoCode();
                    }
                    $this->registerBOuenStartData($this->_dakokuData->getDakokuTenpoCode(), $bushoCode, $storeInDakokuTime, $storeInTime);
                }
            } catch (AspitDatabaseException $e) {
                $this->logger->error('TimeRecorderDao->registerDakokuStoreIn：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
                return KintaiCommonResultCode::ERROR_DATABASE;
            }
        }

        return KintaiCommonResultCode::FINISH;
    }

    /**
     * 退店打刻処理
     *
     * @return string
     */
    private function registerDakokuStoreOut()
    {
        //退店時かつカウント打刻と同時の場合、カウント処理のみ行う
        //カウント打刻がない場合、何もしない
        if ($this->_dakokuData->getCount1() !== '0' || $this->_dakokuData->getCount2() !== '0' || $this->_dakokuData->getCount3() !== '0') {
            return $this->registerDakokuCount();
        } else {
            return KintaiCommonResultCode::FINISH;
        }
    }

    /**
     * 休憩打刻処理
     *
     * @param string  $dakokuStartTime 打刻開始時刻 (yyyy/MM/dd HH:ii)
     * @param string  $dakokuEndTime   開始時刻 (HH:ii)
     * @param string  $startTime       打刻終了時刻 (yyyy/MM/dd HH:ii)
     * @param string  $endTime         終了時刻 (HH:ii)
     * @param boolean $isSotreIn       入店からの呼び出しﾌﾗｸﾞ
     *
     * @return string 結果CD
     * @throws Exception
     */
    private function registerDakokuRest(string $dakokuStartTime, string $dakokuEndTime, string $startTime, string $endTime, bool $isSotreIn = false)
    {

        //共通チェック
        $validateAllDakokuCommonCheckResult = $this->validateAllDakokuCommonCheck();
        if ($validateAllDakokuCommonCheckResult !== KintaiCommonResultCode::FINISH) {
            return $validateAllDakokuCommonCheckResult;
        }

        try {
            // [B_勤怠実績F]データ取得
            $kintaiDakokuData = $this->selectKintaiData($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getEmployeeCode(), $this->_dakokuData->getNengappi());
        } catch (AspitDatabaseException $e) {
            $this->logger->error('TimeRecorderDao->registerDakokuRest：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
            return KintaiCommonResultCode::ERROR_DATABASE;
        }

        if (!$kintaiDakokuData) {
            try {
                // データが存在しないので登録
                $this->insertBKintaiRestData($dakokuStartTime, $dakokuEndTime, $startTime, $endTime);
            } catch (AspitDatabaseException $e) {
                $this->logger->error('TimeRecorderDao->registerDakokuRest：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
                return KintaiCommonResultCode::ERROR_DATABASE;
            }
        } else {
            // 勤怠データが存在する場合 ⇒ 更新処理を実行
            // 休憩時間の重複チェック
            if ($this->isRestTime($startTime, $kintaiDakokuData) ||
                $this->isRestTime($endTime, $kintaiDakokuData)) {
                // 休憩時間重複 ⇒ 打刻マージエラー
                $this->logger->error('TimeRecorderDao->registerDakokuRest：休憩時間重複のため休憩データ登録不可。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
            }
            // 登録対象の休憩Indexを取得
            if ($dakokuStartTime === "" && $dakokuEndTime !== "") {
                // 休憩終了時間のみの登録の場合
                $targetIdx = $this->getRestEndEnableIndex($kintaiDakokuData);
            } else {
                // 休憩開始時間の登録が必要な場合
                $targetIdx = $this->getRestStartEnableIndex($kintaiDakokuData);
            }
            if ($targetIdx === 0) {
                // これ以上の休憩登録は不可の場合 ⇒ 打刻マージエラー
                $this->logger->error('TimeRecorderDao->registerDakokuRest：休憩インデックスが最大値に達したため休憩データ登録不可。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
            }

            // 休憩終了時間登録かつ休憩時間まるめ区分が1(前)or2(後)の場合 ⇒ 休憩開始まるめ時間を取得
            if ($dakokuStartTime === "" && $dakokuEndTime !== "" &&
                ($this->_employeeInfo->getRestRoundKubun() === "1" || $this->_employeeInfo->getRestRoundKubun() === "2")) {
                if ($kintaiDakokuData["打刻休憩{$targetIdx}開始時間"] === "") {
                    // 対になる休憩開始時間の打刻がない場合 ⇒ 打刻マージエラー
                    $this->logger->error('TimeRecorderDao->registerDakokuRest：対になる休憩開始打刻が存在しないため休憩終了データ登録不可。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                    return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
                }
                // 休憩開始、終了のまるめ時間を取得
                $dakokuStartTime = $kintaiDakokuData["打刻休憩{$targetIdx}開始時間"];
                $resultRestRoundTime = $this->getRestRoundTime(substr($dakokuStartTime, 11, 5)
                    , substr($dakokuEndTime, 11, 5)
                    , $this->_employeeInfo->getRestRoundMin()
                    , $this->_employeeInfo->getRestRoundKubun()
                );
                $startTime = $resultRestRoundTime["start"];
                $endTime = $resultRestRoundTime["end"];
            }

            // 休憩時間登録処理実行
            $sql = " UPDATE B_勤怠実績F ";
            $sql .= " SET ﾕｰｻﾞID = :userId ";
            $sql .= "   , 更新日付 = :updateDate ";
            // データが存在するので更新（勤務区分が"休暇"・"休日"の場合のみ）
            if ($kintaiDakokuData["勤務種別"] === WorkKubunType::REST || $kintaiDakokuData["勤務種別"] === WorkKubunType::HOLIDAY) {
                $sql .= "   , 勤務区分     = 0 ";
            }
            if ($dakokuStartTime !== "") {
                $sql .= "   , 打刻休憩{$targetIdx}開始時間 = :dakokuStartTime ";
                $sql .= "   , 休憩{$targetIdx}開始時間 = :startTime ";
            }
            if ($dakokuEndTime !== "") {
                $sql .= "   , 打刻休憩{$targetIdx}終了時間 = :dakokuEndTime ";
                $sql .= "   , 休憩{$targetIdx}終了時間 = :EndTime ";
            }
            if ($this->_dakokuData->getTenpoCode() === $this->_dakokuData->getDakokuTenpoCode() && $this->_dakokuData->getChangeBushoCode() === $this->_dakokuData->getBushoCode()) {
                $sql .= "   , ｶｳﾝﾄ1 = ｶｳﾝﾄ1 + :count1 ";
                $sql .= "   , ｶｳﾝﾄ2 = ｶｳﾝﾄ2 + :count2 ";
                $sql .= "   , ｶｳﾝﾄ3 = ｶｳﾝﾄ3 + :count3 ";
            }
            $sql .= " WHERE 企業CD = :kigyoCode ";
            $sql .= "   AND 社員CD = :employeeCode ";
            $sql .= "   AND 年月日 = :nengappi ";

            try {
                $stmt = $this->prepare($sql);
                if ($dakokuStartTime !== "") {
                    $stmt->bindStrValue('dakokuStartTime', $dakokuStartTime);
                    $stmt->bindStrValue('startTime', $startTime);
                }
                if ($dakokuEndTime !== "") {
                    $stmt->bindStrValue('dakokuEndTime', $dakokuEndTime);
                    $stmt->bindStrValue('EndTime', $endTime);
                }
                if ($this->_dakokuData->getTenpoCode() === $this->_dakokuData->getDakokuTenpoCode() && $this->_dakokuData->getChangeBushoCode() === $this->_dakokuData->getBushoCode()) {
                    $stmt->bindStrValue('count1', $this->_dakokuData->getCount1());
                    $stmt->bindStrValue('count2', $this->_dakokuData->getCount2());
                    $stmt->bindStrValue('count3', $this->_dakokuData->getCount3());
                }
                $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
                $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
                $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
                $stmt->bindStrValue('userId', $this->_dakokuData->getUserId());
                $stmt->bindStrValue('updateDate', $this->_dakokuData->getDakokuTime());

                //SQL実行
                $stmt->executeSql();
            } catch (AspitDatabaseException $e) {
                $this->logger->error('TimeRecorderDao->registerDakokuRest：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
                return KintaiCommonResultCode::ERROR_DATABASE;
            }
        }

        // 応援先（別店舗）での打刻の場合は応援Fの登録・更新
        $isOuenInserted = false;
        if ($isSotreIn === false) {
            if ($this->_dakokuData->getDakokuTenpoCode() !== $this->_dakokuData->getTenpoCode()) {
                try {
                    // [B_応援実績F]データ取得
                    $ouenDakokuData = $this->selectOuenData($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getEmployeeCode(), $this->_dakokuData->getNengappi());
                    $bushoCode = $this->_dakokuData->getBeforeBushoCode();
                    if ($this->_dakokuData->getChangeBushoCode() !== $this->_employeeInfo->getBushoCode()) {
                        $bushoCode = $this->_dakokuData->getChangeBushoCode();
                    }

                    if (!$ouenDakokuData) {
                        // データが存在しないので登録
                        $this->insertBOuenData($this->_dakokuData->getDakokuTenpoCode()
                            , $bushoCode
                            , $this->_dakokuData->getDakokuTimeWithoutSec()
                            , $this->_dakokuData->getRoundTime()
                            , ""
                            , ""
                            , $this->_dakokuData->getCount1()
                            , $this->_dakokuData->getCount2()
                            , $this->_dakokuData->getCount3()
                        );
                        // 新応援F登録済み
                        $isOuenInserted = true;
                    } else {
                        // データが存在するので更新
                        $this->updateBOuenCount(
                            $bushoCode
                            , $this->_dakokuData->getCount1()
                            , $this->_dakokuData->getCount2()
                            , $this->_dakokuData->getCount3()
                        );
                    }
                } catch (AspitDatabaseException $e) {
                    $this->logger->error('TimeRecorderDao->registerDakokuRest：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
                    return KintaiCommonResultCode::ERROR_DATABASE;
                }
            }

            // 部署移動がある打刻の場合は前回の応援Fの更新・新応援Fの登録
            if ($this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBeforeBushoCode() || $this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBushoCode()) {
                try {
                    // 応援データ未登録、かつ、（所属部署の打刻でない、または、所属店舗での打刻でない）
                    if ($isOuenInserted === false && ($this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBushoCode() || $this->_dakokuData->getDakokuTenpoCode() !== $this->_dakokuData->getTenpoCode())) {
                        if ($this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBeforeBushoCode()) {
                            // 新応援Fデータの登録
                            $this->insertBOuenData($this->_dakokuData->getDakokuTenpoCode()
                                , $this->_dakokuData->getChangeBushoCode()
                                , $this->_dakokuData->getDakokuTimeWithoutSec()
                                , $this->_dakokuData->getRoundTime()
                                , ""
                                , ""
                                , $this->_dakokuData->getCount1()
                                , $this->_dakokuData->getCount2()
                                , $this->_dakokuData->getCount3()
                            );
                        }
                    }

                    // 前回応援Fデータ更新
                    if ($this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBeforeBushoCode()) {
                        $oldOuenDakokuData = $this->selectOuenData($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getEmployeeCode(), $this->_dakokuData->getNengappi(), $this->_dakokuData->getDakokuTenpoCode(), $this->_dakokuData->getBeforeBushoCode());
                        if (count($oldOuenDakokuData) > 0) {
                            $oldBushoOuenData = [
                                "企業CD"       => $this->_dakokuData->getKigyoCode()
                                , "社員CD"     => $this->_dakokuData->getEmployeeCode()
                                , "年月日"     => $this->_dakokuData->getNengappi()
                                , "入力店舗CD" => $this->_dakokuData->getDakokuTenpoCode()
                                , "入力部署CD" => $this->_dakokuData->getBeforeBushoCode()
                                , "まるめ時刻" => $oldOuenDakokuData["応援開始時間"]
                            ];
                            $this->updateOldBushoOuenData($oldBushoOuenData);
                        }
                    }
                } catch (AspitDatabaseException $e) {
                    $this->logger->error('TimeRecorderDao->registerDakokuRest：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
                    return KintaiCommonResultCode::ERROR_DATABASE;
                }
            }
        }

        return KintaiCommonResultCode::FINISH;
    }

    /**
     * 休憩支援打刻処理
     *
     * @param string $minutes 休憩分数
     * @return string
     * @throws Exception
     */
    private function registerDakokuRestMinutes(string $minutes)
    {

        //共通チェック
        $validateAllDakokuCommonCheckResult = $this->validateAllDakokuCommonCheck();
        if ($validateAllDakokuCommonCheckResult !== KintaiCommonResultCode::FINISH) {
            return $validateAllDakokuCommonCheckResult;
        }

        // 打刻休憩開始時間 ⇒ 打刻時間(yyyy/MM/dd HH:ii)
        $dakokuStartTime = $this->_dakokuData->getDakokuTime();
        // 打刻時間から指定分数進めた時間を取得
        $dakokuEndTime = date_create($dakokuStartTime)->modify($minutes . " min");

        if ($this->_employeeInfo->getRestRoundKubun() === "1" || $this->_employeeInfo->getRestRoundKubun() === "2") {
            // 休憩開始、終了のまるめ時間を取得
            $resultRestRoundTime = $this->getRestRoundTime(substr($dakokuStartTime, 11, 5)
                , $dakokuEndTime->format("H:i")
                , $this->_employeeInfo->getRestRoundMin()
                , $this->_employeeInfo->getRestRoundKubun()
            );
        } else {
            // 休憩開始時間 ⇒ まるめ時間(HH:ii)
            $resultRestRoundTime["start"] = $this->_dakokuData->getRoundTime();
            // 休憩終了時間 ⇒ まるめ時間から指定分数を進めた時間(HH:ii)
            $resultRestRoundTime["end"] = date_create($this->_dakokuData->getNengappi() . " " . $this->_dakokuData->getRoundTime() . ":00")->modify($minutes . " min")->format("H:i");
        }

        // 休憩時間登録処理実行
        return $this->registerDakokuRest($this->_dakokuData->getDakokuTimeWithoutSec(), $dakokuEndTime->format("Y/m/d H:i"), $resultRestRoundTime["start"], $resultRestRoundTime["end"]);

    }

    /**
     * カウント打刻処理
     *
     * @return string
     */
    private function registerDakokuCount()
    {

        try {

            // [B_勤怠実績F]データ取得
            $kintaiDakokuData = $this->selectKintaiData($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getEmployeeCode(), $this->_dakokuData->getNengappi());

            if (!$kintaiDakokuData) {
                // データが存在しないので登録
                $this->insertBKintaiData();
            } else {
                // データが存在するので更新
                $this->updateBKintaiData($kintaiDakokuData["勤務種別"] === WorkKubunType::REST || $kintaiDakokuData["勤務種別"] === WorkKubunType::HOLIDAY);
            }

            // 応援先（別店舗）での打刻の場合は応援Fの登録・更新
            $isOuenInserted = false;
            if ($this->_dakokuData->getDakokuTenpoCode() !== $this->_dakokuData->getTenpoCode()) {
                try {
                    // [B_応援実績F]データ取得
                    $ouenDakokuData = $this->selectOuenData($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getEmployeeCode(), $this->_dakokuData->getNengappi(), $this->_dakokuData->getDakokuTenpoCode(), $this->_dakokuData->getChangeBushoCode());
                    $bushoCode = $this->_dakokuData->getBushoCode();
                    if ($this->_dakokuData->getChangeBushoCode() !== $this->_employeeInfo->getBushoCode()) {
                        $bushoCode = $this->_dakokuData->getChangeBushoCode();
                    }

                    if (!$ouenDakokuData) {
                        // データが存在しないので登録
                        // 出勤データが存在しない場合は応援開始時刻を'99:99'で登録する（次に出勤・入店打刻時の時間でUPDATEする）
                        $this->insertBOuenData($this->_dakokuData->getDakokuTenpoCode()
                            , $bushoCode
                            , "99:99"
                            , "99:99"
                            , ""
                            , ""
                            , $this->_dakokuData->getCount1()
                            , $this->_dakokuData->getCount2()
                            , $this->_dakokuData->getCount3()
                        );
                    } else {

                        // データが存在するので更新
                        $this->updateBOuenCount(
                            $bushoCode
                            , $this->_dakokuData->getCount1()
                            , $this->_dakokuData->getCount2()
                            , $this->_dakokuData->getCount3()
                        );
                    }
                    // 新応援F登録済み
                    $isOuenInserted = true;
                } catch (AspitDatabaseException $e) {
                    $this->logger->error('TimeRecorderDao->registerDakokuCount：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
                    return KintaiCommonResultCode::ERROR_DATABASE;
                }
            }

            // 部署移動がある打刻の場合は前回の応援Fの更新・新応援Fの登録
            if ($this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBeforeBushoCode() || $this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBushoCode()) {
                try {
                    // 応援データ未登録、かつ、（所属部署の打刻でない、または、所属店舗での打刻でない）
                    if ($isOuenInserted === false && ($this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBushoCode() || $this->_dakokuData->getDakokuTenpoCode() !== $this->_dakokuData->getTenpoCode())) {
                        if ($this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBeforeBushoCode()) {
                            // 新応援Fデータの登録
                            $this->insertBOuenData($this->_dakokuData->getDakokuTenpoCode()
                                , $this->_dakokuData->getChangeBushoCode()
                                , $this->_dakokuData->getDakokuTimeWithoutSec()
                                , $this->_dakokuData->getRoundTime()
                                , ""
                                , ""
                                , $this->_dakokuData->getCount1()
                                , $this->_dakokuData->getCount2()
                                , $this->_dakokuData->getCount3()
                            );
                        } else {
                            // 既存データのカウントを更新
                            $this->updateBOuenCount(
                                $this->_dakokuData->getChangeBushoCode()
                                , $this->_dakokuData->getCount1()
                                , $this->_dakokuData->getCount2()
                                , $this->_dakokuData->getCount3()
                            );
                        }
                    }

                    // 前回応援Fデータ更新
                    if ($this->_dakokuData->getChangeBushoCode() !== $this->_dakokuData->getBeforeBushoCode()) {
                        $oldOuenDakokuData = $this->selectOuenData($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getEmployeeCode(), $this->_dakokuData->getNengappi(), $this->_dakokuData->getDakokuTenpoCode(), $this->_dakokuData->getBeforeBushoCode());
                        if (count($oldOuenDakokuData) > 0) {
                            $oldBushoOuenData = [
                                "企業CD"       => $this->_dakokuData->getKigyoCode()
                                , "社員CD"     => $this->_dakokuData->getEmployeeCode()
                                , "年月日"     => $this->_dakokuData->getNengappi()
                                , "入力店舗CD" => $this->_dakokuData->getDakokuTenpoCode()
                                , "入力部署CD" => $this->_dakokuData->getBeforeBushoCode()
                                , "まるめ時刻" => $oldOuenDakokuData["応援開始時間"]
                            ];
                            $this->updateOldBushoOuenData($oldBushoOuenData);
                        }
                    }

                } catch (AspitDatabaseException $e) {
                    $this->logger->error('TimeRecorderDao->registerDakokuCount：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
                    return KintaiCommonResultCode::ERROR_DATABASE;
                }
            }

            $result = KintaiCommonResultCode::FINISH;

        } catch (AspitDatabaseException $e) {
            $this->logger->error('TimeRecorderDao->registerDakokuCount：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
            $result = KintaiCommonResultCode::ERROR_DATABASE;
        }

        return $result;
    }

    /**
     * 部署移動打刻処理
     *
     * @return string
     */
    private function registerDakokuBusho()
    {

        //共通チェック
        $validateAllDakokuCommonCheckResult = $this->validateAllDakokuCommonCheck();
        if ($validateAllDakokuCommonCheckResult !== KintaiCommonResultCode::FINISH) {
            return $validateAllDakokuCommonCheckResult;
        }

        $sql = <<<sql
SELECT TOP 1
       企業CD
     , 社員CD
     , 年月日
     , 打刻日時
     , 打刻区分
     , 入力店舗CD
     , 入力部署CD
     , まるめ時刻
     , 処理ステータス
  FROM B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
 WHERE 企業CD   = :kigyoCode
   AND 社員CD   = :employeeCode
   AND 年月日   = :nengappi
   AND 打刻日時 < :dakokuTime
   AND 打刻区分 NOT IN (8, 9, 10)
   AND 処理ステータス <> 1
 ORDER BY
       打刻日時 DESC
sql;
        try {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
            $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
            $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
            $stmt->bindStrValue('dakokuTime', $this->_dakokuData->getDakokuTime());

            $data = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $data = [];
        } catch (AspitDatabaseException $e) {
            $this->logger->error('TimeRecorderDao->registerDakokuBusho：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
            return KintaiCommonResultCode::ERROR_DATABASE;
        }

        //最初に部署移動不可、その後に部署移動を入れても不可
        if (count($data) === 0) {
            // 事前打刻なしの場合：エラー
            $this->logger->error('TimeRecorderDao->registerDakokuBusho：事前の打刻がないため、部署移動打刻不可。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
            return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
        } else {
            // 打刻データあり

            // 直近の打刻部署を確認
            if ($data["入力店舗CD"] === $this->_dakokuData->getDakokuTenpoCode() && $data["入力部署CD"] === $this->_dakokuData->getChangeBushoCode()) {
                // 同一部署を選択 ⇒ 打刻マージエラー
                $this->logger->error('TimeRecorderDao->registerDakokuBusho：直近の打刻と同じ部署を選択しています。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
            }
//            // 休憩中や退店中の打刻か確認
//            if ($data["打刻区分"] === DakokuKubun::STORE_OUT || $data["打刻区分"] === DakokuKubun::REST_START ) {
//                // 打刻区分が"出店"、"休憩開始"である ⇒ 打刻マージエラー
//                $this->logger->error('TimeRecorderDao->registerDakokuBusho：ペア出店打刻がないため入店打刻不可。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
//                return KintaiCommonResultCode::ERROR_CAN_NOT_MERGE;
//            }

            // 勤怠データの登録・更新処理
            try {
                // [B_勤怠実績F]データ取得
                $kintaiDakokuData = $this->selectKintaiData($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getEmployeeCode(), $this->_dakokuData->getNengappi());

                if (!$kintaiDakokuData) {
                    // データが存在しないので登録
                    $this->insertBKintaiData();
                } else {
                    $this->updateBKintaiData($kintaiDakokuData["勤務種別"] === WorkKubunType::REST || $kintaiDakokuData["勤務種別"] === WorkKubunType::HOLIDAY);
                }
            } catch (AspitDatabaseException $e) {
                $this->logger->error('TimeRecorderDao->registerDakokuBusho：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
                return KintaiCommonResultCode::ERROR_DATABASE;
            }

            // 応援データの登録・更新処理
            try {
                // 直近の応援・部署移動データの更新
                if ($data) {
                    if ($data["入力店舗CD"] !== $this->_employeeInfo->getTenpoCode() || $data["入力部署CD"] !== $this->_employeeInfo->getBushoCode()) {
                        $this->updateOldBushoOuenData($data);
                    }
                }

                // 部署移動データの登録
                if ($this->_dakokuData->getDakokuTenpoCode() !== $this->_employeeInfo->getTenpoCode() || $this->_dakokuData->getChangeBushoCode() !== $this->_employeeInfo->getBushoCode()) {
                    $this->insertNewBushoOuenData();
                }

            } catch (AspitDatabaseException $e) {
                $this->logger->error('TimeRecorderDao->registerDakokuBusho：DBエラー。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】' . 'エラー内容：' . $e->getMessage());
                return KintaiCommonResultCode::ERROR_DATABASE;
            }
        }

        return KintaiCommonResultCode::FINISH;
    }

#endregion


#region 打刻データ操作
    /**
     * [B_勤怠実績F]の登録処理
     * \vbs_dakoku\InsertKintaiDataより移植
     *
     * @param string $earlyDelayTime 遅刻早退時間（出勤打刻時のみセット）
     *
     * @throws AspitDatabaseException
     */
    private function insertBKintaiData(string $earlyDelayTime = "")
    {
        $updateWorkKubun = "0";
        if ($earlyDelayTime !== "" && $earlyDelayTime > 0) {
            $updateWorkKubun = $this->selectEarlyDelayWorkKubun($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getTenpoCode());
        }

        $sql = <<<sql
 INSERT INTO B_勤怠実績F (
       企業CD
     , 社員CD
     , 年月日
     , 店舗CD
     , 部署CD
     , 勤務区分
     , 入力店舗CD
     , ﾕｰｻﾞID
     , 更新日付
     , 打刻出勤時間
     , 出勤時間
     , 打刻退勤時間
     , 退勤時間
     , ｶｳﾝﾄ1
     , ｶｳﾝﾄ2
     , ｶｳﾝﾄ3
     , 遅刻早退時間
     , 表示用社員CD
     , 社員区分
     , 氏名
     , 備考
) VALUES (
       :kigyoCode
     , :employeeCode
     , :nengappi
     , :tenpoCode
     , :bushoCode
     , :workKubun
     , :inputTenpoCode
     , :userId
     , :createDate
     , :dakokuStartTime
     , :startTime
     , :dakokuEndTime
     , :EndTime
     , :count1
     , :count2
     , :count3
     , :earlyDelayTime
     , :displayEmployeeCode
     , :employeeKubun
     , :employeeName
     , ''
)
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('tenpoCode', $this->_dakokuData->getTenpoCode());
        $stmt->bindStrValue('bushoCode', $this->_dakokuData->getBushoCode());
        $stmt->bindStrValue('inputTenpoCode', $this->_employeeInfo->getTenpoCode());
        $stmt->bindStrValue('displayEmployeeCode', $this->_employeeInfo->getShainCodeForDisplay());
        $stmt->bindStrValue('employeeKubun', $this->_employeeInfo->getShainKubun());
        $stmt->bindStrValue('employeeName', $this->_employeeInfo->getShainName());
        $stmt->bindStrValue('userId', $this->_dakokuData->getUserId());
        $stmt->bindStrValue('createDate', $this->_dakokuData->getDakokuTime());
        if ($this->_dakokuData->getTenpoCode() === $this->_dakokuData->getDakokuTenpoCode() && $this->_dakokuData->getChangeBushoCode() === $this->_dakokuData->getBushoCode()) {
            $stmt->bindStrValue('count1', $this->_dakokuData->getCount1());
            $stmt->bindStrValue('count2', $this->_dakokuData->getCount2());
            $stmt->bindStrValue('count3', $this->_dakokuData->getCount3());
        } else {
            $stmt->bindStrValue('count1', "0");
            $stmt->bindStrValue('count2', "0");
            $stmt->bindStrValue('count3', "0");
        }

        switch ($this->_dakokuData->getDakokuKubun()) {
            case DakokuKubun::IN :
                $stmt->bindStrValue('dakokuStartTime', $this->_dakokuData->getDakokuTimeWithoutSec());
                $stmt->bindStrValue('startTime', $this->_dakokuData->getRoundTime());
                $stmt->bindStrValue('dakokuEndTime', "");
                $stmt->bindStrValue('EndTime', "");
                break;
            case DakokuKubun::OUT :
                $stmt->bindStrValue('dakokuStartTime', "");
                $stmt->bindStrValue('startTime', "");
                $stmt->bindStrValue('dakokuEndTime', $this->_dakokuData->getDakokuTimeWithoutSec());
                $stmt->bindStrValue('EndTime', $this->_dakokuData->getRoundTime());
                break;
            case DakokuKubun::STORE_IN :
            case DakokuKubun::STORE_OUT :
            case DakokuKubun::COUNT1 :
            case DakokuKubun::COUNT2 :
            case DakokuKubun::COUNT3 :
            case DakokuKubun::BUSHO :
                $stmt->bindStrValue('dakokuStartTime', "");
                $stmt->bindStrValue('startTime', "");
                $stmt->bindStrValue('dakokuEndTime', "");
                $stmt->bindStrValue('EndTime', "");
                break;
        }

        if ($this->_dakokuData->getDakokuKubun() === DakokuKubun::IN && $earlyDelayTime !== "" && $earlyDelayTime > 0) {
            // 出勤かつ遅刻早退の場合
            $stmt->bindIntValue('workKubun', $updateWorkKubun);
            $stmt->bindStrValue('earlyDelayTime', $earlyDelayTime);

        } else {
            // 上記以外は通常の出勤
            $stmt->bindIntValue('workKubun', 0);
            $stmt->bindStrValue('earlyDelayTime', "0");
        }

        //SQL実行
        $stmt->executeSql();

    }

    /**
     * [B_勤怠実績F]更新処理
     * \vbs_dakoku\UpdateKintaiDataより移植
     *
     * @param bool   $isRestDay      True:休暇 false:休暇でない
     * @param string $earlyDelayTime 遅刻早退時間（退勤打刻時のみセット）
     * @throws AspitDatabaseException
     */
    private function updateBKintaiData(bool $isRestDay, string $earlyDelayTime = "")
    {
        $updateWorkKubun = "0";
        if ($earlyDelayTime !== "" && $earlyDelayTime > 0) {
            $updateWorkKubun = $this->selectEarlyDelayWorkKubun($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getTenpoCode());
        }

        $sql = " UPDATE [B_勤怠実績F] ";
        $sql .= " SET ";
        $sql .= "       店舗CD = :tenpoCode";
        $sql .= "     , 部署CD = :bushoCode";
        $sql .= "     , ﾕｰｻﾞID = :userId";
        $sql .= "     , 更新日付 = :createDate";
        if ($this->_dakokuData->getTenpoCode() === $this->_dakokuData->getDakokuTenpoCode() && $this->_dakokuData->getChangeBushoCode() === $this->_dakokuData->getBushoCode()) {
            $sql .= "     , ｶｳﾝﾄ1 = ｶｳﾝﾄ1 + :count1 ";
            $sql .= "     , ｶｳﾝﾄ2 = ｶｳﾝﾄ2 + :count2 ";
            $sql .= "     , ｶｳﾝﾄ3 = ｶｳﾝﾄ3 + :count3 ";
        }
        switch ($this->_dakokuData->getDakokuKubun()) {
            case DakokuKubun::IN :
                $sql .= "     , 打刻出勤時間 = :dakokuTime ";
                $sql .= "     , 出勤時間 = :roundTime ";
                break;
            case DakokuKubun::OUT :
                $sql .= "     , 打刻退勤時間 = :dakokuTime ";
                $sql .= "     , 退勤時間 = :roundTime ";
                break;
        }
        if (($this->_dakokuData->getDakokuKubun() === DakokuKubun::IN || $this->_dakokuData->getDakokuKubun() === DakokuKubun::OUT) && $earlyDelayTime !== "" && $earlyDelayTime > 0) {
            $sql .= "     , 勤務区分 = :workKubun ";
            $sql .= "     , 遅刻早退時間 = 遅刻早退時間 + :earlyDelayTime ";

        } else if ($isRestDay) {
            $sql .= "     , 勤務区分 = 0";
        }
        $sql .= " WHERE ";
        $sql .= "     企業CD = :kigyoCode ";
        $sql .= " AND 社員CD = :employeeCode ";
        $sql .= " AND 年月日 = :nengappi ";

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('tenpoCode', $this->_employeeInfo->getTenpoCode());
        $stmt->bindStrValue('bushoCode', $this->_employeeInfo->getBushoCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('userId', $this->_dakokuData->getUserId());
        $stmt->bindStrValue('createDate', $this->_dakokuData->getDakokuTime());
        if ($this->_dakokuData->getTenpoCode() === $this->_dakokuData->getDakokuTenpoCode() && $this->_dakokuData->getChangeBushoCode() === $this->_dakokuData->getBushoCode()) {
            $stmt->bindStrValue('count1', $this->_dakokuData->getCount1());
            $stmt->bindStrValue('count2', $this->_dakokuData->getCount2());
            $stmt->bindStrValue('count3', $this->_dakokuData->getCount3());
        }
        switch ($this->_dakokuData->getDakokuKubun()) {
            case DakokuKubun::IN :
            case DakokuKubun::OUT :
                $stmt->bindStrValue('dakokuTime', $this->_dakokuData->getDakokuTimeWithoutSec());
                $stmt->bindStrValue('roundTime', $this->_dakokuData->getRoundTime());
                break;
        }
        if (($this->_dakokuData->getDakokuKubun() === DakokuKubun::IN || $this->_dakokuData->getDakokuKubun() === DakokuKubun::OUT) && $earlyDelayTime !== "" && $earlyDelayTime > 0) {
            // 出勤または退勤、かつ遅刻早退の場合
            $stmt->bindIntValue('workKubun', $updateWorkKubun);
            $stmt->bindStrValue('earlyDelayTime', $earlyDelayTime);
        }

        //SQL実行
        $stmt->executeSql();
    }

    /**
     *  [B_応援実績F]登録処理
     * \vbs_dakoku\RegistOuenStartより移植
     *
     * @param string $ouenTenpoCode   応援先店舗CD
     * @param string $ouenBushoCode   応援先部署CD
     * @param string $dakokuStartTime 打刻応援開始時間(YYYY/MM/DD HH:MM)
     * @param string $startTime       応援開始時間(HH:MM)
     * @param bool   $lockFlg         ロックﾌﾗｸﾞ
     * @throws AspitDatabaseException
     */
    private function registerBOuenStartData(string $ouenTenpoCode, string $ouenBushoCode, string $dakokuStartTime, string $startTime, bool $lockFlg = true)
    {
        /** @noinspection SqlResolve */
        $sql = <<<sql
SELECT TOP 1
       応援開始時間
  FROM B_応援実績F WITH (ROWLOCK, UPDLOCK)
 WHERE 企業CD = :kigyoCode
   AND 店舗CD = :tenpoCode
   AND 部署CD = :bushoCode
   AND 社員CD = :employeeCode
   AND 年月日 = :nengappi
   AND 応援開始時間 IN (:ouenStartTime, '99:99')
 ORDER BY 応援開始時間
sql;
        if (!$lockFlg) {
            $sql = str_replace("WITH (ROWLOCK, UPDLOCK)", "", $sql);
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('tenpoCode', $ouenTenpoCode);
        $stmt->bindStrValue('bushoCode', $ouenBushoCode);
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('ouenStartTime', $startTime);
        try {
            $data = $stmt->selectFirstData();

            //SQL実行
            if ($data !== '99:99') {
                // 重複データあり
                $this->logger->error('TimeRecorderDao->registerBOuenStartData：同一応援データが既に存在する。従業員【' . $this->_dakokuData->getEmployeeCode() . '】企業【' . $this->_dakokuData->getKigyoCode() . '】打刻時刻【' . $this->_dakokuData->getDakokuTime() . '】');
                return;
            } else {
                //'99:99'の応援データへの更新をかける
                $updateData = [
                    'dakokuStoreInTime' => $dakokuStartTime,
                    'storeInTime'       => $startTime,
                    'count1'            => $this->_dakokuData->getCount1(),
                    'count2'            => $this->_dakokuData->getCount2(),
                    'count3'            => $this->_dakokuData->getCount3(),
                ];
                $this->updateIrregularCountBOuenData($updateData);
            }
        } catch (AspitNoRecordException $e) {
            // [B_応援実績F]登録処理
            $this->insertBOuenData($ouenTenpoCode
                , $ouenBushoCode
                , $dakokuStartTime
                , $startTime
                , ""
                , ""
                , $this->_dakokuData->getCount1()
                , $this->_dakokuData->getCount2()
                , $this->_dakokuData->getCount3()
            );
        }

    }

    /**
     *  [B_応援実績F]応援終了登録処理
     * \vbs_dakoku\RegistOuenEndより移植
     *
     * @param string $ouenTenpoCode 応援先店舗CD
     * @param string $dakokuEndTime 打刻応援終了時間(YYYY/MM/DD HH:MM)
     * @param string $endTime       応援終了時間(HH:MM)
     * @param bool   $lockFlg       ロックﾌﾗｸﾞ
     * @throws AspitDatabaseException
     */
    private function registerBOuenEndData(string $ouenTenpoCode, string $dakokuEndTime, string $endTime, bool $lockFlg = true)
    {
        /** @noinspection SqlResolve */
        $sql = <<<sql
SELECT TOP 1
       B_応援実績F.店舗CD
     , B_応援実績F.応援終了時間
     , IsNull(B_応援実績F.打刻応援終了時間, '') AS 打刻応援終了時間
     , 応援開始時間
     , CASE WHEN ISNULL(B_勤怠実績F.出勤時間,'') <> ''
            THEN B_勤怠実績F.出勤時間
            ELSE :switchTime_1 END AS 開始時間
  FROM B_応援実績F WITH (ROWLOCK, UPDLOCK)
  LEFT JOIN B_勤怠実績F
    ON B_応援実績F.企業CD = B_勤怠実績F.企業CD
   AND B_応援実績F.社員CD = B_勤怠実績F.社員CD
   AND B_応援実績F.年月日 = B_勤怠実績F.年月日
 WHERE B_応援実績F.企業CD = :kigyoCode
   AND B_応援実績F.社員CD = :employeeCode
   AND B_応援実績F.年月日 = :nengappi
   AND B_応援実績F.応援開始時間 <> ''
 ORDER BY
       CASE WHEN 応援開始時間
                 < CASE WHEN ISNULL(B_勤怠実績F.出勤時間,'') <> ''
                        THEN B_勤怠実績F.出勤時間
                        ELSE :switchTime_2 END
            THEN 'a' + 応援開始時間
            ELSE 応援開始時間
        END DESC
sql;
        if (!$lockFlg) {
            $sql = str_replace("WITH (ROWLOCK, UPDLOCK)", "", $sql);
        }

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('switchTime_1', $this->_dakokuData->getSwitchTime());
        $stmt->bindStrValue('switchTime_2', $this->_dakokuData->getSwitchTime());

        //SQL実行
        $targetStartTime = "";
        try {
            $ret = $stmt->selectFirstRow();
            if ($ret["店舗CD"] === $ouenTenpoCode &&
                $ret["応援終了時間"] === "" && $ret["打刻応援終了時間"] === "") {
                if ($ret["応援開始時間"] === '99:99') {
                    //99:99はdate型にできないため、先に処理
                    $targetStartTime = $ret["応援開始時間"];
                } elseif (DateTimeUtility::compareTime($ret["開始時間"], $ret["応援開始時間"], $endTime) <= 0) {
                    // 店舗CDが一致 AND 終了時間が未入力 AND 終了時間が未打刻 AND 開始時間が終了時間より前⇒ 終了セット対象の応援Fと判断
                    $targetStartTime = $ret["応援開始時間"];
                }
            }
        } catch (AspitNoRecordException $e) {
            // 最新応援Fなし ⇒ 終了セット対象の応援Fなし
            $targetStartTime = "";
        }

        // 応援データの登録/更新処理を実行
        if ($targetStartTime !== "") {
            $sql = <<<sql
UPDATE B_応援実績F WITH (ROWLOCK, UPDLOCK)
   SET 応援終了時間     = :endTime
     , 打刻応援終了時間 = :dakokuEndTime
     , ｶｳﾝﾄ1    = ｶｳﾝﾄ1 + :count1
     , ｶｳﾝﾄ2    = ｶｳﾝﾄ2 + :count2
     , ｶｳﾝﾄ3    = ｶｳﾝﾄ3 + :count3
     , ﾕｰｻﾞID           = :userId
     , 更新日付         = :updateDate
 WHERE 企業CD      = :kigyoCode
   AND 社員CD      = :employeeCode
   AND 年月日      = :nengappi
   AND 応援開始時間 = :targetStartTime
   AND 応援終了時間 = ''
sql;
            if (!$lockFlg) {
                $sql = str_replace("WITH (ROWLOCK, UPDLOCK)", "", $sql);
            }

            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('endTime', $endTime);
            $stmt->bindStrValue('dakokuEndTime', $dakokuEndTime);
            $stmt->bindStrValue('count1', $this->_dakokuData->getCount1());
            $stmt->bindStrValue('count2', $this->_dakokuData->getCount2());
            $stmt->bindStrValue('count3', $this->_dakokuData->getCount3());
            $stmt->bindStrValue('userId', $this->_dakokuData->getUserId());
            $stmt->bindStrValue('updateDate', $this->_dakokuData->getDakokuTime());
            $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
            $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
            $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
            $stmt->bindStrValue('targetStartTime', $targetStartTime);

            $stmt->executeSql();

        } else {
            // [B_応援実績F]登録
            $this->insertBOuenData($ouenTenpoCode
                , $this->_dakokuData->getChangeBushoCode()
                , ""
                , ""
                , $dakokuEndTime
                , $endTime
                , $this->_dakokuData->getCount1()
                , $this->_dakokuData->getCount2()
                , $this->_dakokuData->getCount3()
            );
        }
    }

    /**
     * [B_応援実績F]登録処理
     *
     * @param string $tenpoCode       登録店舗CD
     * @param string $bushoCode       登録部署CD
     * @param string $dakokuStartTime 打刻開始時刻
     * @param string $startTime       開始時刻
     * @param string $dakokuEndTime   打刻終了時刻
     * @param string $endTime         終了時刻
     * @param string $count1          カウント１
     * @param string $count2          カウント２
     * @param string $count3          カウント３
     * @throws AspitDatabaseException
     */
    private function insertBOuenData(string $tenpoCode, string $bushoCode, string $dakokuStartTime, string $startTime, string $dakokuEndTime, string $endTime, string $count1 = "0", string $count2 = "0", string $count3 = "0")
    {
        $sql = <<<sql
 INSERT INTO B_応援実績F
      ( 企業CD
      , 社員CD
      , 年月日
      , 店舗CD
      , 部署CD
      , 打刻応援開始時間
      , 打刻応援終了時間
      , 応援開始時間
      , 応援終了時間
      , ｶｳﾝﾄ1
      , ｶｳﾝﾄ2
      , ｶｳﾝﾄ3
      , 応援交通費
      , 交通費支払元
      , ﾕｰｻﾞID
      , 更新日付
 )
 SELECT
        :kigyoCode
      , :employeeCode
      , :nengappi
      , :tenpoCode
      , :bushoCode
      , :dakokuStartTime
      , :dakokuEndTime
      , :startTime
      , :endTime
      , :count1
      , :count2
      , :count3
      , ISNULL(従業員別応援先店舗.応援交通費, 0) AS 応援交通費
      , 従業員別応援先店舗.交通費支払元
      , :userId
      , :createDate
 FROM
     M_従業員別応援先店舗 AS 従業員別応援先店舗
 WHERE
     従業員別応援先店舗.企業CD = :kigyoCode_02
 AND 従業員別応援先店舗.社員CD = :employeeCode_02
 AND 従業員別応援先店舗.応援先店舗CD = :tenpoCode_02
sql;

        $sql = str_replace("M_従業員別応援先店舗", "( " . $this->getSelectedOuenTenpoSubQuery("prefix_tm_1", "1") . " ) ", $sql);
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('bushoCode', $bushoCode);
        $stmt->bindStrValue('dakokuStartTime', $dakokuStartTime);
        $stmt->bindStrValue('dakokuEndTime', $dakokuEndTime);
        $stmt->bindStrValue('startTime', $startTime);
        $stmt->bindStrValue('endTime', $endTime);
        $stmt->bindStrValue('count1', $count1);
        $stmt->bindStrValue('count2', $count2);
        $stmt->bindStrValue('count3', $count3);
        $stmt->bindStrValue('userId', $this->_dakokuData->getUserId());
        $stmt->bindStrValue('createDate', $this->_dakokuData->getDakokuTime());
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix_tm_1", $this->_dakokuData->getKigyoCode(), $this->_dakokuData->getNengappi(), $this->_dakokuData->getEmployeeCode(), "1");
        $stmt->bindStrValue('kigyoCode_02', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode_02', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('tenpoCode_02', $tenpoCode);

        $stmt->executeSql();
    }

    /**
     * [B_応援実績F]カウント更新処理
     *
     * @param string $bushoCode 部署CD
     * @param string $count1    カウント１
     * @param string $count2    カウント２
     * @param string $count3    カウント３
     * @throws AspitDatabaseException
     */
    private function updateBOuenCount(string $bushoCode, string $count1 = "0", string $count2 = "0", string $count3 = "0")
    {
        $sql = <<<sql
UPDATE B_応援実績F
SET
       ｶｳﾝﾄ1 = ｶｳﾝﾄ1 + :count1
     , ｶｳﾝﾄ2 = ｶｳﾝﾄ2 + :count2
     , ｶｳﾝﾄ3 = ｶｳﾝﾄ3 + :count3
     , ﾕｰｻﾞID = :userId
     , 更新日付 = :createDate
FROM B_応援実績F
 WHERE 企業CD  = :kigyoCode_1
   AND 社員CD  = :employeeCode_1
   AND 年月日  = :nengappi_1
   AND 店舗CD  = :dakokuTenpoCode_1
   AND 部署CD = :bushoCode_1
   AND 応援開始時間 = (
              SELECT MAX(応援開始時間)
              FROM B_応援実績F
              WHERE 企業CD  = :kigyoCode_2
                AND 社員CD  = :employeeCode_2
                AND 年月日  = :nengappi_2
                AND 店舗CD  = :dakokuTenpoCode_2
                AND 部署CD = :bushoCode_2
)
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode_1', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode_1', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi_1', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('kigyoCode_2', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode_2', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi_2', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('dakokuTenpoCode_1', $this->_dakokuData->getDakokuTenpoCode());
        $stmt->bindStrValue('dakokuTenpoCode_2', $this->_dakokuData->getDakokuTenpoCode());
        $stmt->bindStrValue('bushoCode_1', $bushoCode);
        $stmt->bindStrValue('bushoCode_2', $bushoCode);
        $stmt->bindStrValue('count1', $count1);
        $stmt->bindStrValue('count2', $count2);
        $stmt->bindStrValue('count3', $count3);
        $stmt->bindStrValue('userId', $this->_dakokuData->getUserId());
        $stmt->bindStrValue('createDate', $this->_dakokuData->getDakokuTime());

        $stmt->executeSql();
    }

    /**
     * 入店前にカウント打刻によって作られた応援実績Fの存在確認
     * ※出勤前・退店時・入店前の応援先のカウントデータ：応援開始時刻が'99:99'で登録される
     *
     * @throws AspitDatabaseException
     */
    private function selectExistsIrregularCountBOuenData()
    {
        /** @noinspection SqlResolve */
        $sql = <<<sql
SELECT * FROM B_応援実績F WITH(NOLOCK)
 WHERE 企業CD   = :kigyoCode
   AND 社員CD   = :employeeCode
   AND 年月日   = :nengappi
   AND 店舗CD   = :dakokuTenpoCode
   AND 応援開始時間 = '99:99'
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('dakokuTenpoCode', $this->_dakokuData->getDakokuTenpoCode());

        return $stmt->selectExistData();
    }

    /**
     * 出勤前にカウント打刻によって作られた応援実績Fを更新する
     * ※出勤前・退店時・入店前の応援先のカウントデータ：応援開始時刻が'99:99'で登録される
     *
     * @param array $updateData 更新用データ
     * @throws AspitDatabaseException
     */
    private function updateIrregularCountBOuenData(array $updateData = [])
    {

        $sql = <<<sql
UPDATE B_応援実績F
   SET 応援開始時間 = :roundTime
      ,打刻応援開始時間 = :dakokuTime
      , ｶｳﾝﾄ1 = ｶｳﾝﾄ1 + :count1
      , ｶｳﾝﾄ2 = ｶｳﾝﾄ2 + :count2
      , ｶｳﾝﾄ3 = ｶｳﾝﾄ3 + :count3
 WHERE 企業CD   = :kigyoCode
   AND 社員CD   = :employeeCode
   AND 年月日   = :nengappi
   AND 店舗CD   = :dakokuTenpoCode
   AND 応援開始時間 = '99:99'
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('dakokuTenpoCode', $this->_dakokuData->getDakokuTenpoCode());


        $stmt->bindStrValue('roundTime', $updateData['storeInTime']);
        $stmt->bindStrValue('dakokuTime', $updateData['dakokuStoreInTime']);
        $stmt->bindStrValue('count1', $updateData['count1']);
        $stmt->bindStrValue('count2', $updateData['count2']);
        $stmt->bindStrValue('count3', $updateData['count3']);
        $stmt->executeSql();
    }

    /**
     * 自動休憩時間の登録処理
     * vbs_kintai_data_update_time\cfKintaiDataUpdate_Time_AutoRestSetより移植
     *
     * @param array $kintaiData B_応援実績F
     * @return bool
     * @throws AspitDatabaseException
     */
    private function setAutoRestTime(array $kintaiData)
    {
        // 比較用変数
        $tmpRestStart = [1 => "", 2 => "", 3 => ""];
        $tmpAutoRestStart = [0 => "", 1 => ""];
        $tmpAutoRestEnd = [0 => "", 1 => ""];

        if ($this->_employeeInfo->getRestTimeStart() === "") {
            return true;
        }

        // ①出退勤が入力されていない場合、自動設定できない⇒処理終了
        if ($kintaiData["出勤時間"] === "" || $kintaiData["退勤時間"] === "") {
            return true;
        }

        // ②休憩が開始または終了のみしか入力されていない場合、自動設定できない⇒処理終了
        if (($kintaiData["休憩1開始時間"] === "" && $kintaiData["休憩1終了時間"] !== "")
            || ($kintaiData["休憩1開始時間"] !== "" && $kintaiData["休憩1終了時間"] === "")
            || ($kintaiData["休憩2開始時間"] === "" && $kintaiData["休憩2終了時間"] !== "")
            || ($kintaiData["休憩2開始時間"] !== "" && $kintaiData["休憩2終了時間"] === "")
            || ($kintaiData["休憩3開始時間"] === "" && $kintaiData["休憩3終了時間"] !== "")
            || ($kintaiData["休憩3開始時間"] !== "" && $kintaiData["休憩3終了時間"] === "")) {
            return true;
        }

        // ③最初に退勤打刻した場合、自動設定できない⇒処理終了
        if (!$kintaiData) {
            return true;
        }

        // 出退勤の比較用変数作成(20:00～01:00の場合、20:00～25:00とする)
        if ($kintaiData["出勤時間"] > $kintaiData["退勤時間"]) {
            $tmpIn = $kintaiData["出勤時間"];
            $tmpOut = (string)((int)substr($kintaiData["退勤時間"], 0, 2) + 24) . ":" . substr($kintaiData["退勤時間"], 3, 2);
        } else {
            $tmpIn = $kintaiData["出勤時間"];
            $tmpOut = $kintaiData["退勤時間"];
        }

        // 自動休憩の比較用変数作成(20:00～01:00の場合、20:00～25:00とする)
        if ($this->_employeeInfo->getRestTimeStart() > $this->_employeeInfo->getRestTimeEnd()) {
            $tmpAutoRestStart[0] = $this->_employeeInfo->getRestTimeStart();
            $tmpAutoRestEnd[0] = (string)((int)substr($this->_employeeInfo->getRestTimeEnd(), 0, 2) + 24) . ":" . substr($this->_employeeInfo->getRestTimeEnd(), 3, 2);
            // 出退勤との比較用変数作成
            $tmpAutoRestStart[1] = $tmpAutoRestStart[0];
            $tmpAutoRestEnd[1] = $tmpAutoRestEnd[0];
        } else {
            $tmpAutoRestStart[0] = $this->_employeeInfo->getRestTimeStart();
            $tmpAutoRestEnd[0] = $this->_employeeInfo->getRestTimeEnd();
            // 出退勤との比較用変数作成
            if ($kintaiData["出勤時間"] > $kintaiData["退勤時間"] && $kintaiData["出勤時間"] > $this->_employeeInfo->getRestTimeStart()) {
                // 出勤>退勤(退勤が日跨ぎ) かつ 出勤>自動休憩開始 の場合、休憩に24を足す　（例．出勤21:00 休憩01:00～02:00 退勤05:00）
                $tmpAutoRestStart[1] = (string)((int)substr($this->_employeeInfo->getRestTimeStart(), 0, 2) + 24) . ":" . substr($this->_employeeInfo->getRestTimeStart(), 3, 2);
                $tmpAutoRestEnd[1] = (string)((int)substr($this->_employeeInfo->getRestTimeEnd(), 0, 2) + 24) . ":" . substr($this->_employeeInfo->getRestTimeEnd(), 3, 2);
            } else {
                $tmpAutoRestStart[1] = $this->_employeeInfo->getRestTimeStart();
                $tmpAutoRestEnd[1] = $this->_employeeInfo->getRestTimeEnd();
            }
        }

        // ③休憩のセットが自動設定の時間とかぶる場合、自動設定できない⇒処理終了
        // 休憩1
        if ($kintaiData["休憩1開始時間"] !== "") {
            if ($this->isDuplicateTime($kintaiData["休憩1開始時間"], $kintaiData["休憩1終了時間"], $this->_employeeInfo->getRestTimeStart(), $this->_employeeInfo->getRestTimeEnd())) {
                return true;
            }
        }
        // 休憩2
        if ($kintaiData["休憩2開始時間"] !== "") {
            if ($this->isDuplicateTime($kintaiData["休憩2開始時間"], $kintaiData["休憩2終了時間"], $this->_employeeInfo->getRestTimeStart(), $this->_employeeInfo->getRestTimeEnd())) {
                return true;
            }
        }
        // 休憩3
        if ($kintaiData["休憩3開始時間"] !== "") {
            if ($this->isDuplicateTime($kintaiData["休憩3開始時間"], $kintaiData["休憩3終了時間"], $this->_employeeInfo->getRestTimeStart(), $this->_employeeInfo->getRestTimeEnd())) {
                return true;
            }
        }

        // 休憩が勤務時間範囲外の場合、セットしない
        if (($tmpIn <= $tmpAutoRestStart[1] && $tmpOut >= $tmpAutoRestEnd[1]) === false) {
            return true;
        }

        // 休憩を自動セットすることができるか(休憩1～3のいずれかに余地があるか)
        if ($kintaiData["休憩1開始時間"] === "") {
            $autoRestSetIndex = 1;
        } else {
            if ($kintaiData["休憩2開始時間"] === "") {
                $autoRestSetIndex = 2;
            } else {
                if ($kintaiData["休憩3開始時間"] === "") {
                    $autoRestSetIndex = 3;
                } else {
                    // 休憩セット不可(休憩1～3は既に登録有りのため)
                    return true;
                }
            }
        }

        // 並び替え用の(打刻)休憩時間・(マスタ)休憩時間のセット
        // 休憩1
        if ($kintaiData["休憩1開始時間"] !== "" && $kintaiData["休憩1開始時間"] < $kintaiData["出勤時間"]) {
            // 出勤時間よりも小さい場合は、24時間足す
            $tmpRestStart[1] = (string)((int)substr($kintaiData["休憩1開始時間"], 0, 2) + 24) . ":" . substr($kintaiData["休憩1開始時間"], 3, 2);
        } else {
            $tmpRestStart[1] = $kintaiData["休憩1開始時間"];
        }
        // 休憩2
        if ($kintaiData["休憩2開始時間"] !== "" && $kintaiData["休憩2開始時間"] < $kintaiData["出勤時間"]) {
            // 出勤時間よりも小さい場合は、24時間足す
            $tmpRestStart[2] = (string)((int)substr($kintaiData["休憩2開始時間"], 0, 2) + 24) . ":" . substr($kintaiData["休憩2開始時間"], 3, 2);
        } else {
            $tmpRestStart[2] = $kintaiData["休憩2開始時間"];
        }
        // 休憩3
        if ($kintaiData["休憩3開始時間"] !== "" && $kintaiData["休憩3開始時間"] < $kintaiData["出勤時間"]) {
            // 出勤時間よりも小さい場合は、24時間足す
            $tmpRestStart[3] = (string)((int)substr($kintaiData["休憩3開始時間"], 0, 2) + 24) . ":" . substr($kintaiData["休憩3開始時間"], 3, 2);
        } else {
            $tmpRestStart[3] = $kintaiData["休憩3開始時間"];
        }
        // マスタ
        if ($this->_employeeInfo->getRestTimeStart() !== "" && $this->_employeeInfo->getRestTimeStart() < $kintaiData["出勤時間"]) {
            // 出勤時間よりも小さい場合は、24時間足す
            $tmpAutoRestStart[0] = (string)((int)substr($this->_employeeInfo->getRestTimeStart(), 0, 2) + 24) . ":" . substr($this->_employeeInfo->getRestTimeStart(), 3, 2);
        } else {
            $tmpAutoRestStart[0] = $this->_employeeInfo->getRestTimeStart();
        }

        // 登録用休憩時間を並び替え
        //配列初期化処理
        for ($i = 0; $i <= 5; $i++) {
            for ($j = 0; $j <= 2; $j++) {
                $registerRestTime[$i][$j] = "";
            }
        }
        switch ($autoRestSetIndex) {
            case 1:
                // B_勤怠実績Fに休憩無し⇒休憩1にセット
                // 打刻休憩1開始時間
                $registerRestTime[0][0] = "";
                // 休憩1開始時間
                $registerRestTime[0][1] = $this->_employeeInfo->getRestTimeStart();
                // 打刻休憩1終了時間
                $registerRestTime[1][0] = "";
                // 休憩1終了時間
                $registerRestTime[1][1] = $this->_employeeInfo->getRestTimeEnd();
                break;
            case 2:
                // B_勤怠実績Fに休憩1有り⇒並び替え
                if ($tmpAutoRestStart[0] < $tmpRestStart[1]) {
                    // 自動休憩を休憩1にセット
                    // 打刻休憩1開始時間
                    $registerRestTime[0][0] = "";
                    // 休憩1開始時間
                    $registerRestTime[0][1] = $this->_employeeInfo->getRestTimeStart();
                    // 打刻休憩1終了時間
                    $registerRestTime[1][0] = "";
                    // 休憩1終了時間
                    $registerRestTime[1][1] = $this->_employeeInfo->getRestTimeEnd();
                    // 打刻休憩を休憩2にセット
                    // 打刻休憩2開始時間
                    $registerRestTime[2][0] = $kintaiData["打刻休憩1開始時間"];
                    // 休憩2開始時間
                    $registerRestTime[2][1] = $kintaiData["休憩1開始時間"];
                    // 打刻休憩2終了時間
                    $registerRestTime[3][0] = $kintaiData["打刻休憩1終了時間"];
                    // 休憩2終了時間
                    $registerRestTime[3][1] = $kintaiData["休憩1終了時間"];
                } else {
                    // 打刻休憩を休憩1にセット
                    // 打刻休憩1開始時間
                    $registerRestTime[0][0] = $kintaiData["打刻休憩1開始時間"];
                    // 休憩1開始時間
                    $registerRestTime[0][1] = $kintaiData["休憩1開始時間"];
                    // 打刻休憩1終了時間
                    $registerRestTime[1][0] = $kintaiData["打刻休憩1終了時間"];
                    // 休憩1終了時間
                    $registerRestTime[1][1] = $kintaiData["休憩1終了時間"];
                    // 自動休憩を休憩1にセット
                    // 打刻休憩2開始時間
                    $registerRestTime[2][0] = "";
                    // 休憩2開始時間
                    $registerRestTime[2][1] = $this->_employeeInfo->getRestTimeStart();
                    // 打刻休憩2終了時間
                    $registerRestTime[3][0] = "";
                    // 休憩2終了時間
                    $registerRestTime[3][1] = $this->_employeeInfo->getRestTimeEnd();
                }
                break;
            case 3:
                // B_勤怠実績Fに休憩1・休憩2有り⇒並び替え
                if ($tmpAutoRestStart[0] < $tmpRestStart[1]) {
                    // 自動休憩を休憩1にセット
                    // 打刻休憩1開始時間
                    $registerRestTime[0][0] = "";
                    // 休憩1開始時間
                    $registerRestTime[0][1] = $this->_employeeInfo->getRestTimeStart();
                    // 打刻休憩1終了時間
                    $registerRestTime[1][0] = "";
                    // 休憩1終了時間
                    $registerRestTime[1][1] = $this->_employeeInfo->getRestTimeEnd();
                    // 打刻休憩を休憩2・休憩3にセット
                    // 打刻休憩2開始時間
                    $registerRestTime[2][0] = $kintaiData["打刻休憩1開始時間"];
                    // 休憩2開始時間
                    $registerRestTime[2][1] = $kintaiData["休憩1開始時間"];
                    // 打刻休憩2終了時間
                    $registerRestTime[3][0] = $kintaiData["打刻休憩1終了時間"];
                    // 休憩2終了時間
                    $registerRestTime[3][1] = $kintaiData["休憩1終了時間"];
                    // 打刻休憩3開始時間
                    $registerRestTime[4][0] = $kintaiData["打刻休憩2開始時間"];
                    // 休憩3開始時間
                    $registerRestTime[4][1] = $kintaiData["休憩2開始時間"];
                    // 打刻休憩3終了時間
                    $registerRestTime[5][0] = $kintaiData["打刻休憩2終了時間"];
                    // 休憩3終了時間
                    $registerRestTime[5][1] = $kintaiData["休憩2終了時間"];
                } else {
                    // 打刻休憩を休憩1にセット
                    // 打刻休憩1開始時間
                    $registerRestTime[0][0] = $kintaiData["打刻休憩1開始時間"];
                    // 休憩1開始時間
                    $registerRestTime[0][1] = $kintaiData["休憩1開始時間"];
                    // 打刻休憩1終了時間
                    $registerRestTime[1][0] = $kintaiData["打刻休憩1終了時間"];
                    // 休憩1終了時間
                    $registerRestTime[1][1] = $kintaiData["休憩1終了時間"];
                    if ($tmpAutoRestStart[0] < $tmpRestStart[2]) {
                        // 自動休憩を休憩2にセット
                        // 打刻休憩1開始時間
                        $registerRestTime[2][0] = "";
                        // 休憩1開始時間
                        $registerRestTime[2][1] = $this->_employeeInfo->getRestTimeStart();
                        // 打刻休憩1終了時間
                        $registerRestTime[3][0] = "";
                        // 休憩1終了時間
                        $registerRestTime[3][1] = $this->_employeeInfo->getRestTimeEnd();
                        // 打刻休憩を休憩3にセット
                        // 打刻休憩3開始時間
                        $registerRestTime[4][0] = $kintaiData["打刻休憩2開始時間"];
                        // 休憩3開始時間
                        $registerRestTime[4][1] = $kintaiData["休憩2開始時間"];
                        // 打刻休憩3終了時間
                        $registerRestTime[5][0] = $kintaiData["打刻休憩2終了時間"];
                        // 休憩3終了時間
                        $registerRestTime[5][1] = $kintaiData["休憩2終了時間"];
                    } else {
                        // 打刻休憩を休憩2にセット
                        // 打刻休憩1開始時間
                        $registerRestTime[2][0] = $kintaiData["打刻休憩2開始時間"];
                        // 休憩1開始時間
                        $registerRestTime[2][1] = $kintaiData["休憩2開始時間"];
                        // 打刻休憩1終了時間
                        $registerRestTime[3][0] = $kintaiData["打刻休憩2終了時間"];
                        // 休憩1終了時間
                        $registerRestTime[3][1] = $kintaiData["休憩2終了時間"];
                        // 自動休憩を休憩3にセット
                        // 打刻休憩3開始時間
                        $registerRestTime[4][0] = "";
                        // 休憩3開始時間
                        $registerRestTime[4][1] = $this->_employeeInfo->getRestTimeStart();
                        // 打刻休憩3終了時間
                        $registerRestTime[5][0] = "";
                        // 休憩3終了時間
                        $registerRestTime[5][1] = $this->_employeeInfo->getRestTimeEnd();
                    }
                }
                break;
            default:
                // 自動休憩無し
                return true;
        }

        // 休憩時間登録処理実行
        $sql = <<<sql
UPDATE B_勤怠実績F
   SET ﾕｰｻﾞID    = :userId
     , 更新日付   = :updateDate
     , 打刻休憩1開始時間 = :time0_0
     , 休憩1開始時間     = :time0_1
     , 打刻休憩1終了時間 = :time1_0
     , 休憩1終了時間     = :time1_1
     , 打刻休憩2開始時間 = :time2_0
     , 休憩2開始時間     = :time2_1
     , 打刻休憩2終了時間 = :time3_0
     , 休憩2終了時間     = :time3_1
     , 打刻休憩3開始時間 = :time4_0
     , 休憩3開始時間     = :time4_1
     , 打刻休憩3終了時間 = :time5_0
     , 休憩3終了時間     = :time5_1
 WHERE 企業CD = :kigyoCode
   AND 社員CD = :employeeCode
   AND 年月日 = :nengappi
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->_dakokuData->getUserId());
        $stmt->bindStrValue('updateDate', $this->_dakokuData->getDakokuTime());
        $stmt->bindStrValue('time0_0', $registerRestTime[0][0]);
        $stmt->bindStrValue('time0_1', $registerRestTime[0][1]);
        $stmt->bindStrValue('time1_0', $registerRestTime[1][0]);
        $stmt->bindStrValue('time1_1', $registerRestTime[1][1]);
        $stmt->bindStrValue('time2_0', $registerRestTime[2][0]);
        $stmt->bindStrValue('time2_1', $registerRestTime[2][1]);
        $stmt->bindStrValue('time3_0', $registerRestTime[3][0]);
        $stmt->bindStrValue('time3_1', $registerRestTime[3][1]);
        $stmt->bindStrValue('time4_0', $registerRestTime[4][0]);
        $stmt->bindStrValue('time4_1', $registerRestTime[4][1]);
        $stmt->bindStrValue('time5_0', $registerRestTime[5][0]);
        $stmt->bindStrValue('time5_1', $registerRestTime[5][1]);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());

        //SQL実行
        $stmt->executeSql();
        return true;

    }

    /***
     * 休憩のB_勤怠実績Fを登録
     *
     * @param string $dakokuStartTime 打刻開始時刻
     * @param string $dakokuEndTime   打刻終了時刻
     * @param string $startTime       開始時刻
     * @param string $endTime         終了時刻
     * @throws AspitDatabaseException
     */
    private function insertBKintaiRestData(string $dakokuStartTime, string $dakokuEndTime, string $startTime, string $endTime)
    {

        $sql = <<<sql
INSERT INTO B_勤怠実績F (
       企業CD
     , 社員CD
     , 年月日
     , 店舗CD
     , 部署CD
     , 勤務区分
     , 打刻休憩1開始時間
     , 休憩1開始時間
     , 打刻休憩1終了時間
     , 休憩1終了時間
     , ｶｳﾝﾄ1
     , ｶｳﾝﾄ2
     , ｶｳﾝﾄ3
     , 入力店舗CD
     , 表示用社員CD
     , 社員区分
     , 氏名
     , 備考
     , ﾕｰｻﾞID
     , 更新日付
) VALUES (
       :kigyoCode
     , :employeeCode
     , :nengappi
     , :tenpoCode
     , :bushoCode
     , 0
     , :dakokuStartTime
     , :startTime
     , :dakokuEndTime
     , :endTime
     , :count1
     , :count2
     , :count3
     , :inputTenpoCode
     , :displayEmployeeCode
     , :employeeKubun
     , :employeeName
     , ''
     , :userId
     , :createDate
)
sql;

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('tenpoCode', $this->_dakokuData->getTenpoCode());
        $stmt->bindStrValue('bushoCode', $this->_dakokuData->getBushoCode());
        $stmt->bindStrValue('dakokuStartTime', $dakokuStartTime);
        $stmt->bindStrValue('startTime', $startTime);
        $stmt->bindStrValue('dakokuEndTime', $dakokuEndTime);
        $stmt->bindStrValue('endTime', $endTime);
        if ($this->_dakokuData->getTenpoCode() === $this->_dakokuData->getDakokuTenpoCode() && $this->_dakokuData->getChangeBushoCode() === $this->_dakokuData->getBushoCode()) {
            $stmt->bindIntValue('count1', $this->_dakokuData->getCount1());
            $stmt->bindIntValue('count2', $this->_dakokuData->getCount2());
            $stmt->bindIntValue('count3', $this->_dakokuData->getCount3());
        } else {
            $stmt->bindIntValue('count1', 0);
            $stmt->bindIntValue('count2', 0);
            $stmt->bindIntValue('count3', 0);
        }
        $stmt->bindStrValue('inputTenpoCode', $this->_employeeInfo->getTenpoCode());
        $stmt->bindStrValue('displayEmployeeCode', $this->_employeeInfo->getShainCodeForDisplay());
        $stmt->bindStrValue('employeeKubun', $this->_employeeInfo->getShainKubun());
        $stmt->bindStrValue('employeeName', $this->_employeeInfo->getShainName());
        $stmt->bindStrValue('userId', $this->_dakokuData->getUserId());
        $stmt->bindStrValue('createDate', $this->_dakokuData->getDakokuTime());

        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [B_応援実績F]直近の応援・部署移動データの更新
     * [B_応援実績F]の最新レコードを更新
     *
     * @param array  $oldDakokuData 直近打刻情報
     * @param string $storeOutDakokuTime
     * @param string $storeOutTime
     * @throws AspitDatabaseException
     */
    private function updateOldBushoOuenData(array $oldDakokuData, string $storeOutDakokuTime = "", string $storeOutTime = "")
    {
        /** @noinspection SqlResolve */
        $sql = <<<sql
UPDATE B_応援実績F
SET
  打刻応援終了時間 = :dakokuEndTime
  , 応援終了時間 = :endTime
  , ﾕｰｻﾞID = :userId
  , 更新日付 = :updateDate
FROM
  B_応援実績F WITH (NOLOCK)
  INNER JOIN (
    SELECT TOP 1 *
    FROM B_応援実績F WITH (NOLOCK)
    WHERE 企業CD = :kigyoCode1
      AND 社員CD = :employeeCode1
      AND 年月日 = :nengappi1
      AND 店舗CD = :tenpoCode1
      AND 部署CD = :bushoCode1
      AND 打刻応援終了時間 = ''
    ORDER BY 打刻応援開始時間 DESC
  ) AS 応援実績_LAST
  ON 応援実績_LAST.企業CD = B_応援実績F.企業CD
  AND 応援実績_LAST.社員CD = B_応援実績F.社員CD
  AND 応援実績_LAST.年月日 = B_応援実績F.年月日
  AND 応援実績_LAST.店舗CD = B_応援実績F.店舗CD
  AND 応援実績_LAST.応援開始時間 = B_応援実績F.応援開始時間
  AND 応援実績_LAST.応援終了時間 = B_応援実績F.応援終了時間
WHERE B_応援実績F.企業CD = :kigyoCode2
  AND B_応援実績F.社員CD = :employeeCode2
  AND B_応援実績F.年月日 = :nengappi2
  AND B_応援実績F.店舗CD = :tenpoCode2
  AND B_応援実績F.部署CD = :bushoCode2
sql;
        $stmt = $this->prepare($sql);
        if ($storeOutDakokuTime !== "") {
            $stmt->bindStrValue('dakokuEndTime', $storeOutDakokuTime);
        } else {
            $stmt->bindStrValue('dakokuEndTime', $this->_dakokuData->getDakokuTimeWithoutSec());
        }
        if ($storeOutTime !== "") {
            $stmt->bindStrValue('endTime', $storeOutTime);
        } else {
            $stmt->bindStrValue('endTime', $this->_dakokuData->getRoundTime());
        }
        $stmt->bindStrValue('userId', $this->_dakokuData->getUserId());
        $stmt->bindStrValue('updateDate', $this->_dakokuData->getDakokuTime());
        $stmt->bindStrValue('kigyoCode1', $oldDakokuData["企業CD"]);
        $stmt->bindStrValue('kigyoCode2', $oldDakokuData["企業CD"]);
        $stmt->bindStrValue('employeeCode1', $oldDakokuData["社員CD"]);
        $stmt->bindStrValue('employeeCode2', $oldDakokuData["社員CD"]);
        $stmt->bindStrValue('nengappi1', $oldDakokuData["年月日"]);
        $stmt->bindStrValue('nengappi2', $oldDakokuData["年月日"]);
        $stmt->bindStrValue('tenpoCode1', $oldDakokuData["入力店舗CD"]);
        $stmt->bindStrValue('tenpoCode2', $oldDakokuData["入力店舗CD"]);
        $stmt->bindStrValue('bushoCode1', $oldDakokuData["入力部署CD"]);
        $stmt->bindStrValue('bushoCode2', $oldDakokuData["入力部署CD"]);

        $stmt->executeSql();
    }

    /**
     * [B_応援実績F]部署移動データの登録
     *
     * @throws AspitDatabaseException
     */
    private function insertNewBushoOuenData()
    {
        $sql = <<<sql
 INSERT INTO B_応援実績F
      ( 企業CD
      , 社員CD
      , 年月日
      , 店舗CD
      , 部署CD
      , 打刻応援開始時間
      , 打刻応援終了時間
      , 応援開始時間
      , 応援終了時間
      , ｶｳﾝﾄ1
      , ｶｳﾝﾄ2
      , ｶｳﾝﾄ3
      , 応援交通費
      , 交通費支払元
      , ﾕｰｻﾞID
      , 更新日付
 )
 SELECT
        :kigyoCode
      , :employeeCode
      , :nengappi
      , :tenpoCode
      , :bushoCode
      , :dakokuStartTime
      , ''
      , :startTime
      , ''
      , :count1
      , :count2
      , :count3
      , ISNULL(従業員別応援先店舗.応援交通費, 0) AS 応援交通費
      , 従業員別応援先店舗.交通費支払元
      , :userId
      , :createDate
 FROM
     M_従業員別応援先店舗 AS 従業員別応援先店舗
 WHERE
     従業員別応援先店舗.企業CD = :kigyoCode_02
 AND 従業員別応援先店舗.社員CD = :employeeCode_02
 AND 従業員別応援先店舗.応援先店舗CD = :tenpoCode_02
sql;
        $sql = str_replace("M_従業員別応援先店舗", "( " . $this->getSelectedOuenTenpoSubQuery("prefix_tm_1", "1") . " ) ", $sql);

        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('tenpoCode', $this->_dakokuData->getDakokuTenpoCode());
        $stmt->bindStrValue('bushoCode', $this->_dakokuData->getChangeBushoCode());
        $stmt->bindStrValue('dakokuStartTime', $this->_dakokuData->getDakokuTimeWithoutSec());
        $stmt->bindStrValue('startTime', $this->_dakokuData->getRoundTime());
        $stmt->bindIntValue('count1', $this->_dakokuData->getCount1());
        $stmt->bindIntValue('count2', $this->_dakokuData->getCount2());
        $stmt->bindIntValue('count3', $this->_dakokuData->getCount3());
        $stmt->bindStrValue('userId', $this->_dakokuData->getUserId());
        $stmt->bindStrValue('createDate', $this->_dakokuData->getDakokuTime());
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, "prefix_tm_1", $this->_dakokuData->getKigyoCode(), $this->_dakokuData->getNengappi(), $this->_dakokuData->getEmployeeCode(), "1");
        $stmt->bindStrValue('kigyoCode_02', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode_02', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('tenpoCode_02', $this->_dakokuData->getDakokuTenpoCode());

        $stmt->executeSql();
    }

    /**
     * B_ﾀｲﾑﾚｺｰﾀﾞｰFの自打刻データの処理ステータスを更新
     *
     * @param string $status ステータス(1:エラー、9:処理済)
     * @return int 更新行数
     * @throws AspitDatabaseException
     */
    private function updateTimeRecorderStatus(string $status)
    {
        $sql = <<<sql
UPDATE B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
   SET 処理ステータス = :status
 WHERE 企業CD   = :kigyoCode
   AND 社員CD   = :employeeCode
   AND 年月日   = :nengappi
   AND 打刻日時 = :dakokuDateTime
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('status', $status);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
        $stmt->bindStrValue('dakokuDateTime', $this->_dakokuData->getDakokuTime());

        return $stmt->executeSql();
    }

    /**
     * B_ﾀｲﾑﾚｺｰﾀﾞｰFの自打刻データの処理ステータスを更新
     *
     * @param string $status ステータス(1:エラー、9:処理済)
     * @return int 更新行数
     * @throws AspitDatabaseException
     */
    private function updateTimeRecorderStatusAll(string $status)
    {
        $sql = <<<sql
UPDATE B_ﾀｲﾑﾚｺｰﾀﾞｰF2018
   SET 処理ステータス = :status
 WHERE 企業CD   = :kigyoCode
   AND 社員CD   = :employeeCode
   AND 年月日   = :nengappi
   AND 処理ステータス = 0
sql;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('status', $status);
        $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
        $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
        $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());

        return $stmt->executeSql();
    }

    /**
     * 退勤済みか判断する
     *
     * @return bool true:退勤済みである false:退勤済みでない
     * @throws AspitDatabaseException
     */
    public function isOutFinished()
    {
        /** @noinspection SqlResolve */
        $sql = <<<sql
SELECT 退勤時間
  FROM B_勤怠実績F
 WHERE 企業CD = :kigyoCode
   AND 社員CD = :employeeCode
   AND 年月日 = :nengappi
sql;
        try {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $this->_dakokuData->getKigyoCode());
            $stmt->bindStrValue('employeeCode', $this->_dakokuData->getEmployeeCode());
            $stmt->bindStrValue('nengappi', $this->_dakokuData->getNengappi());
            $data = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $data = "";
        }

        if (strlen($data) > 0) {
            return true;
        } else {
            return false;
        }
    }

#endregion


#region 打刻勤怠情報
    /**
     * 打刻用勤怠データ取得処理
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @param string $nengappi     年月日
     * @param bool   $lockFlg      ロックﾌﾗｸﾞ
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectKintaiData(string $kigyoCode, string $employeeCode, string $nengappi, bool $lockFlg = true)
    {
        /** @noinspection SqlResolve */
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
   AND B_勤怠実績F.年月日 = :nengappi
sql;
        if (!$lockFlg) {
            $sql = str_replace("(ROWLOCK, UPDLOCK)", "", $sql);
        }

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $kigyoCode);
            $stmt->bindStrValue('employeeCode', $employeeCode);
            $stmt->bindStrValue('nengappi', $nengappi);

            //SQL実行
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * 出勤打刻可能か判定
     *
     * @param array $kintaiData 勤怠情報
     * @return bool true:可　false:不可
     */
    private function canDakokuIn($kintaiData)
    {
        if ($kintaiData["打刻出勤時間"] !== "" || $kintaiData["打刻退勤時間"] !== "" ||
            $kintaiData["出勤時間"] !== "" || $kintaiData["退勤時間"] !== "") {
            return false;
        }
        for ($i = 1; $i <= 3; $i++) {
            if ($kintaiData["打刻休憩{$i}開始時間"] !== "" || $kintaiData["打刻休憩{$i}終了時間"] !== "" ||
                $kintaiData["休憩{$i}開始時間"] !== "" || $kintaiData["休憩{$i}終了時間"] !== "") {
                return false;
            }
        }
        return true;
    }

    /**
     * 指定時間が休憩時間内かどうかチェック
     *
     * @param string $time       チェック対象時間(HH:MM)
     * @param array  $kintaiData 勤怠情報
     * @return bool True:休憩時間内、False:休憩時間外
     */
    private function isRestTime(string $time, $kintaiData)
    {
        if ($time === "") return false;

        for ($i = 1; $i <= 3; $i++) {
            if ($kintaiData["休憩{$i}開始時間"] !== "" && $kintaiData["休憩{$i}終了時間"] !== "") {
                // 休憩開始時間、終了時間が共に入力ある場合のみチェック
                if ($kintaiData["休憩{$i}開始時間"] <= $kintaiData["休憩{$i}終了時間"]) {
                    // 休憩時間が日跨ぎしない場合
                    if ($kintaiData["休憩{$i}開始時間"] <= $time && $time <= $kintaiData["休憩{$i}終了時間"]) {
                        return true;
                    }
                } else {
                    // 休憩時間が日跨ぎの場合
                    if ($kintaiData["休憩{$i}開始時間"] <= $time || $time <= $kintaiData["休憩{$i}終了時間"]) {
                        return true;
                    }

                }
            }
        }

        return false;
    }

    /**
     * 休憩開始登録対象の休憩Indexを取得
     *
     * @param array $kintaiData 勤怠情報
     * @return int 0:登録不可、1～3:登録可能休憩Index
     */
    private function getRestStartEnableIndex($kintaiData)
    {
        for ($i = 1; $i <= 3; $i++) {
            // 休憩時間の項目がすべて未入力の場合 ⇒ 登録可能な休憩Indexとみなす
            if (($kintaiData["打刻休憩{$i}開始時間"] === "" || $kintaiData["打刻休憩{$i}開始時間"] === "0") &&
                ($kintaiData["打刻休憩{$i}終了時間"] === "" || $kintaiData["打刻休憩{$i}終了時間"] === "0") &&
                ($kintaiData["休憩{$i}開始時間"] === "" || $kintaiData["休憩{$i}開始時間"] === "0") &&
                ($kintaiData["休憩{$i}終了時間"] === "" || $kintaiData["休憩{$i}終了時間"] === "0")) {
                return $i;
            }
        }

        return 0;
    }

    /**
     * 休憩終了登録対象の休憩Indexを取得
     *
     * @param array $kintaiData 勤怠情報
     * @return int 0:登録不可、1～3:登録可能休憩Index
     */
    private function getRestEndEnableIndex($kintaiData)
    {
        // 対になる休憩開始Indexを後方から探す
        for ($i = 3; $i >= 1; $i--) {
            // 休憩開始が入力済み AND 休憩終了が未入力)の場合 ⇒ 対になる休憩開始とみなす
            if ($kintaiData["打刻休憩{$i}終了時間"] === "" &&
                $kintaiData["休憩{$i}開始時間"] !== "" && $kintaiData["休憩{$i}終了時間"] === "") {
                return $i;
            }
        }

        // 対になる休憩開始Indexが存在しない場合 ⇒ 休憩終了のみを登録可能な休憩Indexを前方から探す
        for ($i = 1; $i <= 3; $i++) {
            // 休憩時間の項目がすべて未入力の場合 ⇒ 登録可能な休憩Indexとみなす
            if ($kintaiData["打刻休憩{$i}開始時間"] === "" && $kintaiData["打刻休憩{$i}終了時間"] === "" &&
                $kintaiData["休憩{$i}開始時間"] === "" && $kintaiData["休憩{$i}終了時間"] === "") {
                return $i;
            }
        }

        return 0;
    }

    /**
     * 打刻用応援データ取得処理
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @param string $nengappi     年月日
     * @param string $tenpoCode    店舗CD
     * @param string $bushoCode    部署CD
     * @param bool   $lockFlg      ロックﾌﾗｸﾞ
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectOuenData(string $kigyoCode, string $employeeCode, string $nengappi, string $tenpoCode = "", string $bushoCode = "", bool $lockFlg = true)
    {
        /** @noinspection SqlResolve */
        $sql = <<<sql
SELECT 企業CD
     , 年月日
     , 社員CD
     , 適用区分
     , 店舗CD
     , 部署CD
     , IsNull(打刻応援開始時間, '') AS 打刻応援開始時間
     , IsNull(打刻応援終了時間, '') AS 打刻応援終了時間
     , IsNull(応援開始時間, '') AS 応援開始時間
     , IsNull(応援終了時間, '') AS 応援終了時間
     , IsNull(ｶｳﾝﾄ1, 0) AS ｶｳﾝﾄ1
     , IsNull(ｶｳﾝﾄ2, 0) AS ｶｳﾝﾄ2
     , IsNull(ｶｳﾝﾄ3, 0) AS ｶｳﾝﾄ3
  FROM B_応援実績F WITH (ROWLOCK, UPDLOCK)
 WHERE 企業CD = :kigyoCode
   AND 社員CD = :employeeCode
   AND 年月日 = :nengappi
   AND 店舗CD = :tenpoCode
   AND 部署CD = :bushoCode
 ORDER BY 応援開始時間 DESC
sql;
        if (!$lockFlg) {
            $sql = str_replace("(ROWLOCK, UPDLOCK)", "", $sql);
        }
        if ($tenpoCode === "") {
            $sql = str_replace("AND 店舗CD = :tenpoCode", "", $sql);
        }

        if ($bushoCode === "") {
            $sql = str_replace("AND 部署CD = :bushoCode", "", $sql);
        }

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $kigyoCode);
            $stmt->bindStrValue('employeeCode', $employeeCode);
            $stmt->bindStrValue('nengappi', $nengappi);
            if ($tenpoCode !== "") {
                $stmt->bindStrValue('tenpoCode', $tenpoCode);
            }
            if ($bushoCode !== "") {
                $stmt->bindStrValue('bushoCode', $bushoCode);
            }

            //SQL実行
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }
#endregion

#region "遅刻早退計算"

    /**
     * 出勤打刻時の遅刻時間を取得
     *
     * @return string 遅刻時間
     * @throws AspitDatabaseException
     */
    private function getEarlyDelayTimeByDakokuIn()
    {
        // TMPから計算方法を取得
        $calcMethodCode = $this->selectEarlyDelayCalcSetting(
            $this->_dakokuData->getKigyoCode(),
            $this->_dakokuData->getTenpoCode()
        );

        // シフトから計算・基本情報から計算以外の場合は計算しない
        if ($calcMethodCode !== self::EARLY_DELAY_CALC_SHIFT &&
            $calcMethodCode !== self::EARLY_DELAY_CALC_BASIC) {

            return "";
        }

        // 計算対象の開始時刻を取得
        if ($calcMethodCode == self::EARLY_DELAY_CALC_SHIFT) {
            // シフトから計算
            // シフト時刻の取得
            $shiftData = $this->selectShiftStartEndTime(
                $this->_dakokuData->getKigyoCode(),
                $this->_dakokuData->getEmployeeCode(),
                $this->_dakokuData->getNengappi()
            );
            $startTime = $shiftData["出勤時間"];
        } else {
            // 基本情報から計算
            $startTime = $this->_employeeInfo->getBaseTimeStart();
        }

        // 開始時刻が未設定の場合は計算しない
        if ($startTime === "") {
            return "";
        }

        // 遅刻早退時刻の取得
        if ($this->_dakokuData->getRoundTime() <= $startTime) {
            $diff = "";
        } else {
            $diff = $this->differentDateTime($this->_dakokuData->getRoundTime(), $startTime);
        }

        return $diff;
    }

    /**
     * 退勤打刻時の早退時間を取得
     *
     * @param array $kintaiDakokuData 勤怠データ
     * @return string 早退時間
     * @throws AspitDatabaseException
     */
    private function getEarlyDelayTimeByDakokuOut(array $kintaiDakokuData)
    {
        // TMPから計算方法を取得
        $calcMethodCode = $this->selectEarlyDelayCalcSetting(
            $this->_dakokuData->getKigyoCode(),
            $this->_dakokuData->getTenpoCode()
        );

        // シフトから計算・所定労働時間から計算・基本情報から計算以外の場合は計算しない
        if ($calcMethodCode !== self::EARLY_DELAY_CALC_SHIFT &&
            $calcMethodCode !== self::EARLY_DELAY_CALC_PLANED &&
            $calcMethodCode !== self::EARLY_DELAY_CALC_BASIC) {

            return "";
        }

        // 計算対象の開始時刻を取得
        if ($calcMethodCode == self::EARLY_DELAY_CALC_PLANED) {
            // 所定労働時間から計算
            if (!$kintaiDakokuData) {
                return "";
            }
            $workStartTime = $kintaiDakokuData["出勤時間"];
            $workEndTime = $this->_dakokuData->getRoundTime();
            $workTimeDiff = $this->differentDateTime($workStartTime, $workEndTime);
            if ($workStartTime > $workEndTime) {
                // 日またぎ
                $workTimeDiff = 24 - $workTimeDiff;
            }

            $tmpDiff = $this->selectFixedTime($this->_dakokuData->getKigyoCode(), $this->_dakokuData->getEmployeeCode(), $this->_dakokuData->getNengappi()) - $workTimeDiff;
            if ($tmpDiff <= 0) {
                $diff = "0";
            } else {
                $diff = (string)$tmpDiff;
            }

        } else {
            if ($calcMethodCode == self::EARLY_DELAY_CALC_SHIFT) {
                // シフトから計算
                // シフト開始・終了時刻の取得
                $shiftData = $this->selectShiftStartEndTime(
                    $this->_dakokuData->getKigyoCode(),
                    $this->_dakokuData->getEmployeeCode(),
                    $this->_dakokuData->getNengappi()
                );
                $startTime = $shiftData["出勤時間"];
                $endTime = $shiftData["退勤時間"];

            } else {
                // 基本情報から計算
                $startTime = $this->_employeeInfo->getBaseTimeStart();
                $endTime = $this->_employeeInfo->getBaseTimeEnd();
            }

            // 開始時刻・終了時刻が未設定の場合は計算しない
            if ($startTime === "" || $endTime === "") {
                return "";
            }


            // 日またぎ設定の場合
            if ($startTime > $endTime) {
                // 打刻日時の日付を取得
                $dakokuDate = date_create($this->_dakokuData->getDakokuTime())->format("Y/m/d");
                if ($dakokuDate === $this->_dakokuData->getNengappi()) {
                    // 日またぎの設定なのに打刻した日付と年月日が同じ：早退している
                    $diff1 = $this->differentDateTime($this->_dakokuData->getDakokuTimeOnlyTime(), "00:00");
                    $diff2 = $this->differentDateTime("00:00", $endTime);

                    return bcadd($diff1, $diff2, 4);
                }
            }
            // 遅刻早退時刻の取得
            if ($this->_dakokuData->getRoundTime() >= $endTime) {
                $diff = "";
            } else {
                $diff = $this->differentDateTime($this->_dakokuData->getRoundTime(), $endTime);
            }
        }

        return $diff;
    }

    /**
     * 所定時間の取得（変形労働設定(社員設定優先) ＞ 所定時間設定(社員設定優先) の優先順）
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @param string $nengappi  年月日
     * @return string
     * @throws AspitDatabaseException
     */
    private function selectFixedTime(string $kigyoCode, string $shainCode, string $nengappi): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT CASE WHEN ISNULL([M_変形労働ﾊﾟﾀｰﾝ].[日労働時間留学生], 0) > 0
             AND [M_変形労働基本設定].[留学生管理区分] > 0
             AND [M_変形労働基本設定].[留学生管理区分] IN ([M_社員].[管理区分], [M_社員].[管理区分2], [M_社員].[管理区分3])
            THEN [M_変形労働ﾊﾟﾀｰﾝ].[日労働時間留学生]
            WHEN [M_社員].[社員区分] = 0
            THEN CASE WHEN ISNULL([M_変形労働ﾊﾟﾀｰﾝ].[日労働時間],     0) > 0 THEN [M_変形労働ﾊﾟﾀｰﾝ].[日労働時間]
                      WHEN ISNULL([M_社員].[所定時間],                0) > 0 THEN [M_社員].[所定時間]
                      WHEN ISNULL(M_所定時間設定_店舗.[日所定時間],   0) > 0 THEN M_所定時間設定_店舗.[日所定時間]
                      WHEN ISNULL(M_所定時間設定_FC企業.[日所定時間], 0) > 0 THEN M_所定時間設定_FC企業.[日所定時間]
                      WHEN ISNULL(M_所定時間設定_業態.[日所定時間],   0) > 0 THEN M_所定時間設定_業態.[日所定時間]
                      WHEN ISNULL(M_所定時間設定_企業.[日所定時間],   0) > 0 THEN M_所定時間設定_企業.[日所定時間]
                 END
            ELSE CASE WHEN ISNULL([M_変形労働ﾊﾟﾀｰﾝ].[日労働時間PA],     0) > 0 THEN [M_変形労働ﾊﾟﾀｰﾝ].[日労働時間PA]
                      WHEN ISNULL([M_社員].[所定時間],                  0) > 0 THEN [M_社員].[所定時間]
                      WHEN ISNULL(M_所定時間設定_店舗.[日所定時間PA],   0) > 0 THEN M_所定時間設定_店舗.[日所定時間PA]
                      WHEN ISNULL(M_所定時間設定_FC企業.[日所定時間PA], 0) > 0 THEN M_所定時間設定_FC企業.[日所定時間PA]
                      WHEN ISNULL(M_所定時間設定_業態.[日所定時間PA],   0) > 0 THEN M_所定時間設定_業態.[日所定時間PA]
                      WHEN ISNULL(M_所定時間設定_企業.[日所定時間PA],   0) > 0 THEN M_所定時間設定_企業.[日所定時間PA]
                 END
       END
  FROM [M_社員] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
    ON [M_店舗].[企業CD] = [M_社員].[企業CD]
   AND [M_店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= :nengappi_1
                                THEN [M_社員].[新店舗CD]
                                ELSE [M_社員].[店舗CD]
                           END
  LEFT JOIN [M_変形労働基本設定] WITH(NOLOCK)
    ON [M_変形労働基本設定].[企業CD] = [M_社員].[企業CD]
  LEFT JOIN [M_変形労働ﾊﾟﾀｰﾝ選択] AS M_変形労働ﾊﾟﾀｰﾝ選択_業態 WITH(NOLOCK)
    ON M_変形労働ﾊﾟﾀｰﾝ選択_業態.企業CD = [M_店舗].[企業CD]
   AND M_変形労働ﾊﾟﾀｰﾝ選択_業態.業態CD = [M_店舗].[業態CD]
   AND M_変形労働ﾊﾟﾀｰﾝ選択_業態.店舗CD = 0
  LEFT JOIN [M_変形労働ﾊﾟﾀｰﾝ選択] AS M_変形労働ﾊﾟﾀｰﾝ選択_店舗 WITH(NOLOCK)
    ON M_変形労働ﾊﾟﾀｰﾝ選択_店舗.企業CD = [M_店舗].[企業CD]
   AND M_変形労働ﾊﾟﾀｰﾝ選択_店舗.業態CD = 0
   AND M_変形労働ﾊﾟﾀｰﾝ選択_店舗.店舗CD = [M_店舗].[店舗CD]
  LEFT JOIN [M_変形労働ﾊﾟﾀｰﾝ] WITH(NOLOCK)
    ON [M_変形労働ﾊﾟﾀｰﾝ].[企業CD] = [M_店舗].[企業CD]
   AND [M_変形労働ﾊﾟﾀｰﾝ].[変形労働ﾊﾟﾀｰﾝCD] = CASE WHEN ISNULL([M_社員].[変形労働ﾊﾟﾀｰﾝCD], 0) > 0 THEN [M_社員].[変形労働ﾊﾟﾀｰﾝCD]
                                                  WHEN ISNULL(M_変形労働ﾊﾟﾀｰﾝ選択_店舗.[変形労働ﾊﾟﾀｰﾝCD], 0) > 0 THEN M_変形労働ﾊﾟﾀｰﾝ選択_店舗.[変形労働ﾊﾟﾀｰﾝCD]
                                                  WHEN ISNULL(M_変形労働ﾊﾟﾀｰﾝ選択_業態.[変形労働ﾊﾟﾀｰﾝCD], 0) > 0 THEN M_変形労働ﾊﾟﾀｰﾝ選択_業態.[変形労働ﾊﾟﾀｰﾝCD]
                                                  ELSE 0
                                             END
   AND [M_変形労働基本設定].[変形労働種別] <> 1
   AND [M_変形労働基本設定].[月変形適用開始日] <= :nengappi_2
   AND [M_変形労働基本設定].[月変形適用終了日] >= :nengappi_3
  LEFT JOIN [M_所定時間設定] AS M_所定時間設定_企業 WITH(NOLOCK)
    ON M_所定時間設定_企業.[企業CD] = [M_店舗].[企業CD]
   AND M_所定時間設定_企業.[業態CD] = 0
   AND M_所定時間設定_企業.[店舗CD] = 0
  LEFT JOIN [M_所定時間設定] AS M_所定時間設定_業態 WITH(NOLOCK)
    ON M_所定時間設定_企業.[企業CD] = [M_店舗].[企業CD]
   AND M_所定時間設定_企業.[業態CD] = [M_店舗].[業態CD]
   AND M_所定時間設定_企業.[店舗CD] = 0
  LEFT JOIN [M_企業修正] AS FC設定 WITH(NOLOCK)
    ON FC設定.[企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
   AND FC設定.[ＦＣ店舗設定] = 1
  LEFT JOIN [M_所定時間設定] AS M_所定時間設定_FC企業 WITH(NOLOCK)
    ON M_所定時間設定_FC企業.[企業CD] = ISNULL(FC設定.[企業CD], 0)
   AND M_所定時間設定_FC企業.[業態CD] = 0
   AND M_所定時間設定_FC企業.[店舗CD] = 0
  LEFT JOIN [M_所定時間設定] AS M_所定時間設定_店舗 WITH(NOLOCK)
    ON M_所定時間設定_企業.[企業CD] = [M_店舗].[企業CD]
   AND M_所定時間設定_企業.[業態CD] = 0
   AND M_所定時間設定_企業.[店舗CD] = [M_店舗].[店舗CD]
 WHERE [M_社員].[企業CD] = :kigyoCode
   AND [M_社員].[社員CD] = :shainCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindStrValue('nengappi_1', $nengappi);
        $stmt->bindStrValue('nengappi_2', $nengappi);
        $stmt->bindStrValue('nengappi_3', $nengappi);

        //SQL実行
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '0';
        }
    }

    /**
     * 遅刻早退計算区分取得処理
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string
     * @throws AspitDatabaseException
     */
    private function selectEarlyDelayCalcSetting(string $kigyoCode, string $tenpoCode): string
    {
        /** @noinspection SqlResolve */
        $sql = <<<sql
SELECT
      遅刻早退計算区分
FROM TMP_店舗別勤怠基本 WITH(NOLOCK)
WHERE
    企業CD = :kigyoCode
AND 店舗CD = :tenpoCode
sql;
        switch ($this->_employeeInfo->getShainKubun()) {
            case ShainMaster::SHAIN_KUBUN_SHAIN :
                // 社員の場合：そのまま
                break;
            case ShainMaster::SHAIN_KUBUN_PART :
                // パートの場合
                $sql = str_replace("遅刻早退計算区分", "遅刻早退計算区分P", $sql);
                break;
            case ShainMaster::SHAIN_KUBUN_ARBEIT :
                // アルバイトの場合
                $sql = str_replace("遅刻早退計算区分", "遅刻早退計算区分A", $sql);
                break;
        }

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $kigyoCode);
            $stmt->bindStrValue('tenpoCode', $tenpoCode);

            //SQL実行
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $message = sprintf("TMP_店舗別勤怠基本が存在しません。【企業CD：%s　店舗CD：%s】", $kigyoCode, $tenpoCode);
            $this->logger->error($message);
            throw new AspitDatabaseException($message);
        }
    }

    /**
     * 打刻用応援データ取得処理
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 社員CD
     * @param string $nengappi     年月日
     * @return array
     * @throws AspitDatabaseException
     */
    private function selectShiftStartEndTime(string $kigyoCode, string $employeeCode, string $nengappi): array
    {

        $sql = <<<sql
SELECT
      出勤時間
    , 退勤時間
FROM E_勤怠F
WHERE
    企業CD = :kigyoCode
AND 社員CD = :employeeCode
AND 年月日 = :nengappi
sql;

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $kigyoCode);
            $stmt->bindStrValue('employeeCode', $employeeCode);
            $stmt->bindStrValue('nengappi', $nengappi);

            //SQL実行
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return ["出勤時間" => "", "退勤時間" => ""];
        }
    }

    /**
     * 遅刻早退の勤務区分を取得（最初の一件のみ）
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string
     * @throws AspitDatabaseException
     */
    private function selectEarlyDelayWorkKubun(string $kigyoCode, string $tenpoCode): string
    {
        /** @noinspection SqlResolve */
        $sql = <<<sql
SELECT
      区分
FROM VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)
WHERE
    企業CD = :kigyoCode
AND 店舗CD = :tenpoCode
AND 分類 = :typeCode
sql;

        try {
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('kigyoCode', $kigyoCode);
            $stmt->bindStrValue('tenpoCode', $tenpoCode);
            $stmt->bindStrValue('typeCode', self::WORK_KUBUN_TYPE_EARLY_DELAY);

            //SQL実行
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return "0";
        }
    }

#endregion


}
