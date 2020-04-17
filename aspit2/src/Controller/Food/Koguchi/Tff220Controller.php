<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Koguchi;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKoguchiController;
use App\Controller\Food\Koguchi\Dao\Tff220Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「売上予算シミュレータ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/koguchi/tff220/ と対応。
 *
 * @category Controller
 * @version  Rev 20.1.7   No.19_016 売上予算シミュレーションの開発 新規作成 by 松尾
 */
class Tff220Controller extends BaseAspitKoguchiController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '20.4.17';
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
        $this->AspitAuth->disableTablet();
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }

    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tff220Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(6005, 0);

            //・変数初期化処理
            $dao = new Tff220Dao($this);
            $searchFormData = $this->request->getData();
            $searchFormData += [
                'requestFromTff160'      => '0',
                'tenpoPkey_fromTff160'   => '0',
                'tenpoName_fromTff160'   => '',
                'calculateYM_fromTff160' => '',
            ];
            $minYear = DateTimeUtility::modifySameDay('today', '-1 year')->format('Y');
            $maxYear = DateTimeUtility::modifySameDay('today', '+1 year')->format('Y');
            if ($searchFormData['requestFromTff160'] === '1') {
                //ポップアップ表示時、店舗名の取得
                $searchFormData['tenpoName_fromTff160'] = $dao->selectTenpoName($searchFormData);
            }

            //システム日付から月度を求め、次月度を予算算出月度の初期値とする。
            $defaultYM = DateTimeUtility::modifySameDay($dao->selectSystemGetsudo(), '+1 month')->format('Y/m');

            //・店舗マスタの存在チェック
            if (!$this->isTenpo()) {
                $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_GET_SEARCH_CRITERIA', 'tff220', 'getSearchCriteria');
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tff220', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_DUMMY_REQUEST', 'tff220', 'loadDummyRequest');
            $this->addJsUrlParameter('URL_DELETE_SIMULATOR_WORK_DATA', 'tff220', 'deleteSimulatorWorkData');
            $this->addJsUrlParameter('URL_UPDATE_YOSAN', 'tff220', 'updateYosan');

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'minYear', 'maxYear', 'defaultYM'));
        } catch (AspitException $e) {
            $this->logger->error('Tff220Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 企業店舗ごとに保存された検索条件取得処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/getSearchCriteria で呼ばれる。
     */
    public function getSearchCriteria()
    {
        $this->logger->operation('検索条件取得処理');
        $this->logger->debug('Tff220Controller->getSearchCriteria：検索条件取得処理');

        try {
            //・変数初期化処理
            $dao = new Tff220Dao($this);
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
            $requestData = $this->request->getData();
            $requestData += [
                'kigyoCode' => '0',
                'tenpoCode' => '0',
            ];
            if ($requestData['kigyoCode'] === '0' && $requestData['tenpoCode'] === '0') {
                $aspitSession = $this->getAspitSession();
                $requestData['kigyoCode'] = $aspitSession->workComCode();
                $requestData['tenpoCode'] .= $aspitSession->workBrcCode();
            }

            //・検索条件の取得
            $searchCriteria = $dao->selectSearchCriteria($requestData);
        } catch (AspitException $e) {
            $this->logger->error('Tff220Controller->getSearchCriteria：検索条件取得処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'searchCriteria'));
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tff220Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $resultCode = CODE_SUCCESSFUL;
        $requestData = $this->request->getData();
        $requestData += [
            'tenpoPkey'                   => '0',
            'outputMonthYosanDirectInput' => '0',
            'outputByDayOfWeek'           => '0',
            'outputByWeekdayAndHoliday'   => '0',
            'outputByDate'                => '0',
            'personalCostInputType'       => '0',
        ];
        $dao = new Tff220Dao($this);
        if ($requestData['tenpoPkey'] === '0') {
            //店舗ログオン時
            $aspitSession = $this->getAspitSession();
            $requestData['tenpoPkey'] = str_pad($aspitSession->workComCode(), 8, '0', STR_PAD_LEFT);
            $requestData['tenpoPkey'] .= str_pad($aspitSession->workBrcCode(), 4, '0', STR_PAD_LEFT);
        }

        try {
            //企業マスタデータと引継値からの導出値（開始日・終了日・日数）を求める
            $requestData += $dao->selectAdditionalData($requestData);

            //・前回検索から端数処理方法が変更されているかどうかの取得
            $isDifferentHasuShoriCriteria = $dao->selectIsDifferentHasuShoriCriteria($requestData);

            //・経費売上予算入力使用ユーザかどうか（Tff150からの遷移時、管理者ログオン時は判断不要）
            if ($this->getAspitSession()->logonUserType() !== UserType::ASPIT && $requestData['requestFromTff160'] !== '1') {
                $isUseInputYosan = $dao->selectIsUseInputYosan();
            } else {
                $isUseInputYosan = false;
            }

            //・詳細テーブル用のデータ取得処理（シミュレータ別）
            //月予算直接入力
            $temp = $dao->selectMonthYosanDirectInputData($requestData);
            $monthYosanDirectInputData = $temp['シミュレータデータ'];
            $existsMonthYosanDirectInputData = $temp['シミュレータ結果有無'];
            //曜日別
            $temp = $dao->selectDayOfWeekData($requestData, $monthYosanDirectInputData);
            $dayOfWeekData = $temp['シミュレータデータ'];
            $existsDayOfWeekData = $temp['シミュレータ結果有無'];
            //平日・週末
            $temp = $dao->selectWeekdayAndHolidayData($requestData);
            $weekdayAndHolidayData = $temp['シミュレータデータ'];
            $existsWeekdayAndHolidayData = $temp['シミュレータ結果有無'];
            //日別
            $temp = $dao->selectDateData($requestData);
            $dateData = $temp['シミュレータデータ'];
            $existsDateData = $temp['シミュレータ結果有無'];
            $calculateDateCount = $temp['予算算出月度日数'];

            //・月テーブル用のデータ取得処理
            $monthYosanData = $dao->selectMonthYosanData($requestData, strval($calculateDateCount));

            //・人件費概算入力表用のデータ取得処理
            $personalCostData = $dao->selectPersonalCostData($requestData);

            //・予算承認ステータスの取得
            $yosanShoninStatus = $dao->selectYosanShoninStatus($requestData);

            //・予算が申請済みかどうかによる表示メッセージの取得
            $tempConfirmedYosan = $dao->selectKingakuGetsudoUriageYosanF($requestData);
            if ($tempConfirmedYosan !== '') {
                $isConfirmed = true;
                $confirmedInformation = "当月度は予算更新済みです";
                $tempYosan = '';
                foreach ($monthYosanData['予算'] as $data) {
                    if ($data['採用フラグ'] === '1') {
                        $tempYosan = $data['売上予算'];
                    }
                }
                if ($tempConfirmedYosan !== $tempYosan) {
                    $confirmedInformation .= "\n予算確定後に一時保存されたデータを表示しています";
                }
            } else {
                $isConfirmed = false;
                $confirmedInformation = "当月度の予算は未申請です";
                if ($existsMonthYosanDirectInputData || $existsDayOfWeekData || $existsWeekdayAndHolidayData || $existsDateData) {
                    $confirmedInformation .= "\n一時保存されたデータを表示しています";
                }
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tff220Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'yosanShoninStatus', 'existsMonthYosanDirectInputData', 'existsDayOfWeekData', 'existsWeekdayAndHolidayData', 'existsDateData', 'isUseInputYosan',
            'monthYosanData', 'monthYosanDirectInputData', 'dayOfWeekData', 'weekdayAndHolidayData', 'dateData', 'calculateDateCount', 'personalCostData', 'isDifferentHasuShoriCriteria', 'isConfirmed', 'confirmedInformation'));
    }

    /**
     * データ入力中のセッションタイムアウト防止用。処理の中身は無し。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/loadDummyRequest で呼ばれる。
     */
    public function loadDummyRequest()
    {
        $resultCode = CODE_SUCCESSFUL;
        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode'));
    }

    /**
     * 一時保存・予算確定処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/updateYosan で呼ばれる。
     */
    public function updateYosan()
    {
        $this->logger->operation('一時保存・予算確定処理');
        $this->logger->debug('Tff220Controller->updateYosan：一時保存・予算確定処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'monthYosanDirectInput' => '0',
            'dayOfWeek'             => '0',
            'weekdayAndHoliday'     => '0',
            'date'                  => '0',
            'isConfirm'             => $requestData['confirmFlag'] === '1',
        ];
        $dao = new Tff220Dao($this);
        $usingUriageYosan = '0';
        $usingCustomerCount = '0';
        $resultCode = CODE_SUCCESSFUL;
        $resultMessage = $this->getResultMessage($requestData['usingSimulatorName'], $requestData['isConfirm'], $requestData['requestFromTff160'] === '1');

        //採用シミュレータIDの取得
        $requestData['simulatorList'] = [
            1 => 'monthYosanDirectInput',
            2 => 'dayOfWeek',
            3 => 'weekdayAndHoliday',
            4 => 'date',
        ];
        foreach ($requestData['simulatorList'] as $simulatorId => $simulatorName) {
            if ($requestData['usingSimulatorName'] === $simulatorName) {
                $requestData['usingSimulatorId'] = $simulatorId;
                $usingUriageYosan = $requestData["{$simulatorName}_getsudo_uriageYosan"];
                $usingCustomerCount = $requestData["{$simulatorName}_getsudo_customerCount"];
                break;
            }
        }


        try {
            //トランザクション処理
            $this->transaction(function () use ($dao, $requestData) {
                $updateDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //検索条件登録処理
                $dao->mergeSearchCriteria($requestData, $updateDateTime);
                //月度情報登録処理
                $dao->MergeGetsudoData($requestData, $updateDateTime);
                //詳細情報登録処理
                $dao->MergeDetailData($requestData, $updateDateTime);
                //備考登録処理
                if ($requestData['simulatorRemarks']) {
                    $dao->MergeRemarks($requestData, $updateDateTime);
                }
                //人件費概算登録処理
                if ($requestData['viewPersonalCostTable'] === '1') {
                    $dao->MergePersonalCostData($requestData, $updateDateTime);
                }
                if ($requestData['isConfirm']) {
                    //予算登録処理
                    $dao->MergeYosanData($requestData, $updateDateTime);
                }
            }, $dao->getConnectionNo());
        } catch (AspitException $e) {
            $this->logger->error('Tff220Controller->updateYosan：一時保存・予算確定処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'usingUriageYosan', 'usingCustomerCount'));
    }

    /**
     * 処理完了メッセージの生成（正常系のみ）。
     *
     * @param string $usingSimulatorName  採用シミュレータ名
     * @param bool   $isConfirm           予算確定時True
     * @param bool   $isRequestFromTff160 遷移元がTff160(経費売上予算入力)である場合True
     * @return string 完了メッセージ
     */
    private function getResultMessage(string $usingSimulatorName, bool $isConfirm, bool $isRequestFromTff160): string
    {
        //シミュレータ名
        switch ($usingSimulatorName) {
            case 'monthYosanDirectInput':
                $resultMessage = '【月予算から曜日別に割り振り】';
                break;
            case 'dayOfWeek':
                $resultMessage = '【曜日別予算を積み上げ】';
                break;
            case 'weekdayAndHoliday':
                $resultMessage = '【平日・週末別予算を積み上げ】';
                break;
            default:
                $resultMessage = '【日別予算を積み上げ】';
        }
        //完了メッセージ
        if ($isConfirm) {
            //予算確定
            $resultMessage .= "で予算が適用されました。\n";
            $resultMessage .= '更新が完了しました。';
        } else {
            //一時保存（Tff160からポップアップの場合もこっち）
            if ($isRequestFromTff160) {
                $resultMessage .= "で予算が反映されました。\n";
                $resultMessage .= '予算を申請する場合は、経費売上予算入力画面より行ってください。';
            } else {
                $resultMessage .= "で予算が一時保存されました。\n";
                $resultMessage .= '予算を確定する場合は、本画面で確定してください。';
            }
        }
        return $resultMessage;
    }

    /**
     * シミュレータ結果ワーク削除処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff220/deleteSimulatorWorkData で呼ばれる。
     */
    public function deleteSimulatorWorkData()
    {
        $this->logger->operation('削除処理');
        $this->logger->debug('Tff220Controller->deleteSimulatorWorkData：削除処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tff220Dao($this);
        $requestData = $this->request->getData();

        //・削除処理
        try {
            $this->transaction(function () use ($dao, $requestData) {
                $dao->deleteSimulatorData($requestData);
            }, $dao->getConnectionNo());
            //削除成功
            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = $this->getMessage(CODE_DELETE_SUCCESSFUL);
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('Tff220Controller->deleteSimulatorWorkData：削除処理', $e);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        return parent::beforeRender($event);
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
