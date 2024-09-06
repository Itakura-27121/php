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
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\Master\Item\Tmfb70Define;
use DateTimeImmutable;


/**
 * 「配送部門用配送・締時間設定(基本)」画面のDAOクラス。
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
 * @version  Rev 24.8.21  V2A9-516 配送締め時間設定の簡素化について（s-1231） 新規作成 by 伊藤
 */
class Tmfb70Dao extends BaseAspitFoodDao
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
     * 配送パターンセレクトボックス用データの取得処理。
     *
     * @return array 配送パターンセレクトボックス用データ
     * @throws AspitException DBエラー発生時
     */
    public function selectHaisouPatternList(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
[配送ﾊﾟﾀｰﾝCD]
,[配送ﾊﾟﾀｰﾝ名称]
 FROM
 [M_配送ﾊﾟﾀｰﾝ]
 WHERE
 [企業CD] = :kigyoCode
 ORDER BY
 [配送ﾊﾟﾀｰﾝCD]
SQL;
        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('kigyoCode', $aspitSession->workComCode());
        //複数項目取得
        return $stmt->selectKeyValueData();
    }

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
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $criteria 検索条件
     * @return bool
     * @throws AspitException DBエラー発生時
     */
    public function selectExistTenpoList(array $criteria): bool
    {
        //TODO: このサンプルのようにＤＡＯから他のＤＡＯのメソッドを呼んでもよい。
        $dao = new SelectboxTenpoDao($this->info);
        return $dao->selectExistList($criteria);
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

    //region セレクトボックス用のリスト取得メソッド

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

    /**
     * リードタイム、ピッキング日のリスト取得処理。
     *
     * [-1 => '', 0 => '当日（月）', 1 => '前日（日）', 2 => '２日前（土）', 3 => '３日前（金）', …]のようなリストを返却する
     *
     * @param int $days        リストに含める日数（基本的に、リードタイム=14、ピッキング日=9）
     * @param int $baseWeekday 基準曜日（1:日～7:土）。1～7以外の場合、曜日は付与しない。
     * @return array リードタイムリスト、ピッキング日リスト
     */
    public function selectPreviousDaysList(int $days, int $baseWeekday = 0): array
    {
        $options = [];
        $options[-1] = ''; //休日
        for ($i = 0; $i <= $days; $i++) {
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
            if ($baseWeekday >= 1 && $baseWeekday <= 7) {
                //基準曜日に対しての曜日を付与する
                $text .= '（' . DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)(($baseWeekday - 1 - $i % 7 + 7) % 7 + 1)) . '）';
            }
            $options[$i] = $text;
        }
        return $options;
    }

    //endregion

    //region getメソッドでの利用を想定したメソッド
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

    /**
     * 通常発注の配送更新前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationUpdateHaisou_normal(array $requestData, array $workData): array
    {
        //・[M_発注締時間配送]を取得
        $shimeTime1 = $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        //・[M_発注締時間配送_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], true);
        //・[M_配送部門用配送基本2014]を取得（★画面入力値から取得★）
        $haisou1 = [];
        for ($i = 1; $i <= 7; $i++) {
            $haisou1["納品日$i"] = $requestData["leadTime_$i"] ?? '-1';
        }
        $picking1 = $requestData["picking"] ?? '-1';
        //・[M_配送部門用配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], true);
        //・[M_配送ﾋﾟｯｷﾝｸﾞ日_追加]を取得
        $picking2 = $this->selectHaisouPickingData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], true);

        //・通常発注と追加発注の相関チェック
        $message = $this->validateNormalClosesBeforeAdditionalAndGetMessage($shimeTime1, $shimeTime2, $haisou1, $haisou2, Tmfb70Define::SEARCH_TYPE_HAISOU, false);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, $message];
        }

        //・ピッキング日の相関チェック
        $message = $this->validateExistPickingAndGetMessage($haisou1, $haisou2, $picking1, $picking2, false);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmfb70Define::RESULT_TYPE_VALID];
    }

    /**
     * 追加発注の配送更新前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationUpdateHaisou_additional(array $requestData, array $workData): array
    {
        //・[M_発注締時間配送]を取得
        $shimeTime1 = $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        //・[M_発注締時間配送_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], true);
        //・[M_配送部門用配送基本2014]を取得
        $haisou1 = $this->selectHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        //・[M_配送ﾋﾟｯｷﾝｸﾞ日]を取得
        $picking1 = $this->selectHaisouPickingData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        //・[M_配送部門用配送基本2014_追加]を取得（★画面入力値から取得★）
        $haisou2 = [];
        for ($i = 1; $i <= 7; $i++) {
            $haisou2["納品日$i"] = $requestData["leadTime_$i"] ?? '-1';
        }
        $picking2 = $requestData["picking"] ?? '-1';

        //・通常発注と追加発注の相関チェック
        $message = $this->validateNormalClosesBeforeAdditionalAndGetMessage($shimeTime1, $shimeTime2, $haisou1, $haisou2, Tmfb70Define::SEARCH_TYPE_HAISOU, true);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, $message];
        }

        //・ピッキング日の相関チェック
        $message = $this->validateExistPickingAndGetMessage($haisou1, $haisou2, $picking1, $picking2, true);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmfb70Define::RESULT_TYPE_VALID];
    }

    /**
     * 通常発注の締時間更新前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationUpdateShimeTime_normal(array $requestData, array $workData): array
    {
        //・[M_発注締時間配送]を取得（★画面入力値から取得★）
        $shimeTime1 = [];
        for ($i = 1; $i <= 7; $i++) {
            $shimeTime1["締時間$i"] = $requestData["shimeTime_$i"] ?? '';
        }
        //・[M_発注締時間配送_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], true);
        //・[M_配送部門用配送基本2014]を取得
        $haisou1 = $this->selectHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        //・[M_配送部門用配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], true);

        //・配送設定の存在チェック
        $message = $this->validateExistHaisouAndGetMessage($shimeTime1, $haisou1);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, $message];
        }

        //・通常発注と追加発注の相関チェック
        $message = $this->validateNormalClosesBeforeAdditionalAndGetMessage($shimeTime1, $shimeTime2, $haisou1, $haisou2, Tmfb70Define::SEARCH_TYPE_SHIME_TIME, false);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, $message];
        }

        //・締時間と臨時配送設定の相関チェック
        $specialHaisou = $this->selectSpecialHaisouByNonExistentShimeTime($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        $message = $this->validateExistSpecialHaisouAndGetMessage($shimeTime1, $specialHaisou);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmfb70Define::RESULT_TYPE_VALID];
    }

    /**
     * 配送設定の存在チェックと結果メッセージ取得処理
     *
     * - 締時間設定が存在しておらず配送設定が存在している場合エラー
     *
     * @param array $shimeTime [M_発注締時間配送]
     * @param array $haisou    [M_配送部門用配送基本2014]
     * @return string 結果メッセージ
     */
    private function validateExistHaisouAndGetMessage(array $shimeTime, array $haisou): string
    {
        if (!$this->notEmpty($haisou)) {
            //配送設定が存在しない場合OK
            return '';
        }

        //締時間設定が存在せず、配送設定が存在する曜日を抽出
        $weekdayList = [];
        for ($i = 1; $i <= 7; $i++) {
            if (!$this->notEmpty($shimeTime["締時間$i"]) && $haisou["納品日$i"] !== '-1') {
                $weekdayList[] = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$i) . '曜日';
            }
        }
        if ($this->notEmpty($weekdayList)) {
            return implode('、', $weekdayList) . "\nには個別の配送設定が存在するため、締時間の設定が必要です。";
        }

        //OK
        return '';
    }

    /**
     * 通常発注の先締めチェックと結果メッセージ取得処理
     *
     * - 通常発注設定が存在しておらず追加発注設定が存在する場合エラー
     * - 通常発注設定より追加発注設定が先に締められる場合エラー
     * - 通常発注設定と追加発注設定のどちらか片方が休日の場合エラー
     *
     * @param array  $shimeTime1   [M_発注締時間配送]
     * @param array  $shimeTime2   [M_発注締時間配送_追加]
     * @param array  $haisou1      [M_配送部門用配送基本2014]
     * @param array  $haisou2      [M_配送部門用配送基本2014_追加]
     * @param string $searchType   配送 or 締時間 の更新時
     * @param bool   $isAdditional false:通常発注の更新、true:追加発注の更新
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function validateNormalClosesBeforeAdditionalAndGetMessage(array $shimeTime1, array $shimeTime2, array $haisou1, array $haisou2, string $searchType, bool $isAdditional): string
    {
        if (!$isAdditional && (!$this->notEmpty($shimeTime2) || !$this->notEmpty($haisou2))) {
            //通常発注 → 追加発注が存在しない場合OK
            return '';
        }
        if ($isAdditional && (!$this->notEmpty($shimeTime1) || !$this->notEmpty($haisou1))) {
            //追加発注 → 通常発注が存在しない場合NG
            return "通常発注が未設定です。\n即受け追加発注は設定できません。";
        }

        $leadTimeList = $this->selectPreviousDaysList(14);
        $shimeTimeList = ['' => ''] + $this->selectSwitchTime(true);

        for ($i = 1; $i <= 7; $i++) {
            //リードタイムを取得
            $leadTime1 = $haisou1["納品日$i"] ?? '-1';
            $leadTime2 = $haisou2["納品日$i"] ?? '-1';
            //締時間を取得（[M_配送部門用配送基本2014]のリードタイムが示す曜日を基準とする）
            $baseWeekday = $leadTime1 !== '-1' ? ($i - 1 - $leadTime1 % 7 + 7) % 7 + 1 : $i;
            $switchTime1 = $shimeTimeList[$shimeTime1["締時間$baseWeekday"]];
            $switchTime2 = $shimeTimeList[$shimeTime2["締時間$baseWeekday"]];

            if ($leadTime1 !== '-1') {
                //指定有りの場合、以下のいずれか満たすときNG
                // 1.通常発注リードタイム < 追加発注リードタイム
                // 2.通常発注リードタイム = 追加発注リードタイム かつ 通常発注締時間 >= 追加発注締時間
                if ($leadTime1 < $leadTime2 || $leadTime1 === $leadTime2 && $switchTime1 >= $switchTime2) {
                    //NG
                    if ($searchType === Tmfb70Define::SEARCH_TYPE_HAISOU) {
                        $weekdayName = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$i) . '曜日';
                        $str = $isAdditional ? $leadTimeList[$leadTime2] : $leadTimeList[$leadTime1];
                    } else {
                        $weekdayName = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$baseWeekday) . '曜日';
                        $str = $isAdditional ? $switchTime2 : $switchTime1;
                    }
                    $around = $isAdditional ? '後' : '前';
                    return "同一納品日に対しては、通常発注が先に締まるように設定する必要があります。\n{$weekdayName}の設定を「{$str}」より{$around}に修正してください。";
                }
            } else {
                //-1(休日)の場合、追加発注が休日でないときNG
                if ($leadTime2 !== '-1') {
                    //NG
                    $weekdayName = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$i) . '曜日';
                    if ($isAdditional) {
                        return "{$weekdayName}は通常発注が休日設定されています。\n即受け追加発注は設定できません。";
                    } else {
                        return "{$weekdayName}は即受け追加発注が設定されています。\n通常発注は休日に設定できません。";
                    }
                }
            }
        }

        //OK
        return '';
    }

    /**
     * 締時間が未設定の臨時配送設定レコード取得処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectSpecialHaisouByNonExistentShimeTime(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 臨時配送.[納品日]
,臨時配送.[発注日]
 FROM
(SELECT
[企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送ﾊﾟﾀｰﾝCD]
,[納品日]
,[発注日]
,RANK() OVER
(PARTITION BY
 [発注日]
 ORDER BY
 [店舗CD] DESC
,[地区CD] DESC
,[配送部門CD] DESC
,[配送ﾊﾟﾀｰﾝCD]
) AS 優先度
 FROM [M_配送ｶﾚﾝﾀﾞ] WITH(NOLOCK)
 WHERE [企業CD] IN (0, :kigyoCode)
 AND [地区CD] IN (0, :chikuCode)
 AND [店舗CD] IN (0, :tenpoCode)
 AND [配送部門CD] IN (0, :haisouBumonCode)
 AND [配送ﾊﾟﾀｰﾝCD] IN (99999, :haisouPatternCode)
) AS 臨時配送
 WHERE 臨時配送.[納品日] >= CONVERT(VARCHAR, GETDATE(), 111)
 AND 臨時配送.[優先度] = 1
 AND NOT EXISTS
(SELECT *
 FROM [M_発注締時間配送] AS 基本締時間 WITH(NOLOCK)
 WHERE 基本締時間.[企業CD] = 臨時配送.[企業CD]
 AND 基本締時間.[地区CD] = 臨時配送.[地区CD]
 AND 基本締時間.[店舗CD] = 臨時配送.[店舗CD]
 AND 基本締時間.[配送部門CD] = 臨時配送.[配送部門CD]
 AND 基本締時間.[配送ﾊﾟﾀｰﾝCD] = 臨時配送.[配送ﾊﾟﾀｰﾝCD]
 AND 基本締時間.[発注日] = 臨時配送.[発注日]
 AND 基本締時間.[当日納品区分] = 0
)
 AND NOT EXISTS
(SELECT *
 FROM [M_店休日] WITH(NOLOCK)
 WHERE [M_店休日].[企業CD] = 臨時配送.[企業CD]
 AND [M_店休日].[店舗CD] = 臨時配送.[店舗CD]
 AND [M_店休日].[年月日] = 臨時配送.[発注日]
 AND [M_店休日].[企業CD] > 0
 AND [M_店休日].[店舗CD] > 0
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * ピッキング日の存在チェックと結果メッセージ取得処理
     *
     * - 通常発注設定のピッキング日が設定ありで追加発注設定のピッキング日が設定なしの場合エラー
     * - 通常発注設定のピッキング日が設定なしで追加発注設定のピッキング日が設定ありの場合エラー
     *
     * @param array  $haisou1      [M_配送部門用配送基本2014]
     * @param array  $haisou2      [M_配送部門用配送基本2014_追加]
     * @param string $picking1     [M_配送ﾋﾟｯｷﾝｸﾞ日]
     * @param string $picking2     [M_配送ﾋﾟｯｷﾝｸﾞ日_追加]
     * @param bool   $isAdditional false:通常発注の更新、true:追加発注の更新
     * @return string 結果メッセージ
     */
    private function validateExistPickingAndGetMessage(array $haisou1, array $haisou2, string $picking1, string $picking2, bool $isAdditional): string
    {
        //対の配送設定が存在しない場合、チェックOKとする
        if (!$isAdditional && !$this->notEmpty($haisou2) || $isAdditional && !$this->notEmpty($haisou1)) {
            return '';
        }

        //ピッキング日が設定ありかどうか判定する。
        $exist1 = $picking1 !== '-1';
        $exist2 = $picking2 !== '-1';

        //更新する発注によってメッセージ変更、片方が設定ありの場合NG
        if ($isAdditional) {
            //追加発注
            if ($exist1 && !$exist2) {
                return "通常発注でピッキング日が設定されているので、ピッキング日を設定してください。";
            }
            if (!$exist1 && $exist2) {
                return "通常発注でピッキング日が設定されていないので、ピッキング日の設定はできません。";
            }
        } else {
            //通常発注
            if (!$exist1 && $exist2) {
                return "即受け追加発注でピッキング日が設定されているので、ピッキング日を設定してください。";
            }
            if ($exist1 && !$exist2) {
                return "即受け追加発注でピッキング日が設定されていないので、ピッキング日の設定はできません。\nピッキング日を設定する場合は一度即受け追加発注の設定を削除してください。";
            }
        }

        //OK
        return '';
    }

    /**
     * 臨時配送設定の存在チェックと結果メッセージ取得処理
     *
     * - 締時間設定が存在しておらず臨時配送設定の締時間が設定なしの場合エラー
     *
     * @param array $shimeTime     上位設定を加味した[M_発注締時間配送]
     * @param array $specialHaisou 締時間が未設定の臨時配送設定
     * @return string 結果メッセージ
     */
    private function validateExistSpecialHaisouAndGetMessage(array $shimeTime, array $specialHaisou): string
    {
        if (!$this->notEmpty($specialHaisou)) {
            //締時間が設定されていない臨時設定が無い場合OK
            return '';
        }

        for ($i = 1; $i <= 7; $i++) {
            //締時間が設定されてない曜日についてチェックする
            if (!$this->notEmpty($shimeTime["締時間$i"])) {
                $itemList = array_filter($specialHaisou, function ($item) use ($i) {
                    return DateTimeUtility::getWeekdayNumber(date_create_immutable($item['発注日'])) === (string)$i;
                });
                if ($this->notEmpty($itemList)) {
                    //NG
                    //対象の発注日を全て表示する
                    $messageList = [];
                    foreach ($itemList as $item) {
                        $messageList[] = "{$item['納品日']}に配送設定が存在するため、{$item['発注日']}に締時間の設定が必要です。";
                    }
                    if ($this->notEmpty($messageList)) {
                        $weekdayName = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$i) . '曜日';
                        return implode("\n", $messageList) . "\n{$weekdayName}の締時間は未設定にできません。";
                    }
                }
            }
        }

        //OK
        return '';
    }

    /**
     * 追加発注の締時間更新前チェック結果の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationUpdateShimeTime_additional(array $requestData, array $workData): array
    {
        //・[M_発注締時間配送]を取得
        $shimeTime1 = $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        //・[M_発注締時間配送_追加]を取得（★画面入力値から取得★）
        $shimeTime2 = [];
        for ($i = 1; $i <= 7; $i++) {
            $shimeTime2["締時間$i"] = $requestData["shimeTime_$i"] ?? '';
        }
        //・[M_配送部門用配送基本2014]を取得
        $haisou1 = $this->selectHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        //・[M_配送部門用配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], true);

        //・配送設定の存在チェック
        $message = $this->validateExistHaisouAndGetMessage($shimeTime2, $haisou2);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, $message];
        }

        //・通常発注と追加発注の相関チェック
        $message = $this->validateNormalClosesBeforeAdditionalAndGetMessage($shimeTime1, $shimeTime2, $haisou1, $haisou2, Tmfb70Define::SEARCH_TYPE_SHIME_TIME, true);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, $message];
        }

        //OK
        return [Tmfb70Define::RESULT_TYPE_VALID];
    }

    /**
     * 通常発注の配送削除前チェック結果の取得処理。
     *
     * @param array $workData 選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidationDeleteHaisou_normal(array $workData): array
    {
        //・[M_発注締時間配送_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], true);
        //・[M_配送部門用配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], true);

        if ($this->notEmpty($shimeTime2) || $this->notEmpty($haisou2)) {
            //即受け追加発注が存在する場合NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, "即受追加発注設定があるので削除できません。"];
        }

        //OK（確認）
        return [Tmfb70Define::RESULT_TYPE_CONFIRM, "上位設定に準拠します。\n削除してよろしいですか？"];
    }

    /**
     * 追加発注の配送削除前チェック結果の取得処理。
     *
     * @param array $workData 選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationDeleteHaisou_additional(array $workData): array
    {
        switch ($workData['参照区分']) {
            case Tmfb70Define::ROW_TYPE_BASIC:
                //OK（確認）
                return [Tmfb70Define::RESULT_TYPE_CONFIRM, "上位設定に準拠します。\n削除してよろしいですか？"];
            case Tmfb70Define::ROW_TYPE_CHIKU:
            case Tmfb70Define::ROW_TYPE_TENPO:
                //OK（確認）
                return [Tmfb70Define::RESULT_TYPE_CONFIRM, "即受け追加発注設定を削除すると発注入力済みのものが締められない可能性があります。\n削除してよろしいですか？"];
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
    }

    /**
     * 通常発注の締時間削除前チェック結果の取得処理。
     *
     * @param array $workData 選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationDeleteShimeTime_normal(array $workData): array
    {
        //・[M_発注締時間配送]を取得（上位設定を含む）
        $shimeTime1 = [];
        switch ($workData['参照区分']) {
            case Tmfb70Define::ROW_TYPE_BASIC:
                //基本設定に上位設定は存在しない
                break;
            case Tmfb70Define::ROW_TYPE_CHIKU:
                //・締時間（基本設定）
                $shimeTime1 = $this->selectShimeTimeData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD']);
                break;
            case Tmfb70Define::ROW_TYPE_TENPO:
                //・締時間（地区 > 基本設定）
                $shimeTime1 = $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], '0', $workData['配送部門CD'], $workData['配送パターンCD']);
                if (!$this->notEmpty($shimeTime1)) {
                    $shimeTime1 = $this->selectShimeTimeData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD']);
                }
                break;
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
        //・[M_発注締時間配送_追加]を取得
        $shimeTime2 = $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], true);
        //・[M_配送部門用配送基本2014]を取得
        $haisou1 = $this->selectHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        //・[M_配送部門用配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], true);

        if ($this->notEmpty($shimeTime2) || $this->notEmpty($haisou2)) {
            //即受け追加発注が存在する場合NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, "即受追加発注設定があるので削除できません。"];
        }

        //・配送設定の存在チェック
        $message = $this->validateExistHaisouAndGetMessage($shimeTime1, $haisou1);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, $message];
        }

        //・締時間と臨時配送設定の相関チェック
        $specialHaisou = $this->selectSpecialHaisouByNonExistentShimeTime($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        $message = $this->validateExistSpecialHaisouAndGetMessage($shimeTime1, $specialHaisou);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, $message];
        }

        switch ($workData['参照区分']) {
            case Tmfb70Define::ROW_TYPE_BASIC:
                //OK
                return [Tmfb70Define::RESULT_TYPE_VALID];
            case Tmfb70Define::ROW_TYPE_CHIKU:
            case Tmfb70Define::ROW_TYPE_TENPO:
                //OK（確認）
                return [Tmfb70Define::RESULT_TYPE_CONFIRM, "上位設定に準拠します。\n削除してよろしいですか？"];
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
    }

    /**
     * 追加発注の締時間削除前チェック結果の取得処理。
     *
     * @param array $workData 選択データ
     * @return array [結果タイプ, 結果メッセージ]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectValidationDeleteShimeTime_additional(array $workData): array
    {
        //・[M_発注締時間配送_追加]を取得（上位設定を含む）
        $shimeTime2 = [];
        switch ($workData['参照区分']) {
            case Tmfb70Define::ROW_TYPE_BASIC:
                //基本設定に上位設定は存在しない
                break;
            case Tmfb70Define::ROW_TYPE_CHIKU:
                //・締時間（基本設定）
                $shimeTime2 = $this->selectShimeTimeData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], true);
                break;
            case Tmfb70Define::ROW_TYPE_TENPO:
                //・締時間（地区 > 基本設定）
                $shimeTime2 = $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], '0', $workData['配送部門CD'], $workData['配送パターンCD'], true);
                if (!$this->notEmpty($shimeTime2)) {
                    $shimeTime2 = $this->selectShimeTimeData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], true);
                }
                break;
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
        //・M_配送部門用配送基本2014_追加]を取得
        $haisou2 = $this->selectHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], true);

        //・配送設定の存在チェック
        $message = $this->validateExistHaisouAndGetMessage($shimeTime2, $haisou2);
        if ($this->notEmpty($message)) {
            //NG
            return [Tmfb70Define::RESULT_TYPE_ERROR, $message];
        }

        switch ($workData['参照区分']) {
            case Tmfb70Define::ROW_TYPE_BASIC:
                //OK
                return [Tmfb70Define::RESULT_TYPE_VALID];
            case Tmfb70Define::ROW_TYPE_CHIKU:
            case Tmfb70Define::ROW_TYPE_TENPO:
                //OK（確認）
                return [Tmfb70Define::RESULT_TYPE_CONFIRM, "上位設定に準拠します。\n削除してよろしいですか？"];
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
    }

    //endregion

    //region ワークテーブルの操作関連のサンプルメソッド群
    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime [WM_配送部門用配送締時間基本設定].[作成日時]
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

        //UPDATE実行
        //・配送設定の更新
        if ($criteria['searchType'] === Tmfb70Define::SEARCH_TYPE_HAISOU) {
            $this->updateWorkHaisou($createDateTime, $criteria);
        }

        //・締時間の更新
        $this->updateWorkShimeTime($createDateTime, $criteria);

        //・個別設定が無いワークを削除
        if ($criteria['customOnly'] === ExistsFilter::EXISTS) {
            $rowCount -= $this->deleteWorkTableByNonExistent($createDateTime, $criteria);
        }

        //・配送休日の更新
        if ($criteria['searchType'] === Tmfb70Define::SEARCH_TYPE_HAISOU) {
            $this->updateWorkHolidays($createDateTime, $criteria);
        }

        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [WM_配送部門用配送締時間基本設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_配送部門用配送締時間基本設定]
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
     * @param string $createDateTime [WM_配送部門用配送締時間基本設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築（※INSERT時(※3回)に、SELECT部分を基本設定、地区設定、店舗設定用のSELECT文でreplaceする）
        $sql = <<<SQL
INSERT INTO [WM_配送部門用配送締時間基本設定]
([作成日時]
,[AspitID]
,[企業CD]
,[配送部門CD]
,[地区CD]
,[店舗CD]
,[配送パターンCD]
,[参照区分]
,[コード]
,[名称]
,[上位名称]
,[上位地区CD]
)
SELECT '','',0,0,0,0,0,0,0,'','',0
SQL;

        $aspitSession = $this->getAspitSession();

        //---------------------------------------------------------
        // ここまでがINSERT～SELECT～FROM～JOIN～WHERE句固定条件の部分
        // 残りの条件は後述
        //---------------------------------------------------------

        //・SQL実行（基本設定、地区設定、店舗設定の3回）
        //定数を展開する
        $def = function ($s) {
            return $s;
        };

        $selectList = [];
        //基本設定
        $selectList['basic'] = <<<SQL
SELECT DISTINCT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[企業CD]
,:haisouBumonCode_1 AS [配送部門CD]
,0 AS [地区CD]
,0 AS [店舗CD]
,:haisouPattern AS [配送パターンCD]
,{$def(Tmfb70Define::ROW_TYPE_BASIC)} AS [参照区分]
,0 AS [コード]
,'基本設定' AS [名称]
,NULL AS [上位名称]
,0 AS 上位地区CD
 FROM [M_企業] WITH(NOLOCK)
 WHERE [M_企業].[企業CD] = :kigyoCode
SQL;
        //地区設定
        $selectList['chiku'] = <<<SQL
SELECT DISTINCT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_店舗].[企業CD]
,:haisouBumonCode_1 AS [配送部門CD]
,[M_店舗].[地区CD] AS [地区CD]
,0 AS [店舗CD]
,:haisouPattern AS [配送パターンCD]
,{$def(Tmfb70Define::ROW_TYPE_CHIKU)} AS [参照区分]
,[M_店舗].[地区CD] AS [コード]
,[M_地区].[地区名称] AS [名称]
,'基本設定'AS [上位名称]
,[M_店舗].[地区CD] AS 上位地区CD
 FROM [M_地区] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
  ON [M_店舗].[地区CD] = [M_地区].[地区CD]
  AND [M_店舗].[企業CD] = [M_地区].[企業CD]
SQL;
        //店舗設定
        $selectList['tenpo'] = <<<SQL
SELECT
 :createDateTime AS [作成日時]
,:aspitId AS [AspitID]
,[M_店舗].[企業CD]
,:haisouBumonCode_1 AS [配送部門CD]
,0 AS [地区CD]
,[M_店舗].[店舗CD]
,:haisouPattern AS [配送パターンCD]
,{$def(Tmfb70Define::ROW_TYPE_TENPO)} AS [参照区分]
,[M_店舗].[店舗CD] AS [コード]
,[M_店舗].[店舗名称] AS [名称]
,[M_地区].[地区名称] AS [上位名称]
,[M_店舗].[地区CD] AS 上位地区CD
 FROM [M_地区] WITH(NOLOCK)
 INNER JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[地区CD] = [M_地区].[地区CD]
 AND [M_店舗].[企業CD] = [M_地区].[企業CD]
SQL;
        $count = 0;
        foreach ($selectList as $key => $value) {
            $parameterInfoList = new ParameterInfoList();
            $parameterInfoList->addStrValue('createDateTime', $createDateTime);
            $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
            $parameterInfoList->addIntValue('haisouBumonCode_1', $criteria['haisouBumonCode']);
            $parameterInfoList->addIntValue('haisouPattern', $criteria['haisouPattern']);
            $parameterInfoList->addIntValue("kigyoCode", $aspitSession->workComCode());
            if ($key !== 'basic') {
                //地区・店舗の場合
                $subQuery = $this->getSelectedTenpoSubQuery_kigyo($criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
                $value .= <<<PARTS
                INNER JOIN ($subQuery) AS 店舗サブクエリ
                ON  店舗サブクエリ.[企業CD] = [M_店舗].[企業CD]
                AND 店舗サブクエリ.[店舗CD] = [M_店舗].[店舗CD]
                PARTS;

                //--------------------
                // 配送設定（設定/未設定）
                //--------------------
                if ($criteria['haisouType'] === Tmfb70Define::HAISOU_SETTING_EXISTS) {
                    $value .= <<<PARTS
                    INNER JOIN [M_配送店舗設定] WITH(NOLOCK)
                    ON [M_配送店舗設定].[企業CD] = [M_店舗].[企業CD]
                    AND [M_配送店舗設定].[店舗CD] = [M_店舗].[店舗CD]
                    PARTS;
                } else if ($criteria['haisouType'] === Tmfb70Define::HAISOU_SETTING_NOT_EXISTS) {
                    $value .= <<<PARTS
                    LEFT JOIN [M_配送店舗設定] WITH(NOLOCK)
                    ON [M_配送店舗設定].[企業CD] = [M_店舗].[企業CD]
                    AND [M_配送店舗設定].[店舗CD] = [M_店舗].[店舗CD]
                    PARTS;
                }

                $value .= " WHERE [M_店舗].[企業CD] = :kigyoCode AND [M_店舗].[店舗CD] <> :tenpoCode";
                $parameterInfoList->addIntValue("tenpoCode", $criteria['haisouBumonCode']);

                if ($criteria['haisouType'] === Tmfb70Define::HAISOU_SETTING_EXISTS) {
                    $value .= ' AND [M_配送店舗設定].[配送部門CD] = :haisouBumonCode_2';
                    $parameterInfoList->addIntValue('haisouBumonCode_2', $criteria['haisouBumonCode']);
                } else if ($criteria['haisouType'] === Tmfb70Define::HAISOU_SETTING_NOT_EXISTS) {
                    $value .= ' AND [M_配送店舗設定].[企業CD] IS NULL';
                }

                //--------------------
                // 店舗名
                //--------------------
                if (!in_array('0', $criteria['tenpo'])) {
                    $partsList = [];
                    for ($idx = 0; $idx < count($criteria['tenpo']); $idx++) {
                        $tenpoParameter = ':tenpoPkey_' . str_pad((string)$idx, 4, '0', STR_PAD_LEFT);
                        $parameterInfoList->addStrValue($tenpoParameter, $criteria['tenpo'][$idx]);
                        $partsList[] = $tenpoParameter;
                    }
                    $value .= " AND RIGHT('00000000' + CONVERT(VARCHAR, [M_店舗].[企業CD]), 8) + RIGHT('0000' + CONVERT(VARCHAR, [M_店舗].[店舗CD]), 4) IN (" . implode(',', $partsList) . ')';
                }

                if ($key === 'chiku') {
                    //地区の場合
                    $value .= ' GROUP BY [M_店舗].[企業CD],[M_店舗].[地区CD],[M_地区].[地区名称]';
                }
            }

            //プリペアドステートメント
            $stmt = $this->prepare(str_replace("SELECT '','',0,0,0,0,0,0,0,'','',0", $value, $sql));
            $stmt->bindParameterInfoList($parameterInfoList);
            if ($key !== 'basic') {
                $this->bindSelectedTenpoValue($stmt, $criteria['fcmode'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix');
            }
            $count += $stmt->executeSql();
        }
        return $count;
    }

    /**
     * ワークテーブルの配送設定更新処理。
     *
     * [WM_配送部門用配送締時間基本設定]の以下の項目を更新
     * ・[納品日1]
     * ・[納品日2]
     * ・[納品日3]
     * ・[納品日4]
     * ・[納品日5]
     * ・[納品日6]
     * ・[納品日7]
     * ・[ピッキング日]
     * ・[通常発注有無]
     * ・[追加発注有無]
     * ・[ピッキング有無]
     *
     * @param string $createDateTime [WM_配送部門用配送締時間基本設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkHaisou(string $createDateTime, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE TMP SET
 [行番号] = NULL
 FROM [WM_配送部門用配送締時間基本設定] AS TMP
 LEFT JOIN [M_配送部門用配送基本2014] AS 個別配送 WITH(NOLOCK)
 ON 個別配送.[企業CD] = TMP.[企業CD]
 AND 個別配送.[地区CD] = TMP.[地区CD]
 AND 個別配送.[店舗CD] = TMP.[店舗CD]
 AND 個別配送.[配送部門CD] = TMP.[配送部門CD]
 AND 個別配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送部門用配送基本2014] AS 地区配送 WITH(NOLOCK)
 ON 地区配送.[企業CD] = TMP.[企業CD]
 AND 地区配送.[地区CD] = TMP.[地区CD]
 AND 地区配送.[地区CD] <> 0
 AND 地区配送.[店舗CD] = 0
 AND 地区配送.[配送部門CD] = TMP.[配送部門CD]
 AND 地区配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送部門用配送基本2014] AS 基本配送 WITH(NOLOCK)
 ON 基本配送.[企業CD] = TMP.[企業CD]
 AND 基本配送.[地区CD] = 0
 AND 基本配送.[店舗CD] = 0
 AND 基本配送.[配送部門CD] = TMP.[配送部門CD]
 AND 基本配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送ﾋﾟｯｷﾝｸﾞ日] AS 配送ピッキング日 WITH(NOLOCK)
 ON 配送ピッキング日.[企業CD] = TMP.[企業CD]
 AND 配送ピッキング日.[地区CD] = TMP.[地区CD]
 AND 配送ピッキング日.[店舗CD] = TMP.[店舗CD]
 AND 配送ピッキング日.[配送部門CD] = TMP.[配送部門CD]
 AND 配送ピッキング日.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送ﾋﾟｯｷﾝｸﾞ日] AS 地区ピッキング日 WITH(NOLOCK)
 ON 地区ピッキング日.[企業CD] = TMP.[企業CD]
 AND 地区ピッキング日.[地区CD] <> 0
 AND 地区ピッキング日.[店舗CD] = 0
 AND 地区ピッキング日.[配送部門CD] = TMP.[配送部門CD]
 AND 地区ピッキング日.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送ﾋﾟｯｷﾝｸﾞ日] AS 基本ピッキング日 WITH(NOLOCK)
 ON 基本ピッキング日.[企業CD] = TMP.[企業CD]
 AND 基本ピッキング日.[地区CD] = 0
 AND 基本ピッキング日.[店舗CD] = 0
 AND 基本ピッキング日.[配送部門CD] = TMP.[配送部門CD]
 AND 基本ピッキング日.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送部門用配送基本2014_追加] AS 個別配送_追加 WITH(NOLOCK)
 ON 個別配送_追加.[企業CD] = TMP.[企業CD]
 AND 個別配送_追加.[地区CD] = TMP.[地区CD]
 AND 個別配送_追加.[店舗CD] = TMP.[店舗CD]
 AND 個別配送_追加.[配送部門CD] = TMP.[配送部門CD]
 AND 個別配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送部門用配送基本2014_追加] AS 地区配送_追加 WITH(NOLOCK)
 ON 地区配送_追加.[企業CD] = TMP.[企業CD]
 AND 地区配送_追加.[地区CD] = TMP.[地区CD]
 AND 地区配送_追加.[地区CD] <> 0
 AND 地区配送_追加.[店舗CD] = 0
 AND 地区配送_追加.[配送部門CD] = TMP.[配送部門CD]
 AND 地区配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送部門用配送基本2014_追加] AS 基本配送_追加 WITH(NOLOCK)
 ON 基本配送_追加.[企業CD] = TMP.[企業CD]
 AND 基本配送_追加.[地区CD] = 0
 AND 基本配送_追加.[店舗CD] = 0
 AND 基本配送_追加.[配送部門CD] = TMP.[配送部門CD]
 AND 基本配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送ﾋﾟｯｷﾝｸﾞ日_追加] AS 配送ピッキング日_追加 WITH(NOLOCK)
 ON 配送ピッキング日_追加.[企業CD] = TMP.[企業CD]
 AND 配送ピッキング日_追加.[地区CD] = TMP.[地区CD]
 AND 配送ピッキング日_追加.[店舗CD] = TMP.[店舗CD]
 AND 配送ピッキング日_追加.[配送部門CD] = TMP.[配送部門CD]
 AND 配送ピッキング日_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送ﾋﾟｯｷﾝｸﾞ日_追加] AS 地区ピッキング日_追加 WITH(NOLOCK)
 ON 地区ピッキング日_追加.[企業CD] = TMP.[企業CD]
 AND 地区ピッキング日_追加.[地区CD] <> 0
 AND 地区ピッキング日_追加.[店舗CD] = 0
 AND 地区ピッキング日_追加.[配送部門CD] = TMP.[配送部門CD]
 AND 地区ピッキング日_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送ﾋﾟｯｷﾝｸﾞ日_追加] AS 基本ピッキング日_追加 WITH(NOLOCK)
 ON 基本ピッキング日_追加.[企業CD] = TMP.[企業CD]
 AND 基本ピッキング日_追加.[地区CD] = 0
 AND 基本ピッキング日_追加.[店舗CD] = 0
 AND 基本ピッキング日_追加.[配送部門CD] = TMP.[配送部門CD]
 AND 基本ピッキング日_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 WHERE TMP.[作成日時] = :createDateTime
 AND TMP.[AspitID] = :aspitId
SQL;
        //表示情報：通常発注の場合True
        $isNormalJuchu = $criteria['hacchuType'] === Tmfb70Define::HACCHU_TYPE_NORMAL;

        //項目更新リスト（納品日1～7、ピッキング日1～7、通常発注有無、追加発注有無、ピッキング有無）
        $updateList = [];

        //・納品日1～7
        for ($i = 1; $i <= 7; $i++) {
            if ($isNormalJuchu) {
                //-- 通常発注
                $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0 THEN 個別配送.[納品日$i]
      WHEN 地区配送.[企業CD] > 0 THEN 地区配送.[納品日$i]
      ELSE 基本配送.[納品日$i]
 END
PARTS;
            } else {
                //-- 即受け追加発注
                $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0
        OR 個別配送_追加.[企業CD] > 0
        OR 地区配送.[企業CD] > 0 AND 地区配送_追加.[企業CD] IS NULL THEN 個別配送_追加.[納品日$i]
      WHEN 地区配送_追加.[企業CD] > 0 THEN 地区配送_追加.[納品日$i]
      ELSE 地区配送_追加.[納品日$i]
 END
PARTS;
            }
            $updateList[] = "[納品日$i] = $parts";
        }

        if ($criteria['overwriteWithParent'] === EnableFilter::ENABLE) {
            //-- 表示条件：上位の設定情報を表示する
            //・ピッキング日
            if ($isNormalJuchu) {
                //-- 通常発注
                $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0 THEN 配送ピッキング日.[ﾋﾟｯｷﾝｸﾞ日]
      WHEN 地区配送.[企業CD] > 0 THEN 地区ピッキング日.[ﾋﾟｯｷﾝｸﾞ日]
      ELSE 基本ピッキング日.[ﾋﾟｯｷﾝｸﾞ日]
 END
PARTS;
            } else {
                //-- 即受け追加発注
                $parts = <<<PARTS
 CASE WHEN 個別配送.[企業CD] > 0
        OR 個別配送_追加.[企業CD] > 0
        OR 地区配送.[企業CD] > 0 AND 地区配送_追加.[企業CD] IS NULL THEN 配送ピッキング日_追加.[ﾋﾟｯｷﾝｸﾞ日]
      WHEN 地区配送_追加.[企業CD] > 0 THEN 地区ピッキング日_追加.[ﾋﾟｯｷﾝｸﾞ日]
      ELSE 基本ピッキング日_追加.[ﾋﾟｯｷﾝｸﾞ日]
 END
PARTS;
            }
        } else {
            //-- 表示条件：上位の設定情報を表示しない
            if ($isNormalJuchu) {
                //-- 通常発注
                $parts = "配送ピッキング日.[ﾋﾟｯｷﾝｸﾞ日]";
            } else {
                //-- 即受け追加発注
                $parts = "配送ピッキング日_追加.[ﾋﾟｯｷﾝｸﾞ日]";
            }
        }

        $updateList[] = "[ピッキング日] = $parts";

        //・通常発注有無
        $list = [];
        for ($i = 1; $i <= 7; $i++) {
            $list[] = "個別配送.[納品日$i] IS NOT NULL";
        }
        $updateList[] = '[通常発注有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';

        //・追加発注有無
        $list = [];
        for ($i = 1; $i <= 7; $i++) {
            $list[] = "個別配送_追加.[納品日$i] IS NOT NULL";
        }
        $updateList[] = '[追加発注有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';

        //プリペアドステートメント
        $stmt = $this->prepare(str_replace('[行番号] = NULL', implode(',', $updateList), $sql));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ワークテーブルの締時間設定更新処理。
     *
     * [WM_配送部門用配送締時間基本設定]の以下の項目を更新
     * ・[締時間1]
     * ・[締時間2]
     * ・[締時間3]
     * ・[締時間4]
     * ・[締時間5]
     * ・[締時間6]
     * ・[締時間7]
     * ・[通常発注有無] （「検索条件：締時間」の場合）
     * ・[追加発注有無] （「検索条件：締時間」の場合）
     *
     * @param string $createDateTime [WM_配送部門用配送締時間基本設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkShimeTime(string $createDateTime, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE TMP SET
 [行番号] = NULL
 FROM [WM_配送部門用配送締時間基本設定] AS TMP
 LEFT JOIN [M_発注締時間配送] AS 個別締時間
 ON 個別締時間.[企業CD] = TMP.[企業CD]
 AND 個別締時間.[地区CD] = TMP.[地区CD]
 AND 個別締時間.[店舗CD] = TMP.[店舗CD]
 AND 個別締時間.[配送部門CD] = TMP.[配送部門CD]
 AND 個別締時間.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間配送] AS 地区締時間
 ON 地区締時間.[企業CD] = TMP.[企業CD]
 AND 地区締時間.[地区CD] = TMP.[上位地区CD]
 AND 地区締時間.[地区CD] <> 0
 AND 地区締時間.[店舗CD] = 0
 AND 地区締時間.[配送部門CD] = TMP.[配送部門CD]
 AND 地区締時間.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間配送] AS 基本締時間
 ON 基本締時間.[企業CD] = TMP.[企業CD]
 AND 基本締時間.[地区CD] = 0
 AND 基本締時間.[店舗CD] = 0
 AND 基本締時間.[配送部門CD] = TMP.[配送部門CD]
 AND 基本締時間.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間配送_追加] AS 個別締時間_追加
 ON 個別締時間_追加.[企業CD] = TMP.[企業CD]
 AND 個別締時間_追加.[地区CD] = TMP.[地区CD]
 AND 個別締時間_追加.[店舗CD] = TMP.[店舗CD]
 AND 個別締時間_追加.[配送部門CD] = TMP.[配送部門CD]
 AND 個別締時間_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間配送_追加] AS 地区締時間_追加
 ON 地区締時間_追加.[企業CD] = TMP.[企業CD]
 AND 地区締時間_追加.[地区CD] = TMP.[上位地区CD]
 AND 地区締時間_追加.[地区CD] <> 0
 AND 地区締時間_追加.[店舗CD] = 0
 AND 地区締時間_追加.[配送部門CD] = TMP.[配送部門CD]
 AND 地区締時間_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_発注締時間配送_追加] AS 基本締時間_追加
 ON 基本締時間_追加.[企業CD] = TMP.[企業CD]
 AND 基本締時間_追加.[地区CD] = 0
 AND 基本締時間_追加.[店舗CD] = 0
 AND 基本締時間_追加.[配送部門CD] = TMP.[配送部門CD]
 AND 基本締時間_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 WHERE TMP.[作成日時] = :createDateTime
 AND TMP.[AspitID] = :aspitId
SQL;
        //１．[M_発注締時間配送]をサブクエリに置換（共通項がある部分をstr_replace()を活用して記述）
        $subQuery = <<<SQL
(SELECT
 [企業CD],[配送部門CD],[地区CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
,MAX([発注締時間]) AS 締時間
 FROM [M_発注締時間配送] WITH(NOLOCK)
 WHERE [当日納品区分] = 0 AND [発注日] = '9999/99/99'
 GROUP BY [企業CD],[配送部門CD],[地区CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
)
SQL;
        $sql = str_replace('[M_発注締時間配送]', $subQuery, $sql);

        //２．[M_発注締時間配送_追加]をサブクエリに置換（共通項がある部分をstr_replace()を活用して記述）
        $subQuery = <<<SQL
(SELECT
 [企業CD],[配送部門CD],[地区CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
,MAX([発注締時間]) AS 締時間
 FROM [M_発注締時間配送_追加] WITH(NOLOCK)
 WHERE [当日納品区分] = 0 AND [発注日] = '9999/99/99'
 GROUP BY [企業CD],[配送部門CD],[地区CD],[店舗CD],[配送ﾊﾟﾀｰﾝCD]
)
SQL;
        $sql = str_replace('[M_発注締時間配送_追加]', $subQuery, $sql);

        //３．サブクエリのSELECT句を、発注曜日ごとの発注締時間に置換（共通項がある部分をstr_replace()を活用して記述）
        $selectList = [];
        for ($i = 1; $i <= 7; $i++) {
            $selectList[] = "MAX(CASE WHEN [発注曜日] = $i THEN [発注締時間] END) AS 締時間$i";
        }
        $sql = str_replace('MAX([発注締時間]) AS 締時間', implode(',', $selectList), $sql);

        //４．UPDATEする項目を構築
        //項目更新リスト（締時間1～7、通常発注有無、追加発注有無）
        $updateList = [];

        //・締時間1～7
        for ($i = 1; $i <= 7; $i++) {
            if ($criteria['hacchuType'] === Tmfb70Define::HACCHU_TYPE_NORMAL) {
                //-- 通常発注
                $parts = <<<PARTS
 CASE WHEN 個別締時間.[企業CD] > 0 THEN 個別締時間.[締時間$i]
      WHEN 地区締時間.[企業CD] > 0 THEN 地区締時間.[締時間$i]
      ELSE 基本締時間.[締時間$i]
 END
PARTS;
            } else {
                //-- 即受け追加発注
                $parts = <<<PARTS
 CASE WHEN 個別締時間.[企業CD] > 0
        OR 個別締時間_追加.[企業CD] > 0
        OR 地区締時間.[企業CD] > 0 AND 地区締時間_追加.[企業CD] IS NULL THEN 個別締時間_追加.[締時間$i]
      WHEN 地区締時間_追加.[企業CD] > 0 THEN 地区締時間_追加.[締時間$i]
      ELSE 基本締時間_追加.[締時間$i]
 END
PARTS;
            }
            $updateList[] = "[締時間$i] = $parts";
        }

        if ($criteria['searchType'] === Tmfb70Define::SEARCH_TYPE_SHIME_TIME) {
            //「検索条件：締時間」の場合に更新する（「検索条件：配送」の場合は、配送設定更新処理で更新済み）

            //・通常発注有無
            $list = [];
            for ($i = 1; $i <= 7; $i++) {
                $list[] = "個別締時間.[締時間$i] IS NOT NULL";
            }
            $updateList[] = '[通常発注有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';

            //・追加発注有無
            $list = [];
            for ($i = 1; $i <= 7; $i++) {
                $list[] = "個別締時間_追加.[締時間$i] IS NOT NULL";
            }
            $updateList[] = '[追加発注有無] = CASE WHEN ' . implode(' OR ', $list) . ' THEN 1 ELSE 0 END';
        }

        //プリペアドステートメント
        $stmt = $this->prepare(str_replace('[行番号] = NULL', implode(',', $updateList), $sql));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * 個別設定が存在しないワークテーブルを削除
     *
     * @param string $createDateTime [WM_配送部門用配送締時間基本設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int DELETE件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTableByNonExistent(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [WM_配送部門用配送締時間基本設定]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        if ($criteria['hacchuType'] === Tmfb70Define::HACCHU_TYPE_NORMAL) {
            $sql .= ' AND [通常発注有無] = 0';
        } else {
            $sql .= ' AND [追加発注有無] = 0';
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの配送休日更新処理。
     *
     * @param string $createDateTime [WM_配送部門用配送締時間基本設定].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkHolidays(string $createDateTime, array $criteria)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE TMP SET
 [配送休日] = NULL
 FROM [WM_配送部門用配送締時間基本設定] AS TMP
 LEFT JOIN [M_配送部門用配送休日設定] AS 個別配送休日
 ON 個別配送休日.[企業CD] = TMP.[企業CD]
 AND 個別配送休日.[地区CD] = TMP.[地区CD]
 AND 個別配送休日.[店舗CD] = TMP.[店舗CD]
 AND 個別配送休日.[配送部門CD] = TMP.[配送部門CD]
 AND 個別配送休日.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送部門用配送休日設定] AS 地区配送休日
 ON 地区配送休日.[企業CD] = TMP.[企業CD]
 AND 地区配送休日.[地区CD] <> 0
 AND 地区配送休日.[店舗CD] = 0
 AND 地区配送休日.[配送部門CD] = TMP.[配送部門CD]
 AND 地区配送休日.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 LEFT JOIN [M_配送部門用配送休日設定] AS 基本配送休日
 ON 基本配送休日.[企業CD] = TMP.[企業CD]
 AND 基本配送休日.[地区CD] = 0
 AND 基本配送休日.[店舗CD] = 0
 AND 基本配送休日.[配送部門CD] = TMP.[配送部門CD]
 AND 基本配送休日.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
 WHERE TMP.[作成日時] = :createDateTime
 AND TMP.[AspitID] = :aspitId
SQL;
        //１．[M_配送部門用配送休日設定]をサブクエリに置換（共通項がある部分をstr_replace()を活用して記述）
        $subQuery = <<<SQL
(SELECT
 [企業CD],[地区CD],[店舗CD],[配送部門CD],[配送ﾊﾟﾀｰﾝCD]
,STRING_AGG(CONCAT([第何曜日],[曜日]), '') WITHIN GROUP (ORDER BY [第何曜日],[曜日]) AS [配送休日]
 FROM [M_配送部門用配送休日設定] WITH(NOLOCK)
 GROUP BY  [企業CD],[地区CD],[店舗CD],[配送部門CD],[配送ﾊﾟﾀｰﾝCD]
)
SQL;
        $sql = str_replace('[M_配送部門用配送休日設定]', $subQuery, $sql);

        //２．配送休日の取得条件を構築
        //表示情報：通常発注の場合True
        $isNormalHacchu = $criteria['hacchuType'] === Tmfb70Define::HACCHU_TYPE_NORMAL;

        if ($criteria['overwriteWithParent'] === EnableFilter::ENABLE) {
            //-- 表示条件：上位の設定情報を表示する
            if ($isNormalHacchu) {
                //-- 通常発注
                $parts = <<<PARTS
 CASE WHEN EXISTS
     (SELECT * FROM [M_配送部門用配送基本2014] AS 個別配送 WITH(NOLOCK)
      WHERE 個別配送.[企業CD] = TMP.[企業CD]
      AND 個別配送.[地区CD] = TMP.[地区CD]
      AND 個別配送.[店舗CD] = TMP.[店舗CD]
      AND 個別配送.[配送部門CD] = TMP.[配送部門CD]
      AND 個別配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      THEN 個別配送休日.[配送休日]
      WHEN EXISTS
     (SELECT * FROM [M_配送部門用配送基本2014] AS 地区配送 WITH(NOLOCK)
      WHERE 地区配送.[企業CD] = TMP.[企業CD]
      AND 地区配送.[地区CD] <> 0
      AND 地区配送.[店舗CD] = 0
      AND 地区配送.[配送部門CD] = TMP.[配送部門CD]
      AND 地区配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      THEN 地区配送休日.[配送休日]
      ELSE 基本配送休日.[配送休日]
 END
PARTS;
            } else {
                //-- 即受け追加発注
                $parts = <<<PARTS
 CASE WHEN TMP.[通常発注有無] = 1 AND TMP.[追加発注有無] = 0
      THEN NULL
      WHEN EXISTS
     (SELECT * FROM [M_配送部門用配送基本2014] AS 個別配送 WITH(NOLOCK)
      WHERE 個別配送.[企業CD] = TMP.[企業CD]
      AND 個別配送.[地区CD] = TMP.[地区CD]
      AND 個別配送.[店舗CD] = TMP.[店舗CD]
      AND 個別配送.[配送部門CD] = TMP.[配送部門CD]
      AND 個別配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      OR EXISTS
     (SELECT * FROM [M_配送部門用配送基本2014] AS 地区配送 WITH(NOLOCK)
      WHERE 地区配送.[企業CD] = TMP.[企業CD]
      AND 地区配送.[地区CD] <> 0
      AND 地区配送.[店舗CD] = 0
      AND 地区配送.[配送部門CD] = TMP.[配送部門CD]
      AND 地区配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      AND NOT EXISTS
     (SELECT * FROM [M_配送部門用配送基本2014_追加] AS 地区配送_追加 WITH(NOLOCK)
      WHERE 地区配送_追加.[企業CD] = TMP.[企業CD]
      AND 地区配送_追加.[地区CD] <> 0
      AND 地区配送_追加.[店舗CD] = 0
      AND 地区配送_追加.[配送部門CD] = TMP.[配送部門CD]
      AND 地区配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      OR NOT EXISTS
     (SELECT * FROM [M_配送部門用配送基本2014_追加] AS 基本配送_追加 WITH(NOLOCK)
      WHERE 基本配送_追加.[企業CD] = TMP.[企業CD]
      AND 基本配送_追加.[地区CD] = 0
      AND 基本配送_追加.[店舗CD] = 0
      AND 基本配送_追加.[配送部門CD] = TMP.[配送部門CD]
      AND 基本配送_追加.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      THEN 個別配送休日.[配送休日]
      WHEN EXISTS
     (SELECT * FROM [M_配送部門用配送基本2014] AS 地区配送 WITH(NOLOCK)
      WHERE 地区配送.[企業CD] = TMP.[企業CD]
      AND 地区配送.[地区CD] <> 0
      AND 地区配送.[店舗CD] = 0
      AND 地区配送.[配送部門CD] = TMP.[配送部門CD]
      AND 地区配送.[配送ﾊﾟﾀｰﾝCD] = TMP.[配送パターンCD]
     )
      THEN 地区配送休日.[配送休日]
      ELSE 基本配送休日.[配送休日]
 END
PARTS;
            }
        } else {
            //-- 表示条件：上位の設定情報を表示しない
            if ($isNormalHacchu) {
                //-- 通常発注
                $parts = "CASE WHEN TMP.[通常発注有無] = 1 THEN 個別配送休日.[配送休日] ELSE NULL END";
            } else {
                //-- 即受け追加発注
                $parts = "CASE WHEN TMP.[追加発注有無] = 1 THEN 個別配送休日.[配送休日] ELSE NULL END";
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare(str_replace('[配送休日] = NULL', "[配送休日] = $parts", $sql));
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [WM_配送部門用配送締時間基本設定].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [WM_配送部門用配送締時間基本設定] SET
 [行番号] = TMP.[行番号]
 FROM
(SELECT
 [WM_配送部門用配送締時間基本設定].[作成日時]
,[WM_配送部門用配送締時間基本設定].[AspitID]
,[WM_配送部門用配送締時間基本設定].[企業CD]
,[WM_配送部門用配送締時間基本設定].[配送部門CD]
,[WM_配送部門用配送締時間基本設定].[地区CD]
,[WM_配送部門用配送締時間基本設定].[店舗CD]
,ROW_NUMBER() OVER (ORDER BY [WM_配送部門用配送締時間基本設定].[上位地区CD],[WM_配送部門用配送締時間基本設定].[店舗CD]) AS 行番号
 FROM [WM_配送部門用配送締時間基本設定]
 WHERE [WM_配送部門用配送締時間基本設定].[作成日時] = :createDateTime
 AND [WM_配送部門用配送締時間基本設定].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [WM_配送部門用配送締時間基本設定].[作成日時]
 AND TMP.[AspitID] = [WM_配送部門用配送締時間基本設定].[AspitID]
 AND TMP.[企業CD] = [WM_配送部門用配送締時間基本設定].[企業CD]
 AND TMP.[配送部門CD] = [WM_配送部門用配送締時間基本設定].[配送部門CD]
 AND TMP.[地区CD] = [WM_配送部門用配送締時間基本設定].[地区CD]
 AND TMP.[店舗CD] = [WM_配送部門用配送締時間基本設定].[店舗CD]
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
     * [WM_配送部門用配送締時間基本設定]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime [WM_配送部門用配送締時間基本設定].[作成日時]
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
 FROM [WM_配送部門用配送締時間基本設定] WITH(NOLOCK)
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
 [企業CD]
,[配送部門CD]
,[地区CD]
,[店舗CD]
,[参照区分]
,[コード]
,[名称]
,[上位名称]
,[納品日1]
,[納品日2]
,[納品日3]
,[納品日4]
,[納品日5]
,[納品日6]
,[納品日7]
,[締時間1]
,[締時間2]
,[締時間3]
,[締時間4]
,[締時間5]
,[締時間6]
,[締時間7]
,[ピッキング日]
,[配送休日]
,[通常発注有無]
,[ピッキング有無]
,[追加発注有無]
,[行番号]
 FROM [WM_配送部門用配送締時間基本設定] WITH(NOLOCK)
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

        //$dataの加工
        foreach ($data as &$row) {
            $row['配送休日表示'] = $this->getHolidaysString($row['配送休日']);
            $row['上位設定参照'] = $row['参照区分'] === Tmfb70Define::ROW_TYPE_BASIC ? '' : "※{$row['上位名称']}の設定と同じになります。";
        }

        $pagingData->data = $data;

        return $pagingData;
    }

    /**
     * [WM_配送部門用配送締時間基本設定]単一レコード取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkByRowNumber(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [参照区分]
,[企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送パターンCD]
,[名称]
,[上位名称]
,[上位地区CD]
 FROM [WM_配送部門用配送締時間基本設定] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] = :rowNumber
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $requestData['createDateTime']);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumber', $requestData['rowNumber']);

        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //あり得ない
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 選択明細に紐づく更新対象レコード取得処理。
     *
     * @param array $workData 選択データ
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTargetInfo(array $workData): array
    {
        //取得項目（初期値）
        $data = [
            '企業CD'         => $workData['企業CD'],
            '地区CD'         => $workData['上位地区CD'],
            '店舗CD'         => $workData['店舗CD'],
            '配送部門CD'     => $workData['配送部門CD'],
            '配送パターンCD' => $workData['配送パターンCD'],
            '地区名'         => '',
            '店舗名'         => '',
            '配送パターン名' => $workData['配送パターンCD'] === '0' ? '基本配送' : '',
            '名称'           => $workData['名称'],
            '上位名称'       => $workData['上位名称'] === '基本設定' ? '基本' : $workData['上位名称'],
        ];

        //取得項目の取得（存在しない場合は、初期値とする）
        //・地区名
        try {
            $sql = "SELECT [地区名称] FROM [M_地区] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [地区CD] = :chikuCode AND [地区CD] > 0";
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $workData['企業CD']);
            $stmt->bindIntValue('chikuCode', $workData['上位地区CD']);
            //単一項目取得
            $data['地区名'] = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
        }

        //・店舗名
        try {
            $sql = "SELECT [店舗名称] FROM [M_店舗] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [店舗CD] = :tenpoCode AND [店舗CD] > 0";
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $workData['企業CD']);
            $stmt->bindIntValue('tenpoCode', $workData['店舗CD']);
            //単一項目取得
            $data['店舗名'] = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
        }

        //・配送パターン名
        try {
            $sql = "SELECT [配送ﾊﾟﾀｰﾝ名称] FROM [M_配送ﾊﾟﾀｰﾝ] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode AND [配送ﾊﾟﾀｰﾝCD] > 0";
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $workData['企業CD']);
            $stmt->bindIntValue('haisouPatternCode', $workData['配送パターンCD']);
            //単一項目取得
            $data['配送パターン名'] = $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
        }

        return $data;
    }

    /**
     * 上位設定の配送のレコード取得処理。
     *
     * @param array $requestData   画面からのリクエストデータ
     * @param array $workData      選択データ
     * @param array $leadTimeList  リードタイムリスト（[0～7][当日～１４日前]）
     * @param array $pickingList   ピッキング日リスト（[0～7][当日～７日前]）
     * @param array $shimeTimeList 締時間リスト（[04:30～28:00]）
     * @return array 対象レコード（空の場合、上位設定非表示）
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectParentDataHaisou(array $requestData, array $workData, array $leadTimeList, array $pickingList, array $shimeTimeList): array
    {
        //取得項目（初期値）
        $data = [
            '納品日1'        => '-1',
            '納品日2'        => '-1',
            '納品日3'        => '-1',
            '納品日4'        => '-1',
            '納品日5'        => '-1',
            '納品日6'        => '-1',
            '納品日7'        => '-1',
            '締時間1'        => '',
            '締時間2'        => '',
            '締時間3'        => '',
            '締時間4'        => '',
            '締時間5'        => '',
            '締時間6'        => '',
            '締時間7'        => '',
            'ピッキング日'   => '-1',
            '祝祭日休業設定' => Tmfb70Define::PUBLIC_HOLIDAY_NORMAL,
        ];

        //参照テーブルの制御：[M_配送部門用配送基本2014] or [M_配送部門用配送基本2014_追加]、[M_発注締時間配送] or [M_発注締時間配送_追加]
        $isAdditional = $requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL;

        //配送、締時間、配送休日の取得
        switch ($workData['参照区分']) {
            case Tmfb70Define::ROW_TYPE_BASIC:
                //上位設定が存在しない場合は空で返却（企業の上位設定は存在しない）
                return [];
            case Tmfb70Define::ROW_TYPE_CHIKU:
                //・配送（基本設定）
                $haisou = $this->selectHaisouData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                if ($this->notEmpty($haisou)) {
                    //・ピッキング日（基本設定）
                    $picking = $this->selectPickingData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                    //・締時間（基本設定）
                    $shimeTime = $this->selectShimeTimeData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                    //・配送休日（基本設定）
                    $holidays = $this->selectHolidaysData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD']);
                } else {
                    //上位設定が存在しないので空で返却
                    return [];
                }
                break;
            case Tmfb70Define::ROW_TYPE_TENPO:
                //地区設定が無ければ、基本設定を取得する
                //・配送（地区）
                $haisou = $this->selectHaisouData($workData['企業CD'], $workData['上位地区CD'], '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                if ($this->notEmpty($haisou)) {
                    //・ピッキング日（地区）
                    $picking = $this->selectPickingData($workData['企業CD'], $workData['上位地区CD'], '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                    //・締時間（地区）
                    $shimeTime = $this->selectShimeTimeData($workData['企業CD'], $workData['上位地区CD'], '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                    //・配送休日（地区）
                    $holidays = $this->selectHolidaysData($workData['企業CD'], $workData['上位地区CD'], '0', $workData['配送部門CD'], $workData['配送パターンCD']);
                } else {
                    //・配送（基本設定）
                    $haisou = $this->selectHaisouData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                    if ($this->notEmpty($haisou)) {
                        //・ピッキング日（基本設定）
                        $picking = $this->selectPickingData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                        //・締時間（基本設定）
                        $shimeTime = $this->selectShimeTimeData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                        //・配送休日（基本設定）
                        $holidays = $this->selectHolidaysData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD']);
                    } else {
                        //上位設定が存在しないので空で返却
                        return [];
                    }
                }
                break;
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
        //取得結果で上書きする
        $data = array_merge($data, $haisou, $picking, $shimeTime);

        //表示用項目を設定
        for ($i = 1; $i <= 7; $i++) {
            $leadTime = $data["納品日$i"];

            //・納品日表示：曜日表示なし
            $data["納品日表示$i"] = $leadTimeList[0][$leadTime];

            //・締時間表示
            if ($leadTime !== '-1') {
                $leadTimeText = $leadTimeList[$i][$leadTime];
                //納品日の曜日部分を締時間に移動させる
                $pos = mb_strpos($leadTimeText, '（');
                if ($pos !== false) {
                    $abbr = mb_substr($leadTimeText, $pos + 1, 1);
                } else {
                    $abbr = '';
                }
                //納品日が指す曜日の締時間を取得
                $leadTimeWeekday = ($i - 1 - $leadTime % 7 + 7) % 7 + 1;
                $data["締時間表示$i"] = "{$abbr}　{$shimeTimeList[$data["締時間$leadTimeWeekday"]]}";
            } else {
                //リードタイム='-1'のとき表示しない
                $data["締時間表示$i"] = '';
            }
        }

        $data["ピッキング日表示"] = mb_convert_kana($pickingList[(int)$data["ピッキング日"]], 'n');

        //配送休日を設定
        $data['配送休日'] = array_reduce($holidays, function ($carry, $item) {
            return $carry . $item['第何曜日'] . $item['曜日'];
        }, '');
        $data['配送休日表示'] = $this->getHolidaysString($data['配送休日']);

        return $data;
    }

    /**
     * 個別設定の配送のレコード取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    選択データ
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectSingleDataHaisou(array $requestData, array $workData): array
    {
        //取得項目（初期値）
        $data = [
            '納品日1'        => '-1',
            '納品日2'        => '-1',
            '納品日3'        => '-1',
            '納品日4'        => '-1',
            '納品日5'        => '-1',
            '納品日6'        => '-1',
            '納品日7'        => '-1',
            '締時間1'        => '',
            '締時間2'        => '',
            '締時間3'        => '',
            '締時間4'        => '',
            '締時間5'        => '',
            '締時間6'        => '',
            '締時間7'        => '',
            'ピッキング日'   => '-1',
            '配送休日リスト' => [],
            '祝祭日休業設定' => Tmfb70Define::PUBLIC_HOLIDAY_NORMAL,
        ];

        //配送休日リストの初期値（全てOFF）
        for ($week = 1; $week <= 5; $week++) {
            $weekData = [
                '第Ｎ曜日'   => (string)$week,
                '第Ｎ曜日名' => '第' . mb_convert_kana((string)$week, 'N') . '曜日',
            ];
            for ($i = 1; $i <= 7; $i++) {
                $weekData["配送休日$i"] = 0; //全てOFF
            }
            $data['配送休日リスト'][] = $weekData;
        }

        //参照テーブルの制御：[M_配送部門用配送基本2014] or [M_配送部門用配送基本2014_追加]、[M_発注締時間配送] or [M_発注締時間配送_追加]
        $isAdditional = $requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL;

        //締時間を取得（個別設定が無ければ、上位設定を取得する）
        //・個別設定の締時間を取得
        $shimeTime = $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
        switch ($workData['参照区分']) {
            case Tmfb70Define::ROW_TYPE_BASIC:
                //上位設定無し
                break;
            case Tmfb70Define::ROW_TYPE_CHIKU:
                //・締時間（地区 > 基本設定）
                if (!$this->notEmpty($shimeTime)) {
                    $shimeTime = $this->selectShimeTimeData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                }
                break;
            case Tmfb70Define::ROW_TYPE_TENPO:
                //・締時間（店舗 > 地区 > 基本設定）
                if (!$this->notEmpty($shimeTime)) {
                    $shimeTime = $this->selectShimeTimeData($workData['企業CD'], $workData['上位地区CD'], '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                    if (!$this->notEmpty($shimeTime)) {
                        $shimeTime = $this->selectShimeTimeData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                    }
                }
                break;
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
        //取得結果で上書きする
        $data = array_merge($data, $shimeTime);

        //個別設定の場合、配送設定は取得しない
        if (!$requestData['isModifyButton']) {
            return $data;
        }

        //個別設定の配送を取得
        $haisou = $this->selectHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
        //個別設定のピッキング日を取得
        $picking = $this->selectPickingData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
        //取得結果で上書きする
        $data = array_merge($data, $haisou, $picking);

        //個別設定の配送休日を取得
        $holidays = $this->selectHolidaysData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        //配送休日のフラグを設定
        foreach ($data['配送休日リスト'] as &$row) {
            for ($i = 1; $i <= 7; $i++) {
                $exist = array_filter($holidays, function ($item) use ($row, $i) {
                    return $item['第何曜日'] === $row['第Ｎ曜日'] && $item['曜日'] === (string)$i;
                });
                $row["配送休日$i"] = $exist ? 1 : 0;
            }
        }

        return $data;
    }

    /**
     * 通常発注の[M_発注締時間配送]の存在チェック処理。
     *
     * @param array $workData 選択データ
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistNormalShimeTime(array $workData): bool
    {
        //[M_発注締時間配送]を取得
        $shimeTime = $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        //存在チェック
        return $this->notEmpty($shimeTime);
    }

    /**
     * 上位設定の締時間のレコード取得処理。
     *
     * @param array $requestData   画面からのリクエストデータ
     * @param array $workData      選択データ
     * @param array $shimeTimeList 締時間リスト（[04:30～28:00]）
     * @return array 対象レコード（空の場合、上位設定非表示）
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException 想定外のパラメータを検知
     */
    public function selectParentDataShimeTime(array $requestData, array $workData, array $shimeTimeList): array
    {
        //取得項目（初期値）
        $data = [
            '締時間1' => '',
            '締時間2' => '',
            '締時間3' => '',
            '締時間4' => '',
            '締時間5' => '',
            '締時間6' => '',
            '締時間7' => '',
        ];

        //参照テーブルの制御：[M_発注締時間配送] or [M_発注締時間配送_追加]
        $isAdditional = $requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL;

        //締時間の取得
        switch ($workData['参照区分']) {
            case Tmfb70Define::ROW_TYPE_BASIC:
                //上位設定が存在しない場合は空で返却（基本設定の上位設定は存在しない）
                return [];
            case Tmfb70Define::ROW_TYPE_CHIKU:
                //・締時間（基本設定）
                $shimeTime = $this->selectShimeTimeData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                if (!$this->notEmpty($shimeTime)) {
                    //上位設定が存在しないので空で返却
                    return [];
                }
                break;
            case Tmfb70Define::ROW_TYPE_TENPO:
                //地区設定が無ければ、基本設定を取得する
                //・締時間（地区）
                $shimeTime = $this->selectShimeTimeData($workData['企業CD'], $workData['上位地区CD'], '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                if (!$this->notEmpty($shimeTime)) {
                    //・締時間（基本設定）
                    $shimeTime = $this->selectShimeTimeData($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
                    if (!$this->notEmpty($shimeTime)) {
                        //上位設定が存在しないので空で返却
                        return [];
                    }
                }
                break;
            default:
                //あり得ない
                throw new AspitUnexpectedException();
        }
        //取得結果で上書きする
        $data = array_merge($data, $shimeTime);

        //表示用項目を設定
        for ($i = 1; $i <= 7; $i++) {
            $data["締時間表示$i"] = $shimeTimeList[$data["締時間$i"]];
        }

        return $data;
    }

    /**
     * 個別設定の締時間のレコード取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    選択データ
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSingleDataShimeTime(array $requestData, array $workData): array
    {
        if ($requestData['isModifyButton']) {
            //設定修正
            //・参照テーブルの制御：[M_発注締時間配送] or [M_発注締時間配送_追加]
            $isAdditional = $requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL;
            //・締時間の取得
            return $this->selectShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
        } else {
            //個別設定
            //・初期値を返却
            return [
                '締時間1' => '',
                '締時間2' => '',
                '締時間3' => '',
                '締時間4' => '',
                '締時間5' => '',
                '締時間6' => '',
                '締時間7' => '',
            ];
        }
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 選択明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectParentData(array $requestData): array
    {
        //TODO ワークから行番号を条件に取得


        //TODO ↓ ダミーデータ
        //TODO 項目名は変更される可能性がある。詳細設計書と合わせる
        $publicHolidays = [
            '1' => '通常',
            '2' => '休日',
        ];
        $shimeTimeOptions = $this->getShimeTimeList();
        $maxWeekday = 7;
        $holiday = array_reduce(
            range(1, 5),
            function ($carry, $week) use ($maxWeekday) {
                return $carry . implode('', array_filter(
                        array_map(function ($weekday) use ($week) {
                            return rand(0, 50) < 1 ? $week . $weekday : '';
                        }, range(1, $maxWeekday))));
            }, ''
        );

        $record = [
            '上位名称'       => '上位名称＿壱弐参肆伍陸質捌玖拾壱弐参肆伍陸質捌玖拾',
            '配送休日'       => $this->getHolidaysString($holiday),
            '祝祭日休業区分' => $publicHolidays[array_rand($publicHolidays)],
        ];
        for ($j = 1; $j <= $maxWeekday; $j++) {
            $leadTimeList = $this->getWeekdaysList($j);
            $leadTime = $leadTimeList[array_rand($leadTimeList)];

            $pos = mb_strrpos($leadTime, '（');
            if ($pos !== false) {
                $str = mb_substr($leadTime, 0, $pos);
            } else {
                $str = $leadTime;
            }
            $record["発注日$j"] = mb_convert_kana($str, 'n');
            $pos = mb_strpos($leadTime, '（');
            if ($pos !== false) {
                $str = mb_substr($leadTime, $pos + 1, 1);
            } else {
                $str = $leadTime;
            }
            $record["締時間$j"] = empty($leadTime) ? '' : "{$str}　{$shimeTimeOptions[array_rand($shimeTimeOptions)]}";
        }

        $pickingList = $this->getWeekdaysList(0, 7);
        $record["ピッキング日"] = mb_convert_kana($pickingList[array_rand($pickingList)], 'n');

        return $record;
    }

    /**
     * [WZ_PHPプロトタイプ用]レコード取得処理（ページネーションあり）。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array 選択明細データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSingleRowMeisai(array $requestData): array
    {
        //TODO ワークから行番号を条件に取得


        //TODO ↓ ダミーデータ
        //TODO 項目名は変更される可能性がある。詳細設計書と合わせる
        $publicHolidays = [
            '1' => '通常',
            '2' => '休日',
        ];
        $leadTimeOptions = $this->getWeekdaysList();
        $pickingOptions = $this->getWeekdaysList(0, 7);
        $shimeTimeOptions = $this->getShimeTimeList();
        $maxWeekday = 7;
        $record = [
            '配送休日リスト' => [],
            '祝祭日休業区分' => array_rand($publicHolidays),
        ];
        $data = [];
        for ($j = 1; $j <= $maxWeekday; $j++) {
            $record["発注日$j"] = array_rand($leadTimeOptions);
            $record["ピッキング日$j"] = array_rand($pickingOptions);
            $record["締時間$j"] = $shimeTimeOptions[array_rand($shimeTimeOptions)];
        }
        for ($week = 1; $week <= 5; $week++) {
            $array = [
                '第Ｎ曜日'   => (string)$week,
                '第Ｎ曜日名' => '第' . mb_convert_kana((string)$week, 'N') . '曜日',
            ];
            for ($j = 1; $j <= $maxWeekday; $j++) {
                $array["配送休日$j"] = rand(0, 1);
            }
            $record['配送休日リスト'][] = $array;
        }

        return $record;
    }

    /**
     * 締時間リストの取得処理。
     *
     * TODO 一旦作成
     * TODO Daoにも同じもの有り
     * TODO ダミーデータ用なので後々削除
     *
     * @param string $end      切替時刻
     * @param int    $interval 間隔（分）
     * @return array 締時間リスト
     */
    private function getShimeTimeList(string $end = '04:00', int $interval = 30): array
    {
        $timeArray = [];
        $endTime = date_create_immutable($end);
        $currentTime = $endTime->modify("+$interval minutes");
        $endTime = $endTime->modify('+1 day');

        while ($currentTime <= $endTime) {
            $time = $currentTime->format('H:i');
            $hour = (int)$currentTime->format('H');
            $time = $time <= $end ? sprintf("%02d:%s (%s)", $hour + 24, $currentTime->format('i'), $time) : $time;
            $timeArray[$time] = $time;
            $currentTime = $currentTime->modify("+$interval minutes");
        }
        return $timeArray;
    }

    /**
     * リードタイムリスト・ピッキングリストの取得処理。
     *
     * TODO 一旦作成
     * TODO Controllerにも同じもの有り
     * TODO ダミーデータ用なので後々削除
     *
     * @param int $weekday 基準曜日（1：日～7：土）、0の場合「（曜日）」は付与しない。
     * @param int $days    表示日数（7 or 14）
     * @return array 締時間リスト
     */
    private function getWeekdaysList(int $weekday = 0, int $days = 14): array
    {
        $baseOptions = [
            -1 => "",
            0  => "当日",
            1  => "前日",
            2  => "２日前",
            3  => "３日前",
            4  => "４日前",
            5  => "５日前",
            6  => "６日前",
            7  => "７日前",
            8  => "８日前",
            9  => "９日前",
            10 => "１０日前",
            11 => "１１日前",
            12 => "１２日前",
            13 => "１３日前",
            14 => "１４日前"
        ];
        $result = [];
        if ($weekday === 0) {
            //内容はそのまま
            $result = $baseOptions;
        } else {
            //基準曜日に対しての曜日を付与する
            foreach ($baseOptions as $key => $value) {
                if ($key < 0) {
                    $result[$key] = $value;
                } else {
                    $result[$key] = $value . '（' . DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)(($weekday - ($key % 7) + 6) % 7 + 1)) . '）';
                }
            }
        }
        foreach ($result as $key => $value) {
            if ($key > $days) {
                unset($result[$key]);
            }
        }
        return $result;
    }

    /**
     * リードタイムリスト・ピッキングリストの取得処理。
     *
     * @param string|null $holidays 配送休日（2文字毎）
     * @return string 配送休日の文字列（例：配送休日 = '112356' → 第1日曜日、第2火曜日、第5金曜日）
     */
    private function getHolidaysString(?string $holidays): string
    {
        if (!$this->notEmpty($holidays) || strlen($holidays) % 2 !== 0) {
            //配送休日に設定無し
            return '';
        }
        return implode('、', array_map(
            function ($pair) {
                return '第' . $pair[0] . DateTimeUtility::getWeekdayAbbrByWeekdayNumber($pair[1]) . '曜日';
            }, str_split($holidays, 2)
        ));
    }
    //endregion

    //region マスタテーブルの取得関連のメソッド群
    /**
     * 通常発注の[M_配送部門用配送基本2014]の存在チェック処理。
     *
     * @param array $workData 選択データ
     * @return bool
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistNormalHaisou(array $workData): bool
    {
        //[M_配送部門用配送基本2014]を取得
        $haisou = $this->selectHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        //存在チェック
        return $this->notEmpty($haisou);
    }

    /**
     * [M_配送部門用配送基本2014] or [M_配送部門用配送基本2014_追加]のレコード取得処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectHaisouData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, bool $isAdditional = false): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [納品日1]
,[納品日2]
,[納品日3]
,[納品日4]
,[納品日5]
,[納品日6]
,[納品日7]
,[祝祭日休業設定]
 FROM [M_配送部門用配送基本2014] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_配送部門用配送基本2014]', '[M_配送部門用配送基本2014_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //空リストで返却
            return [];
        }
    }

    /**
     * [M_配送ﾋﾟｯｷﾝｸﾞ日] or [M_配送ﾋﾟｯｷﾝｸﾞ日_追加]のレコード取得処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return string 対象ピッキング日
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectHaisouPickingData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, bool $isAdditional = false): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾋﾟｯｷﾝｸﾞ日] AS ピッキング日
 FROM [M_配送ﾋﾟｯｷﾝｸﾞ日] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_配送ﾋﾟｯｷﾝｸﾞ日]', '[M_配送ﾋﾟｯｷﾝｸﾞ日_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            //-1で返却
            return '-1';
        }
    }

    /**
     * [M_発注締時間配送] or [M_発注締時間配送_追加]のレコード取得処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectShimeTimeData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, bool $isAdditional = false): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 MAX(CASE WHEN [発注曜日] = 1 THEN [発注締時間] END) AS 締時間1
,MAX(CASE WHEN [発注曜日] = 2 THEN [発注締時間] END) AS 締時間2
,MAX(CASE WHEN [発注曜日] = 3 THEN [発注締時間] END) AS 締時間3
,MAX(CASE WHEN [発注曜日] = 4 THEN [発注締時間] END) AS 締時間4
,MAX(CASE WHEN [発注曜日] = 5 THEN [発注締時間] END) AS 締時間5
,MAX(CASE WHEN [発注曜日] = 6 THEN [発注締時間] END) AS 締時間6
,MAX(CASE WHEN [発注曜日] = 7 THEN [発注締時間] END) AS 締時間7
 FROM [M_発注締時間配送] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [当日納品区分] = 0
 AND [発注日] = '9999/99/99'
 GROUP BY [企業CD],[地区CD],[店舗CD],[配送部門CD],[配送ﾊﾟﾀｰﾝCD]
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_発注締時間配送]', '[M_発注締時間配送_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //空リストで返却
            return [];
        }
    }

    /**
     * [M_配送部門用配送休日設定]のレコード取得処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門D
     * @param string $haisouPatternCode 配送パターンCD
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectHolidaysData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [第何曜日]
,[曜日]
 FROM [M_配送部門用配送休日設定] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 ORDER BY [第何曜日],[曜日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_配送ﾋﾟｯｷﾝｸﾞ日]のレコード取得処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門D
     * @param string $haisouPatternCode 配送パターンCD
     * @return array 対象レコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectPickingData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, bool $isAdditional = false): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾋﾟｯｷﾝｸﾞ日] AS ピッキング日
 FROM [M_配送ﾋﾟｯｷﾝｸﾞ日] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_配送ﾋﾟｯｷﾝｸﾞ日]', '[M_配送ﾋﾟｯｷﾝｸﾞ日_追加]', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //１行の全項目取得
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //空リストで返却
            return [];
        }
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

    //region updateメソッドでの利用を想定したメソッド

    /**
     * 配送設定のレコード更新処理。
     *
     * - "通常発注"からレイヤを開いた場合は、[M_配送部門用配送基本2014]が更新対象になる
     * - "即受け追加発注"からレイヤを開いた場合は、[M_配送部門用配送基本2014_追加]が更新対象になる
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $workData       更新対象のワーク情報
     * @param string $updateDateTime 更新日付
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function updateHaisou(array $requestData, array $workData, string $updateDateTime): int
    {
        //更新用データを画面入力値から抽出
        $mergeData = array_filter($requestData, function ($key) {
            if (strpos($key, 'leadTime_') === 0) {
                return true;
            }
            if (strpos($key, 'picking') === 0) {
                return true;
            }
            if (strpos($key, 'specialHoliday_') === 0) {
                return true;
            }
            if ($key === 'publicHoliday') {
                return true;
            }
            return false;
        }, ARRAY_FILTER_USE_KEY);
        //ﾕｰｻﾞID、更新日時も追加しておく
        $mergeData['userId'] = $this->getAspitSession()->logonUserId();
        $mergeData['updateDateTime'] = $updateDateTime;

        //更新テーブルの制御：[M_配送部門用配送基本2014] or [M_配送部門用配送基本2014_追加]
        $isAdditional = $requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL;

        //更新処理
        //・[M_配送部門用配送基本2014] or [M_配送部門用配送基本2014_追加]
        $result = $this->mergeHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $mergeData, $isAdditional);

        //・[M_配送ﾋﾟｯｷﾝｸﾞ日] or [M_配送ﾋﾟｯｷﾝｸﾞ日_追加]
        $this->deletePickingData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
        if ($mergeData['picking'] !== -1) {
            $this->insertPickingData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $mergeData, $isAdditional);
        }

        //・[M_配送部門用配送休日設定]
        if (!$isAdditional) {
            $this->deleteSpecialHolidayData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
            $this->insertSpecialHolidayData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $mergeData);
        }

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        $message = $this->validateExistIncorrectShimeTimeAndGetMessage($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
        if ($this->notEmpty($message)) {
            //チェックNGの場合、ロールバックさせる
            throw new AspitException($message, CODE_UPDATE_FAILED);
        }

        return $result;
    }

    /**
     * 締時間設定のレコード更新処理。
     *
     * - "通常発注"からレイヤを開いた場合は、[M_発注締時間配送]が更新対象になる
     * - "即受け追加発注"からレイヤを開いた場合は、[M_発注締時間配送_追加]が更新対象になる
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param array  $workData       更新対象のワーク情報
     * @param string $updateDateTime 更新日付
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function updateShimeTime(array $requestData, array $workData, string $updateDateTime): int
    {
        //更新用データを画面入力値から抽出
        $mergeData = array_filter($requestData, function ($key) {
            return strpos($key, 'shimeTime_') === 0;
        }, ARRAY_FILTER_USE_KEY);
        //ﾕｰｻﾞID、更新日時も追加しておく
        $mergeData['userId'] = $this->getAspitSession()->logonUserId();
        $mergeData['updateDateTime'] = $updateDateTime;

        //更新テーブルの制御：[M_発注締時間配送] or [M_発注締時間配送_追加]
        $isAdditional = $requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL;

        //更新処理
        //・[M_発注締時間配送] or [M_発注締時間配送_追加]
        $this->deleteShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
        $result = $this->insertShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $mergeData, $isAdditional);

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        $message = $this->validateExistIncorrectShimeTimeAndGetMessage($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
        if ($this->notEmpty($message)) {
            //チェックNGの場合、ロールバックさせる
            throw new AspitException($message, CODE_UPDATE_FAILED);
        }

        return $result;
    }

    /**
     * [M_配送部門用配送基本2014] or [M_配送部門用配送基本2014_追加]のマージ処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param array  $mergeData         マージ対象データ
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function mergeHaisouData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, array $mergeData, bool $isAdditional): int
    {
        //SQL構築（抽出条件）
        $sql = <<<SQL
MERGE INTO [M_配送部門用配送基本2014] AS 配送基本 USING
(SELECT
 :kigyoCode AS 企業CD
,:chikuCode AS 地区CD
,:tenpoCode AS 店舗CD
,:haisouBumonCode AS 配送部門CD
,:haisouPatternCode AS 配送パターンCD
,:leadTime_1 AS 納品日1
,:leadTime_2 AS 納品日2
,:leadTime_3 AS 納品日3
,:leadTime_4 AS 納品日4
,:leadTime_5 AS 納品日5
,:leadTime_6 AS 納品日6
,:leadTime_7 AS 納品日7
,:publicHoliday AS 祝祭日休業設定
,:userId AS ユーザID
,:updateDateTime AS 更新日付
) AS SUB
  ON SUB.[企業CD] = 配送基本.[企業CD]
 AND SUB.[地区CD] = 配送基本.[地区CD]
 AND SUB.[店舗CD] = 配送基本.[店舗CD]
 AND SUB.[配送部門CD] = 配送基本.[配送部門CD]
 AND SUB.[配送パターンCD] = 配送基本.[配送ﾊﾟﾀｰﾝCD]
 WHEN MATCHED THEN
 UPDATE SET
 [納品日1] = SUB.[納品日1]
,[納品日2] = SUB.[納品日2]
,[納品日3] = SUB.[納品日3]
,[納品日4] = SUB.[納品日4]
,[納品日5] = SUB.[納品日5]
,[納品日6] = SUB.[納品日6]
,[納品日7] = SUB.[納品日7]
,[祝祭日休業設定] = SUB.[祝祭日休業設定]
,[ﾕｰｻﾞID] = SUB.[ユーザID]
,[更新日付] = SUB.[更新日付]
 WHEN NOT MATCHED THEN
 INSERT
([企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送ﾊﾟﾀｰﾝCD]
,[納品日1]
,[納品日2]
,[納品日3]
,[納品日4]
,[納品日5]
,[納品日6]
,[納品日7]
,[祝祭日休業設定]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(SUB.[企業CD]
,SUB.[地区CD]
,SUB.[店舗CD]
,SUB.[配送部門CD]
,SUB.[配送パターンCD]
,SUB.[納品日1]
,SUB.[納品日2]
,SUB.[納品日3]
,SUB.[納品日4]
,SUB.[納品日5]
,SUB.[納品日6]
,SUB.[納品日7]
,SUB.[祝祭日休業設定]
,SUB.[ユーザID]
,SUB.[更新日付]
);
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_配送部門用配送基本2014]', '[M_配送部門用配送基本2014_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        $stmt->bindIntValue('publicHoliday', $mergeData['publicHoliday'] ?? Tmfb70Define::PUBLIC_HOLIDAY_NORMAL);
        $stmt->bindStrValue('userId', $mergeData['userId']);
        $stmt->bindStrValue('updateDateTime', $mergeData['updateDateTime']);
        for ($i = 1; $i <= 7; $i++) {
            $stmt->bindIntValue("leadTime_$i", $mergeData["leadTime_$i"] ?? '-1');
        }
        try {
            //SQL実行
            $stmt->executeSql();
            return 1;
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }

    /**
     * [M_配送ﾋﾟｯｷﾝｸﾞ日] or [M_配送ﾋﾟｯｷﾝｸﾞ日_追加]の登録処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param array  $mergeData         マージ対象データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertPickingData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, array $mergeData, bool $isAdditional)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_配送ﾋﾟｯｷﾝｸﾞ日]
([企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送ﾊﾟﾀｰﾝCD]
,[ﾋﾟｯｷﾝｸﾞ日]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :kigyoCode AS 企業CD
,:chikuCode AS 地区CD
,:tenpoCode AS 店舗CD
,:haisouBumonCode AS 配送部門CD
,:haisouPatternCode AS 配送ﾊﾟﾀｰﾝCD
,:picking AS [ﾋﾟｯｷﾝｸﾞ日]
,:userId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM (SELECT 0 AS 第何曜日,0 AS 曜日) AS TMP
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_配送ﾋﾟｯｷﾝｸﾞ日]', '[M_配送ﾋﾟｯｷﾝｸﾞ日_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        $stmt->bindIntValue('picking', $mergeData['picking']);
        $stmt->bindStrValue('userId', $mergeData['userId']);
        $stmt->bindStrValue('updateDateTime', $mergeData['updateDateTime']);
        $stmt->executeSql();
    }

    /**
     * [M_配送部門用配送休日設定]の登録処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param array  $mergeData         マージ対象データ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertSpecialHolidayData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, array $mergeData)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_配送部門用配送休日設定]
([企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送ﾊﾟﾀｰﾝCD]
,[第何曜日]
,[曜日]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :kigyoCode AS 企業CD
,:chikuCode AS 地区CD
,:tenpoCode AS 店舗CD
,:haisouBumonCode AS 配送部門CD
,:haisouPatternCode AS 配送ﾊﾟﾀｰﾝCD
,TMP.[第何曜日]
,TMP.[曜日]
,:userId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM (SELECT 0 AS 第何曜日,0 AS 曜日) AS TMP
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        $parameterInfoList->addIntValue('chikuCode', $chikuCode);
        $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        $parameterInfoList->addIntValue('haisouBumonCode', $haisouBumonCode);
        $parameterInfoList->addIntValue('haisouPatternCode', $haisouPatternCode);
        $parameterInfoList->addStrValue('userId', $mergeData['userId']);
        $parameterInfoList->addStrValue('updateDateTime', $mergeData['updateDateTime']);

        //画面入力値をもとに構築
        $unionList = [];
        //第何曜日：MAX5、曜日：MAX7
        for ($week = 1; $week <= 5; $week++) {
            for ($i = 1; $i <= 7; $i++) {
                if (array_key_exists("specialHoliday_{$week}_$i", $mergeData)) {
                    if ($mergeData["specialHoliday_{$week}_$i"] === '1') {
                        $weekParameter = ":week_{$week}_$i";
                        $weekdayParameter = ":weekday_{$week}_$i";
                        $parameterInfoList->addIntValue($weekParameter, $week);
                        $parameterInfoList->addIntValue($weekdayParameter, $i);
                        $unionList[] = "SELECT $weekParameter AS 第何曜日,$weekdayParameter AS 曜日";
                    }
                }
            }
        }
        if ($this->notEmpty($unionList)) {
            $sql = str_replace('SELECT 0 AS 第何曜日,0 AS 曜日', implode(' UNION ALL ', $unionList), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindParameterInfoList($parameterInfoList);
            $stmt->executeSql();
        }
    }

    /**
     * [M_発注締時間配送] or [M_発注締時間配送_追加]の登録処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param array  $mergeData         マージ対象データ
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return int 更新件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertShimeTimeData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, array $mergeData, bool $isAdditional): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_発注締時間配送]
([企業CD]
,[地区CD]
,[店舗CD]
,[配送部門CD]
,[配送ﾊﾟﾀｰﾝCD]
,[発注日]
,[当日納品区分]
,[発注曜日]
,[発注締時間]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT
 :kigyoCode AS 企業CD
,:chikuCode AS 地区CD
,:tenpoCode AS 店舗CD
,:haisouBumonCode AS 配送部門CD
,:haisouPatternCode AS 配送ﾊﾟﾀｰﾝCD
,'9999/99/99' AS 発注日
,0 AS 当日納品区分
,TMP.[発注曜日]
,TMP.[発注締時間]
,:userId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
 FROM (SELECT 0 AS 発注曜日,0 AS 発注締時間) AS TMP
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_発注締時間配送]', '[M_発注締時間配送_追加]', $sql);
        }

        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('kigyoCode', $kigyoCode);
        $parameterInfoList->addIntValue('chikuCode', $chikuCode);
        $parameterInfoList->addIntValue('tenpoCode', $tenpoCode);
        $parameterInfoList->addIntValue('haisouBumonCode', $haisouBumonCode);
        $parameterInfoList->addIntValue('haisouPatternCode', $haisouPatternCode);
        $parameterInfoList->addStrValue('userId', $mergeData['userId']);
        $parameterInfoList->addStrValue('updateDateTime', $mergeData['updateDateTime']);

        //画面入力値をもとに構築
        $unionList = [];
        for ($i = 1; $i <= 7; $i++) {
            $weekdayParameter = ":weekday_$i";
            $shimeTimeParameter = ":shimeTime_$i";
            $parameterInfoList->addIntValue($weekdayParameter, $i);
            $parameterInfoList->addStrValue($shimeTimeParameter, $mergeData["shimeTime_$i"] ?? '');
            $unionList[] = "SELECT $weekdayParameter AS 発注曜日,$shimeTimeParameter AS 発注締時間";
        }
        $sql = str_replace('SELECT 0 AS 発注曜日,0 AS 発注締時間', implode(' UNION ALL ', $unionList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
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

    //region deleteメソッドでの利用を想定したメソッド

    /**
     * 配送設定のレコード削除処理。
     *
     * - "通常発注"からレイヤを開いた場合は、[M_配送部門用配送基本2014]が削除対象になる
     * - "即受け追加発注"からレイヤを開いた場合は、[M_配送部門用配送基本2014_追加]が削除対象になる
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    更新対象のワーク情報
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function deleteHaisou(array $requestData, array $workData): int
    {
        //更新テーブルの制御：[M_配送部門用配送基本2014] or [M_配送部門用配送基本2014_追加]
        $isAdditional = $requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL;

        //削除処理
        //・[M_配送部門用配送基本2014] or [M_配送部門用配送基本2014_追加]
        $result = $this->deleteHaisouData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
        //・[M_配送ﾋﾟｯｷﾝｸﾞ日] or [M_配送ﾋﾟｯｷﾝｸﾞ日_追加]
        $this->deletePickingData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);

        //・[M_配送部門用配送休日設定]
        if (!$isAdditional) {
            $this->deleteSpecialHolidayData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD']);
        }

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        $message = $this->validateExistIncorrectShimeTimeAndGetMessage($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
        if ($this->notEmpty($message)) {
            //チェックNGの場合、ロールバックさせる
            throw new AspitException($message, CODE_DELETE_FAILED);
        }

        return $result;
    }

    /**
     * [M_配送部門用配送基本2014] or [M_配送部門用配送基本2014_追加]の削除処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteHaisouData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, bool $isAdditional): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_配送部門用配送基本2014]
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_配送部門用配送基本2014]', '[M_配送部門用配送基本2014_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * [M_配送ﾋﾟｯｷﾝｸﾞ日] or [M_配送ﾋﾟｯｷﾝｸﾞ日_追加]の削除処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deletePickingData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, bool $isAdditional)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_配送ﾋﾟｯｷﾝｸﾞ日]
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;

        if ($isAdditional) {
            $sql = str_replace('[M_配送ﾋﾟｯｷﾝｸﾞ日]', '[M_配送ﾋﾟｯｷﾝｸﾞ日_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_配送部門用配送休日設定]の削除処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteSpecialHolidayData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_配送部門用配送休日設定]
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_発注締時間配送] or [M_発注締時間配送_追加]の削除処理。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{テーブル名}_追加 を参照する
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteShimeTimeData(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, bool $isAdditional): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [M_発注締時間配送]
 WHERE [企業CD] = :kigyoCode
 AND [地区CD] = :chikuCode
 AND [店舗CD] = :tenpoCode
 AND [配送部門CD] = :haisouBumonCode
 AND [配送ﾊﾟﾀｰﾝCD] = :haisouPatternCode
 AND [発注日] = '9999/99/99'
 AND [当日納品区分] = 0
SQL;
        if ($isAdditional) {
            $sql = str_replace('[M_発注締時間配送]', '[M_発注締時間配送_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('chikuCode', $chikuCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        $stmt->bindIntValue('haisouPatternCode', $haisouPatternCode);
        //SQL実行
        return $stmt->executeSql();
    }

    /**
     * 締時間設定のレコード削除処理。
     *
     * - "通常発注"からレイヤを開いた場合は、[M_発注締時間配送]が削除対象になる
     * - "即受け追加発注"からレイヤを開いた場合は、[M_発注締時間配送_追加]が削除対象になる
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $workData    更新対象のワーク情報
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException チェックエラー時
     */
    public function deleteShimeTime(array $requestData, array $workData): int
    {
        //更新テーブルの制御：[M_発注締時間配送] or [M_発注締時間配送_追加]
        $isAdditional = $requestData['hacchuType'] === Tmfb70Define::HACCHU_TYPE_ADDITIONAL;

        //削除処理
        //・[M_発注締時間配送] or [M_発注締時間配送_追加]
        $result = $this->deleteShimeTimeData($workData['企業CD'], $workData['地区CD'], $workData['店舗CD'], $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);

        //・リードタイムと発注締時間（24:00～28:00）の整合性チェック
        $message = $this->validateExistIncorrectShimeTimeAndGetMessage($workData['企業CD'], '0', '0', $workData['配送部門CD'], $workData['配送パターンCD'], $isAdditional);
        if ($this->notEmpty($message)) {
            //チェックNGの場合、ロールバックさせる
            throw new AspitException($message, CODE_DELETE_FAILED);
        }

        return $result;
    }

    //endregion

    //region 不正な締時間チェック処理関連のメソッド群

    /**
     * 不正な締時間の存在チェックと結果メッセージ取得処理
     *
     * - updateまたはdelete時に使用する。
     * - ワークテーブル[WM_配送締時間設定_配送部門]をプロシージャで作成する。
     * - ワークテーブル[WM_配送締時間設定_配送部門]の登録内容をもとに不正な締時間の存在チェックを行う。
     * - ワークテーブル[WM_配送締時間設定_配送部門]は後続処理で不要なので、登録した分はデータ取得後に即レコード削除する。
     *
     * @param string $kigyoCode         企業CD
     * @param string $chikuCode         地区CD（削除処理から呼ばれる場合、0固定）
     * @param string $tenpoCode         店舗CD（削除処理から呼ばれる場合、0固定）
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{プロシージャ名}_追加 を参照する
     * @return string 結果メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function validateExistIncorrectShimeTimeAndGetMessage(string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, bool $isAdditional): string
    {
        $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

        //１．プロシージャ[PM_WM_配送締時間設定_配送部門作成]実行
        $this->executePMWMHaisouShimeTimeCreateHaisouBumon($createDateTime, $kigyoCode, $chikuCode, $tenpoCode, $haisouBumonCode, $haisouPatternCode, $isAdditional);
        //２．[WM_配送締時間設定_配送部門]取得（基本締時間1～7、臨時締時間1～7）
        $data = $this->selectWMHaisouShimeTimeCreateHaisouBumon($createDateTime);
        //３．[WM_配送締時間設定_配送部門]削除
        $this->deleteWMHaisouShimeTimeCreateHaisouBumon($createDateTime);
        //４．メッセージ作成
        //・基本締時間1～7と臨時締時間1～7について、不正な締時間になる曜日を抽出
        $list1 = [];
        $list2 = [];
        for ($i = 1; $i <= 7; $i++) {
            $weekdayName = DateTimeUtility::getWeekdayAbbrByWeekdayNumber((string)$i) . '曜日';
            if ($this->notEmpty($data["基本締時間$i"])) {
                $list1[] = $weekdayName;
            }
            if ($this->notEmpty($data["臨時締時間$i"])) {
                $list2[] = $weekdayName;
            }
        }
        //・臨時締時間 > 基本締時間 の優先順でメッセージを取得
        if ($this->notEmpty($list2)) {
            //NG
            return implode('、', $list2) . "\nの締時間が日付を跨いでいるため、発注日が納品日の翌日となる臨時設定が存在します。\n設定を見直してください。";
        } else if ($this->notEmpty($list1)) {
            //NG
            return implode('、', $list1) . "\nの締時間が日付を跨いでいるため、発注日が納品日の翌日となります。\n設定を見直してください。";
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
     * @param string $chikuCode         地区CD
     * @param string $tenpoCode         店舗CD
     * @param string $haisouBumonCode   配送部門CD
     * @param string $haisouPatternCode 配送パターンCD
     * @param bool   $isAdditional      true：{プロシージャ名}_追加 を参照する
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function executePMWMHaisouShimeTimeCreateHaisouBumon(string $createDateTime, string $kigyoCode, string $chikuCode, string $tenpoCode, string $haisouBumonCode, string $haisouPatternCode, bool $isAdditional)
    {
        $sql = <<<SQL
EXECUTE [dbo].[PM_WM_配送締時間設定_配送部門作成]
 :createDateTime, :aspitId, :kigyoCode, :haisouBumonCode, :chikuCode, :tenpoCode, :haisouPatternCode
SQL;
        if ($isAdditional) {
            $sql = str_replace('[PM_WM_配送締時間設定_配送部門作成]', '[PM_WM_配送締時間設定_配送部門作成_追加]', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('haisouBumonCode', $haisouBumonCode);
        if ($chikuCode !== '0') {
            $stmt->bindStrValue('chikuCode', $chikuCode);
        } else {
            $stmt->bindStrValue('chikuCode', ''); //0は空文字に置換
        }
        if ($tenpoCode !== '0') {
            $stmt->bindStrValue('tenpoCode', $tenpoCode);
        } else {
            $stmt->bindStrValue('tenpoCode', ''); //0は空文字に置換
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
 MAX(CASE WHEN [納品曜日] = 1 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間1
,MAX(CASE WHEN [納品曜日] = 2 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間2
,MAX(CASE WHEN [納品曜日] = 3 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間3
,MAX(CASE WHEN [納品曜日] = 4 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間4
,MAX(CASE WHEN [納品曜日] = 5 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間5
,MAX(CASE WHEN [納品曜日] = 6 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間6
,MAX(CASE WHEN [納品曜日] = 7 AND [納品日] = '9999/99/99' THEN [発注締時間] END) AS 基本締時間7
,MAX(CASE WHEN [納品曜日] = 1 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間1
,MAX(CASE WHEN [納品曜日] = 2 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間2
,MAX(CASE WHEN [納品曜日] = 3 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間3
,MAX(CASE WHEN [納品曜日] = 4 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間4
,MAX(CASE WHEN [納品曜日] = 5 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間5
,MAX(CASE WHEN [納品曜日] = 6 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間6
,MAX(CASE WHEN [納品曜日] = 7 AND [納品日] <> '9999/99/99' THEN [発注締時間] END) AS 臨時締時間7
 FROM [WM_配送締時間設定_配送部門] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [リードタイム] = 0
 AND [発注締時間] BETWEEN '00:00' AND :switchTime
 GROUP BY [配送部門CD], [地区CD], [店舗CD], [配送ﾊﾟﾀｰﾝCD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('switchTime', $switchTime);
        //SQL実行
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //不正データ無し
            return [];
        }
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
