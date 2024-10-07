<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kintai;

//インポート
use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\Kintai\KintaiCommonResultCode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\Food\Kintai\KintaiCommonResult;
use App\Common\Item\Food\Kintai\PersonalCostCriteria;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKintaiController;
use App\Controller\Food\Kintai\Dao\Tbf370Dao;
use App\Controller\Food\Kintai\Dao\Tbf370StandardDao;
use Cake\Core\Configure;


/**
 * 「勤怠承認」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kintai/tbf370/ と対応。
 *
 * @category Controller
 * @version  Rev 21.10.4  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 * @version  Rev 23.11.15 V2A9-512 時間外計算機能の機能向上（s-1216）・help-9399 勤怠承認が反映しない件 の対応 by 吉村
 * @version  Rev 24.2.20  V2A9-496 応援データを考慮した勤怠承認機能の改修（s-1227） by 横尾
 * @version  Rev 24.6.17  V2A9-1012 休暇申請承認時の勤怠データ更新仕様改修（s-1311） by 白水
 * @version  Rev 24.8.26  V2A9-1021 バッチ起動連携時のリトライ処理追加（s-1317） by 松本
 */
class Tbf370Controller extends BaseAspitKintaiController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.8.26';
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
        $this->AspitAuth->disableSmartphone();
        if ($this->isPopupRequest()) {
            $this->setIsPopup();
        }
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf370/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tbf370Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(2017, 0);

            //・変数初期化処理
            $dao = new Tbf370Dao($this);
            $searchFormData = [
                'pageLimit'  => self::PAGE_LIMIT_DEFAULT,
                'targetDate' => date_create_immutable()->format(DateTimeUtility::DATE),
                'targetYm'   => date_create_immutable()->format('Y/m'),
                'fcMode'     => $this->getFCMode(),
            ];
            $retryMaxCount = Configure::read('Aspit.inner.retry.kickExeKintai2Batch.maxCount');

            //・勤怠基本マスタの存在チェック
            if (!$dao->selectExistKintaiMasterWithFcMode($this->getFCMode(), $this->getBaseDate(), $this->getWorkComCode())) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
                return;
            }

            //・勤怠基本マスタの勤怠申請使用フラグをチェック
            if (!$dao->selectExistKintaiApplicationUse($this->getFCMode(), $this->getBaseDate(), $this->getWorkComCode())) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '勤怠基本マスタで勤怠申請を使用しない設定となっています。本画面は利用できません。');
                return;
            }

            //・店舗マスタの存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if (!$this->isTenpo()) {
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }

            //・部署マスタの存在チェック
            if (!$dao->selectExistBushoList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '部署'));
                return;
            }

            //・対象期間の初期値を取得する。
            $kintaiMaster = $dao->selectKintaiMaster($this->getWorkComCode(), $this->getWorkBrcCode());
            $searchFormData['targetDate'] = $dao->selectDefaultDateByKintaiMaster($kintaiMaster);
            $searchFormData['targetYm'] = $this->getGetsudo($searchFormData['targetDate'], $kintaiMaster->getByColName('締日'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞ'));

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tbf370', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tbf370', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DETAIL', 'tbf370', 'loadLayerDetail');
            $this->addJsUrlParameter('URL_UPDATE_APPROVE', 'tbf370', 'updateApprove');
            $this->addJsUrlParameter('URL_WAIT_APPROVE', 'tbf370', 'waitApprove');
            $this->addJsUrlParameter('URL_UPDATE_REJECT', 'tbf370', 'updateReject');
            $this->addJsNumberParameter('RETRY_MAX_COUNT', in_array($retryMaxCount, range(0, 10), true) ? $retryMaxCount : 3);

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData'));
        } catch (AspitException $e) {
            $this->logger->error('Tbf370Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf370/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tbf370Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + [
                'createDateTime'    => '',
                'pageLimit'         => '15',
                'approvalFilter'    => '0',
                'status_unapproved' => '0',
                'status_approved'   => '0',
                'status_rejected'   => '0',
                'targetRangeKubun'  => '1',
                'targetDateRange'   => '1',
                'targetDateFrom'    => '',
                'targetDateTo'      => '',
                'targetYmFrom'      => '',
                'targetYmTo'        => '',
                'tenpo'             => '',
                'busho'             => '',
                'employeeKubun'     => '2',
                'employeeCode'      => '',
                'sortOrder'         => '0',
                'fcmode'            => $this->getFCMode(),
                'baseDate'          => $this->getBaseDate(),
            ];
        $dao = new Tbf370Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;
                if ($requestData['targetRangeKubun'] == '1') {
                    //検索条件が月度の場合、日付を求める
                    $kintaiMaster = $dao->selectKintaiMaster($this->getWorkComCode(), $this->getWorkBrcCode());
                    $getsudoDate = $this->getGetsudoDate($requestData['targetYmFrom'], $kintaiMaster->getByColName('締日'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞ'));
                    $getsudoDatePA = $this->getGetsudoDate($requestData['targetYmFrom'], $kintaiMaster->getByColName('締日PA'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞPA'));
                    $requestData['targetDateFrom'] = $getsudoDate['from'];
                    $requestData['targetDatePAFrom'] = $getsudoDatePA['from'];
                    if ($requestData['targetDateRange'] == '2') {
                        $getsudoDate = $this->getGetsudoDate($requestData['targetYmTo'], $kintaiMaster->getByColName('締日'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞ'));
                        $getsudoDatePA = $this->getGetsudoDate($requestData['targetYmTo'], $kintaiMaster->getByColName('締日PA'), $kintaiMaster->getByColName('月度ﾌﾗｸﾞPA'));
                    }
                    $requestData['targetDateTo'] = $getsudoDate['to'];
                    $requestData['targetDatePATo'] = $getsudoDatePA['to'];
                } else {
                    if ($requestData['targetDateRange'] == '1') {
                        //単日の場合、対象期間TO＝対象期間FROM
                        $requestData['targetDateTo'] = $requestData['targetDateFrom'];
                    }
                    $requestData['targetDatePAFrom'] = $requestData['targetDateFrom'];
                    $requestData['targetDatePATo'] = $requestData['targetDateTo'];
                }
                if (is_array($requestData['tenpo'])) {
                    $requestData['tenpo'] = implode(',', $requestData['tenpo']);
                }
                if (is_array($requestData['busho'])) {
                    $requestData['busho'] = implode(',', $requestData['busho']);
                }
                if ($this->isTenpo()) {
                    $requestData['tenpo'] = sprintf('%08d%04d', $this->getWorkComCode(), $this->getWorkBrcCode());
                }

                //・ワークデータを登録
                $this->logger->debug('Tbf370Controller->loadMeisai：[WTB_勤怠承認]ワークデータ登録');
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
            $this->logger->debug('Tbf370Controller->loadMeisai：[WTB_勤怠承認]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbf370Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
    }

    /**
     * 詳細情報レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf370/loadLayerDetail で呼ばれる。
     */
    public function loadLayerDetail()
    {
        $this->logger->operation('詳細情報レイヤHTML読み込み処理');
        $this->logger->debug('Tbf370Controller->loadLayerDetail：詳細情報レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tbf370Dao($this);
        $requestData = $this->request->getData() + ['createDateTime' => '', 'rowNumber' => ''];
        $summary = [];
        $actualResultList = [];
        $applyDataList = [];

        try {
            //申請の概要情報取得
            $summary = $dao->selectSearchMeisaiRow($requestData['createDateTime'], $requestData['rowNumber']);
            if (!$summary) {
                //・申請データが存在しない場合
                $resultCode = CODE_NO_RECORD;
                $resultMessage = 'この申請は既に取り消されています。';
            } else {
                //申請の実績情報取得
                $actualResultList = $dao->selectActualResultList($summary);
                if ($actualResultList) {
                    $summary['実績_勤務区分'] = $actualResultList[0]['勤務区分'];
                    $summary['実績_勤務区分名称'] = $actualResultList[0]['勤務区分名称'];
                    if ($actualResultList[0]['勤務区分種別'] === '1') {
                        $actualResultList = [];
                    }
                } else {
                    $summary['実績_勤務区分'] = '2';
                    $summary['実績_勤務区分名称'] = '公休';
                }
                //申請の詳細情報取得
                $applyDataList = $dao->selectApplyDataList($summary, $actualResultList);
                if ($applyDataList) {
                    $summary['申請_勤務区分'] = $applyDataList[0]['勤務区分'];
                    $summary['申請_勤務区分名称'] = $applyDataList[0]['勤務区分名称'];
                    $summary['却下理由'] = $applyDataList[0]['却下理由'];
                    if ($applyDataList[0]['勤務区分種別'] === '1') {
                        $applyDataList = [];
                    }
                } else {
                    $summary['申請_勤務区分'] = '2';
                    $summary['申請_勤務区分名称'] = '公休';
                }
                $summary['申請_勤務区分class'] = 'cell-criteria-field';
                if ($summary['実績_勤務区分'] !== $summary['申請_勤務区分']) {
                    $summary['申請_勤務区分class'] .= ' different';
                }

                if ($summary['承認ステータス名称'] === '未承認') {
                    $summary['editable'] = true;
                    $summary['却下理由'] = '';
                } else {
                    $summary['editable'] = false;
                }
                if ($summary['editable']) {
                    if ($this->isTenpo()) {
                        if (!$dao->isEnabledTenpoApprove($summary['企業CD'], $summary['社員CD'])) {
                            //承認権限無し
                            $summary['editable'] = false;
                        }
                    }
                }
                if ($summary['editable']) {
                    if ($summary['年月日'] <= $dao->selectKintaiShimeDate($summary['企業CD'], $summary['店舗CD'], $summary['社員区分'])) {
                        //勤怠締済
                        $summary['editable'] = false;
                    }
                }
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tbf370Controller->loadLayerDetail：詳細情報レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'requestData', 'summary', 'actualResultList', 'applyDataList'));
    }

    /**
     * 承認処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf370/updateApprove で呼ばれる。
     */
    public function updateApprove()
    {
        $this->logger->operation('承認処理');
        $this->logger->debug('Tbf370Controller->updateApprove：承認処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => '', 'rowNumber' => '', 'retryCount' => 0];
        $createDateTime = $requestData['createDateTime'];
        $rowNumber = $requestData['rowNumber'];
        $shoriId = '';
        $batchId = '';
        $updateKintaiDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
        $dao = new Tbf370Dao($this);

        try {
            //・申請の概要情報取得
            $summary = $dao->selectSearchMeisaiRow($createDateTime, $rowNumber);
            if (!$summary) {
                //・申請データが存在しない場合
                $resultCode = CODE_NO_RECORD;
                $resultMessage = 'この申請は既に取り消されています。';
            } else {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
                //・承認可否チェック
                if (!$dao->selectExistShainBelongToKigyo($summary)) {
                    //・猶予期間を考慮して日付が入社前、または退社後である場合ＮＧ
                    $resultCode = CODE_FOOD_DISABLED_TO_APPROVE_NOT_SHAIN;
                    $resultMessage = getAspitMessage(CODE_FOOD_DISABLED_TO_APPROVE_NOT_SHAIN);
                } elseif (!$dao->selectExistAllApplyOuenSource($summary)) {
                    //・申請後に応援情報が更新されている場合ＮＧ
                    $resultCode = CODE_FOOD_DISABLED_TO_APPROVE_OUEN_UPDATED;
                    $resultMessage = getAspitMessage(CODE_FOOD_DISABLED_TO_APPROVE_OUEN_UPDATED);
                } elseif ($dao->selectExistCalculating($summary)) {
                    //・人件費計算処理中の場合ＮＧ（※しばらく待っての再実行可）
                    $resultCode = CODE_FOOD_DISABLED_TO_APPROVE_CALCLATING;
                    $resultMessage = getAspitMessage(CODE_FOOD_DISABLED_TO_APPROVE_CALCLATING);
                }
                if ($resultCode === CODE_SUCCESSFUL) {
                    //・[B_勤怠実績F]および、[B_応援実績F]のレコードを[WTB_勤怠実績_勤怠申請承認時履歴]および[WTB_応援実績_勤怠申請承認時履歴]に登録
                    $dao->insertWorkHistoryFromActualResult($summary, $updateKintaiDateTime);
                    //・申請情報を[WB_勤怠実績ﾃﾞｰﾀ更新F]へ登録
                    $dao->insertWBKintaiUpdateTable($summary, $updateKintaiDateTime);
                    //勤怠共通更新処理
                    $kintaiDao = new KintaiDao($this);
                    $criteria = new PersonalCostCriteria([
                        'createDateTime' => $updateKintaiDateTime,
                        'kigyoCode'      => $summary['企業CD'],
                        'shainCode'      => $summary['社員CD'],
                        'nengappi'       => $summary['年月日'],
                        'exeStartKubun'  => PersonalCostCriteria::EXE_START_KUBUN_KINTAI
                    ]);
                    if ($requestData['retryCount'] > 0) {
                        //実際のリトライの制御はJS側で行う
                        $this->logger->debug("バッチ起動リトライ{$requestData['retryCount']}回目");
                    }
                    $result = $this->kickExeKintai2Batch($kintaiDao, $criteria);
                    $shoriId = $result['shoriId'];
                    $batchId = $result['batchId'];
                    $resultCode = $result['resultCode'];
                    if ($resultCode === CODE_SUCCESSFUL) {
                        $this->logger->debug('Tbf370Controller->updateApprove：承認処理起動成功');
                    }
                }
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbf370Controller->updateApprove：承認処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response = $this->response->withType('application/json');
        $this->set(compact('resultCode', 'resultMessage', 'shoriId', 'batchId', 'createDateTime', 'rowNumber', 'updateKintaiDateTime'));
    }

    /**
     * 承認待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf370/waitApprove で呼ばれる。
     */
    public function waitApprove()
    {
        $this->logger->operation('承認待ち合わせ処理');
        $this->logger->debug('Tbf370Controller->waitApprove：承認待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['shoriId' => '', 'batchId' => '', 'createDateTime' => '', 'rowNumber' => '', 'updateKintaiDateTime' => ''];
        $dao = new Tbf370Dao($this);
        $status = LStatusCode::NG;

        //・バッチ処理終了確認
        $result = $this->waitBatchFinish(new KintaiDao($this), $requestData['shoriId'], $requestData['batchId']);
        if ($result['finishFlag']) {
            //処理終了
            /* @var KintaiCommonResult $kintaiResult */
            $kintaiResult = $result['kintaiResult'];

            $resultCode = $kintaiResult->getResultCode();
            switch ($resultCode) {
                case KintaiCommonResultCode::FINISH:
                    //正常終了した場合
                    try {
                        //・トランザクションテーブルの更新
                        $summary = $this->transaction(function () use ($dao, $requestData) {
                            //[WTB_勤怠実績_勤怠申請承認時履歴]および、[WTB_応援実績_勤怠申請承認時履歴]のレコードを[B_勤怠実績_勤怠申請承認時履歴]および[B_応援実績_勤怠申請承認時履歴]に登録
                            $dao->insertHistoryFromWorkHistory($requestData['updateKintaiDateTime']);
                            //申請情報のステータスを更新
                            $summary = $dao->selectSearchMeisaiRow($requestData['createDateTime'], $requestData['rowNumber']);
                            $dao->updateApproveStatus($requestData['createDateTime'], $requestData['rowNumber'], $summary, $requestData['updateKintaiDateTime']);
                            return $summary;
                        }, $dao->getConnectionNo());

                        $this->callFcm($summary, 'approve');

                        $this->logger->debug('Tbf370Controller->waitApprove：承認処理成功');
                        $resultCode = CODE_SUCCESSFUL;
                        $resultMessage = '申請を承認しました。';
                        $status = LStatusCode::SUCCESSFUL;
                    } catch (AspitException $e) {
                        $this->logger->error('Tbf370Controller->waitApprove：承認待ち合わせ処理・正常終了後の後処理エラー', $e);
                        $resultCode = $e->getCode();
                        $resultMessage = $e->getMessage();
                    }
                    break;
                case KintaiCommonResultCode::ERROR_LACK_PAID_VACATION:
                    //有休残日数不足
                    $resultMessage = "有休日数が不足しているため、承認できません。";
                    break;
                case KintaiCommonResultCode::ERROR_KEY_DUPLICATE:
                    //「同一社員、年月日」でシフトがかぶる場合
                    $resultMessage = "シフト重複のため処理できません。";
                    break;
                case KintaiCommonResultCode::ERROR_SHIME_FINISH:
                    //勤怠締済みの場合
                    $resultMessage = "勤怠締済のため、承認できません。";
                    break;
                case KintaiCommonResultCode::ERROR_OUEN_TIME_DUPLICATE:
                    //複数の応援データの時間範囲がかぶる場合
                    $resultMessage = $this->getMessage(CODE_FOOD_VALIDATE_OVERLAP_OUEN);
                    break;
                case KintaiCommonResultCode::ERROR_CHECK_FINISH:
                    //確認締済みの場合
                    $resultMessage = "勤怠確認済みのため処理できません。";
                    break;
                case KintaiCommonResultCode::ERROR_CAN_NOT_MERGE:
                    //打刻反映不可（マージできない）の場合
                    $resultMessage = "打刻マージエラーのため処理できません。";
                    break;
                case KintaiCommonResultCode::ERROR_DATABASE:
                    //DBエラーの場合
                    $resultMessage = $this->getMessage(CODE_SQL_TIMEOUT);
                    break;
                default:
                    //その他エラー
                    $resultMessage = $this->getMessage(CODE_DB_ERROR);
                    break;
            }
        } else {
            //待ち合わせ続行
            $resultCode = $result['resultCode'];
            $resultMessage = '';
            $status = LStatusCode::STATUS_1;
        }

        //・JSON形式で結果返却
        $this->response = $this->response->withType('application/json');
        $this->set($requestData + compact('resultCode', 'resultMessage', 'status'));
    }


    /**
     * 却下処理。
     *
     * URL:/ASPIT_BASE/food/kintai/tbf370/updateReject で呼ばれる。
     */
    public function updateReject()
    {
        $this->logger->operation('却下処理');
        $this->logger->debug('Tbf370Controller->updateReject：却下処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData() + ['createDateTime' => '', 'rowNumber' => '', 'reason' => ''];
        $dao = new Tbf370Dao($this);

        //・更新処理
        try {
            //申請の概要情報取得
            $summary = $dao->selectSearchMeisaiRow($requestData['createDateTime'], $requestData['rowNumber']);
            if (!$summary) {
                //・申請データが存在しない場合
                $resultCode = CODE_NO_RECORD;
                $resultMessage = 'この申請は既に取り消されています。';
            } else {
                //・トランザクションテーブルの更新
                $this->transaction(function () use ($dao, $requestData, $summary) {
                    $createDateTime = $requestData['createDateTime'];
                    $rowNumber = $requestData['rowNumber'];
                    $reason = $requestData['reason'];
                    $updateDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                    //[B_勤怠実績F]および、[B_応援実績F]のレコードを[B_勤怠実績_勤怠申請承認時履歴]および[B_応援実績_勤怠申請承認時履歴]に登録
                    $dao->insertHistoryFromActualResult($summary);

                    //申請情報のステータスを更新
                    $dao->updateRejectStatus($createDateTime, $rowNumber, $summary, $reason, $updateDateTime);
                }, $dao->getConnectionNo());

                $this->callFcm($summary, 'reject');

                $this->logger->debug('Tbf370Controller->updateReject：却下処理成功');
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '申請を却下しました。';
            }
        } catch (AspitException $e) {
            $this->logger->error('Tbf370Controller->updateReject：却下処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response = $this->response->withType('application/json');
        $this->set(compact('resultCode', 'resultMessage'));
    }

    /**
     * FCMへの通知リクエスト。
     *
     * @param array  $summary 申請の概要情報
     * @param string $type    'approve' or 'reject'
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function callFcm(array $summary, string $type)
    {
        $dao = new Tbf370StandardDao($this);
        $notifyKey = date_create()->format(DateTimeUtility::TIME_STRING_FORMAT) . 'tbf370' . $this->getAspitSession()->aspitId();
        $fcmToken = $dao->selectFcmToken($summary);
        if ($fcmToken) {
            $md = date_create($summary['年月日'])->format('m/d');
            switch ($type) {
                case 'approve':
                    $title = '勤怠申請が承認されました。';
                    $messageBody = $md . 'の勤怠申請が承認されました。';
                    break;
                case 'reject':
                    $title = '勤怠申請が却下されました。';
                    $messageBody = $md . 'の勤怠申請が却下されました。';
                    break;
                default:
                    $title = '';
                    $messageBody = '';
                    break;
            }
            $dao->insertZFcmNotifyMessage($notifyKey, $title, $messageBody, $fcmToken);//バッチ起動 「C:\SRC\BatchFcm\bin\BatchFcm.bat 通知キー」
            $command = AspitPath::getPathOfBatchFcmBat() . ' ' . $notifyKey;
            $result = $this->requestBatchCommand($command);
            if ($result['resultCode'] === CODE_SUCCESSFUL) {
                $this->logger->debug('Tbf370Controller->callFcm：通知リクエスト送信：' . $type);
            } else {
                $this->logger->error('Tbf370Controller->callFcm：通知リクエストエラー：' . $type);
            }
        }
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
            $dao = new MKigyoDao($this);
            try {
                $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
            } catch (AspitException $e) {
                $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            }
        }
        return $this->baseDate;
    }

    //endregion
}
