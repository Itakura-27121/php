<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\AppApi\Dao;

//インポート
use App\Common\Dao\BaseAspitDao;
use App\Common\Dao\MMaintenanceMessageDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitAppAccessData;
use App\Common\Utility\DateTimeUtility;

/**
 * モバイルアプリ用APIの認証関連処理用のDAOクラス。
 *
 * AppController、AspitAppAuthComponent、ChangePasswordController、MyInfoControllerから呼ばれる想定
 *
 * @category DataAccessObject
 * @version  Rev 21.7.29  V2A9-243 勤怠シフトアプリの開発 by 吉村
 */
class AppAuthDao extends BaseAspitDao
{
    /**
     * メンテナンスチェック処理（使用ﾌﾗｸﾞ＝１のメッセージ有無で判定）
     *
     * @return bool true：メンテナンス中
     * @throws AspitException DBエラー発生時
     */
    public function selectIsMaintenance(): bool
    {
        $dao = new MMaintenanceMessageDao($this->info);
        return $dao->selectIsMaintenance();
    }

    /**
     * [M_社員]より、従業員情報を取得する
     *
     * @param int $kigyoCode    企業CD
     * @param int $employeeCode 社員CD
     * @return array 従業員情報
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectEmployee(int $kigyoCode, int $employeeCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_社員].[企業CD]
,[M_社員].[社員CD]
,[M_社員].[社員区分]
,[M_社員].[氏名]
,[M_社員].[生年月日]
,CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END AS 店舗CD
,CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新部署CD] ELSE [M_社員].[部署CD] END AS 部署CD
,[M_APPパスワード].[パスワードハッシュ]
,[M_企業].[企業略称]
,[M_店舗].[店舗名称]
,[M_部署].[部署名称]
 FROM [M_社員] WITH(NOLOCK)
 LEFT JOIN [M_APPパスワード] WITH(NOLOCK)
 ON [M_APPパスワード].[企業CD] = [M_社員].[企業CD]
 AND [M_APPパスワード].[社員CD] = [M_社員].[社員CD]
 LEFT JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [M_社員].[企業CD]
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_社員].[企業CD]
 AND [M_店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 LEFT JOIN [M_部署] WITH(NOLOCK)
 ON [M_部署].[企業CD] = [M_社員].[企業CD]
 AND [M_部署].[部署CD] = CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新部署CD] ELSE [M_社員].[部署CD] END
 WHERE [M_社員].[企業CD] = :kigyoCode
 AND [M_社員].[社員CD] = :employeeCode
 AND [M_社員].[退社年月日] >= CONVERT(VARCHAR, GETDATE(), 111)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $kigyoCode);
        $stmt->bindIntValue('employeeCode', $employeeCode);

        //１行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * [Z_APPログオン情報]への登録および、アクセストークンの生成処理。
     *
     * @param array  $employee 従業員情報
     * @param string $fcmToken FCMトークン
     * @return string アクセストークン
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertZAppLogonInformation(array $employee, string $fcmToken): string
    {
        // 事前削除
        $sql = 'DELETE FROM [Z_APPログオン情報] WHERE [企業CD] = :kigyoCode AND [社員CD] = :employeeCode';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $employee['企業CD']);
        $stmt->bindIntValue('employeeCode', $employee['社員CD']);
        //DELETE実行
        $stmt->executeSql();

        $token = '';
        for ($xIdx = 0; $token == '' && $xIdx < 10; $xIdx++) {
            // アクセストークン生成
            $token = $this->createToken($employee, $xIdx);
            //SQL構築
            $sql = <<<'SQL'
MERGE INTO [Z_APPログオン情報] USING
(SELECT
 :token AS [アクセストークン]
,DATEADD(DAY, 30, GETDATE()) AS [有効期限日時]
,:kigyoCode AS [企業CD]
,:employeeCode AS [社員CD]
,:tenpoCode AS [店舗CD]
,:bushoCode AS [部署CD]
,:kigyoName AS [企業略称]
,:employeeName AS [社員名称]
,:tenpoName AS [店舗名称]
,:bushoName AS [部署名称]
,:fcmToken AS [FCMトークン]
,:ipAddress AS [IPアドレス]
,GETDATE() AS [最終アクセス日時]
) AS TMP
 ON TMP.[アクセストークン] = [Z_APPログオン情報].[アクセストークン]
 WHEN NOT MATCHED THEN
 INSERT
([アクセストークン]
,[有効期限日時]
,[企業CD]
,[社員CD]
,[店舗CD]
,[部署CD]
,[企業略称]
,[社員名称]
,[店舗名称]
,[部署名称]
,[FCMトークン]
,[IPアドレス]
,[最終アクセス日時]
) VALUES
(TMP.[アクセストークン]
,TMP.[有効期限日時]
,TMP.[企業CD]
,TMP.[社員CD]
,TMP.[店舗CD]
,TMP.[部署CD]
,TMP.[企業略称]
,TMP.[社員名称]
,TMP.[店舗名称]
,TMP.[部署名称]
,TMP.[FCMトークン]
,TMP.[IPアドレス]
,TMP.[最終アクセス日時]
);
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('token', $token);
            $stmt->bindIntValue('kigyoCode', $employee['企業CD']);
            $stmt->bindIntValue('employeeCode', $employee['社員CD']);
            $stmt->bindIntValue('tenpoCode', $employee['店舗CD']);
            $stmt->bindIntValue('bushoCode', $employee['部署CD']);
            $stmt->bindStrValue('kigyoName', $employee['企業略称']);
            $stmt->bindStrValue('employeeName', $employee['氏名']);
            $stmt->bindStrValue('tenpoName', $employee['店舗名称']);
            $stmt->bindStrValue('bushoName', $employee['部署名称']);
            $stmt->bindStrValue('fcmToken', $fcmToken);
            $stmt->bindStrValue('ipAddress', env('REMOTE_ADDR'));
            //INSERT実行
            $rowCount = $stmt->executeSql();
            $stmt = NULL;
            if ($rowCount === 0) {
                //衝突？アクセストークン生成からリトライ
                $token = '';
            }
        }
        if ($token == '') {
            //リトライオーバー
            throw new AspitDatabaseException('アクセストークン生成に失敗しました。');
        }
        return $token;
    }


    /**
     * アクセストークン生成処理
     *
     * @param array $employee 従業員情報
     * @param int   $xIdx     インデックス
     * @return string トークン文字列
     */
    private function createToken(array $employee, int $xIdx): string
    {
        $currentTimeString = date_create()->format(DateTimeUtility::TIME_STRING_FORMAT);
        $baseString = $currentTimeString . '-' . $employee['企業CD'] . '-' . $employee['社員CD'] . '-' . $xIdx;
        //60 文字の文字列に変換
        return password_hash($baseString, PASSWORD_BCRYPT);
    }

    /**
     * [Z_APPログオン情報]の参照処理。
     *
     * @param string $token アクセストークン
     * @return array [Z_APPログオン情報]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectZAppLogonInformation(string $token): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [アクセストークン]
,[M_社員].[企業CD]
,[M_社員].[社員CD]
,CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END AS 店舗CD
,CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新部署CD] ELSE [M_社員].[部署CD] END AS 部署CD
,[M_社員].[社員区分]
,[M_企業].[企業略称]
,[M_社員].[氏名] AS 社員名称
,[M_店舗].[店舗名称]
,[M_部署].[部署名称]
,[FCMトークン]
 FROM [Z_APPログオン情報] WITH(NOLOCK)
 INNER JOIN [M_社員] WITH(NOLOCK)
 ON [M_社員].[企業CD] = [Z_APPログオン情報].[企業CD]
 AND [M_社員].[社員CD] = [Z_APPログオン情報].[社員CD]
 LEFT JOIN [M_企業] WITH(NOLOCK)
 ON [M_企業].[企業CD] = [M_社員].[企業CD]
 LEFT JOIN [M_店舗] WITH(NOLOCK)
 ON [M_店舗].[企業CD] = [M_社員].[企業CD]
 AND [M_店舗].[店舗CD] = CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新店舗CD] ELSE [M_社員].[店舗CD] END
 LEFT JOIN [M_部署] WITH(NOLOCK)
 ON [M_部署].[企業CD] = [M_社員].[企業CD]
 AND [M_部署].[部署CD] = CASE WHEN [M_社員].[新店舗開始日] <= CONVERT(VARCHAR, GETDATE(), 111) THEN [M_社員].[新部署CD] ELSE [M_社員].[部署CD] END
 WHERE [アクセストークン] = :token
 AND [有効期限日時] >= GETDATE()
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('token', $token);

        //１行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * [Z_APPログオン情報]への登録および、アクセストークンの生成処理。
     *
     * @param AspitAppAccessData $accessData   アクセスデータ
     * @param string             $passwordHash パスワードハッシュ
     * @return int DBレコード作用行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function mergeMAppPassword(AspitAppAccessData $accessData, string $passwordHash): int
    {
        //SQL構築
        $sql = <<<'SQL'
MERGE INTO [M_APPパスワード] USING
(SELECT
 :kigyoCode AS [企業CD]
,:employeeCode AS [社員CD]
,:passwordHash AS [パスワードハッシュ]
,Replace(CONVERT(VARCHAR, GETDATE(), 120),'-','/') AS [更新日付]
) AS TMP
 ON TMP.[企業CD] = [M_APPパスワード].[企業CD]
 AND TMP.[社員CD] = [M_APPパスワード].[社員CD]
 WHEN MATCHED THEN
 UPDATE SET
 [パスワードハッシュ] = TMP.[パスワードハッシュ]
,[ユーザID] = TMP.[社員CD]
,[更新日付] = TMP.[更新日付]
 WHEN NOT MATCHED THEN
 INSERT
([企業CD]
,[社員CD]
,[パスワードハッシュ]
,[ユーザID]
,[更新日付]
) VALUES
(TMP.[企業CD]
,TMP.[社員CD]
,TMP.[パスワードハッシュ]
,TMP.[社員CD]
,TMP.[更新日付]
);
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $accessData->kigyoCode());
        $stmt->bindIntValue('employeeCode', $accessData->employeeCode());
        $stmt->bindStrValue('passwordHash', $passwordHash);
        //MERGE実行
        return $stmt->executeSql();
    }

    /**
     * [Z_APPログオン情報]のFCMトークンの更新処理。
     *
     * @param string $token    アクセストークン
     * @param string $fcmToken FCMトークン
     * @return int DBレコード作用行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateFcmToken(string $token, string $fcmToken): int
    {
        //SQL構築
        $sql = <<<'SQL'
UPDATE [Z_APPログオン情報] SET
 [FCMトークン] = :fcmToken
 WHERE [アクセストークン] = :token
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('fcmToken', $fcmToken);
        $stmt->bindStrValue('token', $token);
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [Z_APPログオン情報]のアクセス情報の更新処理。
     *
     * @param string $token アクセストークン
     * @return int DBレコード作用行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateLastAccessTime(string $token): int
    {
        //SQL構築
        $sql = <<<'SQL'
UPDATE [Z_APPログオン情報] SET
 [IPアドレス] = :ipAddress
,[最終アクセス日時] = GETDATE()
 WHERE [アクセストークン] = :token
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('token', $token);
        $stmt->bindStrValue('ipAddress', env('REMOTE_ADDR'));
        //UPDATE実行
        return $stmt->executeSql();
    }

    /**
     * [Z_APPログオン情報]のレコード削除処理。
     *
     * @param string $token アクセストークン
     * @return int DBレコード作用行数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteZAPPLogonInformation(string $token): int
    {
        //SQL構築
        $sql = 'DELETE FROM [Z_APPログオン情報] WHERE [アクセストークン] = :token';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('token', $token);
        //DELETE実行
        return $stmt->executeSql();
    }
}
