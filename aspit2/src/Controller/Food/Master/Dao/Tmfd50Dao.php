<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Master\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Dao\ParameterInfoList;
use App\Common\Enum\Food\ExistsFilter;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitDatabaseUnexpectedException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Item\AspitItem;
use App\Common\Item\PagingItem;


/**
 * 「FC管理マスタ」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 23.6.16  No.72 FC請求の適格請求書対応（s-1017） 新規作成 by 鷺山
 * @version  Rev 24.1.22  V2A9-862 FC請求の適格請求書対応（２次）（s-1264）by 阿部
 */
class Tmfd50Dao extends BaseAspitFoodDao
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

    //region ワークテーブルの操作関連のサンプルメソッド群

    /**
     * ワークテーブル登録処理。
     *
     * @param string $createDateTime [W_FC管理].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function insertWorkTable(string $createDateTime, array $criteria): int
    {
        //事前削除
        $this->deleteWorkTable($createDateTime);
        //INSERT実行
        $rowCount = $this->insertWorkByCriteria($createDateTime, $criteria);
        //行番号の更新
        $this->updateWorkRowNumber($createDateTime);
        return $rowCount;
    }

    /**
     * ワークテーブル事前削除
     *
     * @param string $createDateTime [W_FC管理].[作成日時]
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteWorkTable(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[W_FC管理]
 WHERE [dbo].[W_FC管理].[作成日時] = :createDateTime
 AND [dbo].[W_FC管理].[AspitID] = :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * 検索条件指定によるワークテーブル登録処理。
     *
     * @param string $createDateTime [W_FC管理].[作成日時]
     * @param array  $criteria       検索条件（画面からのリクエストデータ）
     * @return int INSERT件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertWorkByCriteria(string $createDateTime, array $criteria): int
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [W_FC管理] (
 [作成日時]
,[AspitID]
,[FCｼﾞｰ企業CD]
,[FCｼﾞｰ企業名称]
,[設定]
,[行番号]
)
SELECT
 :createDateTime AS 作成日時
,:aspitId AS AspitID
,対象企業.[企業CD] AS [FCｼﾞｰ企業CD]
,[M_企業].[企業略称] AS [FCｼﾞｰ企業名称]
,対象企業.設定
,NULL AS 行番号
 FROM (
   SELECT
    [M_店舗].[FCｵｰﾅｰ企業CD] AS [企業CD]
   ,CASE WHEN EXISTS (SELECT * FROM [M_FC管理2023] WITH(NOLOCK) WHERE [M_FC管理2023].[企業CD] = [M_店舗].[企業CD] AND [M_FC管理2023].[FCｵｰﾅｰ企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]) THEN 1 ELSE 0 END AS 設定
     FROM [M_店舗] WITH(NOLOCK)
    WHERE [M_店舗].[企業CD] = :workComCode_1
      AND [M_店舗].[FCｵｰﾅｰ企業CD] <> 0
   UNION
   SELECT
    [M_店舗].[企業CD]
   ,CASE WHEN EXISTS (SELECT * FROM [M_FC管理2023] WITH(NOLOCK) WHERE [M_FC管理2023].[企業CD] = [M_店舗].[FCｻﾞｰ企業CD] AND [M_FC管理2023].[FCｵｰﾅｰ企業CD] = [M_店舗].[企業CD]) THEN 1 ELSE 0 END AS 設定
     FROM [M_店舗] WITH(NOLOCK)
    WHERE [M_店舗].[FCｻﾞｰ企業CD] = :workComCode_2
 ) AS 対象企業
 LEFT JOIN [M_企業] WITH(NOLOCK)
   ON 対象企業.[企業CD] = [M_企業].[企業CD]
 WHERE 対象企業.[企業CD] BETWEEN :codeFrom AND :codeTo
   AND [M_企業].[企業略称] LIKE :nameLike
SQL;
        $parameterInfoList = new ParameterInfoList();
        $workComCode = $this->getAspitSession()->workComCode();
        $parameterInfoList->addStrValue('createDateTime', $createDateTime);
        $parameterInfoList->addStrValue('aspitId', $this->getAspitID());
        $parameterInfoList->addIntValue('workComCode_1', $workComCode);
        $parameterInfoList->addIntValue('workComCode_2', $workComCode);

        //FCｼﾞｰ企業CD
        $criteria['fcSeeKigyoCodeFrom'] = ctype_digit($criteria['fcSeeKigyoCodeFrom']) ? (int)$criteria['fcSeeKigyoCodeFrom'] : 0;
        $criteria['fcSeeKigyoCodeTo'] = ctype_digit($criteria['fcSeeKigyoCodeTo']) ? (int)$criteria['fcSeeKigyoCodeTo'] : 99999999;
        $parameterInfoList->addIntValue('codeFrom', $criteria['fcSeeKigyoCodeFrom']);
        $parameterInfoList->addIntValue('codeTo', $criteria['fcSeeKigyoCodeTo']);

        //FCｼﾞｰ企業名称
        if ($this->notEmpty($criteria['fcSeeKigyoName'])) {
            $nameLike = $this->formatToFuzzySearch($criteria['fcSeeKigyoName']);
            $parameterInfoList->addStrValue('nameLike', $nameLike);
        } else {
            $sql = str_replace('AND [M_企業].[企業略称] LIKE :nameLike', '', $sql);
        }

        //設定
        switch ($criteria['setting']) {
            case ExistsFilter::NOT_EXISTS:  //設定無しのみ
                $sql .= ' AND 対象企業.設定 = 0';
                break;
            case ExistsFilter::EXISTS:      //設定有りのみ
                $sql .= ' AND 対象企業.設定 = 1';
                break;
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        return $stmt->executeSql();
    }

    /**
     * ワークテーブルの行番号更新処理。
     *
     * @param string $createDateTime [W_FC管理].[作成日時]）
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function updateWorkRowNumber(string $createDateTime)
    {
        //SQL構築
        $sql = <<<SQL
UPDATE [W_FC管理] SET
 [行番号] = TMP.行番号
 FROM
(SELECT
 [W_FC管理].[作成日時]
,[W_FC管理].[AspitID]
,[W_FC管理].[FCｼﾞｰ企業CD]
,ROW_NUMBER() OVER (ORDER BY [W_FC管理].[FCｼﾞｰ企業CD]) AS 行番号
 FROM [W_FC管理]
 WHERE [W_FC管理].[作成日時] = :createDateTime
 AND [W_FC管理].[AspitID] = :aspitId
) AS TMP
 WHERE TMP.[作成日時] = [W_FC管理].[作成日時]
 AND TMP.[AspitID] = [W_FC管理].[AspitID]
 AND TMP.[FCｼﾞｰ企業CD] = [W_FC管理].[FCｼﾞｰ企業CD]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        //更新処理
        $stmt->executeSql();
    }

    /**
     * [W_FC管理]レコード取得処理（ページネーションあり）。
     *
     * @param string     $createDateTime 検索日時
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectSearchMeisai(string $createDateTime, PagingItem $pagingData): PagingItem
    {
        //SQL構築(件数取得)
        $sql = <<<SQL
SELECT
 COUNT(*) AS 件数
 FROM [W_FC管理] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
 AND [AspitID] = :aspitId
 AND [行番号] > 0
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        try {
            //集約結果取得
            $pagingData->total = $stmt->selectCaluculateFirst();
        } catch (AspitNoRecordException $e) {
            throw new AspitDatabaseUnexpectedException();
        }
        if ($pagingData->total === 0) {
            return $pagingData;
        }

        //SQL構築(表示用リスト取得)
        $sql = <<<SQL
SELECT
 [FCｼﾞｰ企業CD]
,[FCｼﾞｰ企業名称]
,CASE WHEN [設定] = 1 THEN N'有' ELSE '' END AS 設定
 FROM [W_FC管理] WITH(NOLOCK)
 WHERE [作成日時] = :createDateTime
   AND [AspitID] = :aspitId
   AND [行番号] BETWEEN :rowNumberFrom AND :rowNumberTo
 ORDER BY [行番号]
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $createDateTime);
        $stmt->bindStrValue('aspitId', $this->getAspitID());
        $stmt->bindIntValue('rowNumberFrom', $pagingData->rowNumberFrom());
        $stmt->bindIntValue('rowNumberTo', $pagingData->rowNumberTo());
        //複数項目取得
        $data = $stmt->selectArrayData();
        $pagingData->data = $data;
        return $pagingData;
    }
    //endregion

    //region FC管理マスタ設定レイヤでの利用を想定したサンプルメソッド群

    /**
     * FC管理の取得処理。
     *
     * [M_FC管理2023]が無ければ、[M_FC管理]を取得。
     *
     * @param string $fcSeeKigyoCode 選択FCｼﾞｰ企業CD
     * @return array FC管理リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFCKanriData(string $fcSeeKigyoCode): array
    {
        $default = [
            '企業CD'                 => $this->getAspitSession()->workComCode(),
            'FCｵｰﾅｰ企業CD'           => $fcSeeKigyoCode,
            '請求書出力単位'         => '0',
            '請求書名称'             => '',
            '請求先郵便番号'         => '',
            '請求先住所１'            => '',
            '請求先住所２'            => '',
            '請求先担当者'           => '',
            '請求先電話番号'         => '',
            '請求先FAX番号'          => '',
            '請求元情報１'            => '',
            '請求元情報２'            => '',
            '請求元情報３'            => '',
            '項目太字ﾌﾗｸﾞ1'          => '0',
            '項目太字ﾌﾗｸﾞ2'          => '0',
            '項目太字ﾌﾗｸﾞ3'          => '0',
            '残高管理区分'           => ExistsFilter::EXISTS,
            '締日'                   => '99',
            '請求ｻｲﾄ'                => '0',
            '入金予定日'             => '99',
            '支払区分'               => '0',
            '振込先銀行CD'           => '0',
            '振込先銀行支店CD'       => '0',
            '預金種別'               => ExistsFilter::ALL,
            '口座番号'               => '',
            '請求書出力方法'         => '1',
            '請求消費税計算方法'     => '1',
            '請求消費税端数処理'     => '1',
            '仕入分消費税計算単位'   => '1',
            '合計端数桁'             => '1',
            '合計端数処理'           => '1',
            '伝票単位'               => '0',
            '合計出力単位_日付'      => '1',
            '合計出力単位_仕入先'    => '2',
            '合計出力単位_店舗'      => '4',
            '改頁条件_仕入先'        => '0',
            '改頁条件_店舗'          => '0',
            '改頁条件_最終計'        => '0',
            '2行目以降のヘッダ表示'  => ExistsFilter::EXISTS,
            'ﾛｲﾔﾘﾃｨ掛率'             => '0',
            'ﾛｲﾔﾘﾃｨ上限金額'         => '',
            'ﾛｲﾔﾘﾃｨ下限金額'         => '',
            'ﾛｲﾔﾘﾃｨ対象月度'         => '0',
            'ﾛｲﾔﾘﾃｨ対象売上'         => '0',
            'ﾛｲﾔﾘﾃｨ端数桁数'         => '1',
            'ﾛｲﾔﾘﾃｨ端数処理区分'     => '1',
            'FC管理2023利用フラグ'   => '1',
            'FC管理2023登録済フラグ' => '0',
        ];

        $result = $this->selectFCKanri($fcSeeKigyoCode, true);
        if ($result) {
            //PHP画面での登録データを返却
            return $result + $default;
        }

        $result = $this->selectFCKanri($fcSeeKigyoCode, false);
        if ($result) {
            //ASP画面での登録データを返却
            return $result + $default;
        }

        //初期値を返却
        return $default;
    }

    /**
     * [M_FC管理2023]、[M_FC管理]の取得処理。
     *
     * @param string $fcSeeKigyoCode 選択FCｼﾞｰ企業CD
     * @param bool   $is2023         [M_FC管理2023]を参照する場合true
     * @return array FC管理リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFCKanri(string $fcSeeKigyoCode, bool $is2023): array
    {
        $sql = <<<SQL
SELECT
 [企業CD]
,[FCｵｰﾅｰ企業CD]
,[請求書出力単位]
,[請求書名称]
,[請求先郵便番号]
,[請求先住所１]
,[請求先住所２]
,[担当者] AS 請求先担当者
,[請求先電話番号]
,[請求先FAX番号]
,[項目１] AS 請求元情報１
,[項目２] AS 請求元情報２
,[項目３] AS 請求元情報３
,[項目太字ﾌﾗｸﾞ1]
,[項目太字ﾌﾗｸﾞ2]
,[項目太字ﾌﾗｸﾞ3]
,[残高管理区分]
,[締日]
,[請求ｻｲﾄ]
,[入金予定日]
,[支払区分]
,[振込先銀行CD]
,[振込先銀行支店CD]
,[預金種別]
,[口座番号]
,[請求書出力方法]
,[請求消費税計算方法]
,[請求消費税端数処理]
,[仕入分消費税計算単位]
,[合計端数桁]
,[合計端数処理]
,[伝票単位]
,[合計出力単位_日付]
,[合計出力単位_仕入先]
,[合計出力単位_店舗]
,[改頁条件_仕入先]
,[改頁条件_店舗]
,[改頁条件_最終計]
,[2行目以降のヘッダ表示]
,[ﾛｲﾔﾘﾃｨ掛率]
,[ﾛｲﾔﾘﾃｨ上限金額]
,[ﾛｲﾔﾘﾃｨ下限金額]
,[ﾛｲﾔﾘﾃｨ対象月度]
,[ﾛｲﾔﾘﾃｨ対象売上]
,[ﾛｲﾔﾘﾃｨ端数桁数]
,[ﾛｲﾔﾘﾃｨ端数処理区分]
,1 AS FC管理2023利用フラグ
,1 AS FC管理2023登録済フラグ
 FROM [M_FC管理2023] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode
 AND [FCｵｰﾅｰ企業CD] = :fcSeeKigyoCode
SQL;
        if (!$is2023) {
            //・旧テーブルに無い項目は取得しない。
            $sql = str_replace(',[請求書出力単位]', '', $sql);
            $sql = str_replace(',[請求書出力方法]', '', $sql);
            $sql = str_replace(',[請求消費税計算方法]', '', $sql);
            $sql = str_replace(',[伝票単位]', '', $sql);
            $sql = str_replace(',[合計出力単位_日付]', '', $sql);
            $sql = str_replace(',[合計出力単位_仕入先]', '', $sql);
            $sql = str_replace(',[合計出力単位_店舗]', '', $sql);
            $sql = str_replace(',[改頁条件_仕入先]', '', $sql);
            $sql = str_replace(',[改頁条件_店舗]', '', $sql);
            $sql = str_replace(',[改頁条件_最終計]', '', $sql);
            $sql = str_replace(',[2行目以降のヘッダ表示]', '', $sql);
            //・残高管理区分の値を反転し、新マスタの値と合わせる。
            $sql = str_replace('[残高管理区分]', 'CASE WHEN [残高管理区分] = 0 THEN 1 ELSE 0 END AS 残高管理区分', $sql);
            //・項目名を新テーブルに合わせる。
            $sql = str_replace('[請求消費税端数処理]', '[消費税端数処理区分] AS 請求消費税端数処理', $sql);
            //M_FC管理.仕入消費税単位は、0:伝票単位 なので画面に合わせる。
            $sql = str_replace('[仕入分消費税計算単位]', 'CASE WHEN [仕入消費税単位] = 0 THEN 2 ELSE 1 END AS 仕入分消費税計算単位', $sql);
            $sql = str_replace('[合計端数桁]', '[合計端数桁数] AS 合計端数桁', $sql);
            $sql = str_replace('[合計端数処理]', '[合計端数処理区分] AS 合計端数処理', $sql);
            //・旧テーブルを参照
            $sql = str_replace('M_FC管理2023', 'M_FC管理', $sql);
            $sql = str_replace('1 AS FC管理2023利用フラグ', '0 AS FC管理2023利用フラグ', $sql);
            $sql = str_replace('1 AS FC管理2023登録済フラグ', '0 AS FC管理2023登録済フラグ', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcSeeKigyoCode', $fcSeeKigyoCode);
        try {
            //１行を[項目名 => 値]形式の１次元配列で読み込む
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //空配列を返却
            return [];
        }
    }

    /**
     * FC個別請求設定の取得処理。
     *
     * [M_FC個別請求設定2023]が無ければ、[M_FC個別請求設定]を取得。
     *
     * @param string $fcSeeKigyoCode 選択FCｼﾞｰ企業CD
     * @return array FC個別請求設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFCSeikyuSettingData(string $fcSeeKigyoCode, string $existFC2023): array
    {
        $default = [];
        for ($idx = 1; $idx <= 10; $idx++) {
            $default[$idx] = [
                '請求内容' => '',
                '請求金額' => '',
                '請求区分' => '0',
                '発生区分' => '0',
                '明細区分' => '0',
                '税率区分' => '0',
            ];
        }

        if ($existFC2023 == '1') {
            $result = $this->selectFCSeikyuSetting($fcSeeKigyoCode, true);
            if ($result) {
                //PHP画面での登録データを返却
                return $result + $default;
            }
        } else {
            $result = $this->selectFCSeikyuSetting($fcSeeKigyoCode, false);
            if ($result) {
                //ASP画面での登録データを返却
                return $result + $default;
            }
        }

        //初期値を返却
        return $default;
    }

    /**
     * [M_FC個別請求設定2023]、[M_FC個別請求設定]の取得処理。
     *
     * @param string $fcSeeKigyoCode 選択FCｼﾞｰ企業CD
     * @param bool   $is2023         [M_FC個別請求設定2023]を参照する場合true
     * @return array FC個別請求設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFCSeikyuSetting(string $fcSeeKigyoCode, bool $is2023): array
    {
        $sql = <<<SQL
SELECT
 [行番号]
,[請求内容]
,[請求金額]
,[請求区分]
,[発生区分]
,[明細区分]
,[税率区分]
 FROM [M_FC個別請求設定2023] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode
 AND [FCｵｰﾅｰ企業CD] = :fcSeeKigyoCode
 ORDER BY [行番号]
SQL;
        if (!$is2023) {
            //旧テーブルを参照
            $sql = str_replace('M_FC個別請求設定2023', 'M_FC個別請求設定', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcSeeKigyoCode', $fcSeeKigyoCode);
        //複数項目取得
        $result = $stmt->selectArrayData();

        //行番号 => 他項目に置き換え
        $list = [];
        foreach ($result as $row) {
            $list[$row['行番号']] = [
                '請求内容' => $row['請求内容'],
                '請求金額' => $row['請求金額'],
                '請求区分' => $row['請求区分'],
                '発生区分' => $row['発生区分'],
                '明細区分' => $row['明細区分'],
                '税率区分' => $row['税率区分'],
            ];
        }
        return $list;
    }

    /**
     * FC課金対象外仕入先の取得処理。
     *
     * [M_FC課金対象外仕入先2023]が無ければ、[M_FC課金対象外仕入先]を取得。
     *
     * @param string $fcSeeKigyoCode 選択FCｼﾞｰ企業CD
     * @return array FC課金対象外仕入先リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFCNotTargetShiiresakiData(string $fcSeeKigyoCode, string $existFC2023): array
    {
        if ($existFC2023 == '1') {
            $result = $this->selectFCNotTargetShiiresaki($fcSeeKigyoCode, true);
            if ($result) {
                //PHP画面での登録データを返却
                return $result;
            }
        } else {
            $result = $this->selectFCNotTargetShiiresaki($fcSeeKigyoCode, false);
            if ($result) {
                //ASP画面での登録データを返却
                return $result;
            }
        }

        //初期値を返却
        return [];
    }

    /**
     * [M_FC課金対象外仕入先2023]、[M_FC課金対象外仕入先]の取得処理。
     *
     * @param string $fcSeeKigyoCode 選択FCｼﾞｰ企業CD
     * @param bool   $is2023         [M_FC課金対象外仕入先2023]を参照する場合true
     * @return array FC課金対象外仕入先リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFCNotTargetShiiresaki(string $fcSeeKigyoCode, bool $is2023): array
    {
        $sql = <<<SQL
SELECT
 [仕入先CD]
 FROM [M_FC課金対象外仕入先2023] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode
 AND [FCｵｰﾅｰ企業CD] = :fcSeeKigyoCode
SQL;
        if (!$is2023) {
            //旧テーブルを参照
            $sql = str_replace('M_FC課金対象外仕入先2023', 'M_FC課金対象外仕入先', $sql);
        }

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcSeeKigyoCode', $fcSeeKigyoCode);
        //１項目の全行取得
        return $stmt->selectFirstCol();
    }

    /**
     * [M_店舗]、[M_FC管理2023_店舗単位]レコード取得処理（ページネーションあり）。
     * @param string     $fcSeeKigyoCode 選択FCｼﾞｰ企業CD
     * @param PagingItem $pagingData     ページネーション用
     * @return PagingItem 検索結果
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectTenpoList(string $fcSeeKigyoCode, PagingItem $pagingData): PagingItem
    {
        //SQL構築
        $sql = <<<SQL
SELECT
     [M_店舗].[店舗CD]
    ,[M_店舗].[店舗名称]
    ,CASE WHEN EXISTS
     (SELECT * FROM [M_FC管理2023_店舗単位] WITH(NOLOCK)
       WHERE [M_FC管理2023_店舗単位].[企業CD] = [M_店舗].[企業CD]
         AND [M_FC管理2023_店舗単位].[FCｵｰﾅｰ企業CD] = [M_店舗].[FCｵｰﾅｰ企業CD]
         AND [M_FC管理2023_店舗単位].[店舗CD] = [M_店舗].[店舗CD]
      UNION
      SELECT * FROM [M_FC管理2023_店舗単位] WITH(NOLOCK)
       WHERE [M_FC管理2023_店舗単位].[企業CD] = [M_店舗].[FCｻﾞｰ企業CD]
         AND [M_FC管理2023_店舗単位].[FCｵｰﾅｰ企業CD] = [M_店舗].[企業CD]
         AND [M_FC管理2023_店舗単位].[店舗CD] = [M_店舗].[店舗CD]
     )
     THEN '有'
     ELSE ''
     END AS 設定
 FROM [M_店舗] WITH(NOLOCK)
WHERE ([M_店舗].[企業CD] = :workComCode_1
  AND [M_店舗].[FCｵｰﾅｰ企業CD] = :fcSeeKigyoCode_1)
  OR ([M_店舗].[FCｻﾞｰ企業CD] = :workComCode_2
  AND [M_店舗].[企業CD] = :fcSeeKigyoCode_2)

SQL;
        $workComCode = $this->getAspitSession()->workComCode();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode_1', $workComCode);
        $stmt->bindIntValue('workComCode_2', $workComCode);
        $stmt->bindIntValue('fcSeeKigyoCode_1', $fcSeeKigyoCode);
        $stmt->bindIntValue('fcSeeKigyoCode_2', $fcSeeKigyoCode);
        //複数項目取得
        return $stmt->selectPageData($pagingData);
    }

    /**
     * [M_FC管理2023_店舗単位]のデータセット処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return array FC管理リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFCKanri2023TenpoData(array $requestData): array
    {
        $fcSeeKigyoCode = $requestData['fcSeeKigyoCode'];
        $tenpoCode = $requestData['tenpoCode'];

        $fcKanriList = $this->selectFCKanriFcTenpoConfig($fcSeeKigyoCode, $tenpoCode);

        if (!$fcKanriList) {
            //[M_FC管理2023_店舗単位]が取得できない場合の初期値を設定
            $fcKanriList = [
                '企業CD'                 => $this->getAspitSession()->workComCode(),
                'FCｵｰﾅｰ企業CD'           => $requestData['fcSeeKigyoCode'],
                '店舗CD'                 => $requestData['tenpoCode'],
                '請求書情報設定使用区分' => '0',
                'ﾛｲﾔﾘﾃｨ設定使用区分'     => '0',
                '個別請求設定使用区分'   => '0',
                '新規登録フラグ'         => '1',
            ];
        }
        if ($fcKanriList['請求書情報設定使用区分'] == 0) {
            //[請求書情報設定使用区分]＝0:企業設定を使用する の場合、FC管理マスタメンテレイヤの入力値を請求書情報設定の初期値としてセット
            $fcKanriList = array_merge($fcKanriList, [
                '請求書名称'     => $requestData['seikyuName'],
                '請求先郵便番号' => $requestData['seikyuSakiPostalCode'],
                '請求先住所１'    => $requestData['seikyuSakiAddress1'],
                '請求先住所２'    => $requestData['seikyuSakiAddress2'],
                '請求先担当者'   => $requestData['seikyuSakiStaff'],
                '請求先電話番号' => $requestData['seikyuSakiTel'],
                '請求先FAX番号'  => $requestData['seikyuSakiFax'],
            ]);
        }
        if ($fcKanriList['ﾛｲﾔﾘﾃｨ設定使用区分'] == 0) {
            //[ﾛｲﾔﾘﾃｨ設定使用区分]が0:企業設定を使用する の場合、FC管理マスタメンテレイヤの入力値をロイヤリティ設定の初期値としてセット
            $fcKanriList = array_merge($fcKanriList, [
                'ﾛｲﾔﾘﾃｨ掛率'         => $requestData['royaltyRate'],
                'ﾛｲﾔﾘﾃｨ上限金額'     => $requestData['royaltyMaxKingaku'],
                'ﾛｲﾔﾘﾃｨ下限金額'     => $requestData['royaltyMinKingaku'],
                'ﾛｲﾔﾘﾃｨ対象月度'     => $requestData['royaltyGetsudo'],
                'ﾛｲﾔﾘﾃｨ対象売上'     => $requestData['royaltyUriage'],
                'ﾛｲﾔﾘﾃｨ端数桁数'     => $requestData['royaltyHasuDigit'],
                'ﾛｲﾔﾘﾃｨ端数処理区分' => $requestData['royaltyHasuShori'],
            ]);
        }
        return $fcKanriList;
    }


    /**
     * [M_FC管理2023_店舗単位]の取得処理。
     *
     * @param string $fcSeeKigyoCode 選択FCｼﾞｰ企業CD
     * @param string $tenpoCode      選択店舗CD
     * @return array FC管理リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFCKanriFcTenpoConfig(string $fcSeeKigyoCode, string $tenpoCode): array
    {
        $sql = <<<SQL
SELECT
 [企業CD]
,[FCｵｰﾅｰ企業CD]
,[店舗CD]
,[請求書情報設定使用区分]
,[請求書名称]
,[請求先郵便番号]
,[請求先住所１]
,[請求先住所２]
,[担当者] AS 請求先担当者
,[請求先電話番号]
,[請求先FAX番号]
,[ﾛｲﾔﾘﾃｨ設定使用区分]
,[ﾛｲﾔﾘﾃｨ掛率]
,[ﾛｲﾔﾘﾃｨ上限金額]
,[ﾛｲﾔﾘﾃｨ下限金額]
,[ﾛｲﾔﾘﾃｨ対象月度]
,[ﾛｲﾔﾘﾃｨ対象売上]
,[ﾛｲﾔﾘﾃｨ端数桁数]
,[ﾛｲﾔﾘﾃｨ端数処理区分]
,[個別請求設定使用区分]
 FROM [M_FC管理2023_店舗単位] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode
 AND [FCｵｰﾅｰ企業CD] = :fcSeeKigyoCode
 AND [店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcSeeKigyoCode', $fcSeeKigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        try {
            //１行を[項目名 => 値]形式の１次元配列で読み込む
            return $stmt->selectFirstRow();
        } catch (AspitNoRecordException $e) {
            //空配列を返却
            return [];
        }
    }

    /**
     * [M_FC個別請求設定2023_店舗単位]の取得処理。
     *
     * @param array $requestData 画面からのリクエストデータ
     * @param array $fcKanriList FC管理リスト
     * @return array FC個別請求設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectFCSeikyuSetting2023TenpoData(array $requestData, array $fcKanriList): array
    {
        $fcSeeKigyoCode = $requestData['fcSeeKigyoCode'];
        $tenpoCode = $requestData['tenpoCode'];
        $fcSeikyuSettingList = [];
        $default = [];
        for ($idx = 1; $idx <= 10; $idx++) {
            $default[$idx] = [
                '請求内容' => '',
                '請求金額' => '',
                '請求区分' => '0',
                '発生区分' => '0',
                '明細区分' => '0',
                '税率区分' => '0',
            ];
        }

        if ($fcKanriList['個別請求設定使用区分'] == 1) {
            //[M_FC管理2023_店舗単位].[個別請求設定使用区分]が1:店舗設定を使用する の場合のみ店舗単位の個別請求データ取得の必要あり
            $fcSeikyuSettingList = $this->selectFCSeikyuSettingFcTenpoConfig($fcSeeKigyoCode, $tenpoCode);
        }

        if ($fcKanriList['個別請求設定使用区分'] == 0 || !$fcSeikyuSettingList) {
            //[M_FC管理2023_店舗単位].[個別請求設定使用区分]が0:企業設定を使用する の場合、FC管理マスタメンテレイヤの入力値を個別請求設定の初期値としてセット
            for ($idx = 1; $idx <= 10; $idx++) {
                $defaultFcSeikyuSettingList[$idx] = [
                    '請求内容' => $requestData['columnName_' . $idx],
                    '請求金額' => str_replace(',', '', $requestData['kingaku_' . $idx]),
                    '請求区分' => $requestData['seikyuKubun_' . $idx],
                    //発生区分=0：店舗/日、2：店舗/月
                    '発生区分' => $requestData['occurUnit_' . $idx],
                    '明細区分' => $requestData['meisaiKubun_' . $idx],
                    '税率区分' => $requestData['taxRateKubun_' . $idx],
                ];
            }
            $fcSeikyuSettingList = $defaultFcSeikyuSettingList;
        }
        return $fcSeikyuSettingList + $default;
    }

    /**
     * [M_FC個別請求設定2023]、[M_FC個別請求設定]の取得処理。
     *
     * @param string $fcSeeKigyoCode 選択FCｼﾞｰ企業CD
     * @param string $tenpoCode      選択店舗CD
     * @return array FC個別請求設定リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function selectFCSeikyuSettingFcTenpoConfig(string $fcSeeKigyoCode, string $tenpoCode): array
    {
        $sql = <<<SQL
SELECT
 [行番号]
,[請求内容]
,[請求金額]
,[請求区分]
,[発生区分]
,[明細区分]
,[税率区分]
 FROM [M_FC個別請求設定2023_店舗単位] WITH(NOLOCK)
 WHERE [企業CD] = :workComCode
 AND [FCｵｰﾅｰ企業CD] = :fcSeeKigyoCode
 AND [店舗CD] = :tenpoCode
 ORDER BY [行番号]
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcSeeKigyoCode', $fcSeeKigyoCode);
        $stmt->bindIntValue('tenpoCode', $tenpoCode);
        //複数項目取得
        $result = $stmt->selectArrayData();

        //行番号をキーとした配列に変換
        return array_reduce($result, function (array $carry, array $row) {
            $carry[$row['行番号']] = $row;
            return $carry;
        }, []);

    }

    /**
     * 対象仕入先リストの取得処理。
     *
     * @param string $fcSeeKigyoCode 選択FCｼﾞｰ企業CD
     * @return array 対象仕入先リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectShiiresakiList(string $fcSeeKigyoCode): array
    {
        //SQL構築
        $sql = <<<SQL
SELECT DISTINCT
 店舗仕入先選択.[仕入先CD]
,[M_仕入先].[仕入先名称]
 FROM (
   SELECT
    [M_店舗].[企業CD]
   ,[M_店舗].[FCｵｰﾅｰ企業CD]
   ,[M_店舗仕入先選択].[仕入先CD]
    FROM [M_店舗] WITH(NOLOCK)
    INNER JOIN [M_店舗仕入先選択] WITH(NOLOCK)
      ON [M_店舗仕入先選択].[企業CD] = [M_店舗].[企業CD]
      AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]
    WHERE [M_店舗].[企業CD] = :workComCode_1
      AND [M_店舗].[FCｵｰﾅｰ企業CD] <> 0
      AND [M_店舗].[FCｵｰﾅｰ企業CD] = :fcSeeKigyoCode_1
    UNION
    SELECT
    [M_店舗].[FCｻﾞｰ企業CD] AS [企業CD]
    ,[M_店舗].[企業CD] AS [FCｵｰﾅｰ企業CD]
    ,[M_店舗仕入先選択].[仕入先CD]
    FROM [M_店舗] WITH(NOLOCK)
    INNER JOIN [M_店舗仕入先選択] WITH(NOLOCK)
      ON [M_店舗仕入先選択].[企業CD] = [M_店舗].[企業CD]
      AND [M_店舗仕入先選択].[店舗CD] = [M_店舗].[店舗CD]
      WHERE [M_店舗].[FCｻﾞｰ企業CD] = :workComCode_2
      AND [M_店舗].[企業CD] = :fcSeeKigyoCode_2
 ) AS 店舗仕入先選択
 LEFT JOIN [M_仕入先] WITH(NOLOCK)
   ON 店舗仕入先選択.[仕入先CD] = [M_仕入先].[仕入先CD]
SQL;
        $workComCode = $this->getAspitSession()->workComCode();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode_1', $workComCode);
        $stmt->bindIntValue('workComCode_2', $workComCode);
        $stmt->bindIntValue('fcSeeKigyoCode_1', $fcSeeKigyoCode);
        $stmt->bindIntValue('fcSeeKigyoCode_2', $fcSeeKigyoCode);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    /**
     * 選択課金対象仕入先の[M_企業仕入先]取得処理。
     *
     * @param string $fcSeeKigyoCode     選択FCｼﾞｰ企業CD
     * @param string $shiiresakiCodeList 選択仕入先CDリスト(カンマ区切り）
     * @return array 課金対象仕入先リスト
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function selectKigyoShiiresaki(string $fcSeeKigyoCode, string $shiiresakiCodeList): array
    {
        if (!$shiiresakiCodeList) {
            //指定なしの場合、処理しない
            return [];
        }

        $sql = <<<SQL
SELECT
 [M_企業仕入先].[消費税計算方法区分]
,[M_企業仕入先].[消費税端数処理区分]
,[M_企業仕入先].[消費税計算区分]
 FROM [M_企業仕入先] WITH(NOLOCK)
 WHERE [M_企業仕入先].[企業CD] = :fcSeeKigyoCode
   AND [M_企業仕入先].[仕入先CD] IN (:shiiresakiCode)
SQL;
        $parameterInfoList = new ParameterInfoList();
        $parameterInfoList->addIntValue('fcSeeKigyoCode', $fcSeeKigyoCode);
        $list = explode(',', $shiiresakiCodeList);
        $valuesList = [];
        foreach ($list as $key => $code) {
            $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
            $valuesList[] = ":shiiresakiCode_$suffix";
            $parameterInfoList->addIntValue("shiiresakiCode_$suffix", $code);
        }
        $sql = str_replace(":shiiresakiCode", implode(',', $valuesList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //複数項目取得
        return $stmt->selectArrayData();
    }

    //endregion

    //region updateメソッドでの利用を想定したサンプルメソッド

    /**
     * [M_FC管理2023]のレコード更新・登録処理。
     *
     * @param array  $requestData    リクエストデータ
     * @param string $updateDateTime [M_FC管理2023].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateFCKanri(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [M_FC管理2023] USING
(SELECT
 :workComCode AS 企業CD
,:fcOwnerKigyoCode AS FCｵｰﾅｰ企業CD
,:seikyuName AS 請求書名称
,:seikyuSakiPostalCode AS 請求先郵便番号
,:seikyuSakiAddress1 AS 請求先住所１
,:seikyuSakiAddress2 AS 請求先住所２
,:seikyuSakiStaff AS 担当者
,:seikyuSakiTel AS 請求先電話番号
,:seikyuSakiFax AS 請求先FAX番号
,:seikyuMotoInfo1 AS 項目１
,:seikyuMotoInfo2 AS 項目２
,:seikyuMotoInfo3 AS 項目３
,:seikyuMotoInfoCheckbox1 AS 項目太字ﾌﾗｸﾞ1
,:seikyuMotoInfoCheckbox2 AS 項目太字ﾌﾗｸﾞ2
,:seikyuMotoInfoCheckbox3 AS 項目太字ﾌﾗｸﾞ3
,:balanceKanri AS 残高管理区分
,:shimeDay AS 締日
,:seikyuSite AS 請求ｻｲﾄ
,:paymentDaySelect AS 入金予定日
,:paymentDayRadio AS 支払区分
,:bank AS 振込先銀行CD
,:bankBranch AS 振込先銀行支店CD
,:depositType AS 預金種別
,:accountNumber AS 口座番号
,:outputType AS 請求書出力方法
,:taxCalculateMethod AS 請求消費税計算方法
,:hasuShori AS 請求消費税端数処理
,:taxCalculateUnit AS 仕入分消費税計算単位
,:sumHasuDigit AS 合計端数桁
,:sumHasuShori AS 合計端数処理
,:slipUnit AS 伝票単位
,:sumOutputUnit_date AS 合計出力単位_日付
,:sumOutputUnit_shiiresaki AS 合計出力単位_仕入先
,:sumOutputUnit_tenpo AS 合計出力単位_店舗
,:pageBreak_shiiresaki AS 改頁条件_仕入先
,:pageBreak_tenpo AS 改頁条件_店舗
,:pageBreak_total AS 改頁条件_最終計
,:headerDisplay AS 二行目以降のヘッダ表示
,:royaltyRate AS ﾛｲﾔﾘﾃｨ掛率
,:royaltyMaxKingaku AS ﾛｲﾔﾘﾃｨ上限金額
,:royaltyMinKingaku AS ﾛｲﾔﾘﾃｨ下限金額
,:royaltyGetsudo AS ﾛｲﾔﾘﾃｨ対象月度
,:royaltyUriage AS ﾛｲﾔﾘﾃｨ対象売上
,:royaltyHasuDigit AS ﾛｲﾔﾘﾃｨ端数桁数
,:royaltyHasuShori AS ﾛｲﾔﾘﾃｨ端数処理区分
,:userId AS ﾕｰｻﾞID
,:updateDateTime AS 更新日付
,:seikyuOutputUnit AS 請求書出力単位
) AS TMP
 ON TMP.[企業CD] = [M_FC管理2023].[企業CD]
 AND TMP.[FCｵｰﾅｰ企業CD] = [M_FC管理2023].[FCｵｰﾅｰ企業CD]
 WHEN MATCHED THEN
 UPDATE SET
 [請求書名称] = TMP.[請求書名称]
,[請求先郵便番号] = TMP.[請求先郵便番号]
,[請求先住所１] = TMP.[請求先住所１]
,[請求先住所２] = TMP.[請求先住所２]
,[担当者] = TMP.[担当者]
,[請求先電話番号] = TMP.[請求先電話番号]
,[請求先FAX番号] = TMP.[請求先FAX番号]
,[項目１] = TMP.[項目１]
,[項目２] = TMP.[項目２]
,[項目３] = TMP.[項目３]
,[項目太字ﾌﾗｸﾞ1] = TMP.[項目太字ﾌﾗｸﾞ1]
,[項目太字ﾌﾗｸﾞ2] = TMP.[項目太字ﾌﾗｸﾞ2]
,[項目太字ﾌﾗｸﾞ3] = TMP.[項目太字ﾌﾗｸﾞ3]
,[残高管理区分] = TMP.[残高管理区分]
,[締日] = TMP.[締日]
,[請求ｻｲﾄ] = TMP.[請求ｻｲﾄ]
,[入金予定日] = TMP.[入金予定日]
,[支払区分] = TMP.[支払区分]
,[振込先銀行CD] = TMP.[振込先銀行CD]
,[振込先銀行支店CD] = TMP.[振込先銀行支店CD]
,[預金種別] = TMP.[預金種別]
,[口座番号] = TMP.[口座番号]
,[請求書出力方法] = TMP.[請求書出力方法]
,[請求消費税計算方法] = TMP.[請求消費税計算方法]
,[請求消費税端数処理] = TMP.[請求消費税端数処理]
,[仕入分消費税計算単位] = TMP.[仕入分消費税計算単位]
,[合計端数桁] = TMP.[合計端数桁]
,[合計端数処理] = TMP.[合計端数処理]
,[伝票単位] = TMP.[伝票単位]
,[合計出力単位_日付] = TMP.[合計出力単位_日付]
,[合計出力単位_仕入先] = TMP.[合計出力単位_仕入先]
,[合計出力単位_店舗] = TMP.[合計出力単位_店舗]
,[改頁条件_仕入先] = TMP.[改頁条件_仕入先]
,[改頁条件_店舗] = TMP.[改頁条件_店舗]
,[改頁条件_最終計] = TMP.[改頁条件_最終計]
,[2行目以降のヘッダ表示] = TMP.[二行目以降のヘッダ表示]
,[ﾛｲﾔﾘﾃｨ掛率] = TMP.[ﾛｲﾔﾘﾃｨ掛率]
,[ﾛｲﾔﾘﾃｨ上限金額] = TMP.[ﾛｲﾔﾘﾃｨ上限金額]
,[ﾛｲﾔﾘﾃｨ下限金額] = TMP.[ﾛｲﾔﾘﾃｨ下限金額]
,[ﾛｲﾔﾘﾃｨ対象月度] = TMP.[ﾛｲﾔﾘﾃｨ対象月度]
,[ﾛｲﾔﾘﾃｨ対象売上] = TMP.[ﾛｲﾔﾘﾃｨ対象売上]
,[ﾛｲﾔﾘﾃｨ端数桁数] = TMP.[ﾛｲﾔﾘﾃｨ端数桁数]
,[ﾛｲﾔﾘﾃｨ端数処理区分] = TMP.[ﾛｲﾔﾘﾃｨ端数処理区分]
,[ﾕｰｻﾞID] = TMP.[ﾕｰｻﾞID]
,[更新日付] = TMP.[更新日付]
,[請求書出力単位] = TMP.[請求書出力単位]
 WHEN NOT MATCHED THEN
 INSERT
([企業CD]
,[FCｵｰﾅｰ企業CD]
,[請求書名称]
,[請求先郵便番号]
,[請求先住所１]
,[請求先住所２]
,[担当者]
,[請求先電話番号]
,[請求先FAX番号]
,[項目１]
,[項目２]
,[項目３]
,[項目太字ﾌﾗｸﾞ1]
,[項目太字ﾌﾗｸﾞ2]
,[項目太字ﾌﾗｸﾞ3]
,[残高管理区分]
,[締日]
,[請求ｻｲﾄ]
,[入金予定日]
,[支払区分]
,[振込先銀行CD]
,[振込先銀行支店CD]
,[預金種別]
,[口座番号]
,[請求書出力方法]
,[請求消費税計算方法]
,[請求消費税端数処理]
,[仕入分消費税計算単位]
,[合計端数桁]
,[合計端数処理]
,[伝票単位]
,[合計出力単位_日付]
,[合計出力単位_仕入先]
,[合計出力単位_店舗]
,[改頁条件_仕入先]
,[改頁条件_店舗]
,[改頁条件_最終計]
,[2行目以降のヘッダ表示]
,[ﾛｲﾔﾘﾃｨ掛率]
,[ﾛｲﾔﾘﾃｨ上限金額]
,[ﾛｲﾔﾘﾃｨ下限金額]
,[ﾛｲﾔﾘﾃｨ対象月度]
,[ﾛｲﾔﾘﾃｨ対象売上]
,[ﾛｲﾔﾘﾃｨ端数桁数]
,[ﾛｲﾔﾘﾃｨ端数処理区分]
,[ﾕｰｻﾞID]
,[更新日付]
,[請求書出力単位]
)
 VALUES
(TMP.[企業CD]
,TMP.[FCｵｰﾅｰ企業CD]
,TMP.[請求書名称]
,TMP.[請求先郵便番号]
,TMP.[請求先住所１]
,TMP.[請求先住所２]
,TMP.[担当者]
,TMP.[請求先電話番号]
,TMP.[請求先FAX番号]
,TMP.[項目１]
,TMP.[項目２]
,TMP.[項目３]
,TMP.[項目太字ﾌﾗｸﾞ1]
,TMP.[項目太字ﾌﾗｸﾞ2]
,TMP.[項目太字ﾌﾗｸﾞ3]
,TMP.[残高管理区分]
,TMP.[締日]
,TMP.[請求ｻｲﾄ]
,TMP.[入金予定日]
,TMP.[支払区分]
,TMP.[振込先銀行CD]
,TMP.[振込先銀行支店CD]
,TMP.[預金種別]
,TMP.[口座番号]
,TMP.[請求書出力方法]
,TMP.[請求消費税計算方法]
,TMP.[請求消費税端数処理]
,TMP.[仕入分消費税計算単位]
,TMP.[合計端数桁]
,TMP.[合計端数処理]
,TMP.[伝票単位]
,TMP.[合計出力単位_日付]
,TMP.[合計出力単位_仕入先]
,TMP.[合計出力単位_店舗]
,TMP.[改頁条件_仕入先]
,TMP.[改頁条件_店舗]
,TMP.[改頁条件_最終計]
,TMP.[二行目以降のヘッダ表示]
,TMP.[ﾛｲﾔﾘﾃｨ掛率]
,TMP.[ﾛｲﾔﾘﾃｨ上限金額]
,TMP.[ﾛｲﾔﾘﾃｨ下限金額]
,TMP.[ﾛｲﾔﾘﾃｨ対象月度]
,TMP.[ﾛｲﾔﾘﾃｨ対象売上]
,TMP.[ﾛｲﾔﾘﾃｨ端数桁数]
,TMP.[ﾛｲﾔﾘﾃｨ端数処理区分]
,TMP.[ﾕｰｻﾞID]
,TMP.[更新日付]
,TMP.[請求書出力単位]
);
SQL;
        //金額のカンマ除去、数値チェック
        $kingaku = str_replace(',', '', $requestData['royaltyMaxKingaku']);
        $requestData['royaltyMaxKingaku'] = ctype_digit($kingaku) ? (int)$kingaku : 0;
        $kingaku = str_replace(',', '', $requestData['royaltyMinKingaku']);
        $requestData['royaltyMinKingaku'] = ctype_digit($kingaku) ? (int)$kingaku : 0;

        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('fcOwnerKigyoCode', $requestData['fcOwnerKigyoCode']);
        $stmt->bindStrValue('seikyuName', $requestData['seikyuName']);
        $stmt->bindStrValue('seikyuSakiPostalCode', $requestData['seikyuSakiPostalCode']);
        $stmt->bindStrValue('seikyuSakiAddress1', $requestData['seikyuSakiAddress1']);
        $stmt->bindStrValue('seikyuSakiAddress2', $requestData['seikyuSakiAddress2']);
        $stmt->bindStrValue('seikyuSakiStaff', $requestData['seikyuSakiStaff']);
        $stmt->bindStrValue('seikyuSakiTel', $requestData['seikyuSakiTel']);
        $stmt->bindStrValue('seikyuSakiFax', $requestData['seikyuSakiFax']);
        $stmt->bindStrValue('seikyuMotoInfo1', $requestData['seikyuMotoInfo1']);
        $stmt->bindStrValue('seikyuMotoInfo2', $requestData['seikyuMotoInfo2']);
        $stmt->bindStrValue('seikyuMotoInfo3', $requestData['seikyuMotoInfo3']);
        $stmt->bindIntValue('seikyuMotoInfoCheckbox1', $requestData['seikyuMotoInfoCheckbox1']);
        $stmt->bindIntValue('seikyuMotoInfoCheckbox2', $requestData['seikyuMotoInfoCheckbox2']);
        $stmt->bindIntValue('seikyuMotoInfoCheckbox3', $requestData['seikyuMotoInfoCheckbox3']);
        $stmt->bindIntValue('balanceKanri', $requestData['balanceKanri']);
        $stmt->bindIntValue('shimeDay', $requestData['shimeDay']);
        $stmt->bindIntValue('seikyuSite', $requestData['seikyuSite']);
        $stmt->bindIntValue('paymentDaySelect', $requestData['paymentDaySelect']);
        $stmt->bindIntValue('paymentDayRadio', $requestData['paymentDayRadio']);
        $stmt->bindIntValue('bank', $requestData['bank']);
        $stmt->bindIntValue('bankBranch', $requestData['bankBranch']);
        $stmt->bindIntValue('depositType', $requestData['depositType']);
        $stmt->bindStrValue('accountNumber', $requestData['accountNumber']);
        $stmt->bindIntValue('outputType', $requestData['outputType']);
        $stmt->bindIntValue('taxCalculateMethod', $requestData['taxCalculateMethod']);
        $stmt->bindIntValue('hasuShori', $requestData['hasuShori']);
        $stmt->bindIntValue('taxCalculateUnit', $requestData['taxCalculateUnit']);
        $stmt->bindIntValue('sumHasuDigit', $requestData['sumHasuDigit']);
        $stmt->bindIntValue('sumHasuShori', $requestData['sumHasuShori']);
        $stmt->bindIntValue('slipUnit', $requestData['slipUnit']);
        $stmt->bindIntValue('sumOutputUnit_date', $requestData['sumOutputUnit_date']);
        $stmt->bindIntValue('sumOutputUnit_shiiresaki', $requestData['sumOutputUnit_shiiresaki']);
        $stmt->bindIntValue('sumOutputUnit_tenpo', $requestData['sumOutputUnit_tenpo']);
        $stmt->bindIntValue('pageBreak_shiiresaki', $requestData['pageBreak_shiiresaki']);
        $stmt->bindIntValue('pageBreak_tenpo', $requestData['pageBreak_tenpo']);
        $stmt->bindIntValue('pageBreak_total', $requestData['pageBreak_total']);
        $stmt->bindIntValue('headerDisplay', $requestData['headerDisplay']);
        $stmt->bindDecValue('royaltyRate', $requestData['royaltyRate']);
        $stmt->bindIntValue('royaltyMaxKingaku', $requestData['royaltyMaxKingaku']);
        $stmt->bindIntValue('royaltyMinKingaku', $requestData['royaltyMinKingaku']);
        $stmt->bindIntValue('royaltyGetsudo', $requestData['royaltyGetsudo']);
        $stmt->bindIntValue('royaltyUriage', $requestData['royaltyUriage']);
        $stmt->bindIntValue('royaltyHasuDigit', $requestData['royaltyHasuDigit']);
        $stmt->bindIntValue('royaltyHasuShori', $requestData['royaltyHasuShori']);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        $stmt->bindIntValue('seikyuOutputUnit', $requestData['seikyuOutputUnit']);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [M_FC管理2023_店舗単位]のレコード更新・登録処理。
     *
     * @param array  $requestData    リクエストデータ
     * @param string $updateDateTime [M_FC管理2023_店舗単位].[更新日付]
     * @return int
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateFCKanriFcTenpoConfig(array $requestData, string $updateDateTime): int
    {
        //SQL構築
        $sql = <<<SQL
MERGE INTO [M_FC管理2023_店舗単位]
    USING (
        SELECT
            :workComCode AS 企業CD
            , :fcOwnerKigyoCode AS FCｵｰﾅｰ企業CD
            , :tenpoCode AS 店舗CD
            , :seikyuInfoUseOptions AS 請求書情報設定使用区分
            , :seikyuName AS 請求書名称
            , :seikyuSakiPostalCode AS 請求先郵便番号
            , :seikyuSakiAddress1 AS 請求先住所１
            , :seikyuSakiAddress2 AS 請求先住所２
            , :seikyuSakiStaff AS 担当者
            , :seikyuSakiTel AS 請求先電話番号
            , :seikyuSakiFax AS 請求先FAX番号
            , :royaltyUseOptions AS ﾛｲﾔﾘﾃｨ設定使用区分
            , :royaltyRate AS ﾛｲﾔﾘﾃｨ掛率
            , :royaltyMaxKingaku AS ﾛｲﾔﾘﾃｨ上限金額
            , :royaltyMinKingaku AS ﾛｲﾔﾘﾃｨ下限金額
            , :royaltyGetsudo AS ﾛｲﾔﾘﾃｨ対象月度
            , :royaltyUriage AS ﾛｲﾔﾘﾃｨ対象売上
            , :royaltyHasuDigit AS ﾛｲﾔﾘﾃｨ端数桁数
            , :royaltyHasuShori AS ﾛｲﾔﾘﾃｨ端数処理区分
            , :eachSeikyuSettingUseOptions AS 個別請求設定使用区分
            , :userId AS ﾕｰｻﾞID
            , :updateDateTime AS 更新日付
    ) AS TMP
        ON TMP.[企業CD] = [M_FC管理2023_店舗単位].[企業CD]
        AND TMP.[FCｵｰﾅｰ企業CD] = [M_FC管理2023_店舗単位].[FCｵｰﾅｰ企業CD]
        AND TMP.[店舗CD] = [M_FC管理2023_店舗単位].[店舗CD]
WHEN MATCHED THEN
UPDATE SET
      [請求書情報設定使用区分] = TMP.[請求書情報設定使用区分]
    , [請求書名称] = TMP.[請求書名称]
    , [請求先郵便番号] = TMP.[請求先郵便番号]
    , [請求先住所１] = TMP.[請求先住所１]
    , [請求先住所２] = TMP.[請求先住所２]
    , [担当者] = TMP.[担当者]
    , [請求先電話番号] = TMP.[請求先電話番号]
    , [請求先FAX番号] = TMP.[請求先FAX番号]
    , [ﾛｲﾔﾘﾃｨ設定使用区分] = TMP.[ﾛｲﾔﾘﾃｨ設定使用区分]
    , [ﾛｲﾔﾘﾃｨ掛率] = TMP.[ﾛｲﾔﾘﾃｨ掛率]
    , [ﾛｲﾔﾘﾃｨ上限金額] = TMP.[ﾛｲﾔﾘﾃｨ上限金額]
    , [ﾛｲﾔﾘﾃｨ下限金額] = TMP.[ﾛｲﾔﾘﾃｨ下限金額]
    , [ﾛｲﾔﾘﾃｨ対象月度] = TMP.[ﾛｲﾔﾘﾃｨ対象月度]
    , [ﾛｲﾔﾘﾃｨ対象売上] = TMP.[ﾛｲﾔﾘﾃｨ対象売上]
    , [ﾛｲﾔﾘﾃｨ端数桁数] = TMP.[ﾛｲﾔﾘﾃｨ端数桁数]
    , [ﾛｲﾔﾘﾃｨ端数処理区分] = TMP.[ﾛｲﾔﾘﾃｨ端数処理区分]
    , [個別請求設定使用区分] = TMP.[個別請求設定使用区分]
    , [ﾕｰｻﾞID] = TMP.[ﾕｰｻﾞID]
    , [更新日付] = TMP.[更新日付]
WHEN NOT MATCHED THEN
INSERT (
    [企業CD]
    , [FCｵｰﾅｰ企業CD]
    , [店舗CD]
    , [請求書情報設定使用区分]
    , [請求書名称]
    , [請求先郵便番号]
    , [請求先住所１]
    , [請求先住所２]
    , [担当者]
    , [請求先電話番号]
    , [請求先FAX番号]
    , [ﾛｲﾔﾘﾃｨ設定使用区分]
    , [ﾛｲﾔﾘﾃｨ掛率]
    , [ﾛｲﾔﾘﾃｨ上限金額]
    , [ﾛｲﾔﾘﾃｨ下限金額]
    , [ﾛｲﾔﾘﾃｨ対象月度]
    , [ﾛｲﾔﾘﾃｨ対象売上]
    , [ﾛｲﾔﾘﾃｨ端数桁数]
    , [ﾛｲﾔﾘﾃｨ端数処理区分]
    , [個別請求設定使用区分]
    , [ﾕｰｻﾞID]
    , [更新日付]
)
VALUES (
    TMP.[企業CD]
    , TMP.[FCｵｰﾅｰ企業CD]
    , TMP.[店舗CD]
    , TMP.[請求書情報設定使用区分]
    , TMP.[請求書名称]
    , TMP.[請求先郵便番号]
    , TMP.[請求先住所１]
    , TMP.[請求先住所２]
    , TMP.[担当者]
    , TMP.[請求先電話番号]
    , TMP.[請求先FAX番号]
    , TMP.[ﾛｲﾔﾘﾃｨ設定使用区分]
    , TMP.[ﾛｲﾔﾘﾃｨ掛率]
    , TMP.[ﾛｲﾔﾘﾃｨ上限金額]
    , TMP.[ﾛｲﾔﾘﾃｨ下限金額]
    , TMP.[ﾛｲﾔﾘﾃｨ対象月度]
    , TMP.[ﾛｲﾔﾘﾃｨ対象売上]
    , TMP.[ﾛｲﾔﾘﾃｨ端数桁数]
    , TMP.[ﾛｲﾔﾘﾃｨ端数処理区分]
    , TMP.[個別請求設定使用区分]
    , TMP.[ﾕｰｻﾞID]
    , TMP.[更新日付]
);
SQL;
        //金額のカンマ除去、数値チェック
        $kingaku = str_replace(',', '', $requestData['royaltyMaxKingaku']);
        $requestData['royaltyMaxKingaku'] = ctype_digit($kingaku) ? (int)$kingaku : 0;
        $kingaku = str_replace(',', '', $requestData['royaltyMinKingaku']);
        $requestData['royaltyMinKingaku'] = ctype_digit($kingaku) ? (int)$kingaku : 0;

        $aspitSession = $this->getAspitSession();
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $aspitSession->workComCode());
        $stmt->bindIntValue('fcOwnerKigyoCode', $requestData['fcOwnerKigyoCode']);
        $stmt->bindStrValue('tenpoCode', $requestData['tenpoCode']);
        $stmt->bindIntValue('seikyuInfoUseOptions', $requestData['seikyuInfoUseOptions']);
        if ($requestData['seikyuInfoUseOptions'] == "1") {
            //請求書情報設定使用区分=店舗設定を使用するの場合
            $stmt->bindStrValue('seikyuName', $requestData['seikyuName']);
            $stmt->bindStrValue('seikyuSakiPostalCode', $requestData['seikyuSakiPostalCode']);
            $stmt->bindStrValue('seikyuSakiAddress1', $requestData['seikyuSakiAddress1']);
            $stmt->bindStrValue('seikyuSakiAddress2', $requestData['seikyuSakiAddress2']);
            $stmt->bindStrValue('seikyuSakiStaff', $requestData['seikyuSakiStaff']);
            $stmt->bindStrValue('seikyuSakiTel', $requestData['seikyuSakiTel']);
            $stmt->bindStrValue('seikyuSakiFax', $requestData['seikyuSakiFax']);
        } else {
            //請求書情報設定使用区分=企業設定を使用するの場合
            $stmt->bindStrValue('seikyuName', '');
            $stmt->bindStrValue('seikyuSakiPostalCode', '');
            $stmt->bindStrValue('seikyuSakiAddress1', '');
            $stmt->bindStrValue('seikyuSakiAddress2', '');
            $stmt->bindStrValue('seikyuSakiStaff', '');
            $stmt->bindStrValue('seikyuSakiTel', '');
            $stmt->bindStrValue('seikyuSakiFax', '');
        }
        $stmt->bindDecValue('royaltyUseOptions', $requestData['royaltyUseOptions']);
        if ($requestData['royaltyUseOptions'] == "1") {
            //ﾛｲﾔﾘﾃｨ設定使用区分=店舗設定を使用するの場合
            $stmt->bindDecValue('royaltyRate', $requestData['royaltyRate']);
            $stmt->bindIntValue('royaltyMaxKingaku', $requestData['royaltyMaxKingaku']);
            $stmt->bindIntValue('royaltyMinKingaku', $requestData['royaltyMinKingaku']);
            $stmt->bindIntValue('royaltyGetsudo', $requestData['royaltyGetsudo']);
            $stmt->bindIntValue('royaltyUriage', $requestData['royaltyUriage_loadLayerFcKanriMasterFcTenpoConfig']);
            $stmt->bindIntValue('royaltyHasuDigit', $requestData['royaltyHasuDigit_loadLayerFcKanriMasterFcTenpoConfig']);
            $stmt->bindIntValue('royaltyHasuShori', $requestData['royaltyHasuShori_loadLayerFcKanriMasterFcTenpoConfig']);
        } else {
            //ﾛｲﾔﾘﾃｨ設定使用区分=企業設定を使用するの場合
            $stmt->bindDecValue('royaltyRate', '0.0');
            $stmt->bindIntValue('royaltyMaxKingaku', '0');
            $stmt->bindIntValue('royaltyMinKingaku', '0');
            $stmt->bindIntValue('royaltyGetsudo', '1');
            $stmt->bindIntValue('royaltyUriage', '0');
            $stmt->bindIntValue('royaltyHasuDigit', '1');
            $stmt->bindIntValue('royaltyHasuShori', '0');
        }
        $stmt->bindIntValue('eachSeikyuSettingUseOptions', $requestData['eachSeikyuSettingUseOptions']);
        $stmt->bindStrValue('userId', $aspitSession->logonUserId());
        $stmt->bindStrValue('updateDateTime', $updateDateTime);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [M_FC個別請求設定2023]のレコード更新処理。
     *
     * DELETE - INSERTを実行。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [M_FC個別請求設定2023].[更新日付]
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateFCSeikyuSetting(array $requestData, string $updateDateTime): int
    {
        //削除
        $this->deleteFCSeikyuSetting($requestData);
        //登録
        return $this->insertFCSeikyuSetting($requestData, $updateDateTime);
    }

    /**
     * [M_FC個別請求設定2023]削除処理
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteFCSeikyuSetting(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_FC個別請求設定2023]
 WHERE [dbo].[M_FC個別請求設定2023].[企業CD] = :workComCode
 AND [dbo].[M_FC個別請求設定2023].[FCｵｰﾅｰ企業CD] = :fcOwnerKigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcOwnerKigyoCode', $requestData['fcOwnerKigyoCode']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_FC個別請求設定2023]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [M_FC個別請求設定2023].[更新日付]
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertFCSeikyuSetting(array $requestData, string $updateDateTime): int
    {
        $userId = $this->getAspitSession()->logonUserId();
        $workComCode = $this->getAspitSession()->workComCode();

        //レコードのリストの形にする
        $recordList = [];
        for ($idx = 1; $idx <= 10; $idx++) {
            if ($this->notEmpty($requestData['columnName_' . $idx])) {
                $record = [
                    'rowNumber'    => $idx,
                    'columnName'   => $requestData['columnName_' . $idx],
                    'kingaku'      => str_replace(',', '', $requestData['kingaku_' . $idx]),
                    'seikyuKubun'  => $requestData['seikyuKubun_' . $idx],
                    'occurUnit'    => $requestData['occurUnit_' . $idx],
                    'meisaiKubun'  => $requestData['meisaiKubun_' . $idx],
                    'taxRateKubun' => $requestData['taxRateKubun_' . $idx],
                ];
                $recordList[] = $record;
            }
        }

        if (!$recordList) {
            //登録データ無しの場合、処理しない
            return 0;
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FC個別請求設定2023]
([企業CD]
,[FCｵｰﾅｰ企業CD]
,[行番号]
,[請求内容]
,[請求金額]
,[請求区分]
,[発生区分]
,[明細区分]
,[税率区分]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:workComCode,:fcOwnerKigyoCode,:rowNumber,:columnName,:kingaku,:seikyuKubun,:occurUnit,:meisaiKubun,:taxRateKubun,:userId,:updateDateTime)
SQL;

        $parameterInfoList = new ParameterInfoList();
        $valuesList = [];
        foreach ($recordList as $key => $record) {
            $suffix = str_pad((string)$key, 2, '0', STR_PAD_LEFT);
            $valuesList[] = "(:workComCode_$suffix,:fcOwnerKigyoCode_$suffix,:rowNumber_$suffix,:columnName_$suffix,:kingaku_$suffix,:seikyuKubun_$suffix,:occurUnit_$suffix,:meisaiKubun_$suffix,:taxRateKubun_$suffix,:userId_$suffix,:updateDateTime_$suffix)";
            $parameterInfoList->addIntValue("workComCode_$suffix", $workComCode);
            $parameterInfoList->addIntValue("fcOwnerKigyoCode_$suffix", $requestData['fcOwnerKigyoCode']);
            $parameterInfoList->addIntValue("rowNumber_$suffix", $record['rowNumber']);
            $parameterInfoList->addStrValue("columnName_$suffix", $record['columnName']);
            $parameterInfoList->addIntValue("kingaku_$suffix", $record['kingaku']);
            $parameterInfoList->addIntValue("seikyuKubun_$suffix", $record['seikyuKubun']);
            $parameterInfoList->addIntValue("occurUnit_$suffix", $record['occurUnit']);
            $parameterInfoList->addIntValue("meisaiKubun_$suffix", $record['meisaiKubun']);
            $parameterInfoList->addIntValue("taxRateKubun_$suffix", $record['taxRateKubun']);
            $parameterInfoList->addStrValue("userId_$suffix", $userId);
            $parameterInfoList->addStrValue("updateDateTime_$suffix", $updateDateTime);
        }
        $sql = str_replace("(:workComCode,:fcOwnerKigyoCode,:rowNumber,:columnName,:kingaku,:seikyuKubun,:occurUnit,:meisaiKubun,:taxRateKubun,:userId,:updateDateTime)", implode(',', $valuesList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //更新系SQL実行
        return $stmt->executeSql();
    }

    /**
     * [M_FC個別請求設定2023_店舗単位]のレコード更新処理。
     *
     * DELETE - INSERTを実行。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [M_FC個別請求設定2023_店舗単位].[更新日付]
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateFCSeikyuSettingFcTenpoConfig(array $requestData, string $updateDateTime): int
    {
        //削除
        $this->deleteFCSeikyuSettingFcTenpoConfig($requestData);
        if ($requestData['eachSeikyuSettingUseOptions'] == '1') {
            //個別請求設定使用区分=店舗設定を使用するの場合
            //登録
            return $this->insertFCSeikyuSettingFcTenpoConfig($requestData, $updateDateTime);
        } else {
            return 0;
        }
    }

    /**
     * [M_FC個別請求設定2023_店舗単位]削除処理
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteFCSeikyuSettingFcTenpoConfig(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_FC個別請求設定2023_店舗単位]
 WHERE [dbo].[M_FC個別請求設定2023_店舗単位].[企業CD] = :workComCode
 AND [dbo].[M_FC個別請求設定2023_店舗単位].[FCｵｰﾅｰ企業CD] = :fcOwnerKigyoCode
 AND [dbo].[M_FC個別請求設定2023_店舗単位].[店舗CD] = :tenpoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcOwnerKigyoCode', $requestData['fcOwnerKigyoCode']);
        $stmt->bindStrValue('tenpoCode', $requestData['tenpoCode']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_FC個別請求設定2023_店舗単位]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [M_FC個別請求設定2023_店舗単位].[更新日付]
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertFCSeikyuSettingFcTenpoConfig(array $requestData, string $updateDateTime): int
    {
        $userId = $this->getAspitSession()->logonUserId();
        $workComCode = $this->getAspitSession()->workComCode();

        //レコードのリストの形にする
        $recordList = [];
        for ($idx = 1; $idx <= 10; $idx++) {
            if ($this->notEmpty($requestData['columnName_' . $idx])) {
                $record = [
                    'rowNumber'    => $idx,
                    'columnName'   => $requestData['columnName_' . $idx],
                    'kingaku'      => str_replace(',', '', $requestData['kingaku_' . $idx]),
                    'seikyuKubun'  => $requestData['seikyuKubun_' . $idx],
                    'occurUnit'    => $requestData['occurUnit_' . $idx],
                    'meisaiKubun'  => $requestData['meisaiKubun_' . $idx],
                    'taxRateKubun' => $requestData['taxRateKubun_' . $idx],
                ];
                $recordList[] = $record;
            }
        }

        if (!$recordList) {
            //登録データ無しの場合、処理しない
            return 0;
        }

        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FC個別請求設定2023_店舗単位]
([企業CD]
,[FCｵｰﾅｰ企業CD]
,[店舗CD]
,[行番号]
,[請求内容]
,[請求金額]
,[請求区分]
,[発生区分]
,[明細区分]
,[税率区分]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:workComCode,:fcOwnerKigyoCode,:tenpoCode,:rowNumber,:columnName,:kingaku,:seikyuKubun,:occurUnit,:meisaiKubun,:taxRateKubun,:userId,:updateDateTime)
SQL;

        $parameterInfoList = new ParameterInfoList();
        $valuesList = [];
        foreach ($recordList as $key => $record) {
            $suffix = str_pad((string)$key, 2, '0', STR_PAD_LEFT);
            $valuesList[] = "(:workComCode_$suffix,:fcOwnerKigyoCode_$suffix,:tenpoCode_$suffix,:rowNumber_$suffix,:columnName_$suffix,:kingaku_$suffix,:seikyuKubun_$suffix,:occurUnit_$suffix,:meisaiKubun_$suffix,:taxRateKubun_$suffix,:userId_$suffix,:updateDateTime_$suffix)";
            $parameterInfoList->addIntValue("workComCode_$suffix", $workComCode);
            $parameterInfoList->addIntValue("fcOwnerKigyoCode_$suffix", $requestData['fcOwnerKigyoCode']);
            $parameterInfoList->addIntValue("tenpoCode_$suffix", $requestData['tenpoCode']);
            $parameterInfoList->addIntValue("rowNumber_$suffix", $record['rowNumber']);
            $parameterInfoList->addStrValue("columnName_$suffix", $record['columnName']);
            $parameterInfoList->addIntValue("kingaku_$suffix", $record['kingaku']);
            $parameterInfoList->addIntValue("seikyuKubun_$suffix", $record['seikyuKubun']);
            $parameterInfoList->addIntValue("occurUnit_$suffix", $record['occurUnit']);
            $parameterInfoList->addIntValue("meisaiKubun_$suffix", $record['meisaiKubun']);
            $parameterInfoList->addIntValue("taxRateKubun_$suffix", $record['taxRateKubun']);
            $parameterInfoList->addStrValue("userId_$suffix", $userId);
            $parameterInfoList->addStrValue("updateDateTime_$suffix", $updateDateTime);
        }
        $sql = str_replace("(:workComCode,:fcOwnerKigyoCode,:tenpoCode,:rowNumber,:columnName,:kingaku,:seikyuKubun,:occurUnit,:meisaiKubun,:taxRateKubun,:userId,:updateDateTime)", implode(',', $valuesList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //更新系SQL実行
        return $stmt->executeSql();
    }

    /**
     * [M_FC管理2023_店舗単位]のレコード削除処理
     *
     * @param array $requestData 画面からのリクエストデータ
     * @return int 削除件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function deleteFCKanriFcTenpoConfig(array $requestData): int
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_FC管理2023_店舗単位]
 WHERE [dbo].[M_FC管理2023_店舗単位].[企業CD] = :workComCode
 AND [dbo].[M_FC管理2023_店舗単位].[FCｵｰﾅｰ企業CD] = :fcOwnerKigyoCode
 AND [dbo].[M_FC管理2023_店舗単位].[店舗CD] = :tenpoCode
SQL;

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcOwnerKigyoCode', $requestData['fcOwnerKigyoCode']);
        $stmt->bindStrValue('tenpoCode', $requestData['tenpoCode']);
        //更新処理
        return $stmt->executeSql();
    }

    /**
     * [M_FC課金対象外仕入先2023]のレコード更新処理。
     *
     * DELETE - INSERTを実行。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [M_FC課金対象外仕入先2023].[更新日付]
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    public function updateFCNotTargetShiiresaki(array $requestData, string $updateDateTime): int
    {
        //削除
        $this->deleteFCNotTargetShiiresaki($requestData);
        //登録
        return $this->insertFCNotTargetShiiresaki($requestData, $updateDateTime);
    }

    /**
     * [M_FC課金対象外仕入先2023]削除処理
     *
     * @param array $requestData 画面からのリクエストデータ
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function deleteFCNotTargetShiiresaki(array $requestData)
    {
        //SQL構築
        $sql = <<<SQL
DELETE FROM [dbo].[M_FC課金対象外仕入先2023]
 WHERE [dbo].[M_FC課金対象外仕入先2023].[企業CD] = :workComCode
 AND [dbo].[M_FC課金対象外仕入先2023].[FCｵｰﾅｰ企業CD] = :fcOwnerKigyoCode
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $this->getAspitSession()->workComCode());
        $stmt->bindIntValue('fcOwnerKigyoCode', $requestData['fcOwnerKigyoCode']);
        //SQL実行
        $stmt->executeSql();
    }

    /**
     * [M_FC課金対象外仕入先2023]のレコード登録処理。
     *
     * @param array  $requestData    画面からのリクエストデータ
     * @param string $updateDateTime [M_FC課金対象外仕入先2023].[更新日付]
     * @return int 登録件数
     * @throws AspitDatabaseException DBエラー発生時
     */
    private function insertFCNotTargetShiiresaki(array $requestData, string $updateDateTime): int
    {
        if (!$this->notEmpty($requestData['currentNotSelected'])) {
            //対象仕入先無しの場合、登録しない
            return 0;
        }

        $userId = $this->getAspitSession()->logonUserId();
        $workComCode = $this->getAspitSession()->workComCode();

        //SQL構築
        $sql = <<<SQL
INSERT INTO [M_FC課金対象外仕入先2023]
([企業CD]
,[FCｵｰﾅｰ企業CD]
,[仕入先CD]
,[ﾕｰｻﾞID]
,[更新日付]
)
 VALUES
(:workComCode,:fcOwnerKigyoCode,:shiiresakiCode,:userId,:updateDateTime)
SQL;
        //分解
        $currentNotSelected = explode(',', $requestData['currentNotSelected']);

        $parameterInfoList = new ParameterInfoList();
        $valuesList = [];
        foreach ($currentNotSelected as $key => $code) {
            $suffix = str_pad((string)$key, 3, '0', STR_PAD_LEFT);
            $valuesList[] = "(:workComCode_$suffix,:fcOwnerKigyoCode_$suffix,:shiiresakiCode_$suffix,:userId_$suffix,:updateDateTime_$suffix)";
            $parameterInfoList->addIntValue("workComCode_$suffix", $workComCode);
            $parameterInfoList->addIntValue("fcOwnerKigyoCode_$suffix", $requestData['fcOwnerKigyoCode']);
            $parameterInfoList->addIntValue("shiiresakiCode_$suffix", $code);
            $parameterInfoList->addStrValue("userId_$suffix", $userId);
            $parameterInfoList->addStrValue("updateDateTime_$suffix", $updateDateTime);
        }
        $sql = str_replace("(:workComCode,:fcOwnerKigyoCode,:shiiresakiCode,:userId,:updateDateTime)", implode(',', $valuesList), $sql);

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindParameterInfoList($parameterInfoList);
        //更新系SQL実行
        return $stmt->executeSql();
    }

    //endregion
}
