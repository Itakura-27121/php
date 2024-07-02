<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\Food\Master\ShainMaster;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxBushoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf611Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「従業員マスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf611/ と対応。
 *
 * @category Controller
 * @version  Rev 18.4.18  No.17_001 勤怠大改修PJ_1次（s-682） 新規作成 by 吉村み
 * @version  Rev 19.2.1   No.17_089 勤怠大改修PJ_3次（s-682） 有休対応 by 吉村み
 * @version  Rev 19.5.22  No.17_089 勤怠大改修PJ_3次（s-682） アップロード時の登録不可対応 by 力久
 * @version  Rev 19.11.6  N#04792 従業員の新規登録ができない by 力久
 * @version  Rev 20.5.12  No.112 テストデータ作成自動化 by 松尾
 * @version  Rev 20.10.29 【保守】No.201 【新勤怠】従業員マスタの「新規登録」押下後の遷移が遅い by 松尾
 * @version  Rev 21.7.12 No.222 勤怠データ再計算における人件費処理の改修（s-1096） by 倉元
 * @version  Rev 21.10.22 No.297 【保守】勤怠締できない不具合（help-7171） by 松尾
 * @version  Rev 21.9.29  No.243 勤怠シフトアプリ by 川上
 * @version  Rev 22.3.10  No.349 【保守】有給管理機能 残日数について（help-7463） by 松尾
 * @version  Rev 23.5.9  V2A9-443 勤務設定時間単位の細分化（s-1174） by 吉田
 * @version  Rev 23.5.22  V2A9-741 従業員マスタ半角カンマチェック追加対応 (help-9385) by 吉田
 * @version  Rev 23.8.9   V2A9-276 有休管理新機能の追加（s-1106）
 * @version  Rev 23.9.10  【保守対応】V2A9-888 勤怠シフトアプリのパスワード初期化・変更時の処理追加対応（help-9243、help-9739） by 松尾
 * @version  Rev 23.10.26  V2A9-371 勤怠管理 変形労働設定の追加改修（s-1165） by 吉田
 * @version  Rev 24.1.30  V2A9-276 有休管理新機能の追加（s-1106） by 吉村
 * @version  Rev 24.3.27  V2A9-980 従業員マスタ 勤務承認設定の複写仕様変更 (s-1299) by 鶴丸
 * @version  Rev 24.7.1   V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 */
class Tmf611Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '24.3.27';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //検索条件：研修単価使用区分(※この値が登録されることはない)
    /** @var string 研修単価使用区分：使用する */
    const TRAINING_TANKA_KUBUN_USE = '2';

    //[B_勤怠実績再計算対象].[入力元区分]
    /** @var string [B_勤怠実績再計算対象].[入力元区分]：従業員マスタ画面 */
    const INPUT_MOTO_KUBUN = '10';

    //[M_従業員別応援先店舗].[単価UP設定区分]
    /** @var string [M_従業員別応援先店舗].[単価UP設定区分]：円UP */
    const TANKA_UP_KUBUN_YEN = '0';
    /** @var string [M_従業員別応援先店舗].[単価UP設定区分]：％UP */
    const TANKA_UP_KUBUN_PER = '1';

    //有休管理の処理モード
    /** @var string 有休の付与 */
    const PAID_HOLIDAY_KANRI_MODE_ADD = '1';
    /** @var string 残日数調整 */
    const PAID_HOLIDAY_KANRI_MODE_MODIFY = '2';

    //[B_日別有休消化F].[付与区分]
    /** @var string [B_日別有休消化F].[付与区分]：開始調整 */
    const ADD_KUBUN_START_MODIFY = '0';
    /** @var string [B_日別有休消化F].[付与区分]：調整 */
    const ADD_KUBUN_MODIFY = '1';
    /** @var string [B_日別有休消化F].[付与区分]：消化 */
    const ADD_KUBUN_USE = '2';
    /** @var string [B_日別有休消化F].[付与区分]：復元 */
    const ADD_KUBUN_RETURN = '3';

    //[M_有休管理ﾊﾟﾀｰﾝ設定].[企業設定区分]
    /** @var string [M_有休管理ﾊﾟﾀｰﾝ設定].[企業設定区分]：共通設定 */
    const KIGYO_SETTING_KUBUN_ALL = '1';
    /** @var string [M_有休管理ﾊﾟﾀｰﾝ設定].[企業設定区分]：企業設定(社員) */
    const KIGYO_SETTING_KUBUN_SHAIN = '2';
    /** @var string [M_有休管理ﾊﾟﾀｰﾝ設定].[企業設定区分]：企業設定(PA) */
    const KIGYO_SETTING_KUBUN_PA = '3';

    //警告メッセージ
    const WARNING_MESSAGE = '従業員区分・給与区分を変更する場合は、勤怠入力で対象従業員の強制更新を実施して人件費の再計算を行ってください。';

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //対応不可端末
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        $this->AspitAuth->disableAuthorizeValidator();
        $this->setIsPopup();
    }

    /**
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event): ?Response
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::KINTAI);

        return parent::beforeFilter($event);
    }

    /**
     * 保持しているプログラムIDの返却。
     * ※画面としては「従業員マスタ」内の1画面となるためtmf610を返す形へオーバーライド
     *
     * @return string 「従業員マスタ」のプログラムID
     * @see AspitItem
     */
    public function getProgramId(): string
    {
        return 'tmf610';
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf611/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「従業員マスタ」画面初期表示');
        $this->logger->debug('Tmf611Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13053, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
            'now'       => date_create_immutable()->format(DateTimeUtility::DATE),
        ];
        $searchFormData['lastYear'] = date_create_immutable($searchFormData['now'])->modify('-1 year')->format('Y');
        $searchFormData['thisYear'] = date_create_immutable($searchFormData['now'])->format('Y');
        $searchFormData['nextYear'] = date_create_immutable($searchFormData['now'])->modify('+1 year')->format('Y');

        //・必須マスタ存在チェック
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
        if ($this->getFCMode() === FcMode::FC_SEE) {
            //企業リストの存在チェック
            $selectboxKigyoDao = new SelectboxKigyoDao($this);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
        }
        //店舗リストの存在チェック
        $selectboxTenpoDao = new SelectboxTenpoDao($this);
        if (!$selectboxTenpoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
            return;
        }
        //部署リストの存在チェック
        $selectboxBushoDao = new SelectboxBushoDao($this);
        if (!$selectboxBushoDao->selectExistList($criteria)) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '部署'));
            return;
        }
        //[M_勤怠基本]の存在チェック
        $dao = new Tmf611Dao($this);
        $existKintaiMaster = $dao->selectExistKintaiMaster($this->getWorkComCode());
        if (!$existKintaiMaster) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
            return;
        }
        //TMF610からの引継値を取得する
        $searchFormData['argument_kigyoCode'] = $this->request->getData('kigyoCode');
        $searchFormData['argument_shainCode'] = $this->request->getData('shainCode');
        $searchFormData['fcMode'] = $this->request->getData('fcmode');
        if ($searchFormData['argument_kigyoCode'] === '' && $searchFormData['argument_shainCode'] === '') {
            //新規登録
            $isInsert = TRUE;
            $this->logger->operation('新規登録');
            $paidHolidayKanriFlag = false;
        } else {
            //更新
            $isInsert = FALSE;
            //アクセスログの出力
            $this->logger->access('従業員マスタ');
            $this->logger->operation('明細表示');
            $maxPaidHolidayKanriFlag = $dao->selectMaxPaidHolidayKanriFlag($searchFormData['argument_kigyoCode']);
            if ($maxPaidHolidayKanriFlag === KintaiMaster::PAID_HOLIDAY_KANRI_AUTOMATIC) {
                //MAX(有休管理設定ﾌﾗｸﾞ)が管理する(自動付与あり)の場合、店舗変更時にアラートを表示
                $paidHolidayKanriFlag = true;
            } else {
                $paidHolidayKanriFlag = false;
            }
        }
        //店舗区分取得
        $tenpoKubun = $dao->selectTenpoKubun($this->getWorkComCode(), $this->getWorkBrcCode());
        //社員データ取得
        if ($isInsert) {
            //新規登録
            $shainData = $dao->selectKintaiShinseiAndKintaiAppUseFlag($this->getWorkComCode());
            if ($searchFormData['fcMode'] === FcMode::FC_SEE) {
                $kigyoCode = $dao->selectKigyoCode();
                $shainData['企業CD'] = $kigyoCode;
            } else {
                $shainData['企業CD'] = $this->getWorkComCode();
            }
            $shainData['社員CD'] = '0';
            if ($tenpoKubun === '1') {
                $shainData['社員区分'] = ShainMaster::SHAIN_KUBUN_SHAIN;
            } else {
                $shainData['社員区分'] = ShainMaster::SHAIN_KUBUN_PART;
            }
            $shainData['ID番号'] = '0';
            $shainData['氏名'] = '';
            $shainData['ｶﾅ氏名'] = '';
            $shainData['性別'] = ShainMaster::GENDER_MAN;
            $shainData['既婚情報'] = ShainMaster::MARRIED_STATUS_UNMARRIED;
            $shainData['控除'] = ShainMaster::KOUJO_KUBUN_NOT_KOUJO;
            $shainData['応援区分'] = ShainMaster::OUEN_KUBUN_IMPOSSIBLE;
            $shainData['ｼﾌﾄ用ﾗﾝｸ'] = ShainMaster::SHIFT_RANK_A;
            $shainData['出退勤管理区分'] = ShainMaster::WORK_START_END_KANRI_KUBUN_START_END;
            $shainData['生年月日'] = '';
            $shainData['郵便番号'] = '';
            $shainData['住所1'] = '';
            $shainData['住所2'] = '';
            $shainData['電話番号'] = '';
            $shainData['携帯電話番号'] = '';
            $shainData['ﾒｰﾙｱﾄﾞﾚｽ'] = '';
            $shainData['入社年月日'] = $searchFormData['now'];
            $shainData['退社年月日'] = '';
            $shainData['新店舗開始日'] = '';
            $shainData['店舗CD'] = $this->getWorkBrcCode();
            $shainData['部署CD'] = '0';
            $shainData['新店舗CD'] = '0';
            $shainData['新部署CD'] = '0';
            $shainData['給与区分'] = ShainMaster::SALARY_KUBUN_HOUR;
            $shainData['新単価開始日'] = '';
            $shainData['日給'] = '0';
            $shainData['基本単価'] = '0';
            $shainData['単価UP適用区分'] = ShainMaster::TANKA_UP_APPLY_KUBUN_BASE;
            $shainData['新日給'] = '0';
            $shainData['新基本単価'] = '0';
            for ($i = 1; $i <= 4; $i++) {
                $shainData['単価' . $i] = '0';
                $shainData['新単価' . $i] = '0';
            }
            $shainData['新単価UP適用区分'] = ShainMaster::NEW_TANKA_UP_APPLY_KUBUN_BASE;
            $shainData['交通費区分'] = '';
            $shainData['交通費'] = '0';
            for ($i = 0; $i <= 7; $i++) {
                //出勤区分0～7/出勤時間開始0～7/出勤時間終了0～7
                $shainData['出勤区分' . $i] = ShainMaster::WORK_START_KUBUN_PUBLIC_HOLIDAY;
                $shainData['出勤時間開始' . $i] = '00:00';
                $shainData['出勤時間終了' . $i] = '00:00';
                //基本開始時間0～7/基本終了時間0～7/基本勤務時間0～7
                $shainData['基本開始時間' . $i] = '00:00';
                $shainData['基本終了時間' . $i] = '00:00';
                $shainData['基本勤務時間' . $i] = '08:00';
                //休憩開始時間0～7/休憩終了時間0～7
                $shainData['休憩開始時間' . $i] = '';
                $shainData['休憩終了時間' . $i] = '';
                //休憩開始時間0_2～7_2/休憩終了時間0_2～7_2
                $shainData['休憩開始時間' . $i . '_2'] = '';
                $shainData['休憩終了時間' . $i . '_2'] = '';
                //休憩開始時間0_3～7_3/休憩終了時間0_3～7_3
                $shainData['休憩開始時間' . $i . '_3'] = '';
                $shainData['休憩終了時間' . $i . '_3'] = '';
                //出勤ｼﾌﾄﾊﾟﾀｰﾝCD0～7
                $shainData['出勤ｼﾌﾄﾊﾟﾀｰﾝCD' . $i] = ShainMaster::WORK_START_SHIFT_PATTERN_CODE_NO_SETTING;
            }
            $shainData['本部承認区分'] = ShainMaster::APPROVAL_KUBUN_UNAPPROVED;
            $shainData['管理区分'] = '0';
            $shainData['管理区分2'] = '0';
            $shainData['管理区分3'] = '0';
            $shainData['月給'] = '0';
            $shainData['新月給'] = '0';
            $shainData['備考'] = '';
            $shainData['評価'] = '';
            $shainData['交通費上限'] = '0';
            $shainData['研修者区分'] = ShainMaster::TRAINEE_KUBUN_NOT_TRAINEE;
            $shainData['研修完了日'] = '';
            $shainData['研修期間設定区分'] = ShainMaster::TRAINING_PERIOD_KUBUN_MASTER;
            $shainData['研修期間区分'] = ShainMaster::TRAINING_TERM_KUBUN_ENTRY_TERM;
            $shainData['研修在籍期間月日区分'] = ShainMaster::TRAINING_ENTRY_TERM_KUBUN_MONTH;
            $shainData['研修期間'] = '';
            $shainData['労働時間警告管理設定CD'] = '-1';
            $shainData['人件費警告金額_万円'] = '0';
            $shainData['パスポート有効期間開始'] = '';
            $shainData['パスポート有効期間終了'] = '';
            $shainData['ビザ有効期間開始'] = '';
            $shainData['ビザ有効期間終了'] = '';
            $shainData['在留有効期間開始'] = '';
            $shainData['在留有効期間終了'] = '';
            $shainData['新交通費開始日'] = '';
            $shainData['新交通費'] = '0';
            $shainData['ﾀｲﾑﾚｺｰﾀﾞｰﾊﾟｽﾜｰﾄﾞ'] = '未設定';
            $shainData['勤怠承認設定'] = 0;
            $shainData['ｱﾌﾟﾘﾊﾟｽﾜｰﾄﾞ'] = false;
            $shainData['表示用社員CD'] = '';
            for ($i = 1; $i <= 5; $i++) {
                $shainData['手当' . $i . '金額'] = '0';
                $shainData['控除' . $i . '金額'] = '0';
            }
            $shainData['通勤距離'] = '0';
            $shainData['定額残業金額'] = '0';
            $shainData['定額残業時間'] = '0:00';
            $shainData['交通費適用区分'] = ShainMaster::TRAFFIC_COST_APPLY_KUBUN_NORMAL;
            $shainData['研修単価区分'] = ShainMaster::TRAINING_TANKA_KUBUN_NOT_USE;
            $shainData['研修時給'] = '0';
            $shainData['研修日給'] = '0';
            $shainData['変形労働ﾊﾟﾀｰﾝCD'] = '';
            $shainData['所定時間'] = '08:00';
            $shainData['変動単価対象外金額'] = '0';
            $shainData['hid新店舗CD'] = '0';
            $shainData['閉店店舗名称'] = '';
            $shainData['新閉店店舗名称'] = '';
            $shainData['MAX年月日_勤怠実績'] = '0000/00/00';
            $shainData['MAX年月日_勤怠実績_NEXT'] = '0000/00/00';
            $shainData['有休ﾊﾟﾀｰﾝCD'] = '0';
        } else {
            //更新
            $shainData = $dao->selectShainData($searchFormData['argument_kigyoCode'], $searchFormData['argument_shainCode']);
            try {
                //[B_勤怠実績F].MAX(年月日)の取得処理
                $shainData['MAX年月日_勤怠実績'] = $dao->selectKintaiResultMaxDate($shainData['企業CD'], $shainData['社員CD']);
                $shainData['MAX年月日_勤怠実績_NEXT'] = date_create_immutable($shainData['MAX年月日_勤怠実績'])->modify('+1 day')->format(DateTimeUtility::DATE);
            } catch (AspitNoRecordException $e) {
                //[B_勤怠実績F]のレコードが無いため、初期値をセット
                $shainData['MAX年月日_勤怠実績'] = '0000/00/00';
                $shainData['MAX年月日_勤怠実績_NEXT'] = '0000/00/00';
            }
            $shainData['定額残業時間'] = DateTimeUtility::convertHourValueToHHMM($shainData['定額残業時間']);
            $shainData['所定時間'] = substr('00000' . DateTimeUtility::convertHourValueToHHMM($shainData['所定時間']), -5);
            for ($i = 0; $i <= 7; $i++) {
                //基本勤務時間0～7
                $shainData['基本勤務時間' . $i] = substr('00000' . DateTimeUtility::convertHourValueToHHMM($shainData['基本勤務時間' . $i]), -5);
            }
            $shainData['交通費上限'] = (int)$shainData['交通費上限'];
            $shainData['部署CD'] = substr('00000000' . $shainData['企業CD'], -8) . substr('0000' . $shainData['部署CD'], -4);
            if ($shainData['新部署CD'] !== '0') {
                $shainData['新部署CD'] = substr('00000000' . $shainData['企業CD'], -8) . substr('0000' . $shainData['新部署CD'], -4);
            }
            $shainData['管理区分'] = substr('00000000' . $shainData['企業CD'], -8) . substr('00' . $shainData['管理区分'], -2);
            $shainData['管理区分2'] = substr('00000000' . $shainData['企業CD'], -8) . substr('00' . $shainData['管理区分2'], -2);
            $shainData['管理区分3'] = substr('00000000' . $shainData['企業CD'], -8) . substr('00' . $shainData['管理区分3'], -2);
            try {
                //所属店舗が閉店店舗かチェックする
                $existCloseTenpo = $dao->selectExistCloseTenpo($shainData['企業CD'], $shainData['店舗CD'], $this->getBaseDate());
                if (!$existCloseTenpo) {
                    //閉店店舗の場合、店舗名称を取得する
                    $shainData['閉店店舗名称'] = $dao->selectTenpoName($shainData['企業CD'], $shainData['店舗CD']);
                } else {
                    $shainData['閉店店舗名称'] = '';
                }
            } catch (AspitNoRecordException $e) {
                $shainData['閉店店舗名称'] = '';
            }
            try {
                if ($shainData['新店舗CD'] !== '0') {
                    $shainData['hid新店舗CD'] = substr('00000000' . $shainData['企業CD'], -8) . substr('0000' . $shainData['新店舗CD'], -4);
                    $existCloseNewTenpo = $dao->selectExistCloseTenpo($shainData['企業CD'], $shainData['新店舗CD'], $this->getBaseDate());
                    if (!$existCloseNewTenpo) {
                        //閉店店舗の場合、店舗名称を取得する
                        $shainData['新閉店店舗名称'] = $dao->selectTenpoName($shainData['企業CD'], $shainData['新店舗CD']);
                    } else {
                        $shainData['新閉店店舗名称'] = '';
                    }
                } else {
                    $shainData['新閉店店舗名称'] = '';
                    $shainData['hid新店舗CD'] = '0';
                }
            } catch (AspitNoRecordException $e) {
                $shainData['新閉店店舗名称'] = '';
            }
            //通勤距離
            $shainData['通勤距離'] = (float)$shainData['通勤距離'];
            //「M_勤怠申請承認設定].「店舗承認フラグ」取得
            if ($shainData['勤怠申請使用フラグ'] === '1') {
                $shainData['勤怠承認設定'] = $dao->selectKintaiShinseiApproval($shainData['企業CD'], $shainData['社員CD']);
            }
            //「M_APPパスワード」存在チェック
            if ($shainData['勤怠シフトアプリ使用フラグ'] === '1') {
                $shainData['ｱﾌﾟﾘﾊﾟｽﾜｰﾄﾞ'] = $dao->selectExistAppPassword($shainData['企業CD'], $shainData['社員CD']);
            }
        }
        //店舗区分
        $shainData['店舗区分'] = $tenpoKubun;
        //社員区分名
        if ($shainData['店舗区分'] === '1') {
            $shainData['従業員区分リスト'][ShainMaster::SHAIN_KUBUN_SHAIN] = '社員';
        }
        $shainData['従業員区分リスト'][ShainMaster::SHAIN_KUBUN_PART] = 'パート';
        $shainData['従業員区分リスト'][ShainMaster::SHAIN_KUBUN_ARBEIT] = 'アルバイト';
        $shainData['社員区分名'] = $shainData['従業員区分リスト'][$shainData['社員区分']];
        //研修期間区分名
        $trainingPeriodKubunName[ShainMaster::TRAINING_TERM_KUBUN_ENTRY_TERM] = '在籍期間';
        $trainingPeriodKubunName[ShainMaster::TRAINING_TERM_KUBUN_WORK_DAY] = '勤務日数';
        $trainingPeriodKubunName[ShainMaster::TRAINING_TERM_KUBUN_WORK_TIME] = '勤務時間';
        $shainData['研修期間区分名'] = $trainingPeriodKubunName[$shainData['研修期間区分']];
        //研修単価区分名
        $trainingTankaKubunName[ShainMaster::TRAINING_TANKA_KUBUN_NOT_USE] = '使用しない';
        $trainingTankaKubunName[ShainMaster::TRAINING_TANKA_KUBUN_SALARY_OF_HOUR] = '使用する（時給）';
        $trainingTankaKubunName[ShainMaster::TRAINING_TANKA_KUBUN_SALARY_OF_DAY] = '使用する（日給）';
        $shainData['研修単価区分名'] = $trainingTankaKubunName[$shainData['研修単価区分']];
        //研修単価区分（1：使用しない、2：時給、3：日給）
        if ($shainData['研修単価区分'] === ShainMaster::TRAINING_TANKA_KUBUN_NOT_USE) {
            //使用しない
            $shainData['研修単価使用区分'] = ShainMaster::TRAINING_TANKA_KUBUN_NOT_USE;
            $shainData['研修単価'] = ShainMaster::TRAINING_TANKA_KUBUN_SALARY_OF_HOUR;
        } else {
            //使用する
            $shainData['研修単価使用区分'] = self::TRAINING_TANKA_KUBUN_USE;
            //研修単価区分を使用する場合、2:時給  or 3:日給をセット
            $shainData['研修単価'] = $shainData['研修単価区分'];
        }
        //企業名
        if ($searchFormData['fcMode'] === FcMode::FC_SEE) {
            $kigyoName = $dao->selectKigyoName($shainData['企業CD']);
            $shainData['企業略称'] = $kigyoName;
        }
        //店舗CD
        $shainData['hid店舗CD'] = substr('00000000' . $shainData['企業CD'], -8) . substr('0000' . $shainData['店舗CD'], -4);
        //閉店店舗CD
        $shainData['閉店店舗CD'] = $shainData['hid店舗CD'];
        $shainData['新閉店店舗CD'] = $shainData['hid新店舗CD'];
        //[TMP_店舗別勤怠基本]のリスト取得
        $KintaiMasterDao = new KintaiMasterDao($this);
        $tenpoList = ['0' => '0', '1' => $shainData['店舗CD']];
        $KintaiMasterDao->selectTmpKintaiMaster($shainData['企業CD'], $tenpoList);
        //M_勤怠基本取得(一意な社員の研修情報)
        $kintaiBaseMasterData = $dao->selectKintaiBaseMasterData($shainData['企業CD'], $shainData['店舗CD'], $shainData['社員区分']);
        //TODO: シフト実装まで
        //[M_勤怠基本].[ｼﾌﾄ使用区分]を取得する
        $kintaiBaseMasterData['ｼﾌﾄ使用区分'] = $dao->selectShiftUseKubun();
        for ($i = 1; $i <= 5; $i++) {
            //手当名称
            if ($kintaiBaseMasterData['手当' . $i . '名称'] === '') {
                $shainData['手当' . $i] = '手当' . mb_convert_kana((string)$i, "A", "utf-8");
            } else {
                //M_勤怠基本.手当1～5名称
                $shainData['手当' . $i] = $kintaiBaseMasterData['手当' . $i . '名称'];
            }
            //控除名称
            if ($kintaiBaseMasterData['控除' . $i . '名称'] === '') {
                $shainData['控除' . $i] = '控除' . mb_convert_kana((string)$i, "A", "utf-8");
            } else {
                //M_勤怠基本.控除1～5名称
                $shainData['控除' . $i] = $kintaiBaseMasterData['控除' . $i . '名称'];
            }
        }
        if ($this->getAspitSession()->workUserType() === UserType::TENPO && $kintaiBaseMasterData['個人情報入力区分'] === '2') {
            //店舗ログオン時 かつ [M_勤怠基本].[個人情報入力区分] = 2（本部のみ可）の場合、個人情報は非表示
            $kintaiBaseMasterData['個人情報入力フラグ'] = FALSE;
        } else {
            $kintaiBaseMasterData['個人情報入力フラグ'] = TRUE;
        }
        if ($kintaiBaseMasterData['社員研修期間'] !== '0' || $kintaiBaseMasterData['ﾊﾟｰﾄ研修期間'] !== '0' || $kintaiBaseMasterData['ｱﾙﾊﾞｲﾄ研修期間'] !== '0') {
            $kintaiBaseMasterData['研修者存在フラグ'] = '1';
        } else {
            $kintaiBaseMasterData['研修者存在フラグ'] = '0';
        }
        if ($kintaiBaseMasterData['時間外区分'] === KintaiMaster::OVERTIME_KUBUN_FIXED_OVERTIME) {
            //時間外区分：定額残業から計算の場合
            $kintaiBaseMasterData['定額残業フラグ'] = TRUE;
        } else {
            $kintaiBaseMasterData['定額残業フラグ'] = FALSE;
        }
        if ($isInsert) {
            $kigyoChangePatternList['-1'] = '';
            //研修者区分
            //M_勤怠基本の従業員区分に沿った「研修期間」に設定値がある場合は、「研修者である」を初期値とする
            switch ($shainData['社員区分']) {
                case ShainMaster::SHAIN_KUBUN_SHAIN:
                    //従業員区分：社員
                    if ($kintaiBaseMasterData['社員研修期間'] !== NULL && $kintaiBaseMasterData['社員研修期間'] !== '0') {
                        $shainData['研修者区分'] = ShainMaster::TRAINEE_KUBUN_TRAINEE;
                    }
                    break;
                case ShainMaster::SHAIN_KUBUN_PART:
                    //従業員区分：パート
                    if ($kintaiBaseMasterData['ﾊﾟｰﾄ研修期間'] !== NULL && $kintaiBaseMasterData['ﾊﾟｰﾄ研修期間'] !== '0') {
                        $shainData['研修者区分'] = ShainMaster::TRAINEE_KUBUN_TRAINEE;
                    }
                    break;
                case ShainMaster::SHAIN_KUBUN_ARBEIT:
                    //従業員区分：アルバイト
                    if ($kintaiBaseMasterData['ｱﾙﾊﾞｲﾄ研修期間'] !== NULL && $kintaiBaseMasterData['ｱﾙﾊﾞｲﾄ研修期間'] !== '0') {
                        $shainData['研修者区分'] = ShainMaster::TRAINEE_KUBUN_TRAINEE;
                    }
                    break;
            }
        } else {
            //労働時間警告管理設定データ取得
            $kigyoChangePatternData = $dao->selectKigyoChangePatternData($shainData['企業CD'], $shainData['店舗CD']);
            $kigyoChangePatternList = [];
            foreach ($kigyoChangePatternData as $data) {
                $kigyoChangePatternList += [
                    $data['変形詳細ﾊﾟﾀｰﾝCD'] => $data['変形詳細ﾊﾟﾀｰﾝ名称'],
                ];
            }
        }
        try {
            //[B_勤怠実績締F]を取得する
            $kintaiShimeResult = $dao->selectKintaiShimeResult($shainData['企業CD'], $shainData['店舗CD']);
            if ($shainData['社員区分'] === ShainMaster::SHAIN_KUBUN_SHAIN) {
                $shimeStartYMD = $kintaiShimeResult['締年月度開始日'];
            } else {
                $shimeStartYMD = $kintaiShimeResult['締年月度開始日PA'];
            }
        } catch (AspitNoRecordException $e) {
            $shimeStartYMD = '';
        }
        //[M_企業].[年度ﾌﾗｸﾞ]を取得する
        $nendoFlag = $dao->selectKigyoNendoFlag($shainData['企業CD']);
        $kintaiBaseMasterData['人件費累計開始日'] = substr('00' . $kintaiBaseMasterData['人件費累計開始日'], -2);
        //所定時間設定を取得する
        $fixedTime_lastYear = $dao->getFixedTimeFixedDayCountAdditionShain($shainData['企業CD'], $shainData['社員CD'], $searchFormData['lastYear'], $shainData['新店舗開始日'], $kintaiBaseMasterData['人件費累計開始日'], $nendoFlag, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ'], true);
        $fixedTime_thisYear = $dao->getFixedTimeFixedDayCountAdditionShain($shainData['企業CD'], $shainData['社員CD'], $searchFormData['thisYear'], $shainData['新店舗開始日'], $kintaiBaseMasterData['人件費累計開始日'], $nendoFlag, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ'], true);
        $fixedTime_nextYear = $dao->getFixedTimeFixedDayCountAdditionShain($shainData['企業CD'], $shainData['社員CD'], $searchFormData['nextYear'], $shainData['新店舗開始日'], $kintaiBaseMasterData['人件費累計開始日'], $nendoFlag, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ'], true);
        //所定時間設定を再取得するか判断
        if ($fixedTime_lastYear[0]['従業員設定取得ﾌﾗｸﾞ'] === '1') {
            //所定時間設定を再取得しない
            $searchFormData['fixedTimeSelect_lastYear'] = '';
        } else {
            //所定時間設定を再取得する
            $searchFormData['fixedTimeSelect_lastYear'] = $searchFormData['lastYear'];
        }
        if ($fixedTime_thisYear[0]['従業員設定取得ﾌﾗｸﾞ'] === '1') {
            //所定時間設定を再取得しない
            $searchFormData['fixedTimeSelect_thisYear'] = '';
        } else {
            //所定時間設定を再取得する
            $searchFormData['fixedTimeSelect_thisYear'] = $searchFormData['thisYear'];
        }
        if ($fixedTime_nextYear[0]['従業員設定取得ﾌﾗｸﾞ'] === '1') {
            //所定時間設定を再取得しない
            $searchFormData['fixedTimeSelect_nextYear'] = '';
        } else {
            //所定時間設定を再取得する
            $searchFormData['fixedTimeSelect_nextYear'] = $searchFormData['nextYear'];
        }
        //締済みの場合、非活性
        foreach ($fixedTime_lastYear as &$lastYearData) {
            if ($shimeStartYMD === '') {
                $lastYearData['非活性判定クラス名'] = '';
            } else {
                if ($lastYearData['開始年月日'] <= $shimeStartYMD) {
                    $lastYearData['非活性判定クラス名'] = 'disabled-true';
                } else {
                    $lastYearData['非活性判定クラス名'] = '';
                }
            }
        }
        foreach ($fixedTime_thisYear as &$thisYearData) {
            if ($shimeStartYMD === '') {
                $thisYearData['非活性判定クラス名'] = '';
            } else {
                if ($thisYearData['開始年月日'] <= $shimeStartYMD) {
                    $thisYearData['非活性判定クラス名'] = 'disabled-true';
                } else {
                    $thisYearData['非活性判定クラス名'] = '';
                }
            }
        }
        foreach ($fixedTime_nextYear as &$nextYearData) {
            if ($shimeStartYMD === '') {
                $nextYearData['非活性判定クラス名'] = '';
            } else {
                if ($nextYearData['開始年月日'] <= $shimeStartYMD) {
                    $nextYearData['非活性判定クラス名'] = 'disabled-true';
                } else {
                    $nextYearData['非活性判定クラス名'] = '';
                }
            }
        }
        //時間リスト作成
        foreach (range(0, 23) as $i) {
            $value = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            $hourList[$value] = $value;
        }
        //分リスト作成（15分刻み）
        foreach (range(0, 45, 15) as $i) {
            $value = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            $minuteList[$value] = $value;
        }
        //分リスト作成（５分刻み）
        foreach (range(0, 55, 5) as $i) {
            $value = str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            $minuteFiveList[$value] = $value;
        }
        //変形労働ﾊﾟﾀｰﾝリストを取得
        $changeWorkPatternList = $dao->selectChangeWorkPatternList($shainData['企業CD']);
        $changeWorkPatternList = ['0' => ''] + $changeWorkPatternList;

        if (!$isInsert) {
            //データ取得成功時アクセスログの出力
            $this->logger->accessSuccess('従業員マスタ');
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tmf611', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tmf611', 'loadView03');
        $this->addJsUrlParameter('URL_INSERT', 'tmf611', 'insert');
        $this->addJsUrlParameter('URL_UPDATE', 'tmf611', 'update');
        $this->addJsUrlParameter('URL_LOAD_VIEW04', 'tmf611', 'loadView04');
        $this->addJsUrlParameter('URL_LOAD_VIEW05', 'tmf611', 'loadView05');
        $this->addJsUrlParameter('URL_LOAD_VIEW06', 'tmf611', 'loadView06');
        $this->addJsUrlParameter('URL_LOAD_VIEW07', 'tmf611', 'loadView07');
        $this->addJsUrlParameter('URL_LOAD_LAYER_PAID_HOLIDAY_KANRI', 'tmf611', 'loadLayerPaidHolidayKanri');
        $this->addJsUrlParameter('URL_LOAD_LAYER_PAID_HOLIDAY_HISTORY', 'tmf611', 'loadLayerPaidHolidayHistory');
        $this->addJsUrlParameter('URL_DELETE_PAID_HOLIDAY_DATA', 'tmf611', 'deletePaidHolidayData');
        $this->addJsUrlParameter('URL_UPDATE_PAID_HOLIDAY_DATA', 'tmf611', 'updatePaidHolidayData');
        $this->addJsStringParameter('WARNING_MESSAGE', self::WARNING_MESSAGE);
        $this->addJsStringParameter('PAID_HOLIDAY_KANRI_MODE_ADD', self::PAID_HOLIDAY_KANRI_MODE_ADD);
        $this->addJsStringParameter('PAID_HOLIDAY_KANRI_MODE_MODIFY', self::PAID_HOLIDAY_KANRI_MODE_MODIFY);
        $this->addJsStringParameter('PAID_HOLIDAY_KANRI_UNUSED', KintaiMaster::PAID_HOLIDAY_KANRI_UNUSED);
        $this->addJsBoolParameter('PAID_HOLIDAY_KANRI_FLAG', $paidHolidayKanriFlag);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'fixedTime_lastYear', 'fixedTime_thisYear', 'fixedTime_nextYear', 'isInsert', 'hourList', 'minuteList', 'minuteFiveList', 'shainData', 'kintaiBaseMasterData', 'kigyoChangePatternList', 'changeWorkPatternList'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf611/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tmf611Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $dao = new Tmf611Dao($this);
        if ($meisaiFormData['initializeFlag'] === '1') {
            //初回検索の場合、地区・業態セレクトを初期化
            $meisaiFormData['chiku'] = ['0' => '0'];
            $meisaiFormData['gyotai'] = ['0' => '0'];
        }
        //企業CDを取得する
        if ($meisaiFormData['shoriMode'] === 'insert') {
            //新規登録
            if ($meisaiFormData['fcMode'] === FcMode::FC_SEE) {
                //ジー
                if (array_key_exists('kigyo', $meisaiFormData)) {
                    $meisaiFormData['argument_kigyoCode'] = $meisaiFormData['kigyo'];
                } else {
                    $meisaiFormData['argument_kigyoCode'] = $meisaiFormData['hidKigyoCode'];
                }
            } else {
                //本部
                $meisaiFormData['argument_kigyoCode'] = $this->getWorkComCode();
            }
        }
        //店舗CDを取得する
        if (!array_key_exists('tenpo', $meisaiFormData)) {
            $meisaiFormData['tenpo'] = $meisaiFormData['hidTenpo'];
        }
        if (!array_key_exists('newTenpo', $meisaiFormData)) {
            $meisaiFormData['newTenpo'] = $meisaiFormData['hidNewTenpo'];
        }
        try {
            //[TMP_店舗別勤怠基本]のリスト取得
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun()];
            $selectboxTenpoDao = new SelectboxTenpoDao($this);
            $list = $selectboxTenpoDao->selectList($criteria);
            $tenpoList = [];
            foreach ($list as $tenpo) {
                $tenpoList[] = $tenpo['code'];
            }
            $KintaiMasterDao = new KintaiMasterDao($this);
            $KintaiMasterDao->selectTmpKintaiMaster($meisaiFormData['argument_kigyoCode'], $tenpoList);
            //店舗マスタデータ取得処理
            $this->logger->debug('Tmf611Controller->loadView02：店舗マスタデータ取得処理');
            $meisaiFormData['baseDate'] = $this->getBaseDate();
            $tenpoDataList = $dao->selectTenpoDataList($meisaiFormData);
            //応援店舗データ取得
            $ouenTenpoDataList = [];
            if ($meisaiFormData['argument_kigyoCode'] !== '' && $meisaiFormData['argument_shainCode'] !== '') {
                $ouenTenpoDataList = $dao->selectOuenTenpoDataList($meisaiFormData['argument_kigyoCode'], $meisaiFormData['argument_shainCode']);
            }
            //応援店舗データが０件の場合のみ、全店舗応援にチェックを入れる
            if (!$ouenTenpoDataList) {
                $isAllTenpoOuen = TRUE;
            } else {
                $isAllTenpoOuen = FALSE;
            }
            foreach ($tenpoDataList as &$tenpoData) {
                //新規で応援先設定する場合
                $tenpoData['応援可否'] = FALSE;
                $tenpoData['応援交通費'] = '0';
                $tenpoData['単価UP設定'] = '0';
                $tenpoData['単価UP設定区分'] = '1';
                foreach ($ouenTenpoDataList as $ouenTenpoData) {
                    if ($tenpoData['店舗CD'] === $ouenTenpoData['応援先店舗CD']) {
                        //既存で応援先設定がある場合
                        $tenpoData['応援可否'] = TRUE;
                        $tenpoData['応援交通費'] = (int)$ouenTenpoData['応援交通費'];
                        $tenpoData['交通費支払元'] = $ouenTenpoData['交通費支払元'];
                        $tenpoData['単価UP設定'] = ($ouenTenpoData['単価UP設定区分'] === self::TANKA_UP_KUBUN_PER) ? (int)(bcmul($ouenTenpoData['単価UP設定'], '100')) : (int)$ouenTenpoData['単価UP設定'];
                        $tenpoData['単価UP設定区分'] = $ouenTenpoData['単価UP設定区分'];
                    }
                }
            }
            if (!$tenpoDataList) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $tenpoDataList = [];
            $isAllTenpoOuen = FALSE;
        }

        //View変数の初期化
        $this->set(compact('tenpoDataList', 'resultCode', 'meisaiFormData', 'isAllTenpoOuen'));
    }

    /**
     * 最終番号検索レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf611/loadView03 で呼ばれる。
     * @throws AspitDatabaseException
     */
    public function loadView03()
    {
        $this->logger->operation('最終番号検索レイヤ表示');
        $this->logger->debug('Tmf611Controller->loadView03：最終番号検索レイヤ表示処理');
        $requestData = $this->request->getData();
        $dao = new Tmf611Dao($this);
        $tenpo = [];
        $finalEmployeeCodeData_tenpo = [];

        //最終番号データ取得
        $finalEmployeeCodeDataList = $dao->selectFinalEmployeeCodeDataList($this->getWorkComCode(), $this->getWorkBrcCode(), $requestData['fcMode'], $this->getBaseDate());
        $kigyo = '';
        $i = 0;
        $finalEmployeeCodeData_kigyo = [];
        foreach ($finalEmployeeCodeDataList as $finalEmployeeCodeData) {
            if ($kigyo !== $finalEmployeeCodeData['企業CD']) {
                $i = 0;
            }
            $kigyo = $finalEmployeeCodeData['企業CD'];
            //企業ごとの最終番号データリスト
            $finalEmployeeCodeData_kigyo[$finalEmployeeCodeData['企業CD']][$i]['企業CD'] = $finalEmployeeCodeData['企業CD'];
            $finalEmployeeCodeData_kigyo[$finalEmployeeCodeData['企業CD']][$i]['企業略称'] = $finalEmployeeCodeData['企業略称'];
            $finalEmployeeCodeData_kigyo[$finalEmployeeCodeData['企業CD']][$i]['店舗CD'] = $finalEmployeeCodeData['店舗CD'];
            $finalEmployeeCodeData_kigyo[$finalEmployeeCodeData['企業CD']][$i]['店舗名称'] = $finalEmployeeCodeData['店舗名称'];
            $finalEmployeeCodeData_kigyo[$finalEmployeeCodeData['企業CD']][$i]['企業社員最終番号'] = $finalEmployeeCodeData['企業社員最終番号'];
            $finalEmployeeCodeData_kigyo[$finalEmployeeCodeData['企業CD']][$i]['企業PA最終番号'] = $finalEmployeeCodeData['企業PA最終番号'];
            $finalEmployeeCodeData_kigyo[$finalEmployeeCodeData['企業CD']][$i]['店舗社員最終番号'] = $finalEmployeeCodeData['店舗社員最終番号'];
            $finalEmployeeCodeData_kigyo[$finalEmployeeCodeData['企業CD']][$i]['店舗PA最終番号'] = $finalEmployeeCodeData['店舗PA最終番号'];
            //最終番号検索レイヤの店舗リスト
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                $tenpo[$finalEmployeeCodeData['企業CD']][0] = $finalEmployeeCodeData['店舗名称'];
            } else {
                $tenpo[$finalEmployeeCodeData['企業CD']][$finalEmployeeCodeData['企業CD'] . '_' . $finalEmployeeCodeData['店舗CD']] = $finalEmployeeCodeData['店舗名称'];
            }
            //店舗ごとの最終番号データリスト
            $finalEmployeeCodeData_tenpo[$finalEmployeeCodeData['企業CD']][$finalEmployeeCodeData['企業CD'] . '_' . $finalEmployeeCodeData['店舗CD']] = $finalEmployeeCodeData['店舗社員最終番号'] . ',' . $finalEmployeeCodeData['店舗PA最終番号'];
            $i = $i + 1;
        }
        //レイヤの高さを指定するためのクラス名を取得する
        if ($requestData['fcMode'] === FcMode::FC_SEE) {
            if (count($finalEmployeeCodeData_kigyo) === 1) {
                //FCジー(単一)
                $requestData['fcMode_className'] = 'fc-see-single';
            } else {
                //FCジー(複数)
                $requestData['fcMode_className'] = 'fc-see-multiple';
            }
        } else {
            //通常
            $requestData['fcMode_className'] = 'normal';
        }

        //View変数の初期化
        $this->set(compact('finalEmployeeCodeData_kigyo', 'tenpo', 'finalEmployeeCodeData_tenpo', 'requestData'));
    }

    /**
     * 有休管理レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf611/loadLayerPaidHolidayKanri で呼ばれる。
     * @throws AspitDatabaseException
     */
    public function loadLayerPaidHolidayKanri()
    {
        $this->logger->operation('有休管理レイヤ表示');
        $this->logger->debug('Tmf611Controller->loadLayerPaidHolidayKanri：有休管理レイヤ表示処理');
        $requestData = $this->request->getData();
        $dao = new Tmf611Dao($this);
        //表示用社員CDを取得
        if ($requestData['employeeCode'] === '') {
            $requestData['employeeCode'] = $requestData['displayShainCode'];
        }
        //企業CDを取得
        $requestData['kigyo'] = substr($requestData['tenpo'], 0, 8);
        //店舗CDを取得
        $requestData['tenpo'] = substr($requestData['tenpo'], -4);
        try {
            //[M_社員].[有休ﾊﾟﾀｰﾝCD]を取得
            $shainData = $dao->selectShainData($requestData['argument_kigyoCode'], $requestData['argument_shainCode']);
            $paidHolidayPatternCode = $shainData['有休ﾊﾟﾀｰﾝCD'];
            $shainKubun = $shainData['社員区分'];
            //[TMP_店舗別勤怠基本].[有休管理設定ﾌﾗｸﾞ]を取得
            $kintaiBaseData = $dao->selectKintaiBaseMasterData($requestData['kigyo'], $requestData['tenpo'], $requestData['employeeKubun']);
            if ($kintaiBaseData['有休管理設定ﾌﾗｸﾞ'] === KintaiMaster::PAID_HOLIDAY_KANRI_MANUAL) {
                //有休管理設定ﾌﾗｸﾞ：管理する(自動付与なし)
                $automaticAddFlag = false;
            } else {
                //有休管理設定ﾌﾗｸﾞ：管理する(自動付与あり)
                $automaticAddFlag = true;
            }
        } catch (AspitNoRecordException $e) {
            //本来起きない
            throw new AspitDatabaseUnexpectedException();
        }
        try {
            //[B_期間別有休残F]取得処理
            $paidHolidayData = $dao->selectPaidHolidayByPeriod($requestData['argument_kigyoCode'], $requestData['argument_shainCode']);
        } catch (AspitNoRecordException $e) {
            //[B_期間別有休残F]の該当レコードがない場合（運用開始時）
            $paidHolidayData = [];
        }
        //有休パターンリストを取得
        $paidHolidayPatternList = $dao->selectPaidHolidayPatternList($requestData['argument_kigyoCode'], $requestData['tenpo'], $shainKubun);
        $paidHolidayPatternList = ['-1' => '自動付与しない'] + $paidHolidayPatternList;
        ksort($paidHolidayPatternList);
        if ($paidHolidayPatternCode === '0') {
            if (isset($paidHolidayPatternList['-2'])) {
                //企業基本設定
                $paidHolidayPatternCode = '-2';
            } else {
                //自動付与しない
                $paidHolidayPatternCode = '-1';
            }
        }
        //有休付与回数リストを取得
        $paidHolidayAddCountList = [
            '0' => '付与前',
            '1' => '初回',
            '2' => '二回目',
            '3' => '三回目',
            '4' => '四回目',
            '5' => '五回目',
            '6' => '六回目',
            '7' => '七回目以降',
        ];

        //View変数の初期化
        $this->set(compact('requestData', 'paidHolidayData', 'paidHolidayPatternCode', 'paidHolidayPatternList', 'paidHolidayAddCountList', 'automaticAddFlag'));
    }

    /**
     * 有休履歴一覧レイヤ表示処理。
     *
     * 従業員マスタ内で呼ばれる場合は、企業CD＆社員CD指定
     * 有給管理から呼ばれるときは、企業CD＆社員CD＆年度指定
     * URL:/ASPIT_BASE/food/master/tmf611/loadLayerPaidHolidayHistory で呼ばれる。
     * @throws AspitDatabaseException|AspitNoRecordException
     */
    public function loadLayerPaidHolidayHistory()
    {
        $this->logger->operation('有休履歴一覧レイヤ表示');
        $this->logger->debug('Tmf611Controller->loadLayerPaidHolidayHistory：有休履歴一覧レイヤ表示処理');
        $requestData = $this->request->getData() + ['kigyoCode' => '', 'shainCode' => '', 'nendo' => '',];
        $kigyoCode = $requestData['kigyoCode'];
        $shainCode = $requestData['shainCode'];
        $nendo = $requestData['nendo'];
        $nendoDateF = '';
        $nendoDateT = '';
        $nendoInfo = '';
        $dao = new Tmf611Dao($this);
        if ($this->notEmpty($nendo)) {
            list($nendoDateF, $nendoDateT) = $dao->selectNendoDateRange($kigyoCode, $shainCode, $nendo);
            $this->logger->debug("Tmf611Controller->loadLayerPaidHolidayHistory：年度=$nendo の開始日～終了日=[$nendoDateF ～ $nendoDateT]");
            $nendoInfo = "{$nendo}年度（$nendoDateF ～ {$nendoDateT}）";
        }
        //有休履歴（[B_期間別有休残F]）取得処理
        $paidHolidayHistoryByPeriodList = $dao->selectPaidHolidayHistoryByPeriod($kigyoCode, $shainCode, $nendoDateF, $nendoDateT);
        $paidHolidayHistoryList = [];
        if ($paidHolidayHistoryByPeriodList) {
            //昇順にする
            $paidHolidayHistoryByPeriodList = array_reverse($paidHolidayHistoryByPeriodList);
            //最古の開始日と最新の終了日を取得
            list($dateF, $dateT) = array_reduce($paidHolidayHistoryByPeriodList, function ($carry, $item) {
                if ($carry[0] > $item['開始日']) {
                    $carry[0] = $item['開始日'];
                }
                if ($carry[1] < $item['終了日']) {
                    $carry[1] = $item['終了日'];
                }
                return $carry;
            }, ['9999/99/99', '']);
            $this->logger->debug("Tmf611Controller->loadLayerPaidHolidayHistory：B_日別有休消化F取得の範囲＝[$dateF ～ $dateT]");
            //有休履歴（[B_日別有休消化F]）取得処理
            $paidHolidayHistoryByDayList = $dao->selectPaidHolidayHistoryByDay($kigyoCode, $shainCode, $dateF, $dateT);
            $count = -1;
            foreach ($paidHolidayHistoryByPeriodList as $paidHolidayHistoryByPeriodData) {
                $temp = [];
                $temp['ステータス'] = $paidHolidayHistoryByPeriodData['ステータス'];
                $temp['年月日'] = $paidHolidayHistoryByPeriodData['開始日'];
                $temp['付与'] = $paidHolidayHistoryByPeriodData['今期付与日数'];
                $temp['失効'] = $paidHolidayHistoryByPeriodData['失効'];
                $temp['消化'] = '';
                $temp['今期残'] = $paidHolidayHistoryByPeriodData['今期付与日数'];
                $temp['前期残'] = $paidHolidayHistoryByPeriodData['今期繰越日数'];
                $temp['処理日時'] = $paidHolidayHistoryByPeriodData['更新日付'];
                $count += 1;
                $paidHolidayHistoryList[] = $temp;
                $useCount['前期残から引いた値'] = '0.0';
                $useCount['今期残から引いた値'] = '0.0';
                foreach ($paidHolidayHistoryByDayList as $paidHolidayHistoryByDayData) {
                    if ($paidHolidayHistoryByPeriodData['開始日'] <= $paidHolidayHistoryByDayData['年月日'] && $paidHolidayHistoryByDayData['年月日'] <= $paidHolidayHistoryByPeriodData['終了日']) {
                        $temp = [];
                        $temp['ステータス'] = $paidHolidayHistoryByDayData['ステータス'];
                        $temp['年月日'] = $paidHolidayHistoryByDayData['年月日'];
                        $temp['付与'] = '';
                        $temp['失効'] = '';
                        $temp['消化'] = $paidHolidayHistoryByDayData['消化'];
                        $temp['処理日時'] = $paidHolidayHistoryByDayData['更新日付'];
                        $temp['前期残'] = $paidHolidayHistoryList[$count]['前期残'];
                        $temp['今期残'] = $paidHolidayHistoryList[$count]['今期残'];
                        switch ($paidHolidayHistoryByDayData['付与区分']) {
                            case self::ADD_KUBUN_START_MODIFY:
                                //付与区分：開始調整
                                if ($temp['前期残'] === '0.0') {
                                    //前期残なし
                                    $paidHolidayHistoryList[$count]['今期残'] = bcsub($temp['今期残'], $paidHolidayHistoryByDayData['消化'], 1);
                                    $useCount['前期残から引いた値'] = '0.0';
                                } else {
                                    //前期残あり
                                    if ($temp['前期残'] >= $paidHolidayHistoryByDayData['消化']) {
                                        $paidHolidayHistoryList[$count]['前期残'] = bcsub($temp['前期残'], $paidHolidayHistoryByDayData['消化'], 1);
                                        $useCount['今期残から引いた値'] = '0.0';
                                        $useCount['前期残から引いた値'] = $paidHolidayHistoryByDayData['消化'];
                                    } else {
                                        $usaDayCount = bcsub($paidHolidayHistoryByDayData['消化'], $temp['前期残'], 1);
                                        $useCount['今期残から引いた値'] = $usaDayCount;
                                        $useCount['前期残から引いた値'] = $temp['前期残'];
                                        $paidHolidayHistoryList[$count]['今期残'] = bcsub($temp['今期残'], $usaDayCount, 1);
                                        $paidHolidayHistoryList[$count]['前期残'] = '0.0';
                                    }
                                }
                                break;
                            case self::ADD_KUBUN_MODIFY:
                                //付与区分：調整
                                if ((float)$paidHolidayHistoryByDayData['消化'] < 0) {
                                    //調整で追加する場合、今期残に追加する
                                    $temp['今期残'] = bcsub($temp['今期残'], $paidHolidayHistoryByDayData['消化'], 1);
                                    $useCount['前期残から引いた値'] = '0.0';
                                } else {
                                    if ($temp['前期残'] === '0.0') {
                                        //前期残なし
                                        $temp['今期残'] = bcsub($temp['今期残'], $paidHolidayHistoryByDayData['消化'], 1);
                                        $useCount['前期残から引いた値'] = '0.0';
                                    } else {
                                        //前期残あり
                                        if ($temp['前期残'] >= $paidHolidayHistoryByDayData['消化']) {
                                            $temp['前期残'] = bcsub($temp['前期残'], $paidHolidayHistoryByDayData['消化'], 1);
                                            $useCount['今期残から引いた値'] = '0.0';
                                            $useCount['前期残から引いた値'] = $paidHolidayHistoryByDayData['消化'];
                                        } else {
                                            $usaDayCount = bcsub($paidHolidayHistoryByDayData['消化'], $temp['前期残'], 1);
                                            $useCount['今期残から引いた値'] = $usaDayCount;
                                            $useCount['前期残から引いた値'] = $temp['前期残'];
                                            $temp['今期残'] = bcsub($temp['今期残'], $usaDayCount, 1);
                                            $temp['前期残'] = '0.0';
                                        }
                                    }
                                }
                                break;
                            case self::ADD_KUBUN_USE:
                                //付与区分：消化
                                if ($temp['前期残'] === '0.0') {
                                    //前期残なし
                                    $temp['今期残'] = bcsub($temp['今期残'], $paidHolidayHistoryByDayData['消化'], 1);
                                    $useCount['今期残から引いた値'] = $paidHolidayHistoryByDayData['消化'];
                                    $useCount['前期残から引いた値'] = '0.0';
                                } else {
                                    //前期残あり
                                    if ($temp['前期残'] >= $paidHolidayHistoryByDayData['消化']) {
                                        $temp['前期残'] = bcsub($temp['前期残'], $paidHolidayHistoryByDayData['消化'], 1);
                                        $useCount['今期残から引いた値'] = '0.0';
                                        $useCount['前期残から引いた値'] = $paidHolidayHistoryByDayData['消化'];
                                    } else {
                                        $usaDayCount = bcsub($paidHolidayHistoryByDayData['消化'], $temp['前期残'], 1);
                                        $useCount['今期残から引いた値'] = $usaDayCount;
                                        $useCount['前期残から引いた値'] = $temp['前期残'];
                                        $temp['今期残'] = bcsub($temp['今期残'], $usaDayCount, 1);
                                        $temp['前期残'] = '0.0';
                                    }
                                }
                                break;
                            case self::ADD_KUBUN_RETURN:
                                //付与区分：復元
                                $temp['前期残'] = bcadd($temp['前期残'], $useCount['前期残から引いた値'], 1);
                                $temp['今期残'] = bcadd($temp['今期残'], $useCount['今期残から引いた値'], 1);
                                break;
                        }
                        if ($paidHolidayHistoryByDayData['付与区分'] !== self::ADD_KUBUN_START_MODIFY) {
                            //付与区分：開始調整の場合、履歴に表示しない
                            $count += 1;
                            $paidHolidayHistoryList[] = $temp;
                        }
                    }
                }
            }
            if ($this->notEmpty($nendo)) {
                //年月日が年度の範囲外のものを除外する
                $paidHolidayHistoryList = array_filter($paidHolidayHistoryList, function ($temp) use ($nendoDateF, $nendoDateT) {
                    return ($nendoDateF <= $temp['年月日'] && $temp['年月日'] <= $nendoDateT);
                });
            }
            //年月日の降順にする
            $paidHolidayHistoryList = array_reverse($paidHolidayHistoryList);
        }

        //View変数の初期化
        $this->set(compact('requestData', 'paidHolidayHistoryList', 'nendoInfo'));
    }

    /**
     * 有休データ削除処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tmf611/deletePaidHolidayData で呼ばれる。
     */
    public function deletePaidHolidayData()
    {
        $this->logger->operation('有休データ削除処理');
        $this->logger->debug('Tmf611Controller->deletePaidHolidayData：有休データ削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf611Dao($this);
        $deleteData = $this->request->getData();
        try {
            $this->logger->debug('Tmf611Controller->deletePaidHolidayData：有休データ削除処理');
            $this->transaction(function () use ($dao, $deleteData) {
                $dao->deletePaidHolidayData($deleteData);
            }, $dao->getConnectionNo());

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmf611Controller->deletePaidHolidayData：有休データ削除処理失敗：' . $e);
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 有休データ更新処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tmf611/updatePaidHolidayData で呼ばれる。
     */
    public function updatePaidHolidayData()
    {
        $this->logger->operation('有休データ更新処理');
        $this->logger->debug('Tmf611Controller->updatePaidHolidayData：有休データ更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf611Dao($this);
        $updateData = $this->request->getData() + [
                'paidHolidayAddDayCount'      => '0',
                'paidHolidayTransferDayCount' => '0',
                'paidHolidayHaveDayCount'     => '0',
                'paidHolidayHaveDayCountNow'  => '0',
            ];
        try {
            $this->logger->debug('Tmf611Controller->updatePaidHolidayData：有休データ更新処理');
            $this->transaction(function () use ($dao, $updateData) {
                $dao->updatePaidHolidayData($updateData);
            }, $dao->getConnectionNo());

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmf611Controller->updatePaidHolidayData：更新失敗：' . $e);
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * [店舗変更時処理] Ajaxにて勤怠基本マスタの研修情報を再取得する。
     *
     * URL:/ASPIT_BASE/food/master/tmf611/loadView04 で呼ばれる。
     */
    public function loadView04()
    {
        $this->logger->operation('勤怠基本マスタ取得（研修者情報）');
        $this->logger->debug('Tmf611Controller->getOuenTrafficCost：勤怠基本マスタ取得（研修者情報）処理');

        //変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf611Dao($this);
        $resultMessage = '';
        //企業CDを取得する
        $requestData['kigyo'] = substr($requestData['tenpo'], 0, 8);
        //店舗CDを取得する
        $requestData['tenpo'] = substr($requestData['tenpo'], -4);
        try {
            $this->logger->debug('Tmf611Controller->getOuenTrafficCost：勤怠基本マスタ取得（研修者情報）');
            //[TMP_店舗別勤怠基本]のリスト取得
            $KintaiMasterDao = new KintaiMasterDao($this);
            $KintaiMasterDao->selectTmpKintaiMaster($requestData['kigyo'], ['0' => $requestData['tenpo']]);
            $traineeData = $dao->selectKintaiBaseMasterData($requestData['kigyo'], $requestData['tenpo'], $requestData['employeeKubun']);
        } catch (AspitException $e) {
            $resultMessage = $e->getMessage();
            $traineeData = [];
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('traineeData', 'resultMessage'));
    }

    /**
     * [企業変更時処理] Ajaxにて労働時間警告管理設定の研修情報を再取得する。
     *
     * URL:/ASPIT_BASE/food/master/tmf611/loadView05 で呼ばれる。
     */
    public function loadView05()
    {
        $this->logger->operation('企業変形詳細ﾊﾟﾀｰﾝデータ取得処理');
        $this->logger->debug('Tmf611Controller->getOuenTrafficCost：企業変形詳細ﾊﾟﾀｰﾝデータ取得処理');

        //変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf611Dao($this);
        $resultMessage = '';
        //企業CDを取得する
        $requestData['kigyo'] = substr($requestData['tenpo'], -12, 8);
        //店舗CDを取得する
        $requestData['tenpo'] = substr($requestData['tenpo'], -4);
        try {
            $this->logger->debug('Tmf611Controller->getOuenTrafficCost：企業変形詳細ﾊﾟﾀｰﾝデータ取得処理');
            $kigyoChangePatternData = $dao->selectKigyoChangePatternData($requestData['kigyo'], $requestData['tenpo']);
            $kigyoChangePatternList = [];
            foreach ($kigyoChangePatternData as $data) {
                $item = [
                    'code' => $data['変形詳細ﾊﾟﾀｰﾝCD'],
                    'name' => $data['変形詳細ﾊﾟﾀｰﾝ名称'],
                ];
                $kigyoChangePatternList[] = $item;
            }
        } catch (AspitException $e) {
            $resultMessage = $e->getMessage();
            $kigyoChangePatternList = [];
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('kigyoChangePatternList', 'resultMessage'));
    }

    /**
     * 勤怠基本マスタ情報を取得する（応援可能先タブの制御用）。
     *
     * URL:/ASPIT_BASE/food/master/tmf611/loadView06 で呼ばれる。
     */
    public function loadView06()
    {
        $this->logger->operation('勤怠基本情報取得処理');
        $this->logger->debug('Tmf611Controller->getOuenTrafficCost：勤怠基本情報取得処理');

        //変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf611Dao($this);
        $resultMessage = '';
        //企業CDを取得する
        $requestData['kigyo'] = substr($requestData['tenpo'], -12, 8);
        //店舗CDを取得する
        $requestData['tenpo'] = substr($requestData['tenpo'], -4);
        try {
            $this->logger->debug('Tmf611Controller->getOuenTrafficCost：勤怠基本情報取得処理');
            //[TMP_店舗別勤怠基本]のリスト取得
            $KintaiMasterDao = new KintaiMasterDao($this);
            $KintaiMasterDao->selectTmpKintaiMaster($requestData['kigyo'], ['0' => $requestData['tenpo']]);
            //[M_勤怠基本].[交通費支払元]を取得する
            $trafficCostPaymentMoto = $dao->selectTrafficCostPaymentMoto($requestData['kigyo'], $requestData['tenpo']);
        } catch (AspitNoRecordException|AspitException $e) {
            $resultMessage = $e->getMessage();
            $trafficCostPaymentMoto = '';
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('trafficCostPaymentMoto', 'resultMessage'));
    }

    /**
     * 所定時間設定を取得する。
     *
     * URL:/ASPIT_BASE/food/master/tmf611/loadView07 で呼ばれる。
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function loadView07()
    {
        $this->logger->operation('所定時間設定取得処理');
        $this->logger->debug('Tmf611Controller->loadView07：所定時間設定取得処理');

        //変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmf611Dao($this);
        //企業CDを取得する
        $requestData['kigyo'] = substr($requestData['tenpo'], -12, 8);
        //店舗CDを取得する
        $requestData['tenpo'] = substr($requestData['tenpo'], -4);
        if ($requestData['newTenpo'] !== '0') {
            $requestData['newTenpo'] = substr($requestData['newTenpo'], -4);
        }
        if ($requestData['newTenpoStartDate_Y'] === '') {
            $requestData['newTenpoStartDate'] = '';
        } else {
            $requestData['newTenpoStartDate'] = $requestData['newTenpoStartDate_Y'] . '/' . $requestData['newTenpoStartDate_M'] . '/' . $requestData['newTenpoStartDate_D'];
        }
        //社員CDを取得する
        if ($requestData['argument_shainCode'] === '') {
            //登録の場合
            $requestData['employeeCode'] = '0';
        } else {
            //更新の場合
            $requestData['employeeCode'] = $requestData['argument_shainCode'];
        }
        //[TMP_店舗別勤怠基本]のリスト取得
        $KintaiMasterDao = new KintaiMasterDao($this);
        $KintaiMasterDao->selectTmpKintaiMaster($requestData['kigyo'], ['0' => $requestData['tenpo']]);
        //M_勤怠基本取得
        $kintaiBaseMasterData = $dao->selectKintaiBaseMasterData($requestData['kigyo'], $requestData['tenpo'], $requestData['employeeKubun']);
        $kintaiBaseMasterData['人件費累計開始日'] = substr('00' . $kintaiBaseMasterData['人件費累計開始日'], -2);
        try {
            $kintaiShimeResult = $dao->selectKintaiShimeResult($requestData['kigyo'], $requestData['tenpo']);
            if ($requestData['employeeKubun'] === ShainMaster::SHAIN_KUBUN_SHAIN) {
                $shimeStartYMS = $kintaiShimeResult['締年月度開始日'];
            } else {
                $shimeStartYMS = $kintaiShimeResult['締年月度開始日PA'];
            }
        } catch (AspitNoRecordException $e) {
            $kintaiShimeResult = [];
            $shimeStartYMS = '';
        }
        //[M_企業].[年度ﾌﾗｸﾞ]を取得する
        $nendoFlag = $dao->selectKigyoNendoFlag($requestData['kigyo']);
        //所定時間設定を取得する
        $fixedTime_lastYear = [];
        $fixedTime_thisYear = [];
        $fixedTime_nextYear = [];
        if ($requestData['fixedTimeSelect_lastYear'] !== '') {
            $fixedTime_lastYear = $dao->getFixedTimeFixedDayCountAdditionShain($requestData['kigyo'], $requestData['employeeCode'], $requestData['fixedTimeSelect_lastYear'], $requestData['newTenpoStartDate'], $kintaiBaseMasterData['人件費累計開始日'], $nendoFlag, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ'], true);
        }
        if ($requestData['fixedTimeSelect_thisYear'] !== '') {
            $fixedTime_thisYear = $dao->getFixedTimeFixedDayCountAdditionShain($requestData['kigyo'], $requestData['employeeCode'], $requestData['fixedTimeSelect_thisYear'], $requestData['newTenpoStartDate'], $kintaiBaseMasterData['人件費累計開始日'], $nendoFlag, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ'], true);
        }
        if ($requestData['fixedTimeSelect_nextYear'] !== '') {
            $fixedTime_nextYear = $dao->getFixedTimeFixedDayCountAdditionShain($requestData['kigyo'], $requestData['employeeCode'], $requestData['fixedTimeSelect_nextYear'], $requestData['newTenpoStartDate'], $kintaiBaseMasterData['人件費累計開始日'], $nendoFlag, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ'], true);
        }
        //締済みの場合、非活性
        foreach ($fixedTime_lastYear as &$lastYearData) {
            if ($shimeStartYMS === '') {
                $lastYearData['非活性判定クラス名'] = '';
            } else {
                if ($lastYearData['開始年月日'] <= $shimeStartYMS) {
                    $lastYearData['非活性判定クラス名'] = 'disabled-true';
                } else {
                    $lastYearData['非活性判定クラス名'] = '';
                }
            }
        }
        foreach ($fixedTime_thisYear as &$thisYearData) {
            if ($shimeStartYMS === '') {
                $thisYearData['非活性判定クラス名'] = '';
            } else {
                if ($thisYearData['開始年月日'] <= $shimeStartYMS) {
                    $thisYearData['非活性判定クラス名'] = 'disabled-true';
                } else {
                    $thisYearData['非活性判定クラス名'] = '';
                }
            }
        }
        foreach ($fixedTime_nextYear as &$nextYearData) {
            if ($shimeStartYMS === '') {
                $nextYearData['非活性判定クラス名'] = '';
            } else {
                if ($nextYearData['開始年月日'] <= $shimeStartYMS) {
                    $nextYearData['非活性判定クラス名'] = 'disabled-true';
                } else {
                    $nextYearData['非活性判定クラス名'] = '';
                }
            }
        }

        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('fixedTime_lastYear', 'fixedTime_thisYear', 'fixedTime_nextYear', 'kintaiShimeResult'));
    }

    /**
     * 登録処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf611/insert で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function insert()
    {
        $this->logger->operation('登録処理');
        $this->logger->debug('Tmf611Controller->insert：登録処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf611Dao($this);
        $createDateTime = date_create()->format(DateTimeUtility::DATE_TIME);
        $requestData = $this->request->getData();
        $resultCode = CODE_UNEXPECTED_ERROR;
        if ($requestData['insertMode'] === 'copy') {
            $this->logger->operation('複写登録');
        }
        //企業CDを取得する
        if (!array_key_exists('kigyo', $requestData)) {
            $requestData['kigyo'] = $this->getWorkComCode();
        }
        //[M_企業別_社員情報].[MAX社員CD]を取得する
        $maxShainCodeUpdateFlag = false;
        $requestData['masterMaxShainCode'] = $dao->selectKintaiMasterMaxShainCode($requestData['kigyo']);
        $requestData['masterMaxShainCode'] = (string)((int)$requestData['masterMaxShainCode'] + 1);
        if ($requestData['masterMaxShainCode'] === '1') {
            $maxShainCodeUpdateFlag = true;
            try {
                //[M_企業別_社員情報].[MAX社員CD]が既定値のままの場合、[M_社員].MAX(社員CD)を取得する
                $requestData['masterMaxShainCode'] = $dao->selectShainMasterMaxShainCode($requestData['kigyo']);
            } catch (AspitNoRecordException $e) {
                //[M_社員]にレコードが無い場合、社員CDは1とする
                $requestData['masterMaxShainCode'] = '1';
            }
        }
        $maxShainCodeForUpdate = $requestData['masterMaxShainCode'];
        //TODO: シフト実装まで
        if ($requestData['shiftUseKubun'] === KintaiMaster::SHIFT_USE_KUBUN_BEFORE_2012) {
            if ($requestData['masterMaxShainCode'] <= $requestData['employeeCode']) {
                $maxShainCodeForUpdate = $requestData['employeeCode'];
                $maxShainCodeUpdateFlag = true;
            }
            //ｼﾌﾄ使用区分：ｼﾌﾄ2012の場合、入力値が社員CDになる
            $requestData['masterMaxShainCode'] = $requestData['employeeCode'];

        } else {
            $maxShainCodeUpdateFlag = true;
        }
        //登録前チェックに必要な値
        $criteria['kigyoCode'] = $requestData['kigyo'];
        $criteria['shainCode'] = $requestData['masterMaxShainCode'];
        $criteria['shoriMode'] = 'insert';
        $criteria['createDateTime'] = $createDateTime;

        $resultMessage = $this->checkForUpdateShainMaster($requestData, $criteria);
        if ($resultMessage === '') {
            try {
                //トランザクション処理
                $rowCount = $this->transaction(function () use ($dao, $createDateTime, $requestData, $criteria, $maxShainCodeUpdateFlag, $maxShainCodeForUpdate) {
                    //店舗データ取得
                    $requestData['argument_kigyoCode'] = $criteria['kigyoCode'];
                    $requestData['baseDate'] = $this->getBaseDate();
                    $tenpoDataList = $dao->selectTenpoDataList($requestData);
                    if (!$tenpoDataList) {
                        //想定外のエラー
                        return 0;
                    }
                    //登録対象の応援店舗を取得する
                    $ouenTenpoList = $this->getOuenTenpoList($requestData);
                    //[M_従業員別応援先店舗]の登録処理
                    foreach ($ouenTenpoList as $ouenTenpo) {
                        $dao->insertOuenTenpo($criteria['kigyoCode'], $requestData['masterMaxShainCode'], $createDateTime, $ouenTenpo);
                    }
                    //[M_社員]用のリクエストデータを取得する
                    //本部承認区分
                    $tenpoKubun = $dao->selectTenpoKubun($this->getWorkComCode(), $this->getWorkBrcCode());
                    $approveKubun = $dao->selectApproveKubun($this->getWorkComCode(), $this->getWorkBrcCode());
                    if ($tenpoKubun !== '1' && $approveKubun === '1') {
                        //承認機能有効 かつ 店舗 の場合
                        $requestData['approveKubun'] = ShainMaster::APPROVAL_KUBUN_UNAPPROVED;
                    } else {
                        //承認機能無効の場合
                        $requestData['approveKubun'] = ShainMaster::APPROVAL_KUBUN_APPROVED;
                    }
                    if ($requestData['inputPersonalInfo'] === '0') {
                        //個人情報入力不可能な場合、初期値をセット
                        //性別
                        $requestData['gender'] = ShainMaster::GENDER_MAN;
                        //既婚情報
                        $requestData['marriedInfo'] = ShainMaster::MARRIED_STATUS_UNMARRIED;
                        //生年月日
                        $requestData['birthday'] = '9999/99/99';
                        //郵便番号
                        $requestData['postalCode'] = '';
                        //住所1
                        $requestData['address1'] = '';
                        //住所2
                        $requestData['address2'] = '';
                        //電話番号
                        $requestData['phoneNumber'] = '';
                        //携帯電話番号
                        $requestData['cellphoneNumber'] = '';
                    }
                    if ($requestData['trainingBaseInfoExist'] !== '1') {
                        //研修者情報が存在しない場合
                        $requestData['traineeKubun'] = ShainMaster::TRAINEE_KUBUN_NOT_TRAINEE;
                        $requestData['trainingCompletionDate'] = '9999/99/99';
                    }
                    $requestData = $this->getRequestDataForShainMaster($requestData);
                    //[M_社員]の登録処理
                    $count = $dao->insertShainMaster($requestData, $createDateTime);
                    if ($count === 0) {
                        //想定外のエラー
                        return 0;
                    }
                    //TODO: シフト実装まで
                    if ($maxShainCodeUpdateFlag) {
                        //[M_企業別_社員情報].[MAX社員CD]を更新する
                        if ($dao->selectExistMaxShainCode($requestData['kigyo'])) {
                            $dao->updateMaxShainCode($requestData['kigyo'], $maxShainCodeForUpdate);
                        } else {
                            $dao->insertMaxShainCode($requestData['kigyo'], $maxShainCodeForUpdate);
                        }
                    }
                    //所定時間設定リストを取得する
                    $fixedTime = $this->getFixedTimeList($requestData, $criteria);
                    //[M_従業員別月別所定時間所定日数設定]の登録処理
                    foreach ($fixedTime['fixedTime_lastYear'] as $fixedTime_lastYear) {
                        if ($fixedTime_lastYear['所定時間'] !== '') {
                            $dao->insertShainFixedTimeSettings($fixedTime_lastYear, $createDateTime);
                        }
                    }
                    foreach ($fixedTime['fixedTime_thisYear'] as $fixedTime_thisYear) {
                        if ($fixedTime_thisYear['所定時間'] !== '') {
                            $dao->insertShainFixedTimeSettings($fixedTime_thisYear, $createDateTime);
                        }
                    }
                    foreach ($fixedTime['fixedTime_nextYear'] as $fixedTime_nextYear) {
                        if ($fixedTime_nextYear['所定時間'] !== '') {
                            $dao->insertShainFixedTimeSettings($fixedTime_nextYear, $createDateTime);
                        }
                    }
                    //[M_勤怠申請承認設定]の登録処理
                    if ($requestData['kintaiShinseiApproval'] === '0' or $requestData['kintaiShinseiApproval'] === '1') {
                        $requestData['shoriMode'] = 'insert';
                        $count = $dao->margeKintaiShinseiApproval($requestData, $createDateTime);
                        if ($count === 0) {
                            //想定外のエラー
                            return 0;
                        }
                    }

                    //[Z_従業員情報更新管理]の登録処理（[M_社員]のトリガーで実施）

                    return $count;
                }, $dao->getConnectionNo());
                if ($rowCount > 0) {
                    //登録成功
                    $resultCode = CODE_SUCCESSFUL;
                    $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
                } else {
                    //$resultCode = CODE_UNEXPECTED_ERROR;
                    $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
                }
            } catch (AspitException $e) {
                $resultCode = $e->getCode();
                $resultMessage = $e->getMessage();
                $this->logger->error('Tmf611Controller->insert：dao->insertByWork失敗：' . $e);
            }
        }
        //登録した社員の企業CD、社員CDをセット
        $kigyoCode = $criteria['kigyoCode'];
        $shainCode = $criteria['shainCode'];
        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'kigyoCode', 'shainCode'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf611/update で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function update()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmf611Controller->update：更新処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf611Dao($this);
        $createDateTime = date_create()->format(DateTimeUtility::DATE_TIME);
        $requestData = $this->request->getData();
        $resultCode = CODE_UNEXPECTED_ERROR;
        $recalculationFlag = '0';

        //更新前チェックに必要な値
        $criteria['kigyoCode'] = $requestData['argument_kigyoCode'];
        $criteria['shainCode'] = $requestData['argument_shainCode'];
        $criteria['shoriMode'] = 'update';
        $criteria['createDateTime'] = $createDateTime;

        $resultMessage = $this->checkForUpdateShainMaster($requestData, $criteria);
        if ($resultMessage === '') {
            try {
                //[M_社員]用のリクエストデータを取得する
                $requestData = $this->getRequestDataForShainMaster($requestData);
                //再計算対象チェック処理
                $checkRecalculation = $this->checkRecalculation($requestData, $createDateTime);
                //トランザクション処理
                $result = $this->transaction(function () use ($dao, $createDateTime, $requestData, $criteria, $checkRecalculation) {
                    $result['rowCount'] = 0;
                    $result['再計算変更フラグ'] = false;//(True：変更あり,False：変更なし)
                    //従業員の応援先店舗リスト取得(更新前)
                    $kigyoCodeShainCode = substr('00000000' . $criteria['kigyoCode'], -8) . substr('00000000' . $criteria['shainCode'], -8);
                    $ouenTenpoList_beforeUpdate = $dao->selectOuenTenpoList(['0' => $kigyoCodeShainCode]);
                    //店舗データ取得
                    $requestData['baseDate'] = $this->getBaseDate();
                    $tenpoDataList = $dao->selectTenpoDataList($requestData);
                    if (!$tenpoDataList) {
                        //想定外のエラー
                        return $result;
                    }
                    $ouenTenpoList = [];
                    if ($requestData['ouenSakiSettingsTab'] === 'push' || $requestData['ouenPropriety'] === ShainMaster::OUEN_KUBUN_IMPOSSIBLE) {
                        //応援先設定タブを表示した場合、更新処理を行う
                        //応援可否：無の場合、削除処理のみ行う

                        //更新対象の応援店舗を取得する
                        $ouenTenpoList = $this->getOuenTenpoList($requestData);
                        //[M_従業員別応援先店舗]の削除処理
                        $dao->deleteOuenTenpo(['0' => $kigyoCodeShainCode]);
                        //[M_従業員別応援先店舗]の登録処理
                        foreach ($ouenTenpoList as $ouenTenpo) {
                            $dao->insertOuenTenpo($criteria['kigyoCode'], $criteria['shainCode'], $createDateTime, $ouenTenpo);
                        }
                    }
                    //[M_社員]の更新処理
                    $result['rowCount'] = $dao->updateShainMaster($requestData, $createDateTime);
                    if ($result['rowCount'] === 0) {
                        //想定外のエラー
                        return $result;
                    }
                    //[M_勤怠申請承認設定]の更新処理
                    if ($requestData['kintaiShinseiApproval'] === '0' or $requestData['kintaiShinseiApproval'] === '1') {
                        $dao->margeKintaiShinseiApproval($requestData, $createDateTime);
                        /** @noinspection PhpConditionAlreadyCheckedInspection 以下は常にfalseになるが既存コードの意図が分からないため警告抑止のみ行う */
                        if ($result['rowCount'] === 0) {
                            //想定外のエラー
                            return $result;
                        }
                    }
                    //「パスワードを初期化する」にチェックを入れていた場合
                    if ($requestData['applicationPW']) {
                        //[M_APPパスワード]の削除処理
                        $result['rowCount'] = $dao->deleteAppPasswordMaster($requestData);
                        if ($result['rowCount'] === 0) {
                            //想定外のエラー
                            return $result;
                        }
                        //削除したユーザのログオン情報を削除（強制ログオフ）
                        $dao->deleteZAppLogonInformation($requestData);
                    }
                    if ($requestData['fixedTimeSettingsTab'] === 'push') {
                        //所定時間・日数タブを表示した場合、更新処理を行う
                        //所定時間設定リストを取得する
                        $fixedTime = $this->getFixedTimeList($requestData, $criteria);
                        $yearList = [];
                        if ($fixedTime['fixedTime_lastYear']) {
                            $yearList[] = $requestData['hidLastYear'];
                        }
                        if ($fixedTime['fixedTime_thisYear']) {
                            $yearList[] = $requestData['hidThisYear'];
                        }
                        if ($fixedTime['fixedTime_nextYear']) {
                            $yearList[] = $requestData['hidNextYear'];
                        }
                        if ($yearList) {
                            //[M_従業員別月別所定時間所定日数設定]の削除処理
                            $dao->deleteShainFixedTimeSettings(['0' => $kigyoCodeShainCode], $yearList);
                            //[M_従業員別月別所定時間所定日数設定]の登録処理
                            foreach ($fixedTime['fixedTime_lastYear'] as $fixedTime_lastYear) {
                                if ($fixedTime_lastYear['所定時間'] !== '') {
                                    $dao->insertShainFixedTimeSettings($fixedTime_lastYear, $createDateTime);
                                }
                            }
                            foreach ($fixedTime['fixedTime_thisYear'] as $fixedTime_thisYear) {
                                if ($fixedTime_thisYear['所定時間'] !== '') {
                                    $dao->insertShainFixedTimeSettings($fixedTime_thisYear, $createDateTime);
                                }
                            }
                            foreach ($fixedTime['fixedTime_nextYear'] as $fixedTime_nextYear) {
                                if ($fixedTime_nextYear['所定時間'] !== '') {
                                    $dao->insertShainFixedTimeSettings($fixedTime_nextYear, $createDateTime);
                                }
                            }
                        }
                    }
                    //[Z_従業員情報更新管理]の更新処理（[M_社員]のトリガーの範囲外を処理）
                    foreach ($ouenTenpoList_beforeUpdate as $ouenTenpo_beforeUpdate) {
                        foreach ($ouenTenpoList as $ouenTenpo) {
                            if ($ouenTenpo['応援先店舗CD'] !== $ouenTenpo_beforeUpdate['店舗CD']) {
                                //更新によって除かれたものを対象
                                //[Z_従業員情報更新管理]の存在チェックを行う
                                $this->logger->debug('Tmf610Controller->delete：[Z_従業員情報更新管理]の存在チェックを行う');
                                $existShainInfoUpdateKanri = $dao->selectExistShainInfoUpdateKanri($ouenTenpo_beforeUpdate['企業CD'], $ouenTenpo_beforeUpdate['店舗CD']);
                                if ($existShainInfoUpdateKanri) {
                                    //[Z_従業員情報更新管理]の更新処理
                                    $this->logger->debug('Tmf610Controller->delete：[Z_従業員情報更新管理]の更新処理。');
                                    $dao->updateShainInfoUpdateKanri($ouenTenpo_beforeUpdate['企業CD'], $ouenTenpo_beforeUpdate['店舗CD'], $createDateTime);
                                } else {
                                    //[Z_従業員情報更新管理]の登録処理
                                    $this->logger->debug('Tmf610Controller->delete：[Z_従業員情報更新管理]の登録処理。');
                                    $dao->insertShainInfoUpdateKanri($ouenTenpo_beforeUpdate['企業CD'], $ouenTenpo_beforeUpdate['店舗CD'], $createDateTime);
                                }
                            }
                        }
                    }
                    //再計算登録処理
                    if ($checkRecalculation['再計算対象フラグ']) {
                        //月度ごと
                        foreach ($checkRecalculation['再計算対象月度'] as $data) {
                            //勤怠データの存在チェック(該当データありの場合のみ、再計算対象テーブルへの登録処理を行う)
                            if ($dao->selectExistKintaiData($criteria['kigyoCode'], $criteria['shainCode'], $data)) {
                                //再計算対象区分(人件費)
                                if (!$data['再計算対象区分_人件費']) {
                                    $dao->insertKintaiRecalculation($criteria['kigyoCode'], $criteria['shainCode'], $data['月度'], self::INPUT_MOTO_KUBUN, '1');
                                    $result['再計算変更フラグ'] = true;
                                }
                                //再計算対象区分(交通費)
                                if (!$data['再計算対象区分_交通費']) {
                                    $dao->insertKintaiRecalculation($criteria['kigyoCode'], $criteria['shainCode'], $data['月度'], self::INPUT_MOTO_KUBUN, '10');
                                    $result['再計算変更フラグ'] = true;
                                }
                                //再計算対象区分(所属)
                                if (!$data['再計算対象区分_所属']) {
                                    $dao->insertKintaiRecalculation($criteria['kigyoCode'], $criteria['shainCode'], $data['月度'], self::INPUT_MOTO_KUBUN, '100');
                                    $result['再計算変更フラグ'] = true;
                                }
                            }
                        }
                    }
                    return $result;
                }, $dao->getConnectionNo());
                if ($result['rowCount'] > 0) {
                    //更新成功
                    $resultCode = CODE_SUCCESSFUL;
                    $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
                    if ($result['再計算変更フラグ']) {
                        $recalculationFlag = '1';
                        $resultMessage .= '<div class="recalculation-big-space"></div>所属区分、または人件費項目(交通費区分含む)、単価項目が変更されています。';
                        $resultMessage .= '<div class="recalculation-small-space"></div>変更前に人件費に関わるメニューにて更新処理を行っている場合など、';
                        $resultMessage .= '<br/>計算結果が異なってくる場合がありますので、';
                        $resultMessage .= '<br/>必要に応じて「違算人件費チェック／再計算」で再計算処理を行ってください。';
                    }
                } else {
                    //$resultCode = CODE_UNEXPECTED_ERROR;
                    $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
                }
            } catch (AspitException $e) {
                $resultCode = $e->getCode();
                $resultMessage = $e->getMessage();
                $this->logger->error('Tmf611Controller->update：dao->updateByWork失敗：' . $e);
            }
        }
        //返却形式をJSON指定
        $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'recalculationFlag'));
    }

    /**
     * 締日チェック。
     *
     * @param array  $requestData
     * @param string $startDate 新単価開始日(or 新交通費開始日)
     * @param array  $criteria
     * @return bool true:チェックOK、false:チェックNG
     * @throws AspitException DBエラー発生時
     */
    private function checkShime(array $requestData, string $startDate, array $criteria): bool
    {
        $dao = new Tmf611Dao($this);
        //新店舗開始日を取得
        if ($requestData['newTenpoStartDate'] === '' || $requestData['newTenpoStartDate'] === NULL) {
            $requestData['newTenpoStartDate'] = '9999/01/01';
        }
        //新単価開始日(or 新交通費開始日)の店舗を取得
        if (date_create($startDate) >= date_create($requestData['newTenpoStartDate'])) {
            $tenpoCode = $requestData['newTenpo'];
        } else {
            $tenpoCode = $requestData['tenpo'];
        }

        //[B_勤怠実績締F].[締年月度(PA)]を取得する
        $maxShimeNenGetsudo = $dao->selectShimeNenGetsudo($criteria['kigyoCode'], substr($tenpoCode, -4), $requestData['employeeKubun']);

        //[TMP_店舗別勤怠基本]のリスト取得
        $KintaiMasterDao = new KintaiMasterDao($this);
        $KintaiMasterDao->selectTmpKintaiMaster($criteria['kigyoCode'], ['0' => substr($tenpoCode, -4)]);
        //M_勤怠基本取得
        $kintaiBaseMasterData = $dao->selectKintaiBaseMasterData($criteria['kigyoCode'], substr($tenpoCode, -4), $requestData['employeeKubun']);

        //[B_勤怠実績締集計F]の存在チェックを行う
        $getsudo = $this->getGetsudo($startDate, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ']);
        $existShimeTotal = $dao->selectExistKintaiShimeTotal($criteria['kigyoCode'], $criteria['shainCode'], $getsudo);
        if ($existShimeTotal) {
            //社員の勤怠締集計ファイルが存在する場合はNG
            return false;
        }

        //新単価開始日(or 新交通費開始日)が[B_勤怠実績締F]の締日以前かチェック
        $lastShime = '0001/01/01';
        if ($maxShimeNenGetsudo !== '0') {
            $getsudoDate = $this->getGetsudoDate($maxShimeNenGetsudo, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ']);
            if (date_create($getsudoDate['to']) > date_create($lastShime)) {
                $lastShime = $getsudoDate['to'];
            }
        }
        if ($lastShime !== '0001/01/01') {
            if (date_create($lastShime) >= date_create($startDate)) {
                //新単価開始日(or 新交通費開始日)が[B_勤怠実績締F]の締日以前はNG
                return false;
            }
        }
        return true;
    }

    /**
     * 新単価開始日(or 新交通費開始日)チェック。
     *
     * @param array  $requestData
     * @param string $startDate 新単価開始日(or 新交通費開始日)
     * @param array  $criteria
     * @return bool true:チェックOK、false:チェックNG
     * @throws AspitException DBエラー発生時
     */
    private function checkNewStartDate(array $requestData, string $startDate, array $criteria): bool
    {
        $dao = new Tmf611Dao($this);
        //新店舗開始日を取得
        if ($requestData['newTenpoStartDate'] === '' || $requestData['newTenpoStartDate'] === NULL) {
            $requestData['newTenpoStartDate'] = '9999/01/01';
        }
        //新単価開始日(or 新交通費開始日)の店舗を取得
        if (date_create($startDate) >= date_create($requestData['newTenpoStartDate'])) {
            $tenpoCode = $requestData['newTenpo'];
        } else {
            $tenpoCode = $requestData['tenpo'];
        }
        //[TMP_店舗別勤怠基本]のリスト取得
        $KintaiMasterDao = new KintaiMasterDao($this);
        $KintaiMasterDao->selectTmpKintaiMaster($criteria['kigyoCode'], ['0' => substr($tenpoCode, -4)]);
        $kintaiBaseMasterData = $dao->selectKintaiBaseMasterData($criteria['kigyoCode'], substr($tenpoCode, -4), $requestData['employeeKubun']);
        //日にちを設定
        if ($kintaiBaseMasterData['締日'] === '99') {
            //締日が月末の場合
            $day = '01';
        } else {
            //締日が月末以外の場合
            $day = (int)$kintaiBaseMasterData['締日'] + 1;
            $day = substr('00' . $day, -2);
        }

        //新単価開始日(or 新交通費開始日)の日と月度開始日の日を比較
        if (substr($startDate, -2) !== $day) {
            return false;
        }

        return true;
    }

    /**
     * チェック処理（[M_社員]の登録or更新前）。
     *
     * @param array $requestData
     * @param array $criteria
     * @return string
     * @throws AspitException DBエラー発生時
     */
    private function checkForUpdateShainMaster(array $requestData, array $criteria): string
    {
        $dao = new Tmf611Dao($this);
        $resultMessage = '';

        try {
            if (array_key_exists('newTenpo', $requestData) && $requestData['newTenpo'] !== '0') {
                //異動チェック
                $tenpoOwner = $dao->selectTenpoOwner($criteria['kigyoCode'], substr($requestData['tenpo'], -4), substr($requestData['newTenpo'], -4));
                if ($tenpoOwner['旧店舗ＦＣ店舗設定'] === '1' || $tenpoOwner['新店舗ＦＣ店舗設定'] === '1') {
                    if ($tenpoOwner['旧店舗FCｵｰﾅｰ企業CD'] !== $tenpoOwner['新店舗FCｵｰﾅｰ企業CD']) {
                        return $this->getMessage(CODE_FOOD_NOT_ALLOWED_CHANGE_OWNER_OVER);
                    } else {
                        $this->logger->debug('Tmf611Controller->insert：登録処理：同ＦＣオーナー企業内の異動：[' . $tenpoOwner['旧店舗CD'] . '] → [' . $tenpoOwner['新店舗CD'] . ']');
                    }
                } else {
                    $this->logger->debug('Tmf611Controller->insert：登録処理：ＦＣ店舗設定なし間の異動：[' . $tenpoOwner['旧店舗CD'] . '] → [' . $tenpoOwner['新店舗CD'] . ']');
                }
            }
        } catch (AspitNoRecordException $e) {
            return $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗');
        }
        if ($criteria['shoriMode'] === 'insert') {
            //部署チェック
            if ($requestData['busho'] === '') {
                return $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '部署');
            }
        }
        try {
            //[TMP_店舗別勤怠基本]のリスト取得
            $KintaiMasterDao = new KintaiMasterDao($this);
            $KintaiMasterDao->selectTmpKintaiMaster($criteria['kigyoCode'], ['0' => substr($requestData['tenpo'], -4)]);
            //部署管理単位取得
            $bushoKanriUnit = $dao->selectBushoKanriUnit($criteria['kigyoCode'], substr($requestData['tenpo'], -4));
            if ($bushoKanriUnit === KintaiMaster::BUSHO_KANRI_UNIT_TENPO && $requestData['retireeDate'] >= date_create($criteria['createDateTime'])->format(DateTimeUtility::DATE)) {
                $existTenpoBushoSettings_old = $dao->selectExistTenpoBushoSettings($criteria['kigyoCode'], substr($requestData['tenpo'], -4), substr($requestData['busho'], -4));
                if ($existTenpoBushoSettings_old) {
                    if (array_key_exists('newTenpo', $requestData)) {
                        $existTenpoBushoSettings_new = $dao->selectExistTenpoBushoSettings($criteria['kigyoCode'], substr($requestData['newTenpo'], -4), substr($requestData['newBusho'], -4));
                        if (!$existTenpoBushoSettings_new) {
                            return $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗部署設定');
                        }
                    }
                } else {
                    return $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗部署設定');
                }
            }
        } catch (AspitNoRecordException $e) {
            return $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本');
        }
        //新単価開始日のチェック
        if (array_key_exists('newTankaStartDate', $requestData) && $requestData['newTankaStartDate'] !== '') {
            //締日チェック
            if (!$this->checkShime($requestData, $requestData['newTankaStartDate'], $criteria)) {
                return $this->getMessage(CODE_FOOD_DISABLED_DATE_BEFORE_SHIME_DATE, '新単価開始日');
            }
            if ($requestData['salaryKubun'] === ShainMaster::SALARY_KUBUN_MONTH) {
                //給与区分：月給の場合
                //新単価開始日・月度開始日チェック
                if (!$this->checkNewStartDate($requestData, $requestData['newTankaStartDate'], $criteria)) {
                    return '月給の場合、新単価開始日は月度開始日しか入力出来ません。';
                }
            }
        }
        //新交通費開始日のチェック
        if (array_key_exists('newTrafficCostStartDate', $requestData) && $requestData['newTrafficCostStartDate'] !== '') {
            //締日チェック
            if (!$this->checkShime($requestData, $requestData['newTrafficCostStartDate'], $criteria)) {
                return '新交通費開始日は締日以前の日付には設定できません。';
            }
            /** @noinspection PhpConditionAlreadyCheckedInspection 以下は常にtrueになるが、既存コードの意図が分からないため警告の抑止にとどめる */
            if ($resultMessage === '') {
                if ($requestData['trafficCostSupplyKubun'] === ShainMaster::TRAFFIC_COST_KUBUN_MONTH) {
                    //交通費支給区分：月単位の場合
                    //新交通費開始日・月度開始日チェック
                    if (!$this->checkNewStartDate($requestData, $requestData['newTrafficCostStartDate'], $criteria)) {
                        return '交通費支給が月単位の場合、新交通費開始日は月度開始日しか入力出来ません。';
                    }
                }
            }
        }
        //社員の存在チェック
        $displayShainCode = $requestData['employeeCode'];
        if ($criteria['shoriMode'] === 'insert') {
            //登録の場合
            //[M_社員].[表示用社員CD]の存在チェックを行う
            $existDisplayShainCode = $dao->selectExistDisplayShainCode($criteria['kigyoCode'], $displayShainCode);
            if ($existDisplayShainCode) {
                //存在する場合
                return $this->getMessage(CODE_INSERTED, '従業員', $displayShainCode);
            }
            if ($requestData['shiftUseKubun'] === KintaiMaster::SHIFT_USE_KUBUN_BEFORE_2012) {
                if ($dao->selectExistShainMaster($requestData['kigyo'], $displayShainCode)) {
                    return '従業員コードは使用できません。別のコードで登録してください。';
                }
            }
        } else {
            //更新の場合
            $shainCode = $requestData['argument_shainCode'];
            //[M_社員]の存在チェックを行う
            $existShainMaster = $dao->selectExistShainMaster($criteria['kigyoCode'], $shainCode);
            if ($existShainMaster) {
                //存在する場合、更新対象あり
                if ($displayShainCode !== NULL && $displayShainCode !== '') {
                    //表示用社員CDを更新する場合、更新可能かチェック
                    //[M_社員].[表示用社員CD]の存在チェックを行う
                    $existDisplayShainCode = $dao->selectExistDisplayShainCode($criteria['kigyoCode'], $displayShainCode);
                    if ($existDisplayShainCode) {
                        //存在する場合
                        return $this->getMessage(CODE_INSERTED, '従業員', $displayShainCode);
                    }
                }
            } else {
                //存在しない場合、更新対象なし
                return $this->getMessage(CODE_DELETED, '従業員', $shainCode);
            }
        }

        return $resultMessage;
    }

    /**
     * 応援店舗リストを取得する
     *
     * @param array $requestData
     * @return array 応援店舗リスト
     */
    private function getOuenTenpoList(array $requestData): array
    {
        $ouenTenpoList = [];
        if ($requestData['ouenPropriety'] === ShainMaster::OUEN_KUBUN_POSSIBLE) {
            //応援可否：有の場合
            if ($requestData['allTenpoOuen'] === '0') {
                //全店舗応援：チェック無の場合
                for ($i = 0; $i < (int)$requestData['detailCount']; $i++) {
                    if ($requestData['ouenFlag_' . $i] === '1') {
                        $ouenTenpoList[$i]['応援先店舗CD'] = $requestData['ouenSakiTenpoCode_' . $i];
                        $ouenTenpoList[$i]['応援交通費'] = $requestData['ouenTrafficCost_' . $i];
                        $ouenTenpoList[$i]['交通費支払元'] = $requestData['trafficCostPaymentMoto_' . $i];
                        $ouenTenpoList[$i]['単価UP設定'] = ($requestData['tankaUpSettingsKubun_' . $i] === self::TANKA_UP_KUBUN_PER) ? bcdiv($requestData['tankaUpSettings_' . $i], '100', 2) : $requestData['tankaUpSettings_' . $i];
                        $ouenTenpoList[$i]['単価UP設定区分'] = $requestData['tankaUpSettingsKubun_' . $i];
                    }
                }
            }
        }
        return $ouenTenpoList;
    }

    /**
     * 所定時間設定リストを取得する
     *
     * @param array $requestData
     * @param array $criteria
     * @return array 所定時間設定リスト
     */
    private function getFixedTimeList(array $requestData, array $criteria): array
    {
        $fixedTime = [];
        $fixedTime_lastYear = [];
        $fixedTime_thisYear = [];
        $fixedTime_nextYear = [];
        for ($i = 0; $i < 12; $i++) {
            //昨年度
            if ($requestData['fixedTime_lastYear_' . $i] !== NULL) {
                $fixedTime_lastYear[$i]['企業CD'] = $criteria['kigyoCode'];
                $fixedTime_lastYear[$i]['社員CD'] = $criteria['shainCode'];
                $fixedTime_lastYear[$i]['年'] = $requestData['hidLastYear'];
                $fixedTime_lastYear[$i]['年月'] = $requestData['hidLastYear'] . '/' . substr('00' . $requestData['month_lastYear_' . $i], -2);
                $fixedTime_lastYear[$i]['所定時間'] = $requestData['fixedTime_lastYear_' . $i];
                $fixedTime_lastYear[$i]['所定日数'] = $requestData['fixedDayCount_lastYear_' . $i];
            }
            //今年度
            if ($requestData['fixedTime_thisYear_' . $i] !== NULL) {
                $fixedTime_thisYear[$i]['企業CD'] = $criteria['kigyoCode'];
                $fixedTime_thisYear[$i]['社員CD'] = $criteria['shainCode'];
                $fixedTime_thisYear[$i]['年'] = $requestData['hidThisYear'];
                $fixedTime_thisYear[$i]['年月'] = $requestData['hidThisYear'] . '/' . substr('00' . $requestData['month_thisYear_' . $i], -2);
                $fixedTime_thisYear[$i]['所定時間'] = $requestData['fixedTime_thisYear_' . $i];
                $fixedTime_thisYear[$i]['所定日数'] = $requestData['fixedDayCount_thisYear_' . $i];
            }
            //来年度
            if ($requestData['fixedTime_nextYear_' . $i] !== NULL) {
                $fixedTime_nextYear[$i]['企業CD'] = $criteria['kigyoCode'];
                $fixedTime_nextYear[$i]['社員CD'] = $criteria['shainCode'];
                $fixedTime_nextYear[$i]['年'] = $requestData['hidNextYear'];
                $fixedTime_nextYear[$i]['年月'] = $requestData['hidNextYear'] . '/' . substr('00' . $requestData['month_nextYear_' . $i], -2);
                $fixedTime_nextYear[$i]['所定時間'] = $requestData['fixedTime_nextYear_' . $i];
                $fixedTime_nextYear[$i]['所定日数'] = $requestData['fixedDayCount_nextYear_' . $i];
            }
        }
        $fixedTime['fixedTime_lastYear'] = $fixedTime_lastYear;
        $fixedTime['fixedTime_thisYear'] = $fixedTime_thisYear;
        $fixedTime['fixedTime_nextYear'] = $fixedTime_nextYear;
        return $fixedTime;
    }

    /**
     * [M_社員]用のリクエストデータを取得する
     *
     * @param array $requestData
     * @return array $requestData
     */
    private function getRequestDataForShainMaster(array $requestData): array
    {
        //店舗CD
        $requestData['tenpo'] = (string)((int)(substr($requestData['tenpo'], -4)));
        //部署CD
        $requestData['busho'] = (string)((int)(substr($requestData['busho'], -4)));
        //管理区分1～3
        for ($i = 1; $i <= 3; $i++) {
            if ($requestData['kanriKubun' . $i] !== '0') {
                $requestData['kanriKubun' . $i] = substr($requestData['kanriKubun' . $i], -2);
            }
        }
        //生年月日
        if ($requestData['birthday'] === NULL || $requestData['birthday'] === '') {
            $requestData['birthday'] = '9999/99/99';
        }
        //退社年月日
        if ($requestData['retireeDate'] === NULL || $requestData['retireeDate'] === '') {
            $requestData['retireeDate'] = '9999/99/99';
        }
        //新店舗開始日
        if ($requestData['newTenpoStartDate'] === NULL || $requestData['newTenpoStartDate'] === '') {
            $requestData['newTenpoStartDate'] = '9999/99/99';
        }
        //新単価開始日
        if ($requestData['newTankaStartDate'] === NULL || $requestData['newTankaStartDate'] === '') {
            $requestData['newTankaStartDate'] = '9999/99/99';
        }
        //パスポート有効期間開始
        if ($requestData['passportDateFrom'] === NULL || $requestData['passportDateFrom'] === '') {
            $requestData['passportDateFrom'] = '0000/00/00';
        }
        //パスポート有効期間終了
        if ($requestData['passportDateTo'] === NULL || $requestData['passportDateTo'] === '') {
            $requestData['passportDateTo'] = '9999/99/99';
        }
        //ビザ有効期間開始
        if ($requestData['visaDateFrom'] === NULL || $requestData['visaDateFrom'] === '') {
            $requestData['visaDateFrom'] = '0000/00/00';
        }
        //ビザ有効期間終了
        if ($requestData['visaDateTo'] === NULL || $requestData['visaDateTo'] === '') {
            $requestData['visaDateTo'] = '9999/99/99';
        }
        //在留有効期間開始
        if ($requestData['stayDateFrom'] === NULL || $requestData['stayDateFrom'] === '') {
            $requestData['stayDateFrom'] = '0000/00/00';
        }
        //在留有効期間終了
        if ($requestData['stayDateTo'] === NULL || $requestData['stayDateTo'] === '') {
            $requestData['stayDateTo'] = '9999/99/99';
        }
        //新交通費開始日
        if ($requestData['newTrafficCostStartDate'] === NULL || $requestData['newTrafficCostStartDate'] === '') {
            $requestData['newTrafficCostStartDate'] = '9999/99/99';
        }
        //研修完了日
        if ($requestData['trainingCompletionDate'] === NULL || $requestData['trainingCompletionDate'] === '' || $requestData['traineeKubun'] === ShainMaster::TRAINEE_KUBUN_TRAINEE) {
            $requestData['trainingCompletionDate'] = '9999/99/99';
        }
        //研修単価区分
        if ($requestData['trainingTankaKubun'] !== ShainMaster::TRAINING_TANKA_KUBUN_NOT_USE) {
            //研修単価区分を使用する場合、2:時給  or 3:日給をセット
            $requestData['trainingTankaKubun'] = $requestData['trainingTanka'];
        }
        //研修期間
        if ($requestData['trainingPeriod'] === NULL || $requestData['trainingPeriod'] === '') {
            $requestData['trainingPeriod'] = '0';
        }
        //新店舗CD
        if ($requestData['newTenpo'] === NULL) {
            $requestData['newTenpo'] = '0';
        } else {
            $requestData['newTenpo'] = (string)((int)(substr($requestData['newTenpo'], -4)));
        }
        //新部署CD
        if ($requestData['newBusho'] === NULL) {
            $requestData['newBusho'] = '0';
        } else {
            $requestData['newBusho'] = (string)((int)(substr($requestData['newBusho'], -4)));
        }
        //新日給
        if ($requestData['newSalaryOfDay'] === NULL) {
            $requestData['newSalaryOfDay'] = '0';
        }
        //新基本単価
        if ($requestData['newBaseTanka'] === NULL) {
            $requestData['newBaseTanka'] = '0';
        }
        //新単価1～新単価4
        for ($i = 1; $i <= 4; $i++) {
            if ($requestData['newTanka' . $i] === NULL) {
                $requestData['newTanka' . $i] = '0';
            }
        }
        //新単価UP適用区分
        if ($requestData['newTankaUpKubun'] === NULL) {
            $requestData['newTankaUpKubun'] = ShainMaster::NEW_TANKA_UP_APPLY_KUBUN_BASE;
        }
        //新月給
        if ($requestData['newSalaryOfMonth'] === NULL) {
            $requestData['newSalaryOfMonth'] = '0';
        }
        //変動単価対象外金額
        if ($requestData['changeTankaExcludedMoney'] === NULL) {
            $requestData['changeTankaExcludedMoney'] = '0';
        }
        //定額残業金額
        if ($requestData['fixedOvertimeWorkMoney'] === NULL) {
            $requestData['fixedOvertimeWorkMoney'] = '0';
        }
        //定額残業時間
        if ($requestData['fixedOvertimeWorkHour'] === NULL) {
            $requestData['fixedOvertimeWork'] = '0';
        } else {
            $requestData['fixedOvertimeWork'] = (string)((int)$requestData['fixedOvertimeWorkHour'] + (int)$requestData['fixedOvertimeWorkMinute'] / 60);
        }
        //交通費
        if ($requestData['trafficCost'] === NULL) {
            $requestData['trafficCost'] = '0';
        }
        //新交通費
        if ($requestData['newTrafficCost'] === NULL) {
            $requestData['newTrafficCost'] = '0';
        }
        //通勤距離
        if ($requestData['myCarDistance'] === NULL) {
            $requestData['myCarDistance'] = '0';
        }
        //交通費上限
        if ($requestData['maxTrafficCost'] === NULL) {
            $requestData['maxTrafficCost'] = '0';
        }
        if ($requestData['trainingBaseInfoExist'] === '1') {
            //研修者情報が存在する場合
            if ($requestData['traineeKubun'] === ShainMaster::TRAINEE_KUBUN_TRAINEE) {
                //研修者区分：研修者である
                if ($requestData['trainingPeriodSettings'] === ShainMaster::TRAINING_PERIOD_KUBUN_MASTER) {
                    //研修期間設定区分：勤怠基本マスタに準拠
                    //研修期間区分
                    $requestData['trainingPeriodKubun'] = ShainMaster::TRAINING_TERM_KUBUN_ENTRY_TERM;
                    //研修在籍期間月日区分
                    $requestData['enrollmentKubun'] = ShainMaster::TRAINING_ENTRY_TERM_KUBUN_MONTH;
                    //研修期間
                    $requestData['trainingPeriod'] = '0';
                }
            } else {
                //研修期間区分
                $requestData['trainingPeriodKubun'] = ShainMaster::TRAINING_TERM_KUBUN_ENTRY_TERM;
                //研修在籍期間月日区分
                $requestData['enrollmentKubun'] = ShainMaster::TRAINING_ENTRY_TERM_KUBUN_MONTH;
                //研修期間
                $requestData['trainingPeriod'] = '0';
            }
        }
        //研修単価区分
        if ($requestData['trainingTankaKubun'] === NULL) {
            $requestData['trainingTankaKubun'] = ShainMaster::TRAINING_TANKA_KUBUN_NOT_USE;
        }
        //研修時給
        if ($requestData['trainingSalaryOfHour'] === NULL) {
            $requestData['trainingSalaryOfHour'] = '0';
        }
        //研修日給
        if ($requestData['trainingSalaryOfDay'] === NULL) {
            $requestData['trainingSalaryOfDay'] = '0';
        }
        for ($i = 0; $i <= 7; $i++) {
            //出勤時間開始0～7/出勤時間終了0～7
            if ($requestData['workStartHour_' . $i] === NULL) {
                $requestData['workStartTime_' . $i] = '';
                $requestData['workEndTime_' . $i] = '';
            } else {
                $requestData['workStartTime_' . $i] = $requestData['workStartHour_' . $i] . ':' . $requestData['workStartMinute_' . $i];
                $requestData['workEndTime_' . $i] = $requestData['workEndHour_' . $i] . ':' . $requestData['workEndMinute_' . $i];
            }
            //基本開始時間0～7/基本終了時間0～7/基本勤務時間0～7
            $requestData['baseStartTime_' . $i] = $requestData['baseStartHour_' . $i] . ':' . $requestData['baseStartMinute_' . $i];
            $requestData['baseEndTime_' . $i] = $requestData['baseEndHour_' . $i] . ':' . $requestData['baseEndMinute_' . $i];
            $requestData['overtime_' . $i] = number_format((int)$requestData['overtimeHour_' . $i] + round((int)$requestData['overtimeMinute_' . $i] / 60, 4), 4);
            //休憩開始時間0～7/休憩終了時間0～7
            if ($requestData['rest1StartHour_' . $i] === '') {
                $requestData['rest1StartTime_' . $i] = '';
                $requestData['rest1EndTime_' . $i] = '';
            } else {
                $requestData['rest1StartTime_' . $i] = $requestData['rest1StartHour_' . $i] . ':' . $requestData['rest1StartMinute_' . $i];
                $requestData['rest1EndTime_' . $i] = $requestData['rest1EndHour_' . $i] . ':' . $requestData['rest1EndMinute_' . $i];
            }
            //休憩開始時間0_2～7_2/休憩終了時間0_2～7_2
            if ($requestData['rest2StartHour_' . $i] === '') {
                $requestData['rest2StartTime_' . $i] = '';
                $requestData['rest2EndTime_' . $i] = '';
            } else {
                $requestData['rest2StartTime_' . $i] = $requestData['rest2StartHour_' . $i] . ':' . $requestData['rest2StartMinute_' . $i];
                $requestData['rest2EndTime_' . $i] = $requestData['rest2EndHour_' . $i] . ':' . $requestData['rest2EndMinute_' . $i];
            }
            //休憩開始時間0_3～7_3/休憩終了時間0_3～7_3
            if ($requestData['rest3StartHour_' . $i] === '') {
                $requestData['rest3StartTime_' . $i] = '';
                $requestData['rest3EndTime_' . $i] = '';
            } else {
                $requestData['rest3StartTime_' . $i] = $requestData['rest3StartHour_' . $i] . ':' . $requestData['rest3StartMinute_' . $i];
                $requestData['rest3EndTime_' . $i] = $requestData['rest3EndHour_' . $i] . ':' . $requestData['rest3EndMinute_' . $i];
            }
        }
        //所定時間
        $requestData['fixedTimeSettings'] = (string)((int)$requestData['fixedTimeSettingsHour'] + (int)$requestData['fixedTimeSettingsMinute'] / 60);

        return $requestData;
    }

    /**
     * 再計算対象チェック処理。
     *
     * @param array  $shainData_after
     * @param string $createDateTime
     * @return array $checkResult
     * @throws AspitException DBエラー発生時
     */
    private function checkRecalculation(array $shainData_after, string $createDateTime): array
    {
        $checkResult['再計算対象フラグ'] = true;//true:再計算対象あり、false:再計算対象なし
        $checkResult['再計算対象月度'] = [];
        $dao = new Tmf611Dao($this);
        //社員データ取得
        $shainData_before = $dao->selectShainData($shainData_after['argument_kigyoCode'], $shainData_after['argument_shainCode']);
        if ($shainData_before['新店舗開始日'] === '') {
            $shainData_before['新店舗開始日'] = '9999/99/99';
        }
        if ($shainData_before['新単価開始日'] === '') {
            $shainData_before['新単価開始日'] = '9999/99/99';
        }
        if ($shainData_before['新交通費開始日'] === '') {
            $shainData_before['新交通費開始日'] = '9999/99/99';
        }
        try {
            //[TMP_店舗別勤怠基本]のリスト取得
            $KintaiMasterDao = new KintaiMasterDao($this);
            $KintaiMasterDao->selectTmpKintaiMaster($shainData_after['argument_kigyoCode'], ['0' => substr($shainData_after['tenpo'], -4)]);
            //月度データ取得
            $kintaiBaseMasterData = $dao->selectKintaiBaseMasterData($shainData_after['argument_kigyoCode'], substr($shainData_after['tenpo'], -4), $shainData_after['employeeKubun']);
            //当月度
            $getsudo = $this->getGetsudo($createDateTime, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ']);
            $getsudoDate = $this->getGetsudoDate($getsudo, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ']);

            //TODO: ３次以降のみ有効
            if (true) {
                //所定時間(before)を取得
                $shainFixedTimeSetting = $dao->selectShainFixedTimeSetting($shainData_after['argument_kigyoCode'], $shainData_after['argument_shainCode'], $getsudo);
                $shainData_before = array_merge($shainData_before, $shainFixedTimeSetting);
                //所定時間(after)を取得
                $criteria['kigyoCode'] = $shainData_after['argument_kigyoCode'];
                $criteria['shainCode'] = $shainData_after['argument_shainCode'];
                $getsudo3MonthsLater = date_create_immutable($getsudo . '/01')->modify('+3 month')->format('Y/m');
                $getsudo2MonthsLater = date_create_immutable($getsudo . '/01')->modify('+2 month')->format('Y/m');
                $nextGetsudo = date_create_immutable($getsudo . '/01')->modify('+1 month')->format('Y/m');
                $preGetsudo = date_create_immutable($getsudo . '/01')->modify('-1 month')->format('Y/m');
                $beforePreGetsudo = date_create_immutable($getsudo . '/01')->modify('-2 month')->format('Y/m');
                $fixedTime = $this->getFixedTimeList($shainData_after, $criteria);
                //昨年度
                foreach ($fixedTime['fixedTime_lastYear'] as $fixedTime_lastYear) {
                    //3か月後の月度
                    if ($getsudo3MonthsLater === $fixedTime_lastYear['年月']) {
                        $shainData_after['fixedTime_getsudo3MonthsLater'] = $fixedTime_lastYear['所定時間'];
                        $shainData_after['fixedDayCount_getsudo3MonthsLater'] = $fixedTime_lastYear['所定日数'];
                    }
                    //翌々月度
                    if ($getsudo2MonthsLater === $fixedTime_lastYear['年月']) {
                        $shainData_after['fixedTime_getsudo2MonthsLater'] = $fixedTime_lastYear['所定時間'];
                        $shainData_after['fixedDayCount_getsudo2MonthsLater'] = $fixedTime_lastYear['所定日数'];
                    }
                    //翌月度
                    if ($nextGetsudo === $fixedTime_lastYear['年月']) {
                        $shainData_after['fixedTime_nextGetsudo'] = $fixedTime_lastYear['所定時間'];
                        $shainData_after['fixedDayCount_nextGetsudo'] = $fixedTime_lastYear['所定日数'];
                    }
                    //当月度
                    if ($getsudo === $fixedTime_lastYear['年月']) {
                        $shainData_after['fixedTime_currentGetsudo'] = $fixedTime_lastYear['所定時間'];
                        $shainData_after['fixedDayCount_currentGetsudo'] = $fixedTime_lastYear['所定日数'];
                    }
                    //前月度
                    if ($preGetsudo === $fixedTime_lastYear['年月']) {
                        $shainData_after['fixedTime_preGetsudo'] = $fixedTime_lastYear['所定時間'];
                        $shainData_after['fixedDayCount_preGetsudo'] = $fixedTime_lastYear['所定日数'];
                    }
                    //前々月度
                    if ($beforePreGetsudo === $fixedTime_lastYear['年月']) {
                        $shainData_after['fixedTime_beforePreGetsudo'] = $fixedTime_lastYear['所定時間'];
                        $shainData_after['fixedDayCount_beforePreGetsudo'] = $fixedTime_lastYear['所定日数'];
                    }
                }
                //今年度
                foreach ($fixedTime['fixedTime_thisYear'] as $fixedTime_thisYear) {
                    //3か月後の月度
                    if ($getsudo3MonthsLater === $fixedTime_thisYear['年月']) {
                        $shainData_after['fixedTime_getsudo3MonthsLater'] = $fixedTime_thisYear['所定時間'];
                        $shainData_after['fixedDayCount_getsudo3MonthsLater'] = $fixedTime_thisYear['所定日数'];
                    }
                    //翌々月度
                    if ($getsudo2MonthsLater === $fixedTime_thisYear['年月']) {
                        $shainData_after['fixedTime_getsudo2MonthsLater'] = $fixedTime_thisYear['所定時間'];
                        $shainData_after['fixedDayCount_getsudo2MonthsLater'] = $fixedTime_thisYear['所定日数'];
                    }
                    //翌月度
                    if ($nextGetsudo === $fixedTime_thisYear['年月']) {
                        $shainData_after['fixedTime_nextGetsudo'] = $fixedTime_thisYear['所定時間'];
                        $shainData_after['fixedDayCount_nextGetsudo'] = $fixedTime_thisYear['所定日数'];
                    }
                    //当月度
                    if ($getsudo === $fixedTime_thisYear['年月']) {
                        $shainData_after['fixedTime_currentGetsudo'] = $fixedTime_thisYear['所定時間'];
                        $shainData_after['fixedDayCount_currentGetsudo'] = $fixedTime_thisYear['所定日数'];
                    }
                    //前月度
                    if ($preGetsudo === $fixedTime_thisYear['年月']) {
                        $shainData_after['fixedTime_preGetsudo'] = $fixedTime_thisYear['所定時間'];
                        $shainData_after['fixedDayCount_preGetsudo'] = $fixedTime_thisYear['所定日数'];
                    }
                    //前々月度
                    if ($beforePreGetsudo === $fixedTime_thisYear['年月']) {
                        $shainData_after['fixedTime_beforePreGetsudo'] = $fixedTime_thisYear['所定時間'];
                        $shainData_after['fixedDayCount_beforePreGetsudo'] = $fixedTime_thisYear['所定日数'];
                    }
                }
                //来年度
                foreach ($fixedTime['fixedTime_nextYear'] as $fixedTime_nextYear) {
                    //3か月後の月度
                    if ($getsudo3MonthsLater === $fixedTime_nextYear['年月']) {
                        $shainData_after['fixedTime_getsudo3MonthsLater'] = $fixedTime_nextYear['所定時間'];
                        $shainData_after['fixedDayCount_getsudo3MonthsLater'] = $fixedTime_nextYear['所定日数'];
                    }
                    //翌々月度
                    if ($getsudo2MonthsLater === $fixedTime_nextYear['年月']) {
                        $shainData_after['fixedTime_getsudo2MonthsLater'] = $fixedTime_nextYear['所定時間'];
                        $shainData_after['fixedDayCount_getsudo2MonthsLater'] = $fixedTime_nextYear['所定日数'];
                    }
                    //翌月度
                    if ($nextGetsudo === $fixedTime_nextYear['年月']) {
                        $shainData_after['fixedTime_nextGetsudo'] = $fixedTime_nextYear['所定時間'];
                        $shainData_after['fixedDayCount_nextGetsudo'] = $fixedTime_nextYear['所定日数'];
                    }
                    //当月度
                    if ($getsudo === $fixedTime_nextYear['年月']) {
                        $shainData_after['fixedTime_currentGetsudo'] = $fixedTime_nextYear['所定時間'];
                        $shainData_after['fixedDayCount_currentGetsudo'] = $fixedTime_nextYear['所定日数'];
                    }
                    //前月度
                    if ($preGetsudo === $fixedTime_nextYear['年月']) {
                        $shainData_after['fixedTime_preGetsudo'] = $fixedTime_nextYear['所定時間'];
                        $shainData_after['fixedDayCount_preGetsudo'] = $fixedTime_nextYear['所定日数'];
                    }
                    //前々月度
                    if ($beforePreGetsudo === $fixedTime_nextYear['年月']) {
                        $shainData_after['fixedTime_beforePreGetsudo'] = $fixedTime_nextYear['所定時間'];
                        $shainData_after['fixedDayCount_beforePreGetsudo'] = $fixedTime_nextYear['所定日数'];
                    }
                }
            }
        } catch (AspitNoRecordException $e) {
            //再計算対象なし
            $checkResult['再計算対象フラグ'] = false;
            return $checkResult;
        }
        if (!$shainData_before) {
            //再計算対象なし
            $checkResult['再計算対象フラグ'] = false;
            return $checkResult;
        }
        //項目変更チェック(人件費)
        $recalculationKubun_personalCost = $this->checkItem_personalCost($shainData_before, $shainData_after);
        //項目変更チェック(交通費)
        $recalculationKubun_trafficCost = $this->checkItem_trafficCost($shainData_before, $shainData_after);
        //項目変更チェック(所属)
        $recalculationKubun_belonging = true;
        $recalculationKubun_changeTenpo = $this->checkItem_belonging($shainData_before, $shainData_after);
        if ($recalculationKubun_changeTenpo) {
            //部署CD
            if ($shainData_before['部署CD'] !== $shainData_after['busho']) {
                $recalculationKubun_belonging = false;
            }
            //新部署CD
            if ($shainData_before['新部署CD'] !== $shainData_after['newBusho']) {
                $recalculationKubun_belonging = false;
            }
        } else {
            $recalculationKubun_belonging = false;
        }
        //項目変更チェック(応援交通費)
        $recalculationKubun_ouenTrafficCost = false;
        if ($shainData_after['ouenSakiSettingsTab'] !== 'push') {
            //応援先設定タブ未押下の場合
            //応援区分
            if ($shainData_before['応援区分'] === $shainData_after['ouenPropriety']) {
                $recalculationKubun_ouenTrafficCost = true;
            }
        }
        //全項目変更なしなら処理を抜ける
        if ($recalculationKubun_personalCost && $recalculationKubun_trafficCost && $recalculationKubun_belonging && $recalculationKubun_ouenTrafficCost) {
            //再計算対象なし
            $checkResult['再計算対象フラグ'] = false;
            return $checkResult;
        }
        //3か月後の月度
        $getsudo3MonthsLater = date_create_immutable($getsudo . '/01')->modify('+3 month')->format('Y/m');
        $getsudo3MonthsLaterDate = $this->getGetsudoDate($getsudo3MonthsLater, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ']);
        //月度終了日が処理日+3か月より大きい場合は、処理日+3か月を月度終了日とする
        if (date_create_immutable($createDateTime)->format(DateTimeUtility::DATE) < $getsudo3MonthsLaterDate['to']) {
            $getsudo3MonthsLaterDate['to'] = date_create_immutable($createDateTime)->modify('+3 month')->format(DateTimeUtility::DATE);
        }
        $checkResult['再計算対象月度']['3か月後の月度']['月度'] = $getsudo3MonthsLater;
        $checkResult['再計算対象月度']['3か月後の月度']['月度開始日'] = $getsudo3MonthsLaterDate['from'];
        $checkResult['再計算対象月度']['3か月後の月度']['月度終了日'] = $getsudo3MonthsLaterDate['to'];
        //初期値設定
        $checkResult['再計算対象月度']['3か月後の月度']['再計算対象区分_人件費'] = $recalculationKubun_personalCost;
        $checkResult['再計算対象月度']['3か月後の月度']['再計算対象区分_交通費'] = $recalculationKubun_trafficCost;
        $checkResult['再計算対象月度']['3か月後の月度']['再計算対象区分_所属'] = $recalculationKubun_belonging;
        $checkResult['再計算対象月度']['3か月後の月度']['再計算対象区分_店舗変更_人件費'] = $recalculationKubun_changeTenpo;
        $checkResult['再計算対象月度']['3か月後の月度']['再計算対象区分_店舗変更_交通費'] = $recalculationKubun_changeTenpo;
        $checkResult['再計算対象月度']['3か月後の月度']['再計算対象区分_応援交通費'] = $recalculationKubun_ouenTrafficCost;
        $checkResult['再計算対象月度']['3か月後の月度']['再計算対象区分_応援人権費'] = $recalculationKubun_ouenTrafficCost;
        //翌々月度
        $getsudo2MonthsLater = date_create_immutable($getsudo . '/01')->modify('+2 month')->format('Y/m');
        $getsudo2MonthsLaterDate = $this->getGetsudoDate($getsudo2MonthsLater, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ']);
        $checkResult['再計算対象月度']['翌々月度']['月度'] = $getsudo2MonthsLater;
        $checkResult['再計算対象月度']['翌々月度']['月度開始日'] = $getsudo2MonthsLaterDate['from'];
        $checkResult['再計算対象月度']['翌々月度']['月度終了日'] = $getsudo2MonthsLaterDate['to'];
        //初期値設定
        $checkResult['再計算対象月度']['翌々月度']['再計算対象区分_人件費'] = $recalculationKubun_personalCost;
        $checkResult['再計算対象月度']['翌々月度']['再計算対象区分_交通費'] = $recalculationKubun_trafficCost;
        $checkResult['再計算対象月度']['翌々月度']['再計算対象区分_所属'] = $recalculationKubun_belonging;
        $checkResult['再計算対象月度']['翌々月度']['再計算対象区分_店舗変更_人件費'] = $recalculationKubun_changeTenpo;
        $checkResult['再計算対象月度']['翌々月度']['再計算対象区分_店舗変更_交通費'] = $recalculationKubun_changeTenpo;
        $checkResult['再計算対象月度']['翌々月度']['再計算対象区分_応援交通費'] = $recalculationKubun_ouenTrafficCost;
        $checkResult['再計算対象月度']['翌々月度']['再計算対象区分_応援人権費'] = $recalculationKubun_ouenTrafficCost;
        //翌月度
        $nextGetsudo = date_create_immutable($getsudo . '/01')->modify('+1 month')->format('Y/m');
        $nextGetsudoDate = $this->getGetsudoDate($nextGetsudo, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ']);
        $checkResult['再計算対象月度']['翌月度']['月度'] = $nextGetsudo;
        $checkResult['再計算対象月度']['翌月度']['月度開始日'] = $nextGetsudoDate['from'];
        $checkResult['再計算対象月度']['翌月度']['月度終了日'] = $nextGetsudoDate['to'];
        //初期値設定
        $checkResult['再計算対象月度']['翌月度']['再計算対象区分_人件費'] = $recalculationKubun_personalCost;
        $checkResult['再計算対象月度']['翌月度']['再計算対象区分_交通費'] = $recalculationKubun_trafficCost;
        $checkResult['再計算対象月度']['翌月度']['再計算対象区分_所属'] = $recalculationKubun_belonging;
        $checkResult['再計算対象月度']['翌月度']['再計算対象区分_店舗変更_人件費'] = $recalculationKubun_changeTenpo;
        $checkResult['再計算対象月度']['翌月度']['再計算対象区分_店舗変更_交通費'] = $recalculationKubun_changeTenpo;
        $checkResult['再計算対象月度']['翌月度']['再計算対象区分_応援交通費'] = $recalculationKubun_ouenTrafficCost;
        $checkResult['再計算対象月度']['翌月度']['再計算対象区分_応援人権費'] = $recalculationKubun_ouenTrafficCost;
        //当月度
        $checkResult['再計算対象月度']['当月度']['月度'] = $getsudo;
        $checkResult['再計算対象月度']['当月度']['月度開始日'] = $getsudoDate['from'];
        $checkResult['再計算対象月度']['当月度']['月度終了日'] = $getsudoDate['to'];
        //初期値設定
        $checkResult['再計算対象月度']['当月度']['再計算対象区分_人件費'] = $recalculationKubun_personalCost;
        $checkResult['再計算対象月度']['当月度']['再計算対象区分_交通費'] = $recalculationKubun_trafficCost;
        $checkResult['再計算対象月度']['当月度']['再計算対象区分_所属'] = $recalculationKubun_belonging;
        $checkResult['再計算対象月度']['当月度']['再計算対象区分_店舗変更_人件費'] = $recalculationKubun_changeTenpo;
        $checkResult['再計算対象月度']['当月度']['再計算対象区分_店舗変更_交通費'] = $recalculationKubun_changeTenpo;
        $checkResult['再計算対象月度']['当月度']['再計算対象区分_応援交通費'] = $recalculationKubun_ouenTrafficCost;
        $checkResult['再計算対象月度']['当月度']['再計算対象区分_応援人権費'] = $recalculationKubun_ouenTrafficCost;
        //前月度
        $preGetsudo = date_create_immutable($getsudo . '/01')->modify('-1 month')->format('Y/m');
        $preGetsudoDate = $this->getGetsudoDate($preGetsudo, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ']);
        $checkResult['再計算対象月度']['前月度']['月度'] = $preGetsudo;
        $checkResult['再計算対象月度']['前月度']['月度開始日'] = $preGetsudoDate['from'];
        $checkResult['再計算対象月度']['前月度']['月度終了日'] = $preGetsudoDate['to'];
        //初期値設定
        $checkResult['再計算対象月度']['前月度']['再計算対象区分_人件費'] = $recalculationKubun_personalCost;
        $checkResult['再計算対象月度']['前月度']['再計算対象区分_交通費'] = $recalculationKubun_trafficCost;
        $checkResult['再計算対象月度']['前月度']['再計算対象区分_所属'] = $recalculationKubun_belonging;
        $checkResult['再計算対象月度']['前月度']['再計算対象区分_店舗変更_人件費'] = $recalculationKubun_changeTenpo;
        $checkResult['再計算対象月度']['前月度']['再計算対象区分_店舗変更_交通費'] = $recalculationKubun_changeTenpo;
        $checkResult['再計算対象月度']['前月度']['再計算対象区分_応援交通費'] = $recalculationKubun_ouenTrafficCost;
        $checkResult['再計算対象月度']['前月度']['再計算対象区分_応援人権費'] = $recalculationKubun_ouenTrafficCost;
        //前々月度
        $beforePreGetsudo = date_create_immutable($getsudo . '/01')->modify('-2 month')->format('Y/m');
        $beforePreGetsudoDate = $this->getGetsudoDate($beforePreGetsudo, $kintaiBaseMasterData['締日'], $kintaiBaseMasterData['月度ﾌﾗｸﾞ']);
        $checkResult['再計算対象月度']['前々月度']['月度'] = $beforePreGetsudo;
        $checkResult['再計算対象月度']['前々月度']['月度開始日'] = $beforePreGetsudoDate['from'];
        $checkResult['再計算対象月度']['前々月度']['月度終了日'] = $beforePreGetsudoDate['to'];
        //初期値設定
        $checkResult['再計算対象月度']['前々月度']['再計算対象区分_人件費'] = $recalculationKubun_personalCost;
        $checkResult['再計算対象月度']['前々月度']['再計算対象区分_交通費'] = $recalculationKubun_trafficCost;
        $checkResult['再計算対象月度']['前々月度']['再計算対象区分_所属'] = $recalculationKubun_belonging;
        $checkResult['再計算対象月度']['前々月度']['再計算対象区分_店舗変更_人件費'] = $recalculationKubun_changeTenpo;
        $checkResult['再計算対象月度']['前々月度']['再計算対象区分_店舗変更_交通費'] = $recalculationKubun_changeTenpo;
        $checkResult['再計算対象月度']['前々月度']['再計算対象区分_応援交通費'] = $recalculationKubun_ouenTrafficCost;
        $checkResult['再計算対象月度']['前々月度']['再計算対象区分_応援人権費'] = $recalculationKubun_ouenTrafficCost;
        //月度ごとに再計算判定処理
        foreach ($checkResult['再計算対象月度'] as &$data) {
            //勤怠締めチェック（B_勤怠実績締集計F）
            $existShimeTotal = $dao->selectExistKintaiShimeTotal_check($shainData_after['argument_kigyoCode'], $shainData_after['argument_shainCode'], $data['月度']);
            if ($existShimeTotal) {
                //存在する場合、その月度は再計算対象外となる
                $data['再計算対象区分_人件費'] = true;
                $data['再計算対象区分_交通費'] = true;
                $data['再計算対象区分_所属'] = true;
                $data['再計算対象区分_店舗変更_人件費'] = true;
                $data['再計算対象区分_店舗変更_交通費'] = true;
                $data['再計算対象区分_応援交通費'] = true;
                $data['再計算対象区分_応援人権費'] = true;
            } else {
                try {
                    //存在しない場合
                    //再計算対象チェック（B_勤怠実績再計算対象）
                    $recalculationKubun = $dao->selectRecalculationKubun($shainData_after['argument_kigyoCode'], $shainData_after['argument_shainCode'], $data['月度'], self::INPUT_MOTO_KUBUN);
                    //存在する場合、その月度は再計算対象外となる
                    $recalculationKubun = substr('000' . $recalculationKubun, -3);
                    //所属
                    if (substr($recalculationKubun, -3, 1) === '1') {
                        $data['再計算対象区分_所属'] = true;
                    }
                    //交通費
                    if (substr($recalculationKubun, -2, 1) === '1') {
                        $data['再計算対象区分_交通費'] = true;
                        $data['再計算対象区分_店舗変更_交通費'] = true;
                        $data['再計算対象区分_応援交通費'] = true;
                    }
                    //人件費
                    if (substr($recalculationKubun, -1) === '1') {
                        $data['再計算対象区分_人件費'] = true;
                        $data['再計算対象区分_店舗変更_人件費'] = true;
                        $data['再計算対象区分_応援人権費'] = true;
                    }
                } catch (AspitNoRecordException $e) {
                }
            }
        }

        //月度ごとに項目判定処理
        foreach ($checkResult['再計算対象月度'] as $key => &$data) {
            //人件費
            if (!$data['再計算対象区分_人件費']) {
                //項目ごとに判定処理
                if ($this->checkRecalculation_personalCost($shainData_before, $shainData_after, $data)) {
                    //再計算対象なしの場合は、『人件費』に対象外をセット
                    $data['再計算対象区分_人件費'] = true;
                } else {
                    //再計算対象ありの場合は、『店舗変更（人件費）』に対象外をセット（影響チェックを行う必要がないため）
                    $data['再計算対象区分_店舗変更_人件費'] = true;
                }
            }
            //交通費
            if (!$data['再計算対象区分_交通費']) {
                //項目ごとに判定処理
                if ($this->checkRecalculation_trafficCost($shainData_before, $shainData_after, $data)) {
                    //再計算対象なしの場合は、『交通費』に対象外をセット
                    $data['再計算対象区分_交通費'] = true;
                } else {
                    //再計算対象ありの場合は、『店舗変更（交通費）』『応援交通費』に対象外をセット（影響チェックを行う必要がないため）
                    $data['再計算対象区分_店舗変更_交通費'] = true;
                    $data['再計算対象区分_応援交通費'] = true;
                }
            }
            //所属
            if (!$data['再計算対象区分_所属']) {
                //項目ごとに判定処理
                if ($this->checkRecalculation_startDate($data, '店舗', $shainData_before, $shainData_after)) {
                    //再計算対象なしの場合は、『所属』に対象外をセット
                    $data['再計算対象区分_所属'] = true;
                }
            }
            //店舗変更（人件費）
            if (!$data['再計算対象区分_店舗変更_人件費']) {
                if (!$this->checkRecalculation_changeTenpo($shainData_before, $shainData_after, $data, '再計算対象区分_店舗変更_人件費')) {
                    //再計算対象ありの場合は、『人件費』は再計算対象
                    $data['再計算対象区分_人件費'] = false;
                }
            }
            //店舗変更（交通費）
            //交通費区分=2(日単位：上限あり)かつ交通費上限=0の場合のみチェック
            if ($shainData_after['trafficCostSupplyKubun'] === ShainMaster::TRAFFIC_COST_KUBUN_DAY_LIMIT) {
                if (!$data['再計算対象区分_店舗変更_交通費']) {
                    if (!$this->checkRecalculation_changeTenpo($shainData_before, $shainData_after, $data, '再計算対象区分_店舗変更_交通費')) {
                        //再計算対象ありの場合は、『応援交通費』に対象外をセット（影響チェックを行う必要がないため）
                        $data['再計算対象区分_応援交通費'] = true;
                        //再計算対象ありの場合は、『交通費』は再計算対象
                        $data['再計算対象区分_交通費'] = false;
                    }
                }
            }
            //応援交通費・単価UP設定
            if ($key === '当月度') {
                $result = $this->checkItem_ouenTrafficCost($shainData_before, $shainData_after);
                if ($result['trafficCost']) {
                    $checkResult['再計算対象月度']['当月度']['再計算対象区分_応援交通費'] = true;
                    $checkResult['再計算対象月度']['前月度']['再計算対象区分_応援交通費'] = true;
                    $checkResult['再計算対象月度']['前々月度']['再計算対象区分_応援交通費'] = true;
                }
                if ($result['personalCost']) {
                    $checkResult['再計算対象月度']['当月度']['再計算対象区分_応援人権費'] = true;
                    $checkResult['再計算対象月度']['前月度']['再計算対象区分_応援人権費'] = true;
                    $checkResult['再計算対象月度']['前々月度']['再計算対象区分_応援人権費'] = true;
                }
            }
            if (!$data['再計算対象区分_応援交通費'] || !$data['再計算対象区分_応援人権費']) {
                //応援データの存在チェック
                if ($dao->selectExistOuenData($shainData_after['argument_kigyoCode'], $shainData_after['argument_shainCode'], $data['月度開始日'], $data['月度終了日'])) {
                    if (!$data['再計算対象区分_応援交通費']) {
                        //応援データありの場合は、『交通費』は再計算対象
                        $data['再計算対象区分_交通費'] = false;
                    }
                    if (!$data['再計算対象区分_応援人権費']) {
                        //応援データありの場合は、『人権費』は再計算対象
                        $data['再計算対象区分_人件費'] = false;
                    }
                }
            }
        }
        //再計算対象あり
        return $checkResult;
    }

    /**
     * 項目変更チェック処理(人件費)。
     *
     * @param array $shainData_before
     * @param array $shainData_after
     * @return bool true:再計算対象なし、false:再計算対象あり
     */
    private function checkItem_personalCost(array $shainData_before, array $shainData_after): bool
    {
        //社員区分
        if ($shainData_before['社員区分'] !== $shainData_after['employeeKubun']) {
            return false;
        }
        //給与区分
        if ($shainData_before['給与区分'] !== $shainData_after['salaryKubun']) {
            return false;
        }
        //新単価開始日
        if ($shainData_before['新単価開始日'] !== $shainData_after['newTankaStartDate']) {
            return false;
        }
        //変更前の給与データ（旧）
        $salaryData_before['月給'] = $shainData_before['月給'];
        $salaryData_before['日給'] = $shainData_before['日給'];
        $salaryData_before['基本単価'] = $shainData_before['基本単価'];
        $salaryData_before['単価1'] = $shainData_before['単価1'];
        $salaryData_before['単価2'] = $shainData_before['単価2'];
        $salaryData_before['単価3'] = $shainData_before['単価3'];
        $salaryData_before['単価4'] = $shainData_before['単価4'];
        $salaryData_before['単価UP適用区分'] = $shainData_before['単価UP適用区分'];
        //変更後の給与データ（旧）
        $salaryData_after['給与区分'] = $shainData_after['salaryKubun'];
        $salaryData_after['月給'] = $shainData_after['salaryOfMonth'];
        $salaryData_after['日給'] = $shainData_after['salaryOfDay'];
        $salaryData_after['基本単価'] = $shainData_after['baseTanka'];
        $salaryData_after['単価1'] = $shainData_after['tanka1'];
        $salaryData_after['単価2'] = $shainData_after['tanka2'];
        $salaryData_after['単価3'] = $shainData_after['tanka3'];
        $salaryData_after['単価4'] = $shainData_after['tanka4'];
        $salaryData_after['単価UP適用区分'] = $shainData_after['tankaUpKubun'];
        //人件費・旧項目
        if (!$this->checkRecalculation_personalCost_tanka($salaryData_before, $salaryData_after)) {
            return false;
        }
        if ($shainData_after['newTankaStartDate'] !== '9999/99/99') {
            //変更前の給与データ（新）
            $salaryData_before['月給'] = $shainData_before['新月給'];
            $salaryData_before['日給'] = $shainData_before['新日給'];
            $salaryData_before['基本単価'] = $shainData_before['新基本単価'];
            $salaryData_before['単価1'] = $shainData_before['新単価1'];
            $salaryData_before['単価2'] = $shainData_before['新単価2'];
            $salaryData_before['単価3'] = $shainData_before['新単価3'];
            $salaryData_before['単価4'] = $shainData_before['新単価4'];
            $salaryData_before['単価UP適用区分'] = $shainData_before['新単価UP適用区分'];
            //変更後の給与データ（新）
            $salaryData_after['月給'] = $shainData_after['newSalaryOfMonth'];
            $salaryData_after['日給'] = $shainData_after['newSalaryOfDay'];
            $salaryData_after['基本単価'] = $shainData_after['newBaseTanka'];
            $salaryData_after['単価1'] = $shainData_after['newTanka1'];
            $salaryData_after['単価2'] = $shainData_after['newTanka2'];
            $salaryData_after['単価3'] = $shainData_after['newTanka3'];
            $salaryData_after['単価4'] = $shainData_after['newTanka4'];
            $salaryData_after['単価UP適用区分'] = $shainData_after['newTankaUpKubun'];
            //人件費・新項目
            if (!$this->checkRecalculation_personalCost_tanka($salaryData_before, $salaryData_after)) {
                return false;
            }
        }

        //変更前の超過時間データ
        $salaryData_before['基本勤務時間0'] = $shainData_before['基本勤務時間0'];
        $salaryData_before['基本勤務時間1'] = $shainData_before['基本勤務時間1'];
        $salaryData_before['基本勤務時間2'] = $shainData_before['基本勤務時間2'];
        $salaryData_before['基本勤務時間3'] = $shainData_before['基本勤務時間3'];
        $salaryData_before['基本勤務時間4'] = $shainData_before['基本勤務時間4'];
        $salaryData_before['基本勤務時間5'] = $shainData_before['基本勤務時間5'];
        $salaryData_before['基本勤務時間6'] = $shainData_before['基本勤務時間6'];
        $salaryData_before['基本勤務時間7'] = $shainData_before['基本勤務時間7'];
        //変更後の超過時間データ
        $salaryData_after['基本勤務時間0'] = $shainData_after['overtime_0'];
        $salaryData_after['基本勤務時間1'] = $shainData_after['overtime_1'];
        $salaryData_after['基本勤務時間2'] = $shainData_after['overtime_2'];
        $salaryData_after['基本勤務時間3'] = $shainData_after['overtime_3'];
        $salaryData_after['基本勤務時間4'] = $shainData_after['overtime_4'];
        $salaryData_after['基本勤務時間5'] = $shainData_after['overtime_5'];
        $salaryData_after['基本勤務時間6'] = $shainData_after['overtime_6'];
        $salaryData_after['基本勤務時間7'] = $shainData_after['overtime_7'];
        //超過時間
        if (!$this->checkRecalculation_personalCost_overTime($salaryData_before, $salaryData_after)) {
            return false;
        }

        //研修単価区分が「使用しない」でないこと
        if ($shainData_before['研修単価区分'] !== '1' or $shainData_after['trainingTankaKubun'] !== '1') {
            //研修者区分
            if ($shainData_before['研修者区分'] !== $shainData_after['traineeKubun']) {
                return false;
            }
            //研修期間
            if ($shainData_before['研修期間'] !== $shainData_after['trainingPeriod']) {
                return false;
            }
            //研修在籍期間月日区分
            if ($shainData_before['研修在籍期間月日区分'] !== $shainData_after['enrollmentKubun']) {
                return false;
            }
            //研修期間区分
            if ($shainData_before['研修期間区分'] !== $shainData_after['trainingPeriodKubun']) {
                return false;
            }
            //研修単価区分
            if ($shainData_before['研修単価区分'] !== $shainData_after['trainingTankaKubun']) {
                return false;
            }
            //研修時給
            if ($shainData_before['研修時給'] !== $shainData_after['trainingSalaryOfHour']) {
                return false;
            }
            //研修日給
            if ($shainData_before['研修日給'] !== $shainData_after['trainingSalaryOfDay']) {
                return false;
            }
        }

        //TODO: ３次以降のみ有効
        if (true) {
            if ($shainData_after['salaryKubun'] === ShainMaster::SALARY_KUBUN_MONTH) {
                //給与区分：月給
                //所定時間_3か月後の月度
                if ($shainData_before['所定時間_3か月後の月度'] !== $shainData_after['fixedTime_getsudo3MonthsLater']) {
                    return false;
                }
                //所定日数_3か月後の月度
                if ($shainData_before['所定日数_3か月後の月度'] !== $shainData_after['fixedDayCount_getsudo3MonthsLater']) {
                    return false;
                }
                //所定時間_翌々月度
                if ($shainData_before['所定時間_翌々月度'] !== $shainData_after['fixedTime_getsudo2MonthsLater']) {
                    return false;
                }
                //所定日数_翌々月度
                if ($shainData_before['所定日数_翌々月度'] !== $shainData_after['fixedDayCount_getsudo2MonthsLater']) {
                    return false;
                }
                //所定時間_翌月度
                if ($shainData_before['所定時間_翌月度'] !== $shainData_after['fixedTime_nextGetsudo']) {
                    return false;
                }
                //所定日数_翌月度
                if ($shainData_before['所定日数_翌月度'] !== $shainData_after['fixedDayCount_nextGetsudo']) {
                    return false;
                }
                //所定時間_当月度
                if ($shainData_before['所定時間_当月度'] !== $shainData_after['fixedTime_currentGetsudo']) {
                    return false;
                }
                //所定日数_当月度
                if ($shainData_before['所定日数_当月度'] !== $shainData_after['fixedDayCount_currentGetsudo']) {
                    return false;
                }
                //所定時間_前月度
                if ($shainData_before['所定時間_前月度'] !== $shainData_after['fixedTime_preGetsudo']) {
                    return false;
                }
                //所定日数_前月度
                if ($shainData_before['所定日数_前月度'] !== $shainData_after['fixedDayCount_preGetsudo']) {
                    return false;
                }
                //所定時間_前々月度
                if ($shainData_before['所定時間_前々月度'] !== $shainData_after['fixedTime_beforePreGetsudo']) {
                    return false;
                }
                //所定日数_前々月度
                if ($shainData_before['所定日数_前々月度'] !== $shainData_after['fixedDayCount_beforePreGetsudo']) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * 項目変更チェック処理(交通費)。
     *
     * @param array $shainData_before
     * @param array $shainData_after
     * @return bool true:再計算対象なし、false:再計算対象あり
     */
    private function checkItem_trafficCost(array $shainData_before, array $shainData_after): bool
    {
        //交通費適用区分
        if ($shainData_before['交通費適用区分'] !== $shainData_after['trafficCostKubun']) {
            return false;
        }
        //交通費支給区分
        if ($shainData_before['交通費区分'] !== $shainData_after['trafficCostSupplyKubun']) {
            return false;
        }
        if ($shainData_after['trafficCostSupplyKubun'] === ShainMaster::TRAFFIC_COST_KUBUN_DAY_LIMIT) {
            //交通費支給区分：日単位(上限あり)
            //交通費上限
            if (intval($shainData_before['交通費上限']) !== intval($shainData_after['maxTrafficCost'])) {
                return false;
            }
        }
        //新交通費開始日
        if ($shainData_before['新交通費開始日'] !== $shainData_after['newTrafficCostStartDate']) {
            return false;
        }
        //交通費
        if ($shainData_before['交通費'] !== $shainData_after['trafficCost']) {
            return false;
        }
        if ($shainData_after['newTrafficCostStartDate'] !== '9999/99/99') {
            //新交通費
            if ($shainData_before['新交通費'] !== $shainData_after['newTrafficCost']) {
                return false;
            }
        }
        //通勤距離
        if (intval($shainData_before['通勤距離']) !== intval($shainData_after['myCarDistance'])) {
            return false;
        }

        return true;
    }

    /**
     * 項目変更チェック処理(所属)。
     *
     * @param array $shainData_before
     * @param array $shainData_after
     * @return bool true:再計算対象なし、false:再計算対象あり
     */
    private function checkItem_belonging(array $shainData_before, array $shainData_after): bool
    {
        //新店舗開始日
        if ($shainData_before['新店舗開始日'] !== $shainData_after['newTenpoStartDate']) {
            return false;
        }
        //店舗CD
        if ($shainData_before['店舗CD'] !== $shainData_after['tenpo']) {
            return false;
        }
        //新店舗CD
        if ($shainData_before['新店舗CD'] !== $shainData_after['newTenpo']) {
            return false;
        }
        return true;
    }

    /**
     * 項目変更チェック処理(応援交通費・単価UP設定)。
     *
     * @param array $shainData_before
     * @param array $shainData_after
     * @return array
     * @throws AspitDatabaseException
     */
    private function checkItem_ouenTrafficCost(array $shainData_before, array $shainData_after): array
    {
        $result = [
            'trafficCost'  => true,//交通費⇒true:再計算対象なし、false:再計算対象あり
            'personalCost' => true,//人件費⇒true:再計算対象なし、false:再計算対象あり
        ];
        $dao = new Tmf611Dao($this);
        //応援可能先店舗タブを押下してない場合は再計算対象外
        if ($shainData_after['ouenSakiSettingsTab'] !== 'push') {
            //応援先設定タブ未押下の場合
            //応援区分
            if ($shainData_before['応援区分'] === $shainData_after['ouenPropriety']) {
                $result['trafficCost'] = true;
                $result['personalCost'] = true;
                return $result;
            }
        }
        //応援区分：無の場合もチェックなし
        if ($shainData_before['応援区分'] === '0' && $shainData_after['ouenPropriety'] === ShainMaster::OUEN_KUBUN_IMPOSSIBLE) {
            $result['trafficCost'] = true;
            $result['personalCost'] = true;
            return $result;
        }
        //応援区分を有⇒無に変更した場合も再計算対象外
        if ($shainData_before['応援区分'] === '1' && $shainData_after['ouenPropriety'] === ShainMaster::OUEN_KUBUN_IMPOSSIBLE) {
            $result['trafficCost'] = true;
            $result['personalCost'] = true;
            return $result;
        }
        //①マスタ（M_従業員別応援先店舗）のデータを取得
        $ouenTenpoDataList = $dao->selectOuenTenpoDataList($shainData_after['argument_kigyoCode'], $shainData_after['argument_shainCode']);
        foreach ($ouenTenpoDataList as &$ouenTenpoData) {
            $ouenTenpoData['応援交通費'] = (string)((int)$ouenTenpoData['応援交通費']);
            $ouenTenpoData['単価UP設定'] = (string)((float)$ouenTenpoData['単価UP設定']);
        }
        //店舗マスタ取得
        $shainData_after['baseDate'] = $this->getBaseDate();
        $tenpoDataList = $dao->selectTenpoDataList($shainData_after);
        if (!$tenpoDataList) {
            $result['trafficCost'] = false;
            $result['personalCost'] = false;
            return $result;
        }
        //②画面項目を取得
        return $this->checkOuenTenpoList($ouenTenpoDataList, $shainData_after);
    }

    /**
     * 再計算対象チェック(人件費_単価)。
     *
     * @param array $salaryData_before
     * @param array $salaryData_after
     * @return bool true:再計算対象なし、false:再計算対象あり
     */
    private function checkRecalculation_personalCost_tanka(array $salaryData_before, array $salaryData_after): bool
    {
        switch ($salaryData_after['給与区分']) {
            case ShainMaster::SALARY_KUBUN_MONTH:
                //給与区分：月給
                //月給
                if ($salaryData_before['月給'] !== $salaryData_after['月給']) {
                    return false;
                }
                break;
            case ShainMaster::SALARY_KUBUN_DAY:
                //給与区分：日給
                //日給
                if ($salaryData_before['日給'] !== $salaryData_after['日給']) {
                    return false;
                }
                break;
            case ShainMaster::SALARY_KUBUN_HOUR:
                //給与区分：時給
                //基本単価
                if ($salaryData_before['基本単価'] !== $salaryData_after['基本単価']) {
                    return false;
                }
                //単価1
                if ($salaryData_before['単価1'] !== $salaryData_after['単価1']) {
                    return false;
                }
                //単価2
                if ($salaryData_before['単価2'] !== $salaryData_after['単価2']) {
                    return false;
                }
                //単価3
                if ($salaryData_before['単価3'] !== $salaryData_after['単価3']) {
                    return false;
                }
                //単価4
                if ($salaryData_before['単価4'] !== $salaryData_after['単価4']) {
                    return false;
                }
                //単価UP適用区分
                if ($salaryData_before['単価UP適用区分'] !== $salaryData_after['単価UP適用区分']) {
                    return false;
                }
                break;
        }
        return true;
    }

    /**
     * 再計算対象チェック(人件費_超過時間)。
     *
     * 基本勤務時間0～7（超過時間）に変更がある場合、再計算対象ありと判断する。
     * @param array $salaryData_before 変更前データ
     * @param array $salaryData_after  変更後データ
     * @return bool true:再計算対象なし、false:再計算対象あり
     */
    private function checkRecalculation_personalCost_overTime(array $salaryData_before, array $salaryData_after): bool
    {
        //基本勤務時間0～7（超過時間）の一致検証
        $list = ['基本勤務時間0', '基本勤務時間1', '基本勤務時間2', '基本勤務時間3', '基本勤務時間4', '基本勤務時間5', '基本勤務時間6', '基本勤務時間7'];
        foreach ($list as $key) {
            if ($salaryData_before[$key] !== $salaryData_after[$key]) {
                return false;
            }
        }
        return true;
    }

    /**
     * 再計算対象チェック(人件費)。
     *
     * @param array $shainData_before
     * @param array $shainData_after
     * @param array $data
     * @return bool true:再計算対象なし、false:再計算対象あり
     */
    private function checkRecalculation_personalCost(array $shainData_before, array $shainData_after, array $data): bool
    {
        //人件費
        //社員区分
        //(前)ﾊﾟｰﾄ→(後)ｱﾙﾊﾞｲﾄ、(前)ｱﾙﾊﾞｲﾄ→(後)ﾊﾟｰﾄの場合は変更なし
        switch ($shainData_before['社員区分']) {
            case ShainMaster::SHAIN_KUBUN_SHAIN:
                //社員区分：社員
                //ﾊﾟｰﾄ or ｱﾙﾊﾞｲﾄに変更した場合は再計算対象
                if ($shainData_after['employeeKubun'] === ShainMaster::SHAIN_KUBUN_PART || $shainData_after['employeeKubun'] === ShainMaster::SHAIN_KUBUN_ARBEIT) {
                    return false;
                }
                break;
            case ShainMaster::SHAIN_KUBUN_PART:
            case ShainMaster::SHAIN_KUBUN_ARBEIT:
                //社員区分：パート,アルバイト
                //社員に変更した場合は再計算対象
                if ($shainData_after['employeeKubun'] === ShainMaster::SHAIN_KUBUN_SHAIN) {
                    return false;
                }
                break;
        }
        //変更前の給与データ（旧）
        $salaryData_old['前_月給'] = $shainData_before['月給'];
        $salaryData_old['前_日給'] = $shainData_before['日給'];
        $salaryData_old['前_基本単価'] = $shainData_before['基本単価'];
        $salaryData_old['前_単価1'] = $shainData_before['単価1'];
        $salaryData_old['前_単価2'] = $shainData_before['単価2'];
        $salaryData_old['前_単価3'] = $shainData_before['単価3'];
        $salaryData_old['前_単価4'] = $shainData_before['単価4'];
        //変更後の給与データ（旧）
        $salaryData_old['後_月給'] = $shainData_after['salaryOfMonth'];
        $salaryData_old['後_日給'] = $shainData_after['salaryOfDay'];
        $salaryData_old['後_基本単価'] = $shainData_after['baseTanka'];
        $salaryData_old['後_単価1'] = $shainData_after['tanka1'];
        $salaryData_old['後_単価2'] = $shainData_after['tanka2'];
        $salaryData_old['後_単価3'] = $shainData_after['tanka3'];
        $salaryData_old['後_単価4'] = $shainData_after['tanka4'];
        //給与区分
        if ($shainData_before['給与区分'] !== $shainData_after['salaryKubun']) {
            return false;
        }
        //新単価開始日
        if (!$this->checkRecalculation_startDate($data, '単価', $shainData_before, $shainData_after)) {
            return false;
        }

        //研修単価区分が「使用しない」でないこと
        if ($shainData_before['研修単価区分'] !== '1' or $shainData_after['trainingTankaKubun'] !== '1') {
            //研修者区分
            if ($shainData_before['研修者区分'] !== $shainData_after['traineeKubun']) {
                return false;
            }
            //研修期間
            if ($shainData_before['研修期間'] !== $shainData_after['trainingPeriod']) {
                return false;
            }
            //研修在籍期間月日区分
            if ($shainData_before['研修在籍期間月日区分'] !== $shainData_after['enrollmentKubun']) {
                return false;
            }
            //研修期間区分
            if ($shainData_before['研修期間区分'] !== $shainData_after['trainingPeriodKubun']) {
                return false;
            }
            //研修単価区分
            if ($shainData_before['研修単価区分'] !== $shainData_after['trainingTankaKubun']) {
                return false;
            }
            //研修時給
            if ($shainData_before['研修時給'] !== $shainData_after['trainingSalaryOfHour']) {
                return false;
            }
            //研修日給
            if ($shainData_before['研修日給'] !== $shainData_after['trainingSalaryOfDay']) {
                return false;
            }
        }

        //変更後の基本勤務時間0～7（超過時間）
        $salaryData_overTime_after['基本勤務時間0'] = $shainData_after['overtime_0'];
        $salaryData_overTime_after['基本勤務時間1'] = $shainData_after['overtime_1'];
        $salaryData_overTime_after['基本勤務時間2'] = $shainData_after['overtime_2'];
        $salaryData_overTime_after['基本勤務時間3'] = $shainData_after['overtime_3'];
        $salaryData_overTime_after['基本勤務時間4'] = $shainData_after['overtime_4'];
        $salaryData_overTime_after['基本勤務時間5'] = $shainData_after['overtime_5'];
        $salaryData_overTime_after['基本勤務時間6'] = $shainData_after['overtime_6'];
        $salaryData_overTime_after['基本勤務時間7'] = $shainData_after['overtime_7'];
        //変更後の基本勤務時間0～7（超過時間）の一致検証
        $list = ['基本勤務時間0', '基本勤務時間1', '基本勤務時間2', '基本勤務時間3', '基本勤務時間4', '基本勤務時間5', '基本勤務時間6', '基本勤務時間7'];
        foreach ($list as $key) {
            if ($shainData_before[$key] !== $salaryData_overTime_after[$key]) {
                return false;
            }
        }

        //TODO: ３次以降のみ有効
        if (true) {
            if ($shainData_after['salaryKubun'] === ShainMaster::SALARY_KUBUN_MONTH) {
                //給与区分：月給
                switch ($key) {
                    //TODO(松本) ここに翌月度、翌々月度、3か月後の月度も入れそうだけどそもそも既存が？（$keyに本当にそれ入ってくる想定なのか？）
                    case '当月度':
                        //所定時間_当月度
                        if ($shainData_before['所定時間_当月度'] !== $shainData_after['fixedTime_currentGetsudo']) {
                            return false;
                        }
                        //所定日数_当月度
                        if ($shainData_before['所定日数_当月度'] !== $shainData_after['fixedDayCount_currentGetsudo']) {
                            return false;
                        }
                        break;
                    case '前月度':
                        //所定時間_前月度
                        if ($shainData_before['所定時間_前月度'] !== $shainData_after['fixedTime_preGetsudo']) {
                            return false;
                        }
                        //所定日数_前月度
                        if ($shainData_before['所定日数_前月度'] !== $shainData_after['fixedDayCount_preGetsudo']) {
                            return false;
                        }
                        break;
                    case '前々月度':
                        //所定時間_前々月度
                        if ($shainData_before['所定時間_前々月度'] !== $shainData_after['fixedTime_beforePreGetsudo']) {
                            return false;
                        }
                        //所定日数_前々月度
                        if ($shainData_before['所定日数_前々月度'] !== $shainData_after['fixedDayCount_beforePreGetsudo']) {
                            return false;
                        }
                        break;
                }
            }
        }
        //0円チェック
        $keys = array_keys($salaryData_old, '0', true);
        if (count($keys) === count($salaryData_old)) {
            if ($shainData_after['newTankaStartDate'] === '9999/99/99') {
                return true;
            } else {
                //変更前の給与データ（新）
                $salaryData_new['前_月給'] = $shainData_before['新月給'];
                $salaryData_new['前_日給'] = $shainData_before['新日給'];
                $salaryData_new['前_基本単価'] = $shainData_before['新基本単価'];
                $salaryData_new['前_単価1'] = $shainData_before['新単価1'];
                $salaryData_new['前_単価2'] = $shainData_before['新単価2'];
                $salaryData_new['前_単価3'] = $shainData_before['新単価3'];
                $salaryData_new['前_単価4'] = $shainData_before['新単価4'];
                //変更後の給与データ（新）
                $salaryData_new['後_月給'] = $shainData_after['newSalaryOfMonth'];
                $salaryData_new['後_日給'] = $shainData_after['newSalaryOfDay'];
                $salaryData_new['後_基本単価'] = $shainData_after['newBaseTanka'];
                $salaryData_new['後_単価1'] = $shainData_after['newTanka1'];
                $salaryData_new['後_単価2'] = $shainData_after['newTanka2'];
                $salaryData_new['後_単価3'] = $shainData_after['newTanka3'];
                $salaryData_new['後_単価4'] = $shainData_after['newTanka4'];
                $keys = array_keys($salaryData_new, '0', true);
                if (count($keys) === count($salaryData_new)) {
                    return true;
                }
            }
        }

        return true;
    }

    /**
     * 再計算対象チェック(交通費_単価)。
     *
     * @param array $trafficCostData_before
     * @param array $trafficCostData_after
     * @return bool true:再計算対象なし、false:再計算対象あり
     */
    private function checkRecalculation_trafficCost_tanka(array $trafficCostData_before, array $trafficCostData_after): bool
    {
        //交通費
        if ($trafficCostData_before['交通費'] !== $trafficCostData_after['交通費']) {
            return false;
        }
        return true;
    }

    /**
     * 再計算対象チェック(交通費_所属)。
     *
     * @param array $belongingData_before
     * @param array $belongingData_after
     * @return bool true:再計算対象なし、false:再計算対象あり
     */
    private function checkRecalculation_trafficCost_belonging(array $belongingData_before, array $belongingData_after): bool
    {
        //店舗CD
        if ($belongingData_before['店舗CD'] !== $belongingData_after['店舗CD']) {
            return false;
        }
        //部署CD
        if ($belongingData_before['部署CD'] !== $belongingData_after['部署CD']) {
            return false;
        }
        return true;
    }

    /**
     * 再計算対象チェック(交通費)。
     *
     * @param array $shainData_before
     * @param array $shainData_after
     * @param array $data
     * @return bool true:再計算対象なし、false:再計算対象あり
     */
    private function checkRecalculation_trafficCost(array $shainData_before, array $shainData_after, array $data): bool
    {
        //交通費適用区分
        if ($shainData_before['交通費適用区分'] !== $shainData_after['trafficCostKubun']) {
            return false;
        }
        if ($shainData_after['trafficCostKubun'] === ShainMaster::TRAFFIC_COST_APPLY_KUBUN_NORMAL) {
            //交通費適用区分：交通費
            //交通費
            if ($shainData_before['交通費'] === '0' && $shainData_after['trafficCost'] === '0') {
                if ($shainData_after['newTrafficCostStartDate'] === '9999/99/99') {
                    return true;
                } else {
                    if ($shainData_before['新交通費'] === '0' && $shainData_after['newTrafficCost'] === '0') {
                        return true;
                    }
                }
            }
            //新交通費開始日
            if (!$this->checkRecalculation_startDate($data, '交通費', $shainData_before, $shainData_after)) {
                return false;
            }
        } else {
            //交通費適用区分：マイカー通勤
            //通勤距離
            if ($shainData_before['通勤距離'] !== $shainData_after['myCarDistance']) {
                return false;
            }
        }
        //交通費区分
        if ($shainData_before['交通費区分'] !== $shainData_after['trafficCostSupplyKubun']) {
            return false;
        }
        if ($shainData_after['trafficCostSupplyKubun'] === ShainMaster::TRAFFIC_COST_KUBUN_DAY_LIMIT) {
            //交通費支給区分：日単位(上限あり)
            //交通費上限
            if ($shainData_before['交通費上限'] !== $shainData_after['maxTrafficCost']) {
                return false;
            }
        }

        return true;
    }

    /**
     * 再計算対象チェック(店舗変更)。
     *
     * @param array  $shainData_before
     * @param array  $shainData_after
     * @param array  $data
     * @param string $kubun
     * @return bool true:再計算対象なし、false:再計算対象あり
     * @throws AspitDatabaseException
     */
    private function checkRecalculation_changeTenpo(array $shainData_before, array $shainData_after, array $data, string $kubun): bool
    {
        $dao = new Tmf611Dao($this);
        $tenpoList[] = $shainData_before['店舗CD'];
        $tenpoList[] = $shainData_before['新店舗CD'];
        $tenpoList[] = substr($shainData_after['tenpo'], -4);
        if ($shainData_after['newTenpo'] !== NULL && $shainData_after['newTenpo'] !== '') {
            $tenpoList[] = substr($shainData_after['newTenpo'], -4);
        }
        //[TMP_店舗別勤怠基本]のリスト取得
        $KintaiMasterDao = new KintaiMasterDao($this);
        $KintaiMasterDao->selectTmpKintaiMaster($shainData_before['企業CD'], $tenpoList);
        //開始日変更チェック
        if ($shainData_before['新店舗開始日'] !== $shainData_after['newTenpoStartDate']) {
            //◆変更あり
            //月度開始日 < 『変更前の新店舗開始日』or『変更後の新店舗開始日』 ≦ 月度終了日の場合は再計算対象となる
            //＜変更前の新店舗開始日＞or＜変更後の新店舗開始日＞
            if (($data['月度開始日'] < $shainData_before['新店舗開始日']) &&
                ($shainData_before['新店舗開始日'] <= $data['月度終了日']) ||
                ($data['月度開始日'] < $shainData_after['newTenpoStartDate']) &&
                ($shainData_after['newTenpoStartDate'] <= $data['月度終了日'])) {
                //【変更前：店舗CD】/【変更後：店舗CD】
                if ($shainData_before['店舗CD'] !== $shainData_after['tenpo']) {
                    if ($kubun === '再計算対象区分_店舗変更_人件費') {
                        //店舗変更(人件費)
                        //●勤怠基本ｶｳﾝﾄ単価設定の変更チェック
                        if (!$dao->selectExistCountTanka($shainData_before['企業CD'], $shainData_before['店舗CD'], $shainData_after['tenpo'])) {
                            return false;
                        }
                        //●単価時間設定の変更チェック
                        if ($dao->selectExistTankaTime($shainData_before['企業CD'], $shainData_before['店舗CD'], $shainData_after['tenpo'], $data['月度開始日'], $data['月度終了日'])) {
                            return false;
                        }
                    } else {
                        //店舗変更(交通費)
                        //●勤怠基本交通費設定の変更チェック
                        if (!$dao->selectExistTrafficCost($shainData_before['企業CD'], $shainData_before['店舗CD'], $shainData_after['tenpo'])) {
                            return false;
                        }
                    }
                }
                //【変更前：店舗CD】/【変更後：新店舗CD】
                if ($shainData_before['店舗CD'] !== $shainData_after['newTenpo']) {
                    if ($kubun === '再計算対象区分_店舗変更_人件費') {
                        //店舗変更(人件費)
                        //●勤怠基本ｶｳﾝﾄ単価設定の変更チェック
                        if (!$dao->selectExistCountTanka($shainData_before['企業CD'], $shainData_before['店舗CD'], $shainData_after['newTenpo'])) {
                            return false;
                        }
                        //●単価時間設定の変更チェック
                        if ($dao->selectExistTankaTime($shainData_before['企業CD'], $shainData_before['店舗CD'], $shainData_after['newTenpo'], $data['月度開始日'], $data['月度終了日'])) {
                            return false;
                        }
                    } else {
                        //店舗変更(交通費)
                        //●勤怠基本交通費設定の変更チェック
                        if (!$dao->selectExistTrafficCost($shainData_before['企業CD'], $shainData_before['店舗CD'], $shainData_after['newTenpo'])) {
                            return false;
                        }
                    }
                }
                //【変更前：新店舗CD】/【変更後：店舗CD】
                if ($shainData_before['新店舗CD'] !== $shainData_after['tenpo']) {
                    if ($kubun === '再計算対象区分_店舗変更_人件費') {
                        //店舗変更(人件費)
                        //●勤怠基本ｶｳﾝﾄ単価設定の変更チェック
                        if (!$dao->selectExistCountTanka($shainData_before['企業CD'], $shainData_before['新店舗CD'], $shainData_after['tenpo'])) {
                            return false;
                        }
                        //●単価時間設定の変更チェック
                        if ($dao->selectExistTankaTime($shainData_before['企業CD'], $shainData_before['新店舗CD'], $shainData_after['tenpo'], $data['月度開始日'], $data['月度終了日'])) {
                            return false;
                        }
                    } else {
                        //店舗変更(交通費)
                        //●勤怠基本交通費設定の変更チェック
                        if (!$dao->selectExistTrafficCost($shainData_before['企業CD'], $shainData_before['新店舗CD'], $shainData_after['tenpo'])) {
                            return false;
                        }
                    }
                }
                //【変更前：新店舗CD】/【変更後：新店舗CD】
                if ($shainData_before['新店舗CD'] !== $shainData_after['newTenpo']) {
                    if ($kubun === '再計算対象区分_店舗変更_人件費') {
                        //店舗変更(人件費)
                        //●勤怠基本ｶｳﾝﾄ単価設定の変更チェック
                        if (!$dao->selectExistCountTanka($shainData_before['企業CD'], $shainData_before['新店舗CD'], $shainData_after['newTenpo'])) {
                            return false;
                        }
                        //●単価時間設定の変更チェック
                        if ($dao->selectExistTankaTime($shainData_before['企業CD'], $shainData_before['新店舗CD'], $shainData_after['newTenpo'], $data['月度開始日'], $data['月度終了日'])) {
                            return false;
                        }

                    } else {
                        //店舗変更(交通費)
                        //●勤怠基本交通費設定の変更チェック
                        if (!$dao->selectExistTrafficCost($shainData_before['企業CD'], $shainData_before['新店舗CD'], $shainData_after['newTenpo'])) {
                            return false;
                        }
                    }
                }
            }
            //■①変更前の値を取得
            //新店舗開始日= "" OR 月度終了日＜新店舗開始日
            if ($shainData_before['新店舗開始日'] === '' || $data['月度終了日'] < $shainData_before['新店舗開始日']) {
                //＜①:旧項目＞
                $tenpoCode_before = $shainData_before['店舗CD'];
            } else {
                //＜①:新項目＞
                $tenpoCode_before = $shainData_before['新店舗CD'];
            }
            //■②変更後の値を取得
            //新店舗開始日= "" OR 月度終了日＜新店舗開始日
            if ($shainData_before['新店舗開始日'] === '' || $data['月度終了日'] < $shainData_after['新店舗開始日']) {
                //＜②:旧項目＞
                $tenpoCode_after = $shainData_after['tenpo'];
            } else {
                //＜②:新項目＞
                $tenpoCode_after = $shainData_after['newTenpo'];
            }
            //■変更前と変更後(①と②)の値の変更チェック
            //【店舗CD】
            if ($tenpoCode_before !== $tenpoCode_after) {
                if ($kubun === '再計算対象区分_店舗変更_人件費') {
                    //店舗変更(人件費)
                    //●勤怠基本ｶｳﾝﾄ単価設定の変更チェック
                    if (!$dao->selectExistCountTanka($shainData_before['企業CD'], $tenpoCode_before, $tenpoCode_after)) {
                        return false;
                    }
                    //●単価時間設定の変更チェック
                    if ($dao->selectExistTankaTime($shainData_before['企業CD'], $tenpoCode_before, $tenpoCode_after, $data['月度開始日'], $data['月度終了日'])) {
                        return false;
                    }
                } else {
                    //店舗変更(交通費)
                    //●勤怠基本交通費設定の変更チェック
                    if (!$dao->selectExistTrafficCost($shainData_before['企業CD'], $tenpoCode_before, $tenpoCode_after)) {
                        return false;
                    }
                }
            }
        } else {
            //◆変更なし
            //月度開始日＜新店舗開始日 ⇒ 旧項目の変更チェック
            if ($shainData_before['新店舗開始日'] === '' || $data['月度開始日'] < $shainData_before['新店舗開始日']) {
                //＜旧項目＞
                //【店舗CD】
                if ($shainData_before['店舗CD'] !== $shainData_after['tenpo']) {
                    if ($kubun = '再計算対象区分_店舗変更_人件費') {
                        //店舗変更(人件費)
                        //●勤怠基本ｶｳﾝﾄ単価設定の変更チェック
                        if (!$dao->selectExistCountTanka($shainData_before['企業CD'], $shainData_before['店舗CD'], $shainData_after['tenpo'])) {
                            return false;
                        }
                        //●単価時間設定の変更チェック
                        if ($dao->selectExistTankaTime($shainData_before['企業CD'], $shainData_before['店舗CD'], $shainData_after['tenpo'], $data['月度開始日'], $data['月度終了日'])) {
                            return false;
                        }
                        //店舗変更(交通費)
                        //●勤怠基本交通費設定の変更チェック
                        if (!$dao->selectExistTrafficCost($shainData_before['企業CD'], $shainData_before['店舗CD'], $shainData_after['tenpo'])) {
                            return false;
                        }
                    }
                }
            }
            //新店舗開始日≦月度終了日 ⇒ 新項目の変更チェック
            if ($shainData_before['新店舗開始日'] !== '9999/99/99') {
                if ($shainData_before['新店舗開始日'] <= $data['月度終了日']) {
                    //＜新項目＞
                    //【店舗CD】
                    if ($shainData_before['新店舗CD'] !== $shainData_after['newTenpo']) {
                        if ($kubun === '再計算対象区分_店舗変更_人件費') {
                            //店舗変更(人件費)
                            //●勤怠基本ｶｳﾝﾄ単価設定の変更チェック
                            if (!$dao->selectExistCountTanka($shainData_before['企業CD'], $shainData_before['新店舗CD'], $shainData_after['newTenpo'])) {
                                return false;
                            }
                            //●単価時間設定の変更チェック
                            if ($dao->selectExistTankaTime($shainData_before['企業CD'], $shainData_before['新店舗CD'], $shainData_after['newTenpo'], $data['月度開始日'], $data['月度終了日'])) {
                                return false;
                            }
                            //店舗変更(交通費)
                            //●勤怠基本交通費設定の変更チェック
                            if (!$dao->selectExistTrafficCost($shainData_before['企業CD'], $shainData_before['新店舗CD'], $shainData_after['newTenpo'])) {
                                return false;
                            }
                        }
                    }
                }
            }
        }
        return true;
    }

    /**
     * 応援店舗リストの取得のチェック。
     *
     * @param array $ouenTenpoList_before
     * @param array $shainData_after
     * @return array
     */
    private function checkOuenTenpoList(array $ouenTenpoList_before, array $shainData_after): array
    {
        $result = [
            'trafficCost'  => true,//交通費⇒true:再計算対象なし、false:再計算対象あり
            'personalCost' => true,//人件費⇒true:再計算対象なし、false:再計算対象あり
        ];
        $ouenTenpoList_after = $this->getOuenTenpoList($shainData_after);
        if (!$ouenTenpoList_after) {
            //どの店舗にもチェックなし
            if (!$ouenTenpoList_before) {
                $result['trafficCost'] = true;
                $result['personalCost'] = true;
            } else {
                $result['trafficCost'] = false;
                $result['personalCost'] = false;
            }
            return $result;
        }
        //①件数チェック
        if (count($ouenTenpoList_before) !== count($ouenTenpoList_after)) {
            $result['trafficCost'] = false;
            $result['personalCost'] = false;
            return $result;
        }
        //②画面⇒マスタチェック
        foreach ($ouenTenpoList_after as $ouenTenpo_after) {
            foreach ($ouenTenpoList_before as $ouenTenpo_before) {
                if ($ouenTenpo_before['応援先店舗CD'] === $ouenTenpo_after['応援先店舗CD']) {
                    if ($ouenTenpo_before['応援交通費'] !== $ouenTenpo_after['応援交通費'] || $ouenTenpo_before['交通費支払元'] !== $ouenTenpo_after['交通費支払元']) {
                        //交通費変更あり
                        $result['trafficCost'] = false;
                    }
                    if ($ouenTenpo_before['単価UP設定'] !== $ouenTenpo_after['単価UP設定'] || $ouenTenpo_before['単価UP設定区分'] !== $ouenTenpo_after['単価UP設定区分']) {
                        //人件費変更あり
                        $result['personalCost'] = false;
                    }
                    if (!$result['trafficCost'] && !$result['personalCost']) {
                        return $result;
                    }
                    //変更なし
                    break;
                }
                //一致する応援先店舗CDがない
                $result['trafficCost'] = false;
                $result['personalCost'] = false;
                return $result;
            }
        }
        return $result;
    }

    /**
     * 再計算対象チェック(開始日)。
     *
     * @param array  $data
     * @param string $startDate
     * @param array  $shainData_before
     * @param array  $shainData_after
     * @return bool true:再計算対象なし、false:再計算対象あり
     */
    private
    function checkRecalculation_startDate(array $data, string $startDate, array $shainData_before, array $shainData_after): bool
    {
        switch ($startDate) {
            case '単価':
                $shainData_before['開始日'] = $shainData_before['新単価開始日'];
                $shainData_after['開始日'] = $shainData_after['newTankaStartDate'];
                break;
            case '交通費':
                $shainData_before['開始日'] = $shainData_before['新交通費開始日'];
                $shainData_after['開始日'] = $shainData_after['newTrafficCostStartDate'];
                break;
            case '店舗':
                $shainData_before['開始日'] = $shainData_before['新店舗開始日'];
                $shainData_after['開始日'] = $shainData_after['newTenpoStartDate'];
                break;
        }
        //開始日変更チェック
        if ($shainData_before['開始日'] !== $shainData_after['開始日']) {
            //◆変更あり
            //月度開始日 < 新単価(or新店舗or新交通費)開始日 ≦ 月度終了日の場合は再計算対象となる
            //＜変更前の新単価開始日＞
            if ($data['月度開始日'] < $shainData_before['開始日'] && $shainData_before['開始日'] <= $data['月度終了日']) {
                return false;
            }
            //＜変更後の新単価(or新店舗or新交通費)開始日＞
            if ($data['月度開始日'] < $shainData_after['開始日'] && $shainData_after['開始日'] <= $data['月度終了日']) {
                return false;
            }
            //■①変更前の値を取得
            //新単価(or新店舗or新交通費)開始日= "" OR 月度終了日＜新単価(or新店舗or新交通費)開始日
            if (($shainData_before['開始日'] === '') || ($data['月度終了日'] < $shainData_before['開始日'])) {
                //＜①:旧項目＞
                //変更前の給与データ（旧）
                $salaryData_before['月給'] = $shainData_before['月給'];
                $salaryData_before['日給'] = $shainData_before['日給'];
                $salaryData_before['基本単価'] = $shainData_before['基本単価'];
                $salaryData_before['単価1'] = $shainData_before['単価1'];
                $salaryData_before['単価2'] = $shainData_before['単価2'];
                $salaryData_before['単価3'] = $shainData_before['単価3'];
                $salaryData_before['単価4'] = $shainData_before['単価4'];
                $salaryData_before['単価UP適用区分'] = $shainData_before['単価UP適用区分'];
                //変更前の交通費データ（旧）
                $trafficCostData_before['交通費'] = $shainData_before['交通費'];
                //変更前の所属データ（旧）
                $belongingData_before['店舗CD'] = $shainData_before['店舗CD'];
                $belongingData_before['部署CD'] = $shainData_before['部署CD'];
            } else {
                //＜①:新項目＞
                //変更前の給与データ（新）
                $salaryData_before['月給'] = $shainData_before['新月給'];
                $salaryData_before['日給'] = $shainData_before['新日給'];
                $salaryData_before['基本単価'] = $shainData_before['新基本単価'];
                $salaryData_before['単価1'] = $shainData_before['新単価1'];
                $salaryData_before['単価2'] = $shainData_before['新単価2'];
                $salaryData_before['単価3'] = $shainData_before['新単価3'];
                $salaryData_before['単価4'] = $shainData_before['新単価4'];
                $salaryData_before['単価UP適用区分'] = $shainData_before['新単価UP適用区分'];
                //変更前の交通費データ（新）
                $trafficCostData_before['交通費'] = $shainData_before['新交通費'];
                //変更前の所属データ（新）
                $belongingData_before['店舗CD'] = $shainData_before['新店舗CD'];
                $belongingData_before['部署CD'] = $shainData_before['新部署CD'];
            }
            //■②変更後の値を取得
            //新単価(or新店舗or新交通費)開始日= "" OR 月度終了日＜新単価(or新店舗or新交通費)開始日
            /** @noinspection PhpIfWithCommonPartsInspection ifに共通部分をもつという警告をここでは抑止 */
            if (($shainData_after['開始日'] === '') || ($data['月度終了日'] < $shainData_after['開始日'])) {
                //＜①:旧項目＞
                //変更後の給与データ（旧）
                $salaryData_after['給与区分'] = $shainData_after['salaryKubun'];
                $salaryData_after['月給'] = $shainData_after['salaryOfMonth'];
                $salaryData_after['日給'] = $shainData_after['salaryOfDay'];
                $salaryData_after['基本単価'] = $shainData_after['baseTanka'];
                $salaryData_after['単価1'] = $shainData_after['tanka1'];
                $salaryData_after['単価2'] = $shainData_after['tanka2'];
                $salaryData_after['単価3'] = $shainData_after['tanka3'];
                $salaryData_after['単価4'] = $shainData_after['tanka4'];
                $salaryData_after['単価UP適用区分'] = $shainData_after['tankaUpKubun'];
                //変更前の交通費データ（旧）
                $trafficCostData_after['交通費'] = $shainData_after['trafficCost'];
                //変更前の所属データ（旧）
                $belongingData_after['店舗CD'] = $shainData_after['tenpo'];
                $belongingData_after['部署CD'] = $shainData_after['busho'];
            } else {
                //＜①:新項目＞
                //変更後の給与データ（新）
                $salaryData_after['給与区分'] = $shainData_after['salaryKubun'];
                $salaryData_after['月給'] = $shainData_after['newSalaryOfMonth'];
                $salaryData_after['日給'] = $shainData_after['newSalaryOfDay'];
                $salaryData_after['基本単価'] = $shainData_after['newBaseTanka'];
                $salaryData_after['単価1'] = $shainData_after['newTanka1'];
                $salaryData_after['単価2'] = $shainData_after['newTanka2'];
                $salaryData_after['単価3'] = $shainData_after['newTanka3'];
                $salaryData_after['単価4'] = $shainData_after['newTanka4'];
                $salaryData_after['単価UP適用区分'] = $shainData_after['newTankaUpKubun'];
                //変更前の交通費データ（新）
                $trafficCostData_after['交通費'] = $shainData_after['newTrafficCost'];
                //変更前の交通費データ（新）
                $belongingData_after['店舗CD'] = $shainData_after['newTenpo'];
                $belongingData_after['部署CD'] = $shainData_after['newBusho'];
            }
            //■変更前と変更後(①と②)の値の変更チェック
            switch ($startDate) {
                case '単価':
                    if (!$this->checkRecalculation_personalCost_tanka($salaryData_before, $salaryData_after)) {
                        return false;
                    }
                    break;
                case '交通費':
                    if (!$this->checkRecalculation_trafficCost_tanka($trafficCostData_before, $trafficCostData_after)) {
                        return false;
                    }
                    break;
                case '店舗':
                    if (!$this->checkRecalculation_trafficCost_belonging($belongingData_before, $belongingData_after)) {
                        return false;
                    }
                    break;
            }
        } else {
            //◆変更なし
            //月度開始日＜新単価(or新店舗or新交通費)開始日 ⇒ 旧項目の変更チェック
            if (($shainData_before['開始日'] === '') || ($data['月度開始日'] < $shainData_before['開始日'])) {
                //＜旧項目＞
                switch ($startDate) {
                    case '単価':
                        //変更前の給与データ（旧）
                        $salaryData_before['月給'] = $shainData_before['月給'];
                        $salaryData_before['日給'] = $shainData_before['日給'];
                        $salaryData_before['基本単価'] = $shainData_before['基本単価'];
                        $salaryData_before['単価1'] = $shainData_before['単価1'];
                        $salaryData_before['単価2'] = $shainData_before['単価2'];
                        $salaryData_before['単価3'] = $shainData_before['単価3'];
                        $salaryData_before['単価4'] = $shainData_before['単価4'];
                        $salaryData_before['単価UP適用区分'] = $shainData_before['単価UP適用区分'];
                        //変更後の給与データ（旧）
                        $salaryData_after['給与区分'] = $shainData_after['salaryKubun'];
                        $salaryData_after['月給'] = $shainData_after['salaryOfMonth'];
                        $salaryData_after['日給'] = $shainData_after['salaryOfDay'];
                        $salaryData_after['基本単価'] = $shainData_after['baseTanka'];
                        $salaryData_after['単価1'] = $shainData_after['tanka1'];
                        $salaryData_after['単価2'] = $shainData_after['tanka2'];
                        $salaryData_after['単価3'] = $shainData_after['tanka3'];
                        $salaryData_after['単価4'] = $shainData_after['tanka4'];
                        $salaryData_after['単価UP適用区分'] = $shainData_after['tankaUpKubun'];
                        if (!$this->checkRecalculation_personalCost_tanka($salaryData_before, $salaryData_after)) {
                            return false;
                        }
                        break;
                    case '交通費':
                        //変更前の交通費データ（旧）
                        $trafficCostData_before['交通費'] = $shainData_before['交通費'];
                        //変更前の交通費データ（旧）
                        $trafficCostData_after['交通費'] = $shainData_after['trafficCost'];
                        if (!$this->checkRecalculation_trafficCost_Tanka($trafficCostData_before, $trafficCostData_after)) {
                            return false;
                        }
                        break;
                    case '店舗':
                        //変更前の所属データ（旧）
                        $belongingData_before['店舗CD'] = $shainData_before['店舗CD'];
                        $belongingData_before['部署CD'] = $shainData_before['部署CD'];
                        //変更前の所属データ（旧）
                        $belongingData_after['店舗CD'] = $shainData_after['tenpo'];
                        $belongingData_after['部署CD'] = $shainData_after['busho'];
                        if (!$this->checkRecalculation_trafficCost_belonging($belongingData_before, $belongingData_after)) {
                            return false;
                        }
                        break;
                }
            }
            //新単価(or新店舗or新交通費)開始日≦月度終了日 ⇒ 新項目の変更チェック
            if ($shainData_before['開始日'] !== '9999/99/99') {
                if ($shainData_before['開始日'] <= $data['月度終了日']) {
                    //＜新項目＞
                    switch ($startDate) {
                        case '単価':
                            //変更前の給与データ（新）
                            $salaryData_before['月給'] = $shainData_before['新月給'];
                            $salaryData_before['日給'] = $shainData_before['新日給'];
                            $salaryData_before['基本単価'] = $shainData_before['新基本単価'];
                            $salaryData_before['単価1'] = $shainData_before['新単価1'];
                            $salaryData_before['単価2'] = $shainData_before['新単価2'];
                            $salaryData_before['単価3'] = $shainData_before['新単価3'];
                            $salaryData_before['単価4'] = $shainData_before['新単価4'];
                            $salaryData_before['単価UP適用区分'] = $shainData_before['新単価UP適用区分'];
                            //変更後の給与データ（新）
                            $salaryData_after['給与区分'] = $shainData_after['salaryKubun'];
                            $salaryData_after['月給'] = $shainData_after['newSalaryOfMonth'];
                            $salaryData_after['日給'] = $shainData_after['newSalaryOfDay'];
                            $salaryData_after['基本単価'] = $shainData_after['newBaseTanka'];
                            $salaryData_after['単価1'] = $shainData_after['newTanka1'];
                            $salaryData_after['単価2'] = $shainData_after['newTanka2'];
                            $salaryData_after['単価3'] = $shainData_after['newTanka3'];
                            $salaryData_after['単価4'] = $shainData_after['newTanka4'];
                            $salaryData_after['単価UP適用区分'] = $shainData_after['newTankaUpKubun'];
                            if (!$this->checkRecalculation_personalCost_tanka($salaryData_before, $salaryData_after)) {
                                return false;
                            }
                            break;
                        case '交通費':
                            //変更前の交通費データ（新）
                            $trafficCostData_before['交通費'] = $shainData_before['新交通費'];
                            //変更前の交通費データ（新）
                            $trafficCostData_after['交通費'] = $shainData_after['newTrafficCost'];
                            if (!$this->checkRecalculation_trafficCost_Tanka($trafficCostData_before, $trafficCostData_after)) {
                                return false;
                            }
                            break;
                        case '店舗':
                            //変更前の所属データ（新）
                            $belongingData_before['店舗CD'] = $shainData_before['新店舗CD'];
                            $belongingData_before['部署CD'] = $shainData_before['新部署CD'];
                            //変更前の交通費データ（新）
                            $belongingData_after['店舗CD'] = $shainData_after['newTenpo'];
                            $belongingData_after['部署CD'] = $shainData_after['newBusho'];
                            if (!$this->checkRecalculation_trafficCost_belonging($belongingData_before, $belongingData_after)) {
                                return false;
                            }
                            break;
                    }
                }
            }
        }
        return true;
    }

    //region 画面の仕様に合わせて実装が必要な３メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public
    function getFCMode(): string
    {
        if ($this->fcMode === NULL) {
            $this->fcMode = $this->getFCModeByRequest();
        }
        return $this->fcMode;
    }

    /**
     * 抽出店舗区分の返却。
     *
     * @return string 抽出店舗区分。
     * @see BaseAspitFoodController
     */
    public
    function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public
    function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
    //endregion
}
