<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SfMakerSearchLayerDao;
use App\Controller\Food\BaseAspitApiController;


/**
 * 食の安心用の「メーカー」検索レイヤ表示処理用のコントローラー。
 *
 * URL:/ASPIT_BASE/food/api/sf-sf-maker-search-layer/ と対応。
 *
 * @category Controller
 * @version  Rev 23.9.11  V2A9-98 食の安心情報サービス　リニューアル（s-1162） by 吉村
 * @version  Rev 24.8.29  V2A9-1114 【保守対応】メーカー名検索について（help-12261） by 川村
 */
class SfMakerSearchLayerController extends BaseAspitApiController
{

    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/api/sf-maker-search-layer/index で呼ばれる。
     */
    public function index()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SfMakerSearchLayerController->index：「メーカー」検索レイヤ初期表示：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData();
        $this->set(compact('requestData'));
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/api/sf-maker-search-layer/load-layer-meisai で呼ばれる。
     */
    public function loadLayerMeisai()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SfMakerSearchLayerController->loadLayerMeisai：明細表示処理：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData() + ['fdbKbn' => '', 'pageLimit' => '10', 'name' => '', 'limit' => '', 'page' => '1'];

        // リストデータ取得処理
        $dao = new SfMakerSearchLayerDao($this);
        $pagingData = new PagingItem();
        try {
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
            $this->logger->debug('SfMakerSearchLayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total > 0) {
                $resultCode = CODE_SUCCESSFUL;
                $this->set(compact('requestData', 'pagingData', 'resultCode'));
            } else {
                $this->viewBuilder()->setTemplate('error');
                $resultCode = CODE_NO_RECORD;
                $resultMessage = $this->getMessage($resultCode);
                $this->set(compact('resultCode', 'resultMessage'));
            }
        } catch (AspitDatabaseException $e) {
            $this->logger->error(sprintf("SfMakerSearchLayerController->loadLayerMeisai失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), $e, var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate('error');
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $this->set(compact('resultCode', 'resultMessage'));
        }
    }

}
