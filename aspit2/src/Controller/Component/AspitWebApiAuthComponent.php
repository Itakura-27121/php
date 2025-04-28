<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Component;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Controller\WebApi\BaseWebApiController;
use App\Controller\WebApi\Dao\WebApiAuthDao;
use Cake\Controller\Component;
use Cake\Event\Event;
use Cake\Http\Response;

/**
 * WebAPIの認証コンポーネント
 *
 * 画面やモバイルアプリとは大幅に事情が違うので、AspitAuthComponentやAspitAppAuthComponentとは別とする。
 *
 * @property AspitWebApiAuthComponent $AspitWebApiAuth
 * @category Component
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
class AspitWebApiAuthComponent extends Component
{
    //region privateフィールド
    /** @var bool アクセストークン認証無効化フラグ */
    private $_disableAccessTokenAuthentication = false;
    //endregion

    //region メソッド
    /**
     * WebAPI呼び出し時に呼び出され、アクセストークン認証を行う。
     *
     * @param Event $event
     * @return Response|null
     */
    public function startup(Event $event): ?Response
    {
        /* @var BaseWebApiController $controller */
        $controller = $event->getSubject();
        $logger = $controller->getLogger();
        $logger->debug('AspitWebApiAuthComponent->startup()');
        if ($this->_disableAccessTokenAuthentication) {
            $logger->debug('アクセストークン認証無効');
            return null;
        }

        $logger->debug('アクセストークン認証有効');
        $authorization = $controller->getRequest()->getHeaderLine('Authorization');
        if (strpos($authorization, 'Bearer ') === 0) {
            $token = substr($authorization, 7);
            $dao = new WebApiAuthDao($controller);
            try {
                $accessData = $dao->selectAccessTokenInformation($token);
                $aspitWebApiAccessData = $controller->getAspitWebApiAccessData();
                $aspitWebApiAccessData->setAccessData($accessData);
                //必要な『利用機能』のチェック
                $scope = $controller->getScope();
                if ($scope) {
                    if (!$dao->selectExistsScope($aspitWebApiAccessData->clientId(), $scope)) {
                        $data = ['result' => false, 'message' => getAspitMessage(CODE_AUTHORIZATION_ERROR)];
                        $controller->disableAutoRender();
                        $controller->response = $controller->response->withType('application/json')
                            ->withStatus(401)
                            ->withHeader('WWW-Authenticate', 'Bearer error="insufficient_scope"')
                            ->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
                        return $controller->response;
                    }
                }

                //APIコール最終日時の更新
                $dao->updateLastAccessTime($accessData['クライアントID'], $accessData['APIユーザID']);
                // 正常終了
                return null;
            } catch (AspitNoRecordException $e) {
                try {
                    //無効なトークンを削除
                    $dao->deleteZAPPLogonInformation($token);
                } catch (AspitDatabaseException $ignore) {
                }
            } catch (AspitDatabaseException $e) {
                //DBエラー
                $logger->error('アクセストークン認証エラー', $e);
            }
        }

        //認証失敗
        $data = ['result' => false, 'message' => getAspitMessage(CODE_AUTHENTICATION_ERROR)];
        $controller->disableAutoRender();
        $controller->response = $controller->response->withType('application/json')
            ->withStatus(401)
            ->withHeader('WWW-Authenticate', 'Bearer error="invalid_token"')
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
