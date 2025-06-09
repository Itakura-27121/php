<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Component;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Controller\WebApi\BaseWebApiController;
use App\Controller\WebApi\Dao\WebApiAuthDao;
use Cake\Controller\Component;
use Cake\Event\Event;
use Cake\Http\Response;
use Throwable;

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
            //認証不要
            $logger->debug('アクセストークン認証無効');
            return null;
        }

        $logger->debug('アクセストークン認証有効');
        $authorization = $controller->getRequest()->getHeaderLine('Authorization');
        if (strpos($authorization, 'Bearer ') !== 0) {
            //認証失敗
            return $this->createErrorResponse($controller, CODE_AUTHENTICATION_ERROR, 'Bearer error="invalid_token"');
        }

        try {
            $token = substr($authorization, 7);
            $dao = new WebApiAuthDao($controller);

            //アクセストークン認証チェック
            $accessData = $dao->selectAccessTokenInformation($token);
            if (empty($accessData)) {
                //認証失敗
                try {
                    //無効なトークンを削除
                    $dao->deleteZAPPLogonInformation($token);
                } catch (AspitDatabaseException $ignore) {
                }
                return $this->createErrorResponse($controller, CODE_AUTHENTICATION_ERROR, 'Bearer error="invalid_token"');
            }
            $aspitWebApiAccessData = $controller->getAspitWebApiAccessData();
            $aspitWebApiAccessData->setAccessData($accessData);

            //必要な『利用機能』の認可チェック
            $scope = $controller->getScope();
            if ($scope) {
                if (!$dao->selectExistsScope($aspitWebApiAccessData->clientId(), $scope)) {
                    //認可失敗
                    return $this->createErrorResponse($controller, CODE_AUTHORIZATION_ERROR, 'Bearer error="insufficient_scope"');
                }
            }

            //APIコール回数上限チェック
            if (!$dao->selectValidateAPICallCount($accessData['クライアントID'], $accessData['APIユーザID'], $accessData['APIコール回数単位分数'], $accessData['APIコール回数上限'])) {
                //上限超過
                $controller->disableAutoRender();
                $controller->response = $controller->response->withType('application/json')
                    ->withStatus(429)
                    ->withStringBody(json_encode(['messages' => [getAspitMessage(CODE_TOO_MANY_REQUESTS)]], JSON_UNESCAPED_UNICODE));
                return $controller->response;
            }

            //APIコール最終日時の更新
            $dao->updateLastAccessTime($accessData['クライアントID'], $accessData['APIユーザID'], $controller->getRequest()->getRequestTarget());
            // 正常終了
            return null;
        } catch (Throwable $e) {
            //DBエラー等
            $logger->error('アクセストークン認証エラー', $e);
            if ($e instanceof AspitException) {
                $message = $e->getMessage();
            } else {
                $message = getAspitMessage(CODE_UNEXPECTED_ERROR);
            }
            $controller->disableAutoRender();
            $controller->response = $controller->response->withType('application/json')
                ->withStatus(500)
                ->withStringBody(json_encode(['messages' => [$message]], JSON_UNESCAPED_UNICODE));
            return $controller->response;
        }
    }

    /**
     * エラーレスポンスの作成処理。
     *
     * @param BaseWebApiController $controller コントローラークラス
     * @param int                  $code       エラーコード
     * @param string               $error      エラー情報
     * @return Response 返却用レスポンス
     */
    private function createErrorResponse(BaseWebApiController $controller, int $code, string $error): Response
    {
        $controller->disableAutoRender();
        $controller->response = $controller->response->withType('application/json')
            ->withStatus(401)
            ->withHeader('WWW-Authenticate', $error)
            ->withStringBody(json_encode(['messages' => [getAspitMessage($code)]], JSON_UNESCAPED_UNICODE));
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
