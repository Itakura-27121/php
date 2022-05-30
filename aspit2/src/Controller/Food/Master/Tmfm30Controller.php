<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmf594Dao;
use App\Controller\Food\Master\Dao\Tmf610Dao;
use App\Controller\Food\Master\Dao\Tmfm10Dao;
use App\Controller\Food\Master\Dao\Tmfm30Dao;
use Cake\Http\Response;
use Exception;


/**
 * 「原価分析設定マスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfm30/ と対応。
 *
 * @category Controller
 * @version  Rev 19.7.5   No.19_010 営業日報売上と、メニューグループの差異解消(s-891) 新規作成 by 廣瀬
 */
class tmfm30Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '19.7.5';
    //endregion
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
            // 「popup=1」が指定された場合、ポップアップ画面として扱う
            $this->setIsPopup();
        }
        //対応不可端末処理
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmfm30/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('tmfm30Controller->index：検索条件画面初期表示');
        $dao = new Tmfm30Dao($this);
        //・変数初期化処理
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13075, 0);

            //企業データの抽出
            $targetList = $dao->selectKigyoDataList();

            //仕入先データの抽出
            $targetShiiresakiList = array(0 => '全ての仕入先');
            $targetShiiresakiList += $dao->selectShiiresakiDataList((int)array_keys($targetList)[0]);


        } catch (AspitException $e) {
            $this->logger->error('tmfm30Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }

        $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfm30', 'loadMeisai');
        $this->addJsUrlParameter('URL_LOAD_SEARCH_LAYER_KIGYO', 'tmfm30', 'loadSearchLayerKigyo');
        $this->addJsUrlParameter('URL_LOAD_SEARCH_LAYER_MEISAI_KIGYO', 'tmfm30', 'loadSearchLayerMeisaiKigyo');
        $this->addJsUrlParameter('URL_LOAD_SEARCH_LAYER_SHIIRESAKI', 'tmfm30', 'loadSearchLayerShiiresaki');
        $this->addJsUrlParameter('URL_LOAD_SEARCH_LAYER_MEISAI_SHIIRESAKI', 'tmfm30', 'loadSearchLayerMeisaiShiiresaki');
        $this->addJsUrlParameter('URL_LOAD_INDEX_REDISPLAY', 'tmfm30', 'indexRedisplay');
        $this->addJsUrlParameter('URL_LOAD_LAYER_DELETE_SETTING', 'tmfm30', 'loadLayerDeleteSetting');
        $this->addJsUrlParameter('URL_INSERT_UPDATE', 'tmfm30', 'insertUpdateDeleteSetting');
        $this->addJsUrlParameter('URL_DELETE', 'tmfm30', 'deleteDeleteSetting');


        //View変数の初期化
        $this->set(compact('searchFormData', 'targetList', 'targetShiiresakiList'));
    }

    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmfm30/indexRedisplay で呼ばれる。
     */
    public function indexRedisplay()
    {
        $this->logger->debug('Tmfm30Controller->loadMeisai：企業の検索レイヤ明細表示');
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        $currentSelected = explode(',', $requestData['currentSelected']);
        $resultMessage = '';
        $dao = new Tmfm30Dao($this);
        // リストデータ取得処理
        try {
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
            //pagingDataの取得
            $pagingData = $dao->selectShiiresakiData((int)'52526');

            $this->logger->debug('SearchlayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total === 0) {
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
            }
            $this->set(compact('requestData', 'pagingData', 'resultMessage', 'currentSelected'));
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadMeisai：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm30/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->debug('Tmfm30Controller->loadMeisai：企業の検索レイヤ明細表示');
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        // $currentSelected = explode(',', $requestData['currentSelected']);
        $resultMessage = '';
        $dao = new Tmfm30Dao($this);
        // リストデータ取得処理
        try {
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

            $this->logger->debug('SearchlayerController->loadLayerMeisai：★：' . var_export($requestData, TRUE));
            $pagingData = $dao->selectMeisai($requestData, $pagingData);

            if ($pagingData->total === 0) {
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
            }

            $this->set(compact('requestData', 'pagingData', 'resultMessage'));
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadMeisai：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
    }

    //region 画面の仕様に合わせて実装が必要な３～４メソッド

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

    /**
     * 企業の検索レイヤ表示
     *
     * URL:/ASPIT_BASE/food/shiire/Tmfm30/load-search-layer で呼ばれる。
     */
    public function loadSearchLayerKigyo()
    {
        $this->logger->debug('Tmfm30Controller->loadSearchLayer：企業の検索レイヤ表示');
        $requestData = $this->request->getData();
        $workUserType = $this->getAspitSession()->workUserType();
        $this->set(compact('requestData', 'workUserType'));
    }

    /**
     * 企業の検索レイヤ明細表示
     *
     * URL:/ASPIT_BASE/food/shiire/Tmfm30/load-search-layer-meisai で呼ばれる。
     */
    public function loadSearchLayerMeisaiKigyo()
    {
        $this->logger->debug('Tmfm30Controller->loadMeisai：企業の検索レイヤ明細表示');
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        // $currentSelected = explode(',', $requestData['currentSelected']);
        $resultMessage = '';
        $dao = new Tmfm30Dao($this);
        // リストデータ取得処理
        try {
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
            //pagingDataの取得
            $pagingData = $dao->selectKigyoDataListPaging($pagingData);

            if ($pagingData->total === 0) {
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
            }


            $this->set(compact('requestData', 'pagingData', 'resultMessage'));
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadMeisai：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
    }

    /**
     * 仕入先検索レイヤ表示
     *
     * URL:/ASPIT_BASE/food/shiire/Tmfm30/load-search-layer で呼ばれる。
     */
    public function loadSearchLayerShiiresaki()
    {
        $this->logger->debug('Tmfm30Controller->loadSearchLayer：仕入先検索レイヤ表示');
        $requestData = $this->request->getData();
        $workUserType = $this->getAspitSession()->workUserType();
        $this->set(compact('requestData', 'workUserType'));
    }

    /**
     * 仕入先検索レイヤ明細表示
     *
     * URL:/ASPIT_BASE/food/shiire/Tmfm30/load-search-layer-meisai で呼ばれる。
     */
    public function loadSearchLayerMeisaiShiiresaki()
    {
        $this->logger->debug('Tmfm30Controller->loadMeisai：企業の検索レイヤ明細表示');
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];

        $resultMessage = '';
        $dao = new Tmfm30Dao($this);
        // リストデータ取得処理
        try {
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

            //pagingDataの取得
            $pagingData = $dao->selectShiiresakiDataListPaging((int)$requestData['kigyoSelectBox'], $pagingData);

            $this->logger->debug('SearchlayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total === 0) {
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
            }
            $this->set(compact('requestData', 'pagingData', 'resultMessage'));
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadMeisai：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
    }

    /**
     * 削除条件設定レイヤ表示
     *
     * URL:/ASPIT_BASE/food/shiire/Tmfm30/load-search-layer で呼ばれる。
     */
    public function loadLayerDeleteSetting()
    {
        $this->logger->debug('Tmfm30Controller->loadSearchLayer：削除条件設定レイヤ表示');
        $requestData = $this->request->getData();

        $resultMessage = '';
        $deletePeriodList = [
            0  => '使用しない',
            1  => '1ヶ月',
            2  => '2ヶ月',
            3  => '3ヶ月',
            4  => '4ヶ月',
            5  => '5ヶ月',
            6  => '6ヶ月',
            7  => '7ヶ月',
            8  => '8ヶ月',
            9  => '9ヶ月',
            10 => '10ヶ月',
            11 => '11ヶ月',
            12 => '12ヶ月',
            24 => '24ヶ月',
            36 => '36ヶ月',
            48 => '48ヶ月',
            60 => '60ヶ月',
        ];
        $deleteYuyoList = [
            1  => '1ヶ月',
            2  => '2ヶ月',
            3  => '3ヶ月',
            4  => '4ヶ月',
            5  => '5ヶ月',
            6  => '6ヶ月',
            7  => '7ヶ月',
            8  => '8ヶ月',
            9  => '9ヶ月',
            10 => '10ヶ月',
            11 => '11ヶ月',
            12 => '12ヶ月',
            0  => '無し',
        ];

        $this->set(compact('requestData', 'resultMessage', 'deletePeriodList', 'deleteYuyoList'));
    }

    /**
     * [M_企業食材削除条件]登録処理
     */
    public function insertUpdateDeleteSetting()
    {
        $this->getLogger()->operation('M_企業食材削除条件 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmfm30Dao($this);

        try {
            $this->transaction(function () use ($dao, $updateDataList) {

                $dao->deleteDeleteSetting($updateDataList);

                $dao->insertDeleteSetting($updateDataList);

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $this->logger->error('tmfm30Controller->insertUpdateDeleteSetting：[M_企業食材削除条件]登録処理エラー', $e);
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }

        $this->set(compact('resultCode',
            'resultMessage'));

    }

    /**
     * [M_企業食材削除条件]削除処理
     */
    public function deleteDeleteSetting()
    {
        $this->getLogger()->operation('M_企業食材削除条件 削除処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create('now')->format(DateTimeUtility::DATE_TIME);

        $dao = new Tmfm30Dao($this);

        try {
            $this->transaction(function () use ($dao, $updateDataList) {

                $dao->deleteDeleteSetting($updateDataList);

            }, $dao->getConnectionNo());
            $resultMessage = '';
        } catch (AspitException $e) {
            $this->logger->error('tmfm30Controller->insertUpdateDeleteSetting：[M_企業食材削除条件]削除処理エラー', $e);
            $resultMessage = $this->getMessage(CODE_DB_ERROR);
        }

        $this->set(compact('resultCode',
            'resultMessage'));

    }
}
