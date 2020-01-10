<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx01sample\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Item\AspitItem;


/**
 * 「リリース対象（SVF・TABLE）登録」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 20.1.9   No.52 社内環境対応 新規作成 by 吉村
 */
class Spl110Dao extends BaseAspitFoodDao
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
     * ファイル情報リストのリスト取得処理。
     *
     * @param string $matterNo 案件番号
     * @return array 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFileInfoListList(string $matterNo): array
    {
        if ($matterNo) {
            //SQL構築(ReadOnlyのリスト分)
            $sql = <<<SQL
SELECT
 [リポジトリ]
,[リポジトリ種類]
,[ファイルパス]
 FROM [管理_リリース案件ファイルマスタ] WITH(NOLOCK)
 WHERE [案件No] = :matterNo
 ORDER BY
 [リポジトリ種類]
,[ファイルパス]
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('matterNo', $matterNo);
            //複数項目取得
            $fileInfoList = $stmt->selectArrayData();
            $fileInfoListList = [
                'asp'          => [],
                'php'          => [],
                'vb_net_batch' => [],
                'vb_net_local' => [],
                'script_sql'   => [],
                'vb6'          => [],
                'java'         => [],
            ];
            $fileInfoListList = array_reduce($fileInfoList, function ($carry, $fileInfo) {
                $carry[$fileInfo['リポジトリ']][] = $fileInfo;
                return $carry;
            }, $fileInfoListList);

            //SQL構築(SVF)
            $sql = <<<SQL
SELECT
 [SVF定義ファイル名]
,[補足説明]
 FROM [管理_リリース案件SVFマスタ] WITH(NOLOCK)
 WHERE [案件No] = :matterNo
 ORDER BY
 [SVF定義ファイル名]
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('matterNo', $matterNo);
            //複数項目取得
            $fileInfoListList['svf'] = $stmt->selectArrayData();

            //SQL構築(SVF)
            $sql = <<<SQL
SELECT
 [テーブル名]
,[変更内容]
 FROM [管理_リリース案件テーブルマスタ] WITH(NOLOCK)
 WHERE [案件No] = :matterNo
 ORDER BY
 [テーブル名]
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('matterNo', $matterNo);
            //複数項目取得
            $fileInfoListList['table'] = $stmt->selectArrayData();

            return $fileInfoListList;

        } else {
            return [
                'svf'          => [],
                'table'        => [],
                'asp'          => [],
                'php'          => [],
                'vb_net_batch' => [],
                'vb_net_local' => [],
                'script_sql'   => [],
                'vb6'          => [],
                'java'         => [],
            ];
        }
    }

    //region [管理_リリース案件SVFマスタ]の更新系メソッド

    /**
     * [管理_リリース案件SVFマスタ]のレコード登録処理。
     *
     * @param string $matterNo 案件No
     * @param string $fileName SVF定義ファイル名
     * @param string $remarks  補足説明
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertSvfRecord(string $matterNo, string $fileName, string $remarks): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [管理_リリース案件SVFマスタ]
([案件No]
,[SVF定義ファイル名]
,[補足説明]
) VALUES
(:matterNo
,:fileName
,:remarks
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('matterNo', $matterNo);
        $stmt->bindStrValue('fileName', $fileName);
        $stmt->bindStrValue('remarks', $remarks);
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * [管理_リリース案件SVFマスタ]のレコード更新処理。
     *
     * @param string $matterNo 案件No
     * @param string $fileName SVF定義ファイル名
     * @param string $remarks  補足説明
     * @return int 更新件数
     * @throws AspitDatabaseException
     */
    public function updateSvfRecord(string $matterNo, string $fileName, string $remarks): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [管理_リリース案件SVFマスタ] SET
 [補足説明] = :remarks
 WHERE [案件No] = :matterNo
 AND [SVF定義ファイル名] = :fileName
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('matterNo', $matterNo);
        $stmt->bindStrValue('fileName', $fileName);
        $stmt->bindStrValue('remarks', $remarks);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [管理_リリース案件SVFマスタ]のレコード削除処理。
     *
     * @param string $matterNo 案件No
     * @param string $fileName SVF定義ファイル名
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteSvfRecord(string $matterNo, string $fileName): int
    {
        //SQL構築
        $sql = 'DELETE FROM [管理_リリース案件SVFマスタ] WHERE [案件No] = :matterNo AND [SVF定義ファイル名] = :fileName';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('matterNo', $matterNo);
        $stmt->bindStrValue('fileName', $fileName);
        //削除処理
        return $stmt->executeSql();
    }
    //endregion

    //region [管理_リリース案件テーブルマスタ]の更新系メソッド
    /**
     * [管理_リリース案件テーブルマスタ]のレコード登録処理。
     *
     * @param string $matterNo  案件No
     * @param string $tableName テーブル名
     * @param string $content   変更内容
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertTableRecord(string $matterNo, string $tableName, string $content): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [管理_リリース案件テーブルマスタ]
([案件No]
,[テーブル名]
,[変更内容]
) VALUES
(:matterNo
,:tableName
,:content
)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('matterNo', $matterNo);
        $stmt->bindStrValue('tableName', $tableName);
        $stmt->bindStrValue('content', $content);
        //登録処理
        return $stmt->executeSql();
    }

    /**
     * [管理_リリース案件テーブルマスタ]のレコード更新処理。
     *
     * @param string $matterNo  案件No
     * @param string $tableName テーブル名
     * @param string $content   変更内容
     * @return int 更新件数
     * @throws AspitDatabaseException
     */
    public function updateTableRecord(string $matterNo, string $tableName, string $content): int
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [管理_リリース案件テーブルマスタ] SET
 [変更内容] = :content
 WHERE [案件No] = :matterNo
 AND [テーブル名] = :tableName
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('matterNo', $matterNo);
        $stmt->bindStrValue('tableName', $tableName);
        $stmt->bindStrValue('content', $content);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [管理_リリース案件テーブルマスタ]のレコード削除処理。
     *
     * @param string $matterNo  案件No
     * @param string $tableName テーブル名
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteTableRecord(string $matterNo, string $tableName): int
    {
        //SQL構築
        $sql = 'DELETE FROM [管理_リリース案件テーブルマスタ] WHERE [案件No] = :matterNo AND [テーブル名] = :tableName';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('matterNo', $matterNo);
        $stmt->bindStrValue('tableName', $tableName);
        //削除処理
        return $stmt->executeSql();
    }
    //endregion
}

