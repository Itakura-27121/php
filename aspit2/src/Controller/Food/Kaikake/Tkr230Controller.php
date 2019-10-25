<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Kaikake;

//インポート
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitKaikakeController;
use App\Controller\Food\Kaikake\Dao\Tkr230Dao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「請求書・支払通知書発行」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/kaikake/tkr230/ と対応。
 *
 * @category Controller
 * @version  Rev 19.6.3   No19_006  No.19_006  請求書・支払通知書発行機能_東洋観光要望(s-868) 新規作成 by 村井
 * @version  Rev 19.9.20  No19_006  請求書・支払通知書発行機能_東洋観光要望(s-868) by 川村
 */
class Tkr230Controller extends BaseAspitKaikakeController
{
    //region 定数
    /** 画面Revision */
    const REVISION = '19.10.15';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** ダウンロード履歴表示日数　直近3日 */
    const DOWNLOAD_HISTORY_KEEP_DAYS = 3;
    /** 買掛締処理未完了 */
    const CODE_TKR240_ERROR_EXIST_UNTREATED_KAIKAKE = '2901';
    //endregion

    /** @var string FCMode */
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
     * 出力条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr230/index で呼ばれる。
     */
    public function index()
    {
        $this->logger->operation('出力条件画面初期表示');
        $this->logger->debug('Tkr230Controller->index：出力条件画面初期表示');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(11004, 0);

            //・変数初期化処理
            $dao = new Tkr230Dao($this);
            $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);

            //・必須マスタ存在チェック
            // [MNT_個別_請求対象地区情報]より事業部名リストの取得
            $chikuList = $dao->selectSeikyuTargetChiku();
            // [MNT_個別_仕入先別システム利用料料率]の存在チェック
            $shiiresakiList = $dao->selectShiiresakiSystemChargeRate();

            //全て登録されていない場合マスタチェックエラー
            if (count($chikuList) === 1 && count($shiiresakiList['請求書']) === 1 && count($shiiresakiList['支払通知書']) === 1) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', $this->getMessage(CODE_MASTER_IS_NOT_REGISTERED, '請求対象地区情報、仕入先別システム利用料料率'));
                return;
            }

            $searchFormData['minYear'] = date_create_immutable('today')->modify('-1 year')->format('Y');
            $searchFormData['maxYear'] = date_create_immutable('today')->format('Y');

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_PREVIEW', 'tkr230', 'preview');
            $this->addJsUrlParameter('URL_WAIT_PREVIEW', 'tkr230', 'waitPreview');
            $this->addJsUrlParameter('URL_LOAD_HISTORY_LAYER', 'tkr230', 'loadHistoryLayer');
            $this->addJsUrlParameter('URL_LOAD_LAYER_SEARCH_SHIIRESAKI', 'tkr230', 'loadLayerSearchShiiresaki');
            $this->addJsUrlParameter('URL_LOAD_SEARCH_SHIIRESAKI_MEISAI', 'tkr230', 'loadSearchShiiresakiMeisai');

            //・画面固有View変数の初期化
            $this->set(compact('searchFormData', 'chikuList', 'shiiresakiList'));
        } catch (AspitException $e) {
            $this->logger->error('Tkr230Controller->index：出力条件画面初期表示エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 帳票出力。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr230/preview で呼ばれる。
     */
    public function preview()
    {
        $this->logger->operation('帳票出力');
        $this->logger->debug('Tkr230Controller->preview：帳票出力' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tkr230Dao($this);
        $shoriId = '';
        $batchId = '';

        //画面から検索値を取得
        $requestData = $this->request->getData();

        try {
            //対象月度の買掛締が完了しているか
            if (!$dao->selectExistUntreatedKaikake($requestData)) {

                $shoriId = $this->transaction(function () use ($dao, $requestData) {
                    $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

                    //[W_バッチ連携抽出条件],[W_バッチ連携抽出条件_選択地区]または[W_バッチ連携抽出条件_選択仕入先]登録処理
                    $dao->insertBatchCriteriaTables($createDateTime, $requestData);

                    //・[L_プレビューログF], [L_プレビュー検索条件F] 登録処理と処理IDの取得
                    $shoriId = $dao->insertPreviewLogTables($createDateTime, $requestData, $this->getProgramId());

                    return $shoriId;
                }, $dao->getConnectionNo());

                //バッチ起動
                $command = AspitPath::getPathOfBatchDotNet() . '\TKP230\TKP230.exe ' . $shoriId;
                $this->logger->debug('Tkr230Controller->preview：バッチ起動：' . $command);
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

            } else {
                $resultCode = self::CODE_TKR240_ERROR_EXIST_UNTREATED_KAIKAKE;
                $resultMessage = '買掛締を実施後、再度実施してください。';
            }
        } catch (AspitException $e) {
            $this->logger->error('Tkr230Controller->preview：帳票生成処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'requestData'));
    }

    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr230/waitPreview で呼ばれる。
     */
    public function waitPreview()
    {
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('Tkr230Controller->waitPreview：帳票生成待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $batchId = $requestData['batchId'];
        $shoriId = $requestData['shoriId'];
        $dao = new Tkr230Dao($this);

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
            $this->logger->error('Tkr230Controller->waitDownload：プレビュー待ち合わせ処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $status = LStatusCode::NG;
        }

        //・JSON形式で結果返却
        $this->response->type('json');
        $this->set(compact('resultCode', 'resultMessage', 'batchId', 'shoriId', 'status'));
    }

    /**
     * 出力履歴HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr230/loadHistoryLayer で呼ばれる。
     */
    public function loadHistoryLayer()
    {
        $this->logger->operation('プレビュー履歴レイヤーHTML読み込み処理');
        $this->logger->debug('Tkr230Controller->loadHistoryLayer：プレビュー履歴レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tkr230Dao($this);
        $keepDays = self::DOWNLOAD_HISTORY_KEEP_DAYS;
        $openTimestamp = date_create_immutable('now')->getTimestamp();
        $existsProcessing = false;

        try {
            //・プレビューログテーブルのレコード取得
            $this->logger->debug('Tkr230Controller->loadHistoryLayer：プレビューログテーブルのレコード取得');
            $previewLogList = $dao->selectPreviewLog($this->getFCMode(), $keepDays);
            if ($previewLogList) {
                $this->logger->debug('Tkr230Controller->loadHistoryLayer：プレビュー検索条件テーブルのレコード取得');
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
            $this->logger->error('Tkr230Controller->loadHistoryLayer：プレビュー履歴レイヤーHTML読み込み処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultMessage', 'previewLogList', 'previewCriteriaList', 'existsProcessing', 'openTimestamp', 'keepDays'));
    }

    /**
     * 仕入先検索レイヤー読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr230/loadLayerSearchShiiresaki で呼ばれる。
     */
    public function loadLayerSearchShiiresaki()
    {
        $this->logger->operation('仕入先検索レイヤーHTML読み込み処理');
        $this->logger->debug('Tkr230Controller->loadLayerSearchShiiresaki：仕入先検索レイヤーHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();

        //・画面固有View変数の初期化
        $this->set(compact('requestData'));
    }

    /**
     * 仕入先検索レイヤー読み込み処理。
     *
     * URL:/ASPIT_BASE/food/kaikake/tkr230/loadSearchShiiresakiMeisai で呼ばれる。
     */
    public function loadSearchShiiresakiMeisai()
    {
        $this->logger->operation('仕入先検索レイヤー明細表示処理');
        $this->logger->debug('Tkr230Controller->loadSearchShiiresakiMeisai：仕入先検索レイヤー明細表示処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new Tkr230Dao($this);
        $requestData = $this->request->getData();
        $requestData += [
            'limit' => '',
            'page'  => '1'
        ];
        $resultCode = CODE_SUCCESSFUL;

        try {
            $pagingData = new PagingItem();
            if (!($requestData['limit'])) {
                //初回は１ページ目を表示selectSearchMeisai
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }
            $pagingData = $dao->selectSearchMeisai($requestData, $pagingData);

            $this->logger->debug('SearchlayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            }
        } catch (AspitException $e) {
            $this->logger->error('Tkr230Controller->loadSearchShiiresakiMeisai：仕入先検索レイヤー明細表示処理エラー', $e);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'requestData', 'pagingData'));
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
     * @return string FCMode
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
