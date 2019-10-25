<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\Xxx03test\Dao\BatchSqlTestDao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「[Z_バッチ実行SQL]のテスト」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx03test/batchSqlTest/ と対応。
 *
 * @category Controller
 * @version  Rev 18.10.22 No.99_999 ＮＮＮ 新規作成 by 吉村
 */
class BatchSqlTestController extends BaseAspitXxx03testController
{
    /** 画面Revision。 */
    const REVISION = '18.10.22';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;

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
        $this->AspitAuth->disableAuthorizeValidator();
    }


    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/batchSqlTest/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        $this->logger->operation('「[Z_バッチ実行SQL]のテスト」画面初期表示');
        $this->logger->debug('BatchSqlTestController->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(99999, 0);
        $this->browserTitle = '[Z_バッチ実行SQL]のテスト';
        $this->mainTitle = '[Z_バッチ実行SQL]のテスト';
        $this->subTitle = '';

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_LOAD_MEISAI', 'batchSqlTest', 'loadMeisai');
        $this->addJsUrlParameter('URL_INSERT_FOR_DOWNLOAD', 'batchSqlTest', 'insertForDownload');
        $this->addJsUrlParameter('URL_WAIT_FOR_DOWNLOAD', 'batchSqlTest', 'waitForDownload');
        $this->addJsUrlParameter('URL_LOAD_LAYER_DOWNLOAD_HISTORY', 'batchSqlTest', 'loadLayerDownloadHistory');

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/batchSqlTest/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('HTML読み込み処理');
        $this->logger->debug('BatchSqlTestController->loadMeisai：HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime'  => '',
                'protoCodeFrom'   => '',
                'protoCodeTo'     => '',
                'protoCodeList'   => '',
                'protoCodeMethod' => '',
            ];
        $dao = new BatchSqlTestDao($this);
        $pagingData = new PagingItem();
        try {
            if ($meisaiFormData['createDateTime'] === '') {
                $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                //[WZ_PHPプロトタイプ用]ワークデータを作成
                $this->logger->debug('BatchSqlTestController->loadView02：[WZ_PHPプロトタイプ用]ワークデータを作成');
                $dao->insertWorkBySearchCriteria($meisaiFormData['createDateTime'], $meisaiFormData);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
            }

            //[WZ_PHPプロトタイプ用]ワークデータのレコードを取得
            $this->logger->debug('BatchSqlTestController->loadView02：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectWorkPagingItem($meisaiFormData['createDateTime'], $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData', 'meisaiFormData'));
    }

    /**
     * ダウンロードの前処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/batchSqlTest/insertForDownload で呼ばれる。
     */
    public function insertForDownload()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('BatchSqlTestController->download：ダウンロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData()
            + [
                'createDateTime'  => date_create_immutable('now')->format(DateTimeUtility::DATE_TIME),
                'protoCodeFrom'   => '',
                'protoCodeTo'     => '',
                'protoCodeList'   => '',
                'protoCodeMethod' => '',
            ];
        $dao = new BatchSqlTestDao($this);
        try {
            //[WZ_PHPプロトタイプ用]ワークデータを作成するSQLを[Z_バッチ実行SQL]及び、[Z_バッチ実行SQLパラメータ]に登録。
            $this->logger->debug('BatchSqlTestController->loadView02：[WZ_PHPプロトタイプ用]ワークデータを作成');
            $shoriId = $dao->insertBatchSql_ForInsertWorkBySearchCriteria($requestData['createDateTime'], $requestData);

            //exe起動し続く処理は待ち合わせ・・・・・・が本筋の処理だが、このプログラムは動作確認用なので省略
            if ($shoriId > 0) {
                //簡易実装
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = "処理ID＝{$shoriId}で[Z_バッチ実行SQL]及び、[Z_バッチ実行SQLパラメータ]に登録しました。";
            } else {
                $resultCode = CODE_UNEXPECTED_ERROR;
                $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $e->getMessage();
        }


        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
    }


    /**
     * 待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/batchSqlTest/waitForDownload で呼ばれる。
     */
    public function waitForDownload()
    {
        $this->logger->operation('待ち合わせ処理');
        $this->logger->debug('BatchSqlTestController->waitForDownload：待ち合わせ処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //exeの待ち合わせ・・・・・・が本筋の処理だが、このプログラムは動作確認用なので省略
        $result = [
            'resultCode'    => CODE_SUCCESSFUL,
            'resultMessage' => '',
        ];

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }
    /**
     * 履歴レイヤHTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/batchSqlTest/loadLayerDownloadHistory で呼ばれる。
     */
    public function loadLayerDownloadHistory()
    {
        $this->logger->operation('レイヤHTML読み込み処理');
        $this->logger->debug('BatchSqlTestController->loadLayerDownloadHistory：レイヤHTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //履歴テーブルからダウンロード履歴取得・・・が本筋の処理だが、このプログラムは動作確認用なので省略
        $resultCode = CODE_SUCCESSFUL;
        $resultList = [
            [
                'CODE' => '1111',
                'NAME' => '名称１',
            ],
            [
                'CODE' => '2222',
                'NAME' => '名称２',
            ],
        ];

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'resultList'));
    }

    /**
     * ダウンロードの処理。
     *
     * URL:/ASPIT_BASE/food/xxx03test/batchSqlTest/download で呼ばれる。
     */
    public function download()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('BatchSqlTestController->download：ダウンロード処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        //ダウンロード履歴レイヤで呼ばれてダウンロード処理・・・が本筋の処理だが、このプログラムは動作確認用なので省略
//        $fileName = $this->request->getData('fileName');

        //・ダウンロード対象の取得処理
//        if ($fileName) {
//            if ($this->request->getData('isFileServer')) {
//                $filePath = AspitPath::getPathOfFileServerPdf() . DS . $fileName;
//            } else {
//                $filePath = AspitPath::getPathOfPdf() . DS . $fileName;
//            }
//        } else {
        $fileName = 'downloadResponse.pdf';
        $filePath = TESTS . 'dummy.pdf';
//        }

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
        //・テーマを指定 TODO: 不要な場合は削除してください
        //if ($this->isSmartphone()) {
        //    $this->viewTheme = 'Smartphone';
        //}
        //if ($this->isTablet()) {
        //    $this->viewTheme = 'Tablet';
        //}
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
