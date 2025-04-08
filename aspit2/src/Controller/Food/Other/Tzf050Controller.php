<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Other;

//インポート
use App\Common\Enum\Food\FcMode;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitOtherController;
use App\Controller\Food\Other\Dao\Tzf050Dao;
use Cake\Event\Event;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「ASPIT使用状況測定データダウンロード」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/other/tzf050/ と対応。
 *
 * @category Controller
 * @version  Rev 24.10.8  V2A9-1052 ASPIT使用状況測定データのダウンロード機能 (s-1331) 新規作成 by 横尾
 * @version  Rev 24.03.10 V2A9-1052 ASPIT使用状況測定データのダウンロード機能 (s-1331) リリース後修正 by 廣瀬
 * @version  Rev 25.4.8 V2A9-1052 ASPIT使用状況測定データのダウンロード機能 (s-1331) リリース後修正 by 高柳
 */
class Tzf050Controller extends BaseAspitOtherController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.4.8';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** ﾊﾟﾀｰﾝCD。 */
    const PATTERN_CODE = 1;
    //endregion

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
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/other/tzf050/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tzf050Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(21003, 0);

            //・変数初期化処理
            $dao = new Tzf050Dao($this);
            $pageLimit = self::PAGE_LIMIT_DEFAULT;

            // マスタ設定がない場合
            if (empty($dao->selectExistPatternList(self::PATTERN_CODE))) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '内部設定マスタに対象データを設定してください。');
                $this->logger->error('Tzf050Controller->index：内部設定マスタ存在チェックエラー');
                return;
            }

            //・設定リストの取得
            $settingList['minYear'] = date_create()->modify('-1 year')->format('Y');
            $settingList['maxYear'] = date_create()->modify('+2 year')->format('Y');

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tzf050', 'loadMeisai');
            $this->addJsUrlParameter('URL_LOAD_MEISAI_FOR_APPEND', 'tzf050', 'loadMeisaiForAppend');
            $this->addJsUrlParameter('URL_KICK_EXE_DOWNLOAD', 'tzf050', 'kickExeDownload');
            $this->addJsUrlParameter('URL_WAIT_DOWNLOAD', 'tzf050', 'waitDownload');
            $this->addJsUrlParameter('URL_LOAD_LAYER_DOWNLOAD', 'tzf050', 'loadLayerDownload');
            $this->addJsUrlParameter('URL_UPDATE_CHECK_ALL', 'tzf050', 'updateCheckAll');

            //・画面固有View変数の初期化
            $this->set(compact('settingList', 'pageLimit'));
        } catch (AspitException $e) {
            $this->logger->error('Tzf050Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf050/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tzf050Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
        ];
        $dao = new Tzf050Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];
        $meisaiHeaderList = [];
        try {
            $meisaiHeaderList = $dao->selectMeisaiHeaderList(self::PATTERN_CODE);
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tzf050Controller->loadMeisai：[WTM_ASPIT使用状況測定ﾃﾞｰﾀDL]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tzf050Controller->loadMeisai：[WTM_ASPIT使用状況測定ﾃﾞｰﾀDL]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tzf050Controller->loadMeisai：[WTM_ASPIT使用状況測定ﾃﾞｰﾀDL]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }

            //表示中明細以外の出力選択数
            $requestData['hideOutputCount'] = $dao->selectHideOutputCount($createDateTime, $pagingData);

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tzf050Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'meisaiHeaderList'));
    }

    /**
     * ダウンロード開始処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf050/kickExeDownload で呼ばれる。
     */
    public function kickExeDownload()
    {
        $this->logger->operation('ダウンロード開始処理');
        $this->logger->debug('Tzf050Controller->kickExeDownload：ダウンロード開始処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'patternCode' => self::PATTERN_CODE,
        ];
        $dao = new Tzf050Dao($this);
        $shoriId = '';
        $batchId = '';
        $userId = $this->getLogonUserId();

        try {
            //・ワークデータ更新
            $this->logger->debug('Tzf050Controller->kickExeDownload：[WTM_ASPIT使用状況測定ﾃﾞｰﾀDL]ワークデータ更新');
            $dao->updateWorkByRequestData($requestData['createDateTime'], $requestData);

            //・トランザクション処理
            list($batchSqlId, $shoriId) = $this->transaction(function () use ($dao, $requestData) {
                $createDateTime = date_create_immutable()->format(DateTimeUtility::DATE_TIME);

                //ダウンロードデータ取得SQLの登録
                $batchSqlId = $dao->insertBatchSql_ForSelectData($requestData);
                //ダウンロードログに保存
                $shoriId = $dao->insertDownloadLogTables($createDateTime, $requestData, $this->getProgramId());

                return [$batchSqlId, $shoriId];
            }, $dao->getConnectionNo());

            //・ASPIT使用状況測定データ集計バッチを起動： TZP050/TZP050.exe 処理ID
            $command = AspitPath::getPathOfBatchDotNet() . DS . 'TZP050' . DS . 'TZP050.exe ' . $shoriId . ' ' . $batchSqlId . ' ' . $userId;
            $this->logger->debug('Tzf050Controller->kickExeDownload：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //・バッチエラー時、ログから削除
                $dao->deleteDownloadLogTables($shoriId);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tzf050Controller->kickExeDownload：ダウンロード開始処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'batchId', 'shoriId', 'userId', 'requestData'));
    }

    /**
     * ダウンロード待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf050/waitDownload で呼ばれる。
     */
    public function waitDownload()
    {
        $this->logger->operation('ダウンロード待ち合わせ処理');
        $this->logger->debug('Tzf050Controller->waitDownload：ダウンロード待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'batchId' => '',
            'shoriId' => '',
        ];
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tzf050Dao($this);

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectDownloadStatus($shoriId);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・ダウンロードログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updateDownloadLogStatus_ProcessingToFailed($shoriId);
                    break;
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tzf050Controller->waitDownload：ダウンロード待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * ダウンロードレイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf050/loadLayerDownload で呼ばれる。
     */
    public function loadLayerDownload()
    {
        $this->logger->operation('ダウンロードレイヤHTML読み込み処理');
        $this->logger->debug('Tzf050Controller->loadLayerDownload：ダウンロードレイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tzf050Dao($this);
        $keepDays = 1;
        $settingList = [];
        $downloadLog = [];
        $downloadLogList = [];
        $requestData = $this->request->getData();
        $requestData += [
            'shoriId' => '',
        ];
        $shoriId = $requestData['shoriId'];

        try {
            //・ダウンロードログテーブルのレコード取得
            $this->logger->debug('Tzf050Controller->loadLayerDownload：ダウンロードログテーブルのレコード取得');
            $downloadLogList = $dao->selectDownloadLog($this->getFCMode(), $keepDays);
            //・取得したList中からshoriIdで検索
            $downloadLog = array_filter($downloadLogList, function ($list) use ($shoriId) {
                return $list['処理ID'] === $shoriId;
            });
            //・再インデックス化
            $downloadLog = array_values($downloadLog)[0];

            $resultCode = CODE_SUCCESSFUL;
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tzf050Controller->loadLayerDownload：ダウンロードレイヤHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'settingList', 'downloadLog'));

    }

    /**
     * 指定ファイルのダウンロード。
     *
     * URL:/ASPIT_BASE/food/other/tzf050/downloadFile で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile(): ?Response
    {
        $this->logger->operation('指定ファイルのダウンロード');
        $this->logger->debug('Tzf050Controller->downloadFile：指定ファイルのダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tzf050Dao($this);

        try {
            //・処理IDをもとにファイル名・保存先ファイルパスを取得
            switch ($sourceType) {
                case 'download':
                    list($fileName, $filePath) = $dao->selectDownloadFileInfo($shoriId, $this->getFCMode(), $this->getProgramId());
                    break;
                default:
                    throw new AspitUnexpectedException();
            }

            $file = new File($filePath);
            if (!$file->exists()) {
                $this->logger->error('Tzf050Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            return $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
        } catch (AspitException $e) {
            $this->logger->error('Tzf050Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Tzf050Controller->downloadFile：ダウンロード失敗：' . $e);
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
    public function beforeRender(Event $event): ?Response
    {
        return parent::beforeRender($event);
    }

    /**
     * 出力フラグの全選択・全選択解除処理。
     *
     * URL:/ASPIT_BASE/food/other/tzf050/updateCheckAll で呼ばれる。
     */

    public function updateCheckAll()
    {
        $this->logger->operation('出力フラグ更新処理');
        $this->logger->debug('tzf050Controller->updateCheckAll：出力フラグ更新処理' . var_export($this->request->getData(), TRUE));
        //・変数初期化処理
        $requestData = $this->request->getData();
        $dao = new tzf050Dao($this);
        $createDateTime = $requestData['createDateTime'];
        $checked = $requestData['checked'];
        $outputCount = 0;

        //・更新処理
        try {
            //・ワークデータ更新
            $this->logger->debug("tzf050Controller->updateCheckAll：[WTM_ASPIT使用状況測定ﾃﾞｰﾀDL]ワークデータ更新");
            $outputCount = $dao->updateWorkCheck($createDateTime, $checked === '1');

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitException $e) {
            $this->logger->error('tzf050Controller->updateCheckAll：出力フラグ更新処理エラー', $e);
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
        }

        //・JSON形式で結果返却
        $this->response->withType('json');
        $this->set(compact('resultCode', 'resultMessage', 'outputCount'));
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
        return FcMode::NORMAL;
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
        }
        return $this->baseDate;
    }

    //endregion
}
