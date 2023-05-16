<?php
/**
 * Aspit
 */
declare(strict_types=1);

namespace App\Controller\Food\Shiire\Dao;

//インポート
use App\Common\Dao\Food\BaseAspitFoodDao;
use App\Common\Enum\UserType;
use App\Common\Exception\AspitDatabaseException;
use App\Common\Exception\AspitException;
use App\Common\Exception\AspitNoRecordException;
use App\Common\Exception\AspitUnexpectedException;
use App\Common\Item\AspitItem;

/**
 * 「検収記録表」画面のDAOクラス。
 *
 * @category DataAccessObject
 * @version  Rev 18.7.6   No.18_030 【ウオクニ様対応含】検収記録表機能追加(s-846) 新規作成 by 川村
 * @version  Rev 23.5.16  V2A9-488トーホー様買掛システム（1次フェーズ）（s-1190） by 中間
 */
class Tsr300Dao extends BaseAspitFoodDao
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
     * L_検収記録表実行履歴ログ　への登録処理。
     *
     * @param array $searchFormData
     * @return string 処理ID
     * @throws AspitException DBエラー発生時。
     */
    public function insertAcceptanceHistoryLog(array $searchFormData): string
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [L_検収記録表実行履歴ログ]
([作成日時]
,[AspitID]
,[実行ユーザID]
,[ComType]
,[WkComType]
,[WkComCD]
,[WkBrcCD]
,[選択納品日]
,[選択未締めデータ表示フラグ]
,[選択営業所CD]
,[選択営業所名]
,[選択企業CD]
,[選択企業名]
,[選択店舗CD]
,[選択店舗名]
,[選択部門名]
,[選択仕入先CD]
,[選択仕入先名]
,[処理ステータス]
,[処理ステータス名]
,[帳票設定_ページ番号]
,[帳票設定_出力日付]
,[帳票設定_出力時間])
VALUES
(:createDateTime
,:aspitId
,:userId
,:comType
,:workComType
,:workComCode
,:workBrcCode
,:selectNouhinBi
,:miShimeFlag
,:selectEigyoshoCode
,:selectEigyosho
,:selectKigyoCode
,:selectKigyo
,:selectTenpoCode
,:selectTenpo
,:selectBumon
,:selectShiiresakiCode
,:selectShiiresaki
,:processState
,:processStateName
,:formatPage
,:formatDate
,:formatTime)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $searchFormData['createDateTime']);
        $stmt->bindStrValue('aspitId', $searchFormData['aspitId']);
        $stmt->bindStrValue('userId', $searchFormData['userId']);
        $stmt->bindIntValue('comType', $searchFormData['comType']);
        $stmt->bindIntValue('workComType', $searchFormData['workComType']);
        $stmt->bindIntValue('workComCode', $searchFormData['workComCode']);
        $stmt->bindIntValue('workBrcCode', $searchFormData['workBrcCode']);
        $stmt->bindStrValue('selectNouhinBi', $searchFormData['selectNouhinBi']);
        $stmt->bindIntValue('miShimeFlag', $searchFormData['miShimeFlag']);
        $stmt->bindIntValue('selectEigyoshoCode', $searchFormData['selectEigyoshoCode']);
        $stmt->bindStrValue('selectEigyosho', $searchFormData['selectEigyosho']);
        $stmt->bindIntValue('selectKigyoCode', $searchFormData['selectKigyoCode']);
        $stmt->bindStrValue('selectKigyo', $searchFormData['selectKigyo']);
        $stmt->bindIntValue('selectTenpoCode', $searchFormData['selectTenpoCode']);
        $stmt->bindStrValue('selectTenpo', $searchFormData['selectTenpo']);
        $stmt->bindStrValue('selectBumon', $searchFormData['selectBumon']);
        $stmt->bindIntValue('selectShiiresakiCode', $searchFormData['selectShiiresakiCode']);
        $stmt->bindStrValue('selectShiiresaki', $searchFormData['selectShiiresaki']);
        $stmt->bindIntValue('processState', 0);
        $stmt->bindStrValue('processStateName', '処理開始');
        $stmt->bindIntValue('formatPage', $searchFormData['configurePdf_formatPage']);
        $stmt->bindIntValue('formatDate', $searchFormData['configurePdf_formatDate']);
        $stmt->bindIntValue('formatTime', $searchFormData['configurePdf_formatTime']);

        //INSERT実行＆処理ID取得
        $rowCount = $stmt->executeSql();
        if ($rowCount > 0) {
            //処理IDの取得
            $shoriId = $this->conn->lastInsertId();
            return $shoriId;
        } else {
            throw new AspitUnexpectedException();
        }
    }

    /**
     * WS_検収記録表_中間ワーク_対象企業コード　への登録処理。企業選択≠全ての企業
     *
     * @param array $searchFormData
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertWorkSelectKigyoCode(array $searchFormData): void
    {
        //SQL構築
        $sql = <<<SQL
INSERT INTO [WS_検収記録表_中間ワーク_対象企業コード]
([作成日時]
,[AspitID]
,[企業CD])
VALUES
(:createDateTime
,:aspitId
,:selectKigyoCode)
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $searchFormData['createDateTime']);
        $stmt->bindStrValue('aspitId', $searchFormData['aspitId']);
        $stmt->bindIntValue('selectKigyoCode', $searchFormData['selectKigyoCode']);
        //登録処理
        $stmt->executeSql();

        $stmt = NULL;
    }

    /**
     * WS_検収記録表_中間ワーク_対象企業コード　への登録処理。企業選択＝全ての企業
     *
     * @param array $searchFormData
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function insertAllWorkSelectKigyoCode(array $searchFormData): void
    {
        // 企業CDを分割
        $kigyoCode = explode(',', $searchFormData['kigyoCodeList']);
        // ↑の要素数
        $countKigyoCode = count($kigyoCode);

        // 全ての企業選択時
        $sql = 'INSERT INTO';
        $sql .= ' [WS_検収記録表_中間ワーク_対象企業コード]';
        $sql .= '(';
        $sql .= ' [作成日時]';
        $sql .= ',[AspitID]';
        $sql .= ',[企業CD]';
        $sql .= ')';
        $sql .= ' SELECT';
        $sql .= ' :createDateTime';
        $sql .= ',:aspitId';
        $sql .= ',[企業CD]';
        $sql .= ' FROM [M_企業] WITH(NOLOCK)';
        $sql .= ' WHERE [企業CD] IN(';

        // 最後の要素はfor文を抜けた後、結合する
        for ($item = 0; $item < $countKigyoCode - 1; $item++) {
            $sql .= ':kigyoCode_' . $item . ',';
        }
        $sql .= ':kigyoCode_' . ($countKigyoCode - 1);  //バインド変数を整える
        $sql .= ')';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $searchFormData['createDateTime']);
        $stmt->bindStrValue('aspitId', $searchFormData['aspitId']);
        for ($item = 0; $item < $countKigyoCode; $item++) {
            $stmt->bindStrValue('kigyoCode_' . $item, $kigyoCode[$item]);
        }

        //登録処理
        $stmt->executeSql();
    }

    /**
     * WS_検収記録表_中間ワーク_対象企業コード　への削除処理。
     *
     * @param array $searchFormData
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function deleteWorkSelectKigyoCode(array $searchFormData): void
    {
        //SQL構築（※DELETE文はなぜかdbo.から始めないと警告になる）
        $sql = <<<SQL
DELETE FROM dbo.[WS_検収記録表_中間ワーク_対象企業コード]
 WHERE dbo.[WS_検収記録表_中間ワーク_対象企業コード].[作成日時] = :createDateTime
   AND dbo.[WS_検収記録表_中間ワーク_対象企業コード].[AspitID] =  :aspitId
SQL;
        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindStrValue('createDateTime', $searchFormData['createDateTime']);
        $stmt->bindStrValue('aspitId', $searchFormData['aspitId']);
        //削除処理
        $stmt->executeSql();
    }


    /**
     * 実行履歴レイヤの帳票種類項目を取得する。//企業、店舗ログイン時
     *
     * @param String $workComCode
     * @return array 表示データリスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKigyoTenpoHistoryLayerColumn(string $workComCode): array
    {
        $sql = <<<SQL
SELECT [検収記録表_利用区分]
, CASE WHEN ([検収記録表兼納品書_利用区分] + [検収記録表兼納品書_全部門_利用区分] + [検収記録表兼納品書_納品書_利用区分]) > 0
        THEN '1' ELSE '0' END [検収記録表兼納品書_利用区分]
, 0 AS [納品明細書単票_利用区分]
, 0 AS [納品明細書4伝票_利用区分]
FROM [M_検収記録表利用帳票] WITH(NOLOCK)
WHERE [企業CD] = :workComCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        try {
            $result = $stmt->selectFirstRow();
            if (!$result) {
                $result = [
                    '検収記録表_利用区分'     => '1',
                    '検収記録表兼納品書_利用区分' => '0',
                    '納品明細書単票_利用区分'   => '0',
                    '納品明細書4伝票_利用区分'  => '0'
                ];
            } elseif ($result['検収記録表_利用区分'] === '0' && $result['検収記録表兼納品書_利用区分'] === '0') {
                $result['検収記録表_利用区分'] = '1';
            }
            // 取得データ無し
        } catch (AspitNoRecordException $e) {
            $result = [
                '検収記録表_利用区分'     => '1',
                '検収記録表兼納品書_利用区分' => '0',
                '納品明細書単票_利用区分'   => '0',
                '納品明細書4伝票_利用区分'  => '0'
            ];
        }
        return $result;
    }

    /**
     * 実行履歴レイヤの帳票種類項目を取得する。 //仕入先ログイン時
     *
     * @param String $tenpoKubun 店舗区分
     * @param String $baseDate   起点日
     * @return array 表示データリスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectShiiresakiHistoryLayerColumn(string $tenpoKubun, string $baseDate): array
    {
        $option = ["maintenanceOnly" => 0];

        $selectedTenpoSubQuery_shiiresaki = $this->getSelectedTenpoSubQuery_shiiresaki('4', $tenpoKubun, $baseDate, '', $option);

        $sql = 'SELECT';
        $sql .= ' IsNull(MAX([検収記録表_利用区分]), 0) AS [検収記録表_利用区分]';
        $sql .= ',IsNull(MAX([検収記録表兼納品書_利用区分]) + MAX([検収記録表兼納品書_全部門_利用区分]) + MAX([検収記録表兼納品書_納品書_利用区分]), 0) AS [検収記録表兼納品書_利用区分]';
        $sql .= ',IsNull(MAX([納品明細書単票_利用区分]), 0) AS [納品明細書単票_利用区分]';
        $sql .= ',IsNull(MAX([納品明細書4伝票_利用区分]), 0) AS [納品明細書4伝票_利用区分]';
        $sql .= ' FROM [M_検収記録表利用帳票] WITH(NOLOCK)';
        $sql .= ' WHERE EXISTS (';
        $sql .= ' SELECT * FROM';
        $sql .= ' (';
        $sql .= $selectedTenpoSubQuery_shiiresaki;
        $sql .= ' ) [WK_店舗]';
        $sql .= ' WHERE [WK_店舗].[企業CD] = [M_検収記録表利用帳票].[企業CD])';

        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, '4', $tenpoKubun, $baseDate, '');

        $sqlCompareA = ' SELECT';
        $sqlCompareA .= ' DISTINCT [WK_店舗].[企業CD]';
        $sqlCompareA .= ' FROM';
        $sqlCompareA .= ' (';
        $sqlCompareA .= $selectedTenpoSubQuery_shiiresaki;
        $sqlCompareA .= ' ) [WK_店舗]';

        $stmtA = $this->prepare($sqlCompareA);
        $this->bindSelectedTenpoValue($stmtA, '4', $tenpoKubun, $baseDate, '');

        $sqlCompareB = 'SELECT';
        $sqlCompareB .= ' [M_検収記録表利用帳票].[企業CD]';
        $sqlCompareB .= ' FROM [M_検収記録表利用帳票] WITH(NOLOCK)';
        $sqlCompareB .= ' WHERE EXISTS (';
        $sqlCompareB .= ' SELECT * FROM';
        $sqlCompareB .= ' (';
        $sqlCompareB .= $selectedTenpoSubQuery_shiiresaki;
        $sqlCompareB .= ' ) [WK_店舗]';
        $sqlCompareB .= ' WHERE [WK_店舗].[企業CD] = [M_検収記録表利用帳票].[企業CD])';

        $stmtB = $this->prepare($sqlCompareB);
        $this->bindSelectedTenpoValue($stmtB, '4', $tenpoKubun, $baseDate, '');

        try {
            $result = $stmt->selectFirstRow();

            if ($result['検収記録表_利用区分'] === '0' && $result['検収記録表兼納品書_利用区分'] === '0' &&
                $result['納品明細書単票_利用区分'] === '0' && $result['納品明細書4伝票_利用区分'] === '0') {
                $result['検収記録表_利用区分'] = '1';
            }

            $resultA = $stmtA->selectArrayData();
            $resultB = $stmtB->selectArrayData();

            //M_検収記録表利用帳票に存在しない企業があるなら検収記録表_利用区分 = 1 にする
            if (count($resultA) > count($resultB)) {
                $result['検収記録表_利用区分'] = '1';
            }

        } catch (AspitNoRecordException $e) {
            $result = [
                '検収記録表_利用区分'     => '1',
                '検収記録表兼納品書_利用区分' => '0',
                '納品明細書単票_利用区分'   => '0',
                '納品明細書4伝票_利用区分'  => '0'
            ];
        }
        return $result;
    }

    /**
     * 実行履歴レイヤの表示用データを取得する。
     *
     * @param String $comType
     * @param String $workComType
     * @param String $workComCode
     * @param String $workBrcCode
     * @param array  $selectRecordList
     * @return array 表示データリスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectHistoryLayerData(string $comType, string $workComType, string $workComCode, string $workBrcCode, array $selectRecordList): array
    {
        $sql = 'SELECT';
        $sql .= ' [処理ID]';
        $sql .= ',[作成日時]';
        $sql .= ',[実行ユーザID]';
        $sql .= ',[処理ステータス]';
        $sql .= ',[処理ステータス名]';
        $sql .= ',[選択納品日]';
        if ($workComType !== UserType::SHIIRE) {
            $sql .= ',[選択未締めデータ表示フラグ]';
            $sql .= ',[選択仕入先名]';
        } else {
            $sql .= ',0 AS [選択未締めデータ表示フラグ]';
            $sql .= ',\'\' AS [選択仕入先名]';
        }
        if ($workComType === UserType::SHIIRE) {
            $sql .= ',[選択営業所名]';
        } else {
            $sql .= ',\'\' AS [選択営業所名]';
        }
        if ($workComType === UserType::SHIIRE) {
            $sql .= ',[選択企業名]';
        } else {
            $sql .= ',\'\' AS [選択企業名]';
        }
        if ($workComType !== UserType::TENPO) {
            $sql .= ',[選択店舗名]';
        } else {
            $sql .= ',\'\' AS [選択店舗名]';
        }
        $sql .= ',CASE WHEN [選択部門名] = \'\' THEN \'全ての部門\' ELSE [選択部門名] END [選択部門名]';

        if ($selectRecordList['検収記録表_利用区分'] > 0) {
            $sql .= ',[検収記録表_PDF有無区分]';
            $sql .= ',[検収記録表_ファイル名]';
            $sql .= ',[検収記録表_保存先ファイルパス]';
        } else {
            $sql .= ',0 AS [検収記録表_PDF有無区分]';
            $sql .= ',\'\' AS [検収記録表_ファイル名]';
            $sql .= ',\'\' AS [検収記録表_保存先ファイルパス]';
        }
        if ($selectRecordList['検収記録表兼納品書_利用区分'] > 0) {
            $sql .= ',[検収記録表兼納品書_PDF有無区分]';
            $sql .= ',[検収記録表兼納品書_ファイル名]';
            $sql .= ',[検収記録表兼納品書_保存先ファイルパス]';
        } else {
            $sql .= ',0 AS [検収記録表兼納品書_PDF有無区分]';
            $sql .= ',\'\' AS [検収記録表兼納品書_ファイル名]';
            $sql .= ',\'\' AS [検収記録表兼納品書_保存先ファイルパス]';
        }
        if ($workComType === UserType::SHIIRE && $selectRecordList['納品明細書単票_利用区分'] > 0) {
            $sql .= ',[納品明細書単票_PDF有無区分]';
            $sql .= ',[納品明細書単票_ファイル名]';
            $sql .= ',[納品明細書単票_保存先ファイルパス]';
        } else {
            $sql .= ',0 AS [納品明細書単票_PDF有無区分]';
            $sql .= ',\'\' AS [納品明細書単票_ファイル名]';
            $sql .= ',\'\' AS [納品明細書単票_保存先ファイルパス]';
        }
        if ($workComType === UserType::SHIIRE && $selectRecordList['納品明細書4伝票_利用区分'] > 0) {
            $sql .= ',[納品明細書4伝票_PDF有無区分]';
            $sql .= ',[納品明細書4伝票_ファイル名]';
            $sql .= ',[納品明細書4伝票_保存先ファイルパス]';
        } else {
            $sql .= ',0 AS [納品明細書4伝票_PDF有無区分]';
            $sql .= ',\'\' AS [納品明細書4伝票_ファイル名]';
            $sql .= ',\'\' AS [納品明細書4伝票_保存先ファイルパス]';
        }
        $sql .= ' FROM [L_検収記録表実行履歴ログ] WITH(NOLOCK)';
        $sql .= ' WHERE [作成日時] >= Replace(CONVERT(NVARCHAR, DATEADD(DAY, -7, GETDATE()), 120), \'-\', \'/\')';
        $sql .= ' AND [ComType] = :comType';
        $sql .= ' AND [WkComType] = :workComType';
        $sql .= ' AND [WkComCD] = :workComCode';
        $sql .= ' AND [WkBrcCD] = :workBrcCode';
        $sql .= ' ORDER BY 作成日時 DESC';

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('comType', $comType);
        $stmt->bindIntValue('workComType', $workComType);
        $stmt->bindIntValue('workComCode', $workComCode);
        $stmt->bindIntValue('workBrcCode', $workBrcCode);
        return $stmt->selectArrayData();
    }

    /**
     * 出力対象レイヤの帳票種類項目を取得する。企業、店舗ログイン時
     *
     * @param String $workComCode
     * @return array 表示データリスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectKigyoTenpoOutputLayerColumn(string $workComCode): array
    {
        $sql = <<<SQL
SELECT IsNull([使用日利用区分], 0) AS [使用日利用区分]
, IsNull([検収記録表_利用区分], 0) AS [検収記録表_利用区分]
, IsNull([検収記録表兼納品書_利用区分], 0) AS [検収記録表兼納品書_利用区分]
, IsNull([検収記録表兼納品書_全部門_利用区分], 0) AS [検収記録表兼納品書_全部門_利用区分]
, IsNull([検収記録表兼納品書_納品書_利用区分], 0) AS [検収記録表兼納品書_納品書_利用区分]
, 0 AS [納品明細書単票_利用区分]
, 0 AS [納品明細書4伝票_利用区分]
FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)
LEFT JOIN [M_検収記録表利用帳票] WITH(NOLOCK)
     ON [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = [M_検収記録表利用帳票].[企業CD]
WHERE [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = :workComCode
SQL;

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('workComCode', $workComCode);
        try {
            $result = $stmt->selectFirstRow();
            if ($result['検収記録表_利用区分'] === '0' && $result['検収記録表兼納品書_利用区分'] === '0' &&
                $result['検収記録表兼納品書_全部門_利用区分'] === '0' && $result['検収記録表兼納品書_納品書_利用区分'] === '0') {
                $result['検収記録表_利用区分'] = '1';
            }
        } catch (AspitNoRecordException $e) {
            $result = [
                '検収記録表_利用区分'         => '1',
                '検収記録表兼納品書_利用区分'     => '0',
                '検収記録表兼納品書_全部門_利用区分' => '0',
                '検収記録表兼納品書_納品書_利用区分' => '0',
                '納品明細書単票_利用区分'       => '0',
                '納品明細書4伝票_利用区分'      => '0'
            ];
        }
        return $result;
    }

    /**
     * 出力対象レイヤの帳票種類項目を取得する。仕入先ログイン時
     *
     * @param String $tenpoKubun 店舗区分
     * @param String $baseDate   起点日
     * @return array 表示データリスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectShiiresakiOutputLayerColumn(string $tenpoKubun, string $baseDate): array
    {
        $option = ["maintenanceOnly" => 0];

        $selectedTenpoSubQuery_shiiresaki = $this->getSelectedTenpoSubQuery_shiiresaki('4', $tenpoKubun, $baseDate, '', $option);

        $sql = 'SELECT';
        $sql .= ' IsNull(MAX([使用日利用区分]), 0) AS [使用日利用区分]';
        $sql .= ',IsNull(MAX([検収記録表_利用区分]), 0) AS [検収記録表_利用区分]';
        $sql .= ',IsNull(MAX([検収記録表兼納品書_利用区分]), 0) AS [検収記録表兼納品書_利用区分]';
        $sql .= ',IsNull(MAX([検収記録表兼納品書_全部門_利用区分]), 0) AS [検収記録表兼納品書_全部門_利用区分]';
        $sql .= ',IsNull(MAX([検収記録表兼納品書_納品書_利用区分]), 0) AS [検収記録表兼納品書_納品書_利用区分]';
        $sql .= ',IsNull(MAX([納品明細書単票_利用区分]), 0) AS [納品明細書単票_利用区分]';
        $sql .= ',IsNull(MAX([納品明細書4伝票_利用区分]), 0) AS [納品明細書4伝票_利用区分]';
        $sql .= ' FROM [M_発注ｺﾝﾄﾛｰﾙ] WITH(NOLOCK)';
        $sql .= ' LEFT JOIN [M_検収記録表利用帳票] WITH(NOLOCK)';
        $sql .= ' ON [M_発注ｺﾝﾄﾛｰﾙ].[企業CD] = [M_検収記録表利用帳票].[企業CD]';
        $sql .= ' WHERE EXISTS (';
        $sql .= ' SELECT * FROM';
        $sql .= ' (';
        $sql .= $selectedTenpoSubQuery_shiiresaki;
        $sql .= ' ) [WK_店舗]';
        $sql .= ' WHERE [WK_店舗].[企業CD] = [M_発注ｺﾝﾄﾛｰﾙ].[企業CD])';

        $stmt = $this->prepare($sql);
        $this->bindSelectedTenpoValue($stmt, '4', $tenpoKubun, $baseDate, '');

        $sqlCompareA = ' SELECT';
        $sqlCompareA .= ' DISTINCT [WK_店舗].[企業CD]';
        $sqlCompareA .= ' FROM';
        $sqlCompareA .= ' (';
        $sqlCompareA .= $selectedTenpoSubQuery_shiiresaki;
        $sqlCompareA .= ' ) [WK_店舗]';

        $stmtA = $this->prepare($sqlCompareA);
        $this->bindSelectedTenpoValue($stmtA, '4', $tenpoKubun, $baseDate, '');

        $sqlCompareB = 'SELECT';
        $sqlCompareB .= ' [M_検収記録表利用帳票].[企業CD]';
        $sqlCompareB .= ' FROM [M_検収記録表利用帳票] WITH(NOLOCK)';
        $sqlCompareB .= ' WHERE EXISTS (';
        $sqlCompareB .= ' SELECT * FROM';
        $sqlCompareB .= ' (';
        $sqlCompareB .= $selectedTenpoSubQuery_shiiresaki;
        $sqlCompareB .= ' ) [WK_店舗]';
        $sqlCompareB .= ' WHERE [WK_店舗].[企業CD] = [M_検収記録表利用帳票].[企業CD])';

        $stmtB = $this->prepare($sqlCompareB);
        $this->bindSelectedTenpoValue($stmtB, '4', $tenpoKubun, $baseDate, '');

        try {
            $result = $stmt->selectFirstRow();
            if ($result['検収記録表_利用区分'] === '0' && $result['検収記録表兼納品書_利用区分'] === '0' &&
                $result['検収記録表兼納品書_全部門_利用区分'] === '0' && $result['検収記録表兼納品書_納品書_利用区分'] === '0' &&
                $result['納品明細書単票_利用区分'] === '0' && $result['納品明細書4伝票_利用区分'] === '0') {
                $result['検収記録表_利用区分'] = '1';
            }

            $resultA = $stmtA->selectArrayData();
            $resultB = $stmtB->selectArrayData();

            //M_検収記録表利用帳票に存在しない企業があるなら検収記録表_利用区分 = 1 にする
            if (count($resultA) > count($resultB)) {
                $result['検収記録表_利用区分'] = '1';
            }

        } catch (AspitNoRecordException $e) {
            $result = [
                '検収記録表_利用区分'         => '1',
                '検収記録表兼納品書_利用区分'     => '0',
                '検収記録表兼納品書_全部門_利用区分' => '0',
                '検収記録表兼納品書_納品書_利用区分' => '0',
                '納品明細書単票_利用区分'       => '0',
                '納品明細書4伝票_利用区分'      => '0'
            ];
        }
        return $result;
    }

    /**
     * 出力対象レイヤの表示用データを取得する。
     *
     * @param String $workComType
     * @param String $shoriId 処理ID
     * @param array  $selectRecordList
     * @return array 表示データリスト
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function selectOutputLayerData(string $workComType, string $shoriId, array $selectRecordList): array
    {
        $sql = 'SELECT';
        $sql .= ' [L_検収記録表実行履歴ログ].[処理ID]';
        $sql .= ',[L_検収記録表実行履歴ログ].[選択納品日]';

        if ($workComType !== UserType::SHIIRE) {
            $sql .= ',[L_検収記録表実行履歴ログ].[選択未締めデータ表示フラグ]';
            $sql .= ',[L_検収記録表実行履歴ログ].[選択仕入先名]';
        } else {
            $sql .= ',0 AS [選択未締めデータ表示フラグ]';
            $sql .= ',\'\' AS [選択仕入先名]';
        }
        if ($workComType === UserType::SHIIRE) {
            $sql .= ',[L_検収記録表実行履歴ログ].[選択企業名]';
            $sql .= ',[L_検収記録表実行履歴ログ_出力詳細].[企業名]';
        } else {
            $sql .= ',0 AS [選択企業名]';
            $sql .= ',\'\' AS [企業名]';
        }
        if ($workComType !== UserType::TENPO) {
            $sql .= ',[L_検収記録表実行履歴ログ].[選択店舗名]';
            $sql .= ',[L_検収記録表実行履歴ログ_出力詳細].[店舗名]';
        } else {
            $sql .= ',0 AS [選択店舗名]';
            $sql .= ',\'\' AS [店舗名]';
        }
        $sql .= ',CASE WHEN [L_検収記録表実行履歴ログ].[選択部門名] = \'\' THEN \'全ての部門\' ELSE [L_検収記録表実行履歴ログ].[選択部門名] END [選択部門名]';
        if ($selectRecordList['使用日利用区分'] <> 0) {
            $sql .= ',[L_検収記録表実行履歴ログ_出力詳細].[使用日]';
        } else {
            $sql .= ',\'\' AS [使用日]';
        }
        if ($selectRecordList['検収記録表_利用区分'] > 0) {
            $sql .= ',CASE WHEN [検収記録表データ有無] = 0 THEN \'\' ELSE \'●\' END [検収記録表データ有無]';
        } else {
            $sql .= ',\'\' AS [検収記録表データ有無]';
        }
        if ($selectRecordList['検収記録表兼納品書_利用区分'] > 0) {
            $sql .= ',CASE WHEN [検収記録表兼納品書データ有無] = 0 THEN \'\' ELSE \'●\' END [検収記録表兼納品書データ有無]';
        } else {
            $sql .= ',\'\' AS [検収記録表兼納品書データ有無]';
        }
        if ($selectRecordList['検収記録表兼納品書_全部門_利用区分'] > 0) {
            $sql .= ',CASE WHEN [検収記録表兼納品書_全部門データ有無] = 0 THEN \'\' ELSE \'●\' END [検収記録表兼納品書_全部門データ有無]';
        } else {
            $sql .= ',\'\' AS [検収記録表兼納品書_全部門データ有無]';
        }
        if ($selectRecordList['検収記録表兼納品書_納品書_利用区分'] > 0) {
            $sql .= ',CASE WHEN [検収記録表兼納品書_納品書データ有無] = 0 THEN \'\' ELSE \'●\' END [検収記録表兼納品書_納品書データ有無]';
        } else {
            $sql .= ',\'\' AS [検収記録表兼納品書_納品書データ有無]';
        }
        if ($workComType === UserType::SHIIRE && $selectRecordList['納品明細書単票_利用区分'] > 0) {
            $sql .= ',CASE WHEN [納品明細書単票データ有無] = 0 THEN \'\' ELSE \'●\' END [納品明細書単票データ有無]';
        } else {
            $sql .= ',\'\' AS [納品明細書単票データ有無]';
        }
        if ($workComType === UserType::SHIIRE && $selectRecordList['納品明細書4伝票_利用区分'] > 0) {
            $sql .= ',CASE WHEN [納品明細書4伝票データ有無] = 0 THEN \'\' ELSE \'●\' END [納品明細書4伝票データ有無]';
        } else {
            $sql .= ',\'\' AS [納品明細書4伝票データ有無]';
        }
        $sql .= ' FROM [L_検収記録表実行履歴ログ] WITH(NOLOCK)';
        $sql .= '   INNER JOIN [L_検収記録表実行履歴ログ_出力詳細]';
        $sql .= '      ON [L_検収記録表実行履歴ログ].[処理ID] = [L_検収記録表実行履歴ログ_出力詳細].[処理ID]';
        $sql .= ' WHERE [L_検収記録表実行履歴ログ].[処理ID] = :shoriId';
        $sql .= ' ORDER BY [L_検収記録表実行履歴ログ_出力詳細].[企業CD]';
        $sql .= ',[L_検収記録表実行履歴ログ_出力詳細].[店舗CD]';
        $sql .= ',[L_検収記録表実行履歴ログ_出力詳細].[使用日]';

        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $shoriId);

        return $stmt->selectArrayData();
    }

    /**
     * L_検収記録表実行履歴ログのPDF有無区分更新処理。
     *
     * @param array $pdfButtonData  [
     *                              'shoriId' => 処理ID
     *                              'pdfButtonKubun' => PDFボタン区分
     *                              ]
     * @throws AspitDatabaseException DBエラー発生時。
     */
    public function updateAcceptanceHistoryLog(array $pdfButtonData): void
    {
        //SQL構築
        $sql = 'UPDATE';
        $sql .= ' [L_検収記録表実行履歴ログ]';
        $sql .= ' SET';
        switch ($pdfButtonData['pdfButtonKubun']) {
            case "pdfButton-検収記録表_PDF有無区分":
                $sql .= ' [検収記録表_PDF有無区分] = 2';
                break;
            case "pdfButton-検収記録表兼納品書_PDF有無区分":
                $sql .= ' [検収記録表兼納品書_PDF有無区分] = 2';
                break;
            case "pdfButton-納品明細書単票_PDF有無区分":
                $sql .= ' [納品明細書単票_PDF有無区分] = 2';
                break;
            case "pdfButton-納品明細書4伝票_PDF有無区分":
                $sql .= ' [納品明細書4伝票_PDF有無区分] = 2';
        }
        $sql .= ' WHERE [処理ID] = :shoriId';

        //プリペアドステートメント
        $stmt = $this->prepare($sql);
        $stmt->bindIntValue('shoriId', $pdfButtonData['shoriId']);
        //更新処理
        $stmt->executeSql();
    }

    //endregion
}
