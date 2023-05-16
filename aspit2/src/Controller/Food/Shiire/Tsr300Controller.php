<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire;

//インポート
use App\Common\Dao\Food\Juchu\JuchuDao;
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\KigyoTenpoSelection;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Item\AspitSession;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;
use App\Controller\Food\Api\Dao\SelectboxKigyoDao;
use App\Controller\Food\Api\Dao\SelectboxShiiresakiDao;
use App\Controller\Food\Api\Dao\SelectboxTenpoDao;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitShiireController;
use App\Controller\Food\Shiire\Dao\Tsr300Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「検収記録表」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/shiire/tsr300/ と対応。
 *
 * @category Controller
 * @version  Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 * @version  Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 */
class Tsr300Controller extends BaseAspitShiireController
{
    /** 画面Revision。 */
    const REVISION = '23.5.16';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /** バッチ待機秒数 */
    const BATCH_DELAY = 2;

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
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr300/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {

        $this->logger->debug('「検収記録表」画面初期表示');
        $this->logger->debug('Tsr300Controller->index：検索画面');
        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(18011, 0);

            //・変数初期化処理
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $now = date_create_immutable('now');
            $getsudoDate = $this->getGetsudoDateByDate($now->format(DateTimeUtility::DATE), '99');
            $maxYear = $now->modify('+1 year')->format('Y');
            $minYear = $now->modify('-2 year')->format('Y');
            $aspitSession = new AspitSession($this->request->session());
            $workUserType = $aspitSession->workUserType();
            $juchuDao = new JuchuDao($this);

            $searchFormData = [
                'pageLimit'                  => self::PAGE_LIMIT_DEFAULT,
                'targetRangeDateFrom'        => $getsudoDate['from'],
                'targetRangeDateTo'          => $getsudoDate['to'],
                'targetDate'                 => $now->format(DateTimeUtility::DATE),
                'fcmode'                     => $this->getFCMode(),
                'workUserType'               => $workUserType,
                'existAllEigyoshoControlFlg' => $juchuDao->selectExistAllEigyoshoControlFlg()
            ];

            //・決算日・月度フラグから起点日取得
            $kigyoDao = new MKigyoDao($this);
            $this->baseDate = $kigyoDao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            if ($workUserType === UserType::SHIIRE) {
                $criteria += ['kigyoTenpo' => KigyoTenpoSelection::TENPO_SHIIRE_SELECTION_SHIIRE_EIGYOSHO];
            }
            //-->企業リストの存在チェック
            $selectboxKigyoDao = new SelectboxKigyoDao($this);
            if (!$selectboxKigyoDao->selectExistList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '企業'));
                return;
            }
            //-->店舗リストの存在チェック
            $tenpoListCriteria = $criteria;
            if ($this->isTenpo()) {
                $tenpoListCriteria += ['codeFrom' => $this->getWorkBrcCode(), 'codeTo' => $this->getWorkBrcCode()];
            }
            $selectboxTenpoDao = new SelectboxTenpoDao($this);
            if (!$selectboxTenpoDao->selectExistList($tenpoListCriteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                return;
            }

            if ($workUserType !== UserType::SHIIRE) {
                //-->仕入先リストの存在チェック
                $shiiresakiListCriteria = $criteria;
                if ($this->isTenpo()) {
                    $shiiresakiListCriteria += ['tenpoCode' => $this->getWorkBrcCode()];
                }
                $selectboxShiiresakiDao = new SelectboxShiiresakiDao($this);
                if (!$selectboxShiiresakiDao->selectExistList($shiiresakiListCriteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '仕入先'));
                    return;
                }
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_PREVIEW', 'tsr300', 'preview');
            $this->addJsUrlParameter('URL_LOAD_LAYER_OUTPUT_HISTORY', 'tsr300', 'loadLayerOutputHistory');
            $this->addJsUrlParameter('URL_UPDATE_PDF_KUBUN', 'tsr300', 'updatePdfKubun');
            $this->addJsUrlParameter('URL_DOWNLOAD_PDF', 'tsr300', 'downloadPdf');
            $this->addJsUrlParameter('URL_LOAD_LAYER_OUTPUT_DETAIL', 'tsr300', 'loadLayerOutputDetail');
            $this->addJsNumberParameter('WORK_TENPO_CODE', $this->getAspitSession()->workBrcCode());

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'maxYear', 'minYear'));
        } catch (AspitException $e) {
            $this->logger->error('Tsr300Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
            return;
        }
    }

    /**
     * プレビュー出力要求処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr300/preview で呼ばれる。
     */
    public function preview()
    {
        $this->logger->operation('プレビュー出力要求処理');
        $this->logger->debug('Tsr300Controller->preview：プレビュー出力要求処理' . var_export($this->request->getData(), TRUE));
        try {
            //・変数初期化処理
            $dao = new Tsr300Dao($this);

            // ログオン情報等の取得
            $aspitSession = new AspitSession($this->request->session());
            $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
            $aspitId = $aspitSession->aspitId();
            $userId = $aspitSession->logonUserId();
            $adminUserType = $aspitSession->adminUserType();
            $comType = $adminUserType !== '' ? $adminUserType : $aspitSession->logonUserType();
            $workComCode = $aspitSession->workComCode();
            $workUserType = $aspitSession->workUserType();
            $workBrcCode = $aspitSession->workBrcCode();
            $searchFormData = $this->request->getData();

            //帳票設定の取得
            $configurePdfDao = new ConfigurePdfDao($this);
            $configureSetData = $configurePdfDao->selectData($workComCode, $userId, 'tsr300');

            $searchFormData += [
                'createDateTime'          => $createDateTime,
                'aspitId'                 => $aspitId,
                'userId'                  => $userId,
                'comType'                 => $comType,
                'workComType'             => $workUserType,
                'workComCode'             => $workComCode,
                'workBrcCode'             => $workBrcCode,
                'configurePdf_formatPage' => $configureSetData['formatPage'],
                'configurePdf_formatDate' => $configureSetData['formatDate'],
                'configurePdf_formatTime' => $configureSetData['formatTime']
            ];
            // L_検収記録表実行履歴ログ　への登録処理。処理IDの取得
            $shoriId = $dao->insertAcceptanceHistoryLog($searchFormData);

            // WS_検収記録表_中間ワーク_対象企業コード　への削除処理。
            $workSearchFormData = [
                'createDateTime' => $createDateTime,
                'aspitId'        => $aspitId,
            ];
            $dao->deleteWorkSelectKigyoCode($workSearchFormData);

            // WS_検収記録表_中間ワーク_対象企業コード　への登録処理。
            if ($workUserType !== UserType::SHIIRE) {
                $workSearchFormData += [
                    'selectKigyoCode' => $workComCode
                ];
                $dao->insertWorkSelectKigyoCode($workSearchFormData);

            } else {
                //■仕入先ログイン時 かつ 企業リスト≠全ての企業 選択時
                if ($searchFormData['selectKigyoCode'] > 0) {
                    $workSearchFormData += [
                        'selectKigyoCode' => $searchFormData['selectKigyoCode']
                    ];
                    $dao->insertWorkSelectKigyoCode($workSearchFormData);
                } else {
                    //■仕入先ログイン時 かつ 企業リスト=全ての企業 選択時
                    //　⇒企業リスト内の全企業コードをセット （複数レコードの登録）
                    $workSearchFormData += [
                        'kigyoCodeList' => $searchFormData['kigyoCodeList']
                    ];
                    $dao->insertAllWorkSelectKigyoCode($workSearchFormData);
                }
            }

            //バッチに登録
            $command = AspitPath::getPathOfBatchDotNet() . '\TSP300\TSP300.exe ' . $shoriId;
            $result = $this->requestBatchCommand($command);
            sleep(self::BATCH_DELAY);
            //バッチ監視
            $batchStatus = $this->selectBatchStatus($result['batchId']);
            $resultCode = $batchStatus['resultCode'];
            $resultMessage = $batchStatus["resultMessage"];

        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'shoriId'));
    }

    /**
     * 出力履歴読み込み処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr300/loadLayerOutputHistory で呼ばれる。
     */
    public function loadLayerOutputHistory()
    {
        $this->logger->operation('出力履歴読み込み処理');
        $this->logger->debug('Tsr300Controller->loadLayerOutputHistory：出力履歴読み込み処理' . var_export($this->request->getData(), TRUE));
        try {
            //・変数初期化処理
            $dao = new Tsr300Dao($this);
            $juchuDao = new JuchuDao($this);

            // ログオン情報の取得
            $aspitSession = new AspitSession($this->request->session());
            $adminUserType = $aspitSession->adminUserType();
            $comType = $adminUserType !== '' ? $adminUserType : $aspitSession->logonUserType();
            $workComType = $aspitSession->workUserType();
            $workComCode = $aspitSession->workComCode();
            $workBrcCode = $aspitSession->workBrcCode();
            $ExistAllEigyoshoControlFlg = $juchuDao->selectExistAllEigyoshoControlFlg();

            // 実行履歴レイヤの帳票種類項目を取得する。
            if ($workComType !== UserType::SHIIRE) {
                $selectRecordList = $dao->selectKigyoTenpoHistoryLayerColumn($workComCode);
            } else {
                $selectRecordList = $dao->selectShiiresakiHistoryLayerColumn($this->getTenpoKubun(), $this->getBaseDate());
            }

            $resultMessage = "";
            //抽出データセット
            $outputListData = $dao->selectHistoryLayerData($comType, $workComType, $workComCode, $workBrcCode, $selectRecordList, $ExistAllEigyoshoControlFlg);
            if ($outputListData) {
                // 処理IDの処理ステータスを取得
                $status = $outputListData[0]['処理ステータス'];
                // 処理ステータスが100なら出力対象
                foreach ($outputListData as $key => $row) {
                    if ($row['処理ステータス'] === '100') {
                        $outputListData[$key] += ['詳細情報' => '出力対象'];
                    } else {
                        $outputListData[$key] += ['詳細情報' => ''];     // 空文字
                    }
                }
                $resultCode = CODE_SUCCESSFUL;
            } else {
                // 出力履歴はありません
                $resultCode = CODE_NO_RECORD_OUTPUT_HISTORY;
                $resultMessage = $this->getMessage($resultCode);
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }
        //・画面固有View変数の初期化
        $this->set(compact('workComType', 'resultCode', 'resultMessage', 'selectRecordList', 'outputListData', 'status', 'ExistAllEigyoshoControlFlg'));
    }

    /**
     * 出力対象読み込み処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr300/loadLayerOutputDetail で呼ばれる。
     */
    public function loadLayerOutputDetail()
    {
        $this->logger->operation('出力対象読み込み処理');
        $this->logger->debug('Tsr300Controller->loadLayerOutputDetail：出力対象読み込み処理' . var_export($this->request->getData(), TRUE));
        try {
            //・変数初期化処理
            $dao = new Tsr300Dao($this);

            // ログオン情報の取得
            $aspitSession = new AspitSession($this->request->session());
            $workComCode = $aspitSession->workComCode();
            $workComType = $aspitSession->workUserType();
            $shoriId = $this->request->getData();
            $shoriId = $shoriId['shoriId'];

            // 実行履歴レイヤの帳票種類項目を取得する。
            if ($workComType !== UserType::SHIIRE) {
                $selectRecordList = $dao->selectKigyoTenpoOutputLayerColumn($workComCode);
            } else {
                $selectRecordList = $dao->selectShiiresakiOutputLayerColumn($this->getTenpoKubun(), $this->getBaseDate());
            }

            //　検収記録表兼納品書ヘッダの表示判定
            $kubunCount = 0;
            if ($selectRecordList['検収記録表兼納品書_利用区分'] > 0) {
                $kubunCount++;
            }
            if ($selectRecordList['検収記録表兼納品書_全部門_利用区分'] > 0) {
                $kubunCount++;
            };
            if ($selectRecordList['検収記録表兼納品書_納品書_利用区分'] > 0) {
                $kubunCount++;
            }

            $resultMessage = "";
            $outputListData = $dao->selectOutputLayerData($workComType, $shoriId, $selectRecordList);
            if ($outputListData) {
                $resultCode = CODE_SUCCESSFUL;
            } else {
                $resultCode = 9999;
                $resultMessage = "出力対象のデータがありませんでした。";
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }
        //・画面固有View変数の初期化
        $this->set(compact('workComType', 'resultCode', 'resultMessage', 'kubunCount', 'selectRecordList', 'outputListData'));
    }

    /**
     * PDF有無区分の更新処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr300/updatePdfKubun で呼ばれる。
     */
    public function updatePdfKubun()
    {
        $this->logger->operation('PDF有無区分の更新処理');
        $this->logger->debug('Tsr300Controller->updatePdfKubun：PDF有無区分の更新処理' . var_export($this->request->getData(), TRUE));
        try {
            //・変数初期化処理
            $dao = new Tsr300Dao($this);
            $pdfButtonData = $this->request->getData();

            // pdf有無区分UPDATE処理
            $dao->updateAcceptanceHistoryLog($pdfButtonData);

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode'));
    }

    /**
     * ダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/shiire/tsr300/downloadPdf で呼ばれる。
     */
    public function downloadPdf()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tsr300Controller->downloadPdf：ダウンロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $fileName = $this->request->getData('fileName');
        //・ダウンロード対象の取得処理
        if ($fileName) {
            if ($this->request->getData('isFileServer')) {
                $filePath = AspitPath::getPathOfFileServerPdf() . DS . $fileName;
            } else {
                $filePath = AspitPath::getPathOfPdf() . DS . $fileName;
            }
        }

        //・ダウンロード処理
        $response = $this->response->withFile($filePath, ['download' => true, 'name' => $fileName]);
        // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
        return $response;
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        if ($this->isTablet()) {
            $this->viewTheme = 'Tablet';
        }
        //・BaseAspitFoodController.phpの処理を呼ぶ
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
