<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Controller\BaseAspitController;
use App\Controller\Food\Api\Dao\ConfigurePdfDao;


/**
 * 帳票表示設定用のコントローラー。
 *
 * URL:/ASPIT_BASE/food/api/configurePdf/ と対応。
 *
 * @category Controller
 * @version  Rev 18.4.12  No.17_081 新サーバー移行作業 (s-823) 新規作成 by 吉村
 */
class ConfigurePdfController extends BaseAspitController
{
    /**
     * 初期処理。
     */
    public function initialize()
    {
        //・BaseAspitControllerの処理を呼ぶ
        parent::initialize();
        //・画面利用可否チェック無効
        $this->AspitAuth->disableAuthorizeValidator();
    }

    /**
     * 帳票表示設定レイヤ表示処理。
     *
     * URL:/ASPIT_BASE/food/api/configurePdf/index で呼ばれる。
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function index()
    {
        $this->request->allowMethod(['post']);

        $aspitSession = $this->getAspitSession();
        $dao = new ConfigurePdfDao($this);
        $data = $dao->selectData($aspitSession->workComCode(), $aspitSession->logonUserId(), $this->request->getData('programId'));

        $this->set(compact('data'));
    }

    /**
     * 帳票表示設定更新処理。
     *
     * URL:/ASPIT_BASE/food/api/configurePdf/update で呼ばれる。
     */
    public function update()
    {
        $this->request->allowMethod(['post']);
        $requestData = $this->request->getData();

        try {
            $dao = new ConfigurePdfDao($this);
            $dao->updateData($requestData);
        } catch (AspitDatabaseException $e) {
            $this->logger->error(sprintf("ConfigurePdfController->update失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
        }
    }
}
