<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Dao\Food\WZOperationMonitorHistoryDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf080Dao;
use Cake\Core\Configure;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「勤怠締」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf080/ と対応。
 *
 * @category Controller
 * @version  Rev 18.6.22  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 岩武
 * @version  Rev 21.7.29  No.243 勤怠シフトアプリの開発 by 吉村
 * @version  Rev 22.10.5  V2A9-317 勤怠締めの改修2件 by 大隈 ,村山
 * @version  Rev 24.1.16  V2A9-1109 勤怠締画面に「違算人件費再計算」対象のデータがある旨を表示する改修（s-1364） by 森口
 * @version  Rev 24.1.23  V2A9-870 勤怠締プログラム強化（s-1270） by 森口
 */
class Tbf080Controller extends BaseAspitKintaiController
{
    /** 画面Revision。 */
    const REVISION = '24.1.16';

    //region 定数
    /** 処理区分 */
    /** 締処理 */
    const SHORI_SHIME = '0';
    /** 締解除 */
    const SHORI_SHIME_CANCEL = '1';

    /** 締データの取得ﾌﾗｸﾞ */
    /** 処理成功 */
    const GET_SHIME_DATA_SUCCESS = '0';
    /** 処理失敗(後処理継続) */
    const GET_SHIME_DATA_CONTINUE = '8';
    /** 処理失敗(処理終了) */
    const GET_SHIME_DATA_FAIL = '9';
    //endregion

    //region クラス変数
    //TODO: そもそもクラス変数を大量に書くのが誤りだがRev 21.7.29では対処しない
    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;
    /** @var string 締単位。 */
    private $shimeTani = NULL;
    /** @var string 企業CD。 */
    private $mstKigyoCode = NULL;
    /** @var string 締日。 */
    private $shimeDay = NULL;
    /** @var string 締日PA。 */
    private $shimeDayPa = NULL;
    /** @var string 月度ﾌﾗｸﾞ。 */
    private $getsudoFlg = NULL;
    /** @var string 月度ﾌﾗｸﾞPA。 */
    private $getsudoFlgPa = NULL;
    /** @var string 本日度。 */
    private $today = NULL;
    /** @var string 今月度。 */
    private $getsudo = NULL;
    /** @var string 今月度PA。 */
    private $getsudoPa = NULL;
    /** @var string 最終締年月。 */
    private $lastShimeGetsudo = NULL;
    /** @var string 最終締年月PA。 */
    private $lastShimeGetsudoPa = NULL;
    /** @var string 締日_From。 */
    private $shimeDateFrom = NULL;
    /** @var string 締日_To。 */
    private $shimeDateTo = NULL;
    /** @var string 締日PA_From。 */
    private $shimeDatePaFrom = NULL;
    /** @var string 締日PA_To。 */
    private $shimeDatePaTo = NULL;
    /** @var string 締処理可能かの判断ﾌﾗｸﾞ【社員】（0:可能、1:不可能）。 */
    private $shimeChkFlg = NULL;
    /** @var string 締処理可能かの判断ﾌﾗｸﾞ【PA】（0:可能、1:不可能）。 */
    private $shimeChkFlgPa = NULL;
    /** @var string 締データの有無ﾌﾗｸﾞ(0:締データなし、1:締データあり)。 */
    private $shimeDataFlg = NULL;
    /** @var string 締データの有無ﾌﾗｸﾞ(0:締データなし、1:締データあり)。 */
    private $shimeDataFlgPa = NULL;
    /** @var string 締データの取得ﾌﾗｸﾞ(0:処理成功、8:処理失敗(後処理継続)、9:処理失敗(処理終了))。 */
    private $getShimeDataFlg = NULL;
    /** @var string 研修者(社員)が締範囲内にいるかどうか。 */
    private $trainingExistFlg = NULL;
    /** @var string 研修者(PA)が締範囲内にいるかどうか。 */
    private $trainingExistFlgPa = NULL;
    /** @var bool 未承認(社員)が締範囲内にいるかどうか。 */
    private $existNotApproved = false;
    /** @var bool 未承認(PA)が締範囲内にいるかどうか。 */
    private $existNotApprovedPa = false;
    /** @var string 処理中ﾌﾗｸﾞ。 */
    private $shoriFlg = NULL;
    /** @var string 処理中ﾌﾗｸﾞPA。 */
    private $shoriFlgPa = NULL;
    /** @var string 結果CD。 */
    private $shoriResult = array();
    /** @var string 結果CD_PA。 */
    private $shoriResultPa = array();
    /** @var int 企業設定単位のｶｳﾝﾄ。 */
    private $kigyoSettingCount = 0;
    /** @var string 企業設定単位の企業ｺｰﾄﾞﾘｽﾄ。 */
    private $settingKigyoCodeList = NULL;
    /** @var string 明細画面のHTML。 */
    private $meisaiHtml = NULL;
    /** @var string 処理中が存在するかどうか。 */
    private $shoriExistFlg = NULL;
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

        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            //「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf080/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤怠締」画面初期表示');
        $this->logger->debug('Tbf080Controller->index：検索画面：' . var_export($this->request->getData(), TRUE));
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(2003, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $dao = new Tbf080Dao($this);
        $KintaiMasterDao = new KintaiMasterDao($this);
        $fcFlg = '0'; //FCｵｰﾅｰ企業ﾌﾗｸﾞ
        $shimeCancelEnabled = false; //勤怠締可能ﾌﾗｸﾞ
        $initializeSearchFlag = false; //初期表示時に検索するかどうか
        $requestData = $this->request->getData() + [
                'isReturnToThis' => 0, //戻る遷移かどうか
                'moveFrom'       => '', //遷移元プログラムID
                'criteriaJson'   => '', //戻る遷移用の情報
            ];

        try {
            //[M_企業]データ取得
            $this->logger->debug('Tbf080Controller->index：[M_企業]データ取得');
            $kigyoExist = $dao->selectKigyoExistCheck();
            if (!$kigyoExist) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }

            //[M_勤怠基本]データ取得
            $this->logger->debug('Tbf080Controller->index：[M_勤怠基本]データ取得');
            $kintaiBase = $dao->selectKintaiBaseInfo($this->getWorkComCode());
            if (!$kintaiBase) {
                if ($this->getFCMode() === FcMode::NORMAL) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
                    return;
                } else {
                    $this->logger->debug('Tbf080Controller->index：[M_勤怠基本]データ取得');
                    $kintaiBase = $dao->selectKintaiBaseInfoForFc($this->getFCMode(), $this->getBaseDate());
                    if (!$kintaiBase) {
                        $this->viewBuilder()->setTemplate('error');
                        $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
                        return;
                    }
                }
            }

            //店舗存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            $selectboxTenpoDao = new SelectboxTenpoDao($this);
            if (!$selectboxTenpoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }

            //[TMP_店舗別勤怠基本]データ取得
            $this->logger->debug('Tbf080Controller->index：[TMP_店舗別勤怠基本]データ取得');
            $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
            $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $this->getWorkBrcCode());
            $dateChangeTime = $kintaiMaster_tenpo->getByColName('日付切替時刻');
            $dateChangeKubun = $kintaiMaster_tenpo->getByColName('日付切替区分');
            $shimeDay = $kintaiMaster_tenpo->getByColName('締日');
            $getsudoFlg = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');

            //日付切替時刻・区分から本日度を算出
            $today = $this->getTodayDate($dateChangeTime, $dateChangeKubun);

            //各種日付の設定
            $getsudo = $this->getGetsudo($today, $shimeDay, $getsudoFlg) . '/01';
            $minYear = date_create($getsudo)->modify('-2 year')->format('Y');
            $maxYear = date_create($getsudo)->format('Y');
            $searchFormData = [
                'targetYm' => date_create($today)->modify('-1 month')->format('Y/m'),
            ];

            //[M_企業]データ取得
            $this->logger->debug('Tbf080Controller->index：[M_企業]データ取得');
            $kigyoInfo = $dao->selectKigyoInfo($this->getFCMode(), $this->getBaseDate(), '0', '0');
            if ($kigyoInfo) {
                $fcFlg = '1';
                $kigyoInfo = $kigyoInfo + array('0' => '直営');
                ksort($kigyoInfo);
            }

            //[M_企業修正]データ取得
            $this->logger->debug('Tbf080Controller->index：[M_企業修正]データ取得');
            $kintaiCheckKubunCnt = $dao->selectKintaiCheckKubun($this->getFCMode(), $this->getBaseDate());

            //[MNT_勤怠締解除可能企業]存在チェック
            $this->logger->debug('Tbf080Controller->index:[MNT_勤怠締解除可能企業]存在チェック');
            $shimeCancelEnabled = $dao->selectExistMNTShimeCancel();

            //ｼﾞｰﾛｸﾞｵﾝ時の店舗存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            $selectboxKigyoDao = new SelectboxKigyoDao($this);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbf080Controller->index：データ取得失敗', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_DB_ERROR));
            return;
        }

        if ($requestData['isReturnToThis']) {
            // 戻るボタンにより遷移してきた－＞検索条件を復元して、初期表示時に検索する
            $pageMoveTbf080Criteria = json_decode($requestData['criteriaJson'], true);
            $searchFormData = $pageMoveTbf080Criteria + $searchFormData;
            $initializeSearchFlag = true;
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tbf080', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tbf080', 'loadView03');
        $this->addJsUrlParameter('URL_INSERT_VIEW02_SHIME', 'tbf080', 'insertView02Shime');
        $this->addJsUrlParameter('URL_UPDATE_VIEW02_CHECK_CANCEL', 'tbf080', 'updateView02CheckCancel');
        $this->addJsUrlParameter('URL_LOAD_CHECK_VIEW03', 'tbf080', 'loadCheckView03');
        $this->addJsUrlParameter('URL_INSERT_VIEW03', 'tbf080', 'insertView03');
        $this->addJsUrlParameter('URL_UPDATE_CHECK_VIEW03', 'tbf080', 'updateCheckView03');
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);
        $this->addJsBoolParameter('INITIALIZE_SEARCH_FLAG', $initializeSearchFlag);
        if (array_key_exists('kigyoCode', $searchFormData)) {
            $this->addJsStringParameter('RETURN_KIGYO_CODE', $searchFormData['kigyoCode']);
        }

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'minYear', 'maxYear', 'fcFlg', 'kigyoInfo', 'kintaiCheckKubunCnt', 'shimeCancelEnabled'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf080/loadView02 で呼ばれる。
     *
     * @noinspection HtmlDeprecatedAttribute TODO: そもそもコントローラークラスにHTMLを書くのが誤りだがRev 21.7.29では対処しない
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tbf080Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'kigyoCode'  => '0',
                'shoriKubun' => '0',
                'tenpoInfo'  => '1',
                'shimeTani'  => '',
            ];
        $dao = new Tbf080Dao($this);
        $kigyoCode = '';
        $fcKigyoCode = '';
        $kigyoInfo = array();
        $idx0 = 0;
        $count = 0;
        $this->shoriExistFlg = '';
        $meisaiHtml = '';

        //締単位(0:企業、1:直営/FC、2:FCｼﾞｰ)
        $this->shimeTani = $meisaiFormData['shimeTani'];
        if (!$this->notEmpty($this->shimeTani)) {
            if ($meisaiFormData['fcmode'] === FcMode::FC_SEE) {
                $this->shimeTani = '2';
            } else {
                $this->shimeTani = '0';
            }
        }

        //FC企業CD
        switch ($this->shimeTani) {
            case '0': //企業
                $kigyoCode = '0';
                $fcKigyoCode = '0';
                break;
            case '1': //直営/FC
                $kigyoCode = '0';
                $fcKigyoCode = $meisaiFormData['kigyoCode'];
                break;
            case '2': //FCｼﾞｰ
                $kigyoCode = $meisaiFormData['kigyoCode'];
                $fcKigyoCode = '0';
                break;
        }

        try {
            if ($this->shimeTani === '2') {
                //[M_企業]データ取得
                $this->logger->debug('Tbf080Controller->loadView02：[M_企業]データ取得');
                $kigyoInfo = $dao->selectKigyoInfo($this->getFCMode(), $this->getBaseDate(), $kigyoCode, $fcKigyoCode);
                if (!$kigyoInfo) {
                    $kigyoInfo = array('0' => $this->getWorkComCode());
                }
            }

            //[M_店舗]データ取得
            $this->logger->debug('Tbf080Controller->loadView02：[M_店舗]データ取得');
            $tenpoKintaiCheck = $dao->selectTenpoKintaiCheckData($this->getFCMode(), $this->getBaseDate(), $fcKigyoCode, $this->shimeTani, $kigyoCode);

            $this->kigyoSettingCount = 0;

            $html = '<div id="view02Meisai">';
            $html .= '<div id="trainingExistMessage" style="color:red; padding-left:15px;"></div>';
            $html .= '<div id="notApprovedExistMessage" style="color:red; padding-left:15px;"></div>';
            $html .= '<div id="isanPersonalCostExistMessage" style="color:red; padding-left:15px;"></div>';
            $html .= '<table width="100%">';
            $html .= '<tr valign="middle">';
            $html .= '<td class="cell_center">';
            $html .= '<span class="font_blue">　</span>';
            $html .= '<table width="900px">';
            $meisaiHtml = $html;

            if ($meisaiFormData['fcmode'] === FcMode::FC_SEE) {
                foreach ($kigyoInfo as $key => $row) {
                    if ($idx0 === 0) {
                        $count = $idx0;
                    }
                    //勤怠ﾃﾞｰﾀ取得企業を指定
                    $this->mstKigyoCode = "$key";
                    if ($count <= count($tenpoKintaiCheck) - 1) {
                        if ($this->mstKigyoCode === $tenpoKintaiCheck[$count]['企業CD']) {
                            if ($tenpoKintaiCheck[$count]['設定対象企業CD'] !== '0') {
                                //FC店舗設定の企業（ﾛｸﾞｲﾝ企業）を勤怠ﾃﾞｰﾀ取得企業とする
                                $this->mstKigyoCode = $tenpoKintaiCheck[$count]['設定対象企業CD'];
                            }
                        }
                    }

                    //締処理可能かの判断（社員・PA）：表示企業単位の確認区分、確認状況により可否を判断
                    //【勤怠確認区分=0】確認しない設定なので無条件で締処理可能
                    //【勤怠確認区分>0】企業単位の店舗確認状況が全て確認済みであれば締処理可能（ﾁｪｯｸ入力可）
                    $this->shimeChkFlg = 0;
                    $this->shimeChkFlgPa = 0;
                    if ($meisaiFormData['shoriKubun'] === '0' && $meisaiFormData['hidKintaiCheckKubunCnt'] !== '0' && $tenpoKintaiCheck[$count]['勤怠確認区分'] !== '0' && $tenpoKintaiCheck) {
                        $idx1 = $count;
                        $settingKigyoCode = "$key";
                        //画面表示企業単位でループ
                        while ($settingKigyoCode === $tenpoKintaiCheck[$idx1]['企業CD']) {
                            $countShain = 0;
                            $countPa = 0;

                            //社員の「締確認月度 < 締対象年月」であれば締処理不可
                            if (!$this->notEmpty($tenpoKintaiCheck[$idx1]['月度']) || $tenpoKintaiCheck[$idx1]['月度'] < $meisaiFormData['targetYm']) {
                                $countShain = 1;
                            }
                            $this->shimeChkFlg = $this->shimeChkFlg + $countShain;

                            //PAの「締確認月度 < 締対象年月」であれば締処理不可
                            if (!$this->notEmpty($tenpoKintaiCheck[$idx1]['月度PA']) || $tenpoKintaiCheck[$idx1]['月度PA'] < $meisaiFormData['targetYm']) {
                                $countPa = 1;
                            }
                            $this->shimeChkFlgPa = $this->shimeChkFlgPa + $countPa;

                            //社員・PAともに未確認があればﾙｰﾌﾟを抜ける
                            if ($this->shimeChkFlg + $this->shimeChkFlgPa >= 2) {
                                break;
                            }

                            $idx1 += 1;
                            if ($idx1 > count($tenpoKintaiCheck) - 1) {
                                break;
                            }
                        }
                    }
                    if (!$this->makeMeisaiHtml($meisaiFormData, "$key", $row, $tenpoKintaiCheck, $count)) {
                        return;
                    }
                    $meisaiHtml .= $this->meisaiHtml;

                    //企業単位の企業ｺｰﾄﾞﾘｽﾄ作成
                    if ($idx0 > 0) {
                        $this->settingKigyoCodeList .= ',';
                    }
                    $this->settingKigyoCodeList .= $key;

                    //企業単位のｶｳﾝﾄ
                    $this->kigyoSettingCount += 1;

                    $idx0 += 1;
                }
            } else {
                if ($tenpoKintaiCheck) {
                    while ($count <= count($tenpoKintaiCheck) - 1) {
                        //勤怠ﾃﾞｰﾀ取得企業を指定
                        if ($tenpoKintaiCheck[$count]['設定対象企業CD'] === '0') {
                            //ﾛｸﾞｲﾝ企業
                            $this->mstKigyoCode = $this->getWorkComCode();
                        } else {
                            //FC店舗設定の企業
                            $this->mstKigyoCode = $tenpoKintaiCheck[$count]['設定対象企業CD'];
                        }

                        //締処理可能かの判断（社員・PA）：表示企業単位の確認区分、確認状況により可否を判断
                        //【勤怠確認区分=0】確認しない設定なので無条件で締処理可能
                        //【勤怠確認区分>0】企業単位の店舗確認状況が全て確認済みであれば締処理可能（ﾁｪｯｸ入力可）
                        $this->shimeChkFlg = 0;
                        $this->shimeChkFlgPa = 0;
                        if ($meisaiFormData['shoriKubun'] === '0' && $meisaiFormData['hidKintaiCheckKubunCnt'] !== '0' && $tenpoKintaiCheck[$count]['勤怠確認区分'] !== '0') {
                            $idx1 = $count;
                            $settingKigyoCode = $tenpoKintaiCheck[$idx1]['設定対象企業CD'];
                            //画面表示企業単位でループ
                            while ($settingKigyoCode === $tenpoKintaiCheck[$idx1]['設定対象企業CD']) {
                                $countShain = 0;
                                $countPa = 0;

                                //社員の「締確認月度 < 締対象年月」であれば締処理不可
                                if (!$this->notEmpty($tenpoKintaiCheck[$idx1]['月度']) || $tenpoKintaiCheck[$idx1]['月度'] < $meisaiFormData['targetYm']) {
                                    $countShain = 1;
                                }
                                $this->shimeChkFlg = $this->shimeChkFlg + $countShain;

                                //PAの「締確認月度 < 締対象年月」であれば締処理不可
                                if (!$this->notEmpty($tenpoKintaiCheck[$idx1]['月度PA']) || $tenpoKintaiCheck[$idx1]['月度PA'] < $meisaiFormData['targetYm']) {
                                    $countPa = 1;
                                }
                                $this->shimeChkFlgPa = $this->shimeChkFlgPa + $countPa;

                                //社員・PAともに締処理不可の場合ﾙｰﾌﾟを抜ける
                                if ($this->shimeChkFlg + $this->shimeChkFlgPa >= 2) {
                                    break;
                                }

                                $idx1 += 1;
                                if ($idx1 > count($tenpoKintaiCheck) - 1) {
                                    break;
                                }
                            }
                        }
                        if (!$this->makeMeisaiHtml($meisaiFormData, $this->getWorkComCode(), '', $tenpoKintaiCheck, $count)) {
                            return;
                        }
                        $meisaiHtml .= $this->meisaiHtml;

                        //企業単位の企業ｺｰﾄﾞﾘｽﾄ作成
                        if ($this->kigyoSettingCount > 0) {
                            $this->settingKigyoCodeList .= ',';
                        }
                        $this->settingKigyoCodeList .= $this->mstKigyoCode;

                        //企業単位のｶｳﾝﾄ
                        $this->kigyoSettingCount += 1;
                    }
                } else {
                    $this->mstKigyoCode = $this->getWorkComCode();
                    $this->shimeChkFlg = 0;
                    $this->shimeChkFlgPa = 0;

                    if (!$this->makeMeisaiHtml($meisaiFormData, $this->getWorkComCode(), '', $tenpoKintaiCheck, $count)) {
                        return;
                    }
                    $meisaiHtml .= $this->meisaiHtml;

                    //企業単位の企業ｺｰﾄﾞﾘｽﾄ作成
                    if ($this->kigyoSettingCount > 0) {
                        $this->settingKigyoCodeList .= ',';
                    }
                    $this->settingKigyoCodeList .= $this->getWorkComCode();

                    //企業単位のｶｳﾝﾄ
                    $this->kigyoSettingCount += 1;
                }
            }

            $html = '</table>';
            $html .= '</td>';
            $html .= '</tr>';
            $html .= '</table>';
            $html .= '<input type="hidden" name="hidCheckKubun" id="hidCheckKubun" value=""/>';
            $html .= '<input type="hidden" name="hidSelectedRow" id="hidSelectedRow" value=""/>';
            $html .= '<input type="hidden" name="hidKigyoSettingCount"  id="hidKigyoSettingCount"  value="' . $this->kigyoSettingCount . '">';
            $html .= '<input type="hidden" name="hidSettingKigyoCodeList"  id="hidSettingKigyoCodeList"  value="' . $this->settingKigyoCodeList . '">';
            $html .= '<input type="hidden" name="hidTrainingExistFlg" id="hidTrainingExistFlg" value="0"/>';
            $html .= '<input type="hidden" name="hidTrainingExistAndCheckedFlg" id="hidTrainingExistAndCheckedFlg" value="0"/>';
            $html .= '<input type="hidden" name="hidTargetYm"  id="hidTargetYm"  value="' . $meisaiFormData['targetYm'] . '">';
            $html .= '<input type="hidden" name="fcmode"  id="fcmode"  value="' . $meisaiFormData['fcmode'] . '">';
            if ($meisaiFormData['fcmode'] === FcMode::NORMAL) {
                $html .= '<input type="hidden" name="hidShimeTani"  id="hidShimeTani"  value="' . $meisaiFormData['shimeTani'] . '">';
            }
            $html .= '<input type="hidden" name="hidKigyoCode"  id="hidKigyoCode"  value="' . $meisaiFormData['kigyoCode'] . '">';
            $html .= '<input type="hidden" name="hidShoriKbn" id="hidShoriKbn" value="'. $meisaiFormData['shoriKubun'] . '"/>';
            $html .= '<input type="hidden" name="hidJugyoinMaster"  id="hidJugyoinMaster"  value="' . $meisaiFormData['jugyoinMaster'] . '">';
            $html .= '</div>';
            $meisaiHtml .= $html;

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf080Controller->loadView02：明細データ取得失敗', $e);
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'meisaiFormData', 'meisaiHtml'));
    }

    /**
     * 勤怠データ再計算レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf080/loadView03 で呼ばれる。
     */
    public function loadView03()
    {
        $this->logger->operation('勤怠データ再計算レイヤ表示');
        $this->logger->debug('Tbf080Controller->loadView03：勤怠データ再計算レイヤ表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $KintaiMasterDao = new KintaiMasterDao($this);
        $fcmode = $this->request->getData('fcmode');
        $isProcessing = $this->request->getData('isProcessing');
        $resultCode = CODE_SUCCESSFUL;
        $minYear = '';
        $maxYear = '';
        $defaultYm = '';

        try {
            //[TMP_店舗別勤怠基本]データ取得
            $this->logger->debug('Tbf080Controller->loadView03：[TMP_店舗別勤怠基本]データ取得');
            $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
            $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $this->getWorkBrcCode());
            $dateChangeTime = $kintaiMaster_tenpo->getByColName('日付切替時刻');
            $dateChangeKubun = $kintaiMaster_tenpo->getByColName('日付切替区分');
            $shimeDay = $kintaiMaster_tenpo->getByColName('締日');
            $getsudoFlg = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');

            //日付切替時刻・区分から本日度を算出
            $today = $this->getTodayDate($dateChangeTime, $dateChangeKubun);

            //各種日付の設定
            $getsudo = $this->getGetsudo($today, $shimeDay, $getsudoFlg) . '/01';
            $minYear = date_create($getsudo)->modify('-2 year')->format('Y');
            $maxYear = date_create($getsudo)->modify('+1 year')->format('Y');
            if ($isProcessing) {
                $defaultYm = $this->request->getData('shoriYm');
            } else {
                $defaultYm = date_create($today)->modify('-1 month')->format('Y/m');
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->logger->error('Tbf080Controller->loadView02：明細データ取得失敗', $e);
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'minYear', 'maxYear', 'defaultYm', 'fcmode', 'isProcessing'));
    }

    /**
     * 締(解除)処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf080/insertView02Shime で呼ばれる。
     */
    public function insertView02Shime()
    {
        $this->logger->operation('締(解除)処理');
        $this->logger->debug('Tbf080Controller->insertView02Shime：締(解除)処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'targetYm'       => $this->request->getData('hidTargetYm'),
                'createDateTime' => date_create()->format('Y/m/d H:i:s'),
            ];
        $dao = new Tbf080Dao($this);

        //締単位(0:企業、1:直営/FC、2:FCｼﾞｰ)
        $this->shimeTani = $meisaiFormData['hidShimeTani'];
        if (!$this->notEmpty($this->shimeTani)) {
            if ($meisaiFormData['fcmode'] === FcMode::FC_SEE) {
                $this->shimeTani = '2';
            } else {
                $this->shimeTani = '0';
            }
        }

        $this->kigyoSettingCount = $meisaiFormData['hidKigyoSettingCount'];

        try {
            $arrayKigyoCode = explode(',', $meisaiFormData['hidSettingKigyoCodeList']);
            $chkShain = explode(',', $meisaiFormData['chkShain']);
            $chkPa = explode(',', $meisaiFormData['chkPa']);
            //表示企業分ループ
            for ($idx = 0; $idx < $meisaiFormData['hidKigyoSettingCount']; $idx++) {
                //ﾏｽﾀ取得企業
                if ($meisaiFormData['fcmode'] === FcMode::FC_SEE) {
                    //FCｼﾞｰ機能（引継ぎ企業のFC設定区分よりﾏｽﾀ取得企業を判断）

                    //マスタ取得企業データ取得
                    $this->logger->debug('Tbf080Controller->insertView02Shime：マスタ取得企業データ取得');
                    $masterKigyoInfo = $dao->selectMasterKigyoInfo($this->getFCMode(), $this->getBaseDate(), $arrayKigyoCode[$idx], $meisaiFormData['hidKigyoCode']);

                    if ($masterKigyoInfo['FC店舗設定'] === '1') {
                        //FCｼﾞｰ企業CD
                        $masterKigyoCode = $masterKigyoInfo['設定対象企業CD'];
                    } else {
                        //FCｻﾞｰ企業CD
                        $masterKigyoCode = $masterKigyoInfo['企業CD'];
                    }
                } else {
                    //通常本部機能（引継ぎ企業CDがﾏｽﾀ取得企業）
                    $masterKigyoCode = $arrayKigyoCode[$idx];
                }

                //対象企業のﾏｽﾀﾃﾞｰﾀ取得
                $this->getShimeDataFlg = $this->getMasterData($meisaiFormData, $masterKigyoCode);

                if ($chkShain[$idx] === 'true') {
                    //社員締/解除
                    $this->updateForShime($meisaiFormData, '0', $arrayKigyoCode[$idx], (string)$idx);
                }

                if ($chkPa[$idx] === 'true') {
                    //PA締/解除
                    $this->updateForShime($meisaiFormData, '1', $arrayKigyoCode[$idx], (string)$idx);
                }
            }

            //バッチ起動
            $param = '"' . $meisaiFormData['createDateTime'] . '"' . ' ' . $this->getAspitSession()->aspitId() . ' ' . $meisaiFormData['hidShoriKbn'];
            $command = Configure::read('Aspit.path.batch.dotNet') . '\TBP080\TBP080.exe ' . $param;
            $result = $this->requestBatchCommand($command);

            //登録成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf080Controller->insertView02Shime：締(解除)処理失敗', $e);
            $result = [];
        }

        //返却形式をJSON指定
        $this->response = $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'result'));
    }

    /**
     * 確認解除処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf080/updateView02CheckCancel で呼ばれる。
     */
    public function updateView02CheckCancel()
    {
        $this->logger->operation('確認解除処理');
        $this->logger->debug('Tbf080Controller->updateView02CheckCancel：確認解除処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();
        $idx = $meisaiFormData['hidSelectedRow'];
        $kigyoCode = $meisaiFormData['hidKigyoCode_' . $idx];
        $tenpoCode = $meisaiFormData['hidTenpoCode_' . $idx];
        $getsudo = $meisaiFormData['hidGetsudo_' . $idx];
        $cancelDateTime = date_create()->format('Y/m/d H:i:s');
        $checkKubun = $meisaiFormData['hidCheckKubun'];
        $dao = new Tbf080Dao($this);

        try {
            //[B_勤怠実績確認F]を更新
            $this->logger->debug('Tbf080Controller->updateView02CheckCancel：[B_勤怠実績確認F]を更新');
            $this->transaction(function () use ($dao, $kigyoCode, $tenpoCode, $getsudo, $cancelDateTime, $checkKubun) {
                return $dao->updateKintaiResultCheck($kigyoCode, $tenpoCode, $getsudo, $cancelDateTime, $checkKubun);
            }, $dao->getConnectionNo());

            //更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf080Controller->updateView02CheckCancel：確認解除処理失敗', $e);
        }

        //返却形式をJSON指定
        $this->response = $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 勤怠データ再計算レイヤ表示前処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf080/loadCheckView03 で呼ばれる。
     */
    public function loadCheckView03()
    {
        $this->logger->operation('勤怠データ再計算レイヤ表示前処理');
        $this->logger->debug('Tbf080Controller->loadCheckView03：勤怠データ再計算レイヤ表示前処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf080Dao($this);

        try {
            //L_勤怠データ再計算から処理中データを取得
            $this->logger->debug('Tbf080Controller->loadCheckView03：L_勤怠データ再計算から処理中データを取得');
            $array = $dao->selectKintaiDataReCalculationForCheckProcessing();
            if ($array) {
                if ($array['処理ｽﾃｰﾀｽ'] < 100) {
                    //処理中の場合
                    $isProcessing = '1';
                    $shoriId = $array['処理ID'];
                    $shoriYm = $array['年月'];
                } else {
                    $isProcessing = '0';
                    $shoriId = '';
                    $shoriYm = '';
                }
            } else {
                $isProcessing = '0';
                $shoriId = '';
                $shoriYm = '';
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf080Controller->loadCheckView03：勤怠データ再計算レイヤ表示前処理失敗', $e);
            $isProcessing = '';
            $shoriId = '';
            $shoriYm = '';
        }

        //返却形式をJSON指定
        $this->response = $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'isProcessing', 'shoriId', 'shoriYm'));
    }

    /**
     * 勤怠データ再計算処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf080/insertView03 で呼ばれる。
     */
    public function insertView03()
    {
        $this->logger->operation('勤怠データ再計算処理');
        $this->logger->debug('Tbf080Controller->insertView03：勤怠データ再計算処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $reCalculationFormData = $this->request->getData();
        $dao = new Tbf080Dao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);

        try {
            $data = [
                'createDateTime' => date_create()->format('Y/m/d H:i:s'),
                'fcmode'         => $reCalculationFormData['fcmode'],
                'nengetsu'       => $reCalculationFormData['CalculationYm'],
            ];

            //再計算実行可否チェック
            $this->logger->debug('Tbf080Controller->insertView03：再計算実行可否チェック');
            $result = $dao->selectKintaiShimeDataForReCalculationCheck($this->getWorkComCode(), $reCalculationFormData['CalculationYm']);
            if (!$result) {
                $resultMessage = '指定の年月は締済みのため実行できません。';
                //結果返却
                $this->set(compact('resultMessage'));
                return;
            }
            $result = $dao->selectKintaiShimeDataForReCalculationCheck2($this->getWorkComCode());
            if (!$result) {
                $resultMessage = '締処理中のため実行できません。';
                //結果返却
                $this->set(compact('resultMessage'));
                return;
            }

            //L_勤怠データ再計算の登録
            $this->logger->debug('Tbf080Controller->insertView03：L_勤怠データ再計算の登録');
            $shoriId = $dao->insertKintaiDataReCalculation($data);

            //操作監視開始
            $opeMonitorDao->insertForBegin($data['createDateTime']);

            //バッチ起動
            $command = Configure::read('Aspit.path.batch.dotNet') . '\TBP330\TBP330.exe ' . $shoriId;
            $result = $this->requestBatchCommand($command);

            //登録成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf080Controller->insertView03：勤怠データ再計算処理失敗', $e);
            $shoriId = '';
            $result = [];
        }

        //返却形式をJSON指定
        $this->response = $this->response->withType('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'result'));
    }

    /**
     * 処理ステータス更新チェック処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf080/updateCheckView03 で呼ばれる。
     */
    public function updateCheckView03()
    {
        $this->logger->operation('処理ステータス更新チェック処理');
        $this->logger->debug('Tbf080Controller->updateCheckView03：処理ステータスチェック処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf080Dao($this);
        $opeMonitorDao = new WZOperationMonitorHistoryDao($this);
        $shoriId = $this->request->getData('shoriId');
        $exeStatusFlag = '';

        try {
            //L_勤怠データ再計算から処理ステータスを取得
            $this->logger->debug('Tbf080Controller->updateCheckView03：L_勤怠データ再計算から処理ステータスを取得');
            $shoriStatus = $dao->selectKintaiDataReCalculation($shoriId);

            //処理ｽﾃｰﾀｽが100未満の場合は再表示
            if ($shoriStatus['処理ｽﾃｰﾀｽ'] < 100) {
                $isRedisplay = true;
            } else {
                //操作監視終了
                $opeMonitorDao->updateForEnd($shoriStatus['作成日時']);
                $isRedisplay = false;
                switch ($shoriStatus['処理ｽﾃｰﾀｽ']) {
                    case 100: //正常終了
                    case 998: //対象データなし
                        $exeStatusFlag = 'success';
                        break;
                    case 999: //異常終了
                        $exeStatusFlag = 'error';
                        break;
                }
            }

            //取得成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            //取得失敗
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tbf080Controller->updateCheckView03：処理ステータス取得失敗', $e);
            $isRedisplay = false;
            $shoriStatus = [];
        }

        //View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'isRedisplay', 'shoriStatus', 'exeStatusFlag'));
    }

    /**
     * 明細画面のHTML作成処理。
     *
     * @param array  $criteria         検索条件
     * @param string $kigyoCode        企業CD
     * @param string $kigyoName        企業名
     * @param array  $tenpoKintaiCheck 店舗の勤怠確認データ
     * @param int    $idx              インデックス(リファレンス渡し)
     * @return bool true:OK、false:NG
     * @throws AspitException DBエラー発生時
     * @noinspection HtmlDeprecatedAttribute TODO: そもそもコントローラークラスにHTMLを書くのが誤りだがRev 21.7.29では対処しない
     */
    private function makeMeisaiHtml(array $criteria, string $kigyoCode, string $kigyoName, array $tenpoKintaiCheck, int &$idx): bool
    {
        //・変数初期化処理
        $dao = new Tbf080Dao($this);
        $KintaiMasterDao = new KintaiMasterDao($this);
        $html = '';
        $text = '';
        $textPa = '';
        $shainTextErr = '';
        $paTextErr = '';
        $shimeEndFlg = '0';
        $shimeEndFlgPa = '0';
        $ctrlShimeGetsudo = '0';
        $ctrlShimeGetsudoPa = '0';
        $row = 0;
        $isShainErrorText = false;
        $isPaErrorText = false;

        //締データ取得
        $shimeDataList = $this->getShimeData($criteria, $kigyoCode);
        if ($this->getShimeDataFlg === self::GET_SHIME_DATA_CONTINUE) {
            return true;
        } elseif ($this->getShimeDataFlg === self::GET_SHIME_DATA_FAIL) {
            return false;
        }

        //企業ｺｰﾄﾞ比較用変数ｾｯﾄ
        //【$colName】勤怠ﾃﾞｰﾀの企業CD(企業CD or 設定対象企業CD)
        if ($criteria['fcmode'] === FcMode::FC_SEE) {
            $displayKigyoCode = $kigyoCode;
            $colName = '企業CD';
        } else {
            //引継ぎ企業CD = ﾛｸﾞｲﾝ企業CD の場合、直営
            if ($this->mstKigyoCode === $this->getWorkComCode()) {
                $displayKigyoCode = '0';
            } else {
                $displayKigyoCode = $this->mstKigyoCode;
            }
            $colName = '設定対象企業CD';
        }

        //締対象の店舗CDを取得
        $tenpoCodeArray = array();
        foreach ($tenpoKintaiCheck as $row) {
            if ($criteria['fcmode'] === FcMode::FC_SEE) {
                if ($displayKigyoCode === $row['企業CD']) {
                    $tenpoCodeArray[] = $row['店舗CD'];
                }
            } else {
                if ($displayKigyoCode === $row['設定対象企業CD']) {
                    $tenpoCodeArray[] = $row['店舗CD'];
                }
            }
            //[TMP_店舗別勤怠基本]データ作成(締対象店舗のみ)
            $KintaiMasterDao->selectTmpKintaiMaster($kigyoCode, ['0' => $row['店舗CD']]);
        }
        $tenpoCode = implode(',', $tenpoCodeArray);

        //[B_勤怠実績F]データ取得
        $this->logger->debug('Tbf080Controller->makeMeisaiHtml：[B_勤怠実績F]データ取得');
        $reCalculation = $dao->selectKintaiResultDataForReCalculationFlg($kigyoCode, $tenpoCode, $this->shimeDateFrom, $this->shimeDateTo, $this->shimeDatePaFrom, $this->shimeDatePaTo);

        //[B_勤怠実績締F]データ取得
        $this->logger->debug('Tbf080Controller->makeMeisaiHtml：[B_勤怠実績締F]データ取得');
        $shimeExecute = $dao->selectKintaiResultShimeForCheckProcessing($kigyoCode);
        //処理中データが１つでもあれば処理中フラグを設定する
        if ($shimeExecute) {
            $this->shoriExistFlg = '1';
        }

        //[MNT_当月勤怠締日数設定]データ取得
        $shimeEnabledDays = $dao->selectMNTKintaiShimeDay();
        if ($shimeEnabledDays === '') {
            $shimeDisableBorderDate = $this->shimeDateTo;
            $shimeDisableBorderPaDate = $this->shimeDatePaTo;
        } else {
            $shimeDisableBorderDate = date_create($this->shimeDateTo)->modify("-$shimeEnabledDays day")->format(DateTimeUtility::DATE);
            $shimeDisableBorderPaDate = date_create($this->shimeDatePaTo)->modify("-$shimeEnabledDays day")->format(DateTimeUtility::DATE);
        }

        if ($criteria['shoriKubun'] === '0') {
            $shoriName = '締処理';
            if ($this->shimeDataFlg === '1') {
                //社員締ﾃﾞｰﾀがある場合
                $temp = date_create($this->lastShimeGetsudo . '/01')->modify('+1 month')->format('Y/m');
                $text = substr($temp, 0, 4) . '年' . substr($temp, 5, 2);
            }
            if ($this->shimeDataFlgPa === '1') {
                //PA締ﾃﾞｰﾀがある場合
                $temp = date_create($this->lastShimeGetsudoPa . '/01')->modify('+1 month')->format('Y/m');
                $textPa = substr($temp, 0, 4) . '年' . substr($temp, 5, 2);
            }
        } else {
            $shoriName = '締解除';
            if ($this->shimeDataFlg === '1') {
                //社員締ﾃﾞｰﾀがある場合
                if (in_array('31', (array)$this->shoriResult)) {
                    //【結果CD=31】の場合：締解除処理は成功のため月度比較調整のために使用
                    $ctrlShimeGetsudo = '1';
                }
                $temp = date_create($this->lastShimeGetsudo . '/01')->modify('+' . $ctrlShimeGetsudo . ' month')->format('Y/m');
                $text = substr($temp, 0, 4) . '年' . substr($temp, 5, 2);
            }
            if ($this->shimeDataFlgPa === '1') {
                //PA締ﾃﾞｰﾀがある場合
                if (in_array('31', (array)$this->shoriResultPa)) {
                    //【結果CD=31】の場合：締解除処理は成功のため月度比較調整のために使用
                    $ctrlShimeGetsudoPa = '1';
                }
                $temp = date_create($this->lastShimeGetsudoPa . '/01')->modify('+' . $ctrlShimeGetsudoPa . ' month')->format('Y/m');
                $textPa = substr($temp, 0, 4) . '年' . substr($temp, 5, 2);
            }
        }

        //社員ﾃﾞｰﾀ初期値(基本)
        $shainText = '「' . substr($criteria['targetYm'], 0, 4) . '年' . substr($criteria['targetYm'], 5, 2) . '月度」の' . $shoriName . 'を行います';
        $shainFontColor = '';
        $shainBackClass = 'cell_field';
        $shainDisabled = '';
        $shainChecked = 'checked';
        //社員データチェック
        if (($criteria['shoriKubun'] === '0' && $this->shoriFlg === '1' && $criteria['targetYm'] > $this->lastShimeGetsudo && $criteria['targetYm'] <= date_create($this->lastShimeGetsudo . '/01')->modify('+1 month')->format('Y/m')) ||
            ($criteria['shoriKubun'] === '1' && $this->shoriFlg === '1' && $criteria['targetYm'] === $this->lastShimeGetsudo)) {
            //データチェック中
            $shainText = 'データチェック中';
            $shainFontColor = 'font_red';
            $shainBackClass = 'cell_Shime_Exe';
            $shainDisabled = 'disabled';
            $shainChecked = 'checked';
        } elseif (($criteria['shoriKubun'] === '0' && $this->shoriFlg === '2' && $criteria['targetYm'] > $this->lastShimeGetsudo && $criteria['targetYm'] <= date_create($this->lastShimeGetsudo . '/01')->modify('+1 month')->format('Y/m')) ||
            ($criteria['shoriKubun'] === '1' && $this->shoriFlg === '2' && $criteria['targetYm'] === $this->lastShimeGetsudo)) {
            //締(解除)処理実行中
            if ($criteria['shoriKubun'] === '0') {
                $shainText = '締処理実行中';
            } else {
                $shainText = '締解除処理実行中';
            }
            $shainFontColor = 'font_red';
            $shainBackClass = 'cell_Shime_Exe';
            $shainDisabled = 'disabled';
            $shainChecked = 'checked';
        } elseif ($this->shimeDataFlg === '0') {
            //締ﾃﾞｰﾀなし
            $shainText = $shoriName . '対象がありません';
            $shainFontColor = 'font_white';
            $shainBackClass = 'cell_Shime_End';
            $shainDisabled = 'disabled';
            $shainChecked = '';
        } else {
            if ($criteria['shoriKubun'] === '0') {
                //締処理(同時に複数のエラーの場合あり)
                foreach ((array)$this->shoriResult as $row) {
                    switch ($row) {
                        case '9':
                            $shainTextErr .= $text . '月度は締済みです<br>';
                            $shainFontColor = 'font_red';
                            $isShainErrorText = true;
                            break;
                        case '10':
                            if ($criteria['fcmode'] === FcMode::NORMAL) {
                                $shainTextErr .= $text . $this->getErrorMessageMoveToOuenOrKintai($kigyoCode, 'linkToTBF050', '0', '1');
                            } else {
                                $shainTextErr .= $text . $this->getErrorMessageMoveToOuenOrKintai($kigyoCode, 'linkToTBF051', '0', '1');
                            }
                            $shainFontColor = 'font_red';
                            $isShainErrorText = true;
                            break;
                        case '20':
                            if ($criteria['fcmode'] === FcMode::NORMAL) {
                                $shainTextErr .= $text . $this->getErrorMessageMoveToOuenOrKintai($kigyoCode, 'linkToTBF010', '0', '0');
                            } else {
                                $shainTextErr .= $text . $this->getErrorMessageMoveToOuenOrKintai($kigyoCode, 'linkToTBF011', '0', '0');
                            }
                            $shainFontColor = 'font_red';
                            $isShainErrorText = true;
                            break;
                        case '40':
                            if ($criteria['fcmode'] === FcMode::NORMAL) {
                                $shainTextErr .= $text . $this->getErrorMessageMoveToOuenOrKintai($kigyoCode, 'linkToTBF050', '0', '2');
                            } else {
                                $shainTextErr .= $text . $this->getErrorMessageMoveToOuenOrKintai($kigyoCode, 'linkToTBF051', '0', '2');
                            }
                            $shainFontColor = 'font_red';
                            $isShainErrorText = true;
                            break;
                        case '50':
                            $shainTextErr .= $text . '月度の締処理で再計算対象有エラーがありました<br>';
                            $shainFontColor = 'font_red';
                            $isShainErrorText = true;
                            break;
                        case '60':
                            $shainTextErr .= '本日以降のシフト情報が登録されています <br>';
                            $shainFontColor = 'font_red';
                            $isShainErrorText = true;
                            break;
                        case '990':
                            $shainTextErr .= $text . '月度の締処理でエラーがありました<br>';
                            $shainFontColor = 'font_red';
                            $isShainErrorText = true;
                            break;
                    }
                }
                if ($isShainErrorText) {
                    $shainText = $shainTextErr . '締処理はキャンセルされました';
                }
            } else {
                //締解除
                foreach ((array)$this->shoriResult as $row) {
                    switch ($row) {
                        case '11':
                            $shainTextErr .= $text . '月度の締処理時の履歴データが存在しませんでした<br>';
                            $shainFontColor = 'font_red';
                            break;
                        case '21':
                            $shainTextErr .= $text . '月度より後に締処理された従業員がありました<br>';
                            $shainFontColor = 'font_red';
                            break;
                        case '31':
                            //【結果CD=31】の場合「対象月度=締年月度+1月度」がメッセージ表示対象となる
                            if ($criteria['targetYm'] === date_create($this->lastShimeGetsudo . '/01')->modify('+' . $ctrlShimeGetsudo . ' month')->format('Y/m')) {
                                $shainTextErr = $text . '月度解除時に従業員マスタの戻し処理を行いました<br>締時の設定に戻った従業員があります<br>';
                                $shainFontColor = 'font_white';
                                $shainBackClass = 'cell_Shime_End';
                                $shainDisabled = 'disabled';
                                $shainChecked = '';
                            }
                            break;
                        case '991':
                            $shainTextErr .= $text . '月度の締解除処理でエラーがありました<br>';
                            $shainFontColor = 'font_red';
                            break;
                    }
                }
                if ($this->notEmpty($shainTextErr)) {
                    $shainText = $shainTextErr;
                    if (!in_array('31', (array)$this->shoriResult)) {
                        //結果CD<>31の場合、以下の文言を付与する。
                        $shainText .= '締解除処理はキャンセルされました';
                    }
                }
            }

            //締処理
            if ($criteria['shoriKubun'] === '0') {
                //社員マスタ復元実行時
                $isRestorationSuccess = false;
                //「締解除時に戻す」選択時にM_勤怠締復元月度別社員履歴にデータ存在なしチェック
                $isRestorationError = false;
                if ($this->lastShimeGetsudo <= $criteria['targetYm']) {
                    if (in_array('70', (array)$this->shoriResult)) {
                        $isRestorationSuccess = true;
                    }
                    if (in_array('80', (array)$this->shoriResult)) {
                        $isRestorationError = true;
                    }
                }

                if ($isRestorationSuccess) {
                    //締処理実行時に社員マスタの復元が行われた際に表示する復元日付取得（社員）
                    $restorationDate = $dao->selectRestorationDate($kigyoCode, $criteria['targetYm'], 0, $tenpoCodeArray);
                }

                if ($this->today <= $this->shimeDateTo) {
                    //本日度の日付がその項目の締日の日付以前の場合
                    if ($shimeEnabledDays === '') {
                        //MNT_当月勤怠締日数設定に設定が無い場合
                        $shainText = '当月分以降の締めを行うことはできません';
                        $shainFontColor = 'font_red';
                        $shainDisabled = 'disabled';
                        $shainChecked = '';
                    } else {
                        //MNT_当月勤怠締日数設定に設定が有る場合
                        if ($criteria['targetYm'] > date_create($this->lastShimeGetsudo . '/01')->modify('+1 month')->format('Y/m')) {
                            //締対象月の前月度以前のデータが締められていない場合
                            $temp = date_create($this->lastShimeGetsudo . '/01')->modify('+1 month')->format('Y/m');
                            $shainText = '「' . substr($temp, 0, 4) . '年' . substr($temp, 5, 2) . '月度」を先に勤怠締を行ってください';
                            $shainFontColor = 'font_red';
                            $shainDisabled = 'disabled';
                            $shainChecked = '';

                            //本日度の月度<検索月度
                            if ($this->getsudo < $criteria['targetYm']) {
                                $shainText = '次月分以降の締めを行うことはできません';
                                $shainFontColor = 'font_red';
                                $shainDisabled = 'disabled';
                                $shainChecked = '';
                            }
                        } else {
                            //店舗状況に未確認があればﾁｪｯｸ入力不可
                            switch ($tenpoKintaiCheck[$idx]['勤怠確認区分']) {
                                case '1':
                                case '3':
                                    //従業員、店舗
                                    if ($this->shimeChkFlg > 0 || $this->shimeChkFlgPa > 0) {
                                        $shainDisabled = 'disabled';
                                        $shainChecked = '';
                                    }
                                    break;
                                default:
                                    //ﾁｪｯｸなし、社員/PA
                                    if ($this->shimeChkFlg > 0) {
                                        $shainDisabled = 'disabled';
                                        $shainChecked = '';
                                    }
                            }
                            //本日度の月度<検索月度
                            if ($this->getsudo < $criteria['targetYm']) {
                                $shainText = '次月分以降の締めを行うことはできません';
                                $shainFontColor = 'font_red';
                                $shainDisabled = 'disabled';
                                $shainChecked = '';
                            } elseif ($this->today < $shimeDisableBorderDate) {
                                //勤怠締画面表示時のシステム日付が、内部設定の日数より前の日の場合
                                $shainText = "当月度末日の $shimeEnabledDays 日前になるまで当月の締を行う事はできません";
                                $shainFontColor = 'font_red';
                                $shainDisabled = 'disabled';
                                $shainChecked = '';
                            } else {
                                //締め可能
                                if ($criteria['targetYm'] <= $this->lastShimeGetsudo) {
                                    $shimeEndFlg = '1';
                                    $shainText = '締済み';
                                    $shainFontColor = 'font_white';
                                    $shainBackClass = 'cell_Shime_End';
                                    $shainDisabled = 'disabled';
                                    $shainChecked = '';
                                    //社員マスタ復元実行時
                                    if ($isRestorationSuccess) {
                                        $shainText .= '<div class="font_red">従業員マスタは勤怠締解除時に戻りました。<br>締解除時時間： ';
                                        $shainText .= $restorationDate. '</div>';
                                    }
                                    //「締解除時に戻す」選択時にM_勤怠締復元月度別社員履歴に復元データが無い場合
                                    if ($isRestorationError) {
                                        $shainText .= '<div class="font_red">従業員マスタのバックアップが存在しない為、復元は実施されませんでした。</div>';
                                    }
                                }
                            }
                        }
                    }
                } else {
                    //本日度の日付が最終締年月の日付以前の場合
                    if ($criteria['targetYm'] <= $this->lastShimeGetsudo) {
                        $shimeEndFlg = '1';
                        $shainText = '締済み';
                        $shainFontColor = 'font_white';
                        $shainBackClass = 'cell_Shime_End';
                        $shainDisabled = 'disabled';
                        $shainChecked = '';
                        //社員マスタ復元実行時
                        if ($isRestorationSuccess) {
                            $shainText .= '<div class="font_red">従業員マスタは勤怠締解除時に戻りました。<br>締解除時時間： ';
                            $shainText .= $restorationDate .'</div>';
                        }
                        //「締解除時に戻す」選択時にM_勤怠締復元月度別社員履歴に復元データが無い場合
                        if ($isRestorationError) {
                            $shainText .= '<div class="font_red">従業員マスタのバックアップが存在しない為、復元は実施されませんでした。</div>';
                        }
                    } else {
                        if ($criteria['targetYm'] > date_create($this->lastShimeGetsudo . '/01')->modify('+1 month')->format('Y/m')) {
                            //締対象月の前月度以前のデータが締められていない場合
                            $temp = date_create($this->lastShimeGetsudo . '/01')->modify('+1 month')->format('Y/m');
                            $shainText = '「' . substr($temp, 0, 4) . '年' . substr($temp, 5, 2) . '月度」を先に勤怠締を行ってください';
                            $shainFontColor = 'font_red';
                            $shainDisabled = 'disabled';
                            $shainChecked = '';
                        } else {
                            //店舗状況に未確認があればﾁｪｯｸ入力不可
                            switch ($tenpoKintaiCheck[$idx]['勤怠確認区分']) {
                                case '1':
                                case '3':
                                    //従業員、店舗
                                    if ($this->shimeChkFlg > 0 || $this->shimeChkFlgPa > 0) {
                                        $shainDisabled = 'disabled';
                                        $shainChecked = '';
                                    }
                                    break;
                                default:
                                    //ﾁｪｯｸなし、社員/PA
                                    if ($this->shimeChkFlg > 0) {
                                        $shainDisabled = 'disabled';
                                        $shainChecked = '';
                                    }
                            }
                        }
                    }
                }
            } else {
                //締解除
                if ((!in_array('11', (array)$this->shoriResult) && !in_array('21', (array)$this->shoriResult) &&
                        !in_array('31', (array)$this->shoriResult) && !in_array('991', (array)$this->shoriResult)) ||
                    $criteria['targetYm'] !== date_create($this->lastShimeGetsudo . '/01')->modify('+' . $ctrlShimeGetsudo . ' month')->format('Y/m')) {
                    if ($criteria['targetYm'] < $this->lastShimeGetsudo) {
                        //締対象月分の翌月以降のデータが締められている場合
                        $shainText = '「' . substr($this->lastShimeGetsudo, 0, 4) . '年' . substr($this->lastShimeGetsudo, 5, 2) . '月度」を先に勤怠解除を行ってください';
                        $shainFontColor = 'font_red';
                        $shainBackClass = 'cell_field';
                        $shainDisabled = 'disabled';
                        $shainChecked = '';
                    } elseif ($criteria['targetYm'] > $this->lastShimeGetsudo) {
                        $shainText = '未締';
                        $shainFontColor = 'font_white';
                        $shainBackClass = 'cell_Shime_End';
                        $shainDisabled = 'disabled';
                        $shainChecked = '';
                    }
                }
            }
        }

        //PAﾃﾞｰﾀ初期値(基本)
        $paText = '「' . substr($criteria['targetYm'], 0, 4) . '年' . substr($criteria['targetYm'], 5, 2) . '月度」の' . $shoriName . 'を行います';
        $paFontColor = '';
        $paBackClass = 'cell_field';
        $paDisabled = '';
        $paChecked = 'checked';
        //PAデータチェック
        if (($criteria['shoriKubun'] === '0' && $this->shoriFlgPa === '1' && $criteria['targetYm'] > $this->lastShimeGetsudoPa && $criteria['targetYm'] <= date_create($this->lastShimeGetsudoPa . '/01')->modify('+1 month')->format('Y/m')) ||
            ($criteria['shoriKubun'] === '1' && $this->shoriFlgPa === '1' && $criteria['targetYm'] === $this->lastShimeGetsudoPa)) {
            //データチェック中
            $paText = 'データチェック中';
            $paFontColor = 'font_red';
            $paBackClass = 'cell_Shime_Exe';
            $paDisabled = 'disabled';
            $paChecked = 'checked';
        } elseif (($criteria['shoriKubun'] === '0' && $this->shoriFlgPa === '2' && $criteria['targetYm'] > $this->lastShimeGetsudoPa && $criteria['targetYm'] <= date_create($this->lastShimeGetsudoPa . '/01')->modify('+1 month')->format('Y/m')) ||
            ($criteria['shoriKubun'] === '1' && $this->shoriFlgPa === '2' && $criteria['targetYm'] === $this->lastShimeGetsudoPa)) {
            //締(解除)処理実行中
            if ($criteria['shoriKubun'] === '0') {
                $paText = '締処理実行中';
            } else {
                $paText = '締解除処理実行中';
            }
            $paFontColor = 'font_red';
            $paBackClass = 'cell_Shime_Exe';
            $paDisabled = 'disabled';
            $paChecked = 'checked';
        } elseif ($this->shimeDataFlgPa === '0') {
            //締ﾃﾞｰﾀなし
            $paText = $shoriName . '対象がありません';
            $paFontColor = 'font_white';
            $paBackClass = 'cell_Shime_End';
            $paDisabled = 'disabled';
            $paChecked = '';
        } else {
            if ($criteria['shoriKubun'] === '0') {
                //締処理(同時に複数のエラーの場合あり)
                foreach ((array)$this->shoriResultPa as $row) {
                    switch ($row) {
                        case '9':
                            $paTextErr .= $textPa . '月度は締済みです<br>';
                            $paFontColor = 'font_red';
                            $isPaErrorText = true;
                            break;
                        case '10':
                            if ($criteria['fcmode'] === FcMode::NORMAL) {
                                $paTextErr .= $textPa . $this->getErrorMessageMoveToOuenOrKintai($kigyoCode, 'linkToTBF050', '1', '1');
                            } else {
                                $paTextErr .= $textPa . $this->getErrorMessageMoveToOuenOrKintai($kigyoCode, 'linkToTBF051', '1', '1');
                            }
                            $paFontColor = 'font_red';
                            $isPaErrorText = true;
                            break;
                        case '20':
                            if ($criteria['fcmode'] === FcMode::NORMAL) {
                                $paTextErr .= $textPa . $this->getErrorMessageMoveToOuenOrKintai($kigyoCode, 'linkToTBF010', '1', '0');
                            } else {
                                $paTextErr .= $textPa . $this->getErrorMessageMoveToOuenOrKintai($kigyoCode, 'linkToTBF011', '1', '0');
                            }
                            $paFontColor = 'font_red';
                            $isPaErrorText = true;
                            break;
                        case '40':
                            if ($criteria['fcmode'] === FcMode::NORMAL) {
                                $paTextErr .= $textPa . $this->getErrorMessageMoveToOuenOrKintai($kigyoCode, 'linkToTBF050', '1', '2');
                            } else {
                                $paTextErr .= $textPa . $this->getErrorMessageMoveToOuenOrKintai($kigyoCode, 'linkToTBF051', '1', '2');
                            }
                            $paFontColor = 'font_red';
                            $isPaErrorText = true;
                            break;
                        case '50':
                            $paTextErr .= $textPa . '月度の締処理で再計算対象有エラーがありました<br>';
                            $paFontColor = 'font_red';
                            $isPaErrorText = true;
                            break;
                        case '60':
                            $paTextErr .= '本日以降のシフト情報が登録されています <br>';
                            $paFontColor = 'font_red';
                            $isPaErrorText = true;
                            break;
                        case '990':
                            $paTextErr .= $textPa . '月度の締処理でエラーがありました<br>';
                            $paFontColor = 'font_red';
                            $isPaErrorText = true;
                            break;
                    }
                }
                if ($isPaErrorText) {
                    $paText = $paTextErr . '締処理はキャンセルされました';
                }
            } else {
                //締解除
                foreach ((array)$this->shoriResultPa as $row) {
                    switch ($row) {
                        case '11':
                            $paTextErr .= $textPa . '月度の締処理時の履歴データが存在しませんでした<br>';
                            $paFontColor = 'font_red';
                            break;
                        case '21':
                            $paTextErr .= $textPa . '月度より後に締処理された従業員がありました<br>';
                            $paFontColor = 'font_red';
                            break;
                        case '31':
                            //【結果CD=31】の場合「対象月度=締年月度+1月度」がメッセージ表示対象となる
                            if ($criteria['targetYm'] === date_create($this->lastShimeGetsudoPa . '/01')->modify('+' . $ctrlShimeGetsudoPa . ' month')->format('Y/m')) {
                                $paTextErr = $textPa . '月度解除時に従業員マスタの戻し処理を行いました<br>締時の設定に戻った従業員があります<br>';
                                $paFontColor = 'font_white';
                                $paBackClass = 'cell_Shime_End';
                                $paDisabled = 'disabled';
                                $paChecked = '';
                            }
                            break;
                        case '991':
                            $paTextErr .= $textPa . '月度の締解除処理でエラーがありました<br>';
                            $paFontColor = 'font_red';
                            break;
                    }
                }
                if ($this->notEmpty($paTextErr)) {
                    $paText = $paTextErr;
                    if (!in_array('31', (array)$this->shoriResultPa)) {
                        //結果CD<>31の場合、以下の文言を付与する。
                        $paText .= '締解除処理はキャンセルされました';
                    }
                }
            }
            //締処理
            if ($criteria['shoriKubun'] === '0') {
                //社員マスタ復元実行時
                $isRestorationSuccessPa = false;
                //「締解除時に戻す」選択時にM_勤怠締復元月度別社員履歴にデータ存在なしチェック
                $isRestorationErrorPa = false;
                if ($this->lastShimeGetsudoPa <= $criteria['targetYm']) {
                    if (in_array('70', (array)$this->shoriResultPa)) {
                        $isRestorationSuccessPa = true;
                    }
                    if (in_array('80', (array)$this->shoriResultPa)) {
                        $isRestorationErrorPa = true;
                    }
                }

                if ($isRestorationSuccessPa) {
                    //締処理実行時に社員マスタの復元が行われた際に表示する復元日付取得（PA）
                    $restorationDatePa = $dao->selectRestorationDate($kigyoCode, $criteria['targetYm'], 1, $tenpoCodeArray);
                }

                //本日度の日付がそのPAの項目の締日以前の場合
                if ($this->today <= $this->shimeDatePaTo) {
                    //MNT_当月勤怠締日数設定に設定が無い場合
                    if ($shimeEnabledDays === '') {
                        //締対象が当月分以降の場合
                        $paText = '当月分以降の締めを行うことはできません';
                        $paFontColor = 'font_red';
                        $paDisabled = 'disabled';
                        $paChecked = '';
                    } else {
                        //MNT_当月勤怠締日数設定に設定が有る場合
                        if ($criteria['targetYm'] > date_create($this->lastShimeGetsudoPa . '/01')->modify('+1 month')->format('Y/m')) {
                            //締対象月の前月度以前のデータが締められていない場合
                            $temp = date_create($this->lastShimeGetsudoPa . '/01')->modify('+1 month')->format('Y/m');
                            $paText = '「' . substr($temp, 0, 4) . '年' . substr($temp, 5, 2) . '月度」を先に勤怠締を行ってください';
                            $paFontColor = 'font_red';
                            $paDisabled = 'disabled';
                            $paChecked = '';

                            //本日度の月度<検索月度
                            if ($this->getsudoPa < $criteria['targetYm']) {
                                $paText = '次月分以降の締めを行うことはできません';
                                $paFontColor = 'font_red';
                                $paDisabled = 'disabled';
                                $paChecked = '';
                            }
                        } else {
                            //店舗状況に未確認があればﾁｪｯｸ入力不可
                            switch ($tenpoKintaiCheck[$idx]['勤怠確認区分']) {
                                case '1':
                                case '3':
                                    //従業員、店舗
                                    if ($this->shimeChkFlg > 0 || $this->shimeChkFlgPa > 0) {
                                        $paDisabled = 'disabled';
                                        $paChecked = '';
                                    }
                                    break;
                                default:
                                    //ﾁｪｯｸなし、社員/PA
                                    if ($this->shimeChkFlgPa > 0) {
                                        $paDisabled = 'disabled';
                                        $paChecked = '';
                                    }
                            }
                            //本日度の月度<検索月度
                            if ($this->getsudoPa < $criteria['targetYm']) {
                                $paText = '次月分以降の締めを行うことはできません';
                                $paFontColor = 'font_red';
                                $paDisabled = 'disabled';
                                $paChecked = '';
                            } elseif ($this->today < $shimeDisableBorderPaDate) {
                                //勤怠締画面表示時のシステム日付が、内部設定の日数より前の日の場合
                                $paText = "当月度末日の $shimeEnabledDays 日前になるまで当月の締を行う事はできません";
                                $paFontColor = 'font_red';
                                $paDisabled = 'disabled';
                                $paChecked = '';
                            } else {
                                //締め可能
                                if ($criteria['targetYm'] <= $this->lastShimeGetsudoPa) {
                                    $shimeEndFlgPa = '1';
                                    $paText = '締済み';
                                    $paFontColor = 'font_white';
                                    $paBackClass = 'cell_Shime_End';
                                    $paDisabled = 'disabled';
                                    $paChecked = '';
                                    if ($isRestorationSuccessPa) {
                                        $paText .= '<div class="font_red">従業員マスタは勤怠締解除時に戻りました。<br>締解除時時間： ';
                                        $paText .= $restorationDatePa .'</div>';
                                    }
                                    //「締解除時に戻す」選択時にM_勤怠締復元月度別社員履歴に復元データが無い場合
                                    if ($isRestorationErrorPa) {
                                        $paText .= '<div class="font_red">従業員マスタのバックアップが存在しない為、復元は実施されませんでした。</div>';
                                    }
                                }
                            }
                        }
                    }
                } else {
                    //本日度の日付<=最終締年月PAの日付 の場合
                    if ($criteria['targetYm'] <= $this->lastShimeGetsudoPa) {
                        $shimeEndFlgPa = '1';
                        $paText = '締済み';
                        $paFontColor = 'font_white';
                        $paBackClass = 'cell_Shime_End';
                        $paDisabled = 'disabled';
                        $paChecked = '';

                        //社員マスタ復元実行時
                        if ($isRestorationSuccessPa) {
                            $paText .= '<div class="font_red">従業員マスタは勤怠締解除時に戻りました。<br>締解除時時間： ';
                            $paText .= $restorationDatePa .'</div>';
                        }
                        //「締解除時に戻す」選択時にM_勤怠締復元月度別社員履歴に復元データが無い場合
                        if ($isRestorationErrorPa) {
                            $paText .= '<div class="font_red">従業員マスタのバックアップが存在しない為、復元は実施されませんでした。</div>';
                        }

                    } else {
                        if ($criteria['targetYm'] > date_create($this->lastShimeGetsudoPa . '/01')->modify('+1 month')->format('Y/m')) {
                            //締対象月の前月度以前のデータが締められていない場合
                            $temp = date_create($this->lastShimeGetsudoPa . '/01')->modify('+1 month')->format('Y/m');
                            $paText = '「' . substr($temp, 0, 4) . '年' . substr($temp, 5, 2) . '月度」を先に勤怠締を行ってください';
                            $paFontColor = 'font_red';
                            $paDisabled = 'disabled';
                            $paChecked = '';
                        } else {
                            //店舗状況に未確認があればﾁｪｯｸ入力不可
                            switch ($tenpoKintaiCheck[$idx]['勤怠確認区分']) {
                                case '1':
                                case '3':
                                    //従業員、店舗
                                    if ($this->shimeChkFlg > 0 || $this->shimeChkFlgPa > 0) {
                                        $paDisabled = 'disabled';
                                        $paChecked = '';
                                    }
                                    break;
                                default:
                                    //ﾁｪｯｸなし、社員/PA
                                    if ($this->shimeChkFlgPa > 0) {
                                        $paDisabled = 'disabled';
                                        $paChecked = '';
                                    }
                            }
                        }
                    }
                }
            } else {
                //締解除
                if ((!in_array('11', (array)$this->shoriResultPa) && !in_array('21', (array)$this->shoriResultPa) &&
                        !in_array('31', (array)$this->shoriResultPa) && !in_array('991', (array)$this->shoriResultPa)) ||
                    $criteria['targetYm'] !== date_create($this->lastShimeGetsudoPa . '/01')->modify('+' . $ctrlShimeGetsudoPa . ' month')->format('Y/m')) {
                    if ($criteria['targetYm'] < $this->lastShimeGetsudoPa) {
                        //締対象月分の翌月以降のデータが締められている場合
                        $paText = '「' . substr($this->lastShimeGetsudoPa, 0, 4) . '年' . substr($this->lastShimeGetsudoPa, 5, 2) . '月度」を先に勤怠解除を行ってください';
                        $paFontColor = 'font_red';
                        $paBackClass = 'cell_field';
                        $paDisabled = 'disabled';
                        $paChecked = '';
                    } elseif ($criteria['targetYm'] > $this->lastShimeGetsudoPa) {
                        $paText = '未締';
                        $paFontColor = 'font_white';
                        $paBackClass = 'cell_Shime_End';
                        $paDisabled = 'disabled';
                        $paChecked = '';
                    }
                }
            }
        }

        /** @noinspection PhpSwitchWithCommonPartsInspection TODO: そもそもコントローラークラスにHTMLを書くのが誤りだがRev 21.7.29では対処しない */
        switch ($this->shimeTani) {
            case '1':
                $html .= '<tr>';
                $html .= '<td nowrap width="110px" style="height:30px;" class="cell_header cell_left base-color">企業(E)</td>';
                $html .= '<td nowrap width="*" class="cell_field cell_left" colspan="3">';
                $html .= $criteria['hidKigyoName'];
                $html .= '</td>';
                $html .= '</tr>';
                break;
            case '2':
                $html .= '<tr>';
                $html .= '<td nowrap width="110px" style="height:30px;" class="cell_header cell_left base-color">企業(R)</td>';
                $html .= '<td nowrap width="*" class="cell_field cell_left" colspan="3">';
                $html .= $kigyoName;
                $html .= '</td>';
                $html .= '</tr>';
                break;
        }

        $html .= '<tr>';
        $html .= '<td nowrap width="110px" style="height:60px;" class="cell_header cell_left base-color">社員</td>';
        $html .= '<td nowrap width="120px" class="cell_field cell_left">';
        $html .= date_create($this->shimeDateFrom)->format('Y年m月d日');
        $html .= '～<br>';
        $html .= date_create($this->shimeDateTo)->format('Y年m月d日');
        $html .= '</td>';

        //締実行時のアラート用の当月度チェック
        $shimeDayEnabled = '0';
        if ($this->shimeDateFrom <= $this->today && $this->today <= $this->shimeDateTo) {
            $shimeDayEnabled = '1';
        }

        //締前月度
        $shimeZenGetsudo = date_create($this->lastShimeGetsudo . '/01')->modify('+1 month')->format('Y/m');

        $html .= '<input type="hidden" name="hidShimeDateFrom_' . $this->kigyoSettingCount . '" id="hidShimeDateFrom_' . $this->kigyoSettingCount . '" value="' . $this->shimeDateFrom . '">';
        $html .= '<input type="hidden" name="hidShimeDateTo_' . $this->kigyoSettingCount . '" id="hidShimeDateTo_' . $this->kigyoSettingCount . '" value="' . $this->shimeDateTo . '">';
        $html .= '<input type="hidden" name="hidShimeDayEnabled_' . $this->kigyoSettingCount . '" id="hidShimeDayEnabled_' . $this->kigyoSettingCount . '" value="' . $shimeDayEnabled . '">';
        $html .= '<td nowrap width="530px" class="' . $shainBackClass . ' cell_left ' . $shainFontColor . '">';
        if (($this->shoriFlg === '1' || $this->shoriFlg === '2') &&
            (($criteria['shoriKubun'] === '0' && $criteria['targetYm'] > $this->lastShimeGetsudo && $criteria['targetYm'] <= date_create($this->lastShimeGetsudo . '/01')->modify('+1 month')->format('Y/m')) ||
                ($criteria['shoriKubun'] === '1' && $criteria['targetYm'] === $this->lastShimeGetsudo))) {
            $html .= '<div class="area">';
            $html .= '<div class="marquee">';
        }
        if ($reCalculation['再計算対象ﾌﾗｸﾞ_社員'] === '1' && $criteria['shoriKubun'] === '0' && $this->shoriFlg !== '1' && $this->shoriFlg !== '2') {
            if (in_array('50', (array)$this->shoriResult)) {
                //結果CDが50(締処理で再計算対象有エラー)の場合はそちらを優先
                $html .= $shainText;
            } else {
                if ($this->today <= $this->shimeDateTo) {
                    //締対象が当月分以降の場合
                    if ($shimeEnabledDays === '') {
                        //[MNT_当月勤怠締日数設定]に設定が無い場合
                        $html .= '<div class="font_red">当月分以降の締めを行うことはできません</div>';
                    } elseif ($this->getsudo < $criteria['targetYm']) {
                        //以下3項目は[MNT_当月勤怠締日数設定]に設定がある場合
                        $html .= '<div class="font_red">次月分以降の締めを行うことはできません</div>';
                    } elseif ($this->today < $shimeDisableBorderDate) {
                        //勤怠締画面表示時のシステム日付が、内部設定の日数より前の日の場合
                        $html .= '<div class="font_red">当月度末日の ' . $shimeEnabledDays . ' 日前になるまで当月の締を行う事はできません</div>';
                    } else {
                        $html .= '<div class="font_black">「' . substr($criteria['targetYm'], 0, 4) . '年' . substr($criteria['targetYm'], 5, 2) . '月度」の' . $shoriName . 'を行います</div>';
                    }
                } elseif ($criteria['targetYm'] > $shimeZenGetsudo) {
                    //締対象月の前月度以前のデータが締められていない場合
                    $html .= '<div class="font_red">「' . date_create($shimeZenGetsudo . '/01')->format('Y年m月度') . '」を先に勤怠締を行ってください</div>';
                } else {
                    $html .= '<div class="font_black">「' . substr($criteria['targetYm'], 0, 4) . '年' . substr($criteria['targetYm'], 5, 2) . '月度」の' . $shoriName . 'を行います</div>';
                }
            }
            $html .= '<div class="font_red line-space">再計算が必要なデータがあります<br>締処理を実行する前に、勤怠データ再計算ボタンより再計算を行ってください</div>';
            $shainDisabled = 'disabled';
            $shainChecked = '';
        } else {
            $html .= $shainText;
        }
        if (($this->shoriFlg === '1' || $this->shoriFlg === '2') &&
            (($criteria['shoriKubun'] === '0' && $criteria['targetYm'] > $this->lastShimeGetsudo && $criteria['targetYm'] <= date_create($this->lastShimeGetsudo . '/01')->modify('+1 month')->format('Y/m')) ||
                ($criteria['shoriKubun'] === '1' && $criteria['targetYm'] === $this->lastShimeGetsudo))) {
            $html .= '</div>';
            $html .= '</div>';
        }
        $html .= '</td>';
        $html .= '<td nowrap width="40px" class="cell_field cell_center">';
        if ($this->shoriExistFlg === '1') {
            //処理中が１つでもある場合、処理中以外のチェックボックスは全て非活性にする
            if (($this->shoriFlg === '1' || $this->shoriFlg === '2') &&
                (($criteria['shoriKubun'] === '0' && $criteria['targetYm'] > $this->lastShimeGetsudo && $criteria['targetYm'] <= date_create($this->lastShimeGetsudo . '/01')->modify('+1 month')->format('Y/m')) ||
                    ($criteria['shoriKubun'] === '1' && $criteria['targetYm'] === $this->lastShimeGetsudo))) {
                $html .= '<input type="checkbox" id="chkShain_' . $this->kigyoSettingCount . '" name="chkShain_' . $this->kigyoSettingCount . '" class="chkShain" value="1" ' . $shainDisabled . ' onclick="asSetShimeDis(' . $criteria['shoriKubun'] . ');" ' . $shainChecked . '>';
            } else {
                $html .= '<input type="checkbox" id="chkShain_' . $this->kigyoSettingCount . '" name="chkShain_' . $this->kigyoSettingCount . '" class="chkShain" value="1" disabled onclick="asSetShimeDis(' . $criteria['shoriKubun'] . ');">';
            }
        } else {
            $html .= '<input type="checkbox" id="chkShain_' . $this->kigyoSettingCount . '" name="chkShain_' . $this->kigyoSettingCount . '" class="chkShain" value="1" ' . $shainDisabled . ' onclick="asSetShimeDis(' . $criteria['shoriKubun'] . ');" ' . $shainChecked . '>';
        }
        if (($criteria['shoriKubun'] === '0' && $criteria['targetYm'] > $this->lastShimeGetsudo && $criteria['targetYm'] <= date_create($this->lastShimeGetsudo . '/01')->modify('+1 month')->format('Y/m')) ||
            ($criteria['shoriKubun'] === '1' && $criteria['targetYm'] === $this->lastShimeGetsudo)) {
            $shoriFlg = $this->shoriFlg;
        } else {
            $shoriFlg = '0';
        }
        $html .= '<input type="hidden" name="hidShoriFlg_' . $this->kigyoSettingCount . '" id="hidShoriFlg_' . $this->kigyoSettingCount . '" value="' . $shoriFlg . '">';
        $html .= '</td>';
        if ($shainDisabled !== 'disabled') {
            $html .= '<input type="hidden" id="hidTrainingExistMeisaiFlgShain_' . $this->kigyoSettingCount . '" value="' . $this->trainingExistFlg . '">';
            $html .= '<input type="hidden" id="hidNotApprovedExistMeisaiFlgShain_' . $this->kigyoSettingCount . '" value="' . ($this->existNotApproved ? 1 : 0) . '">';
            $html .= '<input type="hidden" id="hidIsanPersonalCostExistMeisaiFlgShain_' . $this->kigyoSettingCount . '" value="' . ($shimeDataList['existIsanPersonalCost'] ? 1 : 0) . '">';
        }
        $html .= '</tr>';
        $html .= '<tr>';
        $html .= '<td nowrap width="110px" style="height:60px;" class="cell_header cell_left base-color">パート・アルバイト</td>';
        $html .= '<td nowrap width="120px" class="cell_field cell_left">';
        $html .= date_create($this->shimeDatePaFrom)->format('Y年m月d日');
        $html .= '～<br>';
        $html .= date_create($this->shimeDatePaTo)->format('Y年m月d日');
        $html .= '</td>';

        //締実行時のアラート用の当月度チェック
        $shimeDayEnabledPa = '0';
        if ($this->shimeDatePaFrom <= $this->today && $this->today <= $this->shimeDatePaTo) {
            $shimeDayEnabledPa = '1';
        }

        //締前月度PA
        $shimeZenGetsudoPa = date_create($this->lastShimeGetsudoPa . '/01')->modify('+1 month')->format('Y/m');

        $html .= '<input type="hidden" name="hidShimeDatePaFrom_' . $this->kigyoSettingCount . '" id="hidShimeDatePaFrom_' . $this->kigyoSettingCount . '" value="' . $this->shimeDatePaFrom . '">';
        $html .= '<input type="hidden" name="hidShimeDatePaTo_' . $this->kigyoSettingCount . '" id="hidShimeDatePaTo_' . $this->kigyoSettingCount . '" value="' . $this->shimeDatePaTo . '">';
        $html .= '<input type="hidden" name="hidShimeDayEnabledPa_' . $this->kigyoSettingCount . '" id="hidShimeDayEnabledPa_' . $this->kigyoSettingCount . '" value="' . $shimeDayEnabledPa . '">';
        $html .= '<td nowrap width="530px" class="' . $paBackClass . ' cell_left ' . $paFontColor . '">';
        if (($this->shoriFlgPa === '1' || $this->shoriFlgPa === '2') &&
            (($criteria['shoriKubun'] === '0' && $criteria['targetYm'] > $this->lastShimeGetsudoPa && $criteria['targetYm'] <= date_create($this->lastShimeGetsudoPa . '/01')->modify('+1 month')->format('Y/m')) ||
                ($criteria['shoriKubun'] === '1' && $criteria['targetYm'] === $this->lastShimeGetsudoPa))) {
            $html .= '<div class="area">';
            $html .= '<div class="marquee">';
        }
        if ($reCalculation['再計算対象ﾌﾗｸﾞ_PA'] === '1' && $criteria['shoriKubun'] === '0' && $this->shoriFlgPa !== '1' && $this->shoriFlgPa !== '2') {
            if (in_array('50', (array)$this->shoriResultPa)) {
                //結果CDが50(締処理で再計算対象有エラー)の場合はそちらを優先
                $html .= $paText;
            } else {
                if ($this->today <= $this->shimeDatePaTo) {
                    //締対象が当月分以降の場合
                    if ($shimeEnabledDays === '') {
                        //[MNT_当月勤怠締日数設定]に設定が無い場合
                        $html .= '<div class="font_red">当月分以降の締めを行うことはできません</div>';
                    } elseif ($this->getsudoPa < $criteria['targetYm']) {
                        //以下3項目は[MNT_当月勤怠締日数設定]に設定がある場合
                        $html .= '<div class="font_red">次月分以降の締めを行うことはできません</div>';
                    } elseif ($this->today < $shimeDisableBorderPaDate) {
                        //勤怠締画面表示時のシステム日付が、内部設定の日数より前の日の場合
                        $html .= '<div class="font_red">当月度末日の ' . $shimeEnabledDays . ' 日前になるまで当月の締を行う事はできません</div>';
                    } else {
                        $html .= '<div class="font_black">「' . substr($criteria['targetYm'], 0, 4) . '年' . substr($criteria['targetYm'], 5, 2) . '月度」の' . $shoriName . 'を行います</div>';
                    }
                } elseif ($criteria['targetYm'] > $shimeZenGetsudoPa) {
                    //締対象月の前月度以前のデータが締められていない場合
                    $html .= '<div class="font_red">「' . date_create($shimeZenGetsudoPa . '/01')->format('Y年m月度') . '」を先に勤怠締を行ってください</div>';
                } else {
                    $html .= '<div class="font_black">「' . substr($criteria['targetYm'], 0, 4) . '年' . substr($criteria['targetYm'], 5, 2) . '月度」の' . $shoriName . 'を行います</div>';
                }
            }
            $html .= '<div class="font_red line-space">再計算が必要なデータがあります<br>締処理を実行する前に、勤怠データ再計算ボタンより再計算を行ってください</div>';
            $paDisabled = 'disabled';
            $paChecked = '';
        } else {
            $html .= $paText;
        }

        if (($this->shoriFlgPa === '1' || $this->shoriFlgPa === '2') &&
            (($criteria['shoriKubun'] === '0' && $criteria['targetYm'] > $this->lastShimeGetsudoPa && $criteria['targetYm'] <= date_create($this->lastShimeGetsudoPa . '/01')->modify('+1 month')->format('Y/m')) ||
                ($criteria['shoriKubun'] === '1' && $criteria['targetYm'] === $this->lastShimeGetsudoPa))) {
            $html .= '</div>';
            $html .= '</div>';
        }
        $html .= '</td>';
        $html .= '<td nowrap width="40px" class="cell_field cell_center">';
        if ($this->shoriExistFlg === '1') {
            //処理中が１つでもある場合、処理中以外のチェックボックスは全て非活性にする
            if (($this->shoriFlgPa === '1' || $this->shoriFlgPa === '2') &&
                (($criteria['shoriKubun'] === '0' && $criteria['targetYm'] > $this->lastShimeGetsudoPa && $criteria['targetYm'] <= date_create($this->lastShimeGetsudoPa . '/01')->modify('+1 month')->format('Y/m')) ||
                    ($criteria['shoriKubun'] === '1' && $criteria['targetYm'] === $this->lastShimeGetsudoPa))) {
                $html .= '<input type="checkbox" id="chkPa_' . $this->kigyoSettingCount . '" id="chkPa_' . $this->kigyoSettingCount . '" class="chkPa" value="1" ' . $paDisabled . ' onclick="asSetShimeDis(' . $criteria['shoriKubun'] . ');" ' . $paChecked . '>';
            } else {
                $html .= '<input type="checkbox" id="chkPa_' . $this->kigyoSettingCount . '" id="chkPa_' . $this->kigyoSettingCount . '" class="chkPa" value="1" disabled onclick="asSetShimeDis(' . $criteria['shoriKubun'] . ');">';
            }
        } else {
            $html .= '<input type="checkbox" id="chkPa_' . $this->kigyoSettingCount . '" id="chkPa_' . $this->kigyoSettingCount . '" class="chkPa" value="1" ' . $paDisabled . ' onclick="asSetShimeDis(' . $criteria['shoriKubun'] . ');" ' . $paChecked . '>';
        }
        if (($criteria['shoriKubun'] === '0' && $criteria['targetYm'] > $this->lastShimeGetsudoPa && $criteria['targetYm'] <= date_create($this->lastShimeGetsudoPa . '/01')->modify('+1 month')->format('Y/m')) ||
            ($criteria['shoriKubun'] === '1' && $criteria['targetYm'] === $this->lastShimeGetsudoPa)) {
            $shoriFlgPa = $this->shoriFlgPa;
        } else {
            $shoriFlgPa = '0';
        }
        $html .= '<input type="hidden" name="hidShoriFlgPa_' . $this->kigyoSettingCount . '" id="hidShoriFlgPa_' . $this->kigyoSettingCount . '" value="' . $shoriFlgPa . '">';
        $html .= '</td>';
        if ($paDisabled !== 'disabled') {
            $html .= '<input type="hidden" id="hidTrainingExistMeisaiFlgPa_' . $this->kigyoSettingCount . '" value="' . $this->trainingExistFlgPa . '">';
            $html .= '<input type="hidden" id="hidNotApprovedExistMeisaiFlgPa_' . $this->kigyoSettingCount . '" value="' . ($this->existNotApprovedPa ? 1 : 0) . '">';
            $html .= '<input type="hidden" id="hidIsanPersonalCostExistMeisaiFlgPa_' . $this->kigyoSettingCount . '" value="' . ($shimeDataList['existIsanPersonalCostPa'] ? 1 : 0) . '">';
        }
        $html .= '</tr>';

        $cellHeaderFlg = '0';

        //画面表示企業単位でループ
        while ($displayKigyoCode === $tenpoKintaiCheck[$idx][$colName]) {
            //店舗情報表示の判断
            if ($criteria['tenpoInfo'] === '0' && count($tenpoKintaiCheck) > $idx) {
                if ($cellHeaderFlg === '0') {
                    //$row（対象店舗のrowspan）をセット
                    $row = 0;
                    $idx0 = $idx;
                    while ($displayKigyoCode === $tenpoKintaiCheck[$idx0][$colName]) {
                        $row += 1;
                        $idx0 += 1;
                        if ($idx0 > count($tenpoKintaiCheck) - 1) {
                            break;
                        }
                    }
                }
                $html .= '<tr>';
                if ($cellHeaderFlg === '0') {
                    $html .= '<td nowrap width="110px" class="cell_header cell_left base-color" rowspan="';
                    $html .= $row;
                    $html .= '">対象店舗</td>';
                    $cellHeaderFlg = '1';
                }
                $html .= '<td nowrap width="*" colspan="3" class="cell_field_tbf080">';
                $html .= '<table width="100%">';
                $html .= '<tr>';
                $html .= '<td nowrap width="*" class="cell_field cell_left">';
                $html .= $tenpoKintaiCheck[$idx]['店舗名称'];
                $html .= '</td>';

                switch ($tenpoKintaiCheck[$idx]['勤怠確認区分']) {
                    case '2': //勤怠確認区分=2(社員/PA)
                        //社員
                        if (!$this->notEmpty($tenpoKintaiCheck[$idx]['確認日時'])) {
                            $checkDate = '';
                        } else {
                            if (checkdate((int)substr($tenpoKintaiCheck[$idx]['確認日時'], 5, 2), (int)substr($tenpoKintaiCheck[$idx]['確認日時'], 8, 2), (int)substr($tenpoKintaiCheck[$idx]['確認日時'], 0, 4))) {
                                $checkDate = '( ' . substr($tenpoKintaiCheck[$idx]['確認日時'], 0, 10) . ' )';
                            } else {
                                $checkDate = '';
                            }
                        }
                        if ($criteria['targetYm'] > $tenpoKintaiCheck[$idx]['月度'] || !checkdate((int)substr($tenpoKintaiCheck[$idx]['月度'], 5, 2), 1, (int)substr($tenpoKintaiCheck[$idx]['月度'], 0, 4))) {
                            //締対象年月より確認月度が小さくなる、または、確認月度が日付でない場合【未確認、ボタン非表示】
                            $shainText = '未確認';
                            $shainFontColor = 'font_red';
                            $shainDisabled = 'none';
                        } elseif ($criteria['targetYm'] === $tenpoKintaiCheck[$idx]['月度'] && $criteria['targetYm'] === $tenpoKintaiCheck[$idx]['月度_大'] && $shimeEndFlg === '0' && $this->shoriFlg !== '1') {
                            //締対象年月 = 確認月度、かつ、確認月度 = 確認月度(大):社員/PAの確認月度が大きい方、かつ、未締【確認済み、ボタン表示】、かつ、処理中でない
                            $shainText = $tenpoKintaiCheck[$idx]['月度'] . '月度 確認済<br>' . $checkDate;
                            $shainFontColor = 'font_blue';
                            $shainDisabled = '';
                        } else {
                            $shainText = $tenpoKintaiCheck[$idx]['月度'] . '月度 確認済<br>' . $checkDate;
                            $shainFontColor = 'font_blue';
                            $shainDisabled = 'none';
                        }
                        //PA
                        if (!$this->notEmpty($tenpoKintaiCheck[$idx]['確認日時PA'])) {
                            $checkDate = '';
                        } else {
                            if (checkdate((int)substr($tenpoKintaiCheck[$idx]['確認日時PA'], 5, 2), (int)substr($tenpoKintaiCheck[$idx]['確認日時PA'], 8, 2), (int)substr($tenpoKintaiCheck[$idx]['確認日時PA'], 0, 4))) {
                                $checkDate = '( ' . substr($tenpoKintaiCheck[$idx]['確認日時PA'], 0, 10) . ' )';
                            } else {
                                $checkDate = '';
                            }
                        }
                        if ($criteria['targetYm'] > $tenpoKintaiCheck[$idx]['月度PA'] || !checkdate((int)substr($tenpoKintaiCheck[$idx]['月度PA'], 5, 2), 1, (int)substr($tenpoKintaiCheck[$idx]['月度PA'], 0, 4))) {
                            //締対象年月より確認月度が小さくなる、または、確認月度が日付でない場合【未確認、ボタン非表示】
                            $paText = '未確認';
                            $paFontColor = 'font_red';
                            $paDisabled = 'none';
                        } elseif ($criteria['targetYm'] === $tenpoKintaiCheck[$idx]['月度PA'] && $criteria['targetYm'] === $tenpoKintaiCheck[$idx]['月度_大'] && $shimeEndFlgPa === '0' && $this->shoriFlgPa !== '1') {
                            //締対象年月 = 確認月度、かつ、確認月度 = 確認月度(大):社員/PAの確認月度が大きい方、かつ、未締【確認済み、ボタン表示】、かつ、処理中でない
                            $paText = $tenpoKintaiCheck[$idx]['月度PA'] . '月度 確認済<br>' . $checkDate;
                            $paFontColor = 'font_blue';
                            $paDisabled = '';
                        } else {
                            $paText = $tenpoKintaiCheck[$idx]['月度PA'] . '月度 確認済<br>' . $checkDate;
                            $paFontColor = 'font_blue';
                            $paDisabled = 'none';
                        }

                        if ($criteria['shoriKubun'] === '0') {
                            //通常検索時、勤怠締確認情報表示
                            $html .= '<td nowrap width="225px" class="cell_field cell_left">';
                            $html .= '<table width="100%">';
                            $html .= '<tr>';
                            $html .= '<td id="idShainCheck_' . $idx . '" class="font_bold ' . $shainFontColor . '">' . $shainText . '</td>';
                            $html .= '<td>';
                            $html .= '<div id="idBtnShainCancel_' . $idx . '" class="text-button command-button shainCancel-button" style="display:' . $shainDisabled . '">社員解除</div>';
                            $html .= '</td>';
                            $html .= '</tr>';
                            $html .= '</table>';
                            $html .= '</td>';
                            $html .= '<td nowrap width="225px" class="cell_field cell_left">';
                            $html .= '<table width="100%">';
                            $html .= '<tr>';
                            $html .= '<td id="idPaCheck_' . $idx . '" class="font_bold ' . $paFontColor . '">' . $paText . '</td>';
                            $html .= '<td>';
                            $html .= '<div id="idBtnPaCancel_' . $idx . '" class="text-button command-button paCancel-button" style="display:' . $paDisabled . '">PA解除</div>';
                            $html .= '</td>';
                            $html .= '</tr>';
                            $html .= '</table>';
                            $html .= '</td>';
                        }
                        break;
                    case '1': //勤怠確認区分<>2(1:従業員、3:店舗)
                    case '3':
                        if (!$this->notEmpty($tenpoKintaiCheck[$idx]['確認日時'])) {
                            $checkDate = '';
                        } else {
                            if (checkdate((int)substr($tenpoKintaiCheck[$idx]['確認日時'], 5, 2), (int)substr($tenpoKintaiCheck[$idx]['確認日時'], 8, 2), (int)substr($tenpoKintaiCheck[$idx]['確認日時'], 0, 4))) {
                                $checkDate = '( ' . substr($tenpoKintaiCheck[$idx]['確認日時'], 0, 10) . ' )';
                            } else {
                                $checkDate = '';
                            }
                        }
                        if ($criteria['targetYm'] > $tenpoKintaiCheck[$idx]['月度'] || $criteria['targetYm'] > $tenpoKintaiCheck[$idx]['月度PA'] || !checkdate((int)substr($tenpoKintaiCheck[$idx]['月度_大'], 5, 2), 1, (int)substr($tenpoKintaiCheck[$idx]['月度_大'], 0, 4))) {
                            //締対象年月より確認月度の社員/PAどちらかが小さくなる、または、確認月度(大):社員/PAの確認月度が大きい方が日付でない場合【未確認、ボタン非表示】
                            $shainText = '未確認';
                            $shainFontColor = 'font_red';
                            $shainDisabled = 'none';
                        } elseif ($criteria['targetYm'] === $tenpoKintaiCheck[$idx]['月度'] && $criteria['targetYm'] === $tenpoKintaiCheck[$idx]['月度PA'] && ($shimeEndFlg === '0' || $shimeEndFlgPa === '0') && ($this->shoriFlg !== '1' || $this->shoriFlgPa !== '1')) {
                            //締対象年月 = 確認月度の社員/PA両方、かつ、社員/PAどちらかが未締【確認済み、ボタン表示】
                            $shainText = $tenpoKintaiCheck[$idx]['月度_大'] . '月度 確認済<br>' . $checkDate;
                            $shainFontColor = 'font_blue';
                            $shainDisabled = '';
                        } else {
                            $shainText = $tenpoKintaiCheck[$idx]['月度_大'] . '月度 確認済<br>' . $checkDate;
                            $shainFontColor = 'font_blue';
                            $shainDisabled = 'none';
                        }

                        if ($criteria['shoriKubun'] === '0') {
                            //通常検索時、勤怠締確認情報表示
                            $html .= '<td nowrap width="350px" class="cell_field cell_left">';
                            $html .= '<table width="100%">';
                            $html .= '<tr>';
                            $html .= '<td id="idCheck_' . $idx . '" class="font_bold ' . $shainFontColor . '">' . $shainText . '</td>';
                            $html .= '<td>';
                            $html .= '<div id="idBtnCancel_' . $idx . '" class="text-button command-button tenpoCancel-button" style="display:' . $shainDisabled . '">解除</div>';
                            $html .= '</td>';
                            $html .= '</tr>';
                            $html .= '</table>';
                            $html .= '</td>';
                        }
                        break;
                }
                $html .= '</tr>';
                $html .= '</table>';
                $html .= '</tr>';
                $html .= '<input type="hidden" name="hidKigyoCode_' . $idx . '" id="hidKigyoCode_' . $idx . '" value="' . $tenpoKintaiCheck[$idx]['企業CD'] . '"/>';
                $html .= '<input type="hidden" name="hidTenpoCode_' . $idx . '" id="hidTenpoCode_' . $idx . '" value="' . $tenpoKintaiCheck[$idx]['店舗CD'] . '"/>';
                $html .= '<input type="hidden" name="hidGetsudo_' . $idx . '" id="hidGetsudo_' . $idx . '" value="' . $criteria['targetYm'] . '"/>';
            }

            $idx += 1;
            if ($idx > count($tenpoKintaiCheck) - 1) {
                break;
            }
        }

        $this->meisaiHtml = $html;

        return true;
    }

    /**
     * 締データ取得処理。
     *
     * @param array  $criteria  検索条件
     * @param string $kigyoCode 企業CD
     * @return array 締情報
     * @throws AspitException DBエラー発生時
     */
    private function getShimeData(array $criteria, string $kigyoCode): array
    {
        //・変数初期化処理
        $dao = new Tbf080Dao($this);
        $wkTenpoCode = [];
        $returnData = ['existIsanPersonalCost' => false, 'existIsanPersonalCostPa' => false];

        //対象企業のﾏｽﾀﾃﾞｰﾀ取得
        $this->getShimeDataFlg = $this->getMasterData($criteria, $this->mstKigyoCode);

        if ($criteria['fcmode'] === FcMode::FC_SEE && $criteria['kigyoCode'] === '0') {
            $tenpoGetKigyo = $kigyoCode;
        } else {
            $tenpoGetKigyo = $this->mstKigyoCode;
        }

        //企業設定単位の店舗情報取得
        $this->logger->debug('Tbf080Controller->getShimeData：企業設定単位の店舗情報取得');
        $tenpoList = $dao->selectKigyoSettingTenpoList($this->getFCMode(), $this->getBaseDate(), $this->shimeTani, $tenpoGetKigyo, $criteria, $wkTenpoCode);

        //勤怠実績締Fより締ﾃﾞｰﾀ取得
        $this->logger->debug('Tbf080Controller->getShimeData：勤怠実績締Fより締ﾃﾞｰﾀ取得');
        $shimeData_shain = $dao->getKintaiShimeData($kigyoCode, $this->mstKigyoCode, $this->shimeTani, $criteria, '0');
        $shimeData_pa = $dao->getKintaiShimeData($kigyoCode, $this->mstKigyoCode, $this->shimeTani, $criteria, '1');
        $shimeResultData_shain = $dao->getKintaiShimeResultData($kigyoCode, $this->mstKigyoCode, $this->shimeTani, $criteria, '0');
        $shimeResultData_pa = $dao->getKintaiShimeResultData($kigyoCode, $this->mstKigyoCode, $this->shimeTani, $criteria, '1');
        $this->lastShimeGetsudo = $shimeData_shain['0']['締年月度'];
        $this->lastShimeGetsudoPa = $shimeData_pa['0']['締年月度'];
        $this->shoriFlg = $shimeData_shain['0']['処理中ﾌﾗｸﾞ'];
        $this->shoriFlgPa = $shimeData_pa['0']['処理中ﾌﾗｸﾞ'];
        $this->shoriResult = empty($shimeResultData_shain) ? 0 : $shimeResultData_shain;
        $this->shoriResultPa = empty($shimeResultData_pa) ? 0 : $shimeResultData_pa;

        $this->shimeDataFlg = '0';
        $this->shimeDataFlgPa = '0';
        if ($criteria['shoriKubun'] === '0') {
            //【締処理】
            //最終締日の取得(勤怠締Fにデータがない場合は、勤怠 Or 応援から締日を判断　最旧データの1月度前を設定)

            //* 社員 *
            $criteria = $criteria
                + [
                    'shimeDateFrom' => $this->shimeDateFrom,
                    'shimeDateTo'   => $this->shimeDateTo,
                ];

            $kintaiMasterDao = new KintaiMasterDao($this);
            $tmpKintaiMaster = $kintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $this->getWorkBrcCode()]);
            $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $this->getWorkBrcCode());
            $shimeDay = $kintaiMaster_tenpo->getByColName('締日');
            $getsudoFlag = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
            $touGetsudo = $this->getGetsudo('today', $shimeDay, $getsudoFlag);
            $criteria['getsudoFrom'] = date_create_immutable($touGetsudo . '/01')->modify('-2 month')->format('Y/m');
            $criteria['getsudoTo'] = date_create_immutable($touGetsudo . '/01')->modify('3 month')->format('Y/m');

            //研修者存在判断(社員)
            $this->logger->debug('Tbf080Controller->getShimeData：研修者存在判断(社員)');
            $this->trainingExistFlg = $dao->selectTrainingEmployeeData($this->getFCMode(), $this->getBaseDate(), $this->shimeTani, $kigyoCode, $tenpoList, '0', $criteria);
            //未承認存在判断(社員)
            $this->logger->debug('Tbf080Controller->getShimeData：未承認存在判断(社員)');
            $this->existNotApproved = $dao->selectExistNotApproved($this->getFCMode(), $this->getBaseDate(), $kigyoCode, $tenpoList, false, $criteria);
            //違算人件費/再計算対象存在判断(社員)
            $this->logger->debug('Tbf080Controller->getShimeData：違算人件費/再計算対象存在判断(社員)');
            $returnData['existIsanPersonalCost'] = $dao->selectExistIsanPersonalCost($this->getFCMode(), $this->getBaseDate(), $kigyoCode, $tenpoList, false, $criteria);
            //勤怠・応援データ取得(社員)
            if ($this->notEmpty($this->lastShimeGetsudo)) {
                $this->shimeDataFlg = '1';
            } else {
                $this->logger->debug('Tbf080Controller->getShimeData：勤怠・応援データ取得(社員)');
                $nengappi = $dao->selectKintaiResultData($kigyoCode, $tenpoList, '0');
                if ($this->notEmpty($nengappi)) {
                    $this->shimeDataFlg = '1';
                    $temp = $this->getGetsudo($nengappi, $this->shimeDay, $this->getsudoFlg) . '/01';
                } else {
                    $temp = $this->getsudo . '/01';
                }
                $this->lastShimeGetsudo = date_create($temp)->modify('-1 month')->format('Y/m');
            }

            //* PA *
            $criteria['shimeDateFrom'] = $this->shimeDatePaFrom;
            $criteria['shimeDateTo'] = $this->shimeDatePaTo;
            //研修者存在判断(PA)
            $this->logger->debug('Tbf080Controller->getShimeData：研修者存在判断(PA)');
            $this->trainingExistFlgPa = $dao->selectTrainingEmployeeData($this->getFCMode(), $this->getBaseDate(), $this->shimeTani, $kigyoCode, $tenpoList, '1', $criteria);
            //未承認存在判断(PA)
            $this->logger->debug('Tbf080Controller->getShimeData：未承認存在判断(PA)');
            $this->existNotApprovedPa = $dao->selectExistNotApproved($this->getFCMode(), $this->getBaseDate(), $kigyoCode, $tenpoList, true, $criteria);
            //違算人件費/再計算対象存在判断(PA)
            $this->logger->debug('Tbf080Controller->getShimeData：違算人件費/再計算対象存在判断(PA)');
            $returnData['existIsanPersonalCostPa'] = $dao->selectExistIsanPersonalCost($this->getFCMode(), $this->getBaseDate(), $kigyoCode, $tenpoList, true, $criteria);
            //勤怠・応援データ取得(PA)
            if ($this->notEmpty($this->lastShimeGetsudoPa)) {
                $this->shimeDataFlgPa = '1';
            } else {
                $this->logger->debug('Tbf080Controller->getShimeData：勤怠・応援データ取得(PA)');
                $nengappi = $dao->selectKintaiResultData($kigyoCode, $tenpoList, '1');
                if ($this->notEmpty($nengappi)) {
                    $this->shimeDataFlgPa = '1';
                    $temp = $this->getGetsudo($nengappi, $this->shimeDayPa, $this->getsudoFlgPa) . '/01';
                } else {
                    $temp = $this->getsudoPa . '/01';
                }
                $this->lastShimeGetsudoPa = date_create($temp)->modify('-1 month')->format('Y/m');
            }

        } else {
            //【締解除】
            //勤怠締Fにﾃﾞｰﾀがない場合、"未締"とするための月度ｾｯﾄ

            //* 社員 *
            if ($this->notEmpty($this->lastShimeGetsudo)) {
                $this->shimeDataFlg = '1';
            } else {
                $temp = $criteria['targetYm'] . '/01';
                $this->lastShimeGetsudo = date_create($temp)->modify('-1 month')->format('Y/m');
            }

            //* PA *
            if ($this->notEmpty($this->lastShimeGetsudoPa)) {
                $this->shimeDataFlgPa = '1';
            } else {
                $temp = $criteria['targetYm'] . '/01';
                $this->lastShimeGetsudoPa = date_create($temp)->modify('-1 month')->format('Y/m');
            }
        }
        return $returnData;
    }

    /**
     * マスタデータ取得処理。
     *
     * @param array  $criteria  検索条件
     *                          [
     *                          'targetYm' =>'締年月',
     *                          ]
     * @param string $kigyoCode 企業CD
     * @return string 締データの取得ﾌﾗｸﾞ(0:処理成功、8:処理失敗(後処理継続)、9:処理失敗(処理終了))
     * @throws AspitException DBエラー発生時
     */
    private function getMasterData(array $criteria, string $kigyoCode): string
    {
        //・変数初期化処理
        $KintaiMasterDao = new KintaiMasterDao($this);

        //[TMP_店舗別勤怠基本]データ取得(設定対象企業)
        $this->logger->debug('Tbf080Controller->getMasterData：[TMP_店舗別勤怠基本]データ取得(設定対象企業)');
        $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($kigyoCode, ['0' => '0']);
        $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, '0');
        if (!$kintaiMaster_tenpo) {
            if ($this->getWorkComCode() === $kigyoCode) {
                return self::GET_SHIME_DATA_FAIL;
            } else {
                //[TMP_店舗別勤怠基本]データ取得(ログイン企業)
                $this->logger->debug('Tbf080Controller->getMasterData：[TMP_店舗別勤怠基本]データ取得(ログイン企業)');
                $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => '0']);
                $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, '0');
                if (!$kintaiMaster_tenpo) {
                    return self::GET_SHIME_DATA_CONTINUE;
                }
            }
        }
        $dateChangeTime = $kintaiMaster_tenpo->getByColName('日付切替時刻');
        $dateChangeKubun = $kintaiMaster_tenpo->getByColName('日付切替区分');
        $this->shimeDay = $kintaiMaster_tenpo->getByColName('締日');
        $this->getsudoFlg = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞ');
        $this->shimeDayPa = $kintaiMaster_tenpo->getByColName('締日PA');
        $this->getsudoFlgPa = $kintaiMaster_tenpo->getByColName('月度ﾌﾗｸﾞPA');

        //日付切替時刻・区分から本日度を算出
        $this->today = $this->getTodayDate($dateChangeTime, $dateChangeKubun);
        //月度・月度PAを取得
        $this->getsudo = $this->getGetsudo($this->today, $this->shimeDay, $this->getsudoFlg);
        $this->getsudoPa = $this->getGetsudo($this->today, $this->shimeDayPa, $this->getsudoFlgPa);
        //締対象年月の開始日・終了日を取得
        $array = $this->getGetsudoDate($criteria['targetYm'], $this->shimeDay, $this->getsudoFlg);
        $this->shimeDateFrom = $array['from'];
        $this->shimeDateTo = $array['to'];
        $array = $this->getGetsudoDate($criteria['targetYm'], $this->shimeDayPa, $this->getsudoFlgPa);
        $this->shimeDatePaFrom = $array['from'];
        $this->shimeDatePaTo = $array['to'];

        return self::GET_SHIME_DATA_SUCCESS;
    }

    /**
     * 本日度の取得処理。
     *
     * @param string $dateChangeTime  日付切替時刻
     * @param string $dateChangeKubun 日付切替区分
     * @return string 本日度(yyyy/mm/dd)
     */
    private function getTodayDate(string $dateChangeTime, string $dateChangeKubun): string
    {
        if ($dateChangeTime === '00:00') {
            return date_create()->format('Y/m/d');
        } else {
            if ($dateChangeKubun === '0') {
                if (date_create()->format('H:i') < $dateChangeTime) {
                    return date_create()->modify('-1 day')->format('Y/m/d');
                } else {
                    return date_create()->format('Y/m/d');
                }
            } else {
                if (date_create()->format('H:i') < $dateChangeTime) {
                    return date_create()->format('Y/m/d');
                } else {
                    return date_create()->modify('+1 day')->format('Y/m/d');
                }
            }
        }
    }

    /**
     * 締/解除処理。
     *
     * @param array  $criteria    検索条件
     * @param string $employeeKbn 社員区分(0:社員、1:PA)
     * @param string $kigyoCode   企業CD
     * @param string $idx         明細のインデックス
     * @throws AspitException DBエラー発生時
     */
    private function updateForShime(array $criteria, string $employeeKbn, string $kigyoCode, string $idx)
    {
        //・変数初期化処理
        $dao = new Tbf080Dao($this);
        $KintaiMasterDao = new KintaiMasterDao($this);
        $wkTenpoCode = [];

        if ($criteria['fcmode'] === FcMode::FC_SEE) {
            $wkKigyoCode = $kigyoCode;
        } else {
            $wkKigyoCode = $this->getWorkComCode();
        }

        //企業設定単位の店舗情報取得
        $this->logger->debug('Tbf080Controller->updateForShime：企業設定単位の店舗情報取得');
        $tenpoList = $dao->selectKigyoSettingTenpoList($this->getFCMode(), $this->getBaseDate(), $this->shimeTani, $kigyoCode, $criteria, $wkTenpoCode);

        switch ($this->shimeTani) {
            case '0': //企業
            case '1': //直営/FC
                if ($this->shimeTani === '0' && $this->kigyoSettingCount == 1) {
                    //締単位【企業】で企業単位が１つの場合（店舗CD=0）

                    //B_勤怠実績締Fの存在チェック
                    $this->logger->debug('Tbf080Controller->updateForShime：B_勤怠実績締Fの存在チェック');
                    $result = $dao->selectKintaiResultShimeForExistCheck($wkKigyoCode);

                    if ($result) {
                        //B_勤怠実績締Fの更新(企業単位１つ)
                        $this->logger->debug('Tbf080Controller->updateForShime：B_勤怠実績締Fの更新(企業単位１つ)');
                        $dao->updateKintaiResultShimeForSingle($employeeKbn, $wkKigyoCode);
                    } else {
                        //B_勤怠実績締Fの登録(企業単位１つ)
                        $this->logger->debug('Tbf080Controller->updateForShime：B_勤怠実績締Fの登録(企業単位１つ)');
                        $dao->insertKintaiResultShimeForSingle($employeeKbn, $wkKigyoCode);
                    }
                } else {
                    //締単位が企業で企業単位が複数ある場合、店舗分のﾃﾞｰﾀを作成

                    //B_勤怠実績締Fの登録(企業単位複数)
                    $this->logger->debug('Tbf080Controller->updateForShime：B_勤怠実績締Fの登録(企業単位複数)');
                    $dao->insertKintaiResultShimeForMulti($this->getFCMode(), $this->getBaseDate(), $wkKigyoCode, $tenpoList, $criteria);

                    //B_勤怠実績締Fの更新(企業単位複数)
                    $this->logger->debug('Tbf080Controller->updateForShime：B_勤怠実績締Fの更新(企業単位複数)');
                    $dao->updateKintaiResultShimeForMulti($this->getFCMode(), $this->getBaseDate(), $employeeKbn, $wkKigyoCode, $tenpoList, $criteria);
                }
                break;
            case '2': //FCｼﾞｰ
                //B_勤怠実績締Fの登録(FCｼﾞｰ)
                $this->logger->debug('Tbf080Controller->updateForShime：B_勤怠実績締Fの登録(FCｼﾞｰ)');
                $dao->insertKintaiResultShimeForFc($this->getFCMode(), $this->getBaseDate(), $wkKigyoCode, $tenpoList, $criteria);

                //B_勤怠実績締Fの更新(FCｼﾞｰ)
                $this->logger->debug('Tbf080Controller->updateForShime：B_勤怠実績締Fの更新(FCｼﾞｰ)');
                $dao->updateKintaiResultShimeForFc($this->getFCMode(), $this->getBaseDate(), $employeeKbn, $wkKigyoCode, $tenpoList);
                break;
        }

        //WB_勤怠締対象に登録するデータの編集
        //締単位
        if ($criteria['fcmode'] === FcMode::NORMAL) {
            if ($this->notEmpty($criteria['hidShimeTani'])) {
                $shimeTani = $criteria['hidShimeTani'];
            } else {
                $shimeTani = '0';
            }
        } else {
            $shimeTani = '1';
        }
        //締開始日、締終了日
        $this->getMasterData($criteria, $kigyoCode);
        if ($employeeKbn === '0') {
            $shimeFrom = $criteria['hidShimeDateFrom_' . $idx];
            $shimeTo = $criteria['hidShimeDateTo_' . $idx];
        } else {
            $shimeFrom = $criteria['hidShimeDatePaFrom_' . $idx];
            $shimeTo = $criteria['hidShimeDatePaTo_' . $idx];
        }
        //FCｵｰﾅｰ企業CD、参照企業CD
        if ($criteria['fcmode'] === FcMode::NORMAL) {
            if ($kigyoCode === $this->getWorkComCode()) {
                if ($this->shimeTani === '1') {
                    //締単位が「直営/FC」の場合はM_店舗よりFCｵｰﾅｰ企業CDを取得する
                    $tenpoCode = explode(',', $tenpoList);
                    $fcOwnerKigyoCode = $dao->selectTenpoMasterForFcOwnerKigyoCode($kigyoCode, $tenpoCode[0]);
                } else {
                    $fcOwnerKigyoCode = '0';
                }
            } else {
                $fcOwnerKigyoCode = $kigyoCode;
            }
            //FC店舗設定を取得する
            $tmpKintaiMaster = $KintaiMasterDao->selectTmpKintaiMaster($this->getWorkComCode(), ['0' => $wkTenpoCode[$idx]]);
            $kintaiMaster_tenpo = $this->getKintaiMaster_tenpo($tmpKintaiMaster, $wkTenpoCode[$idx]);
            $fcTenpoConfig = ($kintaiMaster_tenpo->getByColName('FC企業CD') === '0') ? '0' : '1';
            //FC店舗設定が1の場合はFCｵｰﾅｰ企業CDを設定する
            if ($fcTenpoConfig === '1') {
                $referenceKigyoCode = $kintaiMaster_tenpo->getByColName('FC企業CD');
            } else {
                $referenceKigyoCode = $this->getWorkComCode();
            }
        } else {
            $fcOwnerKigyoCode = $this->getWorkComCode();
            $referenceKigyoCode = $this->getWorkComCode();
        }
        //基点日
        $this->getMasterData($criteria, $this->getWorkComCode());
        $baseDate = $this->shimeDateFrom;

        //従業員マスタ復元登録区分
        $restoreInsertKubun = 0;
        //従業員マスタ復元実施区分
        $restoreExecuteKubun = 0;
        //当月度区分
        $touGetsudoKubun = 0;

        //MNT_勤怠締解除可能企業に企業がある企業のみの処理
        switch ($criteria['hidShoriKbn']) {
            case '0':
                //従業員マスタ復元実施区分
                if ($criteria['hidJugyoinMaster'] === '0') {
                    $restoreExecuteKubun = 1; //締解除時に戻す
                } else {
                    $restoreExecuteKubun = 2; //締解除時に戻さない
                }
                break;
            case '1':
                //従業員マスタ復元登録区分
                if ($dao->selectExistMNTShimeCancel()) {
                    $restoreInsertKubun = 1;//登録を行う
                } else {
                    $restoreInsertKubun = 2;//登録を行わない
                }
                break;
            default:
                break;
        }

        // 締処理 かつ MNT_勤怠締解除可能企業に企業登録がある
        if ($criteria['hidShoriKbn'] === '0' && $dao->selectMNTKintaiShimeDay() !== '') {
            //当月度区分の登録
            if ($shimeFrom <= $this->today && $this->today <= $shimeTo) {
                $touGetsudoKubun = 1;//当月度である
            } else {
                $touGetsudoKubun = 2;//当月度ではない
            }
        }

        $data = [
            'createDateTime'        => $criteria['createDateTime'],
            'shimeGetsudo'          => $criteria['targetYm'],
            'shimeTani'             => $shimeTani,
            'kigyoCode'             => $wkKigyoCode,
            'employeeKbn'           => $employeeKbn,
            'shimeFrom'             => $shimeFrom,
            'shimeTo'               => $shimeTo,
            'baseDate'              => $baseDate,
            'fcOwnerKigyoCode'      => $fcOwnerKigyoCode,
            'referenceKigyoCode'    => $referenceKigyoCode,
            'fcmode'                => $criteria['fcmode'],
            'restoreInsertKubun'    => $restoreInsertKubun,
            'restoreExecuteKubun'   => $restoreExecuteKubun,
            'touGetsudoKubun'       => $touGetsudoKubun
        ];

        //WB_勤怠締対象の登録
        $this->logger->debug('Tbf080Controller->insertView02Shime：WB_勤怠締対象の登録');
        $dao->insertKintaiShimeTarget($data);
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
     * 応援入力、勤怠入力へのリンクを含むエラーメッセージの返却。
     *
     * @param string $kigyoCode
     * @param string $moveTo      リンク先を示すクラス名(linkToTBF010など)
     * @param string $employeeKbn 0:社員、1:PA
     * @param string $errorType   0:応援情報エラー、1:勤怠情報エラー、2:応援先部署不明エラー
     * @return string
     */
    private function getErrorMessageMoveToOuenOrKintai(string $kigyoCode, string $moveTo, string $employeeKbn, string $errorType): string
    {
        $preText = '';
        $unKnown = '';
        if (substr($moveTo, -3) === '010' || substr($moveTo, -3) === '011') {
            if ($employeeKbn === '0') {
                $temp = '月度の締処理で応援情報にエラーがありました。修正はこちら→<span class="link-text ' . $moveTo . '">応援入力
                                    <input type="hidden" name="hidShimeDateFrom" value="' . date_create($this->shimeDateFrom)->format('Y/m/d') . '"/>
                                    <input type="hidden" name="hidShimeDateTo" value="' . date_create($this->shimeDateTo)->format('Y/m/d') . '"/>
                                    <input type="hidden" name="hidKigyoCode" value="' . $kigyoCode . '"/>
                                    <input type="hidden" name="hidShainKubun" value="0"/>
                                    </span><br>';
            } else {
                $temp = '月度の締処理で応援情報にエラーがありました。修正はこちら→<span class="link-text ' . $moveTo . '">応援入力
                                    <input type="hidden" name="hidShimeDatePaFrom" value="' . date_create($this->shimeDatePaFrom)->format('Y/m/d') . '"/>
                                    <input type="hidden" name="hidShimeDatePaTo" value="' . date_create($this->shimeDatePaTo)->format('Y/m/d') . '"/>
                                    <input type="hidden" name="hidKigyoCode" value="' . $kigyoCode . '"/>
                                    <input type="hidden" name="hidShainKubun" value="1"/>
                                    </span><br>';
            }
        } else {
            if ($errorType === '1') {
                $preText = '月度の締処理で勤怠情報にエラーがありました。';
                $unKnown = '0';
            } elseif ($errorType === '2') {
                $preText = '月度の締処理で応援先部署不明エラーがありました。';
                $unKnown = '1';
            }
            if ($employeeKbn === '0') {
                $temp = $preText . '修正はこちら→<span class="link-text ' . $moveTo . '">勤怠入力
                                    <input type="hidden" name="hidShimeDateFrom" value="' . date_create($this->shimeDateFrom)->format('Y/m/d') . '"/>
                                    <input type="hidden" name="hidShimeDateTo" value="' . date_create($this->shimeDateTo)->format('Y/m/d') . '"/>
                                    <input type="hidden" name="hidKigyoCode" value="' . $kigyoCode . '"/>
                                    <input type="hidden" name="hidShainKubun" value="0"/>
                                    <input type="hidden" name="hidUnknown" value="' . $unKnown . '"/>
                                    </span><br>';
            } else {
                $temp = $preText . '修正はこちら→<span class="link-text ' . $moveTo . '">勤怠入力
                                    <input type="hidden" name="hidShimeDatePaFrom" value="' . date_create($this->shimeDatePaFrom)->format('Y/m/d') . '"/>
                                    <input type="hidden" name="hidShimeDatePaTo" value="' . date_create($this->shimeDatePaTo)->format('Y/m/d') . '"/>
                                    <input type="hidden" name="hidKigyoCode" value="' . $kigyoCode . '"/>
                                    <input type="hidden" name="hidShainKubun" value="1"/>
                                    <input type="hidden" name="hidUnknown" value="' . $unKnown . '"/>
                                    </span><br>';
            }
        }
        return $temp;
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event): ?Response
    {
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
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
