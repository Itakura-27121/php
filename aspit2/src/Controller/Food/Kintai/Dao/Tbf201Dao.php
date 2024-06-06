<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai\Dao;

//インポート
use App\Common\Dao\Food\Kintai\BaseKintaiDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Kintai\Tbf200Controller;
use App\Controller\Food\Kintai\Tbf201Controller;


/**
 * 「勤怠データパターン設定」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.8.27  No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version  Rev 18.11.1  No.17_088 勤怠大改修PJ_2次 新規作成 by 吉村み
 * @version  Rev 23.4.10  V2A9-510 60時間残業対応データ算出のための計算式追加（s-1232） by 横尾
 * @version  Rev 24.4.24  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 鷺山
 */
class Tbf201Dao extends BaseKintaiDao
{
    //region 定数
    //最小ﾊﾟﾀｰﾝCD
    const MIN_PATTERN_CODE = '11';

    //処理モード
    /** @var string 処理モード：編集 */
    const SHORI_MODE_EDIT = '1';
    /** @var string 処理モード：複写 */
    const SHORI_MODE_COPY = '2';
    /** @var string 処理モード：削除 */
    const SHORI_MODE_DELETE = '3';
    /** @var string 処理モード：DL使用一括更新 */
    const SHORI_MODE_UPDATE_USE_DL = '4';

    //機能区分
    /** @var string 機能区分：全機能(標準パターン) */
    const NORMAL_PATTERN = '9';

    //計算項目順の最大値
    const MAX_COL_INDEX = 15;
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

    //region マスタテーブル取得処理

    /**
     * [M_勤怠データ_DLパターン]レコード取得処理。
     *
     * @param string $fcmode FCﾓｰﾄﾞ
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadPatternMaster(string $fcmode): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
  CASE WHEN 特定ユーザID = :userId_1 AND 企業CD <> 0 THEN 1 ELSE 0 END AS 編集可否フラグ
  , M_勤怠データ_DLパターン.パターン名称
  , M_勤怠データ_DLパターン.企業CD
  , M_勤怠データ_DLパターン.パターンCD
  , M_勤怠データ_DLパターン.区分
  , M_勤怠データ_DLパターン.説明
  , CASE WHEN EXISTS (
     SELECT * FROM [M_勤怠データ_DL未使用パターン] WITH(NOLOCK)
     WHERE [M_勤怠データ_DL未使用パターン].[パターンCD] = [M_勤怠データ_DLパターン].[パターンCD]
     AND [M_勤怠データ_DL未使用パターン].[企業CD] = :kigyoCode_1
     AND [M_勤怠データ_DL未使用パターン].[ﾕｰｻﾞID] = :userId_2
  ) THEN 0 ELSE 1 END AS 画面表示フラグ
  , M_給与ｿﾌﾄ.給与ｿﾌﾄCD
  , M_給与ｿﾌﾄ.給与ｿﾌﾄ名称
FROM M_勤怠データ_DLパターン WITH(NOLOCK)
  LEFT JOIN M_給与ｿﾌﾄ WITH(NOLOCK)
    ON M_給与ｿﾌﾄ.給与ｿﾌﾄCD = M_勤怠データ_DLパターン.給与ｿﾌﾄCD
    AND M_勤怠データ_DLパターン.企業CD = 0
SQL;
        $sql .= ' WHERE M_勤怠データ_DLパターン.企業CD = 0';
        // FCザー、SVRの場合、有休関連のパターンを取得しない
        if ($fcmode === FcMode::FC_SER || $fcmode === FcMode::SVR) {
            $sql .= ' AND M_勤怠データ_DLパターン.区分 NOT IN (3, 4) ';
        }
        $sql .= ' OR (M_勤怠データ_DLパターン.企業CD = :kigyoCode_2';
        $sql .= '     AND M_勤怠データ_DLパターン.機能区分 IN (9, :fcmode)';
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $sql .= ' AND (';
            $sql .= '   (M_勤怠データ_DLパターン.DL対象 = 0)';
            $sql .= '   OR (M_勤怠データ_DLパターン.DL対象 = 1 AND M_勤怠データ_DLパターン.店舗CD = :tenpoCode)';
            $sql .= '   OR (M_勤怠データ_DLパターン.DL対象 = 2 AND M_勤怠データ_DLパターン.特定ユーザID = :userId_3)';
            $sql .= ' )';
        }
        $sql .= ' )';
        $sql .= ' ORDER BY';
        $sql .= '  M_勤怠データ_DLパターン.企業CD DESC';
        $sql .= '  , M_勤怠データ_DLパターン.DL対象 DESC';
        $sql .= '  , M_勤怠データ_DLパターン.給与ｿﾌﾄCD';
        $sql .= '  , M_勤怠データ_DLパターン.区分';
        $sql .= '  , M_勤怠データ_DLパターン.表示順';
        $sql .= '  , M_勤怠データ_DLパターン.パターン名称';
        $sql .= '  , M_勤怠データ_DLパターン.パターンCD';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindIntValue('kigyoCode_2', $aspitSession->workComCode());
        $stmt->bindIntValue('fcmode', $fcmode);
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
            $stmt->bindStrValue('userId_3', $aspitSession->logonUserId());
        }
        return $stmt->selectArrayData();
    }

    /**
     * [M_勤怠データ_DLパターン]レコード取得処理。
     *
     * @param string $patternCode [M_勤怠データ_DLパターン].[パターンCD]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException 他ユーザから削除されていたなどでレコードが取得できなかった場合
     */
    public function selectDownloadPatternMasterForItemSelect(string $patternCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  パターン名称
  , 出力形式
  , ヘッダ出力有無
  , DL対象
  , DLファイル名
  , 対象Viewテーブル名
  , 区分
  , 勤怠パターン
FROM M_勤怠データ_DLパターン WITH(NOLOCK)
WHERE
  パターンCD = :patternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode', $patternCode);
        return $stmt->selectFirstRow();
    }

    /**
     * [MNT_DL項目設定_勤怠]レコード取得処理。
     * 選択元項目リストを取得する。
     *
     * @param string $viewName VIEW名称
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadItemList(string $viewName): array
    {
        /** @noinspection SqlResolve 「sys」の警告回避の為 */
        //SQL構築
        $sql = <<<SQL
SELECT
  4 AS 固定値区分
  , 'ダミー項目' AS 項目名
  , 1 AS 項目型
  , 0 AS column_id
  , 1 AS ﾌｫｰﾏｯﾄ対象
  , 1 AS ソート用
  , 0 AS 端数処理表示フラグ
UNION
SELECT
  5 AS 固定値区分
  , '計算式' AS 項目名
  , 0 AS 項目型
  , 0 AS column_id
  , 3 AS ﾌｫｰﾏｯﾄ対象
  , 2 AS ソート用
  , 1 AS 端数処理表示フラグ
UNION
SELECT
  0 AS 固定値区分
  , sys.columns.name AS 項目名
  , (CASE sys.columns.system_type_id WHEN 56 THEN 0 WHEN 60 THEN 0 WHEN 106 THEN 0 WHEN 108 THEN 0 ELSE 1 END) AS 項目型
  , sys.columns.column_id
  , MNT_DL項目設定_勤怠.項目型 AS ﾌｫｰﾏｯﾄ対象
  , 3 AS ソート用
  , (CASE WHEN sys.columns.system_type_id = 60 OR (sys.columns.system_type_id = 108 AND sys.columns.scale > 0) THEN 1 ELSE 0 END) AS  端数処理表示フラグ
FROM sys.columns
  LEFT JOIN sys.objects
    ON sys.objects.object_id = sys.columns.object_id
  LEFT JOIN MNT_DL項目設定_勤怠 WITH(NOLOCK)
    ON MNT_DL項目設定_勤怠.Viewﾃｰﾌﾞﾙ名 = sys.objects.name
    AND MNT_DL項目設定_勤怠.項目名 = sys.columns.name
WHERE
  sys.objects.name = :viewName
  AND sys.columns.name <> '作成日時'
  AND sys.columns.name <> 'AspitID'
  AND sys.columns.name <> 'ﾕｰｻﾞID'
SQL;

        switch ($viewName) {
            case 'VB_勤怠データDL_従業員情報':
                $sql .= ' AND sys.columns.name <> \'ID\'';
                $sql .= ' AND sys.columns.name <> \'変更日付\'';
                break;
            case 'VB_勤怠データDL_勤怠':
            case 'VB_勤怠データDL_勤怠集計':
            case 'VB_勤怠データDL_勤怠集計_年月':
            case 'VB_勤怠データDL_勤怠_乖離時間':
            case 'VB_勤怠データDL_勤怠集計_六適用区分まとめ':
            case 'VB_勤怠データDL_勤怠公休含む':
            case 'VB_勤怠データDL_勤怠集計_算出残業時間':
                $sql .= ' AND sys.columns.name <> \'遅刻時間\'';
                $sql .= ' AND sys.columns.name <> \'早退時間\'';
                $sql .= ' AND sys.columns.name <> \'交通費ｻﾌﾞ\'';
                $sql .= ' AND sys.columns.name <> \'月給人件費\'';
                $sql .= ' AND sys.columns.name <> \'支給額\'';
                $sql .= ' AND sys.columns.name <> \'修正ﾌﾗｸﾞ\'';
                $sql .= ' AND sys.columns.name <> \'打刻なしﾌﾗｸﾞ\'';
                break;
            case 'VB_勤怠データDL_勤怠集計_六適用区分':
                $sql .= ' AND sys.columns.name <> \'遅刻時間_基本\'';
                $sql .= ' AND sys.columns.name <> \'早退時間_基本\'';
                $sql .= ' AND sys.columns.name <> \'遅刻時間_土曜\'';
                $sql .= ' AND sys.columns.name <> \'早退時間_土曜\'';
                $sql .= ' AND sys.columns.name <> \'遅刻時間_日祝\'';
                $sql .= ' AND sys.columns.name <> \'早退時間_日祝\'';
                $sql .= ' AND sys.columns.name <> \'遅刻時間_SP1\'';
                $sql .= ' AND sys.columns.name <> \'早退時間_SP1\'';
                $sql .= ' AND sys.columns.name <> \'遅刻時間_SP2\'';
                $sql .= ' AND sys.columns.name <> \'早退時間_SP2\'';
                $sql .= ' AND sys.columns.name <> \'遅刻時間_SP3\'';
                $sql .= ' AND sys.columns.name <> \'早退時間_SP3\'';
                break;
            case 'VB_勤怠データDL_有休管理表情報':
            case 'VB_勤怠データDL_有休履歴一覧情報':
                $sql .= ' AND sys.columns.name <> \'行番号\'';
                break;
        }
        $sql .= ' ORDER BY ソート用, column_id';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('viewName', $viewName);
        return $stmt->selectArrayData();
    }

    /**
     * [MT_ﾌｫｰﾏｯﾄ形式]レコード取得処理。
     *
     * @param string $formatKubun [MT_ﾌｫｰﾏｯﾄ形式].[形式区分]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFormatMaster(string $formatKubun): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 形式CD
,形式名
FROM MT_ﾌｫｰﾏｯﾄ形式 WITH(NOLOCK)
WHERE 形式区分 = :formatKubun_1
ORDER BY 表示順, 形式CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('formatKubun_1', $formatKubun);
        return $stmt->selectKeyValueData();
    }

    /**
     * [M_勤怠データ_変換区分表]レコード取得処理。
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiDataConvertKubun(): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 変換区分
,変換区分名
FROM M_勤怠データ_変換区分表 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        return $stmt->selectKeyValueData();
    }

    /**
     * 計算View項目リスト取得処理。
     *
     * @param string $viewName View名
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCalculationViewItemList(string $viewName): array
    {
        /** @noinspection SqlResolve 「sys」の警告回避の為 */
        //SQL構築
        $sql = <<<SQL
SELECT
  sys.columns.name AS 項目名
  , sys.columns.column_id AS ソート順
FROM sys.columns
  LEFT JOIN sys.objects
    ON sys.objects.object_id = sys.columns.object_id
WHERE
  sys.objects.name = :viewName
  AND sys.columns.system_type_id IN (56, 60, 106, 108)
  AND sys.columns.name IN
    (SELECT
       MNT_DLﾊﾟﾀｰﾝ計算項目.View項目名
     FROM MNT_DLﾊﾟﾀｰﾝ計算項目 WITH(NOLOCK)
     WHERE View項目名 NOT IN (
       '遅刻時間'
       , '早退時間'
       , '交通費ｻﾌﾞ'
       , '月給人件費'
       , '遅刻時間_基本'
       , '早退時間_基本'
       , '遅刻時間_土曜'
       , '早退時間_土曜'
       , '遅刻時間_日祝'
       , '早退時間_日祝'
       , '遅刻時間_SP1'
       , '早退時間_SP1'
       , '遅刻時間_SP2'
       , '早退時間_SP2'
       , '遅刻時間_SP3'
       , '早退時間_SP3'
       , '支給額'
       )
    )
UNION
SELECT
  '(入力値)' AS 項目名
  , 99999 AS ソート順
ORDER BY ソート順
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('viewName', $viewName);
        return $stmt->selectArrayData();
    }

    /**
     * 有休取得目標警告月数の取得処理
     *
     * @return int 有休取得目標警告月数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMonthCount(): int
    {
        //SQL構築
        $sql = 'SELECT [有休取得目標警告月数] FROM [M_勤怠基本] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $this->getAspitSession()->workComCode());
        try {
            //数値型単一項目取得
            return $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            return 3;
        }
    }

    //endregion

    //region マスタテーブル削除処理

    /**
     * [M_勤怠データ_DLパターン]および関連マスタテーブル削除処理。
     *
     * @param string $patternCode パターンCD
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteDownloadPatternData(string $patternCode)
    {
        //[M_勤怠データ_DLパターン]削除
        $this->logger->debug('Tbf200Dao->deleteDownloadPatternMaster：[M_勤怠データ_DLパターン]削除');
        $this->deleteDownloadPatternMaster($patternCode);
        //[M_勤怠データ_DLパターン詳細]削除
        $this->logger->debug('Tbf200Dao->deleteDownloadPatternDetailMaster：[M_勤怠データ_DLパターン詳細]削除');
        $this->deleteDownloadPatternDetailMaster($patternCode);
        //[M_勤怠データ_DLパターン詳細_計算式]削除
        $this->logger->debug('Tbf200Dao->deleteDownloadPatternDetailCalculationMaster：[M_勤怠データ_DLパターン詳細_計算式]削除');
        $this->deleteDownloadPatternDetailCalculationMaster($patternCode);
        //[M_勤怠データ_定期出力設定]削除
        $this->logger->debug('Tbf200Dao->deletePeriodicOutputSettingMaster：[M_勤怠データ_定期出力設定]削除');
        $this->deletePeriodicOutputSettingMaster($patternCode);
        //[M_抽出条件]削除
        $this->logger->debug('Tbf200Dao->deleteCriteriaMaster：[M_抽出条件]削除');
        $this->deleteCriteriaMaster($patternCode);
        //[M_抽出条件_選択店舗]削除
        $this->logger->debug('Tbf200Dao->deleteCriteriaTenpoMaster：[M_抽出条件_選択店舗]削除');
        $this->deleteCriteriaTenpoMaster($patternCode);
        //[M_抽出条件_選択部署]削除
        $this->logger->debug('Tbf200Dao->deleteCriteriaBushoMaster：[M_抽出条件_選択部署]削除');
        $this->deleteCriteriaBushoMaster($patternCode);
        //[M_抽出条件_選択管理区分]削除
        $this->logger->debug('Tbf200Dao->deleteCriteriaKanriKubunMaster：[M_抽出条件_選択管理区分]削除');
        $this->deleteCriteriaKanriKubunMaster($patternCode);
    }

    /**
     * [M_勤怠データ_DLパターン]レコード削除処理。
     *
     * @param string $patternCode [M_勤怠データ_DLパターン].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteDownloadPatternMaster(string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_勤怠データ_DLパターン]
WHERE [dbo].[M_勤怠データ_DLパターン].[パターンCD] = :patternCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_勤怠データ_DLパターン詳細]レコード削除処理。
     *
     * @param string $patternCode [M_勤怠データ_DLパターン詳細].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteDownloadPatternDetailMaster(string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_勤怠データ_DLパターン詳細]
WHERE [dbo].[M_勤怠データ_DLパターン詳細].[パターンCD] = :patternCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_勤怠データ_DLパターン詳細_計算式]レコード削除処理。
     *
     * @param string $patternCode [M_勤怠データ_DLパターン詳細_計算式].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteDownloadPatternDetailCalculationMaster(string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_勤怠データ_DLパターン詳細_計算式]
WHERE [dbo].[M_勤怠データ_DLパターン詳細_計算式].[パターンCD] = :patternCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_勤怠データ_定期出力設定]レコード削除処理。
     *
     * @param string $patternCode [M_勤怠データ_定期出力設定].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deletePeriodicOutputSettingMaster(string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_勤怠データ_定期出力設定]
WHERE [dbo].[M_勤怠データ_定期出力設定].[パターンCD] = :patternCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_抽出条件]レコード削除処理。
     *
     * @param string $patternCode [M_抽出条件].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteCriteriaMaster(string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_抽出条件]
WHERE [dbo].[M_抽出条件].[パターンCD] = :patternCode_1
AND [dbo].[M_抽出条件].[ProgramId] = :programId_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindStrValue('programId_1', $this->programId);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_抽出条件_選択店舗]レコード削除処理。
     *
     * @param string $patternCode [M_抽出条件_選択店舗].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteCriteriaTenpoMaster(string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_抽出条件_選択店舗]
WHERE [dbo].[M_抽出条件_選択店舗].[パターンCD] = :patternCode_1
AND [dbo].[M_抽出条件_選択店舗].[ProgramId] = :programId_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindStrValue('programId_1', $this->programId);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_抽出条件_選択部署]レコード削除処理。
     *
     * @param string $patternCode [M_抽出条件_選択部署].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteCriteriaBushoMaster(string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_抽出条件_選択部署]
WHERE [dbo].[M_抽出条件_選択部署].[パターンCD] = :patternCode_1
AND [dbo].[M_抽出条件_選択部署].[ProgramId] = :programId_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindStrValue('programId_1', $this->programId);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_抽出条件_選択管理区分]レコード削除処理。
     *
     * @param string $patternCode [M_抽出条件_選択管理区分].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteCriteriaKanriKubunMaster(string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_抽出条件_選択管理区分]
WHERE [dbo].[M_抽出条件_選択管理区分].[パターンCD] = :patternCode_1
AND [dbo].[M_抽出条件_選択管理区分].[ProgramId] = :programId_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindStrValue('programId_1', $this->programId);
        //DELETE実行
        return $stmt->executeSql();
    }

    //endregion

    //region ワーク取得処理

    /**
     * [WM_勤怠データ_DLパターン]レコード取得処理。
     * @param string $createDateTime [WM_勤怠データ_DLパターン].[作成日時]
     * @param string $patternCode    [WM_勤怠データ_DLパターン].[パターンCD]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadPatternWork(string $createDateTime, string $patternCode): array
    {
        try {
            //SQL構築
            $sql = <<<SQL
SELECT
パターン名称
, 表示順
, 説明
, 出力形式
, ヘッダ出力有無
, DLファイル名
, 圧縮形式
, 画面表示フラグ
, DL対象
, 機能区分
, 企業CD
, 店舗CD
, 特定ユーザID
, 対象Viewテーブル名
, 区分
, 勤怠パターン
, 給与ｿﾌﾄCD
, 定期出力有無
, 出力間隔区分
, 毎月出力日
, 毎週出力曜日
, 出力時間
, 対象データ
, 抽出期間区分
, 抽出期間日数
, 空ファイル作成フラグ
, ファイル作成区分
, ファイル分割データ単位
FROM WM_勤怠データ_DLパターン WITH(NOLOCK)
WHERE
  AspitId = :aspitId_1
  AND 作成日時 = :createDateTime_1
  AND パターンCD = :patternCode_1
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('aspitId_1', $this->getAspitID());
            $stmt->bindStrValue('createDateTime_1', $createDateTime);
            $stmt->bindIntValue('patternCode_1', $patternCode);
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [WM_勤怠データ_DLパターン詳細]レコード取得処理。
     * @param string $createDateTime [WM_勤怠データ_DLパターン詳細].[作成日時]
     * @param string $patternCode    [WM_勤怠データ_DLパターン詳細].[パターンCD]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadPatternDetailWork(string $createDateTime, string $patternCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  項目CD
  , wk項目順
  , ヘッダ項目名
  , 対象View項目名
  , 項目型
  , 固定出力区分
  , 固定出力内容
  , 出力桁数
  , 出力小数点桁数
  , 出力フォーマット
  , 集計対象
  , フォーマット対象
  , システム項目型
  , 変換区分
  , 端数処理表示フラグ
  , 端数処理桁数
  , 端数処理区分
  , CASE 固定出力区分
    WHEN 1 THEN 1
    WHEN 2 THEN 1
    WHEN 3 THEN 1
    WHEN 4 THEN 1
    ELSE 0 END AS Isダミー項目
  , WM_勤怠データ_DLパターン.パターン名称
FROM WM_勤怠データ_DLパターン詳細 WITH(NOLOCK)
  LEFT JOIN WM_勤怠データ_DLパターン WITH(NOLOCK)
    ON WM_勤怠データ_DLパターン.AspitId = WM_勤怠データ_DLパターン詳細.AspitId
    AND WM_勤怠データ_DLパターン.作成日時 = WM_勤怠データ_DLパターン詳細.作成日時
    AND WM_勤怠データ_DLパターン.パターンCD = WM_勤怠データ_DLパターン詳細.パターンCD
WHERE
  WM_勤怠データ_DLパターン詳細.AspitId = :aspitId_1
  AND WM_勤怠データ_DLパターン詳細.作成日時 = :createDateTime_1
  AND WM_勤怠データ_DLパターン詳細.パターンCD = :patternCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        return $stmt->selectArrayData();
    }

    /**
     * [WM_勤怠データ_DLパターン詳細]計算実施区分、計算オプション_IfMinus取得処理。
     * @param array $meisaiFormData
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadPatternDetailWork_CalculationOption(array $meisaiFormData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
    計算実施区分
  , 計算オプション_IfMinus
FROM WM_勤怠データ_DLパターン詳細 WITH(NOLOCK)
WHERE
  作成日時 = :createDateTime
  AND AspitId = :aspitId
  AND パターンCD = :patternCode
  AND 項目CD = :itemCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $meisaiFormData['hidCreateDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('patternCode', $meisaiFormData['hidPatternCode']);
        $stmt->bindIntValue('itemCode', $meisaiFormData['hidItemCode']);
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [W_抽出条件]レコード取得処理。
     * @param string $createDateTime [W_抽出条件].[作成日時]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCriteriaWork(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  作成日時
  , AspitID
  , パターンCD
  , DLファイル名
  , 圧縮形式
  , FcMode
  , 利用者区分
  , ユーザ企業CD
  , ユーザ店舗CD
  , ユーザID
  , オプション条件
FROM W_抽出条件 WITH(NOLOCK)
WHERE
  AspitId = :aspitId_1
  AND 作成日時 = :createDateTime_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        return $stmt->selectArrayData();
    }

    /**
     * [W_抽出条件_選択店舗]レコード取得処理。
     * @param string $createDateTime [W_抽出条件_選択店舗].[作成日時]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCriteriaTenpoWork(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  RIGHT('00000000' + CONVERT(VARCHAR,選択企業CD),8) + RIGHT('0000' + CONVERT(VARCHAR,選択店舗CD),4)
FROM W_抽出条件_選択店舗 WITH(NOLOCK)
WHERE
  AspitId = :aspitId_1
  AND 作成日時 = :createDateTime_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        return $stmt->selectFirstCol();
    }

    /**
     * [W_抽出条件_選択部署]レコード取得処理。
     * @param string $createDateTime [W_抽出条件_選択部署].[作成日時]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCriteriaBushoWork(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  RIGHT('00000000' + CONVERT(VARCHAR,選択企業CD),8) + RIGHT('0000' + CONVERT(VARCHAR,選択部署CD),4)
FROM W_抽出条件_選択部署 WITH(NOLOCK)
WHERE
  AspitId = :aspitId_1
  AND 作成日時 = :createDateTime_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        return $stmt->selectFirstCol();
    }

    /**
     * [W_抽出条件_選択管理区分]レコード取得処理。
     * @param string $createDateTime [W_抽出条件_選択管理区分].[作成日時]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCriteriaKanriKubunWork(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  RIGHT('00000000' + CONVERT(VARCHAR,選択企業CD),8) + RIGHT('00' + CONVERT(VARCHAR,選択管理区分),2)
FROM W_抽出条件_選択管理区分 WITH(NOLOCK)
WHERE
  AspitId = :aspitId_1
  AND 作成日時 = :createDateTime_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        return $stmt->selectFirstCol();
    }

    /**
     * [WM_勤怠データ_DLパターン詳細_計算式]レコード取得処理。
     *
     * @param array $meisaiFormData
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadPatternDetailWork_Calculation(array $meisaiFormData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
計算項目順
, 計算View項目名
, 計算入力値
, 計算演算子
, 左括弧
, 右括弧
FROM WM_勤怠データ_DLパターン詳細_計算式 WITH(NOLOCK)
WHERE
  作成日時 = :createDateTime
  AND AspitId = :aspitId
  AND パターンCD = :patternCode
  AND 項目CD = :itemCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $meisaiFormData['hidCreateDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('patternCode', $meisaiFormData['hidPatternCode']);
        $stmt->bindIntValue('itemCode', $meisaiFormData['hidItemCode']);
        return $stmt->selectArrayData();
    }

    //endregion

    //region ワーク登録処理

    /**
     * パターン詳細ワーク登録処理。
     *
     * @param array $criteria 検索条件
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadPatternDetailToWorkTable(array $criteria)
    {
        //[WM_勤怠データ_DLパターン]の登録処理（DELETE-INSERT）
        //[WM_勤怠データ_DLパターン]削除
        $this->logger->debug('Tbf201Dao->deleteDownloadPatternDetailWork：[WM_勤怠データ_DLパターン]削除');
        $this->deleteDownloadPatternWork($criteria['createDateTime'], $criteria['patternCode']);
        //[WM_勤怠データ_DLパターン]登録
        $this->logger->debug('Tbf201Dao->insertDownloadPatternWorkFromMaster：[WM_勤怠データ_DLパターン]登録');
        $this->insertDownloadPatternWorkFromMaster($criteria['createDateTime'], $criteria['patternCode']);
        //[WM_勤怠データ_DLパターン詳細]の登録処理（DELETE-INSERT）
        //[WM_勤怠データ_DLパターン詳細]削除
        $this->logger->debug('Tbf201Dao->deleteDownloadPatternDetailWork：[WM_勤怠データ_DLパターン詳細]削除');
        $this->deleteDownloadPatternDetailWork($criteria['createDateTime'], $criteria['patternCode'], '');
        //[WM_勤怠データ_DLパターン詳細]登録
        $this->logger->debug('Tbf201Dao->insertDownloadPatternDetailWorkFromMaster：[WM_勤怠データ_DLパターン詳細]登録');
        $this->insertDownloadPatternDetailWorkFromMaster($criteria['createDateTime'], $criteria['patternCode']);
        //[WM_勤怠データ_DLパターン詳細_計算式]の登録処理（DELETE-INSERT）
        //[WM_勤怠データ_DLパターン詳細_計算式]削除
        $this->logger->debug('Tbf201Dao->deleteDownloadPatternDetailCalculationWork：[WM_勤怠データ_DLパターン詳細_計算式]削除');
        $this->deleteDownloadPatternDetailCalculationWork($criteria['createDateTime'], $criteria['patternCode'], '');
        //[WM_勤怠データ_DLパターン詳細_計算式]登録
        $this->logger->debug('Tbf201Dao->insertDownloadPatternDetailCalculationWorkFromMaster：[WM_勤怠データ_DLパターン詳細_計算式]登録');
        $this->insertDownloadPatternDetailCalculationWorkFromMaster($criteria['createDateTime'], $criteria['patternCode']);
        $dao = new Tbf200Dao($this->info);
        //[W_抽出条件]の登録処理（DELETE-INSERT）
        //[W_抽出条件]の削除
        $this->logger->debug('Tbf200Dao->deleteCriteriaWork：[W_抽出条件]削除');
        $dao->deleteCriteriaWork($criteria['createDateTime']);
        //[W_抽出条件]登録
        $this->logger->debug('Tbf201Dao->insertCriteriaWorkFromMaster：[W_抽出条件]登録');
        $this->insertCriteriaWorkFromMaster($criteria);
        //[W_抽出条件_選択店舗]の登録処理（DELETE-INSERT）
        //[W_抽出条件_選択店舗]削除
        $this->logger->debug('Tbf201Dao->deleteCriteriaTenpoWork：[W_抽出条件_選択店舗]削除');
        $dao->deleteCriteriaTenpoWork($criteria['createDateTime']);
        if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
            //[W_抽出条件_選択店舗]登録
            $this->logger->debug('Tbf201Dao->insertCriteriaTenpoWorkFromMaster：[W_抽出条件_選択店舗]登録');
            $this->insertCriteriaTenpoWorkFromMaster($criteria['createDateTime'], $criteria['patternCode']);
        }
        //[W_抽出条件_選択部署]の登録処理（DELETE-INSERT）
        //[W_抽出条件_選択部署]削除
        $this->logger->debug('Tbf200Dao->deleteCriteriaBushoWork：[W_抽出条件_選択部署]削除');
        $dao->deleteCriteriaBushoWork($criteria['createDateTime']);
        //[W_抽出条件_選択部署]登録
        $this->logger->debug('Tbf201Dao->insertCriteriaBushoWorkFromMaster：[W_抽出条件_選択部署]登録');
        $this->insertCriteriaBushoWorkFromMaster($criteria['createDateTime'], $criteria['patternCode']);
        //[W_抽出条件_選択管理区分]の登録処理（DELETE-INSERT）
        //[W_抽出条件_選択管理区分]削除
        $this->logger->debug('Tbf200Dao->deleteCriteriaKanriKubunWork：[W_抽出条件_選択管理区分]削除');
        $dao->deleteCriteriaKanriKubunWork($criteria['createDateTime']);
        //[W_抽出条件_選択管理区分]登録
        $this->logger->debug('Tbf201Dao->insertCriteriaKanriKubunWorkFromMaster：[W_抽出条件_選択管理区分]登録');
        $this->insertCriteriaKanriKubunWorkFromMaster($criteria['createDateTime'], $criteria['patternCode']);
    }

    /**
     * [WM_勤怠データ_DLパターン]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $patternCode    [M_勤怠データ_DLパターン].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertDownloadPatternWorkFromMaster(string $createDateTime, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_勤怠データ_DLパターン (
作成日時
, AspitId
, パターンCD
, パターン名称
, 表示順
, 説明
, 出力形式
, ヘッダ出力有無
, DLファイル名
, 圧縮形式
, 画面表示フラグ
, DL対象
, 機能区分
, 企業CD
, 店舗CD
, 特定ユーザID
, 対象Viewテーブル名
, 区分
, 勤怠パターン
, 給与ｿﾌﾄCD
, 定期出力有無
, 出力間隔区分
, 毎月出力日
, 毎週出力曜日
, 出力時間
, 対象データ
, 抽出期間区分
, 抽出期間日数
, 空ファイル作成フラグ
, ファイル作成区分
, ファイル分割データ単位
)
SELECT
:createDateTime_1
, :aspitId_1
, M_勤怠データ_DLパターン.パターンCD
, M_勤怠データ_DLパターン.パターン名称
, 表示順
, 説明
, 出力形式
, ヘッダ出力有無
, DLファイル名
, 圧縮形式
, 画面表示フラグ
, DL対象
, 機能区分
, 企業CD
, 店舗CD
, 特定ユーザID
, 対象Viewテーブル名
, 区分
, 勤怠パターン
, 給与ｿﾌﾄCD
, CASE WHEN M_勤怠データ_定期出力設定.パターンCD IS NULL OR 機能区分 = 9 THEN 0 ELSE 1 END 定期出力有無
, ISNULL(出力間隔区分, 1) 出力間隔区分
, ISNULL(毎月出力日, 0) 毎月出力日
, ISNULL(毎週出力曜日, 0) 毎週出力曜日
, ISNULL(出力時間, '') 出力時間
, ISNULL(対象データ, CASE WHEN 区分 = 1 THEN 2 ELSE 1 END) 対象データ
, ISNULL(抽出期間区分, 1) 抽出期間区分
, ISNULL(抽出期間日数, 1) 抽出期間日数
, ISNULL(空ファイル作成フラグ, 0) 空ファイル作成フラグ
, ISNULL(ファイル作成区分, 1) ファイル作成区分
, ISNULL(ファイル分割データ単位, 0) ファイル分割データ単位
FROM M_勤怠データ_DLパターン WITH(NOLOCK)
  LEFT JOIN M_勤怠データ_定期出力設定 WITH(NOLOCK)
    ON M_勤怠データ_定期出力設定.パターンCD = M_勤怠データ_DLパターン.パターンCD
WHERE
  M_勤怠データ_DLパターン.パターンCD = :patternCode_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [WM_勤怠データ_DLパターン詳細]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $patternCode    [M_勤怠データ_DLパターン詳細].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertDownloadPatternDetailWorkFromMaster(string $createDateTime, string $patternCode): int
    {
        /** @noinspection SqlResolve 「sys」の警告回避の為 */
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_勤怠データ_DLパターン詳細 (
作成日時
, AspitId
, パターンCD
, 項目CD
, wk項目順
, ヘッダ項目名
, 対象View項目名
, 固定出力区分
, 固定出力内容
, 項目型
, システム項目型
, 出力桁数
, 出力小数点桁数
, 出力フォーマット
, フォーマット対象
, 変換区分
, 集計対象
, 端数処理表示フラグ
, 端数処理桁数
, 端数処理区分
, ソート優先順
, ソート方法
, 計算実施区分
, 計算オプション_IfMinus
)
SELECT
:createDateTime_1
, :aspitId_1
, M_勤怠データ_DLパターン詳細.パターンCD
, 項目CD
, 項目CD
, ヘッダ項目名
, 対象View項目名
, 固定出力区分
, 固定出力内容
, M_勤怠データ_DLパターン詳細.項目型
, (CASE sys.columns.system_type_id WHEN 56 THEN 0 WHEN 60 THEN 0 WHEN 106 THEN 0 WHEN 108 THEN 0 ELSE 1 END) AS システム項目型
, 出力桁数
, 出力小数点桁数
, 出力フォーマット
, ISNULL(MNT_DL項目設定_勤怠.項目型, 0) AS フォーマット対象
, 変換区分
, 集計対象
, 端数処理表示フラグ
, 端数処理桁数
, 端数処理区分
, ソート優先順
, ソート方法
, 計算実施区分
, 計算オプション_IfMinus
FROM M_勤怠データ_DLパターン詳細 WITH(NOLOCK)
  LEFT JOIN M_勤怠データ_DLパターン WITH(NOLOCK)
    ON M_勤怠データ_DLパターン.パターンCD = M_勤怠データ_DLパターン詳細.パターンCD
  LEFT JOIN sys.objects
    ON sys.objects.name = M_勤怠データ_DLパターン.対象Viewテーブル名
  LEFT JOIN sys.columns
    ON sys.columns.object_id = sys.objects.object_id
    AND sys.columns.name = M_勤怠データ_DLパターン詳細.対象View項目名
  LEFT JOIN MNT_DL項目設定_勤怠 WITH(NOLOCK)
    ON MNT_DL項目設定_勤怠.Viewﾃｰﾌﾞﾙ名 = M_勤怠データ_DLパターン.対象Viewテーブル名
    AND MNT_DL項目設定_勤怠.項目名 = M_勤怠データ_DLパターン詳細.対象View項目名
WHERE
  M_勤怠データ_DLパターン詳細.パターンCD = :patternCode_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [WM_勤怠データ_DLパターン詳細_計算式]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $patternCode    [M_勤怠データ_DLパターン詳細_計算式].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertDownloadPatternDetailCalculationWorkFromMaster(string $createDateTime, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_勤怠データ_DLパターン詳細_計算式 (
作成日時
, AspitId
, パターンCD
, 項目CD
, 計算項目順
, 計算View項目名
, 計算入力値
, 計算演算子
, 左括弧
, 右括弧
)
SELECT
:createDateTime_1
, :aspitId_1
, パターンCD
, 項目CD
, 計算項目順
, 計算View項目名
, 計算入力値
, 計算演算子
, 左括弧
, 右括弧
FROM M_勤怠データ_DLパターン詳細_計算式 WITH(NOLOCK)
WHERE
  M_勤怠データ_DLパターン詳細_計算式.パターンCD = :patternCode_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件]登録処理。
     *
     * @param array $criteria
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCriteriaWorkFromMaster(array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件 (
作成日時
, AspitID
, パターンCD
, DLファイル名
, 圧縮形式
, FcMode
, 利用者区分
, ユーザ企業CD
, ユーザ店舗CD
, ユーザID
, オプション条件
)
SELECT
:createDateTime_1
, :aspitId_1
, ISNULL(M_抽出条件.パターンCD, M_勤怠データ_DLパターン.パターンCD)
, ISNULL(M_抽出条件.DLファイル名, M_勤怠データ_DLパターン.DLファイル名)
, ISNULL(M_抽出条件.圧縮形式, M_勤怠データ_DLパターン.圧縮形式)
, ISNULL(M_抽出条件.FcMode, :fcmode_1)
, ISNULL(M_抽出条件.利用者区分, :workUserType_1)
, ISNULL(M_抽出条件.ユーザ企業CD, :workComCode_1)
, ISNULL(M_抽出条件.ユーザ店舗CD, :workBrcCode_1)
, ISNULL(M_抽出条件.ユーザID, :logonUserId_1)
, ISNULL(M_抽出条件.オプション条件, :optionCriteria_1)
FROM M_勤怠データ_DLパターン WITH(NOLOCK)
  LEFT JOIN M_抽出条件 WITH(NOLOCK)
    ON M_抽出条件.パターンCD = M_勤怠データ_DLパターン.パターンCD
    AND M_抽出条件.ProgramId = :programId_1
WHERE
  M_勤怠データ_DLパターン.パターンCD = :patternCode_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $criteria['createDateTime']);
        $stmt->bindIntValue('patternCode_1', $criteria['patternCode']);
        $stmt->bindStrValue('programId_1', $this->programId);
        $stmt->bindIntValue('fcmode_1', $criteria['fcmode']);
        $stmt->bindIntValue('workUserType_1', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workComCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workBrcCode_1', $this->getAspitSession()->workBrcCode());
        $stmt->bindStrValue('logonUserId_1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('optionCriteria_1', json_encode($criteria['optionCriteria']));
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択店舗]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $patternCode    [M_抽出条件_選択店舗].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCriteriaTenpoWorkFromMaster(string $createDateTime, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件_選択店舗 (
作成日時
, AspitID
, 選択企業CD
, 選択店舗CD
)
SELECT
:createDateTime_1
, :aspitId_1
, 選択企業CD
, 選択店舗CD
FROM M_抽出条件_選択店舗 WITH(NOLOCK)
WHERE
  M_抽出条件_選択店舗.パターンCD = :patternCode_1
  AND M_抽出条件_選択店舗.ProgramId = :programId_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindStrValue('programId_1', $this->programId);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択部署]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $patternCode    [M_抽出条件_選択部署].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCriteriaBushoWorkFromMaster(string $createDateTime, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件_選択部署 (
作成日時
, AspitID
, 選択企業CD
, 選択部署CD
)
SELECT
:createDateTime_1
, :aspitId_1
, 選択企業CD
, 選択部署CD
FROM M_抽出条件_選択部署 WITH(NOLOCK)
WHERE
  M_抽出条件_選択部署.パターンCD = :patternCode_1
  AND M_抽出条件_選択部署.ProgramId = :programId_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindStrValue('programId_1', $this->programId);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件_選択管理区分]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $patternCode    [M_抽出条件_選択管理区分].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCriteriaKanriKubunWorkFromMaster(string $createDateTime, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件_選択管理区分 (
作成日時
, AspitID
, 選択企業CD
, 選択管理区分
)
SELECT
:createDateTime_1
, :aspitId_1
, 選択企業CD
, 選択管理区分
FROM M_抽出条件_選択管理区分 WITH(NOLOCK)
WHERE
  M_抽出条件_選択管理区分.パターンCD = :patternCode_1
  AND M_抽出条件_選択管理区分.ProgramId = :programId_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindStrValue('programId_1', $this->programId);
        //INSERT実行
        return $stmt->executeSql();
    }

    //endregion

    //region ワーク更新処理

    /**
     * パターン詳細ワーク更新処理。
     *
     * @param array $criteria 検索条件
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkTableForDownloadPatternDetail(array $criteria)
    {
        $moveMotoStep = $criteria['moveMotoStep'];
        $dataKubun = $criteria['hidKubun'];
        if ($moveMotoStep === '3') {
            //ステップ3からの遷移時に実施
            $criteria += [
                'outputHeader' => '0',
            ];
            //[WM_勤怠データ_DLパターン]更新
            $this->logger->debug('Tbf201Dao->updateDownloadPatternWorkFromDetailSetting：[WM_勤怠データ_DLパターン]更新');
            $this->updateDownloadPatternWorkFromDetailSetting($criteria);
        }
        if ($moveMotoStep === '4') {
            //ステップ4からの遷移時に実施
            $criteria += [
                'outputSpan'             => '1',
                'outputSpanDateList'     => '0',
                'outputSpanWeekDateList' => '0',
                'outputTimeList_H'       => '',
                'targetDateRange'        => '1',
                'targetDateRangeList'    => '0',
                'emptyFileKubun'         => '0',
                'fileKubun'              => '1',
                'tenpoKubun'             => '0',
                'fixedTermOutput'        => '0',
            ];
            //対象データ
            switch ($dataKubun) {
                case Tbf200Controller::DL_PATTERN_KINTAI: //DLパターン区分：勤怠実績
                    $criteria += [
                        'employeeDataKubun' => '1',
                    ];
                    break;
                case Tbf200Controller::DL_PATTERN_PAID_HOLIDAY_MNG: // DLパターン区分：有休管理表情報
                    $criteria += [
                        'employeeDataKubun' => '3',
                    ];
                    break;
                case Tbf200Controller::DL_PATTERN_PAID_HOLIDAY_HST: // DLパターン区分：有休履歴一覧情報
                    $criteria += [
                        'employeeDataKubun' => '4',
                    ];
                    break;
                default://DLパターン区分：従業員情報
                    $criteria += [
                        'employeeDataKubun' => '2',
                    ];
                    break;
            }
            //出力時間
            if ($criteria['outputTimeList_H'] === '') {
                $criteria['outputTime'] = '';
            } else {
                $criteria['outputTime'] = $criteria['outputTimeList_H'] . ':' . $criteria['outputTimeList_M'];
            }
            //抽出期間日数
            if ($criteria['targetDateRange'] !== '3') {
                $criteria['targetDateRangeList'] = '0';
            }
            //[WM_勤怠データ_DLパターン]更新
            $this->logger->debug('Tbf201Dao->updateDownloadPatternWorkFromPeriodicOutputSetting：[WM_勤怠データ_DLパターン]更新');
            $this->updateDownloadPatternWorkFromPeriodicOutputSetting($criteria);
        }
        if ($moveMotoStep === '2' || $moveMotoStep === '3') {
            //ステップ2、ステップ3からの遷移時に実施
            //解除時
            for ($i = 0; $i < $criteria['hidPatternDetailListCnt']; $i++) {
                if ($criteria['hidMeisaiDeletedFlg_' . $i] === '1') {
                    //[WM_勤怠データ_DLパターン詳細]削除
                    $this->logger->debug('Tbf201Dao->deleteDownloadPatternDetailWork：[WM_勤怠データ_DLパターン詳細]削除');
                    $this->deleteDownloadPatternDetailWork($criteria['hidCreateDateTime'], $criteria['hidPatternCode'], $criteria['hidItemCode_' . $i]);
                    //[WM_勤怠データ_DLパターン詳細_計算式]削除
                    $this->logger->debug('Tbf201Dao->deleteDownloadPatternDetailCalculationWork：[WM_勤怠データ_DLパターン詳細_計算式]削除');
                    $this->deleteDownloadPatternDetailCalculationWork($criteria['hidCreateDateTime'], $criteria['hidPatternCode'], $criteria['hidItemCode_' . $i]);
                } else {
                    //[WM_勤怠データ_DLパターン詳細]更新
                    $this->logger->debug('Tbf201Dao->updateDownloadPatternDetailWork：[WM_勤怠データ_DLパターン詳細]更新');
                    $this->updateDownloadPatternDetailWork($criteria, $i);
                }
            }
            //追加時
            for ($i = 0; $i < $criteria['hidAddCount']; $i++) {
                //[WM_勤怠データ_DLパターン詳細]登録
                $this->logger->debug('Tbf201Dao->insertDownloadPatternDetailWorkForAdd：[WM_勤怠データ_DLパターン詳細]登録');
                $this->insertDownloadPatternDetailWorkForAdd($criteria, $i);
            }
        }
        if ($moveMotoStep === '2') {
            //ステップ2からの遷移時に実施
            //ソート
            //[WM_勤怠データ_DLパターン詳細_計算式]更新(ソート)
            $this->logger->debug('Tbf201Dao->updateDownloadPatternDetailWork_CalculationForSort：[WM_勤怠データ_DLパターン詳細_計算式]更新(ソート)');
            $this->updateDownloadPatternDetailWork_CalculationForSort($criteria['hidCreateDateTime'], $criteria['hidPatternCode']);
            //[WM_勤怠データ_DLパターン詳細]更新(ソート)
            //※ASPで項目CDを更新していたため、↓で項目CDを更新しているが、おそらく項目CDの更新はおかしい（影響範囲が不明のため、現状見送り）
            //項目CDの更新がなければ関数「updateDownloadPatternDetailWork_CalculationForSort」は不要
            $this->logger->debug('Tbf201Dao->updateDownloadPatternDetailWorkForSort：[WM_勤怠データ_DLパターン詳細]更新(ソート)');
            $this->updateDownloadPatternDetailWorkForSort($criteria['hidCreateDateTime'], $criteria['hidPatternCode']);
        }
        if ($moveMotoStep === '5') {
            //ステップ5からの遷移時に実施
            $criteria += [
                'employeeKubun_Shain'     => '0',
                'employeeKubun_Part'      => '0',
                'employeeKubun_Arbeit'    => '0',
                'employeeCode_To'         => '',
                'outputNoWork'            => '0',
                'dlTarget'                => '0',
                'dlTarget_Error'          => '0',
                'dlTarget_Modify'         => '0',
                'dlTarget_NotExistDakoku' => '0',
                'kigyo'                   => '0',
            ];
            $optionCriteria = [
                'kigyo'                   => $criteria['kigyo'],
                'displayTenpoKubun'       => $criteria['displayTenpoKubun'],
                'employeeKubun_Shain'     => $criteria['employeeKubun_Shain'],
                'employeeKubun_Part'      => $criteria['employeeKubun_Part'],
                'employeeKubun_Arbeit'    => $criteria['employeeKubun_Arbeit'],
                'retireeDisplay'          => $criteria['retireeDisplay'],
                'employeeCode_From'       => $criteria['employeeCode_From'],
                'employeeCode_To'         => $criteria['employeeCode_To'],
                'employeeCode_Method'     => $criteria['employeeCode_Method'],
                'employeeName'            => $criteria['employeeName'],
                'employeeName_Method'     => $criteria['employeeName_Method'],
                'outputNoWork'            => $criteria['outputNoWork'],
                'dlTarget'                => $criteria['dlTarget'],
                'dlTarget_Error'          => $criteria['dlTarget_Error'],
                'dlTarget_Modify'         => $criteria['dlTarget_Modify'],
                'dlTarget_NotExistDakoku' => $criteria['dlTarget_NotExistDakoku'],
                'existRecord_Tenpo'       => '0',
                'existRecord_Busho'       => '0',
                'existRecord_KanriKubun'  => '0',
                'filterUnused'            => '0',
            ];
            // DLパターン区分：有休管理表情報の場合、「有休取得状況」の値を追加
            if ($dataKubun === Tbf200Controller::DL_PATTERN_PAID_HOLIDAY_MNG) {
                $optionCriteria['filterUnused'] = $criteria['filterUnused'] ?? '0';
            }
            // DLパターン区分：有休履歴一覧情報の場合、画面「従業員コード」の値をセット
            if ($dataKubun === Tbf200Controller::DL_PATTERN_PAID_HOLIDAY_HST) {
                $optionCriteria['employeeCode_From'] = $criteria['employeeCode'];
                $optionCriteria['employeeCode_To'] = $criteria['employeeCode'];
            }

            $dao = new Tbf200Dao($this->info);
            //セレクトの情報を登録（※有休履歴一覧情報ではdisabledのため対象外）
            if ($dataKubun != Tbf200Controller::DL_PATTERN_PAID_HOLIDAY_HST) {
                //[W_抽出条件_選択店舗]削除
                $this->logger->debug('Tbf200Dao->deleteCriteriaTenpoWork：[W_抽出条件_選択店舗]削除');
                $dao->deleteCriteriaTenpoWork($criteria['hidCreateDateTime']);
                if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
                    if (!in_array('0', $criteria['tenpo'], true)) {
                        foreach ($criteria['tenpo'] as $tenpo) {
                            $kigyoCode = substr($tenpo, 0, 8);
                            $tenpoCode = substr($tenpo, -4);
                            //[W_抽出条件_選択店舗]登録
                            $this->logger->debug('Tbf200Dao->insertCriteriaTenpoWork：[W_抽出条件_選択店舗]登録');
                            $dao->insertCriteriaTenpoWork($kigyoCode, $tenpoCode, $criteria['hidCreateDateTime']);
                        }
                        $optionCriteria['existRecord_Tenpo'] = '1';
                    }
                }
                if ($criteria['busho'] !== '') {
                    //[W_抽出条件_選択部署]削除
                    $this->logger->debug('Tbf200Dao->deleteCriteriaBushoWork：[W_抽出条件_選択部署]削除');
                    $dao->deleteCriteriaBushoWork($criteria['hidCreateDateTime']);
                    if (!in_array('0', $criteria['busho'], true)) {
                        foreach ($criteria['busho'] as $busho) {
                            $kigyoCode = substr($busho, 0, 8);
                            $bushoCode = substr($busho, -4);
                            //[W_抽出条件_選択部署]登録
                            $this->logger->debug('Tbf200Dao->insertCriteriaBushoWork：[W_抽出条件_選択部署]登録');
                            $dao->insertCriteriaBushoWork($kigyoCode, $bushoCode, $criteria['hidCreateDateTime']);
                        }
                        $optionCriteria['existRecord_Busho'] = '1';
                    }
                }
                //[W_抽出条件_選択管理区分]削除
                $this->logger->debug('Tbf200Dao->deleteCriteriaKanriKubunWork：[W_抽出条件_選択管理区分]削除');
                $dao->deleteCriteriaKanriKubunWork($criteria['hidCreateDateTime']);
                $kanriKubunList = [];
                for ($i = 1; $i <= 3; $i++) {
                    if ($criteria['kanriKubun' . $i] !== '0') {
                        $kanriKubunList[] = $criteria['kanriKubun' . $i];
                    }
                }
                $kanriKubunList = array_unique($kanriKubunList);
                foreach ($kanriKubunList as $kanriKubun) {
                    $kigyoCode = substr($kanriKubun, 0, 8);
                    $kanriKubunCode = substr($kanriKubun, -2);
                    //[W_抽出条件_選択管理区分]の登録
                    $this->logger->debug('Tbf200Dao->insertCriteriaKanriKubunWork：[W_抽出条件_選択管理区分]登録');
                    $dao->insertCriteriaKanriKubunWork($kigyoCode, $kanriKubunCode, $criteria['hidCreateDateTime']);
                    $optionCriteria['existRecord_KanriKubun'] = '1';
                }
            }
            //[W_抽出条件]の削除
            $this->logger->debug('Tbf200Dao->deleteCriteriaWork：[W_抽出条件]削除');
            $dao->deleteCriteriaWork($criteria['hidCreateDateTime']);
            //[W_抽出条件]の登録
            $this->logger->debug('Tbf201Dao->insertCriteriaWorkFromFormData：[W_抽出条件]登録');
            $this->insertCriteriaWorkFromFormData($criteria, $optionCriteria);
        }
    }

    /**
     * [WM_勤怠データ_DLパターン]レコード削除処理。
     *
     * @param string $createDateTime [WM_勤怠データ_DLパターン].[作成日時]
     * @param string $patternCode    [WM_勤怠データ_DLパターン].[ﾊﾟﾀｰﾝCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteDownloadPatternWork(string $createDateTime, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_勤怠データ_DLパターン]
WHERE [dbo].[WM_勤怠データ_DLパターン].[AspitId] = :aspitId_1
AND [dbo].[WM_勤怠データ_DLパターン].[作成日時] = :createDateTime_1
AND [dbo].[WM_勤怠データ_DLパターン].[パターンCD] = :patternCode_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [WM_勤怠データ_DLパターン詳細]レコード削除処理。
     *
     * @param string $createDateTime [WM_給与連携DLﾊﾟﾀｰﾝ詳細].[作成日時]
     * @param string $patternCode    [WM_給与連携DLﾊﾟﾀｰﾝ詳細].[ﾊﾟﾀｰﾝCD]
     * @param string $itemCode       [WM_給与連携DLﾊﾟﾀｰﾝ詳細].[項目CD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteDownloadPatternDetailWork(string $createDateTime, string $patternCode, string $itemCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_勤怠データ_DLパターン詳細]
WHERE [dbo].[WM_勤怠データ_DLパターン詳細].[AspitId] = :aspitId_1
AND [dbo].[WM_勤怠データ_DLパターン詳細].[作成日時] = :createDateTime_1
AND [dbo].[WM_勤怠データ_DLパターン詳細].[パターンCD] = :patternCode_1
SQL;

        if ($itemCode !== '') {
            $sql .= ' AND [dbo].[WM_勤怠データ_DLパターン詳細].[項目CD] = :itemCode_1';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        if ($itemCode !== '') {
            $stmt->bindIntValue('itemCode_1', $itemCode);
        }
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [WM_勤怠データ_DLパターン詳細_計算式]レコード削除処理。
     *
     * @param string $createDateTime [WM_給与連携DLﾊﾟﾀｰﾝ詳細].[作成日時]
     * @param string $patternCode    [WM_給与連携DLﾊﾟﾀｰﾝ詳細].[ﾊﾟﾀｰﾝCD]
     * @param string $itemCode       [WM_給与連携DLﾊﾟﾀｰﾝ詳細].[項目CD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteDownloadPatternDetailCalculationWork(string $createDateTime, string $patternCode, string $itemCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_勤怠データ_DLパターン詳細_計算式]
WHERE [dbo].[WM_勤怠データ_DLパターン詳細_計算式].[AspitId] = :aspitId_1
AND [dbo].[WM_勤怠データ_DLパターン詳細_計算式].[作成日時] = :createDateTime_1
AND [dbo].[WM_勤怠データ_DLパターン詳細_計算式].[パターンCD] = :patternCode_1
SQL;

        if ($itemCode !== '') {
            $sql .= ' AND [dbo].[WM_勤怠データ_DLパターン詳細_計算式].[項目CD] = :itemCode_1';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        if ($itemCode !== '') {
            $stmt->bindIntValue('itemCode_1', $itemCode);
        }
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [WM_勤怠データ_DLパターン]レコード更新処理。（ステップ３：詳細設定画面の内容を更新）
     *
     * @param array $criteria
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateDownloadPatternWorkFromDetailSetting(array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_勤怠データ_DLパターン SET
パターン名称 = :downloadPatternName_1
, 説明 = :description_1
, 出力形式 = :outputType_1
, ヘッダ出力有無 = :outputHeader_1
, DLファイル名 = :downloadFileName_1
, 圧縮形式 = :pressType_1
, 画面表示フラグ = :useDownload_1
, DL対象 = :targetUser_1
WHERE
  WM_勤怠データ_DLパターン.AspitId = :aspitId_1
  AND WM_勤怠データ_DLパターン.作成日時 = :createDateTime_1
  AND WM_勤怠データ_DLパターン.パターンCD = :patternCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $criteria['hidCreateDateTime']);
        $stmt->bindIntValue('patternCode_1', $criteria['hidPatternCode']);
        $stmt->bindIntValue('outputType_1', $criteria['outputType']);
        $stmt->bindIntValue('outputHeader_1', $criteria['outputHeader']);
        $stmt->bindStrValue('downloadFileName_1', $criteria['downloadFileName']);
        $stmt->bindStrValue('downloadPatternName_1', $criteria['downloadPatternName']);
        $stmt->bindStrValue('description_1', $criteria['description']);
        $stmt->bindIntValue('pressType_1', $criteria['pressType']);
        $stmt->bindIntValue('useDownload_1', $criteria['useDownload']);
        $stmt->bindIntValue('targetUser_1', $criteria['targetUser']);
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [WM_勤怠データ_DLパターン]レコード更新処理。（ステップ４：定期出力設定画面の内容を更新）
     *
     * @param array $criteria
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateDownloadPatternWorkFromPeriodicOutputSetting(array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_勤怠データ_DLパターン SET
定期出力有無 = :fixedTermOutput_1
, 出力間隔区分 = :outputSpan_1
, 毎月出力日 = :outputSpanDateList_1
, 毎週出力曜日 = :outputSpanWeekDateList_1
, 出力時間 = :outputTime_1
, 対象データ = :employeeDataKubun_1
, 抽出期間区分 = :targetDateRange_1
, 抽出期間日数 = :targetDateRangeList_1
, 空ファイル作成フラグ = :emptyFileKubun_1
, ファイル作成区分 = :fileKubun_1
, ファイル分割データ単位 = :tenpoKubun_1
WHERE
  WM_勤怠データ_DLパターン.AspitId = :aspitId_1
  AND WM_勤怠データ_DLパターン.作成日時 = :createDateTime_1
  AND WM_勤怠データ_DLパターン.パターンCD = :patternCode_1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $criteria['hidCreateDateTime']);
        $stmt->bindIntValue('patternCode_1', $criteria['hidPatternCode']);
        $stmt->bindIntValue('tenpoKubun_1', $criteria['tenpoKubun']);
        $stmt->bindIntValue('fileKubun_1', $criteria['fileKubun']);
        $stmt->bindIntValue('emptyFileKubun_1', $criteria['emptyFileKubun']);
        $stmt->bindIntValue('fixedTermOutput_1', $criteria['fixedTermOutput']);
        $stmt->bindIntValue('outputSpan_1', $criteria['outputSpan']);
        $stmt->bindIntValue('employeeDataKubun_1', $criteria['employeeDataKubun']);
        $stmt->bindIntValue('targetDateRange_1', $criteria['targetDateRange']);
        $stmt->bindIntValue('outputSpanDateList_1', $criteria['outputSpanDateList']);
        $stmt->bindIntValue('outputSpanWeekDateList_1', $criteria['outputSpanWeekDateList']);
        $stmt->bindStrValue('outputTime_1', $criteria['outputTime']);
        $stmt->bindIntValue('targetDateRangeList_1', $criteria['targetDateRangeList']);
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [WM_勤怠データ_DLパターン詳細]レコード更新処理。
     *
     * @param array $criteria 検索条件
     * @param int   $idx      インデックス
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateDownloadPatternDetailWork(array $criteria, int $idx): int
    {
        //SQL構築
        $sql = ' UPDATE WM_勤怠データ_DLパターン詳細 SET';
        if ($criteria['moveMotoStep'] === '3') {
            //STEP3の場合は以下を更新
            $sql .= '  ヘッダ項目名 = :headerItemName_1';
            $sql .= ' ,項目型 = :itemType_1';
            $sql .= ' ,固定出力区分 = :fixOutputType_1';
            $sql .= ' ,固定出力内容 = :fixOutputValue_1';
            $sql .= ' ,出力桁数 = :outputDigit_1';
            $sql .= ' ,出力小数点桁数 = :outputDecimalDigit_1';
            $sql .= ' ,出力フォーマット = :outputFormat_1';
            $sql .= ' ,集計対象 = :summaryTarget_1';
            if ($criteria['hidFixOutputType_' . $idx] === '0') {
                $sql .= ' ,変換区分 = :convertKubun_1';
            }
            $sql .= ' ,端数処理桁数 = :fractionDigit_1';
            $sql .= ' ,端数処理区分 = :fractionKubun_1';
        } else {
            $sql .= ' wk項目順 = :wkItemOrder_1';
        }
        $sql .= ' WHERE AspitId = :aspitId_1';
        $sql .= ' AND 作成日時 = :createDateTime_1';
        $sql .= ' AND パターンCD = :patternCode_1';
        $sql .= ' AND 項目CD = :itemCode_1';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        //notEmptyとarray_key_existsの使い分けについて
        //　notEmpty：$criteriaに必ず含まれている項目についてはnotEmptyで値有無を判定
        //　array_key_exists：$criteriaに必ず含まれているとは限らない(チェックボックスや条件を満たした時のみ入力可能な)項目についてはarray_key_existsで項目有無を判定

        if ($criteria['moveMotoStep'] === '3') {
            //STEP3の場合は以下を更新
            //ヘッダ項目名
            $stmt->bindStrValue('headerItemName_1', $criteria['headerItemName_' . $idx]);
            //項目型
            if (array_key_exists('dataType_' . $idx, $criteria)) {
                $stmt->bindIntValue('itemType_1', $criteria['dataType_' . $idx]);
            } else {
                $stmt->bindIntValue('itemType_1', '0');
            }
            //固定出力区分
            if (array_key_exists('fixOutputType_' . $idx, $criteria)) {
                $stmt->bindIntValue('fixOutputType_1', $criteria['fixOutputType_' . $idx]);
            } else {
                $stmt->bindIntValue('fixOutputType_1', $criteria['hidFixOutputType_' . $idx]);
            }
            //固定出力内容
            if (array_key_exists('fixOutputType_' . $idx, $criteria)) {
                if ($criteria['fixOutputType_' . $idx] === '4') {
                    //固定出力区分が4(固定値)の場合
                    $stmt->bindStrValue('fixOutputValue_1', $criteria['fixOutputValue_' . $idx]);
                } else {
                    $stmt->bindStrValue('fixOutputValue_1', '');
                }
            } else {
                $stmt->bindStrValue('fixOutputValue_1', '');
            }
            //出力桁数
            if ($this->notEmpty($criteria['outputDigit_' . $idx])) {
                $stmt->bindIntValue('outputDigit_1', $criteria['outputDigit_' . $idx]);
            } else {
                $stmt->bindIntValue('outputDigit_1', '0');
            }
            //出力小数点桁数
            if ($this->notEmpty($criteria['outputDecimalDigit_' . $idx])) {
                $stmt->bindIntValue('outputDecimalDigit_1', $criteria['outputDecimalDigit_' . $idx]);
            } else {
                $stmt->bindIntValue('outputDecimalDigit_1', '0');
            }
            //出力フォーマット
            if (array_key_exists('formatTarget_' . $idx, $criteria)) {
                $stmt->bindIntValue('outputFormat_1', $criteria['formatTarget_' . $idx]);
            } else {
                $stmt->bindIntValue('outputFormat_1', '0');
            }
            //集計対象
            if (array_key_exists('summaryKubun_' . $idx, $criteria)) {
                $stmt->bindIntValue('summaryTarget_1', $criteria['summaryKubun_' . $idx]);
            } else {
                $stmt->bindIntValue('summaryTarget_1', '0');
            }
            if ($criteria['hidFixOutputType_' . $idx] === '0') {
                //固定出力区分が0(DB値)の場合
                //変換区分
                $stmt->bindStrValue('convertKubun_1', $criteria['convertKubun_' . $idx]);
            }
            //端数処理桁数
            if (array_key_exists('fractionDigit_' . $idx, $criteria)) {
                $stmt->bindIntValue('fractionDigit_1', $criteria['fractionDigit_' . $idx]);
            } else {
                $stmt->bindIntValue('fractionDigit_1', '0');
            }
            //端数処理区分
            if (array_key_exists('fractionKubun_' . $idx, $criteria)) {
                $stmt->bindIntValue('fractionKubun_1', $criteria['fractionKubun_' . $idx]);
            } else {
                $stmt->bindIntValue('fractionKubun_1', '0');
            }
        } else {
            //wk項目順
            if ($this->notEmpty($criteria['itemOrder_' . $idx])) {
                $stmt->bindDecValue('wkItemOrder_1', $criteria['itemOrder_' . $idx]);
            } else {
                $stmt->bindDecValue('wkItemOrder_1', '9999.99');
            }
        }
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $criteria['hidCreateDateTime']);
        $stmt->bindIntValue('patternCode_1', $criteria['hidPatternCode']);
        $stmt->bindIntValue('itemCode_1', $criteria['hidItemCode_' . $idx]);
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [WM_勤怠データ_DLパターン詳細]レコード登録処理。
     *
     * @param array $criteria 検索条件
     * @param int   $idx      インデックス
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertDownloadPatternDetailWorkForAdd(array $criteria, int $idx): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_勤怠データ_DLパターン詳細 (
作成日時
, AspitId
, パターンCD
, 項目CD
, wk項目順
, ヘッダ項目名
, 対象View項目名
, 固定出力区分
, 固定出力内容
, 項目型
, システム項目型
, 出力桁数
, 出力小数点桁数
, 出力フォーマット
, フォーマット対象
, 変換区分
, 集計対象
, 端数処理表示フラグ
, 端数処理桁数
, 端数処理区分
, ソート優先順
, ソート方法
, 計算実施区分
, 計算オプション_IfMinus
) VALUES (
:createDateTime_1
, :aspitId_1
, :patternCode_1
, :itemCode_1
, :wkItemOrder_1
, :viewItemName_1
, :viewItemName_2
, :fixOutputType_1
, :fixOutputValue_1
, :itemType_1
, :systemItemType_1
, 0
, 0
, 0
, :formatTarget_1
, ''
, 0
, :fractionDisplayKubun_1
, 0
, 0
, 0
, 0
, :formulaKubun
, 0
)
SQL;
        //既存＋追加のインデックスを取得
        $idxAll = $criteria['hidPatternDetailListCnt'] + $idx;

        //追加の項目名が未設定の場合は処理を抜ける
        if (!$this->notEmpty($criteria['hidItemNameAdd_' . $idxAll])) {
            return 0;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $criteria['hidCreateDateTime']);
        $stmt->bindIntValue('patternCode_1', $criteria['hidPatternCode']);
        $stmt->bindIntValue('itemCode_1', -1 - $idx);
        if ($this->notEmpty($criteria['itemOrder_' . $idxAll])) {
            $stmt->bindDecValue('wkItemOrder_1', $criteria['itemOrder_' . $idxAll]);
        } else {
            $stmt->bindDecValue('wkItemOrder_1', '999');
        }
        $stmt->bindStrValue('viewItemName_1', $criteria['hidViewItemNameAdd_' . $idxAll]);
        $stmt->bindStrValue('viewItemName_2', $criteria['hidItemNameAdd_' . $idxAll]);
        if ($this->notEmpty($criteria['hidItemTypeAdd_' . $idxAll])) {
            $stmt->bindIntValue('itemType_1', $criteria['hidItemTypeAdd_' . $idxAll]);
            $stmt->bindIntValue('systemItemType_1', $criteria['hidItemTypeAdd_' . $idxAll]);
        } else {
            $stmt->bindIntValue('itemType_1', '0');
            $stmt->bindIntValue('systemItemType_1', '0');
        }
        if ($this->notEmpty($criteria['hidFixOutputTypeAdd_' . $idxAll])) {
            $stmt->bindIntValue('fixOutputType_1', $criteria['hidFixOutputTypeAdd_' . $idxAll]);
        } else {
            $stmt->bindIntValue('fixOutputType_1', '0');
        }
        $stmt->bindStrValue('fixOutputValue_1', '');
        if ($this->notEmpty($criteria['hidFormatTargetAdd_' . $idxAll])) {
            $stmt->bindIntValue('formatTarget_1', $criteria['hidFormatTargetAdd_' . $idxAll]);
        } else {
            $stmt->bindIntValue('formatTarget_1', '0');
        }
        if ($this->notEmpty($criteria['hidFractionDisplayKubunAdd_' . $idxAll])) {
            $stmt->bindIntValue('fractionDisplayKubun_1', $criteria['hidFractionDisplayKubunAdd_' . $idxAll]);
        } else {
            $stmt->bindIntValue('fractionDisplayKubun_1', '0');
        }
        if ($criteria['hidFixOutputTypeAdd_' . $idxAll] === Tbf201Controller::FIXED_OUTPUT_KUBUN_FORMULA) {
            $stmt->bindIntValue('formulaKubun', '1');
        } else {
            $stmt->bindIntValue('formulaKubun', '0');
        }
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [WM_勤怠データ_DLパターン詳細_計算式]レコード更新処理。(ソート用)
     * @param string $createDateTime [WM_勤怠データ_DLパターン詳細_計算式].[作成日時]
     * @param string $patternCode    [WM_勤怠データ_DLパターン詳細_計算式].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateDownloadPatternDetailWork_CalculationForSort(string $createDateTime, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_勤怠データ_DLパターン詳細_計算式 SET
  項目CD = TMP_詳細.新項目CD
FROM WM_勤怠データ_DLパターン詳細_計算式
INNER JOIN (
  SELECT
     AspitId
     , 作成日時
     , パターンCD
     , RANK() OVER (ORDER BY wk項目順, 対象View項目名, 項目CD) 新項目CD
     , 項目CD 旧項目CD
  FROM WM_勤怠データ_DLパターン詳細 WITH(NOLOCK)
  WHERE
    AspitId = :aspitId_1
    AND 作成日時 = :createDateTime_1
    AND パターンCD = :patternCode_1
) TMP_詳細
  ON WM_勤怠データ_DLパターン詳細_計算式.AspitId = TMP_詳細.AspitId
  AND WM_勤怠データ_DLパターン詳細_計算式.作成日時 = TMP_詳細.作成日時
  AND WM_勤怠データ_DLパターン詳細_計算式.パターンCD = TMP_詳細.パターンCD
  AND WM_勤怠データ_DLパターン詳細_計算式.項目CD = TMP_詳細.旧項目CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [WM_勤怠データ_DLパターン詳細]レコード更新処理。(ソート用)
     *
     * @param string $createDateTime [WM_勤怠データ_DLパターン詳細].[作成日時]
     * @param string $patternCode    [WM_勤怠データ_DLパターン詳細].[ﾊﾟﾀｰﾝCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateDownloadPatternDetailWorkForSort(string $createDateTime, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_勤怠データ_DLパターン詳細 SET
  項目CD = TMP.項目順
  , wk項目順 = TMP.項目順
FROM (
  SELECT
    RANK() OVER (ORDER BY wk項目順, 対象View項目名, 項目CD) 項目順
    , AspitId
    , 作成日時
    , パターンCD
    , 項目CD
    , wk項目順
  FROM WM_勤怠データ_DLパターン詳細 WITH(NOLOCK)
  WHERE
    AspitId = :aspitId_1
    AND 作成日時 = :createDateTime_1
    AND パターンCD = :patternCode_1
) AS TMP
WHERE
  WM_勤怠データ_DLパターン詳細.AspitId = TMP.AspitId
  AND WM_勤怠データ_DLパターン詳細.作成日時 = TMP.作成日時
  AND WM_勤怠データ_DLパターン詳細.パターンCD = TMP.パターンCD
  AND WM_勤怠データ_DLパターン詳細.項目CD = TMP.項目CD
  AND WM_勤怠データ_DLパターン詳細.wk項目順 = TMP.wk項目順
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [WM_勤怠データ_DLパターン詳細]レコード更新処理。(計算実施区分、計算オプション_IfMinus)
     *
     * @param string $createDateTime    [WM_勤怠データ_DLパターン詳細].[作成日時]
     * @param string $patternCode       [WM_勤怠データ_DLパターン詳細].[ﾊﾟﾀｰﾝCD]
     * @param string $itemCode          [WM_勤怠データ_DLパターン詳細].[項目CD]
     * @param string $calcOptionDiv     [WM_勤怠データ_DLパターン詳細].[計算実施区分]
     * @param string $calcOptionIfMinus [WM_勤怠データ_DLパターン詳細].[計算オプション]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateDownloadPatternDetailWorkForCalcOption(string $createDateTime, string $patternCode, string $itemCode, string $calcOptionDiv, string $calcOptionIfMinus): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_勤怠データ_DLパターン詳細 SET
  計算実施区分 = :calcOptionDiv_1
  , 計算オプション_IfMinus = :calcOptionIfMinus_1
  FROM WM_勤怠データ_DLパターン詳細 WITH(NOLOCK)
  WHERE
    AspitId = :aspitId_1
    AND 作成日時 = :createDateTime_1
    AND パターンCD = :patternCode_1
    AND 項目CD = :itemCode_1

SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindIntValue('itemCode_1', $itemCode);
        $stmt->bindIntValue('calcOptionDiv_1', $calcOptionDiv);
        $stmt->bindIntValue('calcOptionIfMinus_1', $calcOptionIfMinus);
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [W_抽出条件]の登録処理。
     *
     * @param array $criteria
     * @param array $optionCriteria
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCriteriaWorkFromFormData(array $criteria, array $optionCriteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO W_抽出条件 (
作成日時
, AspitID
, パターンCD
, DLファイル名
, 圧縮形式
, FcMode
, 利用者区分
, ユーザ企業CD
, ユーザ店舗CD
, ユーザID
, オプション条件
)
SELECT
作成日時
, AspitID
, パターンCD
, DLファイル名
, 圧縮形式
, :fcmode_1
, :workUserType_1
, :workComCode_1
, :workBrcCode_1
, :logonUserId_1
, :optionCriteria_1
FROM WM_勤怠データ_DLパターン WITH(NOLOCK)
WHERE
  WM_勤怠データ_DLパターン.AspitId = :aspitId_1
  AND WM_勤怠データ_DLパターン.作成日時 = :createDateTime_1
  AND WM_勤怠データ_DLパターン.パターンCD = :patternCode_1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', $criteria['hidCreateDateTime']);
        $stmt->bindIntValue('patternCode_1', $criteria['hidPatternCode']);
        $stmt->bindIntValue('fcmode_1', $criteria['fcmode']);
        $stmt->bindIntValue('workUserType_1', $this->getAspitSession()->workUserType());
        $stmt->bindIntValue('workComCode_1', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('workBrcCode_1', $this->getAspitSession()->workBrcCode());
        $stmt->bindStrValue('logonUserId_1', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('optionCriteria_1', json_encode($optionCriteria));
        //INSERT実行
        return $stmt->executeSql();
    }

    //endregion

    //region パターン設定の更新処理

    /**
     * パターン設定の登録または更新処理。
     *
     * @param array $criteria 検索条件
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updatePattern(array $criteria)
    {
        //パターン詳細ワーク更新処理
        $this->logger->debug('Tbf201Dao->updateWorkTableForDownloadPatternDetail：パターン詳細ワーク更新処理');
        $this->updateWorkTableForDownloadPatternDetail($criteria);
        if ($criteria['shoriMode'] === self::SHORI_MODE_EDIT) {
            //編集
            //パターンCD取得
            $this->logger->debug('Tbf201Controller->updatePattern：パターン設定更新処理(編集モード)');
            $patternCode = $criteria['hidPatternCode'];
            //[M_勤怠データ_DLパターン]の更新処理
            $this->logger->debug('Tbf201Dao->updateDownloadPatternMaster：[M_勤怠データ_DLパターン]の更新処理');
            $this->updateDownloadPatternMaster($criteria, $patternCode);
        } else {
            //複写
            //パターンCD取得
            $this->logger->debug('Tbf201Controller->updatePattern：パターン設定更新処理(複写モード)');
            $this->logger->debug('Tbf201Dao->getPatternCode：パターンCD取得');
            $patternCode = $this->getPatternCode();
            //[M_勤怠データ_DLパターン]の登録処理
            $this->logger->debug('Tbf201Dao->insertDownloadPatternMaster：[M_勤怠データ_DLパターン]の登録処理');
            $this->insertDownloadPatternMaster($criteria, $patternCode);
        }
        //[M_勤怠データ_DLパターン詳細]の登録処理（DELETE-INSERT）
        //[M_勤怠データ_DLパターン詳細]削除
        $this->logger->debug('Tbf201Dao->deleteDownloadPatternDetailMaster：[M_勤怠データ_DLパターン詳細]削除');
        $this->deleteDownloadPatternDetailMaster($patternCode);
        //[M_勤怠データ_DLパターン詳細]登録
        $this->logger->debug('Tbf201Dao->insertDownloadPatternDetailMaster：[M_勤怠データ_DLパターン詳細]登録');
        $this->insertDownloadPatternDetailMaster($criteria, $patternCode);
        //[M_勤怠データ_DLパターン詳細_計算式]の登録処理（DELETE-INSERT）
        //[M_勤怠データ_DLパターン詳細_計算式]削除
        $this->logger->debug('Tbf201Dao->deleteDownloadPatternDetailCalculationMaster：[M_勤怠データ_DLパターン詳細_計算式]削除');
        $this->deleteDownloadPatternDetailCalculationMaster($patternCode);
        //[M_勤怠データ_DLパターン詳細_計算式]登録
        $this->logger->debug('Tbf201Dao->insertDownloadPatternDetailCalculationMaster：[M_勤怠データ_DLパターン詳細_計算式]登録');
        $this->insertDownloadPatternDetailCalculationMaster($criteria, $patternCode);
        //[M_勤怠データ_定期出力設定]の登録処理（DELETE-INSERT）
        //[M_勤怠データ_定期出力設定]削除
        $this->logger->debug('Tbf201Dao->deletePeriodicOutputSettingMaster：[M_勤怠データ_定期出力設定]削除');
        $this->deletePeriodicOutputSettingMaster($patternCode);
        //[M_勤怠データ_定期出力設定]登録
        $this->logger->debug('Tbf201Dao->insertPeriodicOutputSettingMaster：[M_勤怠データ_定期出力設定]登録');
        $this->insertPeriodicOutputSettingMaster($criteria, $patternCode);
        //[M_抽出条件]の登録処理（DELETE-INSERT）
        //[M_抽出条件]削除
        $this->logger->debug('Tbf201Dao->deleteCriteriaMaster：[M_抽出条件]削除');
        $this->deleteCriteriaMaster($patternCode);
        //[M_抽出条件]登録
        $this->logger->debug('Tbf201Dao->insertCriteriaMaster：[M_抽出条件]登録');
        $this->insertCriteriaMaster($criteria, $patternCode);
        //[M_抽出条件_選択店舗]の登録処理（DELETE-INSERT）
        //[M_抽出条件_選択店舗]削除
        $this->logger->debug('Tbf201Dao->deleteCriteriaTenpoMaster：[M_抽出条件_選択店舗]削除');
        $this->deleteCriteriaTenpoMaster($patternCode);
        //[M_抽出条件_選択店舗]登録
        $this->logger->debug('Tbf201Dao->insertCriteriaTenpoMaster：[M_抽出条件_選択店舗]登録');
        $this->insertCriteriaTenpoMaster($criteria, $patternCode);
        //[M_抽出条件_選択部署]の登録処理（DELETE-INSERT）
        //[M_抽出条件_選択部署]削除
        $this->logger->debug('Tbf201Dao->deleteCriteriaBushoMaster：[M_抽出条件_選択部署]削除');
        $this->deleteCriteriaBushoMaster($patternCode);
        //[M_抽出条件_選択部署]登録
        $this->logger->debug('Tbf201Dao->insertCriteriaBushoMaster：[M_抽出条件_選択部署]登録');
        $this->insertCriteriaBushoMaster($criteria, $patternCode);
        //[M_抽出条件_選択管理区分]の登録処理（DELETE-INSERT）
        //[M_抽出条件_選択管理区分]削除
        $this->logger->debug('Tbf201Dao->deleteCriteriaKanriKubunMaster：[M_抽出条件_選択管理区分]削除');
        $this->deleteCriteriaKanriKubunMaster($patternCode);
        //[M_抽出条件_選択管理区分]登録
        $this->logger->debug('Tbf201Dao->insertCriteriaKanriKubunMaster：[M_抽出条件_選択管理区分]登録');
        $this->insertCriteriaKanriKubunMaster($criteria, $patternCode);
    }

    /**
     * [M_勤怠データ_DLパターン詳細]レコード登録処理。
     *
     * @param array  $criteria    検索条件
     * @param string $patternCode [M_勤怠データ_DLパターン詳細].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertDownloadPatternDetailMaster(array $criteria, string $patternCode): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_勤怠データ_DLパターン詳細 (
パターンCD
, 項目CD
, ヘッダ項目名
, 対象View項目名
, 固定出力区分
, 固定出力内容
, 項目型
, 出力桁数
, 出力小数点桁数
, 出力フォーマット
, 変換区分
, 集計対象
, 端数処理表示フラグ
, 端数処理桁数
, 端数処理区分
, ソート優先順
, ソート方法
, 計算実施区分
, 計算オプション_IfMinus
, ﾕｰｻﾞID
, 更新日付
)
SELECT
:patternCode_1
, 項目CD
, ヘッダ項目名
, 対象View項目名
, 固定出力区分
, 固定出力内容
, 項目型
, 出力桁数
, 出力小数点桁数
, 出力フォーマット
, 変換区分
, 集計対象
, 端数処理表示フラグ
, 端数処理桁数
, 端数処理区分
, ソート優先順
, ソート方法
, 計算実施区分
, 計算オプション_IfMinus
, :userId_1
, :createDateTime_1
FROM WM_勤怠データ_DLパターン詳細 WITH(NOLOCK)
WHERE
  WM_勤怠データ_DLパターン詳細.AspitId = :aspitId_1
  AND WM_勤怠データ_DLパターン詳細.作成日時 = :createDateTime_2
  AND WM_勤怠データ_DLパターン詳細.パターンCD = :patternCode_2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindIntValue('patternCode_2', $criteria['hidPatternCode']);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_勤怠データ_DLパターン]から[パターンCD]を取得。（空き番を取得）
     *
     * @return string パターンCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getPatternCode(): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 パターンCD
FROM M_勤怠データ_DLパターン WITH(NOLOCK)
WHERE パターンCD >= :patternCode_1
ORDER BY パターンCD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode_1', self::MIN_PATTERN_CODE);
        $array = $stmt->selectFirstCol();
        if ($array) {
            $temp = self::MIN_PATTERN_CODE;
            foreach ($array as $patternCode) {
                if ($temp < $patternCode) {
                    break;
                } else {
                    $temp = $patternCode + 1;
                }
            }
            return strval($temp);
        } else {
            return self::MIN_PATTERN_CODE;
        }
    }

    /**
     * [M_勤怠データ_DLパターン]レコード登録処理。
     *
     * @param array  $criteria    検索条件
     * @param string $patternCode [M_勤怠データ_DLパターン].[パターンCD]（登録用）
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertDownloadPatternMaster(array $criteria, string $patternCode): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_勤怠データ_DLパターン (
パターンCD
, パターン名称
, 表示順
, 説明
, 出力形式
, ヘッダ出力有無
, DLファイル名
, 圧縮形式
, 画面表示フラグ
, DL対象
, 機能区分
, 企業CD
, 店舗CD
, 特定ユーザID
, 対象Viewテーブル名
, 区分
, 勤怠パターン
, 給与ｿﾌﾄCD
, ﾕｰｻﾞID
, 更新日付
)
SELECT
:patternCode_1
, パターン名称
, 0 表示順
, 説明
, 出力形式
, ヘッダ出力有無
, DLファイル名
, 圧縮形式
, 画面表示フラグ
, DL対象
, :fcmode_1 機能区分
, :kigyoCode_1 企業CD
, :tenpoCode_1 店舗CD
, :userId_1 特定ユーザID
, 対象Viewテーブル名
, 区分
, 勤怠パターン
, 0 給与ｿﾌﾄCD
, :userId_2
, :createDateTime_1
FROM WM_勤怠データ_DLパターン WITH(NOLOCK)
WHERE
  WM_勤怠データ_DLパターン.AspitId = :aspitId_1
  AND WM_勤怠データ_DLパターン.作成日時 = :createDateTime_2
  AND WM_勤怠データ_DLパターン.パターンCD = :patternCode_2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindIntValue('patternCode_2', $criteria['hidPatternCode']);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('userId_2', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        $stmt->bindIntValue('kigyoCode_1', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode_1', $aspitSession->workBrcCode());
        $stmt->bindIntValue('fcmode_1', $criteria['fcmode']);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_勤怠データ_DLパターン]レコード更新処理。
     *
     * @param array  $criteria
     * @param string $patternCode
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateDownloadPatternMaster(array $criteria, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_勤怠データ_DLパターン SET
パターン名称 = WM_勤怠データ_DLパターン.パターン名称
, 表示順 = WM_勤怠データ_DLパターン.表示順
, 説明 = WM_勤怠データ_DLパターン.説明
, 出力形式 = WM_勤怠データ_DLパターン.出力形式
, ヘッダ出力有無 = WM_勤怠データ_DLパターン.ヘッダ出力有無
, DLファイル名 = WM_勤怠データ_DLパターン.DLファイル名
, 圧縮形式 = WM_勤怠データ_DLパターン.圧縮形式
, 画面表示フラグ = WM_勤怠データ_DLパターン.画面表示フラグ
, DL対象 = WM_勤怠データ_DLパターン.DL対象
, 企業CD = WM_勤怠データ_DLパターン.企業CD
, 店舗CD = WM_勤怠データ_DLパターン.店舗CD
, 特定ユーザID = WM_勤怠データ_DLパターン.特定ユーザID
, 対象Viewテーブル名 = WM_勤怠データ_DLパターン.対象Viewテーブル名
, 区分 = WM_勤怠データ_DLパターン.区分
, 勤怠パターン = WM_勤怠データ_DLパターン.勤怠パターン
, 給与ｿﾌﾄCD = WM_勤怠データ_DLパターン.給与ｿﾌﾄCD
, ﾕｰｻﾞID = :userId
, 更新日付 = :createDateTime_1
FROM M_勤怠データ_DLパターン WITH(NOLOCK)
  INNER JOIN WM_勤怠データ_DLパターン WITH(NOLOCK)
    ON WM_勤怠データ_DLパターン.パターンCD = M_勤怠データ_DLパターン.パターンCD
WHERE
  WM_勤怠データ_DLパターン.AspitId = :aspitId
  AND WM_勤怠データ_DLパターン.作成日時 = :createDateTime_2
  AND WM_勤怠データ_DLパターン.パターンCD = :patternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [M_勤怠データ_DLパターン詳細_計算式]レコード登録処理。
     *
     * @param array  $criteria    検索条件
     * @param string $patternCode [M_勤怠データ_DLパターン詳細_計算式].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertDownloadPatternDetailCalculationMaster(array $criteria, string $patternCode): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_勤怠データ_DLパターン詳細_計算式 (
パターンCD
, 項目CD
, 計算項目順
, 計算View項目名
, 計算入力値
, 計算演算子
, 左括弧
, 右括弧
, ﾕｰｻﾞID
, 更新日付
)
SELECT
:patternCode_1
, 項目CD
, 計算項目順
, 計算View項目名
, 計算入力値
, 計算演算子
, 左括弧
, 右括弧
, :userId_1
, :createDateTime_1
FROM WM_勤怠データ_DLパターン詳細_計算式 WITH(NOLOCK)
WHERE
  WM_勤怠データ_DLパターン詳細_計算式.AspitId = :aspitId_1
  AND WM_勤怠データ_DLパターン詳細_計算式.作成日時 = :createDateTime_2
  AND WM_勤怠データ_DLパターン詳細_計算式.パターンCD = :patternCode_2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindIntValue('patternCode_2', $criteria['hidPatternCode']);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_勤怠データ_定期出力設定]レコード登録処理。
     *
     * @param array  $criteria    検索条件
     * @param string $patternCode [M_勤怠データ_定期出力設定].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPeriodicOutputSettingMaster(array $criteria, string $patternCode): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_勤怠データ_定期出力設定 (
パターンCD
, 出力間隔区分
, 毎月出力日
, 毎週出力曜日
, 出力時間
, 対象データ
, 抽出期間区分
, 抽出期間日数
, 空ファイル作成フラグ
, ファイル作成区分
, ファイル分割データ単位
, ﾕｰｻﾞID
, 更新日付
)
SELECT
:patternCode_1
, 出力間隔区分
, 毎月出力日
, 毎週出力曜日
, 出力時間
, 対象データ
, 抽出期間区分
, 抽出期間日数
, 空ファイル作成フラグ
, 0 ファイル作成区分
, ファイル分割データ単位
, :userId_1
, :createDateTime_1
FROM WM_勤怠データ_DLパターン WITH(NOLOCK)
WHERE
  WM_勤怠データ_DLパターン.AspitId = :aspitId_1
  AND WM_勤怠データ_DLパターン.作成日時 = :createDateTime_2
  AND WM_勤怠データ_DLパターン.パターンCD = :patternCode_2
  AND WM_勤怠データ_DLパターン.定期出力有無 = 1
SQL;
        //※[ファイル作成区分]は当面は0（「追記・上書き・別ファイル」のいずれでもない）とする

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindIntValue('patternCode_2', $criteria['hidPatternCode']);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_抽出条件]レコード登録処理。
     *
     * @param array  $criteria    検索条件
     * @param string $patternCode [M_抽出条件].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCriteriaMaster(array $criteria, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_抽出条件 (
ProgramId
, パターンCD
, DLファイル名
, 圧縮形式
, FcMode
, 利用者区分
, ユーザ企業CD
, ユーザ店舗CD
, ユーザID
, オプション条件
, 更新日付
)
SELECT
:programId
, :patternCode
, DLファイル名
, 圧縮形式
, FcMode
, 利用者区分
, ユーザ企業CD
, ユーザ店舗CD
, ユーザID
, オプション条件
, :createDateTime_1
FROM W_抽出条件 WITH(NOLOCK)
WHERE
  W_抽出条件.AspitId = :aspitId
  AND W_抽出条件.作成日時 = :createDateTime_2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('patternCode', $patternCode);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_抽出条件_選択店舗]レコード登録処理。
     *
     * @param array  $criteria    検索条件
     * @param string $patternCode [M_抽出条件_選択店舗].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCriteriaTenpoMaster(array $criteria, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_抽出条件_選択店舗 (
ProgramId
, パターンCD
, 選択企業CD
, 選択店舗CD
, ﾕｰｻﾞID
, 更新日付
)
SELECT
:programId
, :patternCode
, 選択企業CD
, 選択店舗CD
, :userId
, :createDateTime_1
FROM W_抽出条件_選択店舗 WITH(NOLOCK)
WHERE
  W_抽出条件_選択店舗.AspitId = :aspitId
  AND W_抽出条件_選択店舗.作成日時 = :createDateTime_2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_抽出条件_選択部署]レコード登録処理。
     *
     * @param array  $criteria    検索条件
     * @param string $patternCode [M_抽出条件_選択部署].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCriteriaBushoMaster(array $criteria, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_抽出条件_選択部署 (
ProgramId
, パターンCD
, 選択企業CD
, 選択部署CD
, ﾕｰｻﾞID
, 更新日付
)
SELECT
:programId
, :patternCode
, 選択企業CD
, 選択部署CD
, :userId
, :createDateTime_1
FROM W_抽出条件_選択部署 WITH(NOLOCK)
WHERE
  W_抽出条件_選択部署.AspitId = :aspitId
  AND W_抽出条件_選択部署.作成日時 = :createDateTime_2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_抽出条件_選択管理区分]レコード登録処理。
     *
     * @param array  $criteria    検索条件
     * @param string $patternCode [M_抽出条件_選択管理区分].[パターンCD]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCriteriaKanriKubunMaster(array $criteria, string $patternCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_抽出条件_選択管理区分 (
ProgramId
, パターンCD
, 選択企業CD
, 選択管理区分
, ﾕｰｻﾞID
, 更新日付
)
SELECT
:programId
, :patternCode
, 選択企業CD
, 選択管理区分
, :userId
, :createDateTime_1
FROM W_抽出条件_選択管理区分 WITH(NOLOCK)
WHERE
  W_抽出条件_選択管理区分.AspitId = :aspitId
  AND W_抽出条件_選択管理区分.作成日時 = :createDateTime_2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //INSERT実行
        return $stmt->executeSql();
    }

    //endregion

    //region [M_勤怠データ_DL未使用パターン]の更新処理

    /**
     * [M_勤怠データ_DL未使用パターン]の更新処理。
     *
     * @param array $meisaiFormData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateDisablePatternList(array $meisaiFormData)
    {
        //[M_勤怠データ_DL未使用パターン]の更新処理（DELETE-INSERT）
        //[M_勤怠データ_DL未使用パターン]削除
        $this->logger->debug('Tbf201Dao->deleteDisablePatternList：[M_勤怠データ_DL未使用パターン]削除');
        $this->deleteDisablePatternList();
        //登録対象のパターンCDを取得する
        $patternCodeList = [];
        for ($i = 0; $i < (int)$meisaiFormData['meisaiCount']; $i++) {
            if (!$meisaiFormData['useDownload_' . $i]) {
                $patternCodeList[] = $meisaiFormData['hidPatternCode_' . $i];
            }
        }
        if ($patternCodeList) {
            //[M_勤怠データ_DL未使用パターン]登録
            $this->logger->debug('Tbf201Dao->insertDisablePatternList：[M_勤怠データ_DL未使用パターン]登録');
            $this->insertDisablePatternList($patternCodeList);
        }
    }

    /**
     * [M_勤怠データ_DL未使用パターン]レコード削除処理。
     *
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteDisablePatternList(): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_勤怠データ_DL未使用パターン]
WHERE [dbo].[M_勤怠データ_DL未使用パターン].[企業CD] = :kigyoCode
AND [dbo].[M_勤怠データ_DL未使用パターン].[ﾕｰｻﾞID] = :userId
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());

        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [M_勤怠データ_DL未使用パターン]レコード登録処理。
     *
     * @param array $patternCodeList
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertDisablePatternList(array $patternCodeList): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_勤怠データ_DL未使用パターン]
([パターンCD]
,[企業CD]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 [パターンCD]
,:kigyoCode AS 企業CD
,:userId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
FROM [M_勤怠データ_DLパターン] WITH(NOLOCK)
SQL;

        $parameterList = [];
        $suffixList = [];
        for ($idx = 0; $idx < count($patternCodeList); $idx++) {
            $suffix = str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $suffixList[$idx] = $suffix;
            $parameterList[] = ':patternCode_' . $suffix;
        }
        $sql .= ' WHERE [パターンCD] IN (' . implode(',', $parameterList) . ')';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        for ($idx = 0; $idx < count($patternCodeList); $idx++) {
            $suffix = $suffixList[$idx];
            $parameter = ':patternCode_' . $suffix;
            $stmt->bindIntValue($parameter, $patternCodeList[$idx]);
        }
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));


        //INSERT実行
        return $stmt->executeSql();
    }

    //endregion

    //region 計算式設定情報の更新処理

    /**
     * 計算式設定情報の更新処理。
     *
     * @param array $meisaiFormData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkFormula(array $meisaiFormData)
    {
        //[WM_勤怠データ_DLパターン詳細_計算式]の更新処理（DELETE-INSERT）
        //[WM_勤怠データ_DLパターン詳細_計算式]削除
        $this->logger->debug('Tbf201Dao->deleteDownloadPatternDetailCalculationWork：[WM_勤怠データ_DLパターン詳細_計算式]削除');
        $this->deleteDownloadPatternDetailCalculationWork($meisaiFormData['hidCreateDateTime'], $meisaiFormData['hidPatternCode'], $meisaiFormData['hidItemCode']);

        for ($colIndex = 1; $colIndex <= self::MAX_COL_INDEX; $colIndex++) {
            //計算入力値が非活性の場合、規定値をセット
            $meisaiFormData += ['calculationInput_' . $colIndex => '0'];
            $formulaData = [];
            $formulaData['計算項目順'] = $colIndex;
            $formulaData['計算View項目名'] = $meisaiFormData['calculationItemName_' . $colIndex];
            $formulaData['計算入力値'] = $meisaiFormData['calculationInput_' . $colIndex];
            $formulaData['計算演算子'] = $meisaiFormData['operator_' . $colIndex];
            $formulaData['左括弧'] = $meisaiFormData['leftBracket_' . $colIndex];
            $formulaData['右括弧'] = $meisaiFormData['rightBracket_' . $colIndex];
            if (!$meisaiFormData['calculationItemName_' . ($colIndex + 1)]) {
                //次の計算View項目名が空白の場合、計算演算子は「なし」とする
                $formulaData['計算演算子'] = '0';
            }
            if ($formulaData['計算View項目名']) {
                //計算View項目名が空白でない場合、[WM_勤怠データ_DLパターン詳細_計算式]登録
                $this->logger->debug('Tbf201Dao->insertDownloadPatternDetailCalculationWorkFromFormData：[WM_勤怠データ_DLパターン詳細_計算式]登録');
                $this->insertDownloadPatternDetailCalculationWorkFromFormData($meisaiFormData, $formulaData);
            } else {
                break;
            }
        }
    }

    /**
     * [WM_勤怠データ_DLパターン詳細_計算式]レコード登録処理。
     *
     * @param array $meisaiFormData
     * @param array $formulaData
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertDownloadPatternDetailCalculationWorkFromFormData(array $meisaiFormData, array $formulaData): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_勤怠データ_DLパターン詳細_計算式 (
作成日時
, AspitId
, パターンCD
, 項目CD
, 計算項目順
, 計算View項目名
, 計算入力値
, 計算演算子
, 左括弧
, 右括弧
) VALUES (
:createDateTime
, :aspitId
, :patternCode
, :itemCode
, :calculationOrder
, :calculationItemName
, :calculationInput
, :operator
, :leftBracket
, :rightBracket
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $meisaiFormData['hidCreateDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('patternCode', $meisaiFormData['hidPatternCode']);
        $stmt->bindIntValue('itemCode', $meisaiFormData['hidItemCode']);
        $stmt->bindIntValue('calculationOrder', $formulaData['計算項目順']);
        $stmt->bindStrValue('calculationItemName', $formulaData['計算View項目名']);
        $stmt->bindDecValue('calculationInput', $formulaData['計算入力値']);
        $stmt->bindIntValue('operator', $formulaData['計算演算子']);
        $stmt->bindIntValue('leftBracket', $formulaData['左括弧']);
        $stmt->bindIntValue('rightBracket', $formulaData['右括弧']);
        //INSERT実行
        return $stmt->executeSql();
    }

    //endregion
}
