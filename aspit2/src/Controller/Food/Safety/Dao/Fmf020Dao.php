<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Safety\Dao;

//インポート
use App\Common\Dao\AspitStatement;
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\LStatusCode;
use App\Common\Enum\Food\Safety\MasterKeyCode;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;
use App\Controller\Food\Safety\Item\Fmf020Define;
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
    /** 通常（M_） */
    const FDB_TABLE_TYPE_MAIN = '1';
    /** 企業（_企業） */
    const FDB_TABLE_TYPE_KIGYO = '2';
    /** ワーク（WM_） */
    const FDB_TABLE_TYPE_WORK = '3';
    /** 一時保存（TMP_） */
    const FDB_TABLE_TYPE_TEMP = '4';
    /** 承認前（_承認前） */
    const FDB_TABLE_TYPE_SHONIN = '5';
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
     * メーカーログイン判定処理。
     *
     * @param string $makerCode メーカーコード
     * @return bool メーカーの場合true
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectExistMakerInfo(string $makerCode): bool
    {
        return $this->notEmpty($this->selectMakerInfo($makerCode));
    }

    /**
     * メーカー情報取得処理。
     *
     * @param string $makerCode メーカーコード
     * @return array メーカー情報
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectMakerInfo(string $makerCode): array
    {
        switch ($this->getAspitSession()->workUserType()) {
            case UserType::MAKER:
                return $this->selectMakerInfo_maker();
            case UserType::SHIIRE:
                return $this->selectMakerInfo_shiiresaki($makerCode);
            default:
                return [];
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
,[ﾒｰｶｰｺｰﾄﾞ区分]
,[ﾒｰｶｰ名称]
,[ﾒｰｶｰｶﾅ名称]
,[ﾒｰｶｰ略称]
,[ﾒｰｶｰ略称ｶﾅ名称]
,'' AS 関連ﾕｰｻﾞID
,[ASPITﾒｰｶｰCD]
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
            //あり得ない
            throw new AspitDatabaseUnexpectedException();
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
 [ﾒｰｶｰCD]
,[ﾒｰｶｰｺｰﾄﾞ区分]
,[ﾒｰｶｰ名称]
,[ﾒｰｶｰｶﾅ名称]
,[ﾒｰｶｰ略称]
,[ﾒｰｶｰ略称ｶﾅ名称]
,ISNULL([関連ﾕｰｻﾞID], '') AS 関連ﾕｰｻﾞID
,[ASPITﾒｰｶｰCD]
 FROM [M_ﾕｰｻﾞ関連付け] WITH(NOLOCK)
 INNER JOIN [M_ﾒｰｶｰ] WITH(NOLOCK)
 ON [M_ﾕｰｻﾞ関連付け].[関連企業CD] = [M_ﾒｰｶｰ].[ASPITﾒｰｶｰCD]
 WHERE [M_ﾕｰｻﾞ関連付け].[ﾕｰｻﾞID] = :userId
 AND [M_ﾕｰｻﾞ関連付け].[企業CD] = :workComCode
 AND ISNULL([関連ﾕｰｻﾞID], '') > ''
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
            //データ無し
            return [];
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
        if ($requestData['kigyoCode'] > '0') {
            //企業CDの指定有りの場合、FDB商品情報_企業
            $fdbTableType = self::FDB_TABLE_TYPE_KIGYO;
            //・絞り込み条件
            $criteria = [
                'kigyoCode'        => $requestData['kigyoCode'],
                'makerCode'        => $requestData['makerCode'],
                'makerPrivateCode' => $requestData['makerPrivateCode'],
                'commonShohinCode' => $requestData['commonShohinCode'],
            ];
        } else {
            $fdbTableType = self::FDB_TABLE_TYPE_MAIN;
            //・絞り込み条件
            $criteria = [
                'gyoshaCode'       => $requestData['gyoshaCode'],
                'makerCode'        => $requestData['makerCode'],
                'makerPrivateCode' => $requestData['makerPrivateCode'],
                'commonShohinCode' => $requestData['commonShohinCode'],
            ];
        }

        //SQL構築
        $sql = $this->getSqlOfFdbInfoData($fdbTableType, 'M_FDB商品情報_商品基本他');
        // プリペアドステートメント
        $stmt = $this->getStmtOfFdbInfoData($sql, $fdbTableType, $criteria);
        // 存在チェック
        return $stmt->selectExistData();
    }
    //endregion

    //region 商品情報の取得処理
    /**
     * FDB情報アイテムクラスの取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array FDB関連情報アイテムクラスのリスト
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException
     */
    public function selectFdbInfoList(array $requestData): array
    {
        //・商品情報用アイテムクラスを取得
        $fdbShohin = $this->selectFdbInfo(MasterKeyCode::SHOHIN, $requestData);
        //・ITF情報用アイテムクラスを取得
        $fdbItf = $this->selectFdbInfo(MasterKeyCode::ITF, $requestData);
        //・内訳情報用アイテムクラスを取得
        $fdbUchiwake = $this->selectFdbInfo(MasterKeyCode::UCHIWAKE, $requestData);
        //・画像情報用アイテムクラスを取得
        $fdbImage = $this->selectFdbInfo(MasterKeyCode::IMAGE, $requestData);

        return [$fdbShohin, $fdbItf, $fdbUchiwake, $fdbImage];
    }

    /**
     * FDB情報アイテムクラスの取得処理。<br>
     *
     * - M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理
     * - M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ
     * - M_FDBﾏｽﾀ項目名管理
     * - FDM情報（M or WM or TMP or _企業 or _承認前）
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param array  $requestData   画面からのリクエストデータ
     * @return Fmf020FdbData FDB関連情報アイテムクラス
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException
     */
    private function selectFdbInfo(string $masterKeyCode, array $requestData): Fmf020FdbData
    {
        //・参照するFDBテーブルを決める
        $fdbTableType = '';
        if ($requestData['viewType'] === Fmf020Define::VIEW_TYPE_COMPLETE) {
            //完了画面はマスタから取得
            $fdbTableType = self::FDB_TABLE_TYPE_MAIN;
        } else if (array_key_exists('createDateTime', $requestData)) {
            //ワークに登録した後は、ワークから取得
            $fdbTableType = self::FDB_TABLE_TYPE_WORK;
        } else if (array_key_exists('tempLoad_loadType', $requestData)) {
            //一時保存データ読込画面：読込ボタン押下の遷移
            if ($requestData['tempLoad_loadType'] === 'temp') {
                //-- 一時保存
                $fdbTableType = self::FDB_TABLE_TYPE_TEMP;
            } else if ($requestData['tempLoad_loadType'] === 'work') {
                //-- 未更新
                $fdbTableType = self::FDB_TABLE_TYPE_WORK;
            } else {
                //想定外エラー
                throw new AspitUnexpectedException();
            }
        } else if ($requestData['isUpdate']) {
            //参照画面／入力画面
            $fdbTableType = self::FDB_TABLE_TYPE_MAIN;
        }

        //・FDB情報テーブルを取得
        $fdbData = new Fmf020FdbData($masterKeyCode);
        //１．M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理の取得
        $fdbData->setCategoryList($this->selectFdbCategoryList($masterKeyCode));
        //２．M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄの取得
        $fdbData->setCodeList($this->selectFdbCodeList($masterKeyCode));
        //３．M_FDBﾏｽﾀ項目名管理の取得
        $criteria = [];
        if ($requestData['isUpdate'] && $this->getAspitSession()->workUserType() === UserType::TENPO) {
            $criteria += [
                'kigyoCode'        => $requestData['kigyoCode'],
                'makerCode'        => $requestData['makerCode'],
                'makerPrivateCode' => $requestData['makerPrivateCode'],
                'commonShohinCode' => $requestData['commonShohinCode'],
                'shiiresakiCode'   => $requestData['shiiresakiCode'],
            ];
        }
        $fdbData->setColumnList($this->selectFdbColumnList($masterKeyCode, $criteria));

        //４．FDB情報を取得
        if (!$fdbTableType) {
            //・新規登録時
            $fdbData->setDataList($this->selectDefaultFdbDataList($masterKeyCode, $requestData));
        } else {
            $fdbData->setDataList($this->selectFdbDataList($masterKeyCode, $fdbTableType, $requestData));
        }
        if ($requestData['isUpdate']) {
            //５．FDB情報_承認前を取得
            //TODO 承認前データが有る場合 は取得する必要がある
            if (false) {
                $fdbData->setDataList($this->selectFdbDataList(MasterKeyCode::SHOHIN, self::FDB_TABLE_TYPE_SHONIN, $requestData));
            }
        }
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
        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾏｽﾀ識別CD]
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
     * @param array  $criteria      抽出条件（店舗ログイン時に設定）
     * @return array [M_FDBﾏｽﾀ項目名管理]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbColumnList(string $masterKeyCode, array $criteria = []): array
    {
        $aspitSession = $this->getAspitSession();

        if ($criteria) {
            //・真FC区分を取得
            //SQL構築
            $sql = <<<SQL
SELECT [真FC区分]
 FROM [M_店舗] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode
 AND [店舗CD] = :workBrcCode
SQL;
            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
            $stmt->bindIntValue('workBrcCode', $aspitSession->workBrcCode());
            //単一項目取得用
            try {
                $criteria['fcKubun'] = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //あり得ない
                throw new AspitDatabaseUnexpectedException();
            }
            //・商品区分の取得
            //SQL構築
            $sql = <<<SQL
SELECT [M_企業食材].[商品区分]
 FROM [M_企業食材] WITH(NOLOCK)
 INNER JOIN [M_業者企業食材] WITH(NOLOCK)
 ON [M_業者企業食材].[企業CD] = [M_企業食材].[企業CD]
 AND [M_業者企業食材].[企業食材CD] = [M_企業食材].[企業食材CD]
SQL;
            if ($criteria['kigyoCode']) {
                $sql .= <<<PARTS
 INNER JOIN [M_FDB商品関連_企業] AS 商品関連 WITH(NOLOCK)
 ON [商品関連].[業者CD] = [M_業者企業食材].[業者CD]
 AND [商品関連].[企業CD] = [M_業者企業食材].[企業CD]
 AND [商品関連].[業者食材CD] = [M_業者企業食材].[業者食材CD]
 WHERE [商品関連].[企業CD] = :kigyoCode
 AND [商品関連].[メーカーコード] = :makerCode
 AND [商品関連].[メーカープライベートコード] = :makerPrivateCode
 AND [商品関連].[共通商品コード] = :commonShohinCode
PARTS;
            } else {
                $sql .= <<<PARTS
 INNER JOIN (
     SELECT TOP 1 [業者食材CD]
     FROM [M_FDB商品関連] WITH(NOLOCK)
     WHERE [企業CD] IN (0, :kigyoCode)
     AND [メーカーコード] = :makerCode
     AND [メーカープライベートコード] = :makerPrivateCode
     AND [共通商品コード] = :commonShohinCode
     ORDER BY [企業CD] DESC
 ) AS [商品関連]
 ON [商品関連].[業者食材CD] = [M_業者企業食材].[業者食材CD]
 AND [M_業者企業食材].[企業CD] = :workComCode
 AND [M_業者企業食材].[業者CD] = :shiiresakiCode
PARTS;
            }

            //プリペアドステートメント
            $stmt = $this->prepare($sql);
            $stmt->bindIntValue('kigyoCode', $aspitSession->workComCode());
            $stmt->bindStrValue('makerCode', $criteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
            if (!$criteria['kigyoCode']) {
                $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
                $stmt->bindIntValue('shiiresakiCode', $criteria['shiiresakiCode']);
                //TODO: ↑商品データ照会からしかあり得ない？引継ぎ値ある？
            }
            //単一項目取得用
            try {
                $criteria['shohinKubun'] = $stmt->selectFirstData();
            } catch (AspitNoRecordException $e) {
                //あり得ない
                throw new AspitDatabaseUnexpectedException();
            }
        }

        //SQL構築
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

        //SQL構築
        $sql = <<<SQL
SELECT
 [ﾏｽﾀ識別CD]
,[ｶﾃｺﾞﾘｰCD]
,[項目連番]
,[項目名]
,[要素]
,[型区分]
,CASE WHEN [M_FDBﾏｽﾀ項目名管理].[必須区分] = 1 OR EXISTS (
    SELECT *
    FROM [M_FDB商品情報条件設定_必須項目] WITH(NOLOCK)
    WHERE [企業区分] = :workUserType_0
    AND [企業CD] = :workComCode_0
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
,[品質公開項目]
,[価格公開項目]
,0 AS 非公開項目
 FROM [M_FDBﾏｽﾀ項目名管理] WITH(NOLOCK)
 WHERE [ﾏｽﾀ識別CD] = :masterKeyCode
 AND [表示区分] = 1
 ORDER BY [ｶﾃｺﾞﾘｰCD]
        , [表示順]
SQL;
        if ($criteria) {
            //[M_FDB商品情報条件設定_非公開項目]を加味する
            $search = <<<PARTS
,0 AS 非公開項目
PARTS;
            $replace = <<<PARTS
,CASE WHEN EXISTS (
    SELECT *
    FROM [M_FDB商品情報条件設定_非公開項目] WITH(NOLOCK)
    WHERE [企業CD] = :workComCode_1
    AND [ﾏｽﾀ識別CD] = [M_FDBﾏｽﾀ項目名管理].[ﾏｽﾀ識別CD]
    AND [項目連番] = [M_FDBﾏｽﾀ項目名管理].[項目連番]
    AND [FC区分] IN (0, :fcKubun)
    AND ISNULL([PB/NB分類ｺｰﾄﾞ], '') IN ('', '9', :shohinKubun)
 ) THEN 1 ELSE 0 END AS 非公開項目
PARTS;
            $sql = str_replace($search, $replace, $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('masterKeyCode', $masterKeyCode);
        //店舗ログインは、本部ログイン扱いにする
        $stmt->bindIntValue('workUserType_0', $aspitSession->workUserType() === UserType::TENPO ? UserType::HONBU : $aspitSession->workUserType());
        $stmt->bindIntValue('workComCode_0', $aspitSession->workComCode());
        if ($criteria) {
            $stmt->bindIntValue('workComCode_1', $aspitSession->workComCode());
            $stmt->bindIntValue('fcKubun', $criteria['fcKubun']);
            $stmt->bindIntValue('shohinKubun', $criteria['shohinKubun']);
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * FDB情報リストの取得処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param array  $requestData   画面からのリクエストデータ
     * @return array FDB情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectDefaultFdbDataList(string $masterKeyCode, array $requestData): array
    {
        //・メーカ―情報取得
        $makerInfo = $this->selectMakerInfo($requestData['makerCode']);
        $criteria['makerCodeKubun'] = $makerInfo['ﾒｰｶｰｺｰﾄﾞ区分'];
        $criteria['makerCode'] = $makerInfo['ﾒｰｶｰCD'];
        $criteria['makerName'] = $makerInfo['ﾒｰｶｰ名称'];

        //各テーブルを取得
        switch ($masterKeyCode) {
            case MasterKeyCode::SHOHIN:
                return $this->getDefaultFdbShohinDataList($criteria);
            case MasterKeyCode::ITF:
                return $this->getDefaultFdbItfDataList($criteria);
            case MasterKeyCode::UCHIWAKE:
                return $this->getDefaultFdbUchiwakeDataList($criteria);
            case MasterKeyCode::IMAGE:
                return $this->getDefaultFdbImageDataList($criteria);
            default:
                return [];
        }
    }

    /**
     * FDB商品情報リストの取得処理。
     *
     * @param array $criteria 抽出条件
     * @return array FDB商品情報リスト
     */
    private function getDefaultFdbShohinDataList(array $criteria): array
    {
        //・固定項目で非活性となる項目を設定
        return [
            'M_FDB商品情報_商品基本他' => [
                'メーカーコード区分'        => $criteria['makerCodeKubun'],
                'メーカーコード'            => $criteria['makerCode'],
                'メーカー名（正式メーカー名）' => $criteria['makerName'],
            ]
        ];
    }

    /**
     * [M_FDBITF情報]リストの取得処理。
     *
     * @param array $criteria 抽出条件
     * @return array [M_FDBITF情報]リスト
     */
    private function getDefaultFdbItfDataList(array $criteria): array
    {
        //・固定項目で非活性となる項目を設定
        return [
            'M_FDBITF情報' => [
                'メーカーコード区分' => $criteria['makerCodeKubun'],
                'メーカーコード'     => $criteria['makerCode'],
            ]
        ];
    }

    /**
     * [M_FDB内訳情報]リストの取得処理。
     *
     * @param array $criteria 抽出条件
     * @return array [M_FDB内訳情報]リスト
     */
    private function getDefaultFdbUchiwakeDataList(array $criteria): array
    {
        //・固定項目で非活性となる項目を設定
        return [
            'M_FDB内訳情報' => [
                'メーカーコード区分' => $criteria['makerCodeKubun'],
                'メーカーコード'     => $criteria['makerCode'],
            ]
        ];
    }

    /**
     * [M_FDB画像情報]リストの取得処理。
     *
     * @param array $criteria 抽出条件
     * @return array [M_FDB画像情報]リスト
     */
    private function getDefaultFdbImageDataList(array $criteria): array
    {
        //・固定項目で非活性となる項目を設定
        return [
            'M_FDB画像情報' => [
                'メーカーコード区分' => $criteria['makerCodeKubun'],
                'メーカーコード'     => $criteria['makerCode'],
            ]
        ];
    }

    /**
     * FDB情報リストの取得処理。
     *
     * @param string $masterKeyCode ﾏｽﾀ識別CD（0:商品情報、1:ITF、2:内訳、3:画像）
     * @param string $fdbTableType  参照元FDBテーブル区分
     * @param array  $requestData   画面からのリクエストデータ
     * @return array FDB情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException
     */
    private function selectFdbDataList(string $masterKeyCode, string $fdbTableType, array $requestData): array
    {
        $aspitSession = $this->getAspitSession();
        //・絞り込み条件の設定
        $criteria = [
            'createDateTime'   => '',
            'aspitId'          => '',
            'gyoshaCode'       => '0',
            'kigyoCode'        => '0',
            'makerCode'        => '',
            'makerPrivateCode' => '',
            'commonShohinCode' => '',
        ];
        //TODO: 最終承認すると、「_承認前」の業者CDは「_企業」の企業CDに登録される
        //TODO: 最終承認時、「_承認前」から実テーブルに反映するときに考慮が必要
        switch ($fdbTableType) {
            case self::FDB_TABLE_TYPE_MAIN:
                $criteria['gyoshaCode'] = $requestData['isMaker'] ? '0' : $requestData['gyoshaCode'];
                $criteria['makerCode'] = $requestData['makerCode'];
                $criteria['makerPrivateCode'] = $requestData['makerPrivateCode'];
                $criteria['commonShohinCode'] = $requestData['commonShohinCode'];
                break;
            case self::FDB_TABLE_TYPE_SHONIN:
                //・承認前テーブルの業者CDには作業ユーザ企業CDが設定されている（企業CDも入る）
                $criteria['gyoshaCode'] = $aspitSession->workComCode();
                $criteria['makerCode'] = $requestData['makerCode'];
                $criteria['makerPrivateCode'] = $requestData['makerPrivateCode'];
                $criteria['commonShohinCode'] = $requestData['commonShohinCode'];
                break;
            case self::FDB_TABLE_TYPE_KIGYO:
                $criteria['kigyoCode'] = $requestData['kigyoCode'];
                $criteria['makerCode'] = $requestData['makerCode'];
                $criteria['makerPrivateCode'] = $requestData['makerPrivateCode'];
                $criteria['commonShohinCode'] = $requestData['commonShohinCode'];
                break;
            case self::FDB_TABLE_TYPE_WORK:
                //-- 一時保存データ読込画面からは、ワークテーブルの 作成日時, AspitId で取得
                if (array_key_exists('tempLoad_loadType', $requestData)) {
                    $criteria['createDateTime'] = $requestData['tempLoad_createDateTime'];
                    $criteria['aspitId'] = $requestData['tempLoad_aspitId'];
                } else {
                    $criteria['createDateTime'] = $requestData['createDateTime'];
                    $criteria['aspitId'] = $this->getAspitID();
                }
                break;
            case self::FDB_TABLE_TYPE_TEMP:
                $criteria['createDateTime'] = $requestData['tempLoad_createDateTime'];
                //・TMPテーブルの業者CD・企業CDには作業ユーザ企業CDが設定されている（メーカーログインはどちらも0）
                switch ($aspitSession->workUserType()) {
                    case UserType::HONBU:
                    case UserType::TENPO:
                        $criteria['gyoshaCode'] = '0';
                        $criteria['kigyoCode'] = $aspitSession->workComCode();
                        break;
                    case UserType::SHIIRE:
                        $criteria['gyoshaCode'] = $aspitSession->workComCode();
                        $criteria['kigyoCode'] = '0';
                        break;
                    default:
                        $criteria['gyoshaCode'] = '0';
                        $criteria['kigyoCode'] = '0';
                }
                break;
            default:
                //想定外エラー
                throw new AspitUnexpectedException();
        }
        //各テーブルを取得
        switch ($masterKeyCode) {
            case MasterKeyCode::SHOHIN:
                return $this->selectFdbShohinDataList($fdbTableType, $criteria);
            case MasterKeyCode::ITF:
                $criteria += [
                    'itfCode' => $requestData['itfCode'] ?: '',
                ];
                return $this->selectFdbItfDataList($fdbTableType, $criteria);
            case MasterKeyCode::UCHIWAKE:
                return $this->selectFdbUchiwakeDataList($fdbTableType, $criteria);
            case MasterKeyCode::IMAGE:
                return $this->selectFdbImageDataList($fdbTableType, $criteria);
            default:
                return [];
        }
    }

    /**
     * FDB商品情報リストの取得処理。
     *
     * @param string $fdbTableType 参照元FDBテーブル区分
     * @param array  $criteria     抽出条件
     * @return array FDB商品情報リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbShohinDataList(string $fdbTableType, array $criteria): array
    {
        //・[M_FDBﾏｽﾀ項目名管理].[登録ﾃｰﾌﾞﾙ名] => SELECT * FROM [登録ﾃｰﾌﾞﾙ名] WHERE ...
        //※アレルゲンは全角で（[M_FDBﾏｽﾀ項目名管理].[登録ﾃｰﾌﾞﾙ名]と合わせている）
        return [
            'M_FDB商品情報_商品基本他' => $this->selectFirstRowOfFdbInfoData($fdbTableType, 'M_FDB商品情報_商品基本他', $criteria),
            'M_FDB商品情報_価格他'     => $this->selectFirstRowOfFdbInfoData($fdbTableType, 'M_FDB商品情報_価格他', $criteria),
            'M_FDB商品情報_表示1'      => $this->selectFirstRowOfFdbInfoData($fdbTableType, 'M_FDB商品情報_表示1', $criteria),
            'M_FDB商品情報_表示2'      => $this->selectFirstRowOfFdbInfoData($fdbTableType, 'M_FDB商品情報_表示2', $criteria),
            'M_FDB商品情報_品質詳細'   => $this->selectFirstRowOfFdbInfoData($fdbTableType, 'M_FDB商品情報_品質詳細', $criteria),
            'M_FDB商品情報_品質詳細2'  => $this->selectFirstRowOfFdbInfoData($fdbTableType, 'M_FDB商品情報_品質詳細2', $criteria),
            'M_FDB商品情報_アレルゲン他'    => $this->selectFirstRowOfFdbInfoData($fdbTableType, 'M_FDB商品情報_ｱﾚﾙｹﾞﾝ他', $criteria),
        ];
    }

    /**
     * [M_FDBITF情報]リストの取得処理。
     *
     * @param string $fdbTableType 参照元FDBテーブル区分
     * @param array  $criteria     抽出条件
     * @return array [M_FDBITF情報]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbItfDataList(string $fdbTableType, array $criteria): array
    {
        //・並び替え
        if ($criteria['itfCode'] > '') {
            //指定ITFコードを先頭にする
            $orderBy = ' ORDER BY CASE WHEN [ITFコード] = :itfCode THEN 1 ELSE 0 END, [ITFコード] ';
        } else {
            $orderBy = ' ORDER BY [ITFコード] ';
        }

        //SQL構築
        $sql = $this->getSqlOfFdbInfoData($fdbTableType, 'M_FDBITF情報');
        $sql .= $orderBy;

        //プリペアドステートメント
        $stmt = $this->getStmtOfFdbInfoData($sql, $fdbTableType, $criteria);
        if ($criteria['itfCode'] > '') {
            $stmt->bindStrValue('itfCode', $criteria['itfCode']);
        }
        try {
            //１行の全項目取得用
            $row = $stmt->selectFirstRow();

            //-- ITFコードをカンマ区切りで取得する --
            //SQL構築
            $sql = $this->getSqlOfFdbInfoData($fdbTableType, 'M_FDBITF情報', ['ITFコード']);
            $sql .= $orderBy;

            //プリペアドステートメント
            $stmt = $this->getStmtOfFdbInfoData($sql, $fdbTableType, $criteria);
            if ($criteria['itfCode'] > '') {
                $stmt->bindStrValue('itfCode', $criteria['itfCode']);
            }
            //１項目の全行取得
            $row['ITFコード'] = join(',', array_values($stmt->selectFirstCol()));
        } catch (AspitNoRecordException $e) {
            $row = [];
        }

        return ['M_FDBITF情報' => $row];
    }

    /**
     * [M_FDB内訳情報]リストの取得処理。
     *
     * @param string $fdbTableType 参照元FDBテーブル区分
     * @param array  $criteria     抽出条件
     * @return array [M_FDB内訳情報]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbUchiwakeDataList(string $fdbTableType, array $criteria): array
    {
        $data = [];

        //SQL構築
        $sql = $this->getSqlOfFdbInfoData($fdbTableType, 'M_FDB内訳情報');
        $sql .= ' ORDER BY [内訳商品のメーカープライベートコード] '; //最小を先頭にする

        //プリペアドステートメント
        $stmt = $this->getStmtOfFdbInfoData($sql, $fdbTableType, $criteria);
        //１行の全項目取得
        try {
            $row = $stmt->selectFirstRow();

            //-- 内訳商品のメーカープライベートコードをカンマ区切りで取得する --
            //SQL構築
            $sql = $this->getSqlOfFdbInfoData($fdbTableType, 'M_FDB内訳情報', ['内訳商品のメーカープライベートコード']);
            $sql .= ' ORDER BY [内訳商品のメーカープライベートコード] '; //最小を先頭にする

            //プリペアドステートメント
            $stmt = $this->getStmtOfFdbInfoData($sql, $fdbTableType, $criteria);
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
     * @param string $fdbTableType 参照元FDBテーブル区分
     * @param array  $criteria     抽出条件
     * @return array [M_FDB画像情報]リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFdbImageDataList(string $fdbTableType, array $criteria): array
    {
        //SQL構築
        $sql = $this->getSqlOfFdbInfoData($fdbTableType, 'M_FDB画像情報');

        //プリペアドステートメント
        $stmt = $this->getStmtOfFdbInfoData($sql, $fdbTableType, $criteria);
        //複数項目取得用
        $data = $stmt->selectArrayData();

        //テーブル名 -> カテゴリCD -> [M_FDB画像情報] の形式で持たせる。
        $rows = [];
        foreach (Fmf020FdbData::getCategoryInImage() as $category => $name) {
            //画像情報カテゴリCDごとに抽出し、データ有りなら先頭データを設定
            $filter = array_filter($data, function ($item) use ($category) {
                return $item['画像区分'] === $category;
            });
            if (count($filter) > 0) {
                $rows[$category] = $filter[0]; //1件しかない想定
            } else {
                $rows[$category] = [];
            }
        }

        return ['M_FDB画像情報' => $rows];
    }

    /**
     * 指定したFDBテーブルの取得処理。
     *
     * @param string $fdbTableType  参照元FDBテーブル区分
     * @param string $baseTableName 基準のテーブル名
     * @param array  $criteria      抽出条件
     * @return array 指定テーブルのデータリスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFirstRowOfFdbInfoData(string $fdbTableType, string $baseTableName, array $criteria): array
    {
        //SQL構築
        $sql = $this->getSqlOfFdbInfoData($fdbTableType, $baseTableName);
        //プリペアドステートメント
        $stmt = $this->getStmtOfFdbInfoData($sql, $fdbTableType, $criteria);
        try {
            //１行の全項目取得
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            return [];
        }
    }

    /**
     * ITF情報アイテムクラスの取得処理。
     *
     * - M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄ
     * - M_FDBﾏｽﾀ項目名管理
     * - FDM情報（M or WM or TMP or _企業 or _承認前）
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return Fmf020FdbData FDB関連情報アイテムクラス
     * @throws AspitDatabaseException DBエラー発生時
     * @throws AspitUnexpectedException
     */
    public function selectFdbItfInfo(array $requestData): Fmf020FdbData
    {
        //・参照するFDBテーブルを決める（通常はマスタから）
        $fdbTableType = self::FDB_TABLE_TYPE_MAIN;
        if (array_key_exists('createDateTime', $requestData)) {
            //ワークに登録した後は、ワークから取得
            $fdbTableType = self::FDB_TABLE_TYPE_WORK;
        } else if (array_key_exists('tempLoad_loadType', $requestData)) {
            //一時保存データ読込画面：読込ボタン押下の遷移
            if ($requestData['tempLoad_loadType'] === 'temp') {
                //-- 一時保存
                $fdbTableType = self::FDB_TABLE_TYPE_TEMP;
            } else if ($requestData['tempLoad_loadType'] === 'work') {
                //-- 未更新
                $fdbTableType = self::FDB_TABLE_TYPE_WORK;
            } else {
                //想定外エラー
                throw new AspitUnexpectedException();
            }
        }

        $masterKeyCode = MasterKeyCode::ITF;

        //・FDB情報テーブルを取得
        $fdbData = new Fmf020FdbData($masterKeyCode);
        //１．M_FDBﾏｽﾀｶﾃｺﾞﾘｰ管理の取得は不要
        //２．M_FDBﾏｽﾀｺｰﾄﾞﾘｽﾄの取得
        $fdbData->setCodeList($this->selectFdbCodeList($masterKeyCode));
        //３．M_FDBﾏｽﾀ項目名管理の取得
        $fdbData->setColumnList($this->selectFdbColumnList($masterKeyCode));
        //４．FDB情報を取得
        $fdbData->setDataList($this->selectFdbDataList($masterKeyCode, $fdbTableType, $requestData));

        if ($requestData['isUpdate']) {
            //５．FDB情報_承認前を取得
            //TODO 承認前データが有る場合 は取得する必要がある
            if (false) {
                //$fdbData->setDataList($this->selectFdbDataList(MasterKeyCode::SHOHIN, self::FDB_TABLE_TYPE_SHONIN, $requestData));
            }
        }

        return $fdbData;
    }

    /**
     * 指定したFDBテーブルの取得SQLを返却する。
     *
     * @param string $fdbTableType  参照元FDBテーブル区分
     * @param string $baseTableName 基準のテーブル名
     * @return string 指定したFDBテーブルの取得SQL
     */
    private function getSqlOfFdbInfoData(string $fdbTableType, string $baseTableName, array $columns = ['*']): string
    {
        //SQL構築
        $sql = <<<SQL
SELECT *
 FROM [M_FDB商品情報_商品基本他] WITH(NOLOCK)
SQL;
        //・SELECTを置換
        $sql = str_replace('*', join(',', $columns), $sql);
        //・FROMを置換
        $replace = $this->getReplacedTableName($fdbTableType, $baseTableName);
        $sql = str_replace('M_FDB商品情報_商品基本他', $replace, $sql);

        //・参照テーブル毎の絞り込み条件
        switch ($fdbTableType) {
            case self::FDB_TABLE_TYPE_KIGYO:
                //M_FDBxxx_企業
                $sql .= <<<PARTS
 WHERE [企業CD] = :kigyoCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                break;
            case self::FDB_TABLE_TYPE_WORK:
                //WM_FDBxxx
                $sql .= <<<PARTS
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
PARTS;
                break;
            case self::FDB_TABLE_TYPE_TEMP:
                //TMP_FDBxxx
                $sql .= <<<PARTS
 WHERE [作成日時] = :createDateTime
 AND [業者CD] = :gyoshaCode
 AND [企業CD] = :kigyoCode
PARTS;
                break;
            default:
                //M_FDBxxx
                //M_FDBxxx_承認前
                $sql .= <<<PARTS
 WHERE [業者CD] = :gyoshaCode
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
        }

        return $sql;
    }

    /**
     * getSqlOfFdbInfoData()専用のプリペアドステートメント取得処理。<br>
     *
     * ・WHERE句のバインドは getSqlOfFdbInfoData() と合わせること
     *
     * @param string $sql          SQL
     * @param string $fdbTableType 参照元FDBテーブル区分
     * @param array  $criteria     抽出条件
     * @return AspitStatement プリペアドステートメント
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function getStmtOfFdbInfoData(string $sql, string $fdbTableType, array $criteria): AspitStatement
    {
        //・参照テーブル毎の絞り込み条件
        $parameterInfoList = new ParameterInfoList();
        switch ($fdbTableType) {
            case self::FDB_TABLE_TYPE_KIGYO:
                //M_FDBxxx_企業
                $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyoCode']);
                $parameterInfoList->addStrValue('makerCode', $criteria['makerCode']);
                $parameterInfoList->addStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
                $parameterInfoList->addStrValue('commonShohinCode', $criteria['commonShohinCode']);
                break;
            case self::FDB_TABLE_TYPE_WORK:
                //WM_FDBxxx
                $parameterInfoList->addStrValue('createDateTime', $criteria['createDateTime']);
                $parameterInfoList->addStrValue('aspitId', $criteria['aspitId']);
                break;
            case self::FDB_TABLE_TYPE_TEMP:
                //TMP_FDBxxx
                $parameterInfoList->addStrValue('createDateTime', $criteria['createDateTime']);
                $parameterInfoList->addIntValue('gyoshaCode', $criteria['gyoshaCode']);
                $parameterInfoList->addIntValue('kigyoCode', $criteria['kigyoCode']);
                break;
            default:
                //M_FDBxxx
                //M_FDBxxx_承認前
                $parameterInfoList->addIntValue('gyoshaCode', $criteria['gyoshaCode']);
                $parameterInfoList->addStrValue('makerCode', $criteria['makerCode']);
                $parameterInfoList->addStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
                $parameterInfoList->addStrValue('commonShohinCode', $criteria['commonShohinCode']);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt;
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
                return 'WM' . substr($tableName, 1);
            case self::FDB_TABLE_TYPE_TEMP:
                return 'TMP' . substr($tableName, 1);
            case self::FDB_TABLE_TYPE_KIGYO:
                return $tableName . '_企業';
            case self::FDB_TABLE_TYPE_SHONIN:
                return $tableName . '_承認前';
            default:
                return $tableName;
        }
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
 [作成日時]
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
        //・TMPテーブルの業者CD・企業CDは、作業ユーザ企業CDが設定されている（メーカーログインはどちらも0）
        switch ($aspitSession->workUserType()) {
            case UserType::HONBU:
            case UserType::TENPO:
                $parameterInfoList->addIntValue('gyoshaCode', 0);
                $parameterInfoList->addIntValue('kigyoCode', $aspitSession->workComCode());
                break;
            case UserType::SHIIRE:
                $parameterInfoList->addIntValue('gyoshaCode', $aspitSession->workComCode());
                $parameterInfoList->addIntValue('kigyoCode', 0);
                break;
            default:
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
                $makerInfo = $this->selectMakerInfo($requestData['makerCode']);
                $search = <<<PARTS
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addStrValue('makerCode', $makerInfo['ﾒｰｶｰCD']);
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

        //メーカ―情報取得
        $makerInfo = $this->selectMakerInfo($requestData['makerCode']);

        //SQL構築
        $sql = <<<SQL
SELECT
 [作成日時]
,[AspitID]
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
     FROM [M_FDB商品情報_商品基本他] AS MASTER WITH(NOLOCK)
     WHERE MASTER.[業者CD] = :workComCode
     AND MASTER.[メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND MASTER.[メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND MASTER.[共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
 )
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addStrValue('userId', $makerInfo['関連ﾕｰｻﾞID'] ?: $this->getAspitSession()->logonUserId());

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
     FROM [M_FDB商品情報_商品基本他] AS MASTER WITH(NOLOCK)
     WHERE MASTER.[業者CD] = :workComCode
     AND MASTER.[メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND MASTER.[メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND MASTER.[共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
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
                $parameterInfoList->addStrValue('makerCode', $makerInfo['ﾒｰｶｰCD']);
            } else {
                //企業・仕入先は、作業ユーザ企業CDで絞り込み（企業ログイン時は業者CDに企業CDが入る）
                $search = <<<PARTS
 AND [メーカーコード] = :makerCode
 AND [メーカープライベートコード] = :makerPrivateCode
 AND [共通商品コード] = :commonShohinCode
PARTS;
                $sql = str_replace($search, '', $sql);
                $parameterInfoList->addIntValue('gyoshaCode', $aspitSession->workComCode());
            }

            //・マスタに存在する商品情報は除外
            if ($requestData['kigyoCode'] > '0') {
                //FDB商品情報_企業をチェック
                $tableName = $this->getReplacedTableName(self::FDB_TABLE_TYPE_KIGYO, 'M_FDB商品情報_商品基本他');
                $sql = str_replace('[M_FDB商品情報_商品基本他]', "[$tableName]", $sql);
                $sql = str_replace('MASTER.[業者CD]', 'MASTER.[企業CD]', $sql);
                $search = <<<PARTS
     AND MASTER.[メーカーコード] = [WM_FDB商品情報_商品基本他].[メーカーコード]
     AND MASTER.[メーカープライベートコード] = [WM_FDB商品情報_商品基本他].[メーカープライベートコード]
     AND MASTER.[共通商品コード] = [WM_FDB商品情報_商品基本他].[共通商品コード]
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
     * ・メーカー判定時しか呼ばれない想定（メーカー判定時のみ公開設定画面に遷移可能なため）
     *
     * @param array $criteria    抽出条件
     * @param array $requestData 画面からのリクエストデータ
     * @return array 公開設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectPublishList(array $criteria, array $requestData): array
    {
        //・WMを参照
        if ($requestData['mode'] === Fmf020Define::MODE_NORMAL) {
            $fdbTableType = self::FDB_TABLE_TYPE_WORK;
            $criteria += [
                'createDateTime' => $requestData['createDateTime'],
            ];
        } else {
            $fdbTableType = self::FDB_TABLE_TYPE_MAIN;
        }

        $criteria += [
            'makerCode'        => $requestData['makerCode'],
            'makerPrivateCode' => $requestData['makerPrivateCode'],
            'commonShohinCode' => $requestData['commonShohinCode'],
        ];

        //TODO:ダミー↓
        $criteria['createDateTime'] = '';
        //TODO:ダミー↑

        //・公開設定リストを取得
        return [
            ['title' => '企業選択', 'list' => $this->selectFdbPublishList_kigyo($fdbTableType, $criteria)],
            ['title' => '業者選択', 'list' => $this->selectFdbPublishList_shiiresaki($fdbTableType, $criteria)]
        ];
    }

    /**
     * 公開設定リスト（企業）の取得処理。
     *
     * @param string $fdbTableType 参照元FDBテーブル区分
     * @param array  $criteria     検索条件
     * @return array 公開設定リスト（企業）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbPublishList_kigyo(string $fdbTableType, array $criteria): array
    {
        $isWorkTable = $fdbTableType === self::FDB_TABLE_TYPE_WORK;
        $isShiireLogin = $this->getAspitSession()->workUserType() === UserType::SHIIRE;

        //---- 企業リストの取得 ----
        //SQL構築
        $sql = <<<SQL
SELECT
 [企業CD] AS code
,[企業名称] AS name
,0 AS isShiire
,0 AS disabled
,CASE WHEN EXISTS(
    SELECT *
    FROM [M_FDB公開商品設定] AS 公開設定 WITH(NOLOCK)
    WHERE [企業CD] = [企業リスト].[企業CD]
    AND [業者CD] = 0
    AND [メーカーコード] = :makerCode
    AND [メーカープライベートコード] = :makerPrivateCode
    AND [共通商品コード] = :commonShohinCode
 ) THEN 1 ELSE 0 END AS checked
 FROM (
    SELECT
     0 AS 企業CD
    ,'全企業' AS 企業名称
    UNION
    SELECT
     [企業CD]
    ,[企業名称]
     FROM [M_企業] WITH(NOLOCK)
     WHERE EXISTS (
         SELECT *
         FROM (SELECT 0 AS 企業CD) AS 店舗サブクエリ
         WHERE [店舗サブクエリ].[企業CD] = [M_企業].[企業CD]
     )
 ) AS 企業リスト
 ORDER BY [企業CD]
SQL;
        //・FROMを置換
        $replace = $this->getReplacedTableName($fdbTableType, 'M_FDB公開商品設定');
        $sql = str_replace('M_FDB公開商品設定', $replace, $sql);

        //・参照元テーブルによって絞り込みを変更
        if ($isWorkTable) {
            $search = <<<PARTS
    AND [業者CD] = 0
    AND [メーカーコード] = :makerCode
    AND [メーカープライベートコード] = :makerPrivateCode
    AND [共通商品コード] = :commonShohinCode
PARTS;
            $replace = <<<PARTS
    AND [作成日時] = :createDateTime
    AND [AspitId] = :aspitId
PARTS;
            $sql = str_replace($search, $replace, $sql);
        }

        //・仕入先ログインの場合、[M_企業]を取得する
        //・メーカーログインの場合、'全企業'のみ
        if ($isShiireLogin) {
            $sql = str_replace('SELECT 0 AS 企業CD', $this->getSelectedTenpoSubQuery_shiiresaki($criteria['kigyoTenpo'], $criteria['tenpoKubun'], $criteria['baseDate'], 'prefix', []), $sql);
        } else {
            $search = <<<PARTS
    UNION
    SELECT
     [企業CD]
    ,[企業名称]
     FROM [M_企業] WITH(NOLOCK)
     WHERE EXISTS (
         SELECT *
         FROM (SELECT 0 AS 企業CD) AS 店舗サブクエリ
         WHERE [店舗サブクエリ].[企業CD] = [M_企業].[企業CD]
     )
PARTS;
            $sql = str_replace($search, '', $sql);
        }
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($isWorkTable) {
            $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
        } else {
            $stmt->bindStrValue('makerCode', $criteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
        }
        if ($isShiireLogin) {
            $this->bindSelectedTenpoValue_shiiresaki($stmt, $criteria['kigyoTenpo'], $criteria['baseDate'], 'prefix', $this->getAspitSession()->workComCode(), $this->getAspitSession()->workBrcCode());
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 公開設定リスト（仕入先）の取得処理。
     *
     * @param string $fdbTableType 参照元FDBテーブル区分
     * @param array  $criteria     検索条件
     * @return array 公開設定リスト（仕入先）
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFdbPublishList_shiiresaki(string $fdbTableType, array $criteria): array
    {
        $aspitSession = $this->getAspitSession();

        $isWorkTable = $fdbTableType === self::FDB_TABLE_TYPE_WORK;
        $isShiireLogin = $aspitSession->workUserType() === UserType::SHIIRE;

        //メーカー情報取得
        $markerInfo = $this->selectMakerInfo($criteria['makerCode']);

        //SQL構築
        $sql = <<<SQL
SELECT
 [仕入先CD] AS code
,[仕入先名称] AS name
,1 AS isShiire
,CASE WHEN [仕入先CD] = :workComCode_1 THEN 1 ELSE 0 END AS disabled
,CASE WHEN [仕入先CD] = :workComCode_2 OR EXISTS(
    SELECT *
    FROM [M_FDBﾒｰｶｰ登録商品_IN] AS 公開設定 WITH(NOLOCK)
    WHERE [指定業者CD] = [仕入先リスト].[仕入先CD]
    AND [ASPITﾒｰｶｰCD] = :aspitMakerCode
    AND [メーカーコード] = :makerCode
    AND [メーカープライベートコード] = :makerPrivateCode
    AND [共通商品コード] = :commonShohinCode
    ) THEN 1 ELSE 0 END AS checked
 FROM (
    SELECT
     0 AS 仕入先CD
    ,'全業者' AS 仕入先名称
    UNION
    SELECT
     [仕入先CD]
    ,[仕入先名称]
     FROM [M_仕入先] WITH(NOLOCK)
     WHERE [FDB使用区分] = 1
 ) AS 仕入先リスト
 ORDER BY [仕入先CD]
SQL;
        //・FROMを置換
        $replace = $this->getReplacedTableName($fdbTableType, 'M_FDBﾒｰｶｰ登録商品_IN');
        $sql = str_replace('M_FDBﾒｰｶｰ登録商品_IN', $replace, $sql);

        //・仕入先ログインの場合、自身の仕入先は非活性かつチェック
        if (!$isShiireLogin) {
            $sql = str_replace('CASE WHEN [仕入先CD] = :workComCode_1 THEN 1 ELSE 0 END', '0', $sql);
            $sql = str_replace('[仕入先CD] = :workComCode_2 OR', '', $sql);
        }

        if ($isWorkTable) {
            //・参照元テーブルによって絞り込み
            $search = <<<PARTS
    AND [ASPITﾒｰｶｰCD] = :aspitMakerCode
    AND [メーカーコード] = :makerCode
    AND [メーカープライベートコード] = :makerPrivateCode
    AND [共通商品コード] = :commonShohinCode
PARTS;
            $replace = <<<PARTS
    AND [作成日時] = :createDateTime
    AND [AspitId] = :aspitId
PARTS;
            $sql = str_replace($search, $replace, $sql);

        } else if ($isShiireLogin) {
            //・仕入先ログインの場合、[M_ユーザ]で絞り込み
            $search = <<<PARTS
    AND [ASPITﾒｰｶｰCD] = :aspitMakerCode
PARTS;
            $replace = <<<PARTS
    AND EXISTS(
        SELECT *
        FROM [M_ユーザ] WITH(NOLOCK)
        WHERE [企業CD] = [M_FDBﾒｰｶｰ登録商品_IN].[ASPITﾒｰｶｰCD]
        AND [ﾕｰｻﾞID] = :userId
        AND [利用者区分] = :workUserType
    )
PARTS;
            $sql = str_replace($search, $replace, $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        if ($isShiireLogin) {
            $stmt->bindIntValue('workComCode_1', $aspitSession->workComCode());
            $stmt->bindIntValue('workComCode_2', $aspitSession->workComCode());
        }
        if ($isWorkTable) {
            $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
        } else {
            if ($isShiireLogin) {
                $stmt->bindStrValue('userId', $markerInfo['関連ﾕｰｻﾞID']);
                $stmt->bindIntValue('workUserType', UserType::MAKER);
            } else {
                $stmt->bindStrValue('aspitMakerCode', $aspitSession->workComCode());
            }
            $stmt->bindStrValue('makerCode', $criteria['makerCode']);
            $stmt->bindStrValue('makerPrivateCode', $criteria['makerPrivateCode']);
            $stmt->bindStrValue('commonShohinCode', $criteria['commonShohinCode']);
        }
        //複数項目取得
        return $stmt->selectArrayData();
    }
    //endregion

    //region updateメソッドでの利用を想定したメソッド

    /**
     * FDB情報ワークのレコード更新処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkRecord(array $requestData, string $createDateTime): int
    {
        $aspitSession = $this->getAspitSession();
        //・固定値
        $criteria = [
            'createDateTime' => $requestData['createDateTime'] ?: '', //同セッション内の前回ワーク作成日時
            'gyoshaCode'     => $aspitSession->workUserType() === UserType::MAKER ? '0' : $aspitSession->workComCode(),
            'userId'         => $this->selectMakerInfo($requestData['makerCode'])['関連ﾕｰｻﾞID'] ?: $aspitSession->logonUserId(),
        ];
        //・入力値を抽出
        //「{numberKey} => 入力値」の形式に持ち替え
        foreach ($requestData as $key => $item) {
            if (strpos($key, 'fdbInput_') === 0) {
                $criteria[substr($key, strlen('fdbInput_'))] = $item;
            }
        }

        //・商品情報を登録
        $count = $this->updateWorkFdbShohinData($criteria, $createDateTime);
        //・ITF情報を登録
        $count = $this->updateWorkFdbItfData($criteria, $createDateTime);
        //・内訳情報を登録
        $count = $this->updateWorkFdbUchiwakeData($criteria, $createDateTime);
        // TODO 画像情報を登録
        //$count = $this->updateWorkFdbShohinData($criteria, $createDateTime);

        return $count;
    }

    /**
     * 商品情報ワークのレコード更新処理。
     *
     * @param array  $criteria       登録データ
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkFdbShohinData(array $criteria, string $createDateTime): int
    {
        $masterKeyCode = MasterKeyCode::SHOHIN;

        //・主キーの決め打ち取得（[M_FDBﾏｽﾀ項目名管理]を参考）
        $makerCode = $criteria[$masterKeyCode . '_0_2'];
        $makerPrivateCode = $criteria[$masterKeyCode . '_0_3'];
        $commonShohinCode = $criteria[$masterKeyCode . '_0_4'];

        //・入力値を抽出
        $fdbInput = [];
        foreach ($criteria as $key => $item) {
            if (strpos($key, $masterKeyCode) === 0) {
                $keys = explode('_', $key);
                //-- 項目連番 => 入力値 の形式に持ち替え
                $fdbInput[$keys[2]] = $item;
            }
        }

        //・入力値を[M_FDBﾏｽﾀ項目名管理]に合わせて振り分け
        $list = $this->selectFdbColumnList($masterKeyCode);
        $list = array_reduce($list, function ($carry, $item) use ($fdbInput) {
            //主キーを除外する
            if (!in_array($item['項目連番'], [2, 3, 4])) {
                $tableName = $item['登録ﾃｰﾌﾞﾙ名'];
                if (!array_key_exists($tableName, $carry)) {
                    $carry[$tableName] = [];
                }
                $value = $fdbInput[$item['項目連番']];
                if ($item['型区分'] === '0') {
                    //数値で登録する
                    $value = $value ?: 'null';
                } else {
                    //文字列で登録する
                    $value = '\'' . $value . '\'';
                }
                //カラム名を[]で囲む
                $carry[$tableName]['[' . $item['項目名'] . ']'] = $value;
            }
            return $carry;
        }, []);

        //削除SQL構築
        $deleteSql = <<<SQL
DELETE FROM [WM_FDB商品情報_商品基本他]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //登録SQL構築
        $insertSql = <<<SQL
INSERT INTO [WM_FDB商品情報_商品基本他]
([作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ﾕｰｻﾞID]
,[更新日付]
,[メーカーコード区分]
) VALUES
(:createDateTime
,:aspitId
,:gyoshaCode
,:makerCode
,:makerPrivateCode
,:commonShohinCode
,:userId
,:updateDateTime
,:makerCodeKubun
)
SQL;
        //・キー項目以外の項目を入力値で置換する
        $searchKey = <<<PARTS
,[メーカーコード区分]
PARTS;
        $searchValue = <<<PARTS
,:makerCodeKubun
PARTS;

        $count = 0;
        foreach ($list as $tableName => $column) {
            $replace = $this->getReplacedTableName(self::FDB_TABLE_TYPE_WORK, $tableName);
            //---- 削除SQL発行 ----
            $subSql = str_replace('WM_FDB商品情報_商品基本他', $replace, $deleteSql);
            //プリペアドステートメント
            $stmt = $this->prepare($subSql);
            $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->executeSql();

            //---- 登録SQL発行 ----
            // TODO: プレースホルダに書き換える事！
            $keys = ',' . join(',', array_keys($column));
            $values = ',' . join(',', array_values($column));

            $subSql = str_replace('WM_FDB商品情報_商品基本他', $replace, $insertSql);
            $subSql = str_replace($searchKey, $keys, $subSql);
            $subSql = str_replace($searchValue, $values, $subSql);

            //プリペアドステートメント
            $stmt = $this->prepare($subSql);
            $stmt->bindStrValue('createDateTime', $createDateTime);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
            $stmt->bindStrValue('makerCode', $makerCode);
            $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
            $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
            $stmt->bindStrValue('userId', $criteria['userId']);
            $stmt->bindStrValue('updateDateTime', $createDateTime);
            //更新処理
            $count += $stmt->executeSql();
        }
        return $count;
    }

    /**
     * ITF情報ワークのレコード更新処理。
     *
     * @param array  $criteria       登録データ
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkFdbItfData(array $criteria, string $createDateTime): int
    {
        $masterKeyCode = MasterKeyCode::ITF;

        //・主キーの決め打ち取得（[M_FDBﾏｽﾀ項目名管理]を参考にする）
        $makerCode = $criteria[$masterKeyCode . '_0_3'];
        $makerPrivateCode = $criteria[$masterKeyCode . '_0_4'];
        $commonShohinCode = $criteria[$masterKeyCode . '_0_5'];
        //-- ITFコード：カンマ区切りの想定
        $itfCodeList = explode(',', $criteria[$masterKeyCode . '_0_1']);

        //・入力値を抽出
        $fdbInput = [];
        foreach ($criteria as $key => $item) {
            if (strpos($key, $masterKeyCode) === 0) {
                $keys = explode('_', $key);
                //-- 項目連番 => 入力値 の形式に持ち替え
                $fdbInput[$keys[2]] = $item;
            }
        }

        //・入力値を[M_FDBﾏｽﾀ項目名管理]に合わせて振り分け
        $list = $this->selectFdbColumnList($masterKeyCode);
        $list = array_reduce($list, function ($carry, $item) use ($fdbInput) {
            //主キーを除外する
            if (!in_array($item['項目連番'], [1, 3, 4, 5])) {
                $tableName = $item['登録ﾃｰﾌﾞﾙ名'];
                if (!array_key_exists($tableName, $carry)) {
                    $carry[$tableName] = [];
                }
                $value = $fdbInput[$item['項目連番']];
                if ($item['型区分'] === '0') {
                    //数値で登録する
                    $value = $value ?: 'null';
                } else {
                    //文字列で登録する
                    $value = '\'' . $value . '\'';
                }
                //カラム名を[]で囲む
                $carry[$tableName]['[' . $item['項目名'] . ']'] = $value;
            }
            return $carry;
        }, []);

        //削除SQL構築
        $deleteSql = <<<SQL
DELETE FROM [WM_FDBITF情報]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //登録SQL構築
        $insertSql = <<<SQL
INSERT INTO [WM_FDBITF情報]
([作成日時]
,[AspitID]
,[業者CD]
,[ITFコード]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[ﾕｰｻﾞID]
,[更新日付]
,[メーカーコード区分]
) VALUES
(:createDateTime
,:aspitId
,:gyoshaCode
,:itfCode
,:makerCode
,:makerPrivateCode
,:commonShohinCode
,:userId
,:updateDateTime
,:makerCodeKubun
)
SQL;
        //・キー項目と入力値以外の項目を置換する
        $searchKey = <<<PARTS
,[メーカーコード区分]
PARTS;
        $searchValue = <<<PARTS
,:makerCodeKubun
PARTS;
        $count = 0;
        foreach ($list as $tableName => $column) {
            $replace = $this->getReplacedTableName(self::FDB_TABLE_TYPE_WORK, $tableName);
            //---- 削除SQL発行 ----
            $subSql = str_replace('WM_FDBITF情報', $replace, $deleteSql);
            //プリペアドステートメント
            $stmt = $this->prepare($subSql);
            $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->executeSql();

            //---- 登録SQL発行 ----
            // TODO: プレースホルダに書き換える事！
            $keys = ',' . join(',', array_keys($column));
            $values = ',' . join(',', array_values($column));

            $subSql = str_replace('WM_FDBITF情報', $replace, $insertSql);
            $subSql = str_replace($searchKey, $keys, $subSql);
            $subSql = str_replace($searchValue, $values, $subSql);
            //・ITFコード毎に発行
            foreach ($itfCodeList as $itfCode) {
                //プリペアドステートメント
                $stmt = $this->prepare($subSql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
                $stmt->bindStrValue('itfCode', $itfCode);
                $stmt->bindStrValue('makerCode', $makerCode);
                $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
                $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
                $stmt->bindStrValue('userId', $criteria['userId']);
                $stmt->bindStrValue('updateDateTime', $createDateTime);
                //更新処理
                $count += $stmt->executeSql();
            }
        }
        return $count;
    }

    /**
     * 内訳情報ワークのレコード更新処理。
     *
     * @param array  $criteria       登録データ
     * @param string $createDateTime 作成日時
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateWorkFdbUchiwakeData(array $criteria, string $createDateTime): int
    {
        $masterKeyCode = MasterKeyCode::UCHIWAKE;

        //・主キーの決め打ち取得（[M_FDBﾏｽﾀ項目名管理]を参考にする）
        $makerCode = $criteria[$masterKeyCode . '_0_2'];
        $makerPrivateCode = $criteria[$masterKeyCode . '_0_3'];
        $commonShohinCode = $criteria[$masterKeyCode . '_0_4'];
        //-- 内訳商品のメーカープライベートコード：カンマ区切りの想定
        $uchiwakeCodeList = explode(',', $criteria[$masterKeyCode . '_0_5']);

        //・入力値を抽出
        $fdbInput = [];
        foreach ($criteria as $key => $item) {
            if (strpos($key, $masterKeyCode) === 0) {
                $keys = explode('_', $key);
                //-- 項目連番 => 入力値 の形式に持ち替え
                $fdbInput[$keys[2]] = $item;
            }
        }

        //・入力値を[M_FDBﾏｽﾀ項目名管理]に合わせて振り分け
        $list = $this->selectFdbColumnList($masterKeyCode);
        $list = array_reduce($list, function ($carry, $item) use ($fdbInput) {
            //主キーを除外する
            if (!in_array($item['項目連番'], [2, 3, 4, 5])) {
                $tableName = $item['登録ﾃｰﾌﾞﾙ名'];
                if (!array_key_exists($tableName, $carry)) {
                    $carry[$tableName] = [];
                }
                $value = $fdbInput[$item['項目連番']];
                if ($item['型区分'] === '0') {
                    //数値で登録する
                    $value = $value ?: 'null';
                } else {
                    //文字列で登録する
                    $value = '\'' . $value . '\'';
                }
                //カラム名を[]で囲む
                $carry[$tableName]['[' . $item['項目名'] . ']'] = $value;
            }
            return $carry;
        }, []);

        //削除SQL構築
        $deleteSql = <<<SQL
DELETE FROM [WM_FDB内訳情報]
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
SQL;
        //登録SQL構築
        $insertSql = <<<SQL
INSERT INTO [WM_FDB内訳情報]
([作成日時]
,[AspitID]
,[業者CD]
,[メーカーコード]
,[メーカープライベートコード]
,[共通商品コード]
,[内訳商品のメーカープライベートコード]
,[ﾕｰｻﾞID]
,[更新日付]
,[メーカーコード区分]
) VALUES
(:createDateTime
,:aspitId
,:gyoshaCode
,:makerCode
,:makerPrivateCode
,:commonShohinCode
,:uchiwakeCode
,:userId
,:updateDateTime
,:makerCodeKubun
)
SQL;
        //・キー項目と入力値以外の項目を置換する
        $searchKey = <<<PARTS
,[メーカーコード区分]
PARTS;
        $searchValue = <<<PARTS
,:makerCodeKubun
PARTS;
        $count = 0;
        foreach ($list as $tableName => $column) {
            $replace = $this->getReplacedTableName(self::FDB_TABLE_TYPE_WORK, $tableName);
            //---- 削除SQL発行 ----
            $subSql = str_replace('WM_FDB内訳情報', $replace, $deleteSql);
            //プリペアドステートメント
            $stmt = $this->prepare($subSql);
            $stmt->bindStrValue('createDateTime', $criteria['createDateTime']);
            $stmt->bindStrValue('aspitId', $this->getAspitID());
            $stmt->executeSql();

            //---- 登録SQL発行 ----
            // TODO: プレースホルダに書き換える事！
            $keys = ',' . join(',', array_keys($column));
            $values = ',' . join(',', array_values($column));

            $subSql = str_replace('WM_FDB内訳情報', $replace, $insertSql);
            $subSql = str_replace($searchKey, $keys, $subSql);
            $subSql = str_replace($searchValue, $values, $subSql);
            //・ITFコード毎に発行
            foreach ($uchiwakeCodeList as $uchiwakeCode) {
                //プリペアドステートメント
                $stmt = $this->prepare($subSql);
                $stmt->bindStrValue('createDateTime', $createDateTime);
                $stmt->bindStrValue('aspitId', $this->getAspitID());
                $stmt->bindIntValue('gyoshaCode', $criteria['gyoshaCode']);
                $stmt->bindStrValue('makerCode', $makerCode);
                $stmt->bindStrValue('makerPrivateCode', $makerPrivateCode);
                $stmt->bindStrValue('commonShohinCode', $commonShohinCode);
                $stmt->bindStrValue('uchiwakeCode', $uchiwakeCode);
                $stmt->bindStrValue('userId', $criteria['userId']);
                $stmt->bindStrValue('updateDateTime', $createDateTime);
                //更新処理
                $count += $stmt->executeSql();
            }
        }
        return $count;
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
