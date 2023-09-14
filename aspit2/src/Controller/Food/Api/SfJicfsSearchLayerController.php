<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Controller\Food\Api\Dao\SfJicfsSearchLayerDao;
use App\Controller\Food\BaseAspitApiController;


/**
 * 食の安心用の「JICFSカテゴリ」検索レイヤ表示処理用のコントローラー。
 *
 * URL:/ASPIT_BASE/food/api/sf-jicfs-search-layer/ と対応。
 *
 * 他の検索レイヤとはまるきり入出力が異なり、全てindex()で実装
 *
 * @category Controller
 * @version  Rev 23.9.11  V2A9-98 食の安心情報サービス　リニューアル（s-1162） by 吉村
 */
class SfJicfsSearchLayerController extends BaseAspitApiController
{
    /**
     * 表示処理。
     *
     * URL:/ASPIT_BASE/food/api/sf-jicfs-search-layer/index で呼ばれる。
     */
    public function index()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SfJicfsSearchLayerController->index：「JICFSカテゴリ」検索レイヤ表示：' . var_export($this->request->getData(), TRUE));
        $requestData = $this->request->getData() + ['level' => '1', 'code1' => '', 'code2' => '', 'code3' => ''];

        // リストデータ取得処理
        $dao = new SfJicfsSearchLayerDao($this);
        $breadcrumbList = [];
        $listData = [];
        try {
            //パンくずリストの情報取得
            $breadcrumbList = $dao->selectBreadcrumbList($requestData);

            //JICFSカテゴリのリスト情報崇徳
            $listData = $dao->selectListData($requestData);

            if ($listData) {
                $resultCode = CODE_SUCCESSFUL;
                $resultMessage = '';
            } else {
                $resultCode = CODE_NO_RECORD;
                switch ($requestData['level']) {
                    case 2:
                        $resultMessage = $breadcrumbList['name1'] . 'に該当する項目はありません。';
                        break;
                    case 3:
                        $resultMessage = $breadcrumbList['name2'] . 'に該当する項目はありません。';
                        break;
                    case 4:
                        $resultMessage = $breadcrumbList['name3'] . 'に該当する項目はありません。';
                        break;
                    default:
                        $resultMessage = '表示できるJICFSカテゴリがありません(管理者に問い合わせてください)。';
                        break;
                }
            }

        } catch (AspitDatabaseException $e) {
            $this->logger->error(sprintf("SfJicfsSearchLayerController->index：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), $e, var_export($requestData, TRUE)));
            $resultCode = $e->isSystemRetryPossible() ? CODE_SQL_TIMEOUT : CODE_DB_ERROR;
            $resultMessage = $this->getMessage($resultCode);
        }

        $this->set(compact('requestData', 'breadcrumbList', 'listData', 'resultCode', 'resultMessage'));
    }
}
