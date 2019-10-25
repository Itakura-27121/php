<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api;

//インポート
use App\Common\Exception\AspitException;
use App\Controller\Food\Api\Dao\SelectboxDaoFactory;
use App\Controller\Food\BaseAspitApiController;
use Cake\Network\Exception\BadRequestException;


/**
 * セレクトボックス用データ返却API（画面無し）のコントローラー。
 *
 * URL:/ASPIT_BASE/food/api/selectbox/ と対応。
 *
 * @category Controller
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
class SelectboxController extends BaseAspitApiController
{
    /** Revision。 */
    const REVISION = '17.7.20';

    /**
     * URL:/ASPIT_BASE/food/api/selectbox/index はＮＧ。
     */
    public function index()
    {
        throw new BadRequestException();
    }

    /**
     * セレクトボックス用リストデータ取得処理
     *
     * URL:/ASPIT_BASE/food/api/selectbox/getList で呼ばれる。
     */
    public function getList()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('SelectboxController->getList：リストデータ取得処理');
        $requestData = $this->request->getData();
        $data = [];
        $resultCode = CODE_SUCCESSFUL;
        $defaultValue = 'null';
        // リストデータ取得処理
        try {
            $dao = SelectboxDaoFactory::createSelectboxDao($this, $requestData['type']);
            $data = $dao->selectList($requestData);
            $defaultValue = $dao->selectDefaultValue($requestData, $data);
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SelectboxController->getList失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $resultCode = $e->getCode();
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('data', 'resultCode', 'defaultValue'));
    }
}
