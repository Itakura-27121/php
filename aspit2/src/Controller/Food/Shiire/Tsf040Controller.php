<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\CodeMethod;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\NameMethod;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitRecordLimitOverException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitShiireController;
use App\Controller\Food\Shiire\Dao\Tsf040Dao;
use Cake\Event\Event;
use Cake\Http\Response;

/**
 * 「仕入伝票一覧」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/shiire/tsf040/ と対応。
 *
 * @category Controller
 * @version  Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成(ロジック未実装) by 白水
 * @version  Rev 19.4.5   No.18_015 軽減税率対応(s-57) 新規作成(ロジック) by 村井
 * @version  Rev 20.1.20  No.73 iOS12,iOS13,iPadOS,Android9対応のための改修（s-1031） by 川村
 * @version  Rev 20.3.10  No.73 iOS12,iOS13,iPadOS,Android9対応のための改修（s-1031） by 川村
 * @version  Rev 25.4.28  V2A9-1105_スマートフォン_タブレットのandroid14対応（s-1366） by メーダーヴィ
 */
class Tsf040Controller extends BaseAspitShiireController
{
    //region 定数
    /** 画面Revision */
    const REVISION = '25.4.28';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 検索結果表示件数上限値 */
    const MEISAI_MAX_COUNT = 1000;

    /** @var string FCMode */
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
    }

    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf040/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tsf040Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(18002, 0);

            if ($this->isAspit()) {
                $minYear = DateTimeUtility::MIN_YEAR;
                $maxYear = DateTimeUtility::MAX_YEAR;
            } else {
                $minYear = date_create('-2 year')->format('Y');
                $maxYear = date_create('+2 year')->format('Y');
            }

            //・変数初期化処理
            $dao = new Tsf040Dao($this);
            $today = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $searchFormData = [
                'pageLimit'               => self::PAGE_LIMIT_DEFAULT,
                'dateSelect'              => EnableFilter::ENABLE,
                'dateBaseDateFrom'        => $today,
                'dateBaseDateTo'          => $today,
                'dateMethod'              => CodeMethod::RANGE,
                'tenpo'                   => $this->getWorkBrcCode(),
                'kingakuDisplayKubun'     => '0',
                'denpyoNoMethod'          => CodeMethod::VALUE,
                'hacchuNouhinNoMethod'    => CodeMethod::VALUE,
                'hacchuNouhinNo'          => '',
                'masterTankaDifference'   => ExistsFilter::ALL,
                'existsSummary'           => ExistsFilter::ALL,
                'existsRemarks'           => ExistsFilter::ALL,
                'remarksMethod'           => NameMethod::FUZZY_SEARCH,
                'hacchuDifference'        => ExistsFilter::ALL,
                'denpyoDraft'             => '9',
                'display_taxIncluded'     => '0',
                'display_uchizeiIncluded' => '1',
                'display_taxExcluded'     => '0',
            ];
            $fcmode = $this->getFCMode();

            // 必須マスタ存在チェック
            $criteria = ['fcmode' => $fcmode, 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            //-->企業マスタの存在チェック
            $kigyoDao = new MKigyoDao($this);
            try {
                $kigyoDao->selectByKigyoCode($this->getWorkComCode());
            } catch (AspitNoRecordException $e) {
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
            //-->仕入先リストの存在チェック
            $selectboxShiiresakiDao = new SelectboxShiiresakiDao($this);
            if (!$selectboxShiiresakiDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '仕入先'));
                return;
            }

            // 設定リストの取得
            $settingList = $dao->selectSettingList($fcmode);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tsf040', 'loadMeisai');
            $this->addJsUrlParameter('URL_GET_DENPYO_EXISTS', 'tsf040', 'getDenpyoExists');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tsf040', 'loadMeisaiForAppend');
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsNumberParameter('MEISAI_MAX_COUNT', self::MEISAI_MAX_COUNT);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'settingList', 'minYear', 'maxYear'));
        } catch (AspitException $e) {
            $this->logger->error('Tsf040Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf040/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tsf040Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'          => '',
            'kigyo'                   => $this->getWorkComCode(),
            'tenpo'                   => null,
            'existsSummary'           => null,
            'existsRemarks'           => null,
            'display_taxIncluded'     => false,
            'display_uchizeiIncluded' => false,
            'display_taxExcluded'     => false,
            'hacchuNouhinNoMethod'    => ''
        ];
        $dao = new Tsf040Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];
        $fcmode = $requestData['fcmode'];

        try {
            // 設定リストの取得
            $settingList = $dao->selectSettingList($fcmode);

            if ($createDateTime === '') {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tsf040Controller->loadMeisai：[WTS_仕入伝票一覧_伝票HF]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData, $fcmode, $this->getTenpoKubun(), $settingList, $this->getBaseDate());

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tsf040Controller->loadMeisai：[WTS_仕入伝票一覧_伝票HF]ワークデータのレコードを取得');
            // 画面表示用のレコードを取得
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitRecordLimitOverException $e) {
            $this->logger->error('Tsf040Controller->loadMeisai：検索結果最大件数超過エラー', $e);
            $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tsf040Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'settingList', 'kingakuDisplay', 'fcmode'));
    }

    /**
     * 伝票検索処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf040/getDenpyoExists で呼ばれる。
     */
    public function getDenpyoExists()
    {
        $requestData = $this->request->getData();
        $requestData += [
            'kigyo' => $this->getWorkComCode(),
            'tenpo' => '',
        ];
        // 店舗ログオン時
        if ($this->isTenpo()) {
            $requestData['tenpo'] = $this->getWorkBrcCode();
        }

        $dao = new Tsf040Dao($this);
        try {
            $result = $dao->selectExistDenpyo($requestData['kigyo'], $requestData['tenpo'], $requestData['denpyoNo']);
            if ($result) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitDatabaseException $e) {
            $resultCode = CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 未検品一覧明細画面追加HTML読み込み処理（スマートフォン用）。
     * スマートフォンの場合にページ遷移の代わりに無限スクロール機能として利用。
     *
     * URL:/ASPIT_BASE/food/shiire/tsf040/loadMeisaiForAppend で呼ばれる。
     */
    public function loadMeisaiForAppend()
    {
        $this->logger->operation('未検品一覧明細画面追加HTML読み込み処理');
        $this->logger->debug('Tsf040Controller->loadMeisaiForAppend：未検品一覧明細画面追加HTML読み込み処理' . var_export($this->request->getData(), TRUE));
        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'limit'          => '',
            'page'           => '',
        ];
        $fcmode = $requestData['fcmode'];
        $dao = new Tsf040Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];
        try {
            // 設定リストの取得
            $settingList = $dao->selectSettingList($fcmode);

            $pagingData->limit = (int)$requestData['limit'];
            $pagingData->page = (int)$requestData['page'];
            //・ワークデータのレコードを取得
            $this->logger->debug('Tsf040Controller->loadMeisai：[WTS_仕入伝票一覧_伝票HF]ワークデータのレコードを取得');
            // 画面表示用のレコードを取得
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if (count($pagingData->data) === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tsf040Controller->loadMeisaiForAppend：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'settingList', 'kingakuDisplay', 'fcmode'));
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
        //・BaseAspitFoodController.phpの処理を呼ぶ
        return parent::beforeRender($event);
    }

    //region 画面の仕様に合わせて実装が必要な３メソッド

    /**
     * FCModeの返却。
     *
     * @return string FCMode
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
            $dao = new MKigyoDao($this);
            try {
                $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            } catch (AspitException $e) {
                $this->baseDate = '';
            }
        }
        return $this->baseDate;
    }

    //endregion
}
