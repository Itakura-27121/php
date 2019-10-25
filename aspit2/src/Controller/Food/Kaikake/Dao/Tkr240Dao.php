<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Utility\Food\GetsudoTrait;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;


/**
 * 「請求一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.6.3   No19_006  No.19_006  請求書・支払通知書発行機能_東洋観光要望(s-868) 新規作成 by 村井
 * @version  Rev 19.9.20  No19_006  請求書・支払通知書発行機能_東洋観光要望(s-868) by 川村
 */
class Tkr240Dao extends BaseAspitFoodDao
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

    //region index

    /**
     * [MNT_個別_請求対象地区情報]の取得
     *
     * @return array
     * @throws AspitException DBエラー発生時
     */
    public function selectSeikyuTargetChiku(): array
    {
        $chikuList = ['0' => '全ての事業部'];
        //SQL構築
        $sql = <<<SQL
SELECT
   [地区CD]
  ,[請求書社名]
FROM [MNT_個別_請求対象地区情報] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $result = $stmt->selectKeyValueData();
        if (!$result) {
            //登録データ無し
            return [];
        } else {
            return $chikuList + $result;
        }
    }

    //endregion

    //region preview

    /**
     * 未完了の買掛締が存在するかどうか
     *
     * ・仕入伝票の該当月に存在する仕入先を取得し、S_買掛締Fにない場合、未締とする。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool true:未締が存在する
     * @throws AspitException DBエラー発生時
     */
    public function selectExistUntreatedKaikake(array $requestData): bool
    {
        //該当月の仕入先取得
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT [仕入先CD]
FROM [S_仕入伝票HF] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [精算仕入日] like :targetDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $stmt->bindStrValue('targetDate', $this->formatToForwardMatch($requestData['targetGetsudo']));
        $shiiresakiCodeList = $stmt->selectFirstCol();

        if (!$shiiresakiCodeList) {
            //仕入実績が無い場合、買掛締済とする。
            return false;
        }

        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*)
FROM [S_買掛締F] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
  AND [仕入先CD] = :shiiresakiCode
  AND [買掛締年月日] like :targetDate
SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $parameterInfoList->addStrValue('targetDate', $this->formatToForwardMatch($requestData['targetGetsudo']));

        $list = [];
        foreach ($shiiresakiCodeList as $index => $shiiresakiCode) {
            $prefix = str_pad((string)$index, 3, '0', STR_PAD_LEFT);
            $list[] = ':shiiresakiCode_' . $prefix;
            $parameterInfoList->addIntValue(':shiiresakiCode_' . $prefix, $shiiresakiCode);
        }
        //INに置き換え
        $sql = str_replace('AND [仕入先CD] = :shiiresakiCode', 'AND [仕入先CD] IN (' . implode(', ', $list) . ') ', $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $result = $stmt->selectFirstData();

        //取得した仕入先のうち未締の仕入先が存在する場合true
        return ((int)$result !== count($shiiresakiCodeList));
    }

    /**
     * [W_バッチ連携抽出条件]・[W_バッチ連携抽出条件_選択地区] への登録処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @return int 処理件数
     * @throws AspitException DBエラー発生時
     */
    public function insertBatchCriteriaTables(string $createDateTime, array $requestData): int
    {
        $aspitSession = $this->getAspitSession();

        $dao = new MKigyoDao($this->info);
        $itemKigyo = $dao->selectByKigyoCode($this->getAspitSession()->workComCode());
        $getsudoDate = $this->getGetsudoDate($requestData['targetGetsudo'], $itemKigyo['決算日'], $itemKigyo['月度ﾌﾗｸﾞ']);

        $chikuCodeList = $requestData['chiku'] !== '' ? $requestData['chiku'] : [];

        //帳票設定の取得
        $pdfDao = new ConfigurePdfDao($this->info);
        $configurePdf = $pdfDao->selectData($aspitSession->workComCode(), $aspitSession->logonUserId(), $this->programId);

        $option = [
            'formatPage'    => $configurePdf['formatPage'],
            'formatDate'    => $configurePdf['formatDate'],
            'formatTime'    => $configurePdf['formatTime'],
            'reportType'    => $requestData['reportType'],
            'targetGetsudo' => $requestData['targetGetsudo'],
            'chiku'         => $requestData['chiku']
        ];

        $dao = new WBatchCriteriaDao($this->info);
        $rowCount = $dao->insertCriteria($createDateTime, $getsudoDate['from'], $getsudoDate['to'], $option);
        $this->insertWBatchCriteria_chiku($createDateTime, $chikuCodeList);

        return $rowCount;
    }

    /**
     * [W_バッチ連携抽出条件_選択地区] への登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param array  $chikuCodeList  地区CDの0埋め4桁」の配列。'0'を含む場合、または配列サイズがサイズ０の場合は「全ての地区」として扱う。
     * @return int 登録行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWBatchCriteria_chiku(string $createDateTime, array $chikuCodeList): int
    {
        $aspitSession = $this->getAspitSession();
        if (!$chikuCodeList || in_array('0', $chikuCodeList)) {
            //SQL構築
            $sql = <<<SQL
SELECT
   [地区CD]
FROM [MNT_個別_請求対象地区情報] WITH(NOLOCK)
WHERE [企業CD] = :kigyoCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());
            $chikuCodeList = $stmt->selectFirstCol();
        }
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_バッチ連携抽出条件_選択地区]
([作成日時]
,[AspitID]
,[企業CD]
,[地区CD]
) VALUES 
(:createDateTime, :aspitId, :kigyoCode, :chikuCode)
SQL;
        //SQLのVALUE部は置き換えを行う
        $suffixList = [];
        $sqlValueList = [];
        foreach ($chikuCodeList as $index => $chikuCode) {
            $suffix = str_pad((string)$index, 4, '0', STR_PAD_LEFT);
            $suffixList[$index] = $suffix;
            $sqlValueList[] = "(:createDateTime_{$suffix}, :aspitId_{$suffix}, :kigyoCode_{$suffix}, :chikuCode_{$suffix})";
        }
        $sql = str_replace('(:createDateTime, :aspitId, :kigyoCode, :chikuCode)', implode(',', $sqlValueList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        foreach ($chikuCodeList as $index => $chikuCode) {
            $suffix = $suffixList[$index];
            $stmt->bindStrValue('createDateTime_' . $suffix, $createDateTime);
            $stmt->bindStrValue('aspitId_' . $suffix, $aspitSession->aspitId());
            $stmt->bindIntValue('kigyoCode_' . $suffix, $aspitSession->workComCode());
            $stmt->bindIntValue('chikuCode_' . $suffix, $chikuCode);
        }

        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $programId      プログラムID
     * @return string [L_プレビューログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertPreviewLogTables(string $createDateTime, array $requestData, string $programId): string
    {
        $criteriaList = [];
        // 出力帳票
        if ($this->notEmpty($requestData['reportType'])) {
            $textArray = ['0' => '店舗明細あり', '1' => '事業部計のみ'];
            $criteria = $textArray[$requestData['reportType']];
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '出力帳票', 'value' => $criteria];
        // 対象月度
        if ($this->notEmpty($requestData['targetGetsudo'])) {
            $criteria = $requestData['targetGetsudo'];
        } else {
            $criteria = '指定無し';
        }
        $criteriaList[] = ['name' => '対象月度', 'value' => $criteria];
        // 事業部名
        $dataCount = count($requestData['chiku']);
        if ($dataCount === 1) {
            $chikuOutputText = $requestData['chikuFirstSelected'];
        } else {
            $chikuOutputText = $requestData['chikuFirstSelected'] . ' 他' . ($dataCount - 1) . '事業部';
        }
        $criteriaList[] = ['name' => '事業部名', 'value' => $chikuOutputText];

        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * プレビュー用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 削除行数
     */
    public function deletePreviewLogTables(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->deletePreviewLogAndCriteria($shoriId);
    }

    //endregion

    //region waitPreview

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewStatus($shoriId): string
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectPreviewStatus($shoriId);
    }

    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * プレビュー用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_プレビューログF].[処理ID]
     * @return int 更新行数
     */
    public function updatePreviewLogStatus_ProcessingToFailed($shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }

    //endregion

    //region loadHistoryLayer

    /**
     * [L_プレビューログF] の取得処理。
     *
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_プレビューログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewLog(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_プレビュー検索条件F] の取得処理（プレビュー実行履歴の検索条件の取得）。
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_プレビュー検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->selectListOfPreviewCriteria($fcmode, $this->programId, $keepDays);
    }

    //endregion

    use GetsudoTrait;
}
