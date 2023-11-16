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
 * 以下のいずれかの[画像ファイル]の表示処理用コントローラー。
 *
 * ・[M_FDB画像情報].[画像ファイル]
 * ・[M_FDB画像情報_企業].[画像ファイル]
 * ・[M_FDB画像情報_承認前].[画像ファイル]
 * ・[WM_FDB画像情報].[画像ファイル]
 * ・[TMP_FDB画像情報].[画像ファイル]
 *
 * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
 * ○[画像区分]='G09'の場合
 * ・[M_FDB商品情報_品質詳細].[製造工程図]
 * ・[M_FDB商品情報_品質詳細_企業].[製造工程図]
 * ・[M_FDB商品情報_品質詳細_承認前].[製造工程図]
 * ・[WM_FDB商品情報_品質詳細].[製造工程図]
 * ・[TMP_FDB商品情報_品質詳細].[製造工程図]
 * ○[画像区分]='G10'の場合
 * ・[M_FDB商品情報_品質詳細].[品質規格と管理基準]
 * ・[M_FDB商品情報_品質詳細_企業].[品質規格と管理基準]
 * ・[M_FDB商品情報_品質詳細_承認前].[品質規格と管理基準]
 * ・[WM_FDB商品情報_品質詳細].[品質規格と管理基準]
 * ・[TMP_FDB商品情報_品質詳細].[品質規格と管理基準]
 * ○[画像区分]='G99'の場合
 * ・[M_FDBASPIT添付ファイル].[添付ファイル]
 * ・[M_FDBASPIT添付ファイル_企業].[添付ファイル]
 * ・[M_FDBASPIT添付ファイル_承認前].[添付ファイル]
 * ・[WM_FDBASPIT添付ファイル].[添付ファイル]
 * ・[TMP_FDBASPIT添付ファイル].[添付ファイル]
 *
 * AspitFoodHelperのfdbImage()、fdbImageKigyo()、fdbImageUnapproved()、fdbImageWork()、fdbImageTemp()で使われている。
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
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[M_FDB商品情報_品質詳細].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[M_FDB商品情報_品質詳細].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[M_FDBASPIT添付ファイル].[添付ファイル]
     *
     * URL:/ASPIT_BASE/food/safety/fdb-image/show で呼ばれる。
     *
     * 引数込みのURLの例は
     * http://hostName/aspit2/food/safety/fdb-image/show?gyoshaCode=5&makerCode=4901001&makerPrivateCode=185003F000&commonItemCode=4901001019700&imageKubun=G01&fileCode=
     */
    public function show(): Response
    {
        $this->logger->debug('FdbImageController->show：画像表示処理' . var_export($this->request->getQuery(), TRUE));
        $this->request->allowMethod(['get']);

        //・変数初期化処理
        $requestData = $this->request->getQuery() + ['gyoshaCode' => '', 'makerCode' => '', 'makerPrivateCode' => '', 'commonItemCode' => '', 'imageKubun' => '', 'fileCode' => ''];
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
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[M_FDB商品情報_品質詳細_企業].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[M_FDB商品情報_品質詳細_企業].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[M_FDBASPIT添付ファイル_企業].[添付ファイル]
     *
     * URL:/ASPIT_BASE/food/safety/fdb-image/show-kigyo で呼ばれる。
     *
     * 引数込みのURLの例は
     * http://hostName/aspit2/food/safety/fdb-image/show-kigyo?kigyoCode=55&makerCode=201011101&makerPrivateCode=11111&commonItemCode=0000000000000&imageKubun=G01&fileCode=
     */
    public function showKigyo(): Response
    {
        $this->logger->debug('FdbImageController->showKigyo：画像表示処理' . var_export($this->request->getQuery(), TRUE));
        $this->request->allowMethod(['get']);

        //・変数初期化処理
        $requestData = $this->request->getQuery() + ['kigyoCode' => '', 'makerCode' => '', 'makerPrivateCode' => '', 'commonItemCode' => '', 'imageKubun' => '', 'fileCode' => ''];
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
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[M_FDB商品情報_品質詳細_承認前].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[M_FDB商品情報_品質詳細_承認前].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[M_FDBASPIT添付ファイル_承認前].[添付ファイル]
     *
     * URL:/ASPIT_BASE/food/safety/fdb-image/show-unapproved で呼ばれる。
     *
     * 引数込みのURLの例は
     * http://hostName/aspit2/food/safety/fdb-image/show-unapproved?requestId=1&gyoshaCode=52526&makerCode=4901001&makerPrivateCode=185003F000&commonItemCode=4901001019700&imageKubun=G01&fileCode=
     */
    public function showUnapproved(): Response
    {
        $this->logger->debug('FdbImageController->showUnapproved：画像表示処理' . var_export($this->request->getQuery(), TRUE));
        $this->request->allowMethod(['get']);

        //・変数初期化処理
        $requestData = $this->request->getQuery() + ['requestId' => '', 'gyoshaCode' => '', 'makerCode' => '', 'makerPrivateCode' => '', 'commonItemCode' => '', 'imageKubun' => '', 'fileCode' => ''];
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

    /**
     * [WM_FDB画像情報].[画像ファイル]の表示処理。
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[WM_FDB商品情報_品質詳細].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[WM_FDB商品情報_品質詳細].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[WM_FDBASPIT添付ファイル].[添付ファイル]
     *
     * URL:/ASPIT_BASE/food/safety/fdb-image/show-work で呼ばれる。
     *
     * 引数込みのURLの例は
     * http://hostName/aspit2/food/safety/fdb-image/show-work?createDate=2023/11/13%2017:48:25&gyoshaCode=1005&makerCode=4901001&makerPrivateCode=3006348000&commonItemCode=4901001004423&imageKubun=&fileCode=
     */
    public function showWork(): Response
    {
        $this->logger->debug('FdbImageController->showWork：画像表示処理' . var_export($this->request->getQuery(), TRUE));
        $this->request->allowMethod(['get']);

        //・変数初期化処理
        $requestData = $this->request->getQuery() + ['createDate' => '', 'gyoshaCode' => '', 'makerCode' => '', 'makerPrivateCode' => '', 'commonItemCode' => '', 'imageKubun' => '', 'fileCode' => ''];
        $dao = new FdbImageDao($this);
        try {
            $imageString = $dao->selectFdbImageWork($requestData);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('FdbImageController->showWork：画像表示処理：', $e);
            $imageString = '';
        }
        //レスポンス返却
        return $this->response->withStringBody($imageString)->withType('image/jpg');
    }

    /**
     * [TMP_FDB画像情報].[画像ファイル]の表示処理。
     *
     * ただし、[画像区分]が'G09'、'G10'、'G99'の場合は別のテーブルから画像を取得する
     * ○[画像区分]='G09'の場合
     * ・[TMP_FDB商品情報_品質詳細].[製造工程図]
     * ○[画像区分]='G10'の場合
     * ・[TMP_FDB商品情報_品質詳細].[品質規格と管理基準]
     * ○[画像区分]='G99'の場合
     * ・[TMP_FDBASPIT添付ファイル].[添付ファイル]
     *
     * URL:/ASPIT_BASE/food/safety/fdb-image/show-temp で呼ばれる。
     *
     * 引数込みのURLの例は
     * http://hostName/aspit2/food/safety/fdb-image/show-temp?createDate=2023/11/02%2011:53:44&gyoshaCode=0&kigyoCode=0&makerCode=5252611&makerPrivateCode=111297899&commonItemCode=0000000000000&imageKubun=G01&fileCode=
     */
    public function showTemp(): Response
    {
        $this->logger->debug('FdbImageController->showTemp：画像表示処理' . var_export($this->request->getQuery(), TRUE));
        $this->request->allowMethod(['get']);
        //・変数初期化処理
        $requestData = $this->request->getQuery() + ['createDate' => '', 'gyoshaCode' => '', 'kigyoCode' => '', 'makerCode' => '', 'makerPrivateCode' => '', 'commonItemCode' => '', 'imageKubun' => '', 'fileCode' => ''];
        $dao = new FdbImageDao($this);
        try {
            $imageString = $dao->selectFdbImageTemp($requestData);
        } catch (AspitDatabaseException $e) {
            $this->logger->error('FdbImageController->showTemp：画像表示処理：', $e);
            $imageString = '';
        }
        //レスポンス返却
        return $this->response->withStringBody($imageString)->withType('image/jpg');
    }
}
