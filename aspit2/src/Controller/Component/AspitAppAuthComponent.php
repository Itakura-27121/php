<?php

namespace App\Controller\Component;

use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Controller\Food\AppApi\BaseAppApiController;
use App\Controller\Food\AppApi\Dao\AppAuthDao;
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
 * @version  Rev 21.7.29  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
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
        //$logger->debug('AspitAppAuthComponent->startup()');
        if ($this->_disableAccessTokenAuthentication) {
            //$logger->debug('アクセストークン認証無効');
            return null;
        }

        //$logger->debug('アクセストークン認証有効');
        $authorization = $controller->getRequest()->getHeaderLine('Authorization');
        if (strpos($authorization, 'Bearer ') === 0) {
            $token = substr($authorization, 7);
            $dao = new AppAuthDao($controller);
            try {
                $appLogonInformation = $dao->selectZAppLogonInformation($token);
                $aspitAppAccessData = $controller->getAspitAppAccessData();
                $aspitAppAccessData->setAccessData($appLogonInformation);
                //アクセス情報の更新
                $dao->updateLastAccessTime($token);
                // 正常終了
                return null;
            } catch (AspitNoRecordException $e) {
                //無効なアクセストークンor期限切れ
                $dao->deleteZAPPLogonInformation($token);
            } catch (AspitDatabaseException $e) {
                //DBエラー
                $logger->error('アクセストークン認証エラー', $e);
            }
        }
        $data = ['result' => false, 'message' => getAspitMessage(CODE_APP_AUTHENTICATION_ERROR)];
        $controller->disableAutoRender();
        $controller->response = $controller->response->withType('application/json')
            ->withStatus(401)
            ->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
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
