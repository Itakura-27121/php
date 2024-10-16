<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\Food\LDownloadLogDao;
use App\Common\Dao\Food\LPreviewLogDao;
use App\Common\Dao\Food\MControlDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxChikuDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Master\Item\Tmfb80Define;
use App\Controller\Food\Master\Tmfb80Controller;
use DateTimeImmutable;

/**
 * 「配送部門用配送・締時間設定(臨時)」画面のDAOクラス。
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
 * @version  Rev 24.10.1  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
class Tmfb80Dao extends BaseAspitFoodDao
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
     * ログオン店舗が配送センターかのチェック処理。
     *
     * @return bool true:配送、false:本部または店舗
     * @throws AspitException DBエラー発生時
     */
    public function selectExistKigyoHaisouList(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
FROM [M_店舗]
WHERE [企業CD] = :kigyoCode
  AND [店舗CD] = :tenpoCode
  AND [店舗区分] = 2
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindStrValue('tenpoCode', $aspitSession->workBrcCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 配送基本設定済みチェック処理。
     *
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistHaisouSettingList(): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 1 *
FROM [M_配送部門用配送基本2014]
WHERE [企業CD] = :kigyoCode
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $aspitSession->workComCode());
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * 地区リストの存在チェック処理。
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistChikuList(array $criteria): bool
    {
        $dao = new SelectboxChikuDao($this->info);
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
     * 配送パターンセレクトボックス用データの取得処理。
     *
     * @return array 配送パターンセレクトボックス用データ
     * @throws AspitException DBエラー発生時
     */
    public function selectHaisouPatternList(): array
    {
        //選択無しを追加
        $data[''] = '選択無し';

        //SQL構築
        $sql = <<<SQL
SELECT
[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
FROM
[M_配送ﾊﾟﾀｰﾝ]
WHERE [企業CD] = :kigyoCode
  AND [配送部門CD] = 0
UNION ALL
SELECT
0
,'基本配送'
UNION ALL
SELECT
99999
,'全配送'
ORDER BY
 [配送ﾊﾟﾀｰﾝCD]
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $aspitSession->workComCode());
        //複数項目取得
        $data += $stmt->selectKeyValueData();

        return $data;
    }

    /**
     * 設定リストの取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        //TODO: 以下はログオン毎に1レコードになる値を取得するSQLのサンプルです
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_仕入先].[FDB使用区分]
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_仕入先] WITH(NOLOCK)
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_仕入先].[仕入先CD] = :kigyoCode
SQL;
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_企業].[決算日]
,[M_企業].[月度ﾌﾗｸﾞ]
,[M_企業修正].[終了店舗表示期間]
,CASE WHEN EXISTS (SELECT * FROM [M_中分類] WITH(NOLOCK) WHERE [M_中分類].[企業CD] = [M_企業].[企業CD])
 THEN 1
 ELSE 0
 END AS 中分類有無
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_企業] WITH(NOLOCK)
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [M_企業].[企業CD]
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_企業].[企業CD] = :kigyoCode
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region loadMeisaiでの利用を想定したメソッド

    /**
     * 検索結果件数取得処理。
     *
     * - 設定対象選択画面に表示する地区・店舗の件数を取得する
     * - 設定件数(M_配送ｶﾚﾝﾀﾞ、M_発注締時間配送)が最大表示件数を超えた場合、超過エラーとする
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
            return $carry + $item['地区設定件数'] + $item['店舗設定件数'];
        }, 0);
        if ($count > Tmfb80Controller::MEISAI_MAX_COUNT) {
            throw new AspitRecordLimitOverException(Tmfb80Controller::MEISAI_MAX_COUNT);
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
        $kigyoCode = $keyData['kigyoCode'];
        $masterChikuCode = $keyData['masterChikuCode'];
        $linkedChikuCode = $keyData['linkedChikuCode'];
        $tenpoCode = $keyData['tenpoCode'];
        $haisouBumonCode = $keyData['haisouBumonCode'];
        $haisouPatternCode = $keyData['haisouPatternCode'];
        $targetDate = $keyData['targetDate'];

        //取得項目の取得
        //・地区名
        if ($masterChikuCode > 0) {
            try {
                $sql = "SELECT [地区名称] FROM [M_地区] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [地区CD] = :chikuCode";
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindIntValue('kigyoCode', $kigyoCode);
                $stmt->bindIntValue('chikuCode', $masterChikuCode);
                //単一項目取得
                $chikuName = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //通常あり得ない
                $chikuName = '';
            }
        } else {
            $chikuName = '全地区';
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

        //・配送部門名
        $haisouBumonName = '';
        if ($haisouBumonCode > 0) {
            $haisouBumonName = $this->selectHaisouBumonData($haisouBumonCode);
        }
        $data['配送部門名'] = $haisouBumonName;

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
                    $sql = "SELECT [配送ﾊﾟﾀｰﾝ名称] FROM [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode";
                    //プリペアドステートメント
                    $stmt = $this->prepare($sql);
                    $stmt->bindIntValue('kigyoCode', $kigyoCode);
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
        //地区 + 店舗
        if ($masterChikuCode > 0) {
            $targetName = "{$masterChikuCode}：$chikuName";
        } else {
            //全地区の場合、コード表示なし
            $targetName = $chikuName;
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
            case Tmfb80Define::OPERATION_HOLIDAY:
                [$val1, $val2, $val3] = $this->selectSingleData_holiday($kigyoCode, $linkedChikuCode, $tenpoCode, $haisouBumonCode, $haisouPatternCode, $targetDate);
                break;
            case Tmfb80Define::OPERATION_HAISOU:
                [$val1, $val2, $val3] = $this->selectSingleData_haisou($kigyoCode, $linkedChikuCode, $tenpoCode, $haisouBumonCode, $haisouPatternCode, $targetDate);
                break;
            case Tmfb80Define::OPERATION_SHIME_TIME:
                [$val1, $val2, $val3] = $this->selectSingleData_shimeTime($kigyoCode, $linkedChikuCode, $tenpoCode, $haisouBumonCode, $haisouPatternCode, $targetDate);
                break;
            default:
                //想定外エラー
                throw new AspitDatabaseUnexpectedException();
        }
        $data['休日期間'] = $val1;
        $data['リードタイム'] = $val2;
        $data['締時間'] = $val3;

        //画面表示用データを返却
        return $data;
    }

    /**
     * 配送部門名取得処理。
     *
     * @param string $haisouBumonCode 配送部門CD
     * @return string 配送部門名
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHaisouBumonData(string $haisouBumonCode): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [店舗名称]
FROM [M_店舗] WITH(NOLOCK)
WHERE [企業CD] = :workComCode
 AND [店舗CD] = :haisouBumonCode
 AND [店舗区分] = 2
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        try {
            //単一項目取得
            $haisouBumonName = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //初期値を採用
            $haisouBumonName = '';
        }

        return $haisouBumonName;
    }

    /**
     * 個別設定：休日情報取得処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param string $targetDate        対象日付
     * @return array [休日期間, リードタイム, 締時間]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSingleData_holiday(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, string $targetDate): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*) AS 休日期間
 FROM
(SELECT
 [納品日]
,ROW_NUMBER() OVER (ORDER BY [納品日]) - 1 AS 行番号
 FROM [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [納品日] >= :targetDate_1
 AND [発注日] = ''
) AS TMP
WHERE DATEDIFF(DAY, :targetDate_2, TMP.[納品日]) = TMP.[行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        $stmt->bindStrValue('targetDate_1', $targetDate);
        $stmt->bindStrValue('targetDate_2', $targetDate);
        //数値型単一項目取得
        try {
            $holiday = $stmt->selectCaluculateFirst();
            //最大日数に変換
            if ($holiday > Tmfb80Controller::HOLIDAY_MAX_DAYS) {
                $holiday = Tmfb80Controller::HOLIDAY_MAX_DAYS;
            }
        } catch (AspitNoRecordException $e) {
            //初期値
            $holiday = 1;
        }
        //[休日期間, リードタイム(初期値), 締時間(初期値)]
        return [(string)$holiday, '0', ''];
    }

    /**
     * 個別設定：配送情報取得処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param string $targetDate        対象日付
     * @return array [休日期間, リードタイム, 締時間]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSingleData_haisou(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, string $targetDate): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DATEDIFF(DAY, [発注日], [納品日])
 FROM [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [納品日] = :targetDate
 AND [発注日] <> ''
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        //数値型単一項目取得
        try {
            $leadTime = $stmt->selectCaluculateFirst();
            //最大日数に変換
            if ($leadTime > Tmfb80Controller::LEAD_TIME_MAX_DAYS) {
                $leadTime = Tmfb80Controller::LEAD_TIME_MAX_DAYS;
            }
        } catch (AspitNoRecordException $e) {
            //初期値
            $leadTime = 0;
        }

        //SQL構築
        $sql = <<<SQL
SELECT [発注締時間]
 FROM [M_発注締時間配送] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [発注曜日] = 0
 AND [当日納品区分] = 0
 AND EXISTS
(SELECT * FROM [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [M_配送ｶﾚﾝﾀﾞ].[企業CD] = [M_発注締時間配送].[企業CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[地区CD] = [M_発注締時間配送].[地区CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[店舗CD] = [M_発注締時間配送].[店舗CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[配送部門CD] = [M_発注締時間配送].[配送部門CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] = [M_発注締時間配送].[配送ﾊﾟﾀｰﾝCD]
 AND [M_配送ｶﾚﾝﾀﾞ].[発注日] = [M_発注締時間配送].[発注日]
 AND [M_配送ｶﾚﾝﾀﾞ].[納品日] = :targetDate
 AND [M_配送ｶﾚﾝﾀﾞ].[発注日] <> ''
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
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
        return ['1', (string)$leadTime, $shimeTime];
    }

    /**
     * 締時間取得処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param string $targetDate        対象日付
     * @return array [休日期間, リードタイム, 締時間]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSingleData_shimeTime(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, string $targetDate): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT [発注締時間]
 FROM [M_発注締時間配送] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [発注日] = :targetDate
 AND [発注曜日] = 0
 AND [当日納品区分] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        $stmt->bindStrValue('targetDate', $targetDate);
        //単一項目取得
        try {
            $shimeTime = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //初期値
            $shimeTime = '';
        }
        //[休日期間(初期値), リードタイム(初期値), 締時間]
        return ['1', '0', $shimeTime];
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
        //   'text'    => 地区名,
        //   'rowList' => [M_配送ｶﾚﾝﾀﾞ, M_発注締時間配送],
        //     'tenpoList' => [
        //       'key'     => 設定対象キー,
        //       'text'    => 店舗名,
        //       'rowList' => [M_配送ｶﾚﾝﾀﾞ, M_発注締時間配送],
        //     ]
        //  ]
        //];
        return array_reduce($data, function ($carry, $item) use ($criteria) {
            //検索条件
            $haisouBumon = substr($criteria['haisouBumon'], -4);
            $haisouPattern = $criteria['haisouPattern'];
            $targetDateFrom = $criteria['targetDateFrom'];
            $targetDateTo = $criteria['targetDateTo'];
            //設定済み行は、明細画面から読み込まれたとき表示する
            $isGetRowData = $criteria['loadTypeFrom'] === Tmfb80Define::LOAD_TYPE_MEISAI;

            $key0 = $item['企業CD'];
            $key1 = $item['地区CD'];
            $key2 = $item['店舗CD'];
            if (!array_key_exists($key1, $carry)) {
                $carry[$key1] = [
                    'key'       => $this->getCombineKeyBySelectionKey($key0, $key1, '0', $haisouBumon),
                    'text'      => $item['地区CD'] > 0 ? "{$item['地区CD']}：{$item['地区名']}" : $item['地区名'],
                    'rowList'   => [],
                    'tenpoList' => [],
                ];
                if ($isGetRowData && $item['地区設定件数']) {
                    $rowData = $this->selectRowDataInSelection($key0, $key1, '0', $haisouBumon, $haisouPattern, $targetDateFrom, $targetDateTo);
                    foreach ($rowData as &$row) {
                        $row['key'] = $this->getCombineKeyByRowKey($row['設定区分'], $key0, $key1, '0', $haisouBumon, $row['配送パターンCD'], $row['対象日付']);
                    }
                    $carry[$key1]['rowList'] = $rowData;
                }
            }
            if ($item['店舗表示有無'] && !array_key_exists($key2, $carry[$key1]['tenpoList'])) {
                $carry[$key1]['tenpoList'][$key2] = [
                    'key'     => $this->getCombineKeyBySelectionKey($key0, $key1, $key2, $haisouBumon),
                    'text'    => "{$item['店舗CD']}：{$item['店舗名']}",
                    'rowList' => [],
                ];
                if ($isGetRowData && $item['店舗設定件数']) {
                    $rowData = $this->selectRowDataInSelection($key0, '0', $key2, $haisouBumon, $haisouPattern, $targetDateFrom, $targetDateTo);
                    foreach ($rowData as &$row) {
                        $row['key'] = $this->getCombineKeyByRowKey($row['設定区分'], $key0, $key1, $key2, $haisouBumon, $row['配送パターンCD'], $row['対象日付']);
                    }
                    $carry[$key1]['tenpoList'][$key2]['rowList'] = $rowData;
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
 TMP.[企業CD]
,TMP.[地区CD]
,TMP.[店舗CD]
,CASE WHEN TMP.[地区CD] > 0 THEN ISNULL([M_地区].[地区名称], '') ELSE '全地区' END AS [地区名]
,[M_店舗].[店舗名称] AS [店舗名]
,TMP.[店舗表示有無]
,(SELECT COUNT(*) FROM [M_配送ｶﾚﾝﾀﾞ] AS SUB WITH(NOLOCK)
 WHERE SUB.[企業CD] = TMP.[企業CD]
 AND SUB.[配送部門CD] = :haisouBumon_1
 AND SUB.[地区CD] = TMP.[地区CD]
 AND SUB.[店舗CD] = 0
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_1
 AND SUB.[納品日] >= 対象期間.[日付FROM]
 AND SUB.[納品日] <= 対象期間.[日付TO]
) +
(SELECT COUNT(*) FROM [M_発注締時間配送] AS SUB WITH(NOLOCK)
 WHERE SUB.[企業CD] = TMP.[企業CD]
 AND SUB.[配送部門CD] = :haisouBumon_2
 AND SUB.[地区CD] = TMP.[地区CD]
 AND SUB.[店舗CD] = 0
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_2
 AND SUB.[発注日] >= 対象期間.[日付FROM]
 AND SUB.[発注日] <= 対象期間.[日付TO]
 AND SUB.[発注曜日] = 0
 AND SUB.[当日納品区分] = 0
 AND NOT EXISTS
(SELECT * FROM [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [M_配送ｶﾚﾝﾀﾞ].[企業CD] = SUB.[企業CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[配送部門CD] = SUB.[配送部門CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[地区CD] = SUB.[地区CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[店舗CD] = SUB.[店舗CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] = SUB.[配送ﾊﾟﾀｰﾝCD]
 AND [M_配送ｶﾚﾝﾀﾞ].[発注日] = SUB.[発注日]
 AND [M_配送ｶﾚﾝﾀﾞ].[発注日] <> ''
)
) AS [地区設定件数]
,CASE WHEN TMP.[店舗表示有無] = 0 THEN 0 ELSE
(SELECT COUNT(*) FROM [M_配送ｶﾚﾝﾀﾞ] AS SUB WITH(NOLOCK)
 WHERE SUB.[企業CD] = TMP.[企業CD]
 AND SUB.[配送部門CD] = :haisouBumon_3
 AND SUB.[地区CD] = 0
 AND SUB.[店舗CD] = TMP.[店舗CD]
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_3
 AND SUB.[納品日] >= 対象期間.[日付FROM]
 AND SUB.[納品日] <= 対象期間.[日付TO]
) +
(SELECT COUNT(*) FROM [M_発注締時間配送] AS SUB WITH(NOLOCK)
 WHERE SUB.[企業CD] = TMP.[企業CD]
 AND SUB.[配送部門CD] = :haisouBumon_4
 AND SUB.[地区CD] = 0
 AND SUB.[店舗CD] = TMP.[店舗CD]
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_4
 AND SUB.[発注日] >= 対象期間.[日付FROM]
 AND SUB.[発注日] <= 対象期間.[日付TO]
 AND SUB.[発注曜日] = 0
 AND SUB.[当日納品区分] = 0
 AND NOT EXISTS
(SELECT * FROM [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [M_配送ｶﾚﾝﾀﾞ].[企業CD] = SUB.[企業CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[配送部門CD] = SUB.[配送部門CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[地区CD] = SUB.[地区CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[企業CD] = SUB.[企業CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[店舗CD] = SUB.[店舗CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] = SUB.[配送ﾊﾟﾀｰﾝCD]
 AND [M_配送ｶﾚﾝﾀﾞ].[発注日] = SUB.[発注日]
 AND [M_配送ｶﾚﾝﾀﾞ].[発注日] = ''
)
) END AS [店舗設定件数]
 FROM
(SELECT
 [M_地区].[企業CD]
,0 AS [地区CD]
,[M_店舗].[店舗CD]
,CASE WHEN EXISTS
(SELECT * FROM [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
  ON [M_配送ｶﾚﾝﾀﾞ].[企業CD] = [M_店舗].[企業CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[店舗CD] = [M_店舗].[店舗CD]
 LEFT JOIN [M_地区] WITH(NOLOCK)
  ON [M_店舗].[企業CD] = [M_地区].[企業CD]
 AND [M_店舗].[地区CD] = [M_地区].[地区CD]
) THEN 0 ELSE 1 END AS 店舗表示有無
 FROM [M_地区] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_地区].[企業CD]
 AND [M_店舗].[地区CD] = [M_地区].[地区CD]
UNION ALL
 SELECT
 [企業CD]
,[地区CD]
,[店舗CD]
,1 AS 店舗表示有無
 FROM [M_店舗] WITH(NOLOCK)
) AS TMP
 INNER JOIN [M_地区] WITH(NOLOCK)
 ON [M_地区].[企業CD] = :workComCode
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_地区].[企業CD]
 AND [M_店舗].[店舗CD] = TMP.[店舗CD]
 CROSS JOIN
(SELECT :targetDateFrom AS [日付FROM], :targetDateTo AS [日付TO]) AS 対象期間
 WHERE [TMP].[地区CD] IN(0, M_地区.[地区CD])
   AND EXISTS
(SELECT * FROM (SELECT 0 AS 企業CD, 0 AS 店舗CD) AS 店舗サブクエリ
 WHERE 店舗サブクエリ.[企業CD] = TMP.[企業CD]
 AND 店舗サブクエリ.[店舗CD] = TMP.[店舗CD]
)
AND M_店舗.[店舗CD] <> :haisouBumon_5
SQL;
        $aspitSession = $this->getAspitSession();
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('workComCode', $aspitSession->workComCode());
        $parameterInfoList->addStrValue('targetDateFrom', $criteria['targetDateFrom']);
        $parameterInfoList->addStrValue('targetDateTo', $criteria['targetDateTo']);

        //店舗サブクエリの絞り込み
        $subQuery = $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], "prefix");
        $sql = str_replace('SELECT 0 AS 企業CD, 0 AS 店舗CD', $subQuery, $sql);

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //--------------------
        // 地区名
        //--------------------
        if (!in_array(0, $criteria['chiku'])) {
            $partsList = [];
            for ($idx = 0; $idx < count($criteria['chiku']); $idx++) {
                $parameter = ':chikuCode_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                $chikuCode = substr($criteria['chiku'][$idx], -4);
                $parameterInfoList->addStrValue($parameter, $chikuCode);
                $partsList[] = $parameter;
            }
            $sql .= " AND TMP.[地区CD] IN (" . implode(',', $partsList) . ')';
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
        // 配送部門名
        //--------------------
        if ($criteria['haisouBumon'] > '') {
            $criteria['haisouBumon'] = substr($criteria['haisouBumon'], -4);
            $parameterInfoList->addIntValue('haisouBumon_1', $criteria['haisouBumon']);
            $parameterInfoList->addIntValue('haisouBumon_2', $criteria['haisouBumon']);
            $parameterInfoList->addIntValue('haisouBumon_3', $criteria['haisouBumon']);
            $parameterInfoList->addIntValue('haisouBumon_4', $criteria['haisouBumon']);
            $parameterInfoList->addIntValue('haisouBumon_5', $criteria['haisouBumon']);
        }

        //--------------------
        // 配送パターン名
        //--------------------
        if ($criteria['haisouPattern'] > '') {
            $parameterInfoList->addIntValue('haisouPattern_1', $criteria['haisouPattern']);
            $parameterInfoList->addIntValue('haisouPattern_2', $criteria['haisouPattern']);
            $parameterInfoList->addIntValue('haisouPattern_3', $criteria['haisouPattern']);
            $parameterInfoList->addIntValue('haisouPattern_4', $criteria['haisouPattern']);
        } else {
            $sql = str_replace("AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_1", '', $sql);
            $sql = str_replace("AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_2", '', $sql);
            $sql = str_replace("AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_3", '', $sql);
            $sql = str_replace("AND SUB.[配送ﾊﾟﾀｰﾝCD] = :haisouPattern_4", '', $sql);
        }

        //--------------------
        // 順序
        //--------------------
        $sql .= ' ORDER BY TMP.[地区CD], TMP.[店舗CD] ';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], "prefix");
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 休日・追加配送・締時間の取得処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param string $targetDateFrom    対象日付From
     * @param string $targetDateTo      対象日付To
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectRowDataInSelection(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, string $targetDateFrom, string $targetDateTo): array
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
 ELSE [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
 END AS 配送パターン名
,TMP.[納品日]
,TMP.[発注日]
,TMP.[締時間]
 FROM
(SELECT
 {$def(Tmfb80Define::OPERATION_HOLIDAY)} AS [設定区分]
,[企業CD]
,[配送部門CD]
,[地区CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD] AS [配送パターンCD]
,[納品日] AS [対象日付]
,[納品日] AS [納品日]
,'' AS [発注日]
,'' AS [締時間]
,1 AS ソート用
 FROM [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [発注日] = ''
 UNION ALL
SELECT
 {$def(Tmfb80Define::OPERATION_HAISOU)} AS [設定区分]
,[企業CD]
,[配送部門CD]
,[地区CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD] AS [配送パターンCD]
,[納品日] AS [対象日付]
,[納品日]
,ISNULL([発注日], '') AS [発注日]
,ISNULL((SELECT [発注締時間]
 FROM [M_発注締時間配送] AS SUB WITH(NOLOCK)
 WHERE SUB.[企業CD] = [M_配送ｶﾚﾝﾀﾞ].[企業CD]
 AND SUB.[配送部門CD] = [M_配送ｶﾚﾝﾀﾞ].[配送部門CD]
 AND SUB.[地区CD] = [M_配送ｶﾚﾝﾀﾞ].[地区CD]
 AND SUB.[店舗CD] = [M_配送ｶﾚﾝﾀﾞ].[店舗CD]
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = [M_配送ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD]
 AND SUB.[発注日] = [M_配送ｶﾚﾝﾀﾞ].[発注日]
 AND SUB.[発注曜日] = 0
 AND SUB.[当日納品区分] = 0
), '') AS [締時間]
,1 AS ソート用
FROM [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [発注日] <> ''
UNION ALL
SELECT
 {$def(Tmfb80Define::OPERATION_SHIME_TIME)} AS [設定区分]
,[企業CD]
,[配送部門CD]
,[地区CD]
,[店舗CD]
,[配送ﾊﾟﾀｰﾝCD] AS [配送パターンCD]
,[発注日] AS [対象日付]
,'' AS [納品日]
,[発注日]
,[発注締時間] AS [締時間]
,2 AS ソート用
 FROM [M_発注締時間配送] WITH(NOLOCK)
 WHERE [発注曜日] = 0
 AND [当日納品区分] = 0
 AND NOT EXISTS
(SELECT * FROM [M_配送ｶﾚﾝﾀﾞ] AS SUB WITH(NOLOCK)
 WHERE SUB.[企業CD] = [M_発注締時間配送].[企業CD]
 AND SUB.[配送部門CD] = [M_発注締時間配送].[配送部門CD]
 AND SUB.[地区CD] = [M_発注締時間配送].[地区CD]
 AND SUB.[店舗CD] = [M_発注締時間配送].[店舗CD]
 AND SUB.[配送ﾊﾟﾀｰﾝCD] = [M_発注締時間配送].[配送ﾊﾟﾀｰﾝCD]
 AND SUB.[発注日] = [M_発注締時間配送].[発注日]
 AND SUB.[発注日] <> ''
)
) AS TMP
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = TMP.[企業CD]
 AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = TMP.[配送ﾊﾟﾀｰﾝCD]
 WHERE TMP.[企業CD] = :kigyoCode
 AND TMP.[配送部門CD] = :haisouBumonCode
 AND TMP.[地区CD] = :chikuCode
 AND TMP.[店舗CD] = :tenpoCode
 AND TMP.[配送パターンCD] = :haisouPatternCode
 AND TMP.[対象日付] >= :targetDateFrom
 AND TMP.[対象日付] <= :targetDateTo
 ORDER BY TMP.ソート用, TMP.[対象日付], TMP.[配送パターンCD]
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        $parameterInfoList->addIntValue('haisouBumonCode', $haisouBumonCode);
        $parameterInfoList->addIntValue('chikuCode', $chikuCode);
        $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        $parameterInfoList->addStrValue('targetDateFrom', $targetDateFrom);
        $parameterInfoList->addStrValue('targetDateTo', $targetDateTo);
        if ($haisouPatternCode !== "") {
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
            $row['設定区分表示'] = Tmfb80Define::getOperationList123()[$row['設定区分']];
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
     *                    kigyoCode        :企業CD,
     *                    masterChikuCode  :地区CD（マスタテーブルに登録されている地区CD）,
     *                    linkedChikuCode  :地区CD（トランザクションテーブルに登録する地区CD）,
     *                    tenpoCode        :店舗CD,
     *                    haisouBumonCode  :配送部門CD,
     *                    ]
     * @throws AspitDatabaseUnexpectedException 想定外のパラメータを検知
     */
    private function getSplitKeyBySelectionKey(string $key): array
    {
        //企業CD + 地区CD  + 店舗CD + 配送部門CD
        $lengths = [8, 4, 4, 4];
        $result = $this->split($key, $lengths);
        return [
            'kigyoCode'       => (string)intval($result[0]),
            'masterChikuCode' => (string)intval($result[1]),
            'linkedChikuCode' => $result[3] > 0 ? '0' : (string)intval($result[1]),
            'tenpoCode'       => (string)intval($result[2]),
            'haisouBumonCode' => (string)intval($result[3]),
        ];
    }

    /**
     * キー配列を設定対象キーに変換する処理。
     *
     * - 0:企業CD
     * - 1:地区CD
     * - 3:店舗CD
     * - 2:配送部門CD
     *
     * @param string $key0 企業CD
     * @param string $key1 地区CD
     * @param string $key2 店舗CD
     * @param string $key3 配送部門CD
     * @return string キー文字列
     */
    private function getCombineKeyBySelectionKey(string $key0, string $key1, string $key2, string $key3): string
    {
        //企業CD + 地区CD  + 店舗CD + 配送部門CD
        $parts = [$key0, $key1, $key2, $key3];
        $lengths = [8, 4, 4, 4];
        return $this->combine($parts, $lengths);
    }

    /**
     * 設定済みキーをキー配列に変換する処理。
     *
     * @param string $key 設定済みキー
     * @return array キー配列 [
     *                    operation          :設定区分,
     *                    kigyoCode          :企業CD,
     *                    masterChikuCode    :地区CD（マスタテーブルに登録されている地区CD）,
     *                    linkedChikuCode    :地区CD（トランザクションテーブルに登録する地区CD）,
     *                    tenpoCode          :店舗CD,
     *                    haisouBumonCode    :配送部門CD,
     *                    haisouPatternCode  :配送パターンCD,
     *                    targetDate         :対象日付（yyyy/MM/dd）,
     *                    ]
     * @throws AspitDatabaseUnexpectedException 想定外のパラメータを検知
     */
    public function getSplitKeyByRowKey(string $key): array
    {
        //設定区分 + 企業CD + 地区CD + 店舗CD + 配送部門CD + 配送パターンCD + 対象日付(Ymd)
        $lengths = [1, 8, 4, 4, 4, 5, 8];
        $result = $this->split($key, $lengths);
        return [
            'operation'         => $result[0],
            'kigyoCode'         => (string)intval($result[1]),
            'masterChikuCode'   => (string)intval($result[2]),
            'linkedChikuCode'   => $result[4] > 0 ? '0' : (string)intval($result[2]),
            'tenpoCode'         => (string)intval($result[3]),
            'haisouBumonCode'   => (string)intval($result[4]),
            'haisouPatternCode' => (string)intval($result[5]),
            'targetDate'        => date_create_immutable($result[6])->format(DateTimeUtility::DATE),
        ];
    }

    /**
     * キー配列を設定済みキーに変換する処理。
     *
     * - 0:設定区分
     * - 1:企業CD
     * - 2:地区CD
     * - 3:店舗CD
     * - 4:配送部門CD
     * - 5:配送パターンCD
     * - 6:対象日付(Ymd)
     *
     * @param string $key0 設定区分
     * @param string $key1 企業CD
     * @param string $key2 地区CD
     * @param string $key3 店舗CD
     * @param string $key4 配送部門CD
     * @param string $key5 配送パターンCD
     * @param string $key6 対象日付
     * @return string キー文字列
     */
    private function getCombineKeyByRowKey(string $key0, string $key1, string $key2, string $key3, string $key4, string $key5, string $key6): string
    {
        //設定区分 + 企業CD + 地区CD  + 店舗CD + 配送部門CD + 配送パターンCD + 対象日付(Ymd)
        $parts = [$key0, $key1, $key2, $key3, $key4, $key5, date_create_immutable($key6)->format('Ymd')];
        $lengths = [1, 8, 4, 4, 4, 5, 8];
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
     * 休日期間リスト取得処理。
     *
     * @return array 休日期間リスト
     */
    public function selectHolidayPeriodList(): array
    {
        $options = [];
        for ($i = 1; $i <= Tmfb80Controller::HOLIDAY_MAX_DAYS; $i++) {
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
        for ($i = 0; $i <= Tmfb80Controller::LEAD_TIME_MAX_DAYS; $i++) {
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

    //region ワーク操作での利用を想定したメソッド

    /**
     * 明細画面：「設定削除」の前処理としてのワーク登録処理。
     *
     * 画面で選択した設定情報をワークに登録する（insertWorkBeforeDeleteMeisai（※このメソッド））
     *  このメソッドの後は以下を行う
     *  ・ワークをもとに各種チェックを行う（selectValidationBeforeDeleteMeisai）
     *  ・ワークをもとにトランザクションテーブルへ反映する（deleteMeisai）
     *  ・使用済みのワークを削除する（deleteWorkData）
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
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
                'kigyoCode'         => $keyData['kigyoCode'],
                'chikuCode'         => $keyData['linkedChikuCode'] === '0' && $keyData['tenpoCode'] === '0' ? $keyData['masterChikuCode'] : $keyData['linkedChikuCode'],
                'tenpoCode'         => $keyData['tenpoCode'],
                'haisouBumonCode'   => $keyData['haisouBumonCode'],
                'haisouPatternCode' => $keyData['haisouPatternCode'],
                'targetDate'        => $keyData['targetDate'],
            ];
        }

        //ワーク登録
        $this->insertWorkData($targetList, $createDateTime);

        //ワーク更新
        $this->updateWorkDataByDelete($createDateTime);
    }

    /**
     * 個別設定レイヤ：「更新」の前処理としてのワーク登録処理。
     *
     * 画面で選択した設定情報をワークに登録する（insertWorkBeforeUpdateSingle（※このメソッド））
     *  このメソッドの後は以下を行う
     *  ・ワークをもとに各種チェックを行う（selectValidationBeforeUpdateSingle）
     *  ・ワークをもとにトランザクションテーブルへ反映する（updateSingle）
     *  ・使用済みのワークを削除する（deleteWorkData）
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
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
        if ($operation === Tmfb80Define::OPERATION_HOLIDAY) {
            //・登録対象の対象日付を導出する
            //[対象日付 + 0, 対象日付 + 1, ・・・, 対象日付 + (休日期間 - 1)]
            $targetDate = $keyData['targetDate'];
            $targetDateList = array_map(function ($i) use ($targetDate) {
                return date_create_immutable($targetDate)->modify("+$i day")->format(DateTimeUtility::DATE);
            }, range(0, $holiday - 1));
        } else {
            //・配列に変換
            $targetDateList = [$keyData['targetDate']];
        }

        //データ用意
        $targetList = [];
        foreach ($targetDateList as $targetDate) {
            $targetList[] = [
                'operation'         => $operation,
                'kigyoCode'         => $keyData['kigyoCode'],
                'chikuCode'         => $keyData['linkedChikuCode'] === '0' && $keyData['tenpoCode'] === '0' ? $keyData['masterChikuCode'] : $keyData['linkedChikuCode'],
                'tenpoCode'         => $keyData['tenpoCode'],
                'haisouBumonCode'   => $keyData['haisouBumonCode'],
                'haisouPatternCode' => $keyData['haisouPatternCode'],
                'targetDate'        => $targetDate,
            ];
        }

        //ワーク登録
        $this->insertWorkData($targetList, $createDateTime);

        //ワーク更新
        switch ($operation) {
            case Tmfb80Define::OPERATION_HOLIDAY:
                $this->updateWorkData_holiday($createDateTime);
                break;
            case Tmfb80Define::OPERATION_HAISOU:
                $this->updateWorkData_haisou($leadTime, $shimeTime, $createDateTime);
                break;
            case Tmfb80Define::OPERATION_SHIME_TIME:
                $this->updateWorkData_shimeTime($shimeTime, $createDateTime);
                break;
        }
    }

    /**
     * 個別設定レイヤ：「設定削除」の前処理としてのワーク登録処理。
     *
     * 画面で選択した設定情報をワークに登録する（insertWorkBeforeDeleteSingle（※このメソッド））
     *  このメソッドの後は以下を行う
     *  ・ワークをもとに各種チェックを行う（selectValidationBeforeDeleteSingle）
     *  ・ワークをもとにトランザクションテーブルへ反映する（deleteSingle）
     *  ・使用済みのワークを削除する（deleteWorkData）
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkBeforeDeleteSingle(array $requestData, string $createDateTime)
    {
        //引継ぎ値からキー情報を取得
        $keyData = $this->getSplitKeyByRowKey($requestData['rowKey']);

        //データ用意
        $targetList = [];
        $targetList[] = [
            'operation'         => $keyData['operation'],
            'kigyoCode'         => $keyData['kigyoCode'],
            'chikuCode'         => $keyData['linkedChikuCode'] === '0' && $keyData['tenpoCode'] === '0' ? $keyData['masterChikuCode'] : $keyData['linkedChikuCode'],
            'tenpoCode'         => $keyData['tenpoCode'],
            'haisouBumonCode'   => $keyData['haisouBumonCode'],
            'haisouPatternCode' => $keyData['haisouPatternCode'],
            'targetDate'        => $keyData['targetDate'],
        ];

        //ワーク登録
        $this->insertWorkData($targetList, $createDateTime);

        //ワーク更新
        $this->updateWorkDataByDelete($createDateTime);
    }

    /**
     * 一括設定レイヤ：「更新」の前処理としてのワーク登録処理。
     *
     * 画面で選択した設定情報をワークに登録する（insertWorkBeforeUpdateMultiple（※このメソッド））
     *  このメソッドの後は以下を行う
     *  ・ワークをもとに各種チェックを行う（selectValidationBeforeUpdateMultiple）
     *  ・ワークをもとにトランザクションテーブルへ反映する（updateMultiple）
     *  ・使用済みのワークを削除する（deleteWorkData）
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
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
        if ($operation === Tmfb80Define::OPERATION_HOLIDAY) {
            //・下記をマージした全ての対象日付が登録対象となる
            //[チェックした日付１ + 0, チェックした日付１ + 1, ・・・, チェックした日付１ + (休日期間 - 1)]
            //[チェックした日付２ + 0, チェックした日付２ + 1, ・・・, チェックした日付２ + (休日期間 - 1)]
            //[・・・]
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
            //チェックした日付そのまま
            $targetDateList = $requestData['checkCell'];
        }

        //設定対象 * カレンダー日付 のデータ用意
        $targetList = [];
        foreach ($requestData['checkSelection'] as $selectionKey) {
            $keyData = $this->getSplitKeyBySelectionKey($selectionKey);
            foreach ($targetDateList as $targetDate) {
                $targetList[] = [
                    'operation'         => $operation,
                    'kigyoCode'         => $keyData['kigyoCode'],
                    'chikuCode'         => $keyData['linkedChikuCode'] === '0' && $keyData['tenpoCode'] === '0' ? $keyData['masterChikuCode'] : $keyData['linkedChikuCode'],
                    'tenpoCode'         => $keyData['tenpoCode'],
                    'haisouBumonCode'   => $keyData['haisouBumonCode'],
                    'haisouPatternCode' => $haisouPatternCode,
                    'targetDate'        => $targetDate,
                ];
            }
        }

        //ワーク登録
        $this->insertWorkData($targetList, $createDateTime);

        //ワーク更新
        switch ($operation) {
            case Tmfb80Define::OPERATION_HOLIDAY:
                $this->updateWorkData_holiday($createDateTime);
                break;
            case Tmfb80Define::OPERATION_HAISOU:
                $this->updateWorkData_haisou($leadTime, $shimeTime, $createDateTime);
                break;
            case Tmfb80Define::OPERATION_SHIME_TIME:
                $this->updateWorkData_shimeTime($shimeTime, $createDateTime);
                break;
        }
    }

    /**
     * [WM_配送部門用配送締時間臨時設定_更新]のレコード登録処理。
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
        $record220 = [];
        $record220List = [];
        foreach ($targetList as $record) {
            $record220[] = $record;
            if (count($record220) === 220) {
                $record220List[] = $record220;
                $record220 = [];
            }
        }
        if ($record220) {
            $record220List[] = $record220;
        }

        //SQL構築
        $baseSql = <<<SQL
INSERT INTO [WM_配送部門用配送締時間臨時設定_更新]
([作成日時]
,[AspitID]
,[企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送パターンCD]
,[納品日]
,[発注日]
) VALUES
(:createDateTime,:aspitId,:kigyoCode,:chikuCode,:tenpoCode,:haisouBumonCode,:haisouPatternCode,:nouhinDate,:hacchuDate)
SQL;
        foreach ($record220List as $record220) {
            $parameterInfoList = new ParameterInfoList();
            $valuesList = [];
            foreach ($record220 as $key => $record) {
                $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
                $valuesList[] = "(:createDateTime_$suffix,:aspitId_$suffix,:kigyoCode_$suffix,:chikuCode_$suffix,:tenpoCode_$suffix,:haisouBumonCode_$suffix,:haisouPatternCode_$suffix,:nouhinDate_$suffix,:hacchuDate_$suffix)";
                $parameterInfoList->addStrValue("createDateTime_$suffix", $createDateTime);
                $parameterInfoList->addStrValue("aspitId_$suffix", $this->getAspitID());
                $parameterInfoList->addIntValue("kigyoCode_$suffix", $record['kigyoCode']);
                $parameterInfoList->addIntValue("chikuCode_$suffix", $record['chikuCode']);
                $parameterInfoList->addIntValue("tenpoCode_$suffix", $record['tenpoCode']);
                $parameterInfoList->addIntValue("haisouBumonCode_$suffix", $record['haisouBumonCode']);
                $parameterInfoList->addIntValue("haisouPatternCode_$suffix", $record['haisouPatternCode']);
                $parameterInfoList->addStrValue("nouhinDate_$suffix", $record['operation'] !== Tmfb80Define::OPERATION_SHIME_TIME ? $record['targetDate'] : '');
                $parameterInfoList->addStrValue("hacchuDate_$suffix", $record['operation'] === Tmfb80Define::OPERATION_SHIME_TIME ? $record['targetDate'] : '');
            }
            $sql = str_replace("(:createDateTime,:aspitId,:kigyoCode,:chikuCode,:tenpoCode,:haisouBumonCode,:haisouPatternCode,:nouhinDate,:hacchuDate)", implode(',', $valuesList), $baseSql);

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
 [上位地区CD] = ISNULL([M_地区].[地区CD], ワーク.[地区CD])
 FROM [WM_配送部門用配送締時間臨時設定_更新] AS ワーク
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = ワーク.[企業CD]
 AND [M_店舗].[店舗CD] = ワーク.[店舗CD]
 LEFT JOIN [M_地区] WITH(NOLOCK)
 ON [M_地区].[企業CD] = ワーク.[企業CD]
 AND [M_地区].[地区CD] = [M_店舗].[地区CD]
  WHERE ワーク.[作成日時] = :createDateTime
  AND ワーク.[AspitID] = :aspitId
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
 [発注日] = [M_配送ｶﾚﾝﾀﾞ].[発注日]
,[締時間] = ISNULL([M_発注締時間配送].[発注締時間], '')
,[休日フラグ] = CASE WHEN [M_配送ｶﾚﾝﾀﾞ].[発注日] <> '' THEN 0 ELSE 1 END
,[更新フラグ] = 1
 FROM [WM_配送部門用配送締時間臨時設定_更新] AS ワーク
 INNER JOIN [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 ON [M_配送ｶﾚﾝﾀﾞ].[企業CD] = ワーク.[企業CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[地区CD] = ワーク.[地区CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[店舗CD] = ワーク.[店舗CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[配送部門CD] = ワーク.[配送部門CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] = ワーク.[配送パターンCD]
 AND [M_配送ｶﾚﾝﾀﾞ].[納品日] = ワーク.[納品日]
 LEFT JOIN [M_発注締時間配送] WITH(NOLOCK)
 ON [M_発注締時間配送].[企業CD] = ワーク.[企業CD]
 AND [M_発注締時間配送].[地区CD] = ワーク.[地区CD]
 AND [M_発注締時間配送].[店舗CD] = ワーク.[店舗CD]
 AND [M_発注締時間配送].[配送部門CD] = ワーク.[配送部門CD]
 AND [M_発注締時間配送].[配送ﾊﾟﾀｰﾝCD] = ワーク.[配送パターンCD]
 AND [M_発注締時間配送].[発注日] = [M_配送ｶﾚﾝﾀﾞ].[発注日]
 AND [M_発注締時間配送].[発注曜日] = 0
 AND [M_発注締時間配送].[当日納品区分] = 0
 WHERE ワーク.[作成日時] = :createDateTime
 AND ワーク.[AspitID] = :aspitId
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
 [締時間] = ISNULL([M_発注締時間配送].[発注締時間], '')
,[更新フラグ] = 1
 FROM [WM_配送部門用配送締時間臨時設定_更新] AS ワーク
 INNER JOIN [M_発注締時間配送] WITH(NOLOCK)
 ON [M_発注締時間配送].[企業CD] = ワーク.[企業CD]
 AND [M_発注締時間配送].[地区CD] = ワーク.[地区CD]
 AND [M_発注締時間配送].[店舗CD] = ワーク.[店舗CD]
 AND [M_発注締時間配送].[配送部門CD] = ワーク.[配送部門CD]
 AND [M_発注締時間配送].[配送ﾊﾟﾀｰﾝCD] = ワーク.[配送パターンCD]
 AND [M_発注締時間配送].[発注日] = ワーク.[発注日]
 AND [M_発注締時間配送].[発注曜日] = 0
 AND [M_発注締時間配送].[当日納品区分] = 0
 WHERE ワーク.[作成日時] = :createDateTime
 AND ワーク.[AspitID] = :aspitId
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
     * 休日設定時の[WM_配送部門用配送締時間臨時設定_更新]の更新処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkData_holiday(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_配送部門用配送締時間臨時設定_更新] SET
 [締時間] = ''
,[休日フラグ] = 1
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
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
     * 配送設定時の[WM_配送部門用配送締時間臨時設定_更新]の更新処理。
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
UPDATE [WM_配送部門用配送締時間臨時設定_更新] SET
 [発注日] = FORMAT(DATEADD(DAY, :leadTime, [納品日]), 'yyyy/MM/dd')
,[締時間] = :shimeTime
,[休日フラグ] = 0
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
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
     * 締時間設定時の[WM_配送部門用配送締時間臨時設定_更新]の更新処理。
     *
     * @param string $shimeTime      締時間
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkData_shimeTime(string $shimeTime, string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_配送部門用配送締時間臨時設定_更新] SET
 [締時間] = :shimeTime
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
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
     * 削除時の[WM_配送部門用配送締時間臨時設定_更新]の更新処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkDataByDelete(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_配送部門用配送締時間臨時設定_更新] SET
 [締時間] = ''
,[削除フラグ] = 1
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
     * [WM_配送部門用配送締時間臨時設定_更新]の削除処理。
     *
     * @param string $createDateTime ワーク作成日時
     */
    public function deleteWorkData(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_配送部門用配送締時間臨時設定_更新]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        try {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            //SQL実行
            $stmt->executeSql();
        } catch (AspitDatabaseException $e) {
            //処理失敗しても例外を投げない
        }
    }

    //endregion

    //region 更新前・削除前チェック処理関連のメソッド群

    /**
     * 明細画面：「設定削除」の前処理としてのチェック結果取得処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationBeforeDeleteMeisai(string $createDateTime): array
    {
        //・削除時の締時間の存在チェック
        $message = $this->validateExistShimeTimeAndGetMessageByUpdate($createDateTime);
        if ($this->notEmpty($message)) {
            //チェックNG
            return [Tmfb80Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmfb80Define::RESULT_TYPE_VALID, ''];
    }

    /**
     * 個別設定レイヤ：「更新」の前処理としてのチェック結果取得処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime ワーク作成日時
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationBeforeUpdateSingle(array $requestData, string $createDateTime): array
    {
        //画面入力値
        $shimeTime = $requestData['shimeTime_loadLayer'];

        //締時間が設定されていないとき、配送設定に参照できる締時間が存在するかチェックする
        if (!$this->notEmpty($shimeTime)) {
            //・更新配送設定についての締時間の存在チェック
            $message = $this->validateExistShimeTimeAndGetMessageByUpdate($createDateTime);
            if ($this->notEmpty($message)) {
                //チェックNG
                return [Tmfb80Define::RESULT_TYPE_ERROR, $message];
            }
        }

        //OK
        return [Tmfb80Define::RESULT_TYPE_VALID, ''];
    }

    /**
     * 個別設定レイヤ：「設定削除」の前処理としてのチェック結果取得処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationBeforeDeleteSingle(string $createDateTime): array
    {
        //・削除時の締時間の存在チェック
        $message = $this->validateExistShimeTimeAndGetMessageByUpdate($createDateTime);
        if ($this->notEmpty($message)) {
            //チェックNG
            return [Tmfb80Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmfb80Define::RESULT_TYPE_VALID, ''];
    }

    /**
     * 一括設定レイヤ：「更新」の前処理としてのチェック結果取得処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime ワーク作成日時
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationBeforeUpdateMultiple(array $requestData, string $createDateTime): array
    {
        //画面入力値
        $shimeTime = $requestData['shimeTime_loadLayer'];

        //締時間が設定されていないとき、配送設定に参照できる締時間が存在するかチェックする
        if (!$this->notEmpty($shimeTime)) {
            //新規配送設定についての締時間の存在チェック
            $message = $this->validateExistShimeTimeAndGetMessageByInsert($createDateTime);
            if ($this->notEmpty($message)) {
                //チェックNG
                return [Tmfb80Define::RESULT_TYPE_ERROR, $message];
            }
            //更新配送設定についての締時間の存在チェック
            $message = $this->validateExistShimeTimeAndGetMessageByUpdate($createDateTime);
            if ($this->notEmpty($message)) {
                //チェックNG
                return [Tmfb80Define::RESULT_TYPE_ERROR, $message];
            }
        }

        //・設定存在チェック
        $message = $this->validateExistSettingAndGetMessage($createDateTime);
        if ($this->notEmpty($message)) {
            //確認アラート表示
            return [Tmfb80Define::RESULT_TYPE_CONFIRM, $message];
        }

        //OK
        return [Tmfb80Define::RESULT_TYPE_VALID, ''];
    }

    /**
     * 登録時の締時間の存在チェックと結果メッセージ取得処理
     *
     * - 配送設定が参照できる締時間設定が存在するかをチェックする
     * - チェックの流れは以下の通り
     *   1. 処理対象は、新規登録かつ締時間設定がされていないワークとする
     *   2. ワークに、上位設定・全配送を含んだ締時間設定を結合する（ただし、ワークの状態を加味した最新の状態とする）
     *   3. ワークの「企業CD・店舗CD・地区CD・配送部門CD・発注日」毎に以下を取得し、チェックを行う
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
 CASE WHEN TMP.[上位地区CD] > 0 THEN ISNULL([M_地区].[地区名称], '') ELSE '全地区' END AS 地区名
,CASE WHEN TMP.[店舗CD] > 0 THEN [M_店舗].[店舗名称] ELSE '' END AS 店舗名
,CASE TMP.[配送パターンCD] WHEN 0 THEN '基本配送' WHEN 99999 THEN '全配送' ELSE [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] END AS 配送パターン名
,TMP.[納品日]
,TMP.[発注日]
 FROM
(SELECT
 ワーク.[企業CD]
,ワーク.[上位地区CD]
,ワーク.[店舗CD]
,ワーク.[配送部門CD]
,ワーク.[配送パターンCD]
,ワーク.[納品日]
,ワーク.[発注日]
,RANK() OVER
(PARTITION BY
 ワーク.[企業CD]
,ワーク.[配送部門CD]
,ワーク.[店舗CD]
,ワーク.[上位地区CD]
,ワーク.[発注日]
 ORDER BY
 発注締時間.[店舗CD] DESC
,発注締時間.[地区CD] DESC
,発注締時間.[配送部門CD] DESC
,発注締時間.[配送パターンCD]
,発注締時間.[発注日]
) AS 優先度
,CASE WHEN MAX(発注締時間.[締時間]) OVER
(PARTITION BY
 ワーク.[企業CD]
,ワーク.[配送部門CD]
,ワーク.[店舗CD]
,ワーク.[上位地区CD]
,ワーク.[発注日]
) > '' THEN 1 ELSE 0 END AS 締時間有無
,CASE WHEN MIN(ワーク.[配送パターンCD]) OVER
(PARTITION BY
 ワーク.[企業CD]
,ワーク.[配送部門CD]
,ワーク.[店舗CD]
,ワーク.[上位地区CD]
,ワーク.[発注日]
) = 99999 THEN 0 ELSE 1 END AS 配送パターン有無
 FROM [WM_配送部門用配送締時間臨時設定_更新] AS ワーク
 LEFT JOIN
(SELECT
 [企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送ﾊﾟﾀｰﾝCD] AS 配送パターンCD
,[発注日]
,[発注曜日]
,[発注締時間] AS 締時間
 FROM [M_発注締時間配送] WITH(NOLOCK)
 WHERE [発注日] >= FORMAT(GETDATE(), 'yyyy/MM/dd')
 AND [当日納品区分] = 0
 AND NOT EXISTS
(SELECT * FROM [WM_配送部門用配送締時間臨時設定_更新] AS 除外 WITH(NOLOCK)
 WHERE 除外.[作成日時] = :createDateTime_1
 AND 除外.[AspitID] = :aspitId_1
 AND 除外.[企業CD] = [M_発注締時間配送].[企業CD]
 AND 除外.[地区CD] = [M_発注締時間配送].[地区CD]
 AND 除外.[店舗CD] = [M_発注締時間配送].[店舗CD]
 AND 除外.[配送部門CD] = [M_発注締時間配送].[配送部門CD]
 AND 除外.[配送パターンCD] = [M_発注締時間配送].[配送ﾊﾟﾀｰﾝCD]
 AND 除外.[発注日] = [M_発注締時間配送].[発注日]
)
 UNION ALL
 SELECT
 [企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送パターンCD]
,[発注日]
,0 AS 発注曜日
,[締時間]
 FROM [WM_配送部門用配送締時間臨時設定_更新] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_2
 AND [AspitID] = :aspitId_2
 AND [休日フラグ] = 0
) AS 発注締時間
 ON 発注締時間.[企業CD] = ワーク.[企業CD]
 AND 発注締時間.[地区CD] IN (0, ワーク.[上位地区CD])
 AND 発注締時間.[店舗CD] IN (0, ワーク.[店舗CD])
 AND 発注締時間.[配送部門CD] IN (0, ワーク.[配送部門CD])
 AND 発注締時間.[配送パターンCD] IN (ワーク.[配送パターンCD], 99999)
 AND ( 発注締時間.[発注日] = '9999/99/99' AND 発注締時間.[発注曜日] = DATEPART(WEEKDAY, ワーク.[発注日])
    OR 発注締時間.[発注日] <> '9999/99/99' AND 発注締時間.[発注日] = ワーク.[発注日]
     )
 WHERE ワーク.[作成日時] = :createDateTime_3
 AND ワーク.[AspitID] = :aspitId_3
 AND ワーク.[締時間] = ''
 AND ワーク.[休日フラグ] = 0
 AND ワーク.[更新フラグ] = 0
) AS TMP
 LEFT JOIN [M_地区] WITH(NOLOCK)
 ON [M_地区].[企業CD] = TMP.[企業CD]
 AND [M_地区].[地区CD] = TMP.[上位地区CD]
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = TMP.[企業CD]
 AND [M_店舗].[店舗CD] = TMP.[店舗CD]
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = TMP.[企業CD]
 AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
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
     *   1. 処理対象は、[M_配送ｶﾚﾝﾀﾞ]とする。（以後、「リスト」と呼ぶ）
     *   2. リストに、上位設定・全配送を含んだ配送設定を結合する（ただし、ワークの状態を加味した最新の状態とする）
     *   3. リストに、上位設定・全配送を含んだ締時間設定を結合する（ただし、ワークの状態を加味した最新の状態とする）
     *   4. リストの「企業CD・地区CD・店舗CD・配送部門CD・日付」毎に以下を取得し、チェックを行う
     *      - [優先度]：最も優先度が高い配送設定に締時間が存在するかどうか
     *      - [締時間有無]：参照できる締時間設定が存在するかどうか
     *      - [配送パターン有無]：全配送以外の配送パターンが存在するかどうか（全配送のみの場合、締時間は未設定で登録可）
     *   5. ワークのうちチェックNGの配送設定を取得し、メッセージを生成する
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
 CASE WHEN TMP.[上位地区CD] > 0 THEN ISNULL([M_地区].[地区名称], '') ELSE '全地区' END AS 地区名
,CASE WHEN TMP.[店舗CD] > 0 THEN [M_店舗].[店舗名称] ELSE '' END AS 店舗名
,CASE TMP.[配送パターンCD] WHEN 0 THEN '基本配送' WHEN 99999 THEN '全配送' ELSE [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] END AS 配送パターン名
,TMP.[納品日]
,TMP.[発注日]
 FROM
(SELECT
 配送カレンダ.[企業CD]
,配送カレンダ.[上位地区CD]
,配送カレンダ.[店舗CD]
,配送カレンダ.[配送部門CD]
,配送カレンダ.[配送パターンCD]
,配送カレンダ.[納品日]
,配送カレンダ.[発注日]
,RANK() OVER
(PARTITION BY
 リスト.[企業CD]
,リスト.[店舗CD]
,リスト.[上位地区CD]
,リスト.[配送部門CD]
,リスト.[納品日]
 ORDER BY
 配送カレンダ.[店舗CD] DESC
,配送カレンダ.[地区CD] DESC
,配送カレンダ.[企業CD] DESC
,配送カレンダ.[配送パターンCD]
,[M_発注締時間配送].[店舗CD] DESC
,[M_発注締時間配送].[地区CD] DESC
,[M_発注締時間配送].[企業CD] DESC
,[M_発注締時間配送].[配送ﾊﾟﾀｰﾝCD]
,[M_発注締時間配送].[発注日]
) AS 優先度
,CASE WHEN MAX(ISNULL([M_発注締時間配送].[発注締時間], '')) OVER
(PARTITION BY
 リスト.[企業CD]
,リスト.[店舗CD]
,リスト.[上位地区CD]
,リスト.[配送部門CD]
,リスト.[納品日]
) > '' THEN 1 ELSE 0 END AS 締時間有無
,CASE WHEN MIN(リスト.[配送パターンCD]) OVER
(PARTITION BY
 [M_発注締時間配送].[企業CD]
,[M_発注締時間配送].[店舗CD]
,[M_発注締時間配送].[地区CD]
,[M_発注締時間配送].[配送部門CD]
,[M_発注締時間配送].[発注日]
) = 99999 THEN 0 ELSE 1 END AS 配送パターン有無
 FROM
(SELECT DISTINCT
 [M_配送ｶﾚﾝﾀﾞ].[企業CD]
,[M_配送ｶﾚﾝﾀﾞ].[地区CD]
,[M_配送ｶﾚﾝﾀﾞ].[店舗CD]
,[M_配送ｶﾚﾝﾀﾞ].[配送部門CD]
,ISNULL([M_地区].[地区CD], [M_配送ｶﾚﾝﾀﾞ].[地区CD]) AS 上位地区CD
,[M_配送ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] AS 配送パターンCD
,[M_配送ｶﾚﾝﾀﾞ].[納品日]
 FROM [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_配送ｶﾚﾝﾀﾞ].[企業CD]
 AND [M_店舗].[店舗CD] = [M_配送ｶﾚﾝﾀﾞ].[店舗CD]
 LEFT JOIN [M_地区] WITH(NOLOCK)
 ON [M_地区].[企業CD] = [M_配送ｶﾚﾝﾀﾞ].[企業CD]
 AND [M_地区].[地区CD] = [M_店舗].[地区CD]
 WHERE [M_配送ｶﾚﾝﾀﾞ].[納品日] >= FORMAT(GETDATE(), 'yyyy/MM/dd')
 AND [M_配送ｶﾚﾝﾀﾞ].[発注日] <> ''
) AS リスト
 INNER JOIN
(SELECT
 [M_配送ｶﾚﾝﾀﾞ].[企業CD]
,[M_配送ｶﾚﾝﾀﾞ].[地区CD]
,[M_配送ｶﾚﾝﾀﾞ].[店舗CD]
,[M_配送ｶﾚﾝﾀﾞ].[配送部門CD]
,ISNULL([M_地区].[地区CD], [M_配送ｶﾚﾝﾀﾞ].[地区CD]) AS 上位地区CD
,[M_配送ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] AS 配送パターンCD
,[M_配送ｶﾚﾝﾀﾞ].[納品日]
,[M_配送ｶﾚﾝﾀﾞ].[発注日]
 FROM [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_配送ｶﾚﾝﾀﾞ].[企業CD]
 AND [M_店舗].[店舗CD] = [M_配送ｶﾚﾝﾀﾞ].[店舗CD]
 LEFT JOIN [M_地区] WITH(NOLOCK)
 ON [M_地区].[企業CD] = [M_配送ｶﾚﾝﾀﾞ].[企業CD]
 AND [M_地区].[地区CD] = [M_店舗].[地区CD]
 WHERE [納品日] >= FORMAT(GETDATE(), 'yyyy/MM/dd')
 AND [発注日] <> ''
 AND NOT EXISTS
(SELECT * FROM [WM_配送部門用配送締時間臨時設定_更新] AS 除外 WITH(NOLOCK)
 WHERE 除外.[作成日時] = :createDateTime_1
 AND 除外.[AspitID] = :aspitId_1
 AND 除外.[企業CD] = [M_配送ｶﾚﾝﾀﾞ].[企業CD]
 AND 除外.[地区CD] = [M_配送ｶﾚﾝﾀﾞ].[地区CD]
 AND 除外.[店舗CD] = [M_配送ｶﾚﾝﾀﾞ].[店舗CD]
 AND 除外.[配送部門CD] = [M_配送ｶﾚﾝﾀﾞ].[配送部門CD]
 AND 除外.[配送パターンCD] = [M_配送ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD]
 AND 除外.[納品日] = [M_配送ｶﾚﾝﾀﾞ].[納品日]
)
 UNION ALL
 SELECT
 [企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[上位地区CD]
,[配送パターンCD]
,[納品日] AS 日付
,[発注日]
 FROM [WM_配送部門用配送締時間臨時設定_更新] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime_2
 AND [AspitID] = :aspitId_2
 AND [休日フラグ] = 0
 AND [削除フラグ] = 0
) AS 配送カレンダ
 ON 配送カレンダ.[企業CD] = リスト.[企業CD]
 AND 配送カレンダ.[地区CD] IN (0, リスト.[上位地区CD])
 AND 配送カレンダ.[店舗CD] IN (0, リスト.[店舗CD])
 AND 配送カレンダ.[配送部門CD] IN (0, リスト.[配送部門CD])
 AND 配送カレンダ.[配送パターンCD] IN (リスト.[配送パターンCD], 99999)
 AND 配送カレンダ.[納品日] = リスト.[納品日]
 LEFT JOIN [M_発注締時間配送] WITH(NOLOCK)
 ON [M_発注締時間配送].[企業CD] = 配送カレンダ.[企業CD]
 AND [M_発注締時間配送].[地区CD] IN (0, 配送カレンダ.[上位地区CD])
 AND [M_発注締時間配送].[店舗CD] IN (0, 配送カレンダ.[店舗CD])
 AND [M_発注締時間配送].[配送部門CD] IN (0, 配送カレンダ.[配送部門CD])
 AND [M_発注締時間配送].[配送ﾊﾟﾀｰﾝCD] IN (配送カレンダ.[配送パターンCD], 99999)
 AND [M_発注締時間配送].[当日納品区分] = 0
 AND ( [M_発注締時間配送].[発注日] = '9999/99/99' AND [M_発注締時間配送].[発注曜日] = DATEPART(WEEKDAY, 配送カレンダ.[発注日])
    OR [M_発注締時間配送].[発注日] <> '9999/99/99' AND [M_発注締時間配送].[発注日] = 配送カレンダ.[発注日]
     )
 AND NOT EXISTS
(SELECT * FROM [WM_配送部門用配送締時間臨時設定_更新] AS 除外 WITH(NOLOCK)
 WHERE 除外.[作成日時] = :createDateTime_3
 AND 除外.[AspitID] = :aspitId_3
 AND 除外.[企業CD] = [M_発注締時間配送].[企業CD]
 AND 除外.[地区CD] = [M_発注締時間配送].[地区CD]
 AND 除外.[店舗CD] = [M_発注締時間配送].[店舗CD]
 AND 除外.[配送部門CD] = [M_発注締時間配送].[配送部門CD]
 AND 除外.[配送パターンCD] = [M_発注締時間配送].[配送ﾊﾟﾀｰﾝCD]
 AND 除外.[発注日] = [M_発注締時間配送].[発注日]
 AND 除外.[締時間] = ''
 AND 除外.[休日フラグ] = 0
)
) AS TMP
 LEFT JOIN [M_地区] WITH(NOLOCK)
 ON [M_地区].[企業CD] = TMP.[企業CD]
 AND [M_地区].[地区CD] = TMP.[上位地区CD]
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = TMP.[企業CD]
 AND [M_店舗].[店舗CD] = TMP.[店舗CD]
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = TMP.[企業CD]
 AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 WHERE TMP.[優先度] = 1
 AND TMP.[締時間有無] = 0
 AND TMP.[配送パターン有無] = 1
 AND EXISTS
(SELECT * FROM [WM_配送部門用配送締時間臨時設定_更新] AS 更新対象 WITH(NOLOCK)
 WHERE 更新対象.[作成日時] = :createDateTime_4
 AND 更新対象.[AspitID] = :aspitId_4
 AND 更新対象.[企業CD] = TMP.[企業CD]
 AND 更新対象.[地区CD] IN (0, TMP.[上位地区CD])
 AND 更新対象.[店舗CD] IN (0, TMP.[店舗CD])
 AND 更新対象.[配送部門CD] IN (0, TMP.[配送部門CD])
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
                $target = $item['地区名'];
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

    /**
     * 設定存在チェックの結果メッセージ取得処理
     *
     * - 存在する場合、確認メッセージを表示する
     *
     * @param string $createDateTime ワーク作成日時
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function validateExistSettingAndGetMessage(string $createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
 FROM [WM_配送部門用配送締時間臨時設定_更新] AS ワーク WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND (EXISTS
(SELECT * FROM [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [M_配送ｶﾚﾝﾀﾞ].[企業CD] = ワーク.[企業CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[地区CD] = ワーク.[地区CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[店舗CD] = ワーク.[店舗CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[配送部門CD] = ワーク.[配送部門CD]
 AND [M_配送ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD] = ワーク.[配送パターンCD]
 AND [M_配送ｶﾚﾝﾀﾞ].[納品日] = ワーク.[納品日]
 AND ワーク.[納品日] > ''
)
  OR EXISTS
(SELECT * FROM [M_発注締時間配送] WITH(NOLOCK)
 WHERE [M_発注締時間配送].[企業CD] = ワーク.[企業CD]
 AND [M_発注締時間配送].[地区CD] = ワーク.[地区CD]
 AND [M_発注締時間配送].[店舗CD] = ワーク.[店舗CD]
 AND [M_発注締時間配送].[配送部門CD] = ワーク.[配送部門CD]
 AND [M_発注締時間配送].[配送ﾊﾟﾀｰﾝCD] = ワーク.[配送パターンCD]
 AND [M_発注締時間配送].[発注日] = ワーク.[発注日]
 AND ワーク.[納品日] = ''
)
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //存在チェック
        return $stmt->selectExistData() ? "設定が存在します。更新してよろしいですか？" : '';
    }

    //endregion

    //region 更新・削除処理での利用を想定したメソッド

    /**
     * 明細画面：「設定削除」によるレコード更新処理。
     *
     * - [WM_配送部門用配送締時間臨時設定_更新]もとに[M_発注締時間配送]を削除
     * - [WM_配送部門用配送締時間臨時設定_更新]もとに[M_配送ｶﾚﾝﾀﾞ]を削除
     *
     * @param string $createDateTime ワーク作成日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function deleteMeisai(string $createDateTime): int
    {
        $count = 0;
        //削除：M_発注締時間配送
        $count += $this->deleteMHacchuShimeTime($createDateTime);
        //削除：M_配送ｶﾚﾝﾀﾞ
        $count += $this->deleteMHaisouCalender($createDateTime);

        //不正な締時間の存在チェック
        $data = $this->selectWorkDataForValidateExistIncorrectShimeTime($createDateTime);
        foreach ($data as $item) {
            //配送パターン毎にチェックする
            $message = $this->validateExistIncorrectShimeTimeAndGetMessage($item['kigyoCode'], $item['chikuList'], $item['tenpoList'], $item['haisouBumonCode'], $item['haisouPatternCode']);
            if ($this->notEmpty($message)) {
                //チェックNGの場合、ロールバックさせる
                throw new AspitException($message, CODE_DELETE_FAILED);
            }
        }

        return $count;
    }

    /**
     * 個別設定レイヤ：「更新」によるレコード更新処理。
     *
     * - [WM_配送部門用配送締時間臨時設定_更新]もとに[M_発注締時間配送]を登録
     * - [WM_配送部門用配送締時間臨時設定_更新]もとに[M_配送ｶﾚﾝﾀﾞ]を登録
     *
     * @param string $createDateTime ワーク作成日時
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function updateSingle(string $createDateTime, string $updateDateTime): int
    {
        $count = 0;
        //削除：M_発注締時間配送
        $this->deleteMHacchuShimeTime($createDateTime);
        //削除：M_配送ｶﾚﾝﾀﾞ
        $this->deleteMHaisouCalender($createDateTime);

        //登録：M_配送ｶﾚﾝﾀﾞ
        $count += $this->insertMHaisouCalender($createDateTime, $updateDateTime);
        //登録：M_発注締時間配送
        $count += $this->insertMHacchuShimeTime($createDateTime, $updateDateTime);

        //不正な締時間の存在チェック
        $data = $this->selectWorkDataForValidateExistIncorrectShimeTime($createDateTime);
        foreach ($data as $item) {
            //配送パターン毎にチェックする
            $message = $this->validateExistIncorrectShimeTimeAndGetMessage($item['kigyoCode'], $item['chikuList'], $item['tenpoList'], $item['haisouBumonCode'], $item['haisouPatternCode']);
            if ($this->notEmpty($message)) {
                //チェックNGの場合、ロールバックさせる
                throw new AspitException($message, CODE_UPDATE_FAILED);
            }
        }

        return $count;
    }

    /**
     * 個別設定レイヤ：「設定削除」によるレコード更新処理。
     *
     * - [WM_配送部門用配送締時間臨時設定_更新]もとに[M_発注締時間配送]を削除
     * - [WM_配送部門用配送締時間臨時設定_更新]もとに[M_配送ｶﾚﾝﾀﾞ]を削除
     *
     * @param string $createDateTime ワーク作成日時
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function deleteSingle(string $createDateTime): int
    {
        $count = 0;
        //削除：M_発注締時間配送
        $count += $this->deleteMHacchuShimeTime($createDateTime);
        //削除：M_配送ｶﾚﾝﾀﾞ
        $count += $this->deleteMHaisouCalender($createDateTime);

        //不正な締時間の存在チェック
        $data = $this->selectWorkDataForValidateExistIncorrectShimeTime($createDateTime);
        foreach ($data as $item) {
            //配送パターン毎にチェックする
            $message = $this->validateExistIncorrectShimeTimeAndGetMessage($item['kigyoCode'], $item['chikuList'], $item['tenpoList'], $item['haisouBumonCode'], $item['haisouPatternCode']);
            if ($this->notEmpty($message)) {
                //チェックNGの場合、ロールバックさせる
                throw new AspitException($message, CODE_DELETE_FAILED);
            }
        }

        return $count;
    }

    /**
     * 一括設定レイヤ：「更新」によるレコード更新処理。
     *
     * - [WM_配送部門用配送締時間臨時設定_更新]もとに[M_発注締時間配送]を登録
     * - [WM_配送部門用配送締時間臨時設定_更新]もとに[M_配送ｶﾚﾝﾀﾞ]を登録
     *
     * @param string $createDateTime ワーク作成日時
     * @param string $updateDateTime 更新日時
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function updateMultiple(string $createDateTime, string $updateDateTime): int
    {
        $count = 0;
        //削除：M_発注締時間配送
        $this->deleteMHacchuShimeTime($createDateTime);
        //削除：M_配送ｶﾚﾝﾀﾞ
        $this->deleteMHaisouCalender($createDateTime);

        //登録：M_配送ｶﾚﾝﾀﾞ
        $count += $this->insertMHaisouCalender($createDateTime, $updateDateTime);
        //登録：M_発注締時間配送
        $count += $this->insertMHacchuShimeTime($createDateTime, $updateDateTime);

        //不正な締時間の存在チェック
        $data = $this->selectWorkDataForValidateExistIncorrectShimeTime($createDateTime);
        foreach ($data as $item) {
            //配送パターン毎にチェックする
            $message = $this->validateExistIncorrectShimeTimeAndGetMessage($item['kigyoCode'], $item['chikuList'], $item['tenpoList'], $item['haisouBumonCode'], $item['haisouPatternCode']);
            if ($this->notEmpty($message)) {
                //チェックNGの場合、ロールバックさせる
                throw new AspitException($message, CODE_UPDATE_FAILED);
            }
        }

        return $count;
    }

    //endregion

    //region deleteメソッドでの利用を想定したメソッド

    /**
     * [M_発注締時間配送]のレコード削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMHacchuShimeTime(string $createDateTime): int
    {
        $sql = <<<SQL
DELETE FROM [M_発注締時間配送]
 WHERE [発注曜日] = 0
 AND [当日納品区分] = 0
 AND EXISTS
(SELECT * FROM [WM_配送部門用配送締時間臨時設定_更新] AS 更新対象 WITH(NOLOCK)
 WHERE 更新対象.[作成日時] = :createDateTime
 AND 更新対象.[AspitID] = :aspitId
 AND 更新対象.[企業CD] = [M_発注締時間配送].[企業CD]
 AND 更新対象.[地区CD] = [M_発注締時間配送].[地区CD]
 AND 更新対象.[店舗CD] = [M_発注締時間配送].[店舗CD]
 AND 更新対象.[配送部門CD] = [M_発注締時間配送].[配送部門CD]
 AND 更新対象.[配送パターンCD] = [M_発注締時間配送].[配送ﾊﾟﾀｰﾝCD]
 AND 更新対象.[発注日] = [M_発注締時間配送].[発注日]
 AND 更新対象.[休日フラグ] = 0
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [M_配送ｶﾚﾝﾀﾞ]のレコード削除処理。
     *
     * @param string $createDateTime 作成日時
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteMHaisouCalender(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_配送ｶﾚﾝﾀﾞ]
 WHERE EXISTS
(SELECT * FROM [WM_配送部門用配送締時間臨時設定_更新] AS 更新対象 WITH(NOLOCK)
 WHERE 更新対象.[作成日時] = :createDateTime
 AND 更新対象.[AspitID] = :aspitId
 AND 更新対象.[企業CD] = [M_配送ｶﾚﾝﾀﾞ].[企業CD]
 AND 更新対象.[地区CD] = [M_配送ｶﾚﾝﾀﾞ].[地区CD]
 AND 更新対象.[店舗CD] = [M_配送ｶﾚﾝﾀﾞ].[店舗CD]
 AND 更新対象.[配送部門CD] = [M_配送ｶﾚﾝﾀﾞ].[配送部門CD]
 AND 更新対象.[配送パターンCD] = [M_配送ｶﾚﾝﾀﾞ].[配送ﾊﾟﾀｰﾝCD]
 AND 更新対象.[納品日] = [M_配送ｶﾚﾝﾀﾞ].[納品日]
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //削除処理
        return $stmt->executeSql();
    }

    //endregion

    //region 不正な締時間チェック処理関連のメソッド群

    /**
     * 不正な締時間の存在チェック引数用のワーク取得処理。
     *
     * @param string $createDateTime ワーク作成日時
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWorkDataForValidateExistIncorrectShimeTime(string $createDateTime): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD]
,[配送部門CD]
,[配送パターンCD]
,STRING_AGG([上位地区CD], ',') WITHIN GROUP (ORDER BY [上位地区CD], [店舗CD]) AS 地区リスト
,STRING_AGG([店舗CD], ',') WITHIN GROUP (ORDER BY [上位地区CD], [店舗CD]) AS 店舗リスト
 FROM [WM_配送部門用配送締時間臨時設定_更新] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 GROUP BY [企業CD], [配送部門CD], [配送パターンCD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //複数項目取得
        $data = $stmt->selectArrayData();
        //整形して返却
        return array_map(function ($item) {
            return [
                'kigyoCode'         => $item['企業CD'],
                'haisouBumonCode'   => $item['配送部門CD'],
                'haisouPatternCode' => $item['配送パターンCD'],
                'chikuList'         => array_unique(explode(',', $item['地区リスト'])),
                'tenpoList'         => array_unique(explode(',', $item['店舗リスト'])),
            ];
        }, $data);
    }

    /**
     * 不正な締時間の存在チェックと結果メッセージ取得処理
     *
     * - updateまたはdelete時に使用する。
     * - ワークテーブル[WM_配送締時間設定_配送部門]をプロシージャで作成する。
     * - ワークテーブル[WM_配送締時間設定_配送部門]の登録内容をもとに不正な締時間の存在チェックを行う。
     * - ワークテーブル[WM_配送締時間設定_配送部門]は後続処理で不要なので、登録した分はデータ取得後に即レコード削除する。
     *
     * @param string $kigyoCode         企業CD
     * @param array  $chikuList         地区CDリスト
     * @param array  $tenpoList         店舗CDリスト
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function validateExistIncorrectShimeTimeAndGetMessage(string $kigyoCode, array $chikuList, array $tenpoList, string $haisouBumonCode, string $haisouPatternCode): string
    {
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //１．プロシージャ[PM_WM_配送締時間設定_配送部門作成]実行
        $this->executePMWMHaisouShimeTimeCreateHaisouBumon($createDateTime, $kigyoCode, $chikuList, $tenpoList, $haisouBumonCode, $haisouPatternCode);
        //２．[WM_配送締時間設定_配送部門]取得（店舗名、配送パターン名、納品日の翌日）
        $data = $this->selectWMHaisouShimeTimeCreateHaisouBumon($createDateTime);
        //３．[WM_配送締時間設定_配送部門]削除
        $this->deleteWMHaisouShimeTimeCreateHaisouBumon($createDateTime);
        //４．メッセージ作成
        if ($this->notEmpty($data)) {
            $list = [];
            foreach ($data as $item) {
                $list[] = "{$item['店舗名']}（{$item['配送パターン名']}）の締時間が日付を跨いでいるため、発注日が納品日の翌日（{$item['納品日の翌日']}）になります。";
            }
            return implode("\n", $list) . "\n設定を見直してください。";
        } else {
            //OK
            return '';
        }
    }

    /**
     * プロシージャ[PM_WM_配送締時間設定_配送部門作成]の実行処理。
     *
     * @param string $createDateTime    作成日時
     * @param string $kigyoCode         企業CD
     * @param array  $chikuList         地区CDリスト
     * @param array  $tenpoList         店舗CDリスト
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePMWMHaisouShimeTimeCreateHaisouBumon(string $createDateTime, string $kigyoCode, array $chikuList, array $tenpoList, string $haisouBumonCode, string $haisouPatternCode)
    {
        //[PM_WM_配送締時間設定_配送部門作成] ワーク作成日時, AspitID, 企業CD, 配送部門CD, 地区CD, 店舗CD, 配送ﾊﾟﾀｰﾝCD
        $sql = <<<SQL
EXECUTE [dbo].[PM_WM_配送締時間設定_配送部門作成]
 :createDateTime, :aspitId, :kigyoCode, :haisouBumonCode, :chikuCodes, :tenpoCodes, :haisouPatternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        if (!in_array(0, $chikuList)) {
            $stmt->bindStrValue('chikuCodes', implode(',', $chikuList));
        } else {
            $stmt->bindStrValue('chikuCodes', '');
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
     * [WM_配送締時間設定_配送部門]の取得処理。
     *
     * 不正データを取得するため、データ無しの場合を正常として扱う。
     *
     * @param string $createDateTime 作成日時
     * @return array 対象データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectWMHaisouShimeTimeCreateHaisouBumon(string $createDateTime): array
    {
        //発注日切替時間
        $dao = new MControlDao($this->info);
        $switchTime = $dao->selectData()['発注日切替時間'];

        //SQL構築
        $sql = <<<SQL
SELECT
 [M_店舗].[店舗名称] AS 店舗名
,CASE [WM_配送締時間設定_配送部門].[配送ﾊﾟﾀｰﾝCD]
 WHEN 0 THEN '基本配送'
 WHEN 99999 THEN '全配送'
 ELSE [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称]
 END AS 配送パターン名
,CONVERT(VARCHAR, DATEADD(DAY, 1, [WM_配送締時間設定_配送部門].[納品日]), 111) AS [納品日の翌日]
 FROM [WM_配送締時間設定_配送部門] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [WM_配送締時間設定_配送部門].[企業CD]
 AND [M_店舗].[店舗CD] = [WM_配送締時間設定_配送部門].[店舗CD]
 LEFT JOIN [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)
 ON [M_配送ﾊﾟﾀｰﾝ].[企業CD] = [WM_配送締時間設定_配送部門].[企業CD]
 AND [M_配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [WM_配送締時間設定_配送部門].[配送ﾊﾟﾀｰﾝCD]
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
     * [WM_配送締時間設定_配送部門]の削除処理。
     *
     * @param string $createDateTime 作成日時
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWMHaisouShimeTimeCreateHaisouBumon(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_配送締時間設定_配送部門]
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
(SELECT * FROM [M_配送ｶﾚﾝﾀﾞ] AS SUB WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
  ON [M_店舗].[企業CD] = SUB.[企業CD]
 AND [M_店舗].[店舗CD] = SUB.[店舗CD]
 LEFT JOIN [M_地区] WITH(NOLOCK)
  ON [M_店舗].[企業CD] = [M_地区].[企業CD]
 AND [M_店舗].[地区CD] = [M_地区].[地区CD]
 WHERE SUB.[企業CD] = :kigyoCode_0
 AND SUB.[納品日] = [Z_年月日].[年月日]
 AND SUB.[発注日] <> ''
 AND EXISTS
(SELECT * FROM (SELECT 0 AS プレフィックス, 0 AS 企業CD, 0 AS 店舗CD) AS 店舗サブクエリ
 WHERE SUB.[企業CD] IN (0, 店舗サブクエリ.[企業CD])
 AND SUB.[店舗CD] IN (0, 店舗サブクエリ.[店舗CD])
)
) THEN 1 ELSE 0 END AS 配送設定有無
,CASE WHEN EXISTS
(SELECT * FROM [M_配送ｶﾚﾝﾀﾞ] AS SUB WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
  ON [M_店舗].[企業CD] = SUB.[企業CD]
 AND [M_店舗].[店舗CD] = SUB.[店舗CD]
 LEFT JOIN [M_地区] WITH(NOLOCK)
  ON [M_店舗].[企業CD] = [M_地区].[企業CD]
 AND [M_店舗].[地区CD] = [M_地区].[地区CD]
 WHERE SUB.[企業CD] = :kigyoCode_1
 AND SUB.[納品日] = [Z_年月日].[年月日]
 AND SUB.[発注日] = ''
 AND EXISTS
(SELECT * FROM (SELECT 1 AS プレフィックス, 0 AS 企業CD, 0 AS 店舗CD) AS 店舗サブクエリ
 WHERE SUB.[企業CD] IN (0, 店舗サブクエリ.[企業CD])
 AND SUB.[店舗CD] IN (0, 店舗サブクエリ.[店舗CD])
)
) THEN 1 ELSE 0 END AS 休日設定有無
,CASE WHEN EXISTS
(SELECT * FROM [M_発注締時間配送] AS SUB WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
  ON [M_店舗].[企業CD] = SUB.[企業CD]
 AND [M_店舗].[店舗CD] = SUB.[店舗CD]
 LEFT JOIN [M_地区] WITH(NOLOCK)
  ON [M_店舗].[企業CD] = [M_地区].[企業CD]
 AND [M_店舗].[地区CD] = [M_地区].[地区CD]
 WHERE SUB.[企業CD] = :kigyoCode_2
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
            // 企業
            $parameter = ":kigyoCode_$i";
            $where = " SUB.[企業CD] = $parameter ";
            $parameterInfoList->addIntValue($parameter, $aspitSession->workComCode());

            //--------------------
            // 配送部門名
            //--------------------
            if ($criteria['haisouBumon'] > '') {
                $criteria['haisouBumon'] = substr($criteria['haisouBumon'], -4);
                $parameter = ":haisouBumon_$i";
                $where .= " AND SUB.[配送部門CD] = $parameter ";
                $parameterInfoList->addIntValue($parameter, $criteria['haisouBumon']);
            }

            //--------------------
            // 地区名
            //--------------------
            if (!in_array(0, $criteria['chiku'])) {
                $partsList = [];
                for ($idx = 0; $idx < count($criteria['chiku']); $idx++) {
                    $parameter = ":chikuCode_{$i}_" . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                    $chikuCode = substr($criteria['chiku'][$idx], -4);
                    $parameterInfoList->addStrValue($parameter, $chikuCode);
                    $partsList[] = $parameter;
                }
                $where .= " AND [M_地区].[地区CD] IN (" . implode(',', $partsList) . ') ';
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
            $sql = str_replace("SUB.[企業CD] = :kigyoCode_$i", $where, $sql);

            //店舗サブクエリの絞り込み
            $subQuery = $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], "prefix_$i");
            $sql = str_replace("SELECT $i AS プレフィックス, 0 AS 企業CD, 0 AS 店舗CD", $subQuery, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        for ($i = 0; $i < 3; $i++) {
            $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], "prefix_$i");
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

    //region kickExeCreateWorkメソッドでの利用を想定したサンプルメソッド
    /**
     * 検索条件指定による[W_抽出条件]登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [W_バッチ連携抽出条件].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWConditionByCriteria(string $createDateTime, array $criteria, bool $isPreview = false)
    {
        $aspitSession = $this->getAspitSession();
        //事前削除
        $this->deleteWCondition($createDateTime);

        //$optionCriteriaを組み立て
        if ($this->notEmpty($criteria['protoCodeList'])) {
            $protoCodeList = explode("\n", str_replace("\r\n", "\n", $criteria['protoCodeList']));
        } else {
            $protoCodeList = [];
        }
        $optionCriteria = [
            'protoCodeMethod' => $criteria['protoCodeMethod'],
            'protoCodeFrom'   => $criteria['protoCodeFrom'] ?: '',
            'protoCodeTo'     => $criteria['protoCodeTo'] ?: '',
            'protoCodeList'   => implode(',', $protoCodeList),
            'protoName'       => $criteria['protoName'] ?: '',
        ];
        if ($isPreview) {
            //帳票出力形式の設定値取得
            $configurePdfData = $this->selectConfigurePdfData();
            $optionCriteria += [
                'userId'     => $aspitSession->logonUserId(),
                'formatPage' => $configurePdfData['formatPage'],
                'formatDate' => $configurePdfData['formatDate'],
                'formatTime' => $configurePdfData['formatTime'],
            ];
        }

        //登録処理
        $sql = <<<SQL
INSERT INTO [W_バッチ連携抽出条件]
([作成日時]
,[AspitID]
,[対象期間From]
,[対象期間To]
,[オプション条件]
) VALUES
(:createDateTime
,:aspitId
,''
,''
,:optionCriteria
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $aspitSession->aspitId());
        $stmt->bindStrValue('optionCriteria', json_encode($optionCriteria));
        $stmt->executeSql();
    }

    /**
     * [W_バッチ連携抽出条件]の事前削除
     *
     * @param string $createDateTime [作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWCondition(string $createDateTime)
    {
        $sql = 'DELETE FROM [W_バッチ連携抽出条件] WHERE [作成日時] = :createDateTime AND [AspitID] = :aspitId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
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

    //region insertメソッドでの利用を想定したメソッド

    /**
     * [M_発注締時間配送]のレコード登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $updateDateTime 更新日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertMHacchuShimeTime(string $createDateTime, string $updateDateTime): int
    {
        $sql = <<<SQL
INSERT INTO [M_発注締時間配送]
([企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送ﾊﾟﾀｰﾝCD]
,[当日納品区分]
,[発注曜日]
,[発注日]
,[発注締時間]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 [企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送パターンCD]
,0
,0
,[発注日]
,[締時間]
,:userId
,:updateDateTime
 FROM [WM_配送部門用配送締時間臨時設定_更新]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [締時間] > ''
 AND [削除フラグ] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * [M_配送ｶﾚﾝﾀﾞ]のレコード登録処理。
     *
     * @param string $createDateTime 作成日時
     * @param string $updateDateTime 更新日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertMHaisouCalender(string $createDateTime, string $updateDateTime): int
    {
        $sql = <<<SQL
INSERT INTO [M_配送ｶﾚﾝﾀﾞ]
([企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送ﾊﾟﾀｰﾝCD]
,[納品日]
,[発注日]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 [企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送パターンCD]
,[納品日]
,CASE WHEN [休日フラグ] = 0 THEN [発注日] ELSE '' END AS 発注日
,:userId
,:updateDateTime
 FROM [WM_配送部門用配送締時間臨時設定_更新]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [納品日] > ''
 AND [削除フラグ] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //登録処理
        return $stmt->executeSql();
    }

    //endregion

    //region previewメソッドでの利用を想定したサンプルメソッド
    /**
     * [SVJ_納品明細書_通常伝票]作成処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * サンプルなのでべたべたに固定値。
     *
     * @param string $createDateTime [SVJ_納品明細書_通常伝票].[作成日時]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkForPdf(string $createDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [SVJ_納品明細書_通常伝票]
([SESSIONID]
,[作成日時]
,[企業CD]
,[企業名]
,[FCｵｰﾅｰ企業優先ﾌﾗｸﾞ]
,[FCｵｰﾅｰ企業CD]
,[FCｵｰﾅｰ企業名]
,[店舗CD]
,[店舗名]
,[部門CD]
,[部門名称]
,[伝票番号]
,[伝票区分]
,[仕入先CD]
,[仕入先名]
,[営業所CD]
,[営業所名]
,[売上日]
,[発注日]
,[納品日]
,[行番号]
,[企業食材CD]
,[企業食材名称]
,[業者食材CD]
,[業者食材名称]
,[規格]
,[入数]
,[発注数量]
,[発注単位]
,[単位]
,[納品数量]
,[単価]
,[食材合計金額]
,[伝票判定区分]
,[伝票符号]
,[税出力区分]
,[外税対象金額]
,[消費税]
,[合計金額]
,[伝票金額]
,[店舗仕入単価設定区分]
,[選択ﾌﾗｸﾞ]
,[納品先CD]
,[納品先名称]
,[納品先住所]
,[伝票発行区分]
,[更新ﾌﾗｸﾞ]
,[摘要文言]
,[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
)
 VALUES
(:sessionId
,:createDateTime
,0
,''
,0
,0
,''
,0
,''
,0
,''
,0
,0
,0
,''
,0
,''
,''
,''
,''
,0
,''
,''
,''
,''
,''
,0
,0
,''
,''
,0
,0
,0
,0
,0
,0
,0
,0
,0
,0
,0
,1
,''
,''
,''
,0
,0
,''
,0
,''
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('sessionId', substr($this->getAspitID(), 0, 20));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //INSERT実行
        return $stmt->executeSql();
    }

    /**
     * ワーク存在チェックと帳票用SQL取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [SVJ_納品明細書_通常伝票].[作成日時]
     * @return string 帳票用SQL（※データなし時は空文字・※帳票用SQLはアドホッククエリ）
     * @throws AspitNoRecordException レコードなし時
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkAndGetPdfSql(string $createDateTime): string
    {
        $sessionId = substr($this->getAspitID(), 0, 20);
        //SQL構築
        $sql = <<<SQL
SELECT
 [SVJ_納品明細書_通常伝票].*
,CASE WHEN [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = '1'
 THEN (CASE WHEN [FCｵｰﾅｰ企業CD] = '0' THEN [企業CD] ELSE ISNULL([FCｵｰﾅｰ企業CD],[企業CD]) END)
 ELSE [企業CD]
 END AS 表示企業CD
,CASE WHEN [FCｵｰﾅｰ企業優先ﾌﾗｸﾞ] = '1'
 THEN (CASE WHEN [FCｵｰﾅｰ企業CD] = '0' THEN [企業名] ELSE ISNULL([FCｵｰﾅｰ企業名],[企業名]) END)
 ELSE [企業名]
 END AS 表示企業名
 FROM [SVJ_納品明細書_通常伝票] WITH(NOLOCK)
 WHERE [SESSIONID] = '$sessionId'
 AND [作成日時] = '$createDateTime'
 AND [選択ﾌﾗｸﾞ] = 1
 ORDER BY
 [企業CD]
,[伝票番号]
,[納品日]
,[行番号]
SQL;
        //存在チェック処理
        $stmt = $this->prepare($sql);
        if ($stmt->selectExistData()) {
            return $sql;
        } else {
            throw new AspitNoRecordException();
        }
    }
    //endregion

    //region kickExePreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF]・[L_プレビュー検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        //・設定リストの取得
        $settingList = $this->selectSettingList();
        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LPreviewLogDao($this->info);
        $shoriId = $dao->insertPreviewLog($createDateTime, $programId, '');
        $dao->insertPreviewCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_プレビューログF]と[L_プレビュー検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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

    /**
     * [M_ユーザ別画面別帳票表示設定]のレコード取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array [出力形式(ページ番号), 出力形式(出力日付), 出力形式(出力時間)]
     * @throws AspitDatabaseException
     */
    public function selectConfigurePdfData(): array
    {
        $dao = new ConfigurePdfDao($this->info);
        $result = $dao->selectData($this->getAspitSession()->workComCode(), $this->getAspitSession()->logonUserId(), $this->programId);
        return [$result['formatPage'], $result['formatDate'], $result['formatTime']];
    }
    //endregion

    //region waitPreviewメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_プレビューログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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

    //region kickExeDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF]・[L_ダウンロード検索条件F] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $createDateTime [WZ_PHPプロトタイプ用].[作成日時]
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $settingList    設定リスト
     * @param string $programId      プログラムID
     * @return string [L_ダウンロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertDownloadLogTables(string $createDateTime, array $requestData, array $settingList, string $programId): string
    {
        $criteriaList = [];
        $criteria = '';

        //・コード
        switch ($requestData['protoCodeMethod']) {
            case CodeMethod::VALUE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（値指定）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::MULTIPLE:
                $protoCodeList = [];
                if ($this->notEmpty($requestData['protoCodeList'])) {
                    $protoCodeList = explode("\n", str_replace("\r\n", "\n", $requestData['protoCodeList']));
                }
                if ($protoCodeList) {
                    $count = count($protoCodeList);
                    $criteria = $protoCodeList[0];
                    if ($count > 1) {
                        $criteria .= ' 他' . ($count - 1) . '件';
                    }
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::FORWARD_MATCH:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'] . '（前方一致）';
                } else {
                    $criteria = '指定無し';
                }
                break;
            case CodeMethod::RANGE:
                if ($this->notEmpty($requestData['protoCodeFrom'])) {
                    $criteria = $requestData['protoCodeFrom'];
                    $criteria .= ' ～ ';
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria .= $requestData['protoCodeTo'];
                    }
                } else {
                    if ($this->notEmpty($requestData['protoCodeTo'])) {
                        $criteria = ' ～ ' . $requestData['protoCodeTo'];
                    } else {
                        $criteria = '指定無し';
                    }
                }
                break;
        }
        $criteriaList[] = ['name' => 'コード', 'value' => $criteria];

        if ($settingList['名称検索可否']) {
            if ($this->notEmpty($requestData['protoName'])) {
                $criteria = $requestData['protoName'];
            } else {
                $criteria = '指定無し';
            }
            $criteriaList[] = ['name' => '名称', 'value' => $criteria];
        }


        $dao = new LDownloadLogDao($this->info);
        $shoriId = $dao->insertDownloadLog($createDateTime, $programId, '');
        $dao->insertDownloadCriteria($shoriId, $createDateTime, $criteriaList);
        return $shoriId;
    }

    /**
     * [L_ダウンロードログF]と[L_ダウンロード検索条件F] の削除処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * ダウンロード用のバッチ起動処理で通信エラー発生した際に、処理中のレコードを除去するために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 削除行数
     */
    public function deleteDownloadLogTables(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->deleteDownloadLogAndCriteria($shoriId);
    }
    //endregion

    //region waitDownloadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadStatus(string $shoriId): string
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadStatus($shoriId);
    }

    /**
     * [L_ダウンロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * ダウンロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_ダウンロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateDownloadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
    }
    //endregion

    //region uploadFileメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF] への登録処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $targetFileName 処理対象ファイル名
     * @param string $targetFilePath 処理対象のファイルパス
     * @return string [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertUploadLog(string $targetFileName, string $targetFilePath): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_アップロードログF]
([実行日時]
,[ProgramId]
,[実行ユーザID]
,[ログオン利用者区分]
,[作業ユーザ企業CD]
,[作業ユーザ店舗CD]
,[ファイル名]
,[処理対象ファイルパス]
)
VALUES
(replace(CONVERT(varchar, getdate(), 121), '-', '/')
,:programId
,:logonUserId
,:logonUserType
,:kigyoCode
,:tenpoCode
,CONVERT(varchar(200), :targetFileName)
,:targetFilePath
)
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindStrValue('logonUserId', $aspitSession->logonUserId());
        $stmt->bindStrValue('logonUserType', $aspitSession->logonUserType());
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        $stmt->bindIntValue('tenpoCode', $aspitSession->workBrcCode());
        $stmt->bindStrValue('targetFileName', $targetFileName);
        $stmt->bindStrValue('targetFilePath', $targetFilePath);
        //INSERT実行
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            if (is_numeric($shoriId)) {
                return $shoriId;
            } else {
                throw new AspitDatabaseUnexpectedException();
            }
        } else {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]を異常終了に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateUploadLogStatusFailed(string $shoriId)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('shoriId', $shoriId);
        //UPDATE実行
        $stmt->executeSql();
    }
    //endregion

    //region waitUploadメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return string [L_アップロードログF].[処理ｽﾃｰﾀｽ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadLogStatus(string $shoriId): string
    {
        //SQL構築
        $sql = 'SELECT [処理ｽﾃｰﾀｽ] FROM [L_アップロードログF] WITH(NOLOCK) WHERE [処理ID] = :shoriId';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [L_アップロードログF].[処理ｽﾃｰﾀｽ]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * アップロード用のバッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $shoriId [L_アップロードログF].[処理ID]
     * @return int 更新行数
     */
    public function updateUploadLogStatus_ProcessingToFailed(string $shoriId): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [L_アップロードログF] SET
 [処理ｽﾃｰﾀｽ] = 999
 WHERE [処理ID] = :shoriId
   AND [処理ｽﾃｰﾀｽ] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('shoriId', $shoriId);
            //DELETE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }
    //endregion

    //region loadHistoryLayerメソッドでの利用を想定したサンプルメソッド
    /**
     * [L_ダウンロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array [L_ダウンロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadLog(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadLog($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_ダウンロード検索条件F] の取得処理（ダウンロード実行履歴の検索条件の取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $fcmode   FCMode
     * @param int    $keepDays 表示日数
     * @return array ３次元配列（ [ 処理ID =>[L_ダウンロード検索条件F]の２次元配列 ] という構造）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDownloadCriteria(string $fcmode, int $keepDays): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectListOfDownloadCriteria($fcmode, $this->programId, $keepDays);
    }

    /**
     * [L_アップロードログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param int $limitCount 抽出件数
     * @return array [L_アップロードログF]の２次元配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUploadHistory(int $limitCount): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT TOP 100
 [処理ID]
,[実行日時]
,[実行ユーザID]
,[処理ｽﾃｰﾀｽ]
,[対象件数]
,[処理件数]
,[エラー件数]
,[ファイル名]
,[処理対象ファイルパス]
,[バックアップファイルパス]
,[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
 AND ログ.[ログオン利用者区分] = :logonUserType
 ORDER BY ログ.[実行日時] DESC
SQL;
        $aspitSession = $this->getAspitSession();
        $sql = str_replace('TOP 100', "TOP $limitCount", $sql);
        if ($aspitSession->logonUserType() === UserType::ASPIT) {
            //管理者ユーザは一般ユーザの履歴を参照可能
            $sql = str_replace('AND ログ.[ログオン利用者区分] = :logonUserType', '', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        if ($aspitSession->logonUserType() !== UserType::ASPIT) {
            $stmt->bindIntValue('logonUserType', $aspitSession->logonUserType());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [L_プレビューログF] の取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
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
     * TODO: 使用しない場合サンプルメソッドは削除すること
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

    /**
     * [L_ダウンロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId   処理ID
     * @param string $fcmode    FCMode
     * @param string $programId プログラムID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectDownloadFileInfo(string $shoriId, string $fcmode, string $programId): array
    {
        $dao = new LDownloadLogDao($this->info);
        return $dao->selectDownloadFilePaths($shoriId, $fcmode, $programId);
    }

    /**
     * [L_アップロードログF] の取得処理（ダウンロードファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadFileInfo(string $shoriId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[バックアップファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        $aspitSession = $this->getAspitSession();

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindStrValue('programId', $this->programId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = $fileInfo['ファイル名'];
        $filePath = $fileInfo['バックアップファイルパス'];
        return [$fileName, $filePath];
    }

    /**
     * [L_アップロードログF] の取得処理（エラーファイルパスの取得）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param string $shoriId 処理ID
     * @return array [ダウンロード指定用のファイル名, ダウンロードさせるファイルのパス]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectUploadErrorFileInfo(string $shoriId): array
    {
        $aspitSession = $this->getAspitSession();
        //SQL構築
        $sql = <<<SQL
SELECT
 ログ.[ファイル名]
,ログ.[エラーファイルパス]
 FROM [L_アップロードログF] AS ログ WITH(NOLOCK)
 WHERE ログ.[処理ID] = :shoriId
 AND ログ.[ProgramId] = :programId
 AND ログ.[作業ユーザ企業CD] = :kigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);
        $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
        //１次元配列取得用
        $fileInfo = $stmt->selectFirstRow();
        $fileName = 'err_' . $fileInfo['ファイル名'];
        $filePath = $fileInfo['エラーファイルパス'];
        return [$fileName, $filePath];
    }
    //endregion
}
