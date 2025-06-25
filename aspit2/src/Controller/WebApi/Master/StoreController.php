<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Master;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitWebApiException;
use App\Controller\WebApi\Master\Dao\StoreDao;
use App\Controller\WebApi\Validator\DateStringValidator;
use App\Controller\WebApi\Validator\NStringValidator;
use App\Controller\WebApi\Validator\NumericValidator;
use App\Controller\WebApi\Validator\WebApiValidator;
use Cake\Http\Response;
use Throwable;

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
        $requestData += ['company_code' => '', 'business_category_code' => [], 'district_code' => [], 'store_code' => [], 'store_name' => '', 'analysis_group_code' => [], 'base_date' => ''];
        // base_date が空ならシステム日付を設定
        if (empty($requestData['base_date'])) {
            $requestData['base_date'] = date_create_immutable()->format('Y/m/d');
        }

        $this->logger->debug('StoreController->index : GET DATA＝' . var_export($requestData, true));

        try {
            // 店舗マスタから情報をリスト取得
            $data = $this->listLogicMain($requestData);
            //正常終了
            $statusCode = 200;
            $stringBody = json_encode($data, JSON_UNESCAPED_UNICODE);
        } catch (AspitWebApiException $e) {
            //リクエストパラメータ検証結果NG時
            $statusCode = 400;
            $stringBody = $e->getStringBody();
        } catch (Throwable $e) {
            //DBエラー
            $statusCode = 500;
            if ($e instanceof AspitException) {
                $message = $e->getMessage();
            } else {
                $message = getAspitMessage(CODE_UNEXPECTED_ERROR);
            }
            $stringBody = json_encode(['messages' => [$message]], JSON_UNESCAPED_UNICODE);
        }

        //JSONで結果返却
        $this->disableAutoRender();
        $this->response = $this->response->withType('application/json')->withStatus($statusCode)->withStringBody($stringBody);
        return $this->response;
    }

    /**
     * 店舗マスタ取得の取得処理メイン
     *
     * @param array $requestData リクエストデータ
     * @return array 取得結果データ
     * @throws AspitWebApiException リクエストパラメータ検証結果NG時
     * @throws AspitDatabaseException データベースエラー時
     */
    private function listLogicMain(array $requestData): array
    {
        //リクエストパラメータ検証
        $validators = [
            new NumericValidator('company_code', false, 0, 1, 99999999),
            new NumericValidator('business_category_code', false, 0, 1, 9999),
            new NumericValidator('district_code', false, 0, 1, 9999),
            new NumericValidator('store_code', false, 0, 1, 9999),
            new NStringValidator('store_name', false, 50),
            new NumericValidator('analysis_group_code', false, 0, 1, 9999),
            new DateStringValidator('base_date', true)
        ];
        WebApiValidator::validateAll($requestData, $validators, $this->logger, 'StoreController->listLogicMain : ');

        // --- バリデーション通過後のDAO処理 ---
        $dao = new StoreDao($this);
        $list = $dao->selectStoreList($requestData, $requestData['base_date']);
        return ['list' => $list];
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
