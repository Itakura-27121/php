<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi\Dao;

use App\Common\Dao\BaseAspitDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitAppAccessData;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Utility\DateTimeUtility;

/**
 * モバイルアプリ用APIのアクセスユーザデータ取得用のDAOクラス。
 *
 * MyInfoControllerから呼ばれる想定
 *
 * @category DataAccessObject
 * @version  Rev 21.7.29  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 * @version  Rev 24.10.28 V2A9-1089 勤怠シフトアプリ　勤務予定表示の仕様変更（s-1346） by 吉村
 * @version  Rev 24.11.13 V2A9-1157 勤怠シフトアプリの申請機能強化_フェーズ１（s-1176） by 吉村
 */
class MyInfoDao extends BaseAspitDao
{
    /**
     * 勤怠マスタの取得処理。
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @return KintaiMaster 勤怠マスタのレコードデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKintaiMaster(AspitAppAccessData $accessData): KintaiMaster
    {
        $kigyoCode = $accessData->kigyoCode();
        $tenpoCode = $accessData->tenpoCode();
        $dao = new KintaiMasterDao($this->info);
        $array = $dao->selectTmpKintaiMaster($kigyoCode, [$tenpoCode]);
        return $array[$tenpoCode];
    }

    /**
     * シフト申請締め切りメッセージ,シフト申請サブタイトルの取得処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return array [シフト申請締め切りメッセージ,シフト申請サブタイトル]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectApplyShiftMessage(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster): array
    {
        $enableApplyShift = $kintaiMaster->getByColName('シフト申請使用フラグ');
        $enableApplyRest = $kintaiMaster->getByColName('休暇申請使用フラグ');
        $shiftLimitMessage = '';
        $applyShiftSubTitle = '';
        if ($enableApplyShift || $enableApplyRest) {
            $shiftMailSendHistory = $this->selectShiftMailSendHistory($accessData, $kintaiMaster);
            if ($shiftMailSendHistory) {
                if ($enableApplyShift) {
                    if ($enableApplyRest) {
                        $name = 'シフト・休暇申請';
                    } else {
                        $name = 'シフト申請';
                    }
                } else {
                    $name = '休暇申請';
                }
                $limitDate = $this->caluculateShiftLimitDate($kintaiMaster, $shiftMailSendHistory['申請依頼期間開始日']);
                if ($shiftMailSendHistory['申請依頼月度']) {
                    $month = date_create($shiftMailSendHistory['申請依頼月度'] . '/01')->format('n');
                    $shiftLimitMessage = sprintf('%s月度%s締め切り：%s', $month, $name, $limitDate);
                    $applyShiftSubTitle = sprintf("%s月度の%sをしてください", $month, $name);
                } else {
                    $shiftLimitMessage = sprintf('%s～%s%s締め切り：%s', $shiftMailSendHistory['申請依頼期間開始日'], $shiftMailSendHistory['申請依頼期間終了日'], $name, $limitDate);
                    $applyShiftSubTitle = sprintf('%s～%sの%sをしてください', $shiftMailSendHistory['申請依頼期間開始日'], $shiftMailSendHistory['申請依頼期間終了日'], $name);
                }
            }
        }

        return [$shiftLimitMessage, $applyShiftSubTitle];

    }

    /**
     * [E_ｼﾌﾄﾒｰﾙ送信履歴]より、起点日以降直近の申請依頼情報取得処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return array 申請依頼情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectShiftMailSendHistory(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster): array
    {
        //起点日の取得
        $shiftLimitDay = $kintaiMaster->getByColName('ｼﾌﾄ申請締');
        $shiftLimitKubun = $kintaiMaster->getByColName('ｼﾌﾄ申請締区分');
        if ($shiftLimitDay == '0') {
            //申請期限設定無し
            return [];
        } else {
            if ($shiftLimitKubun == '1') {
                $borderDate = date_create_immutable("today +$shiftLimitDay week")->format(DateTimeUtility::DATE);
            } else {
                $borderDate = date_create_immutable("today +$shiftLimitDay day")->format(DateTimeUtility::DATE);
            }
        }

        //起点日以降直近の申請依頼情報取得
        $sql = <<<'SQL'
SELECT TOP 1
 [申請依頼月度]
,[申請依頼期間開始日]
,[申請依頼期間終了日]
 FROM [E_ｼﾌﾄﾒｰﾙ送信履歴] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [申請依頼期間開始日] >= :borderDate
 ORDER BY
 [申請依頼期間開始日] ASC
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('borderDate', $borderDate);
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * シフト申請期限日の算出処理。
     *
     * @param KintaiMaster $kintaiMaster 勤怠マスタのレコードデータ
     * @param string       $baseDate     起点日
     * @return string シフト申請期限日
     */
    private function caluculateShiftLimitDate(KintaiMaster $kintaiMaster, string $baseDate): string
    {
        $shiftLimitDay = $kintaiMaster->getByColName('ｼﾌﾄ申請締');
        $shiftLimitKubun = $kintaiMaster->getByColName('ｼﾌﾄ申請締区分');
        if ($shiftLimitDay == '0') {
            return date_create_immutable($baseDate)->format(DateTimeUtility::DATE);
        } else {
            if ($shiftLimitKubun == '1') {
                return date_create_immutable("$baseDate -$shiftLimitDay week")->format(DateTimeUtility::DATE);
            } else {
                return date_create_immutable("$baseDate -$shiftLimitDay day")->format(DateTimeUtility::DATE);
            }
        }
    }

    /**
     * 勤怠申請メッセージの取得処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return string 勤怠申請サブタイトル
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectApplyWorkMessage(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster): string
    {
        $enableApplyWork = $kintaiMaster->getByColName('勤怠申請使用フラグ');
        $applyWorkSubTitle = '';
        if ($enableApplyWork) {
            $errorDataCount = $this->selectErrorDataCount($accessData, $kintaiMaster);
            if ($errorDataCount > 0) {
                $applyWorkSubTitle = sprintf('エラーデータが%s件あります', $errorDataCount);
            }
        }

        return $applyWorkSubTitle;
    }

    /**
     * 勤怠実績のエラー件数の取得処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return int 勤怠実績のエラー件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectErrorDataCount(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster): int
    {
        $from = date_create_immutable('today - 3 month')->modify('first day of')->format(DateTimeUtility::DATE);
        $to = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $dao = new ApplyWorkDao($this->info);
        $kintaiShimeDate = $dao->selectKintaiShimeDate($accessData, $kintaiMaster);
        if ($from <= $kintaiShimeDate) {
            $from = date_create_immutable($kintaiShimeDate)->modify('+1 day')->format(DateTimeUtility::DATE);
        }

        //出勤かつ実労働時間≦0のレコードをカウント
        /** @noinspection SqlResolve */
        $sql = <<<'SQL'
SELECT COUNT(*) FROM [B_勤怠実績F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [年月日] BETWEEN :from AND :to
 AND [実労働時間] <= 0
 AND EXISTS
(SELECT * FROM [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK)
 WHERE [VM_勤怠基本勤務区分設定2018].[企業CD] = [B_勤怠実績F].[企業CD]
 AND [VM_勤怠基本勤務区分設定2018].[店舗CD] = [B_勤怠実績F].[店舗CD]
 AND [VM_勤怠基本勤務区分設定2018].[区分] = [B_勤怠実績F].[勤務区分]
 AND [VM_勤怠基本勤務区分設定2018].[種別] = 0
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('from', $from);
        $stmt->bindStrValue('to', $to);
        try {
            //数値型単一項目取得
            return $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            return 0;
        }
    }


    /**
     * 勤怠実績メッセージの取得処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return string 勤怠実績メッセージ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkMessage(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster): string
    {
        if ($kintaiMaster->getByColName('次回勤務日表示区分') == '0') {
            //「0:表示しない」の場合、メッセージを空にする。
            return '';
        }
        //当日勤怠入力済か否か判定（公休を除く）
        /* @noinspection SqlResolve シノニムの警告回避のため */
        $sql = <<<'SQL'
SELECT * FROM [B_勤怠実績F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = CONVERT(VARCHAR, GETDATE(), 111)
 AND [社員CD] = :employeeCode
 AND [勤務区分] <> 2
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        //勤怠入力があれば翌日、無ければ当日以降のシフト予定データを取得
        if ($stmt->selectExistData()) {
            $borderDate = date_create_immutable('today + 1 day')->format(DateTimeUtility::DATE);
        } else {
            $borderDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }

        //本命の「勤怠実績メッセージのための情報」取得
        $sql = <<<'SQL'
SELECT TOP 1
 [E_人員配置F].[年月日]
,[E_人員配置F].[出勤時間]
,[M_店舗].[店舗名称]
,[M_店舗].[店舗CD]
 FROM [E_人員配置F] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [E_人員配置F].[企業CD]
 AND [M_店舗].[店舗CD] = [E_人員配置F].[店舗CD]
 WHERE [E_人員配置F].[企業CD] = :kigyoCode
 AND [E_人員配置F].[社員CD] = :employeeCode
 AND [E_人員配置F].[年月日] >= :borderDate
 AND [E_人員配置F].[出勤時間] <> ''
 ORDER BY
 [E_人員配置F].[年月日]
,[E_人員配置F].[出勤時間]
SQL;
        switch ($kintaiMaster->getByColName('通知送信前シフトデータ取扱区分')) {
            case 0: //0:表示しない
            case 2: //2:仮入力シフトとして表示する（シフト予定欄に[仮]表示）
                //通知済シフト、すなわち「[E_人員配置F].[アプリ通知日時] IS NOT NULL」のみを抽出
                $search = "AND [E_人員配置F].[出勤時間] <> ''";
                $replace = "AND [E_人員配置F].[出勤時間] <> '' AND [E_人員配置F].[アプリ通知日時] IS NOT NULL";
                $sql = str_replace($search, $replace, $sql);
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('borderDate', $borderDate);
        try {
            //１行の全項目取得
            $data = $stmt->selectFirstRow();
            $date = date_create_immutable($data['年月日']);
            $weekdayAbbr = DateTimeUtility::getWeekdayAbbr($date);
            if ($data['店舗CD'] === $accessData->tenpoCode()) {
                //勤務開始が所属店舗の場合、店舗名は表示不要
                return sprintf('次回は%s(%s)の%sより勤務予定です', $date->format('n/j'), $weekdayAbbr, $data['出勤時間']);
            } else {
                return sprintf('次回は%s(%s)の%sより勤務予定です\n（応援先店舗：%s）', $date->format('n/j'), $weekdayAbbr, $data['出勤時間'], $data['店舗名称']);
            }
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * 勤務実績の取得処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @param string             $from         開始日
     * @param string             $to           終了日
     * @return array 勤務実績
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMonthDetails(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster, string $from, string $to): array
    {
        /** @noinspection SqlResolve */
        $sql = <<<'SQL'
SELECT
 ISNULL(SUM(CASE WHEN ISNULL([実労働時間], 0) > 0 THEN 1 ELSE 0 END), 0) AS days
,ISNULL(ROUND(SUM([実労働時間]), 2), 0) AS hours
,ISNULL(SUM([人件費]), 0) AS salary
 FROM [B_勤怠実績F] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 AND [年月日] BETWEEN :from AND :to
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('from', $from);
        $stmt->bindStrValue('to', $to);

        try {
            //１行の全項目取得
            $data = $stmt->selectFirstRow();
            $result = [
                sprintf('勤務日数：%s日', $data['days']),
                sprintf('勤務時間：%s時間', floatval($data['hours'])),
            ];
            if ($kintaiMaster->getByColName('概算給与表示フラグ')) {
                $result[] = sprintf('概算給与：%s円', number_format((int)$data['salary']));
            }
            return $result;
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
}
