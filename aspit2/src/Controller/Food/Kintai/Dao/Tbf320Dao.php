<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;


/**
 * 「違算人件費チェック／再計算」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 * @version  Rev 20.6.30  No.167 【保守】勤怠一覧表で人件費が表示されない（月給）(help-5716) by 松尾
 * @version  Rev 21.7.19  No222_勤怠データ再計算における人件費処理の改修 by 倉元
 * @version  Rev 24.7.4   V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 吉村
 */
class Tbf320Dao extends BaseKintaiDao
{
    //region 定数
    //検索条件：表示順
    /** @var string 表示順：店舗、部署、従業員 */
    const DISPLAY_ORDER_TENPO_BUSHO_SHAIN = '1';
    /** @var string 表示順：従業員 */
    const DISPLAY_ORDER_SHAIN = '2';

    //検索条件：従業員区分
    /** @var string 従業員区分：社員 */
    const SHAIN_KUBUN_SHAIN = '1';
    /** @var string 従業員区分：PA */
    const SHAIN_KUBUN_PA = '2';
    /** @var string 従業員区分：全員 */
    const SHAIN_KUBUN_ALL = '3';

    //[L_違算人件費再計算2018].[処理ｽﾃｰﾀｽ]
    /** @var string 処理ｽﾃｰﾀｽ：未処理 */
    const SHORI_STATUS_NONE = '0';
    /** @var string 処理ｽﾃｰﾀｽ：処理中 */
    const SHORI_STATUS_PROCESSING = '1';
    /** @var string 処理ｽﾃｰﾀｽ：正常終了 */
    const SHORI_STATUS_SUCCESS = '2';
    /** @var string 処理ｽﾃｰﾀｽ：処理対象無し */
    const SHORI_STATUS_DATA_NONE = '3';
    /** @var string 処理ｽﾃｰﾀｽ：エラーデータあり */
    const SHORI_STATUS_DATA_ERROR = '8';
    /** @var string 処理ｽﾃｰﾀｽ：異常終了 */
    const SHORI_STATUS_ERROR = '9';

    //違算区分
    /** @var string 違算区分：所属 */
    const ISAN_KUBUN_BELONGING = '1';
    /** @var string 違算区分：人件費 */
    const ISAN_KUBUN_PERSONAL_COST = '2';
    /** @var string 違算区分：交通費 */
    const ISAN_KUBUN_TRAFFIC_COST = '3';

    //再計算処理モード
    /** @var string 再計算処理モード：人件費のみ再計算 */
    const RECALCULATE_MODE_PERSONAL_COST = '1';
    /** @var string 再計算処理モード：交通費のみ再計算 */
    const RECALCULATE_MODE_TRAFFIC_COST = '2';
    /** @var string 再計算処理モード：全て再計算 */
    const RECALCULATE_MODE_ALL = '9';

    //[M_企業修正].[ＦＣ店舗設定]
    /** @var string ＦＣ店舗設定：チェック無し */
    const FC_TENPO_SETTING_CHECK_NONE = '0';
    /** @var string ＦＣ店舗設定：チェック有り */
    const FC_TENPO_SETTING_CHECK = '1';
    //endregion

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
     * FCオーナー企業CDリスト取得処理。
     *
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectFcOwnerKigyoCodeList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  M_企業修正.企業CD
  , M_企業修正.ＦＣ店舗設定
FROM M_企業修正 WITH (NOLOCK)
  LEFT JOIN M_店舗 WITH (NOLOCK)
    ON M_企業修正.企業CD = M_店舗.FCｵｰﾅｰ企業CD
WHERE
  M_店舗.企業CD = :kigyoCode
  AND M_店舗.FCｵｰﾅｰ企業CD <> 0
ORDER BY
  M_企業修正.ＦＣ店舗設定 DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_店舗].[FCｵｰﾅｰ企業CD]取得処理。
     *
     * @return string [M_店舗].[FCｵｰﾅｰ企業CD]
     * @throws AspitNoRecordException レコードなし時。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectFcOwnerKigyoCode(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  FCｵｰﾅｰ企業CD
FROM M_店舗 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [M_企業修正].[ＦＣ店舗設定]取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @return string [M_企業修正].[ＦＣ店舗設定]
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectFcTenpoSetting(string $kigyoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  ＦＣ店舗設定
FROM M_企業修正 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * 明細データ取得処理。
     *
     * @param PagingItem $pagingData     ページネーション用。
     * @param string     $createDateTime 作成日時
     * @return PagingItem
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectMeisaiData(PagingItem $pagingData, string $createDateTime): PagingItem
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  社員CD
  , 表示用社員CD
  , CASE WHEN 社員区分 = 0 THEN '社員' WHEN 社員区分 = 1 THEN 'ﾊﾟｰﾄ' ELSE 'ｱﾙﾊﾞｲﾄ' END 社員区分
  , 氏名
  , 店舗CD
  , 店舗名称
  , 部署CD
  , 部署名称
  , CASE WHEN マスタ変更有無フラグ_勤怠基本 = 1 THEN '○' ELSE '' END AS マスタ変更有無フラグ_勤怠基本
  , CASE WHEN マスタ変更有無フラグ_従業員 = 1 THEN '○' ELSE '' END AS マスタ変更有無フラグ_従業員
  , CASE WHEN 違算有無フラグ_所属 = 1 THEN '○' ELSE '' END AS 違算有無フラグ_所属
  , CASE WHEN 違算有無フラグ_人件費 = 1 THEN '○' ELSE '' END AS 違算有無フラグ_人件費
  , CASE WHEN 違算有無フラグ_交通費 = 1 THEN '○' ELSE '' END AS 違算有無フラグ_交通費
  , 再計算最終実行日時
  , 選択フラグ
  , 表示順
  , 企業CD
  , FCｵｰﾅｰ企業CD
  , 企業名称
  , 時間まるめ再計算ﾌﾗｸﾞ
FROM WB_違算人件費再計算対象 WITH (NOLOCK)
WHERE
  AspitID = :aspitId
  AND 作成日時 = :createDateTime
ORDER BY
  表示順
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //ページ制御取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * 表示ページ以外の明細選択チェック件数取得処理。
     *
     * @param array  $displayOrderList 表示順リスト
     * @param string $createDateTime   作成日時
     * @return int 件数
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectMeisaiCheckCount(array $displayOrderList, string $createDateTime): int
    {
        $sql = <<<SQL
SELECT
  COUNT(*)
FROM WB_違算人件費再計算対象 WITH (NOLOCK)
WHERE
  AspitID = :aspitId
  AND 作成日時 = :createDateTime
  AND 選択フラグ = 1
SQL;
        $parameterList = [];
        for ($idx = 0; $idx < count($displayOrderList); $idx++) {
            $parameterList[] = ':displayOrder_' . $idx;
        }
        $sql .= ' AND 表示順 NOT IN (' . implode(',', $parameterList) . ')';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        for ($idx = 0; $idx < count($displayOrderList); $idx++) {
            $parameter = ':displayOrder_' . $idx;
            $stmt->bindStrValue($parameter, $displayOrderList[$idx]);
        }
        //数値型単一項目取得
        return $stmt->selectCaluculateFirst();
    }

    /**
     * [WB_違算人件費再計算対象]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkRecalculateTarget(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM dbo.WB_違算人件費再計算対象
WHERE
  dbo.WB_違算人件費再計算対象.AspitID = :aspitId
  AND dbo.WB_違算人件費再計算対象.作成日時 = :createDateTime
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WB_違算人件費再計算対象]の登録処理。
     *
     * @param array $criteria 検索条件
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertWorkRecalculateTarget(array $criteria): int
    {
        //SQL構築
        $sql = ' INSERT INTO';
        $sql .= ' WB_違算人件費再計算対象';
        $sql .= ' (';
        $sql .= ' AspitID';
        $sql .= ' , 作成日時';
        $sql .= ' , 表示順';
        $sql .= ' , 対象月度';
        $sql .= ' , 対象期間_開始';
        $sql .= ' , 対象期間_終了';
        $sql .= ' , 企業CD';
        $sql .= ' , 企業名称';
        $sql .= ' , 社員CD';
        $sql .= ' , 表示用社員CD';
        $sql .= ' , 社員区分';
        $sql .= ' , 氏名';
        $sql .= ' , 店舗CD';
        $sql .= ' , 店舗名称';
        $sql .= ' , 部署CD';
        $sql .= ' , 部署名称';
        $sql .= ' , FCｵｰﾅｰ企業CD';
        $sql .= ' , マスタ変更有無フラグ_勤怠基本';
        $sql .= ' , マスタ変更有無フラグ_従業員';
        $sql .= ' , 違算有無フラグ_人件費';
        $sql .= ' , 違算有無フラグ_交通費';
        $sql .= ' , 違算有無フラグ_所属';
        $sql .= ' , 再計算最終実行日時';
        $sql .= ' , 選択フラグ';
        $sql .= ' , 時間まるめ再計算ﾌﾗｸﾞ';
        $sql .= ' )';
        $sql .= ' SELECT';
        $sql .= ' :aspitId AspitID';
        $sql .= ' , :createDateTime 作成日時';
        if ($criteria['displayOrder'] === self::DISPLAY_ORDER_TENPO_BUSHO_SHAIN) {
            //表示順：店舗、部署、従業員
            $sql .= ' , ROW_NUMBER() OVER (ORDER BY';
            $sql .= '    CASE WHEN M_社員.新店舗開始日 <= :getsudoDateFrom_1 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END';
            $sql .= '    , CASE WHEN [M_社員].[新店舗開始日] <= :getsudoDateFrom_2 THEN M_社員.新部署CD ELSE M_社員.部署CD END';
            $sql .= '    , M_社員.表示用社員CD) AS 表示順';
        } else {
            //表示順：従業員
            $sql .= ' , ROW_NUMBER() OVER (ORDER BY M_社員.表示用社員CD) AS 表示順';
        }
        $sql .= ' , B_勤怠実績再計算対象.対象月度';
        $sql .= ' , :getsudoDateFrom_3 対象期間_開始';
        $sql .= ' , :getsudoDateTo 対象期間_終了';
        $sql .= ' , B_勤怠実績再計算対象.企業CD';
        $sql .= ' , M_企業.企業名称';
        $sql .= ' , B_勤怠実績再計算対象.社員CD';
        $sql .= ' , M_社員.表示用社員CD';
        $sql .= ' , M_社員.社員区分';
        $sql .= ' , M_社員.氏名';
        $sql .= ' , CASE WHEN M_社員.新店舗開始日 <= :getsudoDateFrom_4 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END AS 店舗CD';
        $sql .= ' , M_店舗.店舗名称';
        $sql .= ' , CASE WHEN M_社員.新店舗開始日 <= :getsudoDateFrom_5 THEN M_社員.新部署CD ELSE M_社員.部署CD END AS 部署CD';
        $sql .= ' , M_部署.部署名称';
        $sql .= ' , M_店舗.FCｵｰﾅｰ企業CD';
        $sql .= ' , CASE WHEN MAX(入力元区分 % 10) >= 1 THEN 1 ELSE 0 END AS マスタ変更有無フラグ_勤怠基本';
        $sql .= ' , CASE WHEN MAX(入力元区分 / 10) >= 1 THEN 1 ELSE 0 END AS マスタ変更有無フラグ_従業員';
        $sql .= ' , CASE WHEN MAX(再計算対象区分 % 10) >= 1 THEN 1 ELSE 0 END AS 違算有無フラグ_人件費';
        $sql .= ' , CASE WHEN MAX(再計算対象区分 / 10 % 10) >= 1 THEN 1 ELSE 0 END AS 違算有無フラグ_交通費';
        $sql .= ' , CASE WHEN MAX(再計算対象区分 / 100) >= 1 THEN 1 ELSE 0 END AS 違算有無フラグ_所属';
        $sql .= ' , ISNULL(MAX(再計算実施日時), \'\') AS 再計算最終実行日時';
        $sql .= ' , 1 AS 選択フラグ';
        $sql .= ' , TMP_勤怠実績再計算対象.時間まるめ再計算ﾌﾗｸﾞ';
        $sql .= ' FROM B_勤怠実績再計算対象 WITH (NOLOCK)';
        $sql .= '   INNER JOIN M_企業 WITH (NOLOCK)';
        $sql .= '     ON B_勤怠実績再計算対象.企業CD = M_企業.企業CD';
        $sql .= '   INNER JOIN M_社員 WITH (NOLOCK)';
        $sql .= '     ON B_勤怠実績再計算対象.企業CD = M_社員.企業CD';
        $sql .= '     AND B_勤怠実績再計算対象.社員CD = M_社員.社員CD';
        $sql .= '   LEFT JOIN M_店舗 WITH (NOLOCK)';
        $sql .= '     ON B_勤怠実績再計算対象.企業CD = M_店舗.企業CD';
        $sql .= '     AND CASE WHEN M_社員.新店舗開始日 <= :getsudoDateFrom_6 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END = M_店舗.店舗CD';
        $sql .= '   LEFT JOIN M_部署 WITH (NOLOCK)';
        $sql .= '     ON B_勤怠実績再計算対象.企業CD = M_部署.企業CD';
        $sql .= '     AND CASE WHEN M_社員.新店舗開始日 <= :getsudoDateFrom_7 THEN M_社員.新部署CD ELSE M_社員.部署CD END = M_部署.部署CD';
        $sql .= '   LEFT JOIN B_勤怠実績締F WK_勤怠締F_企業 WITH (NOLOCK)';
        $sql .= '     ON B_勤怠実績再計算対象.企業CD = WK_勤怠締F_企業.企業CD';
        $sql .= '     AND WK_勤怠締F_企業.店舗CD = 0';
        $sql .= '   LEFT JOIN B_勤怠実績締F WK_勤怠締F_店舗 WITH (NOLOCK)';
        $sql .= '     ON B_勤怠実績再計算対象.企業CD = WK_勤怠締F_店舗.企業CD';
        $sql .= '     AND CASE WHEN M_社員.新店舗開始日 <= :getsudoDateFrom_8 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END = WK_勤怠締F_店舗.店舗CD';
        $sql .= '   LEFT JOIN L_違算人件費再計算2018 WITH (NOLOCK)';
        $sql .= '     ON B_勤怠実績再計算対象.企業CD = L_違算人件費再計算2018.対象企業CD';
        $sql .= '     AND B_勤怠実績再計算対象.対象月度 = L_違算人件費再計算2018.対象月度';
        $sql .= '   LEFT JOIN L_違算人件費再計算_社員2018 WITH (NOLOCK)';
        $sql .= '     ON L_違算人件費再計算2018.ID = L_違算人件費再計算_社員2018.ID';
        $sql .= '     AND B_勤怠実績再計算対象.社員CD = L_違算人件費再計算_社員2018.対象社員CD';
        $sql .= '     AND L_違算人件費再計算_社員2018.社員別処理ｽﾃｰﾀｽ IN (' . self::SHORI_STATUS_SUCCESS . ', ' . self::SHORI_STATUS_DATA_NONE . ')';
        $sql .= '   INNER JOIN (' . $this->getSelectedTenpoSubQuery($criteria['fcMode'], TenpoKubun::ALL, $criteria['baseDate'], 'prefix') . ') AS WK_店舗';
        $sql .= '     ON WK_店舗.企業CD = M_店舗.企業CD';
        $sql .= '     AND WK_店舗.店舗CD = M_店舗.店舗CD';
        $sql .= '   LEFT JOIN (';
        $sql .= '     SELECT';
        $sql .= '       MAX(時間まるめ再計算ﾌﾗｸﾞ) 時間まるめ再計算ﾌﾗｸﾞ';
        $sql .= '       , 企業CD';
        $sql .= '       , 対象月度';
        $sql .= '     FROM B_勤怠実績再計算対象 WITH (NOLOCK)';
        $sql .= '     GROUP BY';
        $sql .= '       企業CD';
        $sql .= '       , 対象月度';
        $sql .= '   ) TMP_勤怠実績再計算対象';
        $sql .= '     ON B_勤怠実績再計算対象.企業CD = TMP_勤怠実績再計算対象.企業CD';
        $sql .= '     AND B_勤怠実績再計算対象.対象月度 = TMP_勤怠実績再計算対象.対象月度';
        $sql .= ' WHERE B_勤怠実績再計算対象.企業CD = :kigyoCode_1';
        if ($criteria['fcMode'] === FcMode::NORMAL) {
            if ($this->getAspitSession()->workUserType() !== UserType::TENPO && $criteria['kigyo'] !== '') {
                if ($criteria['kigyo'] !== $this->getAspitSession()->workComCode()) {
                    $sql .= ' AND M_店舗.FCｵｰﾅｰ企業CD = :kigyoCode_2';
                } else {
                    $sql .= ' AND M_店舗.FCｵｰﾅｰ企業CD = 0';
                }
            }
        }
        $sql .= ' AND B_勤怠実績再計算対象.対象月度 = :getsudo';
        $sql .= ' AND B_勤怠実績再計算対象.対象月度 > CASE WHEN M_社員.社員区分 = 0 THEN ISNULL(WK_勤怠締F_店舗.締年月度, ISNULL(WK_勤怠締F_企業.締年月度, \'\')) ELSE ISNULL(WK_勤怠締F_店舗.締年月度PA, ISNULL(WK_勤怠締F_企業.締年月度PA, \'\')) END';
        if ($criteria['employeeCode'] === '') {
            if (count($criteria['busho']) === 1) {
                if ($criteria['busho'][0] !== '0') {
                    $sql .= ' AND M_部署.部署CD IN (:bushoCode)';
                }
            } else {
                $parameterList = [];
                for ($idx = 0; $idx < count($criteria['busho']); $idx++) {
                    $parameterList[] = ':bushoCode_' . $idx;
                }
                $sql .= ' AND M_部署.部署CD IN (' . implode(',', $parameterList) . ')';
            }
            switch ($criteria['shainKubun']) {
                case self::SHAIN_KUBUN_SHAIN:
                    $sql .= ' AND M_社員.社員区分 = 0';
                    break;
                case self::SHAIN_KUBUN_PA:
                    $sql .= ' AND M_社員.社員区分 IN(1, 2)';
                    break;
            }
        } else {
            $sql .= ' AND M_社員.表示用社員CD = :shainCode';
        }
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオン
            $sql .= ' AND M_店舗.店舗CD = :tenpoCode';
        } else {
            $keys = array_keys($criteria['tenpo'], '0', true);
            if (count($keys) === 0) {
                //選択店舗
                $parameterList = [];
                for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                    $parameterList[] = ':tenpoCode_' . $idx;
                }
                $sql .= ' AND RIGHT(\'00000000\' + CONVERT(VARCHAR,M_店舗.企業CD),8) + RIGHT(\'0000\' + CONVERT(VARCHAR,M_店舗.店舗CD),4) IN (' . implode(',', $parameterList) . ')';
            }
        }
        $sql .= ' GROUP BY';
        $sql .= '   B_勤怠実績再計算対象.企業CD';
        $sql .= '   , B_勤怠実績再計算対象.社員CD';
        $sql .= '   , M_社員.表示用社員CD';
        $sql .= '   , B_勤怠実績再計算対象.対象月度';
        $sql .= '   , M_企業.企業名称';
        $sql .= '   , M_社員.社員区分';
        $sql .= '   , M_社員.氏名';
        $sql .= '   , M_社員.新店舗開始日';
        $sql .= '   , M_社員.新店舗CD';
        $sql .= '   , M_社員.店舗CD';
        $sql .= '   , M_社員.部署CD';
        $sql .= '   , M_社員.新部署CD';
        $sql .= '   , M_店舗.店舗名称';
        $sql .= '   , M_部署.部署名称';
        $sql .= '   , M_店舗.FCｵｰﾅｰ企業CD';
        $sql .= '   , TMP_勤怠実績再計算対象.時間まるめ再計算ﾌﾗｸﾞ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcMode'], TenpoKubun::ALL, $criteria['baseDate'], 'prefix');
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        if ($criteria['displayOrder'] === self::DISPLAY_ORDER_TENPO_BUSHO_SHAIN) {
            //表示順：店舗、部署、従業員
            $stmt->bindStrValue('getsudoDateFrom_1', $criteria['getsudoDate']['from']);
            $stmt->bindStrValue('getsudoDateFrom_2', $criteria['getsudoDate']['from']);
        }
        $stmt->bindStrValue('getsudoDateFrom_3', $criteria['getsudoDate']['from']);
        $stmt->bindStrValue('getsudoDateFrom_4', $criteria['getsudoDate']['from']);
        $stmt->bindStrValue('getsudoDateFrom_5', $criteria['getsudoDate']['from']);
        $stmt->bindStrValue('getsudoDateFrom_6', $criteria['getsudoDate']['from']);
        $stmt->bindStrValue('getsudoDateFrom_7', $criteria['getsudoDate']['from']);
        $stmt->bindStrValue('getsudoDateFrom_8', $criteria['getsudoDate']['from']);
        $stmt->bindStrValue('getsudoDateTo', $criteria['getsudoDate']['to']);
        if ($criteria['fcMode'] === FcMode::NORMAL) {
            $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
            if ($this->getAspitSession()->workUserType() !== UserType::TENPO && $criteria['kigyo'] !== '') {
                if ($criteria['kigyo'] !== $this->getAspitSession()->workComCode()) {
                    $stmt->bindIntValue('kigyoCode_2', $criteria['kigyo']);
                }
            }
        } else {
            $stmt->bindIntValue('kigyoCode_1', $criteria['kigyo']);
        }
        $stmt->bindStrValue('getsudo', $criteria['targetGetsudo']);
        if ($criteria['employeeCode'] === '') {
            if (count($criteria['busho']) === 1) {
                if ($criteria['busho'][0] !== '0') {
                    $stmt->bindIntValue('bushoCode', substr($criteria['busho'][0], -4));
                }
            } else {
                for ($idx = 0; $idx < count($criteria['busho']); $idx++) {
                    $parameter = ':bushoCode_' . $idx;
                    $stmt->bindIntValue($parameter, substr($criteria['busho'][$idx], -4));
                }
            }
        } else {
            $stmt->bindIntValue('shainCode', $criteria['employeeCode']);
        }
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオン
            $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        } else {
            $keys = array_keys($criteria['tenpo'], '0', true);
            if (count($keys) === 0) {
                //選択店舗
                for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                    $parameter = ':tenpoCode_' . $idx;
                    $stmt->bindStrValue($parameter, $criteria['tenpo'][$idx]);
                }
            }
        }
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WB_違算人件費再計算対象]の更新処理。
     *
     * @param string $selectFlag     選択フラグ
     * @param string $displayOrder   表示順
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function updateWorkRecalculateTarget(string $selectFlag, string $displayOrder, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WB_違算人件費再計算対象
SET
  選択フラグ = :selectFlag
WHERE
  AspitID = :aspitId
  AND 作成日時 = :createDateTime
  AND 表示順 = :displayOrder
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('selectFlag', $selectFlag);
        $stmt->bindIntValue('displayOrder', $displayOrder);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_社員]取得処理。
     *
     * @param array $criteria             取得条件
     * @param bool  $isSelectShainDataNew (true:新データを取得する[M_社員], false:旧データを取得する[M_履歴_社員])
     * @param bool  $isSelectDetailData   (true:詳細を取得する, false:詳細を取得しない)
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectShainMaster(array $criteria, bool $isSelectShainDataNew, bool $isSelectDetailData): array
    {
        //SQL構築
        $sql = 'SELECT';
        if (!$isSelectShainDataNew && !$isSelectDetailData) {
            $sql .= ' TOP 1';
        }
        $sql .= " WK_店舗.店舗CD";
        $sql .= " , WK_部署.部署CD";
        $sql .= " , CASE WHEN 新店舗開始日 = '9999/99/99' THEN '' ELSE 新店舗開始日 END 新店舗開始日";
        $sql .= " , 新店舗CD";
        $sql .= " , 新部署CD";
        $sql .= " , CASE WHEN 給与区分 = 0 THEN '月給' WHEN 給与区分 = 1 THEN '日給' ELSE '時給' END 給与区分";
        $sql .= " , CASE WHEN 給与区分 = 2 THEN STR(基本単価) ELSE '' END 基本単価";
        $sql .= " , CASE WHEN 給与区分 = 2 THEN STR(単価1) ELSE '' END 単価1";
        $sql .= " , CASE WHEN 給与区分 = 2 THEN STR(単価2) ELSE '' END 単価2";
        $sql .= " , CASE WHEN 給与区分 = 2 THEN STR(単価3) ELSE '' END 単価3";
        $sql .= " , CASE WHEN 給与区分 = 2 THEN STR(単価4) ELSE '' END 単価4";
        $sql .= " , CASE WHEN 給与区分 = 2 THEN CASE WHEN 単価UP適用区分 = 0 THEN '基本設定に準拠' WHEN 単価UP適用区分 = 1 THEN '単価UP適用' ELSE '単価UP適用しない' END ELSE '' END 単価UP適用区分";
        $sql .= " , CASE WHEN 給与区分 = 1 THEN STR(日給) ELSE '' END 日給";
        $sql .= " , CASE WHEN 給与区分 = 0 THEN STR(月給) ELSE '' END 月給";
        $sql .= " , CASE WHEN 新単価開始日 = '9999/99/99' THEN '' ELSE 新単価開始日 END 新単価開始日";
        $sql .= " , CASE WHEN 給与区分 = 2 AND 新単価開始日 <> '9999/99/99' THEN STR(新基本単価) ELSE '' END 新基本単価";
        $sql .= " , CASE WHEN 給与区分 = 2 AND 新単価開始日 <> '9999/99/99' THEN STR(新単価1) ELSE '' END 新単価1";
        $sql .= " , CASE WHEN 給与区分 = 2 AND 新単価開始日 <> '9999/99/99' THEN STR(新単価2) ELSE '' END 新単価2";
        $sql .= " , CASE WHEN 給与区分 = 2 AND 新単価開始日 <> '9999/99/99' THEN STR(新単価3) ELSE '' END 新単価3";
        $sql .= " , CASE WHEN 給与区分 = 2 AND 新単価開始日 <> '9999/99/99' THEN STR(新単価4) ELSE '' END 新単価4";
        $sql .= " , CASE WHEN 給与区分 = 2 AND 新単価開始日 <> '9999/99/99' THEN CASE WHEN 新単価UP適用区分 = 0 THEN '基本設定に準拠' WHEN 新単価UP適用区分 = 1 THEN '単価UP適用' ELSE '単価UP適用しない' END ELSE '' END 新単価UP適用区分";
        $sql .= " , CASE WHEN 給与区分 = 1 AND 新単価開始日 <> '9999/99/99' THEN STR(新日給) ELSE '' END 新日給";
        $sql .= " , CASE WHEN 給与区分 = 0 AND 新単価開始日 <> '9999/99/99' THEN STR(新月給) ELSE '' END 新月給";
        $sql .= " , CASE WHEN 交通費区分 = 0 THEN '月単位' WHEN 交通費区分 = 1 THEN '日単位' ELSE '日単位（上限有り）' END 交通費区分";
        $sql .= " , CASE WHEN 交通費区分 = 2 AND 交通費上限 <> 0 THEN STR(交通費上限) ELSE '' END 交通費上限";
        $sql .= " , CASE WHEN 交通費適用区分 = 1 THEN STR(交通費) ELSE '' END AS 交通費";
        $sql .= " , CASE WHEN 新交通費開始日 = '9999/99/99' OR 交通費適用区分 = 2 THEN '' ELSE 新交通費開始日 END 新交通費開始日";
        $sql .= " , CASE WHEN 新交通費開始日 <> '9999/99/99' AND 交通費適用区分 = 1 THEN STR(新交通費) ELSE '' END 新交通費";
        $sql .= " , WK_社員.更新日付";
        $sql .= " , WK_店舗.店舗名称 AS 店舗名称";
        $sql .= " , WK_部署.部署名称 AS 部署名称";
        $sql .= " , ISNULL(WK_新店舗.店舗名称, '') AS 新店舗名称";
        $sql .= " , ISNULL(WK_新部署.部署名称, '') AS 新部署名称";
        $sql .= " , CASE WHEN 社員区分 = 0 THEN '社員' WHEN 社員区分 = 1 THEN 'パート' ELSE 'アルバイト' END 社員区分";
        $sql .= " , CASE 研修単価区分 WHEN 1 THEN '使用しない' WHEN 2 THEN '使用する（時給）' WHEN 3 THEN '使用する（日給）' END AS 研修単価区分";
        $sql .= " , CASE 研修単価区分 WHEN 1 THEN '' WHEN 3 THEN '' ELSE STR(研修時給) END AS 研修時給";
        $sql .= " , CASE 研修単価区分 WHEN 1 THEN '' WHEN 2 THEN '' ELSE STR(研修日給) END AS 研修日給";
        $sql .= " , CASE WHEN 交通費適用区分 = 1 THEN '交通費' ELSE 'マイカー通勤' END AS 交通費適用区分";
        $sql .= " , CASE WHEN 交通費適用区分 = 1 THEN '' ELSE STR(通勤距離, 5, 1) END AS 通勤距離";
        $sql .= " , CASE WHEN 研修者区分 = 0 THEN '研修者でない' ELSE '研修者である' END AS 研修者区分";
        $sql .= " , CASE WHEN 研修期間設定区分 = 0 THEN '勤怠基本マスタに準拠' ELSE '個人設定' END AS 研修期間設定区分";
        $sql .= " , CASE 研修期間区分 WHEN 0 THEN '在籍期間' WHEN 1 THEN '勤務日数' ELSE '勤務時間' END AS 研修期間区分";
        $sql .= " , CASE WHEN 研修在籍期間月日区分 = 0 THEN '月' ELSE '日' END AS 研修在籍期間月日区分";
        $sql .= " , 研修期間";
        if ($isSelectShainDataNew) {
            //新データ
            $sql .= ' FROM M_社員 WK_社員 WITH (NOLOCK)';
        } else {
            //旧データ
            $sql .= ' FROM M_履歴_社員 WK_社員 WITH (NOLOCK)';
        }
        $sql .= '   LEFT JOIN M_店舗 WK_店舗 WITH (NOLOCK)';
        $sql .= '     ON WK_社員.企業CD = WK_店舗.企業CD';
        $sql .= '     AND WK_社員.店舗CD = WK_店舗.店舗CD';
        $sql .= '   LEFT JOIN M_店舗 WK_新店舗 WITH (NOLOCK)';
        $sql .= '     ON WK_社員.企業CD = WK_新店舗.企業CD';
        $sql .= '     AND WK_社員.新店舗CD = WK_新店舗.店舗CD';
        $sql .= '   LEFT JOIN M_部署 WK_部署 WITH (NOLOCK)';
        $sql .= '     ON WK_社員.企業CD = WK_部署.企業CD';
        $sql .= '     AND WK_社員.部署CD = WK_部署.部署CD';
        $sql .= '   LEFT JOIN M_部署 WK_新部署 WITH (NOLOCK)';
        $sql .= '     ON WK_社員.企業CD = WK_新部署.企業CD';
        $sql .= '     AND WK_社員.新部署CD = WK_新部署.部署CD';
        $sql .= ' WHERE';
        $sql .= '   WK_社員.企業CD = :kigyoCode';
        $sql .= '   AND WK_社員.社員CD = :shainCode';
        if (!$isSelectShainDataNew) {
            if ($isSelectDetailData) {
                //詳細を取得する
                $sql .= ' AND WK_社員.更新日付 >= :updateDateFrom';
                $sql .= ' AND WK_社員.更新日付 < :updateDateTo';
                $sql .= ' ORDER BY WK_社員.更新日付';
            } else {
                //詳細を取得しない
                $sql .= ' AND WK_社員.変更日付 >= :changeDate';
                $sql .= ' AND WK_社員.更新日付 < :updateDate';
                $sql .= ' ORDER BY 変更日付';
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('shainCode', $criteria['shainCode']);
        if (!$isSelectShainDataNew) {
            if ($isSelectDetailData) {
                //詳細を取得する
                $stmt->bindStrValue('updateDateFrom', $criteria['getsudoDateFrom']);
                $stmt->bindStrValue('updateDateTo', date_create_immutable($criteria['getsudoDateTo'])->modify('+1 day')->format(DateTimeUtility::DATE));
            } else {
                //詳細を取得しない
                $stmt->bindStrValue('changeDate', $criteria['getsudoDateFrom']);
                $stmt->bindStrValue('updateDate', $criteria['getsudoDateFrom']);
            }
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 応援交通費取得処理。
     *
     * @param array $criteria           取得条件
     * @param bool  $isSelectDetailData (true:詳細を取得する, false:詳細を取得しない)
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectOuenTrafficCost(array $criteria, bool $isSelectDetailData): array
    {
        $subSql = '';
        $subSql .= ' SELECT DISTINCT';
        $subSql .= ' 企業CD';
        $subSql .= ' , 応援先店舗CD';
        $subSql .= ' FROM M_従業員別応援先店舗 WITH (NOLOCK)';
        $subSql .= ' WHERE 企業CD = :kigyoCode_1';
        $subSql .= ' AND 社員CD = :shainCode_1';
        $subSql .= ' UNION ';
        $subSql .= ' SELECT DISTINCT';
        $subSql .= ' 企業CD';
        $subSql .= ' , 応援先店舗CD';
        $subSql .= ' FROM M_履歴_従業員別応援先店舗 WITH (NOLOCK)';
        $subSql .= ' WHERE 企業CD = :kigyoCode_2';
        $subSql .= ' AND 社員CD = :shainCode_2';
        $subSql .= ' AND 変更日付 >= :changeDate';
        $subSql .= ' AND 更新日付 < :updateDate_1';
        if ($isSelectDetailData) {
            $subSql .= ' UNION ';
            $subSql .= ' SELECT DISTINCT';
            $subSql .= ' 企業CD';
            $subSql .= ' , 応援先店舗CD';
            $subSql .= ' FROM M_履歴_従業員別応援先店舗 WITH (NOLOCK)';
            $subSql .= ' WHERE 企業CD = :kigyoCode_3';
            $subSql .= ' AND 社員CD = :shainCode_3';
            $subSql .= ' AND 更新日付 >= :updateDate_2';
            $subSql .= ' AND 更新日付 < :updateDate_3';
        }

        if ($isSelectDetailData) {
            //詳細を取得する
            /** @noinspection SqlResolve */
            $sql = <<<SQL
SELECT
  WK_従業員別応援先店舗.企業CD
  , ISNULL(WK_従業員別応援先店舗.応援先店舗CD, '') 応援先店舗CD
  , ISNULL(lTRIM(STR(WK_応援先店舗_履歴.応援交通費)),'') 応援交通費
  , ISNULL(CASE WHEN WK_応援先店舗_履歴.交通費支払元 = 0 THEN '（応援元）' WHEN WK_応援先店舗_履歴.交通費支払元 = 1 THEN '（応援先）' END,'') 交通費支払元
  , ISNULL(WK_店舗.店舗名称, '') 店舗名称
  , ISNULL(WK_応援先店舗_履歴.更新日付,'') 更新日付
FROM ({$subSql}) WK_従業員別応援先店舗
  LEFT JOIN M_履歴_従業員別応援先店舗 WK_応援先店舗_履歴 WITH (NOLOCK)
    ON  WK_従業員別応援先店舗.企業CD = WK_応援先店舗_履歴.企業CD
    AND WK_従業員別応援先店舗.応援先店舗CD = WK_応援先店舗_履歴.応援先店舗CD
    AND WK_応援先店舗_履歴.社員CD = :shainCode_4
    AND 更新日付 >= :updateDate_4
    AND 更新日付 < :updateDate_5
  LEFT JOIN M_店舗 WK_店舗 WITH (NOLOCK)
    ON WK_従業員別応援先店舗.企業CD = WK_店舗.企業CD
    AND WK_従業員別応援先店舗.応援先店舗CD = WK_店舗.店舗CD
WHERE
  WK_応援先店舗_履歴.更新日付 <> ''
ORDER BY
  WK_応援先店舗_履歴.更新日付
SQL;
        } else {
            //詳細を取得しない
            /** @noinspection SqlResolve */
            $sql = <<<SQL
SELECT
  ISNULL(WK_従業員別応援先店舗.応援先店舗CD, '') 応援先店舗CD_最新設定
  , ISNULL(lTRIM(STR(WK_応援先店舗_最新設定.応援交通費)),'') 応援交通費_最新設定
  , ISNULL(CASE WHEN WK_応援先店舗_最新設定.交通費支払元 = 0 THEN '（応援元）' WHEN WK_応援先店舗_最新設定.交通費支払元 = 1 THEN '（応援先）' END,'') 交通費支払元_最新設定
  , ISNULL(WK_店舗.店舗名称, '') 店舗名称_最新設定
  , ISNULL(WK_応援先店舗_最新設定.更新日付,'') 更新日付_最新設定
  , ISNULL(WK_従業員別応援先店舗.応援先店舗CD, '') 応援先店舗CD_月度開始設定
  , ISNULL(lTRIM(STR(WK_応援先店舗_月度開始設定.応援交通費)),'') 応援交通費_月度開始設定
  , ISNULL(CASE WHEN WK_応援先店舗_月度開始設定.交通費支払元 = 0 THEN '（応援元）' WHEN WK_応援先店舗_月度開始設定.交通費支払元 = 1 THEN '（応援先）' END,'') 交通費支払元_月度開始設定
  , ISNULL(WK_店舗.店舗名称, '') 店舗名称_月度開始設定
  , ISNULL(WK_応援先店舗_月度開始設定.更新日付,'') 更新日付_月度開始設定
FROM ({$subSql}) WK_従業員別応援先店舗
  LEFT JOIN M_従業員別応援先店舗 WK_応援先店舗_最新設定 WITH (NOLOCK)
    ON  WK_従業員別応援先店舗.企業CD = WK_応援先店舗_最新設定.企業CD
    AND WK_従業員別応援先店舗.応援先店舗CD = WK_応援先店舗_最新設定.応援先店舗CD
    AND WK_応援先店舗_最新設定.社員CD = :shainCode_4
  LEFT JOIN M_履歴_従業員別応援先店舗 WK_応援先店舗_月度開始設定 WITH (NOLOCK)
    ON  WK_従業員別応援先店舗.企業CD = WK_応援先店舗_月度開始設定.企業CD
    AND WK_従業員別応援先店舗.応援先店舗CD = WK_応援先店舗_月度開始設定.応援先店舗CD
    AND WK_応援先店舗_月度開始設定.社員CD = :shainCode_5
    AND WK_応援先店舗_月度開始設定.変更日付 >= :updateDate_4
    AND WK_応援先店舗_月度開始設定.更新日付 < :updateDate_5
  LEFT JOIN M_店舗 WK_店舗 WITH (NOLOCK)
    ON WK_従業員別応援先店舗.企業CD = WK_店舗.企業CD
    AND WK_従業員別応援先店舗.応援先店舗CD = WK_店舗.店舗CD
ORDER BY
  WK_従業員別応援先店舗.応援先店舗CD
SQL;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        $stmt->bindIntValue('shainCode_1', $criteria['shainCode']);
        $stmt->bindIntValue('shainCode_2', $criteria['shainCode']);
        $stmt->bindStrValue('changeDate', $criteria['getsudoDateFrom']);
        $stmt->bindStrValue('updateDate_1', $criteria['getsudoDateFrom']);
        if ($isSelectDetailData) {
            //詳細を取得する
            $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
            $stmt->bindIntValue('shainCode_3', $criteria['shainCode']);
            $stmt->bindStrValue('updateDate_2', $criteria['getsudoDateFrom']);
            $stmt->bindStrValue('updateDate_3', date_create_immutable($criteria['getsudoDateTo'])->modify('+1 day')->format(DateTimeUtility::DATE));
            $stmt->bindStrValue('updateDate_5', date_create_immutable($criteria['getsudoDateTo'])->modify('+1 day')->format(DateTimeUtility::DATE));
        } else {
            $stmt->bindIntValue('shainCode_5', $criteria['shainCode']);
            $stmt->bindStrValue('updateDate_5', $criteria['getsudoDateFrom']);
        }
        $stmt->bindIntValue('shainCode_4', $criteria['shainCode']);
        $stmt->bindStrValue('updateDate_4', $criteria['getsudoDateFrom']);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_従業員別月別所定時間所定日数設定]取得処理。
     *
     * @param array $criteria             取得条件
     * @param bool  $isSelectShainDataNew (true:新データを取得する[M_従業員別月別所定時間所定日数設定], false:旧データを取得する[M_履歴_従業員別月別所定時間所定日数設定])
     * @param bool  $isSelectDetailData   (true:詳細を取得する, false:詳細を取得しない)
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectShainFixedTimeSetting(array $criteria, bool $isSelectShainDataNew, bool $isSelectDetailData): array
    {
        //SQL構築
        $sql = 'SELECT';
        if (!$isSelectShainDataNew && !$isSelectDetailData) {
            $sql .= ' TOP 1';
        }
        $sql .= " ISNULL(lTRIM(STR(月所定時間, 6, 2) + '時間'), '') 月所定時間";
        $sql .= " , ISNULL(lTRIM(STR(月所定日数)) + '日', '') 月所定日数";
        $sql .= " , ISNULL(WK_従業員別月別所定時間所定日数設定.更新日付, '') 更新日付";
        $sql .= ' FROM M_社員 WITH (NOLOCK)';

        if ($isSelectShainDataNew) {
            //新データ
            $sql .= ' LEFT JOIN M_従業員別月別所定時間所定日数設定 WK_従業員別月別所定時間所定日数設定 WITH (NOLOCK)';
        } else {
            //旧データ
            $sql .= ' LEFT JOIN M_履歴_従業員別月別所定時間所定日数設定 WK_従業員別月別所定時間所定日数設定 WITH (NOLOCK)';
        }
        $sql .= ' ON WK_従業員別月別所定時間所定日数設定.企業CD = M_社員.企業CD';
        $sql .= ' AND WK_従業員別月別所定時間所定日数設定.社員CD = M_社員.社員CD';
        $sql .= ' AND WK_従業員別月別所定時間所定日数設定.年月 = :getsudo';
        $sql .= ' WHERE';
        $sql .= '   M_社員.企業CD = :kigyoCode';
        $sql .= '   AND M_社員.社員CD = :shainCode';
        if (!$isSelectShainDataNew) {
            if ($isSelectDetailData) {
                //詳細を取得する
                $sql .= ' AND WK_従業員別月別所定時間所定日数設定.更新日付 >= :updateDateFrom';
                $sql .= ' AND WK_従業員別月別所定時間所定日数設定.更新日付 < :updateDateTo';
                $sql .= ' ORDER BY WK_従業員別月別所定時間所定日数設定.更新日付';
            } else {
                //詳細を取得しない
                $sql .= ' AND WK_従業員別月別所定時間所定日数設定.変更日付 >= :changeDate';
                $sql .= ' AND WK_従業員別月別所定時間所定日数設定.更新日付 < :updateDate';
                $sql .= ' ORDER BY 変更日付';
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        $stmt->bindIntValue('shainCode', $criteria['shainCode']);
        $stmt->bindStrValue('getsudo', $criteria['getsudo']);
        if (!$isSelectShainDataNew) {
            if ($isSelectDetailData) {
                //詳細を取得する
                $stmt->bindStrValue('updateDateFrom', $criteria['getsudoDateFrom']);
                $stmt->bindStrValue('updateDateTo', date_create_immutable($criteria['getsudoDateTo'])->modify('+1 day')->format(DateTimeUtility::DATE));
            } else {
                //詳細を取得しない
                $stmt->bindStrValue('changeDate', $criteria['getsudoDateFrom']);
                $stmt->bindStrValue('updateDate', $criteria['getsudoDateFrom']);
            }
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_勤怠基本]取得処理。
     *
     * @param string $kigyoCode             企業CD
     * @param array  $criteria              取得条件
     * @param bool   $isSelectKintaiDataNew (true:新データを取得する[M_勤怠基本], false:旧データを取得する[M_履歴_勤怠基本])
     * @param bool   $isSelectDetailData    (true:詳細を取得する, false:詳細を取得しない)
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectKintaiMaster(string $kigyoCode, array $criteria, bool $isSelectKintaiDataNew, bool $isSelectDetailData): array
    {
        //SQL構築
        $sql = 'SELECT';
        if (!$isSelectKintaiDataNew && !$isSelectDetailData) {
            $sql .= ' TOP 1';
        }
        $sql .= " CASE WHEN 締日 > 0 AND 締日 < 99 THEN CASE WHEN 月度ﾌﾗｸﾞ = 0 THEN STR(締日) + '（開始月）' WHEN 月度ﾌﾗｸﾞ = 1 THEN STR(締日) + '（終了月）' END ";
        $sql .= "      WHEN 締日 = 99 THEN CASE WHEN 月度ﾌﾗｸﾞ = 0 THEN '月末' WHEN 月度ﾌﾗｸﾞ = 1 THEN '月末' END END 締日";
        $sql .= " , CASE WHEN 月度ﾌﾗｸﾞ = 0 THEN '（開始月）' WHEN 月度ﾌﾗｸﾞ = 1 THEN '（終了月）' END 月度ﾌﾗｸﾞ";
        $sql .= " , CASE WHEN 締日PA > 0 AND 締日PA < 99 THEN CASE WHEN 月度ﾌﾗｸﾞPA = 0 THEN STR(締日PA) + '（開始月）' WHEN 月度ﾌﾗｸﾞPA = 1 THEN STR(締日PA) + '（終了月）' END ";
        $sql .= "        WHEN 締日PA = 99 THEN CASE WHEN 月度ﾌﾗｸﾞPA = 0 THEN '月末' WHEN 月度ﾌﾗｸﾞPA = 1 THEN '月末' END END 締日PA";
        $sql .= " , CASE WHEN 月度ﾌﾗｸﾞPA = 0 THEN '（開始月）' WHEN 月度ﾌﾗｸﾞPA = 1 THEN '（終了月）' END 月度ﾌﾗｸﾞPA";
        $sql .= " , CASE WHEN 人件費適用区分 = 0 THEN '所属店舗情報' ELSE '応援先店舗情報' END 人件費適用区分";
        $sql .= " , CASE WHEN 人件費まるめ区分 = 0 THEN '日々まるめ' ELSE '月まるめ' END 人件費まるめ区分";
        $sql .= " , CASE WHEN 金額計算端数 = 0 THEN '切り上げ' WHEN 金額計算端数 = 1 THEN '切り捨て' ELSE '四捨五入' END 金額計算端数";
        $sql .= " , CASE 月給計上 WHEN 0 THEN '対象月の日数で日割' WHEN 1 THEN '最終出勤日に一括計上' WHEN 2 THEN '所定日数割で計上' ELSE '所定時間割で計上' END 月給計上";
        $sql .= " , CASE 交通費計上 WHEN 0 THEN '対象月の日数で日割' WHEN 1 THEN '最終出勤日に一括計上' ELSE '所定日数割で計上' END 交通費計上";
        $sql .= " , CASE 社員研修期間区分 WHEN 0 THEN '在籍期間' WHEN 1 THEN '勤務日数' ELSE '勤務時間' END 社員研修期間区分";
        $sql .= " , CASE 社員研修在籍期間月日区分 WHEN 0 THEN '月' ELSE '日' END 社員研修在籍期間月日区分";
        $sql .= " , STR(社員研修期間) 社員研修期間";
        $sql .= " , CASE ﾊﾟｰﾄ研修期間区分 WHEN 0 THEN '在籍期間' WHEN 1 THEN '勤務日数' ELSE '勤務時間' END ﾊﾟｰﾄ研修期間区分";
        $sql .= " , CASE ﾊﾟｰﾄ研修在籍期間月日区分 WHEN 0 THEN '月' ELSE '日' END ﾊﾟｰﾄ研修在籍期間月日区分";
        $sql .= " , STR(ﾊﾟｰﾄ研修期間) ﾊﾟｰﾄ研修期間";
        $sql .= " , CASE ｱﾙﾊﾞｲﾄ研修期間区分 WHEN 0 THEN '在籍期間' WHEN 1 THEN '勤務日数' ELSE '勤務時間' END ｱﾙﾊﾞｲﾄ研修期間区分";
        $sql .= " , CASE ｱﾙﾊﾞｲﾄ研修在籍期間月日区分 WHEN 0 THEN '月' ELSE '日' END ｱﾙﾊﾞｲﾄ研修在籍期間月日区分";
        $sql .= " , STR(ｱﾙﾊﾞｲﾄ研修期間) ｱﾙﾊﾞｲﾄ研修期間";
        $sql .= " , STR(出勤時間) + '分' 端数処理_出勤時間";
        $sql .= " , STR(退勤時間) + '分' 端数処理_退勤時間";
        $sql .= " , STR(休憩時間) + '分' 端数処理_休憩時間";
        $sql .= " , CASE WHEN 月給変動単価算出区分 = 1 THEN '月の所定時間・所定日数' ELSE '年の所定時間・所定日数' END 月給単価算出";
        $sql .= " , 更新日付";
        if ($isSelectKintaiDataNew) {
            //新データ
            $sql .= ' FROM M_勤怠基本 WITH (NOLOCK)';
        } else {
            //旧データ
            $sql .= ' FROM M_履歴_勤怠基本 WITH (NOLOCK)';
        }
        $sql .= ' WHERE';
        $sql .= '   企業CD = :kigyoCode';
        if (!$isSelectKintaiDataNew) {
            if ($isSelectDetailData) {
                //詳細を取得する
                $sql .= ' AND 更新日付 >= :updateDateFrom';
                $sql .= ' AND 更新日付 < :updateDateTo';
                $sql .= ' ORDER BY 更新日付';
            } else {
                //詳細を取得しない
                $sql .= ' AND 変更日付 >= :changeDate';
                $sql .= ' AND 更新日付 < :updateDate';
                $sql .= ' ORDER BY 変更日付';
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        if (!$isSelectKintaiDataNew) {
            if ($isSelectDetailData) {
                //詳細を取得する
                $stmt->bindStrValue('updateDateFrom', $criteria['getsudoDateFrom']);
                $stmt->bindStrValue('updateDateTo', date_create_immutable($criteria['getsudoDateTo'])->modify('+1 day')->format(DateTimeUtility::DATE));
            } else {
                //詳細を取得しない
                $stmt->bindStrValue('changeDate', $criteria['getsudoDateFrom']);
                $stmt->bindStrValue('updateDate', $criteria['getsudoDateFrom']);
            }
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 交通費上限取得処理。
     *
     * @param array $criteria              取得条件
     * @param bool  $isSelectKintaiDataNew (true:新データを取得する, false:旧データを取得する)
     * @param bool  $isSelectDetailData    (true:詳細を取得する, false:詳細を取得しない)
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectKintaiMasterTrafficCost(array $criteria, bool $isSelectKintaiDataNew, bool $isSelectDetailData): array
    {
        //店舗設定の項目
        $itemSqlTenpo = '';
        $itemSqlTenpo .= ' 交通費上限';
        $itemSqlTenpo .= ' , 店舗CD';
        $itemSqlTenpo .= ' , 更新日付';
        $itemSqlTenpo .= ' , CASE WHEN 店舗CD = 0 THEN \'企業単位\' ELSE \'店舗単位\' END AS 設定単位';
        //企業設定の項目
        $itemSqlKigyo = '';
        $itemSqlKigyo .= ' 企業交通費上限 AS 交通費上限';
        $itemSqlKigyo .= ' , 0 AS 店舗CD';
        $itemSqlKigyo .= ' , 更新日付';
        $itemSqlKigyo .= ' , \'企業単位\' AS 設定単位';

        //SQL構築
        $sql = 'SELECT';
        if ($isSelectKintaiDataNew) {
            $sql .= ' TOP 1';
        }
        $sql .= $itemSqlTenpo;
        if ($isSelectDetailData) {
            //詳細を取得する
            //店舗設定
            $sql .= ' FROM M_履歴_勤怠基本_業態店舗 WITH (NOLOCK)';
            $sql .= ' WHERE 企業CD = :kigyoCode_1';
            $sql .= ' AND 店舗CD = :tenpoCode_1';
            $sql .= ' AND 更新日付 >= :updateDate_1';
            $sql .= ' AND 更新日付 < :updateDate_2';
            //企業設定
            $sql .= ' UNION ALL';
            $sql .= ' SELECT';
            $sql .= $itemSqlKigyo;
            $sql .= ' FROM M_履歴_勤怠基本 WITH (NOLOCK)';
            $sql .= ' WHERE 企業CD = :kigyoCode_2';
            $sql .= ' AND 更新日付 >= :updateDate_3';
            $sql .= ' AND 更新日付 < :updateDate_4';
            $sql .= ' ORDER BY 更新日付 ASC, 店舗CD DESC';
        } else {
            //詳細を取得しない
            $sql .= ' FROM TMP_店舗別勤怠基本 WITH (NOLOCK)';
            $sql .= ' WHERE 企業CD = :kigyoCode_3';
            $sql .= ' AND 店舗CD IN (0, :tenpoCode_2)';
            if ($isSelectKintaiDataNew) {
                //新データ
                $sql .= ' ORDER BY 店舗CD DESC';
            } else {
                //旧データ
                $sql .= ' AND 更新日付 < :updateDate_5';
                //店舗設定
                $sql .= ' UNION ALL';
                $sql .= ' SELECT';
                $sql .= $itemSqlTenpo;
                $sql .= ' FROM M_履歴_勤怠基本_業態店舗 WITH (NOLOCK)';
                $sql .= ' WHERE 企業CD = :kigyoCode_4';
                $sql .= ' AND 店舗CD = :tenpoCode_3';
                $sql .= ' AND 変更日付 >= :changeDate_1';
                $sql .= ' AND 更新日付 < :updateDate_6';
                //企業設定
                $sql .= ' UNION ALL';
                $sql .= ' SELECT';
                $sql .= $itemSqlKigyo;
                $sql .= ' FROM M_履歴_勤怠基本 WITH (NOLOCK)';
                $sql .= ' WHERE 企業CD = :kigyoCode_5';
                $sql .= ' AND 変更日付 >= :changeDate_2';
                $sql .= ' AND 更新日付 < :updateDate_7';
                $sql .= ' ORDER BY 店舗CD DESC, 更新日付 DESC';
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($isSelectDetailData) {
            //詳細を取得する
            //店舗設定
            //所属企業CD
            $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
            //所属店舗CD
            $stmt->bindIntValue('tenpoCode_1', $criteria['tenpoCode']);
            //対象月度開始日
            $stmt->bindStrValue('updateDate_1', $criteria['getsudoDateFrom']);
            //対象月度終了日
            $stmt->bindStrValue('updateDate_2', date_create_immutable($criteria['getsudoDateTo'])->modify('+1 day')->format(DateTimeUtility::DATE));
            //企業設定
            //所属企業CD
            $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
            //対象月度開始日
            $stmt->bindStrValue('updateDate_3', $criteria['getsudoDateFrom']);
            //対象月度終了日
            $stmt->bindStrValue('updateDate_4', date_create_immutable($criteria['getsudoDateTo'])->modify('+1 day')->format(DateTimeUtility::DATE));
        } else {
            //詳細を取得しない
            //所属企業CD
            $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
            //所属店舗CD
            $stmt->bindIntValue('tenpoCode_2', $criteria['tenpoCode']);
            if (!$isSelectKintaiDataNew) {
                //旧データ
                //対象月度開始日
                $stmt->bindStrValue('updateDate_5', $criteria['getsudoDateFrom']);
                //店舗設定
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
                //所属店舗CD
                $stmt->bindIntValue('tenpoCode_3', $criteria['tenpoCode']);
                //対象月度開始日
                $stmt->bindStrValue('changeDate_1', $criteria['getsudoDateFrom']);
                //対象月度開始日
                $stmt->bindStrValue('updateDate_6', $criteria['getsudoDateFrom']);
                //企業設定
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
                //対象月度開始日
                $stmt->bindStrValue('changeDate_2', $criteria['getsudoDateFrom']);
                //対象月度開始日
                $stmt->bindStrValue('updateDate_7', $criteria['getsudoDateFrom']);
            }
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * ｶｳﾝﾄ単価設定取得処理。
     *
     * @param array $criteria              取得条件
     * @param bool  $isSelectKintaiDataNew (true:新データを取得する, false:旧データを取得する)
     * @param bool  $isSelectDetailData    (true:詳細を取得する, false:詳細を取得しない)
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectKintaiMasterCountTanka(array $criteria, bool $isSelectKintaiDataNew, bool $isSelectDetailData): array
    {
        $itemSql = '';
        $itemSql .= ' , CASE WHEN ｶｳﾝﾄ1名称 = \'\' THEN \'ｶｳﾝﾄ1\' ELSE ｶｳﾝﾄ1名称 END AS ｶｳﾝﾄ1名称';
        $itemSql .= ' , CASE WHEN ｶｳﾝﾄ2名称 = \'\' THEN \'ｶｳﾝﾄ2\' ELSE ｶｳﾝﾄ2名称 END AS ｶｳﾝﾄ2名称';
        $itemSql .= ' , CASE WHEN ｶｳﾝﾄ3名称 = \'\' THEN \'ｶｳﾝﾄ3\' ELSE ｶｳﾝﾄ3名称 END AS ｶｳﾝﾄ3名称';
        $itemSql .= ' , CASE WHEN ｶｳﾝﾄ4名称 = \'\' THEN \'ｶｳﾝﾄ4\' ELSE ｶｳﾝﾄ4名称 END AS ｶｳﾝﾄ4名称';
        $itemSql .= ' , CASE WHEN ｶｳﾝﾄ5名称 = \'\' THEN \'ｶｳﾝﾄ5\' ELSE ｶｳﾝﾄ5名称 END AS ｶｳﾝﾄ5名称';
        $itemSql .= ' , ｶｳﾝﾄ1単価';
        $itemSql .= ' , ｶｳﾝﾄ2単価';
        $itemSql .= ' , ｶｳﾝﾄ3単価';
        $itemSql .= ' , ｶｳﾝﾄ4単価';
        $itemSql .= ' , ｶｳﾝﾄ5単価';
        $itemSql .= ' , 更新日付';

        //SQL構築
        $sql = 'SELECT';
        if ($isSelectKintaiDataNew) {
            $sql .= ' TOP 1';
        }
        $sql .= ' 店舗CD';
        $sql .= ' , CASE WHEN 店舗CD = 0 THEN \'企業単位\' ELSE \'店舗単位\' END AS 設定単位';
        $sql .= $itemSql;
        if ($isSelectDetailData) {
            //詳細を取得する
            //店舗設定
            $sql .= ' FROM M_履歴_勤怠基本_業態店舗 WITH (NOLOCK)';
            $sql .= ' WHERE 企業CD = :kigyoCode_1';
            $sql .= ' AND 店舗CD = :tenpoCode_1';
            $sql .= ' AND 更新日付 >= :updateDate_1';
            $sql .= ' AND 更新日付 < :updateDate_2';
            //企業設定
            $sql .= ' UNION ALL';
            $sql .= ' SELECT';
            $sql .= ' 0 AS 店舗CD';
            $sql .= ' , \'企業単位\' AS 設定単位';
            $sql .= $itemSql;
            $sql .= ' FROM M_履歴_勤怠基本 WITH (NOLOCK)';
            $sql .= ' WHERE 企業CD = :kigyoCode_2';
            $sql .= ' AND 更新日付 >= :updateDate_3';
            $sql .= ' AND 更新日付 < :updateDate_4';
            $sql .= ' ORDER BY 更新日付 ASC, 店舗CD DESC';
        } else {
            //詳細を取得しない
            $sql .= ' FROM TMP_店舗別勤怠基本 WITH (NOLOCK)';
            $sql .= ' WHERE 企業CD = :kigyoCode_3';
            $sql .= ' AND 店舗CD IN (0, :tenpoCode_2)';
            if ($isSelectKintaiDataNew) {
                //新データ
                $sql .= ' ORDER BY 店舗CD DESC';
            } else {
                //旧データ
                $sql .= ' AND 更新日付 < :updateDate_5';
                //店舗設定
                $sql .= ' UNION ALL';
                $sql .= ' SELECT';
                $sql .= ' 店舗CD';
                $sql .= ' , CASE WHEN 店舗CD = 0 THEN \'企業単位\' ELSE \'店舗単位\' END AS 設定単位';
                $sql .= $itemSql;
                $sql .= ' FROM M_履歴_勤怠基本_業態店舗 WITH (NOLOCK)';
                $sql .= ' WHERE 企業CD = :kigyoCode_4';
                $sql .= ' AND 店舗CD = :tenpoCode_3';
                $sql .= ' AND 変更日付 >= :changeDate_1';
                $sql .= ' AND 更新日付 < :updateDate_6';
                //企業設定
                $sql .= ' UNION ALL';
                $sql .= ' SELECT';
                $sql .= ' 0 AS 店舗CD';
                $sql .= ' , \'企業単位\' AS 設定単位';
                $sql .= $itemSql;
                $sql .= ' FROM M_履歴_勤怠基本 WITH (NOLOCK)';
                $sql .= ' WHERE 企業CD = :kigyoCode_5';
                $sql .= ' AND 変更日付 >= :changeDate_2';
                $sql .= ' AND 更新日付 < :updateDate_7';
                $sql .= ' ORDER BY 店舗CD DESC, 更新日付 DESC';
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($isSelectDetailData) {
            //詳細を取得する
            //店舗設定
            //所属企業CD
            $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
            //所属店舗CD
            $stmt->bindIntValue('tenpoCode_1', $criteria['tenpoCode']);
            //対象月度開始日
            $stmt->bindStrValue('updateDate_1', $criteria['getsudoDateFrom']);
            //対象月度終了日
            $stmt->bindStrValue('updateDate_2', date_create_immutable($criteria['getsudoDateTo'])->modify('+1 day')->format(DateTimeUtility::DATE));
            //企業設定
            //所属企業CD
            $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
            //対象月度開始日
            $stmt->bindStrValue('updateDate_3', $criteria['getsudoDateFrom']);
            //対象月度終了日
            $stmt->bindStrValue('updateDate_4', date_create_immutable($criteria['getsudoDateTo'])->modify('+1 day')->format(DateTimeUtility::DATE));
        } else {
            //詳細を取得しない
            //所属企業CD
            $stmt->bindIntValue('kigyoCode_3', $criteria['kigyoCode']);
            //所属店舗CD
            $stmt->bindIntValue('tenpoCode_2', $criteria['tenpoCode']);
            if (!$isSelectKintaiDataNew) {
                //旧データ
                //対象月度開始日
                $stmt->bindStrValue('updateDate_5', $criteria['getsudoDateFrom']);
                //店舗設定
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
                //所属店舗CD
                $stmt->bindIntValue('tenpoCode_3', $criteria['tenpoCode']);
                //対象月度開始日
                $stmt->bindStrValue('changeDate_1', $criteria['getsudoDateFrom']);
                //対象月度開始日
                $stmt->bindStrValue('updateDate_6', $criteria['getsudoDateFrom']);
                //企業設定
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_5', $criteria['kigyoCode']);
                //対象月度開始日
                $stmt->bindStrValue('changeDate_2', $criteria['getsudoDateFrom']);
                //対象月度開始日
                $stmt->bindStrValue('updateDate_7', $criteria['getsudoDateFrom']);
            }
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_単価時間設定]取得処理。
     *
     * @param string $kigyoCode             企業CD
     * @param array  $criteria              取得条件
     * @param bool   $isSelectKintaiDataNew (true:新データを取得する[M_単価時間設定], false:旧データを取得する[M_履歴_単価時間設定])
     * @param bool   $isSelectDetailData    (true:詳細を取得する, false:詳細を取得しない)
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectKintaiTankaTime(string $kigyoCode, array $criteria, bool $isSelectKintaiDataNew, bool $isSelectDetailData): array
    {
        //SQL構築
        $itemSql = '';
        $itemSql .= ' MAIN.更新日付';
        $itemSql .= ' , CASE WHEN MAIN.店舗CD = 0 AND MAIN.業態CD = 0 THEN \'企業単位\' WHEN MAIN.店舗CD = 0 THEN \'業態単位\' ELSE \'店舗単位\' END AS 設定単位';
        $itemSql .= ' , MAIN.店舗CD';
        $itemSql .= ' , MAIN.業態CD';
        $itemSql .= ' , MAIN.適用区分';
        $itemSql .= ' , MAIN.適用区分略称';
        $itemSql .= ' , MAIN.優先順位';
        $itemSql .= ' , MAIN.単価1開始時間';
        $itemSql .= ' , MAIN.単価2開始時間';
        $itemSql .= ' , MAIN.単価3開始時間';
        $itemSql .= ' , MAIN.単価4開始時間';
        $itemSql .= ' , MAIN.深夜区分1';
        $itemSql .= ' , MAIN.深夜区分2';
        $itemSql .= ' , MAIN.深夜区分3';
        $itemSql .= ' , MAIN.深夜区分4';
        $itemSql .= ' , CASE WHEN MAIN.単価1UP設定区分 = 0 THEN REPLACE(CONVERT(nvarchar,CONVERT(money, 単価1UP設定), 1), \'.00\', \'\') + \'円\' ELSE REPLACE(CONVERT(nvarchar,CONVERT(money, 単価1UP設定 * 100), 1), \'.00\', \'\') + \'％\' END AS 単価1UP設定';
        $itemSql .= ' , CASE WHEN MAIN.単価2UP設定区分 = 0 THEN REPLACE(CONVERT(nvarchar,CONVERT(money, 単価2UP設定), 1), \'.00\', \'\') + \'円\' ELSE REPLACE(CONVERT(nvarchar,CONVERT(money, 単価2UP設定 * 100), 1), \'.00\', \'\') + \'％\' END AS 単価2UP設定';
        $itemSql .= ' , CASE WHEN MAIN.単価3UP設定区分 = 0 THEN REPLACE(CONVERT(nvarchar,CONVERT(money, 単価3UP設定), 1), \'.00\', \'\') + \'円\' ELSE REPLACE(CONVERT(nvarchar,CONVERT(money, 単価3UP設定 * 100), 1), \'.00\', \'\') + \'％\' END AS 単価3UP設定';
        $itemSql .= ' , CASE WHEN MAIN.単価4UP設定区分 = 0 THEN REPLACE(CONVERT(nvarchar,CONVERT(money, 単価4UP設定), 1), \'.00\', \'\') + \'円\' ELSE REPLACE(CONVERT(nvarchar,CONVERT(money, 単価4UP設定 * 100), 1), \'.00\', \'\') + \'％\' END AS 単価4UP設定';
        $itemSql .= ' , MAIN.単価1UP設定区分';
        $itemSql .= ' , MAIN.単価2UP設定区分';
        $itemSql .= ' , MAIN.単価3UP設定区分';
        $itemSql .= ' , MAIN.単価4UP設定区分';
        $itemSql .= ' , CASE WHEN MAIN.残業UP設定区分 = 0 THEN REPLACE(CONVERT(nvarchar,CONVERT(money, 残業UP設定), 1), \'.00\', \'\') + \'円\' ELSE REPLACE(CONVERT(nvarchar,CONVERT(money, 残業UP設定 * 100), 1), \'.00\', \'\') + \'％\' END AS 残業UP設定';
        $itemSql .= ' , MAIN.残業UP設定区分';
        $itemSql .= ' , CASE WHEN MAIN.基本単価UP設定区分 = 0 THEN REPLACE(CONVERT(nvarchar, CONVERT(money, 基本単価UP設定), 1), \'.00\', \'\') + \'円\' ELSE REPLACE(CONVERT(nvarchar,CONVERT(money, 基本単価UP設定 * 100), 1), \'.00\', \'\') + \'％\' END AS 基本単価UP設定';
        $itemSql .= ' , MAIN.基本単価UP設定区分';
        $itemSql .= ' , CASE WHEN MAIN.特定単価UP区分 = 0 THEN \'しない\' WHEN 特定単価UP区分 = 1 THEN \'する\' END 特定単価UP区分';
        $itemSql .= ' , CASE WHEN MAIN.適用対象月曜 = 0 THEN \'\' ELSE \'月曜\' END 適用対象月曜';
        $itemSql .= ' , CASE WHEN MAIN.適用対象火曜 = 0 THEN \'\' ELSE \'火曜\' END 適用対象火曜';
        $itemSql .= ' , CASE WHEN MAIN.適用対象水曜 = 0 THEN \'\' ELSE \'水曜\' END 適用対象水曜';
        $itemSql .= ' , CASE WHEN MAIN.適用対象木曜 = 0 THEN \'\' ELSE \'木曜\' END 適用対象木曜';
        $itemSql .= ' , CASE WHEN MAIN.適用対象金曜 = 0 THEN \'\' ELSE \'金曜\' END 適用対象金曜';
        $itemSql .= ' , CASE WHEN MAIN.適用対象土曜 = 0 THEN \'\' ELSE \'土曜\' END 適用対象土曜';
        $itemSql .= ' , CASE WHEN MAIN.適用対象日曜 = 0 THEN \'\' ELSE \'日曜\' END 適用対象日曜';
        $itemSql .= ' , CASE WHEN MAIN.適用対象祝前日 = 0 THEN \'\' ELSE \'祝前日\' END 適用対象祝前日';
        $itemSql .= ' , CASE WHEN MAIN.適用対象祝日 = 0 THEN \'\' ELSE \'祝日\' END 適用対象祝日';
        $itemSql .= ' , SUB.適用開始日';
        $itemSql .= ' , SUB.適用終了日';
        $itemSql .= ' , SUB.適用範囲区分';
        $itemSql .= ' , SUB.適用単位区分';
        $itemSql .= ' , SUB.適用期間NO';
        $itemSql .= ' , MAIN.適用対象期間区分';

        if ($isSelectDetailData) {
            //詳細を取得する
            $sql = ' SELECT';
            $sql .= $itemSql;
            $sql .= ' FROM M_履歴_単価時間設定 MAIN WITH(NOLOCK)';
            $sql .= ' LEFT JOIN M_履歴_単価時間設定適用期間 SUB WITH(NOLOCK)';
            $sql .= ' ON SUB.企業CD = MAIN.企業CD';
            $sql .= ' AND SUB.業態CD = MAIN.業態CD';
            $sql .= ' AND SUB.店舗CD = MAIN.店舗CD';
            $sql .= ' AND SUB.適用区分 = MAIN.適用区分';
            $sql .= ' AND SUB.変更日付 = MAIN.変更日付';
            if ($criteria['settingUnitOld'] === '店舗単位' && $criteria['settingUnitNew'] === '店舗単位') {
                //店舗単位のみ
                $sql .= ' WHERE MAIN.企業CD = :kigyoCode_1';
                $sql .= ' AND MAIN.店舗CD = :tenpoCode_1';
            } elseif ($criteria['settingUnitOld'] === '業態単位' && $criteria['settingUnitNew'] === '業態単位') {
                //業態単位のみ
                $sql .= ' WHERE MAIN.企業CD = :kigyoCode_2';
                $sql .= ' AND MAIN.業態CD = :gyotaiCode_1';
                $sql .= ' AND MAIN.店舗CD = 0';
            } elseif ($criteria['settingUnitOld'] === '企業単位' && $criteria['settingUnitNew'] === '企業単位') {
                //企業単位のみ
                $sql .= ' WHERE MAIN.企業CD = :kigyoCode_3';
                $sql .= ' AND MAIN.店舗CD = 0 AND MAIN.業態CD = 0';
            } else {
                //全ての設定単位
                $sql .= ' WHERE ((MAIN.企業CD = :kigyoCode_4 AND MAIN.店舗CD IN (0,:tenpoCode_2) AND MAIN.業態CD IN (0,:gyotaiCode_2))';
                if ($criteria['fcTenpoSetting'] === self::FC_TENPO_SETTING_CHECK) {
                    $sql .= ' OR (MAIN.企業CD = :kigyoCode_5 AND MAIN.店舗CD = 0 AND MAIN.業態CD = 0))';
                } else {
                    $sql .= ' )';
                }
            }
            $sql .= ' AND MAIN.更新日付 >= :updateDate_1';
            $sql .= ' AND MAIN.更新日付 < :updateDate_2';
            $sql .= ' ORDER BY MAIN.更新日付 ASC, MAIN.適用区分';
        } else {
            //詳細を取得しない
            if ($isSelectKintaiDataNew) {
                //新データ
                $sql = 'SELECT';
                $sql .= $itemSql;
                $sql .= ' FROM M_単価時間設定 MAIN WITH(NOLOCK)';
                $sql .= ' LEFT JOIN M_単価時間設定適用期間 SUB WITH(NOLOCK)';
                $sql .= ' ON SUB.企業CD = MAIN.企業CD';
                $sql .= ' AND SUB.業態CD = MAIN.業態CD';
                $sql .= ' AND SUB.店舗CD = MAIN.店舗CD';
                $sql .= ' AND SUB.適用区分 = MAIN.適用区分';
                if ($kigyoCode === $criteria['ownerKigyoCode']) {
                    $sql .= ' WHERE ((MAIN.企業CD = :kigyoCode_6 AND MAIN.店舗CD = :tenpoCode_3)';
                    $sql .= ' OR (MAIN.企業CD = :kigyoCode_7 AND MAIN.店舗CD = 0 AND MAIN.業態CD = 0))';
                    $sql .= ' ORDER BY MAIN.店舗CD DESC, MAIN.適用区分';
                } else {
                    $sql .= ' WHERE MAIN.企業CD = :kigyoCode_8';
                    $sql .= ' AND MAIN.店舗CD IN (0,:tenpoCode_4)';
                    $sql .= ' AND MAIN.業態CD IN (0,:gyotaiCode_3)';
                    $sql .= ' ORDER BY MAIN.店舗CD DESC, MAIN.業態CD DESC, MAIN.適用区分';
                }
            } else {
                //旧データ
                $sql = '';
                for ($i = 0; $i <= 1; $i++) {
                    $strIndex = (string)$i;
                    if ($i === 1) {
                        $sql .= ' UNION';
                    }
                    $sql .= ' SELECT';
                    $sql .= $itemSql;
                    if ($i === 1) {
                        $sql .= ' FROM M_履歴_単価時間設定 MAIN WITH(NOLOCK)';
                        $sql .= ' LEFT JOIN M_履歴_単価時間設定適用期間 SUB WITH(NOLOCK)';
                    } else {
                        $sql .= ' FROM M_単価時間設定 MAIN WITH(NOLOCK)';
                        $sql .= ' LEFT JOIN M_単価時間設定適用期間 SUB WITH(NOLOCK)';
                    }
                    $sql .= ' ON SUB.企業CD = MAIN.企業CD';
                    $sql .= ' AND SUB.業態CD = MAIN.業態CD';
                    $sql .= ' AND SUB.店舗CD = MAIN.店舗CD';
                    $sql .= ' AND SUB.適用区分 = MAIN.適用区分';
                    if ($i === 1) {
                        $sql .= ' AND SUB.変更日付 = MAIN.変更日付';
                    }
                    if ($kigyoCode === $criteria['ownerKigyoCode']) {
                        $sql .= ' WHERE ((MAIN.企業CD = :kigyoCode_9_' . $strIndex . ' AND MAIN.店舗CD = :tenpoCode_5_' . $strIndex . ' AND MAIN.業態CD = :gyotaiCode_4_' . $strIndex . ')';
                        $sql .= ' OR (MAIN.企業CD = :kigyoCode_10_' . $strIndex . ' AND MAIN.店舗CD = 0 AND MAIN.業態CD = 0))';
                    } else {
                        $sql .= ' WHERE MAIN.企業CD = :kigyoCode_11_' . $strIndex;
                        $sql .= ' AND MAIN.店舗CD IN (0,:tenpoCode_6_' . $strIndex . ')';
                        $sql .= ' AND MAIN.業態CD IN (0,:gyotaiCode_5_' . $strIndex . ')';
                    }
                    $sql .= ' AND MAIN.更新日付 < :updateDate_3_' . $strIndex;
                    if ($i === 1) {
                        $sql .= ' AND MAIN.変更日付 >= :changeDate_' . $strIndex;
                    }
                }
                $sql .= ' ORDER BY MAIN.店舗CD DESC, MAIN.業態CD DESC, MAIN.適用区分';
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($isSelectDetailData) {
            //詳細を取得する
            if ($criteria['settingUnitOld'] === '店舗単位' && $criteria['settingUnitNew'] === '店舗単位') {
                //店舗単位のみ
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
                //所属店舗CD
                $stmt->bindIntValue('tenpoCode_1', $criteria['tenpoCode']);
            } elseif ($criteria['settingUnitOld'] === '業態単位' && $criteria['settingUnitNew'] === '業態単位') {
                //業態単位のみ
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
                //所属業態CD
                $stmt->bindIntValue('gyotaiCode_1', $criteria['gyotaiCode']);
            } elseif ($criteria['settingUnitOld'] === '企業単位' && $criteria['settingUnitNew'] === '企業単位') {
                //企業単位のみ
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_3', ($criteria['fcTenpoSetting'] === self::FC_TENPO_SETTING_CHECK) ? $criteria['ownerKigyoCode'] : $criteria['kigyoCode']);
            } else {
                //全ての設定単位
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
                //所属店舗CD
                $stmt->bindIntValue('tenpoCode_2', $criteria['tenpoCode']);
                //所属業態CD
                $stmt->bindIntValue('gyotaiCode_2', $criteria['gyotaiCode']);
                if ($criteria['fcTenpoSetting'] === self::FC_TENPO_SETTING_CHECK) {
                    //FCｵｰﾅｰ企業CD
                    $stmt->bindIntValue('kigyoCode_5', $criteria['ownerKigyoCode']);
                }
            }
            //対象月度開始日
            $stmt->bindStrValue('updateDate_1', $criteria['getsudoDateFrom']);
            //対象月度終了日
            $stmt->bindStrValue('updateDate_2', $criteria['getsudoDateTo']);
        } else {
            //詳細を取得しない
            if ($isSelectKintaiDataNew) {
                //新データ
                if ($kigyoCode === $criteria['ownerKigyoCode']) {
                    //所属企業CD
                    $stmt->bindIntValue('kigyoCode_6', $criteria['kigyoCode']);
                    //所属店舗CD
                    $stmt->bindIntValue('tenpoCode_3', $criteria['tenpoCode']);
                    //FCｵｰﾅｰ企業CD
                    $stmt->bindIntValue('kigyoCode_7', $criteria['ownerKigyoCode']);
                } else {
                    //所属企業CD
                    $stmt->bindIntValue('kigyoCode_8', $criteria['kigyoCode']);
                    //所属店舗CD
                    $stmt->bindIntValue('tenpoCode_4', $criteria['tenpoCode']);
                    //所属業態CD
                    $stmt->bindIntValue('gyotaiCode_3', $criteria['gyotaiCode']);
                }
            } else {
                //旧データ
                for ($i = 0; $i <= 1; $i++) {
                    $strIndex = (string)$i;
                    if ($kigyoCode === $criteria['ownerKigyoCode']) {
                        //所属企業CD
                        $stmt->bindIntValue('kigyoCode_9_' . $strIndex, $criteria['kigyoCode']);
                        //所属店舗CD
                        $stmt->bindIntValue('tenpoCode_5_' . $strIndex, $criteria['tenpoCode']);
                        //所属業態CD
                        $stmt->bindIntValue('gyotaiCode_4_' . $strIndex, $criteria['gyotaiCode']);
                        //FCｵｰﾅｰ企業CD
                        $stmt->bindIntValue('kigyoCode_10_' . $strIndex, $criteria['ownerKigyoCode']);
                    } else {
                        //所属企業CD
                        $stmt->bindIntValue('kigyoCode_11_' . $strIndex, $criteria['kigyoCode']);
                        //所属店舗CD
                        $stmt->bindIntValue('tenpoCode_6_' . $strIndex, $criteria['tenpoCode']);
                        //所属業態CD
                        $stmt->bindIntValue('gyotaiCode_5_' . $strIndex, $criteria['gyotaiCode']);
                    }
                    //対象月度開始日
                    $stmt->bindStrValue('updateDate_3_' . $strIndex, $criteria['getsudoDateFrom']);
                    if ($i === 1) {
                        //対象月度開始日
                        $stmt->bindStrValue('changeDate_' . $strIndex, $criteria['getsudoDateFrom']);
                    }
                }
            }
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_所定時間設定]取得処理。
     *
     * @param string $kigyoCode             企業CD
     * @param array  $criteria              取得条件
     * @param bool   $isSelectKintaiDataNew (true:新データを取得する[M_所定時間設定], false:旧データを取得する[M_履歴_所定時間設定])
     * @param bool   $isSelectDetailData    (true:詳細を取得する, false:詳細を取得しない)
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectKintaiFixedTimeSetting(string $kigyoCode, array $criteria, bool $isSelectKintaiDataNew, bool $isSelectDetailData): array
    {
        //SQL構築
        $itemSql = "";
        $itemSql .= " MAIN.更新日付";
        $itemSql .= " , MAIN.店舗CD";
        $itemSql .= " , MAIN.業態CD";
        $itemSql .= " , CASE WHEN MAIN.店舗CD = 0 AND MAIN.業態CD = 0 THEN '企業単位' WHEN MAIN.店舗CD = 0 THEN '業態単位' ELSE '店舗単位' END AS 設定単位";
        $itemSql .= " , lTRIM(STR(半日所定時間)) + '時間' 半日所定時間";
        $itemSql .= " , CASE WHEN MAIN.半日所定時間PAﾌﾗｸﾞ = 1 THEN";
        $itemSql .= "     CASE WHEN MAIN.半日所定時間PA区分 = 1 THEN";
        $itemSql .= "       lTRIM(STR(MAIN.日所定時間PA / 2)) + '時間'";
        $itemSql .= "     ELSE";
        $itemSql .= "       lTRIM(STR(MAIN.半日所定時間PA)) + '時間'";
        $itemSql .= "     END";
        $itemSql .= "   ELSE";
        $itemSql .= "     '設定しない'";
        $itemSql .= "   END 半日所定時間PA";
        $itemSql .= " , lTRIM(STR(日所定時間, 5, 2)) 日所定時間";
        $itemSql .= " , lTRIM(STR(日所定時間PA, 5, 2)) 日所定時間PA";

        if ($isSelectDetailData) {
            //詳細を取得する
            $sql = ' SELECT';
            $sql .= $itemSql;
            $sql .= ' FROM M_履歴_所定時間設定 MAIN WITH(NOLOCK)';
            if ($criteria['settingUnitOld'] === '店舗単位' && $criteria['settingUnitNew'] === '店舗単位') {
                //店舗単位のみ
                $sql .= ' WHERE MAIN.企業CD = :kigyoCode_1';
                $sql .= ' AND MAIN.店舗CD = :tenpoCode_1';
            } elseif ($criteria['settingUnitOld'] === '業態単位' && $criteria['settingUnitNew'] === '業態単位') {
                //業態単位のみ
                $sql .= ' WHERE MAIN.企業CD = :kigyoCode_2';
                $sql .= ' AND MAIN.業態CD = :gyotaiCode_1';
                $sql .= ' AND MAIN.店舗CD = 0';
            } elseif ($criteria['settingUnitOld'] === '企業単位' && $criteria['settingUnitNew'] === '企業単位') {
                //企業単位のみ
                $sql .= ' WHERE MAIN.企業CD = :kigyoCode_3';
                $sql .= ' AND MAIN.店舗CD = 0 AND MAIN.業態CD = 0';
            } else {
                //全ての設定単位
                $sql .= ' WHERE ((MAIN.企業CD = :kigyoCode_4 AND MAIN.店舗CD IN (0,:tenpoCode_2) AND MAIN.業態CD IN (0,:gyotaiCode_2))';
                if ($criteria['fcTenpoSetting'] === self::FC_TENPO_SETTING_CHECK) {
                    $sql .= ' OR (MAIN.企業CD = :kigyoCode_5 AND MAIN.店舗CD = 0 AND MAIN.業態CD = 0))';
                } else {
                    $sql .= ' )';
                }
            }
            $sql .= ' AND MAIN.更新日付 >= :updateDate_1';
            $sql .= ' AND MAIN.更新日付 < :updateDate_2';
            $sql .= ' ORDER BY MAIN.更新日付 ASC';
        } else {
            //詳細を取得しない
            if ($isSelectKintaiDataNew) {
                //新データ
                $sql = 'SELECT TOP 1';
                $sql .= $itemSql;
                $sql .= ' FROM M_所定時間設定 MAIN WITH(NOLOCK)';
                if ($kigyoCode === $criteria['ownerKigyoCode']) {
                    $sql .= ' WHERE ((MAIN.企業CD = :kigyoCode_6 AND MAIN.店舗CD = :tenpoCode_3)';
                    $sql .= ' OR (MAIN.企業CD = :kigyoCode_7 AND MAIN.店舗CD = 0 AND MAIN.業態CD = 0))';
                    $sql .= ' ORDER BY MAIN.店舗CD DESC';
                } else {
                    $sql .= ' WHERE MAIN.企業CD = :kigyoCode_8';
                    $sql .= ' AND MAIN.店舗CD IN (0,:tenpoCode_4)';
                    $sql .= ' AND MAIN.業態CD IN (0,:gyotaiCode_3)';
                    $sql .= ' ORDER BY MAIN.店舗CD DESC, MAIN.業態CD DESC';
                }
            } else {
                //旧データ
                $sql = '';
                for ($i = 0; $i <= 1; $i++) {
                    $strIndex = (string)$i;
                    if ($i === 1) {
                        $sql .= ' UNION';
                    }
                    $sql .= ' SELECT';
                    $sql .= $itemSql;
                    if ($i === 1) {
                        $sql .= ' FROM M_履歴_所定時間設定 MAIN WITH(NOLOCK)';
                    } else {
                        $sql .= ' FROM M_所定時間設定 MAIN WITH(NOLOCK)';
                    }
                    if ($kigyoCode === $criteria['ownerKigyoCode']) {
                        $sql .= ' WHERE ((MAIN.企業CD = :kigyoCode_9_' . $strIndex . ' AND MAIN.店舗CD = :tenpoCode_5_' . $strIndex . ' AND MAIN.業態CD = :gyotaiCode_4_' . $strIndex . ')';
                        $sql .= ' OR (MAIN.企業CD = :kigyoCode_10_' . $strIndex . ' AND MAIN.店舗CD = 0 AND MAIN.業態CD = 0))';
                    } else {
                        $sql .= ' WHERE MAIN.企業CD = :kigyoCode_11_' . $strIndex;
                        $sql .= ' AND MAIN.店舗CD IN (0,:tenpoCode_6_' . $strIndex . ')';
                        $sql .= ' AND MAIN.業態CD IN (0,:gyotaiCode_5_' . $strIndex . ')';
                    }
                    $sql .= ' AND MAIN.更新日付 < :updateDate_3_' . $strIndex;
                    if ($i === 1) {
                        $sql .= ' AND MAIN.変更日付 >= :changeDate_' . $strIndex;
                    }
                }
                $sql .= ' ORDER BY MAIN.店舗CD DESC, MAIN.業態CD DESC';
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($isSelectDetailData) {
            //詳細を取得する
            if ($criteria['settingUnitOld'] === '店舗単位' && $criteria['settingUnitNew'] === '店舗単位') {
                //店舗単位のみ
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
                //所属店舗CD
                $stmt->bindIntValue('tenpoCode_1', $criteria['tenpoCode']);
            } elseif ($criteria['settingUnitOld'] === '業態単位' && $criteria['settingUnitNew'] === '業態単位') {
                //業態単位のみ
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
                //所属業態CD
                $stmt->bindIntValue('gyotaiCode_1', $criteria['gyotaiCode']);
            } elseif ($criteria['settingUnitOld'] === '企業単位' && $criteria['settingUnitNew'] === '企業単位') {
                //企業単位のみ
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_3', ($criteria['fcTenpoSetting'] === self::FC_TENPO_SETTING_CHECK) ? $criteria['ownerKigyoCode'] : $criteria['kigyoCode']);
            } else {
                //全ての設定単位
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
                //所属店舗CD
                $stmt->bindIntValue('tenpoCode_2', $criteria['tenpoCode']);
                //所属業態CD
                $stmt->bindIntValue('gyotaiCode_2', $criteria['gyotaiCode']);
                if ($criteria['fcTenpoSetting'] === self::FC_TENPO_SETTING_CHECK) {
                    //FCｵｰﾅｰ企業CD
                    $stmt->bindIntValue('kigyoCode_5', $criteria['ownerKigyoCode']);
                }
            }
            //対象月度開始日
            $stmt->bindStrValue('updateDate_1', $criteria['getsudoDateFrom']);
            //対象月度終了日
            $stmt->bindStrValue('updateDate_2', $criteria['getsudoDateTo']);
        } else {
            //詳細を取得しない
            if ($isSelectKintaiDataNew) {
                //新データ
                if ($kigyoCode === $criteria['ownerKigyoCode']) {
                    //所属企業CD
                    $stmt->bindIntValue('kigyoCode_6', $criteria['kigyoCode']);
                    //所属店舗CD
                    $stmt->bindIntValue('tenpoCode_3', $criteria['tenpoCode']);
                    //FCｵｰﾅｰ企業CD
                    $stmt->bindIntValue('kigyoCode_7', $criteria['ownerKigyoCode']);
                } else {
                    //所属企業CD
                    $stmt->bindIntValue('kigyoCode_8', $criteria['kigyoCode']);
                    //所属店舗CD
                    $stmt->bindIntValue('tenpoCode_4', $criteria['tenpoCode']);
                    //所属業態CD
                    $stmt->bindIntValue('gyotaiCode_3', $criteria['gyotaiCode']);
                }
            } else {
                //旧データ
                for ($i = 0; $i <= 1; $i++) {
                    $strIndex = (string)$i;
                    if ($kigyoCode === $criteria['ownerKigyoCode']) {
                        //所属企業CD
                        $stmt->bindIntValue('kigyoCode_9_' . $strIndex, $criteria['kigyoCode']);
                        //所属店舗CD
                        $stmt->bindIntValue('tenpoCode_5_' . $strIndex, $criteria['tenpoCode']);
                        //所属業態CD
                        $stmt->bindIntValue('gyotaiCode_4_' . $strIndex, $criteria['gyotaiCode']);
                        //FCｵｰﾅｰ企業CD
                        $stmt->bindIntValue('kigyoCode_10_' . $strIndex, $criteria['ownerKigyoCode']);
                    } else {
                        //所属企業CD
                        $stmt->bindIntValue('kigyoCode_11_' . $strIndex, $criteria['kigyoCode']);
                        //所属店舗CD
                        $stmt->bindIntValue('tenpoCode_6_' . $strIndex, $criteria['tenpoCode']);
                        //所属業態CD
                        $stmt->bindIntValue('gyotaiCode_5_' . $strIndex, $criteria['gyotaiCode']);
                    }
                    //対象月度開始日
                    $stmt->bindStrValue('updateDate_3_' . $strIndex, $criteria['getsudoDateFrom']);
                    if ($i === 1) {
                        //対象月度開始日
                        $stmt->bindStrValue('changeDate_' . $strIndex, $criteria['getsudoDateFrom']);
                    }
                }
            }
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_月別所定時間所定日数設定]取得処理。
     *
     * @param string $kigyoCode             企業CD
     * @param array  $criteria              取得条件
     * @param bool   $isSelectKintaiDataNew (true:新データを取得する[M_月別所定時間所定日数設定], false:旧データを取得する[M_履歴_月別所定時間所定日数設定])
     * @param bool   $isSelectDetailData    (true:詳細を取得する, false:詳細を取得しない)
     * @return array 該当レコードを ['項目名' => 値] とした形式の配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectKintaiFixedTimeSettingByMonth(string $kigyoCode, array $criteria, bool $isSelectKintaiDataNew, bool $isSelectDetailData): array
    {
        //SQL構築
        $itemSql = "";
        $itemSql .= " MAIN.更新日付";
        $itemSql .= " , MAIN.店舗CD";
        $itemSql .= " , MAIN.業態CD";
        $itemSql .= " , CASE WHEN MAIN.店舗CD = 0 AND MAIN.業態CD = 0 THEN '企業単位' WHEN MAIN.店舗CD = 0 THEN '業態単位' ELSE '店舗単位' END AS 設定単位";
        $itemSql .= " , lTRIM(STR(月所定時間, 6, 2)) + '時間' 月所定時間";
        $itemSql .= " , lTRIM(STR(月所定日数)) + '日' 月所定日数";

        if ($isSelectDetailData) {
            //詳細を取得する
            $sql = ' SELECT';
            $sql .= $itemSql;
            $sql .= ' FROM M_履歴_月別所定時間所定日数設定 MAIN WITH(NOLOCK)';
            if ($criteria['settingUnitOld'] === '店舗単位' && $criteria['settingUnitNew'] === '店舗単位') {
                //店舗単位のみ
                $sql .= ' WHERE MAIN.企業CD = :kigyoCode_1';
                $sql .= ' AND MAIN.店舗CD = :tenpoCode_1';
            } elseif ($criteria['settingUnitOld'] === '業態単位' && $criteria['settingUnitNew'] === '業態単位') {
                //業態単位のみ
                $sql .= ' WHERE MAIN.企業CD = :kigyoCode_2';
                $sql .= ' AND MAIN.業態CD = :gyotaiCode_1';
                $sql .= ' AND MAIN.店舗CD = 0';
            } elseif ($criteria['settingUnitOld'] === '企業単位' && $criteria['settingUnitNew'] === '企業単位') {
                //企業単位のみ
                $sql .= ' WHERE MAIN.企業CD = :kigyoCode_3';
                $sql .= ' AND MAIN.店舗CD = 0 AND MAIN.業態CD = 0';
            } else {
                //全ての設定単位
                $sql .= ' WHERE ((MAIN.企業CD = :kigyoCode_4 AND MAIN.店舗CD IN (0,:tenpoCode_2) AND MAIN.業態CD IN (0,:gyotaiCode_2))';
                if ($criteria['fcTenpoSetting'] === self::FC_TENPO_SETTING_CHECK) {
                    $sql .= ' OR (MAIN.企業CD = :kigyoCode_5 AND MAIN.店舗CD = 0 AND MAIN.業態CD = 0))';
                } else {
                    $sql .= ' )';
                }
            }
            $sql .= ' AND MAIN.更新日付 >= :updateDate_1';
            $sql .= ' AND MAIN.更新日付 < :updateDate_2';
            $sql .= ' AND MAIN.年月 = :getsudo_1';
            $sql .= ' ORDER BY MAIN.更新日付 ASC';
        } else {
            //詳細を取得しない
            if ($isSelectKintaiDataNew) {
                //新データ
                $sql = 'SELECT TOP 1';
                $sql .= $itemSql;
                $sql .= ' FROM M_月別所定時間所定日数設定 MAIN WITH(NOLOCK)';
                if ($kigyoCode === $criteria['ownerKigyoCode']) {
                    $sql .= ' WHERE ((MAIN.企業CD = :kigyoCode_6 AND MAIN.店舗CD = :tenpoCode_3)';
                    $sql .= ' OR (MAIN.企業CD = :kigyoCode_7 AND MAIN.店舗CD = 0 AND MAIN.業態CD = 0))';
                    $sql .= ' AND MAIN.年月 = :getsudo_2';
                    $sql .= ' ORDER BY MAIN.店舗CD DESC';
                } else {
                    $sql .= ' WHERE MAIN.企業CD = :kigyoCode_8';
                    $sql .= ' AND MAIN.店舗CD IN (0,:tenpoCode_4)';
                    $sql .= ' AND MAIN.業態CD IN (0,:gyotaiCode_3)';
                    $sql .= ' AND MAIN.年月 = :getsudo_3';
                    $sql .= ' ORDER BY MAIN.店舗CD DESC, MAIN.業態CD DESC';
                }
            } else {
                //旧データ
                $sql = '';
                for ($i = 0; $i <= 1; $i++) {
                    $strIndex = (string)$i;
                    if ($i === 1) {
                        $sql .= ' UNION';
                    }
                    $sql .= ' SELECT';
                    $sql .= $itemSql;
                    if ($i === 1) {
                        $sql .= ' FROM M_履歴_月別所定時間所定日数設定 MAIN WITH(NOLOCK)';
                    } else {
                        $sql .= ' FROM M_月別所定時間所定日数設定 MAIN WITH(NOLOCK)';
                    }
                    if ($kigyoCode === $criteria['ownerKigyoCode']) {
                        $sql .= ' WHERE ((MAIN.企業CD = :kigyoCode_9_' . $strIndex . ' AND MAIN.店舗CD = :tenpoCode_5_' . $strIndex . ' AND MAIN.業態CD = :gyotaiCode_4_' . $strIndex . ')';
                        $sql .= ' OR (MAIN.企業CD = :kigyoCode_10_' . $strIndex . ' AND MAIN.店舗CD = 0 AND MAIN.業態CD = 0))';
                    } else {
                        $sql .= ' WHERE MAIN.企業CD = :kigyoCode_11_' . $strIndex;
                        $sql .= ' AND MAIN.店舗CD IN (0,:tenpoCode_6_' . $strIndex . ')';
                        $sql .= ' AND MAIN.業態CD IN (0,:gyotaiCode_5_' . $strIndex . ')';
                    }
                    $sql .= ' AND MAIN.更新日付 < :updateDate_3_' . $strIndex;
                    if ($i === 1) {
                        $sql .= ' AND MAIN.変更日付 >= :changeDate_' . $strIndex;
                    }
                    $sql .= ' AND MAIN.年月 = :getsudo_4' . $strIndex;
                }
                $sql .= ' ORDER BY MAIN.店舗CD DESC, MAIN.業態CD DESC';
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($isSelectDetailData) {
            //詳細を取得する
            if ($criteria['settingUnitOld'] === '店舗単位' && $criteria['settingUnitNew'] === '店舗単位') {
                //店舗単位のみ
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
                //所属店舗CD
                $stmt->bindIntValue('tenpoCode_1', $criteria['tenpoCode']);
            } elseif ($criteria['settingUnitOld'] === '業態単位' && $criteria['settingUnitNew'] === '業態単位') {
                //業態単位のみ
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
                //所属業態CD
                $stmt->bindIntValue('gyotaiCode_1', $criteria['gyotaiCode']);
            } elseif ($criteria['settingUnitOld'] === '企業単位' && $criteria['settingUnitNew'] === '企業単位') {
                //企業単位のみ
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_3', ($criteria['fcTenpoSetting'] === self::FC_TENPO_SETTING_CHECK) ? $criteria['ownerKigyoCode'] : $criteria['kigyoCode']);
            } else {
                //全ての設定単位
                //所属企業CD
                $stmt->bindIntValue('kigyoCode_4', $criteria['kigyoCode']);
                //所属店舗CD
                $stmt->bindIntValue('tenpoCode_2', $criteria['tenpoCode']);
                //所属業態CD
                $stmt->bindIntValue('gyotaiCode_2', $criteria['gyotaiCode']);
                if ($criteria['fcTenpoSetting'] === self::FC_TENPO_SETTING_CHECK) {
                    //FCｵｰﾅｰ企業CD
                    $stmt->bindIntValue('kigyoCode_5', $criteria['ownerKigyoCode']);
                }
            }
            //対象月度開始日
            $stmt->bindStrValue('updateDate_1', $criteria['getsudoDateFrom']);
            //対象月度終了日
            $stmt->bindStrValue('updateDate_2', $criteria['getsudoDateTo']);
            //年月
            $stmt->bindStrValue('getsudo_1', $criteria['getsudo']);
        } else {
            //詳細を取得しない
            if ($isSelectKintaiDataNew) {
                //新データ
                if ($kigyoCode === $criteria['ownerKigyoCode']) {
                    //所属企業CD
                    $stmt->bindIntValue('kigyoCode_6', $criteria['kigyoCode']);
                    //所属店舗CD
                    $stmt->bindIntValue('tenpoCode_3', $criteria['tenpoCode']);
                    //FCｵｰﾅｰ企業CD
                    $stmt->bindIntValue('kigyoCode_7', $criteria['ownerKigyoCode']);
                    //年月
                    $stmt->bindStrValue('getsudo_2', $criteria['getsudo']);
                } else {
                    //所属企業CD
                    $stmt->bindIntValue('kigyoCode_8', $criteria['kigyoCode']);
                    //所属店舗CD
                    $stmt->bindIntValue('tenpoCode_4', $criteria['tenpoCode']);
                    //所属業態CD
                    $stmt->bindIntValue('gyotaiCode_3', $criteria['gyotaiCode']);
                    //年月
                    $stmt->bindStrValue('getsudo_3', $criteria['getsudo']);
                }
            } else {
                //旧データ
                for ($i = 0; $i <= 1; $i++) {
                    $strIndex = (string)$i;
                    if ($kigyoCode === $criteria['ownerKigyoCode']) {
                        //所属企業CD
                        $stmt->bindIntValue('kigyoCode_9_' . $strIndex, $criteria['kigyoCode']);
                        //所属店舗CD
                        $stmt->bindIntValue('tenpoCode_5_' . $strIndex, $criteria['tenpoCode']);
                        //所属業態CD
                        $stmt->bindIntValue('gyotaiCode_4_' . $strIndex, $criteria['gyotaiCode']);
                        //FCｵｰﾅｰ企業CD
                        $stmt->bindIntValue('kigyoCode_10_' . $strIndex, $criteria['ownerKigyoCode']);
                    } else {
                        //所属企業CD
                        $stmt->bindIntValue('kigyoCode_11_' . $strIndex, $criteria['kigyoCode']);
                        //所属店舗CD
                        $stmt->bindIntValue('tenpoCode_6_' . $strIndex, $criteria['tenpoCode']);
                        //所属業態CD
                        $stmt->bindIntValue('gyotaiCode_5_' . $strIndex, $criteria['gyotaiCode']);
                    }
                    //対象月度開始日
                    $stmt->bindStrValue('updateDate_3_' . $strIndex, $criteria['getsudoDateFrom']);
                    if ($i === 1) {
                        //対象月度開始日
                        $stmt->bindStrValue('changeDate_' . $strIndex, $criteria['getsudoDateFrom']);
                    }
                    //年月
                    $stmt->bindStrValue('getsudo_4' . $strIndex, $criteria['getsudo']);
                }
            }
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_履歴_企業修正].[ＦＣ店舗設定]取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $changeDate
     * @return string [M_履歴_企業修正].[ＦＣ店舗設定]
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectFcTenpoSettingOld(string $kigyoCode, string $changeDate): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  ＦＣ店舗設定
FROM M_履歴_企業修正 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 変更日付 >= :changeDate
ORDER BY
  変更日付
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('changeDate', $changeDate);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [M_社員].[社員区分]取得処理。
     *
     * @param string $kigyoCode    企業CD
     * @param string $employeeCode 表示用従業員CD
     * @return string [M_社員].[社員区分]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException 該当する従業員が居ない場合
     */
    public function selectShainKubun(string $kigyoCode, string $employeeCode): string
    {
        //SQL構築
        $sql = 'SELECT [社員区分] FROM [M_社員] WITH (NOLOCK) WHERE [企業CD] = :kigyoCode AND [表示用社員CD] = :employeeCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode ?: $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('employeeCode', $employeeCode);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [M_社員].[氏名]取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return string [M_社員].[氏名]
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectShainName(string $kigyoCode, string $shainCode): string
    {
        //SQL構築
        $sql = 'SELECT [氏名] FROM [M_社員] WITH (NOLOCK) WHERE [企業CD] = :kigyoCode AND [社員CD] = :shainCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode ?: $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('shainCode', $shainCode);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [M_社員].[給与区分]取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $shainCode 社員CD
     * @return string [M_社員].[給与区分]
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectSalaryKubun(string $kigyoCode, string $shainCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  CASE WHEN 給与区分 = 0 THEN '月給' WHEN 給与区分 = 1 THEN '日給' ELSE '時給' END 給与区分
FROM M_社員 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 社員CD = :shainCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('shainCode', $shainCode);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * 違算明細データ取得処理。
     *
     * @param array $criteria 取得条件
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectIsanMeisaiData(array $criteria): array
    {
        //SQL構築
        $sql = ' SELECT';
        $sql .= ' Z_年月日.年月日';
        $sql .= ' , DateName(weekday, Z_年月日.年月日) AS 曜日';
        $sql .= ' , CASE WHEN CASE WHEN M_祝祭日.年月日 IS NOT NULL THEN 1 ELSE 曜日区分 END = 1 THEN \'holiday\'';
        $sql .= '   ELSE CASE WHEN CASE WHEN M_祝祭日.年月日 IS NOT NULL THEN 1 ELSE 曜日区分 END = 7 THEN \'saturday\'';
        $sql .= '        ELSE \'\' END';
        $sql .= '   END AS 表示用曜日クラス名';
        $sql .= ' , ISNULL(VM_勤怠基本勤務区分設定2018.略称, \'公休\') AS 勤務区分';
        switch ($criteria['isanKubun']) {
            case self::ISAN_KUBUN_BELONGING:
                //違算区分：所属
                $sql .= ' , B_勤怠実績F.店舗CD AS 現店舗CD';
                $sql .= ' , WK_店舗.店舗名称 AS 現店舗名称';
                $sql .= ' , B_勤怠実績F.部署CD AS 現部署CD';
                $sql .= ' , WK_部署.部署名称 AS 現部署名称';
                $sql .= ' , CASE WHEN M_社員.新店舗開始日 <= Z_年月日.年月日 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END AS 再計算店舗CD';
                $sql .= ' , WK_履歴_店舗.店舗名称 AS 再計算店舗名称';
                $sql .= ' , CASE WHEN M_社員.新店舗開始日 <= Z_年月日.年月日 THEN M_社員.新部署CD ELSE M_社員.部署CD END AS 再計算部署CD';
                $sql .= ' , WK_履歴_部署.部署名称 AS 再計算部署名称';
                break;
            case self::ISAN_KUBUN_PERSONAL_COST:
                //違算区分：人件費
                $sql .= ' , ISNULL(B_勤怠実績F.人件費, 0) AS 人件費';
                break;
            case self::ISAN_KUBUN_TRAFFIC_COST:
                //違算区分：交通費
                $sql .= ' , ISNULL(B_勤怠実績F.交通費, 0) AS 現自店交通費';
                $sql .= ' , ISNULL(SUM(B_応援実績F.応援交通費), 0) AS 現応援交通費';
                $sql .= ' , CASE WHEN ISNULL(B_勤怠実績F.交通費変更フラグ, 0) <> 1 THEN \'\' ELSE \'input-traffic-cost\' END AS 交通費変更フラグ';
                $sql .= ' , CASE WHEN ISNULL(SUM(B_応援実績F.応援交通費変更フラグ) + SUM(B_応援実績F.交通費支払元変更フラグ), 0) < 1 THEN \'\' ELSE \'input-traffic-cost\' END AS 他店入力交通費有無チェック';
                break;
        }
        $sql .= ' FROM Z_年月日 WITH (NOLOCK)';
        $sql .= '   LEFT JOIN M_祝祭日 WITH (NOLOCK)';
        $sql .= '     ON Z_年月日.年月日 = M_祝祭日.年月日';
        $sql .= '   LEFT JOIN B_勤怠実績F WITH (NOLOCK)';
        $sql .= '     ON B_勤怠実績F.企業CD = :kigyoCode_1';
        $sql .= '     AND B_勤怠実績F.社員CD = :shainCode';
        $sql .= '     AND B_勤怠実績F.年月日 = Z_年月日.年月日';
        $sql .= '   LEFT JOIN VM_勤怠基本勤務区分設定2018';
        $sql .= '     ON VM_勤怠基本勤務区分設定2018.企業CD = :kigyoCode_2';
        $sql .= '     AND VM_勤怠基本勤務区分設定2018.店舗CD = :tenpoCode';
        $sql .= '     AND VM_勤怠基本勤務区分設定2018.区分 = 勤務区分';
        switch ($criteria['isanKubun']) {
            case self::ISAN_KUBUN_BELONGING:
                //違算区分：所属
                $sql .= ' LEFT JOIN M_社員  WITH (NOLOCK)';
                $sql .= '   ON B_勤怠実績F.企業CD = M_社員.企業CD';
                $sql .= '   AND B_勤怠実績F.社員CD = M_社員.社員CD';
                $sql .= ' LEFT JOIN M_店舗 WK_店舗 WITH (NOLOCK)';
                $sql .= '   ON B_勤怠実績F.企業CD = WK_店舗.企業CD ';
                $sql .= '   AND B_勤怠実績F.店舗CD = WK_店舗.店舗CD ';
                $sql .= ' LEFT JOIN M_部署 WK_部署 WITH (NOLOCK)';
                $sql .= '   ON B_勤怠実績F.企業CD = WK_部署.企業CD';
                $sql .= '   AND B_勤怠実績F.部署CD = WK_部署.部署CD';
                $sql .= ' LEFT JOIN M_店舗 WK_履歴_店舗 WITH (NOLOCK) ';
                $sql .= '   ON B_勤怠実績F.企業CD = WK_履歴_店舗.企業CD ';
                $sql .= '   AND CASE WHEN M_社員.新店舗開始日 <= Z_年月日.年月日 THEN M_社員.新店舗CD ELSE M_社員.店舗CD END = WK_履歴_店舗.店舗CD';
                $sql .= ' LEFT JOIN M_部署 WK_履歴_部署 WITH (NOLOCK)';
                $sql .= '   ON B_勤怠実績F.企業CD = WK_履歴_部署.企業CD';
                $sql .= '   AND CASE WHEN M_社員.新店舗開始日 <= Z_年月日.年月日 THEN M_社員.新部署CD ELSE M_社員.部署CD END = WK_履歴_部署.部署CD';
                break;
            case self::ISAN_KUBUN_TRAFFIC_COST:
                //違算区分：交通費
                $sql .= ' LEFT JOIN B_応援実績F WITH (NOLOCK)';
                $sql .= '   ON B_勤怠実績F.企業CD = B_応援実績F.企業CD';
                $sql .= '   AND B_勤怠実績F.社員CD = B_応援実績F.社員CD';
                $sql .= '   AND B_勤怠実績F.年月日 = B_応援実績F.年月日';
                break;
        }
        $sql .= ' WHERE Z_年月日.年月日 BETWEEN :getsudoDateFrom AND :getsudoDateTo';
        if ($criteria['isanKubun'] === self::ISAN_KUBUN_TRAFFIC_COST) {
            $sql .= ' GROUP BY ';
            $sql .= '   Z_年月日.年月日';
            $sql .= ' , CASE WHEN CASE WHEN M_祝祭日.年月日 IS NOT NULL THEN 1 ELSE 曜日区分 END = 1 THEN \'holiday\'';
            $sql .= '   ELSE CASE WHEN CASE WHEN M_祝祭日.年月日 IS NOT NULL THEN 1 ELSE 曜日区分 END = 7 THEN \'saturday\'';
            $sql .= '        ELSE \'\' END';
            $sql .= '   END';
            $sql .= '  , VM_勤怠基本勤務区分設定2018.略称';
            $sql .= '  , B_勤怠実績F.交通費';
            $sql .= '  , B_勤怠実績F.交通費変更フラグ';
        }
        $sql .= ' ORDER BY Z_年月日.年月日';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $criteria['kigyoCode']);
        $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        $stmt->bindIntValue('tenpoCode', $criteria['tenpoCode']);
        $stmt->bindIntValue('shainCode', $criteria['shainCode']);
        $stmt->bindStrValue('getsudoDateFrom', $criteria['getsudoDateFrom']);
        $stmt->bindStrValue('getsudoDateTo', $criteria['getsudoDateTo']);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 再計算済みのデータ存在チェック処理。
     *
     * @param array $criteria 取得条件
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistRecalculatedData(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  企業CD
FROM WB_違算人件費再計算対象 WITH (NOLOCK)
WHERE
  AspitID = :aspitId
  AND 作成日時 = :createDateTime
  AND 表示順 = :displayOrder
SQL;
        switch ($criteria['isanKubun']) {
            case self::ISAN_KUBUN_PERSONAL_COST:
                //違算区分：人件費
                $sql .= ' AND 再計算処理ｽﾃｰﾀｽ_人件費 = :shoriStatus';
                break;
            case self::ISAN_KUBUN_TRAFFIC_COST:
                //違算区分：交通費
                $sql .= ' AND 再計算処理ｽﾃｰﾀｽ_交通費 = :shoriStatus';
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindIntValue('displayOrder', $criteria['displayOrder']);
        $stmt->bindIntValue('shoriStatus', self::SHORI_STATUS_SUCCESS);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 再計算明細データ取得処理。
     *
     * @param array $criteria 取得条件
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectRecalculateMeisaiData(array $criteria): array
    {
        //SQL構築
        $sql = ' SELECT';
        $sql .= ' WK_年月日.年月日';
        switch ($criteria['isanKubun']) {
            case self::ISAN_KUBUN_PERSONAL_COST:
                //違算区分：人件費
                $sql .= ' , ISNULL(再計算人件費, 0) 再計算人件費';
                $sql .= ' FROM (SELECT 年月日 FROM Z_年月日 WITH (NOLOCK) WHERE 年月日 BETWEEN :getsudoDateFrom AND :getsudoDateTo) WK_年月日';
                $sql .= '   FULL JOIN';
                $sql .= '     (SELECT';
                $sql .= '        年月日';
                $sql .= '        , 再計算人件費';
                $sql .= '      FROM WB_違算人件費再計算対象_再計算人件費 WITH (NOLOCK)';
                break;
            case self::ISAN_KUBUN_TRAFFIC_COST:
                //違算区分：交通費
                $sql .= ' , ISNULL(再計算交通費_自店, 0) 再計算交通費_自店';
                $sql .= ' , ISNULL(再計算交通費_他店, 0) 再計算交通費_他店';
                $sql .= ' FROM (SELECT 年月日 FROM Z_年月日 WITH (NOLOCK) WHERE 年月日 BETWEEN :getsudoDateFrom AND :getsudoDateTo) WK_年月日';
                $sql .= '   FULL JOIN';
                $sql .= '     (SELECT';
                $sql .= '        年月日';
                $sql .= '        , 再計算交通費_自店';
                $sql .= '        , 再計算交通費_他店';
                $sql .= '      FROM WB_違算人件費再計算対象_再計算交通費 WITH (NOLOCK)';
                break;
        }
        $sql .= ' WHERE AspitID = :aspitId';
        $sql .= ' AND 作成日時 = :createDateTime';
        $sql .= ' AND 表示順 = :displayOrder';
        $sql .= ' ) WK_再計算';
        $sql .= ' ON WK_年月日.年月日 = WK_再計算.年月日';
        $sql .= ' ORDER BY 年月日';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindIntValue('displayOrder', $criteria['displayOrder']);
        $stmt->bindStrValue('getsudoDateFrom', $criteria['getsudoDateFrom']);
        $stmt->bindStrValue('getsudoDateTo', $criteria['getsudoDateTo']);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * FC店舗設定が変更されているかどうかのチェック処理。
     *
     * @param array $criteria 取得条件
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistChangeFcTenpoSettingData(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  企業CD
FROM M_履歴_企業修正 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 変更日付 >= :getsudoDateFrom
  AND ＦＣ店舗設定 <> :fcTenpoSetting
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($criteria['fcMode'] === FcMode::FC_SEE) {
            //ﾛｸﾞｵﾝ企業CD
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        } else {
            //FCｵｰﾅｰ企業CD
            $stmt->bindIntValue('kigyoCode', $criteria['ownerKigyoCode']);
        }
        $stmt->bindStrValue('getsudoDateFrom', $criteria['getsudoDateFrom']);
        $stmt->bindIntValue('fcTenpoSetting', $criteria['fcTenpoSetting']);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 再計算実行履歴データ取得処理。
     *
     * @param string $fcMode FCﾓｰﾄﾞ
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectRecalculateLog(string $fcMode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 10
  開始日時
  , 終了日時
  , 実行ﾕｰｻﾞID
  , CASE WHEN 処理ｽﾃｰﾀｽ = 0 THEN '未処理'
          WHEN 処理ｽﾃｰﾀｽ = 1 THEN '処理中'
          WHEN 処理ｽﾃｰﾀｽ = 2 THEN '正常終了'
          WHEN 処理ｽﾃｰﾀｽ = 3 THEN '処理対象無し'
          WHEN 処理ｽﾃｰﾀｽ = 8 THEN 'エラーデータあり'
          WHEN 処理ｽﾃｰﾀｽ = 9 THEN '異常終了'
    END AS 処理ｽﾃｰﾀｽ
  , CASE WHEN 処理ｽﾃｰﾀｽ = 0 OR 処理ｽﾃｰﾀｽ = 1 THEN 'processing-data'
          WHEN 処理ｽﾃｰﾀｽ = 2 OR 処理ｽﾃｰﾀｽ = 3 THEN ''
          WHEN 処理ｽﾃｰﾀｽ = 8 OR 処理ｽﾃｰﾀｽ = 9 THEN 'error-data'
    END AS 表示用処理ｽﾃｰﾀｽクラス名
  , 対象月度
  , CASE WHEN 再計算実行対象 = 1 THEN '人件費のみ'
          WHEN 再計算実行対象 = 2 THEN '交通費のみ'
          WHEN 再計算実行対象 = 9 THEN '全て'
    END AS 再計算実行対象
  , 対象件数
  , 処理件数
  , ｴﾗｰ件数
  , ID
  , 処理ｽﾃｰﾀｽ 処理ｽﾃｰﾀｽCD
FROM L_違算人件費再計算2018 WITH(NOLOCK)
WHERE
  実行ﾕｰｻﾞ企業CD = :kigyoCode
SQL;
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $sql .= ' AND 実行ﾕｰｻﾞ店舗CD = :tenpoCode';
        }
        if ($fcMode === FcMode::FC_SEE) {
            $sql .= ' AND 実行ﾕｰｻﾞ店舗CD = :tenpoCode';
            $sql .= ' AND 実行ﾕｰｻﾞID = :userId';
        }
        $sql .= ' ORDER BY ID DESC';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        }
        if ($fcMode === FcMode::FC_SEE) {
            $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 再計算処理対象存在チェック処理。
     *
     * @param string $createDateTime 作成日時
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectExistRecalculateTarget(string $createDateTime): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  社員CD
FROM WB_違算人件費再計算対象 WITH(NOLOCK)
WHERE
  AspitID = :aspitId
  AND 作成日時 = :createDateTime
  AND 選択フラグ = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 再計算の同時実行チェック処理。
     *
     * @param array $criteria  取得条件
     * @param array $shainList 対象社員リスト
     * @return bool 存在する場合、true
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectExistMultiExecute(array $criteria, array $shainList): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  社員CD
FROM WB_違算人件費再計算対象 WITH(NOLOCK)
WHERE
  AspitID = :aspitId
  AND 作成日時 = :createDateTime_1
  AND 選択フラグ = 1
SQL;
        $sql .= ' AND EXISTS (';
        $sql .= '   SELECT';
        $sql .= '     *';
        $sql .= '   FROM L_違算人件費再計算2018 WITH(NOLOCK)';
        $sql .= '     LEFT JOIN L_違算人件費再計算_社員2018 WITH(NOLOCK)';
        $sql .= '       ON L_違算人件費再計算2018.ID = L_違算人件費再計算_社員2018.ID';
        $sql .= '   WHERE';
        $sql .= '     L_違算人件費再計算2018.対象企業CD = :kigyoCode';
        $sql .= '     AND L_違算人件費再計算2018.対象月度 = :targetGetsudo';
        $sql .= '     AND 社員別処理ｽﾃｰﾀｽ = 0';
        $sql .= '     AND CONVERT(DATETIME,開始日時) >= CONVERT(DATETIME,:createDateTime_2)';
        $parameterList = [];
        for ($idx = 0; $idx < count($shainList); $idx++) {
            $parameterList[] = ':shainCode_' . $idx;
        }
        $sql .= ' AND L_違算人件費再計算_社員2018.対象社員CD IN (' . implode(',', $parameterList) . ')';
        $sql .= ' )';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $criteria['createDateTime']);
        $stmt->bindStrValue('createDateTime_2', date_create_immutable($criteria['createDateTime'])->modify('-1 hour')->format(DateTimeUtility::DATE_TIME));
        if ($criteria['fcMode'] === FcMode::NORMAL) {
            //ログオン企業CD
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        } else {
            //対象企業CD
            $stmt->bindIntValue('kigyoCode', $criteria['kigyoCode']);
        }
        $stmt->bindStrValue('targetGetsudo', $criteria['targetGetsudo']);
        for ($idx = 0; $idx < count($shainList); $idx++) {
            $parameter = ':shainCode_' . $idx;
            $stmt->bindStrValue($parameter, $shainList[$idx]);
        }
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [L_違算人件費再計算2018]の登録処理。
     *
     * @param array $criteria 登録条件
     * @return string [L_違算人件費再計算2018].[ID]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertIsanPersonalCostRecalculate(array $criteria): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_違算人件費再計算2018 (
実行ﾕｰｻﾞ企業CD
, 実行ﾕｰｻﾞ店舗CD
, 実行ﾕｰｻﾞID
, 対象月度
, 対象期間_開始
, 対象期間_終了
, 対象企業CD
, 再計算実行対象
, AspitID
, 時間まるめ再計算ﾌﾗｸﾞ
) VALUES (
:kigyoCode_1
, :tenpoCode
, :userId
, :targetGetsudo
, :getsudoDateFrom
, :getsudoDateTo
, :kigyoCode_2
, :recalculateMode
, :aspitId
, :timeRoundingFlag
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $this->getAspitSession()->workComCode());
        if ($criteria['fcMode'] === FcMode::NORMAL) {
            //ログオン企業CD
            $stmt->bindIntValue('kigyoCode_2', $this->getAspitSession()->workComCode());
        } else {
            //対象企業CD
            $stmt->bindIntValue('kigyoCode_2', $criteria['kigyoCode']);
        }
        $stmt->bindIntValue('tenpoCode', $this->getAspitSession()->workBrcCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('targetGetsudo', $criteria['targetGetsudo']);
        $stmt->bindStrValue('getsudoDateFrom', $criteria['getsudoDateFrom']);
        $stmt->bindStrValue('getsudoDateTo', $criteria['getsudoDateTo']);
        $stmt->bindIntValue('recalculateMode', $criteria['recalculateMode']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('timeRoundingFlag', $criteria['timeRoundingFlag']);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //IDの取得
            $shoriId = $this->conn->lastInsertId();
            $stmt = NULL;
            return $shoriId;
        } else {
            throw new AspitUnexpectedException();
        }
    }

    /**
     * [L_違算人件費再計算_社員2018]の登録処理。
     *
     * @param string $shoriId        ID
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function insertIsanPersonalCostRecalculateShain(string $shoriId, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO L_違算人件費再計算_社員2018 (
ID
, 対象社員CD
, 対象社員区分
, 対象店舗CD
, 対象部署CD
)
SELECT
:shoriId
, 社員CD
, 社員区分
, 店舗CD
, 部署CD
FROM WB_違算人件費再計算対象 WITH(NOLOCK)
WHERE
  AspitID = :aspitId
  AND 作成日時 = :createDateTime
  AND 選択フラグ = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('shoriId', $shoriId);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 再計算実行履歴データ取得処理(CSV)。
     *
     * @param string $shoriId ID
     * @return array [項目名 => 値]形式の２次元配列。
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectRecalculateLogCsv(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  対象月度
  , M_企業.企業名称
  , CASE L_違算人件費再計算2018.再計算実行対象 WHEN 1 THEN '人件費'
    WHEN 2 THEN '交通費'
    WHEN 4 THEN '所属'
    ELSE '全て' END AS 再計算実行対象
  , M_店舗.店舗名称
  , M_部署.部署名称
  , M_社員.表示用社員CD
  , M_社員.氏名
  , CASE L_違算人件費再計算_社員2018.対象社員区分 WHEN 0 THEN '社員'
    WHEN 1 THEN 'パート'
    WHEN 2 THEN 'アルバイト' END AS 対象社員区分
  , CASE L_違算人件費再計算_社員2018.社員別処理ｽﾃｰﾀｽ WHEN 0 THEN '未処理'
    WHEN 1 THEN '処理中'
    WHEN 2 THEN '正常終了'
    WHEN 3 THEN '処理対象無し'
    WHEN 8 THEN 'エラーデータあり'
    WHEN 9 THEN '異常終了' END AS 社員別処理ｽﾃｰﾀｽ
  , L_違算人件費再計算_社員2018.エラーメッセージ
FROM L_違算人件費再計算2018 WITH(NOLOCK)
  LEFT JOIN L_違算人件費再計算_社員2018 WITH(NOLOCK)
    ON L_違算人件費再計算2018.ID = L_違算人件費再計算_社員2018.ID
  LEFT JOIN M_企業 WITH(NOLOCK)
    ON L_違算人件費再計算2018.対象企業CD = M_企業.企業CD
  LEFT JOIN M_店舗 WITH(NOLOCK)
    ON L_違算人件費再計算2018.対象企業CD = M_店舗.企業CD
    AND L_違算人件費再計算_社員2018.対象店舗CD = M_店舗.店舗CD
  LEFT JOIN M_部署 WITH(NOLOCK)
    ON L_違算人件費再計算2018.対象企業CD = M_部署.企業CD
    AND L_違算人件費再計算_社員2018.対象部署CD = M_部署.部署CD
  LEFT JOIN M_社員 WITH(NOLOCK)
    ON M_社員.企業CD = L_違算人件費再計算2018.対象企業CD
    AND M_社員.社員CD = L_違算人件費再計算_社員2018.対象社員CD
WHERE
  L_違算人件費再計算2018.ID = :shoriId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_店舗].[業態CD]の取得処理。
     *
     * @param string $kigyoCode 企業CD
     * @param string $tenpoCode 店舗CD
     * @return string [M_店舗].[業態CD]
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectGyotaiCode(string $kigyoCode, string $tenpoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  業態CD
FROM M_店舗 WITH (NOLOCK)
WHERE
  企業CD = :kigyoCode
  AND 店舗CD = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [L_違算人件費再計算2018].[処理ｽﾃｰﾀｽ]の取得処理。
     * @param string $shoriId ID
     * @return string
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     */
    public function selectShoriStatus(string $shoriId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  処理ｽﾃｰﾀｽ
FROM L_違算人件費再計算2018 WITH(NOLOCK)
WHERE
  ID = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * 再計算処理ｽﾃｰﾀｽの更新処理。
     *
     * @param array $criteria
     * @return int
     * @throws AspitDatabaseException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function updateRecalculateShoriStatus(array $criteria): int
    {
        //SQL構築
        $sql = '';
        $sql .= ' UPDATE WB_違算人件費再計算対象';
        switch ($criteria['isanKubun']) {
            case self::ISAN_KUBUN_PERSONAL_COST:
                //違算区分：人件費
                $sql .= ' SET 再計算処理ｽﾃｰﾀｽ_人件費 = :shoriStatus';
                break;
            case self::ISAN_KUBUN_TRAFFIC_COST:
                //違算区分：交通費
                $sql .= ' SET 再計算処理ｽﾃｰﾀｽ_交通費 = :shoriStatus';
                break;
        }
        $sql .= ' WHERE';
        $sql .= '   AspitID = :aspitId';
        $sql .= '   AND 作成日時 = :createDateTime';
        $sql .= '   AND 表示順 = :displayOrder';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindIntValue('displayOrder', $criteria['displayOrder']);
        $stmt->bindIntValue('shoriStatus', self::SHORI_STATUS_NONE);
        //UPDATE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * 再計算処理ｽﾃｰﾀｽの取得処理。
     *
     * @param array $criteria
     * @return string [M_店舗].[業態CD]
     * @throws AspitDatabaseException DBエラー発生時。
     * @throws AspitNoRecordException レコードなし時。
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     */
    public function selectRecalculateShoriStatus(array $criteria): string
    {
        //SQL構築
        $sql = '';
        $sql .= ' SELECT';
        switch ($criteria['isanKubun']) {
            case self::ISAN_KUBUN_PERSONAL_COST:
                //違算区分：人件費
                $sql .= ' 再計算処理ｽﾃｰﾀｽ_人件費';
                break;
            case self::ISAN_KUBUN_TRAFFIC_COST:
                //違算区分：交通費
                $sql .= ' 再計算処理ｽﾃｰﾀｽ_交通費';
                break;
        }
        $sql .= ' FROM WB_違算人件費再計算対象 WITH(NOLOCK)';
        $sql .= ' WHERE';
        $sql .= '   AspitID = :aspitId';
        $sql .= '   AND 作成日時 = :createDateTime';
        $sql .= '   AND 表示順 = :displayOrder';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
        $stmt->bindIntValue('displayOrder', $criteria['displayOrder']);
        //単一項目取得
        return $stmt->selectFirstData();
    }
}
