<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\Food\GetsudoTrait;
use App\Common\Utility\Food\NendoTrait;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf597Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「勤怠基本マスタ 所定時間所定日数」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf597/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 19.3.13  No.17_089 勤怠大改修PJ_3次（s-682） by 力久
 * @version  Rev 24.6.19  V2A9-1023 有休管理新機能の追加（2次）（s-1106） by 松本
 */
class Tmf597Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '24.6.19';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    //再計算対象　変更項目
    const RE_CALCULATE_NO_CHANGE  = '1'; //変更なし
    const RE_CALCULATE_SHAIN      = '2'; //社員項目
    const RE_CALCULATE_PA         = '3'; //PA項目
    const RE_CALCULATE_BOTH       = '4'; //所定時間所定日数
    const RE_CALCULATE_FIXED_TIME = '5'; //所定時間所定日数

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
     * URL:/ASPIT_BASE/food/master/tmf597/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤怠基本マスタ 所定時間所定日数」画面初期表示');
        $this->logger->debug('Tmf597Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13055, 7);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        $dao = new Tmf597Dao($this);
        $kintaiMaster = $dao->selectMKintaiMasterOwnKigyo();

        //・必須マスタ存在チェック

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH', 'tmf597', 'loadLayerSearch');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH_MEISAI', 'tmf597', 'loadLayerSearchMeisai');
        $this->addJsUrlParameter('URL_LOAD_FIXED_TIME_FIXED_DAY_COUNT_SETTING', 'tmf597', 'loadFixedTimeFixedDayCountSetting');
        $this->addJsUrlParameter('URL_INSERT_UPDATE', 'tmf597', 'insertUpdateFixedTimeFixedDayCount');
        $this->addJsUrlParameter('URL_DELETE', 'tmf597', 'deleteFixedTimeFixedDayCount');
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());


        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'kintaiMaster'));
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        return parent::beforeRender($event);
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf597/loadLayerSearch で呼ばれる。
     */
    public function loadLayerSearch()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('Tmf597Controller->loadLayerSearch：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();
        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $limit = $requestData['pageLimit'];
        $displayOrder = $requestData['displayOrder'];

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'limit', 'displayOrder'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf597/loadLayerSearchMeisai で呼ばれる。
     */
    public function loadLayerSearchMeisai()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SearchlayerController->loadLayerMeisai：明細表示処理：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        //$currentSelected = explode(',', $requestData['currentSelected']);
        // リストデータ取得処理
        try {
            $dao = new Tmf597Dao($this);

            $criteria['codeFrom'] = $requestData['codeFrom'];
            if ($requestData['tenpoCodeMethod'] === '1') {
                $criteria['codeTo'] = $requestData['codeFrom'];
            } else {
                $criteria['codeTo'] = $requestData['codeTo'];
            }
            if ($requestData['tenpoName']) {
                switch ($requestData['tenpoNameMethod']) {
                    case '1':
                        $criteria['name'] = '%' . $requestData['tenpoName'] . '%';
                        break;
                    case '2':
                        $criteria['name'] = $requestData['tenpoName'];
                        break;
                    case '3':
                        $criteria['name'] = $requestData['tenpoName'] . '%';
                        break;
                    case '4':
                        $criteria['name'] = '%' . $requestData['tenpoName'];
                        break;
                }
            }
            $criteria['settingMethod'] = $requestData['settingMethod'];
            $criteria['displayOrder'] = $requestData['displayOrder'];
            $pagingData = new PagingItem();
            if (!($requestData['limit'])) {
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }
            $criteria['kigyoCode'] = $this->getAspitSession()->workComCode();
            $pagingData = $dao->selectSearchLayerPageData($criteria, $pagingData);
            $this->logger->debug('SearchlayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total > 0) {
                $this->set(compact('requestData', 'pagingData', 'currentSelected'));
            } else {
                $this->viewBuilder()->setTemplate("error");
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
                $this->set(compact('resultMessage'));
            }
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadLayerMeisai失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf597/loadFixedTimeFixedDayCountSetting で呼ばれる。
     */
    public function loadFixedTimeFixedDayCountSetting()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmf597Controller->loadFixedTimeFixedDayCountSetting：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $resultCode = CODE_SUCCESSFUL;

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();

        $tenpoCode = '0';
        $gyotaiCode = '0';
        switch ($meisaiFormData['type']) {
            case '1': //業態
                $gyotaiCode = $meisaiFormData['value'];
                break;
            case '3': //店舗
                $tenpoCode = $meisaiFormData['value'];
                break;
        }

        //**************SelectBoxリスト******************
        $selectBox = [];
        for ($idx = 1; $idx <= 23; $idx++) {
            $selectBox['hour'][str_pad((string)$idx, 2, '0', STR_PAD_LEFT)] = str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
        }
        for ($idx = 0; $idx <= 3; $idx++) {
            $selectBox['minute'][str_pad(bcmul((string)$idx, '25', 0), 2, '0', STR_PAD_LEFT)] = str_pad(bcmul((string)$idx, '15', 0), 2, '0', STR_PAD_LEFT);
        }

        try {
            $kintaiMasterDao = new KintaiMasterDao($this);

            //TMP_店舗別勤怠基本作成処理
            /* @var KintaiMaster $kintaiMaster */
            $kintaiMaster = $kintaiMasterDao->selectTmpKintaiMaster($this->getAspitSession()->workComCode(), ['0' => $tenpoCode])[$tenpoCode];

            $dao = new Tmf597Dao($this);

            $fixedTimeSetting = $dao->selectFixedTimeSetting($gyotaiCode, $tenpoCode);


            $personalCostStartMonth = $kintaiMaster->getByColName('人件費累計開始日');

            $nendo[1] = date_create_immutable('now')->format('Y');

            $nendo[0] = bcsub($nendo[1], '1');
            $nendo[2] = bcadd($nendo[1], '1');
            $baseDao = new KintaiDao($this);
            $nendoStartGetsudo = $baseDao->getNendoGetsudoByNendoForKintai($nendo[0], $personalCostStartMonth, $fixedTimeSetting['年度ﾌﾗｸﾞ'])['from'];

            $getsudo = [];
            //例：$getsudo[0][0]['年月']=2016/04
            //例：$getsudo[0][1]['年月']=2016/05
            //例：～略～
            //例：$getsudo[0][11]['年月']=2016/03
            //例：$getsudo[1][0]['年月']=2017/04
            $tempYear = substr($nendoStartGetsudo, 0, 4);
            for ($idx1 = 0; $idx1 <= 2; $idx1++) {
                $tempMonth = $personalCostStartMonth;
                for ($idx2 = 1; $idx2 <= 12; $idx2++) {
                    $getsudo[$idx1][$idx2 - 1]['年月'] = $nendo[$idx1] . '/' . str_pad((string)$tempMonth, 2, '0', STR_PAD_LEFT);
                    $tempGetsudo = $tempYear . '/' . str_pad((string)$tempMonth, 2, '0', STR_PAD_LEFT);

                    $tempGetsudoDate = $this->getGetsudoDate($tempGetsudo, $kintaiMaster->getByColName('締日'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞ'));
                    $getsudo[$idx1][$idx2 - 1]['開始日'] = $tempGetsudoDate['from'];
                    $getsudo[$idx1][$idx2 - 1]['終了日'] = $tempGetsudoDate['to'];
                    $getsudo[$idx1][$idx2 - 1]['範囲'] = $tempGetsudoDate['from'] . ' ～ ' . $tempGetsudoDate['to'];
                    $getsudo[$idx1][$idx2 - 1]['日数'] = (string)(date_diff(date_create($tempGetsudoDate['to']), date_create($tempGetsudoDate['from']))->days + 1);
                    if ($tempMonth === '12') {
                        $tempMonth = '1';
                        $tempYear = bcadd($tempYear, '1', 0);
                    } else {
                        $tempMonth = bcadd($tempMonth, '1', 0);
                    }
                }
            }

            $fixedTimeFixedDayCount = $dao->selectFixedTimeFixedDayCountSettingList($gyotaiCode, $tenpoCode, $getsudo);

        } catch (AspitException $e) {
            $resultCode = CODE_DB_ERROR;
        }


        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'fixedTimeSetting', 'fixedTimeFixedDayCount', 'getsudo', 'selectBox'));
    }

    /**
     * [M_所定時間設定][M_月別所定時間所定日数設定]登録処理
     */
    public function insertUpdateFixedTimeFixedDayCount()
    {
        $this->getLogger()->operation('所定時間所定日数 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);
        if ($updateDataList['halfDayFixedTimePAFlag'] === '2') {
            $updateDataList['halfDayFixedTimePAKubun'] = '1';
            $updateDataList['halfDayWorkFixedTimePA'] = '0';
        }
        $updateDataList['fullDayWorkFixedTimeShain'] = number_format((double)($updateDataList['fullDayWorkFixedTimeShainHour'] . '.' . $updateDataList['fullDayWorkFixedTimeShainMinute']), 2);
        $updateDataList['fullDayWorkFixedTimePA'] = number_format((double)($updateDataList['fullDayWorkFixedTimePAHour'] . '.' . $updateDataList['fullDayWorkFixedTimePAMinute']), 2);

        //TODO:所定時間セレクトボックス対応 三次
        if (true) {
            $updateDataList['fullDayWorkFixedTimeShain'] = number_format((double)($updateDataList['fullDayWorkFixedTimeShainHour'] . '.' . $updateDataList['fullDayWorkFixedTimeShainMinute']), 2);
            $updateDataList['fullDayWorkFixedTimePA'] = number_format((double)($updateDataList['fullDayWorkFixedTimePAHour'] . '.' . $updateDataList['fullDayWorkFixedTimePAMinute']), 2);
        }

        $dao = new Tmf597Dao($this);

        try {
            $changeKubun = $this->insertReCalculateTargetWork($dao, $updateDataList, false);

            $count = 0;
            $this->transaction(function () use ($dao, $updateDataList, $changeKubun, &$count) {

                //M_所定時間設定
                if ($dao->selectExistsFixedTimeSetting($updateDataList)) {
                    $dao->updateFixedTimeSetting($updateDataList);
                } else {
                    $dao->insertFixedTimeSetting($updateDataList);
                }

                //M_月別所定時間所定日数設定
                $dao->deleteFixedTimeFixedDayCountSetting($updateDataList);
                for ($idx1 = 1; $idx1 <= 3; $idx1++) {
                    for ($idx2 = 1; $idx2 <= 12; $idx2++) {
                        if ($updateDataList['monthFixedTime_' . $updateDataList['nendo_' . $idx1] . str_pad((string)$idx2, 2, '0', STR_PAD_LEFT)] !== '' &&
                            $updateDataList['monthFixedDayCount_' . $updateDataList['nendo_' . $idx1] . str_pad((string)$idx2, 2, '0', STR_PAD_LEFT)] !== '') {

                            $dao->insertFixedTimeFixedDayCountSetting($updateDataList,
                                $updateDataList['nendo_' . $idx1],
                                $updateDataList['nendo_' . $idx1] . '/' . str_pad((string)$idx2, 2, '0', STR_PAD_LEFT),
                                $updateDataList['monthFixedTime_' . $updateDataList['nendo_' . $idx1] . str_pad((string)$idx2, 2, '0', STR_PAD_LEFT)],
                                $updateDataList['monthFixedDayCount_' . $updateDataList['nendo_' . $idx1] . str_pad((string)$idx2, 2, '0', STR_PAD_LEFT)]);
                        }
                    }
                }

                //再計算対象を実テーブルに登録
                $count = $dao->insertKintaiReCalculatePersonalCost($updateDataList['updateDatetime'], $changeKubun);

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }

        $this->set(compact('resultCode',
            'resultMessage', 'count'));

    }

    /**
     * [M_所定時間設定][M_月別所定時間所定日数設定]削除処理
     */
    public function deleteFixedTimeFixedDayCount()
    {
        $this->getLogger()->operation('所定時間所定日数 削除処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);
        $dao = new Tmf597Dao($this);

        try {
            $changeKubun = $this->insertReCalculateTargetWork($dao, $updateDataList, true);

            $count = 0;
            $this->transaction(function () use ($dao, $updateDataList, $changeKubun, &$count) {

                //M_所定時間設定
                $dao->deleteFixedTimeSetting($updateDataList);

                //M_月別所定時間所定日数設定
                $dao->deleteFixedTimeFixedDayCountSettingForDelete($updateDataList);

                //再計算対象を実テーブルに登録
                $count = $dao->insertKintaiReCalculatePersonalCost($updateDataList['updateDatetime'], $changeKubun);

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }

        $this->set(compact('resultCode',
            'resultMessage', 'count'));

    }

    /**
     * 再計算対象登録処理
     *
     * @param Tmf597Dao $dao        データベースアクセス
     * @param array     $dataList
     * @param bool      $deleteFlag 削除実行フラグ
     * @return string 1:変更なし 2:社員項目変更 3:PA項目変更 4:両方 5:所定時間所定日数変更
     * @throws AspitDatabaseException
     * @throws AspitNoRecordException
     */
    public function insertReCalculateTargetWork(Tmf597Dao $dao, array $dataList, bool $deleteFlag)
    {
        $gyotaiCode = $dataList['gyotaiCode_loadFixedTimeFixedDayCountSetting'];
        $tenpoCode = $dataList['tenpoCode_loadFixedTimeFixedDayCountSetting'];

        try {
            $kintaiMasterDataList = $dao->selectKintaiMaster($tenpoCode);
        } catch (AspitDatabaseException $e) {
            $kintaiMasterDataList = [];
        }

        //設定がない場合、新規として再計算対象としない
        if (!$kintaiMasterDataList) {
            return self::RE_CALCULATE_NO_CHANGE;
        }

        //取得用に必要な箇所だけ
        $getsudo[0][0]['年月'] = $dataList['nendo_1'] . '/01';
        $getsudo[2][0]['年月'] = $dataList['nendo_3'] . '/01';

        $shoriDate = date_create_immutable($dataList['updateDatetime'])->format(DateTimeUtility::DATE);

        //今月度の取得
        $baseGetsudo = $this->getGetsudo($shoriDate, $kintaiMasterDataList['締日'], $kintaiMasterDataList['月度ﾌﾗｸﾞ']);
        //今月度PAの取得
        $baseGetsudoPa = $this->getGetsudo($shoriDate, $kintaiMasterDataList['締日PA'], $kintaiMasterDataList['月度ﾌﾗｸﾞPA']);

        //年度設定
        //※人件費累計開始日はFC準拠先、年度ﾌﾗｸﾞは作業ユーザ企業の設定を参照する
        $nendoSetting = [
            '締月_社員' => $kintaiMasterDataList['人件費累計開始日'] === '1' ? '12' : (string)($kintaiMasterDataList['人件費累計開始日'] - 1),
            '締月_PA'   => $kintaiMasterDataList['人件費累計開始日PA'] === '1' ? '12' : (string)($kintaiMasterDataList['人件費累計開始日PA'] - 1),
            '年度ﾌﾗｸﾞ'  => $kintaiMasterDataList['年度ﾌﾗｸﾞ'],
        ];

        if (!$deleteFlag) {
            $masterFixedTimeSetting = $dao->selectFixedTimeSetting($gyotaiCode, $tenpoCode);
            if ($masterFixedTimeSetting['設定有無フラグ'] === '1') {
                $masterFixedTimeSetting['日所定時間'] = number_format((double)$masterFixedTimeSetting['日所定時間'], 2);
                $masterFixedTimeSetting['日所定時間PA'] = number_format((double)$masterFixedTimeSetting['日所定時間PA'], 2);
                $masterFixedTimeFixedDayCountSettingList = $dao->selectFixedTimeFixedDayCountSettingList($gyotaiCode, $tenpoCode, $getsudo);
                $changeKubun = $this->validateChangePersonalCostColumn($dataList, $masterFixedTimeSetting);
                $changeFixedTimeFixedDayCount['変更有無'] = false;
                if ($changeKubun === self::RE_CALCULATE_NO_CHANGE) {
                    $changeFixedTimeFixedDayCount = $this->validateChangePersonalCostColumn_SalaryOfMonth($dataList, $masterFixedTimeFixedDayCountSettingList, $baseGetsudo, $baseGetsudoPa, $nendoSetting);
                    $changeKubun = $changeFixedTimeFixedDayCount['変更有無'] ? self::RE_CALCULATE_FIXED_TIME : self::RE_CALCULATE_NO_CHANGE;
                }
            } else {
                //新規登録時は必要ないので、チェックしない(必ず再計算対象になる)
                $changeKubun = self::RE_CALCULATE_BOTH;
            }
        } else { //削除時は必要ないので、チェックしない(必ず再計算対象になる)
            $changeKubun = self::RE_CALCULATE_BOTH;
        }
        if ($changeKubun === self::RE_CALCULATE_NO_CHANGE) {
            //人件費に関わる項目に変更がない場合、再計算対象なし
            return self::RE_CALCULATE_NO_CHANGE;
        }

        //月度単位のループ
        for ($idx = -2; $idx <= 3; $idx++) {
            //▼▼▼メソッド呼び出しのための「対象月度」「対象月度開始日、終了日」「年度/月度」の取得
            $tmpDate = date_create_immutable($baseGetsudo . '/01')->modify("$idx month");
            $tmpDatePa = date_create_immutable($baseGetsudoPa . '/01')->modify("$idx month");
            //対象月度の設定
            $getsudo = $tmpDate->format('Y/m');
            $getsudoPa = $tmpDatePa->format('Y/m');
            //対象月度開始日、終了日の取得
            $getsudoDate = $this->getGetsudoDate($getsudo, $kintaiMasterDataList['締日'], $kintaiMasterDataList['月度ﾌﾗｸﾞ']);
            $getsudoDatePa = $this->getGetsudoDate($getsudoPa, $kintaiMasterDataList['締日PA'], $kintaiMasterDataList['月度ﾌﾗｸﾞPA']);
            //3か月後の月度の場合、月度終了日に処理日+3か月を設定
            if ($idx === 3) {
                $getsudoDate['to'] = date_create_immutable($shoriDate)->modify('+3 month')->format(DateTimeUtility::DATE);
                $getsudoDatePa['to'] = date_create_immutable($shoriDate)->modify('+3 month')->format(DateTimeUtility::DATE);
            }
            //月度（「年/月度」の形）を年月（「年度/月度」の形）に変換
            $nendo = $this->getNendoByGetsudo($tmpDate->format('Y/m'), $nendoSetting['締月_社員'], $nendoSetting['年度ﾌﾗｸﾞ']);
            $nendoPa = $this->getNendoByGetsudo($tmpDatePa->format('Y/m'), $nendoSetting['締月_PA'], $nendoSetting['年度ﾌﾗｸﾞ']);
            $nendoGetsudo = $nendo . '/' . $tmpDate->format('m');
            $nendoGetsudoPa = $nendoPa . '/' . $tmpDatePa->format('m');
            //▲▲▲メソッド呼び出しのための「対象月度」「対象月度開始日、終了日」「年度/月度」の取得

            //再計算対象ワーク登録
            $changeFixedTimeFixedDayCount[0][$nendoGetsudo] = isset($changeFixedTimeFixedDayCount[0][$nendoGetsudo]);
            $changeFixedTimeFixedDayCount[1][$nendoGetsudoPa] = isset($changeFixedTimeFixedDayCount[1][$nendoGetsudoPa]);
            if ($changeKubun === self::RE_CALCULATE_SHAIN ||
                $changeKubun === self::RE_CALCULATE_BOTH ||
                ($changeKubun === self::RE_CALCULATE_FIXED_TIME && $changeFixedTimeFixedDayCount[0][$nendoGetsudo])) {
                $dao->insertKintaiReCalculatePersonalCost_Work($dataList, $getsudo, $getsudoDate, true, $changeKubun, $nendoGetsudo);
            }

            if ($changeKubun === self::RE_CALCULATE_PA ||
                $changeKubun === self::RE_CALCULATE_BOTH ||
                ($changeKubun === self::RE_CALCULATE_FIXED_TIME && $changeFixedTimeFixedDayCount[1][$nendoGetsudoPa])) {
                $dao->insertKintaiReCalculatePersonalCost_Work($dataList, $getsudoPa, $getsudoDatePa, false, $changeKubun, $nendoGetsudoPa);
            }

        }

        return $changeKubun;
    }

    /**
     * 人件費に関わる項目が変更されているか
     *
     * @param array $dataList               更新値
     * @param array $masterFixedTimeSetting マスタ値1
     * @return string 1:変更なし 2:社員項目変更 3:PA項目変更 4:両方 5:所定時間所定日数変更
     */
    public function validateChangePersonalCostColumn(array $dataList,
                                                     array $masterFixedTimeSetting)
    {
        $halfDayFixedTimePAKubun = $dataList['halfDayFixedTimePAKubun'] === '1' ? '0' : $dataList['halfDayWorkFixedTimePA'];

        if ($dataList['weekStartDay'] !== $masterFixedTimeSetting['週初曜日']) {
            return self::RE_CALCULATE_BOTH;
        }

        if ($dataList['halfDayWorkFixedTime'] !== $masterFixedTimeSetting['半日所定時間'] ||
            $dataList['halfDayFixedTimePAFlag'] !== $masterFixedTimeSetting['半日所定時間PAﾌﾗｸﾞ'] ||
            $dataList['halfDayFixedTimePAKubun'] !== $masterFixedTimeSetting['半日所定時間PA区分'] ||
            $dataList['fullDayWorkFixedTimeShain'] !== $masterFixedTimeSetting['日所定時間'] ||
            $dataList['fullDayWorkFixedTimePA'] !== $masterFixedTimeSetting['日所定時間PA'] ||
            $halfDayFixedTimePAKubun !== $masterFixedTimeSetting['半日所定時間PA']) {
            $changeKubun = self::RE_CALCULATE_NO_CHANGE;
            if ($dataList['halfDayWorkFixedTime'] !== $masterFixedTimeSetting['半日所定時間'] ||
                $dataList['fullDayWorkFixedTimeShain'] !== $masterFixedTimeSetting['日所定時間']) {
                $changeKubun = self::RE_CALCULATE_SHAIN;
            }

            if ($dataList['halfDayFixedTimePAFlag'] !== $masterFixedTimeSetting['半日所定時間PAﾌﾗｸﾞ'] ||
                $dataList['halfDayFixedTimePAKubun'] !== $masterFixedTimeSetting['半日所定時間PA区分'] ||
                $halfDayFixedTimePAKubun !== $masterFixedTimeSetting['半日所定時間PA'] ||
                $dataList['fullDayWorkFixedTimePA'] !== $masterFixedTimeSetting['日所定時間PA']) {
                if ($changeKubun === self::RE_CALCULATE_SHAIN) {
                    $changeKubun = self::RE_CALCULATE_BOTH;
                } else {
                    $changeKubun = self::RE_CALCULATE_PA;
                }
            }
            return $changeKubun;
        }

        return self::RE_CALCULATE_NO_CHANGE;
    }


    /**
     * 人件費に関わる項目が変更されているか
     *
     * @param array  $dataList                                更新値
     * @param array  $masterFixedTimeFixedDayCountSettingList マスタ値2
     * @param string $getsudoShain                            今月度(社員)
     * @param string $getsudoPa                               今月度(PA)
     * @param array  $nendoSetting                            年度設定（締月_社員、締月_PA、年度ﾌﾗｸﾞ）
     * @return array 変更があった月度
     */
    public function validateChangePersonalCostColumn_SalaryOfMonth(array  $dataList,
                                                                   array  $masterFixedTimeFixedDayCountSettingList,
                                                                   string $getsudoShain,
                                                                   string $getsudoPa,
                                                                   array  $nendoSetting): array
    {
        $returnArray = [];
        $getsudo[0] = $getsudoShain;
        $getsudo[1] = $getsudoPa;
        for ($shainKubun = 0; $shainKubun <= 1; $shainKubun++) {
            for ($index = -2; $index <= 3; $index++) {
                //月度（「年/月度」の形）を年月（「年度/月度」の形）に変換
                $tmpDate = date_create_immutable($getsudo[$shainKubun] . '/01')->modify("$index month");
                $shimeMonth = $shainKubun === 0 ? $nendoSetting['締月_社員'] : $nendoSetting['締月_PA'];
                $nendo = $this->getNendoByGetsudo($tmpDate->format('Y/m'), $shimeMonth, $nendoSetting['年度ﾌﾗｸﾞ']);
                $nendoGetsudo = $nendo . '/' . $tmpDate->format('m');

                if (isset($masterFixedTimeFixedDayCountSettingList[$nendoGetsudo]['月所定時間'])) {
                    $time1 = number_format((float)$masterFixedTimeFixedDayCountSettingList[$nendoGetsudo]['月所定時間'], 2);
                } else {
                    $time1 = '';
                }
                if (isset($masterFixedTimeFixedDayCountSettingList[$nendoGetsudo]['月所定日数'])) {
                    $dayCount1 = number_format((float)$masterFixedTimeFixedDayCountSettingList[$nendoGetsudo]['月所定日数'], 2);
                } else {
                    $dayCount1 = '';
                }

                $nendoGetsudoInput = str_replace('/', '', $nendoGetsudo);

                if ($dataList['monthFixedTime_' . $nendoGetsudoInput] !== '') {
                    $time2 = number_format((float)$dataList['monthFixedTime_' . $nendoGetsudoInput], 2);
                } else {
                    $time2 = '';
                }
                if ($dataList['monthFixedDayCount_' . $nendoGetsudoInput] !== '') {
                    $dayCount2 = number_format((float)$dataList['monthFixedDayCount_' . $nendoGetsudoInput], 2);
                } else {
                    $dayCount2 = '';
                }

                if ($time1 !== $time2 || $dayCount1 !== $dayCount2) {
                    $returnArray[$shainKubun][$nendoGetsudo] = true;
                    $returnArray['変更有無'] = true;
                } else {
                    $returnArray[$shainKubun][$index] = false;
                }
            }
        }
        return $returnArray;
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

    use GetsudoTrait;
    use NendoTrait;
}
