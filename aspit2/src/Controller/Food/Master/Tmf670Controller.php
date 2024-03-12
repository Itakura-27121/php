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
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitMasterController;
use App\Controller\Food\master\Dao\Tmf670Dao;
use Cake\Core\Configure;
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
    public function beforeFilter(Event $event)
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
        if (!$_FILES) {
            //【画面ロード時】
            $this->logger->operation('「従業員アップロード」画面初期表示');
            $this->logger->debug('Tmf670Controller->index：アップロード画面');
        }
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(13063, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'uploadFlg'     => '0',
            'uploadMessage' => '',
        ];
        $dao = new Tmf670Dao($this);

        if ($_FILES) {
            //【送信ボタン押下時(ファイルアップロード)】
            $this->logger->operation('アップロード処理');
            $this->logger->debug('Tmf670Controller->index：アップロード処理：' . var_export($this->request->getData(), TRUE));

            //・変数初期化処理
            $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME_MS);

            try {
                //アップロードフォルダ作成
                $uploadFolder = self::getUploadFolderPath();
                if (!file_exists($uploadFolder)) {
                    mkdir($uploadFolder);
                }

                //一時ファイルをアップロードフォルダに移動
                $uploadFilePath = $uploadFolder . self::UPLOAD_FILE_NAME;
                move_uploaded_file($_FILES['uploadFile']['tmp_name'], $uploadFilePath);

                //[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員]登録
                $this->logger->debug('Tmf670Controller->index：[L_ｱｯﾌﾟﾛｰﾄﾞﾛｸﾞF_社員]登録');
                $shoriId = $dao->insertUploadLogForEmployee($createDateTime, $uploadFilePath);

                //バッチ起動
                $command = Configure::read('Aspit.path.batch.dotNet') . '\TMP671\TMP671.exe ' . $shoriId;
                $result = $this->requestBatchCommand($command);

                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];

                if ($resultCode === 0) {
                    $resultMessage = '正常に送信されました。<br>';
                    $resultMessage .= '<div class="line-space">';
                    $resultMessage .= '所属区分、または人件費項目(交通費区分含む)、単価項目を変更された場合は<br>';
                    $resultMessage .= '変更前に人件費に関わるメニューにて更新処理を行っている場合など、<br>';
                    $resultMessage .= '計算結果が異なってくる場合がありますので、<br>';
                    $resultMessage .= '必要に応じて「違算人件費チェック/再計算」で再計算処理を行ってください。<br>';
                    $resultMessage .= '<div class="line-space">';
                    $resultMessage .= '<div class="flexbox-space-between">';
                    $resultMessage .= '<div class="flexbox-flex-start"></div>';
                    $resultMessage .= '<div class="flexbox-center">';
                    $resultMessage .= '<div id="actionMoveToTbf320" class="reset-criteria-button text-button">';
                    $resultMessage .= '違算人件費チェック/再計算へ';
                    $resultMessage .= '</div>';
                    $resultMessage .= '</div>';
                    $resultMessage .= '<div class="flexbox-flex-end"></div>';
                    $resultMessage .= '</div>';
                }
            } catch (AspitException $e) {
                $resultMessage = $e->getMessage();
                $this->logger->error('Tmf670Controller->index：アップロード失敗：' . strval($e));
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $resultMessage);
                return;
            }

            $searchFormData['uploadFlg'] = '1';
            $searchFormData['uploadMessage'] = $resultMessage;
        } else {
            //[M_勤怠基本]データ取得
            $this->logger->debug('Tmf670Controller->index：[M_勤怠基本]データ取得');
            $kintaiBase = $dao->selectExistKintaiMaster($this->getWorkComCode());
            if (!$kintaiBase) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '勤怠基本'));
                return;
            }
        }

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tmf670', 'loadHistoryLayer');
        $this->addJsStringParameter('UPLOAD_FLG', $searchFormData['uploadFlg']);
        $this->addJsStringParameter('UPLOAD_MESSAGE', $searchFormData['uploadMessage']);

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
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
        $limitCount = Tmf670Controller::UPLOAD_HISTORY_LIMIT_COUNT;
        $openTimestamp = date_create_immutable()->getTimestamp();
        $existsProcessing = false;

        try {
            //・アップロードログテーブルのレコード取得
            $this->logger->debug('Tmf670Controller->loadHistoryLayer：アップロードログテーブルのレコード取得');
            $uploadLogList = $dao->selectUploadHistory($limitCount);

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
}
