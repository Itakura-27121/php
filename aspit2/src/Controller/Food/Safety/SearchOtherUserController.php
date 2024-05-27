<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Enum\Food\TenpoKubun;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Utility\DateTimeUtility;
use App\Controller\Food\BaseAspitFoodController;
use App\Controller\Food\BaseAspitSafetyController;
use App\Controller\Food\Safety\Dao\SearchOtherUserDao;


/**
 * 検索レイヤ(他社検索)表示処理用のコントローラー。
 *
 * URL:/ASPIT_BASE/food/api/searchlayer/ と対応。
 *
 * @category Controller
 * @version  Rev 23.6.28  V2A9-98食の安心情報サービス　リニューアル 新規作成 by 徳永
 * @version  Rev 24.5.27  V2A9-98食の安心情報サービス　リニューアル 検索結果が0件の場合のエラーに対応 by 村山
 */
class SearchOtherUserController extends BaseAspitSafetyController
{
    //region 定数
    /** 画面Revision。 */
    const REVISION = '24.5.27';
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
    }

    /**
     * 検索条件画面初期表示。
     *
     * URL:/ASPIT_BASE/food/safety/fmf250/index で呼ばれる。
     */
    public function index()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SearchOtherUserController->index：検索レイヤ初期表示：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData();
        $this->viewBuilder()->setTemplate($requestData['type']);
        $this->set(compact('requestData'));
    }

    /**
     * ユーザ検索レイヤ（他社検索：固有版）表示処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf250/loadSearchLayer で呼ばれる。
     */
    public function loadSearchLayer()
    {
        $this->logger->debug('SearchOtherUserController->loadSearchLayer：「ユーザ検索レイヤ（他社検索：固有版）」の検索レイヤ表示');
        $this->set('requestData', $this->request->getData());
    }

    /**
     * ユーザ検索レイヤ（他社検索：固有版）表示処理。
     *
     * URL:/ASPIT_BASE/food/safety/fmf250/loadSearchLayerMeisai で呼ばれる。
     */
    public function loadSearchLayerMeisai()
    {
        $this->logger->debug('SearchOtherUserController->loadSearchLayerMeisai：「ユーザ検索レイヤ（他社検索：固有版）」の検索レイヤ明細表示');
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1'];
        $currentSelected = explode(',', $requestData['currentSelected']);
        // リストデータ取得処理
        $errorTemplate = 'error';
        try {
            $dao = new SearchOtherUserDao($this);
            if ($dao->useCustomErrorPage($requestData)) {
                $errorTemplate = $requestData['type'] . 'error';
            }
            $pagingData = new PagingItem();
            if (!($requestData['limit'])) {
                //初回は１ページ目を表示
                $pagingData->limit = (int)$requestData['pageLimit'];
                $pagingData->page = 1;
            } else {
                //指定ページへのページネーション
                $pagingData->limit = (int)$requestData['limit'];
                $pagingData->page = (int)$requestData['page'];
            }

            $pagingData = $dao->selectPageData($requestData, $pagingData);
            $this->logger->debug('SearchOtherUserController->loadSearchLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total > 0) {
                $this->set(compact('requestData', 'pagingData', 'currentSelected'));
            } else {
                $this->viewBuilder()->setTemplate($errorTemplate);
                $resultCode = CODE_NO_RECORD;
                $resultMessage = $this->getMessage($resultCode);
                $this->set(compact('resultCode', 'resultMessage'));
            }

        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchOtherUserController->loadSearchLayerMeisai失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), $e, var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate("error");
            $resultMessage = $this->getMessage($e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR);
            $this->set(compact('resultMessage'));
        }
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
