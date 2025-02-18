<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use DateTimeImmutable;


/**
 * 「パターン設定」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・以下のURLを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239310 - コーディング規約/SQL
 *
 * @category DataAccessObject
 * @version  Rev 25.2.5   V2A9-1011 売上報告メールの機能追加（s-1302） 新規作成 by 川上
 */
class Tmfj60Dao extends BaseAspitFoodDao
{
    //region 定数

    //処理モード
    /** @var string 処理モード：編集 */
    const SHORI_MODE_EDIT = '1';
    /** @var string 処理モードテキスト：編集 */
    const SHORI_MODE_EDIT_TEXT = '(編集)';
    /** @var string 処理モード：複写 */
    const SHORI_MODE_COPY = '2';
    /** @var string 処理モードテキスト：複写 */
    const SHORI_MODE_COPY_TEXT = '(複写)';
    /** @var string 処理モード：削除 */
    const SHORI_MODE_DELETE = '3';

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

    //region index等での利用を想定したサンプルメソッド群

    /**
     * 店舗リストの存在チェック処理。
     *
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]レコード取得処理。
     *
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPatternList(): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
  CASE WHEN ﾕｰｻﾞID = :userId AND 企業CD <> 0 THEN 1 ELSE 0 END AS 編集可否フラグ
  , M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターン名称
  , M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.出力単位区分
  , M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.企業CD
  , M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターンCD
  , M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.説明
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ WITH(NOLOCK)
SQL;
        $sql .= ' WHERE M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.企業CD IN (0,:kigyoCode)';
        $sql .= ' ORDER BY';
        $sql .= '  M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.企業CD DESC';
        $sql .= '  , M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターン名称';
        $sql .= '  , M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターンCD';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        return $stmt->selectArrayData();
    }
    //endregion

    //region getメソッドでの利用を想定したサンプルメソッド
    /**
     * DBシステム日時の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return DateTimeImmutable DBシステム日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDatabaseTime(): DateTimeImmutable
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 FORMAT(GETDATE(), 'yyyy/MM/dd HH:mm:ss.fff') AS currentDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        try {
            //単一項目取得
            return date_create_immutable($stmt->selectFirstData());
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region loadSelectingItem関連のサンプルメソッド群

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]レコード取得処理。
     *
     * @param string $patternCode [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ].[パターンCD]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException 他ユーザから削除されていたなどでレコードが取得できなかった場合
     */
    public function selectPatternMasterForItemSelect(string $patternCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  パターン名称
  , 出力単位区分
  , 出力形式
  , 対象Viewﾃｰﾌﾞﾙ名
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
  パターンCD = :patternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode', $patternCode);
        return $stmt->selectFirstRow();
    }

    /**
     * [M_DL項目設定]レコード取得処理。
     * 選択元項目リストを取得する。
     *TODO:仮でVB_勤怠データDL_勤怠
     * @param string $viewName VIEW名称
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectItemList(string $viewName): array
    {
        /** @noinspection SqlResolve 「sys」の警告回避の為 */
        //SQL構築
        $sql = <<<SQL
SELECT
  2 AS 項目区分
  , '固定文字列' AS 項目名
  , 1 AS 項目型
  , 0 AS column_id
  , 1 AS ﾌｫｰﾏｯﾄ対象
  , 1 AS ソート用
  , 0 AS 端数処理表示フラグ
UNION
SELECT
  3 AS 項目区分
  , '計算式' AS 項目名
  , 0 AS 項目型
  , 0 AS column_id
  , 0 AS ﾌｫｰﾏｯﾄ対象
  , 2 AS ソート用
  , 1 AS 端数処理表示フラグ
UNION
SELECT
  1 AS 項目区分
  , sys.columns.name AS 項目名
  , (CASE sys.columns.system_type_id WHEN 56 THEN 0 WHEN 60 THEN 0 WHEN 106 THEN 0 WHEN 108 THEN 0 ELSE 1 END) AS 項目型
  , sys.columns.column_id
  , M_DL項目設定.項目型 AS ﾌｫｰﾏｯﾄ対象
  , 3 AS ソート用
  , (CASE WHEN sys.columns.system_type_id = 60 OR (sys.columns.system_type_id = 108 AND sys.columns.scale > 0) THEN 1 ELSE 0 END) AS  端数処理表示フラグ
FROM sys.columns
  LEFT JOIN sys.objects
    ON sys.objects.object_id = sys.columns.object_id
  LEFT JOIN M_DL項目設定 WITH(NOLOCK)
    ON M_DL項目設定.ﾃｰﾌﾞﾙ名 = sys.objects.name
    AND M_DL項目設定.項目名 = sys.columns.name
WHERE
  sys.objects.name = :viewName
  AND sys.columns.name <> '作成日時'
  AND sys.columns.name <> 'AspitID'
  AND sys.columns.name <> 'ﾕｰｻﾞID'
SQL;
        //TODO：要らない項目を除く条件
        switch ($viewName) {
            case 'VB_勤怠データDL_勤怠':
                $sql .= ' AND sys.columns.name <> \'遅刻時間\'';
                break;
            case 'VB_勤怠データDL_勤怠集計_六適用区分':
                $sql .= ' AND sys.columns.name <> \'遅刻時間_基本\'';
                break;
        }
        $sql .= ' ORDER BY ソート用, column_id';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('viewName', $viewName);
        return $stmt->selectArrayData();
    }

    //endregion

    //region loadDetailSetting関連のメソッド群

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表]レコード取得処理。
     *
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDataConvertKubun(): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 変換区分
,変換区分名
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_変換区分表 WITH(NOLOCK)
WHERE 企業CD = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        return $stmt->selectKeyValueData();
    }

    //endregion

    //region loadLayerFormulaSetting関連のメソッド群

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]レコード取得処理。
     *
     * @param array $meisaiFormData
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPatternDetailWork_Calculation(array $meisaiFormData): array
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
FROM WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式 WITH(NOLOCK)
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

    /**
     * 計算View項目リスト取得処理。
     *TODO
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
       M_DL項目設定.項目名
     FROM M_DL項目設定 WITH(NOLOCK)
     WHERE 項目名 NOT IN (
       '遅刻時間'
       , '早退時間'
       , '交通費ｻﾌﾞ'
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
     * 計算式設定情報の更新処理。
     *
     * @param array $meisaiFormData
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkFormula(array $meisaiFormData)
    {
        //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]の更新処理（DELETE-INSERT）
        //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]削除
        $this->logger->debug('Tmfj60Dao->deletePatternDetailCalculationWork：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]削除');
        $this->deletePatternDetailCalculationWork($meisaiFormData['hidCreateDateTime'], $meisaiFormData['hidPatternCode'], $meisaiFormData['hidItemCode']);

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
                //計算View項目名が空白でない場合、[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]登録
                $this->logger->debug('Tmfj60Dao->insertPatternDetailCalculationWorkFromFormData：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]登録');
                $this->insertPatternDetailCalculationWorkFromFormData($meisaiFormData, $formulaData);
            } else {
                break;
            }
        }
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]レコード登録処理。
     *
     * @param array $meisaiFormData
     * @param array $formulaData
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPatternDetailCalculationWorkFromFormData(array $meisaiFormData, array $formulaData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式 (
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
        $stmt->executeSql();
    }

    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * パターン詳細ワーク登録処理。
     *
     * @param array $criteria 検索条件
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPatternDetailToWorkTable(array $criteria)
    {
        //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]の登録処理（DELETE-INSERT）
        //削除
        $this->logger->debug('Tmfj60Dao->deletePatternWork：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]削除');
        $this->deletePatternWork($criteria['createDateTime'], $criteria['patternCode']);
        //登録
        $this->logger->debug('Tmfj60Dao->insertPatternWorkFromMaster：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]登録');
        $this->insertPatternWorkFromMaster($criteria['createDateTime'], $criteria['patternCode']);

        //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]の登録処理（DELETE-INSERT）
        //削除
        $this->logger->debug('Tmfj60Dao->deletePatternDetailWork：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]削除');
        $this->deletePatternDetailWork($criteria['createDateTime'], $criteria['patternCode'], '');
        //登録
        $this->logger->debug('Tmfj60Dao->insertPatternDetailWorkFromMaster：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]登録');
        $this->insertPatternDetailWorkFromMaster($criteria['createDateTime'], $criteria['patternCode']);

        //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]の登録処理（DELETE-INSERT）
        //削除
        $this->logger->debug('Tmfj60Dao->deletePatternDetailCalculationWork：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]削除');
        $this->deletePatternDetailCalculationWork($criteria['createDateTime'], $criteria['patternCode'], '');
        //登録
        $this->logger->debug('Tmfj60Dao->insertPatternDetailCalculationWorkFromMaster：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]登録');
        $this->insertPatternDetailCalculationWorkFromMaster($criteria['createDateTime'], $criteria['patternCode']);

        //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]の登録処理（DELETE-INSERT）
        //削除
        $this->logger->debug('Tmfj60Dao->deleteCriteriaTenpoWork：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]削除');
        $this->deleteCriteriaTenpoWork($criteria['createDateTime']);
        //登録
        $this->logger->debug('Tmfj60Dao->insertCriteriaTenpoWorkFromMaster：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]登録');
        $this->insertCriteriaTenpoWorkFromMaster($criteria['createDateTime'], $criteria['patternCode']);
    }


    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]レコード削除処理。
     *
     * @param string $createDateTime [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ].[作成日時]
     * @param string $patternCode    [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deletePatternWork(string $createDateTime, string $patternCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]
WHERE [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ].[AspitId] = :aspitId
AND [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ].[作成日時] = :createDateTime
AND [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ].[パターンCD] = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternCode', $patternCode);
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $patternCode    [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPatternWorkFromMaster(string $createDateTime, string $patternCode)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ (
作成日時
, AspitId
, パターンCD
, パターン名称
, 出力単位区分
, 説明
, 企業CD
, 対象Viewﾃｰﾌﾞﾙ名
, 出力形式
, 明細順区分
, 小数出力ﾌﾗｸﾞ
, 総合計出力ﾌﾗｸﾞ
)
SELECT
:createDateTime
, :aspitId
, パターンCD
, パターン名称
, 出力単位区分
, 説明
, 企業CD
, 対象Viewﾃｰﾌﾞﾙ名
, 出力形式
, 明細順区分
, 小数出力ﾌﾗｸﾞ
, 総合計出力ﾌﾗｸﾞ
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
  M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターンCD = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternCode', $patternCode);
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]レコード削除処理。
     *
     * @param string $createDateTime [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[作成日時]
     * @param string $patternCode    [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[パターンCD]
     * @param string $itemCode       [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[項目CD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deletePatternDetailWork(string $createDateTime, string $patternCode, string $itemCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]
WHERE [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[AspitId] = :aspitId
AND [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[作成日時] = :createDateTime
AND [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[パターンCD] = :patternCode
SQL;

        if ($itemCode !== '') {
            $sql .= ' AND [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[項目CD] = :itemCode';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternCode', $patternCode);
        if ($itemCode !== '') {
            $stmt->bindIntValue('itemCode', $itemCode);
        }
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]登録処理。
     *TODO:ビュー関連、項目
     * @param string $createDateTime 作成日時
     * @param string $patternCode    [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPatternDetailWorkFromMaster(string $createDateTime, string $patternCode)
    {
        /** @noinspection SqlResolve 「sys」の警告回避の為 */
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細 (
作成日時
, AspitId
, パターンCD
, 項目CD
, wk項目順
, 項目区分
, ヘッダ項目名
, 対象View項目名
, 変換区分
, 接尾語
, 端数処理桁数
, 端数処理区分
)
SELECT
:createDateTime
, :aspitId
, M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.パターンCD
, 項目CD
, 項目CD
, 項目区分
, ヘッダ項目名
, 対象View項目名
, 変換区分
, 接尾語
, 端数処理桁数
, 端数処理区分
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細 WITH(NOLOCK)
  LEFT JOIN M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ WITH(NOLOCK)
    ON M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターンCD = M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.パターンCD
  LEFT JOIN sys.objects
    ON sys.objects.name = M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.対象Viewﾃｰﾌﾞﾙ名
  LEFT JOIN sys.columns
    ON sys.columns.object_id = sys.objects.object_id
    AND sys.columns.name = M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.対象View項目名
WHERE
  M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.パターンCD = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternCode', $patternCode);
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]レコード削除処理。
     *
     * @param string $createDateTime [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[作成日時]
     * @param string $patternCode    [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[パターンCD]
     * @param string $itemCode       [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[項目CD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deletePatternDetailCalculationWork(string $createDateTime, string $patternCode, string $itemCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]
WHERE [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[AspitId] = :aspitId
AND [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[作成日時] = :createDateTime
AND [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[パターンCD] = :patternCode
SQL;

        if ($itemCode !== '') {
            $sql .= ' AND [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[項目CD] = :itemCode';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternCode', $patternCode);
        if ($itemCode !== '') {
            $stmt->bindIntValue('itemCode', $itemCode);
        }
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $patternCode    [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPatternDetailCalculationWorkFromMaster(string $createDateTime, string $patternCode)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式 (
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
:createDateTime
, :aspitId
, パターンCD
, 項目CD
, 計算項目順
, 計算View項目名
, 計算入力値
, 計算演算子
, 左括弧
, 右括弧
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式 WITH(NOLOCK)
WHERE
  M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式.パターンCD = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternCode', $patternCode);
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]レコード削除処理。
     *
     * @param string $createDateTime [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteCriteriaTenpoWork(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]
WHERE [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗].[AspitID] = :aspitId
AND [dbo].[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗].[作成日時] = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //DELETE実行
        return $stmt->executeSql();
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $patternCode    [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCriteriaTenpoWorkFromMaster(string $createDateTime, string $patternCode)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗 (
作成日時
, AspitID
, 選択企業CD
, 選択店舗CD
)
SELECT
:createDateTime
, :aspitId
, 選択企業CD
, 選択店舗CD
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗 WITH(NOLOCK)
WHERE
  M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗.パターンCD = :patternCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternCode', $patternCode);
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * パターン詳細ワーク更新処理。
     *
     * @param array $criteria 検索条件
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkTableForPatternDetail(array $criteria)
    {
        $moveMotoStep = $criteria['moveMotoStep'];
        if ($moveMotoStep === '3') {
            //ステップ3からの遷移時に実施
            //TODO
        }
        if ($moveMotoStep === '2' || $moveMotoStep === '3') {
            //ステップ2、ステップ3からの遷移時に実施
            //解除時
            for ($i = 0; $i < $criteria['hidPatternDetailListCnt']; $i++) {
                if ($criteria['hidMeisaiDeletedFlg_' . $i] === '1') {
                    //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]削除
                    $this->logger->debug('Tmfj60Dao->deletePatternDetailWork：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]削除');
                    $this->deletePatternDetailWork($criteria['hidCreateDateTime'], $criteria['hidPatternCode'], $criteria['hidItemCode_' . $i]);
                    //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]削除
                    $this->logger->debug('Tmfj60Dao->deletePatternDetailCalculationWork：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]削除');
                    $this->deletePatternDetailCalculationWork($criteria['hidCreateDateTime'], $criteria['hidPatternCode'], $criteria['hidItemCode_' . $i]);
                } else {
                    //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]更新
                    $this->logger->debug('Tmfj60Dao->updatePatternDetailWork：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]更新');
                    $this->updatePatternDetailWork($criteria, $i);
                }
            }
            //追加時
            for ($i = 0; $i < $criteria['hidAddCount']; $i++) {
                //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]登録
                $this->logger->debug('Tmfj60Dao->insertPatternDetailWorkForAdd：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]登録');
                $this->insertPatternDetailWorkForAdd($criteria, $i);
            }
        }
        if ($moveMotoStep === '2') {
            //ステップ2からの遷移時に実施
            //ソート
            //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]更新(ソート)
            $this->logger->debug('Tmfj60Dao->updatePatternDetailWork_CalculationForSort：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]更新(ソート)');
            $this->updatePatternDetailWork_CalculationForSort($criteria['hidCreateDateTime'], $criteria['hidPatternCode']);
            //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]更新(ソート)
            $this->logger->debug('Tmfj60Dao->updatePatternDetailWorkForSort：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]更新(ソート)');
            $this->updatePatternDetailWorkForSort($criteria['hidCreateDateTime'], $criteria['hidPatternCode']);
        }
        if ($moveMotoStep === '4') {
            //TODO
        }
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]レコード更新処理。
     *
     * @param array $criteria 検索条件
     * @param int   $idx      インデックス
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updatePatternDetailWork(array $criteria, int $idx)
    {
        //SQL構築
        $sql = ' UPDATE WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細 SET';
        if ($criteria['moveMotoStep'] === '3') {
            //STEP3の場合は以下を更新
            //TODO
        } else {
            $sql .= ' wk項目順 = :wkItemOrder';
        }
        $sql .= ' WHERE AspitId = :aspitId';
        $sql .= ' AND 作成日時 = :createDateTime';
        $sql .= ' AND パターンCD = :patternCode';
        $sql .= ' AND 項目CD = :itemCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);

        //notEmptyとarray_key_existsの使い分けについて
        //　notEmpty：$criteriaに必ず含まれている項目についてはnotEmptyで値有無を判定
        //　array_key_exists：$criteriaに必ず含まれているとは限らない(チェックボックスや条件を満たした時のみ入力可能な)項目についてはarray_key_existsで項目有無を判定

        if ($criteria['moveMotoStep'] === '3') {
            //STEP3の場合は以下を更新
            //TODO
        } else {
            //wk項目順
            if ($this->notEmpty($criteria['itemOrder_' . $idx])) {
                $stmt->bindDecValue('wkItemOrder', $criteria['itemOrder_' . $idx]);
            } else {
                $stmt->bindDecValue('wkItemOrder', '9999.99');
            }
        }
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['hidCreateDateTime']);
        $stmt->bindIntValue('patternCode', $criteria['hidPatternCode']);
        $stmt->bindIntValue('itemCode', $criteria['hidItemCode_' . $idx]);
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]レコード登録処理。
     *
     * @param array $criteria 検索条件
     * @param int   $idx      インデックス
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPatternDetailWorkForAdd(array $criteria, int $idx)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細 (
作成日時
, AspitId
, パターンCD
, 項目CD
, wk項目順
, 項目区分
, ヘッダ項目名
, 対象View項目名
, 変換区分
, 接尾語
, 端数処理桁数
, 端数処理区分
) VALUES (
:createDateTime
, :aspitId
, :patternCode
, :itemCode
, :wkItemOrder
, :itemType
, :viewItemName_1
, :viewItemName_2
, ''
, ''
, 0
, 0
)
SQL;
        //既存＋追加のインデックスを取得
        $idxAll = $criteria['hidPatternDetailListCnt'] + $idx;

        //追加の項目名が未設定の場合は処理を抜ける
        if ($this->notEmpty($criteria['hidItemNameAdd_' . $idxAll])) {

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('createDateTime', $criteria['hidCreateDateTime']);
            $stmt->bindIntValue('patternCode', $criteria['hidPatternCode']);
            $stmt->bindIntValue('itemCode', -1 - $idx);
            if ($this->notEmpty($criteria['itemOrder_' . $idxAll])) {
                $stmt->bindDecValue('wkItemOrder', $criteria['itemOrder_' . $idxAll]);
            } else {
                $stmt->bindDecValue('wkItemOrder', '999');
            }
            if ($this->notEmpty($criteria['hidItemTypeAdd_' . $idxAll])) {
                $stmt->bindIntValue('itemType', $criteria['hidItemTypeAdd_' . $idxAll]);
            } else {
                $stmt->bindIntValue('itemType', '0');
            }
            $stmt->bindStrValue('viewItemName_1', $criteria['hidViewItemNameAdd_' . $idxAll]);
            $stmt->bindStrValue('viewItemName_2', $criteria['hidItemNameAdd_' . $idxAll]);
            //INSERT実行
            $stmt->executeSql();
        }
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]レコード更新処理。(ソート用)
     * @param string $createDateTime [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[作成日時]
     * @param string $patternCode    [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updatePatternDetailWork_CalculationForSort(string $createDateTime, string $patternCode)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式 SET
  項目CD = TMP_詳細.新項目CD
FROM WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式
INNER JOIN (
  SELECT
     AspitId
     , 作成日時
     , パターンCD
     , RANK() OVER (ORDER BY wk項目順, 対象View項目名, 項目CD) 新項目CD
     , 項目CD 旧項目CD
  FROM WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細 WITH(NOLOCK)
  WHERE
    AspitId = :aspitId
    AND 作成日時 = :createDateTime
    AND パターンCD = :patternCode
) TMP_詳細
  ON WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式.AspitId = TMP_詳細.AspitId
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式.作成日時 = TMP_詳細.作成日時
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式.パターンCD = TMP_詳細.パターンCD
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式.項目CD = TMP_詳細.旧項目CD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternCode', $patternCode);
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]レコード更新処理。(ソート用)
     *
     * @param string $createDateTime [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[作成日時]
     * @param string $patternCode    [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[ﾊﾟﾀｰﾝCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updatePatternDetailWorkForSort(string $createDateTime, string $patternCode)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細 SET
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
  FROM WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細 WITH(NOLOCK)
  WHERE
    AspitId = :aspitId
    AND 作成日時 = :createDateTime
    AND パターンCD = :patternCode
) AS TMP
WHERE
  WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.AspitId = TMP.AspitId
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.作成日時 = TMP.作成日時
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.パターンCD = TMP.パターンCD
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.項目CD = TMP.項目CD
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.wk項目順 = TMP.wk項目順
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternCode', $patternCode);
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]レコード取得処理。
     * @param string $createDateTime [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ].[作成日時]
     * @param string $patternCode    [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ].[パターンCD]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPatternWork(string $createDateTime, string $patternCode): array
    {
        try {
            //SQL構築
            $sql = <<<SQL
SELECT
パターン名称
, 出力単位区分
, 説明
, 企業CD
, 対象Viewﾃｰﾌﾞﾙ名
, 出力形式
, 明細順区分
, 小数出力ﾌﾗｸﾞ
, 総合計出力ﾌﾗｸﾞ
FROM WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
  AspitId = :aspitId
  AND 作成日時 = :createDateTime
  AND パターンCD = :patternCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindIntValue('patternCode', $patternCode);
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]レコード取得処理。
     * @param string $createDateTime [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[作成日時]
     * @param string $patternCode    [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[パターンCD]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPatternDetailWork(string $createDateTime, string $patternCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  項目CD
  , wk項目順
  , 項目区分
  , ヘッダ項目名
  , 対象View項目名
  , 変換区分
  , 接尾語
  , 端数処理桁数
  , 端数処理区分
  , WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターン名称
FROM WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細 WITH(NOLOCK)
  LEFT JOIN WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ WITH(NOLOCK)
    ON WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.AspitId = WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.AspitId
    AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.作成日時 = WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.作成日時
    AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターンCD = WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.パターンCD
WHERE
  WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.AspitId = :aspitId
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.作成日時 = :createDateTime
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.パターンCD = :patternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindIntValue('patternCode', $patternCode);
        return $stmt->selectArrayData();
    }
    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * [Z_プロトタイプ設定]のレコード更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ設定].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [Z_プロトタイプ設定] SET
 [名称検索可否] = :enableSearchName
,[数量最小値] = :minAmount
,[数量最大値] = :maxAmount
,[ﾕｰｻﾞID] = :logonUserId
,[更新日付] = :updateDateTime
 WHERE [ID] = 1
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindBoolValue('enableSearchName', $requestData['enableSearchName'] === EnableFilter::ENABLE);
        $stmt->bindIntValue('minAmount', $requestData['minAmount']);
        $stmt->bindIntValue('maxAmount', $requestData['maxAmount']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [WZ_PHPプロトタイプ用]による[Z_プロトタイプ用]のレコード更新・削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: ※MERGE文のサンプルとしてINSERTも書いておく。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateRecords(string $createDateTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [Z_プロトタイプ用] USING
(SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[削除フラグ]
,:logonUserId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
) AS TMP
 ON TMP.[プロトタイプCD] = [Z_プロトタイプ用].[プロトタイプCD]
 WHEN MATCHED AND [削除フラグ] = 1 THEN
 DELETE
 WHEN MATCHED AND [削除フラグ] = 0 THEN
 UPDATE SET
 [プロトタイプ名称] = TMP.[プロトタイプ名称]
,[プロトタイプ区分] = TMP.[プロトタイプ区分]
,[プロトタイプ数量] = TMP.[プロトタイプ数量]
,[プロトタイプ倍率] = TMP.[プロトタイプ倍率]
,[プロトタイプファイル名] = TMP.[プロトタイプファイル名]
 WHEN NOT MATCHED THEN
 INSERT
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(TMP.[プロトタイプCD]
,TMP.[プロトタイプ名称]
,TMP.[プロトタイプ区分]
,TMP.[プロトタイプ数量]
,TMP.[プロトタイプ倍率]
,TMP.[プロトタイプファイル名]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }
    //endregion

    //region insertメソッドでの利用を想定したサンプルメソッド
    /**
     * [Z_プロトタイプ用]のレコード登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ用].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [Z_プロトタイプ用]
([プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:prototypeCode
,:prototypeName
,:prototypeKubun
,:prototypeAmount
,:prototypeRate
,:prototypeFileName
,:logonUserId
,:updateDateTime
);
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('prototypeCode', $requestData['code']);
        $stmt->bindStrValue('prototypeName', $requestData['name']);
        $stmt->bindIntValue('prototypeKubun', $requestData['kubun']);
        $stmt->bindIntValue('prototypeAmount', $requestData['amount']);
        $stmt->bindDecValue('prototypeRate', $requestData['rate']);
        $stmt->bindStrValue('prototypeFileName', $requestData['fileName']);
        $stmt->bindStrValue('logonUserId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }
    //endregion

}
