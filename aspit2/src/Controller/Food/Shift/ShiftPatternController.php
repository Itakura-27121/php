<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shift;

//インポート
use App\Common\Dao\Food\Kintai\KintaiDao;
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitException;
use App\Controller\Food\BaseAspitApiController;
use Cake\Event\Event;
use Cake\Network\Exception\BadRequestException;


/**
 * シフトパターン用データ返却API（画面無し）のコントローラー。
 *
 * URL:/ASPIT_BASE/food/shift/shiftPattern/ と対応。
 *
 * @category Controller
 * @version  Rev 18.6.12  No.17_001 勤怠大改修PJ（s-682） 新規作成 by 益田
 */
class ShiftPatternController extends BaseAspitApiController
{
    /** Revision。 */
    const REVISION = '18.6.12';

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
     * ComponentのbeforeFilter()の後、Componentのstartup()の前に呼ばれる処理。
     *
     * アクションが存在しない場合でも呼ばれる。
     *
     * @param Event $event イベントオブジェクト
     * @return \Cake\Http\Response|null
     * @throws AspitException DBエラー発生時
     */
    public function beforeFilter(Event $event)
    {
        //・DB接続（勤怠DB接続）
        $this->connectDatabase(ConnectionNo::KINTAI);

        return parent::beforeFilter($event);
    }

    /**
     * URL:/ASPIT_BASE/food/shift/shiftPattern/index はＮＧ。
     */
    public function index()
    {
        throw new BadRequestException();
    }

    /**
     * セレクトボックス用リストデータ取得処理
     *
     * URL:/ASPIT_BASE/food/shift/shiftPattern/getList で呼ばれる。
     */
    public function getList()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('ShiftPatternController->getList：リストデータ取得処理');
        $requestData = $this->request->getData();
        $list = [];
        $resultCode = CODE_SUCCESSFUL;
        // リストデータ取得処理
        try {
            $dao = new KintaiDao($this);
            $list = $dao->getShiftPatternList($requestData["kigyoCode"], $requestData["displaySetting"], $requestData["tenpoCode"], $requestData["newTenpoCode"]);
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SelectboxController->getList失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $resultCode = $e->getCode();
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('list', 'resultCode'));
    }

    /**
     * セレクトボックス選択時のデータ取得処理
     *
     * URL:/ASPIT_BASE/food/shift/shiftPattern/getData で呼ばれる。
     */
    public function getData()
    {
        $this->request->allowMethod(['post']);
        $this->logger->debug('ShiftPatternController->getData：データ取得処理');
        $requestData = $this->request->getData();
        $data = [];
        $resultCode = CODE_SUCCESSFUL;
        // データ取得処理
        try {
            $dao = new KintaiDao($this);
            $data = $dao->getShiftPatternData($requestData["kigyoCode"], $requestData["patternCode"]);
        } catch (AspitException $e) {
            $this->logger->error(sprintf("SelectboxController->getList失敗：呼び出し元：%s\nエラー情報：\n%s\nリクエスト情報：\n%s", $this->referer(), strval($e), var_export($requestData, TRUE)));
            $resultCode = $e->getCode();
        }
        //返却形式をJSON指定
        $this->response->type('json');
        //結果返却
        $this->set(compact('data', 'resultCode'));
    }
}
