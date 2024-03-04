<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfm70Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「仕入先ユーザ参照可能店舗設定」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfm70/ と対応。
 *
 *
 * @category Controller
 * @version  Rev 23.12.12 V2A9-861 トーホー様買掛システム（2次フェーズ）（s-1263） 新規作成 by 山下
 */
class Tmfm70Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '23.12.12';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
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
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmfm70/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tmfm70Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13078, 0);

            //・変数初期化処理
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            //存在チェック
            if ($this->getAspitSession()->workUserType() !== UserType::SHIIRE) {
                //仕入先でない場合
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', "仕入先ユーザではありません");
                return;
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_USER_MEISAI', 'tmfm70', 'loadUserMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_TENPO_SETTING', 'tmfm70', 'loadLayerTenpoSetting');
            $this->addJsUrlParameter('URL_LOAD_TENPO_SETTING_MEISAI', 'tmfm70', 'loadTenpoSettingMeisai');
            $this->addJsUrlParameter('URL_UPDATE_RECORDS', 'tmfm70', 'updateRecords');
            $this->addJsStringParameter('KIGYO_SHIIRESAKI', KigyoTenpoSelection::KIGYO_SHIIRESAKI);
            $this->addJsStringParameter('TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI', KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI);

            //・画面固有View変数の初期化
            $this->set(compact('pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tmfm70Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * ユーザ明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm70/loadUserMeisai で呼ばれる。
     */
    public function loadUserMeisai()
    {
        $this->logger->operation('ユーザ明細画面HTML読み込み処理');
        $this->logger->debug('Tmfm70Controller->loadUserMeisai：ユーザ明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];
        $dao = new Tmfm70Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tmfm70Controller->loadUserMeisai：[WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tmfm70Controller->loadUserMeisai：[WTM_仕入先ユーザ参照可能店舗設定_ユーザ明細]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm70Controller->loadUserMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 店舗設定レイヤーHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm70/loadLayerTenpoSetting で呼ばれる。
     */
    public function loadLayerTenpoSetting()
    {
        $this->logger->operation('店舗設定レイヤーHTML読み込み処理');
        $this->logger->debug('Tmfm70Controller->loadLayerTenpoSetting：店舗設定レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => '', 'userId' => ''];
        $dao = new Tmfm70Dao($this);
        $settingList = [];
        $userData = [];
        $createDateTime = $requestData['createDateTime'];
        $userId = $requestData["userId"];

        try {
            $userData = $dao->selectUserData($createDateTime, $userId);
            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm70Controller->loadLayerTenpoSetting：店舗設定レイヤーHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'settingList', 'userData', 'userId'));
    }

    /**
     * 店舗設定レイヤー明細HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm70/loadTenpoSettingMeisai で呼ばれる。
     */
    public function loadTenpoSettingMeisai()
    {
        $this->logger->operation('店舗設定レイヤー明細HTML読み込み処理');
        $this->logger->debug('Tmfm70Controller->loadTenpoSettingMeisai：店舗設定レイヤー明細HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'baseDate'       => $this->getBaseDate(),
            'tenpoKubun'     => $this->getTenpoKubun(),
            'kigyoTenpo'     => $requestData['eigyosho'] === "9999" ? KigyoTenpoSelection::KIGYO_SHIIRESAKI : KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI,
            'kigyo'          => '',
            'checkKigyo'     => '',
            'updateFlg'      => '',
        ];
        $dao = new Tmfm70Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($this->notEmpty($requestData['kigyo'])) {
                if ($createDateTime === '') {
                    $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                    $requestData['createDateTime'] = $createDateTime;

                    //・ワークデータを登録
                    $this->logger->debug('Tmfm70Controller->loadTenpoSettingMeisai：[WTM_仕入先ユーザ参照可能店舗設定]ワークデータ登録');
                    $dao->insertTenpoWorkTable($createDateTime, $requestData);

                    //・初回は１ページ目を表示
                    $pagingData->limit = (int)$requestData['pageLimit'];
                    $pagingData->page = 1;
                } else {
                    //・ワークデータ更新
                    $this->logger->debug('Tmfm70Controller->loadTenpoSettingMeisai：[WTM_仕入先ユーザ参照可能店舗設定]ワークデータ更新');
                    $dao->updateTenpoWorkByRequestData($createDateTime, $requestData);

                    //・指定ページへのページネーション
                    $pagingData->limit = (int)$requestData['limit'];
                    $pagingData->page = (int)$requestData['page'];
                }

                //・ワークデータのレコードを取得
                $this->logger->debug('Tmfm70Controller->loadTenpoSettingMeisai：[WTM_仕入先ユーザ参照可能店舗設定]ワークデータのレコードを取得');
                $pagingData = $dao->selectSearchTenpoMeisai($createDateTime, $pagingData);
                if ($pagingData->total === 0) {
                    $resultCode = CODE_NO_RECORD;
                } else {
                    $resultCode = CODE_SUCCESSFUL;
                }
            } else {
                $this->logger->debug('Tmfm70Controller->loadTenpoSettingMeisai：検索結果なし');
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfm70Controller->loadTenpoSettingMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm70/updateRecords で呼ばれる。
     */
    public function updateRecords()
    {
        $this->logger->operation('更新処理');
        $this->logger->debug('Tmfm70Controller->updateRecords：更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['checkKigyo' => '', 'updateFlg' => '1',];
        $dao = new Tmfm70Dao($this);
        $createDateTime = $requestData['createDateTime'];

        //・登録削除処理
        try {
            //・ワークデータ更新
            $this->logger->debug('Tmfm70Controller->updateRecords：[WTM_仕入先ユーザ参照可能店舗設定]ワークデータ更新');
            $dao->updateTenpoWorkByRequestData($createDateTime, $requestData);

            //・トランザクションテーブルの登録削除
            $this->transaction(function () use ($dao, $createDateTime, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //[M_仕入先ユーザ参照不可店舗]の更新（※削除と登録）
                $dao->updateRecords($createDateTime, $updateDateTime, $requestData);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfm70Controller->updateRecords：更新処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);

        } catch (AspitException $e) {
            $this->logger->error('Tmfm70Controller->updateRecords：更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
     * 企業店舗選択の返却。
     *
     * ※M_店舗仕入先選択とM_仕入先営業所設定を参照。
     *
     * @return string 企業店舗選択。
     * @see BaseAspitFoodController
     */
    public function getKigyoTenpo(): string
    {
        return KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO_WITH_KIGYO_SHIIRESAKI;

    }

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
            $this->baseDate = date_create_immutable()->format(DateTimeUtility::DATE);
        }
        return $this->baseDate;
    }

    //endregion
}
