<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Api\Dao;

use App\Common\Dao\AspitAuthDao;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;

/**
 * ワンタイムトークンの生成等に利用するDAOクラス
 *
 * @category DataAccessObject
 * @version  Rev 22.6.9   V2A9-387 ローカルタイムレコーダー機能における勤務一覧画面の表示方式変更 新規作成 by 吉村
 */
class OneTimeTokenDao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit業務基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    /**
     * [Z_ログオン情報_制限]テーブルの最終アクセス日時の更新処理。
     *
     * @param string $restrictedAspitId  制限ログオン用AspitID。
     * @param string $restrictedLogonKey 制限ログオンキー
     * @return int 更新レコード数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateLastAccessTimeLogonRestrictedTable(string $restrictedAspitId, string $restrictedLogonKey): int
    {
        $dao = new AspitAuthDao($this->info);
        return $dao->updateLastAccessTimeLogonRestrictedTable($restrictedAspitId, $restrictedLogonKey);
    }

    /**
     * 制限ログオン用AspitID指定による、ログオン情報取得処理。
     *
     * @param string $restrictedAspitId 制限ログオン用AspitID。
     * @return array ログオン情報の配列。
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時
     */
    public function selectLogonInfoByRestrictedAspitId(string $restrictedAspitId): array
    {
        $dao = new AspitAuthDao($this->info);
        return $dao->selectLogonInfoByRestrictedAspitId($restrictedAspitId);
    }

    /**
     * ワンタイムトークン生成＆[Z_ワンタイムトークン]への登録処理。
     *
     * @param string $restrictedAspitId  制限ログオン用AspitID。
     * @param string $restrictedLogonKey 制限ログオンキー
     * @param string $destUrl            宛先URL
     * @param array  $data               データ
     * @return string 生成したトークン
     * @throws AspitException DBエラー発生時および、ワンタイムトークン生成失敗時
     */
    public function insertAndGetOneTimeToken(string $restrictedAspitId, string $restrictedLogonKey, string $destUrl, array $data): string
    {
        $token = '';

        for ($xIdx = 0; $token == '' && $xIdx < 10; $xIdx++) {
            //23文字の文字列を生成
            $token = uniqid('', true);

            //SQL構築
            $sql = <<<SQL
MERGE INTO [Z_ワンタイムトークン] USING (
SELECT
 :token AS [トークン]
,:aspitId AS [AspitID]
,:restrictedLogonKey AS [制限ログオンキー]
,:destUrl AS [宛先URL]
,:data AS [データ]
) AS TMP
 ON TMP.[トークン] = [Z_ワンタイムトークン].[トークン]
 WHEN NOT MATCHED THEN
 INSERT (
 [トークン]
,[AspitID]
,[制限ログオンキー]
,[宛先URL]
,[データ]
) VALUES (
 TMP.[トークン]
,TMP.[AspitID]
,TMP.[制限ログオンキー]
,TMP.[宛先URL]
,TMP.[データ]
);
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('token', $token);
            $stmt->bindStrValue('aspitId', $restrictedAspitId);
            $stmt->bindStrValue('restrictedLogonKey', $restrictedLogonKey);
            $stmt->bindStrValue('destUrl', $destUrl);
            $stmt->bindStrValue('data', json_encode($data));
            //INSERT実行
            $rowCount = $stmt->executeSql();
            $stmt = NULL;
            if ($rowCount === 0) {
                //トーキンのキー衝突？トークン生成からリトライ
                $token = '';
            }
        }
        if ($token == '') {
            //リトライオーバー
            throw new AspitException('トークン生成に失敗しました。');
        }
        return $token;
    }

    /**
     * [Z_ワンタイムトークン]の情報取得処理。
     *
     * @param string $token トークン
     * @return array [Z_ワンタイムトークン]の情報
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコードなし時
     */
    public function selectTokenData(string $token): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [トークン]
,[AspitID]
,[制限ログオンキー]
,[宛先URL]
,[データ]
 FROM [Z_ワンタイムトークン] WITH(NOLOCK)
 WHERE [トークン] = :token
 AND [有効期限日時] > GETDATE()
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('token', $token);
        //１行を[項目名 => 値]形式の１次元配列で読み込む
        return $stmt->selectFirstRow();
    }

    /**
     * [Z_ワンタイムトークン]の削除処理。
     *
     * @param string $token トークン
     * @return void
     */
    public function deleteTokenData(string $token)
    {
        try {
            //SQL構築
            $sql = 'DELETE [Z_ワンタイムトークン] WHERE [トークン] = :token';
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('token', $token);//DELETE実行
            $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
        }
    }
}
