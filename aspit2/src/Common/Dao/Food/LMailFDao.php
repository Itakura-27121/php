<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;

//インポート
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;

/**
 *  [L_ﾒｰﾙF] のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 25.3.5   V2A9-1094 勤怠打刻の反映処理改修の件（s-1357） by 吉村
 */
class LMailFDao extends BaseAspitFoodDao
{
    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    /**
     * [L_ﾒｰﾙF] への登録処理。
     *
     * @param array  $messageList  メッセージのリスト
     * @param string $mailAddress  メールアドレス
     * @param string $programId    プログラムID（省略時は空）
     * @param string $kigyoName    企業名（省略時は空）
     * @param string $eigyoshoName 営業所名（省略時は空）
     * @param string $fileName     ファイル名（省略時は空）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insert(array $messageList, string $mailAddress, string $programId = '', string $kigyoName = '', string $eigyoshoName = '', string $fileName = '')
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_ﾒｰﾙF]
([ProgramID]
,[ﾒｰﾙｱﾄﾞﾚｽ]
,[ﾌｧｲﾙ名]
,[行番号]
,[企業名]
,[営業所名]
,[ﾒｯｾｰｼﾞ]
) VALUES
(:programId
,:mailAddress
,:fileName
,:lineNumber
,:kigyoName
,:eigyoshoName
,:message
)
SQL;
        $lineNumber = 1;
        $count = count($messageList);
        foreach ($messageList as $message) {
            if ($lineNumber === $count) {
                $lineNumber = 99999;
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('programId', $programId);
            $stmt->bindStrValue('mailAddress', $mailAddress);
            $stmt->bindStrValue('fileName', $mailAddress);
            $stmt->bindIntValue('lineNumber', $lineNumber);
            $stmt->bindStrValue('kigyoName', $kigyoName);
            $stmt->bindStrValue('eigyoshoName', $eigyoshoName);
            $stmt->bindStrValue('message', $message);
            //INSERT実行
            $stmt->executeSql();
            $lineNumber++;
        }
    }
}
