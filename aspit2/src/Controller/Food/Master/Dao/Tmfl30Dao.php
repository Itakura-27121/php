<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\Food\GetsudoTrait;
use App\Common\Utility\Food\NendoTrait;

/**
 * 「警告設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version  Rev 20.2.5   No.19_017  警告機能追加(s-939、s-1006) by 川浪
 */
class Tmfl30Dao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info, ConnectionNo::KINTAI);
    }

    /**
     * 警告情報取得
     *
     * @param string $kigyoCode 企業CD
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectWarningData(string $kigyoCode)
    {
        $sql = <<<sql
SELECT
     変形労働
    ,年初日
    ,月初日
    ,週初曜日
    ,警告使用開始日
    ,勤怠チェック
    ,シフトチェック
    ,共通チェック
    ,労働時間チェック
    ,留学生管理区分
    ,労基限度設定区分 
    ,ISNULL(警告設定日数_パスポート, 0) AS 警告設定日数_パスポート 
    ,ISNULL(警告設定日数_ビザ, 0) AS 警告設定日数_ビザ 
    ,ISNULL(警告設定日数_在留期間, 0) AS 警告設定日数_在留期間 
    ,企業変形詳細ﾊﾟﾀｰﾝ件数.件数 AS 企業変形詳細ﾊﾟﾀｰﾝ件数
    ,人件費警告金額_交通費 
    ,人件費警告金額_ｶｳﾝﾄ金額 
    ,日毎労働時間チェック区分
    ,警告メール送信内容
    ,警告メール送信タイミング
    ,警告メール送信設定日1
    ,警告メール送信設定日2
    ,警告メール送信設定日3
    ,警告メール送信設定日4
FROM M_企業変形 WITH(NOLOCK)
LEFT JOIN (
    SELECT 
         企業CD
        ,COUNT(*) AS 件数 
    FROM M_企業変形詳細ﾊﾟﾀｰﾝ WITH(NOLOCK)
    GROUP BY 企業CD 
) 企業変形詳細ﾊﾟﾀｰﾝ件数  
ON
    M_企業変形.企業CD = 企業変形詳細ﾊﾟﾀｰﾝ件数.企業CD 
WHERE
    M_企業変形.企業CD = :kigyoCode
sql;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);

            //sql実行
            $ret = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            // データがない場合はデフォルト値を設定
            $kigyo = $this->selectKigyoMaster($kigyoCode);
            $year = date_create("today")->format("Y");

            // 年度開始日の取得
            $nendoDateList = $this->getNendoDateByNendo($year, $kigyo["決算月"], $kigyo["決算日"], $kigyo["年度ﾌﾗｸﾞ"], $kigyo["月度ﾌﾗｸﾞ"]);
            $nendoDate = $nendoDateList["from"];
            // 年度開始日の日付が28以降の場合、翌月1日からを年度開始日とする
            if ((int)substr($nendoDate, 8, 2) > 27) {
                $tmpNendoDate = substr($nendoDate, 0, 7) . "/01";
                $nendoDate = date_create($tmpNendoDate)->modify("+1 month")->format(DateTimeUtility::DATE);
            }

            // 結果配列
            $ret = [
                '年初日'              => date_create($nendoDate)->format("m/d")
                , '月初日'            => date_create($nendoDate)->format("d")
                , '週初曜日'           => (string)((int)$kigyo["週初曜日"] - 1)
                , '警告使用開始日'        => date_create("today")->modify("+1 day")->format(DateTimeUtility::DATE)
                , '警告設定日数_パスポート'   => 0
                , '警告設定日数_ビザ'      => 0
                , '警告設定日数_在留期間'    => 0
                , '企業変形詳細ﾊﾟﾀｰﾝ件数'  => 0
                , '人件費警告金額_交通費'    => 0
                , '人件費警告金額_ｶｳﾝﾄ金額' => 0
                , '変形労働'           => 0
                , '勤怠チェック'         => 0
                , 'シフトチェック'        => 0
                , '共通チェック'         => 0
                , '労働時間チェック'       => 0
                , '留学生管理区分'        => 0
                , '労基限度設定区分'       => 0
                , '日毎労働時間チェック区分'   => 0
                , '警告メール送信内容'      => 0
                , '警告メール送信タイミング'   => 0
                , '警告メール送信設定日1'    => 0
                , '警告メール送信設定日2'    => 0
                , '警告メール送信設定日3'    => 0
                , '警告メール送信設定日4'    => 0

            ];

        }

        return $ret;
    }

    /**
     * M_企業取得
     *
     * @param string $kigyoCode
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function selectKigyoMaster(string $kigyoCode)
    {
        $sql = <<<sql
SELECT
     M_企業.決算月
    ,M_企業.決算日
    ,M_企業.年度ﾌﾗｸﾞ
    ,M_企業.月度ﾌﾗｸﾞ
    ,M_企業.週初曜日
FROM M_企業 WITH(NOLOCK)
WHERE
	M_企業.企業CD = :kigyoCode
sql;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);

            //sql実行
            $ret = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $ret = [];
        }

        return $ret;
    }

    /**
     * メールアドレス情報の取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $fcMode    FCモード
     * @param string $baseDate  基点日
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseUnexpectedException
     */
    public function selectWarningMailDataList(string $kigyoCode, string $fcMode, string $baseDate)
    {
        $sql = "";
        $sql .= " SELECT ";
        $sql .= "        対象店舗TBL.企業CD ";
        $sql .= "       ,対象店舗TBL.企業略称 ";
        $sql .= "       ,対象店舗TBL.店舗CD ";
        $sql .= "       ,対象店舗TBL.店舗名称 ";
        $sql .= "       ,ISNULL(ﾒｰﾙｱﾄﾞﾚｽ設定TBL.送信先ｱﾄﾞﾚｽ, '') AS 送信先ｱﾄﾞﾚｽ ";
        $sql .= "       ,ISNULL(ﾒｰﾙｱﾄﾞﾚｽ設定TBL.送信先ｱﾄﾞﾚｽ2, '') AS 送信先ｱﾄﾞﾚｽ2 ";
        $sql .= "       ,ISNULL(ﾒｰﾙｱﾄﾞﾚｽ設定TBL.送信先ｱﾄﾞﾚｽ3, '') AS 送信先ｱﾄﾞﾚｽ3 ";
        $sql .= " FROM ";
        // 店舗ﾃﾞｰﾀ
        $sql .= " ( ";
        $sql .= "  SELECT ";
        $sql .= "        M_店舗.企業CD ";
        $sql .= "       ,M_企業.企業略称 ";
        $sql .= "       ,M_店舗.店舗CD ";
        $sql .= "       ,M_店舗.店舗名称 ";
        $sql .= "       ,M_店舗.企業CD AS 表示順 ";
        $sql .= "  FROM M_店舗 WITH(NOLOCK) ";
        // 閉店店舗対応
        $sql .= "  INNER JOIN ";
        $sql .= "       (";
        $sql .= $this->getSelectedTenpoSubQuery($fcMode, TenpoKubun::TENPO_HAISOU, $baseDate, 'prefix');
        $sql .= "       ) WK_企業 ";
        $sql .= "  ON ";
        $sql .= "      M_店舗.企業CD = WK_企業.企業CD ";
        $sql .= "  AND M_店舗.店舗CD = WK_企業.店舗CD ";
        $sql .= "  LEFT JOIN M_企業 WITH(NOLOCK) ";
        $sql .= "  ON ";
        $sql .= "      M_店舗.企業CD = M_企業.企業CD";
        if ($fcMode === "2") {
            $sql .= " WHERE M_店舗.企業CD = :kigyoCode ";
        }
        $sql .= " UNION ";
        $sql .= " SELECT ";
        $sql .= "        :kigyoCode_1 AS 企業CD ";
        $sql .= "       ,'本部一括受け' AS 企業略称 ";
        $sql .= "       ,0 AS 店舗CD ";
        $sql .= "       ,'本部一括受け' AS 店舗名称 ";
        $sql .= "       ,0 AS 表示順 ";
        $sql .= " ) AS 対象店舗TBL ";
        $sql .= " LEFT JOIN ";
        $sql .= " ( ";
        $sql .= "    SELECT";
        $sql .= "        企業CD ";
        $sql .= "       ,店舗CD ";
        $sql .= "       ,送信先ｱﾄﾞﾚｽ ";
        $sql .= "       ,送信先ｱﾄﾞﾚｽ2 ";
        $sql .= "       ,送信先ｱﾄﾞﾚｽ3 ";
        $sql .= "    FROM M_環境設定_勤怠_ﾒｰﾙ送信設定 WITH(NOLOCK) ";
        $sql .= " ) ﾒｰﾙｱﾄﾞﾚｽ設定TBL ";
        $sql .= " ON ";
        $sql .= "    ﾒｰﾙｱﾄﾞﾚｽ設定TBL.企業CD = 対象店舗TBL.企業CD ";
        $sql .= " AND ﾒｰﾙｱﾄﾞﾚｽ設定TBL.店舗CD = 対象店舗TBL.店舗CD ";
        $sql .= " ORDER BY ";
        $sql .= "     対象店舗TBL.表示順 ";
        $sql .= "    ,対象店舗TBL.店舗CD ";

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $fcMode, TenpoKubun::TENPO_HAISOU, $baseDate, "prefix");
        if ($fcMode === "2") {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        }
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);

        //sql実行
        return $stmt->selectArrayData();
    }

    /**
     * SVRメールアドレス情報の取得
     *
     * @param string $kigyoCode 企業CD
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectSvrMailDataList(string $kigyoCode)
    {
        $sql = <<<sql
SELECT
    企業内SVRユーザー.企業CD
  , 企業内SVRユーザー.ﾛｸﾞｲﾝﾕｰｻﾞID
  , CASE WHEN M_ユーザ.ﾕｰｻﾞ名 <> '' 
         THEN M_ユーザ.ﾕｰｻﾞ名
         ELSE '(会員様コード : ' + 企業内SVRユーザー.ﾛｸﾞｲﾝﾕｰｻﾞID + ')' END AS ﾕｰｻﾞ名
  , ISNULL(M_環境設定_勤怠_SVRﾒｰﾙ送信設定.送信先ｱﾄﾞﾚｽ ,'') AS 送信先ｱﾄﾞﾚｽ 
FROM
  ( 
    SELECT DISTINCT
        企業CD
      , ﾛｸﾞｲﾝﾕｰｻﾞID 
    FROM
      M_SVR担当店舗 WITH (NOLOCK) 
    WHERE
      ﾛｸﾞｲﾝ企業CD = 企業CD 
  ) AS 企業内SVRユーザー
  INNER JOIN M_ユーザ WITH(NOLOCK)
     ON M_ユーザ.ﾕｰｻﾞID = 企業内SVRユーザー.ﾛｸﾞｲﾝﾕｰｻﾞID
    AND M_ユーザ.企業CD = 企業内SVRユーザー.企業CD
    AND M_ユーザ.利用者区分 = 5
  LEFT JOIN M_環境設定_勤怠_SVRﾒｰﾙ送信設定 WITH(NOLOCK)
    ON M_環境設定_勤怠_SVRﾒｰﾙ送信設定.SVR企業CD = 企業内SVRユーザー.企業CD 
    AND M_環境設定_勤怠_SVRﾒｰﾙ送信設定.SVRユーザID = 企業内SVRユーザー.ﾛｸﾞｲﾝﾕｰｻﾞID 
WHERE
  企業内SVRユーザー.企業CD = :kigyoCode
sql;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);

        //sql実行
        return $stmt->selectArrayData();
    }

    /**
     * 警告カテゴリデータ（法令項目）を取得
     *
     * @param string $kigyoCode
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectWarningCategoryData(string $kigyoCode)
    {

        $sql = <<<sql
SELECT 
   MNT_警告カテゴリマスタ.カテゴリCD
 , MNT_警告カテゴリマスタ.カテゴリ名称
 , ISNULL(M_警告チェック設定.警告フラグ, CASE WHEN MNT_警告カテゴリマスタ.カテゴリCD IN ( 13 , 14 ) THEN 0 ELSE 1 END) AS 警告フラグ
 , ISNULL(M_警告チェック設定.警告メール送信フラグ, CASE WHEN MNT_警告カテゴリマスタ.カテゴリCD IN ( 13 , 14 ) THEN 0 ELSE 1 END) AS 警告メール送信フラグ
 , 0 AS 識別区分
 , MNT_警告カテゴリマスタ.カテゴリCD AS 警告識別CD
FROM MNT_警告カテゴリマスタ WITH(NOLOCK) 
LEFT JOIN M_警告チェック設定 WITH(NOLOCK)
  ON M_警告チェック設定.企業CD = :kigyoCode
 AND M_警告チェック設定.識別区分 = 0
 AND M_警告チェック設定.警告識別CD = MNT_警告カテゴリマスタ.カテゴリCD
WHERE MNT_警告カテゴリマスタ.法令フラグ = 1
ORDER BY
    MNT_警告カテゴリマスタ.表示順
  , MNT_警告カテゴリマスタ.カテゴリCD
  , M_警告チェック設定.警告識別CD
sql;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);

        //sql実行
        return $stmt->selectArrayData();
    }

    /**
     * 警告カテゴリデータおよび警告詳細データを取得（法令項目以外）
     *
     * @param string $kigyoCode
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function selectWarningDetailsData(string $kigyoCode)
    {

        $sql = <<<sql
SELECT 
  MNT_警告カテゴリマスタ.カテゴリCD
  , MNT_警告カテゴリマスタ.カテゴリ名称
  , MNT_警告マスタ.警告略称
  , 1 AS 識別区分
  , CASE 
    WHEN ROW_NUMBER() OVER ( 
      PARTITION BY
        MNT_警告カテゴリマスタ.カテゴリCD 
      ORDER BY
        MNT_警告カテゴリマスタ.表示順
        , MNT_警告カテゴリマスタ.カテゴリCD
        , MNT_警告マスタ.警告CD
    ) = 1 
      THEN 1 
    ELSE 0 
    END AS カテゴリCDキーブレイク
  , MNT_警告マスタ.警告CD AS 警告識別CD
  , 警告フラグ
  , 警告メール送信フラグ
  , CASE 
    WHEN  企業カテゴリ単位設定有無テーブル.警告設定有フラグ = 1 
      THEN '設定有'
    ELSE '設定無' 
    END AS 警告設定有無ラベル
  , CASE 
    WHEN 企業カテゴリ単位設定有無テーブル.警告メール送信設定有フラグ = 1 
      THEN '設定有' 
    ELSE '設定無' 
    END AS 警告メール送信設定有無ラベル
	,MNT_警告カテゴリマスタ.表示順	 
FROM
  MNT_警告カテゴリマスタ WITH(NOLOCK) 
  LEFT JOIN MNT_警告マスタ WITH(NOLOCK) 
    ON MNT_警告カテゴリマスタ.カテゴリCD = MNT_警告マスタ.カテゴリCD 
  LEFT JOIN M_警告チェック設定 WITH(NOLOCK)
    ON 企業CD = :kigyoCode
    AND 識別区分 = 1
    AND MNT_警告マスタ.警告CD = M_警告チェック設定.警告識別CD
  LEFT JOIN (
    SELECT
      M_警告チェック設定.企業CD
      , MNT_警告マスタ.カテゴリCD
      , MAX(CONVERT(int, 警告フラグ)) AS 警告設定有フラグ
      , MAX(CONVERT(int, 警告メール送信フラグ)) AS 警告メール送信設定有フラグ
    FROM
      MNT_警告カテゴリマスタ WITH(NOLOCK) 
      LEFT JOIN MNT_警告マスタ WITH(NOLOCK)
        ON MNT_警告マスタ.カテゴリCD= MNT_警告カテゴリマスタ.カテゴリCD
      LEFT JOIN M_警告チェック設定 WITH(NOLOCK) 
        ON  M_警告チェック設定.識別区分=1
        AND M_警告チェック設定.警告識別CD=MNT_警告マスタ.警告CD
    GROUP BY
      M_警告チェック設定.企業CD
      , MNT_警告マスタ.カテゴリCD
  ) AS 企業カテゴリ単位設定有無テーブル
    ON 企業カテゴリ単位設定有無テーブル.企業CD = M_警告チェック設定.企業CD
    AND 企業カテゴリ単位設定有無テーブル.カテゴリCD = MNT_警告マスタ.カテゴリCD
WHERE MNT_警告カテゴリマスタ.法令フラグ = 0 
ORDER BY MNT_警告カテゴリマスタ.表示順, MNT_警告カテゴリマスタ.カテゴリCD,M_警告チェック設定.警告識別CD 
sql;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);

        //sql実行
        return $stmt->selectArrayData();
    }

    /**
     * 警告設定更新処理
     *
     * @param array  $data       更新対象データ配列
     * @param string $userId     ユーザーID
     * @param string $updateDate 更新日付
     * @return int 処理件数
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function registerWarningSetting(array $data, string $userId, string $updateDate)
    {
        // M_企業変形の登録
        $count = $this->deleteInsertKigyoChange($data, $userId, $updateDate);

        // M_環境設定_勤怠_ﾒｰﾙ送信設定の登録
        $count += $this->deleteInsertMailSendSetting($data, $userId, $updateDate);

        // M_環境設定_勤怠_SVRﾒｰﾙ送信設定の登録
        $count += $this->deleteInsertSvrMailSendSetting($data, $userId, $updateDate);

        // M_警告カテゴリ設定の登録
        $count += $this->deleteInsertWarningCategory($data, $userId, $updateDate);

        return $count;
    }

    /**
     * M_企業変形の登録処理
     *
     * @param array  $data       更新対象データ配列
     * @param string $userId     ユーザーID
     * @param string $updateDate 更新日付
     * @return int 処理件数
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function deleteInsertKigyoChange(array $data, string $userId, string $updateDate)
    {
        $sql = <<<sql
DELETE FROM [dbo].[M_企業変形]
WHERE 企業CD = :kigyoCode
sql;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        //sql実行
        $stmt->executeSql();

        $sql = <<<sql
INSERT INTO M_企業変形 (
	 企業CD
	,変形労働
	,年初日
	,月初日
	,週初曜日
	,警告使用開始日
	,勤怠チェック
	,シフトチェック
	,共通チェック
	,労働時間チェック
	,留学生管理区分
	,労基限度設定区分 
	,警告設定日数_パスポート 
	,警告設定日数_ビザ 
	,警告設定日数_在留期間 
	,人件費警告金額_交通費 
	,人件費警告金額_ｶｳﾝﾄ金額 
	,日毎労働時間チェック区分
	,警告メール送信内容
	,警告メール送信タイミング
	,警告メール送信設定日1
	,警告メール送信設定日2
	,警告メール送信設定日3
	,警告メール送信設定日4 
	,ﾕｰｻﾞID
	,更新日付
) VALUES (
	 :kigyoCode
	,:changeWorkType
	,:yearStartDay
	,:monthStartDay
	,:weekStartDay
	,:warningStartDay
	,:performanceCheck
	,:shiftCheck
	,:commonCheck
	,:workTimeCheck
	,:kanriKubun
	,:limitSettingKubun
	,:warningLimit_passport
	,:warningLimit_visa
	,:warningLimit_stay
	,:personalCostWarning_trafficCost
	,:personalCostWarning_count
	,:dailyWorkTimeCheckKubun
	,:warningMail
	,:warningMailTiming
	,:warningMailDay1
	,:warningMailDay2
	,:warningMailDay3
	,:warningMailDay4
	,:userId
	,:updateDate
)
sql;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('changeWorkType', $data["changeWorkType"]);
        $stmt->bindStrValue('yearStartDay', $data["yearStartMonth"] . "/" . $data["monthStartDay"]);
        $stmt->bindStrValue('monthStartDay', $data["monthStartDay"]);
        $stmt->bindIntValue('weekStartDay', $data["weekStartDay"]);
        $stmt->bindStrValue('warningStartDay', $data["warningStartDate_Y"] . "/" . $data["warningStartDate_M"] . "/" . $data["warningStartDate_D"]);
        $stmt->bindIntValue('performanceCheck', $data["performanceCheck"]);
        $stmt->bindIntValue('shiftCheck', $data["shiftCheck"]);
        $stmt->bindIntValue('commonCheck', $data["commonCheck"]);
        $stmt->bindIntValue('workTimeCheck', $data["workTimeCheck"]);
        $stmt->bindIntValue('kanriKubun', array_key_exists("kanriKubunPkey", $data) ? $data["kanriKubunPkey"] : "0");
        $stmt->bindIntValue('limitSettingKubun', $data["limitSettingKubun"]);
        $stmt->bindStrValue('warningLimit_passport', empty($data["warningLimit_passport"]) ? "0" : $data["warningLimit_passport"]);
        $stmt->bindStrValue('warningLimit_visa', empty($data["warningLimit_visa"]) ? "0" : $data["warningLimit_visa"]);
        $stmt->bindStrValue('warningLimit_stay', empty($data["warningLimit_stay"]) ? "0" : $data["warningLimit_stay"]);
        $stmt->bindStrValue('personalCostWarning_trafficCost', $data["personalCostWarning_trafficCost"]);
        $stmt->bindStrValue('personalCostWarning_count', $data["personalCostWarning_count"]);
        $stmt->bindIntValue('dailyWorkTimeCheckKubun', $data["dailyWorkTimeCheckKubun"]);
        $stmt->bindIntValue('warningMail', $data["warningMail"]);
        $stmt->bindIntValue('warningMailTiming', $data["warningMailTiming"]);
        //警告メール送信設定日1～4の空白値を上詰めにする。
        $formattedArray = [];
        for ($i = 1; $i <= 4; $i++) {
            if ($data["warningMailDay" . $i] !== "0") {
                $formattedArray[] = $data["warningMailDay" . $i];
            }
        }
        $formattedArray = array_unique($formattedArray);    //重複値排除
        sort($formattedArray);                              //昇順ソート
        $formattedArray += [0, 0, 0, 0];
        for ($i = 0; $i < 4; $i++) {
            $stmt->bindIntValue('warningMailDay' . ($i + 1), $formattedArray[$i]);
        }
        $stmt->bindStrValue('userId', $userId);
        $stmt->bindStrValue('updateDate', $updateDate);

        //sql実行
        return $stmt->executeSql();
    }

    /**
     * M_環境設定_勤怠_ﾒｰﾙ送信設定の登録処理
     *
     * @param array  $data       更新対象データ配列
     * @param string $userId     ユーザーID
     * @param string $updateDate 更新日付
     * @return int 処理件数
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function deleteInsertMailSendSetting(array $data, string $userId, string $updateDate)
    {
        $listCount = $data["hidSendMailDataCount"];

        if ($listCount <= 0) {
            return 0;
        }

        $sql = <<<sql
        DELETE FROM [dbo].[M_環境設定_勤怠_ﾒｰﾙ送信設定]
sql;

        $whereList = [];
        for ($i = 0; $i < $listCount; $i++) {
            $whereList[] = "(企業CD = :kigyoCode_{$i} AND 店舗CD = :tenpoCode_{$i})";
        }
        $sql .= " WHERE " . implode(" OR ", $whereList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        for ($i = 0; $i < $listCount; $i++) {
            $stmt->bindIntValue("kigyoCode_{$i}", $data["hidSendMailKigyo_{$i}"]);
            $stmt->bindIntValue("tenpoCode_{$i}", $data["hidSendMailTenpo_{$i}"]);
        }

        //sql実行
        $stmt->executeSql();

        // INSERT用オブジェクトの生成 (パラメータ化クエリのバインド数上限2,100個に対応) 
        $insertListSplitedArr = [];
        for ($i = 0; $i < $listCount; $i++) {
            $insertListSplitedArr[] = array(
                "kigyoCode"  => $data["hidSendMailKigyo_{$i}"]
            , "tenpoCode"    => $data["hidSendMailTenpo_{$i}"]
            , "sendAddress1" => $data["sendMailAddress1_{$i}"]
            , "sendAddress2" => $data["sendMailAddress2_{$i}"]
            , "sendAddress3" => $data["sendMailAddress3_{$i}"]
            );
        }
        // ( 最大パラメータ数2,100 / 7パラメータ(/1行) = 300行未満になるように配列を分割する )
        $insertListSplitedArr = array_chunk($insertListSplitedArr, 299);

        $insertCount = 0;
        foreach ($insertListSplitedArr as $insertList) {
            //SQL構築(INSERT部)
            $sql =
                /** @lang text */
                <<<SQLPARTS
            INSERT INTO [M_環境設定_勤怠_ﾒｰﾙ送信設定] (
                [企業CD]
                ,[店舗CD]
                ,[送信先ｱﾄﾞﾚｽ]
                ,[送信先ｱﾄﾞﾚｽ2]
                ,[送信先ｱﾄﾞﾚｽ3]
                ,[ﾕｰｻﾞID]
                ,[更新日付]
            ) VALUES
SQLPARTS;
            //SQL構築(VALUES部)
            $sqlValueList = [];
            foreach ($insertList as $i => $insertObj) {
                $sqlValueList[] = <<<SQLPARTS
                (
                :kigyoCode_{$i}
                ,:tenpoCode_{$i}
                ,:sendAddress1_{$i}
                ,:sendAddress2_{$i}
                ,:sendAddress3_{$i}
                ,:userId_{$i}
                ,:updateDate_{$i}
                )
SQLPARTS;
            }
            $sql .= implode(',', $sqlValueList);
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            foreach ($insertList as $i => $insertObj) {
                $stmt->bindIntValue("kigyoCode_{$i}", $insertObj["kigyoCode"]);
                $stmt->bindIntValue("tenpoCode_{$i}", $insertObj["tenpoCode"]);
                $stmt->bindStrValue("sendAddress1_{$i}", $insertObj["sendAddress1"]);
                $stmt->bindStrValue("sendAddress2_{$i}", $insertObj["sendAddress2"]);
                $stmt->bindStrValue("sendAddress3_{$i}", $insertObj["sendAddress3"]);
                $stmt->bindStrValue("userId_{$i}", $userId);
                $stmt->bindStrValue("updateDate_{$i}", $updateDate);
            }
            //INSERT実行
            $insertCount += $stmt->executeSql();
        }

        return $insertCount;
    }

    /**
     * M_環境設定_勤怠_SVRﾒｰﾙ送信設定の登録処理
     *
     * @param array  $data       更新対象データ配列
     * @param string $userId     ユーザーID
     * @param string $updateDate 更新日付
     * @return int 処理件数
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private
    function deleteInsertSvrMailSendSetting(array $data, string $userId, string $updateDate)
    {
        $listCount = $data["hidSendSvrMailDataCount"];

        if ($listCount <= 0) {
            return 0;
        }

        $whereList = [];
        $sql = <<<sql
        DELETE FROM [dbo].[M_環境設定_勤怠_SVRﾒｰﾙ送信設定]
sql;
        for ($i = 0; $i < $listCount; $i++) {
            $whereList[] = "(SVR企業CD = :kigyoCode_{$i} AND SVRユーザID = :svrUserId_{$i})";
        }
        $sql .= " WHERE " . implode(" OR ", $whereList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        for ($i = 0; $i < $listCount; $i++) {
            $stmt->bindIntValue('kigyoCode_' . $i, $data["hidSvrMail_KigyoCode_{$i}"]);
            $stmt->bindStrValue('svrUserId_' . $i, $data["hidSvrMail_SvrUserId_{$i}"]);
        }
        //sql実行
        $stmt->executeSql();

        //SQL構築(INSERT部)
        $sql = /** @lang text */
            <<<SQLPARTS
        INSERT INTO M_環境設定_勤怠_SVRﾒｰﾙ送信設定 (
           SVR企業CD
          ,SVRユーザID
          ,送信先ｱﾄﾞﾚｽ
          ,ﾕｰｻﾞID
          ,更新日付
        ) VALUES 
SQLPARTS;

        //SQL構築(VALUES部)
        $sqlValueList = [];
        for ($i = 0; $i < $listCount; $i++) {
            $sqlValueList[] = <<<SQLPARTS
            (
              :kigyoCode_{$i}
              ,:svrUserId_{$i}
              ,:svrSendAddress_{$i}
              ,:userId_{$i}
              ,:updateDate_{$i}
            )
SQLPARTS;
        }

        $sql .= implode(',', $sqlValueList);
        $stmt = $this->prepare($sql);
        //プリペアドステートメント
        for ($i = 0; $i < $listCount; $i++) {
            $stmt->bindIntValue("kigyoCode_{$i}", $data["hidSvrMail_KigyoCode_{$i}"]);
            $stmt->bindStrValue("svrUserId_{$i}", $data["hidSvrMail_SvrUserId_{$i}"]);
            $stmt->bindStrValue("svrSendAddress_{$i}", $data["hidSvrMail_SendAddress_{$i}"]);
            $stmt->bindStrValue("userId_{$i}", $userId);
            $stmt->bindStrValue("updateDate_{$i}", $updateDate);
        }

        //sql実行
        return $stmt->executeSql();
    }


    /**
     * M_警告カテゴリ設定の登録処理
     *
     * @param array  $data       更新対象データ配列
     * @param string $userId     ユーザーID
     * @param string $updateDate 更新日付
     * @return int 処理件数
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private
    function deleteInsertWarningCategory(array $data, string $userId, string $updateDate)
    {

        $sql = <<<sql
        DELETE FROM [dbo].[M_警告チェック設定]
        WHERE 企業CD = :kigyoCode
sql;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        //sql実行
        $stmt->executeSql();

        //SQL構築(INSERT部)
        $sql = /** @lang text */

            <<<SQLPARTS
       INSERT INTO [M_警告チェック設定] 
       ( 	 [企業CD]
           ,[識別区分]
           ,[警告識別CD]
           ,[警告フラグ]
           ,[警告メール送信フラグ]
           ,[ﾕｰｻﾞID]
           ,[更新日付]
       ) VALUES 
SQLPARTS;
        //SQL構築(VALUES部)
        $sqlValueList = [];
        for ($i = 0; $i < $data["hidWarningCategoryCounts"] + $data["hidWarningDetailsCounts"]; $i++) {
            $sqlValueList[] = <<<SQLPARTS
            (
             :kigyoCode_{$i}
            ,:identificationIndicator_{$i}
            ,:identificationCode_{$i}
            ,:warningFlag_{$i}
            ,:warningMailSendFlag_{$i}
            ,:userId_{$i}
            ,:updateDate_{$i}
            )
SQLPARTS;
        }
        $sql .= implode(',', $sqlValueList);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        for ($i = 0; $i < $data["hidWarningCategoryCounts"] + $data["hidWarningDetailsCounts"]; $i++) {
            $stmt->bindIntValue('kigyoCode_' . $i, $this->getAspitSession()->workComCode());
            $stmt->bindIntValue('identificationIndicator_' . $i, $data["identificationIndicator_" . $i]);
            $stmt->bindIntValue('identificationCode_' . $i, $data["identificationCode_" . $i]);
            $stmt->bindIntValue('warningFlag_' . $i, $data["warningCategory_" . $i]);
            $stmt->bindIntValue('warningMailSendFlag_' . $i, $data["warningCategory_" . $i . "_mail"]);
            $stmt->bindStrValue('userId_' . $i, $userId);
            $stmt->bindStrValue('updateDate_' . $i, $updateDate);
        }
        //INSERT実行
        return $stmt->executeSql();
    }

//getGetsudo()とgetGetsudoDate()とgetGetsudoDateByDate()を追加
    use GetsudoTrait;
    use NendoTrait;
}

