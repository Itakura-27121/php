<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfl32Dao;


/**
 * 「警告詳細選択」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfl32/ と対応。
 *
 * @category Controller
 * @version  Rev 18.6.15  No.17_001 勤怠大改修PJ_1次 新規作成 by 益田
 * @version  Rev 20.1.24  No.19_017  警告機能追加(s-939、s-1006) by 藤本
 */
class Tmfl32Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '20.1.24';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** M_企業変形詳細ﾊﾟﾀｰﾝなしエラーコード。 */
    const CODE_NO_PATTERN_MASTER = 90;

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
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl32/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->debug('「警告詳細選択」画面初期表示');
        $this->logger->debug('Tmfl32Controller->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13067, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'tmfl32', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW06', 'tmfl32', 'loadView06');
        $this->addJsUrlParameter('URL_UPDATE', 'tmfl32', 'update');
        $this->addJsNumberParameter("CODE_NO_PATTERN_MASTER", self::CODE_NO_PATTERN_MASTER);
        // View03-05はTmfl31のレイヤを呼び出す
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'tmfl31', 'loadView03');
        $this->addJsUrlParameter('URL_LOAD_VIEW04', 'tmfl31', 'loadView04');
        $this->addJsUrlParameter('URL_LOAD_VIEW05', 'tmfl31', 'loadView05');
        $this->addJsStringParameter('FC_MODE', $this->getFCMode());
        $this->addJsBoolParameter('IS_POPUP', $this->isPopupRequest());

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl32/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tmfl32Controller->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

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
                'selectedKigyoCode' => '0',
            ];

        $dao = new Tmfl32Dao($this);
        $pagingData = new PagingItem();

        try {
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //[WM_企業変形詳細ﾊﾟﾀｰﾝ選択]ワークデータを作成
                $this->logger->debug('Tmfl32Controller->loadView02：[WM_企業変形詳細ﾊﾟﾀｰﾝ選択]ワークデータを作成');
                $dao->insertWorkBySearchCriteria($meisaiFormData['createDateTime'], $meisaiFormData);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //[WM_企業変形詳細ﾊﾟﾀｰﾝ選択]ワークデータ更新
                $this->logger->debug('Tmfl32Controller->loadView02：[WM_企業変形詳細ﾊﾟﾀｰﾝ選択]ワークデータ更新');
                $dao->updateWorkByMeisaiData($meisaiFormData['createDateTime'], $meisaiFormData);
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
            }
            //[WM_企業変形詳細ﾊﾟﾀｰﾝ選択]ワークデータのレコードを取得
            $this->logger->debug('Tmfl32Controller->loadView02：[WM_企業変形詳細ﾊﾟﾀｰﾝ選択]ワークデータのレコードを取得');
            $pagingData = $dao->selectWorkPagingItem($meisaiFormData['createDateTime'], $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

            // FCジー用企業名称取得
            $selectedKigyoName = "";
            if ($meisaiFormData["fcMode"] === FcMode::FC_SEE) {
                $selectedKigyoName = $dao->selectKigyoName($meisaiFormData["selectedKigyoCode"]);
            }

            // [M_企業変形詳細ﾊﾟﾀｰﾝ]のリストを取得
            $selectList = $dao->selectWarningDetailPatternList();
            if (count($selectList) < 1) {
                $resultCode = self::CODE_NO_PATTERN_MASTER;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        $kigyoCode = $this->getAspitSession()->workComCode();


        //View変数の初期化
        $this->set(compact('pagingData', 'resultCode', 'meisaiFormData', 'selectList', 'selectedKigyoName', 'kigyoCode'));
    }

    /**
     * 警告詳細パターン選択説明レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl32/loadView06 で呼ばれる。
     */
    public function loadView06()
    {
        $this->logger->operation('警告詳細パターン選択説明レイヤ表示');
        $this->logger->debug('Tmfl32Controller->loadView06：警告詳細パターン選択説明レイヤ表示処理');
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfl32/update で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function update()
    {
        $this->logger->operation('明細更新処理');
        $this->logger->debug('Tmfl32Controller->update：明細更新処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $createDateTime = $this->request->getData('createDateTime');
        $dao = new Tmfl32Dao($this);

        //[WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018]ワークデータ更新
        $this->logger->debug('Tmfl32Controller->update：[WM_企業変形詳細ﾊﾟﾀｰﾝ選択2018]ワークデータ更新');
        $dao->updateWorkByMeisaiData($createDateTime, $this->request->getData());
        try {
            //[M_企業変形詳細ﾊﾟﾀｰﾝ選択]の更新トランザクション処理
            $this->transaction(function () use ($dao, $createDateTime) {
                return $dao->updateTranByWork($createDateTime, $this->getLogonUserId(), date_create('now')->format('Y/m/d H:i:s'));
            }, $dao->getConnectionNo());
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfl32Controller->update：dao->updateByWork失敗：' . strval($e));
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
