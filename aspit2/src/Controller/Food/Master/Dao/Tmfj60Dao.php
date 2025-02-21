<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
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

    //ユーザー追加分の最小ﾊﾟﾀｰﾝCD
    const MIN_PATTERN_CODE = '1001';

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

    //項目最大選択数(店舗単位出力の場合)
    const PATTERN_ITEM_MAX_COUNT = 7;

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
     * [MNT_売上ﾃﾞｰﾀDL項目]レコード取得処理。
     * 選択元項目リストを取得する。
     * @param string $outputUnitKubun 出力単位区分
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectItemList(string $outputUnitKubun): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  項目名
  ,項目型
  , PDF出力可否
  , CSV出力可否
FROM MNT_売上報告ﾒｰﾙ項目 WITH(NOLOCK)
SQL;
        if ($outputUnitKubun === '1') {
            //店舗単位の場合
            $sql .= 'WHERE 店舗単位設定可否 = :outputUnitKubun';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($outputUnitKubun === '1') {
            //店舗単位の場合
            $stmt->bindIntValue('outputUnitKubun', 1);
        }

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

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]レコード更新処理。（ステップ２：項目選択画面の内容を更新）
     *
     * @param array $criteria
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updatePatternWorkFromSelectingItem(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ SET
出力形式 = :outputType
WHERE
  WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.AspitId = :aspitId
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.作成日時 = :createDateTime
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターンCD = :patternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['hidCreateDateTime']);
        $stmt->bindIntValue('patternCode', $criteria['hidPatternCode']);
        $stmt->bindStrValue('outputType', $criteria['outputType']);
        //UPDATE実行
        $stmt->executeSql();
    }

    //endregion

    //region loadCriteriaSetting関連のメソッド群

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]レコード更新処理。（ステップ３：詳細設定画面の内容を更新）
     *
     * @param array $criteria
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updatePatternWorkFromDetailSetting(array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ SET
パターン名称 = :patternName
, 総合計出力ﾌﾗｸﾞ = :totalOutput
, 明細順区分 = :sort
, 単日売上ランキング出力ﾌﾗｸﾞ = :salesRanking1dayFlag
, 累計売上ランキング出力ﾌﾗｸﾞ = :salesRankingTotalFlag
, ランキング数 = :rankingCount
, 説明 = :description
WHERE
  WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.AspitId = :aspitId
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.作成日時 = :createDateTime
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターンCD = :patternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $criteria['hidCreateDateTime']);
        $stmt->bindIntValue('patternCode', $criteria['hidPatternCode']);

        $stmt->bindStrValue('patternName', $criteria['patternName']);
        $stmt->bindIntValue('totalOutput', $criteria['totalOutput']);
        $stmt->bindIntValue('sort', $criteria['sort']);
        $stmt->bindIntValue('salesRanking1dayFlag', $criteria['salesRanking_1day']);
        $stmt->bindIntValue('salesRankingTotalFlag', $criteria['salesRanking_total']);
        $stmt->bindIntValue('rankingCount', $criteria['rankingCount']);
        $stmt->bindStrValue('description', $criteria['patternDescription']);
        //UPDATE実行
        $stmt->executeSql();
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
, 計算項目名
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
     * 計算項目リスト取得処理。
     * @param string $outputUnitKubun 出力単位
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCalculationItemList(string $outputUnitKubun): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  '(入力値)' AS 項目名
UNION
SELECT
  項目名
FROM MNT_売上報告ﾒｰﾙ項目 WITH(NOLOCK)
WHERE 項目型 = 0
SQL;
        if ($outputUnitKubun === '1') {
            //店舗単位の場合
            $sql .= 'AND 店舗単位設定可否 = :outputUnitKubun';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($outputUnitKubun === '1') {
            //店舗単位の場合
            $stmt->bindIntValue('outputUnitKubun', 1);
        }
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
            $formulaData['計算項目名'] = $meisaiFormData['calculationItemName_' . $colIndex];
            $formulaData['計算入力値'] = $meisaiFormData['calculationInput_' . $colIndex];
            $formulaData['計算演算子'] = $meisaiFormData['operator_' . $colIndex];
            $formulaData['左括弧'] = $meisaiFormData['leftBracket_' . $colIndex];
            $formulaData['右括弧'] = $meisaiFormData['rightBracket_' . $colIndex];
            if (!$meisaiFormData['calculationItemName_' . ($colIndex + 1)]) {
                //次の計算項目名が空白の場合、計算演算子は「なし」とする
                $formulaData['計算演算子'] = '0';
            }
            if ($formulaData['計算項目名']) {
                //計算項目名が空白でない場合、[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]登録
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
, 計算項目名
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
        $stmt->bindStrValue('calculationItemName', $formulaData['計算項目名']);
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
, 出力形式
, 明細順区分
, 総合計出力ﾌﾗｸﾞ
, 単日売上ランキング出力ﾌﾗｸﾞ
, 累計売上ランキング出力ﾌﾗｸﾞ
, ランキング数
)
SELECT
:createDateTime
, :aspitId
, パターンCD
, パターン名称
, 出力単位区分
, 説明
, 企業CD
, 出力形式
, 明細順区分
, 総合計出力ﾌﾗｸﾞ
, 単日売上ランキング出力ﾌﾗｸﾞ
, 累計売上ランキング出力ﾌﾗｸﾞ
, ランキング数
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
     *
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
, 項目型
, 出力項目名
, 項目名
, 変換区分
, 接尾語
, 端数処理桁数
, 端数処理区分
)
SELECT
:createDateTime
, :aspitId
, パターンCD
, 項目CD
, 項目CD
, ISNULL(MNT_売上報告ﾒｰﾙ項目.項目型, 0)
, 出力項目名
, M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.項目名
, 変換区分
, 接尾語
, 端数処理桁数
, 端数処理区分
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細 WITH(NOLOCK)
LEFT JOIN MNT_売上報告ﾒｰﾙ項目 WITH(NOLOCK)
ON M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.項目名 = MNT_売上報告ﾒｰﾙ項目.項目名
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
, 計算項目名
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
, 計算項目名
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
            //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]更新
            $this->logger->debug('Tmfj60Dao->updatePatternWorkFromDetailSetting：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]更新');
            $this->updatePatternWorkFromDetailSetting($criteria);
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
            //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]削除
            $this->logger->debug('Tmfj60Dao->deleteCriteriaTenpoWork：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]削除');
            $this->deleteCriteriaTenpoWork($criteria['hidCreateDateTime']);
            if (!in_array('0', $criteria['tenpo'], true)) {
                foreach ($criteria['tenpo'] as $tenpo) {
                    $kigyoCode = substr($tenpo, 0, 8);
                    $tenpoCode = substr($tenpo, -4);
                    //[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]登録
                    $this->logger->debug('Tmfj60Dao->insertCriteriaTenpoWork：[WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]登録');
                    $this->insertCriteriaTenpoWork($kigyoCode, $tenpoCode, $criteria['hidCreateDateTime']);
                }
            }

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
            //STEP3からの場合は以下を更新
            $sql .= '  出力項目名 = :outputItemName';
            $sql .= ' ,変換区分 = :convertKubun';
            $sql .= ' ,接尾語 = :suffix';
            $sql .= ' ,端数処理桁数 = :fractionDigit';
            $sql .= ' ,端数処理区分 = :fractionKubun';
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
            //TODO:セレクトボックスの値を取得できない
            $stmt->bindStrValue('outputItemName', $criteria['outputItemName_' . $idx]);
            $stmt->bindIntValue('convertKubun', 0);
            $stmt->bindStrValue('suffix', $criteria['suffix_' . $idx]);
            $stmt->bindIntValue('fractionDigit', 0);
            $stmt->bindIntValue('fractionKubun', 0);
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
, 項目型
, 出力項目名
, 項目名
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
, :outputItemName
, :ItemName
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
            $stmt->bindStrValue('outputItemName', $criteria['hidItemNameAdd_' . $idxAll]);
            $stmt->bindStrValue('ItemName', $criteria['hidItemNameAdd_' . $idxAll]);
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
     , RANK() OVER (ORDER BY wk項目順, 項目名, 項目CD) 新項目CD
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
    RANK() OVER (ORDER BY wk項目順, 項目名, 項目CD) 項目順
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
, 出力形式
, 明細順区分
, 総合計出力ﾌﾗｸﾞ
, 単日売上ランキング出力ﾌﾗｸﾞ
, 累計売上ランキング出力ﾌﾗｸﾞ
, ランキング数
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
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]レコード取得処理。
     * @param string $createDateTime [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗].[作成日時]
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCriteriaTenpoWork(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  RIGHT('00000000' + CONVERT(VARCHAR,選択企業CD),8) + RIGHT('0000' + CONVERT(VARCHAR,選択店舗CD),4)
FROM WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗 WITH(NOLOCK)
WHERE
  AspitId = :aspitId
  AND 作成日時 = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        return $stmt->selectFirstCol();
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
  , 項目型
  , 出力項目名
  , 項目名
  , 変換区分
  , 接尾語
  , 端数処理桁数
  , 端数処理区分
  , WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターン名称
  , WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.出力形式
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
     * パターン設定の登録または更新処理。
     *
     * @param array $criteria 検索条件
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updatePattern(array $criteria)
    {
        //パターン詳細ワーク更新処理
        $this->logger->debug('Tmfj60Dao->updateWorkTableForPatternDetail：パターン詳細ワーク更新処理');
        $this->updateWorkTableForPatternDetail($criteria);
        if ($criteria['shoriMode'] === self::SHORI_MODE_EDIT) {
            //編集
            //パターンCD取得
            $this->logger->debug('Tmfj60Controller->updatePattern：パターン設定更新処理(編集モード)');
            $patternCode = $criteria['hidPatternCode'];
            //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]の更新処理
            $this->logger->debug('Tmfj60Dao->updatePatternMaster：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]の更新処理');
            $this->updatePatternMaster($criteria, $patternCode);
        } else {
            //複写
            //パターンCD取得
            $this->logger->debug('Tmfj60Controller->updatePattern：パターン設定更新処理(複写モード)');
            $this->logger->debug('Tmfj60Dao->getPatternCode：パターンCD取得');
            $patternCode = $this->getPatternCode();
            //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]の登録処理
            $this->logger->debug('Tmfj60Dao->insertPatternMaster：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]の登録処理');
            $this->insertPatternMaster($criteria, $patternCode);
        }
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]の登録処理（DELETE-INSERT）
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]削除
        $this->logger->debug('Tmfj60Dao->deletePatternDetailMaster：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]削除');
        $this->deletePatternDetailMaster($patternCode);
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]登録
        $this->logger->debug('Tmfj60Dao->insertPatternDetailMaster：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]登録');
        $this->insertPatternDetailMaster($criteria, $patternCode);
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]の登録処理（DELETE-INSERT）
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]削除
        $this->logger->debug('Tmfj60Dao->deletePatternDetailCalculationMaster：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]削除');
        $this->deletePatternDetailCalculationMaster($patternCode);
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]登録
        $this->logger->debug('Tmfj60Dao->insertPatternDetailCalculationMaster：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]登録');
        $this->insertPatternDetailCalculationMaster($criteria, $patternCode);
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]の登録処理（DELETE-INSERT）
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]削除
        $this->logger->debug('Tmfj60Dao->deleteCriteriaTenpoMaster：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]削除');
        $this->deleteCriteriaTenpoMaster($patternCode);
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]登録
        $this->logger->debug('Tmfj60Dao->insertCriteriaTenpoMaster：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]登録');
        $this->insertCriteriaTenpoMaster($criteria, $patternCode);
    }

    /**
     * [WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]の登録処理。
     *
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertCriteriaTenpoWork(string $kigyoCode, string $tenpoCode, string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗 (
作成日時
, AspitID
, 選択企業CD
, 選択店舗CD
) VALUES (
:createDateTime
, :aspitId
, :kigyoCode
, :tenpoCode
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]レコード更新処理。
     *
     * @param array  $criteria
     * @param string $patternCode
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updatePatternMaster(array $criteria, string $patternCode)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ SET
パターン名称 = WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターン名称
, 説明 = WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.説明
, 企業CD = WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.企業CD
, 出力形式 = WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.出力形式
, 明細順区分 = WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.明細順区分
, 総合計出力ﾌﾗｸﾞ = WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.総合計出力ﾌﾗｸﾞ
, 単日売上ランキング出力ﾌﾗｸﾞ = WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.単日売上ランキング出力ﾌﾗｸﾞ
, 累計売上ランキング出力ﾌﾗｸﾞ = WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.累計売上ランキング出力ﾌﾗｸﾞ
, ランキング数 = WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.ランキング数
, ﾕｰｻﾞID = :userId
, 更新日付 = :createDateTime_1
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ WITH(NOLOCK)
  INNER JOIN WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ WITH(NOLOCK)
    ON WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターンCD = M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターンCD
WHERE
  WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.AspitId = :aspitId
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.作成日時 = :createDateTime_2
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターンCD = :patternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //UPDATE実行
        $stmt->executeSql();
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]から[パターンCD]を取得。（空き番を取得）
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
FROM M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE パターンCD >= :patternCode
ORDER BY パターンCD
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode', self::MIN_PATTERN_CODE);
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
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]レコード登録処理。
     *
     * @param array  $criteria    検索条件
     * @param string $patternCode [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ].[パターンCD]（登録用）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPatternMaster(array $criteria, string $patternCode)
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ (
パターンCD
, パターン名称
, 出力単位区分
, 説明
, 企業CD
, 出力形式
, 明細順区分
, 総合計出力ﾌﾗｸﾞ
, 単日売上ランキング出力ﾌﾗｸﾞ
, 累計売上ランキング出力ﾌﾗｸﾞ
, ランキング数
, ﾕｰｻﾞID
, 更新日付
)
SELECT
:patternCode_1
, パターン名称
, 出力単位区分
, 説明
, :kigyoCode
, 出力形式
, 明細順区分
, 総合計出力ﾌﾗｸﾞ
, 単日売上ランキング出力ﾌﾗｸﾞ
, 累計売上ランキング出力ﾌﾗｸﾞ
, ランキング数
, :userId
, :createDateTime_1
FROM WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ WITH(NOLOCK)
WHERE
  WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.AspitId = :aspitId
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.作成日時 = :createDateTime_2
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ.パターンCD = :patternCode_2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindIntValue('patternCode_2', $criteria['hidPatternCode']);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]レコード登録処理。
     *
     * @param array  $criteria    検索条件
     * @param string $patternCode [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPatternDetailMaster(array $criteria, string $patternCode)
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細 (
パターンCD
, 項目CD
, 出力項目名
, 項目名
, 変換区分
, 接尾語
, 端数処理桁数
, 端数処理区分
, ﾕｰｻﾞID
, 更新日付
)
SELECT
:patternCode_1
, 項目CD
, 出力項目名
, 項目名
, 変換区分
, 接尾語
, 端数処理桁数
, 端数処理区分
, :userId_1
, :createDateTime_1
FROM WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細 WITH(NOLOCK)
WHERE
  WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.AspitId = :aspitId
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.作成日時 = :createDateTime_2
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細.パターンCD = :patternCode_2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindIntValue('patternCode_2', $criteria['hidPatternCode']);
        $stmt->bindStrValue('userId_1', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]レコード登録処理。
     *
     * @param array  $criteria    検索条件
     * @param string $patternCode [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPatternDetailCalculationMaster(array $criteria, string $patternCode)
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式 (
パターンCD
, 項目CD
, 計算項目順
, 計算項目名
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
, 計算項目名
, 計算入力値
, 計算演算子
, 左括弧
, 右括弧
, :userId
, :createDateTime_1
FROM WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式 WITH(NOLOCK)
WHERE
  WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式.AspitId = :aspitId
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式.作成日時 = :createDateTime_2
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式.パターンCD = :patternCode_2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('patternCode_1', $patternCode);
        $stmt->bindIntValue('patternCode_2', $criteria['hidPatternCode']);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        //INSERT実行
        $stmt->executeSql();
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]レコード登録処理。
     *
     * @param array  $criteria    検索条件
     * @param string $patternCode [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertCriteriaTenpoMaster(array $criteria, string $patternCode)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗 (
パターンCD
, 選択企業CD
, 選択店舗CD
, ﾕｰｻﾞID
, 更新日付
)
SELECT
:patternCode
, 選択企業CD
, 選択店舗CD
, :userId
, :createDateTime_1
FROM WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗 WITH(NOLOCK)
WHERE
  WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗.AspitId = :aspitId
  AND WM_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗.作成日時 = :createDateTime_2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_1', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        $stmt->bindStrValue('createDateTime_2', $criteria['hidCreateDateTime']);
        $stmt->bindIntValue('patternCode', $patternCode);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        //INSERT実行
        $stmt->executeSql();
    }

    //endregion

    //region DELETEメソッドでの利用を想定したサンプルメソッド

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]および関連マスタテーブル削除処理。
     *
     * @param string $patternCode パターンCD
     * @return void
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deletePatternData(string $patternCode)
    {
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]削除
        $this->logger->debug('Tmfj60Dao->deletePatternMaster：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]削除');
        $this->deletePatternMaster($patternCode);
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]削除
        $this->logger->debug('Tmfj60Dao->deletePatternDetailMaster：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]削除');
        $this->deletePatternDetailMaster($patternCode);
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]削除
        $this->logger->debug('Tmfj60Dao->deletePatternDetailCalculationMaster：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]削除');
        $this->deletePatternDetailCalculationMaster($patternCode);
        //[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]削除
        $this->logger->debug('Tmfj60Dao->deleteCriteriaTenpoMaster：[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]削除');
        $this->deleteCriteriaTenpoMaster($patternCode);
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]レコード削除処理。
     *
     * @param string $patternCode [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deletePatternMaster(string $patternCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ]
WHERE [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ].[パターンCD] = :patternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode', $patternCode);
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]レコード削除処理。
     *
     * @param string $patternCode [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deletePatternDetailMaster(string $patternCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細]
WHERE [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細].[パターンCD] = :patternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode', $patternCode);
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]レコード削除処理。
     *
     * @param string $patternCode [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deletePatternDetailCalculationMaster(string $patternCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式]
WHERE [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ詳細_計算式].[パターンCD] = :patternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode', $patternCode);
        //DELETE実行
        $stmt->executeSql();
    }

    /**
     * [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]レコード削除処理。
     *
     * @param string $patternCode [M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗].[パターンCD]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteCriteriaTenpoMaster(string $patternCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗]
WHERE [dbo].[M_売上報告ﾒｰﾙﾊﾟﾀｰﾝ_抽出条件_選択店舗].[パターンCD] = :patternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('patternCode', $patternCode);
        //DELETE実行
        $stmt->executeSql();
    }

    //endregion

}
