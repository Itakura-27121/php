<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Xxx03test\Dao;

//App\Common
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Item\PagingItem;
use App\Common\Item\AspitItem;

/**
 * 「SQL発行APIの実験用」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 17.7.20  No.17_034 PHP共通処理 新規作成 by 吉村
 */
class SqlapitestDao extends BaseAspitFoodDao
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

    //region selectExistData
    /**
     * selectExistDataのテスト。
     *
     * @return bool
     * @throws AspitException DBエラー発生時。
     */
    public function selectExistData_1(): bool
    {
        //SQL構築
        $sql = 'SELECT * FROM [テスト_SQLServerデータ型]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //存在チェック
        return $stmt->selectExistData();
    }

    /**
     * selectExistDataのテスト。
     *
     * @return bool
     * @throws AspitException DBエラー発生時。
     */
    public function selectExistData_2(): bool
    {
        //SQL構築
        $sql = 'SELECT * FROM [テスト_SQLServerデータ型] WHERE 1 = 0';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //存在チェック
        return $stmt->selectExistData();
    }
    //endregion

    /**
     * selectCaluculateFirstのテスト。
     *
     * @return int
     * @throws AspitException DBエラー発生時。
     */
    public function selectCaluculateFirst(): int
    {
        //SQL構築
        $sql = 'SELECT COUNT(*) FROM [テスト_SQLServerデータ型]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //数値型単一項目取得
        return $stmt->selectCaluculateFirst();
    }

    //region selectFirstData
    /**
     * selectFirstDataのテスト１。
     *
     * @return mixed
     * @throws AspitException DBエラー発生時。
     */
    public function selectFirst_bitValue(): string
    {
        //SQL構築
        $sql = 'SELECT [bitValue] FROM [テスト_SQLServerデータ型]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * selectFirstDataのテスト２。
     *
     * @return mixed
     * @throws AspitException DBエラー発生時。
     */
    public function selectFirst_tinyintValue(): string
    {
        //SQL構築
        $sql = 'SELECT [tinyintValue] FROM [テスト_SQLServerデータ型]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * selectFirstDataのテスト３。
     *
     * @return mixed
     * @throws AspitException DBエラー発生時。
     */
    public function selectFirst_smallintValue(): string
    {
        //SQL構築
        $sql = 'SELECT [smallintValue] FROM [テスト_SQLServerデータ型]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * selectFirstDataのテスト４。
     *
     * @return mixed
     * @throws AspitException DBエラー発生時。
     */
    public function selectFirst_intValue(): string
    {
        //SQL構築
        $sql = 'SELECT [intValue] FROM [テスト_SQLServerデータ型]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * selectFirstDataのテスト５。
     *
     * @return mixed
     * @throws AspitException DBエラー発生時。
     */
    public function selectFirst_numericValue(): string
    {
        //SQL構築
        $sql = 'SELECT [numericValue] FROM [テスト_SQLServerデータ型]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * selectFirstDataのテスト６。
     *
     * @return mixed
     * @throws AspitException DBエラー発生時。
     */
    public function selectFirst_moneyValue(): string
    {
        //SQL構築
        $sql = 'SELECT [moneyValue] FROM [テスト_SQLServerデータ型]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //単一項目取得
        return $stmt->selectFirstData();
    }

    /**
     * selectFirstDataのテスト７。
     *
     * @return mixed
     * @throws AspitException DBエラー発生時。
     */
    public function selectFirst_varcharValue(): string
    {
        //SQL構築
        $sql = 'SELECT [varcharValue] FROM [テスト_SQLServerデータ型]';
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //単一項目取得
        return $stmt->selectFirstData();
    }
    //endregion

    /**
     * selectFirstRowのテスト。
     *
     * @return array
     * @throws AspitException DBエラー発生時。
     */
    public function selectFirstRow(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [id]
,[bitValue]
,[tinyintValue]
,[smallintValue]
,[intValue]
,[numericValue]
,[moneyValue]
,[varcharValue]
 FROM [dbo].[テスト_SQLServerデータ型]
 WHERE [id] = :id
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('id', 'test2');
        //１行取得
        return $stmt->selectFirstRow();
    }

    /**
     * selectFirstColのテスト。
     *
     * @return array
     * @throws AspitException DBエラー発生時。
     */
    public function selectFirstCol(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [id]
 FROM [dbo].[テスト_SQLServerデータ型]
 ORDER BY [id]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //１行取得
        return $stmt->selectFirstCol();
    }

    /**
     * selectFirstRowのテスト。
     *
     * @return array
     * @throws AspitException DBエラー発生時。
     */
    public function selectKeyValueData(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [id]
,[varcharValue]
 FROM [dbo].[テスト_SQLServerデータ型]
 ORDER BY [id] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //key-value取得
        return $stmt->selectKeyValueData();
    }

    /**
     * selectArrayDataのテスト。
     *
     * @return array
     * @throws AspitException DBエラー発生時。
     */
    public function selectArrayData(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [id]
,[bitValue]
,[tinyintValue]
,[smallintValue]
,[intValue]
,[numericValue]
,[moneyValue]
,[varcharValue]
 FROM [dbo].[テスト_SQLServerデータ型]
 ORDER BY [id] DESC
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //１行取得
        return $stmt->selectArrayData();
    }

    /**
     * selectPageDataのテスト。
     *
     * @param PagingItem $pagingData ページネーション用。
     * @return PagingItem
     * @throws AspitException DBエラー発生時。
     */
    public function selectPageData(PagingItem $pagingData): PagingItem
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD] AS numKigyoCode
,[大分類CD] AS numDaibunruiCode
,[大分類名称] AS strDaibunruiName
,[科目CD] AS numKamokuCode
 FROM [M_大分類] WITH(NOLOCK)
 WHERE [企業CD] = :kigyoCode
 ORDER BY
 [大分類CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', 44600000);
        //ページ制御取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * SQLの実行
     *
     * ※SQLの実行時間確認用
     *
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function executeSql()
    {
        //SQL構築（※この中のSQLは必要に応じて書き換える前提）
        $sql = <<<SQL
INSERT INTO [WM_企業食材一覧] ([作成日時] ,[AspitID] ,[承認ｽﾃｰﾀｽ] ,[企業CD] ,[企業食材CD] ,[企業食材名称] ,[企業食材ｶﾅ名称] ,[半製品区分] ,[大分類CD] ,[大分類名称] ,[中分類CD] ,[中分類名称] ,[業者CD] ,[業者名称] ,[食材ID] ,[業者食材CD] ,[業者食材名称] ,[業者食材ｶﾅ名称] ,[規格] ,[規格ｶﾅ名称] ,[取扱開始日] ,[取扱終了日] ,[本部旧売価] ,[店舗旧売価] ,[店舗旧単価適用区分] ,[新単価開始日] ,[本部新売価] ,[店舗新売価] ,[店舗新単価適用区分] ,[単価単位] ,[単価単位名称] ,[発注入数] ,[発注単位] ,[発注単位名称] ,[消費税区分] ,[発注区分] ,[物流区分] ,[諸口区分] ,[相場品区分] ,[配送ﾊﾟﾀｰﾝCD] ,[配送区分] ,[配送部門CD] ,[配送部門名称] ,[調理単位CD] ,[調理単位名称] ,[調理倍率] ,[廃棄率] ,[仕入区分] ,[経費区分] ,[棚番CD] ,[棚番名称] ,[商品区分] ,[自社管理項目] ,[ロス管理対象区分] ,[本部配送ﾊﾟﾀｰﾝCD] ,[本部在庫単位] ,[本部在庫単位名称] ,[本部発注単位] ,[本部発注単位名称] ,[本部入数] ,[振替単価] ,[振替単価適用区分] ,[新振替単価開始日] ,[新振替単価] ,[新振替単価適用区分] ,[半製品原価] ,[新半製品開始日] ,[新半製品原価] ,[業者本部旧売価] ,[業者店舗旧売価] ,[業者店舗旧単価適用区分] ,[業者新単価開始日] ,[業者本部新売価] ,[業者店舗新売価] ,[業者店舗新単価適用区分] ,[業者単価単位] ,[業者発注入数] ,[業者発注単位] ,[業者消費税区分] ,[業者発注区分] ,[業者物流区分] ,[業者相場品区分] ,[本部旧売価2] ,[店舗旧売価2] ,[店舗旧単価適用区分2] ,[本部新売価2] ,[店舗新売価2] ,[店舗新単価適用区分2] ,[発注入数2] ,[発注単位2] ,[発注単位名称2] ,[本部旧売価3] ,[店舗旧売価3] ,[店舗旧単価適用区分3] ,[本部新売価3] ,[店舗新売価3] ,[店舗新単価適用区分3] ,[発注入数3] ,[発注単位3] ,[発注単位名称3] ,[業者本部旧売価2] ,[業者店舗旧売価2] ,[業者店舗旧単価適用区分2] ,[業者本部新売価2] ,[業者店舗新売価2] ,[業者店舗新単価適用区分2] ,[業者発注入数2] ,[業者発注単位2] ,[業者本部旧売価3] ,[業者店舗旧売価3] ,[業者店舗旧単価適用区分3] ,[業者本部新売価3] ,[業者店舗新売価3] ,[業者店舗新単価適用区分3] ,[業者発注入数3] ,[業者発注単位3] ,[小数発注] ,[業者小数発注] ,[追加配送ﾊﾟﾀｰﾝCD1] ,[追加配送ﾊﾟﾀｰﾝCD2] ,[追加配送ﾊﾟﾀｰﾝCD3] ,[追加配送ﾊﾟﾀｰﾝCD4] ,[本部追加配送ﾊﾟﾀｰﾝCD1] ,[本部追加配送ﾊﾟﾀｰﾝCD2] ,[本部追加配送ﾊﾟﾀｰﾝCD3] ,[本部追加配送ﾊﾟﾀｰﾝCD4] ,[使用区分] ,[単価ｱﾝﾏｯﾁ区分] ,[店舗別食材終了日] ,[食材設定FLG] ,[仕入先選択FLG] ,[2価使用区分] ,[3価使用区分] ,[備考] ,[業者備考] ,[配送ﾊﾟﾀｰﾝ名称] ,[追加配送ﾊﾟﾀｰﾝ名称1] ,[追加配送ﾊﾟﾀｰﾝ名称2] ,[追加配送ﾊﾟﾀｰﾝ名称3] ,[追加配送ﾊﾟﾀｰﾝ名称4] ,[本部配送ﾊﾟﾀｰﾝ名称] ,[本部追加配送ﾊﾟﾀｰﾝ名称1] ,[本部追加配送ﾊﾟﾀｰﾝ名称2] ,[本部追加配送ﾊﾟﾀｰﾝ名称3] ,[本部追加配送ﾊﾟﾀｰﾝ名称4] ,[業者単価単位名称] ,[業者発注単位名称] ,[業者発注単位名称2] ,[業者発注単位名称3] ,[備考2] ,[業者備考2] ,[備考3] ,[業者備考3] ,[商品情報管理区分] ,[小分け対象区分] ,[温度帯] ,[不定貫対象区分] ,[伝票明細入力対象区分] ,[消費税率区分] ,[新消費税区分開始日] ,[業者新消費税区分開始日] ,[新消費税区分] ,[業者新消費税区分] ,[食材承認ルートCD] ,[食材承認ルート名] ,[相場品初期単価] ,[調理単位2使用区分] ,[調理単位2CD] ,[調理単位2名称] ,[調理倍率2] ,[廃棄率2] ,[調理単位3使用区分] ,[調理単位3CD] ,[調理単位3名称] ,[調理倍率3] ,[廃棄率3] ,[添付ﾌｧｲﾙID1] ,[添付ﾌｧｲﾙ名称1] ,[添付ﾌｧｲﾙID2] ,[添付ﾌｧｲﾙ名称2] ,[添付ﾌｧｲﾙID3] ,[添付ﾌｧｲﾙ名称3] ,[削除予定日付] ,[行番号] ,[削除チェック] )  SELECT  '2019/02/19 21:17:04' AS 作成日時 ,'TEST' AS AspitID ,ISNULL(WK_食材.承認ｽﾃｰﾀｽ,CASE WHEN(CASE WHEN WK_食材.修正日付 IS NULL THEN WK_食材.登録日付 ELSE WK_食材.修正日付 END) > ISNULL(WK_食材.企業反映日付,'0000/00/00') THEN 1 ELSE 2 END) AS 承認ｽﾃｰﾀｽ ,WK_食材.[企業CD] ,WK_食材.[企業食材CD] ,WK_食材.[企業食材名称] ,WK_食材.[企業食材ｶﾅ名称] ,WK_食材.[半製品区分] ,WK_食材.[大分類CD] ,[M_大分類].[大分類名称] ,WK_食材.[中分類CD] ,[M_中分類].[中分類名称] ,WK_食材.[業者CD] ,[M_企業仕入先].[仕入先略称] AS 業者名称 ,ISNULL(WK_食材.[食材ID], 0) AS 食材ID ,WK_食材.[業者食材CD] ,WK_食材.[業者食材名称] ,WK_食材.[業者食材ｶﾅ名称] ,WK_食材.[規格] ,WK_食材.[規格ｶﾅ名称] ,ISNULL(WK_食材.[取扱開始日],'0000/00/00') AS 取扱開始日 ,ISNULL(WK_食材.[取扱終了日],'9999/99/99') AS 取扱終了日 ,WK_食材.[本部旧売価] ,WK_食材.[店舗旧売価] ,WK_食材.[店舗旧単価適用区分] ,WK_食材.[新単価開始日] ,WK_食材.[本部新売価] ,WK_食材.[店舗新売価] ,WK_食材.[店舗新単価適用区分] ,WK_食材.[単価単位] ,単価単位.[単位名称] AS 単価単位名称 ,WK_食材.[発注入数] ,WK_食材.[発注単位] ,発注単位.[単位名称] AS 発注単位名称 ,WK_食材.[消費税区分] ,WK_食材.[発注区分] ,WK_食材.[物流区分] ,WK_食材.[諸口区分] ,WK_食材.[相場品区分] ,WK_食材.[配送ﾊﾟﾀｰﾝCD] ,WK_食材.[配送区分] ,WK_食材.[配送部門CD] ,配送部門.[店舗名称] AS 配送部門名称 ,WK_食材.[調理単位CD] ,調理単位.[単位名称] AS 調理単位名称 ,WK_食材.[調理倍率] ,WK_食材.[廃棄率] ,WK_食材.[仕入区分] ,WK_食材.[経費区分] ,WK_食材.[棚番CD] ,[M_棚番].[棚番名称] ,WK_食材.[商品区分] ,WK_食材.[自社管理項目] ,WK_食材.[ロス管理対象区分] ,WK_食材.[本部配送ﾊﾟﾀｰﾝCD] ,WK_食材.[本部在庫単位] ,本部在庫単位.[単位名称] AS 本部在庫単位名称 ,WK_食材.[本部発注単位] ,本部発注単位.[単位名称] AS 本部発注単位名称 ,WK_食材.[本部入数] ,WK_食材.[振替単価] ,WK_食材.[振替単価適用区分] ,WK_食材.[新振替単価開始日] ,WK_食材.[新振替単価] ,WK_食材.[新振替単価適用区分] ,WK_食材.[半製品原価] ,WK_食材.[新半製品開始日] ,WK_食材.[新半製品原価] ,WK_食材.[業者本部旧売価] ,WK_食材.[業者店舗旧売価] ,WK_食材.[業者店舗旧単価適用区分] ,WK_食材.[業者新単価開始日] ,WK_食材.[業者本部新売価] ,WK_食材.[業者店舗新売価] ,WK_食材.[業者店舗新単価適用区分] ,WK_食材.[業者単価単位] ,WK_食材.[業者発注入数] ,WK_食材.[業者発注単位] ,WK_食材.[業者消費税区分] ,WK_食材.[業者発注区分] ,WK_食材.[業者物流区分] ,WK_食材.[業者相場品区分] ,WK_食材.[本部旧売価2] ,WK_食材.[店舗旧売価2] ,WK_食材.[店舗旧単価適用区分2] ,WK_食材.[本部新売価2] ,WK_食材.[店舗新売価2] ,WK_食材.[店舗新単価適用区分2] ,WK_食材.[発注入数2] ,WK_食材.[発注単位2] ,発注単位2.[単位名称] AS 発注単位名称2 ,WK_食材.[本部旧売価3] ,WK_食材.[店舗旧売価3] ,WK_食材.[店舗旧単価適用区分3] ,WK_食材.[本部新売価3] ,WK_食材.[店舗新売価3] ,WK_食材.[店舗新単価適用区分3] ,WK_食材.[発注入数3] ,WK_食材.[発注単位3] ,発注単位3.[単位名称] AS 発注単位名称3 ,WK_食材.[業者本部旧売価2] ,WK_食材.[業者店舗旧売価2] ,WK_食材.[業者店舗旧単価適用区分2] ,WK_食材.[業者本部新売価2] ,WK_食材.[業者店舗新売価2] ,WK_食材.[業者店舗新単価適用区分2] ,WK_食材.[業者発注入数2] ,WK_食材.[業者発注単位2] ,WK_食材.[業者本部旧売価3] ,WK_食材.[業者店舗旧売価3] ,WK_食材.[業者店舗旧単価適用区分3] ,WK_食材.[業者本部新売価3] ,WK_食材.[業者店舗新売価3] ,WK_食材.[業者店舗新単価適用区分3] ,WK_食材.[業者発注入数3] ,WK_食材.[業者発注単位3] ,WK_食材.[小数発注] ,WK_食材.[業者小数発注] ,WK_食材.[追加配送ﾊﾟﾀｰﾝCD1] ,WK_食材.[追加配送ﾊﾟﾀｰﾝCD2] ,WK_食材.[追加配送ﾊﾟﾀｰﾝCD3] ,WK_食材.[追加配送ﾊﾟﾀｰﾝCD4] ,WK_食材.[本部追加配送ﾊﾟﾀｰﾝCD1] ,WK_食材.[本部追加配送ﾊﾟﾀｰﾝCD2] ,WK_食材.[本部追加配送ﾊﾟﾀｰﾝCD3] ,WK_食材.[本部追加配送ﾊﾟﾀｰﾝCD4] ,WK_食材.[使用区分] ,WK_食材.[単価ｱﾝﾏｯﾁ区分] ,WK_食材.[店舗別食材終了日] ,CASE WHEN WK_食材.[食材設定FLG] <> 0 THEN 1 ELSE [WK_食材].[食材設定FLG] END AS 食材設定FLG ,WK_食材.[仕入先選択FLG] ,CASE WHEN WK_食材.[本部旧売価2] IS NULL THEN 0 ELSE 1 END AS [2価使用区分] ,CASE WHEN WK_食材.[本部旧売価3] IS NULL THEN 0 ELSE 1 END AS [3価使用区分] ,WK_食材.[備考] ,WK_食材.[業者備考] ,WK_食材.[配送ﾊﾟﾀｰﾝ名称] ,WK_食材.[追加配送ﾊﾟﾀｰﾝ名称1] ,WK_食材.[追加配送ﾊﾟﾀｰﾝ名称2] ,WK_食材.[追加配送ﾊﾟﾀｰﾝ名称3] ,WK_食材.[追加配送ﾊﾟﾀｰﾝ名称4] ,WK_食材.[本部配送ﾊﾟﾀｰﾝ名称] ,WK_食材.[本部追加配送ﾊﾟﾀｰﾝ名称1] ,WK_食材.[本部追加配送ﾊﾟﾀｰﾝ名称2] ,WK_食材.[本部追加配送ﾊﾟﾀｰﾝ名称3] ,WK_食材.[本部追加配送ﾊﾟﾀｰﾝ名称4] ,業者単価単位.[単位名称] AS 業者単価単位名称 ,業者発注単位.[単位名称] AS 業者発注単位名称 ,業者発注単位2.[単位名称] AS 業者発注単位名称2 ,業者発注単位3.[単位名称] AS 業者発注単位名称3 ,WK_食材.[備考2] ,WK_食材.[業者備考2] ,WK_食材.[備考3] ,WK_食材.[業者備考3] ,WK_食材.[商品情報管理区分] ,WK_食材.[小分け対象区分] ,WK_食材.[温度帯] ,WK_食材.[不定貫対象区分] ,WK_食材.[伝票明細入力対象区分] ,WK_食材.[消費税率区分] ,WK_食材.[新消費税区分開始日] ,WK_食材.[業者新消費税区分開始日] ,WK_食材.[新消費税区分] ,WK_食材.[業者新消費税区分] ,WK_食材.[食材承認ルートCD] ,WK_食材.[食材承認ルート名] ,WK_食材.[相場品初期単価] ,WK_食材.[調理単位2使用区分] ,WK_食材.[調理単位2CD] ,調理単位2.[単位名称] AS 調理単位2名称 ,WK_食材.[調理倍率2] ,WK_食材.[廃棄率2] ,WK_食材.[調理単位3使用区分] ,WK_食材.[調理単位3CD] ,調理単位3.[単位名称] AS 調理単位3名称 ,WK_食材.[調理倍率3] ,WK_食材.[廃棄率3] ,WK_食材.[添付ﾌｧｲﾙID1] ,添付ファイル1.[表示ファイル名] AS 添付ﾌｧｲﾙ名称1 ,WK_食材.[添付ﾌｧｲﾙID2] ,添付ファイル2.[表示ファイル名] AS 添付ﾌｧｲﾙ名称2 ,WK_食材.[添付ﾌｧｲﾙID3] ,添付ファイル3.[表示ファイル名] AS 添付ﾌｧｲﾙ名称3 ,WK_食材.[削除予定日付] ,0 AS 行番号 ,0 AS 削除チェック  FROM  (SELECT  TMP_食材.* ,CASE WHEN NOT EXISTS  (SELECT * FROM [M_企業食材] AS 旧食材 WITH(NOLOCK)  WHERE 旧食材.[企業CD] = TMP_食材.[企業CD]  AND 旧食材.[旧食材ID] = TMP_食材.[食材ID]  AND 旧食材.[半製品区分] = 0 )  AND NOT EXISTS  (SELECT * FROM [M_企業食材] AS 新食材 WITH(NOLOCK)  WHERE 新食材.[企業CD] = TMP_食材.[企業CD]  AND 新食材.[新食材ID] = TMP_食材.[食材ID]  AND 新食材.[新食材ID] > 0 )  AND NOT EXISTS  (SELECT * FROM [M_食材地区単価] AS 旧地区食材 WITH(NOLOCK)  WHERE 旧地区食材.[企業CD] = TMP_食材.[企業CD]  AND 旧地区食材.[旧食材ID] = TMP_食材.[食材ID] )  AND NOT EXISTS  (SELECT * FROM [M_食材地区単価] AS 新地区食材 WITH(NOLOCK)  WHERE 新地区食材.[企業CD] = TMP_食材.[企業CD]  AND 新地区食材.[新食材ID] = TMP_食材.[食材ID]  AND 新地区食材.[新食材ID] > 0 )  AND NOT EXISTS  (SELECT * FROM [M_食材店舗単価] AS 旧店舗食材 WITH(NOLOCK)  WHERE 旧店舗食材.[企業CD] = TMP_食材.[企業CD]  AND 旧店舗食材.[旧食材ID] = TMP_食材.[食材ID] )  AND NOT EXISTS  (SELECT * FROM [M_食材店舗単価] AS 新店舗食材 WITH(NOLOCK)  WHERE 新店舗食材.[企業CD] = TMP_食材.[企業CD]  AND 新店舗食材.[新食材ID] = TMP_食材.[食材ID]  AND 新店舗食材.[新食材ID] > 0 )  THEN 0  ELSE 1  END AS 使用区分 ,ISNULL(店舗別終了日.店舗別食材終了日, '9999/99/99') AS  店舗別食材終了日 ,ISNULL(店舗別終了日.食材設定FLG, 0) AS 食材設定FLG ,CASE WHEN EXISTS  (SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)  WHERE [M_店舗仕入先選択].[企業CD] = TMP_食材.[企業CD]    AND [M_店舗仕入先選択].[仕入先CD] = TMP_食材.[業者CD]    AND [M_店舗仕入先選択].[店舗CD] <> 0    AND [M_店舗仕入先選択].[取引終了日] >= '2019/02/19' )  THEN 1  ELSE 0  END AS 仕入先選択FLG  FROM  (SELECT  ISNULL([M_企業食材].[企業CD], [M_業者企業食材].[企業CD]) AS 企業CD ,ISNULL([M_企業食材].[企業食材CD], [M_業者企業食材].[企業食材CD]) AS 企業食材CD ,ISNULL([M_企業食材].[企業食材名称], [M_業者企業食材].[企業食材名称]) AS 企業食材名称 ,ISNULL([M_企業食材].[企業食材ｶﾅ名称], [M_業者企業食材].[企業食材ｶﾅ名称]) AS 企業食材ｶﾅ名称 ,ISNULL([M_企業食材].[半製品区分], 0) AS 半製品区分 ,[M_企業食材].[大分類CD] ,[M_企業食材].[中分類CD] ,ISNULL([M_企業食材].[配送区分], 0) AS 配送区分 ,[M_企業食材].[配送部門CD] ,[M_企業食材].[調理単位CD] ,ISNULL([M_企業食材].[調理倍率], 1) AS 調理倍率 ,ISNULL([M_企業食材].[廃棄率], 0) AS 廃棄率 ,ISNULL([M_企業食材].[仕入区分], 0) AS 仕入区分 ,ISNULL([M_企業食材].[経費区分], 0) AS 経費区分 ,[M_企業食材].[棚番CD] ,[M_企業食材].[本部在庫単位] ,[M_企業食材].[本部発注単位] ,ISNULL([M_企業食材].[本部入数], 0) AS 本部入数 ,ISNULL([M_企業食材].[新振替単価開始日], '9999/99/99') AS 新振替単価開始日 ,ISNULL([M_企業食材].[振替単価], 0) AS 振替単価 ,ISNULL([M_企業食材].[振替単価適用区分], 2) AS 振替単価適用区分 ,ISNULL([M_企業食材].[新振替単価], 0) AS 新振替単価 ,ISNULL([M_企業食材].[新振替単価適用区分], 2) AS 新振替単価適用区分 ,ISNULL([M_企業食材].[半製品原価], 0) AS 半製品原価 ,ISNULL([M_企業食材].[本部配送ﾊﾟﾀｰﾝCD], 0) AS 本部配送ﾊﾟﾀｰﾝCD ,CASE WHEN [M_企業食材].[本部配送ﾊﾟﾀｰﾝCD] = 0 THEN '基本配送' ELSE 本部配送パターン.[配送ﾊﾟﾀｰﾝ名称] END AS 本部配送ﾊﾟﾀｰﾝ名称 ,[M_企業食材].[商品区分] ,[M_企業食材].[自社管理項目] ,[M_企業食材].[ロス管理対象区分] ,ISNULL([M_企業食材].[新半製品開始日], '9999/99/99') AS 新半製品開始日 ,[M_企業食材].[新半製品原価] ,[M_企業食材].[相場品初期単価] ,[M_企業食材].[調理単位2使用区分] ,[M_企業食材].[調理単位2CD] ,[M_企業食材].[調理倍率2] ,[M_企業食材].[廃棄率2] ,[M_企業食材].[調理単位3使用区分] ,[M_企業食材].[調理単位3CD] ,[M_企業食材].[調理倍率3] ,[M_企業食材].[廃棄率3] ,ISNULL([M_企業食材].[削除予定日付], '9999/99/99') AS 削除予定日付 ,[M_業者企業食材].[食材ID] ,[M_業者企業食材].[業者CD] ,[M_業者企業食材].[業者食材CD] ,[M_業者企業食材].[業者食材名称] ,[M_業者企業食材].[業者食材ｶﾅ名称] ,[M_業者企業食材].[規格] ,[M_業者企業食材].[規格ｶﾅ名称] ,[M_業者企業食材].[取扱開始日] ,[M_業者企業食材].[取扱終了日] ,ISNULL([M_業者企業食材].[業者新単価開始日], '9999/99/99') AS 業者新単価開始日 ,[M_業者企業食材].[業者本部旧売価] ,[M_業者企業食材].[業者本部新売価] ,[M_業者企業食材].[業者店舗旧売価] ,[M_業者企業食材].[業者店舗新売価] ,[M_業者企業食材].[業者店舗旧単価適用区分] ,[M_業者企業食材].[業者店舗新単価適用区分] ,ISNULL([M_業者企業食材].[新単価開始日], '9999/99/99') AS 新単価開始日 ,[M_業者企業食材].[本部旧売価] ,[M_業者企業食材].[本部新売価] ,[M_業者企業食材].[店舗旧売価] ,[M_業者企業食材].[店舗新売価] ,[M_業者企業食材].[店舗旧単価適用区分] ,[M_業者企業食材].[店舗新単価適用区分] ,CASE WHEN  ([M_業者企業食材].[業者新単価開始日] <> [M_業者企業食材].[新単価開始日]  OR [M_業者企業食材].[業者本部旧売価] <> [M_業者企業食材].[本部旧売価]  OR [M_業者企業食材].[業者本部新売価] <> [M_業者企業食材].[本部新売価]  OR [M_業者企業食材].[業者店舗旧単価適用区分] <> [M_業者企業食材].[店舗旧単価適用区分]  OR [M_業者企業食材].[業者店舗新単価適用区分] <> [M_業者企業食材].[店舗新単価適用区分]  OR [M_業者企業食材].[業者店舗旧売価] <> [M_業者企業食材].[店舗旧売価]  OR [M_業者企業食材].[業者店舗新売価] <> [M_業者企業食材].[店舗新売価]  )  THEN 1  ELSE 0  END AS 単価ｱﾝﾏｯﾁ区分 ,[M_業者企業食材].[単価単位] ,[M_業者企業食材].[発注入数] ,[M_業者企業食材].[発注単位] ,[M_業者企業食材].[消費税区分] ,[M_業者企業食材].[発注区分] ,[M_業者企業食材].[物流区分] ,[M_業者企業食材].[業者単価単位] ,[M_業者企業食材].[業者発注入数] ,[M_業者企業食材].[業者発注単位] ,[M_業者企業食材].[業者消費税区分] ,[M_業者企業食材].[業者発注区分] ,[M_業者企業食材].[業者物流区分] ,[M_業者企業食材].[諸口区分] ,[M_業者企業食材].[業者相場品区分] ,[M_業者企業食材].[相場品区分] ,[M_業者企業食材].[配送ﾊﾟﾀｰﾝCD] ,CASE WHEN [M_業者企業食材].[配送ﾊﾟﾀｰﾝCD] = 0 THEN '基本配送' ELSE [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝ名称] END AS 配送ﾊﾟﾀｰﾝ名称 ,[M_業者企業食材].[登録日付] ,[M_業者企業食材].[商品情報管理区分] ,[M_業者企業食材].[修正日付] ,[M_業者企業食材].[企業反映日付] ,[M_業者企業食材].[小数発注] ,[M_業者企業食材].[業者小数発注] ,[M_業者企業食材].[備考] ,[M_業者企業食材].[業者備考] ,[M_業者企業食材].[温度帯] ,[M_業者企業食材].[不定貫対象区分] ,[M_業者企業食材].[伝票明細入力対象区分] ,[M_業者企業食材].[消費税率区分] ,ISNULL([M_業者企業食材].[新消費税区分開始日], '9999/99/99') AS 新消費税区分開始日 ,ISNULL([M_業者企業食材].[業者新消費税区分開始日], '9999/99/99') AS 業者新消費税区分開始日 ,[M_業者企業食材].[新消費税区分] ,[M_業者企業食材].[業者新消費税区分] ,[M_業者企業食材].[食材承認ﾙｰﾄCD] AS 食材承認ルートCD ,[M_食材承認ルート].[食材承認ﾙｰﾄ名] AS 食材承認ルート名 ,[M_業者企業食材].[添付ﾌｧｲﾙID1] AS 添付ﾌｧｲﾙID1 ,[M_業者企業食材].[添付ﾌｧｲﾙID2] AS 添付ﾌｧｲﾙID2 ,[M_業者企業食材].[添付ﾌｧｲﾙID3] AS 添付ﾌｧｲﾙID3 ,仕入先追加配送パターン.追加配送ﾊﾟﾀｰﾝCD1 ,仕入先追加配送パターン.追加配送ﾊﾟﾀｰﾝCD2 ,仕入先追加配送パターン.追加配送ﾊﾟﾀｰﾝCD3 ,仕入先追加配送パターン.追加配送ﾊﾟﾀｰﾝCD4 ,仕入先追加配送パターン1.[配送ﾊﾟﾀｰﾝ名称] AS 追加配送ﾊﾟﾀｰﾝ名称1 ,仕入先追加配送パターン2.[配送ﾊﾟﾀｰﾝ名称] AS 追加配送ﾊﾟﾀｰﾝ名称2 ,仕入先追加配送パターン3.[配送ﾊﾟﾀｰﾝ名称] AS 追加配送ﾊﾟﾀｰﾝ名称3 ,仕入先追加配送パターン4.[配送ﾊﾟﾀｰﾝ名称] AS 追加配送ﾊﾟﾀｰﾝ名称4 ,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD1 ,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD2 ,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD3 ,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD4 ,本部追加配送パターン1.[配送ﾊﾟﾀｰﾝ名称] AS 本部追加配送ﾊﾟﾀｰﾝ名称1 ,本部追加配送パターン2.[配送ﾊﾟﾀｰﾝ名称] AS 本部追加配送ﾊﾟﾀｰﾝ名称2 ,本部追加配送パターン3.[配送ﾊﾟﾀｰﾝ名称] AS 本部追加配送ﾊﾟﾀｰﾝ名称3 ,本部追加配送パターン4.[配送ﾊﾟﾀｰﾝ名称] AS 本部追加配送ﾊﾟﾀｰﾝ名称4 ,CASE ISNULL([M_発注ｺﾝﾄﾛｰﾙ].[小分け入力利用区分], 0)  WHEN 1 THEN ISNULL([M_企業食材].[小分け対象ﾌﾗｸﾞ], 0)  WHEN 2 THEN 1  ELSE 0  END AS 小分け対象区分 ,[M_業者企業食材_承認履歴].[ステータス] AS 承認ｽﾃｰﾀｽ ,業者企業食材_２価.[本部旧売価] AS 本部旧売価2 ,業者企業食材_２価.[店舗旧売価] AS 店舗旧売価2 ,業者企業食材_２価.[店舗旧単価適用区分] AS 店舗旧単価適用区分2 ,業者企業食材_２価.[本部新売価] AS 本部新売価2 ,業者企業食材_２価.[店舗新売価] AS 店舗新売価2 ,業者企業食材_２価.[店舗新単価適用区分] AS 店舗新単価適用区分2 ,業者企業食材_２価.[発注入数] AS 発注入数2 ,業者企業食材_２価.[発注単位] AS 発注単位2 ,業者企業食材_２価.[業者本部旧売価] AS 業者本部旧売価2 ,業者企業食材_２価.[業者店舗旧売価] AS 業者店舗旧売価2 ,業者企業食材_２価.[業者店舗旧単価適用区分] AS 業者店舗旧単価適用区分2 ,業者企業食材_２価.[業者本部新売価] AS 業者本部新売価2 ,業者企業食材_２価.[業者店舗新売価] AS 業者店舗新売価2 ,業者企業食材_２価.[業者店舗新単価適用区分] AS 業者店舗新単価適用区分2 ,業者企業食材_２価.[業者発注入数] AS 業者発注入数2 ,業者企業食材_２価.[業者発注単位] AS 業者発注単位2 ,業者企業食材_２価.[備考] AS 備考2 ,業者企業食材_２価.[業者備考] AS 業者備考2 ,業者企業食材_３価.[本部旧売価] AS 本部旧売価3 ,業者企業食材_３価.[店舗旧売価] AS 店舗旧売価3 ,業者企業食材_３価.[店舗旧単価適用区分] AS 店舗旧単価適用区分3 ,業者企業食材_３価.[本部新売価] AS 本部新売価3 ,業者企業食材_３価.[店舗新売価] AS 店舗新売価3 ,業者企業食材_３価.[店舗新単価適用区分] AS 店舗新単価適用区分3 ,業者企業食材_３価.[発注入数] AS 発注入数3 ,業者企業食材_３価.[発注単位] AS 発注単位3 ,業者企業食材_３価.[業者本部旧売価] AS 業者本部旧売価3 ,業者企業食材_３価.[業者店舗旧売価] AS 業者店舗旧売価3 ,業者企業食材_３価.[業者店舗旧単価適用区分] AS 業者店舗旧単価適用区分3 ,業者企業食材_３価.[業者本部新売価] AS 業者本部新売価3 ,業者企業食材_３価.[業者店舗新売価] AS 業者店舗新売価3 ,業者企業食材_３価.[業者店舗新単価適用区分] AS 業者店舗新単価適用区分3 ,業者企業食材_３価.[業者発注入数] AS 業者発注入数3 ,業者企業食材_３価.[業者発注単位] AS 業者発注単位3 ,業者企業食材_３価.[備考] AS 備考3 ,業者企業食材_３価.[業者備考] AS 業者備考3  FROM [M_業者企業食材] WITH(NOLOCK)  LEFT JOIN [M_企業食材] WITH(NOLOCK)    ON [M_企業食材].[企業CD] = [M_業者企業食材].[企業CD]   AND [M_企業食材].[企業食材CD] = [M_業者企業食材].[企業食材CD]  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ] WITH(NOLOCK)   ON [M_仕入先配送ﾊﾟﾀｰﾝ].[企業CD] = [M_業者企業食材].[企業CD]  AND [M_仕入先配送ﾊﾟﾀｰﾝ].[仕入先CD] = [M_業者企業食材].[業者CD]  AND [M_仕入先配送ﾊﾟﾀｰﾝ].[配送ﾊﾟﾀｰﾝCD] = [M_業者企業食材].[配送ﾊﾟﾀｰﾝCD]  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ]   AS 本部配送パターン WITH(NOLOCK)   ON 本部配送パターン.[企業CD] = [M_企業食材].[企業CD]  AND 本部配送パターン.[配送ﾊﾟﾀｰﾝCD] = [M_企業食材].[本部配送ﾊﾟﾀｰﾝCD]  LEFT JOIN [M_食材承認ルート] WITH(NOLOCK)   ON [M_食材承認ルート].[企業CD] = [M_業者企業食材].[企業CD]  AND [M_食材承認ルート].[食材承認ﾙｰﾄCD] = [M_業者企業食材].[食材承認ﾙｰﾄCD]  LEFT JOIN (SELECT  縦横変換.[食材ID] ,縦横変換.[1] AS 追加配送ﾊﾟﾀｰﾝCD1 ,縦横変換.[2] AS 追加配送ﾊﾟﾀｰﾝCD2 ,縦横変換.[3] AS 追加配送ﾊﾟﾀｰﾝCD3 ,縦横変換.[4] AS 追加配送ﾊﾟﾀｰﾝCD4  FROM (SELECT  ROW_NUMBER() OVER (PARTITION BY 追加配送.[食材ID] ORDER BY 追加配送.[配送ﾊﾟﾀｰﾝCD]) AS 順位 ,追加配送.[食材ID] ,追加配送.[配送ﾊﾟﾀｰﾝCD]  FROM [M_仕入先追加配送ﾊﾟﾀｰﾝ] AS 追加配送 WITH(NOLOCK) ) AS 元データ  PIVOT (MIN(元データ.[配送ﾊﾟﾀｰﾝCD]) FOR 元データ.順位 IN ([1], [2], [3], [4])) AS 縦横変換 ) AS 仕入先追加配送パターン   ON 仕入先追加配送パターン.[食材ID] = [M_業者企業食材].[食材ID]  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ]   AS 仕入先追加配送パターン1 WITH(NOLOCK)   ON 仕入先追加配送パターン1.[企業CD] = [M_業者企業食材].[企業CD]  AND 仕入先追加配送パターン1.[仕入先CD] = [M_業者企業食材].[業者CD]  AND 仕入先追加配送パターン1.[配送ﾊﾟﾀｰﾝCD] = 仕入先追加配送パターン.[追加配送ﾊﾟﾀｰﾝCD1]  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ]   AS 仕入先追加配送パターン2 WITH(NOLOCK)   ON 仕入先追加配送パターン2.[企業CD] = [M_業者企業食材].[企業CD]  AND 仕入先追加配送パターン2.[仕入先CD] = [M_業者企業食材].[業者CD]  AND 仕入先追加配送パターン2.[配送ﾊﾟﾀｰﾝCD] = 仕入先追加配送パターン.[追加配送ﾊﾟﾀｰﾝCD2]  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ]   AS 仕入先追加配送パターン3 WITH(NOLOCK)   ON 仕入先追加配送パターン3.[企業CD] = [M_業者企業食材].[企業CD]  AND 仕入先追加配送パターン3.[仕入先CD] = [M_業者企業食材].[業者CD]  AND 仕入先追加配送パターン3.[配送ﾊﾟﾀｰﾝCD] = 仕入先追加配送パターン.[追加配送ﾊﾟﾀｰﾝCD3]  LEFT JOIN [M_仕入先配送ﾊﾟﾀｰﾝ]   AS 仕入先追加配送パターン4 WITH(NOLOCK)   ON 仕入先追加配送パターン4.[企業CD] = [M_業者企業食材].[企業CD]  AND 仕入先追加配送パターン4.[仕入先CD] = [M_業者企業食材].[業者CD]  AND 仕入先追加配送パターン4.[配送ﾊﾟﾀｰﾝCD] = 仕入先追加配送パターン.[追加配送ﾊﾟﾀｰﾝCD4]  LEFT JOIN (SELECT  縦横変換.[企業CD] ,縦横変換.[企業食材CD] ,縦横変換.[1] AS 本部追加配送ﾊﾟﾀｰﾝCD1 ,縦横変換.[2] AS 本部追加配送ﾊﾟﾀｰﾝCD2 ,縦横変換.[3] AS 本部追加配送ﾊﾟﾀｰﾝCD3 ,縦横変換.[4] AS 本部追加配送ﾊﾟﾀｰﾝCD4  FROM (SELECT  ROW_NUMBER() OVER (PARTITION BY 追加配送.[企業CD],[企業食材CD] ORDER BY 追加配送.[配送ﾊﾟﾀｰﾝCD]) AS 順位 ,追加配送.[企業CD] ,追加配送.[企業食材CD] ,追加配送.[配送ﾊﾟﾀｰﾝCD]  FROM [M_配送部門追加配送ﾊﾟﾀｰﾝ] AS 追加配送 WITH(NOLOCK) ) AS 元データ  PIVOT (MIN(元データ.[配送ﾊﾟﾀｰﾝCD]) FOR 元データ.順位 IN ([1], [2], [3], [4])) AS 縦横変換 ) AS 本部追加配送パターン   ON 本部追加配送パターン.[企業CD] = [M_企業食材].[企業CD]  AND 本部追加配送パターン.[企業食材CD] = [M_企業食材].[企業食材CD]  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ]   AS 本部追加配送パターン1 WITH(NOLOCK)   ON 本部追加配送パターン1.[企業CD] = [M_企業食材].[企業CD]  AND 本部追加配送パターン1.[配送ﾊﾟﾀｰﾝCD] = 本部追加配送パターン.[本部追加配送ﾊﾟﾀｰﾝCD1]  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ]   AS 本部追加配送パターン2 WITH(NOLOCK)   ON 本部追加配送パターン2.[企業CD] = [M_企業食材].[企業CD]  AND 本部追加配送パターン2.[配送ﾊﾟﾀｰﾝCD] = 本部追加配送パターン.[本部追加配送ﾊﾟﾀｰﾝCD2]  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ]   AS 本部追加配送パターン3 WITH(NOLOCK)   ON 本部追加配送パターン3.[企業CD] = [M_企業食材].[企業CD]  AND 本部追加配送パターン3.[配送ﾊﾟﾀｰﾝCD] = 本部追加配送パターン.[本部追加配送ﾊﾟﾀｰﾝCD3]  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ]   AS 本部追加配送パターン4 WITH(NOLOCK)   ON 本部追加配送パターン4.[企業CD] = [M_企業食材].[企業CD]  AND 本部追加配送パターン4.[配送ﾊﾟﾀｰﾝCD] = 本部追加配送パターン.[本部追加配送ﾊﾟﾀｰﾝCD4]  LEFT JOIN [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)    ON [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = [M_業者企業食材].[企業CD]  LEFT JOIN [M_業者企業食材_承認履歴]    ON [M_業者企業食材_承認履歴].[食材ID] = [M_業者企業食材].[食材ID]   AND NOT EXISTS        (SELECT * FROM [M_業者企業食材_承認履歴] AS TMP         WHERE TMP.[食材ID] = [M_業者企業食材_承認履歴].[食材ID]           AND TMP.[更新日時] > [M_業者企業食材_承認履歴].[更新日時]       )  LEFT JOIN [M_業者企業食材_単価]   AS 業者企業食材_２価 WITH(NOLOCK)   ON 業者企業食材_２価.[食材ID] = [M_業者企業食材].[食材ID]  AND 業者企業食材_２価.[食材ID枝番] = 2  LEFT JOIN [M_業者企業食材_単価]   AS 業者企業食材_３価 WITH(NOLOCK)   ON 業者企業食材_３価.[食材ID] = [M_業者企業食材].[食材ID]  AND 業者企業食材_３価.[食材ID枝番] = 3  WHERE [M_業者企業食材].[企業CD] = 44600000  AND ISNULL([M_企業食材].[半製品区分], 0) = 0 ) AS TMP_食材  LEFT JOIN (SELECT  [M_業者企業食材].[企業CD] ,[M_業者企業食材].[企業食材CD] ,[M_業者企業食材].[業者CD] ,MAX(CASE WHEN ISNULL([M_店舗別食材終了日設定].[取扱終了日_発注仕入], '9999/99/99') < ISNULL([M_業態別食材終了日設定].[取扱終了日_発注仕入], '9999/99/99')      THEN ISNULL([M_店舗別食材終了日設定].[取扱終了日_発注仕入], '9999/99/99')      ELSE ISNULL([M_業態別食材終了日設定].[取扱終了日_発注仕入], '9999/99/99')      END) AS 店舗別食材終了日 ,MIN(CASE WHEN ISNULL(使用食材選択_業態.[KeyCD], 0) = 0 AND ISNULL(使用食材選択_店舗.[KeyCD], 0) = 0 THEN 0 ELSE 1 END) AS 食材設定FLG  FROM [M_業者企業食材] WITH(NOLOCK)  LEFT JOIN [M_企業修正] WITH(NOLOCK)    ON [M_企業修正].[企業CD] = [M_業者企業食材].[企業CD]  LEFT JOIN [M_店舗] WITH(NOLOCK)    ON [M_店舗].[企業CD] = [M_業者企業食材].[企業CD]  LEFT JOIN [M_店舗詳細] WITH(NOLOCK)    ON [M_店舗詳細].[企業CD] = [M_店舗].[企業CD]   AND [M_店舗詳細].[店舗CD] = [M_店舗].[店舗CD]  LEFT JOIN [M_店舗別食材終了日設定] WITH(NOLOCK)    ON [M_店舗別食材終了日設定].[企業CD] = [M_店舗].[企業CD]   AND [M_店舗別食材終了日設定].[店舗CD] = [M_店舗].[店舗CD]   AND [M_店舗別食材終了日設定].[企業食材CD] = [M_業者企業食材].[企業食材CD]  LEFT JOIN [M_業態別食材終了日設定] WITH(NOLOCK)    ON [M_業態別食材終了日設定].[企業CD] = [M_店舗].[企業CD]   AND [M_業態別食材終了日設定].[業態CD] = [M_店舗].[業態CD]   AND [M_業態別食材終了日設定].[企業食材CD] = [M_業者企業食材].[企業食材CD]  LEFT JOIN [M_使用食材選択]    AS 使用食材選択_業態 WITH(NOLOCK)    ON 使用食材選択_業態.[企業CD] = [M_店舗].[企業CD]   AND 使用食材選択_業態.[KeyCD] = [M_店舗].[業態CD]   AND 使用食材選択_業態.[区分] = 0   AND 使用食材選択_業態.[企業食材CD] = [M_業者企業食材].[企業食材CD]  LEFT JOIN [M_使用食材選択]    AS 使用食材選択_店舗 WITH(NOLOCK)    ON 使用食材選択_店舗.[企業CD] = [M_店舗].[企業CD]   AND 使用食材選択_店舗.[KeyCD] = [M_店舗].[店舗CD]   AND 使用食材選択_店舗.[区分] = 1   AND 使用食材選択_店舗.[企業食材CD] = [M_業者企業食材].[企業食材CD]  WHERE [M_業者企業食材].[企業CD] = 44600000    AND CASE WHEN [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付] <> '9999/99/99'        THEN CONVERT(varchar, DATEADD(MONTH,[M_企業修正].[終了店舗表示期間], [M_店舗詳細].[ASPITﾃﾞｰﾀ終了日付]), 111)        ELSE '9999/99/99'        END >= '2019/02/19'    AND EXISTS        (SELECT * FROM [M_店舗仕入先選択] WITH(NOLOCK)          WHERE [M_店舗仕入先選択].[企業CD] = [M_店舗].[企業CD]            AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]            AND [M_店舗仕入先選択].[仕入先CD] = [M_業者企業食材].[業者CD]        )  GROUP BY  [M_業者企業食材].[企業CD] ,[M_業者企業食材].[企業食材CD] ,[M_業者企業食材].[業者CD] ) AS 店舗別終了日   ON 店舗別終了日.[企業CD] = TMP_食材.[企業CD]  AND 店舗別終了日.[企業食材CD] = TMP_食材.[企業食材CD]  AND 店舗別終了日.[業者CD] = TMP_食材.[業者CD]   UNION ALL  SELECT  [M_企業食材].[企業CD] ,[M_企業食材].[企業食材CD] ,[M_企業食材].[企業食材名称] ,[M_企業食材].[企業食材ｶﾅ名称] ,[M_企業食材].[半製品区分] ,[M_企業食材].[大分類CD] ,[M_企業食材].[中分類CD] ,[M_企業食材].[配送区分] ,[M_企業食材].[配送部門CD] ,[M_企業食材].[調理単位CD] ,[M_企業食材].[調理倍率] ,[M_企業食材].[廃棄率] ,[M_企業食材].[仕入区分] ,[M_企業食材].[経費区分] ,[M_企業食材].[棚番CD] ,[M_企業食材].[本部在庫単位] ,[M_企業食材].[本部発注単位] ,[M_企業食材].[本部入数] ,ISNULL([M_企業食材].[新振替単価開始日], '9999/99/99') AS 新振替単価開始日 ,[M_企業食材].[振替単価] ,[M_企業食材].[振替単価適用区分] ,[M_企業食材].[新振替単価] ,[M_企業食材].[新振替単価適用区分] ,[M_企業食材].[半製品原価] ,[M_企業食材].[本部配送ﾊﾟﾀｰﾝCD] ,CASE WHEN [M_企業食材].[本部配送ﾊﾟﾀｰﾝCD] = 0 THEN '基本配送' ELSE 本部配送パターン.[配送ﾊﾟﾀｰﾝ名称] END AS 本部配送ﾊﾟﾀｰﾝ名称 ,[M_企業食材].[商品区分] ,[M_企業食材].[自社管理項目] ,[M_企業食材].[ロス管理対象区分] ,ISNULL([M_企業食材].[新半製品開始日], '9999/99/99') AS 新半製品開始日 ,[M_企業食材].[新半製品原価] ,[M_企業食材].[相場品初期単価] ,[M_企業食材].[調理単位2使用区分] ,[M_企業食材].[調理単位2CD] ,[M_企業食材].[調理倍率2] ,[M_企業食材].[廃棄率2] ,[M_企業食材].[調理単位3使用区分] ,[M_企業食材].[調理単位3CD] ,[M_企業食材].[調理倍率3] ,[M_企業食材].[廃棄率3] ,ISNULL([M_企業食材].[削除予定日付], '9999/99/99') AS 削除予定日付 ,NULL AS 食材ID ,NULL AS 業者CD ,NULL AS 業者食材CD ,NULL AS 業者食材名称 ,NULL AS 業者食材ｶﾅ名称 ,NULL AS 規格 ,NULL AS 規格ｶﾅ名称 ,[M_企業食材].[半製品取扱開始日] AS 取扱開始日 ,[M_企業食材].[半製品取扱終了日] AS 取扱終了日 ,'9999/99/99' AS 業者新単価開始日 ,NULL AS 業者本部旧売価 ,NULL AS 業者本部新売価 ,NULL AS 業者店舗旧売価 ,NULL AS 業者店舗新売価 ,NULL AS 業者店舗旧単価適用区分 ,NULL AS 業者店舗新単価適用区分 ,'9999/99/99' AS 新単価開始日 ,NULL AS 本部旧売価 ,NULL AS 本部新売価 ,NULL AS 店舗旧売価 ,NULL AS 店舗新売価 ,NULL AS 店舗旧単価適用区分 ,NULL AS 店舗新単価適用区分 ,0 AS 単価ｱﾝﾏｯﾁ区分 ,NULL AS 単価単位 ,NULL AS 発注入数 ,NULL AS 発注単位 ,NULL AS 消費税区分 ,NULL AS 発注区分 ,NULL AS 物流区分 ,NULL AS 業者単価単位 ,NULL AS 業者発注入数 ,NULL AS 業者発注単位 ,NULL AS 業者消費税区分 ,NULL AS 業者発注区分 ,NULL AS 業者物流区分 ,NULL AS 諸口区分 ,NULL AS 業者相場品区分 ,NULL AS 相場品区分 ,NULL AS 配送ﾊﾟﾀｰﾝCD ,NULL AS 配送ﾊﾟﾀｰﾝ名称 ,NULL AS 登録日付 ,NULL AS 商品情報管理区分 ,NULL AS 修正日付 ,NULL AS 企業反映日付 ,NULL AS 小数発注 ,NULL AS 業者小数発注 ,NULL AS 備考 ,NULL AS 業者備考 ,NULL AS 温度帯 ,NULL AS 不定貫対象区分 ,NULL AS 伝票明細入力対象区分 ,NULL AS 消費税率区分 ,NULL AS 新消費税区分開始日 ,NULL AS 業者新消費税区分開始日 ,NULL AS 新消費税区分 ,NULL AS 業者新消費税区分 ,NULL AS 食材承認ルートCD ,NULL AS 食材承認ルート名 ,[M_企業食材].[半製品添付ﾌｧｲﾙID1] AS 添付ﾌｧｲﾙID1 ,[M_企業食材].[半製品添付ﾌｧｲﾙID2] AS 添付ﾌｧｲﾙID2 ,[M_企業食材].[半製品添付ﾌｧｲﾙID3] AS 添付ﾌｧｲﾙID3 ,NULL AS 追加配送ﾊﾟﾀｰﾝCD1 ,NULL AS 追加配送ﾊﾟﾀｰﾝCD2 ,NULL AS 追加配送ﾊﾟﾀｰﾝCD3 ,NULL AS 追加配送ﾊﾟﾀｰﾝCD4 ,NULL AS 追加配送ﾊﾟﾀｰﾝ名称1 ,NULL AS 追加配送ﾊﾟﾀｰﾝ名称2 ,NULL AS 追加配送ﾊﾟﾀｰﾝ名称3 ,NULL AS 追加配送ﾊﾟﾀｰﾝ名称4 ,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD1 ,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD2 ,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD3 ,本部追加配送パターン.本部追加配送ﾊﾟﾀｰﾝCD4 ,本部追加配送パターン1.[配送ﾊﾟﾀｰﾝ名称] AS 本部追加配送ﾊﾟﾀｰﾝ名称1 ,本部追加配送パターン2.[配送ﾊﾟﾀｰﾝ名称] AS 本部追加配送ﾊﾟﾀｰﾝ名称2 ,本部追加配送パターン3.[配送ﾊﾟﾀｰﾝ名称] AS 本部追加配送ﾊﾟﾀｰﾝ名称3 ,本部追加配送パターン4.[配送ﾊﾟﾀｰﾝ名称] AS 本部追加配送ﾊﾟﾀｰﾝ名称4 ,0 AS 小分け対象区分 ,NULL AS 承認ｽﾃｰﾀｽ ,NULL AS 本部旧売価2 ,NULL AS 店舗旧売価2 ,NULL AS 店舗旧単価適用区分2 ,NULL AS 本部新売価2 ,NULL AS 店舗新売価2 ,NULL AS 店舗新単価適用区分2 ,NULL AS 発注入数2 ,NULL AS 発注単位2 ,NULL AS 業者本部旧売価2 ,NULL AS 業者店舗旧売価2 ,NULL AS 業者店舗旧単価適用区分2 ,NULL AS 業者本部新売価2 ,NULL AS 業者店舗新売価2 ,NULL AS 業者店舗新単価適用区分2 ,NULL AS 業者発注入数2 ,NULL AS 業者発注単位2 ,NULL AS 備考2 ,NULL AS 業者備考2 ,NULL AS 本部旧売価3 ,NULL AS 店舗旧売価3 ,NULL AS 店舗旧単価適用区分3 ,NULL AS 本部新売価3 ,NULL AS 店舗新売価3 ,NULL AS 店舗新単価適用区分3 ,NULL AS 発注入数3 ,NULL AS 発注単位3 ,NULL AS 業者本部旧売価3 ,NULL AS 業者店舗旧売価3 ,NULL AS 業者店舗旧単価適用区分3 ,NULL AS 業者本部新売価3 ,NULL AS 業者店舗新売価3 ,NULL AS 業者店舗新単価適用区分3 ,NULL AS 業者発注入数3 ,NULL AS 業者発注単位3 ,NULL AS 備考3 ,NULL AS 業者備考3 ,1 AS 使用区分 ,'9999/99/99' AS 店舗別食材終了日 ,0 AS 食材設定FLG ,1 AS 仕入先選択FLG  FROM [M_企業食材] WITH(NOLOCK)  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ]   AS 本部配送パターン WITH(NOLOCK)   ON 本部配送パターン.[企業CD] = [M_企業食材].[企業CD]  AND 本部配送パターン.[配送ﾊﾟﾀｰﾝCD] = [M_企業食材].[本部配送ﾊﾟﾀｰﾝCD]  LEFT JOIN (SELECT  縦横変換.[企業CD] ,縦横変換.[企業食材CD] ,縦横変換.[1] AS 本部追加配送ﾊﾟﾀｰﾝCD1 ,縦横変換.[2] AS 本部追加配送ﾊﾟﾀｰﾝCD2 ,縦横変換.[3] AS 本部追加配送ﾊﾟﾀｰﾝCD3 ,縦横変換.[4] AS 本部追加配送ﾊﾟﾀｰﾝCD4  FROM (SELECT  ROW_NUMBER() OVER (PARTITION BY 追加配送.[企業CD],[企業食材CD] ORDER BY 追加配送.[配送ﾊﾟﾀｰﾝCD]) AS 順位 ,追加配送.[企業CD] ,追加配送.[企業食材CD] ,追加配送.[配送ﾊﾟﾀｰﾝCD]  FROM [M_配送部門追加配送ﾊﾟﾀｰﾝ] AS 追加配送 WITH(NOLOCK) ) AS 元データ  PIVOT (MIN(元データ.[配送ﾊﾟﾀｰﾝCD]) FOR 元データ.順位 IN ([1], [2], [3], [4])) AS 縦横変換 ) AS 本部追加配送パターン   ON 本部追加配送パターン.[企業CD] = [M_企業食材].[企業CD]  AND 本部追加配送パターン.[企業食材CD] = [M_企業食材].[企業食材CD]  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ]   AS 本部追加配送パターン1 WITH(NOLOCK)   ON 本部追加配送パターン1.[企業CD] = [M_企業食材].[企業CD]  AND 本部追加配送パターン1.[配送ﾊﾟﾀｰﾝCD] = 本部追加配送パターン.[本部追加配送ﾊﾟﾀｰﾝCD1]  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ]   AS 本部追加配送パターン2 WITH(NOLOCK)   ON 本部追加配送パターン2.[企業CD] = [M_企業食材].[企業CD]  AND 本部追加配送パターン2.[配送ﾊﾟﾀｰﾝCD] = 本部追加配送パターン.[本部追加配送ﾊﾟﾀｰﾝCD2]  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ]   AS 本部追加配送パターン3 WITH(NOLOCK)   ON 本部追加配送パターン3.[企業CD] = [M_企業食材].[企業CD]  AND 本部追加配送パターン3.[配送ﾊﾟﾀｰﾝCD] = 本部追加配送パターン.[本部追加配送ﾊﾟﾀｰﾝCD3]  LEFT JOIN [M_配送ﾊﾟﾀｰﾝ]   AS 本部追加配送パターン4 WITH(NOLOCK)   ON 本部追加配送パターン4.[企業CD] = [M_企業食材].[企業CD]  AND 本部追加配送パターン4.[配送ﾊﾟﾀｰﾝCD] = 本部追加配送パターン.[本部追加配送ﾊﾟﾀｰﾝCD4]  WHERE [M_企業食材].[企業CD] = 44600000  AND [M_企業食材].[半製品区分] = 1 ) AS WK_食材  LEFT JOIN [M_企業仕入先] WITH(NOLOCK)    ON [M_企業仕入先].[企業CD] = WK_食材.[企業CD]   AND [M_企業仕入先].[仕入先CD] = WK_食材.[業者CD]  LEFT JOIN [M_大分類] WITH(NOLOCK)    ON [M_大分類].[企業CD] = WK_食材.[企業CD]   AND [M_大分類].[大分類CD] = WK_食材.[大分類CD]  LEFT JOIN [M_中分類] WITH(NOLOCK)    ON [M_中分類].[企業CD] = WK_食材.[企業CD]   AND [M_中分類].[大分類CD] = WK_食材.[大分類CD]   AND [M_中分類].[中分類CD] = WK_食材.[中分類CD]  LEFT JOIN [M_店舗]    AS 配送部門 WITH(NOLOCK)     ON 配送部門.[企業CD] = WK_食材.[企業CD]   AND 配送部門.[店舗CD] = WK_食材.[配送部門CD]   AND 配送部門.[店舗区分] = 2  LEFT JOIN [M_単位]    AS 単価単位 WITH(NOLOCK)     ON 単価単位.[単位CD] = WK_食材.[単価単位]  LEFT JOIN [M_単位]    AS 発注単位 WITH(NOLOCK)     ON 発注単位.[単位CD] = WK_食材.[発注単位]  LEFT JOIN [M_単位]    AS 業者単価単位 WITH(NOLOCK)     ON 業者単価単位.[単位CD] = WK_食材.[業者単価単位]  LEFT JOIN [M_単位]    AS 業者発注単位 WITH(NOLOCK)     ON 業者発注単位.[単位CD] = WK_食材.[業者発注単位]  LEFT JOIN [M_単位]    AS 発注単位2 WITH(NOLOCK)     ON 発注単位2.[単位CD] = WK_食材.[発注単位2]  LEFT JOIN [M_単位]    AS 業者発注単位2 WITH(NOLOCK)     ON 業者発注単位2.[単位CD] = WK_食材.[業者発注単位2]  LEFT JOIN [M_単位]    AS 発注単位3 WITH(NOLOCK)     ON 発注単位3.[単位CD] = WK_食材.[発注単位3]  LEFT JOIN [M_単位]    AS 業者発注単位3 WITH(NOLOCK)     ON 業者発注単位3.[単位CD] = WK_食材.[業者発注単位3]  LEFT JOIN [M_単位]    AS 調理単位 WITH(NOLOCK)     ON 調理単位.[単位CD] = WK_食材.[調理単位CD]  LEFT JOIN [M_単位]    AS 調理単位2 WITH(NOLOCK)     ON 調理単位2.[単位CD] = WK_食材.[調理単位2CD]  LEFT JOIN [M_単位]    AS 調理単位3 WITH(NOLOCK)     ON 調理単位3.[単位CD] = WK_食材.[調理単位3CD]  LEFT JOIN [M_単位]    AS 本部在庫単位 WITH(NOLOCK)     ON 本部在庫単位.[単位CD] = WK_食材.[本部在庫単位]  LEFT JOIN [M_単位]    AS 本部発注単位 WITH(NOLOCK)     ON 本部発注単位.[単位CD] = WK_食材.[本部発注単位]  LEFT JOIN [M_棚番] WITH(NOLOCK)     ON [M_棚番].[企業CD] = WK_食材.[企業CD]   AND [M_棚番].[棚番CD] = WK_食材.[棚番CD]  LEFT JOIN [M_食材添付ﾌｧｲﾙ]   AS 添付ファイル1 WITH(NOLOCK)   ON 添付ファイル1.[添付ファイルID] = WK_食材.[添付ﾌｧｲﾙID1]  LEFT JOIN [M_食材添付ﾌｧｲﾙ]   AS 添付ファイル2 WITH(NOLOCK)   ON 添付ファイル2.[添付ファイルID] = WK_食材.[添付ﾌｧｲﾙID2]  LEFT JOIN [M_食材添付ﾌｧｲﾙ]   AS 添付ファイル3 WITH(NOLOCK)   ON 添付ファイル3.[添付ファイルID] = WK_食材.[添付ﾌｧｲﾙID3]   WHERE CASE WHEN [M_企業仕入先].[企業CD] IS NULL        THEN (CASE WHEN WK_食材.[半製品区分] = 1 THEN 0 ELSE 1 END)        ELSE 0        END = 0 OPTION(RECOMPILE)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //更新系SQLの実行
        $stmt->executeSql();
    }


}
