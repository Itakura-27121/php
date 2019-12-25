<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\Food\EnableFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;


/**
 * 「リリースファイル対象案件管理」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 19.12.24 No.52 社内環境対応 新規作成 by 吉村
 */
class Spl100Dao extends BaseAspitFoodDao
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
     * メインデータレコード取得処理。
     *
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMainDataList(): array
    {
        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
 SELECT
 [管理_Backlogアクティブ課題情報].[IssueKey]
,[管理_Backlogアクティブ課題情報].[KeyId]
,[管理_Backlogアクティブ課題情報].[Summary]
,[管理_Backlogアクティブ課題情報].[IssueTypeName]
,[管理_Backlogアクティブ課題情報].[StatusName]
,[管理_Backlogアクティブ課題情報].[Customステータス]
,ISNULL(CONVERT(varchar, [管理_Backlogアクティブ課題情報].[DueDate], 111), '') AS [DueDate]
,[管理_Backlogアクティブ課題情報].[AssigneeName]
,ISNULL([管理_リリース案件マスタ].[案件No], '') AS [案件No]
,ISNULL([管理_リリース案件マスタ].[案件名], '') AS [案件名]
 FROM [管理_Backlogアクティブ課題情報] WITH(NOLOCK)
 FULL OUTER JOIN [管理_リリース案件マスタ] WITH(NOLOCK)
 ON [管理_リリース案件マスタ].[KeyId] = [管理_Backlogアクティブ課題情報].[KeyId]
 ORDER BY
 CASE WHEN [管理_リリース案件マスタ].[案件No] > '' THEN 0 ELSE 1 END
,[管理_Backlogアクティブ課題情報].[KeyId]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [管理_リリース案件マスタ]のレコード登録処理。
     *
     * @param string $newNo   案件No
     * @param string $newName 案件名
     * @param string $keyId   KeyId
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertRecord(string $newNo, string $newName, string $keyId): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [管理_リリース案件マスタ]
([案件No]
,[案件名]
,[KeyId]
) VALUES
(:newNo
,:newName
,:keyId
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('newNo', $newNo);
        $stmt->bindStrValue('newName', $newName);
        $stmt->bindIntValue('keyId', $keyId);
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * [管理_リリース案件マスタ]のレコード更新処理。
     *
     * @param string $targetNo 対象の案件No
     * @param string $newNo    案件No
     * @param string $newName  案件名
     * @return int 更新件数
     * @throws AspitDatabaseException
     */
    public function updateRecord(string $targetNo, string $newNo, string $newName): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [管理_リリース案件マスタ]
   SET [案件No] = :newNo
      ,[案件名] = :newName
 WHERE [案件No] = :targetNo
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('targetNo', $targetNo);
        $stmt->bindStrValue('newNo', $newNo);
        $stmt->bindStrValue('newName', $newName);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [管理_リリース案件マスタ]のレコード削除処理。
     *
     * @param string $targetNo 対象の案件No
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteRecord(string $targetNo): int
    {
        //SQL構築
        $sql = 'DELETE FROM [管理_リリース案件マスタ] WHERE [案件No] = :targetNo';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('targetNo', $targetNo);
        //削除処理
        return $stmt->executeSql();
    }
}

