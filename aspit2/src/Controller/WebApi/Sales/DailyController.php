<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Sales;

//インポート
use App\Controller\WebApi\Sales\Dao\DailyDao;
use Cake\Http\Response;

/**
 * WebAPI（日報データ）のコントローラー。
 *
 * URL:/ASPIT_BASE/webapi/sales/daily と対応。
 *
 * @category Controller
 * @version  Rev 25.5.dd  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by ＸＸ TODO: 書き換え必要
 */
class DailyController extends BaseSalesController
{
    //region 定数
    /** 実験用API『version』が返却する定数。リビジョンと課題キーの数字を組み合わせている */
    private const VERSION = '250514.1036';
    //endregion

    //region WebAPIのメソッド
    /**
     * 日報データの取得用API。
     *
     * URL:/ASPIT_BASE/webapi/sales/daily と対応。
     *
     * @return Response
     */
    public function index(): Response
    {
        $this->request->allowMethod(['get']);
        $requestData = $this->getRequest()->getQuery();
        $this->logger->debug('StoreController->index : GET DATA＝' . var_export($requestData, true));

        //TODO: ロジックの実装が必要
        $dao = new DailyDao($this);
        $data = ['list' => [['company_code' => 12345678, 'company_name' => '企業名称']], 'hasNext' => false];

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }


    /**
     * 日報データの件数の取得用API。
     *
     * URL:/ASPIT_BASE/webapi/sales/daily/count と対応。
     *
     * @return Response
     */
    public function count(): Response
    {
        $this->request->allowMethod(['get']);
        $requestData = $this->getRequest()->getQuery();
        $this->logger->debug('DailyController->count : GET DATA＝' . var_export($requestData, true));

        //TODO: ロジックの実装が必要
        $data = ['count' => 123456];

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * WebAPIの動作確認用API。
     *
     * URL:/ASPIT_BASE/webapi/sales/daily/version と対応。
     *
     * @return Response
     */
    public function version(): Response
    {
        $this->request->allowMethod(['get']);
        $this->logger->debug('StoreController->version : GET DATA＝' . var_export($this->getRequest()->getQuery(), true));

        $data = ['version' => self::VERSION];

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }
    //endregion
}
