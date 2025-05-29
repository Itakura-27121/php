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
 *  URL:/ASPIT_BASE/webapi/master/store と対応。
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

        // バリデーション
        $errors = [];
        if ($requestData['company_code'] !== '') {
            if (!ctype_digit((string)$requestData['company_code']) || (int)$requestData['company_code'] < 1 || (int)$requestData['company_code'] > 99999999) {
                $errors[] = 'company_codeは1〜99999999の値を入力してください';
            }
        }
        $arrayParams = [
            'business_category_code' => 'business_category_codeは1〜9999の整数値で入力してください',
            'district_code'          => 'district_codeは1〜9999の整数値で入力してください',
            'store_code'             => 'store_codeは1〜9999の整数値で入力してください',
            'analysis_group_code'    => 'analysis_group_codeは1〜9999の整数値で入力してください',
        ];

        foreach ($arrayParams as $key => $errorMessage) {
            if (isset($requestData[$key]) && is_array($requestData[$key])) {
                foreach ($requestData[$key] as $val) {
                    if ($val !== '' && (!ctype_digit((string)$val) || (int)$val < 1 || (int)$val > 9999)) {
                        $errors[] = $errorMessage;
                        break;
                    }
                }
            }
        }
        if (!empty($errors)) {
            return $this->response
                ->withStatus(400)
                ->withType('application/json')
                ->withStringBody(json_encode(['errors' => $errors], JSON_UNESCAPED_UNICODE));
        }
        // 正常処理
        $dao = new StoreDao($this);
        try {
            $list = $dao->selectStoreList($requestData, $requestData['base_date']);
            $this->logger->debug('StoreController->index : $list＝' . var_export($list, true));
            $data = compact('list');
        } catch (AspitDatabaseException $e) {
            // データベースエラーが発生した場合の処理
            $this->logger->error('Database Exception: ' . $e->getMessage() . ' Trace: ' . $e->getTraceAsString());
            $this->autoRender = false;
            $responseBody = ['message' => 'データベース処理中にエラーが発生しました。'];
            $this->response = $this->response
                ->withType('application/json')
                ->withStatus(500) // Internal Server Error
                ->withStringBody(json_encode($responseBody, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
            return $this->response;
        }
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
