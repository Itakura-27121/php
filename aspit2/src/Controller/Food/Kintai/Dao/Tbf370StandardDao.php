<?php

namespace App\Controller\Food\Kintai\Dao;

use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Utility\DateTimeUtility;

/**
 * 「勤怠承認」画面のDAOクラス(通常接続)
 * 。
 *
 * @category DataAccessObject
 * @version  Rev 21.10.4  No.243 勤怠シフトアプリの開発 新規作成 by 吉村
 */
class Tbf370StandardDao extends BaseAspitFoodDao
{
    /**
     * FCMトークンの取得処理。
     *
     * @param array $summary 申請の概要情報
     * @return string FCMトークン
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFcmToken(array $summary): string
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [FCMトークン]
 FROM [Z_APPログオン情報] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 AND [社員CD] = :employeeCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $summary['企業CD']);
        $stmt->bindIntValue('employeeCode', $summary['社員CD']);
        try {
            //１行の全項目取得
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            return '';
        }
    }

    /**
     * [Z_FCM送信メッセージ]への登録処理。
     *
     * @param string $notifyKey   通知識別キー
     * @param string $title       タイトル
     * @param string $messageBody メッセージボディ
     * @param string $fcmToken    FCMトークン
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertZFcmNotifyMessage(string $notifyKey, string $title, string $messageBody, string $fcmToken)
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [Z_FCM送信メッセージ] (
 [通知識別キー]
,[タイトル]
,[メッセージボディ]
,[FCMトークン]
,[ユーザID]
,[更新日付]
) VALUES (
 :notifyKey
,:title
,:messageBody
,:fcmToken
,:userId
,:updateDateTime
)
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('notifyKey', $notifyKey);
        $stmt->bindStrValue('title', $title);
        $stmt->bindStrValue('messageBody', $messageBody);
        $stmt->bindStrValue('fcmToken', $fcmToken);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindStrValue('updateDateTime', date_create_immutable()->format(DateTimeUtility::DATE_TIME));
        //更新処理
        $stmt->executeSql();
    }
}
