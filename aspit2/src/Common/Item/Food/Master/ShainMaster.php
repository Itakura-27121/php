<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Master;

//インポート


/**
 * [M_社員]の抽出条件クラス。
 *
 * KintaiDaoの人件費計算用。
 *
 * @category Item
 * @version  Rev 18.2.14 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 */
class ShainMaster
{
    /** 社員区分 社員 */
    const SHAIN_KUBUN_SHAIN = '0';
    /** 社員区分 パート */
    const SHAIN_KUBUN_PART = '1';
    /** 社員区分 アルバイト */
    const SHAIN_KUBUN_ARBEIT = '2';

    /** 給与区分 月給者 */
    const SALARY_KUBUN_MONTH = "0";
    /** 給与区分 日給者 */
    const SALARY_KUBUN_DAY = "1";
    /** 給与区分 時給者 */
    const SALARY_KUBUN_HOUR = "2";

    /** 研修期間区分 在籍期間 */
    const TRAINING_TERM_KUBUN_ENTRY_TERM = '0';
    /** 研修期間区分 勤務日数 */
    const TRAINING_TERM_KUBUN_WORK_DAY = '1';
    /** 研修期間区分 勤務時間 */
    const TRAINING_TERM_KUBUN_WORK_TIME = '2';

    /** 研修単価区分 使用しない */
    const TRAINING_TANKA_KUBUN_NOT_USE = '1';
    /** 研修単価区分 時給 */
    const TRAINING_TANKA_KUBUN_SALARY_OF_HOUR = '2';
    /** 研修単価区分 日給 */
    const TRAINING_TANKA_KUBUN_SALARY_OF_DAY = '3';

    /** 研修在籍期間月日区分 月 */
    const TRAINING_ENTRY_TERM_KUBUN_MONTH = '0';
    /** 研修在籍期間月日区分 日 */
    const TRAINING_ENTRY_TERM_KUBUN_DAY = '1';

    /** 研修者区分 研修者でない */
    const TRAINEE_KUBUN_NOT_TRAINEE = '0';
    /** 研修者区分 研修者である */
    const TRAINEE_KUBUN_TRAINEE = '1';

    /** 交通費適用区分 交通費  */
    const TRAFFIC_COST_APPLY_KUBUN_NORMAL = '1';
    /** 交通費適用区分 ﾏｲｶｰ交通費   */
    const TRAFFIC_COST_APPLY_KUBUN_MY_CAR = '2';

    /** 交通費区分 月単位 */
    const TRAFFIC_COST_KUBUN_MONTH = '0';
    /** 交通費区分 日単位 */
    const TRAFFIC_COST_KUBUN_DAY = '1';
    /** 交通費区分 日単位(上限あり) */
    const TRAFFIC_COST_KUBUN_DAY_LIMIT = '2';

    /** 応援区分 無 */
    const OUEN_KUBUN_IMPOSSIBLE = '0';
    /** 応援区分 有 */
    const OUEN_KUBUN_POSSIBLE = '1';

    /** 研修期間設定区分 勤怠基本マスタに準拠 */
    const TRAINING_PERIOD_KUBUN_MASTER = '0';
    /** 研修期間設定区分 個人設定 */
    const TRAINING_PERIOD_KUBUN_PRIVATE = '1';

    /** 性別 男 */
    const GENDER_MAN = '0';
    /** 性別 女 */
    const GENDER_WOMAN = '1';

    /** 既婚情報 未婚 */
    const MARRIED_STATUS_UNMARRIED = '0';
    /** 既婚情報 既婚 */
    const MARRIED_STATUS_MARRIED = '1';

    /** 控除 無 */
    const KOUJO_KUBUN_NOT_KOUJO = '0';
    /** 控除 有 */
    const KOUJO_KUBUN_KOUJO = '1';

    /** ｼﾌﾄ用ﾗﾝｸ A */
    const SHIFT_RANK_A = '0';
    /** ｼﾌﾄ用ﾗﾝｸ B */
    const SHIFT_RANK_B = '1';
    /** ｼﾌﾄ用ﾗﾝｸ C */
    const SHIFT_RANK_C = '2';

    /** 出退勤管理区分 出退勤管理 */
    const WORK_START_END_KANRI_KUBUN_START_END = '0';
    /** 出退勤管理区分 出勤管理 */
    const WORK_START_END_KANRI_KUBUN_START = '1';

    /** 単価UP適用区分 基本設定に準拠 */
    const TANKA_UP_APPLY_KUBUN_BASE = '0';
    /** 単価UP適用区分 単価UP適用する */
    const TANKA_UP_APPLY_KUBUN_APPLY = '1';
    /** 単価UP適用区分 単価UP適用しない */
    const TANKA_UP_APPLY_KUBUN_NOT_APPLY = '2';

    /** 新単価UP適用区分 基本設定に準拠 */
    const NEW_TANKA_UP_APPLY_KUBUN_BASE = '0';
    /** 新単価UP適用区分 単価UP適用する */
    const NEW_TANKA_UP_APPLY_KUBUN_APPLY = '1';
    /** 新単価UP適用区分 単価UP適用しない */
    const NEW_TANKA_UP_APPLY_KUBUN_NOT_APPLY = '2';

    /** 出勤区分 出勤 */
    const WORK_START_KUBUN_WORK_START = '0';
    /** 出勤区分 公休 */
    const WORK_START_KUBUN_PUBLIC_HOLIDAY = '1';

    /** 出勤ｼﾌﾄﾊﾟﾀｰﾝCD 設定なし */
    const WORK_START_SHIFT_PATTERN_CODE_NO_SETTING = '-1';
    /** 出勤ｼﾌﾄﾊﾟﾀｰﾝCD 自由設定 */
    const WORK_START_SHIFT_PATTERN_CODE_FREE = '0';

    /** 本部承認区分 未承認 */
    const APPROVAL_KUBUN_UNAPPROVED = '0';
    /** 本部承認区分 承認済 */
    const APPROVAL_KUBUN_APPROVED = '1';

    //必要ならば定数追加


    //↓当面使用しないのでコメントアウト
//    /** @var string [企業CD]。 */
//    private $kigyoCode;
//    /** @var string [社員CD]。 */
//    private $shainCode;
//    /** @var string [社員区分]。 */
//    private $shainKubun;
//    /** @var string [ID番号]。 */
//    private $idNumber;
//    /** @var string [氏名]。 */
//    private $shainName;
//    /** @var string [ｶﾅ氏名]。 */
//    private $shainKanaName;
//    /** @var string [性別]。 */
//    private $gender;
//    /** @var string [既婚情報]。 */
//    private $marriedStatus;
//    /** @var string [控除]。 */
//    private $koujo;
//    // 10
//    /** @var string [応援区分]。 */
//    private $ouenKubun;
//    /** @var string [ｼﾌﾄ用ﾗﾝｸ]。 */
//    private $shiftRank;
//    /** @var string [出退勤管理区分]。 */
//    private $workStartEndKanriKubun;
//    /** @var string [生年月日]。 */
//    private $birthDate;
//    /** @var string [郵便番号]。 */
//    private $postNumber;
//    /** @var string [住所1]。 */
//    private $address1;
//    /** @var string [住所2]。 */
//    private $address2;
//    /** @var string [電話番号]。 */
//    private $telephoneNumber;
//    /** @var string [携帯電話番号]。 */
//    private $mobileNumber;
//    /** @var string [ﾒｰﾙｱﾄﾞﾚｽ]。 */
//    private $mailAddress;
//    // 20
//    /** @var string [入社年月日]。 */
//    private $entryDate;
//    /** @var string [退社年月日]。 */
//    private $leaveDate;
//    /** @var string [新店舗開始日]。 */
//    private $newTenpoBeginDate;
//    /** @var string [店舗CD]。 */
//    private $tenpoCode;
//    /** @var string [部署CD]。 */
//    private $bushoCode;
//    /** @var string [新店舗CD]。 */
//    private $newTenpoCode;
//    /** @var string [新部署CD]。 */
//    private $newBushoCode;
//    /** @var string [給与区分]。 */
//    private $salaryKubun;
//    /** @var string [新単価開始日]。 */
//    private $newTankaBeginDate;
//    /** @var string [日給]。 */
//    private $salaryByDay;
//    // 30
//    /** @var string [基本単価]。 */
//    private $baseTanka;
//    /** @var string [単価1]。 */
//    private $tanka1;
//    /** @var string [単価2]。 */
//    private $tanka2;
//    /** @var string [単価3]。 */
//    private $tanka3;
//    /** @var string [単価4]。 */
//    private $tanka4;
//    /** @var string [単価UP適用区分]。 */
//    private $tankaUpApplyKubun;
//    /** @var string [新日給]。 */
//    private $newSalaryByDay;
//    /** @var string [新基本単価]。 */
//    private $newBaseTanka;
//    /** @var string [新単価1]。 */
//    private $newTanka1;
//    /** @var string [新単価2]。 */
//    private $newTanka2;
//    // 40
//    /** @var string [新単価3]。 */
//    private $newTanka3;
//    /** @var string [新単価4]。 */
//    private $newTanka4;
//    /** @var string [新単価UP適用区分]。 */
//    private $newTankaUpApplyKubun;
//    /** @var string [交通費区分]。 */
//    private $trafficCostKubun;
//    /** @var string [交通費]。 */
//    private $trafficCost;
//    /** @var string [出勤区分0]。 */
//    private $workStartKubun0;
//    /** @var string [出勤時間開始0]。 */
//    private $workStartTime0From;
//    /** @var string [出勤時間終了0]。 */
//    private $workStartTime0To;
//    /** @var string [出勤区分1]。 */
//    private $workStartKubun1;
//    /** @var string [出勤時間開始1]。 */
//    private $workStartTime1From;
//    // 50
//    /** @var string [出勤時間終了1]。 */
//    private $workStartTime1To;
//    /** @var string [出勤区分2]。 */
//    private $workStartKubun2;
//    /** @var string [出勤時間開始2]。 */
//    private $workStartTime2From;
//    /** @var string [出勤時間終了2]。 */
//    private $workStartTime2To;
//    /** @var string [出勤区分3]。 */
//    private $workStartKubun3;
//    /** @var string [出勤時間開始3]。 */
//    private $workStartTime3From;
//    /** @var string [出勤時間終了3]。 */
//    private $workStartTime3To;
//    /** @var string [出勤区分4]。 */
//    private $workStartKubun4;
//    /** @var string [出勤時間開始4]。 */
//    private $workStartTime4From;
//    /** @var string [出勤時間終了4]。 */
//    private $workStartTime4To;
//    // 60
//    /** @var string [出勤区分5]。 */
//    private $workStartKubun5;
//    /** @var string [出勤時間開始5]。 */
//    private $workStartTime5From;
//    /** @var string [出勤時間終了5]。 */
//    private $workStartTime5To;
//    /** @var string [出勤区分6]。 */
//    private $workStartKubun6;
//    /** @var string [出勤時間開始6]。 */
//    private $workStartTime6From;
//    /** @var string [出勤時間終了6]。 */
//    private $workStartTime6To;
//    /** @var string [出勤区分7]。 */
//    private $workStartKubun7;
//    /** @var string [出勤時間開始7]。 */
//    private $workStartTime7From;
//    /** @var string [出勤時間終了7]。 */
//    private $workStartTime7To;
//    /** @var string [基本開始時間0]。 */
//    private $baseTime0From;
//    // 70
//    /** @var string [基本終了時間0]。 */
//    private $baseTime0To;
//    /** @var string [基本勤務時間0]。 */
//    private $baseWorkTime0;
//    /** @var string [基本開始時間1]。 */
//    private $baseTime1From;
//    /** @var string [基本終了時間1]。 */
//    private $baseTime1To;
//    /** @var string [基本勤務時間1]。 */
//    private $baseWorkTime1;
//    /** @var string [基本開始時間2]。 */
//    private $baseTime2From;
//    /** @var string [基本終了時間2]。 */
//    private $baseTime2To;
//    /** @var string [基本勤務時間2]。 */
//    private $baseWorkTime2;
//    /** @var string [基本開始時間3]。 */
//    private $baseTime3From;
//    /** @var string [基本終了時間3]。 */
//    private $baseTime3To;
//    // 80
//    /** @var string [基本勤務時間3]。 */
//    private $baseWorkTime3;
//    /** @var string [基本開始時間4]。 */
//    private $baseTime4From;
//    /** @var string [基本終了時間4]。 */
//    private $baseTime4To;
//    /** @var string [基本勤務時間4]。 */
//    private $baseWorkTime4;
//    /** @var string [基本開始時間5]。 */
//    private $baseTime5From;
//    /** @var string [基本終了時間5]。 */
//    private $baseTime5To;
//    /** @var string [基本勤務時間5]。 */
//    private $baseWorkTime5;
//    /** @var string [基本開始時間6]。 */
//    private $baseTime6From;
//    /** @var string [基本終了時間6]。 */
//    private $baseTime6To;
//    /** @var string [基本勤務時間6]。 */
//    private $baseWorkTime6;
//    // 90
//    /** @var string [基本開始時間7]。 */
//    private $baseTime7From;
//    /** @var string [基本終了時間7]。 */
//    private $baseTime7To;
//    /** @var string [基本勤務時間7]。 */
//    private $baseWorkTime7;
//    /** @var string [休憩開始時間0]。 */
//    private $restTime0From;
//    /** @var string [休憩終了時間0]。 */
//    private $restTime0To;
//    /** @var string [休憩開始時間1]。 */
//    private $restTime1From;
//    /** @var string [休憩終了時間1]。 */
//    private $restTime1To;
//    /** @var string [休憩開始時間2]。 */
//    private $restTime2From;
//    /** @var string [休憩終了時間2]。 */
//    private $restTime2To;
//    /** @var string [休憩開始時間3]。 */
//    private $restTime3From;
//    // 100
//    /** @var string [休憩終了時間3]。 */
//    private $restTime3To;
//    /** @var string [休憩開始時間4]。 */
//    private $restTime4From;
//    /** @var string [休憩終了時間4]。 */
//    private $restTime4To;
//    /** @var string [休憩開始時間5]。 */
//    private $restTime5From;
//    /** @var string [休憩終了時間5]。 */
//    private $restTime5To;
//    /** @var string [休憩開始時間6]。 */
//    private $restTime6From;
//    /** @var string [休憩終了時間6]。 */
//    private $restTime6To;
//    /** @var string [休憩開始時間7]。 */
//    private $restTime7From;
//    /** @var string [休憩終了時間7]。 */
//    private $restTime7To;
//    /** @var string [本部承認区分]。 */
//    private $honbuApprovalKubun;
//    // 110
//    /** @var string [管理区分]。 */
//    private $kanriKubun1;
//    /** @var string [月給]。 */
//    private $salaryByMonth;
//    /** @var string [新月給]。 */
//    private $newSalaryByMonth;
//    /** @var string [備考]。 */
//    private $remarks;
//    /** @var string [管理区分2]。 */
//    private $kanriKubun2;
//    /** @var string [管理区分3]。 */
//    private $kanriKubun3;
//    /** @var string [評価]。 */
//    private $valuation;
//    /** @var string [交通費上限]。 */
//    private $trafficCostLimit;
//    /** @var string [ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ]。 */
//    private $timeRecorderPassword;
//    /** @var string [研修者区分]。 */
//    private $traineeKubun;
//    // 120
//    /** @var string [研修完了日]。 */
//    private $trainEndDate;
//    /** @var string [研修期間設定区分]。 */
//    private $trainTermSettingKubun;
//    /** @var string [研修期間区分]。 */
//    private $trainTermKubun;
//    /** @var string [研修在籍期間月日区分]。 */
//    private $trainTermTaniKubun;
//    /** @var string [研修期間]。 */
//    private $trainTerm;
//    /** @var string [出勤ｼﾌﾄﾊﾟﾀｰﾝCD0]。 */
//    private $workStartShiftPatternCode0;
//    /** @var string [出勤ｼﾌﾄﾊﾟﾀｰﾝCD1]。 */
//    private $workStartShiftPatternCode1;
//    /** @var string [出勤ｼﾌﾄﾊﾟﾀｰﾝCD2]。 */
//    private $workStartShiftPatternCode2;
//    /** @var string [出勤ｼﾌﾄﾊﾟﾀｰﾝCD3]。 */
//    private $workStartShiftPatternCode3;
//    /** @var string [出勤ｼﾌﾄﾊﾟﾀｰﾝCD4]。 */
//    private $workStartShiftPatternCode4;
//    // 130
//    /** @var string [出勤ｼﾌﾄﾊﾟﾀｰﾝCD5]。 */
//    private $workStartShiftPatternCode5;
//    /** @var string [出勤ｼﾌﾄﾊﾟﾀｰﾝCD6]。 */
//    private $workStartShiftPatternCode6;
//    /** @var string [出勤ｼﾌﾄﾊﾟﾀｰﾝCD7]。 */
//    private $workStartShiftPatternCode7;
//    /** @var string [休憩開始時間0_2]。 */
//    private $restTime0_2From;
//    /** @var string [休憩終了時間0_2]。 */
//    private $restTime0_2To;
//    /** @var string [休憩開始時間0_3]。 */
//    private $restTime0_3From;
//    /** @var string [休憩終了時間0_3]。 */
//    private $restTime0_3To;
//    /** @var string [休憩開始時間1_2]。 */
//    private $restTime1_2From;
//    /** @var string [休憩終了時間1_2]。 */
//    private $restTime1_2To;
//    /** @var string [休憩開始時間1_3]。 */
//    private $restTime1_3From;
//    // 140
//    /** @var string [休憩終了時間1_3]。 */
//    private $restTime1_3To;
//    /** @var string [休憩開始時間2_2]。 */
//    private $restTime2_2From;
//    /** @var string [休憩終了時間2_2]。 */
//    private $restTime2_2To;
//    /** @var string [休憩開始時間2_3]。 */
//    private $restTime2_3From;
//    /** @var string [休憩終了時間2_3]。 */
//    private $restTime2_3To;
//    /** @var string [休憩開始時間3_2]。 */
//    private $restTime3_2From;
//    /** @var string [休憩終了時間3_2]。 */
//    private $restTime3_2To;
//    /** @var string [休憩開始時間3_3]。 */
//    private $restTime3_3From;
//    /** @var string [休憩終了時間3_3]。 */
//    private $restTime3_3To;
//    /** @var string [休憩開始時間4_2]。 */
//    private $restTime4_2From;
//    // 150
//    /** @var string [休憩終了時間4_2]。 */
//    private $restTime4_2To;
//    /** @var string [休憩開始時間4_3]。 */
//    private $restTime4_3From;
//    /** @var string [休憩終了時間4_3]。 */
//    private $restTime4_3To;
//    /** @var string [休憩開始時間5_2]。 */
//    private $restTime5_2From;
//    /** @var string [休憩終了時間5_2]。 */
//    private $restTime5_2To;
//    /** @var string [休憩開始時間5_3]。 */
//    private $restTime5_3From;
//    /** @var string [休憩終了時間5_3]。 */
//    private $restTime5_3To;
//    /** @var string [休憩開始時間6_2]。 */
//    private $restTime6_2From;
//    /** @var string [休憩終了時間6_2]。 */
//    private $restTime6_2To;
//    /** @var string [休憩開始時間6_3]。 */
//    private $restTime6_3From;
//    // 160
//    /** @var string [休憩終了時間6_3]。 */
//    private $restTime6_3To;
//    /** @var string [休憩開始時間7_2]。 */
//    private $restTime7_2From;
//    /** @var string [休憩終了時間7_2]。 */
//    private $restTime7_2To;
//    /** @var string [休憩開始時間7_3]。 */
//    private $restTime7_3From;
//    /** @var string [休憩終了時間7_3]。 */
//    private $restTime7_3To;
//    /** @var string [労働時間警告管理設定CD]。 */
//    private $workTimeWarningSettingCode;
//    /** @var string [人件費警告金額_万円]。 */
//    private $personalCostWarning_10000;
//    /** @var string [パスポート有効期間開始]。 */
//    private $passportValidityFrom;
//    /** @var string [パスポート有効期間終了]。 */
//    private $passportValidityTo;
//    /** @var string [ビザ有効期間開始]。 */
//    private $visaValidityFrom;
//    // 170
//    /** @var string [ビザ有効期間終了]。 */
//    private $visaValidityTo;
//    /** @var string [在留有効期間開始]。 */
//    private $residenceValidityFrom;
//    /** @var string [在留有効期間終了]。 */
//    private $residenceValidityTo;
//    /** @var string [新交通費開始日]。 */
//    private $newTrafficCostBeginDate;
//    /** @var string [新交通費]。 */
//    private $newTrafficCost;
//    /** @var string [表示用社員CD]。 */
//    private $displayShainCode;
//
//    /** @var string [定額残業金額]。 */
//    private $fixedOvertimeMoney;
//    /** @var string [定額残業時間]。 */
//    private $fixedOvertimeTime;
//    /** @var string [手当1金額]。 */
//    private $teate1;
//    /** @var string [手当2金額]。 */
//    private $teate2;
//    /** @var string [手当3金額]。 */
//    private $teate3;
//    /** @var string [手当4金額]。 */
//    private $teate4;
//    /** @var string [手当5金額]。 */
//    private $teate5;
//    /** @var string [控除1金額]。 */
//    private $koujo1;
//    /** @var string [控除2金額]。 */
//    private $koujo2;
//    /** @var string [控除3金額]。 */
//    private $koujo3;
//    /** @var string [控除4金額]。 */
//    private $koujo4;
//    /** @var string [控除5金額]。 */
//    private $koujo5;
//    /** @var string [交通費適用区分]。 */
//    private $trafficCostAdjustKubun;
//    /** @var string [通勤距離]。 */
//    private $commutingDistance;
//    /** @var string [研修単価区分]。 */
//    private $trainingTankaKubun;
//    /** @var string [研修時給]。 */
//    private $trainingSalaryOfHour;
//    /** @var string [研修日給]。 */
//    private $trainingSalaryOfDay;
//    /** @var string [研修完了予定日]。 */
//    private $trainingPreFinishDate;
//    /** @var string [変形労働ﾊﾟﾀｰﾝCD]。 */
//    private $changeWorkPatternCode;
//    /** @var string [所定時間]。 */
//    private $fixedTime;
//    /** @var string [有休ﾊﾟﾀｰﾝCD]。 */
//    private $gainfulPatternCode;


}