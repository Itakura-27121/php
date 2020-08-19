<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Common\Dao\Food;


//App\Common
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;

/**
 * [Z_バッチ起動サービス管理]のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.11.22 No.17_034 PHP共通処理 新規作成 by 吉村
 * @version  Rev 18.6.28  insertCommand()で{batchId}を処理IDに置換するように修正・selectStatusAndProcessingRate() を追加 by 吉村
 * @version  Rev 20.8.19  【保守】No.179 勤怠エラーについて [Z_バッチ起動サービス管理] に項目 [サーバー名] を追加 by 松尾
 */
class ZBatchServiceDao extends BaseAspitFoodDao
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
     * [Z_バッチ起動サービス管理]レコード登録処理。
     *
     * コマンドに{batchId}が含まれる場合、処理ID で置換します。
     *
     * @param string $programId ProgramID
     * @param string $command   コマンド
     * @return string 処理ID
     * @throws AspitException DBエラー発生時
     */
    public function insertCommand(string $programId, string $command): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [Z_バッチ起動サービス管理]
([サーバー名]
,[ProgramID]
,[コマンド]
)
VALUES
(:serverName
,:programId
,:command
);
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('serverName', gethostname());
        $stmt->bindStrValue('programId', $programId);
        $stmt->bindStrValue('command', $command);
        //INSERT実行＆処理ID取得
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $batchId = $this->conn->lastInsertId();
            if (strContains($command, '{batchId}')) {
                //SQL構築
                $sql = <<<SQL
UPDATE [Z_バッチ起動サービス管理] SET
 [コマンド] = :command
 WHERE [処理ID] = :batchId
SQL;
                //プリペアドステートメント
                $stmt = $this->prepare($sql);
                $stmt->bindStrValue('batchId', $batchId);
                $stmt->bindStrValue('command', str_replace('{batchId}', $batchId, $command));
                //UPDATE実行
                $stmt->executeSql();
            }
            return $batchId;
        } else {
            throw new AspitUnexpectedException();
        }
    }

    /**
     * ステータスの取得処理。
     *
     * @param string $batchId バッチ処理ID
     * @return string  ステータス
     * @throws AspitException DBエラー発生時。
     */
    public function selectStatus(string $batchId): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ステータス]
 FROM [Z_バッチ起動サービス管理] WITH(NOLOCK)
 WHERE [処理ID] = :batchId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('batchId', $batchId);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * ステータスと処理率の取得処理。
     *
     * @param string $batchId バッチ処理ID
     * @return array ['ステータス' => ステータス, 'バッチ処理進捗率' => バッチ処理進捗率]
     * @throws AspitException DBエラー発生時。
     */
    public function selectStatusAndProcessingRate(string $batchId): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ステータス]
,[バッチ処理進捗率]
 FROM [Z_バッチ起動サービス管理] WITH(NOLOCK)
 WHERE [処理ID] = :batchId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('batchId', $batchId);
        //１行取得
        return $stmt->selectFirstRow();
    }

}
