<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Utility\AspitPath;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitXxx01sampleController;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「プロトタイプ＋ＤＬ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx01sample/protoDownload/ と対応。
 *
 * @category Controller
 * @version  {History}
 */
class ProtoDownloadController extends BaseAspitXxx01sampleController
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
     * URL:/ASPIT_BASE/food/xxx01sample/protoDownload/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        //TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。
        $this->logger->debug('「プロトタイプ＋ＤＬ」画面初期表示');
        $this->logger->debug('ProtoDownloadController->index：検索画面');

        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(99999, 0);
        //・タイトルを上書き・・・
        $this->mainTitle = 'プロトタイプ＋帳票';
        $this->subTitle = 'ファイルダウンロードのサンプルです';

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        //・必須マスタ存在チェック

        //・画面JavaScriptの変数初期化用配列への追加

        //・画面固有View変数の初期化
        $this->set(compact('searchFormData'));
    }

    /**
     * ファイルダウンロード処理。
     *
     * URL:/ASPIT_BASE/food/xxx01sample/protoDownload/download-file で呼ばれる。
     */
    public function downloadFile()
    {
        $this->logger->operation('ダウンロード処理');
        $this->logger->debug('ProtoDownloadController->download：ダウンロード処理：' . var_export($this->request->getData(), TRUE));

        $fileName = $this->request->getData('fileName');
        $isFileServer = boolval($this->request->getData('isFileServer'));
        if ($fileName) {
            if ($isFileServer) {
                $filePath = AspitPath::getPathOfFileServerPdf() . DS . $fileName;
            } else {
                $filePath = AspitPath::getPathOfPdf() . DS . $fileName;
            }
        } else {
            $fileName = 'downloadResponse.pdf';
            $filePath = TESTS . 'dummy.pdf';
        }

        //・ダウンロード処理（※ファイル名はRFC 3986 に基づき URL エンコード）
        $response = $this->response->withFile($filePath, ['download' => true, 'name' => rawurlencode($fileName)]);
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
