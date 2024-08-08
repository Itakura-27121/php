<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxBushoDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf320Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「違算人件費チェック／再計算」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf320/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.29  No.17_088 勤怠大改修PJ_2次（s-682） 新規作成 by 吉村み
 * @version  Rev 21.7.19  No222_勤怠データ再計算における人件費処理の改修 by 倉元
 * @version  Rev 24.6.12  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 吉田
 * @version  Rev 24.6.17  V2A9-856 iOS17・Android13対応（s-1248） by 横尾
 * @version  Rev 24.7.4   V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 吉村
 */
class Tbf320Controller extends BaseAspitKintaiController
{
    //region 定数・変数
    /** 画面Revision。 */
    const REVISION = '24.7.4';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //[M_単価時間設定].[適用対象期間区分]
    /** @var string 適用対象期間区分：適用対象 */
    const APPLY_TARGET_KUBUN_TARGET = '0';
    /** @var string 適用対象期間区分：適用期間 */
    const APPLY_TARGET_KUBUN_PERIOD = '1';

    //リトライ回数
    const BATCH_RETRY_COUNT = 3;
    //endregion

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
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
    public function beforeFilter(Event $event)
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::KINTAI);

        return parent::beforeFilter($event);
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->debug('「違算人件費チェック／再計算」画面初期表示');
        $this->logger->debug('Tbf320Controller->index：検索画面');
        $this->logger->operation('初期表示');

        try {
            $this->_indexMain();
        } catch (AspitException $e) {
            $this->logger->error('Tbf320Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * index()のメイン処理。
     *
     * @throws AspitException DBエラー発生時
     */
    private function _indexMain()
    {
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2013, 0);

        //・必須マスタ存在チェック
        $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
        if ($this->getAspitSession()->workUserType() !== UserType::TENPO) {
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
        $dao = new Tbf320Dao($this);
        $existKintaiMaster = $dao->selectExistKintaiMaster($this->getWorkComCode());
        if (!$existKintaiMaster) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
            return;
        }

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $now = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
            'minYear'   => date_create_immutable($now)->modify('-1 year')->format('Y'),
            'maxYear'   => date_create_immutable($now)->modify('+1 year')->format('Y'),
            'fcMode'    => $this->getFCMode(),
        ];
        //企業情報を取得する
        $searchFormData['fcTenpoSetting'] = Tbf320Dao::FC_TENPO_SETTING_CHECK_NONE;
        $searchFormData['showKigyoSelect'] = false;
        $showKigyoAll = true;
        $getKintaiMaster = false;
        $fcOwnerKigyoCode = '0';
        if ($searchFormData['fcMode'] === FcMode::NORMAL) {
            //FCオーナー企業CD,FC店舗設定を取得(通常機能のみ)
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                try {
                    //FCオーナー企業CD取得処理
                    $fcOwnerKigyoCode = $dao->selectFcOwnerKigyoCode();
                    if ($fcOwnerKigyoCode !== '0') {
                        //[M_企業修正].[ＦＣ店舗設定]取得処理
                        $searchFormData['fcTenpoSetting'] = $dao->selectFcTenpoSetting($fcOwnerKigyoCode);
                    }
                } catch (AspitNoRecordException $e) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
                    $this->logger->error('Tbf320Controller->index：FCオーナー企業CD取得処理失敗', $e);
                    return;
                }
            } else {
                $fcOwnerKigyoCodeList = $dao->selectFcOwnerKigyoCodeList();
                if ($fcOwnerKigyoCodeList) {
                    $searchFormData['showKigyoSelect'] = true;
                    if ($fcOwnerKigyoCodeList[0]['ＦＣ店舗設定'] === Tbf320Dao::FC_TENPO_SETTING_CHECK) {
                        //企業セレクト："全て"を非表示
                        $showKigyoAll = false;
                        //企業セレクト変更時の勤怠基本連動する
                        $getKintaiMaster = true;
                    } else {
                        //企業セレクト："全て"を表示
                        $showKigyoAll = true;
                        //企業セレクト変更時の勤怠基本連動しない
                        $getKintaiMaster = false;
                    }
                }
            }
        } else {
            //FC店舗設定を取得(ｼﾞｰ機能のみ)
            try {
                //FCオーナー企業CD取得処理
                $searchFormData['fcTenpoSetting'] = $dao->selectFcTenpoSetting($this->getWorkComCode());
            } catch (AspitNoRecordException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
                $this->logger->error('Tbf320Controller->index：FCオーナー企業CD取得処理失敗', $e);
                return;
            }
            if ($searchFormData['fcTenpoSetting'] === Tbf320Dao::FC_TENPO_SETTING_CHECK_NONE) {
                //ＦＣ店舗設定：チェック無し
                //企業セレクト変更時の勤怠基本連動する
                $getKintaiMaster = true;
            } else {
                //ＦＣ店舗設定：チェック有り
                //企業セレクト変更時の勤怠基本連動しない
                $getKintaiMaster = false;
            }
            $searchFormData['showKigyoSelect'] = true;
        }
        //企業CDを取得
        if ($fcOwnerKigyoCode === '0') {
            $kigyoCode = $this->getWorkComCode();
        } else {
            $kigyoCode = $fcOwnerKigyoCode;
        }
        //店舗CDを取得
        if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
            //店舗ログオン
            $kigyoCode = $this->getWorkComCode();
            $tenpoCode = $this->getWorkBrcCode();
        } else {
            $tenpoCode = '0';
        }
        //締日、月度ﾌﾗｸﾞを取得する
        $KintaiMasterDao = new KintaiMasterDao($this);
        $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($kigyoCode, ['0' => $tenpoCode]);
        $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $tenpoCode);
        $searchFormData['shimeDay'] = $kintaiMaster_tenpo->getByColName('締日');
        $searchFormData['shimeDayPA'] = $kintaiMaster_tenpo->getByColName('締日PA');
        $searchFormData['getsudoFlag'] = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
        $searchFormData['getsudoFlagPA'] = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');
        $searchFormData['getsudo'] = $this->getGetsudo($now, $searchFormData['shimeDay'], $searchFormData['getsudoFlag']);
        $searchFormData['getsudoPA'] = $this->getGetsudo($now, $searchFormData['shimeDayPA'], $searchFormData['getsudoFlagPA']);
        //従業員区分の表示制御
        $sameShimeDay = false;
        $searchFormData['showShainKubunAll'] = false;
        if (($searchFormData['shimeDay'] === '99' && $searchFormData['shimeDayPA'] === '99') || ($searchFormData['getsudoFlag'] === $searchFormData['getsudoFlagPA'] && $searchFormData['shimeDay'] === $searchFormData['shimeDayPA'])) {
            $sameShimeDay = true;
        }
        if ($searchFormData['fcMode'] === FcMode::NORMAL) {
            //通常機能
            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                //店舗ログオン
                if ($sameShimeDay) {
                    $searchFormData['showShainKubunAll'] = true;
                }
            } else {
                //本部ログオン
                if ($searchFormData['showKigyoSelect'] || $sameShimeDay) {
                    $searchFormData['showShainKubunAll'] = true;
                }
            }
        } else {
            //ジー機能
            if ($searchFormData['fcTenpoSetting'] === Tbf320Dao::FC_TENPO_SETTING_CHECK_NONE || $sameShimeDay) {
                $searchFormData['showShainKubunAll'] = true;
            }
        }
        if ($searchFormData['showShainKubunAll']) {
            //従業員区分：全員を表示
            $searchFormData['shainKubunDefault'] = Tbf320Dao::SHAIN_KUBUN_ALL;
            $searchFormData['shainKubunList'] = [Tbf320Dao::SHAIN_KUBUN_SHAIN => '社員', Tbf320Dao::SHAIN_KUBUN_PA => 'PA', Tbf320Dao::SHAIN_KUBUN_ALL => '全員'];
        } else {
            //従業員区分：全員を非表示
            $searchFormData['shainKubunDefault'] = Tbf320Dao::SHAIN_KUBUN_SHAIN;
            $searchFormData['shainKubunList'] = [Tbf320Dao::SHAIN_KUBUN_SHAIN => '社員', Tbf320Dao::SHAIN_KUBUN_PA => 'PA'];
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tbf320', 'loadMeisai');
        $this->addJsUrlParameter('URL_LOAD_LAYER_KINTAI_MASTER', 'tbf320', 'loadLayerKintaiMaster');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SHAIN_MASTER', 'tbf320', 'loadLayerShainMaster');
        $this->addJsUrlParameter('URL_LOAD_LAYER_ISAN_BELONGING', 'tbf320', 'loadLayerIsanBelonging');
        $this->addJsUrlParameter('URL_LOAD_LAYER_ISAN_PERSONAL_COST', 'tbf320', 'loadLayerIsanPersonalCost');
        $this->addJsUrlParameter('URL_LOAD_LAYER_ISAN_TRAFFIC_COST', 'tbf320', 'loadLayerIsanTrafficCost');
        $this->addJsUrlParameter('URL_LOAD_LAYER_KINTAI_BASE_DETAIL', 'tbf320', 'loadLayerKintaiBaseDetail');
        $this->addJsUrlParameter('URL_LOAD_LAYER_KINTAI_TRAFFIC_COST_DETAIL', 'tbf320', 'loadLayerKintaiTrafficCostDetail');
        $this->addJsUrlParameter('URL_LOAD_LAYER_KINTAI_COUNT_TANKA_DETAIL', 'tbf320', 'loadLayerKintaiCountTankaDetail');
        $this->addJsUrlParameter('URL_LOAD_LAYER_KINTAI_TIME_DETAIL', 'tbf320', 'loadLayerKintaiTimeDetail');
        $this->addJsUrlParameter('URL_LOAD_LAYER_KINTAI_FIXED_TIME_SETTING_DETAIL', 'tbf320', 'loadLayerKintaiFixedTimeSettingDetail');
        $this->addJsUrlParameter('URL_LOAD_LAYER_KINTAI_FIXED_TIME_SETTING_BY_MONTH_DETAIL', 'tbf320', 'loadLayerKintaiFixedTimeSettingByMonthDetail');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SHAIN_BASE_DETAIL', 'tbf320', 'loadLayerShainBaseDetail');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SHAIN_TRAFFIC_COST_DETAIL', 'tbf320', 'loadLayerShainTrafficCostDetail');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SHAIN_FIXED_TIME_SETTING_DETAIL', 'tbf320', 'loadLayerShainFixedTimeSettingDetail');
        $this->addJsUrlParameter('URL_LOAD_LAYER_RECALCULATE_LOG', 'tbf320', 'loadLayerRecalculateLog');
        $this->addJsUrlParameter('URL_UPDATE_RECALCULATION', 'tbf320', 'updateRecalculation');
        $this->addJsUrlParameter('URL_GET_KINTAI_MASTER_DATA', 'tbf320', 'getKintaiMasterData');
        $this->addJsUrlParameter('URL_UPDATE_RECALCULATE_SHORI_STATUS', 'tbf320', 'updateRecalculateShoriStatus');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_SHORI_STATUS', 'tbf320', 'updateCheckShoriStatus');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_RECALCULATE', 'tbf320', 'updateCheckRecalculate');
        $this->addJsStringParameter('RECALCULATE_MODE_PERSONAL_COST', Tbf320Dao::RECALCULATE_MODE_PERSONAL_COST);
        $this->addJsStringParameter('RECALCULATE_MODE_TRAFFIC_COST', Tbf320Dao::RECALCULATE_MODE_TRAFFIC_COST);
        $this->addJsStringParameter('RECALCULATE_MODE_ALL', Tbf320Dao::RECALCULATE_MODE_ALL);
        $this->addJsStringParameter('ISAN_KUBUN_PERSONAL_COST', Tbf320Dao::ISAN_KUBUN_PERSONAL_COST);
        $this->addJsBoolParameter('SHOW_KIGYO_ALL', $showKigyoAll);
        $this->addJsBoolParameter('GET_KINTAI_MASTER', $getKintaiMaster);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tbf320Controller->loadMeisai：明細表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime' => '',
            ];
        $dao = new Tbf320Dao($this);
        $pagingData = new PagingItem();
        $meisaiFormData['errorMessage'] = '';
        //企業CDを取得する
        if (!array_key_exists('kigyo', $meisaiFormData)) {
            $meisaiFormData['kigyo'] = $this->getWorkComCode();
        }
        $meisaiFormData['baseDate'] = $this->getBaseDate();
        //店舗名を取得する
        if ($meisaiFormData['hidTenpoName'] === '') {
            //店舗ログオン
            $meisaiFormData['hidTenpoName'] = $this->getAspitSession()->workBrcName();
        } else {
            $tenpoList = explode(',', $meisaiFormData['hidTenpoName']);
            $allTenpoKey = array_keys($tenpoList, '全ての店舗', true);
            if ($allTenpoKey) {
                $meisaiFormData['hidTenpoName'] = '全ての店舗';
            } else {
                $meisaiFormData['hidTenpoName'] = $tenpoList[0];
                if (count($tenpoList) > 1) {
                    $meisaiFormData['hidTenpoName'] .= ' 他' . (string)(count($tenpoList) - 1) . '店舗';
                }
            }
        }
        //部署名を取得する
        $bushoList = explode(',', $meisaiFormData['hidBushoName']);
        $allBushoKey = array_keys($bushoList, '全ての部署', true);
        if ($allBushoKey) {
            $meisaiFormData['hidBushoName'] = '全ての部署';
        } else {
            $meisaiFormData['hidBushoName'] = $bushoList[0];
            if (count($bushoList) > 1) {
                $meisaiFormData['hidBushoName'] .= ' 他' . (string)(count($bushoList) - 1) . '部署';
            }
        }
        try {
            //[TMP_店舗別勤怠基本]データ作成(全店舗分)
            $selectboxTenpoDao = new SelectboxTenpoDao($this);
            $KintaiMasterDao = new KintaiMasterDao($this);
            $this->logger->debug('Tbf320Controller->loadMeisai：[TMP_店舗別勤怠基本]データ作成(全店舗分)');
            $criteria = ['fcmode' => $meisaiFormData['fcMode'], 'tenpoKubun' => $this->getTenpoKubun(), 'kigyoCode' => ($meisaiFormData['kigyo'] === '') ? '0' : $meisaiFormData['kigyo']];
            $temp = $selectboxTenpoDao->selectList($criteria);
            $tenpoCodeList[] = '0'; //0は企業設定
            foreach ($temp as $row) {
                $tenpoCodeList[] = $row['code'];
            }
            $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), $tenpoCodeList);
            if ($meisaiFormData['fcMode'] === FcMode::FC_SEE) {
                //ジーログオンの場合
                if ($meisaiFormData['fcTenpoSetting'] === Tbf320Dao::FC_TENPO_SETTING_CHECK_NONE) {
                    //ＦＣ店舗設定：チェック無し
                    //締日、月度ﾌﾗｸﾞを取得する
                    $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($meisaiFormData['kigyo'], $tenpoCodeList);
                    $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, '0');
                    $meisaiFormData['shimeDay'] = $kintaiMaster_tenpo->getByColName('締日');
                    $meisaiFormData['shimeDayPA'] = $kintaiMaster_tenpo->getByColName('締日PA');
                    $meisaiFormData['getsudoFlag'] = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
                    $meisaiFormData['getsudoFlagPA'] = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');
                }
            }
            if ($meisaiFormData['shainKubun'] === Tbf320Dao::SHAIN_KUBUN_ALL) {
                if ($meisaiFormData['employeeCode']) {
                    //「全員」を指定、かつ従業員指定ありの場合、指定従業員から従業員区分を取得
                    if ($meisaiFormData['fcMode'] === FcMode::FC_SEE) {
                        $kigyoCode = $meisaiFormData['kigyo'];
                    } else {
                        $kigyoCode = $this->getWorkComCode();
                    }
                    $shainKubun = $dao->selectShainKubun($kigyoCode, $meisaiFormData['employeeCode']);
                } else {
                    //「勤怠締日が社員＝PA」のため、「全員」を指定出来ているケース
                    $shainKubun = Tbf320Dao::SHAIN_KUBUN_SHAIN;
                }
            } else {
                $shainKubun = $meisaiFormData['shainKubun'];
            }
            //月度チェック
            if ($shainKubun === Tbf320Dao::SHAIN_KUBUN_PA) {
                $shimeDay = $meisaiFormData['shimeDayPA'];
                $getsudoFlag = $meisaiFormData['getsudoFlagPA'];
            } else {
                $shimeDay = $meisaiFormData['shimeDay'];
                $getsudoFlag = $meisaiFormData['getsudoFlag'];
            }
            $touGetsudo = $this->getGetsudo('today', $shimeDay, $getsudoFlag);
            $meisaiFormData['getsudoFrom'] = date_create_immutable($touGetsudo . '/01')->modify('-2 month')->format('Y/m');
            $meisaiFormData['getsudoTo'] = date_create_immutable($touGetsudo . '/01')->modify('3 month')->format('Y/m');
            if ($meisaiFormData['targetGetsudo'] < $meisaiFormData['getsudoFrom'] || $meisaiFormData['targetGetsudo'] > $meisaiFormData['getsudoTo']) {
                $resultCode = CODE_DB_ERROR;
                $meisaiFormData['errorMessage'] = $meisaiFormData['getsudoFrom'] . '～' . $meisaiFormData['getsudoTo'] . 'を選択してください。';
            }
            if ($meisaiFormData['errorMessage'] === '') {
                //月度開始日、月度終了日(yyyy/MM/dd)の取得処理
                $meisaiFormData['getsudoDate'] = $this->getGetsudoDate($meisaiFormData['targetGetsudo'], $shimeDay, $getsudoFlag);
                if ($meisaiFormData['createDateTime'] === '') {
                    $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
                    //初回は１ページ目を表示
                    $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                    $pagingData->page = 1;
                    //[WB_違算人件費再計算対象]の削除処理
                    $dao->deleteWorkRecalculateTarget($meisaiFormData['createDateTime']);
                    //[WB_違算人件費再計算対象]の登録処理
                    $this->logger->debug('Tbf320Controller->loadMeisai：[WB_違算人件費再計算対象]ワークデータを作成');
                    $dao->insertWorkRecalculateTarget($meisaiFormData);
                    //アクセスログの出力
                    $this->logger->access('違算人件費チェック／再計算');
                    $this->logger->operation('検索実行');
                    $firstFlag = true;
                } else {
                    //指定ページへのページネーション
                    $pagingData->limit = (int)$meisaiFormData['limit'];
                    $pagingData->page = (int)$meisaiFormData['page'];
                    //[WB_違算人件費再計算対象]の更新処理
                    $this->logger->debug('Tbf320Controller->loadMeisai：[WB_違算人件費再計算対象]ワークデータ更新');
                    for ($i = 0; $i < (int)$meisaiFormData['detailCount']; $i++) {
                        $dao->updateWorkRecalculateTarget($meisaiFormData['selectFlag_' . $i], $meisaiFormData['displayOrder_' . $i], $meisaiFormData['createDateTime']);
                    }
                    $firstFlag = false;
                }
                //[WB_違算人件費再計算対象]のレコードを取得
                $this->logger->debug('Tbf320Controller->loadMeisai：[WB_違算人件費再計算対象]ワークデータのレコードを取得');
                $pagingData = $dao->selectMeisaiData($pagingData, $meisaiFormData['createDateTime']);
                if ($pagingData->total === 0) {
                    $resultCode = CODE_NO_RECORD;
                } else {
                    $resultCode = CODE_SUCCESSFUL;
                    if ($firstFlag) {
                        //データ取得成功時アクセスログの出力
                        $this->logger->accessSuccess('違算人件費チェック／再計算');
                    }
                    //表示ページ以外の明細選択チェック件数取得処理
                    $displayOrderList = [];
                    foreach ($pagingData->data as $row) {
                        $displayOrderList[] = $row['表示順'];
                    }
                    $meisaiCheckCount = $dao->selectMeisaiCheckCount($displayOrderList, $meisaiFormData['createDateTime']);
                    //明細の上部のデータを取得する
                    //対象期間
                    $weekdays = ['(日)', '(月)', '(火)', '(水)', '(木)', '(金)', '(土)'];
                    $weekdayFrom = date_create_immutable($meisaiFormData['getsudoDate']['from'])->format('w');
                    $weekdayTo = date_create_immutable($meisaiFormData['getsudoDate']['to'])->format('w');
                    $meisaiFormData['対象期間'] = substr($meisaiFormData['targetGetsudo'], 0, 4) . '年' . substr($meisaiFormData['targetGetsudo'], -2) . '月度(';
                    $meisaiFormData['対象期間'] .= date_create_immutable($meisaiFormData['getsudoDate']['from'])->format(DateTimeUtility::DATE_JP) . $weekdays[$weekdayFrom] . '～';
                    $meisaiFormData['対象期間'] .= date_create_immutable($meisaiFormData['getsudoDate']['to'])->format(DateTimeUtility::DATE_JP) . $weekdays[$weekdayTo] . ')';
                    //従業員区分
                    switch ($meisaiFormData['shainKubun']) {
                        case Tbf320Dao::SHAIN_KUBUN_SHAIN:
                            //従業員区分：社員
                            $meisaiFormData['従業員区分'] = '社員';
                            break;
                        case Tbf320Dao::SHAIN_KUBUN_PA:
                            //従業員区分：PA
                            $meisaiFormData['従業員区分'] = 'PA';
                            break;
                        case Tbf320Dao::SHAIN_KUBUN_ALL:
                            //従業員区分：全員
                            $meisaiFormData['従業員区分'] = '全員';
                            break;
                    }
                    //表示順
                    switch ($meisaiFormData['displayOrder']) {
                        case Tbf320Dao::DISPLAY_ORDER_TENPO_BUSHO_SHAIN:
                            //表示順：店舗、部署、従業員
                            if ($this->getAspitSession()->workUserType() === UserType::TENPO) {
                                $meisaiFormData['表示順'] = '部署、従業員';
                            } else {
                                $meisaiFormData['表示順'] = '店舗、部署、従業員';
                            }
                            break;
                        case Tbf320Dao::DISPLAY_ORDER_SHAIN:
                            //表示順：従業員
                            $meisaiFormData['表示順'] = '従業員';
                            break;
                    }
                }
            }
        } catch (AspitNoRecordException $e) {
            $resultCode = CODE_NO_RECORD;
            $this->logger->debug('Tbf320Controller->loadMeisai：対象なし');
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadMeisai：明細表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData', 'meisaiFormData', 'meisaiCheckCount'));
    }

    /**
     * 勤怠基本マスタ変更履歴レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerKintaiMaster で呼ばれる。
     */
    public function loadLayerKintaiMaster()
    {
        $this->logger->operation('勤怠基本マスタ変更履歴レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerKintaiMaster：勤怠基本マスタ変更履歴レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $resultCode = CODE_SUCCESSFUL;
        //対象月度（SQL用）
        $requestData['getsudo'] = $requestData['targetGetsudo'];
        //対象月度（表示用）
        $requestData['targetGetsudo'] = substr($requestData['targetGetsudo'], 0, 4) . '年' . substr($requestData['targetGetsudo'], -2) . '月度';
        $dao = new Tbf320Dao($this);
        try {
            //[M_店舗].[業態CD]取得処理
            $requestData['gyotaiCode'] = $dao->selectGyotaiCode($requestData['kigyoCode'], $requestData['tenpoCode']);
            //FC店舗設定、抽出条件企業CDを取得
            $data = $this->getFcTenpoSetting($requestData);
            $fcTenpoSetting = $data['fcTenpoSetting'];
            //FC店舗設定に差異があるかチェック
            if ($fcTenpoSetting['old'] === $fcTenpoSetting['new']) {
                $fcTenpoSetting['className'] = 'record-cell-same';
            } else {
                $fcTenpoSetting['className'] = 'record-cell-different';
            }
            //[M_勤怠基本]取得処理
            $kintaiData = $this->getKintaiMaster($requestData, $data['kigyoCodeNew'], $data['kigyoCodeOld']);
            //[M_勤怠基本]の項目に差異があるかチェック
            $kintaiData = $this->checkDifferenceItem($kintaiData);
            //交通費上限取得処理
            $kintaiTrafficCostData = $this->getKintaiMasterTrafficCost($requestData, $data['kigyoCodeNew'], $data['kigyoCodeOld']);
            //交通費上限に差異があるかチェック
            $kintaiTrafficCostData = $this->checkDifferenceItem($kintaiTrafficCostData);
            if (!$kintaiTrafficCostData['old'] && !$kintaiTrafficCostData['new']) {
                $kintaiTrafficCostData['showTrafficCost'] = false;
            }
            //ｶｳﾝﾄ単価設定取得処理
            $kintaiCountData = $this->getKintaiMasterCountTanka($requestData, $data['kigyoCodeNew'], $data['kigyoCodeOld']);
            //ｶｳﾝﾄ単価設定の項目に差異があるかチェック
            $kintaiCountData = $this->checkDifferenceItem($kintaiCountData);
            if (!$kintaiCountData['old'] && !$kintaiCountData['new']) {
                $kintaiCountData['showCount'] = false;
            }
            //[M_単価時間設定]取得処理
            $tempKintaiTimeData = $this->getKintaiTankaTime($requestData, $data['kigyoCodeNew'], $data['kigyoCodeOld']);
            $kintaiTimeData['showTime'] = $tempKintaiTimeData['showTime'];
            $kintaiTimeData['showButtonCheckLogAll'] = $tempKintaiTimeData['showButtonCheckLogAll'];
            //適用区分ごとにデータを取得する
            $kintaiTimeDataNew = $this->getKintaiTimeDataEachApplyKubun($tempKintaiTimeData['new']);
            $kintaiTimeDataOld = $this->getKintaiTimeDataEachApplyKubun($tempKintaiTimeData['old']);
            $kintaiTimeData['new'] = $kintaiTimeDataNew['data'];
            $kintaiTimeData['old'] = isset($kintaiTimeDataOld['data']) ? $kintaiTimeDataOld['data'] : [];
            $applyKubunList = array_unique(array_merge($kintaiTimeDataNew['applyKubunList'], $kintaiTimeDataOld['applyKubunList']));
            //[M_単価時間設定]の項目に差異があるかチェック
            $kintaiTimeData['className'] = [];
            foreach ($applyKubunList as $applyKubun) {
                if (array_key_exists($applyKubun, $kintaiTimeData['new']) && array_key_exists($applyKubun, $kintaiTimeData['old'])) {
                    foreach (array_keys($kintaiTimeData['new'][$applyKubun]) as $itemName) {
                        if ($kintaiTimeData['old'][$applyKubun][$itemName] === $kintaiTimeData['new'][$applyKubun][$itemName]) {
                            $tempClassName = 'record-cell-same';
                        } else {
                            $tempClassName = 'record-cell-different';
                        }
                        $kintaiTimeData['className'][$applyKubun][$itemName] = $tempClassName;
                    }
                } else {
                    $tempArray = reset($kintaiTimeData['new']);
                    foreach (array_keys($tempArray) as $itemName) {
                        $kintaiTimeData['className'][$applyKubun][$itemName] = 'record-cell-different';
                    }
                }
            }
            //TODO: ３次以降のみ有効
            if (true) {
                //[M_所定時間設定]取得処理
                $kintaiFixedTimeSettingData = $this->getFixedTimeSetting($requestData, $data['kigyoCodeNew'], $data['kigyoCodeOld']);
                //[M_所定時間設定]の項目に差異があるかチェック
                $kintaiFixedTimeSettingData = $this->checkDifferenceItem($kintaiFixedTimeSettingData);
                //[M_月別所定時間所定日数設定]取得処理
                $kintaiFixedTimeSettingDataByMonth = $this->getFixedTimeSettingByMonth($requestData, $data['kigyoCodeNew'], $data['kigyoCodeOld']);
                //[M_月別所定時間所定日数設定]の項目に差異があるかチェック
                $kintaiFixedTimeSettingDataByMonth = $this->checkDifferenceItem($kintaiFixedTimeSettingDataByMonth);
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerKintaiMaster：勤怠基本マスタ変更履歴レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'fcTenpoSetting', 'kintaiData', 'kintaiTrafficCostData', 'kintaiCountData', 'kintaiTimeData', 'applyKubunList', 'kintaiFixedTimeSettingData', 'kintaiFixedTimeSettingDataByMonth'));
    }

    /**
     * 勤怠基本マスタ（基本情報）変更履歴詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerKintaiBaseDetail で呼ばれる。
     */
    public function loadLayerKintaiBaseDetail()
    {
        $this->logger->operation('勤怠基本マスタ（基本情報）変更履歴詳細レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerKintaiBaseDetail：勤怠基本マスタ（基本情報）変更履歴詳細レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        try {
            //FC店舗設定チェック
            $data = $this->checkExistChangeFcTenpoSettingData($requestData);
            $resultCode = $data['resultCode'];
            $resultMessage = $data['resultMessage'];
            if ($resultCode === CODE_SUCCESSFUL) {
                //FC店舗設定、抽出条件企業CDを取得
                $data = $this->getFcTenpoSetting($requestData);
                $fcTenpoSetting = $data['fcTenpoSetting'];
                //変更履歴データの取得
                $meisaiData = $dao->selectKintaiMaster($data['kigyoCodeNew'], $requestData, false, true);
                //[M_勤怠基本]取得処理
                $kintaiData = $this->getKintaiMaster($requestData, $data['kigyoCodeNew'], $data['kigyoCodeOld']);
                //[M_勤怠基本]の項目に差異があるかチェック
                $className = $this->checkDifferenceItemDetail($kintaiData, $meisaiData);
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerKintaiBaseDetail：勤怠基本マスタ（基本情報）変更履歴詳細レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'fcTenpoSetting', 'kintaiData', 'meisaiData', 'className', 'resultMessage'));
    }

    /**
     * 勤怠基本マスタ（交通費上限）変更履歴詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerKintaiTrafficCostDetail で呼ばれる。
     */
    public function loadLayerKintaiTrafficCostDetail()
    {
        $this->logger->operation('勤怠基本マスタ（交通費上限）変更履歴詳細レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerKintaiTrafficCostDetail：勤怠基本マスタ（交通費上限）変更履歴詳細レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        try {
            //[M_店舗].[業態CD]取得処理
            $requestData['gyotaiCode'] = $dao->selectGyotaiCode($requestData['kigyoCode'], $requestData['tenpoCode']);
            //FC店舗設定チェック
            $data = $this->checkExistChangeFcTenpoSettingData($requestData);
            $resultCode = $data['resultCode'];
            $resultMessage = $data['resultMessage'];
            if ($resultCode === CODE_SUCCESSFUL) {
                //FC店舗設定、抽出条件企業CDを取得
                $data = $this->getFcTenpoSetting($requestData);
                $fcTenpoSetting = $data['fcTenpoSetting'];
                //交通費上限取得処理
                $kintaiTrafficCostData = $this->getKintaiMasterTrafficCost($requestData, $data['kigyoCodeNew'], $data['kigyoCodeOld']);
                $requestData['settingUnitOld'] = $kintaiTrafficCostData['old']['設定単位'];
                $requestData['settingUnitNew'] = $kintaiTrafficCostData['new']['設定単位'];
                //変更履歴データの取得
                $meisaiData = $dao->selectKintaiMasterTrafficCost($requestData, false, true);
                //交通費上限に差異があるかチェック
                $className = $this->checkDifferenceItemDetail($kintaiTrafficCostData, $meisaiData);
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerKintaiTrafficCostDetail：勤怠基本マスタ（交通費上限）変更履歴詳細レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'fcTenpoSetting', 'kintaiTrafficCostData', 'meisaiData', 'resultMessage', 'className'));
    }

    /**
     * 勤怠基本マスタ（カウント単価設定）変更履歴詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerKintaiCountTankaDetail で呼ばれる。
     */
    public function loadLayerKintaiCountTankaDetail()
    {
        $this->logger->operation('勤怠基本マスタ（カウント単価設定）変更履歴詳細レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerKintaiCountTankaDetail：勤怠基本マスタ（カウント単価設定）変更履歴詳細レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        try {
            //[M_店舗].[業態CD]取得処理
            $requestData['gyotaiCode'] = $dao->selectGyotaiCode($requestData['kigyoCode'], $requestData['tenpoCode']);
            //FC店舗設定チェック
            $data = $this->checkExistChangeFcTenpoSettingData($requestData);
            $resultCode = $data['resultCode'];
            $resultMessage = $data['resultMessage'];
            if ($resultCode === CODE_SUCCESSFUL) {
                //FC店舗設定、抽出条件企業CDを取得
                $data = $this->getFcTenpoSetting($requestData);
                $fcTenpoSetting = $data['fcTenpoSetting'];
                //ｶｳﾝﾄ単価設定取得処理
                $kintaiCountData = $this->getKintaiMasterCountTanka($requestData, $data['kigyoCodeNew'], $data['kigyoCodeOld']);
                $requestData['settingUnitOld'] = $kintaiCountData['old']['設定単位'];
                $requestData['settingUnitNew'] = $kintaiCountData['new']['設定単位'];
                //変更履歴データの取得
                $meisaiData = $dao->selectKintaiMasterCountTanka($requestData, false, true);
                //ｶｳﾝﾄ単価設定の項目に差異があるかチェック
                $className = $this->checkDifferenceItemDetail($kintaiCountData, $meisaiData);
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerKintaiCountTankaDetail：勤怠基本マスタ（カウント単価設定）変更履歴詳細レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'fcTenpoSetting', 'kintaiCountData', 'meisaiData', 'resultMessage', 'className'));
    }

    /**
     * 勤怠基本マスタ（時間帯設定）変更履歴詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerKintaiTimeDetail で呼ばれる。
     */
    public function loadLayerKintaiTimeDetail()
    {
        $this->logger->operation('勤怠基本マスタ（時間帯設定）変更履歴詳細レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerKintaiTimeDetail：勤怠基本マスタ（時間帯設定）変更履歴詳細レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        try {
            //[M_店舗].[業態CD]取得処理
            $requestData['gyotaiCode'] = $dao->selectGyotaiCode($requestData['kigyoCode'], $requestData['tenpoCode']);
            //FC店舗設定チェック
            $data = $this->checkExistChangeFcTenpoSettingData($requestData);
            $resultCode = $data['resultCode'];
            $resultMessage = $data['resultMessage'];
            if ($resultCode === CODE_SUCCESSFUL) {
                //FC店舗設定、抽出条件企業CDを取得
                $data = $this->getFcTenpoSetting($requestData);
                $fcTenpoSetting = $data['fcTenpoSetting'];
                //[M_単価時間設定]取得処理
                $kintaiTimeData = [];
                $tempKintaiTimeData = $this->getKintaiTankaTime($requestData, $data['kigyoCodeNew'], $data['kigyoCodeOld']);
                $requestData['settingUnitOld'] = $tempKintaiTimeData['old'][0]['設定単位'];
                $requestData['settingUnitNew'] = $tempKintaiTimeData['new'][0]['設定単位'];
                //適用区分ごとにデータを取得する
                $kintaiTimeDataNew = $this->getKintaiTimeDataEachApplyKubun($tempKintaiTimeData['new']);
                $kintaiTimeDataOld = $this->getKintaiTimeDataEachApplyKubun($tempKintaiTimeData['old']);
                $kintaiTimeData['new'] = $kintaiTimeDataNew['data'];
                $kintaiTimeData['old'] = $kintaiTimeDataOld['data'];
                //変更履歴データの取得
                $tempMeisaiData = $dao->selectKintaiTankaTime($data['kigyoCodeOld'], $requestData, false, true);
                $tempMeisaiData = $this->getApplyTargetPeriod($tempMeisaiData);
                //更新日付が同じ場合、適用対象期間を上書き
                $beforeUpdateDate = '';
                $temp = [];
                $applyTargetPeriodList = [];
                $index = 0;
                foreach ($tempMeisaiData as $tempData) {
                    if ($beforeUpdateDate === $tempData['更新日付']) {
                        //適用対象期間を上書き
                        $applyTargetPeriodList[] = $temp[$index - 1]['適用対象期間'];
                        $applyTargetPeriodList[] = $tempData['適用対象期間'];
                        $temp[$index - 1]['適用対象期間'] = implode('<br>', $applyTargetPeriodList);
                        $applyTargetPeriodList = [];
                    } else {
                        //レコード追加
                        $temp[$index] = $tempData;
                        $index += 1;
                    }
                    $beforeUpdateDate = $tempData['更新日付'];
                }
                $tempMeisaiData = $temp;
                //履歴の適用区分を取得
                $meisaiApplyKubunList = array_column($tempMeisaiData, '適用区分');
                //適用区分をマージ
                $applyKubunList = array_unique(array_merge($kintaiTimeDataNew['applyKubunList'], $kintaiTimeDataOld['applyKubunList'], $meisaiApplyKubunList));
                //明細のクラス名格納配列を作成
                $className = [];
                $tempArray = reset($kintaiTimeData['new']);
                foreach ($applyKubunList as $applyKubun) {
                    foreach (array_keys($tempArray) as $itemName) {
                        $className[$applyKubun][$itemName] = 'record-cell-same';
                    }
                }
                if ($tempMeisaiData) {
                    //月度開始時設定と変更履歴を比較
                    $before = isset($kintaiTimeData['old'][$tempMeisaiData[0]['適用区分']]) ? $kintaiTimeData['old'][$tempMeisaiData[0]['適用区分']] : [];
                    $after = isset($tempMeisaiData[0]) ? $tempMeisaiData[0] : [];
                    $className = $this->checkDifferenceItemKintaiTimeDetail($before, $after, $className, $tempMeisaiData[0]['適用区分']);
                } else {
                    //月度開始時設定と最新設定を比較
                    foreach ($applyKubunList as $applyKubun) {
                        $before = isset($kintaiTimeData['old'][$applyKubun]) ? $kintaiTimeData['old'][$applyKubun] : [];
                        $after = isset($kintaiTimeData['new'][$applyKubun]) ? $kintaiTimeData['new'][$applyKubun] : [];
                        $className = $this->checkDifferenceItemKintaiTimeDetail($before, $after, $className, $applyKubun);
                    }
                }
                //前回の変更履歴に変更点を上書きする
                $meisaiData = [];
                $index = 0;
                foreach ($tempMeisaiData as $data) {
                    //前回のデータを複写
                    if ($index === 0) {
                        $meisaiData[$index] = $kintaiTimeData['old'];
                    } else {
                        $meisaiData[$index] = $meisaiData[$index - 1];
                    }
                    //前回の変更履歴と今回の変更履歴を比較
                    $before = isset($meisaiData[$index][$data['適用区分']]) ? $meisaiData[$index][$data['適用区分']] : [];
                    $after = isset($data) ? $data : [];
                    $className = $this->checkDifferenceItemKintaiTimeDetail($before, $after, $className, $data['適用区分']);
                    //変更点を上書き
                    $meisaiData[$index][$data['適用区分']] = $data;
                    //ヘッダーの更新日付を取得
                    $meisaiData[$index][0]['更新日付'] = $data['更新日付'];
                    $index += 1;
                }
                if ($tempMeisaiData) {
                    //変更履歴と最新設定を比較
                    foreach ($applyKubunList as $applyKubun) {
                        $before = isset($meisaiData[count($meisaiData) - 1][$applyKubun]) ? $meisaiData[count($meisaiData) - 1][$applyKubun] : [];
                        $after = isset($kintaiTimeData['new'][$applyKubun]) ? $kintaiTimeData['new'][$applyKubun] : [];
                        $className = $this->checkDifferenceItemKintaiTimeDetail($before, $after, $className, $applyKubun);
                    }
                }
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerKintaiTimeDetail：勤怠基本マスタ（時間帯設定）変更履歴詳細レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'fcTenpoSetting', 'kintaiTimeData', 'meisaiData', 'resultMessage', 'className', 'applyKubunList'));
    }

    /**
     * 勤怠基本マスタ（所定時間所定日数設定）変更履歴詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerKintaiFixedTimeSettingDetail で呼ばれる。
     */
    public function loadLayerKintaiFixedTimeSettingDetail()
    {
        $this->logger->operation('勤怠基本マスタ（所定時間所定日数設定）変更履歴詳細レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerKintaiFixedTimeSettingDetail：勤怠基本マスタ（所定時間所定日数設定）変更履歴詳細レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        try {
            //[M_店舗].[業態CD]取得処理
            $requestData['gyotaiCode'] = $dao->selectGyotaiCode($requestData['kigyoCode'], $requestData['tenpoCode']);
            //FC店舗設定チェック
            $data = $this->checkExistChangeFcTenpoSettingData($requestData);
            $resultCode = $data['resultCode'];
            $resultMessage = $data['resultMessage'];
            if ($resultCode === CODE_SUCCESSFUL) {
                //FC店舗設定、抽出条件企業CDを取得
                $data = $this->getFcTenpoSetting($requestData);
                $fcTenpoSetting = $data['fcTenpoSetting'];
                //[M_所定時間設定]取得処理
                $kintaiFixedTimeSettingData = $this->getFixedTimeSetting($requestData, $data['kigyoCodeNew'], $data['kigyoCodeOld']);
                $requestData['settingUnitOld'] = $kintaiFixedTimeSettingData['old']['設定単位'];
                $requestData['settingUnitNew'] = $kintaiFixedTimeSettingData['new']['設定単位'];
                //変更履歴データの取得
                $meisaiData = $dao->selectKintaiFixedTimeSetting($data['kigyoCodeNew'], $requestData, false, true);
                foreach ($meisaiData as &$row) {
                    //時分表示（HH:mm）に変換
                    $tempString = DateTimeUtility::convertHourValueToHHMM($row['日所定時間']);
                    $tempString = explode(':', $tempString);
                    $row['日所定時間'] = $tempString[0] . '時間' . $tempString[1] . '分';
                    $tempString = DateTimeUtility::convertHourValueToHHMM($row['日所定時間PA']);
                    $tempString = explode(':', $tempString);
                    $row['日所定時間PA'] = $tempString[0] . '時間' . $tempString[1] . '分';
                }
                //[M_所定時間設定]の項目に差異があるかチェック
                $className = $this->checkDifferenceItemDetail($kintaiFixedTimeSettingData, $meisaiData);
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerKintaiFixedTimeSettingDetail：勤怠基本マスタ（所定時間所定日数設定）変更履歴詳細レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'fcTenpoSetting', 'kintaiFixedTimeSettingData', 'meisaiData', 'className', 'resultMessage'));
    }

    /**
     * 勤怠基本マスタ（月所定時間所定日数設定）変更履歴詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerKintaiFixedTimeSettingByMonthDetail で呼ばれる。
     */
    public function loadLayerKintaiFixedTimeSettingByMonthDetail()
    {
        $this->logger->operation('勤怠基本マスタ（月所定時間所定日数設定）変更履歴詳細レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerKintaiFixedTimeSettingByMonthDetail：勤怠基本マスタ（月所定時間所定日数設定）変更履歴詳細レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        try {
            //[M_店舗].[業態CD]取得処理
            $requestData['gyotaiCode'] = $dao->selectGyotaiCode($requestData['kigyoCode'], $requestData['tenpoCode']);
            //FC店舗設定チェック
            $data = $this->checkExistChangeFcTenpoSettingData($requestData);
            $resultCode = $data['resultCode'];
            $resultMessage = $data['resultMessage'];
            if ($resultCode === CODE_SUCCESSFUL) {
                //FC店舗設定、抽出条件企業CDを取得
                $data = $this->getFcTenpoSetting($requestData);
                $fcTenpoSetting = $data['fcTenpoSetting'];
                //[M_月別所定時間所定日数設定]取得処理
                $kintaiFixedTimeSettingDataByMonth = $this->getFixedTimeSettingByMonth($requestData, $data['kigyoCodeNew'], $data['kigyoCodeOld']);
                $requestData['settingUnitOld'] = $kintaiFixedTimeSettingDataByMonth['old']['設定単位'];
                $requestData['settingUnitNew'] = $kintaiFixedTimeSettingDataByMonth['new']['設定単位'];
                //変更履歴データの取得
                $meisaiData = $dao->selectKintaiFixedTimeSettingByMonth($data['kigyoCodeNew'], $requestData, false, true);
                //[M_月別所定時間所定日数設定]の項目に差異があるかチェック
                $className = $this->checkDifferenceItemDetail($kintaiFixedTimeSettingDataByMonth, $meisaiData);
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerKintaiFixedTimeSettingByMonthDetail：勤怠基本マスタ（月所定時間所定日数設定）変更履歴詳細レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'fcTenpoSetting', 'kintaiFixedTimeSettingDataByMonth', 'meisaiData', 'className', 'resultMessage'));
    }

    /**
     * 従業員マスタ変更履歴レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerShainMaster で呼ばれる。
     */
    public function loadLayerShainMaster()
    {
        $this->logger->operation('従業員マスタ変更履歴レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerShainMaster：従業員マスタ変更履歴レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        //対象月度（SQL用）
        $requestData['getsudo'] = $requestData['targetGetsudo'];
        //対象月度（表示用）
        $requestData['targetGetsudo'] = substr($requestData['targetGetsudo'], 0, 4) . '年' . substr($requestData['targetGetsudo'], -2) . '月度';
        try {
            //[M_社員]取得処理
            $shainData = $this->getShainMaster($requestData);
            //[M_社員]の項目に差異があるかチェック
            $shainData = $this->checkDifferenceItem($shainData);
            foreach (array_keys($shainData['new']) as $itemName) {
                //[M_社員]データのカンマフォーマット
                $numberFormatShainData = $this->getNumberFormatShainData($shainData, $itemName, []);
                $shainData['old'] = $numberFormatShainData['old'];
                $shainData['new'] = $numberFormatShainData['new'];
            }
            //応援交通費取得処理
            $trafficCostData['data'] = $dao->selectOuenTrafficCost($requestData, false);
            if ($trafficCostData['data']) {
                $trafficCostData['showOuenTrafficCost'] = true;
            } else {
                $trafficCostData['showOuenTrafficCost'] = false;
            }
            $trafficCostData['showButtonCheckLogAll'] = false;
            foreach ($trafficCostData['data'] as &$row) {
                //月度開始日の設定が最新と同じかどうか
                if ($row['更新日付_最新設定'] !== '' && $row['更新日付_最新設定'] < $requestData['getsudoDateFrom']) {
                    $row['応援交通費_月度開始設定'] = $row['応援交通費_最新設定'];
                    $row['交通費支払元_月度開始設定'] = $row['交通費支払元_最新設定'];
                }
                //月度開始時と最新設定に違いがある場合、詳細履歴確認ボタンを表示
                if ($row['応援交通費_最新設定'] !== $row['応援交通費_月度開始設定'] || $row['交通費支払元_最新設定'] !== $row['交通費支払元_月度開始設定']) {
                    $trafficCostData['showButtonCheckLogAll'] = true;
                }
                //応援交通費に差異があるかチェック
                if ($row['交通費支払元_月度開始設定'] . $row['応援交通費_月度開始設定'] === $row['交通費支払元_最新設定'] . $row['応援交通費_最新設定']) {
                    $row['表示用明細行クラス名'] = 'record-cell-same';
                } else {
                    $row['表示用明細行クラス名'] = 'record-cell-different';
                }
                //カンマフォーマット
                if ($row['応援交通費_月度開始設定'] !== '') {
                    $row['応援交通費_月度開始設定'] = number_format((float)$row['応援交通費_月度開始設定'], 0);
                }
                if ($row['応援交通費_最新設定'] !== '') {
                    $row['応援交通費_最新設定'] = number_format((float)$row['応援交通費_最新設定'], 0);
                }
            }

            //TODO: ３次以降のみ有効
            if (true) {
                //[M_従業員別月別所定時間所定日数設定]取得処理
                $shainFixedTimeSettingData = $this->getShainFixedTimeSetting($requestData);
                //[M_従業員別月別所定時間所定日数設定]の項目に差異があるかチェック
                $shainFixedTimeSettingData = $this->checkDifferenceItem($shainFixedTimeSettingData);
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerShainMaster：従業員マスタ変更履歴レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'shainData', 'trafficCostData', 'requestData', 'shainFixedTimeSettingData'));
    }

    /**
     * 従業員マスタ（基本設定）変更履歴詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerShainBaseDetail で呼ばれる。
     */
    public function loadLayerShainBaseDetail()
    {
        $this->logger->operation('従業員マスタ（基本設定）変更履歴詳細レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerShainBaseDetail：従業員マスタ（基本設定）変更履歴詳細レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        try {
            //FC店舗設定チェック
            $data = $this->checkExistChangeFcTenpoSettingData($requestData);
            $resultCode = $data['resultCode'];
            $resultMessage = $data['resultMessage'];

            //変更履歴データの取得
            $meisaiData = $dao->selectShainMaster($requestData, false, true);
            //[M_社員]取得処理
            $shainData = $this->getShainMaster($requestData);
            //[M_社員]の項目に差異があるかチェック
            $className = $this->checkDifferenceItemDetail($shainData, $meisaiData);
            foreach (array_keys($shainData['new']) as $itemName) {
                //[M_社員]データのカンマフォーマット
                $numberFormatShainData = $this->getNumberFormatShainData($shainData, $itemName, []);
                $shainData['old'] = $numberFormatShainData['old'];
                $shainData['new'] = $numberFormatShainData['new'];
            }
            foreach ($meisaiData as &$row) {
                foreach (array_keys($row) as $meisaiItemName) {
                    //変更履歴データのカンマフォーマット
                    $row = $this->getNumberFormatShainData([], $meisaiItemName, $row);
                }
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerShainBaseDetail：従業員マスタ（基本設定）変更履歴詳細レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'shainData', 'meisaiData', 'requestData', 'className', 'resultMessage'));
    }

    /**
     * 従業員マスタ（応援交通費）変更履歴詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerShainTrafficCostDetail で呼ばれる。
     */
    public function loadLayerShainTrafficCostDetail()
    {
        $this->logger->operation('従業員マスタ（応援交通費）変更履歴詳細レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerShainTrafficCostDetail：従業員マスタ（応援交通費）変更履歴詳細レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        try {
            //FC店舗設定チェック
            $data = $this->checkExistChangeFcTenpoSettingData($requestData);
            $resultCode = $data['resultCode'];
            $resultMessage = $data['resultMessage'];

            //変更履歴データの取得
            $trafficCostData = $dao->selectOuenTrafficCost($requestData, false);
            $meisaiData = $dao->selectOuenTrafficCost($requestData, true);
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerShainTrafficCostDetail：従業員マスタ（応援交通費）変更履歴詳細レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'trafficCostData', 'requestData', 'meisaiData', 'resultMessage'));
    }

    /**
     * 従業員マスタ（所定時間所定日数設定）変更履歴詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerShainFixedTimeSettingDetail で呼ばれる。
     */
    public function loadLayerShainFixedTimeSettingDetail()
    {
        $this->logger->operation('従業員マスタ（所定時間所定日数設定）変更履歴詳細レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerShainFixedTimeSettingDetail：従業員マスタ（所定時間所定日数設定）変更履歴詳細レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        try {
            //FC店舗設定チェック
            $data = $this->checkExistChangeFcTenpoSettingData($requestData);
            $resultCode = $data['resultCode'];
            $resultMessage = $data['resultMessage'];

            //変更履歴データの取得
            $meisaiData = $dao->selectShainFixedTimeSetting($requestData, false, true);
            //[M_従業員別月別所定時間所定日数設定]取得処理
            $shainFixedTimeSettingData = $this->getShainFixedTimeSetting($requestData);
            //[M_従業員別月別所定時間所定日数設定]の項目に差異があるかチェック
            $className = $this->checkDifferenceItemDetail($shainFixedTimeSettingData, $meisaiData);
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerShainFixedTimeSettingDetail：従業員マスタ（所定時間所定日数設定）変更履歴詳細レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'shainFixedTimeSettingData', 'meisaiData', 'requestData', 'className', 'resultMessage'));
    }

    /**
     * 所属変更詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerIsanBelonging で呼ばれる。
     */
    public function loadLayerIsanBelonging()
    {
        $this->logger->operation('所属変更詳細レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerIsanBelonging：所属変更詳細レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $resultCode = CODE_SUCCESSFUL;
        try {
            //現データ取得
            $meisaiData = $this->getIsanDetailData($requestData);
            $isanMeisaiData = $meisaiData['isan'];
            $requestData = $meisaiData['requestData'];
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerIsanBelonging：所属変更詳細レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'isanMeisaiData'));
    }

    /**
     * 人件費違算詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerIsanPersonalCost で呼ばれる。
     */
    public function loadLayerIsanPersonalCost()
    {
        $this->logger->operation('人件費違算詳細レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerIsanPersonalCost：人件費違算詳細レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $resultCode = CODE_SUCCESSFUL;
        try {
            //指定従業員の氏名取得
            $requestData['shainName'] = (new Tbf320Dao($this))->selectShainName($requestData['kigyoCode'], $requestData['shainCode']);
            //現データ取得
            $meisaiData = $this->getIsanDetailData($requestData);
            $isanMeisaiData = $meisaiData['isan'];
            //再計算データ取得
            $recalculateMeisaiData = $meisaiData['recalculate'];
            $requestData = $meisaiData['requestData'];
            $personalCostTotal = (float)array_sum(array_column($isanMeisaiData, '人件費'));
            $recalculatePersonalCostTotal = (float)array_sum(array_column($recalculateMeisaiData, '再計算人件費'));
            $differenceTotal = ((float)array_sum(array_column($recalculateMeisaiData, '再計算人件費')) - (float)array_sum(array_column($isanMeisaiData, '人件費')));
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerIsanPersonalCost：人件費違算詳細レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'isanMeisaiData', 'recalculateMeisaiData', 'personalCostTotal', 'recalculatePersonalCostTotal', 'differenceTotal'));
    }

    /**
     * 交通費違算詳細レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerIsanTrafficCost で呼ばれる。
     */
    public function loadLayerIsanTrafficCost()
    {
        $this->logger->operation('交通費違算詳細レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerIsanTrafficCost：交通費違算詳細レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $resultCode = CODE_SUCCESSFUL;
        try {
            //現データ取得
            $meisaiData = $this->getIsanDetailData($requestData);
            $isanMeisaiData = $meisaiData['isan'];
            //再計算データ取得
            $recalculateMeisaiData = $meisaiData['recalculate'];
            $requestData = $meisaiData['requestData'];
            $trafficCostTotal = (float)array_sum(array_column($isanMeisaiData, '現自店交通費'));
            $ouenTrafficCostTotal = (float)array_sum(array_column($isanMeisaiData, '現応援交通費'));
            $recalculateTrafficCostTotal = (float)array_sum(array_column($recalculateMeisaiData, '再計算交通費_自店'));
            $recalculateOuenTrafficCostTotal = (float)array_sum(array_column($recalculateMeisaiData, '再計算交通費_他店'));
            $differenceTotal = ((float)array_sum(array_column($recalculateMeisaiData, '再計算交通費_自店'))
                + (float)array_sum(array_column($recalculateMeisaiData, '再計算交通費_他店'))
                - (float)array_sum(array_column($isanMeisaiData, '現自店交通費'))
                - (float)array_sum(array_column($isanMeisaiData, '現応援交通費')));
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerIsanTrafficCost：交通費違算詳細レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'isanMeisaiData', 'recalculateMeisaiData', 'trafficCostTotal', 'ouenTrafficCostTotal', 'recalculateTrafficCostTotal', 'recalculateOuenTrafficCostTotal', 'differenceTotal'));
    }

    /**
     * 再計算処理ｽﾃｰﾀｽの更新処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/updateRecalculateShoriStatus で呼ばれる。
     */
    public function updateRecalculateShoriStatus()
    {
        $this->logger->operation('再計算処理ｽﾃｰﾀｽの更新処理');
        $this->logger->debug('Tbf320Controller->updateRecalculateShoriStatus：再計算処理ｽﾃｰﾀｽの更新処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf320Dao($this);
        $requestData = $this->request->getData();
        $batchId = '';
        try {
            if (!$this->notEmpty($requestData['batchId'])) {
                //再計算済みのデータ存在チェック
                $existRecalculatedData = $dao->selectExistRecalculatedData($requestData);
                if (!$existRecalculatedData) {
                    //再計算処理ｽﾃｰﾀｽの更新処理
                    $dao->updateRecalculateShoriStatus($requestData);
                    //バッチ起動
                    $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP320' . DS . 'TBP320.exe '
                        . (string)((int)$requestData['isanKubun'] + 3) . ' '
                        . '"' . $this->getAspitSession()->aspitId() . '" '
                        . '"' . $requestData['createDateTime'] . '" '
                        . $requestData['displayOrder'];
                    $result = $this->requestBatchCommand($command);
                    $batchId = $result['batchId'];
                }
            } else {
                $batchId = $requestData['batchId'];
            }
            //更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            //更新失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf320Controller->updateRecalculateShoriStatus：再計算処理ｽﾃｰﾀｽの更新処理失敗：' . strval($e));
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'requestData'));
    }

    /**
     * 処理ステータス更新チェック処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/updateCheckShoriStatus で呼ばれる。
     */
    public function updateCheckShoriStatus()
    {
        $this->logger->operation('処理ステータス更新チェック処理');
        $this->logger->debug('Tbf320Controller->updateCheckShoriStatus：処理ステータスチェック処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        $isBatchErr = false;
        $isanKubun = $requestData['isanKubun'];
        try {
            //バッチの処理ステータスを取得
            if ($this->notEmpty($requestData['batchId'])) {
                $result = $this->selectBatchStatus($requestData['batchId']);
                if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                    $this->logger->error('Tbf320Controller->updateCheckShoriStatus：バッチ起動失敗：' . $result['resultMessage']);
                    $resultCode = $result['resultCode'];
                    $resultMessage = $result['resultMessage'];
                    $isRedisplay = false;
                    $isBatchErr = true;
                    //View変数の初期化
                    $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'isBatchErr'));
                    return;
                }
            }
            //[WB_違算人件費再計算対象]より処理ステータスを取得
            $this->logger->debug('Tbf320Controller->updateCheckShoriStatus：[WB_違算人件費再計算対象]より処理ステータスを取得');
            $shoriStatus = $dao->selectRecalculateShoriStatus($requestData);
            //処理ｽﾃｰﾀｽが「正常終了」でない場合は再表示
            if ($shoriStatus < Tbf320Dao::SHORI_STATUS_SUCCESS) {
                $isRedisplay = true;
            } else {
                $isRedisplay = false;
            }
            //取得成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            //取得失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf320Controller->updateCheckShoriStatus：処理ステータス取得失敗：' . strval($e));
        }
        //View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'isBatchErr', 'isanKubun'));
    }

    /**
     * 再計算処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/updateRecalculation で呼ばれる。
     */
    public function updateRecalculation()
    {
        $this->logger->operation('再計算処理');
        $this->logger->debug('Tbf320Controller->updateRecalculation：再計算処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        $resultMessage = '';
        try {
            $shainList = [];
            for ($i = 0; $i < (int)$meisaiFormData['detailCount']; $i++) {
                $this->logger->debug('Tbf320Controller->updateRecalculation：[WB_違算人件費再計算対象]ワークデータ更新');
                //[WB_違算人件費再計算対象]の更新処理
                $dao->updateWorkRecalculateTarget($meisaiFormData['selectFlag_' . $i], $meisaiFormData['displayOrder_' . $i], $meisaiFormData['createDateTime']);
                //対象社員リスト取得
                $shainList[] = $meisaiFormData['shainCode_' . $i];
            }
            //再計算処理対象存在チェック処理
            $existRecalculateTarget = $dao->selectExistRecalculateTarget($meisaiFormData['createDateTime']);
            if (!$existRecalculateTarget) {
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
            }
            if ($resultMessage === '') {
                //再計算の同時実行チェック処理
                $existMultiExecute = $dao->selectExistMultiExecute($meisaiFormData, $shainList);
                if ($existMultiExecute) {
                    $resultMessage = '現在、再計算中の従業員が選択されています。<br>時間をおいてから再計算を行ってください。';
                }
            }
            if ($resultMessage === '') {
                switch ($meisaiFormData['recalculateMode']) {
                    case Tbf320Dao::RECALCULATE_MODE_PERSONAL_COST:
                        //再計算処理モード：人件費のみ再計算
                        $this->logger->operation('人件費のみ再計算');
                        break;
                    case Tbf320Dao::RECALCULATE_MODE_TRAFFIC_COST:
                        //再計算処理モード：交通費のみ再計算
                        $this->logger->operation('交通費のみ再計算');
                        break;
                    case Tbf320Dao::RECALCULATE_MODE_ALL:
                        //再計算処理モード：全て再計算
                        $this->logger->operation('全て再計算');
                        break;
                }
                $tranResult = $this->transaction(function () use ($dao, $meisaiFormData) {
                    //[L_違算人件費再計算2018]の登録処理
                    $shoriId = $dao->insertIsanPersonalCostRecalculate($meisaiFormData);
                    //[L_違算人件費再計算_社員2018]の登録処理
                    $rowCount = $dao->insertIsanPersonalCostRecalculateShain($shoriId, $meisaiFormData['createDateTime']);
                    $result['shoriId'] = $shoriId;
                    $result['rowCount'] = $rowCount;
                    return $result;
                }, $dao->getConnectionNo());
                if ($tranResult['rowCount'] > 0) {
                    //バッチ起動
                    $shoriId = $tranResult['shoriId'];
                    $command = AspitPath::getPathOfBatchDotNet() . DS . 'TBP320' . DS . 'TBP320.exe 4 ' . $shoriId;
                    $batchId = $this->requestBatchCommand($command)['batchId'];
                } else {
                    $resultCode = CODE_DB_ERROR;
                    $resultMessage = $this->getMessage(CODE_DB_ERROR);
                    $this->logger->debug('Tbf320Controller->updateRecalculation：[L_違算人件費再計算_社員2018]の登録処理失敗');
                }
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf320Controller->updateRecalculation：再計算処理失敗', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId'));
    }

    /**
     * 処理ステータス更新チェック処理(再計算)。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/updateCheckRecalculate で呼ばれる。
     */
    public function updateCheckRecalculate()
    {
        $this->logger->operation('処理ステータス更新チェック処理(再計算)');
        $this->logger->debug('Tbf320Controller->updateCheckRecalculate：処理ステータスチェック処理(再計算)：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $searchFormData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        $exeStatusFlag = '';
        try {
            //バッチの処理ステータスを取得
            if ($this->notEmpty($searchFormData['batchId'])) {
                $result = $this->selectBatchStatus($searchFormData['batchId']);
                if ($result['resultCode'] === CODE_COMMAND_ERROR) {
                    $this->logger->error('Tbf320Controller->updateCheckRecalculate：バッチ起動失敗：' . $result['resultMessage']);
                    $exeStatusFlag = 'retry';
                    $resultMessage = $result['resultMessage'];
                    //View変数の初期化
                    $this->set(compact('resultMessage', 'exeStatusFlag'));
                    return;
                }
            }
            //[L_違算人件費再計算2018]より処理ステータスを取得
            $this->logger->debug('Tbf320Controller->updateCheckRecalculate：[L_違算人件費再計算2018]より処理ステータスを取得');
            $shoriStatus = $dao->selectShoriStatus($searchFormData['shoriId']);
            switch ($shoriStatus) {
                case Tbf320Dao::SHORI_STATUS_PROCESSING:
                    //処理ｽﾃｰﾀｽ：処理中
                    $resultMessage = '再計算処理を開始しました。<br>再計算処理の結果詳細(処理の状況を含む)は「実行履歴」から確認してください。';
                    break;
                case Tbf320Dao::SHORI_STATUS_SUCCESS:
                    //処理ｽﾃｰﾀｽ：正常終了
                    $resultMessage = '再計算処理が終了しました。<br>再計算処理の結果詳細(処理の状況を含む)は「実行履歴」から確認してください。';
                    break;
                case Tbf320Dao::SHORI_STATUS_DATA_NONE:
                    //処理ｽﾃｰﾀｽ：処理対象無し
                    $resultMessage = '処理対象がありませんでした。';
                    break;
                case Tbf320Dao::SHORI_STATUS_DATA_ERROR:
                    //処理ｽﾃｰﾀｽ：エラーデータあり
                    $resultMessage = '再計算処理に失敗した従業員がいます。<br>詳細は「実行履歴」から確認してください。再処理は時間をおいて行ってください。';
                    break;
                case Tbf320Dao::SHORI_STATUS_ERROR:
                    //処理ｽﾃｰﾀｽ：異常終了
                    $resultMessage = $this->getMessage(CODE_DB_ERROR);
                    break;
                default:
                    $resultMessage = $this->getMessage(CODE_DB_ERROR);
                    break;
            }
        } catch (AspitException $e) {
            //取得失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf320Controller->updateCheckRecalculate：処理ステータス取得失敗：' . strval($e));
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'exeStatusFlag'));
    }

    /**
     * 再計算実行履歴レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/loadLayerRecalculateLog で呼ばれる。
     */
    public function loadLayerRecalculateLog()
    {
        $this->logger->operation('再計算実行履歴レイヤ表示処理');
        $this->logger->debug('Tbf320Controller->loadLayerRecalculateLog：再計算実行履歴レイヤ表示処理' . var_export($this->request->getData(), true));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        try {
            $recalculateLog = $dao->selectRecalculateLog($requestData['fcMode']);
            if (!$recalculateLog) {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf320Controller->loadLayerRecalculateLog：再計算実行履歴レイヤ表示処理失敗', $e);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'recalculateLog'));
    }

    /**
     * ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/download-file で呼ばれる。
     * @throws AspitException
     */
    public function downloadFile()
    {
        $this->logger->operation('ファイルダウンロード処理');
        $this->logger->debug('Tbf320Controller->downloadFile：ファイルダウンロード処理：' . var_export($this->request->getData(), true));
        $meisaiFormData = $this->request->getData();
        $dao = new Tbf320Dao($this);
        //再計算実行履歴データ取得処理
        $recalculateLogList = $dao->selectRecalculateLogCsv($meisaiFormData['shoriId']);
        //ボディーにセットする文字列を取得する
        $string = "対象月度,対象企業,処理対象,店舗,部署,社員コード,氏名,従業員区分,再計算結果,エラーメッセージ\r\n";
        foreach ($recalculateLogList as $recalculateLog) {
            $recalculateLog['対象月度'] = substr($recalculateLog['対象月度'], 0, 4) . '年' . substr($recalculateLog['対象月度'], -2) . '月度';
            $tempString = implode(",", $recalculateLog);
            $string .= $tempString . "\r\n";
        }
        //ファイル名を取得する
        $fileName = '再実行履歴.csv';
        //用意した文字列でダウンロードさせる
        return $this->getDownloadResponseByString($string, $fileName, 'csv');
    }

    /**
     * 勤怠基本マスタ情報取得処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf320/getKintaiMasterData で呼ばれる。
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    public function getKintaiMasterData()
    {
        $this->logger->operation('勤怠基本マスタ情報取得処理');
        $this->logger->debug('Tbf320Controller->getKintaiMasterData：勤怠基本マスタ情報取得処理');

        //変数初期化処理
        $requestData = $this->request->getData();
        $now = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $dao = new Tbf320Dao($this);
        $kintaiData = [];
        $kintaiDataGetFlag = false;
        if ($requestData['kigyo'] === '' || $requestData['kigyo'] === '0') {
            $kigyoCode = $this->getWorkComCode();
            $kintaiDataGetFlag = true;
        } else {
            try {
                $kigyoCode = $requestData['kigyo'];
                $fcTenpoSetting = $dao->selectFcTenpoSetting($kigyoCode);
                if ($fcTenpoSetting === Tbf320Dao::FC_TENPO_SETTING_CHECK) {
                    //ＦＣ店舗設定有りの場合のみ、勤怠基本マスタ情報を取得
                    $kintaiDataGetFlag = true;
                }
            } catch (AspitNoRecordException $e) {
            }
        }
        if ($kintaiDataGetFlag) {
            //勤怠基本マスタ情報を取得
            $KintaiMasterDao = new KintaiMasterDao($this);
            $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($kigyoCode, ['0' => '0']);
            $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, '0');
            $kintaiData['shimeDay'] = $kintaiMaster_tenpo->getByColName('締日');
            $kintaiData['shimeDayPA'] = $kintaiMaster_tenpo->getByColName('締日PA');
            $kintaiData['getsudoFlag'] = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
            $kintaiData['getsudoFlagPA'] = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');
            $kintaiData['getsudo'] = $this->getGetsudo($now, $kintaiData['shimeDay'], $kintaiData['getsudoFlag']);
            $kintaiData['getsudoPA'] = $this->getGetsudo($now, $kintaiData['shimeDayPA'], $kintaiData['getsudoFlagPA']);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('kintaiData'));
    }

    /**
     * 指定した店舗の[TMP_店舗別勤怠基本]の返却。
     *
     * @param array  $kintaiMasterList
     * @param string $tenpoCode
     * @return KintaiMaster
     */
    private function getKintaiMaster_tenpo(array $kintaiMasterList, string $tenpoCode): KintaiMaster
    {
        return $kintaiMasterList[$tenpoCode];
    }

    /**
     * [M_勤怠基本]取得処理。
     *
     * @param array  $requestData
     * @param string $kigyoCodeNew 新企業CD
     * @param string $kigyoCodeOld 旧企業CD
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function getKintaiMaster(array $requestData, string $kigyoCodeNew, string $kigyoCodeOld): array
    {
        $dao = new Tbf320Dao($this);
        //新データ
        $kintaiData['new'] = $dao->selectKintaiMaster($kigyoCodeNew, $requestData, true, false)[0];
        if ($kintaiData['new']['更新日付'] < $requestData['getsudoDateFrom']) {
            $kintaiData['showButtonCheckLogAll'] = false;
            $kintaiData['old'] = $kintaiData['new'];
        } else {
            //旧データ
            $kintaiData['showButtonCheckLogAll'] = true;
            $kintaiData['old'] = $dao->selectKintaiMaster($kigyoCodeOld, $requestData, false, false);
            if ($kintaiData['old']) {
                $kintaiData['old'] = $kintaiData['old'][0];
            } else {
                $kintaiData['old']['締日'] = '';
                $kintaiData['old']['月度ﾌﾗｸﾞ'] = '';
                $kintaiData['old']['締日PA'] = '';
                $kintaiData['old']['月度ﾌﾗｸﾞPA'] = '';
                $kintaiData['old']['人件費適用区分'] = '';
                $kintaiData['old']['人件費まるめ区分'] = '';
                $kintaiData['old']['金額計算端数'] = '';
                $kintaiData['old']['月給計上'] = '';
                $kintaiData['old']['交通費計上'] = '';
                $kintaiData['old']['社員研修期間区分'] = '';
                $kintaiData['old']['社員研修在籍期間月日区分'] = '';
                $kintaiData['old']['社員研修期間'] = '';
                $kintaiData['old']['ﾊﾟｰﾄ研修期間区分'] = '';
                $kintaiData['old']['ﾊﾟｰﾄ研修在籍期間月日区分'] = '';
                $kintaiData['old']['ﾊﾟｰﾄ研修期間'] = '';
                $kintaiData['old']['ｱﾙﾊﾞｲﾄ研修期間区分'] = '';
                $kintaiData['old']['ｱﾙﾊﾞｲﾄ研修在籍期間月日区分'] = '';
                $kintaiData['old']['ｱﾙﾊﾞｲﾄ研修期間'] = '';
                $kintaiData['old']['端数処理_出勤時間'] = '';
                $kintaiData['old']['端数処理_退勤時間'] = '';
                $kintaiData['old']['端数処理_休憩時間'] = '';
                $kintaiData['old']['月給単価算出'] = '';
                $kintaiData['old']['更新日付'] = '';
            }
        }
        return $kintaiData;
    }

    /**
     * 交通費上限取得処理。
     *
     * @param array  $requestData
     * @param string $kigyoCodeNew 新企業CD
     * @param string $kigyoCodeOld 旧企業CD
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function getKintaiMasterTrafficCost(array $requestData, string $kigyoCodeNew, string $kigyoCodeOld): array
    {
        $dao = new Tbf320Dao($this);
        $requestData['settingUnitOld'] = '';
        $requestData['settingUnitNew'] = '';
        $kintaiTrafficCostData['showTrafficCost'] = true;
        //新データ
        $kintaiTrafficCostData['new'] = $dao->selectKintaiMasterTrafficCost($requestData, true, false)[0];
        $kintaiTrafficCostData['showButtonCheckLogAll'] = true;
        if (!$kintaiTrafficCostData['new']) {
            $kintaiTrafficCostData['new']['店舗CD'] = '-1';
        }
        if ($kintaiTrafficCostData['new']['店舗CD'] !== '0' && $kintaiTrafficCostData['new']['更新日付'] < $requestData['getsudoDateFrom']) {
            $kintaiTrafficCostData['showButtonCheckLogAll'] = false;
            $kintaiTrafficCostData['old'] = $kintaiTrafficCostData['new'];
        } else {
            //旧データ
            $kintaiTrafficCostData['old'] = $dao->selectKintaiMasterTrafficCost($requestData, false, false);
            if ($kintaiTrafficCostData['old']) {
                $kintaiTrafficCostData['old'] = $kintaiTrafficCostData['old'][0];
            } else {
                $kintaiTrafficCostData['old']['交通費上限'] = '';
                $kintaiTrafficCostData['old']['店舗CD'] = '-1';
                $kintaiTrafficCostData['old']['更新日付'] = '';
                $kintaiTrafficCostData['old']['設定単位'] = '';
            }
            if ($kigyoCodeOld === $kigyoCodeNew && $kintaiTrafficCostData['old']['店舗CD'] === $kintaiTrafficCostData['new']['店舗CD'] && $kintaiTrafficCostData['old']['更新日付'] === $kintaiTrafficCostData['new']['更新日付']) {
                $kintaiTrafficCostData['showButtonCheckLogAll'] = false;
            }
        }
        return $kintaiTrafficCostData;
    }

    /**
     * ｶｳﾝﾄ単価設定取得処理。
     *
     * @param array  $requestData
     * @param string $kigyoCodeNew 新企業CD
     * @param string $kigyoCodeOld 旧企業CD
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function getKintaiMasterCountTanka(array $requestData, string $kigyoCodeNew, string $kigyoCodeOld): array
    {
        $dao = new Tbf320Dao($this);
        $requestData['settingUnitOld'] = '';
        $requestData['settingUnitNew'] = '';
        $kintaiCountData['showCount'] = true;
        //新データ
        $kintaiCountData['new'] = $dao->selectKintaiMasterCountTanka($requestData, true, false)[0];
        $kintaiCountData['showButtonCheckLogAll'] = true;
        if (!$kintaiCountData['new']) {
            $kintaiCountData['new']['店舗CD'] = '-1';
        }
        if ($kintaiCountData['new']['店舗CD'] !== '0' && $kintaiCountData['new']['更新日付'] < $requestData['getsudoDateFrom']) {
            $kintaiCountData['showButtonCheckLogAll'] = false;
            $kintaiCountData['old'] = $kintaiCountData['new'];
        } else {
            //旧データ
            $kintaiCountData['old'] = $dao->selectKintaiMasterCountTanka($requestData, false, false);
            if ($kintaiCountData['old']) {
                $kintaiCountData['old'] = $kintaiCountData['old'][0];
            } else {
                $kintaiCountData['old']['店舗CD'] = '-1';
                $kintaiCountData['old']['ｶｳﾝﾄ1名称'] = 'ｶｳﾝﾄ1';
                $kintaiCountData['old']['ｶｳﾝﾄ2名称'] = 'ｶｳﾝﾄ2';
                $kintaiCountData['old']['ｶｳﾝﾄ3名称'] = 'ｶｳﾝﾄ3';
                $kintaiCountData['old']['ｶｳﾝﾄ4名称'] = 'ｶｳﾝﾄ4';
                $kintaiCountData['old']['ｶｳﾝﾄ5名称'] = 'ｶｳﾝﾄ5';
                $kintaiCountData['old']['ｶｳﾝﾄ1単価'] = '';
                $kintaiCountData['old']['ｶｳﾝﾄ2単価'] = '';
                $kintaiCountData['old']['ｶｳﾝﾄ3単価'] = '';
                $kintaiCountData['old']['ｶｳﾝﾄ4単価'] = '';
                $kintaiCountData['old']['ｶｳﾝﾄ5単価'] = '';
                $kintaiCountData['old']['更新日付'] = '';
                $kintaiCountData['old']['設定単位'] = '';
            }
            if ($kigyoCodeOld === $kigyoCodeNew && $kintaiCountData['old']['店舗CD'] === $kintaiCountData['new']['店舗CD'] && $kintaiCountData['old']['更新日付'] === $kintaiCountData['new']['更新日付']) {
                $kintaiCountData['showButtonCheckLogAll'] = false;
            }
        }
        //カウント使用数取得
        $KintaiMasterDao = new KintaiMasterDao($this);
        $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($requestData['kigyoCode'], ['0' => $requestData['tenpoCode']]);
        $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $requestData['tenpoCode']);
        $kintaiCountData['countUseNumber'] = $kintaiMaster_tenpo->getByColName('カウント使用数');

        return $kintaiCountData;
    }

    /**
     * [M_単価時間設定]取得処理。
     *
     * @param array  $requestData
     * @param string $kigyoCodeNew 新企業CD
     * @param string $kigyoCodeOld 旧企業CD
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function getKintaiTankaTime(array $requestData, string $kigyoCodeNew, string $kigyoCodeOld): array
    {
        $dao = new Tbf320Dao($this);
        $kintaiTimeData['showButtonCheckLogAll'] = true;
        $kintaiTimeData['old'] = [];
        $kintaiTimeData['showTime'] = true;
        $requestData['settingUnitOld'] = '';
        $requestData['settingUnitNew'] = '';
        //新データ
        $kintaiTimeData['new'] = $dao->selectKintaiTankaTime($kigyoCodeNew, $requestData, true, false);
        //優先度の高い設定を取得
        $kigyoUnitNew = [];
        $gyotaiUnitNew = [];
        $tenpoUnitNew = [];
        foreach ($kintaiTimeData['new'] as $dataNew) {
            switch ($dataNew['設定単位']) {
                case '企業単位':
                    $kigyoUnitNew[] = $dataNew;
                    break;
                case '業態単位':
                    $gyotaiUnitNew[] = $dataNew;
                    break;
                case '店舗単位':
                    $tenpoUnitNew[] = $dataNew;
                    break;
            }
        }
        if ($tenpoUnitNew) {
            $kintaiTimeData['new'] = $tenpoUnitNew;
        } elseif ($gyotaiUnitNew) {
            $kintaiTimeData['new'] = $gyotaiUnitNew;
        } else {
            $kintaiTimeData['new'] = $kigyoUnitNew;
        }
        $maxUpdateDate = date_create_immutable(max(array_column($kintaiTimeData['new'], '更新日付')))->format(DateTimeUtility::DATE);
        if ($kintaiTimeData['new'][0]['設定単位'] === '店舗単位' && $maxUpdateDate < $requestData['getsudoDateFrom']) {
            $kintaiTimeData['old'] = $kintaiTimeData['new'];
            $kintaiTimeData['showButtonCheckLogAll'] = false;
        }
        if (count($kintaiTimeData['old']) !== 1) {
            //旧データ
            $kintaiTimeData['old'] = $dao->selectKintaiTankaTime($kigyoCodeOld, $requestData, false, false);
            //優先度の高い設定を取得
            $kigyoUnitOld = [];
            $gyotaiUnitOld = [];
            $tenpoUnitOld = [];
            foreach ($kintaiTimeData['old'] as $dataOld) {
                switch ($dataOld['設定単位']) {
                    case '企業単位':
                        $kigyoUnitOld[] = $dataOld;
                        break;
                    case '業態単位':
                        $gyotaiUnitOld[] = $dataOld;
                        break;
                    case '店舗単位':
                        $tenpoUnitOld[] = $dataOld;
                        break;
                }
            }
            if ($tenpoUnitOld) {
                $kintaiTimeData['old'] = $tenpoUnitOld;
            } elseif ($gyotaiUnitOld) {
                $kintaiTimeData['old'] = $gyotaiUnitOld;
            } else {
                $kintaiTimeData['old'] = $kigyoUnitOld;
            }
            if (!$kintaiTimeData['old']) {
                //時間帯設定が存在しない場合は項目非表示
                if (!$kintaiTimeData['new']) {
                    $kintaiTimeData['showTime'] = false;
                }
            }
        }
        return $kintaiTimeData;
    }

    /**
     * [M_所定時間設定]取得処理。
     *
     * @param array  $requestData
     * @param string $kigyoCodeNew 新企業CD
     * @param string $kigyoCodeOld 旧企業CD
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function getFixedTimeSetting(array $requestData, string $kigyoCodeNew, string $kigyoCodeOld): array
    {
        $dao = new Tbf320Dao($this);
        $kintaiFixedTimeSettingData['showButtonCheckLogAll'] = true;
        $kintaiFixedTimeSettingData['old'] = [];
        $kintaiFixedTimeSettingData['showTime'] = true;
        $requestData['settingUnitOld'] = '';
        $requestData['settingUnitNew'] = '';
        //新データ
        $kintaiFixedTimeSettingData['new'] = $dao->selectKintaiFixedTimeSetting($kigyoCodeNew, $requestData, true, false);
        if ($kintaiFixedTimeSettingData['new']) {
            $kintaiFixedTimeSettingData['new'] = current($kintaiFixedTimeSettingData['new']);
            //時分表示（HH:mm）に変換
            $tempString = DateTimeUtility::convertHourValueToHHMM($kintaiFixedTimeSettingData['new']['日所定時間']);
            $tempString = explode(':', $tempString);
            $kintaiFixedTimeSettingData['new']['日所定時間'] = $tempString[0] . '時間' . $tempString[1] . '分';
            $tempString = DateTimeUtility::convertHourValueToHHMM($kintaiFixedTimeSettingData['new']['日所定時間PA']);
            $tempString = explode(':', $tempString);
            $kintaiFixedTimeSettingData['new']['日所定時間PA'] = $tempString[0] . '時間' . $tempString[1] . '分';
        } else {
            $kintaiFixedTimeSettingData['new']['更新日付'] = '';
            $kintaiFixedTimeSettingData['new']['店舗CD'] = '';
            $kintaiFixedTimeSettingData['new']['業態CD'] = '';
            $kintaiFixedTimeSettingData['new']['設定単位'] = '';
            $kintaiFixedTimeSettingData['new']['半日所定時間'] = '';
            $kintaiFixedTimeSettingData['new']['半日所定時間PA'] = '';
            $kintaiFixedTimeSettingData['new']['日所定時間'] = '';
            $kintaiFixedTimeSettingData['new']['日所定時間PA'] = '';
        }
        if ($kintaiFixedTimeSettingData['new']['更新日付'] < $requestData['getsudoDateFrom']) {
            $kintaiFixedTimeSettingData['old'] = $kintaiFixedTimeSettingData['new'];
            $kintaiFixedTimeSettingData['showButtonCheckLogAll'] = false;
        }
        if (count($kintaiFixedTimeSettingData['old']) !== 1) {
            //旧データ
            $kintaiFixedTimeSettingData['old'] = $dao->selectKintaiFixedTimeSetting($kigyoCodeOld, $requestData, false, false);

            if ($kintaiFixedTimeSettingData['old']) {
                //優先度の高い設定を取得
                $kigyoUnitOld = [];
                $gyotaiUnitOld = [];
                $tenpoUnitOld = [];
                foreach ($kintaiFixedTimeSettingData['old'] as $dataOld) {
                    switch ($dataOld['設定単位']) {
                        case '企業単位':
                            $kigyoUnitOld = $dataOld;
                            break;
                        case '業態単位':
                            $gyotaiUnitOld = $dataOld;
                            break;
                        case '店舗単位':
                            $tenpoUnitOld = $dataOld;
                            break;
                    }
                }
                if ($tenpoUnitOld) {
                    $kintaiFixedTimeSettingData['old'] = $tenpoUnitOld;
                } elseif ($gyotaiUnitOld) {
                    $kintaiFixedTimeSettingData['old'] = $gyotaiUnitOld;
                } else {
                    $kintaiFixedTimeSettingData['old'] = $kigyoUnitOld;
                }
                //時分表示（HH:mm）に変換
                $tempString = DateTimeUtility::convertHourValueToHHMM($kintaiFixedTimeSettingData['old']['日所定時間']);
                $tempString = explode(':', $tempString);
                $kintaiFixedTimeSettingData['old']['日所定時間'] = $tempString[0] . '時間' . $tempString[1] . '分';
                $tempString = DateTimeUtility::convertHourValueToHHMM($kintaiFixedTimeSettingData['old']['日所定時間PA']);
                $tempString = explode(':', $tempString);
                $kintaiFixedTimeSettingData['old']['日所定時間PA'] = $tempString[0] . '時間' . $tempString[1] . '分';
            } else {
                $kintaiFixedTimeSettingData['old']['更新日付'] = '';
                $kintaiFixedTimeSettingData['old']['店舗CD'] = '';
                $kintaiFixedTimeSettingData['old']['業態CD'] = '';
                $kintaiFixedTimeSettingData['old']['設定単位'] = '';
                $kintaiFixedTimeSettingData['old']['半日所定時間'] = '';
                $kintaiFixedTimeSettingData['old']['半日所定時間PA'] = '';
                $kintaiFixedTimeSettingData['old']['日所定時間'] = '';
                $kintaiFixedTimeSettingData['old']['日所定時間PA'] = '';
            }
            if (!$kintaiFixedTimeSettingData['old']) {
                //所定時間設定が存在しない場合は項目非表示
                if (!$kintaiFixedTimeSettingData['new']) {
                    $kintaiFixedTimeSettingData['showTime'] = false;
                }
            }
        }
        return $kintaiFixedTimeSettingData;
    }

    /**
     * [M_月別所定時間所定日数設定]取得処理。
     *
     * @param array  $requestData
     * @param string $kigyoCodeNew 新企業CD
     * @param string $kigyoCodeOld 旧企業CD
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function getFixedTimeSettingByMonth(array $requestData, string $kigyoCodeNew, string $kigyoCodeOld): array
    {
        $dao = new Tbf320Dao($this);
        $kintaiFixedTimeSettingDataByMonth['showButtonCheckLogAll'] = true;
        $kintaiFixedTimeSettingDataByMonth['old'] = [];
        $kintaiFixedTimeSettingDataByMonth['showTime'] = true;
        $requestData['settingUnitOld'] = '';
        $requestData['settingUnitNew'] = '';
        //新データ
        $kintaiFixedTimeSettingDataByMonth['new'] = $dao->selectKintaiFixedTimeSettingByMonth($kigyoCodeNew, $requestData, true, false);
        if ($kintaiFixedTimeSettingDataByMonth['new']) {
            $kintaiFixedTimeSettingDataByMonth['new'] = current($kintaiFixedTimeSettingDataByMonth['new']);
        } else {
            $kintaiFixedTimeSettingDataByMonth['new']['更新日付'] = '';
            $kintaiFixedTimeSettingDataByMonth['new']['店舗CD'] = '';
            $kintaiFixedTimeSettingDataByMonth['new']['業態CD'] = '';
            $kintaiFixedTimeSettingDataByMonth['new']['設定単位'] = '';
            $kintaiFixedTimeSettingDataByMonth['new']['月所定時間'] = '';
            $kintaiFixedTimeSettingDataByMonth['new']['月所定日数'] = '';
        }
        if ($kintaiFixedTimeSettingDataByMonth['new']['更新日付'] < $requestData['getsudoDateFrom']) {
            $kintaiFixedTimeSettingDataByMonth['old'] = $kintaiFixedTimeSettingDataByMonth['new'];
            $kintaiFixedTimeSettingDataByMonth['showButtonCheckLogAll'] = false;
        }
        if (count($kintaiFixedTimeSettingDataByMonth['old']) !== 1) {
            //旧データ
            $kintaiFixedTimeSettingDataByMonth['old'] = $dao->selectKintaiFixedTimeSettingByMonth($kigyoCodeOld, $requestData, false, false);

            if ($kintaiFixedTimeSettingDataByMonth['old']) {
                //優先度の高い設定を取得
                $kigyoUnitOld = [];
                $gyotaiUnitOld = [];
                $tenpoUnitOld = [];
                foreach ($kintaiFixedTimeSettingDataByMonth['old'] as $dataOld) {
                    switch ($dataOld['設定単位']) {
                        case '企業単位':
                            $kigyoUnitOld = $dataOld;
                            break;
                        case '業態単位':
                            $gyotaiUnitOld = $dataOld;
                            break;
                        case '店舗単位':
                            $tenpoUnitOld = $dataOld;
                            break;
                    }
                }
                if ($tenpoUnitOld) {
                    $kintaiFixedTimeSettingDataByMonth['old'] = $tenpoUnitOld;
                } elseif ($gyotaiUnitOld) {
                    $kintaiFixedTimeSettingDataByMonth['old'] = $gyotaiUnitOld;
                } else {
                    $kintaiFixedTimeSettingDataByMonth['old'] = $kigyoUnitOld;
                }
            } else {
                $kintaiFixedTimeSettingDataByMonth['old']['更新日付'] = '';
                $kintaiFixedTimeSettingDataByMonth['old']['店舗CD'] = '';
                $kintaiFixedTimeSettingDataByMonth['old']['業態CD'] = '';
                $kintaiFixedTimeSettingDataByMonth['old']['設定単位'] = '';
                $kintaiFixedTimeSettingDataByMonth['old']['月所定時間'] = '';
                $kintaiFixedTimeSettingDataByMonth['old']['月所定日数'] = '';
            }
            if (!$kintaiFixedTimeSettingDataByMonth['old']) {
                //月別所定時間所定日数設定が存在しない場合は項目非表示
                if (!$kintaiFixedTimeSettingDataByMonth['new']) {
                    $kintaiFixedTimeSettingDataByMonth['showTime'] = false;
                }
            }
        }
        return $kintaiFixedTimeSettingDataByMonth;
    }

    /**
     * FC店舗設定、抽出条件企業CDを取得処理。
     *
     * @param array $requestData
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     * @throws AspitNoRecordException
     */
    private function getFcTenpoSetting(array $requestData): array
    {
        $dao = new Tbf320Dao($this);
        $fcTenpoSetting['new'] = '';
        $fcTenpoSetting['old'] = '';
        if ($requestData['ownerKigyoCode'] === '0') {
            $kigyoCodeNew = $requestData['kigyoCode'];
            $kigyoCodeOld = $requestData['kigyoCode'];
            $fcTenpoSetting['showFlag'] = false;
        } else {
            //新データ
            $fcTenpoSetting['showFlag'] = true;
            $fcTenpoSetting['new'] = $dao->selectFcTenpoSetting($requestData['ownerKigyoCode']);
            if ($fcTenpoSetting['new'] === Tbf320Dao::FC_TENPO_SETTING_CHECK_NONE) {
                $fcTenpoSetting['new'] = '準拠しない';
                $kigyoCodeNew = $requestData['kigyoCode'];
            } else {
                $fcTenpoSetting['new'] = '準拠する';
                $kigyoCodeNew = $requestData['ownerKigyoCode'];
            }
            try {
                //旧データ
                $fcTenpoSetting['old'] = $dao->selectFcTenpoSettingOld($requestData['ownerKigyoCode'], $requestData['getsudoDateFrom']);
                if ($fcTenpoSetting['old'] === Tbf320Dao::FC_TENPO_SETTING_CHECK_NONE) {
                    $fcTenpoSetting['old'] = '準拠しない';
                    $kigyoCodeOld = $requestData['kigyoCode'];
                } else {
                    $fcTenpoSetting['old'] = '準拠する';
                    $kigyoCodeOld = $requestData['ownerKigyoCode'];
                }
            } catch (AspitNoRecordException $e) {
                $fcTenpoSetting['old'] = $fcTenpoSetting['new'];
                $kigyoCodeOld = $kigyoCodeNew;
                $this->logger->error('Tbf320Controller->getFcTenpoSetting：FC店舗設定、抽出条件企業CDを取得処理失敗', $e);
            }
        }
        $data['fcTenpoSetting'] = $fcTenpoSetting;
        $data['kigyoCodeNew'] = $kigyoCodeNew;
        $data['kigyoCodeOld'] = $kigyoCodeOld;
        return $data;
    }

    /**
     * FC店舗設定チェック処理。
     *
     * @param array $requestData
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function checkExistChangeFcTenpoSettingData(array $requestData): array
    {
        $dao = new Tbf320Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        $resultMessage = '';
        if ($requestData['fcMode'] === FcMode::FC_SEE || $requestData['ownerKigyoCode'] !== '0') {
            $existChangeFcTenpoSettingData = $dao->selectExistChangeFcTenpoSettingData($requestData);
            if ($existChangeFcTenpoSettingData) {
                $resultCode = CODE_DB_ERROR;
                $resultMessage = '途中でFC店舗設定を変更しているため、変更履歴詳細を表示することはできません';
            }
        }
        $data['resultCode'] = $resultCode;
        $data['resultMessage'] = $resultMessage;
        return $data;
    }

    /**
     * [M_社員]取得処理。
     *
     * @param array $requestData
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function getShainMaster(array $requestData): array
    {
        $dao = new Tbf320Dao($this);
        //新データ
        $shainData['new'] = $dao->selectShainMaster($requestData, true, false)[0];
        if ($shainData['new']['更新日付'] < $requestData['getsudoDateFrom']) {
            $shainData['showButtonCheckLogAll'] = false;
            $shainData['old'] = $shainData['new'];
        } else {
            //旧データ
            $shainData['showButtonCheckLogAll'] = true;
            $shainData['old'] = $dao->selectShainMaster($requestData, false, false);
            if ($shainData['old']) {
                $shainData['old'] = $shainData['old'][0];
            } else {
                $shainData['old']['店舗CD'] = '';
                $shainData['old']['部署CD'] = '';
                $shainData['old']['新店舗開始日'] = '';
                $shainData['old']['新店舗CD'] = '';
                $shainData['old']['新部署CD'] = '';
                $shainData['old']['給与区分'] = '';
                $shainData['old']['基本単価'] = '';
                $shainData['old']['単価1'] = '';
                $shainData['old']['単価2'] = '';
                $shainData['old']['単価3'] = '';
                $shainData['old']['単価4'] = '';
                $shainData['old']['単価UP適用区分'] = '';
                $shainData['old']['日給'] = '';
                $shainData['old']['月給'] = '';
                $shainData['old']['新単価開始日'] = '';
                $shainData['old']['新基本単価'] = '';
                $shainData['old']['新単価1'] = '';
                $shainData['old']['新単価2'] = '';
                $shainData['old']['新単価3'] = '';
                $shainData['old']['新単価4'] = '';
                $shainData['old']['新単価UP適用区分'] = '';
                $shainData['old']['新日給'] = '';
                $shainData['old']['新月給'] = '';
                $shainData['old']['研修者区分'] = '';
                $shainData['old']['研修期間設定区分'] = '';
                $shainData['old']['研修期間区分'] = '';
                $shainData['old']['研修在籍期間月日区分'] = '';
                $shainData['old']['研修期間'] = '';
                $shainData['old']['研修単価区分'] = '';
                $shainData['old']['研修時給'] = '';
                $shainData['old']['研修日給'] = '';
                $shainData['old']['交通費適用区分'] = '';
                $shainData['old']['交通費区分'] = '';
                $shainData['old']['交通費上限'] = '';
                $shainData['old']['交通費'] = '';
                $shainData['old']['新交通費開始日'] = '';
                $shainData['old']['新交通費'] = '';
                $shainData['old']['通勤距離'] = '';
                $shainData['old']['更新日付'] = '';
                $shainData['old']['店舗名称'] = '';
                $shainData['old']['部署名称'] = '';
                $shainData['old']['新店舗名称'] = '';
                $shainData['old']['新部署名称'] = '';
                $shainData['old']['社員区分'] = '';
            }
        }
        return $shainData;
    }

    /**
     * 違算詳細データ取得処理。
     *
     * @param array $requestData
     * @return array
     * @throws AspitNoRecordException
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function getIsanDetailData(array $requestData): array
    {
        $dao = new Tbf320Dao($this);
        //指定従業員の給与区分取得
        $requestData['salaryKubun'] = $dao->selectSalaryKubun($requestData['kigyoCode'], $requestData['shainCode']);
        //抽出条件企業CD取得
        if ($requestData['ownerKigyoCode'] === '0') {
            $kigyoCodeOld = $requestData['kigyoCode'];
        } else {
            //新データ
            $fcTenpoSetting['new'] = $dao->selectFcTenpoSetting($requestData['ownerKigyoCode']);
            if ($fcTenpoSetting['new'] === Tbf320Dao::FC_TENPO_SETTING_CHECK_NONE) {
                $kigyoCodeNew = $requestData['kigyoCode'];
            } else {
                $kigyoCodeNew = $requestData['ownerKigyoCode'];
            }
            try {
                //旧データ
                $fcTenpoSetting['old'] = $dao->selectFcTenpoSettingOld($requestData['ownerKigyoCode'], $requestData['getsudoDateFrom']);
                if ($fcTenpoSetting['old'] === Tbf320Dao::FC_TENPO_SETTING_CHECK_NONE) {
                    $kigyoCodeOld = $requestData['kigyoCode'];
                } else {
                    $kigyoCodeOld = $requestData['ownerKigyoCode'];
                }
            } catch (AspitNoRecordException $e) {
                $kigyoCodeOld = $kigyoCodeNew;
                $this->logger->error('Tbf320Controller->getIsanDetailData：違算詳細データ取得処理失敗', $e);
            }
        }
        $requestData['kigyoCodeOld'] = $kigyoCodeOld;
        //現データ取得
        $meisaiData['isan'] = $dao->selectIsanMeisaiData($requestData);
        if ($requestData['isanKubun'] !== Tbf320Dao::ISAN_KUBUN_BELONGING) {
            //違算区分：人件費 or 交通費 の場合
            //再計算データ取得
            $meisaiData['recalculate'] = $dao->selectRecalculateMeisaiData($requestData);
            if (!array_key_exists('recalculateEndFlag', $requestData)) {
                $requestData['recalculateEndFlag'] = '0';
            }
        }
        $meisaiData['requestData'] = $requestData;

        return $meisaiData;
    }

    /**
     * 社員データのカンマフォーマット処理。
     *
     * @param array  $shainData [M_社員]データ
     * @param string $itemName  項目名
     * @param array  $meisaiRow 変更履歴データ
     * @return array
     */
    private function getNumberFormatShainData(array $shainData, string $itemName, array $meisaiRow): array
    {
        switch ($itemName) {
            case '基本単価':
            case '単価1':
            case '単価2':
            case '単価3':
            case '単価4':
            case '日給':
            case '月給':
            case '新基本単価':
            case '新単価1':
            case '新単価2':
            case '新単価3':
            case '新単価4':
            case '新日給':
            case '新月給':
            case '交通費上限':
            case '交通費':
            case '新交通費':
            case '研修時給':
            case '研修日給':
                if ($shainData) {
                    if ($shainData['old'][$itemName] !== '') {
                        $shainData['old'][$itemName] = number_format((float)$shainData['old'][$itemName], 0);
                    }
                    if ($shainData['new'][$itemName] !== '') {
                        $shainData['new'][$itemName] = number_format((float)$shainData['new'][$itemName], 0);
                    }
                } else {
                    if ($meisaiRow[$itemName] !== '') {
                        $meisaiRow[$itemName] = number_format((float)$meisaiRow[$itemName], 0);
                    }
                }
                break;
        }
        if ($shainData) {
            //[M_社員]データ
            return $shainData;
        } else {
            //変更履歴データ
            return $meisaiRow;
        }
    }

    /**
     * 項目の差異チェック処理。
     *
     * @param array $data
     * @return array
     */
    private function checkDifferenceItem(array $data): array
    {
        $data['className'] = [];
        foreach (array_keys($data['new']) as $itemName) {
            if ($data['old'][$itemName] === $data['new'][$itemName]) {
                $tempClassName = 'record-cell-same';
            } else {
                $tempClassName = 'record-cell-different';
            }
            $data['className'][$itemName] = $tempClassName;
        }
        return $data;
    }

    /**
     * 詳細項目の差異チェック処理。
     *
     * @param array $data
     * @param array $meisaiData
     * @return array
     */
    private function checkDifferenceItemDetail(array $data, array $meisaiData): array
    {
        $className = [];
        foreach (array_keys($data['new']) as $itemName) {
            $tempClassName = 'record-cell-same';
            if ($meisaiData) {
                for ($i = 0; $i < count($meisaiData); $i++) {
                    if ($i === 0) {
                        if (h($data['old'][$itemName]) !== h($meisaiData[$i][$itemName])) {
                            $tempClassName = 'record-cell-different';
                            break;
                        }
                    } else {
                        if (h($meisaiData[$i - 1][$itemName]) !== h($meisaiData[$i][$itemName])) {
                            $tempClassName = 'record-cell-different';
                            break;
                        }
                    }
                    if ($i === count($meisaiData) - 1) {
                        if (h($data['new'][$itemName]) !== h($meisaiData[$i][$itemName])) {
                            $tempClassName = 'record-cell-different';
                        }
                    }
                }
            } else {
                if (h($data['old'][$itemName]) !== h($data['new'][$itemName])) {
                    $tempClassName = 'record-cell-different';
                }
            }
            $className[$itemName] = $tempClassName;
        }
        return $className;
    }

    /**
     * [M_単価時間設定]のデータを適用区分ごとに取得。
     *
     * @param array $data
     * @return array
     */
    private function getKintaiTimeDataEachApplyKubun(array $data): array
    {
        $kintaiTimeData['applyKubunList'] = [];
        $applyKubun = '-1';
        foreach ($data as &$row) {
            if ($row['適用対象期間区分'] === self::APPLY_TARGET_KUBUN_TARGET) {
                //適用対象期間区分：適用対象
                $tempApplyTarget = [];
                if ($row['適用対象月曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象月曜'];
                }
                if ($row['適用対象火曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象火曜'];
                }
                if ($row['適用対象水曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象水曜'];
                }
                if ($row['適用対象木曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象木曜'];
                }
                if ($row['適用対象金曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象金曜'];
                }
                if ($row['適用対象土曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象土曜'];
                }
                if ($row['適用対象日曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象日曜'];
                }
                if ($row['適用対象祝前日'] !== '') {
                    $tempApplyTarget[] = $row['適用対象祝前日'];
                }
                if ($row['適用対象祝日'] !== '') {
                    $tempApplyTarget[] = $row['適用対象祝日'];
                }
                $row['適用対象期間'] = implode('<br>', $tempApplyTarget);
            }
            if ($applyKubun !== $row['適用区分']) {
                $kintaiTimeData['data'][$row['適用区分']] = $row;
                $kintaiTimeData['applyKubunList'][] = $row['適用区分'];
                $applyKubun = $row['適用区分'];
                $tempApplyPeriod = [];
            }
            if ($row['適用対象期間区分'] === self::APPLY_TARGET_KUBUN_PERIOD) {
                //適用対象期間区分：適用期間
                $tempApplyPeriod[] = $row['適用開始日'] . (($row['適用終了日'] === '') ? '' : '～' . $row['適用終了日']);
                $kintaiTimeData['data'][$row['適用区分']]['適用対象期間'] = implode('<br>', $tempApplyPeriod);
            }
        }

        return $kintaiTimeData;
    }

    /**
     * 時間帯設定変更履歴データの適用対象期間を取得。
     *
     * @param array $data
     * @return array
     */
    private function getApplyTargetPeriod(array $data): array
    {
        foreach ($data as &$row) {
            if ($row['適用対象期間区分'] === self::APPLY_TARGET_KUBUN_TARGET) {
                //適用対象期間区分：適用対象
                $tempApplyTarget = [];
                if ($row['適用対象月曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象月曜'];
                }
                if ($row['適用対象火曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象火曜'];
                }
                if ($row['適用対象水曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象水曜'];
                }
                if ($row['適用対象木曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象木曜'];
                }
                if ($row['適用対象金曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象金曜'];
                }
                if ($row['適用対象土曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象土曜'];
                }
                if ($row['適用対象日曜'] !== '') {
                    $tempApplyTarget[] = $row['適用対象日曜'];
                }
                if ($row['適用対象祝前日'] !== '') {
                    $tempApplyTarget[] = $row['適用対象祝前日'];
                }
                if ($row['適用対象祝日'] !== '') {
                    $tempApplyTarget[] = $row['適用対象祝日'];
                }
                $row['適用対象期間'] = implode('<br>', $tempApplyTarget);
            } else {
                //適用対象期間区分：適用期間
                $row['適用対象期間'] = $row['適用開始日'] . (($row['適用終了日'] === '') ? '' : '～' . $row['適用終了日']);
            }
        }

        return $data;
    }

    /**
     * 時間帯設定変更履歴詳細の差異チェック処理。
     *
     * @param array  $before     前回のデータ
     * @param array  $after      今回のデータ
     * @param array  $className  クラス名格納配列
     * @param string $applyKubun 適用区分
     * @return array
     */
    private function checkDifferenceItemKintaiTimeDetail(array $before, array $after, array $className, string $applyKubun): array
    {
        if (!$before || !$after) {
            foreach (array_keys($className[0]) as $itemName) {
                //差異あり
                $className[$applyKubun][$itemName] = 'record-cell-different';
            }
        } else {
            foreach (array_keys($className[0]) as $itemName) {
                if ($before[$itemName] !== $after[$itemName]) {
                    //差異あり
                    $className[$applyKubun][$itemName] = 'record-cell-different';
                }
            }
        }
        return $className;
    }

    /**
     * [M_従業員別月別所定時間所定日数設定]取得処理。
     *
     * @param array $requestData
     * @return array
     * @throws \App\Common\Exception\AspitDatabaseArgumentException
     * @throws \App\Common\Exception\AspitDatabaseException
     */
    private function getShainFixedTimeSetting(array $requestData): array
    {
        $dao = new Tbf320Dao($this);
        //新データ
        $shainData['new'] = $dao->selectShainFixedTimeSetting($requestData, true, false)[0];
        if ($shainData['new']['更新日付'] < $requestData['getsudoDateFrom']) {
            $shainData['showButtonCheckLogAll'] = false;
            $shainData['old'] = $shainData['new'];
        } else {
            //旧データ
            $shainData['showButtonCheckLogAll'] = true;
            $shainData['old'] = $dao->selectShainFixedTimeSetting($requestData, false, false);
            if ($shainData['old']) {
                $shainData['old'] = $shainData['old'][0];
            } else {
                $shainData['old']['月所定時間'] = '';
                $shainData['old']['月所定日数'] = '';
            }
        }
        return $shainData;
    }

    //region 画面の仕様に合わせて実装が必要な３メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode。
     * @see BaseAspitFoodController
     */
    public function getFCMode(): string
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
    public function getTenpoKubun(): string
    {
        return TenpoKubun::ALL;
    }

    /**
     * 閉店基点日の返却。
     *
     * @return string 閉店基点日。
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }
    //endregion
}
