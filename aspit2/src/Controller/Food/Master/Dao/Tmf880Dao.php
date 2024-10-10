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
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxEigyoshoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Master\Item\Tmf880Define;
use App\Controller\Food\Master\Tmf880Controller;


/**
 * 「配送・締時間設定(臨時)」画面のDAOクラス。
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

    //region loadMeisaiでの利用を想定したメソッド

    /**
     * 検索結果件数取得処理。
     *
     * - 設定対象選択画面に表示する営業所・企業・店舗の件数を取得する
     * - 設定件数(M_仕入先ｶﾚﾝﾀﾞ、M_発注締時間)が最大表示件数を超えた場合、超過エラーとする
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return int 検索結果件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitRecordLimitOverException 最大表示件数超過時
     */
    public function selectMeisaiCount(array $criteria): int
    {
        //設定対象のレコードを取得する
        $data = $this->selectSelectionData($criteria);

        //設定件数が最大表示件数を超える場合、エラー
        $count = array_reduce($data, function ($carry, $item) {
            return $carry + $item['営業所設定件数'] + $item['企業設定件数'] + $item['店舗設定件数'];
        }, 0);
        if ($count > Tmf880Controller::MEISAI_MAX_COUNT) {
            throw new AspitRecordLimitOverException(Tmf880Controller::MEISAI_MAX_COUNT);
        }
        //件数を返却
        return count($data);
    }

    //endregion

    //region loadLayerSingleでの利用を想定したメソッド

    /**
     * 選択明細に紐づく更新対象レコード取得処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSingleData(array $criteria): array
    {
        if (!$this->notEmpty($criteria['checkRow'])) {
            //想定外エラー：画面から渡されてない
            throw new AspitDatabaseUnexpectedException();
        }
        $rowKey = $criteria['checkRow'][0];
        //更新・削除処理時のキー情報として引き継ぐ
        $data['rowKey'] = $rowKey;
        //キー配列取得
        $keyData = $this->getSplitKeyByRowKey($rowKey);
        $operation = $keyData['operation'];
        $shiiresakiCode = $keyData['shiiresakiCode'];
        $masterEigyoshoCode = $keyData['masterEigyoshoCode'];
        $linkedEigyoshoCode = $keyData['linkedEigyoshoCode'];
        $kigyoCode = $keyData['kigyoCode'];
        $tenpoCode = $keyData['tenpoCode'];
        $haisouPatternCode = $keyData['haisouPatternCode'];
        $targetDate = $keyData['targetDate'];

        //取得項目の取得
        //・営業所名
        if ($masterEigyoshoCode > 0) {
            try {
                $sql = "SELECT [営業所略称] FROM [M_仕入先営業所] WITH(NOLOCK) WHERE [仕入先CD] = :shiiresakiCode AND [営業所CD] = :eigyoshoCode";
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
                $stmt->bindIntValue('eigyoshoCode', $masterEigyoshoCode);
                //単一項目取得
                $eigyoshoName = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //通常あり得ない
                $eigyoshoName = '';
            }
        } else {
            $eigyoshoName = '全営業所';
        }

        //・企業名
        $kigyoName = '';
        if ($kigyoCode > 0) {
            try {
                $sql = "SELECT [企業略称] FROM [M_企業] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode";
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $kigyoCode);
                //単一項目取得
                $kigyoName = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //初期値を採用
            }
        }

        //・店舗名
        $tenpoName = '';
        if ($tenpoCode > 0) {
            try {
                $sql = "SELECT [店舗名称] FROM [M_店舗] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode";
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $kigyoCode);
                $stmt->bindIntValue('tenpoCode', $tenpoCode);
                //単一項目取得
                $tenpoName = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //初期値を採用
            }
        }

        //・配送パターン名
        switch ($haisouPatternCode) {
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
                    $stmt->bindIntValue('kigyoCode', $kigyoCode);
                    $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
                    $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
                    //単一項目取得
                    $haisouPatternName = $stmt->selectFirstData();
                } catch (AspitNoRecordException $e) {
                    //通常あり得ない
                    $haisouPatternName = '';
                }
                break;
        }
        $data['配送パターン名'] = $haisouPatternName;

        //・処理対象
        //営業所 + 企業 + 店舗
        if ($masterEigyoshoCode > 0) {
            $targetName = "{$masterEigyoshoCode}：$eigyoshoName";
        } else {
            //全営業所の場合、コード表示なし
            $targetName = $eigyoshoName;
        }
        if ($kigyoCode > 0) {
            $targetName .= "　{$kigyoCode}：$kigyoName";
        }
        if ($tenpoCode > 0) {
            $targetName .= "　{$tenpoCode}：$tenpoName";
        }
        $data['処理対象'] = $targetName;

        //・設定操作
        $data['設定操作'] = $operation;

        //・対象日付
        $data['対象日付'] = $targetDate;

        //・休日期間、リードタイム、締時間の取得
        switch ($operation) {
            case Tmf880Define::OPERATION_HOLIDAY:
                $data['休日期間'] = $this->selectSingleData_holiday($shiiresakiCode, $linkedEigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                $data['リードタイム'] = '0';
                $data['締時間'] = '';
                break;
            case Tmf880Define::OPERATION_HAISOU:
                [$leadTime, $shimeTime] = $this->selectSingleData_haisou($shiiresakiCode, $linkedEigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                $data['休日期間'] = '1';
                $data['リードタイム'] = $leadTime;
                $data['締時間'] = $shimeTime;
                break;
            case Tmf880Define::OPERATION_SHIME_TIME:
                $data['休日期間'] = '1';
                $data['リードタイム'] = '0';
                $data['締時間'] = $this->selectSingleData_shimeTime($shiiresakiCode, $linkedEigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                break;
            default:
                //想定外エラー
                throw new AspitDatabaseUnexpectedException();
        }

        //画面表示用データを返却
        return $data;
    }

    /**
     * 個別設定：休日情報取得処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param string $targetDate        対象日付
     * @return string 休日期間
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSingleData_holiday(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, string $targetDate): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*) AS 休日期間
 FROM
(SELECT
 [日付]
,ROW_NUMBER() OVER (ORDER BY [日付]) - 1 AS 行番号
 FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [営業所CD] = :eigyoshoCode
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [日付] >= :targetDate_1
 AND [休日区分] = 0
) AS TMP
WHERE DATEDIFF(DAY, :targetDate_2, TMP.[日付]) = TMP.[行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        $stmt->bindStrValue('targetDate_1', $targetDate);
        $stmt->bindStrValue('targetDate_2', $targetDate);
        //数値型単一項目取得
        try {
            $holiday = $stmt->selectCaluculateFirst();
            //最大日数に変換
            if ($holiday > Tmf880Controller::HOLIDAY_MAX_DAYS) {
                $holiday = Tmf880Controller::HOLIDAY_MAX_DAYS;
            }
        } catch (AspitNoRecordException $e) {
            //初期値
            $holiday = 1;
        }
        //休日期間
        return (string)$holiday;
    }

    /**
     * 個別設定：配送情報取得処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param string $targetDate        対象日付
     * @return array [リードタイム, 締時間]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSingleData_haisou(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, string $targetDate): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DATEDIFF(DAY, [発注日], [納品日])
 FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [営業所CD] = :eigyoshoCode
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [日付] = :targetDate
 AND [休日区分] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        //数値型単一項目取得
        try {
            $leadTime = $stmt->selectCaluculateFirst();
            //最大日数に変換
            if ($leadTime > Tmf880Controller::LEAD_TIME_MAX_DAYS) {
                $leadTime = Tmf880Controller::LEAD_TIME_MAX_DAYS;
            }
        } catch (AspitNoRecordException $e) {
            //初期値
            $leadTime = 0;
        }

        //SQL構築
        $sql = <<<SQL
SELECT [発注締時間]
 FROM [M_発注締時間] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [営業所CD] = :eigyoshoCode
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [発注曜日] = 0
 AND [当日納品区分] = 0
 AND EXISTS
(SELECT * FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [M_仕入先ｶﾚﾝﾀﾞ].[仕入先CD] = [M_発注締時間].[仕入先CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[営業所CD] = [M_発注締時間].[営業所CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[企業CD] = [M_発注締時間].[企業CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[店舗CD] = [M_発注締時間].[店舗CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] = [M_発注締時間].[配送ﾊﾟﾀｰﾝCD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[発注日] = [M_発注締時間].[発注日]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[日付] = :targetDate
 AND [M_仕入先ｶﾚﾝﾀﾞ].[休日区分] = 1
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        //単一項目取得
        try {
            $shimeTime = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //初期値
            $shimeTime = '';
        }

        //[休日期間(初期値), リードタイム, 締時間]
        return [(string)$leadTime, $shimeTime];
    }

    /**
     * 締時間取得処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param string $targetDate        対象日付
     * @return string 締時間
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSingleData_shimeTime(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, string $targetDate): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [発注締時間]
 FROM [M_発注締時間] WITH(NOLOCK)
 WHERE [仕入先CD] = :shiiresakiCode
 AND [営業所CD] = :eigyoshoCode
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [発注日] = :targetDate
 AND [発注曜日] = 0
 AND [当日納品区分] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        //単一項目取得
        try {
            $shimeTime = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //初期値
            $shimeTime = '';
        }
        //締時間
        return $shimeTime;
    }

    //endregion

    //region loadCalenderでの利用を想定したメソッド

    /**
     * カレンダー情報の取得処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCalender(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [Z_年月日].[年月日]
,CASE WHEN EXISTS
(SELECT * FROM [M_祝祭日] WITH(NOLOCK)
 WHERE [M_祝祭日].[年月日] = [Z_年月日].[年月日]
) THEN 1 ELSE DATEPART(WEEKDAY, [Z_年月日].[年月日]) END AS 曜日
,CASE WHEN EXISTS
(SELECT * FROM [M_仕入先ｶﾚﾝﾀﾞ] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = :shiiresakiCode_0
 AND SUB.[日付] = [Z_年月日].[年月日]
 AND SUB.[休日区分] = 1
 AND EXISTS
(SELECT * FROM (SELECT 0 AS プレフィックス, 0 AS 企業CD, 0 AS 店舗CD) AS 店舗サブクエリ
 WHERE SUB.[企業CD] IN (0, 店舗サブクエリ.[企業CD])
 AND SUB.[店舗CD] IN (0, 店舗サブクエリ.[店舗CD])
)
) THEN 1 ELSE 0 END AS 配送設定有無
,CASE WHEN EXISTS
(SELECT * FROM [M_仕入先ｶﾚﾝﾀﾞ] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = :shiiresakiCode_1
 AND SUB.[日付] = [Z_年月日].[年月日]
 AND SUB.[休日区分] = 0
 AND EXISTS
(SELECT * FROM (SELECT 1 AS プレフィックス, 0 AS 企業CD, 0 AS 店舗CD) AS 店舗サブクエリ
 WHERE SUB.[企業CD] IN (0, 店舗サブクエリ.[企業CD])
 AND SUB.[店舗CD] IN (0, 店舗サブクエリ.[店舗CD])
)
) THEN 1 ELSE 0 END AS 休日設定有無
,CASE WHEN EXISTS
(SELECT * FROM [M_発注締時間] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = :shiiresakiCode_2
 AND SUB.[発注日] = [Z_年月日].[年月日]
 AND SUB.[発注曜日] = 0
 AND SUB.[当日納品区分] = 0
 AND EXISTS
(SELECT * FROM (SELECT 2 AS プレフィックス, 0 AS 企業CD, 0 AS 店舗CD) AS 店舗サブクエリ
 WHERE SUB.[企業CD] IN (0, 店舗サブクエリ.[企業CD])
 AND SUB.[店舗CD] IN (0, 店舗サブクエリ.[店舗CD])
)
) THEN 1 ELSE 0 END AS 締時間設定有無
 FROM [Z_年月日] WITH(NOLOCK)
 WHERE [年月日] >= :targetDateFrom
 AND [年月日] <= :targetDateTo
 ORDER BY [年月日]
SQL;
        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
        $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);

        //---------------------------------------------------------
        // サブクエリ分のパラメータを用意する
        //---------------------------------------------------------
        for ($i = 0; $i < 3; $i++) {
            // 仕入先
            $parameter = ":shiiresakiCode_$i";
            $where = " SUB.[仕入先CD] = $parameter ";
            $parameterInfoList->addIntValue($parameter, $aspitSession->workComCode());

            //--------------------
            // 営業所名
            //--------------------
            if (!in_array(0, $criteria['eigyosho'])) {
                $partsList = [];
                for ($idx = 0; $idx < count($criteria['eigyosho']); $idx++) {
                    $parameter = ":eigyoshoCode_{$i}_" . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                    $parameterInfoList->addStrValue($parameter, $criteria['eigyosho'][$idx]);
                    $partsList[] = $parameter;
                }
                $where .= " AND SUB.[営業所CD] IN (" . implode(',', $partsList) . ') ';
            }

            //--------------------
            // 企業名
            //--------------------
            if ($criteria['kigyo'] > 0) {
                $parameter = ":kigyoCode_$i";
                $where .= " AND SUB.[企業CD] = $parameter ";
                $parameterInfoList->addIntValue($parameter, $criteria['kigyo']);
            }

            //--------------------
            // 店舗名
            //--------------------
            if (!in_array(0, $criteria['tenpo'])) {
                $partsList = [];
                for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                    $parameter = ":tenpoPkey_{$i}_" . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                    $parameterInfoList->addStrValue($parameter, $criteria['tenpo'][$idx]);
                    $partsList[] = $parameter;
                }
                $where .= " AND RIGHT('00000000' + CONVERT(VARCHAR, SUB.[企業CD]), 8) + RIGHT('0000' + CONVERT(VARCHAR, SUB.[店舗CD]), 4) IN (" . implode(',', $partsList) . ')';
            }

            //--------------------
            // 配送パターン名
            //--------------------
            if ($criteria['haisouPattern'] > '') {
                $parameter = ":haisouPattern_$i";
                $where .= " AND SUB.[配送ﾊﾟﾀｰﾝCD] = $parameter ";
                $parameterInfoList->addIntValue($parameter, $criteria['haisouPattern']);
            }

            //WHERE句を置換
            $sql = str_replace("SUB.[仕入先CD] = :shiiresakiCode_$i", $where, $sql);

            //店舗サブクエリの絞り込み
            $subQuery = $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], "prefix_$i", []);
            $sql = str_replace("SELECT $i AS プレフィックス, 0 AS 企業CD, 0 AS 店舗CD", $subQuery, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        for ($i = 0; $i < 3; $i++) {
            $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], "prefix_$i", $aspitSession->workComCode(), $aspitSession->workBrcCode());
        }
        //複数項目取得
        $data = $stmt->selectArrayData();

        //$dataの加工
        foreach ($data as &$row) {
            $targetDate = date_create_immutable($row['年月日']);
            if ($row === reset($data) || $targetDate->format('j') === '1') {
                //カレンダーの最初または月初の場合、月を表示
                $row['年月日表示'] = $targetDate->format('n/j');
            } else {
                $row['年月日表示'] = $targetDate->format('j');
            }
        }

        return $data;
    }

    //endregion

    //region loadSelectionでの利用を想定したメソッド

    /**
     * 設定対象選択情報の取得処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSelection(array $criteria): array
    {
        //設定対象のレコードを取得する
        $data = $this->selectSelectionData($criteria);

        //★グループ行出力の為、構造を組み替える。以下のような構造
        //[
        //  ['key'     => 設定対象キー(企業CD=0,店舗CD=0),
        //   'text'    => 営業所名,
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
        // ※店舗設定（tenpoList）について
        // ・店舗設定は、営業所CD=0でDBに登録されている。
        // ・画面上の"全営業所"は営業所CD=0であるため、M_仕入先営業所設定が存在する場合、M_仕入先営業所設定の営業所配下でも取得されてしまう。
        // ・それを回避するため、M_仕入先営業所設定が存在する場合は"全営業所"では取得せず、紐づく営業所配下で取得する。（"店舗表示有無"参照）
        return array_reduce($data, function ($carry, $item) use ($criteria) {
            //検索条件
            $haisouPattern = $criteria['haisouPattern'];
            $targetDateFrom = $criteria['targetDateFrom'];
            $targetDateTo = $criteria['targetDateTo'];
            //設定済み行は、明細画面から読み込まれたとき表示する
            $isGetRowData = $criteria['loadTypeFrom'] === Tmf880Define::LOAD_TYPE_MEISAI;

            $key0 = $item['仕入先CD'];
            $key1 = $item['営業所CD'];
            $key2 = $item['企業CD'];
            $key3 = $item['店舗CD'];
            if (!array_key_exists($key1, $carry)) {
                $carry[$key1] = [
                    'key'       => $this->getCombineKeyBySelectionKey($key0, $key1, '0', '0'),
                    'text'      => $item['営業所CD'] > 0 ? "{$item['営業所CD']}：{$item['営業所名']}" : $item['営業所名'],
                    'rowList'   => [],
                    'kigyoList' => [],
                ];
                if ($isGetRowData && $item['営業所設定件数']) {
                    $rowData = $this->selectRowDataInSelection($key0, $key1, '0', '0', $haisouPattern, $targetDateFrom, $targetDateTo);
                    foreach ($rowData as &$row) {
                        $row['key'] = $this->getCombineKeyByRowKey($row['設定区分'], $key0, $key1, '0', '0', $row['配送パターンCD'], $row['対象日付']);
                    }
                    $carry[$key1]['rowList'] = $rowData;
                }
            }
            if (!array_key_exists($key2, $carry[$key1]['kigyoList'])) {
                $carry[$key1]['kigyoList'][$key2] = [
                    'key'       => $this->getCombineKeyBySelectionKey($key0, $key1, $key2, '0'),
                    'text'      => "{$item['企業CD']}：{$item['企業名']}",
                    'rowList'   => [],
                    'tenpoList' => [],
                ];
                if ($isGetRowData && $item['企業設定件数']) {
                    $rowData = $this->selectRowDataInSelection($key0, $key1, $key2, '0', $haisouPattern, $targetDateFrom, $targetDateTo);
                    foreach ($rowData as &$row) {
                        $row['key'] = $this->getCombineKeyByRowKey($row['設定区分'], $key0, $key1, $key2, '0', $row['配送パターンCD'], $row['対象日付']);
                    }
                    $carry[$key1]['kigyoList'][$key2]['rowList'] = $rowData;
                }
            }
            if ($item['店舗表示有無'] && !array_key_exists($key3, $carry[$key1]['kigyoList'][$key2]['tenpoList'])) {
                $carry[$key1]['kigyoList'][$key2]['tenpoList'][$key3] = [
                    'key'     => $this->getCombineKeyBySelectionKey($key0, $key1, $key2, $key3),
                    'text'    => "{$item['店舗CD']}：{$item['店舗名']}",
                    'rowList' => [],
                ];
                if ($isGetRowData && $item['店舗設定件数']) {
                    $rowData = $this->selectRowDataInSelection($key0, '0', $key2, $key3, $haisouPattern, $targetDateFrom, $targetDateTo);
                    foreach ($rowData as &$row) {
                        $row['key'] = $this->getCombineKeyByRowKey($row['設定区分'], $key0, $key1, $key2, $key3, $row['配送パターンCD'], $row['対象日付']);
                    }
                    $carry[$key1]['kigyoList'][$key2]['tenpoList'][$key3]['rowList'] = $rowData;
                }
            }
            return $carry;
        }, []);
    }

    /**
     * 設定対象情報のレコード取得処理。
     *
     * @param array $criteria 検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSelectionData(array $criteria): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 TMP.[仕入先CD]
,TMP.[営業所CD]
,TMP.[企業CD]
,TMP.[店舗CD]
,CASE WHEN TMP.[営業所CD] > 0 THEN ISNULL([M_仕入先営業所].[営業所略称], '') ELSE '全営業所' END AS [営業所名]
,[M_企業].[企業略称] AS [企業名]
,[M_店舗].[店舗名称] AS [店舗名]
,TMP.[店舗表示有無]
,(SELECT COUNT(*) FROM [M_仕入先ｶﾚﾝﾀﾞ] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = TMP.[仕入先CD]
 AND SUB.[営業所CD] = TMP.[営業所CD]
 AND SUB.[企業CD] = 0
 AND SUB.[店舗CD] = 0
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_1
 AND SUB.[日付] >= 対象期間.[日付FROM]
 AND SUB.[日付] <= 対象期間.[日付TO]
) +
(SELECT COUNT(*) FROM [M_発注締時間] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = TMP.[仕入先CD]
 AND SUB.[営業所CD] = TMP.[営業所CD]
 AND SUB.[企業CD] = 0
 AND SUB.[店舗CD] = 0
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_2
 AND SUB.[発注日] >= 対象期間.[日付FROM]
 AND SUB.[発注日] <= 対象期間.[日付TO]
 AND SUB.[発注曜日] = 0
 AND SUB.[当日納品区分] = 0
 AND NOT EXISTS
(SELECT * FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [M_仕入先ｶﾚﾝﾀﾞ].[仕入先CD] = SUB.[仕入先CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[営業所CD] = SUB.[営業所CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[企業CD] = SUB.[企業CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[店舗CD] = SUB.[店舗CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] = SUB.[配送ﾊﾟﾀｰﾝCD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[発注日] = SUB.[発注日]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[休日区分] = 1
)
) AS [営業所設定件数]
,(SELECT COUNT(*) FROM [M_仕入先ｶﾚﾝﾀﾞ] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = TMP.[仕入先CD]
 AND SUB.[営業所CD] = TMP.[営業所CD]
 AND SUB.[企業CD] = TMP.[企業CD]
 AND SUB.[店舗CD] = 0
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_3
 AND SUB.[日付] >= 対象期間.[日付FROM]
 AND SUB.[日付] <= 対象期間.[日付TO]
) +
(SELECT COUNT(*) FROM [M_発注締時間] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = TMP.[仕入先CD]
 AND SUB.[営業所CD] = TMP.[営業所CD]
 AND SUB.[企業CD] = TMP.[企業CD]
 AND SUB.[店舗CD] = 0
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_4
 AND SUB.[発注日] >= 対象期間.[日付FROM]
 AND SUB.[発注日] <= 対象期間.[日付TO]
 AND SUB.[発注曜日] = 0
 AND SUB.[当日納品区分] = 0
 AND NOT EXISTS
(SELECT * FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [M_仕入先ｶﾚﾝﾀﾞ].[仕入先CD] = SUB.[仕入先CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[営業所CD] = SUB.[営業所CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[企業CD] = SUB.[企業CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[店舗CD] = SUB.[店舗CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] = SUB.[配送ﾊﾟﾀｰﾝCD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[発注日] = SUB.[発注日]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[休日区分] = 1
)
) AS [企業設定件数]
,CASE WHEN TMP.[店舗表示有無] = 0 THEN 0 ELSE
(SELECT COUNT(*) FROM [M_仕入先ｶﾚﾝﾀﾞ] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = TMP.[仕入先CD]
 AND SUB.[営業所CD] = 0
 AND SUB.[企業CD] = TMP.[企業CD]
 AND SUB.[店舗CD] = TMP.[店舗CD]
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_5
 AND SUB.[日付] >= 対象期間.[日付FROM]
 AND SUB.[日付] <= 対象期間.[日付TO]
) +
(SELECT COUNT(*) FROM [M_発注締時間] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = TMP.[仕入先CD]
 AND SUB.[営業所CD] = 0
 AND SUB.[企業CD] = TMP.[企業CD]
 AND SUB.[店舗CD] = TMP.[店舗CD]
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_6
 AND SUB.[発注日] >= 対象期間.[日付FROM]
 AND SUB.[発注日] <= 対象期間.[日付TO]
 AND SUB.[発注曜日] = 0
 AND SUB.[当日納品区分] = 0
 AND NOT EXISTS
(SELECT * FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [M_仕入先ｶﾚﾝﾀﾞ].[仕入先CD] = SUB.[仕入先CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[営業所CD] = SUB.[営業所CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[企業CD] = SUB.[企業CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[店舗CD] = SUB.[店舗CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] = SUB.[配送ﾊﾟﾀｰﾝCD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[発注日] = SUB.[発注日]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[休日区分] = 1
)
) END AS [店舗設定件数]
 FROM
(SELECT
 [M_企業選択].[仕入先CD]
,0 AS [営業所CD]
,[M_店舗].[企業CD]
,[M_店舗].[店舗CD]
,CASE WHEN EXISTS
(SELECT * FROM [M_仕入先営業所設定] WITH(NOLOCK)
 WHERE [M_仕入先営業所設定].[企業CD] = [M_企業選択].[企業CD]
 AND [M_仕入先営業所設定].[仕入先CD] = [M_企業選択].[仕入先CD]
 AND [M_仕入先営業所設定].[店舗CD] = [M_店舗].[店舗CD]
) THEN 0 ELSE 1 END AS 店舗表示有無
 FROM [M_企業選択] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_企業選択].[企業CD]
UNION ALL
 SELECT
 [仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,1 AS 店舗表示有無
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
 CROSS JOIN
(SELECT :targetDateFrom AS [日付FROM], :targetDateTo AS [日付TO]) AS 対象期間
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
        $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
        $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);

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
            $parameter = ':kigyoCode';
            $sql .= " AND TMP.[企業CD] = $parameter";
            $parameterInfoList->addIntValue($parameter, $criteria['kigyo']);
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
        // 配送パターン名
        //--------------------
        if ($criteria['haisouPattern'] > '') {
            $parameterInfoList->addIntValue('haisouPattern_1', $criteria['haisouPattern']);
            $parameterInfoList->addIntValue('haisouPattern_2', $criteria['haisouPattern']);
            $parameterInfoList->addIntValue('haisouPattern_3', $criteria['haisouPattern']);
            $parameterInfoList->addIntValue('haisouPattern_4', $criteria['haisouPattern']);
            $parameterInfoList->addIntValue('haisouPattern_5', $criteria['haisouPattern']);
            $parameterInfoList->addIntValue('haisouPattern_6', $criteria['haisouPattern']);
        } else {
            $sql = str_replace("AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_1", '', $sql);
            $sql = str_replace("AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_2", '', $sql);
            $sql = str_replace("AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_3", '', $sql);
            $sql = str_replace("AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_4", '', $sql);
            $sql = str_replace("AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_5", '', $sql);
            $sql = str_replace("AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_6", '', $sql);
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
        return $stmt->selectArrayData();
    }

    /**
     * 休日・追加配送・締時間の取得処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param string $targetDateFrom    対象日付From
     * @param string $targetDateTo      対象日付To
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectRowDataInSelection(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, string $targetDateFrom, string $targetDateTo): array
    {
        //定数を展開する
        $def = function ($s) {
            return $s;
        };

        //SQL構築
        $sql = <<<SQL
SELECT
 TMP.[設定区分]
,TMP.[対象日付]
,TMP.[配送パターンCD]
,CASE TMP.[配送パターンCD]
 WHEN 0 THEN '基本配送'
 WHEN 99999 THEN '全配送'
 ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
 END AS 配送パターン名
,TMP.[納品日]
,TMP.[発注日]
,TMP.[締時間]
 FROM
(SELECT
 {$def(Tmf880Define::OPERATION_HOLIDAY)} AS [設定区分]
,[仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD] AS [配送パターンCD]
,[日付] AS [対象日付]
,[日付] AS [納品日]
,'' AS [発注日]
,'' AS [締時間]
,1 AS ソート用
 FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [休日区分] = 0
 UNION ALL
SELECT
 {$def(Tmf880Define::OPERATION_HAISOU)} AS [設定区分]
,[仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD] AS [配送パターンCD]
,[日付] AS [対象日付]
,[納品日]
,ISNULL([発注日], '') AS [発注日]
,ISNULL((SELECT [発注締時間]
 FROM [M_発注締時間] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = [M_仕入先ｶﾚﾝﾀﾞ].[仕入先CD]
 AND SUB.[営業所CD] = [M_仕入先ｶﾚﾝﾀﾞ].[営業所CD]
 AND SUB.[企業CD] = [M_仕入先ｶﾚﾝﾀﾞ].[企業CD]
 AND SUB.[店舗CD] = [M_仕入先ｶﾚﾝﾀﾞ].[店舗CD]
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = [M_仕入先ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD]
 AND SUB.[発注日] = [M_仕入先ｶﾚﾝﾀﾞ].[発注日]
 AND SUB.[発注曜日] = 0
 AND SUB.[当日納品区分] = 0
), '') AS [締時間]
,1 AS ソート用
FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [休日区分] = 1
UNION ALL
SELECT
 {$def(Tmf880Define::OPERATION_SHIME_TIME)} AS [設定区分]
,[仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD] AS [配送パターンCD]
,[発注日] AS [対象日付]
,'' AS [納品日]
,[発注日]
,[発注締時間] AS [締時間]
,2 AS ソート用
 FROM [M_発注締時間] WITH(NOLOCK)
 WHERE [発注曜日] = 0
 AND [当日納品区分] = 0
 AND NOT EXISTS
(SELECT * FROM [M_仕入先ｶﾚﾝﾀﾞ] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = [M_発注締時間].[仕入先CD]
 AND SUB.[営業所CD] = [M_発注締時間].[営業所CD]
 AND SUB.[企業CD] = [M_発注締時間].[企業CD]
 AND SUB.[店舗CD] = [M_発注締時間].[店舗CD]
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = [M_発注締時間].[配送ﾊﾟﾀｰﾝCD]
 AND SUB.[発注日] = [M_発注締時間].[発注日]
 AND SUB.[休日区分] = 1
)
) AS TMP
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = TMP.[企業CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = TMP.[仕入先CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = TMP.[配送ﾊﾟﾀｰﾝCD]
 WHERE TMP.[仕入先CD] = :shiiresakiCode
 AND TMP.[営業所CD] = :eigyoshoCode
 AND TMP.[企業CD] = :kigyoCode
 AND TMP.[店舗CD] = :tenpoCode
 AND TMP.[配送パターンCD] = :haisouPatternCode
 AND TMP.[対象日付] >= :targetDateFrom
 AND TMP.[対象日付] <= :targetDateTo
 ORDER BY TMP.ソート用, TMP.[対象日付], TMP.[配送パターンCD]
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('shiiresakiCode', $shiiresakiCode);
        $parameterInfoList->addIntValue('eigyoshoCode', $eigyoshoCode);
        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        $parameterInfoList->addStrValue('targetDateFrom', $targetDateFrom);
        $parameterInfoList->addStrValue('targetDateTo', $targetDateTo);
        if ($haisouPatternCode > '') {
            $parameterInfoList->addIntValue('haisouPatternCode', $haisouPatternCode);
        } else {
            $sql = str_replace('AND TMP.[配送パターンCD] = :haisouPatternCode', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得
        $data = $stmt->selectArrayData();
        foreach ($data as &$row) {
            $row['設定区分表示'] = Tmf880Define::getOperationList123()[$row['設定区分']];
        }
        return $data;
    }

    //endregion

    //region キー情報の結合処理・分割処理

    /**
     * 設定対象キーをキー配列に変換する処理。
     *
     * @param string $key 設定対象キー
     * @return array キー配列 [
     *                    shiiresakiCode     :仕入先CD,
     *                    masterEigyoshoCode :営業所CD（マスタテーブルに登録されている営業所CD）,
     *                    linkedEigyoshoCode :営業所CD（トランザクションテーブルに登録する営業所CD）,
     *                    kigyoCode          :企業CD,
     *                    tenpoCode          :店舗CD,
     *                    ]
     * @throws AspitDatabaseUnexpectedException 想定外のパラメータを検知
     */
    private function getSplitKeyBySelectionKey(string $key): array
    {
        //仕入先CD + 営業所CD + 企業CD + 店舗CD
        $lengths = [8, 4, 8, 4];
        $result = $this->split($key, $lengths);
        return [
            'shiiresakiCode'     => (string)intval($result[0]),
            'masterEigyoshoCode' => (string)intval($result[1]),
            'linkedEigyoshoCode' => $result[3] > 0 ? '0' : (string)intval($result[1]),
            'kigyoCode'          => (string)intval($result[2]),
            'tenpoCode'          => (string)intval($result[3]),
        ];
    }

    /**
     * 設定済みキーをキー配列に変換する処理。
     *
     * @param string $key 設定済みキー
     * @return array キー配列 [
     *                    operation          :設定区分,
     *                    shiiresakiCode     :仕入先CD,
     *                    masterEigyoshoCode :営業所CD（マスタテーブルに登録されている営業所CD）,
     *                    linkedEigyoshoCode :営業所CD（トランザクションテーブルに登録する営業所CD）,
     *                    kigyoCode          :企業CD,
     *                    tenpoCode          :店舗CD,
     *                    haisouPatternCode  :配送パターンCD,
     *                    targetDate         :対象日付（yyyy/MM/dd）,
     *                    ]
     * @throws AspitDatabaseUnexpectedException 想定外のパラメータを検知
     */
    private function getSplitKeyByRowKey(string $key): array
    {
        //設定区分 + 仕入先CD + 営業所CD + 企業CD + 店舗CD + 配送パターンCD + 対象日付(Ymd)
        $lengths = [1, 8, 4, 8, 4, 5, 8];
        $result = $this->split($key, $lengths);
        return [
            'operation'          => $result[0],
            'shiiresakiCode'     => (string)intval($result[1]),
            'masterEigyoshoCode' => (string)intval($result[2]),
            'linkedEigyoshoCode' => $result[4] > 0 ? '0' : (string)intval($result[2]),
            'kigyoCode'          => (string)intval($result[3]),
            'tenpoCode'          => (string)intval($result[4]),
            'haisouPatternCode'  => (string)intval($result[5]),
            'targetDate'         => date_create_immutable($result[6])->format(DateTimeUtility::DATE),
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
     * @param string $key6 対象日付
     * @return string キー文字列
     */
    private function getCombineKeyByRowKey(string $key0, string $key1, string $key2, string $key3, string $key4, string $key5, string $key6): string
    {
        //設定区分 + 仕入先CD + 営業所CD + 企業CD + 店舗CD + 配送パターンCD + 対象日付(Ymd)
        $parts = [$key0, $key1, $key2, $key3, $key4, $key5, date_create_immutable($key6)->format('Ymd')];
        $lengths = [1, 8, 4, 8, 4, 5, 8];
        return $this->combine($parts, $lengths);
    }

    /**
     * 指定文字列を指定長さで分割する処理
     *
     * @param string $string  分割する文字列
     * @param array  $lengths 各文字列の長さの配列
     * @throws AspitDatabaseUnexpectedException 想定外のパラメータを検知
     */
    private function split(string $string, array $lengths): array
    {
        if (array_sum($lengths) !== strlen($string)) {
            //想定外エラー：キーを結合したときの長さと異なる
            throw new AspitDatabaseUnexpectedException();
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
     */
    private function combine(array $parts, array $lengths): string
    {
        $result = '';
        foreach ($lengths as $index => $length) {
            $result .= str_pad($parts[$index], $length, '0', STR_PAD_LEFT);
        }
        return $result;
    }

    //endregion

    //region セレクトボックス用のリスト取得メソッド

    /**
     * 配送パターンリスト取得処理。
     *
     * @param array $requestData 検索条件（画面からのリクエストデータ）
     * @return array 配送パターンリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDeliveryPatternList(array $requestData): array
    {
        //基本配送を追加
        $data['0'] = '基本配送';

        //企業指定時、紐づく仕入先配送パターンを取得
        if ($requestData['kigyo'] > 0) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
 FROM [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [仕入先CD] = :shiiresakiCode
ORDER BY [配送ﾊﾟﾀｰﾝCD]
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $requestData['kigyo']);
            $stmt->bindIntValue('shiiresakiCode', $this->getAspitSession()->workComCode());
            //key-value取得
            $data += $stmt->selectKeyValueData();
        }

        //全配送を追加
        $data['99999'] = '全配送';

        return $data;
    }

    /**
     * 休日期間リスト取得処理。
     *
     * @return array 休日期間リスト
     */
    public function selectHolidayPeriodList(): array
    {
        $options = [];
        for ($i = 1; $i <= Tmf880Controller::HOLIDAY_MAX_DAYS; $i++) {
            $options[$i] = mb_convert_kana("{$i}日間", 'n');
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
    public function selectLeadTimeList(): array
    {
        $options = [];
        for ($i = 0; $i <= Tmf880Controller::LEAD_TIME_MAX_DAYS; $i++) {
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

    //region 更新前・削除前チェック処理関連のメソッド群

    /**
     * 明細画面：削除前チェック結果の取得処理。
     *
     * TODO 未実装
     *
     * TODO そもそも不要の可能性
     * TODO PM_WM_配送締時間設定_仕入先作成 でチェック可能？
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationDeleteMeisai(array $requestData): array
    {
        //OK
        return [Tmf880Define::RESULT_TYPE_VALID, ''];
    }

    /**
     * 個別設定：更新前チェック結果の取得処理。
     *
     * TODO 未実装
     *
     * TODO そもそも不要の可能性
     * TODO PM_WM_配送締時間設定_仕入先作成 でチェック可能？
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationUpdateSingle(array $requestData): array
    {
        //OK
        return [Tmf880Define::RESULT_TYPE_VALID, ''];
    }

    /**
     * 個別設定：削除前チェック結果の取得処理。
     *
     * TODO 未実装
     *
     * TODO そもそも不要の可能性
     * TODO PM_WM_配送締時間設定_仕入先作成 でチェック可能？
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationDeleteSingle(array $requestData): array
    {
        //OK
        return [Tmf880Define::RESULT_TYPE_VALID, ''];
    }

    /**
     * 一括設定：更新前チェック結果の取得処理。
     *
     * TODO 未実装
     *
     * TODO そもそも不要の可能性
     * TODO PM_WM_配送締時間設定_仕入先作成 でチェック可能？
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationUpdateMultiple(array $requestData): array
    {
        //TODO 存在チェックをして、上書きアラートを出す

        //OK
        return [Tmf880Define::RESULT_TYPE_VALID, ''];
    }

    //endregion

    //region ワーク操作での利用を想定したメソッド

    /**
     * 明細画面：「設定削除」の前処理としてのワーク登録処理。
     *
     * - 設定削除（deleteMiasai）の前処理として、画面で選択した設定情報をワークに登録する。
     * - 設定削除（deleteMiasai）では、ワークの登録値をもとにトランザクションテーブルを削除する。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function insertWorkBeforeDeleteMeisai(array $requestData, string $createDateTime)
    {
        //データ用意
        $targetList = [];
        foreach ($requestData['checkRow'] as $rowKey) {
            //引継ぎ値からキー情報を取得
            $keyData = $this->getSplitKeyByRowKey($rowKey);
            $targetList[] = [
                'operation'         => $keyData['operation'],
                'shiiresakiCode'    => $keyData['shiiresakiCode'],
                'eigyoshoCode'      => $keyData['linkedEigyoshoCode'],
                'kigyoCode'         => $keyData['kigyoCode'],
                'tenpoCode'         => $keyData['tenpoCode'],
                'haisouPatternCode' => $keyData['haisouPatternCode'],
                'targetDate'        => $keyData['targetDate'],
            ];
        }

        //ワーク登録
        $this->insertWorkData($targetList, $createDateTime);

        //ワーク更新
        $this->updateWorkDataByDelete($createDateTime);

        //削除時の締時間の存在チェック
        $message = $this->validateExistShimeTimeAndGetMessageByUpdate($createDateTime);
        if ($this->notEmpty($message)) {
            //チェックNG
            throw new AspitException($message, CODE_DELETE_FAILED);
        }
    }

    /**
     * 個別設定レイヤ：「更新」の前処理としてのワーク登録処理。
     *
     * - 更新（updateSingle）の前処理として、レイヤの設定情報をワークに登録する。
     * - 更新（updateSingle）では、ワークの登録値をもとにトランザクションテーブルを更新する。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function insertWorkBeforeUpdateSingle(array $requestData, string $createDateTime)
    {
        //画面入力値
        $operation = $requestData['operation_loadLayer'];
        $holiday = $requestData['holiday_loadLayer'];
        $leadTime = $requestData['leadTime_loadLayer'];
        $shimeTime = $requestData['shimeTime_loadLayer'];

        //引継ぎ値からキー情報を取得
        $keyData = $this->getSplitKeyByRowKey($requestData['rowKey']);

        //対象日付を取得
        if ($operation === Tmf880Define::OPERATION_HOLIDAY) {
            //休日期間を考慮
            $targetDate = $keyData['targetDate'];
            $targetDateList = array_map(function ($i) use ($targetDate) {
                return date_create_immutable($targetDate)->modify("+$i day")->format(DateTimeUtility::DATE);
            }, range(0, $holiday - 1));
        } else {
            //キー情報より取得
            $targetDateList = [$keyData['targetDate']];
        }

        //データ用意
        $targetList = [];
        foreach ($targetDateList as $targetDate) {
            $targetList[] = [
                'operation'         => $operation,
                'shiiresakiCode'    => $keyData['shiiresakiCode'],
                'eigyoshoCode'      => $keyData['linkedEigyoshoCode'],
                'kigyoCode'         => $keyData['kigyoCode'],
                'tenpoCode'         => $keyData['tenpoCode'],
                'haisouPatternCode' => $keyData['haisouPatternCode'],
                'targetDate'        => $targetDate,
            ];
        }

        //ワーク登録
        $this->insertWorkData($targetList, $createDateTime);

        //ワーク更新
        switch ($operation) {
            case Tmf880Define::OPERATION_HOLIDAY:
                $this->updateWorkData_holiday($createDateTime);
                break;
            case Tmf880Define::OPERATION_HAISOU:
                $this->updateWorkData_haisou($leadTime, $shimeTime, $createDateTime);
                break;
            case Tmf880Define::OPERATION_SHIME_TIME:
                $this->updateWorkData_shimeTime($shimeTime, $createDateTime);
                break;
        }

        //締時間が設定されていないとき、配送設定に参照できる締時間が存在するかチェックする
        if (!$this->notEmpty($shimeTime)) {
            //更新配送設定についての締時間の存在チェック
            $message = $this->validateExistShimeTimeAndGetMessageByUpdate($createDateTime);
            if ($this->notEmpty($message)) {
                //チェックNG
                throw new AspitException($message, CODE_UPDATE_FAILED);
            }
        }
    }

    /**
     * 個別設定レイヤ：「設定削除」の前処理としてのワーク登録処理。
     *
     * - 設定削除（deleteSingle）の前処理として、レイヤの設定情報をワークに登録する。
     * - 設定削除（deleteSingle）では、ワークの登録値をもとにトランザクションテーブルを削除する。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function insertWorkBeforeDeleteSingle(array $requestData, string $createDateTime)
    {
        //引継ぎ値からキー情報を取得
        $keyData = $this->getSplitKeyByRowKey($requestData['rowKey']);

        //データ用意
        $targetList = [];
        $targetList[] = [
            'operation'         => $keyData['operation'],
            'shiiresakiCode'    => $keyData['shiiresakiCode'],
            'eigyoshoCode'      => $keyData['linkedEigyoshoCode'],
            'kigyoCode'         => $keyData['kigyoCode'],
            'tenpoCode'         => $keyData['tenpoCode'],
            'haisouPatternCode' => $keyData['haisouPatternCode'],
            'targetDate'        => $keyData['targetDate'],
        ];

        //ワーク登録
        $this->insertWorkData($targetList, $createDateTime);

        //ワーク更新
        $this->updateWorkDataByDelete($createDateTime);

        //削除時の締時間の存在チェック
        $message = $this->validateExistShimeTimeAndGetMessageByUpdate($createDateTime);
        if ($this->notEmpty($message)) {
            //チェックNG
            throw new AspitException($message, CODE_DELETE_FAILED);
        }
    }

    /**
     * 一括設定レイヤ：「更新」の前処理としてのワーク登録処理。
     *
     * - 更新（updateMultiple）の前処理として、レイヤで選択した設定情報をワークに登録する
     * - 更新（updateMultiple）では、ワークの登録値をもとにトランザクションテーブルを更新する。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function insertWorkBeforeUpdateMultiple(array $requestData, string $createDateTime)
    {
        //画面入力値
        $operation = $requestData['operation_loadLayer'];
        $haisouPatternCode = $requestData['haisouPattern_loadLayer'];
        $holiday = $requestData['holiday_loadLayer'];
        $leadTime = $requestData['leadTime_loadLayer'];
        $shimeTime = $requestData['shimeTime_loadLayer'];

        //対象日付を取得
        if ($operation === Tmf880Define::OPERATION_HOLIDAY) {
            //休日期間を考慮
            $targetDateList = array_reduce($requestData['checkCell'], function ($carry, $date) use ($holiday) {
                for ($i = 0; $i < $holiday; $i++) {
                    $targetDate = date_create_immutable($date)->modify("+$i day")->format(DateTimeUtility::DATE);
                    if (!in_array($targetDate, $carry)) {
                        $carry[] = $targetDate;
                    }
                }
                return $carry;
            }, []);
        } else {
            //日付チェックボックスそのまま
            $targetDateList = $requestData['checkCell'];
        }

        //設定対象 * カレンダー日付 のデータ用意
        $targetList = [];
        foreach ($requestData['checkSelection'] as $selectionKey) {
            $keyData = $this->getSplitKeyBySelectionKey($selectionKey);
            foreach ($targetDateList as $targetDate) {
                $targetList[] = [
                    'operation'         => $operation,
                    'shiiresakiCode'    => $keyData['shiiresakiCode'],
                    'eigyoshoCode'      => $keyData['linkedEigyoshoCode'],
                    'kigyoCode'         => $keyData['kigyoCode'],
                    'tenpoCode'         => $keyData['tenpoCode'],
                    'haisouPatternCode' => $haisouPatternCode,
                    'targetDate'        => $targetDate,
                ];
            }
        }

        //ワーク登録
        $this->insertWorkData($targetList, $createDateTime);

        //ワーク更新
        switch ($operation) {
            case Tmf880Define::OPERATION_HOLIDAY:
                $this->updateWorkData_holiday($createDateTime);
                break;
            case Tmf880Define::OPERATION_HAISOU:
                $this->updateWorkData_haisou($leadTime, $shimeTime, $createDateTime);
                break;
            case Tmf880Define::OPERATION_SHIME_TIME:
                $this->updateWorkData_shimeTime($shimeTime, $createDateTime);
                break;
        }

        //締時間が設定されていないとき、配送設定に参照できる締時間が存在するかチェックする
        if (!$this->notEmpty($shimeTime)) {
            //新規配送設定についての締時間の存在チェック
            $message = $this->validateExistShimeTimeAndGetMessageByInsert($createDateTime);
            if ($this->notEmpty($message)) {
                //チェックNG
                throw new AspitException($message, CODE_UPDATE_FAILED);
            }
            //更新配送設定についての締時間の存在チェック
            $message = $this->validateExistShimeTimeAndGetMessageByUpdate($createDateTime);
            if ($this->notEmpty($message)) {
                //チェックNG
                throw new AspitException($message, CODE_UPDATE_FAILED);
            }
        }
    }

    /**
     * [WM_配送締時間臨時設定_更新]のレコード登録処理。
     *
     * @param array  $targetList     更新対象リスト
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkData(array $targetList, string $createDateTime)
    {
        //事前削除
        $this->deleteWorkData($createDateTime);

        //※2100個以上のパラメータを渡すとエラーになるので調整する。
        $record200 = [];
        $record200List = [];
        foreach ($targetList as $record) {
            $record200[] = $record;
            if (count($record200) === 200) {
                $record200List[] = $record200;
                $record200 = [];
            }
        }
        if ($record200) {
            $record200List[] = $record200;
        }

        //SQL構築
        $baseSql = <<<SQL
INSERT INTO [WM_配送締時間臨時設定_更新]
([作成日時]
,[AspitId]
,[仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,[配送パターンCD]
,[納品日]
,[発注日]
) VALUES
(:createDateTime,:aspitId,:shiiresakiCode,:eigyoshoCode,:kigyoCode,:tenpoCode,:haisouPatternCode,:nouhinDate,:hacchuDate)
SQL;
        foreach ($record200List as $record200) {
            $parameterInfoList = new ParameterInfoList();
            $valuesList = [];
            foreach ($record200 as $key => $record) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $valuesList[] = "(:createDateTime_$suffix,:aspitId_$suffix,:shiiresakiCode_$suffix,:eigyoshoCode_$suffix,:kigyoCode_$suffix,:tenpoCode_$suffix,:haisouPatternCode_$suffix,:nouhinDate_$suffix,:hacchuDate_$suffix)";
                $parameterInfoList->addStrValue("createDateTime_$suffix", $createDateTime);
                $parameterInfoList->addStrValue("aspitId_$suffix", $this->getAspitID());
                $parameterInfoList->addIntValue("shiiresakiCode_$suffix", $record['shiiresakiCode']);
                $parameterInfoList->addIntValue("eigyoshoCode_$suffix", $record['eigyoshoCode']);
                $parameterInfoList->addIntValue("kigyoCode_$suffix", $record['kigyoCode']);
                $parameterInfoList->addIntValue("tenpoCode_$suffix", $record['tenpoCode']);
                $parameterInfoList->addIntValue("haisouPatternCode_$suffix", $record['haisouPatternCode']);
                $parameterInfoList->addStrValue("nouhinDate_$suffix", $record['operation'] !== Tmf880Define::OPERATION_SHIME_TIME ? $record['targetDate'] : '');
                $parameterInfoList->addStrValue("hacchuDate_$suffix", $record['operation'] === Tmf880Define::OPERATION_SHIME_TIME ? $record['targetDate'] : '');
            }
            $sql = str_replace("(:createDateTime,:aspitId,:shiiresakiCode,:eigyoshoCode,:kigyoCode,:tenpoCode,:haisouPatternCode,:nouhinDate,:hacchuDate)", implode(',', $valuesList), $baseSql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);
            //更新系SQL実行
            $stmt->executeSql();
        }

        //・現時点の登録情報をセットしておく
        // ① 共通項目
        //SQL構築
        $sql = <<<SQL
UPDATE ワーク SET
 [仕入先営業所CD] = ISNULL([M_仕入先営業所設定].[営業所CD], 0)
 FROM [WM_配送締時間臨時設定_更新] AS ワーク
 LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)
 ON [M_仕入先営業所設定].[仕入先CD] = ワーク.[仕入先CD]
 AND [M_仕入先営業所設定].[企業CD] = ワーク.[企業CD]
 AND [M_仕入先営業所設定].[店舗CD] = ワーク.[店舗CD]
 WHERE ワーク.[作成日時] = :createDateTime
 AND ワーク.[AspitId] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        // ② 配送・休日設定
        //SQL構築
        $sql = <<<SQL
UPDATE ワーク SET
 [発注日] = [M_仕入先ｶﾚﾝﾀﾞ].[発注日]
,[締時間] = ISNULL([M_発注締時間].[発注締時間], '')
,[休日フラグ] = CASE WHEN [M_仕入先ｶﾚﾝﾀﾞ].[休日区分] = 1 THEN 0 ELSE 1 END
,[更新フラグ] = 1
 FROM [WM_配送締時間臨時設定_更新] AS ワーク
 INNER JOIN [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 ON [M_仕入先ｶﾚﾝﾀﾞ].[仕入先CD] = ワーク.[仕入先CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[営業所CD] = ワーク.[営業所CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[企業CD] = ワーク.[企業CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[店舗CD] = ワーク.[店舗CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] = ワーク.[配送パターンCD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[日付] = ワーク.[納品日]
 LEFT JOIN [M_発注締時間] WITH(NOLOCK)
 ON [M_発注締時間].[仕入先CD] = ワーク.[仕入先CD]
 AND [M_発注締時間].[営業所CD] = ワーク.[営業所CD]
 AND [M_発注締時間].[企業CD] = ワーク.[企業CD]
 AND [M_発注締時間].[店舗CD] = ワーク.[店舗CD]
 AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = ワーク.[配送パターンCD]
 AND [M_発注締時間].[発注日] = [M_仕入先ｶﾚﾝﾀﾞ].[発注日]
 AND [M_発注締時間].[発注曜日] = 0
 AND [M_発注締時間].[当日納品区分] = 0
 WHERE ワーク.[作成日時] = :createDateTime
 AND ワーク.[AspitId] = :aspitId
 AND ワーク.[納品日] > ''
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();

        // ③ 締時間設定
        //SQL構築
        $sql = <<<SQL
UPDATE ワーク SET
 [締時間] = ISNULL([M_発注締時間].[発注締時間], '')
,[更新フラグ] = 1
 FROM [WM_配送締時間臨時設定_更新] AS ワーク
 INNER JOIN [M_発注締時間] WITH(NOLOCK)
 ON [M_発注締時間].[仕入先CD] = ワーク.[仕入先CD]
 AND [M_発注締時間].[営業所CD] = ワーク.[営業所CD]
 AND [M_発注締時間].[企業CD] = ワーク.[企業CD]
 AND [M_発注締時間].[店舗CD] = ワーク.[店舗CD]
 AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] = ワーク.[配送パターンCD]
 AND [M_発注締時間].[発注日] = ワーク.[発注日]
 AND [M_発注締時間].[発注曜日] = 0
 AND [M_発注締時間].[当日納品区分] = 0
 WHERE ワーク.[作成日時] = :createDateTime
 AND ワーク.[AspitId] = :aspitId
 AND ワーク.[納品日] = ''
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 配送更新時の[WM_配送締時間臨時設定_更新]の更新処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkData_holiday(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_配送締時間臨時設定_更新] SET
 [締時間] = ''
,[休日フラグ] = 1
 WHERE [作成日時] = :createDateTime
 AND [AspitId] = :aspitId
 AND [納品日] > ''
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 配送更新時の[WM_配送締時間臨時設定_更新]の更新処理。
     *
     * @param string $leadTime       リードタイム
     * @param string $shimeTime      締時間
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkData_haisou(string $leadTime, string $shimeTime, string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_配送締時間臨時設定_更新] SET
 [発注日] = FORMAT(DATEADD(DAY, :leadTime, [納品日]), 'yyyy/MM/dd')
,[締時間] = :shimeTime
,[休日フラグ] = 0
 WHERE [作成日時] = :createDateTime
 AND [AspitId] = :aspitId
 AND [納品日] > ''
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('leadTime', (0 - $leadTime));
        $stmt->bindStrValue('shimeTime', $shimeTime);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 締時間更新時の[WM_配送締時間臨時設定_更新]の更新処理。
     *
     * @param string $shimeTime      締時間
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkData_shimeTime(string $shimeTime, string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_配送締時間臨時設定_更新] SET
 [締時間] = :shimeTime
 WHERE [作成日時] = :createDateTime
 AND [AspitId] = :aspitId
 AND [納品日] = ''
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('shimeTime', $shimeTime);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 削除時の[WM_配送締時間臨時設定_更新]の更新処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkDataByDelete(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_配送締時間臨時設定_更新] SET
 [締時間] = ''
,[削除フラグ] = 1
 WHERE [作成日時] = :createDateTime
 AND [AspitId] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WM_配送締時間臨時設定_更新]の削除処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteWorkData(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_配送締時間臨時設定_更新]
 WHERE [作成日時] = :createDateTime
 AND [AspitId] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 登録時の締時間の存在チェックと結果メッセージ取得処理
     *
     * - 配送設定が参照できる締時間設定が存在するかをチェックする
     * - チェックの流れは以下の通り
     *   1. 処理対象は、新規登録かつ締時間設定がされていないワークとする
     *   2. ワークに、上位設定・全配送を含んだ締時間設定を結合する（ただし、ワークの状態を加味した最新の状態とする）
     *   3. ワークの「仕入先CD・企業CD・店舗CD・営業所CD・発注日」毎に以下を取得し、チェックを行う
     *      - [優先度]：最も優先度が高い締時間が存在するかどうか
     *      - [締時間有無]：参照できる締時間設定が存在するかどうか
     *      - [配送パターン有無]：全配送以外の配送パターンが存在するかどうか（全配送のみの場合、締時間は未設定で登録可）
     *   4. チェックNGの配送設定を取得し、メッセージを生成する
     *
     * @param string $createDateTime ワーク作成日時
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function validateExistShimeTimeAndGetMessageByInsert(string $createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 8
 CASE WHEN TMP.[仕入先営業所CD] > 0 THEN ISNULL([M_仕入先営業所].[営業所略称], '') ELSE '全営業所' END AS 営業所名
,CASE WHEN TMP.[企業CD] > 0 THEN [M_企業].[企業略称] ELSE '' END AS 企業名
,CASE WHEN TMP.[店舗CD] > 0 THEN [M_店舗].[店舗名称] ELSE '' END AS 店舗名
,CASE TMP.[配送パターンCD] WHEN 0 THEN '基本配送' WHEN 99999 THEN '全配送' ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] END AS 配送パターン名
,TMP.[納品日]
,TMP.[発注日]
 FROM
(SELECT
 ワーク.[仕入先CD]
,ワーク.[仕入先営業所CD]
,ワーク.[企業CD]
,ワーク.[店舗CD]
,ワーク.[配送パターンCD]
,ワーク.[発注日]
,ワーク.[納品日]
,RANK() OVER
(PARTITION BY
 ワーク.[仕入先CD]
,ワーク.[企業CD]
,ワーク.[店舗CD]
,ワーク.[仕入先営業所CD]
,ワーク.[発注日]
 ORDER BY
 発注締時間.[店舗CD] DESC
,発注締時間.[営業所CD] DESC
,発注締時間.[企業CD] DESC
,発注締時間.[配送パターンCD]
,発注締時間.[発注日]
) AS 優先度
,CASE WHEN MAX(発注締時間.[締時間]) OVER
(PARTITION BY
 ワーク.[仕入先CD]
,ワーク.[企業CD]
,ワーク.[店舗CD]
,ワーク.[仕入先営業所CD]
,ワーク.[発注日]
) > '' THEN 1 ELSE 0 END AS 締時間有無
,CASE WHEN MIN(ワーク.[配送パターンCD]) OVER
(PARTITION BY
 ワーク.[仕入先CD]
,ワーク.[企業CD]
,ワーク.[店舗CD]
,ワーク.[仕入先営業所CD]
,ワーク.[発注日]
) = 99999 THEN 0 ELSE 1 END AS 配送パターン有無
 FROM [WM_配送締時間臨時設定_更新] AS ワーク
 LEFT JOIN
(SELECT
 [仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD] AS 配送パターンCD
,[発注日]
,[発注曜日]
,[発注締時間] AS 締時間
 FROM [M_発注締時間] WITH(NOLOCK)
 WHERE [発注日] >= FORMAT(GETDATE(), 'yyyy/MM/dd')
 AND [当日納品区分] = 0
 AND NOT EXISTS
(SELECT * FROM [WM_配送締時間臨時設定_更新] AS 除外 WITH(NOLOCK)
 WHERE 除外.[作成日時] = :createDateTime_1
 AND 除外.[AspitId] = :aspitId_1
 AND 除外.[仕入先CD] = [M_発注締時間].[仕入先CD]
 AND 除外.[営業所CD] = [M_発注締時間].[営業所CD]
 AND 除外.[企業CD] = [M_発注締時間].[企業CD]
 AND 除外.[店舗CD] = [M_発注締時間].[店舗CD]
 AND 除外.[配送パターンCD] = [M_発注締時間].[配送ﾊﾟﾀｰﾝCD]
 AND 除外.[発注日] = [M_発注締時間].[発注日]
)
 UNION ALL
 SELECT
 [仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,[配送パターンCD]
,[発注日]
,0 AS 発注曜日
,[締時間]
 FROM [WM_配送締時間臨時設定_更新] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_2
 AND [AspitId] = :aspitId_2
 AND [休日フラグ] = 0
) AS 発注締時間
 ON 発注締時間.[仕入先CD] = ワーク.[仕入先CD]
 AND 発注締時間.[営業所CD] IN (0, ワーク.[仕入先営業所CD])
 AND 発注締時間.[企業CD] IN (0, ワーク.[企業CD])
 AND 発注締時間.[店舗CD] IN (0, ワーク.[店舗CD])
 AND 発注締時間.[配送パターンCD] IN (ワーク.[配送パターンCD], 99999)
 AND ( 発注締時間.[発注日] = '9999/99/99' AND 発注締時間.[発注曜日] = DATEPART(WEEKDAY, ワーク.[発注日])
    OR 発注締時間.[発注日] <> '9999/99/99' AND 発注締時間.[発注日] = ワーク.[発注日]
     )
 WHERE ワーク.[作成日時] = :createDateTime_3
 AND ワーク.[AspitId] = :aspitId_3
 AND ワーク.[締時間] = ''
 AND ワーク.[更新フラグ] = 0
) AS TMP
 LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
 ON [M_仕入先営業所].[仕入先CD] = TMP.[仕入先CD]
 AND [M_仕入先営業所].[営業所CD] = TMP.[仕入先営業所CD]
 LEFT JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = TMP.[企業CD]
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = TMP.[企業CD]
 AND [M_店舗].[店舗CD] = TMP.[店舗CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = TMP.[企業CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = TMP.[仕入先CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 WHERE TMP.[優先度] = 1
 AND TMP.[締時間有無] = 0
 AND TMP.[配送パターン有無] = 1
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_3', $createDateTime);
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        //複数項目取得
        $data = $stmt->selectArrayData();
        //メッセージ生成
        return $this->getMessageForValidateExistShimeTime($data);
    }

    /**
     * 更新時の締時間の存在チェックと結果メッセージ取得処理
     *
     * - 配送設定が参照できる締時間設定が存在するかをチェックする
     * - チェックの流れは以下の通り
     *   1. 処理対象は、[M_仕入先ｶﾚﾝﾀﾞ]とする。（以後、「リスト」と呼ぶ）
     *   2. リストに、上位設定・全配送を含んだ配送設定を結合する（ただし、ワークの状態を加味した最新の状態とする）
     *   3. リストに、上位設定・全配送を含んだ締時間設定を結合する（ただし、ワークの状態を加味した最新の状態とする）
     *   3. リストの「仕入先CD・企業CD・店舗CD・営業所CD・日付」毎に以下を取得し、チェックを行う
     *      - [優先度]：最も優先度が高い配送設定に締時間が存在するかどうか
     *      - [締時間有無]：参照できる締時間設定が存在するかどうか
     *      - [配送パターン有無]：全配送以外の配送パターンが存在するかどうか（全配送のみの場合、締時間は未設定で登録可）
     *   4. ワークのうちチェックNGの配送設定を取得し、メッセージを生成する
     *      - 上位設定・全配送の更新時には、下位設定を取得できるようにする
     *
     * @param string $createDateTime ワーク作成日時
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function validateExistShimeTimeAndGetMessageByUpdate(string $createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 8
 CASE WHEN TMP.[仕入先営業所CD] > 0 THEN ISNULL([M_仕入先営業所].[営業所略称], '') ELSE '全営業所' END AS 営業所名
,CASE WHEN TMP.[企業CD] > 0 THEN [M_企業].[企業略称] ELSE '' END AS 企業名
,CASE WHEN TMP.[店舗CD] > 0 THEN [M_店舗].[店舗名称] ELSE '' END AS 店舗名
,CASE TMP.[配送パターンCD] WHEN 0 THEN '基本配送' WHEN 99999 THEN '全配送' ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] END AS 配送パターン名
,TMP.[日付] AS 納品日
,TMP.[発注日]
 FROM
(SELECT
 仕入先カレンダ.[仕入先CD]
,仕入先カレンダ.[仕入先営業所CD]
,仕入先カレンダ.[企業CD]
,仕入先カレンダ.[店舗CD]
,仕入先カレンダ.[配送パターンCD]
,仕入先カレンダ.[日付]
,仕入先カレンダ.[発注日]
,RANK() OVER
(PARTITION BY
 リスト.[仕入先CD]
,リスト.[企業CD]
,リスト.[店舗CD]
,リスト.[仕入先営業所CD]
,リスト.[日付]
 ORDER BY
 仕入先カレンダ.[店舗CD] DESC
,仕入先カレンダ.[営業所CD] DESC
,仕入先カレンダ.[企業CD] DESC
,仕入先カレンダ.[配送パターンCD]
,[M_発注締時間].[店舗CD] DESC
,[M_発注締時間].[営業所CD] DESC
,[M_発注締時間].[企業CD] DESC
,[M_発注締時間].[配送ﾊﾟﾀｰﾝCD]
,[M_発注締時間].[発注日]
) AS 優先度
,CASE WHEN MAX(ISNULL([M_発注締時間].[発注締時間], '')) OVER
(PARTITION BY
 リスト.[仕入先CD]
,リスト.[企業CD]
,リスト.[店舗CD]
,リスト.[仕入先営業所CD]
,リスト.[日付]
) > '' THEN 1 ELSE 0 END AS 締時間有無
,CASE WHEN MIN(リスト.[配送パターンCD]) OVER
(PARTITION BY
 [M_発注締時間].[仕入先CD]
,[M_発注締時間].[企業CD]
,[M_発注締時間].[店舗CD]
,[M_発注締時間].[営業所CD]
,[M_発注締時間].[発注日]
) = 99999 THEN 0 ELSE 1 END AS 配送パターン有無
 FROM
(SELECT DISTINCT
 [M_仕入先ｶﾚﾝﾀﾞ].[仕入先CD]
,[M_仕入先ｶﾚﾝﾀﾞ].[企業CD]
,[M_仕入先ｶﾚﾝﾀﾞ].[店舗CD]
,ISNULL([M_仕入先営業所設定].[営業所CD], [M_仕入先ｶﾚﾝﾀﾞ].[営業所CD]) AS 仕入先営業所CD
,[M_仕入先ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] AS 配送パターンCD
,[M_仕入先ｶﾚﾝﾀﾞ].[日付]
 FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)
 ON [M_仕入先営業所設定].[仕入先CD] = [M_仕入先ｶﾚﾝﾀﾞ].[仕入先CD]
 AND [M_仕入先営業所設定].[企業CD] = [M_仕入先ｶﾚﾝﾀﾞ].[企業CD]
 AND [M_仕入先営業所設定].[店舗CD] = [M_仕入先ｶﾚﾝﾀﾞ].[店舗CD]
 WHERE [M_仕入先ｶﾚﾝﾀﾞ].[日付] >= FORMAT(GETDATE(), 'yyyy/MM/dd')
) AS リスト
 INNER JOIN
(SELECT
 [M_仕入先ｶﾚﾝﾀﾞ].[仕入先CD]
,[M_仕入先ｶﾚﾝﾀﾞ].[営業所CD]
,[M_仕入先ｶﾚﾝﾀﾞ].[企業CD]
,[M_仕入先ｶﾚﾝﾀﾞ].[店舗CD]
,ISNULL([M_仕入先営業所設定].[営業所CD], [M_仕入先ｶﾚﾝﾀﾞ].[営業所CD]) AS 仕入先営業所CD
,[M_仕入先ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] AS 配送パターンCD
,[M_仕入先ｶﾚﾝﾀﾞ].[日付]
,[M_仕入先ｶﾚﾝﾀﾞ].[発注日]
 FROM [M_仕入先ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 LEFT JOIN [M_仕入先営業所設定] WITH(NOLOCK)
 ON [M_仕入先営業所設定].[仕入先CD] = [M_仕入先ｶﾚﾝﾀﾞ].[仕入先CD]
 AND [M_仕入先営業所設定].[企業CD] = [M_仕入先ｶﾚﾝﾀﾞ].[企業CD]
 AND [M_仕入先営業所設定].[店舗CD] = [M_仕入先ｶﾚﾝﾀﾞ].[店舗CD]
 WHERE [日付] >= FORMAT(GETDATE(), 'yyyy/MM/dd')
 AND [休日区分] = 1
 AND NOT EXISTS
(SELECT * FROM [WM_配送締時間臨時設定_更新] AS 除外 WITH(NOLOCK)
 WHERE 除外.[作成日時] = :createDateTime_1
 AND 除外.[AspitId] = :aspitId_1
 AND 除外.[仕入先CD] = [M_仕入先ｶﾚﾝﾀﾞ].[仕入先CD]
 AND 除外.[営業所CD] = [M_仕入先ｶﾚﾝﾀﾞ].[営業所CD]
 AND 除外.[企業CD] = [M_仕入先ｶﾚﾝﾀﾞ].[企業CD]
 AND 除外.[店舗CD] = [M_仕入先ｶﾚﾝﾀﾞ].[店舗CD]
 AND 除外.[配送パターンCD] = [M_仕入先ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD]
 AND 除外.[納品日] = [M_仕入先ｶﾚﾝﾀﾞ].[納品日]
)
 UNION ALL
 SELECT
 [仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,[仕入先営業所CD]
,[配送パターンCD]
,[納品日] AS 日付
,[発注日]
 FROM [WM_配送締時間臨時設定_更新] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_2
 AND [AspitId] = :aspitId_2
 AND [休日フラグ] = 0
 AND [削除フラグ] = 0
) AS 仕入先カレンダ
 ON 仕入先カレンダ.[仕入先CD] = リスト.[仕入先CD]
 AND 仕入先カレンダ.[営業所CD] IN (0, リスト.[仕入先営業所CD])
 AND 仕入先カレンダ.[企業CD] IN (0, リスト.[企業CD])
 AND 仕入先カレンダ.[店舗CD] IN (0, リスト.[店舗CD])
 AND 仕入先カレンダ.[配送パターンCD] IN (リスト.[配送パターンCD], 99999)
 AND 仕入先カレンダ.[日付] = リスト.[日付]
 LEFT JOIN [M_発注締時間] WITH(NOLOCK)
 ON [M_発注締時間].[仕入先CD] = 仕入先カレンダ.[仕入先CD]
 AND [M_発注締時間].[営業所CD] IN (0, 仕入先カレンダ.[仕入先営業所CD])
 AND [M_発注締時間].[企業CD] IN (0, 仕入先カレンダ.[企業CD])
 AND [M_発注締時間].[店舗CD] IN (0, 仕入先カレンダ.[店舗CD])
 AND [M_発注締時間].[配送ﾊﾟﾀｰﾝCD] IN (仕入先カレンダ.[配送パターンCD], 99999)
 AND [M_発注締時間].[当日納品区分] = 0
 AND ( [M_発注締時間].[発注日] = '9999/99/99' AND [M_発注締時間].[発注曜日] = DATEPART(WEEKDAY, 仕入先カレンダ.[発注日])
    OR [M_発注締時間].[発注日] <> '9999/99/99' AND [M_発注締時間].[発注日] = 仕入先カレンダ.[発注日]
     )
 AND NOT EXISTS
(SELECT * FROM [WM_配送締時間臨時設定_更新] AS 除外 WITH(NOLOCK)
 WHERE 除外.[作成日時] = :createDateTime_3
 AND 除外.[AspitId] = :aspitId_3
 AND 除外.[仕入先CD] = [M_発注締時間].[仕入先CD]
 AND 除外.[営業所CD] = [M_発注締時間].[営業所CD]
 AND 除外.[企業CD] = [M_発注締時間].[企業CD]
 AND 除外.[店舗CD] = [M_発注締時間].[店舗CD]
 AND 除外.[配送パターンCD] = [M_発注締時間].[配送ﾊﾟﾀｰﾝCD]
 AND 除外.[発注日] = [M_発注締時間].[発注日]
 AND 除外.[締時間] = ''
)
) AS TMP
 LEFT JOIN [M_仕入先営業所] WITH(NOLOCK)
 ON [M_仕入先営業所].[仕入先CD] = TMP.[仕入先CD]
 AND [M_仕入先営業所].[営業所CD] = TMP.[仕入先営業所CD]
 LEFT JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = TMP.[企業CD]
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = TMP.[企業CD]
 AND [M_店舗].[店舗CD] = TMP.[店舗CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = TMP.[企業CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = TMP.[仕入先CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 WHERE TMP.[優先度] = 1
 AND TMP.[締時間有無] = 0
 AND TMP.[配送パターン有無] = 1
 AND EXISTS
(SELECT * FROM [WM_配送締時間臨時設定_更新] AS 更新対象 WITH(NOLOCK)
 WHERE 更新対象.[作成日時] = :createDateTime_4
 AND 更新対象.[AspitId] = :aspitId_4
 AND 更新対象.[仕入先CD] = TMP.[仕入先CD]
 AND 更新対象.[営業所CD] IN (0, TMP.[仕入先営業所CD])
 AND 更新対象.[企業CD] IN (0, TMP.[企業CD])
 AND 更新対象.[店舗CD] IN (0, TMP.[店舗CD])
 AND 更新対象.[配送パターンCD] IN (TMP.[配送パターンCD], 99999)
 AND 更新対象.[発注日] = TMP.[発注日]
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime_1', $createDateTime);
        $stmt->bindStrValue('aspitId_1', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_2', $createDateTime);
        $stmt->bindStrValue('aspitId_2', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_3', $createDateTime);
        $stmt->bindStrValue('aspitId_3', $this->getAspitID());
        $stmt->bindStrValue('createDateTime_4', $createDateTime);
        $stmt->bindStrValue('aspitId_4', $this->getAspitID());
        //複数項目取得
        $data = $stmt->selectArrayData();
        //メッセージ生成
        return $this->getMessageForValidateExistShimeTime($data);
    }

    /**
     * 締時間の存在チェックの結果メッセージ取得処理
     *
     * @param array $errorList エラーリスト
     * @return string 結果メッセージ
     */
    private function getMessageForValidateExistShimeTime(array $errorList): string
    {
        if ($this->notEmpty($errorList)) {
            //NG
            $messageList = [];
            $dateList = [];
            foreach ($errorList as $item) {
                $target = $item['営業所名'];
                if ($item['企業名']) {
                    $target .= "／{$item['企業名']}";
                }
                if ($item['店舗名']) {
                    $target .= "／{$item['店舗名']}";
                }
                $target .= "（{$item['配送パターン名']}）";
                $messageList[] = "{$target}の{$item['納品日']}に配送設定が存在するため、{$item['発注日']}に締時間の設定が必要です。";
                $dateList[] = $item['発注日'];
            }
            return implode("\n", $messageList) . "\n" . implode("、", array_unique($dateList)) . "の締時間設定を削除できません。";
        }

        //OK
        return '';
    }

    //endregion

    //region 更新・削除処理での利用を想定したメソッド

    /**
     * 明細画面：「設定削除」によるレコード更新処理。
     *
     * TODO 未実装
     * TODO ワークにあるレコード削除
     *
     * - 「設定区分(休日/配送/締時間)・営業所・企業・店舗・配送パターン」違いで一括削除が可能であるため、ネストの深いループでSQLを発行する。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function deleteMeisai(array $requestData): int
    {
        //キー単位で対象日付をグルーピング
        //・後続の入力チェックのため、配送パターン毎に営業所CD、企業CD、店舗CDを抽出する。
        $groupList = array_reduce($requestData['checkRow'], function ($carry, $item) {
            //引継ぎ値からキー情報を取得
            $keyData = $this->getSplitKeyByRowKey($item);
            $key0 = $keyData['shiiresakiCode'];
            $key1 = $keyData['haisouPatternCode'];
            $key2 = $keyData['operation'];
            $key3 = $keyData['linkedEigyoshoCode'];
            $key4 = $keyData['kigyoCode'];
            $key5 = $keyData['tenpoCode'];

            if (!array_key_exists($key0, $carry)) {
                $carry[$key0] = [];
            }
            if (!array_key_exists($key1, $carry[$key0])) {
                $carry[$key0][$key1] = [
                    'eigyoshoList' => [],
                    'kigyoList'    => [],
                    'tenpoList'    => [],
                    'list'         => [],
                ];
            }
            if (!array_key_exists($key2, $carry[$key0][$key1]['list'])) {
                $carry[$key0][$key1]['list'][$key2] = [];
            }
            if (!array_key_exists($key3, $carry[$key0][$key1]['list'][$key2])) {
                $carry[$key0][$key1]['list'][$key2][$key3] = [];
            }
            if (!array_key_exists($key4, $carry[$key0][$key1]['list'][$key2][$key3])) {
                $carry[$key0][$key1]['list'][$key2][$key3][$key4] = [];
            }
            if (!array_key_exists($key5, $carry[$key0][$key1]['list'][$key2][$key3][$key4])) {
                $carry[$key0][$key1]['list'][$key2][$key3][$key4][$key5] = [];
            }
            $carry[$key0][$key1]['eigyoshoList'][] = $keyData['masterEigyoshoCode'];
            $carry[$key0][$key1]['kigyoList'][] = $keyData['kigyoCode'];
            $carry[$key0][$key1]['tenpoList'][] = $keyData['tenpoCode'];
            $carry[$key0][$key1]['list'][$key2][$key3][$key4][$key5][] = $keyData['targetDate'];
            return $carry;
        }, []);

        $count = 0;
        foreach ($groupList as $key0 => $key1List) {
            $shiiresakiCode = (string)$key0;
            foreach ($key1List as $key1 => $key2List) {
                $haisouPatternCode = (string)$key1;
                foreach ($key2List['list'] as $operation => $key3List) {
                    foreach ($key3List as $key3 => $key4List) {
                        $eigyoshoCode = (string)$key3;
                        foreach ($key4List as $key4 => $key5List) {
                            $kigyoCode = (string)$key4;
                            foreach ($key5List as $key5 => $dateList) {
                                $tenpoCode = (string)$key5;
                                $targetDateList = array_unique($dateList);
                                //-----------------
                                // 削除処理
                                //-----------------
                                switch ($operation) {
                                    case Tmf880Define::OPERATION_HOLIDAY:
                                    case Tmf880Define::OPERATION_HAISOU:
                                        //削除：M_発注締時間 -> M_仕入先ｶﾚﾝﾀﾞ
                                        $count += $this->deleteMHacchuShimeTimeAndMShiiresakiCalender($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList);
                                        break;
                                    case Tmf880Define::OPERATION_SHIME_TIME:
                                        //削除：M_発注締時間
                                        $count += $this->deleteMHacchuShimeTime($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList);
                                        break;
                                    default:
                                        //想定外エラー
                                        throw new AspitDatabaseUnexpectedException();
                                }
                            }
                        }
                    }
                }
                //-----------------
                // 入力チェック
                //-----------------
                $eigyoshoList = array_unique($key2List['eigyoshoList']);
                $kigyoList = array_unique($key2List['kigyoList']);
                $tenpoList = array_unique($key2List['tenpoList']);
                //不正な締時間の存在チェック
                $message = $this->validateExistIncorrectShimeTimeAndGetMessage($shiiresakiCode, $eigyoshoList, $kigyoList, $tenpoList, $haisouPatternCode);
                if ($this->notEmpty($message)) {
                    //チェックNGの場合、ロールバックさせる
                    throw new AspitException($message, CODE_UPDATE_FAILED);
                }
            }
        }

        return $count;
    }

    /**
     * 個別設定レイヤ：「更新」によるレコード更新処理。
     *
     * TODO 未実装
     * TODO ワークから転写
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function updateSingle(array $requestData, string $updateDateTime): int
    {
        //画面入力値
        $operation = $requestData['operation_loadLayer'];
        $holiday = $requestData['holiday_loadLayer'];
        $leadTime = $requestData['leadTime_loadLayer'];
        $shimeTime = $requestData['shimeTime_loadLayer'];

        //引継ぎ値からキー情報を取得
        $keyData = $this->getSplitKeyByRowKey($requestData['rowKey']);
        $shiiresakiCode = $keyData['shiiresakiCode'];
        $masterEigyoshoCode = $keyData['masterEigyoshoCode'];
        $linkedEigyoshoCode = $keyData['linkedEigyoshoCode'];
        $kigyoCode = $keyData['kigyoCode'];
        $tenpoCode = $keyData['tenpoCode'];
        $haisouPatternCode = $keyData['haisouPatternCode'];

        //対象日付を取得
        if ($operation === Tmf880Define::OPERATION_HOLIDAY) {
            //休日期間を考慮
            $targetDate = $keyData['targetDate'];
            $targetDateList = array_map(function ($i) use ($targetDate) {
                return date_create_immutable($targetDate)->modify("+$i day")->format(DateTimeUtility::DATE);
            }, range(0, $holiday - 1));
        } else {
            //キー情報より取得
            $targetDateList = [$keyData['targetDate']];
        }

        $count = 0;
        //----------------
        // 登録処理
        //----------------
        switch ($operation) {
            case Tmf880Define::OPERATION_HOLIDAY:
                //削除：M_発注締時間 -> M_仕入先ｶﾚﾝﾀﾞ
                $this->deleteMHacchuShimeTimeAndMShiiresakiCalender($shiiresakiCode, $linkedEigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList);

                //登録：M_仕入先ｶﾚﾝﾀﾞ
                $count += $this->insertMShiiresakiCalender_holiday($shiiresakiCode, $linkedEigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList, $updateDateTime);
                break;
            case Tmf880Define::OPERATION_HAISOU:
                //削除：M_発注締時間 -> M_仕入先ｶﾚﾝﾀﾞ
                $this->deleteMHacchuShimeTimeAndMShiiresakiCalender($shiiresakiCode, $linkedEigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList);

                //登録：M_仕入先ｶﾚﾝﾀﾞ -> M_発注締時間
                $count += $this->insertMShiiresakiCalender_haisou($shiiresakiCode, $linkedEigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList, $leadTime, $shimeTime, $updateDateTime);
                break;
            case Tmf880Define::OPERATION_SHIME_TIME:
                //削除：M_発注締時間
                $this->deleteMHacchuShimeTime($shiiresakiCode, $linkedEigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList);

                //登録：M_発注締時間
                $count += $this->insertMHacchuShimeTime($shiiresakiCode, $linkedEigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList, $shimeTime, $updateDateTime);
                break;
            default:
                //想定外エラー
                throw new AspitDatabaseUnexpectedException();
        }

        //-----------------
        // 入力チェック
        //-----------------
        //不正な締時間の存在チェック
        $message = $this->validateExistIncorrectShimeTimeAndGetMessage($shiiresakiCode, [$masterEigyoshoCode], [$kigyoCode], [$tenpoCode], $haisouPatternCode);
        if ($this->notEmpty($message)) {
            //チェックNGの場合、ロールバックさせる
            throw new AspitException($message, CODE_UPDATE_FAILED);
        }

        return $count;
    }

    /**
     * 個別設定レイヤ：「設定削除」によるレコード更新処理。
     *
     *  TODO 未実装
     *  TODO ワークにあるレコード削除
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function deleteSingle(array $requestData): int
    {
        //引継ぎ値からキー情報を取得
        $keyData = $this->getSplitKeyByRowKey($requestData['rowKey']);
        $operation = $keyData['operation'];
        $shiiresakiCode = $keyData['shiiresakiCode'];
        $masterEigyoshoCode = $keyData['masterEigyoshoCode'];
        $linkedEigyoshoCode = $keyData['linkedEigyoshoCode'];
        $kigyoCode = $keyData['kigyoCode'];
        $tenpoCode = $keyData['tenpoCode'];
        $haisouPatternCode = $keyData['haisouPatternCode'];

        //キー情報より取得
        $targetDateList = [$keyData['targetDate']];

        $count = 0;
        //----------------
        // 削除処理
        //----------------
        switch ($operation) {
            case Tmf880Define::OPERATION_HOLIDAY:
            case Tmf880Define::OPERATION_HAISOU:
                //削除：M_発注締時間 -> M_仕入先ｶﾚﾝﾀﾞ
                $count += $this->deleteMHacchuShimeTimeAndMShiiresakiCalender($shiiresakiCode, $linkedEigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList);
                break;
            case Tmf880Define::OPERATION_SHIME_TIME:
                //削除：M_発注締時間
                $count += $this->deleteMHacchuShimeTime($shiiresakiCode, $linkedEigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList);
                break;
            default:
                //想定外エラー
                throw new AspitDatabaseUnexpectedException();
        }

        //-----------------
        // 入力チェック
        //-----------------
        //不正な締時間の存在チェック
        $message = $this->validateExistIncorrectShimeTimeAndGetMessage($shiiresakiCode, [$masterEigyoshoCode], [$kigyoCode], [$tenpoCode], $haisouPatternCode);
        if ($this->notEmpty($message)) {
            //チェックNGの場合、ロールバックさせる
            throw new AspitException($message, CODE_UPDATE_FAILED);
        }

        return $count;
    }

    /**
     * 一括設定レイヤ：「更新」によるレコード更新処理。
     *
     * TODO 未実装
     * TODO ワークから転写
     *
     *  - 「営業所・企業・店舗」違いで一括更新が可能であるため、ネストの深いループでSQLを発行する。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function updateMultiple(array $requestData, string $updateDateTime): int
    {
        //画面入力値
        $operation = $requestData['operation_loadLayer'];
        $haisouPatternCode = $requestData['haisouPattern_loadLayer'];
        $holiday = $requestData['holiday_loadLayer'];
        $leadTime = $requestData['leadTime_loadLayer'];
        $shimeTime = $requestData['shimeTime_loadLayer'];

        //対象日付を取得
        if ($operation === Tmf880Define::OPERATION_HOLIDAY) {
            //休日期間を考慮
            $targetDateList = array_reduce($requestData['checkCell'], function ($carry, $date) use ($holiday) {
                for ($i = 0; $i < $holiday; $i++) {
                    $targetDate = date_create_immutable($date)->modify("+$i day")->format(DateTimeUtility::DATE);
                    if (!in_array($targetDate, $carry)) {
                        $carry[] = $targetDate;
                    }
                }
                return $carry;
            }, []);
        } else {
            //日付チェックボックスそのまま
            $targetDateList = $requestData['checkCell'];
        }

        //キー単位で店舗CDをグルーピング
        //・後続の入力チェックのため、仕入先CD毎に営業所CD、企業CD、店舗CDを抽出する。
        $groupList = array_reduce($requestData['checkSelection'], function ($carry, $item) {
            //引継ぎ値からキー情報を取得
            $keyData = $this->getSplitKeyBySelectionKey($item);
            $key0 = $keyData['shiiresakiCode'];
            $key1 = $keyData['linkedEigyoshoCode'];
            $key2 = $keyData['kigyoCode'];

            if (!array_key_exists($key0, $carry)) {
                $carry[$key0] = [
                    'eigyoshoList' => [],
                    'kigyoList'    => [],
                    'tenpoList'    => [],
                    'list'         => [],
                ];
            }
            if (!array_key_exists($key1, $carry[$key0]['list'])) {
                $carry[$key0]['list'][$key1] = [];
            }
            if (!array_key_exists($key2, $carry[$key0]['list'][$key1])) {
                $carry[$key0]['list'][$key1][$key2] = [];
            }
            $carry[$key0]['eigyoshoList'][] = $keyData['masterEigyoshoCode'];
            $carry[$key0]['kigyoList'][] = $keyData['kigyoCode'];
            $carry[$key0]['tenpoList'][] = $keyData['tenpoCode'];
            $carry[$key0]['list'][$key1][$key2][] = $keyData['tenpoCode'];
            return $carry;
        }, []);

        $count = 0;
        foreach ($groupList as $key0 => $key1List) {
            $shiiresakiCode = (string)$key0;
            foreach ($key1List['list'] as $key1 => $key2List) {
                $eigyoshoCode = (string)$key1;
                foreach ($key2List as $key2 => $key3List) {
                    $kigyoCode = (string)$key2;
                    foreach ($key3List as $tenpoCode) {
                        //----------------
                        // 登録処理
                        //----------------
                        switch ($operation) {
                            case Tmf880Define::OPERATION_HOLIDAY:
                                //削除：M_発注締時間 -> M_仕入先ｶﾚﾝﾀﾞ
                                $this->deleteMHacchuShimeTimeAndMShiiresakiCalender($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList);

                                //登録：M_仕入先ｶﾚﾝﾀﾞ
                                $count += $this->insertMShiiresakiCalender_holiday($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList, $updateDateTime);
                                break;
                            case Tmf880Define::OPERATION_HAISOU:
                                //削除：M_発注締時間 -> M_仕入先ｶﾚﾝﾀﾞ
                                $this->deleteMHacchuShimeTimeAndMShiiresakiCalender($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList);

                                //登録：M_仕入先ｶﾚﾝﾀﾞ -> M_発注締時間
                                $count += $this->insertMShiiresakiCalender_haisou($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList, $leadTime, $shimeTime, $updateDateTime);
                                break;
                            case Tmf880Define::OPERATION_SHIME_TIME:
                                //削除：M_発注締時間
                                $this->deleteMHacchuShimeTime($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList);

                                //登録：M_発注締時間
                                $count += $this->insertMHacchuShimeTime($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDateList, $shimeTime, $updateDateTime);
                                break;
                            default:
                                //想定外エラー
                                throw new AspitDatabaseUnexpectedException();
                        }
                    }
                }
            }
            //-----------------
            // 入力チェック
            //-----------------
            $eigyoshoList = array_unique($key1List['eigyoshoList']);
            $kigyoList = array_unique($key1List['kigyoList']);
            $tenpoList = array_unique($key1List['tenpoList']);
            //不正な締時間の存在チェック
            $message = $this->validateExistIncorrectShimeTimeAndGetMessage($shiiresakiCode, $eigyoshoList, $kigyoList, $tenpoList, $haisouPatternCode);
            if ($this->notEmpty($message)) {
                //チェックNGの場合、ロールバックさせる
                throw new AspitException($message, CODE_UPDATE_FAILED);
            }
        }

        return $count;
    }

    //endregion

    //region insertメソッドでの利用を想定したメソッド

    /**
     * [M_仕入先ｶﾚﾝﾀﾞ]の休日レコード登録処理。
     *
     * - トリガー（TR_配送変更_仕入先ｶﾚﾝﾀﾞ）が設定されている関係上、1件ずつの登録とする。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param array  $targetDateList    対象日付リスト
     * @param string $updateDateTime    更新日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertMShiiresakiCalender_holiday(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, array $targetDateList, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_仕入先ｶﾚﾝﾀﾞ]
([仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD]
,[休日区分]
,[日付]
,[納品日]
,[発注日]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(:shiiresakiCode
,:eigyoshoCode
,:kigyoCode
,:tenpoCode
,:haisouPatternCode
,0
,:targetDate
,''
,''
,:userId
,:updateDateTime
)
SQL;
        $count = 0;
        foreach ($targetDateList as $targetDate) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
            $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
            $stmt->bindStrValue('targetDate', $targetDate);
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);
            //登録処理
            $count += $stmt->executeSql();
        }
        return $count;
    }

    /**
     * [M_仕入先ｶﾚﾝﾀﾞ]の配送レコード登録処理。
     *
     * - トリガー（TR_配送変更_仕入先ｶﾚﾝﾀﾞ）が設定されている関係上、1件ずつの登録とする。
     * - 締時間が設定ありの場合、[M_発注締時間]も登録する
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param array  $targetDateList    対象日付リスト
     * @param string $leadTime          リードタイム
     * @param string $shimeTime         締時間
     * @param string $updateDateTime    更新日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertMShiiresakiCalender_haisou(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, array $targetDateList, string $leadTime, string $shimeTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_仕入先ｶﾚﾝﾀﾞ]
([仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD]
,[休日区分]
,[日付]
,[納品日]
,[発注日]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(:shiiresakiCode
,:eigyoshoCode
,:kigyoCode
,:tenpoCode
,:haisouPatternCode
,1
,:targetDate
,:nouhinDate
,:hacchuDate
,:userId
,:updateDateTime
)
SQL;
        $count = 0;
        foreach ($targetDateList as $targetDate) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
            $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
            $stmt->bindIntValue('kigyoCode', $kigyoCode);
            $stmt->bindIntValue('tenpoCode', $tenpoCode);
            $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
            $stmt->bindStrValue('targetDate', $targetDate);
            $stmt->bindStrValue('nouhinDate', $targetDate);
            $stmt->bindStrValue('hacchuDate', date_create_immutable($targetDate)->modify("-$leadTime day")->format(DateTimeUtility::DATE));
            $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
            $stmt->bindStrValue('updateDateTime', $updateDateTime);
            //登録処理
            $count += $stmt->executeSql();
            $stmt = NULL;
        }

        //締時間が設定なしの場合、M_発注締時間の登録はしない
        if ($shimeTime === '') {
            return $count;
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_発注締時間]
([仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD]
,[当日納品区分]
,[発注曜日]
,[発注日]
,[発注締時間]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 [仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD]
,0
,0
,[発注日]
,:shimeTime
,:userId
,:updateDateTime
 FROM [M_仕入先ｶﾚﾝﾀﾞ]
 WHERE [仕入先CD] = :shiiresakiCode
 AND [営業所CD] = :eigyoshoCode
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [休日区分] = 1
 AND [日付] IN (:targetDate)
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('shiiresakiCode', $shiiresakiCode);
        $parameterInfoList->addIntValue('eigyoshoCode', $eigyoshoCode);
        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        $parameterInfoList->addIntValue('haisouPatternCode', $haisouPatternCode);
        $parameterInfoList->addStrValue('shimeTime', $shimeTime);
        $parameterInfoList->addStrValue('userId', $this->getAspitSession()->logonUserId());
        $parameterInfoList->addStrValue('updateDateTime', $updateDateTime);

        $partsList = [];
        for ($idx = 0; $idx < count($targetDateList); $idx++) {
            $parameter = ":targetDate_" . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $parameterInfoList->addStrValue($parameter, $targetDateList[$idx]);
            $partsList[] = $parameter;
        }
        $sql = str_replace(':targetDate', implode(',', $partsList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //更新処理
        $stmt->executeSql();

        return $count;
    }

    /**
     * [M_発注締時間]のレコード登録処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param array  $targetDateList    対象日付リスト
     * @param string $shimeTime         締時間
     * @param string $updateDateTime    更新日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertMHacchuShimeTime(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, array $targetDateList, string $shimeTime, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_発注締時間]
([仕入先CD]
,[営業所CD]
,[企業CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD]
,[当日納品区分]
,[発注曜日]
,[発注日]
,[発注締時間]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :shiiresakiCode
,:eigyoshoCode
,:kigyoCode
,:tenpoCode
,:haisouPatternCode
,0
,0
,TMP.[発注日]
,:shimeTime
,:userId
,:updateDateTime
FROM (SELECT '' AS 発注日) AS TMP
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('shiiresakiCode', $shiiresakiCode);
        $parameterInfoList->addIntValue('eigyoshoCode', $eigyoshoCode);
        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        $parameterInfoList->addIntValue('haisouPatternCode', $haisouPatternCode);
        $parameterInfoList->addStrValue('shimeTime', $shimeTime);
        $parameterInfoList->addStrValue('userId', $this->getAspitSession()->logonUserId());
        $parameterInfoList->addStrValue('updateDateTime', $updateDateTime);

        $selectList = [];
        for ($idx = 0; $idx < count($targetDateList); $idx++) {
            $parameter = ":targetDate_" . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $parameterInfoList->addStrValue($parameter, $targetDateList[$idx]);
            $selectList[] = "SELECT $parameter AS 発注日";
        }
        $sql = str_replace("SELECT '' AS 発注日", implode(' UNION ALL ', $selectList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //更新処理
        return $stmt->executeSql();
    }

    //endregion

    //region deleteメソッドでの利用を想定したメソッド

    /**
     * [M_発注締時間]のレコード削除処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param array  $targetDateList    対象日付リスト
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMHacchuShimeTime(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, array $targetDateList): int
    {
        $sql = <<<SQL
DELETE FROM [M_発注締時間]
 WHERE [仕入先CD] = :shiiresakiCode
 AND [営業所CD] = :eigyoshoCode
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [発注日] IN (:targetDate)
 AND [発注曜日] = 0
 AND [当日納品区分] = 0
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('shiiresakiCode', $shiiresakiCode);
        $parameterInfoList->addIntValue('eigyoshoCode', $eigyoshoCode);
        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        $parameterInfoList->addIntValue('haisouPatternCode', $haisouPatternCode);

        $partsList = [];
        for ($idx = 0; $idx < count($targetDateList); $idx++) {
            $parameter = ":targetDate_" . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $parameterInfoList->addStrValue($parameter, $targetDateList[$idx]);
            $partsList[] = $parameter;
        }
        $sql = str_replace(':targetDate', implode(',', $partsList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [M_発注締時間]と[M_仕入先ｶﾚﾝﾀﾞ]のレコード削除処理。
     *
     * - [M_発注締時間]は[M_仕入先ｶﾚﾝﾀﾞ]に紐づいているので、[M_発注締時間]→[M_仕入先ｶﾚﾝﾀﾞ]の順で削除する
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param array  $targetDateList    対象日付リスト([M_仕入先ｶﾚﾝﾀﾞ].[日付])
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMHacchuShimeTimeAndMShiiresakiCalender(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, array $targetDateList): int
    {
        $sql = <<<SQL
DELETE FROM [M_発注締時間]
 WHERE [仕入先CD] = :shiiresakiCode
 AND [営業所CD] = :eigyoshoCode
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [発注曜日] = 0
 AND [当日納品区分] = 0
 AND EXISTS
(SELECT * FROM [M_仕入先ｶﾚﾝﾀﾞ]
 WHERE [M_仕入先ｶﾚﾝﾀﾞ].[仕入先CD] = [M_発注締時間].[仕入先CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[営業所CD] = [M_発注締時間].[営業所CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[企業CD] = [M_発注締時間].[企業CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[店舗CD] = [M_発注締時間].[店舗CD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] = [M_発注締時間].[配送ﾊﾟﾀｰﾝCD]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[発注日] = [M_発注締時間].[発注日]
 AND [M_仕入先ｶﾚﾝﾀﾞ].[日付] IN (:targetDate)
)
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('shiiresakiCode', $shiiresakiCode);
        $parameterInfoList->addIntValue('eigyoshoCode', $eigyoshoCode);
        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        $parameterInfoList->addIntValue('haisouPatternCode', $haisouPatternCode);

        $partsList = [];
        for ($idx = 0; $idx < count($targetDateList); $idx++) {
            $parameter = ":targetDate_" . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $parameterInfoList->addStrValue($parameter, $targetDateList[$idx]);
            $partsList[] = $parameter;
        }
        $sql = str_replace(':targetDate', implode(',', $partsList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //削除処理
        $stmt->executeSql();
        $stmt = NULL;

        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_仕入先ｶﾚﾝﾀﾞ]
 WHERE [仕入先CD] = :shiiresakiCode
 AND [営業所CD] = :eigyoshoCode
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [日付] IN (:targetDate)
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('shiiresakiCode', $shiiresakiCode);
        $parameterInfoList->addIntValue('eigyoshoCode', $eigyoshoCode);
        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        $parameterInfoList->addIntValue('haisouPatternCode', $haisouPatternCode);

        $partsList = [];
        for ($idx = 0; $idx < count($targetDateList); $idx++) {
            $parameter = ":targetDate_" . str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
            $parameterInfoList->addStrValue($parameter, $targetDateList[$idx]);
            $partsList[] = $parameter;
        }
        $sql = str_replace(':targetDate', implode(',', $partsList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //削除処理
        return $stmt->executeSql();
    }

    //endregion

    //region 不正な締時間チェック処理関連のメソッド群

    /**
     * 不正な締時間の存在チェックと結果メッセージ取得処理
     *
     * - updateまたはdelete時に使用する。
     * - ワークテーブル[WM_配送締時間設定_仕入先]をプロシージャで作成する。
     * - ワークテーブル[WM_配送締時間設定_仕入先]の登録内容をもとに不正な締時間の存在チェックを行う。
     * - ワークテーブル[WM_配送締時間設定_仕入先]は後続処理で不要なので、登録した分はデータ取得後に即レコード削除する。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param array  $eigyoshoList      営業所CDリスト
     * @param array  $kigyoList         企業CDリスト
     * @param array  $tenpoList         店舗CDリスト
     * @param string $haisouPatternCode 配送パターンCD
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function validateExistIncorrectShimeTimeAndGetMessage(string $shiiresakiCode, array $eigyoshoList, array $kigyoList, array $tenpoList, string $haisouPatternCode): string
    {
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //１．プロシージャ[PM_WM_配送締時間設定_仕入先作成]実行
        $this->executePMWMHaisouShimeTimeCreateShiiresaki($createDateTime, $shiiresakiCode, $eigyoshoList, $kigyoList, $tenpoList, $haisouPatternCode);
        //２．[WM_配送締時間設定_仕入先]取得（店舗名、配送パターン名、納品日の翌日）
        $data = $this->selectWMHaisouShimeTimeCreateShiiresaki($createDateTime);
        //３．[WM_配送締時間設定_仕入先]削除
        $this->deleteWMHaisouShimeTimeCreateShiiresaki($createDateTime);
        //４．メッセージ作成
        if ($this->notEmpty($data)) {
            $list = [];
            foreach ($data as $item) {
                $list[] = "{$item['店舗名']}（{$item['配送パターン名']}）の締時間が日付を跨いでいるため、受注日が納品日の翌日（{$item['納品日の翌日']}）になります。";
            }
            return implode("\n", $list) . "\n設定を見直してください。";
        } else {
            //OK
            return '';
        }
    }

    /**
     * プロシージャ[PM_WM_配送締時間設定_仕入先作成]の実行処理。
     *
     * @param string $createDateTime    作成日時
     * @param string $shiiresakiCode    仕入先CD
     * @param array  $eigyoshoList      営業所CDリスト
     * @param array  $kigyoList         企業CDリスト
     * @param array  $tenpoList         店舗CDリスト
     * @param string $haisouPatternCode 配送パターンCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePMWMHaisouShimeTimeCreateShiiresaki(string $createDateTime, string $shiiresakiCode, array $eigyoshoList, array $kigyoList, array $tenpoList, string $haisouPatternCode)
    {
        $sql = <<<SQL
EXECUTE [dbo].[PM_WM_配送締時間設定_仕入先作成]
 :createDateTime, :aspitId, :shiiresakiCode, :kigyoCodes, :eigyoshoCodes, :tenpoCodes, :haisouPatternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        if (!in_array(0, $kigyoList)) {
            $stmt->bindStrValue('kigyoCodes', implode(',', $kigyoList));
        } else {
            $stmt->bindStrValue('kigyoCodes', '');
        }
        if (!in_array(0, $eigyoshoList)) {
            $stmt->bindStrValue('eigyoshoCodes', implode(',', $eigyoshoList));
        } else {
            $stmt->bindStrValue('eigyoshoCodes', '');
        }
        if (!in_array(0, $tenpoList)) {
            $stmt->bindStrValue('tenpoCodes', implode(',', $tenpoList));
        } else {
            $stmt->bindStrValue('tenpoCodes', '');
        }
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [WM_配送締時間設定_仕入先]の取得処理。
     *
     * 不正データを取得するため、データ無しの場合を正常として扱う。
     *
     * @param string $createDateTime 作成日時
     * @return array 対象データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWMHaisouShimeTimeCreateShiiresaki(string $createDateTime): array
    {
        //発注日切替時間
        $dao = new MControlDao($this->info);
        $switchTime = $dao->selectData()['発注日切替時間'];

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_店舗].[店舗名称] AS 店舗名
,CASE [WM_配送締時間設定_仕入先].[配送ﾊﾟﾀｰﾝCD]
 WHEN 0 THEN '基本配送'
 WHEN 99999 THEN '全配送'
 ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
 END AS 配送パターン名
,CONVERT(VARCHAR, DATEADD(DAY, 1, [WM_配送締時間設定_仕入先].[納品日]), 111) AS [納品日の翌日]
 FROM [WM_配送締時間設定_仕入先] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [WM_配送締時間設定_仕入先].[企業CD]
 AND [M_店舗].[店舗CD] = [WM_配送締時間設定_仕入先].[店舗CD]
 LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = [WM_配送締時間設定_仕入先].[企業CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = [WM_配送締時間設定_仕入先].[仕入先CD]
 AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [WM_配送締時間設定_仕入先].[配送ﾊﾟﾀｰﾝCD]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [リードタイム] = 0
 AND [発注締時間] BETWEEN '00:00' AND :switchTime
 AND [納品日] <> '9999/99/99'
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('switchTime', $switchTime);
        //SQL実行
        return $stmt->selectArrayData();
    }

    /**
     * [WM_配送締時間設定_仕入先]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWMHaisouShimeTimeCreateShiiresaki(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_配送締時間設定_仕入先]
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

    //endregion
}
