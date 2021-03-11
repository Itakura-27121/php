<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Zaiko;

//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitZaikoController;
use App\Controller\Food\Zaiko\Dao\Tgf530Dao;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「棚卸データアップロード」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/zaiko/tgf530/ と対応。
 *
 * @category Controller
 * @version  Rev 21.3/8   No.172 バーコードによる棚卸入力（s-977） 新規作成 by 松尾
 */
class Tgf530Controller extends BaseAspitZaikoController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '21.3.8';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** アップロード履歴表示件数 */
    const UPLOAD_HISTORY_LIMIT_COUNT = 30;
    /** L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上の処理中データ存在チェック時に使用する、抽出対象の実行日時分数 */
    const CON_PROCESSING_DATA_FILTER_MINUTES = 60;
    /** ファイル選択上限数 */
    const MAX_UPLOAD_FILE_COUNT = 20;
    /** ファイル最大容量（MB） */
    const UPLOAD_FILE_SIZE_MAX_MB = 15;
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
    }

    /**
     * 画面初期表示。
     *
     * URL:/ASPIT_BASE/food/zaiko/tgf530/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('画面初期表示');
        $this->logger->debug('Tgf530Controller->index：画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(7008, 0);

            //・変数初期化処理
            $dao = new Tgf530Dao($this);

            //・必須マスタ存在チェック
            //-->M_在庫ｺﾝﾄﾛｰﾙの存在チェック
            try {
                $MZaikoData = $dao->selectMZaikoControl();
                if ($MZaikoData['分類別棚卸区分'] === '1') {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', "在庫基本マスタの『棚卸数集計実施区分』が\"発注分類別に棚卸数を集計する \"の場合、\n棚卸データアップロードを利用することはできません。");
                    return;
                }
            } catch (AspitNoRecordException $e) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '在庫基本'));
                return;
            }

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_UPLOAD', 'tgf530', 'loadUpload');
            $this->addJsUrlParameter('URL_UPLOAD_FORM', 'tgf530', 'uploadForm');
            $this->addJsUrlParameter('URL_UPLOAD_FILE', 'tgf530', 'uploadFile');
            $this->addJsUrlParameter('URL_WAIT_UPLOAD', 'tgf530', 'waitUpload');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tgf530', 'loadHistoryLayer');
            $this->addJsNumberParameter('MAX_UPLOAD_FILE_COUNT', self::MAX_UPLOAD_FILE_COUNT);
            $this->addJsNumberParameter('UPLOAD_FILE_SIZE_MAX_MB', self::UPLOAD_FILE_SIZE_MAX_MB);


            //・画面固有View変数の初期化
            $this->set(compact('MZaikoData'));
        } catch (AspitException $e) {
            $this->logger->error('Tgf530Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * アップロード領域HTML読み込み処理。
     *
     * 無条件にHTML返すだけなので特に処理なし。
     *
     * URL:/ASPIT_BASE/food/zaiko/tgf530/loadUpload で呼ばれる。
     */
    public function loadUpload()
    {
        $this->logger->operation('アップロード領域HTML読み込み処理');
    }

    /**
     * アップロードフォーム。
     *
     * URL:/ASPIT_BASE/food/zaiko/tgf530/uploadForm で呼ばれる。
     */
    public function uploadForm()
    {
        $this->logger->operation('アップロードフォーム');
        $dao = new Tgf530Dao($this);

        try {
            //・アップロード処理中データの存在チェック
            $shoriId = $dao->selectLUploadLogShoriId(self::CON_PROCESSING_DATA_FILTER_MINUTES);
            if ($shoriId !== '') {
                //・処理中データが存在する場合、アップロードフォームは表示しない
                $this->viewBuilder()->setTemplate('uploadFile');
                $resultCode = CODE_PROCESSING;
                $resultMessage = "現在アップロード中です。\nアップロードが完了するまで、次のアップロードはお待ちください。";
                //・画面固有View変数の初期化
                $this->set(compact('resultCode', 'resultMessage', 'shoriId'));
            }
        } catch (AspitException $e) {
            $this->logger->error('Tgf530Controller->uploadForm：iFrame部表示処理エラー', $e);
            $this->viewBuilder()->setTemplate('uploadFile');
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            //・画面固有View変数の初期化
            $this->set(compact('resultCode', 'resultMessage', 'shoriId'));
        }

        //・iFrame専用の共通初期化処理を実施
        $this->initializeForIFrame();
    }

    /**
     * ファイルアップロード処理。
     *
     * URL:/ASPIT_BASE/food/zaiko/tgf530/uploadFile で呼ばれる。
     */
    public function uploadFile()
    {
        $this->logger->operation('ファイルアップロード処理');
        $this->logger->debug('Tgf530Controller->uploadFile：ファイルアップロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        for ($i = 1; $i <= self::MAX_UPLOAD_FILE_COUNT; $i++) {
            $requestData += ["uploadFile_{$i}" => ''];
        }
        $dao = new Tgf530Dao($this);
        $shoriId = '';
        $batchId = '';

        try {
            //・アップロード処理中データの存在チェック
            $shoriId = $dao->selectLUploadLogShoriId(self::CON_PROCESSING_DATA_FILTER_MINUTES);
            if ($shoriId !== '') {
                //・処理中データが存在するため以降の処理は行わない
                $resultCode = CODE_PROCESSING;
                $resultMessage = "現在、他のファイルをアップロード中です。\nアップロードが完了するまで、次のアップロードはお待ちください。";
            } else {
                //一時ファイルをアップロードフォルダに移動する
                $uploadFolder = self::getUploadFolderPath();
                if (!file_exists($uploadFolder)) {
                    mkdir($uploadFolder, 0777, TRUE);
                }
                $fileInfoList = [];
                for ($i = 1; $i <= self::MAX_UPLOAD_FILE_COUNT; $i++) {
                    if ($requestData["uploadFile_{$i}"] !== '') {
                        $uploadFile = $requestData["uploadFile_{$i}"];
                        if ($uploadFile['size'] === 0) {
                            continue;
                        }
                        $fileName = $uploadFile['name'];
                        $uploadFilePath = $uploadFolder . basename($uploadFile['tmp_name']);
                        move_uploaded_file($uploadFile['tmp_name'], $uploadFilePath);
                        $fileInfoList[] = [
                            'fileName'       => $fileName,
                            'uploadFilePath' => $uploadFilePath
                        ];
                    }
                }

                //・トランザクション処理
                $shoriId = $this->transaction(function () use ($dao, $requestData, $fileInfoList) {
                    //・ログテーブルの登録
                    return $dao->insertUploadLog($requestData, $fileInfoList);
                }, $dao->getConnectionNo());

                //TODO：バッチ製造完了まではとりあえずダミーのまま
                //・ダミーバッチを起動： SPL080/SPL080.exe 処理ID
                $command = AspitPath::getPathOfBatchDotNet() . DS . 'SPL080' . DS . 'SPL080.exe ' . $shoriId;
                $this->logger->debug('Tgf530Controller->uploadFile：バッチ起動：' . $command);
                $result = $this->requestBatchCommand($command);
                if ($result['batchId'] === '') {
                    $this->logger->debug('Tgf530Controller->uploadFile：バッチ起動エラー');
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
            }
        } catch (AspitException $e) {
            $this->logger->error('Tgf530Controller->uploadFile：ファイルアップロード処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・JSON形式で結果返却
        $this->response->withType('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId'));
    }

    /**
     * アップロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/zaiko/tgf530/waitUpload で呼ばれる。
     */
    public function waitUpload()
    {
        $this->logger->operation('アップロード待ち合わせ処理');
        $this->logger->debug('Tgf530Controller->waitUpload：アップロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $dao = new Tgf530Dao($this);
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
            $this->logger->error('Tgf530Controller->waitUpload：アップロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->response->withType('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/zaiko/tgf530/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('履歴レイヤHTML読み込み処理');
        $this->logger->debug('Tgf530Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tgf530Dao($this);
        $limitCount = Tgf530Controller::UPLOAD_HISTORY_LIMIT_COUNT;
        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {
            //・アップロードログテーブルのレコード取得
            $this->logger->debug('Tgf530Controller->loadHistoryLayer：アップロードログテーブルのレコード取得');
            $uploadLogList = $dao->selectUploadHistory($limitCount);

            //・同一処理IDの件数をカウント（同一処理IDの実行日時、実行ユーザをまとめて表示するため）
            $countList = [];    //レスポンスを良くするためカウント済みの件数を保持しておく（処理ID => 件数）
            foreach ($uploadLogList as &$uploadLog) {
                if (array_key_exists($uploadLog['処理ID'], $countList)) {
                    $uploadLog['件数'] = $countList[$uploadLog['処理ID']];
                } else {
                    $uploadLog['件数'] = count(array_filter($uploadLogList, function ($log) use ($uploadLog) {
                        return $log['処理ID'] === $uploadLog['処理ID'];
                    }));
                    $countList += [$uploadLog['処理ID'] => $uploadLog['件数']];
                }
                unset($uploadLog);
            }

            //・現在日時から１時間以内に開始された処理中レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($uploadLogList as $uploadLog) {
                if ($uploadLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($uploadLog['実行日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tgf530Controller->loadHistoryLayer：履歴レイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'uploadLogList', 'existsProcessing', 'openTimestamp', 'limitCount', 'previewKeepDays'));
    }

    /**
     * 指定ファイルのダウンロード。
     *
     * TODO
     * URL:/ASPIT_BASE/food/zaiko/tgf530/downloadFile で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile()
    {
        //TODO: 各プログラムではテンプレートの処理の残骸が残らないようにしてください。
        $this->logger->operation('指定ファイルのダウンロード');
        $this->logger->debug('Tgf530Controller->downloadFile：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //TODO: 必要に応じて、$this->request からの入力受け取りなど
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tgf530Dao($this);

        try {
            //・処理IDをもとにファイル名・保存先ファイルパスを取得
            switch ($sourceType) {
                case 'download':
                    list($fileName, $filePath) = $dao->selectDownloadFileInfo($shoriId, $this->getFCMode(), $this->getProgramId());
                    break;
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
                $this->logger->error('Tgf530Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            //TODO: 詳しくは、https://book.cakephp.org/3.0/ja/controllers/request-response.html#cake-response-file を参照
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (AspitException $e) {
            $this->logger->error('Tgf530Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Tgf530Controller->downloadFile：ダウンロード失敗：' . strval($e));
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
