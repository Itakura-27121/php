<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Item\Food\Master;

//インポート
use App\Common\Exception\AspitUnimplementedException;


/**
 * [M_企業修正]の抽出条件クラス。
 *
 * KintaiDaoの人件費計算用。
 *
 * @category Item
 * @version  Rev 18.2.14 No.17_001 勤怠大改修PJ（s-682） 新規作成 by 力久
 */
class KigyoRetouch
{
    /** 勤怠確認区分 なし  */
    const KINTAI_CHECK_KUBUN_NONE = "0";
    /** 勤怠確認区分 従業員  */
    const KINTAI_CHECK_KUBUN_EMPLOYEE = "1";
    /** 勤怠確認区分 社員/PA  */
    const KINTAI_CHECK_KUBUN_SHAIN_PA = "2";
    /** 勤怠確認区分 店舗 */
    const KINTAI_CHECK_KUBUN_TENPO = "3";

    /** @var string [企業CD]。 */
    private $kigyoCode;
    //↓当面使用しないのでコメントアウト
//    /** @var string [勤怠修正区分]。 */
//    private $kintaiRetouchKubun;
//    /** @var string [ﾒﾆｭｰ設定区分]。 */
//    private $menuSettingKubun;
//    /** @var string [仕入ﾃﾞｰﾀ作成区分]。 */
//    private $shiireDataCreateKubun;
//    /** @var string [売上初期日付]。 */
//    private $uriageInitializeDate;
//    /** @var string [店舗売上初期日付]。 */
//    private $tenpoUriageInitializeDate;
//    /** @var string [勤怠予定出力区分]。 */
//    private $kintaiScheduleOutputKubun;
//    /** @var string [使用食材設定区分]。 */
//    private $useShokuzaiSettingKubun;
//    /** @var string [備考]。 */
//    private $remarks;
//    /** @var string [POS企業CD]。 */
//    private $posKigyoCode;
//    /** @var string [終了店舗表示期間]。 */
//    private $finishTenpoDisplayTerm;
//    /** @var string [勤怠応援区分]。 */
//    private $kintaiOuenKubun;
//    /** @var string [発注分類表示順区分]。 */
//    private $hacchuBunruiDisplayKubun;
//    /** @var string [売上金額税抜計算区分]。 */
//    private $uriageMoneyExcludeTaxCalculateKubun;
//    /** @var string [入力制御区分]。 */
//    private $inputControlKubun;
//    /** @var string [入力制御日数]。 */
//    private $inputControlDayCount;
//    /** @var string [入力可能時刻]。 */
//    private $inputPossibleTime;
//    /** @var string [食の安心情報ｻｰﾋﾞｽ使用区分]。 */
//    private $safeFoodServiceUseKubun;
//    /** @var string [FDB加入区分]。 */
//    private $fdbEntryKubun;
//    /** @var string [入荷予定金額非表示区分]。 */
//    private $arriveScheduleMoneyNotDisplayKubun;
//    /** @var string [ＦＣ店舗設定]。 */
//    private $fcTenpoSetting;
//    /** @var string [単価時間適用日付使用ﾌﾗｸﾞ]。 */
//    private $tankaTimeApplyDateUseFlag;
//    /** @var string [勤怠確認区分]。 */
//    private $kintaiCheckKubun;
//    /** @var string [販促情報表示区分]。 */
//    private $salesPromotionInformationDisplayKubun;
//    /** @var string [合計ｼﾌﾄ人数表示区分]。 */
//    private $sumShiftNumberOfPersonsDisplayKubun;
//    /** @var string [半製品レシピ管理区分]。 */
//    private $previousFoodRecipeControlKubun;
//    /** @var string [業態取扱終了設定使用区分]。 */
//    private $gyotaiHandlingFinishSettingUseKubun;
//    /** @var string [ASPIT支店CD]。 */
//    private $aspitBranchTenpoCode;
//    /** @var string [電子帳簿利用区分]。 */
//    private $denshiBookUseKubun;
//    /** @var string [電子帳簿利用帳票]。 */
//    private $denshiBookUsePDF;
//    /** @var string [電子帳簿利用開始年月]。 */
//    private $denshiBookUesStartNengetsu;
//    /** @var string [買掛残高管理]。 */
//    private $kaikakeBalanceControl;
//    /** @var string [日報事前入力データ登録区分] 。 */
//    private $dailyReportPreviousInputDataInsertKubun;

    /**
     * コンストラクタ。
     *
     * @throws AspitUnimplementedException Rev 18.2.14では定数しか使用しないため
     */
    public function __construct()
    {
        throw new AspitUnimplementedException();
    }

    /**
     * @return string
     */
    public function getKigyoCode(): string
    {
        return $this->kigyoCode;
    }

    /**
     * @param string $kigyoCode
     */
    public function setKigyoCode(string $kigyoCode): void
    {
        $this->kigyoCode = $kigyoCode;
    }

}