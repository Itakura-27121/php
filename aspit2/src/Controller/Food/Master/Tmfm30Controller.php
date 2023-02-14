<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfm30Dao;


/**
 * 「食材マスタ削除条件設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfm30/ と対応。
 *
 * @category Controller
 * @version  Rev 22.6.1   V2A9-104 食材マスタ自動削除プログラム構築（s-859） by 横尾
 * @version  Rev 23.2.14   V2A9-104 食材マスタ自動削除プログラム構築（s-859） by 川上
 */
class Tmfm30Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.2.14';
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
        $targetList = [];
        $targetShiiresakiList = [];

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13075, 0);

            //企業データの抽出
            $targetList = $dao->selectKigyoDataList();
            //企業リストの存在チェック
            if ($targetList == null) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '企業修正マスタより、削除条件設定可能な企業を登録してください。');
                return;
            }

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
        $this->addJsUrlParameter('URL_INDEX_REDISPLAY', 'tmfm30', 'loadMeisai');
        $this->addJsUrlParameter('URL_LOAD_LAYER_DELETE_SETTING', 'tmfm30', 'loadLayerDeleteSetting');
        $this->addJsUrlParameter('URL_INSERT_UPDATE', 'tmfm30', 'insertUpdateDeleteSetting');
        $this->addJsUrlParameter('URL_DELETE', 'tmfm30', 'deleteDeleteSetting');

        //View変数の初期化
        $this->set(compact('searchFormData', 'targetList', 'targetShiiresakiList'));
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm30/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->debug('Tmfm30Controller->loadMeisai：明細表示');
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];

        $dao = new Tmfm30Dao($this);
        $resultCode = '';
        // リストデータ取得処理
        try {

            $pagingData = new PagingItem();
            $targetShiiresakiList = [];
            //仕入先データの抽出
            if ($requestData['shiiresakiFlg'] == 1) {
                $targetShiiresakiList = array(0 => '全ての仕入先');
                $targetShiiresakiList += $dao->selectShiiresakiDataList((int)$requestData['kigyoSelectBox']);
            } else {
                if (!($requestData['limit'])) {
                    //初回は１ページ目を表示
                    $pagingData->limit = (int)$requestData['pageLimit'];
                    $pagingData->page = 1;
                } else {
                    //指定ページへのページネーション
                    $pagingData->limit = (int)$requestData['limit'];
                    $pagingData->page = (int)$requestData['page'];
                }
                $pagingData = $dao->selectMeisai($requestData, $pagingData);

                if ($pagingData->total === 0) {
                    $resultCode = CODE_NO_RECORD;
                } else {
                    $resultCode = CODE_SUCCESSFUL;
                }
            }

            $this->set(compact('requestData', 'pagingData', 'resultCode', 'targetShiiresakiList'));
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadMeisai：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), $e, var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $this->set(compact('resultCode'));

        }
    }


    /**
     * 企業の検索レイヤ表示
     *
     * URL:/ASPIT_BASE/food/shiire/Tmfm30/load-search-layer-kigyo で呼ばれる。
     */
    public function loadSearchLayerKigyo()
    {
        $this->logger->debug('Tmfm30Controller->loadSearchLayer：企業の検索レイヤ表示');
        $requestData = $this->request->getData();
        $this->set(compact('requestData'));
    }

    /**
     * 企業の検索レイヤ明細表示
     *
     * URL:/ASPIT_BASE/food/shiire/Tmfm30/load-search-layer-meisai-kigyo で呼ばれる。
     */
    public function loadSearchLayerMeisaiKigyo()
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
            $pagingData = $dao->selectKigyoDataListPaging($requestData, $pagingData);

            if ($pagingData->total === 0) {
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
            }


            $this->set(compact('requestData', 'pagingData', 'resultMessage'));
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadMeisai：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), $e, var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
    }

    /**
     * 仕入先検索レイヤ表示
     *
     * URL:/ASPIT_BASE/food/shiire/Tmfm30/load-search-layer-shiiresaki で呼ばれる。
     */
    public function loadSearchLayerShiiresaki()
    {
        $this->logger->debug('Tmfm30Controller->loadSearchLayer：仕入先検索レイヤ表示');
        $requestData = $this->request->getData();
        $this->set(compact('requestData'));
    }

    /**
     * 仕入先検索レイヤ明細表示
     *
     * URL:/ASPIT_BASE/food/shiire/Tmfm30/load-search-layer-meisai-shiiresaki で呼ばれる。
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
            $pagingData = $dao->selectShiiresakiDataListPaging($requestData, $pagingData);

            $this->logger->debug('SearchlayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total === 0) {
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
            }
            $this->set(compact('requestData', 'pagingData', 'resultMessage'));
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadMeisai：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), $e, var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
    }

    /**
     * 削除条件設定レイヤ表示
     *
     * URL:/ASPIT_BASE/food/shiire/Tmfm30/load-layer-delete-setting で呼ばれる。
     */
    public function loadLayerDeleteSetting()
    {
        $this->logger->debug('Tmfm30Controller->loadSearchLayer：削除条件設定レイヤ表示');
        $requestData = $this->request->getData();

        $resultMessage = '';
        $deletePlanMonthCountList = [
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
        $deleteReprieveMonthCountList = [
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

        $this->set(compact('requestData', 'resultMessage', 'deletePlanMonthCountList', 'deleteReprieveMonthCountList'));
    }

    /**
     * [M_企業食材削除条件]登録処理
     */
    public function insertUpdateDeleteSetting()
    {
        $this->getLogger()->operation('M_企業食材削除条件 更新処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create()->format(DateTimeUtility::DATE_TIME);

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

        $this->set(compact('resultMessage'));

    }

    /**
     * [M_企業食材削除条件]削除処理
     */
    public function deleteDeleteSetting()
    {
        $this->getLogger()->operation('M_企業食材削除条件 削除処理');

        $updateDataList = $this->request->getData();
        $updateDataList['updateDatetime'] = date_create()->format(DateTimeUtility::DATE_TIME);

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

        $this->set(compact('resultMessage'));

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

    //endregion
}
