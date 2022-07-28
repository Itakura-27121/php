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
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Kintai\KintaiMaster;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf594Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「勤怠基本マスタ ﾀｲﾑﾚｺｰﾀﾞｰ入力制御」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf594/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 * @version  Rev 22.5.30   V2A9-196 (株)トリプルアイズ顔認証システム連携機能追加(s-1083) by 川上
 */
class Tmf594Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '22.5.30';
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
     * URL:/ASPIT_BASE/food/master/tmf594/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤怠入力 タイムレコーダー設定」画面初期表示');
        $this->logger->debug('Tmf594Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13055, 4);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        $dao = new Tmf594Dao($this);
        $kintaiMaster = $dao->selectMKintaiMasterOwnKigyo();

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_TIME_RECORDER_INPUT_CONTROL', 'tmf594', 'loadTimeRecorderInputControl');
        $this->addJsUrlParameter('URL_LOAD_LAYER_TIME_RECORDER_INPUT_CONTROL', 'tmf594', 'loadLayerTimeRecorderInputControl');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH', 'tmf594', 'loadLayerSearch');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH_MEISAI', 'tmf594', 'loadLayerSearchMeisai');
        $this->addJsUrlParameter('URL_INSERT_UPDATE', 'tmf594', 'insertUpdateTimeRecorderInputControl');
        $this->addJsUrlParameter('URL_DELETE', 'tmf594', 'deleteTimeRecorderInputControl');
        $this->addJsUrlParameter('URL_PASS_DELETE', 'tmf594', 'deleteStaticCrestPassWord');
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());


        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'kintaiMaster'));
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf594/loadTimeRecorderInputControl で呼ばれる。
     */
    public function loadTimeRecorderInputControl()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmf594Controller->loadTimeRecorderInputControl：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        // リストデータ取得処理
        try {
            $dao = new Tmf594Dao($this);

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
            $pagingData = $dao->selectSearchTimeRecorderPageData($criteria, $pagingData, $requestData);
            $this->logger->debug('Tmf594Controller->loadKintaiInputControl：pagingData：' . var_export($pagingData, TRUE));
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
                    if ($row['ｶｳﾝﾄ1表示区分'] !== '') {
                        $kintaiMaster = $kintaiMasterList[$row['店舗CD']];
                        $pagingAddData[$key]['ｶｳﾝﾄ名称_1'] = $kintaiMaster->getByColName('ｶｳﾝﾄ1名称') !== '' ? $kintaiMaster->getByColName('ｶｳﾝﾄ1名称') . '：' : '(カウント１)' . '：';
                        $pagingAddData[$key]['ｶｳﾝﾄ名称_2'] = $kintaiMaster->getByColName('ｶｳﾝﾄ2名称') !== '' ? $kintaiMaster->getByColName('ｶｳﾝﾄ2名称') . '：' : '(カウント２)' . '：';
                        $pagingAddData[$key]['ｶｳﾝﾄ名称_3'] = $kintaiMaster->getByColName('ｶｳﾝﾄ3名称') !== '' ? $kintaiMaster->getByColName('ｶｳﾝﾄ3名称') . '：' : '(カウント３)' . '：';
                    } else {
                        //設定がないなら空文字
                        $pagingAddData[$key]['ｶｳﾝﾄ名称_1'] = '';
                        $pagingAddData[$key]['ｶｳﾝﾄ名称_2'] = '';
                        $pagingAddData[$key]['ｶｳﾝﾄ名称_3'] = '';
                    }
                }
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $this->viewBuilder()->setTemplate("error");
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
                $this->set(compact('resultMessage'));
            }
        } catch (AspitException $e) {
            $this->logger->error(sprintf("Tmf594Controller->loadKintaiInputControl失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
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
     * URL:/ASPIT_BASE/food/master/tmf594/loadLayerTimeRecorderInputControl で呼ばれる。
     */
    public function loadLayerTimeRecorderInputControl()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('Tmf594Controller->loadLayerTimeRecorderInputControl：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;

        try {
            $dao = new Tmf594Dao($this);

            $resultList = $dao->selectTimeRecorderInputControl($requestData['tenpoCode']);

            if ($this->getAspitSession()->logonUserType() === UserType::ASPIT ) {
                $resultList['MNT_AIZE_API管理'] = $dao->selectExistMntAizeApiKanri();
                if($resultList['MNT_AIZE_API管理']){
                    $resultList['パターン登録数'] = $dao->selectPatternCount();
                }
            }

            //TMP_店舗別勤怠基本作成処理
            $kintaiMasterDao = new KintaiMasterDao($this);
            /* @var KintaiMaster $kintaiMaster */
            $kintaiMaster = $kintaiMasterDao->selectTmpKintaiMaster($this->getAspitSession()->workComCode(), ['0' => $requestData['tenpoCode']])[$requestData['tenpoCode']];

            $resultList['ｶｳﾝﾄ名称_1'] = $kintaiMaster->getByColName('ｶｳﾝﾄ1名称') !== '' ? $kintaiMaster->getByColName('ｶｳﾝﾄ1名称') : '(カウント１)';
            $resultList['ｶｳﾝﾄ名称_2'] = $kintaiMaster->getByColName('ｶｳﾝﾄ2名称') !== '' ? $kintaiMaster->getByColName('ｶｳﾝﾄ2名称') : '(カウント２)';
            $resultList['ｶｳﾝﾄ名称_3'] = $kintaiMaster->getByColName('ｶｳﾝﾄ3名称') !== '' ? $kintaiMaster->getByColName('ｶｳﾝﾄ3名称') : '(カウント３)';
            $usingCount = $kintaiMaster->getByColName('カウント使用数');

        } catch (AspitException $e) {
            $this->logger->error(sprintf("Tmf593Controller->loadLayerKintaiInputControl失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'usingCount'));
    }


    /**
     * レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf594/loadLayerSearch で呼ばれる。
     */
    public function loadLayerSearch()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('Tmf594Controller->loadLayerSearch：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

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
     * URL:/ASPIT_BASE/food/master/tmf594/loadLayerSearchMeisai で呼ばれる。
     */
    public function loadLayerSearchMeisai()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SearchlayerController->loadLayerMeisai：明細表示処理：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        //$currentSelected = explode(',', $requestData['currentSelected']);
        // リストデータ取得処理
        try {
            $dao = new Tmf594Dao($this);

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
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰ]登録処理
     */
    public function insertUpdateTimeRecorderInputControl()
    {
        $this->getLogger()->operation('ﾀｲﾑﾚｺｰﾀﾞｰ入力制御設定 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf594Dao($this);

        try {
            $this->transaction(function () use ($dao, $updateDataList) {

                $dao->deleteTimeRecorderInputControl($updateDataList);

                $dao->insertTimeRecorderInputControl($updateDataList);

                if ($this->getAspitSession()->logonUserType() === UserType::ASPIT and $updateDataList['tenpoCode'] === '0' and $updateDataList['mntAizeApiKanri'] === '1') {
                    //[MNT_AIZE_API管理]更新処理
                    $dao->updateMntAizeApiKanri($updateDataList);
                    if ($updateDataList['beforeMaxPatternCount'] === '2' and $updateDataList['maxPatternCount'] === '1'){
                        //[M_マスタ顔画像]更新処理
                        $dao->updateKaoGazouMaster($updateDataList);
                    }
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
     * [M_ﾀｲﾑﾚｺｰﾀﾞｰ]削除処理
     */
    public function deleteTimeRecorderInputControl()
    {
        $this->getLogger()->operation('ﾀｲﾑﾚｺｰﾀﾞｰ入力制御設定 削除処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf594Dao($this);

        try {

            $this->transaction(function () use ($dao, $updateDataList) {

                $dao->deleteTimeRecorderInputControl($updateDataList);

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }

        $this->set(compact('resultCode',
            'resultMessage'));

    }

    /**
     * 静紋ﾊﾟｽﾜｰﾄﾞ削除処理
     */
    public function deleteStaticCrestPassWord()
    {
        $this->getLogger()->operation('静紋パスワード 削除処理');

        $updateDataList = $this->request->getData();

        $dao = new Tmf594Dao($this);

        try {

            $this->transaction(function () use ($dao, $updateDataList) {

                $dao->deleteStaticCrestPassWord($updateDataList);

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
}
