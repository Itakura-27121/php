<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Controller\BaseAspitController;
use App\Controller\Food\Safety\Dao\FdbImageDao;
use Cake\Http\Response;

/**
 * [M_FDB画像情報].[画像ファイル]または、[M_FDB画像情報_企業].[画像ファイル]または、[M_FDB画像情報_承認前].[画像ファイル]の表示処理用コントローラー。
 *
 * AspitFoodHelperのfdbImage()、fdbImageKigyo()、fdbImageUnapproved()で使われている。
 *
 * URL:/ASPIT_BASE/food/safety/fdb-image/ と対応。
 *
 * @category Controller
 * @version  Rev 23.9.28  V2A9-98 食の安心情報サービス　リニューアル（s-1162） by 吉村
 */
class FdbImageController extends BaseAspitController
{
    /**
     * [M_FDB画像情報].[画像ファイル]の表示処理。
     *
     * URL:/ASPIT_BASE/food/safety/fdb-image/show で呼ばれる。
     *
     * 引数込みのURLの例は
     * http://hostName/aspit2/food/safety/fdb-image/show?gyoshaCode=5&makerCode=4901001&makerPrivateCode=185003F000&commonItemCode=4901001019700&imageKubun=G01
     */
    public function show(): Response
    {
        $this->logger->debug('FdbImageController->show：画像表示処理' . var_export($this->request->getQuery(), TRUE));
        $this->request->allowMethod(['get']);

        //・変数初期化処理
        $requestData = $this->request->getQuery() + ['gyoshaCode' => '', 'makerCode' => '', 'makerPrivateCode' => '', 'commonItemCode' => '', 'imageKubun' => ''];
        $dao = new FdbImageDao($this);
        try {
            $imageString = $dao->selectFdbImage($requestData);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('FdbImageController->show：画像表示処理：', $e);
            $imageString = '';
        }
        //レスポンス返却
        return $this->response->withStringBody($imageString)->withType('image/jpg');
    }

    /**
     * [M_FDB画像情報_企業].[画像ファイル]の表示処理。
     *
     * URL:/ASPIT_BASE/food/safety/fdb-image/show-kigyo で呼ばれる。
     *
     * 引数込みのURLの例は
     * http://hostName/aspit2/food/safety/fdb-image/show-kigyo?kigyoCode=55&makerCode=201011101&makerPrivateCode=11111&commonItemCode=0000000000000&imageKubun=G01
     */
    public function showKigyo(): Response
    {
        $this->logger->debug('FdbImageController->showKigyo：画像表示処理' . var_export($this->request->getQuery(), TRUE));
        $this->request->allowMethod(['get']);

        //・変数初期化処理
        $requestData = $this->request->getQuery() + ['kigyoCode' => '', 'makerCode' => '', 'makerPrivateCode' => '', 'commonItemCode' => '', 'imageKubun' => ''];
        $dao = new FdbImageDao($this);
        try {
            $imageString = $dao->selectFdbImageKigyo($requestData);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('FdbImageController->showKigyo：画像表示処理：', $e);
            $imageString = '';
        }
        //レスポンス返却
        return $this->response->withStringBody($imageString)->withType('image/jpg');
    }

    /**
     * [M_FDB画像情報_承認前].[画像ファイル]の表示処理。
     *
     * URL:/ASPIT_BASE/food/safety/fdb-image/show-unapproved で呼ばれる。
     *
     * 引数込みのURLの例は
     * http://hostName/aspit2/food/safety/fdb-image/show-unapproved?requestId=1&gyoshaCode=52526&makerCode=4901001&makerPrivateCode=185003F000&commonItemCode=4901001019700&imageKubun=G01
     */
    public function showUnapproved(): Response
    {
        $this->logger->debug('FdbImageController->showUnapproved：画像表示処理' . var_export($this->request->getQuery(), TRUE));
        $this->request->allowMethod(['get']);

        //・変数初期化処理
        $requestData = $this->request->getQuery() + ['requestId' => '', 'gyoshaCode' => '', 'makerCode' => '', 'makerPrivateCode' => '', 'commonItemCode' => '', 'imageKubun' => ''];
        $dao = new FdbImageDao($this);
        try {
            $imageString = $dao->selectFdbImageUnapproved($requestData);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('FdbImageController->showUnapproved：画像表示処理：', $e);
            $imageString = '';
        }
        //レスポンス返却
        return $this->response->withStringBody($imageString)->withType('image/jpg');
    }
}
