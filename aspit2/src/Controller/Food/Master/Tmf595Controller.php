<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf595Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「勤怠基本マスタ 勤怠ｼﾌﾄ時間帯」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf595/ と対応。
 *
 * @category Controller
 * @version  Rev 18.8.3   No.17_088 勤怠大改修PJ_2次 新規作成 by 力久
 */
class Tmf595Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '18.8.3-5';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    const RECORD_TYPE_GYOTAI = '1';
    const RECORD_TYPE_AREA   = '2';
    const RECORD_TYPE_TENPO  = '3';
    const RECORD_TYPE_KIGYO  = '4';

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
     * URL:/ASPIT_BASE/food/master/tmf595/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「勤怠入力 勤怠ｼﾌﾄ時間帯」画面初期表示');
        $this->logger->debug('Tmf595Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13055, 5);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        $dao = new Tmf595Dao($this);
        $kintaiMaster = $dao->selectMKintaiMasterOwnKigyo();

        //・必須マスタ存在チェック

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_KINTAI_SHIFT_TIME_RANGE_SETTING', 'tmf595', 'loadKintaiShiftTimeRangeSetting');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH', 'tmf595', 'loadLayerSearch');
        $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH_MEISAI', 'tmf595', 'loadLayerSearchMeisai');
        $this->addJsUrlParameter('URL_UPDATE', 'tmf595', 'updateKintaiShiftTimeRange');
        $this->addJsUrlParameter('URL_DELETE', 'tmf595', 'deleteKintaiShiftTimeRange');
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());


        //・画面固有View変数の初期化
        $this->set(compact('searchFormData', 'kintaiMaster'));
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf595/loadKintaiShiftTimeRangeSetting で呼ばれる。
     */
    public function loadKintaiShiftTimeRangeSetting()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('Tmf595Controller->loadKintaiShiftTimeRangeSetting：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //時刻・時リスト
        $hourList[''] = '';
        for ($idx = 0; $idx < 24; $idx++) {
            $hourList[str_pad((string)$idx, 2, '0', STR_PAD_LEFT)] = str_pad((string)$idx, 2, '0', STR_PAD_LEFT);
        }

        //時刻・分リスト
        $minuteList[''] = '';
        $minuteList['00'] = '00';
        $minuteList['30'] = '30';

        $meisaiFormData = $this->request->getData()
            + [
                'hourList'            => $hourList,
                'minuteList'          => $minuteList,
            ];

        $tenpoCode = '0';
        $gyotaiCode = '0';
        if ($meisaiFormData['type'] === self::RECORD_TYPE_GYOTAI) {
            $gyotaiCode = $meisaiFormData['value'];
        } elseif ($meisaiFormData['type'] === self::RECORD_TYPE_TENPO) {
            $tenpoCode = $meisaiFormData['value'];
        }

        try {

            $dao = new Tmf595Dao($this);
            $resultList = $dao->selectKintaiShiftTimeRangeSetting($gyotaiCode, $tenpoCode, $meisaiFormData['type']);
            $resultList['設定名称'] = $meisaiFormData['name'];
            $resultList['検索店舗CD'] = $tenpoCode;
            $resultList['検索業態CD'] = $gyotaiCode;

            $uriageTimeRangeList = $dao->selectUriageTimeRangeSetting($gyotaiCode, $tenpoCode, $meisaiFormData['type']);
        } catch (AspitException $e) {
            $this->logger->error(sprintf("Tmf595Controller->loadKintaiShiftTimeRangeSetting失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($meisaiFormData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }

        $resultCode = CODE_SUCCESSFUL;

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList', 'uriageTimeRangeList', 'meisaiFormData'));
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
     * URL:/ASPIT_BASE/food/master/tmf591/loadLayerSearchMeisai で呼ばれる。
     */
    public function loadLayerSearchMeisai()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SearchlayerController->loadLayerMeisai：明細表示処理：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        //$currentSelected = explode(',', $requestData['currentSelected']);
        // リストデータ取得処理
        try {
            $dao = new Tmf595Dao($this);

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
     * [M_勤怠ｼﾌﾄ時間帯設定]登録処理
     */
    public function updateKintaiShiftTimeRange()
    {
        $this->getLogger()->operation('勤怠シフト時間帯 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmf595Dao($this);

        try {
            $this->transaction(function () use ($dao, $updateDataList) {

                if ($dao->selectExistsKintaiShiftTimeRange($updateDataList)) {
                    $dao->updateKintaiShiftTimeRange($updateDataList);
                } else {
                    $dao->insertKintaiShiftTimeRange($updateDataList);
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
     * [M_勤怠ｼﾌﾄ時間帯設定]削除処理
     */
    public function deleteKintaiShiftTimeRange()
    {
        $this->getLogger()->operation('勤怠シフト時間帯 更新処理');

        $updateDataList = $this->request->getData();

        $dao = new Tmf595Dao($this);

        try {
            $this->transaction(function () use ($dao, $updateDataList) {

                $dao->deleteKintaiShiftTimeRange($updateDataList);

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
