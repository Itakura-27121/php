<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food;

//CakePHP
use Cake\Event\Event;
use Cake\Network\Exception\BadRequestException;

//App\Common
use App\Common\Exception\AspitException;

//App\Controller
use App\Controller\BaseAspitController;

/**
 * Aspit業務向けAPIの基盤コントローラー。
 *
 * @category Controller
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
abstract class BaseAspitApiController extends BaseAspitController
{
    /**
     * Aspit業務向けAPIの基盤コントローラーの初期処理。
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
        //Ajax通信かつPOST要求の場合のみ処理
        $this->request->allowMethod(['post']);
        if (!$this->request->is('ajax')) {
            throw new BadRequestException();
        }

        //・BaseAspitControllerの処理を呼ぶ（DB接続）
        return parent::beforeFilter($event);
    }
}
