<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi\Dao;

use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitAppAccessData;
use App\Common\Item\Food\Kintai\KintaiMaster;

/**
 * モバイルアプリ用APIの勤務予定・実績確認画面関連用のDAOクラス。
 *
 * WorkInfoControllerから呼ばれる想定
 *
 * @category DataAccessObject
 * @version  Rev 21.7.29  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 * @version  Rev 23.3.14  V2A9-535【保守対応】ASPITimeの実績確認画面で設定と異なる勤務区分が表示される by 松尾
 * @version  Rev 24.11.13 V2A9-1157 勤怠シフトアプリの申請機能強化_フェーズ１（s-1176） by 吉村
 * @version  Rev 24.11.28 V2A9-1158 勤怠シフトアプリの申請機能強化_フェーズ２（s-1176） by 吉村
 */
class WorkInfoDao extends BaseAppKintaiDao
{
    /**
     * [E_勤怠F]のデータ取得処理
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @param array              $getsudoDate  月度開始日、月度終了日
     * @return array [年月日 => [E_勤怠F]のデータ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiftKintaiData(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster, array $getsudoDate): array
    {
        /** @noinspection SqlResolve シノニムの警告回避のため */
        //SQL構築
        $sql = <<<'SQL'
SELECT
 [E_勤怠F].[年月日]
,[E_勤怠F].[店舗CD]
,[M_店舗].[店舗名称]
,[E_勤怠F].[勤務区分]
,[VM_勤怠基本勤務区分設定2018].略称 AS 勤務区分名称
,[E_勤怠F].[出勤時間]
,[E_勤怠F].[退勤時間]
,[E_勤怠F].[休憩1開始時間]
,[E_勤怠F].[休憩1終了時間]
,[E_勤怠F].[休憩2開始時間]
,[E_勤怠F].[休憩2終了時間]
,[E_勤怠F].[休憩3開始時間]
,[E_勤怠F].[休憩3終了時間]
,[E_勤怠F].[実労働時間]
 FROM [E_勤怠F] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [E_勤怠F].[企業CD]
 AND [M_店舗].[店舗CD] = [E_勤怠F].[店舗CD]
 LEFT JOIN [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK)
 ON [VM_勤怠基本勤務区分設定2018].[企業CD] = [E_勤怠F].[企業CD]
 AND [VM_勤怠基本勤務区分設定2018].[店舗CD] = [E_勤怠F].[店舗CD]
 AND [VM_勤怠基本勤務区分設定2018].[区分] = [E_勤怠F].[勤務区分]
 WHERE [E_勤怠F].[企業CD] = :kigyoCode
 AND [E_勤怠F].[社員CD] = :employeeCode
 AND [E_勤怠F].[年月日] BETWEEN :from AND :to
 ORDER BY
 [E_勤怠F].[年月日]
SQL;
        if ($kintaiMaster->getByColName('通知送信前シフトデータ取扱区分') == '0') {
            //0:表示しないの場合、通知済シフト、すなわち「[E_人員配置F].[アプリ通知日時] IS NOT NULL」のみを抽出
            $search = "AND [E_勤怠F].[年月日] BETWEEN :from AND :to";
            $replace = <<<SQL_PARTS
AND [E_勤怠F].[年月日] BETWEEN :from AND :to
 AND EXISTS
 (SELECT * FROM [E_人員配置F] WITH(NOLOCK)
  WHERE [E_人員配置F].[企業CD] = [E_勤怠F].[企業CD]
    AND [E_人員配置F].[社員CD] = [E_勤怠F].[社員CD]
    AND [E_人員配置F].[年月日] = [E_勤怠F].[年月日]
    AND [E_人員配置F].[アプリ通知日時] IS NOT NULL
 )
SQL_PARTS;
            $sql = str_replace($search, $replace, $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('from', $getsudoDate['from']);
        $stmt->bindStrValue('to', $getsudoDate['to']);

        //複数項目取得
        $list = $stmt->selectArrayData();

        return array_reduce($list, function ($carry, $item) {
            $carry[$item['年月日']] = $item;
            return $carry;
        }, []);
    }

    /**
     * [E_応援F]のデータ取得処理
     *
     * @param AspitAppAccessData $accessData  アクセスデータ
     * @param array              $getsudoDate 月度開始日、月度終了日
     * @return array [年月日 => [E_応援F]のデータリスト]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiftOuenData(AspitAppAccessData $accessData, array $getsudoDate): array
    {
        //SQL構築
        $sql = <<<'SQL'
SELECT
 [E_応援F].[年月日]
,[E_応援F].[店舗CD]
,[M_店舗].[店舗名称]
,[E_応援F].[応援開始時間]
,[E_応援F].[応援終了時間]
 FROM [E_応援F] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [E_応援F].[企業CD]
 AND [M_店舗].[店舗CD] = [E_応援F].[店舗CD]
 WHERE [E_応援F].[企業CD] = :kigyoCode
 AND [E_応援F].[社員CD] = :employeeCode
 AND [E_応援F].[年月日] BETWEEN :from AND :to
 ORDER BY
 [E_応援F].[年月日]
,[E_応援F].[応援開始時間]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('from', $getsudoDate['from']);
        $stmt->bindStrValue('to', $getsudoDate['to']);

        //複数項目取得
        $list = $stmt->selectArrayData();

        return array_reduce($list, function ($carry, $item) {
            $targetDate = $item['年月日'];
            if (!array_key_exists($targetDate, $carry)) {
                $carry[$targetDate] = [];
            }
            $carry[$targetDate][] = $item;
            return $carry;
        }, []);
    }

    /**
     * [E_ｼﾌﾄ申請F]のデータ取得処理
     *
     * @param AspitAppAccessData $accessData  アクセスデータ
     * @param array              $getsudoDate 月度開始日、月度終了日
     * @return array [年月日 => [E_ｼﾌﾄ申請F]のデータリスト]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiftApplyData(AspitAppAccessData $accessData, array $getsudoDate): array
    {
        //SQL構築
        $sql = <<<'SQL'
SELECT
 [年月日]
,[店舗CD]
,[勤務区分]
,CASE WHEN [出勤時間] = '99:99' THEN '' ELSE [出勤時間] END AS 出勤時間
,CASE WHEN [退勤時間] = '99:99' THEN '' ELSE [退勤時間] END AS 退勤時間
 FROM [E_ｼﾌﾄ申請F] WITH(NOLOCK)
 WHERE [E_ｼﾌﾄ申請F].[企業CD] = :kigyoCode
 AND [E_ｼﾌﾄ申請F].[社員CD] = :employeeCode
 AND [E_ｼﾌﾄ申請F].[年月日] BETWEEN :from AND :to
 ORDER BY
 [E_ｼﾌﾄ申請F].[年月日]
,[E_ｼﾌﾄ申請F].[出勤時間]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('from', $getsudoDate['from']);
        $stmt->bindStrValue('to', $getsudoDate['to']);

        //複数項目取得
        $list = $stmt->selectArrayData();

        return array_reduce($list, function ($carry, $item) {
            $targetDate = $item['年月日'];
            if (!array_key_exists($targetDate, $carry)) {
                $carry[$targetDate] = [];
            }
            $carry[$targetDate][] = $item;
            return $carry;
        }, []);
    }


    /**
     * [E_ｼﾌﾄ申請F]無し時に備えて、デフォルトデータ取得処理
     *
     * @param AspitAppAccessData $accessData  アクセスデータ
     * @param array              $getsudoDate 月度開始日、月度終了日
     * @return array [年月日 => [E_ｼﾌﾄ申請F]のデータリスト]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiftApplyDefault(AspitAppAccessData $accessData, array $getsudoDate): array
    {
        $tenpoCode = $accessData->tenpoCode();
        $dao = new ApplyShiftDao($this->info);
        $defaultList = $dao->selectShiftApplyDefault($accessData, $getsudoDate['from'], $getsudoDate['to'], '');

        return array_map(function ($item) use ($tenpoCode) {
            $list = [];
            if ($item['rest1TimeF'] == '' || $item['rest1TimeT'] == '') {
                $list[] = ['年月日' => $item['targetDate'], '店舗CD' => $tenpoCode, '勤務区分' => $item['workTypeCode'], '出勤時間' => $item['workTimeF'], '退勤時間' => $item['workTimeT']];
            } else if ($item['rest2TimeF'] == '' || $item['rest2TimeT'] == '') {
                $list[] = ['年月日' => $item['targetDate'], '店舗CD' => $tenpoCode, '勤務区分' => $item['workTypeCode'], '出勤時間' => $item['workTimeF'], '退勤時間' => $item['rest1TimeF']];
                $list[] = ['年月日' => $item['targetDate'], '店舗CD' => $tenpoCode, '勤務区分' => $item['workTypeCode'], '出勤時間' => $item['rest1TimeT'], '退勤時間' => $item['workTimeT']];
            } else if ($item['rest3TimeF'] == '' || $item['rest3TimeT'] == '') {
                $list[] = ['年月日' => $item['targetDate'], '店舗CD' => $tenpoCode, '勤務区分' => $item['workTypeCode'], '出勤時間' => $item['workTimeF'], '退勤時間' => $item['rest1TimeF']];
                $list[] = ['年月日' => $item['targetDate'], '店舗CD' => $tenpoCode, '勤務区分' => $item['workTypeCode'], '出勤時間' => $item['rest1TimeT'], '退勤時間' => $item['rest2TimeF']];
                $list[] = ['年月日' => $item['targetDate'], '店舗CD' => $tenpoCode, '勤務区分' => $item['workTypeCode'], '出勤時間' => $item['rest2TimeT'], '退勤時間' => $item['workTimeT']];
            } else {
                $list[] = ['年月日' => $item['targetDate'], '店舗CD' => $tenpoCode, '勤務区分' => $item['workTypeCode'], '出勤時間' => $item['workTimeF'], '退勤時間' => $item['rest1TimeF']];
                $list[] = ['年月日' => $item['targetDate'], '店舗CD' => $tenpoCode, '勤務区分' => $item['workTypeCode'], '出勤時間' => $item['rest1TimeT'], '退勤時間' => $item['rest2TimeF']];
                $list[] = ['年月日' => $item['targetDate'], '店舗CD' => $tenpoCode, '勤務区分' => $item['workTypeCode'], '出勤時間' => $item['rest2TimeT'], '退勤時間' => $item['rest3TimeF']];
                $list[] = ['年月日' => $item['targetDate'], '店舗CD' => $tenpoCode, '勤務区分' => $item['workTypeCode'], '出勤時間' => $item['rest3TimeT'], '退勤時間' => $item['workTimeT']];
            }
            return $list;
        }, $defaultList);
    }

    /**
     * [E_人員配置F]のデータ取得処理
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @param array              $getsudoDate  月度開始日、月度終了日
     * @return array [年月日 => [E_勤怠F]のデータ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectStaffingData(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster, array $getsudoDate): array
    {
        //SQL構築
        $sql = <<<'SQL'
SELECT
 [年月日]
,[店舗CD]
,[勤務区分]
,[出勤時間]
,[退勤時間]
,[人件費]
,[アプリ通知日時]
 FROM [E_人員配置F] WITH(NOLOCK)
 WHERE [E_人員配置F].[企業CD] = :kigyoCode
 AND [E_人員配置F].[社員CD] = :employeeCode
 AND [E_人員配置F].[年月日] BETWEEN :from AND :to
 ORDER BY
 [E_人員配置F].[年月日]
,[E_人員配置F].[出勤時間]
SQL;
        if ($kintaiMaster->getByColName('通知送信前シフトデータ取扱区分') == '0') {
            //0:表示しないの場合、通知済シフト、すなわち「[E_人員配置F].[アプリ通知日時] IS NOT NULL」のみを抽出
            $search = "AND [E_人員配置F].[年月日] BETWEEN :from AND :to";
            $replace = "AND [E_人員配置F].[年月日] BETWEEN :from AND :to AND [E_人員配置F].[アプリ通知日時] IS NOT NULL";
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('from', $getsudoDate['from']);
        $stmt->bindStrValue('to', $getsudoDate['to']);

        //複数項目取得
        $list = $stmt->selectArrayData();

        return array_reduce($list, function ($carry, $item) {
            $targetDate = $item['年月日'];
            if (!array_key_exists($targetDate, $carry)) {
                $carry[$targetDate] = [];
            }
            $carry[$targetDate][] = $item;
            return $carry;
        }, []);
    }

    /**
     * [E_月給人件費F]のデータ取得処理
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @param string             $getsudo    月度
     * @return array [E_月給人件費F]のデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMonthSalaryData(AspitAppAccessData $accessData, string $getsudo): array
    {
        //SQL構築
        $sql = <<<'SQL'
SELECT
 [日割人件費]
,[月末人件費]
 FROM [E_月給人件費F] WITH(NOLOCK)
 WHERE [E_月給人件費F].[企業CD] = :kigyoCode
 AND [E_月給人件費F].[社員CD] = :employeeCode
 AND [E_月給人件費F].[年月] = :getsudo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('getsudo', $getsudo);

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * [B_勤怠実績F]のデータ取得処理
     *
     * @param AspitAppAccessData $accessData  アクセスデータ
     * @param array              $getsudoDate 月度開始日、月度終了日
     * @return array [年月日 => [B_勤怠実績F]のデータ]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkKintaiData(AspitAppAccessData $accessData, array $getsudoDate): array
    {
        //SQL構築
        /** @noinspection SqlResolve */
        $sql = <<<'SQL'
SELECT
 [B_勤怠実績F].[年月日]
,[B_勤怠実績F].[店舗CD]
,[M_店舗].[店舗名称]
,[B_勤怠実績F].[勤務区分]
,[VM_勤怠基本勤務区分設定2018].略称 AS 勤務区分名称
,[B_勤怠実績F].[出勤時間]
,[B_勤怠実績F].[退勤時間]
,[B_勤怠実績F].[休憩1開始時間]
,[B_勤怠実績F].[休憩1終了時間]
,[B_勤怠実績F].[休憩2開始時間]
,[B_勤怠実績F].[休憩2終了時間]
,[B_勤怠実績F].[休憩3開始時間]
,[B_勤怠実績F].[休憩3終了時間]
,[B_勤怠実績F].[実労働時間]
,[B_勤怠実績F].[人件費]
 FROM [B_勤怠実績F] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [B_勤怠実績F].[企業CD]
 AND [M_店舗].[店舗CD] = [B_勤怠実績F].[店舗CD]
 LEFT JOIN [VM_勤怠基本勤務区分設定2018] WITH(NOLOCK)
 ON [VM_勤怠基本勤務区分設定2018].[企業CD] = [B_勤怠実績F].[企業CD]
 AND [VM_勤怠基本勤務区分設定2018].[店舗CD] = [B_勤怠実績F].[店舗CD]
 AND [VM_勤怠基本勤務区分設定2018].[区分] = [B_勤怠実績F].[勤務区分]
 WHERE [B_勤怠実績F].[企業CD] = :kigyoCode
 AND [B_勤怠実績F].[社員CD] = :employeeCode
 AND [B_勤怠実績F].[年月日] BETWEEN :from AND :to
 ORDER BY
 [B_勤怠実績F].[年月日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('from', $getsudoDate['from']);
        $stmt->bindStrValue('to', $getsudoDate['to']);

        //複数項目取得
        $list = $stmt->selectArrayData();

        return array_reduce($list, function ($carry, $item) {
            $carry[$item['年月日']] = $item;
            return $carry;
        }, []);
    }

    /**
     * [B_応援実績F]のデータ取得処理
     *
     * @param AspitAppAccessData $accessData  アクセスデータ
     * @param array              $getsudoDate 月度開始日、月度終了日
     * @return array [年月日 => [B_応援実績F]のデータリスト]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkOuenData(AspitAppAccessData $accessData, array $getsudoDate): array
    {
        //SQL構築
        /** @noinspection SqlResolve */
        $sql = <<<'SQL'
SELECT
 [B_応援実績F].[年月日]
,[B_応援実績F].[店舗CD]
,[M_店舗].[店舗名称]
,CASE WHEN [B_応援実績F].[応援開始時間] = '99:99' THEN '' ELSE [B_応援実績F].[応援開始時間] END AS [応援開始時間]
,[B_応援実績F].[応援終了時間]
 FROM [B_応援実績F] WITH(NOLOCK)
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [B_応援実績F].[企業CD]
 AND [M_店舗].[店舗CD] = [B_応援実績F].[店舗CD]
 WHERE [B_応援実績F].[企業CD] = :kigyoCode
 AND [B_応援実績F].[社員CD] = :employeeCode
 AND [B_応援実績F].[年月日] BETWEEN :from AND :to
 ORDER BY
 [B_応援実績F].[年月日]
,[B_応援実績F].[応援開始時間]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('from', $getsudoDate['from']);
        $stmt->bindStrValue('to', $getsudoDate['to']);

        //複数項目取得
        $list = $stmt->selectArrayData();

        return array_reduce($list, function ($carry, $item) {
            $targetDate = $item['年月日'];
            if (!array_key_exists($targetDate, $carry)) {
                $carry[$targetDate] = [];
            }
            $carry[$targetDate][] = $item;
            return $carry;
        }, []);
    }
}
