<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Hacchu\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\WBatchCriteriaDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxKamokuDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiAndDeliveryBumonDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Hacchu\Item\Thr190Define;


/**
 * 「入荷予定／発注実績一覧」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 20.6.15  No.129 入荷予定／発注実績一覧画面の数量金額一覧表示（s-1059） 新規作成 by 吉村
 */
class Thr190Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したサンプルメソッド群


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
     * 科目リストの存在チェック処理。
     *
     * ※集計区分=0
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKamokuList(array $criteria): bool
    {
        $dao = new SelectboxKamokuDao($this->info);
        return $dao->selectExistList($criteria + ['summaryKubun' => SelectboxKamokuDao::SUMMARY_KUBUN_NOT_SUM]);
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

    /**
     * 納品日ラベルの取得。
     *
     * @return string 納品日ラベル
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectNouhinDateLabel(): string
    {
        //SQL構築
        $sql = "SELECT [置換ﾗﾍﾞﾙ] FROM [MNT_特別ﾗﾍﾞﾙ置換] WITH(NOLOCK) WHERE [企業区分] = 3 AND [企業CD] = :kigyoCode AND [元ﾗﾍﾞﾙ] = '納品日'";
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '納品日';
        }
    }

    /**
     * 発注時コメント使用区分の取得。
     *
     * [M_取引設定].[発注時ｺﾒﾝﾄ使用区分]＝１の仕入先があるかどうか。
     *
     * @param array $criteria 検索条件
     * @return bool 発注時コメントを使用する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectEnableHacchuComment(array $criteria): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)
 WHERE EXISTS (SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 抽出店舗 WHERE 抽出店舗.企業CD = [M_店舗仕入先選択].[企業CD] AND 抽出店舗.店舗CD = [M_店舗仕入先選択].[店舗CD])
   AND [M_店舗仕入先選択].[取引終了日] >= :baseDate
   AND EXISTS
   (SELECT * FROM [M_企業仕入先] WITH(NOLOCK)
     WHERE [M_企業仕入先].[企業CD] = [M_店舗仕入先選択].[企業CD]
       AND [M_企業仕入先].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
       AND [M_企業仕入先].[発注未使用区分] = 0
   )
   AND EXISTS
   (SELECT * FROM [M_配送基本2014] WITH(NOLOCK)
     WHERE [M_配送基本2014].[企業CD] = [M_店舗仕入先選択].[企業CD]
       AND [M_配送基本2014].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
   )
   AND EXISTS
   (SELECT * FROM [M_取引設定] WITH(NOLOCK)
     WHERE [M_取引設定].[企業CD] = [M_店舗仕入先選択].[企業CD]
       AND [M_取引設定].[仕入先CD] = [M_店舗仕入先選択].[仕入先CD]
       AND [M_取引設定].[発注時ｺﾒﾝﾄ使用区分] = 1
   )
SQL;
        $sql = str_replace("SELECT 0 AS 企業CD, 0 AS 店舗CD", $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix'), $sql);
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
        $stmt->bindStrValue('baseDate', $criteria['baseDate']);

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 入荷予定金額非表示区分の取得。
     *
     * @param string $fcMode FCMode
     * @return bool 金額非表示の場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHideKingaku(string $fcMode): bool
    {
        $aspitSession = $this->getAspitSession();
        if ($aspitSession->workUserType() === UserType::TENPO || $fcMode === FcMode::FC_SEE) {
            //SQL構築
            $sql = 'SELECT ISNULL([入荷予定金額非表示区分], 0) FROM [M_企業修正] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());

            try {
                //単一項目取得
                return ($stmt->selectFirstData() === '1');
            } catch (AspitNoRecordException $e) {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            return false;
        }
    }
    //endregion

    //region ワークテーブルの操作関連のメソッド群
    /**
     * ページセレクトのリスト取得処理。
     *
     * 店舗ユーザの場合などはページセレクトが無いため空で返す。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array ページセレクトのリスト（key-value形式）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageList(array $requestData): array
    {
        $aspitSession = $this->getAspitSession();
        $sortOrder = $requestData['sortOrder'];
        switch ($aspitSession->workUserType()) {
            case UserType::TENPO:
                return [];
        }

        //SQL構築
        switch ($sortOrder) {
            case Thr190Define::SORT_ORDER_SHIIRESAKI:
            case Thr190Define::SORT_ORDER_SHOKUZAI:
            case Thr190Define::SORT_ORDER_DAIBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
                return [];
            case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
            case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                if ($requestData['fcmode'] === FcMode::NORMAL) {
                    return [];
                } else {
                    //企業セレクト
                    $sql = <<<SQL
SELECT DISTINCT
 [SVH_入荷予定一覧2020].[企業CD] AS CODE
,[M_企業].[企業名称] AS NAME
 FROM [SVH_入荷予定一覧2020]
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [SVH_入荷予定一覧2020].[企業CD]
 WHERE [SVH_入荷予定一覧2020].[作成日時] = :createDateTime
 AND [SVH_入荷予定一覧2020].[AspitID] = :aspitId
 ORDER BY
 [SVH_入荷予定一覧2020].[企業CD]
SQL;
                }
                break;
            default:
                //店舗セレクト
                $sql = <<<SQL
SELECT DISTINCT
 CONCAT(FORMAT([SVH_入荷予定一覧2020].[企業CD], '00000000'), FORMAT([SVH_入荷予定一覧2020].[店舗CD], '0000')) AS CODE
,[M_店舗].[店舗名称] AS NAME
 FROM [SVH_入荷予定一覧2020]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [SVH_入荷予定一覧2020].[企業CD]
 AND [M_店舗].[店舗CD] = [SVH_入荷予定一覧2020].[店舗CD]
 WHERE [SVH_入荷予定一覧2020].[作成日時] = :createDateTime
 AND [SVH_入荷予定一覧2020].[AspitID] = :aspitId
 GROUP BY
 [SVH_入荷予定一覧2020].[企業CD]
,[SVH_入荷予定一覧2020].[店舗CD]
,[M_店舗].[店舗名称]
 ORDER BY
 CONCAT(FORMAT([SVH_入荷予定一覧2020].[企業CD], '00000000'), FORMAT([SVH_入荷予定一覧2020].[店舗CD], '0000'))
SQL;
                break;

        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * 現在ページの企業名称を取得する。
     *
     * @param string $pageCode ページセレクトの選択値（企業CD+店舗CD）
     * @return string 企業名称
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPageKigyoName(string $pageCode): string
    {
        $kigyoCode = (int)floor($pageCode / 10000);
        if ($kigyoCode == $this->getAspitSession()->workComCode()) {
            return '自企業';
        } else {
            //SQL構築
            $sql = "SELECT [企業略称] FROM [M_企業] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode";

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);

            try {
                //単一項目取得
                return $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                return '';
            }
        }
    }

    /**
     * 明細の詳細情報リストを取得する。
     *
     * @param array  $requestData 画面からのリクエストデータ
     * @param string $pageCode    ページセレクトの選択値（企業CD or 企業CD+店舗CD）
     * @return array 明細の詳細情報リスト（４次元配列）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDetailList(array $requestData, string $pageCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD]
,[企業名称L]
,[店舗CD]
,[店舗名称]
,[配送種類]
,[仕入先配送部門CD]
,[仕入先配送部門名称]
,[部門CD]
,[部門名称]
,[科目CD]
,[科目名称]
,[企業食材CD]
,[企業食材名称]
,[単価単位]
,[発注単位]
,[単位]
,[レコード種別]
,[発注コメント納品日]
,[発注コメント内容]
,[数量1]
,[数量2]
,[数量3]
,[数量4]
,[数量5]
,[数量6]
,[数量7]
,[金額1]
,[金額2]
,[金額3]
,[金額4]
,[金額5]
,[金額6]
,[金額7]
 FROM [SVH_入荷予定一覧2020]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 ORDER BY [行番号]
SQL;
        $kigyoCode = '';
        $tenpoCode = '';
        switch ($requestData['sortOrder']) {
            case Thr190Define::SORT_ORDER_SHIIRESAKI:
            case Thr190Define::SORT_ORDER_SHOKUZAI:
            case Thr190Define::SORT_ORDER_DAIBUNRUI_SHOKUZAI:
            case Thr190Define::SORT_ORDER_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
                break;
            case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
            case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                if ($requestData['fcmode'] === FcMode::NORMAL) {
                    break;
                } else {
                    //企業のみで絞込
                    $sql = str_replace(' AND [AspitID] = :aspitId', <<<REPLACE
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
REPLACE
                        , $sql);
                    $kigyoCode = $pageCode;
                    break;
                }
            default:
                //企業・店舗で絞込
                $sql = str_replace(' AND [AspitID] = :aspitId', <<<REPLACE
 AND [AspitID] = :aspitId
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
REPLACE
                    , $sql);
                $kigyoCode = (int)floor($pageCode / 10000);
                $tenpoCode = $pageCode % 10000;
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        if ($kigyoCode) {
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
        }
        if ($tenpoCode) {
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
        }

        //複数項目取得
        $data = $stmt->selectArrayData();
        return array_reduce($data, function ($carry, $item) use ($requestData) {
            $code1 = '';
            $text1 = '';
            $code2 = '';
            $text2 = '';
            $code3 = '';
            $text3 = '';
            switch ($requestData['sortOrder']) {
                case Thr190Define::SORT_ORDER_KAMOKU_SHOKUZAI:
                    $code1 = $item['部門CD'] !== '0' ? $item['部門CD'] : '';
                    $text1 = $item['部門CD'] !== '0' ? "部門：{$item['部門CD']} {$item['部門名称']}" : '';
                    $code2 = $item['科目CD'];
                    $text2 = "科目：{$item['科目CD']} {$item['科目名称']}";
                    break;
                case Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_SHOKUZAI:
                case Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_DAIBUNRUI_SHOKUZAI:
                case Thr190Define::SORT_ORDER_KAMOKU_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
                    $code1 = $item['部門CD'] !== '0' ? $item['部門CD'] : '';
                    $text1 = $item['部門CD'] !== '0' ? "部門：{$item['部門CD']} {$item['部門名称']}" : '';
                    $code2 = $item['科目CD'];
                    $text2 = "科目：{$item['科目CD']} {$item['科目名称']}";
                    $code3 = $item['配送種類'] . '_' . $item['仕入先配送部門CD'];
                    $text3 = "仕入先：{$item['仕入先配送部門CD']} {$item['仕入先配送部門名称']}";
                    break;
                case Thr190Define::SORT_ORDER_SHIIRESAKI_SHOKUZAI:
                case Thr190Define::SORT_ORDER_SHIIRESAKI_DAIBUNRUI_SHOKUZAI:
                case Thr190Define::SORT_ORDER_SHIIRESAKI_DAIBUNRUI_CHUBUNRUI_SHOKUZAI:
                    $code1 = $item['部門CD'] !== '0' ? $item['部門CD'] : '';
                    $text1 = $item['部門CD'] !== '0' ? "部門：{$item['部門CD']} {$item['部門名称']}" : '';
                    $code2 = $item['配送種類'] . '_' . $item['仕入先配送部門CD'];
                    $text2 = "仕入先：{$item['仕入先配送部門CD']} {$item['仕入先配送部門名称']}";
                    break;
                case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
                    $code1 = $item['配送種類'] . '_' . $item['仕入先配送部門CD'];
                    $text1 = "仕入先：{$item['仕入先配送部門CD']} {$item['仕入先配送部門名称']}";
                    break;
                case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                    $code1 = $item['企業食材CD'] . '_' . $item['単位'];
                    $text1 = "食材：{$item['企業食材CD']} {$item['企業食材名称']}";
                    break;
            }
            $tankaUnit = '';
            $hacchuUnit = '';
            switch ($requestData['sortOrder']) {
                case Thr190Define::SORT_ORDER_SHIIRESAKI_TENPO:
                case Thr190Define::SORT_ORDER_SHOKUZAI_TENPO:
                    $rowCode = $item['店舗CD'];
                    $rowName = $item['店舗名称'];
                    break;
                case Thr190Define::SORT_ORDER_TENPO_SHIIRESAKI:
                case Thr190Define::SORT_ORDER_SHIIRESAKI:
                    $rowCode = $item['仕入先配送部門CD'];
                    $rowName = $item['仕入先配送部門名称'];
                    break;
                default:
                    $rowCode = $item['企業食材CD'];
                    $rowName = $item['企業食材名称'];
                    $hacchuUnit = $item['発注単位'];
                    $tankaUnit = $item['単価単位'];
                    break;
            }
            if (!array_key_exists($code1, $carry)) {
                $carry[$code1] = ['text' => $text1, 'list' => []];
                if ($requestData['sortOrder'] === Thr190Define::SORT_ORDER_SHOKUZAI_TENPO) {
                    $carry[$code1] += [
                        'shokuzaiCode' => $item['企業食材CD'],
                        'shokuzaiName' => $item['企業食材名称'],
                        'tankaUnit'    => $item['単価単位'],
                        'hacchuUnit'   => $item['発注単位'],
                    ];
                }
            }
            if (!array_key_exists($code2, $carry[$code1]['list'])) {
                $carry[$code1]['list'][$code2] = ['text' => $text2, 'commentList' => [], 'list' => []];
            }
            if (!array_key_exists($code3, $carry[$code1]['list'][$code2]['list'])) {
                $carry[$code1]['list'][$code2]['list'][$code3] = ['text' => $text3, 'list' => []];
            }
            if ($item['レコード種別'] === Thr190Define::RECORD_TYPE_COMMENT) {
                $nouhinDate = $item['発注コメント納品日'];
                if (!array_key_exists($nouhinDate, $carry[$code1]['list'][$code2]['commentList'])) {
                    $carry[$code1]['list'][$code2]['commentList'][$nouhinDate] = ['date' => $nouhinDate, 'comment' => []];
                }
                $carry[$code1]['list'][$code2]['commentList'][$nouhinDate]['comment'][] = $item['発注コメント内容'];
            } else {
                $row = [
                    'rowCode'        => $rowCode,
                    'rowName'        => $rowName,
                    'quantity_Total' => '0',
                    'kingaku_Total'  => '0',
                    'unitName'       => $item['単位'],
                    'recordType'     => $item['レコード種別'],
                ];
                if ($tankaUnit || $hacchuUnit) {
                    $row += ['tankaUnit' => $tankaUnit, 'hacchuUnit' => $hacchuUnit];
                }
                for ($idx = 1; $idx <= $requestData['targetDateRange']; $idx++) {
                    $row["quantity_{$idx}"] = $item["数量{$idx}"];
                    $row["kingaku_{$idx}"] = $item["金額{$idx}"];
                    if ($item["数量{$idx}"] > '') {
                        $row['quantity_Total'] = bcadd($row['quantity_Total'], $item["数量{$idx}"], 3);
                    }
                    if ($item["金額{$idx}"] > '') {
                        $row['kingaku_Total'] = bcadd($row['kingaku_Total'], $item["金額{$idx}"]);
                    }
                }
                $carry[$code1]['list'][$code2]['list'][$code3]['list'][] = $row;
            }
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
            'logonUserId'       => $aspitSession->logonUserId(),
            'workUserType'      => $aspitSession->workUserType(),
            'workComCode'       => $aspitSession->workComCode(),
            'workBrcCode'       => $aspitSession->workBrcCode(),
            'dataKubun'         => $requestData['dataKubun'],
            'showHacchuComment' => $requestData['showHacchuComment'],
            'unitKubun'         => $requestData['unitKubun'],
            'showMeisaiCode'    => $requestData['showMeisaiCode'],
            'meisaiDataKubun'   => $requestData['meisaiDataKubun'],
            'targetDateFrom'    => $requestData['targetDateFrom'],
            'targetDateRange'   => $requestData['targetDateRange'],
            'bumon'             => $requestData['bumon'],
            'kamoku'            => $requestData['kamoku'],
            'shiiresaki'        => $requestData['shiiresaki'],
            'sortOrder'         => $requestData['sortOrder'],
            'fcmode'            => $requestData['fcmode'],
            'createDateTime'    => $requestData['createDateTime'],
            'pageCode'          => $requestData['pageCode'],
        ];
        if ($configurePdfData) {
            $optionCriteria += [
                'formatPage' => $configurePdfData['formatPage'],
                'formatDate' => $configurePdfData['formatDate'],
                'formatTime' => $configurePdfData['formatTime'],
            ];
        }
        $dao->insertCriteria($createDateTime, '', '', $optionCriteria);

        //[W_バッチ連携抽出条件_選択店舗]への登録
        if ($aspitSession->workUserType() === UserType::TENPO) {
            $tenpoPkeyList = [sprintf('%08d%04d', $aspitSession->workComCode(), $aspitSession->workBrcCode())];
        } else {
            $tenpoPkeyList = explode(',', $requestData['tenpo']);
        }
        $dao->insertCriteria_Tenpo($createDateTime, $requestData['fcmode'], $requestData['tenpoKubun'], '', $tenpoPkeyList, $requestData['kigyo']);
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

        //・出力区分
        $criteria = Thr190Define::getDataKubunName($requestData['dataKubun']);
        $criteriaList[] = ['name' => '出力区分', 'value' => $criteria];

        //・発注コメント表示
        $criteria = $requestData['showHacchuComment'] ? 'あり' : '無し';
        $criteriaList[] = ['name' => '発注コメント表示', 'value' => $criteria];

        //・表示単位
        $criteria = Thr190Define::getUnitKubunName($requestData['unitKubun']);
        $criteriaList[] = ['name' => '表示単位', 'value' => $criteria];

        //・明細コード表示
        $criteria = Thr190Define::getShowKubunName($requestData['showMeisaiCode']);
        $criteriaList[] = ['name' => '明細コード表示', 'value' => $criteria];

        //・表示内容
        $criteria = Thr190Define::getMeisaiDataKubunName($requestData['meisaiDataKubun']);
        $criteriaList[] = ['name' => '表示内容', 'value' => $criteria];

        //・基点納品日
        $targetDateFrom = date_create_immutable($requestData['targetDateFrom']);
        $criteria = $targetDateFrom->format(DateTimeUtility::DATE_JP);
        $criteria .= '(' . DateTimeUtility::getWeekdayAbbr($targetDateFrom) . ') より' . $requestData['targetDateRange'] . '日間';
        $criteriaList[] = ['name' => '基点納品日', 'value' => $criteria];

        //・企業
        if ($requestData['pageName'] && Thr190Define::hasPageBreak_Kigyo($requestData['sortOrder']) && !Thr190Define::hasPageBreak_Tenpo($requestData['sortOrder'])) {
            $criteriaList[] = ['name' => '企業', 'value' => $requestData['pageName']];
        } elseif ($requestData['kigyoName']) {
            $criteriaList[] = ['name' => '企業', 'value' => $requestData['kigyoName']];
        }

        //・店舗
        if ($requestData['pageName'] && Thr190Define::hasPageBreak_Tenpo($requestData['sortOrder'])) {
            $criteriaList[] = ['name' => '店舗', 'value' => $requestData['pageName']];
        } elseif ($requestData['tenpoName']) {
            $criteriaList[] = ['name' => '店舗', 'value' => $requestData['tenpoName']];
        }

        //・部門
        if ($requestData['bumonName']) {
            $criteriaList[] = ['name' => '部門', 'value' => $requestData['bumonName']];
        }

        //・科目
        if ($requestData['kamokuName']) {
            $criteriaList[] = ['name' => '科目', 'value' => $requestData['kamokuName']];
        }

        //・仕入先
        if ($requestData['shiiresakiName']) {
            $criteriaList[] = ['name' => '仕入先', 'value' => $requestData['shiiresakiName']];
        }

        //・出力順
        $criteria = Thr190Define::getSortOrderName($requestData['sortOrder']);
        $criteriaList[] = ['name' => '出力順', 'value' => $criteria];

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
