<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi\Dao;

use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitAppAccessData;
use App\Common\Item\Food\Kintai\KintaiMaster;

/**
 * モバイルアプリ用APIのシフト・休暇申請画面関連用のDAOクラス。
 *
 * ApplyShiftControllerから呼ばれる想定
 *
 * @category DataAccessObject
 * @version  Rev 21.7.29  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 */
class ApplyShiftDao extends BaseAppKintaiDao
{
    /**
     * 新店舗開始日の取得処理。
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @return string 新店舗開始日
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectNewTenpoStartDate(AspitAppAccessData $accessData): string
    {
        $sql = 'SELECT [新店舗開始日] FROM [M_社員] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [社員CD] = :employeeCode';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '9999/99/99';
        }
    }

    /**
     * シフト開始時間の取得処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return string シフト開始時間
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiftStartTime(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster): string
    {
        $sql = 'SELECT [開始時間] FROM [M_ｼﾌﾄ基本] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($kintaiMaster->getByColName('FC企業CD')) {
            $stmt->bindIntValue('kigyoCode', $kintaiMaster->getByColName('FC企業CD'));
        } else {
            $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        }
        try {
            //単一項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '00:00';
        }
    }

    /**
     * シフトパターンリストの取得処理。
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @return array シフトパターンリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiftPatternList(AspitAppAccessData $accessData): array
    {
        $sql = 'SELECT [店舗CD],[新店舗CD] FROM [M_社員] WITH(NOLOCK) WHERE [企業CD] = :kigyoCode AND [社員CD] = :employeeCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        try {
            //単一項目取得
            $employee = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }

        //シフトパターン取得
        $dao = new KintaiDao($this->info);
        $oldList = array_map(function ($item) {
            return [
                'patternCode' => intVal($item['ﾊﾟﾀｰﾝｺｰﾄﾞ']),
                'patternName' => is_null($item['ﾊﾟﾀｰﾝ名称']) ? '' : $item['ﾊﾟﾀｰﾝ名称'],
                'workTimeF'   => is_null($item['開始時刻']) ? '' : $item['開始時刻'],
                'workTimeT'   => is_null($item['終了時刻']) ? '' : $item['終了時刻'],
                'rest1TimeF'  => is_null($item['休憩開始時刻1']) ? '' : $item['休憩開始時刻1'],
                'rest1TimeT'  => is_null($item['休憩終了時刻1']) ? '' : $item['休憩終了時刻1'],
                'rest2TimeF'  => is_null($item['休憩開始時刻2']) ? '' : $item['休憩開始時刻2'],
                'rest2TimeT'  => is_null($item['休憩終了時刻2']) ? '' : $item['休憩終了時刻2'],
                'rest3TimeF'  => is_null($item['休憩開始時刻3']) ? '' : $item['休憩開始時刻3'],
                'rest3TimeT'  => is_null($item['休憩終了時刻3']) ? '' : $item['休憩終了時刻3'],
            ];
        }, $dao->getShiftPatternList($accessData->kigyoCode(), "1", $employee['店舗CD'], '0'));

        $newList = array_map(function ($item) {
            return [
                'patternCode' => intVal($item['ﾊﾟﾀｰﾝｺｰﾄﾞ']),
                'patternName' => is_null($item['ﾊﾟﾀｰﾝ名称']) ? '' : $item['ﾊﾟﾀｰﾝ名称'],
                'workTimeF'   => is_null($item['開始時刻']) ? '' : $item['開始時刻'],
                'workTimeT'   => is_null($item['終了時刻']) ? '' : $item['終了時刻'],
                'rest1TimeF'  => is_null($item['休憩開始時刻1']) ? '' : $item['休憩開始時刻1'],
                'rest1TimeT'  => is_null($item['休憩終了時刻1']) ? '' : $item['休憩終了時刻1'],
                'rest2TimeF'  => is_null($item['休憩開始時刻2']) ? '' : $item['休憩開始時刻2'],
                'rest2TimeT'  => is_null($item['休憩終了時刻2']) ? '' : $item['休憩終了時刻2'],
                'rest3TimeF'  => is_null($item['休憩開始時刻3']) ? '' : $item['休憩開始時刻3'],
                'rest3TimeT'  => is_null($item['休憩終了時刻3']) ? '' : $item['休憩終了時刻3'],
            ];
        }, $dao->getShiftPatternList($accessData->kigyoCode(), "1", $employee['新店舗CD'], '0'));

        return ['old' => $oldList, 'new' => $newList];
    }

    /**
     * 勤務区分リストの取得処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return array 勤務区分リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWorkTypeList(AspitAppAccessData $accessData, KintaiMaster $kintaiMaster): array
    {
        $dao = new ApplyWorkDao($this->info);
        return $dao->selectWorkTypeList($accessData, $kintaiMaster);
    }


    /**
     * シフト・休暇申請デフォルトリスト取得
     *
     * @param AspitAppAccessData $accessData     アクセスデータ
     * @param string             $from           開始日付
     * @param string             $to             終了日付
     * @param string             $shiftLimitDate シフト申請期限日
     * @return array [日付:シフト・休暇申請デフォルト]のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiftApplyDefault(AspitAppAccessData $accessData, string $from, string $to, string $shiftLimitDate): array
    {
        $sql = <<<'SQL'
SELECT
 [Z_年月日].[年月日] AS targetDate
,CASE WHEN [Z_年月日].[年月日] >= :shiftLimitDate THEN 1 ELSE 0 END AS editable
,CASE WHEN
(CASE WHEN [M_祝祭日].[年月日] IS NOT NULL
 THEN [出勤区分7]
 ELSE
  CASE DATEPART(weekday, [Z_年月日].[年月日])
  WHEN 1 THEN [出勤区分0]
  WHEN 2 THEN [出勤区分1]
  WHEN 3 THEN [出勤区分2]
  WHEN 4 THEN [出勤区分3]
  WHEN 5 THEN [出勤区分4]
  WHEN 6 THEN [出勤区分5]
  WHEN 7 THEN [出勤区分6]
  END
 END) = 1 THEN 2 ELSE 1 END AS shiftType
,CASE WHEN
(CASE WHEN [M_祝祭日].[年月日] IS NOT NULL
 THEN [出勤区分7]
 ELSE
  CASE DATEPART(weekday, [Z_年月日].[年月日])
  WHEN 1 THEN [出勤区分0]
  WHEN 2 THEN [出勤区分1]
  WHEN 3 THEN [出勤区分2]
  WHEN 4 THEN [出勤区分3]
  WHEN 5 THEN [出勤区分4]
  WHEN 6 THEN [出勤区分5]
  WHEN 7 THEN [出勤区分6]
  END
 END) = 1 THEN 2 ELSE 0 END AS workTypeCode
,CASE WHEN
(CASE WHEN [M_祝祭日].[年月日] IS NOT NULL
 THEN [出勤区分7]
 ELSE
  CASE DATEPART(weekday, [Z_年月日].[年月日])
  WHEN 1 THEN [出勤区分0]
  WHEN 2 THEN [出勤区分1]
  WHEN 3 THEN [出勤区分2]
  WHEN 4 THEN [出勤区分3]
  WHEN 5 THEN [出勤区分4]
  WHEN 6 THEN [出勤区分5]
  WHEN 7 THEN [出勤区分6]
  END
 END) = 1 THEN '公休' ELSE '通常' END AS workTypeName
,CASE WHEN
(CASE WHEN [M_祝祭日].[年月日] IS NOT NULL
 THEN [出勤区分7]
 ELSE
  CASE DATEPART(weekday, [Z_年月日].[年月日])
  WHEN 1 THEN [出勤区分0]
  WHEN 2 THEN [出勤区分1]
  WHEN 3 THEN [出勤区分2]
  WHEN 4 THEN [出勤区分3]
  WHEN 5 THEN [出勤区分4]
  WHEN 6 THEN [出勤区分5]
  WHEN 7 THEN [出勤区分6]
  END
 END) = 1 THEN '公休' ELSE '通常' END AS workTypeAbbr
,CASE WHEN [M_祝祭日].[年月日] IS NOT NULL
 THEN (CASE WHEN [出勤区分7] = 1 THEN '' ELSE [出勤時間開始7] END)
 ELSE
  CASE DATEPART(weekday, [Z_年月日].[年月日])
  WHEN 1 THEN (CASE WHEN [出勤区分0] = 1 THEN '' ELSE [出勤時間開始0] END)
  WHEN 2 THEN (CASE WHEN [出勤区分1] = 1 THEN '' ELSE [出勤時間開始1] END)
  WHEN 3 THEN (CASE WHEN [出勤区分2] = 1 THEN '' ELSE [出勤時間開始2] END)
  WHEN 4 THEN (CASE WHEN [出勤区分3] = 1 THEN '' ELSE [出勤時間開始3] END)
  WHEN 5 THEN (CASE WHEN [出勤区分4] = 1 THEN '' ELSE [出勤時間開始4] END)
  WHEN 6 THEN (CASE WHEN [出勤区分5] = 1 THEN '' ELSE [出勤時間開始5] END)
  WHEN 7 THEN (CASE WHEN [出勤区分6] = 1 THEN '' ELSE [出勤時間開始6] END)
  END
 END AS workTimeF
,CASE WHEN [M_祝祭日].[年月日] IS NOT NULL
 THEN (CASE WHEN [出勤区分7] = 1 THEN '' ELSE [出勤時間終了7] END)
 ELSE
  CASE DATEPART(weekday, [Z_年月日].[年月日])
  WHEN 1 THEN (CASE WHEN [出勤区分0] = 1 THEN '' ELSE [出勤時間終了0] END)
  WHEN 2 THEN (CASE WHEN [出勤区分1] = 1 THEN '' ELSE [出勤時間終了1] END)
  WHEN 3 THEN (CASE WHEN [出勤区分2] = 1 THEN '' ELSE [出勤時間終了2] END)
  WHEN 4 THEN (CASE WHEN [出勤区分3] = 1 THEN '' ELSE [出勤時間終了3] END)
  WHEN 5 THEN (CASE WHEN [出勤区分4] = 1 THEN '' ELSE [出勤時間終了4] END)
  WHEN 6 THEN (CASE WHEN [出勤区分5] = 1 THEN '' ELSE [出勤時間終了5] END)
  WHEN 7 THEN (CASE WHEN [出勤区分6] = 1 THEN '' ELSE [出勤時間終了6] END)
  END
 END AS workTimeT
,CASE WHEN [M_祝祭日].[年月日] IS NOT NULL
 THEN (CASE WHEN [出勤区分7] = 1 THEN '' ELSE [休憩開始時間7] END)
 ELSE
  CASE DATEPART(weekday, [Z_年月日].[年月日])
  WHEN 1 THEN (CASE WHEN [出勤区分0] = 1 THEN '' ELSE [休憩開始時間0] END)
  WHEN 2 THEN (CASE WHEN [出勤区分1] = 1 THEN '' ELSE [休憩開始時間1] END)
  WHEN 3 THEN (CASE WHEN [出勤区分2] = 1 THEN '' ELSE [休憩開始時間2] END)
  WHEN 4 THEN (CASE WHEN [出勤区分3] = 1 THEN '' ELSE [休憩開始時間3] END)
  WHEN 5 THEN (CASE WHEN [出勤区分4] = 1 THEN '' ELSE [休憩開始時間4] END)
  WHEN 6 THEN (CASE WHEN [出勤区分5] = 1 THEN '' ELSE [休憩開始時間5] END)
  WHEN 7 THEN (CASE WHEN [出勤区分6] = 1 THEN '' ELSE [休憩開始時間6] END)
  END
 END AS rest1TimeF
,CASE WHEN [M_祝祭日].[年月日] IS NOT NULL
 THEN (CASE WHEN [出勤区分7] = 1 THEN '' ELSE [休憩終了時間7] END)
 ELSE
  CASE DATEPART(weekday, [Z_年月日].[年月日])
  WHEN 1 THEN (CASE WHEN [出勤区分0] = 1 THEN '' ELSE [休憩終了時間0] END)
  WHEN 2 THEN (CASE WHEN [出勤区分1] = 1 THEN '' ELSE [休憩終了時間1] END)
  WHEN 3 THEN (CASE WHEN [出勤区分2] = 1 THEN '' ELSE [休憩終了時間2] END)
  WHEN 4 THEN (CASE WHEN [出勤区分3] = 1 THEN '' ELSE [休憩終了時間3] END)
  WHEN 5 THEN (CASE WHEN [出勤区分4] = 1 THEN '' ELSE [休憩終了時間4] END)
  WHEN 6 THEN (CASE WHEN [出勤区分5] = 1 THEN '' ELSE [休憩終了時間5] END)
  WHEN 7 THEN (CASE WHEN [出勤区分6] = 1 THEN '' ELSE [休憩終了時間6] END)
  END
 END AS rest1TimeT
,CASE WHEN [M_祝祭日].[年月日] IS NOT NULL
 THEN (CASE WHEN [出勤区分7] = 1 THEN '' ELSE [休憩開始時間7_2] END)
 ELSE
  CASE DATEPART(weekday, [Z_年月日].[年月日])
  WHEN 1 THEN (CASE WHEN [出勤区分0] = 1 THEN '' ELSE [休憩開始時間0_2] END)
  WHEN 2 THEN (CASE WHEN [出勤区分1] = 1 THEN '' ELSE [休憩開始時間1_2] END)
  WHEN 3 THEN (CASE WHEN [出勤区分2] = 1 THEN '' ELSE [休憩開始時間2_2] END)
  WHEN 4 THEN (CASE WHEN [出勤区分3] = 1 THEN '' ELSE [休憩開始時間3_2] END)
  WHEN 5 THEN (CASE WHEN [出勤区分4] = 1 THEN '' ELSE [休憩開始時間4_2] END)
  WHEN 6 THEN (CASE WHEN [出勤区分5] = 1 THEN '' ELSE [休憩開始時間5_2] END)
  WHEN 7 THEN (CASE WHEN [出勤区分6] = 1 THEN '' ELSE [休憩開始時間6_2] END)
  END
 END AS rest2TimeF
,CASE WHEN [M_祝祭日].[年月日] IS NOT NULL
 THEN (CASE WHEN [出勤区分7] = 1 THEN '' ELSE [休憩終了時間7_2] END)
 ELSE
  CASE DATEPART(weekday, [Z_年月日].[年月日])
  WHEN 1 THEN (CASE WHEN [出勤区分0] = 1 THEN '' ELSE [休憩終了時間0_2] END)
  WHEN 2 THEN (CASE WHEN [出勤区分1] = 1 THEN '' ELSE [休憩終了時間1_2] END)
  WHEN 3 THEN (CASE WHEN [出勤区分2] = 1 THEN '' ELSE [休憩終了時間2_2] END)
  WHEN 4 THEN (CASE WHEN [出勤区分3] = 1 THEN '' ELSE [休憩終了時間3_2] END)
  WHEN 5 THEN (CASE WHEN [出勤区分4] = 1 THEN '' ELSE [休憩終了時間4_2] END)
  WHEN 6 THEN (CASE WHEN [出勤区分5] = 1 THEN '' ELSE [休憩終了時間5_2] END)
  WHEN 7 THEN (CASE WHEN [出勤区分6] = 1 THEN '' ELSE [休憩終了時間6_2] END)
  END
 END AS rest2TimeT
,CASE WHEN [M_祝祭日].[年月日] IS NOT NULL
 THEN (CASE WHEN [出勤区分7] = 1 THEN '' ELSE [休憩開始時間7_3] END)
 ELSE
  CASE DATEPART(weekday, [Z_年月日].[年月日])
  WHEN 1 THEN (CASE WHEN [出勤区分0] = 1 THEN '' ELSE [休憩開始時間0_3] END)
  WHEN 2 THEN (CASE WHEN [出勤区分1] = 1 THEN '' ELSE [休憩開始時間1_3] END)
  WHEN 3 THEN (CASE WHEN [出勤区分2] = 1 THEN '' ELSE [休憩開始時間2_3] END)
  WHEN 4 THEN (CASE WHEN [出勤区分3] = 1 THEN '' ELSE [休憩開始時間3_3] END)
  WHEN 5 THEN (CASE WHEN [出勤区分4] = 1 THEN '' ELSE [休憩開始時間4_3] END)
  WHEN 6 THEN (CASE WHEN [出勤区分5] = 1 THEN '' ELSE [休憩開始時間5_3] END)
  WHEN 7 THEN (CASE WHEN [出勤区分6] = 1 THEN '' ELSE [休憩開始時間6_3] END)
  END
 END AS rest3TimeF
,CASE WHEN [M_祝祭日].[年月日] IS NOT NULL
 THEN (CASE WHEN [出勤区分7] = 1 THEN '' ELSE [休憩終了時間7_3] END)
 ELSE
  CASE DATEPART(weekday, [Z_年月日].[年月日])
  WHEN 1 THEN (CASE WHEN [出勤区分0] = 1 THEN '' ELSE [休憩終了時間0_3] END)
  WHEN 2 THEN (CASE WHEN [出勤区分1] = 1 THEN '' ELSE [休憩終了時間1_3] END)
  WHEN 3 THEN (CASE WHEN [出勤区分2] = 1 THEN '' ELSE [休憩終了時間2_3] END)
  WHEN 4 THEN (CASE WHEN [出勤区分3] = 1 THEN '' ELSE [休憩終了時間3_3] END)
  WHEN 5 THEN (CASE WHEN [出勤区分4] = 1 THEN '' ELSE [休憩終了時間4_3] END)
  WHEN 6 THEN (CASE WHEN [出勤区分5] = 1 THEN '' ELSE [休憩終了時間5_3] END)
  WHEN 7 THEN (CASE WHEN [出勤区分6] = 1 THEN '' ELSE [休憩終了時間6_3] END)
  END
 END AS rest3TimeT
,'' AS reason
 FROM [Z_年月日] WITH(NOLOCK)
 CROSS JOIN [M_社員] WITH(NOLOCK)
 LEFT JOIN [M_祝祭日] WITH(NOLOCK)
 ON [M_祝祭日].[年月日] = [Z_年月日].[年月日]
 WHERE [Z_年月日].[年月日] BETWEEN :from AND :to
 AND [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
 ORDER BY
 [Z_年月日].[年月日]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('shiftLimitDate', $shiftLimitDate);
        $stmt->bindStrValue('from', $from);
        $stmt->bindStrValue('to', $to);

        //複数項目取得
        $list = $stmt->selectArrayData();

        return array_reduce($list, function ($carry, $item) {
            $item['editable'] = boolval($item['editable']);
            $item['applyStatus'] = 0;
            $item['shiftType'] = intval($item['shiftType']);
            $item['workTypeCode'] = intval($item['workTypeCode']);
            $carry[$item['targetDate']] = $item;
            return $carry;
        }, []);
    }

    /**
     * シフト・休暇申請データ取得
     *
     * @param AspitAppAccessData $accessData     アクセスデータ
     * @param string             $from           開始日付
     * @param string             $to             終了日付
     * @param string             $shiftLimitDate シフト申請期限日
     * @return array [日付:シフト・休暇申請データリスト]のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiftApplyList(AspitAppAccessData $accessData, string $from, string $to, string $shiftLimitDate): array
    {
        $sql = <<<'SQL'
SELECT
 [年月日] AS targetDate
,CASE WHEN [年月日] >= :shiftLimitDate THEN 1 ELSE 0 END AS editable
,ISNULL(勤務区分.workState, 0) AS workState
,[E_ｼﾌﾄ申請F].[勤務区分] AS workTypeCode
,ISNULL(勤務区分.workTypeName, '') AS workTypeName
,ISNULL(勤務区分.workTypeAbbr, '') AS workTypeAbbr
,[出勤時間]
,[退勤時間]
,[理由]
,[出勤OKﾌﾗｸﾞ]
 FROM [E_ｼﾌﾄ申請F] WITH(NOLOCK)
 LEFT JOIN
(SELECT
 ISNULL([M_勤怠基本勤務区分設定_企業固定].[区分], [M_勤怠基本勤務区分設定].[区分]) AS workTypeCode
,ISNULL([M_勤怠基本勤務区分設定_企業固定].[名称], [M_勤怠基本勤務区分設定].[名称]) AS workTypeName
,ISNULL([M_勤怠基本勤務区分設定_企業固定].[略称], [M_勤怠基本勤務区分設定].[略称]) AS workTypeAbbr
,ISNULL([M_勤怠基本勤務区分設定_企業固定].[種別], [M_勤怠基本勤務区分設定].[種別]) AS workState
 FROM [M_勤怠基本勤務区分設定] WITH(NOLOCK)
 LEFT JOIN [M_勤怠基本勤務区分設定_企業固定] WITH(NOLOCK)
   ON [M_勤怠基本勤務区分設定_企業固定].[区分] = [M_勤怠基本勤務区分設定].[区分]
  AND [M_勤怠基本勤務区分設定_企業固定].[企業CD] = :kigyoCode_2
 WHERE [M_勤怠基本勤務区分設定].[企業CD] IN (0, :kigyoCode_3)
) AS 勤務区分
 ON 勤務区分.workTypeCode = [E_ｼﾌﾄ申請F].[勤務区分]
 WHERE [企業CD] = :kigyoCode_1
 AND [社員CD] = :employeeCode
 AND [年月日] BETWEEN :from AND :to
 ORDER BY
 [年月日]
,[出勤時間]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $accessData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_2', $accessData->kigyoCode());
        $stmt->bindIntValue('kigyoCode_3', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('shiftLimitDate', $shiftLimitDate);
        $stmt->bindStrValue('from', $from);
        $stmt->bindStrValue('to', $to);

        //複数項目取得
        $list = $stmt->selectArrayData();

        return array_reduce($list, function ($carry, $item) {
            $targetDate = $item['targetDate'];
            if (!array_key_exists($targetDate, $carry)) {
                $carry[$targetDate] = [];
            }
            unset($item['targetDate']);
            $carry[$targetDate][] = $item;
            return $carry;
        }, []);
    }

    /**
     * [E_ｼﾌﾄ申請F]の削除処理
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @param string             $targetDate 対象日付
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteShiftApply(AspitAppAccessData $accessData, string $targetDate): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [E_ｼﾌﾄ申請F]
 WHERE [企業CD] = :kigyoCode
 AND [年月日] = :targetDate
 AND [社員CD] = :employeeCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindStrValue('targetDate', $targetDate);
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        //削除処理
        return $stmt->executeSql();
    }

    /**
     * [E_ｼﾌﾄ申請F]の登録処理
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param array              $applyData    申請データ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertShiftApply(AspitAppAccessData $accessData, array $applyData, $kintaiMaster): int
    {
        switch ($applyData['shiftType']) {
            case 0:
                return $this->insertShiftApply_entrust($accessData, $applyData, $kintaiMaster);
            case 2:
                return $this->insertShiftApply_rest($accessData, $applyData);
            case 1:
            default:
                return $this->insertShiftApply_work($accessData, $applyData);
        }
    }

    /**
     * [E_ｼﾌﾄ申請F]の登録処理（おまかせ）
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param array              $applyData    申請データ
     * @param KintaiMaster       $kintaiMaster 勤怠マスタのレコードデータ
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertShiftApply_entrust(AspitAppAccessData $accessData, array $applyData, $kintaiMaster): int
    {
        //SQL構築
        $sql = <<<SQL

INSERT INTO [E_ｼﾌﾄ申請F]
([企業CD]
,[社員CD]
,[年月日]
,[店舗CD]
,[部署CD]
,[勤務区分]
,[出勤時間]
,[退勤時間]
,[理由]
,[応援元店舗CD]
,[応援元部署CD]
,[出勤OKﾌﾗｸﾞ]
,[ﾕｰｻﾞID]
,[更新日付]
)
SELECT WORK_入力値.企業CD
      ,WORK_入力値.社員CD
      ,WORK_入力値.年月日
      ,WORK_入力値.店舗CD
      ,WORK_入力値.部署CD
      ,WORK_入力値.勤務区分
      ,ISNULL([M_ｼﾌﾄ基本].[開始時間], '00:00')
      ,ISNULL([M_ｼﾌﾄ基本].[終了時間], '00:00')
      ,WORK_入力値.理由
      ,WORK_入力値.応援元店舗CD
      ,WORK_入力値.応援元部署CD
      ,WORK_入力値.出勤OKﾌﾗｸﾞ
      ,LEFT(WORK_入力値.ﾕｰｻﾞID, 8)
      ,WORK_入力値.更新日付
FROM (SELECT :kigyoCode_1   AS 企業CD
            ,:employeeCode  AS 社員CD
            ,:targetDate    AS 年月日
            ,:tenpoCode     AS 店舗CD
            ,:bushoCode     AS 部署CD
            ,0              AS 勤務区分
            ,''             AS 理由
            ,:motoTenpoCode AS 応援元店舗CD
            ,:motoBushoCode AS 応援元部署CD
            ,1              AS 出勤OKﾌﾗｸﾞ
            ,:userId        AS ﾕｰｻﾞID
            ,REPLACE(CONVERT(VARCHAR,GETDATE(),120),'-','/') AS 更新日付
     ) AS WORK_入力値
LEFT JOIN [M_ｼﾌﾄ基本] WITH(NOLOCK)
ON [M_ｼﾌﾄ基本].[企業CD] = :kigyoCode_2
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode_1', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('targetDate', $applyData['targetDate']);
        $stmt->bindIntValue('tenpoCode', $accessData->tenpoCode());
        $stmt->bindIntValue('bushoCode', $accessData->bushoCode());
        $stmt->bindIntValue('motoTenpoCode', $accessData->tenpoCode());
        $stmt->bindIntValue('motoBushoCode', $accessData->bushoCode());
        $stmt->bindStrValue('userId', $accessData->employeeCode());
        //M_ｼﾌﾄ基本の結合条件
        if ($kintaiMaster->getByColName('FC企業CD')) {
            $stmt->bindIntValue('kigyoCode_2', $kintaiMaster->getByColName('FC企業CD'));
        } else {
            $stmt->bindIntValue('kigyoCode_2', $accessData->kigyoCode());
        }
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * [E_ｼﾌﾄ申請F]の登録処理（休暇）
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @param array              $applyData  申請データ
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertShiftApply_rest(AspitAppAccessData $accessData, array $applyData): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [E_ｼﾌﾄ申請F]
([企業CD]
,[社員CD]
,[年月日]
,[店舗CD]
,[部署CD]
,[勤務区分]
,[出勤時間]
,[退勤時間]
,[理由]
,[応援元店舗CD]
,[応援元部署CD]
,[出勤OKﾌﾗｸﾞ]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(:kigyoCode
,:employeeCode
,:targetDate
,:tenpoCode
,:bushoCode
,:workTypeCode
,'99:99'
,'99:99'
,:reason
,:motoTenpoCode
,:motoBushoCode
,0
,LEFT(:userId, 8)
,REPLACE(CONVERT(VARCHAR,GETDATE(),120),'-','/')
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('targetDate', $applyData['targetDate']);
        $stmt->bindIntValue('tenpoCode', $accessData->tenpoCode());
        $stmt->bindIntValue('bushoCode', $accessData->bushoCode());
        $stmt->bindIntValue('workTypeCode', $applyData['workTypeCode']);
        $stmt->bindStrValue('reason', str_replace(',', '，', $applyData['reason']));
        $stmt->bindIntValue('motoTenpoCode', $accessData->tenpoCode());
        $stmt->bindIntValue('motoBushoCode', $accessData->bushoCode());
        $stmt->bindStrValue('userId', $accessData->employeeCode());
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * [E_ｼﾌﾄ申請F]の登録処理（出勤）
     *
     * @param AspitAppAccessData $accessData アクセスデータ
     * @param array              $applyData  申請データ
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertShiftApply_work(AspitAppAccessData $accessData, array $applyData): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [E_ｼﾌﾄ申請F]
([企業CD]
,[社員CD]
,[年月日]
,[店舗CD]
,[部署CD]
,[勤務区分]
,[出勤時間]
,[退勤時間]
,[理由]
,[応援元店舗CD]
,[応援元部署CD]
,[出勤OKﾌﾗｸﾞ]
,[ﾕｰｻﾞID]
,[更新日付]
) VALUES
(:kigyoCode
,:employeeCode
,:targetDate
,:tenpoCode
,:bushoCode
,:workTypeCode
,:workTimeF
,:workTimeT
,:reason
,:motoTenpoCode
,:motoBushoCode
,0
,LEFT(:userId, 8)
,REPLACE(CONVERT(VARCHAR,GETDATE(),120),'-','/')
)
SQL;
        $count = 0;
        if ($applyData['rest1TimeF'] && $applyData['rest1TimeT']) {
            if ($applyData['rest2TimeF'] && $applyData['rest2TimeT']) {
                if ($applyData['rest3TimeF'] && $applyData['rest3TimeT']) {
                    $list = [
                        ['workTimeF' => $applyData['workTimeF'], 'workTimeT' => $applyData['rest1TimeF']],
                        ['workTimeF' => $applyData['rest1TimeT'], 'workTimeT' => $applyData['rest2TimeF']],
                        ['workTimeF' => $applyData['rest2TimeT'], 'workTimeT' => $applyData['rest3TimeF']],
                        ['workTimeF' => $applyData['rest3TimeT'], 'workTimeT' => $applyData['workTimeT']],
                    ];
                } else {
                    $list = [
                        ['workTimeF' => $applyData['workTimeF'], 'workTimeT' => $applyData['rest1TimeF']],
                        ['workTimeF' => $applyData['rest1TimeT'], 'workTimeT' => $applyData['rest2TimeF']],
                        ['workTimeF' => $applyData['rest2TimeT'], 'workTimeT' => $applyData['workTimeT']],
                    ];
                }
            } else {
                $list = [
                    ['workTimeF' => $applyData['workTimeF'], 'workTimeT' => $applyData['rest1TimeF']],
                    ['workTimeF' => $applyData['rest1TimeT'], 'workTimeT' => $applyData['workTimeT']],
                ];
            }
        } else {
            $list = [
                ['workTimeF' => $applyData['workTimeF'], 'workTimeT' => $applyData['workTimeT']],
            ];
        }
        foreach ($list as $workData) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
            $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
            $stmt->bindStrValue('targetDate', $applyData['targetDate']);
            $stmt->bindIntValue('tenpoCode', $accessData->tenpoCode());
            $stmt->bindIntValue('bushoCode', $accessData->bushoCode());
            $stmt->bindIntValue('workTypeCode', $applyData['workTypeCode']);
            $stmt->bindStrValue('workTimeF', $workData['workTimeF']);
            $stmt->bindStrValue('workTimeT', $workData['workTimeT']);
            $stmt->bindStrValue('reason', str_replace(',', '，', $applyData['reason']));
            $stmt->bindIntValue('motoTenpoCode', $accessData->tenpoCode());
            $stmt->bindIntValue('motoBushoCode', $accessData->bushoCode());
            $stmt->bindStrValue('userId', $accessData->employeeCode());
            //登録処理
            $count += $stmt->executeSql();
        }
        return $count;
    }
}
