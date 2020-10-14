<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiAndDeliveryBumonDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Master\Item\Tmrc00Define;


/**
 * 「配送確認カレンダ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 20.5.27  No.134 配送確認カレンダー画面のタブレット対応（s-1057） 新規作成 by 吉村
 */
class Tmrc00Dao extends BaseAspitFoodDao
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

    //region index等での利用メソッド

    /**
     * 企業リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoList(array $criteria): bool
    {
        $dao = new SelectboxKigyoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    /**
     * 店舗リストの存在チェック処理。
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
     * 仕入先リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistShiiresakiList(array $criteria): bool
    {
        $dao = new SelectboxShiiresakiAndDeliveryBumonDao($this->info);
        return $dao->selectExistList($criteria);
    }
    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * ページセレクトのリスト取得処理。
     *
     * 店舗ユーザ、仕入先ユーザの場合はページセレクトが無いため空で返す。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array ページセレクトのリスト（key-value形式）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageList(array $requestData): array
    {
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::TENPO:
            case UserType::SHIIRE:
                return [];
        }
        //SQL構築
        switch ($requestData['pageUnit']) {
            case Tmrc00Define::PAGE_UNIT_TENPO:
                $sql = <<<SQL
SELECT
 CONCAT(FORMAT([企業CD], '00000000'), FORMAT([店舗CD], '0000')) AS CODE
,[店舗名称] AS NAME
 FROM [WM_配送確認カレンダ2020_対象店舗]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [有効フラグ] = 1
 ORDER BY
 CASE WHEN [企業CD] = :workComCode THEN 0 ELSE [企業CD] END
,[店舗CD]
SQL;
                break;
            case Tmrc00Define::PAGE_UNIT_SHIIRE:
                $sql = <<<SQL
SELECT
 CONCAT([配送種類], FORMAT([仕入先配送部門CD], '00000000')) AS CODE
,[仕入先配送部門名] AS NAME
 FROM [WM_配送確認カレンダ2020_対象仕入先配送部門]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 ORDER BY
 [配送種類]
,[仕入先配送部門CD]
SQL;
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        if ($requestData['pageUnit'] == Tmrc00Define::PAGE_UNIT_TENPO) {
            $stmt->bindStrValue('workComCode', $aspitSession->workComCode());
        }
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * 明細の行リスト（つまり仕入先配送部門情報のリスト）を取得する。
     *
     * @param array  $requestData 画面からのリクエストデータ
     * @param string $pageCode    ページセレクトの選択値（企業CD+店舗CD or 仕入先配送部門CD）
     * @return array 明細の行リスト（3次元配列）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectRowList(array $requestData, string $pageCode): array
    {
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::TENPO:
                $pageUnit = Tmrc00Define::PAGE_UNIT_TENPO;
                break;
            case UserType::SHIIRE:
                $pageUnit = Tmrc00Define::PAGE_UNIT_SHIIRE;
                break;
            default:
                $pageUnit = $requestData['pageUnit'];
                break;
        }
        //SQL構築
        switch ($pageUnit) {
            case Tmrc00Define::PAGE_UNIT_TENPO:
                $sql = <<<SQL
SELECT
 CONCAT([配送種類], FORMAT([仕入先配送部門CD], '00000000')) AS キー
,CONCAT([仕入先配送部門CD], '：', [仕入先配送部門名]) AS テキスト
,[配送パターンCD]
,[配送パターン名称]
,[追加配送有無]
 FROM [WM_配送確認カレンダ2020_対象配送パターン]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 ORDER BY
 [配送種類]
,[優先順位]
,[仕入先配送部門CD]
,[配送パターンCD]
SQL;
                if ($aspitSession->workUserType() === UserType::TENPO) {
                    $sql = str_replace(" AND [企業CD] = :kigyoCode\n", '', $sql);
                    $sql = str_replace(" AND [店舗CD] = :tenpoCode\n", '', $sql);
                }
                break;
            case Tmrc00Define::PAGE_UNIT_SHIIRE:
                $sql = <<<SQL
SELECT
 CONCAT(FORMAT(対象配送パターン.[企業CD], '00000000'), FORMAT(対象配送パターン.[店舗CD], '0000')) AS キー
,CONCAT(対象配送パターン.[店舗CD], '：', 対象店舗.店舗名称) AS テキスト
,対象配送パターン.[配送パターンCD]
,対象配送パターン.[配送パターン名称]
,対象配送パターン.[追加配送有無]
 FROM [WM_配送確認カレンダ2020_対象配送パターン] AS 対象配送パターン
 LEFT JOIN [WM_配送確認カレンダ2020_対象店舗] AS 対象店舗
 ON 対象店舗.[作成日時] = 対象配送パターン.[作成日時]
 AND 対象店舗.[AspitID] = 対象配送パターン.[AspitID]
 AND 対象店舗.[企業CD] = 対象配送パターン.[企業CD]
 AND 対象店舗.[店舗CD] = 対象配送パターン.[店舗CD]
 WHERE 対象配送パターン.[作成日時] = :createDateTime
 AND 対象配送パターン.[AspitID] = :aspitId
 AND 対象配送パターン.[配送種類] = :deliveryType
 AND 対象配送パターン.[仕入先配送部門CD] = :deliveryCode
 ORDER BY
 CASE WHEN 対象配送パターン.[企業CD] = :workComCode THEN 0 ELSE 対象配送パターン.[企業CD] END
,対象配送パターン.[店舗CD]
,対象配送パターン.[仕入先配送部門CD]
,対象配送パターン.[配送パターンCD]
SQL;
                if ($aspitSession->workUserType() === UserType::SHIIRE) {
                    $sql = str_replace(" AND 対象配送パターン.[配送種類] = :deliveryType\n", '', $sql);
                    $sql = str_replace(" AND 対象配送パターン.[仕入先配送部門CD] = :deliveryCode\n", '', $sql);
                }
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        switch ($pageUnit) {
            case Tmrc00Define::PAGE_UNIT_TENPO:
                if ($aspitSession->workUserType() !== UserType::TENPO) {
                    $stmt->bindIntValue('kigyoCode', (int)floor($pageCode / 10000));
                    $stmt->bindIntValue('tenpoCode', $pageCode % 10000);
                }
                break;
            case Tmrc00Define::PAGE_UNIT_SHIIRE:
                if ($aspitSession->workUserType() !== UserType::SHIIRE) {
                    $stmt->bindIntValue('deliveryType', (int)floor($pageCode / 100000000));
                    $stmt->bindIntValue('deliveryCode', $pageCode % 100000000);
                }
                $stmt->bindStrValue('workComCode', $aspitSession->workComCode());
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }
        //複数項目取得
        $data = $stmt->selectArrayData();
        //グループ行出力の為、構造を組み替える。以下のような構造
        //[
        //    ['key' => 企業店舗または仕入先配送部門の一意特定キー,
        //     'text' => 企業店舗または仕入先配送部門の名称,
        //     'list' => ['code' => 配送パターンCD, 'name' => 配送パターン名称, 'hasAdd' => 追加配送有無]
        //    ]
        //];
        return array_reduce($data, function ($carry, $item) {
            $key = $item['キー'];
            if (!array_key_exists($key, $carry)) {
                $carry[$key] = ['key' => $key, 'text' => $item['テキスト'], 'list' => []];
            }
            $carry[$key]['list'][] = [
                'code'   => $item['配送パターンCD'],
                'name'   => $item['配送パターン名称'],
                'hasAdd' => $item['追加配送有無'],
            ];
            return $carry;
        }, []);
    }

    /**
     * 明細の列情報リスト（つまり日付の値のリスト）を取得する。
     *
     * @param array  $requestData 画面からのリクエストデータ
     * @return array 明細の詳細情報リスト（３次元配列）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectColList(array $requestData): array
    {
        $sql = <<<SQL
SELECT
 [年月日]
,DATEPART(DAY, [年月日]) AS 日
,DATEPART(WEEKDAY, [年月日]) AS 曜日
,DATEPART(MONTH, [年月日]) AS 月
,CASE WHEN EXISTS (SELECT * FROM [M_祝祭日] WHERE [M_祝祭日].[年月日] = [Z_年月日].[年月日]) THEN 1 ELSE 0 END AS 祝祭日フラグ
 FROM [Z_年月日]
 WHERE [年月日] BETWEEN :targetDateFrom AND :targetDateTo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('targetDateFrom', $requestData['targetDate']);
        $stmt->bindStrValue('targetDateTo', date_create_immutable($requestData['targetDate'])->modify('+30 day')->format(DateTimeUtility::DATE));

        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 明細の詳細情報リスト（つまり各セルの値のリスト）を取得する。
     *
     * @param array  $requestData 画面からのリクエストデータ
     * @param string $pageCode    ページセレクトの選択値（企業CD+店舗CD or 仕入先配送部門CD）
     * @return array 明細の詳細情報リスト（３次元配列）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDetailList(array $requestData, string $pageCode): array
    {
        $aspitSession = $this->getAspitSession();
        switch ($aspitSession->workUserType()) {
            case UserType::TENPO:
                $pageUnit = Tmrc00Define::PAGE_UNIT_TENPO;
                break;
            case UserType::SHIIRE:
                $pageUnit = Tmrc00Define::PAGE_UNIT_SHIIRE;
                break;
            default:
                $pageUnit = $requestData['pageUnit'];
                break;
        }
        //SQL構築
        $sql = '';
        switch ($pageUnit) {
            case Tmrc00Define::PAGE_UNIT_TENPO:
                $sql = <<<SQL
SELECT
 CONCAT([配送種類], FORMAT([仕入先配送部門CD], '00000000'), '-', [配送パターンCD], '-', [追加配送区分], '-', [対象日]) AS キー
,[発注日]
,[発注締時間]
,[配送休日フラグ]
,[配送設定臨時フラグ]
,[発注締時間設定臨時フラグ]
,[例外締処理フラグ]
 FROM [WM_配送確認カレンダ2020_日別情報]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
SQL;
                break;
            case Tmrc00Define::PAGE_UNIT_SHIIRE:
                $sql = <<<SQL
SELECT
 CONCAT(FORMAT([企業CD], '00000000'), FORMAT([店舗CD], '0000'), '-', [配送パターンCD], '-', [追加配送区分], '-', [対象日]) AS キー
,[発注日]
,[発注締時間]
,[配送休日フラグ]
,[配送設定臨時フラグ]
,[発注締時間設定臨時フラグ]
,[例外締処理フラグ]
 FROM [WM_配送確認カレンダ2020_日別情報]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [配送種類] = :deliveryType
 AND [仕入先配送部門CD] = :deliveryCode
SQL;
                break;
        }
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $sql = str_replace("\n AND [企業CD] = :kigyoCode", '', $sql);
            $sql = str_replace("\n AND [店舗CD] = :tenpoCode", '', $sql);
        }
        if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $sql = str_replace("\n AND [配送種類] = :deliveryType", '', $sql);
            $sql = str_replace("\n AND [仕入先配送部門CD] = :deliveryCode", '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        switch ($pageUnit) {
            case Tmrc00Define::PAGE_UNIT_TENPO:
                if ($aspitSession->workUserType() !== UserType::TENPO) {
                    $stmt->bindIntValue('kigyoCode', (int)floor($pageCode / 10000));
                    $stmt->bindIntValue('tenpoCode', $pageCode % 10000);
                }
                break;
            case Tmrc00Define::PAGE_UNIT_SHIIRE:
                if ($aspitSession->workUserType() !== UserType::SHIIRE) {
                    $stmt->bindIntValue('deliveryType', (int)floor($pageCode / 100000000));
                    $stmt->bindIntValue('deliveryCode', $pageCode % 100000000);
                }
                break;
            default:
                throw new AspitDatabaseUnexpectedException();
        }

        //複数項目取得
        $data = $stmt->selectArrayData();
        return array_reduce($data, function ($carry, $item) use ($pageUnit) {
            $carry[$item['キー']] = $item;
            return $carry;
        }, []);
    }
    //endregion

    //region Exe起動関連のメソッド群

    /**
     * [M_ユーザ別画面別帳票表示設定]のレコード取得処理。
     *
     * @return array 帳票出力形式の設定値
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectConfigurePdfData(): array
    {
        $dao = new ConfigurePdfDao($this->info);
        $aspitSession = $this->getAspitSession();
        return $dao->selectData($aspitSession->workComCode(), $aspitSession->logonUserId(), $this->programId);
    }

    /**
     * 抽出条件ワークテーブルの登録処理。
     *
     * @param string $createDateTime   抽出条件ワークテーブルの[作成日時]
     * @param array  $requestData      画面からのリクエストデータ
     * @param array  $configurePdfData 帳票出力形式の設定値
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWBatchCriteria(string $createDateTime, array $requestData, array $configurePdfData = [])
    {
        $aspitSession = $this->getAspitSession();
        $dao = new WBatchCriteriaDao($this->info);

        //[W_バッチ連携抽出条件]への登録
        $optionCriteria = [
            'logonUserId'    => $aspitSession->logonUserId(),
            'workUserType'   => $aspitSession->workUserType(),
            'workComCode'    => $aspitSession->workComCode(),
            'workBrcCode'    => $aspitSession->workBrcCode(),
            'pattern'        => $requestData['pattern'],
            'targetDate'     => $requestData['targetDate'],
            'deliveryCode'   => $requestData['shiiresaki'],
            'pageUnit'       => $requestData['pageUnit'],
            'fcmode'         => $requestData['fcmode'],
            'createDateTime' => $requestData['createDateTime'],
            'pageCode'       => $requestData['pageCode'],
        ];
        switch ($aspitSession->workUserType()) {
            case UserType::SHIIRE:
                $optionCriteria['deliveryCode'] = '1' . str_pad($aspitSession->workComCode(), 8, '0', STR_PAD_LEFT);
                $optionCriteria['pageUnit'] = Tmrc00Define::PAGE_UNIT_SHIIRE;
                break;
            case UserType::TENPO:
                $optionCriteria['pageUnit'] = Tmrc00Define::PAGE_UNIT_TENPO;
                break;
        }
        if ($configurePdfData) {
            $optionCriteria += [
                'formatPage' => $configurePdfData['formatPage'],
                'formatDate' => $configurePdfData['formatDate'],
                'formatTime' => $configurePdfData['formatTime'],
            ];
        }
        $dao->insertCriteria($createDateTime, $requestData['targetDate'], '', $optionCriteria);

        //[W_バッチ連携抽出条件_選択店舗]への登録
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $tenpoPkeyList = [sprintf('%08d%04d', $aspitSession->workComCode(), $aspitSession->workBrcCode())];
        } else {
            $tenpoPkeyList = explode(',', $requestData['tenpo']);
        }
        if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $dao->insertCriteria_Tenpo($createDateTime, $requestData['kigyoTenpo'], $requestData['tenpoKubun'], $requestData['baseDate'], $tenpoPkeyList, $requestData['kigyo']);
        } else {
            $dao->insertCriteria_Tenpo($createDateTime, $requestData['fcmode'], $requestData['tenpoKubun'], $requestData['baseDate'], $tenpoPkeyList, $requestData['kigyo']);
        }
    }

    //endregion

    //region kickExePreviewメソッドでの利用メソッド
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

        //・表示パターン
        $criteria = Tmrc00Define::getPatternName($requestData['pattern']);
        $criteriaList[] = ['name' => '表示パターン', 'value' => $criteria];
        //・対象期間
        $targetDate = date_create_immutable($requestData['targetDate']);
        $criteria = $targetDate->format(DateTimeUtility::DATE_JP);
        $criteria .= '(' . DateTimeUtility::getWeekdayAbbr($targetDate) . ')～31日間';
        $criteriaList[] = ['name' => '対象期間', 'value' => $criteria];
        //・企業
        if ($requestData['kigyoName']) {
            $criteriaList[] = ['name' => '企業', 'value' => $requestData['kigyoName']];
        }
        //・店舗
        if ($requestData['pageName'] && $requestData['pageUnit'] === Tmrc00Define::PAGE_UNIT_TENPO) {
            $criteriaList[] = ['name' => '店舗', 'value' => $requestData['pageName']];
        } elseif ($requestData['tenpoName']) {
            $criteriaList[] = ['name' => '店舗', 'value' => $requestData['tenpoName']];
        }
        //・仕入先
        if ($requestData['pageName'] && $requestData['pageUnit'] === Tmrc00Define::PAGE_UNIT_SHIIRE) {
            $criteriaList[] = ['name' => '仕入先', 'value' => $requestData['pageName']];
        } elseif ($requestData['shiiresakiName']) {
            $criteriaList[] = ['name' => '仕入先', 'value' => $requestData['shiiresakiName']];
        }
        //・表示単位
        if ($requestData['pageUnit']) {
            $criteria = Tmrc00Define::getPageUnitName($requestData['pageUnit']);
            $criteriaList[] = ['name' => '表示単位', 'value' => $criteria];
        }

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

    //region waitPreviewメソッドでの利用メソッド
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * @param string $shoriId 処理ID
     * @return string [L_プレビューログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPreviewStatus(string $shoriId): string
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
    public function updatePreviewLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LPreviewLogDao($this->info);
        return $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用メソッド
    /**
     * [L_プレビューログF] の取得処理。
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
}
