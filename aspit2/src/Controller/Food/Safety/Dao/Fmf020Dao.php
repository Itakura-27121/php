<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\Safety\MasterKeyCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Safety\Item\Fmf020FdbData;


/**
 * 「商品情報登録」画面のDAOクラス。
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
class Fmf020Dao extends BaseAspitFoodDao
{
    //region 参照元FDBテーブル区分定数
    /** 通常 */
    const FDB_TABLE_TYPE_NORMAL = '0';
    /** ワーク */
    const FDB_TABLE_TYPE_WORK = '1';
    /** 企業 */
    const FDB_TABLE_TYPE_KIGYO = '2';
    /** 承認前 */
    const FDB_TABLE_TYPE_SHONIN = '3';
    //endregion

    /**
     * コンストラクタ。
     *
     * @param AspitItem $info Aspit基盤情報。
     */
    public function __construct(AspitItem $info)
    {
        parent::__construct($info);
    }

    //region index等での利用を想定したメソッド群

    /**
     * メーカーログインチェック処理。
     *
     * @param string $makerCode メーカーコード
     * @return bool メーカーの場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMakerInfo(string $makerCode): bool
    {
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::MAKER:
                return true;
            case UserType::SHIIRE:
                return $this->selectMakerInfo_shiiresaki($makerCode)['関連ﾕｰｻﾞID'] > '';
            default:
                return false;
        }
    }

    /**
     * メーカーコード取得処理。
     *
     * @param string $makerCode メーカーコード
     * @return string メーカーコード
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectDefaultMakerCode(string $makerCode): string
    {
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::MAKER:
                return $this->selectMakerInfo_maker()['ﾒｰｶｰCD'];
            case UserType::SHIIRE:
                return $this->selectMakerInfo_shiiresaki($makerCode)['ﾒｰｶｰCD'];
            default:
                return '';
        }
    }

    /**
     * メーカー情報（メーカー用）の取得処理。
     *
     * @return array メーカー情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectMakerInfo_maker(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾒｰｶｰCD]
 FROM [M_ﾒｰｶｰ] WITH(NOLOCK)
 WHERE [ASPITﾒｰｶｰCD] = :workComCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        //１行の全項目取得用
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //デフォルト値
            return ['ﾒｰｶｰCD' => ''];
        }
    }

    /**
     * メーカー情報（仕入先用）の取得処理。
     *
     * @param string $makerCode メーカーコード
     * @return array メーカー情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectMakerInfo_shiiresaki(string $makerCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [M_ﾒｰｶｰ].[ﾒｰｶｰCD]
,ISNULL([M_ﾕｰｻﾞ関連付け].[関連ﾕｰｻﾞID], '') AS 関連ﾕｰｻﾞID
 FROM [M_ﾕｰｻﾞ関連付け] WITH(NOLOCK)
 INNER JOIN [M_ﾒｰｶｰ] WITH(NOLOCK)
 ON [M_ﾕｰｻﾞ関連付け].[関連企業CD] = [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD]
 WHERE [M_ﾕｰｻﾞ関連付け].[ﾕｰｻﾞID] = :userId
 AND [M_ﾕｰｻﾞ関連付け].[企業CD] = :workComCode
SQL;
        //引継ぎ値：メーカーコードの指定がある場合絞り込む
        if ($makerCode > '') {
            $sql .= ' AND [M_ﾒｰｶｰ].[ﾒｰｶｰCD] = :makerCode ';
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('userId', $this->getAspitSession()->logonUserId());
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        if ($makerCode > '') {
            $stmt->bindStrValue('makerCode', $makerCode);
        }
        //１行の全項目取得用
        try {
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //デフォルト値
            return ['ﾒｰｶｰCD' => '', '関連ﾕｰｻﾞID' => ''];
        }
    }

    /**
     * 商品情報の存在チェック処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistFdbInfo(array $requestData): bool
    {
        //・引継ぎ値のキー項目が指定無し
        if ($requestData['makerCode'] === '' ||
            $requestData['makerPrivateCode'] === '' ||
            $requestData['commonShohinCode'] === '') {
            return false;
        }

        //・参照テーブルの変更
        if ($requestData['kigyoCode']) {
            //企業CDの指定有りの場合、FDB商品情報_企業
            $fdbTableType = self::FDB_TABLE_TYPE_KIGYO;
        } else {
            $fdbTableType = self::FDB_TABLE_TYPE_NORMAL;
        }

        //SQL構築
        $sql = <<<SQL
SELECT *
 FROM [M_FDB商品情報_商品基本他] WITH(NOLOCK)
 WHERE [業者CD] = :fdbComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_商品基本他');
        $sql = str_replace('M_FDB商品情報_商品基本他', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        // プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('fdbComCode', $requestData['fdbComCode']);
        $stmt->bindStrValue('makerCode', $requestData['makerCode']);
        $stmt->bindStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
        $stmt->bindStrValue('commonShohinCode', $requestData['commonShohinCode']);
        // 存在チェック
        return $stmt->selectExistData();
    }
    //endregion

    //region 商品情報の取得処理
    /**
     * FDB情報の取得処理。<br>
     * ・M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理<br>
     * ・M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ<br>
     * ・M_FDBﾏｽﾀ項目名管理<br>
     * ・M_FDB(商品/ITF/内訳/画像)情報<br>
     *
     * @param array  $requestData   画面からのリクエストデータ
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @return Fmf020FdbData FDB関連情報アイテムクラス
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbInfo(array $requestData, string $masterKeyCode): Fmf020FdbData
    {
        $fdbData = new Fmf020FdbData($masterKeyCode);
        //１．M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理の取得
        $fdbData->setCategoryList($this->selectFdbCategoryList($masterKeyCode));
        //２．M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄの取得
        $fdbData->setCodeList($this->selectFdbCodeList($masterKeyCode));
        //３．M_FDBﾏｽﾀ項目名管理の取得
        $fdbData->setColumnList($this->selectFdbColumnList($masterKeyCode));
        //４．FDB情報の取得 TODO:承認前などには2回呼び出す
        $fdbData->setDataList($this->selectFdbDataList(self::FDB_TABLE_TYPE_NORMAL, $requestData, $masterKeyCode));
        return $fdbData;
    }

    /**
     * [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リストの取得処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @return array [[M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbCategoryList(string $masterKeyCode): array
    {
        if ($masterKeyCode === MasterKeyCode::IMAGE) {
            //TODO: Fmf020FdbData->setCategoryList 内で作る return [];
            //画像情報は固定
            $list = Fmf020FdbData::getCategoryInImage();
            return array_map(function ($category, $name) {
                return [
                    'categoryKey' => MasterKeyCode::IMAGE . '_' . $category,
                    'ｶﾃｺﾞﾘｰCD'    => $category,
                    'ｶﾃｺﾞﾘｰ名称'  => $category . '　' . $name,
                ];
            }, array_keys($list), array_values($list));
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 CONCAT([ﾏｽﾀ識別CD], '_', [ｶﾃｺﾞﾘｰCD]) AS categoryKey
,[ﾏｽﾀ識別CD]
,[ｶﾃｺﾞﾘｰCD]
,[ｶﾃｺﾞﾘｰ名称]
 FROM [M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理] WITH(NOLOCK)
 WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
 ORDER BY [ｶﾃｺﾞﾘｰCD]
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('masterKeyCode', $masterKeyCode);

            //複数項目取得
            return $stmt->selectArrayData();
        }
    }

    /**
     * [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]リストの取得処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @return array M_FDBﾏｽﾀ項目名管理]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbCodeList(string $masterKeyCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [項目連番]
,[ｺｰﾄﾞ値]
,[ｺｰﾄﾞ名称]
 FROM [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ] WITH(NOLOCK)
 WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
 ORDER BY [項目連番]
        , CASE WHEN [ｺｰﾄﾞ値] = '*' THEN 1 ELSE 0 END
        , [ｺｰﾄﾞ値]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('masterKeyCode', $masterKeyCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * [M_FDBﾏｽﾀ項目名管理]の取得処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @return array [M_FDBﾏｽﾀ項目名管理]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbColumnList(string $masterKeyCode): array
    {
        // TODO:SELECT項目は増える予定
        //  , ﾁｪｯｸ用桁数
        //  , ﾁｪｯｸ_必須
        //  , ﾁｪｯｸ_数値
        //  , ﾁｪｯｸ_日付
        //  , ﾁｪｯｸ_半角
        //  , ﾁｪｯｸ_全角
        //  , ﾁｪｯｸ_小文字
        //  , ﾁｪｯｸ_指定文字
        //  , ﾁｪｯｸ_改行ｺｰﾄﾞ
        //  , JavaScript関数名

        //TODO: M_FDB商品情報条件設定_非公開項目 で取得しないものがある
        //SQL構築
        $sql = <<<SQL
SELECT
 CONCAT([ﾏｽﾀ識別CD], '_', [ｶﾃｺﾞﾘｰCD], '_' , [項目連番]) AS numberKey
,CONCAT([ﾏｽﾀ識別CD], '_', [ｶﾃｺﾞﾘｰCD]) AS categoryKey
,[ﾏｽﾀ識別CD]
,[ｶﾃｺﾞﾘｰCD]
,[項目連番]
,[項目名]
,[要素]
,[型区分]
,CASE WHEN [M_FDBﾏｽﾀ項目名管理].[必須区分] = 1 OR EXISTS (
    SELECT *
    FROM [M_FDB商品情報条件設定_必須項目] WITH (NOLOCK)
    WHERE [企業区分] = :workUserType
    AND [企業CD] = :workComCode
    AND [ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
    AND [項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
 ) THEN 1 ELSE 0 END AS 必須項目
,[ﾁｪｯｸ用桁数]
,[ﾌﾟﾚｰｽﾎﾙﾀﾞ]
,[注釈]
,[注釈_ﾎﾟｯﾌﾟｱｯﾌﾟ]
,[登録ﾃｰﾌﾞﾙ名]
,[業務用商品_基本]
,[業務用商品_品質]
,[家庭用商品_基本]
,[家庭用商品_品質]
,[酒類_基本]
,[PITS標準項目]
,CASE WHEN [業務用商品_基本] = 0
       AND [業務用商品_品質] = 0
       AND [家庭用商品_基本] = 0
       AND [家庭用商品_品質] = 0
       AND [酒類_基本] = 0
       AND [PITS標準項目] = 0
      THEN 1 ELSE 0 END AS カテゴリーなし
 FROM [M_FDBﾏｽﾀ項目名管理] WITH (NOLOCK)
 WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
 AND [表示区分] = 1
 ORDER BY [ｶﾃｺﾞﾘｰCD]
        , [表示順]
SQL;
        $aspitSession = $this->getAspitSession();
        //店舗ログイン時は本部ログイン扱いにする
        $workUserType = $aspitSession->workUserType();
        if ($workUserType === UserType::TENPO) {
            $workUserType = UserType::HONBU;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $workUserType);
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('masterKeyCode', $masterKeyCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * FDB情報リストの取得処理。
     *
     * @param string $fdbTableType  参照元FDBテーブル区分
     * @param array  $requestData   画面からのリクエストデータ
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @return array FDB情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbDataList(string $fdbTableType, array $requestData, string $masterKeyCode): array
    {
        //主キーの取得
        $makerCode = $requestData['makerCode'];
        $makerPrivateCode = $requestData['makerPrivateCode'];
        $commonShohinCode = $requestData['commonShohinCode'];
        //TODO: 企業店舗時、引継ぎ値で参照（0 or 仕入先CD）？　メーカーなりすましの考慮？
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
            case UserType::SHIIRE:
                $workComCode = $this->getAspitSession()->workComCode();
                break;
            default:
                //メーカーログイン時は、業者CD=0
                $workComCode = '0';
                break;
        }
        //各テーブルを取得
        switch ($masterKeyCode) {
            case MasterKeyCode::SHOHIN:
                return $this->selectFdbShohinDataList($fdbTableType, $workComCode, $makerCode, $makerPrivateCode, $commonShohinCode);
            case MasterKeyCode::ITF:
                return $this->selectFdbItfDataList($fdbTableType, $workComCode, $makerCode, $makerPrivateCode, $commonShohinCode);
            case MasterKeyCode::UCHIWAKE:
                return $this->selectFdbUchiwakeDataList($fdbTableType, $workComCode, $makerCode, $makerPrivateCode, $commonShohinCode);
            case MasterKeyCode::IMAGE:
                return $this->selectFdbImageDataList($fdbTableType, $workComCode, $makerCode, $makerPrivateCode, $commonShohinCode);
            default:
                return [];
        }
    }

    /**
     * FDB商品情報リストの取得処理。
     *
     * @param string $fdbTableType     参照元FDBテーブル区分
     * @param string $workComCode      作業ユーザ企業CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonShohinCode 共通商品コード
     * @return array FDB商品情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbShohinDataList(string $fdbTableType, string $workComCode, string $makerCode, string $makerPrivateCode, string $commonShohinCode): array
    {
        $data = [];
        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_商品基本他] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_商品基本他');
        $sql = str_replace('M_FDB商品情報_商品基本他', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        $data += ['M_FDB商品情報_商品基本他' => $row];

        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_価格他] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_価格他');
        $sql = str_replace('M_FDB商品情報_価格他', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        $data += ['M_FDB商品情報_価格他' => $row];

        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_表示1] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_表示1');
        $sql = str_replace('M_FDB商品情報_表示1', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        $data += ['M_FDB商品情報_表示1' => $row];

        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_表示2] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_表示2');
        $sql = str_replace('M_FDB商品情報_表示2', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        $data += ['M_FDB商品情報_表示2' => $row];

        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_品質詳細] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_品質詳細');
        $sql = str_replace('M_FDB商品情報_品質詳細', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        $data += ['M_FDB商品情報_品質詳細' => $row];

        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_品質詳細2] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_品質詳細2');
        $sql = str_replace('M_FDB商品情報_品質詳細2', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        $data += ['M_FDB商品情報_品質詳細2' => $row];

        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB商品情報_ｱﾚﾙｹﾞﾝ他] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB商品情報_ｱﾚﾙｹﾞﾝ他');
        $sql = str_replace('M_FDB商品情報_ｱﾚﾙｹﾞﾝ他', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            $row = [];
        }
        //※アレルゲンは全角で（[M_FDBﾏｽﾀ項目名管理].[登録ﾃｰﾌﾞﾙ名]と合わせている）
        $data += ['M_FDB商品情報_アレルゲン他' => $row];
        return $data;
    }

    /**
     * [M_FDBITF情報]リストの取得処理。
     *
     * @param string $fdbTableType     参照元FDBテーブル区分
     * @param string $workComCode      作業ユーザ企業CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonShohinCode 共通商品コード
     * @return array [M_FDBITF情報]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbItfDataList(string $fdbTableType, string $workComCode, string $makerCode, string $makerPrivateCode, string $commonShohinCode): array
    {
        $data = [];
        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDBITF情報] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 ORDER BY [ITFコード]
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDBITF情報');
        $sql = str_replace('M_FDBITF情報', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();

            //-- ITFコードをカンマ区切りで取得する --
            //SQL構築
            $sql = <<<SQL
SELECT [ITFコード]
 FROM [M_FDBITF情報] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 ORDER BY [ITFコード]
SQL;
            //参照元テーブルを置換
            $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDBITF情報');
            $sql = str_replace('M_FDBITF情報', $tableName, $sql);
            //企業情報取得の場合、企業CDで抽出
            if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
                $sql = str_replace('業者CD', '企業CD', $sql);
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workComCode', $workComCode);
            $stmt->bindStrValue('makerCode', $makerCode);
            $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
            $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
            //１項目の全行取得
            $row['ITFコード'] = join(',', array_values($stmt->selectFirstCol()));
        } catch (AspitNoRecordException $e) {
            $row = [];
        }

        $data += ['M_FDBITF情報' => $row];
        return $data;
    }

    /**
     * [M_FDB内訳情報]リストの取得処理。
     *
     * @param string $fdbTableType     参照元FDBテーブル区分
     * @param string $workComCode      作業ユーザ企業CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonShohinCode 共通商品コード
     * @return array [M_FDB内訳情報]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbUchiwakeDataList(string $fdbTableType, string $workComCode, string $makerCode, string $makerPrivateCode, string $commonShohinCode): array
    {
        $data = [];
        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB内訳情報] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 ORDER BY [内訳商品のメーカープライベートコード]
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB内訳情報');
        $sql = str_replace('M_FDB内訳情報', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindStrValue('makerCode', $makerCode);
        $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
        $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();

            //-- 内訳商品のメーカープライベートコードをカンマ区切りで取得する --
            //SQL構築
            $sql = <<<SQL
SELECT [内訳商品のメーカープライベートコード]
 FROM [M_FDB内訳情報] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 ORDER BY [内訳商品のメーカープライベートコード]
SQL;
            //参照元テーブルを置換
            $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB内訳情報');
            $sql = str_replace('M_FDB内訳情報', $tableName, $sql);
            //企業情報取得の場合、企業CDで抽出
            if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
                $sql = str_replace('業者CD', '企業CD', $sql);
            }
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workComCode', $workComCode);
            $stmt->bindStrValue('makerCode', $makerCode);
            $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
            $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
            //１項目の全行取得
            $row['内訳商品のメーカープライベートコード'] = join(',', array_values($stmt->selectFirstCol()));
        } catch (AspitNoRecordException $e) {
            $row = [];
        }

        $data += ['M_FDB内訳情報' => $row];
        return $data;
    }

    /**
     * [M_FDB画像情報]リストの取得処理。
     *
     * @param string $fdbTableType     参照元FDBテーブル区分
     * @param string $workComCode      作業ユーザ企業CD
     * @param string $makerCode        メーカーコード
     * @param string $makerPrivateCode メーカープライベートコード
     * @param string $commonShohinCode 共通商品コード
     * @return array [M_FDB画像情報]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbImageDataList(string $fdbTableType, string $workComCode, string $makerCode, string $makerPrivateCode, string $commonShohinCode): array
    {
        $data = [];
        //SQL構築
        $sql = <<<SQL
SELECT * --カラムは増減する可能性があるので全取得
 FROM [M_FDB画像情報] WITH (NOLOCK)
 WHERE [業者CD] = :workComCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 AND [画像区分] = :imageKubun
SQL;
        //参照元テーブルを置換
        $tableName = $this->getReplacedTableName($fdbTableType, 'M_FDB画像情報');
        $sql = str_replace('M_FDB画像情報', $tableName, $sql);
        //企業情報取得の場合、企業CDで抽出
        if ($fdbTableType === self::FDB_TABLE_TYPE_KIGYO) {
            $sql = str_replace('業者CD', '企業CD', $sql);
        }
        $rows = [];
        foreach (Fmf020FdbData::getCategoryInImage() as $category => $name) {
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workComCode', $workComCode);
            $stmt->bindStrValue('makerCode', $makerCode);
            $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
            $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
            $stmt->bindStrValue('imageKubun', $category);
            //１行の全項目取得
            try {
                //テーブル名 -> カテゴリCD -> [M_FDB画像情報] の形式で持たせる。
                $rows += [$category => $stmt->selectFirstRow()];
            } catch (AspitNoRecordException $e) {
                $rows += [$category => []];
            }
        }
        $data += ['M_FDB画像情報' => $rows];
        return $data;
    }

    /**
     * 参照元テーブル名の取得処理。
     *
     * @param string $fdbTableType 参照元FDBテーブル区分
     * @param string $tableName    基準のテーブル名
     * @return string 参照元テーブル名
     */
    private function getReplacedTableName(string $fdbTableType, string $tableName): string
    {
        switch ($fdbTableType) {
            case self::FDB_TABLE_TYPE_WORK:
                return 'W' . $tableName;
            case self::FDB_TABLE_TYPE_KIGYO:
                return $tableName . '_企業';
            case self::FDB_TABLE_TYPE_SHONIN:
                return $tableName . '_承認前';
            default:
                return $tableName;
        }
    }

    //endregion

    //region 入力画面での利用を想定したメソッド
    /**
     * [WM_FDB商品情報_商品基本他]レコードのマージ処理<br>
     *
     * ・一時保存：TMP を元に WM をINSERT<br>
     * ・未更新：WM をUPDATE<br>
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbInfoFromLoadTemp(array $requestData)
    {
        // TODO TMP か WM から select

        //・一時保存 or 未更新 の読込ボタン判定
//        switch ($requestData['tempLoad_loadType']) {
//            case 'temp':
//                return $this->insertWorkFdbFromTMPTable($requestData);
//            case 'work':
//                return $this->updateWorkFdbFromWMTable($requestData);
//            default:
//                throw new AspitDatabaseUnexpectedException('ワークテーブルのマージ処理エラー');
//        }
    }

    //endregion

    //region 一時保存データ読込画面での利用を想定したメソッド
    /**
     * [WM_FDB商品情報_商品基本他]の存在チェック処理。
     *
     * 以下をチェックする。<br>
     * ・WM_FDB商品情報_商品基本他<br>
     * ・TMP_FDB商品情報_商品基本他<br>
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return bool 存在する場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistWorkFdbInfo(array $requestData): bool
    {
        //・[TMP_FDB商品情報_商品基本他]の存在チェック
        $exist = count($this->selectTMPFdbInfo($requestData)) > 0;
        if ($exist) {
            //以降の処理は不要
            return true;
        }

        //・[WM_FDB商品情報_商品基本他]の存在チェック
        return count($this->selectWMFdbInfo($requestData)) > 0;
    }

    /**
     * [TMP_FDB商品情報_商品基本他]リストの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [TMP_FDB商品情報_商品基本他]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTMPFdbInfo(array $requestData): array
    {
        $aspitSession = $this->getAspitSession();

        //SQL構築
        $sql = <<<SQL
SELECT
 [作成日時] AS 保存日時
,[業者CD]
,[企業CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[メーカー正式商品名（カナ）]
,CASE WHEN EXISTS (
     SELECT *
     FROM [TMP_FDBITF情報] WITH(NOLOCK)
     WHERE [作成日時] =[TMP_FDB商品情報_商品基本他].[作成日時]
     AND [業者CD] = [TMP_FDB商品情報_商品基本他].[業者CD]
     AND [企業CD] = [TMP_FDB商品情報_商品基本他].[企業CD]
     AND [メーカーコード] = [TMP_FDB商品情報_商品基本他].[メーカーコード]
     AND [メーカープライベートコード] = [TMP_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND [共通商品コード] = [TMP_FDB商品情報_商品基本他].[共通商品コード]
 ) THEN '有' ELSE '－' END AS ITF
,CASE WHEN EXISTS (
     SELECT *
     FROM [TMP_FDB内訳情報] WITH(NOLOCK)
     WHERE [作成日時] =[TMP_FDB商品情報_商品基本他].[作成日時]
     AND [業者CD] = [TMP_FDB商品情報_商品基本他].[業者CD]
     AND [企業CD] = [TMP_FDB商品情報_商品基本他].[企業CD]
     AND [メーカーコード] = [TMP_FDB商品情報_商品基本他].[メーカーコード]
     AND [メーカープライベートコード] = [TMP_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND [共通商品コード] = [TMP_FDB商品情報_商品基本他].[共通商品コード]
 ) THEN '有' ELSE '－' END AS 内訳
,CASE WHEN EXISTS (
     SELECT *
     FROM [TMP_FDB画像情報] WITH(NOLOCK)
     WHERE [作成日時] =[TMP_FDB商品情報_商品基本他].[作成日時]
     AND [業者CD] = [TMP_FDB商品情報_商品基本他].[業者CD]
     AND [企業CD] = [TMP_FDB商品情報_商品基本他].[企業CD]
     AND [メーカーコード] = [TMP_FDB商品情報_商品基本他].[メーカーコード]
     AND [メーカープライベートコード] = [TMP_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND [共通商品コード] = [TMP_FDB商品情報_商品基本他].[共通商品コード]
 ) THEN '有' ELSE '－' END AS 画像
 FROM [TMP_FDB商品情報_商品基本他] WITH(NOLOCK)
 WHERE [更新ﾓｰﾄﾞﾌﾗｸﾞ] IN (0, 1)
 AND [業者CD] = :gyoshaCode
 AND [企業CD] = :kigyoCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
SQL;
        $parameterInfoList = new ParameterInfoList();
        if ($aspitSession->workUserType() === UserType::HONBU || $aspitSession->workUserType() === UserType::TENPO) {
            $parameterInfoList->addIntValue('gyoshaCode', 0);
            $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());
        } else if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $parameterInfoList->addIntValue('gyoshaCode', $aspitSession->workComCode());
            $parameterInfoList->addIntValue('kigyoCode', 0);
        } else {
            $parameterInfoList->addIntValue('gyoshaCode', 0);
            $parameterInfoList->addIntValue('kigyoCode', 0);
        }

        if ($requestData['isUpdate']) {
            //-- 更新時 --

            //引継ぎ値で絞り込み
            $parameterInfoList->addStrValue('makerCode', $requestData['makerCode']);
            $parameterInfoList->addStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
            $parameterInfoList->addStrValue('commonShohinCode', $requestData['commonShohinCode']);
        } else {
            //-- 新規登録時 --

            if ($requestData['isMaker']) {
                //メーカ―判定時は、メーカーコードで絞り込み
                $search = <<<PARTS
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addStrValue('makerCode', $requestData['makerCode']);
            } else {
                //キー項目で絞り込みなし
                $search = <<<PARTS
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
            }
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得用
        return $stmt->selectArrayData();
    }

    /**
     * [WM_FDB商品情報_商品基本他]リストの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array [TMP_FDB商品情報_商品基本他]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectWMFdbInfo(array $requestData): array
    {
        $aspitSession = $this->getAspitSession();

        //関連ﾕｰｻﾞIDで絞り込む TODO:毎回取得じゃなくてindexで取得して引き回す
        if ($aspitSession->workUserType() === UserType::SHIIRE) {
            $relationUserId = $this->selectMakerInfo_shiiresaki($requestData['makerCode'])['関連ﾕｰｻﾞID'];
        } else {
            $relationUserId = '';
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 [作成日時] AS 保存日時
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[メーカー正式商品名（カナ）]
,CASE WHEN EXISTS (
     SELECT *
     FROM [WM_FDBITF情報] WITH(NOLOCK)
     WHERE [作成日時] =[WM_FDB商品情報_商品基本他].[作成日時]
     AND [AspitID] = [WM_FDB商品情報_商品基本他].[AspitID]
     AND [業者CD] = [WM_FDB商品情報_商品基本他].[業者CD]
     AND [メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND [メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND [共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
 ) THEN '有' ELSE '－' END AS ITF
,CASE WHEN EXISTS (
     SELECT *
     FROM [WM_FDB内訳情報] WITH(NOLOCK)
     WHERE [作成日時] =[WM_FDB商品情報_商品基本他].[作成日時]
     AND [AspitID] = [WM_FDB商品情報_商品基本他].[AspitID]
     AND [業者CD] = [WM_FDB商品情報_商品基本他].[業者CD]
     AND [メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND [メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND [共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
 ) THEN '有' ELSE '－' END AS 内訳
,CASE WHEN EXISTS (
     SELECT *
     FROM [WM_FDB画像情報] WITH(NOLOCK)
     WHERE [作成日時] =[WM_FDB商品情報_商品基本他].[作成日時]
     AND [AspitID] = [WM_FDB商品情報_商品基本他].[AspitID]
     AND [業者CD] = [WM_FDB商品情報_商品基本他].[業者CD]
     AND [メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND [メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND [共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
 ) THEN '有' ELSE '－' END AS 画像
 FROM [WM_FDB商品情報_商品基本他] WITH(NOLOCK)
 WHERE [更新ﾓｰﾄﾞﾌﾗｸﾞ] IN (0, 1)
 AND [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
 AND [ﾕｰｻﾞID] = :userId
 AND DATEADD(
      minute
     ,ISNULL((SELECT [保存期間] FROM [M_ﾃｰﾌﾞﾙ管理] WITH(NOLOCK) WHERE [ﾃｰﾌﾞﾙ名] = 'WM_FDB商品情報_商品基本他'), 60)
     ,[作成日時]
     ) > GETDATE()
 AND NOT EXISTS (
     SELECT *
     FROM [M_FDB商品情報_商品基本他] AS TMP WITH(NOLOCK)
     WHERE TMP.[業者CD] = :workComCode
     AND TMP.[メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND TMP.[メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND TMP.[共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
 )
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('userId', $relationUserId ?: $this->getAspitSession()->logonUserId());

        if ($requestData['isUpdate']) {
            //-- 更新時 --

            //引継ぎ値で絞り込み
            $parameterInfoList->addIntValue('gyoshaCode', $requestData['gyoshaCode']);
            $parameterInfoList->addStrValue('makerCode', $requestData['makerCode']);
            $parameterInfoList->addStrValue('makerPrivateCode', $requestData['makerPrivateCode']);
            $parameterInfoList->addStrValue('commonShohinCode', $requestData['commonShohinCode']);

            //マスタ存在チェックは不要
            $search = <<<PARTS
 AND NOT EXISTS (
     SELECT *
     FROM [M_FDB商品情報_商品基本他] AS TMP WITH(NOLOCK)
     WHERE TMP.[業者CD] = :workComCode
     AND TMP.[メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND TMP.[メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND TMP.[共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
 )
PARTS;
            $sql = str_replace($search, '', $sql);

        } else {
            //-- 新規登録時 --

            if ($requestData['isMaker']) {
                //メーカー判定時は、[M_ﾒｰｶｰ].[ﾒｰｶｰCD]で絞り込み
                $search = <<<PARTS
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addIntValue('gyoshaCode', 0);
                $parameterInfoList->addStrValue('makerCode', $requestData['makerCode']);
            } else {
                //企業・仕入先は、作業ユーザ企業CDで絞り込み
                $search = <<<PARTS
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addIntValue('gyoshaCode', $aspitSession->workComCode());
            }

            //・マスタに存在する商品情報は除外
            if ($requestData['kigyoCode'] > '') {
                //FDB商品情報_企業をチェック
                $tableName = $this->getReplacedTableName(self::FDB_TABLE_TYPE_KIGYO, 'M_FDB商品情報_商品基本他');
                $sql = str_replace('[M_FDB商品情報_商品基本他]', "[$tableName]", $sql);
                $sql = str_replace('TMP.[業者CD]', 'TMP.[企業CD]', $sql);
                $search = <<<PARTS
     AND TMP.[メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND TMP.[メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND TMP.[共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
PARTS;
                $sql = str_replace($search, '', $sql);
            }
            //メーカーログイン：0、それ以外：作業ユーザ企業CD
            $workComCode = $aspitSession->workUserType() === UserType::MAKER ? 0 : $aspitSession->workComCode();
            $parameterInfoList->addIntValue('workComCode', $workComCode);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得用
        return $stmt->selectArrayData();
    }
    //endregion

    //region 公開設定画面での利用を想定したメソッド
    /**
     * 公開設定リストの取得処理。
     *
     * @param array $criteria 検索条件
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPublishList(array $criteria): array
    {
        $kigyoList[] = ['企業CD' => '0', '企業名称' => '全企業'];
        $shiiresakiList[] = ['仕入先CD' => '0', '仕入先名称' => '全業者'];

        //仕入先ログインの場合、M_企業を取得する
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [企業CD]
,[企業名称]
 FROM [M_企業] WITH(NOLOCK)
 WHERE EXISTS (
     SELECT *
     FROM (SELECT 0 AS 企業CD) AS 店舗サブクエリ
     WHERE [店舗サブクエリ].[企業CD] = [M_企業].[企業CD]
 )
 ORDER BY [企業CD]
SQL;
            //店舗サブクエリで置換
            $sql = str_replace('SELECT 0 AS 企業CD',
                $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', []), $sql);

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $this->getAspitSession()->workComCode(), $this->getAspitSession()->workBrcCode());
            //複数項目取得
            $kigyoList += $stmt->selectArrayData();
        }

        //SQL構築
        $sql = <<<SQL
SELECT
 [仕入先CD]
,[仕入先名称]
 FROM [M_仕入先] WITH(NOLOCK)
 WHERE [FDB使用区分] = 1
 ORDER BY [仕入先CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        //複数項目取得
        $shiiresakiList += $stmt->selectArrayData();

        //企業選択、業者選択リストに整形
        $kigyoList = array_map(function ($data) {
            return [
                'code'     => $data['企業CD'],
                'name'     => $data['企業名称'],
                'check'    => '1', //TODO M_FDB公開商品設定から取得
                'disabled' => '0',
                'isShiire' => '0', //固定
            ];
        }, $kigyoList);
        $workComCode = $this->getAspitSession()->workComCode();
        $shiiresakiList = array_map(function ($data) use ($workComCode) {
            return [
                'code'     => $data['仕入先CD'],
                'name'     => $data['仕入先名称'],
                'check'    => '1', //TODO M_FDBﾒｰｶｰ登録商品_INから取得
                'disabled' => ($data['仕入先CD'] === $workComCode) ? '1' : '0',
                'isShiire' => '1', //固定
            ];
        }, $shiiresakiList);

        return [
            ['title' => '企業選択', 'list' => $kigyoList],
            ['title' => '業者選択', 'list' => $shiiresakiList]
        ];
    }

    /**
     * 設定リストの取得処理。
     *
     * TODO: 使用しない場合サンプルメソッドは削除すること
     *
     * @return array 設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSettingList(): array
    {
        //TODO: 以下はログオン毎に1レコードになる値を取得するSQLのサンプルです
        if ($this->getAspitSession()->workUserType() === UserType::SHIIRE) {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_仕入先].[FDB使用区分]
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_仕入先] WITH(NOLOCK)
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_仕入先].[仕入先CD] = :kigyoCode
SQL;
        } else {
            //SQL構築
            $sql = <<<SQL
SELECT
 [Z_プロトタイプ設定].[名称検索可否]
,[Z_プロトタイプ設定].[数量最小値]
,[Z_プロトタイプ設定].[数量最大値]
,[M_企業].[決算日]
,[M_企業].[月度ﾌﾗｸﾞ]
,[M_企業修正].[終了店舗表示期間]
,CASE WHEN EXISTS (SELECT * FROM [M_中分類] WITH(NOLOCK) WHERE [M_中分類].[企業CD] = [M_企業].[企業CD])
 THEN 1
 ELSE 0
 END AS 中分類有無
  FROM [Z_プロトタイプ設定] WITH(NOLOCK)
 CROSS JOIN [M_企業] WITH(NOLOCK)
 INNER JOIN [M_企業修正] WITH(NOLOCK)
    ON [M_企業修正].[企業CD] = [M_企業].[企業CD]
 WHERE [Z_プロトタイプ設定].[ID] = 1
   AND [M_企業].[企業CD] = :kigyoCode
SQL;
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('kigyoCode', $this->getAspitSession()->workComCode());

        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //TODO: あり得ないパターンのAspitNoRecordExceptionはAspitDatabaseUnexpectedExceptionを投げるようにするとよい
            throw new AspitDatabaseUnexpectedException();
        }
    }
    //endregion

    //region loadLayerImageメソッドでの利用を想定したメソッド
    /**
     * ファイル情報取得処理。
     *
     * @param array $requestData リクエストデータ
     * @return array ファイル情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectImageFileInfo(array $requestData): array
    {
        //TODO : 未実装
        //TODO : ShokuzaiFileUploadDao->selectFileInfoSub を参考？
        //デフォルト値返却
        return [
            "fileIdName"  => '',
            "fileIdUrl"   => '',
            "fileIdImage" => 0,
        ];
    }
    //endregion

    //region loadLayerTableメソッドでの利用を想定したメソッド
    /**
     * [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ]リストの取得処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param string $number        項目連番
     * @return array ['ｺｰﾄﾞ値' => 'ｺｰﾄﾞ名称']
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbCodeListByNumber(string $masterKeyCode, string $number): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ｺｰﾄﾞ値]
,[ｺｰﾄﾞ名称]
 FROM [M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ] WITH(NOLOCK)
 WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
   AND [項目連番] = :number
 ORDER BY CASE WHEN [ｺｰﾄﾞ値] = '*' THEN 1 ELSE 0 END
        , [ｺｰﾄﾞ値]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('masterKeyCode', $masterKeyCode);
        $stmt->bindIntValue('number', $number);
        //複数項目取得
        $data = $stmt->selectKeyValueData();
        //先頭に空欄追加
        return count($data) > 0 ? ['' => ''] + $data : [];
    }
    //endregion

    //region loadLayerOutputメソッドでの利用を想定したメソッド
    /**
     * [M_FDBﾌｧｲﾙﾃﾝﾌﾟﾚｰﾄ]リストの取得処理。
     *
     * @return array [M_FDBﾌｧｲﾙﾃﾝﾌﾟﾚｰﾄ]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbFileTemplate(): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾃﾝﾌﾟﾚｰﾄID]
,[ﾃﾝﾌﾟﾚｰﾄ名称]
 FROM [M_FDBﾌｧｲﾙﾃﾝﾌﾟﾚｰﾄ] WITH(NOLOCK)
 WHERE [ﾌｧｲﾙ区分] = 0
 AND ([企業区分] = 0 OR [企業区分] = :workUserType)
 AND ([企業CD] = 0 OR [企業CD] = :workComCode)
 ORDER BY [ﾃﾝﾌﾟﾚｰﾄID]
SQL;
        $workUserType = $this->getAspitSession()->workUserType();
        //仕入先 or メーカー の場合、企業CDの絞り込みは不要
        $replaceWorkComCode = $workUserType === UserType::SHIIRE || $workUserType === UserType::MAKER;
        if ($replaceWorkComCode) {
            $sql = str_replace('OR [企業CD] = :workComCode', '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workUserType', $workUserType);
        if (!$replaceWorkComCode) {
            $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        }
        return $stmt->selectKeyValueData();
    }

    /**
     * [W_処理状況]の処理率取得処理。
     *
     * @return string [W_処理状況].[処理率]
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitDatabaseUnexpectedException セッション切れを除き運用上あり得ない。
     */
    public function selectProgress(string $createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [処理率]
 FROM [W_処理状況] WITH(NOLOCK)
 WHERE [SESSIONID] = :aspitId
 AND [作成日時] = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //単一項目取得用
        try {
            return $stmt->selectFirstData();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
    }

    /**
     * 処理ステータスの取得処理。
     *
     * ・[W_処理状況].[処理率]を元に処理ステータスを導出する。
     *
     * @param string $createDateTime 作成日時
     * @return string [W_処理状況].[処理率]
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectBatchFdbProgress(string $createDateTime): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT [処理率]
 FROM [W_処理状況] WITH(NOLOCK)
 WHERE [SESSIONID] = :aspitId
 AND [作成日時] = :createDateTime
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindStrValue('createDateTime', $createDateTime);
        //単一項目取得用
        try {
            $progress = (int)$stmt->selectFirstData();
            if ($progress < 100) {
                //処理中
                return LStatusCode::STATUS_1;
            } else if ($progress === 100) {
                //正常終了
                return LStatusCode::SUCCESSFUL;
            } else {
                return LStatusCode::NG;
            }
        } catch (AspitNoRecordException $e) {
            return LStatusCode::NG;
        }
    }

    /**
     * [W_処理状況].[処理率]が100未満だった場合に、999(異常終了)に更新する処理。
     *
     * バッチ起動処理で起動エラーが発生した際に、処理中のレコードを異常終了にするために使用する。
     * この処理自体がエラー時用処理の為、この処理内でDBエラーが発生しても例外をthrowしない。
     *
     * @param string $createDateTime 作成日時
     * @return int 更新行数
     */
    public function updateProcessingStatus_ProcessingToFailed(string $createDateTime): int
    {
        try {
            //SQL構築
            $sql = <<<SQL
UPDATE [W_処理状況] SET
 [処理率] = 999
 WHERE [SESSIONID] = :aspitId
 AND [作成日時] = :createDateTime
 AND [処理率] < 100
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindStrValue('createDateTime', $createDateTime);
            //UPDATE実行
            return $stmt->executeSql();
        } catch (AspitDatabaseException $ignore) {
            return 0;
        }
    }
    //endregion
}
