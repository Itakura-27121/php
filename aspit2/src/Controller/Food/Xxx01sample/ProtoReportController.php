<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitXxx01sampleController;
use App\Controller\Food\Xxx01sample\Dao\ProtoReportDao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「プロトタイプ＋帳票」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx01sample/protoReport/ と対応。
 *
 * @category Controller
 * @version  {History}
 */
class ProtoReportController extends BaseAspitXxx01sampleController
{
    /** 画面Revision。 */
    const REVISION = '{Revision}';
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
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/protoReport/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        //TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。
        $this->logger->debug('「プロトタイプ＋帳票」画面初期表示');
        $this->logger->debug('ProtoReportController->index：検索画面');
        if ($this->isEdge()) {
            $this->logger->debug('Edgeでのアクセスの模様');
        }
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(99999, 0);
        //・タイトルを上書き・・・
        $this->mainTitle = 'プロトタイプ＋帳票';
        $this->subTitle = '帳票出力のサンプルです。プレビューはワークから帳票を作成して表示、履歴プレビューはファイルサーバのPDFを表示です。';

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        //・必須マスタ存在チェック

        //・画面JavaScriptの変数初期化用配列への追加
        $this->addJsUrlParameter('URL_PREVIEW', 'protoReport', 'preview');
        $this->addJsUrlParameter('URL_WAIT_PDF', 'protoReport', 'waitPdf');
        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * 帳票出力要求処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/protoReport/preview で呼ばれる。
     */
    public function preview()
    {
        //TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。
        $this->logger->operation('帳票出力要求処理');
        $this->logger->debug('ProtoReportController->preview：帳票出力要求処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $dao = new ProtoReportDao($this);
        $createDateTime = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);

        try {
            //・ワーク作成
            $dao->insertWorkForPdf($createDateTime);
            //・ワーク抽出ＳＱＬ構築と存在チェック
            $pdfSql = $dao->selectExistWorkAndGetPdfSql($createDateTime);
        } catch (AspitException $e) {
            $this->logger->error('ProtoReportController->preview：帳票出力要求失敗：' . strval($e));
            $result = [
                'resultCode'    => $e->getCode(),
                'resultMessage' => $e->getMessage(),
                'batchId'       => '',
            ];
            //返却形式をJSON指定
            $this->response->type('json');
            //結果返却
            $this->set(compact('result'));
            return;
        }
        //・帳票出力要求の送信→処理IDの取得
        $result = $this->requestPdf('sample_2.xml', $pdfSql);

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
    }

    /**
     * 帳票待ち合わせ処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/protoReport/wait-pdf で呼ばれる。
     */
    public function waitPdf()
    {
        //TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。
        $this->logger->operation('帳票待ち合わせ処理');
        $this->logger->debug('ProtoReportController->waitPdf：帳票待ち合わせ処理：' . var_export($this->request->getData(), TRUE));

        //終了判定処理
        $requestData = $this->request->getData();
        $result = $this->selectBatchStatusAndCheckPdf($requestData['batchId'], $requestData['fileName']);

        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set($result);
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
        //RequireSmartphone//if ($this->isSmartphone()) {
        //RequireSmartphone//    $this->viewTheme = 'Smartphone';
        //RequireSmartphone//}
        //RequireTablet//if ($this->isTablet()) {
        //RequireTablet//    $this->viewTheme = 'Tablet';
        //RequireTablet//}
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
