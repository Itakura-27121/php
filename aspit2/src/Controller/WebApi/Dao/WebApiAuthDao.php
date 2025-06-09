<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\WebApi\Dao;

//インポート
use App\Common\Dao\BaseAspitDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;

/**
 * WebAPIの認証関連処理用のDAOクラス。
 *
 * AspitWebApiAuthComponent及び、関連Controllerから呼ばれる想定
 *
 * @category DataAccessObject
 * @version  Rev 25.4.25  V2A9-1036 「ASPIT」売上管理システム　データ出力用API公開の件（s-1325） by 吉村
 */
class WebApiAuthDao extends BaseAspitDao
{
    //region AspitWebApiAuthComponent用のメソッド

    /**
     * アクセスAPIユーザデータの取得処理。
     *
     * @param string $token アクセストークン
     * @return array アクセスAPIユーザデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectAccessTokenInformation(string $token): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [Z_APIアクセストークン].[アクセストークン]
,[M_APIクライアント].[クライアントID]
,[M_APIクライアント].[利用者区分]
,[M_APIユーザ].[APIユーザID]
,[M_APIユーザ].[ComCode]
,[M_APIユーザ].[FcMode]
,[M_APIユーザ].[APIコール回数単位分数]
,[M_APIユーザ].[APIコール回数上限]
 FROM [Z_APIアクセストークン] WITH(NOLOCK)
 INNER JOIN [M_APIクライアント] WITH(NOLOCK)
 ON [M_APIクライアント].[クライアントID] = [Z_APIアクセストークン].[クライアントID]
 INNER JOIN [M_APIユーザ] WITH(NOLOCK)
 ON [M_APIユーザ].[クライアントID] = [Z_APIアクセストークン].[クライアントID]
 AND [M_APIユーザ].[APIユーザID] = [Z_APIアクセストークン].[APIユーザID]
 WHERE [Z_APIアクセストークン].[アクセストークン] = :token
 AND [Z_APIアクセストークン].[有効期限日時] >= GETDATE()
 AND [M_APIクライアント].[利用停止フラグ] = 0
 AND [M_APIユーザ].[利用停止フラグ] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('token', $token);

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * 必要な『利用機能』の存在チェック処理。
     *
     * @param string $clientId クライアントID
     * @param string $scope    利用機能
     * @return bool 必要な『利用機能』の有無
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistsScope(string $clientId, string $scope): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_APIクライアント利用機能] WITH(NOLOCK)
 WHERE [クライアントID] = :clientId
 AND [利用機能] = :scope
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('scope', $scope);

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * APIコール回数上限チェック処理。
     *
     * @param string $clientId  クライアントID
     * @param string $apiUserId APIユーザID
     * @param string $minute    [M_APIユーザ].[APIコール回数単位分数]
     * @param string $limit     [M_APIユーザ].[APIコール回数上限]
     * @return bool OK（上限未満）の場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidateAPICallCount(string $clientId, string $apiUserId, string $minute, string $limit): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT COUNT(*) FROM [L_WebAPIユーザ使用履歴] WITH(NOLOCK)
 WHERE [クライアントID] = :clientId
 AND [APIユーザID] = :apiUserId
 AND [APIコール日時] > DATEADD(MINUTE, -1 * :minute, GETDATE())
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('apiUserId', $apiUserId);
        $stmt->bindIntValue('minute', $minute);
        try {
            //数値型単一項目取得
            return $stmt->selectCaluculateFirst() < (int)$limit;
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * [L_WebAPIユーザ使用履歴]の登録と[M_APIユーザ].[APIコール最終日時]と[M_APIクライアント].[APIコール最終日時]の更新処理。
     *
     * @param string $clientId      クライアントID
     * @param string $apiUserId     APIユーザID
     * @param string $requestTarget リクエストターゲット
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateLastAccessTime(string $clientId, string $apiUserId, string $requestTarget)
    {
        //[L_WebAPIユーザ使用履歴]の登録
        $sql = <<<SQL
INSERT INTO [L_WebAPIユーザ使用履歴]
    ([クライアントID],[APIユーザID],[REMOTE_ADDR],[RequestTarget])
VALUES
    (:clientId, :apiUserId, :remoteAddr, CONVERT(varchar(200), :requestTarget))
SQL;
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('apiUserId', $apiUserId);
        $stmt->bindStrValue('remoteAddr', env('REMOTE_ADDR'));
        $stmt->bindStrValue('requestTarget', $requestTarget);
        $stmt->executeSql();

        //[M_APIユーザ].[APIコール最終日時]の更新
        $sql = 'UPDATE [M_APIユーザ] SET [APIコール最終日時] = GETDATE() WHERE [クライアントID] = :clientId AND [APIユーザID] = :apiUserId';
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('apiUserId', $apiUserId);
        $stmt->executeSql();

        //[M_APIクライアント].[APIコール最終日時]の更新
        $sql = 'UPDATE [M_APIクライアント] SET [APIコール最終日時] = GETDATE() WHERE [クライアントID] = :clientId';
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->executeSql();
    }

    /**
     * [Z_APIアクセストークン]のレコード削除処理。
     *
     * @param string $token アクセストークン
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteZAPPLogonInformation(string $token)
    {
        //[Z_APIアクセストークン]のレコード削除
        $sql = 'DELETE FROM [Z_APIアクセストークン] WHERE [アクセストークン] = :token';
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('token', $token);
        $stmt->executeSql();
    }

    //endregion

    //region Oauth2Controller用のメソッド
    /**
     * [M_APIクライアント]の有効判定処理。
     *
     * @param string $clientId     クライアントID
     * @param string $clientSecret クライアントシークレット
     * @return bool クライアントID・クライアントシークレットが有効かどうか
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidateMApiClient(string $clientId, string $clientSecret = ''): bool
    {
        //SQL構築
        if ($clientSecret) {
            $sql = <<<SQL
SELECT * FROM [M_APIクライアント]
 WHERE [クライアントID] = :clientId
 AND [クライアントシークレット] = :clientSecret
 AND [利用停止フラグ] = 0
SQL;
        } else {
            $sql = <<<SQL
SELECT * FROM [M_APIクライアント]
 WHERE [クライアントID] = :clientId
 AND [利用停止フラグ] = 0
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        if ($clientSecret) {
            $stmt->bindStrValue('clientSecret', $clientSecret);
        }

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [M_APIユーザ]の有効判定処理。
     *
     * @param string $clientId        クライアントID
     * @param string $apiUserId       APIユーザID
     * @param string $apiUserPassword APIユーザパスワード
     * @return bool APIユーザID・クライアントシークレットが有効かどうか
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectValidateMApiUser(string $clientId, string $apiUserId, string $apiUserPassword): bool
    {
        //SQL構築
        $sql = <<<SQL
SELECT * FROM [M_APIユーザ]
 WHERE [クライアントID] = :clientId
 AND [APIユーザID] = :apiUserId
 AND [APIユーザパスワード] = :apiUserPassword
 AND [利用停止フラグ] = 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('apiUserId', $apiUserId);
        $stmt->bindStrValue('apiUserPassword', $apiUserPassword);

        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * [Z_APIリフレッシュトークン].[APIユーザID]の取得処理。
     *
     * @param string $clientId     クライアントID
     * @param string $refreshToken リフレッシュトークン
     * @return string [Z_APIリフレッシュトークン].[APIユーザID]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectApiUserIdFromZApiRefreshToken(string $clientId, string $refreshToken): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [APIユーザID] FROM [Z_APIリフレッシュトークン]
 WHERE [クライアントID] = :clientId
 AND [リフレッシュトークン] = :refreshToken
 AND [有効期限日時] >= GETDATE()
 AND EXISTS (SELECT * FROM [M_APIユーザ] WHERE [M_APIユーザ].[クライアントID] = [Z_APIリフレッシュトークン].[クライアントID] AND [M_APIユーザ].[APIユーザID] = [Z_APIリフレッシュトークン].[APIユーザID] AND [M_APIユーザ].[利用停止フラグ] = 0)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('refreshToken', $refreshToken);

        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * [Z_APIアクセストークン]へのDELETE-INSERT-SELECT処理。
     *
     * @param string $clientId    クライアントID
     * @param string $apiUserId   APIユーザID
     * @param int    $tokenLength アクセストークンの長さ
     * @return array [Z_APIアクセストークン].[アクセストークン],[有効期限日時]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException 認証失敗時
     */
    public function insertZApiAccessToken(string $clientId, string $apiUserId, int $tokenLength): array
    {
        // 事前削除
        $sql = 'DELETE FROM [Z_APIアクセストークン] WHERE [クライアントID] = :clientId AND [APIユーザID] = :apiUserId';
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('apiUserId', $apiUserId);
        $stmt->executeSql();

        // アクセストークン生成
        $accessToken = '';
        for ($xIdx = 0; $accessToken == '' && $xIdx < 10; $xIdx++) {
            $accessToken = self::createRandomString($tokenLength);

            //[Z_APIアクセストークン]へ登録
            $sql = <<<'SQL'
MERGE INTO [Z_APIアクセストークン] USING
(SELECT
 :accessToken AS [アクセストークン]
,:clientId AS [クライアントID]
,:apiUserId AS [APIユーザID]
) AS TMP
 ON TMP.[アクセストークン] = [Z_APIアクセストークン].[アクセストークン]
 WHEN NOT MATCHED THEN
 INSERT
([アクセストークン]
,[クライアントID]
,[APIユーザID]
) VALUES
(TMP.[アクセストークン]
,TMP.[クライアントID]
,TMP.[APIユーザID]
);
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('accessToken', $accessToken);
            $stmt->bindStrValue('clientId', $clientId);
            $stmt->bindStrValue('apiUserId', $apiUserId);
            //INSERT実行
            $rowCount = $stmt->executeSql();
            $stmt = NULL;
            if ($rowCount === 0) {
                //衝突？トークン生成からリトライ
                $accessToken = '';
            }
        }
        if ($accessToken == '') {
            //リトライオーバー
            throw new AspitDatabaseException('アクセストークン生成に失敗しました。');
        }

        //[Z_APIアクセストークン]の情報取得
        $sql = 'SELECT [アクセストークン],[有効期限日時] FROM [Z_APIアクセストークン] WHERE [アクセストークン] = :accessToken';
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('accessToken', $accessToken);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitException(getAspitMessage(CODE_AUTHENTICATION_ERROR));
        }
    }

    /**
     * [Z_APIリフレッシュトークン]へのDELETE-INSERT-SELECT処理。
     *
     * @param string $clientId    クライアントID
     * @param string $apiUserId   APIユーザID
     * @param int    $tokenLength リフレッシュトークンの長さ
     * @return array [Z_APIリフレッシュトークン].[リフレッシュトークン],[有効期限日時]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitException 認証失敗時
     */
    public function insertZApiRefreshToken(string $clientId, string $apiUserId, int $tokenLength): array
    {
        // 事前削除
        $sql = 'DELETE FROM [Z_APIリフレッシュトークン] WHERE [クライアントID] = :clientId AND [APIユーザID] = :apiUserId';
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('clientId', $clientId);
        $stmt->bindStrValue('apiUserId', $apiUserId);
        $stmt->executeSql();

        // リフレッシュトークン生成
        $refreshToken = '';
        for ($xIdx = 0; $refreshToken == '' && $xIdx < 10; $xIdx++) {
            $refreshToken = self::createRandomString($tokenLength);

            //[Z_APIリフレッシュトークン]へ登録
            $sql = <<<'SQL'
MERGE INTO [Z_APIリフレッシュトークン] USING
(SELECT
 :clientId AS [クライアントID]
,:refreshToken AS [リフレッシュトークン]
,:apiUserId AS [APIユーザID]
) AS TMP
 ON TMP.[クライアントID] = [Z_APIリフレッシュトークン].[クライアントID]
 AND TMP.[リフレッシュトークン] = [Z_APIリフレッシュトークン].[リフレッシュトークン]
 WHEN NOT MATCHED THEN
 INSERT
([クライアントID]
,[リフレッシュトークン]
,[APIユーザID]
) VALUES
(TMP.[クライアントID]
,TMP.[リフレッシュトークン]
,TMP.[APIユーザID]
);
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('clientId', $clientId);
            $stmt->bindStrValue('refreshToken', $refreshToken);
            $stmt->bindStrValue('apiUserId', $apiUserId);
            //INSERT実行
            $rowCount = $stmt->executeSql();
            $stmt = NULL;
            if ($rowCount === 0) {
                //衝突？トークン生成からリトライ
                $refreshToken = '';
            }
        }
        if ($refreshToken == '') {
            //リトライオーバー
            throw new AspitDatabaseException('リフレッシュトークン生成に失敗しました。');
        }

        //[Z_APIリフレッシュトークン]の情報取得
        $sql = 'SELECT [リフレッシュトークン],[有効期限日時] FROM [Z_APIリフレッシュトークン] WHERE [リフレッシュトークン] = :refreshToken';
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('refreshToken', $refreshToken);
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitException(getAspitMessage(CODE_AUTHENTICATION_ERROR));
        }
    }

    /**
     * ランダム文字列生成 (英数字)。
     *
     * @param int $length 長さ
     * @return string ランダム文字列
     */
    private static function createRandomString(int $length): string
    {
        $str = array_merge(range('a', 'z'), range('0', '9'), range('A', 'Z'));
        $r_str = null;
        for ($i = 0; $i < $length; $i++) {
            $r_str .= $str[rand(0, count($str) - 1)];
        }
        return $r_str;
    }

    //endregion
}
