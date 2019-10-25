<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake;

//インポート
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKaikakeController;
use App\Controller\Food\Kaikake\Dao\Tkr042Dao;
use Cake\Filesystem\File;
use Cake\Http\Response;
use Exception;


/**
 * 「支払通知書」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kaikake/tkr042/ と対応。
 *
 * @category Controller
 * @version  Rev 19.4.16  No.18_015 軽減税率対応(s-57) 新規作成 by 白水
 * @version  Rev 19.6.26  No.18_015 軽減税率対応(s-57) by 松尾
 */
class Tkr042Controller extends BaseAspitKaikakeController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '19.9.12';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** ダウンロード履歴表示日数 直近3日 */
    const PREVIEW_HISTORY_KEEP_DAYS = 3;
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
    }


    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr042/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('検索条件画面初期表示');
        $this->logger->debug('Tkr042Controller->index：検索条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(11001, 1);

            //・変数初期化処理
            $dao = new Tkr042Dao($this);
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
            $minYear = date_create('today')->modify('-2 year')->format('Y');
            $maxYear = date_create('today')->modify('+2 year')->format('Y');
            $searchFormData = [
                'pageLimit'                 => self::PAGE_LIMIT_DEFAULT,
                'shimeNengetsu'             => substr($this->baseDate, 0, 7),
                'preferredOutputCodeMethod' => '0',
                'displayKubun'              => ExistsFilter::ALL,
            ];

            //・必須マスタ存在チェック
            $criteria = ['fcmode' => $this->getFCMode(), 'tenpoKubun' => $this->getTenpoKubun(), 'baseDate' => $this->getBaseDate()];
            //-->仕入先リストの存在チェック
            if (!$dao->selectExistShiiresakiList($criteria)) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '仕入先'));
                return;
            }

            //・設定リストの取得
            $settingList = $dao->selectSettingList();

            //企業仕入先マスタからデータを取得する
            $shimeDayList = $dao->selectShimeDayList($this->getAspitSession()->workComCode());
            if (count($shimeDayList) < 1) {
                //取得データ無しのときエラー画面に遷移
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '企業仕入先マスタに締日データがありませんでした');
                return;
            }
            //締日リストの生成
            $shimeDayList = ['0' => '全ての締日'] + $shimeDayList;

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'tkr042', 'loadMeisai');
            $this->addJsUrlParameter('URL_PREVIEW', 'tkr042', 'preview');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'tkr042', 'waitPreview');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tkr042', 'loadHistoryLayer');

            $this->addJsNumberParameter('MIN_YEAR', $minYear);
            $this->addJsNumberParameter('MAX_YEAR', $maxYear);

            //・画面固有View変数の初期化
            $this->set(compact('settingList', 'searchFormData', 'minYear', 'maxYear', 'shimeDayList'));
        } catch (AspitException $e) {
            $this->logger->error('Tkr042Controller->index：検索条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr042/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Tkr042Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime' => '',
            'shoriMode'      => '',
        ];
        $dao = new Tkr042Dao($this);
        $pagingData = new PagingItem();
        $createDateTime = $requestData['createDateTime'];

        try {
            if ($createDateTime === '') {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                $requestData['createDateTime'] = $createDateTime;

                //・ワークデータを登録
                $this->logger->debug('Tkr042Controller->loadMeisai：[WTK_支払通知書一覧]ワークデータ登録');
                $dao->insertWorkTable($createDateTime, $requestData);

                //・初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //・ワークデータ更新
                $this->logger->debug('Tkr042Controller->loadMeisai：[WTK_支払通知書一覧]ワークデータ更新');
                $dao->updateWorkByRequestData($createDateTime, $requestData);
                if ($requestData['shoriMode'] === 'allOn' || $requestData['shoriMode'] === 'allOff') {
                    //全選択(解除)ボタン押下時、選択ﾌﾗｸﾞを全て更新する
                    $dao->updateWorkForAllSelectButton($createDateTime, $requestData);
                }

                //・指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //・ワークデータのレコードを取得
            $this->logger->debug('Tkr042Controller->loadMeisai：[WTK_支払通知書一覧]ワークデータのレコードを取得');
            $pagingData = $dao->selectSearchMeisai($createDateTime, $pagingData, $requestData);
            $existsPreviewTargetOutView = $dao->selectExistsPreviewTargetOutView($createDateTime, $pagingData) ? '1' : '0';
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tkr042Controller->loadMeisai：ワーク操作処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData', 'existsPreviewTargetOutView'));
    }

    /**
     * 帳票生成。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr042/preview で呼ばれる。
     */
    public function preview()
    {
        $this->logger->operation('帳票生成');
        $this->logger->debug('Tkr042Controller->preview：帳票生成' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tkr042Dao($this);
        $shoriId = '';
        $batchId = '';

        //画面から検索値を取得
        $requestData = $this->request->getData();
        $workCreateDateTime = $requestData['createDateTime'];

        try {
            //・ワークデータ更新
            $this->logger->debug('Tkr042Controller->loadMeisai：[WTK_支払通知書一覧]ワークデータ更新');
            $dao->updateWorkByRequestData($workCreateDateTime, $requestData);

            $shoriId = $this->transaction(function () use ($dao, $requestData, $workCreateDateTime) {
                $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //・[L_プレビューログF], [L_プレビュー検索条件F] 登録処理と処理IDの取得
                $shoriId = $dao->insertPreviewLogTables($createDateTime, $requestData, $this->getProgramId());
                //帳票出力用のワーク作成
                $dao->insertWorkForPdf($createDateTime, $workCreateDateTime, $requestData);
                return $shoriId;
            }, $dao->getConnectionNo());

            //バッチ起動
            $command = AspitPath::getPathOfBatchDotNet() . '\TKP050\TKP050.exe ' . $shoriId;
            $this->logger->debug('Tkr042Controller->preview：バッチ起動：' . $command);
            $result = $this->requestBatchCommand($command);
            $batchId = $result['batchId'];
            if ($batchId === '') {
                $resultCode = $result['resultCode'];
                $resultMessage = $result['resultMessage'];
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
            if ($resultCode !== CODE_SUCCESSFUL) {
                //バッチエラー時、ログから削除
                $dao->deletePreviewLogTables($shoriId);
            }
        } catch (AspitException $e) {
            $this->logger->error('Tkr042Controller->preview：帳票生成エラーー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * 帳票生成待ち合わせ。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr042/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tkr042Controller->waitPreview：帳票生成待ち合わせ' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];

        $dao = new Tkr042Dao($this);

        //・バッチ
        $batchStatus = $this->selectBatchStatus($batchId);
        $resultCode = $batchStatus['resultCode'];
        $resultMessage = $batchStatus['resultMessage'];

        try {
            switch ($resultCode) {
                case CODE_SUCCESSFUL:
                case CODE_PROCESSING:
                    //・処理IDをもとに処理ステータスを取得
                    $status = $dao->selectPreviewStatus($shoriId);
                    break;
                default:
                    //・バッチ起動時に異常終了
                    $status = LStatusCode::NG;
                    //・プレビューログテーブルの[処理ｽﾃｰﾀｽ]を999(異常終了)に更新
                    $dao->updatePreviewLogStatus_ProcessingToFailed($shoriId);
                    break;
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tkr041Controller->waitDownload：プレビュー待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 出力履歴レイヤーHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr042/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('出力履歴レイヤーHTML読み込み処理');
        $this->logger->debug('Tkr042Controller->loadHistoryLayer：出力履歴レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tkr042Dao($this);
        $keepDays = Tkr042Controller::PREVIEW_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {
            //・ダウンロードログテーブルのレコード取得
            $this->logger->debug('Tkr042Controller->loadHistoryLayer：プレビューログテーブルのレコード取得');
            $previewLogList = $dao->selectPreviewLog($this->getFCMode(), $keepDays);
            if ($previewLogList) {
                $this->logger->debug('Tkr042Controller->loadHistoryLayer：プレビュー検索条件テーブルのレコード取得');
                $previewCriteriaList = $dao->selectPreviewCriteria($this->getFCMode(), $keepDays);
            }

            //・現在日時から１時間以内に開始された未処理レコードの有無を判定する
            $borderTimestamp = date_create_immutable('now -1 hour')->getTimestamp();
            foreach ($previewLogList as $previewLog) {
                if ($previewLog['処理ｽﾃｰﾀｽ'] < LStatusCode::SUCCESSFUL && $borderTimestamp < strtotime($previewLog['作成日時'])) {
                    $existsProcessing = true;
                    break;
                }
            }

            $resultCode = CODE_SUCCESSFUL;
            $resultMessage = '';
        } catch (AspitDatabaseException $e) {
            $this->logger->error('Tkr042Controller->loadHistoryLayer：出力履歴レイヤーHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'previewLogList', 'previewCriteriaList', 'existsProcessing', 'openTimestamp', 'keepDays'));
    }

    /**
     * 帳票ファイルダウンロード。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr042/downloadFile で呼ばれる。
     *
     * @return Response|null ダウンロードレスポンス
     */
    public function downloadFile()
    {
        $this->logger->operation('帳票ファイルダウンロード');
        $this->logger->debug('Tkr042Controller->downloadFile：帳票ファイルダウンロード' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'sourceType' => '',
            'shoriId'    => '',
        ];
        $sourceType = $requestData['sourceType'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tkr042Dao($this);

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
                $this->logger->error('Tkr042Controller->downloadFile：ダウンロード失敗：ファイルが見つからないかアクセスできません：' . $filePath);
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            }

            //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
            $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
            // レスポンスオブジェクトを返すとコントローラーがビューの描画を中止します
            return $response;
        } catch (AspitException $e) {
            $this->logger->error('Tkr042Controller->downloadFile：ダウンロード失敗：', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        } catch (Exception $e) {
            $this->logger->error('Tkr042Controller->downloadFile：ダウンロード失敗：' . strval($e));
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', 'ダウンロードに失敗しました。アスピット管理者にご連絡ください。');
            return null;
        }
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
