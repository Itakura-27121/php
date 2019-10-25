<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Koguchi;

//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKoguchiController;
use App\Controller\Food\Koguchi\Dao\Tff200Dao;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「経費実績データアップロード」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/koguchi/tff200/ と対応。
 *
 * @category Controller
 * @version  Rev 19.10.21 No.19_016 経費実績データアップロード 新規作成 by 廣瀬
 */
class Tff200Controller extends BaseAspitKoguchiController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '19.10.21';
    /** アップロード履歴表示件数　直近30件 */
    const UPLOAD_HISTORY_LIMIT_COUNT = 30;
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
     * URL:/ASPIT_BASE/food/koguchi/tff200/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tff200Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(6004, 0);

            //・変数初期化処理
            $dao = new Tff200Dao($this);

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate(), 'kigyoCode' => $this->getAspitSession()->workComCode()];
            if (!$this->isTenpo()) {
                //-->店舗リストの存在チェック
                if (!$dao->selectExistTenpoList($criteria)) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '店舗'));
                    return;
                }
            }
            //-->損益基本マスタの存在チェック
            if (!$dao->selectExistIncomeBase($criteria['kigyoCode'])) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '損益基本'));
                return;
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_UPLOAD', 'tff200', 'loadUpload');
            $this->addJsUrlParameter('URL_UPLOAD_FORM', 'tff200', 'uploadForm');
            $this->addJsUrlParameter('URL_WAIT_UPLOAD', 'tff200', 'waitUpload');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tff200', 'loadHistoryLayer');

        } catch (AspitException $e) {
            $this->logger->error('Tff200Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * アップロードHTML読み込み処理。
     *
     * 無条件にHTML返すだけなので特に処理なし。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff200/loadUpload で呼ばれる。
     */
    public function loadUpload()
    {
        $this->logger->operation('アップロードHTML読み込み処理');
    }

    /**
     * アップロードフォーム。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff200/uploadForm で呼ばれる。
     */
    public function uploadForm()
    {
        $this->logger->operation('アップロードフォーム');
        //・iFrame専用の共通初期化処理を実施
        $this->initializeForIFrame();
    }

    /**
     * ファイルアップロード処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff200/uploadFile で呼ばれる。
     */
    public function uploadFile()
    {
        $this->logger->operation('ファイルアップロード処理');
        $this->logger->debug('Tff200Controller->uploadFile：ファイルアップロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new Tff200Dao($this);
        $shoriId = '';
        $batchId = '';

        try {
            //・トランザクション処理
            $shoriId = $this->transaction(function () use ($dao, $requestData) {
                //・アップロードフォルダパスを準備
                $uploadFolder = self::getUploadFolderPath();
                if (!file_exists($uploadFolder)) {
                    mkdir($uploadFolder, 0777, TRUE);
                }
                $uploadFile = $requestData['uploadFile'];
                $fileName = $uploadFile['name'];
                if ($uploadFile['size'] === 0) {
                    throw new AspitUnexpectedException();
                }
                $uploadFilePath = $uploadFolder . basename($uploadFile['tmp_name']);

                //・一時ファイルをアップロードフォルダへ移動する
                move_uploaded_file($uploadFile['tmp_name'], $uploadFilePath);

                //・アップロードログテーブルに保存
                return $dao->insertUploadLog($fileName, $uploadFilePath);
            }, $dao->getConnectionNo());

            //・バッチを起動： TFP210/TFP210.exe 処理ID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TFP210' . DS . 'TFP210.exe ' . $shoriId;
            $this->logger->debug('Tff200Controller->uploadFile：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            if ($result['batchId'] === '') {
                $this->logger->debug('Tff200Controller->uploadFile：バッチ起動エラー');
                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];
            } else {
                $batchId = $result['batchId'];
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = 'アップロードが完了しました';
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //・バッチ起動リクエストのエラー時、ステータスを異常終了に更新
                $dao->updateUploadLogStatusFailed($shoriId);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tff200Controller->uploadFile：ファイルアップロード処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・iFrame専用の共通初期化処理を実施
        parent::initializeForIFrame();

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId'));
    }

    /**
     * アップロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff200/waitUpload で呼ばれる。
     */
    public function waitUpload()
    {
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tff200Controller->waitUpload：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $dao = new Tff200Dao($this);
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
                    //・アップロードログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateUploadLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tff200Controller->waitUpload：アップロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff200/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tff200Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tff200Dao($this);
        $limitCount = Tff200Controller::UPLOAD_HISTORY_LIMIT_COUNT;
        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {
            //・アップロードログテーブルのレコード取得
            $this->logger->debug('Tff200Controller->loadHistoryLayer：アップロードログテーブルのレコード取得');
            $uploadLogList = $dao->selectUploadHistory($limitCount);

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            if (!$existsProcessing) {
                foreach ($uploadLogList as $uploadLog) {
                    if ($uploadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($uploadLog['実行日時'])) {
                        $existsProcessing = true;
                        break;
                    }
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tff200Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'uploadLogList', 'existsProcessing', 'openTimestamp', 'limitCount'));
    }

    /**
     * 指定ファイルのダウンロード。
     *
     * URL:/ASPIT_BASE/food/koguchi/tff200/downloadFile で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile()
    {
        $this->logger->operation('指定ファイルのダウンロード');
        $this->logger->debug('Tff200Controller->downloadFile：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tff200Dao($this);

        try {
            //・処理IDをもとにファイル名・保存先ファイルパスを取得
            switch ($sourceType) {
                case 'upload':
                    list($fileName, $filePath) = $dao->selectUploadFileInfo($shoriId);
                    break;
                case 'uploadError':
                    list($fileName, $filePath) = $dao->selectUploadErrorFileInfo($shoriId);
                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('Tff200Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (AspitException $e) {
            $this->logger->error('Tff200Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Tff200Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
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
