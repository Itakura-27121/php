<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food\Kintai;


//インポート
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\Kintai\DakokuKubun;
use App\Common\Exception\AspitDatabaseArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\DakokuData;
use App\Common\Item\Food\Kintai\ShainSetting;
use App\Common\Utility\DateTimeUtility;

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
    AND 処理ステータス <> 1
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

}
