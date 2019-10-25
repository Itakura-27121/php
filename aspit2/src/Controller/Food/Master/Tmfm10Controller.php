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
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\Master\Dao\Tmfm10Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「タイムレコーダーメッセージマスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmfm10/ と対応。
 *
 * @category Controller
 * @version  Rev 19.3.11  No.17_089 勤怠大改修PJ_3次（s-682） 新規作成 by 吉村み
 */
class Tmfm10Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '19.3.11';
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
     * URL:/ASPIT_BASE/food/master/tmfm10/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('「タイムレコーダーメッセージマスタ」画面初期表示');
        $this->logger->debug('Tmfm10Controller->index：検索画面');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(13071, 0);

            //・変数初期化処理
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $now = date_create_immutable('now')->format(DateTimeUtility::DATE);
            $searchFormData = [
                'pageLimit' => self::PAGE_LIMIT_DEFAULT,
                'now'       => $now,
                'minYear'   => date_create_immutable($now)->modify('-2 year')->format('Y'),
                'maxYear'   => date_create_immutable($now)->modify('+1 year')->format('Y'),
            ];
            $dao = new Tmfm10Dao($this);
            //必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            //企業リストの存在チェック
            $selectboxKigyoDao = new SelectboxKigyoDao($this);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
            //店舗リストの存在チェック
            $selectboxTenpoDao = new SelectboxTenpoDao($this);
            if (!$selectboxTenpoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }
            //[M_勤怠基本]の存在チェック
            $existKintaiMaster = $dao->selectExistKintaiMaster($this->getWorkComCode());
            if (!$existKintaiMaster) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
                return;
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tmfm10', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_LAYER_MESSAGE_SETTING', 'tmfm10', 'loadLayerMessageSetting');
            $this->addJsUrlParameter('URL_LOAD_LAYER_MESSAGE_SETTING_MEISAI', 'tmfm10', 'loadLayerMessageSettingMeisai');
            $this->addJsUrlParameter('URL_UPDATE_MESSAGE_SETTING', 'tmfm10', 'updateMessageSetting');
            $this->addJsUrlParameter('URL_DELETE_MESSAGE_SETTING', 'tmfm10', 'deleteMessageSetting');
            $this->addJsStringParameter('MIN_YEAR', $searchFormData['minYear']);
            $this->addJsStringParameter('MAX_YEAR', $searchFormData['maxYear']);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('Tmfm10Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm10/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細表示処理');
        $this->logger->debug('Tmfm10Controller->loadMeisai：明細表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime' => '',
                'tenpo'          => ['0'],
            ];
        $dao = new Tmfm10Dao($this);
        $pagingData = new PagingItem();
        //SQL用に文字列を配列にする
        if (!is_array($meisaiFormData['tenpo'])) {
            $meisaiFormData['tenpo'] = explode(',', $meisaiFormData['tenpo']);
        }
        if ($meisaiFormData['createDateTime'] === '') {
            $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
            //初回は１ページ目を表示
            $pagingData->limit = (int)$meisaiFormData['pageLimit'];
            $pagingData->page = 1;
        } else {
            //指定ページへのページネーション
            $pagingData->limit = (int)$meisaiFormData['limit'];
            $pagingData->page = (int)$meisaiFormData['page'];
        }
        try {
            //メッセージ一覧取得処理
            $this->logger->debug('Tmfm10Controller->loadMeisai：メッセージ一覧取得処理');
            $pagingData = $dao->selectMessagePagingItem($meisaiFormData, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
                $tempPagingData = $pagingData->data;
                $current = date_create_immutable('now')->format(DateTimeUtility::DATE);
                $tempData = [];
                foreach ($tempPagingData as $row) {
                    $temp = [];
                    $temp['企業CD'] = $row['企業CD'];
                    $temp['店舗CD'] = $row['店舗CD'];
                    $temp['ﾒｯｾｰｼﾞCD'] = $row['ﾒｯｾｰｼﾞCD'];
                    if ($row['掲載期間From'] <= $current && $current <= $row['掲載期間To']) {
                        $temp['掲載'] = '掲載中';
                    } elseif ($current > $row['掲載期間To']) {
                        $temp['掲載'] = '掲載終了';
                    } else {
                        $temp['掲載'] = '';
                    }
                    $temp['店舗名'] = $row['店舗名称'];
                    if ($row['他店舗件数'] !== '0') {
                        $temp['店舗名'] .= ' 他' . $row['他店舗件数'] . '店舗';
                    }
                    $temp['メッセージ'] = $row['ﾒｯｾｰｼﾞ'];
                    $temp['掲載期間'] = $row['掲載期間From'] . ' ～ ' . ($row['掲載期間To'] === '9999/99/99' ? '' : $row['掲載期間To']);
                    if ($this->getWorkBrcCode() === $row['登録店舗CD']) {
                        //本部、店舗ともに自店が登録したメッセージのみ編集可
                        $temp['操作フラグ'] = true;
                    } else {
                        $temp['操作フラグ'] = false;
                    }
                    $tempData[] = $temp;
                }
                $pagingData->data = $tempData;
                //hidden値用に配列を文字列にする
                if (is_array($meisaiFormData['tenpo'])) {
                    $meisaiFormData['tenpo'] = implode(',', $meisaiFormData['tenpo']);
                }
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData', 'meisaiFormData'));
    }

    /**
     * タイムレコーダーメッセージ設定レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm10/loadLayerMessageSetting で呼ばれる。
     */
    public function loadLayerMessageSetting()
    {
        $this->logger->operation('タイムレコーダーメッセージ設定レイヤ表示処理');
        $this->logger->debug('Tmfm10Controller->loadLayerMessageSetting：タイムレコーダーメッセージ設定レイヤ表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $now = date_create_immutable('now')->format(DateTimeUtility::DATE);
        $requestData = $this->request->getData()
            + [
                'minYear'     => date_create_immutable($now)->modify('-2 year')->format('Y'),
                'maxYear'     => date_create_immutable($now)->modify('+1 year')->format('Y'),
                'kigyoCode'   => $this->getWorkComCode(),
                'tenpoCode'   => '',
                'messageCode' => '',
            ];
        $dao = new Tmfm10Dao($this);
        $resultCode = CODE_SUCCESSFUL;
        if ($requestData['messageCode'] === '') {
            //新規登録
            $requestData['isInsert'] = true;
            $requestData['viewingPeriodFrom'] = $now;
            $requestData['viewingPeriodTo'] = '';
            $requestData['timeRecorderMessage'] = '';
        } else {
            //編集
            $requestData['isInsert'] = false;
            try {
                try {
                    //[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]取得処理
                    $this->logger->debug('Tmfm10Controller->loadLayerMessageSetting：[M_ﾀｲﾑﾚｺｰﾀﾞｰﾒｯｾｰｼﾞ]取得処理');
                    $timeRecorderMessageMaster = $dao->selectTimeRecorderMessageMaster($requestData['kigyoCode'], $requestData['messageCode']);
                    $requestData['viewingPeriodFrom'] = $timeRecorderMessageMaster['掲載期間From'];
                    $requestData['viewingPeriodTo'] = $timeRecorderMessageMaster['掲載期間To'] === '9999/99/99' ? '' : $timeRecorderMessageMaster['掲載期間To'];
                    $requestData['timeRecorderMessage'] = $timeRecorderMessageMaster['ﾒｯｾｰｼﾞ'];
                } catch (AspitNoRecordException $e) {
                    $resultCode = $e->getCode();
                }
            } catch (AspitException $e) {
                $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            }
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData'));
    }

    /**
     * 明細表示処理（タイムレコーダーメッセージ設定レイヤ）。
     *
     * URL:/ASPIT_BASE/food/master/tmfm10/loadLayerMessageSettingMeisai で呼ばれる。
     */
    public function loadLayerMessageSettingMeisai()
    {
        $this->logger->operation('明細表示処理（タイムレコーダーメッセージ設定レイヤ）');
        $this->logger->debug('Tmfm10Controller->loadLayerMessageSettingMeisai：明細表示処理（タイムレコーダーメッセージ設定レイヤ）：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'fcmode'     => FcMode::NORMAL,
                'tenpoKubun' => $this->getTenpoKubun(),
                'baseDate'   => $this->getBaseDate(),
                'kigyoCode'  => 0,
            ];
        if ($meisaiFormData['messageCode'] === '') {
            $meisaiFormData['messageCode'] = '0';
        }
        if (!isset($meisaiFormData['tenpoCodeTo'])) {
            $meisaiFormData['tenpoCodeTo'] = $meisaiFormData['tenpoCodeFrom'];
        }
        $dao = new Tmfm10Dao($this);
        try {
            //店舗データ取得処理
            $this->logger->debug('Tmfm10Controller->loadLayerMessageSettingMeisai：店舗データ取得処理');
            $tenpoDataList = $dao->selectTenpoDataList($meisaiFormData);
            if ($tenpoDataList) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('tenpoDataList', 'resultCode'));
    }

    /**
     * タイムレコーダーメッセージ設定更新処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm10/updateMessageSetting で呼ばれる。
     */
    public function updateMessageSetting()
    {
        $this->logger->operation('タイムレコーダーメッセージ設定更新処理');
        $this->logger->debug('Tmfm10Controller->updateMessageSetting：タイムレコーダーメッセージ設定更新処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        if ($requestData['viewingPeriodTo_messageSetting'] === '') {
            $requestData['viewingPeriodTo_messageSetting'] = '9999/99/99';
        }
        $dao = new Tmfm10Dao($this);

        //・更新処理
        try {
            $this->transaction(function () use ($dao, $requestData) {
                $dao->updateMessageSetting($requestData);
            }, $dao->getConnectionNo());
            //更新成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfm10Controller->updateMessageSetting：タイムレコーダーメッセージ設定更新処理', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * タイムレコーダーメッセージ設定削除処理。
     *
     * URL:/ASPIT_BASE/food/master/tmfm10/deleteMessageSetting で呼ばれる。
     */
    public function deleteMessageSetting()
    {
        $this->logger->operation('タイムレコーダーメッセージ設定削除処理');
        $this->logger->debug('Tmfm10Controller->deleteMessageSetting：タイムレコーダーメッセージ設定削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tmfm10Dao($this);

        //・削除処理
        try {
            $this->transaction(function () use ($dao, $requestData) {
                $dao->deleteMessageSetting($requestData);
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tmfm10Controller->deleteMessageSetting：タイムレコーダーメッセージ設定削除処理', $e);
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