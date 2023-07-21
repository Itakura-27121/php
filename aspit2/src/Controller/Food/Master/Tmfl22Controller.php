<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfl21Dao;
use App\Controller\Food\Master\Dao\Tmfl22Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「変形労働パターン選択」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfl22/ と対応。
 *
 * @category Controller
 * @version  Rev 19.1.4  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 * @version  Rev 23.7.14  V2A9-753 残業時間算出の整合性向上の改修(s-1249) by 吉田
 */
class Tmfl22Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '23.7.14';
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
     * 保持しているプログラムIDの返却。
     * ※画面としては「変形労働基本設定」内の1画面となるためtmfl20を返す形へオーバーライド
     *
     * @return string 「変形労働基本設定」のプログラムID
     * @see AspitItem
     */
    public function getProgramId(): string
    {
        return 'tmfl20';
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
     * URL:/ASPIT_BASE/food/master/tmfl22/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「変形労働パターン選択」画面初期表示');
        $this->logger->debug('Tmfl22Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13070, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfl22', 'loadMeisai');
        $this->addJsUrlParameter('URL_UPDATE', 'tmfl22', 'update');
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl22/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tmfl22Controller->loadMeisai：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime'    => '',
                'gyotaiCode'        => '0',
                'tenpoCodeFrom'     => '0',
                'tenpoCodeTo'       => '0',
                'tenpoCodeMethod'   => '0',
                'tenpoName'         => '',
                'tenpoNameMethod'   => '0',
            ];
        $dao = new Tmfl22Dao($this);
        $pagingData = new PagingItem();
        try {
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);
                //[WM_変形労働ﾊﾟﾀｰﾝ選択]ワークデータを作成
                $this->logger->debug('Tmfl22Controller->loadMeisai：[WM_変形労働ﾊﾟﾀｰﾝ選択]ワークデータを作成');
                $dao->insertWorkBySearchCriteria($meisaiFormData['createDateTime'], $meisaiFormData);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //[WM_変形労働ﾊﾟﾀｰﾝ選択]ワークデータ更新
                $this->logger->debug('Tmfl22Controller->loadMeisai：[WM_変形労働ﾊﾟﾀｰﾝ選択]ワークデータ更新');
                $dao->updateWorkByMeisaiData($meisaiFormData['createDateTime'], $meisaiFormData);
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
            }
            //[WM_変形労働ﾊﾟﾀｰﾝ選択]ワークデータのレコードを取得
            $this->logger->debug('Tmfl22Controller->loadMeisai：[WM_変形労働ﾊﾟﾀｰﾝ選択]ワークデータのレコードを取得');
            $pagingData = $dao->selectWorkPagingItem($meisaiFormData['createDateTime'], $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            //[M_変形労働ﾊﾟﾀｰﾝ]のリストを取得
            $selectList = $dao->selectChangeWorkPatternList();
            if ($selectList) {
                $selectList = ['-1' => ''] + $selectList;
            } else {
                $resultCode = CODE_MASTER_IS_NOT_REGISTERED;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        $kigyoCode = $this->getAspitSession()->workComCode();

        //View変数の初期化
        $this->set(compact('pagingData', 'resultCode', 'meisaiFormData', 'selectList', 'kigyoCode'));
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl22/update で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function update()
    {
        $this->logger->operation('明細更新処理');
        $this->logger->debug('Tmfl22Controller->update：明細更新処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $createDateTime = $this->request->getData('createDateTime');
        $dao = new Tmfl22Dao($this);
        $tmfl21Dao = new Tmfl21Dao($this);
        //[WM_変形労働ﾊﾟﾀｰﾝ選択]ワークデータ更新
        $this->logger->debug('Tmfl22Controller->update：[WM_変形労働ﾊﾟﾀｰﾝ選択]ワークデータ更新');
        $dao->updateWorkByMeisaiData($createDateTime, $this->request->getData());
        try {
            //[M_変形労働ﾊﾟﾀｰﾝ選択]の更新トランザクション処理
            $this->transaction(function () use ($dao, $tmfl21Dao, $createDateTime) {
                $dao->updateTranByWork($createDateTime, $this->getLogonUserId(), date_create_immutable('now')->format(DateTimeUtility::DATE_TIME));
                //[TMP_店舗別変形労働ﾊﾟﾀｰﾝ]削除
                $tmfl21Dao->deleteTmpChangeWorkPattern();
            }, $dao->getConnectionNo());
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfl22Controller->update：dao->updateByWork失敗：' . strval($e));
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
        // ｻﾞｰ企業の場合は、本部ログインとする。
        if ($this->fcMode === FcMode::FC_SER) {
            $this->fcMode = FcMode::NORMAL;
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