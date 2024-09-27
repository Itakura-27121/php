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
use App\Common\Enum\Food\EnableFilter;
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
            return $carry + $item['設定件数'];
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
        $rowKey = $criteria['checkRow'][0];
        //更新・削除処理時のキー情報として引き継ぐ
        $data['rowKey'] = $rowKey;
        //キー配列取得
        $keyData = $this->getSplitKeyByRowKey($rowKey);
        $operation = $keyData['operation'];
        $shiiresakiCode = $keyData['shiiresakiCode'];
        $eigyoshoCode = $keyData['eigyoshoCode'];
        $kigyoCode = $keyData['kigyoCode'];
        $tenpoCode = $keyData['tenpoCode'];
        $haisouPatternCode = $keyData['haisouPatternCode'];
        $targetDate = $keyData['targetDate'];

        //取得項目の取得
        //・営業所名
        if ($eigyoshoCode > 0) {
            try {
                $sql = "SELECT [営業所略称] FROM [M_仕入先営業所] WITH(NOLOCK) WHERE [仕入先CD] = :shiiresakiCode AND [営業所CD] = :eigyoshoCode";
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
                $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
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
        if ($eigyoshoCode > 0) {
            $targetName = "{$eigyoshoCode}：$eigyoshoName";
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

        switch ($operation) {
            case Tmf880Define::OPERATION_HOLIDAY:
                $data['休日期間'] = $this->selectSingleData_holiday($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                $data['リードタイム'] = '0';
                $data['締時間'] = '';
                break;
            case Tmf880Define::OPERATION_HAISOU:
                $data['休日期間'] = '1';
                $data['リードタイム'] = $this->selectSingleData_leadTime($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                $data['締時間'] = $this->selectSingleData_shimeTimeByHaisou($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                break;
            case Tmf880Define::OPERATION_SHIME_TIME:
                $data['休日期間'] = '1';
                $data['リードタイム'] = '0';
                $data['締時間'] = $this->selectSingleData_shimeTime($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                break;
            default:
                //想定外エラー
                throw new AspitDatabaseUnexpectedException();
        }

        //画面表示用データを返却
        return $data;
    }

    /**
     * 休日期間取得処理。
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
            $data = $stmt->selectCaluculateFirst();
            //最大日数に変換
            if ($data > Tmf880Controller::HOLIDAY_MAX_DAYS) {
                $data = Tmf880Controller::HOLIDAY_MAX_DAYS;
            }
        } catch (AspitNoRecordException $e) {
            //初期値
            $data = 1;
        }

        return (string)$data;
    }

    /**
     * リードタイム取得処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param string $targetDate        対象日付
     * @return string リードタイム
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSingleData_leadTime(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, string $targetDate): string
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
            $data = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            //初期値
            $data = 0;
        }

        return (string)$data;
    }

    /**
     * 配送に紐づく締時間取得処理。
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
    private function selectSingleData_shimeTimeByHaisou(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, string $targetDate): string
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
            $data = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //初期値
            $data = '';
        }

        return $data;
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
            $data = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //初期値
            $data = '';
        }

        return $data;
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
                    'count'     => 0,
                    'rowList'   => [],
                    'kigyoList' => [],
                ];
                if ($isGetRowData) {
                    $rowData = $this->selectRowDataInSelection($key0, $key1, '0', '0', $haisouPattern, $targetDateFrom, $targetDateTo);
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
                $carry[$key1]['count'] += 1; //企業行分を加算
                if ($isGetRowData && $item['設定件数']) {
                    $rowData = $this->selectRowDataInSelection($key0, $key1, $key2, '0', $haisouPattern, $targetDateFrom, $targetDateTo);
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
                $carry[$key1]['count'] += 1; //店舗行分を加算
                if ($isGetRowData && $item['設定件数']) {
                    $rowData = $this->selectRowDataInSelection($key0, $key1, $key2, $key3, $haisouPattern, $targetDateFrom, $targetDateTo);
                    $carry[$key1]['kigyoList'][$key2]['tenpoList'][$key3]['rowList'] = $rowData;
                    $carry[$key1]['count'] += count($rowData);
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
SELECT DISTINCT
 TMP.[仕入先CD]
,TMP.[営業所CD]
,TMP.[企業CD]
,TMP.[店舗CD]
,CASE WHEN TMP.[営業所CD] > 0 THEN ISNULL([M_仕入先営業所].[営業所略称], '') ELSE '全営業所' END AS [営業所名]
,[M_企業].[企業略称] AS [企業名]
,[M_店舗].[店舗名称] AS [店舗名]
,(SELECT COUNT(*)
 FROM [M_仕入先ｶﾚﾝﾀﾞ] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = TMP.[仕入先CD]
 AND SUB.[営業所CD] = TMP.[営業所CD]
 AND SUB.[企業CD] IN (0, TMP.[企業CD])
 AND SUB.[店舗CD] IN (0, TMP.[店舗CD])
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_1
 AND SUB.[日付] >= :targetDateFrom_1
 AND SUB.[日付] <= :targetDateTo_1
) +
(SELECT COUNT(*)
 FROM [M_発注締時間] AS SUB WITH(NOLOCK)
 WHERE SUB.[仕入先CD] = TMP.[仕入先CD]
 AND SUB.[営業所CD] = TMP.[営業所CD]
 AND SUB.[企業CD] IN (0, TMP.[企業CD])
 AND SUB.[店舗CD] IN (0, TMP.[店舗CD])
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_2
 AND SUB.[発注日] >= :targetDateFrom_2
 AND SUB.[発注日] <= :targetDateTo_2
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
) AS [設定件数]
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
        $parameterInfoList->addStrValue('targetDateFrom_1', $criteria['targetDateFrom']);
        $parameterInfoList->addStrValue('targetDateFrom_2', $criteria['targetDateFrom']);
        $parameterInfoList->addStrValue('targetDateTo_1', $criteria['targetDateTo']);
        $parameterInfoList->addStrValue('targetDateTo_2', $criteria['targetDateTo']);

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
        } else {
            $sql = str_replace("AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_1", '', $sql);
            $sql = str_replace("AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_2", '', $sql);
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
    public function selectRowDataInSelection(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, string $targetDateFrom, string $targetDateTo): array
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
            $row['key'] = $this->getCombineKeyByRowKey($row['設定区分'], $shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $row['配送パターンCD'], $row['対象日付']);
            $row['設定区分表示'] = Tmf880Define::getOperationList123()[$row['設定区分']];
        }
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
     * @throws AspitDatabaseUnexpectedException 想定外のパラメータを検知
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
     * @throws AspitDatabaseUnexpectedException 想定外のパラメータを検知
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
        return [];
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
        return [];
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
        return [];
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
        //OK
        return [];
    }

    //endregion

    //region 更新・削除処理での利用を想定したメソッド

    /**
     * 明細画面：「設定削除」によるレコード更新処理。
     *
     *  TODO 未実装
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function deleteMeisai(array $requestData): int
    {
        $count = 0;
        //・チェックした設定済み行を１行ずつ削除
        foreach ($requestData['checkRow'] as $rowKey) {
            //引継ぎ値からキー情報を取得
            $keyData = $this->getSplitKeyByRowKey($rowKey);
            $shiiresakiCode = $keyData['shiiresakiCode'];
            $eigyoshoCode = $keyData['eigyoshoCode'];
            $kigyoCode = $keyData['kigyoCode'];
            $tenpoCode = $keyData['tenpoCode'];
            $haisouPatternCode = $keyData['haisouPatternCode'];
            $targetDate = $keyData['targetDate'];

            switch ($keyData['operation']) {
                case Tmf880Define::OPERATION_HOLIDAY:
                case Tmf880Define::OPERATION_HAISOU:
                    //①M_発注締時間の削除
                    $this->deleteMHacchuShimeTimeByHaisou($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                    //②M_仕入先ｶﾚﾝﾀﾞの削除
                    $count += $this->deleteMShiiresakiCalender($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                    break;
                case Tmf880Define::OPERATION_SHIME_TIME:
                    //M_発注締時間の削除
                    $count += $this->deleteMHacchuShimeTime($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                    break;
                default:
                    //想定外エラー
                    throw new AspitDatabaseUnexpectedException();
            }
        }

        //仕入先・配送パターンでグルーピングして後続の入力チェックを実施する
        $groupList = array_reduce($requestData['checkRow'], function ($carry, $item) {
            $keyData = $this->getSplitKeyByRowKey($item);
            $key1 = $keyData['shiiresakiCode'];
            $key2 = $keyData['haisouPatternCode'];
            if (!array_key_exists($key1, $carry)) {
                $carry[$key1] = [];
            }
            if (!array_key_exists($key2, $carry[$key1])) {
                $carry[$key1][$key2] = [
                    'eigyoshoCodeList' => [],
                    'kigyoCodeList'    => [],
                    'tenpoCodeList'    => [],
                ];
            }
            $carry[$key1][$key2]['kigyoCodeList'][] = $keyData['kigyoCode'];
            $carry[$key1][$key2]['eigyoshoCodeList'][] = $keyData['eigyoshoCode'];
            $carry[$key1][$key2]['tenpoCodeList'][] = $keyData['tenpoCode'];
            return $carry;
        }, []);

        //・不正な締時間の存在チェック
        foreach ($groupList as $shiiresakiCode => $haisouPatternList) {
            foreach ($haisouPatternList as $haisouPatternCode => $item) {
                $kigyoCodes = implode(',', array_unique($item['kigyoCodeList']));
                $eigyoshoCodes = implode(',', array_unique($item['eigyoshoCodeList']));
                $tenpoCodes = implode(',', array_unique($item['tenpoCodeList']));
                $message = $this->validateExistIncorrectShimeTimeAndGetMessage((string)$shiiresakiCode, $kigyoCodes, $eigyoshoCodes, $tenpoCodes, (string)$haisouPatternCode);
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
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function updateSingle(array $requestData, string $updateDateTime): int
    {
        //引継ぎ値からキー情報を取得
        $keyData = $this->getSplitKeyByRowKey($requestData['rowKey']);
        $shiiresakiCode = $keyData['shiiresakiCode'];
        $eigyoshoCode = $keyData['eigyoshoCode'];
        $kigyoCode = $keyData['kigyoCode'];
        $tenpoCode = $keyData['tenpoCode'];
        $haisouPatternCode = $keyData['haisouPatternCode'];
        $targetDate = $keyData['targetDate'];

        $count = 0;
        switch ($keyData['operation']) {
            case Tmf880Define::OPERATION_HOLIDAY:
                //TODO $requestData['holiday'] の日数分、休日区分=0で M_仕入先ｶﾚﾝﾀﾞ を登録
                //TODO 既に M_仕入先ｶﾚﾝﾀﾞ.休日区分=1 で登録ありの場合、休日区分=0で更新する
                $count += 1;
                break;
            case Tmf880Define::OPERATION_HAISOU:
                //TODO 発注日は、$keyData['targetDate'] - $requestData['leadTime']
                //TODO $requestData['shimeTime'] > '' のとき M_発注締時間 を登録
                $count += 1;
                break;
            case Tmf880Define::OPERATION_SHIME_TIME:
                //TODO M_発注締時間 を登録
                $count += 1;
                break;
            default:
                //想定外エラー
                throw new AspitDatabaseUnexpectedException();
        }

        //・不正な締時間の存在チェック
        $message = $this->validateExistIncorrectShimeTimeAndGetMessage($shiiresakiCode, $kigyoCode, $eigyoshoCode, $tenpoCode, $haisouPatternCode);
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
        $shiiresakiCode = $keyData['shiiresakiCode'];
        $eigyoshoCode = $keyData['eigyoshoCode'];
        $kigyoCode = $keyData['kigyoCode'];
        $tenpoCode = $keyData['tenpoCode'];
        $haisouPatternCode = $keyData['haisouPatternCode'];
        $targetDate = $keyData['targetDate'];

        $count = 0;
        switch ($keyData['operation']) {
            case Tmf880Define::OPERATION_HOLIDAY:
            case Tmf880Define::OPERATION_HAISOU:
                //①M_発注締時間の削除
                $this->deleteMHacchuShimeTimeByHaisou($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                //②M_仕入先ｶﾚﾝﾀﾞの削除
                $count += $this->deleteMShiiresakiCalender($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                break;
            case Tmf880Define::OPERATION_SHIME_TIME:
                //M_発注締時間の削除
                $count += $this->deleteMHacchuShimeTime($shiiresakiCode, $eigyoshoCode, $kigyoCode, $tenpoCode, $haisouPatternCode, $targetDate);
                break;
            default:
                //想定外エラー
                throw new AspitDatabaseUnexpectedException();
        }

        //・不正な締時間の存在チェック
        $message = $this->validateExistIncorrectShimeTimeAndGetMessage($shiiresakiCode, $kigyoCode, $eigyoshoCode, $tenpoCode, $haisouPatternCode);
        if ($this->notEmpty($message)) {
            //チェックNGの場合、ロールバックさせる
            throw new AspitException($message, CODE_UPDATE_FAILED);
        }

        return $count;
    }

    /**
     * 一括設定レイヤ：「更新」によるレコード更新処理。
     *
     *  TODO 未実装
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function updateMultiple(array $requestData, string $updateDateTime): int
    {
        //TODO どうするか検討中・・・
        foreach ($requestData['checkSelection'] as $selectionKey) {
            //引継ぎ値からキー情報を取得
            $keyData = $this->getSplitKeyByRowKey($selectionKey);
            $shiiresakiCode = $keyData['shiiresakiCode'];
            $eigyoshoCode = $keyData['eigyoshoCode'];
            $kigyoCode = $keyData['kigyoCode'];
            $tenpoCode = $keyData['tenpoCode'];

            foreach ($requestData['checkCell'] as $targetDate) {
                //TODO どうするか検討中・・・
            }
        }

        $count = 0;
        switch ($requestData['operation']) {
            case Tmf880Define::OPERATION_HOLIDAY:
                //TODO M_仕入先ｶﾚﾝﾀﾞの登録
                //TODO 休日期間分登録
                //TODO 対象日付が被る場合を考慮する
                //TODO １．全ての対象日付 に対し 休日期間 を加味した範囲を求める
                //TODO      2024/10/01 + 3日間 -> 2024/10/01,2024/10/02,2024/10/03
                //TODO      2024/10/03 + 3日間 -> 2024/10/03,2024/10/04,2024/10/05
                //TODO      2024/10/08 + 3日間 -> 2024/10/08,2024/10/09,2024/10/10
                //TODO ２．１をマージした日付を登録
                break;
            case Tmf880Define::OPERATION_HAISOU:
                //TODO M_仕入先ｶﾚﾝﾀﾞの登録
                if ($requestData['shimeTime'] > '') {
                    //TODO M_発注締時間の登録
                } else {
                    //TODO M_発注締時間の削除
                }
                break;
            case Tmf880Define::OPERATION_SHIME_TIME:
                //TODO M_発注締時間の登録
                break;
            default:
                //想定外エラー
                throw new AspitDatabaseUnexpectedException();
        }

        //TODO ・不正な締時間の存在チェック

        return $count;
    }

    //endregion

    //region insertメソッドでの利用を想定したメソッド

    /**
     * [M_仕入先ｶﾚﾝﾀﾞ]のレコード登録処理。
     *
     *  TODO 未実装
     *
     *  TODO 複数レコード登録する？
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ設定].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMShiiresakiCalender(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_仕入先ｶﾚﾝﾀﾞ]
([仕入先CD]
,[営業所CD]
,[店舗CD]
,[日付]
,[休日区分]
,[企業CD]
,[配送ﾊﾟﾀｰﾝCD]
,[発注日]
,[納品日]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(:shiiresakiCode
,:eigyoshoCode
,:tenpoCode
,:targetDate
,:holiday
,:kigyoCode
,:haisouPatternCode
,:hacchuDate
,:nouhinDate
,:userId
,:updateDateTime
)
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
     * [M_発注締時間]のレコード登録処理。
     *
     *  TODO 未実装
     *
     *  TODO 複数レコード登録する？
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [Z_プロトタイプ設定].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertMHacchuShimeTime(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_発注締時間]
([企業CD]
,[店舗CD]
,[仕入先CD]
,[営業所CD]
,[発注曜日]
,[発注日]
,[当日納品区分]
,[配送ﾊﾟﾀｰﾝCD]
,[発注締時間]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(:kigyoCode
,:tenpoCode
,:shiiresakiCode
,:eigyoshoCode
,0
,:targetDate
,0
,:haisouPatternCode
,:shimeTime
,:userId
,:updateDateTime
)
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

    //endregion

    //region deleteメソッドでの利用を想定したメソッド

    /**
     * [M_仕入先ｶﾚﾝﾀﾞ]のレコード削除処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param string $targetDate        対象日付
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteMShiiresakiCalender(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, string $targetDate): int
    {
        $sql = <<<SQL
DELETE FROM [M_仕入先ｶﾚﾝﾀﾞ]
 WHERE [仕入先CD] = :shiiresakiCode
 AND [営業所CD] = :eigyoshoCode
 AND [企業CD] = :kigyoCode
 AND [店舗CD] = :tenpoCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [日付] = :targetDate
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindIntValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [M_発注締時間]のレコード削除処理。
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param string $targetDate        対象日付
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteMHacchuShimeTime(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, string $targetDate): int
    {
        $sql = <<<SQL
DELETE FROM [M_発注締時間]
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
        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [M_発注締時間]のレコード削除処理。
     *
     * ・[M_仕入先ｶﾚﾝﾀﾞ].[発注日]に紐づくレコードの削除
     *
     * @param string $shiiresakiCode    仕入先CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $kigyoCode         企業CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param string $targetDate        対象日付([M_仕入先ｶﾚﾝﾀﾞ].[日付])
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteMHacchuShimeTimeByHaisou(string $shiiresakiCode, string $eigyoshoCode, string $kigyoCode, string $tenpoCode, string $haisouPatternCode, string $targetDate): int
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
 AND [M_仕入先ｶﾚﾝﾀﾞ].[日付] = :targetDate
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
     * @param string $kigyoCode         企業CD（カンマ区切り）
     * @param string $eigyoshoCode      営業所CD（カンマ区切り）
     * @param string $tenpoCode         店舗CD（カンマ区切り）
     * @param string $haisouPatternCode 配送パターンCD
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function validateExistIncorrectShimeTimeAndGetMessage(string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode): string
    {
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //１．プロシージャ[PM_WM_配送締時間設定_仕入先作成]実行
        $this->executePMWMHaisouShimeTimeCreateShiiresaki($createDateTime, $shiiresakiCode, $kigyoCode, $eigyoshoCode, $tenpoCode, $haisouPatternCode);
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
     * @param string $kigyoCode         企業CD
     * @param string $eigyoshoCode      営業所CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouPatternCode 配送パターンCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePMWMHaisouShimeTimeCreateShiiresaki(string $createDateTime, string $shiiresakiCode, string $kigyoCode, string $eigyoshoCode, string $tenpoCode, string $haisouPatternCode)
    {
        $sql = <<<SQL
EXECUTE [dbo].[PM_WM_配送締時間設定_仕入先作成]
 :createDateTime, :aspitId, :shiiresakiCode, :kigyoCode, :eigyoshoCode, :tenpoCode, :haisouPatternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('shiiresakiCode', $shiiresakiCode);
        $stmt->bindStrValue('kigyoCode', $kigyoCode);
        $stmt->bindStrValue('eigyoshoCode', $eigyoshoCode);
        $stmt->bindStrValue('tenpoCode', $tenpoCode);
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
,[M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] AS 配送パターン名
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
