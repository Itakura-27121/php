<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnimplementedException;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use Cake\Event\Event;
use Cake\Http\Response;

/**
 * セレクトボックス・検索レイヤのテスト用コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx03test/selectboxTest/ と対応
 *
 * @category Controller
 */
class SelectboxTestController extends BaseAspitXxx03testController
{
    /** 画面Revision。 */
    const REVISION = 'YY.M.D';

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /**
     * 共通で呼び出される初期処理
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/selectboxTest/index で呼ばれる
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('SelectboxTestController->index：画面表示');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(99999, 0);
        $this->browserTitle = 'セレクトボックステスト';

        switch ($this->getAspitSession()->workUserType()) {
            case UserType::ASPIT:
                throw new AspitUnimplementedException('管理者向けは未実装');
            case UserType::SHIIRE:
                $this->selectExistList_shiire();
                $this->viewBuilder()->setTemplate('index_shiire');
                $this->addJsBoolParameter('isShiiresaki', true);
                break;
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SVR:
                $this->selectExistList_kigyo();
                $this->viewBuilder()->setTemplate('index_kigyo');
                $this->addJsBoolParameter('isShiiresaki', false);


                break;
            case UserType::MAKER:
                throw new AspitUnimplementedException('メーカー向けは未実装');
        }
        $this->addJsUrlParameter('URL_LOAD_LAYER_ORIGINAL', 'selectboxTest', 'loadLayerOriginal');
        $this->addJsUrlParameter('URL_LOAD_LAYER_ORIGINAL_MEISAI', 'selectboxTest', 'loadLayerOriginalMeisai');
        $this->addJsNumberParameter('WORK_TENPO_CODE', $this->getAspitSession()->workBrcCode());

        //ダミー
        $originalList = [
            '1' => 'オリジナル１',
            '2' => 'オリジナル２',
            '3' => 'オリジナル３',
            '4' => 'オリジナル４',
            '5' => 'オリジナル５',
        ];

        $this->set(compact('originalList'));
    }


    /**
     * 「オリジナル」の検索レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/selectboxTest/loadLayerOriginal で呼ばれる。
     */
    public function loadLayerOriginal()
    {
        $this->logger->debug('SelectboxTestController->loadLayerOriginal：「オリジナル」の検索レイヤ表示');
        $this->set('requestData', $this->request->getData());
    }

    /**
     * 「オリジナル」の検索レイヤ明細表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/selectboxTest/loadLayerOriginalMeisai で呼ばれる。
     */
    public function loadLayerOriginalMeisai()
    {
        $this->logger->debug('SelectboxTestController->loadLayerOriginalMeisai：「オリジナル」の検索レイヤ明細表示');
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        $currentSelected = explode(',', $requestData['currentSelected']);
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
            //本来はDAOを使う→ $pagingData = $dao->selectPageData($requestData, $pagingData);
            $pagingData = $this->selectPageData($requestData, $pagingData);
            $this->logger->debug('SearchlayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total > 0) {
                $this->set(compact('requestData', 'pagingData', 'currentSelected'));
            } else {
                throw new AspitNoRecordException();
            }
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadLayerMeisai失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
    }

    /**
     * DBアクセス処理の代わりにダミー実装。
     *
     * @param array      $requestData
     * @param PagingItem $pagingData
     * @return PagingItem
     */
    private function selectPageData(array $requestData, PagingItem $pagingData): PagingItem
    {
        $this->logger->debug('SelectboxTestController->selectPageData：$requestData=' . var_export($requestData, true));
        //ダミー処理
        $pagingData->total = 5;
        $pagingData->data = [
            ['code' => '1', 'name' => 'オリジナル１'],
            ['code' => '2', 'name' => 'オリジナル２'],
            ['code' => '3', 'name' => 'オリジナル３'],
            ['code' => '4', 'name' => 'オリジナル４'],
            ['code' => '5', 'name' => 'オリジナル５'],
        ];
        return $pagingData;
    }

    /**
     * 必須マスタ存在チェック（仕入先ログオン時用）
     */
    private function selectExistList_shiire()
    {
        try {
            $criteria = ['kigyoTenpo' => $this->getKigyoTenpo(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'maintenanceOnly' => 0];
            //-->企業リストの存在チェック
            $selectboxKigyoDao = new SelectboxKigyoDao($this);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
            //-->店舗リストの存在チェック
            $selectboxTenpoDao = new SelectboxTenpoDao($this);
            if (!$selectboxTenpoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
            //-->部門リストの存在チェック…はなし（定義必須ではない）
//            $selectboxBumonDao = new SelectboxBumonDao($this);
//            if (!$selectboxBumonDao->selectExistList($criteria)) {
//                $this->viewBuilder()->setTemplate('error');
//                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '部門'));
//                return;
//            }
        } catch (AspitException $e) {
            $this->logger->error('SelectboxTestController->selectExistList_shiire：エラー発生：' . $e->getCode() . ' : ' . $e->getMessage());
        }
    }

    /**
     * 必須マスタ存在チェック（企業ログオン時用）
     */
    private function selectExistList_kigyo()
    {
        try {
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if ($this->getFCMode() == FcMode::FC_SEE || $this->getFCMode() == FcMode::FC_SER) {
                //-->企業リストの存在チェック
                $selectboxKigyoDao = new SelectboxKigyoDao($this);
                if (!$selectboxKigyoDao->selectExistList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                    return;
                }
            }
            //-->店舗リストの存在チェック
            $selectboxTenpoDao = new SelectboxTenpoDao($this);
            if (!$selectboxTenpoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
        } catch (AspitException $e) {
            $this->logger->error('SelectboxTestController->selectExistList_kigyo：エラー発生：' . $e->getCode() . ' : ' . $e->getMessage());
        }
    }


    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定
        if ($this->isSmartphone()) {
            $this->viewTheme = 'Smartphone';
        }
        return parent::beforeRender($event);
    }

    //↓以下の各画面で個別に実装が必要なメソッド

    //region 画面の仕様に合わせて実装が必要な３メソッド＋１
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
     * 企業店舗選択の返却。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
//        return KigyoTenpoSelection::KIGYO_SELECTION;
        return KigyoTenpoSelection::KIGYO_SHIIRESAKI;
//        return KigyoTenpoSelection::SHIIRE_EIGYOSHO;
//        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION;
//        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO;
//        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI;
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
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }
    //endregion
}
