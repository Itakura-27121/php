<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Dao;

//App\Common
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Utility\Food\GetsudoTrait;

/**
 * 「電子帳簿」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.1.10  No.17_002 電子帳簿保存（s-599） 新規作成 by 岩武
 * @version  Rev 19.7.25  No.18_015 軽減税率対応(s-57) - ③受発注：出力機能 by 村井
 * @version  Rev 25.1.14  V2A9-1010 仕入先営業所毎の消費税計算対応（s-1303） by メーダーヴィ
 */
class Tsr330Dao extends BaseAspitFoodDao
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

    /**
     * 設定リストの取得処理。
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException
     */
    public function selectSettingList(): array
    {
        $dao = new MControlDao($this->info);
        $result = $dao->selectData();
        $settingList['軽減税率開始日'] = $result['軽減税率開始日'];

        return $settingList;
    }

    /**
     * 対象期間が全て軽減税率開始月度よりも前かどうかを判断（月度指定）
     *
     * @param string $targetGetsudoFrom       指定した月度（From）
     * @param string $targetGetsudoTo         指定した月度（To）
     * @param string $reducedTaxRateStartDate 軽減税率開始日
     * @return string 対象期間と軽減税率開始月度との関係 beforeAll:全て軽減税率開始月度よりも前 over:期間をまたいでいる afterAll 全て軽減税率開始月度より後
     */
    public function selectTargetDateAndReducedTaxRateStartGetsudo_getsudo(string $targetGetsudoFrom, string $targetGetsudoTo, string $reducedTaxRateStartDate): string
    {
        $reducedTaxRateStartGetsudo = substr($reducedTaxRateStartDate, 0, 7);
        if ($targetGetsudoFrom >= $reducedTaxRateStartGetsudo) {
            $result = 'afterAll';
        } elseif ($targetGetsudoTo < $reducedTaxRateStartGetsudo) {
            $result = 'beforeAll';
        } else {
            $result = 'over';
        }
        return $result;
    }

    /**
     * 対象期間が全て軽減税率開始月度よりも前かどうかを判断（日付指定）
     *
     * @param string $targetDateFrom          指定した日付（From）
     * @param string $targetDateTo            指定した日付（To）
     * @param array  $criteria                検索条件
     * @param string $reducedTaxRateStartDate 軽減税率開始日
     * @return string 対象期間と軽減税率開始月度との関係 beforeAll:全て軽減税率開始月度よりも前 over:期間をまたいでいる afterAll 全て軽減税率開始月度より後
     * @throws AspitDatabaseException
     */
    public function selectTargetDateAndReducedTaxRateStartGetsudo_date(string $targetDateFrom, string $targetDateTo, array $criteria, string $reducedTaxRateStartDate): string
    {
        // 仕入先と締日のリストを取得
        $shiiresakiShimeDateList = $this->selectShiiresakiShimeDateList($criteria);
        $result = '';
        foreach ($shiiresakiShimeDateList as $item) {
            $getsudo = $this->getGetsudoDateByDate($reducedTaxRateStartDate, $item['締日']);
            if ($targetDateFrom >= $getsudo['from']) {
                if ($result === 'beforeAll') {
                    $result = 'over';
                } else {
                    $result = 'afterAll';
                }
            } elseif ($targetDateTo < $getsudo['from']) {
                if ($result === 'afterAll') {
                    $result = 'over';
                } else {
                    $result = 'beforeAll';
                }
            } else {
                $result = 'over';
            }
            if ($result === 'over') {
                return $result;
            }
        }
        return $result;
    }

    /**
     * 対象期間が全て消費税計算方法切替月度よりも前かどうかを判断（月度指定）
     * 跨ぐかどうかのみ判定
     *
     * @param string $targetGetsudoFrom 指定した月度（From）
     * @param string $targetGetsudoTo   指定した月度（To）
     * @param array  $criteria          検索条件
     * @return string 対象期間と消費税計算方法切替月度との関係 beforeAll:全て消費税計算方法切替月度よりも前 over:期間をまたいでいる afterAll 全て消費税計算方法切替月度より後
     * @throws AspitDatabaseException
     */
    public function selectTargetDateAndTaxCalcMethodSwitchGetsudo_getsudo(string $targetGetsudoFrom, string $targetGetsudoTo, array $criteria): string
    {
        $result = '';
        if ($targetGetsudoFrom === $targetGetsudoTo) {
            //跨ぐことはない
            return $result;
        }
        // 仕入先と締日のリストを取得
        $shiiresakiShimeDateList = $this->selectShiiresakiShimeDateList($criteria);
        foreach ($shiiresakiShimeDateList as $item) {
            if ($targetGetsudoFrom >= $item['消費税計算方法切替月度']) {
                if ($result === 'beforeAll') {
                    $result = 'over';
                } else {
                    $result = 'afterAll';
                }
            } elseif ($targetGetsudoTo < $item['消費税計算方法切替月度']) {
                if ($result === 'afterAll') {
                    $result = 'over';
                } else {
                    $result = 'beforeAll';
                }
            } else {
                $result = 'over';
            }
            if ($result === 'over') {
                return $result;
            }
        }
        return $result;
    }

    /**
     * 対象期間が全て消費税計算方法切替月度よりも前かどうかを判断（日付指定）
     * 跨ぐかどうかのみ判定
     *
     * @param string $targetDateFrom 指定した日付（From）
     * @param string $targetDateTo   指定した日付（To）
     * @param array  $criteria       検索条件
     * @return string 対象期間と消費税計算方法切替月度との関係 beforeAll:全て消費税計算方法切替月度よりも前 over:期間をまたいでいる afterAll 全て消費税計算方法切替月度より後
     * @throws AspitDatabaseException
     */
    public function selectTargetDateAndTaxCalcMethodSwitchGetsudo_date(string $targetDateFrom, string $targetDateTo, array $criteria): string
    {
        $result = '';
        if ($targetDateFrom === $targetDateTo) {
            //跨ぐことはない
            return $result;
        }
        // 仕入先と締日のリストを取得
        $shiiresakiShimeDateList = $this->selectShiiresakiShimeDateList($criteria);
        foreach ($shiiresakiShimeDateList as $item) {
            $getsudo = $this->getGetsudoDate($item['消費税計算方法切替月度'], $item['締日'], '1');
            if ($targetDateFrom >= $getsudo['from']) {
                if ($result === 'beforeAll') {
                    $result = 'over';
                } else {
                    $result = 'afterAll';
                }
            } elseif ($targetDateTo < $getsudo['from']) {
                if ($result === 'afterAll') {
                    $result = 'over';
                } else {
                    $result = 'beforeAll';
                }
            } else {
                $result = 'over';
            }
            if ($result === 'over') {
                return $result;
            }
        }
        return $result;
    }

    /**
     * 仕入先と締日のリストを取得。
     *
     * @param array $criteria 検索条件
     * @return array 仕入先と締日のリスト
     * @throws AspitDatabaseException
     */
    private function selectShiiresakiShimeDateList(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
  [M_企業仕入先].[仕入先CD]
 ,[M_企業仕入先].[締日]
 ,[M_企業仕入先].[消費税計算方法切替月度]
FROM [M_企業仕入先] WITH(NOLOCK)
LEFT JOIN [M_仕入先] WITH(NOLOCK)
  ON [M_企業仕入先].[仕入先CD] = [M_仕入先].[仕入先CD]
WHERE [M_企業仕入先].[企業CD] = :kigyoCode

SQL;

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $this->getAspitSession()->workComCode());
        $tabSuffix = '';
        switch ($criteria['dummyTabPage']) {
            case '1':
                //買掛元帳タブ
                $tabSuffix = 'k';
                break;
            case '2':
                //仕入帳タブ
                $tabSuffix = 's';
                break;
        }
        //仕入先CD
        switch ($criteria['shiiresakiCodeMethod_' . $tabSuffix]) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['shiiresakiCodeFrom_' . $tabSuffix])) {
                    $sql .= ' AND [M_企業仕入先].[仕入先CD] = :shiiresakiCodeFrom';
                    $parameterInfoList->addIntValue('shiiresakiCodeFrom', $criteria['shiiresakiCodeFrom_' . $tabSuffix]);
                }
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                if ($this->notEmpty($criteria['shiiresakiCodeList_' . $tabSuffix])) {
                    $shiiresakiCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['shiiresakiCodeList_' . $tabSuffix]));
                    $shiiresakiCodeList = array_values(array_unique($shiiresakiCodeList));
                    $suffixList = [];
                    $sqlParameterList = [];
                    foreach ($shiiresakiCodeList as $index => $item) {
                        if ($this->notEmpty($shiiresakiCodeList[$index])) {
                            $suffix = str_pad((string)$index, 4, '0', STR_PAD_LEFT);
                            $parameterKey = "shiiresakiCode_{$suffix}";
                            $parameterInfoList->addIntValue($parameterKey, $item);
                            $suffixList[$index] = $suffix;
                            $sqlParameterList[$index] = ':' . $parameterKey;
                        }
                    }
                    if ($this->notEmpty($sqlParameterList)) {
                        $sql .= ' AND [M_企業仕入先].[仕入先CD] IN (' . implode(',', $sqlParameterList) . ')';
                    }
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['shiiresakiCodeFrom_' . $tabSuffix])) {
                    $sql .= ' AND [M_企業仕入先].[仕入先CD] >= :shiiresakiCodeFrom';
                    $parameterInfoList->addIntValue('shiiresakiCodeFrom', $criteria['shiiresakiCodeFrom_' . $tabSuffix]);
                }
                if ($this->notEmpty($criteria['shiiresakiCodeTo_' . $tabSuffix])) {
                    $sql .= ' AND [M_企業仕入先].[仕入先CD] <= :shiiresakiCodeTo';
                    $parameterInfoList->addIntValue('shiiresakiCodeTo', $criteria['shiiresakiCodeTo_' . $tabSuffix]);
                }
                break;
        }
        //仕入先名称
        if ($this->notEmpty($criteria['shiiresakiName_' . $tabSuffix])) {
            $shiiresakiNameList = explode(" ", str_replace("　", " ", $criteria['shiiresakiName_' . $tabSuffix]));
            $shiiresakiNameList = array_values(array_filter(array_unique($shiiresakiNameList), 'strlen'));
            $sqlParameterList = [];
            foreach ($shiiresakiNameList as $index => $item) {
                if ($this->notEmpty($shiiresakiNameList[$index])) {
                    $suffix = str_pad((string)$index, 4, '0', STR_PAD_LEFT);
                    $parameterKey = "shiiresakiName_{$suffix}";
                    $shiiresakiNameLike = $this->formatToFuzzySearch($item);
                    $parameterInfoList->addStrValue($parameterKey, $shiiresakiNameLike);
                    $sqlParameterList[$index] = ':' . $parameterKey;
                }
            }
            if ($this->notEmpty($sqlParameterList)) {
                $sql .= ' AND (';
                foreach ($sqlParameterList as $idx => $sqlParameter) {
                    if ($idx > 0) {
                        $sql .= ' OR';
                    }
                    $sql .= ' [M_仕入先].[仕入先名称] LIKE ' . $sqlParameter;
                }
                $sql .= ' )';
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * [WS_電子帳簿_検索条件_買掛元帳]に対する検索条件を使用したワークデータ作成処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_買掛元帳].[作成日時]
     * @param array  $criteria       検索条件
     * @return void
     * @throws AspitException DBエラー発生時
     */
    public function insertKaikakeWorkBySearchCriteria(string $createDateTime, array $criteria)
    {
        // WS_電子帳簿_検索条件_買掛元帳 事前削除
        $this->logger->debug('Tsr330Dao->deleteKaikakeWorkByKey：ワークテーブル内のデータ事前削除');
        $this->deleteKaikakeWorkByKey($createDateTime);
        // WS_電子帳簿_検索条件_買掛元帳 登録
        $this->logger->debug('Tsr330Dao->insertKaikakeWorkByCriteria：検索条件をワークテーブルに登録');
        $this->insertKaikakeWorkByCriteria($createDateTime, $criteria);

        if ($this->notEmpty($criteria['shiiresakiCodeList_k']) && $criteria['shiiresakiCodeMethod_k'] === CodeMethod::MULTIPLE) {
            $shiiresakiCodeList_k = explode("\n", str_replace("\r\n", "\n", $criteria['shiiresakiCodeList_k']));
            $shiiresakiCodeList_k_unique = array_values(array_unique($shiiresakiCodeList_k));
            foreach ($shiiresakiCodeList_k_unique as $key => $row) {
                // WS_電子帳簿_検索条件_入力仕入先コード 事前削除
                $this->logger->debug('Tsr330Dao->deleteShiiresakiCodeWorkByKey：ワークテーブル内のデータ事前削除');
                $this->deleteShiiresakiCodeWorkByKey($createDateTime, $shiiresakiCodeList_k_unique[$key]);
                // WS_電子帳簿_検索条件_入力仕入先コード 登録
                $this->logger->debug('Tsr330Dao->insertShiiresakiCodeWorkByCriteria：検索条件をワークテーブルに登録');
                $this->insertShiiresakiCodeWorkByCriteria($createDateTime, $shiiresakiCodeList_k_unique[$key]);
            }
        }

        if ($this->notEmpty($criteria['shiiresakiName_k'])) {
            $shiiresakiName_k = explode(" ", str_replace("　", " ", $criteria['shiiresakiName_k']));
            $shiiresakiName_k_unique = array_values(array_unique($shiiresakiName_k));
            foreach ($shiiresakiName_k_unique as $key => $row) {
                if ($this->notEmpty($shiiresakiName_k_unique[$key])) {
                    // WS_電子帳簿_検索条件_入力仕入先名 事前削除
                    $this->logger->debug('Tsr330Dao->deleteShiiresakiNameWorkByKey：ワークテーブル内のデータ事前削除');
                    $this->deleteShiiresakiNameWorkByKey($createDateTime, $shiiresakiName_k_unique[$key]);
                    // WS_電子帳簿_検索条件_入力仕入先名 登録
                    $this->logger->debug('Tsr330Dao->insertShiiresakiNameWorkByCriteria：検索条件をワークテーブルに登録');
                    $this->insertShiiresakiNameWorkByCriteria($createDateTime, $shiiresakiName_k_unique[$key]);
                }
            }
        }

        if ($this->notEmpty($criteria['houseShiiresakiCodeList_k']) && $criteria['houseShiiresakiCodeMethod_k'] === CodeMethod::MULTIPLE) {
            $houseShiiresakiCodeList_k = explode("\n", str_replace("\r\n", "\n", $criteria['houseShiiresakiCodeList_k']));
            $houseShiiresakiCodeList_k_unique = array_values(array_unique($houseShiiresakiCodeList_k));
            foreach ($houseShiiresakiCodeList_k_unique as $key => $row) {
                // WS_電子帳簿_検索条件_入力自社仕入先コード 事前削除
                $this->logger->debug('Tsr330Dao->deleteHouseShiiresakiCodeWorkByKey：ワークテーブル内のデータ事前削除');
                $this->deleteHouseShiiresakiCodeWorkByKey($createDateTime, $houseShiiresakiCodeList_k_unique[$key]);
                // WS_電子帳簿_検索条件_入力自社仕入先コード 登録
                $this->logger->debug('Tsr330Dao->insertHouseShiiresakiCodeWorkByCriteria：検索条件をワークテーブルに登録');
                $this->insertHouseShiiresakiCodeWorkByCriteria($createDateTime, $houseShiiresakiCodeList_k_unique[$key]);
            }
        }
    }

    /**
     * [L_電子帳簿検索実行履歴ログ]に対する検索条件を使用したログデータ作成処理。
     *
     * @param string $createDateTime [L_電子帳簿検索実行履歴ログ].[作成日時]
     * @param array  $criteria       検索条件
     * @return string                処理ID
     * @throws AspitException DBエラー発生時
     */
    public function insertKaikakeLogBySearchCriteria(string $createDateTime, array $criteria): string
    {
        // L_電子帳簿検索実行履歴ログ 登録
        $this->logger->debug('Tsr330Dao->insertSearchLogMain：検索実行履歴をログテーブルに登録');
        //指定した期間と軽減税率開始日との関係を判断する
        $targetYearFrom = $criteria['targetYearFrom_k'];
        $targetMonthFrom = $criteria['targetMonthFrom_k'];
        $tmp = (int)$criteria['targetMonthFrom_k'] + (int)$criteria['targetPeriod_k'] - 1;
        if ($tmp > 12) {
            $targetYearTo = (int)$criteria['targetYearFrom_k'] + 1;
            $targetMonthTo = $tmp - 12;
        } else {
            $targetYearTo = $criteria['targetYearFrom_k'];
            $targetMonthTo = $tmp;
        }
        $from = sprintf('%04d', (string)$targetYearFrom) . '/' . sprintf('%02d', (string)$targetMonthFrom);
        $to = sprintf('%04d', (string)$targetYearTo) . '/' . sprintf('%02d', (string)$targetMonthTo);
        $targetDateCheck = $this->selectTargetDateAndReducedTaxRateStartGetsudo_getsudo($from, $to, $criteria['reducedTaxRateStartDate']);
        //テーブル区分の取得
        if ($targetDateCheck === 'beforeAll') {
            $criteria['tableKubun'] = '1';
        } else {
            $criteria['tableKubun'] = '2';
        }
        $shoriID = $this->insertSearchLogMain($createDateTime, "2", $criteria);

        // L_電子帳簿検索実行履歴ログ_検索条件 登録
        $this->logger->debug('Tsr330Dao->insertSearchLogDetail：検索実行履歴の詳細をログテーブルに登録');

        // 対象月度
        $searchCondName = '対象月度';
        $searchCondValue = $criteria['targetYearFrom_k'] . "年" .
            $criteria['targetMonthFrom_k'] . "月度 ～ " .
            $criteria['targetPeriod_k'] . "ヶ月分";
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 明細出力内容
        $searchCondName = '明細出力内容';
        $searchCondValue = '';
        switch ($criteria['meisaiOutputContentsMethod_k']) {
            case "1":
                $searchCondValue = '店舗合計';
                break;
            case "2":
                $searchCondValue = '部門合計';
                break;
            case "8":
                $searchCondValue = '営業所合計';
                break;
            case "3":
                $searchCondValue = '科目合計';
                break;
            case "4":
                $searchCondValue = '伝票合計(店舗部門順)';
                break;
            case "9":
                $searchCondValue = '伝票合計(仕入先営業所順)';
                break;
            case "5":
                $searchCondValue = '伝票明細(店舗部門順)';
                break;
            case "10":
                $searchCondValue = '伝票明細(仕入先営業所順)';
                break;
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 小計表示
        $searchCondName = '小計表示';
        $subTotal = array();
        if ($criteria['subtotalGyotaiCheckBox_k'] === "1") {
            $subTotal[] = '業態小計';
        }
        if ($criteria['subtotalChikuCheckBox_k'] === "1") {
            $subTotal[] = '地区小計';
        }
        if ($criteria['subtotalTenpoCheckBox_k'] === "1") {
            $subTotal[] = '店舗小計';
        }
        if ($criteria['subtotalBumonCheckBox_k'] === "1") {
            $subTotal[] = '部門小計';
        }
        if ($criteria['subtotalEigyoushoCheckBox_k'] === "1") {
            $subTotal[] = '営業所小計';
        }
        if ($criteria['subtotalKamokuCheckBox_k'] === "1") {
            $subTotal[] = '科目小計';
        }
        if ($criteria['subtotalVoucherCheckBox_k'] === "1") {
            $subTotal[] = '伝票小計';
        }
        if (count($subTotal) === 0) {
            $searchCondValue = '小計表示無し';
        } else {
            $searchCondValue = implode("、", $subTotal);
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 仕入先コード
        $searchCondName = '仕入先コード';
        $searchCondValue = '';
        switch ($criteria['shiiresakiCodeMethod_k']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['shiiresakiCodeFrom_k'])) {
                    $searchCondValue = $criteria['shiiresakiCodeFrom_k'];
                }
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                if ($this->notEmpty($criteria['shiiresakiCodeList_k'])) {
                    $shiiresakiCodeList_k = explode("\n", str_replace("\r\n", "\n", $criteria['shiiresakiCodeList_k']));
                    $shiiresakiCodeList_k_unique = array_values(array_unique($shiiresakiCodeList_k));
                    $searchCondValue = implode(",", $shiiresakiCodeList_k_unique);
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['shiiresakiCodeFrom_k'])) {
                    $searchCondValue = $criteria['shiiresakiCodeFrom_k'];
                    if ($this->notEmpty($criteria['shiiresakiCodeTo_k'])) {
                        $searchCondValue = $searchCondValue . ' ～ ' . $criteria['shiiresakiCodeTo_k'];
                    } else {
                        $searchCondValue = $searchCondValue . ' ～ ';
                    }
                } else {
                    if ($this->notEmpty($criteria['shiiresakiCodeTo_k'])) {
                        $searchCondValue = ' ～ ' . $criteria['shiiresakiCodeTo_k'];
                    }
                }
                break;
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 仕入先名
        $searchCondName = '仕入先名';
        $searchCondValue = '';
        if ($this->notEmpty($criteria['shiiresakiName_k'])) {
            $shiiresakiName_k = explode(" ", str_replace("　", " ", $criteria['shiiresakiName_k']));
            $shiiresakiName_k_unique = array_values(array_filter(array_unique($shiiresakiName_k), 'strlen'));
            $searchCondValue = implode(",", $shiiresakiName_k_unique);
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 自社仕入先コード
        $searchCondName = '自社仕入先コード';
        $searchCondValue = '';
        switch ($criteria['houseShiiresakiCodeMethod_k']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['houseShiiresakiCodeFrom_k'])) {
                    $searchCondValue = $criteria['houseShiiresakiCodeFrom_k'];
                }
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                if ($this->notEmpty($criteria['houseShiiresakiCodeList_k'])) {
                    $houseShiiresakiCodeList_k = explode("\n", str_replace("\r\n", "\n", $criteria['houseShiiresakiCodeList_k']));
                    $houseShiiresakiCodeList_k_unique = array_values(array_unique($houseShiiresakiCodeList_k));
                    $searchCondValue = implode(",", $houseShiiresakiCodeList_k_unique);
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['houseShiiresakiCodeFrom_k'])) {
                    $searchCondValue = $criteria['houseShiiresakiCodeFrom_k'];
                    if ($this->notEmpty($criteria['houseShiiresakiCodeTo_k'])) {
                        $searchCondValue = $searchCondValue . ' ～ ' . $criteria['houseShiiresakiCodeTo_k'];
                    } else {
                        $searchCondValue = $searchCondValue . ' ～ ';
                    }
                } else {
                    if ($this->notEmpty($criteria['houseShiiresakiCodeTo_k'])) {
                        $searchCondValue = ' ～ ' . $criteria['houseShiiresakiCodeTo_k'];
                    }
                }
                break;
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        return $shoriID;
    }

    /**
     * [L_電子帳簿検索実行履歴ログ]に対する検索条件を使用したログデータ作成処理。
     *
     * @param string $createDateTime [L_電子帳簿検索実行履歴ログ].[作成日時]
     * @param array  $criteria       検索条件
     * @return string                処理ID
     * @throws AspitException DBエラー発生時
     */
    public function insertShiireDisplayLogBySearchCriteria(string $createDateTime, array $criteria): string
    {
        // L_電子帳簿検索実行履歴ログ 登録
        $this->logger->debug('Tsr330Dao->insertSearchLogMain：検索実行履歴をログテーブルに登録');
        //指定した期間と軽減税率開始日との関係を判断する
        if ($criteria['targetDateModeMethod_s'] === '1') {
            $from = sprintf('%04d', $criteria['targetYMFrom_s_Y']) . '/' . sprintf('%02d', $criteria['targetYMFrom_s_M']);
            $to = sprintf('%04d', $criteria['targetYMTo_s_Y']) . '/' . sprintf('%02d', $criteria['targetYMTo_s_M']);
            $targetDateCheck = $this->selectTargetDateAndReducedTaxRateStartGetsudo_getsudo($from, $to, $criteria['reducedTaxRateStartDate']);
        } else {
            $targetDateCheck = $this->selectTargetDateAndReducedTaxRateStartGetsudo_date($criteria['targetDateFrom_s'], $criteria['targetDateTo_s'], $criteria, $criteria['reducedTaxRateStartDate']);
        }
        //テーブル区分の取得
        if ($targetDateCheck === 'beforeAll') {
            $criteria['tableKubun'] = '1';
        } else {
            $criteria['tableKubun'] = '2';
        }
        $shoriID = $this->insertSearchLogMain($createDateTime, "1", $criteria);
        return $shoriID;
    }

    /**
     * [L_電子帳簿検索実行履歴ログ]に対する検索条件を使用したログデータ作成処理。
     *
     * @param string $createDateTime [L_電子帳簿検索実行履歴ログ].[作成日時]
     * @param string $execKubun      [L_電子帳簿検索実行履歴ログ].[実行区分]
     * @param array  $criteria       検索条件
     * @return string                処理ID
     * @throws AspitException DBエラー発生時
     */
    public function insertShiirePreviewDownloadLogBySearchCriteria(string $createDateTime, string $execKubun, array $criteria): string
    {
        // L_電子帳簿検索実行履歴ログ 登録
        $this->logger->debug('Tsr330Dao->insertSearchLogMain：検索実行履歴をログテーブルに登録');
        //指定した期間と軽減税率開始日との関係を判断する
        if ($criteria['targetDateModeMethod_s'] === '1') {
            $from = sprintf('%04d', $criteria['targetYMFrom_s_Y']) . '/' . sprintf('%02d', $criteria['targetYMFrom_s_M']);
            $to = sprintf('%04d', $criteria['targetYMTo_s_Y']) . '/' . sprintf('%02d', $criteria['targetYMTo_s_M']);
            $targetDateCheck = $this->selectTargetDateAndReducedTaxRateStartGetsudo_getsudo($from, $to, $criteria['reducedTaxRateStartDate']);
        } else {
            $targetDateCheck = $this->selectTargetDateAndReducedTaxRateStartGetsudo_date($criteria['targetDateFrom_s'], $criteria['targetDateTo_s'], $criteria, $criteria['reducedTaxRateStartDate']);
        }
        //テーブル区分の取得
        if ($targetDateCheck === 'beforeAll') {
            $criteria['tableKubun'] = '1';
        } else {
            $criteria['tableKubun'] = '2';
        }
        $shoriID = $this->insertSearchLogMain($createDateTime, $execKubun, $criteria);

        // L_電子帳簿検索実行履歴ログ_検索条件 登録
        $this->logger->debug('Tsr330Dao->insertSearchLogDetail：検索実行履歴の詳細をログテーブルに登録');

        // 対象日
        $searchCondName = '対象日';
        if ($criteria['targetDateModeMethod_s'] === "1") {
            $searchCondValue = $criteria['targetYMFrom_s_Y'] . "年" . $criteria['targetYMFrom_s_M'] . "月度 ～ " .
                $criteria['targetYMTo_s_Y'] . "年" . $criteria['targetYMTo_s_M'] . "月度";
        } else {
            $searchCondValue = $criteria['targetDateFrom_s_Y'] . "年" . $criteria['targetDateFrom_s_M'] . "月" . $criteria['targetDateFrom_s_D'] . "日 ～ " .
                $criteria['targetDateTo_s_Y'] . "年" . $criteria['targetDateTo_s_M'] . "月" . $criteria['targetDateTo_s_D'] . "日";
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 改ページ単位
        if ($execKubun === "2") {
            $searchCondName = '改ページ単位';
            $searchCondValue = '';
            switch ($criteria['newPageMethod_s']) {
                case "1":
                    $searchCondValue = '仕入先単位';
                    break;
                case "2":
                    $searchCondValue = '店舗単位';
                    break;
                case "3":
                    $searchCondValue = '部門単位';
                    break;
                case "4":
                    $searchCondValue = '営業所単位';
                    break;
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);
        }

        // 明細出力内容
        $searchCondName = '明細出力内容';
        $searchCondValue = '';
        switch ($criteria['meisaiOutputContentsMethod_s']) {
            case "1":
                $searchCondValue = '店舗合計';
                break;
            case "2":
                $searchCondValue = '部門合計';
                break;
            case "8":
                $searchCondValue = '営業所合計';
                break;
            case "3":
                $searchCondValue = '科目合計';
                break;
            case "4":
                $searchCondValue = '伝票合計(店舗部門順)';
                break;
            case "9":
                $searchCondValue = '伝票合計(仕入先営業所順)';
                break;
            case "5":
                $searchCondValue = '伝票明細(店舗部門順)';
                if ($criteria['meisaiOutputContentsCheckBox_s'] === "1") {
                    $searchCondValue = $searchCondValue . '（条件に一致する明細のみ出力）';
                }
                break;
            case "10":
                $searchCondValue = '伝票明細(仕入先営業所順)';
                if ($criteria['meisaiOutputContentsCheckBox2_s'] === "1") {
                    $searchCondValue = $searchCondValue . '（条件に一致する明細のみ出力）';
                }
                break;
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 小計表示
        if ($execKubun === "2") {
            $searchCondName = '小計表示';
            $subTotal = array();
            if ($criteria['subtotalGyotaiCheckBox_s'] === "1") {
                $subTotal[] = '業態小計';
            }
            if ($criteria['subtotalChikuCheckBox_s'] === "1") {
                $subTotal[] = '地区小計';
            }
            if ($criteria['subtotalTenpoCheckBox_s'] === "1") {
                $subTotal[] = '店舗小計';
            }
            if ($criteria['subtotalBumonCheckBox_s'] === "1") {
                $subTotal[] = '部門小計';
            }
            if ($criteria['subtotalEigyoushoCheckBox_s'] === "1") {
                $subTotal[] = '営業所小計';
            }
            if ($criteria['subtotalKamokuCheckBox_s'] === "1") {
                $subTotal[] = '科目小計';
            }
            if ($criteria['subtotalVoucherCheckBox_s'] === "1") {
                $subTotal[] = '伝票小計';
            }
            if (count($subTotal) === 0) {
                $searchCondValue = '小計表示無し';
            } else {
                $searchCondValue = implode("、", $subTotal);
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);
        }

        // 仕入先コード
        $searchCondName = '仕入先コード';
        $searchCondValue = '';
        switch ($criteria['shiiresakiCodeMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['shiiresakiCodeFrom_s'])) {
                    $searchCondValue = $criteria['shiiresakiCodeFrom_s'];
                }
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                if ($this->notEmpty($criteria['shiiresakiCodeList_s'])) {
                    $shiiresakiCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['shiiresakiCodeList_s']));
                    $shiiresakiCodeList_s_unique = array_values(array_unique($shiiresakiCodeList_s));
                    $searchCondValue = implode(",", $shiiresakiCodeList_s_unique);
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['shiiresakiCodeFrom_s'])) {
                    $searchCondValue = $criteria['shiiresakiCodeFrom_s'];
                    if ($this->notEmpty($criteria['shiiresakiCodeTo_s'])) {
                        $searchCondValue = $searchCondValue . ' ～ ' . $criteria['shiiresakiCodeTo_s'];
                    } else {
                        $searchCondValue = $searchCondValue . ' ～ ';
                    }
                } else {
                    if ($this->notEmpty($criteria['shiiresakiCodeTo_s'])) {
                        $searchCondValue = ' ～ ' . $criteria['shiiresakiCodeTo_s'];
                    }
                }
                break;
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 仕入先名
        $searchCondName = '仕入先名';
        $searchCondValue = '';
        if ($this->notEmpty($criteria['shiiresakiName_s'])) {
            $shiiresakiName_s = explode(" ", str_replace("　", " ", $criteria['shiiresakiName_s']));
            $shiiresakiName_s_unique = array_values(array_filter(array_unique($shiiresakiName_s), 'strlen'));
            $searchCondValue = implode(",", $shiiresakiName_s_unique);
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 自社仕入先コード
        $searchCondName = '自社仕入先コード';
        $searchCondValue = '';
        switch ($criteria['houseShiiresakiCodeMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['houseShiiresakiCodeFrom_s'])) {
                    $searchCondValue = $criteria['houseShiiresakiCodeFrom_s'];
                }
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                if ($this->notEmpty($criteria['houseShiiresakiCodeList_s'])) {
                    $houseShiiresakiCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['houseShiiresakiCodeList_s']));
                    $houseShiiresakiCodeList_s_unique = array_values(array_unique($houseShiiresakiCodeList_s));
                    $searchCondValue = implode(",", $houseShiiresakiCodeList_s_unique);
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['houseShiiresakiCodeFrom_s'])) {
                    $searchCondValue = $criteria['houseShiiresakiCodeFrom_s'];
                    if ($this->notEmpty($criteria['houseShiiresakiCodeTo_s'])) {
                        $searchCondValue = $searchCondValue . ' ～ ' . $criteria['houseShiiresakiCodeTo_s'];
                    } else {
                        $searchCondValue = $searchCondValue . ' ～ ';
                    }
                } else {
                    if ($this->notEmpty($criteria['houseShiiresakiCodeTo_s'])) {
                        $searchCondValue = ' ～ ' . $criteria['houseShiiresakiCodeTo_s'];
                    }
                }
                break;
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        if ($criteria['isTenpo'] !== "1") {
            // 店舗コード
            $searchCondName = '店舗コード';
            $searchCondValue = '';
            switch ($criteria['tenpoCodeMethod_s']) {
                case CodeMethod::VALUE:
                    //値指定
                    if ($this->notEmpty($criteria['tenpoCodeFrom_s'])) {
                        $searchCondValue = $criteria['tenpoCodeFrom_s'];
                    }
                    break;
                case CodeMethod::MULTIPLE:
                    //複数指定
                    if ($this->notEmpty($criteria['tenpoCodeList_s'])) {
                        $tenpoCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['tenpoCodeList_s']));
                        $tenpoCodeList_s_unique = array_values(array_unique($tenpoCodeList_s));
                        $searchCondValue = implode(",", $tenpoCodeList_s_unique);
                    }
                    break;
                case CodeMethod::RANGE:
                    //範囲指定
                    if ($this->notEmpty($criteria['tenpoCodeFrom_s'])) {
                        $searchCondValue = $criteria['tenpoCodeFrom_s'];
                        if ($this->notEmpty($criteria['tenpoCodeTo_s'])) {
                            $searchCondValue = $searchCondValue . ' ～ ' . $criteria['tenpoCodeTo_s'];
                        } else {
                            $searchCondValue = $searchCondValue . ' ～ ';
                        }
                    } else {
                        if ($this->notEmpty($criteria['tenpoCodeTo_s'])) {
                            $searchCondValue = ' ～ ' . $criteria['tenpoCodeTo_s'];
                        }
                    }
                    break;
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

            // 店舗名
            $searchCondName = '店舗名';
            $searchCondValue = '';
            if ($this->notEmpty($criteria['tenpoName_s'])) {
                $tenpoName_s = explode(" ", str_replace("　", " ", $criteria['tenpoName_s']));
                $tenpoName_s_unique = array_values(array_filter(array_unique($tenpoName_s), 'strlen'));
                $searchCondValue = implode(",", $tenpoName_s_unique);
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);
        }

        // 部門コード
        $searchCondName = '部門コード';
        $searchCondValue = '';
        switch ($criteria['bumonCodeMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['bumonCodeFrom_s'])) {
                    $searchCondValue = $criteria['bumonCodeFrom_s'];
                }
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                if ($this->notEmpty($criteria['bumonCodeList_s'])) {
                    $bumonCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['bumonCodeList_s']));
                    $bumonCodeList_s_unique = array_values(array_unique($bumonCodeList_s));
                    $searchCondValue = implode(",", $bumonCodeList_s_unique);
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['bumonCodeFrom_s'])) {
                    $searchCondValue = $criteria['bumonCodeFrom_s'];
                    if ($this->notEmpty($criteria['bumonCodeTo_s'])) {
                        $searchCondValue = $searchCondValue . ' ～ ' . $criteria['bumonCodeTo_s'];
                    } else {
                        $searchCondValue = $searchCondValue . ' ～ ';
                    }
                } else {
                    if ($this->notEmpty($criteria['bumonCodeTo_s'])) {
                        $searchCondValue = ' ～ ' . $criteria['bumonCodeTo_s'];
                    }
                }
                break;
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 部門名
        $searchCondName = '部門名';
        $searchCondValue = '';
        if ($this->notEmpty($criteria['bumonName_s'])) {
            $bumonName_s = explode(" ", str_replace("　", " ", $criteria['bumonName_s']));
            $bumonName_s_unique = array_values(array_filter(array_unique($bumonName_s), 'strlen'));
            $searchCondValue = implode(",", $bumonName_s_unique);
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 営業所コード
        $searchCondName = '営業所コード';
        $searchCondValue = '';
        switch ($criteria['eigyoushoCodeMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['eigyoushoCodeFrom_s'])) {
                    $searchCondValue = $criteria['eigyoushoCodeFrom_s'];
                }
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                if ($this->notEmpty($criteria['eigyoushoCodeList_s'])) {
                    $eigyoushoCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['eigyoushoCodeList_s']));
                    $eigyoushoCodeList_s_unique = array_values(array_unique($eigyoushoCodeList_s));
                    $searchCondValue = implode(",", $eigyoushoCodeList_s_unique);
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['eigyoushoCodeFrom_s'])) {
                    $searchCondValue = $criteria['eigyoushoCodeFrom_s'];
                    if ($this->notEmpty($criteria['eigyoushoCodeTo_s'])) {
                        $searchCondValue = $searchCondValue . ' ～ ' . $criteria['eigyoushoCodeTo_s'];
                    } else {
                        $searchCondValue = $searchCondValue . ' ～ ';
                    }
                } else {
                    if ($this->notEmpty($criteria['eigyoushoCodeTo_s'])) {
                        $searchCondValue = ' ～ ' . $criteria['eigyoushoCodeTo_s'];
                    }
                }
                break;
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 営業所名
        $searchCondName = '営業所名';
        $searchCondValue = '';
        if ($this->notEmpty($criteria['eigyoushoName_s'])) {
            $eigyoushoName_s = explode(" ", str_replace("　", " ", $criteria['eigyoushoName_s']));
            $eigyoushoName_s_unique = array_values(array_filter(array_unique($eigyoushoName_s), 'strlen'));
            $searchCondValue = implode(",", $eigyoushoName_s_unique);
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 科目コード
        $searchCondName = '科目コード';
        $searchCondValue = '';
        switch ($criteria['kamokuCodeMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['kamokuCodeFrom_s'])) {
                    $searchCondValue = $criteria['kamokuCodeFrom_s'];
                }
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                if ($this->notEmpty($criteria['kamokuCodeList_s'])) {
                    $kamokuCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['kamokuCodeList_s']));
                    $kamokuCodeList_s_unique = array_values(array_unique($kamokuCodeList_s));
                    $searchCondValue = implode(",", $kamokuCodeList_s_unique);
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['kamokuCodeFrom_s'])) {
                    $searchCondValue = $criteria['kamokuCodeFrom_s'];
                    if ($this->notEmpty($criteria['kamokuCodeTo_s'])) {
                        $searchCondValue = $searchCondValue . ' ～ ' . $criteria['kamokuCodeTo_s'];
                    } else {
                        $searchCondValue = $searchCondValue . ' ～ ';
                    }
                } else {
                    if ($this->notEmpty($criteria['kamokuCodeTo_s'])) {
                        $searchCondValue = ' ～ ' . $criteria['kamokuCodeTo_s'];
                    }
                }
                break;
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        // 科目名
        $searchCondName = '科目名';
        $searchCondValue = '';
        if ($this->notEmpty($criteria['kamokuName_s'])) {
            $kamokuName_s = explode(" ", str_replace("　", " ", $criteria['kamokuName_s']));
            $kamokuName_s_unique = array_values(array_filter(array_unique($kamokuName_s), 'strlen'));
            $searchCondValue = implode(",", $kamokuName_s_unique);
        }
        $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

        if ($criteria['meisaiOutputContentsMethod_s'] === "4" || $criteria['meisaiOutputContentsMethod_s'] === "5") {
            // 支払区分
            $searchCondName = '支払区分';
            $searchCondValue = '';
            switch ($criteria['paymentKubunMethod_s']) {
                case "0":
                    $searchCondValue = '全て';
                    break;
                case "1":
                    $searchCondValue = '掛け';
                    break;
                case "2":
                    $searchCondValue = '現金';
                    break;
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

            // 伝票区分
            $searchCondName = '伝票区分';
            $searchCondValue = '';
            switch ($criteria['voucherKubunMethod_s']) {
                case "0":
                    $searchCondValue = '全て';
                    break;
                case "1":
                    $searchCondValue = '仕入';
                    break;
                case "2":
                    $searchCondValue = '返品';
                    break;
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

            // 伝票起票区分
            $searchCondName = '伝票起票区分';
            $searchCondValue = '';
            switch ($criteria['voucherIssueKubunMethod_s']) {
                case "0":
                    $searchCondValue = '全て';
                    break;
                case "1":
                    $searchCondValue = '発注';
                    break;
                case "2":
                    $searchCondValue = '新規';
                    break;
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

            // 伝票番号
            $searchCondName = '伝票番号';
            $searchCondValue = '';
            switch ($criteria['voucherNumberMethod_s']) {
                case CodeMethod::VALUE:
                    //値指定
                    if ($this->notEmpty($criteria['voucherNumberFrom_s'])) {
                        $searchCondValue = $criteria['voucherNumberFrom_s'];
                    }
                    break;
                case CodeMethod::MULTIPLE:
                    //複数指定
                    if ($this->notEmpty($criteria['voucherNumberList_s'])) {
                        $voucherNumberList_s = explode("\n", str_replace("\r\n", "\n", $criteria['voucherNumberList_s']));
                        $voucherNumberList_s_unique = array_values(array_unique($voucherNumberList_s));
                        $searchCondValue = implode(",", $voucherNumberList_s_unique);
                    }
                    break;
                case CodeMethod::RANGE:
                    //範囲指定
                    if ($this->notEmpty($criteria['voucherNumberFrom_s'])) {
                        $searchCondValue = $criteria['voucherNumberFrom_s'];
                        if ($this->notEmpty($criteria['voucherNumberTo_s'])) {
                            $searchCondValue = $searchCondValue . ' ～ ' . $criteria['voucherNumberTo_s'];
                        } else {
                            $searchCondValue = $searchCondValue . ' ～ ';
                        }
                    } else {
                        if ($this->notEmpty($criteria['voucherNumberTo_s'])) {
                            $searchCondValue = ' ～ ' . $criteria['voucherNumberTo_s'];
                        }
                    }
                    break;
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

            // 伝票合計金額
            $searchCondName = '伝票合計金額';
            $searchCondValue = '';
            switch ($criteria['voucherSumAmountMethod_s']) {
                case CodeMethod::VALUE:
                    //値指定
                    if ($this->notEmpty($criteria['voucherSumAmountFrom_s'])) {
                        $searchCondValue = $criteria['voucherSumAmountFrom_s'];
                    }
                    break;
                case CodeMethod::RANGE:
                    //範囲指定
                    if ($this->notEmpty($criteria['voucherSumAmountFrom_s'])) {
                        $searchCondValue = $criteria['voucherSumAmountFrom_s'];
                        if ($this->notEmpty($criteria['voucherSumAmountTo_s'])) {
                            $searchCondValue = $searchCondValue . ' ～ ' . $criteria['voucherSumAmountTo_s'];
                        } else {
                            $searchCondValue = $searchCondValue . ' ～ ';
                        }
                    } else {
                        if ($this->notEmpty($criteria['voucherSumAmountTo_s'])) {
                            $searchCondValue = ' ～ ' . $criteria['voucherSumAmountTo_s'];
                        }
                    }
                    break;
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

            // 備考
            $searchCondName = '備考';
            $searchCondValue = '';
            if ($this->notEmpty($criteria['remarks_s'])) {
                $remarks_s = explode(" ", str_replace("　", " ", $criteria['remarks_s']));
                $remarks_s_unique = array_values(array_filter(array_unique($remarks_s), 'strlen'));
                $searchCondValue = implode(",", $remarks_s_unique);
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);
        }

        if ($criteria['meisaiOutputContentsMethod_s'] === "5") {
            // 企業食材コード
            $searchCondName = '企業食材コード';
            $searchCondValue = '';
            switch ($criteria['kigyoShokuzaiCodeMethod_s']) {
                case CodeMethod::VALUE:
                    //値指定
                    if ($this->notEmpty($criteria['kigyoShokuzaiCodeFrom_s'])) {
                        $searchCondValue = $criteria['kigyoShokuzaiCodeFrom_s'];
                    }
                    break;
                case CodeMethod::MULTIPLE:
                    //複数指定
                    if ($this->notEmpty($criteria['kigyoShokuzaiCodeList_s'])) {
                        $kigyoShokuzaiCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['kigyoShokuzaiCodeList_s']));
                        $kigyoShokuzaiCodeList_s_unique = array_values(array_unique($kigyoShokuzaiCodeList_s));
                        $searchCondValue = implode(",", $kigyoShokuzaiCodeList_s_unique);
                    }
                    break;
                case CodeMethod::RANGE:
                    //範囲指定
                    if ($this->notEmpty($criteria['kigyoShokuzaiCodeFrom_s'])) {
                        $searchCondValue = $criteria['kigyoShokuzaiCodeFrom_s'];
                        if ($this->notEmpty($criteria['kigyoShokuzaiCodeTo_s'])) {
                            $searchCondValue = $searchCondValue . ' ～ ' . $criteria['kigyoShokuzaiCodeTo_s'];
                        } else {
                            $searchCondValue = $searchCondValue . ' ～ ';
                        }
                    } else {
                        if ($this->notEmpty($criteria['kigyoShokuzaiCodeTo_s'])) {
                            $searchCondValue = ' ～ ' . $criteria['kigyoShokuzaiCodeTo_s'];
                        }
                    }
                    break;
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

            // 企業食材名
            $searchCondName = '企業食材名';
            $searchCondValue = '';
            if ($this->notEmpty($criteria['kigyoShokuzaiName_s'])) {
                $kigyoShokuzaiName_s = explode(" ", str_replace("　", " ", $criteria['kigyoShokuzaiName_s']));
                $kigyoShokuzaiName_s_unique = array_values(array_filter(array_unique($kigyoShokuzaiName_s), 'strlen'));
                $searchCondValue = implode(",", $kigyoShokuzaiName_s_unique);
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

            // 仕入単価
            $searchCondName = '仕入単価';
            $searchCondValue = '';
            switch ($criteria['shiireTankaMethod_s']) {
                case CodeMethod::VALUE:
                    //値指定
                    if ($this->notEmpty($criteria['shiireTankaFrom_s'])) {
                        $searchCondValue = $criteria['shiireTankaFrom_s'];
                    }
                    break;
                case CodeMethod::RANGE:
                    //範囲指定
                    if ($this->notEmpty($criteria['shiireTankaFrom_s'])) {
                        $searchCondValue = $criteria['shiireTankaFrom_s'];
                        if ($this->notEmpty($criteria['shiireTankaTo_s'])) {
                            $searchCondValue = $searchCondValue . ' ～ ' . $criteria['shiireTankaTo_s'];
                        } else {
                            $searchCondValue = $searchCondValue . ' ～ ';
                        }
                    } else {
                        if ($this->notEmpty($criteria['shiireTankaTo_s'])) {
                            $searchCondValue = ' ～ ' . $criteria['shiireTankaTo_s'];
                        }
                    }
                    break;
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

            // 仕入金額
            $searchCondName = '仕入金額';
            $searchCondValue = '';
            switch ($criteria['shiireAmountMethod_s']) {
                case CodeMethod::VALUE:
                    //値指定
                    if ($this->notEmpty($criteria['shiireAmountFrom_s'])) {
                        $searchCondValue = $criteria['shiireAmountFrom_s'];
                    }
                    break;
                case CodeMethod::RANGE:
                    //範囲指定
                    if ($this->notEmpty($criteria['shiireAmountFrom_s'])) {
                        $searchCondValue = $criteria['shiireAmountFrom_s'];
                        if ($this->notEmpty($criteria['shiireAmountTo_s'])) {
                            $searchCondValue = $searchCondValue . ' ～ ' . $criteria['shiireAmountTo_s'];
                        } else {
                            $searchCondValue = $searchCondValue . ' ～ ';
                        }
                    } else {
                        if ($this->notEmpty($criteria['shiireAmountTo_s'])) {
                            $searchCondValue = ' ～ ' . $criteria['shiireAmountTo_s'];
                        }
                    }
                    break;
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);

            // 摘要文言
            $searchCondName = '摘要文言';
            $searchCondValue = '';
            if ($this->notEmpty($criteria['summary_s'])) {
                $summary_s = explode(" ", str_replace("　", " ", $criteria['summary_s']));
                $summary_s_unique = array_values(array_filter(array_unique($summary_s), 'strlen'));
                $searchCondValue = implode(",", $summary_s_unique);
            }
            $this->insertSearchLogDetail($shoriID, $searchCondName, $searchCondValue);
        }
        return $shoriID;
    }

    /**
     * [WS_電子帳簿_検索条件_仕入帳]に対する検索条件を使用したワークデータ作成処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_仕入帳].[作成日時]
     * @param array  $criteria       検索条件
     * @return void
     * @throws AspitException DBエラー発生時
     */
    public function insertShiireWorkBySearchCriteria(string $createDateTime, array $criteria)
    {
        // WS_電子帳簿_検索条件_仕入帳 事前削除
        $this->logger->debug('Tsr330Dao->deleteShiireWorkByKey：ワークテーブル内のデータ事前削除');
        $this->deleteShiireWorkByKey($createDateTime);
        // WS_電子帳簿_検索条件_仕入帳 登録
        $this->logger->debug('Tsr330Dao->insertShiireWorkByCriteria：検索条件をワークテーブルに登録');
        $this->insertShiireWorkByCriteria($createDateTime, $criteria);

        if ($this->notEmpty($criteria['shiiresakiCodeList_s']) && $criteria['shiiresakiCodeMethod_s'] === CodeMethod::MULTIPLE) {
            $shiiresakiCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['shiiresakiCodeList_s']));
            $shiiresakiCodeList_s_unique = array_values(array_unique($shiiresakiCodeList_s));
            foreach ($shiiresakiCodeList_s_unique as $key => $row) {
                // WS_電子帳簿_検索条件_入力仕入先コード 事前削除
                $this->logger->debug('Tsr330Dao->deleteShiiresakiCodeWorkByKey：ワークテーブル内のデータ事前削除');
                $this->deleteShiiresakiCodeWorkByKey($createDateTime, $shiiresakiCodeList_s_unique[$key]);
                // WS_電子帳簿_検索条件_入力仕入先コード 登録
                $this->logger->debug('Tsr330Dao->insertShiiresakiCodeWorkByCriteria：検索条件をワークテーブルに登録');
                $this->insertShiiresakiCodeWorkByCriteria($createDateTime, $shiiresakiCodeList_s_unique[$key]);
            }
        }

        if ($this->notEmpty($criteria['shiiresakiName_s'])) {
            $shiiresakiName_s = explode(" ", str_replace("　", " ", $criteria['shiiresakiName_s']));
            $shiiresakiName_s_unique = array_values(array_unique($shiiresakiName_s));
            foreach ($shiiresakiName_s_unique as $key => $row) {
                if ($this->notEmpty($shiiresakiName_s_unique[$key])) {
                    // WS_電子帳簿_検索条件_入力仕入先名 事前削除
                    $this->logger->debug('Tsr330Dao->deleteShiiresakiNameWorkByKey：ワークテーブル内のデータ事前削除');
                    $this->deleteShiiresakiNameWorkByKey($createDateTime, $shiiresakiName_s_unique[$key]);
                    // WS_電子帳簿_検索条件_入力仕入先名 登録
                    $this->logger->debug('Tsr330Dao->insertShiiresakiNameWorkByCriteria：検索条件をワークテーブルに登録');
                    $this->insertShiiresakiNameWorkByCriteria($createDateTime, $shiiresakiName_s_unique[$key]);
                }
            }
        }

        if ($this->notEmpty($criteria['houseShiiresakiCodeList_s']) && $criteria['houseShiiresakiCodeMethod_s'] === CodeMethod::MULTIPLE) {
            $houseShiiresakiCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['houseShiiresakiCodeList_s']));
            $houseShiiresakiCodeList_s_unique = array_values(array_unique($houseShiiresakiCodeList_s));
            foreach ($houseShiiresakiCodeList_s_unique as $key => $row) {
                // WS_電子帳簿_検索条件_入力自社仕入先コード 事前削除
                $this->logger->debug('Tsr330Dao->deleteHouseShiiresakiCodeWorkByKey：ワークテーブル内のデータ事前削除');
                $this->deleteHouseShiiresakiCodeWorkByKey($createDateTime, $houseShiiresakiCodeList_s_unique[$key]);
                // WS_電子帳簿_検索条件_入力自社仕入先コード 登録
                $this->logger->debug('Tsr330Dao->insertHouseShiiresakiCodeWorkByCriteria：検索条件をワークテーブルに登録');
                $this->insertHouseShiiresakiCodeWorkByCriteria($createDateTime, $houseShiiresakiCodeList_s_unique[$key]);
            }
        }

        if ($this->notEmpty($criteria['tenpoCodeList_s']) && $criteria['tenpoCodeMethod_s'] === CodeMethod::MULTIPLE) {
            $tenpoCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['tenpoCodeList_s']));
            $tenpoCodeList_s_unique = array_values(array_unique($tenpoCodeList_s));
            foreach ($tenpoCodeList_s_unique as $key => $row) {
                // WS_電子帳簿_検索条件_入力店舗コード 事前削除
                $this->logger->debug('Tsr330Dao->deleteTenpoCodeWorkByKey：ワークテーブル内のデータ事前削除');
                $this->deleteTenpoCodeWorkByKey($createDateTime, $tenpoCodeList_s_unique[$key]);
                // WS_電子帳簿_検索条件_入力店舗コード 登録
                $this->logger->debug('Tsr330Dao->insertTenpoCodeWorkByCriteria：検索条件をワークテーブルに登録');
                $this->insertTenpoCodeWorkByCriteria($createDateTime, $tenpoCodeList_s_unique[$key]);
            }
        }

        if ($this->notEmpty($criteria['tenpoName_s'])) {
            $tenpoName_s = explode(" ", str_replace("　", " ", $criteria['tenpoName_s']));
            $tenpoName_s_unique = array_values(array_unique($tenpoName_s));
            foreach ($tenpoName_s_unique as $key => $row) {
                if ($this->notEmpty($tenpoName_s_unique[$key])) {
                    // WS_電子帳簿_検索条件_入力店舗名 事前削除
                    $this->logger->debug('Tsr330Dao->deleteTenpoNameWorkByKey：ワークテーブル内のデータ事前削除');
                    $this->deleteTenpoNameWorkByKey($createDateTime, $tenpoName_s_unique[$key]);
                    // WS_電子帳簿_検索条件_入力店舗名 登録
                    $this->logger->debug('Tsr330Dao->insertTenpoNameWorkByCriteria：検索条件をワークテーブルに登録');
                    $this->insertTenpoNameWorkByCriteria($createDateTime, $tenpoName_s_unique[$key]);
                }
            }
        }

        if ($this->notEmpty($criteria['bumonCodeList_s']) && $criteria['bumonCodeMethod_s'] === CodeMethod::MULTIPLE) {
            $bumonCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['bumonCodeList_s']));
            $bumonCodeList_s_unique = array_values(array_unique($bumonCodeList_s));
            foreach ($bumonCodeList_s_unique as $key => $row) {
                // WS_電子帳簿_検索条件_入力部門コード 事前削除
                $this->logger->debug('Tsr330Dao->deleteBumonCodeWorkByKey：ワークテーブル内のデータ事前削除');
                $this->deleteBumonCodeWorkByKey($createDateTime, $bumonCodeList_s_unique[$key]);
                // WS_電子帳簿_検索条件_入力部門コード 登録
                $this->logger->debug('Tsr330Dao->insertBumonCodeWorkByCriteria：検索条件をワークテーブルに登録');
                $this->insertBumonCodeWorkByCriteria($createDateTime, $bumonCodeList_s_unique[$key]);
            }
        }

        if ($this->notEmpty($criteria['bumonName_s'])) {
            $bumonName_s = explode(" ", str_replace("　", " ", $criteria['bumonName_s']));
            $bumonName_s_unique = array_values(array_unique($bumonName_s));
            foreach ($bumonName_s_unique as $key => $row) {
                if ($this->notEmpty($bumonName_s_unique[$key])) {
                    // WS_電子帳簿_検索条件_入力部門名 事前削除
                    $this->logger->debug('Tsr330Dao->deleteBumonNameWorkByKey：ワークテーブル内のデータ事前削除');
                    $this->deleteBumonNameWorkByKey($createDateTime, $bumonName_s_unique[$key]);
                    // WS_電子帳簿_検索条件_入力部門名 登録
                    $this->logger->debug('Tsr330Dao->insertBumonNameWorkByCriteria：検索条件をワークテーブルに登録');
                    $this->insertBumonNameWorkByCriteria($createDateTime, $bumonName_s_unique[$key]);
                }
            }
        }

        if ($this->notEmpty($criteria['eigyoushoCodeList_s']) && $criteria['eigyoushoCodeMethod_s'] === CodeMethod::MULTIPLE) {
            $eigyoushoCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['eigyoushoCodeList_s']));
            $eigyoushoCodeList_s_unique = array_values(array_unique($eigyoushoCodeList_s));
            foreach ($eigyoushoCodeList_s_unique as $key => $row) {
                // WS_電子帳簿_検索条件_入力営業所コード 事前削除
                $this->logger->debug('Tsr330Dao->deleteEigyoushoCodeWorkByKey：ワークテーブル内のデータ事前削除');
                $this->deleteEigyoushoCodeWorkByKey($createDateTime, $eigyoushoCodeList_s_unique[$key]);
                // WS_電子帳簿_検索条件_入力営業所コード 登録
                $this->logger->debug('Tsr330Dao->insertEigyoushoCodeWorkByCriteria：検索条件をワークテーブルに登録');
                $this->insertEigyoushoCodeWorkByCriteria($createDateTime, $eigyoushoCodeList_s_unique[$key]);
            }
        }

        if ($this->notEmpty($criteria['eigyoushoName_s'])) {
            $eigyoushoName_s = explode(" ", str_replace("　", " ", $criteria['eigyoushoName_s']));
            $eigyoushoName_s_unique = array_values(array_unique($eigyoushoName_s));
            foreach ($eigyoushoName_s_unique as $key => $row) {
                if ($this->notEmpty($eigyoushoName_s_unique[$key])) {
                    // WS_電子帳簿_検索条件_入力営業所名 事前削除
                    $this->logger->debug('Tsr330Dao->deleteEigyoushoNameWorkByKey：ワークテーブル内のデータ事前削除');
                    $this->deleteEigyoushoNameWorkByKey($createDateTime, $eigyoushoName_s_unique[$key]);
                    // WS_電子帳簿_検索条件_入力営業所名 登録
                    $this->logger->debug('Tsr330Dao->insertEigyoushoNameWorkByCriteria：検索条件をワークテーブルに登録');
                    $this->insertEigyoushoNameWorkByCriteria($createDateTime, $eigyoushoName_s_unique[$key]);
                }
            }
        }

        if ($this->notEmpty($criteria['kamokuCodeList_s']) && $criteria['kamokuCodeMethod_s'] === CodeMethod::MULTIPLE) {
            $kamokuCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['kamokuCodeList_s']));
            $kamokuCodeList_s_unique = array_values(array_unique($kamokuCodeList_s));
            foreach ($kamokuCodeList_s_unique as $key => $row) {
                // WS_電子帳簿_検索条件_入力科目コード 事前削除
                $this->logger->debug('Tsr330Dao->deleteKamokuCodeWorkByKey：ワークテーブル内のデータ事前削除');
                $this->deleteKamokuCodeWorkByKey($createDateTime, $kamokuCodeList_s_unique[$key]);
                // WS_電子帳簿_検索条件_入力科目コード 登録
                $this->logger->debug('Tsr330Dao->insertKamokuCodeWorkByCriteria：検索条件をワークテーブルに登録');
                $this->insertKamokuCodeWorkByCriteria($createDateTime, $kamokuCodeList_s_unique[$key]);
            }
        }

        if ($this->notEmpty($criteria['kamokuName_s'])) {
            $kamokuName_s = explode(" ", str_replace("　", " ", $criteria['kamokuName_s']));
            $kamokuName_s_unique = array_values(array_unique($kamokuName_s));
            foreach ($kamokuName_s_unique as $key => $row) {
                if ($this->notEmpty($kamokuName_s_unique[$key])) {
                    // WS_電子帳簿_検索条件_入力科目名 事前削除
                    $this->logger->debug('Tsr330Dao->deleteKamokuNameWorkByKey：ワークテーブル内のデータ事前削除');
                    $this->deleteKamokuNameWorkByKey($createDateTime, $kamokuName_s_unique[$key]);
                    // WS_電子帳簿_検索条件_入力科目名 登録
                    $this->logger->debug('Tsr330Dao->insertKamokuNameWorkByCriteria：検索条件をワークテーブルに登録');
                    $this->insertKamokuNameWorkByCriteria($createDateTime, $kamokuName_s_unique[$key]);
                }
            }
        }

        if ($this->notEmpty($criteria['voucherNumberList_s']) && $criteria['voucherNumberMethod_s'] === CodeMethod::MULTIPLE) {
            $voucherNumberList_s = explode("\n", str_replace("\r\n", "\n", $criteria['voucherNumberList_s']));
            $voucherNumberList_s_unique = array_values(array_unique($voucherNumberList_s));
            foreach ($voucherNumberList_s_unique as $key => $row) {
                // WS_電子帳簿_検索条件_入力伝票番号 事前削除
                $this->logger->debug('Tsr330Dao->deleteVoucherNumberWorkByKey：ワークテーブル内のデータ事前削除');
                $this->deleteVoucherNumberWorkByKey($createDateTime, $voucherNumberList_s_unique[$key]);
                // WS_電子帳簿_検索条件_入力伝票番号 登録
                $this->logger->debug('Tsr330Dao->insertVoucherNumberWorkByCriteria：検索条件をワークテーブルに登録');
                $this->insertVoucherNumberWorkByCriteria($createDateTime, $voucherNumberList_s_unique[$key]);
            }
        }

        if ($this->notEmpty($criteria['remarks_s'])) {
            $remarks_s = explode(" ", str_replace("　", " ", $criteria['remarks_s']));
            $remarks_s_unique = array_values(array_unique($remarks_s));
            foreach ($remarks_s_unique as $key => $row) {
                if ($this->notEmpty($remarks_s_unique[$key])) {
                    // WS_電子帳簿_検索条件_入力備考 事前削除
                    $this->logger->debug('Tsr330Dao->deleteRemarksWorkByKey：ワークテーブル内のデータ事前削除');
                    $this->deleteRemarksWorkByKey($createDateTime, $remarks_s_unique[$key]);
                    // WS_電子帳簿_検索条件_入力備考 登録
                    $this->logger->debug('Tsr330Dao->insertRemarksWorkByCriteria：検索条件をワークテーブルに登録');
                    $this->insertRemarksWorkByCriteria($createDateTime, $remarks_s_unique[$key]);
                }
            }
        }

        if ($this->notEmpty($criteria['kigyoShokuzaiCodeList_s']) && $criteria['kigyoShokuzaiCodeMethod_s'] === CodeMethod::MULTIPLE) {
            $kigyoShokuzaiCodeList_s = explode("\n", str_replace("\r\n", "\n", $criteria['kigyoShokuzaiCodeList_s']));
            $kigyoShokuzaiCodeList_s_unique = array_values(array_unique($kigyoShokuzaiCodeList_s));
            foreach ($kigyoShokuzaiCodeList_s_unique as $key => $row) {
                // WS_電子帳簿_検索条件_入力企業食材コード 事前削除
                $this->logger->debug('Tsr330Dao->deleteKigyoShokuzaiCodeWorkByKey：ワークテーブル内のデータ事前削除');
                $this->deleteKigyoShokuzaiCodeWorkByKey($createDateTime, $kigyoShokuzaiCodeList_s_unique[$key]);
                // WS_電子帳簿_検索条件_入力企業食材コード 登録
                $this->logger->debug('Tsr330Dao->insertKigyoShokuzaiCodeWorkByCriteria：検索条件をワークテーブルに登録');
                $this->insertKigyoShokuzaiCodeWorkByCriteria($createDateTime, $kigyoShokuzaiCodeList_s_unique[$key]);
            }
        }

        if ($this->notEmpty($criteria['kigyoShokuzaiName_s'])) {
            $kigyoShokuzaiName_s = explode(" ", str_replace("　", " ", $criteria['kigyoShokuzaiName_s']));
            $kigyoShokuzaiName_s_unique = array_values(array_unique($kigyoShokuzaiName_s));
            foreach ($kigyoShokuzaiName_s_unique as $key => $row) {
                if ($this->notEmpty($kigyoShokuzaiName_s_unique[$key])) {
                    // WS_電子帳簿_検索条件_入力企業食材名 事前削除
                    $this->logger->debug('Tsr330Dao->deleteKigyoShokuzaiNameWorkByKey：ワークテーブル内のデータ事前削除');
                    $this->deleteKigyoShokuzaiNameWorkByKey($createDateTime, $kigyoShokuzaiName_s_unique[$key]);
                    // WS_電子帳簿_検索条件_入力企業食材名 登録
                    $this->logger->debug('Tsr330Dao->insertKigyoShokuzaiNameWorkByCriteria：検索条件をワークテーブルに登録');
                    $this->insertKigyoShokuzaiNameWorkByCriteria($createDateTime, $kigyoShokuzaiName_s_unique[$key]);
                }
            }
        }

        if ($this->notEmpty($criteria['summary_s'])) {
            $summary_s = explode(" ", str_replace("　", " ", $criteria['summary_s']));
            $summary_s_unique = array_values(array_unique($summary_s));
            foreach ($summary_s_unique as $key => $row) {
                if ($this->notEmpty($summary_s_unique[$key])) {
                    // WS_電子帳簿_検索条件_入力摘要文言 事前削除
                    $this->logger->debug('Tsr330Dao->deleteSummaryWorkByKey：ワークテーブル内のデータ事前削除');
                    $this->deleteSummaryWorkByKey($createDateTime, $summary_s_unique[$key]);
                    // WS_電子帳簿_検索条件_入力摘要文言 登録
                    $this->logger->debug('Tsr330Dao->insertSummaryWorkByCriteria：検索条件をワークテーブルに登録');
                    $this->insertSummaryWorkByCriteria($createDateTime, $summary_s_unique[$key]);
                }
            }
        }
    }

    /**
     * [WS_電子帳簿_検索条件_買掛元帳]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_買掛元帳].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteKaikakeWorkByKey(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_買掛元帳]
 WHERE [dbo].[WS_電子帳簿_検索条件_買掛元帳].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_買掛元帳].[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_買掛元帳]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_買掛元帳].[作成日時]
     * @param array  $criteria       検索条件
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKaikakeWorkByCriteria(string $createDateTime, array $criteria): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_買掛元帳]
([作成日時]
,[AspitID]
,[企業CD]
,[対象月度]
,[出力月数]
,[改ページ単位]
,[明細出力内容]
,[小計表示_業態]
,[小計表示_地区]
,[小計表示_店舗]
,[小計表示_部門]
,[小計表示_営業所]
,[小計表示_科目]
,[小計表示_伝票]
,[仕入先CD指定]
,[仕入先CDFrom]
,[仕入先CDTo]
,[仕入先CD複数指定]
,[仕入先名指定]
,[自社仕入先CD指定]
,[自社仕入先CDFrom]
,[自社仕入先CDTo]
,[自社仕入先CD複数指定]
)
 VALUES
(:createDateTime
,:aspitID
,:kigyoCode
,:targetYM_k
,:targetPeriod_k
,:newPageMethod_k
,:meisaiOutputContentsMethod_k
,:subtotalGyotaiCheckBox_k
,:subtotalChikuCheckBox_k
,:subtotalTenpoCheckBox_k
,:subtotalBumonCheckBox_k
,:subtotalEigyoushoCheckBox_k
,:subtotalKamokuCheckBox_k
,:subtotalVoucherCheckBox_k
,:shiiresakiCodeMethod_k
,:shiiresakiCodeFrom_k
,:shiiresakiCodeTo_k
,:shiiresakiCodeList_k
,:shiiresakiName_k
,:houseShiiresakiCodeMethod_k
,:houseShiiresakiCodeFrom_k
,:houseShiiresakiCodeTo_k
,:houseShiiresakiCodeList_k
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('targetYM_k', $criteria['targetYearFrom_k'] . "/" . sprintf('%02d', $criteria['targetMonthFrom_k']));
        $stmt->bindIntValue('targetPeriod_k', $criteria['targetPeriod_k']);
        $stmt->bindIntValue('newPageMethod_k', "1");
        $stmt->bindIntValue('meisaiOutputContentsMethod_k', $criteria['meisaiOutputContentsMethod_k']);
        $stmt->bindIntValue('subtotalGyotaiCheckBox_k', $criteria['subtotalGyotaiCheckBox_k']);
        $stmt->bindIntValue('subtotalChikuCheckBox_k', $criteria['subtotalChikuCheckBox_k']);
        $stmt->bindIntValue('subtotalTenpoCheckBox_k', $criteria['subtotalTenpoCheckBox_k']);
        $stmt->bindIntValue('subtotalBumonCheckBox_k', $criteria['subtotalBumonCheckBox_k']);
        $stmt->bindIntValue('subtotalEigyoushoCheckBox_k', $criteria['subtotalEigyoushoCheckBox_k']);
        $stmt->bindIntValue('subtotalKamokuCheckBox_k', $criteria['subtotalKamokuCheckBox_k']);
        $stmt->bindIntValue('subtotalVoucherCheckBox_k', $criteria['subtotalVoucherCheckBox_k']);
        $stmt->bindIntValue('shiiresakiCodeMethod_k', $criteria['shiiresakiCodeMethod_k']);
        switch ($criteria['shiiresakiCodeMethod_k']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['shiiresakiCodeFrom_k'])) {
                    $stmt->bindIntValue('shiiresakiCodeFrom_k', $criteria['shiiresakiCodeFrom_k']);
                } else {
                    $stmt->bindIntValue('shiiresakiCodeFrom_k', "0");
                }
                $stmt->bindIntValue('shiiresakiCodeTo_k', "99999999");
                $stmt->bindIntValue('shiiresakiCodeList_k', "0");
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                $stmt->bindIntValue('shiiresakiCodeFrom_k', "0");
                $stmt->bindIntValue('shiiresakiCodeTo_k', "99999999");
                if ($this->notEmpty($criteria['shiiresakiCodeList_k'])) {
                    $stmt->bindIntValue('shiiresakiCodeList_k', "1");
                } else {
                    $stmt->bindIntValue('shiiresakiCodeList_k', "0");
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['shiiresakiCodeFrom_k'])) {
                    $stmt->bindIntValue('shiiresakiCodeFrom_k', $criteria['shiiresakiCodeFrom_k']);
                } else {
                    $stmt->bindIntValue('shiiresakiCodeFrom_k', "0");
                }
                if ($this->notEmpty($criteria['shiiresakiCodeTo_k'])) {
                    $stmt->bindIntValue('shiiresakiCodeTo_k', $criteria['shiiresakiCodeTo_k']);
                } else {
                    $stmt->bindIntValue('shiiresakiCodeTo_k', "99999999");
                }
                $stmt->bindIntValue('shiiresakiCodeList_k', "0");
                break;
        }
        if ($this->notEmpty($criteria['shiiresakiName_k'])) {
            $stmt->bindIntValue('shiiresakiName_k', "1");
        } else {
            $stmt->bindIntValue('shiiresakiName_k', "0");
        }
        $stmt->bindIntValue('houseShiiresakiCodeMethod_k', $criteria['houseShiiresakiCodeMethod_k']);
        switch ($criteria['houseShiiresakiCodeMethod_k']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['houseShiiresakiCodeFrom_k'])) {
                    $stmt->bindStrValue('houseShiiresakiCodeFrom_k', $criteria['houseShiiresakiCodeFrom_k']);
                } else {
                    $stmt->bindStrValue('houseShiiresakiCodeFrom_k', "");
                }
                $stmt->bindStrValue('houseShiiresakiCodeTo_k', "");
                $stmt->bindIntValue('houseShiiresakiCodeList_k', "0");
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                $stmt->bindStrValue('houseShiiresakiCodeFrom_k', "");
                $stmt->bindStrValue('houseShiiresakiCodeTo_k', "");
                if ($this->notEmpty($criteria['houseShiiresakiCodeList_k'])) {
                    $stmt->bindIntValue('houseShiiresakiCodeList_k', "1");
                } else {
                    $stmt->bindIntValue('houseShiiresakiCodeList_k', "0");
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['houseShiiresakiCodeFrom_k'])) {
                    $stmt->bindStrValue('houseShiiresakiCodeFrom_k', $criteria['houseShiiresakiCodeFrom_k']);
                } else {
                    $stmt->bindStrValue('houseShiiresakiCodeFrom_k', "");
                }
                if ($this->notEmpty($criteria['houseShiiresakiCodeTo_k'])) {
                    $stmt->bindStrValue('houseShiiresakiCodeTo_k', $criteria['houseShiiresakiCodeTo_k']);
                } else {
                    $stmt->bindStrValue('houseShiiresakiCodeTo_k', "");
                }
                $stmt->bindIntValue('houseShiiresakiCodeList_k', "0");
                break;
        }

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_仕入帳]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_仕入帳].[作成日時]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteShiireWorkByKey(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_仕入帳]
 WHERE [dbo].[WS_電子帳簿_検索条件_仕入帳].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_仕入帳].[AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_仕入帳]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_仕入帳].[作成日時]
     * @param array  $criteria       検索条件
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertShiireWorkByCriteria(string $createDateTime, array $criteria): int
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_仕入帳]
([作成日時]
,[AspitID]
,[企業CD]
,[対象日指定]
,[対象日From]
,[対象日To]
,[改ページ単位]
,[明細出力内容]
,[小計表示_業態]
,[小計表示_地区]
,[小計表示_店舗]
,[小計表示_部門]
,[小計表示_営業所]
,[小計表示_科目]
,[小計表示_伝票]
,[仕入先CD指定]
,[仕入先CDFrom]
,[仕入先CDTo]
,[仕入先CD複数指定]
,[仕入先名指定]
,[自社仕入先CD指定]
,[自社仕入先CDFrom]
,[自社仕入先CDTo]
,[自社仕入先CD複数指定]
,[店舗CD指定]
,[店舗CDFrom]
,[店舗CDTo]
,[店舗CD複数指定]
,[店舗名指定]
,[部門CD指定]
,[部門CDFrom]
,[部門CDTo]
,[部門CD複数指定]
,[部門名指定]
,[営業所CD指定]
,[営業所CDFrom]
,[営業所CDTo]
,[営業所CD複数指定]
,[営業所名指定]
,[科目CD指定]
,[科目CDFrom]
,[科目CDTo]
,[科目CD複数指定]
,[科目名指定]
,[支払区分]
,[伝票区分]
,[伝票起票区分]
,[伝票番号指定]
,[伝票番号From]
,[伝票番号To]
,[伝票番号複数指定]
,[伝票合計金額指定]
,[伝票合計金額From]
,[伝票合計金額To]
,[備考指定]
,[企業食材CD指定]
,[企業食材CDFrom]
,[企業食材CDTo]
,[企業食材CD複数指定]
,[企業食材名指定]
,[仕入単価指定]
,[仕入単価From]
,[仕入単価To]
,[仕入金額指定]
,[仕入金額From]
,[仕入金額To]
,[摘要文言指定]
)
 VALUES
(:createDateTime
,:aspitID
,:kigyoCode
,:targetDateModeMethod_s
,:targetDateFrom_s
,:targetDateTo_s
,:newPageMethod_s
,:meisaiOutputContentsMethod_s
,:subtotalGyotaiCheckBox_s
,:subtotalChikuCheckBox_s
,:subtotalTenpoCheckBox_s
,:subtotalBumonCheckBox_s
,:subtotalEigyoushoCheckBox_s
,:subtotalKamokuCheckBox_s
,:subtotalVoucherCheckBox_s
,:shiiresakiCodeMethod_s
,:shiiresakiCodeFrom_s
,:shiiresakiCodeTo_s
,:shiiresakiCodeList_s
,:shiiresakiName_s
,:houseShiiresakiCodeMethod_s
,:houseShiiresakiCodeFrom_s
,:houseShiiresakiCodeTo_s
,:houseShiiresakiCodeList_s
,:tenpoCodeMethod_s
,:tenpoCodeFrom_s
,:tenpoCodeTo_s
,:tenpoCodeList_s
,:tenpoName_s
,:bumonCodeMethod_s
,:bumonCodeFrom_s
,:bumonCodeTo_s
,:bumonCodeList_s
,:bumonName_s
,:eigyoushoCodeMethod_s
,:eigyoushoCodeFrom_s
,:eigyoushoCodeTo_s
,:eigyoushoCodeList_s
,:eigyoushoName_s
,:kamokuCodeMethod_s
,:kamokuCodeFrom_s
,:kamokuCodeTo_s
,:kamokuCodeList_s
,:kamokuName_s
,:paymentKubunMethod_s
,:voucherKubunMethod_s
,:voucherIssueKubunMethod_s
,:voucherNumberMethod_s
,:voucherNumberFrom_s
,:voucherNumberTo_s
,:voucherNumberList_s
,:voucherSumAmountMethod_s
,:voucherSumAmountFrom_s
,:voucherSumAmountTo_s
,:remarks_s
,:kigyoShokuzaiCodeMethod_s
,:kigyoShokuzaiCodeFrom_s
,:kigyoShokuzaiCodeTo_s
,:kigyoShokuzaiCodeList_s
,:kigyoShokuzaiName_s
,:shiireTankaMethod_s
,:shiireTankaFrom_s
,:shiireTankaTo_s
,:shiireAmountMethod_s
,:shiireAmountFrom_s
,:shiireAmountTo_s
,:summary_s
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('targetDateModeMethod_s', $criteria['targetDateModeMethod_s']);
        switch ($criteria['targetDateModeMethod_s']) {
            case "1":
                //月度指定
                $stmt->bindStrValue('targetDateFrom_s', $criteria['targetYMFrom_s_Y'] . "/" . sprintf('%02d', $criteria['targetYMFrom_s_M']));
                $stmt->bindStrValue('targetDateTo_s', $criteria['targetYMTo_s_Y'] . "/" . sprintf('%02d', $criteria['targetYMTo_s_M']));
                break;
            case "2":
                //日付指定
                $stmt->bindStrValue('targetDateFrom_s', $criteria['targetDateFrom_s']);
                $stmt->bindStrValue('targetDateTo_s', $criteria['targetDateTo_s']);
                break;
        }
        if ($criteria['isTenpo'] === "1" && $criteria['newPageMethod_s'] === "1") {
            $stmt->bindIntValue('newPageMethod_s', "2");
        } else {
            $stmt->bindIntValue('newPageMethod_s', $criteria['newPageMethod_s']);
        }
        if ($criteria['meisaiOutputContentsCheckBox_s'] === "1") {
            $stmt->bindIntValue('meisaiOutputContentsMethod_s', "6");
        }
        if ($criteria['meisaiOutputContentsCheckBox2_s'] === "1") {
            $stmt->bindIntValue('meisaiOutputContentsMethod_s', "11");
        } else {
            $stmt->bindIntValue('meisaiOutputContentsMethod_s', $criteria['meisaiOutputContentsMethod_s']);
        }
        $stmt->bindIntValue('subtotalGyotaiCheckBox_s', $criteria['subtotalGyotaiCheckBox_s']);
        $stmt->bindIntValue('subtotalChikuCheckBox_s', $criteria['subtotalChikuCheckBox_s']);
        $stmt->bindIntValue('subtotalTenpoCheckBox_s', $criteria['subtotalTenpoCheckBox_s']);
        $stmt->bindIntValue('subtotalBumonCheckBox_s', $criteria['subtotalBumonCheckBox_s']);
        $stmt->bindIntValue('subtotalEigyoushoCheckBox_s', $criteria['subtotalEigyoushoCheckBox_s']);
        $stmt->bindIntValue('subtotalKamokuCheckBox_s', $criteria['subtotalKamokuCheckBox_s']);
        $stmt->bindIntValue('subtotalVoucherCheckBox_s', $criteria['subtotalVoucherCheckBox_s']);
        $stmt->bindIntValue('shiiresakiCodeMethod_s', $criteria['shiiresakiCodeMethod_s']);
        switch ($criteria['shiiresakiCodeMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['shiiresakiCodeFrom_s'])) {
                    $stmt->bindIntValue('shiiresakiCodeFrom_s', $criteria['shiiresakiCodeFrom_s']);
                } else {
                    $stmt->bindIntValue('shiiresakiCodeFrom_s', "0");
                }
                $stmt->bindIntValue('shiiresakiCodeTo_s', "99999999");
                $stmt->bindIntValue('shiiresakiCodeList_s', "0");
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                $stmt->bindIntValue('shiiresakiCodeFrom_s', "0");
                $stmt->bindIntValue('shiiresakiCodeTo_s', "99999999");
                if ($this->notEmpty($criteria['shiiresakiCodeList_s'])) {
                    $stmt->bindIntValue('shiiresakiCodeList_s', "1");
                } else {
                    $stmt->bindIntValue('shiiresakiCodeList_s', "0");
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['shiiresakiCodeFrom_s'])) {
                    $stmt->bindIntValue('shiiresakiCodeFrom_s', $criteria['shiiresakiCodeFrom_s']);
                } else {
                    $stmt->bindIntValue('shiiresakiCodeFrom_s', "0");
                }
                if ($this->notEmpty($criteria['shiiresakiCodeTo_s'])) {
                    $stmt->bindIntValue('shiiresakiCodeTo_s', $criteria['shiiresakiCodeTo_s']);
                } else {
                    $stmt->bindIntValue('shiiresakiCodeTo_s', "99999999");
                }
                $stmt->bindIntValue('shiiresakiCodeList_s', "0");
                break;
        }
        if ($this->notEmpty($criteria['shiiresakiName_s'])) {
            $stmt->bindIntValue('shiiresakiName_s', "1");
        } else {
            $stmt->bindIntValue('shiiresakiName_s', "0");
        }
        $stmt->bindIntValue('houseShiiresakiCodeMethod_s', $criteria['houseShiiresakiCodeMethod_s']);
        switch ($criteria['houseShiiresakiCodeMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['houseShiiresakiCodeFrom_s'])) {
                    $stmt->bindStrValue('houseShiiresakiCodeFrom_s', $criteria['houseShiiresakiCodeFrom_s']);
                } else {
                    $stmt->bindStrValue('houseShiiresakiCodeFrom_s', "");
                }
                $stmt->bindStrValue('houseShiiresakiCodeTo_s', "");
                $stmt->bindIntValue('houseShiiresakiCodeList_s', "0");
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                $stmt->bindStrValue('houseShiiresakiCodeFrom_s', "");
                $stmt->bindStrValue('houseShiiresakiCodeTo_s', "");
                if ($this->notEmpty($criteria['houseShiiresakiCodeList_s'])) {
                    $stmt->bindIntValue('houseShiiresakiCodeList_s', "1");
                } else {
                    $stmt->bindIntValue('houseShiiresakiCodeList_s', "0");
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['houseShiiresakiCodeFrom_s'])) {
                    $stmt->bindStrValue('houseShiiresakiCodeFrom_s', $criteria['houseShiiresakiCodeFrom_s']);
                } else {
                    $stmt->bindStrValue('houseShiiresakiCodeFrom_s', "");
                }
                if ($this->notEmpty($criteria['houseShiiresakiCodeTo_s'])) {
                    $stmt->bindStrValue('houseShiiresakiCodeTo_s', $criteria['houseShiiresakiCodeTo_s']);
                } else {
                    $stmt->bindStrValue('houseShiiresakiCodeTo_s', "");
                }
                $stmt->bindIntValue('houseShiiresakiCodeList_s', "0");
                break;
        }
        $stmt->bindIntValue('tenpoCodeMethod_s', $criteria['tenpoCodeMethod_s']);
        switch ($criteria['tenpoCodeMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['tenpoCodeFrom_s'])) {
                    $stmt->bindIntValue('tenpoCodeFrom_s', $criteria['tenpoCodeFrom_s']);
                } else {
                    $stmt->bindIntValue('tenpoCodeFrom_s', "0");
                }
                $stmt->bindIntValue('tenpoCodeTo_s', "9999");
                $stmt->bindIntValue('tenpoCodeList_s', "0");
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                $stmt->bindIntValue('tenpoCodeFrom_s', "0");
                $stmt->bindIntValue('tenpoCodeTo_s', "9999");
                if ($this->notEmpty($criteria['tenpoCodeList_s'])) {
                    $stmt->bindIntValue('tenpoCodeList_s', "1");
                } else {
                    $stmt->bindIntValue('tenpoCodeList_s', "0");
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['tenpoCodeFrom_s'])) {
                    $stmt->bindIntValue('tenpoCodeFrom_s', $criteria['tenpoCodeFrom_s']);
                } else {
                    $stmt->bindIntValue('tenpoCodeFrom_s', "0");
                }
                if ($this->notEmpty($criteria['tenpoCodeTo_s'])) {
                    $stmt->bindIntValue('tenpoCodeTo_s', $criteria['tenpoCodeTo_s']);
                } else {
                    $stmt->bindIntValue('tenpoCodeTo_s', "9999");
                }
                $stmt->bindIntValue('tenpoCodeList_s', "0");
                break;
            default:
                $stmt->bindIntValue('tenpoCodeFrom_s', "0");
                $stmt->bindIntValue('tenpoCodeTo_s', "9999");
                $stmt->bindIntValue('tenpoCodeList_s', "0");
        }
        if ($this->notEmpty($criteria['tenpoName_s'])) {
            $stmt->bindIntValue('tenpoName_s', "1");
        } else {
            $stmt->bindIntValue('tenpoName_s', "0");
        }
        $stmt->bindIntValue('bumonCodeMethod_s', $criteria['bumonCodeMethod_s']);
        switch ($criteria['bumonCodeMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['bumonCodeFrom_s'])) {
                    $stmt->bindIntValue('bumonCodeFrom_s', $criteria['bumonCodeFrom_s']);
                } else {
                    $stmt->bindIntValue('bumonCodeFrom_s', "0");
                }
                $stmt->bindIntValue('bumonCodeTo_s', "9999");
                $stmt->bindIntValue('bumonCodeList_s', "0");
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                $stmt->bindIntValue('bumonCodeFrom_s', "0");
                $stmt->bindIntValue('bumonCodeTo_s', "9999");
                if ($this->notEmpty($criteria['bumonCodeList_s'])) {
                    $stmt->bindIntValue('bumonCodeList_s', "1");
                } else {
                    $stmt->bindIntValue('bumonCodeList_s', "0");
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['bumonCodeFrom_s'])) {
                    $stmt->bindIntValue('bumonCodeFrom_s', $criteria['bumonCodeFrom_s']);
                } else {
                    $stmt->bindIntValue('bumonCodeFrom_s', "0");
                }
                if ($this->notEmpty($criteria['bumonCodeTo_s'])) {
                    $stmt->bindIntValue('bumonCodeTo_s', $criteria['bumonCodeTo_s']);
                } else {
                    $stmt->bindIntValue('bumonCodeTo_s', "9999");
                }
                $stmt->bindIntValue('bumonCodeList_s', "0");
                break;
            default:
                $stmt->bindIntValue('bumonCodeFrom_s', "0");
                $stmt->bindIntValue('bumonCodeTo_s', "9999");
                $stmt->bindIntValue('bumonCodeList_s', "0");
        }
        if ($this->notEmpty($criteria['bumonName_s'])) {
            $stmt->bindIntValue('bumonName_s', "1");
        } else {
            $stmt->bindIntValue('bumonName_s', "0");
        }
        $stmt->bindIntValue('eigyoushoCodeMethod_s', $criteria['eigyoushoCodeMethod_s']);
        switch ($criteria['eigyoushoCodeMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['eigyoushoCodeFrom_s'])) {
                    $stmt->bindIntValue('eigyoushoCodeFrom_s', $criteria['eigyoushoCodeFrom_s']);
                } else {
                    $stmt->bindIntValue('eigyoushoCodeFrom_s', "0");
                }
                $stmt->bindIntValue('eigyoushoCodeTo_s', "999");
                $stmt->bindIntValue('eigyoushoCodeList_s', "0");
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                $stmt->bindIntValue('eigyoushoCodeFrom_s', "0");
                $stmt->bindIntValue('eigyoushoCodeTo_s', "999");
                if ($this->notEmpty($criteria['eigyoushoCodeList_s'])) {
                    $stmt->bindIntValue('eigyoushoCodeList_s', "1");
                } else {
                    $stmt->bindIntValue('eigyoushoCodeList_s', "0");
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['eigyoushoCodeFrom_s'])) {
                    $stmt->bindIntValue('eigyoushoCodeFrom_s', $criteria['eigyoushoCodeFrom_s']);
                } else {
                    $stmt->bindIntValue('eigyoushoCodeFrom_s', "0");
                }
                if ($this->notEmpty($criteria['eigyoushoCodeTo_s'])) {
                    $stmt->bindIntValue('eigyoushoCodeTo_s', $criteria['eigyoushoCodeTo_s']);
                } else {
                    $stmt->bindIntValue('eigyoushoCodeTo_s', "999");
                }
                $stmt->bindIntValue('eigyoushoCodeList_s', "0");
                break;
            default:
                $stmt->bindIntValue('eigyoushoCodeFrom_s', "0");
                $stmt->bindIntValue('eigyoushoCodeTo_s', "999");
                $stmt->bindIntValue('eigyoushoCodeList_s', "0");
        }
        if ($this->notEmpty($criteria['eigyoushoName_s'])) {
            $stmt->bindIntValue('eigyoushoName_s', "1");
        } else {
            $stmt->bindIntValue('eigyoushoName_s', "0");
        }
        $stmt->bindIntValue('kamokuCodeMethod_s', $criteria['kamokuCodeMethod_s']);
        switch ($criteria['kamokuCodeMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['kamokuCodeFrom_s'])) {
                    $stmt->bindIntValue('kamokuCodeFrom_s', $criteria['kamokuCodeFrom_s']);
                } else {
                    $stmt->bindIntValue('kamokuCodeFrom_s', "0");
                }
                $stmt->bindIntValue('kamokuCodeTo_s', "9999");
                $stmt->bindIntValue('kamokuCodeList_s', "0");
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                $stmt->bindIntValue('kamokuCodeFrom_s', "0");
                $stmt->bindIntValue('kamokuCodeTo_s', "9999");
                if ($this->notEmpty($criteria['kamokuCodeList_s'])) {
                    $stmt->bindIntValue('kamokuCodeList_s', "1");
                } else {
                    $stmt->bindIntValue('kamokuCodeList_s', "0");
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['kamokuCodeFrom_s'])) {
                    $stmt->bindIntValue('kamokuCodeFrom_s', $criteria['kamokuCodeFrom_s']);
                } else {
                    $stmt->bindIntValue('kamokuCodeFrom_s', "0");
                }
                if ($this->notEmpty($criteria['kamokuCodeTo_s'])) {
                    $stmt->bindIntValue('kamokuCodeTo_s', $criteria['kamokuCodeTo_s']);
                } else {
                    $stmt->bindIntValue('kamokuCodeTo_s', "9999");
                }
                $stmt->bindIntValue('kamokuCodeList_s', "0");
                break;
            default:
                $stmt->bindIntValue('kamokuCodeFrom_s', "0");
                $stmt->bindIntValue('kamokuCodeTo_s', "9999");
                $stmt->bindIntValue('kamokuCodeList_s', "0");
        }
        if ($this->notEmpty($criteria['kamokuName_s'])) {
            $stmt->bindIntValue('kamokuName_s', "1");
        } else {
            $stmt->bindIntValue('kamokuName_s', "0");
        }
        $stmt->bindIntValue('paymentKubunMethod_s', $criteria['paymentKubunMethod_s']);
        $stmt->bindIntValue('voucherKubunMethod_s', $criteria['voucherKubunMethod_s']);
        $stmt->bindIntValue('voucherIssueKubunMethod_s', $criteria['voucherIssueKubunMethod_s']);
        $stmt->bindIntValue('voucherNumberMethod_s', $criteria['voucherNumberMethod_s']);
        switch ($criteria['voucherNumberMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['voucherNumberFrom_s'])) {
                    $stmt->bindIntValue('voucherNumberFrom_s', $criteria['voucherNumberFrom_s']);
                } else {
                    $stmt->bindIntValue('voucherNumberFrom_s', "0");
                }
                $stmt->bindIntValue('voucherNumberTo_s', "99999999");
                $stmt->bindIntValue('voucherNumberList_s', "0");
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                $stmt->bindIntValue('voucherNumberFrom_s', "0");
                $stmt->bindIntValue('voucherNumberTo_s', "99999999");
                if ($this->notEmpty($criteria['voucherNumberList_s'])) {
                    $stmt->bindIntValue('voucherNumberList_s', "1");
                } else {
                    $stmt->bindIntValue('voucherNumberList_s', "0");
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['voucherNumberFrom_s'])) {
                    $stmt->bindIntValue('voucherNumberFrom_s', $criteria['voucherNumberFrom_s']);
                } else {
                    $stmt->bindIntValue('voucherNumberFrom_s', "0");
                }
                if ($this->notEmpty($criteria['voucherNumberTo_s'])) {
                    $stmt->bindIntValue('voucherNumberTo_s', $criteria['voucherNumberTo_s']);
                } else {
                    $stmt->bindIntValue('voucherNumberTo_s', "99999999");
                }
                $stmt->bindIntValue('voucherNumberList_s', "0");
                break;
            default:
                $stmt->bindIntValue('voucherNumberFrom_s', "0");
                $stmt->bindIntValue('voucherNumberTo_s', "99999999");
                $stmt->bindIntValue('voucherNumberList_s', "0");
        }
        $stmt->bindIntValue('voucherSumAmountMethod_s', $criteria['voucherSumAmountMethod_s']);
        switch ($criteria['voucherSumAmountMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['voucherSumAmountFrom_s'])) {
                    $stmt->bindIntValue('voucherSumAmountFrom_s', $criteria['voucherSumAmountFrom_s']);
                } else {
                    $stmt->bindIntValue('voucherSumAmountFrom_s', "-1");
                }
                $stmt->bindIntValue('voucherSumAmountTo_s', "999999999999");
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['voucherSumAmountFrom_s'])) {
                    $stmt->bindIntValue('voucherSumAmountFrom_s', $criteria['voucherSumAmountFrom_s']);
                } else {
                    $stmt->bindIntValue('voucherSumAmountFrom_s', "0");
                }
                if ($this->notEmpty($criteria['voucherSumAmountTo_s'])) {
                    $stmt->bindIntValue('voucherSumAmountTo_s', $criteria['voucherSumAmountTo_s']);
                } else {
                    $stmt->bindIntValue('voucherSumAmountTo_s', "999999999999");
                }
                break;
            default:
                $stmt->bindIntValue('voucherSumAmountFrom_s', "0");
                $stmt->bindIntValue('voucherSumAmountTo_s', "999999999999");
        }
        if ($this->notEmpty($criteria['remarks_s'])) {
            $stmt->bindIntValue('remarks_s', "1");
        } else {
            $stmt->bindIntValue('remarks_s', "0");
        }
        $stmt->bindIntValue('kigyoShokuzaiCodeMethod_s', $criteria['kigyoShokuzaiCodeMethod_s']);
        switch ($criteria['kigyoShokuzaiCodeMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['kigyoShokuzaiCodeFrom_s'])) {
                    $stmt->bindStrValue('kigyoShokuzaiCodeFrom_s', $criteria['kigyoShokuzaiCodeFrom_s']);
                } else {
                    $stmt->bindStrValue('kigyoShokuzaiCodeFrom_s', "");
                }
                $stmt->bindStrValue('kigyoShokuzaiCodeTo_s', "");
                $stmt->bindIntValue('kigyoShokuzaiCodeList_s', "0");
                break;
            case CodeMethod::MULTIPLE:
                //複数指定
                $stmt->bindStrValue('kigyoShokuzaiCodeFrom_s', "");
                $stmt->bindStrValue('kigyoShokuzaiCodeTo_s', "");
                if ($this->notEmpty($criteria['kigyoShokuzaiCodeList_s'])) {
                    $stmt->bindIntValue('kigyoShokuzaiCodeList_s', "1");
                } else {
                    $stmt->bindIntValue('kigyoShokuzaiCodeList_s', "0");
                }
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['kigyoShokuzaiCodeFrom_s'])) {
                    $stmt->bindStrValue('kigyoShokuzaiCodeFrom_s', $criteria['kigyoShokuzaiCodeFrom_s']);
                } else {
                    $stmt->bindStrValue('kigyoShokuzaiCodeFrom_s', "");
                }
                if ($this->notEmpty($criteria['kigyoShokuzaiCodeTo_s'])) {
                    $stmt->bindStrValue('kigyoShokuzaiCodeTo_s', $criteria['kigyoShokuzaiCodeTo_s']);
                } else {
                    $stmt->bindStrValue('kigyoShokuzaiCodeTo_s', "");
                }
                $stmt->bindIntValue('kigyoShokuzaiCodeList_s', "0");
                break;
            default:
                $stmt->bindStrValue('kigyoShokuzaiCodeFrom_s', "");
                $stmt->bindStrValue('kigyoShokuzaiCodeTo_s', "");
                $stmt->bindIntValue('kigyoShokuzaiCodeList_s', "0");
        }
        if ($this->notEmpty($criteria['kigyoShokuzaiName_s'])) {
            $stmt->bindIntValue('kigyoShokuzaiName_s', "1");
        } else {
            $stmt->bindIntValue('kigyoShokuzaiName_s', "0");
        }
        $stmt->bindIntValue('shiireTankaMethod_s', $criteria['shiireTankaMethod_s']);
        switch ($criteria['shiireTankaMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['shiireTankaFrom_s'])) {
                    $stmt->bindDecValue('shiireTankaFrom_s', $criteria['shiireTankaFrom_s']);
                } else {
                    $stmt->bindDecValue('shiireTankaFrom_s', "-1");
                }
                $stmt->bindDecValue('shiireTankaTo_s', "9999999.999");
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['shiireTankaFrom_s'])) {
                    $stmt->bindDecValue('shiireTankaFrom_s', $criteria['shiireTankaFrom_s']);
                } else {
                    $stmt->bindDecValue('shiireTankaFrom_s', "0");
                }
                if ($this->notEmpty($criteria['shiireTankaTo_s'])) {
                    $stmt->bindDecValue('shiireTankaTo_s', $criteria['shiireTankaTo_s']);
                } else {
                    $stmt->bindDecValue('shiireTankaTo_s', "9999999.999");
                }
                break;
            default:
                $stmt->bindDecValue('shiireTankaFrom_s', "0");
                $stmt->bindDecValue('shiireTankaTo_s', "9999999.999");
        }
        $stmt->bindIntValue('shiireAmountMethod_s', $criteria['shiireAmountMethod_s']);
        switch ($criteria['shiireAmountMethod_s']) {
            case CodeMethod::VALUE:
                //値指定
                if ($this->notEmpty($criteria['shiireAmountFrom_s'])) {
                    $stmt->bindIntValue('shiireAmountFrom_s', $criteria['shiireAmountFrom_s']);
                } else {
                    $stmt->bindIntValue('shiireAmountFrom_s', "-1");
                }
                $stmt->bindIntValue('shiireAmountTo_s', "999999999");
                break;
            case CodeMethod::RANGE:
                //範囲指定
                if ($this->notEmpty($criteria['shiireAmountFrom_s'])) {
                    $stmt->bindIntValue('shiireAmountFrom_s', $criteria['shiireAmountFrom_s']);
                } else {
                    $stmt->bindIntValue('shiireAmountFrom_s', "0");
                }
                if ($this->notEmpty($criteria['shiireAmountTo_s'])) {
                    $stmt->bindIntValue('shiireAmountTo_s', $criteria['shiireAmountTo_s']);
                } else {
                    $stmt->bindIntValue('shiireAmountTo_s', "999999999");
                }
                break;
            default:
                $stmt->bindIntValue('shiireAmountFrom_s', "0");
                $stmt->bindIntValue('shiireAmountTo_s', "999999999");
        }
        if ($this->notEmpty($criteria['summary_s'])) {
            $stmt->bindIntValue('summary_s', "1");
        } else {
            $stmt->bindIntValue('summary_s', "0");
        }

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力仕入先コード]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力仕入先コード].[作成日時]
     * @param string $shiiresakiCode [WS_電子帳簿_検索条件_入力仕入先コード].[入力仕入先CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteShiiresakiCodeWorkByKey(string $createDateTime, string $shiiresakiCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力仕入先コード]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力仕入先コード].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力仕入先コード].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力仕入先コード].[入力仕入先CD] = :shiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力仕入先コード]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力仕入先コード].[作成日時]
     * @param string $shiiresakiCode [WS_電子帳簿_検索条件_入力仕入先コード].[入力仕入先CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertShiiresakiCodeWorkByCriteria(string $createDateTime, string $shiiresakiCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力仕入先コード]
([作成日時]
,[AspitID]
,[入力仕入先CD]
)
 VALUES
(:createDateTime
,:aspitID
,:shiiresakiCode
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力仕入先名]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力仕入先名].[作成日時]
     * @param string $shiiresakiName [WS_電子帳簿_検索条件_入力仕入先名].[入力仕入先名]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteShiiresakiNameWorkByKey(string $createDateTime, string $shiiresakiName): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力仕入先名]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力仕入先名].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力仕入先名].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力仕入先名].[入力仕入先名] = :shiiresakiName
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('shiiresakiName', $shiiresakiName);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力仕入先名]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力仕入先名].[作成日時]
     * @param string $shiiresakiName [WS_電子帳簿_検索条件_入力仕入先名].[入力仕入先名]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertShiiresakiNameWorkByCriteria(string $createDateTime, string $shiiresakiName): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力仕入先名]
([作成日時]
,[AspitID]
,[入力仕入先名]
)
 VALUES
(:createDateTime
,:aspitID
,:shiiresakiName
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('shiiresakiName', $shiiresakiName);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力自社仕入先コード]レコード削除処理。
     *
     * @param string $createDateTime      [WS_電子帳簿_検索条件_入力自社仕入先コード].[作成日時]
     * @param string $houseShiiresakiCode [WS_電子帳簿_検索条件_入力自社仕入先コード].[入力自社仕入先CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteHouseShiiresakiCodeWorkByKey(string $createDateTime, string $houseShiiresakiCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力自社仕入先コード]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力自社仕入先コード].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力自社仕入先コード].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力自社仕入先コード].[入力自社仕入先CD] = :houseShiiresakiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('houseShiiresakiCode', $houseShiiresakiCode);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力自社仕入先コード]レコード登録処理
     *
     * @param string $createDateTime      [WS_電子帳簿_検索条件_入力自社仕入先コード].[作成日時]
     * @param string $houseShiiresakiCode [WS_電子帳簿_検索条件_入力自社仕入先コード].[入力自社仕入先CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertHouseShiiresakiCodeWorkByCriteria(string $createDateTime, string $houseShiiresakiCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力自社仕入先コード]
([作成日時]
,[AspitID]
,[入力自社仕入先CD]
)
 VALUES
(:createDateTime
,:aspitID
,:houseShiiresakiCode
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('houseShiiresakiCode', $houseShiiresakiCode);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力店舗コード]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力店舗コード].[作成日時]
     * @param string $tenpoCode      [WS_電子帳簿_検索条件_入力店舗コード].[入力店舗CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteTenpoCodeWorkByKey(string $createDateTime, string $tenpoCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力店舗コード]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力店舗コード].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力店舗コード].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力店舗コード].[入力店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力店舗コード]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力店舗コード].[作成日時]
     * @param string $tenpoCode      [WS_電子帳簿_検索条件_入力店舗コード].[入力店舗CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertTenpoCodeWorkByCriteria(string $createDateTime, string $tenpoCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力店舗コード]
([作成日時]
,[AspitID]
,[入力店舗CD]
)
 VALUES
(:createDateTime
,:aspitID
,:tenpoCode
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('tenpoCode', $tenpoCode);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力店舗名]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力店舗名].[作成日時]
     * @param string $tenpoName      [WS_電子帳簿_検索条件_入力店舗名].[入力店舗名]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteTenpoNameWorkByKey(string $createDateTime, string $tenpoName): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力店舗名]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力店舗名].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力店舗名].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力店舗名].[入力店舗名] = :tenpoName
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('tenpoName', $tenpoName);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力店舗名]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力店舗名].[作成日時]
     * @param string $tenpoName      [WS_電子帳簿_検索条件_入力店舗名].[入力店舗名]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertTenpoNameWorkByCriteria(string $createDateTime, string $tenpoName): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力店舗名]
([作成日時]
,[AspitID]
,[入力店舗名]
)
 VALUES
(:createDateTime
,:aspitID
,:tenpoName
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('tenpoName', $tenpoName);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力部門コード]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力部門コード].[作成日時]
     * @param string $bumonCode      [WS_電子帳簿_検索条件_入力部門コード].[入力部門CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteBumonCodeWorkByKey(string $createDateTime, string $bumonCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力部門コード]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力部門コード].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力部門コード].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力部門コード].[入力部門CD] = :bumonCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('bumonCode', $bumonCode);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力部門コード]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力部門コード].[作成日時]
     * @param string $bumonCode      [WS_電子帳簿_検索条件_入力部門コード].[入力部門CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertBumonCodeWorkByCriteria(string $createDateTime, string $bumonCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力部門コード]
([作成日時]
,[AspitID]
,[入力部門CD]
)
 VALUES
(:createDateTime
,:aspitID
,:bumonCode
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('bumonCode', $bumonCode);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力部門名]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力部門名].[作成日時]
     * @param string $bumonName      [WS_電子帳簿_検索条件_入力部門名].[入力部門名]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteBumonNameWorkByKey(string $createDateTime, string $bumonName): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力部門名]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力部門名].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力部門名].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力部門名].[入力部門名] = :bumonName
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('bumonName', $bumonName);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力部門名]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力部門名].[作成日時]
     * @param string $bumonName      [WS_電子帳簿_検索条件_入力部門名].[入力部門名]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertBumonNameWorkByCriteria(string $createDateTime, string $bumonName): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力部門名]
([作成日時]
,[AspitID]
,[入力部門名]
)
 VALUES
(:createDateTime
,:aspitID
,:bumonName
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('bumonName', $bumonName);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力営業所コード]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力営業所コード].[作成日時]
     * @param string $eigyoushoCode  [WS_電子帳簿_検索条件_入力営業所コード].[入力営業所CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteEigyoushoCodeWorkByKey(string $createDateTime, string $eigyoushoCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力営業所コード]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力営業所コード].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力営業所コード].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力営業所コード].[入力営業所CD] = :eigyoushoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('eigyoushoCode', $eigyoushoCode);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力営業所コード]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力営業所コード].[作成日時]
     * @param string $eigyoushoCode  [WS_電子帳簿_検索条件_入力営業所コード].[入力営業所CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertEigyoushoCodeWorkByCriteria(string $createDateTime, string $eigyoushoCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力営業所コード]
([作成日時]
,[AspitID]
,[入力営業所CD]
)
 VALUES
(:createDateTime
,:aspitID
,:eigyoushoCode
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('eigyoushoCode', $eigyoushoCode);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力営業所名]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力営業所名].[作成日時]
     * @param string $eigyoushoName  [WS_電子帳簿_検索条件_入力営業所名].[入力営業所名]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteEigyoushoNameWorkByKey(string $createDateTime, string $eigyoushoName): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力営業所名]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力営業所名].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力営業所名].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力営業所名].[入力営業所名] = :eigyoushoName
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('eigyoushoName', $eigyoushoName);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力営業所名]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力営業所名].[作成日時]
     * @param string $eigyoushoName  [WS_電子帳簿_検索条件_入力営業所名].[入力営業所名]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertEigyoushoNameWorkByCriteria(string $createDateTime, string $eigyoushoName): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力営業所名]
([作成日時]
,[AspitID]
,[入力営業所名]
)
 VALUES
(:createDateTime
,:aspitID
,:eigyoushoName
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('eigyoushoName', $eigyoushoName);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力科目コード]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力科目コード].[作成日時]
     * @param string $kamokuCode     [WS_電子帳簿_検索条件_入力科目コード].[入力科目CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteKamokuCodeWorkByKey(string $createDateTime, string $kamokuCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力科目コード]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力科目コード].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力科目コード].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力科目コード].[入力科目CD] = :kamokuCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kamokuCode', $kamokuCode);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力科目コード]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力科目コード].[作成日時]
     * @param string $kamokuCode     [WS_電子帳簿_検索条件_入力科目コード].[入力科目CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKamokuCodeWorkByCriteria(string $createDateTime, string $kamokuCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力科目コード]
([作成日時]
,[AspitID]
,[入力科目CD]
)
 VALUES
(:createDateTime
,:aspitID
,:kamokuCode
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('kamokuCode', $kamokuCode);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力科目名]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力科目名].[作成日時]
     * @param string $kamokuName     [WS_電子帳簿_検索条件_入力科目名].[入力科目名]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteKamokuNameWorkByKey(string $createDateTime, string $kamokuName): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力科目名]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力科目名].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力科目名].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力科目名].[入力科目名] = :kamokuName
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('kamokuName', $kamokuName);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力科目名]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力科目名].[作成日時]
     * @param string $kamokuName     [WS_電子帳簿_検索条件_入力科目名].[入力科目名]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKamokuNameWorkByCriteria(string $createDateTime, string $kamokuName): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力科目名]
([作成日時]
,[AspitID]
,[入力科目名]
)
 VALUES
(:createDateTime
,:aspitID
,:kamokuName
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('kamokuName', $kamokuName);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力伝票番号]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力伝票番号].[作成日時]
     * @param string $voucherNumber  [WS_電子帳簿_検索条件_入力伝票番号].[入力伝票番号]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteVoucherNumberWorkByKey(string $createDateTime, string $voucherNumber): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力伝票番号]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力伝票番号].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力伝票番号].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力伝票番号].[入力伝票番号] = :voucherNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('voucherNumber', $voucherNumber);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力伝票番号]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力伝票番号].[作成日時]
     * @param string $voucherNumber  [WS_電子帳簿_検索条件_入力伝票番号].[入力伝票番号]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertVoucherNumberWorkByCriteria(string $createDateTime, string $voucherNumber): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力伝票番号]
([作成日時]
,[AspitID]
,[入力伝票番号]
)
 VALUES
(:createDateTime
,:aspitID
,:voucherNumber
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('voucherNumber', $voucherNumber);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力備考]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力備考].[作成日時]
     * @param string $remarks        [WS_電子帳簿_検索条件_入力備考].[入力備考]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteRemarksWorkByKey(string $createDateTime, string $remarks): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力備考]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力備考].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力備考].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力備考].[入力備考] = :remarks
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('remarks', $remarks);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力備考]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力備考].[作成日時]
     * @param string $remarks        [WS_電子帳簿_検索条件_入力備考].[入力備考]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertRemarksWorkByCriteria(string $createDateTime, string $remarks): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力備考]
([作成日時]
,[AspitID]
,[入力備考]
)
 VALUES
(:createDateTime
,:aspitID
,:remarks
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('remarks', $remarks);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力企業食材コード]レコード削除処理。
     *
     * @param string $createDateTime    [WS_電子帳簿_検索条件_入力企業食材コード].[作成日時]
     * @param string $kigyoShokuzaiCode [WS_電子帳簿_検索条件_入力企業食材コード].[入力企業食材CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteKigyoShokuzaiCodeWorkByKey(string $createDateTime, string $kigyoShokuzaiCode): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力企業食材コード]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力企業食材コード].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力企業食材コード].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力企業食材コード].[入力企業食材CD] = :kigyoShokuzaiCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力企業食材コード]レコード登録処理
     *
     * @param string $createDateTime    [WS_電子帳簿_検索条件_入力企業食材コード].[作成日時]
     * @param string $kigyoShokuzaiCode [WS_電子帳簿_検索条件_入力企業食材コード].[入力企業食材CD]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKigyoShokuzaiCodeWorkByCriteria(string $createDateTime, string $kigyoShokuzaiCode): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力企業食材コード]
([作成日時]
,[AspitID]
,[入力企業食材CD]
)
 VALUES
(:createDateTime
,:aspitID
,:kigyoShokuzaiCode
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('kigyoShokuzaiCode', $kigyoShokuzaiCode);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力企業食材名]レコード削除処理。
     *
     * @param string $createDateTime    [WS_電子帳簿_検索条件_入力企業食材名].[作成日時]
     * @param string $kigyoShokuzaiName [WS_電子帳簿_検索条件_入力企業食材名].[入力企業食材名]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteKigyoShokuzaiNameWorkByKey(string $createDateTime, string $kigyoShokuzaiName): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力企業食材名]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力企業食材名].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力企業食材名].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力企業食材名].[入力企業食材名] = :kigyoShokuzaiName
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('kigyoShokuzaiName', $kigyoShokuzaiName);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力企業食材名]レコード登録処理
     *
     * @param string $createDateTime    [WS_電子帳簿_検索条件_入力企業食材名].[作成日時]
     * @param string $kigyoShokuzaiName [WS_電子帳簿_検索条件_入力企業食材名].[入力企業食材名]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertKigyoShokuzaiNameWorkByCriteria(string $createDateTime, string $kigyoShokuzaiName): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力企業食材名]
([作成日時]
,[AspitID]
,[入力企業食材名]
)
 VALUES
(:createDateTime
,:aspitID
,:kigyoShokuzaiName
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('kigyoShokuzaiName', $kigyoShokuzaiName);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力摘要文言]レコード削除処理。
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力摘要文言].[作成日時]
     * @param string $summary        [WS_電子帳簿_検索条件_入力摘要文言].[入力摘要文言]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function deleteSummaryWorkByKey(string $createDateTime, string $summary): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[WS_電子帳簿_検索条件_入力摘要文言]
 WHERE [dbo].[WS_電子帳簿_検索条件_入力摘要文言].[作成日時] = :createDateTime
 AND [dbo].[WS_電子帳簿_検索条件_入力摘要文言].[AspitID] = :aspitID
 AND [dbo].[WS_電子帳簿_検索条件_入力摘要文言].[入力摘要文言] = :summary
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('summary', $summary);
        //DELETE実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [WS_電子帳簿_検索条件_入力摘要文言]レコード登録処理
     *
     * @param string $createDateTime [WS_電子帳簿_検索条件_入力摘要文言].[作成日時]
     * @param string $summary        [WS_電子帳簿_検索条件_入力摘要文言].[入力摘要文言]
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertSummaryWorkByCriteria(string $createDateTime, string $summary): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_電子帳簿_検索条件_入力摘要文言]
([作成日時]
,[AspitID]
,[入力摘要文言]
)
 VALUES
(:createDateTime
,:aspitID
,:summary
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('summary', $summary);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [L_電子帳簿検索実行履歴ログ]レコード登録処理
     *
     * @param string $createDateTime [L_電子帳簿検索実行履歴ログ].[作成日時]
     * @param string $execKubun      [L_電子帳簿検索実行履歴ログ].[実行区分]
     * @param array  $criteria       検索条件
     * @return string                処理ID
     * @throws AspitException DBエラー発生時
     */
    private function insertSearchLogMain(string $createDateTime, string $execKubun, array $criteria): string
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_電子帳簿検索実行履歴ログ]
([作成日時]
,[AspitID]
,[実行ユーザID]
,[ComType]
,[WkComType]
,[WkComCD]
,[WkBrcCD]
,[処理ステータス]
,[処理ステータス名]
,[帳票タイプ]
,[実行区分]
,[電子帳簿開始年月]
,[テーブル区分]
)
 VALUES
(:createDateTime
,:aspitID
,:userID
,:comType
,:wkComType
,:wkComCD
,:wkBrcCD
,0
,'処理開始'
,:reportType
,:execKubun
,:startYM
,:tableKubun
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindStrValue('userID', $aspitSession->logonUserId());
        $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        $stmt->bindIntValue('wkComType', $aspitSession->workUserType());
        $stmt->bindIntValue('wkComCD', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCD', $aspitSession->workBrcCode());
        $stmt->bindIntValue('reportType', $criteria['dummyTabPage']);
        $stmt->bindIntValue('execKubun', $execKubun);
        $stmt->bindStrValue('startYM', $criteria['useReportStartYM']);
        $stmt->bindIntValue('tableKubun', $criteria['tableKubun']);

        //INSERT実行＆処理ID取得
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $batchId = $this->conn->lastInsertId();
            return $batchId;
        } else {
            throw new AspitUnexpectedException();
        }
    }

    /**
     * [L_電子帳簿検索実行履歴ログ_検索条件]レコード登録処理
     *
     * @param string $shoriID         処理ID
     * @param string $searchCondName  検索条件名
     * @param string $searchCondValue 検索条件値
     * @return int
     * @throws AspitException DBエラー発生時
     */
    private function insertSearchLogDetail(string $shoriID, string $searchCondName, string $searchCondValue): int
    {
        //SQL構築(表示順の最大値を取得)
        $sql = <<<SQL
SELECT
 MAX([表示順]) AS 最大表示順
 FROM [L_電子帳簿検索実行履歴ログ_検索条件] WITH(NOLOCK)
 WHERE [処理ID] = :shoriID
 GROUP BY [処理ID]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriID', $shoriID);

        try {
            $maxDisplayOrder = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            //該当処理IDに対して初回登録時は必ず0件になる
            $maxDisplayOrder = 0;
        }
        $maxDisplayOrder += 1;
        $stmt = NULL;

        //SQL構築(登録用)
        $sql = <<<SQL
INSERT INTO [L_電子帳簿検索実行履歴ログ_検索条件]
([処理ID]
,[表示順]
,[検索条件名]
,[検索条件値]
)
 VALUES
(:shoriID
,:displayOrder
,:searchCondName
,:searchCondValue
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriID', $shoriID);
        $stmt->bindIntValue('displayOrder', $maxDisplayOrder);
        $stmt->bindStrValue('searchCondName', $searchCondName);
        $stmt->bindStrValue('searchCondValue', $searchCondValue);

        //INSERT実行
        $rowCount = $stmt->executeSql();
        $stmt = NULL;
        return $rowCount;
    }

    /**
     * [M_企業修正]レコード取得処理。
     *
     * @param string $kigyoCode [M_企業修正].[企業CD]
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectReportUseInfo(string $kigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [電子帳簿利用帳票]
,[電子帳簿利用開始年月]
 FROM [M_企業修正] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [電子帳簿利用帳票] <> 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        try {
            $kigyoInfo = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //該当レコードなしの場合は空の配列を返す(呼出元で判断する)
            $kigyoInfo = array();
        }
        return $kigyoInfo;
    }

    /**
     * [M_企業]レコード取得処理。
     *
     * @param string $kigyoCode [M_企業修正].[企業CD]
     * @return string        締日
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectShimeDay(string $kigyoCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [締日]
 FROM [M_企業] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        return $stmt->selectFirstData();
    }

    /**
     * [L_電子帳簿検索実行履歴ログ]レコード取得処理。
     *
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectSearchLog(): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理ID]
,[帳票タイプ]
,[実行区分]
,[作成日時]
,[実行ユーザID]
,[処理ステータス名]
,[処理ステータス]
,[ファイル名]
,[保存先ファイルパス]
 FROM [L_電子帳簿検索実行履歴ログ] WITH(NOLOCK)
WHERE [作成日時] >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -1, GETDATE()), 120),'-','/')
 AND [実行区分] <> 1
 AND [ComType] = :comType
 AND [WkComCD] = :wkComCD
 AND [WkBrcCD] = :wkBrcCD
 ORDER BY [作成日時] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        $stmt->bindIntValue('wkComCD', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCD', $aspitSession->workBrcCode());
        return $stmt->selectArrayData();
    }

    /**
     * [L_電子帳簿検索実行履歴ログ_検索条件]レコード取得処理。
     *
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectSearchCondition(): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 [処理ID]
,[表示順]
,[検索条件名]
,[検索条件値]
 FROM [L_電子帳簿検索実行履歴ログ_検索条件] WITH(NOLOCK)
 WHERE EXISTS
       (SELECT * FROM  [L_電子帳簿検索実行履歴ログ] WITH(NOLOCK)
        WHERE [処理ID] = [L_電子帳簿検索実行履歴ログ_検索条件].[処理ID]
         AND [作成日時] >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -1, GETDATE()), 120),'-','/')
         AND [実行区分] <> 1
         AND [ComType] = :comType
         AND [WkComCD] = :wkComCD
         AND [WkBrcCD] = :wkBrcCD
       )
ORDER BY [処理ID] DESC, [表示順]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comType', $aspitSession->logonUserType());
        $stmt->bindIntValue('wkComCD', $aspitSession->workComCode());
        $stmt->bindIntValue('wkBrcCD', $aspitSession->workBrcCode());
        return $stmt->selectArrayData();
    }

    /**
     * [L_電子帳簿検索実行履歴ログ]レコード取得処理。
     *
     * @param string $shoriID [L_電子帳簿検索実行履歴ログ].[処理ID]
     * @return string          処理ステータス
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectShoriStatus(string $shoriID): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[処理ステータス]
 FROM [L_電子帳簿検索実行履歴ログ] WITH(NOLOCK)
 WHERE [処理ID] = :shoriID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriID', $shoriID);
        return $stmt->selectFirstData();
    }

    /**
     * [L_電子帳簿検索実行履歴ログ]レコード取得処理。
     *
     * @param string $createDate [L_電子帳簿検索実行履歴ログ].[作成日時]
     * @return string          テーブル区分(1:SVS_電子帳簿, 2:SVS_電子帳簿k)
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectTableKubun(string $createDate): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[テーブル区分]
 FROM [L_電子帳簿検索実行履歴ログ] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
 AND [AspitID] = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        return $stmt->selectFirstData();
    }

    /**
     * M_企業仕入先.消費税計算方法切替月度がM_ｺﾝﾄﾛｰﾙ.軽減税率開始日の年月以外の仕入先が存在するかどうかの判定
     *
     * @return bool true:存在 , false:非存在
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistFlgCalcGetsudoChangedShiiresaki(): bool
    {
        $this->logger->debug('Tjf040Dao->selectExistFlgCalcGetsudoChangedShiiresaki：M_企業仕入先.消費税計算方法切替月度の取得・判定');
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_企業仕入先] WITH(NOLOCK)
INNER JOIN [M_ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
ON ID = 1
WHERE [企業CD] = :kigyoCode
AND [消費税計算方法切替月度] <> LEFT(M_ｺﾝﾄﾛｰﾙ.[軽減税率開始日],7)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        return $stmt->selectExistData();
    }

    /**
     * [SVS_電子帳簿]レコード取得処理。総ページ数を取得。
     * ※対象期間が全て軽減税率開始月度よりも前の場合に使用
     *
     * @param string $createDate [SVS_電子帳簿].[作成日時]
     * @return string          総ページ番号
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectTotalPageNumber_old(string $createDate): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [総ページ番号]
 FROM [SVS_電子帳簿] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
 AND AspitID = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        return $stmt->selectFirstData();
    }

    /**
     * [SVS_電子帳簿k]レコード取得処理。総ページ数を取得。
     *
     * @param string $createDate [SVS_電子帳簿k].[作成日時]
     * @return string          総ページ番号
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectTotalPageNumber_reducedTaxRateStart(string $createDate): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 [総ページ番号]
 FROM [SVS_電子帳簿k] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
 AND AspitID = :aspitID
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        return $stmt->selectFirstData();
    }

    /**
     * [SVS_電子帳簿]レコード取得処理。改ページリスト生成のためのデータ取得。
     * ※対象期間が全て軽減税率開始月度よりも前の場合に使用
     *
     * @param string $newPageMethod 改ページ単位(1:仕入先単位, 2:店舗単位, 3:部門単位, 4:営業所単位)
     * @param string $createDate    [SVS_電子帳簿].[作成日時]
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectNewPageUnit_old(string $newPageMethod, string $createDate): array
    {
        $sql = "";
        //SQL構築
        switch ($newPageMethod) {
            case "1":
                //仕入先単位
                $sql = <<<SQL
SELECT DISTINCT
 [ページ番号]
,[ヘッダ_仕入先名称] AS 改ページ単位
 FROM [SVS_電子帳簿] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
 AND AspitID = :aspitID
ORDER BY [ページ番号]
SQL;
                break;
            case "2":
                //店舗単位
                $sql = <<<SQL
SELECT DISTINCT
 [ページ番号]
,[ヘッダ_仕入先名称] + '（' + [ヘッダ_店舗名称] + '）' AS 改ページ単位
 FROM [SVS_電子帳簿] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
 AND AspitID = :aspitID
ORDER BY [ページ番号]
SQL;
                break;
            case "3":
                //部門単位
                $sql = <<<SQL
SELECT DISTINCT
 [ページ番号]
,[ヘッダ_仕入先名称] + '（' + [ヘッダ_店舗名称] + ' [' + [ヘッダ_部門名称] + ']）'  AS 改ページ単位
 FROM [SVS_電子帳簿] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
 AND AspitID = :aspitID
ORDER BY [ページ番号]
SQL;
                break;
            case "4":
                //営業所単位
                $sql = <<<SQL
SELECT DISTINCT
 [ページ番号]
,[ヘッダ_仕入先名称] + '（' + [ヘッダ_営業所名称] + '）' AS 改ページ単位
 FROM [SVS_電子帳簿] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
 AND AspitID = :aspitID
ORDER BY [ページ番号]
SQL;
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        return $stmt->selectKeyValueData();
    }

    /**
     * [SVS_電子帳簿k]レコード取得処理。改ページリスト生成のためのデータ取得。
     *
     * @param string $newPageMethod 改ページ単位(1:仕入先単位, 2:店舗単位, 3:部門単位, 4:営業所単位)
     * @param string $createDate    [SVS_電子帳簿k].[作成日時]
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectNewPageUnit_reducedTaxRateStart(string $newPageMethod, string $createDate): array
    {
        $sql = "";
        //SQL構築
        switch ($newPageMethod) {
            case "1":
                //仕入先単位
                $sql = <<<SQL
SELECT DISTINCT
 [ページ番号]
,[ヘッダ_仕入先名称] AS 改ページ単位
 FROM [SVS_電子帳簿k] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
 AND AspitID = :aspitID
ORDER BY [ページ番号]
SQL;
                break;
            case "2":
                //店舗単位
                $sql = <<<SQL
SELECT DISTINCT
 [ページ番号]
,[ヘッダ_仕入先名称] + '（' + [ヘッダ_店舗名称] + '）' AS 改ページ単位
 FROM [SVS_電子帳簿k] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
 AND AspitID = :aspitID
ORDER BY [ページ番号]
SQL;
                break;
            case "3":
                //部門単位
                $sql = <<<SQL
SELECT DISTINCT
 [ページ番号]
,[ヘッダ_仕入先名称] + '（' + [ヘッダ_店舗名称] + ' [' + [ヘッダ_部門名称] + ']）'  AS 改ページ単位
 FROM [SVS_電子帳簿k] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
 AND AspitID = :aspitID
ORDER BY [ページ番号]
SQL;
                break;
            case "4":
                //営業所単位
                $sql = <<<SQL
SELECT DISTINCT
 [ページ番号]
,[ヘッダ_仕入先名称] + '（' + [ヘッダ_営業所名称] + '）' AS 改ページ単位
 FROM [SVS_電子帳簿k] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
 AND AspitID = :aspitID
ORDER BY [ページ番号]
SQL;
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        return $stmt->selectKeyValueData();
    }

    /**
     * [SVS_電子帳簿]レコード取得処理。検索結果表示のためのデータ取得。
     * ※対象期間が全て軽減税率開始月度よりも前の場合に使用
     *
     * @param string $meisaiOutputContentsMethod 明細出力内容(1:店舗合計, 2:部門合計, 8:  営業所合計, 3:科目合計, 4:伝票合計(店舗部門順), 5:伝票明細(店舗部門順), 9:伝票合計(仕入先営業所順), 10:伝票明細(仕入先営業所順))
     * @param string $matchCondition             条件に一致する明細のみ出力
     * @param string $createDate                 [SVS_電子帳簿].[作成日時]
     * @param string $pageNumber                 [SVS_電子帳簿].[ページ番号]
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectSearchResult_old(string $meisaiOutputContentsMethod, string $matchCondition, string $createDate, string $pageNumber): array
    {
        $sql = "";
        //SQL構築
        switch ($meisaiOutputContentsMethod) {
            case "1":
            case "2":
            case "3":
            case "8":
                //店舗、部門、営業所、科目合計
                $sql = <<<SQL
SELECT [明細区分],
       [明細表示左],
	   [明細表示CD],
	   [明細表示名称],
	   [明細表示右],
	   [伝票金額],
	   [伝票消費税額],
	   [伝票合計金額],
	   [ページ番号],
	   [総ページ番号],
	   [仕入先CD]
  FROM [SVS_電子帳簿] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [AspitID] = :aspitID
   AND [ページ番号] = :pageNumber
 ORDER BY [ページ行番号]
SQL;
                break;
            case "4":
            case "9":
                //伝票合計(店舗部門順)、伝票合計(仕入先営業所順)
                $sql = <<<SQL
SELECT [明細区分],
       [明細表示左],
       [明細表示CD],
       [明細表示名称],
       [明細表示右],
       [精算仕入日],
       [企業伝票番号],
       [伝票区分名],
       [伝票金額],
       [伝票消費税額],
       [伝票合計金額],
       [ページ番号],
       [総ページ番号]
  FROM [SVS_電子帳簿] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [AspitID] = :aspitID
   AND [ページ番号] = :pageNumber
 ORDER BY [ページ行番号]
SQL;
                break;
            case "5":
            case "10":
                if ($matchCondition === "0") {
                    //伝票明細(店舗部門順)、伝票明細(仕入先営業所順)（チェック無）
                    $sql = <<<SQL
SELECT [明細区分],
       [明細表示左],
       [明細表示CD],
       [明細表示名称],
       [明細表示右],
       [精算仕入日],
       [企業伝票番号],
       [伝票区分名],
       [企業食材CD],
       [企業食材名称],
       [仕入数量],
       [単価単位名],
       [仕入単価],
       [伝票金額],
       [伝票金額],
       [伝票消費税額],
       [伝票合計金額],
       [ページ番号],
       [総ページ番号]
  FROM [SVS_電子帳簿] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [AspitID] = :aspitID
   AND [ページ番号] = :pageNumber
 ORDER BY [ページ行番号]
SQL;
                } else {
                    //伝票明細(店舗部門順)、伝票明細(仕入先営業所順)（チェック有）
                    $sql = <<<SQL
SELECT [明細区分],
       [明細表示左],
       [明細表示CD],
       [明細表示名称],
       [明細表示右],
       [精算仕入日],
       [企業伝票番号],
       [伝票区分名],
       [企業食材CD],
       [企業食材名称],
       [仕入数量],
       [単価単位名],
       [仕入単価],
       [伝票金額],
       [ページ番号],
       [総ページ番号]
  FROM [SVS_電子帳簿] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [AspitID] = :aspitID
   AND [ページ番号] = :pageNumber
 ORDER BY [ページ行番号]
SQL;
                }
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('pageNumber', $pageNumber);
        return $stmt->selectArrayData();
    }

    /**
     * [SVS_電子帳簿k]レコード取得処理。検索結果表示のためのデータ取得。
     *
     * @param string $meisaiOutputContentsMethod 明細出力内容(1:店舗合計, 2:部門合計, 8:  営業所合計, 3:科目合計, 4:伝票合計(店舗部門順), 5:伝票明細(店舗部門順), 9:伝票合計(仕入先営業所順), 10:伝票明細(仕入先営業所順))
     * @param string $matchCondition             条件に一致する明細のみ出力
     * @param string $createDate                 [SVS_電子帳簿k].[作成日時]
     * @param string $pageNumber                 [SVS_電子帳簿k].[ページ番号]
     * @return array
     * @throws AspitException DBエラー発生時および、他ユーザ更新時
     */
    public function selectSearchResult_reducedTaxRateStart(string $meisaiOutputContentsMethod, string $matchCondition, string $createDate, string $pageNumber): array
    {
        $sql = "";
        //SQL構築
        switch ($meisaiOutputContentsMethod) {
            case "1":
            case "2":
            case "3":
            case "8":
                //店舗、部門、営業所、科目合計
                $sql = <<<SQL
SELECT [明細区分],
       [税率別対象金額表示区分],
       [明細表示左],
	   [明細表示CD],
	   [明細表示名称],
	   [明細表示右],
       CASE [消費税計算方法区分] WHEN (2) THEN [税込単価] ELSE [税抜単価] END AS 単価,
       [単価ラベル],
       CASE [消費税計算方法区分] WHEN (2) THEN [伝票合計金額] ELSE [税抜仕入金額] END AS 仕入金額,
       CASE [消費税計算方法区分] WHEN (2) THEN '税込仕入金額' ELSE '税抜仕入金額' END AS 仕入金額ラベル,
       [税抜仕入金額],
       [消費税額],
	   [伝票合計金額],
	   [消費税率],
	   [ページ番号],
	   [総ページ番号],
	   [仕入先CD]
  FROM [SVS_電子帳簿k] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [AspitID] = :aspitID
   AND [ページ番号] = :pageNumber
 ORDER BY [ページ行番号]
SQL;
                break;
            case "4":
            case "9":
                //伝票合計(店舗部門順)、伝票合計(仕入先営業所順)
                $sql = <<<SQL
SELECT [明細区分],
       [税率別対象金額表示区分],
       [明細表示左],
       [明細表示CD],
       [明細表示名称],
       [明細表示右],
       [精算仕入日],
       [企業伝票番号],
       [伝票区分名],
       CASE [消費税計算方法区分] WHEN (2) THEN [税込単価] ELSE [税抜単価] END AS 単価,
       [単価ラベル],
       CASE [消費税計算方法区分] WHEN (2) THEN [伝票合計金額] ELSE [税抜仕入金額] END AS 仕入金額,
       CASE [消費税計算方法区分] WHEN (2) THEN '税込仕入金額' ELSE '税抜仕入金額' END AS 仕入金額ラベル,
       [税抜仕入金額],
       [消費税額],
       [伝票合計金額],
       [消費税率],
       [ページ番号],
       [総ページ番号]
  FROM [SVS_電子帳簿k] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [AspitID] = :aspitID
   AND [ページ番号] = :pageNumber
 ORDER BY [ページ行番号]
SQL;
                break;
            case "5":
            case "10":
                if ($matchCondition === "0") {
                    //伝票明細(店舗部門順)、伝票明細(仕入先営業所順)（チェック無）
                    $sql = <<<SQL
SELECT [明細区分],
       [税率別対象金額表示区分],
       [明細表示左],
       [明細表示CD],
       [明細表示名称],
       [明細表示右],
       [精算仕入日],
       [企業伝票番号],
       [伝票区分名],
       [企業食材CD],
       [企業食材名称],
       [仕入数量],
       [単価単位名],
       CASE [消費税計算方法区分] WHEN (2) THEN [税込単価] ELSE [税抜単価] END AS 単価,
       [単価ラベル],
       CASE [消費税計算方法区分] WHEN (2) THEN [伝票合計金額] ELSE [税抜仕入金額] END AS 仕入金額,
       CASE [消費税計算方法区分] WHEN (2) THEN '税込仕入金額' ELSE '税抜仕入金額' END AS 仕入金額ラベル,
       [税抜仕入金額],
       [消費税額],
       [伝票合計金額],
       [消費税率],
       [ページ番号],
       [総ページ番号]
  FROM [SVS_電子帳簿k] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [AspitID] = :aspitID
   AND [ページ番号] = :pageNumber
   AND (明細区分 <> 9 OR 行番号 <> 0)
 ORDER BY [ページ行番号]
SQL;
                } else {
                    //伝票明細(店舗部門順)、伝票明細(仕入先営業所順)（チェック有）
                    $sql = <<<SQL
SELECT [明細区分],
       [税率別対象金額表示区分],
       [明細表示左],
       [明細表示CD],
       [明細表示名称],
       [明細表示右],
       [精算仕入日],
       [企業伝票番号],
       [伝票区分名],
       [企業食材CD],
       [企業食材名称],
       [仕入数量],
       [単価単位名],
       CASE [消費税計算方法区分] WHEN (2) THEN [税込単価] ELSE [税抜単価] END AS 単価,
       [単価ラベル],
       CASE [消費税計算方法区分] WHEN (2) THEN [伝票合計金額] ELSE [税抜仕入金額] END AS 仕入金額,
       CASE [消費税計算方法区分] WHEN (2) THEN '税込仕入金額' ELSE '税抜仕入金額' END AS 仕入金額ラベル,
       [税抜仕入金額],
       [消費税額],
       [消費税率],
       [ページ番号],
       [総ページ番号]
  FROM [SVS_電子帳簿k] WITH(NOLOCK)
 WHERE [作成日時] = :createDate
   AND [AspitID] = :aspitID
   AND [ページ番号] = :pageNumber
   AND (明細区分 <> 9 OR 行番号 <> 0)
 ORDER BY [ページ行番号]
SQL;
                }
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDate', $createDate);
        $stmt->bindStrValue('aspitID', $this->getAspitID());
        $stmt->bindIntValue('pageNumber', $pageNumber);
        return $stmt->selectArrayData();
    }

    //トレイトの追加
    use GetsudoTrait;
}
