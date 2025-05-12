<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi;

//インポート
use App\Common\Enum\ConnectionNo;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitWebApiException;
use App\Controller\WebApi\Dao\WebApiAuthDao;
use Cake\Http\Response;
use Exception;
use Throwable;

/**
 * WebAPIのエントリ関連コントローラー。
 *
 * このクラスのAPIはアクセストークン無しで呼び出す前提
 * URL:/ASPIT_BASE/webapi/oauth2/ と対応。
 *
 * @category Controller
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
class Oauth2Controller extends BaseWebApiController
{
    //region 定数
    /** 実験用API『version』が返却する定数。リビジョンと課題キーの数字を組み合わせている */
    private const VERSION = '250425.1036';

    /** [Z_APIアクセストークン].[アクセストークン]の長さ */
    const ACCESS_TOKEN_LENGTH = 50;

    /** [Z_APIリフレッシュトークン].[リフレッシュトークン]の長さ */
    const REFRESH_TOKEN_LENGTH = 50;
    //endregion

    //region 実装が必要なメソッド

    /**
     * 必要な『利用機能』を返却するメソッド。
     *
     * @return string ''
     */
    public function getScope(): string
    {
        return '';
    }

    /**
     * Aspit業務向けAPIの基盤コントローラーの初期処理。
     *
     * @throws Exception
     */
    public function initialize()
    {
        //・BaseWebApiControllerの処理を呼ぶ
        parent::initialize();
        //・アクセストークン認証無効
        $this->AspitWebApiAuth->disableAccessTokenAuthentication();
    }

    //endregion

    //region WebAPIのメソッド
    /**
     * WebAPIの動作確認用API。
     *
     * URL:/ASPIT_BASE/webapi/oauth2/version/ と対応。
     *
     * @return Response
     */
    public function version(): Response
    {
        $this->request->allowMethod(['get']);
        $this->logger->debug('Oauth2Controller->version : GET DATA＝' . var_export($this->getRequest()->getQuery(), true));

        $data = ['version' => self::VERSION];

        //JSONで結果返却
        $this->autoRender = false;
        $this->response = $this->response->withType('application/json')->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        return $this->response;
    }

    /**
     * アクセストークンリクエスト用API。
     *
     * URL:/ASPIT_BASE/webapi/oauth2/token/ と対応。
     *
     * @return Response
     */
    public function token(): Response
    {
        $this->request->allowMethod(['post']);
        $requestData = json_decode(file_get_contents("php://input"), true) ?? [];
        $this->logger->debug('Oauth2Controller->token : POST JSON＝' . var_export($requestData, true));

        try {
            //アクセストークンリクエスト処理メイン
            $data = $this->tokenMain($requestData);

            //JSONで結果返却
            $this->disableAutoRender();
            $this->response = $this->response->withType('application/json')
                ->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        } catch (AspitWebApiException $e) {
            //認証失敗時
            $data = ['result' => false, 'message' => $e->getMessage()];
            $this->disableAutoRender();
            $this->response = $this->response->withType('application/json')
                ->withStatus(401)
                ->withHeader('WWW-Authenticate', 'Bearer error="invalid_request"')
                ->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));
        } catch (Throwable $e) {
            //DBエラー等
            $data = ['result' => false, 'message' => $e->getMessage()];
            $this->disableAutoRender();
            $this->response = $this->response->withType('application/json')
                ->withStatus(500)
                ->withStringBody(json_encode($data, JSON_UNESCAPED_UNICODE));

        }
        return $this->response;
    }

    //region token()の内部処理

    /**
     * アクセストークンリクエスト処理メイン。
     *
     * ・grant_type＝”authorization_code”の場合、有効なアクセストークン及びリフレッシュトークン取得要求
     * ・grant_type＝”refresh_token”の場合、期限切れ時の新しいアクセストークンを取得要求
     *
     * @param array $requestData リクエストのJSONデータ
     * @return array アクセストークンリクエスト処理結果
     * @throws AspitWebApiException 認証失敗時
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException トランザクションエラー時
     */
    private function tokenMain(array $requestData): array
    {
        //・バリデーションチェック
        $requestData += ['grant_type' => '', 'client_id' => '', 'client_secret' => '', 'api_user_id' => '', 'api_user_password' => '', 'refresh_token' => ''];
        $grantType = $requestData['grant_type'];
        $clientId = $requestData['client_id'];
        switch ($grantType) {
            case 'authorization_code':
                if (empty($clientId)) {
                    $this->logger->debug('Oauth2Controller->tokenMain : client_id 無し');
                    throw new AspitWebApiException(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, 'client_id'));
                }
                if (empty($requestData['client_secret'])) {
                    $this->logger->debug('Oauth2Controller->tokenMain : client_secret 無し');
                    throw new AspitWebApiException(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, 'client_secret'));
                }
                if (empty($requestData['api_user_id'])) {
                    $this->logger->debug('Oauth2Controller->tokenMain : api_user_id 無し');
                    throw new AspitWebApiException(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, 'api_user_id'));
                }
                if (empty($requestData['api_user_password'])) {
                    $this->logger->debug('Oauth2Controller->tokenMain : api_user_password 無し');
                    throw new AspitWebApiException(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, 'api_user_password'));
                }
                return $this->tokenMain_authorization_code($clientId, $requestData['client_secret'], $requestData['api_user_id'], $requestData['api_user_password']);
            case 'refresh_token':
                if (empty($clientId)) {
                    $this->logger->debug('Oauth2Controller->tokenMain : client_id 無し');
                    throw new AspitWebApiException(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, 'client_id'));
                }
                if (empty($requestData['refresh_token'])) {
                    $this->logger->debug('Oauth2Controller->tokenMain : refresh_token 無し');
                    throw new AspitWebApiException(getAspitMessage(CODE_VALIDATE_INPUT_REQUIRED, 'refresh_token'));
                }
                return $this->tokenMain_refresh_token($clientId, $requestData['refresh_token']);
            default:
                $this->logger->debug("Oauth2Controller->tokenMain : grant_type 不正：$grantType");
                throw new AspitWebApiException(getAspitMessage(CODE_VALIDATE_INVALID_FORMAT, 'grant_type'));
        }
    }

    /**
     * 有効なアクセストークン及びリフレッシュトークン取得処理。
     *
     * @param string $clientId        クライアントID
     * @param string $clientSecret    クライアントシークレット
     * @param string $apiUserId       APIユーザID
     * @param string $apiUserPassword APIユーザパスワード
     * @return array アクセストークンリクエスト処理結果
     * @throws AspitWebApiException 認証失敗時
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException トランザクションエラー時
     */
    private function tokenMain_authorization_code(string $clientId, string $clientSecret, string $apiUserId, string $apiUserPassword): array
    {
        $this->logger->debug('Oauth2Controller->tokenMain_authorization_code(' . $clientId . ', ' . $clientSecret . ', ' . $apiUserId . ', ' . $apiUserPassword . ')');
        $dao = new WebApiAuthDao($this);

        //[M_APIクライアント]の有効判定
        if (!$dao->selectValidateMApiClient($clientId, $clientSecret)) {
            $this->logger->debug('Oauth2Controller->tokenMain : クライアントID無効');
            throw new AspitWebApiException(getAspitMessage(CODE_AUTHENTICATION_ERROR));
        }

        //[M_APIユーザ]の有効判定
        if (!$dao->selectValidateMApiUser($clientId, $apiUserId, $apiUserPassword)) {
            $this->logger->debug('Oauth2Controller->tokenMain : APIユーザID無効');
            throw new AspitWebApiException(getAspitMessage(CODE_AUTHENTICATION_ERROR));
        }

        //アクセストークンとリフレッシュトークンを再生成して返却
        return $this->transaction(function () use ($dao, $clientId, $apiUserId) {
            //[Z_APIアクセストークン]へのDELETE-INSERT-SELECT
            $accessTokenData = $dao->insertZApiAccessToken($clientId, $apiUserId, self::ACCESS_TOKEN_LENGTH);
            //[Z_APIリフレッシュトークン]へのDELETE-INSERT-SELECT
            $refreshTokenData = $dao->insertZApiRefreshToken($clientId, $apiUserId, self::REFRESH_TOKEN_LENGTH);
            return [
                'access_token'            => $accessTokenData['アクセストークン'],
                'access_token_expire_in'  => $accessTokenData['有効期限日時'],
                'token_type'              => 'Bearer',
                'refresh_token'           => $refreshTokenData['リフレッシュトークン'],
                'refresh_token_expire_in' => $refreshTokenData['有効期限日時'],
            ];
        }, ConnectionNo::STANDARD);
    }

    /**
     * 期限切れ時の新しいアクセストークンを取得処理。
     *
     * @param string $clientId     クライアントID
     * @param string $refreshToken リフレッシュトークン
     * @return array アクセストークンリクエスト処理結果
     * @throws AspitWebApiException 認証失敗時
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException トランザクションエラー時
     */
    private function tokenMain_refresh_token(string $clientId, string $refreshToken): array
    {
        $this->logger->debug('Oauth2Controller->tokenMain_authorization_code(' . $clientId . ', ' . $refreshToken . ')');
        $dao = new WebApiAuthDao($this);

        //[M_APIクライアント]の有効判定
        if (!$dao->selectValidateMApiClient($clientId)) {
            $this->logger->debug('Oauth2Controller->tokenMain : クライアントID無効');
            throw new AspitWebApiException(getAspitMessage(CODE_AUTHENTICATION_ERROR));
        }

        //[Z_APIリフレッシュトークン].[APIユーザID]の取得
        try {
            $apiUserId = $dao->selectApiUserIdFromZApiRefreshToken($clientId, $refreshToken);
        } catch (AspitNoRecordException $e) {
            $this->logger->debug('Oauth2Controller->tokenMain : リフレッシュトークン無効');
            throw new AspitWebApiException(getAspitMessage(CODE_AUTHENTICATION_ERROR));
        }

        //アクセストークンとリフレッシュトークンを再生成して返却
        return $this->transaction(function () use ($dao, $clientId, $apiUserId) {
            //[Z_APIアクセストークン]へのDELETE-INSERT-SELECT
            $accessTokenData = $dao->insertZApiAccessToken($clientId, $apiUserId, self::ACCESS_TOKEN_LENGTH);
            //[Z_APIリフレッシュトークン]へのDELETE-INSERT-SELECT
            $refreshTokenData = $dao->insertZApiRefreshToken($clientId, $apiUserId, self::REFRESH_TOKEN_LENGTH);
            return [
                'access_token'            => $accessTokenData['アクセストークン'],
                'access_token_expire_in'  => $accessTokenData['有効期限日時'],
                'token_type'              => 'Bearer',
                'refresh_token'           => $refreshTokenData['リフレッシュトークン'],
                'refresh_token_expire_in' => $refreshTokenData['有効期限日時'],
            ];
        }, ConnectionNo::STANDARD);
    }
    //endregion
    //endregion
}
