<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\Fmf250Dao;

/**
 * 「商品情報承認ルートマスタ」画面の業務画面コントローラー。
 *
 * URL:/ASPIT_BASE/food/safety/fmf250/ と対応。
 *
 * @category Controller
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.1.29  V2A9-98食の安心情報サービス　リニューアル 改修 by 村山
 * @version  Rev 24.5.20  V2A9-1037 Fullstar 、チャットBOT埋め込み対応の件(help-11479) by 阿部
 * @version  Rev 24.9.19  V2A9-1053 チャットボット、Fullstarの画面埋込共通化の改修（s-1332） by 白水
 * @version  Rev 25.3.10  V2A9-1156 食の安心情報サービス機能拡張の件 (s-1371) by 伊藤
 */
class Fmf250Controller extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '25.3.10';
    /** 表示件数初期値。 */
    const PAGE_LIMIT_DEFAULT = 10;
    /** 検索結果上限値。 */
    const SEARCH_RESULT_LIMIT = 100000;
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
        //pc、タブレット許可
        $this->AspitAuth->disableSmartphone();
    }

    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf250/index で呼ばれる。
     */
    public function index()
    {

        $this->logger->operation('「商品情報承認ルートマスタ」画面初期表示');
        $this->logger->debug('Fmf250Controller->index：検索画面');

        try {
            //・業務基盤コントローラーの初期表示用処理を呼ぶ
            //（業務基盤変数初期化・AspitFoodViewとaspit_foodレイアウトの指定）
            parent::initializeForIndexPage(22006, 0);

            //・変数初期化処理
            $dao = new Fmf250Dao($this);

            //・画面JavaScriptの変数初期化用配列への追加
            $this->addJsUrlParameter('URL_LOAD_MEISAI', 'fmf250', 'loadMeisai');
            //ユーザ区分の受け渡し
            $this->addJsStringParameter('USER_TYPE', $this->getAspitSession()->workUserType());
            //ユーザ検索レイヤ（他社検索：固有版）
            $this->addJsUrlParameter('URL_LOAD_SEARCH_LAYER', 'searchOtherUser', 'loadSearchLayer');

            // 食の安心機能の使用区分チェック
            if (!($dao->selectExistFDBKubun())) {
                $this->viewBuilder()->setTemplate('error');
                $this->set('resultMessage', '食の安心機能を使用しない設定となっています。本画面は利用できません。');
            } else {
                // 承認機能の使用区分チェック
                if (!($dao->selectExistShoninKubun())) {
                    $this->viewBuilder()->setTemplate('error');
                    $this->set('resultMessage', '承認機能を使用しない設定となっています。本画面は利用できません。');
                }
            }

        } catch (AspitException $e) {
            $this->logger->error('{ProgramId}Controller->index：検索画面エラー', $e);
            $this->viewBuilder()->setTemplate('error');
            $this->set('resultMessage', $this->getMessage($e->getCode()));
        }
    }

    /**
     * 明細画面HTML読み込み処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf250/loadMeisai で呼ばれる。
     */
    public function loadMeisai()
    {
        $this->logger->operation('明細画面HTML読み込み処理');
        $this->logger->debug('Fmf250Controller->loadMeisai：明細画面HTML読み込み処理' . var_export($this->request->getData(), TRUE));

        //・変数初期化処理
        $requestData = $this->request->getData();
        $requestData += [
            'createDateTime'        => '',
            'pageLimit'             => self::PAGE_LIMIT_DEFAULT,
            'shoninRouteCodeFrom'   => '',
            'shoninRouteCodeTo'     => '',
            'shoninRouteCodeMethod' => '',
            'shoninRouteName'       => '',
            'shoninRouteNameMethod' => '',
            'shonintantoUser'       => '',
            'shoninOrderMethod'     => '',
            'shoninOrderUser'       => '',
        ];

        $dao = new Fmf250Dao($this);
        $pagingData = new PagingItem();

        try {
            if ($requestData['createDateTime'] === '') {
                $requestData['createDateTime'] = date_create_immutable()->format(DateTimeUtility::DATE_TIME);
                //ワークデータの登録
                $dao->insertWorkTableList($requestData['createDateTime'], $requestData);
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            //表示データをワークより取得
            $pagingData = $dao->selectSearchMeisai($requestData['createDateTime'], $pagingData);

            if ($pagingData->total === 0) {
                // 結果0件
                $resultCode = CODE_NO_RECORD;
            } else if ($pagingData->total > self::SEARCH_RESULT_LIMIT) {
                // 件数オーバー
                $resultCode = CODE_SEARCHED_RECORD_LIMIT_OVER;
            } else {
                $resultCode = CODE_SUCCESSFUL;
            }
        } catch (AspitDatabaseException $e) {
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
        }

        //・画面固有View変数の初期化
        $this->set(compact('resultCode', 'pagingData', 'requestData'));
    }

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
