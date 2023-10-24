<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\UserType;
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
        if ($requestData['dataType'] === UserType::SHIIRE) {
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
 WHERE [業者CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
SQL;
        } else {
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
SELECT * FROM [M_FDBITF情報_企業] WITH(NOLOCK)
 WHERE [M_FDBITF情報_企業].[企業CD] = [M_FDB商品情報_商品基本他_企業].[企業CD]
 AND [M_FDBITF情報_企業].[メーカーコード] = [M_FDB商品情報_商品基本他_企業].[メーカーコード]
 AND [M_FDBITF情報_企業].[メーカープライベートコード] = [M_FDB商品情報_商品基本他_企業].[メーカープライベートコード]
 AND [M_FDBITF情報_企業].[共通商品コード] = [M_FDB商品情報_商品基本他_企業].[共通商品コード]
) THEN 1 ELSE 0 END AS ITF情報有無
,CASE WHEN EXISTS (
SELECT * FROM [M_FDB内訳情報_企業] WITH(NOLOCK)
 WHERE [M_FDB内訳情報_企業].[企業CD] = [M_FDB商品情報_商品基本他_企業].[企業CD]
 AND [M_FDB内訳情報_企業].[メーカーコード] = [M_FDB商品情報_商品基本他_企業].[メーカーコード]
 AND [M_FDB内訳情報_企業].[メーカープライベートコード] = [M_FDB商品情報_商品基本他_企業].[メーカープライベートコード]
 AND [M_FDB内訳情報_企業].[共通商品コード] = [M_FDB商品情報_商品基本他_企業].[共通商品コード]
) THEN 1 ELSE 0 END AS 内訳情報有無
,CASE WHEN EXISTS (
SELECT * FROM [M_FDB画像情報_企業] WITH(NOLOCK)
 WHERE [M_FDB画像情報_企業].[企業CD] = [M_FDB商品情報_商品基本他_企業].[企業CD]
 AND [M_FDB画像情報_企業].[メーカーコード] = [M_FDB商品情報_商品基本他_企業].[メーカーコード]
 AND [M_FDB画像情報_企業].[メーカープライベートコード] = [M_FDB商品情報_商品基本他_企業].[メーカープライベートコード]
 AND [M_FDB画像情報_企業].[共通商品コード] = [M_FDB商品情報_商品基本他_企業].[共通商品コード]
) THEN 1 ELSE 0 END AS 画像情報有無
 FROM [M_FDB商品情報_商品基本他_企業] WITH(NOLOCK)
 WHERE [企業CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCode', $requestData['comCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);

        //１行の全項目取得
        return $stmt->selectFirstRow();
    }

    /**
     * ITFコードリストの取得処理
     *
     * @param array $requestData リクエストデータ
     * @return array ITFコードリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectItfCodeList(array $requestData): array
    {
        //SQL構築
        if ($requestData['dataType'] === UserType::SHIIRE) {
            $sql = <<<SQL
SELECT [ITFコード] AS CODE,[ITFコード] AS VAL FROM [M_FDBITF情報] WITH(NOLOCK)
 WHERE [業者CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
 ORDER BY [ITFコード]
SQL;
        } else {
            $sql = <<<SQL
SELECT [ITFコード] AS CODE,[ITFコード] AS VAL FROM [M_FDBITF情報_企業] WITH(NOLOCK)
 WHERE [企業CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
 ORDER BY [ITFコード]
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCode', $requestData['comCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);

        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * 内訳商品のメーカープライベートコードリストの取得処理
     *
     * @param array $requestData リクエストデータ
     * @return array 内訳商品のメーカープライベートコードリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectUchiwakeCodeList(array $requestData): array
    {
        //SQL構築
        if ($requestData['dataType'] === UserType::SHIIRE) {
            $sql = <<<SQL
SELECT [内訳商品のメーカープライベートコード] AS CODE,[内訳商品のメーカープライベートコード] AS VAL FROM [M_FDB内訳情報] WITH(NOLOCK)
 WHERE [業者CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
 ORDER BY [内訳商品のメーカープライベートコード]
SQL;
        } else {
            $sql = <<<SQL
SELECT [内訳商品のメーカープライベートコード] AS CODE,[内訳商品のメーカープライベートコード] AS VAL FROM [M_FDB内訳情報_企業] WITH(NOLOCK)
 WHERE [企業CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
 ORDER BY [内訳商品のメーカープライベートコード]
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCode', $requestData['comCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);

        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * 画像区分リストの取得処理
     *
     * @param array $requestData リクエストデータ
     * @return array 画像区分リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectImageKubunList(array $requestData): array
    {
        //SQL構築
        if ($requestData['dataType'] === UserType::SHIIRE) {
            $sql = <<<SQL
SELECT [画像区分] AS CODE,[画像区分] AS VAL FROM [M_FDB画像情報] WITH(NOLOCK)
 WHERE [業者CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
 ORDER BY [画像区分]
SQL;
        } else {
            $sql = <<<SQL
SELECT [画像区分] AS CODE,[画像区分] AS VAL FROM [M_FDB画像情報_企業] WITH(NOLOCK)
 WHERE [企業CD] = :comCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonItemCode
 ORDER BY [画像区分]
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCode', $requestData['comCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);

        //key-value取得
        return $stmt->selectKeyValueData();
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
        $historyTableNameList = array_unique(array_map(function ($item) use ($requestData) {
            if ($requestData['dataType'] === UserType::SHIIRE) {
                return str_replace('M_', 'M_履歴_', $item['登録ﾃｰﾌﾞﾙ名']);
            } else {
                return str_replace('M_', 'M_履歴_', $item['登録ﾃｰﾌﾞﾙ名']) . '_企業';
            }
        }, $masterColumnList));

        $parameterInfoList = new ParameterInfoList();
        $template = /** @lang text */
            <<<'TEMPLATE'
SELECT [変更日付],[ﾕｰｻﾞID] FROM [%1$s] WITH(NOLOCK)
 WHERE [業者CD] = :comCode_%2$s
 AND [メーカーコード] = :makerCode_%2$s
 AND [メーカープライベートコード] = :makerPrivateCode_%2$s
 AND [共通商品コード] = :commonItemCode_%2$s
TEMPLATE;
        if ($requestData['dataType'] === UserType::HONBU) {
            $template = str_replace('[業者CD]', '[企業CD]', $template);
        }
        switch ($requestData['masterIdCode']) {
            case 1: //ITF情報
                $template .= ' AND [ITFコード] = :itfCode_%2$s';
                break;
            case 2: //内訳情報
                $template .= ' AND [内訳商品のメーカープライベートコード] = :uchiwakeCode_%2$s';
                break;
            case 3: //画像情報
                $template .= ' AND [画像区分] = :imageKubun_%2$s';
                break;
            default:
                //[ﾏｽﾀ識別CD]＝0の時は無し
                break;
        }
        $list = [];
        foreach ($historyTableNameList as $idx => $historyTableName) {
            $key = str_pad((string)$idx, 3, '0', STR_PAD_LEFT);
            $list[] = sprintf($template, $historyTableName, $key);
            $parameterInfoList->addIntValue("comCode_$key", $requestData['comCode']);
            $parameterInfoList->addStrValue("makerCode_$key", $requestData['makerCode']);
            $parameterInfoList->addStrValue("makerPrivateCode_$key", $requestData['makerPrivateCode']);
            $parameterInfoList->addStrValue("commonItemCode_$key", $requestData['commonItemCode']);
            switch ($requestData['masterIdCode']) {
                case 1: //ITF情報
                    $parameterInfoList->addStrValue("itfCode_$key", $requestData['itfCode']);
                    break;
                case 2: //内訳情報
                    $parameterInfoList->addStrValue("uchiwakeCode_$key", $requestData['uchiwakeCode']);
                    break;
                case 3: //画像情報
                    $parameterInfoList->addStrValue("imageKubun_$key", $requestData['imageKubun']);
                    break;
                default:
                    //[ﾏｽﾀ識別CD]＝0の時は無し
                    break;
            }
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
        $masterTableNameList = array_unique(array_map(function ($item) use ($requestData) {
            if ($requestData['dataType'] === UserType::SHIIRE) {
                return $item['登録ﾃｰﾌﾞﾙ名'];
            } else {
                return $item['登録ﾃｰﾌﾞﾙ名'] . '_企業';
            }
        }, $masterColumnList));
        //最初の登録テーブルをメインテーブルとして扱う
        $mainTable = $masterTableNameList[0];

        //SELECT句用
        $selectList = array_map(function (array $item) use ($requestData) {
            if ($requestData['dataType'] === UserType::SHIIRE) {
                return "[{$item['登録ﾃｰﾌﾞﾙ名']}].[{$item['項目名']}] AS [col_{$item['項目連番']}]";
            } else {
                return "[{$item['登録ﾃｰﾌﾞﾙ名']}_企業].[{$item['項目名']}] AS [col_{$item['項目連番']}]";
            }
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
                switch ($requestData['masterIdCode']) {
                    case 1: //ITF情報
                        $from .= " AND [$tableName].[ITFコード] = [$mainTable].[ITFコード]";
                        break;
                    case 2: //内訳情報
                        $from .= " AND [$tableName].[内訳商品のメーカープライベートコード] = [$mainTable].[内訳商品のメーカープライベートコード]";
                        break;
                    case 3: //画像情報
                        $from .= " AND [$tableName].[画像区分] = [$mainTable].[画像区分]";
                        break;
                    default:
                        //[ﾏｽﾀ識別CD]＝0の時は無し
                        break;
                }
            } else {
                $from = "[$tableName] WITH(NOLOCK)";
            }
        }


        //SQL構築
        $sql = 'SELECT ' . implode(',', $selectList);
        $sql .= ' FROM ' . $from;
        $sql .= " WHERE [$mainTable].[業者CD] = :comCode";
        $sql .= " AND [$mainTable].[メーカーコード] = :makerCode";
        $sql .= " AND [$mainTable].[メーカープライベートコード] = :makerPrivateCode";
        $sql .= " AND [$mainTable].[共通商品コード] = :commonItemCode";
        switch ($requestData['masterIdCode']) {
            case 1: //ITF情報
                $sql .= " AND [$mainTable].[ITFコード] = :itfCode";
                break;
            case 2: //内訳情報
                $sql .= " AND [$mainTable].[内訳商品のメーカープライベートコード] = :uchiwakeCode";
                break;
            case 3: //画像情報
                $sql .= " AND [$mainTable].[画像区分] = :imageKubun";
                break;
        }
        if ($requestData['dataType'] === UserType::HONBU) {
            $sql = str_replace('[業者CD]', '[企業CD]', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comCode', $requestData['comCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
        switch ($requestData['masterIdCode']) {
            case 1: //ITF情報
                $stmt->bindStrValue('itfCode', $requestData['itfCode']);
                break;
            case 2: //内訳情報
                $stmt->bindStrValue('uchiwakeCode', $requestData['uchiwakeCode']);
                break;
            case 3: //画像情報
                $stmt->bindStrValue('imageKubun', $requestData['imageKubun']);
                break;
        }
        try {
            //１行の全項目取得
            return array_map(function ($value) {
                return Fmf021Dao::zeroFormat($value);
            }, $stmt->selectFirstRow());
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
        $masterTableNameList = array_unique(array_map(function ($item) use ($requestData) {
            if ($requestData['dataType'] === UserType::SHIIRE) {
                return $item['登録ﾃｰﾌﾞﾙ名'];
            } else {
                return $item['登録ﾃｰﾌﾞﾙ名'] . '_企業';
            }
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
            $sql .= " WHERE [業者CD] = :comCode";
            $sql .= " AND [メーカーコード] = :makerCode";
            $sql .= " AND [メーカープライベートコード] = :makerPrivateCode";
            $sql .= " AND [共通商品コード] = :commonItemCode";
            switch ($requestData['masterIdCode']) {
                case 1: //ITF情報
                    $sql .= " AND [ITFコード] = :itfCode";
                    break;
                case 2: //内訳情報
                    $sql .= " AND [内訳商品のメーカープライベートコード] = :uchiwakeCode";
                    break;
                case 3: //画像情報
                    $sql .= " AND [画像区分] = :imageKubun";
                    break;
            }
            $sql .= " AND [変更日付] = :historyDate";
            $sql .= " AND [ﾕｰｻﾞID] = :historyUser";
            if ($requestData['dataType'] === UserType::HONBU) {
                $sql = str_replace('[業者CD]', '[企業CD]', $sql);
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('comCode', $requestData['comCode']);
            $stmt->bindStrValue('makerCode', $requestData['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
            $stmt->bindStrValue('commonItemCode', $requestData['commonItemCode']);
            switch ($requestData['masterIdCode']) {
                case 1: //ITF情報
                    $stmt->bindStrValue('itfCode', $requestData['itfCode']);
                    break;
                case 2: //内訳情報
                    $stmt->bindStrValue('uchiwakeCode', $requestData['uchiwakeCode']);
                    break;
                case 3: //画像情報
                    $stmt->bindStrValue('imageKubun', $requestData['imageKubun']);
                    break;
            }
            $stmt->bindStrValue('historyDate', $requestData['historyDate']);
            $stmt->bindStrValue('historyUser', $requestData['historyUser']);
            try {
                //１行の全項目取得
                $row = array_map(function ($value) {
                    return Fmf021Dao::zeroFormat($value);
                }, $stmt->selectFirstRow());
                $data = array_merge($data, $row);
            } catch (AspitNoRecordException $ignore) {
            }
        }
        return $data;
    }

    //endregion

    /**
     * 小数の0から整数部分が消える事に対応したフォーマット。
     *
     * @param string|null $value 入力値
     * @return string|null フォーマット後
     */
    static function zeroFormat(?string $value): ?string
    {
        if ($value === '.0000') {
            return '0.0000';
        }
        if ($value === '.000') {
            return '0.000';
        }
        if ($value === '.00') {
            return '0.00';
        }
        if ($value === '.0') {
            return '0.0';
        }
        return $value;
    }
}
