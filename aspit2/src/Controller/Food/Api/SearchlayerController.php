<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api;

//インポート
use App\Common\Enum\UserType;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Controller\Food\Api\Dao\SelectboxDaoFactory;
use App\Controller\Food\BaseAspitApiController;
use Cake\Event\Event;
use Cake\Http\Response;


/**
 * 検索レイヤ表示処理用のコントローラー。
 *
 * URL:/ASPIT_BASE/food/api/searchlayer/ と対応。
 *
 * @category Controller
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.3.28  No.17_001 勤怠大改修PJ（s-682） index()のView変数に$isTenpoを追加。 by 吉村
 * @version  Rev 18.12.20 No.18_041 食材マスタ関連機能改修(s-715,s-756,s-798,s-797,s-802,s-847,s-859,s-873) 明細表示処理にて、'fixOnly'指定時は明細データ無しになるように修正。 by 吉村
 * @version  Rev 19.4.8   No.18_015 軽減税率対応(s-57) 検索レイヤのカスタムエラー画面対応 by 吉村
 * @version  V2A9-98食の安心情報サービス　リニューアル 仕入先対応 by 徳永
 */
class SearchlayerController extends BaseAspitApiController
{
    /**
     * 初期表示処理。
     *
     * URL:/ASPIT_BASE/food/api/searchlayer/index で呼ばれる。
     */
    public function index()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SearchlayerController->index：検索レイヤ初期表示：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData();
        $this->viewBuilder()->setTemplate($requestData['type']);
        $this->set(compact('requestData'));
        $this->set('isTenpo', ($this->getAspitSession()->workUserType() === UserType::TENPO));
        $this->set('userType', $this->getAspitSession()->workUserType());
    }

    /**
     * 明細表示処理。
     *
     * URL:/ASPIT_BASE/food/api/searchlayer/loadLayerMeisai で呼ばれる。
     */
    public function loadLayerMeisai()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SearchlayerController->loadLayerMeisai：明細表示処理：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData() + ['limit' => '', 'page' => '1', 'fixOnly' => 'false'];
        $currentSelected = explode(',', $requestData['currentSelected']);
        // リストデータ取得処理
        $errorTemplate = 'error';
        try {
            $dao = SelectboxDaoFactory::createSelectboxDao($this, $requestData['type']);
            if ($dao->useCustomErrorPage($requestData)) {
                $errorTemplate = $requestData['type'] . '_error';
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
            if ($requestData['fixOnly'] === 'true') {
                $pagingData->total = 0;
                $pagingData->data = [];
            } else {
                $pagingData = $dao->selectPageData($requestData, $pagingData);
            }
            $this->logger->debug('SearchlayerController->loadLayerMeisai：pagingData：' . var_export($pagingData, TRUE));
            if ($pagingData->total > 0) {
                $this->viewBuilder()->setTemplate($requestData['type'] . 'Meisai');
                $this->set(compact('requestData', 'pagingData', 'currentSelected'));
            } else {
                $this->viewBuilder()->setTemplate($errorTemplate);
                $resultCode = CODE_NO_RECORD;
                $resultMessage = $this->getMessage($resultCode);
                $this->set(compact('resultCode', 'resultMessage'));
            }
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SearchlayerController->loadLayerMeisai失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $this->viewBuilder()->setTemplate($errorTemplate);
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
            $this->set(compact('resultCode', 'resultMessage'));
        }
    }

    /**
     * コントローラーのアクションロジックの後、ビューが描画される前に発動する Controller.beforeRender イベント中に呼ばれる。
     *
     * @param Event $event The beforeRender event.
     * @return Response|null
     */
    public function beforeRender(Event $event)
    {
        //・テーマを指定
        if ($this->isSmartphone()) {
            $this->viewBuilder()->setTheme('Smartphone');
        }
        return parent::beforeRender($event);
    }
}
