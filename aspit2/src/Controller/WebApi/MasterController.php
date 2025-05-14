<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Controller\WebApi\Dao\MasterWebApiDao;
use Cake\Http\Response;
use Exception;

/**
 * WebAPI（マスタ系）のコントローラー。
 *
 * URL:/ASPIT_BASE/webapi/master/ と対応。
 *
 * @category Controller
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by ＸＸ
 */
class MasterController extends BaseWebApiController
{
    //region 定数
    /** 実験用API『version』が返却する定数。リビジョンと課題キーの数字を組み合わせている */
    private const VERSION = '250425.1036';
    //endregion

    //region 実装が必要なメソッド

    /**
     * 必要な『利用機能』を返却するメソッド。
     *
     * @return string ''
     */
    public function getScope(): string
    {
        return '';
    }

    /**
     * Aspit業務向けAPIの基盤コントローラーの初期処理。
     *
     * @throws Exception
     */
    public function initialize()
    {
        //・BaseWebApiControllerの処理を呼ぶ
        parent::initialize();
    }

    //endregion

    //region WebAPIのメソッド
    /**
     * WebAPIの動作確認用API。
     *
     * URL:/ASPIT_BASE/webapi/master/version/ と対応。
     *
     * @return Response
     */
    public function version(): Response
    {
        $this->request->allowMethod(['get']);
        $this->logger->debug('MasterController->version : GET DATA＝' . var_export($this->getRequest()->getQuery(), true));

        $data = ['version' => self::VERSION];

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * 店舗マスタ情報の取得用API。
     *
     * URL:/ASPIT_BASE/webapi/master/store/ と対応。
     *
     * @return Response
     */
    public function store(): Response
    {
        $this->request->allowMethod(['get']);
        $requestData = $this->getRequest()->getQuery();
        $this->logger->debug('MasterController->store : GET DATA＝' . var_export($requestData, true));

        //TODO: ロジックの実装が必要・下はサンプル
        $dao = new MasterWebApiDao($this);
        try {
            $list = $dao->selectSample($requestData['store_name'], date_create_immutable()->format('Y-m-d'));
            $this->logger->debug('MasterController->store : $list＝' . var_export($list, true));
        } catch (AspitDatabaseException $e) {
        }

        return $this->response;
    }
    //endregion
}
