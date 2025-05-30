<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\tmf570Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「店舗メニューマスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf570/ と対応。
 *
 *
 *
 * @category Controller
 * @version  Rev 24.1.31  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） 新規作成 by 山下
 * @version  Rev 24.6.28c  V2A9-492 メニューマスタ画面統合と原価小数点対応（s-1223） by 伊藤
 * @version  Rev 25.4.18  V2A9-514 メニューマスタ内における「レシピ原価反映」の改修（s-1209） リリース後修正 by 高柳
 */
class Tmf570Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.4.18';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 検索結果上限値。 */
    const SEARCH_RESULT_LIMIT = 5000;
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
        //PCのみ
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        //popup画面かの判定
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmf570/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmf570Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13081, 0);

            //・変数初期化処理
            $dao = new Tmf570Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;


            //・必須マスタ存在チェック
            // 店舗メニュー部門マスタの存在チェック
            if (!$dao->selectExistTenpoMenuBumonMasterData()) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '店舗メニュー部門マスタを登録してください');
                return;
            }

            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            //-->店舗リストの存在チェック
            if (!$dao->selectExistTenpoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }

            //・設定リストの取得
            // メニュー分類1の取得
            $menuBunruiList_1 = [0 => '全てのメニュー分類1'];
            $menuBunruiList_1 += $dao->selectMenuBunruiList(1);
            // メニュー分類2の取得
            $menuBunruiList_2 = [0 => '全てのメニュー分類2'];
            $menuBunruiList_2 += $dao->selectMenuBunruiList(2);

            //・最大年・最小年を取得
            $minYear = DateTimeUtility::MIN_YEAR;
            $maxYear = DateTimeUtility::MAX_YEAR;

            //検索初期値
            $searchFormData = [
                'minYear'        => $minYear,
                'maxYear'        => $maxYear,
                'menuCodeMethod' => 1,
            ];

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmf570', 'loadMeisai');
            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);
            $this->addJsNumberParameter('SEARCH_RESULT_LIMIT', self::SEARCH_RESULT_LIMIT);


            //・画面固有View変数の初期化
            $this->set(compact('pageLimit', 'menuBunruiList_1', 'menuBunruiList_2', 'searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('Tmf570Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * ﾒﾆｭｰ明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf570/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('ﾒﾆｭｰ明細画面HTML読み込み処理');
        $this->logger->debug('Tmf570Controller->loadMeisai：ﾒﾆｭｰ明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'menuBunrui_1'      => [],
            'menuBunrui_2'      => [],
            'baseDate'          => '',
            'tenpo'             => '0',
            'menuCodeMethod'    => '',
            'menuCodeFrom'      => '',
            'menuCodeTo'        => '',
            'menuCodeList'      => '',
            'menuName'          => '',
            'menuNameMethod'    => '',
            'menuNameNew'       => '',
            'menuNameNewMethod' => '',
            'limit'             => '',
            'page'              => '',
        ];
        $dao = new Tmf570Dao($this);
        $pagingData = new PagingItem();

        try {

            //・初回は１ページ目を表示
            //・指定ページへのページネーション
            $pagingData->limit = $requestData['limit'] ? (int)$requestData['limit'] : (int)$requestData['pageLimit'];
            $pagingData->page = $requestData['page'] ? (int)$requestData['page'] : 1;


            //・ワークデータのレコードを取得
            $this->logger->debug('Tmf570Controller->loadMeisai：[M_店舗メニュー]のレコードを取得');
            $pagingData = $dao->selectSearchMeisai($requestData, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else if ($pagingData->total > self::SEARCH_RESULT_LIMIT) {
                // 件数オーバー
                $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf570Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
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
        return TenpoKubun::TENPO;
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
                //・決算日・月度フラグから起点日取得
                $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            } catch (AspitException $e) {
                $this->baseDate = '';
            }
        }
        return $this->baseDate;
    }

    //endregion
}
