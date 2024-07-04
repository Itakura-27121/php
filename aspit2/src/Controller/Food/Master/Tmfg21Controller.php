<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfg21Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「端数設定画面」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfg21/ と対応。
 *
 *
 * @category Controller
 * @version  Rev 24.5.24  V2A9-984 店舗価格マスタの機能追加（s-1291） 新規作成 by 川上
 */
class Tmfg21Controller extends BaseAspitMasterController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.5.24';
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
        //タブレット対応不可
        $this->AspitAuth->disableTablet();
        //スマートフォン対応不可
        $this->AspitAuth->disableSmartphone();

        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * 端数設定検索画面初期表示。
     *
     * URL:/ASPIT_BASE/food/master/tmfg21/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('端数設定検索画面初期表示');
        $this->logger->debug('Tmfg21Controller->index：端数設定検索画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13083, 1);

            //・変数初期化処理
            $dao = new Tmfg21Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            //-->店舗リストの存在チェック
            if (!$dao->selectExistTenpoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
            //-->FCｵｰﾅｰリストの存在チェック
            if (!$dao->selectExistFcOwnerList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, 'FCｵｰﾅｰ'));
                return;
            }
            //-->仕入先リストの存在チェック
            if (!$dao->selectExistShiiresakiList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業仕入先'));
                return;
            }
            //-->大分類リストの存在チェック
            if (!$dao->selectExistDaibunruiList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '大分類'));
                return;
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfg21', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_INSERT', 'tmfg21', 'loadLayerInsert');
            $this->addJsUrlParameter('URL_INSERT_RECORD', 'tmfg21', 'insertRecord');
            $this->addJsUrlParameter('URL_DELETE_RECORD', 'tmfg21', 'deleteRecord');


            //・画面固有View変数の初期化
            $this->set(compact(null, 'pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tmfg21Controller->index：端数設定検索画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 端数設定明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg21/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('端数設定明細画面HTML読み込み処理');
        $this->logger->debug('Tmfg21Controller->loadMeisai：端数設定明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'fcmode'         => $this->getFCMode(),
            'tenpoKubun'     => $this->getTenpoKubun(),
            'baseDate'       => $this->getBaseDate(),
        ];
        $dao = new Tmfg21Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];
//TODO  $createDateTimeは必要か？初回1ページ目などはどうやって判断するか？
        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・レコードを取得
            $this->logger->debug('Tmfg21Controller->loadMeisai：明細データを取得');
            $pagingData = $dao->selectSearchMeisai($pagingData, $requestData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfg21Controller->loadMeisai：端数設定明細画面HTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 端数設定登録レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg21/loadLayerInsert で呼ばれる。
     */
    public function loadLayerInsert()
    {
        $this->logger->operation('端数設定登録レイヤHTML読み込み処理');
        $this->logger->debug('Tmfg21Controller->loadLayerInsert：端数設定登録レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmfg21Dao($this);
        $requestData = $this->request->getData();
        $settingList = [];

        try {
            //画面表示に必要な情報の取得
            $settingList = $dao->selectSettingList($requestData);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmfg21Controller->loadLayerInsert：端数設定登録レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //デフォルト値
        $settingList += [
            '端数桁数'     => '1',
            '端数処理区分' => '1',
        ];

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'settingList', 'requestData'));
    }

    /**
     * 端数設定登録処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg21/insertRecord で呼ばれる。
     */
    public function insertRecord()
    {
        $this->logger->operation('端数設定登録処理');
        $this->logger->debug('Tmfg21Controller->insertRecord：端数設定登録処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfg21Dao($this);

        //・登録処理
        try {
            //・トランザクションテーブルへの登録
            //transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                return $dao->insertRecord($requestData, $updateDateTime);
            }, $dao->getConnectionNo());

            $this->logger->debug('Tmfg21Controller->insertRecord：端数設定登録処理成功');
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_INSERT_SUCCESSFUL);
        } catch (AspitException $e) {
            $this->logger->error('Tmfg21Controller->insertRecord：端数設定登録処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * 削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfg21/deleteRecord で呼ばれる。
     */
    public function deleteRecord()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Tmfg21Controller->deleteRecord：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfg21Dao($this);

        //・削除処理
        try {
            $this->transaction(function () use ($dao, $requestData) {
                return $dao->deleteRecord($requestData);
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfg21Controller->deleteRecord：削除処理', $e);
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
            //TODO: 詳細設計書に合わせて実装してください（詳細設計に記載がない場合、設計担当者に質問してください）
            //TODO: 企業ユーザログオンの場合、決算日を元に閉店基点日を求める以下のような実装も定番
            //$dao = new MKigyoDao($this);
            //try {
            //    $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            //} catch (AspitException $e) {
            //    $this->baseDate = '';
            //}
        }
        return $this->baseDate;
    }

    //endregion
}
