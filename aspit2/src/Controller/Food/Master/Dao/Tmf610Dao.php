<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\AspitStatementForBatch;
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Dao\Food\ZBatchSqlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\NameMethod;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Master\Tmf610Controller;

/**
 * 「従業員マスタ」画面のDAOクラス。
 * ※従業員マスタの店舗セレクトは特殊なので注意すること
 *
 * @category DataAccessObject
 * @version  Rev 18.4.9   No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version  Rev 18.11.29 No.17_088 勤怠大改修PJ_2次 アップロード、ダウンロード機能追加 by 岩武
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 23.9.10  【保守対応】V2A9-888 勤怠シフトアプリのパスワード初期化・変更時の処理追加対応（help-9243、help-9739） by 松尾
 * @version  Rev 23.10.26  V2A9-371 勤怠管理 変形労働設定の追加改修（s-1165） by 吉田
 */
class Tmf610Dao extends BaseKintaiDao
{
    //region 定数
    //検索条件：表示順
    /** @var string 表示順：店舗CD */
    const DISPLAY_ORDER_TENPO = '1';
    /** @var string 表示順：従業員CD */
    const DISPLAY_ORDER_SHAIN = '2';
    /** @var string 表示順：入社日（降順） */
    const DISPLAY_ORDER_HIRE_DATE = '3';

    //検索条件：退職者
    /** @var string 退職者：表示 */
    const RETIREE_DISPLAY = '0';
    /** @var string 退職者：非表示 */
    const RETIREE_HIDE = '1';

    //検索条件：承認結果
    /** @var string 承認結果：未承認のみ */
    const APPROVAL_RESULT_UNAPPROVED = '1';
    /** @var string 承認結果：承認のみ */
    const APPROVAL_RESULT_APPROVED = '2';
    /** @var string 承認結果：全員 */
    const APPROVAL_RESULT_ALL = '3';

    //検索条件：外国人表示
    /** @var string 外国人表示：登録あり */
    const FOREIGNER_DISPLAY_REGISTERED = '1';
    /** @var string 外国人表示：登録なし */
    const FOREIGNER_DISPLAY_UNREGISTERED = '2';
    /** @var string 外国人表示：全員 */
    const FOREIGNER_DISPLAY_ALL = '3';

    //検索条件：管理区分条件
    /** @var string 管理区分条件：OR */
    const KANRI_KUBUN_CONDITIONS_OR = '0';
    /** @var string 管理区分条件：AND */
    const KANRI_KUBUN_CONDITIONS_AND = '1';

    //検索条件：年齢
    /** @var string 年齢：未満 */
    const AGE_CONDITIONS_UNDER = '1';
    /** @var string 年齢：以上 */
    const AGE_CONDITIONS_ABOVE = '2';
    /** @var string 年齢：のみ */
    const AGE_CONDITIONS_ONLY = '3';

    //検索条件：店舗名
    /** @var string 店舗名：全ての店舗（全員） */
    const ALL_TENPO_ALL = 'ALL';
    /** @var string 店舗名：全ての店舗（社員） */
    const ALL_TENPO_SHAIN = 'ALL_SHAIN';
    //endregion

    //検索条件：アプリパスワード
    /** @var string アプリパスワード：未設定のみ */
    const APP_SETTEI_NOTSET = '0';
    /** @var string アプリパスワード：設定済のみ */
    const APP_SETTEI_SET = '1';
    /** @var string アプリパスワード：全員 */
    const APP_SETTEI__ALL = '2';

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
     * 店舗区分取得
     *
     * @param string $kigyoCode ﾛｸﾞｵﾝ企業CD
     * @param string $tenpoCode ﾛｸﾞｵﾝ店舗CD
     * @return string 勤怠修正区分
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTenpoKubun(string $kigyoCode, string $tenpoCode): string
    {
        $sql = <<<SQL
SELECT
  店舗区分
FROM
  M_店舗 AS M_店舗 WITH(NOLOCK)
WHERE
  M_店舗.企業CD = :kigyoCode
  AND M_店舗.店舗CD = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectFirstData();
    }

    /**
     * 本部承認区分取得
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string 勤怠修正区分
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectApproveKubun(string $kigyoCode, string $tenpoCode): string
    {
        $sql = <<<SQL
SELECT
  本部承認区分
FROM
  TMP_店舗別勤怠基本 WITH(NOLOCK)
WHERE
  TMP_店舗別勤怠基本.企業CD = :kigyoCode
  AND TMP_店舗別勤怠基本.店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        return $stmt->selectFirstData();
    }

    /**
     * 勤怠シフトアプリ使用フラグ取得
     *
     * @param string $kigyoCode 企業CD
     * @return string 勤怠シフトアプリ使用フラグ
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiApplicationUseFlag(string $kigyoCode): string
    {
        $sql = <<<SQL
SELECT
  勤怠シフトアプリ使用フラグ
FROM
  M_勤怠基本 WITH(NOLOCK)
WHERE
  企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectFirstData();
    }

    /**
     * [MNT_従業員マスタ所定時間DL企業]の存在チェックを行う
     *
     * @param array $criteria 検索条件
     * @return bool　レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistFixedDownloadKigyo(array $criteria): bool
    {
        $sql = <<<SQL
SELECT
  企業CD
FROM
  MNT_従業員マスタ所定時間DL企業 WITH(NOLOCK)
WHERE
  MNT_従業員マスタ所定時間DL企業.企業CD = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyo']);
        return $stmt->selectExistData();
    }

    /**
     * ダウンロード対象店舗取得
     *
     * @param array  $criteria   検索条件
     * @param string $employeeSq l従業員データリスト取得用SQL
     * @return array　店舗CD
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTenpoCode(array $criteria, string $employeeSql): array
    {
        //SQL構築
        $sql = ' SELECT DISTINCT';
        $sql = $sql . '     TMP_従業員.所属店舗CD';
        $sql = $sql . ' FROM';
        $sql = $sql . '  (';
        $sql = $sql . $employeeSql;
        $sql = $sql . '  ) AS TMP_従業員';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt = $this->bindSqlTargetEmployeeInfo($stmt, $criteria);
        return $stmt->selectFirstCol();
    }

    /**
     * 人件費累計開始日取得
     *
     * @param array  $criteria      検索条件
     * @param string $downloadTenpo ダウンロード対象店舗
     * @return array
     * @throws AspitNoRecordException データ無し時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTotalCostStartDate(array $criteria, array $downloadTenpo): array
    {
        $parameterList = [];
        $parameterList2 = [];
        for ($idx = 0; $idx < count($downloadTenpo); $idx++) {
            $parameterList[] = ':downloadTenpo1_' . $idx;
            $parameterList2[] = ':downloadTenpo2_' . $idx;
        }

        //SQL構築
        $sql = ' SELECT DISTINCT';
        $sql = $sql . '   人件費累計開始日';
        $sql = $sql . ' FROM';
        $sql = $sql . '   M_勤怠基本 WITH(NOLOCK)';
        $sql = $sql . ' WHERE';
        $sql = $sql . '   企業CD IN (';
        $sql = $sql . '     SELECT DISTINCT';
        $sql = $sql . '       CASE';
        $sql = $sql . '         WHEN TBL1.FC企業CD IS NULL';
        $sql = $sql . '           THEN M_店舗.企業CD';
        $sql = $sql . '         ELSE TBL1.FC企業CD';
        $sql = $sql . '         END AS 企業CD';
        $sql = $sql . '     FROM';
        $sql = $sql . '       M_店舗 WITH(NOLOCK)';
        $sql = $sql . '       LEFT JOIN (';
        $sql = $sql . '         SELECT';
        $sql = $sql . '           M_店舗.店舗CD';
        $sql = $sql . '           , CASE M_企業修正.FC店舗設定';
        $sql = $sql . '             WHEN 0 THEN NULL';
        $sql = $sql . '             WHEN 1 THEN M_企業修正.企業CD';
        $sql = $sql . '             END AS FC企業CD';
        $sql = $sql . '         FROM';
        $sql = $sql . '           M_店舗 WITH(NOLOCK)';
        $sql = $sql . '           LEFT JOIN M_企業修正';
        $sql = $sql . '             ON M_企業修正.企業CD = M_店舗.FCｵｰﾅｰ企業CD';
        $sql = $sql . '         WHERE';
        $sql = $sql . '           M_店舗.企業CD = :kigyoCode_1';
        $sql = $sql . '           AND M_店舗.店舗CD IN (' . implode(',', $parameterList) . ')';
        $sql = $sql . '         GROUP BY';
        $sql = $sql . '           M_店舗.店舗CD';
        $sql = $sql . '           , M_店舗.企業CD';
        $sql = $sql . '           , M_企業修正.企業CD';
        $sql = $sql . '           , M_企業修正.FC店舗設定';
        $sql = $sql . '       ) AS TBL1';
        $sql = $sql . '         ON TBL1.店舗CD = M_店舗.店舗CD';
        $sql = $sql . '     WHERE';
        $sql = $sql . '       M_店舗.企業CD = :kigyoCode_2';
        $sql = $sql . '       AND M_店舗.店舗CD IN (' . implode(',', $parameterList2) . ')';
        $sql = $sql . '   )';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $criteria['kigyo']);
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyo']);
        for ($idx = 0; $idx < count($downloadTenpo); $idx++) {
            $parameter = ':downloadTenpo1_' . $idx;
            $parameter2 = ':downloadTenpo2_' . $idx;
            $stmt->bindStrValue($parameter, $downloadTenpo[$idx]);
            $stmt->bindStrValue($parameter2, $downloadTenpo[$idx]);
        }
        return $stmt->selectFirstCol();
    }

    /**
     * 従業員データリストを取得するSQL作成
     *
     * @param array $criteria 検索条件
     * @return string 従業員データリスト取得用SQL
     */
    public function createSqlTargetEmployeeInfo(array $criteria)
    {
        //社員の所属情報を取得
        $tempSelectShain = [];
        $tenpoType = ['oldTenpo', 'newTenpo'];
        foreach ($tenpoType as $tenpo) {
            $tempSql = '';
            $tempSql .= ' SELECT';
            $tempSql .= '   企業CD';
            if ($criteria['displayOrder'] === self::DISPLAY_ORDER_TENPO) {
                //表示順：店舗CD
                if ($tenpo === 'oldTenpo') {
                    //社員の場合、現所属を取得
                    //PAの場合、旧所属を取得
                    $tempSql .= ' , CASE WHEN 社員区分 = 0 THEN CASE WHEN 新店舗開始日 > baseDate_tenpo THEN 店舗CD ELSE 新店舗CD END ELSE 店舗CD END AS 所属店舗CD';
                    $tempSql .= ' , CASE WHEN 社員区分 = 0 THEN CASE WHEN 新店舗開始日 > baseDate_busho THEN 部署CD ELSE 新部署CD END ELSE 部署CD END AS 部署CD';
                } else {
                    //新所属を取得
                    $tempSql .= ' , 新店舗CD AS 所属店舗CD';
                    $tempSql .= ' , 新部署CD AS 部署CD';
                }
            } else {
                //表示順：従業員CD または 入社日（降順）
                //現所属を取得
                $tempSql .= ' , CASE WHEN 新店舗開始日 > baseDate_tenpo THEN 店舗CD ELSE 新店舗CD END AS 所属店舗CD';
                $tempSql .= ' , CASE WHEN 新店舗開始日 > baseDate_busho THEN 部署CD ELSE 新部署CD END AS 部署CD';
            }
            $tempSql .= '   , 社員CD';
            $tempSql .= '   , 社員区分';
            $tempSql .= '   , 氏名';
            $tempSql .= '   , ｶﾅ氏名';
            $tempSql .= '   , 生年月日';
            $tempSql .= '   , 入社年月日';
            $tempSql .= '   , 退社年月日';
            $tempSql .= '   , 本部承認区分';
            $tempSql .= '   , 管理区分';
            $tempSql .= '   , 管理区分2';
            $tempSql .= '   , 管理区分3';
            $tempSql .= '   , パスポート有効期間開始';
            $tempSql .= '   , パスポート有効期間終了';
            $tempSql .= '   , ビザ有効期間開始';
            $tempSql .= '   , ビザ有効期間終了';
            $tempSql .= '   , 在留有効期間開始';
            $tempSql .= '   , 在留有効期間終了';
            $tempSql .= '   , 表示用社員CD';
            $tempSql .= '   , 店舗CD AS 旧店舗CD';
            $tempSql .= ' FROM M_社員 WITH(NOLOCK)';
            $tempSelectShain[$tenpo] = $tempSql;
        }
        $selectShain['oldTenpo'][] = $tempSelectShain['oldTenpo'];
        $selectShain['oldTenpo'][] = $tempSelectShain['oldTenpo'];
        $selectShain['newTenpo'] = $tempSelectShain['newTenpo'];
        //パラメータバインド用に置換
        $selectShain['oldTenpo'][0] = str_replace('baseDate_tenpo', ':baseDate_1', $selectShain['oldTenpo'][0]);
        $selectShain['oldTenpo'][0] = str_replace('baseDate_busho', ':baseDate_2', $selectShain['oldTenpo'][0]);
        $selectShain['oldTenpo'][1] = str_replace('baseDate_tenpo', ':baseDate_3', $selectShain['oldTenpo'][1]);
        $selectShain['oldTenpo'][1] = str_replace('baseDate_busho', ':baseDate_4', $selectShain['oldTenpo'][1]);
        $selectShain['newTenpo'] = str_replace('baseDate_tenpo', ':baseDate_5', $selectShain['newTenpo']);
        $selectShain['newTenpo'] = str_replace('baseDate_busho', ':baseDate_6', $selectShain['newTenpo']);
        //部署絞込句
        $busho1 = '';
        $busho2 = '';
        $busho3 = '';
        $parameterList_busho1 = [];
        $parameterList_busho2 = [];
        $parameterList_busho3 = [];
        $kigyoCodeBushoCode = ' RIGHT(\'00000000\' + CONVERT(VARCHAR,M_社員.企業CD),8) + RIGHT(\'0000\' + CONVERT(VARCHAR,M_社員.部署CD),4)';
        //新部署絞込句
        $newBusho1 = '';
        $newBusho2 = '';
        $newBusho3 = '';
        $parameterList_newBusho1 = [];
        $parameterList_newBusho2 = [];
        $parameterList_newBusho3 = [];
        $kigyoCodeNewBushoCode = ' RIGHT(\'00000000\' + CONVERT(VARCHAR,M_社員.企業CD),8) + RIGHT(\'0000\' + CONVERT(VARCHAR,M_社員.新部署CD),4)';
        for ($i = 1; $i <= 3; $i++) {
            if (count($criteria['busho']) === 1) {
                if ($criteria['busho'][0] !== '0') {
                    switch ($i) {
                        case 1:
                            $busho1 .= $kigyoCodeBushoCode . ' IN (:bushoCode_1)';
                            $newBusho1 .= $kigyoCodeNewBushoCode . ' IN (:newBushoCode_1)';
                            break;
                        case 2:
                            $busho2 .= $kigyoCodeBushoCode . ' IN (:bushoCode_2)';
                            $newBusho2 .= $kigyoCodeNewBushoCode . ' IN (:newBushoCode_2)';
                            break;
                        case 3:
                            $busho3 .= $kigyoCodeBushoCode . ' IN (:bushoCode_3)';
                            $newBusho3 .= $kigyoCodeNewBushoCode . ' IN (:newBushoCode_3)';
                            break;
                    }
                }
            } else {
                for ($idx = 0; $idx < count($criteria['busho']); $idx++) {
                    switch ($i) {
                        case 1:
                            $parameterList_busho1[] = ':bushoCode_1' . '_' . $idx;
                            $parameterList_newBusho1[] = ':newBushoCode_1' . '_' . $idx;
                            break;
                        case 2:
                            $parameterList_busho2[] = ':bushoCode_2' . '_' . $idx;
                            $parameterList_newBusho2[] = ':newBushoCode_2' . '_' . $idx;
                            break;
                        case 3:
                            $parameterList_busho3[] = ':bushoCode_3' . '_' . $idx;
                            $parameterList_newBusho3[] = ':newBushoCode_3' . '_' . $idx;
                            break;
                    }
                }
                switch ($i) {
                    case 1:
                        $busho1 .= $kigyoCodeBushoCode . ' IN (' . implode(',', $parameterList_busho1) . ')';
                        $newBusho1 .= $kigyoCodeNewBushoCode . ' IN (' . implode(',', $parameterList_newBusho1) . ')';
                        break;
                    case 2:
                        $busho2 .= $kigyoCodeBushoCode . ' IN (' . implode(',', $parameterList_busho2) . ')';
                        $newBusho2 .= $kigyoCodeNewBushoCode . ' IN (' . implode(',', $parameterList_newBusho2) . ')';
                        break;
                    case 3:
                        $busho3 .= $kigyoCodeBushoCode . ' IN (' . implode(',', $parameterList_busho3) . ')';
                        $newBusho3 .= $kigyoCodeNewBushoCode . ' IN (' . implode(',', $parameterList_newBusho3) . ')';
                        break;
                }
            }
        }
        if ($busho1 === '') {
            $bushoParts1 = '';
            $bushoParts2 = '';
            $bushoParts3 = '';
        } else {
            $bushoParts1 = ' AND (' . $busho1 . ' OR ' . $newBusho1 . ')';
            $bushoParts2 = ' AND (' . $busho2 . ' OR ' . $newBusho2 . ')';
            $bushoParts3 = ' AND (' . $busho3 . ' OR ' . $newBusho3 . ')';
        }

        //SQL構築
        $sql = ' SELECT'
            . '    従業員.社員CD AS 従業員コード'
            . '    , 従業員.表示用社員CD'
            . '    , 従業員.氏名'
            . "    , CASE WHEN 従業員.社員区分 = 0 THEN '社員' WHEN 従業員.社員区分 = 1 THEN 'パート' ELSE 'アルバイト' END AS 区分"
            . '    , 従業員.企業CD AS 企業CD'
            . '    , M_企業.企業略称 AS 企業名'
            . '    , 従業員.所属店舗CD'
            . "    , ISNULL(M_店舗.店舗名称, '') AS 店舗名"
            . '    , 従業員.部署CD'
            . "    , ISNULL(M_部署.部署名称, '') AS 部署名"
            . '    , 従業員.入社年月日 AS 入社日'
            . '    , RIGHT(\'00000000\' + CONVERT(VARCHAR,従業員.企業CD),8) + RIGHT(\'00000000\' + CONVERT(VARCHAR,従業員.社員CD),8) AS 企業CD社員CD'
            . '    , CASE WHEN 勤怠実績.企業CD IS NULL THEN 1 ELSE 0 END AS 削除フラグ';

        if ($criteria['displayOrder'] === self::DISPLAY_ORDER_TENPO) {
            //表示順：店舗CD
            $sql .= ' , CASE WHEN 従業員.社員区分 = 0 THEN 0 ELSE 従業員.所属店舗CD END AS 店舗'
                . "   , CASE WHEN 従業員.社員区分 = 0 THEN '社員' ELSE ISNULL(M_店舗.店舗名称, '') END AS グループヘッダー名";
        }

        $sql .= ' FROM ('
            . $selectShain['oldTenpo'][0]
            . ' WHERE'
            . '   M_社員.社員区分 = 0';
        if ($criteria['tenpo'] !== self::ALL_TENPO_ALL && $criteria['tenpo'] !== self::ALL_TENPO_SHAIN) {
            $sql .= ' AND (M_社員.店舗CD = :tenpoCode_1 OR M_社員.新店舗CD = :tenpoCode_2)';
        }
        $sql .= $bushoParts1
            . ' UNION '
            . $selectShain['oldTenpo'][1]
            . ' WHERE'
            . '   M_社員.社員区分 <> 0';
        if ($criteria['tenpo'] !== self::ALL_TENPO_ALL && $criteria['tenpo'] !== self::ALL_TENPO_SHAIN) {
            $sql .= ' AND M_社員.店舗CD = :tenpoCode_3';
        }
        $sql .= $bushoParts2
            . ' UNION '
            . $selectShain['newTenpo']
            . ' WHERE'
            . '   M_社員.社員区分 <> 0 '
            . '   AND M_社員.新店舗CD <> 0'
            . $bushoParts3
            . ' ) AS 従業員 '
            . ' LEFT JOIN M_企業 AS M_企業 WITH(NOLOCK) '
            . '   ON 従業員.企業CD = M_企業.企業CD '
            . ' LEFT JOIN M_店舗 AS M_店舗 WITH(NOLOCK) '
            . '   ON 従業員.企業CD = M_店舗.企業CD '
            . '   AND 従業員.所属店舗CD = M_店舗.店舗CD'
            . ' LEFT JOIN M_部署 AS M_部署 WITH(NOLOCK) '
            . '   ON 従業員.企業CD = M_部署.企業CD '
            . '   AND 従業員.部署CD = M_部署.部署CD'
            . ' LEFT JOIN ('
            . '   SELECT DISTINCT'
            . '     企業CD'
            . '     , 社員CD'
            . '   FROM B_勤怠実績F WITH(NOLOCK)'
            . '   WHERE'
            . '     B_勤怠実績F.勤務区分 <> 2'
            . '     AND 年月日 >= :nengappi'
            . ' ) AS 勤怠実績'
            . '   ON 勤怠実績.企業CD = 従業員.企業CD'
            . '   AND 勤怠実績.社員CD = 従業員.社員CD';

        if ($criteria['fcmode'] === FcMode::FC_SEE) {
            $sql .= ' WHERE M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_1';
            if ($criteria['kigyo'] !== '0' || ($criteria['tenpoPkey'] !== self::ALL_TENPO_ALL && $criteria['tenpoPkey'] !== self::ALL_TENPO_SHAIN)) {
                $sql .= ' AND 従業員.企業CD = :kigyoCode_2';
            }
        } else {
            $sql .= ' WHERE 従業員.企業CD = :kigyoCode';
        }

        switch ($criteria['foreignerDisplay']) {
            case self::FOREIGNER_DISPLAY_REGISTERED:
                //外国人表示：登録あり
                if ($criteria['expirationDate'] === '') {
                    $sql .= " AND ("
                        . "     パスポート有効期間開始 <> '0000/00/00'"
                        . "     OR パスポート有効期間終了 <> '9999/99/99'"
                        . "     OR ビザ有効期間開始 <> '0000/00/00'"
                        . "     OR ビザ有効期間終了 <> '9999/99/99'"
                        . "     OR 在留有効期間開始 <> '0000/00/00'"
                        . "     OR 在留有効期間終了 <> '9999/99/99'"
                        . "   )";
                } else {
                    $sql .= " AND ("
                        . "     パスポート有効期間終了 < :expirationDate_1"
                        . "     OR ビザ有効期間終了 < :expirationDate_2"
                        . "     OR 在留有効期間終了 < :expirationDate_3"
                        . "   )";
                }
                break;
            case self::FOREIGNER_DISPLAY_UNREGISTERED:
                //外国人表示：登録なし
                $sql .= " AND パスポート有効期間開始 = '0000/00/00'"
                    . "   AND パスポート有効期間終了 = '9999/99/99'"
                    . "   AND ビザ有効期間開始 = '0000/00/00'"
                    . "   AND ビザ有効期間終了 = '9999/99/99'"
                    . "   AND 在留有効期間開始 = '0000/00/00'"
                    . "   AND 在留有効期間終了 = '9999/99/99'";
                break;
        }
        if ($criteria['tenpo'] !== self::ALL_TENPO_ALL && $criteria['tenpo'] !== self::ALL_TENPO_SHAIN) {
            //店舗指定あり
            $sql .= ' AND ((従業員.社員区分 = 0 OR 従業員.所属店舗CD = :tenpoCode_4)';
            if ($criteria['displayOrder'] !== self::DISPLAY_ORDER_TENPO) {
                //表示順：従業員CD または 入社日（降順）
                $sql .= ' OR (従業員.社員区分 <> 0 AND 従業員.旧店舗CD = :tenpoCode_5)';
            }
            $sql .= ' )';
        }
        if ($criteria['tenpo'] === self::ALL_TENPO_SHAIN) {
            //全ての店舗（社員）
            $sql .= ' AND 従業員.社員区分 = 0';
        }
        if ($criteria['employeeCodeFrom'] !== '') {
            if ($criteria['employeeCodeMethod'] === CodeMethod::VALUE) {
                //従業員コード：値指定
                $sql .= ' AND 従業員.表示用社員CD = :employeeCodeFrom';
            } else {
                //従業員コード：範囲指定from
                $sql .= ' AND 従業員.表示用社員CD >= :employeeCodeFrom';
            }
        }
        if ($criteria['employeeCodeMethod'] !== CodeMethod::VALUE && $criteria['employeeCodeTo'] !== '') {
            //従業員コード：範囲指定to
            $sql .= ' AND 従業員.表示用社員CD <= :employeeCodeTo';
        }
        if ($criteria['employeeName'] !== '') {
            if ($criteria['employeeNameMethod'] === NameMethod::EXACT_MATCH) {
                //氏名：完全一致
                $sql .= " AND (従業員.氏名 = :employeeName_1 OR 従業員.ｶﾅ氏名 = :employeeName_2)";
            } else {
                $sql .= " AND (従業員.氏名 LIKE :employeeName_1 OR 従業員.ｶﾅ氏名 LIKE :employeeName_2)";
            }
        }
        if ($criteria['retireeDisplay'] === self::RETIREE_HIDE) {
            //退職者：非表示
            $sql .= ' AND 従業員.退社年月日 >= :retireeDate';
        }
        if ($criteria['approvalResult'] === self::APPROVAL_RESULT_UNAPPROVED) {
            //承認結果：未承認のみ
            $sql .= ' AND 従業員.本部承認区分 = 0';
        }
        if ($criteria['approvalResult'] === self::APPROVAL_RESULT_APPROVED) {
            //承認結果：承認のみ
            $sql .= ' AND 従業員.本部承認区分 = 1';
        }
        $kigyoCodeKanriKubunCode1 = ' RIGHT(\'00000000\' + CONVERT(VARCHAR,従業員.企業CD),8) + RIGHT(\'00\' + CONVERT(VARCHAR,従業員.管理区分),2)';
        $kigyoCodeKanriKubunCode2 = ' OR RIGHT(\'00000000\' + CONVERT(VARCHAR,従業員.企業CD),8) + RIGHT(\'00\' + CONVERT(VARCHAR,従業員.管理区分2),2)';
        $kigyoCodeKanriKubunCode3 = ' OR RIGHT(\'00000000\' + CONVERT(VARCHAR,従業員.企業CD),8) + RIGHT(\'00\' + CONVERT(VARCHAR,従業員.管理区分3),2)';
        switch ($criteria['kanriKubunConditions']) {
            case self::KANRI_KUBUN_CONDITIONS_OR:
                //管理区分条件：OR
                if (count($criteria['kanriKubun']) === 1) {
                    if ($criteria['kanriKubun'][0] !== '0') {
                        $sql .= ' AND ('
                            . $kigyoCodeKanriKubunCode1 . ' IN (:kanriKubun_1)'
                            . $kigyoCodeKanriKubunCode2 . ' IN (:kanriKubun_2)'
                            . $kigyoCodeKanriKubunCode3 . ' IN (:kanriKubun_3)'
                            . '   )';
                    }
                } else {
                    $parameterList_1 = [];
                    $parameterList_2 = [];
                    $parameterList_3 = [];
                    for ($i = 1; $i <= 3; $i++) {
                        for ($idx = 0; $idx < count($criteria['kanriKubun']); $idx++) {
                            switch ($i) {
                                case 1:
                                    $parameterList_1[] = ':kanriKubun_1' . '_' . $idx;
                                    break;
                                case 2:
                                    $parameterList_2[] = ':kanriKubun_2' . '_' . $idx;
                                    break;
                                case 3:
                                    $parameterList_3[] = ':kanriKubun_3' . '_' . $idx;
                                    break;
                            }
                        }
                    }
                    $sql .= ' AND ('
                        . $kigyoCodeKanriKubunCode1 . ' IN (' . implode(',', $parameterList_1) . ')'
                        . $kigyoCodeKanriKubunCode2 . ' IN (' . implode(',', $parameterList_2) . ')'
                        . $kigyoCodeKanriKubunCode3 . ' IN (' . implode(',', $parameterList_3) . ')'
                        . '   )';
                }
                break;
            case self::KANRI_KUBUN_CONDITIONS_AND:
                //管理区分条件：AND
                if ($criteria['kanriKubun1'] !== '0') {
                    $sql .= ' AND ('
                        . $kigyoCodeKanriKubunCode1 . ' = :kanriKubun1_1'
                        . $kigyoCodeKanriKubunCode2 . ' = :kanriKubun1_2'
                        . $kigyoCodeKanriKubunCode3 . ' = :kanriKubun1_3'
                        . '   )';
                }
                if ($criteria['kanriKubun2'] !== '0') {
                    $sql .= ' AND ('
                        . $kigyoCodeKanriKubunCode1 . ' = :kanriKubun2_1'
                        . $kigyoCodeKanriKubunCode2 . ' = :kanriKubun2_2'
                        . $kigyoCodeKanriKubunCode3 . ' = :kanriKubun2_3'
                        . '   )';
                }
                if ($criteria['kanriKubun3'] !== '0') {
                    $sql .= ' AND ('
                        . $kigyoCodeKanriKubunCode1 . ' = :kanriKubun3_1'
                        . $kigyoCodeKanriKubunCode2 . ' = :kanriKubun3_2'
                        . $kigyoCodeKanriKubunCode3 . ' = :kanriKubun3_3'
                        . '   )';
                }
                break;
        }
        if ($criteria['age'] !== '') {
            switch ($criteria['ageConditions']) {
                case self::AGE_CONDITIONS_UNDER:
                    //年齢：未満
                    $sql .= ' AND 従業員.生年月日 > :birthdayTo';
                    break;
                case self::AGE_CONDITIONS_ABOVE:
                    //年齢：以上
                    $sql .= ' AND 従業員.生年月日 <= :birthdayTo';
                    break;
                case self::AGE_CONDITIONS_ONLY:
                    //年齢：のみ
                    $sql .= ' AND 従業員.生年月日 >= :birthdayFrom AND 従業員.生年月日 <= :birthdayTo';
                    break;
            }
            //生年月日の登録がない従業員は検索対象に含まない
            $sql .= " AND 従業員.生年月日 <> '9999/99/99'";
        }
        if ($criteria['kintaiDataMonth'] !== '') {
            //勤怠実績がない従業員
            $sql .= ' AND NOT EXISTS ('
                . '     SELECT *'
                . '     FROM B_勤怠実績F AS B_勤怠実績F WITH(NOLOCK)'
                . '     WHERE B_勤怠実績F.企業CD = 従業員.企業CD'
                . '     AND B_勤怠実績F.社員CD = 従業員.社員CD'
                . '     AND B_勤怠実績F.年月日 >= :targetDate'
                . '   )';
        }
        if ($criteria['appPassword'] === self::APP_SETTEI_NOTSET) {
            //アプリパスワード：未設定のみ
            $sql .= ' AND NOT EXISTS ('
                . '     SELECT *'
                . '      FROM M_APPパスワード'
                . '     WHERE M_APPパスワード.企業CD = 従業員.企業CD'
                . '       AND M_APPパスワード.社員CD = 従業員.社員CD'
                . '   )';
        }
        if ($criteria['appPassword'] === self::APP_SETTEI_SET) {
            //アプリパスワード：設定済のみ
            $sql .= ' AND EXISTS ('
                . '     SELECT *'
                . '      FROM M_APPパスワード'
                . '     WHERE M_APPパスワード.企業CD = 従業員.企業CD'
                . '       AND M_APPパスワード.社員CD = 従業員.社員CD'
                . '   )';
        }
        if ($criteria['displayOrder'] !== self::DISPLAY_ORDER_TENPO) {
            //表示順：従業員CD または 入社日（降順）
            $sql .= ' GROUP BY'
                . '   従業員.企業CD'
                . '   , M_企業.企業略称'
                . '   , 従業員.社員CD'
                . '   , 従業員.表示用社員CD'
                . "   , CASE WHEN 従業員.社員区分 = 0 THEN '社員' WHEN 従業員.社員区分 = 1 THEN 'パート' ELSE 'アルバイト' END"
                . '   , 従業員.所属店舗CD'
                . "   , ISNULL(M_店舗.店舗名称, '')"
                . '   , 従業員.部署CD'
                . "   , ISNULL(M_部署.部署名称, '')"
                . '   , 従業員.氏名'
                . '   , 従業員.入社年月日'
                . '   , RIGHT(\'00000000\' + CONVERT(VARCHAR,従業員.企業CD),8) + RIGHT(\'00000000\' + CONVERT(VARCHAR,従業員.社員CD),8)'
                . '   , CASE WHEN 勤怠実績.企業CD IS NULL THEN 1 ELSE 0 END';
        }

        return $sql;
    }

    /**
     * 従業員データリストを取得する
     *
     * @param array      $criteria         検索条件
     * @param PagingItem $pagingData
     * @param array      $employeeCodeList 社員CDリスト
     * @param string     $sql              実行するSQL
     * @return PagingItem 従業員データリスト
     * @throws AspitDatabaseException
     */
    public function selectEmployeePagingItem(array $criteria, PagingItem $pagingData, array &$employeeCodeList, string $sql): PagingItem
    {
        $sql .= ' ORDER BY 従業員.企業CD';
        switch ($criteria['displayOrder']) {
            case self::DISPLAY_ORDER_TENPO:
                //表示順：店舗CD
                $sql .= ' , 店舗';
                break;
            case self::DISPLAY_ORDER_HIRE_DATE:
                //表示順：入社日（降順）
                $sql .= ' , 従業員.入社年月日 DESC';
                break;
        }
        $sql .= ' , 従業員.表示用社員CD';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt = $this->bindSqlTargetEmployeeInfo($stmt, $criteria);
        //社員CDのリスト取得
        $employeeCodeList = array_column($stmt->selectArrayData(), '従業員コード');

        return $stmt->selectPageData($pagingData);
    }


    /**
     * 「createSqlTargetEmployeeInfo」のパラメータバインド
     *
     * @param AspitStatement $stmtTemp ステートメント
     * @param array          $criteria 検索条件
     * @return AspitStatement
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    private function bindSqlTargetEmployeeInfo(AspitStatement $stmtTemp, array $criteria): AspitStatement
    {
        if ($criteria['tenpo'] !== self::ALL_TENPO_ALL && $criteria['tenpo'] !== self::ALL_TENPO_SHAIN) {
            $stmtTemp->bindIntValue('tenpoCode_1', $criteria['tenpo']);
            $stmtTemp->bindIntValue('tenpoCode_2', $criteria['tenpo']);
        }
        if ($criteria['tenpo'] !== self::ALL_TENPO_ALL && $criteria['tenpo'] !== self::ALL_TENPO_SHAIN) {
            $stmtTemp->bindIntValue('tenpoCode_3', $criteria['tenpo']);
        }
        if (count($criteria['busho']) === 1) {
            if ($criteria['busho'][0] !== '0') {
                $stmtTemp->bindStrValue('bushoCode_1', $criteria['busho'][0]);
                $stmtTemp->bindStrValue('bushoCode_2', $criteria['busho'][0]);
                $stmtTemp->bindStrValue('bushoCode_3', $criteria['busho'][0]);
                $stmtTemp->bindStrValue('newBushoCode_1', $criteria['busho'][0]);
                $stmtTemp->bindStrValue('newBushoCode_2', $criteria['busho'][0]);
                $stmtTemp->bindStrValue('newBushoCode_3', $criteria['busho'][0]);
            }
        } else {
            for ($i = 1; $i <= 3; $i++) {
                for ($idx = 0; $idx < count($criteria['busho']); $idx++) {
                    $parameter = ':bushoCode_' . $i . '_' . $idx;
                    $stmtTemp->bindStrValue($parameter, $criteria['busho'][$idx]);
                    $parameterNew = ':newBushoCode_' . $i . '_' . $idx;
                    $stmtTemp->bindStrValue($parameterNew, $criteria['busho'][$idx]);
                }
            }
        }
        if ($criteria['fcmode'] === FcMode::FC_SEE) {
            $stmtTemp->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
            if ($criteria['kigyo'] !== '0') {
                $stmtTemp->bindIntValue('kigyoCode_2', $criteria['kigyo']);
            } else if ($criteria['tenpoPkey'] !== self::ALL_TENPO_ALL && $criteria['tenpoPkey'] !== self::ALL_TENPO_SHAIN) {
                $stmtTemp->bindIntValue('kigyoCode_2', (int)substr($criteria['tenpoPkey'], 0, 8));
            }
        } else {
            $stmtTemp->bindIntValue('kigyoCode', $criteria['kigyo']);
        }
        switch ($criteria['foreignerDisplay']) {
            case self::FOREIGNER_DISPLAY_REGISTERED:
                //外国人表示：登録あり
                if ($criteria['expirationDate'] !== '') {
                    $stmtTemp->bindStrValue('expirationDate_1', $criteria['expirationDate']);
                    $stmtTemp->bindStrValue('expirationDate_2', $criteria['expirationDate']);
                    $stmtTemp->bindStrValue('expirationDate_3', $criteria['expirationDate']);
                }
                break;
        }
        if ($criteria['tenpo'] !== self::ALL_TENPO_ALL && $criteria['tenpo'] !== self::ALL_TENPO_SHAIN) {
            //店舗指定あり
            $stmtTemp->bindIntValue('tenpoCode_4', $criteria['tenpo']);
            if ($criteria['displayOrder'] !== self::DISPLAY_ORDER_TENPO) {
                //表示順：従業員CD または 入社日（降順）
                $stmtTemp->bindIntValue('tenpoCode_5', $criteria['tenpo']);
            }
        }
        if ($criteria['employeeCodeFrom'] !== '') {
            //従業員コード：値指定
            $stmtTemp->bindIntValue('employeeCodeFrom', $criteria['employeeCodeFrom']);
        }
        if ($criteria['employeeCodeMethod'] !== CodeMethod::VALUE && $criteria['employeeCodeTo'] !== '') {
            //従業員コード：範囲指定
            $stmtTemp->bindIntValue('employeeCodeTo', $criteria['employeeCodeTo']);
        }
        if ($criteria['employeeName'] !== '') {
            switch ($criteria['employeeNameMethod']) {
                case NameMethod::FUZZY_SEARCH:
                    //氏名：部分一致
                    $stmtTemp->bindStrValue('employeeName_1', '%' . $criteria['employeeName'] . '%');
                    $stmtTemp->bindStrValue('employeeName_2', '%' . $criteria['employeeName'] . '%');
                    break;
                case NameMethod::EXACT_MATCH:
                    //氏名：完全一致
                    $stmtTemp->bindStrValue('employeeName_1', $criteria['employeeName']);
                    $stmtTemp->bindStrValue('employeeName_2', $criteria['employeeName']);
                    break;
                case NameMethod::FORWARD_MATCH:
                    //氏名：前方一致
                    $stmtTemp->bindStrValue('employeeName_1', $criteria['employeeName'] . '%');
                    $stmtTemp->bindStrValue('employeeName_2', $criteria['employeeName'] . '%');
                    break;
                case NameMethod::BACKWARD_MATCH:
                    //氏名：後方一致
                    $stmtTemp->bindStrValue('employeeName_1', '%' . $criteria['employeeName']);
                    $stmtTemp->bindStrValue('employeeName_2', '%' . $criteria['employeeName']);
                    break;
            }
        }
        if ($criteria['retireeDisplay'] === self::RETIREE_HIDE) {
            //退職者：非表示
            $stmtTemp->bindStrValue('retireeDate', $criteria['createDateTime']);
        }
        switch ($criteria['kanriKubunConditions']) {
            case self::KANRI_KUBUN_CONDITIONS_OR:
                //管理区分条件：OR
                if (count($criteria['kanriKubun']) === 1) {
                    if ($criteria['kanriKubun'][0] !== '0') {
                        $stmtTemp->bindIntValue('kanriKubun_1', $criteria['kanriKubun'][0]);
                        $stmtTemp->bindIntValue('kanriKubun_2', $criteria['kanriKubun'][0]);
                        $stmtTemp->bindIntValue('kanriKubun_3', $criteria['kanriKubun'][0]);
                    }
                } else {
                    for ($i = 1; $i <= 3; $i++) {
                        for ($idx = 0; $idx < count($criteria['kanriKubun']); $idx++) {
                            $parameter = ':kanriKubun_' . $i . '_' . $idx;
                            $stmtTemp->bindIntValue($parameter, $criteria['kanriKubun'][$idx]);
                        }
                    }
                }
                break;
            case self::KANRI_KUBUN_CONDITIONS_AND:
                //管理区分条件：AND
                if ($criteria['kanriKubun1'] !== '0') {
                    $stmtTemp->bindIntValue('kanriKubun1_1', $criteria['kanriKubun1']);
                    $stmtTemp->bindIntValue('kanriKubun1_2', $criteria['kanriKubun1']);
                    $stmtTemp->bindIntValue('kanriKubun1_3', $criteria['kanriKubun1']);
                }
                if ($criteria['kanriKubun2'] !== '0') {
                    $stmtTemp->bindIntValue('kanriKubun2_1', $criteria['kanriKubun2']);
                    $stmtTemp->bindIntValue('kanriKubun2_2', $criteria['kanriKubun2']);
                    $stmtTemp->bindIntValue('kanriKubun2_3', $criteria['kanriKubun2']);
                }
                if ($criteria['kanriKubun3'] !== '0') {
                    $stmtTemp->bindIntValue('kanriKubun3_1', $criteria['kanriKubun3']);
                    $stmtTemp->bindIntValue('kanriKubun3_2', $criteria['kanriKubun3']);
                    $stmtTemp->bindIntValue('kanriKubun3_3', $criteria['kanriKubun3']);
                }
                break;
        }
        if ($criteria['age'] !== '') {
            $stmtTemp->bindStrValue('birthdayTo', $criteria['birthdayTo']);
            if ($criteria['ageConditions'] === self::AGE_CONDITIONS_ONLY) {
                $stmtTemp->bindStrValue('birthdayFrom', $criteria['birthdayFrom']);
            }
        }
        if ($criteria['kintaiDataMonth'] !== '') {
            $stmtTemp->bindStrValue('targetDate', DateTimeUtility::modifySameDay($criteria['createDateTime'], '-' . $criteria['kintaiDataMonth'] . ' month')->format(DateTimeUtility::DATE));
        }
        $stmtTemp->bindStrValue('nengappi', date_create_immutable($criteria['createDateTime'])->modify('-3 year')->format(DateTimeUtility::DATE));
        //所属の基準日
        $baseDate = date_create_immutable($criteria['createDateTime'])->format(DateTimeUtility::DATE);
        $stmtTemp->bindStrValue('baseDate_1', $baseDate);
        $stmtTemp->bindStrValue('baseDate_2', $baseDate);
        $stmtTemp->bindStrValue('baseDate_3', $baseDate);
        $stmtTemp->bindStrValue('baseDate_4', $baseDate);
        if ($criteria['displayOrder'] !== self::DISPLAY_ORDER_TENPO) {
            //表示順：従業員CD または 入社日（降順）
            $stmtTemp->bindStrValue('baseDate_5', $baseDate);
            $stmtTemp->bindStrValue('baseDate_6', $baseDate);
        }

        return $stmtTemp;
    }

    /**
     * 検索社員CDを[W_抽出条件_選択社員]に登録
     *
     * @param array  $criteria
     * @param string $employeeSql
     * @return int
     * @throws AspitDatabaseException
     */
    public function insertTargetEmployee(array $criteria, string $employeeSql)
    {
        //SQL構築
        $sql = 'INSERT ';
        $sql = $sql . ' INTO W_抽出条件_選択社員([作成日時], [AspitID], [選択企業CD], [選択社員CD]) ';
        $sql = $sql . 'SELECT DISTINCT ';
        $sql = $sql . '  :createDateTime ';
        $sql = $sql . '  , :aspitId ';
        $sql = $sql . '  , TMP_従業員.企業CD ';
        $sql = $sql . '  , TMP_従業員.従業員コード';
        $sql = $sql . '  FROM ( ';
        $sql = $sql . $employeeSql;
        $sql = $sql . '  )AS TMP_従業員 ';
        $sql = $sql . '  GROUP BY TMP_従業員.企業CD, TMP_従業員.従業員コード ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt = $this->bindSqlTargetEmployeeInfo($stmt, $criteria);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;

    }

    /**
     * [M_社員].[本部承認区分]の更新処理。
     *
     * @param array  $kigyoCodeShainCode 企業CD社員CD
     * @param string $createDateTime     作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateShainApproveKubun(array $kigyoCodeShainCode, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_社員 SET
本部承認区分 = 1
, ﾕｰｻﾞID = :userId
, 更新日付 = :createDateTime
SQL;
        $parameterList = [];
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameterList[] = ':kigyoCodeShainCode_' . $idx;
        }
        $sql .= ' WHERE RIGHT(\'00000000\' + CONVERT(VARCHAR,企業CD),8) + RIGHT(\'00000000\' + CONVERT(VARCHAR,社員CD),8) IN (' . implode(',', $parameterList) . ')';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameter = ':kigyoCodeShainCode_' . $idx;
            $stmt->bindStrValue($parameter, $kigyoCodeShainCode[$idx]);
        }
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 従業員の応援先店舗リスト取得(更新前)
     *
     * @param array $kigyoCodeShainCode 企業CD社員CD
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectOuenTenpoList(array $kigyoCodeShainCode): array
    {
        $sql = <<<SQL
SELECT DISTINCT
  M_社員.企業CD
  , CASE WHEN M_社員.応援区分 = 1
    THEN ISNULL(M_従業員別応援先店舗.応援先店舗CD, M_店舗.店舗CD)
    ELSE M_社員.店舗CD
    END AS 店舗CD
FROM
  M_社員 AS M_社員 WITH(NOLOCK)
  LEFT JOIN M_店舗 AS M_店舗 WITH(NOLOCK)
    ON M_店舗.企業CD = M_社員.企業CD
  LEFT JOIN M_従業員別応援先店舗 AS M_従業員別応援先店舗 WITH(NOLOCK)
    ON M_従業員別応援先店舗.企業CD = M_社員.企業CD
    AND M_従業員別応援先店舗.社員CD = M_社員.社員CD
SQL;
        $parameterList = [];
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameterList[] = ':kigyoCodeShainCode_' . $idx;
        }
        $sql .= ' WHERE RIGHT(\'00000000\' + CONVERT(VARCHAR,M_社員.企業CD),8) + RIGHT(\'00000000\' + CONVERT(VARCHAR,M_社員.社員CD),8) IN (' . implode(',', $parameterList) . ')'
            . '   ORDER BY'
            . '       CASE WHEN M_社員.応援区分 = 1'
            . '       THEN ISNULL(M_従業員別応援先店舗.応援先店舗CD, M_店舗.店舗CD)'
            . '       ELSE M_社員.店舗CD END';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameter = ':kigyoCodeShainCode_' . $idx;
            $stmt->bindStrValue($parameter, $kigyoCodeShainCode[$idx]);
        }
        return $stmt->selectArrayData();
    }

    /**
     * [M_従業員別応援先店舗]の削除処理。
     *
     * @param array $kigyoCodeShainCode 企業CD社員CD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteOuenTenpo(array $kigyoCodeShainCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.M_従業員別応援先店舗
SQL;
        $parameterList = [];
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameterList[] = ':kigyoCodeShainCode_' . $idx;
        }
        $sql .= ' WHERE RIGHT(\'00000000\' + CONVERT(VARCHAR,企業CD),8) + RIGHT(\'00000000\' + CONVERT(VARCHAR,社員CD),8) IN (' . implode(',', $parameterList) . ')';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameter = ':kigyoCodeShainCode_' . $idx;
            $stmt->bindStrValue($parameter, $kigyoCodeShainCode[$idx]);
        }
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_従業員別応援先店舗]の登録処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $shainCode      社員CD
     * @param string $createDateTime 作成日時
     * @param array  $ouenTenpo      応援店舗データ
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertOuenTenpo(string $kigyoCode, string $shainCode, string $createDateTime, array $ouenTenpo): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_従業員別応援先店舗 (
企業CD
, 社員CD
, 応援先店舗CD
, 応援交通費
, 交通費支払元
, 単価UP設定
, 単価UP設定区分
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :shainCode
, :ouenSakiTenpoCode
, :ouenTrafficCost
, :trafficCostPaymentMoto
, :tankaUpSettings
, :tankaUpSettingsKubun
, :userId
, :createDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        $stmt->bindIntValue('ouenSakiTenpoCode', $ouenTenpo['応援先店舗CD']);
        $stmt->bindIntValue('ouenTrafficCost', $ouenTenpo['応援交通費']);
        $stmt->bindIntValue('trafficCostPaymentMoto', $ouenTenpo['交通費支払元']);
        $stmt->bindDecValue('tankaUpSettings', $ouenTenpo['単価UP設定']);
        $stmt->bindIntValue('tankaUpSettingsKubun', $ouenTenpo['単価UP設定区分']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_社員]の削除処理。
     *
     * @param array $kigyoCodeShainCode 企業CD社員CD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteShainMaster(array $kigyoCodeShainCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.M_社員
SQL;
        $parameterList = [];
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameterList[] = ':kigyoCodeShainCode_' . $idx;
        }
        $sql .= ' WHERE RIGHT(\'00000000\' + CONVERT(VARCHAR,企業CD),8) + RIGHT(\'00000000\' + CONVERT(VARCHAR,社員CD),8) IN (' . implode(',', $parameterList) . ')';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameter = ':kigyoCodeShainCode_' . $idx;
            $stmt->bindStrValue($parameter, $kigyoCodeShainCode[$idx]);
        }
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_勤怠申請承認設定]の削除処理。
     *
     * @param array $kigyoCodeShainCode 企業CD社員CD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteKintaiShinseiApprovalMaster(array $kigyoCodeShainCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.M_勤怠申請承認設定
SQL;
        $parameterList = [];
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameterList[] = ':kigyoCodeShainCode_' . $idx;
        }
        $sql .= ' WHERE RIGHT(\'00000000\' + CONVERT(VARCHAR,企業CD),8) + RIGHT(\'00000000\' + CONVERT(VARCHAR,社員CD),8) IN (' . implode(',', $parameterList) . ')';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameter = ':kigyoCodeShainCode_' . $idx;
            $stmt->bindStrValue($parameter, $kigyoCodeShainCode[$idx]);
        }
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_APPパスワード]の削除処理。
     *
     * @param array $kigyoCodeShainCode 企業CD社員CD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteAppPasswordMaster(array $kigyoCodeShainCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.M_APPパスワード
SQL;
        $parameterList = [];
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameterList[] = ':kigyoCodeShainCode_' . $idx;
        }
        $sql .= ' WHERE RIGHT(\'00000000\' + CONVERT(VARCHAR,企業CD),8) + RIGHT(\'00000000\' + CONVERT(VARCHAR,社員CD),8) IN (' . implode(',', $parameterList) . ')';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameter = ':kigyoCodeShainCode_' . $idx;
            $stmt->bindStrValue($parameter, $kigyoCodeShainCode[$idx]);
        }
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [Z_APPログオン情報]の削除処理。
     *
     * @param array $kigyoCodeShainCode 企業CD社員CD
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteZAppLogonInformation(array $kigyoCodeShainCode): int
    {
        //企業CDと社員CDを分割
        $keyInfo = [];
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $keyInfo[$idx] = [
                'kigyoCode' => floor($kigyoCodeShainCode[$idx] / 100000000),
                'shainCode' => $kigyoCodeShainCode[$idx] % 100000000,
            ];
        }

        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.Z_APPログオン情報
SQL;
        //WHERE句の生成
        $conditionList = [];
        $parameterInfoList = new ParameterInfoList();
        foreach ($keyInfo as $key => $info) {
            $conditionList[] = "(企業CD = :kigyoCode_{$key} AND 社員CD = :shainCode_{$key})";
            $parameterInfoList->addIntValue(":kigyoCode_{$key}", $info['kigyoCode']);
            $parameterInfoList->addIntValue(":shainCode_{$key}", $info['shainCode']);
        }
        $sql .= ' WHERE ' . implode(' OR ', $conditionList);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);

        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_従業員別月別所定時間所定日数設定]の削除処理。
     *
     * @param array $kigyoCodeShainCode 企業CD社員CD
     * @param array $yearList           対象年
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteShainFixedTimeSettings(array $kigyoCodeShainCode, array $yearList): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.M_従業員別月別所定時間所定日数設定
SQL;
        $parameterList = [];
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameterList[] = ':kigyoCodeShainCode_' . $idx;
        }
        $sql .= ' WHERE RIGHT(\'00000000\' + CONVERT(VARCHAR,企業CD),8) + RIGHT(\'00000000\' + CONVERT(VARCHAR,社員CD),8) IN (' . implode(',', $parameterList) . ')';

        if ($yearList) {
            $parameterList_year = [];
            for ($idx = 0; $idx < count($yearList); $idx++) {
                $parameterList_year[] = ':year_' . $idx;
            }
            $sql .= ' AND 年 IN (' . implode(',', $parameterList_year) . ')';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        for ($idx = 0; $idx < count($kigyoCodeShainCode); $idx++) {
            $parameter = ':kigyoCodeShainCode_' . $idx;
            $stmt->bindStrValue($parameter, $kigyoCodeShainCode[$idx]);
        }
        for ($idx = 0; $idx < count($yearList); $idx++) {
            $parameter = ':year_' . $idx;
            $stmt->bindStrValue($parameter, $yearList[$idx]);
        }
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_従業員別月別所定時間所定日数設定]の登録処理。
     *
     * @param array  $data
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertShainFixedTimeSettings(array $data, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_従業員別月別所定時間所定日数設定 (
企業CD
, 社員CD
, 年
, 年月
, 月所定時間
, 月所定日数
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :shainCode
, :year
, :nengetsu
, :fixedTime
, :fixedDayCount
, :userId
, :createDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $data['企業CD']);
        $stmt->bindIntValue('shainCode', $data['社員CD']);
        $stmt->bindStrValue('year', $data['年']);
        $stmt->bindStrValue('nengetsu', $data['年月']);
        $stmt->bindDecValue('fixedTime', $data['所定時間']);
        $stmt->bindIntValue('fixedDayCount', $data['所定日数']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [Z_従業員情報更新管理]の存在チェックを行う
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return bool レコード有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistShainInfoUpdateKanri(string $kigyoCode, string $tenpoCode): bool
    {
        $sql = <<<SQL
SELECT TOP 1
  店舗CD
FROM
  Z_従業員情報更新管理 AS Z_従業員情報更新管理 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [Z_従業員情報更新管理]の更新処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateShainInfoUpdateKanri(string $kigyoCode, string $tenpoCode, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE Z_従業員情報更新管理 SET
ﾕｰｻﾞID = :userId
, 更新日付 = :createDateTime
WHERE
  企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [Z_従業員情報更新管理]の登録処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertShainInfoUpdateKanri(string $kigyoCode, string $tenpoCode, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO Z_従業員情報更新管理 (
企業CD
, 店舗CD
, ﾕｰｻﾞID
, 更新日付
) VALUES (
:kigyoCode
, :tenpoCode
, :userId
, :createDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * CSVダウンロードに必要なワークおよびログテーブルを登録する。
     *
     * @param array  $insertData     登録データ
     * @param string $createDateTime 作成日時
     * @param array  $headerItemList CSVヘッダー項目名
     * @return string 処理ID
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDataForCsvDownload(array $insertData, string $createDateTime, array $headerItemList): string
    {
        //[Z_バッチ実行SQL][Z_バッチ実行SQLパラメータ]登録
        $this->logger->debug('Tmf610Dao->insertBatchSql：[Z_バッチ実行SQL][Z_バッチ実行SQLパラメータ]登録');

        //[MNT_従業員マスタ所定時間DL企業]の存在チェックを行う
        $existFixedDownloadKigyo = $this->selectExistFixedDownloadKigyo($insertData);
        if ($existFixedDownloadKigyo) {
            //・変数初期化処理
            $nendoList = [];
            $getsudoMonthList = [];
            $fixedHeaderItemNameList = [];
            //昨年度の取得（YYYY）
            $fixedYear = (int)date_create_immutable('today -1 year')->format('Y');

            //ダウンロード対象店舗取得
            $employeeSql = $this->createSqlTargetEmployeeInfo($insertData);
            $downloadTenpoArray = $this->selectTenpoCode($insertData, $employeeSql);

            //人件費累計開始日を取得
            $fixedMonth = $this->selectTotalCostStartDate($insertData, $downloadTenpoArray);

            //FC企業とザー企業の人件費累計開始日同一チェック
            if (count($fixedMonth) == 1) {
                $tmpDate = date_create_immutable($fixedYear . '/' . $fixedMonth[0] . '/01');
                for ($diffY = 0; $diffY < 3; $diffY++) {
                    //年度の取得
                    $nendoList[] = $fixedYear + $diffY;
                    for ($diffM = 0; $diffM < 12; $diffM++) {
                        if ($diffY == 0) {
                            //月度の月の取得
                            $getsudoMonthList[] = $tmpDate->modify("+ $diffM month")->format('n');
                        }
                        //項目名をセット
                        $headerItemList[] = $nendoList[$diffY] . '年度' . $getsudoMonthList[$diffM] . '月度_所定時間';
                        $headerItemList[] = $nendoList[$diffY] . '年度' . $getsudoMonthList[$diffM] . '月度_所定日数';
                        //SQL用に所定時間・日数の項目名を配列にする
                        $fixedHeaderItemNameList[] = $nendoList[$diffY] . '年度' . $getsudoMonthList[$diffM] . '月度_所定時間';
                        $fixedHeaderItemNameList[] = $nendoList[$diffY] . '年度' . $getsudoMonthList[$diffM] . '月度_所定日数';
                    }
                }
            } else {
                //FC企業とザー企業の人件費累計開始日が異なる場合
                $shoriId = 'fixedError';
                return $shoriId;
            }
        }

        $stmt = $this->getStmt_insertWorkByCriteria($headerItemList, $insertData, $createDateTime, $fixedHeaderItemNameList, $nendoList, $getsudoMonthList);
        $zBatchSqlDao = new ZBatchSqlDao($this->info);
        $shoriId = $zBatchSqlDao->insertBatchSql($this->programId, $stmt);

        //[L_CSVダウンロード管理F]登録
        $this->logger->debug('Tmf610Dao->insertCsvDownloadManagement：[L_CSVダウンロード管理F]登録');
        $this->insertCsvDownloadManagement($shoriId, $headerItemList, $createDateTime);

        return $shoriId;
    }

    /**
     * [L_CSVダウンロード管理F]の登録処理。
     *
     * @param string $shoriId        処理ID
     * @param array  $headerItem     ヘッダ項目
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCsvDownloadManagement(string $shoriId, array $headerItem, string $createDateTime): int
    {
        /** @noinspection SpellCheckingInspection 「jugyoin」の警告回避 */
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_CSVダウンロード管理F (
 処理ID
,企業CD
,ProgramId
,実行ユーザID
,処理ステータス
,処理ステータス名称
,ヘッダ項目
,ファイル名称
,保存先ファイルパス
,実行日時
) VALUES (
 :shoriId
,:kigyoCode
,:programId
,:userId
,0
,''
,:headerItem
,'jugyoin'
,''
,:createDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('programId', Tmf610Controller::PROGRAM_ID);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //SQL用に配列を文字列にする
        $headerItemList = implode(',', $headerItem);
        $stmt->bindStrValue('headerItem', $headerItemList);
        $stmt->bindStrValue('createDateTime', $createDateTime);

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [L_CSVダウンロード管理F]の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return array
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCsvDownloadManagement(string $shoriId): array
    {
        $sql = <<<SQL
SELECT
 処理ステータス
,ファイル名称
,保存先ファイルパス
,レコード件数
FROM L_CSVダウンロード管理F WITH (NOLOCK)
WHERE 処理ID = :shoriId
AND 企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectFirstRow();
    }

    /**
     * insertWorkByCriteria()用のステートメントを返却する。
     *
     * @param string $itemList               取得項目
     * @param array  $criteria               検索条件
     * @param string $createDateTime         作成日時
     * @param array  $fixedHeaderItemArray   所定時間・日数の項目名
     * @param array  $fixedNendoArray        年度
     * @param array  $fixedGetsudoMonthArray 月度の月
     * @return AspitStatementForBatch ステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmt_insertWorkByCriteria(array $itemList, array $criteria, string $createDateTime, array $fixedHeaderItemArray, array $fixedNendoArray, array $fixedGetsudoMonthArray): AspitStatementForBatch
    {
        //YYYY年度MM月度所定時間、YYYY年度MM月度所定日数の配列
        $fixedTimeAndDaysList = [];
        $tmpMax = count($fixedHeaderItemArray) / 2;
        for ($tmpIdx = 0; $tmpIdx < $tmpMax; $tmpIdx++) {
            $fixedTimeAndDaysList[] = [
                //YYYY年度MM月度所定時間
                'time' => $fixedHeaderItemArray[$tmpIdx * 2],
                //YYYY年度MM月度所定日数
                'days' => $fixedHeaderItemArray[$tmpIdx * 2 + 1],
            ];
        }
        //SQL用に配列を文字列にする
        $headerItemList = implode(',', $itemList);

        //SQL構築
        $sql = '';
        $sql .= ' SELECT ';
        $sql .= str_replace('社員CD', '表示用社員CD AS 社員CD', $headerItemList);
        if ($criteria['fcmode'] <> FcMode::FC_SEE) {
            $sql = str_replace('企業CD', 'M_社員.企業CD', $sql);
            $sql = str_replace('勤怠申請店舗承認フラグ', 'ISNULL( CONVERT( INT, 店舗承認フラグ), 0) AS 勤怠申請店舗承認フラグ', $sql);
        }
        //YYYY年度MM月度所定時間、YYYY年度MM月度所定日数の項目名に鍵括弧を付与
        for ($fixedHeaderItemCount = 0; $fixedHeaderItemCount < count($fixedHeaderItemArray); $fixedHeaderItemCount++) {
            $sql = str_replace($fixedHeaderItemArray[$fixedHeaderItemCount], '[' . $fixedHeaderItemArray[$fixedHeaderItemCount] . ']', $sql);
        }
        $sql .= ' FROM M_社員 WITH(NOLOCK)';
        if ($criteria['fcmode'] <> FcMode::FC_SEE) {
            $sql .= ' LEFT JOIN M_勤怠申請承認設定 WITH (NOLOCK)';
            $sql .= '    ON M_勤怠申請承認設定.企業CD = M_社員.企業CD ';
            $sql .= '   AND M_勤怠申請承認設定.社員CD = M_社員.社員CD ';
        }
        $sql .= ' INNER JOIN W_抽出条件_選択社員 WITH(NOLOCK)';
        $sql .= '    ON W_抽出条件_選択社員.作成日時 = :createDataTime ';
        $sql .= '   AND W_抽出条件_選択社員.AspitID = :aspitId ';
        $sql .= '   AND W_抽出条件_選択社員.選択企業CD = M_社員.企業CD ';
        $sql .= '   AND W_抽出条件_選択社員.選択社員CD = M_社員.社員CD ';
        //YYYY年度MM月度所定時間、YYYY年度MM月度所定日数にデータがある場合
        if ($fixedHeaderItemArray[0] <> "") {
            $sql .= ' LEFT JOIN (';
            $sql .= '     SELECT';
            $sql .= '       TBL_従業員別所定時間所定日数設定.企業CD';
            $sql .= '       , TBL_従業員別所定時間所定日数設定.社員CD';
            for ($fixedHeaderItemCount = 0; $fixedHeaderItemCount < count($fixedHeaderItemArray); $fixedHeaderItemCount++) {
                $sql .= '       , string_agg(TBL_従業員別所定時間所定日数設定.[' . $fixedHeaderItemArray[$fixedHeaderItemCount] . '], :comma' . $fixedHeaderItemCount . ') AS [' . $fixedHeaderItemArray[$fixedHeaderItemCount] . ']';
            }
            $sql .= '     FROM M_社員 WITH (NOLOCK)';
            $sql .= '     LEFT JOIN (';
            $sql .= '         SELECT';
            $sql .= '           TBL_従業員別所定時間設定.企業CD';
            $sql .= '           , TBL_従業員別所定時間設定.社員CD';
            foreach ($fixedTimeAndDaysList as $fixedTimeAndDays) {
                $sql .= '           , TBL_従業員別所定時間設定.[' . $fixedTimeAndDays['time'] . ']';
                $sql .= '           , CASE';
                $sql .= '             WHEN TBL_従業員別所定時間設定.[' . $fixedTimeAndDays['time'] . '] IS NULL';
                $sql .= '             THEN NULL';
                $sql .= '             ELSE TBL_従業員別所定時間設定.月所定日数';
                $sql .= '             END AS [' . $fixedTimeAndDays['days'] . ']';
            }
            $sql .= '         FROM (';
            $sql .= '             SELECT';
            $sql .= '               企業CD';
            $sql .= '               , 社員CD';
            $diffIdx = 0;
            foreach ($fixedTimeAndDaysList as $fixedTimeAndDays) {
                $sql .= '               , CASE';
                $sql .= '                 WHEN M_従業員別月別所定時間所定日数設定.年月 = :fixedDate' . $diffIdx;
                $sql .= '                   THEN M_従業員別月別所定時間所定日数設定.月所定時間';
                $sql .= '                 END AS [' . $fixedTimeAndDays['time'] . ']';
                ++$diffIdx;
            }
            $sql .= '               , M_従業員別月別所定時間所定日数設定.月所定日数';
            $sql .= '             FROM';
            $sql .= '               M_従業員別月別所定時間所定日数設定 WITH (NOLOCK)';
            $sql .= '             GROUP BY';
            $sql .= '               M_従業員別月別所定時間所定日数設定.企業CD';
            $sql .= '               , M_従業員別月別所定時間所定日数設定.社員CD';
            $sql .= '               , M_従業員別月別所定時間所定日数設定.年月';
            $sql .= '               , M_従業員別月別所定時間所定日数設定.月所定時間';
            $sql .= '               , M_従業員別月別所定時間所定日数設定.月所定日数';
            $sql .= '         ) AS TBL_従業員別所定時間設定';
            $sql .= '     ) TBL_従業員別所定時間所定日数設定';
            $sql .= '     ON M_社員.企業CD = TBL_従業員別所定時間所定日数設定.企業CD ';
            $sql .= '     AND M_社員.社員CD = TBL_従業員別所定時間所定日数設定.社員CD ';
            $sql .= '     GROUP BY';
            $sql .= '       TBL_従業員別所定時間所定日数設定.企業CD';
            $sql .= '       ,TBL_従業員別所定時間所定日数設定.社員CD';
            $sql .= ' ) AS TBL_社員_所定設定';
            $sql .= ' ON TBL_社員_所定設定.企業CD= M_社員.企業CD';
            $sql .= ' AND TBL_社員_所定設定.社員CD= M_社員.社員CD';
        }

        //プリペアドステートメント

        $stmt = $this->prepareForBatch($sql);
        $stmt->bindStrValue('createDataTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        if ($fixedHeaderItemArray[0] <> "") {
            //「年度/月度」
            $diffIdx = 0;
            for ($nendoCount = 0; $nendoCount < count($fixedNendoArray); $nendoCount++) {
                for ($getsudoMonthCount = 0; $getsudoMonthCount < count($fixedGetsudoMonthArray); $getsudoMonthCount++) {
                    $stmt->bindStrValue('fixedDate' . $diffIdx, $fixedNendoArray[$nendoCount] . '/' . str_pad(strval($fixedGetsudoMonthArray[$getsudoMonthCount]), 2, '0', STR_PAD_LEFT));
                    ++$diffIdx;
                }
            }
            //カンマ
            for ($fixedHeaderItemCount = 0; $fixedHeaderItemCount < count($fixedHeaderItemArray); $fixedHeaderItemCount++) {
                $stmt->bindStrValue('comma' . $fixedHeaderItemCount, ',');
            }
        }
        return $stmt;
    }
}
