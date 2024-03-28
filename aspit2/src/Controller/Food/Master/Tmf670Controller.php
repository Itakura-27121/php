<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitArgumentException;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\master\Dao\Tmf670Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「従業員アップロード」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/master/tmf670/ と対応。
 *
 * @category Controller
 * @version  Rev 18.11.30 No.17_088 勤怠大改修PJ_2次 新規作成 by 岩武
 * @version  Rev 24.3.8 V2A9-276 有休管理新機能の追加（s-1106） by 吉田
 */
class Tmf670Controller extends BaseAspitMasterController
{
    /** 画面Revision。 */
    const REVISION = '24.3.8';
    /** アップロードファイル名。 */
    const UPLOAD_FILE_NAME = 'jugyoin.csv';
    /** アップロード履歴表示件数　直近30件 */
    const UPLOAD_HISTORY_LIMIT_COUNT = 30;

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
    public function beforeFilter(Event $event): ?Response
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::KINTAI);

        return parent::beforeFilter($event);
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf670/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->operation('「従業員アップロード」画面初期表示');
        $this->logger->debug('Tmf670Controller->index：アップロード画面');

        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13063, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $dao = new Tmf670Dao($this);

        //[M_勤怠基本]データ取得
        $this->logger->debug('Tmf670Controller->index：[M_勤怠基本]データ取得');
        $kintaiBase = $dao->selectExistKintaiMaster($this->getWorkComCode());
        if (!$kintaiBase) {
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
            return;
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_UPLOAD_FORM', 'tmf670', 'uploadForm');
        $this->addJsUrlParameter('URL_WAIT_UPLOAD', 'tmf670', 'waitUpload');
        $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tmf670', 'loadHistoryLayer');
    }

    /**
     * アップロードフォーム。
     *
     * URL:/ASPIT_BASE/food/master/tmf670/uploadForm で呼ばれる。
     */
    public function uploadForm()
    {
        $this->logger->operation('アップロードフォーム');
        //・iFrame専用の共通初期化処理を実施
        $this->initializeForIFrame();
        //・画面固有View変数の初期化
        $this->set('fcmode', $this->getFCMode());
    }

    /**
     * ファイルアップロード処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf670/uploadFile で呼ばれる。
     */
    public function uploadFile()
    {
        $this->logger->operation('ファイルアップロード処理');
        $this->logger->debug('Tmf670Controller->uploadFile：ファイルアップロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dataType = $requestData['dataType'];
        $dao = new Tmf670Dao($this);
        $shoriId = '';
        $batchId = '';

        try {
            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData, $dataType) {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME_MS);
                //・アップロードフォルダパスを準備
                $uploadFolder = self::getUploadFolderPath();
                if (!file_exists($uploadFolder)) {
                    mkdir($uploadFolder, 0777, TRUE);
                }
                $uploadFile = $requestData['uploadFile'];
                switch ($dataType) {
                    case 1: //従業員マスタ
                        $uploadFilePath = $uploadFolder . self::UPLOAD_FILE_NAME;
                        break;
                    case 2: //有休情報
                        if ($uploadFile['size'] === 0) {
                            throw new AspitUnexpectedException();
                        }
                        $uploadFilePath = $uploadFolder . basename($uploadFile['tmp_name']);
                        break;
                    default:
                        throw new AspitArgumentException($dataType);
                }

                //・一時ファイルをアップロードフォルダへ移動する
                move_uploaded_file($uploadFile['tmp_name'], $uploadFilePath);

                switch ($dataType) {
                    case 1: //従業員マスタ
                        //[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員]登録
                        $this->logger->debug('Tmf670Controller->index：[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員]登録');
                        return $dao->insertUploadLogForEmployee($createDateTime, $uploadFilePath);
                    case 2: //有休情報
                        //[L_アップロードログF_社員有休]登録
                        $this->logger->debug('Tmf670Controller->index：[L_アップロードログF_社員有休]登録');
                        return $dao->insertUploadLogForEmployeePaidHoliday($createDateTime, $uploadFilePath);
                    default:
                        throw new AspitArgumentException($dataType);
                }

            }, $dao->getConnectionNo());
            //バッチ起動
            switch ($dataType) {
                case 1: //従業員マスタ
                    //・従業員アップロードバッチを起動： TMP671/TMP671.exe 処理ID
                    $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMP671' . DS . 'TMP671.exe ' . $shoriId;
                    $result = $this->requestBatchCommand($command);
                    $resultCode = $result['resultCode'];
                    $resultMessage = $result['resultMessage'];
                    break;
                case 2: //有休情報
                    //・有休アップロードバッチを起動： TMP680/TMP680.exe 処理ID
                    $command = AspitPath::getPathOfBatchDotNet() . DS . 'TMP680' . DS . 'TMP680.exe ' . $shoriId;
                    $this->logger->debug('Tmf670Controller->uploadFile：TMP680バッチ起動：' . $command);
                    $result = $this->requestBatchCommand($command);
                    if ($result['batchId'] === '') {
                        $this->logger->debug('Tmf670Controller->uploadFile：TMP680バッチ起動エラー');
                        $resultCode = $result['resultCode'];
                        $resultMessage = $result['resultMessage'];
                    } else {
                        $batchId = $result['batchId'];
                        $resultCode = CODE_SUCCESSFUL;
                        $resultMessage = '';
                    }
                    if ($resultCode !== CODE_SUCCESSFUL) {
                        //・バッチ起動リクエストのエラー時、ステータスを異常終了に更新
                        $dao->updateUploadLogStatusFailed($shoriId);
                    }
                    break;
                default:
                    throw new AspitArgumentException($dataType);
            }
        } catch (AspitArgumentException $e) {
            $resultCode = CODE_INVALID_ARGUMENT;
            $resultMessage = $this->getMessage(CODE_INVALID_ARGUMENT);
        } catch (AspitException $e) {
            $this->logger->error('Tmf670Controller->uploadFile：ファイルアップロード処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・iFrame専用の共通初期化処理を実施
        parent::initializeForIFrame();

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'dataType'));
    }

    /**
     * アップロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf670/waitUpload で呼ばれる。
     */
    public function waitUpload()
    {
        $this->logger->operation('アップロード待ち合わせ処理');
        $this->logger->debug('Tmf670Controller->waitUpload：アップロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $dao = new Tmf670Dao($this);
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectUploadLogStatus($shoriId);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・アップロードログテーブルの[処理ステータス]を999(異常終了)に更新
                    $dao->updateUploadLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf670Controller->waitUpload：アップロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/master/tmf670/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tmf670Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tmf670Dao($this);
        $uploadLogList = [];
        $controlList = [];
        $limitCount = Tmf670Controller::UPLOAD_HISTORY_LIMIT_COUNT;
        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;

        try {
            //制御用の項目取得
            //TODO:★作成中！！リストではなく単一項目で取得する予定
//            $this->logger->debug('Tmf670Controller->loadHistoryLayer：制御用の項目取得');
//            $uploadLogList = $dao->selectControlList($limitCount);

            //・アップロードログテーブルのレコード取得
            $this->logger->debug('Tmf670Controller->loadHistoryLayer：アップロードログテーブルのレコード取得');
            $uploadLogList = $dao->selectUploadHistory($limitCount);

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($uploadLogList as $uploadLog) {
                if ($uploadLog['処理ステータス'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($uploadLog['実行日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf670Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'uploadLogList', 'existsProcessing', 'openTimestamp', 'limitCount'));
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

    /**
     * ファイルダウンロード処理。
     * 「有休情報アップロード履歴」のアップロードタブ内にあるULファイル名押下時の処理。
     *
     */
    public function downloadFile()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tbf200Controller->download：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $downloadFileFormData = $this->request->getData();
        $dao = new Tmf670Dao($this);
        try {
            //[L_アップロードログF_社員有休]よりダウンロードファイルに関する情報を取得
            $this->logger->debug('Tmf670Controller->downloadFile：[L_アップロードログF_社員有休]よりダウンロードファイルに関する情報を取得');
            $downloadInfo = $dao->selectDownloadFileInfo($downloadFileFormData['shoriId']);
            $filePath = $downloadInfo['バックアップファイルパス'];
            $fileName = $downloadInfo['ファイル名'];
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf670Controller->download：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * エラーファイルダウンロード処理。
     * 「有休情報アップロード履歴」のアップロードタブ内にあるエラー情報押下時の処理。
     *
     */
    public function downloadErrFile()
    {
        $this->logger->operation('エラー情報ダウンロード処理');
        $this->logger->debug('Tmf670Controller->download：エラー情報ダウンロード処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $downloadFileFormData = $this->request->getData();
        $dao = new Tmf670Dao($this);
        try {
            //[L_アップロードログF_社員有休]よりダウンロードファイルに関する情報を取得
            $this->logger->debug('Tmf670Controller->downloadFile：[L_アップロードログF_社員有休]よりダウンロードファイルに関する情報を取得');
            $downloadInfo = $dao->selectDownloadErrFileInfo($downloadFileFormData['shoriId']);
            $filePath = $downloadInfo['エラーファイルパス'];
            $fileName = $downloadInfo['ファイル名'];
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tmf670Controller->download：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }
}
