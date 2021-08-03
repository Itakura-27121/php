<?php

namespace App\Controller\Component;

use App\Common\Enum\Device;
use App\Common\Item\AspitAppAccessData;
use App\Controller\Food\AppApi\BaseAppApiController;
use Cake\Controller\Component;
use Cake\Event\Event;
use Cake\Http\Response;

/**
 * モバイルアプリ用APIの認証コンポーネント
 *
 * 画面とは大幅に事情が違うので、AspitAuthComponentとは別とする。
 *
 * @property AspitAppAuthComponent $AspitAppAuth
 * @category Controller
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発
 */
class AspitAppAuthComponent extends Component
{
    //region privateフィールド
    /** @var bool アクセストークン認証無効化フラグ */
    private $_disableAccessTokenAuthentication = false;
    //endregion

    //region メソッド
    /**
     * アクセストークン認証を行う。
     *
     * @param Event $event
     * @return Response|null
     */
    public function startup(Event $event): ?Response
    {
        /* @var BaseAppApiController $controller */
        $controller = $event->getSubject();
        $logger = $controller->getLogger();
        $logger->debug('AspitAppAuthComponent->startup()');
        if ($this->_disableAccessTokenAuthentication) {
            $logger->debug('アクセストークン認証無効');
            return null;
        }

        $logger->debug('アクセストークン認証有効');
        $authorization = $controller->getRequest()->getHeaderLine('Authorization');
        if (strpos($authorization, 'Bearer ') === 0) {
            $token = substr($authorization, 7);
            //TODO: トークン文字列がＤＢ上で有効かどうか検証
            if ($token === '[abcdefghijklmnopqrstuvwxyz1234567890!"#$%&()=~|`{+*}<>?_,.]') {
                //認証ＯＫ
                //TODO：ＤＢからユーザ情報を取得
                /* @var AspitAppAccessData $aspitAppAccessData */
                $aspitAppAccessData = $controller->getAspitSession();
                $aspitAppAccessData->setAccessData([
                    'accessToken'   => $token,
                    'logonUserId'   => '12345678',
                    'logonUserName' => 'ログオンユーザ名',
                    'logonComCode'  => '12345678',
                    'logonComName'  => 'ログオン企業名称',
                    'logonBrcCode'  => '1234',
                    'logonBrcName'  => 'ログオン店舗名称',
                    'deviceNumber'  => Device::ANDROID_PHONE,
                ]);
                return null;
            }
        }
        $data = ['result' => false, 'message' => '認証エラーです'];
        $controller->autoRender = false;
        $controller->response = $controller->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $controller->response;
    }

    /**
     * アクセストークン認証の無効化処理。
     *
     * この処理はコントローラーのinitialize()で呼び出す必要がある。
     */
    public function disableAccessTokenAuthentication()
    {
        $this->_disableAccessTokenAuthentication = true;
    }
    //endregion
}
