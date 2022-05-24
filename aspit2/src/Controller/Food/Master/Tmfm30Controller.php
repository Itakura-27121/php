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
use App\Controller\Food\Master\Dao\Tmfm10Dao;
use App\Controller\Food\Master\Dao\tmfm30Dao;
use App\Controller\Food\Shiire\Dao\Tsr310Dao;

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

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13073, 0);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfm30', 'loadMeisai');
//・企業 / 仕入先セレクトボックスのリストデータ生成
            $dao = new Tmfm30Dao($this);
            $targetList = [];
            //企業データの抽出
            $targetList += $dao->selectKigyoDataList1();

            //企業データの抽出と取得企業の部門存在チェック
            $targetShiiresakiList = $dao->selectShiiresakiDataList((int)'52526');


        } catch (AspitException $e) {
            $this->logger->error('tmfm30Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }

        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tmfm30', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_SEARCH_LAYER', 'tmfm30', 'loadSearchLayer');
        $this->addJsUrlParameter('URL_LOAD_SEARCH_LAYER_MEISAI', 'tmfm30', 'loadSearchLayerMeisai');
        //View変数の初期化
        $this->set(compact('tenpoDataList', 'resultCode', 'targetList','targetShiiresakiList'));
    }

    /**
     * 原価分析設定明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm30/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('原価分析設定明細画面HTML読み込み処理');
        $this->logger->debug('tmfm30Controller->loadMeisai：原価分析設定明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData();

        $dao = new tmfm30Dao($this);

        try {
            //企業CDを取得する
            if (!array_key_exists('kigyo', $meisaiFormData)) {
                $meisaiFormData['kigyo'] = $meisaiFormData['idTargetLabel'];
            }
            //店舗CDを取得する
            if (!key_exists('tenpoPkey', $meisaiFormData)) {
                $meisaiFormData['tenpoPkey'] = $meisaiFormData['shiiresaki'];
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('tmfm30Controller->loadMeisai：テーブル操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'meisaiData', 'requestData'));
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
     * URL:/ASPIT_BASE/food/shiire/tsr310/load-search-layer で呼ばれる。
     */
    public function loadSearchLayer()
    {
        $this->logger->debug('Tsr310Controller->loadSearchLayer：企業の検索レイヤ表示');
        $requestData = $this->request->getData();
        $workUserType = $this->getAspitSession()->workUserType();
        $this->set(compact('requestData', 'workUserType'));
    }

    /**
     * 企業の検索レイヤ明細表示
     *
     * URL:/ASPIT_BASE/food/shiire/tsr310/load-search-layer-meisai で呼ばれる。
     */
    public function loadSearchLayerMeisai()
    {
        $this->logger->debug('Tsr310Controller->loadSearchLayerMeisai：企業の検索レイヤ明細表示');
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        $currentSelected = explode(',', $requestData['currentSelected']);
        $resultMessage = '';
        $dao = new Tsr310Dao($this);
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
            if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
                $pagingData = $dao->selectPageDataForShiiresakiLogon($requestData, $pagingData, $this->getWorkComCode());
            } else {
                $pagingData = $dao->selectPageDataForKigyoLogon($requestData, $pagingData, $this->getWorkComCode());
            }
            $this->logger->debug('SearchlayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total === 0) {
                $resultMessage = $this->getMessage(CODE_NO_RECORD);
            }
            $this->set(compact('requestData', 'pagingData', 'currentSelected', 'resultMessage'));
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadLayerMeisai失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
    }
    //endregion
}
