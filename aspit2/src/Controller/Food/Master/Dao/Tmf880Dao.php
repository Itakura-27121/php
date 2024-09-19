<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxEigyoshoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Master\Item\Tmf880Define;


/**
 * 「配送・締時間設定(臨時)」画面のDAOクラス。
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
 * @version  Rev 24.9.9   V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 川村
 */
class Tmf880Dao extends BaseAspitFoodDao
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

    //region index等での利用を想定したメソッド群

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
     * 営業所リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistEigyoshoList(array $criteria): bool
    {
        $dao = new SelectboxEigyoshoDao($this->info);
        return $dao->selectExistList($criteria);
    }

    //endregion

    //region loadLayerSingleでの利用を想定したメソッド

    /**
     * 選択明細に紐づく更新対象レコード取得処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectSingleData(array $criteria): array
    {
        //キー配列取得
        $rowKey = $criteria['checkRow'][0];
        $keyData = $this->getSplitKeyByRowKey($rowKey);
        $data['rowKey'] = $rowKey;

        //取得項目の取得
        //・営業所名
        $eigyoshoName = '全営業所';
        if ($keyData['eigyoshoCode'] > 0) {
            try {
                $sql = "SELECT [営業所略称] FROM [M_仕入先営業所] WITH(NOLOCK) WHERE [仕入先CD] = :shiiresakiCode AND [営業所CD] = :eigyoshoCode";
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('shiiresakiCode', $keyData['shiiresakiCode']);
                $stmt->bindIntValue('eigyoshoCode', $keyData['eigyoshoCode']);
                //単一項目取得
                $eigyoshoName = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //初期値を採用
            }
        }

        //・企業名
        $kigyoName = '';
        if ($keyData['kigyoCode'] > 0) {
            try {
                $sql = "SELECT [企業略称] FROM [M_企業] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode";
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $keyData['kigyoCode']);
                //単一項目取得
                $kigyoName = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //初期値を採用
            }
        }

        //・店舗名
        $tenpoName = '';
        if ($keyData['tenpoCode'] > 0) {
            try {
                $sql = "SELECT [店舗名称] FROM [M_店舗] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode";
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $keyData['kigyoCode']);
                $stmt->bindIntValue('tenpoCode', $keyData['tenpoCode']);
                //単一項目取得
                $tenpoName = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //初期値を採用
            }
        }

        //・配送パターン名
        switch ($keyData['haisouPatternCode']) {
            case 0:
                $haisouPatternName = '基本配送';
                break;
            case 99999:
                $haisouPatternName = '全配送';
                break;
            default:
                try {
                    $sql = "SELECT [配送ﾊﾟﾀｰﾝ名称] FROM [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [仕入先CD] = :shiiresakiCode AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode";
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindIntValue('kigyoCode', $keyData['kigyoCode']);
                    $stmt->bindIntValue('shiiresakiCode', $keyData['shiiresakiCode']);
                    $stmt->bindIntValue('haisouPatternCode', $keyData['haisouPatternCode']);
                    //単一項目取得
                    $haisouPatternName = $stmt->selectFirstData();
                } catch (AspitNoRecordException $e) {
                    $haisouPatternName = '';
                }
                break;
        }
        $data['配送パターン名'] = $haisouPatternName;

        //・処理対象
        //営業所 + 企業 + 店舗
        if ($keyData['eigyoshoCode'] > 0) {
            $targetName = "{$keyData['eigyoshoCode']}：$eigyoshoName";
        } else {
            //全営業所の場合、コード表示なし
            $targetName = $eigyoshoName;
        }
        if ($keyData['kigyoCode'] > 0) {
            $targetName .= "　{$keyData['kigyoCode']}：$kigyoName";
        }
        if ($keyData['tenpoCode'] > 0) {
            $targetName .= "　{$keyData['tenpoCode']}：$tenpoName";
        }
        $data['処理対象'] = $targetName;

        //・設定操作
        $data['設定操作'] = $keyData['operation'];

        //・対象日付
        $data['対象日付'] = $keyData['targetDate'];

        switch ($keyData['operation']) {
            case Tmf880Define::OPERATION_HOLIDAY:
                $data['休日期間'] = $this->selectSingleData_holiday($keyData);
                $data['リードタイム'] = 0;
                $data['締時間'] = '';
                break;
            case Tmf880Define::OPERATION_HAISOU:
                $data['休日期間'] = 1;
                $data['リードタイム'] = $this->selectSingleData_leadTime($keyData);
                $data['締時間'] = $this->selectSingleData_shimeTime($keyData);
                break;
            case Tmf880Define::OPERATION_SHIME_TIME:
                $data['休日期間'] = 1;
                $data['リードタイム'] = 0;
                $data['締時間'] = $this->selectSingleData_shimeTime($keyData);
                break;
            default:
                //想定外エラー
                throw new AspitUnexpectedException();
        }

        //画面表示用データを返却
        return $data;
    }

    /**
     * 休日期間取得処理。
     *
     *  TODO 未実装
     *
     * @param array $keyData キー配列
     * @return string 休日期間
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSingleData_holiday(array $keyData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT '31' AS 休日期間
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        // $stmt->bindIntValue('prototypeCode', $requestData['code']);
        //単一項目取得
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //初期値
            return '1';
        }
    }

    /**
     * リードタイム取得処理。
     *
     *  TODO 未実装
     *
     * @param array $keyData キー配列
     * @return string リードタイム
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSingleData_leadTime(array $keyData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT '14' AS リードタイム
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        // $stmt->bindIntValue('prototypeCode', $requestData['code']);
        //単一項目取得
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //初期値
            return '-1';
        }
    }

    /**
     * 締時間取得処理。
     *
     * TODO 未実装
     *
     * @param array $keyData キー配列
     * @return string 締時間
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSingleData_shimeTime(array $keyData): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT '00:00' AS 締時間
SQL;
        //TODO 配送のとき、M_仕入先ｶﾚﾝﾀﾞに紐づく締時間を取得
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        // $stmt->bindIntValue('prototypeCode', $requestData['code']);
        //単一項目取得
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //初期値
            return '';
        }
    }

    //endregion

    //region loadCalenderでの利用を想定したメソッド

    /**
     * カレンダー情報の取得処理。
     *
     * TODO: 未実装
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCalender(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [年月日]
,0 AS 祝祭日真偽
,1 AS 配送設定有無
,1 AS 締時間設定有無
,1 AS 休日設定有無
FROM [Z_年月日] WITH(NOLOCK)
WHERE [年月日] >= :targetDateFrom
AND [年月日] <= :targetDateTo
ORDER BY [年月日]
SQL;
        //TODO 抽出条件

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('targetDateFrom', $criteria['targetDateFrom']);
        $stmt->bindStrValue('targetDateTo', $criteria['targetDateTo']);
        return $stmt->selectArrayData();
    }

    //endregion

    //region loadSelectionでの利用を想定したメソッド
    /**
     * 設定対象選択情報の取得処理。
     *
     * TODO: 未実装
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectSelection(array $criteria): array
    {
        //TODO 設定件数=対象期間のうち、M_仕入先ｶﾚﾝﾀﾞ、M_発注締時間の件数を取得する
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 TMP.[仕入先CD]
,TMP.[営業所CD]
,TMP.[企業CD]
,TMP.[店舗CD]
,CASE WHEN TMP.[営業所CD] > 0 THEN ISNULL([M_仕入先営業所].[営業所略称], '') ELSE '全営業所' END AS [営業所名]
,[M_企業].[企業略称] AS [企業名]
,[M_店舗].[店舗名称] AS [店舗名]
,1 AS [設定件数]
FROM
(SELECT
 [M_企業選択].[仕入先CD]
,0 AS [営業所CD]
,[M_店舗].[企業CD]
,[M_店舗].[店舗CD]
 FROM [M_企業選択] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_企業選択].[企業CD]
UNION ALL
 SELECT
 [仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
 FROM [M_仕入先営業所設定] WITH(NOLOCK)
) AS TMP
 INNER JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = TMP.[企業CD]
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = TMP.[企業CD]
 AND [M_店舗].[店舗CD] = TMP.[店舗CD]
 LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
 ON [M_仕入先営業所].[仕入先CD] = TMP.[仕入先CD]
 AND [M_仕入先営業所].[営業所CD] = TMP.[営業所CD]
 WHERE TMP.[仕入先CD] = :workComCode
 AND EXISTS
(SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)
 WHERE [M_店舗仕入先選択].[仕入先CD] = TMP.[仕入先CD]
 AND [M_店舗仕入先選択].[企業CD] = TMP.[企業CD]
 AND [M_店舗仕入先選択].[店舗CD] = TMP.[店舗CD]
)
 AND EXISTS
(SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 店舗サブクエリ
 WHERE 店舗サブクエリ.[企業CD] = TMP.[企業CD]
 AND 店舗サブクエリ.[店舗CD] = TMP.[店舗CD]
)
SQL;
        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('workComCode', $aspitSession->workComCode());

        //店舗サブクエリの絞り込み
        $subQuery = $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', []);
        $sql = str_replace('SELECT 0 AS 企業CD, 0 AS 店舗CD', $subQuery, $sql);

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 営業所名
        //--------------------
        if (!in_array(0, $criteria['eigyosho'])) {
            $partsList = [];
            for ($idx = 0; $idx < count($criteria['eigyosho']); $idx++) {
                $parameter = ':eigyoshoCode_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterInfoList->addStrValue($parameter, $criteria['eigyosho'][$idx]);
                $partsList[] = $parameter;
            }
            $sql .= " AND TMP.[営業所CD] IN (" . implode(',', $partsList) . ')';
        }

        //--------------------
        // 企業名
        //--------------------
        if ($criteria['kigyo'] > 0) {
            $sql .= ' AND TMP.[企業CD] = :kigyoCode';
            $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyo']);
        }

        //--------------------
        // 店舗名
        //--------------------
        if (!in_array(0, $criteria['tenpo'])) {
            $partsList = [];
            for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                $parameter = ':tenpoPkey_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $parameterInfoList->addStrValue($parameter, $criteria['tenpo'][$idx]);
                $partsList[] = $parameter;
            }
            $sql .= " AND RIGHT('00000000' + CONVERT(VARCHAR, TMP.[企業CD]), 8) + RIGHT('0000' + CONVERT(VARCHAR, TMP.[店舗CD]), 4) IN (" . implode(',', $partsList) . ')';
        }

        //--------------------
        // 順序
        //--------------------
        $sql .= ' ORDER BY TMP.[営業所CD], TMP.[企業CD], TMP.[店舗CD] ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $aspitSession->workComCode(), $aspitSession->workBrcCode());
        //複数項目取得
        $data = $stmt->selectArrayData();
        //グループ行出力の為、構造を組み替える。以下のような構造
        //[
        //  ['key'     => 設定対象キー(企業CD=0,店舗CD=0),
        //   'text'    => 営業所名,
        //   'count'   => kigyoList + tenpoList + rowList,
        //   'rowList' => [M_仕入先ｶﾚﾝﾀﾞ, M_発注締時間],
        //   'kigyoList' => [
        //     'key'     => 設定対象キー(店舗CD=0),
        //     'text'    => 企業名,
        //     'rowList' => [M_仕入先ｶﾚﾝﾀﾞ, M_発注締時間],
        //     'tenpoList' => [
        //       'key'     => 設定対象キー,
        //       'text'    => 店舗名,
        //       'rowList' => [M_仕入先ｶﾚﾝﾀﾞ, M_発注締時間],
        //     ]
        //  ]
        //];
        $isGetRowData = $criteria['loadTypeFrom'] === Tmf880Define::LOAD_TYPE_MEISAI;
        return array_reduce($data, function ($carry, $item) use ($isGetRowData) {
            $key0 = $item['仕入先CD'];
            $key1 = $item['営業所CD'];
            $key2 = $item['企業CD'];
            $key3 = $item['店舗CD'];
            if (!array_key_exists($key1, $carry)) {
                $carry[$key1] = [
                    'key'       => $this->getCombineKeyBySelectionKey($key0, $key1, '0', '0'),
                    'text'      => $item['営業所CD'] > 0 ? "{$item['営業所CD']}：{$item['営業所名']}" : $item['営業所名'],
                    'count'     => 0,
                    'rowList'   => [],
                    'kigyoList' => [],
                ];
                if ($isGetRowData) {
                    $rowData = $this->selectRowDataInSelection($key0, $key1, '0', '0');
                    $carry[$key1]['rowList'] = $rowData;
                    $carry[$key1]['count'] += count($rowData);
                }
            }
            if (!array_key_exists($key2, $carry[$key1]['kigyoList'])) {
                $carry[$key1]['kigyoList'][$key2] = [
                    'key'       => $this->getCombineKeyBySelectionKey($key0, $key1, $key2, '0'),
                    'text'      => "{$item['企業CD']}：{$item['企業名']}",
                    'rowList'   => [],
                    'tenpoList' => [],
                ];
                $carry[$key1]['count'] += 1;
                if ($isGetRowData && $item['設定件数']) {
                    $rowData = $this->selectRowDataInSelection($key0, $key1, $key2, '0');
                    $carry[$key1]['kigyoList'][$key2]['rowList'] = $rowData;
                    $carry[$key1]['count'] += count($rowData);
                }
            }
            if (!array_key_exists($key3, $carry[$key1]['kigyoList'][$key2]['tenpoList'])) {
                $carry[$key1]['kigyoList'][$key2]['tenpoList'][$key3] = [
                    'key'     => $this->getCombineKeyBySelectionKey($key0, $key1, $key2, $key3),
                    'text'    => "{$item['店舗CD']}：{$item['店舗名']}",
                    'rowList' => [],
                ];
                $carry[$key1]['count'] += 1;
                if ($isGetRowData && $item['設定件数']) {
                    $rowData = $this->selectRowDataInSelection($key0, $key1, $key2, $key3);
                    $carry[$key1]['kigyoList'][$key2]['tenpoList'][$key3]['rowList'] = $rowData;
                    $carry[$key1]['count'] += count($rowData);
                }
            }
            return $carry;
        }, []);
    }

    /**
     * 休日・追加配送・締時間の取得処理。
     *
     * TODO: 未実装
     *
     * @param string $shiiresakiCode 仕入先CD
     * @param string $eigyoshoCode   営業所CD
     * @param string $kigyoCode      企業CD
     * @param string $tenpoCode      店舗CD
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectRowDataInSelection(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode): array
    {
        //定数を展開する
        $def = function ($s) {
            return $s;
        };

        //SQL構築
        $sql = <<<SQL
SELECT *
FROM
(SELECT
 {$def(Tmf880Define::OPERATION_HOLIDAY)} AS [設定区分]
,'' AS [対象日付]
,'0' AS [配送パターンCD]
,'' AS [配送パターン名]
,'' AS [納品日]
,'' AS [発注日]
,'' AS [締時間]
FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
UNION ALL
SELECT
 {$def(Tmf880Define::OPERATION_HAISOU)} AS [設定区分]
,'' AS [対象日付]
,'0' AS [配送パターンCD]
,'' AS [配送パターン名]
,'' AS [納品日]
,'' AS [発注日]
,'' AS [締時間]
FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
UNION ALL
SELECT
 {$def(Tmf880Define::OPERATION_SHIME_TIME)} AS [設定区分]
,'' AS [対象日付]
,'0' AS [配送パターンCD]
,'' AS [配送パターン名]
,'' AS [納品日]
,'' AS [発注日]
,'' AS [締時間]
FROM [M_発注締時間] WITH(NOLOCK)
) AS TMP
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //return $stmt->selectArrayData();
        //TODO ↓ダミー
        $data = [];
        for ($o = 1; $o <= 3; $o++) {
            $operation = (string)$o;
            for ($i = 0; $i < rand(0, 1); $i++) {
                $row = [];
                $haisouPatternCode = '0';
                $targetDate = date_create_immutable('today')->modify('+' . $i . ' day');
                $row['key'] = $this->getCombineKeyBySelectionKey($operation, $shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate->format('Ymd'));
                $row['対象日付'] = $targetDate->format(DateTimeUtility::DATE);
                $row['設定区分'] = $operation;
                $row['設定区分表示'] = Tmf880Define::getOperationList123()[$operation];
                $row['配送パターンCD'] = $haisouPatternCode;
                $row['配送パターン名'] = '基本配送';
                switch ($operation) {
                    case Tmf880Define::OPERATION_HOLIDAY:
                        $row['納品日'] = '';
                        $row['発注日'] = '';
                        $row['締時間'] = '';
                        break;
                    case Tmf880Define::OPERATION_HAISOU:
                        $row['納品日'] = $targetDate->format(DateTimeUtility::DATE);;
                        $row['発注日'] = date_create_immutable('today')->format(DateTimeUtility::DATE);
                        $row['締時間'] = '28:00(04:00)';
                        break;
                    case Tmf880Define::OPERATION_SHIME_TIME:
                        $row['納品日'] = '';
                        $row['発注日'] = $targetDate->format(DateTimeUtility::DATE);;
                        $row['締時間'] = '28:00(04:00)';
                        break;
                    default:
                        //想定外エラー
                        throw new AspitUnexpectedException();
                }
                $data[] = $row;
            }
        }
        //TODO ↑ダミー
        return $data;
    }

    //endregion

    //region キー情報の結合処理・分割処理

    /**
     * 設定対象キーをキー配列に変換する処理。
     *
     * - 0:仕入先CD
     * - 1:営業所CD
     * - 2:企業CD
     * - 3:店舗CD
     *
     * @param string $key 設定対象キー
     * @return array キー配列
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    private function getSplitKeyBySelectionKey(string $key): array
    {
        //仕入先CD + 営業所CD + 企業CD + 店舗CD
        $lengths = [8, 4, 8, 4];
        $result = $this->split($key, $lengths);
        return [
            'shiiresakiCode' => (string)intval($result[0]),
            'eigyoshoCode'   => (string)intval($result[1]),
            'kigyoCode'      => (string)intval($result[2]),
            'tenpoCode'      => (string)intval($result[3]),
        ];
    }

    /**
     * 設定済みキーをキー配列に変換する処理。
     *
     * - 0:設定区分
     * - 1:仕入先CD
     * - 2:営業所CD
     * - 3:企業CD
     * - 4:店舗CD
     * - 5:配送パターンCD
     * - 6:対象日付(Ymd)
     *
     * @param string $key 設定済みキー
     * @return array キー配列
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    private function getSplitKeyByRowKey(string $key): array
    {
        //設定区分 + 仕入先CD + 営業所CD + 企業CD + 店舗CD + 配送パターンCD + 対象日付(Ymd)
        $lengths = [1, 8, 4, 8, 4, 5, 8];
        $result = $this->split($key, $lengths);
        return [
            'operation'         => $result[0],
            'shiiresakiCode'    => (string)intval($result[1]),
            'eigyoshoCode'      => (string)intval($result[2]),
            'kigyoCode'         => (string)intval($result[3]),
            'tenpoCode'         => (string)intval($result[4]),
            'haisouPatternCode' => (string)intval($result[5]),
            'targetDate'        => date_create_immutable($result[6])->format(DateTimeUtility::DATE),
        ];
    }

    /**
     * キー配列を設定対象キーに変換する処理。
     *
     * - 0:仕入先CD
     * - 1:営業所CD
     * - 2:企業CD
     * - 3:店舗CD
     *
     * @param string $key0 仕入先CD
     * @param string $key1 営業所CD
     * @param string $key2 企業CD
     * @param string $key3 店舗CD
     * @return string キー文字列
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    private function getCombineKeyBySelectionKey(string $key0, string $key1, string $key2, string $key3): string
    {
        //仕入先CD + 営業所CD + 企業CD + 店舗CD
        $parts = [$key0, $key1, $key2, $key3];
        $lengths = [8, 4, 8, 4];
        return $this->combine($parts, $lengths);
    }

    /**
     * キー配列を設定済みキーに変換する処理。
     *
     * - 0:設定区分
     * - 1:仕入先CD
     * - 2:営業所CD
     * - 3:企業CD
     * - 4:店舗CD
     * - 5:配送パターンCD
     * - 6:対象日付(Ymd)
     *
     * @param string $key0 設定区分
     * @param string $key1 仕入先CD
     * @param string $key2 営業所CD
     * @param string $key3 企業CD
     * @param string $key4 店舗CD
     * @param string $key5 配送パターンCD
     * @param string $key6 対象日付(Ymd)
     * @return string キー文字列
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    private function getCombineKeyByRowKey(string $key0, string $key1, string $key2, string $key3, string $key4, string $key5, string $key6): string
    {
        //設定区分 + 仕入先CD + 営業所CD + 企業CD + 店舗CD + 配送パターンCD + 対象日付(Ymd)
        $parts = [$key0, $key1, $key2, $key3, $key4, $key5, $key6];
        $lengths = [1, 8, 4, 8, 4, 5, 8];
        return $this->combine($parts, $lengths);
    }

    /**
     * 指定文字列を指定長さで分割する処理
     *
     * @param string $string  分割する文字列
     * @param array  $lengths 各文字列の長さの配列
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    private function split(string $string, array $lengths): array
    {
        if (array_sum($lengths) > strlen($string)) {
            throw new AspitUnexpectedException();
        }
        $result = [];
        $start = 0;
        foreach ($lengths as $length) {
            $result[] = substr($string, $start, $length);
            $start += $length;
        }
        return $result;
    }

    /**
     * 指定文字列配列を指定長さで結合する処理
     *
     * @param array $parts   結合する文字列配列
     * @param array $lengths 各文字列の長さの配列
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    private function combine(array $parts, array $lengths): string
    {
        if (count($parts) !== count($lengths)) {
            throw new AspitUnexpectedException();
        }
        // $parts と $lengths を連想配列で対応付ける
        $lengthMap = array_combine($parts, $lengths);
        return implode('', array_map(function ($substring) use ($lengthMap) {
            return str_pad($substring, $lengthMap[$substring], '0', STR_PAD_LEFT);
        }, $parts));
    }

    //endregion

    //region セレクトボックス用のリスト取得メソッド

    /**
     * 配送パターンリスト取得処理。
     *
     * TODO 未実装
     *
     * @param array $requestData 検索条件（画面からのリクエストデータ）
     * @return array 配送パターンリスト
     * @throws AspitException DBエラー発生時
     */
    public function selectDeliveryPatternList(array $requestData): array
    {
        //TODO 基本配送、全配送が必要
        //TODO 共通Daoを使っているが個別実装が必要かも？

        //仕入先配送パターン
//        $dao = new SelectboxShiiresakiDeliveryPatternDao($this->info);
//        $criteria = [
//            'kigyoCode'      => $requestData['shiiresakiCode'],
//            'shiiresakiCode' => $this->getAspitSession()->workComCode(),
//        ];
//        return $dao->selectList($criteria);
        //TODO ↓ダミー
        return [
            '0'     => '基本配送',
            '99999' => '全配送',
        ];
    }

    /**
     * 休日期間リスト取得処理。
     *
     * @return array 休日期間リスト
     */
    public function selectHolidayPeriodList(): array
    {
        $options = [];
        for ($i = 1; $i <= 31; $i++) {
            $options[$i] = mb_convert_kana("{$i}日間", 'n');;
        }
        return $options;
    }

    /**
     * リードタイムリスト取得処理。
     *
     * [0 => '当日', 1 => '前日', 2 => '２日前', 3 => '３日前', …]のようなリストを返却する
     *
     * @return array リードタイムリスト
     */
    public function selectPreviousDaysList(): array
    {
        $options = [];
        for ($i = 0; $i <= 14; $i++) {
            switch ($i) {
                case 0:
                    $text = '当日';
                    break;
                case 1:
                    $text = '前日';
                    break;
                default:
                    $text = mb_convert_kana("{$i}日前", 'n');
                    break;
            }
            $options[$i] = $text;
        }
        return $options;
    }

    /**
     * 締時間リスト取得処理。
     *
     * $shortFormatがfalseの場合、日付を跨る時刻を「28:00 (04:00)」のように出力する
     * $shortFormatがtrueの場合、「28:00」のようにして実時刻を付加しない
     *
     * @param bool $shortFormat 短いフォーマットにするかどうか
     * @return array 締時間リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSwitchTime(bool $shortFormat = false): array
    {
        //発注日切替時間
        $dao = new MControlDao($this->info);
        $switchTime = $dao->selectData()['発注日切替時間'];
        //間隔(分)
        $interval = 30;

        //・リストの作成（[発注日切替時間] + 30m, [発注日切替時間] + 60m,・・・, [発注日切替時間]）
        $options = [];
        $endTime = date_create_immutable($switchTime);
        $currentTime = $endTime->modify("+$interval minutes");
        $endTime = $endTime->modify('+1 day');
        while ($currentTime <= $endTime) {
            $time = $currentTime->format('H:i');
            $hour = (int)$currentTime->format('H');
            if ($time <= $switchTime) {
                if ($shortFormat) {
                    $formatTime = sprintf("%02d:%s", $hour + 24, $currentTime->format('i'));
                } else {
                    //日付を跨る場合は、「28:00 (04:00)」のようにする
                    $formatTime = sprintf("%02d:%s (%s)", $hour + 24, $currentTime->format('i'), $time);
                }
            } else {
                $formatTime = $time;
            }
            $options[$time] = $formatTime;
            $currentTime = $currentTime->modify("+$interval minutes");
        }
        return $options;
    }

    //endregion

    //region ワークテーブルの操作関連のサンプルメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WZ_PHPプロトタイプ用]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WZ_PHPプロトタイプ用]
([作成日時]
,[AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
 FROM [Z_プロトタイプ用] WITH(NOLOCK)
 WHERE [プロトタイプCD] > 0
SQL;
        //TODO: ParameterInfoListの利用は条件分岐パラメータが多い場合に推奨
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // コード
        //--------------------
        $protoCodeList = [];
        switch ($criteria['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] = :protoCodeFrom';
                    $parameterInfoList->addIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                break;
            case CodeMethod::MULTIPLE:
                if ($this->notEmpty($criteria['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['protoCodeList']));
                }
                if ($protoCodeList) {
                    $parameterList = [];
                    for ($idx = 0; $idx < count($protoCodeList); $idx++) {
                        $parameter = 'protoCode_' . str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
                        $parameterList[] = ':' . $parameter;
                        $parameterInfoList->addIntValue($parameter, $protoCodeList[$idx]);
                    }
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] IN (' . implode(',', $parameterList) . ')';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] LIKE :protoCodeLike';
                    //TODO: 前方一致検索では formatToForwardMatch() を使うこと
                    $protoCodeLike = $this->formatToForwardMatch($criteria['protoCodeFrom']);
                    $parameterInfoList->addStrValue('protoCodeLike', $protoCodeLike);
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($criteria['protoCodeFrom'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] >= :protoCodeFrom';
                    $parameterInfoList->addIntValue('protoCodeFrom', $criteria['protoCodeFrom']);
                }
                if ($this->notEmpty($criteria['protoCodeTo'])) {
                    $sql .= ' AND [Z_プロトタイプ用].[プロトタイプCD] <= :protoCodeTo';
                    $parameterInfoList->addIntValue('protoCodeTo', $criteria['protoCodeTo']);
                }
                break;
        }

        //--------------------
        // 名称
        //--------------------
        if ($this->notEmpty($criteria['protoName'])) {
            $sql .= ' AND [Z_プロトタイプ用].[プロトタイプ名称] like :protoName';
            //TODO: あいまい検索では formatToFuzzySearch() を使うこと
            $protoNameLike = $this->formatToFuzzySearch($criteria['protoName']);
            $parameterInfoList->addStrValue('protoName', $protoNameLike);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     * TODO: 並び替えを動的に変更する場合、このメソッドに引数を増やして対応することを想定
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [WZ_PHPプロトタイプ用].[作成日時]
,[WZ_PHPプロトタイプ用].[AspitID]
,[WZ_PHPプロトタイプ用].[プロトタイプCD]
,ROW_NUMBER() OVER (ORDER BY [WZ_PHPプロトタイプ用].[プロトタイプCD]) AS 行番号
 FROM [WZ_PHPプロトタイプ用]
 WHERE [WZ_PHPプロトタイプ用].[作成日時] = :createDateTime
 AND [WZ_PHPプロトタイプ用].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WZ_PHPプロトタイプ用].[作成日時]
 AND TMP.[AspitID] = [WZ_PHPプロトタイプ用].[AspitID]
 AND TMP.[プロトタイプCD] = [WZ_PHPプロトタイプ用].[プロトタイプCD]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ページ遷移や更新要求のリクエストによるワークテーブル更新処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkByRequestData(string $createDateTime, array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WZ_PHPプロトタイプ用] SET
 [プロトタイプ名称] = :name
,[プロトタイプ区分] = :kubun
,[プロトタイプ数量] = :amount
,[プロトタイプ倍率] = :rate
,[プロトタイプファイル名] = :fileName
,[削除フラグ] = :deleteFlag
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [プロトタイプCD] = :code
SQL;
        if (array_key_exists('key', $requestData)) {
            $maxKey = (int)$requestData['key'];
            for ($key = 0; $key <= $maxKey; $key++) {
                //行番号の情報があるレコードを１行ずつ更新する
                //TODO: デフォルト値の追加によりチェックボックス等の漏れを防止
                $requestData += [
                    'code_' . $key       => '',
                    'name_' . $key       => '',
                    'kubun_' . $key      => 0,
                    'amount_' . $key     => 0,
                    'rate_' . $key       => 0,
                    'fileName_' . $key   => '',
                    'deleteFlag_' . $key => 0,
                ];

                if ($this->notEmpty($requestData['code_' . $key])) {
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindStrValue('createDateTime', $createDateTime);
                    $stmt->bindStrValue('aspitId', $this->getAspitID());
                    $stmt->bindIntValue('code', $requestData['code_' . $key]);
                    $stmt->bindStrValue('name', $requestData['name_' . $key]);
                    $stmt->bindIntValue('kubun', $requestData['kubun_' . $key]);
                    $stmt->bindIntValue('amount', $requestData['amount_' . $key]);
                    $stmt->bindDecValue('rate', $requestData['rate_' . $key]);
                    $stmt->bindStrValue('fileName', $requestData['fileName_' . $key]);
                    $stmt->bindBoolValue('deleteFlag', ($requestData['deleteFlag_' . $key] === '1'));
                    //更新処理
                    $stmt->executeSql();
                }
            }
        }
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string     $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [プロトタイプCD]
,[プロトタイプ名称]
,[プロトタイプ区分]
,[プロトタイプ数量]
,[プロトタイプ倍率]
,[プロトタイプファイル名]
,[ﾕｰｻﾞID]
,[更新日付]
,[行番号]
,[削除フラグ]
 FROM [WZ_PHPプロトタイプ用] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();

        //TODO: ※必要があれば $data の加工も可能（※foreach時の「&」による参照渡しはこのような加工時のみ使用すること）
        //foreach ($data as &$row) {
        //    $row['加工情報'] = 1;
        //}
        $pagingData->data = $data;

        return $pagingData;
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
