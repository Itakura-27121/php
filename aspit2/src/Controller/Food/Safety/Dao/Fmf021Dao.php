<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;


/**
 * 「商品情報変更履歴（商品情報登録）」画面のDAOクラス。
 *
 * TODO: DAOのテンプレートについては、全てSQL記述のサンプルなので、製造完了前に使用しないメソッドを「全て」削除すること
 * TODO: サンプルメソッドをそのままないしは改変して利用する場合、「region」によるグループ分けは再構成すること
 * TODO: 「プロトタイプ」「proto」と言ったサンプルの残骸が残らないようにしてください
 *
 * TODO: ソースコードのルールについて
 * TODO: ・以下のURLを確認しておくこと
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239299 - コーディング規約/PHP
 * TODO:   https://cosmicb-2s.backlog.com/alias/wiki/239310 - コーディング規約/SQL
 *
 * @category DataAccessObject
 * @version  Rev 23.9.19  V2A9-98 食の安心情報サービス　リニューアル（s-1162） 新規作成 by 川村
 */
class Fmf021Dao extends BaseAspitFoodDao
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

    //region indexでの利用を想定したメソッド群

    /**
     * ヘッダ情報の取得処理
     *
     * @param array $requestData リクエストデータ
     * @return array
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitNoRecordException レコード無し時
     */
    public function selectHeaderData(array $requestData): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 CASE [メーカーコード区分]
 WHEN 1 THEN '7桁JANメーカーコード'
 WHEN 2 THEN '9桁JANメーカーコード'
 WHEN 3 THEN 'JANメーカーコードなし'
 WHEN 4 THEN '10桁JANメーカーコード'
 END AS メーカーコード区分名称
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[メーカー名（正式メーカー名）]
,[商品名・長]
,CASE WHEN EXISTS (
SELECT * FROM [M_FDBITF情報] WITH(NOLOCK)
 WHERE [M_FDBITF情報].[業者CD] = [M_FDB商品情報_商品基本他].[業者CD]
 AND [M_FDBITF情報].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
 AND [M_FDBITF情報].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
 AND [M_FDBITF情報].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
) THEN 1 ELSE 0 END AS ITF情報有無
,CASE WHEN EXISTS (
SELECT * FROM [M_FDB内訳情報] WITH(NOLOCK)
 WHERE [M_FDB内訳情報].[業者CD] = [M_FDB商品情報_商品基本他].[業者CD]
 AND [M_FDB内訳情報].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
 AND [M_FDB内訳情報].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
 AND [M_FDB内訳情報].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
) THEN 1 ELSE 0 END AS 内訳情報有無
,CASE WHEN EXISTS (
SELECT * FROM [M_FDB画像情報] WITH(NOLOCK)
 WHERE [M_FDB画像情報].[業者CD] = [M_FDB商品情報_商品基本他].[業者CD]
 AND [M_FDB画像情報].[メーカーコード] = [M_FDB商品情報_商品基本他].[メーカーコード]
 AND [M_FDB画像情報].[メーカープライベートコード] = [M_FDB商品情報_商品基本他].[メーカープライベートコード]
 AND [M_FDB画像情報].[共通商品コード] = [M_FDB商品情報_商品基本他].[共通商品コード]
) THEN 1 ELSE 0 END AS 画像情報有無
 FROM [M_FDB商品情報_商品基本他] WITH(NOLOCK)
 WHERE [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);

        //１行の全項目取得
        return $stmt->selectFirstRow();
    }
    //endregion

    //region loadMeisaiでの利用を想定したメソッド群

    /**
     * [M_FDBﾏｽﾀ項目名管理]のレコードリスト取得処理
     *
     * ただし、以下は除く
     * ・メーカーコード区分
     * ・メーカーコード
     * ・メーカープライベートコード
     * ・共通商品コード
     * ・ITFコード
     * ・内訳商品のメーカープライベートコード
     * ・画像区分
     *
     * @param array $requestData リクエストデータ
     * @return array [M_FDBﾏｽﾀ項目名管理]のレコードリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMasterColumnList(array $requestData): array
    {
        $sql = <<<SQL
SELECT
 [M_FDBﾏｽﾀ項目名管理].[項目連番]
,[M_FDBﾏｽﾀ項目名管理].[表示用項目名]
,[M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
,[M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理].[ｶﾃｺﾞﾘｰ名称]
,[M_FDBﾏｽﾀ項目名管理].[表示順]
,[M_FDBﾏｽﾀ項目名管理].[登録ﾃｰﾌﾞﾙ名]
,[M_FDBﾏｽﾀ項目名管理].[項目名]
,[M_FDBﾏｽﾀ項目名管理].[型区分]
 FROM [M_FDBﾏｽﾀ項目名管理] WITH(NOLOCK)
 LEFT JOIN [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理] WITH(NOLOCK)
 ON [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理].[ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
 AND [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理].[ｶﾃｺﾞﾘｰCD] = [M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
 WHERE [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD] = :masterIdCode
 AND [M_FDBﾏｽﾀ項目名管理].[項目連番] NOT IN (1,2,3,4)
 ORDER BY
 [M_FDBﾏｽﾀ項目名管理].[ｶﾃｺﾞﾘｰCD]
,[M_FDBﾏｽﾀ項目名管理].[表示順]
SQL;
        switch ($requestData['masterIdCode']) {
            case 1:
            case 2:
            case 3:
                $sql = str_replace('NOT IN (1,2,3,4)', 'NOT IN (1,2,3,4,5)', $sql);
                break;
            default:
                //[ﾏｽﾀ識別CD]＝0の時はNOT IN (1,2,3,4)のまま
                break;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('masterIdCode', $requestData['masterIdCode']);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [変更日付],[ﾕｰｻﾞID]のリスト取得処理
     *
     * @param array $requestData      リクエストデータ
     * @param array $masterColumnList [M_FDBﾏｽﾀ項目名管理]のレコードリスト
     * @return array [変更日付],[ﾕｰｻﾞID]のリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHistoryList(array $requestData, array $masterColumnList): array
    {
        //登録テーブル名のリストを取得
        $masterTableNameList = array_unique(array_map(function ($item) {
            return $item['登録ﾃｰﾌﾞﾙ名'];
        }, $masterColumnList));

        $parameterInfoList = new ParameterInfoList();
        $template = /** @lang text */
            <<<'TEMPLATE'
SELECT [変更日付],[ﾕｰｻﾞID] FROM [%1$s] WITH(NOLOCK)
 WHERE [業者CD] = :gyoshaCode_%2$s
 AND [メーカーコード] = :makerCode_%2$s
 AND [メーカープライベートコード] = :makerPrivateCode_%2$s
 AND [共通商品コード] = :commonItemCode_%2$s
TEMPLATE;
        $list = [];
        foreach ($masterTableNameList as $idx => $tableName) {
            $key = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $list[] = sprintf($template, str_replace('M_', 'M_履歴_', $tableName), $key);
            $parameterInfoList->addIntValue("gyoshaCode_$key", $requestData['gyoshaCode']);
            $parameterInfoList->addStrValue("makerCode_$key", $requestData['makerCode']);
            $parameterInfoList->addStrValue("makerPrivateCode_$key", $requestData['makerPrivateCode']);
            $parameterInfoList->addStrValue("commonItemCode_$key", $requestData['commonItemCode']);
        }
        $sql = implode(' UNION ', $list);
        $sql .= ' ORDER BY [変更日付] DESC,[ﾕｰｻﾞID]';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 現在の設定内容のレコード取得処理
     *
     * @param array $requestData      リクエストデータ
     * @param array $masterColumnList [M_FDBﾏｽﾀ項目名管理]のレコードリスト
     * @return array 現在の設定内容のレコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectCurrentData(array $requestData, array $masterColumnList): array
    {
        //登録テーブル名のリストを取得
        $masterTableNameList = array_unique(array_map(function ($item) {
            return $item['登録ﾃｰﾌﾞﾙ名'];
        }, $masterColumnList));
        //最初の登録テーブルをメインテーブルとして扱う
        $mainTable = $masterTableNameList[0];

        //SELECT句用
        $selectList = array_map(function (array $item) {
            return "[{$item['登録ﾃｰﾌﾞﾙ名']}].[{$item['項目名']}] AS [col_{$item['項目連番']}]";
        }, $masterColumnList);
        $selectList[] = "[$mainTable].[更新日付]";
        $selectList[] = "[$mainTable].[ﾕｰｻﾞID]";
        //FROM句用
        $from = '';
        foreach ($masterTableNameList as $tableName) {
            if ($from) {
                $from .= " INNER JOIN [$tableName] WITH(NOLOCK)";
                $from .= " ON [$tableName].[業者CD] = [$mainTable].[業者CD]";
                $from .= " AND [$tableName].[メーカーコード] = [$mainTable].[メーカーコード]";
                $from .= " AND [$tableName].[メーカープライベートコード] = [$mainTable].[メーカープライベートコード]";
                $from .= " AND [$tableName].[共通商品コード] = [$mainTable].[共通商品コード]";
            } else {
                $from = "[$tableName] WITH(NOLOCK)";
            }
        }

        //SQL構築
        $sql = 'SELECT ' . implode(',', $selectList);
        $sql .= ' FROM ' . $from;
        $sql .= " WHERE [$mainTable].[業者CD] = :gyoshaCode";
        $sql .= " AND [$mainTable].[メーカーコード] = :makerCode";
        $sql .= " AND [$mainTable].[メーカープライベートコード] = :makerPrivateCode";
        $sql .= " AND [$mainTable].[共通商品コード] = :commonItemCode";
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region getMeisaiDataでの利用を想定したメソッド群
    /**
     * 履歴データの取得処理
     *
     * @param array $requestData      リクエストデータ
     * @param array $masterColumnList [M_FDBﾏｽﾀ項目名管理]のレコードリスト
     * @return array 『キー：'col_'+[M_FDBﾏｽﾀ項目名管理].[項目連番]、値：履歴データ』の配列
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectHistoryData(array $requestData, array $masterColumnList): array
    {
        //登録テーブル名のリストを取得
        $masterTableNameList = array_unique(array_map(function ($item) {
            return $item['登録ﾃｰﾌﾞﾙ名'];
        }, $masterColumnList));

        $data = [];
        foreach ($masterTableNameList as $tableName) {
            $historyTableName = str_replace('M_', 'M_履歴_', $tableName);
            $selectedColumnList = array_filter($masterColumnList, function (array $item) use ($tableName) {
                return $item['登録ﾃｰﾌﾞﾙ名'] === $tableName;
            });

            //SELECT句用
            $selectList = array_map(function (array $item) {
                return "[{$item['項目名']}] AS [col_{$item['項目連番']}]";
            }, $selectedColumnList);

            //SQL構築
            $sql = 'SELECT ' . implode(',', $selectList);
            $sql .= " FROM [$historyTableName] WITH(NOLOCK)";
            $sql .= " WHERE [業者CD] = :gyoshaCode";
            $sql .= " AND [メーカーコード] = :makerCode";
            $sql .= " AND [メーカープライベートコード] = :makerPrivateCode";
            $sql .= " AND [共通商品コード] = :commonItemCode";
            $sql .= " AND [変更日付] = :historyDate";
            $sql .= " AND [ﾕｰｻﾞID] = :historyUser";
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('gyoshaCode', $requestData['gyoshaCode']);
            $stmt->bindStrValue('makerCode', $requestData['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
            $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
            $stmt->bindStrValue('historyDate', $requestData['historyDate']);
            $stmt->bindStrValue('historyUser', $requestData['historyUser']);
            try {
                //１行の全項目取得
                $data = array_merge($data, $stmt->selectFirstRow());
            } catch (AspitNoRecordException $ignore) {
            }
        }
        return $data;
    }
    //endregion
}
