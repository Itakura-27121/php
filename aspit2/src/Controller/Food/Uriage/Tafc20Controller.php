<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Uriage;

//インポート
use App\Common\Dao\Food\MKigyoDao;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Exception\UnauthorizedAccessException;
use App\Common\Utility\AspitPath;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitUriageController;
use App\Controller\Food\Uriage\Dao\Tafc20Dao;
use Cake\Network\Exception\NotFoundException;


/**
 * 「売上データアップロード」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/uriage/tafc20/ と対応。
 *
 * @category Controller
 * @version  Rev 18.3.7   No.17_016 売上データアップロード(s-582) 新規作成 by 藤本
 * @version  Rev 20.8.5   No.152 PHPバージョンアップ  by 松尾
 */
class Tafc20Controller extends BaseAspitUriageController
{
    /** 画面Revision。 */
    const REVISION = '20.8.5';
    /** @var string FCMode。 */
    private $fcMode = NULL;
    /** @var string 閉店基点日。 */
    private $baseDate = NULL;

    /** アップロードファイルサイズ上限 */
    const CON_FILE_SIZE_MAX_MB = UPLOAD_FILE_SIZE_MAX_MB;
    /** L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上の処理中データ存在チェック時に使用する、抽出対象の実行日時分数 */
    Const CON_PROCESSING_DATA_FILTER_MINUTES = 60;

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
        if (self::getHidPopupByRequest() === "1") {
            $this->setIsPopup();
        }
    }

    /**
     * リクエストからのhidPopup取得処理。
     *
     * @return string hidPopup ("0":ポップアップ無し "1":ポップアップ)
     */
    private function getHidPopupByRequest(): string
    {
        // URLパラメータ --> hidden値パラメータ --> デフォルト値 の順で取得を試みる
        $hidPopup = $this->isPopupRequest() ? "1" : "0";
        if (!$hidPopup) {
            $hidPopup = $this->request->getData('hidPopup');
        }
        if (!$hidPopup) {
            $hidPopup = "0";
        }
        return $hidPopup;
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafc20/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->operation('初期表示');
        $this->logger->debug('売上データアップロード画面初期表示');
        $this->logger->debug('Tafc20Controller->index：売上アップロード画面');
        if ($this->isEdge()) {
            $this->logger->debug('Edgeでのアクセスの模様');
        }
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(1009, 0);

        $hidPopup = self::getHidPopupByRequest();

        //・M_売上基本 存在チェック
        $tafc20Dao = new Tafc20Dao($this);
        if (!$tafc20Dao->selectExistUriageBaseMaster()) {
            $this->viewBuilder()->setTemplate('error');
            $resultMessage = $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '売上基本');
            $this->set(compact('resultMessage', 'hidPopup'));
            return;
        }

        //・「戻る」用変数初期化処理(null合体演算子を使い、渡ってきていなければ(nullであれば)空白をセットする
        $urlCommandBack = $this->request->getData('hidCommandBackURL') ?? "";

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_UPLOAD_HISTORY', 'tafc20', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_UPLOAD', 'tafc20', 'uploadFile');
        $this->addJsUrlParameter('URL_CHECK_UPLOAD_BATCH_STATUS', 'tafc20', 'waitAndCheckUploadBatchStatus');
        $this->addJsNumberParameter('CON_FILE_SIZE_MAX_MB', self::CON_FILE_SIZE_MAX_MB);

        //  ・画面固有View変数の初期化
        $this->set(compact('urlCommandBack', 'hidPopup'));
    }

    /**
     * アップロード後画面表示時 初期処理
     * @param   mixed[] requestData
     */
    public function uploadFile()
    {
        // 最初にログインチェックを行っておく
        if (!in_array($this->getAspitSession()->workUserType(), [UserType::HONBU, UserType::TENPO])) {
            throw new UnauthorizedAccessException('');
        }

        $batchId = "";
        $shoriId = "";
        $uriagePatternInfo = [];
        $requestData = $this->request->getData() + ["uploadFlg" => "0"];

        $tafc20Dao = new Tafc20Dao($this);

        //アップロードするかどうかのフラグを引き継ぎ
        $uploadFlg = $requestData["uploadFlg"];

        try {
            $resultCode = CODE_SUCCESSFUL;

            if ($uploadFlg === "1") {
                $this->logger->operation('アップロード送信');

                // [L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上]～[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上_ﾃﾞｰﾀ種別詳細]の登録
                //    ※トランザクション関数からの返却値：登録された[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_売上]の[処理ID]
                $shoriId = $this->transaction(function () use ($tafc20Dao, $requestData) {
                    //ログテーブルを登録
                    $shoriId = $tafc20Dao->insertLUploadUriage();

                    /* アップロードフォルダパスを生成する */
                    $uploadFolder = self::getUploadFolderPath();
                    if (!file_exists($uploadFolder)) {
                        /* フォルダ作成(第3引数まで指定したいために、モードはデフォルト値(0777)を指定し、recursive(再帰的にフォルダを作る)にtrueをセット) */
                        mkdir($uploadFolder, 0777, TRUE);
                    }
                    //アップロードファイルの情報よりログ詳細テーブルを登録
                    for ($idx = 0; $idx < $requestData["dataKindCount"]; $idx++) {
                        $fileInfo = $_FILES["uploadFileSelect_" . $idx];
                        if ($fileInfo["name"] !== "") {
                            $uploadFilePath = $uploadFolder . basename($fileInfo['tmp_name']);
                            /* 一時ファイルを所定のアップロードフォルダへ移動する */
                            move_uploaded_file($fileInfo['tmp_name'], $uploadFilePath);
                            $tafc20Dao->insertLUploadUriageDetail($shoriId, $requestData["dataKind_" . $idx], $uploadFilePath, $fileInfo["name"]);
                        }
                    }

                    return $shoriId;
                }, $tafc20Dao->getConnectionNo());

                //売上データアップロードバッチを起動する
                $command = AspitPath::getPathOfBatchDotNet() . '\TAPC30\TAPC30.exe'
                    // 引数：①処理ID
                    . ' ' . $shoriId
                    // 引数：②利用者区分
                    . ' ' . $this->getAspitSession()->workUserType();

                $result = $this->requestBatchCommand($command);
                if ($result['batchId'] === '') {
                    $this->logger->debug('TAPC30バッチ起動エラー');
                    $tafc20Dao->updateShoriLogToError($shoriId);
                    $tafc20Dao->updateShoriLogDetailToError($shoriId);
                    $resultCode = $result['resultCode'];
                }
                $batchId = $result['batchId'];
            }

            // アップロード処理中のデータが存在する場合は処理中のメッセージを表示し多重アップロードが出来ないようにする
            if ($tafc20Dao->selectExistLUploadLogF_Processing(self::CON_PROCESSING_DATA_FILTER_MINUTES)) {
                $resultCode = CODE_PROCESSING;
            }

            if ($resultCode === CODE_SUCCESSFUL) {
                //売上データULパターン情報取得（画面表示用）
                $uriagePatternInfo += $tafc20Dao->selectList_uriageDataUploadPattern();
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //iFrame専用の共通初期化処理を実施
        parent::initializeForIFrame();

        //  ・画面固有View変数の初期化
        $this->set(compact('uriagePatternInfo', 'uploadFlg', 'resultCode', 'batchId', 'shoriId'));
    }

    /**
     * アップロード履歴レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/uriage/tafc20/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        // 最初にログインチェックを行っておく
        if (!in_array($this->getAspitSession()->workUserType(), [UserType::HONBU, UserType::TENPO])) {
            if (self::getHidPopupByRequest() === "1") {
                throw new UnauthorizedAccessException('');
            } else {
                throw new UnauthorizedAccessException(AspitPath::getMenuUrl($this->getAspitSession()->workUserType()));
            }
        }
        $this->logger->operation('アップロード履歴レイヤ表示');
        $this->logger->debug('Tafc20Controller->loadView02：アップロード履歴レイヤ表示処理');
        $resultMessage = "";
        /* 履歴取得を直近30回分に指定する */
        $displayCountRecently = 30;

        $tafc20Dao = new Tafc20Dao($this);
        try {
            $historyLogDetail = $tafc20Dao->selectLUploadLogDetailForView02($displayCountRecently);
            if (!$historyLogDetail) {
                $resultMessage = "アップロード履歴はありません。";
            }
        } catch (AspitException $e) {
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
        }

        //・画面固有View変数の初期化
        $this->set(compact('historyLogDetail', 'resultMessage', 'displayCountRecently'));
    }

    /**
     * 指定ファイルのダウンロードレスポンス生成
     *
     * URL:/ASPIT_BASE/food/uriage/tafc20/download-file で呼ばれる。
     * @return mixed $response ダウンロードレスポンス
     * @throws AspitException
     */
    public function downloadFile()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('Tafc20Controller->downloadFile：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

        $requestData = $this->request->getData();

        $fileName = $requestData["downloadFileName"];
        $filePath = AspitPath::getPathOfFileServerUpload() . DS . "TAPC30" . DS . $requestData["serverFileName"];

        try {

            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (NotFoundException $e) {
            $this->logger->error('Tarc50Controller->download：ダウンロード処理エラー', New AspitException($e->getMessage()));
            throw new AspitException('ダウンロード処理エラー:' . $e->getMessage());
        }
        return $response;
    }

    /**
     * バッチ管理のステータスをjsonにて返却
     *
     * URL:/ASPIT_BASE/food/uriage/tafc20/waitAndCheckUploadBatchStatus で呼ばれる。
     */
    public function waitAndCheckUploadBatchStatus()
    {
        // リトライ回数制限
        $retryCountLimit = "3";
        $retryFlg = true;
        $requestData = $this->request->getData();
        $shoriId = $requestData['shoriId'];

        try {
            /* リトライ回数制限内であれば監視結果を返す。リトライ制限超過時は対象アップロード処理を「異常終了」に更新した後、エラーコードを返す */
            if ($requestData['retryCount'] <= $retryCountLimit) {
                $batchStatus = $this->selectBatchStatus($requestData['batchId']);
                $resultCode = $batchStatus["resultCode"];
                $resultMessage = $batchStatus["resultMessage"];
            } else {
                $this->logger->debug('バッチ監視リトライ超過エラー');
                $tafc20Dao = new Tafc20Dao($this);
                $tafc20Dao->updateShoriLogToError($shoriId);
                $tafc20Dao->updateShoriLogDetailToError($shoriId);
                $resultCode = CODE_COMMAND_ERROR;
                $resultMessage = $this->getMessage($resultCode);
                $retryFlg = false;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'retryFlg'));
    }

    //↓以下の３つは各画面で個別に実装する事。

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
     * @throws AspitException DBエラー発生時
     * @see BaseAspitFoodController
     */
    public function getBaseDate(): string
    {
        if ($this->baseDate === NULL) {
            //・決算日・月度フラグから起点日取得
            $dao = new MKigyoDao($this);
            $this->baseDate = $dao->selectBaseDateByKessanDay($this->getFCMode(), $this->getTenpoKubun());
        }
        return $this->baseDate;
    }
}
