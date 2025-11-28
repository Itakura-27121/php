<?php

/**
 * Aspit
 */

declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Utility\Food\GetsudoTrait;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;

/**
 * 「勤怠入力」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.2.15  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version  Rev 18.11.16 No.17_088 勤怠大改修PJ_2次 ページ機能追加 by 岩武
 * @version  Rev 19.1.11  No.17_089 勤怠大改修PJ_3次 明細背景色変更 by 岩武
 * @version  Rev 19.10.1  【保守対応】強制更新時に応援データが削除される不具合対応(help-4624) by 岩武
 * @version  Rev 19.12.26 【保守対応】有休失効前に遡って有休を消化したい(help-4965) by 岩武
 * @version  Rev 20.3.23  【保守対応】No.120 勤怠の確認処理をしているが勤怠入力ができてしまう(help-5398) by 吉村み
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 20.6.29  【保守対応】勤怠入力タイムアウトエラー(help-5725) by tamura
 * @version  Rev 20.8.17  【保守対応】勤怠入力がエラーになって開けない(help-5878) by tamura
 * @version  Rev 20.8.26  【保守対応】反映されている交通費がおかしい(help-5805) by 西野
 * @version  Rev 21.6.4   【保守対応】勤怠実績の修正データ検索(help-6766) by 鈴木
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 22.4.28  No.364 【保守対応】勤怠入力でシフト反映がされない不具合対応(help-7762) by 西野
 * @version  Rev 23.5.19  No.743 【保守対応】交通費が反映されていない(help-9508) by 松尾
 * @version  Rev 23.9.29  V2A9-854 自店交通費の仕様改修（s-1216） by 吉村
 * @version  Rev 24.3.12  V2A9-878 勤怠締店舗確認済時の勤怠データ再計算の仕様変更（s-1273）  by 山下
 * @version  Rev 24.4.17  【保守対応】交通費が反映していない原因を教えていただきたい (help-11227) by 廣瀬
 * @version  Rev 24.5.15  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 * @version  Rev 25.1.14  V2A9-870 勤怠締プログラム強化（s-1270） by 松本
 * @version  Rev 25.9.16  V2A9-1171 応援交通費の反映仕様改修（s-1387） by 松本
 */
class Tbf050Dao extends BaseKintaiDao
{
    /** 検索条件 */
    /** 日付指定 */
    const SEARCH_NENGAPPI = '1';
    /** 従業員指定 */
    const SEARCH_EMPLOYEE = '2';
    /** 期間指定 */
    const SEARCH_DATE_PERIOD = '3';

    /** 検索条件(期間指定) */
    /** 日付跨ぎ */
    const SEARCH_DATE_PERIOD_OVERNIGHT = '1';
    /** エラーデータ */
    const SEARCH_DATE_PERIOD_ERROR_DATA = '2';
    /** 打刻差異 */
    const SEARCH_DATE_PERIOD_DAKOKU_DIFFERENCE = '3';
    /** 打刻無 */
    const SEARCH_DATE_PERIOD_DAKOKU_NOTHING = '4';
    /** 応援先部署不明エラーデータ */
    const SEARCH_DATE_PERIOD_UNKNOWN_ERROR_DATA = '5';

    /** [M_勤怠基本].[遅刻早退計算区分] */
    /** シフトから計算 */
    const LATE_EARLY_SHIFT = '1';
    /** 勤怠基本情報から計算 */
    const LATE_EARLY_KINTAI_CONFIG = '2';
    /** 日の所定労働時間から計算 */
    const LATE_EARLY_PRESCRIBED_HOUR = '3';

    /** 半日所定時間PAﾌﾗｸﾞ */
    /** 設定する */
    const HALF_DAY_WORK_PA_ON = '1';
    /** 設定しない */
    const HALF_DAY_WORK_PA_OFF = '2';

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
     * 勤怠申請使用フラグ,勤怠シフトアプリ使用フラグ取得
     *
     * @param string $kigyoCode 企業CD
     * @return array 勤怠申請使用フラグ,勤怠シフトアプリ使用フラグ
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiShinseiAndKintaiAppUseFlag($kigyoCode): array
    {
        $sql = <<<SQL
SELECT
  勤怠申請使用フラグ, 勤怠シフトアプリ使用フラグ
FROM
  M_勤怠基本 WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectFirstRow();
    }

    /**
     * [M_勤怠基本勤務区分設定]レコード取得処理。
     * 半休有無それぞれ取得すること
     *
     * @param string $halfDay   半休有無(0:なし、1:あり)
     * @param string $working   (種別)出勤有無（0:なし、1:あり）
     * @param string $kigyoCode [M_勤怠基本勤務区分設定].[企業CD]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectWorkKubunInfo(string $halfDay, string $working, string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 FORMAT(ISNULL(M_勤怠基本勤務区分設定_企業固定.区分, M_勤怠基本勤務区分設定.区分), '00')
  + CONVERT(VARCHAR, ISNULL(M_勤怠基本勤務区分設定_企業固定.種別, M_勤怠基本勤務区分設定.種別))
  + FORMAT(ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類), '00') AS 区分
,ISNULL(M_勤怠基本勤務区分設定_企業固定.略称, M_勤怠基本勤務区分設定.略称) AS 区分名称
FROM M_勤怠基本勤務区分設定 WITH(NOLOCK)
LEFT JOIN M_勤怠基本勤務区分設定_企業固定 WITH(NOLOCK)
ON M_勤怠基本勤務区分設定_企業固定.区分 = M_勤怠基本勤務区分設定.区分
AND M_勤怠基本勤務区分設定_企業固定.企業CD = :kigyoCode_1
LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
ON TMP_店舗別勤怠基本.企業CD = :kigyoCode_2
AND TMP_店舗別勤怠基本.店舗CD = 0
WHERE (M_勤怠基本勤務区分設定.企業CD = 0
OR M_勤怠基本勤務区分設定.企業CD = :kigyoCode_3)
AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 0
AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> CASE WHEN TMP_店舗別勤怠基本.有休管理設定ﾌﾗｸﾞ = 0 THEN 5 ELSE 0 END
AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> CASE WHEN TMP_店舗別勤怠基本.有休管理設定ﾌﾗｸﾞ = 0 THEN 7 ELSE 0 END
SQL;
        if (!$halfDay) {
            //社員区分=PAかつM_所定時間設定.半日所定時間PAﾌﾗｸﾞ=2(設定しない)の場合、勤務区分に半休を表示しない
            $sql .= ' AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 7';
            $sql .= ' AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 8';
        }
        if (!$working) {
            //未来日の場合、勤務区分に種別=0:出勤を表示しない
            $sql .= ' AND ISNULL(M_勤怠基本勤務区分設定_企業固定.種別, M_勤怠基本勤務区分設定.種別) <> 0';
        }
        $sql .= ' ORDER BY ISNULL(M_勤怠基本勤務区分設定_企業固定.表示順, M_勤怠基本勤務区分設定.表示順)';
        $sql .= ' ,ISNULL(M_勤怠基本勤務区分設定_企業固定.区分, M_勤怠基本勤務区分設定.区分)';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCode);
        return $stmt->selectKeyValueData();
    }

    /**
     * [M_勤怠基本勤務区分設定]レコード取得処理。
     * 有休有無、半休有無それぞれ取得すること
     *
     * @param string $holiday        有休有無(0:なし、1:あり)
     * @param string $halfDay        半休有無(0:なし、1:あり)
     * @param string $working        (種別)出勤有無(0:なし、1:あり)
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectWorkKubunInfoFc(string $holiday, string $halfDay, string $working, string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 FCｵｰﾅｰ企業CD
,FORMAT(ISNULL(M_勤怠基本勤務区分設定_企業固定.区分, M_勤怠基本勤務区分設定.区分), '00')
  + CONVERT(VARCHAR, ISNULL(M_勤怠基本勤務区分設定_企業固定.種別, M_勤怠基本勤務区分設定.種別))
  + FORMAT(ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類), '00') AS 区分
,ISNULL(M_勤怠基本勤務区分設定_企業固定.略称, M_勤怠基本勤務区分設定.略称) AS 区分名称
FROM
(SELECT * FROM M_勤怠基本勤務区分設定 WITH(NOLOCK)
,(SELECT WB_勤怠実績ﾃﾞｰﾀ更新F.FCｵｰﾅｰ企業CD FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.ＦＣ店舗設定 = 1
  GROUP BY WB_勤怠実績ﾃﾞｰﾀ更新F.FCｵｰﾅｰ企業CD) AS WB_勤怠実績ﾃﾞｰﾀ更新F
 WHERE (M_勤怠基本勤務区分設定.企業CD = 0
 OR M_勤怠基本勤務区分設定.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.FCｵｰﾅｰ企業CD)) AS M_勤怠基本勤務区分設定
LEFT JOIN M_勤怠基本勤務区分設定_企業固定 WITH(NOLOCK)
ON M_勤怠基本勤務区分設定.FCｵｰﾅｰ企業CD = M_勤怠基本勤務区分設定_企業固定.企業CD
AND M_勤怠基本勤務区分設定.区分 = M_勤怠基本勤務区分設定_企業固定.区分
WHERE ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 0
SQL;
        if (!$holiday) {
            //TMP_店舗別勤怠基本.有休管理設定ﾌﾗｸﾞ=0(設定しない)の場合、勤務区分に有休を表示しない
            $sql .= ' AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 5';
            $sql .= ' AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 7';
        }
        if (!$halfDay) {
            //社員区分=PAかつM_所定時間設定.半日所定時間PAﾌﾗｸﾞ=2(設定しない)の場合、勤務区分に半休を表示しない
            $sql .= ' AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 7';
            $sql .= ' AND ISNULL(M_勤怠基本勤務区分設定_企業固定.分類, M_勤怠基本勤務区分設定.分類) <> 8';
        }
        if (!$working) {
            //未来日の場合、勤務区分に種別=0:出勤を表示しない
            $sql .= ' AND ISNULL(M_勤怠基本勤務区分設定_企業固定.種別, M_勤怠基本勤務区分設定.種別) <> 0';
        }
        $sql .= ' ORDER BY FCｵｰﾅｰ企業CD';
        $sql .= ' ,ISNULL(M_勤怠基本勤務区分設定_企業固定.表示順, M_勤怠基本勤務区分設定.表示順)';
        $sql .= ' ,ISNULL(M_勤怠基本勤務区分設定_企業固定.区分, M_勤怠基本勤務区分設定.区分)';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        return $stmt->selectArrayData();
    }

    /**
     * [M_社員]レコード取得処理。
     *
     * @param string $kigyoCode     [M_社員].[企業CD]
     * @param string $employeeCode  [M_社員].[社員CD]
     * @param string $employeeKubun [M_社員].[社員区分]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectEmployeeInfoInterim(string $kigyoCode, string $employeeCode, string $employeeKubun): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 '(' + CONVERT(NVARCHAR, M_社員.表示用社員CD) + ')' + M_社員.氏名 AS 社員名
,CASE WHEN M_社員.社員区分 = 0 THEN '社' WHEN M_社員.社員区分 = 1 THEN 'P' ELSE 'A' END AS 社員区分名
FROM M_社員 WITH(NOLOCK)
WHERE M_社員.企業CD = :kigyoCode
AND M_社員.社員CD = :employeeCode
SQL;
        if ($employeeKubun === self::EMPLOYEE_SHAIN) {
            $sql .= ' AND M_社員.社員区分 = 0';
        } elseif ($employeeKubun === self::EMPLOYEE_PA) {
            $sql .= ' AND M_社員.社員区分 <> 0';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        try {
            $employeeInfo = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す(呼出元で判断する)
            $employeeInfo = array();
        }
        return $employeeInfo;
    }

    /**
     * [M_社員][TMP_店舗別勤怠基本]レコード取得処理。
     *
     * @param string $kigyoCode    [M_社員].[企業CD]
     * @param string $employeeCode [M_社員].[社員CD]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectEmployeeConfig(string $kigyoCode, string $employeeCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.締日 ELSE TMP_店舗別勤怠基本.締日PA END AS 締日
,CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ ELSE TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA END AS 月度ﾌﾗｸﾞ
,TMP_店舗別勤怠基本.日付切替時刻
,M_社員.新店舗開始日
,M_社員.店舗CD
,M_社員.新店舗CD
,CASE WHEN M_店舗.FCｵｰﾅｰ企業CD IS NOT NULL THEN M_店舗.FCｵｰﾅｰ企業CD ELSE ISNULL(M_新店舗.FCｵｰﾅｰ企業CD, 0) END AS FCｵｰﾅｰ企業CD
,CASE WHEN M_店舗.FCｵｰﾅｰ企業CD IS NOT NULL THEN ISNULL(FCｵｰﾅｰ企業修正.ＦＣ店舗設定, 0) ELSE ISNULL(新FCｵｰﾅｰ企業修正.ＦＣ店舗設定, 0) END AS ＦＣ店舗設定
,M_社員.社員区分
,M_社員.入社年月日
,M_社員.退社年月日
,TMP_店舗別勤怠基本.入社前猶予期間
,TMP_店舗別勤怠基本.退社後猶予期間
FROM M_社員 WITH(NOLOCK)
INNER JOIN TMP_店舗別勤怠基本 AS TMP_店舗別勤怠基本 WITH(NOLOCK)
ON M_社員.企業CD = TMP_店舗別勤怠基本.企業CD
AND M_社員.店舗CD = TMP_店舗別勤怠基本.店舗CD
INNER JOIN TMP_店舗別勤怠基本 AS TMP_新店舗別勤怠基本 WITH(NOLOCK)
ON M_社員.企業CD = TMP_新店舗別勤怠基本.企業CD
AND M_社員.新店舗CD = TMP_新店舗別勤怠基本.店舗CD
LEFT JOIN M_店舗 WITH(NOLOCK)
ON M_社員.企業CD = M_店舗.企業CD
AND M_社員.店舗CD = M_店舗.店舗CD
LEFT JOIN M_店舗 AS M_新店舗 WITH(NOLOCK)
ON M_社員.企業CD = M_新店舗.企業CD
AND M_社員.新店舗CD = M_新店舗.店舗CD
LEFT JOIN M_企業修正 AS FCｵｰﾅｰ企業修正 WITH(NOLOCK)
ON M_店舗.FCｵｰﾅｰ企業CD = FCｵｰﾅｰ企業修正.企業CD
LEFT JOIN M_企業修正 AS 新FCｵｰﾅｰ企業修正 WITH(NOLOCK)
ON M_新店舗.FCｵｰﾅｰ企業CD = 新FCｵｰﾅｰ企業修正.企業CD
WHERE M_社員.企業CD = :kigyoCode
AND M_社員.社員CD = :employeeCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        try {
            $employeeConfig = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す(呼出元で判断する)
            $employeeConfig = array();
        }
        return $employeeConfig;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード削除処理。
     *
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function deleteWorkForKintaiResultUpdate(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F]
 WHERE [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時] = :createDateTime
 AND [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]登録処理(検索条件：年月日)。
     *
     * @param array        $criteria       検索条件
     * @param KintaiMaster $kintaiBaseInfo 勤怠基本情報
     * @param string       $fcTenpoFlg     FC企業の設定参照の要否
     * @return int            登録データ件数
     * @throws AspitException DBエラー発生時
     */
    public function registerWorkForKintaiResultUpdateByNengappi(array $criteria, KintaiMaster $kintaiBaseInfo, string $fcTenpoFlg): int
    {
        // [WB_勤怠実績ﾃﾞｰﾀ更新F]登録
        $this->logger->debug('Tbf050Dao->insertWorkForKintaiResultUpdateByNengappi：[WB_勤怠実績ﾃﾞｰﾀ更新F]登録');
        $count = $this->insertWorkForKintaiResultUpdateByNengappi($criteria, $kintaiBaseInfo, $fcTenpoFlg);
        if ($count > 0) {
            // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新
            $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateByNengappi：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新');
            $this->updateWorkForKintaiResultUpdateByNengappi($criteria);
            if ($fcTenpoFlg === "1") {
                // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新(FC企業対象)
                $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateByNengappiForFc：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(FC企業対象)');
                $this->updateWorkForKintaiResultUpdateByNengappiForFc($criteria);
            }
            // [WB_勤怠実績ﾃﾞｰﾀ更新F]登録(応援データ)
            $this->logger->debug('Tbf050Dao->insertWorkForKintaiResultUpdateByOuen：[WB_勤怠実績ﾃﾞｰﾀ更新F]登録(応援データ)');
            $this->insertWorkForKintaiResultUpdateByOuen($criteria['createDateTime']);
        }
        return $count;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]作成処理(検索条件：年月日)。
     * ※交通費の計算について：以下にも同様の実装あり。修正時は対応漏れに注意。
     *   ・(タイムレコーダー) BaseDakokuDao.php insertWorkKintaiDataUpdate_for_preCallKickExeKintai2Batch()
     *   ・(勤怠共通バッチ)   Kintai2Lib\ItemClasses\ItemShainSetting.vb GetTrafficCostCalculate()
     *
     * @param array        $criteria         検索条件
     *                                       [
     *                                       'fcmode'         =>'FCモード',
     *                                       'tenpoPkey'      =>'店舗CD',
     *                                       'isTenpo'        =>'店舗ログインフラグ',
     *                                       'bushoPkey'      =>'部署CD',
     *                                       'kintaiData'     =>'勤怠データ区分',
     *                                       'ouenData'       =>'応援データ区分',
     *                                       'employeeCode'   =>'社員CD',
     *                                       'createDateTime' =>'作成日時',
     *                                       'targetDateFrom' =>'対象日付(FROM)',
     *                                       'nengappiF'      =>'検索開始日(猶予期間込み)',
     *                                       'nengappiT'      =>'検索終了日(猶予期間込み)',
     *                                       'kigyoCode'      =>'企業CD',
     *                                       ]
     * @param KintaiMaster $kintaiBaseInfo   勤怠基本情報
     *                                       [
     *                                       '勤怠修正区分',
     *                                       'WEB修正区分',
     *                                       'FC企業CD',
     *                                       ]
     * @param string       $fcTenpoFlg       FC企業の設定参照の要否
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertWorkForKintaiResultUpdateByNengappi(array $criteria, KintaiMaster $kintaiBaseInfo, string $fcTenpoFlg): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' INSERT INTO';
        $sql .= ' WB_勤怠実績ﾃﾞｰﾀ更新F';
        $sql .= ' (作成日時';
        $sql .= ' ,AspitID';
        $sql .= ' ,対象ﾌﾗｸﾞ';
        $sql .= ' ,応援ﾌﾗｸﾞ';
        $sql .= ' ,勤怠ﾁｪｯｸ区分';
        $sql .= ' ,企業CD';
        $sql .= ' ,FCｵｰﾅｰ企業CD';
        $sql .= ' ,ＦＣ店舗設定';
        $sql .= ' ,社員CD';
        $sql .= ' ,氏名';
        $sql .= ' ,社員区分';
        $sql .= ' ,年月日';
        $sql .= ' ,適用区分';
        $sql .= ' ,店舗CD';
        $sql .= ' ,部署CD';
        $sql .= ' ,業態CD';
        $sql .= ' ,勤務区分';
        $sql .= ' ,出勤ﾌﾗｸﾞ';
        $sql .= ' ,打刻出勤時間';
        $sql .= ' ,打刻退勤時間';
        $sql .= ' ,打刻休憩1開始時間';
        $sql .= ' ,打刻休憩1終了時間';
        $sql .= ' ,打刻休憩2開始時間';
        $sql .= ' ,打刻休憩2終了時間';
        $sql .= ' ,打刻休憩3開始時間';
        $sql .= ' ,打刻休憩3終了時間';
        $sql .= ' ,出勤時間';
        $sql .= ' ,退勤時間';
        $sql .= ' ,休憩1開始時間';
        $sql .= ' ,休憩1終了時間';
        $sql .= ' ,休憩2開始時間';
        $sql .= ' ,休憩2終了時間';
        $sql .= ' ,休憩3開始時間';
        $sql .= ' ,休憩3終了時間';
        $sql .= ' ,実労働時間';
        $sql .= ' ,単価1時間';
        $sql .= ' ,単価2時間';
        $sql .= ' ,単価3時間';
        $sql .= ' ,単価4時間';
        $sql .= ' ,休憩1時間';
        $sql .= ' ,休憩2時間';
        $sql .= ' ,休憩3時間';
        $sql .= ' ,ｶｳﾝﾄ1';
        $sql .= ' ,ｶｳﾝﾄ2';
        $sql .= ' ,ｶｳﾝﾄ3';
        $sql .= ' ,ｶｳﾝﾄ4';
        $sql .= ' ,ｶｳﾝﾄ5';
        $sql .= ' ,応援区分';
        $sql .= ' ,応援ﾃﾞｰﾀﾌﾗｸﾞ';
        $sql .= ' ,WEB修正区分';
        $sql .= ' ,出勤時間まるめ';
        $sql .= ' ,休憩時間まるめ';
        $sql .= ' ,日付切替時刻';
        $sql .= ' ,ｼﾌﾄ反映ﾌﾗｸﾞ';
        $sql .= ' ,退勤時間まるめ';
        $sql .= ' ,交通費区分';
        $sql .= ' ,社員交通費';
        $sql .= ' ,交通費加算区分';
        $sql .= ' ,部署管理単位';
        $sql .= ' ,時間表示方法';
        $sql .= ' ,打刻なしﾌﾗｸﾞ';
        $sql .= ' ,再計算対象ﾌﾗｸﾞ';
        $sql .= ' ,有休残日数';
        $sql .= ' ,所定内残業時間';
        $sql .= ' ,遅刻早退時間';
        $sql .= ' ,調整金額1';
        $sql .= ' ,調整金額2';
        $sql .= ' ,調整金額3';
        $sql .= ' ,備考';
        $sql .= ' ,表示用社員CD';
        $sql .= ' ,基本単価';
        $sql .= ' ,時間帯1単価';
        $sql .= ' ,時間帯2単価';
        $sql .= ' ,時間帯3単価';
        $sql .= ' ,時間帯4単価';
        $sql .= ' ,残業単価';
        $sql .= ' ,休出単価';
        $sql .= ' ,ﾏｽﾀ単価';
        $sql .= ' ,ﾏｽﾀ1単価';
        $sql .= ' ,ﾏｽﾀ2単価';
        $sql .= ' ,ﾏｽﾀ3単価';
        $sql .= ' ,ﾏｽﾀ4単価';
        $sql .= ' ,応援時間';
        $sql .= ' ,ﾕｰｻﾞID)';
        $sql .= ' SELECT';
        $sql .= ' :createDateTime_1 AS 作成日時';
        $sql .= ' ,:aspitId_1 AS AspitID';
        $sql .= ' ,0 AS 対象ﾌﾗｸﾞ';
        $sql .= ' ,0 AS 応援ﾌﾗｸﾞ';
        $sql .= ' ,TMP_店舗別勤怠基本.勤怠確認区分';
        $sql .= ' ,M_社員.企業CD';
        $sql .= ' ,M_店舗.FCｵｰﾅｰ企業CD';
        $sql .= ' ,CASE WHEN TMP_店舗別勤怠基本.FC企業CD = 0 THEN 0 ELSE 1 END AS ＦＣ店舗設定';
        $sql .= ' ,M_社員.社員CD';
        $sql .= ' ,M_社員.氏名';
        $sql .= ' ,M_社員.社員区分';
        $sql .= ' ,:nengappi_1 AS 年月日';
        $sql .= ' ,ISNULL(TMP_日別店舗別単価時間設定.適用区分, 0) AS 適用区分';
        $sql .= ' ,CASE WHEN M_社員.新店舗開始日 <= :nengappi_2 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END AS 店舗CD';
        $sql .= ' ,CASE WHEN M_社員.新店舗開始日 <= :nengappi_3 THEN M_社員.新部署CD ELSE M_社員.部署CD END AS 部署CD';
        $sql .= ' ,M_店舗.業態CD';
        $sql .= ' ,CASE WHEN B_勤怠実績F.勤務区分 IS NULL THEN 2 ELSE B_勤怠実績F.勤務区分 END AS 勤務区分';
        $sql .= ' ,CASE WHEN VM_勤怠基本勤務区分設定2018.企業CD IS NULL THEN 1 ELSE 0 END AS 出勤ﾌﾗｸﾞ';
        $sql .= ' ,ISNULL(B_勤怠実績F.打刻出勤時間, \'\') AS 打刻出勤時間';
        $sql .= ' ,B_勤怠実績F.打刻退勤時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩1開始時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩1終了時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩2開始時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩2終了時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩3開始時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩3終了時間';
        $sql .= ' ,ISNULL(B_勤怠実績F.出勤時間, \'\') AS 出勤時間';
        $sql .= ' ,ISNULL(B_勤怠実績F.退勤時間, \'\') AS 退勤時間';
        $sql .= ' ,B_勤怠実績F.休憩1開始時間';
        $sql .= ' ,B_勤怠実績F.休憩1終了時間';
        $sql .= ' ,B_勤怠実績F.休憩2開始時間';
        $sql .= ' ,B_勤怠実績F.休憩2終了時間';
        $sql .= ' ,B_勤怠実績F.休憩3開始時間';
        $sql .= ' ,B_勤怠実績F.休憩3終了時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.実労働時間 IS NULL THEN 0 ELSE B_勤怠実績F.実労働時間 END AS 実労働時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.単価1時間  IS NULL THEN 0 ELSE B_勤怠実績F.単価1時間  END AS 単価1時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.単価2時間  IS NULL THEN 0 ELSE B_勤怠実績F.単価2時間  END AS 単価2時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.単価3時間  IS NULL THEN 0 ELSE B_勤怠実績F.単価3時間  END AS 単価3時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.単価4時間  IS NULL THEN 0 ELSE B_勤怠実績F.単価4時間  END AS 単価4時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩1時間  IS NULL THEN 0 ELSE B_勤怠実績F.休憩1時間  END AS 休憩1時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩2時間  IS NULL THEN 0 ELSE B_勤怠実績F.休憩2時間  END AS 休憩2時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩3時間  IS NULL THEN 0 ELSE B_勤怠実績F.休憩3時間  END AS 休憩3時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ1 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ1 END AS ｶｳﾝﾄ1';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ2 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ2 END AS ｶｳﾝﾄ2';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ3 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ3 END AS ｶｳﾝﾄ3';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ4 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ4 END AS ｶｳﾝﾄ4';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ5 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ5 END AS ｶｳﾝﾄ5';
        $sql .= ' ,M_社員.応援区分';
        if ($criteria['ouenData'] === "1") {
            $sql .= ' ,1 AS 応援ﾃﾞｰﾀﾌﾗｸﾞ';
        } elseif ($criteria['ouenData'] === "2") {
            $sql .= ' ,0 AS 応援ﾃﾞｰﾀﾌﾗｸﾞ';
        } else {
            $sql .= ' ,CASE WHEN EXISTS';
            $sql .= '  (SELECT * FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '   WHERE B_応援実績F.企業CD = :kigyoCode_1 AND B_応援実績F.年月日 = :nengappi_4 AND B_応援実績F.社員CD = B_勤怠実績F.社員CD)';
            $sql .= '  THEN 1 ELSE 0 END AS 応援ﾃﾞｰﾀﾌﾗｸﾞ';
        }
        if ($criteria['isTenpo'] === "1") {
            $sql .= ' ,TMP_店舗別勤怠基本.WEB修正区分';
        } else {
            $sql .= ' ,0 AS WEB修正区分';
        }
        $sql .= ' ,TMP_店舗別勤怠基本.出勤時間まるめ分';
        $sql .= ' ,TMP_店舗別勤怠基本.休憩時間まるめ分';
        $sql .= ' ,TMP_店舗別勤怠基本.日付切替時刻';
        $sql .= ' ,TMP_店舗別勤怠基本.ｼﾌﾄ反映ﾌﾗｸﾞ';
        $sql .= ' ,TMP_店舗別勤怠基本.退勤時間まるめ分';
        $sql .= ' ,M_社員.交通費区分';
        $sql .= ' ,CASE WHEN M_社員.交通費適用区分 = 2';
        $sql .= '  THEN CEILING((CASE WHEN TMP_店舗別勤怠基本.ﾏｲｶｰ交通費単価切替日 > :nengappi_5 THEN TMP_店舗別勤怠基本.ﾘｯﾀｰ旧単価 ELSE TMP_店舗別勤怠基本.ﾘｯﾀｰ新単価 END) * M_社員.通勤距離 / (CASE WHEN TMP_店舗別勤怠基本.走行距離 = 0 THEN 1 ELSE TMP_店舗別勤怠基本.走行距離 END))';
        $sql .= '  ELSE (CASE WHEN M_社員.新交通費開始日 <= :nengappi_6 THEN M_社員.新交通費 ELSE M_社員.交通費 END)';
        $sql .= '  END AS 社員交通費';
        $sql .= ' ,TMP_店舗別勤怠基本.交通費加算区分';
        $sql .= ' ,TMP_店舗別勤怠基本.部署管理単位';
        $sql .= ' ,TMP_店舗別勤怠基本.時間表示方法';
        $sql .= ' ,ISNULL(B_勤怠実績F.打刻なしﾌﾗｸﾞ, 1) AS 打刻なしﾌﾗｸﾞ';
        $sql .= ' ,1 AS 再計算対象ﾌﾗｸﾞ';
        $sql .= ' ,ISNULL(B_期間別有休残F.現在有休残日数, 0) AS 有休残日数';
        $sql .= ' ,ISNULL(B_勤怠実績F.所定内残業時間, 0) AS 所定内残業時間';
        $sql .= ' ,ISNULL(B_勤怠実績F.遅刻早退時間, 0) AS 遅刻早退時間';
        $sql .= ' ,ISNULL(B_勤怠実績F.調整金額1, 0) AS 調整金額1';
        $sql .= ' ,ISNULL(B_勤怠実績F.調整金額2, 0) AS 調整金額2';
        $sql .= ' ,ISNULL(B_勤怠実績F.調整金額3, 0) AS 調整金額3';
        $sql .= ' ,B_勤怠実績F.備考';
        $sql .= ' ,M_社員.表示用社員CD';
        $sql .= ' ,ISNULL(B_勤怠実績F.基本単価, 0) AS 基本単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.時間帯1単価, 0) AS 時間帯1単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.時間帯2単価, 0) AS 時間帯2単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.時間帯3単価, 0) AS 時間帯3単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.時間帯4単価, 0) AS 時間帯4単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.残業単価, 0) AS 残業単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.休出単価, 0) AS 休出単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.ﾏｽﾀ単価, 0) AS ﾏｽﾀ単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.ﾏｽﾀ1単価, 0) AS ﾏｽﾀ1単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.ﾏｽﾀ2単価, 0) AS ﾏｽﾀ2単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.ﾏｽﾀ3単価, 0) AS ﾏｽﾀ3単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.ﾏｽﾀ4単価, 0) AS ﾏｽﾀ4単価';
        $sql .= ' ,ISNULL(応援実績F.応援時間合計, 0) AS 応援時間';
        $sql .= ' ,:userId_1 AS ﾕｰｻﾞID';
        $sql .= ' FROM M_社員 WITH(NOLOCK)';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT *';
        $sql .= '  FROM B_勤怠実績F WITH(NOLOCK)';
        $sql .= '  WHERE 企業CD = :kigyoCode_2';
        $sql .= '  AND 年月日 = :nengappi_7) AS B_勤怠実績F';
        $sql .= ' ON M_社員.企業CD = B_勤怠実績F.企業CD';
        $sql .= ' AND M_社員.社員CD = B_勤怠実績F.社員CD';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   B_応援実績F.企業CD';
        $sql .= '  ,B_応援実績F.社員CD';
        $sql .= '  ,B_応援実績F.年月日';
        $sql .= '  ,SUM(B_応援実績F.実労働時間) AS 応援時間合計';
        $sql .= '  FROM B_応援実績F WITH(NOLOCK)';
        $sql .= '  GROUP BY B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日) AS 応援実績F';
        $sql .= ' ON B_勤怠実績F.企業CD = 応援実績F.企業CD';
        $sql .= ' AND B_勤怠実績F.社員CD = 応援実績F.社員CD';
        $sql .= ' AND B_勤怠実績F.年月日 = 応援実績F.年月日';
        $sql .= ' LEFT JOIN M_店舗 WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = M_店舗.企業CD';
        $sql .= ' AND (CASE WHEN M_社員.新店舗開始日 <= :nengappi_8 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END) = M_店舗.店舗CD';
        $sql .= ' LEFT JOIN VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)';
        $sql .= ' ON B_勤怠実績F.企業CD = VM_勤怠基本勤務区分設定2018.企業CD';
        $sql .= ' AND B_勤怠実績F.店舗CD = VM_勤怠基本勤務区分設定2018.店舗CD';
        $sql .= ' AND B_勤怠実績F.勤務区分 = VM_勤怠基本勤務区分設定2018.区分';
        $sql .= ' AND VM_勤怠基本勤務区分設定2018.種別 = 0';
        $sql .= ' LEFT JOIN B_期間別有休残F WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = B_期間別有休残F.企業CD';
        $sql .= ' AND M_社員.社員CD = B_期間別有休残F.社員CD';
        $sql .= ' AND B_期間別有休残F.終了日 = \'9999/99/99\'';
        $sql .= ' LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = TMP_店舗別勤怠基本.企業CD';
        $sql .= ' AND CASE WHEN M_社員.新店舗開始日 > :nengappi_1B THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = TMP_店舗別勤怠基本.店舗CD';
        $sql .= ' LEFT JOIN TMP_日別店舗別単価時間設定 WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = TMP_日別店舗別単価時間設定.企業CD';
        $sql .= ' AND CASE WHEN M_社員.新店舗開始日 > :nengappi_1H THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = TMP_日別店舗別単価時間設定.店舗CD';
        $sql .= ' AND TMP_日別店舗別単価時間設定.年月日 = :nengappi_1I';
        $sql .= ' WHERE M_社員.企業CD = :kigyoCode_3';
        $sql .= ' AND CONVERT(NVARCHAR, DATEADD(DAY, -1 * TMP_店舗別勤怠基本.入社前猶予期間, M_社員.入社年月日), 111) <= :nengappi_1J';
        $sql .= ' AND (CASE WHEN M_社員.退社年月日 = \'9999/99/99\' THEN M_社員.退社年月日 ELSE CONVERT(NVARCHAR, DATEADD(DAY, TMP_店舗別勤怠基本.退社後猶予期間, M_社員.退社年月日), 111) END >= :nengappi_1K OR M_社員.退社年月日 = \'\')';
        if ($criteria['fcmode'] === "1") {
            $sql .= ' AND M_店舗.FCｵｰﾅｰ企業CD = :fcOwnerKigyoCode';
        }
        if ($criteria['tenpoPkey'] !== "0" || $criteria['isTenpo'] === "1") {
            $sql .= ' AND ((CASE WHEN M_社員.新店舗開始日 <= :nengappi_1C THEN M_社員.新店舗CD ELSE M_社員.店舗CD END = :tenpoCode_1)';
            $sql .= ' OR (M_社員.応援区分 = 1 AND EXISTS';
            $sql .= ' (SELECT * FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_4 AND B_応援実績F.店舗CD = :tenpoCode_2 AND B_応援実績F.年月日 = :nengappi_1D AND B_応援実績F.社員CD = B_勤怠実績F.社員CD)))';
        }
        if ($criteria['bushoPkey'] !== "0") {
            $sql .= ' AND ((CASE WHEN M_社員.新店舗開始日 <= :nengappi_1E THEN M_社員.新部署CD ELSE M_社員.部署CD END = :bushoCode_1)';
            $sql .= ' OR (M_社員.応援区分 = 1 AND EXISTS';
            $sql .= ' (SELECT * FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_5 AND B_応援実績F.店舗CD = :tenpoCode_3 AND B_応援実績F.部署CD = :bushoCode_2 AND B_応援実績F.年月日 = :nengappi_1F AND B_応援実績F.社員CD = B_勤怠実績F.社員CD)))';
        }
        if ($criteria['kintaiData'] === "1") {
            $sql .= ' AND NOT(B_勤怠実績F.企業CD IS NULL OR B_勤怠実績F.勤務区分 = 2)';
        } elseif ($criteria['kintaiData'] === "2") {
            $sql .= ' AND (B_勤怠実績F.企業CD IS NULL OR B_勤怠実績F.勤務区分 = 2)';
        }
        if ($criteria['ouenData'] === "1") {
            $sql .= ' AND EXISTS';
            $sql .= ' (SELECT * FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_6 AND B_応援実績F.年月日 = :nengappi_1G AND B_応援実績F.社員CD = B_勤怠実績F.社員CD)';
        } elseif ($criteria['ouenData'] === "2") {
            $sql .= ' AND NOT EXISTS';
            $sql .= ' (SELECT * FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_6 AND B_応援実績F.年月日 = :nengappi_1G AND B_応援実績F.社員CD = B_勤怠実績F.社員CD)';
        }
        if ($this->notEmpty($criteria['employeeCode'])) {
            $sql .= ' AND M_社員.社員CD = :employeeCode_1';
        }
        if ($criteria['isTenpo'] === "1") {
            if ($fcTenpoFlg === "1") {
                if ($kintaiBaseInfo->getByColName('勤怠修正区分') === "1") {
                    $sql .= ' AND (CASE WHEN TMP_店舗別勤怠基本.FC企業CD <> 0';
                    $sql .= ' THEN CASE WHEN M_店舗.FCｵｰﾅｰ企業CD = :fcOwnerKigyoCode_1 AND M_社員.社員区分 = 0 THEN 0 ELSE 1 END';
                    $sql .= ' ELSE CASE WHEN M_社員.社員区分 = 0 THEN 0 ELSE 1 END END) > 0';
                }
            } else {
                if ($kintaiBaseInfo->getByColName('勤怠修正区分') === "1") {
                    $sql .= ' AND M_社員.社員区分 <> 0';
                }
            }
        }
        if ($criteria['employeeKubun'] === self::EMPLOYEE_SHAIN) {
            $sql .= ' AND M_社員.社員区分 = 0';
        } elseif ($criteria['employeeKubun'] === self::EMPLOYEE_PA) {
            $sql .= ' AND M_社員.社員区分 <> 0';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('nengappi_1', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_2', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_3', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_5', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_6', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_7', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_8', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_1B', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_1H', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_1I', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_1J', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_1K', $criteria['targetDateFrom']);
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        if ($criteria['isTenpo'] === "1") {
            if ($fcTenpoFlg === "1") {
                if ($kintaiBaseInfo->getByColName('勤怠修正区分') === "1") {
                    $stmt->bindIntValue('fcOwnerKigyoCode_1', $kintaiBaseInfo->getByColName('FC企業CD'));
                }
            }
        }
        if ($criteria['fcmode'] === "1") {
            $stmt->bindIntValue('fcOwnerKigyoCode', $aspitSession->workComCode());
        }
        if ($criteria['tenpoPkey'] !== "0" || $criteria['isTenpo'] === "1") {
            $stmt->bindStrValue('nengappi_1C', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nengappi_1D', $criteria['targetDateFrom']);
            $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode_1', substr($criteria['tenpoPkey'], 8, 4));
            $stmt->bindIntValue('tenpoCode_2', substr($criteria['tenpoPkey'], 8, 4));
        }
        if ($criteria['bushoPkey'] !== "0") {
            $stmt->bindStrValue('nengappi_1E', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nengappi_1F', $criteria['targetDateFrom']);
            $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode_3', substr($criteria['tenpoPkey'], 8, 4));
            $stmt->bindIntValue('bushoCode_1', $criteria['bushoPkey']);
            $stmt->bindIntValue('bushoCode_2', $criteria['bushoPkey']);
        }
        if ($criteria['ouenData'] === "1") {
            $stmt->bindStrValue('nengappi_1G', $criteria['targetDateFrom']);
            $stmt->bindIntValue('kigyoCode_6', $criteria['kigyoCode']);
        } elseif ($criteria['ouenData'] === "2") {
            $stmt->bindStrValue('nengappi_1G', $criteria['targetDateFrom']);
            $stmt->bindIntValue('kigyoCode_6', $criteria['kigyoCode']);
        } else {
            $stmt->bindStrValue('nengappi_4', $criteria['targetDateFrom']);
            $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
        }
        if ($this->notEmpty($criteria['employeeCode'])) {
            $stmt->bindIntValue('employeeCode_1', $criteria['employeeCode']);
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(検索条件：年月日)。
     *
     * @param array $criteria              検索条件
     *                                     [
     *                                     'targetDateFrom' =>'対象日付(FROM)',
     *                                     'createDateTime' =>'作成日時',
     *                                     'kigyoCode'      =>'企業CD',
     *                                     ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateByNengappi(array $criteria): int
    {
        $aspitSession = $this->getAspitSession();
        $rowCount = 0;
        //SQL構築
        $sql = '';
        $sql .= ' SELECT';
        $sql .= '  WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.出勤時間';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.退勤時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.確認ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.確認ﾌﾗｸﾞ END AS 確認ﾌﾗｸﾞ';
        $sql .= ' ,CASE WHEN B_勤怠実績F.修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.修正ﾌﾗｸﾞ END AS 打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.出勤時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.出勤時間修正ﾌﾗｸﾞ END AS 出勤時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.退勤時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.退勤時間修正ﾌﾗｸﾞ END AS 退勤時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩1開始時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩1開始時間修正ﾌﾗｸﾞ END AS 休憩1開始時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩1終了時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩1終了時間修正ﾌﾗｸﾞ END AS 休憩1終了時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩2開始時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩2開始時間修正ﾌﾗｸﾞ END AS 休憩2開始時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩2終了時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩2終了時間修正ﾌﾗｸﾞ END AS 休憩2終了時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩3開始時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩3開始時間修正ﾌﾗｸﾞ END AS 休憩3開始時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩3終了時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩3終了時間修正ﾌﾗｸﾞ END AS 休憩3終了時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.交通費 IS NULL THEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費 ELSE';
        $sql .= '   CASE WHEN B_勤怠実績F.交通費 = 0 AND ISNULL(B_勤怠実績F.交通費変更ﾌﾗｸﾞ, 0) = 0 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費 ELSE B_勤怠実績F.交通費 END';
        $sql .= '  END AS 自店交通費';
        $sql .= ' ,ISNULL(B_勤怠実績F.修正ﾌﾗｸﾞ, 0) AS 修正ﾌﾗｸﾞ';
        $sql .= ' ,ISNULL(B_勤怠実績F.交通費変更ﾌﾗｸﾞ, 0) AS 交通費変更ﾌﾗｸﾞ';
        $sql .= ' ,TMP_店舗別勤怠基本.締日';
        $sql .= ' ,TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ';
        $sql .= ' ,TMP_店舗別勤怠基本.締日PA';
        $sql .= ' ,TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA';
        $sql .= ' ,TMP_店舗別勤怠基本.日付切替時刻';
        $sql .= ' ,TMP_店舗別勤怠基本.日付切替区分';
        $sql .= ' FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= ' LEFT JOIN B_勤怠実績F WITH(NOLOCK)';
        $sql .= ' ON B_勤怠実績F.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= ' AND B_勤怠実績F.社員CD = WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= ' AND B_勤怠実績F.年月日 = WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= ' AND B_勤怠実績F.企業CD = :kigyoCode_1';
        $sql .= ' AND B_勤怠実績F.年月日 = :nengappi_1';
        $sql .= ' LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON TMP_店舗別勤怠基本.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= ' AND TMP_店舗別勤怠基本.店舗CD = WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
        $sql .= ' LEFT JOIN VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)';
        $sql .= ' ON VM_勤怠基本勤務区分設定2018.企業CD = B_勤怠実績F.企業CD';
        $sql .= ' AND VM_勤怠基本勤務区分設定2018.店舗CD = B_勤怠実績F.店舗CD';
        $sql .= ' AND VM_勤怠基本勤務区分設定2018.区分 = B_勤怠実績F.勤務区分';
        $sql .= ' WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('nengappi_1', $criteria['targetDateFrom']);
        $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $criteria['createDateTime']);

        $array = $stmt->selectArrayData();

        foreach ($array as $key => $row) {
            //SQL構築
            $sql = '';
            $sql .= ' UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET';
            $sql .= '  確認ﾌﾗｸﾞ = :confirmFlg_1';
            $sql .= ' ,勤怠締集計 = TMP.勤怠締集計';
            $sql .= ' ,勤怠締企業 = TMP.勤怠締企業';
            $sql .= ' ,勤怠締店舗 = TMP.勤怠締店舗';
            $sql .= ' ,勤怠ｺﾝﾄﾛｰﾙ企業 = TMP.勤怠ｺﾝﾄﾛｰﾙ企業';
            $sql .= ' ,勤怠ｺﾝﾄﾛｰﾙ店舗 = TMP.勤怠ｺﾝﾄﾛｰﾙ店舗';
            $sql .= ' ,店舗確認済 =  TMP.店舗確認済';
            $sql .= ' ,打刻差異 = :dakokuDifference_1';
            $sql .= ' ,出勤時間打刻差異 = :workStartTimeDakokuDifference_1';
            $sql .= ' ,退勤時間打刻差異 = :workEndTimeDakokuDifference_1';
            $sql .= ' ,休憩1開始時間打刻差異 = :rest1StartTimeDakokuDifference_1';
            $sql .= ' ,休憩1終了時間打刻差異 = :rest1EndTimeDakokuDifference_1';
            $sql .= ' ,休憩2開始時間打刻差異 = :rest2StartTimeDakokuDifference_1';
            $sql .= ' ,休憩2終了時間打刻差異 = :rest2EndTimeDakokuDifference_1';
            $sql .= ' ,休憩3開始時間打刻差異 = :rest3StartTimeDakokuDifference_1';
            $sql .= ' ,休憩3終了時間打刻差異 = :rest3EndTimeDakokuDifference_1';
            $sql .= ' ,自店交通費 = :trafficCost_1';
            $sql .= ' ,修正ﾌﾗｸﾞ = :modifyFlg_1';
            $sql .= ' ,交通費変更フラグ = :trafficCostModifyFlg_1';
            $sql .= ' FROM (';
            $sql .= ' SELECT';
            $sql .= '  WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID';
            $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
            $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ';
            $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
            $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
            $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
            $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.出勤時間';
            $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.退勤時間';
            $sql .= ' ,CASE WHEN 勤怠締集計CHK.企業CD IS NULL THEN 0 ELSE 1 END AS 勤怠締集計';
            $sql .= ' ,CASE WHEN 勤怠締企業CHK.企業CD IS NULL THEN 0 ELSE 1 END AS 勤怠締企業';
            $sql .= ' ,CASE WHEN 勤怠締店舗CHK.企業CD IS NULL THEN 0 ELSE 1 END AS 勤怠締店舗';
            if ($criteria['isTenpo'] === "1") {
                $sql .= ' ,CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ企業.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ企業.区分 = 0 OR WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 > 勤怠ｺﾝﾄﾛｰﾙ企業.日付 THEN 1 ELSE 2 END AS 勤怠ｺﾝﾄﾛｰﾙ企業';
                $sql .= ' ,CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗.区分 = 0 OR WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 > 勤怠ｺﾝﾄﾛｰﾙ店舗.日付 THEN 1 ELSE 2 END AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
            } elseif ($aspitSession->workUserType() === UserType::HONBU) {
                $sql .= ' ,0 AS 勤怠ｺﾝﾄﾛｰﾙ企業';
                $sql .= ' ,CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗.区分 = 0 OR WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 > 勤怠ｺﾝﾄﾛｰﾙ店舗.日付 THEN 1 ELSE 2 END AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
            } else {
                $sql .= ' ,0 AS 勤怠ｺﾝﾄﾛｰﾙ企業';
                $sql .= ' ,0 AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
            }
            $sql .= ' ,CASE WHEN 店舗確認済.企業CD IS NULL THEN 0 ELSE 1 END AS 店舗確認済';
            $sql .= ' FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT B_勤怠実績締集計F.企業CD, B_勤怠実績締集計F.社員CD, MAX(B_勤怠実績締集計F.年月) AS 締年月';
            $sql .= '  FROM B_勤怠実績締集計F WITH(NOLOCK)';
            $sql .= '  WHERE B_勤怠実績締集計F.企業CD = :kigyoCode_1';
            $sql .= '  GROUP BY B_勤怠実績締集計F.社員CD, B_勤怠実績締集計F.企業CD) AS 勤怠締集計CHK';
            $sql .= ' ON 勤怠締集計CHK.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
            $sql .= ' AND 勤怠締集計CHK.社員CD = WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
            $sql .= ' AND 勤怠締集計CHK.締年月 >= (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN :nengetsuS_1 ELSE :nengetsuP_1 END)';
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT B_勤怠実績締F.企業CD, B_勤怠実績締F.締年月度, B_勤怠実績締F.締年月度PA';
            $sql .= '  FROM B_勤怠実績締F WITH(NOLOCK)';
            $sql .= '  WHERE B_勤怠実績締F.企業CD = :kigyoCode_2';
            $sql .= '  AND B_勤怠実績締F.店舗CD = 0) AS 勤怠締企業CHK';
            $sql .= ' ON 勤怠締企業CHK.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
            $sql .= ' AND (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 勤怠締企業CHK.締年月度 ELSE 勤怠締企業CHK.締年月度PA END) >= (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN :nengetsuS_2 ELSE :nengetsuP_2 END)';
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT B_勤怠実績締F.企業CD, B_勤怠実績締F.店舗CD, B_勤怠実績締F.締年月度, B_勤怠実績締F.締年月度PA';
            $sql .= '  FROM B_勤怠実績締F WITH(NOLOCK)';
            $sql .= '  WHERE B_勤怠実績締F.企業CD = :kigyoCode_3';
            $sql .= '  AND B_勤怠実績締F.店舗CD <> 0) AS 勤怠締店舗CHK';
            $sql .= ' ON 勤怠締店舗CHK.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
            $sql .= ' AND 勤怠締店舗CHK.店舗CD = WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
            $sql .= ' AND (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 勤怠締店舗CHK.締年月度 ELSE 勤怠締店舗CHK.締年月度PA END) >= (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN :nengetsuS_3 ELSE :nengetsuP_3 END)';
            if ($criteria['isTenpo'] === "1") {
                $sql .= ' LEFT JOIN';
                $sql .= ' (SELECT M_勤怠ｺﾝﾄﾛｰﾙ.企業CD, M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD, M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ, M_勤怠ｺﾝﾄﾛｰﾙ.区分';
                $sql .= '  ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(D, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_1) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END AS 日付';
                $sql .= '  FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
                $sql .= '  WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_4';
                $sql .= '  AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD = 0) AS 勤怠ｺﾝﾄﾛｰﾙ企業';
                $sql .= ' ON 勤怠ｺﾝﾄﾛｰﾙ企業.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
                $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ企業.PA識別ﾌﾗｸﾞ = (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 0 ELSE 1 END)';
                $sql .= ' LEFT JOIN';
                $sql .= ' (SELECT M_勤怠ｺﾝﾄﾛｰﾙ.企業CD, M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD, M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ, M_勤怠ｺﾝﾄﾛｰﾙ.区分';
                $sql .= '  ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(D, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_2) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END AS 日付';
                $sql .= '  FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
                $sql .= '  WHERE 企業CD = :kigyoCode_5';
                $sql .= '  AND 店舗CD <> 0) AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
                $sql .= ' ON 勤怠ｺﾝﾄﾛｰﾙ店舗.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
                $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ店舗.店舗CD = WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
                $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ店舗.PA識別ﾌﾗｸﾞ = (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 0 ELSE 1 END)';
            } elseif ($aspitSession->workUserType() === UserType::HONBU) {
                $sql .= ' LEFT JOIN';
                $sql .= ' (SELECT M_勤怠ｺﾝﾄﾛｰﾙ.企業CD, M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD, M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ, M_勤怠ｺﾝﾄﾛｰﾙ.区分';
                $sql .= '  ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(D, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_2) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END AS 日付';
                $sql .= '  FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
                $sql .= '  WHERE 企業CD = :kigyoCode_5';
                $sql .= '  AND 店舗CD = :tenpoCode_1) AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
                $sql .= ' ON 勤怠ｺﾝﾄﾛｰﾙ店舗.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
                $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ店舗.店舗CD = WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
                $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ店舗.PA識別ﾌﾗｸﾞ = (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 0 ELSE 1 END)';
            }
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT B_勤怠実績確認F.企業CD, B_勤怠実績確認F.店舗CD, B_勤怠実績確認F.月度, B_勤怠実績確認F.確認日時, B_勤怠実績確認F.月度PA, B_勤怠実績確認F.確認日時PA';
            $sql .= '  FROM B_勤怠実績確認F WITH(NOLOCK)';
            $sql .= '  WHERE 企業CD = :kigyoCode_6) AS 店舗確認済';
            $sql .= ' ON 店舗確認済.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
            $sql .= ' AND 店舗確認済.店舗CD = WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
            $sql .= ' AND (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 店舗確認済.月度 ELSE 店舗確認済.月度PA END) >= (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN :nengetsuS_4 ELSE :nengetsuP_4 END)';
            $sql .= ' AND ((CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 店舗確認済.確認日時 ELSE 店舗確認済.確認日時PA END) IS NOT NULL';
            $sql .= ' OR  (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 店舗確認済.確認日時 ELSE 店舗確認済.確認日時PA END) <> \'\')';
            $sql .= ' WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = :ouenFlg_1';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_7';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_1';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_1';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.出勤時間 = :workStartTime_1';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.退勤時間 = :workEndTime_1';
            $sql .= ' ) AS TMP';
            $sql .= ' WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = TMP.AspitID';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = TMP.作成日時';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = TMP.応援ﾌﾗｸﾞ';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = TMP.企業CD';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = TMP.社員CD';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = TMP.年月日';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.出勤時間 = TMP.出勤時間';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.退勤時間 = TMP.退勤時間';

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('confirmFlg_1', $row['確認ﾌﾗｸﾞ']);
            $stmt->bindIntValue('dakokuDifference_1', $row['打刻差異']);
            $stmt->bindIntValue('workStartTimeDakokuDifference_1', $row['出勤時間打刻差異']);
            $stmt->bindIntValue('workEndTimeDakokuDifference_1', $row['退勤時間打刻差異']);
            $stmt->bindIntValue('rest1StartTimeDakokuDifference_1', $row['休憩1開始時間打刻差異']);
            $stmt->bindIntValue('rest1EndTimeDakokuDifference_1', $row['休憩1終了時間打刻差異']);
            $stmt->bindIntValue('rest2StartTimeDakokuDifference_1', $row['休憩2開始時間打刻差異']);
            $stmt->bindIntValue('rest2EndTimeDakokuDifference_1', $row['休憩2終了時間打刻差異']);
            $stmt->bindIntValue('rest3StartTimeDakokuDifference_1', $row['休憩3開始時間打刻差異']);
            $stmt->bindIntValue('rest3EndTimeDakokuDifference_1', $row['休憩3終了時間打刻差異']);
            $stmt->bindIntValue('trafficCost_1', $row['自店交通費']);
            $stmt->bindIntValue('modifyFlg_1', $row['修正ﾌﾗｸﾞ']);
            $stmt->bindStrValue('trafficCostModifyFlg_1', $row['交通費変更ﾌﾗｸﾞ']);
            $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_6', $criteria['kigyoCode']);
            $stmt->bindStrValue('nengetsuS_1', $this->getGetsudo($criteria['targetDateFrom'], $row['締日'], $row['月度ﾌﾗｸﾞ']));
            $stmt->bindStrValue('nengetsuS_2', $this->getGetsudo($criteria['targetDateFrom'], $row['締日'], $row['月度ﾌﾗｸﾞ']));
            $stmt->bindStrValue('nengetsuS_3', $this->getGetsudo($criteria['targetDateFrom'], $row['締日'], $row['月度ﾌﾗｸﾞ']));
            $stmt->bindStrValue('nengetsuS_4', $this->getGetsudo($criteria['targetDateFrom'], $row['締日'], $row['月度ﾌﾗｸﾞ']));
            $stmt->bindStrValue('nengetsuP_1', $this->getGetsudo($criteria['targetDateFrom'], $row['締日PA'], $row['月度ﾌﾗｸﾞPA']));
            $stmt->bindStrValue('nengetsuP_2', $this->getGetsudo($criteria['targetDateFrom'], $row['締日PA'], $row['月度ﾌﾗｸﾞPA']));
            $stmt->bindStrValue('nengetsuP_3', $this->getGetsudo($criteria['targetDateFrom'], $row['締日PA'], $row['月度ﾌﾗｸﾞPA']));
            $stmt->bindStrValue('nengetsuP_4', $this->getGetsudo($criteria['targetDateFrom'], $row['締日PA'], $row['月度ﾌﾗｸﾞPA']));
            $stmt->bindStrValue('aspitId_1', $row['AspitID']);
            $stmt->bindStrValue('createDateTime_1', $row['作成日時']);
            $stmt->bindIntValue('ouenFlg_1', $row['応援ﾌﾗｸﾞ']);
            $stmt->bindIntValue('kigyoCode_7', $row['企業CD']);
            $stmt->bindIntValue('employeeCode_1', $row['社員CD']);
            $stmt->bindStrValue('nengappi_1', $row['年月日']);
            $stmt->bindStrValue('workStartTime_1', $row['出勤時間']);
            $stmt->bindStrValue('workEndTime_1', $row['退勤時間']);
            if ($criteria['isTenpo'] === "1") {
                $stmt->bindStrValue('today_1', $this->getTodayDate($criteria['createDateTime'], $row['日付切替時刻'], $row['日付切替区分']));
                $stmt->bindStrValue('today_2', $this->getTodayDate($criteria['createDateTime'], $row['日付切替時刻'], $row['日付切替区分']));
                $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
                $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
            } elseif ($aspitSession->workUserType() === UserType::HONBU) {
                $stmt->bindStrValue('today_2', $this->getTodayDate($criteria['createDateTime'], $row['日付切替時刻'], $row['日付切替区分']));
                $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
                $stmt->bindIntValue('tenpoCode_1', $aspitSession->workBrcCode());
            }

            //UPDATE実行
            $rowCount += $stmt->executeSql();
        }
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(検索条件：年月日、対象：FC企業)。
     *
     * @param array $criteria              検索条件
     *                                     [
     *                                     'targetDateFrom' =>'対象日付(FROM)',
     *                                     'kigyoCode'      =>'企業CD',
     *                                     'createDateTime' =>'作成日時',
     *                                     'isTenpo'        =>'店舗ログインフラグ',
     *                                     ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateByNengappiForFc(array $criteria): int
    {
        $aspitSession = $this->getAspitSession();
        $rowCount = 0;
        //SQL構築
        $sql = '';
        $sql .= '  SELECT';
        $sql .= '   WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= '  ,TMP_店舗別勤怠基本.日付切替時刻';
        $sql .= '  ,TMP_店舗別勤怠基本.日付切替区分';
        $sql .= '  ,TMP_店舗別勤怠基本.締日';
        $sql .= '  ,TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ';
        $sql .= '  ,TMP_店舗別勤怠基本.締日PA';
        $sql .= '  ,TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA';
        $sql .= '  ,TMP_店舗別勤怠基本.FC企業CD';
        $sql .= '  ,TMP_店舗別勤怠基本.WEB修正区分';
        $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '  LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= '  ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = TMP_店舗別勤怠基本.企業CD';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = TMP_店舗別勤怠基本.店舗CD';
        $sql .= '  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.FCｵｰﾅｰ企業CD = TMP_店舗別勤怠基本.FC企業CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());

        $array = $stmt->selectArrayData();

        foreach ($array as $key => $row) {
            //SQL構築
            $sql = '';
            $sql .= ' UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET';
            $sql .= '  勤怠締集計 = 更新元TBL.勤怠締集計';
            $sql .= ' ,勤怠締企業 = 更新元TBL.勤怠締企業';
            $sql .= ' ,勤怠締店舗 = 更新元TBL.勤怠締店舗';
            $sql .= ' ,勤怠ｺﾝﾄﾛｰﾙ企業 = 更新元TBL.勤怠ｺﾝﾄﾛｰﾙ企業';
            $sql .= ' ,勤怠ｺﾝﾄﾛｰﾙ店舗 = 更新元TBL.勤怠ｺﾝﾄﾛｰﾙ店舗';
            $sql .= ' ,WEB修正区分 = 更新元TBL.WEB修正区分';
            $sql .= ' ,店舗確認済 = 更新元TBL.店舗確認済';
            $sql .= ' FROM';
            $sql .= ' (SELECT';
            $sql .= '   WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID';
            $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
            $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ';
            $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
            $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
            $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
            $sql .= '  ,CASE WHEN 勤怠締集計CHK.企業CD IS NULL THEN 0 ELSE 1 END AS 勤怠締集計';
            $sql .= '  ,CASE WHEN 勤怠締企業CHK.企業CD IS NULL THEN 0 ELSE 1 END AS 勤怠締企業';
            $sql .= '  ,CASE WHEN 勤怠締店舗CHK.企業CD IS NULL THEN 0 ELSE 1 END AS 勤怠締店舗';
            if ($criteria['isTenpo'] === "1") {
                $sql .= '  ,CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ企業.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ企業.区分 = 0 OR :nengappi_1 > 勤怠ｺﾝﾄﾛｰﾙ企業.日付 THEN 1 ELSE 2 END AS 勤怠ｺﾝﾄﾛｰﾙ企業';
                $sql .= '  ,CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗.区分 = 0 OR :nengappi_2 > 勤怠ｺﾝﾄﾛｰﾙ店舗.日付 THEN 1 ELSE 2 END AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
            } elseif ($aspitSession->workUserType() === UserType::HONBU) {
                $sql .= '  ,0 AS 勤怠ｺﾝﾄﾛｰﾙ企業';
                $sql .= '  ,CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗.区分 = 0 OR :nengappi_2 > 勤怠ｺﾝﾄﾛｰﾙ店舗.日付 THEN 1 ELSE 2 END AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
            } else {
                $sql .= '  ,0 AS 勤怠ｺﾝﾄﾛｰﾙ企業';
                $sql .= '  ,0 AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
            }
            $sql .= '  ,:webModifyKubun_1 AS WEB修正区分';
            $sql .= '  ,CASE WHEN 店舗確認済.企業CD IS NULL THEN 0 ELSE 1 END AS 店舗確認済';
            $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
            $sql .= '  LEFT JOIN';
            $sql .= '  (SELECT';
            $sql .= '    B_勤怠実績締集計F.企業CD';
            $sql .= '   ,B_勤怠実績締集計F.社員CD';
            $sql .= '   ,MAX(B_勤怠実績締集計F.年月) AS 締年月';
            $sql .= '   FROM B_勤怠実績締集計F WITH(NOLOCK)';
            $sql .= '   WHERE B_勤怠実績締集計F.企業CD = :kigyoCode_1';
            $sql .= '   GROUP BY B_勤怠実績締集計F.社員CD, B_勤怠実績締集計F.企業CD) AS 勤怠締集計CHK';
            $sql .= '  ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 勤怠締集計CHK.企業CD';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 勤怠締集計CHK.社員CD';
            $sql .= '  AND (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN :nengetsuS_1 ELSE :nengetsuP_1 END) <= 勤怠締集計CHK.締年月';
            $sql .= '  LEFT JOIN';
            $sql .= '  (SELECT';
            $sql .= '    B_勤怠実績締F.企業CD';
            $sql .= '   ,B_勤怠実績締F.締年月度';
            $sql .= '   ,B_勤怠実績締F.締年月度PA';
            $sql .= '   FROM B_勤怠実績締F WITH(NOLOCK)';
            $sql .= '   WHERE B_勤怠実績締F.企業CD = :kigyoCode_2';
            $sql .= '   AND B_勤怠実績締F.店舗CD = 0) AS 勤怠締企業CHK';
            $sql .= '  ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 勤怠締企業CHK.企業CD';
            $sql .= '  AND (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN :nengetsuS_2 ELSE :nengetsuP_2 END) <= ';
            $sql .= '      (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 勤怠締企業CHK.締年月度 ELSE 勤怠締企業CHK.締年月度PA END)';
            $sql .= '  LEFT JOIN';
            $sql .= '  (SELECT';
            $sql .= '    B_勤怠実績締F.企業CD';
            $sql .= '   ,B_勤怠実績締F.店舗CD';
            $sql .= '   ,B_勤怠実績締F.締年月度';
            $sql .= '   ,B_勤怠実績締F.締年月度PA';
            $sql .= '   FROM B_勤怠実績締F WITH(NOLOCK)';
            $sql .= '   WHERE B_勤怠実績締F.企業CD = :kigyoCode_3';
            $sql .= '   AND B_勤怠実績締F.店舗CD <> 0) AS 勤怠締店舗CHK';
            $sql .= '  ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 勤怠締店舗CHK.企業CD';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = 勤怠締店舗CHK.店舗CD';
            $sql .= '  AND (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN :nengetsuS_3 ELSE :nengetsuP_3 END) <=';
            $sql .= '      (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 勤怠締店舗CHK.締年月度 ELSE 勤怠締店舗CHK.締年月度PA END)';
            if ($criteria['isTenpo'] === "1") {
                $sql .= '  LEFT JOIN';
                $sql .= '  (SELECT';
                $sql .= '    M_勤怠ｺﾝﾄﾛｰﾙ.企業CD';
                $sql .= '   ,M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD';
                $sql .= '   ,M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ';
                $sql .= '   ,M_勤怠ｺﾝﾄﾛｰﾙ.区分';
                $sql .= '   ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(D, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_1) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END 日付';
                $sql .= '   FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
                $sql .= '   WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_4';
                $sql .= '   AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD = 0) AS 勤怠ｺﾝﾄﾛｰﾙ企業';
                $sql .= '  ON WB_勤怠実績ﾃﾞｰﾀ更新F.FCｵｰﾅｰ企業CD = 勤怠ｺﾝﾄﾛｰﾙ企業.企業CD';
                $sql .= '  AND (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 0 ELSE 1 END) = 勤怠ｺﾝﾄﾛｰﾙ企業.PA識別ﾌﾗｸﾞ';
                $sql .= '  LEFT JOIN';
                $sql .= '  (SELECT';
                $sql .= '    M_勤怠ｺﾝﾄﾛｰﾙ.企業CD';
                $sql .= '   ,M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD';
                $sql .= '   ,M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ';
                $sql .= '   ,M_勤怠ｺﾝﾄﾛｰﾙ.区分';
                $sql .= '   ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(D, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_2) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END 日付';
                $sql .= '   FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
                $sql .= '   WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_5';
                $sql .= '   AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD <> 0) AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
                $sql .= '  ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 勤怠ｺﾝﾄﾛｰﾙ店舗.企業CD';
                $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = 勤怠ｺﾝﾄﾛｰﾙ店舗.店舗CD';
                $sql .= '  AND (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 0 ELSE 1 END) = 勤怠ｺﾝﾄﾛｰﾙ店舗.PA識別ﾌﾗｸﾞ';
            } elseif ($aspitSession->workUserType() === UserType::HONBU) {
                $sql .= '  LEFT JOIN';
                $sql .= '  (SELECT';
                $sql .= '    M_勤怠ｺﾝﾄﾛｰﾙ.企業CD';
                $sql .= '   ,M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD';
                $sql .= '   ,M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ';
                $sql .= '   ,M_勤怠ｺﾝﾄﾛｰﾙ.区分';
                $sql .= '   ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(D, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_2) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END 日付';
                $sql .= '   FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
                $sql .= '   WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_5';
                $sql .= '   AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD = :tenpoCode_1) AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
                $sql .= '  ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 勤怠ｺﾝﾄﾛｰﾙ店舗.企業CD';
                $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = 勤怠ｺﾝﾄﾛｰﾙ店舗.店舗CD';
                $sql .= '  AND (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 0 ELSE 1 END) = 勤怠ｺﾝﾄﾛｰﾙ店舗.PA識別ﾌﾗｸﾞ';
            }
            $sql .= '  LEFT JOIN';
            $sql .= '  (SELECT';
            $sql .= '    B_勤怠実績確認F.企業CD';
            $sql .= '   ,B_勤怠実績確認F.店舗CD';
            $sql .= '   ,B_勤怠実績確認F.月度';
            $sql .= '   ,B_勤怠実績確認F.確認日時';
            $sql .= '   ,B_勤怠実績確認F.月度PA';
            $sql .= '   ,B_勤怠実績確認F.確認日時PA';
            $sql .= '   FROM B_勤怠実績確認F WITH(NOLOCK)';
            $sql .= '   WHERE B_勤怠実績確認F.企業CD = :kigyoCode_6) AS 店舗確認済';
            $sql .= '  ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 店舗確認済.企業CD';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = 店舗確認済.店舗CD';
            $sql .= '  AND (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN :nengetsuS_4 ELSE :nengetsuP_4 END) <=';
            $sql .= '     (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 店舗確認済.月度 ELSE 店舗確認済.月度PA END)';
            $sql .= '  AND ((CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 店舗確認済.確認日時 ELSE 店舗確認済.確認日時PA END) IS NOT NULL';
            $sql .= '  OR (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 店舗確認済.確認日時 ELSE 店舗確認済.確認日時PA END) <> \'\')';
            $sql .= '  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = :ouenFlg_1';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_7';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_1';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_3';
            $sql .= '  ) AS 更新元TBL';
            $sql .= ' WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 更新元TBL.作成日時';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 更新元TBL.AspitID';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 更新元TBL.応援ﾌﾗｸﾞ';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 更新元TBL.企業CD';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 更新元TBL.社員CD';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 更新元TBL.年月日';

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_6', $criteria['kigyoCode']);
            $stmt->bindStrValue('nengetsuS_1', $this->getGetsudo($criteria['targetDateFrom'], $row['締日'], $row['月度ﾌﾗｸﾞ']));
            $stmt->bindStrValue('nengetsuS_2', $this->getGetsudo($criteria['targetDateFrom'], $row['締日'], $row['月度ﾌﾗｸﾞ']));
            $stmt->bindStrValue('nengetsuS_3', $this->getGetsudo($criteria['targetDateFrom'], $row['締日'], $row['月度ﾌﾗｸﾞ']));
            $stmt->bindStrValue('nengetsuS_4', $this->getGetsudo($criteria['targetDateFrom'], $row['締日'], $row['月度ﾌﾗｸﾞ']));
            $stmt->bindStrValue('nengetsuP_1', $this->getGetsudo($criteria['targetDateFrom'], $row['締日PA'], $row['月度ﾌﾗｸﾞPA']));
            $stmt->bindStrValue('nengetsuP_2', $this->getGetsudo($criteria['targetDateFrom'], $row['締日PA'], $row['月度ﾌﾗｸﾞPA']));
            $stmt->bindStrValue('nengetsuP_3', $this->getGetsudo($criteria['targetDateFrom'], $row['締日PA'], $row['月度ﾌﾗｸﾞPA']));
            $stmt->bindStrValue('nengetsuP_4', $this->getGetsudo($criteria['targetDateFrom'], $row['締日PA'], $row['月度ﾌﾗｸﾞPA']));
            $stmt->bindStrValue('createDateTime_1', $row['作成日時']);
            $stmt->bindStrValue('aspitId_1', $row['AspitID']);
            $stmt->bindIntValue('ouenFlg_1', $row['応援ﾌﾗｸﾞ']);
            $stmt->bindIntValue('kigyoCode_7', $row['企業CD']);
            $stmt->bindIntValue('employeeCode_1', $row['社員CD']);
            $stmt->bindStrValue('nengappi_3', $row['年月日']);
            if ($criteria['isTenpo'] === "1") {
                $stmt->bindIntValue('webModifyKubun_1', $row['WEB修正区分']);
                $stmt->bindStrValue('nengappi_1', $criteria['targetDateFrom']);
                $stmt->bindStrValue('nengappi_2', $criteria['targetDateFrom']);
                $stmt->bindStrValue('today_1', $this->getTodayDate($criteria['createDateTime'], $row['日付切替時刻'], $row['日付切替区分']));
                $stmt->bindStrValue('today_2', $this->getTodayDate($criteria['createDateTime'], $row['日付切替時刻'], $row['日付切替区分']));
                $stmt->bindIntValue('kigyoCode_4', $row['FC企業CD']);
                $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
            } elseif ($aspitSession->workUserType() === UserType::HONBU) {
                $stmt->bindIntValue('webModifyKubun_1', 0);
                $stmt->bindStrValue('nengappi_2', $criteria['targetDateFrom']);
                $stmt->bindStrValue('today_2', $this->getTodayDate($criteria['createDateTime'], $row['日付切替時刻'], $row['日付切替区分']));
                $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
                $stmt->bindIntValue('tenpoCode_1', $aspitSession->workBrcCode());
            } else {
                $stmt->bindIntValue('webModifyKubun_1', 0);
            }

            //UPDATE実行
            $rowCount += $stmt->executeSql();
        }
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]登録処理(検索条件：従業員)。
     *
     * @param array  $criteria       検索条件
     * @param array  $employeeConfig 社員設定情報
     * @param string $employeeCode   社員CD
     * @return int            登録データ件数
     * @throws AspitException DBエラー発生時
     */
    public function registerWorkForKintaiResultUpdateByEmployee(array $criteria, array $employeeConfig, string $employeeCode): int
    {
        // [WB_勤怠実績ﾃﾞｰﾀ更新F]登録
        $this->logger->debug('Tbf050Dao->insertWorkForKintaiResultUpdateByEmployee：[WB_勤怠実績ﾃﾞｰﾀ更新F]登録');
        $count = $this->insertWorkForKintaiResultUpdateByEmployee($criteria, $employeeConfig, $employeeCode);
        if ($count > 0) {
            // [WB_勤怠実績ﾃﾞｰﾀ更新F]登録(応援データ)
            $this->logger->debug('Tbf050Dao->insertWorkForKintaiResultUpdateByOuenForEmployeeSearch：[WB_勤怠実績ﾃﾞｰﾀ更新F]登録(応援データ)');
            $this->insertWorkForKintaiResultUpdateByOuenForEmployeeSearch($criteria['createDateTime'], $employeeCode);
        }
        return $count;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]作成処理(検索条件：従業員)。
     * ※交通費の計算について：以下にも同様の実装あり。修正時は対応漏れに注意。
     *   ・(タイムレコーダー) BaseDakokuDao.php insertWorkKintaiDataUpdate_for_preCallKickExeKintai2Batch()
     *   ・(勤怠共通バッチ)   Kintai2Lib\ItemClasses\ItemShainSetting.vb GetTrafficCostCalculate()
     *
     * @param array  $criteria                 検索条件
     *                                         [
     *                                         'isTenpo'        =>'店舗ログインフラグ',
     *                                         'fcmode'         =>'FCモード',
     *                                         'tenpoPkey'      =>'店舗CD',
     *                                         'bushoPkey'      =>'部署CD',
     *                                         'createDateTime' =>'作成日時',
     *                                         'kigyoCode'      =>'企業CD',
     *                                         'employeeCode'   =>'社員CD',
     *                                         'nengappiF'      =>'検索開始日(猶予期間込み)',
     *                                         'nengappiT'      =>'検索終了日(猶予期間込み)',
     *                                         'targetYm'       =>'対象年月',
     *                                         ]
     * @param array  $employeeConfig           社員設定情報
     *                                         [
     *                                         'FCｵｰﾅｰ企業CD',
     *                                         'ＦＣ店舗設定',
     *                                         '日付切替時刻',
     *                                         ]
     * @param string $employeeCode             社員CD
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertWorkForKintaiResultUpdateByEmployee(array $criteria, array $employeeConfig, string $employeeCode): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' INSERT INTO';
        $sql .= ' WB_勤怠実績ﾃﾞｰﾀ更新F';
        $sql .= ' (作成日時';
        $sql .= ' ,AspitID';
        $sql .= ' ,対象ﾌﾗｸﾞ';
        $sql .= ' ,応援ﾌﾗｸﾞ';
        $sql .= ' ,勤怠ﾁｪｯｸ区分';
        $sql .= ' ,確認ﾌﾗｸﾞ';
        $sql .= ' ,企業CD';
        $sql .= ' ,FCｵｰﾅｰ企業CD';
        $sql .= ' ,ＦＣ店舗設定';
        $sql .= ' ,社員CD';
        $sql .= ' ,氏名';
        $sql .= ' ,社員区分';
        $sql .= ' ,年月日';
        $sql .= ' ,適用区分';
        $sql .= ' ,店舗CD';
        $sql .= ' ,部署CD';
        $sql .= ' ,業態CD';
        $sql .= ' ,勤務区分';
        $sql .= ' ,出勤ﾌﾗｸﾞ';
        $sql .= ' ,打刻出勤時間';
        $sql .= ' ,打刻退勤時間';
        $sql .= ' ,打刻休憩1開始時間';
        $sql .= ' ,打刻休憩1終了時間';
        $sql .= ' ,打刻休憩2開始時間';
        $sql .= ' ,打刻休憩2終了時間';
        $sql .= ' ,打刻休憩3開始時間';
        $sql .= ' ,打刻休憩3終了時間';
        $sql .= ' ,出勤時間';
        $sql .= ' ,退勤時間';
        $sql .= ' ,休憩1開始時間';
        $sql .= ' ,休憩1終了時間';
        $sql .= ' ,休憩2開始時間';
        $sql .= ' ,休憩2終了時間';
        $sql .= ' ,休憩3開始時間';
        $sql .= ' ,休憩3終了時間';
        $sql .= ' ,実労働時間';
        $sql .= ' ,単価1時間';
        $sql .= ' ,単価2時間';
        $sql .= ' ,単価3時間';
        $sql .= ' ,単価4時間';
        $sql .= ' ,休憩1時間';
        $sql .= ' ,休憩2時間';
        $sql .= ' ,休憩3時間';
        $sql .= ' ,ｶｳﾝﾄ1';
        $sql .= ' ,ｶｳﾝﾄ2';
        $sql .= ' ,ｶｳﾝﾄ3';
        $sql .= ' ,ｶｳﾝﾄ4';
        $sql .= ' ,ｶｳﾝﾄ5';
        $sql .= ' ,応援区分';
        $sql .= ' ,応援ﾃﾞｰﾀﾌﾗｸﾞ';
        $sql .= ' ,勤怠締集計';
        $sql .= ' ,勤怠締企業';
        $sql .= ' ,勤怠締店舗';
        $sql .= ' ,勤怠ｺﾝﾄﾛｰﾙ企業';
        $sql .= ' ,勤怠ｺﾝﾄﾛｰﾙ店舗';
        $sql .= ' ,WEB修正区分';
        $sql .= ' ,店舗確認済';
        $sql .= ' ,打刻差異';
        $sql .= ' ,出勤時間打刻差異';
        $sql .= ' ,退勤時間打刻差異';
        $sql .= ' ,休憩1開始時間打刻差異';
        $sql .= ' ,休憩1終了時間打刻差異';
        $sql .= ' ,休憩2開始時間打刻差異';
        $sql .= ' ,休憩2終了時間打刻差異';
        $sql .= ' ,休憩3開始時間打刻差異';
        $sql .= ' ,休憩3終了時間打刻差異';
        $sql .= ' ,出勤時間まるめ';
        $sql .= ' ,休憩時間まるめ';
        $sql .= ' ,日付切替時刻';
        $sql .= ' ,ｼﾌﾄ反映ﾌﾗｸﾞ';
        $sql .= ' ,退勤時間まるめ';
        $sql .= ' ,交通費区分';
        $sql .= ' ,社員交通費';
        $sql .= ' ,自店交通費';
        $sql .= ' ,交通費加算区分';
        $sql .= ' ,修正ﾌﾗｸﾞ';
        $sql .= ' ,部署管理単位';
        $sql .= ' ,時間表示方法';
        $sql .= ' ,交通費変更フラグ';
        $sql .= ' ,打刻なしﾌﾗｸﾞ';
        $sql .= ' ,再計算対象ﾌﾗｸﾞ';
        $sql .= ' ,有休残日数';
        $sql .= ' ,所定内残業時間';
        $sql .= ' ,遅刻早退時間';
        $sql .= ' ,調整金額1';
        $sql .= ' ,調整金額2';
        $sql .= ' ,調整金額3';
        $sql .= ' ,備考';
        $sql .= ' ,表示用社員CD';
        $sql .= ' ,基本単価';
        $sql .= ' ,時間帯1単価';
        $sql .= ' ,時間帯2単価';
        $sql .= ' ,時間帯3単価';
        $sql .= ' ,時間帯4単価';
        $sql .= ' ,残業単価';
        $sql .= ' ,休出単価';
        $sql .= ' ,ﾏｽﾀ単価';
        $sql .= ' ,ﾏｽﾀ1単価';
        $sql .= ' ,ﾏｽﾀ2単価';
        $sql .= ' ,ﾏｽﾀ3単価';
        $sql .= ' ,ﾏｽﾀ4単価';
        $sql .= ' ,応援時間';
        $sql .= ' ,ﾕｰｻﾞID)';
        $sql .= ' SELECT';
        $sql .= ' :createDateTime_1 AS 作成日時';
        $sql .= ' ,:aspitId_1 AS AspitID';
        $sql .= ' ,0 AS 対象ﾌﾗｸﾞ';
        $sql .= ' ,0 AS 応援ﾌﾗｸﾞ';
        $sql .= ' ,TMP_店舗別勤怠基本.勤怠確認区分';
        $sql .= ' ,CASE WHEN B_勤怠実績F.確認ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.確認ﾌﾗｸﾞ END AS 確認ﾌﾗｸﾞ';
        $sql .= ' ,M_社員.企業CD';
        $sql .= ' ,M_店舗.FCｵｰﾅｰ企業CD AS FCｵｰﾅｰ企業CD';
        $sql .= ' ,:fcTenpoConfig_1 AS ＦＣ店舗設定';
        $sql .= ' ,M_社員.社員CD';
        $sql .= ' ,M_社員.氏名';
        $sql .= ' ,M_社員.社員区分';
        $sql .= ' ,Z_年月日.年月日';
        $sql .= ' ,ISNULL(TMP_日別店舗別単価時間設定.適用区分, 0) AS 適用区分';
        $sql .= ' ,CASE WHEN M_社員.新店舗開始日 <= Z_年月日.年月日 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END AS 店舗CD';
        $sql .= ' ,CASE WHEN M_社員.新店舗開始日 <= Z_年月日.年月日 THEN M_社員.新部署CD ELSE M_社員.部署CD END AS 部署CD';
        $sql .= ' ,M_店舗.業態CD';
        $sql .= ' ,CASE WHEN B_勤怠実績F.勤務区分 IS NULL THEN 2 ELSE B_勤怠実績F.勤務区分 END AS 勤務区分';
        $sql .= ' ,CASE WHEN VM_勤怠基本勤務区分設定2018.企業CD IS NULL OR VM_勤怠基本勤務区分設定2018.種別 <> 0 THEN 1 ELSE 0 END AS 出勤ﾌﾗｸﾞ';
        $sql .= ' ,ISNULL(B_勤怠実績F.打刻出勤時間, \'\') AS 打刻出勤時間';
        $sql .= ' ,B_勤怠実績F.打刻退勤時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩1開始時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩1終了時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩2開始時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩2終了時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩3開始時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩3終了時間';
        $sql .= ' ,ISNULL(B_勤怠実績F.出勤時間, \'\') AS 出勤時間';
        $sql .= ' ,ISNULL(B_勤怠実績F.退勤時間, \'\') AS 退勤時間';
        $sql .= ' ,B_勤怠実績F.休憩1開始時間';
        $sql .= ' ,B_勤怠実績F.休憩1終了時間';
        $sql .= ' ,B_勤怠実績F.休憩2開始時間';
        $sql .= ' ,B_勤怠実績F.休憩2終了時間';
        $sql .= ' ,B_勤怠実績F.休憩3開始時間';
        $sql .= ' ,B_勤怠実績F.休憩3終了時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.実労働時間 IS NULL THEN 0 ELSE B_勤怠実績F.実労働時間 END AS 実労働時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.単価1時間 IS NULL THEN 0 ELSE B_勤怠実績F.単価1時間 END AS 単価1時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.単価2時間 IS NULL THEN 0 ELSE B_勤怠実績F.単価2時間 END AS 単価2時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.単価3時間 IS NULL THEN 0 ELSE B_勤怠実績F.単価3時間 END AS 単価3時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.単価4時間 IS NULL THEN 0 ELSE B_勤怠実績F.単価4時間 END AS 単価4時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩1時間 IS NULL THEN 0 ELSE B_勤怠実績F.休憩1時間 END AS 休憩1時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩2時間 IS NULL THEN 0 ELSE B_勤怠実績F.休憩2時間 END AS 休憩2時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩3時間 IS NULL THEN 0 ELSE B_勤怠実績F.休憩3時間 END AS 休憩3時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ1 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ1 END AS ｶｳﾝﾄ1';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ2 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ2 END AS ｶｳﾝﾄ2';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ3 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ3 END AS ｶｳﾝﾄ3';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ4 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ4 END AS ｶｳﾝﾄ4';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ5 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ5 END AS ｶｳﾝﾄ5';
        $sql .= ' ,M_社員.応援区分';
        $sql .= ' ,CASE WHEN B_応援実績F.企業CD IS NOT NULL THEN 1 ELSE 0 END AS 応援ﾃﾞｰﾀﾌﾗｸﾞ';
        $sql .= ' ,CASE WHEN 勤怠締集計CHK.企業CD IS NULL THEN 0 ELSE 1 END AS 勤怠締集計';
        $sql .= ' ,CASE WHEN 勤怠締企業CHK.企業CD IS NULL THEN 0 ELSE 1 END AS 勤怠締企業';
        $sql .= ' ,CASE WHEN';
        $sql .= '   CASE WHEN M_社員.新店舗開始日 <= Z_年月日.年月日';
        $sql .= '   THEN 勤怠締新店舗CHK.企業CD ELSE 勤怠締旧店舗CHK.企業CD END IS NULL';
        $sql .= '  THEN 0 ELSE 1 END AS 勤怠締店舗';
        if ($criteria['isTenpo'] === "1") {
            $sql .= ' ,CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ企業.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ企業.区分 = 0 OR Z_年月日.年月日 > 勤怠ｺﾝﾄﾛｰﾙ企業.日付 THEN 1 ELSE 2 END AS 勤怠ｺﾝﾄﾛｰﾙ企業';
            $sql .= ' ,CASE WHEN M_社員.新店舗開始日 <= Z_年月日.年月日';
            $sql .= '  THEN CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ新店舗.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ新店舗.区分 = 0 OR Z_年月日.年月日 > 勤怠ｺﾝﾄﾛｰﾙ新店舗.日付 THEN 1 ELSE 2 END';
            $sql .= '  ELSE CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ旧店舗.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ旧店舗.区分 = 0 OR Z_年月日.年月日 > 勤怠ｺﾝﾄﾛｰﾙ旧店舗.日付 THEN 1 ELSE 2 END';
            $sql .= '  END AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
        } elseif ($aspitSession->workUserType() === UserType::HONBU) {
            $sql .= ' ,0 AS 勤怠ｺﾝﾄﾛｰﾙ企業';
            $sql .= ' ,CASE WHEN M_社員.新店舗開始日 <= Z_年月日.年月日';
            $sql .= '  THEN CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ新店舗.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ新店舗.区分 = 0 OR Z_年月日.年月日 > 勤怠ｺﾝﾄﾛｰﾙ新店舗.日付 THEN 1 ELSE 2 END';
            $sql .= '  ELSE CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ旧店舗.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ旧店舗.区分 = 0 OR Z_年月日.年月日 > 勤怠ｺﾝﾄﾛｰﾙ旧店舗.日付 THEN 1 ELSE 2 END';
            $sql .= '  END AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
        } else {
            $sql .= ' ,0 AS 勤怠ｺﾝﾄﾛｰﾙ企業';
            $sql .= ' ,0 AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
        }
        if ($criteria['isTenpo'] === "1") {
            $sql .= ' ,TMP_店舗別勤怠基本.WEB修正区分';
        } else {
            $sql .= ' ,0 AS WEB修正区分';
        }
        $sql .= ' ,CASE WHEN';
        $sql .= '   CASE WHEN M_社員.新店舗開始日 <= Z_年月日.年月日 THEN 店舗確認済新店舗.企業CD ELSE 店舗確認済旧店舗.企業CD END IS NULL';
        $sql .= '  THEN 0 ELSE 1 END AS 店舗確認済';
        $sql .= ' ,CASE WHEN B_勤怠実績F.修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.修正ﾌﾗｸﾞ END AS 打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.出勤時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.出勤時間修正ﾌﾗｸﾞ END AS 出勤時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.退勤時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.退勤時間修正ﾌﾗｸﾞ END AS 退勤時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩1開始時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩1開始時間修正ﾌﾗｸﾞ END AS 休憩1開始時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩1終了時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩1終了時間修正ﾌﾗｸﾞ END AS 休憩1終了時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩2開始時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩2開始時間修正ﾌﾗｸﾞ END AS 休憩2開始時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩2終了時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩2終了時間修正ﾌﾗｸﾞ END AS 休憩2終了時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩3開始時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩3開始時間修正ﾌﾗｸﾞ END AS 休憩3開始時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩3終了時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩3終了時間修正ﾌﾗｸﾞ END AS 休憩3終了時間打刻差異';
        $sql .= ' ,TMP_店舗別勤怠基本.出勤時間まるめ分';
        $sql .= ' ,TMP_店舗別勤怠基本.休憩時間まるめ分';
        $sql .= ' ,TMP_店舗別勤怠基本.日付切替時刻';
        $sql .= ' ,TMP_店舗別勤怠基本.ｼﾌﾄ反映ﾌﾗｸﾞ';
        $sql .= ' ,TMP_店舗別勤怠基本.退勤時間まるめ分';
        $sql .= ' ,M_社員.交通費区分';
        $sql .= ' ,CASE WHEN M_社員.交通費適用区分 = 2';
        $sql .= '  THEN CEILING((CASE WHEN TMP_店舗別勤怠基本.ﾏｲｶｰ交通費単価切替日 > Z_年月日.年月日 THEN TMP_店舗別勤怠基本.ﾘｯﾀｰ旧単価 ELSE TMP_店舗別勤怠基本.ﾘｯﾀｰ新単価 END) * M_社員.通勤距離 / (CASE WHEN TMP_店舗別勤怠基本.走行距離 = 0 THEN 1 ELSE TMP_店舗別勤怠基本.走行距離 END))';
        $sql .= '  ELSE (CASE WHEN M_社員.新交通費開始日 > Z_年月日.年月日 THEN M_社員.交通費 ELSE M_社員.新交通費 END)';
        $sql .= '  END AS 社員交通費';
        $sql .= ' ,CASE WHEN B_勤怠実績F.交通費 IS NULL THEN';
        $sql .= '   CASE WHEN M_社員.交通費適用区分 = 2';
        $sql .= '   THEN CEILING((CASE WHEN TMP_店舗別勤怠基本.ﾏｲｶｰ交通費単価切替日 > Z_年月日.年月日 THEN TMP_店舗別勤怠基本.ﾘｯﾀｰ旧単価 ELSE TMP_店舗別勤怠基本.ﾘｯﾀｰ新単価 END) * M_社員.通勤距離 / (CASE WHEN TMP_店舗別勤怠基本.走行距離 = 0 THEN 1 ELSE TMP_店舗別勤怠基本.走行距離 END))';
        $sql .= '   ELSE (CASE WHEN M_社員.新交通費開始日 > Z_年月日.年月日 THEN M_社員.交通費 ELSE M_社員.新交通費 END) END';
        $sql .= '  ELSE';
        $sql .= '   CASE WHEN B_勤怠実績F.交通費 = 0 AND ISNULL(B_勤怠実績F.交通費変更フラグ, 0) = 0 THEN';
        $sql .= '    CASE WHEN M_社員.交通費適用区分 = 2';
        $sql .= '    THEN CEILING((CASE WHEN TMP_店舗別勤怠基本.ﾏｲｶｰ交通費単価切替日 > Z_年月日.年月日 THEN TMP_店舗別勤怠基本.ﾘｯﾀｰ旧単価 ELSE TMP_店舗別勤怠基本.ﾘｯﾀｰ新単価 END) * M_社員.通勤距離 / (CASE WHEN TMP_店舗別勤怠基本.走行距離 = 0 THEN 1 ELSE TMP_店舗別勤怠基本.走行距離 END))';
        $sql .= '    ELSE (CASE WHEN M_社員.新交通費開始日 > Z_年月日.年月日 THEN M_社員.交通費 ELSE M_社員.新交通費 END) END';
        $sql .= '   ELSE B_勤怠実績F.交通費 END';
        $sql .= '  END AS 自店交通費';
        $sql .= ' ,TMP_店舗別勤怠基本.交通費加算区分';
        $sql .= ' ,ISNULL(B_勤怠実績F.修正ﾌﾗｸﾞ, 0) AS 修正ﾌﾗｸﾞ';
        $sql .= ' ,TMP_店舗別勤怠基本.部署管理単位';
        $sql .= ' ,TMP_店舗別勤怠基本.時間表示方法';
        $sql .= ' ,ISNULL(B_勤怠実績F.交通費変更フラグ, 0) AS 交通費変更フラグ';
        $sql .= ' ,ISNULL(B_勤怠実績F.打刻なしﾌﾗｸﾞ, 1) AS 打刻なしﾌﾗｸﾞ';
        $sql .= ' ,1 AS 再計算対象ﾌﾗｸﾞ';
        $sql .= ' ,ISNULL(B_期間別有休残F.現在有休残日数, 0) AS 有休残日数';
        $sql .= ' ,ISNULL(B_勤怠実績F.所定内残業時間, 0) AS 所定内残業時間';
        $sql .= ' ,ISNULL(B_勤怠実績F.遅刻早退時間, 0) AS 遅刻早退時間';
        $sql .= ' ,ISNULL(B_勤怠実績F.調整金額1, 0) AS 調整金額1';
        $sql .= ' ,ISNULL(B_勤怠実績F.調整金額2, 0) AS 調整金額2';
        $sql .= ' ,ISNULL(B_勤怠実績F.調整金額3, 0) AS 調整金額3';
        $sql .= ' ,B_勤怠実績F.備考';
        $sql .= ' ,M_社員.表示用社員CD';
        $sql .= ' ,ISNULL(B_勤怠実績F.基本単価, 0) AS 基本単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.時間帯1単価, 0) AS 時間帯1単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.時間帯2単価, 0) AS 時間帯2単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.時間帯3単価, 0) AS 時間帯3単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.時間帯4単価, 0) AS 時間帯4単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.残業単価, 0) AS 残業単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.休出単価, 0) AS 休出単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.ﾏｽﾀ単価, 0) AS ﾏｽﾀ単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.ﾏｽﾀ1単価, 0) AS ﾏｽﾀ1単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.ﾏｽﾀ2単価, 0) AS ﾏｽﾀ2単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.ﾏｽﾀ3単価, 0) AS ﾏｽﾀ3単価';
        $sql .= ' ,ISNULL(B_勤怠実績F.ﾏｽﾀ4単価, 0) AS ﾏｽﾀ4単価';
        $sql .= ' ,ISNULL(応援実績F.応援時間合計, 0) AS 応援時間';
        $sql .= ' ,:userId_1 AS ﾕｰｻﾞID';
        $sql .= ' FROM';
        $sql .= ' (SELECT *';
        $sql .= '  FROM M_社員 WITH(NOLOCK)';
        $sql .= '  WHERE M_社員.企業CD = :kigyoCode_1';
        $sql .= '  AND M_社員.社員CD = :employeeCode_1) AS M_社員';
        $sql .= ' LEFT JOIN Z_年月日 WITH(NOLOCK)';
        $sql .= ' ON Z_年月日.年月日 >= :nengappiF_1';
        $sql .= ' AND Z_年月日.年月日 <= :nengappiT_1';
        $sql .= ' INNER JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = TMP_店舗別勤怠基本.企業CD';
        $sql .= ' AND CASE WHEN M_社員.新店舗開始日 > Z_年月日.年月日 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = TMP_店舗別勤怠基本.店舗CD';
        $sql .= ' INNER JOIN M_店舗 WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = M_店舗.企業CD';
        $sql .= ' AND CASE WHEN M_社員.新店舗開始日 > Z_年月日.年月日 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = M_店舗.店舗CD';
        $sql .= ' LEFT HASH JOIN';
        $sql .= ' (SELECT *';
        $sql .= '  FROM B_勤怠実績F WITH(NOLOCK)';
        $sql .= '  WHERE B_勤怠実績F.企業CD = :kigyoCode_2';
        $sql .= '  AND B_勤怠実績F.社員CD = :employeeCode_2';
        $sql .= '  AND B_勤怠実績F.年月日 >= :nengappiF_2';
        $sql .= '  AND B_勤怠実績F.年月日 <= :nengappiT_2) AS B_勤怠実績F';
        $sql .= ' ON M_社員.企業CD = B_勤怠実績F.企業CD';
        $sql .= ' AND M_社員.社員CD = B_勤怠実績F.社員CD';
        $sql .= ' AND Z_年月日.年月日 = B_勤怠実績F.年月日';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   B_応援実績F.企業CD';
        $sql .= '  ,B_応援実績F.社員CD';
        $sql .= '  ,B_応援実績F.年月日';
        $sql .= '  ,SUM(B_応援実績F.実労働時間) AS 応援時間合計';
        $sql .= '  FROM B_応援実績F WITH(NOLOCK)';
        $sql .= '  GROUP BY B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日) AS 応援実績F';
        $sql .= ' ON B_勤怠実績F.企業CD = 応援実績F.企業CD';
        $sql .= ' AND B_勤怠実績F.社員CD = 応援実績F.社員CD';
        $sql .= ' AND B_勤怠実績F.年月日 = 応援実績F.年月日';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日';
        $sql .= '  FROM B_応援実績F WITH(NOLOCK)';
        $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_3';
        $sql .= '  AND B_応援実績F.社員CD = :employeeCode_3';
        $sql .= '  AND B_応援実績F.年月日 >= :nengappiF_3';
        $sql .= '  AND B_応援実績F.年月日 <= :nengappiT_3';
        $sql .= '  GROUP BY B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日) AS B_応援実績F';
        $sql .= ' ON B_勤怠実績F.企業CD = B_応援実績F.企業CD';
        $sql .= ' AND B_勤怠実績F.社員CD = B_応援実績F.社員CD';
        $sql .= ' AND B_勤怠実績F.年月日 = B_応援実績F.年月日';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT B_勤怠実績締集計F.企業CD, B_勤怠実績締集計F.社員CD, MAX(B_勤怠実績締集計F.年月) AS 締年月';
        $sql .= '  FROM B_勤怠実績締集計F WITH(NOLOCK)';
        $sql .= '  WHERE B_勤怠実績締集計F.企業CD = :kigyoCode_4';
        $sql .= '  AND B_勤怠実績締集計F.社員CD = :employeeCode_4';
        $sql .= '  GROUP BY B_勤怠実績締集計F.社員CD, B_勤怠実績締集計F.企業CD) AS 勤怠締集計CHK';
        $sql .= ' ON M_社員.企業CD = 勤怠締集計CHK.企業CD';
        $sql .= ' AND M_社員.社員CD = 勤怠締集計CHK.社員CD';
        $sql .= ' AND :nengetsu_1 <= 勤怠締集計CHK.締年月';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT B_勤怠実績締F.企業CD, B_勤怠実績締F.締年月度, B_勤怠実績締F.締年月度PA';
        $sql .= '  FROM B_勤怠実績締F WITH(NOLOCK)';
        $sql .= '  WHERE B_勤怠実績締F.企業CD = :kigyoCode_5';
        $sql .= '  AND B_勤怠実績締F.店舗CD = 0) AS 勤怠締企業CHK';
        $sql .= ' ON M_社員.企業CD = 勤怠締企業CHK.企業CD';
        $sql .= ' AND :nengetsu_2 <= (CASE WHEN M_社員.社員区分 = 0 THEN 勤怠締企業CHK.締年月度 ELSE 勤怠締企業CHK.締年月度PA END)';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT B_勤怠実績締F.企業CD, B_勤怠実績締F.店舗CD, B_勤怠実績締F.締年月度, B_勤怠実績締F.締年月度PA';
        $sql .= '  FROM B_勤怠実績締F WITH(NOLOCK)';
        $sql .= '  WHERE B_勤怠実績締F.企業CD = :kigyoCode_6';
        $sql .= '  AND B_勤怠実績締F.店舗CD <> 0) AS 勤怠締旧店舗CHK';
        $sql .= ' ON M_社員.企業CD = 勤怠締旧店舗CHK.企業CD';
        $sql .= ' AND M_社員.店舗CD = 勤怠締旧店舗CHK.店舗CD';
        $sql .= ' AND :nengetsu_3 <= (CASE WHEN M_社員.社員区分 = 0 THEN 勤怠締旧店舗CHK.締年月度 ELSE 勤怠締旧店舗CHK.締年月度PA END)';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT B_勤怠実績締F.企業CD, B_勤怠実績締F.店舗CD, B_勤怠実績締F.締年月度, B_勤怠実績締F.締年月度PA';
        $sql .= '  FROM B_勤怠実績締F WITH(NOLOCK)';
        $sql .= '  WHERE B_勤怠実績締F.企業CD = :kigyoCode_7';
        $sql .= '  AND B_勤怠実績締F.店舗CD <> 0) AS 勤怠締新店舗CHK';
        $sql .= ' ON M_社員.企業CD = 勤怠締新店舗CHK.企業CD';
        $sql .= ' AND M_社員.新店舗CD = 勤怠締新店舗CHK.店舗CD';
        $sql .= ' AND :nengetsu_4 <= (CASE WHEN M_社員.社員区分 = 0 THEN 勤怠締新店舗CHK.締年月度 ELSE 勤怠締新店舗CHK.締年月度PA END)';
        if ($criteria['isTenpo'] === "1") {
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT M_勤怠ｺﾝﾄﾛｰﾙ.企業CD, M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD, M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ, M_勤怠ｺﾝﾄﾛｰﾙ.区分';
            $sql .= '  ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(d, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_1) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END AS 日付';
            $sql .= '  FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
            $sql .= '  WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_8';
            $sql .= '  AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD = 0) AS 勤怠ｺﾝﾄﾛｰﾙ企業';
            if ($employeeConfig['FCｵｰﾅｰ企業CD'] === "0" || $employeeConfig['ＦＣ店舗設定'] === "0") {
                $sql .= ' ON M_社員.企業CD = 勤怠ｺﾝﾄﾛｰﾙ企業.企業CD';
            } else {
                $sql .= ' ON TMP_店舗別勤怠基本.FC企業CD = 勤怠ｺﾝﾄﾛｰﾙ企業.企業CD';
            }
            $sql .= ' AND (CASE WHEN M_社員.社員区分 = 0 THEN 0 ELSE 1 END) = 勤怠ｺﾝﾄﾛｰﾙ企業.PA識別ﾌﾗｸﾞ';
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT M_勤怠ｺﾝﾄﾛｰﾙ.企業CD, M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD, M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ, M_勤怠ｺﾝﾄﾛｰﾙ.区分';
            $sql .= '  ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(d, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_2) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END AS 日付';
            $sql .= '  FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
            $sql .= '  WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_9';
            $sql .= '  AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD <> 0) AS 勤怠ｺﾝﾄﾛｰﾙ旧店舗';
            $sql .= ' ON M_社員.企業CD = 勤怠ｺﾝﾄﾛｰﾙ旧店舗.企業CD';
            $sql .= ' AND M_社員.店舗CD = 勤怠ｺﾝﾄﾛｰﾙ旧店舗.店舗CD';
            $sql .= ' AND (CASE WHEN M_社員.社員区分 = 0 THEN 0 ELSE 1 END) = 勤怠ｺﾝﾄﾛｰﾙ旧店舗.PA識別ﾌﾗｸﾞ';
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT M_勤怠ｺﾝﾄﾛｰﾙ.企業CD, M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD, M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ, M_勤怠ｺﾝﾄﾛｰﾙ.区分';
            $sql .= '  ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(d, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_3) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END AS 日付';
            $sql .= '  FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
            $sql .= '  WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_1A';
            $sql .= '  AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD <> 0) AS 勤怠ｺﾝﾄﾛｰﾙ新店舗';
            $sql .= ' ON M_社員.企業CD = 勤怠ｺﾝﾄﾛｰﾙ新店舗.企業CD';
            $sql .= ' AND M_社員.新店舗CD = 勤怠ｺﾝﾄﾛｰﾙ新店舗.店舗CD';
            $sql .= ' AND (CASE WHEN M_社員.社員区分 = 0 THEN 0 ELSE 1 END) = 勤怠ｺﾝﾄﾛｰﾙ新店舗.PA識別ﾌﾗｸﾞ';
        } elseif ($aspitSession->workUserType() === UserType::HONBU) {
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT M_勤怠ｺﾝﾄﾛｰﾙ.企業CD, M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD, M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ, M_勤怠ｺﾝﾄﾛｰﾙ.区分';
            $sql .= '  ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(d, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_2) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END AS 日付';
            $sql .= '  FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
            $sql .= '  WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_9';
            $sql .= '  AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD = :tenpoCode_1) AS 勤怠ｺﾝﾄﾛｰﾙ旧店舗';
            $sql .= ' ON M_社員.企業CD = 勤怠ｺﾝﾄﾛｰﾙ旧店舗.企業CD';
            $sql .= ' AND M_社員.店舗CD = 勤怠ｺﾝﾄﾛｰﾙ旧店舗.店舗CD';
            $sql .= ' AND (CASE WHEN M_社員.社員区分 = 0 THEN 0 ELSE 1 END) = 勤怠ｺﾝﾄﾛｰﾙ旧店舗.PA識別ﾌﾗｸﾞ';
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT M_勤怠ｺﾝﾄﾛｰﾙ.企業CD, M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD, M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ, M_勤怠ｺﾝﾄﾛｰﾙ.区分';
            $sql .= '  ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(d, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_3) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END AS 日付';
            $sql .= '  FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
            $sql .= '  WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_1A';
            $sql .= '  AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD = :tenpoCode_2) AS 勤怠ｺﾝﾄﾛｰﾙ新店舗';
            $sql .= ' ON M_社員.企業CD = 勤怠ｺﾝﾄﾛｰﾙ新店舗.企業CD';
            $sql .= ' AND M_社員.新店舗CD = 勤怠ｺﾝﾄﾛｰﾙ新店舗.店舗CD';
            $sql .= ' AND (CASE WHEN M_社員.社員区分 = 0 THEN 0 ELSE 1 END) = 勤怠ｺﾝﾄﾛｰﾙ新店舗.PA識別ﾌﾗｸﾞ';
        }
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT B_勤怠実績確認F.企業CD, B_勤怠実績確認F.店舗CD, B_勤怠実績確認F.月度, B_勤怠実績確認F.確認日時, B_勤怠実績確認F.月度PA, B_勤怠実績確認F.確認日時PA';
        $sql .= '  FROM B_勤怠実績確認F WITH(NOLOCK)';
        $sql .= '  WHERE B_勤怠実績確認F.企業CD = :kigyoCode_1B) AS 店舗確認済旧店舗';
        $sql .= '  ON M_社員.企業CD = 店舗確認済旧店舗.企業CD';
        $sql .= '  AND M_社員.店舗CD = 店舗確認済旧店舗.店舗CD';
        $sql .= '  AND (CASE WHEN M_社員.社員区分 = 0 THEN 店舗確認済旧店舗.月度 ELSE 店舗確認済旧店舗.月度PA END) >= :nengetsu_5';
        $sql .= '  AND ((CASE WHEN M_社員.社員区分 = 0 THEN 店舗確認済旧店舗.確認日時 ELSE 店舗確認済旧店舗.確認日時PA END) IS NULL';
        $sql .= '  OR (CASE WHEN M_社員.社員区分 = 0 THEN 店舗確認済旧店舗.確認日時 ELSE 店舗確認済旧店舗.確認日時PA END) <> \'\')';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT B_勤怠実績確認F.企業CD, B_勤怠実績確認F.店舗CD, B_勤怠実績確認F.月度, B_勤怠実績確認F.確認日時, B_勤怠実績確認F.月度PA, B_勤怠実績確認F.確認日時PA';
        $sql .= '  FROM B_勤怠実績確認F WITH(NOLOCK)';
        $sql .= '  WHERE B_勤怠実績確認F.企業CD = :kigyoCode_1C) AS 店舗確認済新店舗';
        $sql .= '  ON M_社員.企業CD = 店舗確認済新店舗.企業CD';
        $sql .= '  AND M_社員.新店舗CD = 店舗確認済新店舗.店舗CD';
        $sql .= '  AND (CASE WHEN M_社員.社員区分 = 0 THEN 店舗確認済新店舗.月度 ELSE 店舗確認済新店舗.月度PA END) >= :nengetsu_6';
        $sql .= '  AND ((CASE WHEN M_社員.社員区分 = 0 THEN 店舗確認済新店舗.確認日時 ELSE 店舗確認済新店舗.確認日時PA END) IS NULL';
        $sql .= '  OR (CASE WHEN M_社員.社員区分 = 0 THEN 店舗確認済新店舗.確認日時 ELSE 店舗確認済新店舗.確認日時PA END) <> \'\')';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT VM_勤怠基本勤務区分設定2018.企業CD, VM_勤怠基本勤務区分設定2018.店舗CD, VM_勤怠基本勤務区分設定2018.区分, VM_勤怠基本勤務区分設定2018.種別';
        $sql .= '  FROM VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)';
        $sql .= '  WHERE VM_勤怠基本勤務区分設定2018.企業CD = :kigyoCode_1D) AS VM_勤怠基本勤務区分設定2018';
        $sql .= ' ON B_勤怠実績F.企業CD = VM_勤怠基本勤務区分設定2018.企業CD';
        $sql .= ' AND B_勤怠実績F.店舗CD = VM_勤怠基本勤務区分設定2018.店舗CD';
        $sql .= ' AND B_勤怠実績F.勤務区分 = VM_勤怠基本勤務区分設定2018.区分';
        $sql .= ' LEFT JOIN B_期間別有休残F WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = B_期間別有休残F.企業CD';
        $sql .= ' AND M_社員.社員CD = B_期間別有休残F.社員CD';
        $sql .= ' AND B_期間別有休残F.終了日 = \'9999/99/99\'';
        $sql .= ' LEFT JOIN TMP_日別店舗別単価時間設定 WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = TMP_日別店舗別単価時間設定.企業CD';
        $sql .= ' AND CASE WHEN M_社員.新店舗開始日 > Z_年月日.年月日 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = TMP_日別店舗別単価時間設定.店舗CD';
        $sql .= ' AND Z_年月日.年月日 = TMP_日別店舗別単価時間設定.年月日';
        $sql .= ' WHERE M_社員.企業CD = :kigyoCode_1E';
        $sql .= ' AND M_社員.社員CD = :employeeCode_5';
        $sql .= ' AND CONVERT(NVARCHAR, DATEADD(DAY, -1 * TMP_店舗別勤怠基本.入社前猶予期間, M_社員.入社年月日), 111)  <= :nengappiT_4';
        $sql .= ' AND (CASE WHEN M_社員.退社年月日 = \'9999/99/99\' THEN M_社員.退社年月日 ELSE CONVERT(NVARCHAR, DATEADD(DAY, TMP_店舗別勤怠基本.退社後猶予期間, M_社員.退社年月日), 111) END >= :nengappiF_4 OR M_社員.退社年月日 =\'\')';
        if ($criteria['fcmode'] === "1") {
            $sql .= ' AND M_店舗.FCｵｰﾅｰ企業CD = :fcOwnerKigyoCode_1';
        }
        if ($criteria['tenpoPkey'] !== "0" || $criteria['isTenpo'] === "1") {
            $sql .= ' AND ((CASE WHEN M_社員.新店舗開始日 <= Z_年月日.年月日 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END = :tenpoCode_3)';
            $sql .= ' OR (M_社員.応援区分 = 1 AND EXISTS';
            $sql .= ' (SELECT * FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_1F AND B_応援実績F.店舗CD = :tenpoCode_4 AND B_応援実績F.年月日 >= :nengappiF_5 AND B_応援実績F.年月日 <= :nengappiT_5 AND B_応援実績F.社員CD = :employeeCode_6))';
            if ($criteria['fcmode'] === "0") {
                $sql .= ' OR ((CASE WHEN M_社員.新店舗開始日 <= :nengappiT_6 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END) = :tenpoCode_5';
                $sql .= ' OR (CASE WHEN M_社員.新店舗開始日 > :nengappiF_6 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END) = :tenpoCode_6)';
            }
            $sql .= ' )';
        }
        if ($criteria['bushoPkey'] !== "0") {
            $sql .= ' AND ((CASE WHEN M_社員.新店舗開始日 <= Z_年月日.年月日 THEN M_社員.新部署CD ELSE M_社員.部署CD END = :bushoCode_1)';
            $sql .= ' OR (M_社員.応援区分 = 1 AND EXISTS';
            $sql .= ' (SELECT * FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_1G AND B_応援実績F.店舗CD = :tenpoCode_7 AND B_応援実績F.部署CD = :bushoCode_2 AND B_応援実績F.年月日 >= :nengappiF_7 AND B_応援実績F.年月日 <= :nengappiT_7 AND B_応援実績F.社員CD = :employeeCode_7))';
            if ($criteria['fcmode'] === "0") {
                $sql .= ' OR ((CASE WHEN M_社員.新店舗開始日 <= :nengappiT_8 THEN M_社員.新部署CD ELSE M_社員.部署CD END) = :bushoCode_3';
                $sql .= ' OR (CASE WHEN M_社員.新店舗開始日 > :nengappiF_8 THEN M_社員.部署CD ELSE M_社員.新部署CD END) = :bushoCode_4)';
            }
            $sql .= ' )';
        }
        if ($criteria['employeeKubun'] === self::EMPLOYEE_SHAIN) {
            $sql .= ' AND M_社員.社員区分 = 0';
        } elseif ($criteria['employeeKubun'] === self::EMPLOYEE_PA) {
            $sql .= ' AND M_社員.社員区分 <> 0';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_6', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_7', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_1B', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_1C', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_1D', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_1E', $criteria['kigyoCode']);
        $stmt->bindIntValue('employeeCode_1', $employeeCode);
        $stmt->bindIntValue('employeeCode_2', $employeeCode);
        $stmt->bindIntValue('employeeCode_3', $employeeCode);
        $stmt->bindIntValue('employeeCode_4', $employeeCode);
        $stmt->bindIntValue('employeeCode_5', $employeeCode);
        $stmt->bindStrValue('nengappiF_1', $criteria['nengappiF']);
        $stmt->bindStrValue('nengappiT_1', $criteria['nengappiT']);
        $stmt->bindStrValue('nengappiF_2', $criteria['nengappiF']);
        $stmt->bindStrValue('nengappiT_2', $criteria['nengappiT']);
        $stmt->bindStrValue('nengappiF_3', $criteria['nengappiF']);
        $stmt->bindStrValue('nengappiT_3', $criteria['nengappiT']);
        $stmt->bindStrValue('nengappiF_4', $criteria['nengappiF']);
        $stmt->bindStrValue('nengappiT_4', $criteria['nengappiT']);
        $stmt->bindStrValue('nengetsu_1', $criteria['targetYm']);
        $stmt->bindStrValue('nengetsu_2', $criteria['targetYm']);
        $stmt->bindStrValue('nengetsu_3', $criteria['targetYm']);
        $stmt->bindStrValue('nengetsu_4', $criteria['targetYm']);
        $stmt->bindStrValue('nengetsu_5', $criteria['targetYm']);
        $stmt->bindStrValue('nengetsu_6', $criteria['targetYm']);
        $stmt->bindStrValue('fcTenpoConfig_1', $employeeConfig['ＦＣ店舗設定']);
        if ($criteria['fcmode'] === "1") {
            $stmt->bindIntValue('fcOwnerKigyoCode_1', $aspitSession->workComCode());
        }
        if ($criteria['tenpoPkey'] !== "0") {
            $stmt->bindIntValue('kigyoCode_1F', $criteria['kigyoCode']);
            $stmt->bindIntValue('employeeCode_6', $employeeCode);
            $stmt->bindStrValue('nengappiF_5', $criteria['nengappiF']);
            $stmt->bindStrValue('nengappiT_5', $criteria['nengappiT']);
            $stmt->bindIntValue('tenpoCode_3', substr($criteria['tenpoPkey'], 8, 4));
            $stmt->bindIntValue('tenpoCode_4', substr($criteria['tenpoPkey'], 8, 4));
            if ($criteria['fcmode'] === "0") {
                $stmt->bindStrValue('nengappiF_6', $criteria['nengappiF']);
                $stmt->bindStrValue('nengappiT_6', $criteria['nengappiT']);
                $stmt->bindIntValue('tenpoCode_5', substr($criteria['tenpoPkey'], 8, 4));
                $stmt->bindIntValue('tenpoCode_6', substr($criteria['tenpoPkey'], 8, 4));
            }
        }
        if ($criteria['bushoPkey'] !== "0") {
            $stmt->bindIntValue('kigyoCode_1G', $criteria['kigyoCode']);
            $stmt->bindIntValue('employeeCode_7', $employeeCode);
            $stmt->bindStrValue('nengappiF_7', $criteria['nengappiF']);
            $stmt->bindStrValue('nengappiT_7', $criteria['nengappiT']);
            $stmt->bindIntValue('tenpoCode_7', substr($criteria['tenpoPkey'], 8, 4));
            $stmt->bindIntValue('bushoCode_1', $criteria['bushoPkey']);
            $stmt->bindIntValue('bushoCode_2', $criteria['bushoPkey']);
            if ($criteria['fcmode'] === "0") {
                $stmt->bindStrValue('nengappiF_8', $criteria['nengappiF']);
                $stmt->bindStrValue('nengappiT_8', $criteria['nengappiT']);
                $stmt->bindIntValue('bushoCode_3', $criteria['bushoPkey']);
                $stmt->bindIntValue('bushoCode_4', $criteria['bushoPkey']);
            }
        }
        if ($criteria['isTenpo'] === "1") {
            if ($employeeConfig['FCｵｰﾅｰ企業CD'] === "0" || $employeeConfig['ＦＣ店舗設定'] === "0") {
                $stmt->bindIntValue('kigyoCode_8', $criteria['kigyoCode']);
            } else {
                $stmt->bindIntValue('kigyoCode_8', $employeeConfig['FCｵｰﾅｰ企業CD']);
            }
            $stmt->bindIntValue('kigyoCode_9', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_1A', $criteria['kigyoCode']);
            $stmt->bindStrValue('today_1', $criteria['today']);
            $stmt->bindStrValue('today_2', $criteria['today']);
            $stmt->bindStrValue('today_3', $criteria['today']);
        } elseif ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindIntValue('kigyoCode_9', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_1A', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode_1', $aspitSession->workBrcCode());
            $stmt->bindIntValue('tenpoCode_2', $aspitSession->workBrcCode());
            $stmt->bindStrValue('today_2', $criteria['today']);
            $stmt->bindStrValue('today_3', $criteria['today']);
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]登録処理(検索条件：エラーデータ等)。
     *
     * @param array        $criteria        検索条件
     * @param KintaiMaster $kintaiBaseInfo  勤怠基本情報
     * @param string       $fcTenpoFlg      FC企業の設定参照の要否
     * @param array        $searchCondition 選択された検索条件の配列(日付跨ぎ、エラーデータ、打刻差異、打刻無、応援先部署不明エラーデータ)
     * @return int            登録データ件数
     * @throws AspitException DBエラー発生時
     */
    public function registerWorkForKintaiResultUpdateByErrorData(array $criteria, KintaiMaster $kintaiBaseInfo, string $fcTenpoFlg, array $searchCondition): int
    {
        $count = 0;
        $totalCount = 0;
        //自企業分のエラーデータを登録
        if ($fcTenpoFlg === "0" || $criteria['fcmode'] === "0") {
            // [WB_勤怠実績ﾃﾞｰﾀ更新F]登録
            $this->logger->debug('Tbf050Dao->insertWorkForKintaiResultUpdateByErrorData：[WB_勤怠実績ﾃﾞｰﾀ更新F]登録(自企業)');
            foreach ($searchCondition as $row) {
                $count += $this->insertWorkForKintaiResultUpdateByErrorData($criteria, $kintaiBaseInfo, $fcTenpoFlg, '0', $row);
            }
            if ($count > 0) {
                // [WB_勤怠実績ﾃﾞｰﾀ更新F]削除([M_社員]の無いレコードを削除)
                $this->logger->debug('Tbf050Dao->deleteWorkForKintaiResultUpdateByErrorData：[WB_勤怠実績ﾃﾞｰﾀ更新F]削除(自企業)');
                $count -= $this->deleteWorkForKintaiResultUpdateByErrorData($criteria['createDateTime']);
                // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新
                $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateByErrorData：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(自企業)');
                $this->updateWorkForKintaiResultUpdateByErrorData($criteria, $kintaiBaseInfo, '0');
            }
            $totalCount = $count;
        }
        //FC設定を参照する企業が存在する店舗のエラーデータを登録
        if ($fcTenpoFlg === "1") {
            // [WB_勤怠実績ﾃﾞｰﾀ更新F]登録
            $this->logger->debug('Tbf050Dao->insertWorkForKintaiResultUpdateByErrorData：[WB_勤怠実績ﾃﾞｰﾀ更新F]登録(FC)');
            foreach ($searchCondition as $row) {
                $count += $this->insertWorkForKintaiResultUpdateByErrorData($criteria, $kintaiBaseInfo, $fcTenpoFlg, '1', $row);
            }
            if ($count > 0) {
                // [WB_勤怠実績ﾃﾞｰﾀ更新F]削除([M_社員]の無いレコードを削除)
                $this->logger->debug('Tbf050Dao->deleteWorkForKintaiResultUpdateByErrorData：[WB_勤怠実績ﾃﾞｰﾀ更新F]削除(FC)');
                $count -= $this->deleteWorkForKintaiResultUpdateByErrorData($criteria['createDateTime']);
                // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新
                $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateByErrorData：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(FC)');
                $this->updateWorkForKintaiResultUpdateByErrorData($criteria, $kintaiBaseInfo, '1');
            }
            $totalCount += $count;
        }
        if ($totalCount > 0) {
            // [WB_勤怠実績ﾃﾞｰﾀ更新F]登録(応援データ)
            $this->logger->debug('Tbf050Dao->insertWorkForKintaiResultUpdateByOuen：[WB_勤怠実績ﾃﾞｰﾀ更新F]登録(応援データ)');
            $this->insertWorkForKintaiResultUpdateByOuen($criteria['createDateTime']);
        }
        return $totalCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]作成処理(検索条件：エラーデータ等)。
     * ※交通費の計算について：以下にも同様の実装あり。修正時は対応漏れに注意。
     *   ・(タイムレコーダー) BaseDakokuDao.php insertWorkKintaiDataUpdate_for_preCallKickExeKintai2Batch()
     *   ・(勤怠共通バッチ)   Kintai2Lib\ItemClasses\ItemShainSetting.vb GetTrafficCostCalculate()
     *
     * @param array        $criteria             検索条件
     *                                           [
     *                                           'tenpoPkey'       =>'店舗CD',
     *                                           'isTenpo'         =>'店舗ログインフラグ',
     *                                           'searchCondition' =>'検索条件',
     *                                           'fcmode'          =>'FCモード',
     *                                           'bushoPkey'       =>'部署CD',
     *                                           'createDateTime'  =>'作成日時',
     *                                           'kigyoCode'       =>'企業CD',
     *                                           'nengappiF'       =>'検索開始日(猶予期間込み)',
     *                                           'nengappiT'       =>'検索終了日(猶予期間込み)',
     *                                           ]
     * @param KintaiMaster $kintaiBaseInfo       勤怠基本情報
     *                                           [
     *                                           '月度ﾌﾗｸﾞ',
     *                                           '締日',
     *                                           '月度ﾌﾗｸﾞPA',
     *                                           '締日PA',
     *                                           '勤怠修正区分',
     *                                           'WEB修正区分',
     *                                           ]
     * @param string       $fcTenpoFlg           FC企業の設定参照の要否
     * @param string       $fcFlg                0:ログイン企業、1:FCオーナー企業
     * @param string       $searchCondition      検索条件(日付跨ぎ、エラーデータ、打刻差異、打刻無、応援先部署不明エラーデータ)
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertWorkForKintaiResultUpdateByErrorData(array $criteria, KintaiMaster $kintaiBaseInfo, string $fcTenpoFlg, string $fcFlg, string $searchCondition): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' INSERT INTO';
        $sql .= ' WB_勤怠実績ﾃﾞｰﾀ更新F';
        $sql .= ' (作成日時';
        $sql .= ' ,AspitID';
        $sql .= ' ,対象ﾌﾗｸﾞ';
        $sql .= ' ,応援ﾌﾗｸﾞ';
        $sql .= ' ,勤怠ﾁｪｯｸ区分';
        $sql .= ' ,企業CD';
        $sql .= ' ,FCｵｰﾅｰ企業CD';
        $sql .= ' ,ＦＣ店舗設定';
        $sql .= ' ,社員CD';
        $sql .= ' ,氏名';
        $sql .= ' ,社員区分';
        $sql .= ' ,年月日';
        $sql .= ' ,適用区分';
        $sql .= ' ,店舗CD';
        $sql .= ' ,部署CD';
        $sql .= ' ,業態CD';
        $sql .= ' ,勤務区分';
        $sql .= ' ,出勤ﾌﾗｸﾞ';
        $sql .= ' ,打刻出勤時間';
        $sql .= ' ,打刻退勤時間';
        $sql .= ' ,打刻休憩1開始時間';
        $sql .= ' ,打刻休憩1終了時間';
        $sql .= ' ,打刻休憩2開始時間';
        $sql .= ' ,打刻休憩2終了時間';
        $sql .= ' ,打刻休憩3開始時間';
        $sql .= ' ,打刻休憩3終了時間';
        $sql .= ' ,出勤時間';
        $sql .= ' ,退勤時間';
        $sql .= ' ,休憩1開始時間';
        $sql .= ' ,休憩1終了時間';
        $sql .= ' ,休憩2開始時間';
        $sql .= ' ,休憩2終了時間';
        $sql .= ' ,休憩3開始時間';
        $sql .= ' ,休憩3終了時間';
        $sql .= ' ,実労働時間';
        $sql .= ' ,単価1時間';
        $sql .= ' ,単価2時間';
        $sql .= ' ,単価3時間';
        $sql .= ' ,単価4時間';
        $sql .= ' ,休憩1時間';
        $sql .= ' ,休憩2時間';
        $sql .= ' ,休憩3時間';
        $sql .= ' ,ｶｳﾝﾄ1';
        $sql .= ' ,ｶｳﾝﾄ2';
        $sql .= ' ,ｶｳﾝﾄ3';
        $sql .= ' ,ｶｳﾝﾄ4';
        $sql .= ' ,ｶｳﾝﾄ5';
        $sql .= ' ,応援区分';
        $sql .= ' ,勤怠締集計';
        $sql .= ' ,勤怠締企業';
        $sql .= ' ,勤怠締店舗';
        $sql .= ' ,WEB修正区分';
        $sql .= ' ,出勤時間まるめ';
        $sql .= ' ,休憩時間まるめ';
        $sql .= ' ,日付切替時刻';
        $sql .= ' ,ｼﾌﾄ反映ﾌﾗｸﾞ';
        $sql .= ' ,退勤時間まるめ';
        $sql .= ' ,交通費区分';
        $sql .= ' ,社員交通費';
        $sql .= ' ,交通費加算区分';
        $sql .= ' ,部署管理単位';
        $sql .= ' ,時間表示方法';
        $sql .= ' ,打刻なしﾌﾗｸﾞ';
        $sql .= ' ,再計算対象ﾌﾗｸﾞ';
        $sql .= ' ,有休残日数';
        $sql .= ' ,所定内残業時間';
        $sql .= ' ,遅刻早退時間';
        $sql .= ' ,調整金額1';
        $sql .= ' ,調整金額2';
        $sql .= ' ,調整金額3';
        $sql .= ' ,備考';
        $sql .= ' ,表示用社員CD';
        $sql .= ' ,基本単価';
        $sql .= ' ,時間帯1単価';
        $sql .= ' ,時間帯2単価';
        $sql .= ' ,時間帯3単価';
        $sql .= ' ,時間帯4単価';
        $sql .= ' ,残業単価';
        $sql .= ' ,休出単価';
        $sql .= ' ,ﾏｽﾀ単価';
        $sql .= ' ,ﾏｽﾀ1単価';
        $sql .= ' ,ﾏｽﾀ2単価';
        $sql .= ' ,ﾏｽﾀ3単価';
        $sql .= ' ,ﾏｽﾀ4単価';
        $sql .= ' ,応援時間';
        $sql .= ' ,ﾕｰｻﾞID)';
        $sql .= ' SELECT';
        $sql .= ' :createDateTime_1 AS 作成日時';
        $sql .= ' ,:aspitId_1 AS AspitID';
        $sql .= ' ,0 AS 更新対象ﾌﾗｸﾞ';
        $sql .= ' ,0 AS 応援ﾌﾗｸﾞ';
        $sql .= ' ,TMP_店舗別勤怠基本.勤怠確認区分';
        $sql .= ' ,B_勤怠実績F.企業CD';
        $sql .= ' ,M_店舗.FCｵｰﾅｰ企業CD';
        $sql .= ' ,:fcTenpoConfig_1 AS FC店舗設定';
        $sql .= ' ,B_勤怠実績F.社員CD';
        $sql .= ' ,M_社員.氏名';
        $sql .= ' ,M_社員.社員区分';
        $sql .= ' ,B_勤怠実績F.年月日';
        $sql .= ' ,ISNULL(TMP_日別店舗別単価時間設定.適用区分, 0) AS 適用区分';
        $sql .= ' ,CASE WHEN M_社員.新店舗開始日 <= B_勤怠実績F.年月日 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END AS 店舗CD';
        $sql .= ' ,CASE WHEN M_社員.新店舗開始日 <= B_勤怠実績F.年月日 THEN M_社員.新部署CD ELSE M_社員.部署CD END AS 部署CD';
        $sql .= ' ,M_店舗.業態CD';
        $sql .= ' ,CASE WHEN B_勤怠実績F.勤務区分 IS NULL THEN 2 ELSE B_勤怠実績F.勤務区分 END AS 勤務区分';
        $sql .= ' ,CASE WHEN VM_勤怠基本勤務区分設定2018.企業CD IS NULL THEN 1 ELSE 0 END AS 出勤ﾌﾗｸﾞ';
        $sql .= ' ,ISNULL(B_勤怠実績F.打刻出勤時間, \'\') AS 打刻出勤時間';
        $sql .= ' ,B_勤怠実績F.打刻退勤時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩1開始時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩1終了時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩2開始時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩2終了時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩3開始時間';
        $sql .= ' ,B_勤怠実績F.打刻休憩3終了時間';
        $sql .= ' ,ISNULL(B_勤怠実績F.出勤時間, \'\') AS 出勤時間';
        $sql .= ' ,ISNULL(B_勤怠実績F.退勤時間, \'\') AS 退勤時間';
        $sql .= ' ,B_勤怠実績F.休憩1開始時間';
        $sql .= ' ,B_勤怠実績F.休憩1終了時間';
        $sql .= ' ,B_勤怠実績F.休憩2開始時間';
        $sql .= ' ,B_勤怠実績F.休憩2終了時間';
        $sql .= ' ,B_勤怠実績F.休憩3開始時間';
        $sql .= ' ,B_勤怠実績F.休憩3終了時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.実労働時間 IS NULL THEN 0 ELSE B_勤怠実績F.実労働時間 END AS 実労働時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.単価1時間 IS NULL THEN 0 ELSE B_勤怠実績F.単価1時間 END AS 単価1時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.単価2時間 IS NULL THEN 0 ELSE B_勤怠実績F.単価2時間 END AS 単価2時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.単価3時間 IS NULL THEN 0 ELSE B_勤怠実績F.単価3時間 END AS 単価3時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.単価4時間 IS NULL THEN 0 ELSE B_勤怠実績F.単価4時間 END AS 単価4時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩1時間 IS NULL THEN 0 ELSE B_勤怠実績F.休憩1時間 END AS 休憩1時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩2時間 IS NULL THEN 0 ELSE B_勤怠実績F.休憩2時間 END AS 休憩2時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩3時間 IS NULL THEN 0 ELSE B_勤怠実績F.休憩3時間 END AS 休憩3時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ1 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ1 END AS ｶｳﾝﾄ1';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ2 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ2 END AS ｶｳﾝﾄ2';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ3 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ3 END AS ｶｳﾝﾄ3';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ4 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ4 END AS ｶｳﾝﾄ4';
        $sql .= ' ,CASE WHEN B_勤怠実績F.ｶｳﾝﾄ5 IS NULL THEN 0 ELSE B_勤怠実績F.ｶｳﾝﾄ5 END AS ｶｳﾝﾄ5';
        $sql .= ' ,M_社員.応援区分';
        $sql .= ' ,0 AS 勤怠締集計';
        $sql .= ' ,0 AS 勤怠締企業';
        $sql .= ' ,0 AS 勤怠締店舗';
        if ($criteria['isTenpo'] === "1") {
            $sql .= ' ,TMP_店舗別勤怠基本.WEB修正区分';
        } else {
            $sql .= ' ,0 AS WEB修正区分';
        }
        $sql .= ' ,TMP_店舗別勤怠基本.出勤時間まるめ分';
        $sql .= ' ,TMP_店舗別勤怠基本.休憩時間まるめ分';
        $sql .= ' ,TMP_店舗別勤怠基本.日付切替時刻';
        $sql .= ' ,TMP_店舗別勤怠基本.ｼﾌﾄ反映ﾌﾗｸﾞ';
        $sql .= ' ,TMP_店舗別勤怠基本.退勤時間まるめ分';
        $sql .= ' ,M_社員.交通費区分';
        $sql .= ' ,CASE WHEN M_社員.交通費適用区分 = 2';
        $sql .= '  THEN CEILING((CASE WHEN TMP_店舗別勤怠基本.ﾏｲｶｰ交通費単価切替日 > B_勤怠実績F.年月日 THEN TMP_店舗別勤怠基本.ﾘｯﾀｰ旧単価 ELSE TMP_店舗別勤怠基本.ﾘｯﾀｰ新単価 END) * M_社員.通勤距離 / (CASE WHEN TMP_店舗別勤怠基本.走行距離 = 0 THEN 1 ELSE TMP_店舗別勤怠基本.走行距離 END))';
        $sql .= '  ELSE (CASE WHEN M_社員.新交通費開始日 > B_勤怠実績F.年月日 THEN M_社員.交通費 ELSE M_社員.新交通費 END)';
        $sql .= '  END AS 社員交通費';
        $sql .= ' ,TMP_店舗別勤怠基本.交通費加算区分';
        $sql .= ' ,TMP_店舗別勤怠基本.部署管理単位';
        $sql .= ' ,TMP_店舗別勤怠基本.時間表示方法';
        $sql .= ' ,B_勤怠実績F.打刻なしﾌﾗｸﾞ';
        $sql .= ' ,1 AS 再計算対象ﾌﾗｸﾞ';
        $sql .= ' ,ISNULL(B_期間別有休残F.現在有休残日数, 0) AS 有休残日数';
        $sql .= ' ,B_勤怠実績F.所定内残業時間';
        $sql .= ' ,B_勤怠実績F.遅刻早退時間';
        $sql .= ' ,B_勤怠実績F.調整金額1';
        $sql .= ' ,B_勤怠実績F.調整金額2';
        $sql .= ' ,B_勤怠実績F.調整金額3';
        $sql .= ' ,B_勤怠実績F.備考';
        $sql .= ' ,M_社員.表示用社員CD';
        $sql .= ' ,B_勤怠実績F.基本単価';
        $sql .= ' ,B_勤怠実績F.時間帯1単価';
        $sql .= ' ,B_勤怠実績F.時間帯2単価';
        $sql .= ' ,B_勤怠実績F.時間帯3単価';
        $sql .= ' ,B_勤怠実績F.時間帯4単価';
        $sql .= ' ,B_勤怠実績F.残業単価';
        $sql .= ' ,B_勤怠実績F.休出単価';
        $sql .= ' ,B_勤怠実績F.ﾏｽﾀ単価';
        $sql .= ' ,B_勤怠実績F.ﾏｽﾀ1単価';
        $sql .= ' ,B_勤怠実績F.ﾏｽﾀ2単価';
        $sql .= ' ,B_勤怠実績F.ﾏｽﾀ3単価';
        $sql .= ' ,B_勤怠実績F.ﾏｽﾀ4単価';
        $sql .= ' ,ISNULL(応援実績F.応援時間合計, 0) AS 応援時間';
        $sql .= ' ,:userId_1 AS ﾕｰｻﾞID';
        $sql .= ' FROM B_勤怠実績F WITH(NOLOCK)';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   B_応援実績F.企業CD';
        $sql .= '  ,B_応援実績F.社員CD';
        $sql .= '  ,B_応援実績F.年月日';
        $sql .= '  ,SUM(B_応援実績F.実労働時間) AS 応援時間合計';
        $sql .= '  FROM B_応援実績F WITH(NOLOCK)';
        $sql .= '  GROUP BY B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日) AS 応援実績F';
        $sql .= ' ON B_勤怠実績F.企業CD = 応援実績F.企業CD';
        $sql .= ' AND B_勤怠実績F.社員CD = 応援実績F.社員CD';
        $sql .= ' AND B_勤怠実績F.年月日 = 応援実績F.年月日';
        $sql .= ' LEFT JOIN M_社員 WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = B_勤怠実績F.企業CD';
        $sql .= ' AND M_社員.社員CD = B_勤怠実績F.社員CD';
        if ($criteria['tenpoPkey'] !== "0" || $criteria['isTenpo'] === "1") {
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日';
            $sql .= '  FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_1';
            $sql .= '  AND B_応援実績F.店舗CD = :tenpoCode_1';
            $sql .= '  GROUP BY B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日) AS 自店舗応援実績F';
            $sql .= ' ON B_勤怠実績F.企業CD = 自店舗応援実績F.企業CD';
            $sql .= ' AND B_勤怠実績F.社員CD = 自店舗応援実績F.社員CD';
            $sql .= ' AND B_勤怠実績F.年月日 = 自店舗応援実績F.年月日';
        }
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT M_店舗.企業CD, M_店舗.店舗CD, M_店舗.業態CD, M_店舗.FCｵｰﾅｰ企業CD';
        $sql .= '  FROM M_店舗 WITH(NOLOCK)';
        $sql .= '  WHERE M_店舗.企業CD = :kigyoCode_2) AS M_店舗';
        $sql .= ' ON M_社員.企業CD = M_店舗.企業CD';
        $sql .= ' AND (CASE WHEN M_社員.新店舗開始日 <= B_勤怠実績F.年月日 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END) = M_店舗.店舗CD';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT B_勤怠実績締F.企業CD, B_勤怠実績締F.店舗CD, B_勤怠実績締F.締年月度, B_勤怠実績締F.締年月度PA';
        $sql .= '  FROM B_勤怠実績締F WITH(NOLOCK)';
        $sql .= '  WHERE B_勤怠実績締F.企業CD = :kigyoCode_3';
        $sql .= ' ) AS 勤怠締店舗CHK';
        $sql .= ' ON M_社員.企業CD = 勤怠締店舗CHK.企業CD';
        $sql .= ' AND (CASE WHEN M_社員.新店舗開始日 <= B_勤怠実績F.年月日 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END) = 勤怠締店舗CHK.店舗CD';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT B_勤怠実績締集計F.企業CD, B_勤怠実績締集計F.社員CD, MAX(B_勤怠実績締集計F.年月) AS 締年月';
        $sql .= '  FROM B_勤怠実績締集計F WITH(NOLOCK)';
        $sql .= '  WHERE B_勤怠実績締集計F.企業CD = :kigyoCode_4';
        $sql .= '  GROUP BY B_勤怠実績締集計F.社員CD, B_勤怠実績締集計F.企業CD) AS 勤怠締集計CHK';
        $sql .= ' ON M_社員.企業CD = 勤怠締集計CHK.企業CD';
        $sql .= ' AND M_社員.社員CD = 勤怠締集計CHK.社員CD';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT VM_勤怠基本勤務区分設定2018.企業CD, VM_勤怠基本勤務区分設定2018.店舗CD, VM_勤怠基本勤務区分設定2018.区分';
        $sql .= '  FROM VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)';
        $sql .= '  WHERE VM_勤怠基本勤務区分設定2018.企業CD = :kigyoCode_5';
        $sql .= '  AND VM_勤怠基本勤務区分設定2018.種別 = 0) AS VM_勤怠基本勤務区分設定2018';
        $sql .= ' ON B_勤怠実績F.企業CD = VM_勤怠基本勤務区分設定2018.企業CD';
        $sql .= ' AND B_勤怠実績F.店舗CD = VM_勤怠基本勤務区分設定2018.店舗CD';
        $sql .= ' AND B_勤怠実績F.勤務区分 = VM_勤怠基本勤務区分設定2018.区分';
        if ($searchCondition === self::SEARCH_DATE_PERIOD_UNKNOWN_ERROR_DATA) {
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT';
            $sql .= '   B_応援実績F.企業CD';
            $sql .= '  ,B_応援実績F.社員CD';
            $sql .= '  ,B_応援実績F.年月日';
            $sql .= '  ,MAX(CASE WHEN TMP_店舗別勤怠基本.部署管理単位 = 1 THEN';
            $sql .= '        CASE WHEN M_店舗部署設定.部署表示順 IS NULL THEN 1 ELSE 0 END';
            $sql .= '       ELSE 0 END) AS 応援先部署不明区分';
            $sql .= '  FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  LEFT JOIN M_店舗部署設定 WITH(NOLOCK)';
            $sql .= '  ON B_応援実績F.企業CD = M_店舗部署設定.企業CD';
            $sql .= '  AND B_応援実績F.店舗CD = M_店舗部署設定.店舗CD';
            $sql .= '  AND B_応援実績F.部署CD = M_店舗部署設定.部署CD';
            $sql .= '  LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
            $sql .= '  ON B_応援実績F.企業CD = TMP_店舗別勤怠基本.企業CD';
            $sql .= '  AND B_応援実績F.店舗CD = TMP_店舗別勤怠基本.店舗CD';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_6';
            $sql .= '  GROUP BY B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日) AS 店舗部署設定';
            $sql .= ' ON B_勤怠実績F.企業CD = 店舗部署設定.企業CD';
            $sql .= ' AND B_勤怠実績F.社員CD = 店舗部署設定.社員CD';
            $sql .= ' AND B_勤怠実績F.年月日 = 店舗部署設定.年月日';
        }
        $sql .= ' LEFT JOIN B_期間別有休残F WITH(NOLOCK)';
        $sql .= ' ON B_勤怠実績F.企業CD = B_期間別有休残F.企業CD';
        $sql .= ' AND B_勤怠実績F.社員CD = B_期間別有休残F.社員CD';
        $sql .= ' AND B_期間別有休残F.終了日 = \'9999/99/99\'';
        $sql .= ' LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON B_勤怠実績F.企業CD = TMP_店舗別勤怠基本.企業CD';
        $sql .= ' AND B_勤怠実績F.店舗CD = TMP_店舗別勤怠基本.店舗CD';
        $sql .= ' LEFT JOIN TMP_日別店舗別単価時間設定 WITH(NOLOCK)';
        $sql .= ' ON B_勤怠実績F.企業CD = TMP_日別店舗別単価時間設定.企業CD';
        $sql .= ' AND B_勤怠実績F.店舗CD = TMP_日別店舗別単価時間設定.店舗CD';
        $sql .= ' AND B_勤怠実績F.年月日 = TMP_日別店舗別単価時間設定.年月日';
        $sql .= ' WHERE B_勤怠実績F.企業CD = :kigyoCode_7';
        $sql .= ' AND B_勤怠実績F.年月日 >= :nengappiF_1';
        $sql .= ' AND B_勤怠実績F.年月日 <= :nengappiT_1';
        $sql .= ' AND M_社員.入社年月日 <= CONVERT(NVARCHAR, DATEADD(day, TMP_店舗別勤怠基本.入社前猶予期間, B_勤怠実績F.年月日), 111)';
        $sql .= ' AND (M_社員.退社年月日 >= CONVERT(NVARCHAR, DATEADD(day, -1 * TMP_店舗別勤怠基本.退社後猶予期間, B_勤怠実績F.年月日), 111) OR M_社員.退社年月日 = \'\')';
        $sql .= ' AND NOT EXISTS';
        $sql .= ' (SELECT * FROM WB_勤怠実績ﾃﾞｰﾀ更新F';
        $sql .= '  WHERE 作成日時 = :createDateTime_2';
        $sql .= '  AND AspitID = :aspitId_2';
        $sql .= '  AND 応援ﾌﾗｸﾞ = 0';
        $sql .= '  AND 企業CD = B_勤怠実績F.企業CD';
        $sql .= '  AND 社員CD = B_勤怠実績F.社員CD';
        $sql .= '  AND 年月日 = B_勤怠実績F.年月日';
        $sql .= '  AND 出勤時間 = B_勤怠実績F.出勤時間';
        $sql .= '  AND 退勤時間 = B_勤怠実績F.退勤時間)';
        //ジーログイン時
        if ($criteria['fcmode'] === "1") {
            $sql .= ' AND M_店舗.FCｵｰﾅｰ企業CD = :logonKigyoCode_1';
        }
        //FC企業の設定参照が必要で、自企業のデータ登録時
        if ($fcTenpoFlg === "1" && $fcFlg === "0") {
            $sql .= ' AND ((M_店舗.FCｵｰﾅｰ企業CD > 0 AND TMP_店舗別勤怠基本.FC企業CD = 0) OR M_店舗.FCｵｰﾅｰ企業CD = 0)';
        }
        //FC企業の設定参照が必要で、FCオーナー企業のデータ登録時
        if ($fcTenpoFlg === "1" && $fcFlg === "1") {
            $sql .= ' AND CASE WHEN TMP_店舗別勤怠基本.FC企業CD <> 0 THEN TMP_店舗別勤怠基本.FC企業CD ELSE M_店舗.FCｵｰﾅｰ企業CD END = M_店舗.FCｵｰﾅｰ企業CD';
        }
        if ($criteria['tenpoPkey'] !== "0" || $criteria['isTenpo'] === "1") {
            $sql .= ' AND ((B_勤怠実績F.店舗CD = :tenpoCode_2';
            $sql .= ' OR (M_社員.応援区分 = 1 AND 自店舗応援実績F.企業CD IS NOT NULL))';
            if ($criteria['bushoPkey'] !== "0") {
                $sql .= ' AND B_勤怠実績F.部署CD = :bushoCode_1';
            }
            $sql .= ' )';
        }
        $sql .= ' AND (CASE WHEN M_社員.社員区分 = 0';
        $sql .= '           THEN CASE WHEN 勤怠締店舗CHK.締年月度 IS NULL OR 勤怠締店舗CHK.締年月度 = \'\'';
        $sql .= '                     THEN \'1999/01\'';
        $sql .= '                     ELSE CASE WHEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ = 0 AND TMP_店舗別勤怠基本.締日 <> 99';
        $sql .= '                               THEN LEFT(CONVERT(CHAR, DATEADD(m, +1, 勤怠締店舗CHK.締年月度 + \'/01\'), 111), 7) ';
        $sql .= '                               ELSE 勤怠締店舗CHK.締年月度 ';
        $sql .= '                           END ';
        $sql .= '                 END ';
        $sql .= '           ELSE CASE WHEN 勤怠締店舗CHK.締年月度PA IS NULL OR 勤怠締店舗CHK.締年月度PA = \'\'';
        $sql .= '                     THEN \'1999/01\'';
        $sql .= '                     ELSE CASE WHEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA = 0 AND TMP_店舗別勤怠基本.締日PA <> 99';
        $sql .= '                               THEN LEFT(CONVERT(CHAR, DATEADD(m, +1, 勤怠締店舗CHK.締年月度PA + \'/01\'), 111), 7) ';
        $sql .= '                               ELSE 勤怠締店舗CHK.締年月度PA ';
        $sql .= '                           END ';
        $sql .= '                 END ';
        $sql .= '       END ';
        $sql .= '       + \'/\' + ';
        $sql .= '      CASE WHEN M_社員.社員区分 = 0 THEN Format(TMP_店舗別勤怠基本.締日, \'00\') ELSE Format(TMP_店舗別勤怠基本.締日PA, \'00\') END';
        $sql .= '     ) < B_勤怠実績F.年月日';
        $sql .= ' AND (CASE WHEN 勤怠締集計CHK.締年月 IS NULL';
        $sql .= '           THEN \'1999/01\'';
        $sql .= '           ELSE CASE WHEN M_社員.社員区分 = 0';
        $sql .= '                     THEN CASE WHEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ = 0 AND TMP_店舗別勤怠基本.締日 <> 99';
        $sql .= '                               THEN LEFT(CONVERT(CHAR, DATEADD(m, +1, 勤怠締集計CHK.締年月 + \'/01\'), 111), 7)';
        $sql .= '                               ELSE 勤怠締集計CHK.締年月';
        $sql .= '                           END ';
        $sql .= '                     ELSE CASE WHEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA = 0 AND TMP_店舗別勤怠基本.締日PA <> 99';
        $sql .= '                               THEN LEFT(CONVERT(CHAR, DATEADD(m, +1, 勤怠締集計CHK.締年月 + \'/01\'), 111), 7)';
        $sql .= '                               ELSE 勤怠締集計CHK.締年月';
        $sql .= '                           END ';
        $sql .= '                 END ';
        $sql .= '       END ';
        $sql .= '       + \'/\' + ';
        $sql .= '      CASE WHEN M_社員.社員区分 = 0 THEN Format(TMP_店舗別勤怠基本.締日, \'00\') ELSE Format(TMP_店舗別勤怠基本.締日PA, \'00\') END';
        $sql .= '     ) < B_勤怠実績F.年月日';
        //日付跨ぎ
        if ($searchCondition === self::SEARCH_DATE_PERIOD_OVERNIGHT) {
            $sql .= ' AND B_勤怠実績F.実労働時間 > 0';
            $sql .= ' AND ((B_勤怠実績F.出勤時間 = B_勤怠実績F.退勤時間)';
            $sql .= ' OR (B_勤怠実績F.出勤時間 > B_勤怠実績F.退勤時間 AND (B_勤怠実績F.出勤時間 < TMP_店舗別勤怠基本.日付切替時刻 OR B_勤怠実績F.退勤時間 > TMP_店舗別勤怠基本.日付切替時刻))';
            $sql .= ' OR (B_勤怠実績F.出勤時間 < B_勤怠実績F.退勤時間 AND B_勤怠実績F.出勤時間 < TMP_店舗別勤怠基本.日付切替時刻 AND B_勤怠実績F.退勤時間 > TMP_店舗別勤怠基本.日付切替時刻))';
        }
        //エラーデータ
        if ($searchCondition === self::SEARCH_DATE_PERIOD_ERROR_DATA) {
            $sql .= ' AND B_勤怠実績F.実労働時間 <= 0';
            $sql .= ' AND VM_勤怠基本勤務区分設定2018.企業CD IS NOT NULL';
        }
        //応援先部署不明エラーデータ
        if ($searchCondition === self::SEARCH_DATE_PERIOD_UNKNOWN_ERROR_DATA) {
            $sql .= ' AND ISNULL(店舗部署設定.応援先部署不明区分, 0) = 1';
        }
        //打刻差異
        if ($searchCondition === self::SEARCH_DATE_PERIOD_DAKOKU_DIFFERENCE) {
            $sql .= ' AND B_勤怠実績F.修正ﾌﾗｸﾞ = 1';
        }
        //打刻なし
        if ($searchCondition === self::SEARCH_DATE_PERIOD_DAKOKU_NOTHING) {
            $sql .= ' AND B_勤怠実績F.打刻なしﾌﾗｸﾞ = 1';
        }
        if ($criteria['isTenpo'] === "1" && $kintaiBaseInfo->getByColName('勤怠修正区分') === "1") {
            $sql .= ' AND M_社員.社員区分 > 0';
        }
        if ($criteria['employeeKubun'] === self::EMPLOYEE_SHAIN) {
            $sql .= ' AND M_社員.社員区分 = 0';
        } elseif ($criteria['employeeKubun'] === self::EMPLOYEE_PA) {
            $sql .= ' AND M_社員.社員区分 <> 0';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $criteria['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_7', $criteria['kigyoCode']);
        if ($fcFlg === "0") {
            $stmt->bindIntValue('fcTenpoConfig_1', 0);
        } else {
            $stmt->bindIntValue('fcTenpoConfig_1', 1);
        }
        if ($criteria['tenpoPkey'] !== "0" || $criteria['isTenpo'] === "1") {
            $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode_1', substr($criteria['tenpoPkey'], 8, 4));
            $stmt->bindIntValue('tenpoCode_2', substr($criteria['tenpoPkey'], 8, 4));
            if ($criteria['bushoPkey'] !== "0") {
                $stmt->bindIntValue('bushoCode_1', $criteria['bushoPkey']);
            }
        }
        if ($criteria['fcmode'] === "1") {
            $stmt->bindIntValue('logonKigyoCode_1', $aspitSession->workComCode());
        }
        $stmt->bindStrValue('nengappiF_1', $criteria['nengappiF']);
        $stmt->bindStrValue('nengappiT_1', $criteria['nengappiT']);
        //応援先部署不明エラーデータ
        if ($searchCondition === self::SEARCH_DATE_PERIOD_UNKNOWN_ERROR_DATA) {
            $stmt->bindIntValue('kigyoCode_6', $criteria['kigyoCode']);
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード削除処理(検索条件：エラーデータ等)。
     *
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteWorkForKintaiResultUpdateByErrorData(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F]
 WHERE [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時] = :createDateTime
 AND [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F].[AspitID] = :aspitId
 AND [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F].[氏名] IS NULL
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(検索条件：エラーデータ等)。
     *
     * @param array        $criteria         検索条件
     *                                       [
     *                                       'kigyoCode'      =>'企業CD',
     *                                       'createDateTime' =>'作成日時',
     *                                       ]
     * @param KintaiMaster $kintaiBaseInfo   勤怠基本情報
     *                                       [
     *                                       '月度ﾌﾗｸﾞ',
     *                                       '締日',
     *                                       '月度ﾌﾗｸﾞPA',
     *                                       '締日PA',
     *                                       '日付切替時刻',
     *                                       'FC企業CD',
     *                                       ]
     * @param string       $fcFlg            0:ログイン企業、1:FCオーナー企業
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateByErrorData(array $criteria, KintaiMaster $kintaiBaseInfo, string $fcFlg): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET';
        $sql .= '  確認ﾌﾗｸﾞ = TMP.確認ﾌﾗｸﾞ';
        $sql .= ' ,応援ﾃﾞｰﾀﾌﾗｸﾞ = TMP.応援ﾃﾞｰﾀﾌﾗｸﾞ';
        $sql .= ' ,勤怠ｺﾝﾄﾛｰﾙ企業 = TMP.勤怠ｺﾝﾄﾛｰﾙ企業';
        $sql .= ' ,勤怠ｺﾝﾄﾛｰﾙ店舗 = TMP.勤怠ｺﾝﾄﾛｰﾙ店舗';
        $sql .= ' ,店舗確認済 = TMP.店舗確認済';
        $sql .= ' ,打刻差異 = TMP.打刻差異';
        $sql .= ' ,出勤時間打刻差異 = TMP.出勤時間打刻差異';
        $sql .= ' ,退勤時間打刻差異 = TMP.退勤時間打刻差異';
        $sql .= ' ,休憩1開始時間打刻差異 = TMP.休憩1開始時間打刻差異';
        $sql .= ' ,休憩1終了時間打刻差異 = TMP.休憩1終了時間打刻差異';
        $sql .= ' ,休憩2開始時間打刻差異 = TMP.休憩2開始時間打刻差異';
        $sql .= ' ,休憩2終了時間打刻差異 = TMP.休憩2終了時間打刻差異';
        $sql .= ' ,休憩3開始時間打刻差異 = TMP.休憩3開始時間打刻差異';
        $sql .= ' ,休憩3終了時間打刻差異 = TMP.休憩3終了時間打刻差異';
        $sql .= ' ,自店交通費 = TMP.自店交通費';
        $sql .= ' ,交通費変更ﾌﾗｸﾞ = TMP.交通費変更ﾌﾗｸﾞ';
        $sql .= ' ,修正ﾌﾗｸﾞ = TMP.修正ﾌﾗｸﾞ';
        $sql .= ' FROM (';
        $sql .= ' SELECT';
        $sql .= '  WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.出勤時間';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.退勤時間';
        $sql .= ' ,CASE WHEN B_勤怠実績F.確認ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.確認ﾌﾗｸﾞ END AS 確認ﾌﾗｸﾞ';
        $sql .= ' ,CASE WHEN B_応援実績F.企業CD IS NOT NULL THEN 1 ELSE 0 END AS 応援ﾃﾞｰﾀﾌﾗｸﾞ';
        if ($criteria['isTenpo'] === "1") {
            $sql .= ' ,CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ企業.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ企業.区分 = 0 OR WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 > 勤怠ｺﾝﾄﾛｰﾙ企業.日付 THEN 1 ELSE 2 END AS 勤怠ｺﾝﾄﾛｰﾙ企業';
            $sql .= ' ,CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗.区分 = 0 OR WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 > 勤怠ｺﾝﾄﾛｰﾙ店舗.日付 THEN 1 ELSE 2 END AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
        } elseif ($aspitSession->workUserType() === UserType::HONBU) {
            $sql .= ' ,0 AS 勤怠ｺﾝﾄﾛｰﾙ企業';
            $sql .= ' ,CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗.企業CD IS NULL THEN 0 WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗.区分 = 0 OR WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 > 勤怠ｺﾝﾄﾛｰﾙ店舗.日付 THEN 1 ELSE 2 END AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
        } else {
            $sql .= ' ,0 AS 勤怠ｺﾝﾄﾛｰﾙ企業';
            $sql .= ' ,0 AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
        }
        $sql .= ' ,CASE WHEN 店舗確認済.企業CD IS NULL THEN 0 ELSE 1 END AS 店舗確認済';
        $sql .= ' ,CASE WHEN B_勤怠実績F.修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.修正ﾌﾗｸﾞ END AS 打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.出勤時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.出勤時間修正ﾌﾗｸﾞ END AS 出勤時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.退勤時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.退勤時間修正ﾌﾗｸﾞ END AS 退勤時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩1開始時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩1開始時間修正ﾌﾗｸﾞ END AS 休憩1開始時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩1終了時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩1終了時間修正ﾌﾗｸﾞ END AS 休憩1終了時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩2開始時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩2開始時間修正ﾌﾗｸﾞ END AS 休憩2開始時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩2終了時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩2終了時間修正ﾌﾗｸﾞ END AS 休憩2終了時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩3開始時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩3開始時間修正ﾌﾗｸﾞ END AS 休憩3開始時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.休憩3終了時間修正ﾌﾗｸﾞ IS NULL THEN 0 ELSE B_勤怠実績F.休憩3終了時間修正ﾌﾗｸﾞ END AS 休憩3終了時間打刻差異';
        $sql .= ' ,CASE WHEN B_勤怠実績F.交通費 IS NULL THEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費 ELSE';
        $sql .= '   CASE WHEN B_勤怠実績F.交通費 = 0 AND ISNULL(B_勤怠実績F.交通費変更ﾌﾗｸﾞ, 0) = 0 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費 ELSE B_勤怠実績F.交通費 END';
        $sql .= '  END AS 自店交通費';
        $sql .= ' ,ISNULL(B_勤怠実績F.交通費変更ﾌﾗｸﾞ, 0) AS 交通費変更ﾌﾗｸﾞ';
        $sql .= ' ,ISNULL(B_勤怠実績F.修正ﾌﾗｸﾞ, 0) AS 修正ﾌﾗｸﾞ';
        $sql .= ' FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= ' LEFT JOIN B_勤怠実績F WITH(NOLOCK)';
        $sql .= ' ON B_勤怠実績F.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= ' AND B_勤怠実績F.社員CD = WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= ' AND B_勤怠実績F.年月日 = WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日';
        $sql .= '  FROM B_応援実績F WITH(NOLOCK)';
        $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_1';
        $sql .= '  GROUP BY B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日) AS B_応援実績F';
        $sql .= ' ON B_応援実績F.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= ' AND B_応援実績F.社員CD = WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= ' AND B_応援実績F.年月日 = WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        if ($criteria['isTenpo'] === "1") {
            if ($fcFlg === "0") {
                $sql .= ' LEFT JOIN';
                $sql .= ' (SELECT';
                $sql .= '   M_勤怠ｺﾝﾄﾛｰﾙ.企業CD';
                $sql .= '  ,M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ';
                $sql .= '  ,M_勤怠ｺﾝﾄﾛｰﾙ.区分';
                $sql .= '  ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(D, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_1) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END 日付';
                $sql .= '  FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
                $sql .= '  WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_2';
                $sql .= '  AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD = 0) AS 勤怠ｺﾝﾄﾛｰﾙ企業';
                $sql .= ' ON 勤怠ｺﾝﾄﾛｰﾙ企業.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
                $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ企業.PA識別ﾌﾗｸﾞ = (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 0 ELSE 1 END)';
            } else {
                $sql .= ' LEFT JOIN';
                $sql .= ' (SELECT';
                $sql .= '   M_勤怠ｺﾝﾄﾛｰﾙ.企業CD';
                $sql .= '  ,M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ';
                $sql .= '  ,M_勤怠ｺﾝﾄﾛｰﾙ.区分';
                $sql .= '  ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(D, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_1) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END 日付';
                $sql .= '  FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
                $sql .= '  WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_3';
                $sql .= '  AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD = 0) AS 勤怠ｺﾝﾄﾛｰﾙ企業';
                $sql .= ' ON 勤怠ｺﾝﾄﾛｰﾙ企業.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.FCｵｰﾅｰ企業CD';
                $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ企業.PA識別ﾌﾗｸﾞ = (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 0 ELSE 1 END)';
            }
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT';
            $sql .= '   M_勤怠ｺﾝﾄﾛｰﾙ.企業CD';
            $sql .= '  ,M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD';
            $sql .= '  ,M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ';
            $sql .= '  ,M_勤怠ｺﾝﾄﾛｰﾙ.区分';
            $sql .= '  ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(D, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_2) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END 日付';
            $sql .= '  FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
            $sql .= '  WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_4';
            $sql .= '  AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD <> 0) AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
            $sql .= ' ON 勤怠ｺﾝﾄﾛｰﾙ店舗.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
            $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ店舗.店舗CD = WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
            $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ店舗.PA識別ﾌﾗｸﾞ = (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 0 ELSE 1 END)';
        } elseif ($aspitSession->workUserType() === UserType::HONBU) {
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT';
            $sql .= '   M_勤怠ｺﾝﾄﾛｰﾙ.企業CD';
            $sql .= '  ,M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD';
            $sql .= '  ,M_勤怠ｺﾝﾄﾛｰﾙ.PA識別ﾌﾗｸﾞ';
            $sql .= '  ,M_勤怠ｺﾝﾄﾛｰﾙ.区分';
            $sql .= '  ,CASE WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 1 THEN DATEADD(D, M_勤怠ｺﾝﾄﾛｰﾙ.日数 * -1, :today_2) WHEN M_勤怠ｺﾝﾄﾛｰﾙ.区分 = 2 THEN M_勤怠ｺﾝﾄﾛｰﾙ.日付 END 日付';
            $sql .= '  FROM M_勤怠ｺﾝﾄﾛｰﾙ WITH(NOLOCK)';
            $sql .= '  WHERE M_勤怠ｺﾝﾄﾛｰﾙ.企業CD = :kigyoCode_4';
            $sql .= '  AND M_勤怠ｺﾝﾄﾛｰﾙ.店舗CD = :tenpoCode_1) AS 勤怠ｺﾝﾄﾛｰﾙ店舗';
            $sql .= ' ON 勤怠ｺﾝﾄﾛｰﾙ店舗.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
            $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ店舗.店舗CD = WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
            $sql .= ' AND 勤怠ｺﾝﾄﾛｰﾙ店舗.PA識別ﾌﾗｸﾞ = (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 0 ELSE 1 END)';
        }
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   B_勤怠実績確認F.企業CD';
        $sql .= '  ,B_勤怠実績確認F.店舗CD';
        $sql .= '  ,B_勤怠実績確認F.確認日時';
        $sql .= '  ,(CASE WHEN B_勤怠実績確認F.月度 IS NULL OR B_勤怠実績確認F.月度 = \'\'';
        $sql .= '         THEN \'1999/01\'';
        $sql .= '         ELSE CASE WHEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ = 0 AND TMP_店舗別勤怠基本.締日 <> 99';
        $sql .= '                   THEN LEFT(CONVERT(CHAR, DATEADD(M, +1, B_勤怠実績確認F.月度 + \'/01\'), 111), 7)';
        $sql .= '                   ELSE B_勤怠実績確認F.月度';
        $sql .= '               END ';
        $sql .= '     END ) + \'/\' + Format(TMP_店舗別勤怠基本.締日, \'00\') AS 確認用年月日';
        $sql .= '  ,B_勤怠実績確認F.確認日時PA';
        $sql .= '  ,(CASE WHEN B_勤怠実績確認F.月度PA IS NULL OR B_勤怠実績確認F.月度PA = \'\'';
        $sql .= '         THEN \'1999/01\'';
        $sql .= '         ELSE CASE WHEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA = 0 AND TMP_店舗別勤怠基本.締日PA <> 99';
        $sql .= '                   THEN LEFT(CONVERT(CHAR, DATEADD(M, +1, B_勤怠実績確認F.月度PA + \'/01\'), 111), 7)';
        $sql .= '                   ELSE B_勤怠実績確認F.月度PA';
        $sql .= '               END ';
        $sql .= '     END ) + \'/\' + Format(TMP_店舗別勤怠基本.締日PA, \'00\') AS 確認用年月日PA';
        $sql .= '  FROM B_勤怠実績確認F WITH(NOLOCK)';
        $sql .= ' LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON B_勤怠実績確認F.企業CD = TMP_店舗別勤怠基本.企業CD';
        $sql .= ' AND B_勤怠実績確認F.店舗CD = TMP_店舗別勤怠基本.店舗CD';
        $sql .= '  WHERE B_勤怠実績確認F.企業CD = :kigyoCode_5) AS 店舗確認済';
        $sql .= ' ON 店舗確認済.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= ' AND 店舗確認済.店舗CD = WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
        $sql .= ' AND (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 店舗確認済.確認用年月日 ELSE 店舗確認済.確認用年月日PA END) >= WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= ' AND (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN 店舗確認済.確認日時 ELSE 店舗確認済.確認日時PA END) IS NOT NULL';
        $sql .= ' LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = TMP_店舗別勤怠基本.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = TMP_店舗別勤怠基本.店舗CD';
        $sql .= ' WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1';
        if ($fcFlg === "0") {
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.FC店舗設定 = 0';
        } else {
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.FC店舗設定 = 1';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.FCｵｰﾅｰ企業CD = TMP_店舗別勤怠基本.FC企業CD';
        }
        $sql .= ' ) AS TMP';
        $sql .= ' WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = TMP.作成日時';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = TMP.AspitID';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = TMP.応援ﾌﾗｸﾞ';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = TMP.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = TMP.社員CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = TMP.年月日';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.出勤時間 = TMP.出勤時間';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.退勤時間 = TMP.退勤時間';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
        $stmt->bindStrValue('createDateTime_1', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        if ($criteria['isTenpo'] === "1") {
            if ($fcFlg === "0") {
                $stmt->bindStrValue('today_1', $this->getTodayDate($criteria['createDateTime'], $kintaiBaseInfo->getByColName('日付切替時刻'), $kintaiBaseInfo->getByColName('日付切替区分')));
                $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
            } else {
                $stmt->bindStrValue('today_1', $this->getTodayDate($criteria['createDateTime'], $kintaiBaseInfo->getByColName('日付切替時刻'), $kintaiBaseInfo->getByColName('日付切替区分')));
                $stmt->bindIntValue('kigyoCode_3', $kintaiBaseInfo->getByColName('FC企業CD'));
            }
            $stmt->bindStrValue('today_2', $this->getTodayDate($criteria['createDateTime'], $kintaiBaseInfo->getByColName('日付切替時刻'), $kintaiBaseInfo->getByColName('日付切替区分')));
            $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
        } elseif ($aspitSession->workUserType() === UserType::HONBU) {
            $stmt->bindStrValue('today_2', $this->getTodayDate($criteria['createDateTime'], $kintaiBaseInfo->getByColName('日付切替時刻'), $kintaiBaseInfo->getByColName('日付切替区分')));
            $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode_1', $aspitSession->workBrcCode());
        }
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]登録処理(応援データ)。
     * 日付指定、期間指定用
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertWorkForKintaiResultUpdateByOuen(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WB_勤怠実績ﾃﾞｰﾀ更新F
(作成日時
,AspitID
,対象ﾌﾗｸﾞ
,応援ﾌﾗｸﾞ
,企業CD
,社員CD
,社員区分
,年月日
,適用区分
,店舗CD
,部署CD
,業態CD
,打刻出勤時間
,打刻退勤時間
,出勤時間
,退勤時間
,ｶｳﾝﾄ1
,ｶｳﾝﾄ2
,ｶｳﾝﾄ3
,ｶｳﾝﾄ4
,ｶｳﾝﾄ5
,応援区分
,応援先店舗CD
,応援先部署CD
,応援先業態CD
,応援先FCｵｰﾅｰ企業CD
,応援交通費
,交通費支払元
,交通費区分
,社員交通費
,自店交通費
,交通費加算区分
,修正ﾌﾗｸﾞ
,部署管理単位
,時間表示方法
,応援交通費変更フラグ
,交通費支払元変更フラグ
,打刻なしﾌﾗｸﾞ
,再計算対象ﾌﾗｸﾞ
,表示用社員CD
,基本単価
,時間帯1単価
,時間帯2単価
,時間帯3単価
,時間帯4単価
,残業単価
,休出単価
,ﾏｽﾀ単価
,ﾏｽﾀ1単価
,ﾏｽﾀ2単価
,ﾏｽﾀ3単価
,ﾏｽﾀ4単価
,ﾕｰｻﾞID
)
SELECT
 :createDateTime_1 AS 作成日時
,:aspitId_1 AS AspitID
,0 AS 対象ﾌﾗｸﾞ
,1 AS 応援ﾌﾗｸﾞ
,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD
,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
,WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分
,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
,ISNULL(TMP_日別店舗別単価時間設定.適用区分, 0) AS 適用区分
,WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD
,WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD
,WB_勤怠実績ﾃﾞｰﾀ更新F.業態CD
,B_応援実績F.打刻応援開始時間
,B_応援実績F.打刻応援終了時間
,CASE WHEN B_応援実績F.応援開始時間 = '99:99' THEN '' ELSE B_応援実績F.応援開始時間 END AS 応援開始時間
,B_応援実績F.応援終了時間
,B_応援実績F.ｶｳﾝﾄ1
,B_応援実績F.ｶｳﾝﾄ2
,B_応援実績F.ｶｳﾝﾄ3
,B_応援実績F.ｶｳﾝﾄ4
,B_応援実績F.ｶｳﾝﾄ5
,WB_勤怠実績ﾃﾞｰﾀ更新F.応援区分
,B_応援実績F.店舗CD
,B_応援実績F.部署CD
,M_店舗.業態CD
,M_店舗.FCｵｰﾅｰ企業CD
,B_応援実績F.応援交通費
,B_応援実績F.交通費支払元
,WB_勤怠実績ﾃﾞｰﾀ更新F.交通費区分
,WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費
,WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費
,WB_勤怠実績ﾃﾞｰﾀ更新F.交通費加算区分
,WB_勤怠実績ﾃﾞｰﾀ更新F.修正ﾌﾗｸﾞ
,TMP_店舗別勤怠基本.部署管理単位
,TMP_店舗別勤怠基本.時間表示方法
,ISNULL(B_応援実績F.応援交通費変更フラグ, 0) AS 応援交通費変更フラグ
,ISNULL(B_応援実績F.交通費支払元変更フラグ, 0) AS 交通費支払元変更フラグ
,WB_勤怠実績ﾃﾞｰﾀ更新F.打刻なしﾌﾗｸﾞ
,WB_勤怠実績ﾃﾞｰﾀ更新F.再計算対象ﾌﾗｸﾞ
,WB_勤怠実績ﾃﾞｰﾀ更新F.表示用社員CD
,WB_勤怠実績ﾃﾞｰﾀ更新F.基本単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.時間帯1単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.時間帯2単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.時間帯3単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.時間帯4単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.残業単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.休出単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.ﾏｽﾀ単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.ﾏｽﾀ1単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.ﾏｽﾀ2単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.ﾏｽﾀ3単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.ﾏｽﾀ4単価
,B_応援実績F.ﾕｰｻﾞID
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
INNER JOIN B_応援実績F WITH(NOLOCK)
ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = B_応援実績F.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = B_応援実績F.社員CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = B_応援実績F.年月日
LEFT JOIN M_店舗 WITH(NOLOCK)
ON B_応援実績F.企業CD = M_店舗.企業CD
AND B_応援実績F.店舗CD = M_店舗.店舗CD
LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
ON B_応援実績F.企業CD = TMP_店舗別勤怠基本.企業CD
AND B_応援実績F.店舗CD = TMP_店舗別勤怠基本.店舗CD
LEFT JOIN TMP_日別店舗別単価時間設定 WITH(NOLOCK)
ON B_応援実績F.企業CD = TMP_日別店舗別単価時間設定.企業CD
AND B_応援実績F.店舗CD = TMP_日別店舗別単価時間設定.店舗CD
AND B_応援実績F.年月日 = TMP_日別店舗別単価時間設定.年月日
WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID  = :aspitId_2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        //INSERT実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]登録処理(応援データ)。
     * 従業員指定用
     *
     * @param string $createDateTime 作成日時
     * @param string $employeeCode   社員CD
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertWorkForKintaiResultUpdateByOuenForEmployeeSearch(string $createDateTime, string $employeeCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WB_勤怠実績ﾃﾞｰﾀ更新F
(作成日時
,AspitID
,対象ﾌﾗｸﾞ
,応援ﾌﾗｸﾞ
,企業CD
,社員CD
,社員区分
,年月日
,適用区分
,店舗CD
,部署CD
,業態CD
,打刻出勤時間
,打刻退勤時間
,出勤時間
,退勤時間
,ｶｳﾝﾄ1
,ｶｳﾝﾄ2
,ｶｳﾝﾄ3
,ｶｳﾝﾄ4
,ｶｳﾝﾄ5
,応援区分
,応援先店舗CD
,応援先部署CD
,応援先業態CD
,応援先FCｵｰﾅｰ企業CD
,応援交通費
,交通費支払元
,交通費区分
,社員交通費
,自店交通費
,交通費加算区分
,修正ﾌﾗｸﾞ
,部署管理単位
,時間表示方法
,応援交通費変更フラグ
,交通費支払元変更フラグ
,打刻なしﾌﾗｸﾞ
,再計算対象ﾌﾗｸﾞ
,表示用社員CD
,基本単価
,時間帯1単価
,時間帯2単価
,時間帯3単価
,時間帯4単価
,残業単価
,休出単価
,ﾏｽﾀ単価
,ﾏｽﾀ1単価
,ﾏｽﾀ2単価
,ﾏｽﾀ3単価
,ﾏｽﾀ4単価
,ﾕｰｻﾞID
)
SELECT
 :createDateTime_1 AS 作成日時
,:aspitId_1 AS AspitID
,0 AS 対象ﾌﾗｸﾞ
,1 AS 応援ﾌﾗｸﾞ
,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD
,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
,WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分
,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
,ISNULL(TMP_日別店舗別単価時間設定.適用区分, 0) AS 適用区分
,WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD
,WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD
,WB_勤怠実績ﾃﾞｰﾀ更新F.業態CD
,B_応援実績F.打刻応援開始時間
,B_応援実績F.打刻応援終了時間
,CASE WHEN B_応援実績F.応援開始時間 = '99:99' THEN '' ELSE B_応援実績F.応援開始時間 END AS 応援開始時間
,B_応援実績F.応援終了時間
,B_応援実績F.ｶｳﾝﾄ1
,B_応援実績F.ｶｳﾝﾄ2
,B_応援実績F.ｶｳﾝﾄ3
,B_応援実績F.ｶｳﾝﾄ4
,B_応援実績F.ｶｳﾝﾄ5
,WB_勤怠実績ﾃﾞｰﾀ更新F.応援区分
,B_応援実績F.店舗CD
,B_応援実績F.部署CD
,M_店舗.業態CD
,M_店舗.FCｵｰﾅｰ企業CD
,B_応援実績F.応援交通費
,B_応援実績F.交通費支払元
,WB_勤怠実績ﾃﾞｰﾀ更新F.交通費区分
,WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費
,WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費
,WB_勤怠実績ﾃﾞｰﾀ更新F.交通費加算区分
,WB_勤怠実績ﾃﾞｰﾀ更新F.修正ﾌﾗｸﾞ
,TMP_店舗別勤怠基本.部署管理単位
,TMP_店舗別勤怠基本.時間表示方法
,ISNULL(B_応援実績F.応援交通費変更フラグ, 0) AS 応援交通費変更フラグ
,ISNULL(B_応援実績F.交通費支払元変更フラグ, 0) AS 交通費支払元変更フラグ
,WB_勤怠実績ﾃﾞｰﾀ更新F.打刻なしﾌﾗｸﾞ
,WB_勤怠実績ﾃﾞｰﾀ更新F.再計算対象ﾌﾗｸﾞ
,WB_勤怠実績ﾃﾞｰﾀ更新F.表示用社員CD
,WB_勤怠実績ﾃﾞｰﾀ更新F.基本単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.時間帯1単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.時間帯2単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.時間帯3単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.時間帯4単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.残業単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.休出単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.ﾏｽﾀ単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.ﾏｽﾀ1単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.ﾏｽﾀ2単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.ﾏｽﾀ3単価
,WB_勤怠実績ﾃﾞｰﾀ更新F.ﾏｽﾀ4単価
,B_応援実績F.ﾕｰｻﾞID
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
INNER JOIN B_応援実績F WITH(NOLOCK)
ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = B_応援実績F.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = B_応援実績F.社員CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = B_応援実績F.年月日
LEFT JOIN M_店舗 WITH(NOLOCK)
ON B_応援実績F.企業CD = M_店舗.企業CD
AND B_応援実績F.店舗CD = M_店舗.店舗CD
LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
ON B_応援実績F.企業CD = TMP_店舗別勤怠基本.企業CD
AND B_応援実績F.店舗CD = TMP_店舗別勤怠基本.店舗CD
LEFT JOIN TMP_日別店舗別単価時間設定 WITH(NOLOCK)
ON B_応援実績F.企業CD = TMP_日別店舗別単価時間設定.企業CD
AND B_応援実績F.店舗CD = TMP_日別店舗別単価時間設定.店舗CD
AND B_応援実績F.年月日 = TMP_日別店舗別単価時間設定.年月日
WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID  = :aspitId_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD  = :employeeCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindIntValue('employeeCode_1', $employeeCode);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード取得処理。
     *
     * @param array  $criteria     検索条件
     *                             [
     *                             'tenpoPkey'       =>'店舗CD',
     *                             'isTenpo'         =>'店舗ログインフラグ',
     *                             'bushoPkey'       =>'部署CD',
     *                             'searchCondition' =>'検索条件',
     *                             'createDateTime'  =>'作成日時',
     *                             'kigyoCode'       =>'企業CD',
     *                             ]
     * @param string $tenpoCode    店舗CD(明細絞込み)
     * @param string $bushoCode    部署CD(明細絞込み)
     * @param string $employeeCode 表示用社員CD(明細絞込み)
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectWorkForKintaiResultUpdate(array $criteria, string $tenpoCode, string $bushoCode, string $employeeCode): array
    {
        //SQL構築
        $sql = '';
        $sql .= ' SELECT';
        $sql .= ' WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ﾁｪｯｸ区分';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.確認ﾌﾗｸﾞ';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.FCｵｰﾅｰ企業CD';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.ＦＣ店舗設定';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.氏名';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分';
        $sql .= ',CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN \'社\' WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 1 THEN \'P\' ELSE \'A\' END AS 社員区分名';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= ',SUBSTRING(WB_勤怠実績ﾃﾞｰﾀ更新F.年月日, 6, 5) AS 日付';
        $sql .= ',LEFT(DateName(weekday, WB_勤怠実績ﾃﾞｰﾀ更新F.年月日), 1) AS 曜日名';
        $sql .= ',CASE WHEN M_祝祭日.年月日 IS NOT NULL THEN 1 ELSE DatePart(WEEKDAY, WB_勤怠実績ﾃﾞｰﾀ更新F.年月日) END AS 曜日CD';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.勤務区分';
        $sql .= ',(SELECT 種別 FROM VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)';
        $sql .= '  WHERE VM_勤怠基本勤務区分設定2018.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= '  AND VM_勤怠基本勤務区分設定2018.店舗CD = WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
        $sql .= '  AND VM_勤怠基本勤務区分設定2018.区分 = WB_勤怠実績ﾃﾞｰﾀ更新F.勤務区分) AS 勤務種別';
        $sql .= ',(SELECT 分類 FROM VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)';
        $sql .= '  WHERE VM_勤怠基本勤務区分設定2018.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= '  AND VM_勤怠基本勤務区分設定2018.店舗CD = WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
        $sql .= '  AND VM_勤怠基本勤務区分設定2018.区分 = WB_勤怠実績ﾃﾞｰﾀ更新F.勤務区分) AS 勤務分類';
        $sql .= ',(SELECT 略称 FROM VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)';
        $sql .= '  WHERE VM_勤怠基本勤務区分設定2018.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= '  AND VM_勤怠基本勤務区分設定2018.店舗CD = WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
        $sql .= '  AND VM_勤怠基本勤務区分設定2018.区分 = WB_勤怠実績ﾃﾞｰﾀ更新F.勤務区分) AS 勤務区分名称';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.出勤ﾌﾗｸﾞ';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.出勤時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.退勤時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩1開始時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩1終了時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩2開始時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩2終了時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩3開始時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩3終了時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.実労働時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.単価1時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.単価2時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.単価3時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.単価4時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ1';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ2';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ3';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ4';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ5';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.応援区分';
        //応援時間合計について、店舗部署設定TBL有無を判定しているのは、WB_勤怠実績ﾃﾞｰﾀ更新Fに応援データが存在するか判定するため
        $sql .= ',CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ = 1 THEN (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援時間 = 0 AND 店舗部署設定TBL.企業CD IS NULL THEN \'\' ELSE CONVERT(NVARCHAR, WB_勤怠実績ﾃﾞｰﾀ更新F.応援時間) END) ELSE';
        $sql .= ' (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援時間 = 0 THEN ISNULL(CONVERT(NVARCHAR, 応援実績F.応援時間合計), \'\') ELSE CONVERT(NVARCHAR, WB_勤怠実績ﾃﾞｰﾀ更新F.応援時間) END) END AS 応援時間合計';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩1時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩2時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩3時間';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.日付切替時刻';
        $sql .= ',CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援区分 = 0 THEN 0 WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾃﾞｰﾀﾌﾗｸﾞ = 0 THEN 1 ELSE 2 END AS 応援表示区分';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.ｼﾌﾄ反映ﾌﾗｸﾞ';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.ｼﾌﾄ反映済';
        $sql .= ',CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠締集計 = 1 OR WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠締企業 = 1 OR WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠締店舗 = 1 OR WB_勤怠実績ﾃﾞｰﾀ更新F.WEB修正区分 = 2';
        $sql .= ' OR (WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 AND WB_勤怠実績ﾃﾞｰﾀ更新F.WEB修正区分 = 1)';
        $sql .= ' OR (WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ﾁｪｯｸ区分 > 0 AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗確認済 = 1)';
        $sql .= ' OR (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ｺﾝﾄﾛｰﾙ店舗 = 0 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ｺﾝﾄﾛｰﾙ企業 ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ｺﾝﾄﾛｰﾙ店舗 END) = 2';
        $sql .= ' THEN 1 ELSE 0 END AS 入力制御';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.打刻差異';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.出勤時間打刻差異';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.退勤時間打刻差異';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩1開始時間打刻差異';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩1終了時間打刻差異';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩2開始時間打刻差異';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩2終了時間打刻差異';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩3開始時間打刻差異';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.休憩3終了時間打刻差異';
        $sql .= ',CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.出勤ﾌﾗｸﾞ = 1 THEN 0 WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.実労働時間 > 0 THEN 0 ELSE 1 END AS ｴﾗｰﾌﾗｸﾞ';
        if ($criteria['tenpoPkey'] !== "0" || $this->notEmpty($tenpoCode)) {
            $sql .= ',CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援区分 = 0 THEN 0 WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = :tenpoCode_1 THEN 0 ELSE 1 END AS 応援者';
        } else {
            $sql .= ',0 AS 応援者';
        }
        $sql .= ',CASE WHEN ｼﾌﾄ反映ﾎﾞﾀﾝ表示.表示ﾌﾗｸﾞ IS NULL OR ｼﾌﾄ反映ﾎﾞﾀﾝ表示.表示ﾌﾗｸﾞ = 0 THEN 0 ELSE 1 END AS ｼﾌﾄ反映ﾎﾞﾀﾝ表示';
        $sql .= ',CASE WHEN 更新ﾎﾞﾀﾝ表示.表示ﾌﾗｸﾞ = 全件数.表示ﾌﾗｸﾞ THEN 0 ELSE 1 END AS 更新ﾎﾞﾀﾝ表示';
        $sql .= ',CASE WHEN 確認ﾁｪｯｸ表示.表示ﾌﾗｸﾞ IS NULL THEN 0 ELSE 確認ﾁｪｯｸ表示.表示ﾌﾗｸﾞ END AS 確認ﾁｪｯｸ表示';
        $sql .= ',ﾍｯﾀﾞｰTBL.出勤合計';
        $sql .= ',ﾍｯﾀﾞｰTBL.ｴﾗｰ合計';
        $sql .= ',ﾍｯﾀﾞｰTBL.ｶｳﾝﾄ1合計';
        $sql .= ',ﾍｯﾀﾞｰTBL.ｶｳﾝﾄ2合計';
        $sql .= ',ﾍｯﾀﾞｰTBL.ｶｳﾝﾄ3合計';
        $sql .= ',ﾍｯﾀﾞｰTBL.ｶｳﾝﾄ4合計';
        $sql .= ',ﾍｯﾀﾞｰTBL.ｶｳﾝﾄ5合計';
        $sql .= ',ﾍｯﾀﾞｰTBL.単価1時間合計';
        $sql .= ',ﾍｯﾀﾞｰTBL.単価2時間合計';
        $sql .= ',ﾍｯﾀﾞｰTBL.単価3時間合計';
        $sql .= ',ﾍｯﾀﾞｰTBL.単価4時間合計';
        $sql .= ',ﾍｯﾀﾞｰTBL.実労働時間合計';
        $sql .= ',ﾍｯﾀﾞｰTBL.応援入人数';
        $sql .= ',ﾍｯﾀﾞｰTBL.応援出人数';
        $sql .= ',所属店舗名TBL.店舗名称';
        $sql .= ',所属部署名TBL.部署名称';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.時間表示方法';
        $sql .= ',ISNULL(店舗部署設定TBL.応援先部署不明区分, 0) AS 応援先部署不明区分';
        $sql .= ',ISNULL(ﾍｯﾀﾞｰTBL.時間表示方法, 0) AS ﾍｯﾀﾞｰTBL_時間表示方法';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.有休残日数';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.表示用社員CD';
        $sql .= ',ｿｰﾄ社員M.研修者区分';
        $sql .= ',ｿｰﾄ社員M.研修完了日';
        $sql .= ',ｿｰﾄ社員M.研修完了予定日';
        $sql .= ',TMP_日別店舗別単価時間設定.時間帯1_開始時間';
        $sql .= ',TMP_日別店舗別単価時間設定.時間帯2_開始時間';
        $sql .= ',TMP_日別店舗別単価時間設定.時間帯3_開始時間';
        $sql .= ',TMP_日別店舗別単価時間設定.時間帯4_開始時間';
        $sql .= ',TMP_店舗別勤怠基本.出勤時間まるめ分 AS 出勤時間まるめ';
        $sql .= ',TMP_店舗別勤怠基本.退勤時間まるめ分 AS 退勤時間まるめ';
        $sql .= ',TMP_店舗別勤怠基本.休憩時間まるめ分 AS 休憩時間まるめ';
        $sql .= ',TMP_店舗別勤怠基本.勤怠確認区分 AS 勤怠確認区分';
        $sql .= ',TMP_店舗別勤怠基本.有休管理設定ﾌﾗｸﾞ AS 有休管理設定ﾌﾗｸﾞ';
        $sql .= ',CASE WHEN B_期間別有休残F.企業CD IS NULL THEN 0 ELSE 1 END AS 有休残管理有';
        $sql .= ',CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN TMP_店舗別勤怠基本.締日 ELSE TMP_店舗別勤怠基本.締日PA END AS 締日';
        $sql .= ',CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 THEN TMP_店舗別勤怠基本.月度ﾌﾗｸﾞ ELSE TMP_店舗別勤怠基本.月度ﾌﾗｸﾞPA END AS 月度ﾌﾗｸﾞ';
        $sql .= ',SUBSTRING(WB_勤怠実績ﾃﾞｰﾀ更新F.打刻出勤時間, 12, 5) AS 打刻出勤時間';
        $sql .= ',SUBSTRING(WB_勤怠実績ﾃﾞｰﾀ更新F.打刻退勤時間, 12, 5) AS 打刻退勤時間';
        $sql .= ',SUBSTRING(WB_勤怠実績ﾃﾞｰﾀ更新F.打刻休憩1開始時間, 12, 5) AS 打刻休憩1開始時間';
        $sql .= ',SUBSTRING(WB_勤怠実績ﾃﾞｰﾀ更新F.打刻休憩1終了時間, 12, 5) AS 打刻休憩1終了時間';
        $sql .= ',SUBSTRING(WB_勤怠実績ﾃﾞｰﾀ更新F.打刻休憩2開始時間, 12, 5) AS 打刻休憩2開始時間';
        $sql .= ',SUBSTRING(WB_勤怠実績ﾃﾞｰﾀ更新F.打刻休憩2終了時間, 12, 5) AS 打刻休憩2終了時間';
        $sql .= ',SUBSTRING(WB_勤怠実績ﾃﾞｰﾀ更新F.打刻休憩3開始時間, 12, 5) AS 打刻休憩3開始時間';
        $sql .= ',SUBSTRING(WB_勤怠実績ﾃﾞｰﾀ更新F.打刻休憩3終了時間, 12, 5) AS 打刻休憩3終了時間';
        $sql .= ',(SELECT';
        $sql .= '  REPLACE((SELECT 応援開始時間 AS [data()]';
        $sql .= '           FROM B_応援実績F WITH(NOLOCK)';
        $sql .= '           WHERE B_応援実績F.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= '           AND B_応援実績F.社員CD = WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= '           AND B_応援実績F.年月日 = WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= '           ORDER BY 応援開始時間';
        $sql .= '           FOR XML PATH(\'\')), \' \',\',\')) AS 応援開始時間';
        $sql .= ',(SELECT';
        $sql .= '  REPLACE((SELECT 応援終了時間 AS [data()]';
        $sql .= '           FROM B_応援実績F WITH(NOLOCK)';
        $sql .= '           WHERE B_応援実績F.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= '           AND B_応援実績F.社員CD = WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= '           AND B_応援実績F.年月日 = WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= '           ORDER BY 応援開始時間';
        $sql .= '           FOR XML PATH(\'\')), \' \',\',\')) AS 応援終了時間';
        $sql .= ',CASE WHEN ISNULL(M_所定時間設定_店舗.半日所定時間PAﾌﾗｸﾞ, 0) > 0 THEN M_所定時間設定_店舗.半日所定時間PAﾌﾗｸﾞ';
        $sql .= '      WHEN ISNULL(M_所定時間設定_業態.半日所定時間PAﾌﾗｸﾞ, 0) > 0 THEN M_所定時間設定_業態.半日所定時間PAﾌﾗｸﾞ';
        $sql .= '      WHEN ISNULL(M_所定時間設定_企業.半日所定時間PAﾌﾗｸﾞ, 0) > 0 THEN M_所定時間設定_企業.半日所定時間PAﾌﾗｸﾞ';
        $sql .= '      ELSE 0 END AS 半休表示';
        $sql .= ',ISNULL(M_所定時間設定_店舗.半日所定時間PAﾌﾗｸﾞ, 0) AS 半日所定時間PAﾌﾗｸﾞ_店舗';
        $sql .= ',ISNULL(M_所定時間設定_FC企業.半日所定時間PAﾌﾗｸﾞ, 0) AS 半日所定時間PAﾌﾗｸﾞ_FC企業';
        $sql .= ',WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾃﾞｰﾀﾌﾗｸﾞ';
        $sql .= ' FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID';
        $sql .= '  ,COUNT(WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD) AS 表示ﾌﾗｸﾞ';
        $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.ｼﾌﾄ反映ﾌﾗｸﾞ = 1';
        $sql .= '  GROUP BY WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時, WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID) AS ｼﾌﾄ反映ﾎﾞﾀﾝ表示';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = ｼﾌﾄ反映ﾎﾞﾀﾝ表示.作成日時';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = ｼﾌﾄ反映ﾎﾞﾀﾝ表示.AspitID';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID';
        $sql .= '  ,COUNT(WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD) 表示ﾌﾗｸﾞ';
        $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_2';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_2';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0';
        $sql .= '  AND (WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠締集計 = 1';
        $sql .= '   OR WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠締企業 = 1';
        $sql .= '   OR WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠締店舗 = 1';
        $sql .= '   OR WB_勤怠実績ﾃﾞｰﾀ更新F.WEB修正区分 = 2';
        $sql .= '   OR (WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 AND WB_勤怠実績ﾃﾞｰﾀ更新F.WEB修正区分 = 1)';
        $sql .= '   OR (WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ﾁｪｯｸ区分 > 0 AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗確認済 = 1)';
        $sql .= '   OR (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ｺﾝﾄﾛｰﾙ店舗 = 0 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ｺﾝﾄﾛｰﾙ企業 ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ｺﾝﾄﾛｰﾙ店舗 END) = 2)';
        $sql .= '  GROUP BY WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時, WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID) AS 更新ﾎﾞﾀﾝ表示';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 更新ﾎﾞﾀﾝ表示.作成日時';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 更新ﾎﾞﾀﾝ表示.AspitID';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID';
        $sql .= '  ,COUNT(WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD) 表示ﾌﾗｸﾞ';
        $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_3';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_3';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0';
        $sql .= '  GROUP BY WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時, WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID) AS 全件数';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 全件数.作成日時';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 全件数.AspitID';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID';
        $sql .= '  ,COUNT(WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ﾁｪｯｸ区分) 表示ﾌﾗｸﾞ';
        $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_4';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_4';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ﾁｪｯｸ区分 = 1';
        $sql .= '  GROUP BY WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時, WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID) AS 確認ﾁｪｯｸ表示';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 確認ﾁｪｯｸ表示.作成日時';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 確認ﾁｪｯｸ表示.AspitID';
        $sql .= ' LEFT JOIN M_祝祭日 WITH(NOLOCK)';
        $sql .= ' ON M_祝祭日.年月日 = WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= ' LEFT JOIN ';
        $sql .= ' (SELECT';
        $sql .= '   M_社員.企業CD';
        $sql .= '  ,M_社員.社員CD AS ｿｰﾄ社員CD';
        $sql .= '  ,M_社員.ｶﾅ氏名';
        $sql .= '  ,M_社員.研修者区分';
        $sql .= '  ,M_社員.研修完了日';
        $sql .= '  ,M_社員.研修完了予定日';
        $sql .= '  FROM M_社員 WITH(NOLOCK)';
        $sql .= '  WHERE M_社員.企業CD = :kigyoCode_1) AS ｿｰﾄ社員M';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = ｿｰﾄ社員M.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = ｿｰﾄ社員M.ｿｰﾄ社員CD';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID';
        $sql .= '  ,SUM(CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.出勤ﾌﾗｸﾞ = 0 THEN 1 ELSE 0 END) AS 出勤合計';
        $sql .= '  ,SUM(CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.出勤ﾌﾗｸﾞ = 1 THEN 0 WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.実労働時間 > 0 THEN 0 ELSE 1 END) AS ｴﾗｰ合計';
        $sql .= '  ,SUM(WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ1) AS ｶｳﾝﾄ1合計';
        $sql .= '  ,SUM(WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ2) AS ｶｳﾝﾄ2合計';
        $sql .= '  ,SUM(WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ3) AS ｶｳﾝﾄ3合計';
        $sql .= '  ,SUM(WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ4) AS ｶｳﾝﾄ4合計';
        $sql .= '  ,SUM(WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ5) AS ｶｳﾝﾄ5合計';
        $sql .= '  ,SUM(WB_勤怠実績ﾃﾞｰﾀ更新F.単価1時間) AS 単価1時間合計';
        $sql .= '  ,SUM(WB_勤怠実績ﾃﾞｰﾀ更新F.単価2時間) AS 単価2時間合計';
        $sql .= '  ,SUM(WB_勤怠実績ﾃﾞｰﾀ更新F.単価3時間) AS 単価3時間合計';
        $sql .= '  ,SUM(WB_勤怠実績ﾃﾞｰﾀ更新F.単価4時間) AS 単価4時間合計';
        $sql .= '  ,SUM(WB_勤怠実績ﾃﾞｰﾀ更新F.実労働時間) AS 実労働時間合計';
        if ($this->notEmpty($tenpoCode)) {
            $sql .= '  ,(SELECT ISNULL(SUM(応援入TBL.ｶｳﾝﾄ), 0)';
            $sql .= '    FROM';
            $sql .= '    (SELECT CASE WHEN COUNT(WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD) > 0 THEN 1 ELSE 0 END AS ｶｳﾝﾄ';
            $sql .= '     FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
            $sql .= '     LEFT JOIN';
            $sql .= '     (SELECT 企業CD, 社員CD, 年月日, 応援先店舗CD';
            $sql .= '      FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
            $sql .= '      WHERE 作成日時 = :createDateTime_1C';
            $sql .= '      AND AspitID = :aspitId_1C';
            $sql .= '      AND 応援ﾌﾗｸﾞ = 1';
            $sql .= '      AND 店舗CD <> :tenpoCode_1B';
            $sql .= '      GROUP BY 企業CD, 社員CD, 年月日, 応援先店舗CD) AS 応援データ';
            $sql .= '     ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 応援データ.企業CD';
            $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 応援データ.社員CD';
            $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 応援データ.年月日';
            $sql .= '     WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_8';
            $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_8';
            $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_2';
            $sql .= '     AND (WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = :tenpoCode_7 OR 応援データ.応援先店舗CD = :tenpoCode_1C)';
            if ($bushoCode !== "0" && $this->notEmpty($bushoCode)) {
                $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD = :bushoCode_5';
            }
            $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD = :tenpoCode_2';
            if ($bushoCode !== "0" && $this->notEmpty($bushoCode)) {
                $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援先部署CD = :bushoCode_1';
            }
            if ($criteria['hidSearchCondition'] === self::SEARCH_EMPLOYEE) {
                $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_1';
            }
            $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 1';
            $sql .= '     GROUP BY WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD, WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD, WB_勤怠実績ﾃﾞｰﾀ更新F.年月日, WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD';
            if ($bushoCode !== "0" && $this->notEmpty($bushoCode)) {
                $sql .= '     ,WB_勤怠実績ﾃﾞｰﾀ更新F.応援先部署CD';
            }
            $sql .= '     ) AS 応援入TBL) AS 応援入人数';
            $sql .= '  ,(SELECT ISNULL(SUM(応援出TBL.ｶｳﾝﾄ), 0)';
            $sql .= '    FROM';
            $sql .= '    (SELECT CASE WHEN COUNT(WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD) > 0 THEN 1 ELSE 0 END AS ｶｳﾝﾄ';
            $sql .= '     FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
            $sql .= '     LEFT JOIN';
            $sql .= '     (SELECT 企業CD, 社員CD, 年月日, 応援先店舗CD';
            $sql .= '      FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
            $sql .= '      WHERE 作成日時 = :createDateTime_1D';
            $sql .= '      AND AspitID = :aspitId_1D';
            $sql .= '      AND 応援ﾌﾗｸﾞ = 1';
            $sql .= '      AND 店舗CD <> :tenpoCode_1D';
            $sql .= '      GROUP BY 企業CD, 社員CD, 年月日, 応援先店舗CD) AS 応援データ';
            $sql .= '     ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 応援データ.企業CD';
            $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 応援データ.社員CD';
            $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 応援データ.年月日';
            $sql .= '     WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_9';
            $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_9';
            $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_3';
            $sql .= '     AND (WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = :tenpoCode_8 OR 応援データ.応援先店舗CD = :tenpoCode_1E)';
            if ($bushoCode !== "0" && $this->notEmpty($bushoCode)) {
                $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD = :bushoCode_6';
            }
            $sql .= '     AND (WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD <> :tenpoCode_3';
            if ($bushoCode !== "0" && $this->notEmpty($bushoCode)) {
                $sql .= '     OR (WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD = :tenpoCode_4';
                $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援先部署CD <> :bushoCode_2)';
            }
            $sql .= '     )';
            if ($criteria['hidSearchCondition'] === self::SEARCH_EMPLOYEE) {
                $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_2';
            }
            $sql .= '     AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 1';
            $sql .= '     GROUP BY WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD, WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD, WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
            $sql .= '     ) AS 応援出TBL) AS 応援出人数';
            $sql .= '  ,MAX(WB_勤怠実績ﾃﾞｰﾀ更新F.時間表示方法) AS 時間表示方法';
        } else {
            $sql .= '  ,\'-\' AS 応援入人数';
            $sql .= '  ,\'-\' AS 応援出人数';
            $sql .= '  ,MAX(勤怠基本_時間表示方法.時間表示方法) AS 時間表示方法';
        }
        $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        if ($this->notEmpty($tenpoCode)) {
            $sql .= '  LEFT JOIN';
            $sql .= '  (SELECT 企業CD, 社員CD, 年月日, 応援先店舗CD';
            $sql .= '   FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
            $sql .= '   WHERE 作成日時 = :createDateTime_1E';
            $sql .= '   AND AspitID = :aspitId_1E';
            $sql .= '   AND 応援ﾌﾗｸﾞ = 1';
            $sql .= '   AND 店舗CD <> :tenpoCode_1F';
            $sql .= '   GROUP BY 企業CD, 社員CD, 年月日, 応援先店舗CD) AS 応援データ';
            $sql .= '  ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 応援データ.企業CD';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 応援データ.社員CD';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 応援データ.年月日';
        } else {
            $sql .= '  LEFT JOIN';
            $sql .= '  (SELECT';
            $sql .= '    TMP_店舗別勤怠基本.企業CD';
            $sql .= '   ,TMP_店舗別勤怠基本.時間表示方法';
            $sql .= '   FROM TMP_店舗別勤怠基本 WITH(NOLOCK)';
            $sql .= '   WHERE TMP_店舗別勤怠基本.企業CD = :kigyoCode_4';
            $sql .= '   AND TMP_店舗別勤怠基本.店舗CD = 0) AS 勤怠基本_時間表示方法';
            $sql .= '  ON 勤怠基本_時間表示方法.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        }
        $sql .= '  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_5';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_5';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0';
        if ($this->notEmpty($tenpoCode)) {
            $sql .= '  AND (WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = :tenpoCode_5 OR 応援データ.応援先店舗CD = :tenpoCode_1G)';
        }
        if ($this->notEmpty($bushoCode) && $bushoCode !== '0') {
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD = :bushoCode_3';
        }
        if ($this->notEmpty($employeeCode)) {
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_3';
        }
        $sql .= '  GROUP BY WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時, WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID) AS ﾍｯﾀﾞｰTBL';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = ﾍｯﾀﾞｰTBL.作成日時';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID  = ﾍｯﾀﾞｰTBL.AspitID';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   M_店舗.企業CD';
        $sql .= '  ,M_店舗.店舗CD';
        $sql .= '  ,M_店舗.店舗名称';
        $sql .= '  FROM M_店舗 WITH(NOLOCK)';
        $sql .= '  WHERE M_店舗.企業CD = :kigyoCode_5) AS 所属店舗名TBL';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 所属店舗名TBL.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = 所属店舗名TBL.店舗CD';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   M_部署.企業CD';
        $sql .= '  ,M_部署.部署CD';
        $sql .= '  ,M_部署.部署名称';
        $sql .= '  FROM M_部署 WITH(NOLOCK)';
        $sql .= '  WHERE M_部署.企業CD = :kigyoCode_6) AS 所属部署名TBL';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 所属部署名TBL.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD = 所属部署名TBL.部署CD';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= '  ,MAX(CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.部署管理単位 = 1 THEN';
        $sql .= '        CASE WHEN M_店舗部署設定.部署表示順 IS NULL THEN 1 ELSE 0 END';
        $sql .= '       ELSE 0 END) AS 応援先部署不明区分';
        $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '  LEFT JOIN M_店舗部署設定 WITH(NOLOCK)';
        $sql .= '  ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = M_店舗部署設定.企業CD';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD = M_店舗部署設定.店舗CD';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援先部署CD = M_店舗部署設定.部署CD';
        $sql .= '  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_6';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_6';
        $sql .= '  AND 応援ﾌﾗｸﾞ = 1';
        $sql .= '  GROUP BY WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD, WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD, WB_勤怠実績ﾃﾞｰﾀ更新F.年月日) AS 店舗部署設定TBL';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 店舗部署設定TBL.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 店舗部署設定TBL.社員CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 店舗部署設定TBL.年月日';
        if ($criteria['searchCondition'] === self::SEARCH_NENGAPPI) {
            $sql .= ' LEFT HASH JOIN';
            $sql .= ' (SELECT';
            $sql .= '   WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
            $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
            $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
            $sql .= '  ,M_店舗部署設定.部署表示順';
            $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
            $sql .= '  LEFT JOIN M_店舗部署設定 WITH(NOLOCK)';
            $sql .= '  ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = M_店舗部署設定.企業CD';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = M_店舗部署設定.店舗CD';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD = M_店舗部署設定.部署CD';
            $sql .= '  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_7';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_7';
            $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0';
            $sql .= '  GROUP BY WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD, WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD, WB_勤怠実績ﾃﾞｰﾀ更新F.年月日, M_店舗部署設定.部署表示順) AS 店舗部署表示順TBL';
            $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 店舗部署表示順TBL.企業CD';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 店舗部署表示順TBL.社員CD';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 店舗部署表示順TBL.年月日';
        }
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   B_応援実績F.企業CD';
        $sql .= '  ,B_応援実績F.社員CD';
        $sql .= '  ,B_応援実績F.年月日';
        $sql .= '  ,SUM(B_応援実績F.実労働時間) AS 応援時間合計';
        $sql .= '  FROM B_応援実績F WITH(NOLOCK)';
        $sql .= '  GROUP BY B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日) AS 応援実績F';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 応援実績F.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 応援実績F.社員CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 応援実績F.年月日';
        $sql .= ' LEFT JOIN TMP_日別店舗別単価時間設定 WITH(NOLOCK)';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = TMP_日別店舗別単価時間設定.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = TMP_日別店舗別単価時間設定.店舗CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = TMP_日別店舗別単価時間設定.年月日';
        $sql .= ' LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = TMP_店舗別勤怠基本.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = TMP_店舗別勤怠基本.店舗CD';
        $sql .= ' LEFT JOIN B_期間別有休残F WITH(NOLOCK)';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = B_期間別有休残F.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = B_期間別有休残F.社員CD';
        $sql .= ' AND B_期間別有休残F.終了日 = \'9999/99/99\'';
        $sql .= ' LEFT JOIN M_所定時間設定 AS M_所定時間設定_企業 WITH(NOLOCK)';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = M_所定時間設定_企業.企業CD';
        $sql .= ' AND M_所定時間設定_企業.業態CD = 0';
        $sql .= ' AND M_所定時間設定_企業.店舗CD = 0';
        $sql .= ' LEFT JOIN M_所定時間設定 AS M_所定時間設定_業態 WITH(NOLOCK)';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = M_所定時間設定_業態.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.業態CD = M_所定時間設定_業態.業態CD';
        $sql .= ' AND M_所定時間設定_業態.店舗CD = 0';
        $sql .= ' LEFT JOIN M_所定時間設定 AS M_所定時間設定_店舗 WITH(NOLOCK)';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = M_所定時間設定_店舗.企業CD';
        $sql .= ' AND M_所定時間設定_店舗.業態CD = 0';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = M_所定時間設定_店舗.店舗CD';
        $sql .= ' LEFT JOIN M_所定時間設定 AS M_所定時間設定_FC企業 WITH(NOLOCK)';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.FCｵｰﾅｰ企業CD = M_所定時間設定_FC企業.企業CD';
        $sql .= ' AND M_所定時間設定_FC企業.業態CD = 0';
        $sql .= ' AND M_所定時間設定_FC企業.店舗CD = 0';
        if ($this->notEmpty($tenpoCode)) {
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT 企業CD, 社員CD, 年月日, 応援先店舗CD';
            $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
            $sql .= '  WHERE 作成日時 = :createDateTime_1B';
            $sql .= '  AND AspitID = :aspitId_1B';
            $sql .= '  AND 応援ﾌﾗｸﾞ = 1';
            $sql .= '  AND 店舗CD <> :tenpoCode_9';
            $sql .= '  GROUP BY 企業CD, 社員CD, 年月日, 応援先店舗CD) AS 応援データ';
            $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 応援データ.企業CD';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 応援データ.社員CD';
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 応援データ.年月日';
        }
        $sql .= ' WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1A';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1A';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0';
        if ($this->notEmpty($tenpoCode)) {
            $sql .= ' AND (WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = :tenpoCode_6 OR 応援データ.応援先店舗CD = :tenpoCode_1A)';
        }
        if ($this->notEmpty($bushoCode) && $bushoCode !== '0') {
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD = :bushoCode_4';
        }
        if ($this->notEmpty($employeeCode)) {
            $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_4';
        }
        if ($criteria['searchCondition'] === self::SEARCH_NENGAPPI) {
            $sql .= ' ORDER BY 応援者 DESC, WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分, WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD';
            $sql .= ' ,CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.部署管理単位 = 0 THEN 99999 ELSE ISNULL(CONVERT(numeric, 店舗部署表示順TBL.部署表示順), 99999) END';
            $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD, WB_勤怠実績ﾃﾞｰﾀ更新F.表示用社員CD, ｿｰﾄ社員M.ｶﾅ氏名';
        } elseif ($criteria['searchCondition'] === self::SEARCH_EMPLOYEE) {
            $sql .= ' ORDER BY WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        } else {
            $sql .= ' ORDER BY WB_勤怠実績ﾃﾞｰﾀ更新F.応援区分, WB_勤怠実績ﾃﾞｰﾀ更新F.年月日, WB_勤怠実績ﾃﾞｰﾀ更新F.表示用社員CD';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $criteria['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', $criteria['createDateTime']);
        $stmt->bindStrValue('createDateTime_3', $criteria['createDateTime']);
        $stmt->bindStrValue('createDateTime_4', $criteria['createDateTime']);
        $stmt->bindStrValue('createDateTime_5', $criteria['createDateTime']);
        $stmt->bindStrValue('createDateTime_6', $criteria['createDateTime']);
        $stmt->bindStrValue('createDateTime_1A', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        $stmt->bindStrValue('aspitId_4', $this->getAspitID());
        $stmt->bindStrValue('aspitId_5', $this->getAspitID());
        $stmt->bindStrValue('aspitId_6', $this->getAspitID());
        $stmt->bindStrValue('aspitId_1A', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_6', $criteria['kigyoCode']);
        if ($criteria['tenpoPkey'] !== "0" || $this->notEmpty($tenpoCode)) {
            if ($this->notEmpty($tenpoCode)) {
                $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
            } else {
                $stmt->bindIntValue('tenpoCode_1', substr($criteria['tenpoPkey'], 8, 4));
            }
        }
        if ($criteria['searchCondition'] === self::SEARCH_NENGAPPI) {
            $stmt->bindStrValue('createDateTime_7', $criteria['createDateTime']);
            $stmt->bindStrValue('aspitId_7', $this->getAspitID());
        }
        if ($this->notEmpty($tenpoCode)) {
            $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
            $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_3', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_5', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_6', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_7', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_8', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_9', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_1A', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_1B', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_1C', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_1D', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_1E', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_1F', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_1G', $tenpoCode);
            $stmt->bindStrValue('createDateTime_8', $criteria['createDateTime']);
            $stmt->bindStrValue('createDateTime_9', $criteria['createDateTime']);
            $stmt->bindStrValue('createDateTime_1B', $criteria['createDateTime']);
            $stmt->bindStrValue('createDateTime_1C', $criteria['createDateTime']);
            $stmt->bindStrValue('createDateTime_1D', $criteria['createDateTime']);
            $stmt->bindStrValue('createDateTime_1E', $criteria['createDateTime']);
            $stmt->bindStrValue('aspitId_8', $this->getAspitID());
            $stmt->bindStrValue('aspitId_9', $this->getAspitID());
            $stmt->bindStrValue('aspitId_1B', $this->getAspitID());
            $stmt->bindStrValue('aspitId_1C', $this->getAspitID());
            $stmt->bindStrValue('aspitId_1D', $this->getAspitID());
            $stmt->bindStrValue('aspitId_1E', $this->getAspitID());
            if ($bushoCode !== "0" && $this->notEmpty($bushoCode)) {
                $stmt->bindIntValue('tenpoCode_4', $tenpoCode);
                $stmt->bindIntValue('bushoCode_1', $bushoCode);
                $stmt->bindIntValue('bushoCode_2', $bushoCode);
                $stmt->bindIntValue('bushoCode_5', $bushoCode);
                $stmt->bindIntValue('bushoCode_6', $bushoCode);
            }
        } else {
            $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
        }
        if ($this->notEmpty($bushoCode) && $bushoCode !== '0') {
            $stmt->bindIntValue('bushoCode_3', $bushoCode);
            $stmt->bindIntValue('bushoCode_4', $bushoCode);
        }
        if ($this->notEmpty($employeeCode)) {
            $stmt->bindIntValue('employeeCode_3', $employeeCode);
            $stmt->bindIntValue('employeeCode_4', $employeeCode);
        }
        if ($this->notEmpty($tenpoCode) && $criteria['hidSearchCondition'] === self::SEARCH_EMPLOYEE) {
            $stmt->bindIntValue('employeeCode_1', $employeeCode);
            $stmt->bindIntValue('employeeCode_2', $employeeCode);
        }
        return array_map(function ($row) {
            //「半休あり」を追加
            if ($row['社員区分'] === "0" || $row['半休表示'] === "1") {
                $row['半休あり'] = 1;
            } else {
                $row['半休あり'] = 0;
            }
            //「半日所定時間フラグ」を追加
            if ($row['社員区分'] === "0") {
                $row['半日所定時間フラグ'] = true;
            } else {
                switch ($row['半日所定時間PAﾌﾗｸﾞ_店舗']) {
                    case Tbf050Dao::HALF_DAY_WORK_PA_ON:
                        $row['半日所定時間フラグ'] = true;
                        break;
                    case Tbf050Dao::HALF_DAY_WORK_PA_OFF:
                        $row['半日所定時間フラグ'] = false;
                        break;
                    default:
                        if ($row['半日所定時間PAﾌﾗｸﾞ_FC企業'] === Tbf050Dao::HALF_DAY_WORK_PA_ON) {
                            $row['半日所定時間フラグ'] = true;
                        } else {
                            $row['半日所定時間フラグ'] = false;
                        }
                        break;
                }
            }
            //勤務区分セレクトの補足分を追加
            //店舗ごとの日付切替のずれにより未来日に種別:出勤のデータが存在するケースのため
            if ($row['勤務種別'] === '0') { //0:出勤
                $row['workKubunExtraOption'] = [
                    sprintf('%02d', $row['勤務区分']) . $row['勤務種別'] . sprintf('%02d', $row['勤務分類']) => $row['勤務区分名称']
                ];
            }
            return $row;
        }, $stmt->selectArrayData());
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード取得処理。勤怠詳細表示用のデータ。
     *
     * @param array $criteria 検索条件
     *                        [
     *                        'hidCreateDateTime'       =>'作成日時',
     *                        'hidKigyoCode'            =>'企業CD',
     *                        'hidSelectedEmployeeCode' =>'(選択)社員CD',
     *                        'hidSelectedTargetDate    =>'(選択)対象日付',
     *                        ]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiDetailInfo(array $criteria): array
    {
        //SQL構築
        $sql = '';
        $sql .= ' SELECT';
        $sql .= '  M_社員.表示用社員CD';
        $sql .= ' ,M_社員.社員CD';
        $sql .= ' ,M_社員.社員区分';
        $sql .= ' ,M_社員.氏名';
        $sql .= ' ,勤怠データ.作成日時';
        $sql .= ' ,勤怠データ.企業CD';
        $sql .= ' ,勤怠データ.年月日';
        $sql .= ' ,:workStartTime_1 AS 出勤時間';
        $sql .= ' ,:workEndTime_1 AS 退勤時間';
        $sql .= ' ,M_社員.交通費区分';
        $sql .= ' ,勤怠データ.社員交通費 AS 従業員交通費';
        $sql .= ' ,TMP_店舗別勤怠基本.交通費加算区分';
        $sql .= ' ,CASE WHEN 勤怠データ.交通費変更フラグ = 1 THEN 勤怠データ.自店交通費 ELSE';
        $sql .= '   CASE WHEN TMP_店舗別勤怠基本.交通費加算区分 = 0 AND ISNULL(他店舗応援有無.他店舗応援数, 0) > 0 THEN 0 ELSE';
        $sql .= '    CASE WHEN ISNULL(B_勤怠実績F.交通費, 0) = 0 OR B_勤怠実績F.勤務区分 = 2 OR 勤怠データ.対象ﾌﾗｸﾞ = 1 THEN 勤怠データ.自店交通費 ELSE B_勤怠実績F.交通費 END END END AS 自店交通費';
        $sql .= ' ,B_勤怠実績F.交通費';
        $sql .= ' ,B_勤怠実績F.交通費変更ﾌﾗｸﾞ';
        $sql .= ' ,勤怠データ.店舗CD';
        $sql .= ' ,M_店舗.店舗名称';
        $sql .= ' ,勤怠データ.部署CD';
        $sql .= ' ,M_部署.部署名称';
        $sql .= ' ,M_管理区分1.管理区分名称 AS 管理区分名称1';
        $sql .= ' ,M_管理区分2.管理区分名称 AS 管理区分名称2';
        $sql .= ' ,M_管理区分3.管理区分名称 AS 管理区分名称3';
        $sql .= ' ,M_社員.備考 AS 備考';
        $sql .= ' ,M_社員.応援区分';
        $sql .= ' ,CASE WHEN TMP_店舗別勤怠基本.応援時間まるめ適用区分 = 2 AND (CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.勤怠応援区分 ELSE TMP_店舗別勤怠基本.勤怠応援区分PA END) = 1 THEN TMP_店舗別勤怠基本.休憩時間まるめ分 ELSE TMP_店舗別勤怠基本.出勤時間まるめ分 END AS 入店時間まるめ';
        $sql .= ' ,CASE WHEN TMP_店舗別勤怠基本.応援時間まるめ適用区分 = 2 AND (CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.勤怠応援区分 ELSE TMP_店舗別勤怠基本.勤怠応援区分PA END) = 1 THEN TMP_店舗別勤怠基本.休憩時間まるめ分 ELSE TMP_店舗別勤怠基本.退勤時間まるめ分 END AS 退店時間まるめ';
        $sql .= ' ,ISNULL(応援データ.応援先店舗CD, 0) AS 応援先店舗CD';
        $sql .= ' ,ISNULL(応援データ.応援先部署CD, 0) AS 応援先部署CD';
        $sql .= ' ,M_店舗_応援.店舗名称 AS 応援店舗名称';
        $sql .= ' ,M_部署_応援.部署名称 AS 応援部署名称';
        $sql .= ' ,応援データ.出勤時間 AS 応援開始時間';
        $sql .= ' ,応援データ.退勤時間 AS 応援終了時間';
        $sql .= ' ,ISNULL(応援データ.ｶｳﾝﾄ1, 0) AS ｶｳﾝﾄ1';
        $sql .= ' ,ISNULL(応援データ.ｶｳﾝﾄ2, 0) AS ｶｳﾝﾄ2';
        $sql .= ' ,ISNULL(応援データ.ｶｳﾝﾄ3, 0) AS ｶｳﾝﾄ3';
        $sql .= ' ,ISNULL(応援データ.ｶｳﾝﾄ4, 0) AS ｶｳﾝﾄ4';
        $sql .= ' ,ISNULL(応援データ.ｶｳﾝﾄ5, 0) AS ｶｳﾝﾄ5';
        $sql .= ' ,応援データ.応援交通費変更フラグ AS 応援交通費変更フラグ';
        $sql .= ' ,CASE WHEN 応援データ.応援交通費変更フラグ = 1 OR 応援データ.応援交通費 > 0 THEN 応援データ.応援交通費 ELSE ISNULL(従業員別応援先店舗.応援交通費, 0) END AS 応援交通費';
        $sql .= ' ,CASE WHEN 応援データ.交通費支払元変更フラグ = 1 OR 応援データ.応援交通費 > 0 OR 勤怠データ.店舗CD = 応援データ.応援先店舗CD THEN 応援データ.交通費支払元 ELSE ISNULL(従業員別応援先店舗.交通費支払元, TMP_店舗別勤怠基本.交通費支払元) END AS 交通費支払元';
        $sql .= ' ,応援データ.応援交通費 AS 応援交通費_実績';
        $sql .= ' ,応援データ.交通費支払元 AS 交通費支払元_実績';
        $sql .= ' ,:workKubun_1 AS 分類';
        $sql .= ' ,CASE WHEN M_社員.社員区分 = 0 THEN TMP_店舗別勤怠基本.遅刻早退計算区分 WHEN M_社員.社員区分 = 1 THEN TMP_店舗別勤怠基本.遅刻早退計算区分P ELSE TMP_店舗別勤怠基本.遅刻早退計算区分A END AS 遅刻早退計算区分';
        $sql .= ' ,勤怠データ.遅刻早退時間';
        $sql .= ' ,TMP_店舗別勤怠基本.調整人件費使用数';
        $sql .= ' ,CASE WHEN TMP_店舗別勤怠基本.調整人件費1名称 = \'\' THEN \'調整人件費1\' ELSE TMP_店舗別勤怠基本.調整人件費1名称 END AS 調整人件費1名称';
        $sql .= ' ,CASE WHEN TMP_店舗別勤怠基本.調整人件費2名称 = \'\' THEN \'調整人件費2\' ELSE TMP_店舗別勤怠基本.調整人件費2名称 END AS 調整人件費2名称';
        $sql .= ' ,CASE WHEN TMP_店舗別勤怠基本.調整人件費3名称 = \'\' THEN \'調整人件費3\' ELSE TMP_店舗別勤怠基本.調整人件費3名称 END AS 調整人件費3名称';
        $sql .= ' ,ABS(ISNULL(勤怠データ.調整金額1, 0)) AS 調整金額1';
        $sql .= ' ,ABS(ISNULL(勤怠データ.調整金額2, 0)) AS 調整金額2';
        $sql .= ' ,ABS(ISNULL(勤怠データ.調整金額3, 0)) AS 調整金額3';
        $sql .= ' ,CASE WHEN ISNULL(勤怠データ.調整金額1, 0) >= 0 THEN 1 ELSE 2 END AS 支払徴収1';
        $sql .= ' ,CASE WHEN ISNULL(勤怠データ.調整金額2, 0) >= 0 THEN 1 ELSE 2 END AS 支払徴収2';
        $sql .= ' ,CASE WHEN ISNULL(勤怠データ.調整金額3, 0) >= 0 THEN 1 ELSE 2 END AS 支払徴収3';
        $sql .= ' FROM WB_勤怠実績ﾃﾞｰﾀ更新F AS 勤怠データ WITH(NOLOCK)';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.出勤時間';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.退勤時間';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ1';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ2';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ3';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ4';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ5';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.応援先部署CD';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費変更フラグ';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元変更フラグ';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元';
        $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 1';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_1';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_1';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_1) AS 応援データ';
        $sql .= ' ON 応援データ.企業CD = 勤怠データ.企業CD';
        $sql .= ' AND 応援データ.社員CD = 勤怠データ.社員CD';
        $sql .= ' AND 応援データ.年月日 = 勤怠データ.年月日';
        $sql .= ' LEFT JOIN M_社員 WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = 勤怠データ.企業CD';
        $sql .= ' AND M_社員.社員CD = 勤怠データ.社員CD';
        $sql .= ' LEFT JOIN M_店舗 WITH(NOLOCK)';
        $sql .= ' ON M_店舗.企業CD = 勤怠データ.企業CD';
        $sql .= ' AND M_店舗.店舗CD = 勤怠データ.店舗CD';
        $sql .= ' LEFT JOIN M_店舗 AS M_店舗_応援 WITH(NOLOCK)';
        $sql .= ' ON M_店舗_応援.企業CD = 応援データ.企業CD';
        $sql .= ' AND M_店舗_応援.店舗CD = 応援データ.応援先店舗CD';
        $sql .= ' LEFT JOIN M_部署 WITH(NOLOCK)';
        $sql .= ' ON M_部署.企業CD = 勤怠データ.企業CD';
        $sql .= ' AND M_部署.部署CD = 勤怠データ.部署CD';
        $sql .= ' LEFT JOIN M_部署 AS M_部署_応援 WITH(NOLOCK)';
        $sql .= ' ON M_部署_応援.企業CD = 応援データ.企業CD';
        $sql .= ' AND M_部署_応援.部署CD = 応援データ.応援先部署CD';
        $sql .= ' LEFT JOIN B_勤怠実績F WITH(NOLOCK)';
        $sql .= ' ON B_勤怠実績F.企業CD = 勤怠データ.企業CD';
        $sql .= ' AND B_勤怠実績F.社員CD = 勤怠データ.社員CD';
        $sql .= ' AND B_勤怠実績F.年月日 = 勤怠データ.年月日';
        $sql .= ' LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON TMP_店舗別勤怠基本.企業CD = 勤怠データ.企業CD';
        $sql .= ' AND TMP_店舗別勤怠基本.店舗CD = 勤怠データ.店舗CD';
        $sql .= ' LEFT JOIN M_企業修正 WITH(NOLOCK)';
        $sql .= ' ON M_企業修正.企業CD = 勤怠データ.企業CD';
        $sql .= ' LEFT JOIN M_勤怠基本_業態店舗 WITH(NOLOCK)';
        $sql .= ' ON M_勤怠基本_業態店舗.企業CD = 勤怠データ.企業CD';
        $sql .= ' AND M_勤怠基本_業態店舗.業態CD = 0';
        $sql .= ' AND M_勤怠基本_業態店舗.店舗CD = 勤怠データ.店舗CD';
        $sql .= ' AND M_勤怠基本_業態店舗.ｶｳﾝﾄ設定ﾌﾗｸﾞ = 1';
        $sql .= ' LEFT JOIN (';
        $sql .= $this->getSelectedOuenTenpoSubQuery('prefix', '1');
        $sql .= ' ) AS 従業員別応援先店舗';
        $sql .= ' ON 従業員別応援先店舗.企業CD = 応援データ.企業CD';
        $sql .= ' AND 従業員別応援先店舗.応援先店舗CD = 応援データ.応援先店舗CD';
        $sql .= ' AND 従業員別応援先店舗.社員CD = 応援データ.社員CD';
        $sql .= ' LEFT JOIN M_管理区分 AS M_管理区分1 WITH(NOLOCK)';
        $sql .= ' ON M_管理区分1.企業CD = M_社員.企業CD';
        $sql .= ' AND M_管理区分1.管理区分CD = M_社員.管理区分';
        $sql .= ' LEFT JOIN M_管理区分 AS M_管理区分2 WITH(NOLOCK)';
        $sql .= ' ON M_管理区分2.企業CD = M_社員.企業CD';
        $sql .= ' AND M_管理区分2.管理区分CD = M_社員.管理区分2';
        $sql .= ' LEFT JOIN M_管理区分 AS M_管理区分3 WITH(NOLOCK)';
        $sql .= ' ON M_管理区分3.企業CD = M_社員.企業CD';
        $sql .= ' AND M_管理区分3.管理区分CD = M_社員.管理区分3';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= '  ,COUNT(*) 他店舗応援数';
        $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_3';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_3';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 1';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_3';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_3';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_3';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD <> WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD';
        $sql .= '  GROUP BY 企業CD, 社員CD, 年月日';
        $sql .= ' ) AS 他店舗応援有無';
        $sql .= ' ON 応援データ.企業CD = 他店舗応援有無.企業CD';
        $sql .= ' AND 応援データ.社員CD = 他店舗応援有無.社員CD';
        $sql .= ' AND 応援データ.年月日 = 他店舗応援有無.年月日';
        $sql .= ' WHERE 勤怠データ.作成日時 = :createDateTime_2';
        $sql .= ' AND 勤怠データ.AspitID = :aspitId_2';
        $sql .= ' AND 勤怠データ.応援ﾌﾗｸﾞ = 0';
        $sql .= ' AND 勤怠データ.企業CD = :kigyoCode_2';
        $sql .= ' AND 勤怠データ.社員CD = :employeeCode_2';
        $sql .= ' AND 勤怠データ.年月日 = :nengappi_2';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, 'prefix', $criteria['hidKigyoCode'], $criteria['hidSelectedTargetDate'], $criteria['hidSelectedEmployeeCode'], '1');
        $stmt->bindStrValue('createDateTime_1', $criteria['hidCreateDateTime']);
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        $stmt->bindStrValue('createDateTime_3', $criteria['hidCreateDateTime']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $criteria['hidKigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $criteria['hidKigyoCode']);
        $stmt->bindIntValue('kigyoCode_3', $criteria['hidKigyoCode']);
        $stmt->bindIntValue('employeeCode_1', $criteria['hidSelectedEmployeeCode']);
        $stmt->bindIntValue('employeeCode_2', $criteria['hidSelectedEmployeeCode']);
        $stmt->bindIntValue('employeeCode_3', $criteria['hidSelectedEmployeeCode']);
        $stmt->bindStrValue('nengappi_1', $criteria['hidSelectedTargetDate']);
        $stmt->bindStrValue('nengappi_2', $criteria['hidSelectedTargetDate']);
        $stmt->bindStrValue('nengappi_3', $criteria['hidSelectedTargetDate']);
        $stmt->bindStrValue('workStartTime_1', $criteria['workStartTime_' . $criteria['hidSelectedIndex']]);
        $stmt->bindStrValue('workEndTime_1', $criteria['workEndTime_' . $criteria['hidSelectedIndex']]);
        if ($criteria['hidSelectedInputControl'] === '0' && !$criteria['hidSelectedIsFutureWorking']) {
            $stmt->bindStrValue('workKubun_1', ltrim(substr($criteria['workKubun_' . $criteria['hidSelectedIndex']], 3, 2), '0'));
        } else {
            $stmt->bindStrValue('workKubun_1', ltrim(substr($criteria['hidDefaultWorkKubun_' . $criteria['hidSelectedIndex']], 3, 2), '0'));
        }
        return $stmt->selectArrayData();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(勤怠データ1件と紐づく応援データn件を更新する)。
     *
     * @param array $insertData 入力データ
     * @return int            更新データ件数
     * @throws AspitException DBエラー発生時
     */
    public function saveWorkForKintaiResultUpdate(array $insertData): int
    {
        // [WB_勤怠実績ﾃﾞｰﾀ更新F]応援データ削除
        $this->logger->debug('Tbf050Dao->deleteWorkForKintaiResultUpdateForOuenData：[WB_勤怠実績ﾃﾞｰﾀ更新F]応援データ削除');
        $this->deleteWorkForKintaiResultUpdateForOuenData($insertData['hidCreateDateTime'], $insertData['hidKigyoCode'], $insertData['hidEmployeeCode'], $insertData['hidNengappi']);

        $count = 0;
        //応援データの件数分、登録処理を行う。(ただし応援先店舗が未設定の行は対象外とする)
        for ($i = 0; $i < $insertData['hidMeisaiCount']; $i++) {
            if ($insertData['ouenSakiTenpo_' . $i] !== "0") {
                $ouenData = [
                    'hidCreateDateTime'               => $insertData['hidCreateDateTime'],
                    'hidNengappi'                     => $insertData['hidNengappi'],
                    'hidTrafficCost'                  => $insertData['hidTrafficCost'],
                    'trafficCostAdditionKubun'        => $insertData['trafficCostAdditionKubun'],
                    'hidKigyoCode'                    => $insertData['hidKigyoCode'],
                    'hidEmployeeCode'                 => $insertData['hidEmployeeCode'],
                    'trafficCostModifyFlg'            => '0',
                    'ouenTrafficCostModifyFlg'        => $insertData['hidOuenTrafficCostModifyFlg_' . $i],
                    'ouenTrafficCostPaymentModifyFlg' => '0',
                    'ouenSakiTenpo'                   => $insertData['ouenSakiTenpo_' . $i],
                    'ouenSakiBusho'                   => $insertData['ouenSakiBusho_' . $i],
                    'ouenStartTime'                   => $insertData['ouenStartTime_' . $i],
                    'ouenEndTime'                     => $insertData['ouenEndTime_' . $i],
                    'hidOuenTrafficCost'              => $insertData['hidOuenTrafficCost_' . $i],
                    'ouenTrafficCostPayment'          => $insertData['hidOuenTrafficCostPayment_' . $i],
                    'count1'                          => $insertData['ouenCount1_' . $i],
                    'count2'                          => $insertData['ouenCount2_' . $i],
                    'count3'                          => $insertData['ouenCount3_' . $i],
                    'count4'                          => $insertData['ouenCount4_' . $i],
                    'count5'                          => $insertData['ouenCount5_' . $i]
                ];
                if (!$this->notEmpty($ouenData['count1'])) $ouenData['count1'] = "0";
                if (!$this->notEmpty($ouenData['count2'])) $ouenData['count2'] = "0";
                if (!$this->notEmpty($ouenData['count3'])) $ouenData['count3'] = "0";
                if (!$this->notEmpty($ouenData['count4'])) $ouenData['count4'] = "0";
                if (!$this->notEmpty($ouenData['count5'])) $ouenData['count5'] = "0";
                //自店交通費が変更された場合は「交通費変更フラグ」を変更する。
                if ($insertData['hidTrafficCostModifyFlg'] === "1") {
                    //[B_勤怠実績F].[交通費変更フラグ]が1の場合は、自店交通費が変更なしでも1に変更する。
                    $ouenData['trafficCostModifyFlg'] = "1";
                } else {
                    if ($insertData['hidTrafficCostDefault'] !== $insertData['trafficCost']) {
                        $ouenData['trafficCostModifyFlg'] = "1";
                    }
                }
                //応援交通費が変更された場合は「応援交通費変更フラグ」を変更する。
                if ($insertData['hidOuenTrafficCostDefault_' . $i] !== $insertData['hidOuenTrafficCost_' . $i]) {
                    $ouenData['ouenTrafficCostModifyFlg'] = "1";
                }
                //交通費支払元が変更された場合は「交通費支払元変更フラグ」を変更する。
                if ($insertData['hidOuenTrafficCostPaymentDefault_' . $i] !== $insertData['hidOuenTrafficCostPayment_' . $i]) {
                    $ouenData['ouenTrafficCostPaymentModifyFlg'] = "1";
                }
                // [WB_勤怠実績ﾃﾞｰﾀ更新F]応援データ登録
                $this->logger->debug('Tbf050Dao->insertWorkForKintaiResultUpdateForOuenData：[WB_勤怠実績ﾃﾞｰﾀ更新F]応援データ登録');
                $count += $this->insertWorkForKintaiResultUpdateForOuenData($ouenData);
            }
        }

        //勤怠データの更新を行う。
        $kintaiData = [
            'hidCreateDateTime'     => $insertData['hidCreateDateTime'],
            'hidNengappi'           => $insertData['hidNengappi'],
            'hidTrafficCost'        => $insertData['hidTrafficCost'],
            'hidKigyoCode'          => $insertData['hidKigyoCode'],
            'hidEmployeeCode'       => $insertData['hidEmployeeCode'],
            'trafficCostModifyFlg'  => '0',
            'lateEarlyTime'         => '0',
            'hidPersonnelExpenses1' => bcmul($insertData['hidPersonnelExpenses1'], ($insertData['personnelExpensesPayment1'] === '1') ? '1' : '-1'),
            'hidPersonnelExpenses2' => bcmul($insertData['hidPersonnelExpenses2'], ($insertData['personnelExpensesPayment2'] === '1') ? '1' : '-1'),
            'hidPersonnelExpenses3' => bcmul($insertData['hidPersonnelExpenses3'], ($insertData['personnelExpensesPayment3'] === '1') ? '1' : '-1'),
            'workKubunNormalFlg'    => $insertData['workKubunNormalFlg'],
            'ouenTime'              => $insertData['ouenTime'],
        ];
        //自店交通費が変更された場合は「交通費変更フラグ」を変更する。
        if ($insertData['hidTrafficCostModifyFlg'] === "1") {
            //[B_勤怠実績F].[交通費変更フラグ]が1の場合は、自店交通費が変更なしでも1に変更する。
            $kintaiData['trafficCostModifyFlg'] = "1";
        } else {
            if ($insertData['hidTrafficCostDefault'] !== $insertData['trafficCost']) {
                $kintaiData['trafficCostModifyFlg'] = "1";
            }
        }
        //遅刻早退時間をセットする。
        if ($this->notEmpty($insertData['lateEarly_Hour']) && $this->notEmpty($insertData['lateEarly_Minute'])) {
            $kintaiData['lateEarlyTime'] = $insertData['lateEarly_Hour'] . "." . sprintf('%02d', bcdiv($insertData['lateEarly_Minute'], '0.6'));
        }
        // [WB_勤怠実績ﾃﾞｰﾀ更新F]勤怠データ更新
        $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateForKintaiData：[WB_勤怠実績ﾃﾞｰﾀ更新F]勤怠データ更新');
        $count += $this->updateWorkForKintaiResultUpdateForKintaiData($kintaiData);

        return $count;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード削除処理(対象は応援データ)。
     *
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @param string $kigyoCode      [WB_勤怠実績ﾃﾞｰﾀ更新F].[企業CD]
     * @param string $employeeCode   [WB_勤怠実績ﾃﾞｰﾀ更新F].[社員CD]
     * @param string $nengappi       [WB_勤怠実績ﾃﾞｰﾀ更新F].[年月日]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteWorkForKintaiResultUpdateForOuenData(string $createDateTime, string $kigyoCode, string $employeeCode, string $nengappi): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F]
WHERE [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時] = :createDateTime
AND [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F].[AspitID] = :aspitId
AND [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F].[企業CD] = :kigyoCode
AND [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F].[社員CD] = :employeeCode
AND [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F].[年月日] = :nengappi
AND [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F].[応援ﾌﾗｸﾞ] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('nengappi', $nengappi);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]登録処理(対象は応援データ)。
     * ※交通費の計算について：以下にも同様の実装あり。修正時は対応漏れに注意。
     *   ・(タイムレコーダー) BaseDakokuDao.php insertWorkKintaiDataUpdate_for_preCallKickExeKintai2Batch()
     *   ・(勤怠共通バッチ)   Kintai2Lib\ItemClasses\ItemShainSetting.vb GetTrafficCostCalculate()
     *
     * @param array $ouenData   応援データ
     *                          [
     *                          'hidCreateDateTime'               =>'作成日時',
     *                          'hidNengappi'                     =>'年月日',
     *                          'ouenStartTime'                   =>'出勤時間',
     *                          'ouenEndTime'                     =>'退勤時間',
     *                          'count1'                          =>'ｶｳﾝﾄ1',
     *                          'count2'                          =>'ｶｳﾝﾄ2',
     *                          'count3'                          =>'ｶｳﾝﾄ3',
     *                          'count4'                          =>'ｶｳﾝﾄ4',
     *                          'count5'                          =>'ｶｳﾝﾄ5',
     *                          'ouenSakiTenpo'                   =>'応援先店舗CD',
     *                          'ouenSakiBusho'                   =>'応援先部署CD',
     *                          'hidOuenTrafficCost'              =>'応援交通費',
     *                          'ouenTrafficCostPayment'          =>'交通費支払元',
     *                          'hidTrafficCost'                  =>'自店交通費',
     *                          'trafficCostAdditionKubun'        =>'交通費加算区分',
     *                          'trafficCostModifyFlg'            =>'交通費変更フラグ',
     *                          'ouenTrafficCostModifyFlg'        =>'応援交通費変更フラグ',
     *                          'ouenTrafficCostPaymentModifyFlg' =>'交通費支払元変更フラグ',
     *                          'hidKigyoCode'                    =>'企業CD',
     *                          'hidEmployeeCode'                 =>'社員CD',
     *                          ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertWorkForKintaiResultUpdateForOuenData(array $ouenData): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO WB_勤怠実績ﾃﾞｰﾀ更新F
(作成日時
,AspitID
,対象ﾌﾗｸﾞ
,応援ﾌﾗｸﾞ
,企業CD
,社員CD
,社員区分
,氏名
,年月日
,適用区分
,店舗CD
,部署CD
,業態CD
,出勤時間
,退勤時間
,ｶｳﾝﾄ1
,ｶｳﾝﾄ2
,ｶｳﾝﾄ3
,ｶｳﾝﾄ4
,ｶｳﾝﾄ5
,応援区分
,応援先店舗CD
,応援先部署CD
,応援先業態CD
,応援先FCｵｰﾅｰ企業CD
,応援交通費
,交通費支払元
,交通費区分
,社員交通費
,自店交通費
,交通費加算区分
,修正ﾌﾗｸﾞ
,交通費変更フラグ
,応援交通費変更フラグ
,交通費支払元変更フラグ
,表示用社員CD
,ﾕｰｻﾞID
)
SELECT
 :createDateTime AS 作成日時
,:aspitId AS AspitID
,1 AS 対象ﾌﾗｸﾞ
,1 AS 応援ﾌﾗｸﾞ
,M_社員.企業CD
,M_社員.社員CD
,M_社員.社員区分
,M_社員.氏名
,:nengappi_1 AS 年月日
,ISNULL(TMP_日別店舗別単価時間設定.適用区分, 0) AS 適用区分
,CASE WHEN M_社員.新店舗開始日 <= :nengappi_2 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END AS 店舗CD
,CASE WHEN M_社員.新店舗開始日 <= :nengappi_3 THEN M_社員.新部署CD ELSE M_社員.部署CD END AS 部署CD
,M_店舗.業態CD
,:workStartTime AS 出勤時間
,:workEndTime AS 退勤時間
,:count1 AS ｶｳﾝﾄ1
,:count2 AS ｶｳﾝﾄ2
,:count3 AS ｶｳﾝﾄ3
,:count4 AS ｶｳﾝﾄ4
,:count5 AS ｶｳﾝﾄ5
,M_社員.応援区分
,:ouenSakiTenpoCode AS 応援先店舗CD
,:ouenSakiBushoCode AS 応援先部署CD
,応援先情報.業態CD
,応援先情報.FCｵｰﾅｰ企業CD
,:ouenTrafficCost AS 応援交通費
,:ouenTrafficCostPayment AS 交通費支払元
,M_社員.交通費区分
,CASE WHEN M_社員.交通費適用区分 = 2
 THEN CEILING((CASE WHEN TMP_店舗別勤怠基本.ﾏｲｶｰ交通費単価切替日 > :nengappi_4 THEN TMP_店舗別勤怠基本.ﾘｯﾀｰ旧単価 ELSE TMP_店舗別勤怠基本.ﾘｯﾀｰ新単価 END) * M_社員.通勤距離 / (CASE WHEN TMP_店舗別勤怠基本.走行距離 = 0 THEN 1 ELSE TMP_店舗別勤怠基本.走行距離 END))
 ELSE (CASE WHEN M_社員.新交通費開始日 <= :nengappi_5 THEN M_社員.新交通費 ELSE M_社員.交通費 END)
 END AS 社員交通費
,:trafficCost AS 自店交通費
,:trafficCostAdditionKubun AS 交通費加算区分
,0 AS 修正ﾌﾗｸﾞ
,:trafficCostModifyFlg AS 交通費変更フラグ
,:ouenTrafficCostModifyFlg AS 応援交通費変更フラグ
,:ouenTrafficCostPaymentModifyFlg AS 交通費支払元変更フラグ
,M_社員.表示用社員CD
,:userId AS ﾕｰｻﾞID
FROM M_社員 WITH(NOLOCK)
LEFT JOIN
(SELECT
  M_店舗.企業CD
 ,M_店舗.業態CD
 ,M_店舗.FCｵｰﾅｰ企業CD
 FROM M_店舗 WITH(NOLOCK)
 WHERE M_店舗.企業CD = :kigyoCode_1
 AND M_店舗.店舗CD = :tenpoCode_1) AS 応援先情報
ON M_社員.企業CD = 応援先情報.企業CD
LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
ON M_社員.企業CD = TMP_店舗別勤怠基本.企業CD
AND M_社員.店舗CD = TMP_店舗別勤怠基本.店舗CD
LEFT JOIN M_店舗 WITH(NOLOCK)
ON M_店舗.企業CD = M_社員.企業CD
AND M_店舗.店舗CD = CASE WHEN M_社員.新店舗開始日 <= :nengappi_6 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END
LEFT JOIN TMP_日別店舗別単価時間設定 WITH(NOLOCK)
ON TMP_日別店舗別単価時間設定.企業CD = M_社員.企業CD
AND TMP_日別店舗別単価時間設定.店舗CD = M_社員.店舗CD
AND TMP_日別店舗別単価時間設定.年月日 = :nengappi_7
WHERE M_社員.企業CD = :kigyoCode_2
AND M_社員.社員CD = :employeeCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $ouenData['hidCreateDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('nengappi_1', $ouenData['hidNengappi']);
        $stmt->bindStrValue('nengappi_2', $ouenData['hidNengappi']);
        $stmt->bindStrValue('nengappi_3', $ouenData['hidNengappi']);
        $stmt->bindStrValue('nengappi_4', $ouenData['hidNengappi']);
        $stmt->bindStrValue('nengappi_5', $ouenData['hidNengappi']);
        $stmt->bindStrValue('nengappi_6', $ouenData['hidNengappi']);
        $stmt->bindStrValue('nengappi_7', $ouenData['hidNengappi']);
        $stmt->bindStrValue('workStartTime', $ouenData['ouenStartTime']);
        $stmt->bindStrValue('workEndTime', $ouenData['ouenEndTime']);
        $stmt->bindIntValue('count1', $ouenData['count1']);
        $stmt->bindIntValue('count2', $ouenData['count2']);
        $stmt->bindIntValue('count3', $ouenData['count3']);
        $stmt->bindIntValue('count4', $ouenData['count4']);
        $stmt->bindIntValue('count5', $ouenData['count5']);
        $stmt->bindIntValue('ouenSakiTenpoCode', $ouenData['ouenSakiTenpo']);
        $stmt->bindIntValue('ouenSakiBushoCode', $ouenData['ouenSakiBusho']);
        $stmt->bindIntValue('ouenTrafficCost', $ouenData['hidOuenTrafficCost']);
        $stmt->bindIntValue('ouenTrafficCostPayment', $ouenData['ouenTrafficCostPayment']);
        $stmt->bindIntValue('trafficCost', $ouenData['hidTrafficCost']);
        $stmt->bindIntValue('trafficCostAdditionKubun', $ouenData['trafficCostAdditionKubun']);
        $stmt->bindIntValue('trafficCostModifyFlg', $ouenData['trafficCostModifyFlg']);
        $stmt->bindIntValue('ouenTrafficCostModifyFlg', $ouenData['ouenTrafficCostModifyFlg']);
        $stmt->bindIntValue('ouenTrafficCostPaymentModifyFlg', $ouenData['ouenTrafficCostPaymentModifyFlg']);
        $stmt->bindIntValue('kigyoCode_1', $ouenData['hidKigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $ouenData['hidKigyoCode']);
        $stmt->bindIntValue('tenpoCode_1', $ouenData['ouenSakiTenpo']);
        $stmt->bindIntValue('employeeCode_1', $ouenData['hidEmployeeCode']);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(対象は勤怠データ)。
     *
     * @param array $kintaiData 勤怠データ
     *                          [
     *                          'hidTrafficCost'                 =>'自店交通費',
     *                          'trafficCostModifyFlg'           =>'交通費変更フラグ',
     *                          'lateEarlyTime'                  =>'遅刻早退時間',
     *                          'hidPersonnelExpenses1'          =>'調整金額1',
     *                          'hidPersonnelExpenses2'          =>'調整金額2',
     *                          'hidPersonnelExpenses3'          =>'調整金額3',
     *                          'hidCreateDateTime'              =>'作成日時',
     *                          'hidKigyoCode'                   =>'企業CD',
     *                          'hidEmployeeCode'                =>'社員CD',
     *                          'hidNengappi'                    =>'年月日',
     *                          'workKubunNormalFlg'             =>'勤務区分通常変更フラグ',
     *                          ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateForKintaiData(array $kintaiData): int
    {
        //SQL構築
        $sql = '';
        $sql .= ' UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET';
        $sql .= '  対象ﾌﾗｸﾞ = 1';
        $sql .= ' ,自店交通費 = :trafficCost';
        $sql .= ' ,交通費変更フラグ = :trafficCostModifyFlg';
        $sql .= ' ,遅刻早退時間 = :lateEarlyTime';
        $sql .= ' ,調整金額1 = :personnelExpenses1';
        $sql .= ' ,調整金額2 = :personnelExpenses2';
        $sql .= ' ,調整金額3 = :personnelExpenses3';
        if ($kintaiData['workKubunNormalFlg'] === "1") {
            $sql .= ' ,勤務区分 = 0';
        }
        $sql .= ' ,応援時間 = :ouenTime';
        $sql .= ' ,応援ﾃﾞｰﾀﾌﾗｸﾞ = :ouenDataFlg';
        $sql .= ' WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('trafficCost', $kintaiData['hidTrafficCost']);
        $stmt->bindIntValue('trafficCostModifyFlg', $kintaiData['trafficCostModifyFlg']);
        $stmt->bindDecValue('lateEarlyTime', $kintaiData['lateEarlyTime']);
        if ($this->notEmpty($kintaiData['hidPersonnelExpenses1'])) {
            $stmt->bindIntValue('personnelExpenses1', $kintaiData['hidPersonnelExpenses1']);
        } else {
            $stmt->bindIntValue('personnelExpenses1', 0);
        }
        if ($this->notEmpty($kintaiData['hidPersonnelExpenses2'])) {
            $stmt->bindIntValue('personnelExpenses2', $kintaiData['hidPersonnelExpenses2']);
        } else {
            $stmt->bindIntValue('personnelExpenses2', 0);
        }
        if ($this->notEmpty($kintaiData['hidPersonnelExpenses3'])) {
            $stmt->bindIntValue('personnelExpenses3', $kintaiData['hidPersonnelExpenses3']);
        } else {
            $stmt->bindIntValue('personnelExpenses3', 0);
        }
        $stmt->bindDecValue('ouenTime', $kintaiData['ouenTime']);
        if ($kintaiData['ouenTime'] === '0' || !$this->notEmpty($kintaiData['ouenTime'])) {
            $stmt->bindIntValue('ouenDataFlg', '0');
        } else {
            $stmt->bindIntValue('ouenDataFlg', '1');
        }
        $stmt->bindStrValue('createDateTime', $kintaiData['hidCreateDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kintaiData['hidKigyoCode']);
        $stmt->bindIntValue('employeeCode', $kintaiData['hidEmployeeCode']);
        $stmt->bindStrValue('nengappi', $kintaiData['hidNengappi']);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [E_勤怠F]レコード取得処理。
     * シフトから遅刻早退時間の計算に必要なデータを取得する。
     *
     * @param string $workStartTime 出勤時間
     * @param string $workEndTime   退勤時間
     * @param string $kigyoCode     [E_勤怠F].[企業CD]
     * @param string $employeeCode  [E_勤怠F].[社員CD]
     * @param string $nengappi      [E_勤怠F].[年月日]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectLateEarlyInfoByShift(string $workStartTime, string $workEndTime, string $kigyoCode, string $employeeCode, string $nengappi): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 E_勤怠F.出勤時間 AS シフト出勤時間
,E_勤怠F.退勤時間 AS シフト退勤時間
,:workStartTime AS 出勤時間
,:workEndTime AS 退勤時間
FROM E_勤怠F WITH(NOLOCK)
WHERE E_勤怠F.企業CD = :kigyoCode
AND E_勤怠F.社員CD = :employeeCode
AND E_勤怠F.年月日 = :nengappi
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('workStartTime', $workStartTime);
        $stmt->bindStrValue('workEndTime', $workEndTime);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('nengappi', $nengappi);
        try {
            $lateEarlyInfo = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す(呼出元で判断する)
            $lateEarlyInfo = array();
        }
        return $lateEarlyInfo;
    }

    /**
     * [M_社員]レコード取得処理。
     * 勤怠基本情報から遅刻早退時間の計算に必要なデータを取得する。
     *
     * @param string $workStartTime  出勤時間
     * @param string $workEndTime    退勤時間
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @param string $kigyoCode      [WB_勤怠実績ﾃﾞｰﾀ更新F].[企業CD]
     * @param string $employeeCode   [WB_勤怠実績ﾃﾞｰﾀ更新F].[社員CD]
     * @param string $nengappi       [WB_勤怠実績ﾃﾞｰﾀ更新F].[年月日]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectLateEarlyInfoByKintaiBaseConfig(string $workStartTime, string $workEndTime, string $createDateTime, string $kigyoCode, string $employeeCode, string $nengappi): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE WHEN 出退勤時間.曜日CD = 1 THEN 出退勤時間.基本開始時間0
      WHEN 出退勤時間.曜日CD = 2 THEN 出退勤時間.基本開始時間1
      WHEN 出退勤時間.曜日CD = 3 THEN 出退勤時間.基本開始時間2
      WHEN 出退勤時間.曜日CD = 4 THEN 出退勤時間.基本開始時間3
      WHEN 出退勤時間.曜日CD = 5 THEN 出退勤時間.基本開始時間4
      WHEN 出退勤時間.曜日CD = 6 THEN 出退勤時間.基本開始時間5
      WHEN 出退勤時間.曜日CD = 7 THEN 出退勤時間.基本開始時間6
      WHEN 出退勤時間.曜日CD = 8 THEN 出退勤時間.基本開始時間7
 END AS 基本開始時間
,CASE WHEN 出退勤時間.曜日CD = 1 THEN 出退勤時間.基本終了時間0
      WHEN 出退勤時間.曜日CD = 2 THEN 出退勤時間.基本終了時間1
      WHEN 出退勤時間.曜日CD = 3 THEN 出退勤時間.基本終了時間2
      WHEN 出退勤時間.曜日CD = 4 THEN 出退勤時間.基本終了時間3
      WHEN 出退勤時間.曜日CD = 5 THEN 出退勤時間.基本終了時間4
      WHEN 出退勤時間.曜日CD = 6 THEN 出退勤時間.基本終了時間5
      WHEN 出退勤時間.曜日CD = 7 THEN 出退勤時間.基本終了時間6
      WHEN 出退勤時間.曜日CD = 8 THEN 出退勤時間.基本終了時間7
 END AS 基本終了時間
,:workStartTime AS 出勤時間
,:workEndTime AS 退勤時間
FROM
(SELECT
  CASE WHEN M_祝祭日.年月日 IS NOT NULL THEN 8 ELSE DatePart(WEEKDAY, WB_勤怠実績ﾃﾞｰﾀ更新F.年月日) END AS 曜日CD
 ,M_社員.基本開始時間0
 ,M_社員.基本終了時間0
 ,M_社員.基本開始時間1
 ,M_社員.基本終了時間1
 ,M_社員.基本開始時間2
 ,M_社員.基本終了時間2
 ,M_社員.基本開始時間3
 ,M_社員.基本終了時間3
 ,M_社員.基本開始時間4
 ,M_社員.基本終了時間4
 ,M_社員.基本開始時間5
 ,M_社員.基本終了時間5
 ,M_社員.基本開始時間6
 ,M_社員.基本終了時間6
 ,M_社員.基本開始時間7
 ,M_社員.基本終了時間7
 FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
 INNER JOIN M_社員 WITH(NOLOCK)
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = M_社員.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = M_社員.社員CD
 LEFT JOIN M_祝祭日 WITH(NOLOCK)
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = M_祝祭日.年月日
 WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi) AS 出退勤時間
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('workStartTime', $workStartTime);
        $stmt->bindStrValue('workEndTime', $workEndTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('nengappi', $nengappi);
        try {
            $lateEarlyInfo = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す(呼出元で判断する)
            $lateEarlyInfo = array();
        }
        return $lateEarlyInfo;
    }

    /**
     * [M_変形労働ﾊﾟﾀｰﾝ]レコード取得処理。
     * 変形労働の場合に遅刻早退時間の計算に必要なデータを取得する。
     *
     * @param string $workStartTime  出勤時間
     * @param string $workEndTime    退勤時間
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @param string $kigyoCode      [WB_勤怠実績ﾃﾞｰﾀ更新F].[企業CD]
     * @param string $employeeCode   [WB_勤怠実績ﾃﾞｰﾀ更新F].[社員CD]
     * @param string $nengappi       [WB_勤怠実績ﾃﾞｰﾀ更新F].[年月日]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectLateEarlyInfoByModifiedWork(string $workStartTime, string $workEndTime, string $createDateTime, string $kigyoCode, string $employeeCode, string $nengappi): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE WHEN ISNULL(M_変形労働ﾊﾟﾀｰﾝ.日労働時間留学生, 0) > 0
       AND M_変形労働基本設定.留学生管理区分 > 0
       AND M_変形労働基本設定.留学生管理区分 IN (M_社員.管理区分, M_社員.管理区分2, M_社員.管理区分3)
      THEN M_変形労働ﾊﾟﾀｰﾝ.日労働時間留学生
      WHEN M_社員.社員区分 = 0
      THEN M_変形労働ﾊﾟﾀｰﾝ.日労働時間
      ELSE M_変形労働ﾊﾟﾀｰﾝ.日労働時間PA
 END AS 日労働時間
,:workStartTime AS 出勤時間
,:workEndTime AS 退勤時間
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
INNER JOIN M_社員 WITH(NOLOCK)
ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = M_社員.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = M_社員.社員CD
INNER JOIN M_店舗 WITH(NOLOCK)
ON M_店舗.企業CD = M_社員.企業CD
AND M_店舗.店舗CD = CASE WHEN M_社員.新店舗開始日 <= :nengappi_1 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END
LEFT JOIN M_変形労働基本設定 WITH(NOLOCK)
ON M_社員.企業CD = M_変形労働基本設定.企業CD
LEFT JOIN M_変形労働ﾊﾟﾀｰﾝ選択 AS M_変形労働ﾊﾟﾀｰﾝ選択_業態 WITH(NOLOCK)
ON M_社員.企業CD = M_変形労働ﾊﾟﾀｰﾝ選択_業態.企業CD
AND M_変形労働ﾊﾟﾀｰﾝ選択_業態.業態CD = M_店舗.業態CD
AND M_変形労働ﾊﾟﾀｰﾝ選択_業態.店舗CD = 0
LEFT JOIN M_変形労働ﾊﾟﾀｰﾝ選択 AS M_変形労働ﾊﾟﾀｰﾝ選択_店舗 WITH(NOLOCK)
ON M_社員.企業CD = M_変形労働ﾊﾟﾀｰﾝ選択_店舗.企業CD
AND M_変形労働ﾊﾟﾀｰﾝ選択_店舗.業態CD = 0
AND M_変形労働ﾊﾟﾀｰﾝ選択_店舗.店舗CD = M_店舗.店舗CD
LEFT JOIN M_変形労働ﾊﾟﾀｰﾝ WITH(NOLOCK)
ON M_社員.企業CD = M_変形労働ﾊﾟﾀｰﾝ.企業CD
AND M_変形労働ﾊﾟﾀｰﾝ.変形労働ﾊﾟﾀｰﾝCD =
 CASE WHEN ISNULL(M_社員.変形労働ﾊﾟﾀｰﾝCD, 0) > 0 THEN M_社員.変形労働ﾊﾟﾀｰﾝCD
      WHEN ISNULL(M_変形労働ﾊﾟﾀｰﾝ選択_店舗.変形労働ﾊﾟﾀｰﾝCD, 0) > 0 THEN M_変形労働ﾊﾟﾀｰﾝ選択_店舗.変形労働ﾊﾟﾀｰﾝCD
      WHEN ISNULL(M_変形労働ﾊﾟﾀｰﾝ選択_業態.変形労働ﾊﾟﾀｰﾝCD, 0) > 0 THEN M_変形労働ﾊﾟﾀｰﾝ選択_業態.変形労働ﾊﾟﾀｰﾝCD
      ELSE 0
 END
AND M_変形労働基本設定.変形労働種別 <> 1
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 BETWEEN M_変形労働基本設定.月変形適用開始日 AND M_変形労働基本設定.月変形適用終了日
WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime
AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId
AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('workStartTime', $workStartTime);
        $stmt->bindStrValue('workEndTime', $workEndTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('nengappi_1', $nengappi);
        $stmt->bindStrValue('nengappi_2', $nengappi);
        try {
            $lateEarlyInfo = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す(呼出元で判断する)
            $lateEarlyInfo = array();
        }
        return $lateEarlyInfo;
    }

    /**
     * [M_所定時間設定]レコード取得処理。
     * 所定労働の場合に遅刻早退時間の計算に必要なデータを取得する。
     *
     * @param string $workStartTime  出勤時間
     * @param string $workEndTime    退勤時間
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @param string $kigyoCode      [WB_勤怠実績ﾃﾞｰﾀ更新F].[企業CD]
     * @param string $employeeCode   [WB_勤怠実績ﾃﾞｰﾀ更新F].[社員CD]
     * @param string $nengappi       [WB_勤怠実績ﾃﾞｰﾀ更新F].[年月日]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectLateEarlyInfoByPrescribedWork(string $workStartTime, string $workEndTime, string $createDateTime, string $kigyoCode, string $employeeCode, string $nengappi): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE WHEN ISNULL(日所定時間_従業員, 0) > 0 THEN 日所定時間_従業員
      WHEN ISNULL(日所定時間_店舗,   0) > 0 THEN 日所定時間_店舗
      WHEN ISNULL(日所定時間_FC企業, 0) > 0 THEN 日所定時間_FC企業
      WHEN ISNULL(日所定時間_業態,   0) > 0 THEN 日所定時間_業態
      WHEN ISNULL(日所定時間_企業,   0) > 0 THEN 日所定時間_企業
 END AS 日所定時間
,CASE WHEN ISNULL(日所定時間_従業員,   0) > 0 THEN 日所定時間_従業員
      WHEN ISNULL(日所定時間PA_店舗,   0) > 0 THEN 日所定時間PA_店舗
      WHEN ISNULL(日所定時間PA_FC企業, 0) > 0 THEN 日所定時間PA_FC企業
      WHEN ISNULL(日所定時間PA_業態,   0) > 0 THEN 日所定時間PA_業態
      WHEN ISNULL(日所定時間PA_企業,   0) > 0 THEN 日所定時間PA_企業
 END AS 日所定時間PA
,:workStartTime AS 出勤時間
,:workEndTime AS 退勤時間
FROM
(SELECT
  M_社員.所定時間 AS 日所定時間_従業員
 ,M_所定時間設定_企業.日所定時間     AS 日所定時間_企業
 ,M_所定時間設定_企業.日所定時間PA   AS 日所定時間PA_企業
 ,M_所定時間設定_業態.日所定時間     AS 日所定時間_業態
 ,M_所定時間設定_業態.日所定時間PA   AS 日所定時間PA_業態
 ,M_所定時間設定_FC企業.日所定時間   AS 日所定時間_FC企業
 ,M_所定時間設定_FC企業.日所定時間PA AS 日所定時間PA_FC企業
 ,M_所定時間設定_店舗.日所定時間     AS 日所定時間_店舗
 ,M_所定時間設定_店舗.日所定時間PA   AS 日所定時間PA_店舗
 FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
 INNER JOIN M_社員 WITH(NOLOCK)
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = M_社員.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = M_社員.社員CD
 INNER JOIN M_店舗 WITH(NOLOCK)
 ON M_店舗.企業CD = M_社員.企業CD
 AND M_店舗.店舗CD = CASE WHEN M_社員.新店舗開始日 <= :nengappi_1 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END
 LEFT JOIN M_所定時間設定 AS M_所定時間設定_企業 WITH(NOLOCK)
 ON M_社員.企業CD = M_所定時間設定_企業.企業CD
 AND M_所定時間設定_企業.業態CD = 0
 AND M_所定時間設定_企業.店舗CD = 0
 LEFT JOIN M_所定時間設定 AS M_所定時間設定_業態 WITH(NOLOCK)
 ON M_社員.企業CD = M_所定時間設定_業態.企業CD
 AND M_所定時間設定_業態.業態CD = M_店舗.業態CD
 AND M_所定時間設定_業態.店舗CD = 0
 LEFT JOIN [M_企業修正] AS FC設定 WITH(NOLOCK)
 ON FC設定.企業CD = M_店舗.FCｵｰﾅｰ企業CD
 AND FC設定.[ＦＣ店舗設定] = 1
 LEFT JOIN M_所定時間設定 AS M_所定時間設定_FC企業 WITH(NOLOCK)
 ON M_所定時間設定_FC企業.企業CD = ISNULL(FC設定.企業CD, 0)
 AND M_所定時間設定_FC企業.業態CD = 0
 AND M_所定時間設定_FC企業.店舗CD = 0
 LEFT JOIN M_所定時間設定 AS M_所定時間設定_店舗 WITH(NOLOCK)
 ON M_社員.企業CD = M_所定時間設定_店舗.企業CD
 AND M_所定時間設定_店舗.業態CD = 0
 AND M_所定時間設定_店舗.店舗CD = M_店舗.店舗CD
 WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_2) AS 勤怠時間情報
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('workStartTime', $workStartTime);
        $stmt->bindStrValue('workEndTime', $workEndTime);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('nengappi_1', $nengappi);
        $stmt->bindStrValue('nengappi_2', $nengappi);
        try {
            $lateEarlyInfo = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す(呼出元で判断する)
            $lateEarlyInfo = array();
        }
        return $lateEarlyInfo;
    }

    /**
     * [M_店舗]レコード取得処理。
     * 店舗確認を実行する企業、店舗のデータを取得する。
     *
     * @param string $kigyoCode [M_店舗].[企業CD]
     * @param string $isTenpo   店舗ログイン判定
     * @param string $fcmode    FCログイン判定
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectTenpoCheckInfo(string $kigyoCode, string $isTenpo, string $fcmode): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' SELECT';
        $sql .= '  対象店舗.所属企業CD';
        $sql .= ' ,対象店舗.表示企業CD';
        $sql .= ' ,対象店舗.店舗CD';
        $sql .= ' ,対象店舗.店舗名称';
        $sql .= ' ,対象店舗.勤怠確認区分';
        $sql .= ' ,CASE WHEN ISNULL(B_勤怠実績確認F.月度, \'\') = \'\' AND ISNULL(B_勤怠実績確認F.月度PA, \'\') = \'\' THEN \'\'';
        $sql .= '       WHEN ISNULL(B_勤怠実績確認F.月度, \'\') <> \'\' AND ISNULL(B_勤怠実績確認F.月度PA, \'\') = \'\' THEN B_勤怠実績確認F.月度';
        $sql .= '       WHEN ISNULL(B_勤怠実績確認F.月度, \'\') = \'\' AND ISNULL(B_勤怠実績確認F.月度PA, \'\') <> \'\' THEN B_勤怠実績確認F.月度PA';
        $sql .= '       ELSE Left(CONVERT(VARCHAR, Dateadd(month, 1, (CASE WHEN B_勤怠実績確認F.月度 < B_勤怠実績確認F.月度PA THEN B_勤怠実績確認F.月度 ELSE B_勤怠実績確認F.月度PA END) + \'/01\'), 111), 7) END AS 月度';
        $sql .= ' ,CASE WHEN ISNULL(B_勤怠実績確認F.確認日時, \'\') = \'\' THEN 0 WHEN ISNULL(B_勤怠実績確認F.確認日時PA, \'\') = \'\' OR B_勤怠実績確認F.月度 > B_勤怠実績確認F.月度PA THEN 1 ELSE 0 END AS 確認日時表示ﾌﾗｸﾞ';
        $sql .= ' ,CASE WHEN ISNULL(B_勤怠実績確認F.確認日時PA, \'\') = \'\' THEN 0 WHEN ISNULL(B_勤怠実績確認F.確認日時, \'\') = \'\' OR B_勤怠実績確認F.月度 < B_勤怠実績確認F.月度PA THEN 1 ELSE 0 END AS 確認日時PA表示ﾌﾗｸﾞ';
        $sql .= ' ,0 AS 店舗数';
        $sql .= ' ,TMP_店舗別勤怠基本.勤怠確認ｴﾗｰﾌﾗｸﾞ';
        $sql .= ' FROM';
        $sql .= ' (SELECT';
        $sql .= '   M_店舗.企業CD AS 所属企業CD';
        $sql .= '  ,CASE WHEN FC企業修正.企業CD IS NULL THEN ISNULL(企業修正.企業CD, 0) ELSE FC企業修正.企業CD END AS 表示企業CD';
        $sql .= '  ,M_店舗.店舗CD';
        $sql .= '  ,M_店舗.店舗名称';
        $sql .= '  ,CASE WHEN FC企業修正.企業CD IS NULL THEN ISNULL(企業修正.勤怠確認区分, 0) ELSE FC企業修正.勤怠確認区分 END AS 勤怠確認区分';
        $sql .= '  FROM';
        $sql .= '  (SELECT';
        $sql .= '    M_店舗.企業CD';
        $sql .= '   ,M_店舗.店舗CD';
        $sql .= '   ,M_店舗.FCｵｰﾅｰ企業CD';
        $sql .= '   ,M_店舗.店舗名称';
        $sql .= '   FROM M_店舗 WITH(NOLOCK)';
        $sql .= '   LEFT JOIN M_店舗詳細 WITH(NOLOCK)';
        $sql .= '   ON M_店舗.企業CD = M_店舗詳細.企業CD';
        $sql .= '   AND M_店舗.店舗CD = M_店舗詳細.店舗CD';
        $sql .= '   LEFT JOIN M_企業修正 WITH(NOLOCK)';
        $sql .= '   ON M_店舗.企業CD = M_企業修正.企業CD';
        $sql .= '   WHERE M_店舗.企業CD = :kigyoCode_1';
        if ($isTenpo === "1") {
            $sql .= '   AND M_店舗.店舗CD = :tenpoCode_1';
        }
        if ($fcmode === "1") {
            $sql .= '   AND M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_2';
        }
        $sql .= '   AND (CASE WHEN M_店舗詳細.ASPITﾃﾞｰﾀ終了日付 <> \'9999/99/99\'';
        $sql .= '             THEN CONVERT(VARCHAR, DATEADD(MONTH, M_企業修正.終了店舗表示期間, M_店舗詳細.ASPITﾃﾞｰﾀ終了日付), 111)';
        $sql .= '             ELSE \'9999/99/99\' END) >= CONVERT(VARCHAR, GETDATE(), 111)) AS M_店舗';
        $sql .= '  LEFT JOIN';
        $sql .= '  (SELECT';
        $sql .= '    M_企業.企業CD';
        $sql .= '   ,M_企業修正.勤怠確認区分';
        $sql .= '   FROM M_企業 WITH(NOLOCK)';
        $sql .= '   INNER JOIN M_企業修正 WITH(NOLOCK)';
        $sql .= '   ON M_企業.企業CD = M_企業修正.企業CD';
        $sql .= '   WHERE M_企業.企業CD = :kigyoCode_3) AS 企業修正';
        $sql .= '  ON M_店舗.企業CD = 企業修正.企業CD';
        $sql .= '  LEFT JOIN';
        $sql .= '  (SELECT';
        $sql .= '    M_企業.企業CD';
        $sql .= '   ,M_企業修正.勤怠確認区分';
        $sql .= '   FROM M_企業 WITH(NOLOCK)';
        $sql .= '   INNER JOIN M_企業修正 WITH(NOLOCK)';
        $sql .= '   ON M_企業.企業CD = M_企業修正.企業CD';
        $sql .= '   WHERE ＦＣ店舗設定 = 1) AS FC企業修正';
        $sql .= '   ON M_店舗.FCｵｰﾅｰ企業CD = FC企業修正.企業CD) AS 対象店舗';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   企業CD';
        $sql .= '  ,店舗CD';
        $sql .= '  ,月度';
        $sql .= '  ,月度PA';
        $sql .= '  ,確認日時';
        $sql .= '  ,確認日時PA';
        $sql .= '  FROM B_勤怠実績確認F WITH(NOLOCK)';
        $sql .= '  WHERE 企業CD = :kigyoCode_4) AS B_勤怠実績確認F';
        $sql .= ' ON 対象店舗.所属企業CD = B_勤怠実績確認F.企業CD';
        $sql .= ' AND 対象店舗.店舗CD = B_勤怠実績確認F.店舗CD';
        $sql .= ' LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON 対象店舗.所属企業CD = TMP_店舗別勤怠基本.企業CD';
        $sql .= ' AND TMP_店舗別勤怠基本.店舗CD = 0';
        $sql .= ' WHERE 対象店舗.勤怠確認区分 > 0';
        $sql .= ' ORDER BY 対象店舗.表示企業CD, 対象店舗.店舗CD';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_3', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_4', $kigyoCode);
        if ($isTenpo === "1") {
            $stmt->bindIntValue('tenpoCode_1', $aspitSession->workBrcCode());
        }
        if ($fcmode === "1") {
            $stmt->bindIntValue('kigyoCode_2', $aspitSession->workComCode());
        }

        $temp = $stmt->selectArrayData();

        //企業ごとの店舗数を算出する
        if (count($temp) === 1) {
            $temp[0]['店舗数'] = 1;
        } else {
            $xCnt = 0;     //企業毎の店舗数
            $xTempIdx = 0; //ブレークした企業の先頭配列インデックス
            foreach ($temp as $key => $row) {
                if ($key === count($temp) - 1) {
                    //インデックス＝最終行
                    if ($xCnt === 0) {
                        $xCnt = 1;
                    } else {
                        $xCnt += 1;
                    }
                    $temp[$xTempIdx]['店舗数'] = $xCnt;
                } else {
                    //インデックス＜最終行
                    if ($row['表示企業CD'] === $temp[$key + 1]['表示企業CD']) {
                        //企業CDが同じ場合、店舗数をカウント
                        $xCnt += 1;
                    } else {
                        //企業CDが異なる場合、店舗数を先頭配列にセット
                        $xCnt += 1;
                        $temp[$xTempIdx]['店舗数'] = $xCnt;
                        $xCnt = 0;
                        $xTempIdx = $key + 1;
                    }
                }
            }
        }

        return $temp;
    }

    /**
     * [B_勤怠実績F]レコード取得処理。(エラーデータ存在チェック用)
     *
     * @param string $kigyoCode  [B_勤怠実績F].[企業CD]
     * @param string $tenpoCode  [B_勤怠実績F].[店舗CD]
     * @param string $checkKubun 確認区分
     * @param string $nengappiF  検索開始日
     * @param string $nengappiT  検索終了日
     * @return bool              対象データ有の場合trueを返す
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiResultErrorExist(string $kigyoCode, string $tenpoCode, string $checkKubun, string $nengappiF, string $nengappiT): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT B_勤怠実績F.企業CD
FROM B_勤怠実績F WITH(NOLOCK)
LEFT JOIN
(SELECT
  VM_勤怠基本勤務区分設定2018.企業CD
 ,VM_勤怠基本勤務区分設定2018.店舗CD
 ,VM_勤怠基本勤務区分設定2018.区分
 FROM VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)
 WHERE VM_勤怠基本勤務区分設定2018.企業CD = :kigyoCode_1
 AND VM_勤怠基本勤務区分設定2018.種別 = 0) AS VM_勤怠基本勤務区分設定2018
ON B_勤怠実績F.企業CD = VM_勤怠基本勤務区分設定2018.企業CD
AND B_勤怠実績F.店舗CD = VM_勤怠基本勤務区分設定2018.店舗CD
AND B_勤怠実績F.勤務区分 = VM_勤怠基本勤務区分設定2018.区分
INNER JOIN M_社員 WITH(NOLOCK)
ON B_勤怠実績F.企業CD = M_社員.企業CD
AND B_勤怠実績F.社員CD = M_社員.社員CD
WHERE B_勤怠実績F.企業CD = :kigyoCode_2
AND B_勤怠実績F.店舗CD = :tenpoCode
AND B_勤怠実績F.実労働時間 <= 0
AND VM_勤怠基本勤務区分設定2018.企業CD IS NOT NULL
AND B_勤怠実績F.年月日 >= :nengappiF
AND B_勤怠実績F.年月日 <= :nengappiT
SQL;
        switch ($checkKubun) {
            case '1':
                //社員
                $sql .= ' AND M_社員.社員区分 = 0';
                break;
            case '2':
                //PA
                $sql .= ' AND M_社員.社員区分 IN (1, 2)';
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('nengappiF', $nengappiF);
        $stmt->bindStrValue('nengappiT', $nengappiT);

        return $stmt->selectExistData();
    }

    /**
     * [B_勤怠実績F]レコード取得処理。(再計算対象ﾌﾗｸﾞ取得用)
     *
     * @param string $kigyoCode  [B_勤怠実績F].[企業CD]
     * @param string $tenpoCode  [B_勤怠実績F].[店舗CD]
     * @param string $checkKubun 確認区分
     * @param string $nengappiF  検索開始日
     * @param string $nengappiT  検索終了日
     * @return string
     * @throws AspitException DBエラー発生時
     */
    public function selectKintaiResultDataForReCalculationFlg(string $kigyoCode, string $tenpoCode, string $checkKubun, string $nengappiF, string $nengappiT): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE WHEN ISNULL(SUM([B_勤怠実績F].再計算対象ﾌﾗｸﾞ), 0) > 0
    THEN 1
    ELSE 0
    END
FROM [B_勤怠実績F] WITH (NOLOCK)
INNER JOIN [M_社員] WITH(NOLOCK)
ON [B_勤怠実績F].企業CD = [M_社員].企業CD
AND [B_勤怠実績F].社員CD = [M_社員].社員CD
WHERE [B_勤怠実績F].企業CD = :kigyoCode
    AND [B_勤怠実績F].店舗CD = :tenpoCode
    AND [B_勤怠実績F].年月日 >= :nengappiF
    AND [B_勤怠実績F].年月日 <= :nengappiT
SQL;
        switch ($checkKubun) {
            case '1':
                //社員
                $sql .= ' AND [M_社員].社員区分 = 0';
                break;
            case '2':
                //PA
                $sql .= ' AND [M_社員].社員区分 IN (1, 2)';
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('nengappiF', $nengappiF);
        $stmt->bindStrValue('nengappiT', $nengappiT);

        return $stmt->selectFirstData();
    }

    /**
     * [B_勤怠実績確認F]登録処理。
     *
     * @param string $kigyoCode     企業CD
     * @param string $tenpoCode     店舗CD
     * @param string $getsudo       月度
     * @param string $checkDateTime 確認日時
     * @param string $checkKubun    確認区分
     * @return int                  登録データ件数
     * @throws AspitException DBエラー発生時
     */
    public function registerKintaiResultCheck(string $kigyoCode, string $tenpoCode, string $getsudo, string $checkDateTime, string $checkKubun): int
    {
        // [B_勤怠実績確認F]取得(データ存在チェック)
        $this->logger->debug('Tbf050Dao->selectKintaiResultCheckForCheckExist：[B_勤怠実績確認F]取得(データ存在チェック)');
        $result = $this->selectKintaiResultCheckForCheckExist($kigyoCode, $tenpoCode);
        if ($this->notEmpty($result)) {
            //データが存在する場合はUPDATE
            $this->logger->debug('Tbf050Dao->updateKintaiResultCheck：[B_勤怠実績確認F]更新');
            $count = $this->updateKintaiResultCheck($kigyoCode, $tenpoCode, $getsudo, $checkDateTime, $checkKubun);
        } else {
            //データが存在しない場合はINSERT
            $this->logger->debug('Tbf050Dao->insertKintaiResultCheck：[B_勤怠実績確認F]登録');
            $count = $this->insertKintaiResultCheck($kigyoCode, $tenpoCode, $getsudo, $checkDateTime, $checkKubun);
        }
        return $count;
    }

    /**
     * [B_勤怠実績確認F]レコード取得処理。(データ存在チェック用)
     *
     * @param string $kigyoCode [B_勤怠実績確認F].[企業CD]
     * @param string $tenpoCode [B_勤怠実績確認F].[店舗CD]
     * @return string           企業CD
     * @throws AspitException DBエラー発生時
     */
    private function selectKintaiResultCheckForCheckExist(string $kigyoCode, string $tenpoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
企業CD
FROM B_勤怠実績確認F WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND 店舗CD = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        try {
            $result = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空文字を返す(呼出元で判断する)
            $result = '';
        }
        return $result;
    }

    /**
     * [B_勤怠実績確認F]登録処理。
     *
     * @param string $kigyoCode     [B_勤怠実績確認F].[企業CD]
     * @param string $tenpoCode     [B_勤怠実績確認F].[店舗CD]
     * @param string $getsudo       [B_勤怠実績確認F].[月度(PA)]
     * @param string $checkDateTime [B_勤怠実績確認F].[確認日時(PA)]
     * @param string $checkKubun    確認区分
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKintaiResultCheck(string $kigyoCode, string $tenpoCode, string $getsudo, string $checkDateTime, string $checkKubun): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO B_勤怠実績確認F
(企業CD
,店舗CD
,月度
,月度PA
,確認日時
,確認ﾕｰｻﾞID
,確認日時PA
,確認ﾕｰｻﾞIdPa
) VALUES
(:kigyoCode
,:tenpoCode
,:getsudo_1
,:getsudo_2
,:checkDateTime_1
,:userId_1
,:checkDateTime_2
,:userId_2
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        switch ($checkKubun) {
            case '0':
                //従業員・店舗
                $stmt->bindStrValue('getsudo_1', $getsudo);
                $stmt->bindStrValue('getsudo_2', $getsudo);
                $stmt->bindStrValue('checkDateTime_1', $checkDateTime);
                $stmt->bindStrValue('checkDateTime_2', $checkDateTime);
                $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
                $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
                break;
            case '1':
                //社員
                $stmt->bindStrValue('getsudo_1', $getsudo);
                $stmt->bindStrValue('getsudo_2', '');
                $stmt->bindStrValue('checkDateTime_1', $checkDateTime);
                $stmt->bindStrValue('checkDateTime_2', '');
                $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
                $stmt->bindStrValue('userId_2', '');
                break;
            case '2':
                //PA
                $stmt->bindStrValue('getsudo_1', '');
                $stmt->bindStrValue('getsudo_2', $getsudo);
                $stmt->bindStrValue('checkDateTime_1', '');
                $stmt->bindStrValue('checkDateTime_2', $checkDateTime);
                $stmt->bindStrValue('userId_1', '');
                $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
                break;
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [B_勤怠実績確認F]更新処理。
     *
     * @param string $kigyoCode     [B_勤怠実績確認F].[企業CD]
     * @param string $tenpoCode     [B_勤怠実績確認F].[店舗CD]
     * @param string $getsudo       [B_勤怠実績確認F].[月度(PA)]
     * @param string $checkDateTime [B_勤怠実績確認F].[確認日時(PA)]
     * @param string $checkKubun    確認区分
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateKintaiResultCheck(string $kigyoCode, string $tenpoCode, string $getsudo, string $checkDateTime, string $checkKubun): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' UPDATE B_勤怠実績確認F SET';
        switch ($checkKubun) {
            case '0':
                //従業員・店舗
                $sql .= '  月度 = :getsudo_1';
                $sql .= ' ,確認日時 = :checkDateTime_1';
                $sql .= ' ,確認ﾕｰｻﾞID = :userId_1';
                $sql .= ' ,月度PA = :getsudo_2';
                $sql .= ' ,確認日時PA = :checkDateTime_2';
                $sql .= ' ,確認ﾕｰｻﾞIdPa = :userId_2';
                break;
            case '1':
                //社員
                $sql .= '  月度 = :getsudo_1';
                $sql .= ' ,確認日時 = :checkDateTime_1';
                $sql .= ' ,確認ﾕｰｻﾞID = :userId_1';
                break;
            case '2':
                //PA
                $sql .= '  月度PA = :getsudo_2';
                $sql .= ' ,確認日時PA = :checkDateTime_2';
                $sql .= ' ,確認ﾕｰｻﾞIdPa = :userId_2';
                break;
        }
        $sql .= ' WHERE 企業CD = :kigyoCode';
        $sql .= ' AND 店舗CD = :tenpoCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        switch ($checkKubun) {
            case '0':
                //従業員・店舗
                $stmt->bindStrValue('getsudo_1', $getsudo);
                $stmt->bindStrValue('getsudo_2', $getsudo);
                $stmt->bindStrValue('checkDateTime_1', $checkDateTime);
                $stmt->bindStrValue('checkDateTime_2', $checkDateTime);
                $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
                $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
                break;
            case '1':
                //社員
                $stmt->bindStrValue('getsudo_1', $getsudo);
                $stmt->bindStrValue('checkDateTime_1', $checkDateTime);
                $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
                break;
            case '2':
                //PA
                $stmt->bindStrValue('getsudo_2', $getsudo);
                $stmt->bindStrValue('checkDateTime_2', $checkDateTime);
                $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
                break;
        }
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * 店舗確認ボタン表示判定
     *
     * @param string $fcmode  FCログイン判定
     * @param bool   $isTenpo 店舗ログイン判定
     * @return bool           対象データ有の場合trueを返す
     * @throws AspitException DBエラー発生時
     */
    public function isDisplayTenpoCheck(string $fcmode, bool $isTenpo): bool
    {
        if ($fcmode === "0") {
            // [M_店舗]取得(店舗確認ボタン表示判定(本部・店舗ログイン時))
            $this->logger->debug('Tbf050Dao->selectTenpoCheckTarget：[M_店舗]取得(店舗確認ボタン表示判定(本部・店舗ログイン時))');
            $result = $this->selectTenpoCheckTarget($isTenpo);
        } else {
            // [M_企業修正][M_店舗]取得(店舗確認ボタン表示判定(FCジーログイン時))
            $this->logger->debug('Tbf050Dao->selectTenpoCheckTargetForFc：[M_企業修正][M_店舗]取得(店舗確認ボタン表示判定(FCジーログイン時))');
            $result = $this->selectTenpoCheckTargetForFc();
        }
        return $result;
    }

    /**
     * [M_店舗]レコード取得処理。
     * 店舗確認ボタン表示判定(本部・店舗ログイン時)
     *
     * @param bool $isTenpo 店舗ログイン判定
     * @return bool         対象データ有の場合trueを返す
     * @throws AspitException DBエラー発生時
     */
    private function selectTenpoCheckTarget(bool $isTenpo): bool
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' SELECT';
        $sql .= ' 勤怠確認区分';
        $sql .= ' FROM';
        $sql .= ' (SELECT';
        $sql .= '  CASE WHEN FC企業修正.企業CD IS NULL THEN ISNULL(企業修正.勤怠確認区分, 0) ELSE FC企業修正.勤怠確認区分 END AS 勤怠確認区分';
        $sql .= '  FROM';
        $sql .= '  (SELECT';
        $sql .= '    M_店舗.企業CD';
        $sql .= '   ,M_店舗.店舗CD';
        $sql .= '   ,M_店舗.FCｵｰﾅｰ企業CD';
        $sql .= '   FROM M_店舗 WITH(NOLOCK)';
        $sql .= '   LEFT JOIN M_店舗詳細 WITH(NOLOCK)';
        $sql .= '   ON M_店舗.企業CD = M_店舗詳細.企業CD';
        $sql .= '   AND M_店舗.店舗CD = M_店舗詳細.店舗CD';
        $sql .= '   LEFT JOIN M_企業修正 WITH(NOLOCK)';
        $sql .= '   ON M_店舗.企業CD = M_企業修正.企業CD';
        $sql .= '   WHERE M_店舗.企業CD = :kigyoCode_1';
        if ($isTenpo) {
            $sql .= '   AND M_店舗.店舗CD = :tenpoCode_1';
        }
        $sql .= '   AND (CASE WHEN M_店舗詳細.ASPITﾃﾞｰﾀ終了日付 <> \'9999/99/99\'';
        $sql .= '             THEN CONVERT(VARCHAR, DATEADD(MONTH, M_企業修正.終了店舗表示期間, M_店舗詳細.ASPITﾃﾞｰﾀ終了日付), 111)';
        $sql .= '             ELSE \'9999/99/99\' END) >= CONVERT(VARCHAR, GETDATE(), 111)) AS M_店舗';
        $sql .= '  LEFT JOIN';
        $sql .= '  (SELECT';
        $sql .= '    M_企業.企業CD';
        $sql .= '   ,M_企業修正.勤怠確認区分';
        $sql .= '   FROM M_企業 WITH(NOLOCK)';
        $sql .= '   INNER JOIN M_企業修正 WITH(NOLOCK)';
        $sql .= '   ON M_企業.企業CD = M_企業修正.企業CD';
        $sql .= '   WHERE M_企業.企業CD = :kigyoCode_2) AS 企業修正';
        $sql .= '  ON M_店舗.企業CD = 企業修正.企業CD';
        $sql .= '  LEFT JOIN';
        $sql .= '  (SELECT';
        $sql .= '    M_企業.企業CD';
        $sql .= '   ,M_企業修正.勤怠確認区分';
        $sql .= '   FROM M_企業 WITH(NOLOCK)';
        $sql .= '   INNER JOIN M_企業修正 WITH(NOLOCK)';
        $sql .= '   ON M_企業.企業CD = M_企業修正.企業CD';
        $sql .= '   WHERE M_企業修正.ＦＣ店舗設定 = 1) AS FC企業修正';
        $sql .= '  ON M_店舗.FCｵｰﾅｰ企業CD = FC企業修正.企業CD) AS 対象店舗';
        $sql .= ' WHERE 勤怠確認区分 > 0';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $aspitSession->workComCode());
        if ($isTenpo) {
            $stmt->bindIntValue('tenpoCode_1', $aspitSession->workBrcCode());
        }

        return $stmt->selectExistData();
    }

    /**
     * [M_企業修正][M_店舗]レコード取得処理。
     * 店舗確認ボタン表示判定(FCジーログイン時)
     *
     * @return bool 対象データ有の場合trueを返す
     * @throws AspitException DBエラー発生時
     */
    private function selectTenpoCheckTargetForFc(): bool
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
勤怠確認区分
FROM M_企業修正 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
AND ＦＣ店舗設定 = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        try {
            $result = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $result = '';
        }
        if ($this->notEmpty($result)) {
            if ($result === "0") {
                return false;
            } else {
                return true;
            }
        }

        //SQL構築
        $sql = <<<SQL
SELECT
企業修正.企業CD
FROM
(SELECT
 M_店舗.企業CD
 FROM M_店舗 WITH(NOLOCK)
 LEFT JOIN M_店舗詳細 WITH(NOLOCK)
 ON M_店舗.企業CD = M_店舗詳細.企業CD
 AND M_店舗.店舗CD = M_店舗詳細.店舗CD
 LEFT JOIN M_企業修正 WITH(NOLOCK)
 ON M_店舗.企業CD = M_企業修正.企業CD
 WHERE M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_1
 AND (CASE WHEN M_店舗詳細.ASPITﾃﾞｰﾀ終了日付 <> '9999/99/99'
           THEN CONVERT(VARCHAR, DATEADD(MONTH, M_企業修正.終了店舗表示期間, M_店舗詳細.ASPITﾃﾞｰﾀ終了日付), 111)
           ELSE '9999/99/99' END) >= CONVERT(VARCHAR, GETDATE(), 111)
 GROUP BY M_店舗.企業CD) AS M_店舗
INNER JOIN
(SELECT
 M_企業.企業CD
 FROM M_企業 WITH(NOLOCK)
 INNER JOIN M_企業修正 WITH(NOLOCK)
 ON M_企業.企業CD = M_企業修正.企業CD
 WHERE M_企業.企業CD <> :kigyoCode_2
 AND M_企業修正.勤怠確認区分 > 0) AS 企業修正
ON M_店舗.企業CD = 企業修正.企業CD
WHERE 企業修正.企業CD IS NOT NULL
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $aspitSession->workComCode());

        return $stmt->selectExistData();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード取得処理。
     * 応援入人数と応援出人数を取得する。
     *
     * @param string $searchCondition 検索条件
     * @param string $createDateTime  [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @param string $kigyoCode       [WB_勤怠実績ﾃﾞｰﾀ更新F].[企業CD]
     * @param string $tenpoCode       [WB_勤怠実績ﾃﾞｰﾀ更新F].[応援先店舗CD]
     * @param string $bushoCode       [WB_勤怠実績ﾃﾞｰﾀ更新F].[応援先部署CD]
     * @param string $employeeCode    [WB_勤怠実績ﾃﾞｰﾀ更新F].[社員CD]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectOuenCount(string $searchCondition, string $createDateTime, string $kigyoCode, string $tenpoCode, string $bushoCode, string $employeeCode): array
    {
        //SQL構築
        $sql = '';
        $sql .= ' SELECT';
        $sql .= '  (SELECT ISNULL(SUM(応援入TBL.ｶｳﾝﾄ), 0)';
        $sql .= '   FROM';
        $sql .= '   (SELECT CASE WHEN COUNT(WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD) > 0 THEN 1 ELSE 0 END AS ｶｳﾝﾄ';
        $sql .= '    FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '    LEFT JOIN';
        $sql .= '    (SELECT 企業CD, 社員CD, 年月日, 応援先店舗CD';
        $sql .= '     FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '     WHERE 作成日時 = :createDateTime_3';
        $sql .= '     AND AspitID = :aspitId_3';
        $sql .= '     AND 応援ﾌﾗｸﾞ = 1';
        $sql .= '     AND 店舗CD <> :tenpoCode_6';
        $sql .= '     GROUP BY 企業CD, 社員CD, 年月日, 応援先店舗CD) AS 応援データ';
        $sql .= '    ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 応援データ.企業CD';
        $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 応援データ.社員CD';
        $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 応援データ.年月日';
        $sql .= '    WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1';
        $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1';
        $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_1';
        $sql .= '    AND (WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = :tenpoCode_4 OR 応援データ.応援先店舗CD = :tenpoCode_7)';
        if ($bushoCode !== "0") {
            $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD = :bushoCode_3';
        }
        $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD = :tenpoCode_1';
        if ($bushoCode !== "0") {
            $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援先部署CD = :bushoCode_1';
        }
        if ($searchCondition === self::SEARCH_EMPLOYEE && $this->notEmpty($employeeCode)) {
            $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_1';
        }
        $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 1';
        $sql .= '    GROUP BY WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD, WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD, WB_勤怠実績ﾃﾞｰﾀ更新F.年月日, WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD';
        if ($bushoCode !== "0") {
            $sql .= '    ,WB_勤怠実績ﾃﾞｰﾀ更新F.応援先部署CD';
        }
        $sql .= '    ) AS 応援入TBL) AS 応援入人数';
        $sql .= ' ,(SELECT ISNULL(SUM(応援出TBL.ｶｳﾝﾄ), 0)';
        $sql .= '   FROM';
        $sql .= '   (SELECT CASE WHEN COUNT(WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD) > 0 THEN 1 ELSE 0 END AS ｶｳﾝﾄ';
        $sql .= '    FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '    LEFT JOIN';
        $sql .= '    (SELECT 企業CD, 社員CD, 年月日, 応援先店舗CD';
        $sql .= '     FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '     WHERE 作成日時 = :createDateTime_4';
        $sql .= '     AND AspitID = :aspitId_4';
        $sql .= '     AND 応援ﾌﾗｸﾞ = 1';
        $sql .= '     AND 店舗CD <> :tenpoCode_8';
        $sql .= '     GROUP BY 企業CD, 社員CD, 年月日, 応援先店舗CD) AS 応援データ';
        $sql .= '    ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 応援データ.企業CD';
        $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 応援データ.社員CD';
        $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 応援データ.年月日';
        $sql .= '    WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_2';
        $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_2';
        $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_2';
        $sql .= '    AND (WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = :tenpoCode_5 OR 応援データ.応援先店舗CD = :tenpoCode_9)';
        if ($bushoCode !== "0") {
            $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD = :bushoCode_4';
        }
        $sql .= '    AND (WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD <> :tenpoCode_2';
        if ($bushoCode !== "0") {
            $sql .= '    OR (WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD = :tenpoCode_3';
            $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援先部署CD <> :bushoCode_2)';
        }
        $sql .= '    )';
        if ($searchCondition === self::SEARCH_EMPLOYEE && $this->notEmpty($employeeCode)) {
            $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_2';
        }
        $sql .= '    AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 1';
        $sql .= '    GROUP BY WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD, WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD, WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= '    ) AS 応援出TBL) AS 応援出人数';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('createDateTime_3', $createDateTime);
        $stmt->bindStrValue('createDateTime_4', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        $stmt->bindStrValue('aspitId_4', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        $stmt->bindIntValue('tenpoCode_1', substr($tenpoCode, 8, 4));
        $stmt->bindIntValue('tenpoCode_2', substr($tenpoCode, 8, 4));
        $stmt->bindIntValue('tenpoCode_4', substr($tenpoCode, 8, 4));
        $stmt->bindIntValue('tenpoCode_5', substr($tenpoCode, 8, 4));
        $stmt->bindIntValue('tenpoCode_6', substr($tenpoCode, 8, 4));
        $stmt->bindIntValue('tenpoCode_7', substr($tenpoCode, 8, 4));
        $stmt->bindIntValue('tenpoCode_8', substr($tenpoCode, 8, 4));
        $stmt->bindIntValue('tenpoCode_9', substr($tenpoCode, 8, 4));
        if ($bushoCode !== "0") {
            $stmt->bindIntValue('tenpoCode_3', substr($tenpoCode, 8, 4));
            $stmt->bindIntValue('bushoCode_1', $bushoCode);
            $stmt->bindIntValue('bushoCode_2', $bushoCode);
            $stmt->bindIntValue('bushoCode_3', $bushoCode);
            $stmt->bindIntValue('bushoCode_4', $bushoCode);
        }
        if ($searchCondition === self::SEARCH_EMPLOYEE && $this->notEmpty($employeeCode)) {
            $stmt->bindIntValue('employeeCode_1', $employeeCode);
            $stmt->bindIntValue('employeeCode_2', $employeeCode);
        }

        return $stmt->selectFirstRow();
    }

    /**
     * 勤怠実績データ更新処理(更新 or 強制更新)。
     *
     * @param array $meisaiData 明細データ
     * @param string $today     本日日付
     * @return int              更新データ件数
     * @throws AspitException   DBエラー発生時
     */
    public function updateKintaiResult(array $meisaiData, string $today): int
    {
        $count = 0;
        for ($i = 0; $i < $meisaiData['hidMeisaiCount']; $i++) {
            if ($meisaiData['hidInputControl_' . $i] === '0' && $meisaiData['hidIsAfter3Months_' . $i] === '0' && $meisaiData['hidIsFutureWorking_' . $i] === '0') {
                $array = [
                    'checkFlg'       => $meisaiData['hidConfirmFlag_' . $i],
                    'workKbn'        => $meisaiData['workKubun_' . $i],
                    'workStartTime'  => $meisaiData['workStartTime_' . $i],
                    'workEndTime'    => $meisaiData['workEndTime_' . $i],
                    'rest1StartTime' => $meisaiData['rest1StartTime_' . $i],
                    'rest1EndTime'   => $meisaiData['rest1EndTime_' . $i],
                    'rest2StartTime' => $meisaiData['rest2StartTime_' . $i],
                    'rest2EndTime'   => $meisaiData['rest2EndTime_' . $i],
                    'rest3StartTime' => $meisaiData['rest3StartTime_' . $i],
                    'rest3EndTime'   => $meisaiData['rest3EndTime_' . $i],
                    'count1'         => $meisaiData['count1_' . $i],
                    'count2'         => $meisaiData['count2_' . $i],
                    'count3'         => $meisaiData['count3_' . $i],
                    'count4'         => $meisaiData['count4_' . $i],
                    'count5'         => $meisaiData['count5_' . $i],
                    'createDateTime' => $meisaiData['hidCreateDateTime'],
                    'kigyoCode'      => $meisaiData['hidKigyoCode'],
                    'employeeCode'   => $meisaiData['hidEmployeeCode_' . $i],
                    'nengappi'       => $meisaiData['hidNengappi_' . $i],
                    'tan1'           => $meisaiData['hidTan1_' . $i],
                    'tan2'           => $meisaiData['hidTan2_' . $i],
                    'tan3'           => $meisaiData['hidTan3_' . $i],
                    'tan4'           => $meisaiData['hidTan4_' . $i],
                    'workTime'       => $meisaiData['hidWorkTime_' . $i],
                ];
                if (!$this->notEmpty($array['count1'])) $array['count1'] = "0";
                if (!$this->notEmpty($array['count2'])) $array['count2'] = "0";
                if (!$this->notEmpty($array['count3'])) $array['count3'] = "0";
                if (!$this->notEmpty($array['count4'])) $array['count4'] = "0";
                if (!$this->notEmpty($array['count5'])) $array['count5'] = "0";
                if ($meisaiData['updateKbn'] === "0") {
                    // 更新処理
                    // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新(変更データのみ対象の更新)
                    $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateForChange：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(変更データのみ対象の更新)');
                    $count += $this->updateWorkForKintaiResultUpdateForChange($array);
                } else {
                    // 強制更新処理(勤務区分 ※区分(2桁)＋種別(1桁)＋分類(2桁))
                    if (substr($array['workKbn'], 2, 1) === "0") {
                        // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新(全データ対象の強制更新(出勤の場合))
                        $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateForAllCaseOfWorking：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(全データ対象の強制更新(出勤の場合))');
                        $count += $this->updateWorkForKintaiResultUpdateForAllCaseOfWorking($array);
                    } else {
                        // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新(全データ対象の強制更新(欠勤の場合))
                        $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateForAllCaseOfAbsence：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(全データ対象の強制更新(欠勤の場合))');
                        $count += $this->updateWorkForKintaiResultUpdateForAllCaseOfAbsence($array);
                    }
                }
                // 応援データの更新
                if ($count > 0) {
                    if ($meisaiData['updateKbn'] === "0") {
                        // 更新処理
                        // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新(応援データの更新)
                        $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateForOuen：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(応援データの更新)');
                        $count += $this->updateWorkForKintaiResultUpdateForOuen($array);
                    } else {
                        // 強制更新処理
                        // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新(応援データの強制更新)
                        $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateForOuenForAll：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(応援データの強制更新)');
                        $count += $this->updateWorkForKintaiResultUpdateForOuenForAll($array);
                    }
                }
            }
        }

        if ($count > 0 && $meisaiData['hidSearchCondition'] === self::SEARCH_EMPLOYEE) {
            // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新(入社前・退社後のデータを更新)
            $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateAsLegalHoliday：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(入社前・退社後のデータを更新)');
            $count -= $this->updateWorkForKintaiResultUpdateAsLegalHoliday($meisaiData);
        }

        // 更新対象が1件もなければ終了
        if ($count === 0) {
            return $count;
        }

        // [B_自動打刻管理F2018]登録
        $this->logger->debug('Tbf050Dao->insertAutoDakokuData：[B_自動打刻管理F2018]登録');
        $this->insertAutoDakokuData($meisaiData['hidCreateDateTime'], $today);

        return $count;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(変更データのみ対象の更新)。
     *
     * @param array $meisaiData 明細データ
     *                          [
     *                          'checkFlg'      =>'確認ﾌﾗｸﾞ',
     *                          'workKbn'       =>'勤務区分(※区分(2桁)＋種別(1桁)＋分類(2桁))',
     *                          'workStartTime' =>'出勤時間',
     *                          'workEndTime    =>'退勤時間',
     *                          'rest1StartTime =>'休憩1開始時間',
     *                          'rest1EndTime   =>'休憩1終了時間',
     *                          'rest2StartTime =>'休憩2開始時間',
     *                          'rest2EndTime   =>'休憩2終了時間',
     *                          'rest3StartTime =>'休憩3開始時間',
     *                          'rest3EndTime   =>'休憩3終了時間',
     *                          'count1         =>'ｶｳﾝﾄ1',
     *                          'count2         =>'ｶｳﾝﾄ2',
     *                          'count3         =>'ｶｳﾝﾄ3',
     *                          'count4         =>'ｶｳﾝﾄ4',
     *                          'count5         =>'ｶｳﾝﾄ5',
     *                          'createDateTime =>'作成日時',
     *                          'kigyoCode      =>'企業CD',
     *                          'employeeCode   =>'社員CD',
     *                          'nengappi       =>'年月日',
     *                          ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateForChange(array $meisaiData): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET
 対象ﾌﾗｸﾞ = 1
,確認ﾌﾗｸﾞ = :checkFlg_1
,勤務区分 = :workKbn_1
,出勤時間 = :workStartTime_1
,退勤時間 = :workEndTime_1
,休憩1開始時間 = :rest1StartTime_1
,休憩1終了時間 = :rest1EndTime_1
,休憩2開始時間 = :rest2StartTime_1
,休憩2終了時間 = :rest2EndTime_1
,休憩3開始時間 = :rest3StartTime_1
,休憩3終了時間 = :rest3EndTime_1
,ｶｳﾝﾄ1 = :count1_1
,ｶｳﾝﾄ2 = :count2_1
,ｶｳﾝﾄ3 = :count3_1
,ｶｳﾝﾄ4 = :count4_1
,ｶｳﾝﾄ5 = :count5_1
,出勤ﾌﾗｸﾞ = :workKbn_2
,交通費変更フラグ = CASE WHEN :workKbn_3 = 1 THEN 0 ELSE 更新元.交通費変更フラグ END
,自店交通費 = CASE WHEN :workKbn_4 = 0 THEN
                CASE WHEN 更新元.交通費変更フラグ = 0 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費 ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 END
               ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 END
,遅刻早退時間 = CASE WHEN :workKbn_5 = 4 THEN 遅刻早退時間 ELSE 0 END
,単価1時間 = :tan1_1
,単価2時間 = :tan2_1
,単価3時間 = :tan3_1
,単価4時間 = :tan4_1
,実労働時間 = :workTime_1
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
INNER JOIN
(SELECT
  WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
 ,CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費区分 = 0 THEN 0 ELSE
   CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費変更フラグ = 1 THEN 1 ELSE
    CASE WHEN 勤怠実績F.企業CD IS NULL THEN
     CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 = WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費 THEN 0 ELSE 1 END
    ELSE
     CASE WHEN 勤怠実績F.交通費 = 0 AND WB_勤怠実績ﾃﾞｰﾀ更新F.交通費変更フラグ = 0 THEN
      CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 = WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費 THEN 0 ELSE 1 END
     ELSE
      CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 = 勤怠実績F.交通費 THEN 0 ELSE 1 END
     END
    END
   END
  END 交通費変更フラグ
 FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
 LEFT JOIN
 (SELECT AspitID, 作成日時, 企業CD, 社員CD, 年月日
  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
  WHERE AspitID = :aspitId_1
  AND 作成日時 = :createDateTime_1
  AND 応援ﾌﾗｸﾞ = 1
  AND 対象ﾌﾗｸﾞ = 1
  GROUP BY AspitID, 作成日時, 企業CD, 社員CD, 年月日) AS 応援更新対象
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 応援更新対象.AspitID
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 応援更新対象.作成日時
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 応援更新対象.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 応援更新対象.社員CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 応援更新対象.年月日
 LEFT JOIN
 (SELECT 企業CD, 社員CD, 年月日
  FROM B_応援実績F WITH(NOLOCK)
  GROUP BY 企業CD, 社員CD, 年月日) AS 応援更新前
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_2
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_2
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 応援更新前.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 応援更新前.社員CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 応援更新前.年月日
 LEFT JOIN
 (SELECT AspitID, 作成日時, 企業CD, 社員CD, 年月日
  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
  WHERE AspitID = :aspitId_3
  AND 作成日時 = :createDateTime_3
  AND 応援ﾌﾗｸﾞ = 1
  GROUP BY AspitID, 作成日時, 企業CD, 社員CD, 年月日) AS 応援更新後
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 応援更新後.AspitID
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 応援更新後.作成日時
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 応援更新後.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 応援更新後.社員CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 応援更新後.年月日
 LEFT JOIN
 (SELECT 企業CD, 社員CD, 年月日, 交通費, 遅刻早退時間, 調整金額1, 調整金額2, 調整金額3
  FROM B_勤怠実績F WITH(NOLOCK)
  GROUP BY 企業CD, 社員CD, 年月日, 交通費, 遅刻早退時間, 調整金額1, 調整金額2, 調整金額3) AS 勤怠実績F
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_4
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_4
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 勤怠実績F.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 勤怠実績F.社員CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 勤怠実績F.年月日
 WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_5
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_5
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_1
 AND (WB_勤怠実績ﾃﾞｰﾀ更新F.確認ﾌﾗｸﾞ <> :checkFlg_2
 OR   WB_勤怠実績ﾃﾞｰﾀ更新F.勤務区分 <> :workKbn_6
 OR   ISNULL(WB_勤怠実績ﾃﾞｰﾀ更新F.出勤時間, '') <> :workStartTime_2
 OR   ISNULL(WB_勤怠実績ﾃﾞｰﾀ更新F.退勤時間, '') <> :workEndTime_2
 OR   ISNULL(WB_勤怠実績ﾃﾞｰﾀ更新F.休憩1開始時間, '') <> :rest1StartTime_2
 OR   ISNULL(WB_勤怠実績ﾃﾞｰﾀ更新F.休憩1終了時間, '') <> :rest1EndTime_2
 OR   ISNULL(WB_勤怠実績ﾃﾞｰﾀ更新F.休憩2開始時間, '') <> :rest2StartTime_2
 OR   ISNULL(WB_勤怠実績ﾃﾞｰﾀ更新F.休憩2終了時間, '') <> :rest2EndTime_2
 OR   ISNULL(WB_勤怠実績ﾃﾞｰﾀ更新F.休憩3開始時間, '') <> :rest3StartTime_2
 OR   ISNULL(WB_勤怠実績ﾃﾞｰﾀ更新F.休憩3終了時間, '') <> :rest3EndTime_2
 OR   WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ1 <> :count1_2
 OR   WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ2 <> :count2_2
 OR   WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ3 <> :count3_2
 OR   WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ4 <> :count4_2
 OR   WB_勤怠実績ﾃﾞｰﾀ更新F.ｶｳﾝﾄ5 <> :count5_2
 OR   (CASE WHEN :workKbn_7 = 1 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 ELSE 勤怠実績F.交通費 END) <> WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費
 OR   勤怠実績F.遅刻早退時間 <> WB_勤怠実績ﾃﾞｰﾀ更新F.遅刻早退時間
 OR   勤怠実績F.調整金額1 <> WB_勤怠実績ﾃﾞｰﾀ更新F.調整金額1
 OR   勤怠実績F.調整金額2 <> WB_勤怠実績ﾃﾞｰﾀ更新F.調整金額2
 OR   勤怠実績F.調整金額3 <> WB_勤怠実績ﾃﾞｰﾀ更新F.調整金額3
 OR   応援更新対象.企業CD IS NOT NULL
 OR   (応援更新前.企業CD IS NOT NULL AND 応援更新後.企業CD IS NULL))) AS 更新元
ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 更新元.AspitID
AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 更新元.作成日時
AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 更新元.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 更新元.社員CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 更新元.年月日
WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_6
AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時  = :createDateTime_6
AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('checkFlg_1', $meisaiData['checkFlg']);
        $stmt->bindIntValue('checkFlg_2', $meisaiData['checkFlg']);
        $stmt->bindIntValue('workKbn_1', substr($meisaiData['workKbn'], 0, 2));
        if (substr($meisaiData['workKbn'], 2, 1) === "0") {
            $stmt->bindIntValue('workKbn_2', 0);
        } else {
            $stmt->bindIntValue('workKbn_2', 1);
        }
        $stmt->bindIntValue('workKbn_3', substr($meisaiData['workKbn'], 2, 1));
        $stmt->bindIntValue('workKbn_4', substr($meisaiData['workKbn'], 2, 1));
        $stmt->bindIntValue('workKbn_5', substr($meisaiData['workKbn'], 3, 2));
        $stmt->bindIntValue('workKbn_6', substr($meisaiData['workKbn'], 0, 2));
        $stmt->bindIntValue('workKbn_7', substr($meisaiData['workKbn'], 2, 1));
        $stmt->bindStrValue('workStartTime_1', $meisaiData['workStartTime']);
        $stmt->bindStrValue('workStartTime_2', $meisaiData['workStartTime']);
        $stmt->bindStrValue('workEndTime_1', $meisaiData['workEndTime']);
        $stmt->bindStrValue('workEndTime_2', $meisaiData['workEndTime']);
        $stmt->bindStrValue('rest1StartTime_1', $meisaiData['rest1StartTime']);
        $stmt->bindStrValue('rest1StartTime_2', $meisaiData['rest1StartTime']);
        $stmt->bindStrValue('rest1EndTime_1', $meisaiData['rest1EndTime']);
        $stmt->bindStrValue('rest1EndTime_2', $meisaiData['rest1EndTime']);
        $stmt->bindStrValue('rest2StartTime_1', $meisaiData['rest2StartTime']);
        $stmt->bindStrValue('rest2StartTime_2', $meisaiData['rest2StartTime']);
        $stmt->bindStrValue('rest2EndTime_1', $meisaiData['rest2EndTime']);
        $stmt->bindStrValue('rest2EndTime_2', $meisaiData['rest2EndTime']);
        $stmt->bindStrValue('rest3StartTime_1', $meisaiData['rest3StartTime']);
        $stmt->bindStrValue('rest3StartTime_2', $meisaiData['rest3StartTime']);
        $stmt->bindStrValue('rest3EndTime_1', $meisaiData['rest3EndTime']);
        $stmt->bindStrValue('rest3EndTime_2', $meisaiData['rest3EndTime']);
        $stmt->bindIntValue('count1_1', $meisaiData['count1']);
        $stmt->bindIntValue('count1_2', $meisaiData['count1']);
        $stmt->bindIntValue('count2_1', $meisaiData['count2']);
        $stmt->bindIntValue('count2_2', $meisaiData['count2']);
        $stmt->bindIntValue('count3_1', $meisaiData['count3']);
        $stmt->bindIntValue('count3_2', $meisaiData['count3']);
        $stmt->bindIntValue('count4_1', $meisaiData['count4']);
        $stmt->bindIntValue('count4_2', $meisaiData['count4']);
        $stmt->bindIntValue('count5_1', $meisaiData['count5']);
        $stmt->bindIntValue('count5_2', $meisaiData['count5']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        $stmt->bindStrValue('aspitId_4', $this->getAspitID());
        $stmt->bindStrValue('aspitId_5', $this->getAspitID());
        $stmt->bindStrValue('aspitId_6', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_3', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_4', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_5', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_6', $meisaiData['createDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('employeeCode_1', $meisaiData['employeeCode']);
        $stmt->bindIntValue('employeeCode_2', $meisaiData['employeeCode']);
        $stmt->bindStrValue('nengappi_1', $meisaiData['nengappi']);
        $stmt->bindStrValue('nengappi_2', $meisaiData['nengappi']);
        $stmt->bindDecValue('tan1_1', $meisaiData['tan1']);
        $stmt->bindDecValue('tan2_1', $meisaiData['tan2']);
        $stmt->bindDecValue('tan3_1', $meisaiData['tan3']);
        $stmt->bindDecValue('tan4_1', $meisaiData['tan4']);
        $stmt->bindDecValue('workTime_1', $meisaiData['workTime']);

        //UPDATE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(全データ対象の強制更新(出勤の場合))。
     *
     * @param array $meisaiData 明細データ
     *                          [
     *                          'checkFlg'      =>'確認ﾌﾗｸﾞ',
     *                          'workKbn'       =>'勤務区分(※区分(2桁)＋種別(1桁)＋分類(2桁))',
     *                          'workStartTime' =>'出勤時間',
     *                          'workEndTime    =>'退勤時間',
     *                          'rest1StartTime =>'休憩1開始時間',
     *                          'rest1EndTime   =>'休憩1終了時間',
     *                          'rest2StartTime =>'休憩2開始時間',
     *                          'rest2EndTime   =>'休憩2終了時間',
     *                          'rest3StartTime =>'休憩3開始時間',
     *                          'rest3EndTime   =>'休憩3終了時間',
     *                          'count1         =>'ｶｳﾝﾄ1',
     *                          'count2         =>'ｶｳﾝﾄ2',
     *                          'count3         =>'ｶｳﾝﾄ3',
     *                          'count4         =>'ｶｳﾝﾄ4',
     *                          'count5         =>'ｶｳﾝﾄ5',
     *                          'createDateTime =>'作成日時',
     *                          'kigyoCode      =>'企業CD',
     *                          'employeeCode   =>'社員CD',
     *                          'nengappi       =>'年月日',
     *                          ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateForAllCaseOfWorking(array $meisaiData): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET
 対象ﾌﾗｸﾞ = 1
,確認ﾌﾗｸﾞ = :checkFlg_1
,勤務区分 = :workKbn_1
,出勤時間 = :workStartTime_1
,退勤時間 = :workEndTime_1
,休憩1開始時間 = :rest1StartTime_1
,休憩1終了時間 = :rest1EndTime_1
,休憩2開始時間 = :rest2StartTime_1
,休憩2終了時間 = :rest2EndTime_1
,休憩3開始時間 = :rest3StartTime_1
,休憩3終了時間 = :rest3EndTime_1
,ｶｳﾝﾄ1 = :count1_1
,ｶｳﾝﾄ2 = :count2_1
,ｶｳﾝﾄ3 = :count3_1
,ｶｳﾝﾄ4 = :count4_1
,ｶｳﾝﾄ5 = :count5_1
,交通費変更フラグ = 更新元.交通費変更フラグ
,自店交通費 = CASE WHEN 更新元.交通費変更フラグ = 0 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費 ELSE 自店交通費 END
,遅刻早退時間 = CASE WHEN :workKbn_2 = 4 THEN 遅刻早退時間 ELSE 0 END
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
INNER JOIN
(SELECT
  WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
 ,CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費区分 = 0 THEN 0 ELSE
   CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費変更フラグ = 1 THEN 1 ELSE
    CASE WHEN 勤怠実績F.企業CD IS NULL THEN
     CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 = WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費 THEN 0 ELSE 1 END
    ELSE
     CASE WHEN 勤怠実績F.交通費 = 0 AND WB_勤怠実績ﾃﾞｰﾀ更新F.交通費変更フラグ = 0 THEN
      CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 = WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費 THEN 0 ELSE 1 END
     ELSE
      CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 = 勤怠実績F.交通費 THEN 0 ELSE 1 END
     END
    END
   END
  END 交通費変更フラグ
 FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
 LEFT JOIN
 (SELECT 企業CD, 社員CD, 年月日, 交通費
  FROM B_勤怠実績F WITH(NOLOCK)
  GROUP BY 企業CD, 社員CD, 年月日, 交通費) AS 勤怠実績F
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 勤怠実績F.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 勤怠実績F.社員CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 勤怠実績F.年月日
 WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_2
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_2
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0) AS 更新元
ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 更新元.AspitID
AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 更新元.作成日時
AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 更新元.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 更新元.社員CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 更新元.年月日
WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_3
AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 =:createDateTime_3
AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('checkFlg_1', $meisaiData['checkFlg']);
        $stmt->bindIntValue('workKbn_1', substr($meisaiData['workKbn'], 0, 2));
        $stmt->bindIntValue('workKbn_2', substr($meisaiData['workKbn'], 3, 2));
        $stmt->bindStrValue('workStartTime_1', $meisaiData['workStartTime']);
        $stmt->bindStrValue('workEndTime_1', $meisaiData['workEndTime']);
        $stmt->bindStrValue('rest1StartTime_1', $meisaiData['rest1StartTime']);
        $stmt->bindStrValue('rest1EndTime_1', $meisaiData['rest1EndTime']);
        $stmt->bindStrValue('rest2StartTime_1', $meisaiData['rest2StartTime']);
        $stmt->bindStrValue('rest2EndTime_1', $meisaiData['rest2EndTime']);
        $stmt->bindStrValue('rest3StartTime_1', $meisaiData['rest3StartTime']);
        $stmt->bindStrValue('rest3EndTime_1', $meisaiData['rest3EndTime']);
        $stmt->bindIntValue('count1_1', $meisaiData['count1']);
        $stmt->bindIntValue('count2_1', $meisaiData['count2']);
        $stmt->bindIntValue('count3_1', $meisaiData['count3']);
        $stmt->bindIntValue('count4_1', $meisaiData['count4']);
        $stmt->bindIntValue('count5_1', $meisaiData['count5']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_3', $meisaiData['createDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('employeeCode_1', $meisaiData['employeeCode']);
        $stmt->bindIntValue('employeeCode_2', $meisaiData['employeeCode']);
        $stmt->bindStrValue('nengappi_1', $meisaiData['nengappi']);
        $stmt->bindStrValue('nengappi_2', $meisaiData['nengappi']);

        //UPDATE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(全データ対象の強制更新(欠勤の場合))。
     *
     * @param array $meisaiData 明細データ
     *                          [
     *                          'checkFlg'      =>'確認ﾌﾗｸﾞ',
     *                          'workKbn'       =>'勤務区分(※区分(2桁)＋種別(1桁)＋分類(2桁))',
     *                          'workStartTime' =>'出勤時間',
     *                          'workEndTime    =>'退勤時間',
     *                          'rest1StartTime =>'休憩1開始時間',
     *                          'rest1EndTime   =>'休憩1終了時間',
     *                          'rest2StartTime =>'休憩2開始時間',
     *                          'rest2EndTime   =>'休憩2終了時間',
     *                          'rest3StartTime =>'休憩3開始時間',
     *                          'rest3EndTime   =>'休憩3終了時間',
     *                          'count1         =>'ｶｳﾝﾄ1',
     *                          'count2         =>'ｶｳﾝﾄ2',
     *                          'count3         =>'ｶｳﾝﾄ3',
     *                          'count4         =>'ｶｳﾝﾄ4',
     *                          'count5         =>'ｶｳﾝﾄ5',
     *                          'createDateTime =>'作成日時',
     *                          'kigyoCode      =>'企業CD',
     *                          'employeeCode   =>'社員CD',
     *                          'nengappi       =>'年月日',
     *                          ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateForAllCaseOfAbsence(array $meisaiData): int
    {
        //SQL構築
        $sql = '';
        $sql .= ' UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET';
        $sql .= '  対象ﾌﾗｸﾞ = 1';
        $sql .= ' ,確認ﾌﾗｸﾞ = :checkFlg_1';
        $sql .= ' ,勤務区分 = :workKbn_1';
        $sql .= ' ,出勤時間 = :workStartTime_1';
        $sql .= ' ,退勤時間 = :workEndTime_1';
        $sql .= ' ,休憩1開始時間 = :rest1StartTime_1';
        $sql .= ' ,休憩1終了時間 = :rest1EndTime_1';
        $sql .= ' ,休憩2開始時間 = :rest2StartTime_1';
        $sql .= ' ,休憩2終了時間 = :rest2EndTime_1';
        $sql .= ' ,休憩3開始時間 = :rest3StartTime_1';
        $sql .= ' ,休憩3終了時間 = :rest3EndTime_1';
        $sql .= ' ,ｶｳﾝﾄ1 = :count1_1';
        $sql .= ' ,ｶｳﾝﾄ2 = :count2_1';
        $sql .= ' ,ｶｳﾝﾄ3 = :count3_1';
        $sql .= ' ,ｶｳﾝﾄ4 = :count4_1';
        $sql .= ' ,ｶｳﾝﾄ5 = :count5_1';
        $sql .= ' ,交通費変更フラグ = 0';
        $sql .= ' ,遅刻早退時間 = 0';
        $sql .= ' FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= ' INNER JOIN';
        $sql .= ' (SELECT';
        $sql .= '   WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= '  ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '  LEFT JOIN';
        $sql .= '  (SELECT 企業CD, 社員CD, 年月日, 勤務区分';
        $sql .= '   FROM B_勤怠実績F WITH(NOLOCK)';
        $sql .= '   WHERE 企業CD = :kigyoCode_1';
        $sql .= '   AND 社員CD = :employeeCode_1';
        $sql .= '   AND 年月日 = :nengappi_1) AS 勤怠ﾃﾞｰﾀ存在ﾁｪｯｸ';
        $sql .= '  ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 勤怠ﾃﾞｰﾀ存在ﾁｪｯｸ.企業CD';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 勤怠ﾃﾞｰﾀ存在ﾁｪｯｸ.社員CD';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 勤怠ﾃﾞｰﾀ存在ﾁｪｯｸ.年月日';
        $sql .= '  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_2';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_2';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_2';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_2';
        $sql .= '  AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_2';
        if (substr($meisaiData['workKbn'], 1, 1) === "2") {
            $sql .= '  AND 勤怠ﾃﾞｰﾀ存在ﾁｪｯｸ.企業CD IS NOT NULL';
        }
        $sql .= '  ) AS 更新元';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 更新元.AspitID';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 更新元.作成日時';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 更新元.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 更新元.社員CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 更新元.年月日';
        $sql .= ' WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_3';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時  = :createDateTime_3';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_3';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_3';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_3';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('checkFlg_1', $meisaiData['checkFlg']);
        $stmt->bindIntValue('workKbn_1', substr($meisaiData['workKbn'], 0, 2));
        $stmt->bindStrValue('workStartTime_1', $meisaiData['workStartTime']);
        $stmt->bindStrValue('workEndTime_1', $meisaiData['workEndTime']);
        $stmt->bindStrValue('rest1StartTime_1', $meisaiData['rest1StartTime']);
        $stmt->bindStrValue('rest1EndTime_1', $meisaiData['rest1EndTime']);
        $stmt->bindStrValue('rest2StartTime_1', $meisaiData['rest2StartTime']);
        $stmt->bindStrValue('rest2EndTime_1', $meisaiData['rest2EndTime']);
        $stmt->bindStrValue('rest3StartTime_1', $meisaiData['rest3StartTime']);
        $stmt->bindStrValue('rest3EndTime_1', $meisaiData['rest3EndTime']);
        $stmt->bindIntValue('count1_1', $meisaiData['count1']);
        $stmt->bindIntValue('count2_1', $meisaiData['count2']);
        $stmt->bindIntValue('count3_1', $meisaiData['count3']);
        $stmt->bindIntValue('count4_1', $meisaiData['count4']);
        $stmt->bindIntValue('count5_1', $meisaiData['count5']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_3', $meisaiData['createDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_3', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('employeeCode_1', $meisaiData['employeeCode']);
        $stmt->bindIntValue('employeeCode_2', $meisaiData['employeeCode']);
        $stmt->bindIntValue('employeeCode_3', $meisaiData['employeeCode']);
        $stmt->bindStrValue('nengappi_1', $meisaiData['nengappi']);
        $stmt->bindStrValue('nengappi_2', $meisaiData['nengappi']);
        $stmt->bindStrValue('nengappi_3', $meisaiData['nengappi']);

        //UPDATE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(応援データの更新)。
     *
     * @param array $meisaiData 明細データ
     *                          [
     *                          'createDateTime =>'作成日時',
     *                          'kigyoCode      =>'企業CD',
     *                          'employeeCode   =>'社員CD',
     *                          'nengappi       =>'年月日',
     *                          ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateForOuen(array $meisaiData): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET
対象ﾌﾗｸﾞ = 1
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
INNER JOIN
(SELECT
  WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
 FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
 WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ = 1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_1) AS 更新元
ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 更新元.AspitID
AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 更新元.作成日時
AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 更新元.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 更新元.社員CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 更新元.年月日
WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時  = :createDateTime_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', $meisaiData['createDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('employeeCode_1', $meisaiData['employeeCode']);
        $stmt->bindIntValue('employeeCode_2', $meisaiData['employeeCode']);
        $stmt->bindStrValue('nengappi_1', $meisaiData['nengappi']);
        $stmt->bindStrValue('nengappi_2', $meisaiData['nengappi']);

        //UPDATE実行
        $stmt->executeSql();
        $stmt = NULL;

        //SQL構築
        $sql = '';
        $sql .= ' UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET';
        $sql .= '  応援交通費変更フラグ =';
        $sql .= '  CASE WHEN B_応援実績F.応援交通費変更フラグ = 1 THEN 1 ELSE';
        $sql .= '   CASE WHEN B_応援実績F.企業CD IS NULL THEN';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 = ISNULL(従業員別応援先店舗.応援交通費, 0) THEN 0 ELSE 1 END';
        $sql .= '   ELSE';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 = B_応援実績F.応援交通費 THEN 0 ELSE 1 END';
        $sql .= '   END';
        $sql .= '  END';
        $sql .= ' ,交通費支払元変更フラグ =';
        $sql .= '  CASE WHEN B_応援実績F.交通費支払元変更フラグ = 1 THEN 1 ELSE';
        $sql .= '   CASE WHEN B_応援実績F.企業CD IS NULL THEN';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 = 従業員別応援先店舗.交通費支払元 THEN 0 ELSE 1 END';
        $sql .= '   ELSE';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 = B_応援実績F.交通費支払元 THEN 0 ELSE 1 END';
        $sql .= '   END';
        $sql .= '  END';
        $sql .= ' ,応援交通費 =';
        $sql .= '  CASE WHEN B_応援実績F.応援交通費変更フラグ = 1 OR WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 > 0 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 ELSE';
        $sql .= '   CASE WHEN B_応援実績F.企業CD IS NULL THEN';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 = ISNULL(従業員別応援先店舗.応援交通費, 0) THEN ISNULL(従業員別応援先店舗.応援交通費, 0) ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 END';
        $sql .= '   ELSE';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 = B_応援実績F.応援交通費 THEN ISNULL(従業員別応援先店舗.応援交通費, 0) ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 END';
        $sql .= '   END';
        $sql .= '  END';
        $sql .= ' ,交通費支払元 =';
        $sql .= '  CASE WHEN B_応援実績F.交通費支払元変更フラグ = 1 OR WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 > 0 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 ELSE';
        $sql .= '   CASE WHEN B_応援実績F.企業CD IS NULL THEN';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 = 従業員別応援先店舗.交通費支払元 THEN ISNULL(従業員別応援先店舗.交通費支払元, 0) ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 END';
        $sql .= '   ELSE';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 = B_応援実績F.交通費支払元 THEN ISNULL(従業員別応援先店舗.交通費支払元, 0) ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 END';
        $sql .= '   END';
        $sql .= '  END';
        $sql .= ' FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= ' LEFT JOIN B_応援実績F WITH(NOLOCK)';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = B_応援実績F.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = B_応援実績F.社員CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = B_応援実績F.年月日';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.出勤時間 = B_応援実績F.応援開始時間';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.退勤時間 = B_応援実績F.応援終了時間';
        $sql .= ' LEFT JOIN (';
        $sql .= $this->getSelectedOuenTenpoSubQuery('prefix', '1');
        $sql .= ' ) AS 従業員別応援先店舗';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 従業員別応援先店舗.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD = 従業員別応援先店舗.応援先店舗CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 従業員別応援先店舗.社員CD';
        $sql .= ' WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ = 1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援区分 = 1';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, 'prefix', $meisaiData['kigyoCode'], $meisaiData['nengappi'], $meisaiData['employeeCode'], '1');
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $meisaiData['createDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('employeeCode_1', $meisaiData['employeeCode']);
        $stmt->bindStrValue('nengappi_1', $meisaiData['nengappi']);

        //UPDATE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }
    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(応援データの強制更新)。
     * 
     * ※強制でない更新との違いは、[応援交通費],[交通費支払元]について各変更フラグが0かつ[応援交通費]>0の場合にマスタ値をセットするかどうかのみ
     *
     * @param array $meisaiData 明細データ
     *                          [
     *                          'createDateTime =>'作成日時',
     *                          'kigyoCode      =>'企業CD',
     *                          'employeeCode   =>'社員CD',
     *                          'nengappi       =>'年月日',
     *                          ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateForOuenForAll(array $meisaiData): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET
対象ﾌﾗｸﾞ = 1
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
INNER JOIN
(SELECT
  WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
 FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
 WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ = 1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_1) AS 更新元
ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 更新元.AspitID
AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 更新元.作成日時
AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 更新元.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 更新元.社員CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 更新元.年月日
WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時  = :createDateTime_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', $meisaiData['createDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('employeeCode_1', $meisaiData['employeeCode']);
        $stmt->bindIntValue('employeeCode_2', $meisaiData['employeeCode']);
        $stmt->bindStrValue('nengappi_1', $meisaiData['nengappi']);
        $stmt->bindStrValue('nengappi_2', $meisaiData['nengappi']);

        //UPDATE実行
        $stmt->executeSql();
        $stmt = NULL;

        //SQL構築
        $sql = '';
        $sql .= ' UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET';
        $sql .= '  応援交通費変更フラグ =';
        $sql .= '  CASE WHEN B_応援実績F.応援交通費変更フラグ = 1 THEN 1 ELSE';
        $sql .= '   CASE WHEN B_応援実績F.企業CD IS NULL THEN';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 = ISNULL(従業員別応援先店舗.応援交通費, 0) THEN 0 ELSE 1 END';
        $sql .= '   ELSE';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 = B_応援実績F.応援交通費 THEN 0 ELSE 1 END';
        $sql .= '   END';
        $sql .= '  END';
        $sql .= ' ,交通費支払元変更フラグ =';
        $sql .= '  CASE WHEN B_応援実績F.交通費支払元変更フラグ = 1 THEN 1 ELSE';
        $sql .= '   CASE WHEN B_応援実績F.企業CD IS NULL THEN';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 = 従業員別応援先店舗.交通費支払元 THEN 0 ELSE 1 END';
        $sql .= '   ELSE';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 = B_応援実績F.交通費支払元 THEN 0 ELSE 1 END';
        $sql .= '   END';
        $sql .= '  END';
        $sql .= ' ,応援交通費 =';
        $sql .= '  CASE WHEN B_応援実績F.応援交通費変更フラグ = 1 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 ELSE';
        $sql .= '   CASE WHEN B_応援実績F.企業CD IS NULL THEN';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 = ISNULL(従業員別応援先店舗.応援交通費, 0) THEN ISNULL(従業員別応援先店舗.応援交通費, 0) ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 END';
        $sql .= '   ELSE';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 = B_応援実績F.応援交通費 THEN ISNULL(従業員別応援先店舗.応援交通費, 0) ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.応援交通費 END';
        $sql .= '   END';
        $sql .= '  END';
        $sql .= ' ,交通費支払元 =';
        $sql .= '  CASE WHEN B_応援実績F.交通費支払元変更フラグ = 1 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 ELSE';
        $sql .= '   CASE WHEN B_応援実績F.企業CD IS NULL THEN';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 = 従業員別応援先店舗.交通費支払元 THEN ISNULL(従業員別応援先店舗.交通費支払元, 0) ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 END';
        $sql .= '   ELSE';
        $sql .= '    CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 = B_応援実績F.交通費支払元 THEN ISNULL(従業員別応援先店舗.交通費支払元, 0) ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.交通費支払元 END';
        $sql .= '   END';
        $sql .= '  END';
        $sql .= ' FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= ' LEFT JOIN B_応援実績F WITH(NOLOCK)';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = B_応援実績F.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = B_応援実績F.社員CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = B_応援実績F.年月日';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.出勤時間 = B_応援実績F.応援開始時間';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.退勤時間 = B_応援実績F.応援終了時間';
        $sql .= ' LEFT JOIN (';
        $sql .= $this->getSelectedOuenTenpoSubQuery('prefix', '1');
        $sql .= ' ) AS 従業員別応援先店舗';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 従業員別応援先店舗.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD = 従業員別応援先店舗.応援先店舗CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 従業員別応援先店舗.社員CD';
        $sql .= ' WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ = 1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 1';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援区分 = 1';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, 'prefix', $meisaiData['kigyoCode'], $meisaiData['nengappi'], $meisaiData['employeeCode'], '1');
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $meisaiData['createDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('employeeCode_1', $meisaiData['employeeCode']);
        $stmt->bindStrValue('nengappi_1', $meisaiData['nengappi']);

        //UPDATE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理。
     * 入社前・退社後(猶予期間を加味する)のデータの勤務区分を「2:公休」に更新する。
     * ※登録時に入社前・退社後が考慮されない「従業員検索」のデータが対象。
     *
     * @param array $meisaiData 明細データ
     *                          [
     *                          'createDateTime =>'作成日時',
     *                          'kigyoCode      =>'企業CD',
     *                          'employeeCode   =>'社員CD',
     *                          'nengappi       =>'年月日',
     *                          ]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateAsLegalHoliday(array $meisaiData): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET
 勤務区分 = 2
,対象ﾌﾗｸﾞ = 0
FROM
(SELECT
  WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
 FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
 INNER JOIN M_社員 WITH(NOLOCK)
 ON M_社員.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD
 AND M_社員.社員CD = WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
 LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = TMP_店舗別勤怠基本.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = TMP_店舗別勤怠基本.店舗CD
 WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ = 1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = :kigyoCode_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = :employeeCode_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = :nengappi_1
 AND M_社員.入社年月日 > CONVERT(NVARCHAR, DATEADD(DAY, TMP_店舗別勤怠基本.入社前猶予期間, WB_勤怠実績ﾃﾞｰﾀ更新F.年月日), 111)
 AND M_社員.退社年月日 < CONVERT(NVARCHAR, DATEADD(DAY, -1 * TMP_店舗別勤怠基本.退社後猶予期間, WB_勤怠実績ﾃﾞｰﾀ更新F.年月日), 111)) AS 更新元
WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時  = :createDateTime_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 更新元.AspitID
AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 更新元.作成日時
AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 更新元.応援ﾌﾗｸﾞ
AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 更新元.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 更新元.社員CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 更新元.年月日
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $meisaiData['hidCreateDateTime']);
        $stmt->bindStrValue('createDateTime_2', $meisaiData['hidCreateDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $meisaiData['hidKigyoCode']);
        $stmt->bindIntValue('employeeCode_1', $meisaiData['hidEmployeeCode_0']);
        $stmt->bindStrValue('nengappi_1', $meisaiData['hidNengappi_0']);

        //UPDATE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * [B_自動打刻管理F2018]登録処理。
     *
     * @param string $createDateTime [B_自動打刻管理F2018].[更新日付]
     * @param string $nengappi       年月日（これ以前の日付のみ登録）
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertAutoDakokuData(string $createDateTime, string $nengappi): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO B_自動打刻管理F2018
(企業CD
,社員CD
,年月日
,状態
,ﾕｰｻﾞID
,更新日付
)
SELECT
 WB_TBL.企業CD
,WB_TBL.社員CD
,WB_TBL.年月日
,8
,:userId
,:createDateTime_1
FROM M_社員 WITH(NOLOCK)
INNER JOIN
(SELECT
  WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
 FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
 WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_2
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ = 1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 <= :nengappi) AS WB_TBL
ON M_社員.企業CD = WB_TBL.企業CD
AND M_社員.社員CD = WB_TBL.社員CD
LEFT JOIN B_自動打刻管理F2018
ON WB_TBL.企業CD = B_自動打刻管理F2018.企業CD
AND WB_TBL.社員CD = B_自動打刻管理F2018.社員CD
AND WB_TBL.年月日 = B_自動打刻管理F2018.年月日
LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
ON M_社員.企業CD = TMP_店舗別勤怠基本.企業CD
AND (CASE WHEN M_社員.新店舗開始日 <= WB_TBL.年月日 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END) = TMP_店舗別勤怠基本.店舗CD
WHERE M_社員.出退勤管理区分 = 1
AND TMP_店舗別勤怠基本.退勤時間設定区分 > 0
AND B_自動打刻管理F2018.企業CD IS NULL
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('nengappi', $nengappi);

        //INSERT実行
        $stmt->executeSql();
        $stmt = NULL;

        //SQL構築
        $sql = <<<SQL
UPDATE B_自動打刻管理F2018 SET
 状態 = 8
,ﾕｰｻﾞID = :userId
,更新日付 = :createDateTime_1
FROM
(SELECT
  WB_TBL.企業CD
 ,WB_TBL.社員CD
 ,WB_TBL.年月日
 FROM M_社員 WITH(NOLOCK)
 INNER JOIN
 (SELECT
   WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD
  ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
  ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
  WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_2
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ = 1
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 <= :nengappi) AS WB_TBL
 ON M_社員.企業CD = WB_TBL.企業CD
 AND M_社員.社員CD = WB_TBL.社員CD
 INNER JOIN B_自動打刻管理F2018
 ON WB_TBL.企業CD = B_自動打刻管理F2018.企業CD
 AND WB_TBL.社員CD = B_自動打刻管理F2018.社員CD
 AND WB_TBL.年月日 = B_自動打刻管理F2018.年月日
 AND B_自動打刻管理F2018.状態 = 0
 LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
 ON M_社員.企業CD = TMP_店舗別勤怠基本.企業CD
 AND (CASE WHEN M_社員.新店舗開始日 <= WB_TBL.年月日 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END) = TMP_店舗別勤怠基本.店舗CD
 WHERE M_社員.出退勤管理区分 = 1
 AND TMP_店舗別勤怠基本.退勤時間設定区分 > 0) AS 更新元
WHERE B_自動打刻管理F2018.企業CD = 更新元.企業CD
AND B_自動打刻管理F2018.社員CD = 更新元.社員CD
AND B_自動打刻管理F2018.年月日 = 更新元.年月日
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('nengappi', $nengappi);

        //UPDATE実行
        $rowCount = $stmt->executeSql();
        return $rowCount;
    }

    /**
     * 『他店応援ありで交通費加算区分＝０の場合の交通費クリア更新』
     *
     * ・他店応援あり
     * ・[実労働時間]＞0
     * ・交通費加算区分＝０
     * ・[交通費変更フラグ]＝０
     * をすべて満たすとき
     * ・[交通費変更フラグ]＝１
     * ・[自店交通費]＝０
     * にする
     * ※V2A9-854 自店交通費の仕様改修（s-1216）の対応
     *
     * @param string $createDateTime 作成日時
     * @return void
     * @throws AspitDatabaseException DBエラー時
     */
    public function updateWorkForKintaiResultUpdateTrafficCost(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WB_勤怠実績ﾃﾞｰﾀ更新F] SET
 [自店交通費] = 0
,[交通費変更フラグ] = 1
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [応援ﾌﾗｸﾞ] = 0
 AND [実労働時間] > 0
 AND [交通費加算区分] = 0
 AND [交通費変更フラグ] = 0
 AND EXISTS (
SELECT * FROM [WB_勤怠実績ﾃﾞｰﾀ更新F] AS 応援
 WHERE 応援.[作成日時] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
 AND 応援.[AspitID] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[AspitID]
 AND 応援.[応援ﾌﾗｸﾞ] = 1
 AND 応援.[企業CD] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[企業CD]
 AND 応援.[社員CD] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[社員CD]
 AND 応援.[年月日] = [WB_勤怠実績ﾃﾞｰﾀ更新F].[年月日]
 AND 応援.[応援先店舗CD] <> [WB_勤怠実績ﾃﾞｰﾀ更新F].[店舗CD]
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());

        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード取得処理。
     * 自店交通費の上限値情報を取得する。
     *
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectTrafficCostInfo(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
,WB_勤怠実績ﾃﾞｰﾀ更新F.氏名
,WB_勤怠実績ﾃﾞｰﾀ更新F.表示用社員CD
,WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 AS 入力値
,B_勤怠実績F.交通費 AS 更新値
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
LEFT JOIN B_勤怠実績F WITH(NOLOCK)
ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = B_勤怠実績F.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = B_勤怠実績F.社員CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = B_勤怠実績F.年月日
WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1
AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1
AND WB_勤怠実績ﾃﾞｰﾀ更新F.交通費区分 = 2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
AND WB_勤怠実績ﾃﾞｰﾀ更新F.出勤ﾌﾗｸﾞ = 0
AND WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 <> B_勤怠実績F.交通費
AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD IN
(SELECT 社員CD FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
 WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_2
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_2
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.交通費区分 = 2
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.出勤ﾌﾗｸﾞ = 0
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費 <> B_勤怠実績F.交通費
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ = 1)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);

        return $stmt->selectArrayData();
    }

    /**
     * [B_勤怠実績再計算対象]レコード削除処理。
     *
     * @param string $kigyoCode    [B_勤怠実績再計算対象].[企業CD]
     * @param string $employeeCode [B_勤怠実績再計算対象].[社員CD]
     * @param string $getsudo      [B_勤怠実績再計算対象].[対象月度]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function deleteKintaiReCalculationData(string $kigyoCode, string $employeeCode, string $getsudo): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[B_勤怠実績再計算対象]
WHERE [dbo].[B_勤怠実績再計算対象].[企業CD] = :kigyoCode
AND [dbo].[B_勤怠実績再計算対象].[社員CD] = :employeeCode
AND [dbo].[B_勤怠実績再計算対象].[対象月度] = :getsudo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        $stmt->bindStrValue('getsudo', $getsudo);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]登録処理(シフト反映 or シフト上書反映)。
     *
     * @param array $meisaiData 明細データ
     * @throws AspitException   DBエラー発生時
     */
    public function registerWorkForKintaiResultUpdateForShift(array $meisaiData)
    {
        // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新(シフト反映済みの応援データを初期化)
        $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateForShift：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(シフト反映済みの応援データを初期化)');
        $this->updateWorkForKintaiResultUpdateForShift($meisaiData['hidCreateDateTime']);

        // [WB_勤怠実績ﾃﾞｰﾀ更新F]取得(応援シフト反映用)
        $this->logger->debug('Tbf050Dao->selectWorkKintaiResultForOuenShift：[WB_勤怠実績ﾃﾞｰﾀ更新F]取得(応援シフト反映用)');
        $workMeisai = $this->selectWorkKintaiResultForOuenShift($meisaiData['hidCreateDateTime']);

        foreach ($workMeisai as $key => $row) {
            if (($meisaiData['shiftKbn'] === "0" && $row['勤務区分'] === "2") || $meisaiData['shiftKbn'] === "1") {
                $array = [
                    'shiftKbn'       => $meisaiData['shiftKbn'],
                    'createDateTime' => $meisaiData['hidCreateDateTime'],
                    'kigyoCode'      => $meisaiData['hidKigyoCode'],
                    'employeeCode'   => $row['社員CD'],
                    'nengappi'       => $row['年月日'],
                    'today'          => $meisaiData['today'],
                ];
                // [WB_勤怠実績ﾃﾞｰﾀ更新F]登録(シフト応援データを登録)
                $this->logger->debug('Tbf050Dao->insertWorkForKintaiResultUpdateForShift：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(シフト応援データを登録)');
                $this->insertWorkForKintaiResultUpdateForShift($array);
            }
        }
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理。
     * シフト反映済みの応援データを初期化する。
     *
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateForShift(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET
ｼﾌﾄ反映済 = 0
WHERE AspitID = :aspitId
AND 作成日時 = :createDateTime
AND 応援ﾌﾗｸﾞ= 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);

        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード取得処理。
     * 応援シフト反映用。
     *
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    private function selectWorkKintaiResultForOuenShift(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
,WB_勤怠実績ﾃﾞｰﾀ更新F.勤務区分
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1
AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1
AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);

        return $stmt->selectArrayData();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]登録処理。
     *
     * シフト応援データを登録する。(DELETE → INSERT)
     * 未来日のデータは登録しない。
     *
     * @param array $meisaiData 明細データ
     *                          [
     *                          'createDateTime =>'作成日時',
     *                          'kigyoCode      =>'企業CD',
     *                          'employeeCode   =>'社員CD',
     *                          'nengappi       =>'年月日',
     *                          'shiftKbn       =>'シフト区分',
     *                          'today'         =>'当日度',
     *                          ]
     * @throws AspitException DBエラー発生時
     */
    private function insertWorkForKintaiResultUpdateForShift(array $meisaiData)
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' DELETE FROM [dbo].[WB_勤怠実績ﾃﾞｰﾀ更新F]';
        $sql .= ' FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= ' INNER JOIN';
        $sql .= ' (SELECT';
        $sql .= '   勤怠ﾃﾞｰﾀ.企業CD';
        $sql .= '  ,勤怠ﾃﾞｰﾀ.社員CD';
        $sql .= '  ,勤怠ﾃﾞｰﾀ.年月日';
        $sql .= '  FROM';
        $sql .= '  (SELECT';
        $sql .= '    企業CD';
        $sql .= '   ,社員CD';
        $sql .= '   ,年月日';
        $sql .= '   FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '   WHERE AspitID = :aspitId_1';
        $sql .= '   AND 作成日時 = :createDateTime_1';
        $sql .= '   AND 企業CD = :kigyoCode_1';
        $sql .= '   AND 社員CD = :employeeCode_1';
        $sql .= '   AND 年月日 = :nengappi_1';
        $sql .= '   AND 応援ﾌﾗｸﾞ = 0';
        $sql .= '   AND 応援区分 = 1';
        $sql .= '   AND ｼﾌﾄ反映ﾌﾗｸﾞ = 1';
        $sql .= '   AND NOT (勤怠締集計 = 1 OR 勤怠締企業 = 1 OR 勤怠締店舗 = 1 OR WEB修正区分 = 2 OR';
        $sql .= '            (社員区分 = 0 AND WEB修正区分 = 1) OR';
        $sql .= '            (勤怠ﾁｪｯｸ区分 > 0 AND 店舗確認済 = 1) OR';
        $sql .= '            (CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗 = 0 THEN 勤怠ｺﾝﾄﾛｰﾙ企業 ELSE 勤怠ｺﾝﾄﾛｰﾙ店舗 END) = 2)';
        $sql .= '   GROUP BY 企業CD, 社員CD, 年月日) AS 勤怠ﾃﾞｰﾀ';
        $sql .= '  LEFT JOIN';
        $sql .= '  (SELECT';
        $sql .= '    企業CD';
        $sql .= '   ,社員CD';
        $sql .= '   ,年月日';
        $sql .= '   FROM B_応援実績F WITH(NOLOCK)';
        $sql .= '   WHERE 企業CD = :kigyoCode_2';
        $sql .= '   AND 社員CD = :employeeCode_2';
        $sql .= '   AND 年月日 = :nengappi_2';
        $sql .= '   GROUP BY 企業CD, 社員CD, 年月日) AS 応援ﾃﾞｰﾀ';
        $sql .= '  ON 勤怠ﾃﾞｰﾀ.企業CD = 応援ﾃﾞｰﾀ.企業CD';
        $sql .= '  AND 勤怠ﾃﾞｰﾀ.社員CD = 応援ﾃﾞｰﾀ.社員CD';
        $sql .= '  AND 勤怠ﾃﾞｰﾀ.年月日 = 応援ﾃﾞｰﾀ.年月日';
        $sql .= '  LEFT JOIN';
        $sql .= '  (SELECT';
        $sql .= '    企業CD';
        $sql .= '   ,社員CD';
        $sql .= '   ,年月日';
        $sql .= '   FROM E_応援F WITH(NOLOCK)';
        $sql .= '   WHERE 企業CD = :kigyoCode_3';
        $sql .= '   AND 社員CD = :employeeCode_3';
        $sql .= '   AND 年月日 = :nengappi_3';
        $sql .= '   GROUP BY 企業CD, 社員CD, 年月日) AS ｼﾌﾄﾃﾞｰﾀ';
        $sql .= '  ON 勤怠ﾃﾞｰﾀ.企業CD = ｼﾌﾄﾃﾞｰﾀ.企業CD';
        $sql .= '  AND 勤怠ﾃﾞｰﾀ.社員CD = ｼﾌﾄﾃﾞｰﾀ.社員CD';
        $sql .= '  AND 勤怠ﾃﾞｰﾀ.年月日 = ｼﾌﾄﾃﾞｰﾀ.年月日';
        $sql .= '  WHERE 勤怠ﾃﾞｰﾀ.企業CD IS NOT NULL';
        if ($meisaiData['shiftKbn'] === "0") {
            $sql .= '  AND 応援ﾃﾞｰﾀ.企業CD IS NOT NULL';
        }
        $sql .= '  AND ｼﾌﾄﾃﾞｰﾀ.企業CD IS NOT NULL';
        $sql .= '  ) AS 削除対象';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 削除対象.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 削除対象.社員CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 削除対象.年月日';
        $sql .= ' WHERE AspitID = :aspitId_2';
        $sql .= ' AND 作成日時 = :createDateTime_2';
        $sql .= ' AND 応援ﾌﾗｸﾞ = 1';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', $meisaiData['createDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_3', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('employeeCode_1', $meisaiData['employeeCode']);
        $stmt->bindIntValue('employeeCode_2', $meisaiData['employeeCode']);
        $stmt->bindIntValue('employeeCode_3', $meisaiData['employeeCode']);
        $stmt->bindStrValue('nengappi_1', $meisaiData['nengappi']);
        $stmt->bindStrValue('nengappi_2', $meisaiData['nengappi']);
        $stmt->bindStrValue('nengappi_3', $meisaiData['nengappi']);

        //DELETE実行
        $stmt->executeSql();
        $stmt = NULL;

        //SQL構築
        $sql = '';
        $sql .= ' INSERT INTO';
        $sql .= ' WB_勤怠実績ﾃﾞｰﾀ更新F';
        $sql .= ' (AspitID';
        $sql .= ' ,作成日時';
        $sql .= ' ,対象ﾌﾗｸﾞ';
        $sql .= ' ,応援ﾌﾗｸﾞ';
        $sql .= ' ,企業CD';
        $sql .= ' ,社員CD';
        $sql .= ' ,年月日';
        $sql .= ' ,適用区分';
        $sql .= ' ,店舗CD';
        $sql .= ' ,部署CD';
        $sql .= ' ,業態CD';
        $sql .= ' ,出勤時間';
        $sql .= ' ,退勤時間';
        $sql .= ' ,応援先店舗CD';
        $sql .= ' ,応援先部署CD';
        $sql .= ' ,応援先業態CD';
        $sql .= ' ,応援先FCｵｰﾅｰ企業CD';
        $sql .= ' ,応援交通費';
        $sql .= ' ,交通費支払元';
        $sql .= ' ,交通費区分';
        $sql .= ' ,社員交通費';
        $sql .= ' ,自店交通費';
        $sql .= ' ,交通費加算区分';
        $sql .= ' ,修正ﾌﾗｸﾞ';
        $sql .= ' ,ｼﾌﾄ反映済';
        $sql .= ' ,表示用社員CD';
        $sql .= ' ,ﾕｰｻﾞID';
        $sql .= ' )';
        $sql .= ' SELECT';
        $sql .= '  :aspitId_1 AS AspitID';
        $sql .= ' ,:createDateTime_1 AS 作成日時';
        $sql .= ' ,1 AS 対象ﾌﾗｸﾞ';
        $sql .= ' ,1 AS 応援ﾌﾗｸﾞ';
        $sql .= ' ,勤怠ﾃﾞｰﾀ.企業CD';
        $sql .= ' ,勤怠ﾃﾞｰﾀ.社員CD';
        $sql .= ' ,ｼﾌﾄﾃﾞｰﾀ.年月日';
        $sql .= ' ,ISNULL(TMP_日別店舗別単価時間設定.適用区分, 0) AS 適用区分';
        $sql .= ' ,勤怠ﾃﾞｰﾀ.店舗CD';
        $sql .= ' ,勤怠ﾃﾞｰﾀ.部署CD';
        $sql .= ' ,勤怠ﾃﾞｰﾀ.業態CD';
        $sql .= ' ,ｼﾌﾄﾃﾞｰﾀ.応援開始時間 AS 出勤時間';
        $sql .= ' ,ｼﾌﾄﾃﾞｰﾀ.応援終了時間 AS 退勤時間';
        $sql .= ' ,ｼﾌﾄﾃﾞｰﾀ.店舗CD AS 応援先店舗CD';
        $sql .= ' ,ｼﾌﾄﾃﾞｰﾀ.部署CD AS 応援先部署CD';
        $sql .= ' ,M_店舗.業態CD';
        $sql .= ' ,M_店舗.FCｵｰﾅｰ企業CD';
        $sql .= ' ,ISNULL(従業員別応援先店舗.応援交通費, 0) AS 応援交通費';
        $sql .= ' ,CASE WHEN 勤怠ﾃﾞｰﾀ.店舗CD = 従業員別応援先店舗.応援先店舗CD THEN 0 ELSE 従業員別応援先店舗.交通費支払元 END AS 交通費支払元';
        $sql .= ' ,勤怠ﾃﾞｰﾀ.交通費区分 AS 交通費区分';
        $sql .= ' ,勤怠ﾃﾞｰﾀ.社員交通費 AS 社員交通費';
        $sql .= ' ,勤怠ﾃﾞｰﾀ.自店交通費 AS 自店交通費';
        $sql .= ' ,勤怠ﾃﾞｰﾀ.交通費加算区分 AS 交通費加算区分';
        $sql .= ' ,勤怠ﾃﾞｰﾀ.修正ﾌﾗｸﾞ AS 修正ﾌﾗｸﾞ';
        $sql .= ' ,1 AS ｼﾌﾄ反映済';
        $sql .= ' ,勤怠ﾃﾞｰﾀ.表示用社員CD AS 表示用社員CD';
        $sql .= ' ,:userId_1 AS ﾕｰｻﾞID';
        $sql .= ' FROM';
        $sql .= ' (SELECT';
        $sql .= '   企業CD';
        $sql .= '  ,社員CD';
        $sql .= '  ,年月日';
        $sql .= '  ,氏名';
        $sql .= '  ,社員区分';
        $sql .= '  ,出勤時間まるめ';
        $sql .= '  ,休憩時間まるめ';
        $sql .= '  ,交通費区分';
        $sql .= '  ,社員交通費';
        $sql .= '  ,自店交通費';
        $sql .= '  ,交通費加算区分';
        $sql .= '  ,修正ﾌﾗｸﾞ';
        $sql .= '  ,店舗CD';
        $sql .= '  ,部署CD';
        $sql .= '  ,業態CD';
        $sql .= '  ,表示用社員CD';
        $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '  WHERE AspitID = :aspitId_2';
        $sql .= '  AND 作成日時 = :createDateTime_2';
        $sql .= '  AND 企業CD = :kigyoCode_1';
        $sql .= '  AND 社員CD = :employeeCode_1';
        $sql .= '  AND 年月日 = :nengappi_1';
        $sql .= '  AND 応援ﾌﾗｸﾞ = 0';
        $sql .= '  AND 応援区分 = 1';
        $sql .= '  AND ｼﾌﾄ反映ﾌﾗｸﾞ = 1';
        $sql .= '  AND NOT (勤怠締集計 = 1 OR 勤怠締企業 = 1 OR 勤怠締店舗 = 1 OR';
        $sql .= '           (勤怠ﾁｪｯｸ区分 > 0 AND 店舗確認済 = 1) OR WEB修正区分 = 2 OR';
        $sql .= '           (社員区分 = 0 AND WEB修正区分 = 1) OR';
        $sql .= '           (CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗 = 0 THEN 勤怠ｺﾝﾄﾛｰﾙ企業 ELSE 勤怠ｺﾝﾄﾛｰﾙ店舗 END) = 2)) AS 勤怠ﾃﾞｰﾀ';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   企業CD';
        $sql .= '  ,社員CD';
        $sql .= '  ,年月日';
        $sql .= '  FROM B_応援実績F WITH(NOLOCK)';
        $sql .= '  WHERE 企業CD = :kigyoCode_2';
        $sql .= '  AND 社員CD = :employeeCode_2';
        $sql .= '  AND 年月日 = :nengappi_2';
        $sql .= '  GROUP BY 企業CD, 社員CD, 年月日) AS 応援ﾃﾞｰﾀ';
        $sql .= ' ON 勤怠ﾃﾞｰﾀ.企業CD = 応援ﾃﾞｰﾀ.企業CD';
        $sql .= ' AND 勤怠ﾃﾞｰﾀ.社員CD = 応援ﾃﾞｰﾀ.社員CD';
        $sql .= ' AND 勤怠ﾃﾞｰﾀ.年月日 = 応援ﾃﾞｰﾀ.年月日';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   企業CD';
        $sql .= '  ,社員CD';
        $sql .= '  ,年月日';
        $sql .= '  ,店舗CD';
        $sql .= '  ,部署CD';
        $sql .= '  ,応援開始時間';
        $sql .= '  ,応援終了時間';
        $sql .= '  FROM E_応援F WITH(NOLOCK)';
        $sql .= '  WHERE 企業CD = :kigyoCode_3';
        $sql .= '  AND 社員CD = :employeeCode_3';
        $sql .= '  AND 年月日 = :nengappi_3) AS ｼﾌﾄﾃﾞｰﾀ';
        $sql .= ' ON 勤怠ﾃﾞｰﾀ.企業CD = ｼﾌﾄﾃﾞｰﾀ.企業CD';
        $sql .= ' AND 勤怠ﾃﾞｰﾀ.社員CD = ｼﾌﾄﾃﾞｰﾀ.社員CD';
        $sql .= ' AND 勤怠ﾃﾞｰﾀ.年月日 = ｼﾌﾄﾃﾞｰﾀ.年月日';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   企業CD';
        $sql .= '  ,店舗CD';
        $sql .= '  ,業態CD';
        $sql .= '  ,FCｵｰﾅｰ企業CD';
        $sql .= '  FROM M_店舗 WITH(NOLOCK)';
        $sql .= '  WHERE 企業CD = :kigyoCode_4) AS M_店舗';
        $sql .= ' ON ｼﾌﾄﾃﾞｰﾀ.企業CD = M_店舗.企業CD';
        $sql .= ' AND ｼﾌﾄﾃﾞｰﾀ.店舗CD = M_店舗.店舗CD';
        $sql .= ' LEFT JOIN (';
        $sql .= $this->getSelectedOuenTenpoSubQuery('prefix', '1');
        $sql .= ' ) AS 従業員別応援先店舗';
        $sql .= ' ON 従業員別応援先店舗.企業CD = ｼﾌﾄﾃﾞｰﾀ.企業CD';
        $sql .= ' AND 従業員別応援先店舗.社員CD = ｼﾌﾄﾃﾞｰﾀ.社員CD';
        $sql .= ' AND 従業員別応援先店舗.応援先店舗CD = ｼﾌﾄﾃﾞｰﾀ.店舗CD';
        $sql .= ' LEFT JOIN TMP_日別店舗別単価時間設定 WITH(NOLOCK)';
        $sql .= ' ON 勤怠ﾃﾞｰﾀ.企業CD = TMP_日別店舗別単価時間設定.企業CD';
        $sql .= ' AND 勤怠ﾃﾞｰﾀ.店舗CD = TMP_日別店舗別単価時間設定.店舗CD';
        $sql .= ' AND 勤怠ﾃﾞｰﾀ.年月日 = TMP_日別店舗別単価時間設定.年月日';
        $sql .= ' WHERE 勤怠ﾃﾞｰﾀ.企業CD IS NOT NULL';
        if ($meisaiData['shiftKbn'] === "0") {
            $sql .= ' AND 応援ﾃﾞｰﾀ.企業CD IS NULL';
        }
        $sql .= ' AND ｼﾌﾄﾃﾞｰﾀ.企業CD IS NOT NULL';
        $sql .= ' AND ｼﾌﾄﾃﾞｰﾀ.年月日 <= :today';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedOuenTenpoSubQueryValue($stmt, 'prefix', $meisaiData['kigyoCode'], $meisaiData['nengappi'], $meisaiData['employeeCode'], '1');
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $meisaiData['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', $meisaiData['createDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_3', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_4', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('employeeCode_1', $meisaiData['employeeCode']);
        $stmt->bindIntValue('employeeCode_2', $meisaiData['employeeCode']);
        $stmt->bindIntValue('employeeCode_3', $meisaiData['employeeCode']);
        $stmt->bindStrValue('nengappi_1', $meisaiData['nengappi']);
        $stmt->bindStrValue('nengappi_2', $meisaiData['nengappi']);
        $stmt->bindStrValue('nengappi_3', $meisaiData['nengappi']);
        $stmt->bindStrValue('today', $meisaiData['today']);

        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード取得処理。
     *
     * シフト勤怠データを取得する。
     * 未来日かつ種別 = 0:出勤のシフトは反映しないため取得しない。
     * 「年月日 > 3か月後」のシフトは反映しないため取得しない。
     * 未来日かつシフト反映前のワークで種別 = 0:出勤である行に対するシフトは反映しないため取得しない。
     *
     * @param array $meisaiData 明細データ
     *                          [
     *                          'hidCreateDateTime =>'作成日時',
     *                          'hidKigyoCode      =>'企業CD',
     *                          'hidTenpoPkey      =>'店舗CD',
     *                          'today'            =>'当日度'
     *                          ]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectShiftKintaiData(array $meisaiData): array
    {
        //SQL構築
        $sql = '';
        $sql .= ' SELECT';
        $sql .= '  CASE WHEN E_勤怠F.企業CD IS NULL THEN 0 ELSE 1 END AS 勤怠ｼﾌﾄﾃﾞｰﾀ有';
        $sql .= ' ,E_勤怠F.勤務区分';
        $sql .= ' ,VM_勤怠基本勤務区分設定2018.種別';
        $sql .= ' ,VM_勤怠基本勤務区分設定2018.分類';
        $sql .= ' ,E_勤怠F.出勤時間';
        $sql .= ' ,E_勤怠F.退勤時間';
        $sql .= ' ,E_勤怠F.休憩1開始時間';
        $sql .= ' ,E_勤怠F.休憩1終了時間';
        $sql .= ' ,E_勤怠F.休憩2開始時間';
        $sql .= ' ,E_勤怠F.休憩2終了時間';
        $sql .= ' ,E_勤怠F.休憩3開始時間';
        $sql .= ' ,E_勤怠F.休憩3終了時間';
        $sql .= ' ,CASE WHEN 応援ｼﾌﾄﾃﾞｰﾀ.企業CD IS NULL THEN 0 ELSE 1 END AS 応援ｼﾌﾄﾃﾞｰﾀ有';
        if ($meisaiData['hidTenpoPkey'] !== "0") {
            $sql .= ' ,CASE WHEN 応援区分 = 0 THEN 0 WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = :tenpoCode_1 THEN 0 ELSE 1 END AS 応援者';
        } else {
            $sql .= ' ,0 AS 応援者';
        }
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.交通費加算区分';
        $sql .= ' ,ISNULL(WB_勤怠実績ﾃﾞｰﾀ更新F.自店交通費, 0) 自店交通費';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員交通費';
        $sql .= ' ,ｿｰﾄ社員M.ｿｰﾄ社員CD AS 社員CD';
        $sql .= ' ,ISNULL(';
        $sql .= '  (SELECT SUM(実労働時間)';
        $sql .= '   FROM E_応援F WITH(NOLOCK)';
        $sql .= '   WHERE E_応援F.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= '   AND E_応援F.社員CD = WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD';
        $sql .= '   AND E_応援F.年月日 = WB_勤怠実績ﾃﾞｰﾀ更新F.年月日), 0) AS 応援時間';
        $sql .= ' ,TMP_店舗別勤怠基本.時間表示方法';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD AS 企業';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD AS 社員';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        $sql .= ' ,CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠締集計 = 1 OR WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠締企業 = 1 OR WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠締店舗 = 1 OR WB_勤怠実績ﾃﾞｰﾀ更新F.WEB修正区分 = 2';
        $sql .= '  OR (WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 AND WB_勤怠実績ﾃﾞｰﾀ更新F.WEB修正区分 = 1)';
        $sql .= '  OR (WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ﾁｪｯｸ区分 > 0 AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗確認済 = 1)';
        $sql .= '  OR (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ｺﾝﾄﾛｰﾙ店舗 = 0 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ｺﾝﾄﾛｰﾙ企業 ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ｺﾝﾄﾛｰﾙ店舗 END) = 2';
        $sql .= '  THEN 1 ELSE 0 END AS 入力制御';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.ｼﾌﾄ反映ﾌﾗｸﾞ';
        $sql .= ' ,WB_勤怠実績ﾃﾞｰﾀ更新F.勤務区分 AS 反映前勤務区分';
        $sql .= ' ,:shiftKubun_1 AS ｼﾌﾄ区分';
        $sql .= ' FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= ' LEFT JOIN E_勤怠F WITH(NOLOCK)';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = E_勤怠F.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = E_勤怠F.社員CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = E_勤怠F.年月日';
        $sql .= ' AND NOT EXISTS (';
        $sql .= '   SELECT *';
        $sql .= '   FROM E_勤怠F AS TMP WITH (NOLOCK)';
        $sql .= '   WHERE TMP.企業CD = E_勤怠F.企業CD';
        $sql .= '     AND TMP.社員CD = E_勤怠F.社員CD';
        $sql .= '     AND TMP.年月日 = E_勤怠F.年月日';
        $sql .= '     AND TMP.年月日 > :today_1';
        $sql .= '     AND EXISTS (';
        $sql .= '       SELECT *';
        $sql .= '       FROM VM_勤怠基本勤務区分設定2018 WITH (NOLOCK)';
        $sql .= '       WHERE VM_勤怠基本勤務区分設定2018.企業CD = TMP.企業CD';
        $sql .= '         AND VM_勤怠基本勤務区分設定2018.店舗CD = TMP.店舗CD';
        $sql .= '         AND VM_勤怠基本勤務区分設定2018.区分 = TMP.勤務区分';
        $sql .= '         AND VM_勤怠基本勤務区分設定2018.種別 = 0'; //0:出勤
        $sql .= '       )';
        $sql .= '   )';
        $sql .= ' AND NOT EXISTS (';
        $sql .= '   SELECT *';
        $sql .= '   FROM E_勤怠F AS TMP WITH (NOLOCK)';
        $sql .= '   WHERE TMP.企業CD = E_勤怠F.企業CD';
        $sql .= '     AND TMP.社員CD = E_勤怠F.社員CD';
        $sql .= '     AND TMP.年月日 = E_勤怠F.年月日';
        $sql .= '     AND TMP.年月日 > :threeMonthsLater';
        $sql .= '   )';
        $sql .= ' AND NOT EXISTS (';
        $sql .= '   SELECT *';
        $sql .= '   FROM E_勤怠F AS TMP WITH (NOLOCK)';
        $sql .= '   WHERE TMP.企業CD = E_勤怠F.企業CD';
        $sql .= '     AND TMP.社員CD = E_勤怠F.社員CD';
        $sql .= '     AND TMP.年月日 = E_勤怠F.年月日';
        $sql .= '     AND TMP.年月日 > :today_2';
        $sql .= '     AND EXISTS (';
        $sql .= '       SELECT *';
        $sql .= '       FROM WB_勤怠実績ﾃﾞｰﾀ更新F AS 反映前ワーク WITH (NOLOCK)';
        $sql .= '       WHERE 反映前ワーク.AspitID = :aspitId_1';
        $sql .= '         AND 反映前ワーク.作成日時 = :createDateTime_1';
        $sql .= '         AND 反映前ワーク.企業CD = TMP.企業CD';
        $sql .= '         AND 反映前ワーク.社員CD = TMP.社員CD';
        $sql .= '         AND 反映前ワーク.年月日 = TMP.年月日';
        $sql .= '         AND 反映前ワーク.応援ﾌﾗｸﾞ = 0';
        $sql .= '         AND EXISTS (';
        $sql .= '           SELECT *';
        $sql .= '           FROM VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)';
        $sql .= '           WHERE VM_勤怠基本勤務区分設定2018.企業CD = 反映前ワーク.企業CD';
        $sql .= '             AND VM_勤怠基本勤務区分設定2018.店舗CD = 反映前ワーク.店舗CD';
        $sql .= '             AND VM_勤怠基本勤務区分設定2018.区分 = 反映前ワーク.勤務区分';
        $sql .= '             AND VM_勤怠基本勤務区分設定2018.種別 = 0'; //0:出勤
        $sql .= '           )';
        $sql .= '       )';
        $sql .= '   )';
        $sql .= ' LEFT JOIN VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)';
        $sql .= ' ON VM_勤怠基本勤務区分設定2018.企業CD = WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = VM_勤怠基本勤務区分設定2018.店舗CD';
        $sql .= ' AND E_勤怠F.勤務区分 = VM_勤怠基本勤務区分設定2018.区分';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   企業CD';
        $sql .= '  ,社員CD';
        $sql .= '  ,年月日';
        $sql .= '  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)';
        $sql .= '  WHERE AspitID = :aspitId_2';
        $sql .= '  AND 作成日時 = :createDateTime_2';
        $sql .= '  AND 応援ﾌﾗｸﾞ = 1';
        $sql .= '  AND ｼﾌﾄ反映済 = 1';
        $sql .= '  GROUP BY 企業CD, 社員CD, 年月日) AS 応援ｼﾌﾄﾃﾞｰﾀ';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 応援ｼﾌﾄﾃﾞｰﾀ.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 応援ｼﾌﾄﾃﾞｰﾀ.社員CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 応援ｼﾌﾄﾃﾞｰﾀ.年月日';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT';
        $sql .= '   企業CD';
        $sql .= '  ,社員CD AS ｿｰﾄ社員CD';
        $sql .= '  ,ｶﾅ氏名';
        $sql .= '  ,交通費';
        $sql .= '  FROM M_社員 WITH(NOLOCK)';
        $sql .= '  WHERE 企業CD = :kigyoCode_1) AS ｿｰﾄ社員M';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = ｿｰﾄ社員M.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = ｿｰﾄ社員M.ｿｰﾄ社員CD';
        $sql .= ' LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = TMP_店舗別勤怠基本.企業CD';
        $sql .= ' AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = TMP_店舗別勤怠基本.店舗CD';
        $sql .= ' WHERE AspitID = :aspitId_3';
        $sql .= ' AND 作成日時 = :createDateTime_3';
        $sql .= ' AND 応援ﾌﾗｸﾞ = 0';
        if ($meisaiData['hidSearchCondition'] === self::SEARCH_NENGAPPI) {
            if ($meisaiData['hidTenpoPkey'] !== "0") {
                $sql .= ' ORDER BY 応援者 DESC, WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分, WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD, WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD, WB_勤怠実績ﾃﾞｰﾀ更新F.表示用社員CD, ｿｰﾄ社員M.ｶﾅ氏名';
            } else {
                $sql .= ' ORDER BY WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分, WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD, WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD, ｿｰﾄ社員M.ｶﾅ氏名';
            }
        } else {
            $sql .= ' ORDER BY WB_勤怠実績ﾃﾞｰﾀ更新F.年月日';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $meisaiData['hidCreateDateTime']);
        $stmt->bindStrValue('createDateTime_2', $meisaiData['hidCreateDateTime']);
        $stmt->bindStrValue('createDateTime_3', $meisaiData['hidCreateDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $meisaiData['hidKigyoCode']);
        if ($meisaiData['hidTenpoPkey'] !== "0") {
            $stmt->bindIntValue('tenpoCode_1', substr($meisaiData['hidTenpoPkey'], 8, 4));
        }
        $stmt->bindIntValue('shiftKubun_1', $meisaiData['shiftKbn']);
        $stmt->bindStrValue('today_1', $meisaiData['today']);
        $stmt->bindStrValue('today_2', $meisaiData['today']);
        $stmt->bindStrValue('threeMonthsLater', date_create($meisaiData['today'])->modify('+3 month')->format('Y/m/d'));

        return $stmt->selectArrayData();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理(シフト勤怠データの自店交通費を更新)。
     *
     * @param array $meisaiData 明細データ
     * @param array $shiftData  シフトデータ
     * @throws AspitException   DBエラー発生時
     */
    public function updateTrafficCostForShift(array $meisaiData, array $shiftData)
    {
        $trafficCostAdditionKubun = '';
        for ($i = 0; $i < $meisaiData['hidMeisaiCount']; $i++) {
            if ($meisaiData['hidInputControl_' . $i] || $meisaiData['hidIsAfter3Months_' . $i] || $meisaiData['hidIsFutureWorking_' . $i]) {
                //入力制御される行である場合、または「年月日 > 3か月後」の場合、または未来日だが勤務区分が種別:出勤の行である場合、処理を行わない
                continue;
            }
            if (($meisaiData['shiftKbn'] === "0" && substr($meisaiData['workKubun_' . $i], 1, 1) === "2") || $meisaiData['shiftKbn'] === "1") {
                //交通費加算区分など取得
                foreach ($shiftData as $key => $row) {
                    if ($row['社員CD'] === $meisaiData['hidEmployeeCode_' . $i]) {
                        $trafficCostAdditionKubun = $row['交通費加算区分'];
                    }
                }

                //交通費加算区分が1(加算する)以外の場合は更新
                if ($trafficCostAdditionKubun !== "1") {
                    $array = [
                        'trafficCost'    => '0',
                        'createDateTime' => $meisaiData['hidCreateDateTime'],
                        'kigyoCode'      => $meisaiData['hidKigyoCode'],
                        'employeeCode'   => $meisaiData['hidEmployeeCode_' . $i],
                        'nengappi'       => $meisaiData['hidNengappi_' . $i],
                    ];
                    if ($shiftData[$i]['応援ｼﾌﾄﾃﾞｰﾀ有'] === "1") {
                        // [WB_勤怠実績ﾃﾞｰﾀ更新F]取得(所属店舗を取得)
                        $this->logger->debug('Tbf050Dao->selectKintaiTenpoForShift：[WB_勤怠実績ﾃﾞｰﾀ更新F]取得(所属店舗を取得)');
                        $result1 = $this->selectKintaiTenpoForShift($array);

                        // [WB_勤怠実績ﾃﾞｰﾀ更新F]取得(応援先店舗を取得)
                        $this->logger->debug('Tbf050Dao->selectOuenTenpoForShift：[WB_勤怠実績ﾃﾞｰﾀ更新F]取得(応援先店舗を取得)');
                        $result2 = $this->selectOuenTenpoForShift($array);

                        $array['trafficCost'] = $shiftData[$i]['社員交通費'];
                        foreach ($result2 as $key => $row) {
                            if ($result1['店舗CD'] !== $row['応援先店舗CD']) {
                                //所属店舗と応援先店舗が違う場合は他店として自店交通費に0を設定
                                $array['trafficCost'] = '0';
                                break;
                            }
                        }
                    } else {
                        $array['trafficCost'] = $shiftData[$i]['社員交通費'];
                    }

                    // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新(自店交通費を更新)
                    $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateForTrafficCost：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新(自店交通費を更新)');
                    $this->updateWorkForKintaiResultUpdateForTrafficCost($array);
                }
            }
        }
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード取得処理。
     * シフト勤怠データの自店交通費を更新するために必要な所属店舗情報を取得する。
     *
     * @param array $meisaiData 明細データ
     *                          [
     *                          'createDateTime =>'作成日時',
     *                          'kigyoCode      =>'企業CD',
     *                          'employeeCode   =>'社員CD',
     *                          'nengappi       =>'年月日',
     *                          ]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    private function selectKintaiTenpoForShift(array $meisaiData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
店舗CD
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
WHERE AspitID = :aspitId
AND 作成日時 = :createDateTime
AND 企業CD = :kigyoCode
AND 社員CD = :employeeCode
AND 年月日 = :nengappi
AND 応援ﾌﾗｸﾞ = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $meisaiData['createDateTime']);
        $stmt->bindIntValue('kigyoCode', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('employeeCode', $meisaiData['employeeCode']);
        $stmt->bindStrValue('nengappi', $meisaiData['nengappi']);

        return $stmt->selectFirstRow();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード取得処理。
     * シフト勤怠データの自店交通費を更新するために必要な応援先店舗情報を取得する。
     *
     * @param array $meisaiData 明細データ
     *                          [
     *                          'createDateTime =>'作成日時',
     *                          'kigyoCode      =>'企業CD',
     *                          'employeeCode   =>'社員CD',
     *                          'nengappi       =>'年月日',
     *                          ]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    private function selectOuenTenpoForShift(array $meisaiData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
応援先店舗CD
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
WHERE AspitID = :aspitId
AND 作成日時 = :createDateTime
AND 企業CD = :kigyoCode
AND 社員CD = :employeeCode
AND 年月日 = :nengappi
AND 対象ﾌﾗｸﾞ = 1
AND 応援ﾌﾗｸﾞ = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $meisaiData['createDateTime']);
        $stmt->bindIntValue('kigyoCode', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('employeeCode', $meisaiData['employeeCode']);
        $stmt->bindStrValue('nengappi', $meisaiData['nengappi']);

        return $stmt->selectArrayData();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理。
     * シフト勤怠データの自店交通費を更新する。
     *
     * @param array $meisaiData 明細データ
     *                          [
     *                          'trafficCost    =>'自店交通費',
     *                          'createDateTime =>'作成日時',
     *                          'kigyoCode      =>'企業CD',
     *                          'employeeCode   =>'社員CD',
     *                          'nengappi       =>'年月日',
     *                          ]
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateForTrafficCost(array $meisaiData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET
 対象ﾌﾗｸﾞ = 1
,自店交通費 = :trafficCost
WHERE AspitID = :aspitId
AND 作成日時 = :createDateTime
AND 企業CD = :kigyoCode
AND 社員CD = :employeeCode
AND 年月日 = :nengappi
AND 応援ﾌﾗｸﾞ = 0
AND NOT (勤怠締集計 = 1 OR 勤怠締企業 = 1 OR 勤怠締店舗 = 1 OR
         (勤怠ﾁｪｯｸ区分 > 0 AND 店舗確認済 = 1) OR WEB修正区分 = 2 OR
         (社員区分=0 AND WEB修正区分 = 1) OR
         (CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗 = 0 THEN 勤怠ｺﾝﾄﾛｰﾙ企業 ELSE 勤怠ｺﾝﾄﾛｰﾙ店舗 END) = 2)
AND ｼﾌﾄ反映済 = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('trafficCost', $meisaiData['trafficCost']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $meisaiData['createDateTime']);
        $stmt->bindIntValue('kigyoCode', $meisaiData['kigyoCode']);
        $stmt->bindIntValue('employeeCode', $meisaiData['employeeCode']);
        $stmt->bindStrValue('nengappi', $meisaiData['nengappi']);

        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード取得処理。
     * 有休残管理ありでB_期間別有休残Fが存在しない従業員のリストを取得する。
     *
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectPaidHolidayInfo(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 DISTINCT
 有休設定.氏名
,有休設定.社員CD
FROM
(SELECT
  WB_勤怠実績ﾃﾞｰﾀ更新F.氏名
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
 ,WB_勤怠実績ﾃﾞｰﾀ更新F.勤務区分
 ,CASE WHEN VM_勤怠基本勤務区分設定2018.分類 = 5 OR VM_勤怠基本勤務区分設定2018.分類 = 7 THEN
   CASE WHEN TMP_店舗別勤怠基本.有休管理設定ﾌﾗｸﾞ <> 0 AND B_期間別有休残F.企業CD IS NULL THEN 1 ELSE 0 END
  ELSE 0 END AS 有休残管理未設定
 FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
 LEFT JOIN B_期間別有休残F WITH(NOLOCK)
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = B_期間別有休残F.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = B_期間別有休残F.社員CD
 AND B_期間別有休残F.終了日 = '9999/99/99'
 LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = TMP_店舗別勤怠基本.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = TMP_店舗別勤怠基本.店舗CD
 LEFT JOIN VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = VM_勤怠基本勤務区分設定2018.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = VM_勤怠基本勤務区分設定2018.店舗CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.勤務区分 = VM_勤怠基本勤務区分設定2018.区分
 WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0) AS 有休設定
WHERE 有休設定.有休残管理未設定 = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        return $stmt->selectArrayData();
    }

    /**
     * [M_社員]レコード取得処理。
     * 表示用社員CDから社員CDを取得する。
     *
     * @param string $kigyoCode    [M_社員].[企業CD]
     * @param string $employeeCode [M_社員].[表示用社員CD]
     * @return string
     * @throws AspitException DBエラー発生時
     */
    public function selectEmployeeCode(string $kigyoCode, string $employeeCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 社員CD
FROM M_社員 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
AND 表示用社員CD = :employeeCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('employeeCode_1', $employeeCode);
        try {
            $result = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $result = '';
        }
        return $result;
    }

    /**
     * [TMP_店舗別勤怠基本]レコード取得処理。
     * 単価時間帯使用数とカウント使用数のMAXを取得する。
     *
     * @param string $kigyoCode [TMP_店舗別勤怠基本].[企業CD]
     * @param string $tenpoCode [TMP_店舗別勤怠基本].[店舗CD]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectNumberOfUse(string $kigyoCode, string $tenpoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 MAX(単価時間帯使用数) AS 単価時間帯使用数
,MAX(カウント使用数) AS カウント使用数
FROM TMP_店舗別勤怠基本 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
SQL;
        if ($tenpoCode !== '0' && $this->notEmpty($tenpoCode)) {
            $sql .= ' AND 店舗CD = :tenpoCode_1';
        } else {
            $sql .= ' AND 店舗CD <> 0';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        if ($tenpoCode !== '0' && $this->notEmpty($tenpoCode)) {
            $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        }
        return $stmt->selectFirstRow();
    }

    /**
     * [TMP_店舗別勤怠基本]レコード取得処理。
     * 単価時間帯名称とカウント名称を取得する。
     *
     * @param string $kigyoCode [TMP_店舗別勤怠基本].[企業CD]
     * @param string $tenpoCode [TMP_店舗別勤怠基本].[店舗CD]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectUserDefinedName(string $kigyoCode, string $tenpoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 CASE WHEN 単価時間帯1名称 = '' THEN '単価時間１' ELSE 単価時間帯1名称 END AS 単価時間帯1名称ヘッダ
,CASE WHEN 単価時間帯2名称 = '' THEN '単価時間２' ELSE 単価時間帯2名称 END AS 単価時間帯2名称ヘッダ
,CASE WHEN 単価時間帯3名称 = '' THEN '単価時間３' ELSE 単価時間帯3名称 END AS 単価時間帯3名称ヘッダ
,CASE WHEN 単価時間帯4名称 = '' THEN '単価時間４' ELSE 単価時間帯4名称 END AS 単価時間帯4名称ヘッダ
,CASE WHEN 単価時間帯1名称 = '' THEN '１' ELSE 単価時間帯1名称 END AS 単価時間帯1名称
,CASE WHEN 単価時間帯2名称 = '' THEN '２' ELSE 単価時間帯2名称 END AS 単価時間帯2名称
,CASE WHEN 単価時間帯3名称 = '' THEN '３' ELSE 単価時間帯3名称 END AS 単価時間帯3名称
,CASE WHEN 単価時間帯4名称 = '' THEN '４' ELSE 単価時間帯4名称 END AS 単価時間帯4名称
,CASE WHEN ｶｳﾝﾄ1名称 = '' THEN 'カウント1' ELSE ｶｳﾝﾄ1名称 END AS ｶｳﾝﾄ1名称
,CASE WHEN ｶｳﾝﾄ2名称 = '' THEN 'カウント2' ELSE ｶｳﾝﾄ2名称 END AS ｶｳﾝﾄ2名称
,CASE WHEN ｶｳﾝﾄ3名称 = '' THEN 'カウント3' ELSE ｶｳﾝﾄ3名称 END AS ｶｳﾝﾄ3名称
,CASE WHEN ｶｳﾝﾄ4名称 = '' THEN 'カウント4' ELSE ｶｳﾝﾄ4名称 END AS ｶｳﾝﾄ4名称
,CASE WHEN ｶｳﾝﾄ5名称 = '' THEN 'カウント5' ELSE ｶｳﾝﾄ5名称 END AS ｶｳﾝﾄ5名称
FROM TMP_店舗別勤怠基本 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
SQL;
        if ($tenpoCode !== '0' && $this->notEmpty($tenpoCode)) {
            $sql .= ' AND 店舗CD = :tenpoCode_1';
        } else {
            $sql .= ' AND 店舗CD <> 0';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        if ($tenpoCode !== '0' && $this->notEmpty($tenpoCode)) {
            $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        }
        return $stmt->selectArrayData();
    }

    /**
     * [M_社員]レコード取得処理。
     * 社員CDから表示用社員CDを取得する。
     *
     * @param string $kigyoCode    [M_社員].[企業CD]
     * @param string $employeeCode [M_社員].[社員CD]
     * @return string
     * @throws AspitException DBエラー発生時
     */
    public function selectDisplayEmployeeCode(string $kigyoCode, string $employeeCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 表示用社員CD
FROM M_社員 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
AND 社員CD = :employeeCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('employeeCode_1', $employeeCode);
        try {
            $result = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            $result = '';
        }
        return $result;
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード取得処理。
     * 対象店舗情報を取得する。
     *
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectTenpoInfoFromWork(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TMP.店舗CD, TMP.店舗名称
FROM (
SELECT DISTINCT
 WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD
,店舗名称
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
INNER JOIN M_店舗 WITH(NOLOCK)
ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = M_店舗.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = M_店舗.店舗CD
WHERE 作成日時 = :createDateTime_1
AND AspitID = :aspitId_1
UNION
SELECT DISTINCT
 WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD AS 店舗CD
,店舗名称
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
INNER JOIN M_店舗 WITH(NOLOCK)
ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = M_店舗.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援先店舗CD = M_店舗.店舗CD
WHERE 作成日時 = :createDateTime_2
AND AspitID = :aspitId_2
AND 応援ﾌﾗｸﾞ = 1) AS TMP
ORDER BY TMP.店舗CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        return $stmt->selectArrayData();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード取得処理。
     * 対象部署情報を取得する。
     *
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @param string $tenpoCode      [WB_勤怠実績ﾃﾞｰﾀ更新F].[店舗CD]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectBushoInfoFromWork(string $createDateTime, string $tenpoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD
,M_部署.部署名称
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
LEFT JOIN M_部署 WITH(NOLOCK)
ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = M_部署.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD = M_部署.部署CD
LEFT JOIN M_店舗部署設定 WITH(NOLOCK)
ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = M_店舗部署設定.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = M_店舗部署設定.店舗CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD = M_店舗部署設定.部署CD
LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)
ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = TMP_店舗別勤怠基本.企業CD
AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = TMP_店舗別勤怠基本.店舗CD
LEFT JOIN
(SELECT 企業CD, 社員CD, 年月日, 応援先店舗CD
 FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
 WHERE 作成日時 = :createDateTime_1
 AND AspitID = :aspitId_1
 AND 応援ﾌﾗｸﾞ = 1
 AND 店舗CD <> :tenpoCode_1
 GROUP BY 企業CD, 社員CD, 年月日, 応援先店舗CD) AS 応援データ
 ON WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 応援データ.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 応援データ.社員CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 応援データ.年月日
WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_2
AND WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_2
SQL;
        if ($this->notEmpty($tenpoCode)) {
            $sql .= ' AND (WB_勤怠実績ﾃﾞｰﾀ更新F.店舗CD = :tenpoCode_2 OR 応援データ.応援先店舗CD = :tenpoCode_3)';
        }
        $sql .= <<<PARTS
ORDER BY WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD
        ,CASE WHEN ISNULL(TMP_店舗別勤怠基本.部署管理単位, 0) = 1 THEN ISNULL(CONVERT(numeric, M_店舗部署設定.部署表示順), 99999) ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.部署CD END
PARTS;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
        if ($this->notEmpty($tenpoCode)) {
            $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_3', $tenpoCode);
        }
        return $stmt->selectKeyValueData();
    }

    /**
     * [M_社員]レコード取得処理。
     * 対象従業員氏名を取得する。
     *
     * @param string $kigyoCode    [M_社員].[企業CD]
     * @param string $employeeCode [M_社員].[表示用社員CD]
     * @return string
     * @throws AspitException DBエラー発生時
     */
    public function selectEmployeeName(string $kigyoCode, string $employeeCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 '(' + CONVERT(NVARCHAR, 表示用社員CD) + ')' + 氏名
 FROM M_社員 WITH(NOLOCK)
 WHERE 企業CD = :kigyoCode
 AND 社員CD = :employeeCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);
        return $stmt->selectFirstData();
    }

    /**
     * [M_社員]レコード取得処理。
     * 従業員指定検索の対象者リストを取得する。
     *
     * @param string $kigyoCode     [M_社員].[企業CD]
     * @param string $tenpoCode     [M_社員].[店舗CD]
     * @param string $bushoCode     [M_社員].[部署CD]
     * @param string $employeeKubun [M_社員].[社員区分]
     * @param string $employeeCode  [M_社員].[社員CD]
     * @param string $nengetsu      [B_応援実績F].[年月日]
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectEmployeeListForEmployeeSearch(string $kigyoCode, string $tenpoCode, string $bushoCode, string $employeeKubun, string $employeeCode, string $nengetsu): array
    {
        //SQL構築
        $sql = '';
        $sql .= ' SELECT 社員CD';
        $sql .= ' FROM (';
        $sql .= ' SELECT 社員CD';
        $sql .= ' FROM M_社員 WITH(NOLOCK)';
        $sql .= ' WHERE 企業CD = :kigyoCode_1';
        if ($tenpoCode !== '0') {
            $sql .= ' AND (店舗CD = :tenpoCode_1 OR 新店舗CD = :tenpoCode_2)';
        }
        if ($bushoCode !== '0') {
            $sql .= ' AND (部署CD = :bushoCode_1 OR 新部署CD = :bushoCode_2)';
        }
        switch ($employeeKubun) {
            case self::EMPLOYEE_SHAIN:
                $sql .= ' AND 社員区分 = 0';
                break;
            case self::EMPLOYEE_PA:
                $sql .= ' AND 社員区分 <> 0';
                break;
        }
        if ($this->notEmpty($employeeCode)) {
            $sql .= ' AND 社員CD = :employeeCode_1';
        }
        $sql .= ' UNION';
        $sql .= ' SELECT DISTINCT B_応援実績F.社員CD';
        $sql .= ' FROM B_応援実績F WITH(NOLOCK)';
        $sql .= ' INNER JOIN M_社員 WITH(NOLOCK)';
        $sql .= ' ON B_応援実績F.企業CD = M_社員.企業CD';
        $sql .= ' AND B_応援実績F.社員CD = M_社員.社員CD';
        $sql .= ' WHERE B_応援実績F.企業CD = :kigyoCode_2';
        if ($tenpoCode !== '0') {
            $sql .= ' AND B_応援実績F.店舗CD = :tenpoCode_3';
        }
        if ($bushoCode !== '0') {
            $sql .= ' AND B_応援実績F.部署CD = :bushoCode_3';
        }
        switch ($employeeKubun) {
            case self::EMPLOYEE_SHAIN:
                $sql .= ' AND M_社員.社員区分 = 0';
                break;
            case self::EMPLOYEE_PA:
                $sql .= ' AND M_社員.社員区分 <> 0';
                break;
        }
        if ($this->notEmpty($employeeCode)) {
            $sql .= ' AND B_応援実績F.社員CD = :employeeCode_2';
        }
        //年月日は対象月度の前後1ヵ月で絞り込み
        $sql .= ' AND B_応援実績F.年月日 >= DATEADD(MONTH, -1, :nengappi_1)';
        $sql .= ' AND B_応援実績F.年月日 < DATEADD(MONTH, 2, :nengappi_2)';
        $sql .= ' ) AS 社員リスト';
        $sql .= ' ORDER BY 社員CD';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $kigyoCode);
        $stmt->bindIntValue('kigyoCode_2', $kigyoCode);
        if ($tenpoCode !== '0') {
            $stmt->bindIntValue('tenpoCode_1', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_2', $tenpoCode);
            $stmt->bindIntValue('tenpoCode_3', $tenpoCode);
        }
        if ($bushoCode !== '0') {
            $stmt->bindIntValue('bushoCode_1', $bushoCode);
            $stmt->bindIntValue('bushoCode_2', $bushoCode);
            $stmt->bindIntValue('bushoCode_3', $bushoCode);
        }
        if ($this->notEmpty($employeeCode)) {
            $stmt->bindIntValue('employeeCode_1', $employeeCode);
            $stmt->bindIntValue('employeeCode_2', $employeeCode);
        }
        $stmt->bindStrValue('nengappi_1', $nengetsu . '/01');
        $stmt->bindStrValue('nengappi_2', $nengetsu . '/01');
        return $stmt->selectArrayData();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]レコード取得処理。
     * ページ遷移で更新された件数を取得する。
     *
     * @param string $createDateTime [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function selectUpdateTargetCount(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 COUNT(*)
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
WHERE 作成日時 = :createDateTime
AND AspitID = :aspitId
AND 対象ﾌﾗｸﾞ = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        return $stmt->selectCaluculateFirst();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理。
     *
     * 強制更新時に以下の例外を除く、実績があるすべてのデータを更新対象にする
     * ○入力制御対象のデータは対象外
     * ・勤怠締集計 = 1([B_勤怠実績締集計F]のレコード有)
     * ・勤怠締企業 = 1(企業単位の[B_勤怠実績締F]レコード有)
     * ・勤怠締店舗 = 1(店舗単位の[B_勤怠実績締F]レコード有)
     * ・WEB修正区分 = 2(全員修正不可）
     * ・社員区分 = 0(社員) AND WEB修正区分 = 1(P/Aのみ修正可)
     * ・勤怠ﾁｪｯｸ区分 > 0 AND 店舗確認済 = 1
     * ・(CASE WHEN 勤怠ｺﾝﾄﾛｰﾙ店舗 = 0 THEN 勤怠ｺﾝﾄﾛｰﾙ企業 ELSE 勤怠ｺﾝﾄﾛｰﾙ店舗 END) = 2
     * ○「年月日 > 3か月後」のデータは対象外
     *
     * @param string $createDateTime   [WB_勤怠実績ﾃﾞｰﾀ更新F].[作成日時]
     * @param string $threeMonthsLater 3か月後の日付
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function updateWorkForKintaiResultUpdateForAll(string $createDateTime, string $threeMonthsLater): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET
 対象ﾌﾗｸﾞ = 1
FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
INNER JOIN
(SELECT
       WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID
      ,WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時
      ,WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD
      ,WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD
      ,WB_勤怠実績ﾃﾞｰﾀ更新F.年月日
  FROM WB_勤怠実績ﾃﾞｰﾀ更新F WITH(NOLOCK)
  LEFT JOIN B_勤怠実績F WITH(NOLOCK)
    ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_1
   AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_1
   AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = B_勤怠実績F.企業CD
   AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = B_勤怠実績F.社員CD
   AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = B_勤怠実績F.年月日
 WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_2
   AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_2
   AND WB_勤怠実績ﾃﾞｰﾀ更新F.応援ﾌﾗｸﾞ = 0
   AND WB_勤怠実績ﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ = 0
   AND B_勤怠実績F.企業CD IS NOT NULL
) AS 更新元
  ON WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = 更新元.AspitID
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = 更新元.作成日時
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.企業CD = 更新元.企業CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.社員CD = 更新元.社員CD
 AND WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 = 更新元.年月日
WHERE WB_勤怠実績ﾃﾞｰﾀ更新F.AspitID = :aspitId_3
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.作成日時 = :createDateTime_3
  AND WB_勤怠実績ﾃﾞｰﾀ更新F.対象ﾌﾗｸﾞ = 0
  AND CASE
      WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠締集計 = 1
        OR WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠締企業 = 1
        OR WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠締店舗 = 1
        OR WB_勤怠実績ﾃﾞｰﾀ更新F.WEB修正区分 = 2
        OR (WB_勤怠実績ﾃﾞｰﾀ更新F.社員区分 = 0 AND WB_勤怠実績ﾃﾞｰﾀ更新F.WEB修正区分 = 1)
        OR (WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ﾁｪｯｸ区分 > 0 AND WB_勤怠実績ﾃﾞｰﾀ更新F.店舗確認済 = 1)
        OR (CASE WHEN WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ｺﾝﾄﾛｰﾙ店舗 = 0 THEN WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ｺﾝﾄﾛｰﾙ企業 ELSE WB_勤怠実績ﾃﾞｰﾀ更新F.勤怠ｺﾝﾄﾛｰﾙ店舗 END) = 2
        OR WB_勤怠実績ﾃﾞｰﾀ更新F.年月日 > :threeMonthsLater
      THEN 1
      ELSE 0
      END = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('createDateTime_3', $createDateTime);
        $stmt->bindStrValue('threeMonthsLater', $threeMonthsLater);

        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * シフト勤怠データを反映する。
     *
     * @param array $shiftData シフトデータ
     * @throws AspitException DBエラー発生時
     */
    public function updateWorkByShiftData(array $shiftData)
    {
        // [WB_勤怠実績ﾃﾞｰﾀ更新F]更新
        $this->logger->debug('Tbf050Dao->updateWorkForKintaiResultUpdateByShiftData：[WB_勤怠実績ﾃﾞｰﾀ更新F]更新');
        foreach ($shiftData as $key => $row) {
            //入力制御なし＆シフト反映ありの場合は反映対象
            if ($row['入力制御'] === '0' && $row['ｼﾌﾄ反映ﾌﾗｸﾞ'] === '1') {
                //シフト反映の場合は勤務区分が公休のみ反映 シフト上書反映は全て反映
                if (($row['ｼﾌﾄ区分'] === '0' && $row['反映前勤務区分'] === '2') || $row['ｼﾌﾄ区分'] === '1') {
                    //勤怠シフトデータが存在すれば反映
                    if ($row['勤怠ｼﾌﾄﾃﾞｰﾀ有'] === '1') {
                        $this->updateWorkForKintaiResultUpdateByShiftData($row);
                    }
                }
            }
        }
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]更新処理。
     * シフト勤怠データを反映する。
     *
     * @param array $shiftData シフトデータ
     * @throws AspitException DBエラー発生時
     */
    private function updateWorkForKintaiResultUpdateByShiftData(array $shiftData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WB_勤怠実績ﾃﾞｰﾀ更新F SET
 勤務区分 = :workKubun
,出勤時間 = :workStartTime
,退勤時間 = :workEndTime
,休憩1開始時間 = :rest1StartTime
,休憩1終了時間 = :rest1EndTime
,休憩2開始時間 = :rest2StartTime
,休憩2終了時間 = :rest2EndTime
,休憩3開始時間 = :rest3StartTime
,休憩3終了時間 = :rest3EndTime
,応援時間 = :ouenTime
,ｼﾌﾄ反映済 = 1
,対象ﾌﾗｸﾞ = 1
WHERE AspitID = :aspitId
AND 作成日時 = :createDateTime
AND 企業CD = :kigyoCode
AND 社員CD = :employeeCode
AND 年月日 = :nengappi
AND 応援ﾌﾗｸﾞ = 0
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workKubun', $shiftData['勤務区分']);
        $stmt->bindStrValue('workStartTime', $shiftData['出勤時間']);
        $stmt->bindStrValue('workEndTime', $shiftData['退勤時間']);
        $stmt->bindStrValue('rest1StartTime', $shiftData['休憩1開始時間']);
        $stmt->bindStrValue('rest1EndTime', $shiftData['休憩1終了時間']);
        $stmt->bindStrValue('rest2StartTime', $shiftData['休憩2開始時間']);
        $stmt->bindStrValue('rest2EndTime', $shiftData['休憩2終了時間']);
        $stmt->bindStrValue('rest3StartTime', $shiftData['休憩3開始時間']);
        $stmt->bindStrValue('rest3EndTime', $shiftData['休憩3終了時間']);
        $stmt->bindDecValue('ouenTime', $shiftData['応援時間']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $shiftData['作成日時']);
        $stmt->bindIntValue('kigyoCode', $shiftData['企業']);
        $stmt->bindIntValue('employeeCode', $shiftData['社員']);
        $stmt->bindStrValue('nengappi', $shiftData['年月日']);

        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]件数取得処理(検索条件：年月日)。
     *
     * @param array        $criteria       検索条件
     * @param KintaiMaster $kintaiBaseInfo 勤怠基本情報
     * @param string       $fcTenpoFlg     FC企業の設定参照の要否
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function selectWorkForKintaiResultUpdateCountByNengappi(array $criteria, KintaiMaster $kintaiBaseInfo, string $fcTenpoFlg): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' SELECT COUNT(*)';
        $sql .= ' FROM M_社員 WITH(NOLOCK)';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT *';
        $sql .= '  FROM B_勤怠実績F WITH(NOLOCK)';
        $sql .= '  WHERE 企業CD = :kigyoCode_1';
        $sql .= '  AND 年月日 = :nengappi_1) AS B_勤怠実績F';
        $sql .= ' ON M_社員.企業CD = B_勤怠実績F.企業CD';
        $sql .= ' AND M_社員.社員CD = B_勤怠実績F.社員CD';
        $sql .= ' LEFT JOIN M_店舗 WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = M_店舗.企業CD';
        $sql .= ' AND (CASE WHEN M_社員.新店舗開始日 <= :nengappi_2 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END) = M_店舗.店舗CD';
        $sql .= ' LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = TMP_店舗別勤怠基本.企業CD';
        $sql .= ' AND CASE WHEN M_社員.新店舗開始日 > :nengappi_3 THEN M_社員.店舗CD ELSE M_社員.新店舗CD END = TMP_店舗別勤怠基本.店舗CD';
        $sql .= ' WHERE M_社員.企業CD = :kigyoCode_2';
        $sql .= ' AND CONVERT(NVARCHAR, DATEADD(DAY, -1 * TMP_店舗別勤怠基本.入社前猶予期間, M_社員.入社年月日), 111) <= :nengappi_4';
        $sql .= ' AND (CASE WHEN M_社員.退社年月日 = \'9999/99/99\' THEN M_社員.退社年月日 ELSE CONVERT(NVARCHAR, DATEADD(DAY, TMP_店舗別勤怠基本.退社後猶予期間, M_社員.退社年月日), 111) END >= :nengappi_5 OR M_社員.退社年月日 = \'\')';
        if ($criteria['fcmode'] === "1") {
            $sql .= ' AND M_店舗.FCｵｰﾅｰ企業CD = :fcOwnerKigyoCode';
        }
        if ($criteria['tenpoPkey'] !== "0" || $criteria['isTenpo'] === "1") {
            $sql .= ' AND ((CASE WHEN M_社員.新店舗開始日 <= :nengappi_6 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END = :tenpoCode_1)';
            $sql .= ' OR (M_社員.応援区分 = 1 AND EXISTS';
            $sql .= ' (SELECT * FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_3 AND B_応援実績F.店舗CD = :tenpoCode_2 AND B_応援実績F.年月日 = :nengappi_7 AND B_応援実績F.社員CD = B_勤怠実績F.社員CD)))';
        }
        if ($criteria['bushoPkey'] !== "0") {
            $sql .= ' AND ((CASE WHEN M_社員.新店舗開始日 <= :nengappi_8 THEN M_社員.新部署CD ELSE M_社員.部署CD END = :bushoCode_1)';
            $sql .= ' OR (M_社員.応援区分 = 1 AND EXISTS';
            $sql .= ' (SELECT * FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_4 AND B_応援実績F.店舗CD = :tenpoCode_3 AND B_応援実績F.部署CD = :bushoCode_2 AND B_応援実績F.年月日 = :nengappi_9 AND B_応援実績F.社員CD = B_勤怠実績F.社員CD)))';
        }
        if ($criteria['kintaiData'] === "1") {
            $sql .= ' AND NOT(B_勤怠実績F.企業CD IS NULL OR B_勤怠実績F.勤務区分 = 2)';
        } elseif ($criteria['kintaiData'] === "2") {
            $sql .= ' AND (B_勤怠実績F.企業CD IS NULL OR B_勤怠実績F.勤務区分 = 2)';
        }
        if ($criteria['ouenData'] === "1") {
            $sql .= ' AND EXISTS';
            $sql .= ' (SELECT * FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_5 AND B_応援実績F.年月日 = :nengappi_1A AND B_応援実績F.社員CD = B_勤怠実績F.社員CD)';
        } elseif ($criteria['ouenData'] === "2") {
            $sql .= ' AND NOT EXISTS';
            $sql .= ' (SELECT * FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_5 AND B_応援実績F.年月日 = :nengappi_1A AND B_応援実績F.社員CD = B_勤怠実績F.社員CD)';
        }
        if ($this->notEmpty($criteria['employeeCode'])) {
            $sql .= ' AND M_社員.社員CD = :employeeCode_1';
        }
        if ($criteria['isTenpo'] === "1") {
            if ($fcTenpoFlg === "1") {
                if ($kintaiBaseInfo->getByColName('勤怠修正区分') === "1") {
                    $sql .= ' AND (CASE WHEN TMP_店舗別勤怠基本.FC企業CD <> 0';
                    $sql .= ' THEN CASE WHEN M_店舗.FCｵｰﾅｰ企業CD = :fcOwnerKigyoCode_1 AND M_社員.社員区分 = 0 THEN 0 ELSE 1 END';
                    $sql .= ' ELSE CASE WHEN M_社員.社員区分 = 0 THEN 0 ELSE 1 END END) > 0';
                }
            } else {
                if ($kintaiBaseInfo->getByColName('勤怠修正区分') === "1") {
                    $sql .= ' AND M_社員.社員区分 <> 0';
                }
            }
        }
        if ($criteria['employeeKubun'] === self::EMPLOYEE_SHAIN) {
            $sql .= ' AND M_社員.社員区分 = 0';
        } elseif ($criteria['employeeKubun'] === self::EMPLOYEE_PA) {
            $sql .= ' AND M_社員.社員区分 <> 0';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('nengappi_1', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_2', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_3', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_4', $criteria['targetDateFrom']);
        $stmt->bindStrValue('nengappi_5', $criteria['targetDateFrom']);
        $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        if ($criteria['isTenpo'] === "1") {
            if ($fcTenpoFlg === "1") {
                if ($kintaiBaseInfo->getByColName('勤怠修正区分') === "1") {
                    $stmt->bindIntValue('fcOwnerKigyoCode_1', $kintaiBaseInfo->getByColName('FC企業CD'));
                }
            }
        }
        if ($criteria['fcmode'] === "1") {
            $stmt->bindIntValue('fcOwnerKigyoCode', $aspitSession->workComCode());
        }
        if ($criteria['tenpoPkey'] !== "0" || $criteria['isTenpo'] === "1") {
            $stmt->bindStrValue('nengappi_6', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nengappi_7', $criteria['targetDateFrom']);
            $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode_1', substr($criteria['tenpoPkey'], 8, 4));
            $stmt->bindIntValue('tenpoCode_2', substr($criteria['tenpoPkey'], 8, 4));
        }
        if ($criteria['bushoPkey'] !== "0") {
            $stmt->bindStrValue('nengappi_8', $criteria['targetDateFrom']);
            $stmt->bindStrValue('nengappi_9', $criteria['targetDateFrom']);
            $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode_3', substr($criteria['tenpoPkey'], 8, 4));
            $stmt->bindIntValue('bushoCode_1', $criteria['bushoPkey']);
            $stmt->bindIntValue('bushoCode_2', $criteria['bushoPkey']);
        }
        if ($criteria['ouenData'] === "1") {
            $stmt->bindStrValue('nengappi_1A', $criteria['targetDateFrom']);
            $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
        } elseif ($criteria['ouenData'] === "2") {
            $stmt->bindStrValue('nengappi_1A', $criteria['targetDateFrom']);
            $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
        }
        if ($this->notEmpty($criteria['employeeCode'])) {
            $stmt->bindIntValue('employeeCode_1', $criteria['employeeCode']);
        }
        return $stmt->selectCaluculateFirst();
    }

    /**
     * [WB_勤怠実績ﾃﾞｰﾀ更新F]件数取得処理(検索条件：エラーデータ等)。
     *
     * @param array        $criteria        検索条件
     * @param KintaiMaster $kintaiBaseInfo  勤怠基本情報
     * @param string       $fcTenpoFlg      FC企業の設定参照の要否
     * @param string       $fcFlg           0:ログイン企業、1:FCオーナー企業
     * @param string       $searchCondition 検索条件(日付跨ぎ、エラーデータ、打刻差異、打刻無、応援先部署不明エラーデータ)
     * @return int
     * @throws AspitException DBエラー発生時
     */
    public function selectWorkForKintaiResultUpdateCountByErrorData(array $criteria, KintaiMaster $kintaiBaseInfo, string $fcTenpoFlg, string $fcFlg, string $searchCondition): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = '';
        $sql .= ' SELECT COUNT(*)';
        $sql .= ' FROM B_勤怠実績F WITH(NOLOCK)';
        $sql .= ' LEFT JOIN M_社員 WITH(NOLOCK)';
        $sql .= ' ON M_社員.企業CD = B_勤怠実績F.企業CD';
        $sql .= ' AND M_社員.社員CD = B_勤怠実績F.社員CD';
        if ($criteria['tenpoPkey'] !== "0" || $criteria['isTenpo'] === "1") {
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日';
            $sql .= '  FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_1';
            $sql .= '  AND B_応援実績F.店舗CD = :tenpoCode_1';
            $sql .= '  GROUP BY B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日) AS 自店舗応援実績F';
            $sql .= ' ON B_勤怠実績F.企業CD = 自店舗応援実績F.企業CD';
            $sql .= ' AND B_勤怠実績F.社員CD = 自店舗応援実績F.社員CD';
            $sql .= ' AND B_勤怠実績F.年月日 = 自店舗応援実績F.年月日';
        }
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT M_店舗.企業CD, M_店舗.店舗CD, M_店舗.業態CD, M_店舗.FCｵｰﾅｰ企業CD';
        $sql .= '  FROM M_店舗 WITH(NOLOCK)';
        $sql .= '  WHERE M_店舗.企業CD = :kigyoCode_2) AS M_店舗';
        $sql .= ' ON M_社員.企業CD = M_店舗.企業CD';
        $sql .= ' AND (CASE WHEN M_社員.新店舗開始日 <= B_勤怠実績F.年月日 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END) = M_店舗.店舗CD';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT B_勤怠実績締F.企業CD, B_勤怠実績締F.店舗CD, B_勤怠実績締F.締年月度, B_勤怠実績締F.締年月度PA';
        $sql .= '  FROM B_勤怠実績締F WITH(NOLOCK)';
        $sql .= '  WHERE B_勤怠実績締F.企業CD = :kigyoCode_3';
        $sql .= ' ) AS 勤怠締店舗CHK';
        $sql .= ' ON M_社員.企業CD = 勤怠締店舗CHK.企業CD';
        $sql .= ' AND (CASE WHEN M_社員.新店舗開始日 <= B_勤怠実績F.年月日 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END) = 勤怠締店舗CHK.店舗CD';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT B_勤怠実績締集計F.企業CD, B_勤怠実績締集計F.社員CD, MAX(B_勤怠実績締集計F.年月) AS 締年月';
        $sql .= '  FROM B_勤怠実績締集計F WITH(NOLOCK)';
        $sql .= '  WHERE B_勤怠実績締集計F.企業CD = :kigyoCode_4';
        $sql .= '  GROUP BY B_勤怠実績締集計F.社員CD, B_勤怠実績締集計F.企業CD) AS 勤怠締集計CHK';
        $sql .= ' ON M_社員.企業CD = 勤怠締集計CHK.企業CD';
        $sql .= ' AND M_社員.社員CD = 勤怠締集計CHK.社員CD';
        $sql .= ' LEFT JOIN';
        $sql .= ' (SELECT VM_勤怠基本勤務区分設定2018.企業CD, VM_勤怠基本勤務区分設定2018.店舗CD, VM_勤怠基本勤務区分設定2018.区分';
        $sql .= '  FROM VM_勤怠基本勤務区分設定2018 WITH(NOLOCK)';
        $sql .= '  WHERE VM_勤怠基本勤務区分設定2018.企業CD = :kigyoCode_5';
        $sql .= '  AND VM_勤怠基本勤務区分設定2018.種別 = 0) AS VM_勤怠基本勤務区分設定2018';
        $sql .= ' ON B_勤怠実績F.企業CD = VM_勤怠基本勤務区分設定2018.企業CD';
        $sql .= ' AND B_勤怠実績F.店舗CD = VM_勤怠基本勤務区分設定2018.店舗CD';
        $sql .= ' AND B_勤怠実績F.勤務区分 = VM_勤怠基本勤務区分設定2018.区分';
        if ($searchCondition === self::SEARCH_DATE_PERIOD_UNKNOWN_ERROR_DATA) {
            $sql .= ' LEFT JOIN';
            $sql .= ' (SELECT';
            $sql .= '   B_応援実績F.企業CD';
            $sql .= '  ,B_応援実績F.社員CD';
            $sql .= '  ,B_応援実績F.年月日';
            $sql .= '  ,MAX(CASE WHEN TMP_店舗別勤怠基本.部署管理単位 = 1 THEN';
            $sql .= '        CASE WHEN M_店舗部署設定.部署表示順 IS NULL THEN 1 ELSE 0 END';
            $sql .= '       ELSE 0 END) AS 応援先部署不明区分';
            $sql .= '  FROM B_応援実績F WITH(NOLOCK)';
            $sql .= '  LEFT JOIN M_店舗部署設定 WITH(NOLOCK)';
            $sql .= '  ON B_応援実績F.企業CD = M_店舗部署設定.企業CD';
            $sql .= '  AND B_応援実績F.店舗CD = M_店舗部署設定.店舗CD';
            $sql .= '  AND B_応援実績F.部署CD = M_店舗部署設定.部署CD';
            $sql .= '  LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
            $sql .= '  ON B_応援実績F.企業CD = TMP_店舗別勤怠基本.企業CD';
            $sql .= '  AND B_応援実績F.店舗CD = TMP_店舗別勤怠基本.店舗CD';
            $sql .= '  WHERE B_応援実績F.企業CD = :kigyoCode_6';
            $sql .= '  GROUP BY B_応援実績F.企業CD, B_応援実績F.社員CD, B_応援実績F.年月日) AS 店舗部署設定';
            $sql .= ' ON B_勤怠実績F.企業CD = 店舗部署設定.企業CD';
            $sql .= ' AND B_勤怠実績F.社員CD = 店舗部署設定.社員CD';
            $sql .= ' AND B_勤怠実績F.年月日 = 店舗部署設定.年月日';
        }
        $sql .= ' LEFT JOIN TMP_店舗別勤怠基本 WITH(NOLOCK)';
        $sql .= ' ON B_勤怠実績F.企業CD = TMP_店舗別勤怠基本.企業CD';
        $sql .= ' AND B_勤怠実績F.店舗CD = TMP_店舗別勤怠基本.店舗CD';
        $sql .= ' WHERE B_勤怠実績F.企業CD = :kigyoCode_7';
        $sql .= ' AND B_勤怠実績F.年月日 >= :nengappiF_1';
        $sql .= ' AND B_勤怠実績F.年月日 <= :nengappiT_1';
        $sql .= ' AND M_社員.入社年月日 <= CONVERT(NVARCHAR, DATEADD(day, TMP_店舗別勤怠基本.入社前猶予期間, B_勤怠実績F.年月日), 111)';
        $sql .= ' AND (M_社員.退社年月日 >= CONVERT(NVARCHAR, DATEADD(day, -1 * TMP_店舗別勤怠基本.退社後猶予期間, B_勤怠実績F.年月日), 111) OR M_社員.退社年月日 = \'\')';
        $sql .= ' AND NOT EXISTS';
        $sql .= ' (SELECT * FROM WB_勤怠実績ﾃﾞｰﾀ更新F';
        $sql .= '  WHERE 作成日時 = :createDateTime_1';
        $sql .= '  AND AspitID = :aspitId_1';
        $sql .= '  AND 応援ﾌﾗｸﾞ = 0';
        $sql .= '  AND 企業CD = B_勤怠実績F.企業CD';
        $sql .= '  AND 社員CD = B_勤怠実績F.社員CD';
        $sql .= '  AND 年月日 = B_勤怠実績F.年月日';
        $sql .= '  AND 出勤時間 = B_勤怠実績F.出勤時間';
        $sql .= '  AND 退勤時間 = B_勤怠実績F.退勤時間)';
        //ジーログイン時
        if ($criteria['fcmode'] === "1") {
            $sql .= ' AND M_店舗.FCｵｰﾅｰ企業CD = :logonKigyoCode_1';
        }
        //FC企業の設定参照が必要で、自企業のデータ登録時
        if ($fcTenpoFlg === "1" && $fcFlg === "0") {
            $sql .= ' AND ((M_店舗.FCｵｰﾅｰ企業CD > 0 AND TMP_店舗別勤怠基本.FC企業CD = 0) OR M_店舗.FCｵｰﾅｰ企業CD = 0)';
        }
        //FC企業の設定参照が必要で、FCオーナー企業のデータ登録時
        if ($fcTenpoFlg === "1" && $fcFlg === "1") {
            $sql .= ' AND CASE WHEN TMP_店舗別勤怠基本.FC企業CD <> 0 THEN TMP_店舗別勤怠基本.FC企業CD ELSE M_店舗.FCｵｰﾅｰ企業CD END = M_店舗.FCｵｰﾅｰ企業CD';
        }
        if ($criteria['tenpoPkey'] !== "0" || $criteria['isTenpo'] === "1") {
            $sql .= ' AND ((B_勤怠実績F.店舗CD = :tenpoCode_2';
            $sql .= ' OR (M_社員.応援区分 = 1 AND 自店舗応援実績F.企業CD IS NOT NULL))';
            if ($criteria['bushoPkey'] !== "0") {
                $sql .= ' AND B_勤怠実績F.部署CD = :bushoCode_1';
            }
            $sql .= ' )';
        }
        $sql .= ' AND (CASE WHEN M_社員.社員区分 = 0 THEN';
        $sql .= '      (CASE WHEN 勤怠締店舗CHK.締年月度 IS NULL OR 勤怠締店舗CHK.締年月度 = \'\' THEN \'1999/01\'';
        if ($kintaiBaseInfo->getByColName('月度ﾌﾗｸﾞ') === "0" && $kintaiBaseInfo->getByColName('締日') !== "99") {
            $sql .= '    ELSE LEFT(CONVERT(CHAR, DATEADD(m, +1, 勤怠締店舗CHK.締年月度 + \'/01\'), 111), 7) END)';
        } else {
            $sql .= '    ELSE 勤怠締店舗CHK.締年月度 END)';
        }
        $sql .= '      ELSE';
        $sql .= '      (CASE WHEN 勤怠締店舗CHK.締年月度PA IS NULL OR 勤怠締店舗CHK.締年月度PA = \'\' THEN \'1999/01\'';
        if ($kintaiBaseInfo->getByColName('月度ﾌﾗｸﾞPA') === "0" && $kintaiBaseInfo->getByColName('締日PA') !== "99") {
            $sql .= '    ELSE LEFT(CONVERT(CHAR, DATEADD(m, +1, 勤怠締店舗CHK.締年月度PA + \'/01\'), 111), 7) END)';
        } else {
            $sql .= '    ELSE 勤怠締店舗CHK.締年月度PA END)';
        }
        $sql .= '      END';
        $sql .= ' + (CASE WHEN M_社員.社員区分 = 0 THEN :shimeDay_1 ELSE :shimeDay_2 END)) < B_勤怠実績F.年月日';
        $sql .= ' AND ((CASE WHEN 勤怠締集計CHK.締年月 IS NULL THEN \'1999/01\' ELSE';
        $sql .= '       (CASE WHEN M_社員.社員区分 = 0';
        if ($kintaiBaseInfo->getByColName('月度ﾌﾗｸﾞ') === "0" && $kintaiBaseInfo->getByColName('締日') !== "99") {
            $sql .= '     THEN LEFT(CONVERT(CHAR, DATEADD(m, +1, 勤怠締集計CHK.締年月 + \'/01\'), 111), 7)';
        } else {
            $sql .= '     THEN 勤怠締集計CHK.締年月';
        }
        if ($kintaiBaseInfo->getByColName('月度ﾌﾗｸﾞPA') === "0" && $kintaiBaseInfo->getByColName('締日PA') !== "99") {
            $sql .= '     ELSE LEFT(CONVERT(CHAR, DATEADD(m, +1, 勤怠締集計CHK.締年月 + \'/01\'), 111), 7) END)';
        } else {
            $sql .= '     ELSE 勤怠締集計CHK.締年月 END)';
        }
        $sql .= '      END)';
        $sql .= ' + (CASE WHEN M_社員.社員区分 = 0 THEN :shimeDay_3 ELSE :shimeDay_4 END)) < B_勤怠実績F.年月日';
        //日付跨ぎ
        if ($searchCondition === self::SEARCH_DATE_PERIOD_OVERNIGHT) {
            $sql .= ' AND B_勤怠実績F.実労働時間 > 0';
            $sql .= ' AND ((B_勤怠実績F.出勤時間 = B_勤怠実績F.退勤時間)';
            $sql .= ' OR (B_勤怠実績F.出勤時間 > B_勤怠実績F.退勤時間 AND (B_勤怠実績F.出勤時間 < TMP_店舗別勤怠基本.日付切替時刻 OR B_勤怠実績F.退勤時間 > TMP_店舗別勤怠基本.日付切替時刻))';
            $sql .= ' OR (B_勤怠実績F.出勤時間 < B_勤怠実績F.退勤時間 AND B_勤怠実績F.出勤時間 < TMP_店舗別勤怠基本.日付切替時刻 AND B_勤怠実績F.退勤時間 > TMP_店舗別勤怠基本.日付切替時刻))';
        }
        //エラーデータ
        if ($searchCondition === self::SEARCH_DATE_PERIOD_ERROR_DATA) {
            $sql .= ' AND B_勤怠実績F.実労働時間 <= 0';
            $sql .= ' AND VM_勤怠基本勤務区分設定2018.企業CD IS NOT NULL';
        }
        //応援先部署不明エラーデータ
        if ($searchCondition === self::SEARCH_DATE_PERIOD_UNKNOWN_ERROR_DATA) {
            $sql .= ' AND ISNULL(店舗部署設定.応援先部署不明区分, 0) = 1';
        }
        //打刻差異
        if ($searchCondition === self::SEARCH_DATE_PERIOD_DAKOKU_DIFFERENCE) {
            $sql .= ' AND B_勤怠実績F.修正ﾌﾗｸﾞ = 1';
        }
        //打刻なし
        if ($searchCondition === self::SEARCH_DATE_PERIOD_DAKOKU_NOTHING) {
            $sql .= ' AND B_勤怠実績F.打刻なしﾌﾗｸﾞ = 1';
        }
        if ($criteria['isTenpo'] === "1" && $kintaiBaseInfo->getByColName('勤怠修正区分') === "1") {
            $sql .= ' AND M_社員.社員区分 > 0';
        }
        if ($criteria['employeeKubun'] === self::EMPLOYEE_SHAIN) {
            $sql .= ' AND M_社員.社員区分 = 0';
        } elseif ($criteria['employeeKubun'] === self::EMPLOYEE_PA) {
            $sql .= ' AND M_社員.社員区分 <> 0';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_7', $criteria['kigyoCode']);
        $stmt->bindStrValue('shimeDay_1', "/" . sprintf('%02d', $kintaiBaseInfo->getByColName('締日')));
        $stmt->bindStrValue('shimeDay_2', "/" . sprintf('%02d', $kintaiBaseInfo->getByColName('締日PA')));
        $stmt->bindStrValue('shimeDay_3', "/" . sprintf('%02d', $kintaiBaseInfo->getByColName('締日')));
        $stmt->bindStrValue('shimeDay_4', "/" . sprintf('%02d', $kintaiBaseInfo->getByColName('締日PA')));
        if ($criteria['tenpoPkey'] !== "0" || $criteria['isTenpo'] === "1") {
            $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
            $stmt->bindIntValue('tenpoCode_1', substr($criteria['tenpoPkey'], 8, 4));
            $stmt->bindIntValue('tenpoCode_2', substr($criteria['tenpoPkey'], 8, 4));
            if ($criteria['bushoPkey'] !== "0") {
                $stmt->bindIntValue('bushoCode_1', $criteria['bushoPkey']);
            }
        }
        if ($criteria['fcmode'] === "1") {
            $stmt->bindIntValue('logonKigyoCode_1', $aspitSession->workComCode());
        }
        $stmt->bindStrValue('nengappiF_1', $criteria['nengappiF']);
        $stmt->bindStrValue('nengappiT_1', $criteria['nengappiT']);
        //応援先部署不明エラーデータ
        if ($searchCondition === self::SEARCH_DATE_PERIOD_UNKNOWN_ERROR_DATA) {
            $stmt->bindIntValue('kigyoCode_6', $criteria['kigyoCode']);
        }
        return $stmt->selectCaluculateFirst();
    }

    /**
     * AspitID取得処理。
     *
     * @return string
     */
    public function getAspitIdTbf050(): string
    {
        return $this->getAspitID();
    }

    /**
     * 店舗リスト取得処理。
     *
     * @param array $criteria 検索条件
     * @return array 店舗CDのリスト
     * @throws AspitException DBエラー発生時
     */
    public function selectTenpoCodeArray(array $criteria): array
    {
        $dao = new SelectboxTenpoDao($this->info);
        $temp = $dao->selectList($criteria);
        $tenpoCodeArray = ['0']; //0は企業設定
        foreach ($temp as $row) {
            $tenpoCodeArray[] = $row['code'];
        }
        return $tenpoCodeArray;
    }

    /**
     * [TMP_店舗別勤怠基本]リスト取得処理。
     *
     * @param string $kigyoCode      企業CD
     * @param array  $tenpoCodeArray 店舗CDのリスト
     * @return array [TMP_店舗別勤怠基本]のリスト
     * @throws AspitException DBエラー発生時
     */
    public function selectTmpKintaiMaster(string $kigyoCode, array $tenpoCodeArray): array
    {
        $dao = new KintaiMasterDao($this->info);
        return $dao->selectTmpKintaiMaster($kigyoCode, $tenpoCodeArray);
    }

    /**
     * 本日度の日付を返却。
     *
     * @param string $now             入力日付(yyyy/mm/dd hh:nn:ss)
     * @param string $dateChangeTime  日付切替時刻(nn:ss)
     * @param string $dateChangeKubun 日付切替区分
     * @return string 本日度(yyyy/mm/dd)
     */
    public function getTodayDate(string $now, string $dateChangeTime, string $dateChangeKubun): string
    {
        //日付切替時刻・区分から基準日を算出
        if ($dateChangeTime === '00:00') {
            $today = date_create($now)->format('Y/m/d');
        } else {
            if ($dateChangeKubun === '0') {
                if (date_create($now)->format('H:i') < $dateChangeTime) {
                    $today = date_create($now)->modify('-1 day')->format('Y/m/d');
                } else {
                    $today = date_create($now)->format('Y/m/d');
                }
            } else {
                if (date_create($now)->format('H:i') < $dateChangeTime) {
                    $today = date_create($now)->format('Y/m/d');
                } else {
                    $today = date_create($now)->modify('+1 day')->format('Y/m/d');
                }
            }
        }
        return $today;
    }

    //getGetsudo()とgetGetsudoDate()とgetGetsudoDateByDate()を追加
    use GetsudoTrait;
}
