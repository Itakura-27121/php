<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx02mock;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitXxx01sampleController;
use App\Controller\Food\Xxx01sample\Dao\PrototypeDao;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 「プロトタイプ」画面のスマートフォン版画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/xxx02mock/prototype/ と対応。
 *
 * @category Controller
 * @version  {History}
 */
class PrototypeController extends BaseAspitXxx01sampleController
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
     * 業務モジュールCSSを強引に上書き。
     *
     * @return string 業務モジュールCSS。
     * @see BaseAspitFoodController
     */
    protected function getModuleCss(): string
    {
        return 'Food/Hacchu.css';
    }

    /**
     * 共通で呼び出される初期処理。
     */
    public function initialize()
    {
        //Aspit業務基盤コントローラーの初期処理を呼ぶ
        parent::initialize();
        //画面Revisionの設定
        $this->revision = self::REVISION;
        //TODO: 対応不可端末がある場合、以下のうち必要な行を有効にしてそれ以外を削除すること。 そうでない場合、この行と以下の行をコメントごと削除すること。
        //$this->AspitAuth->disablePc();
        //$this->AspitAuth->disableTablet();
        //$this->AspitAuth->disableSmartphone();
        //TODO: 通常のプログラムは、メニュー定義にプログラムを登録して、この行と次の行をコメントごと削除すること。
        //$this->AspitAuth->disableAuthorizeValidator();
        //TODO: ポップアップ画面の場合、以下の行を有効にすること。 そうでない場合、この行と次の行をコメントごと削除すること。
        //$this->setIsPopup();
    }

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx02mock/prototype/index で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function index()
    {
        //TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。
        $this->logger->debug('「プロトタイプ」画面初期表示');
        $this->logger->debug('PrototypeController->index：検索画面');
        //・業務基盤コントローラーの初期表示用処理を呼ぶ
        //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
        parent::initializeForIndexPage(99999, 0);

        //・変数初期化処理
        $this->baseDate = date_create_immutable('today')->format(DateTimeUtility::DATE);
        $searchFormData = [
            'pageLimit' => self::PAGE_LIMIT_DEFAULT,
        ];

        //・必須マスタ存在チェック
        //TODO: 店舗セレクトがある場合に店舗リストの存在チェックなど

        //・画面JavaScriptの変数初期化用配列への追加
        //TODO: URL以外に文字列や数値など必要に応じて
        $this->addJsUrlParameter('URL_LOAD_VIEW02', 'prototype', 'loadView02');
        $this->addJsUrlParameter('URL_LOAD_VIEW03', 'prototype', 'loadView03');
        $this->addJsUrlParameter('URL_UPDATE', 'prototype', 'update');

        //・画面固有View変数の初期化
        //TODO: index.ctpに渡す値を指定
        $this->set(compact('searchFormData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx02mock/prototype/loadView02 で呼ばれる。
     */
    public function loadView02()
    {
        //TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細表示処理');
        $this->logger->debug('PrototypeController->loadView02：明細表示処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $meisaiFormData = $this->request->getData()
            + [
                'createDateTime'  => '',
                'protoCodeFrom'   => '',
                'protoCodeTo'     => '',
                'protoCodeList'   => '',
                'protoCodeMethod' => '',
                'infiniteScroll'  => false,
            ];

        $dao = new PrototypeDao($this);
        $pagingData = new PagingItem();

        try {
            if ($meisaiFormData['infiniteScroll']) {
                //無限スクロールの場合はワーク更新なしでやってみる
                $pagingData->limit = (int)$meisaiFormData['limit'];
                $pagingData->page = (int)$meisaiFormData['page'];
            } else {
                if ($meisaiFormData['createDateTime'] === '') {
                    $meisaiFormData['createDateTime'] = date_create_immutable('now')->format(DateTimeUtility::DATE_TIME);
                    //[WZ_PHPプロトタイプ用]ワークデータを作成
                    $this->logger->debug('PrototypeController->loadView02：[WZ_PHPプロトタイプ用]ワークデータを作成');
                    $dao->insertWorkBySearchCriteria($meisaiFormData['createDateTime'], $meisaiFormData);
                    //初回は１ページ目を表示
                    if ($meisaiFormData['pageLimit'] === 'all') {
                        //無限スクロールの場合、初回は20件取得
                        $meisaiFormData['infiniteScroll'] = true;
                        $pagingData->limit = 20;
                    } else {
                        $pagingData->limit = (int)$meisaiFormData['pageLimit'];
                    }
                    $pagingData->page = 1;
                } else {
                    //[WZ_PHPプロトタイプ用]ワークデータ更新
                    $this->logger->debug('PrototypeController->loadView02：[WZ_PHPプロトタイプ用]ワークデータ更新');
                    $dao->updateWorkByMeisaiData($meisaiFormData['createDateTime'], $meisaiFormData);
                    //指定ページへのページネーション
                    $pagingData->limit = (int)$meisaiFormData['limit'];
                    $pagingData->page = (int)$meisaiFormData['page'];
                }
            }
            //[WZ_PHPプロトタイプ用]ワークデータのレコードを取得
            $this->logger->debug('PrototypeController->loadView02：[WZ_PHPプロトタイプ用]ワークデータのレコードを取得');
            $pagingData = $dao->selectWorkPagingItem($meisaiFormData['createDateTime'], $pagingData);
            if ($pagingData->total === 0) {
                $resultCode = CODE_NO_RECORD;
            } else {
                $resultCode = CODE_SUCCESSFUL;
                if ($meisaiFormData['infiniteScroll']) {
                    //無限スクロールの場合、ページ設定を再設定
                    if ($pagingData->page === 1) {
                        $pagingData->limit = 10;
                        $pagingData->page = 2;
                    }
                }
            }
        } catch (AspitException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //View変数の初期化
        $this->set(compact('pagingData', 'resultCode', 'meisaiFormData'));
    }

    /**
     * 新規登録レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/xxx02mock/prototype/loadView03 で呼ばれる。
     */
    public function loadView03()
    {
        //TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。
        $this->logger->operation('レイヤ表示');
        $this->logger->debug('PrototypeController->loadView03：レイヤ表示処理');

        //TODO: テンプレートでは特に処理の実装無し
    }

    /**
     * 明細更新処理。
     *
     * URL:/ASPIT_BASE/food/xxx02mock/prototype/update で呼ばれる。
     *
     * @throws AspitException DBエラー発生時
     */
    public function update()
    {
        //TODO: 各プログラムではプロトタイプの処理の残骸が残らないようにしてください。
        $this->logger->operation('明細更新処理');
        $this->logger->debug('PrototypeController->update：明細更新処理：' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $createDateTime = $this->request->getData('createDateTime');
        $dao = new PrototypeDao($this);

        //[WZ_PHPプロトタイプ用]ワークデータ更新
        $this->logger->debug('PrototypeController->update：[WZ_PHPプロトタイプ用]ワークデータ更新');
        $dao->updateWorkByMeisaiData($createDateTime, $this->request->getData());
        try {
            //TODO: transaction()内がトランザクション処理となり、正常時は自動的にコミットされます。AspitException時はロールバックされます。
            //TODO: transaction()に渡すfunction()に渡した引数は値渡しなので、結果がほしい場合はreturnしてください。
            //[Z_プロトタイプ用]の更新トランザクション処理
            $rowCount = $this->transaction(function () use ($dao, $createDateTime) {
                return $dao->updateTranByWork($createDateTime, $this->getLogonUserId(), date_create('now')->format('Y/m/d H:i:s'));
            }, $dao->getConnectionNo());
            if ($rowCount > 0) {
                //更新成功
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = $this->getMessage(CODE_UPDATE_SUCCESSFUL);
            } else {
                $resultCode = CODE_UNEXPECTED_ERROR;
                $resultMessage = $this->getMessage(CODE_UNEXPECTED_ERROR);
            }
        } catch (AspitException $e) {
            $resultCode = $e->getCode();
            $resultMessage = $e->getMessage();
            $this->logger->error('PrototypeController->update：dao->updateByWork失敗：' . strval($e));
        }


        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('resultCode', 'resultMessage'));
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
        if ($this->isSmartphone()) {
            $this->viewTheme = 'Smartphone';
        }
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
