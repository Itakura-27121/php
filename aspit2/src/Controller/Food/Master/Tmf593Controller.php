<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\Kintai\KintaiMasterDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Common\Utility\Food\GetsudoTrait;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf593Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「勤怠基本マスタ 勤怠入力設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf593/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
class Tmf593Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '18.8.3-5';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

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
     * URL:/ASPIT_BASE/food/master/tmf593/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤怠入力 勤怠入力設定」画面初期表示');
        $this->logger->debug('Tmf593Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13055, 3);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        $dao = new Tmf593Dao($this);
        $kintaiMaster = $dao->selectMKintaiMasterOwnKigyo();

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_KINTAI_INPUT_CONTROL', 'tmf593', 'loadKintaiInputControl');
        $this->addJsUrlParameter('URL_LOAD_LAYER_KINTAI_INPUT_CONTROL', 'tmf593', 'loadLayerKintaiInputControl');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH', 'tmf593', 'loadLayerSearch');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH_MEISAI', 'tmf593', 'loadLayerSearchMeisai');
        $this->addJsUrlParameter('URL_INSERT_UPDATE', 'tmf593', 'insertUpdateKintaiInputControl');
        $this->addJsUrlParameter('URL_DELETE', 'tmf593', 'deleteKintaiInputControl');
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());

        $minYear = date_create('now')->modify('-1 year')->format('Y');
        $maxYear = date_create('now')->format('Y');
        $this->addJsNumberParameter('MIN_YEAR', $minYear);
        $this->addJsNumberParameter('MAX_YEAR', $maxYear);


        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'kintaiMaster'));
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf593/loadKintaiInputControl で呼ばれる。
     */
    public function loadKintaiInputControl()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmf593Controller->loadKintaiInputControl：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        // リストデータ取得処理
        try {
            $dao = new Tmf593Dao($this);

            if ($requestData['type'] === '4') {
                //企業絞込
                $criteria['codeFrom'] = 0;
                $criteria['codeTo'] = 0;
            } elseif ($requestData['type'] === '3') {
                //店舗絞込
                $criteria['codeFrom'] = $requestData['value'];
                $criteria['codeTo'] = $requestData['value'];
            } else {
                $criteria['codeFrom'] = '';
                $criteria['codeTo'] = '';
            }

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
            $pagingData = $dao->selectSearchKintaiInputPageData($criteria, $pagingData, $requestData);
            $this->logger->debug('Tmf593Controller->loadKintaiInputControl：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total > 0) {

                $tempTenpoList = [];
                foreach ($pagingData->data as $key => $row) {
                    $tempTenpoList[$key] = $row['店舗CD'];
                }
                $kintaiMasterDao = new KintaiMasterDao($this);

                //TMP_店舗別勤怠基本作成処理
                $kintaiMasterList = [];
                if ($tempTenpoList) {
                    /* @var KintaiMaster $kintaiMaster */
                    $kintaiMasterList = $kintaiMasterDao->selectTmpKintaiMaster($this->getAspitSession()->workComCode(), $tempTenpoList);
                }

                $pagingAddData = [];
                foreach ($pagingData->data as $key => $row) {

                    if ($row['店舗CD'] !== '0') { //企業設定は無視
                        $kintaiMaster = $kintaiMasterList[$row['店舗CD']];
                        if ($kintaiMaster->getByColName('締日') !== '99') {
                            $row['締日_社員'] = $kintaiMaster->getByColName('締日');
                        } else {
                            $row['締日_社員'] = '月末';
                        }
                        if ($kintaiMaster->getByColName('締日PA') !== '99') {
                            $row['締日_PA'] = $kintaiMaster->getByColName('締日PA');
                        } else {
                            $row['締日_PA'] = '月末';
                        }
                        $row['月度ﾌﾗｸﾞ_社員'] = $kintaiMaster->getByColName('月度ﾌﾗｸﾞ');
                        $row['月度ﾌﾗｸﾞ_PA'] = $kintaiMaster->getByColName('月度ﾌﾗｸﾞPA');
                        if ($row['締年月度_社員'] !== '') {
                            $row['締終了日_社員'] = $this->getGetsudoDate($row['締年月度_社員'], $kintaiMaster->getByColName('締日'), $row['月度ﾌﾗｸﾞ_社員'])['to'];
                            $row['締終了日_社員'] = date_create(date_create($row['締終了日_社員'])->format(DateTimeUtility::DATE))->modify("1 day")->format(DateTimeUtility::DATE);
                        } else {
                            $row['締終了日_社員'] = '';
                        }
                        if ($row['締年月度_PA'] !== '') {
                            $row['締終了日_PA'] = $this->getGetsudoDate($row['締年月度_PA'], $kintaiMaster->getByColName('締日PA'), $row['月度ﾌﾗｸﾞ_PA'])['to'];
                            $row['締終了日_PA'] = date_create(date_create($row['締終了日_PA'])->format(DateTimeUtility::DATE))->modify("1 day")->format(DateTimeUtility::DATE);
                        } else {
                            $row['締終了日_PA'] = '';
                        }
                        $retouchDate = '';
                        switch ($row['区分_社員']) {
                            case '0':
                                $retouchDate = $row['締終了日_社員'];
                                break;
                            case '1':
                                $beforeDayCount = bcsub($row['日数_社員'], '1', 0);
                                $tempDate = date_create(date_create('now')->format(DateTimeUtility::DATE))->modify("-{$beforeDayCount} day")->format(DateTimeUtility::DATE);
                                //締以前のデータは修正不可
                                $retouchDate = $row['締終了日_社員'] >= $tempDate ? $row['締終了日_社員'] : $tempDate;
                                break;
                            case '2':
                                //締以前のデータは修正不可
                                $tempDate = date_create(date_create($row['日付_社員'])->format(DateTimeUtility::DATE))->modify("1 day")->format(DateTimeUtility::DATE);
                                $retouchDate = $row['締終了日_社員'] >= $tempDate ? $row['締終了日_社員'] : $tempDate;
                                break;
                        }
                        if ($retouchDate !== '') {
                            $row['修正可能日付_社員'] = $retouchDate . ' 以降';
                        } else {
                            $row['修正可能日付_社員'] = '';
                        }

                        $retouchDatePa = '';
                        switch ($row['区分_PA']) {
                            case '0':
                                $retouchDatePa = $row['締終了日_PA'];
                                break;
                            case '1':
                                $beforeDayCount = bcsub($row['日数_PA'], '1', 0);
                                $tempDate = date_create(date_create('now')->format(DateTimeUtility::DATE))->modify("-{$beforeDayCount} day")->format(DateTimeUtility::DATE);
                                //締以前のデータは修正不可
                                $retouchDatePa = $row['締終了日_PA'] >= $tempDate ? $row['締終了日_PA'] : $tempDate;
                                break;
                            case '2':
                                //締以前のデータは修正不可
                                $tempDate = date_create(date_create($row['日付_PA'])->format(DateTimeUtility::DATE))->modify("1 day")->format(DateTimeUtility::DATE);
                                $retouchDatePa = $row['締終了日_PA'] >= $tempDate ? $row['締終了日_PA'] : $tempDate;
                                break;
                        }
                        if ($retouchDatePa !== '') {
                            $row['修正可能日付_PA'] = $retouchDatePa . ' 以降';
                        } else {
                            $row['修正可能日付_PA'] = '';
                        }
                    }else{
                        $row['締日_社員'] = '';
                        $row['締日_PA'] = '';
                        $row['修正可能日付_社員'] = '';
                        $row['修正可能日付_PA'] = '';
                    }
                    $pagingAddData[$key] = $row;
                }
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $this->viewBuilder()->setTemplate("error");
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
                $this->set(compact('resultMessage'));
            }
        } catch (AspitException $e) {
            $this->logger->error(sprintf("Tmf593Controller->loadKintaiInputControl失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData', 'pagingAddData', 'requestData'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf593/loadLayerKintaiInputControl で呼ばれる。
     */
    public function loadLayerKintaiInputControl()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('Tmf593Controller->loadLayerKintaiInputControl：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData();

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;

        //日数リスト
        $dayList = [];
        for ($idx = 1; $idx <= 31; $idx++) {
            $dayList[(string)$idx] = (string)$idx;
        }
        $dayList['62'] = '62';

        try {
            $dao = new Tmf593Dao($this);

            $resultList = $dao->selectKintaiInputControl($requestData['tenpoCode']);

            if ($requestData['tenpoCode'] !== '0') {

                //勤怠系テーブルを使用するので、勤怠DBに接続
                $this->connectDatabase(ConnectionNo::KINTAI);
                $kintaiMasterDao = new KintaiMasterDao($this);

                //TMP_店舗別勤怠基本作成処理
                /* @var KintaiMaster $kintaiMaster */
                $kintaiMaster = $kintaiMasterDao->selectTmpKintaiMaster($this->getAspitSession()->workComCode(), ['0' => $requestData['tenpoCode']])[$requestData['tenpoCode']];

                if ($kintaiMaster->getByColName('締日') !== '99') {
                    $resultList['締日_社員'] = $kintaiMaster->getByColName('締日');
                } else {
                    $resultList['締日_社員'] = '月末';
                }
                if ($kintaiMaster->getByColName('締日PA') !== '99') {
                    $resultList['締日_PA'] = $kintaiMaster->getByColName('締日PA');
                } else {
                    $resultList['締日_PA'] = '月末';
                }
            } else {
                $resultList['締日_社員'] = '';
                $resultList['締日_PA'] = '';
            }
            $minYear = date_create('now')->modify('-1 year')->format('Y');
            $maxYear = date_create('now')->format('Y');

        } catch (AspitException $e) {
            $this->logger->error(sprintf("Tmf593Controller->loadLayerKintaiInputControl失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'dayList', 'minYear', 'maxYear'));
    }

    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf593/loadLayerSearch で呼ばれる。
     */
    public function loadLayerSearch()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('Tmf593Controller->loadLayerSearch：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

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
     * URL:/ASPIT_BASE/food/master/tmf593/loadLayerSearchMeisai で呼ばれる。
     */
    public function loadLayerSearchMeisai()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SearchlayerController->loadLayerMeisai：明細表示処理：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        //$currentSelected = explode(',', $requestData['currentSelected']);
        // リストデータ取得処理
        try {
            $dao = new Tmf593Dao($this);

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
     * [M_勤怠ｺﾝﾄﾛｰﾙ]登録処理
     */
    public function insertUpdateKintaiInputControl()
    {
        $this->getLogger()->operation('勤怠入力制御設定 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf593Dao($this);

        try {

            $this->transaction(function () use ($dao, $updateDataList) {

                $dao->deleteKintaiInputControl($updateDataList);

                if ($updateDataList['controlMethodShain'] !== '0') {
                    //勤怠締日の場合、レコードは作成しない
                    $dao->insertKintaiInputControl($updateDataList, '0', $updateDataList['controlMethodShain'], $updateDataList['dayCountMethodShain'], $updateDataList['dateMethodShain']);
                }
                if ($updateDataList['controlMethodPA'] !== '0') {
                    //勤怠締日の場合、レコードは作成しない
                    $dao->insertKintaiInputControl($updateDataList, '1', $updateDataList['controlMethodPA'], $updateDataList['dayCountMethodPA'], $updateDataList['dateMethodPA']);
                }

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }

        $this->set(compact('resultCode',
            'resultMessage'));

    }

    /**
     * [M_勤怠ｺﾝﾄﾛｰﾙ]削除処理
     */
    public function deleteKintaiInputControl()
    {
        $this->getLogger()->operation('勤怠入力制御設定 削除処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf593Dao($this);

        try {

            $this->transaction(function () use ($dao, $updateDataList) {

                $dao->deleteKintaiInputControl($updateDataList);

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }

        $this->set(compact('resultCode',
            'resultMessage'));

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
}
