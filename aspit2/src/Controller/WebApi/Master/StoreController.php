<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Master;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Controller\WebApi\Master\Dao\StoreDao;
use Cake\Http\Response;

/**
 * WebAPI（店舗マスタ情報）のコントローラー。
 *
 * URL:/ASPIT_BASE/webapi/master/store と対応。
 *
 * @category Controller
 * @version  Rev 25.5.16  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 川﨑
 */
class StoreController extends BaseMasterController
{
    //region 定数
    /** 実験用API『version』が返却する定数。リビジョンと課題キーの数字を組み合わせている */
    private const VERSION = '250514.1036';
    //endregion

    //region WebAPIのメソッド
    /**
     * 店舗マスタ情報の取得用API。
     *
     * URL:/ASPIT_BASE/webapi/master/store と対応。
     *
     * @return Response
     */
    public function index(): Response
    {
        $this->request->allowMethod(['get']);
        $requestData = $this->getRequest()->getQuery();
        $requestData += ['company_code' => '', 'business_category_code[]' => [], 'district_code[]' => [], 'store_code[]' => [], 'store_name' => '', 'analysis_group_code[]' => [], 'base_date' => date_create_immutable()->format('Y/m/d')];
        $this->logger->debug('StoreController->index : GET DATA＝' . var_export($requestData, true));

        $dao = new StoreDao($this);
        try {
//            $list = $dao->selectStoreData($requestData, date_create_immutable()->format('Y/m/d'));
            $list = $dao->selectStoreData($requestData, $requestData['base_date']);
            $this->logger->debug('StoreController->index : $list＝' . var_export($list, true));

            $data = [
                "list" => array_map(function ($value) {
                    return [
                        "company_code"            => $value['company_code'],
                        "store_code"              => $value['store_code'],
                        "store_name"              => $value['store_name'],
                        "store_name_katakana"     => $value['store_name_katakana'],
                        "business_category_code"  => $value['business_category_code'],
                        "district_code"           => $value['district_code'],
                        "store_type"              => $value['store_type'],
                        "fc_owner_company_code"   => $value['fc_owner_company_code'],
                        "franchisor_company_code" => $value['franchisor_company_code']
                    ];
                }, $list)
            ];

        } catch (AspitDatabaseException $e) {
            //TODO: エラー処理は後から実装する
        }
        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * WebAPIの動作確認用API。
     *
     * URL:/ASPIT_BASE/webapi/master/store/version と対応。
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
