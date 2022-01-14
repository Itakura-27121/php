<?php
namespace App\Controller\Food\Api;

//インポート
use App\Common\Dao\WZKeyValueDao;
use App\Common\Exception\AspitDatabaseException;
use App\Controller\BaseAspitController;


/**
 * ASPからの画面遷移用のコントローラー。
 *
 * URL:/ASPIT_BASE/food/api/from-asp/ と対応。
 *
 * @category Controller
 * @version  Rev 22.1.14  No.266 ASPIT食の安心・FC・その他機能のマルチブラウザ対応（優先度：低）（s-1138） by 吉村
 */
class FromAspController extends BaseAspitController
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
     * URL:/ASPIT_BASE/food/api/from-asp/
     *
     * @throws AspitDatabaseException
     */
    public function index()
    {
        $createDateTime = $this->request->getData('createDateTime');
        $dao = new WZKeyValueDao($this);
        $data = $dao->selectKeyValue($createDateTime);
        $this->set(compact('data'));
    }
}
